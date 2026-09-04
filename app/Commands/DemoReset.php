<?php

declare(strict_types=1);

namespace App\Commands;

use App\Database\Seeds\Demo\DemoScenario;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use RuntimeException;
use Throwable;

/**
 * Bersihkan dokumen dataset demo, supaya `db:seed DemoDataSeeder` dapat diulang.
 *
 * ---------------------------------------------------------------------------
 * MENGAPA PERINTAH INI PERLU ADA
 *
 * Seeder MASTER demo aman diulang: `DemoSeedTrait::upsert()` mengunci barisnya
 * lewat kunci alami, jadi menjalankannya dua kali memperbarui, bukan menggandakan.
 *
 * Seeder TRANSAKSI tidak bisa begitu. `DocumentCodeService::next()` menerbitkan
 * nomor baru pada setiap pemanggilan — memang itu tugasnya — sehingga memanggil
 * `MaterialRequestService::create()` dua kali menghasilkan dua permintaan, bukan
 * satu yang diperbarui. Membuat seeder "menimpa" dokumen justru akan melanggar
 * §66: dokumen yang sudah terbit tidak disunting diam-diam.
 *
 * Karena itu tiap seeder transaksi keluar lebih awal bila penandanya sudah ada,
 * dan perintah inilah cara yang benar untuk mengulang dari nol.
 * ---------------------------------------------------------------------------
 *
 * YANG DIHAPUS: dokumen milik ketiga perusahaan demo (IRC, WKI, NEXA) dan
 * schedule berawalan `DEMO-`, beserta seluruh turunannya — termasuk mutasi
 * persediaan dan proyeksi saldonya, supaya `php spark inventory:reconcile` tetap
 * cocok setelah pembersihan.
 *
 * YANG TIDAK DIHAPUS: data master demo (menu, permission, peran, pengguna,
 * satuan, katalog barang, BOM, pricelist). Semuanya idempoten, jadi seeder
 * berikutnya akan memperbaruinya di tempat. Data milik perusahaan LAIN di
 * database yang sama juga tidak disentuh — itulah sebabnya penghapusan di sini
 * selalu dibatasi id perusahaan demo, tidak pernah `DELETE FROM` polos.
 */
final class DemoReset extends BaseCommand
{
    protected $group       = 'Demo';
    protected $name        = 'demo:reset';
    protected $description = 'Hapus dokumen dataset demo agar DemoDataSeeder dapat dijalankan ulang.';
    protected $usage       = 'demo:reset [--force]';
    protected $options     = ['--force' => 'Jalankan tanpa bertanya lebih dulu.'];

    public function run(array $params): void
    {
        $db = db_connect();

        $subconIds = $this->idsOf($db, 'subcons', 'code', [
            DemoScenario::IRC,
            DemoScenario::WKI,
            DemoScenario::NEXA,
        ]);

        if ($subconIds === []) {
            CLI::write('Tidak ada perusahaan demo di database ini. Tidak ada yang perlu dibersihkan.', 'yellow');

            return;
        }

        $transactionIds = $this->demoTransactionIds($db);

        CLI::write(sprintf(
            'Akan dibersihkan: dokumen milik %d perusahaan demo dan %d schedule berawalan "%s".',
            count($subconIds),
            count($transactionIds),
            DemoScenario::MARKER,
        ), 'yellow');

        if (! CLI::getOption('force') && strtolower((string) CLI::prompt('Lanjutkan?', ['y', 'n'])) !== 'y') {
            CLI::write('Dibatalkan.', 'red');

            return;
        }

        $db->transBegin();

        try {
            $deleted = $this->purge($db, $subconIds, $transactionIds);
            $db->transCommit();
        } catch (Throwable $e) {
            $db->transRollback();
            CLI::error('Pembersihan dibatalkan seluruhnya: ' . $e->getMessage());

            return;
        }

        $rows = [];

        foreach ($deleted as $table => $count) {
            if ($count > 0) {
                $rows[] = [$table, (string) $count];
            }
        }

        CLI::newLine();

        if ($rows === []) {
            CLI::write('Sudah bersih; tidak ada baris yang perlu dihapus.', 'green');
        } else {
            CLI::table($rows, ['tabel', 'baris dihapus']);
            CLI::newLine();
            CLI::write('Selesai. Jalankan `php spark db:seed DemoDataSeeder` untuk membangunnya kembali.', 'green');
        }
    }

