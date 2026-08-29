<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Memberikan hak sisi pemberi kerja kepada pemiliknya yang sebenarnya
 * (AUDIT_AND_REFACTOR.md §3, §4, §114, §141, §149).
 *
 * Tiga migration berturut-turut memberikan hak kepada `role_type = 'PRINCIPAL'`
 * — Permintaan Material (port 13), Alur QC (port 26), dan Pengeluaran Material
 * (port 27). Ketiganya menemukan hal yang sama: **tidak satu pun role berjenis
 * itu.** Haknya menggantung tanpa pemilik, dan hanya SUPER_ADMIN yang dapat
 * menyetujui apa pun.
 *
 * Sebabnya bukan data yang kurang, melainkan tempat yang salah dicari.
 * Kedudukan bukan milik role: role menyatakan APA PEKERJAAN seseorang,
 * kedudukan menyatakan DI PIHAK MANA ia berdiri — dan penandanya sudah ada
 * sejak lama, `subcons.main = 1`.
 *
 * Migration ini memplot kedudukan itu ke hak akses: role yang **seluruh**
 * penggunanya bernaung di subcon utama menerima hak sisi pemberi kerja.
 *
 * Syarat "seluruh" itu bukan kehati-hatian berlebih. `role_permissions`
 * memberi hak kepada ROLE, bukan kepada pengguna. Satu saja penggunanya berada
 * di subcon lain, maka memberi hak kepada rolenya berarti memberikan hak
 * pemberi kerja kepada penerima kerja — persis kebocoran lintas perusahaan yang
 * §5 larang, dan yang temuan C-04 sudah pernah tutup.
 *
 * Role yang tidak memenuhi syarat dilewati dan dicatat, bukan dipaksakan (§149).
 */
final class GrantPrincipalByCompany extends Migration
{
    /**
     * Hak sisi pemberi kerja, per menu.
     *
     * Sama persis dengan yang ketiga migration sebelumnya berikan kepada
     * PRINCIPAL — tidak ditambah, tidak dikurangi. Yang berubah hanya siapa
     * yang menerimanya.
     */
    private const PRINCIPAL_PERMISSIONS = [
        // §114: IRC menyetujui permintaan material dan menerapkan MOQ.
        'material_requests'  => ['view', 'approve'],
        // §45/§51: standar pemeriksaan ditetapkan pemberi kerja, karena
        // pekerjaan penerima kerja dinilai olehnya.
        'quality_workflows'  => ['view', 'edit'],
        // §44: IRC membaca pemakaian bahan, tetapi tidak mencatatkannya.
        'material_issues'    => ['view'],
    ];

    public function up(): void
    {
        $roleIds = $this->rolesEntirelyAtMainCompany();

        if ($roleIds === []) {
            log_message(
                'warning',
                '[Permission] Tidak ada role yang seluruh penggunanya bernaung di subcon utama; '
                . 'hak sisi pemberi kerja belum diberikan kepada siapa pun. '
                . 'Tandai subcon utama lewat layar Subcon, lalu jalankan ulang migration ini.',
            );

            return;
        }

        $granted = 0;

        foreach (self::PRINCIPAL_PERMISSIONS as $menuCode => $permissions) {
            foreach ($permissions as $permission) {
                $permissionId = $this->permissionId($menuCode, $permission);

                if ($permissionId === null) {
                    // Menunya belum ada — mis. migration menu belum dijalankan.
                    // Dilewati, bukan dibuatkan: menu yang muncul sendiri dari
                    // migration hak akses akan menyembunyikan urutan yang salah.
                    continue;
                }

                foreach ($roleIds as $roleId) {
                    $this->db->query(
                        'INSERT INTO role_permissions (role_id, permission_id, created_at, updated_at)
                         VALUES (?, ?, NOW(), NOW())
                         ON CONFLICT DO NOTHING',
                        [$roleId, $permissionId],
                    );
                    $granted++;
                }
            }
        }

        log_message('info', sprintf(
            '[Permission] Hak sisi pemberi kerja diplot ke %d role (%d pemberian).',
            count($roleIds),
            $granted,
        ));
    }

    /**
     * Role yang SELURUH penggunanya bernaung di subcon utama.
     *
     * Pengguna yang tidak terdaftar di subcon mana pun ikut menggagalkan
     * syaratnya — kedudukannya tidak diketahui, dan yang tidak diketahui tidak
     * boleh diperlakukan sebagai pemberi kerja (§149). Gagal tertutup, bukan
     * gagal terbuka.
     *
     * @return list<int>
     */
    private function rolesEntirelyAtMainCompany(): array
    {
        $rows = $this->db->query(
            "SELECT u.role_id,
                    COUNT(*)                                        AS total,
                    COUNT(*) FILTER (WHERE s.main = 1)              AS at_main
               FROM users u
               LEFT JOIN subcon_users su ON su.user_id = u.id
               LEFT JOIN subcons s       ON s.id = su.subcon_id
              WHERE u.deleted_at IS NULL
              GROUP BY u.role_id
             HAVING COUNT(*) = COUNT(*) FILTER (WHERE s.main = 1)"
        )->getResultArray();

        return array_map(static fn (array $r): int => (int) $r['role_id'], $rows);
    }

    private function permissionId(string $menuCode, string $permission): ?int
    {
        $row = $this->db->table('permissions p')
            ->select('p.id')
            ->join('menus m', 'm.id = p.menu_id')
            ->where('m.code', $menuCode)
            ->where('p.name', $permission)
            ->get()->getFirstRow('array');

        return $row === null ? null : (int) $row['id'];
    }

    public function down(): void
    {
        // Hak yang diberikan di sini tidak dicabut kembali.
        //
        // Migration ini tidak dapat membedakan pemberian miliknya sendiri dari
        // pemberian yang sudah ada sebelumnya maupun yang ditambahkan manual
        // kemudian. Mencabut berdasarkan tebakan berisiko memutus akses yang
        // sah — dan hak akses yang hilang diam-diam jauh lebih mahal daripada
        // hak yang tertinggal (§73, §145).
        log_message(
            'info',
            '[Permission] GrantPrincipalByCompany::down() sengaja tidak mencabut hak; '
            . 'cabut lewat layar hak akses bila memang diperlukan.',
        );
    }
}
