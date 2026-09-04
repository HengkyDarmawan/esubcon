<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Menyusun alur QC per subcon (AUDIT_AND_REFACTOR.md §45, §16, §68, §90).
 *
 * §45 membolehkan tiap subcon punya alur pemeriksaan sendiri, dan port 10
 * memindahkan bentuknya ke data. Tetapi **tidak ada satu layar pun yang dapat
 * menyusunnya**: alur hanya lahir dari seeder, dan mengubahnya berarti menyunting
 * database dengan tangan. Kemampuan yang tidak dapat dicapai siapa pun sama saja
 * dengan tidak ada.
 *
 * **Perubahan alur adalah REVISI, bukan suntingan.** Ini bukan kehati-hatian
 * berlebih: `checkup_stages.workflow_step_id` menunjuk baris tahap, dan
 * `stage_name` ikut disalin ke setiap catatan. Mengubah tahap yang ada berarti
 * menulis ulang arti pemeriksaan yang sudah terjadi — Revisi 1 berubah bunyinya
 * karena Revisi 2 dibuat. §16/§68/§90 meminta persis kebalikannya: yang lama
 * tetap utuh, yang baru berlaku ke depan.
 *
 * Karena itu `revise()` tidak pernah menyentuh baris tahap yang ada. Ia
 * menonaktifkan alur yang berlaku dan menerbitkan revisi berikutnya di
 * sebelahnya.
 */
