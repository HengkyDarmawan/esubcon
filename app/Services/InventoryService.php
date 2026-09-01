<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Enums\StockCondition;
use App\Exceptions\BusinessRuleException;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Satu-satunya tempat stok berubah
 * (AUDIT_AND_REFACTOR.md §59, §60, §61, §72, §102, §123 — temuan audit C-08).
 *
 * Sebelum kelas ini ada, stok diubah dari sepuluh tempat dengan pola yang sama
 * berulang-ulang:
 *
 *     $row    = ...->where('id', $id)->get()->getRowArray();
 *     $newQty = (float) $row['quantity'] + $delta;
 *     if ($newQty < 0) { $newQty = 0; }          // <- material hilang diam-diam
 *     ...->update(['quantity' => $newQty]);
 *
 * Tiga masalah sekaligus:
 *
 * 1. **Tidak ada jejak.** Yang tersimpan hanya angka akhirnya. Pertanyaan
 *    "kenapa stoknya segini?" tidak dapat dijawab oleh data (§59).
 * 2. **Baca-ubah-tulis tanpa kunci.** Dua permintaan bersamaan saling menimpa,
 *    dan yang kalah hilang tanpa bekas (§72).
 * 3. **Hasil negatif dijepit menjadi 0.** Selisihnya menguap. §60 meminta
 *    selisih fisik dicatat sebagai penyesuaian yang bernama, bukan disembunyikan.
 *
 * Kelas ini menutup ketiganya: setiap perubahan menulis satu baris
 * `inventory_movements` (sumber kebenaran, append-only) DAN memperbarui
 * `main_product_details.quantity` sebagai proyeksi (§123) — keduanya di dalam
 * satu transaksi, dengan baris saldo dikunci lebih dulu.
 */
