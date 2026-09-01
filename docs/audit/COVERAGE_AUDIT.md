# Cakupan `port-foundation` terhadap `AUDIT_AND_REFACTOR.md`

> Dibuat 2026-08-30, setelah port 33. Dokumen pendamping:
> [`BRANCH_COMPARISON.md`](BRANCH_COMPARISON.md).
>
> Pertanyaannya sederhana: **apakah 151 pasal `docs/AUDIT_AND_REFACTOR.md` sudah tertutup
> semua?** `BRANCH_COMPARISON.md` mencatat apa yang dikerjakan; dokumen ini memeriksa apa
> yang **tidak** dikerjakan.

---

## 1. Jawabannya

**Belum.** Yang sudah dikerjakan besar dan nyata — 33 port, 54 migration, 40 service,
448 test berisi assertion sungguhan. Tetapi cakupannya tidak merata, dan pola
ketidakmerataannya konsisten:

> Setiap engine pusat yang diminta dokumen target dibangun dengan baik.
> Modul lama yang seharusnya pindah ke atas engine itu, sebagian besar tidak pindah.

Akibatnya dua sistem hidup berdampingan: jalur yang di-port (benar, ber-test, ber-constraint)
dan jalur lama (tak tersentuh). Sebuah pasal bisa "beres" di jalur pertama dan sekaligus
terbuka lebar di jalur kedua. `UnitConversionService` ada dan bagus — dan enam implementasi
tandingannya masih hidup. `PdfController` dijaga penuh — dan berkasnya dapat diunduh tanpa
login. Ini bukan kontradiksi; ini konsekuensi dari memperbaiki per-pasal, bukan per-modul.

## 2. Cara memeriksanya

1. **Pemindaian `§N`** atas 3.510 baris `BRANCH_COMPARISON.md` untuk N = 1..151 — mencari
   pasal yang tidak pernah disebut sama sekali. Hasilnya: 49 pasal, sebagian di antaranya
   pasal proses/contoh, sisanya fungsional.
2. **Tiga audit kode paralel** terhadap kode sungguhan, bukan terhadap catatan:
   keamanan/otorisasi, integritas database/konkurensi, mutu arsitektur.
3. **Verifikasi ulang langsung** atas temuan terberat.

Yang diperiksa adalah call site, bukan keberadaan berkas. Sebuah service yang ada tidak
membuktikan ia dipakai.

---

## 3. Yang benar-benar beres

| Pasal | Bukti |
|---|---|
| §62, H-01 nomor dokumen anti-balapan | `DocumentCodeService.php:145-173` — satu `INSERT … ON CONFLICT … RETURNING`, bukan `MAX()+1`. Benar-benar atomik |
| §101 matriks 26 kasus | 26/26 tertutup; `EdgeCaseMatrixTest.php` berisi assertion sungguhan |
| §100 test wajib | `UnitConversionServiceTest` (23), `PricingServiceTest` (16) menutup persis contoh §100 |
| §48, §102 #3 aritmetika QC | CHECK di database: `2026-08-29-300000:101-102`, `good_qty + ng_qty <= input_qty` |
| §102 #2 accept ≤ received | CHECK, kedua sisi: `2026-08-29-260000:70-75`, `2026-08-30-700000:52-59` |
| §67 immutability PDF | `document_pdfs` — sha256, revisi, CHECK format hash |
| §59, §123 ledger | `inventory_movements` sungguh sumber kebenaran; `main_product_details` proyeksi, diperbarui **di dalam** transaksi yang sama |
| §13 tipe kolom baru | **nol** kolom `FLOAT`/`DOUBLE` di 54 migration; tabel baru `NUMERIC(20,6)` |
| §63–§65 rantai referensi | `document_references` + layar telusur + `spark document:trace` |

---

## 4. KRITIS — bocor ke luar  ·  **ditutup port 34**

> **Status: selesai (port 34).** Akar penyimpanan dipindah ke `writable/documents/`,
> kesepuluh tautan view diarahkan ke rute terjaga, `publicUrlFor()` dihapus, filter `csrf`
> dinyalakan dengan 100 form disisipi token, dan PO jasa — yang sebelumnya tak punya rute
> sama sekali — kini lewat `PdfController`. Rinciannya di
> [`BRANCH_COMPARISON.md`](BRANCH_COMPARISON.md) bagian Port 34.
>
> Tersisa sebagai langkah **deploy**, bukan kode: `CI_ENVIRONMENT = production` di `.env`
> server, dan `php spark documents:relocate` untuk mengangkat PDF lama yang sudah
> terlanjur terbit di webroot.

