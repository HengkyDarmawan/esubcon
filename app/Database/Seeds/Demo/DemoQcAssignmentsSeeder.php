<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Petugas tiap tahap QC (AUDIT_AND_REFACTOR.md §4, §45).
 *
 * §4: pengguna QC "can only perform QC stages assigned to their user/employee/
 * company configuration". Yang menentukan adalah PENUGASAN, bukan nama peran —
 * dan sejak port ini, penugasan itu punya tempat menyimpannya:
 * `quality_workflow_step_users`.
 *
 * Susunan demo sengaja memakai satu peran (`qc`) untuk semua petugas, lalu
 * membedakannya lewat tahap. Itulah yang ingin dibuktikan dataset ini: dua orang
 * dengan peran identik tetap tidak dapat menekan tombol yang sama, karena yang
 * menggerbanginya bukan peran melainkan tahap yang ditugaskan kepadanya.
 *
 * ---------------------------------------------------------------------------
 * TAHAP 1 SENGAJA TIDAK DITUGASKAN
 *
 * "Pemeriksaan Awal" dicatat pelaksana produksi saat membuat lot
 * (`Checkup::store()`, `confirm(sequence: 1)`), bukan oleh QC. Menugaskannya ke
 * seorang QC justru akan mengunci pembuatan lot bagi penjahit.
 *
 * Tahap tanpa petugas berarti terbuka bagi siapa pun yang memegang
 * `checkups.process` di perusahaan itu — jadi tidak menugaskan bukan berarti
 * tidak dapat dikerjakan.
 * ---------------------------------------------------------------------------
 *
 * Aman diulang: dikunci `uq_qwsu_step_user`, dan penugasan yang tidak lagi
 * disebut di bawah dicabut lebih dulu supaya susunannya benar-benar mengikuti
 * daftar ini.
 *
 * Butuh `DemoQualityWorkflowsSeeder` (alur + tahapnya) dan `DemoUsersSeeder`.
 */
final class DemoQcAssignmentsSeeder extends Seeder
{
    use DemoSeedTrait;

    /** username => [kode perusahaan, daftar sequence tahap yang dipegangnya] */
    private const ASSIGNMENTS = [
        // QC sisi pemberi kerja memegang KEDUA tahap alur IRC. Satu orang boleh
        // memegang lebih dari satu tahap — perusahaan kecil memang begitu, dan
        // yang tidak boleh adalah tahap tanpa petugas, bukan orang tanpa tahap.
        'qc.irc'   => [DemoScenario::IRC,  [2, 3]],

        // Dua tahap, dua orang, pada perusahaan yang sama — supaya penolakan
        // "ini bukan tahapmu" benar-benar dapat diuji.
        'qc1.wki'  => [DemoScenario::WKI,  [2]],
        'qc2.wki'  => [DemoScenario::WKI,  [3]],
        'qc1.nexa' => [DemoScenario::NEXA, [2]],
        'qc2.nexa' => [DemoScenario::NEXA, [3]],
    ];

    public function run(): void
    {
        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);

        $rows = [];

        foreach (self::ASSIGNMENTS as $username => [$subconCode, $sequences]) {
            $subconId = $this->idOf('subcons', ['code' => $subconCode]);
            $userId   = $this->idOf('users', ['username' => $username]);

            foreach ($sequences as $sequence) {
                $rows[] = [
                    'workflow_step_id' => $this->stepId($subconId, $sequence),
                    'user_id'          => $userId,
                    'created_by'       => $createdBy,
                    'created_at'       => $now,
                ];
            }
        }

        $userIds = array_column($rows, 'user_id');

        // Cabut penugasan lama pengguna-pengguna ini lebih dulu. Tanpa itu,
        // memindahkan seseorang dari tahap 2 ke tahap 3 akan membuatnya
        // memegang keduanya.
        if ($userIds !== []) {
            $this->db->table('quality_workflow_step_users')->whereIn('user_id', $userIds)->delete();
        }

        if ($rows !== []) {
            $this->db->table('quality_workflow_step_users')->insertBatch($rows);
        }
    }

    /** Id tahap ke-`$sequence` pada alur aktif milik perusahaan ini. */
    private function stepId(int $subconId, int $sequence): int
    {
        $row = $this->db->table('quality_workflow_steps s')
            ->select('s.id')
            ->join('quality_workflows w', 'w.id = s.quality_workflow_id')
            ->where('w.subcon_id', $subconId)
            ->where('w.status', 'active')
            ->where('s.sequence', $sequence)
            ->get()
            ->getRowArray();

        if ($row === null) {
            throw new \RuntimeException(sprintf(
                'DemoQcAssignmentsSeeder: tahap %d pada alur aktif subcon %d tidak ditemukan. '
                . 'Pastikan DemoQualityWorkflowsSeeder sudah jalan.',
                $sequence,
                $subconId,
            ));
        }

        return (int) $row['id'];
    }
}
