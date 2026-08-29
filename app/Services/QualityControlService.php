<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Alur QC per subcon dan aritmetika tahapannya
 * (AUDIT_AND_REFACTOR.md §45, §47, §48, §51, §102).
 *
 * Dua hal yang ditutup kelas ini.
 *
 * **1. Jumlah tahap tidak lagi dipahat di kode.** Alurnya dibaca dari
 * `quality_workflows` milik subcon yang bersangkutan (§45). Alur tiga tahap
 * yang berlaku hari ini di-seed sebagai data, sehingga tidak ada yang berubah
 * sekarang — tetapi subcon yang hanya punya dua tahap, atau punya empat, kini
 * dapat dinyatakan tanpa menambah kolom.
 *
 * **2. Aritmetika QC divalidasi.** Sebelum ini tidak ada satu pun pemeriksaan:
 * `total_ok1` dan `total_ng1` hanya `required`, dan tidak ada yang memastikan
 *
 *     good + ng <= input
 *
 * maupun bahwa input tahap berikutnya berasal dari good tahap sebelumnya (§48).
 * Akibatnya angka yang mustahil dapat tersimpan — dan sejak port 6,
 * `total_ok3` LANGSUNG menjadi stok FG (§51). Artinya satu salah ketik pada
 * tahap akhir menambah persediaan yang tidak pernah diproduksi.
 *
 * §102 menyatakannya sebagai invarian yang harus dijaga:
 *
 *     QC Good + NG tidak boleh melebihi input tahapnya
 *     FG final tidak boleh dibuat sebelum QC final
 */
