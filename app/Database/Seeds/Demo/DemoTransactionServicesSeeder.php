<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Enums\TransactionStatus;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * PO jasa — pekerjaan yang dibeli tanpa membeli barangnya
 * (AUDIT_AND_REFACTOR.md §34, §107).
 *
 * Berbeda dari `transactions`: di sana IRC memesan BARANG JADI dan mengirimkan
 * bahannya. Di sini yang dibeli adalah TAHAP KERJANYA saja — cutting, packing,
 * finishing, checking — dengan tarif dari `main_pricelist_service_details`.
 * Karena tidak ada barang yang berpindah, tidak ada mutasi persediaan sama
 * sekali, dan itulah sebabnya seeder ini tidak menyentuh `InventoryService`.
 *
 * Sampai port 34, PO jasa bahkan tidak punya rute PDF sendiri; kini ia lewat
 * `PdfController::poService()` seperti dokumen lain. Datanya diisi agar rute itu
 * punya sesuatu untuk dicetak.
 *
 * `transaction_services.status` bertipe SMALLINT dan memakai kosakata yang sama
 * dengan `transactions.status_sj` — karena itu `TransactionStatus` di sini
 * memang berlaku, tidak seperti pada surat jalan.
 */
final class DemoTransactionServicesSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * [nomor, subcon, status, hari, [kode FG => qty]]
     */
    private const ORDERS = [
        ['DEMO-POJ-WKI-01', DemoScenario::WKI, TransactionStatus::APPROVED_IRC, 45, [
            'FG-KAOS-01'   => 800,
            'FG-KEMEJA-01' => 300,
        ]],
        ['DEMO-POJ-NEXA-01', DemoScenario::NEXA, TransactionStatus::CONFIRMED_SUBCON, 52, [
            'FG-CELANA-01' => 400,
        ]],
        ['DEMO-POJ-WKI-02', DemoScenario::WKI, TransactionStatus::DRAFT, 68, [
            'FG-CELANA-01' => 150,
        ]],
    ];

    public function run(): void
    {
        if (DemoScenario::alreadySeeded($this->db, 'transaction_services', 'code', DemoScenario::MARKER)) {
            return;
        }

        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'principal.irc']);

        foreach (self::ORDERS as [$code, $subconCode, $status, $day, $lines]) {
            $subconId = $this->idOf('subcons', ['code' => $subconCode]);

            $this->db->table('transaction_services')->insert([
                'code'       => $code,
                'date'       => DemoScenario::day($day),
                'vendor'     => $this->nameOf($subconId),
                'subcon_id'  => $subconId,
                'status'     => $status->value,
                'created_by' => $createdBy,
                'updated_by' => $createdBy,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $orderId = (int) $this->db->insertID();

            foreach ($lines as $fgCode => $qty) {
                $this->addLine($orderId, $subconId, $subconCode, $fgCode, (int) $qty, $now);
            }
        }
    }

    /**
     * Satu baris PO jasa.
     *
     * Harganya adalah JUMLAH keempat tahap kerja — itulah arti "jasa jahit per
     * pcs" pada dokumen ini. Mengambil salah satu tahap saja akan menghasilkan
     * angka yang tampak wajar tetapi menagih pekerjaan yang tidak lengkap.
     */
    private function addLine(int $orderId, int $subconId, string $subconCode, string $fgCode, int $qty, string $now): void
    {
        $mainProductId = $this->idOf('main_products', ['code' => $fgCode]);
        $product       = $this->db->table('main_products')
            ->select('name')->where('id', $mainProductId)->get()->getRowArray();

        $rate = $this->db->table('main_pricelist_service_details d')
            ->select('d.cutting, d.packing, d.finishing, d.checking')
            ->join('main_pricelist_services p', 'p.id = d.main_pricelist_id')
            ->where('p.number', sprintf('MPS-%s-01', $subconCode))
            ->where('d.main_product_id', $mainProductId)
            ->get()->getRowArray();

        $price = $rate === null
            ? 0
            : (int) $rate['cutting'] + (int) $rate['packing'] + (int) $rate['finishing'] + (int) $rate['checking'];

        $this->db->table('transaction_service_details')->insert([
            'transaction_service_id' => $orderId,
            'main_product_id'        => $mainProductId,
            'main_product_detail_id' => ServiceFactory::inventoryService()->resolveDetailId($subconId, $mainProductId),
            'product_code'           => $fgCode,
            'product_name'           => $product['name'],
            'qty'                    => $qty,
            'price'                  => $price,
            'total_price'            => $price * $qty,
            'keterangan'             => 'Cutting, packing, finishing, dan checking.',
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);
    }

    private function nameOf(int $subconId): string
    {
        return (string) $this->db->table('subcons')
            ->select('name')
            ->where('id', $subconId)
            ->get()->getRowArray()['name'];
    }
}
