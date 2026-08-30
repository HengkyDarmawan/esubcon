<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\FgRejectionDisposition;
use App\Enums\InventoryMovementType;
use App\Enums\ReturDirection;
use App\Enums\StockCondition;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Retur sebagai perpindahan barang yang dapat dipertanggungjawabkan
 * (AUDIT_AND_REFACTOR.md §34, §35, §37, §58, §64, §66).
 *
 * Dua hal yang dijaga kelas ini, dan keduanya pernah gagal.
 *
 * **1. Tidak ada stok yang menguap.** Retur menyentuh dua gudang sekaligus,
 * jadi ia adalah tempat paling mudah bagi barang untuk hilang: dikurangi di satu
 * sisi tanpa ditambahkan di sisi lain, atau sebaliknya. Karena itu pengurangan
 * dan penambahan tidak pernah terjadi pada saat yang sama:
 *
 *     terbit (surat jalan)  -> stok PENGIRIM berkurang, barangnya di jalan
 *     konfirmasi (GR)       -> stok PENERIMA bertambah sebesar yang DITERIMA
 *                              selisihnya dikembalikan ke pengirim (REVERSAL)
 *
 * Selama di jalan, barangnya memang tidak ada di gudang mana pun — dan itu
 * benar. Yang salah adalah menambahkannya di tujuan sebelum sampai.
 *
 * **2. Satu retur dapat memuat barang dari beberapa transaksi.** Transaksi
 * asalnya ada pada BARIS, bukan pada header — sama seperti `delivery_products`.
 * §64 menyebut persis kegagalan yang dihindari: kolom tunggal di header
 * akhirnya dikosongkan begitu sumbernya lebih dari satu.
 *
 * Arah materialnya sengaja tidak simetris. Retur material ke IRC MENGURANGI
 * stok subcon tetapi tidak menambah apa pun di IRC — §34/§35 menempatkan
 * material IRC di luar ledger per-subcon ini. Menambahkannya akan menciptakan
 * barang yang tidak pernah dihitung keluar. Bukti terimanya tetap terbit.
 */
