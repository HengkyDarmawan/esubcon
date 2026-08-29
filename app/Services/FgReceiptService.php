<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\FgRejectionDisposition;
use App\Enums\InventoryMovementType;
use App\Enums\StockCondition;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Penerimaan finished good oleh PT IRC
 * (AUDIT_AND_REFACTOR.md §56, §57, §58, §120, §121).
 *
 * §57 memisahkan tiga kuantitas yang selama ini hanya dua:
 *
 *     Diterima fisik = 100
 *     Diterima baik  =  95   -> menambah stok IRC, memenuhi schedule
 *     Ditolak        =   5   -> karantina, TIDAK memenuhi schedule
 *
 * Dua akibat yang ditutup kelas ini.
 *
 * **1. Barang tolak diam-diam menjadi stok baik.** Selama hanya ada
 * `qty_received`, seluruh 100 masuk stok FG IRC — persis yang §58 larang.
 *
 * **2. Barang tolak terhitung memenuhi schedule.** Pemenuhan dihitung dari
 * `qty_received`, padahal §56 menyatakan dasarnya adalah **penerimaan yang
 * DITERIMA BAIK**, bukan yang dikirim maupun yang diterima fisik.
 *
 * §56 juga menetapkan cara menghitungnya, dan alasannya:
 *
 *     Outstanding = Schedule Qty - Total Accepted Receipt
 *
 * diturunkan, bukan dikurangi-tambah dari saldo berjalan — "lebih aman dan
 * lebih mudah diaudit" (§71).
 */
