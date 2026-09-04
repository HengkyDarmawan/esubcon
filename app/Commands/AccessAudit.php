<?php

declare(strict_types=1);

namespace App\Commands;

use App\Support\AccessMapInstaller;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\AccessMap;
use Throwable;

/**
 * Buktikan susunan hak akses masih utuh (AUDIT_AND_REFACTOR.md §4, §5, §45).
 *
 * ---------------------------------------------------------------------------
 * KENAPA PERINTAH INI ADA
 *
 * Susunan menu dan izin menyimpang secara diam-diam. Tidak ada yang meledak
 * ketika sebuah route menyaring izin yang barisnya tidak pernah dibuat — layar
 * itu hanya tidak dapat dibuka siapa pun, termasuk superadmin, dan seorang
 * pemakai menyimpulkan "fitur ini memang belum jadi". Begitulah menu Akuntansi
 * dan PO Jasa mati tanpa disadari, padahal route, controller, view, dan
 * datanya lengkap.
 *
 * Perintah ini menyatakan selisih itu sebagai kegagalan yang terbaca. Ia
 * TIDAK memperbaiki apa pun (§144): pencabutan izin di database bisa saja
 * keputusan seseorang yang sengaja, dan skrip tidak berhak menebaknya. Untuk
 * menerapkan peta, jalankan migration `ApplyAccessMap` atau seed ulang.
 * ---------------------------------------------------------------------------
 *
 * Yang diperiksa:
 *
 *   1. izin yang dirujuk `Routes.php` dan view tetapi tidak ada di katalog;
 *   2. peta yang menyebut izin di luar katalognya sendiri;
 *   3. hibah di database yang tidak ada di peta, dan sebaliknya;
 *   4. menu aktif yang tidak masuk kategori mana pun — jatuh ke "Others";
 *   5. petugas tahap QC yang sudah tidak berhak (§5).
 */
final class AccessAudit extends BaseCommand
{
    protected $group       = 'Access';
    protected $name        = 'access:audit';
    protected $description = 'Bandingkan Config\\AccessMap dengan route, view, dan isi database (§4, §5).';

    private int $problems = 0;

    public function run(array $params): void
    {
        $db  = db_connect();
        $map = config(AccessMap::class);

        $this->checkRouteAndViewPermissions($db, $map);
        $this->checkMapIsSane($map);
        $this->checkGrantsMatchMap($db, $map);
        $this->checkMenusHaveCategory($db);
        $this->checkQcAssignments();
        $this->checkStagesHaveAssignees();
        $this->checkEmployeesHaveCompany($db);

        CLI::newLine();

        if ($this->problems === 0) {
            CLI::write('Susunan hak akses cocok dengan Config\\AccessMap. Tidak ada selisih.', 'green');

            return;
        }

        CLI::error(sprintf(
            '%d masalah ditemukan. Terapkan peta dengan `php spark migrate` (ApplyAccessMap) '
            . 'atau perbaiki Config\\AccessMap bila justru petanya yang keliru.',
            $this->problems,
        ));

        // Keluar tidak-nol supaya CI dapat menggagalkan build.
        exit(EXIT_ERROR);
    }

    // ------------------------------------------------------------------- 1

    /**
     * Izin yang DIPERIKSA kode tetapi tidak ada barisnya.
     *
     * Inilah kegagalan yang paling tidak menampakkan diri: `user_permission()`
     * mengembalikan false untuk izin yang tidak ditemukan, sehingga layarnya
     * tertutup rapat bagi semua orang dan tampak seperti keputusan.
     */
    private function checkRouteAndViewPermissions($db, AccessMap $map): void
    {
        $used    = $this->permissionsReferencedByCode();
        $catalog = array_flip($map->catalogKeys());
        $missing = array_values(array_filter(
            array_keys($used),
            static fn (string $key): bool => ! isset($catalog[$key]),
        ));

        sort($missing);

        CLI::write('1. Izin yang dipakai kode tetapi tidak ada di katalog', 'yellow');

        if ($missing === []) {
            CLI::write('   Tidak ada.', 'green');

            return;
        }

        foreach ($missing as $key) {
            CLI::write('   ' . $key . '   dipakai di ' . implode(', ', $used[$key]), 'red');
            $this->problems++;
        }
    }

