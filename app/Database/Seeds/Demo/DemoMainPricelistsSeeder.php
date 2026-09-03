<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Daftar harga per perusahaan (AUDIT_AND_REFACTOR.md §14, §15, §90).
 *
 * Dua daftar yang berbeda isinya, bukan satu daftar dengan dua nama:
 *
 * - `main_pricelists` / `main_pricelist_details` — harga BARANG. Rinciannya
 *   terurai per komponen biaya (material, proses, check, pack, reject, overhead)
 *   supaya kenaikan harga dapat dijelaskan asalnya, bukan sekadar angka total.
 * - `main_pricelist_services` / `main_pricelist_service_details` — harga JASA per
 *   tahap kerja (cutting, packing, finishing, checking). Inilah yang dipakai PO
 *   jasa, dan ia memang dinomori terpisah.
 *
 * `pricing_unit_id` diisi pada setiap baris rincian. §15 dan temuan C-01: harga
 * tanpa satuan tidak dapat dihitung dengan benar, karena "8500" tidak menyatakan
 * per pcs atau per lusin. `PricingService::quote()` menolaknya secara terbuka.
 *
 * Setiap perusahaan mendapat DUA daftar: satu berlaku dan satu yang `end_date`-nya
 * sudah lewat. Daftar kedua itu bukan hiasan — tanpa harga yang pernah berlaku
 * lalu digantikan, pemilihan harga menurut tanggal tidak pernah benar-benar diuji.
 */
final class DemoMainPricelistsSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * Rincian biaya per barang jadi, dalam rupiah per pcs.
     *
     * [berat bahan (gram), material, proses, check, pack, reject, overhead]
     */
    private const COMPONENTS = [
        'FG-KAOS-01'   => [220, 4200, 2500, 500, 400, 150, 750],
        'FG-KEMEJA-01' => [450, 9800, 4500, 900, 700, 300, 1300],
        'FG-CELANA-01' => [600, 12500, 5200, 950, 800, 350, 1200],
    ];

    /** Harga jasa per tahap, rupiah per pcs: [cutting, packing, finishing, checking] */
    private const SERVICE_RATES = [
        'FG-KAOS-01'   => [700, 350, 600, 400],
        'FG-KEMEJA-01' => [1400, 500, 1100, 700],
        'FG-CELANA-01' => [1600, 550, 1250, 800],
    ];

    /**
     * Harga daftar yang sudah kedaluwarsa sengaja lebih murah: kenaikan harga
     * adalah arah yang wajar, dan datanya jadi bercerita sesuatu.
     */
    private const EXPIRED_DISCOUNT = 0.92;

    public function run(): void
    {
        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);

        foreach (DemoScenario::workingSubcons() as $subconCode) {
            $subconId = $this->idOf('subcons', ['code' => $subconCode]);

            // Daftar lama: mulai jauh di belakang, berakhir sehari sebelum yang
            // berlaku sekarang dimulai. Rentangnya sengaja tidak bertumpuk.
            $this->seedProductPricelist(
                $subconId,
                number: sprintf('MPL-%s-LAMA', $subconCode),
                startDate: DemoScenario::day(-60),
                endDate: DemoScenario::day(-1),
                status: 0,
                factor: self::EXPIRED_DISCOUNT,
                createdBy: $createdBy,
                now: $now,
            );

            $this->seedProductPricelist(
                $subconId,
                number: sprintf('MPL-%s-01', $subconCode),
                startDate: DemoScenario::day(0),
                endDate: null,
                status: 1,
                factor: 1.0,
                createdBy: $createdBy,
                now: $now,
            );

            $this->seedServicePricelist($subconCode, $subconId, $createdBy, $now);
        }
    }

    // -------------------------------------------------------- harga barang

    private function seedProductPricelist(
        int $subconId,
        string $number,
        string $startDate,
        ?string $endDate,
        int $status,
        float $factor,
        int $createdBy,
        string $now,
    ): void {
        $pricelistId = $this->upsert('main_pricelists', ['number' => $number], [
            'subcon_id'  => $subconId,
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'status'     => $status,
            'created_by' => $createdBy,
            'updated_by' => $createdBy,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $pcs  = $this->idOf('units', ['name' => 'pcs']);
        $gram = $this->idOf('units', ['name' => 'gram']);

        foreach (self::COMPONENTS as $fgCode => [$berat, $material, $proses, $check, $pack, $reject, $overhead]) {
            $scaled = static fn (int $value): int => (int) round($value * $factor);

            $total = $scaled($material) + $scaled($proses) + $scaled($check)
                + $scaled($pack) + $scaled($reject) + $scaled($overhead);

            $this->upsert('main_pricelist_details', [
                'main_pricelist_id' => $pricelistId,
                'main_product_id'   => $this->idOf('main_products', ['code' => $fgCode]),
            ], [
                'compound_price'    => $scaled(320),
                'berat_bahan'       => $berat,
                'berat_unit_id'     => $gram,
                'pricing_unit_id'   => $pcs,
                'harga_material'    => $scaled($material),
                'harga_proses'      => $scaled($proses),
                'harga_check'       => $scaled($check),
                'harga_pack'        => $scaled($pack),
                'harga_reject'      => $scaled($reject),
                'harga_oh_cost'     => $scaled($overhead),
                'total_price'       => $total,
                // Sama dengan `total_price` di dataset ini: tidak ada biaya
                // tambahan di luar keenam komponen. Kolomnya tetap diisi karena
                // NOT NULL, dan layar membacanya sebagai angka yang ditagihkan.
                'grand_total_price' => $total,
                'revision'          => 1,
                'status'            => $status,
                'created_by'        => $createdBy,
                'updated_by'        => $createdBy,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }
    }

    // ---------------------------------------------------------- harga jasa

    private function seedServicePricelist(string $subconCode, int $subconId, int $createdBy, string $now): void
    {
        $pricelistId = $this->upsert('main_pricelist_services', ['number' => sprintf('MPS-%s-01', $subconCode)], [
            'subcon_id'  => $subconId,
            'start_date' => DemoScenario::day(0),
            'end_date'   => null,
            'status'     => 1,
            'created_by' => $createdBy,
            'updated_by' => $createdBy,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach (self::SERVICE_RATES as $fgCode => [$cutting, $packing, $finishing, $checking]) {
            $this->upsert('main_pricelist_service_details', [
                'main_pricelist_id' => $pricelistId,
                'main_product_id'   => $this->idOf('main_products', ['code' => $fgCode]),
            ], [
                'cutting'    => $cutting,
                'packing'    => $packing,
                'finishing'  => $finishing,
                'checking'   => $checking,
                'status'     => 1,
                'created_by' => $createdBy,
                'updated_by' => $createdBy,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
