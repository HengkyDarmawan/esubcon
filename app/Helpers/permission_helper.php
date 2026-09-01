<?php

if (! function_exists('permission_options')) {
    function permission_options()
    {
        return [
            'view',
            'create',
            'edit',
            'delete',
            'export',
            'import',
            'report',
            'approve',
            'reject',
            'process',
            'print',
            'download',
            'upload',
            'share',
            'archive',
            'restore',
            'manage',
            'material',
            'force_delete',
        ];
    }
}

use Config\Database;

if (! function_exists('user_permission')) {
    /**
     * Apakah pengguna yang sedang masuk boleh melakukan `{menu}.{izin}`?
     *
     * Izin efektif adalah irisan dua hal (§5, §141):
     *
     *     hak role  ∩  sisi yang boleh menjalankannya
     *
     * Role menyatakan "pekerja jenis ini boleh menyetujui"; perusahaan
     * menyatakan "dan hanya dari pihak pemberi kerja". Keduanya diperlukan dan
     * tidak saling menggantikan — hak menempel pada ROLE, kedudukan menempel
     * pada PERUSAHAAN, dan keduanya dapat berpisah kapan saja.
     *
     * @see \Config\CompanyPermissions
     */
    function user_permission($can)
    {
        $db = Database::connect();

        $userId = session()->get('user_id');
        if (! $userId) {
            return false;
        }

        // §4, §114: sebagian izin hanya berlaku dari sisi pemberi kerja, dan
        // itu diperiksa pada SAAT DIPAKAI — bukan dibekukan ke `role_permissions`
        // saat migration. Pemberian yang dibekukan adalah snapshot: seorang
        // pengguna subcon biasa yang esok diberi role sisi IRC akan memegang
        // haknya tanpa ada yang memeriksa ulang.
        if (config(\Config\CompanyPermissions::class)->isPrincipalOnly($can)) {
            // Jawabannya di-cache per PENGGUNA, bukan lewat `ServiceFactory`.
            // Memo di sana bertahan seumur proses, sehingga instance-nya akan
            // menjawab untuk pengguna yang pertama kali dilihatnya — tidak
            // terasa pada satu request web, tetapi salah pada proses yang
            // melayani lebih dari satu pengguna.
            static $principalByUser = [];

            if (! array_key_exists($userId, $principalByUser)) {
                $principalByUser[$userId] = (new \App\Services\CompanyScopeService(service('logger')))
                    ->isPrincipal();
            }

            if (! $principalByUser[$userId]) {
                return false;
            }
        }

        $user = $db->table('users')
            ->select('role_id')
            ->where('id', $userId)
            ->get()
            ->getRow();

        if (! $user) {
            return false;
        }

        $roleId = $user->role_id;

        [$menuCode, $permissionName] = explode('.', $can);

        $perm = $db->table('permissions p')
            ->select('p.id')
            ->join('menus m', 'm.id = p.menu_id')
            ->where('m.code', $menuCode)
            ->where('p.name', $permissionName)
            ->get()
            ->getRow();

        if (! $perm) {
            return false;
        }

        $hasPermission = $db->table('role_permissions')
            ->where('role_id', $roleId)
            ->where('permission_id', $perm->id)
            ->countAllResults();

        return $hasPermission > 0;
    }
}
