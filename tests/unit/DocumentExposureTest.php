<?php

declare(strict_types=1);

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * AUDIT_AND_REFACTOR.md §5, §74, §109 — port 34.
 *
 * Dua lubang yang ditutup port 34 sama-sama tidak dapat dijaga oleh test biasa,
 * karena keduanya bukan soal satu fungsi yang salah menghitung. Keduanya soal
 * **sebuah kebiasaan menulis kode** yang, bila terulang satu kali saja di satu
 * view, membuka kembali seluruh lubangnya:
 *
 *   1. menautkan langsung ke berkas dokumen alih-alih ke rute yang dijaga;
 *   2. menulis `<form method="post">` tanpa `csrf_field()`.
 *
 * Karena itu yang diperiksa di sini adalah seluruh berkas view sekaligus.
 * Test ini akan gagal pada view BARU yang mengulang kebiasaan lama — dan itu
 * memang tujuannya.
 *
 * @internal
 */
final class DocumentExposureTest extends CIUnitTestCase
{
    /** @return list<string> */
    private function viewFiles(): array
    {
        $files = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views'));

        foreach ($it as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = str_replace('\\', '/', $file->getPathname());
            }
        }
        sort($files);

        return $files;
    }

    private function relative(string $path): string
    {
        return str_replace(str_replace('\\', '/', APPPATH), 'app/', $path);
    }

    /**
     * Tidak ada view yang menautkan langsung ke berkas dokumen.
     *
     * Tautan semacam itu melewati `PdfController` sepenuhnya, sehingga
     * kepemilikan subcon tidak pernah diperiksa (§5, §109). Template impor
     * dikecualikan: ia tidak memuat data perusahaan mana pun.
     */
    public function testNoViewLinksStraightAtADocumentFile(): void
    {
        $offenders = [];

        foreach ($this->viewFiles() as $file) {
            foreach (explode("\n", (string) file_get_contents($file)) as $i => $line) {
                if (! preg_match("#base_url\(\s*['\"]files/#", $line)) {
                    continue;
                }
                if (str_contains($line, 'Template-import')) {
                    continue;
                }
                $offenders[] = $this->relative($file) . ':' . ($i + 1);
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "View menautkan langsung ke berkas dokumen, melewati PdfController.\n"
            . "Pakai route_to('dashboard.transactions.…') supaya kepemilikannya diperiksa.\n"
            . implode("\n", $offenders),
        );
    }

    /**
     * Setiap `<form method="post">` memuat `csrf_field()`.
     *
     * Blok PHP dinetralkan lebih dulu: tanpa itu `?>` di dalam atribut
     * `action` mengakhiri tag terlalu awal, dan form yang sebenarnya POST
     * terlewat sebagai bukan-POST — persis kekeliruan yang membuat jumlahnya
     * mula-mula terbaca 43, bukan 125.
     */
    public function testEveryPostFormCarriesTheCsrfToken(): void
    {
        $offenders = [];
        $checked   = 0;

        foreach ($this->viewFiles() as $file) {
            $raw = (string) file_get_contents($file);

            $masked = preg_replace_callback(
                '/<\?(?:php|=)?.*?\?>/s',
                static fn (array $m): string => str_repeat("\x01", strlen($m[0])),
                $raw,
            );

            if (! preg_match_all('/<form\b[^>]*>/i', (string) $masked, $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            foreach ($matches[0] as [$tagMasked, $offset]) {
                $tag = substr($raw, $offset, strlen($tagMasked));
                if (! preg_match('/method\s*=\s*["\']?\s*post/i', $tag)) {
                    continue;
                }

                $checked++;
                $end  = stripos($raw, '</form>', $offset);
                $body = $end === false ? substr($raw, $offset) : substr($raw, $offset, $end - $offset);

                if (stripos($body, 'csrf_field') === false) {
                    $line        = substr_count(substr($raw, 0, $offset), "\n") + 1;
                    $offenders[] = $this->relative($file) . ':' . $line;
                }
            }
        }

        $this->assertGreaterThan(100, $checked, 'Pemindainya berhenti menemukan form — periksa polanya.');
        $this->assertSame(
            [],
            $offenders,
            "Form POST tanpa csrf_field(). Filter csrf akan menolaknya dengan 403.\n"
            . implode("\n", $offenders),
        );
    }

    /** Filter `csrf` benar-benar terpasang — token yang tidak diverifikasi sama dengan tidak ada token. */
    public function testCsrfFilterIsEnabledGlobally(): void
    {
        $before = config('Filters')->globals['before'];
        $names  = array_map(
            static fn ($key, $value): string => is_int($key) ? (string) $value : (string) $key,
            array_keys($before),
            $before,
        );

        $this->assertContains('csrf', $names, 'Filter csrf dimatikan lagi di Config\Filters.');
        $this->assertTrue(config('Security')->tokenRandomize, 'tokenRandomize dimatikan lagi (§74, BREACH).');
    }
}
