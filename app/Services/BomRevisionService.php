<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Versi BOM dan snapshot kebutuhan schedule
 * (AUDIT_AND_REFACTOR.md §15, §16, §68, §90).
 *
 * §68 menyatakannya singkat: *"Perubahan master tidak boleh mengubah transaksi
 * historis secara retroaktif."*
 *
 * Sebagian sudah aman. `transaction_details.fix_main_bom_id` menyimpan BOM mana
 * yang dipakai, dan perhitungan ulang memang membacanya — schedule lama tidak
 * akan melompat ke BOM lain.
 *
 * Yang tidak aman: **isi BOM itu sendiri**. Menyunting `quantity` sebuah
 * komponen akan mengubah kebutuhan material schedule yang sudah lama berjalan,
 * karena yang disematkan hanyalah id header — sedangkan yang menentukan hasil
 * adalah angkanya.
 *
 * Dua penjagaan di kelas ini:
 *
 * 1. **`assertEditable()`** — BOM yang sudah dipakai schedule tidak dapat
 *    disunting. §16 memberi jalan keluarnya: buat REVISI baru, jangan ubah yang
 *    lama. Dengan begitu schedule lama tetap menunjuk revisi lamanya, dan
 *    schedule baru memakai yang baru.
 *
 * 2. **`snapshot()`** — angka BOM disalin apa adanya ke schedule saat dipakai.
 *    Inilah yang membuat perhitungan lama benar-benar dapat direproduksi (§90),
 *    tidak peduli apa yang terjadi pada masternya kemudian.
 */
final class BomRevisionService
{
    public const SCALE = 6;

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Berapa baris schedule yang memakai BOM ini.
     *
     * Dipakai sebagai penentu "sudah terpakai", karena itulah yang membuat
     * penyuntingan menjadi berbahaya.
     */
    public function usageCount(int $mainBomId): int
    {
        return $this->db->table('transaction_details')
            ->where('fix_main_bom_id', $mainBomId)
            ->countAllResults();
    }

    /**
     * Hentikan penyuntingan BOM yang sudah dipakai schedule (§16, §68).
     *
     * @throws BusinessRuleException
     */
    public function assertEditable(int $mainBomId): void
    {
        $usage = $this->usageCount($mainBomId);

        if ($usage === 0) {
            return;
        }

        $bom = $this->findOrFail($mainBomId);

        throw BusinessRuleException::ruleViolation(
            rule: sprintf(
                'BOM %s sudah dipakai oleh %d baris schedule, sehingga isinya tidak dapat diubah — '
                . 'perubahannya akan mengubah kebutuhan material schedule yang sudah berjalan. '
                . 'Buat revisi baru untuk perubahan ini.',
                $bom['code'] ?? "#{$mainBomId}",
                $usage,
            ),
            context: ['main_bom_id' => $mainBomId, 'used_by' => $usage],
        );
    }

