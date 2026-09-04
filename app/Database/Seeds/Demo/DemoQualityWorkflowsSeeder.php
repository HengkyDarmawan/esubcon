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

            // Lepaskan penanda akhir dari SELURUH tahap lebih dulu.
            //
            // `uq_qws_one_final` membolehkan tepat satu tahap `is_final` per
            // alur. Bila alur yang ada sekarang lebih panjang — mis. empat tahap
            // yang disusun lewat layar Alur QC, dengan tahap keempat sebagai
            // akhir — maka menandai tahap ketiga sebagai akhir sementara yang
            // keempat masih menyandangnya akan ditolak indeks itu, dan seeder
            // gagal di tengah jalan.
            //
            // Melepas dulu membuat urutannya tidak lagi menentukan. Ini bukan
            // keadaan hipotetis: alur lebih dari tiga tahap memang dapat
            // disusun, dan §45 justru menghendakinya.
            $this->db->table('quality_workflow_steps')
                ->where('quality_workflow_id', $workflowId)
                ->update(['is_final' => false, 'updated_at' => $now]);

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
            // dirujuk apa pun. Tahap yang masih dirujuk dibiarkan: menghapusnya
            // berarti membuang keterangan tentang pemeriksaan yang sungguh
            // pernah terjadi (§144), dan kedua foreign key-nya memang RESTRICT.
            //
            // `checkup_stages` ikut diperiksa, bukan hanya `ng_checkups`:
            // setiap tahap yang pernah dikonfirmasi menyimpan barisnya di sana,
            // dan alur empat tahap yang sudah dipakai pasti punya.
            $this->db->query(
                'DELETE FROM quality_workflow_steps
                  WHERE quality_workflow_id = ?
                    AND sequence > ?
                    AND id NOT IN (SELECT workflow_step_id FROM ng_checkups WHERE workflow_step_id IS NOT NULL)
                    AND id NOT IN (SELECT workflow_step_id FROM checkup_stages WHERE workflow_step_id IS NOT NULL)',
                [$workflowId, count(self::STEPS)],
            );

            // Bila tahap berlebih tetap tinggal karena masih dirujuk, alur ini
            // punya lebih banyak tahap daripada yang diminta seeder — dan tahap
            // akhirnya kini ada di tempat yang salah. Katakan, jangan diamkan:
            // dataset yang alur QC-nya tidak seperti yang tertulis akan
            // menyesatkan setiap pengujian yang memakainya.
            $surplus = $this->db->table('quality_workflow_steps')
                ->where('quality_workflow_id', $workflowId)
                ->where('sequence >', count(self::STEPS))
                ->countAllResults();

            if ($surplus > 0) {
                log_message('warning', sprintf(
                    '[QC] Alur subcon %d masih menyisakan %d tahap di luar susunan demo '
                    . 'karena tahap-tahap itu sudah dipakai catatan QC.',
                    $subconId,
                    $surplus,
                ));
            }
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
