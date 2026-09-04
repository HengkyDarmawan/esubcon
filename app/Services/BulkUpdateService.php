<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Repositories\BulkRepository;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Model;
use Config\BulkEditMap;
use Psr\Log\LoggerInterface;

/**
 * Mesin ubah-massal master data (§5, §69, §149).
 *
 * ---------------------------------------------------------------------------
 * MASALAH YANG DIJAWAB
 *
 * Assign company dikerjakan satu record per modal. Memindahkan dua ratus produk
 * berarti dua ratus modal. Godaan yang wajar adalah menambahkan method
 * `bulkUpdate()` di tiap controller master data — dan itu justru mengulang
 * kesalahan yang sudah terjadi: enam controller master data hari ini menulis
 * `subcon_id` langsung dari POST tanpa memeriksa hak siapa pun, karena
 * pemeriksaan itu harus diingat ulang di setiap tempat.
 *
 * Karena itu hanya ada SATU jalur tulis massal, dan ia memeriksa tiga hal yang
 * tidak dapat dilewati:
 *
 *   1. Field yang diminta ada di allow-list modulnya (`Config\BulkEditMap`).
 *      Bukan sekadar "kolomnya ada" — kolom seperti `main_boms.status` punya
 *      akibat berantai dan sengaja tidak didaftarkan.
 *   2. Baris yang disentuh berada dalam scope pengguna
 *      (`CompanyScopeService::applySubconFilter`). ID di luar hak tidak
 *      menghasilkan galat yang membocorkan keberadaannya — ia hilang begitu
 *      saja dari hasil, sama seperti `assertSubcon()`.
 *   3. Nilai tujuannya sah, dan untuk `subcon_id` juga berada dalam hak
 *      pengguna. Memindahkan data KE perusahaan yang tidak boleh disentuhnya
 *      sama berbahayanya dengan mengambil data DARI sana.
 * ---------------------------------------------------------------------------
 * SEMUA ATAU TIDAK SAMA SEKALI
 *
 * Seluruh batch berjalan dalam satu transaksi. Ubah-massal yang berhenti di
 * tengah meninggalkan keadaan yang tidak dapat dijelaskan siapa pun — operator
 * tidak tahu baris mana yang sudah berpindah, dan mengulang perintahnya
 * memperburuk keadaan. Baris yang di luar hak dilaporkan sebagai `skipped`,
 * bukan sebagai kegagalan; yang menggagalkan batch hanyalah galat sungguhan.
 * ---------------------------------------------------------------------------
 * JEJAKNYA LENGKAP
 *
 * Master data selama ini hanya tercatat sebagai `user | action | table`
 * (`addLogHistory`), tanpa nilai sebelum dan sesudah. Untuk perubahan satu
 * record itu sudah menyulitkan; untuk perubahan dua ratus record sekaligus itu
 * tidak berarti apa-apa. Jalur ini mencatat tiap baris ke `AuditService` dengan
 * nilai lama dan barunya, dan tetap menulis satu entri `addLogHistory` per batch
 * supaya layar Log History lama tidak kehilangan jejaknya.
 */
final class BulkUpdateService
{
    /** Jumlah baris terbanyak yang boleh disentuh satu permintaan. */
    public const MAX_ROWS = 1000;

    private readonly BaseConnection $db;

