<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Hibah permission per peran (AUDIT_AND_REFACTOR.md §4).
 *
 * Kunci permission ditulis apa adanya sebagai `menu.code` + '.' + `permissions.name`
 * — bentuk yang sama persis dengan yang dicek `user_permission()`
 * (app/Helpers/permission_helper.php:54-62) dan dirujuk ratusan route sebagai
 * `'filter' => 'permission:transactions.view'`. Id-nya dicari saat seeder jalan,
 * jadi tidak ada `permission_id` hardcoded yang bisa meleset.
 *
 * ---------------------------------------------------------------------------
 * KENAPA HIBAH LAMA TIDAK DISALIN APA ADANYA
 *
 * `RolePermissionsSeeder.php` (dump DB lama) memberi peran QC hak administrasi
 * sistem penuh: `admin_checkup2` memegang `users.create`, `roles.delete`,
 * `subcons.delete`, `menu.edit`; `admin_checkup3` memegang 117 dari 144
 * permission. Peran `penjahit` pun memegang `mainbom.*`, `mainpricelist.*`, dan
 * `mainproduct.*` — padahal §4 menempatkan master itu di tangan PRINCIPAL.
 *
 * Menyalinnya akan membuat dataset ini tidak berguna untuk hal yang justru ingin
 * dibuktikan: bahwa QC hanya menjalankan tahap QC (§4) dan subcon tidak dapat
 * menyentuh data perusahaan lain (§5). Karena itu daftar di bawah disusun dari
 * tanggung jawab §4, bukan dari dump. Peran `admin` tetap menerima seluruh
 * katalog, sama seperti sebelumnya.
 *
 * Kedua peran QC hanya berbeda pada satu hak: `checkups.process2` menaikkan
 * status 1 -> 2 dan `checkups.process` menaikkan 2 -> 3
 * (app/Views/dashboards/checkup.php:177 dan 215). Selebihnya sama.
 * ---------------------------------------------------------------------------
 */
