<?php

declare(strict_types=1);

namespace Config;

use App\Models\EmployeeModel;
use App\Models\MachineModel;
use App\Models\MainBomModel;
use App\Models\MainPricelistModel;
use App\Models\MainPricelistServiceModel;
use App\Models\MainProductDetailModel;
use App\Models\MainProductModel;
use App\Models\MaterialModel;
use App\Models\PricelistModel;
use App\Models\ProductModel;
use App\Models\ServiceModel;
use App\Models\SubconUserModel;
use App\Models\UnitModel;
use App\Models\UserModel;
use CodeIgniter\Config\BaseConfig;

/**
 * Peta ubah-massal: modul apa yang boleh diubah sekaligus, dan field apa saja
 * yang boleh diubah di dalamnya.
 *
 * ---------------------------------------------------------------------------
 * KENAPA BERKAS INI ADA
 *
 * Assign company selama ini dikerjakan satu record per modal, satu modal per
 * POST. Memindahkan dua ratus produk ke subcon lain berarti membuka dua ratus
 * modal. Yang dibutuhkan bukan dua puluh tombol "ubah massal" yang masing-masing
 * ditulis ulang di controller-nya sendiri — itu cara yang sama yang membuat
 * enam controller master data akhirnya menulis `subcon_id` langsung dari POST
 * tanpa memeriksa hak siapa pun.
 *
 * Karena itu daftarnya dinyatakan sebagai DATA di satu tempat, persis seperti
 * `Config\AccessMap`. Satu mesin (`BulkUpdateService`) membacanya, satu
 * controller (`BulkEdit`) menerbitkannya, dan penambahan modul baru cukup satu
 * baris di sini.
 * ---------------------------------------------------------------------------
 * DUA BENTUK "ASSIGN COMPANY"
 *
 * Audit menemukan keduanya sama-sama ada, dan bentuknya berbeda:
 *
 *   $modules  MEMINDAHKAN kepemilikan — UPDATE `subcon_id` pada baris yang ada.
 *   $pivots   MENGHUBUNGKAN — INSERT baris penghubung baru. `main_product_details`
 *             menyatakan "produk X dikerjakan company Y", `subcon_users`
 *             menyatakan "user A bernaung di company B". Mendaftarkan satu
 *             produk ke sepuluh company adalah sepuluh baris baru, bukan satu
 *             kolom yang diubah — jadi ia tidak dapat ditumpangkan ke mesin yang
 *             sama tanpa dipisahkan.
 * ---------------------------------------------------------------------------
 * YANG SENGAJA TIDAK ADA DI SINI
 *
 * `status` pada `main_boms`, `main_pricelists`, dan `main_pricelist_services`
 * BUKAN field biasa. Mengaktifkannya ikut menonaktifkan pricelist lain milik
 * subcon yang sama dan menurunkan status ke seluruh baris detail
 * (`MainPricelist::restore()`, `MainBom::restore()`). Menyalin aturan itu ke
 * sini berarti dua salinan yang akan menyimpang. Aktivasi tetap lewat layarnya
 * sendiri; yang di sini hanya field yang benar-benar berdiri sendiri.
 *
 * `units.is_base` juga tidak ada: ada indeks unik parsial
 * `uq_units_single_base_per_dimension`, sehingga menyalakannya untuk banyak unit
 * sekaligus pasti gagal. Lebih baik tidak ditawarkan daripada ditawarkan lalu
 * selalu ditolak.
 */
class BulkEditMap extends BaseConfig
{
    /** Ditandai pada field yang hanya boleh diubah pengguna lintas-perusahaan. */
    public const REQUIRES_CROSS_COMPANY = 'crossCompany';