final class FgReceiptService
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
     * Catat hasil pemeriksaan penerimaan satu baris pengiriman (§57).
     *
     * KEDUA sisinya diposting, masing-masing ke kondisinya sendiri:
     *
     *     diterima baik -> stok BAIK milik IRC
     *     ditolak       -> stok KARANTINA milik IRC (§58)
     *
     * Keduanya harus ada. Memposting yang baik saja membuat barang tolak
     * menguap; memposting seluruhnya sebagai baik membuat barang yang justru
     * dinyatakan tidak layak menjadi stok siap pakai.
     *
     * @throws BusinessRuleException
     */
    public function recordAcceptance(
        int $deliveryProductDetailId,
        string|int|float $receivedQty,
        string|int|float $acceptedQty,
        ?string $rejectNote = null,
        ?int $actorId = null,
    ): void {
        $received = $this->num($receivedQty);
        $accepted = $this->num($acceptedQty);

        $this->assertAcceptanceIsPossible($received, $accepted);

        $rejected = bcsub($received, $accepted, self::SCALE);
        $detail   = $this->findDetailOrFail($deliveryProductDetailId);
        $before   = $detail;

        $this->assertNotAlreadyRecorded($deliveryProductDetailId);

        $this->db->transBegin();

        try {
            $this->db->table('delivery_product_details')
                ->where('id', $deliveryProductDetailId)
                ->update([
                    'qty_received' => $received,
                    'qty_accepted' => $accepted,
                    'qty_rejected' => $rejected,
                    'reject_note'  => $rejectNote,
                    'updated_at'   => date('Y-m-d H:i:s'),
                ]);

            // §57: yang menambah stok FG IRC hanyalah yang diterima baik.
            if (bccomp($accepted, '0', self::SCALE) > 0) {
                ServiceFactory::inventoryService()->postForDetail(
                    mainProductDetailId: $this->ircStockRowFor($deliveryProductDetailId),
                    type: InventoryMovementType::FG_RECEIPT_IRC,
                    baseQty: $accepted,
                    documentType: DocumentType::DELIVERY_PRODUCT->value,
                    documentId: $deliveryProductDetailId,
                    note: 'Diterima dan lolos pemeriksaan.',
                    actorId: $actorId,
                );
            }

            // §58: barang tolak masuk karantina lebih dulu. Nasibnya diputuskan
            // kemudian, secara sadar — bukan ditentukan diam-diam di sini.
            //
            // Barisnya mencatat FAKTA penolakan; mutasi ke kondisi KARANTINA
            // yang memberinya SALDO. Tanpa yang kedua, barangnya ada di gudang
            // IRC tetapi tidak ada di mana pun menurut ledger — subcon berkurang
            // 10, IRC bertambah 8, dan dua sisanya menguap tanpa satu angka pun
            // yang menunjukkannya.
            if (bccomp($rejected, '0', self::SCALE) > 0) {
                $this->db->table('fg_rejections')->insert([
                    'delivery_product_detail_id' => $deliveryProductDetailId,
                    'qty'                        => $rejected,
                    'disposition'                => FgRejectionDisposition::QUARANTINE->value,
                    'reason'                     => $rejectNote,
                    'created_by'                 => $actorId,
                    'created_at'                 => date('Y-m-d H:i:s'),
                    'updated_at'                 => date('Y-m-d H:i:s'),
                ]);

                ServiceFactory::inventoryService()->postForDetail(
                    mainProductDetailId: $this->ircStockRowFor($deliveryProductDetailId),
                    type: InventoryMovementType::FG_RECEIPT_IRC,
                    baseQty: $rejected,
                    documentType: DocumentType::DELIVERY_PRODUCT->value,
                    documentId: $deliveryProductDetailId,
                    note: 'Diterima fisik namun ditolak QC — ditahan di karantina (§58).',
                    actorId: $actorId,
                    condition: StockCondition::QUARANTINE,
                );
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        // §69: penolakan penerimaan termasuk perubahan yang wajib diaudit.
        ServiceFactory::auditService()->record(
            action: 'FG_ACCEPTANCE',
            entityType: 'delivery_product_detail',
            entityId: $deliveryProductDetailId,
            before: $before,
            after: array_merge($detail, [
                'qty_received' => $received,
                'qty_accepted' => $accepted,
                'qty_rejected' => $rejected,
            ]),
            reason: $rejectNote,
        );
    }

    /**
     * Putuskan nasib barang tolak yang ada di karantina (§58).
     *
     * Keputusannya MENGGERAKKAN stoknya, bukan sekadar mengubah satu kolom:
     *
     *   | Keputusan               | Akibat pada stok                        |
     *   |-------------------------|-----------------------------------------|
     *   | `ACCEPT_WITH_DEVIATION` | KARANTINA -> BAIK, tetap di IRC         |
     *   | `SCRAP`                 | KARANTINA -> RUSAK, tetap di IRC        |
     *   | `RETURN_TO_SUBCON`      | tetap di karantina sampai retur         |
     *   | `REWORK`                | tetap di karantina sampai retur         |
     *
     * Dua yang terakhir sengaja tidak memindahkan apa pun di sini: barangnya
     * memang masih di gudang IRC. Ia baru berpindah ketika retur diterbitkan dan
     * dikonfirmasi, lengkap dengan surat jalan dan bukti terimanya — bukan pada
     * saat niatnya dicatat.
     *
     * Perpindahan `ACCEPT_WITH_DEVIATION` kini berupa TRANSFER, bukan penambahan.
     * Sebelumnya ia menambah stok baik tanpa mengurangi karantina, sehingga satu
     * barang terhitung dua kali.
     *
     * @throws BusinessRuleException
     */
    public function decideDisposition(
        int $rejectionId,
        FgRejectionDisposition $disposition,
        ?string $reason = null,
        ?int $actorId = null,
    ): void {
        if ($disposition === FgRejectionDisposition::QUARANTINE) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Karantina adalah keadaan awal, bukan keputusan. Pilih nasib barangnya.',
                context: ['fg_rejection_id' => $rejectionId],
            );
        }

        $rejection = $this->findRejectionOrFail($rejectionId);
        $current   = FgRejectionDisposition::from((string) $rejection['disposition']);

        // §66: keputusan yang sudah diambil tidak disunting diam-diam.
        if ($current->isFinal()) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Barang tolak ini sudah diputuskan sebagai "%s". Perubahannya memerlukan revisi, '
                    . 'agar keputusan sebelumnya tetap terbaca.',
                    $current->label(),
                ),
                context: ['fg_rejection_id' => $rejectionId, 'current' => $current->value],
            );
        }

        $this->db->transBegin();

        try {
            $this->db->table('fg_rejections')
                ->where('id', $rejectionId)
                ->update([
                    'disposition' => $disposition->value,
                    'reason'      => $reason,
                    'decided_by'  => $actorId,
                    'decided_at'  => date('Y-m-d H:i:s'),
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);

            $destination = $this->conditionFor($disposition);

            if ($destination !== null) {
                $this->moveOutOfQuarantine(
                    rejection: $rejection,
                    to: $destination,
                    note: $disposition->label() . ': ' . ($reason ?? '-'),
                    actorId: $actorId,
                );
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ServiceFactory::auditService()->record(
            action: 'FG_DISPOSITION',
            entityType: 'fg_rejection',
            entityId: $rejectionId,
            before: ['disposition' => $current->value],
            after: ['disposition' => $disposition->value],
            reason: $reason,
        );
    }

    /**
     * Pemenuhan schedule menurut §56.
     *
     *     Outstanding = Schedule Qty - Total Accepted Receipt
     *
     * Yang dijumlahkan adalah `qty_accepted`, BUKAN `qty_received` maupun qty
     * dikirim. §57 menyatakannya langsung: yang ditolak tidak boleh dihitung
     * sebagai pemenuhan yang berhasil.
     *
     * @return list<array{product_id:int, product_code:string|null, scheduled:string,
     *                    shipped:string, received:string, accepted:string, rejected:string,
     *                    outstanding:string}>
     */
    public function fulfillmentOf(int $transactionId): array
    {
        $rows = $this->db->query(
            "SELECT dpd.product_id,
                    mp.code AS product_code,
                    COALESCE(SUM(dpd.qty), 0)          AS shipped,
                    COALESCE(SUM(dpd.qty_received), 0) AS received,
                    COALESCE(SUM(dpd.qty_accepted), 0) AS accepted,
                    COALESCE(SUM(dpd.qty_rejected), 0) AS rejected
               FROM delivery_product_details dpd
               JOIN delivery_products dp ON dp.id = dpd.delivery_product_id
               LEFT JOIN main_product_details mpd ON mpd.id = dpd.product_id
               LEFT JOIN main_products mp ON mp.id = mpd.main_product_id
              WHERE dpd.transaction_id = ?
                AND dp.status = 'confirm'
              GROUP BY dpd.product_id, mp.code
              ORDER BY mp.code",
            [$transactionId],
        )->getResultArray();

        return array_map(function (array $row) use ($transactionId): array {
            $scheduled = $this->scheduledQtyFor($transactionId, (int) $row['product_id']);
            $accepted  = $this->num($row['accepted']);

            // §23: kelebihan bukan kekurangan.
            $outstanding = bcsub($scheduled, $accepted, self::SCALE);
            if (bccomp($outstanding, '0', self::SCALE) < 0) {
                $outstanding = $this->num(0);
            }

            return [
                'product_id'   => (int) $row['product_id'],
                'product_code' => $row['product_code'],
                'scheduled'    => $scheduled,
                'shipped'      => $this->num($row['shipped']),
                'received'     => $this->num($row['received']),
                'accepted'     => $accepted,
                'rejected'     => $this->num($row['rejected']),
                'outstanding'  => $outstanding,
            ];
        }, $rows);
    }

    /**
     * Barang tolak yang masih menunggu keputusan (§58, §120).
     *
     * @return list<array<string, mixed>>
     */
    public function quarantined(?int $transactionId = null): array
    {
        $builder = $this->db->table('fg_rejections r')
            ->select('r.id, r.qty, r.reason, r.created_at,
                      dpd.transaction_id, dpd.product_id,
                      dp.code AS delivery_code, mp.code AS product_code')
            ->join('delivery_product_details dpd', 'dpd.id = r.delivery_product_detail_id')
            ->join('delivery_products dp', 'dp.id = dpd.delivery_product_id', 'left')
            ->join('main_product_details mpd', 'mpd.id = dpd.product_id', 'left')
            ->join('main_products mp', 'mp.id = mpd.main_product_id', 'left')
            ->where('r.disposition', FgRejectionDisposition::QUARANTINE->value);

        if ($transactionId !== null) {
            $builder = $builder->where('dpd.transaction_id', $transactionId);
        }

        return $builder->orderBy('r.id', 'ASC')->get()->getResultArray();
    }

    /**
     * Barang tolak yang sudah diputuskan kembali ke subcon, tetapi returnya
     * belum diterbitkan (§58).
     *
     * Tanpa daftar ini keputusan "dikembalikan ke subcon" berhenti sebagai
     * niat: barangnya keluar dari layar karantina, tidak pernah masuk retur, dan
     * mengendap di gudang IRC tanpa satu pun layar yang menyebutnya.
     *
     * @return list<array<string, mixed>>
     */
    public function awaitingReturn(?int $transactionId = null): array
    {
        $builder = $this->db->table('fg_rejections r')
            ->select('r.id, r.qty, r.disposition, r.reason, r.decided_at,
                      dpd.transaction_id, dp.code AS delivery_code,
                      mp.code AS product_code, mp.name AS product_name,
                      t.subcon_id, s.name AS subcon_name')
            ->join('delivery_product_details dpd', 'dpd.id = r.delivery_product_detail_id')
            ->join('delivery_products dp', 'dp.id = dpd.delivery_product_id', 'left')
            ->join('main_product_details mpd', 'mpd.id = dpd.product_id', 'left')
            ->join('main_products mp', 'mp.id = mpd.main_product_id', 'left')
            ->join('transactions t', 't.id = dpd.transaction_id', 'left')
            ->join('subcons s', 's.id = t.subcon_id', 'left')
            ->whereIn('r.disposition', [
                FgRejectionDisposition::RETURN_TO_SUBCON->value,
                FgRejectionDisposition::REWORK->value,
            ])
            // Sudah masuk sebuah retur berarti sudah ditindaklanjuti — termasuk
            // retur yang masih draft, karena stoknya sudah bergerak saat itu.
            ->whereNotIn('r.id', static function ($sub) {
                return $sub->select('fg_rejection_id')
                    ->from('retur_details')
                    ->where('fg_rejection_id IS NOT NULL', null, false);
            });

        if ($transactionId !== null) {
            $builder = $builder->where('dpd.transaction_id', $transactionId);
        }

        return $builder->orderBy('r.id', 'ASC')->get()->getResultArray();
    }

    // ---------------------------------------------------------------- privat

    /**
     * Kondisi tujuan barang karantina menurut keputusannya, atau `null` bila
     * barangnya memang belum berpindah ke mana-mana.
     */
    private function conditionFor(FgRejectionDisposition $disposition): ?StockCondition
    {
        return match ($disposition) {
            FgRejectionDisposition::ACCEPT_WITH_DEVIATION => StockCondition::GOOD,
            FgRejectionDisposition::SCRAP                 => StockCondition::DAMAGED,

            // Masih di gudang IRC, masih karantina. Perpindahannya terjadi saat
            // retur dikonfirmasi — bukan saat keputusannya dicatat.
            FgRejectionDisposition::RETURN_TO_SUBCON,
            FgRejectionDisposition::REWORK,
            FgRejectionDisposition::QUARANTINE => null,
        };
    }

    /**
     * Pindahkan barang tolak keluar dari karantina, di gudang yang sama.
     *
     * @param array<string, mixed> $rejection
     *
     * @throws BusinessRuleException
     */
    private function moveOutOfQuarantine(
        array $rejection,
        StockCondition $to,
        string $note,
        ?int $actorId,
    ): void {
        $detailId = (int) $rejection['delivery_product_detail_id'];
        $stockRow = $this->db->table('main_product_details')
            ->select('subcon_id, main_product_id')
            ->where('id', $this->ircStockRowFor($detailId))
            ->get()->getFirstRow('array');

        ServiceFactory::inventoryService()->transfer(
            subconId: (int) $stockRow['subcon_id'],
            mainProductId: (int) $stockRow['main_product_id'],
            from: StockCondition::QUARANTINE,
            to: $to,
            baseQty: $this->num($rejection['qty']),
            documentType: DocumentType::DELIVERY_PRODUCT->value,
            documentId: $detailId,
            note: $note,
            actorId: $actorId,
        );
    }

    /**
     * §66: hasil pemeriksaan yang sudah tercatat tidak ditimpa diam-diam.
     *
     * Tanpa penjaga ini, memanggil ulang `recordAcceptance()` akan memposting
     * stoknya untuk kedua kalinya — dan barangnya berlipat tanpa ada satu pun
     * barang yang benar-benar datang.
     *
     * @throws BusinessRuleException
     */
    private function assertNotAlreadyRecorded(int $deliveryProductDetailId): void
    {
        $existing = $this->db->table('inventory_movements')
            ->where('document_type', DocumentType::DELIVERY_PRODUCT->value)
            ->where('document_id', $deliveryProductDetailId)
            ->where('movement_type', InventoryMovementType::FG_RECEIPT_IRC->value)
            ->countAllResults();

        if ($existing > 0) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Hasil pemeriksaan penerimaan untuk baris ini sudah tercatat. '
                    . 'Perubahannya memerlukan revisi, agar angka sebelumnya tetap terbaca (§66).',
                context: ['delivery_product_detail_id' => $deliveryProductDetailId],
            );
        }
    }

    /**
     * §102: barang tidak dapat bertambah di dalam pemeriksaan penerimaan.
     *
     * @throws BusinessRuleException
     */
    private function assertAcceptanceIsPossible(string $received, string $accepted): void
    {
        foreach ([['diterima fisik', $received], ['diterima baik', $accepted]] as [$label, $value]) {
            if (bccomp($value, '0', self::SCALE) < 0) {
                throw BusinessRuleException::ruleViolation(
                    rule: "Kuantitas {$label} tidak boleh negatif.",
                    context: ['received' => $received, 'accepted' => $accepted],
                );
            }
        }

        if (bccomp($accepted, $received, self::SCALE) > 0) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Diterima baik (%s) tidak boleh melebihi yang diterima fisik (%s). '
                    . 'Barang tidak dapat bertambah di dalam pemeriksaan.',
                    $this->trim($accepted),
                    $this->trim($received),
                ),
                context: ['received' => $received, 'accepted' => $accepted],
            );
        }
    }

    private function scheduledQtyFor(int $transactionId, int $productDetailId): string
    {
        $row = $this->db->table('transaction_details')
            ->selectSum('qty', 'total')
            ->where('transaction_id', $transactionId)
            ->where('product_id', $productDetailId)
            ->get()->getFirstRow('array');

        return $this->num($row['total'] ?? 0);
    }

    /**
     * Baris stok FG milik PT IRC untuk produk pada baris pengiriman ini.
     *
     * @throws BusinessRuleException
     */
    private function ircStockRowFor(int $deliveryProductDetailId): int
    {
        $row = $this->db->query(
            'SELECT mpd.main_product_id
               FROM delivery_product_details dpd
               JOIN main_product_details mpd ON mpd.id = dpd.product_id
              WHERE dpd.id = ?',
            [$deliveryProductDetailId],
        )->getRowArray();

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Produk pada baris pengiriman ini tidak dapat ditentukan.',
                context: ['delivery_product_detail_id' => $deliveryProductDetailId],
            );
        }

        // `subcons.main` bertipe integer di skema ini, bukan boolean —
        // mengikuti konvensi `SubconModel::getMain()`.
        $main = $this->db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');

        if ($main === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Perusahaan utama (PT IRC) belum ditetapkan, sehingga stok FG-nya tidak dapat dituju.',
                context: [],
            );
        }

        return ServiceFactory::inventoryService()->resolveDetailId(
            (int) $main['id'],
            (int) $row['main_product_id'],
        );
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function findDetailOrFail(int $id): array
    {
        $row = $this->db->table('delivery_product_details')->where('id', $id)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Baris pengiriman FG #{$id} tidak ditemukan.",
                context: ['delivery_product_detail_id' => $id],
            );
        }

        return $row;
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function findRejectionOrFail(int $id): array
    {
        $row = $this->db->table('fg_rejections')->where('id', $id)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Data penolakan FG #{$id} tidak ditemukan.",
                context: ['fg_rejection_id' => $id],
            );
        }

        return $row;
    }

    private function trim(string $value): string
    {
        $trimmed = rtrim(rtrim($value, '0'), '.');

        return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
    }

    private function num(string|int|float|null $value): string
    {
        if (is_float($value)) {
            $value = number_format($value, self::SCALE, '.', '');
        }

        $value = trim((string) ($value ?? '0'));

        if ($value === '') {
            $value = '0';
        }

        return bcadd($value, '0', self::SCALE);
    }
}
