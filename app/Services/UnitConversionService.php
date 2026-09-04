<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Repositories\UnitConversionRepository;
use App\Repositories\UnitRepository;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Konversi satuan (AUDIT_AND_REFACTOR.md §7–§11).
 *
 * Kelas ini punya DUA jalur, dan pembedaannya disengaja:
 *
 * 1. Jalur lama — `convertByUnitNames()`, `pickBomRatio()`
 *    Dipakai AbstractTransactionService dan TransactionMaterialService.
 *    Perilakunya dipertahankan agar pemanggil yang ada tidak berubah, kecuali
 *    satu bug yang memang harus ditutup (lihat di bawah).
 *
 * 2. Jalur ketat — `convertForItem()`, `toBaseFor()`, `getFactorSnapshotForItem()`
 *    Ditujukan untuk kode baru: pricing (§12) dan inventory ledger (§59).
 *    Memakai BCMath, memeriksa dimensi (§8), mendukung konversi khusus item
 *    (§9), dan menyediakan snapshot faktor (§14).
 *
 * BUG YANG DITUTUP pada jalur lama:
 *
 *     if ($fromUnit === null || $toUnit === null) {
 *         return $quantity;      // diam-diam TIDAK dikonversi
 *     }
 *
 * Pemanggilnya adalah jalur penerimaan material di
 * `AbstractTransactionService::applyReceived...()`, yang mengubah stok. Bila
 * nama satuan tidak ditemukan — salah ketik, satuan terhapus — angka yang tidak
 * terkonversi langsung menjadi stok, meleset sebesar faktor konversinya tanpa
 * ada yang menyadarinya. §7 dan §149 meminta kegagalan yang eksplisit.
 *
 * Kenapa jalur lama masih memakai `float`: mengubah tanda tangannya berarti
 * menyentuh seluruh rantai pemanggil sekaligus. Konversi bertahap ini menjaga
 * perubahan tetap dapat ditinjau (§147); kode baru langsung memakai jalur ketat
 * yang berbasis string desimal (§13).
 */
final class UnitConversionService extends BaseService
{
    /** Skala desimal internal untuk aritmetika BCMath. */
    public const SCALE = 6;

    /**
     * Jenis item yang boleh punya aturan konversi khusus.
     *
     * Dua nilai karena §6 — penggabungan `products` dan `materials` menjadi satu
     * master ber-`product_type` — belum dikerjakan.
     */
    public const ITEM_PRODUCT  = 'product';
    public const ITEM_MATERIAL = 'material';

    /**
     * Katalog induk (`main_products`) — dipakai Others Material.
     *
     * Others Material adalah baris `main_products`, bukan `products` maupun
     * `materials`. Sebelum jenis ini ada, pemanggilnya terpaksa menyebut dirinya
     * `ITEM_PRODUCT` dengan id `main_products` — dan karena tabelnya berbeda,
     * `baseUnitIdFor()` selalu menjawab "Produk #N tidak ditemukan". Jalur
     * harga Others Material karena itu tidak pernah benar-benar bekerja.
     *
     * Jenis ini TIDAK punya aturan konversi khusus per item:
     * `product_unit_conversions` hanya berkolom `product_id` dan `material_id`.
     * Konversinya global saja, dan itu memang cukup — satuan katalog induk
     * bersifat umum, bukan kesepakatan per barang.
     */
    public const ITEM_MAIN_PRODUCT = 'main_product';

    private readonly BaseConnection $db;

    /** @var array<int, array|null> memo satuan per request */
    private array $unitCache = [];

    /** @var array<int, array<int, array<int, string>>> memo graf konversi per dimensi */
    private array $edgeCache = [];

    public function __construct(
        private readonly UnitRepository $unitRepository,
        private readonly UnitConversionRepository $conversionRepository,
        LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        parent::__construct($logger);
        $this->db = $db ?? db_connect();
    }

    // ============================================================ jalur lama

