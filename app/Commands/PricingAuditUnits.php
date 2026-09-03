<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Menampilkan pricelist yang harganya belum bersatuan
 * (AUDIT_AND_REFACTOR.md §11, §12, §144 — temuan audit C-01).
 *
 * Selama `pricing_unit_id` kosong, satuan dari harga tidak diketahui, sehingga
 * subtotal PO masih dihitung lewat jalur lama `qty x price` — tanpa konversi.
 *
 * Backfill otomatis sengaja TIDAK disediakan. Menebak satuan harga berarti
 * mengarang angka yang dipakai untuk settlement, dan §144 justru meminta
 * masalah datanya dilaporkan lebih dulu, bukan diperbaiki diam-diam. Perintah
 * ini yang membuat sisanya terlihat; pengisiannya lewat layar Pricelist.
 */
final class PricingAuditUnits extends BaseCommand
{
    protected $group       = 'Pricing';
    protected $name        = 'pricing:audit-units';
    protected $description = 'Daftar pricelist yang belum memiliki satuan harga, sehingga subtotalnya masih lewat jalur lama.';

    public function run(array $params): void
    {
        $db = Database::connect();

        $this->auditPricelists($db);
        $this->auditMainPricelistDetails($db);
    }

    /**
     * Harga material — tabel `pricelists`, dipakai saat PO material dibuat
     * (`AbstractTransactionService`).
     */
    private function auditPricelists(\CodeIgniter\Database\BaseConnection $db): void
    {
        CLI::write('== Pricelist material (`pricelists`) ==', 'cyan');

        $rows = $db->table('pricelists p')
            ->select('p.id, p.code, p.grand_total_price_per_pcs, p.price,
                      p.pricing_unit_id, p.compound_unit_id, p.berat_unit_id,
                      p.start_date, p.end_date, sc.name AS subcon_name')
            ->join('subcons sc', 'sc.id = p.subcon_id', 'left')
            ->groupStart()
                ->where('p.pricing_unit_id', null)
                ->orWhere('p.compound_unit_id', null)
                ->orWhere('p.berat_unit_id', null)
            ->groupEnd()
            ->orderBy('p.id', 'ASC')
            ->get()->getResultArray();

        if ($rows === []) {
            CLI::write('Seluruh pricelist sudah memiliki satuan. Tidak ada yang tersisa.', 'green');

            return;
        }

        $table = [];
        foreach ($rows as $row) {
            $missing = [];
            if ($row['pricing_unit_id'] === null) {
                $missing[] = 'satuan harga';
            }
            if ($row['compound_unit_id'] === null) {
                $missing[] = 'satuan harga compd';
            }
            if ($row['berat_unit_id'] === null) {
                $missing[] = 'satuan berat';
            }

            $table[] = [
                $row['id'],
                $row['code'] ?? '-',
                $row['subcon_name'] ?? '-',
                $row['grand_total_price_per_pcs'],
                implode(', ', $missing),
                // Baris yang harganya nol belum berdampak pada settlement.
                ((float) $row['grand_total_price_per_pcs'] > 0 && $row['pricing_unit_id'] === null) ? 'YA' : '-',
            ];
        }

        CLI::table($table, ['ID', 'Code', 'Subcon', 'Grand Total', 'Yang belum diisi', 'Berdampak ke PO']);

        $impacted = count(array_filter($table, static fn (array $r): bool => $r[5] === 'YA'));

        CLI::newLine();
        CLI::write(sprintf('%d pricelist belum lengkap satuannya.', count($table)), 'yellow');
        CLI::write(
            sprintf('%d di antaranya punya harga > 0 tanpa satuan harga — subtotal PO-nya masih lewat jalur lama.', $impacted),
            $impacted > 0 ? 'red' : 'green'
        );
        CLI::write('Isi lewat layar Pricelist; nilainya tidak ditebak oleh sistem (§149).', 'white');
    }

    /**
     * Harga FG/material master — `main_pricelist_details`, layar Main Pricelist.
     *
     * Sebelumnya tabel ini TIDAK ikut diaudit, padahal kolom
     * `pricing_unit_id`-nya ada sejak `2026-08-29-130000`. Akibatnya baris yang
     * berharga tanpa satuan tidak terlihat di mana pun: tidak di layar, tidak di
     * perintah ini. Yang tidak terlihat tidak akan pernah diisi.
     */
    private function auditMainPricelistDetails(\CodeIgniter\Database\BaseConnection $db): void
    {
        CLI::newLine();
        CLI::write('== Pricelist FG/material master (`main_pricelist_details`) ==', 'cyan');

        $rows = $db->table('main_pricelist_details d')
            ->select('d.id, d.total_price, d.status, h.number AS pricelist_number,
                      mp.code AS product_code, sc.name AS subcon_name')
            ->join('main_pricelists h', 'h.id = d.main_pricelist_id', 'left')
            ->join('main_products mp', 'mp.id = d.main_product_id', 'left')
            ->join('subcons sc', 'sc.id = h.subcon_id', 'left')
            ->where('d.pricing_unit_id', null)
            ->orderBy('d.id', 'ASC')
            ->get()->getResultArray();

        if ($rows === []) {
            CLI::write('Seluruh baris sudah memiliki satuan harga. Tidak ada yang tersisa.', 'green');

            return;
        }

        $table = [];

        foreach ($rows as $row) {
            $table[] = [
                $row['id'],
                $row['pricelist_number'] ?? '-',
                $row['product_code'] ?? '-',
                $row['subcon_name'] ?? '-',
                $row['total_price'],
                ((int) $row['status']) === 1 ? 'aktif' : 'tidak aktif',
                // Baris berharga nol belum berdampak pada settlement; baris
                // TIDAK AKTIF belum dipakai memberi harga apa pun.
                ((float) $row['total_price'] > 0 && ((int) $row['status']) === 1) ? 'YA' : '-',
            ];
        }

        CLI::table($table, ['ID', 'Pricelist', 'Produk', 'Subcon', 'Total Price', 'Status', 'Berdampak']);

        $impacted = count(array_filter($table, static fn (array $r): bool => $r[6] === 'YA'));

        CLI::newLine();
        CLI::write(sprintf('%d baris belum memiliki satuan harga.', count($table)), 'yellow');
        CLI::write(
            sprintf('%d di antaranya AKTIF dan berharga > 0 — harganya dipakai tanpa satuan yang dinyatakan.', $impacted),
            $impacted > 0 ? 'red' : 'green'
        );
        CLI::write('Isi lewat layar Main Pricelist -> Detail -> Edit; nilainya tidak ditebak oleh sistem (§149).', 'white');
    }
}