final class QualityControlService
{
    /** Pemetaan tahap ke kolom lama, selama `checkups` masih berkolom tetap. */
    private const LEGACY_COLUMNS = [
        1 => ['good' => 'total_ok1', 'ng' => 'total_ng1'],
        2 => ['good' => 'total_ok2', 'ng' => 'total_ng2'],
        3 => ['good' => 'total_ok3', 'ng' => 'total_ng3'],
    ];

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Tahapan QC yang berlaku untuk satu subcon (§45).
     *
     * Alur milik subcon dipakai bila ada; bila tidak, alur bawaan. Bila keduanya
     * tidak ada, ini kesalahan konfigurasi — bukan alasan untuk menebak tiga
     * tahap seperti sebelumnya (§149).
     *
     * @return list<array{id:int, sequence:int, stage_name:string, is_final:bool, legacy_slot:int|null}>
     *
     * @throws BusinessRuleException
     */
    public function stepsFor(?int $subconId): array
    {
        $workflowId = $this->workflowIdFor($subconId);

        $rows = $this->db->table('quality_workflow_steps')
            ->select('id, sequence, stage_name, is_final, legacy_slot')
            ->where('quality_workflow_id', $workflowId)
            ->orderBy('sequence', 'ASC')
            ->get()->getResultArray();

        if ($rows === []) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Alur QC tidak memiliki satu tahap pun. Lengkapi konfigurasinya terlebih dahulu.',
                context: ['subcon_id' => $subconId, 'workflow_id' => $workflowId],
            );
        }

        return array_map(static fn (array $r): array => [
            'id'          => (int) $r['id'],
            'sequence'    => (int) $r['sequence'],
            'stage_name'  => $r['stage_name'],
            'is_final'    => db_bool($r['is_final']),
            'legacy_slot' => $r['legacy_slot'] === null ? null : (int) $r['legacy_slot'],
        ], $rows);
    }

    /** Tahap terakhir — yang menentukan kapan FG boleh dibuat (§51, §102). */
    public function finalStepFor(?int $subconId): array
    {
        foreach ($this->stepsFor($subconId) as $step) {
            if ($step['is_final']) {
                return $step;
            }
        }

        throw BusinessRuleException::ruleViolation(
            rule: 'Alur QC tidak menandai satu pun tahap sebagai tahap akhir, '
                . 'sehingga tidak dapat ditentukan kapan FG boleh masuk persediaan.',
            context: ['subcon_id' => $subconId],
        );
    }

    /**
     * Input yang sah untuk satu tahap (§48).
     *
     * Tahap pertama menerima jumlah produksi; tahap berikutnya menerima good
     * dari tahap sebelumnya — bukan angka yang diketik ulang pengguna, yang
     * membuat rantainya dapat diputus tanpa ketahuan.
     *
     * @param array<string, mixed> $checkup
     *
     * @throws BusinessRuleException
     */
    public function inputForSequence(array $checkup, ?int $subconId, int $sequence): string
    {
        $steps = $this->stepsFor($subconId);

        if ($sequence === ($steps[0]['sequence'] ?? 1)) {
            return $this->num($checkup['total_production'] ?? 0);
        }

        $previous = null;
        foreach ($steps as $index => $step) {
            if ($step['sequence'] === $sequence) {
                $previous = $steps[$index - 1] ?? null;
                break;
            }
        }

        if ($previous === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Tahap QC dengan urutan {$sequence} tidak ada pada alur ini.",
                context: ['subcon_id' => $subconId, 'sequence' => $sequence],
            );
        }

        return $this->goodOf($checkup, $previous);
    }

    /**
     * Periksa satu tahap sebelum disimpan (§48, §102).
     *
     * Tiga hal yang dijaga:
     *
     *   - good dan ng tidak negatif;
     *   - good + ng tidak melebihi input tahapnya;
     *   - tahap yang inputnya nol tidak dapat menghasilkan good.
     *
     * §48 juga menyebut "prevent impossible arithmetic" — dan menjumlahkan
     * kurang dari input dibiarkan sah, karena sisa yang belum diperiksa memang
     * mungkin ada.
     *
     * @param array<string, mixed> $checkup
     *
     * @throws BusinessRuleException
     */
    public function assertStageIsPossible(
        array $checkup,
        ?int $subconId,
        int $sequence,
        string|int|float $good,
        string|int|float $ng,
    ): void {
        $goodQty = $this->num($good);
        $ngQty   = $this->num($ng);
        $input   = $this->inputForSequence($checkup, $subconId, $sequence);

        $stageName = $this->stageNameFor($subconId, $sequence);

        foreach ([['good', $goodQty], ['NG', $ngQty]] as [$label, $value]) {
            if (bccomp($value, '0', 0) < 0) {
                throw BusinessRuleException::ruleViolation(
                    rule: "Jumlah {$label} pada {$stageName} tidak boleh negatif.",
                    context: ['sequence' => $sequence, 'good' => $goodQty, 'ng' => $ngQty],
                );
            }
        }

        $total = bcadd($goodQty, $ngQty, 0);

        if (bccomp($total, $input, 0) > 0) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Pada %s, jumlah good (%s) dan NG (%s) totalnya %s, melebihi yang masuk ke tahap ini (%s). '
                    . 'Barang tidak dapat bertambah di dalam pemeriksaan.',
                    $stageName,
                    $goodQty,
                    $ngQty,
                    $total,
                    $input,
                ),
                context: [
                    'sequence' => $sequence,
                    'input'    => $input,
                    'good'     => $goodQty,
                    'ng'       => $ngQty,
                ],
            );
        }
    }

    /**
     * §102: FG final tidak boleh dibuat sebelum tahap akhir dilalui.
     *
     * @param array<string, mixed> $checkup
     *
     * @throws BusinessRuleException
     */
    public function assertFinalStage(?int $subconId, int $sequence): void
    {
        $final = $this->finalStepFor($subconId);

        if ($sequence !== $final['sequence']) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'FG hanya boleh masuk persediaan setelah %s (tahap %d), bukan pada tahap %d.',
                    $final['stage_name'],
                    $final['sequence'],
                    $sequence,
                ),
                context: ['sequence' => $sequence, 'final_sequence' => $final['sequence']],
            );
        }
    }

    /**
     * Rekap seluruh tahap satu checkup — bahan layar QC (§118) dan analisis NG (§93).
     *
     * @param array<string, mixed> $checkup
     *
     * @return list<array<string, mixed>>
     */
    public function stageSummary(array $checkup, ?int $subconId): array
    {
        $summary = [];

        foreach ($this->stepsFor($subconId) as $step) {
            $input = $this->inputForSequence($checkup, $subconId, $step['sequence']);
            $good  = $this->goodOf($checkup, $step);
            $ng    = $this->ngOf($checkup, $step);

            $summary[] = [
                'step_id'     => $step['id'],
                'sequence'    => $step['sequence'],
                'stage_name'  => $step['stage_name'],
                'is_final'    => $step['is_final'],
                'input'       => $input,
                'good'        => $good,
                'ng'          => $ng,
                // Yang belum diperiksa — bukan NG, dan bukan pula good.
                'unaccounted' => bcsub($input, bcadd($good, $ng, 0), 0),
            ];
        }

        return $summary;
    }

    /**
     * Yield produksi (§81): final good / input produksi x 100.
     *
     * §81 mengingatkan agar tidak dikacaukan dengan konsumsi material — yield
     * menjawab "berapa yang jadi", bukan "berapa bahan yang terpakai" (§44).
     *
     * @param array<string, mixed> $checkup
     */
    public function yieldPercent(array $checkup, ?int $subconId): ?string
    {
        $input = $this->num($checkup['total_production'] ?? 0);

        if (bccomp($input, '0', 0) <= 0) {
            return null;
        }

        $finalGood = $this->goodOf($checkup, $this->finalStepFor($subconId));

        return bcdiv(bcmul($finalGood, '100', 4), $input, 2);
    }

    // ---------------------------------------------------------------- privat

    private function workflowIdFor(?int $subconId): int
    {
        if ($subconId !== null) {
            $row = $this->db->table('quality_workflows')
                ->select('id')
                ->where('subcon_id', $subconId)
                ->where('status', 'active')
                ->get()->getFirstRow('array');

            if ($row !== null) {
                return (int) $row['id'];
            }
        }

        $fallback = $this->db->table('quality_workflows')
            ->select('id')
            ->where('subcon_id', null)
            ->where('status', 'active')
            ->get()->getFirstRow('array');

        if ($fallback === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Tidak ada alur QC aktif, baik milik subcon ini maupun alur bawaan.',
                context: ['subcon_id' => $subconId],
            );
        }

        return (int) $fallback['id'];
    }

    private function stageNameFor(?int $subconId, int $sequence): string
    {
        foreach ($this->stepsFor($subconId) as $step) {
            if ($step['sequence'] === $sequence) {
                return $step['stage_name'];
            }
        }

        return "tahap {$sequence}";
    }

    /**
     * @param array<string, mixed>                                                     $checkup
     * @param array{sequence:int, legacy_slot:int|null, stage_name:string, id:int}      $step
     */
    private function goodOf(array $checkup, array $step): string
    {
        return $this->legacyValue($checkup, $step, 'good');
    }

    /**
     * @param array<string, mixed>                                                     $checkup
     * @param array{sequence:int, legacy_slot:int|null, stage_name:string, id:int}      $step
     */
    private function ngOf(array $checkup, array $step): string
    {
        return $this->legacyValue($checkup, $step, 'ng');
    }

    /**
     * Baca nilai tahap dari kolom lama.
     *
     * Tahap yang tidak punya `legacy_slot` — yaitu tahap pada alur yang dibuat
     * setelah migrasi — belum punya tempat penyimpanan. Nilainya nol, dan itu
     * dinyatakan di sini alih-alih ditebak, supaya keterbatasannya terlihat
     * saat alur baru pertama kali dipakai (§146).
     *
     * @param array<string, mixed>                                                     $checkup
     * @param array{sequence:int, legacy_slot:int|null, stage_name:string, id:int}      $step
     */
    private function legacyValue(array $checkup, array $step, string $which): string
    {
        $slot = $step['legacy_slot'];

        if ($slot === null || ! isset(self::LEGACY_COLUMNS[$slot])) {
            $this->logger->warning(
                '[QC] Tahap tanpa legacy_slot belum memiliki kolom penyimpanan; nilainya dibaca sebagai 0.',
                ['step' => $step['stage_name'], 'sequence' => $step['sequence']],
            );

            return '0';
        }

        return $this->num($checkup[self::LEGACY_COLUMNS[$slot][$which]] ?? 0);
    }

    private function num(string|int|float|null $value): string
    {
        $value = trim((string) ($value ?? '0'));

        if ($value === '') {
            $value = '0';
        }

        return bcadd($value, '0', 0);
    }
}
