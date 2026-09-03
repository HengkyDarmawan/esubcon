<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Enums\InventoryMovementType;
use App\Enums\StockCondition;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Katalog barang dan saldo awalnya (AUDIT_AND_REFACTOR.md §59, §87, §123).
 *
 * `main_products` adalah katalog global — satu baris per jenis barang, tanpa
 * perusahaan. `main_product_details` yang membawa perusahaannya: satu baris per
 * pasangan (barang, subcon), dan di situlah saldo stok tersimpan.
 *
 * ---------------------------------------------------------------------------
 * MENGAPA SALDO AWAL TIDAK DI-INSERT
 *
 * Menulis `main_product_details.quantity = 1000` langsung memang lebih pendek,
 * dan itulah yang dilakukan seeder dump. Tetapi §59 dan §123 menetapkan
 * `inventory_movements` sebagai sumber kebenaran dan `main_product_details`
 * sekadar proyeksinya. Stok yang muncul tanpa mutasi adalah stok yang tidak
 * dapat dipertanggungjawabkan: `php spark inventory:reconcile` akan langsung
 * melaporkannya sebagai selisih, dan `InventoryService::offLedgerStock()` memang
 * dibuat untuk menemukan barang seperti itu.
 *
 * Karena itu saldo awal di sini diterbitkan sebagai mutasi `OPENING_BALANCE`
 * yang sah lewat `InventoryService::post()`. Efek sampingnya menyenangkan:
 * layar riwayat stok punya isi sejak baris pertama.
 * ---------------------------------------------------------------------------
 *
 * Sebagian stok sengaja ditaruh di kondisi selain GOOD (§102, migration
 * `2026-08-29-310000`). Hanya GOOD yang terhitung tersedia; tanpa contoh
 * QUARANTINE/DAMAGED/REWORK, pemisahan itu tidak pernah benar-benar teruji.
 */
final class DemoMainProductsSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * Saldo awal material per subcon, dalam satuan dasar barangnya.
     * Sengaja berbeda antar perusahaan supaya angka yang tertukar ketahuan.
     *
     * @var array<string, array<string, string>>
     */
    private const OPENING = [
        // Gudang induk. Angkanya jauh lebih besar karena dari sinilah material
        // dikirim ke seluruh subcon — surat jalan material tidak dapat dibuat
        // dari gudang yang kosong, dan `InventoryService::post()` memang menolak
        // saldo menjadi negatif (§59, §60).
        DemoScenario::IRC => [
            'MAT-KAIN-CTN'  => '5000',
            'MAT-KAIN-DRIL' => '5000',
            'MAT-BENANG'    => '900000',
            'MAT-KANCING'   => '150000',
            'MAT-RESLETING' => '40000',
            'CMP-PEWARNA'   => '120000',
        ],
        DemoScenario::WKI => [
            'MAT-KAIN-CTN'  => '450',
            'MAT-KAIN-DRIL' => '600',
            'MAT-BENANG'    => '75000',
            'MAT-KANCING'   => '12000',
            'MAT-RESLETING' => '3000',
            'CMP-PEWARNA'   => '9000',
        ],
        DemoScenario::NEXA => [
            'MAT-KAIN-CTN'  => '320',
            'MAT-KAIN-DRIL' => '280',
            'MAT-BENANG'    => '48000',
            'MAT-KANCING'   => '7500',
            'MAT-RESLETING' => '1800',
            'CMP-PEWARNA'   => '5000',
        ],
    ];

    /**
     * Stok yang TIDAK baik, supaya penyaring kondisi punya isi.
     * [kode subcon, kode barang, kondisi, kuantitas]
     */
    private const NON_GOOD = [
        [DemoScenario::WKI,  'MAT-KAIN-CTN',  StockCondition::QUARANTINE, '25'],
        [DemoScenario::WKI,  'MAT-RESLETING', StockCondition::DAMAGED,    '120'],
        [DemoScenario::NEXA, 'MAT-KAIN-DRIL', StockCondition::QUARANTINE, '18'],
        [DemoScenario::NEXA, 'MAT-KANCING',   StockCondition::REWORK,     '400'],
    ];

    public function run(): void
    {
        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);
        $inventory = ServiceFactory::inventoryService();

        // 1. Katalog global.
        $catalog = [
            ['FG',       DemoScenario::FINISHED_GOODS],
            ['Material', DemoScenario::MATERIALS],
            ['Compound', DemoScenario::COMPOUNDS],
        ];

        foreach ($catalog as [$category, $rows]) {
            foreach ($rows as [$code, $name, $unitName]) {
                $this->upsert('main_products', ['code' => $code], [
                    'name'       => $name,
                    'category'   => $category,
                    'unit_id'    => $this->idOf('units', ['name' => $unitName]),
                    'quantity'   => 0,
                    'status'     => '1',
                    'note'       => 'Data demo — ' . $name,
                    'created_by' => $createdBy,
                    'updated_by' => $createdBy,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 2. Baris stok per perusahaan. `resolveDetailId()` membuat barisnya
        //    bila belum ada — termasuk untuk FG yang saldonya masih nol, supaya
        //    layar stok memperlihatkan barangnya alih-alih menyembunyikannya.
        $allCodes = array_merge(DemoScenario::finishedGoodCodes(), DemoScenario::materialCodes());

        foreach ([DemoScenario::IRC, DemoScenario::WKI, DemoScenario::NEXA] as $subconCode) {
            $subconId = $this->idOf('subcons', ['code' => $subconCode]);

            foreach ($allCodes as $code) {
                $inventory->resolveDetailId(
                    $subconId,
                    $this->idOf('main_products', ['code' => $code]),
                    $createdBy,
                );
            }
        }

        // 3. Saldo awal sebagai mutasi. Lihat docblock kelas.
        foreach (self::OPENING as $subconCode => $balances) {
            foreach ($balances as $code => $qty) {
                $this->openIfMissing($subconCode, $code, StockCondition::GOOD, $qty, $createdBy);
            }
        }

        foreach (self::NON_GOOD as [$subconCode, $code, $condition, $qty]) {
            $this->openIfMissing($subconCode, $code, $condition, $qty, $createdBy);
        }
    }

    /**
     * Terbitkan saldo awal sekali saja.
     *
     * Tanpa penjaga ini, menyeed dua kali akan menerbitkan mutasi kedua dan
     * stoknya berlipat — mutasi memang tidak boleh ditimpa, jadi yang harus
     * dijaga adalah pemanggilannya.
     */
    private function openIfMissing(
        string $subconCode,
        string $productCode,
        StockCondition $condition,
        string $qty,
        int $actorId,
    ): void {
        $subconId  = $this->idOf('subcons', ['code' => $subconCode]);
        $productId = $this->idOf('main_products', ['code' => $productCode]);

        $exists = $this->db->table('inventory_movements')
            ->where([
                'subcon_id'       => $subconId,
                'main_product_id' => $productId,
                'movement_type'   => InventoryMovementType::OPENING_BALANCE->value,
                'stock_condition' => $condition->value,
            ])
            ->countAllResults() > 0;

        if ($exists) {
            return;
        }

        ServiceFactory::inventoryService()->post(
            subconId: $subconId,
            mainProductId: $productId,
            type: InventoryMovementType::OPENING_BALANCE,
            baseQty: $qty,
            note: 'Saldo awal dataset demo.',
            actorId: $actorId,
            condition: $condition,
        );
    }
}
