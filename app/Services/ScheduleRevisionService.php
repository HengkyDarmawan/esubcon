<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ScheduleLifecycle;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Koreksi schedule yang sudah dilepas (AUDIT_AND_REFACTOR.md §19, §68, §90).
 *
 * §19 menyebutnya dalam dua kalimat, dan kalimat keduanya yang menentukan:
 *
 *   > Used when a released schedule needs correction.
 *   > **Preserve prior version/history.**
 *
 * Schedule yang sudah dilepas bukan sekadar catatan: ia menggerakkan kebutuhan
 * material, reservasi, pemesanan, dan produksi. Mengubah qty-nya berarti
 * mengubah dasar dari semua itu — dan tanpa versi lamanya, tidak ada cara
 * menjelaskan mengapa angka hulu dan hilir berbeda. Yang tersisa hanyalah
 * pertanyaan tanpa jawaban.
 *
 * Karena itu koreksi di sini **membekukan dulu, baru mengubah**. Polanya sama
 * dengan revisi BOM (port 20) dan revisi alur QC (port 26.2): yang lama tidak
 * disunting, ia dibekukan; yang baru berlaku ke depan.
 *
 * Yang sengaja TIDAK dilakukan kelas ini: menyesuaikan reservasi, pesanan
 * material, atau apa pun di hilir. Perhitungan itu punya jalurnya sendiri dan
 * berjalan dari angka schedule yang berlaku — menyalinnya ke sini berarti dua
 * tempat menghitung hal yang sama, dan cepat atau lambat keduanya berbeda
 * pendapat (§2.2).
 */