    private readonly BulkEditMap $map;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly CompanyScopeService $scope,
        private readonly AuditService $audit,
        ?BulkEditMap $map = null,
        ?BaseConnection $db = null,
    ) {
        $this->map = $map ?? config(BulkEditMap::class);
        $this->db  = $db ?? db_connect();
    }

    // ------------------------------------------------------------- katalog

    /**
     * Modul yang boleh dipakai pengguna ini, beserta labelnya.
     *
     * @return array<string, string>
     */
    public function availableModules(): array
    {
        $out = [];

        foreach ($this->map->modules as $key => $module) {
            if (user_permission($this->map->permissionFor($module))) {
                $out[$key] = $module['label'];
            }
        }

        return $out;
    }

    /**
     * Field yang boleh diubah pengguna ini pada sebuah modul, lengkap dengan
     * pilihan nilainya — inilah yang mengisi modal.
     *
     * @return array<string, array<string, mixed>>
     */
    public function editableFields(string $moduleKey): array
    {
        $module = $this->requireModule($moduleKey);
        $fields = $this->map->fieldsFor($moduleKey, $this->scope->canSeeAllSubcons());

        foreach ($fields as $name => &$field) {
            if (($field['type'] ?? '') === 'select') {
                $field['options'] = $this->optionsFor($field['source'], $name);
            }

            $field['name'] = $name;
        }
        unset($field);

        unset($module);

        return $fields;
    }

    /**
     * Pilihan untuk satu sumber.
     *
     * Untuk `subcons`, daftarnya dipangkas ke perusahaan yang boleh disentuh
     * pengguna — bukan hanya supaya rapi, tetapi supaya layar tidak menawarkan
     * tujuan yang pasti ditolak server.
     *
     * @return array<int|string, string>
     */
    public function optionsFor(string $sourceKey, ?string $forField = null): array
    {
        $source = $this->map->sources[$sourceKey] ?? null;

        if ($source === null || ! $this->db->tableExists($source['table'])) {
            return [];
        }

        $columns = ['id', $source['label']];

        if (isset($source['prefix'])) {
            $columns[] = $source['prefix'];
        }

        $builder = $this->db->table($source['table'])
            ->select(implode(', ', array_unique($columns)))
            ->orderBy($source['order'] ?? $source['label'], 'ASC');

        if (($source['softDelete'] ?? false) && $this->db->fieldExists('deleted_at', $source['table'])) {
            $builder->where('deleted_at', null);
        }

        if ($sourceKey === 'subcons') {
            $allowed = $this->scope->accessibleSubconIds();

            if ($allowed === []) {
                return [];
            }

            if ($allowed !== null) {
                $builder->whereIn('id', $allowed);
            }
        }

        $out = [];

        foreach ($builder->get()->getResultArray() as $row) {
            $label = (string) ($row[$source['label']] ?? '');

            if (isset($source['prefix']) && ($row[$source['prefix']] ?? '') !== '') {
                $label = $row[$source['prefix']] . ' — ' . $label;
            }

            $out[(int) $row['id']] = $label;
        }

        unset($forField);

        return $out;
    }

    // --------------------------------------------------------------- ubah

    /**
     * Terapkan perubahan ke banyak baris sekaligus.
     *
     * @param  list<int|string>     $ids
     * @param  array<string, mixed> $changes
     * @return array{updated: int, unchanged: int, skipped: int, blocked: int, total: int, skipped_ids: list<int>, blocked_reasons: array<int, string>, changes: array<string, mixed>}
     *
     * @throws BusinessRuleException
     */
    public function apply(string $moduleKey, array $ids, array $changes, ?string $reason = null): array
    {
        $module = $this->requireModule($moduleKey);

        $this->assertPermitted($module);

        $ids = $this->normaliseIds($ids);

        if ($ids === []) {
            throw BusinessRuleException::ruleViolation('Tidak ada baris yang dipilih.');
        }

        if ($changes === []) {
            throw BusinessRuleException::ruleViolation('Tidak ada perubahan yang diminta.');
        }

        // Salah ketik nama kolom akan dibuang `Model::update()` tanpa bersuara,
        // dan hasilnya terbaca sebagai "berhasil tetapi tidak berubah".
        $unknown = $this->map->unknownFieldsFor($moduleKey);

        if ($unknown !== []) {
            throw BusinessRuleException::ruleViolation(
                'Konfigurasi ubah-massal modul ini tidak sahih.',
                ['module' => $moduleKey, 'unknown_fields' => $unknown],
            );
        }

        $changes = $this->validateChanges($module, $moduleKey, $changes);

        /** @var Model $model */
        $model = new $module['model']();
        $rows  = $this->loadRowsInScope($module, $model, $ids);

        $skippedIds = array_values(array_diff($ids, array_map(
            static fn (array $row): int => (int) $row[$model->primaryKey],
            $rows,
        )));

        // Baris yang sudah menggantungi dokumen lain tidak dipindah diam-diam.
        // Lihat `BulkEditMap::MAIN_PRODUCT_DETAIL_GUARD` untuk alasannya.
        $blocked = [];

        if ($this->touchesGuardedField($module, $changes)) {
            $blocked = $this->blockedRows($module, array_map(
                static fn (array $row): int => (int) $row[$model->primaryKey],
                $rows,
            ));

            if ($blocked !== []) {
                $rows = array_values(array_filter(
                    $rows,
                    static fn (array $row): bool => ! isset($blocked[(int) $row[$model->primaryKey]]),
                ));
            }
        }

        if ($rows === []) {
            return [
                'updated'         => 0,
                'unchanged'       => 0,
                'skipped'         => count($skippedIds),
                'blocked'         => count($blocked),
                'total'           => count($ids),
                'skipped_ids'     => $skippedIds,
                'blocked_reasons' => $blocked,
                'changes'         => $changes,
            ];
        }

        $repository = new BulkRepository($model, $this->logger, $module['label']);

        /** @var array{updated: int, unchanged: int} $counts */
        $counts = $repository->transaction(function () use ($model, $rows, $changes, $module, $reason): array {
            $updated   = 0;
            $unchanged = 0;

            foreach ($rows as $before) {
                $id    = (int) $before[$model->primaryKey];
                $after = array_merge($before, $changes);

                if ($this->audit->diff($before, $after) === []) {
                    $unchanged++;

                    continue;
                }

                $model->update($id, $changes);
                $updated++;

                $this->audit->record(
                    action: 'BULK_UPDATE',
                    entityType: $module['table'],
                    entityId: $id,
                    before: $before,
                    after: $after,
                    reason: $reason,
                    subconId: $this->subconOfRow($module, $before),
                );
            }

            return ['updated' => $updated, 'unchanged' => $unchanged];
        });

        if ($counts['updated'] > 0) {
            addLogHistory((int) $this->scope->userId(), 'BULK_UPDATE', $module['table']);
        }

        $this->logger->info('[BulkUpdate] ' . $moduleKey, [
            'user_id' => $this->scope->userId(),
            'fields'  => array_keys($changes),
            'updated' => $counts['updated'],
            'skipped' => count($skippedIds),
            'blocked' => count($blocked),
        ]);

        return [
            'updated'         => $counts['updated'],
            'unchanged'       => $counts['unchanged'],
            'skipped'         => count($skippedIds),
            'blocked'         => count($blocked),
            'total'           => count($ids),
            'skipped_ids'     => $skippedIds,
            'blocked_reasons' => $blocked,
            'changes'         => $changes,
        ];
    }

    // ------------------------------------------------------------- pivot

    /**
     * Hubungkan banyak baris kiri ke banyak company sekaligus.
     *
     * Pasangan yang sudah ada DILEWATI, bukan digagalkan: mengulang submit yang
     * sama harus aman. Itu juga yang membuat layar matriks dapat dipakai untuk
     * "tambahkan yang kurang" tanpa operator perlu tahu mana yang sudah ada.
     *
     * @param  list<int|string> $leftIds
     * @param  list<int|string> $rightIds
     * @return array{linked: int, existing: int, requested: int}
     *
     * @throws BusinessRuleException
     */
    public function link(string $pivotKey, array $leftIds, array $rightIds, ?string $reason = null): array
    {
        $pivot = $this->requirePivot($pivotKey);

        $this->assertPermitted($pivot);

        $leftIds  = $this->normaliseIds($leftIds);
        $rightIds = $this->normaliseIds($rightIds);

        if ($leftIds === [] || $rightIds === []) {
            throw BusinessRuleException::ruleViolation(
                sprintf('Pilih minimal satu %s dan satu %s.', $pivot['left']['label'], $pivot['right']['label']),
            );
        }

        $requested = count($leftIds) * count($rightIds);

        if ($requested > self::MAX_ROWS) {
            throw BusinessRuleException::ruleViolation(sprintf(
                'Kombinasi yang diminta %d baris, melebihi batas %d. Kerjakan bertahap.',
                $requested,
                self::MAX_ROWS,
            ));
        }

        // Sisi kanan selalu perusahaan: yang tidak boleh disentuh pengguna ini
        // tidak boleh menjadi tujuan penugasan.
        foreach ($rightIds as $rightId) {
            $this->scope->assertSubcon($rightId);
        }

        $this->assertSourceRowsExist($pivot['left']['source'], $leftIds, $pivot['left']['label']);
        $this->assertSourceRowsExist($pivot['right']['source'], $rightIds, $pivot['right']['label']);

        $existing = $this->existingPairs($pivot, $leftIds, $rightIds);

        /** @var Model $model */
        $model      = new $pivot['model']();
        $repository = new BulkRepository($model, $this->logger, $pivot['label']);
        $userId     = $this->scope->userId();

        $rows = [];

        foreach ($leftIds as $leftId) {
            foreach ($rightIds as $rightId) {
                if (isset($existing[$leftId . ':' . $rightId])) {
                    continue;
                }

                $row = $pivot['defaults'];
                $row[$pivot['left']['column']]  = $leftId;
                $row[$pivot['right']['column']] = $rightId;

                if ($userId !== null && in_array('created_by', $model->allowedFields, true)) {
                    $row['created_by'] = $userId;
                }

                $rows[] = $row;
            }
        }

        if ($rows === []) {
            return ['linked' => 0, 'existing' => count($existing), 'requested' => $requested];
        }

        $repository->transaction(function () use ($model, $rows, $pivot, $reason): void {
            $model->insertBatch($rows);

            foreach ($rows as $row) {
                $this->audit->record(
                    action: 'BULK_LINK',
                    entityType: $pivot['table'],
                    before: null,
                    after: $row,
                    reason: $reason,
                    subconId: (int) $row[$pivot['right']['column']],
                );
            }
        });

        addLogHistory((int) $userId, 'BULK_LINK', $pivot['table']);

        $this->logger->info('[BulkLink] ' . $pivot['table'], [
            'user_id'  => $userId,
            'linked'   => count($rows),
            'existing' => count($existing),
        ]);

        return ['linked' => count($rows), 'existing' => count($existing), 'requested' => $requested];
    }

    /**
     * Putuskan hubungan yang sudah ada.
     *
     * @param  list<int|string> $rowIds
     * @return array{removed: int, skipped: int, blocked: int, blocked_reasons: array<int, string>}
     *
     * @throws BusinessRuleException
     */
    public function unlink(string $pivotKey, array $rowIds): array
    {
        $pivot = $this->requirePivot($pivotKey);

        $this->assertPermitted($pivot);

        $rowIds = $this->normaliseIds($rowIds);

        if ($rowIds === []) {
            throw BusinessRuleException::ruleViolation('Tidak ada hubungan yang dipilih.');
        }

        /** @var Model $model */
        $model = new $pivot['model']();

        $builder = $this->db->table($pivot['table'])->whereIn($model->primaryKey, $rowIds);
        $this->scope->applySubconFilter($builder, $pivot['right']['column']);
        $rows = $builder->get()->getResultArray();

        // Penghapusan SELALU menyentuh dokumen yang menggantung padanya, jadi
        // penjaganya diperiksa tanpa syarat — berbeda dari `apply()`, yang hanya
        // memeriksanya ketika field yang dijaga ikut diubah.
        $blocked = $this->blockedRows($pivot, array_map(
            static fn (array $row): int => (int) $row[$model->primaryKey],
            $rows,
        ));

        if ($blocked !== []) {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => ! isset($blocked[(int) $row[$model->primaryKey]]),
            ));
        }

        if ($rows === []) {
            return [
                'removed'         => 0,
                'skipped'         => count($rowIds) - count($blocked),
                'blocked'         => count($blocked),
                'blocked_reasons' => $blocked,
            ];
        }

        $repository = new BulkRepository($model, $this->logger, $pivot['label']);

        $repository->transaction(function () use ($model, $rows, $pivot): void {
            foreach ($rows as $row) {
                $id = (int) $row[$model->primaryKey];
                $model->delete($id);

                $this->audit->record(
                    action: 'BULK_UNLINK',
                    entityType: $pivot['table'],
                    entityId: $id,
                    before: $row,
                    after: null,
                    subconId: (int) $row[$pivot['right']['column']],
                );
            }
        });

        addLogHistory((int) $this->scope->userId(), 'BULK_UNLINK', $pivot['table']);

        return [
            'removed'         => count($rows),
            'skipped'         => count($rowIds) - count($rows) - count($blocked),
            'blocked'         => count($blocked),
            'blocked_reasons' => $blocked,
        ];
    }

    /**
     * Pasangan yang sudah terhubung, untuk pratinjau layar matriks.
     *
     * @return array{left: array<int|string, string>, right: array<int|string, string>, existing: list<string>}
     */
    public function pivotCatalog(string $pivotKey): array
    {
        $pivot = $this->requirePivot($pivotKey);

        return [
            'left'     => $this->optionsFor($pivot['left']['source']),
            'right'    => $this->optionsFor($pivot['right']['source']),
            'existing' => array_keys($this->existingPairs($pivot, [], [])),
        ];
    }

    // -------------------------------------------------------------- privat

    /** @return array<string, mixed> */
    private function requireModule(string $key): array
    {
        $module = $this->map->module($key);

        if ($module === null) {
            throw BusinessRuleException::ruleViolation('Modul ubah-massal tidak dikenal.', ['module' => $key]);
        }

        return $module;
    }

    /** @return array<string, mixed> */
    private function requirePivot(string $key): array
    {
        $pivot = $this->map->pivot($key);

        if ($pivot === null) {
            throw BusinessRuleException::ruleViolation('Penghubung tidak dikenal.', ['pivot' => $key]);
        }

        return $pivot;
    }

    /** @param array<string, mixed> $entry */
    private function assertPermitted(array $entry): void
    {
        $permission = $this->map->permissionFor($entry);

        if (user_permission($permission)) {
            return;
        }

        $this->logger->warning('[BulkUpdate] izin ditolak', [
            'user_id'    => $this->scope->userId(),
            'permission' => $permission,
        ]);

        throw BusinessRuleException::ruleViolation('Anda tidak memiliki akses untuk perubahan massal ini.');
    }

    /**
     * @param  list<int|string> $ids
     * @return list<int>
     */
    private function normaliseIds(array $ids): array
    {
        $out = [];

        foreach ($ids as $id) {
            if (is_numeric($id) && (int) $id > 0) {
                $out[(int) $id] = true;
            }
        }

        $out = array_keys($out);

        if (count($out) > self::MAX_ROWS) {
            throw BusinessRuleException::ruleViolation(sprintf(
                'Terpilih %d baris, melebihi batas %d sekali proses. Persempit penyaringnya lalu ulangi.',
                count($out),
                self::MAX_ROWS,
            ));
        }

        return $out;
    }

    /**
     * Terjemahkan dan periksa nilai yang diminta.
     *
     * @param  array<string, mixed> $module
     * @param  array<string, mixed> $changes
     * @return array<string, mixed>
     */
    private function validateChanges(array $module, string $moduleKey, array $changes): array
    {
        $allowed = $this->map->fieldsFor($moduleKey, $this->scope->canSeeAllSubcons());
        $out     = [];

        foreach ($changes as $name => $value) {
            if (! isset($allowed[$name])) {
                // Dibedakan supaya pesannya berguna: field yang memang tidak
                // ada, versus field yang ada tetapi bukan hak pengguna ini.
                $reason = isset($module['fields'][$name])
                    ? 'Anda tidak berhak mengubah kolom lintas perusahaan.'
                    : 'Kolom tidak dapat diubah massal.';

                throw BusinessRuleException::ruleViolation($reason, ['field' => $name]);
            }

            $out[$name] = $this->castValue($allowed[$name], $name, $value);
        }

        return $out;
    }

    /** @param array<string, mixed> $field */
    private function castValue(array $field, string $name, mixed $value): mixed
    {
        $value    = is_string($value) ? trim($value) : $value;
        $nullable = (bool) ($field['nullable'] ?? false);

        if ($value === null || $value === '') {
            if (! $nullable) {
                throw BusinessRuleException::ruleViolation(
                    sprintf('%s wajib diisi.', $field['label']),
                    ['field' => $name],
                );
            }

            return null;
        }

        return match ($field['type']) {
            'select' => $this->castSelect($field, $name, $value),
            'enum'   => $this->castEnum($field, $name, (string) $value),
            'date'   => $this->castDate($field, $name, (string) $value),
            default  => (string) $value,
        };
    }

    /** @param array<string, mixed> $field */
    private function castSelect(array $field, string $name, mixed $value): int
    {
        $id     = (int) $value;
        $source = $this->map->sources[$field['source']] ?? null;

        if ($source === null || ! $this->db->tableExists($source['table'])) {
            throw BusinessRuleException::ruleViolation('Sumber pilihan tidak tersedia.', ['field' => $name]);
        }

        // Perusahaan tujuan diperiksa lebih dulu, dan dengan pesan yang sama
        // dengan penolakan akses lain — supaya keberadaan perusahaan yang tidak
        // boleh disentuh tidak dapat diintip lewat pesan galat.
        if ($field['source'] === 'subcons') {
            $this->scope->assertSubcon($id);
        }

        $builder = $this->db->table($source['table'])->where('id', $id);

        if (($source['softDelete'] ?? false) && $this->db->fieldExists('deleted_at', $source['table'])) {
            $builder->where('deleted_at', null);
        }

        if ($builder->countAllResults() === 0) {
            throw BusinessRuleException::ruleViolation(
                sprintf('%s yang dipilih tidak ditemukan atau sudah nonaktif.', $field['label']),
                ['field' => $name],
            );
        }

        return $id;
    }

    /** @param array<string, mixed> $field */
    private function castEnum(array $field, string $name, string $value): mixed
    {
        if (! array_key_exists($value, $field['options'])) {
            throw BusinessRuleException::ruleViolation(
                sprintf('Nilai %s tidak sah.', $field['label']),
                ['field' => $name],
            );
        }

        // `products.is_active` adalah boolean PostgreSQL; mengirim '1' ke sana
        // ditolak driver, bukan diubah diam-diam.
        return ($field['cast'] ?? null) === 'bool' ? (bool) (int) $value : $value;
    }

    /** @param array<string, mixed> $field */
    private function castDate(array $field, string $name, string $value): string
    {
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            throw BusinessRuleException::ruleViolation(
                sprintf('%s harus berformat YYYY-MM-DD.', $field['label']),
                ['field' => $name],
            );
        }

        return $value;
    }

    /**
     * Muat baris yang benar-benar boleh disentuh pengguna ini.
     *
     * @param  array<string, mixed> $module
     * @param  list<int>            $ids
     * @return list<array<string, mixed>>
     */
    private function loadRowsInScope(array $module, Model $model, array $ids): array
    {
        $builder = $this->db->table($module['table'])->whereIn($model->primaryKey, $ids);

        if ($module['scopeColumn'] !== null) {
            $this->scope->applySubconFilter($builder, $module['scopeColumn']);
        }

        if ($this->db->fieldExists('deleted_at', $module['table'])) {
            $builder->where($module['table'] . '.deleted_at', null);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Adakah field yang dijaga ikut diubah?
     *
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $changes
     */
    private function touchesGuardedField(array $entry, array $changes): bool
    {
        $guarded = $entry['guarded']['fields'] ?? [];

        return array_intersect(array_keys($changes), $guarded) !== [];
    }

    /**
     * Baris yang tidak boleh disentuh karena masih menggantungi dokumen lain.
     *
     * Dijawab dengan SATU query per tabel penggantung, bukan satu per baris:
     * ubah-massal seribu baris tidak boleh berubah menjadi lima ribu query.
     *
     * @param  array<string, mixed> $entry
     * @param  list<int>            $ids
     * @return array<int, string>   id => sebab yang dapat dibaca
     */
    private function blockedRows(array $entry, array $ids): array
    {
        $dependents = $entry['guarded']['dependents'] ?? [];

        if ($dependents === [] || $ids === []) {
            return [];
        }

        $blocked = [];

        foreach ($dependents as $dependent) {
            if (! $this->db->tableExists($dependent['table'])) {
                continue;
            }

            $rows = $this->db->table($dependent['table'])
                ->select($dependent['column'])
                ->whereIn($dependent['column'], $ids)
                ->groupBy($dependent['column'])
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $id = (int) $row[$dependent['column']];

                // Sebab pertama yang ditemukan sudah cukup untuk dibaca operator;
                // mendaftar seluruhnya hanya memperpanjang pesan tanpa menambah
                // keputusan yang dapat diambil.
                $blocked[$id] ??= $dependent['label'];
            }
        }

        return $blocked;
    }

    /**
     * @param array<string, mixed> $module
     * @param array<string, mixed> $row
     */
    private function subconOfRow(array $module, array $row): ?int
    {
        if ($module['scopeColumn'] === null) {
            return null;
        }

        $value = $row[$module['scopeColumn']] ?? null;

        return $value === null ? null : (int) $value;
    }

    /**
     * Pasangan yang sudah ada, dikunci `"left:right"`.
     *
     * Daftar kosong pada kedua sisi berarti "seluruhnya" — dipakai layar matriks
     * untuk menandai kotak yang sudah terisi.
     *
     * @param  array<string, mixed> $pivot
     * @param  list<int>            $leftIds
     * @param  list<int>            $rightIds
     * @return array<string, true>
     */
    private function existingPairs(array $pivot, array $leftIds, array $rightIds): array
    {
        $left  = $pivot['left']['column'];
        $right = $pivot['right']['column'];

        $builder = $this->db->table($pivot['table'])->select($left . ', ' . $right);

        if ($leftIds !== []) {
            $builder->whereIn($left, $leftIds);
        }

        if ($rightIds !== []) {
            $builder->whereIn($right, $rightIds);
        }

        $this->scope->applySubconFilter($builder, $right);

        $out = [];

        foreach ($builder->get()->getResultArray() as $row) {
            $out[(int) $row[$left] . ':' . (int) $row[$right]] = true;
        }

        return $out;
    }

    /**
     * @param list<int> $ids
     *
     * @throws BusinessRuleException
     */
    private function assertSourceRowsExist(string $sourceKey, array $ids, string $label): void
    {
        $source = $this->map->sources[$sourceKey] ?? null;

        if ($source === null) {
            throw BusinessRuleException::ruleViolation('Sumber pilihan tidak tersedia.', ['source' => $sourceKey]);
        }

        $builder = $this->db->table($source['table'])->whereIn('id', $ids);

        if (($source['softDelete'] ?? false) && $this->db->fieldExists('deleted_at', $source['table'])) {
            $builder->where('deleted_at', null);
        }

        if ($builder->countAllResults() !== count($ids)) {
            throw BusinessRuleException::ruleViolation(
                sprintf('Sebagian %s yang dipilih tidak ditemukan atau sudah nonaktif.', $label),
                ['source' => $sourceKey],
            );
        }
    }
}