final class InventoryService
{
    /** Skala kuantitas, sama dengan UnitConversionService. */
    public const SCALE = 6;

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Catat satu mutasi stok dan perbarui saldonya.
     *
     * `$baseQty` BERTANDA: positif menambah, negatif mengurangi. Tidak ada
     * parameter "arah" terpisah, supaya tanda tidak dapat tertukar antara
     * pemanggil dan penyimpan.
     *
     * @param string|int|float $baseQty kuantitas dalam satuan dasar produk
     *
     * @return int id mutasi yang tercatat
     *
     * @throws BusinessRuleException
     */
    public function post(
        int $subconId,
        int $mainProductId,
        InventoryMovementType $type,
        string|int|float $baseQty,
        ?int $baseUnitId = null,
        ?string $documentType = null,
        ?int $documentId = null,
        ?string $documentCode = null,
        ?int $documentItemId = null,
        ?string $note = null,
        ?int $actorId = null,
        bool $allowNegativeBalance = false,
        StockCondition $condition = StockCondition::GOOD,
    ): int {
        $qty = $this->normalize($baseQty);

        if (bccomp($qty, '0', self::SCALE) === 0) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Mutasi stok bernilai nol tidak menyatakan apa pun.',
                context: ['subcon_id' => $subconId, 'main_product_id' => $mainProductId, 'type' => $type->value],
            );
        }

        $this->assertDirection($type, $qty);

        // Transaksi bersarang aman: CI4 menghitung kedalamannya, sehingga
        // pemanggil yang sudah membuka transaksi sendiri tetap utuh (§2.3).
        $this->db->transBegin();

        try {
            $detailId = $this->lockDetailForUpdate($subconId, $mainProductId, $actorId);
            $current  = $this->normalize($this->readLockedQuantity($detailId, $condition));
            $newQty   = bcadd($current, $qty, self::SCALE);

            if (! $allowNegativeBalance && bccomp($newQty, '0', self::SCALE) < 0) {
                // §59, §102: stok harus mencerminkan kenyataan fisik. Menjepit
                // ke 0 seperti kode lama membuat selisihnya menguap tanpa jejak.
                throw BusinessRuleException::ruleViolation(
                    rule: sprintf(
                        'Stok %s tidak mencukupi: tersedia %s, diminta %s. Bila memang ada selisih fisik, '
                        . 'catat sebagai Penyesuaian Stok agar selisihnya terlihat (§60).',
                        $condition->label(),
                        rtrim(rtrim($current, '0'), '.'),
                        rtrim(rtrim(bcmul($qty, '-1', self::SCALE), '0'), '.'),
                    ),
                    context: [
                        'subcon_id'       => $subconId,
                        'main_product_id' => $mainProductId,
                        'type'            => $type->value,
                        'condition'       => $condition->value,
                        'current'         => $current,
                        'requested'       => $qty,
                    ],
                );
            }

            $baseUnitId ??= $this->baseUnitIdFor($mainProductId);

            $this->db->table('inventory_movements')->insert([
                'subcon_id'              => $subconId,
                'main_product_id'        => $mainProductId,
                'main_product_detail_id' => $detailId,
                'movement_type'          => $type->value,
                'base_qty'               => $qty,
                'base_unit_id'           => $baseUnitId,
                'stock_condition'        => $condition->value,
                'document_type'          => $documentType,
                'document_id'            => $documentId,
                'document_code'          => $documentCode,
                'document_item_id'       => $documentItemId,
                'note'                   => $note,
                'created_by'             => $actorId,
                'created_at'             => date('Y-m-d H:i:s'),
            ]);
            $movementId = (int) $this->db->insertID();

            $this->db->table('main_product_details')
                ->where('id', $detailId)
                ->update([$condition->column() => $newQty, 'updated_at' => date('Y-m-d H:i:s')]);

            $this->db->transCommit();

            return $movementId;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Sama seperti `post()`, tetapi ketika yang diketahui pemanggil adalah id
     * BARIS STOK, bukan pasangan subcon+produk.
     *
     * Beberapa jalur lama (penerimaan material, checkup) memang bekerja dengan
     * `main_product_details.id`. Menerjemahkannya di sini lebih baik daripada
     * memaksa setiap pemanggil mencari sendiri subcon dan produknya.
     *
     * @throws BusinessRuleException
     */
    public function postForDetail(
        int $mainProductDetailId,
        InventoryMovementType $type,
        string|int|float $baseQty,
        ?string $documentType = null,
        ?int $documentId = null,
        ?string $documentCode = null,
        ?int $documentItemId = null,
        ?string $note = null,
        ?int $actorId = null,
        bool $allowNegativeBalance = false,
        StockCondition $condition = StockCondition::GOOD,
    ): int {
        $row = $this->db->table('main_product_details')
            ->select('subcon_id, main_product_id')
            ->where('id', $mainProductDetailId)
            ->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Baris stok #{$mainProductDetailId} tidak ditemukan.",
                context: ['main_product_detail_id' => $mainProductDetailId],
            );
        }

        return $this->post(
            subconId: (int) $row['subcon_id'],
            mainProductId: (int) $row['main_product_id'],
            type: $type,
            baseQty: $baseQty,
            documentType: $documentType,
            documentId: $documentId,
            documentCode: $documentCode,
            documentItemId: $documentItemId,
            note: $note,
            actorId: $actorId,
            allowNegativeBalance: $allowNegativeBalance,
            condition: $condition,
        );
    }

    /**
     * Saldo menurut proyeksi — angka yang dilihat layar.
     */
    public function balance(
        int $subconId,
        int $mainProductId,
        StockCondition $condition = StockCondition::GOOD,
    ): string {
        $column = $condition->column();

        $row = $this->db->table('main_product_details')
            ->select($column)
            ->where('subcon_id', $subconId)
            ->where('main_product_id', $mainProductId)
            ->get()->getFirstRow('array');

        return $this->normalize($row[$column] ?? 0);
    }

    /**
     * Saldo seluruh kondisi sekaligus — yang dibaca layar Main Product (§111).
     *
     * Dikembalikan sebagai peta agar penambahan kondisi kelak tidak memaksa
     * setiap pemanggil menambah satu pemanggilan lagi.
     *
     * @return array<string, string> kunci = nilai StockCondition
     */
    public function balances(int $subconId, int $mainProductId): array
    {
        $columns = array_map(
            static fn (StockCondition $c): string => $c->column(),
            StockCondition::cases(),
        );

        $row = $this->db->table('main_product_details')
            ->select(implode(', ', $columns))
            ->where('subcon_id', $subconId)
            ->where('main_product_id', $mainProductId)
            ->get()->getFirstRow('array');

        $out = [];

        foreach (StockCondition::cases() as $condition) {
            $out[$condition->value] = $this->normalize($row[$condition->column()] ?? 0);
        }

        return $out;
    }

    /**
     * Saldo menurut ledger — angka yang dapat dipertanggungjawabkan.
     *
     * Keduanya harus selalu sama; `reconcile()` yang membuktikannya (§87).
     */
    public function ledgerBalance(
        int $subconId,
        int $mainProductId,
        StockCondition $condition = StockCondition::GOOD,
    ): string {
        $row = $this->db->table('inventory_movements')
            ->selectSum('base_qty', 'total')
            ->where('subcon_id', $subconId)
            ->where('main_product_id', $mainProductId)
            ->where('stock_condition', $condition->value)
            ->get()->getFirstRow('array');

        return $this->normalize($row['total'] ?? 0);
    }

    /**
     * Riwayat mutasi satu produk pada satu subcon, dengan saldo berjalan (§61).
     *
     * @return list<array<string, mixed>>
     */
    public function history(int $subconId, int $mainProductId, int $limit = 200): array
    {
        $rows = $this->db->table('inventory_movements')
            ->select('id, movement_type, base_qty, document_type, document_id, document_code, note, created_by, created_at')
            ->where('subcon_id', $subconId)
            ->where('main_product_id', $mainProductId)
            ->orderBy('id', 'ASC')
            ->limit($limit)
            ->get()->getResultArray();

        $running = '0';
        foreach ($rows as &$row) {
            $running            = bcadd($running, $this->normalize($row['base_qty']), self::SCALE);
            $row['balance']     = $running;
            $row['type_label']  = InventoryMovementType::from($row['movement_type'])->label();
        }

        return $rows;
    }

    /**
     * Bandingkan proyeksi dengan ledger, PER KONDISI (§87, §123, §124).
     *
     * Mengembalikan HANYA baris yang tidak cocok. Hasil kosong berarti setiap
     * angka stok di layar dapat ditelusuri sampai ke mutasinya.
     *
     * Pemeriksaannya sengaja per kondisi, bukan atas totalnya: total yang cocok
     * masih dapat menyembunyikan barang baik yang tercatat sebagai karantina —
     * dan pemisahan itulah yang justru sedang dijaga.
     *
     * @return list<array{main_product_detail_id:int,subcon_id:int,main_product_id:int,condition:string,projection:string,ledger:string,difference:string}>
     */
    public function reconcile(): array
    {
        $out = [];

        foreach (StockCondition::cases() as $condition) {
            $column = $condition->column();

            $rows = $this->db->query(
                "SELECT mpd.id                        AS main_product_detail_id,
                        mpd.subcon_id,
                        mpd.main_product_id,
                        mpd.{$column}                 AS projection,
                        COALESCE(SUM(im.base_qty), 0) AS ledger
                   FROM main_product_details mpd
                   LEFT JOIN inventory_movements im
                          ON im.main_product_detail_id = mpd.id
                         AND im.stock_condition = ?
                  GROUP BY mpd.id, mpd.subcon_id, mpd.main_product_id, mpd.{$column}
                 HAVING mpd.{$column} <> COALESCE(SUM(im.base_qty), 0)
                  ORDER BY mpd.id",
                [$condition->value],
            )->getResultArray();

            foreach ($rows as $row) {
                $projection = $this->normalize($row['projection']);
                $ledger     = $this->normalize($row['ledger']);

                $out[] = [
                    'main_product_detail_id' => (int) $row['main_product_detail_id'],
                    'subcon_id'              => (int) $row['subcon_id'],
                    'main_product_id'        => (int) $row['main_product_id'],
                    'condition'              => $condition->value,
                    'projection'             => $projection,
                    'ledger'                 => $ledger,
                    'difference'             => bcsub($projection, $ledger, self::SCALE),
                ];
            }
        }

        usort(
            $out,
            static fn (array $a, array $b): int => $a['main_product_detail_id'] <=> $b['main_product_detail_id'],
        );

        return $out;
    }

    /**
     * Stok yang hidup DI LUAR buku besar (§59, §87, §88).
     *
     * `reconcile()` membandingkan saldo dengan ledger, dan itu hanya bermakna
     * untuk stok yang memang diledger. `materials.quantity` tidak: ia satu-satunya
     * saldo yang masih diubah langsung — `TransactionService::adjustStock()` →
     * `MaterialRepository::adjustStock()` — tanpa mutasi apa pun.
     *
     * Selama ini ia juga **tidak terperiksa**: `reconcile()` hanya melihat
     * `main_product_details`, sehingga tabel yang paling perlu diawasi justru
     * yang paling luput. Selisihnya tidak akan pernah muncul, karena tidak ada
     * yang membandingkannya dengan apa pun.
     *
     * Method ini tidak menyatakan "salah" — ia menyatakan **"sebanyak ini stok
     * ada tanpa jejak"**. Memindahkannya ke ledger butuh keputusan siapa
     * pemiliknya (stok global tanpa subcon; sisa port 6), dan §88 melarang
     * memigrasikan saldo sebelum sumber kebenarannya ditetapkan.
     *
     * @return list<array{material_id:int, code:string, name:string, quantity:string}>
     */
    public function offLedgerStock(): array
    {
        if (! $this->db->tableExists('materials')) {
            return [];
        }

        $rows = $this->db->table('materials')
            ->select('id, code, name, quantity')
            ->where('quantity <>', 0)
            ->orderBy('code', 'ASC')
            ->get()->getResultArray();

        return array_map(fn (array $row): array => [
            'material_id' => (int) $row['id'],
            'code'        => (string) $row['code'],
            'name'        => (string) $row['name'],
            'quantity'    => $this->normalize($row['quantity']),
        ], $rows);
    }

    /**
     * Pindahkan stok antar kondisi pada baris yang sama (§58).
     *
     * Dipakai ketika nasib barang karantina diputuskan: dibuang menjadi RUSAK,
     * atau diterima dengan penyimpangan menjadi BAIK. Barangnya tidak ke
     * mana-mana secara fisik — hanya statusnya yang berubah.
     *
     * Dicatat sebagai DUA mutasi berpasangan, bukan satu, supaya jumlah seluruh
     * ledger tidak bergeser oleh perpindahan ini dan `reconcile()` per kondisi
     * tetap dapat menjelaskan kedua sisinya.
     *
     * @param string|int|float $baseQty selalu POSITIF: jumlah yang dipindahkan
     *
     * @return array{out:int,in:int} id kedua mutasinya
     *
     * @throws BusinessRuleException
     */
    public function transfer(
        int $subconId,
        int $mainProductId,
        StockCondition $from,
        StockCondition $to,
        string|int|float $baseQty,
        ?string $documentType = null,
        ?int $documentId = null,
        ?string $documentCode = null,
        ?int $documentItemId = null,
        ?string $note = null,
        ?int $actorId = null,
    ): array {
        $qty = $this->normalize($baseQty);

        if (bccomp($qty, '0', self::SCALE) <= 0) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Perpindahan kondisi stok harus bernilai positif.',
                context: ['qty' => $qty, 'from' => $from->value, 'to' => $to->value],
            );
        }

        if ($from === $to) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf('Kondisi asal dan tujuan sama (%s); tidak ada yang berpindah.', $from->label()),
                context: ['condition' => $from->value],
            );
        }

        $note ??= sprintf('Perubahan kondisi %s -> %s', $from->label(), $to->label());

        $this->db->transBegin();

        try {
            $outId = $this->post(
                subconId: $subconId,
                mainProductId: $mainProductId,
                type: InventoryMovementType::STOCK_ADJUSTMENT,
                baseQty: bcmul($qty, '-1', self::SCALE),
                documentType: $documentType,
                documentId: $documentId,
                documentCode: $documentCode,
                documentItemId: $documentItemId,
                note: $note,
                actorId: $actorId,
                condition: $from,
            );

            $inId = $this->post(
                subconId: $subconId,
                mainProductId: $mainProductId,
                type: InventoryMovementType::STOCK_ADJUSTMENT,
                baseQty: $qty,
                documentType: $documentType,
                documentId: $documentId,
                documentCode: $documentCode,
                documentItemId: $documentItemId,
                note: $note,
                actorId: $actorId,
                condition: $to,
            );

            $this->db->transCommit();

            return ['out' => $outId, 'in' => $inId];
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }

    /**
     * Id baris stok untuk pasangan subcon+produk, dibuat bila belum ada.
     *
     * Menggantikan tiga salinan helper yang sama di `DeliveryMaterial`,
     * `DeliveryProduct`, dan `TransactionMaterial`.
     */
    public function resolveDetailId(int $subconId, int $mainProductId, ?int $actorId = null): int
    {
        $row = $this->db->table('main_product_details')
            ->select('id')
            ->where('subcon_id', $subconId)
            ->where('main_product_id', $mainProductId)
            ->get()->getFirstRow('array');

        if ($row !== null) {
            return (int) $row['id'];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('main_product_details')->insert([
            'main_product_id' => $mainProductId,
            'subcon_id'       => $subconId,
            'quantity'        => 0,
            'created_by'      => $actorId,
            'updated_by'      => $actorId,
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        return (int) $this->db->insertID();
    }

    // ---------------------------------------------------------------- privat

    /**
     * Kunci baris saldo sebelum dibaca (§72).
     *
     * Tanpa ini dua permintaan bersamaan membaca saldo yang sama, lalu keduanya
     * menulis — dan mutasi yang kalah hilang tanpa bekas.
     */
    private function lockDetailForUpdate(int $subconId, int $mainProductId, ?int $actorId): int
    {
        $detailId = $this->resolveDetailId($subconId, $mainProductId, $actorId);

        $this->db->query('SELECT id FROM main_product_details WHERE id = ? FOR UPDATE', [$detailId]);

        return $detailId;
    }

    private function readLockedQuantity(int $detailId, StockCondition $condition): string
    {
        $column = $condition->column();
        $row    = $this->db->query(
            "SELECT {$column} AS balance FROM main_product_details WHERE id = ?",
            [$detailId],
        )->getRowArray();

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Baris stok #{$detailId} tidak ditemukan.",
                context: ['main_product_detail_id' => $detailId],
            );
        }

        return (string) $row['balance'];
    }

    private function baseUnitIdFor(int $mainProductId): ?int
    {
        $row = $this->db->table('main_products')
            ->select('unit_id')
            ->where('id', $mainProductId)
            ->get()->getFirstRow('array');

        return isset($row['unit_id']) ? (int) $row['unit_id'] : null;
    }

    /**
     * Tanda yang tidak wajar hampir selalu berarti tanda tertukar di pemanggil,
     * bukan kejadian bisnis yang sah — dan kalau lolos, stoknya bergerak ke arah
     * yang salah tanpa ada yang menyadarinya.
     */
    private function assertDirection(InventoryMovementType $type, string $qty): void
    {
        $expected = $type->expectedDirection();

        if ($expected === 0) {
            return;
        }

        $actual = bccomp($qty, '0', self::SCALE);

        if ($actual !== $expected) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Mutasi %s seharusnya %s stok, tetapi nilainya %s.',
                    $type->value,
                    $expected > 0 ? 'menambah' : 'mengurangi',
                    $qty,
                ),
                context: ['type' => $type->value, 'qty' => $qty],
            );
        }
    }

    private function normalize(string|int|float|null $value): string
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
