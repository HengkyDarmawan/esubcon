<?php

declare(strict_types=1);

namespace App\Support;

use CodeIgniter\Database\BaseConnection;
use Config\AccessMap;
use RuntimeException;

/**
 * Memasang `Config\AccessMap` ke database.
 *
 * Satu-satunya kode yang menulis `menus`, `permissions`, `menu_categories`,
 * `menu_category_details`, dan `role_permissions` dari peta akses. Migration dan
 * seeder demo sama-sama memanggilnya, sehingga tidak ada dua salinan logika
 * upsert yang dapat menyimpang — persis masalah yang membuat berkas ini ada.
 *
 * ---------------------------------------------------------------------------
 * SELALU KUNCI ALAMI, TIDAK PERNAH ID
 *
 * `MenusSeeder`/`PermissionsSeeder` dump lama menulis id eksplisit (1..28 dan
 * 1..144) karena memang salinan mentah database lama. Sejak migration ikut
 * menyisipkan menu, id-id itu tidak lagi bebas dan seedernya langsung bentrok
 * `pk_menus`. Di sini kuncinya `menus.code`, `permissions.(menu_id, name)`,
 * `menu_categories.name`, dan `roles.role_type` — sehingga baris bikinan
 * migration dan baris bikinan peta ini adalah baris yang sama, bukan dua baris
 * yang berebut id.
 * ---------------------------------------------------------------------------
 * YANG DISUSUN ULANG DAN YANG TIDAK
 *
 * `menu_category_details` dan `role_permissions` DIHAPUS lebih dulu per
 * kategori/role, lalu ditulis ulang. Tanpa itu, izin yang dicabut dari peta
 * akan tetap tinggal di database selamanya — dan pencabutan adalah setengah
 * dari gunanya peta ini.
 *
 * `menus` dan `permissions` TIDAK pernah dihapus, hanya diperbarui atau
 * disisipkan. Menghapus baris `permissions` akan memutus `role_permissions`
 * milik role lain lewat FK, dan menghapus `menus` akan memutus jejak layar yang
 * pernah ada. Baris yang tidak lagi dipakai cukup kehilangan hibahnya.
 * ---------------------------------------------------------------------------
 */
final class AccessMapInstaller
{
    private readonly AccessMap $map;

    public function __construct(
        private readonly BaseConnection $db,
        ?AccessMap $map = null,
    ) {
        $this->map = $map ?? config(AccessMap::class);
    }

    /**
     * Pasang seluruh peta sekaligus. Dipakai migration, yang berjalan pada
     * database yang rolenya sudah ada.
     *
     * Seeder demo TIDAK memakai ini: di sana menu dipasang sebelum role lahir
     * (`DemoDataSeeder` memasang otorisasi lebih dulu, lalu role, lalu
     * pengguna), sehingga tiap bagian dipanggil pada gilirannya masing-masing.
     *
     * @return array<string, int> ringkasan jumlah baris per bagian
     */
    public function install(): array
    {
        return [
            'menus'       => $this->installMenus(),
            'permissions' => $this->installPermissions(),
            'categories'  => $this->installCategories(),
            'grants'      => $this->installGrants(),
        ];
    }

    /**
     * Peta yang menyebut izin di luar katalognya sendiri adalah peta yang
     * meleset — dan meleset diam-diam berarti seseorang kehilangan akses tanpa
     * ada yang tahu sebabnya. Gagalkan sebelum menulis apa pun.
     */
    private function assertMapIsSane(): void
    {
        $unknown = $this->map->unknownGrants();

        if ($unknown === []) {
            return;
        }

        $lines = [];

        foreach ($unknown as $roleType => $keys) {
            $lines[] = $roleType . ': ' . implode(', ', $keys);
        }

        throw new RuntimeException(
            'AccessMap menyebut izin yang tidak ada di katalognya sendiri — '
            . implode(' | ', $lines),
        );
    }

    // ----------------------------------------------------------------- menu

    public function installMenus(): int
    {
        $now   = date('Y-m-d H:i:s');
        $count = 0;

        foreach ($this->map->menus as $code => $menu) {
            $this->upsert('menus', ['code' => $code], [
                'name'       => $menu['name'],
                'route'      => $menu['route'],
                'icon'       => $menu['icon'],
                'is_active'  => $menu['active'],
                'updated_at' => $now,
            ], ['created_at' => $now]);

            $count++;
        }

        return $count;
    }

    public function installPermissions(): int
    {
        $now   = date('Y-m-d H:i:s');
        $count = 0;

        foreach ($this->map->permissions as $menuCode => $names) {
            $menuId = $this->menuId($menuCode);

            foreach ($names as $name) {
                $this->upsert(
                    'permissions',
                    ['menu_id' => $menuId, 'name' => $name],
                    ['updated_at' => $now],
                    ['created_at' => $now],
                );

                $count++;
            }
        }

        return $count;
    }

    // ------------------------------------------------------------ kategori

