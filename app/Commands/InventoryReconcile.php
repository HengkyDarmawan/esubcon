<?php

declare(strict_types=1);

namespace App\Commands;

use App\Enums\StockCondition;
use App\Support\ServiceFactory;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Membuktikan saldo stok dapat dipertanggungjawabkan
 * (AUDIT_AND_REFACTOR.md §87, §123, §124).
 *
 * `main_product_details` adalah proyeksi; `inventory_movements` adalah sumber
 * kebenarannya. Selama keduanya sama, setiap angka stok di layar dapat
 * ditelusuri sampai ke dokumen penyebabnya.
 *
 * Dibandingkan PER KONDISI, bukan atas totalnya: total yang cocok masih dapat
 * menyembunyikan barang karantina yang tercatat sebagai baik — dan justru
 * pemisahan itu yang paling perlu dibuktikan.
 *
 * Selisih berarti ada stok yang berubah TANPA melewati `InventoryService` —
 * biasanya jalur lama yang belum dipindahkan. Perintah ini sengaja hanya
 * MELAPORKAN: memperbaiki selisih diam-diam akan menghapus satu-satunya bukti
 * bahwa ada jalur yang terlewat (§144).
 */
final class InventoryReconcile extends BaseCommand
{
    protected $group       = 'Inventory';
    protected $name        = 'inventory:reconcile';
    protected $description = 'Bandingkan saldo stok dengan buku besar persediaan, lalu laporkan selisihnya.';

    public function run(array $params): void
    {
        $differences = ServiceFactory::inventoryService()->reconcile();

        if ($differences === []) {
            CLI::write('Saldo stok cocok dengan ledger pada setiap kondisi. Tidak ada selisih.', 'green');
            $this->reportOffLedger();

            return;
        }

        $table = array_map(static fn (array $row): array => [
            $row['main_product_detail_id'],
            $row['subcon_id'],
            $row['main_product_id'],
            StockCondition::from($row['condition'])->label(),
            rtrim(rtrim($row['projection'], '0'), '.'),
            rtrim(rtrim($row['ledger'], '0'), '.'),
            rtrim(rtrim($row['difference'], '0'), '.'),
        ], $differences);

        CLI::table($table, ['Detail ID', 'Subcon', 'Produk', 'Kondisi', 'Saldo (layar)', 'Ledger', 'Selisih']);

        CLI::newLine();
        CLI::write(sprintf('%d baris stok tidak cocok dengan ledger.', count($differences)), 'red');
        CLI::write('Artinya ada stok yang berubah tanpa melewati InventoryService — telusuri jalurnya,', 'white');
        CLI::write('jangan menyamakan angkanya secara manual (§144).', 'white');

        $this->reportOffLedger();
    }

    /**
     * Laporkan stok yang memang hidup di luar ledger (§87).
     *
     * Ini BUKAN selisih — tidak ada yang bisa dibandingkan, karena barisnya
     * tidak punya mutasi sama sekali. Yang dilaporkan adalah keadaannya:
     * sebanyak ini stok ada tanpa jejak, dan `reconcile()` tidak akan pernah
     * menemukannya karena memang bukan itu yang ia periksa.
     *
     * Ditampilkan supaya angkanya terlihat, bukan supaya dibereskan diam-diam:
     * memindahkannya ke ledger menuntut keputusan siapa pemilik stok global
     * (§88 melarang memigrasikan saldo sebelum sumber kebenarannya ditetapkan).
     */
    private function reportOffLedger(): void
    {
        $rows = ServiceFactory::inventoryService()->offLedgerStock();

        if ($rows === []) {
            return;
        }

        CLI::newLine();
        CLI::write('Stok di luar buku besar (§87) — tidak terperiksa oleh rekonsiliasi:', 'yellow');

        CLI::table(
            array_map(static fn (array $r): array => [
                $r['material_id'],
                $r['code'],
                $r['name'],
                rtrim(rtrim($r['quantity'], '0'), '.'),
            ], $rows),
            ['ID', 'Kode', 'Material', 'Saldo'],
        );

        CLI::write(sprintf('%d material menyimpan saldo tanpa satu pun mutasi.', count($rows)), 'yellow');
        CLI::write('`materials.quantity` masih diubah langsung, di luar InventoryService. Memindahkannya', 'white');
        CLI::write('ke ledger perlu keputusan siapa pemilik stok global — stok ini tidak bersubcon (§88).', 'white');
    }
}