### 4.1 PDF di webroot publik membatalkan seluruh penjagaan `PdfController`

Kedelapan aksi `PdfController` dijaga `denyUnlessOwnsDocument()` — pekerjaan itu benar.
Tetapi berkasnya ditulis ke `public/files/<jenis>/<jenis>_<id>.pdf`
(`PoFgPdfService.php:16,27` dan 8 service sejenis), namanya dapat ditebak dari id, tidak ada
`.htaccess` di `public/files/`, dan **view menautkan langsung ke berkas statisnya** — bukan
ke rute yang dijaga:

- `Views/transactions/index.php:207`, `transactions/material.php:128,140`
- `Views/dashboards/delivery_materials.php:150,157`, `delivery_products.php:151,158`
- `Views/transaction_material/material.php:210`
- `Views/transaction_service/index.php:109`, `transaction_service/view.php:15`

`GET /files/po_fg/po_fg_123.pdf` menyajikan PO perusahaan lain **beserta harganya, tanpa
login sama sekali**. Ini §5 + §74 + §109 sekaligus, dan ia meniadakan hasil port 2 (C-03).

### 4.2 CSRF mati secara global

`app/Config/Filters.php:76-80` — `csrf` dikomentari di `$globals['before']`; `$methods` dan
`$filters` kosong. 26 `csrf_field()` di view menjadi hiasan. Seluruh rute POST dapat dipalsukan.

### 4.3 `CI_ENVIRONMENT = development`

`.env:5` → `display_errors` menyala; galat DB mentah tampil ke pengguna (§74, §107).

---

## 5. KRITIS — merusak data  ·  **ditutup penuh (port 35–38, 40)**

> **Ditutup port 35:** penerimaan ganda, dan nomor dokumen kembar pada `transactions`,
> `delivery_materials`, `delivery_products` (+ `transaction_services`).
> `DocumentFinalityService::claimFinal()` mengganti bertanya-lalu-bertindak dengan satu
> pernyataan yang merebut statusnya, dan sebuah partial unique index menjaganya di level
> database. Bentuk balapan yang sama pada `DeliveryProduct::updateStatus()` dan
> `ReturService::confirm()` ikut ditutup. Rinciannya di
> [`BRANCH_COMPARISON.md`](BRANCH_COMPARISON.md) bagian Port 35.
>
> **Ditutup port 36:** hapus permanen schedule. Penjagaannya berlapis tiga —
> `assertHardDeletable()` menolak sambil menyebutkan apa yang menghalangi, FK `RESTRICT`
> menjaga jalur yang tidak melewati service, dan `spark references:validate` melaporkan
> yang sudah terlanjur putus. Port itu juga menemukan kerusakan yang lebih dalam daripada
> yang tercatat di sini: `delivery_materials`/`delivery_products` ber-`ON DELETE CASCADE`,
> sehingga menghapus schedule ikut **melenyapkan surat jalan final** dan menyisakan mutasi
> persediaan yang menunjuk ke dokumen yang hilang.
>
> **Ditutup port 37:** `subcon_id` dari sel Excel.
> **Ditutup port 38:** nomor lot `MAX+1`, identitas pemeriksa dari POST.
> **Ditutup port 40:** kolom kepemilikan NULL (`SET NOT NULL` pada empat tabel warisan —
> nol baris yatim saat dipasang), dan pembagian dengan nol di
> `transaction_material/view.php`.
>
> Seluruh tabel di bawah kini **tertutup**.

