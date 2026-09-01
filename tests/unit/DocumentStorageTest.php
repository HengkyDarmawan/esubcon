<?php

declare(strict_types=1);

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * AUDIT_AND_REFACTOR.md §5, §74, §109 — port 34.
 *
 * Sebelum port ini, kedelapan aksi `PdfController` memang memeriksa
 * kepemilikan subcon dengan benar — dan pemeriksaan itu tidak ada gunanya.
 * Berkasnya ditulis ke `public/`, namanya dapat ditebak dari id, dan view
 * menautkannya langsung ke berkas statis itu. `GET /files/po_fg/po_fg_1.pdf`
 * menyajikan PO perusahaan lain beserta harganya, tanpa login sama sekali.
 *
 * Yang diuji di sini bukan "apakah kodenya berjalan", melainkan **apakah
 * lubangnya masih tertutup**. Sebuah akar penyimpanan yang benar hari ini
 * tanpa test hanyalah akar yang belum sempat dikembalikan ke webroot.
 *
 * @internal
 */
final class DocumentStorageTest extends CIUnitTestCase
{
    private function storage(): \Config\DocumentStorage
    {
        return config('DocumentStorage');
    }

    private static function slash(string $path): string
    {
        return str_replace('\\', '/', $path);
    }

    /**
     * Inti port 34.
     *
     * Berkas di bawah `public/` disajikan web server tanpa melewati aplikasi,
     * sehingga tidak ada satu titik pun tempat otorisasi §109 dapat diperiksa.
     */
    public function testStorageRootIsOutsideTheWebroot(): void
    {
        $root = self::slash($this->storage()->root);

        $this->assertStringNotContainsString(
            self::slash(FCPATH),
            $root,
            'Akar penyimpanan dokumen kembali berada di dalam webroot. '
            . 'Berkas di sana dapat diunduh tanpa melewati PdfController.',
        );
        $this->assertStringStartsWith(self::slash(WRITEPATH), $root);
    }

    public function testPathForBuildsBeneathThatRoot(): void
    {
        $path = self::slash($this->storage()->pathFor('files/po_fg/', 'po_fg_7.pdf'));

        $this->assertStringEndsWith('files/po_fg/po_fg_7.pdf', $path);
        $this->assertStringNotContainsString(self::slash(FCPATH), $path);
    }

    /**
     * Jalur relatif yang tercatat di `document_pdfs` TIDAK berubah karena
     * akarnya berpindah — hanya akarnya yang berubah, bukan nama berkasnya.
     *
     * Ini yang membuat catatan sidik jari lama tetap sah (§67, §146).
     */
    public function testRecordedRelativePathIsIdenticalUnderBothRoots(): void
    {
        $storage = $this->storage();

        $this->assertSame(
            'files/po_fg/po_fg_7.pdf',
            $storage->relativePath($storage->pathFor('files/po_fg/', 'po_fg_7.pdf')),
        );
        $this->assertSame(
            'files/po_fg/po_fg_7.pdf',
            $storage->relativePath(FCPATH . 'files/po_fg/po_fg_7.pdf'),
            'Jalur lama harus menghasilkan catatan yang sama, kalau tidak '
            . 'baris document_pdfs lama menjadi tidak terbaca.',
        );
    }

    /**
     * §89: jangan menganggap data lama sudah punya referensi yang baru.
     *
     * Dokumen yang terbit sebelum port 34 ada di akar lama. `documents:verify-hash`
     * harus tetap menemukannya, kalau tidak seluruh riwayat sidik jari
     * mendadak berstatus MISSING.
     */
    public function testLocateStillFindsADocumentLeftInTheLegacyRoot(): void
    {
        $relative = 'files/po_fg/po_fg_test_legacy.pdf';
        $legacy   = FCPATH . $relative;

        if (! is_dir(dirname($legacy))) {
            mkdir(dirname($legacy), 0775, true);
        }
        file_put_contents($legacy, '%PDF-1.4 legacy');

        try {
            $found = $this->storage()->locate($relative);

            $this->assertNotNull($found, 'Berkas lama tidak ditemukan lagi setelah akar berpindah.');
            $this->assertSame(self::slash($legacy), self::slash($found));
        } finally {
            @unlink($legacy);
        }
    }

    public function testLocateReturnsNullWhenTheFileIsGoneEverywhere(): void
    {
        // Hilang bukan hal yang sama dengan berubah — pemanggilnya membedakan
        // keduanya, jadi null di sini harus benar-benar berarti tidak ada.
        $this->assertNull($this->storage()->locate('files/po_fg/po_fg_tidak_ada_99999.pdf'));
    }
}
