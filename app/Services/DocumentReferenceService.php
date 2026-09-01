<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Penelusuran dokumen ke hulu dan hilir
 * (AUDIT_AND_REFACTOR.md §63, §64, §65, §92, §110).
 *
 * §64 melarang menggantungkan penelusuran pada satu kolom `reference_code`,
 * karena satu dokumen dapat lahir dari beberapa dokumen sekaligus. Pada data
 * yang ada, akibatnya sudah terlihat: ketika sumbernya lebih dari satu, kolom
 * tunggal itu **di-NULL-kan**, sehingga justru dokumen gabungan — yang paling
 * perlu ditelusuri — kehilangan seluruh referensinya.
 *
 * Kelas ini membaca dan menulis `document_references`, dan menyusun rantai
 * yang diminta §65:
 *
 *     SCH-001
 *       -> MRQ-005
 *       -> MPO-001 ┐
 *          MPO-002 ┼── MSJ-025
 *          MPO-005 ┘
 *                       -> MGR-018 -> PRO-030 -> QC -> FSJ-010 -> FGR-008
 *
 * Yang ditampilkan adalah NOMOR dokumennya, bukan id internal (§110).
 */
final class DocumentReferenceService
{
    /** Batas kedalaman penelusuran, penjaga terhadap rantai yang tak terduga. */
    private const MAX_DEPTH = 12;

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Catat bahwa `$target` terbit karena `$source`.
     *
     * Idempotent: memanggilnya dua kali untuk relasi yang sama tidak
     * menghasilkan baris kembar — penting karena beberapa dokumen dihitung
     * ulang (regenerate PO material, misalnya).
     */
    public function link(
        DocumentType $sourceType,
        int $sourceId,
        DocumentType $targetType,
        int $targetId,
        string $relationType = 'derived_from',
        ?string $note = null,
        ?int $actorId = null,
    ): void {
        if ($sourceType === $targetType && $sourceId === $targetId) {
            return;
        }

        $this->db->query(
            'INSERT INTO document_references
                 (source_document_type, source_document_id, source_document_code,
                  target_document_type, target_document_id, target_document_code,
                  relation_type, note, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
             ON CONFLICT DO NOTHING',
            [
                $sourceType->value,
                $sourceId,
                $this->codeOf($sourceType, $sourceId),
                $targetType->value,
                $targetId,
                $this->codeOf($targetType, $targetId),
                $relationType,
                $note,
                $actorId,
            ],
        );
    }

    /**
     * Dokumen hulu — yang menjadi sebab terbitnya dokumen ini (§92).
     *
     * @return list<array{type:DocumentType, id:int, code:string|null, relation:string}>
     */
    public function sourcesOf(DocumentType $type, int $id): array
    {
        return $this->neighbours($type, $id, 'target', 'source');
    }

    /**
     * Dokumen hilir — yang terbit karena dokumen ini.
     *
     * @return list<array{type:DocumentType, id:int, code:string|null, relation:string}>
     */
    public function targetsOf(DocumentType $type, int $id): array
    {
        return $this->neighbours($type, $id, 'source', 'target');
    }

    /**
     * Seluruh rantai di sekitar satu dokumen (§65).
     *
     * Ditelusuri ke DUA arah, karena pertanyaan operator bisa berupa "dokumen
     * ini berasal dari mana?" maupun "apa saja yang lahir dari dokumen ini?".
     *
     * @return array{
     *     root: array{type:string, label:string, id:int, code:string|null},
     *     upstream: list<array<string, mixed>>,
     *     downstream: list<array<string, mixed>>
     * }
     */
    public function trace(DocumentType $type, int $id): array
    {
        return [
            'root' => [
                'type'  => $type->value,
                'label' => $type->label(),
                'id'    => $id,
                'code'  => $this->codeOf($type, $id),
            ],
            'upstream'   => $this->walk($type, $id, 'up'),
            'downstream' => $this->walk($type, $id, 'down'),
        ];
    }

    // ---------------------------------------------------------------- privat

    /**
     * Telusuri satu arah, sambil menandai yang sudah dikunjungi.
     *
     * Penanda kunjungan bukan kehati-hatian berlebihan: rantai dokumen di sini
     * memang dapat bercabang dan bertemu kembali (beberapa PO menuju satu surat
     * jalan), sehingga tanpa itu satu dokumen akan muncul berkali-kali — atau
     * penelusurannya tidak berhenti.
     *
     * @return list<array<string, mixed>>
     */
    private function walk(DocumentType $type, int $id, string $direction, int $depth = 1, array &$seen = []): array
    {
        if ($depth > self::MAX_DEPTH) {
            $this->logger->warning('[DocRef] Penelusuran dihentikan pada kedalaman maksimum.', [
                'type' => $type->value, 'id' => $id, 'direction' => $direction,
            ]);

            return [];
        }

        $neighbours = $direction === 'up'
            ? $this->sourcesOf($type, $id)
            : $this->targetsOf($type, $id);

        $out = [];

        foreach ($neighbours as $neighbour) {
            $key = $neighbour['type']->value . '#' . $neighbour['id'];

            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $out[] = [
                'type'     => $neighbour['type']->value,
                'label'    => $neighbour['type']->label(),
                'id'       => $neighbour['id'],
                'code'     => $neighbour['code'],
                'relation' => $neighbour['relation'],
                'depth'    => $depth,
                'children' => $this->walk($neighbour['type'], $neighbour['id'], $direction, $depth + 1, $seen),
            ];
        }

        return $out;
    }

    /**
     * @return list<array{type:DocumentType, id:int, code:string|null, relation:string}>
     */
    private function neighbours(DocumentType $type, int $id, string $whereSide, string $selectSide): array
    {
        $rows = $this->db->table('document_references')
            ->select("{$selectSide}_document_type AS t, {$selectSide}_document_id AS i, {$selectSide}_document_code AS c, relation_type")
            ->where("{$whereSide}_document_type", $type->value)
            ->where("{$whereSide}_document_id", $id)
            ->orderBy("{$selectSide}_document_code", 'ASC')
            ->get()->getResultArray();

        $out = [];

        foreach ($rows as $row) {
            $neighbourType = DocumentType::tryFrom($row['t']);

            if ($neighbourType === null) {
                // Jenis yang tidak dikenal berarti data lebih tua daripada kode.
                // Dilewati dan dicatat, bukan membuat penelusuran gagal.
                $this->logger->warning('[DocRef] Jenis dokumen tidak dikenal pada relasi.', ['type' => $row['t']]);

                continue;
            }

            $out[] = [
                'type'     => $neighbourType,
                'id'       => (int) $row['i'],
                // Kode terkini bila dokumennya masih ada; kalau tidak, snapshot
                // yang tersimpan (§90) — sehingga riwayat tetap terbaca.
                'code'     => $this->codeOf($neighbourType, (int) $row['i']) ?? $row['c'],
                'relation' => $row['relation_type'],
            ];
        }

        return $out;
    }

    private function codeOf(DocumentType $type, int $id): ?string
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
}