    /**
     * `main_product_details` bukan sekadar label "produk X dikerjakan company Y".
     *
     * Baris ini adalah TITIK GANTUNG PERSEDIAAN: `inventory_movements`,
     * `material_request_items`, `material_issue_items`, dan `material_return_items`
     * semuanya menunjuk ke ID-nya dengan `ON DELETE RESTRICT`, dan
     * `stock_reservations` bahkan `CASCADE`.
     *
     * Akibatnya dua hal yang tampak sepele sebenarnya berat:
     *
     *   - Memindahkan barisnya ke company lain berarti seluruh riwayat stok yang
     *     sudah tercatat mendadak berpindah pemilik, tanpa satu pun dokumennya
     *     ikut berubah. Basis data tidak akan mengeluh; laporan persediaan yang
     *     akan mengeluh, berbulan-bulan kemudian.
     *   - Memutus hubungannya ditolak PostgreSQL, dan tanpa penjaga di sini
     *     penolakan itu sampai ke pengguna sebagai "Transaction status returned
     *     false" — persis jenis pesan yang §107 larang.
     *
     * Karena itu baris yang sudah punya riwayat DILEWATI, dengan sebab yang
     * dapat dibaca. Baris yang masih bersih tetap boleh dipindah dan diputus.
     */
    private const MAIN_PRODUCT_DETAIL_GUARD = [
        'fields'     => ['subcon_id'],
        'dependents' => [
            ['table' => 'inventory_movements',    'column' => 'main_product_detail_id', 'label' => 'riwayat persediaan'],
            ['table' => 'material_request_items', 'column' => 'material_id',            'label' => 'permintaan material'],
            ['table' => 'material_issue_items',   'column' => 'material_id',            'label' => 'pengeluaran material'],
            ['table' => 'material_return_items',  'column' => 'material_id',            'label' => 'pengembalian material'],
            ['table' => 'stock_reservations',     'column' => 'material_id',            'label' => 'pemesanan stok'],
        ],
    ];

    /**
     * Sumber pilihan untuk field bertipe `select`.
     *
     * `softDelete` menyaring baris yang sudah dinonaktifkan, supaya operator
     * tidak memindahkan data ke perusahaan yang sudah tidak dipakai lagi.
     *
     * @var array<string, array{table: string, label: string, prefix?: string, softDelete?: bool, order?: string}>
     */
    public array $sources = [
        'subcons'         => ['table' => 'subcons',         'label' => 'name',     'prefix' => 'code', 'softDelete' => true,  'order' => 'name'],
        'units'           => ['table' => 'units',           'label' => 'name',                         'softDelete' => true,  'order' => 'name'],
        'unit_dimensions' => ['table' => 'unit_dimensions', 'label' => 'name',     'prefix' => 'code', 'softDelete' => false, 'order' => 'name'],
        'services'        => ['table' => 'services',        'label' => 'name',     'prefix' => 'code', 'softDelete' => false, 'order' => 'name'],
        'main_products'   => ['table' => 'main_products',   'label' => 'name',     'prefix' => 'code', 'softDelete' => false, 'order' => 'code'],
        'users'           => ['table' => 'users',           'label' => 'username',                     'softDelete' => true,  'order' => 'username'],
        'roles'           => ['table' => 'roles',           'label' => 'name',                         'softDelete' => true,  'order' => 'name'],
    ];

