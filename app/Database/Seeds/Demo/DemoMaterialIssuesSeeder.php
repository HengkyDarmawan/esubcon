<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Pengeluaran material ke produksi, dan pengembalian sisanya
 * (AUDIT_AND_REFACTOR.md §42, §43, §80).
 *
 * Sebelum port 27, produksi memotong stok langsung ke buku besar dengan
 * `document_type = 'checkup'` — mutasi tanpa dokumen yang dapat dibuka,
 * dikoreksi, atau dikembalikan sebagiannya. `material_issues` menjadikan
 * pengeluaran itu DOKUMEN, sehingga sisa bahan dapat dikembalikan tanpa
 * menyunting pengeluaran aslinya (§43).
 *
 * ---------------------------------------------------------------------------
 * MENGAPA SEEDER INI BERJALAN SETELAH `DemoCheckupsSeeder`
 *
 * Secara alur kerja, material dikeluarkan SEBELUM produksi. Tetapi
 * `material_issues.checkup_id` menuntut lot produksinya sudah ada, dan §42
 * memang menghendaki pengeluaran tertaut pada produksi yang menyebabkannya.
 * Urutan seeder karena itu mengikuti ketergantungan data, bukan urutan waktu di
 * lapangan. Saldo akhirnya sama saja: mutasi tidak peduli mana yang dicatat
 * lebih dulu.
 * ---------------------------------------------------------------------------
 *
 * MENGAPA `MaterialIssueService::recommend()` TIDAK DIPAKAI
 *
 * Method itu punya bug nyata: subquery BOM-nya
 * (`MaterialIssueService.php:77`) menyaring `main_boms` hanya dengan
 * `main_product_id` dan `status = '1'` — TANPA `subcon_id`. Begitu lebih dari
 * satu perusahaan punya BOM aktif untuk barang yang sama, setiap material
 * terbaca berulang, satu kali per BOM, dengan kuantitas yang saling berbeda
 * (pada dataset ini: kain katun 0,24 menurut WKI dan 0,22 menurut NEXA).
 * Menyerahkannya ke `issue()` akan melanggar `uq_mii_material`.
 *
 * Karena itu usulannya dihitung di sini, dari BOM aktif MILIK PERUSAHAAN yang
 * bersangkutan. Bug-nya sendiri layak diperbaiki tersendiri; docblock method itu
 * sudah menyebut dirinya "belum punya satu pun pemanggil", dan inilah sebabnya.
 */
