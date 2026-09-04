<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Konfirmasi satu tahap QC, apa pun jumlah tahap pada alurnya
 * (AUDIT_AND_REFACTOR.md §45, §48, §49, §51, §96, §102, §142).
 *
 * Port 10 memindahkan BENTUK alur QC ke data dan port 23 memberi hasilnya
 * tempat menyimpan yang tidak terbatas tiga kolom. Yang belum: **tidak ada satu
 * pun yang membacanya**. Konfirmasi tahap masih ditulis langsung di controller,
 * bercabang tiga kali, dan dua hal ikut terkunci pada angka mati:
 *
 * **1. Tahap akhir dianggap selalu tahap 3.** FG masuk persediaan pada cabang
 * `status == 2`, tanpa memeriksa alurnya. Pada alur empat tahap, FG karena itu
 * masuk persediaan **sebelum pemeriksaan terakhir** — barang yang belum lolos
 * QC sudah terhitung siap kirim. §51 menyatakan dasarnya adalah QC **final**,
 * dan tahap mana yang final adalah milik alurnya, bukan milik kode.
 *
 * **2. Tahap keempat tidak dapat dimasukkan sama sekali.** Controller hanya
 * mengenal `total_ok1..3`. Sebuah alur boleh punya tahap keempat menurut §45 dan
 * menurut skemanya, tetapi tidak ada jalan memasukkan angkanya — sehingga §45
 * baru benar setengah: alurnya boleh berbeda, asal tetap muat di tiga kolom.
 *
 * Kelas ini menutup keduanya. Satu jalan untuk semua tahap: aritmetikanya
 * diperiksa, hasilnya dicatat sebagai revisi (§49), kolom lama tetap ditulis
 * selama tahapnya masih punya `legacy_slot` (§96/§142), dan FG baru diposting
 * ketika tahap yang barusan dikonfirmasi memang tahap akhir menurut alurnya.
 */