    /**
     * Modul yang barisnya boleh diubah massal.
     *
     * `menu`        kode menu untuk otorisasi — izin yang dipakai `menu.edit`.
     * `scopeColumn` kolom perusahaan pada tabel ini; `null` untuk master global.
     * `fields`      allow-list. Apa pun di luar daftar ini ditolak, sekalipun
     *               kolomnya ada dan `$allowedFields` model mengizinkannya.
     *
     * @var array<string, array<string, mixed>>
     */
    public array $modules = [
        // ------------------------------------------------ master per-subcon
        'products' => [
            'label'       => 'Products',
            'table'       => 'products',
            'model'       => ProductModel::class,
            'menu'        => 'products',
            'scopeColumn' => 'subcon_id',
            'fields'      => [
                'subcon_id'  => ['label' => 'Company', 'type' => 'select', 'source' => 'subcons', 'requires' => self::REQUIRES_CROSS_COMPANY],
                'unit_id'    => ['label' => 'Unit',    'type' => 'select', 'source' => 'units'],
                'service_id' => ['label' => 'Service', 'type' => 'select', 'source' => 'services', 'nullable' => true],
                'is_active'  => ['label' => 'Status',  'type' => 'enum',   'cast' => 'bool', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
            ],
        ],

        'materials' => [
            'label'       => 'Materials',
            'table'       => 'materials',
            'model'       => MaterialModel::class,
            'menu'        => 'materials',
            'scopeColumn' => 'subcon_id',
            'fields'      => [
                'subcon_id' => ['label' => 'Company', 'type' => 'select', 'source' => 'subcons', 'requires' => self::REQUIRES_CROSS_COMPANY],
                'unit_id'   => ['label' => 'Unit',    'type' => 'select', 'source' => 'units'],
            ],
        ],

        'services' => [
            'label'       => 'Services',
            'table'       => 'services',
            'model'       => ServiceModel::class,
            'menu'        => 'services',
            'scopeColumn' => 'subcon_id',
            'fields'      => [
                'subcon_id' => ['label' => 'Company', 'type' => 'select', 'source' => 'subcons', 'requires' => self::REQUIRES_CROSS_COMPANY],
            ],
        ],

        'pricelists' => [
            'label'       => 'Pricelists',
            'table'       => 'pricelists',
            'model'       => PricelistModel::class,
            'menu'        => 'pricelists',
            'scopeColumn' => 'subcon_id',
            'fields'      => [
                'subcon_id'  => ['label' => 'Company',       'type' => 'select', 'source' => 'subcons', 'requires' => self::REQUIRES_CROSS_COMPANY],
                'start_date' => ['label' => 'Mulai Berlaku', 'type' => 'date'],
                'end_date'   => ['label' => 'Berakhir',      'type' => 'date'],
            ],
        ],

        // -------------------------------------------- master pemberi kerja
        'main_product_details' => [
            'label'       => 'Main Product Detail',
            'table'       => 'main_product_details',
            'model'       => MainProductDetailModel::class,
            'menu'        => 'mainproduct',
            'scopeColumn' => 'subcon_id',
            'fields'      => [
                'subcon_id'       => ['label' => 'Company', 'type' => 'select', 'source' => 'subcons',       'requires' => self::REQUIRES_CROSS_COMPANY],
                'main_product_id' => ['label' => 'Produk',  'type' => 'select', 'source' => 'main_products'],
            ],
            'guarded'     => self::MAIN_PRODUCT_DETAIL_GUARD,
        ],

        'main_boms' => [
            'label'       => 'Main BOM',
            'table'       => 'main_boms',
            'model'       => MainBomModel::class,
            'menu'        => 'mainbom',
            'scopeColumn' => 'subcon_id',
            'fields'      => [
                'subcon_id'    => ['label' => 'Company',             'type' => 'select', 'source' => 'subcons', 'requires' => self::REQUIRES_CROSS_COMPANY],
                'expired_date' => ['label' => 'Tanggal Kedaluwarsa', 'type' => 'date'],
            ],
        ],

        'main_pricelists' => [
            'label'       => 'Main Pricelist',
            'table'       => 'main_pricelists',
            'model'       => MainPricelistModel::class,
            'menu'        => 'mainpricelist',
            'scopeColumn' => 'subcon_id',
            'fields'      => [
                'subcon_id'  => ['label' => 'Company',       'type' => 'select', 'source' => 'subcons', 'requires' => self::REQUIRES_CROSS_COMPANY],
                'start_date' => ['label' => 'Mulai Berlaku', 'type' => 'date'],
                'end_date'   => ['label' => 'Berakhir',      'type' => 'date'],
            ],
        ],

        'main_pricelist_services' => [
            'label'       => 'Main Pricelist Service',
            'table'       => 'main_pricelist_services',
            'model'       => MainPricelistServiceModel::class,
            'menu'        => 'mainpricelistservice',
            'scopeColumn' => 'subcon_id',
            'fields'      => [
                'subcon_id'  => ['label' => 'Company',       'type' => 'select', 'source' => 'subcons', 'requires' => self::REQUIRES_CROSS_COMPANY],
                'start_date' => ['label' => 'Mulai Berlaku', 'type' => 'date'],
                'end_date'   => ['label' => 'Berakhir',      'type' => 'date'],
            ],
        ],

        'main_products' => [
            'label'       => 'Main Product',
            'table'       => 'main_products',
            'model'       => MainProductModel::class,
            'menu'        => 'mainproduct',
            'scopeColumn' => null,
            'fields'      => [
                'category' => ['label' => 'Kategori', 'type' => 'enum', 'options' => [
                    'FG'              => 'FG',
                    'Material'        => 'Material',
                    'Others Material' => 'Others Material',
                    'Service'         => 'Service',
                ]],
                'unit_id'  => ['label' => 'Unit',    'type' => 'select', 'source' => 'units'],
                'note'     => ['label' => 'Catatan', 'type' => 'text', 'nullable' => true],
            ],
        ],

        // --------------------------------------------------- master global
        'units' => [
            'label'       => 'Units',
            'table'       => 'units',
            'model'       => UnitModel::class,
            'menu'        => 'units',
            'scopeColumn' => null,
            'fields'      => [
                'dimension_id' => ['label' => 'Dimensi', 'type' => 'select', 'source' => 'unit_dimensions', 'nullable' => true],
            ],
        ],

        'machines' => [
            'label'       => 'Machines',
            'table'       => 'machines',
            'model'       => MachineModel::class,
            'menu'        => 'machines',
            'scopeColumn' => null,
            'fields'      => [
                'notes' => ['label' => 'Catatan', 'type' => 'text', 'nullable' => true],
            ],
        ],

        'employees' => [
            'label'       => 'Employees',
            'table'       => 'employees',
            'model'       => EmployeeModel::class,
            'menu'        => 'employees',
            'scopeColumn' => null,
            'fields'      => [
                'position' => ['label' => 'Posisi',  'type' => 'text'],
                'notes'    => ['label' => 'Catatan', 'type' => 'text', 'nullable' => true],
            ],
        ],

        'users' => [
            'label'       => 'Users',
            'table'       => 'users',
            'model'       => UserModel::class,
            'menu'        => 'users',
            'scopeColumn' => null,
            'fields'      => [
                'role_id' => ['label' => 'Role', 'type' => 'select', 'source' => 'roles'],
            ],
        ],

        'subcon_users' => [
            'label'       => 'Anggota Company',
            'table'       => 'subcon_users',
            'model'       => SubconUserModel::class,
            'menu'        => 'subcons',
            'permission'  => 'process',
            'scopeColumn' => 'subcon_id',
            'fields'      => [
                'subcon_id' => ['label' => 'Company', 'type' => 'select', 'source' => 'subcons', 'requires' => self::REQUIRES_CROSS_COMPANY],
                'status'    => ['label' => 'Status',  'type' => 'enum', 'options' => ['active' => 'Aktif', 'inactive' => 'Nonaktif']],
            ],
        ],
    ];

    /**
     * Tabel penghubung: hubungkan banyak baris kiri ke banyak company sekaligus.
     *
     * Pasangan yang sudah ada DILEWATI, bukan digagalkan — mengulang submit yang
     * sama harus aman, bukan menghasilkan duplikat atau galat.
     *
     * @var array<string, array<string, mixed>>
     */
    public array $pivots = [
        'main_product_details' => [
            'label'      => 'Produk ke Company',
            'table'      => 'main_product_details',
            'model'      => MainProductDetailModel::class,
            'menu'       => 'mainproduct',
            'permission' => 'edit',
            'left'       => ['column' => 'main_product_id', 'source' => 'main_products', 'label' => 'Produk'],
            'right'      => ['column' => 'subcon_id',       'source' => 'subcons',       'label' => 'Company'],
            'defaults'   => [],
            'guarded'    => self::MAIN_PRODUCT_DETAIL_GUARD,
            // Daftar detail hanya dapat dicapai per-produk
            // (`dashboard/main_product_detail/{id}`, Routes.php:61) dan route itu
            // tidak bernama, sehingga tidak bisa dijadikan tujuan kembali.
            'listRoute'  => 'dashboard.main_product',
        ],

        'subcon_users' => [
            'label'      => 'User ke Company',
            'table'      => 'subcon_users',
            'model'      => SubconUserModel::class,
            'menu'       => 'subcons',
            'permission' => 'process',
            'left'       => ['column' => 'user_id',   'source' => 'users',   'label' => 'User'],
            'right'      => ['column' => 'subcon_id', 'source' => 'subcons', 'label' => 'Company'],
            'defaults'   => ['status' => 'active'],
            'listRoute'  => 'dashboard.subcons',
        ],
    ];

    // ------------------------------------------------------------- turunan

    /** @return array<string, mixed>|null */
    public function module(string $key): ?array
    {
        return $this->modules[$key] ?? null;
    }

    /** @return array<string, mixed>|null */
    public function pivot(string $key): ?array
    {
        return $this->pivots[$key] ?? null;
    }

    /**
     * Izin yang dibutuhkan sebuah modul atau pivot, bentuk `'menucode.izin'`.
     *
     * Ubah-massal adalah `edit` yang dijalankan atas banyak baris, jadi tidak ada
     * verb izin baru yang perlu ditambahkan ke katalog `Config\AccessMap`.
     * Beberapa entri memakai verb lain karena layarnya memang bergerbang verb
     * itu — keanggotaan company memakai `subcons.process`, sama dengan
     * `Subcon::createUser`.
     *
     * @param array<string, mixed> $entry
     */
    public function permissionFor(array $entry): string
    {
        return $entry['menu'] . '.' . ($entry['permission'] ?? 'edit');
    }

    /**
     * Field yang boleh ditawarkan kepada pengguna ini.
     *
     * Pengguna yang tidak berhak lintas perusahaan tidak melihat field Company
     * sama sekali — bukan melihatnya lalu ditolak saat submit. Penolakan di sisi
     * server tetap ada di `BulkUpdateService`; yang di sini hanya supaya layarnya
     * jujur tentang apa yang bisa dikerjakan.
     *
     * @return array<string, array<string, mixed>>
     */
    public function fieldsFor(string $moduleKey, bool $crossCompany): array
    {
        $module = $this->module($moduleKey);

        if ($module === null) {
            return [];
        }

        return array_filter(
            $module['fields'],
            static fn (array $field): bool => ($field['requires'] ?? null) !== self::REQUIRES_CROSS_COMPANY || $crossCompany,
        );
    }

    /**
     * Field yang tidak akan pernah tersimpan karena tidak ada di
     * `$allowedFields` model-nya.
     *
     * Cermin `AccessMap::unknownGrants()`. `Model::update()` membuang field di
     * luar `$allowedFields` tanpa bersuara, sehingga salah ketik nama kolom
     * tampak sebagai "berhasil, tetapi tidak berubah" — kegagalan yang paling
     * mahal justru karena tidak terlihat.
     *
     * @return list<string>
     */
    public function unknownFieldsFor(string $moduleKey): array
    {
        $module = $this->module($moduleKey);

        if ($module === null) {
            return [];
        }

        /** @var \CodeIgniter\Model $model */
        $model   = new $module['model']();
        $allowed = array_flip($model->allowedFields);

        return array_values(array_filter(
            array_keys($module['fields']),
            static fn (string $field): bool => ! isset($allowed[$field]),
        ));
    }

    /**
     * Sapuan penuh seluruh modul, untuk pengujian dan pemeriksaan manual.
     *
     * @return array<string, list<string>>
     */
    public function unknownFields(): array
    {
        $out = [];

        foreach (array_keys($this->modules) as $moduleKey) {
            $missing = $this->unknownFieldsFor($moduleKey);

            if ($missing !== []) {
                $out[$moduleKey] = $missing;
            }
        }

        return $out;
    }
}