final class ScheduleRevisionService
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
     * Bekukan keadaan schedule sekarang, lalu terapkan koreksinya.
     *
     * `$quantities` memetakan id baris `transaction_details` ke qty barunya.
     * Baris yang tidak disebut dibiarkan apa adanya — koreksi biasanya hanya
     * menyentuh sebagian baris, dan memaksa seluruhnya disebut mengundang
     * baris yang lupa ikut terkirim menjadi nol.
     *
     * @param array<int, string|int|float> $quantities
     *
     * @return int nomor revisi yang baru saja dibekukan
     *
     * @throws BusinessRuleException
     */
    public function revise(
        int $transactionId,
        array $quantities,
        string $reason,
        ?int $actorId = null,
    ): int {
        if (trim($reason) === '') {
            // §49 menetapkan aturan yang sama untuk koreksi QC, dan alasannya
            // berlaku persis di sini: koreksi tanpa alasan tidak dapat
            // dibedakan dari salah ketik yang kedua.
            throw BusinessRuleException::ruleViolation(
                rule: 'Koreksi schedule memerlukan alasan, agar perbedaannya dari versi sebelumnya '
                    . 'dapat dipertanggungjawabkan.',
                context: ['transaction_id' => $transactionId],
            );
        }

        $transaction = $this->findOrFail($transactionId);
        $this->assertRevisable($transactionId);

        $details  = $this->currentDetails($transactionId);
        $sanitized = $this->sanitize($quantities, $details, $transactionId);

        if ($sanitized === []) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Tidak ada kuantitas yang berubah, sehingga tidak ada yang perlu direvisi.',
                context: ['transaction_id' => $transactionId],
            );
        }

        $revision = $this->nextRevisionNumber($transactionId);

        $this->db->transBegin();

        try {
            $revisionId = $this->freeze($transaction, $details, $revision, $reason, $actorId);

            foreach ($sanitized as $detailId => $qty) {
                // Bentuk utuh, bukan '80.000000': kolomnya INTEGER.
                $update = ['qty' => $this->wholePartOf($qty), 'updated_at' => date('Y-m-d H:i:s')];

                // `transaction_details.updated_by` bertipe NOT NULL. Menulisnya
                // kosong menggagalkan UPDATE-nya, dan kegagalan itu membatalkan
                // SELURUH transaksi — termasuk potret revisinya — tanpa melempar
                // apa pun. Yang tersisa hanya nomor revisi yang dikembalikan
                // untuk sesuatu yang tidak pernah tersimpan.
                if ($actorId !== null) {
                    $update['updated_by'] = $actorId;
                }

                $this->db->table('transaction_details')->where('id', $detailId)->update($update);
            }

            // Query yang gagal di dalam transaksi TIDAK melempar di sini; ia
            // hanya menjatuhkan `transStatus()`. Dan `transCommit()` tetap
            // mengembalikan true sekalipun isinya sudah dibatalkan — jadi yang
            // diperiksa adalah statusnya, bukan nilai baliknya. Tanpa ini,
            // pemanggil diberi tahu bahwa revisinya tersimpan padahal tidak ada
            // satu baris pun yang tertulis.
            if ($this->db->transStatus() === false) {
                throw BusinessRuleException::ruleViolation(
                    rule: 'Koreksi schedule gagal disimpan; tidak ada perubahan yang diterapkan.',
                    context: ['transaction_id' => $transactionId, 'revision' => $revision],
                );
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        // §69: koreksi atas dokumen yang sudah dilepas wajib diaudit, dengan
        // nilai sebelum dan sesudahnya.
        ServiceFactory::auditService()->record(
            action: 'SCHEDULE_REVISED',
            entityType: 'transaction',
            entityId: $transactionId,
            before: ['revision' => $revision, 'quantities' => $this->quantitiesOf($details)],
            after: ['revision' => $revision + 1, 'quantities' => $sanitized],
            reason: $reason,
            documentCode: (string) ($transaction['code'] ?? ''),
            userId: $actorId,
        );

        return $revision;
    }

    /**
     * Berapa kali schedule ini sudah dikoreksi.
     *
     * Dihitung dari potretnya, bukan dari kolom tersendiri (§70): kolom yang
     * menyimpan hal yang dapat dihitung adalah hal berikutnya yang menyimpang.
     */
    public function revisionCount(int $transactionId): int
    {
        return $this->db->table('transaction_revisions')
            ->where('transaction_id', $transactionId)
            ->countAllResults();
    }

    /**
     * Seluruh versi sebelumnya, terbaru lebih dulu (§19, §90).
     *
     * @return list<array<string, mixed>>
     */
    public function revisions(int $transactionId): array
    {
        $rows = $this->db->table('transaction_revisions tr')
            ->select('tr.*, u.username AS created_by_name')
            ->join('users u', 'u.id = tr.created_by', 'left')
            ->where('tr.transaction_id', $transactionId)
            ->orderBy('tr.revision', 'DESC')
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['details'] = $this->db->table('transaction_revision_details')
                ->where('transaction_revision_id', $row['id'])
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();
        }

        return $rows;
    }

    /**
     * Apakah schedule ini boleh dikoreksi sekarang?
     *
     * Dipakai layar untuk memutuskan menampilkan tombolnya — pemeriksaan yang
     * sebenarnya tetap ada di `revise()`, karena menyembunyikan tombol bukan
     * penjagaan (§5).
     */
    public function isRevisable(int $transactionId): bool
    {
        try {
            $this->assertRevisable($transactionId);

            return true;
        } catch (BusinessRuleException) {
            return false;
        }
    }

    // ---------------------------------------------------------------- privat

    /**
     * §19, §66: yang boleh dikoreksi hanyalah schedule yang sudah DILEPAS dan
     * belum selesai.
     *
     * @throws BusinessRuleException
     */
    private function assertRevisable(int $transactionId): void
    {
        $status = ServiceFactory::scheduleLifecycleService()->statusOf($transactionId);

        // Draft belum menggerakkan apa pun — ia disunting biasa, bukan direvisi.
        // Membuatkan potret untuknya hanya menumpuk riwayat tanpa isi.
        if ($status === ScheduleLifecycle::DRAFT) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Schedule ini masih draft dan belum menggerakkan apa pun, jadi cukup disunting '
                    . 'biasa — revisi berlaku bagi schedule yang sudah dilepas.',
                context: ['transaction_id' => $transactionId, 'status' => $status->value],
            );
        }

        // §66: yang sudah selesai atau dibatalkan tidak disunting. Koreksinya
        // adalah schedule baru, agar kejadian aslinya tetap terbaca.
        if (! $status->isOpen()) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Schedule ini sudah %s dan tidak dapat direvisi. Terbitkan schedule baru bila '
                    . 'memang masih ada kekurangan, agar kejadian aslinya tetap terbaca.',
                    strtolower($status->label()),
                ),
                context: ['transaction_id' => $transactionId, 'status' => $status->value],
            );
        }
    }

    /**
     * Buang qty yang tidak berubah, dan tolak yang mustahil.
     *
     * @param array<int, string|int|float>  $quantities
     * @param list<array<string, mixed>>    $details
     *
     * @return array<int, string>
     *
     * @throws BusinessRuleException
     */
    private function sanitize(array $quantities, array $details, int $transactionId): array
    {
        $byId = [];

        foreach ($details as $detail) {
            $byId[(int) $detail['id']] = $this->num($detail['qty']);
        }

        $out = [];

        foreach ($quantities as $detailId => $qty) {
            $detailId = (int) $detailId;

            if (! isset($byId[$detailId])) {
                throw BusinessRuleException::ruleViolation(
                    rule: 'Baris yang dikoreksi bukan milik schedule ini.',
                    context: ['transaction_id' => $transactionId, 'transaction_detail_id' => $detailId],
                );
            }

            $new = $this->num($qty);

            if (bccomp($new, '0', self::SCALE) <= 0) {
                // Menurunkan qty menjadi nol berarti membatalkan barisnya, dan
                // pembatalan punya jalurnya sendiri (§19 VOID). Menyamarkannya
                // sebagai revisi membuat baris hilang tanpa nama.
                throw BusinessRuleException::ruleViolation(
                    rule: 'Kuantitas hasil koreksi harus lebih besar dari nol. Untuk membatalkan '
                        . 'barisnya, batalkan schedule-nya — bukan menurunkan qty menjadi nol.',
                    context: ['transaction_detail_id' => $detailId, 'qty' => $new],
                );
            }

            // `transaction_details.qty` bertipe INTEGER. Menulis pecahan ke
            // sana gagal diam-diam — dan diamnya itulah bahayanya: seluruh
            // koreksi dibatalkan, tetapi pemanggil tidak diberi tahu apa pun.
            // Membulatkannya sendiri lebih buruk lagi: pengguna meminta 80,5 dan
            // mendapat 80 tanpa pernah tahu (§13).
            if (bccomp($new, $this->wholePartOf($new), self::SCALE) !== 0) {
                throw BusinessRuleException::ruleViolation(
                    rule: sprintf(
                        'Kuantitas schedule dicatat dalam satuan utuh, sehingga %s tidak dapat disimpan '
                        . 'apa adanya. Bulatkan sendiri ke angka yang dimaksud.',
                        $this->trim($new),
                    ),
                    context: ['transaction_detail_id' => $detailId, 'qty' => $new],
                );
            }

            if (bccomp($new, $byId[$detailId], self::SCALE) === 0) {
                continue;
            }

            $out[$detailId] = $new;
        }

        return $out;
    }

    /**
     * Bekukan header dan seluruh barisnya apa adanya (§90).
     *
     * @param array<string, mixed>       $transaction
     * @param list<array<string, mixed>> $details
     */
    private function freeze(
        array $transaction,
        array $details,
        int $revision,
        string $reason,
        ?int $actorId,
    ): int {
        $now = date('Y-m-d H:i:s');

        $this->db->table('transaction_revisions')->insert([
            'transaction_id' => (int) $transaction['id'],
            'revision'       => $revision,
            'code'           => $transaction['code'] ?? null,
            'name_sj'        => $transaction['name_sj'] ?? null,
            'date'           => $transaction['date'] ?? null,
            'subcon_id'      => $transaction['subcon_id'] ?? null,
            'status_sj'      => $transaction['status_sj'] ?? null,
            'reason'         => $reason,
            'created_by'     => $actorId,
            'created_at'     => $now,
        ]);
        $revisionId = (int) $this->db->insertID();

        foreach ($details as $detail) {
            $this->db->table('transaction_revision_details')->insert([
                'transaction_revision_id'      => $revisionId,
                'transaction_detail_id'        => (int) $detail['id'],
                'product_id'                   => $detail['product_id'] ?? null,
                'product_code'                 => $detail['product_code'] ?? null,
                'product_name'                 => $detail['product_name'] ?? null,
                'code'                         => $detail['code'] ?? null,
                'qty'                          => $this->num($detail['qty']),
                'description'                  => $detail['description'] ?? null,
                'fix_main_bom_id'              => $detail['fix_main_bom_id'] ?? null,
                'fix_main_pricelist_detail_id' => $detail['fix_main_pricelist_detail_id'] ?? null,
                'created_at'                   => $now,
            ]);
        }

        return $revisionId;
    }

    /**
     * Revisi 1 adalah bentuk ASLI schedule — yang dibekukan saat koreksi
     * pertama. Dengan begitu "Rev 1" selalu berarti hal yang sama.
     */
    private function nextRevisionNumber(int $transactionId): int
    {
        return $this->revisionCount($transactionId) + 1;
    }

    /**
     * @param list<array<string, mixed>> $details
     *
     * @return array<int, string>
     */
    private function quantitiesOf(array $details): array
    {
        $out = [];

        foreach ($details as $detail) {
            $out[(int) $detail['id']] = $this->num($detail['qty']);
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function currentDetails(int $transactionId): array
    {
        return $this->db->table('transaction_details')
            ->where('transaction_id', $transactionId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function findOrFail(int $transactionId): array
    {
        $row = $this->db->table('transactions')->where('id', $transactionId)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Schedule #{$transactionId} tidak ditemukan.",
                context: ['transaction_id' => $transactionId],
            );
        }

        return $row;
    }

    /**
     * Bagian bulat sebuah angka, TANPA skala desimal.
     *
     * Dipakai untuk dua hal sekaligus: menguji apakah angkanya utuh (bccomp
     * membandingkannya secara numerik, jadi '80' dan '80.000000' sama), dan
     * menuliskannya ke `transaction_details.qty` yang bertipe INTEGER —
     * '80.000000' ditolak Postgres di sana.
     */
    private function wholePartOf(string $value): string
    {
        return explode('.', $value)[0];
    }

    private function trim(string $value): string
    {
        $trimmed = rtrim(rtrim($value, '0'), '.');

        return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
    }

    private function num(string|int|float|null $value): string
    {
        if (is_float($value)) {
            $value = number_format($value, self::SCALE, '.', '');
        }

        $value = trim((string) ($value ?? '0'));

        if ($value === '') {
            $value = '0';
        }

        return bcadd($value, '0', self::SCALE);
    }
}