final class CheckupStageService
{
    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Konfirmasi satu tahap QC.
     *
     * @return array{stage_id:int, is_final:bool, movement_id:int|null}
     *
     * @throws BusinessRuleException
     */
    public function confirm(
        int $checkupId,
        int $sequence,
        string|int|float $good,
        string|int|float $ng,
        ?int $employeeId = null,
        ?string $note = null,
        ?string $revisionReason = null,
        ?int $actorId = null,
    ): array {
        $qc       = ServiceFactory::qualityControlService();
        $checkup  = $this->findCheckupOrFail($checkupId);
        $subconId = $this->subconOf($checkup);

        $step  = $this->stepOrFail($qc->stepsFor($subconId), $sequence, $subconId);
        $final = $qc->finalStepFor($subconId);

        // §4: "can only perform QC stages assigned to their user/employee/
        // company configuration".
        //
        // Sampai sekarang tidak ada satu baris pun yang memeriksanya. Pembedaan
        // tahap sepenuhnya bergantung pada dua nama role dan dua nama izin —
        // dan `checkup.php` membuka tombolnya bila penggunanya punya SALAH SATU
        // dari keduanya, sehingga QC tahap akhir dapat menutup tahap kedua
        // tanpa ada yang menghalangi.
        //
        // Diperiksa di sini, bukan di controller: `confirm()` juga dipanggil
        // dari pembuatan lot dan dari seeder, dan gerbang yang hanya berdiri di
        // satu pintu bukan gerbang (§2.2).
        ServiceFactory::qcStageAssignmentService()->assertMayPerform(
            stepId: $step['id'],
            userId: $actorId,
            stageName: $step['stage_name'],
        );

        $this->assertPreviousStagesRecorded($qc, $checkupId, $subconId, $sequence);

        $this->db->transBegin();

        try {
            // §48/§49/§102 dijaga di dalam `recordStage()`: input tahap ini
            // adalah good tahap sebelumnya, dan koreksi wajib beralasan.
            $stageId = $qc->recordStage(
                checkupId: $checkupId,
                subconId: $subconId,
                sequence: $sequence,
                good: $good,
                ng: $ng,
                employeeId: $employeeId,
                note: $note,
                revisionReason: $revisionReason,
                actorId: $actorId,
            );

            $this->writeLegacyColumns($checkup, $step, $good, $ng, $employeeId, $note, $actorId, $sequence, $final);

            $isFinal    = $sequence === $final['sequence'];
            $movementId = $isFinal
                ? $this->postFinishedGoods($checkupId, $checkup, $good, $actorId)
                : null;

            $this->db->transCommit();

            return ['stage_id' => $stageId, 'is_final' => $isFinal, 'movement_id' => $movementId];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Tahap berikutnya yang menunggu dikonfirmasi, atau `null` bila alurnya
     * sudah selesai seluruhnya.
     *
     * Diturunkan dari apa yang sudah tercatat, bukan dari `checkups.status` —
     * status adalah angka yang dapat tertinggal, sedangkan catatan tahap adalah
     * kejadiannya sendiri (§70, §71).
     *
     * @return array<string, mixed>|null
     */
    public function nextStageFor(int $checkupId): ?array
    {
        $qc       = ServiceFactory::qualityControlService();
        $checkup  = $this->findCheckupOrFail($checkupId);
        $subconId = $this->subconOf($checkup);

        foreach ($qc->stepsFor($subconId) as $step) {
            if ($qc->currentStage($checkupId, $step['sequence']) === null) {
                return $step;
            }
        }

        return null;
    }

    /**
     * Bolehkah pengguna ini menutup tahap BERIKUTNYA dari tiap lot?
     *
     * Dipakai layar daftar checkup untuk memutuskan tombol Process muncul atau
     * tidak. Sebelumnya layar itu hanya memeriksa izin, sehingga QC tahap akhir
     * melihat tombol pada lot yang baru menunggu tahap kedua — dan menekannya
     * berhasil, karena di sisi server pun tidak ada yang memeriksa.
     *
     * Ditulis sebagai operasi borongan dengan sengaja. Menanyakannya satu per
     * satu berarti tiga query per baris pada halaman yang biasa memuat ratusan
     * lot (§122).
     *
     * @param  list<int> $checkupIds
     * @return array<int, bool> checkup id => boleh atau tidak
     */
    public function processableBy(array $checkupIds, ?int $userId): array
    {
        return array_map(
            static fn (array $row): bool => $row['allowed'],
            $this->stageStatusFor($checkupIds, $userId),
        );
    }

    /**
     * Keadaan tahap tiap lot: sudah sampai mana, menunggu apa, dan kalau tidak
     * dapat diproses — KENAPA.
     *
     * Sebab penolakan dibedakan karena tindak lanjutnya berbeda, dan layar yang
     * hanya menyembunyikan tombol tanpa mengatakan sebabnya membuat orang
     * menyangka aplikasinya rusak (§107):
     *
     *   `done`       seluruh tahap sudah dicatat;
     *   `unassigned` tahap berikutnya belum punya petugas — lot BERHENTI di
     *                sini sampai seseorang menetapkannya di layar Alur QC;
     *   `not_yours`  tahap berikutnya milik orang lain;
     *   `no_flow`    perusahaannya belum punya alur QC sama sekali.
     *
     * @param  list<int> $checkupIds
     * @return array<int, array{allowed:bool, sequence:int|null, total:int, stage_name:string|null, reason:string}>
     */
    public function stageStatusFor(array $checkupIds, ?int $userId): array
    {
        $checkupIds = array_values(array_unique(array_map('intval', $checkupIds)));

        if ($checkupIds === []) {
            return [];
        }

        $qc          = ServiceFactory::qualityControlService();
        $assignments = ServiceFactory::qcStageAssignmentService();

        $subconOf   = $this->subconOfCheckups($checkupIds);
        $recordedTo = $this->lastRecordedSequence($checkupIds);

        $stepsBySubcon = [];
        $status        = [];

        foreach ($checkupIds as $checkupId) {
            $subconId = $subconOf[$checkupId] ?? null;
            $cacheKey = $subconId === null ? 'default' : (string) $subconId;

            if (! array_key_exists($cacheKey, $stepsBySubcon)) {
                try {
                    $stepsBySubcon[$cacheKey] = $qc->stepsFor($subconId);
                } catch (BusinessRuleException) {
                    // Perusahaan tanpa alur sama sekali. Layarnya tidak boleh
                    // menawarkan tombol yang pasti gagal.
                    $stepsBySubcon[$cacheKey] = [];
                }
            }

            $steps = $stepsBySubcon[$cacheKey];
            $total = count($steps);

            // Tahap dicatat berurutan — `assertPreviousStagesRecorded()` yang
            // menjamin, jadi tahap berikutnya adalah yang tercatat terakhir + 1.
            $nextSequence = ($recordedTo[$checkupId] ?? 0) + 1;
            $next         = null;

            foreach ($steps as $step) {
                if ($step['sequence'] === $nextSequence) {
                    $next = $step;

                    break;
                }
            }

            if ($steps === []) {
                $status[$checkupId] = [
                    'allowed' => false, 'sequence' => null, 'total' => 0,
                    'stage_name' => null, 'reason' => 'no_flow',
                ];

                continue;
            }

            if ($next === null) {
                $status[$checkupId] = [
                    'allowed' => false, 'sequence' => null, 'total' => $total,
                    'stage_name' => null, 'reason' => 'done',
                ];

                continue;
            }

            $allowed = $assignments->mayPerform($next['id'], $userId, $next['sequence']);

            $status[$checkupId] = [
                'allowed'    => $allowed,
                'sequence'   => $next['sequence'],
                'total'      => $total,
                'stage_name' => $next['stage_name'],
                'reason'     => match (true) {
                    $allowed => 'ok',
                    $assignments->assigneesOf($next['id']) === [] => 'unassigned',
                    default  => 'not_yours',
                },
            ];
        }

        return $status;
    }

    /**
     * @param  list<int> $checkupIds
     * @return array<int, int|null> checkup id => subcon id
     */
    private function subconOfCheckups(array $checkupIds): array
    {
        $rows = $this->db->table('checkups c')
            ->select('c.id, t.subcon_id')
            ->join('transactions t', 't.id = c.transaction_id', 'left')
            ->whereIn('c.id', $checkupIds)
            ->get()
            ->getResultArray();

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['id']] = $row['subcon_id'] === null ? null : (int) $row['subcon_id'];
        }

        return $map;
    }

