<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Enums\MaterialRequestStatus;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Permintaan material subcon kepada IRC (AUDIT_AND_REFACTOR.md §28, §29, §33, §114).
 *
 * Alur hidupnya berbentuk rantai, dan `MaterialRequestStatus::allowedNext()`
 * menegakkannya: DRAFT -> SUBMITTED -> APPROVED -> CONVERTED_TO_PO -> CLOSED,
 * dengan CLOSED terbuka dari mana saja. Karena itu seeder ini TIDAK menulis
 * kolom `status` langsung; ia memanggil `create()`, `submit()`, `approve()`, dan
 * `close()` berurutan seperti layar memanggilnya. Status yang ditulis dengan
 * tangan akan lolos tanpa pernah melewati penjaga transisi — dan justru penjaga
 * itulah yang perlu punya data untuk diuji.
 *
 * CONVERTED_TO_PO sengaja TIDAK dibuat di sini: langkah itu memerlukan id PO yang
 * belum ada. `DemoMaterialOrdersSeeder` yang menutupnya, setelah PO-nya terbit —
 * lihat konstanta `FOR_PO` di bawah.
 *
 * Dua hal yang membuat data ini layak diuji:
 *
 * 1. **Satu permintaan untuk dua schedule** (§29). `material_request_item_allocations`
 *    menyimpan asal-usul tiap kuantitas, sehingga satu baris permintaan yang
 *    menggabung kebutuhan dua schedule tetap dapat ditelusuri balik.
 * 2. **Disetujui tidak sama dengan diminta** (§33, §114). IRC menaikkan kuantitas
 *    ke kelipatan MOQ pemasok, dan `approve()` MENOLAK selisih tanpa alasan.
 *    Baris itu ada di sini supaya penolakan tersebut punya lawan yang sah.
 */
final class DemoMaterialRequestsSeeder extends Seeder
{
    use DemoSeedTrait;

    /** Catatan penanda: permintaan inilah yang kelak dijadikan PO. */
    public const FOR_PO = 'Permintaan ini yang diterbitkan menjadi PO material.';

    /** Penanda bahwa seeder sudah pernah jalan. */
    private const MARKER_NOTE = 'Kebutuhan awal produksi — dataset demo.';

