<?php

declare(strict_types=1);

namespace Config;

use App\Services\CompanyScopeService;
use CodeIgniter\Config\BaseConfig;

/**
 * Peta akses aplikasi: menu apa yang ada, di kategori mana, izin apa yang
 * tersedia untuknya, dan kedudukan mana yang memegangnya
 * (AUDIT_AND_REFACTOR.md §4, §5).
 *
 * ---------------------------------------------------------------------------
 * KENAPA BERKAS INI ADA
 *
 * Sampai sekarang jawaban atas "role ini boleh apa" tersebar di lima tempat:
 * `MenusSeeder`/`PermissionsSeeder`/`RolePermissionsSeeder` dump lama, empat
 * seeder demo yang masing-masing memegang salinannya sendiri, dan sejumlah
 * migration yang menambal sepotong-sepotong. Tidak ada satu pun di antaranya
 * yang berwenang, sehingga keduanya menyimpang tanpa ada yang tahu — dan
 * gejalanya muncul sebagai menu yang tampil pada role yang tidak seharusnya.
 *
 * Berkas ini yang berwenang. `AccessMapInstaller` memasangnya, seeder demo dan
 * migration sama-sama memanggil pemasang itu, dan `php spark access:audit`
 * membuktikan database tidak menyimpang darinya.
 * ---------------------------------------------------------------------------
 * DIKUNCI `role_type`, BUKAN NAMA ROLE
 *
 * Nama role adalah DATA: ia dapat diubah lewat layar Roles kapan saja. Kode
 * yang mencocokkan nama karena itu selalu berumur pendek — dan akibatnya sudah
 * terlihat pada `app/Views/dashboards/index.php`, yang bercabang pada
 * `session('role')` dan karenanya tidak punya blok sama sekali untuk role
 * `principal` yang lahir belakangan.
 *
 * `roles.role_type` diisi migration `2026-08-29-110000_AddRoleTypeToRoles` dan
 * sudah menjadi dasar `CompanyScopeService`. Mengunci hibah ke sana berarti
 * role baru bernama apa pun langsung menerima hak yang benar.
 * ---------------------------------------------------------------------------
 * KEDUDUKAN TETAP DIPERIKSA TERPISAH
 *
 * Peta ini menjawab "pekerja jenis ini boleh apa". Ia TIDAK menjawab "dan dari
 * pihak mana" — itu tetap milik `Config\CompanyPermissions::$principalOnly`,
 * yang diperiksa `user_permission()` pada saat izin dipakai. Keduanya
 * diperlukan dan tidak saling menggantikan (§141):
 *
 *     izin efektif = hak role_type  ∩  sisi yang boleh menjalankannya
 * ---------------------------------------------------------------------------
 */
class AccessMap extends BaseConfig
{
    // ------------------------------------------------------------- kategori

    /** Kategori sidebar => urutan tampilnya. */
    public array $categories = [
        'Transaksi'   => 1,
        'Master Data' => 2,
        'Akuntansi'   => 3,
        'Pengaturan'  => 4,
    ];

    // ----------------------------------------------------------------- menu

