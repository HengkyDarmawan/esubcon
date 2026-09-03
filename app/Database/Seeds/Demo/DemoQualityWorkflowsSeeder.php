<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;

/**
 * Alur pemeriksaan mutu per perusahaan (AUDIT_AND_REFACTOR.md §45, §49).
 *
 * Tahap QC bukan angka mati 1-2-3 di kolom `checkups.total_ok1..3`, melainkan
 * data: `quality_workflows` menyimpan alurnya, `quality_workflow_steps` menyimpan
 * tahap-tahapnya. `QualityControlService::stepsFor()` membaca dari sinilah, dan
 * tanpa baris di kedua tabel itu setiap pemanggilan `recordStage()` gagal.
 *
 * Dua constraint yang mengatur bentuk seeder ini:
 *
 * 1. `uq_qw_active_per_subcon` — TEPAT SATU alur aktif per perusahaan. Karena
 *    itu seeder mencari alur aktif yang sudah ada lebih dulu dan memperbaruinya;
 *    menyisipkan baris kedua akan ditolak database. Ini bukan kehati-hatian
 *    berlebihan: migration `2026-08-29-190000` sudah menanam satu alur aktif
 *    untuk setiap subcon yang ada saat itu.
 * 2. `uq_qws_one_final` — tepat satu tahap `is_final` per alur. Tahap finallah
 *    yang memicu FG masuk ke stok subcon, jadi ia tidak boleh ganda maupun nihil.
 *
 * `legacy_slot` memetakan tahap ke kolom lama `total_ok{n}` / `total_ng{n}`.
 * Selama layar dan PDF masih membaca kolom lama (§146), pemetaan itu wajib ada.
 */
final class DemoQualityWorkflowsSeeder extends Seeder
{
    use DemoSeedTrait;

    /** [sequence, nama tahap, is_final, legacy_slot] */
    private const STEPS = [
        [1, 'Pemeriksaan Awal',  false, 1],
        [2, 'QC Tahap 2',        false, 2],
        [3, 'QC Akhir',          true,  3],
    ];

    public function run(): void
    {
        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);

        foreach ([DemoScenario::IRC, DemoScenario::WKI, DemoScenario::NEXA] as $code) {
            $subconId   = $this->idOf('subcons', ['code' => $code]);
            $workflowId = $this->activeWorkflowFor($subconId, $createdBy, $now);

            // Tahapnya DIPERBARUI, tidak dihapus lalu ditulis ulang.
            //
            // `ng_checkups.workflow_step_id` menunjuk ke baris-baris ini
            // (`ngc_workflow_step_id_foreign`). Menghapusnya lebih dulu akan
            // ditolak Postgres begitu ada satu saja catatan NG yang merujuknya —
            // dan pada database yang sudah dipakai, itu keadaan yang biasa,
            // bukan pengecualian.
            foreach (self::STEPS as [$sequence, $stageName, $isFinal, $legacySlot]) {
                $this->upsert('quality_workflow_steps', [
                    'quality_workflow_id' => $workflowId,
                    'sequence'            => $sequence,
                ], [
                    'stage_name'  => $stageName,
                    'is_final'    => $isFinal,
                    'legacy_slot' => $legacySlot,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }

            // Tahap berlebih dari susunan lama dibuang — tetapi hanya yang tidak
            // dirujuk catatan NG mana pun. Tahap yang masih dirujuk dibiarkan:
            // menghapusnya berarti membuang keterangan tentang cacat yang
            // sungguh pernah ditemukan (§144).
            $this->db->query(
                'DELETE FROM quality_workflow_steps
                  WHERE quality_workflow_id = ?
                    AND sequence > ?
                    AND id NOT IN (SELECT workflow_step_id FROM ng_checkups WHERE workflow_step_id IS NOT NULL)',
                [$workflowId, count(self::STEPS)],
            );
        }
    }

    /**
     * Id alur aktif perusahaan ini — yang sudah ada bila ada, baru bila belum.
     * Lihat aturan (1) di docblock kelas.
     */
    private function activeWorkflowFor(int $subconId, int $createdBy, string $now): int
    {
        $existing = $this->db->table('quality_workflows')
            ->select('id')
            ->where(['subcon_id' => $subconId, 'status' => 'active'])
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            $this->db->table('quality_workflows')->where('id', $existing['id'])->update([
                'name'       => 'Alur QC Standar',
                'updated_at' => $now,
            ]);

            return (int) $existing['id'];
        }

        $this->db->table('quality_workflows')->insert([
            'subcon_id'      => $subconId,
            'name'           => 'Alur QC Standar',
            'revision'       => 1,
            'effective_from' => DemoScenario::day(0),
            'status'         => 'active',
            'created_by'     => $createdBy,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        return (int) $this->db->insertID();
    }
}
