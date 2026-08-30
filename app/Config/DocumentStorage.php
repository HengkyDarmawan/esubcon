<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Tempat berkas dokumen disimpan (AUDIT_AND_REFACTOR.md §5, §74, §109, §105).
 *
 * Sebelum port 34 setiap PDF ditulis ke `FCPATH` — yaitu `public/`, akar yang
 * dilayani langsung oleh web server. Namanya pun dapat ditebak dari id
 * (`files/po_fg/po_fg_123.pdf`), dan view menautkannya langsung ke berkas itu,
 * bukan ke rute yang dijaga.
 *
 * Akibatnya seluruh penjagaan di `PdfController` — yang sudah benar dan
 * memeriksa kepemilikan subcon — tidak ada artinya: berkasnya dapat diunduh
 * tanpa login sama sekali, lengkap dengan harga dan kuantitasnya. §109 meminta
 * otorisasi diperiksa sebelum dokumen dialirkan, dan itu mustahil untuk berkas
 * statis yang disajikan web server.
 *
 * Karena itu akarnya dipindah ke luar webroot. Satu-satunya jalan menuju
 * dokumen kini adalah rute `pdf/*`, yang memanggil `denyUnlessOwnsDocument()`
 * lebih dulu.
 */
class DocumentStorage extends BaseConfig
{
    /**
     * Akar penyimpanan dokumen — DI LUAR webroot.
     *
     * Jangan kembalikan ini ke `FCPATH`. Berkas di bawah `public/` disajikan
     * web server tanpa melewati aplikasi, sehingga tidak ada tempat untuk
     * memeriksa siapa yang meminta.
     */
    public string $root = WRITEPATH . 'documents/';

    /**
     * Akar lama, semata-mata untuk membaca yang sudah terlanjur terbit.
     *
     * Dokumen yang terbit sebelum port 34 tercatat di `document_pdfs` dengan
     * jalur relatif yang sama (`files/po_fg/po_fg_1.pdf`) tetapi berada di
     * bawah akar ini. `documents:verify-hash` harus tetap dapat memeriksanya —
     * §89: jangan menganggap data lama sudah punya referensi yang baru.
     *
     * Hanya dipakai untuk MEMBACA. Penulisan selalu ke `$root`.
     */
    public string $legacyRoot = FCPATH;

    /** Jalur absolut sebuah dokumen, dari direktori relatif dan nama berkasnya. */
    public function pathFor(string $relativeDir, string $filename): string
    {
        return $this->root . $relativeDir . $filename;
    }

    /**
     * Jalur absolut dokumen yang SUDAH ada, dicari di akar baru lalu akar lama.
     *
     * Mengembalikan null bila berkasnya memang tidak ada di mana pun — itu
     * keadaan yang berbeda dari "berkas berubah", dan pemanggilnya membedakan
     * keduanya.
     */
    public function locate(string $relativePath): ?string
    {
        $relative = ltrim(str_replace('\\', '/', $relativePath), '/');

        foreach ([$this->root, $this->legacyRoot] as $root) {
            $candidate = $root . $relative;
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Jalur relatif terhadap akar mana pun yang memuatnya.
     *
     * Disimpan relatif agar catatan `document_pdfs` tetap berlaku meski
     * aplikasi dipindah direktori — dan agar baris lama tetap terbaca setelah
     * akarnya berpindah.
     */
    public function relativePath(string $absolutePath): string
    {
        $normalised = str_replace('\\', '/', $absolutePath);

        foreach ([$this->root, $this->legacyRoot] as $root) {
            $prefix = str_replace('\\', '/', $root);
            if (str_starts_with($normalised, $prefix)) {
                return substr($normalised, strlen($prefix));
            }
        }

        return $normalised;
    }
}
