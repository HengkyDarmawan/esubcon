<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Sidik jari PDF final (AUDIT_AND_REFACTOR.md §67, §90, §124).
 *
 * §67 meminta dua hal yang belum ada. Yang pertama: catatan bahwa sebuah PDF
 * pernah diterbitkan — kapan, oleh siapa, dari dokumen mana. Yang kedua, dan
 * lebih penting: **sidik jari SHA-256, supaya perubahan berkas dapat
 * dideteksi**.
 *
 * Ketujuh generator PDF memang sudah menolak menimpa berkas yang ada. Tetapi
 * "tidak ditimpa oleh aplikasi" bukan hal yang sama dengan "tidak berubah":
 * berkas di disk dapat diganti dari luar, dan tanpa sidik jari tidak ada satu
 * pun cara mengetahuinya.
 *
 * Pada dokumen yang dipakai untuk settlement (§27, §82), PDF yang diam-diam
 * diganti akan terlihat sah — dan satu-satunya pembandingnya adalah ingatan
 * orang.
 *
 * Catatannya append-only: penerbitan ulang menambah revisi, tidak menimpa
 * baris. Dengan begitu sidik jari yang lama tetap ada, sehingga perubahannya
 * dapat **ditelusuri**, bukan sekadar terdeteksi.
 */
final class DocumentPdfService
{
    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Catat sebuah PDF yang baru diterbitkan (§67).
     *
     * Idempotent terhadap ISINYA: bila berkas dengan sidik jari yang sama sudah
     * tercatat untuk dokumen dan jenis yang sama, tidak ada baris baru —
     * menerbitkan ulang PDF yang identik bukan sebuah revisi.
     *
     * @return int id catatan, atau id catatan yang sudah ada
     */
    public function record(
        DocumentType $type,
        int $documentId,
        string $pdfKind,
        string $filePath,
        ?int $actorId = null,
    ): int {
        if (! is_file($filePath)) {
            throw BusinessRuleException::ruleViolation(
                rule: "Berkas PDF tidak ditemukan: {$filePath}",
                context: ['file_path' => $filePath],
            );
        }

        $hash = hash_file('sha256', $filePath);

        if ($hash === false) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Sidik jari PDF gagal dihitung, sehingga keasliannya tidak dapat dijamin.',
                context: ['file_path' => $filePath],
            );
        }

        $existing = $this->db->table('document_pdfs')
            ->select('id')
            ->where('document_type', $type->value)
            ->where('document_id', $documentId)
            ->where('pdf_kind', $pdfKind)
            ->where('sha256', $hash)
            ->get()->getFirstRow('array');

        if ($existing !== null) {
            return (int) $existing['id'];
        }

        $revision = $this->nextRevision($type, $documentId, $pdfKind);

        $this->db->table('document_pdfs')->insert([
            'document_type' => $type->value,
            'document_id'   => $documentId,
            'document_code' => $this->documentCode($type, $documentId),
            'pdf_kind'      => $pdfKind,
            // Disimpan relatif terhadap akar penyimpanan agar catatan tetap berlaku
            // meski aplikasi dipindah direktori.
            'file_path'     => $this->relativePath($filePath),
            'file_size'     => filesize($filePath) ?: null,
            'sha256'        => $hash,
            'revision'      => $revision,
            'generated_by'  => $actorId ?? $this->currentUserId(),
            'generated_at'  => date('Y-m-d H:i:s'),
        ]);

        $id = (int) $this->db->insertID();

        // §69: penerbitan dokumen final termasuk kejadian yang perlu terlacak.
        ServiceFactory::auditService()->record(
            action: $revision === 1 ? 'PDF_GENERATED' : 'PDF_REGENERATED',
            entityType: 'document_pdf',
            entityId: $id,
            after: ['pdf_kind' => $pdfKind, 'sha256' => $hash, 'revision' => $revision],
            documentCode: $this->documentCode($type, $documentId),
        );

        return $id;
    }

    /**
     * Periksa apakah berkas masih sama dengan yang tercatat (§67, §124).
     *
     * @return array{status:string, expected:string, actual:string|null, file_path:string}
     */
    public function verify(int $recordId): array
    {
        $row = $this->db->table('document_pdfs')->where('id', $recordId)->get()->getFirstRow('array');

        if ($row === null) {
            throw BusinessRuleException::ruleViolation(
                rule: "Catatan PDF #{$recordId} tidak ditemukan.",
                context: ['id' => $recordId],
            );
        }

        return $this->verifyRow($row);
    }

    /**
     * Periksa seluruh PDF tercatat (§124: `documents:verify-hash`).
     *
     * @return list<array<string, mixed>>
     */
    public function verifyAll(): array
    {
        $rows = $this->db->table('document_pdfs')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        return array_map(fn (array $row): array => array_merge(
            [
                'id'            => (int) $row['id'],
                'document_code' => $row['document_code'],
                'pdf_kind'      => $row['pdf_kind'],
                'revision'      => (int) $row['revision'],
                'generated_at'  => $row['generated_at'],
            ],
            $this->verifyRow($row),
        ), $rows);
    }

    /**
     * Riwayat penerbitan sebuah dokumen (§67).
     *
     * @return list<array<string, mixed>>
     */
    public function historyFor(DocumentType $type, int $documentId): array
    {
        return $this->db->table('document_pdfs')
            ->select('id, pdf_kind, revision, sha256, file_size, generated_by, generated_at')
            ->where('document_type', $type->value)
            ->where('document_id', $documentId)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();
    }

    // ---------------------------------------------------------------- privat

    /**
     * @param array<string, mixed> $row
     *
     * @return array{status:string, expected:string, actual:string|null, file_path:string}
     */
    private function verifyRow(array $row): array
    {
        // Dicari di akar penyimpanan sekarang, lalu di akar lama. Dokumen yang
        // terbit sebelum port 34 tercatat dengan jalur relatif yang sama tetapi
        // berada di bawah `public/` — catatannya tetap harus dapat diperiksa
        // (§89: jangan menganggap data lama sudah punya referensi yang baru).
        $path = config('DocumentStorage')->locate((string) $row['file_path']);

        if ($path === null) {
            // Berkas yang hilang bukan hal yang sama dengan berkas yang
            // berubah — keduanya dibedakan supaya penanganannya juga berbeda.
            return [
                'status'    => 'MISSING',
                'expected'  => (string) $row['sha256'],
                'actual'    => null,
                'file_path' => (string) $row['file_path'],
            ];
        }

        $actual = hash_file('sha256', $path);

        return [
            'status'    => $actual === $row['sha256'] ? 'OK' : 'MODIFIED',
            'expected'  => (string) $row['sha256'],
            'actual'    => $actual === false ? null : $actual,
            'file_path' => (string) $row['file_path'],
        ];
    }

    private function nextRevision(DocumentType $type, int $documentId, string $pdfKind): int
    {
        $row = $this->db->table('document_pdfs')
            ->selectMax('revision', 'max_revision')
            ->where('document_type', $type->value)
            ->where('document_id', $documentId)
            ->where('pdf_kind', $pdfKind)
            ->get()->getFirstRow('array');

        return (int) ($row['max_revision'] ?? 0) + 1;
    }

    private function relativePath(string $absolutePath): string
    {
        return config('DocumentStorage')->relativePath($absolutePath);
    }

    private function documentCode(DocumentType $type, int $documentId): ?string
    {
        $column = $type->codeColumn();

        if ($column === null) {
            return null;
        }

        $row = $this->db->table($type->table())
            ->select($column)
            ->where('id', $documentId)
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
}
