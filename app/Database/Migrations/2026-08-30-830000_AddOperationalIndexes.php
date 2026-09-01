<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Indeks pada kolom yang benar-benar dibaca (AUDIT_AND_REFACTOR.md §86, §122).
 *
 * Tabel yang lahir sejak port 6 sudah terindeks sesuai pola querynya —
 * `inventory_movements`, `audit_logs`, `material_requests`, dan seterusnya.
 * Seluruh tabel warisan `InitialSchema` **tidak punya satu pun indeks sekunder**:
 * yang ada hanya primary key, ditambah sepuluh indeks pada `returs`,
 * `retur_details`, dan `stock_reservations`.
 *
 * Akibatnya setiap penyaringan berdasar pemilik atau induk adalah pemindaian
 * tabel penuh. Dua di antaranya berjalan pada jalur terpanas yang ada:
 *
 *   - `subcon_users.user_id` dibaca `CompanyScopeService::resolve()` pada
 *     **setiap permintaan** — ia yang menentukan data siapa yang boleh dilihat;
 *   - `main_product_details (subcon_id, main_product_id)` dibaca
 *     `InventoryService::resolveDetailId()` pada **setiap posting ledger**.
 *
 * §86 melarang menambah indeks membabi buta, jadi daftar di bawah tidak disusun
 * dari daftar kolom melainkan dari **pemanggil yang nyata** — masing-masing
 * disebutkan di komentarnya. Kolom yang sudah tercakup unique index tidak
 * diulang: `transactions.code` (port 35) dan `material_order_details
 * (material_order_id, …)` (partial unique) sudah terlayani.
 *
 * Indeks komposit ditulis dengan kolom yang paling menyempitkan lebih dulu,
 * sehingga ia juga melayani query yang hanya memakai kolom pertama.
 */
final class AddOperationalIndexes extends Migration
{
    /**
     * @var list<array{name: string, table: string, columns: string, why: string}>
     */
    private const INDEXES = [
        // Dibaca pada SETIAP permintaan, saat menentukan scope pengguna.
        ['name' => 'idx_subcon_users_user', 'table' => 'subcon_users', 'columns' => 'user_id',
         'why' => 'CompanyScopeService::resolve()'],

        // Dibaca pada SETIAP posting ledger, dan pada setiap pembacaan saldo.
        ['name' => 'idx_mpd_subcon_product', 'table' => 'main_product_details', 'columns' => 'subcon_id, main_product_id',
         'why' => 'InventoryService::resolveDetailId(), balance()'],
        ['name' => 'idx_mpd_product', 'table' => 'main_product_details', 'columns' => 'main_product_id',
         'why' => 'pembacaan balik dari produk ke seluruh subcon'],

        // Penyaringan kepemilikan pada daftar schedule (§5).
        ['name' => 'idx_transactions_subcon', 'table' => 'transactions', 'columns' => 'subcon_id',
         'why' => 'CompanyScopeService::applySubconFilter()'],
        ['name' => 'idx_transaction_details_tx', 'table' => 'transaction_details', 'columns' => 'transaction_id',
         'why' => 'setiap pembacaan schedule beserta barisnya'],

        // Daur hidup schedule & penjagaan penghapusan (port 36).
        ['name' => 'idx_checkups_tx', 'table' => 'checkups', 'columns' => 'transaction_id',
         'why' => 'ScheduleLifecycleService::hasStarted(), downstreamOf()'],
        ['name' => 'idx_checkups_product', 'table' => 'checkups', 'columns' => 'product_id',
         'why' => 'agregasi produksi per produk'],

        // Pengiriman: dari schedule ke surat jalannya, lalu ke barisnya.
        ['name' => 'idx_dm_tx', 'table' => 'delivery_materials', 'columns' => 'transaction_id',
         'why' => 'daftar surat jalan per schedule'],
        ['name' => 'idx_dmd_delivery', 'table' => 'delivery_material_details', 'columns' => 'delivery_material_id',
         'why' => 'pembacaan baris surat jalan'],
        ['name' => 'idx_dmd_tx_material', 'table' => 'delivery_material_details', 'columns' => 'transaction_id, material_id',
         'why' => 'DeliveryMaterial::getRemainingDeliveryQty()'],

        ['name' => 'idx_dp_tx', 'table' => 'delivery_products', 'columns' => 'transaction_id',
         'why' => 'daftar surat jalan FG per schedule'],
        ['name' => 'idx_dpd_delivery', 'table' => 'delivery_product_details', 'columns' => 'delivery_product_id',
         'why' => 'pembacaan baris surat jalan FG'],
        ['name' => 'idx_dpd_tx', 'table' => 'delivery_product_details', 'columns' => 'transaction_id',
         'why' => 'FgAvailabilityService, FgReceiptService::fulfillmentOf()'],

        // PO material: dari schedule ke PO, lalu ke barisnya.
        ['name' => 'idx_mo_po', 'table' => 'material_orders', 'columns' => 'purchase_order_id',
         'why' => 'MaterialOrderModel::getOrdersByPO()'],
        ['name' => 'idx_mod_material', 'table' => 'material_order_details', 'columns' => 'material_id',
         'why' => 'MaterialReceiptService::outstandingByOrderLine()'],

        // Potret snapshot per schedule; ikut terangkat saat schedule dihapus.
        ['name' => 'idx_mt_tx', 'table' => 'material_transactions', 'columns' => 'transaction_id',
         'why' => 'MaterialOrderModel subquery harga, penghapusan schedule'],
        ['name' => 'idx_pt_tx', 'table' => 'product_transactions', 'columns' => 'transaction_id',
         'why' => 'idem'],

        // Penyaringan kepemilikan pada master per subcon.
        ['name' => 'idx_materials_subcon', 'table' => 'materials', 'columns' => 'subcon_id',
         'why' => 'daftar material per subcon'],
        ['name' => 'idx_products_subcon', 'table' => 'products', 'columns' => 'subcon_id',
         'why' => 'daftar produk per subcon'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $index) {
            if (! $this->db->tableExists($index['table'])) {
                continue;
            }

            // `IF NOT EXISTS` supaya migration ini aman dijalankan ulang, dan
            // supaya database yang sudah terlanjur punya indeks serupa tidak
            // menggagalkannya.
            $this->db->query(
                "CREATE INDEX IF NOT EXISTS {$index['name']}
                 ON {$index['table']} ({$index['columns']})"
            );
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $index) {
            $this->db->query("DROP INDEX IF EXISTS {$index['name']}");
        }
    }
}