    /**
     * Pindai `Routes.php` dan seluruh view untuk `permission:x.y` dan
     * `user_permission('x.y')`.
     *
     * @return array<string, list<string>> kunci izin => berkas yang memakainya
     */
    private function permissionsReferencedByCode(): array
    {
        $found = [];

        $scan = static function (string $file) use (&$found): void {
            $src   = (string) @file_get_contents($file);
            $label = str_replace(ROOTPATH, '', $file);

            // Sengaja menerima huruf besar. `user_permission()` mencocokkan
            // `menus.code` apa adanya, sehingga `permission:MainProduct.import`
            // tidak pernah cocok dengan menu `mainproduct` — route-nya mati
            // untuk semua orang, tanpa satu pun pesan. Menyaringnya dengan pola
            // huruf kecil saja akan membuat audit ini melewatkan justru kasus
            // yang paling sulit dilihat mata.
            preg_match_all('/permission:([A-Za-z_]+\.[A-Za-z_]+)/', $src, $a);
            preg_match_all('/user_permission\(\s*[\'"]([A-Za-z_]+\.[A-Za-z_]+)[\'"]/', $src, $b);

            foreach (array_merge($a[1], $b[1]) as $key) {
                if (! isset($found[$key]) || ! in_array($label, $found[$key], true)) {
                    $found[$key][] = $label;
                }
            }
        };

        $scan(APPPATH . 'Config/Routes.php');

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(APPPATH . 'Views', \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $scan($file->getPathname());
            }
        }