    /**
     * @param  list<int> $checkupIds
     * @return array<int, int> checkup id => sequence tertinggi yang sudah tercatat
     */
    private function lastRecordedSequence(array $checkupIds): array
    {
        $rows = $this->db->table('checkup_stages')
            ->select('checkup_id, MAX(sequence) AS max_sequence')
            ->whereIn('checkup_id', $checkupIds)
            ->groupBy('checkup_id')
            ->get()
            ->getResultArray();

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['checkup_id']] = (int) $row['max_sequence'];
        }

        return $map;
    }

    /**
     * Berapa yang MASUK ke satu tahap (§48).
     *
     * Tahap pertama menerima jumlah produksi; tahap berikutnya menerima good
     * tahap sebelumnya — dibaca dari `checkup_stages`, bukan dari kolom lama.
     * Perbedaannya menentukan: tahap keempat tidak punya pendahulu di kolom
     * lama, sehingga membacanya dari sana akan menghasilkan nol dan seluruh
     * tahap terakhir tampak mustahil.
     *
     * @throws BusinessRuleException
     */
    public function inputForStage(int $checkupId, int $sequence): string
    {
        $qc       = ServiceFactory::qualityControlService();
        $checkup  = $this->findCheckupOrFail($checkupId);
        $subconId = $this->subconOf($checkup);
        $steps    = $qc->stepsFor($subconId);

        if ($sequence === ($steps[0]['sequence'] ?? 1)) {
            return $this->num($checkup['total_production'] ?? 0);
        }

        $previous = null;

        foreach ($steps as $i => $step) {
            if ($step['sequence'] === $sequence) {
                $previous = $steps[$i - 1] ?? null;
                break;
            }
        }

        if ($previous === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Tahap QC dengan urutan {$sequence} tidak ada pada alur ini.",
                context: ['checkup_id' => $checkupId, 'sequence' => $sequence],
            );
        }

        $recorded = $qc->currentStage($checkupId, $previous['sequence']);

        return $recorded === null ? '0' : $this->num($recorded['good_qty']);
    }

    /**
     * Rekap tahap satu checkup untuk layar (§118).
     *
     * Dibaca dari `checkup_stages`, sehingga alur berapa pun tahapnya terbaca
     * seluruhnya — bukan hanya tiga yang pertama.
     *
     * @return list<array<string, mixed>>
     */
    public function summaryFor(int $checkupId): array
    {
        $qc      = ServiceFactory::qualityControlService();
        $checkup = $this->findCheckupOrFail($checkupId);

        $summary = $qc->stageSummaryFromStages($checkupId, $this->subconOf($checkup));
        $final   = $qc->finalStepFor($this->subconOf($checkup));

        foreach ($summary as &$row) {
            $row['is_final']  = $row['sequence'] === $final['sequence'];
            $row['revisions'] = $qc->stageRevisions($checkupId, (int) $row['sequence']);
        }

        return $summary;
    }

    // ---------------------------------------------------------------- privat

    /**
     * Tahap tidak boleh dilompati (§48).
     *
     * Tanpa penjaga ini seseorang dapat mengisi tahap 3 tanpa tahap 2 pernah
     * ada, dan inputnya kemudian diambil dari tahap 1 — angkanya terlihat wajar,
     * padahal satu pemeriksaan tidak pernah terjadi.
     *
     * @param list<array<string, mixed>> $steps
     *
     * @throws BusinessRuleException
     */
    private function assertPreviousStagesRecorded(
        QualityControlService $qc,
        int $checkupId,
        ?int $subconId,
        int $sequence,
    ): void {
        foreach ($qc->stepsFor($subconId) as $step) {
            if ($step['sequence'] >= $sequence) {
                break;
            }

            if ($qc->currentStage($checkupId, $step['sequence']) === null) {
                throw BusinessRuleException::ruleViolation(
                    rule: sprintf(
                        '%s (tahap %d) belum dicatat, sehingga tahap %d belum dapat dikonfirmasi.',
                        $step['stage_name'],
                        $step['sequence'],
                        $sequence,
                    ),
                    context: ['checkup_id' => $checkupId, 'missing_sequence' => $step['sequence']],
                );
            }
        }
    }

    /**
     * Tulis juga ke kolom lama, selama tahapnya masih punya tempat di sana
     * (§96, §142).
     *
     * Tahap keempat dan seterusnya tidak punya `legacy_slot`, dan itu bukan
     * kegagalan: kolom lama memang hanya menampung tiga. Yang penting hasilnya
     * tetap tersimpan lengkap di `checkup_stages`.
     *
     * `checkups.status` ikut diperbarui supaya layar dan laporan lama tetap
     * berjalan — dibatasi 3, karena itulah nilai tertinggi yang dikenal
     * kolomnya.
     *
     * @param array<string, mixed> $checkup
     * @param array<string, mixed> $step
     * @param array<string, mixed> $final
     */
    private function writeLegacyColumns(
        array $checkup,
        array $step,
        string|int|float $good,
        string|int|float $ng,
        ?int $employeeId,
        ?string $note,
        ?int $actorId,
        int $sequence,
        array $final,
    ): void {
        $slot = $step['legacy_slot'];
        $data = [];

        if ($slot !== null) {
            $now  = date('Y-m-d H:i:s');
            $data = [
                "total_ok{$slot}"  => $good,
                "total_ng{$slot}"  => $ng,
                "note{$slot}"      => $note,
                "confirm{$slot}_by" => $actorId,
                "confirm{$slot}_at" => $now,
            ];

            // Slot 1 memakai `employee_id`, slot berikutnya `employee_idN` —
            // penamaan lama yang dipertahankan apa adanya.
            //
            // Hanya ditulis bila pemeriksanya memang disebutkan. `employee_id`
            // bertipe NOT NULL, sehingga menulisnya kosong akan menggagalkan
            // SELURUH transaksi — termasuk pencatatan tahapnya, yang tidak
            // punya hubungan apa pun dengan siapa pemeriksanya.
            if ($employeeId !== null) {
                $data[$slot === 1 ? 'employee_id' : "employee_id{$slot}"] = $employeeId;
            }
        }

        // Status hanya boleh maju. Mengonfirmasi ulang tahap 1 sebagai koreksi
        // tidak boleh memundurkan checkup yang sudah selesai (§49).
        $status = min($sequence, 3);

        if ($status > (int) ($checkup['status'] ?? 0)) {
            $data['status'] = $status;
        }

        if ($data !== []) {
            $this->db->table('checkups')->where('id', $checkup['id'])->update($data);
        }

        if ($slot === null) {
            $this->logger->info(sprintf(
                '[QC] Tahap %d (%s) tidak punya legacy_slot; hasilnya hanya tersimpan di checkup_stages.',
                $sequence,
                $step['stage_name'],
            ));
        }
    }

    /**
     * §51: good dari QC FINAL menjadi persediaan FG subcon.
     *
     * Dipanggil hanya ketika tahap yang barusan dikonfirmasi memang tahap akhir
     * menurut alurnya. Sebelum ini ia terikat pada tahap 3, sehingga alur empat
     * tahap memasukkan FG sebelum pemeriksaan terakhirnya.
     *
     * Koreksi pada tahap akhir memposting SELISIHNYA, bukan seluruh angkanya —
     * memposting ulang penuh akan menggandakan persediaan atas barang yang sama.
     *
     * @param array<string, mixed> $checkup
     */
    private function postFinishedGoods(
        int $checkupId,
        array $checkup,
        string|int|float $good,
        ?int $actorId,
    ): ?int {
        $detailId = (int) ($checkup['product_id'] ?? 0);

        if ($detailId <= 0) {
            return null;
        }

        $already = $this->alreadyPosted($checkupId);
        $delta   = bcsub($this->num($good), $already, 6);

        if (bccomp($delta, '0', 6) === 0) {
            return null;
        }

        return ServiceFactory::inventoryService()->postForDetail(
            mainProductDetailId: $detailId,
            type: bccomp($delta, '0', 6) > 0
                ? InventoryMovementType::FG_PRODUCTION
                : InventoryMovementType::REVERSAL,
            baseQty: $delta,
            documentType: 'checkup',
            documentId: $checkupId,
            note: bccomp($delta, '0', 6) > 0
                ? null
                : 'Koreksi hasil QC final: kelebihan sebelumnya dikembalikan (§49).',
            actorId: $actorId,
        );
    }

    /**
     * Berapa yang sudah pernah diposting sebagai hasil produksi checkup ini.
     *
     * Dibaca dari ledger, bukan dari kolom — ledger adalah sumber kebenarannya,
     * dan hanya ia yang tahu apa yang benar-benar sudah masuk (§59, §123).
     */
    private function alreadyPosted(int $checkupId): string
    {
        $row = $this->db->table('inventory_movements')
            ->selectSum('base_qty', 'total')
            ->where('document_type', 'checkup')
            ->where('document_id', $checkupId)
            ->whereIn('movement_type', [
                InventoryMovementType::FG_PRODUCTION->value,
                InventoryMovementType::REVERSAL->value,
            ])
            ->get()->getFirstRow('array');

        return $this->num($row['total'] ?? 0);
    }

    /**
     * @param list<array<string, mixed>> $steps
     *
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function stepOrFail(array $steps, int $sequence, ?int $subconId): array
    {
        foreach ($steps as $step) {
            if ($step['sequence'] === $sequence) {
                return $step;
            }
        }

        throw BusinessRuleException::ruleViolation(
            rule: "Tahap QC dengan urutan {$sequence} tidak ada pada alur ini.",
            context: ['subcon_id' => $subconId, 'sequence' => $sequence],
        );
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function findCheckupOrFail(int $checkupId): array
    {
        $row = $this->db->table('checkups')->where('id', $checkupId)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Checkup #{$checkupId} tidak ditemukan.",
                context: ['checkup_id' => $checkupId],
            );
        }

        return $row;
    }

    /** @param array<string, mixed> $checkup */
    private function subconOf(array $checkup): ?int
    {
        if (empty($checkup['transaction_id'])) {
            return null;
        }

        $row = $this->db->table('transactions')
            ->select('subcon_id')
            ->where('id', $checkup['transaction_id'])
            ->get()->getFirstRow('array');

        return isset($row['subcon_id']) ? (int) $row['subcon_id'] : null;
    }

    private function num(string|int|float|null $value): string
    {
        if (is_float($value)) {
            $value = number_format($value, 6, '.', '');
        }

        $value = trim((string) ($value ?? '0'));

        if ($value === '') {
            $value = '0';
        }

        return bcadd($value, '0', 6);
    }
}
