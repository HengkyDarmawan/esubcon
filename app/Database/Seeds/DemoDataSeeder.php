<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Database\Seeds\Demo\DemoAccountingSeeder;
use App\Database\Seeds\Demo\DemoAuditTrailSeeder;
use App\Database\Seeds\Demo\DemoCheckupsSeeder;
use App\Database\Seeds\Demo\DemoDeliveryMaterialsSeeder;
use App\Database\Seeds\Demo\DemoDeliveryProductsSeeder;
use App\Database\Seeds\Demo\DemoEmployeesSeeder;
use App\Database\Seeds\Demo\DemoFgReceiptsSeeder;
use App\Database\Seeds\Demo\DemoLegacyCatalogSeeder;
use App\Database\Seeds\Demo\DemoMachinesSeeder;
use App\Database\Seeds\Demo\DemoMainBomsSeeder;
use App\Database\Seeds\Demo\DemoMainPricelistsSeeder;
use App\Database\Seeds\Demo\DemoMainProductsSeeder;
use App\Database\Seeds\Demo\DemoMasterCheckupsSeeder;
use App\Database\Seeds\Demo\DemoMaterialIssuesSeeder;
use App\Database\Seeds\Demo\DemoMaterialOrdersSeeder;
use App\Database\Seeds\Demo\DemoMaterialReceiptsSeeder;
use App\Database\Seeds\Demo\DemoMaterialRequestsSeeder;
use App\Database\Seeds\Demo\DemoMenuCategoriesSeeder;
use App\Database\Seeds\Demo\DemoMenusSeeder;
use App\Database\Seeds\Demo\DemoPermissionsSeeder;
use App\Database\Seeds\Demo\DemoQcAssignmentsSeeder;
use App\Database\Seeds\Demo\DemoQualityWorkflowsSeeder;
use App\Database\Seeds\Demo\DemoRolePermissionsSeeder;
use App\Database\Seeds\Demo\DemoRolesSeeder;
use App\Database\Seeds\Demo\DemoRetursSeeder;
use App\Database\Seeds\Demo\DemoScenario;
use App\Database\Seeds\Demo\DemoSoftDeletesSeeder;
use App\Database\Seeds\Demo\DemoSubconsSeeder;
use App\Database\Seeds\Demo\DemoTransactionServicesSeeder;
use App\Database\Seeds\Demo\DemoTransactionsSeeder;
use App\Database\Seeds\Demo\DemoUnitConversionsSeeder;
use App\Database\Seeds\Demo\DemoUnitsSeeder;
use App\Database\Seeds\Demo\DemoUsersSeeder;
use App\Support\ServiceFactory;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Dataset demo lengkap: pengguna, data master, dan seluruh alur dokumennya.
 *
 *     php spark demo:reset          # bila ingin memulai dari nol
 *     php spark db:seed DemoDataSeeder
 *
 * ---------------------------------------------------------------------------
 * BEDANYA DENGAN `DatabaseSeeder`
 *
 * `DatabaseSeeder` dan 52 seeder yang dipanggilnya adalah SALINAN MENTAH DB lama,
 * dihasilkan `scripts/generate_seeders.php`. Isinya sudah tidak sejalan dengan
 * hasil port: tidak ada peran PRINCIPAL, `admin` justru terikat ke PT IRC,
 * `units` tanpa dimensi maupun satuan dasar, dan hanya lima pengguna.
 *
 * Berkas ini TIDAK mengubah satu pun seeder dump tersebut. Keduanya berdiri
 * sendiri: `DatabaseSeeder` untuk memulihkan keadaan produksi, `DemoDataSeeder`
 * untuk dataset bersih yang bisa dipakai menguji seluruh aplikasi.
 *
 * Jangan menambahkan seeder Demo ke `$map` di `scripts/generate_seeders.php`
 * maupun ke `DatabaseSeeder`: generator menulis ulang kedua berkas itu dari DB
 * live dan akan menghapus entri Demo pada regenerasi berikutnya.
 * ---------------------------------------------------------------------------
 * IDEMPOTENSI: DUA PARUH YANG BERBEDA SIFATNYA
 *
 * Seeder MASTER (menu s.d. pricelist) aman dijalankan berulang: semuanya
 * menyisipkan berdasarkan kunci alami (`subcons.code`, `roles.name`,
 * `units.name`, `users.username`, `main_products.code`) lalu memperbarui bila
 * barisnya sudah ada.
 *
 * Seeder TRANSAKSI tidak bisa demikian. `DocumentCodeService::next()`
 * menerbitkan nomor baru setiap kali dipanggil — itu memang tugasnya — sehingga
 * menjalankannya dua kali menghasilkan dokumen kedua, bukan memperbarui yang
 * pertama. Membuatnya "menimpa" justru akan melanggar §66: dokumen yang sudah
 * terbit tidak disunting diam-diam.
 *
 * Karena itu tiap seeder transaksi memeriksa penandanya sendiri dan keluar lebih
 * awal bila sudah pernah jalan. Untuk membangun ulang dari nol, jalankan
 * `php spark demo:reset` lebih dulu.
 * ---------------------------------------------------------------------------
 * MENU DAN PERMISSION TIDAK MEMAKAI SEEDER DUMP
 *
 * `MenusSeeder` dan `PermissionsSeeder` menulis id eksplisit 1..28 dan 1..144,
 * sedangkan migration `2026-08-29-270000_AddMaterialRequestMenu` kini sudah
 * menyisipkan menu lebih dulu — keduanya langsung bentrok `pk_menus` di database
 * yang baru dimigrasi. `DemoMenusSeeder` dan `DemoPermissionsSeeder` memuat
 * katalog yang sama persis, hanya dikunci `menus.code` + `permissions.name`
 * sehingga hidup berdampingan dengan baris bikinan migration.
 * ---------------------------------------------------------------------------
 */
