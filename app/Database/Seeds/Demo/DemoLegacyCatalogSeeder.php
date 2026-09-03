<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Katalog generasi lama: `products`, `materials`, `services`, dan turunannya.
 *
 * ---------------------------------------------------------------------------
 * MENGAPA DUA KATALOG SEKALIGUS
 *
 * Sekilas tabel-tabel ini tampak sudah digantikan `main_products`, dan §84 memang
 * mengarah ke sana. Tetapi keduanya masih hidup berdampingan, dan yang lama bukan
 * sekadar sisa yang boleh dibiarkan kosong:
 *
 * - `UnitConversionService::baseUnitIdFor()` (baris 359-362) memilih tabel
 *   `materials` atau `products` — BUKAN `main_products`. Seluruh perhitungan
 *   `PricingService::quote()` karena itu berhenti bila baris di sini tidak ada.
 * - `product_unit_conversions` juga berkunci ke `products` / `materials`.
 * - `boms`, `pricelists`, `finish_goods`, dan `second_products` semuanya menunjuk
 *   ke sini.
 *
 * Jadi katalog lama diisi sebagai CERMIN katalog baru: kode yang sama, satuan yang
 * sama, resep yang sama. Dengan begitu kedua jalur menghasilkan angka yang sama,
 * dan perbedaan apa pun di layar menandakan bug sungguhan — bukan dua dataset yang
 * memang berbeda sejak awal.
 * ---------------------------------------------------------------------------
 *
 * `2026-08-30-840000_RequireOwnerOnScopedTables` menjadikan `subcon_id` WAJIB pada
 * `products` dan `materials`. Karena itu katalog lama dibuat PER PERUSAHAAN — satu
 * baris per (kode, subcon), bukan satu baris global.
 */
final class DemoLegacyCatalogSeeder extends Seeder
{
    use DemoSeedTrait;

    /** [kode, nama] — jasa yang dikerjakan subcon */
    private const SERVICES = [
        ['SRV-CUT',  'Cutting'],
        ['SRV-SEW',  'Sewing'],
        ['SRV-FIN',  'Finishing'],
        ['SRV-PACK', 'Packing'],
        ['SRV-QC',   'Checking'],
    ];

    /**
     * Konversi khusus barang (§17): satu karung kain = 50 kg.
     *
     * Konversi LINTAS DIMENSI seperti ini justru alasan tabel
     * `product_unit_conversions` ada. `unit_conversions` global menolaknya, dan
     * memang seharusnya menolak: "karung" baru punya arti berat setelah diketahui
     * isinya apa.
     *
     * [kode material, dari satuan, ke satuan, faktor]
     */
    private const ITEM_CONVERSIONS = [
        ['MAT-KAIN-CTN',  'Karung', 'kg', '50'],
        ['MAT-KAIN-DRIL', 'Karung', 'kg', '45'],
    ];

    /** Harga jasa jahit per pcs barang jadi. */
    private const PRODUCT_PRICES = [
        'FG-KAOS-01'   => '8500',
        'FG-KEMEJA-01' => '17500',
        'FG-CELANA-01' => '21000',
    ];

    /** Harga material per satuan dasarnya. */
    private const MATERIAL_PRICES = [
        'MAT-KAIN-CTN'  => '48000',
        'MAT-KAIN-DRIL' => '52000',
        'MAT-BENANG'    => '35',
        'MAT-KANCING'   => '250',
        'MAT-RESLETING' => '1800',
        'CMP-PEWARNA'   => '120',
    ];

    public function run(): void
    {
        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);

        foreach ([DemoScenario::IRC, DemoScenario::WKI, DemoScenario::NEXA] as $subconCode) {
            $subconId = $this->idOf('subcons', ['code' => $subconCode]);

            $this->seedServices($subconId, $createdBy, $now);
            $materialIds = $this->seedMaterials($subconId, $now);
            $productIds  = $this->seedProducts($subconId, $createdBy, $now);

            $this->seedBoms($productIds, $materialIds, $now);
            $this->seedPricelists($subconId, $productIds, $materialIds, $createdBy, $now);
            $this->seedItemConversions($materialIds, $createdBy, $now);
        }

