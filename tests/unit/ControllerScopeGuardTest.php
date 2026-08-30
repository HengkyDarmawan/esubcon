<?php

declare(strict_types=1);

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * AUDIT_AND_REFACTOR.md §5 — port 37.
 *
 * `CompanyScopeService` sudah benar sejak port 3. Yang membuatnya tidak
 * berguna adalah pemakaiannya: aksi berbasis ID di controller operasional
 * mengambil dokumen apa pun yang ID-nya ditebak.
 *
 * Sebuah lubang seperti itu tidak lahir sekali lalu selesai — ia lahir kembali
 * setiap kali seseorang menambah satu method baru dan lupa penjaganya. Karena
 * itu yang diperiksa di sini bukan satu fungsi, melainkan **kebiasaan
 * menulisnya**: setiap aksi publik yang menerima id pada controller
 * operasional harus memanggil salah satu penjaga.
 *
 * Test ini akan gagal pada method BARU yang lupa dijaga — dan itu memang
 * tujuannya.
 *
 * @internal
 */
final class ControllerScopeGuardTest extends CIUnitTestCase
{
    /**
     * Controller yang menangani data operasional milik subcon.
     *
     * Master data (unit, role, menu, pricelist) sengaja di luar daftar: §5
     * berbicara tentang data operasional antar-subcon, dan master data memang
     * dikelola lintas perusahaan.
     *
     * @var list<string>
     */
    private const OPERATIONAL = [
        'Transaction.php',
        'TransactionMaterial.php',
        'TransactionService.php',
        'MaterialOrder.php',
        'MaterialRequest.php',
        'MaterialIssue.php',
        'DeliveryMaterial.php',
        'DeliveryProduct.php',
        'Retur.php',
        'Checkup.php',
        'FgRejection.php',
        'PdfController.php',
    ];

    /** Nama penjaga yang diakui. */
    private const GUARDS = [
        'denyUnlessOwns',
        'denyJsonUnlessOwns',
        'denyUnlessSubcon',
        'denyUnlessOwnsTransaction',
        'denyUnlessOwnsDocument',
        'denyUnlessOwnsDelivery',
        'assertSubcon',
        'assertDocument',
        'allowsSubcon',
        'allowsDocument',
        'scope()',
    ];

    /**
     * Method yang memang tidak menyentuh dokumen milik siapa pun.
     *
     * Didaftarkan satu per satu, bukan lewat pola — sebuah pengecualian yang
     * terlalu longgar akan diam-diam memaafkan method yang seharusnya dijaga.
     *
     * @var list<string>
     */
    private const EXEMPT = [
        // Pembangun nomor dokumen; dipanggil dari aksi yang SUDAH dijaga.
        'PdfController::getNumber',
        'PdfController::getNumberDelivery',
        'PdfController::getNumberDeliveryMaterial',
        'PdfController::getNumberRetur',
    ];

    public function testEveryIdBasedOperationalActionIsGuarded(): void
    {
        $unguarded = [];
        $checked   = 0;

        foreach (self::OPERATIONAL as $file) {
            $path = APPPATH . 'Controllers/' . $file;

            if (! is_file($path)) {
                continue;
            }

            $class = basename($file, '.php');
            $src   = (string) file_get_contents($path);

            // Setiap method publik beserta daftar parameternya.
            preg_match_all(
                '/public function (\w+)\s*\(([^)]*)\)/',
                $src,
                $matches,
                PREG_OFFSET_CAPTURE,
            );

            foreach ($matches[1] as $i => [$method, $offset]) {
                $params = $matches[2][$i][0];

                // Hanya yang menerima id — itulah yang dapat ditebak dari URL.
                if (! preg_match('/\$\w*(id|Id)\b/', $params)) {
                    continue;
                }
                if (in_array("{$class}::{$method}", self::EXEMPT, true)) {
                    continue;
                }

                $checked++;

                // Badan method dibatasi oleh method BERIKUTNYA, bukan oleh
                // jumlah karakter tetap. Jendela sepanjang N karakter akan
                // bocor ke method sesudahnya, sehingga method pendek yang tidak
                // dijaga terlihat aman karena tetangganya yang dijaga — dan
                // penjaga yang tidak dapat gagal tidak menjaga apa pun.
                $next = $matches[1][$i + 1][1] ?? null;
                $body = $next === null
                    ? substr($src, $offset)
                    : substr($src, $offset, $next - $offset);

                $guarded = false;
                foreach (self::GUARDS as $guard) {
                    if (str_contains($body, $guard)) {
                        $guarded = true;
                        break;
                    }
                }

                if (! $guarded) {
                    $unguarded[] = "{$class}::{$method}()";
                }
            }
        }

        $this->assertGreaterThan(40, $checked, 'Pemindainya berhenti menemukan aksi — periksa polanya.');
        $this->assertSame(
            [],
            $unguarded,
            "Aksi berbasis ID tanpa penjaga kepemilikan (§5).\n"
            . "Tambahkan denyUnlessOwns('<jenis dokumen>', \$id) di awal method:\n"
            . implode("\n", $unguarded),
        );
    }
}