final class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // ---------------------------------------------------------- otorisasi
        $this->call(DemoMenusSeeder::class);            // kode menu = kunci otorisasi
        $this->call(DemoPermissionsSeeder::class);      // butuh menus
        $this->call(DemoMenuCategoriesSeeder::class);   // butuh menus
        $this->call(DemoSubconsSeeder::class);          // perusahaan
        $this->call(DemoUnitsSeeder::class);            // satuan + dimensi
        $this->call(DemoUnitConversionsSeeder::class);  // butuh units
        $this->call(DemoRolesSeeder::class);            // peran + role_type
        $this->call(DemoUsersSeeder::class);            // butuh roles + subcons
        $this->call(DemoRolePermissionsSeeder::class);  // butuh roles + permissions

        // -------------------------------------------------------- data master
        $this->call(DemoEmployeesSeeder::class);         // butuh users (created_by)
        $this->call(DemoMachinesSeeder::class);          // butuh users (created_by)
        $this->call(DemoQualityWorkflowsSeeder::class);  // wajib sebelum checkup
        $this->call(DemoQcAssignmentsSeeder::class);     // petugas tiap tahap QC
        $this->call(DemoMasterCheckupsSeeder::class);    // katalog alasan NG
        $this->call(DemoMainProductsSeeder::class);      // katalog + saldo awal (ledger)
        $this->call(DemoLegacyCatalogSeeder::class);     // products/materials/services
        $this->call(DemoMainBomsSeeder::class);          // butuh main_products
        $this->call(DemoMainPricelistsSeeder::class);    // butuh main_products

        // ---------------------------------------------------------- transaksi
        //
        // Urutannya mengikuti ketergantungan DATA, yang di dua tempat berbeda
        // dari urutan waktu di lapangan:
        //
        // - pengeluaran material dicatat SETELAH lot produksi, karena
        //   `material_issues.checkup_id` menuntut lotnya sudah ada (§42);
        // - retur dicatat setelah penerimaan FG, karena sebagiannya lahir dari
        //   keputusan atas barang tolak (§58).
        $this->call(DemoTransactionsSeeder::class);         // schedule = akar semuanya
        $this->call(DemoMaterialRequestsSeeder::class);     // butuh schedule
        $this->call(DemoMaterialOrdersSeeder::class);       // butuh schedule + permintaan
        $this->call(DemoDeliveryMaterialsSeeder::class);    // butuh PO + stok IRC
        $this->call(DemoMaterialReceiptsSeeder::class);     // butuh PO
        $this->call(DemoCheckupsSeeder::class);             // butuh workflow + stok
        $this->call(DemoMaterialIssuesSeeder::class);       // butuh checkup
        $this->call(DemoDeliveryProductsSeeder::class);     // butuh stok FG hasil QC
        $this->call(DemoFgReceiptsSeeder::class);           // butuh pengiriman FG
        $this->call(DemoRetursSeeder::class);               // butuh penolakan FG
        $this->call(DemoTransactionServicesSeeder::class);  // PO jasa, berdiri sendiri
        $this->call(DemoAccountingSeeder::class);           // jurnal, berdiri sendiri
        $this->call(DemoAuditTrailSeeder::class);           // riwayat lama

        // Paling akhir: menandai baris terhapus setelah semua yang lain jadi.
        $this->call(DemoSoftDeletesSeeder::class);

        $this->report();
    }

    /**
     * Ringkasan hasil. Seeder yang selesai diam-diam memaksa orang membuka DB
     * hanya untuk tahu cara masuk — dan, kini, untuk tahu apa saja yang jadi.
     */
    private function report(): void
    {
        $this->reportCredentials();
        $this->reportSchedules();
        $this->reportDocuments();
        $this->reportIntegrity();
    }

    private function reportCredentials(): void
    {
        $rows = $this->db->table('users u')
            ->select('u.username, r.name AS role, r.role_type, s.name AS company, s.main,
                      su.status, u.deleted_at')
            ->join('roles r', 'r.id = u.role_id', 'left')
            ->join('subcon_users su', 'su.user_id = u.id', 'left')
            ->join('subcons s', 's.id = su.subcon_id', 'left')
            ->whereIn('u.username', DemoUsersSeeder::usernames())
            ->orderBy('u.id')
            ->get()
            ->getResultArray();

        CLI::newLine();
        CLI::write('Dataset demo siap. Kata sandi semua pengguna: ' . DemoUsersSeeder::PASSWORD, 'green');
        CLI::newLine();
        CLI::table(
            array_map(static function (array $r): array {
                $note = match (true) {
                    $r['deleted_at'] !== null    => 'dihapus',
                    $r['status'] === 'banned'    => 'diblokir',
                    ((int) ($r['main'] ?? 0)) === 1 => 'induk',
                    default                      => '',
                };

                return [
                    $r['username'],
                    $r['role'] ?? '-',
                    $r['role_type'] ?? '-',
                    $r['company'] ?? '(tanpa perusahaan)',
                    $note,
                ];
            }, $rows),
            ['username', 'role', 'role_type', 'perusahaan', 'catatan'],
        );
    }

    /**
     * Sebaran status schedule.
     *
     * Statusnya DITURUNKAN, bukan disimpan (§19, §70) — jadi tabel ini sekaligus
     * membuktikan bahwa dokumen turunannya benar-benar terbentuk. Kalau
     * COMPLETED atau IN_PROGRESS tidak muncul, ada seeder yang gagal diam-diam.
     */
    private function reportSchedules(): void
    {
        $ids = $this->db->table('transactions')
            ->select('id')
            ->like('code', DemoScenario::MARKER, 'after')
            ->get()->getResultArray();

        if ($ids === []) {
            return;
        }

        $statuses = ServiceFactory::scheduleLifecycleService()
            ->statusFor(array_map(static fn (array $r): int => (int) $r['id'], $ids));

        $counts = [];

        foreach ($statuses as $status) {
            $label           = $status->value;
            $counts[$label]  = ($counts[$label] ?? 0) + 1;
        }

        ksort($counts);

        CLI::newLine();
        CLI::write('Status schedule (diturunkan, bukan disimpan):', 'yellow');
        CLI::table(
            array_map(static fn (string $k, int $v): array => [$k, (string) $v], array_keys($counts), $counts),
            ['status', 'jumlah'],
        );
    }

    /** Berapa dokumen yang terbentuk per jenis. */
    private function reportDocuments(): void
    {
        $rows = [];

        foreach ($this->documentCounts() as $label => $count) {
            $rows[] = [$label, (string) $count];
        }

        CLI::newLine();
        CLI::write('Dokumen yang terbentuk:', 'yellow');
        CLI::table($rows, ['jenis', 'jumlah']);
    }

    /** @return array<string, int> */
    private function documentCounts(): array
    {
        $subconIds = array_map(
            static fn (array $r): int => (int) $r['id'],
            $this->db->table('subcons')
                ->select('id')
                ->whereIn('code', [DemoScenario::IRC, DemoScenario::WKI, DemoScenario::NEXA])
                ->get()->getResultArray(),
        );

        $byTransaction = static fn (string $table): string => "SELECT COUNT(*) AS n FROM {$table} x
             JOIN transactions t ON t.id = x.transaction_id
            WHERE t.code LIKE '" . DemoScenario::MARKER . "%'";

        $ids = $subconIds === [] ? '(0)' : '(' . implode(',', $subconIds) . ')';

        $queries = [
            'schedule'            => "SELECT COUNT(*) AS n FROM transactions WHERE code LIKE '" . DemoScenario::MARKER . "%'",
            'permintaan material' => "SELECT COUNT(*) AS n FROM material_requests WHERE subcon_id IN {$ids}",
            'PO material'         => "SELECT COUNT(*) AS n FROM material_orders mo JOIN transactions t ON t.id = mo.purchase_order_id WHERE t.code LIKE '" . DemoScenario::MARKER . "%'",
            'tanda terima PO'     => "SELECT COUNT(*) AS n FROM material_receipts mr JOIN material_orders mo ON mo.id = mr.material_order_id JOIN transactions t ON t.id = mo.purchase_order_id WHERE t.code LIKE '" . DemoScenario::MARKER . "%'",
            'surat jalan material' => $byTransaction('delivery_materials'),
            'lot produksi'         => $byTransaction('checkups'),
            'pengeluaran material' => "SELECT COUNT(*) AS n FROM material_issues WHERE subcon_id IN {$ids}",
            'pengembalian material' => "SELECT COUNT(*) AS n FROM material_returns WHERE subcon_id IN {$ids}",
            'surat jalan FG'       => $byTransaction('delivery_products'),
            'barang tolak FG'      => "SELECT COUNT(*) AS n FROM fg_rejections fr JOIN delivery_product_details d ON d.id = fr.delivery_product_detail_id JOIN delivery_products dp ON dp.id = d.delivery_product_id JOIN transactions t ON t.id = dp.transaction_id WHERE t.code LIKE '" . DemoScenario::MARKER . "%'",
            'retur'                => "SELECT COUNT(*) AS n FROM returs WHERE from_subcon_id IN {$ids} OR to_subcon_id IN {$ids}",
            'PO jasa'              => "SELECT COUNT(*) AS n FROM transaction_services WHERE code LIKE '" . DemoScenario::MARKER . "%'",
            'jurnal umum'          => "SELECT COUNT(*) AS n FROM jurnal_umum WHERE no_jurnal LIKE '" . DemoScenario::MARKER . "%'",
            'mutasi persediaan'    => "SELECT COUNT(*) AS n FROM inventory_movements WHERE subcon_id IN {$ids}",
            'jejak audit'          => "SELECT COUNT(*) AS n FROM audit_logs",
        ];

        $counts = [];

        foreach ($queries as $label => $sql) {
            $counts[$label] = (int) $this->db->query($sql)->getRowArray()['n'];
        }

        return $counts;
    }

    /**
     * Pemeriksaan terakhir: saldo stok harus cocok dengan buku besarnya.
     *
     * Ini bukan hiasan. Kalau ada seeder yang memotong stok tanpa melewati
     * `InventoryService`, di sinilah ketahuannya — sebelum orang terlanjur
     * memakai datasetnya untuk menguji hal lain (§87, §123).
     */
    private function reportIntegrity(): void
    {
        $differences = ServiceFactory::inventoryService()->reconcile();

        CLI::newLine();

        if ($differences === []) {
            CLI::write('Saldo stok cocok dengan buku besar pada setiap kondisi.', 'green');
            CLI::write('Periksa ulang kapan saja dengan `php spark inventory:reconcile`.', 'dark_gray');

            return;
        }

        CLI::error(sprintf(
            '%d baris stok TIDAK cocok dengan buku besar. Jalankan `php spark inventory:reconcile` '
            . 'untuk rinciannya — dataset ini belum layak dipakai menguji.',
            count($differences),
        ));
    }
}