        return $found;
    }

    // ------------------------------------------------------------------- 2

    private function checkMapIsSane(AccessMap $map): void
    {
        CLI::newLine();
        CLI::write('2. Peta menyebut izin di luar katalognya sendiri', 'yellow');

        $unknown = $map->unknownGrants();

        if ($unknown === []) {
            CLI::write('   Tidak ada.', 'green');

            return;
        }

        foreach ($unknown as $roleType => $keys) {
            CLI::write('   ' . $roleType . ': ' . implode(', ', $keys), 'red');
            $this->problems++;
        }
    }

    // ------------------------------------------------------------------- 3

    /**
     * Database vs peta, dua arah.
     *
     * Yang HILANG berarti seseorang kehilangan akses yang seharusnya ia punya.
     * Yang BERLEBIH lebih penting lagi: itu akses yang tidak pernah diputuskan
     * siapa pun, dan §5 justru tentang itu.
     */
    private function checkGrantsMatchMap($db, AccessMap $map): void
    {
        CLI::newLine();
        CLI::write('3. Hibah di database vs peta', 'yellow');

        $rows = $db->table('role_permissions rp')
            ->select('r.name AS role_name, r.role_type, m.code, p.name AS perm')
            ->join('roles r', 'r.id = rp.role_id')
            ->join('permissions p', 'p.id = rp.permission_id')
            ->join('menus m', 'm.id = p.menu_id')
            ->where('r.deleted_at', null)
            ->get()
            ->getResultArray();

        $actual = [];

        foreach ($rows as $row) {
            $actual[(string) $row['role_type']][$row['role_name']][] = $row['code'] . '.' . $row['perm'];
        }

        $clean = true;

        foreach (array_keys($map->grants) as $roleType) {
            $expected = array_flip($map->grantsFor($roleType));

            foreach ($actual[$roleType] ?? [] as $roleName => $held) {
                $extra   = array_values(array_diff($held, array_keys($expected)));
                $missing = array_values(array_diff(array_keys($expected), $held));

                if ($extra !== []) {
                    CLI::write("   {$roleName} ({$roleType}) memegang " . count($extra)
                        . ' izin di luar peta: ' . implode(', ', array_slice($extra, 0, 8))
                        . (count($extra) > 8 ? ' ...' : ''), 'red');
                    $this->problems++;
                    $clean = false;
                }

                if ($missing !== []) {
                    CLI::write("   {$roleName} ({$roleType}) kekurangan " . count($missing)
                        . ' izin: ' . implode(', ', array_slice($missing, 0, 8))
                        . (count($missing) > 8 ? ' ...' : ''), 'red');
                    $this->problems++;
                    $clean = false;
                }
            }
        }

        // Kedudukan yang tidak dikenal peta sama sekali — mis. role ber-
        // `role_type` NULL, yang `CompanyScopeService` perlakukan sebagai GUEST.
        foreach (array_keys($actual) as $roleType) {
            if (! isset($map->grants[$roleType])) {
                CLI::write("   role_type `{$roleType}` tidak dikenal peta: "
                    . implode(', ', array_keys($actual[$roleType])), 'red');
                $this->problems++;
                $clean = false;
            }
        }

        if ($clean) {
            CLI::write('   Cocok.', 'green');
        }
    }

    // ------------------------------------------------------------------- 4

    private function checkMenusHaveCategory($db): void
    {
        CLI::newLine();
        CLI::write('4. Menu aktif tanpa kategori (jatuh ke "Others" di sidebar)', 'yellow');

        $rows = $db->query(
            'SELECT code FROM menus
              WHERE is_active
                AND id NOT IN (SELECT menu_id FROM menu_category_details)
              ORDER BY code',
        )->getResultArray();

        if ($rows === []) {
            CLI::write('   Tidak ada.', 'green');

            return;
        }

        foreach ($rows as $row) {
            CLI::write('   ' . $row['code'], 'red');
            $this->problems++;
        }
    }

    // ------------------------------------------------------------------- 5

    /**
     * Petugas tahap QC yang sudah tidak berhak — pindah perusahaan, berganti
     * peran, atau dihapus. Penugasan seperti itu tidak memberi akses (gerbangnya
     * tetap menuntut `checkups.process` dan kepemilikan perusahaan), tetapi ia
     * membuat tahapnya TAMPAK berpetugas padahal tidak ada yang dapat
     * mengerjakannya — dan lot akan menggantung tanpa sebab yang terlihat.
     */
    private function checkQcAssignments(): void
    {
        CLI::newLine();
        CLI::write('5. Petugas tahap QC yang sudah tidak berhak', 'yellow');

        try {
            $stale = \App\Support\ServiceFactory::qcStageAssignmentService()->staleAssignments();
        } catch (Throwable $e) {
            CLI::write('   Dilewati: ' . $e->getMessage(), 'dark_gray');

            return;
        }

        if ($stale === []) {
            CLI::write('   Tidak ada.', 'green');

            return;
        }

        foreach ($stale as $row) {
            CLI::write(sprintf(
                '   %s masih tercatat pada tahap "%s" (perusahaan %s)',
                $row['username'],
                $row['stage_name'],
                $row['subcon_id'] === null ? 'bawaan' : (string) $row['subcon_id'],
            ), 'red');
            $this->problems++;
        }
    }

    // ------------------------------------------------------------------- 6

    /**
     * Tahap QC yang belum punya petugas.
     *
     * Sejak tahap kosong berhenti terbuka bagi semua QC, tahap seperti ini
     * MENGHENTIKAN lot yang sampai padanya. Kemacetannya sendiri tidak
     * menimbulkan galat apa pun — lot hanya berdiam, dan sebabnya baru
     * ketahuan bila ada yang memeriksa. Karena itu dilaporkan di sini.
     *
     * Tahap pertama dikecualikan: ia dicatat pelaksana produksi, bukan QC.
     */
    private function checkStagesHaveAssignees(): void
    {
        CLI::newLine();
        CLI::write('6. Tahap QC tanpa petugas (lot akan berhenti di sana)', 'yellow');

        try {
            $stages = \App\Support\ServiceFactory::qcStageAssignmentService()->unassignedStages();
        } catch (Throwable $e) {
            CLI::write('   Dilewati: ' . $e->getMessage(), 'dark_gray');

            return;
        }

        if ($stages === []) {
            CLI::write('   Tidak ada.', 'green');

            return;
        }

        foreach ($stages as $row) {
            CLI::write(sprintf(
                '   %s — %s%s  (%s)',
                $row['company'],
                $row['sequence'] === null ? '' : 'tahap ' . $row['sequence'] . ' ',
                '"' . $row['stage_name'] . '"',
                $row['hint'],
            ), 'red');
            $this->problems++;
        }
    }

    // ------------------------------------------------------------------- 7

    /**
     * Karyawan tanpa perusahaan.
     *
     * Perusahaannya sengaja TIDAK ditebak saat migration (§144) — karyawan lama
     * dipakai lot milik lebih dari satu perusahaan sekaligus, dan menebak
     * berarti mengklaim seseorang bekerja di tempat yang belum tentu benar.
     * Baris seperti ini tidak muncul pada daftar perusahaan mana pun, dan tidak
     * dapat diberi akun login.
     */
    private function checkEmployeesHaveCompany($db): void
    {
        CLI::newLine();
        CLI::write('7. Karyawan yang belum punya perusahaan', 'yellow');

        if (! $db->fieldExists('subcon_id', 'employees')) {
            CLI::write('   Dilewati: kolomnya belum ada.', 'dark_gray');

            return;
        }

        $rows = $db->table('employees')
            ->select('code, name')
            ->where('subcon_id', null)
            ->where('deleted_at', null)
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        if ($rows === []) {
            CLI::write('   Tidak ada.', 'green');

            return;
        }

        foreach ($rows as $row) {
            CLI::write('   ' . $row['code'] . ' — ' . $row['name'], 'red');
            $this->problems++;
        }

        CLI::write('   Tentukan perusahaannya lewat layar Employees.', 'dark_gray');
    }
}