    /**
     * Seluruh menu aplikasi.
     *
     * `code` adalah kunci otorisasi: `user_permission('transactions.view')`
     * memecahnya menjadi kode menu + nama izin, dan ratusan route memakainya
     * sebagai `'filter' => 'permission:transactions.view'`. Salah kode berarti
     * layarnya tidak dapat dibuka siapa pun.
     *
     * `category` bernilai `null` untuk menu yang sengaja tidak muncul di
     * sidebar. Barisnya tetap harus ada: izinnya masih dipakai route, dan
     * layarnya masih dicapai lewat tautan dari layar lain.
     *
     * Urutan di dalam satu kategori mengikuti urutan baris di bawah ini —
     * memindahkan satu baris sudah cukup untuk mengubah urutan sidebar.
     *
     * @var array<string, array{name: string, route: string, icon: string, active: bool, category: string|null}>
     */
    public array $menus = [
        // ------------------------------------------------------- Transaksi
        'dashboard'            => ['name' => 'Dashboard',            'route' => 'dashboard.index',                'icon' => 'fas fa-home',           'active' => true,  'category' => 'Transaksi'],
        'transactions'         => ['name' => 'Transaction',          'route' => 'dashboard.transactions',         'icon' => 'fas fa-truck',          'active' => true,  'category' => 'Transaksi'],
        'transaction_material' => ['name' => 'Transaction Material', 'route' => 'dashboard.transaction_material', 'icon' => 'fas fa-circle',         'active' => true,  'category' => 'Transaksi'],
        'material_requests'    => ['name' => 'Permintaan Material',  'route' => 'material_requests.index',        'icon' => 'fas fa-clipboard-list', 'active' => true,  'category' => 'Transaksi'],
        'deliverymaterials'    => ['name' => 'Delivery Material',    'route' => 'dashboard.deliverymaterials',    'icon' => 'fas fa-car',            'active' => true,  'category' => 'Transaksi'],
        'material_issues'      => ['name' => 'Pengeluaran Material', 'route' => 'material_issues.index',          'icon' => 'fas fa-dolly',          'active' => true,  'category' => 'Transaksi'],
        'checkups'             => ['name' => 'Checkups',             'route' => 'dashboard.checkups',             'icon' => 'fas fa-concierge-bell', 'active' => true,  'category' => 'Transaksi'],
        'deliveryproducts'     => ['name' => 'Delivery Product',     'route' => 'dashboard.deliveryproducts',     'icon' => 'fas fa-truck',          'active' => true,  'category' => 'Transaksi'],
        'retur'                => ['name' => 'Retur',                'route' => 'dashboard.retur',                'icon' => 'fas fa-undo',           'active' => true,  'category' => 'Transaksi'],
        'transactionservice'   => ['name' => 'PO Jasa',              'route' => 'dashboard.transaction_service',  'icon' => 'fas fa-file-invoice',   'active' => true,  'category' => 'Transaksi'],
        'schedules'            => ['name' => 'Schedule',             'route' => 'dashboard.schedules',            'icon' => 'fas fa-calendar-alt',   'active' => true,  'category' => 'Transaksi'],
        'reports'              => ['name' => 'Report',               'route' => 'reports.index',                  'icon' => 'fas fa-book',           'active' => true,  'category' => 'Transaksi'],

        // ----------------------------------------------------- Master Data
        'mainproduct'          => ['name' => 'Main Product',         'route' => 'dashboard.main_product',         'icon' => 'fas fa-box',            'active' => true,  'category' => 'Master Data'],
        'mainbom'              => ['name' => 'Main Bom',             'route' => 'dashboard.main_bom',             'icon' => 'fas fa-book',           'active' => true,  'category' => 'Master Data'],
        'mainpricelist'        => ['name' => 'Main Pricelist',       'route' => 'dashboard.main_pricelist',       'icon' => 'fas fa-tags',           'active' => true,  'category' => 'Master Data'],
        'quality_workflows'    => ['name' => 'Alur QC',              'route' => 'quality_workflows.index',        'icon' => 'fas fa-tasks',          'active' => true,  'category' => 'Master Data'],
        'master_checkups'      => ['name' => 'Master Checkup',       'route' => 'dashboard.master_checkups',      'icon' => 'fas fa-clipboard-check','active' => true,  'category' => 'Master Data'],
        // Diaktifkan: di sinilah karyawan dan akun QC-nya dibuat, dan tanpa
        // muncul di sidebar layar itu tidak dapat dicapai siapa pun.
        'employees'            => ['name' => 'Employees',            'route' => 'dashboard.employee',             'icon' => 'fas fa-id-card',        'active' => true,  'category' => 'Master Data'],
        'subcons'              => ['name' => 'Company',              'route' => 'dashboard.subcons',              'icon' => 'fas fa-handshake',      'active' => true,  'category' => 'Master Data'],
        'units'                => ['name' => 'Units',                'route' => 'dashboard.units',                'icon' => 'fas fa-ruler-combined', 'active' => true,  'category' => 'Master Data'],
        'machines'             => ['name' => 'Machines',             'route' => 'dashboard.machine',              'icon' => 'fas fa-cogs',           'active' => true,  'category' => 'Master Data'],

        // ------------------------------------------------------- Akuntansi
        'jurnal_umum'          => ['name' => 'Jurnal Umum',          'route' => 'dashboard.jurnal_umum',          'icon' => 'fas fa-book-open',      'active' => true,  'category' => 'Akuntansi'],
        'buku_besar'           => ['name' => 'Buku Besar',           'route' => 'dashboard.buku_besar',           'icon' => 'fas fa-file-alt',       'active' => true,  'category' => 'Akuntansi'],
        'jurnal_penutup'       => ['name' => 'Jurnal Penutup',       'route' => 'dashboard.jurnal_penutup',       'icon' => 'fas fa-file-signature', 'active' => true,  'category' => 'Akuntansi'],

        // ------------------------------------------------------ Pengaturan
        'users'                => ['name' => 'Users',                'route' => 'dashboard.users',                'icon' => 'fas fa-users',          'active' => true,  'category' => 'Pengaturan'],
        'roles'                => ['name' => 'Roles',                'route' => 'dashboard.roles',                'icon' => 'fas fa-user-shield',    'active' => true,  'category' => 'Pengaturan'],
        'permissions'          => ['name' => 'Permissions',          'route' => 'dashboard.permissions',          'icon' => 'fas fa-key',            'active' => true,  'category' => 'Pengaturan'],
        'menucategories'       => ['name' => 'Menu Categories',      'route' => 'dashboard.menucategories',       'icon' => 'fas fa-sitemap',        'active' => true,  'category' => 'Pengaturan'],
        'loghistory'           => ['name' => 'Log History',          'route' => 'dashboard.loghistory',           'icon' => 'fas fa-list',           'active' => true,  'category' => 'Pengaturan'],
        'audit_logs'           => ['name' => 'Jejak Audit',          'route' => 'audit_logs.index',               'icon' => 'fas fa-history',        'active' => true,  'category' => 'Pengaturan'],

        // ------------------------------------- sengaja di luar sidebar
        // Disembunyikan oleh 2026-06-17-020000_HideMenusAndReorganizeSidebar,
        // tetapi izinnya masih dipakai route dan layarnya masih dicapai lewat
        // tautan dari layar lain — jadi barisnya tetap harus ada.
        'services'             => ['name' => 'Services',               'route' => 'dashboard.services',                'icon' => 'fas fa-concierge-bell', 'active' => false, 'category' => null],
        'products'             => ['name' => 'Products',               'route' => 'dashboard.products',                'icon' => 'fas fa-box',            'active' => false, 'category' => null],
        'materials'            => ['name' => 'Materials',              'route' => 'dashboard.materials',               'icon' => 'fas fa-cubes',          'active' => false, 'category' => null],
        'pricelists'           => ['name' => 'Pricelists',             'route' => 'dashboard.pricelists',              'icon' => 'fas fa-tags',           'active' => false, 'category' => null],
        'mainpricelistservice' => ['name' => 'Main Pricelist Service', 'route' => 'dashboard.main_pricelist_service',  'icon' => 'fas fa-circle',         'active' => false, 'category' => null],
        'employees'            => ['name' => 'Employees',              'route' => 'dashboard.employee',                'icon' => 'fas fa-users',          'active' => false, 'category' => null],
        'menu'                 => ['name' => 'Menu',                   'route' => 'dashboard.menu',                    'icon' => 'fas fa-sitemap',        'active' => false, 'category' => null],
    ];