    public function installCategories(): int
    {
        $now   = date('Y-m-d H:i:s');
        $count = 0;

        // Urutan menu di dalam kategori mengikuti urutan baris pada
        // `AccessMap::$menus`, bukan daftar kedua yang bisa ketinggalan.
        $byCategory = [];

        foreach ($this->map->menus as $code => $menu) {
            if ($menu['category'] !== null) {
                $byCategory[$menu['category']][] = $code;
            }
        }

        foreach ($this->map->categories as $name => $order) {
            $categoryId = $this->upsert('menu_categories', ['name' => $name], [
                'order'      => $order,
                'updated_at' => $now,
            ], ['created_at' => $now]);

            // Susun ulang dari nol: tanpa ini, menu yang dipindah antar
            // kategori akan muncul di keduanya.
            $this->db->table('menu_category_details')
                ->where('menu_category_id', $categoryId)
                ->delete();

            $rows = [];

            foreach ($byCategory[$name] ?? [] as $i => $code) {
                $rows[] = [
                    'menu_category_id' => $categoryId,
                    'menu_id'          => $this->menuId($code),
                    'order'            => $i + 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }

            if ($rows !== []) {
                $this->db->table('menu_category_details')->insertBatch($rows);
                $count += count($rows);
            }
        }

        return $count;
    }

    // --------------------------------------------------------------- hibah

    public function installGrants(): int
    {
        $this->assertMapIsSane();

        $now     = date('Y-m-d H:i:s');
        $catalog = $this->permissionCatalog();
        $count   = 0;

        foreach (array_keys($this->map->grants) as $roleType) {
            $roleIds = $this->roleIdsOfType($roleType);

            if ($roleIds === []) {
                continue;
            }

            $permissionIds = [];

            foreach ($this->map->grantsFor($roleType) as $key) {
                // `assertMapIsSane()` sudah membuktikan kuncinya ada di
                // katalog PETA. Yang bisa hilang di sini adalah barisnya di
                // DATABASE — dan itu berarti `installPermissions()` belum jalan.
                if (! isset($catalog[$key])) {
                    throw new RuntimeException(
                        "AccessMapInstaller: izin `{$key}` belum ada di database. "
                        . 'Pasang menu dan permission lebih dulu.',
                    );
                }

                $permissionIds[] = $catalog[$key];
            }

            foreach ($roleIds as $roleId) {
                // Bersihkan supaya role benar-benar berisi peta ini, bukan
                // gabungannya dengan hibah lama.
                $this->db->table('role_permissions')->where('role_id', $roleId)->delete();

                $batch = [];

                foreach ($permissionIds as $permissionId) {
                    $batch[] = [
                        'role_id'       => $roleId,
                        'permission_id' => $permissionId,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ];
                }

                if ($batch !== []) {
                    $this->db->table('role_permissions')->insertBatch($batch);
                    $count += count($batch);
                }
            }
        }

        return $count;
    }

    // ------------------------------------------------------------- bantuan

    /**
     * Katalog izin yang ADA DI DATABASE: 'menucode.izin' => permission id.
     *
     * @return array<string, int>
     */
    public function permissionCatalog(): array
    {
        $rows = $this->db->table('permissions p')
            ->select('p.id, p.name, m.code')
            ->join('menus m', 'm.id = p.menu_id')
            ->get()
            ->getResultArray();

        $catalog = [];

        foreach ($rows as $row) {
            $catalog[$row['code'] . '.' . $row['name']] = (int) $row['id'];
        }

        return $catalog;
    }

    /**
     * Role yang berkedudukan `$roleType`, tidak termasuk yang sudah dihapus.
     *
     * @return list<int>
     */
    private function roleIdsOfType(string $roleType): array
    {
        $rows = $this->db->table('roles')
            ->select('id')
            ->where('role_type', $roleType)
            ->where('deleted_at', null)
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['id'], $rows);
    }

    private function menuId(string $code): int
    {
        $row = $this->db->table('menus')->select('id')->where('code', $code)->get()->getRowArray();

        if ($row === null) {
            throw new RuntimeException("AccessMapInstaller: menu `{$code}` tidak ditemukan.");
        }

        return (int) $row['id'];
    }

    /**
     * Sisipkan bila kunci alaminya belum ada; perbarui bila sudah.
     *
     * @param  array<string, mixed> $unique      kunci alami
     * @param  array<string, mixed> $data        kolom yang diperbarui tiap kali
     * @param  array<string, mixed> $onInsertAdd kolom yang hanya diisi saat disisipkan
     * @return int id baris
     */
    private function upsert(string $table, array $unique, array $data, array $onInsertAdd = []): int
    {
        $existing = $this->db->table($table)
            ->select('id')
            ->where($unique)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            $this->db->table($table)->where('id', $existing['id'])->update($data);

            return (int) $existing['id'];
        }

        $this->db->table($table)->insert($unique + $data + $onInsertAdd);

        return (int) $this->db->insertID();
    }
}