final class DemoRolePermissionsSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * Pengguna operasional PT IRC (§4 baris 293-311): merilis jadwal, memegang
     * master produk/BOM/pricelist, menyetujui permintaan material, menerbitkan
     * PO material, mengirim material, menerima FG, memeriksa selisih.
     *
     * Dikecualikan: administrasi sistem (`users`, `roles`, `menu`, `permissions`,
     * `menucategories`) dan seluruh `force_delete`/`restore` — itu wilayah
     * SUPER_ADMIN.
     */
    private const PRINCIPAL = [
        'dashboard.view', 'schedules.view', 'reports.view', 'loghistory.view',
        'transactions.view', 'transactions.create', 'transactions.edit', 'transactions.delete',
        'transactions.export', 'transactions.approve', 'transactions.material',
        'transaction_material.view', 'transaction_material.create', 'transaction_material.edit',
        'transaction_material.delete', 'transaction_material.export', 'transaction_material.approve',
        'transaction_material.material',
        'mainproduct.view', 'mainproduct.create', 'mainproduct.edit', 'mainproduct.delete',
        'mainproduct.import', 'mainproduct.manage',
        'mainbom.view', 'mainbom.create', 'mainbom.edit', 'mainbom.delete',
        'mainbom.import', 'mainbom.manage',
        'mainpricelist.view', 'mainpricelist.create', 'mainpricelist.edit', 'mainpricelist.delete',
        'mainpricelist.import', 'mainpricelist.manage',
        'mainpricelistservice.view', 'mainpricelistservice.create', 'mainpricelistservice.edit',
        'mainpricelistservice.delete', 'mainpricelistservice.import', 'mainpricelistservice.manage',
        'products.view', 'products.create', 'products.edit', 'products.delete',
        'products.import', 'products.process',
        'materials.view', 'materials.create', 'materials.edit', 'materials.delete', 'materials.import',
        'pricelists.view', 'pricelists.create', 'pricelists.edit', 'pricelists.delete', 'pricelists.import',
        'services.view', 'services.create', 'services.edit', 'services.delete',
        'deliverymaterials.view', 'deliverymaterials.create', 'deliverymaterials.edit',
        'deliverymaterials.delete', 'deliverymaterials.process',
        'deliveryproducts.view', 'deliveryproducts.create', 'deliveryproducts.edit',
        'deliveryproducts.delete', 'deliveryproducts.process',
        'retur.view', 'retur.create', 'retur.edit', 'retur.delete', 'retur.process', 'retur.approve',
        'checkups.view', 'master_checkups.view',
        'subcons.view', 'units.view', 'employees.view', 'machines.view',
        // §114: IRC yang menyetujui permintaan material dan menerapkan MOQ.
        'material_requests.view', 'material_requests.approve',
    ];

    /**
     * Pengguna sebuah subcon (§4 baris 313-328): melihat jadwalnya sendiri,
     * membuat permintaan material, menambah Other Material, menerima material,
     * menjalankan produksi, dan mengirim FG.
     */
    private const SUBCON = [
        'dashboard.view', 'schedules.view', 'reports.view',
        'transactions.view', 'transactions.approve', 'transactions.material',
        'transaction_material.view', 'transaction_material.create', 'transaction_material.edit',
        'transaction_material.delete', 'transaction_material.approve', 'transaction_material.material',
        'materials.view', 'materials.create', 'materials.edit', 'materials.delete',
        'products.view', 'products.process',
        'deliverymaterials.view', 'deliverymaterials.process',
        'deliveryproducts.view', 'deliveryproducts.create', 'deliveryproducts.edit',
        'deliveryproducts.delete',
        // `checkups.process` sengaja TIDAK diberikan: migration
        // 2026-06-30-000003 mencabutnya dari penjahit karena penaikan tahap
        // adalah wewenang QC, bukan pelaksana produksi.
        'checkups.view', 'checkups.create',
        'retur.view', 'retur.process',
        'services.view', 'master_checkups.view',
        // §28: subcon yang mengajukan permintaan material.
        'material_requests.view', 'material_requests.create', 'material_requests.edit',
    ];

    /**
     * Pengguna QC sebuah subcon (§4 baris 330-334): hanya menjalankan tahap QC
     * yang ditugaskan padanya. Tidak ada hak master, tidak ada hak administrasi.
     *
     * Hak menaikkan tahap ditambahkan terpisah per peran; lihat self::QC_STAGE.
     */
    private const QC_BASE = [
        'dashboard.view', 'schedules.view', 'reports.view',
        'checkups.view', 'checkups.create', 'checkups.edit',
        'master_checkups.view',
        'transactions.view', 'products.view', 'deliveryproducts.view',
    ];

    /**
     * Hak menaikkan status pemeriksaan, satu per tahap.
     *
     * Pembagian ini bukan karangan: `checkup.php:177` memakai `checkups.process2`
     * untuk status 1 -> 2 dan `checkup.php:215` memakai `checkups.process` untuk
     * status 2 -> 3, dan migration `2026-06-30-000003_FixCheckupPermissions`
     * memang memindahkan admin_checkup2 ke `process2`.
     */
    private const QC_STAGE = [
        'admin_checkup2' => 'checkups.process2',
        'admin_checkup3' => 'checkups.process',
    ];

    public function run(): void
    {
        $now = $this->now();

        // Katalog permission: 'menucode.permname' => id.
        $catalog = [];

        $rows = $this->db->table('permissions p')
            ->select('p.id, p.name, m.code')
            ->join('menus m', 'm.id = p.menu_id')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $catalog[$row['code'] . '.' . $row['name']] = (int) $row['id'];
        }

        if ($catalog === []) {
            throw new RuntimeException(
                'DemoRolePermissionsSeeder: tabel `permissions`/`menus` kosong. '
                . 'Jalankan MenusSeeder dan PermissionsSeeder lebih dulu.',
            );
        }

        $grants = [
            'admin'          => array_keys($catalog), // SUPER_ADMIN: seluruh katalog
            'principal'      => self::PRINCIPAL,
            'penjahit'       => self::SUBCON,
            'admin_checkup2' => [...self::QC_BASE, self::QC_STAGE['admin_checkup2']],
            'admin_checkup3' => [...self::QC_BASE, self::QC_STAGE['admin_checkup3']],
        ];

        $unknown = [];

        foreach ($grants as $roleName => $keys) {
            $roleId = $this->idOf('roles', ['name' => $roleName]);

            // Bersihkan hibah lama supaya peran ini benar-benar berisi daftar di
            // atas, bukan gabungannya dengan sisa data sebelumnya.
            $this->db->table('role_permissions')->where('role_id', $roleId)->delete();

            $batch = [];

            foreach (array_unique($keys) as $key) {
                if (! isset($catalog[$key])) {
                    $unknown[$key] = true;

                    continue;
                }

                $batch[] = [
                    'role_id'       => $roleId,
                    'permission_id' => $catalog[$key],
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }

            if ($batch !== []) {
                $this->db->table('role_permissions')->insertBatch($batch);
            }
        }

        // Kunci yang tidak ada di katalog berarti daftar di atas meleset dari
        // permission yang benar-benar dicek route — gagalkan, jangan diamkan.
        if ($unknown !== []) {
            throw new RuntimeException(
                'DemoRolePermissionsSeeder: kunci permission tidak dikenal: '
                . implode(', ', array_keys($unknown)),
            );
        }
    }
}