        $this->seedSecondProductsAndFinishGoods($now);
    }

    // ------------------------------------------------------------------ jasa

    private function seedServices(int $subconId, int $createdBy, string $now): void
    {
        foreach (self::SERVICES as [$code, $name]) {
            $this->upsert('services', ['code' => $code, 'subcon_id' => $subconId], [
                'name'       => $name,
                'created_by' => $createdBy,
                'updated_by' => $createdBy,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    // -------------------------------------------------------------- material

    /** @return array<string, int> kode material => id */
    private function seedMaterials(int $subconId, string $now): array
    {
        $ids = [];

        foreach ($this->materialCatalog() as [$code, $name, $unitName]) {
            $unitId = $this->idOf('units', ['name' => $unitName]);

            $ids[$code] = $this->upsert('materials', ['code' => $code, 'subcon_id' => $subconId], [
                'name' => $name,
                // `quantity` di sini adalah angka lama yang tidak berbuku besar
                // (§87). Sengaja dibiarkan nol: yang berlaku adalah saldo di
                // `main_product_details`, dan mengisi keduanya hanya menghasilkan
                // dua angka yang saling bertentangan di layar.
                'quantity'        => 0,
                'unit_id'         => $unitId,
                'base_unit_id'    => $unitId,
                'display_unit_id' => $unitId,
                'qty_temporary'   => 0,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }

        return $ids;
    }

    // --------------------------------------------------------------- produk

    /** @return array<string, int> kode FG => id */
    private function seedProducts(int $subconId, int $createdBy, string $now): array
    {
        $ids = [];

        foreach (DemoScenario::FINISHED_GOODS as [$code, $name, $unitName]) {
            $unitId = $this->idOf('units', ['name' => $unitName]);

            $ids[$code] = $this->upsert('products', ['code' => $code, 'subcon_id' => $subconId], [
                'name'            => $name,
                'unit_id'         => $unitId,
                'base_unit_id'    => $unitId,
                'display_unit_id' => $unitId,
                'parent_id'       => null,
                'is_active'       => true,
                'quantity'        => 0,
                'qty_temporary'   => 0,
                'price'           => self::PRODUCT_PRICES[$code],
                'service_id'      => $this->idOf('services', ['code' => 'SRV-SEW', 'subcon_id' => $subconId]),
                'created_by'      => $createdBy,
                'updated_by'      => $createdBy,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }

        return $ids;
    }

    // ------------------------------------------------------------------ BOM

    /**
     * @param array<string, int> $productIds
     * @param array<string, int> $materialIds
     */
    private function seedBoms(array $productIds, array $materialIds, string $now): void
    {
        foreach (DemoScenario::BOM as $fgCode => $components) {
            foreach ($components as $materialCode => $quantity) {
                $this->upsert('boms', [
                    'product_id'  => $productIds[$fgCode],
                    'material_id' => $materialIds[$materialCode],
                ], [
                    'material_quantity' => $quantity,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
            }
        }
    }

    // ------------------------------------------------------------ pricelist

    /**
     * Harga jalur lama.
     *
     * `pricing_unit_id` WAJIB terisi: `PricingService::quote()` menolak harga tanpa
     * satuan (baris 96-101), karena harga per kg dan harga per pcs tidak dapat
     * dibedakan tanpa itu — dan justru itulah akar temuan C-01.
     *
     * @param array<string, int> $productIds
     * @param array<string, int> $materialIds
     */
    private function seedPricelists(int $subconId, array $productIds, array $materialIds, int $createdBy, string $now): void
    {
        $pcs  = $this->idOf('units', ['name' => 'pcs']);
        $gram = $this->idOf('units', ['name' => 'gram']);

        foreach ($productIds as $code => $productId) {
            $this->upsert('pricelists', ['code' => 'PRC-' . $code, 'subcon_id' => $subconId], [
                'product_id'                       => $productId,
                'material_id'                      => null,
                'service_id'                       => $this->idOf('services', ['code' => 'SRV-SEW', 'subcon_id' => $subconId]),
                'price'                            => self::PRODUCT_PRICES[$code],
                'pricing_unit_id'                  => $pcs,
                'berat_unit_id'                    => $gram,
                'compound_unit_id'                 => $gram,
                'start_date'                       => DemoScenario::day(0),
                'end_date'                         => null,
                'code_compd'                       => 'CMP-PEWARNA',
                'berat_bahan_pcs'                  => '220',
                'harga_material_pcs_incld_waste_5' => '4200',
                'harga_proses_pcs'                 => '2500',
                'harga_check'                      => '500',
                'harga_pack'                       => '400',
                'harga_reject'                     => '150',
                'oh_cost'                          => '750',
                'total_price_per_pcs'              => self::PRODUCT_PRICES[$code],
                'grand_total_price_per_pcs'        => self::PRODUCT_PRICES[$code],
                'created_by'                       => $createdBy,
                'updated_by'                       => $createdBy,
                'created_at'                       => $now,
                'updated_at'                       => $now,
            ]);
        }

        // Harga material — dibaca `MaterialOrderDetailRepository` saat PO material
        // dihitung. Satuan harganya sengaja satuan dasar materialnya sendiri.
        foreach (self::MATERIAL_PRICES as $code => $price) {
            $unitId = $this->idOf('units', ['name' => $this->unitNameOfMaterial($code)]);

            $this->upsert('pricelists', ['code' => 'PRC-' . $code, 'subcon_id' => $subconId], [
                'product_id'      => null,
                'material_id'     => $materialIds[$code],
                'service_id'      => null,
                'price'           => $price,
                'pricing_unit_id' => $unitId,
                'berat_unit_id'   => $unitId,
                'start_date'      => DemoScenario::day(0),
                'end_date'        => null,
                'created_by'      => $createdBy,
                'updated_by'      => $createdBy,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }
    }

    // ------------------------------------------------- konversi khusus barang

    /** @param array<string, int> $materialIds */
    private function seedItemConversions(array $materialIds, int $createdBy, string $now): void
    {
        foreach (self::ITEM_CONVERSIONS as [$code, $from, $to, $factor]) {
            $this->upsert('product_unit_conversions', [
                'material_id'  => $materialIds[$code],
                'from_unit_id' => $this->idOf('units', ['name' => $from]),
                'to_unit_id'   => $this->idOf('units', ['name' => $to]),
            ], [
                'product_id'     => null,
                'factor'         => $factor,
                'effective_from' => DemoScenario::day(0),
                'effective_to'   => null,
                'created_by'     => $createdBy,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }
    }

    // ------------------------------------------------- barang kedua & FG lama

    /**
     * `second_products` dan `finish_goods` adalah dua tabel kecil yang jarang
     * disentuh tetapi punya layarnya sendiri. Diisi seadanya agar layar itu tidak
     * kosong; keduanya bukan bagian dari alur mana pun.
     */
    private function seedSecondProductsAndFinishGoods(string $now): void
    {
        $wkiId = $this->idOf('subcons', ['code' => DemoScenario::WKI]);
        $pcs   = $this->idOf('units', ['name' => 'pcs']);

        $seconds = [
            ['SP-KAOS-B',   'Kaos Grade B (barang kedua)', 120],
            ['SP-KEMEJA-B', 'Kemeja Grade B',               45],
        ];

        foreach ($seconds as [$code, $name, $qty]) {
            $this->upsert('second_products', ['code' => $code, 'subcon_id' => $wkiId], [
                'name'       => $name,
                'unit_id'    => $pcs,
                'quantity'   => $qty,
                'main'       => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach (DemoScenario::finishedGoodCodes() as $code) {
            $productId = $this->idOf('products', ['code' => $code, 'subcon_id' => $wkiId]);

            $this->upsert('finish_goods', ['product_id' => $productId, 'subcon_id' => $wkiId], [
                'quantity'   => 0,
                'created_at' => $now,
            ]);
        }
    }

    // ---------------------------------------------------------------- bantuan

    /** @return list<array{0: string, 1: string, 2: string}> */
    private function materialCatalog(): array
    {
        return array_merge(DemoScenario::MATERIALS, DemoScenario::COMPOUNDS);
    }

    private function unitNameOfMaterial(string $code): string
    {
        foreach ($this->materialCatalog() as [$candidate, , $unitName]) {
            if ($candidate === $code) {
                return $unitName;
            }
        }

        throw new RuntimeException("DemoLegacyCatalogSeeder: material {$code} tidak ada di naskah.");
    }
}
