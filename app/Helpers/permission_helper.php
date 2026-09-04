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
            // Dipakai route jurnal penutup (Routes.php:871-876). Sebelumnya
            // tidak terdaftar di sini, sehingga izinnya tidak dapat dibuat
            // lewat layar Permissions sekalipun route sudah memeriksanya.
            'generate',
            'confirm',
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

        // Seluruh hibah pengguna ini, sekali saja.
        //
        // Sebelumnya tiap pemanggilan menjalankan TIGA query: cari role,
        // cari izin, hitung hibah. Sidebar memanggilnya sekali per menu
        // (app/Views/layouts/dashboard_sidebar.php), dan sidebar ada di SETIAP
        // halaman — sekitar 90 query pada tiap pemuatan, sebelum halamannya
        // sendiri menanyakan apa pun (§122).
        //
        // Dikunci per PENGGUNA, bukan satu memo global: pada proses yang
        // melayani lebih dari satu pengguna (antrean, pengujian), memo global
        // akan menjawab untuk pengguna yang pertama kali dilihatnya. Alasan
        // yang sama sudah berlaku pada `$principalByUser` di atas.
        //
        // Umurnya satu proses. Perubahan hibah yang disimpan lewat layar
        // Permissions karena itu baru terlihat pada request berikutnya — dan
        // layar itu memang diakhiri redirect.
        static $grantsByUser = [];

        if (! array_key_exists($userId, $grantsByUser)) {
            $rows = $db->table('role_permissions rp')
                ->select('m.code, p.name')
                ->join('permissions p', 'p.id = rp.permission_id')
                ->join('menus m', 'm.id = p.menu_id')
                ->join('users u', 'u.role_id = rp.role_id')
                ->where('u.id', $userId)
                ->get()
                ->getResultArray();

            $grants = [];

            foreach ($rows as $row) {
                $grants[$row['code'] . '.' . $row['name']] = true;
            }

            $grantsByUser[$userId] = $grants;
        }

        return isset($grantsByUser[$userId][$can]);
    }
}