final class ReturService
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
     * Terbitkan retur beserta surat jalannya; stok pengirim langsung berkurang.
     *
     * Setiap baris menyebut transaksi asalnya sendiri, sehingga satu retur boleh
     * memuat barang dari beberapa transaksi sekaligus.
     *
     * @param list<array{
     *     main_product_id:int,
     *     qty:string|int|float,
     *     transaction_id?:int|null,
     *     unit_id?:int|null,
     *     condition_out?:StockCondition,
     *     condition_in?:StockCondition,
     *     reason?:string|null,
     *     fg_rejection_id?:int|null
     * }> $lines
     *
     * @return int id retur yang terbit
     *
     * @throws BusinessRuleException
     */
    public function create(
        ReturDirection $direction,
        int $fromSubconId,
        int $toSubconId,
        array $lines,
        ?string $date = null,
        ?string $notes = null,
        ?int $actorId = null,
    ): int {
        if ($lines === []) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Retur tanpa satu pun barang tidak menyatakan apa pun.',
                context: ['direction' => $direction->value],
            );
        }

        if ($fromSubconId === $toSubconId) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Pengirim dan penerima retur tidak boleh pihak yang sama.',
                context: ['subcon_id' => $fromSubconId],
            );
        }

        $normalized = array_map(fn (array $line): array => $this->normalizeLine($direction, $line), $lines);

        $this->db->transBegin();

        try {
            $code = ServiceFactory::documentCodeService()->next($direction->documentCodeKey());
            $now  = date('Y-m-d H:i:s');

            $this->db->table('returs')->insert([
                'code'           => $code,
                'date'           => $date ?? date('Y-m-d'),
                'direction'      => $direction->value,
                'from_subcon_id' => $fromSubconId,
                'to_subcon_id'   => $toSubconId,
                'status'         => 'draft',
                'notes'          => $notes,
                'created_by'     => $actorId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $returId = (int) $this->db->insertID();

            foreach ($normalized as $line) {
                $this->db->table('retur_details')->insert([
                    'retur_id'        => $returId,
                    'transaction_id'  => $line['transaction_id'],
                    'main_product_id' => $line['main_product_id'],
                    'unit_id'         => $line['unit_id'],
                    'qty'             => $line['qty'],
                    'qty_received'    => null,
                    'condition_out'   => $line['condition_out']->value,
                    'condition_in'    => $line['condition_in']->value,
                    'reason'          => $line['reason'],
                    'fg_rejection_id' => $line['fg_rejection_id'],
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $detailId = (int) $this->db->insertID();

                // Stok pengirim berkurang saat barangnya berangkat. Menundanya
                // sampai konfirmasi berarti barang yang sudah di jalan masih
                // tampak siap pakai, dan dapat dijanjikan dua kali.
                ServiceFactory::inventoryService()->post(
                    subconId: $fromSubconId,
                    mainProductId: $line['main_product_id'],
                    type: InventoryMovementType::RETUR_OUT,
                    baseQty: bcmul($line['qty'], '-1', self::SCALE),
                    documentType: DocumentType::RETUR->value,
                    documentId: $returId,
                    documentCode: $code,
                    documentItemId: $detailId,
                    note: $line['reason'] ?? $direction->label(),
                    actorId: $actorId,
                    condition: $line['condition_out'],
                );

                // §64: relasinya dicatat dari setiap baris, sehingga seluruh
                // transaksi asal terbaca — bukan hanya satu yang kebetulan
                // muat di header.
                if ($line['transaction_id'] !== null) {
                    ServiceFactory::documentReferenceService()->link(
                        sourceType: DocumentType::TRANSACTION,
                        sourceId: $line['transaction_id'],
                        targetType: DocumentType::RETUR,
                        targetId: $returId,
                        relationType: 'returned_from',
                        actorId: $actorId,
                    );
                }
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ServiceFactory::auditService()->record(
            action: 'RETUR_CREATE',
            entityType: 'retur',
            entityId: $returId,
            after: [
                'direction'      => $direction->value,
                'from_subcon_id' => $fromSubconId,
                'to_subcon_id'   => $toSubconId,
                'lines'          => count($normalized),
            ],
            reason: $notes,
            documentCode: $code,
            userId: $actorId,
        );

        return $returId;
    }

    /**
     * Konfirmasi penerimaan (GR): stok penerima bertambah sebesar yang DITERIMA.
     *
     * §37 menetapkan dasarnya adalah qty diterima, bukan qty dikirim. Selisihnya
     * bukan kerugian yang dihapus, melainkan barang yang tidak jadi berangkat —
     * karena itu ia dikembalikan ke pengirim lewat `REVERSAL`, mengikuti pola
     * yang sudah dipakai pengiriman FG.
     *
     * @param array<int, string|int|float> $received qty diterima per id baris
     *                                               retur; baris yang tidak
     *                                               disebut dianggap diterima
     *                                               seluruhnya
     *
     * @throws BusinessRuleException
     */
    public function confirm(int $returId, array $received = [], ?int $actorId = null): void
    {
        $retur = $this->findOrFail($returId);

        // §66: dokumen final tidak dikonfirmasi dua kali — sisi stoknya akan
        // terposting ulang, dan barangnya berlipat tanpa ada yang datang.
        ServiceFactory::documentFinalityService()->assertEditable(
            DocumentType::RETUR,
            $returId,
            'dikonfirmasi ulang',
        );

        $direction = ReturDirection::from((string) $retur['direction']);
        $lines     = $this->linesOf($returId);

        if ($lines === []) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Retur ini tidak memuat satu pun barang.',
                context: ['retur_id' => $returId],
            );
        }

        $this->db->transBegin();

        try {
            // Serialkan dua konfirmasi bersamaan di sini, sebelum satu pun
            // mutasi stok diposting. Perebutan statusnya sendiri terjadi di
            // akhir, setelah seluruh baris selesai diproses.
            ServiceFactory::documentFinalityService()->lockDocument(DocumentType::RETUR, $returId);

            foreach ($lines as $line) {
                $detailId = (int) $line['id'];
                $sent     = $this->num($line['qty']);
                $got      = array_key_exists($detailId, $received)
                    ? $this->num($received[$detailId])
                    : $sent;

                $this->assertReceiptIsPossible($sent, $got, $detailId);

                $this->db->table('retur_details')
                    ->where('id', $detailId)
                    ->update(['qty_received' => $got, 'updated_at' => date('Y-m-d H:i:s')]);

                if (bccomp($got, '0', self::SCALE) > 0 && $direction->creditsReceiver()) {
                    ServiceFactory::inventoryService()->post(
                        subconId: (int) $retur['to_subcon_id'],
                        mainProductId: (int) $line['main_product_id'],
                        type: InventoryMovementType::RETUR_IN,
                        baseQty: $got,
                        documentType: DocumentType::RETUR->value,
                        documentId: $returId,
                        documentCode: (string) $retur['code'],
                        documentItemId: $detailId,
                        note: 'Retur diterima: ' . $direction->label(),
                        actorId: $actorId,
                        condition: StockCondition::from((string) $line['condition_in']),
                    );
                }

                // Yang dikirim tetapi tidak sampai belum keluar dari tanggungan
                // pengirim. Membiarkannya berarti stok pengirim berkurang untuk
                // barang yang masih ada di tangannya.
                $shortfall = bcsub($sent, $got, self::SCALE);

                if (bccomp($shortfall, '0', self::SCALE) > 0) {
                    ServiceFactory::inventoryService()->post(
                        subconId: (int) $retur['from_subcon_id'],
                        mainProductId: (int) $line['main_product_id'],
                        type: InventoryMovementType::REVERSAL,
                        baseQty: $shortfall,
                        documentType: DocumentType::RETUR->value,
                        documentId: $returId,
                        documentCode: (string) $retur['code'],
                        documentItemId: $detailId,
                        note: 'Selisih antara qty dikirim dan qty diterima dikembalikan ke stok pengirim.',
                        actorId: $actorId,
                        condition: StockCondition::from((string) $line['condition_out']),
                    );
                }
            }

            // §72, §102: statusnya DIREBUT, bukan disetel. `assertEditable()` di
            // atas dibaca sebelum transaksi dibuka, jadi dua konfirmasi
            // bersamaan sama-sama melewatinya dan sama-sama memposting stok.
            // Di sini hanya satu yang mengubah baris; yang kalah membatalkan
            // seluruh pekerjaannya bersama transaksi ini.
            ServiceFactory::documentFinalityService()->claimFinal(
                type: DocumentType::RETUR,
                id: $returId,
                finalState: 'confirm',
                extra: [
                    'confirmed_by' => $actorId,
                    'confirmed_at' => date('Y-m-d H:i:s'),
                    'approved_by'  => $actorId,
                    'updated_at'   => date('Y-m-d H:i:s'),
                ],
            );

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ServiceFactory::auditService()->record(
            action: 'RETUR_CONFIRM',
            entityType: 'retur',
            entityId: $returId,
            before: ['status' => $retur['status']],
            after: ['status' => 'confirm'],
            documentCode: (string) $retur['code'],
            userId: $actorId,
        );
    }

    /**
     * Batalkan retur yang belum dikonfirmasi, dan kembalikan stoknya.
     *
     * Retur draft SUDAH mengurangi stok pengirim — barangnya dianggap sedang di
     * jalan. Menghapus dokumennya tanpa mengembalikan stok berarti barangnya
     * hilang justru karena pengirimannya dibatalkan.
     *
     * Pengembaliannya berupa mutasi lawan yang berdiri sendiri (§66), bukan
     * penghapusan mutasi aslinya: yang pernah terjadi tetap terbaca.
     *
     * @throws BusinessRuleException
     */
    public function cancel(int $returId, ?int $actorId = null): void
    {
        $retur = $this->findOrFail($returId);

        ServiceFactory::documentFinalityService()->assertDeletable(DocumentType::RETUR, $returId);

        $lines = $this->linesOf($returId);

        $this->db->transBegin();

        try {
            foreach ($lines as $line) {
                ServiceFactory::inventoryService()->post(
                    subconId: (int) $retur['from_subcon_id'],
                    mainProductId: (int) $line['main_product_id'],
                    type: InventoryMovementType::REVERSAL,
                    baseQty: $this->num($line['qty']),
                    documentType: DocumentType::RETUR->value,
                    documentId: $returId,
                    documentCode: (string) $retur['code'],
                    documentItemId: (int) $line['id'],
                    note: 'Retur dibatalkan sebelum dikonfirmasi; stok dikembalikan ke pengirim.',
                    actorId: $actorId,
                    condition: StockCondition::from((string) $line['condition_out']),
                );
            }

            $this->db->table('retur_details')->where('retur_id', $returId)->delete();
            $this->db->table('returs')->where('id', $returId)->delete();

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ServiceFactory::auditService()->record(
            action: 'RETUR_CANCEL',
            entityType: 'retur',
            entityId: $returId,
            before: ['status' => $retur['status'], 'lines' => count($lines)],
            documentCode: (string) $retur['code'],
            userId: $actorId,
        );
    }

    /**
     * Terbitkan draft retur FG dari keputusan atas barang karantina (§58).
     *
     * Dipakai ketika nasib barang tolak diputuskan `RETURN_TO_SUBCON` atau
     * `REWORK`: barangnya masih di gudang IRC, dan baru berpindah ketika retur
     * ini dikonfirmasi — lengkap dengan surat jalan dan bukti terimanya.
     *
     * @param list<int> $rejectionIds
     *
     * @throws BusinessRuleException
     */
    public function createFromRejections(array $rejectionIds, ?string $notes = null, ?int $actorId = null): int
    {
        if ($rejectionIds === []) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Tidak ada barang tolak yang dipilih untuk diretur.',
                context: [],
            );
        }

        $rows = $this->db->query(
            'SELECT r.id, r.qty, r.disposition, r.reason,
                    dpd.transaction_id,
                    mpd.main_product_id,
                    mp.unit_id,
                    t.subcon_id
               FROM fg_rejections r
               JOIN delivery_product_details dpd ON dpd.id = r.delivery_product_detail_id
               JOIN main_product_details mpd     ON mpd.id = dpd.product_id
               JOIN main_products mp             ON mp.id = mpd.main_product_id
               LEFT JOIN transactions t          ON t.id = dpd.transaction_id
              WHERE r.id IN (' . implode(', ', array_fill(0, count($rejectionIds), '?')) . ')
              ORDER BY r.id',
            $rejectionIds,
        )->getResultArray();

        if (count($rows) !== count($rejectionIds)) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Sebagian barang tolak yang dipilih tidak ditemukan.',
                context: ['requested' => $rejectionIds, 'found' => array_column($rows, 'id')],
            );
        }

        $subconIds = array_unique(array_map(static fn (array $r): int => (int) $r['subcon_id'], $rows));

        if (count($subconIds) !== 1 || $subconIds[array_key_first($subconIds)] === 0) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Satu retur hanya dapat ditujukan kepada satu subcon. '
                    . 'Barang tolak yang dipilih berasal dari lebih dari satu.',
                context: ['subcon_ids' => array_values($subconIds)],
            );
        }

        $lines = [];

        foreach ($rows as $row) {
            $disposition = FgRejectionDisposition::from((string) $row['disposition']);

            if (! $disposition->returnsToSubcon()) {
                throw BusinessRuleException::ruleViolation(
                    rule: sprintf(
                        'Barang tolak #%d diputuskan "%s", bukan dikembalikan ke subcon.',
                        (int) $row['id'],
                        $disposition->label(),
                    ),
                    context: ['fg_rejection_id' => (int) $row['id'], 'disposition' => $disposition->value],
                );
            }

            $lines[] = [
                'main_product_id' => (int) $row['main_product_id'],
                'qty'             => $row['qty'],
                'transaction_id'  => $row['transaction_id'] === null ? null : (int) $row['transaction_id'],
                'unit_id'         => $row['unit_id'] === null ? null : (int) $row['unit_id'],

                // Barangnya memang sedang berada di karantina IRC; itulah saldo
                // yang berkurang. Mengambilnya dari stok baik akan mengurangi
                // barang yang justru lolos pemeriksaan.
                'condition_out'   => StockCondition::QUARANTINE,
                'condition_in'    => StockCondition::GOOD,
                'reason'          => $row['reason'],
                'fg_rejection_id' => (int) $row['id'],
            ];
        }

        return $this->create(
            direction: ReturDirection::FG_TO_SUBCON,
            fromSubconId: $this->mainSubconId(),
            toSubconId: (int) $rows[0]['subcon_id'],
            lines: $lines,
            notes: $notes,
            actorId: $actorId,
        );
    }

    /**
     * Satu retur beserta barisnya, untuk layar dan PDF.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $returId): ?array
    {
        $retur = $this->db->table('returs r')
            ->select('r.*, sf.name AS from_subcon_name, st.name AS to_subcon_name')
            ->join('subcons sf', 'sf.id = r.from_subcon_id', 'left')
            ->join('subcons st', 'st.id = r.to_subcon_id', 'left')
            ->where('r.id', $returId)
            ->get()->getFirstRow('array');

        if ($retur === null) {
            return null;
        }

        $retur['details'] = $this->linesOf($returId);

        return $retur;
    }

    // ---------------------------------------------------------------- privat

    /**
     * @return list<array<string, mixed>>
     */
    private function linesOf(int $returId): array
    {
        return $this->db->table('retur_details rd')
            ->select('rd.*, mp.code AS product_code, mp.name AS product_name,
                      u.name AS unit_name, t.code AS transaction_code')
            ->join('main_products mp', 'mp.id = rd.main_product_id', 'left')
            ->join('units u', 'u.id = rd.unit_id', 'left')
            ->join('transactions t', 't.id = rd.transaction_id', 'left')
            ->where('rd.retur_id', $returId)
            ->orderBy('rd.id', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * @param array<string, mixed> $line
     *
     * @return array{main_product_id:int, qty:string, transaction_id:int|null, unit_id:int|null,
     *               condition_out:StockCondition, condition_in:StockCondition,
     *               reason:string|null, fg_rejection_id:int|null}
     *
     * @throws BusinessRuleException
     */
    private function normalizeLine(ReturDirection $direction, array $line): array
    {
        $qty = $this->num($line['qty'] ?? 0);

        if (bccomp($qty, '0', self::SCALE) <= 0) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Kuantitas retur harus lebih besar dari nol.',
                context: ['line' => $line],
            );
        }

        $productId = (int) ($line['main_product_id'] ?? 0);

        if ($productId <= 0) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Baris retur harus menyebut produknya.',
                context: ['line' => $line],
            );
        }

        return [
            'main_product_id' => $productId,
            'qty'             => $qty,
            'transaction_id'  => isset($line['transaction_id']) ? (int) $line['transaction_id'] ?: null : null,
            'unit_id'         => isset($line['unit_id']) ? (int) $line['unit_id'] ?: null : null,
            'condition_out'   => $line['condition_out'] ?? StockCondition::GOOD,
            'condition_in'    => $line['condition_in'] ?? $direction->defaultConditionIn(),
            'reason'          => $line['reason'] ?? null,
            'fg_rejection_id' => isset($line['fg_rejection_id']) ? (int) $line['fg_rejection_id'] ?: null : null,
        ];
    }

    /**
     * §102: barang tidak dapat bertambah dalam perjalanan.
     *
     * @throws BusinessRuleException
     */
    private function assertReceiptIsPossible(string $sent, string $got, int $detailId): void
    {
        if (bccomp($got, '0', self::SCALE) < 0) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Qty diterima tidak boleh negatif.',
                context: ['retur_detail_id' => $detailId, 'received' => $got],
            );
        }

        if (bccomp($got, $sent, self::SCALE) > 0) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Qty diterima (%s) tidak boleh melebihi qty dikirim (%s). '
                    . 'Barang tidak dapat bertambah dalam perjalanan.',
                    $this->trim($got),
                    $this->trim($sent),
                ),
                context: ['retur_detail_id' => $detailId, 'sent' => $sent, 'received' => $got],
            );
        }
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function findOrFail(int $returId): array
    {
        $row = $this->db->table('returs')->where('id', $returId)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Retur #{$returId} tidak ditemukan.",
                context: ['retur_id' => $returId],
            );
        }

        return $row;
    }

    /**
     * @throws BusinessRuleException
     */
    private function mainSubconId(): int
    {
        // `subcons.main` bertipe integer di skema ini, bukan boolean —
        // mengikuti konvensi `SubconModel::getMain()`.
        $row = $this->db->table('subcons')->select('id')->where('main', 1)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Perusahaan utama (PT IRC) belum ditetapkan.',
                context: [],
            );
        }

        return (int) $row['id'];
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
