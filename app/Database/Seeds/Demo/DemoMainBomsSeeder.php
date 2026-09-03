<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Resep produksi per perusahaan (AUDIT_AND_REFACTOR.md §16, §80, §90).
 *
 * Satu BOM per pasangan (barang jadi, subcon): resep yang sama boleh berbeda
 * angkanya di tiap pelaksana, dan `uq_mb_product_subcon_revision` memang
 * mengunci keunikannya pada ketiga kolom itu — termasuk `revision`.
 *
 * BOM adalah dasar dua perhitungan yang berbeda: rekomendasi kebutuhan material
 * (`MaterialIssueService::recommend()`) dan snapshot yang dibekukan ke baris
 * schedule saat dipakai (`BomRevisionService::snapshot()`). Yang kedua penting:
 * §16 melarang perubahan master menggeser angka schedule yang sudah berjalan.
 *
 * Satu BOM sengaja diberi revisi kedua lewat `BomRevisionService::createRevision()`
 * — bukan dengan menyisipkan baris revisi 2 dengan tangan. Service-lah yang
 * menurunkan status revisi lama menjadi '0' dan menyalin komponennya; menirunya
 * dengan tangan berarti menebak, dan tebakannya akan usang begitu service berubah.
 */
final class DemoMainBomsSeeder extends Seeder
{
    use DemoSeedTrait;

    public function run(): void
    {
        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);

        foreach (DemoScenario::workingSubcons() as $subconCode) {
            $subconId = $this->idOf('subcons', ['code' => $subconCode]);

            foreach (DemoScenario::BOM as $fgCode => $components) {
                $fgId = $this->idOf('main_products', ['code' => $fgCode]);

                $bomId = $this->upsert('main_boms', [
                    'main_product_id' => $fgId,
                    'subcon_id'       => $subconId,
                    'revision'        => 1,
                ], [
                    'code'         => sprintf('BOM-%s-%s', $subconCode, $fgCode),
                    'date'         => DemoScenario::day(0),
                    'expired_date' => date('Y-m-d', strtotime('+1 year')),
                    'price'        => 0,
                    'note'         => sprintf('Resep %s untuk %s.', $fgCode, $subconCode),
                    'status'       => '1',
                    'created_by'   => $createdBy,
                    'updated_by'   => $createdBy,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);

                foreach ($components as $materialCode => $quantity) {
                    $material = $this->materialRow($materialCode);

                    $this->upsert('main_bom_details', [
                        'main_bom_id'     => $bomId,
                        'main_product_id' => (int) $material['id'],
                    ], [
                        'name'       => $material['name'],
                        'quantity'   => $quantity,
                        'unit_id'    => (int) $material['unit_id'],
                        'price'      => '0',
                        'status'     => '1',
                        'created_by' => $createdBy,
                        'updated_by' => $createdBy,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        $this->addOneRevision($createdBy);
        $this->keepOnlyLatestRevisionActive();
    }

    /**
     * Hanya revisi TERTINGGI yang boleh berstatus aktif per (barang, perusahaan).
     *
     * Tanpa langkah ini, menjalankan seeder dua kali menghasilkan dua BOM aktif
     * untuk barang yang sama: `upsert()` di atas menulis ulang `status = '1'`
     * pada revisi 1, membatalkan penurunan status yang sudah dilakukan
     * `BomRevisionService::createRevision()`.
     *
     * Akibatnya bukan sekadar kotor di layar. Setiap perhitungan kebutuhan
     * material menyaring BOM dengan `status = '1'`, sehingga dua BOM aktif
     * membuat tiap material terhitung DUA KALI — dan pengeluaran material
     * langsung ditolak `uq_mii_material`. Persis gejala yang sama dengan bug
     * `MaterialIssueService::recommend()`, hanya sebabnya berbeda.
     */
    private function keepOnlyLatestRevisionActive(): void
    {
        $this->db->query(
            "UPDATE main_boms mb
                SET status = CASE
                        WHEN mb.revision = (
                            SELECT MAX(x.revision) FROM main_boms x
                             WHERE x.main_product_id = mb.main_product_id
                               AND x.subcon_id       = mb.subcon_id
                        ) THEN '1' ELSE '0'
                    END
              WHERE mb.subcon_id IN (SELECT id FROM subcons WHERE code IN (?, ?))",
            [DemoScenario::WKI, DemoScenario::NEXA],
        );
    }

    /**
     * Satu BOM WKI direvisi, supaya layar revisi dan perbandingan
     * `BomRevisionService::driftFor()` punya bahan.
     */
    private function addOneRevision(int $actorId): void
    {
        $subconId = $this->idOf('subcons', ['code' => DemoScenario::WKI]);
        $fgId     = $this->idOf('main_products', ['code' => 'FG-KAOS-01']);

        $hasRevision = $this->db->table('main_boms')
            ->where(['main_product_id' => $fgId, 'subcon_id' => $subconId])
            ->where('revision >', 1)
            ->countAllResults() > 0;

        if ($hasRevision) {
            return; // revisi bukan sesuatu yang boleh diterbitkan dua kali
        }

        $bomId = $this->idOf('main_boms', [
            'main_product_id' => $fgId,
            'subcon_id'       => $subconId,
            'revision'        => 1,
        ]);

        $newBomId = ServiceFactory::bomRevisionService()->createRevision($bomId, $actorId);

        // Justru perbedaannyalah yang membuat revisi ada gunanya untuk diuji:
        // pemakaian kain dinaikkan sedikit karena waste ternyata lebih besar.
        $this->db->table('main_bom_details')
            ->where('main_bom_id', $newBomId)
            ->where('main_product_id', $this->idOf('main_products', ['code' => 'MAT-KAIN-CTN']))
            ->update(['quantity' => '0.24', 'updated_at' => $this->now()]);
    }

    /** @return array{id: string, name: string, unit_id: string} */
    private function materialRow(string $code): array
    {
        $row = $this->db->table('main_products')
            ->select('id, name, unit_id')
            ->where('code', $code)
            ->get()
            ->getRowArray();

        if ($row === null) {
            throw new \RuntimeException("DemoMainBomsSeeder: material {$code} belum ada. Jalankan DemoMainProductsSeeder lebih dulu.");
        }

        return $row;
    }
}
