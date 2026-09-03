<?php

declare(strict_types=1);

namespace Tests\Database;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Setiap baris dokumen berharga harus COCOK DENGAN DIRINYA SENDIRI
 * (AUDIT_AND_REFACTOR.md §11, §12, §14, §149).
 *
 * Sebuah baris PO menyatakan tiga angka: kuantitas, harga satuan, dan jumlah.
 * Ketiganya adalah satu pernyataan, bukan tiga kolom yang berdiri sendiri —
 * bila `QTY x HARGA SATUAN` tidak sama dengan `JUMLAH`, dokumennya membantah
 * dirinya sendiri, dan tidak ada pembaca yang bisa tahu angka mana yang benar.
 *
 * Cacat itu pernah nyata: PDF PO material menampilkan kuantitas dalam satuan
 * konversi (kg) sementara harga satuannya dalam satuan harga (gram), sehingga
 * `12 x 20.000` disajikan bersebelahan dengan `240.000`. Angkanya benar
 * masing-masing; barisnya tetap mustahil dibaca.
 *
 * ---------------------------------------------------------------------------
 * KENAPA DATANYA DIRANCANG, BUKAN DIAMBIL DARI DATABASE
 *
 * Menumpang data yang kebetulan ada hanya menguji kasus yang kebetulan ada.
 * Justru kasus yang paling mungkin salah — konversi gram/kg, baris legacy tanpa
 * snapshot, kuantitas nol — bisa sama sekali tidak terwakili. Karena itu setiap
 * baris di sini disusun untuk menekan satu titik tertentu, dan yang diuji
 * adalah VIEW: di situlah ketiga kolom dirakit menjadi satu baris.
 * ---------------------------------------------------------------------------
 * SOAL MEMBACA ANGKANYA
 *
 * Formatnya TIDAK seragam antar-kolom, dan ini sudah pernah menghasilkan
 * kegagalan palsu saat diperiksa dengan tangan: kolom QTY di `po_material`
 * dirender mentah (`200.00`), sementara kolom harga memakai format Indonesia
 * (`150.000,00`). Parser yang menyamakan keduanya akan membaca `200.00` sebagai
 * dua puluh ribu. Karena itu ada dua pembaca angka yang berbeda di bawah, dan
 * keduanya dipakai pada kolom yang sesuai.
 *
 * @internal
 */
