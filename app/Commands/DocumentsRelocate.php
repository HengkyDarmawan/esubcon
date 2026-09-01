<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Pindahkan dokumen yang terlanjur terbit di webroot (AUDIT_AND_REFACTOR.md §5, §74, §109, §124).
 *
 * Port 34 memindahkan akar penyimpanan ke `writable/documents/`, di luar
 * webroot. Itu menutup lubangnya untuk dokumen yang terbit SESUDAHNYA.
 *
 * Yang sudah terlanjur ada di `public/files/` tidak ikut berpindah sendiri, dan
 * di sanalah ia tetap dapat diunduh siapa pun yang menebak id-nya. `.htaccess`
 * yang ditambahkan bersamaan menolaknya pada Apache — tetapi `.htaccess` tidak
 * berarti apa-apa di nginx, jadi ia lapis kedua, bukan penutup.
 *
 * Karena itu perintah ini ada: satu langkah deploy yang benar-benar
 * mengangkat berkasnya keluar dari jangkauan web server.
 *
 * Sidik jarinya tidak terpengaruh. `document_pdfs.file_path` menyimpan jalur
 * RELATIF yang sama pada kedua akar, jadi `documents:verify-hash` tetap
 * menemukan berkas yang sudah dipindahkan (§67, §146).
 *
 * Jalankan `--dry-run` lebih dulu untuk melihat apa yang akan dipindah.
 */
final class DocumentsRelocate extends BaseCommand
{
    protected $group       = 'Documents';
    protected $name        = 'documents:relocate';
    protected $description = 'Pindahkan PDF yang masih tersimpan di webroot ke luar webroot (§109).';
    protected $usage       = 'documents:relocate [--dry-run]';
    protected $options     = ['--dry-run' => 'Tampilkan rencananya saja, tanpa memindahkan apa pun.'];

    public function run(array $params): void
    {
        $dryRun  = array_key_exists('dry-run', $params) || in_array('--dry-run', $params, true);
        $storage = config('DocumentStorage');

        $legacyBase = rtrim(str_replace('\\', '/', $storage->legacyRoot), '/') . '/files';

        if (! is_dir($legacyBase)) {
            CLI::write('Tidak ada direktori ' . $legacyBase . ' — tidak ada yang perlu dipindah.', 'green');

            return;
        }

        $pdfs = $this->pdfsUnder($legacyBase);

        if ($pdfs === []) {
            CLI::write('Tidak ada PDF tersisa di webroot. Sudah bersih.', 'green');

            return;
        }

        CLI::write(sprintf('Ditemukan %d berkas di webroot.', count($pdfs)), 'yellow');
        CLI::newLine();

        $table   = [];
        $moved   = 0;
        $skipped = 0;
        $failed  = 0;

        foreach ($pdfs as $absolute) {
            $relative = 'files/' . ltrim(substr(str_replace('\\', '/', $absolute), strlen($legacyBase)), '/');
            $target   = $storage->root . $relative;

            if (is_file($target)) {
                // Sudah ada di tujuan. Berkas asal TIDAK dihapus diam-diam:
                // dua berkas dengan nama sama belum tentu isinya sama, dan
                // menghapus yang salah berarti kehilangan dokumen final (§66).
                $table[] = [$relative, 'DILEWATI', 'sudah ada di tujuan'];
                $skipped++;

                continue;
            }

            if ($dryRun) {
                $table[] = [$relative, 'AKAN DIPINDAH', $target];
                $moved++;

                continue;
            }

            $dir = dirname($target);
            if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
                $table[] = [$relative, 'GAGAL', 'direktori tujuan tidak dapat dibuat'];
                $failed++;

                continue;
            }

            if (! @rename($absolute, $target)) {
                $table[] = [$relative, 'GAGAL', 'rename ditolak'];
                $failed++;

                continue;
            }

            $table[] = [$relative, 'DIPINDAH', $target];
            $moved++;
        }

        CLI::table($table, ['Berkas', 'Status', 'Keterangan']);
        CLI::newLine();

        if ($dryRun) {
            CLI::write(sprintf('%d berkas akan dipindah, %d dilewati. Tidak ada yang diubah.', $moved, $skipped), 'yellow');
            CLI::write('Jalankan tanpa --dry-run untuk benar-benar memindahkannya.', 'white');

            return;
        }

        CLI::write(sprintf('%d dipindah, %d dilewati, %d gagal.', $moved, $skipped, $failed), $failed > 0 ? 'red' : 'green');

        if ($failed === 0 && $skipped === 0) {
            CLI::write('Tidak ada lagi dokumen yang dapat diunduh tanpa melewati PdfController.', 'green');
        }

        CLI::write('Periksa dengan: php spark documents:verify-hash', 'white');
    }

    /** @return list<string> */
    private function pdfsUnder(string $base): array
    {
        $found = [];
        $it    = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base));

        foreach ($it as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'pdf') {
                $found[] = $file->getPathname();
            }
        }
        sort($found);

        return $found;
    }
}
