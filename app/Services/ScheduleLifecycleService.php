<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CancelFlag;
use App\Enums\ScheduleLifecycle;
use App\Enums\TransactionStatus;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Daur hidup schedule, diturunkan dari kejadian
 * (AUDIT_AND_REFACTOR.md §19, §56, §70, §71, §121).
 *
 * §19 meminta satu daur hidup yang jelas. Yang ada adalah tujuh kolom status
 * terpisah — dan setelah ditelusuri, ketujuhnya bukan satu state machine yang
 * pecah, melainkan tujuh penanda FASE yang masing-masing menjawab pertanyaannya
 * sendiri. Menggantinya dengan satu kolom berarti membuang informasi.
 *
 * §70 memberi jalan yang benar:
 *
 *   > Jangan menduplikasi status turunan bila ia dapat dihitung dengan aman.
 *
 * Karena itu tidak ada kolom kedelapan di sini. Daur hidupnya dihitung dari
 * fakta yang sudah ada, sehingga tidak dapat berbeda dari kenyataan — kolom
 * saldo yang dapat menyimpang adalah persis masalah yang ditutup pada C-02 dan
 * C-08.
 *
 * **COMPLETED memakai definisi §19 yang sebenarnya**, bukan "sudah dikirim":
 *
 *   > Schedule fulfilled according to Accepted FG Receipt by IRC.
 *
 * Itu berarti yang menentukan selesai adalah penerimaan yang DITERIMA BAIK
 * (§56, §57) — bukan qty dikirim, dan bukan pula qty diterima fisik.
 */
final class ScheduleLifecycleService
{
    public const SCALE = 6;

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Daur hidup satu schedule.
     *
     * Urutan pemeriksaan disengaja: dari yang paling menentukan ke yang paling
     * umum. Pembatalan mengalahkan segalanya; selesai mengalahkan berjalan;
     * berjalan mengalahkan direvisi.
     *
     * REVISED sengaja berada di bawah IN_PROGRESS: begitu pekerjaannya bergerak,
     * keadaan operasional itulah yang menentukan tindakan berikutnya. Riwayat
     * revisinya tidak hilang — ia terbaca di panelnya sendiri, dan satu label
     * memang hanya dapat mengatakan satu hal.
     *
     * @throws BusinessRuleException
     */
    public function statusOf(int $transactionId): ScheduleLifecycle
    {
        $transaction = $this->findOrFail($transactionId);

        // §19: pembatalan adalah keadaan administratif yang mengalahkan sisanya.
        if ((int) ($transaction['status_cancel'] ?? 0) === CancelFlag::CANCELLED->value) {
            return ScheduleLifecycle::VOID;
        }

        // §19: belum dilepas selama kebutuhan materialnya belum dihitung.
        // `status_sj` DRAFT berarti alur material belum berjalan sama sekali.
        $released = (int) ($transaction['status_sj'] ?? 0) !== TransactionStatus::DRAFT->value;

        if (! $released) {
            return ScheduleLifecycle::DRAFT;
        }

        // §19: selesai ditentukan oleh penerimaan yang DITERIMA BAIK (§56).
        if ($this->isFulfilled($transactionId)) {
            return ScheduleLifecycle::COMPLETED;
        }

        // §19: berjalan begitu produksi atau pemenuhan sudah bergerak.
        if ($this->hasStarted($transactionId)) {
            return ScheduleLifecycle::IN_PROGRESS;
        }

        // §19: sudah dilepas lalu dikoreksi, tetapi pekerjaannya belum bergerak.
        //
        // Diturunkan dari ADANYA potret versi lama, bukan dari kolom tersendiri
        // (§70) — dan itu pula sebabnya keadaan ini tidak dapat diklaim tanpa
        // riwayatnya: "pernah diubah" tanpa "diubah dari apa" bukan keterangan,
        // hanya label.
        if (ServiceFactory::scheduleRevisionService()->revisionCount($transactionId) > 0) {
            return ScheduleLifecycle::REVISED;
        }

        return ScheduleLifecycle::RELEASED;
    }

