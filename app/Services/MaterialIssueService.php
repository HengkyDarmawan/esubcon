<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\InventoryMovementType;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Pengeluaran dan pengembalian material produksi
 * (AUDIT_AND_REFACTOR.md §42, §43, §44, §80).
 *
 * §42 memisahkan dua hal yang selama ini disamakan:
 *
 *     BOM      adalah RENCANA
 *     Issue    adalah KEJADIAN
 *
 * Alur yang berjalan memotong stok sebesar `BOM x qty produksi`, yaitu
 * mencatat rencana seolah-olah itu kenyataan. Bila operator sebenarnya
 * mengeluarkan 520g padahal BOM meminta 500g, selisih 20g tidak ada di mana
 * pun — dan §42 justru menyebut kasus itu sebagai contohnya.
 *
 * §80 menjelaskan bentuk yang benar: BOM MENGUSULKAN, operator mengonfirmasi.
 * Karena itu `recommend()` menghitung usulan, dan `issue()` menyimpan jumlah
 * sebenarnya di sebelahnya.
 *
 * §43 melengkapi dengan pengembalian:
 *
 *     PRODUCTION_ISSUE   -500g
 *     PRODUCTION_RETURN   +20g
 *     Konsumsi bersih     480g
 *
 * dan melarang menyembunyikannya dengan menyunting kuantitas issue aslinya.
 *
 * §44 menutup keduanya: konsumsi TIDAK pernah dihitung dari jumlah barang jadi.
 * 10 pcs yang di-reject tetap sudah memakan bahan.
 */