| Temuan | Pasal | Bukti |
|---|---|---|
| **Penerimaan material bisa terposting dua kali.** Cek status di `:539`, `transStart()` baru di `:544` — di luar transaksi, tanpa kunci baris, dan tidak ada unique index pada `inventory_movements(document_type, document_id, document_item_id, movement_type)`. Klik ganda menggandakan stok | §72, §85, §102 #8 | `Controllers/DeliveryMaterial.php:532-544` |
| **Hapus permanen schedule tanpa memeriksa dokumen turunan sama sekali** — meninggalkan `document_references` menggantung (tabel itu polimorfik, nol FK) | §19, §64, §66, §73 | `AbstractTransactionService.php:444-453`; rute `Transaction.php:507`, `TransactionMaterial.php:560`, `TransactionService.php:393` |
| **`transactions.code`, `delivery_materials.code`, `delivery_products.code` tidak UNIQUE** — tiga dokumen berlalu lintas tertinggi boleh berkode kembar | §62, §85 | `InitialSchema.php:1398, 134, 188` |
| **Nomor lot `MAX+1` di controller**, tanpa kunci, tanpa unique — dua penyimpanan pada hari yang sama menghasilkan lot yang sama. Persis pola yang `DocumentCodeService` dibuat untuk menghapus | §62, §72 | `Controllers/Checkup.php:109-133` |
| **Identitas pemeriksa & waktunya diambil dari POST** — peniruan yang §41 larang harfiah | §41 | `Controllers/Checkup.php:146-147` |
| **`subcon_id` schedule diambil dari sel vendor di Excel**, bukan dari sesi — siapa pun yang boleh impor dapat membuat schedule atas nama subcon mana pun | §5, §75 | `AbstractTransactionService.php:76-79` |
| **Kolom kepemilikan boleh NULL** — baris tanpa pemilik lolos dari filter isolasi | §5, §85 | `InitialSchema.php:1411, 534, 778, 1004` |
| **Pembagian dengan nol** — `$ratio` diinisialisasi `0` lalu dipakai membagi | §2.2 | `Views/transaction_material/view.php:305,315` |

---

## 6. §5 — enginenya bagus, pemakaiannya sedikit  ·  **ditutup port 37**

> **Ditutup port 37.** Penelusuran kepemilikan dokumen dipindah dari method privat
> `PdfController` ke `CompanyScopeService::subconsOfDocument()`, sehingga penjaganya menjadi
> satu baris di mana pun — 41 penjaga dipasang di 7 controller operasional, endpoint AJAX
> dijawab 404 JSON, dan impor tidak lagi mengambil `subcon_id` dari sel Excel.
> `ControllerScopeGuardTest` menjaga agar aksi berbasis ID yang baru tidak lupa dijaga.
> Matriks izin §141 ada di [`PERMISSION_MATRIX.md`](PERMISSION_MATRIX.md).

`CompanyScopeService` gagal-tertutup dengan benar. Tetapi `assertSubcon()` dan
`applySubconFilter()` — dua primitif terkuatnya — punya **nol call site** di luar service dan
testnya sendiri, dan **31 dari 42 controller** tidak menyebut `scope()` maupun
`denyUnlessSubcon()`.

Dijaga penuh: `Transaction.php`, `PdfController`, `MaterialIssue`, `MaterialRequest`,
`FgRejection`, `QualityWorkflow`, `AuditLog`.

IDOR nyata di sisanya: `TransactionMaterial.php:534/547/560` (hapus permanen schedule subcon
lain), `Retur.php:281 getSubconStock()` (`subcon_id` dari GET), `DeliveryProduct.php:727/821/876`,
`Report.php:52/177/206`, `MaterialOrder.php` seluruhnya termasuk `saveReceipt`.

---

## 7. Duplikasi yang seharusnya sudah hilang  ·  **ditutup port 38**

> **Ditutup port 38.** Ketujuh salinan rumus rasio — audit menghitung enam, ternyata ada
> yang ketujuh di `MaterialOrder::update()` — kini memanggil
> `UnitConversionService::convertByUnitIds()`. Dua yang gagal diam-diam ditangani sesuai
> akibatnya: yang menggerakkan stok melempar, yang hanya menampilkan tetap memakai satuan
> dasar. `testTheRatioFormulaLivesInExactlyOnePlace()` menjaga agar salinan kedelapan tidak
> lahir.
>
> Soal `/1000` di `pricelist_detail.php`: berkas itu ternyata **tidak dijangkau apa pun** —
> jalur hidupnya `pricelists.php`, yang sudah benar sejak port 5. Jadi temuannya kode mati
> (§104), dan berkasnya dihapus bersama dua `*.legacy.bak` — 3.310 baris.
>
> §138 (`MaterialOrderDetailRepository:74`) **masih terbuka di data**, seperti dicatat di
> bawah — itu soal pricelist tanpa satuan harga, bukan soal duplikasi.

