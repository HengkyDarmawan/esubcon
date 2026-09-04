<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Penugasan petugas QC per TAHAP (AUDIT_AND_REFACTOR.md §4, §45).
 *
 * ---------------------------------------------------------------------------
 * MASALAHNYA
 *
 * §4 menyatakan pengguna QC "can only perform QC stages assigned to their
 * user/employee/company configuration" — penugasan, bukan nama role. Yang
 * dipakai selama ini justru nama role: `admin_checkup2` untuk tahap 1->2 dan
 * `admin_checkup3` untuk tahap 2->3, lewat izin `checkups.process2` dan
 * `checkups.process`.
 *
 * Cara itu sudah tidak menegakkan apa pun hari ini:
 *
 *   - `app/Views/dashboards/checkup.php:193` membuka tombol Process bila
 *     penggunanya punya `checkups.process` ATAU `checkups.process2` — kedua
 *     role lolos gerbang yang sama;
 *   - `CheckupStageService::confirm()` memeriksa bahwa tahap sebelumnya sudah
 *     tercatat, tetapi tidak pernah memeriksa SIAPA yang mengonfirmasi.
 *
 * Dan cara itu memang tidak bisa menampung alurnya. Port 10
 * (`2026-08-29-190000_CreateQualityWorkflows`) memindahkan jumlah dan nama
 * tahap ke data, berbeda-beda per subcon. Alur empat tahap akan menuntut role
 * `admin_checkup4`, izin `checkups.process4`, dan suntingan di view — dan itu
 * berulang untuk tahap kelima.
 * ---------------------------------------------------------------------------
 * BENTUKNYA
 *
 * Satu baris berarti "pengguna ini boleh menjalankan tahap ini". Karena
 * `quality_workflow_steps` sudah milik satu `quality_workflows.subcon_id`,
 * penugasannya otomatis terkurung perusahaan — tidak perlu kolom `subcon_id`
 * kedua yang dapat menyimpang dari yang pertama (§70).
 *
 * Tahap TANPA petugas berarti terbuka bagi siapa pun yang memegang
 * `checkups.process` di perusahaan itu. Itu disengaja: perusahaan yang tidak
 * membagi tahap tidak dipaksa menyetel apa-apa, dan tahap pertama
 * (Pemeriksaan Awal) memang dicatat pelaksana produksi saat membuat lot
 * (`Checkup.php`, `confirm(sequence: 1)`), bukan oleh QC.
 * ---------------------------------------------------------------------------
 * WAJIB JALAN SEBELUM `MergeQcRoles`
 *
 * Backfill di bawah membaca role `admin_checkup2`/`admin_checkup3` untuk
 * mengetahui siapa memegang tahap berapa. Migration berikutnya menggabungkan
 * keduanya menjadi `qc` — sesudah itu keterangan tersebut hilang. Urutan
 * tanggalnya karena itu bukan kebetulan.
 */
final class CreateQcStageAssignments extends Migration
{
    /** Role lama => `legacy_slot` tahap yang dipegangnya. */
    private const LEGACY_ROLE_SLOT = [
        'admin_checkup2' => 2,
        'admin_checkup3' => 3,
    ];

    public function up(): void
    {
        $this->createTable();
        $this->backfillFromLegacyRoles();
    }

    private function createTable(): void
    {
        $this->forge->addField([
            'id'               => ['type' => 'SERIAL'],
            'workflow_step_id' => ['type' => 'INT', 'null' => false],
            'user_id'          => ['type' => 'INT', 'null' => false],

            // Penugasan adalah keputusan, dan keputusan punya pembuat (§69).
            'created_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('quality_workflow_step_users', true);

        // Tahap yang dihapus membawa serta penugasannya — penugasan tanpa
        // tahap tidak berarti apa-apa. Pengguna TIDAK: menghapus pengguna
        // adalah soft delete di jalur ini, dan penugasannya tetap ingin
        // terbaca saat ditelusuri.
        $this->db->query(
            'ALTER TABLE quality_workflow_step_users ADD CONSTRAINT qwsu_step_id_foreign
             FOREIGN KEY (workflow_step_id) REFERENCES quality_workflow_steps(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE quality_workflow_step_users ADD CONSTRAINT qwsu_user_id_foreign
             FOREIGN KEY (user_id) REFERENCES users(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query(
            'CREATE UNIQUE INDEX uq_qwsu_step_user
             ON quality_workflow_step_users (workflow_step_id, user_id)'
        );
        // Ditanya dari arah pengguna pada tiap pemuatan layar checkup.
        $this->db->query(
            'CREATE INDEX idx_qwsu_user ON quality_workflow_step_users (user_id)'
        );
    }

    /**
     * Pindahkan pembedaan yang berlaku sekarang, apa adanya.
     *
     * Yang dicari adalah tahap ber-`legacy_slot` yang sesuai pada alur AKTIF
     * MILIK perusahaan pengguna itu. Alur bawaan (`subcon_id IS NULL`) sengaja
     * dilewati: ia dipakai bersama oleh setiap subcon yang belum punya alur
     * sendiri, sehingga menugaskan seseorang di sana akan menggerbangi lot
     * perusahaan lain juga (§5).
     */
    private function backfillFromLegacyRoles(): void
    {
        $now      = date('Y-m-d H:i:s');
        $assigned = 0;
        $skipped  = 0;

        foreach (self::LEGACY_ROLE_SLOT as $roleName => $slot) {
            $users = $this->db->table('users u')
                ->select('u.id AS user_id, su.subcon_id')
                ->join('roles r', 'r.id = u.role_id')
                ->join('subcon_users su', 'su.user_id = u.id', 'left')
                ->where('r.name', $roleName)
                ->where('u.deleted_at', null)
                ->get()
                ->getResultArray();

            foreach ($users as $user) {
                if ($user['subcon_id'] === null) {
                    $skipped++;

                    continue;
                }

                $step = $this->stepOfSubcon((int) $user['subcon_id'], $slot);

                if ($step === null) {
                    $skipped++;

                    continue;
                }

                $this->db->table('quality_workflow_step_users')->insert([
                    'workflow_step_id' => $step,
                    'user_id'          => (int) $user['user_id'],
                    'created_by'       => null,
                    'created_at'       => $now,
                ]);

                $assigned++;
            }
        }

        log_message(
            'info',
            "[QC] Penugasan tahap dari role lama: {$assigned} dipasang, {$skipped} dilewati "
            . '(pengguna tanpa perusahaan, atau perusahaan tanpa alur sendiri).',
        );
    }

    /** Id tahap ber-`legacy_slot` pada alur aktif milik subcon ini. */
    private function stepOfSubcon(int $subconId, int $slot): ?int
    {
        $row = $this->db->table('quality_workflow_steps s')
            ->select('s.id')
            ->join('quality_workflows w', 'w.id = s.quality_workflow_id')
            ->where('w.subcon_id', $subconId)
            ->where('w.status', 'active')
            ->where('s.legacy_slot', $slot)
            ->get()
            ->getRowArray();

        return $row === null ? null : (int) $row['id'];
    }

    public function down(): void
    {
        $this->forge->dropTable('quality_workflow_step_users', true);
    }
}
