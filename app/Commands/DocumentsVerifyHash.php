<?php

declare(strict_types=1);

namespace App\Commands;

use App\Support\ServiceFactory;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Periksa keaslian PDF final (AUDIT_AND_REFACTOR.md §67, §124).
 *
 * §124 menyebut perintah ini secara harfiah: `documents:verify-hash`.
 *
 * Yang diperiksa adalah apakah isi berkas masih sama dengan sidik jari yang
 * tercatat saat diterbitkan. Ketujuh generator memang menolak menimpa berkas
 * yang ada, tetapi berkas di disk dapat diganti dari luar aplikasi — dan pada
 * dokumen yang dipakai untuk settlement (§27, §82), PDF yang diam-diam diganti
 * akan terlihat sah.
 *
 * Tiga keadaan sengaja dibedakan, karena penanganannya berbeda:
 *
 *     OK        isi berkas masih sama
 *     MODIFIED  berkas ada, tetapi isinya berubah
 *     MISSING   berkas tidak ditemukan
 */
final class DocumentsVerifyHash extends BaseCommand
{
    protected $group       = 'Documents';
    protected $name        = 'documents:verify-hash';
    protected $description = 'Periksa apakah PDF final masih sama dengan sidik jari saat diterbitkan (§67).';

    public function run(array $params): void
    {
        $results = ServiceFactory::documentPdfService()->verifyAll();

        if ($results === []) {
            CLI::write('Belum ada PDF final yang tercatat.', 'yellow');
            CLI::write('Catatan dibuat otomatis saat PDF diterbitkan.', 'white');

            return;
        }

        $table    = [];
        $modified = 0;
        $missing  = 0;

        foreach ($results as $row) {
            if ($row['status'] === 'MODIFIED') {
                $modified++;
            } elseif ($row['status'] === 'MISSING') {
                $missing++;
            }

            $table[] = [
                $row['document_code'] ?? '-',
                $row['pdf_kind'],
                'rev ' . $row['revision'],
                $row['status'],
                $row['generated_at'],
            ];
        }

        CLI::table($table, ['Dokumen', 'Jenis', 'Revisi', 'Status', 'Diterbitkan']);
        CLI::newLine();

        $ok = count($results) - $modified - $missing;
        CLI::write(sprintf('%d dari %d PDF masih utuh.', $ok, count($results)), $ok === count($results) ? 'green' : 'white');

        if ($modified > 0) {
            CLI::write(sprintf('%d PDF ISINYA BERUBAH sejak diterbitkan.', $modified), 'red');
            CLI::write('Dokumen final tidak boleh berubah (§67). Telusuri sebabnya sebelum memakainya', 'white');
            CLI::write('untuk settlement — jangan menerbitkan ulang begitu saja, karena itu', 'white');
            CLI::write('menghapus bukti bahwa perubahannya pernah terjadi.', 'white');
        }

        if ($missing > 0) {
            CLI::write(sprintf('%d berkas PDF tidak ditemukan.', $missing), 'yellow');
        }
    }
}