    // ------------------------------------------------------------- katalog

    /**
     * Izin yang TERSEDIA untuk tiap menu — daftar yang boleh diberikan, bukan
     * pemberiannya. Pemberiannya ada di `$grants`.
     *
     * Nama yang sah dibatasi `permission_options()`
     * (app/Helpers/permission_helper.php).
     *
     * @var array<string, list<string>>
     */
    public array $permissions = [
        'dashboard'            => ['view'],
        'transactions'         => ['view', 'create', 'edit', 'delete', 'export', 'material', 'approve', 'force_delete'],
        'transaction_material' => ['view', 'create', 'edit', 'delete', 'material', 'export', 'approve', 'force_delete'],
        'material_requests'    => ['view', 'create', 'edit', 'approve'],
        'deliverymaterials'    => ['view', 'create', 'edit', 'delete', 'process'],
        'material_issues'      => ['view', 'create'],

        // `process2` sengaja TIDAK ada di sini. Tahap QC mana yang boleh
        // dijalankan seseorang bukan urusan nama izin — ia ditentukan penugasan
        // per tahap di `quality_workflow_step_users`, karena jumlah tahap
        // berbeda-beda per perusahaan (§45). `process` berarti "orang ini
        // bertugas QC"; tahap mana dijawab penugasannya.
        'checkups'             => ['view', 'create', 'edit', 'delete', 'process'],

        'deliveryproducts'     => ['view', 'create', 'edit', 'delete', 'process'],
        'retur'                => ['view', 'create', 'edit', 'delete', 'process', 'approve'],
        'transactionservice'   => ['view', 'create', 'delete', 'force_delete'],
        'schedules'            => ['view'],
        'reports'              => ['view'],

        'mainproduct'          => ['view', 'create', 'edit', 'delete', 'import', 'manage', 'force_delete', 'restore'],
        'mainbom'              => ['view', 'create', 'edit', 'delete', 'import', 'manage', 'force_delete', 'restore'],
        'mainpricelist'        => ['view', 'create', 'edit', 'delete', 'import', 'manage', 'force_delete', 'restore'],
        'mainpricelistservice' => ['view', 'create', 'edit', 'delete', 'import', 'manage'],
        'quality_workflows'    => ['view', 'edit'],
        'master_checkups'      => ['view', 'create', 'edit', 'delete'],
        'subcons'              => ['view', 'create', 'edit', 'delete', 'process', 'force_delete', 'restore'],
        'units'                => ['view', 'create', 'edit', 'delete', 'process', 'force_delete', 'restore'],
        'machines'             => ['view', 'create', 'edit', 'delete', 'force_delete', 'restore'],
        // `manage` = menerbitkan/mencabut AKUN LOGIN karyawan. Dipisah dari
        // `create` supaya "boleh mendata karyawan" dan "boleh menerbitkan akun"
        // dapat dibedakan tanpa mengubah kode — keduanya berbeda beratnya.
        'employees'            => ['view', 'create', 'edit', 'delete', 'manage'],
        'products'             => ['view', 'create', 'edit', 'delete', 'process', 'import'],
        'materials'            => ['view', 'create', 'edit', 'delete', 'import'],
        'pricelists'           => ['view', 'create', 'edit', 'delete', 'import'],
        'services'             => ['view', 'create', 'edit', 'delete'],

        'jurnal_umum'          => ['view', 'create', 'edit', 'delete'],
        'buku_besar'           => ['view'],
        'jurnal_penutup'       => ['view', 'generate', 'confirm'],

        'users'                => ['view', 'create', 'edit', 'delete', 'force_delete', 'restore'],
        'roles'                => ['view', 'create', 'edit', 'delete', 'force_delete', 'restore'],
        'permissions'          => ['view', 'process'],
        'menu'                 => ['view', 'create', 'edit', 'delete', 'process'],
        'menucategories'       => ['view', 'create', 'edit', 'delete', 'process', 'manage'],
        'loghistory'           => ['view'],
        'audit_logs'           => ['view'],
    ];