final class QualityWorkflowService
{
    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Terbitkan revisi berikutnya dari alur QC satu subcon.
     *
     * `$subconId` boleh `null` — itulah alur bawaan, yang dipakai subcon yang
     * belum punya alur sendiri.
     *
     * @param list<array{stage_name:string, is_final?:bool, legacy_slot?:int|null}> $steps
     *
     * @return int id alur yang baru berlaku
     *
     * @throws BusinessRuleException
     */
    public function revise(
        ?int $subconId,
        array $steps,
        ?string $name = null,
        ?string $effectiveFrom = null,
        ?int $actorId = null,
    ): int {
        $normalized = $this->normalize($steps);

        $current  = $this->activeWorkflow($subconId);
        $revision = $current === null ? 1 : ((int) $current['revision'] + 1);

        $this->db->transBegin();

        try {
            if ($current !== null) {
                // §90: yang lama tidak dihapus. Ia hanya berhenti berlaku,
                // sehingga catatan QC yang menunjuk tahapnya tetap terbaca.
                $this->db->table('quality_workflows')->where('id', $current['id'])->update([
                    'status'       => 'inactive',
                    'effective_to' => $effectiveFrom ?? date('Y-m-d'),
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);
            }

            $now = date('Y-m-d H:i:s');

            $this->db->table('quality_workflows')->insert([
                'subcon_id'      => $subconId,
                'name'           => $name ?? ($current['name'] ?? 'Alur QC'),
                'revision'       => $revision,
                'effective_from' => $effectiveFrom ?? date('Y-m-d'),
                'status'         => 'active',
                'created_by'     => $actorId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $workflowId = (int) $this->db->insertID();

            $newStepIds = [];

            foreach ($normalized as $step) {
                $this->db->query(
                    'INSERT INTO quality_workflow_steps
                         (quality_workflow_id, sequence, stage_name, is_final, legacy_slot, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        $workflowId,
                        $step['sequence'],
                        $step['stage_name'],
                        $step['is_final'],
                        $step['legacy_slot'],
                        $now,
                        $now,
                    ],
                );

                $newStepIds[$step['sequence']] = (int) $this->db->insertID();
            }

            // Petugas tiap tahap ikut pindah ke revisi ini.
            //
            // Revisi menerbitkan baris tahap yang BARU (§90) — id lamanya tetap
            // dirujuk catatan QC yang sudah terjadi. Penugasan menunjuk id
            // tahap, jadi tanpa dua langkah di bawah, menyunting nama satu tahap
            // saja sudah cukup untuk menghapus seluruh pembagian tugas dan
            // diam-diam membuka setiap tahap bagi setiap QC.
            $assignments = ServiceFactory::qcStageAssignmentService();

            if ($current !== null) {
                $assignments->carryForward((int) $current['id'], $workflowId, $actorId);
            }

            // Penugasan yang DIKIRIM layar menggantikan yang terbawa — tetapi
            // hanya untuk tahap yang benar-benar menyebutkannya. Tahap yang
            // tidak dikirimi kunci `assignees` mempertahankan petugasnya, supaya
            // penyunting yang belum mengenal kolom itu tidak menghapus
            // penugasan yang tidak pernah ia tampilkan.
            foreach ($normalized as $step) {
                if ($step['assignees'] === null) {
                    continue;
                }

                $assignments->assign($newStepIds[$step['sequence']], $step['assignees'], $actorId);
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ServiceFactory::auditService()->record(
            action: 'QC_WORKFLOW_REVISED',
            entityType: 'quality_workflow',
            entityId: $workflowId,
            before: $current === null ? null : ['revision' => $current['revision'], 'id' => $current['id']],
            after: ['revision' => $revision, 'stages' => count($normalized)],
            userId: $actorId,
            subconId: $subconId,
        );

        return $workflowId;
    }

    /**
     * Alur yang sedang berlaku, beserta tahapnya.
     *
     * @return array<string, mixed>|null
     */
    public function activeWorkflow(?int $subconId): ?array
    {
        $builder = $this->db->table('quality_workflows')
            ->where('status', 'active');

        $builder = $subconId === null
            ? $builder->where('subcon_id', null)
            : $builder->where('subcon_id', $subconId);

        $row = $builder->orderBy('revision', 'DESC')->get(1)->getFirstRow('array');

        if ($row === null) {
            return null;
        }

        $steps = $this->db->table('quality_workflow_steps')
            ->where('quality_workflow_id', $row['id'])
            ->orderBy('sequence', 'ASC')
            ->get()->getResultArray();

        // Petugas tiap tahap ikut dibawa — satu query untuk seluruh alur, bukan
        // satu per tahap. Layar penyunting dan layar daftar dua-duanya
        // membutuhkannya, dan menanyakannya belakangan berarti N+1 pada halaman
        // yang menampilkan seluruh perusahaan sekaligus (`overview()`).
        $assignees = ServiceFactory::qcStageAssignmentService()
            ->assigneesOfWorkflow((int) $row['id']);

        foreach ($steps as $i => $step) {
            $steps[$i]['assignees'] = $assignees[(int) $step['id']] ?? [];
        }

        $row['steps'] = $steps;

        return $row;
    }

    /**
     * Alur yang BERLAKU bagi tiap subcon, untuk layar daftar.
     *
     * Subcon yang belum punya alur sendiri ditampilkan memakai alur bawaan —
     * dinyatakan apa adanya, bukan dibiarkan kosong seolah tidak punya alur.
     *
     * @return list<array<string, mixed>>
     */
    public function overview(): array
    {
        $default = $this->activeWorkflow(null);

        $subcons = $this->db->table('subcons')
            ->select('id, name')
            ->orderBy('name', 'ASC')
            ->get()->getResultArray();

        $rows = [[
            'subcon_id'   => null,
            'subcon_name' => 'Bawaan (dipakai subcon tanpa alur sendiri)',
            'workflow'    => $default,
            'inherited'   => false,
        ]];

        foreach ($subcons as $subcon) {
            $own = $this->activeWorkflow((int) $subcon['id']);

            $rows[] = [
                'subcon_id'   => (int) $subcon['id'],
                'subcon_name' => $subcon['name'],
                'workflow'    => $own ?? $default,
                'inherited'   => $own === null,
            ];
        }

        return $rows;
    }

    /**
     * Riwayat revisi satu alur — yang lama tetap terbaca (§68).
     *
     * @return list<array<string, mixed>>
     */
    public function revisions(?int $subconId): array
    {
        $builder = $this->db->table('quality_workflows qw')
            ->select('qw.id, qw.revision, qw.status, qw.effective_from, qw.effective_to, qw.created_at,
                      COUNT(s.id) AS stage_count')
            ->join('quality_workflow_steps s', 's.quality_workflow_id = qw.id', 'left')
            ->groupBy('qw.id, qw.revision, qw.status, qw.effective_from, qw.effective_to, qw.created_at');

        $builder = $subconId === null
            ? $builder->where('qw.subcon_id', null)
            : $builder->where('qw.subcon_id', $subconId);

        return $builder->orderBy('qw.revision', 'DESC')->get()->getResultArray();
    }

    // ---------------------------------------------------------------- privat

    /**
     * @param list<array<string, mixed>> $steps
     *
     * @return list<array{sequence:int, stage_name:string, is_final:bool, legacy_slot:int|null, assignees:list<int>|null}>
     *
     * @throws BusinessRuleException
     */
    private function normalize(array $steps): array
    {
        $clean = [];

        foreach ($steps as $step) {
            $name = trim((string) ($step['stage_name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $clean[] = [
                'sequence'   => count($clean) + 1,
                'stage_name' => $name,
                'is_final'   => (bool) ($step['is_final'] ?? false),

                // `null` dan `[]` berbeda artinya, dan perbedaannya penting:
                // `null` = layar tidak berbicara soal petugas, pertahankan yang
                // terbawa dari revisi sebelumnya; `[]` = layar berbicara, dan
                // jawabannya "tidak ada petugas". Menyamakan keduanya berarti
                // penyunting lama menghapus penugasan yang tidak ia tampilkan.
                'assignees' => isset($step['assignees']) && is_array($step['assignees'])
                    ? array_values(array_map('intval', $step['assignees']))
                    : null,

                // Tiga tahap pertama tetap memetakan ke kolom lama supaya layar
                // dan laporan yang belum berpindah tetap terisi (§96, §142).
                // Tahap keempat dan seterusnya tidak punya slot, dan itu bukan
                // kegagalan: kolom lama memang hanya menampung tiga.
                'legacy_slot' => count($clean) < 3 ? count($clean) + 1 : null,
            ];
        }

        if ($clean === []) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Alur QC harus punya sekurang-kurangnya satu tahap.',
                context: [],
            );
        }

        $finals = array_values(array_filter($clean, static fn (array $s): bool => $s['is_final']));

        if (count($finals) !== 1) {
            throw BusinessRuleException::ruleViolation(
                rule: count($finals) === 0
                    // §51: tanpa tahap akhir, tidak ada yang menentukan kapan FG
                    // boleh masuk persediaan — dan produksi akan mandek di sana.
                    ? 'Tepat satu tahap harus ditandai sebagai tahap akhir, karena tahap itulah '
                      . 'yang menentukan kapan hasil produksi masuk persediaan FG.'
                    : 'Hanya satu tahap yang boleh ditandai sebagai tahap akhir; '
                      . 'saat ini ada ' . count($finals) . '.',
                context: ['final_count' => count($finals)],
            );
        }

        // Tahap akhir harus benar-benar yang terakhir. Menandai tahap tengah
        // sebagai akhir membuat FG masuk persediaan sementara pemeriksaan
        // sesudahnya masih berjalan.
        if ($finals[0]['sequence'] !== count($clean)) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Tahap akhir harus tahap terakhir pada urutannya. "%s" berada di urutan %d '
                    . 'dari %d tahap.',
                    $finals[0]['stage_name'],
                    $finals[0]['sequence'],
                    count($clean),
                ),
                context: ['final_sequence' => $finals[0]['sequence'], 'total' => count($clean)],
            );
        }

        return $clean;
    }
}
