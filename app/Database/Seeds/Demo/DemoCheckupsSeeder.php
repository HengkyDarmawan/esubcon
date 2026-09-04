<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Lot produksi dan pemeriksaan mutunya (AUDIT_AND_REFACTOR.md §40, §45, §48, §49, §102).
 *
 * ---------------------------------------------------------------------------
 * MENGAPA LEWAT `CheckupStageService::confirm()`
 *
 * Satu tahap QC menyentuh empat hal sekaligus, dan hanya service yang mengurus
 * keempatnya di dalam SATU transaksi:
 *
 *   1. `checkup_stages` — catatan tahap berikut revisinya (§49)
 *   2. kolom lama `total_ok{n}` / `total_ng{n}` / `confirm{n}_*` — masih dibaca
 *      layar, PDF, dan laporan, jadi dual-write §96 belum boleh berhenti
 *   3. `checkups.status`, yang hanya boleh MAJU
 *   4. mutasi `FG_PRODUCTION` saat tahap final — inilah yang membuat barang jadi
 *      benar-benar menjadi stok subcon
 *
 * Memanggil `QualityControlService::recordStage()` langsung hanya mengerjakan (1)
 * dan audit-nya; tiga sisanya tidak terjadi, dan hasilnya adalah checkup yang
 * tampak selesai tetapi tidak menghasilkan satu pun barang.
 * ---------------------------------------------------------------------------
 *
 * ARITMETIKA YANG DIJAGA DATABASE (§48, §102 #3)
 *
 * `good + ng <= input`, dengan input tahap pertama = `total_production` dan input
 * tahap berikutnya = good tahap sebelumnya. Angka di bawah dipilih agar memenuhi
 * itu — barang tidak dapat bertambah di dalam pemeriksaan.
 *
 * Naskahnya sengaja tidak lurus semua:
 *
 * - satu lot berhenti di tahap 1, satu berhenti di tahap 2, sisanya selesai;
 * - satu lot punya REVISI tahap (§49) — nilai lamanya tetap terbaca;
 * - setiap lot punya NG, karena produksi tanpa cacat bukan data yang menguji apa pun;
 * - satu lot OVERPRODUKSI: barangnya lebih banyak dari yang diminta schedule,
 *   dan kelebihannya sah menjadi stok FG bebas (§53).
 */
final class DemoCheckupsSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * Naskah lot produksi.
     *
     * [kode schedule, kode FG, hari, jumlah produksi,
     *  [ [good, ng] per tahap yang dikonfirmasi ], alasan NG]
     */
    private const LOTS = [
        // Jalur utama WKI: selesai penuh, memasok pengiriman FG berikutnya.
        [DemoTransactionsSeeder::MAIN_FLOW_WKI, 'FG-KAOS-01', 50, 520,
            [[512, 8], [508, 4], [500, 8]], 'NG-JHT'],

        // Berhenti di tahap 1 — menunggu QC tahap 2. Lot inilah yang direvisi.
        [DemoTransactionsSeeder::MAIN_FLOW_WKI, 'FG-KEMEJA-01', 55, 200,
            [[190, 10]], 'NG-AKS'],

        // Berhenti di tahap 2 — menunggu QC akhir.
        [DemoTransactionsSeeder::MAIN_FLOW_WKI, 'FG-KAOS-01', 58, 300,
            [[295, 5], [290, 5]], 'NG-NDA'],

        // Overproduksi: schedule meminta 250, diproduksi 260 (§53).
        [DemoTransactionsSeeder::COMPLETED_WKI, 'FG-CELANA-01', 60, 260,
            [[258, 2], [256, 2], [254, 2]], 'NG-UKR'],

        // Jalur utama NEXA.
        [DemoTransactionsSeeder::MAIN_FLOW_NEXA, 'FG-KAOS-01', 62, 620,
            [[612, 8], [606, 6], [600, 6]], 'NG-WRN'],

        [DemoTransactionsSeeder::COMPLETED_NEXA, 'FG-KEMEJA-01', 65, 160,
            [[158, 2], [156, 2], [155, 1]], 'NG-SBK'],
    ];

    /** Lot yang tahap pertamanya dikoreksi ulang (§49). */
    private const REVISED_LOT_INDEX = 1;

    public function run(): void
    {
        if ($this->hasDemoCheckups()) {
            return;
        }

        $now     = $this->now();
        $stages  = ServiceFactory::checkupStageService();
        $codes   = ServiceFactory::documentCodeService();
        $machine = $this->idOf('machines', ['code' => 'MCH-001']);

        // Pemeriksa berbeda per tahap: tahap 1 operator produksi, tahap 2 dan 3
        // inspektur QC. Kolom `employee_id2`/`employee_id3` memang untuk itu.
        //
        // Diambil per PERUSAHAAN, bukan satu daftar untuk semua. Sejak
        // `employees.subcon_id` ada, karyawan milik perusahaannya masing-masing
        // — dan mencatat pemeriksa dari perusahaan lain persis kekeliruan yang
        // dicegah kolom itu (§5).

        foreach (self::LOTS as $index => [$scheduleCode, $fgCode, $day, $production, $stageResults, $ngReasonCode]) {
            $transactionId = $this->idOf('transactions', ['code' => $scheduleCode]);
            $subconId      = $this->subconOfSchedule($transactionId);
            $date          = DemoScenario::day($day);

            $checkupId = $this->createLot(
                transactionId: $transactionId,
                subconId: $subconId,
                fgCode: $fgCode,
                date: $date,
                production: $production,
                machineId: $machine,
                employeeId: $this->inspectorFor($subconId, 1),
                codes: $codes,
                now: $now,
            );

            foreach ($stageResults as $offset => [$good, $ng]) {
                $sequence = $offset + 1;

                $stages->confirm(
                    checkupId: $checkupId,
                    sequence: $sequence,
                    good: $good,
                    ng: $ng,
                    employeeId: $this->inspectorFor($subconId, $sequence),
                    note: sprintf('Pemeriksaan tahap %d lot %s.', $sequence, $fgCode),
                    actorId: $this->qcActorFor($subconId, $sequence),
                );

                $this->recordNgReasons($checkupId, $subconId, $sequence, (int) $ng, $ngReasonCode, $now);
            }

            if ($index === self::REVISED_LOT_INDEX) {
                $this->reviseFirstStage($checkupId, $this->inspectorFor($subconId, 1), $subconId);
            }
        }
    }

    // ------------------------------------------------------------------- lot

    /**
     * Satu lot produksi.
     *
     * `lot_produksi` dan `lot_compound` dinomori `DocumentCodeService`, bukan
     * `MAX() + 1` seperti kode lama (§40, §62): keduanya direset harian, dan dua
     * penyimpanan pada hari yang sama pernah menghasilkan nomor lot kembar —
     * padahal lot adalah penanda telusur produksi.
     */
    private function createLot(
        int $transactionId,
        int $subconId,
        string $fgCode,
        string $date,
        int $production,
        int $machineId,
        int $employeeId,
        \App\Services\DocumentCodeService $codes,
        string $now,
    ): int {
        $stockRowId = ServiceFactory::inventoryService()->resolveDetailId(
            $subconId,
            $this->idOf('main_products', ['code' => $fgCode]),
        );

        $this->db->table('checkups')->insert([
            'date_fix'       => $date,
            'date_use'       => $date,
            'employee_id'    => $employeeId,
            'machine_id'     => $machineId,
            'transaction_id' => $transactionId,
            // Baris STOK FG milik subcon — bukan katalog global. `FgReceiptService`
            // mencocokkan pengiriman dengan schedule lewat id yang sama.
            'product_id'       => $stockRowId,
            'total_production' => $production,
            'status'           => 1,
            'lot_produksi'     => $codes->next('lot_produksi', $date),
            'lot_compound'     => $codes->next('lot_compound', $date),
            'created_by'       => $employeeId,
            'updated_by'       => $employeeId,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        return (int) $this->db->insertID();
    }

    // -------------------------------------------------------------- alasan NG

    /**
     * Rincian penyebab NG.
     *
     * `ng_checkups` menunjuk dua katalog sekaligus: `master_checkups` (lama) dan
     * `ng_reasons` (baru, migration `2026-08-29-190000`). Keduanya diisi selama
     * pembacaannya belum berpindah — lihat `DemoMasterCheckupsSeeder`.
     */
    private function recordNgReasons(
        int $checkupId,
        int $subconId,
        int $sequence,
        int $ngQty,
        string $reasonCode,
        string $now,
    ): void {
        if ($ngQty <= 0) {
            return;
        }

        $reason = $this->db->table('ng_reasons')
            ->select('id, name')
            ->where(['subcon_id' => $subconId, 'code' => $reasonCode])
            ->get()->getRowArray();

        $step = $this->db->table('quality_workflow_steps qws')
            ->select('qws.id')
            ->join('quality_workflows qw', 'qw.id = qws.quality_workflow_id')
            ->where(['qw.subcon_id' => $subconId, 'qw.status' => 'active', 'qws.sequence' => $sequence])
            ->get()->getRowArray();

        $this->db->table('ng_checkups')->insert([
            'checkup_id'        => $checkupId,
            'master_checkup_id' => $this->idOf('master_checkups', ['name' => $reason['name']]),
            'ng_reason_id'      => (int) $reason['id'],
            'workflow_step_id'  => $step === null ? null : (int) $step['id'],
            'qty'               => $ngQty,
            'note'              => sprintf('%s — ditemukan pada tahap %d.', $reason['name'], $sequence),
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
    }

    // ---------------------------------------------------------------- revisi

    /**
     * Catat ulang tahap 1 sebagai REVISI, bukan sebagai penimpaan (§49).
     *
     * Angka lamanya tetap terbaca di `checkup_stages` dengan `revision = 0`, dan
     * alasannya wajib — tanpa alasan, koreksi tidak dapat dibedakan dari salah
     * ketik yang kedua. `confirm()` sendiri yang menolak bila alasannya kosong.
     */
    private function reviseFirstStage(int $checkupId, int $employeeId, int $subconId): void
    {
        ServiceFactory::checkupStageService()->confirm(
            checkupId: $checkupId,
            sequence: 1,
            good: 188,
            ng: 12,
            employeeId: $employeeId,
            note: 'Pemeriksaan ulang tahap 1.',
            revisionReason: 'Dua potong terlewat saat hitung pertama; kancing lepas pada keduanya.',
            actorId: $this->qcActorFor($subconId, 1),
        );
    }

    // ---------------------------------------------------------------- bantuan

    /**
     * Siapa yang menaikkan tahap ini.
     *
     * Keduanya berperan `qc` — yang membedakan adalah PENUGASAN tahap di
     * `DemoQcAssignmentsSeeder`: `qc1.*` memegang tahap 2, `qc2.*` memegang
     * tahap akhir. `CheckupStageService::confirm()` menolak aktor yang tidak
     * ditugaskan, jadi pemetaan di bawah bukan sekadar kerapian pencatatan —
     * salah aktor berarti seeder ini gagal, dan memang seharusnya begitu.
     *
     * Tahap 1 dicatat pelaksana produksi dan tidak ditugaskan kepada siapa pun,
     * sehingga `qc1.*` pun diterima di sana.
     */
    /**
     * Karyawan yang memeriksa tahap ini, dari perusahaan lot itu sendiri.
     *
     * Urutannya sejajar dengan `DemoEmployeesSeeder`: karyawan pertama tiap
     * perusahaan operator produksi, berikutnya QC tahap 2, lalu QC akhir. Bila
     * tahapnya melebihi jumlah karyawan, yang terakhir dipakai ulang — dataset
     * tidak perlu satu orang per tahap untuk membuktikan apa pun.
     */
    private function inspectorFor(int $subconId, int $sequence): int
    {
        $rows = $this->db->table('employees')
            ->select('id')
            ->where('subcon_id', $subconId)
            ->where('deleted_at', null)
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        if ($rows === []) {
            throw new \RuntimeException(
                "DemoCheckupsSeeder: subcon {$subconId} belum punya karyawan. "
                . 'Pastikan DemoEmployeesSeeder sudah jalan.',
            );
        }

        return (int) $rows[min($sequence, count($rows)) - 1]['id'];
    }

    private function qcActorFor(int $subconId, int $sequence): int
    {
        $suffix = strtolower($this->codeOfSubcon($subconId));

        return $this->idOf('users', [
            'username' => ($sequence >= 3 ? 'qc2.' : 'qc1.') . $suffix,
        ]);
    }

    private function codeOfSubcon(int $subconId): string
    {
        return (string) $this->db->table('subcons')
            ->select('code')
            ->where('id', $subconId)
            ->get()->getRowArray()['code'];
    }

    private function subconOfSchedule(int $transactionId): int
    {
        return (int) $this->db->table('transactions')
            ->select('subcon_id')
            ->where('id', $transactionId)
            ->get()->getRowArray()['subcon_id'];
    }

    private function hasDemoCheckups(): bool
    {
        return $this->db->table('checkups c')
            ->join('transactions t', 't.id = c.transaction_id')
            ->like('t.code', DemoScenario::MARKER, 'after')
            ->countAllResults() > 0;
    }
}