    /**
     * Konversi berdasarkan nama satuan.
     *
     * @throws BusinessRuleException bila satuan atau aturan konversinya tidak ada
     */
    public function convertByUnitNames(float $quantity, string $fromUnitName, string $toUnitName): float
    {
        if ($fromUnitName === $toUnitName) {
            return $quantity;
        }

        $fromUnit = $this->unitRepository->findByName($fromUnitName);
        $toUnit   = $this->unitRepository->findByName($toUnitName);

        // Sebelumnya di sini `return $quantity` — mengembalikan angka yang TIDAK
        // dikonversi lalu memakainya sebagai stok. Sekarang gagal terbuka.
        if ($fromUnit === null || $toUnit === null) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Satuan "%s" tidak dikenal, sehingga kuantitas tidak dapat dikonversi dengan benar.',
                    $fromUnit === null ? $fromUnitName : $toUnitName,
                ),
                context: ['from' => $fromUnitName, 'to' => $toUnitName],
            );
        }

        // Semantik baris `unit_conversions`: `ratio` unit_id SETARA `ratio2` unit_id2.
        // Label formnya pun "Ratio (From)" dan "Ratio (To)", dan datanya konsisten:
        //
        //     12 pcs = 1 lusin        1 kg = 1000 gram        1 Karung = 25 kg
        //
        // Maka konversi FROM unit_id TO unit_id2 harus MENGALIKAN dengan
        // ratio2/ratio. Rumus sebelumnya memakai ratio/ratio2 — TERBALIK, dan
        // arah baliknya pun tertukar. Pada jalur penerimaan material yang
        // memanggil method ini, menerima 1 kg akan tercatat sebagai 0,001 gram
        // alih-alih 1000 gram: meleset sejuta kali.
        $forward = $this->conversionRepository->findForward((int) $fromUnit['id'], (int) $toUnit['id']);
        if ($forward !== null) {
            return $quantity * (float) $forward['ratio2'] / (float) $forward['ratio'];
        }

        $reverse = $this->conversionRepository->findReverse((int) $fromUnit['id'], (int) $toUnit['id']);
        if ($reverse !== null) {
            return $quantity * (float) $reverse['ratio'] / (float) $reverse['ratio2'];
        }

        throw BusinessRuleException::ruleViolation(
            rule: 'Unit Conversion not found',
            context: ['from' => $fromUnitName, 'to' => $toUnitName],
        );
    }

    /**
     * Konversi lewat `unit_conversions` berdasarkan ID satuan (§7, §137).
     *
     * Kembaran `convertByUnitNames()` untuk pemanggil yang sudah memegang id.
     * Ia ada bukan demi kenyamanan, melainkan karena ketiadaannya melahirkan
     * enam salinan: `Checkup`, `DeliveryMaterial`, `DeliveryProduct`, dan dua
     * model pengiriman masing-masing menulis rumus rasio ini sendiri.
     *
     * Dua di antara salinan itu **gagal diam-diam** — mengembalikan kuantitas
     * apa adanya ketika aturannya tidak ditemukan, lalu memakainya sebagai
     * angka yang sudah dikonversi. §7 dan §149 justru meminta kebalikannya, dan
     * itulah sebabnya method ini melempar.
     *
     * Pemanggil pada jalur TAMPILAN yang tidak boleh mati karena master data
     * belum lengkap sebaiknya menangkap exception-nya dan menampilkan angka
     * dalam satuan aslinya — bukan angka yang tidak dikonversi dengan label
     * satuan yang lain.
     *
     * @throws BusinessRuleException bila tidak ada aturan konversinya
     */
    public function convertByUnitIds(float $quantity, int $fromUnitId, int $toUnitId): float
    {
        if ($fromUnitId === $toUnitId) {
            return $quantity;
        }

        // Semantik yang sama dengan `convertByUnitNames()`: `ratio` unit_id
        // SETARA `ratio2` unit_id2, sehingga arah maju mengalikan ratio2/ratio.
        $forward = $this->conversionRepository->findForward($fromUnitId, $toUnitId);
        if ($forward !== null) {
            return $quantity * (float) $forward['ratio2'] / (float) $forward['ratio'];
        }

        $reverse = $this->conversionRepository->findReverse($fromUnitId, $toUnitId);
        if ($reverse !== null) {
            return $quantity * (float) $reverse['ratio'] / (float) $reverse['ratio2'];
        }

        throw BusinessRuleException::ruleViolation(
            rule: sprintf(
                'Tidak ada aturan konversi dari satuan #%d ke #%d, sehingga kuantitasnya tidak dapat '
                . 'dihitung dengan benar. Lengkapi konversi satuannya lebih dulu.',
                $fromUnitId,
                $toUnitId,
            ),
            context: ['from_unit_id' => $fromUnitId, 'to_unit_id' => $toUnitId],
        );
    }

    /**
     * Pilih rasio BOM (unit BOM -> unit stok), prioritas uc_ratio2 lalu uc_ratio.
     * Bila unit BOM sama dengan unit stok, rasio 1.0. Bila berbeda dan tidak ada
     * catatan konversi, melempar exception agar tidak diam-diam salah hitung.
     */
    public function pickBomRatio(array $bomRow, float $default = 1.0): float
    {
        if (isset($bomRow['uc_ratio2']) && $bomRow['uc_ratio2'] !== null && (float) $bomRow['uc_ratio2'] !== 0.0) {
            return (float) $bomRow['uc_ratio2'];
        }
        if (isset($bomRow['uc_ratio']) && $bomRow['uc_ratio'] !== null && (float) $bomRow['uc_ratio'] !== 0.0) {
            return (float) $bomRow['uc_ratio'];
        }

        $bomUnit   = $bomRow['main_bom_details_unit_id'] ?? $bomRow['unit_id'] ?? null;
        $stockUnit = $bomRow['main_products_unit_id']    ?? null;

        if ($bomUnit !== null && $stockUnit !== null && (string) $bomUnit !== (string) $stockUnit) {
            $materialName = $bomRow['material_name'] ?? $bomRow['material_code'] ?? '(unknown)';
            $this->logger->error(sprintf(
                'pickBomRatio: unit conversion tidak ditemukan untuk material "%s" (BOM unit_id=%s, stock unit_id=%s). Pastikan konversi sudah didaftarkan di Master Unit Conversion.',
                $materialName, $bomUnit, $stockUnit,
            ));

            throw BusinessRuleException::ruleViolation(
                rule: sprintf('Unit conversion tidak ditemukan untuk material "%s". Daftarkan konversi satuan di Master Unit Conversion.', $materialName),
                context: ['bom_unit_id' => $bomUnit, 'stock_unit_id' => $stockUnit],
            );
        }

        return $default;
    }

    // =========================================================== jalur ketat

    /**
     * Konversi kuantitas, sadar item dan sadar dimensi.
     *
     * Kuantitas dilewatkan dan dikembalikan sebagai STRING desimal: §13 melarang
     * float untuk kuantitas stok dan nilai berdampak finansial.
     *
     * @param string|int|float $qty
     * @param string|null      $itemType `product`, `material`, atau null untuk konversi global saja
     *
     * @throws BusinessRuleException
     */
    public function convertForItem(
        string|int|float $qty,
        int $fromUnitId,
        int $toUnitId,
        ?string $itemType = null,
        ?int $itemId = null,
        ?string $onDate = null,
    ): string {
        $factor = $this->resolveFactor($fromUnitId, $toUnitId, $itemType, $itemId, $onDate)[0];

        return $this->normalize(bcmul($this->normalize($qty), $factor, self::SCALE));
    }

    /**
     * Konversi ke satuan dasar item — nilai yang disimpan di ledger (§10).
     *
     * @throws BusinessRuleException
     */
    public function toBaseFor(string $itemType, int $itemId, string|int|float $qty, int $fromUnitId, ?string $onDate = null): string
    {
        return $this->convertForItem($qty, $fromUnitId, $this->baseUnitIdFor($itemType, $itemId), $itemType, $itemId, $onDate);
    }

    /**
     * Konversi dari satuan dasar item ke satuan lain.
     *
     * @throws BusinessRuleException
     */
    public function fromBaseFor(string $itemType, int $itemId, string|int|float $baseQty, int $toUnitId, ?string $onDate = null): string
    {
        return $this->convertForItem($baseQty, $this->baseUnitIdFor($itemType, $itemId), $toUnitId, $itemType, $itemId, $onDate);
    }

    public function canConvertForItem(int $fromUnitId, int $toUnitId, ?string $itemType = null, ?int $itemId = null, ?string $onDate = null): bool
    {
        try {
            $this->resolveFactor($fromUnitId, $toUnitId, $itemType, $itemId, $onDate);

            return true;
        } catch (BusinessRuleException) {
            return false;
        }
    }

    /**
     * Faktor untuk seluruh pasangan satuan yang sah, dalam satu peta.
     *
     * Layar harga menampilkan pratinjau biaya sambil operator mengetik. Sebelum
     * ini, pratinjaunya menulis rumus konversinya sendiri di JavaScript —
     * `/ 1000` yang di-hardcode — sehingga ada dua sumber kebenaran untuk satu
     * pertanyaan yang sama, dan §7 justru melarangnya.
     *
     * Dengan peta ini JavaScript hanya MEMBACA faktor yang dihitung engine ini,
     * tidak menghitungnya. Pasangan yang tidak sah (mis. KG -> PCS tanpa aturan
     * khusus item) sengaja tidak muncul, sehingga layar dapat menolak dengan
     * jelas alih-alih menampilkan angka yang keliru.
     *
     * @param list<int> $unitIds
     *
     * @return array<string, string> "fromId-toId" => faktor
     */
    public function factorMatrix(array $unitIds, ?string $onDate = null): array
    {
        $unitIds = array_values(array_unique(array_map('intval', $unitIds)));
        $matrix  = [];

        foreach ($unitIds as $from) {
            foreach ($unitIds as $to) {
                try {
                    [$factor] = $this->resolveFactor($from, $to, null, null, $onDate);
                } catch (BusinessRuleException) {
                    continue;
                }

                $matrix["{$from}-{$to}"] = $factor;
            }
        }

        return $matrix;
    }

    /**
     * Snapshot aturan konversi yang dipakai, untuk disimpan bersama item
     * transaksi (§14).
     *
     * Tanpa snapshot ini, mengubah master konversi akan mengubah nilai dokumen
     * yang sudah final — persis yang dilarang §14 dan §67.
     *
     * @return array{from_unit_id:int,to_unit_id:int,item_type:string|null,item_id:int|null,factor:string,source:string,captured_at:string}
     *
     * @throws BusinessRuleException
     */
    public function getFactorSnapshotForItem(int $fromUnitId, int $toUnitId, ?string $itemType = null, ?int $itemId = null, ?string $onDate = null): array
    {
        [$factor, $source] = $this->resolveFactor($fromUnitId, $toUnitId, $itemType, $itemId, $onDate);

        return [
            'from_unit_id' => $fromUnitId,
            'to_unit_id'   => $toUnitId,
            'item_type'    => $itemType,
            'item_id'      => $itemId,
            'factor'       => $factor,
            'source'       => $source,
            'captured_at'  => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Terapkan kembali snapshot yang tersimpan, mengabaikan master saat ini.
     * Inilah cara dokumen historis dihitung ulang tanpa berubah nilainya.
     *
     * @throws BusinessRuleException
     */
    public function convertWithSnapshot(string|int|float $qty, array $snapshot): string
    {
        if (! isset($snapshot['factor'])) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Snapshot konversi tidak memuat faktor.',
                context: ['snapshot' => $snapshot],
            );
        }

        return $this->normalize(bcmul($this->normalize($qty), $this->normalize($snapshot['factor']), self::SCALE));
    }

    /**
     * Satuan dasar sebuah item.
     *
     * `unit_id` dipakai sebagai cadangan selama `base_unit_id` belum terisi
     * untuk seluruh item (§146).
     *
     * @throws BusinessRuleException
     */
    public function baseUnitIdFor(string $itemType, int $itemId): int
    {
        [$table, $label, $columns] = match ($itemType) {
            self::ITEM_MATERIAL     => ['materials', 'Material', 'base_unit_id, unit_id'],
            // `main_products` tidak punya `base_unit_id`; menyebutnya dalam
            // SELECT akan ditolak Postgres, bukan diabaikan. Satuan katalognya
            // sendiri yang menjadi satuan dasar.
            self::ITEM_MAIN_PRODUCT => ['main_products', 'Produk', 'unit_id'],
            default                 => ['products', 'Produk', 'base_unit_id, unit_id'],
        };

        $item = $this->db->table($table)
            ->select($columns)
            ->where('id', $itemId)
            ->get()->getFirstRow('array');

        if ($item === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "{$label} #{$itemId} tidak ditemukan.",
                context: ['item_type' => $itemType, 'item_id' => $itemId],
            );
        }

        $baseUnitId = $item['base_unit_id'] ?? $item['unit_id'];

        if ($baseUnitId === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "{$label} #{$itemId} belum memiliki satuan dasar. Tetapkan satuan dasarnya terlebih dahulu.",
                context: ['item_type' => $itemType, 'item_id' => $itemId],
            );
        }

        return (int) $baseUnitId;
    }

    // ================================================================ privat

    /**
     * Urutan pencarian aturan:
     *   1. satuan sama                 -> faktor 1
     *   2. aturan khusus item (§9)     -> satu-satunya cara sah lintas dimensi
     *   3. aturan global sedimensi (§8)
     *   4. rantai antar satuan sedimensi (TON -> KG -> GRAM)
     *   5. selain itu                  -> exception
     *
     * @return array{0:string,1:string} [faktor, sumber aturan]
     *
     * @throws BusinessRuleException
     */
    private function resolveFactor(int $fromUnitId, int $toUnitId, ?string $itemType, ?int $itemId, ?string $onDate): array
    {
        if ($fromUnitId === $toUnitId) {
            return ['1.000000', 'identity'];
        }

        $from = $this->unit($fromUnitId);
        $to   = $this->unit($toUnitId);

        if ($from === null || $to === null) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Satuan yang dirujuk tidak ditemukan.',
                context: ['from_unit_id' => $fromUnitId, 'to_unit_id' => $toUnitId],
            );
        }

        $onDate ??= date('Y-m-d');

        // (2) Aturan khusus item lebih diutamakan, dan merupakan satu-satunya
        //     cara sah melintasi dimensi — misalnya 1 Karung = 25 kg.
        if ($itemType !== null && $itemId !== null) {
            $factor = $this->itemFactor($itemType, $itemId, $fromUnitId, $toUnitId, $onDate);
            if ($factor !== null) {
                return [$factor, 'item'];
            }
        }

        // Mulai dari sini wajib sedimensi (§8).
        if ($from['dimension_id'] === null || $to['dimension_id'] === null) {
            $unnamed = $from['dimension_id'] === null ? $from['name'] : $to['name'];

            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Satuan "%s" belum memiliki dimensi, sehingga konversinya tidak dapat diverifikasi. '
                    . 'Tetapkan dimensinya di master satuan.',
                    $unnamed,
                ),
                context: ['from' => $from['name'], 'to' => $to['name']],
            );
        }

        if ((int) $from['dimension_id'] !== (int) $to['dimension_id']) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    'Satuan %s dan %s berbeda dimensi sehingga tidak dapat dikonversi otomatis. '
                    . 'Tambahkan aturan konversi khusus item bila konversi ini memang berlaku untuk item tertentu.',
                    $from['name'], $to['name'],
                ),
                context: ['from' => $from['name'], 'to' => $to['name']],
            );
        }

        // (3) Aturan global langsung.
        $factor = $this->globalFactor($fromUnitId, $toUnitId);
        if ($factor !== null) {
            return [$factor, 'global'];
        }

        // (4) Rantai aturan sedimensi.
        $factor = $this->factorViaChain($from, $to);
        if ($factor !== null) {
            return [$factor, 'via_chain'];
        }

        throw BusinessRuleException::ruleViolation(
            rule: sprintf('Aturan konversi dari %s ke %s belum terdaftar.', $from['name'], $to['name']),
            context: ['from' => $from['name'], 'to' => $to['name'], 'item_id' => $itemId],
        );
    }

    private function itemFactor(string $itemType, int $itemId, int $fromUnitId, int $toUnitId, string $onDate): ?string
    {
        $rule = $this->findItemRule($itemType, $itemId, $fromUnitId, $toUnitId, $onDate);
        if ($rule !== null) {
            return $this->normalize($rule['factor']);
        }

        // Aturan yang sama berlaku dua arah.
        $inverse = $this->findItemRule($itemType, $itemId, $toUnitId, $fromUnitId, $onDate);
        if ($inverse !== null) {
            return $this->divide('1', $inverse['factor']);
        }

        return null;
    }

    private function findItemRule(string $itemType, int $itemId, int $fromUnitId, int $toUnitId, string $onDate): ?array
    {
        // `product_unit_conversions` hanya mengenal `product_id` dan
        // `material_id`. Untuk katalog induk tidak ada kolomnya — dan memaksakan
        // `product_id` di sini akan mencocokkan id `main_products` dengan id
        // `products` yang kebetulan sama, lalu memakai faktor milik barang lain.
        // Lebih baik tidak ada aturan khusus daripada aturan yang keliru.
        if ($itemType === self::ITEM_MAIN_PRODUCT) {
            return null;
        }

        $column = $itemType === self::ITEM_MATERIAL ? 'material_id' : 'product_id';

        return $this->db->table('product_unit_conversions')
            ->where($column, $itemId)
            ->where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->groupStart()
                ->where('effective_from IS NULL', null, false)
                ->orWhere('effective_from <=', $onDate)
            ->groupEnd()
            ->groupStart()
                ->where('effective_to IS NULL', null, false)
                ->orWhere('effective_to >=', $onDate)
            ->groupEnd()
            ->orderBy('effective_from', 'DESC')
            ->get()->getFirstRow('array');
    }

    private function globalFactor(int $fromUnitId, int $toUnitId): ?string
    {
        // Baris (unit_id, unit_id2) berarti: `ratio` unit_id setara `ratio2` unit_id2.
        $row = $this->db->table('unit_conversions')
            ->where('unit_id', $fromUnitId)->where('unit_id2', $toUnitId)
            ->get()->getFirstRow('array');

        if ($row !== null) {
            return $this->divide($row['ratio2'], $row['ratio']);
        }

        $row = $this->db->table('unit_conversions')
            ->where('unit_id', $toUnitId)->where('unit_id2', $fromUnitId)
            ->get()->getFirstRow('array');

        if ($row !== null) {
            return $this->divide($row['ratio'], $row['ratio2']);
        }

        return null;
    }

    /**
     * Rangkai beberapa aturan sedimensi untuk menghubungkan dua satuan yang
     * tidak punya aturan langsung. Memakai BFS sehingga jalur terpendek yang
     * dipakai dan hasilnya deterministik.
     */
    private function factorViaChain(array $from, array $to): ?string
    {
        $edges = $this->dimensionEdges((int) $from['dimension_id']);
        $start = (int) $from['id'];
        $goal  = (int) $to['id'];

        if (! isset($edges[$start])) {
            return null;
        }

        $queue   = [[$start, '1.000000']];
        $visited = [$start => true];

        while ($queue !== []) {
            [$node, $accumulated] = array_shift($queue);

            foreach ($edges[$node] ?? [] as $next => $factor) {
                if (isset($visited[$next])) {
                    continue;
                }

                $carried = bcmul($accumulated, $factor, self::SCALE);

                if ((int) $next === $goal) {
                    return $this->normalize($carried);
                }

                $visited[$next] = true;
                $queue[]        = [(int) $next, $carried];
            }
        }

        return null;
    }

    /**
     * Graf konversi satu dimensi, dua arah.
     *
     * @return array<int, array<int, string>>
     */
    private function dimensionEdges(int $dimensionId): array
    {
        if (isset($this->edgeCache[$dimensionId])) {
            return $this->edgeCache[$dimensionId];
        }

        $rows = $this->db->table('unit_conversions uc')
            ->select('uc.unit_id, uc.unit_id2, uc.ratio, uc.ratio2')
            ->join('units u1', 'u1.id = uc.unit_id')
            ->join('units u2', 'u2.id = uc.unit_id2')
            ->where('u1.dimension_id', $dimensionId)
            ->where('u2.dimension_id', $dimensionId)
            ->get()->getResultArray();

        $edges = [];
        foreach ($rows as $row) {
            $a = (int) $row['unit_id'];
            $b = (int) $row['unit_id2'];

            $edges[$a][$b] = $this->divide($row['ratio2'], $row['ratio']);
            $edges[$b][$a] = $this->divide($row['ratio'], $row['ratio2']);
        }

        return $this->edgeCache[$dimensionId] = $edges;
    }

    private function unit(int $unitId): ?array
    {
        if (array_key_exists($unitId, $this->unitCache)) {
            return $this->unitCache[$unitId];
        }

        return $this->unitCache[$unitId] = $this->db->table('units')
            ->select('id, name, dimension_id, is_base')
            ->where('id', $unitId)
            ->get()->getFirstRow('array');
    }

    /**
     * @throws BusinessRuleException
     */
    private function divide(string|int|float $numerator, string|int|float $denominator): string
    {
        $denominator = $this->normalize($denominator);

        if (bccomp($denominator, '0', self::SCALE) === 0) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Aturan konversi tidak valid: pembagi bernilai nol.',
            );
        }

        return $this->normalize(bcdiv($this->normalize($numerator), $denominator, self::SCALE));
    }

    /**
     * Ubah nilai apa pun menjadi string desimal berskala tetap.
     *
     * Float diterima demi kompatibilitas dengan jalur lama, tetapi segera
     * dinormalkan ke string agar tidak ada aritmetika float di jalur ketat.
     */
    private function normalize(string|int|float $value): string
    {
        if (is_float($value)) {
            $value = number_format($value, self::SCALE, '.', '');
        }

        $value = trim((string) $value);

        if ($value === '') {
            $value = '0';
        }

        return bcadd($value, '0', self::SCALE);
    }
}
