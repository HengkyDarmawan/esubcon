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

    /**
     * Dokumen hilir yang lahir dari sebuah schedule (§19, §63, §66, §73).
     *
     * Dinyatakan sebagai data, bukan sebagai rangkaian `if` — sehingga
     * pertanyaan "apa saja yang lahir dari sebuah schedule?" punya satu tempat
     * untuk dijawab, dan menambah modul baru berarti menambah satu baris.
     *
     * `transaction_details`, `transaction_detail_bom_snapshots`,
     * `material_transactions`, dan `product_transactions` sengaja TIDAK ada di
     * sini: keempatnya adalah baris milik schedule itu sendiri, bukan dokumen
     * yang terbit karenanya. `stock_reservations` juga tidak — ia data
     * perencanaan yang memang dilepas saat schedule berakhir (§30).
     *
     * @var list<array{table: string, column: string, label: string}>
     */
    private const DOWNSTREAM = [
        // Permintaan material tidak menyimpan `transaction_id` sendiri: §29
        // meminta alokasinya yang menyimpan schedule mana saja yang menjadi
        // sebabnya, karena satu permintaan boleh menggabungkan beberapa
        // schedule. Jadi yang diperiksa adalah tabel alokasinya.
        ['table' => 'material_request_item_allocations', 'column' => 'transaction_id',    'label' => 'alokasi permintaan material'],
        ['table' => 'material_orders',                   'column' => 'purchase_order_id', 'label' => 'PO material'],
        ['table' => 'delivery_materials',                'column' => 'transaction_id',    'label' => 'surat jalan material'],
        ['table' => 'delivery_material_details',         'column' => 'transaction_id',    'label' => 'baris surat jalan material'],
        ['table' => 'checkups',                          'column' => 'transaction_id',    'label' => 'produksi / QC'],
        ['table' => 'material_issues',                   'column' => 'transaction_id',    'label' => 'pengeluaran material'],
        ['table' => 'delivery_products',                 'column' => 'transaction_id',    'label' => 'surat jalan barang jadi'],
        ['table' => 'delivery_product_details',          'column' => 'transaction_id',    'label' => 'baris surat jalan barang jadi'],
        ['table' => 'retur_details',                     'column' => 'transaction_id',    'label' => 'baris retur'],
        ['table' => 'transaction_revisions',             'column' => 'transaction_id',    'label' => 'revisi schedule'],
    ];

    /**
     * Apa saja yang sudah lahir dari schedule ini.
     *
     * @return array<string, int> label => jumlah, hanya yang tidak nol
     */
    public function downstreamOf(int $transactionId): array
    {
        $found = [];

        foreach (self::DOWNSTREAM as $rel) {
            // Kolomnya ikut diperiksa, bukan hanya tabelnya. Sebuah nama kolom
            // yang keliru di daftar di atas akan berubah menjadi galat SQL
            // mentah tepat pada saat penghapusan — yaitu saat penjagaan ini
            // justru paling dibutuhkan.
            if (! $this->db->tableExists($rel['table'])
                || ! $this->db->fieldExists($rel['column'], $rel['table'])) {
                continue;
            }

            $n = $this->db->table($rel['table'])
                ->where($rel['column'], $transactionId)
                ->countAllResults();

            if ($n > 0) {
                $found[$rel['label']] = ($found[$rel['label']] ?? 0) + $n;
            }
        }

        // Rantai referensi (§63, §64) diperiksa terpisah: ia mencatat hubungan
        // yang tidak selalu punya kolom sendiri, dan sebuah baris di sini
        // berarti ada dokumen lain yang menyebut schedule ini sebagai sebabnya.
        $refs = $this->db->table('document_references')
            ->groupStart()
            ->where('source_document_type', 'transaction')->where('source_document_id', $transactionId)
            ->groupEnd()
            ->orGroupStart()
            ->where('target_document_type', 'transaction')->where('target_document_id', $transactionId)
            ->groupEnd()
            ->countAllResults();

        if ($refs > 0) {
            $found['rantai referensi dokumen'] = $refs;
        }

        // Mutasi persediaan yang menyebut schedule ini sebagai dokumen
        // penyebabnya. Menghapus schedule akan memutus jejak baliknya (§59, §61).
        $movements = $this->db->table('inventory_movements')
            ->where('document_type', 'transaction')
            ->where('document_id', $transactionId)
            ->countAllResults();

        if ($movements > 0) {
            $found['mutasi persediaan'] = $movements;
        }

        return $found;
    }

    /**
     * Hentikan penghapusan permanen schedule yang sudah punya hilir (§19, §66, §73).
     *
     * §73 menyatakannya langsung: dokumen bisnis transaksional pada dasarnya
     * TIDAK dihapus secara fisik. Sampai port 36 tidak ada satu pun pemeriksaan
     * — `deleteTransaction()` menghapus header dan detailnya begitu saja.
     *
     * Akibatnya lebih jauh daripada sekadar meninggalkan baris menggantung.
     * `delivery_materials.transaction_id` dan `delivery_products.transaction_id`
     * dulu ber-`ON DELETE CASCADE`, sehingga menghapus satu schedule ikut
     * **melenyapkan surat jalannya** — dokumen final, sebagian sudah
     * dikonfirmasi, dan stoknya sudah bergerak di ledger. Mutasi persediaannya
     * tetap ada, menunjuk ke dokumen yang tidak lagi ada.
     *
     * @throws BusinessRuleException
     */
    public function assertHardDeletable(int $transactionId): void
    {
        $transaction = $this->findOrFail($transactionId);
        $downstream  = $this->downstreamOf($transactionId);

        if ($downstream === []) {
            return;
        }

        $rincian = [];
        foreach ($downstream as $label => $n) {
            $rincian[] = "{$n} {$label}";
        }

        throw BusinessRuleException::ruleViolation(
            rule: sprintf(
                'Schedule %s tidak dapat dihapus permanen karena sudah menurunkan dokumen lain: %s. '
                . 'Menghapusnya akan memutus jejak dokumen yang masih dipakai (§63) dan menghilangkan '
                . 'kejadian yang sudah terjadi. Gunakan Nonaktifkan untuk menyembunyikannya, atau '
                . 'Batalkan bila memang keliru dibuat.',
                $transaction['code'] ?? "#{$transactionId}",
                implode(', ', $rincian),
            ),
            context: ['transaction_id' => $transactionId, 'downstream' => $downstream],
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