final class DemoMaterialIssuesSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * [lot ke berapa (urutan `DemoCheckupsSeeder::LOTS`), cara pencatatan,
     *  material yang dikembalikan => qty]
     *
     * Tiga cara, dan bedanya bukan gaya penulisan melainkan arti:
     *
     *   MANUAL         — gudang menimbang lalu mencatat sendiri. `issue()`
     *                    langsung menandainya terkonfirmasi (baris 173-174):
     *                    orang yang mencatat adalah orang yang menyaksikan.
     *   AUTO_CONFIRMED — dipotong otomatis dari BOM, lalu DIPERIKSA manusia.
     *                    Inilah jalur yang melewati `confirmIssue()`.
     *   AUTO_PENDING   — dipotong otomatis dan belum diperiksa siapa pun.
     *                    Sengaja dibiarkan begitu supaya layar
     *                    `awaitingConfirmation()` (§43) punya isi.
     */
    private const MANUAL         = 'manual';
    private const AUTO_CONFIRMED = 'auto_confirmed';
    private const AUTO_PENDING   = 'auto_pending';

    private const ISSUES = [
        // Lot utama WKI: dicatat gudang, lalu sisa kainnya dikembalikan.
        [0, self::MANUAL, ['MAT-KAIN-CTN' => '4.5']],

        // Lot celana WKI: potongan otomatis yang kemudian dikonfirmasi.
        [3, self::AUTO_CONFIRMED, []],

        // Lot NEXA: potongan otomatis yang masih menunggu konfirmasi.
        [4, self::AUTO_PENDING, []],
    ];

    /**
     * Satu baris sengaja dikeluarkan lebih banyak dari usulan BOM, dengan
     * alasannya. §80: selisih antara yang diusulkan dan yang benar-benar keluar
     * adalah informasi — bukan kesalahan yang perlu disembunyikan.
     */
    private const VARIANCE = [
        'material_code' => 'MAT-BENANG',
        'extra'         => '250',
        'reason'        => 'Benang putus berulang pada mesin obras; pemakaian melebihi usulan BOM.',
    ];

    public function run(): void
    {
        if ($this->hasDemoIssues()) {
            return;
        }

        $service = ServiceFactory::materialIssueService();
        $lots    = $this->demoLots();

        foreach (self::ISSUES as [$lotIndex, $mode, $returns]) {
            if (! isset($lots[$lotIndex])) {
                continue;
            }

            $lot      = $lots[$lotIndex];
            $subconId = (int) $lot['subcon_id'];
            $actorId  = $this->subconActorFor($subconId);

            $items = $this->bomNeedsFor(
                $subconId,
                (int) $lot['main_product_id'],
                (string) $lot['total_production'],
            );

            if ($items === []) {
                continue;
            }

            $issueId = $service->issue(
                subconId: $subconId,
                items: $items,
                checkupId: (int) $lot['id'],
                transactionId: (int) $lot['transaction_id'],
                note: sprintf('Pengeluaran bahan untuk lot %s.', $lot['lot_produksi']),
                actorId: $actorId,
                isAuto: $mode !== self::MANUAL,
            );

            if ($mode === self::AUTO_CONFIRMED) {
                $service->confirmIssue(
                    $issueId,
                    'Diperiksa kepala produksi; jumlah sesuai catatan gudang.',
                    $actorId,
                );
            }

            if ($returns !== []) {
                $service->returnMaterial(
                    $issueId,
                    $this->returnLines($subconId, $returns),
                    'Sisa gulungan dikembalikan ke gudang setelah lot selesai.',
                    $actorId,
                );
            }
        }
    }

    // ---------------------------------------------------------------- usulan

    /**
     * Kebutuhan material menurut BOM aktif perusahaan ini.
     *
     * Inilah pengganti `recommend()` — lihat docblock kelas. Perbedaan pentingnya
     * hanya satu: `main_boms.subcon_id` ikut disaring.
     *
     * @return list<array<string, mixed>>
     */
    private function bomNeedsFor(int $subconId, int $mainProductId, string $productionQty): array
    {
        $rows = $this->db->table('main_bom_details bd')
            ->select('bd.quantity AS bom_qty, mp.code AS material_code, mpd.id AS material_id')
            ->join('main_boms mb', 'mb.id = bd.main_bom_id')
            ->join('main_products mp', 'mp.id = bd.main_product_id')
            ->join('main_product_details mpd', 'mpd.main_product_id = bd.main_product_id AND mpd.subcon_id = mb.subcon_id')
            ->where('mb.main_product_id', $mainProductId)
            ->where('mb.subcon_id', $subconId)
            ->where('mb.status', '1')
            ->orderBy('mp.code')
            ->get()->getResultArray();

        $items = [];

        foreach ($rows as $row) {
            $recommended = bcmul((string) $row['bom_qty'], $productionQty, 6);
            $issued      = $recommended;
            $reason      = null;

            if ($row['material_code'] === self::VARIANCE['material_code']) {
                $issued = bcadd($recommended, self::VARIANCE['extra'], 6);
                $reason = self::VARIANCE['reason'];
            }

            $items[] = [
                'material_id'     => (int) $row['material_id'],
                'recommended_qty' => $recommended,
                'issued_qty'      => $issued,
                'variance_reason' => $reason,
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, string> $returns kode material => qty
     * @return list<array{material_id: int, returned_qty: string}>
     */
    private function returnLines(int $subconId, array $returns): array
    {
        $lines = [];

        foreach ($returns as $code => $qty) {
            $lines[] = [
                'material_id'  => ServiceFactory::inventoryService()->resolveDetailId(
                    $subconId,
                    $this->idOf('main_products', ['code' => $code]),
                ),
                'returned_qty' => $qty,
            ];
        }

        return $lines;
    }

    // ---------------------------------------------------------------- bantuan

    /**
     * Lot demo, urut sama seperti `DemoCheckupsSeeder::LOTS`.
     *
     * @return list<array<string, mixed>>
     */
    private function demoLots(): array
    {
        return $this->db->table('checkups c')
            ->select('c.id, c.transaction_id, c.total_production, c.lot_produksi,
                      t.subcon_id, mpd.main_product_id')
            ->join('transactions t', 't.id = c.transaction_id')
            ->join('main_product_details mpd', 'mpd.id = c.product_id')
            ->like('t.code', DemoScenario::MARKER, 'after')
            ->orderBy('c.id')
            ->get()->getResultArray();
    }

    /** Pengeluaran material dicatat pelaksana produksi, bukan IRC. */
    private function subconActorFor(int $subconId): int
    {
        $code = (string) $this->db->table('subcons')
            ->select('code')
            ->where('id', $subconId)
            ->get()->getRowArray()['code'];

        return $this->idOf('users', ['username' => 'subcon.' . strtolower($code)]);
    }

    private function hasDemoIssues(): bool
    {
        return $this->db->table('material_issues mi')
            ->join('transactions t', 't.id = mi.transaction_id')
            ->like('t.code', DemoScenario::MARKER, 'after')
            ->countAllResults() > 0;
    }
}