    // -------------------------------------------------------------- hibah

    /**
     * Siapa memegang apa, dikunci `roles.role_type`.
     *
     * `'*'` berarti seluruh katalog. Selain itu, daftar `'menucode.izin'`
     * yang bentuknya sama persis dengan yang dicek `user_permission()`.
     *
     * @var array<string, list<string>|string>
     */
    public array $grants = [
        /**
         * §4: konfigurasi sistem, administrasi master, pengelolaan pengguna
         * dan perusahaan, serta keterlihatan jejak audit.
         *
         * Super Admin BUKAN pengguna operasional PT IRC — pemisahan yang §4
         * sebut wajib. Bahwa ia melihat seluruh data adalah urusan
         * `CompanyScopeService::canSeeAllSubcons()`, bukan urusan kedudukan:
         * ia tetap gagal pada izin `principalOnly` seperti
         * `deliveryproducts.process`, dan itu memang disengaja.
         */
        CompanyScopeService::ROLE_SUPER_ADMIN => '*',

        /**
         * Pengguna operasional PT IRC (§4 baris 293-311).
         *
         * Yang sengaja TIDAK ada di sini:
         *
         *   - `deliveryproducts.create/edit/delete` — surat jalan FG diterbitkan
         *     PENERIMA kerja. Pemberi kerja menerimanya (`process`), dan
         *     memutuskan barang tolak. Sebelumnya principal memegang ketiganya,
         *     sehingga bisa membuat pengiriman atas nama subcon.
         *   - `products/materials/pricelists/services` selain `view` — katalog
         *     itu milik per-subcon (`subcon_id`); master pemberi kerja ada di
         *     `mainproduct`/`mainbom`/`mainpricelist`.
         *   - administrasi sistem (`users`, `roles`, `menu`, `permissions`,
         *     `menucategories`), `loghistory`, `audit_logs`, dan seluruh
         *     `force_delete`/`restore` — §4 menaruhnya di SUPER_ADMIN.
         */
        CompanyScopeService::ROLE_PRINCIPAL => [
            'dashboard.view', 'schedules.view', 'reports.view',

            // Menyusun dan merilis schedule.
            'transactions.view', 'transactions.create', 'transactions.edit', 'transactions.delete',
            'transactions.export', 'transactions.approve', 'transactions.material',
            'transaction_material.view', 'transaction_material.create', 'transaction_material.edit',
            'transaction_material.delete', 'transaction_material.export', 'transaction_material.approve',
            'transaction_material.material',

            // Master produk, resep, dan harga.
            'mainproduct.view', 'mainproduct.create', 'mainproduct.edit', 'mainproduct.delete',
            'mainproduct.import', 'mainproduct.manage',
            'mainbom.view', 'mainbom.create', 'mainbom.edit', 'mainbom.delete',
            'mainbom.import', 'mainbom.manage',
            'mainpricelist.view', 'mainpricelist.create', 'mainpricelist.edit', 'mainpricelist.delete',
            'mainpricelist.import', 'mainpricelist.manage',
            'mainpricelistservice.view', 'mainpricelistservice.create', 'mainpricelistservice.edit',
            'mainpricelistservice.delete', 'mainpricelistservice.import', 'mainpricelistservice.manage',

            // §114: IRC menyetujui permintaan material dan menerapkan MOQ.
            'material_requests.view', 'material_requests.approve',

            // Mengirim material, lalu memeriksa pemakaiannya di subcon.
            'deliverymaterials.view', 'deliverymaterials.create', 'deliverymaterials.edit',
            'deliverymaterials.delete', 'deliverymaterials.process',
            'material_issues.view',

            // §56-§58: menerima FG dan memutuskan barang tolak. `process`
            // memang `principalOnly`, jadi pemberiannya di sini dan
            // pemeriksaan kedudukannya saling melengkapi, bukan bertumpuk.
            'deliveryproducts.view', 'deliveryproducts.process',
            'retur.view', 'retur.create', 'retur.edit', 'retur.delete', 'retur.process', 'retur.approve',

            // §45, §51: standar pemeriksaan ditetapkan pemberi kerja — termasuk
            // menugaskan petugas tiap tahap. `quality_workflows.edit` juga
            // `principalOnly`; sebelum ini tidak satu pun role memegangnya,
            // sehingga layar Alur QC tidak dapat disunting siapa pun.
            'quality_workflows.view', 'quality_workflows.edit',
            'checkups.view',
            'master_checkups.view', 'master_checkups.create', 'master_checkups.edit', 'master_checkups.delete',

            // PO jasa.
            'transactionservice.view', 'transactionservice.create', 'transactionservice.delete',

            // Penyelesaian keuangan (§4: "access settlement-related data").
            'jurnal_umum.view', 'jurnal_umum.create', 'jurnal_umum.edit', 'jurnal_umum.delete',
            'buku_besar.view',
            'jurnal_penutup.view', 'jurnal_penutup.generate', 'jurnal_penutup.confirm',

            // §4, §41: PT IRC mendata karyawan tiap subcon dan menerbitkan akun
            // QC-nya sendiri. Inilah yang menghapus keharusan meminta
            // SUPER_ADMIN setiap kali ada petugas baru — dan `manage` sengaja
            // BUKAN `users.create`: yang boleh diterbitkan hanya akun QC, dan
            // perannya ditetapkan server (`EmployeeAccountService`).
            'employees.view', 'employees.create', 'employees.edit', 'employees.delete',
            'employees.manage',

            // Rujukan, baca-saja.
            'subcons.view', 'units.view', 'machines.view',
            'products.view', 'materials.view', 'pricelists.view', 'services.view',
        ],

        /**
         * Pengguna sebuah subcon (§4 baris 313-328).
         *
         * Yang sengaja TIDAK ada di sini:
         *
         *   - `transactions.approve` dan `transaction_material.approve` —
         *     keduanya membuka tombol terbitkan/setujui PO Material
         *     (app/Views/transactions/material.php:110,119). §4 menaruh "issue
         *     Material PO" pada PRINCIPAL; penerima kerja yang menerbitkan PO
         *     untuk dirinya sendiri membuat persetujuan itu tak berarti.
         *   - `checkups.process` — menaikkan tahap adalah wewenang QC, dan
         *     migration 2026-06-30-000003 memang mencabutnya dari penjahit.
         *   - `deliveryproducts.process` — penerimaan FG milik pemberi kerja.
         */
        CompanyScopeService::ROLE_SUBCON => [
            'dashboard.view', 'schedules.view', 'reports.view',
            'transactions.view', 'transactions.material',
            'transaction_material.view', 'transaction_material.create', 'transaction_material.edit',
            'transaction_material.delete', 'transaction_material.material',

            // §28: subcon yang mengajukan permintaan material.
            'material_requests.view', 'material_requests.create', 'material_requests.edit',

            // Menerima material, mengeluarkannya ke produksi, mengembalikan sisa.
            'deliverymaterials.view', 'deliverymaterials.process',
            'material_issues.view', 'material_issues.create',

            // "Add Other Material manually" (§4).
            'materials.view', 'materials.create', 'materials.edit', 'materials.delete',
            'products.view', 'products.process',

            // Menjalankan produksi; tahap QC-nya bukan miliknya.
            'checkups.view', 'checkups.create',
            'master_checkups.view',
            'quality_workflows.view',

            // Mengirim FG, dan menerima/mengirim retur.
            'deliveryproducts.view', 'deliveryproducts.create', 'deliveryproducts.edit',
            'deliveryproducts.delete',
            'retur.view', 'retur.process',

            // Melihat karyawannya sendiri — untuk memilih pemeriksa saat
            // membuat lot. Mendatanya dan menerbitkan akun tetap wewenang
            // pemberi kerja, sesuai kesepakatan susunan ini.
            'employees.view',

            'services.view',
        ],

        /**
         * Pengguna QC (§4 baris 330-334): "can only perform QC stages assigned
         * to their user/employee/company configuration".
         *
         * Perhatikan kalimat itu: yang menentukan adalah PENUGASAN, bukan nama
         * role. Karena itu di sini hanya ada `checkups.process` — satu izin
         * yang berarti "orang ini bertugas QC". Tahap mana yang boleh
         * dijalankannya dijawab `quality_workflow_step_users` dan ditegakkan
         * `CheckupStageService::confirm()`.
         *
         * `checkups.create` sengaja tidak diberikan: lot produksi dibuat
         * pelaksana produksi (§SUBCON "create production runs"). QC menjalankan
         * tahap atas lot yang sudah ada.
         *
         * `deliveryproducts.view` tetap ada — QC di perusahaan induk memeriksa
         * FG masuk lewat layar `fg_rejections`, yang bergerbang izin itu.
         */
        CompanyScopeService::ROLE_QC => [
            'dashboard.view', 'schedules.view', 'reports.view',
            'checkups.view', 'checkups.edit', 'checkups.process',
            'master_checkups.view',
            'quality_workflows.view',
            'employees.view',
            'transactions.view', 'products.view', 'deliveryproducts.view',
        ],
    ];