final class PdfPriceFootingTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate   = false;
    protected $refresh   = false;
    protected $namespace = 'App';

    // ------------------------------------------------------------- pembantu

    /** Angka berformat Indonesia: `1.234,56` dan `Rp 150.000,00`. */
    private function idNumber(string $text): float
    {
        $clean = str_replace(['Rp', ' ', "\u{a0}", '.'], '', trim($text));

        return (float) str_replace(',', '.', $clean);
    }

    /** Angka mentah hasil `esc()` atas float: `200.00`. */
    private function plainNumber(string $text): float
    {
        return (float) trim(str_replace(['Rp', ' '], '', $text));
    }

    /**
     * Sel-sel per baris `<tr>` dari sebuah tabel HTML, sudah bersih dari tag.
     *
     * @return list<list<string>>
     */
    private function rows(string $html, string $tableMarker = '<table'): array
    {
        $start = strpos($html, $tableMarker);
        $this->assertNotFalse($start, 'Tabel tidak ditemukan pada keluaran view.');

        preg_match_all('~<tr\b[^>]*>(.*?)</tr>~s', substr($html, $start), $trs);

        $out = [];

        foreach ($trs[1] as $tr) {
            if (! preg_match_all('~<td\b[^>]*>(.*?)</td>~s', $tr, $tds) || $tds[1] === []) {
                continue; // baris header (<th>), atau baris tanpa sel data
            }

            $out[] = array_map(
                static fn (string $cell): string => trim(preg_replace('~\s+~', ' ', strip_tags($cell))),
                $tds[1],
            );
        }

        return $out;
    }

    /** Kerangka variabel yang dituntut kedua view PO; isinya tidak diperiksa. */
    private function chrome(): array
    {
        return [
            'irc'         => ['name' => 'PT IRC', 'address' => 'Jl. Uji', 'phone' => '021'],
            'transaction' => [
                'code' => 'UJI-001', 'date' => '2026-01-01', 'vendor' => 'PT Subcon',
                'created_at' => '2026-01-01 08:00:00',
                'subcons_name' => 'PT Subcon', 'subcons_address' => 'Jl. Subcon',
                'subcons_phone' => '021',
            ],
            'transaction_no' => ['pos' => '1', 'poi' => '1', 'pr' => '1'],
        ];
    }

    // -------------------------------------------------------- po_material

    /**
     * Satu baris PO material: satu baris tabel yang angkanya saling cocok.
     *
     * Empat kasus, masing-masing menekan satu titik:
     *
     *   1. bersnapshot DENGAN konversi — inilah cacat aslinya (gram -> kg);
     *   2. bersnapshot TANPA konversi — satuan harga = satuan transaksi;
     *   3. legacy ber-`price2` — jalur dokumen lama (§146);
     *   4. kuantitas NOL — penjaga pembagian nol pada harga turunan.
     */
    public function testPoMaterialRowsFoot(): void
    {
        $items = [
            // 200.000 gram = 200 kg, harga Rp150/gram -> Rp30.000.000
            [
                'mod_id' => 1, 'material_code' => 'MT-1', 'material_name' => 'Kain',
                'created_at' => '2026-01-01 08:00:00',
                'quantity_ordered' => '200000', 'quantity_ordered2' => '200',
                'unit1' => 'gram', 'unit2' => 'kg',
                'pricing_qty' => '200000', 'unit_price_snapshot' => '150',
                'pricing_unit_name' => 'gram',
                'price2' => 0, 'grand_total_price_per_pcs' => 0, 'unit_price' => 0,
            ],
            // Tanpa konversi: satuan tampil = unit1.
            [
                'mod_id' => 2, 'material_code' => 'MT-2', 'material_name' => 'Benang',
                'quantity_ordered' => '500', 'quantity_ordered2' => '0',
                'unit1' => 'gram', 'unit2' => null,
                'pricing_qty' => '500', 'unit_price_snapshot' => '300',
                'pricing_unit_name' => 'gram',
                'price2' => 0, 'grand_total_price_per_pcs' => 0, 'unit_price' => 0,
            ],
            // Legacy: belum bersnapshot, harga terkonversi ada di `price2`.
            [
                'mod_id' => 3, 'material_code' => 'MT-3', 'material_name' => 'Drill',
                'quantity_ordered' => '900', 'quantity_ordered2' => '900000',
                'unit1' => 'kg', 'unit2' => 'gram',
                'pricing_qty' => null, 'unit_price_snapshot' => null,
                'pricing_unit_name' => null,
                'price2' => 2, 'grand_total_price_per_pcs' => 2000, 'unit_price' => 0,
            ],
            // Kuantitas nol: tidak boleh membagi, dan tidak boleh meledak.
            [
                'mod_id' => 4, 'material_code' => 'MT-4', 'material_name' => 'Kancing',
                'quantity_ordered' => '0', 'quantity_ordered2' => '0',
                'unit1' => 'pcs', 'unit2' => null,
                'pricing_qty' => '0', 'unit_price_snapshot' => '250',
                'pricing_unit_name' => 'pcs',
                'price2' => 0, 'grand_total_price_per_pcs' => 0, 'unit_price' => 0,
            ],
        ];

        $html = view('pdf/po_material', $this->chrome() + [
            'no_surat' => 'UJI-001', 'tanggal' => '2026-01-01',
            'penerima_name' => 'PT Subcon', 'items' => $items, 'total_qty' => 0,
            'attention_kiri' => null, 'attention_kanan' => null,
            'sign_prepared' => null, 'sign_checked' => null, 'sign_approved' => null,
        ]);

        $rows = array_values(array_filter(
            $this->rows($html),
            static fn (array $c): bool => count($c) >= 6,
        ));

        $this->assertCount(count($items), $rows, 'Jumlah baris tabel tidak sama dengan jumlah item.');

        // [no, nama, qty, satuan, harga satuan, jumlah]
        foreach ($rows as $i => $cells) {
            $qty      = $this->plainNumber($cells[2]);
            $unit     = $cells[3];
            $unitCell = $cells[4];
            $amount   = $this->idNumber($cells[5]);
            $price    = $this->idNumber($unitCell);

            if ($qty > 0.0) {
                $this->assertEqualsWithDelta(
                    $amount,
                    $qty * $price,
                    max(0.01, abs($amount) * 1e-6),
                    sprintf(
                        'Baris %d tidak foot: %s x %s seharusnya %s, tertulis %s.',
                        $i + 1,
                        $cells[2],
                        $unitCell,
                        $qty * $price,
                        $cells[5],
                    ),
                );

                // Harga satuan harus menyebut satuan yang SAMA dengan kolom SATUAN.
                // Tanpa ini baris bisa foot secara angka tetapi tetap mustahil
                // dibaca — persis cacat aslinya.
                $this->assertStringContainsString(
                    '/ ' . $unit,
                    $unitCell,
                    sprintf('Baris %d: harga satuan tidak menyebut satuan "%s".', $i + 1, $unit),
                );
            } else {
                // Qty nol: jumlahnya nol dan tidak ada pembagian yang terjadi.
                $this->assertSame(0.0, $amount, 'Baris ber-qty nol seharusnya berjumlah nol.');
            }
        }
    }

    // ------------------------------------------------------------- po_fg

    /**
     * PO FG menyebut satuan harga HANYA bila satuan itu tercatat.
     *
     * Baris kedua sengaja berharga dari snapshot `product_transactions`, yang
     * tidak menyimpan satuan di mana pun. Melabelinya dengan satuan stok akan
     * mengubah tebakan menjadi klaim — pada dokumen yang dikirim ke subcon.
     * Itulah yang dikunci di sini, bukan sekadar footing-nya.
     */
    public function testPoFgStatesPriceUnitOnlyWhenKnown(): void
    {
        $details = [
            // Harga dari pricelist master, dan pricelist-nya bersatuan.
            [
                'product_code' => 'FG-1', 'product_name' => 'Kaos', 'qty' => 5,
                'product' => [
                    'unit_name' => 'pcs', 'grand_total_price_per_pcs' => 8500,
                    'pricing_unit_name' => 'pcs', 'price_snapshot' => null,
                ],
            ],
            // Harga dari snapshot transaksi: satuannya TIDAK tercatat.
            [
                'product_code' => 'FG-2', 'product_name' => 'Kemeja', 'qty' => 2,
                'product' => [
                    'unit_name' => 'kg', 'grand_total_price_per_pcs' => 12000,
                    'pricing_unit_name' => 'pcs', 'price_snapshot' => '12000.00',
                ],
            ],
        ];

        // View memakai `$transaction['details']`, jadi detailnya dipasang di sana.
        $chrome                           = $this->chrome();
        $chrome['transaction']['details'] = $details;

        $html = view('pdf/po_fg', $chrome + [
            'tanggal'   => '2026-01-01',
            'materials' => [],
            'total_qty' => 0,
        ]);

        $rows = array_values(array_filter(
            $this->rows($html),
            static fn (array $c): bool => count($c) >= 7,
        ));

        $this->assertCount(2, $rows, 'PO FG seharusnya merender dua baris item.');

        // [kode, nama, satuan, qty, jadwal, harga satuan, jumlah]
        $labelled   = $rows[0];
        $unlabelled = $rows[1];

        $this->assertStringContainsString(
            '/ pcs',
            $labelled[5],
            'Baris berharga master bersatuan seharusnya menyebut satuannya.',
        );
        $this->assertStringNotContainsString(
            '/',
            $unlabelled[5],
            'Baris berharga snapshot TIDAK boleh menyebut satuan — satuannya tidak tercatat.',
        );

        foreach ($rows as $i => $cells) {
            $qty    = $this->idNumber($cells[3]);
            $price  = $this->idNumber($cells[5]);
            $amount = $this->idNumber($cells[6]);

            $this->assertEqualsWithDelta(
                $amount,
                $qty * $price,
                max(0.01, abs($amount) * 1e-6),
                sprintf('Baris PO FG %d tidak foot.', $i + 1),
            );
        }
    }

    // -------------------------------------------------------- po_service

    /**
     * PO jasa menampilkan `total_price` yang TERSIMPAN, apa adanya.
     *
     * Jumlah pada dokumen jasa bukan nilai turunan: ia disimpan per baris.
     * Menghitungnya ulang saat render akan membuat dokumen yang sudah terbit
     * berubah nilainya ketika harga master disunting (§14) — jadi yang dikunci
     * di sini justru bahwa view TIDAK menghitung apa pun.
     */
    public function testPoServiceShowsStoredTotal(): void
    {
        $chrome = $this->chrome();
        // total_price sengaja TIDAK sama dengan qty x price, supaya terlihat
        // nilai mana yang benar-benar dipakai view.
        $chrome['transaction']['details'] = [
            [
                'product_code' => 'FG-1', 'product_name' => 'Kaos', 'qty' => 800,
                'price' => 2050, 'total_price' => 1234567, 'keterangan' => '-',
            ],
        ];

        $html = view('pdf/po_service', $chrome);

        $rows = array_values(array_filter(
            $this->rows($html),
            static fn (array $c): bool => count($c) >= 6,
        ));

        $this->assertNotSame([], $rows, 'PO jasa tidak merender baris item.');

        $cells = $rows[0];
        // [no, kode, nama, qty, harga, total, keterangan]
        $this->assertSame(1234567.0, $this->idNumber($cells[5]), 'Jumlah harus berasal dari `total_price` tersimpan.');
        $this->assertSame(2050.0, $this->idNumber($cells[4]), 'Harga harus berasal dari `price` tersimpan.');
    }
}