    /**
     * Urutannya adalah urutan foreign key TERBALIK: anak lebih dulu, induk
     * belakangan. Beberapa relasi memang ber-CASCADE, tetapi tidak semuanya —
     * dan mengandalkan cascade membuat urutan yang benar tidak terbaca lagi.
     *
     * @param  list<int> $subconIds
     * @param  list<int> $transactionIds
     * @return array<string, int> tabel => jumlah baris terhapus
     */
    private function purge(\CodeIgniter\Database\BaseConnection $db, array $subconIds, array $transactionIds): array
    {
        $sc = $this->inList($subconIds);
        $tx = $this->inList($transactionIds);

        // Jejak dokumen dihapus lebih dulu: keduanya menunjuk ke dokumen lain
        // tanpa foreign key, jadi tidak ada cascade yang akan mengurusnya.
        $statements = [
            'document_references' => "DELETE FROM document_references
                 WHERE source_document_id IN (SELECT id FROM transactions WHERE id IN {$tx})
                    OR target_document_id  IN (SELECT id FROM transactions WHERE id IN {$tx})
                    OR source_document_code IN (SELECT code FROM material_requests WHERE subcon_id IN {$sc})
                    OR target_document_code IN (SELECT code FROM material_requests WHERE subcon_id IN {$sc})
                    OR source_document_code IN (SELECT code FROM material_issues  WHERE subcon_id IN {$sc})
                    OR target_document_code IN (SELECT code FROM material_issues  WHERE subcon_id IN {$sc})
                    OR source_document_code IN (SELECT code FROM material_returns WHERE subcon_id IN {$sc})
                    OR target_document_code IN (SELECT code FROM material_returns WHERE subcon_id IN {$sc})
                    OR source_document_code IN (SELECT code FROM returs WHERE from_subcon_id IN {$sc} OR to_subcon_id IN {$sc})
                    OR target_document_code IN (SELECT code FROM returs WHERE from_subcon_id IN {$sc} OR to_subcon_id IN {$sc})",

            // Catatan PDF menunjuk dokumen lewat `(document_type, document_id)`
            // tanpa foreign key — sama seperti `document_references` di atas.
            // Tanpa dibersihkan, tiap `demo:reset` meninggalkan satu rujukan
            // menggantung untuk setiap schedule demo yang PDF-nya pernah
            // dibuat, dan `php spark references:validate` melaporkannya sebagai
            // rantai yang putus. Perintah ini berjanji membersihkan sampai
            // pemeriksa-pemeriksa itu tetap cocok; janji itu belum ditepati di
            // sini.
            'document_pdfs' => "DELETE FROM document_pdfs
                 WHERE (document_type = 'transaction' AND document_id IN {$tx})
                    OR document_code IN (SELECT code FROM transactions WHERE id IN {$tx})",

            'audit_logs' => "DELETE FROM audit_logs
                 WHERE subcon_id IN {$sc}
                    OR document_code IN (SELECT code FROM material_requests WHERE subcon_id IN {$sc})
                    OR document_code IN (SELECT code FROM material_issues   WHERE subcon_id IN {$sc})
                    OR document_code IN (SELECT code FROM material_returns  WHERE subcon_id IN {$sc})
                    OR document_code IN (SELECT code FROM returs WHERE from_subcon_id IN {$sc} OR to_subcon_id IN {$sc})
                    OR document_code IN (SELECT code FROM transactions WHERE id IN {$tx})
                    OR (entity_type = 'main_bom' AND entity_id IN (SELECT id FROM main_boms WHERE subcon_id IN {$sc}))",

            // --- pengeluaran & pengembalian material ---
            //
            // WAJIB sebelum `checkups`: `material_issues.checkup_id` menunjuk ke
            // lot produksi, dan Postgres menolak menghapus induk yang masih
            // dirujuk. Urutan terbalik di sini pernah membuat SELURUH
            // pembersihan ter-rollback diam-diam.
            'material_return_items' => "DELETE FROM material_return_items WHERE material_return_id IN (SELECT id FROM material_returns WHERE subcon_id IN {$sc})",
            'material_returns'      => "DELETE FROM material_returns      WHERE subcon_id IN {$sc}",
            'material_issue_items'  => "DELETE FROM material_issue_items  WHERE material_issue_id IN (SELECT id FROM material_issues WHERE subcon_id IN {$sc})",
            'material_issues'       => "DELETE FROM material_issues       WHERE subcon_id IN {$sc}",

            // --- produksi & QC ---
            'ng_checkups'    => "DELETE FROM ng_checkups    WHERE checkup_id IN (SELECT id FROM checkups WHERE transaction_id IN {$tx})",
            'checkup_stages' => "DELETE FROM checkup_stages WHERE checkup_id IN (SELECT id FROM checkups WHERE transaction_id IN {$tx})",
            'checkups'       => "DELETE FROM checkups       WHERE transaction_id IN {$tx}",

            // --- retur (dua arah; keduanya pihak demo) ---
            'retur_details' => "DELETE FROM retur_details WHERE retur_id IN (SELECT id FROM returs WHERE from_subcon_id IN {$sc} OR to_subcon_id IN {$sc})",
            'returs'        => "DELETE FROM returs        WHERE from_subcon_id IN {$sc} OR to_subcon_id IN {$sc}",

            // --- pengiriman barang jadi ---
            'fg_rejections'            => "DELETE FROM fg_rejections            WHERE delivery_product_detail_id IN (SELECT dpd.id FROM delivery_product_details dpd JOIN delivery_products dp ON dp.id = dpd.delivery_product_id WHERE dp.transaction_id IN {$tx})",
            'delivery_product_details' => "DELETE FROM delivery_product_details WHERE delivery_product_id IN (SELECT id FROM delivery_products WHERE transaction_id IN {$tx})",
            'delivery_products'        => "DELETE FROM delivery_products        WHERE transaction_id IN {$tx}",

            // --- pengiriman material ---
            'delivery_material_details' => "DELETE FROM delivery_material_details WHERE delivery_material_id IN (SELECT id FROM delivery_materials WHERE transaction_id IN {$tx})",
            'delivery_materials'        => "DELETE FROM delivery_materials        WHERE transaction_id IN {$tx}",

            // --- PO material (ingat: purchase_order_id menyimpan id TRANSAKSI) ---
            'material_receipt_details' => "DELETE FROM material_receipt_details WHERE material_receipt_id IN (SELECT id FROM material_receipts WHERE material_order_id IN (SELECT id FROM material_orders WHERE purchase_order_id IN {$tx}))",
            'material_receipts'        => "DELETE FROM material_receipts        WHERE material_order_id IN (SELECT id FROM material_orders WHERE purchase_order_id IN {$tx})",
            'stock_reservations'       => "DELETE FROM stock_reservations       WHERE transaction_id IN {$tx}",
            'material_order_details'   => "DELETE FROM material_order_details   WHERE material_order_id IN (SELECT id FROM material_orders WHERE purchase_order_id IN {$tx})",
            'material_orders'          => "DELETE FROM material_orders          WHERE purchase_order_id IN {$tx}",
            'purchase_orders'          => "DELETE FROM purchase_orders          WHERE po_number LIKE '" . DemoScenario::MARKER . "%'",

            // --- permintaan material ---
            'material_request_item_allocations' => "DELETE FROM material_request_item_allocations WHERE material_request_item_id IN (SELECT i.id FROM material_request_items i JOIN material_requests r ON r.id = i.material_request_id WHERE r.subcon_id IN {$sc})",
            'material_request_items'            => "DELETE FROM material_request_items            WHERE material_request_id IN (SELECT id FROM material_requests WHERE subcon_id IN {$sc})",
            'material_requests'                 => "DELETE FROM material_requests                 WHERE subcon_id IN {$sc}",

            // --- schedule & turunannya ---
            'transaction_revision_details'     => "DELETE FROM transaction_revision_details     WHERE transaction_revision_id IN (SELECT id FROM transaction_revisions WHERE transaction_id IN {$tx})",
            'transaction_revisions'            => "DELETE FROM transaction_revisions            WHERE transaction_id IN {$tx}",
            'transaction_detail_bom_snapshots' => "DELETE FROM transaction_detail_bom_snapshots WHERE transaction_detail_id IN (SELECT id FROM transaction_details WHERE transaction_id IN {$tx})",
            'material_transactions'            => "DELETE FROM material_transactions            WHERE transaction_id IN {$tx}",
            'product_transactions'             => "DELETE FROM product_transactions             WHERE transaction_id IN {$tx}",
            'transaction_details'              => "DELETE FROM transaction_details              WHERE transaction_id IN {$tx}",
            'transactions'                     => "DELETE FROM transactions                     WHERE id IN {$tx}",

            // --- PO jasa ---
            'transaction_service_details' => "DELETE FROM transaction_service_details WHERE transaction_service_id IN (SELECT id FROM transaction_services WHERE subcon_id IN {$sc})",
            'transaction_services'        => "DELETE FROM transaction_services        WHERE subcon_id IN {$sc}",

            // --- akuntansi (dinomori sendiri dengan awalan demo) ---
            'jurnal_penutup_detail' => "DELETE FROM jurnal_penutup_detail WHERE jurnal_penutup_id IN (SELECT id FROM jurnal_penutup WHERE no_jurnal LIKE '" . DemoScenario::MARKER . "%')",
            'jurnal_penutup'        => "DELETE FROM jurnal_penutup        WHERE no_jurnal LIKE '" . DemoScenario::MARKER . "%'",
            'jurnal_umum_detail'    => "DELETE FROM jurnal_umum_detail    WHERE jurnal_umum_id IN (SELECT id FROM jurnal_umum WHERE no_jurnal LIKE '" . DemoScenario::MARKER . "%')",
            'jurnal_umum'           => "DELETE FROM jurnal_umum           WHERE no_jurnal LIKE '" . DemoScenario::MARKER . "%'",

            // --- buku besar persediaan ---
            //
            // Mutasi dan proyeksinya HARUS jatuh bersama. Menghapus salah satunya
            // saja meninggalkan selisih yang langsung dilaporkan
            // `php spark inventory:reconcile` — dan selisih itu bukan temuan,
            // melainkan bekas pembersihan yang setengah jalan.
            'inventory_movements' => "DELETE FROM inventory_movements WHERE subcon_id IN {$sc}",
            'main_product_details' => "UPDATE main_product_details
                    SET quantity = 0, quantity_quarantine = 0, quantity_damaged = 0, quantity_rework = 0
                  WHERE subcon_id IN {$sc}",
        ];

        $deleted = [];

        foreach ($statements as $table => $sql) {
            $db->query($sql);

            // Postgres membatalkan SELURUH transaksi begitu satu pernyataan
            // gagal; pernyataan berikutnya lalu "berhasil" dengan 0 baris, dan
            // commit-nya diam-diam menjadi rollback. Tanpa pemeriksaan ini,
            // `demo:reset` akan melaporkan keberhasilan atas pembersihan yang
            // tidak pernah terjadi — persis kesalahan yang §144 peringatkan.
            if ($db->transStatus() === false) {
                throw new RuntimeException(sprintf(
                    'Gagal membersihkan `%s`. Kemungkinan besar urutan penghapusannya melanggar '
                    . 'foreign key: anak harus dihapus sebelum induknya.',
                    $table,
                ));
            }

            $deleted[$table] = $db->affectedRows();
        }

        return $deleted;
    }