| Pasal | Temuan |
|---|---|
| §7, §137 | **Enam implementasi konversi tandingan** masih hidup: `Checkup.php:460-478` (diam-diam mengembalikan qty apa adanya bila aturan tak ada — kegagalan senyap yang §7/§149 larang), `DeliveryMaterial.php:52-74`, `DeliveryProduct.php:47-69`, `DeliveryMaterialModel.php:71-97` **dan** `:133-152`, `DeliveryProductModel.php:71-97`. Pembagian 1000 di JavaScript masih enam salinan di `dashboards/pricelist_detail.php:699-774` — padahal view kembarannya `pricelists.php:784-846` sudah diperbaiki dengan benar dan layak jadi contoh |
| §138 | **Diperiksa ulang setelah port 38 — eksposurnya nol.** Tiga sisa `qty × price`: (1) `MaterialOrderDetailRepository:74` disengaja & terjaga `pricing:audit-units` — 18 baris, **nol** yang punya nilai uang di jalur lama; (2) `Views/pdf/po_material.php:287` cabang legacy yang **sudah** digerbang keberadaan snapshot (§146), jadi bukan cacat; (3) `TransactionService.php:234` modul PO jasa memang tidak pernah menyentuh `PricingService` — tetapi seluruh rantainya **nol baris** (`transaction_services`, `main_pricelist_services`, dan detailnya semua kosong) dan tidak ada kolom satuan harga di mana pun untuk dikonsultasi. Membangun rantai satuan harga di sana sekarang berarti mengarang kebutuhan yang belum ada (§149); bila modul itu dipakai, ikuti preseden port 5. |
| §146 | Sumber kebenaran ganda masih hidup: `checkups.total_ok1..3` vs `checkup_stages`, kolom stok lama vs ledger, kolom harga lama vs snapshot. Semuanya disengaja dan ditulis alasannya — tetapi **tahap pembersihannya belum dijadwalkan** (`BRANCH_COMPARISON.md:2771`) |

---

## 8. Pasal fungsional yang belum pernah disentuh

Terkonfirmasi kosong lewat pemindaian seluruh `app/`:

| Pasal | Yang diminta |
|---|---|
| §6 | satu master `products` dengan `product_type` (FG / MATERIAL / OTHER_MATERIAL) — tidak ada kolom `product_type`; `products` & `materials` masih tabel terpisah |
| §6, §38 | `planning_method` (AUTO / MANUAL) untuk Other Material — nol kemunculan |
| §32 | kebijakan SHARED / DEDICATED, boleh dorman tapi arsitekturnya disiapkan — nol kemunculan |
| §81 | perhitungan Yield % — nol kemunculan |
| §55 | satuan alternatif pada pengiriman FG — `delivery_product_details` tak punya `unit_id`/`base_qty`; `price integer` |

---

## 9. Sisanya

