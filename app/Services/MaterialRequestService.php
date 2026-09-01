<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\MaterialRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Permintaan material dari subcon
 * (AUDIT_AND_REFACTOR.md §28, §29, §30, §33, §34, §70, §114).
 *
 * Ini langkah yang hilang di tengah rantai §150. Hari ini PO material terbit
 * langsung dari schedule, sehingga tidak ada tempat bagi tiga hal yang diminta
 * dokumen: permintaan yang datang DARI subcon (§28), penggabungan beberapa
 * schedule yang tetap tertelusur (§29), dan MOQ yang tidak menghapus jejak
 * permintaan aslinya (§33).
 *
 * **Aturan yang paling menentukan ada di §33:**
 *
 *     Subcon meminta  :  2 KG
 *     IRC menyetujui  : 10 KG   (karena MOQ)
 *
 * Keduanya disimpan. "Jangan pernah menimpa kuantitas yang diminta." Subcon
 * TIDAK perlu menyetujui ulang — yang penting selisihnya terlihat dan ada
 * alasannya.
 */
final class MaterialRequestService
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
     * Buat permintaan baru dalam keadaan DRAFT.
     *
     * @param list<array{material_id:int, requested_qty:string|int|float, recommended_qty?:string|int|float|null,
     *                   unit_id?:int|null, is_others_material?:bool, note?:string|null,
     *                   allocations?:array<int, string|int|float>}> $items
     *
     * @throws BusinessRuleException
     */
    public function create(int $subconId, array $items, ?string $note = null, ?string $neededDate = null, ?int $actorId = null): int
    {
        if ($items === []) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Permintaan material tanpa satu pun baris tidak menyatakan apa pun.',
                context: ['subcon_id' => $subconId],
            );
        }

        $this->db->transBegin();

        try {
            $code = ServiceFactory::documentCodeService()->next('material_request');
            $now  = date('Y-m-d H:i:s');

            $this->db->table('material_requests')->insert([
                'code'         => $code,
                'subcon_id'    => $subconId,
                'request_date' => date('Y-m-d'),
                'needed_date'  => $neededDate,
                'status'       => MaterialRequestStatus::DRAFT->value,
                'note'         => $note,
                'created_by'   => $actorId,
                'updated_by'   => $actorId,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
            $requestId = (int) $this->db->insertID();

            foreach ($items as $item) {
                $this->addItem($requestId, $item);
            }

            $this->db->transCommit();

            ServiceFactory::auditService()->record(
                action: 'CREATE',
                entityType: 'material_request',
                entityId: $requestId,
                after: ['code' => $code, 'subcon_id' => $subconId, 'items' => count($items)],
                documentCode: $code,
            );

            return $requestId;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Serahkan ke IRC. Setelah ini subcon tidak lagi boleh mengubah isinya (§66).
     *
     * @throws BusinessRuleException
     */
    public function submit(int $requestId, ?int $actorId = null): void
    {
        $this->transitionTo($requestId, MaterialRequestStatus::SUBMITTED, [
            'submitted_by' => $actorId,
            'submitted_at' => date('Y-m-d H:i:s'),
        ], $actorId);
    }

    /**
     * Setujui, dengan kuantitas yang boleh berbeda karena MOQ (§33).
     *
     * `$approvals` berisi `material_request_item_id => ['qty' => ..., 'reason' => ...]`.
     * Baris yang tidak disebut dianggap disetujui apa adanya.
     *
     * Yang TIDAK dilakukan di sini: menyentuh `requested_qty`. §33 menyebutnya
     * secara harfiah — jangan pernah menimpa kuantitas yang diminta. Itu satu-
     * satunya bukti bahwa MOQ memang mengubah sesuatu.
     *
     * @param array<int, array{qty: string|int|float, reason?: string|null}> $approvals
     *
     * @throws BusinessRuleException
     */
    public function approve(int $requestId, array $approvals = [], ?string $approvalNote = null, ?int $actorId = null): void
    {
        $request = $this->findOrFail($requestId);
        $before  = $request;

        $this->assertTransition($request, MaterialRequestStatus::APPROVED);

        $this->db->transBegin();

        try {
            foreach ($this->itemsOf($requestId) as $item) {
                $itemId   = (int) $item['id'];
                $approved = $approvals[$itemId]['qty'] ?? $item['requested_qty'];
                $reason   = $approvals[$itemId]['reason'] ?? null;

                $approvedQty = $this->num($approved);

                if (bccomp($approvedQty, '0', self::SCALE) < 0) {
                    throw BusinessRuleException::ruleViolation(
                        rule: 'Kuantitas yang disetujui tidak boleh negatif.',
                        context: ['item_id' => $itemId, 'approved_qty' => $approvedQty],
                    );
                }

                // Perbedaan tanpa alasan membuat MOQ tidak dapat dibedakan dari
                // salah ketik — dan §33 memang meminta alasannya dicatat.
                if (bccomp($approvedQty, $this->num($item['requested_qty']), self::SCALE) !== 0 && ($reason === null || $reason === '')) {
                    throw BusinessRuleException::ruleViolation(
                        rule: sprintf(
                            'Kuantitas disetujui (%s) berbeda dari yang diminta (%s). Sebutkan alasannya, '
                            . 'misalnya MOQ, agar selisihnya dapat dipertanggungjawabkan.',
                            rtrim(rtrim($approvedQty, '0'), '.'),
                            rtrim(rtrim($this->num($item['requested_qty']), '0'), '.'),
                        ),
                        context: ['item_id' => $itemId],
                    );
                }

                $this->db->table('material_request_items')
                    ->where('id', $itemId)
                    ->update([
                        // `requested_qty` sengaja TIDAK ikut di sini (§33).
                        'approved_qty'      => $approvedQty,
                        'adjustment_reason' => $reason,
                        'updated_at'        => date('Y-m-d H:i:s'),
                    ]);
            }

            $this->db->table('material_requests')
                ->where('id', $requestId)
                ->update([
                    'status'        => MaterialRequestStatus::APPROVED->value,
                    'approval_note' => $approvalNote,
                    'approved_by'   => $actorId,
                    'approved_at'   => date('Y-m-d H:i:s'),
                    'updated_by'    => $actorId,
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        // §69 menyebut "MOQ changes" dan "approved qty change" sebagai
        // perubahan yang wajib diaudit.
        ServiceFactory::auditService()->record(
            action: 'APPROVE',
            entityType: 'material_request',
            entityId: $requestId,
            before: $before,
            after: $this->findOrFail($requestId),
            reason: $approvalNote,
            documentCode: $request['code'],
        );
    }

    /**
     * Tandai bahwa PO material sudah terbit dari permintaan ini, dan catat
     * relasinya (§63, §64).
     *
     * @throws BusinessRuleException
     */
    public function markConvertedToPo(int $requestId, int $materialOrderId, ?int $actorId = null): void
    {
        $this->transitionTo($requestId, MaterialRequestStatus::CONVERTED_TO_PO, [], $actorId);

        ServiceFactory::documentReferenceService()->link(
            sourceType: DocumentType::MATERIAL_REQUEST,
            sourceId: $requestId,
            targetType: DocumentType::MATERIAL_ORDER,
            targetId: $materialOrderId,
            actorId: $actorId,
        );
    }

    public function close(int $requestId, ?int $actorId = null): void
    {
        $this->transitionTo($requestId, MaterialRequestStatus::CLOSED, [], $actorId);
    }

    /**
     * Schedule mana saja yang menjadi sebab satu baris permintaan (§29, §30).
     *
     * @return list<array{transaction_id:int, code:string|null, qty:string}>
     */
    public function allocationsOf(int $itemId): array
    {
        $rows = $this->db->table('material_request_item_allocations a')
            ->select('a.transaction_id, a.qty, t.code')
            ->join('transactions t', 't.id = a.transaction_id', 'left')
            ->where('a.material_request_item_id', $itemId)
            ->orderBy('t.code', 'ASC')
            ->get()->getResultArray();

        return array_map(fn (array $r): array => [
            'transaction_id' => (int) $r['transaction_id'],
            'code'           => $r['code'],
            'qty'            => $this->num($r['qty']),
        ], $rows);
    }

    /**
     * Satu permintaan lengkap dengan barisnya dan asal-usulnya.
     *
     * @return array<string, mixed>
     */
    public function detail(int $requestId): array
    {
        $request = $this->findOrFail($requestId);
        $items   = $this->itemsOf($requestId);

        foreach ($items as &$item) {
            $item['allocations'] = $this->allocationsOf((int) $item['id']);

            // §33: selisih MOQ ditampilkan sebagai angka tersendiri, supaya
            // tidak perlu dihitung ulang oleh setiap pembacanya.
            $item['moq_difference'] = $item['approved_qty'] === null
                ? null
                : bcsub($this->num($item['approved_qty']), $this->num($item['requested_qty']), self::SCALE);
        }

        $request['items'] = $items;

        return $request;
    }

    // ---------------------------------------------------------------- privat

    /**
     * @param array{material_id:int, requested_qty:string|int|float, recommended_qty?:string|int|float|null,
     *              unit_id?:int|null, is_others_material?:bool, note?:string|null,
     *              allocations?:array<int, string|int|float>} $item
     */
    private function addItem(int $requestId, array $item): void
    {
        $requested = $this->num($item['requested_qty']);

        if (bccomp($requested, '0', self::SCALE) <= 0) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Kuantitas yang diminta harus lebih besar dari nol.',
                context: ['material_id' => $item['material_id'], 'requested_qty' => $requested],
            );
        }

        $this->db->table('material_request_items')->insert([
            'material_request_id' => $requestId,
            'material_id'         => $item['material_id'],
            'recommended_qty'     => isset($item['recommended_qty']) ? $this->num($item['recommended_qty']) : null,
            'requested_qty'       => $requested,
            'unit_id'             => $item['unit_id'] ?? null,
            'is_others_material'  => $item['is_others_material'] ?? false,
            'note'                => $item['note'] ?? null,
            'created_at'          => date('Y-m-d H:i:s'),
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        $itemId = (int) $this->db->insertID();

        // §29: asal-usulnya tetap tercatat, sekalipun satu baris menggabung
        // kebutuhan beberapa schedule.
        foreach (($item['allocations'] ?? []) as $transactionId => $qty) {
            $allocated = $this->num($qty);

            if (bccomp($allocated, '0', self::SCALE) <= 0) {
                continue;
            }

            $this->db->table('material_request_item_allocations')->insert([
                'material_request_item_id' => $itemId,
                'transaction_id'           => (int) $transactionId,
                'qty'                      => $allocated,
                'created_at'               => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @throws BusinessRuleException
     */
    private function transitionTo(int $requestId, MaterialRequestStatus $next, array $extra, ?int $actorId): void
    {
        $request = $this->findOrFail($requestId);
        $this->assertTransition($request, $next);

        $this->db->table('material_requests')
            ->where('id', $requestId)
            ->update(array_merge($extra, [
                'status'     => $next->value,
                'updated_by' => $actorId,
                'updated_at' => date('Y-m-d H:i:s'),
            ]));

        ServiceFactory::auditService()->record(
            action: 'STATUS_' . $next->value,
            entityType: 'material_request',
            entityId: $requestId,
            before: ['status' => $request['status']],
            after: ['status' => $next->value],
            documentCode: $request['code'],
        );
    }

    /**
     * @param array<string, mixed> $request
     *
     * @throws BusinessRuleException
     */
    private function assertTransition(array $request, MaterialRequestStatus $next): void
    {
        $current = MaterialRequestStatus::from((string) $request['status']);

        if (! $current->canTransitionTo($next)) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Permintaan %s berstatus %s, sehingga tidak dapat dipindahkan ke %s.',
                    $request['code'],
                    $current->label(),
                    $next->label(),
                ),
                context: ['from' => $current->value, 'to' => $next->value],
            );
        }
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function findOrFail(int $requestId): array
    {
        $row = $this->db->table('material_requests')->where('id', $requestId)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Permintaan material #{$requestId} tidak ditemukan.",
                context: ['material_request_id' => $requestId],
            );
        }

        return $row;
    }

    /** @return list<array<string, mixed>> */
    private function itemsOf(int $requestId): array
    {
        return $this->db->table('material_request_items i')
            ->select('i.*, mp.code AS material_code, mp.name AS material_name, u.name AS unit_name')
            ->join('main_product_details mpd', 'mpd.id = i.material_id', 'left')
            ->join('main_products mp', 'mp.id = mpd.main_product_id', 'left')
            ->join('units u', 'u.id = i.unit_id', 'left')
            ->where('i.material_request_id', $requestId)
            ->orderBy('i.id', 'ASC')
            ->get()->getResultArray();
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