    /**
     * Apakah seluruh baris schedule sudah terpenuhi (§19, §56)?
     *
     * Schedule tanpa satu pun baris FG dianggap BELUM terpenuhi — menyatakannya
     * selesai berarti mengklaim sesuatu yang tidak pernah dikerjakan.
     */
    public function isFulfilled(int $transactionId): bool
    {
        $lines = ServiceFactory::fgReceiptService()->fulfillmentOf($transactionId);

        if ($lines === []) {
            return false;
        }

        foreach ($lines as $line) {
            if (bccomp($line['outstanding'], '0', self::SCALE) > 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Apakah produksi atau pemenuhan sudah bergerak (§19)?
     *
     * Dua tanda yang sama-sama sah: produksi sudah dicatat, atau FG sudah
     * diterima sebagian. Keduanya diperiksa karena schedule dapat dipenuhi dari
     * stok FG yang sudah ada (§53) — tanpa produksi baru.
     */
    public function hasStarted(int $transactionId): bool
    {
        $produced = $this->db->table('checkups')
            ->where('transaction_id', $transactionId)
            ->countAllResults() > 0;

        if ($produced) {
            return true;
        }

        foreach (ServiceFactory::fgReceiptService()->fulfillmentOf($transactionId) as $line) {
            if (bccomp($line['accepted'], '0', self::SCALE) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ringkasan satu schedule untuk layar (§121).
     *
     * @return array{status: ScheduleLifecycle, label: string, badge: string,
     *               is_open: bool, fulfillment: list<array<string, mixed>>}
     */
    public function summaryOf(int $transactionId): array
    {
        $status = $this->statusOf($transactionId);

        return [
            'status'      => $status,
            'label'       => $status->label(),
            'badge'       => $status->badgeClass(),
            'is_open'     => $status->isOpen(),
            'fulfillment' => ServiceFactory::fgReceiptService()->fulfillmentOf($transactionId),
        ];
    }

    /**
     * Daur hidup untuk banyak schedule sekaligus — bahan layar daftar.
     *
     * @param list<int> $transactionIds
     *
     * @return array<int, ScheduleLifecycle>
     */
    public function statusFor(array $transactionIds): array
    {
        $out = [];

        foreach (array_unique($transactionIds) as $id) {
            try {
                $out[(int) $id] = $this->statusOf((int) $id);
            } catch (BusinessRuleException $e) {
                // Satu schedule yang hilang tidak boleh menggagalkan seluruh
                // daftar; dicatat agar terlihat, bukan diam.
                $this->logger->warning('[Schedule] Daur hidup tidak dapat dihitung: ' . $e->getMessage());
            }
        }

        return $out;
    }

    /**
     * §19: pembatalan hanya wajar bila belum ada transaksi hilir yang berarti.
     *
     * Yang dianggap berarti: produksi sudah tercatat, atau FG sudah diterima
     * baik. Keduanya berarti sudah ada barang dan biaya yang bergerak, sehingga
     * pembatalan akan menghapus fakta — §19 memintanya lewat revisi, bukan void.
     *
     * @throws BusinessRuleException
     */
    public function assertVoidable(int $transactionId): void
    {
        $transaction = $this->findOrFail($transactionId);

        if (! $this->hasStarted($transactionId)) {
            return;
        }

        throw BusinessRuleException::ruleViolation(
            rule: sprintf(
                'Schedule %s sudah memiliki produksi atau penerimaan FG, sehingga pembatalannya akan '
                . 'menghapus fakta yang sudah terjadi. Gunakan revisi untuk mengoreksinya.',
                $transaction['code'] ?? "#{$transactionId}",
            ),
            context: ['transaction_id' => $transactionId],
        );
    }

    // ---------------------------------------------------------------- privat

    /**
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function findOrFail(int $transactionId): array
    {
        $row = $this->db->table('transactions')
            ->select('id, code, status_sj, status_cancel')
            ->where('id', $transactionId)
            ->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Schedule #{$transactionId} tidak ditemukan.",
                context: ['transaction_id' => $transactionId],
            );
        }

        return $row;
    }
}