    public function run(): void
    {
        if ($this->db->table('material_requests')->where('note', self::MARKER_NOTE)->countAllResults() > 0) {
            return;
        }

        $service = ServiceFactory::materialRequestService();

        $wki  = $this->idOf('subcons', ['code' => DemoScenario::WKI]);
        $nexa = $this->idOf('subcons', ['code' => DemoScenario::NEXA]);

        $subconUser = $this->idOf('users', ['username' => 'subcon.wki']);
        $nexaUser   = $this->idOf('users', ['username' => 'subcon.nexa']);
        $principal  = $this->idOf('users', ['username' => 'principal.irc']);

        // 1. DRAFT — baru disusun subcon, belum diserahkan.
        $service->create($wki, [
            $this->line($wki, 'MAT-KANCING', requested: '4000', recommended: '3600'),
        ], self::MARKER_NOTE, DemoScenario::day(30), $subconUser);

        // 2. SUBMITTED — menunggu keputusan IRC. Inilah yang tampil di layar
        //    persetujuan `principal.irc`.
        $submitted = $service->create($nexa, [
            $this->line($nexa, 'MAT-BENANG', requested: '25000', recommended: '24800'),
            $this->line($nexa, 'MAT-RESLETING', requested: '900', recommended: '860'),
        ], 'Kebutuhan produksi kemeja bulan berjalan.', DemoScenario::day(35), $nexaUser);
        $service->submit($submitted, $nexaUser);

        // 3. APPROVED, dengan penyesuaian MOQ pada salah satu barisnya (§114).
        $approved = $service->create($wki, [
            $this->line($wki, 'MAT-KAIN-CTN', requested: '180', recommended: '176'),
            $this->line($wki, 'CMP-PEWARNA', requested: '2400', recommended: '2350'),
        ], 'Kebutuhan kaos batch 2.', DemoScenario::day(28), $subconUser);
        $service->submit($approved, $subconUser);
        $service->approve(
            $approved,
            $this->moqAdjustment($approved, 'MAT-KAIN-CTN', $wki, '200', 'MOQ pemasok 200 kg per pesanan.'),
            'Disetujui dengan penyesuaian MOQ pada kain katun.',
            $principal,
        );

        // 4. Calon PO — disetujui utuh, menunggu diterbitkan menjadi PO material
        //    oleh DemoMaterialOrdersSeeder.
        $forPo = $service->create($wki, [
            $this->line($wki, 'MAT-KAIN-DRIL', requested: '260', recommended: '255'),
            $this->line($wki, 'MAT-BENANG', requested: '32000', recommended: '31500'),
        ], self::FOR_PO, DemoScenario::day(32), $subconUser);
        $service->submit($forPo, $subconUser);
        $service->approve($forPo, [], 'Disetujui seluruhnya.', $principal);

        // 5. CLOSED — ditutup tanpa pernah jadi PO, karena kebutuhannya tertutup
        //    dari sisa stok. Jalur sah menurut `allowedNext()`, dan layar riwayat
        //    memerlukan contohnya.
        $closed = $service->create($nexa, [
            $this->line($nexa, 'MAT-KANCING', requested: '1500', recommended: '1450'),
        ], 'Ditutup: kebutuhan tertutup dari sisa stok gudang.', DemoScenario::day(20), $nexaUser);
        $service->submit($closed, $nexaUser);
        $service->close($closed, $principal);

        // 6. Satu permintaan yang menggabung kebutuhan DUA schedule (§29).
        $multi = $service->create($wki, [
            $this->line($wki, 'MAT-KAIN-CTN', requested: '150', recommended: '148') + [
                'allocations' => [
                    $this->transactionId(DemoTransactionsSeeder::MAIN_FLOW_WKI) => '100',
                    $this->transactionId('DEMO-SCH-WKI-03')                     => '50',
                ],
            ],
        ], 'Digabung dari kebutuhan dua schedule sekaligus (§29).', DemoScenario::day(33), $subconUser);
        $service->submit($multi, $subconUser);
        $service->approve($multi, [], 'Disetujui; alokasinya tetap terbaca per schedule.', $principal);
    }

    // ---------------------------------------------------------------- bantuan

    /**
     * Satu baris permintaan.
     *
     * `material_id` menunjuk `main_product_details` — baris STOK milik subcon,
     * bukan katalog global (`mrqi_material_id_foreign`). Itulah yang membuat
     * permintaan otomatis terikat pada perusahaan yang memintanya.
     *
     * @return array<string, mixed>
     */
    private function line(int $subconId, string $materialCode, string $requested, string $recommended): array
    {
        $mainProductId = $this->idOf('main_products', ['code' => $materialCode]);

        return [
            'material_id'     => ServiceFactory::inventoryService()->resolveDetailId($subconId, $mainProductId),
            'recommended_qty' => $recommended,
            'requested_qty'   => $requested,
            'unit_id'         => (int) $this->db->table('main_products')
                ->select('unit_id')->where('id', $mainProductId)->get()->getRowArray()['unit_id'],
            'note'            => null,
        ];
    }

    /**
     * Bentuk argumen `approve()` untuk menaikkan satu baris ke kelipatan MOQ.
     *
     * @return array<int, array{qty: string, reason: string}>
     */
    private function moqAdjustment(int $requestId, string $materialCode, int $subconId, string $qty, string $reason): array
    {
        $materialId = ServiceFactory::inventoryService()->resolveDetailId(
            $subconId,
            $this->idOf('main_products', ['code' => $materialCode]),
        );

        $itemId = $this->idOf('material_request_items', [
            'material_request_id' => $requestId,
            'material_id'         => $materialId,
        ]);

        return [$itemId => ['qty' => $qty, 'reason' => $reason]];
    }

    private function transactionId(string $code): int
    {
        return $this->idOf('transactions', ['code' => $code]);
    }

    /** Dipakai DemoMaterialOrdersSeeder untuk menemukan permintaan calon PO. */
    public static function pendingPoRequest(\CodeIgniter\Database\BaseConnection $db): ?int
    {
        $row = $db->table('material_requests')
            ->select('id')
            ->where('note', self::FOR_PO)
            ->where('status', MaterialRequestStatus::APPROVED->value)
            ->get()->getRowArray();

        return $row === null ? null : (int) $row['id'];
    }
}