    // ------------------------------------------------------------ turunan

    /**
     * Seluruh kunci izin dalam katalog, bentuk `'menucode.izin'`.
     *
     * @return list<string>
     */
    public function catalogKeys(): array
    {
        $keys = [];

        foreach ($this->permissions as $menuCode => $names) {
            foreach ($names as $name) {
                $keys[] = $menuCode . '.' . $name;
            }
        }

        return $keys;
    }

    /**
     * Hibah untuk satu `role_type`, sudah dimekarkan bila `'*'`.
     *
     * @return list<string>
     */
    public function grantsFor(string $roleType): array
    {
        $grant = $this->grants[$roleType] ?? [];

        return $grant === '*' ? $this->catalogKeys() : array_values(array_unique($grant));
    }

    /**
     * Kunci hibah yang tidak ada di katalog — daftar yang meleset.
     *
     * @return array<string, list<string>> role_type => kunci yang tidak dikenal
     */
    public function unknownGrants(): array
    {
        $catalog = array_flip($this->catalogKeys());
        $unknown = [];

        foreach (array_keys($this->grants) as $roleType) {
            $missing = array_values(array_filter(
                $this->grantsFor($roleType),
                static fn (string $key): bool => ! isset($catalog[$key]),
            ));

            if ($missing !== []) {
                $unknown[$roleType] = $missing;
            }
        }

        return $unknown;
    }
}