    // ---------------------------------------------------------------- bantuan

    /**
     * @param  list<string> $values
     * @return list<int>
     */
    private function idsOf(\CodeIgniter\Database\BaseConnection $db, string $table, string $column, array $values): array
    {
        $rows = $db->table($table)->select('id')->whereIn($column, $values)->get()->getResultArray();

        return array_map(static fn (array $row): int => (int) $row['id'], $rows);
    }

    /** @return list<int> */
    private function demoTransactionIds(\CodeIgniter\Database\BaseConnection $db): array
    {
        $rows = $db->table('transactions')
            ->select('id')
            ->like('code', DemoScenario::MARKER, 'after')
            ->get()->getResultArray();

        return array_map(static fn (array $row): int => (int) $row['id'], $rows);
    }

    /**
     * Daftar id untuk klausa IN.
     *
     * Nilainya sudah berupa int hasil query, bukan masukan pengguna. `(0)` untuk
     * daftar kosong: `IN ()` bukan SQL yang sah, sedangkan `IN (0)` tidak pernah
     * cocok dengan apa pun — dan itulah yang dimaksud.
     *
     * @param list<int> $ids
     */
    private function inList(array $ids): string
    {
        return $ids === [] ? '(0)' : '(' . implode(',', array_map('intval', $ids)) . ')';
    }
}