    /**
     * Buat revisi berikutnya dari sebuah BOM (§15, §16).
     *
     * BOM lama TIDAK diubah dan TIDAK dihapus — ia tetap menjadi rujukan
     * schedule yang sudah memakainya. Yang lama dinonaktifkan supaya tidak
     * terpilih lagi oleh schedule baru.
     *
     * @throws BusinessRuleException
     */
    public function createRevision(int $mainBomId, ?int $actorId = null): int
    {
        $source = $this->findOrFail($mainBomId);

        $this->db->transBegin();

        try {
            $nextRevision = $this->nextRevisionFor(
                (int) $source['main_product_id'],
                $source['subcon_id'] === null ? null : (int) $source['subcon_id'],
            );

            $now = date('Y-m-d H:i:s');

            $this->db->table('main_boms')->insert([
                'main_product_id' => $source['main_product_id'],
                'subcon_id'       => $source['subcon_id'],
                'code'            => $source['code'],
                'revision'        => $nextRevision,
                'date'            => date('Y-m-d'),
                'expired_date'    => $source['expired_date'],
                'price'           => $source['price'],
                'note'            => $source['note'],
                'status'          => '1',
                'created_by'      => $actorId,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $newBomId = (int) $this->db->insertID();

            // Komponennya disalin apa adanya; revisi bermula sebagai duplikat,
            // lalu disunting. Menyalin lebih dulu membuat perubahannya terlihat
            // sebagai selisih terhadap revisi sebelumnya.
            $this->db->query(
                'INSERT INTO main_bom_details
                     (main_bom_id, main_product_id, name, quantity, unit_id, price, status, created_by, created_at, updated_at)
                 SELECT ?, main_product_id, name, quantity, unit_id, price, status, ?, NOW(), NOW()
                   FROM main_bom_details
                  WHERE main_bom_id = ?',
                [$newBomId, $actorId, $mainBomId],
            );

            // Revisi lama tetap ada sebagai rujukan sejarah, tetapi tidak lagi
            // terpilih untuk schedule baru (§16).
            $this->db->table('main_boms')->where('id', $mainBomId)->update([
                'status'     => '0',
                'updated_by' => $actorId,
                'updated_at' => $now,
            ]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ServiceFactory::auditService()->record(
            action: 'CREATE_REVISION',
            entityType: 'main_bom',
            entityId: $newBomId,
            before: ['main_bom_id' => $mainBomId, 'revision' => $source['revision'] ?? 1],
            after: ['main_bom_id' => $newBomId, 'revision' => $nextRevision],
            reason: 'Revisi dibuat karena BOM sebelumnya sudah dipakai schedule.',
            documentCode: $source['code'] ?? null,
        );

        return $newBomId;
    }

    /**
     * Salin angka BOM ke schedule pada saat dipakai (§16, §90).
     *
     * Idempotent: memanggilnya ulang untuk baris schedule yang sama tidak
     * menggandakan snapshot, dan tidak pula menimpanya — yang pertama tercatat
     * itulah yang berlaku, karena itulah yang dipakai saat perhitungan asli.
     *
     * @return int jumlah baris snapshot yang tercatat
     */
    public function snapshot(int $transactionDetailId, int $mainBomId): int
    {
        $this->db->query(
            "INSERT INTO transaction_detail_bom_snapshots
                 (transaction_detail_id, main_bom_id, bom_revision, main_product_id,
                  quantity, unit_id, material_code, material_name, captured_at)
             SELECT ?, mb.id, mb.revision, mbd.main_product_id, mbd.quantity, mbd.unit_id,
                    mp.code, mp.name, NOW()
               FROM main_boms mb
               JOIN main_bom_details mbd ON mbd.main_bom_id = mb.id
               LEFT JOIN main_products mp ON mp.id = mbd.main_product_id
              WHERE mb.id = ?
             ON CONFLICT DO NOTHING",
            [$transactionDetailId, $mainBomId],
        );

        return $this->db->affectedRows();
    }

    /**
     * Kebutuhan material menurut snapshot — bukan menurut master saat ini.
     *
     * Inilah cara §16 dipenuhi: perhitungan lama dapat direproduksi tanpa
     * menyentuh master sama sekali.
     *
     * @return list<array{main_product_id:int, material_code:string|null, material_name:string|null,
     *                    quantity:string, unit_id:int|null, bom_revision:int|null}>
     */
    public function snapshotOf(int $transactionDetailId): array
    {
        $rows = $this->db->table('transaction_detail_bom_snapshots')
            ->select('main_product_id, material_code, material_name, quantity, unit_id, bom_revision')
            ->where('transaction_detail_id', $transactionDetailId)
            ->orderBy('material_code', 'ASC')
            ->get()->getResultArray();

        return array_map(static fn (array $r): array => [
            'main_product_id' => (int) $r['main_product_id'],
            'material_code'   => $r['material_code'],
            'material_name'   => $r['material_name'],
            'quantity'        => (string) $r['quantity'],
            'unit_id'         => $r['unit_id'] === null ? null : (int) $r['unit_id'],
            'bom_revision'    => $r['bom_revision'] === null ? null : (int) $r['bom_revision'],
        ], $rows);
    }

    /**
     * Apakah master BOM sudah berbeda dari snapshot yang dipakai schedule?
     *
     * §68 melarang perubahan master mengubah transaksi historis. Selama
     * penjagaan `assertEditable()` belum dipasang di seluruh jalur penyuntingan,
     * pemeriksaan ini yang membuat perbedaannya TERLIHAT alih-alih diam.
     *
     * @return list<array{material_code:string|null, snapshot_qty:string, master_qty:string|null}>
     */
    public function driftFor(int $transactionDetailId): array
    {
        $rows = $this->db->query(
            'SELECT s.material_code, s.quantity AS snapshot_qty, mbd.quantity AS master_qty
               FROM transaction_detail_bom_snapshots s
               LEFT JOIN main_bom_details mbd
                      ON mbd.main_bom_id = s.main_bom_id
                     AND mbd.main_product_id = s.main_product_id
              WHERE s.transaction_detail_id = ?',
            [$transactionDetailId],
        )->getResultArray();

        $drift = [];

        foreach ($rows as $row) {
            $snapshot = (string) $row['snapshot_qty'];
            $master   = $row['master_qty'];

            // Komponen yang hilang dari master juga merupakan penyimpangan:
            // schedule lama tetap membutuhkannya.
            if ($master === null || bccomp($snapshot, (string) $master, self::SCALE) !== 0) {
                $drift[] = [
                    'material_code' => $row['material_code'],
                    'snapshot_qty'  => $snapshot,
                    'master_qty'    => $master === null ? null : (string) $master,
                ];
            }
        }

        return $drift;
    }

    // ---------------------------------------------------------------- privat

    private function nextRevisionFor(int $mainProductId, ?int $subconId): int
    {
        $builder = $this->db->table('main_boms')
            ->selectMax('revision', 'max_revision')
            ->where('main_product_id', $mainProductId);

        $builder = $subconId === null
            ? $builder->where('subcon_id', null)
            : $builder->where('subcon_id', $subconId);

        $row = $builder->get()->getFirstRow('array');

        return (int) ($row['max_revision'] ?? 0) + 1;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function findOrFail(int $mainBomId): array
    {
        $row = $this->db->table('main_boms')->where('id', $mainBomId)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "BOM #{$mainBomId} tidak ditemukan.",
                context: ['main_bom_id' => $mainBomId],
            );
        }

        return $row;
    }
}