| Pasal | Status | Bukti |
|---|---|---|
| §86 indeks | **beres** (port 39) | 19 indeks dipasang, masing-masing diturunkan dari pemanggil nyata (§86 melarang membabi buta). `IndexCoverageTest` memeriksa keadaan database, bukan daftar niatnya |
| §122 performa | **sebagian** (port 39) | Dashboard: ~120 query → 8, semantiknya dipertahankan dan kesetaraannya diuji. **Masih terbuka**: N+1 BOM di `MaterialOrderDetailModel.php:133-170`, N+1 detail di `DeliveryMaterialModel.php:158-208` — keduanya per-dokumen, bukan per-request |
| §2.2, §83 | **belum** | Terbelah dua. `Transaction.php` (37 panggilan service) benar-benar direfaktor; `Dashboard.php` **1.866 baris dengan 1 panggilan service**, `Product.php` 605 baris dengan nol. Ambang bisnis hardcoded: `Dashboard.php:555` batas stok rendah ditulis sebagai angka |
| §2.3 transaksi | **sebagian** | 10 service membungkus dengan benar. Tapi `QualityControlService::recordStage()` menulis dua tabel tanpa transaksi sendiri (aman hanya karena satu pemanggilnya); posting penerimaan justru hidup di controller; dan **audit log ditulis setelah commit** (`ReturService.php:173→180`, `MaterialIssueService`) padahal §2.3 mencantumkannya sebagai bagian unit atomik |
| §13 aritmetika | **sebagian** | `AbstractTransactionService` — jalur MRP/PO — memakai **20 cast float dan nol bcmath**, lalu menyerahkan float itu ke ledger bcmath. ~12 kolom uang/qty legacy masih `integer`, termasuk `transaction_details.qty/total` dan `checkups.total_ok1..3` |
| §102 invarian | **2 dari 8 di level DB** | #2 & #3 CHECK sungguhan; #1, #4, #5, #6, #7 hanya di service; **#8 penerimaan ganda tidak terlindungi di kedua level** |
| §105 | **sebagian** | 17 enum + `Config\DocumentCodes` ada, tapi adopsinya Services 54 / Controllers 12 / **Models 0 / Views 0**. ~37 literal status tersisa, termasuk perbandingan status numerik di JavaScript `dashboards/checkup.php:947-951` |
| §106 | **sebagian** | `$appTimezone = 'Asia/Jakarta'` benar, tapi **nol** `timestamptz`; sebagian baris ditulis jam PHP (89 pemanggilan `date()`), sebagian jam server DB (`DEFAULT CURRENT_TIMESTAMP`, trigger, `NOW()`). `Dashboard.php:240-345` memotong hari dengan `EXTRACT()` |
| §107 | **beres** (port 40) | 20 situs `'Error: ' . getMessage()` diganti `BaseController::friendlyError()`: `BusinessRuleException` diteruskan apa adanya (memang ditulis untuk dibaca manusia), sisanya pesan bisnis + detail teknis ke log. Termasuk 9 endpoint JSON yang membocorkan nama tabel & constraint lewat saluran lain |
| §74 XSS & unggahan | **belum** | 1.127 echo tanpa `esc()` di 107 view; `CSPEnabled = false`; unggahan hanya memeriksa MIME kiriman klien (`ExcelImportService.php:56-66`) |
| §141 | **beres** (port 37) | `PERMISSION_MATRIX.md` diturunkan dari rute & data sungguhan. Keputusan atas QC dicatat: perbedaannya ada pada tahap yang boleh dijalankan (§45 + izin `checkups.process`/`process2`), bukan pada cakupan data — dan QC dapat berdiri di kedua pihak, yang ditentukan `subcons.main`. Selisih antara aturan dan data demo dicatat di §7 dokumen itu |
| §124 | **sebagian** | Ada `inventory:reconcile`, `documents:verify-hash`, `documents:relocate` (port 34), `references:validate` (port 36); belum ada `schedule:recalculate-projection`, `audit:check-integrity` |
| §87 | **sebagian** (port 40) | `inventory:reconcile` kini melaporkan stok di luar ledger — 11 material menyimpan saldo tanpa satu pun mutasi, kini terlihat. Memindahkannya ke ledger masih menunggu keputusan siapa pemilik stok global (§88 melarang migrasi saldo sebelum sumber kebenarannya ditetapkan) |
| §75, §76 impor | **sebagian** | Preview, validasi seluruh berkas sebelum commit, deteksi kode ganda, commit transaksional, status DRAFT — semuanya ada dan benar. Yang tidak ada: validasi struktur header (kolom dibaca posisional; berkas dengan kolom bergeser terbaca diam-diam), dan pengikatan company (lihat §5 di atas) |
| §94, §126, §151 | **belum, di branch ini** | `PROJECT_AUDIT_REPORT.md` & `TARGET_REFACTOR_PLAN.md` hanya ada di branch `redesign-code`; `BRANCH_COMPARISON.md:4-5` menautkannya sebagai dokumen pendamping — tautan mati di sini. Dan §7 catatan itu sendiri menyatakan sebagian isinya sudah tak berlaku untuk jalur B |
| §104 | **beres** (port 38) | 3.310 baris kode mati dihapus: `*.legacy.bak` (2.500) + `pricelist_detail.php` yang tak dijangkau apa pun (810) |

### Yang sudah diakui sendiri oleh catatan port — dan terverifikasi benar

`materials.quantity` belum masuk ledger. Ini **satu-satunya** penulisan stok langsung yang
tersisa: `TransactionService.php:70-73` → `MaterialRepository.php:23-26`, tanpa kunci,
memakai float, tanpa baris ledger. (`SecondProductModel::updateQuantity()` dan
`MainProductDetailRepository::adjustQuantity()` juga masih ada tapi nol pemanggil — ranjau
tidur, bukan bug aktif.)