final class MaterialIssueService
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
     * Usulan pengeluaran dari BOM (§80).
     *
     * Ini SARAN, bukan angka yang langsung dipotong dari stok. Perbedaan itulah
     * inti §42, dan alasan kenapa hasil fungsi ini tidak menyentuh ledger.
     *
     * @return list<array{material_id:int, material_code:string|null, material_name:string|null,
     *                    recommended_qty:string, on_hand:string, unit_name:string|null}>
     */
    public function recommend(int $subconId, int $mainProductId, string|int|float $productionQty): array
    {
        $rows = $this->db->table('main_bom_details bd')
            ->select('mpd.id AS material_id, mp.code AS material_code, mp.name AS material_name,
                      bd.quantity AS bom_qty, u.name AS unit_name')
            ->join('main_products mp', 'mp.id = bd.main_product_id', 'left')
            ->join('main_product_details mpd', 'mpd.main_product_id = bd.main_product_id AND mpd.subcon_id = ' . $subconId, 'left')
            ->join('units u', 'u.id = mp.unit_id', 'left')
            // `main_boms.status` bertipe VARCHAR, bukan integer. Membandingkannya
            // dengan angka membuat Postgres menolak seluruh query — "operator
            // tidak ada: character varying = integer" — sehingga usulan BOM
            // TIDAK PERNAH dapat dimuat. Tidak ketahuan selama ini karena
            // method ini belum punya satu pun pemanggil.
            ->where("bd.main_bom_id IN (SELECT id FROM main_boms WHERE main_product_id = {$mainProductId} AND status = '1')", null, false)
            ->get()->getResultArray();

        $qty = $this->num($productionQty);
        $out = [];

        foreach ($rows as $row) {
            if ($row['material_id'] === null) {
                // Material yang belum punya baris stok di subcon ini tidak dapat
                // dikeluarkan; dilaporkan lewat log agar terlihat, bukan diam.
                $this->logger->warning('[MaterialIssue] Material BOM belum punya baris stok pada subcon ini.', [
                    'subcon_id' => $subconId, 'material_code' => $row['material_code'],
                ]);

                continue;
            }

            $materialId = (int) $row['material_id'];

            $out[] = [
                'material_id'     => $materialId,
                'material_code'   => $row['material_code'],
                'material_name'   => $row['material_name'],
                'recommended_qty' => bcmul($this->num($row['bom_qty']), $qty, self::SCALE),
                'on_hand'         => ServiceFactory::inventoryAvailabilityService()->onHand($materialId),
                'unit_name'       => $row['unit_name'],
            ];
        }

        return $out;
    }

    /**
     * Catat pengeluaran yang SEBENARNYA terjadi, dan potong stok sebesarnya.
     *
     * @param list<array{material_id:int, issued_qty:string|int|float,
     *                   recommended_qty?:string|int|float|null,
     *                   variance_reason?:string|null, note?:string|null}> $items
     *
     * @throws BusinessRuleException
     */
    public function issue(
        int $subconId,
        array $items,
        ?int $checkupId = null,
        ?int $transactionId = null,
        ?string $note = null,
        ?int $actorId = null,
        bool $isAuto = false,
    ): int {
        if ($items === []) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Pengeluaran material tanpa satu pun baris tidak menyatakan apa pun.',
                context: ['subcon_id' => $subconId],
            );
        }

        // Penjaga terpenting di kelas ini (§42, §102).
        //
        // Alur yang berjalan memotong stok otomatis saat produksi dibuat. Bila
        // dokumen pengeluaran dibuat untuk produksi yang SAMA, stoknya
        // terpotong dua kali — dan kekurangannya baru ketahuan berminggu-minggu
        // kemudian, saat stok fisik tidak cocok.
        //
        // Menambal dengan mutasi lawan akan menyembunyikan sebabnya; §96
        // meminta perpindahan jalur dilakukan sebagai peralihan yang sadar,
        // bukan dua jalur yang berjalan diam-diam bersamaan.
        if ($checkupId !== null && $this->hasAutomaticBomDeduction($checkupId)) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Stok material untuk produksi ini sudah dipotong otomatis berdasarkan BOM, '
                    . 'sehingga membuat dokumen pengeluaran akan memotongnya dua kali. '
                    . 'Batalkan pemotongan otomatisnya terlebih dahulu, atau catat pengeluaran ini '
                    . 'tanpa merujuk produksi tersebut.',
                context: ['checkup_id' => $checkupId],
            );
        }

        $this->db->transBegin();

        try {
            $code = ServiceFactory::documentCodeService()->next('material_issue');
            $now  = date('Y-m-d H:i:s');

            $this->db->table('material_issues')->insert([
                'code'           => $code,
                'subcon_id'      => $subconId,
                'checkup_id'     => $checkupId,
                'transaction_id' => $transactionId,
                'issue_date'     => date('Y-m-d'),
                'note'           => $note,
                'is_auto'        => $isAuto,

                // §117: dokumen yang dicatat operator sudah merupakan
                // pernyataannya sendiri, jadi ia terkonfirmasi saat itu juga.
                // Yang terbit otomatis dari BOM belum diperiksa siapa pun.
                'confirmed_by'   => $isAuto ? null : $actorId,
                'confirmed_at'   => $isAuto ? null : $now,
                'created_by'     => $actorId,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $issueId = (int) $this->db->insertID();

            foreach ($items as $item) {
                $issued = $this->num($item['issued_qty']);

                if (bccomp($issued, '0', self::SCALE) <= 0) {
                    throw BusinessRuleException::ruleViolation(
                        rule: 'Kuantitas yang dikeluarkan harus lebih besar dari nol.',
                        context: ['material_id' => $item['material_id']],
                    );
                }

                $this->db->table('material_issue_items')->insert([
                    'material_issue_id' => $issueId,
                    'material_id'       => $item['material_id'],
                    'recommended_qty'   => isset($item['recommended_qty']) ? $this->num($item['recommended_qty']) : null,
                    'issued_qty'        => $issued,
                    'variance_reason'   => $item['variance_reason'] ?? null,
                    'note'              => $item['note'] ?? null,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);

                // Stok berkurang sebesar yang BENAR-BENAR dikeluarkan (§42).
                ServiceFactory::inventoryService()->postForDetail(
                    mainProductDetailId: (int) $item['material_id'],
                    type: InventoryMovementType::PRODUCTION_ISSUE,
                    baseQty: bcmul($issued, '-1', self::SCALE),
                    documentType: DocumentType::MATERIAL_ISSUE->value,
                    documentId: $issueId,
                    documentCode: $code,
                    actorId: $actorId,
                );
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        $this->linkAndAudit($issueId, $code, DocumentType::MATERIAL_ISSUE, $checkupId, $transactionId, $actorId, count($items));

        return $issueId;
    }

    /**
     * Operator menyatakan jumlah yang tercatat memang yang keluar (§42, §117).
     *
     * Dokumen yang terbit otomatis dari BOM memuat angka RENCANA. Angka itu
     * belum tentu salah — tetapi ia belum diperiksa siapa pun, dan dari datanya
     * sendiri tidak ada cara membedakan "kebetulan sama dengan BOM" dari "belum
     * ada yang melihatnya".
     *
     * Konfirmasi TIDAK mengubah angkanya. §43 melarang menyunting kuantitas
     * pengeluaran: bila yang keluar ternyata berbeda, koreksinya berupa dokumen
     * tersendiri — pengembalian untuk kelebihan, pengeluaran baru untuk
     * kekurangan. Menyuntingnya akan menghapus fakta bahwa material itu sempat
     * keluar sebanyak itu.
     *
     * @throws BusinessRuleException
     */
    public function confirmIssue(int $issueId, ?string $note = null, ?int $actorId = null): void
    {
        $issue = $this->findIssueOrFail($issueId);

        if ($issue['confirmed_at'] !== null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Pengeluaran ini sudah dikonfirmasi. Bila jumlahnya ternyata berbeda, '
                    . 'catat pengembalian untuk kelebihannya atau pengeluaran baru untuk '
                    . 'kekurangannya — angkanya tidak disunting (§43).',
                context: ['material_issue_id' => $issueId],
            );
        }

        $this->db->table('material_issues')->where('id', $issueId)->update([
            'confirmed_by' => $actorId,
            'confirmed_at' => date('Y-m-d H:i:s'),
            'note'         => $note ?? $issue['note'],
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        ServiceFactory::auditService()->record(
            action: 'MATERIAL_ISSUE_CONFIRMED',
            entityType: DocumentType::MATERIAL_ISSUE->value,
            entityId: $issueId,
            before: ['confirmed_at' => null],
            after: ['confirmed_at' => date('Y-m-d H:i:s')],
            reason: $note,
            documentCode: (string) $issue['code'],
            userId: $actorId,
        );
    }

    /**
     * Pengeluaran yang belum dikonfirmasi operator (§117).
     *
     * Tanpa daftar ini, dokumen otomatis akan mengendap tanpa pernah diperiksa —
     * dan angkanya akan terbaca sebagai kejadian, padahal ia rencana.
     *
     * @return list<array<string, mixed>>
     */
    public function awaitingConfirmation(?int $subconId = null): array
    {
        $builder = $this->db->table('material_issues mi')
            ->select('mi.id, mi.code, mi.issue_date, mi.checkup_id, mi.subcon_id,
                      s.name AS subcon_name, t.code AS transaction_code')
            ->join('subcons s', 's.id = mi.subcon_id', 'left')
            ->join('transactions t', 't.id = mi.transaction_id', 'left')
            ->where('mi.confirmed_at', null);

        if ($subconId !== null) {
            $builder = $builder->where('mi.subcon_id', $subconId);
        }

        return $builder->orderBy('mi.id', 'ASC')->get()->getResultArray();
    }

    /**
     * Catat pengembalian sisa material (§43).
     *
     * Dokumen tersendiri, BUKAN penyuntingan kuantitas issue — §43 melarangnya
     * secara khusus, karena menyuntingnya menghapus fakta bahwa material itu
     * sempat keluar.
     *
     * @param list<array{material_id:int, returned_qty:string|int|float, note?:string|null}> $items
     *
     * @throws BusinessRuleException
     */
    public function returnMaterial(int $issueId, array $items, ?string $note = null, ?int $actorId = null): int
    {
        if ($items === []) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Pengembalian material tanpa satu pun baris tidak menyatakan apa pun.',
                context: ['material_issue_id' => $issueId],
            );
        }

        $issue = $this->findIssueOrFail($issueId);

        $this->db->transBegin();

        try {
            $code = ServiceFactory::documentCodeService()->next('material_return');
            $now  = date('Y-m-d H:i:s');

            $this->db->table('material_returns')->insert([
                'code'              => $code,
                'subcon_id'         => (int) $issue['subcon_id'],
                'material_issue_id' => $issueId,
                'return_date'       => date('Y-m-d'),
                'note'              => $note,
                'created_by'        => $actorId,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $returnId = (int) $this->db->insertID();

            foreach ($items as $item) {
                $materialId = (int) $item['material_id'];
                $returned   = $this->num($item['returned_qty']);

                if (bccomp($returned, '0', self::SCALE) <= 0) {
                    throw BusinessRuleException::ruleViolation(
                        rule: 'Kuantitas yang dikembalikan harus lebih besar dari nol.',
                        context: ['material_id' => $materialId],
                    );
                }

                $this->assertReturnable($issueId, $materialId, $returned);

                $this->db->table('material_return_items')->insert([
                    'material_return_id' => $returnId,
                    'material_id'        => $materialId,
                    'returned_qty'       => $returned,
                    'note'               => $item['note'] ?? null,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);

                ServiceFactory::inventoryService()->postForDetail(
                    mainProductDetailId: $materialId,
                    type: InventoryMovementType::PRODUCTION_RETURN,
                    baseQty: $returned,
                    documentType: DocumentType::MATERIAL_RETURN->value,
                    documentId: $returnId,
                    documentCode: $code,
                    actorId: $actorId,
                );
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }

        ServiceFactory::documentReferenceService()->link(
            sourceType: DocumentType::MATERIAL_ISSUE,
            sourceId: $issueId,
            targetType: DocumentType::MATERIAL_RETURN,
            targetId: $returnId,
            actorId: $actorId,
        );

        ServiceFactory::auditService()->record(
            action: 'CREATE',
            entityType: DocumentType::MATERIAL_RETURN->value,
            entityId: $returnId,
            after: ['code' => $code, 'material_issue_id' => $issueId, 'items' => count($items)],
            documentCode: $code,
        );

        return $returnId;
    }

    /**
     * Konsumsi bersih per material: dikeluarkan dikurangi dikembalikan (§43, §44).
     *
     * §44 menegaskan angka ini TIDAK boleh diturunkan dari jumlah barang jadi —
     * barang yang di-reject tetap sudah memakan bahan.
     *
     * @return list<array{material_id:int, material_code:string|null, issued:string,
     *                    returned:string, consumed:string, recommended:string|null,
     *                    variance:string|null}>
     */
    public function consumptionOf(int $issueId): array
    {
        $rows = $this->db->table('material_issue_items i')
            ->select('i.material_id, i.issued_qty, i.recommended_qty, mp.code AS material_code')
            ->join('main_product_details mpd', 'mpd.id = i.material_id', 'left')
            ->join('main_products mp', 'mp.id = mpd.main_product_id', 'left')
            ->where('i.material_issue_id', $issueId)
            ->orderBy('i.id', 'ASC')
            ->get()->getResultArray();

        return array_map(function (array $row) use ($issueId): array {
            $issued      = $this->num($row['issued_qty']);
            $returned    = $this->returnedSoFar($issueId, (int) $row['material_id']);
            $recommended = $row['recommended_qty'] === null ? null : $this->num($row['recommended_qty']);

            return [
                'material_id'   => (int) $row['material_id'],
                'material_code' => $row['material_code'],
                'issued'        => $issued,
                'returned'      => $returned,
                'consumed'      => bcsub($issued, $returned, self::SCALE),
                'recommended'   => $recommended,
                // Selisih antara rencana dan kejadian — bahan analisis §93.
                'variance'      => $recommended === null ? null : bcsub($issued, $recommended, self::SCALE),
            ];
        }, $rows);
    }

    /**
     * Dokumen pengeluaran untuk sebuah schedule, beserta konsumsinya (§117).
     *
     * Digabung menjadi satu daftar karena §117 menampilkan konsumsi PER
     * MATERIAL, bukan per dokumen: satu schedule dapat punya beberapa
     * pengeluaran, dan yang ingin dilihat operator adalah totalnya.
     *
     * @return array{issues: list<array<string, mixed>>, consumption: list<array<string, mixed>>}
     */
    public function consumptionForTransaction(int $transactionId): array
    {
        $issues = $this->db->table('material_issues')
            ->select('id, code, issue_date, checkup_id, note')
            ->where('transaction_id', $transactionId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        if ($issues === []) {
            return ['issues' => [], 'consumption' => []];
        }

        // Gabungkan per material — bukan per dokumen (lihat catatan di atas).
        $merged = [];

        foreach ($issues as $issue) {
            foreach ($this->consumptionOf((int) $issue['id']) as $line) {
                $key = $line['material_id'];

                if (! isset($merged[$key])) {
                    $merged[$key] = $line;

                    continue;
                }

                foreach (['issued', 'returned', 'consumed'] as $field) {
                    $merged[$key][$field] = bcadd($merged[$key][$field], $line[$field], self::SCALE);
                }

                foreach (['recommended', 'variance'] as $field) {
                    // Nilai yang tidak diketahui tetap tidak diketahui — dijumlahkan
                    // dengan nol akan membuatnya tampak sudah terhitung (§149).
                    if ($merged[$key][$field] === null || $line[$field] === null) {
                        $merged[$key][$field] = null;

                        continue;
                    }

                    $merged[$key][$field] = bcadd($merged[$key][$field], $line[$field], self::SCALE);
                }
            }
        }

        return ['issues' => $issues, 'consumption' => array_values($merged)];
    }

    /**
     * Apakah stok untuk produksi ini SUDAH dipotong otomatis berbasis BOM?
     *
     * `Checkup::create()` memotong stok saat produksi dibuat, berdasarkan
     * `BOM x qty produksi`. Bila kemudian dibuat dokumen pengeluaran untuk
     * produksi yang sama, stoknya akan terpotong DUA KALI.
     *
     * Pemeriksaannya dilakukan ke ledger, bukan ke tabel dokumen: ledger-lah
     * yang tahu stok benar-benar bergerak, apa pun jalur yang memicunya (§59).
     */
    public function hasAutomaticBomDeduction(int $checkupId): bool
    {
        return $this->db->table('inventory_movements')
            ->where('document_type', DocumentType::CHECKUP->value)
            ->where('document_id', $checkupId)
            ->where('movement_type', InventoryMovementType::PRODUCTION_ISSUE->value)
            ->countAllResults() > 0;
    }

    /** Apakah produksi ini sudah punya dokumen pengeluaran sendiri? */
    public function hasIssueForCheckup(int $checkupId): bool
    {
        return $this->db->table('material_issues')->where('checkup_id', $checkupId)->countAllResults() > 0;
    }

    // ---------------------------------------------------------------- privat

    /**
     * §43: tidak boleh mengembalikan lebih dari yang dikeluarkan.
     *
     * Diperiksa terhadap TOTAL yang sudah dikembalikan, bukan hanya dokumen ini
     * — sebuah pengeluaran boleh dikembalikan bertahap.
     *
     * @throws BusinessRuleException
     */
    private function assertReturnable(int $issueId, int $materialId, string $returned): void
    {
        $row = $this->db->table('material_issue_items')
            ->select('issued_qty')
            ->where('material_issue_id', $issueId)
            ->where('material_id', $materialId)
            ->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Material ini tidak ada dalam pengeluaran yang dirujuk, sehingga tidak dapat dikembalikan.',
                context: ['material_issue_id' => $issueId, 'material_id' => $materialId],
            );
        }

        $issued        = $this->num($row['issued_qty']);
        $alreadyReturned = $this->returnedSoFar($issueId, $materialId);
        $total         = bcadd($alreadyReturned, $returned, self::SCALE);

        if (bccomp($total, $issued, self::SCALE) > 0) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Pengembalian melebihi yang dikeluarkan: dikeluarkan %s, sudah dikembalikan %s, '
                    . 'kini dikembalikan lagi %s. Material tidak dapat bertambah di dalam produksi.',
                    $this->trim($issued),
                    $this->trim($alreadyReturned),
                    $this->trim($returned),
                ),
                context: [
                    'material_issue_id' => $issueId,
                    'material_id'       => $materialId,
                    'issued'            => $issued,
                    'already_returned'  => $alreadyReturned,
                    'returning'         => $returned,
                ],
            );
        }
    }

    private function returnedSoFar(int $issueId, int $materialId): string
    {
        $row = $this->db->table('material_return_items ri')
            ->selectSum('ri.returned_qty', 'total')
            ->join('material_returns r', 'r.id = ri.material_return_id')
            ->where('r.material_issue_id', $issueId)
            ->where('ri.material_id', $materialId)
            ->get()->getFirstRow('array');

        return $this->num($row['total'] ?? 0);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function findIssueOrFail(int $issueId): array
    {
        $row = $this->db->table('material_issues')->where('id', $issueId)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Pengeluaran material #{$issueId} tidak ditemukan.",
                context: ['material_issue_id' => $issueId],
            );
        }

        return $row;
    }

    private function linkAndAudit(
        int $documentId,
        string $code,
        DocumentType $type,
        ?int $checkupId,
        ?int $transactionId,
        ?int $actorId,
        int $itemCount,
    ): void {
        $refs = ServiceFactory::documentReferenceService();

        if ($checkupId !== null) {
            $refs->link(DocumentType::CHECKUP, $checkupId, $type, $documentId, actorId: $actorId);
        }

        if ($transactionId !== null) {
            $refs->link(DocumentType::TRANSACTION, $transactionId, $type, $documentId, actorId: $actorId);
        }

        ServiceFactory::auditService()->record(
            action: 'CREATE',
            entityType: $type->value,
            entityId: $documentId,
            after: ['code' => $code, 'checkup_id' => $checkupId, 'items' => $itemCount],
            documentCode: $code,
        );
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
