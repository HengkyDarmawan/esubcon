<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\NotFoundException;
use CodeIgniter\Database\BaseConnection;
use Config\DocumentCodes;
use Psr\Log\LoggerInterface;

/**
 * Satu-satunya penghasil nomor dokumen
 * (AUDIT_AND_REFACTOR.md §62, §72 — temuan audit H-01).
 *
 * Enam model sebelumnya menomori dokumennya sendiri dengan salah satu dari dua
 * pola yang sama-sama tidak aman terhadap request bersamaan:
 *
 *     $last = $this->orderBy('id', 'DESC')->first();        // DLVMT, DLVFG, RTR, PO
 *     $number = (int) substr($last['code'], 5) + 1;
 *
 *     $count = $this->where('DATE(created_at)', $today)     // MO, MR
 *                   ->countAllResults();
 *     $number = $count + 1;
 *
 * Pola pertama membuat dua request bersamaan membaca baris terakhir yang sama
 * lalu menghasilkan nomor kembar. Pola kedua lebih buruk: menghapus satu
 * dokumen membuat nomornya TERPAKAI ULANG oleh dokumen berikutnya.
 *
 * Penggantinya satu pernyataan atomik:
 *
 *     INSERT ... ON CONFLICT (doc_type, period)
 *     DO UPDATE SET last_number = last_number + 1
 *     RETURNING last_number
 *
 * PostgreSQL mengunci baris penghitung selama operasi itu, sehingga dua request
 * bersamaan dijamin menerima nomor berbeda — tanpa perlu mengunci tabel dokumen.
 *
 * Kelas ini sengaja TIDAK memakai `Result` seperti service lain: pemanggilnya
 * adalah callback `beforeInsert` di model, yang tidak dapat menangani Result
 * dan harus gagal keras bila nomor tidak dapat dihasilkan (§62).
 */
final class DocumentCodeService
{
    private readonly DocumentCodes $config;

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?DocumentCodes $config = null,
        ?BaseConnection $db = null,
    ) {
        $this->config = $config ?? config(DocumentCodes::class);
        $this->db     = $db ?? db_connect();
    }

    /**
     * Nomor dokumen berikutnya untuk sebuah jenis.
     *
     * @param string      $type   kunci di `Config\DocumentCodes::$types`
     * @param string|null $onDate tanggal acuan periode (Y-m-d); default hari ini
     *
     * @throws NotFoundException     jenis dokumen tidak terdaftar
     * @throws BusinessRuleException penghitung gagal dinaikkan
     */
    public function next(string $type, ?string $onDate = null): string
    {
        $definition = $this->definition($type);
        $period     = $this->periodFor($definition, $onDate);
        $number     = $this->increment($type, $period);

        return $this->format($definition, $period, $number);
    }

    /**
     * Nomor terakhir yang sudah dikeluarkan, tanpa menaikkannya.
     * Dipakai untuk pemeriksaan dan pelaporan, bukan untuk menomori dokumen.
     */
    public function peek(string $type, ?string $onDate = null): int
    {
        $definition = $this->definition($type);
        $period     = $this->periodFor($definition, $onDate);

        $row = $this->db->table('document_counters')
            ->select('last_number')
            ->where('doc_type', $type)
            ->where('period', $period)
            ->get()
            ->getFirstRow('array');

        return $row === null ? 0 : (int) $row['last_number'];
    }

    /**
     * @return array{prefix: string, period: string|null, padding: int, separator: string}
     *
     * @throws NotFoundException
     */
    public function definition(string $type): array
    {
        if (! isset($this->config->types[$type])) {
            throw NotFoundException::forEntity(
                entity: 'Document code type',
                id: $type,
            );
        }

        return $this->config->types[$type];
    }

    /**
     * @param array{prefix: string, period: string|null, padding: int, separator: string} $definition
     *
     * @throws BusinessRuleException
     */
    private function periodFor(array $definition, ?string $onDate): string
    {
        if ($definition['period'] === null) {
            return '';
        }

        $timestamp = $onDate === null ? time() : strtotime($onDate);

        if ($timestamp === false) {
            throw BusinessRuleException::ruleViolation(
                rule: 'Tanggal acuan penomoran dokumen tidak valid',
                context: ['on_date' => $onDate],
            );
        }

        return date($definition['period'], $timestamp);
    }

    /**
     * Naikkan penghitung secara atomik dan kembalikan nilai barunya.
     *
     * Seluruh keamanan terhadap balapan ada di satu pernyataan ini. Membacanya
     * lebih dulu lalu menulis ulang — yang dilakukan kode lama — akan
     * mengembalikan celah yang sedang ditutup.
     *
     * @throws BusinessRuleException
     */
    private function increment(string $type, string $period): int
    {
        $now = date('Y-m-d H:i:s');

        $sql = 'INSERT INTO document_counters (doc_type, period, last_number, created_at, updated_at)
                VALUES (?, ?, 1, ?, ?)
                ON CONFLICT (doc_type, period)
                DO UPDATE SET last_number = document_counters.last_number + 1,
                              updated_at  = EXCLUDED.updated_at
                RETURNING last_number';

        $result = $this->db->query($sql, [$type, $period, $now, $now]);
        $row    = $result === false ? null : $result->getFirstRow('array');

        if ($row === null || ! isset($row['last_number'])) {
            $this->logger->critical('[DocumentCode] gagal menaikkan penghitung', [
                'doc_type' => $type,
                'period'   => $period,
                'db_error' => $this->db->error(),
            ]);

            throw BusinessRuleException::ruleViolation(
                rule: 'Gagal menghasilkan nomor dokumen. Silakan coba lagi.',
                context: ['doc_type' => $type, 'period' => $period],
            );
        }

        return (int) $row['last_number'];
    }

    /**
     * @param array{prefix: string, period: string|null, padding: int, separator: string} $definition
     */
    private function format(array $definition, string $period, int $number): string
    {
        $sequence = str_pad((string) $number, $definition['padding'], '0', STR_PAD_LEFT);

        if ($definition['period'] === null) {
            return $definition['prefix'] . $definition['separator'] . $sequence;
        }

        return $definition['prefix'] . $definition['separator']
             . $period . $definition['separator']
             . $sequence;
    }
}