---

## 10. Urutan yang disarankan

Diurutkan berdasar rasio risiko terhadap usaha, bukan berdasar nomor pasal.

**Port 34 — menutup kebocoran** · ringan, dampaknya besar
1. Pindahkan `public/files/` ke luar webroot (`writable/documents/`); arahkan semua tautan view
   ke rute `PdfController` yang sudah dijaga. Penambal sementara: `.htaccess` `Deny from all`.
2. Aktifkan filter `csrf` di `Config/Filters.php`; `tokenRandomize = true`.
3. `CI_ENVIRONMENT = production` untuk lingkungan nyata.

**Port 35 — menutup jendela data ganda** · ringan
4. `UNIQUE INDEX` pada `inventory_movements(document_type, document_id, document_item_id, movement_type)`
   → §102 #8 tertutup di level DB; penerimaan ganda jadi mustahil, bukan sekadar tidak disukai.
5. Pindahkan cek status `DeliveryMaterial.php:539` ke **dalam** transaksi, dengan `FOR UPDATE`.
6. `UNIQUE` pada `transactions.code`, `delivery_materials.code`, `delivery_products.code`.

**Port 36 — menghentikan penghapusan yang merusak jejak** · sedang
7. `deleteTransaction()` memeriksa dokumen turunan lewat `DocumentReferenceService` dan menolak;
   arahkan ke VOID (§19) bila memang tidak ada turunan.
8. `spark references:validate` untuk menemukan referensi menggantung yang sudah terlanjur ada.

**Port 37 — isolasi company sampai tuntas** · sedang–berat
9. Pakai `assertSubcon()`/`applySubconFilter()` di 31 controller yang belum, dimulai dari
   endpoint AJAX yang menerima id dari GET.
10. `subcon_id` impor diambil dari sesi, bukan dari sel Excel.
11. Tulis matriks izin §141 sebagai `docs/audit/PERMISSION_MATRIX.md` — sekaligus memutuskan
    apakah role QC dibedakan atau tidak.

**Port 38 — menghabisi konversi tandingan** · sedang
12. Enam implementasi → `UnitConversionService`; `pricelist_detail.php` mengikuti pola
    `pricelists.php:784-846` yang sudah benar.
13. `Checkup.php:146-147` mengambil pemeriksa dari sesi; lot lewat `DocumentCodeService`.

**Port 39 — indeks & performa** · ringan, terasa langsung
14. Indeks pada `subcon_users.user_id`, `main_product_details(subcon_id, main_product_id)`,
    `transactions(subcon_id, code)`, `transaction_details.transaction_id`, `checkups.transaction_id`.
15. `Dashboard.php:225-350` → satu query `GROUP BY` per grafik.

**Kemudian** pasal yang belum tersentuh (§6, §32, §38, §55, §81) — semuanya penambahan,
bukan perbaikan, jadi tidak mendesak.

**Terakhir**, perbarui `PROJECT_AUDIT_REPORT.md` & `TARGET_REFACTOR_PLAN.md` terhadap
`port-foundation` (§94, §126, §151), atau hapus tautan matinya di `BRANCH_COMPARISON.md:4-5`.

---

## 11. Verifikasi

Rangkaian yang sudah dipakai catatan port selama ini:

```
vendor/bin/phpunit --no-coverage      # 448 test, harus tetap hijau
php spark routes                      # 313 rute
php spark inventory:reconcile         # tidak boleh ada selisih
php spark material:outstanding        # regresi utama port 25 & 28
php spark documents:verify-hash
php spark pricing:audit-units         # pricelist yang belum punya satuan harga
```

Untuk temuan yang sifatnya balapan (penerimaan ganda, lot kembar), test biasa tidak cukup —
yang membuktikan adalah **constraint database**, jadi bentuk testnya "insert kedua harus
ditolak", sama seperti `UnitConversionServiceTest::testDatabaseRejectsDuplicateConversionPair`
yang sudah ada.

Untuk kebocoran PDF: `curl -I http://<host>/files/po_fg/po_fg_1.pdf` harus 403/404, dan
tautan di view harus mengarah ke rute `PdfController`.
