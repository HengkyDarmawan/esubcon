<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Jejak audit dengan nilai sebelum dan sesudah
 * (AUDIT_AND_REFACTOR.md §69, §125).
 *
 * Jejak yang ada hanya mencatat `user_id | action | table`. Ketika ada selisih,
 * pertanyaannya selalu lebih spesifik daripada itu:
 *
 *     "Siapa mengubah DLVMT000004, dari berapa menjadi berapa, dan kenapa?"
 *
 * Kelas ini mencatat dokumen mana, nilai sebelum dan sesudah, kolom apa saja
 * yang berubah, serta alasannya bila ada.
 *
 * **Dua hal yang sengaja dijaga:**
 *
 * 1. **Rahasia tidak ikut tercatat** (§125). Kolom seperti `password` disaring
 *    sebelum apa pun disimpan — jejak audit adalah tempat yang paling lama
 *    hidup dan paling banyak dibaca, jadi justru di sinilah kebocoran paling
 *    mahal.
 * 2. **Kegagalan mencatat tidak menggagalkan pekerjaan.** Audit yang membuat
 *    transaksi bisnis gagal akan mendorong orang mematikannya. Kegagalannya
 *    dicatat ke log teknis, dan prosesnya lanjut.
 */
final class AuditService
{
    /** Kolom yang tidak pernah ikut tercatat (§125). */
    private const REDACTED = [
        'password', 'password_hash', 'password_confirm', 'token', 'remember_token',
        'api_key', 'secret', 'session_id',
    ];

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Catat satu perubahan.
     *
     * `$before` dan `$after` boleh null: `null -> array` berarti pembuatan,
     * `array -> null` berarti penghapusan.
     *
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    public function record(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        ?string $documentCode = null,
        ?int $userId = null,
        ?int $subconId = null,
    ): void {
        try {
            $before = $before === null ? null : $this->redact($before);
            $after  = $after === null ? null : $this->redact($after);

            $this->db->table('audit_logs')->insert([
                'user_id'        => $userId ?? $this->currentUserId(),
                'subcon_id'      => $subconId,
                'action'         => strtoupper($action),
                'entity_type'    => $entityType,
                'entity_id'      => $entityId,
                'document_code'  => $documentCode,
                'before_data'    => $before === null ? null : $this->encode($before),
                'after_data'     => $after === null ? null : $this->encode($after),
                'changed_fields' => $this->encode($this->diff($before, $after)),
                'reason'         => $reason,
                'ip_address'     => $this->currentIp(),
                'user_agent'     => $this->currentUserAgent(),
                'created_at'     => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // §107: kegagalan mencatat tidak boleh menggagalkan pekerjaan.
            $this->logger->error('[Audit] gagal mencatat jejak audit: ' . $e->getMessage(), [
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
            ]);
        }
    }

    /**
     * Catat perubahan pada sebuah dokumen bisnis, lengkap dengan nomornya.
     *
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     */
    public function recordDocument(
        string $action,
        DocumentType $type,
        int $documentId,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
    ): void {
        $this->record(
            action: $action,
            entityType: $type->value,
            entityId: $documentId,
            before: $before,
            after: $after,
            reason: $reason,
            documentCode: $this->documentCode($type, $documentId),
        );
    }

    /**
     * Riwayat satu dokumen, terbaru lebih dulu (§69).
     *
     * @return list<array<string, mixed>>
     */
    public function historyFor(string $entityType, int $entityId, int $limit = 100): array
    {
        $rows = $this->db->table('audit_logs')
            ->select('id, user_id, action, document_code, before_data, after_data, changed_fields, reason, ip_address, created_at')
            ->where('entity_type', $entityType)
            ->where('entity_id', $entityId)
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();

        return array_map(static function (array $row): array {
            foreach (['before_data', 'after_data', 'changed_fields'] as $key) {
                $row[$key] = $row[$key] === null ? null : json_decode((string) $row[$key], true);
            }

            return $row;
        }, $rows);
    }

    /**
     * Telusuri jejak audit dengan penyaringan (§69).
     *
     * `historyFor()` menjawab "apa yang pernah terjadi pada dokumen INI", dan
     * itu satu-satunya cara membacanya sampai sekarang. Pertanyaan yang justru
     * paling sering diajukan tidak dapat dijawab sama sekali: "siapa yang
     * mengubah harga bulan lalu?", "persetujuan apa saja yang diberikan pekan
     * ini?" — keduanya menuntut penelusuran, bukan pencarian satu dokumen yang
     * nomornya sudah diketahui lebih dulu.
     *
     * Jejak yang tersimpan tetapi tidak dapat ditelusuri hanya memberi rasa
     * aman. §69 mencantumkan daftar perubahan yang wajib diaudit justru supaya
     * daftar itu dapat dibaca kembali.
     *
     * @param array{action?:string, entity_type?:string, document_code?:string,
     *              user_id?:int, date_from?:string, date_to?:string} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function search(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $builder = $this->db->table('audit_logs a')
            ->select('a.id, a.user_id, a.subcon_id, a.action, a.entity_type, a.entity_id,
                      a.document_code, a.changed_fields, a.reason, a.created_at,
                      u.username AS user_name, s.name AS subcon_name')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->join('subcons s', 's.id = a.subcon_id', 'left');

        $this->applyFilters($builder, $filters);

        // Dihitung dari builder yang SAMA, sebelum limit dipasang — kalau tidak,
        // jumlahnya menggambarkan penyaringan yang berbeda dari barisnya.
        $total = $builder->countAllResults(false);

        $rows = $builder
            ->orderBy('a.id', 'DESC')
            ->limit($limit, $offset)
            ->get()->getResultArray();

        foreach ($rows as &$row) {
            $row['changed_fields'] = $row['changed_fields'] === null
                ? null
                : json_decode((string) $row['changed_fields'], true);
        }

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * Satu baris jejak audit beserta potret lengkapnya.
     *
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $row = $this->db->table('audit_logs a')
            ->select('a.*, u.username AS user_name, s.name AS subcon_name')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->join('subcons s', 's.id = a.subcon_id', 'left')
            ->where('a.id', $id)
            ->get()->getFirstRow('array');

        if ($row === null) {
            return null;
        }

        foreach (['before_data', 'after_data', 'changed_fields'] as $key) {
            $row[$key] = $row[$key] === null ? null : json_decode((string) $row[$key], true);
        }

        return $row;
    }

    /**
     * Nilai yang benar-benar ada di jejaknya, untuk mengisi penyaring.
     *
     * Diambil dari data, bukan dari daftar tetap: aksi baru muncul seiring
     * modul baru, dan penyaring yang menawarkan pilihan yang tidak pernah ada
     * membuat orang mengira jejaknya kosong (§149).
     *
     * @return array{actions: list<string>, entity_types: list<string>}
     */
    public function filterOptions(): array
    {
        $pluck = function (string $column): array {
            $rows = $this->db->table('audit_logs')
                ->select($column)
                ->distinct()
                ->orderBy($column, 'ASC')
                ->get()->getResultArray();

            return array_values(array_filter(array_column($rows, $column)));
        };

        return [
            'actions'      => $pluck('action'),
            'entity_types' => $pluck('entity_type'),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters(\CodeIgniter\Database\BaseBuilder $builder, array $filters): void
    {
        if (! empty($filters['action'])) {
            $builder->where('a.action', $filters['action']);
        }

        if (! empty($filters['entity_type'])) {
            $builder->where('a.entity_type', $filters['entity_type']);
        }

        if (! empty($filters['document_code'])) {
            $builder->like('a.document_code', $filters['document_code']);
        }

        if (! empty($filters['user_id'])) {
            $builder->where('a.user_id', (int) $filters['user_id']);
        }

        if (! empty($filters['date_from'])) {
            $builder->where('a.created_at >=', $filters['date_from'] . ' 00:00:00');
        }

        if (! empty($filters['date_to'])) {
            // Sampai AKHIR hari itu. Tanpa jamnya, "sampai 30 Agustus" akan
            // memotong seluruh kejadian pada tanggal tersebut.
            $builder->where('a.created_at <=', $filters['date_to'] . ' 23:59:59');
        }
    }

    /**
     * Kolom yang benar-benar berubah, beserta nilai lama dan barunya.
     *
     * Menyimpan ini terpisah membuat jejaknya dapat dibaca sekilas — tanpa
     * membandingkan dua dokumen JSON secara manual, yang justru membuat orang
     * berhenti membacanya.
     *
     * @param array<string, mixed>|null $before
     * @param array<string, mixed>|null $after
     *
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public function diff(?array $before, ?array $after): array
    {
        if ($before === null || $after === null) {
            return [];
        }

        $changed = [];

        foreach (array_keys($before + $after) as $key) {
            $old = $before[$key] ?? null;
            $new = $after[$key] ?? null;

            // Perbandingan longgar disengaja: '10' dan 10 berasal dari kolom
            // yang sama dan bukan perubahan yang berarti bagi pembaca.
            if ((string) $this->scalar($old) === (string) $this->scalar($new)) {
                continue;
            }

            $changed[$key] = ['from' => $old, 'to' => $new];
        }

        return $changed;
    }

    // ---------------------------------------------------------------- privat

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED, true)) {
                $data[$key] = '[disunting]';
            }
        }

        return $data;
    }

    private function encode(array $data): ?string
    {
        if ($data === []) {
            return null;
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);

        return $json === false ? null : $json;
    }

    private function scalar(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value)) {
            return (string) json_encode($value);
        }

        return (string) $value;
    }

    private function documentCode(DocumentType $type, int $id): ?string
    {
        $column = $type->codeColumn();

        if ($column === null) {
            return null;
        }

        $row = $this->db->table($type->table())
            ->select($column)
            ->where('id', $id)
            ->get()->getFirstRow('array');

        $value = $row[$column] ?? null;

        return $value === null || $value === '' ? null : (string) $value;
    }

    private function currentUserId(): ?int
    {
        if (! function_exists('session')) {
            return null;
        }

        $id = session()->get('user_id');

        return $id === null ? null : (int) $id;
    }

    private function currentIp(): ?string
    {
        try {
            return \Config\Services::request()->getIPAddress();
        } catch (\Throwable) {
            return null;
        }
    }

    private function currentUserAgent(): ?string
    {
        try {
            return (string) \Config\Services::request()->getUserAgent();
        } catch (\Throwable) {
            return null;
        }
    }
}
