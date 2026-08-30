<?php

declare(strict_types=1);

namespace App\Commands;

use App\Enums\DocumentType;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Cari rujukan yang menunjuk ke dokumen yang tidak ada (AUDIT_AND_REFACTOR.md §64, §65, §124, §140).
 *
 * §124 menyebut perintah ini harfiah: `references:validate`.
 *
 * §63–§65 membangun rantai referensi supaya setiap dokumen dapat ditelusuri
 * kembali ke sebabnya. Rantai itu hanya berguna selama ujungnya benar-benar ada.
 * `document_references` polimorfik — `(type, id)`, bukan foreign key — sehingga
 * database tidak dapat menjaganya sendiri, dan sebuah dokumen yang terhapus
 * meninggalkan baris yang menunjuk ke ruang kosong tanpa satu pun peringatan.
 *
 * Port 36 menutup jalur yang MEMBUAT rujukan menggantung. Perintah ini untuk
 * yang sudah terlanjur ada — §140 memintanya secara khusus: petakan di mana
 * rujukan hilang, jangan berasumsi semuanya utuh.
 *
 * Yang diperiksa:
 *
 *   1. `document_references` — kedua ujungnya, hulu dan hilir.
 *   2. `inventory_movements` — mutasi yang menyebut dokumen penyebabnya (§59, §61).
 *   3. `document_pdfs` — catatan PDF milik dokumen yang sudah tidak ada (§67).
 *
 * Perintah ini TIDAK memperbaiki apa pun. §144 melarang perbaikan diam-diam:
 * sebuah rujukan menggantung bisa berarti dokumennya keliru dihapus — dan itu
 * kabar yang perlu dibaca manusia, bukan dibereskan sendiri oleh skrip.
 */
final class ReferencesValidate extends BaseCommand
{
    protected $group       = 'Documents';
    protected $name        = 'references:validate';
    protected $description = 'Cari rujukan dokumen yang menunjuk ke dokumen yang sudah tidak ada (§64, §140).';

    public function run(array $params): void
    {
        $db      = db_connect();
        $rows    = [];
        $dangling = 0;

        // --- 1. rantai referensi, kedua ujungnya ---------------------------
        foreach (['source', 'target'] as $side) {
            foreach (DocumentType::cases() as $type) {
                $table = $type->table();

                if (! $db->tableExists($table)) {
                    continue;
                }

                $found = $db->query(
                    "SELECT dr.id, dr.{$side}_document_code AS code,
                            dr.source_document_type AS src, dr.target_document_type AS tgt
                     FROM document_references dr
                     WHERE dr.{$side}_document_type = ?
                       AND NOT EXISTS (SELECT 1 FROM {$table} d WHERE d.id = dr.{$side}_document_id)
                     ORDER BY dr.id",
                    [$type->value],
                )->getResultArray();

                foreach ($found as $row) {
                    $dangling++;
                    $rows[] = [
                        'document_references#' . $row['id'],
                        $side === 'source' ? 'hulu' : 'hilir',
                        $type->value,
                        $row['code'] ?? '-',
                        $row['src'] . ' → ' . $row['tgt'],
                    ];
                }
            }
        }

        // --- 2. mutasi persediaan yang kehilangan dokumennya ---------------
        foreach (DocumentType::cases() as $type) {
            $table = $type->table();

            if (! $db->tableExists($table)) {
                continue;
            }

            $found = $db->query(
                "SELECT im.id, im.document_code AS code, im.movement_type
                 FROM inventory_movements im
                 WHERE im.document_type = ?
                   AND im.document_id IS NOT NULL
                   AND NOT EXISTS (SELECT 1 FROM {$table} d WHERE d.id = im.document_id)
                 ORDER BY im.id",
                [$type->value],
            )->getResultArray();

            foreach ($found as $row) {
                $dangling++;
                $rows[] = [
                    'inventory_movements#' . $row['id'],
                    'mutasi',
                    $type->value,
                    $row['code'] ?? '-',
                    $row['movement_type'],
                ];
            }
        }

        // --- 3. catatan PDF milik dokumen yang sudah hilang ----------------
        if ($db->tableExists('document_pdfs')) {
            foreach (DocumentType::cases() as $type) {
                $table = $type->table();

                if (! $db->tableExists($table)) {
                    continue;
                }

                $found = $db->query(
                    "SELECT dp.id, dp.document_code AS code, dp.pdf_kind
                     FROM document_pdfs dp
                     WHERE dp.document_type = ?
                       AND NOT EXISTS (SELECT 1 FROM {$table} d WHERE d.id = dp.document_id)
                     ORDER BY dp.id",
                    [$type->value],
                )->getResultArray();

                foreach ($found as $row) {
                    $dangling++;
                    $rows[] = [
                        'document_pdfs#' . $row['id'],
                        'pdf',
                        $type->value,
                        $row['code'] ?? '-',
                        $row['pdf_kind'],
                    ];
                }
            }
        }

        if ($dangling === 0) {
            CLI::write('Seluruh rujukan dokumen menunjuk ke dokumen yang ada.', 'green');
            CLI::write('Tidak ada rantai referensi yang putus (§64).', 'white');

            return;
        }

        CLI::write(sprintf('%d rujukan menunjuk ke dokumen yang sudah tidak ada:', $dangling), 'red');
        CLI::newLine();
        CLI::table($rows, ['Baris', 'Sisi', 'Jenis dokumen', 'Kode tercatat', 'Keterangan']);
        CLI::newLine();

        CLI::write('Tidak ada yang diperbaiki otomatis (§144).', 'yellow');
        CLI::write('Rujukan menggantung biasanya berarti dokumennya terhapus lewat jalur yang belum', 'white');
        CLI::write('terjaga. Telusuri dulu dokumen mana yang hilang sebelum memutuskan apa pun —', 'white');
        CLI::write('menghapus barisnya hanya akan menghilangkan bukti bahwa sesuatu pernah putus.', 'white');
    }
}
