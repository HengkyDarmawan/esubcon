<?php

declare(strict_types=1);

namespace App\Commands;

use App\Support\ServiceFactory;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Menampilkan selisih penerimaan dan sisa kewajiban material
 * (AUDIT_AND_REFACTOR.md §25, §26).
 *
 * §25 mensyaratkan PT IRC dapat MELIHAT kekurangannya. Sebelum ini tidak ada
 * satu pun layar, laporan, atau kolom yang menyatakannya: seluruh baris PO
 * berbunyi `completed` sekalipun surat jalannya mencatat kurang.
 *
 * Angkanya diturunkan saat perintah dijalankan, bukan dibaca dari kolom saldo —
 * sehingga tidak dapat berbeda dari kejadian yang mendasarinya (§71).
 */
final class MaterialOutstanding extends BaseCommand
{
    protected $group       = 'Inventory';
    protected $name        = 'material:outstanding';
    protected $description = 'Selisih penerimaan surat jalan dan sisa kewajiban material per baris PO.';
    protected $usage       = 'material:outstanding [transaction_id]';

    public function run(array $params): void
    {
        $transactionId = isset($params[0]) ? (int) $params[0] : null;
        $service       = ServiceFactory::materialReceiptService();

        $this->renderVariances($service->deliveryVariances($transactionId));
        CLI::newLine();
        $this->renderOutstanding($service->outstandingByOrderLine($transactionId));
    }

    /** @param list<array<string, mixed>> $variances */
    private function renderVariances(array $variances): void
    {
        CLI::write('SELISIH PENERIMAAN PER SURAT JALAN (§25)', 'yellow');

        if ($variances === []) {
            CLI::write('  Tidak ada surat jalan material yang sudah dikonfirmasi.', 'white');

            return;
        }

        $table          = [];
        $shortCount     = 0;
        $incomparable   = 0;

        foreach ($variances as $row) {
            if (! $row['comparable']) {
                $incomparable++;
            }
            if ($row['is_short']) {
                $shortCount++;
            }

            $table[] = [
                $row['delivery_code'],
                $row['material_code'] ?? '-',
                $this->num($row['shipped_base']),
                $this->num($row['received_base']),
                $row['comparable'] ? $this->num($row['variance']) : 'belum dapat dihitung',
                $row['is_short'] ? 'KURANG' : ($row['comparable'] ? '-' : '?'),
            ];
        }

        CLI::table($table, ['Surat Jalan', 'Material', 'Dikirim', 'Diterima', 'Selisih', 'Status']);

        if ($shortCount > 0) {
            CLI::write(sprintf('  %d baris diterima KURANG dari yang dikirim.', $shortCount), 'red');
        }

        if ($incomparable > 0) {
            CLI::write(
                sprintf(
                    '  %d baris belum menyatakan satuan kirimnya, sehingga selisihnya belum dapat dihitung.',
                    $incomparable,
                ),
                'yellow',
            );
            CLI::write('  Nilainya TIDAK diisi nol — nol akan terbaca sebagai "tidak ada masalah" (§149).', 'white');
        }
    }

    /** @param list<array<string, mixed>> $rows */
    private function renderOutstanding(array $rows): void
    {
        CLI::write('SISA KEWAJIBAN PER BARIS PO MATERIAL (§26)', 'yellow');

        if ($rows === []) {
            CLI::write('  Tidak ada baris PO material.', 'white');

            return;
        }

        $table     = [];
        $openCount = 0;
        $mismatch  = 0;

        $incomparable = 0;

        foreach ($rows as $row) {
            if (! $row['comparable']) {
                $incomparable++;
            }

            $isOpen = $row['outstanding'] !== null && bccomp($row['outstanding'], '0', 6) > 0;
            if ($isOpen) {
                $openCount++;
            }

            // Status tersimpan vs status turunan: yang berbeda menandakan baris
            // yang mengaku selesai padahal penerimaannya kurang.
            if ($row['comparable']) {
                $storedSaysDone  = strtolower((string) $row['stored_status']) === 'completed';
                $derivedSaysDone = $row['derived_status'] === 'FULFILLED';
                if ($storedSaysDone !== $derivedSaysDone) {
                    $mismatch++;
                }
            }

            $table[] = [
                $row['material_code'] ?? '-',
                $this->num($row['approved_qty']) . ' ' . ($row['approved_unit'] ?? ''),
                $this->num($row['received']) . ' ' . ($row['base_unit_name'] ?? ''),
                $row['comparable'] ? $this->num($row['outstanding']) : 'satuan tidak sebanding',
                $row['stored_status'] ?? '-',
                $row['derived_status'],
            ];
        }

        CLI::table($table, ['Material', 'Disetujui', 'Diterima', 'Outstanding', 'Status tersimpan', 'Status sebenarnya']);

        CLI::write(
            sprintf('  %d baris masih menyisakan kewajiban IRC.', $openCount),
            $openCount > 0 ? 'red' : 'green',
        );

        if ($incomparable > 0) {
            CLI::write(
                sprintf(
                    '  %d baris satuan PO-nya berbeda dari satuan gudang, sehingga sisanya belum dapat dihitung.',
                    $incomparable,
                ),
                'yellow',
            );
        }

        if ($mismatch > 0) {
            CLI::write(
                sprintf('  %d baris status tersimpannya BERBEDA dari kenyataan penerimaannya.', $mismatch),
                'red',
            );
            CLI::write('  Status tersimpan tidak pernah diperbarui oleh alur penerimaan yang sesungguhnya.', 'white');
        }
    }

    private function num(?string $value): string
    {
        if ($value === null) {
            return '-';
        }

        $trimmed = rtrim(rtrim($value, '0'), '.');

        return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
    }
}
