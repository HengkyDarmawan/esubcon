# Perbandingan Dua Jalur Pengembangan

> Dibuat 2026-08-29 setelah `git rebase -i` `redesign-code` ke `cd0700b` dibatalkan karena konflik.
> Dokumen pendamping: [`PROJECT_AUDIT_REPORT.md`](PROJECT_AUDIT_REPORT.md),
> [`TARGET_REFACTOR_PLAN.md`](TARGET_REFACTOR_PLAN.md).

---

## 1. Ringkasan

Dua jalur berpisah dari commit yang sama, `168498a "Update EmployeeModel.php"`:

| | Jalur A — `redesign-code` (`ef1f7ee`) | Jalur B — `cd0700b` |
|---|---|---|
| Commit sejak titik pisah | **6** | **128** |
| Penulis | HengkyDarmawan (sesi audit ini) | abdulrizky |
| Fokus | Memperbaiki fondasi yang salah | Membangun fitur yang belum ada |
| Controller | 21 | **41** |
| Model | 34 | **58** |
| Service | 6 | **17** |
| Repository | 0 | **25** |
| DTO / Enums / Support | 0 | **3 / 9 / 3** |
| Seeder | 2 | **53** |
| Migration | 51 (36 lama + 15 baru) | 25 (1 InitialSchema + 24 baru) |
| Test bisnis | **109** | **0** |

**Keduanya tidak saling menggantikan.** Jalur B jauh lebih lengkap secara fitur; jalur A lebih benar
secara fondasi. Sebagian besar temuan CRITICAL di laporan audit **masih terbuka di jalur B**.

---

## 2. Yang hanya ada di Jalur B (dan jalur A tidak punya)

Ini modul yang laporan audit saya nyatakan "belum ada sama sekali" — ternyata sudah dibangun di sana:

| Modul | Tabel / berkas | Menutup |
|---|---|---|
| **Produksi & QC** | `checkups`, `master_checkups`, `ng_checkups` | §39–§51 |
| **Material Shipment** | `delivery_materials`, `delivery_material_details` | §36 (langkah 10) |
| **Stock Reservation** | `stock_reservations` (+ `released_reason`, `released_at`) | §22 "Reserved" |
| **Retur** | `returs`, `retur_details` | §43 |
| **Restrukturisasi BOM** | `main_boms`, `main_bom_details` | §15 sebagian |
| **Restrukturisasi Pricelist** | `main_pricelists`, `main_pricelist_details`, `main_pricelist_services` | §17 sebagian |
| **Akuntansi** | `CreateAkuntansiTables` | §82 sebagian |
| **Import Excel terstruktur** | `ExcelImportService` + DTO (`ImportHeader`, `ImportDetailRow`) | §75 sebagian |
| **Soft delete + force delete** | beberapa migration | §73 |
| **Enum terpusat** | `app/Enums/` — 9 enum status | §105 |
| **Lapisan Repository** | `app/Repositories/` — 25 berkas | §84 |
| **PDF lengkap** | 7 PDF service (PO FG, PO Material, SJ, GR) | §91 |

`stock_reservations` layak disorot: itu konsep **Reserved** dari §22 yang jalur A sama sekali belum
punya, dan strukturnya benar — ada status, alasan pelepasan, dan waktunya.

---

## 3. Yang hanya ada di Jalur A (dan jalur B tidak punya)

| Perbaikan | Temuan | Status di jalur B |
|---|---|---|
| Tabel `companies` + `company_type` | §3 | **tidak ada** |
| `role_type` (SUPER_ADMIN/PRINCIPAL/SUBCON/QC) | §4 | **tidak ada** |
| `CompanyScopeService` + filter | C-04 | **tidak ada** |
| Dimensi satuan + penolakan KG→PCS | §8 | **tidak ada** |
| Konversi satuan khusus produk/material | §9 | **tidak ada** |
| Base unit / display unit per item | §10, §11 | **tidak ada** |
| `pricing_unit_id` di pricelist | **C-01** | **tidak ada** |
| Snapshot komersial di item transaksi | §14, §82 | **tidak ada** |
| `inventory_movements` + `inventory_balances` | **C-08** | **tidak ada** |
| `document_counters` (nomor anti-balapan) | H-01 | **tidak ada** |
| Selisih & outstanding penerimaan | **C-02**, §25, §26 | **tidak ada** |
| Aritmetika BCMath (bukan float) | §13 | **tidak ada** |
| 109 test bisnis | §100 | **tidak ada** |

---

## 4. Temuan audit: status di kedua jalur

| # | Temuan | Jalur A | Jalur B | Catatan |
|---|---|:--:|:--:|---|
| C-01 | Harga tanpa konversi satuan | **beres** | **terbuka** | `qty × price` masih ada di 8 berkas jalur B, termasuk callback `MaterialOrderDetailModel` yang sama |
| C-02 | GR tidak menambah stok | **beres** | **terbuka** | tidak ada layer penerimaan yang memposting stok |
| C-03 | Rute PDF tanpa auth | **beres** | **terbuka** | 5+ rute `pdf/*` di luar group `auth` |
| C-04 | Tidak ada isolasi antar-subcon | **beres** | **sebagian** | ada penyaringan `subcon_id` di 6 controller, tapi berbasis session ad-hoc, bukan satu engine |
| C-05 | Schedule terduplikasi | **terbuka** | **beres** | pola `status_po = 4` hilang sepenuhnya di jalur B; `createMaterialOrderManual()` kini memanggil `TransactionService::generateMaterialOrder()` tanpa menyalin schedule |
| C-06 | `rand()` di dashboard | terbuka | **terbuka** | `getTotalPO()` masih `rand(10,50)`; 4 kemunculan |
| C-07 | Kuantitas bertipe INT | **beres** (`numeric(20,6)`) | **sebagian** (`numeric(10,2)`) | jalur B memperbaiki tipenya, tapi skala 2 desimal; `finish_goods.quantity` masih `integer` |
| C-08 | Stok tanpa ledger | **beres** | **terbuka** | mutasi langsung tinggal 1 (`Checkup.php`), tapi tidak ada ledger append-only |
| H-01 | Nomor dokumen rawan balapan | **beres** | **terbuka** | |
| §13 | Float untuk uang/stok | **beres** | **terbuka** | `UnitConversionService` jalur B memakai `float` di seluruh API-nya |

### Catatan khusus: `UnitConversionService` jalur B

Kelas itu punya nama sama dengan milik jalur A tetapi perilakunya berbeda pada tiga hal:

1. **Memakai `float`**, bukan string desimal + BCMath (§13).
2. **Tidak memeriksa dimensi** — KG→PCS akan lolos bila ada barisnya (§8).
3. Bila satuan tidak ditemukan, ia **mengembalikan kuantitas apa adanya**:

   ```php
   if ($fromUnit === null || $toUnit === null) {
       return $quantity;   // diam-diam tidak dikonversi
   }
   ```

   §7 dan §149 justru meminta kegagalan yang eksplisit. Nilai yang tidak dikonversi akan mengalir
   ke stok dan harga tanpa ada yang menyadarinya.

Sisi baiknya: ia **melempar exception** ketika aturan konversi tidak ada, dan `pickBomRatio()`
sengaja menolak menebak — dua keputusan yang sejalan dengan dokumen target.

---

## 5. Titik bentrok

Rebase berhenti di tiga berkas, dan ketiganya memang berat:

| Berkas | Kenapa bentrok |
|---|---|
| `app/Config/Routes.php` | A menambah filter `auth`/`companyscope`; B menambah puluhan rute baru |
| `app/Controllers/Transaction.php` | A menambah 9 penjaga scope; B menulis ulang hampir seluruhnya ke service |
| `app/Controllers/Dashboard.php` | A mengganti `'penjahit'` dengan scope service; B menambah query akuntansi |

**Bentrok yang jauh lebih dalam ada di migration.** Jalur B membuang seluruh 36 migration lama dan
menggantinya dengan satu `2025-08-10-000000_InitialSchema.php`. Ke-15 migration jalur A dibangun di
atas 36 migration lama itu. Keduanya **tidak dapat dijalankan berurutan** — bukan konflik teks,
melainkan dua sejarah skema yang berbeda.

---

## 6. Rekomendasi

**Jalur B sebagai basis, perbaikan jalur A di-port ke atasnya.** Alasannya:

- 128 commit fitur jauh lebih mahal untuk dibuat ulang daripada 15 migration fondasi.
- Modul yang hanya ada di B (QC, shipment, reservation, retur, akuntansi) adalah pekerjaan besar.
- Perbaikan jalur A sebagian besar **aditif**: tabel baru dan service baru, bukan penulisan ulang.

Melakukan rebase seperti yang tadi dijalankan **tidak akan berhasil**, karena memaksa 15 migration
jalur A menempel di atas sejarah skema yang sudah dibuang.

### Urutan port yang disarankan

Dikerjakan sebagai commit baru di atas `cd0700b`, bukan sebagai rebase:

| # | Yang di-port | Kenapa lebih dulu | Perkiraan |
|---|---|---|---|
| 1 | `document_counters` + `DocumentCodeService` | berdiri sendiri, nol bentrok | ringan |
| 2 | Rute PDF ke dalam `auth` (C-03) | satu baris per rute | ringan |
| 3 | `companies` + `role_type` + `CompanyScopeService` | dasar semua isolasi | sedang |
| 4 | Dimensi satuan + base unit + konversi per-item | dasar pricing & ledger | sedang |
| 5 | `pricing_unit_id` + snapshot + `PricingService` (C-01) | butuh #4 | sedang |
| 6 | `inventory_movements` + `InventoryService` (C-08) | butuh #4; harus diselaraskan dengan `stock_reservations` milik B | berat |
| 7 | Selisih & outstanding penerimaan (C-02) | butuh #6 | sedang |
| 8 | 109 test | mengunci semuanya | sedang |

Nomor 6 yang paling perlu kehati-hatian: jalur B sudah punya `stock_reservations` dan
`material_transactions`. Ledger jalur A harus **melengkapi**, bukan menduplikasi — `stock_reservations`
mengisi konsep Reserved (§22) yang justru belum ada di jalur A.

### Yang perlu dikonfirmasi pemilik proyek

1. Apakah `cd0700b` memang jalur yang dilanjutkan, atau ada jalur ketiga?
2. Apakah `redesign-database` (terlihat di riwayat merge B) masih hidup?
3. Database `subcon` saat ini memuat skema jalur A. Menjalankan `InitialSchema` jalur B di atasnya
   akan bentrok — perlu database bersih atau langkah penyelarasan tersendiri.

---

## 7. Catatan atas laporan audit

`PROJECT_AUDIT_REPORT.md` dikerjakan terhadap commit `fd02fb8`, yaitu jalur A. Beberapa
kesimpulannya **tidak berlaku untuk jalur B**, terutama:

- "Production Run, QC bertingkat, NG/reject: belum ada sama sekali" — **sudah ada** di jalur B
  (`checkups`, `ng_checkups`, `master_checkups`).
- "Tidak ada layer service" — jalur B punya 17 service dan 25 repository.
- "Nol test bisnis" — masih benar untuk jalur B.

- "Schedule terduplikasi saat membuat material order" (C-05) — **sudah diperbaiki** di jalur B.

Yang **tetap berlaku untuk kedua jalur**: C-01, C-02, C-03, C-06, H-01, dan §13 (float). Ini
memperkuat kesimpulan bahwa perbaikan jalur A tetap dibutuhkan, hanya saja tempatnya di atas
jalur B.

Konsekuensi praktis: **langkah 5 tidak perlu dikerjakan lagi.** C-05 — satu-satunya alasan langkah
itu diprioritaskan — sudah selesai di jalur B. Yang tersisa dari langkah 5 hanyalah
`document_references` (§64) untuk referensi dokumen jamak, dan itu lebih tepat dikerjakan setelah
penggabungan.

---

## 8. Status Port ke Jalur B (2026-08-29)

Branch kerja: **`port-foundation`**, bercabang dari `cd0700b`.
Database kerja: **`subcon_b`**; database test: **`subcon_b_test`** (keduanya terpisah dari `subcon`
milik jalur A, yang tetap utuh).

### Port 1 — Document Code Generator (H-01) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-100000_CreateDocumentCountersTable.php` | baru |
| `app/Config/DocumentCodes.php` | baru |
| `app/Services/DocumentCodeService.php` | baru |
| `app/Support/ServiceFactory.php` | + `documentCodeService()` |
| 6 model | generator dialihkan ke service |
| `tests/database/DocumentCodeServiceTest.php` | baru — 16 test |

Jalur B ternyata punya **6 generator aktif**, bukan 5 seperti jalur A: bertambah `DLVMT`
(surat jalan material), `DLVFG` (surat jalan FG), dan `RTR` (retur). Format lama dipertahankan
persis, termasuk `DLVFG` yang memakai 5 digit sementara yang lain 6 (§62 mengizinkan penamaan mapan
tetap dipakai).

Penghitung **di-backfill dari dokumen yang sudah ada** saat migration dijalankan, sehingga penomoran
melanjutkan — bukan mengulang dari 1 dan menabrak data seeder.

Port ini mengikuti konvensi jalur B, bukan memaksakan konvensi jalur A: `declare(strict_types=1)`,
constructor promotion, named arguments, `LoggerInterface` di-inject, exception lewat
`NotFoundException::forEntity()` dan `BusinessRuleException::ruleViolation()`, serta pendaftaran
lewat `ServiceFactory::memo()`.

**Uji konkurensi**, 6 proses paralel × 25 nomor:

| | Pola lama | Sekarang |
|---|---:|---:|
| Nomor terbit | 150 | 150 |
| Nomor unik | 40 | **150** |
| Nomor kembar | 110 | **0** |

Hasil baru berurutan rapat `DLVMT000001`–`DLVMT000150`.

### Port 2 — Rute PDF tanpa autentikasi (C-03) · selesai

Jalur B punya **8 rute PDF** di luar seluruh group berfilter (jalur A hanya 1), ditambah
`create-material-order` yang juga terbuka. Kesembilannya kini memakai `'filter' => 'auth'`.

`cron/expiry-check` sengaja **tidak** disentuh — endpoint itu memang dijaga token sendiri.

Pemeriksaan **kepemilikan** dokumen per subcon belum ada; itu menyusul bersama port
`CompanyScopeService` (port 3). Untuk saat ini akses anonim sudah tertutup.

### Temuan baru pada jalur B

**Rangkaian migration tidak dapat berjalan di database bersih.**
`2026-06-30-000003_FixCheckupPermissions` menyisipkan permission yang merujuk baris `menus` hasil
**seeder**, sehingga `php spark migrate` gagal di tengah dengan pelanggaran foreign key. Urutan yang
benar adalah:

```
php spark migrate            # berhenti setelah 21 dari 24 migration
php spark db:seed DatabaseSeeder
php spark migrate            # menyelesaikan 3 sisanya
```

Ini melanggar §96 (migration harus dapat dijalankan berurutan) dan menyulitkan setup lingkungan
baru maupun CI. Akibat praktisnya, `DocumentCodeServiceTest` memakai `$migrate = false` dan
bergantung pada database test yang disiapkan sekali di muka — didokumentasikan di dalam berkas
testnya.

**Empat generator mati** (`MaterialModel`, `PricelistModel`, `ProductModel`, `SubconModel`) punya
`generateCode()` lengkap tetapi tidak terdaftar di `$beforeInsert`, sama seperti di jalur A.
Sengaja dibiarkan agar diff port tetap kecil; pembersihannya terpisah.

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 3 | `companies` + `role_type` + `CompanyScopeService` | C-04 | dasar semua isolasi; sekaligus melengkapi port 2 dengan cek kepemilikan |
| 4 | Dimensi satuan + base unit + konversi per-item | §8–§11 | `UnitConversionService` jalur B perlu diselaraskan: ia memakai `float` dan mengembalikan kuantitas apa adanya bila satuan tidak ditemukan |
| 5 | `pricing_unit_id` + snapshot + `PricingService` | C-01 | butuh #4 |
| 6 | `inventory_movements` + `InventoryService` | C-08 | butuh #4; harus melengkapi `stock_reservations` milik jalur B, bukan menduplikasi |
| 7 | Selisih & outstanding penerimaan | C-02 | butuh #6 |

### Port 3 — Company Scope & Auth (C-04) · selesai

**Keputusan desain: tidak menambahkan tabel `companies`.**

Jalur B ternyata **sudah memodelkan PT IRC** lewat kolom `subcons.main`:

```
#1  SC000003  PT. IRC INOAC INDONESIA   main=1
#2  SC000002  YONGAN INDOMAJU           main=0
#35 WKI       PT WASA KHARISMA          main=0
#37 NEXA-001  PT NEXA                   main=0
```

Menambahkan tabel `companies` dari jalur A akan menciptakan model kedua untuk pertanyaan yang sama —
persis yang dilarang §149. `CompanyScopeService` karena itu dibangun **di atas** `subcons.main`, dan
`role_type` melengkapi, bukan menggantikan: `main` menjawab "perusahaan mana", `role_type` menjawab
"boleh berbuat apa".

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-110000_AddRoleTypeToRoles.php` | baru |
| `app/Services/CompanyScopeService.php` | baru |
| `app/Controllers/BaseController.php` | + `scope()`, `denyUnlessSubcon()` |
| `app/Support/ServiceFactory.php` | + `companyScopeService()` |
| `app/Controllers/Transaction.php` | + 13 penjaga kepemilikan |
| `app/Controllers/PdfController.php` | + 8 penjaga + 3 helper resolusi subcon |
| `Dashboard`, `Product`, `Service`, `TransactionMaterial`, `TransactionService` | keputusan akses pindah dari session ke service |
| `DeliveryMaterialModel`, `DeliveryProductModel` | idem |
| `tests/database/CompanyScopeServiceTest.php` | baru — 16 test |

Backfill `role_type` mempertahankan perilaku hari ini: `admin` → SUPER_ADMIN, `penjahit` → SUBCON,
`admin_checkup2`/`admin_checkup3` → QC. Peran yang tidak dikenali dibiarkan NULL dan diperlakukan
sebagai tidak berhak, bukan ditebak.

**Dua kelemahan yang ditutup:**

1. **Keputusan akses diambil dari session.** `if (session()->get('main') == 0)` muncul di 9 tempat,
   dan session diisi sekali saat login lalu tidak pernah diverifikasi ulang. Service membaca dari
   database, sehingga perubahan hak berlaku seketika. Diuji lewat
   `testSessionCannotEscalateScope()`: menyetel `session('main') = 1` **tidak** memperluas akses.

2. **Penyaringan hanya pada DAFTAR, bukan akses berbasis ID.** Inilah C-04 yang sebenarnya.
   `Transaction::view/edit/update/delete/restore/destroy/cancel/updateStatus/material*` dan seluruh
   endpoint PDF mengambil dokumen apa pun yang ID-nya ditebak. Kini 21 endpoint memeriksa
   kepemilikan; pesan penolakan sengaja tidak membedakan "tidak ada" dan "bukan milik Anda" supaya
   keberadaan dokumen subcon lain tidak dapat diintip.

Port ini melengkapi port 2: rute PDF kini tertutup untuk anonim **dan** untuk subcon lain.

**Catatan:** `session('main')` masih dipakai di 8 tempat pada view untuk menyembunyikan/menampilkan
elemen UI. Itu murni tampilan dan tidak menentukan akses — §5 mengizinkannya selama penegakan ada di
sisi server, yang kini terpenuhi. Penyelarasannya bisa menyusul.

**Temuan tambahan:** `tests/database/ExampleDatabaseTest.php` bawaan CI4 memakai `$refresh` default,
yang me-regress seluruh skema sebelum tiap test dan merontokkan database untuk test lain. Karena
rangkaian migration jalur ini tidak dapat dijalankan ulang sendiri (butuh seeder di tengah), efeknya
fatal. `$refresh = false` ditambahkan.

### Ringkasan sejauh ini

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (37 tests, 84 assertions)
git diff --stat cd0700b            → 20 berkas
```

| Temuan | Status di `port-foundation` |
|---|---|
| H-01 nomor dokumen rawan balapan | **beres** |
| C-03 rute PDF tanpa auth | **beres** |
| C-04 isolasi antar-subcon | **beres** |
| C-01, C-02, C-06, C-08, §13 | masih terbuka |

### Port 4 — Dimensi Satuan, Satuan Dasar, Konversi per Item (§8–§11, §13, §14) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-120000_CreateUnitDimensions.php` | baru |
| `app/Services/UnitConversionService.php` | jalur ketat ditambahkan; satu bug arah diperbaiki |
| `UnitModel`, `ProductModel`, `MaterialModel` | + kolom baru |
| `tests/database/UnitConversionServiceTest.php` | baru — 23 test |

**Yang ditambahkan:** `unit_dimensions` (WEIGHT/LENGTH/QUANTITY/VOLUME), `units.dimension_id` +
`is_base`, `product_unit_conversions` (aturan khusus item, mendukung produk maupun material,
ber-masa berlaku), `base_unit_id`/`display_unit_id` pada `products` dan `materials`, presisi
`unit_conversions.ratio` naik ke `numeric(20,6)`, plus UNIQUE pasangan konversi dan CHECK rasio
positif.

**Service kini punya dua jalur, dan itu disengaja:**

- *Jalur lama* (`convertByUnitNames`, `pickBomRatio`) — dipakai `AbstractTransactionService` dan
  `TransactionMaterialService`. Perilakunya dipertahankan agar pemanggil tidak berubah.
- *Jalur ketat* (`convertForItem`, `toBaseFor`, `getFactorSnapshotForItem`) — untuk kode baru.
  BCMath (§13), memeriksa dimensi (§8), mendukung aturan khusus item (§9), menyediakan snapshot (§14),
  dan merangkai konversi lewat satuan perantara (TON → KG → GRAM).

Jalur lama masih memakai `float` karena mengubah tanda tangannya berarti menyentuh seluruh rantai
pemanggil sekaligus; konversi bertahap ini menjaga perubahan tetap dapat ditinjau (§147).

#### Dua bug nyata yang ditemukan dan ditutup

**1. `convertByUnitNames()` arahnya TERBALIK.**

Semantik data dikonfirmasi dari tiga sisi — label form ("Ratio (From)" / "Ratio (To)"), isi tabel,
dan kewajaran fisiknya:

```
12 pcs = 1 lusin        1 kg = 1000 gram        1 Karung = 25 kg
```

Artinya konversi dari `unit_id` ke `unit_id2` harus mengalikan dengan `ratio2/ratio`. Rumusnya
memakai `ratio/ratio2`, dan arah baliknya pun tertukar.

Pemanggilnya adalah jalur **penerimaan material** di `AbstractTransactionService`, yang mengubah
stok. Menerima 1 kg akan tercatat sebagai **0,001 gram** alih-alih 1000 gram — meleset sejuta kali.
Dikunci oleh `testLegacyConversionDirectionMatchesDataSemantics()` dan
`testLegacyAndStrictPathsAgree()`.

**2. Satuan tak dikenal diam-diam lolos tanpa konversi.**

```php
if ($fromUnit === null || $toUnit === null) {
    return $quantity;   // dipakai sebagai stok apa adanya
}
```

Salah ketik nama satuan atau satuan yang terhapus menghasilkan angka tak terkonversi yang langsung
menjadi stok. §7 dan §149 meminta kegagalan eksplisit; kini melempar `BusinessRuleException`.

#### Keputusan: tidak menolak konversi lintas dimensi yang sudah ada

Data memuat `1 Karung = 25 kg` — lintas dimensi (QUANTITY → WEIGHT), tetapi aturan bisnis yang sah.
Yang keliru hanyalah tempatnya: ia berlaku global padahal semestinya melekat pada item tertentu (§9).

Menambahkan trigger penolak seperti pada jalur A akan mematikan data yang sedang dipakai. Karena itu
migration ini **aditif**: konversi lintas dimensi yang ada tetap berfungsi, `product_unit_conversions`
disediakan sebagai rumah yang benar, dan pemeriksaan ketat hanya berlaku di jalur baru. Baris lintas
dimensi dilaporkan ke log agar dapat dipindahkan secara sadar.

#### Temuan yang TIDAK diperbaiki (perlu konfirmasi pemilik proyek)

`pickBomRatio()` mengembalikan `uc_ratio2` lebih dulu, lalu pemanggilnya membagi dengan nilai itu
untuk mengubah satuan BOM ke satuan stok. Dengan bentuk join `uc2.unit_id = stock_unit` dan
`uc2.unit_id2 = bom_unit`, faktor yang benar adalah `ratio/ratio2` — sehingga membagi dengan `ratio2`
saja **hanya benar ketika `ratio = 1`**.

Pada data saat ini hanya baris `12 pcs = 1 lusin` yang punya `ratio ≠ 1`, jadi dampaknya belum
terlihat. Tidak saya ubah karena jalur BOM punya semantik sendiri dan mengubahnya tanpa konfirmasi
berisiko merusak alur yang sedang berjalan.

#### Temuan tambahan

`tests/database/ExampleDatabaseTest.php` bawaan CI4 menumpuk baris seedernya setiap run begitu
`$refresh` dimatikan (3 → 6 → 9 → …), sehingga assertion-nya gagal pada run kedua. Tabelnya kini
dikosongkan di `setUp()` — assertion aslinya tidak dilemahkan. Suite diverifikasi stabil pada dua
run berturut-turut.

### Ringkasan setelah Port 4

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (60 tests, 114 assertions)
git diff --stat cd0700b            → 23 berkas, +898/-149
```

| Temuan | Status setelah Port 4 |
|---|---|
| H-01 nomor dokumen rawan balapan | **beres** |
| C-03 rute PDF tanpa auth | **beres** |
| C-04 isolasi antar-subcon | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| §13 float pada jalur baru | **beres** (jalur lama menyusul) |
| Arah konversi terbalik | **beres** (temuan baru) |
| C-01 harga tanpa konversi satuan | berikutnya (port 5) |
| C-02, C-06, C-08 | masih terbuka |

### Port 5 — Nilai Komersial & Satuan Harga (C-01) · selesai

`PricingService` dan migration snapshot-nya sudah ditulis di sesi sebelumnya, tetapi **belum satu
baris pun yang benar-benar melewatinya.** Dua sambungan putus:

1. **Tidak ada kode yang mengisi `pricelists.pricing_unit_id`.** Kolomnya ada di database, tetapi
   tidak masuk `PricelistModel::$allowedFields`, tidak ada di form, dan tidak ada di template
   import — jadi `insert()` membuangnya diam-diam.
2. **`AbstractTransactionService` tidak pernah mengoper `$pricingUnitId`.** Nilainya dihitung di
   baris 619, dipakai untuk satu `logger->warning`, lalu berhenti di situ.
   `MaterialOrderDetailRepository::recordLine()` menerima parameter itu sejak awal — tidak ada
   pemanggil yang mengisinya.

Akibatnya jalur ketat lengkap tetapi mati: setiap PO material tetap memakai `qty × price`.

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-140000_AddCompoundPriceUnitToPricelists.php` | baru |
| `app/Database/Migrations/2026-08-29-150000_FixMaterialOrderDetailMoneyTypes.php` | baru |
| `app/Services/UnitConversionService.php` | + `factorMatrix()` |
| `app/Services/AbstractTransactionService.php` | `pricingUnitId` dioper ke `recordLine()` |
| `app/Models/PricelistModel.php`, `MainPricelistDetailModel.php` | + kolom satuan di `$allowedFields` |
| `app/Models/MaterialOrderModel.php` | `getOrdersByPO()` ikut mengambil snapshot |
| `app/Controllers/Pricelist.php` | + `withServerComputedPrices()`, validasi, kolom satuan pada import & template |
| `app/Controllers/Dashboard.php` | kirim `units` + `unitFactors` ke layar pricelist |
| `app/Views/dashboards/pricelists.php` | 3 select satuan; 6 salinan rumus JS → 1 pratinjau |
| `app/Views/pdf/po_material.php` | membaca snapshot, berhenti menghitung ulang dari master |
| `app/Commands/PricingAuditUnits.php` | baru — `spark pricing:audit-units` |
| `tests/database/PricingServiceTest.php` | baru — 15 test |
| `tests/database/MaterialOrderPricingTest.php` | baru — 3 test |

#### Tiga harga, tiga satuan — bukan satu

Kekeliruan yang hampir terjadi saat port ini: memperlakukan `pricing_unit_id` sebagai "satuan
harga" tunggal. `pricelists` sebenarnya menyimpan **dua harga yang berbeda**, dan §11 memang
memisahkannya:

| Kolom | Artinya | Satuannya |
|---|---|---|
| `price` ("Harga Compd") | biaya bahan baku, hanya untuk menyusun `harga_material_pcs_incld_waste_5` | `compound_unit_id` — **kolom baru** |
| `grand_total_price_per_pcs` | harga yang disepakati; **inilah** yang dibaca sebagai harga PO material | `pricing_unit_id` |
| `berat_bahan_pcs` | berat per pcs | `berat_unit_id` |

Migration 130000 hanya menyediakan rumah untuk satuan yang kedua. Satuan yang pertama belum punya
tempat, padahal justru itu yang dipakai rumus `/1000` yang di-hardcode. Karena 130000 sudah
dijalankan, kolomnya ditambahkan lewat migration baru (140000), bukan dengan menyunting migration
yang sudah terpakai (§96).

Label form lama menyimpan asumsinya sebagai teks — "Harga Compd **(Kg)**", "Berat Bahan/pcs
**(Gr)**". Ketiga label itu kini menjadi pilihan yang tersimpan sebagai data.

#### Rumus yang hidup di JavaScript

Berkas view memuat **enam salinan** dari:

```js
let vall = (price * berat_bahan_pcs) / 1000 * 1.05
```

`/1000` adalah konversi GRAM→KG yang di-hardcode (§137), dan nilainya dikirim ke server sebagai
POST lalu disimpan apa adanya — siapa pun yang mengirim form langsung dapat menuliskan angka apa
pun ke kolom harga.

Sekarang: server **menghitung ulang** `harga_material_pcs_incld_waste_5` dan `total_price_per_pcs`
lewat `PricingService`, mengabaikan nilai POST-nya (§108). JavaScript tinggal pratinjau, dan
faktornya pun **dibaca** dari `UnitConversionService::factorMatrix()`, tidak dihitung sendiri (§7).
Bila pasangan satuannya tidak sah, pratinjau dikosongkan alih-alih menampilkan angka tebakan.

`grand_total_price_per_pcs` sengaja tidak dihitung server: itu harga yang disepakati, bukan nilai
turunan.

Tiga blok JS lama untuk modal edit/detail juga terbukti membaca field yang salah — bergeser satu
posisi, sehingga `harga_proses_pcs` diisi dari `harga_material_pcs_incld_waste_5`. Ikut hilang
bersama penyatuan itu.

#### PDF berhenti berubah sendiri

`getOrdersByPO()` mengambil `grand_total_price_per_pcs` lewat subquery ke master harga yang
**berlaku saat ini**, dan `po_material.php` mengalikannya dengan kuantitas transaksi. Artinya
dokumen yang sudah terbit ikut berubah nilainya setiap master harga diperbarui — persis yang
dilarang §67, §91, dan §143.

Kini bila baris punya snapshot, PDF memakai `subtotalFromSnapshot()`: kuantitas sudah dalam satuan
harga, harganya harga saat dokumen terbit, dan master tidak disentuh. Dokumen legacy tanpa snapshot
tetap memakai jalur lama (§146). Satuan harga ikut ditampilkan agar angkanya terbaca tanpa menebak.

#### Temuan baru: uang bertipe INTEGER menghalangi perbaikannya

`material_order_details.unit_price` dan `total_price` bertipe **INTEGER**. Selama subtotal dihitung
`qty × price` dengan keduanya bulat, ini hanya soal presisi. Begitu §12 dijalankan, hasilnya
menjadi pecahan dan PostgreSQL **menolak menyimpannya**:

```
ERROR: invalid input syntax for type integer: "20000.00"
```

Jadi kolom ini bukan sekadar kurang presisi (§13), melainkan penghalang nyata bagi perbaikan C-01.
Ditemukan oleh `MaterialOrderPricingTest`, bukan oleh pembacaan kode — jalur itu memang belum
pernah dijalankan sekali pun. Diperbaiki di migration 150000; INTEGER → NUMERIC(15,2) memperlebar,
tidak memotong.

#### Backfill sengaja tidak dilakukan

13 pricelist yang ada belum bersatuan, 12 di antaranya berharga > 0. Menebak satuannya berarti
mengarang angka settlement, dan §144 justru meminta masalah datanya dilaporkan lebih dulu.
`spark pricing:audit-units` yang menampilkan sisanya; pengisiannya lewat layar Pricelist.

Selama satuan belum diisi, perilaku lama dipertahankan utuh dan dicatat ke log — dikunci oleh
`testRecordLineWithoutPricingUnitKeepsLegacyBehaviour()`, supaya tidak ada keadaan
setengah-diperbaiki yang lebih sulit dibaca daripada keduanya.

#### Yang TIDAK dikerjakan

- **`TransactionService.php:234`** — `qty * price` untuk transaksi **jasa**. Pricelist jasa
  (`main_pricelist_services`) belum punya kolom satuan sama sekali, jadi memperbaikinya berarti
  menambah model data baru; pekerjaan tersendiri.
- **`MainPricelistDetail`** — `create()`/`update()` menetapkan seluruh komponen harga ke `0` dan
  hanya menyimpan `total_price`; tidak ada form komponen harga untuk dipasangi satuan. Kolomnya
  sudah dibuka di model agar tidak terbuang diam-diam ketika layarnya menyusul.
- **`mo_det.material_id` bermakna ganda** — jalur BOM menulis `materials.id`, sementara
  `addOthersMaterial()` menulis `main_product_details.id`, dan PDF menjoin ke
  `main_product_details`. Ambiguitas lama, di luar cakupan port ini, tetapi perlu diselesaikan
  sebelum ledger (port 6).
- **`pricelists.created_by`/`updated_by`** dikirim controller tetapi tidak ada di `$allowedFields`,
  jadi selalu terbuang. Dibiarkan agar diff port tetap kecil.

### Ringkasan setelah Port 5

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (78 tests, 164 assertions)
git diff --stat cd0700b            → 31 berkas, +1509/-276
```

| Temuan | Status setelah Port 5 |
|---|---|
| H-01 nomor dokumen rawan balapan | **beres** |
| C-03 rute PDF tanpa auth | **beres** |
| C-04 isolasi antar-subcon | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| Arah konversi terbalik | **beres** (temuan baru) |
| **C-01 harga tanpa konversi satuan** | **beres** — menunggu satuan diisi pada 12 pricelist |
| §67/§91/§143 PDF menghitung ulang dari master | **beres** (PO Material; PDF lain menyusul) |
| §13 uang bertipe INTEGER | **beres** pada `material_order_details` (temuan baru) |
| §13 float pada jalur konversi lama | masih terbuka |
| C-02, C-06, C-08 | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 6 | `inventory_movements` + `InventoryService` | C-08 | harus melengkapi `stock_reservations` milik jalur B, bukan menduplikasi; selesaikan dulu ambiguitas `mo_det.material_id` |
| 7 | Selisih & outstanding penerimaan | C-02 | butuh #6 |

### Port 6 — Buku Besar Persediaan (C-08) · selesai sebagian

Stok hidup HANYA sebagai satu angka yang dapat ditimpa, `main_product_details.quantity`, dan diubah
dari sepuluh tempat berbeda. Tidak ada satu pun cara menjawab pertanyaan paling dasar: *kenapa
stoknya segini?*

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-160000_CreateInventoryMovements.php` | baru |
| `app/Database/Migrations/2026-08-29-170000_AddDeliveryAndReversalMovementTypes.php` | baru |
| `app/Enums/InventoryMovementType.php` | baru — 12 jenis mutasi |
| `app/Services/InventoryService.php` | baru |
| `app/Commands/InventoryReconcile.php` | baru — `spark inventory:reconcile` |
| `app/Controllers/Checkup.php` | 3 mutasi langsung → ledger |
| `app/Controllers/DeliveryMaterial.php`, `DeliveryProduct.php` | 8 mutasi langsung → ledger |
| `app/Services/TransactionMaterialService.php` | penerimaan material → ledger |
| `app/Services/AbstractTransactionService.php`, `TransactionService.php` | rujukan dokumen ikut dioper |
| `app/Repositories/MainProductDetailRepository.php` | `adjustQuantity()` ditandai deprecated + memperingatkan |
| `app/Controllers/Dashboard.php` | C-06 — `rand()` diganti query nyata |
| `tests/database/InventoryServiceTest.php` | baru — 12 test |

#### Ledger sebagai sumber kebenaran, saldo sebagai proyeksi

`inventory_movements` bersifat **append-only** — sengaja tanpa `updated_at`. Koreksi dilakukan
dengan mutasi lawan (`REVERSAL`), bukan dengan menyunting sejarah (§66, §73).
`main_product_details.quantity` tetap ada sebagai proyeksi/cache (§123), sehingga seluruh layar dan
laporan yang membacanya hari ini tidak perlu berubah sekaligus (§146). Keduanya ditulis dalam satu
transaksi, dengan baris saldo dikunci `FOR UPDATE` lebih dulu (§72).

Saldo yang ada **tidak di-reset** (§88). Setiap baris stok tak-nol mendapat satu mutasi
`OPENING_BALANCE`, sehingga sejak menit pertama berlaku `SUM(base_qty) = quantity` — terbukti oleh
`spark inventory:reconcile`. Riwayat sebelum titik itu memang tidak dapat direkonstruksi, dan §103
melarang berpura-pura sebaliknya.

Kuantitas disimpan **bertanda** (positif menambah, negatif mengurangi), bukan sebagai kolom
masuk/keluar terpisah — supaya penjumlahannya tidak dapat salah arah. Penjaga arah menolak
`MATERIAL_RECEIPT` bernilai negatif dan sejenisnya, karena tanda yang tertukar menggerakkan stok ke
arah yang salah tanpa ada yang menyadarinya.

#### Tiga bug yang ditemukan saat memindahkan jalurnya

**1. Kekurangan stok dijepit menjadi nol.** `DeliveryProduct::adjustStock()`:

```php
$newQty = max((float) $row['quantity'] + $delta, 0);
```

Selisihnya menguap: angka di layar terlihat wajar padahal barang yang seharusnya ada tidak pernah
ada. §60 meminta selisih fisik dicatat sebagai penyesuaian yang bernama.

**2. Pengeluaran material dilewati diam-diam ketika stok kurang.** `Checkup::create()`:

```php
$newQty = $detail['quantity'] - ($bomQty * $total_production);
if ($newQty >= 0) { ...update... }
```

Ketika stok tidak cukup, pengurangannya **dilewati sepenuhnya** — produksi tetap jalan, material
tetap terpakai, tetapi stok di sistem tidak bergerak sama sekali. Lebih buruk daripada penjepitan
nomor 1, karena tidak menyisakan bekas apa pun.

**3. Baca-ubah-tulis tanpa kunci di seluruh sepuluh titik.** Dua permintaan bersamaan membaca saldo
yang sama lalu keduanya menulis; mutasi yang kalah hilang tanpa bekas (§72).

Ketiganya kini ditutup oleh satu pintu masuk yang mengunci, memvalidasi, dan mencatat.

#### C-06 — angka dashboard yang dikarang

```php
private function getTotalPO($dateFrom, $dateTo)
{
    $days = (strtotime($dateTo) - strtotime($dateFrom)) / (60 * 60 * 24);
    return (int)($days * 2.5) + rand(10, 50);
}
```

Nilainya berubah setiap halaman dimuat ulang, tidak berhubungan dengan data apa pun, dan ikut
menghitung `totalDifference` yang ditampilkan sebagai selisih PO vs pengiriman. Grafik trennya juga
diisi `rand()`, sehingga menggambar pola yang tidak pernah terjadi.

Kini dihitung dari `transactions` dan surat jalan berstatus `confirm` — dengan scope perusahaan
tetap dihormati (§5). Angka yang terlihat meyakinkan tetapi tidak berdasar lebih berbahaya daripada
kolom kosong.

#### Yang BELUM dipindahkan — dan kenapa

**`ReturModel::confirm()` sengaja tidak disentuh.** Jalur itu memuat dua kekeliruan yang perlu
keputusan pemilik proyek lebih dulu, dan menebaknya berarti mengarang aturan bisnis ketiga (§149):

1. **Tabel yang dituju keliru.** Barisnya dicari lewat
   `where('main_product_details.id', $detail['product_id'])`, tetapi ditulis dengan
   `$mainProductModel->update($detail['product_id'], ...)` — yaitu ke `main_products`, memakai id
   milik `main_product_details`. Baris yang ter-update adalah baris lain yang kebetulan ber-id sama.
2. **Insert ke kolom yang tidak ada.** Cabang `else`-nya menyisipkan `subcon_id` dan `is_active` ke
   `main_products`, padahal tabel itu tidak punya kedua kolom tersebut — hasilnya baris master
   produk tanpa pemilik, berkuantitas negatif.

Selama belum dipindahkan, setiap retur akan membuat proyeksi berbeda dari ledger. Itu **terlihat**,
bukan diam-diam: `spark inventory:reconcile` akan melaporkannya. Itu justru gunanya.

**`TransactionService::applyReceivedQuantity()`** memperbarui `materials.quantity` — stok global
tanpa pemilik, konsep yang berbeda dari stok per subcon di ledger. Menggabungkan keduanya tanpa
memutuskan mana yang benar juga termasuk mengarang aturan ketiga.

**Konsep Reserved (§22)** belum disambungkan. Jalur B sudah punya `stock_reservations` dengan
struktur yang benar; ledger ini melengkapinya di sisi On Hand, bukan menggantikannya. Menyatukan
`Available = On Hand - Reserved` adalah langkah tersendiri.

**Ambiguitas `mo_det.material_id`** (jalur BOM menulis `materials.id`, `addOthersMaterial()` menulis
`main_product_details.id`) masih ada dan perlu diselesaikan sebelum ledger dapat mencakup seluruh
jalur material.

### Ringkasan setelah Port 6

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (90 tests, 194 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 6 |
|---|---|
| H-01 nomor dokumen rawan balapan | **beres** |
| C-03 rute PDF tanpa auth | **beres** |
| C-04 isolasi antar-subcon | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** — menunggu satuan diisi pada 12 pricelist |
| §67/§91/§143 PDF menghitung ulang dari master | **beres** (PO Material) |
| §13 uang bertipe INTEGER | **beres** pada `material_order_details` |
| **C-06 angka dashboard dikarang `rand()`** | **beres** |
| **C-08 stok tanpa ledger** | **sebagian** — 12 dari 14 jalur; retur & `materials` tersisa |
| §60 kekurangan stok dijepit/dilewati | **beres** (dua temuan baru) |
| §13 float pada jalur konversi lama | masih terbuka |
| C-02 selisih & outstanding penerimaan | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek atas dua kekeliruan di `ReturModel` |
| 7 | Selisih & outstanding penerimaan | C-02 | ledger sudah siap menopangnya |
| 8 | `Available = On Hand - Reserved` | §22 | menyambungkan ledger dengan `stock_reservations` milik jalur B |

### Port 7 — Selisih & Sisa Kewajiban Penerimaan (C-02) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-180000_AddBaseQtyToDeliveryMaterialDetails.php` | baru |
| `app/Services/MaterialReceiptService.php` | baru |
| `app/Commands/MaterialOutstanding.php` | baru — `spark material:outstanding` |
| `app/Controllers/DeliveryMaterial.php` | qty kirim ikut disimpan dalam satuan dasar |
| `app/Models/DeliveryMaterialDetailModel.php` | kolom satuan dibuka |
| `tests/database/MaterialReceiptServiceTest.php` | baru — 11 test |

#### Tiga pertanyaan yang sebelumnya tidak ada jawabannya

**1. Berapa yang benar-benar diterima?**
`material_order_details.quantity_received` hanya pernah diisi oleh seeder dan satu form edit manual.
Alur penerimaan yang sesungguhnya — `DeliveryMaterial::confirm()` — tidak pernah menyentuhnya. Ada
pula layar kedua (`MaterialOrder::receipt`) yang menulis ke `material_receipts`, tetapi tabel itu
**kosong**: 0 baris, tidak pernah dipakai.

Akibatnya pada data yang ada, **setiap** baris PO berbunyi `completed` dengan
`quantity_received = quantity_ordered` — termasuk baris yang surat jalannya mencatat kurang.

**2. Berapa selisihnya?**
`delivery_material_details` menyimpan dua kuantitas dalam **dua satuan berbeda**:

```
qty          -> satuan kirim   (mis. KG)
qty_received -> satuan gudang  (mis. GRAM)
```

Rumus §25 `Variance = Shipped − Received` karena itu menghasilkan angka tak bermakna. Pada data yang
ada, `kirim 200 / terima 200000` adalah kuantitas yang **sama** tetapi terbaca sebagai kelebihan
199.800; sebaliknya `kirim 400 / terima 350` memang kekurangan 50 dan tidak tercatat di mana pun.

**3. Berapa sisa kewajiban IRC?**
§26 menyatakan `Outstanding = Approved − Total Diterima`. Tidak ada satu pun tempat yang
menghitungnya.

#### Diturunkan, bukan disimpan

`MaterialReceiptService` menghitung ketiganya saat diminta, dari kejadian yang mendasarinya (§71).
Menambah kolom `outstanding` yang dapat ditimpa dari banyak tempat akan mengulang persis masalah
yang baru ditutup pada C-08.

Status baris PO juga **diturunkan** (`AWAITING_RECEIPT` / `PARTIALLY_RECEIVED` / `FULFILLED`) dan
ditampilkan berdampingan dengan status tersimpan, sehingga baris yang mengaku selesai padahal
kurang langsung terlihat. Nilai komersial PO tidak ikut turun (§27): material yang kurang tetap
terutang.

#### Kesalahan yang saya buat dan perbaiki di tengah jalan

Backfill `qty_base` versi pertama menyimpulkan satuan kirim dari `material_order_details.unit1`.
Itu **keliru**: `delivery_material_details.qty` tidak selalu berasal dari baris PO — alur form
`DeliveryMaterial::create()` mengisinya dengan angka yang diketik operator dalam satuan tampilan.
Hasilnya dua baris ber-`qty = 200` dianggap gram padahal baris PO-nya `200000 gram`, sehingga
kekurangan penerimaannya hampir seluruhnya menghilang.

Karena `unit_id` pada seluruh baris lama NULL, satuan kirimnya memang **tidak diketahui**. Backfill
diperbaiki menjadi sangat konservatif: 13 baris lama dibiarkan NULL dan dilaporkan sebagai *"belum
dapat dihitung"*, bukan diisi nol — nol akan terbaca sebagai "tidak ada masalah" (§149). Baris baru
mengisi satuannya sendiri saat surat jalan dikonfirmasi.

Asumsi serupa juga dijaga di sisi PO: `approved_qty` berada dalam satuan PO dan `received` dalam
satuan gudang. Pada data yang ada keduanya kebetulan sama — tetapi itu kebetulan. Bila berbeda,
barisnya ditandai `UNKNOWN_UNIT_MISMATCH` alih-alih dikurangkan begitu saja.

#### Apa yang dilaporkan sekarang

```
$ php spark material:outstanding

SELISIH PENERIMAAN PER SURAT JALAN (§25)
  13 baris belum menyatakan satuan kirimnya, sehingga selisihnya belum dapat dihitung.

SISA KEWAJIBAN PER BARIS PO MATERIAL (§26)
  8 baris masih menyisakan kewajiban IRC.
```

Sebelum ini, jawaban sistem untuk kedua pertanyaan itu adalah "semua selesai".

#### Yang belum dikerjakan

- **Belum ada layar.** §25 meminta IRC dapat melihat kekurangannya; untuk sekarang lewat perintah
  CLI. Menempelkannya ke layar Material Order adalah langkah tersendiri.
- **`MaterialOrder::receipt`** masih menulis ke `material_receipts` yang tidak dipakai siapa pun dan
  tidak memposting stok. Layar itu perlu diputuskan: disambungkan ke alur yang sesungguhnya, atau
  dihapus.
- **13 baris lama** tetap tanpa satuan kirim. Mengisinya butuh keterangan dari operator, bukan
  tebakan.

### Ringkasan setelah Port 7

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (101 tests, 219 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 7 |
|---|---|
| H-01 nomor dokumen rawan balapan | **beres** |
| C-03 rute PDF tanpa auth | **beres** |
| C-04 isolasi antar-subcon | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** — menunggu satuan diisi pada 12 pricelist |
| **C-02 selisih & outstanding penerimaan** | **beres** — 13 baris lama belum dapat dihitung |
| C-06 angka dashboard dikarang `rand()` | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §13 uang bertipe INTEGER | **beres** pada `material_order_details` |
| §13 float pada jalur konversi lama | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek atas dua kekeliruan di `ReturModel` |
| 8 | `Available = On Hand − Reserved` | §22 | menyambungkan ledger dengan `stock_reservations` milik jalur B |
| 9 | Layar selisih & outstanding | §25, §112 | angkanya sudah ada, tinggal ditampilkan |
| 10 | QC configurable per subcon | §45 | jalur B masih dua stage hardcoded |
| 11 | `document_references` | §64 | referensi dokumen jamak |
| 12 | Audit log & immutability dokumen final | §66, §69 | belum tersentuh |

### Port 8 — On Hand / Reserved / Available / Incoming / Projected (§22–§24) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Services/InventoryAvailabilityService.php` | baru |
| `app/Commands/MaterialAvailability.php` | baru — `spark material:availability <subcon_id>` |
| `app/Support/ServiceFactory.php` | + `inventoryAvailabilityService()` |
| `tests/database/InventoryAvailabilityServiceTest.php` | baru — 13 test |

Tanpa migration: kelima angkanya seluruhnya diturunkan dari data yang sudah ada (§71).

#### Koreksi atas dugaan awal

Rencana port ini berangkat dari dugaan bahwa perencanaan PO memakai **On Hand** sebagai Available,
sehingga satu kilogram fisik dapat dijanjikan ke dua transaksi. Saya sempat mengubah
`StockAllocationService::buildLiveStock()` untuk mengurangkan reservasi di sana.

**Dugaan itu salah, dan perubahannya sudah dibatalkan.** Pengurangan reservasi memang sudah ada,
di `AbstractTransactionService:124–135`, lewat `sumActiveBySubcon()` — dan sudah benar, termasuk
melepas reservasi transaksi itu sendiri lebih dulu supaya ia tidak menghalangi dirinya sendiri.
Menambahkannya lagi di `buildLiveStock()` akan mengurangi reservasi **dua kali**, yang justru
membuat sistem memesan lebih banyak daripada yang dibutuhkan.

Yang benar-benar hilang ternyata bukan perhitungannya, melainkan **kemampuan menyatakan angkanya**:
pengurangan itu terjadi di dalam satu method dan hasilnya tidak pernah muncul ke mana pun.

#### Yang benar-benar tidak ada: Incoming

§24 mendefinisikan Incoming sebagai kuantitas yang **sudah dikirim IRC tetapi belum diterima**, dan
menegaskan bahwa sisa PO yang belum dikirim BUKAN Incoming. Tidak ada satu pun kode di sistem yang
menghitungnya.

Akibat berantainya: §23 meminta kekurangan fisik dan kekurangan proyeksi dibedakan, dan §112
melarang menampilkan "STOK CUKUP" ketika yang membuatnya cukup hanya barang dalam perjalanan.
Keduanya **tidak dapat dinyatakan sama sekali** tanpa Incoming.

`InventoryAvailabilityService` melengkapinya:

```
On Hand     stok fisik yang sudah diterima         (proyeksi, dijamin ledger port 6)
Reserved    komitmen ke transaksi lain yang aktif  (stock_reservations)
Available   On Hand - Reserved
Incoming    surat jalan berstatus `pending`        (BUKAN stok fisik)
Projected   Available + Incoming                   (angka perencanaan)
```

Surat jalan `confirm` sengaja tidak dihitung sebagai Incoming: barangnya sudah diterima dan karena
itu sudah masuk On Hand — menghitungnya lagi berarti menghitung dua kali.

#### §79: yang dalam perjalanan belum dapat dipakai

Kekeliruan yang paling mudah terjadi adalah menaikkan Available ketika barang dikirim. §79
melarangnya: barang dalam perjalanan belum dapat masuk produksi sampai ada penerimaan. Jadi
kiriman menaikkan **Projected**, tidak menaikkan **Available** — dan itu yang dikunci oleh
`testIncomingCountsDispatchedButNotYetReceived()`.

Contoh §23 dijadikan test langsung: kebutuhan 5, On Hand 2, Incoming 1 →
kekurangan fisik **3**, kekurangan proyeksi **2**. Keduanya dijepit ke nol; kelebihan bukan
kekurangan.

#### Batas yang dinyatakan, bukan disembunyikan

Seperti port 7, baris surat jalan yang belum menyatakan satuan kirimnya membuat Incoming **tidak
dapat dihitung**. Nilainya `null` dan ditampilkan `?`, bukan nol — nol akan membuat kekurangan
terlihat lebih parah daripada kenyataannya, dan itu sama menyesatkannya dengan sebaliknya (§149).
Available tetap dapat dihitung dalam keadaan itu, dan tetap ditampilkan.

#### Yang belum dikerjakan

- **Belum ada layar.** §112 menyebut layar Material Planning dengan ketujuh kolomnya; angkanya kini
  ada, tampilannya belum. Sama seperti port 7 — keduanya sebaiknya digarap bersama.
- **Reserved belum dipakai ulang oleh perencanaan.** `AbstractTransactionService` masih memanggil
  `sumActiveBySubcon()` sendiri alih-alih lewat service ini. Perilakunya sama; menyatukannya adalah
  pembersihan tersendiri yang tidak mengubah hasil.

### Ringkasan setelah Port 8

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (114 tests, 248 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 8 |
|---|---|
| H-01, C-03, C-04 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** — menunggu satuan diisi pada 12 pricelist |
| C-02 selisih & outstanding penerimaan | **beres** — 13 baris lama belum dapat dihitung |
| C-06 angka dashboard dikarang `rand()` | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| **§22–§24 On Hand/Reserved/Available/Incoming** | **beres** |
| **§23 kekurangan fisik vs proyeksi** | **beres** |
| §13 float pada jalur konversi lama | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek atas dua kekeliruan di `ReturModel` |
| 9 | Layar planning, selisih & outstanding | §25, §112 | angkanya sudah lengkap, tinggal ditampilkan |
| 10 | QC configurable per subcon | §45 | jalur B masih dua stage hardcoded |
| 11 | `document_references` | §64 | referensi dokumen jamak |
| 12 | Audit log & immutability dokumen final | §66, §69 | belum tersentuh |

### Port 9 — Layar Perencanaan, Selisih & Sisa Kewajiban (§25, §112, §116) · selesai

Port 7 dan 8 menghasilkan angka yang §25 dan §112 minta **ditampilkan**, tetapi keduanya baru dapat
dilihat lewat perintah CLI. Bagi operator IRC, angka yang hanya ada di terminal sama saja dengan
tidak ada.

| Berkas | Perubahan |
|---|---|
| `app/Views/transactions/_material_planning.php` | baru — tiga panel |
| `app/Views/transactions/material.php` | + satu baris `include` |
| `app/Controllers/Transaction.php` | `material()` mengirim `planning`, `variances`, `outstanding` |
| `app/Services/InventoryAvailabilityService.php` | + `planningForTransaction()`, `planningStatus()` |
| `tests/database/MaterialPlanningViewTest.php` | baru — 10 test |

Tanpa migration dan tanpa rute baru: panelnya menempel pada layar Material Order yang sudah ada,
sehingga penjagaan kepemilikan dari port 3 (`denyUnlessOwnsTransaction`) tetap berlaku apa adanya
(§5).

#### Tiga status, bukan dua

§112 memberi larangan yang sangat spesifik:

> Jangan beri tahu pengguna "STOK CUKUP" bila yang membuatnya cukup hanya barang yang masih dalam
> perjalanan.

Karena itu statusnya dibedakan menjadi tiga:

| Status | Artinya |
|---|---|
| **Cukup** | boleh mulai produksi sekarang |
| **Cukup setelah kiriman tiba** | tidak perlu memesan lagi, tetapi **belum** boleh mulai (§79) |
| **Kurang** | perlu memesan |
| *Belum dapat dipastikan* | Incoming tidak dapat dihitung — bukan klaim aman |

Dua yang pertama sama-sama berarti "tidak perlu memesan lagi", dan justru itu yang membuatnya mudah
disamakan. Yang membedakan adalah apakah barangnya sudah ada di tangan.

#### Larangan §112 dijaga oleh test yang merender layarnya

Aturan itu tidak dapat dijaga oleh test service saja, karena yang dilanggar adalah **apa yang muncul
di layar**. `MaterialPlanningViewTest` merender panelnya sungguhan dan memeriksa teks yang keluar:

```php
$this->assertStringContainsString('Cukup setelah kiriman tiba', $html);
$this->assertStringNotContainsString('>Cukup</span>', $html);
```

Skenarionya: kebutuhan 100, On Hand 40, Incoming 60. Kekurangan fisiknya tetap 60 dan ditampilkan
apa adanya; yang nol hanyalah kekurangan proyeksinya.

#### Yang ditampilkan

**Perencanaan Material** — sebelas kolom: Material, Kebutuhan, On Hand, Reserved, Available,
Incoming, Projected, Kurang (fisik), Kurang (proyeksi), Satuan, Status. Available dicetak tebal
karena itulah angka yang menentukan boleh-tidaknya produksi dimulai.

**Selisih Penerimaan** — per surat jalan: dikirim, diterima, selisih. Baris yang kurang diberi
latar peringatan.

**Sisa Kewajiban Material** — per baris PO: disetujui, diterima, sisa, status turunan. Dengan
catatan tetap bahwa nilai komersial PO tidak ikut turun (§27).

Ketiganya memakai tanda `?` untuk angka yang belum dapat dihitung, dengan `title` yang menjelaskan
sebabnya — bukan nol, yang akan terbaca sebagai "tidak ada masalah" (§149).

#### Reservasi transaksi itu sendiri dikecualikan

`planningForTransaction()` memanggil `snapshot()` dengan `excludeTransactionId` diisi transaksi yang
sedang dibuka. Yang ingin diketahui operator adalah *"berapa yang tersisa untuk saya"*, bukan
*"berapa yang tersisa setelah saya mengambil bagian"* — tanpa pengecualian ini, transaksi akan
tampak menghalangi dirinya sendiri dan selalu terlihat kurang.

#### Batas pengujian yang perlu diketahui

Panelnya diuji dengan **dirender sungguhan** beserta datanya, dan rutenya diuji tidak fatal
(`HTTP 302` ke login, bukan `500`). Tetapi saya **belum menelusurinya lewat sesi login sungguhan** —
tampilan visualnya (lebar tabel, perilaku responsif) belum saya lihat langsung.

### Ringkasan setelah Port 9

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (124 tests, 277 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 9 |
|---|---|
| H-01, C-03, C-04 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** — menunggu satuan diisi pada 12 pricelist |
| C-02 selisih & outstanding penerimaan | **beres** |
| C-06 angka dashboard dikarang `rand()` | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§24 On Hand/Reserved/Available/Incoming | **beres** |
| §23 kekurangan fisik vs proyeksi | **beres** |
| **§25/§112/§116 angkanya terlihat operator** | **beres** |
| §13 float pada jalur konversi lama | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek atas dua kekeliruan di `ReturModel` |
| 10 | QC configurable per subcon | §45–§50 | jalur B masih dua stage hardcoded |
| 11 | `document_references` | §64, §65 | referensi dokumen jamak & layar telusur |
| 12 | Audit log & immutability dokumen final | §66, §69 | belum tersentuh |
| 13 | Riwayat persediaan di layar Main Product | §61, §111 | `InventoryService::history()` sudah siap |

### Port 10 — QC Configurable & Aritmetika Tahapan (§45–§48, §102) · selesai sebagian

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-190000_CreateQualityWorkflows.php` | baru |
| `app/Services/QualityControlService.php` | baru |
| `app/Controllers/Checkup.php` | + `rejectImpossibleStage()`, 3 penjaga tahap |
| `app/Support/ServiceFactory.php` | + `qualityControlService()` |
| `tests/database/QualityControlServiceTest.php` | baru — 17 test |

#### Jumlah tahap QC dipahat ke dalam kolom

```
total_ok1  total_ok2  total_ok3
total_ng1  total_ng2  total_ng3
confirm1_* confirm2_* confirm3_*
note1      note2      note3
employee_id employee_id2 employee_id3
```

Tepat tiga, tidak lebih dan tidak kurang, untuk **semua** subcon. §45 justru menyatakan sebaliknya:
tahapan QC berbeda-beda per subcontract — ada yang hanya "Initial Checkup + Final QC", ada yang
lebih dari tiga. Menambah satu tahap hari ini berarti menambah kolom dan menyunting setiap query
yang menyebutnya.

`quality_workflows` + `quality_workflow_steps` memindahkan bentuk itu dari **kode** ke **data**.
Alur tiga tahap yang berlaku hari ini di-seed sebagai data untuk setiap subcon, lengkap dengan
`legacy_slot` yang memetakannya ke kolom lama — sehingga **tidak ada perilaku yang berubah**. Yang
berubah hanyalah bahwa bentuk itu kini dapat dibaca, dan kelak dapat diubah tanpa menyentuh skema.

Indeks unik parsial menjaga tepat satu tahap akhir per alur: tanpa itu, "kapan FG boleh masuk
persediaan" (§51, §102) menjadi pertanyaan tanpa jawaban tunggal.

#### Temuan utama: tidak ada satu pun validasi aritmetika QC

`total_ok1` dan `total_ng1` hanya bervalidasi `required`. Tidak ada yang memastikan

```
good + ng <= input tahap
```

maupun bahwa input tahap berikutnya berasal dari good tahap sebelumnya (§48). Barang bisa
"bertambah" di dalam pemeriksaan tanpa ada yang menahan.

Yang membuatnya serius: sejak port 6, **`total_ok3` langsung menjadi stok FG** (§51). Jadi satu
salah ketik pada tahap akhir menambah persediaan yang tidak pernah diproduksi — dan sejak itu
angkanya mengalir ke pengiriman FG dan pemenuhan schedule.

§102 menyebutnya sebagai invarian yang harus dijaga; sekarang dijaga, di ketiga tahap, sebelum apa
pun tersimpan.

Contoh §48 dijadikan test langsung:

```
Produksi 100 -> Tahap 1: good 98, ng 2
             -> Tahap 2: input 98, good 95, ng 3
             -> Tahap 3: input 95, good 90, ng 5
```

dan kebalikannya ditolak: `good 96` pada tahap yang hanya menerima 95.

Satu keputusan yang disengaja: jumlah yang **kurang** dari input tetap sah. Sisa yang belum
diperiksa memang mungkin ada, dan menolaknya akan memaksa operator mengarang angka. Sisa itu
ditampilkan sebagai `unaccounted` pada rekap tahap, bukan disembunyikan.

**Ketiga checkup yang ada lolos aturan baru** — tidak ada riwayat yang menjadi tidak dapat
disunting.

#### §50: NG akhirnya punya jumlah

`ng_checkups` mencatat alasan NG tetapi **tidak punya kolom jumlah sama sekali**, dan juga tidak
tahu NG-nya terjadi di tahap mana. §50 meminta satu tahap dapat mencatat beberapa alasan NG
**beserta jumlahnya**; §93 ingin menganalisis NG per tahap, per mesin, per karyawan.

Ditambahkan `qty`, `workflow_step_id`, dan `ng_reason_id`. Tabel `ng_reasons` yang baru menampung
alasan yang dinamis dan dapat dilingkup per subcon (§50); isinya disalin dari `master_checkups`,
yang dibiarkan utuh supaya layar dan riwayat yang membacanya tidak rusak (§146).

#### Yang BELUM dikerjakan

- **Penyimpanan per tahap belum dipindahkan.** Nilai tahap masih dibaca dan ditulis lewat kolom
  lama (`legacy_slot`). Artinya subcon yang alurnya lebih dari tiga tahap, atau yang tahapnya tidak
  punya `legacy_slot`, belum punya tempat menyimpan angkanya — service mencatat peringatan ketika
  itu terjadi, alih-alih diam. Tabel `checkup_stages` adalah langkah berikutnya, dan itu memerlukan
  migrasi data riwayat QC yang ada (§142: jangan merusak riwayat).
- **§49 revisi QC belum ada.** Koreksi masih menimpa nilai lama. Versinya perlu tabel tersendiri.
- **Layar QC belum mengikuti alur.** `Checkup` masih merender tiga tahap secara tetap; yang sudah
  berubah adalah validasinya, bukan tampilannya.
- **Penugasan tahap ke role/user** (§45 "allowed role/user/employee mapping") belum dibuat. Role
  `admin_checkup2`/`admin_checkup3` masih menjadi penentu, dan itu masih menyandera §45 pada tiga
  tahap.

Bagian yang belum ini disengaja: memindahkan penyimpanan tahap tanpa memindahkan riwayatnya akan
memutus data QC yang sudah ada, dan §99 melarang pendekatan seperti itu.

### Ringkasan setelah Port 10

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (141 tests, 306 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 10 |
|---|---|
| H-01, C-03, C-04 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** |
| C-02 selisih & outstanding penerimaan | **beres** |
| C-06 angka dashboard dikarang `rand()` | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§24 On Hand/Reserved/Available/Incoming | **beres** |
| §25/§112/§116 angkanya terlihat operator | **beres** |
| **§48/§102 aritmetika QC** | **beres** |
| **§45 alur QC per subcon** | **sebagian** — bentuknya sudah jadi data, penyimpanannya belum |
| **§50 jumlah & tahap pada NG** | **sebagian** — kolomnya ada, layarnya belum |
| §49 revisi QC | masih terbuka |
| §13 float pada jalur konversi lama | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| 10b | `checkup_stages` + migrasi riwayat QC | sisa §45, §49 | harus memindahkan 3 checkup yang ada tanpa merusaknya |
| 11 | `document_references` | §64, §65 | referensi dokumen jamak & layar telusur |
| 12 | Audit log & immutability dokumen final | §66, §69 | belum tersentuh |
| 13 | Riwayat persediaan di layar Main Product | §61, §111 | `InventoryService::history()` sudah siap |

### Port 11 — Rantai Referensi Dokumen (§63–§65, §92, §110) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-200000_CreateDocumentReferences.php` | baru |
| `app/Enums/DocumentType.php` | baru |
| `app/Services/DocumentReferenceService.php` | baru |
| `app/Commands/DocumentTrace.php` | baru — `spark document:trace <type> <id>` |
| `app/Views/transactions/_document_references.php` | baru — panel §92 |
| `app/Services/AbstractTransactionService.php` | relasi dicatat saat PO material & surat jalan terbit |
| `app/Controllers/Checkup.php`, `DeliveryProduct.php`, `Transaction.php` | idem, + panel |
| `tests/database/DocumentReferenceServiceTest.php` | baru — 9 test |

#### §64 bukan kekhawatiran teoretis — datanya sudah membuktikannya

§64 melarang menggantungkan penelusuran pada satu kolom, karena satu dokumen dapat lahir dari
beberapa dokumen hulu. Pada database kerja, larangan itu sudah dilanggar dengan akibat yang nyata:

```
DLVMT000004   transaction_id = NULL,  detailnya menunjuk 3 transaksi
DLVFG00001    transaction_id = NULL,  detailnya menunjuk 4 transaksi
```

Ketika sumbernya lebih dari satu, kolom tunggal itu **dikosongkan**. Artinya justru pada dokumen
yang paling perlu ditelusuri — surat jalan gabungan — referensi hulunya hilang sepenuhnya, dan
layar maupun PDF tidak punya apa pun untuk ditampilkan (§92).

Setelah backfill, `DLVMT000004` kembali menunjukkan ketiga schedule asalnya.

#### Relasi diambil dari baris detail, bukan dari header

Ini keputusan yang menentukan. Header-lah yang kehilangan informasinya; detailnya justru utuh.
Backfill karena itu membaca `delivery_material_details.transaction_id` dan
`delivery_product_details.transaction_id`, bukan kolom header — sehingga surat jalan gabungan
mendapat seluruh hulunya.

Untuk dokumen baru, relasinya dicatat **saat dokumennya terbit**, bukan disimpulkan belakangan dari
kolom yang bisa saja dikosongkan lagi.

#### Kode dokumen ikut disnapshot

Nomor dokumen disimpan bersama relasinya (§90). Nomor itulah yang dibaca manusia (§110), dan
menyimpannya membuat riwayat tetap terbaca sekalipun dokumen sumbernya kelak diganti nomornya.
Saat dibaca, nomor terkini dipakai bila dokumennya masih ada; snapshot menjadi cadangannya.

#### Penelusuran dua arah

Pertanyaan operator bisa berupa *"dokumen ini berasal dari mana?"* maupun *"apa saja yang lahir dari
dokumen ini?"*, jadi `trace()` menelusuri keduanya.

```
$ php spark document:trace transaction 2

Schedule  6.002/PPIC/NEXA-001/VI/2026

Berasal dari (hulu)
  (tidak ada)

Melahirkan (hilir)
  ├─ Produksi / QC  20260618001
  ├─ Surat Jalan FG  DLVFG00001
  ├─ Surat Jalan Material  DLVMT000003
  ├─ Surat Jalan Material  DLVMT000004
  └─ PO Material  MO-20260618-0002
```

Penanda kunjungan bukan kehati-hatian berlebihan: rantai dokumen di sini memang bercabang lalu
bertemu kembali (beberapa PO menuju satu surat jalan), sehingga tanpa itu satu dokumen akan muncul
berkali-kali.

#### Panel di layar menampilkan rujukan LANGSUNG saja

§92 menutup pasalnya dengan catatan yang jelas: jangan menjejali dokumen dengan seluruh rantainya;
rujukan langsung sudah cukup, sementara graf lengkapnya menjadi urusan layar telusur tersendiri.
Panel di layar Material Order karena itu hanya menampilkan hulu dan hilir langsung, dengan nomor
dokumen — bukan id internal (§110).

#### Yang belum dikerjakan

- **Nomor belum dapat diklik.** §110 menyebut "clickable where practical"; rutenya perlu dipetakan
  per jenis dokumen lebih dulu.
- **Layar telusur penuh (§65)** baru tersedia di CLI.
- **PDF belum menampilkan rujukannya** (§92). Sumber datanya kini ada; menempelkannya ke tujuh
  generator PDF adalah pekerjaan tersendiri.
- **`material_receipts` dan retur** belum ikut dicatat relasinya saat terbit — keduanya menunggu
  keputusan yang lebih dulu (retur di port 6b, layar penerimaan di port 7).

### Ringkasan setelah Port 11

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (150 tests, 326 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 11 |
|---|---|
| H-01, C-03, C-04 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** |
| C-02 selisih & outstanding penerimaan | **beres** |
| C-06 angka dashboard dikarang `rand()` | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §45 alur QC per subcon | **sebagian** — bentuknya data, penyimpanannya belum |
| **§63–§65 rantai referensi dokumen** | **beres** |
| §49 revisi QC | masih terbuka |
| §66/§69 immutability & audit log | masih terbuka |
| §13 float pada jalur konversi lama | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| 10b | `checkup_stages` + migrasi riwayat QC | sisa §45, §49 | harus memindahkan riwayat tanpa merusaknya |
| 12 | Audit log & immutability dokumen final | §66, §69 | belum tersentuh sama sekali |
| 13 | Riwayat persediaan di layar Main Product | §61, §111 | `InventoryService::history()` sudah siap |
| 14 | Rujukan dokumen pada PDF | §92 | sumber datanya sudah ada |

### Port 12 — Jejak Audit & Immutability Dokumen Final (§66, §69, §73) · selesai sebagian

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-210000_CreateAuditLogs.php` | baru |
| `app/Services/AuditService.php` | baru |
| `app/Services/DocumentFinalityService.php` | baru |
| `app/Controllers/Checkup.php` | penghapusan checkup final diblokir + diaudit |
| `app/Controllers/MaterialOrder.php` | suntingan qty diterima diaudit |
| `app/Controllers/Pricelist.php` | perubahan harga diaudit |
| `tests/database/AuditAndFinalityTest.php` | baru — 13 test |

#### Jejak yang ada tidak dapat menjawab pertanyaannya

`log_histories` menyimpan tiga hal, dan sudah memuat 1.447 baris:

```
user_id | action | table
```

Contoh isinya: `CREATE | Delivery material`. Ketika ada selisih, pertanyaannya selalu lebih spesifik
daripada itu:

> Siapa mengubah DLVMT000004, dari berapa menjadi berapa, dan kenapa?

Tidak ada dokumen mana, tidak ada nilai sebelum dan sesudah, tidak ada alasan. §69 meminta
semuanya, dan menyebut secara khusus perubahan yang paling perlu diaudit — harga, MOQ, qty yang
disetujui, satuan, selisih penerimaan, revisi QC, penyesuaian stok, void, dan hak akses.

`audit_logs` menyimpan dokumen mana, nilai sebelum/sesudah sebagai JSONB (sesuai anjuran §69),
ringkasan kolom yang berubah, alasan, IP, dan user agent. `log_histories` **tidak diganggu** —
1.447 baris riwayatnya tetap utuh dan layar yang membacanya tetap berjalan (§146).

Dua keputusan yang disengaja:

- **Rahasia tidak pernah ikut tercatat** (§125). Jejak audit adalah tempat yang paling lama hidup
  dan paling banyak dibaca; justru di sinilah kebocoran paling mahal.
- **Kegagalan mencatat tidak menggagalkan pekerjaan.** Audit yang membuat transaksi bisnis gagal
  akan mendorong orang mematikannya.

#### Temuan: checkup yang sudah final dapat dihapus, dan FG-nya tertinggal

§66 melarang menghapus dokumen final, dan menyebut "Production confirmation" serta "Final QC" secara
eksplisit. Surat jalan material dan surat jalan FG memang sudah dijaga — keduanya menolak disunting
maupun dihapus setelah `confirm`.

**Checkup tidak dijaga sama sekali.** Checkup berstatus 3 — QC final selesai — dapat dihapus begitu
saja. Dan sejak port 6 itu berakibat langsung:

- penghapusan **mengembalikan material** lewat mutasi lawan (benar);
- tetapi FG yang dikreditkan pada QC final (§51) **tidak ikut dibatalkan**.

Hasilnya stok FG yang tidak pernah diproduksi, tertinggal di sistem, lalu mengalir ke pengiriman FG
dan pemenuhan schedule.

Perbaikannya mengikuti §66 dan §73: penghapusan **diblokir**, bukan ditambal dengan pembatalan FG.
Koreksi dilakukan lewat revisi atau pembatalan, sehingga kejadian aslinya tetap terbaca. Checkup
yang belum melewati QC final tetap boleh dihapus, dan penghapusannya kini diaudit.

Keadaan final dinyatakan sebagai **data** di `DocumentFinalityService`, bukan tersebar sebagai `if`
di tiap controller (§105) — sehingga "kapan dokumen ini dianggap selesai?" punya satu tempat untuk
dijawab.

#### Dua suntingan manual yang kini meninggalkan jejak

- **`MaterialOrder::update_receive()`** menulis langsung ke qty diterima — angka yang menentukan
  sisa kewajiban IRC (§26) — dan sebelumnya tidak meninggalkan jejak sama sekali. §69 menyebut
  "receipt discrepancies" dan "approved qty change" sebagai yang wajib diaudit.
- **`Pricelist::update()`** mengubah harga yang dipakai settlement (§27). Jejak lama hanya mencatat
  `UPDATE | pricelists`, tanpa pricelist mana dan tanpa harga sebelum maupun sesudahnya.

#### Catatan teknis: JSONB tidak mempertahankan urutan kunci

PostgreSQL `JSONB` menyimpan kunci dalam urutannya sendiri (panjang, lalu bytewise), sehingga `to`
muncul sebelum `from`. Itu properti tipe datanya, bukan kekeliruan — testnya membandingkan isi,
bukan urutan.

#### Yang belum dikerjakan

- **Audit belum dipasang di seluruh titik yang disebut §69.** Yang sudah: perubahan harga, suntingan
  qty diterima, penghapusan checkup. Yang belum: perubahan MOQ/qty disetujui pada layar approval,
  perubahan hak akses, dan void dokumen. Penyesuaian stok sudah tercatat di ledger port 6 lengkap
  dengan sebab dan pelakunya, jadi sengaja tidak diduplikasi.
- **Belum ada layar riwayat audit.** `AuditService::historyFor()` sudah siap; menempelkannya ke
  layar dokumen adalah langkah tersendiri.
- **§67 (hash & immutability PDF) belum tersentuh.** PDF final belum disimpan bersama hash-nya,
  sehingga perubahannya belum dapat dideteksi.
- **Material PO belum dijaga finalitasnya.** §66 menyebutnya lebih dulu daripada yang lain, tetapi
  `material_orders.status` di jalur ini belum punya keadaan final yang dapat dipercaya — seluruh
  barisnya `pending` sementara detailnya `completed`. Menetapkannya sekarang berarti menebak aturan
  bisnisnya (§149).

### Ringkasan setelah Port 12

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (163 tests, 354 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 12 |
|---|---|
| H-01, C-03, C-04 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** |
| C-02 selisih & outstanding penerimaan | **beres** |
| C-06 angka dashboard dikarang `rand()` | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §45 alur QC per subcon | **sebagian** |
| §63–§65 rantai referensi dokumen | **beres** |
| **§69 jejak audit dengan sebelum/sesudah** | **sebagian** — fondasinya jadi, titik pemasangannya belum semua |
| **§66 immutability dokumen final** | **sebagian** — checkup & surat jalan dijaga, Material PO belum |
| §49 revisi QC | masih terbuka |
| §67 hash PDF | masih terbuka |
| §13 float pada jalur konversi lama | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| 10b | `checkup_stages` + migrasi riwayat QC | sisa §45, §49 | harus memindahkan riwayat tanpa merusaknya |
| 12b | Layar riwayat audit + hash PDF | sisa §69, §67 | `historyFor()` sudah siap |
| 13 | Riwayat persediaan di layar Main Product | §61, §111 | `InventoryService::history()` sudah siap |
| 14 | Rujukan dokumen pada PDF | §92 | sumber datanya sudah ada |

### Port 13 — Material Request: langkah yang hilang di tengah rantai (§28–§33) · selesai sebagian

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-220000_CreateMaterialRequests.php` | baru — 3 tabel |
| `app/Database/Migrations/2026-08-29-230000_AddMaterialRequestDocumentType.php` | baru |
| `app/Enums/MaterialRequestStatus.php` | baru — state machine §70 |
| `app/Enums/DocumentType.php` | + `MATERIAL_REQUEST` |
| `app/Config/DocumentCodes.php` | + pola `MRQ-202608-000001` |
| `app/Services/MaterialRequestService.php` | baru |
| `tests/database/MaterialRequestServiceTest.php` | baru — 16 test |

#### Rantainya memang putus di tengah

§34 dan §150 menetapkan urutannya:

```
Schedule → Kebutuhan Material → MATERIAL REQUEST → Persetujuan IRC + MOQ
         → Material PO → Surat Jalan → GR
```

Langkah tengahnya **tidak pernah ada**. PO material dibuat langsung dari schedule, sehingga tiga hal
yang diminta dokumen tidak punya tempat sama sekali:

**1. Subcon tidak pernah meminta.** §28 menempatkan permintaan pada subcon, setelah ia melihat
kebutuhan, stok, reservasi, dan barang dalam perjalanan — kelima angka yang baru bisa dibedakan
sejak port 8. Sekarang IRC-lah yang menghitung sendiri lalu langsung menerbitkan PO.

**2. MOQ menghapus jejak permintaan aslinya.** Ini yang paling merugikan. Contoh §33: subcon meminta
2 KG, IRC menyetujui 10 KG karena MOQ. Tanpa dokumen permintaan, yang tersimpan hanya angka yang
disetujui — dan alasan kenapa PO senilai 10 KG hilang selamanya.

**3. Satu permintaan boleh menggabung beberapa schedule (§29), asalnya harus tetap tertelusur.**

#### Aturan yang paling menentukan: `requested_qty` tidak pernah ditimpa

§33 menyebutnya harfiah — *"Never overwrite historical requested quantity"*. `approve()` karena itu
sengaja tidak menyentuh kolom itu sama sekali; yang ditulis hanya `approved_qty` dan alasannya.

Selisihnya (`moq_difference`) dihitung dan disajikan langsung, supaya tidak perlu dihitung ulang
oleh setiap pembacanya.

Satu aturan tambahan yang saya tegakkan: **perbedaan tanpa alasan ditolak**. Tanpa itu, MOQ tidak
dapat dibedakan dari salah ketik — dan §33 memang meminta alasannya dicatat. Menyetujui jumlah yang
sama tidak perlu alasan.

Berlaku dua arah: IRC juga boleh menyetujui **lebih sedikit** (mis. stok terbatas), dan selisihnya
tercatat negatif.

#### §30 dijaga: alokasi mencatat sebab, bukan mengunci stok

`material_request_item_allocations` menjawab *"kenapa material ini diminta?"* — dan hanya itu.
Tidak ada reservasi yang dibuat darinya, karena §30 dan §31 menegaskan stok tetap satu tumpukan
bersama. Ada test tersendiri yang mengunci hal ini: setelah membuat permintaan dengan alokasi ke
sebuah schedule, jumlah `stock_reservations` tetap nol.

#### Temuan kecil: CHECK constraint tertinggal dari enum

Menambahkan `MATERIAL_REQUEST` ke `DocumentType` ternyata tidak cukup. CHECK constraint di
`document_references` disusun dari `DocumentType::values()` **pada saat migration port 11
dijalankan**, jadi database masih menolak nilai barunya — dan relasi MRQ → MPO yang diminta §34
akan gagal disimpan.

Diperbaiki dengan menyusun ulang constraint dari enum, pola yang sama seperti saat menambah jenis
mutasi persediaan di port 6. Ini konsekuensi wajar dari menurunkan constraint dari kode: setiap
penambahan anggota enum menuntut satu migration pendamping.

#### Yang belum dikerjakan

- **Belum ada layar.** §113 (layar permintaan subcon) dan §114 (layar persetujuan IRC dengan kolom
  "Diminta vs Disetujui") belum dibuat. Service dan datanya sudah siap.
- **Belum tersambung ke alur PO yang berjalan.** `markConvertedToPo()` mencatat hubungannya, tetapi
  `AbstractTransactionService` masih membuat PO langsung dari schedule tanpa melewati permintaan.
  Menyambungkannya berarti mengubah alur yang sedang dipakai produksi — dan §99 meminta itu
  dilakukan setelah jalur barunya terbukti, bukan sekaligus.
- **Rekomendasi kuantitas belum dihitung otomatis.** §28 meminta sistem menyarankan qty dari
  kekurangan proyeksi; `InventoryAvailabilityService::shortage()` sudah menyediakan angkanya, tetapi
  penyambungannya menunggu layar.

Modul ini karena itu **berdiri sendiri dan aditif**: alur lama tidak disentuh sama sekali (§99,
§146).

### Ringkasan setelah Port 13

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (179 tests, 386 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 13 |
|---|---|
| H-01, C-03, C-04 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** |
| C-02 selisih & outstanding penerimaan | **beres** |
| C-06 angka dashboard dikarang `rand()` | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §45 alur QC per subcon | **sebagian** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| **§28–§33 Material Request & MOQ** | **sebagian** — modelnya jadi, layarnya belum |
| §42–§44 material issue & return | masih terbuka |
| §56–§58 penerimaan FG accept/reject | masih terbuka |
| §19/§70 state machine schedule | masih terbuka |
| §15/§16 versi BOM | masih terbuka |
| §67 hash PDF | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 13b | Layar permintaan & persetujuan | §113, §114 | model & service sudah siap |
| 14 | Material Issue & Return | §42–§44 | konsumsi material saat ini = rencana, bukan kejadian |
| 15 | Penerimaan FG accept/reject + disposisi | §56–§58 | |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| 10b | `checkup_stages` + migrasi riwayat QC | sisa §45, §49 | |

### Port 14 — Material Issue & Return: rencana vs kejadian (§42–§44) · selesai sebagian

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-240000_CreateMaterialIssuesAndReturns.php` | baru — 4 tabel |
| `app/Database/Migrations/2026-08-29-250000_AddIssueReturnDocumentTypes.php` | baru |
| `app/Services/MaterialIssueService.php` | baru |
| `app/Enums/DocumentType.php` | + `MATERIAL_ISSUE`, `MATERIAL_RETURN` |
| `app/Config/DocumentCodes.php` | + pola `MIS-` dan `MRT-` |
| `tests/database/MaterialIssueServiceTest.php` | baru — 15 test |

#### Rencana dicatat seolah-olah itu kenyataan

§42 memisahkan dua hal yang selama ini disamakan:

```
BOM     adalah RENCANA
Issue   adalah KEJADIAN
```

Alur yang berjalan memotong stok sebesar `BOM × qty produksi`. Artinya sistem mencatat **rencana**
sebagai kalau-kalau itu kenyataan. Bila operator sebenarnya mengeluarkan 520g padahal BOM meminta
500g, selisih 20g itu tidak ada di mana pun — dan §42 justru menyebut kasus itu sebagai contohnya.

§80 menjelaskan bentuk yang benar: BOM **mengusulkan**, operator mengonfirmasi. Karena itu ada
`recommend()` yang menghitung usulan tanpa menyentuh ledger, dan `issue()` yang menyimpan jumlah
sebenarnya di sebelahnya. Selisihnya (`variance`) tersimpan sebagai angka tersendiri, bahan analisis
§93.

#### §43: pengembalian akhirnya ada

Sebelum ini tidak ada sama sekali. Sekarang:

```
PRODUCTION_ISSUE   -500g
PRODUCTION_RETURN   +20g
Konsumsi bersih     480g
```

§43 juga menetapkan **cara** mencatatnya: *"Jangan sembunyikan ini dengan menyunting kuantitas issue
aslinya."* Pengembalian karena itu dokumen tersendiri, dengan mutasi ledger sendiri — kuantitas
issue asli tidak pernah disentuh.

Pengembalian boleh bertahap, tetapi totalnya diperiksa terhadap yang dikeluarkan: material tidak
dapat bertambah di dalam produksi.

#### §44 dijaga oleh test tersendiri

*"Jangan hitung konsumsi dari jumlah barang jadi."* Produksi 100, barang jadi 90, NG 10 — konsumsi
tetap `issue − return`, bukan `90 × BOM`. Yang 10 pcs itu tetap sudah memakan bahan. Ada test yang
mengubah `total_ok3`/`total_ng3` lalu memastikan angka konsumsinya **tidak bergerak**.

#### Kesalahan yang saya buat dan perbaiki di tengah jalan

Penjaga anti-potong-dua-kali versi pertama saya pasang di `Checkup::create()`: memeriksa apakah
checkup sudah punya dokumen pengeluaran, lalu melewati pemotongan otomatis.

**Itu tidak berguna.** Checkup dibuat dan materialnya dipotong dalam request yang sama, jadi dokumen
pengeluaran untuknya mustahil sudah ada pada saat itu — kondisinya selalu `false`. Kode yang
terlihat seperti pengaman padahal tidak mengamankan apa pun.

Arah bahayanya justru sebaliknya: checkup memotong stok lebih dulu, lalu dokumen pengeluaran dibuat
belakangan untuk produksi yang sama — **dan di situlah stok terpotong dua kali**.

Penjaganya karena itu dipindahkan ke `issue()`, dan memeriksa **ledger**, bukan tabel dokumen:
ledger-lah yang tahu stok benar-benar bergerak, apa pun jalur yang memicunya (§59). Pengeluaran yang
merujuk produksi yang sudah dipotong otomatis ditolak dengan pesan yang menjelaskan sebabnya.

Menambalnya dengan mutasi lawan akan menyembunyikan sebabnya; §96 meminta perpindahan jalur
dilakukan sebagai peralihan yang sadar, bukan dua jalur yang berjalan diam-diam bersamaan.

#### Yang belum dikerjakan

- **Belum ada layar.** §117 (layar produksi dengan kolom "Recommended Material Issue" dan "Actual
  Material Issue" bersebelahan) belum dibuat.
- **Alur otomatis belum dimatikan.** `Checkup::create()` masih memotong stok dari BOM. Mematikannya
  berarti mengubah alur yang sedang dipakai produksi, dan §99 meminta itu dilakukan setelah jalur
  barunya terbukti — bukan sekaligus. Untuk sekarang keduanya tidak dapat berjalan bersamaan pada
  produksi yang sama, dan itu yang dijaga.
- **`recommend()` membaca BOM aktif, bukan snapshot revisi.** §16 meminta schedule lama dihitung
  dengan BOM yang berlaku saat itu; versinya belum ada (masih terbuka sejak awal).

### Ringkasan setelah Port 14

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (194 tests, 416 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 14 |
|---|---|
| H-01, C-03, C-04 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** |
| C-02 selisih & outstanding penerimaan | **beres** |
| C-06 angka dashboard dikarang `rand()` | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §45 alur QC per subcon | **sebagian** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| §28–§33 Material Request & MOQ | **sebagian** — modelnya jadi, layarnya belum |
| **§42–§44 issue, return, konsumsi bersih** | **sebagian** — modelnya jadi, layar & peralihan belum |
| §56–§58 penerimaan FG accept/reject | masih terbuka |
| §19/§70 state machine schedule | masih terbuka |
| §15/§16 versi BOM | masih terbuka |
| §67 hash PDF | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 15 | Penerimaan FG accept/reject + disposisi | §56–§58 | modul utuh terakhir yang belum ada |
| 13b/14b | Layar permintaan, persetujuan, dan pengeluaran | §113, §114, §117 | model & service sudah siap |
| 16 | Versi BOM + snapshot pada schedule | §15, §16 | menopang §42 dan reproduksibilitas |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| 10b | `checkup_stages` + migrasi riwayat QC | sisa §45, §49 | |

### Port 15 — Penerimaan FG: diterima baik vs ditolak (§56–§58) · selesai sebagian

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-260000_AddFgAcceptanceAndRejection.php` | baru |
| `app/Enums/FgRejectionDisposition.php` | baru |
| `app/Services/FgReceiptService.php` | baru |
| `app/Controllers/DeliveryProduct.php` | hanya qty diterima baik yang menambah stok IRC |
| `tests/database/FgReceiptServiceTest.php` | baru — 13 test |

#### Dua kuantitas, padahal butuh tiga

`delivery_product_details` hanya menyimpan `qty` dan `qty_received`. §57 membutuhkan tiga:

```
Diterima fisik = 100
Diterima baik  =  95     → menambah stok IRC, memenuhi schedule
Ditolak        =   5     → karantina, TIDAK memenuhi schedule
```

Tanpa pemisahan itu, dua aturan dilanggar sekaligus:

**1. Barang tolak diam-diam menjadi stok baik.** Seluruh 100 masuk stok FG IRC — persis yang §58
larang: *"Jangan diam-diam menambahkan barang tolak ke stok FG IRC normal."*

**2. Barang tolak terhitung memenuhi schedule.** Pemenuhan dihitung dari `qty_received`
(`DeliveryProduct.php:718` dan `:781`), padahal §56 menyatakan dasarnya adalah penerimaan yang
**diterima baik**. Akibatnya schedule tampak terpenuhi oleh barang yang justru dinyatakan tidak
layak.

Contoh §132 kini menjadi test langsung: target 100, kirim 10, terima fisik 10, terima baik 8, tolak
2 → terpenuhi **8**, outstanding **92**, stok FG IRC **+8**, dan yang 2 masuk karantina.

#### Karantina adalah keadaan awal, bukan keputusan

§58 meminta keadaan karantina lebih dulu, lalu nasibnya ditentukan secara sadar. `fg_rejections`
karena itu berdiri sebagai tabel tersendiri — bukan satu kolom pada baris pengiriman, karena satu
penolakan dapat diputuskan bertahap (sebagian di-rework, sebagian dimusnahkan) dan satu kolom hanya
sanggup menyimpan satu keputusan.

Dari kelima disposisi, **hanya `ACCEPT_WITH_DEVIATION` yang menambah stok FG IRC** — dan itu pun
sebagai keputusan yang tercatat, lengkap dengan alasannya di catatan mutasi ledger. Keputusan yang
sudah diambil tidak dapat disunting diam-diam (§66).

#### Backfill: fakta, bukan asumsi

Baris yang ada diisi `qty_accepted = qty_received` dan `qty_rejected = 0`. Ini bukan tebakan: sistem
lama memang tidak pernah menolak apa pun, sehingga seluruh yang diterima memang diterima baik (§89).

#### Dua asumsi saya yang ternyata keliru

Keduanya terungkap oleh test, bukan oleh pembacaan kode:

1. **`subcons.main` bertipe integer, bukan boolean.** `where('main', true)` menghasilkan
   `operator tidak ada: integer = boolean`. Konvensi yang benar sudah ada di
   `SubconModel::getMain()` — `where('main', 1)`.
2. **`delivery_products` tidak mengenal status `draft`.** CHECK constraint-nya hanya mengizinkan
   `pending` dan `confirm`. Test-nya disesuaikan ke status yang memang ada, bukan constraint-nya
   yang dilonggarkan.

#### Yang belum dikerjakan

- **Layar penerimaan belum punya kolom "Diterima Baik" dan "Ditolak"** (§120). Controller sudah siap
  menerimanya (`acceptedMap`); selama form belum mengirimkannya, seluruh yang diterima dianggap
  diterima baik — sama persis dengan perilaku hari ini, jadi tidak ada yang berubah bagi pengguna.
- **Dua query pemenuhan schedule yang lama masih memakai `qty_received`** (`DeliveryProduct.php:718`
  dan `:781`). `FgReceiptService::fulfillmentOf()` menyediakan hitungan yang benar menurut §56;
  mengganti kedua query itu mengubah angka yang tampil di layar produksi, dan sebaiknya dilakukan
  bersama layar §121 agar perubahannya terlihat utuh — bukan sepotong.
- **§58 belum punya layar disposisi.** Barang tolak masuk karantina dengan benar, tetapi
  keputusannya baru dapat diambil lewat service.

### Ringkasan setelah Port 15

```
php spark routes                   → 292 rute
vendor/bin/phpunit --no-coverage   → OK (207 tests, 445 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 15 |
|---|---|
| H-01, C-03, C-04 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01 harga tanpa konversi satuan | **beres** |
| C-02 selisih & outstanding penerimaan | **beres** |
| C-06 angka dashboard dikarang `rand()` | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §45 alur QC per subcon | **sebagian** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| §28–§33 Material Request & MOQ | **sebagian** — modelnya jadi, layarnya belum |
| §42–§44 issue, return, konsumsi bersih | **sebagian** — modelnya jadi, peralihan belum |
| **§56–§58 accept/reject & disposisi** | **sebagian** — modelnya jadi, layarnya belum |
| §19/§70 state machine schedule | masih terbuka |
| §15/§16 versi BOM | masih terbuka |
| §67 hash PDF | masih terbuka |

**Seluruh modul yang diminta rantai §150 kini punya modelnya.** Yang tersisa sebagian besar adalah
layar, peralihan dari jalur lama, dan beberapa hal yang menunggu keputusan pemilik proyek.

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 16 | Layar: permintaan, persetujuan, pengeluaran, penerimaan FG | §113, §114, §117, §120, §121 | lima layar, seluruh service-nya sudah siap |
| 17 | Versi BOM + snapshot pada schedule | §15, §16 | menopang §42 dan reproduksibilitas |
| 18 | State machine schedule | §19, §70 | tujuh kolom status jadi satu |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| 10b | `checkup_stages` + migrasi riwayat QC | sisa §45, §49 | |

### Port 16 — Layar Permintaan & Persetujuan Material (§113, §114) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-270000_AddMaterialRequestMenu.php` | baru — menu + 4 permission |
| `app/Controllers/MaterialRequest.php` | baru |
| `app/Views/material_requests/` | baru — 6 berkas |
| `app/Config/Routes.php` | + 6 rute |
| `tests/database/MaterialRequestViewTest.php` | baru — 7 test |

Port 13 membangun modelnya; tanpa layar, modul itu tidak dapat dipakai siapa pun. Dua layar yang
diminta dokumen kini ada.

#### §33 dijaga di lapisan yang berbeda

Port 13 menjaga §33 di service: `approve()` tidak menyentuh `requested_qty`. Tetapi ada celah yang
tidak dapat ditutup dari sana — **kalau kolom "Diminta" menjadi isian di layar**, MOQ dapat
menghapus jejak permintaan aslinya lewat form, dan service tidak akan tahu apa-apa.

Karena itu ada test tersendiri yang merender tabel persetujuannya dan memastikan:

```php
assertStringNotContainsString('name="requested_qty[', $html);
assertStringContainsString('name="approved_qty[', $html);
```

Kolom "Diminta" selalu teks; yang dapat disunting hanya "Disetujui" beserta alasannya. Baris yang
selisihnya bukan nol diberi latar peringatan, sehingga MOQ terlihat tanpa perlu dibandingkan manual.

#### §113 menampilkan kelima angka di baris yang sama

§28 menempatkan keputusan pada subcon **setelah** ia melihat kebutuhan, stok, reservasi, dan barang
dalam perjalanan. Layar permintaan karena itu menaruh kelima angka §22 di baris yang sama dengan
kolom isiannya — bukan di layar lain, yang memaksa operator mengingat angka sambil berpindah.

Peringatan §30 ikut tercetak di layar: *"Reserved adalah komitmen ke transaksi lain, bukan
penguncian fisik."* Itu dijaga oleh test, karena kalimat itulah yang mencegah operator salah
menyimpulkan bahwa stoknya sudah terkunci.

#### Temuan: tidak ada role ber-`role_type = PRINCIPAL`

§114 menempatkan persetujuan pada PT IRC. Saat memberikan hak akses, ternyata **tidak ada satu pun
role yang ber-`role_type = PRINCIPAL`**:

```
admin           -> SUPER_ADMIN
penjahit        -> SUBCON
admin_checkup2  -> QC
admin_checkup3  -> QC
```

Backfill port 3 hanya mengenali empat nama role yang ada, dan tidak satu pun mewakili pengguna
operasional IRC. Artinya §114 belum punya pemiliknya.

Itu tidak saya karang. Migration mencatatnya lewat log dan melewatinya; sampai pemilik proyek
menetapkan role mana yang mewakili PT IRC, hanya `SUPER_ADMIN` yang dapat menyetujui. Menebaknya —
misalnya memberi hak approve ke `admin` sambil menganggapnya IRC — justru akan mengaburkan pemisahan
yang §4 minta dijaga.

#### Halaman dipecah menjadi partial

Percobaan pertama menguji halaman penuh, dan gagal: `view.php` meng-`extend` layout dashboard, yang
tidak dapat dirender di luar konteks request (`did not close its own output buffers`).

Bagian intinya dipecah menjadi `_approval_table.php` dan `_material_picker.php` — sekaligus lebih
rapi, dan mengikuti pola yang sudah dipakai port 9. Halaman penuhnya tinggal meng-`include`.

Dua assertion sempat menjadi **sirkular**: menguji tombol "Serahkan" dan catatan persetujuan dengan
string yang ditempel test itu sendiri. Itu bukan test, hanya tampak seperti test — keduanya dibuang,
dan batasnya dinyatakan di docblock: penjagaan kedua elemen itu ada di halaman penuh dan **belum
tercakup test**.

#### Yang belum dikerjakan

- **`§113` belum menghitung saran kuantitas otomatis.** §28 meminta sistem menyarankan dari
  kekurangan proyeksi; `InventoryAvailabilityService::shortage()` menyediakan angkanya, tetapi
  menyambungkannya memerlukan pilihan schedule di layar — pekerjaan tersendiri.
- **Alokasi schedule belum dapat diisi dari layar.** Modelnya mendukung (§29), tampilannya sudah
  menampilkan asal-usulnya, tetapi form pembuatannya belum punya pemilih schedule.
- **Tiga layar sisanya belum dibuat**: §117 (produksi: usulan vs aktual), §120 (penerimaan FG:
  diterima baik vs ditolak), §121 (dashboard schedule). Ketiganya menempel pada layar yang sudah ada
  dan service-nya sudah siap sejak port 14–15.

### Ringkasan setelah Port 16

```
php spark routes                   → 298 rute
vendor/bin/phpunit --no-coverage   → OK (214 tests, 464 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 16 |
|---|---|
| H-01, C-03, C-04 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-01, C-02, C-06 | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| **§28–§33, §113, §114 Material Request & MOQ** | **beres** — kecuali saran otomatis & pemilih schedule |
| §42–§44 issue, return, konsumsi bersih | **sebagian** — layar §117 belum |
| §56–§58 accept/reject & disposisi | **sebagian** — layar §120 belum |
| §45 alur QC per subcon | **sebagian** |
| §19/§70 state machine schedule | masih terbuka |
| §15/§16 versi BOM | masih terbuka |
| §67 hash PDF | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 17 | Layar produksi & penerimaan FG | §117, §120, §121 | service-nya siap sejak port 14–15 |
| 18 | Versi BOM + snapshot pada schedule | §15, §16 | menopang §42 dan reproduksibilitas |
| 19 | State machine schedule | §19, §70 | tujuh kolom status jadi satu |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| — | **Role PRINCIPAL** | §4, §114 | butuh keputusan pemilik proyek |

### Port 17 — Layar Produksi, Penerimaan FG & Dashboard Schedule (§117, §120, §121) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Views/transactions/_schedule_fulfillment.php` | baru — §121 |
| `app/Views/transactions/_fg_quarantine.php` | baru — §58, §120 |
| `app/Views/transactions/_material_consumption.php` | baru — §117 |
| `app/Views/transactions/view.php` | + 3 panel |
| `app/Controllers/Transaction.php` | `view()` mengirim data ketiganya |
| `app/Controllers/DeliveryProduct.php` | **dua query pemenuhan diperbaiki** |
| `app/Services/MaterialIssueService.php` | + `consumptionForTransaction()` |
| `tests/database/ScheduleDashboardViewTest.php` | baru — 10 test |

Tanpa migration dan tanpa rute baru: ketiga panel menempel pada layar schedule yang sudah ada,
sehingga penjagaan kepemilikan dari port 3 tetap berlaku apa adanya (§5).

#### Perbaikan kebenaran, bukan sekadar tampilan

Port 15 mencatat dua query pemenuhan schedule yang masih memakai `qty_received`
(`DeliveryProduct.php:757` dan `:820`), dan menundanya sampai layarnya ada. Keduanya kini diperbaiki
bersama panelnya:

```sql
-- sebelum
SUM(dpd.qty_received)
-- sesudah
SUM(COALESCE(dpd.qty_accepted, dpd.qty_received))
```

Artinya barang yang **ditolak IRC** tidak lagi terhitung memenuhi schedule (§57). `COALESCE` menjaga
baris lama yang `qty_accepted`-nya belum terisi — pada baris itu keduanya memang sama, karena sistem
lama tidak pernah menolak apa pun.

#### §121: yang dikirim bukan yang memenuhi

§121 menutup pasalnya dengan larangan yang tegas: *"Jangan menghitung penyelesaian hanya dari
kuantitas yang dikirim."* Panelnya karena itu memisahkan keempat angkanya — dikirim, diterima fisik,
diterima baik, ditolak — dan menghitung sisa kewajiban hanya dari yang diterima baik.

Seperti §112 pada port 9, larangan itu tidak dapat dijaga oleh test service saja: yang dilanggar
adalah **angka yang muncul di layar**. Test-nya merender panelnya sungguhan.

Yang paling telanjang: barang sudah dikirim 10, belum satu pun diterima-baik, dan outstanding masih
**100 penuh**. Kalau dihitung dari qty dikirim, angka itu akan berbunyi 90 — schedule tampak hampir
selesai padahal belum ada apa pun yang diterima.

#### §58 dan §120: karantina yang terlihat

Karantina yang tidak tampak di layar sama saja dengan tidak ada — barangnya akan tertinggal tanpa
ada yang memutuskan nasibnya. Panelnya menampilkan barang tolak yang menunggu keputusan, dan hilang
sendiri begitu diputuskan.

#### §117: usulan berdampingan dengan kejadian

§117 meminta "Recommended Material Issue" dan "Actual Material Issue" berdampingan. Keduanya sebaris
bukan demi kelengkapan — §42 memisahkan BOM (rencana) dari issue (kejadian), dan perbedaan itu hanya
terlihat bila keduanya ada di baris yang sama.

§44 ikut dicetak di catatan bawah: konsumsi **tidak** dihitung dari jumlah barang jadi. Itu dijaga
test, karena kalimat itulah yang mencegah operator salah menyimpulkan.

`consumptionForTransaction()` menggabungkan beberapa dokumen pengeluaran **per material**, bukan per
dokumen — yang ingin dilihat operator adalah totalnya. Nilai yang tidak diketahui tetap tidak
diketahui: menjumlahkannya dengan nol akan membuatnya tampak sudah terhitung (§149).

#### Satu test yang premisnya salah

`testFulfillmentPanelIsEmptyWhenNothingWasDelivered` gagal, dan ternyata **premis saya yang keliru**
— fixture-nya memang sudah punya surat jalan terkonfirmasi, jadi panelnya benar tidak kosong.
Diganti dengan test yang justru lebih bernilai: memastikan qty dikirim **tidak** memenuhi apa pun.

Empat test lain sempat gagal karena CI4 menyisipkan komentar `DEBUG-VIEW` ke dalam hasil render,
sehingga panel kosong tidak menghasilkan string kosong. Assertion-nya diubah memeriksa tidak adanya
**isi** panel.

#### Yang belum dikerjakan

- **Layar penerimaan belum punya kolom isian "Diterima Baik"/"Ditolak"** (§120). Panel karantinanya
  sudah ada dan controller sudah siap menerima (`acceptedMap` sejak port 15), tetapi form
  konfirmasinya belum menampilkan kolomnya — sehingga penolakan baru dapat dicatat lewat service.
- **Keputusan disposisi belum punya layar** (§58): return, rework, scrap, terima dengan penyimpangan.
- **Layar produksi (`dashboards/checkup`) belum menampilkan panel konsumsi.** Panelnya menempel di
  layar schedule, yang menampilkan seluruh pengeluaran untuk schedule itu; menempelkannya juga di
  layar produksi per-checkup adalah langkah tersendiri.

### Ringkasan setelah Port 17

```
php spark routes                   → 298 rute
vendor/bin/phpunit --no-coverage   → OK (224 tests, 488 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 17 |
|---|---|
| H-01, C-03, C-04, C-01, C-02, C-06 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| §28–§33, §113, §114 Material Request & MOQ | **beres** |
| **§42–§44, §117 issue/return & konsumsi** | **beres** — peralihan dari jalur lama belum |
| **§56–§58, §120, §121 accept/reject & pemenuhan** | **beres** — kolom isian & layar disposisi belum |
| §45 alur QC per subcon | **sebagian** |
| §19/§70 state machine schedule | masih terbuka |
| §15/§16 versi BOM | masih terbuka |
| §67 hash PDF | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 18 | Versi BOM + snapshot pada schedule | §15, §16 | menopang §42 dan reproduksibilitas |
| 19 | State machine schedule | §19, §70 | tujuh kolom status jadi satu |
| 20 | Kolom isian penerimaan & layar disposisi | sisa §120, §58 | |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| — | **Role PRINCIPAL** | §4, §114 | butuh keputusan pemilik proyek |

### Port 18 — Versi BOM & Snapshot Kebutuhan (§15, §16, §68, §90) · selesai sebagian

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-280000_AddBomRevisionAndSnapshot.php` | baru |
| `app/Services/BomRevisionService.php` | baru |
| `app/Controllers/MainBomDetail.php` | + `denyIfBomInUse()`, 3 penjaga |
| `tests/database/BomRevisionServiceTest.php` | baru — 12 test |

#### Setengahnya ternyata sudah aman

Dugaan awal saya: schedule lama akan dihitung ulang memakai BOM terbaru. **Itu tidak benar.**
`transaction_details.fix_main_bom_id` menyimpan BOM mana yang dipakai, dan
`Transactions::getWithDetails()` memang menjoin `main_boms.id = fix_main_bom_id` — jadi schedule
lama tidak melompat ke BOM lain.

Yang tidak aman adalah **isi BOM itu sendiri**. Ketiga BOM yang ada sudah dipakai 9 baris schedule,
dan `MainBomDetail::update()` tidak punya satu pun penjagaan. Menyunting `quantity` sebuah komponen
akan mengubah kebutuhan material schedule yang sudah lama berjalan — persis yang §68 larang.

Menyematkan id header saja tidak cukup, karena **yang menentukan hasil adalah angkanya, bukan
barisnya.**

#### Dua penjagaan

**1. BOM terpakai tidak dapat disunting.** `assertEditable()` dipasang di `update()` dan `delete()`
— termasuk menonaktifkan komponen, yang juga mengubah isi BOM. Pesan penolakannya menyebutkan jalan
keluarnya (§16: buat revisi baru), supaya operator tidak menyimpulkan bahwa BOM tak dapat diubah
selamanya. Itu dijaga test tersendiri.

**2. Snapshot angka BOM.** `transaction_detail_bom_snapshots` menyimpan kebutuhan **apa adanya**
saat schedule memakainya. Inilah yang membuat perhitungan lama benar-benar dapat direproduksi
(§16, §90) — dibaca tanpa menyentuh master sama sekali. Test mengubah master menjadi 99 lalu
memastikan snapshot tetap 5.

Kode dan nama material ikut disnapshot (§90), sehingga dokumen lama tetap terbaca sekalipun master
produknya kelak diganti namanya.

#### `revision` menjadikan revisi sebagai baris baru

§15 membedakan BOM berdasarkan FG + Subcon + Revisi. Indeks unik atas ketiganya yang membuat revisi
baru menjadi **baris baru**, bukan menimpa yang lama. `createRevision()` menyalin komponennya lebih
dulu — revisi bermula sebagai duplikat lalu disunting, sehingga perubahannya terbaca sebagai selisih
terhadap revisi sebelumnya. Yang lama dinonaktifkan, **tidak dihapus**, karena schedule lama masih
menunjuknya.

#### `driftFor()` — jaring pengaman selama peralihan

Penjagaan baru terpasang di `MainBomDetail`. Jalur lain (import BOM, penyuntingan langsung) belum.
`driftFor()` membandingkan snapshot dengan master dan melaporkan bedanya — sehingga penyimpangan
**terlihat** alih-alih diam. Komponen yang hilang dari master juga terhitung menyimpang: schedule
lama tetap membutuhkannya.

#### Backfill 18 baris snapshot

Snapshot untuk schedule yang sudah ada diisi dari BOM yang memang dirujuk `fix_main_bom_id`. Itu
bukan rekonstruksi karangan (§89): rujukannya eksplisit, dan belum ada mekanisme apa pun yang
mengubah isi BOM sejak dipakai.

#### Catatan teknis: berkas ber-CRLF

Beberapa berkas di repo ini memakai CRLF, dan pencarian teks berbasis `\n` gagal sunyi terhadapnya —
tiga percobaan penyuntingan gagal sebelum sebabnya ketemu. Skrip penyuntingan kini menormalkan
line ending lalu mengembalikannya seperti semula.

#### Yang belum dikerjakan

- **`snapshot()` belum dipanggil saat schedule dibuat.** Backfill mengisi yang sudah ada, tetapi
  schedule baru belum otomatis mendapat snapshot — penyambungannya ada di jalur import
  (`ExcelImportService`), dan itu jalur yang sedang dipakai produksi. §99 meminta perubahan seperti
  itu dilakukan sebagai langkah tersendiri yang dapat ditinjau.
- **Perhitungan kebutuhan belum membaca snapshot.** `Transactions::getWithDetails()` masih membaca
  `main_bom_details` lewat header. Selama BOM terpakai tidak dapat disunting, hasilnya sama; begitu
  penyambungannya dilakukan, `snapshotOf()` yang menjadi sumbernya.
- **Belum ada layar revisi BOM.** `createRevision()` baru dapat dipanggil lewat service.
- **§68 untuk pricelist** sudah ditutup port 5 lewat snapshot komersial; untuk konversi satuan
  khusus produk belum diperiksa.

### Ringkasan setelah Port 18

```
php spark routes                   → 298 rute
vendor/bin/phpunit --no-coverage   → OK (236 tests, 513 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status setelah Port 18 |
|---|---|
| H-01, C-03, C-04, C-01, C-02, C-06 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| §28–§33, §113, §114 Material Request & MOQ | **beres** |
| §42–§44, §117 issue/return & konsumsi | **beres** |
| §56–§58, §120, §121 accept/reject & pemenuhan | **beres** |
| **§15/§16/§68 versi BOM & snapshot** | **sebagian** — penjagaan & snapshot ada, penyambungan belum |
| §45 alur QC per subcon | **sebagian** |
| §19/§70 state machine schedule | masih terbuka |
| §67 hash PDF | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 19 | State machine schedule | §19, §70 | tujuh kolom status jadi satu |
| 20 | Sambungkan snapshot BOM ke import & perhitungan | sisa §16 | menyentuh jalur produksi |
| 21 | Kolom isian penerimaan & layar disposisi | sisa §120, §58 | |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| — | **Role PRINCIPAL** | §4, §114 | butuh keputusan pemilik proyek |

### Port 19 — Daur Hidup Schedule (§19, §70, §71) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Enums/ScheduleLifecycle.php` | baru |
| `app/Services/ScheduleLifecycleService.php` | baru |
| `app/Commands/ScheduleStatus.php` | baru — `spark schedule:status` |
| `app/Services/AbstractTransactionService.php` | pembatalan dijaga §19 |
| `app/Controllers/Transaction.php`, `_schedule_fulfillment.php` | lencana status |
| `tests/database/ScheduleLifecycleServiceTest.php` | baru — 14 test |

Tanpa migration: tidak ada satu pun kolom baru.

#### Ketujuh kolom status ternyata bukan state machine yang pecah

Dugaan awal saya: tujuh kolom status pada `transactions` adalah satu daur hidup yang terpecah, dan
tugasnya menyatukannya menjadi satu kolom.

**Itu keliru.** Setelah ditelusuri, ketujuhnya adalah penanda **fase yang berbeda** — masing-masing
menjawab pertanyaannya sendiri:

```
status_po           status_sj (alur material, memakai TransactionStatus 0–3)
status_production   status_fg
status_bill         status_cancel        status_accept_item
```

Menggantinya dengan satu kolom justru **membuang informasi**.

Yang benar-benar hilang adalah daur hidup §19 itu sendiri — DRAFT → RELEASED → IN_PROGRESS →
COMPLETED → VOID — yang tidak dapat dijawab oleh satu pun kolom yang ada.

#### Diturunkan, bukan disimpan

§70 menyebutkannya langsung:

> Jangan menduplikasi status turunan bila ia dapat dihitung dengan aman.

Karena itu **tidak ada kolom kedelapan**. Daur hidupnya dihitung dari fakta yang sudah ada, sehingga
tidak dapat berbeda dari kenyataan. Kolom saldo yang menyimpang adalah persis masalah yang ditutup
pada C-02 dan C-08; menambahkannya lagi di sini berarti mengulanginya.

Ada satu test yang menjaga sifat itu secara khusus: mengubah **kejadian** (penerimaan FG), lalu
memastikan statusnya ikut bergerak — tanpa satu pun kolom status ditulis.

#### COMPLETED memakai definisi §19 yang sebenarnya

> Schedule fulfilled according to Accepted FG Receipt by IRC.

Bukan "sudah dikirim", dan bukan pula "sudah diterima fisik". Bentuk yang paling mudah keliru
dijadikan test tersendiri: seluruh target sudah dikirim **dan** diterima fisik, tetapi sebagian
ditolak — schedule **belum** selesai (§57).

`isFulfilled()` juga menolak menyatakan selesai untuk schedule tanpa satu pun pengiriman:
menyatakannya selesai berarti mengklaim sesuatu yang tidak pernah dikerjakan.

IN_PROGRESS diperiksa dari **dua** tanda, bukan satu: produksi tercatat, **atau** FG sudah diterima
sebagian. Keduanya sah karena §53 mengizinkan schedule dipenuhi dari stok FG yang sudah ada, tanpa
produksi baru.

#### §19 dijaga pada pembatalan

> Should normally be allowed only if there are no meaningful downstream transactions.

`cancelTransaction()` kini menolak membatalkan schedule yang produksinya sudah tercatat atau FG-nya
sudah diterima baik — membatalkannya akan menghapus fakta yang sudah terjadi. Pesannya menunjuk
jalan keluarnya: gunakan revisi.

#### Diperiksa terhadap data nyata

```
$ php spark schedule:status

| 1 | 6.001/PPIC/... | IN_PROGRESS | sj=3 cancel=0 |
| 2 | 6.002/PPIC/... | IN_PROGRESS | sj=3 cancel=0 |
| 3 | 6.003/PPIC/... | IN_PROGRESS | sj=3 cancel=0 |
| 4 | 6.004/PPIC/... | DRAFT       | sj=0 cancel=0 |
| 5 | 6.005/PPIC/... | RELEASED    | sj=3 cancel=0 |
```

Hasilnya masuk akal, termasuk pembedaan yang halus: **tx#3 IN_PROGRESS meski tidak punya satu pun
checkup** — karena FG-nya memang sudah diterima. Itu §53 bekerja. Sementara tx#5 sudah dilepas
tetapi belum bergerak sama sekali.

Kolom lama ikut ditampilkan di perintah itu, supaya penurunannya dapat dibandingkan dengan penanda
fase yang ada (§146).

#### Yang belum dikerjakan

- **REVISED belum ada.** §19 mencantumkannya, tetapi mekanisme revisi schedule (menyimpan versi
  sebelumnya) belum dibangun — dan menambahkan keadaan yang tidak dapat dicapai hanya akan
  menyesatkan. Enum-nya sengaja tidak memuatnya.
- **Ketujuh kolom lama tetap ditulis seperti sebelumnya.** Daur hidup ini membaca, tidak menulis.
  Menyatukannya adalah pekerjaan tersendiri yang menyentuh banyak jalur sekaligus (§99).
- **Layar daftar schedule belum menampilkan lencananya** — baru layar detail dan `spark
  schedule:status`.

### Ringkasan setelah Port 19

```
php spark routes                   → 298 rute
vendor/bin/phpunit --no-coverage   → OK (250 tests, 533 assertions)
php spark inventory:reconcile      → tidak ada selisih
php spark schedule:status          → 5 schedule, penurunannya masuk akal
```

| Temuan | Status setelah Port 19 |
|---|---|
| H-01, C-03, C-04, C-01, C-02, C-06 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| §28–§33, §113, §114 Material Request & MOQ | **beres** |
| §42–§44, §117 issue/return & konsumsi | **beres** |
| §56–§58, §120, §121 accept/reject & pemenuhan | **beres** |
| §15/§16/§68 versi BOM & snapshot | **sebagian** |
| **§19/§70 daur hidup schedule** | **beres** — kecuali REVISED |
| §45 alur QC per subcon | **sebagian** |
| §67 hash PDF | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 20 | Sambungkan snapshot BOM ke import & perhitungan | sisa §16 | menyentuh jalur produksi |
| 21 | Kolom isian penerimaan & layar disposisi | sisa §120, §58 | |
| 22 | Hash & immutability PDF | §67 | belum tersentuh |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| — | **Role PRINCIPAL** | §4, §114 | butuh keputusan pemilik proyek |

### Port 20 — Menyambungkan Snapshot BOM ke Jalur Produksi (sisa §16, §68) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Services/AbstractTransactionService.php` | + `snapshotBomRequirements()`, dipanggil setelah schedule dibuat |
| `app/Models/Transactions.php` | kebutuhan dibaca dari snapshot (2 query) |
| `tests/database/BomSnapshotWiringTest.php` | baru — 3 test |

Tanpa migration: seluruh strukturnya sudah dibangun port 18.

#### Snapshot yang tidak tersambung tidak berarti apa-apa

Port 18 membangun `transaction_detail_bom_snapshots` dan membuktikan bahwa `snapshotOf()` kebal
terhadap perubahan master. Tetapi selama **perhitungan kebutuhan masih membaca master**, kekebalan
itu tidak berarti apa pun bagi pengguna — angka yang dipakai sistem tetap ikut berubah.

Port ini menutup dua sambungan yang tersisa:

**1. Snapshot dibekukan saat schedule dibuat.** Dipanggil setelah `insertBatch()`, karena batch
tidak mengembalikan id per baris; barisnya dibaca kembali dari database. `snapshot()` sendiri
idempotent, jadi pemanggilan ulang tidak menggandakan maupun menimpa.

**2. Kebutuhan dibaca dari snapshot.**

```sql
COALESCE(main_bom_details.quantity, 0)
→ COALESCE(tdbs.quantity, main_bom_details.quantity, 0)
```

#### Satu angka, bukan seluruh query

Query kebutuhan itu memuat banyak hal sekaligus — satuan, konversi, harga, kode produk. Memindahkan
seluruh sumbernya ke snapshot berarti snapshot harus membawa semuanya, dan itu perubahan besar pada
jalur yang sedang dipakai produksi.

Yang diganti karena itu **satu angka**: `material_quantity`, yaitu kebutuhan per FG — satu-satunya
nilai yang menentukan hasil perhitungan, dan satu-satunya yang berisiko berubah retroaktif. Sisanya
tetap dari master, di mana perubahan memang seharusnya berlaku.

`COALESCE` menjaga baris yang belum bersnapshot: pada baris itu master yang dipakai, bukan nol
(§146). Ada test tersendiri untuk itu — tanpa penjagaan ini, schedule yang belum sempat di-backfill
akan kehilangan kebutuhannya sama sekali.

#### Kegagalan snapshot tidak menggagalkan import

Snapshot adalah jaring pengaman. Kehilangannya lebih baik daripada menggagalkan import yang datanya
sudah benar, jadi kegagalannya dicatat ke log — dan `driftFor()` dari port 18 tetap dapat
menemukannya.

#### Yang diuji adalah sambungannya

`BomSnapshotWiringTest` sengaja memanggil `findWithDetailsOrFail()` — bukan service BOM — karena
yang sedang diuji adalah query yang **benar-benar dipakai** alur perhitungan. Tiga hal dikunci:

| Test | Yang dijaga |
|---|---|
| master diubah setelah snapshot | kebutuhan **tidak** ikut berubah (§68) |
| belum bersnapshot | master yang dipakai, bukan nol (§146) |
| snapshot schedule lain | tidak bocor ke schedule ini |

#### Satu asumsi keliru

Fixture pertama mengisi `main_boms.main_product_id` dengan id **baris stok**, padahal kolom itu
menunjuk `main_products`. Ketahuan dari pelanggaran foreign key, bukan dari pembacaan kode.

### Ringkasan setelah Port 20

```
php spark routes                   → 298 rute
vendor/bin/phpunit --no-coverage   → OK (253 tests, 538 assertions)
php spark inventory:reconcile      → tidak ada selisih
php spark schedule:status          → 5 schedule, penurunannya masuk akal
```

| Temuan | Status di `port-foundation` |
|---|---|
| H-01, C-03, C-04, C-01, C-02, C-06 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| §28–§33, §113, §114 Material Request & MOQ | **beres** |
| §42–§44, §117 issue/return & konsumsi | **beres** |
| §56–§58, §120, §121 accept/reject & pemenuhan | **beres** |
| **§15/§16/§68 versi BOM & snapshot** | **beres** — tersambung ujung ke ujung |
| §19/§70 daur hidup schedule | **beres** — kecuali REVISED |
| §45 alur QC per subcon | **sebagian** |
| §67 hash PDF | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 21 | Kolom isian penerimaan & layar disposisi | sisa §120, §58 | |
| 22 | Hash & immutability PDF | §67 | belum tersentuh sama sekali |
| 23 | `checkup_stages` + migrasi riwayat QC | sisa §45, §49 | harus memindahkan riwayat tanpa merusaknya |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| — | **Role PRINCIPAL** | §4, §114 | butuh keputusan pemilik proyek |

### Port 21 — Kolom Isian Penerimaan & Layar Disposisi (§57, §58, §120) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Views/dashboards/delivery_products.php` | + kolom "Diterima Baik" & "Ditolak" |
| `app/Controllers/FgRejection.php` | baru |
| `app/Views/fg_rejections/` | baru — 2 berkas |
| `app/Config/Routes.php` | + 2 rute |
| `tests/database/FgRejectionViewTest.php` | baru — 7 test |

Tanpa migration: strukturnya sudah dibangun port 15.

#### Kolom yang membuat §57 dapat dipakai

Port 15 menambahkan `qty_accepted`/`qty_rejected` dan controller sudah siap menerimanya
(`acceptedMap`), tetapi form konfirmasi belum punya kolomnya — sehingga **penolakan hanya dapat
dicatat lewat service**, tidak oleh operator.

Form penerimaan FG kini memisahkan ketiganya:

```
Diterima Fisik   →  yang benar-benar sampai
Diterima Baik    →  yang menambah stok IRC dan memenuhi schedule
Ditolak          →  dihitung otomatis, masuk karantina
```

Dua hal dijaga di layar, dan tetap diperiksa lagi di server (§108):

- **Diterima baik tidak boleh melebihi diterima fisik** (§102). Isian dijepit seketika, dan submit
  ditolak bila tetap dilanggar.
- **Status "Match/Diff" kini membandingkan yang DITERIMA BAIK dengan yang dikirim** — bukan yang
  diterima fisik. Itulah yang menentukan pemenuhan schedule (§56); membandingkan yang salah akan
  menampilkan "Match" pada pengiriman yang sebagian barangnya ditolak.

#### Karantina tanpa layar keputusan hanya menunda masalah

§58 meminta barang tolak masuk karantina lebih dulu, lalu nasibnya ditentukan **secara sadar**.
Port 15 membangun karantinanya dan port 17 membuat isinya terlihat — tetapi keputusannya tidak
dapat diambil siapa pun, sehingga barangnya akan mengendap selamanya.

Layar keputusan menutupnya. Tiga hal yang dijaga test:

| Yang dijaga | Kenapa |
|---|---|
| `QUARANTINE` tidak muncul sebagai pilihan | ia keadaan awal, bukan keputusan |
| pilihan yang menambah stok IRC ditandai | akibatnya harus diketahui **sebelum** memilih, bukan sesudahnya |
| ketidakbolehubahan dinyatakan | §66: keputusan hanya dapat diubah lewat revisi |

Aturan "hanya `ACCEPT_WITH_DEVIATION` yang menambah stok" tetap ditegakkan di `FgReceiptService`,
bukan di layar (§2.2) — layar hanya menyampaikannya.

#### Hak akses menumpang, bukan menu baru

Rutenya memakai `permission:deliveryproducts.*`. Keputusan ini adalah kelanjutan langsung dari
penerimaan FG; memisahkannya menjadi menu tersendiri akan menuntut pemberian hak baru tanpa alasan
yang jelas (§141) — dan hak yang harus diberikan manual cenderung tidak pernah diberikan.

Scope perusahaan tetap ditegakkan di server (§5): `quarantined()` menyaring per transaksi, jadi
penyaringan per perusahaan dilakukan di controller — bukan disembunyikan di layar.

### Ringkasan setelah Port 21

```
php spark routes                   → 300 rute
vendor/bin/phpunit --no-coverage   → OK (260 tests, 550 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status di `port-foundation` |
|---|---|
| H-01, C-03, C-04, C-01, C-02, C-06 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| §28–§33, §113, §114 Material Request & MOQ | **beres** |
| §42–§44, §117 issue/return & konsumsi | **beres** |
| **§56–§58, §120, §121 accept/reject & disposisi** | **beres** |
| §15/§16/§68 versi BOM & snapshot | **beres** |
| §19/§70 daur hidup schedule | **beres** — kecuali REVISED |
| §45 alur QC per subcon | **sebagian** |
| §67 hash PDF | masih terbuka |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 22 | Hash & immutability PDF | §67 | belum tersentuh sama sekali |
| 23 | `checkup_stages` + migrasi riwayat QC | sisa §45, §49 | harus memindahkan riwayat tanpa merusaknya |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| — | **Role PRINCIPAL** | §4, §114 | butuh keputusan pemilik proyek |

### Port 22 — Sidik Jari & Immutability PDF (§67, §124) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-290000_CreateDocumentPdfs.php` | baru |
| `app/Services/DocumentPdfService.php` | baru |
| `app/Commands/DocumentsVerifyHash.php` | baru — `spark documents:verify-hash` |
| 7 berkas `*PdfService.php` | mencatat sidik jari saat PDF terbit |
| `tests/database/DocumentPdfServiceTest.php` | baru — 9 test |

#### "Tidak ditimpa" bukan hal yang sama dengan "tidak berubah"

Sebagian §67 sudah terpenuhi sebelum port ini: ketujuh generator PDF menolak menimpa berkas yang
sudah ada — *"Generate once, never overwrite."* Jadi PDF tidak berubah hanya karena diunduh ulang.

Tetapi itu hanya mencegah **aplikasi** menimpanya. Berkas di disk dapat diganti dari luar, dan tanpa
sidik jari tidak ada satu pun cara mengetahuinya. Pada dokumen yang dipakai untuk settlement
(§27, §82), PDF yang diam-diam diganti akan terlihat sah — dan satu-satunya pembandingnya adalah
ingatan orang.

Dua hal yang juga belum ada: catatan **kapan** PDF diterbitkan dan **oleh siapa**, serta revisinya
(§67 menyebut "document revision/version" secara khusus).

#### Append-only, supaya perubahannya dapat ditelusuri

`document_pdfs` tidak pernah menimpa barisnya. Penerbitan ulang dengan isi berbeda menjadi **revisi
baru**, sehingga sidik jari yang lama tetap ada — itulah yang membuat perubahannya dapat
**ditelusuri**, bukan sekadar terdeteksi.

Sebaliknya, menerbitkan ulang PDF yang **identik** tidak menghasilkan revisi: isinya sama, jadi
tidak ada yang berubah untuk dicatat.

#### Tiga keadaan, bukan dua

Verifikasi membedakan `OK`, `MODIFIED`, dan `MISSING`. Berkas yang hilang bukan hal yang sama dengan
berkas yang berubah — penanganannya berbeda, jadi keadaannya juga dibedakan.

Test terpenting justru yang **mengubah berkasnya**, lalu memastikan perubahannya tertangkap. Sidik
jari yang tidak pernah diuji terhadap perubahan sungguhan hanya memberi rasa aman.

#### Kegagalan mencatat tidak menggagalkan penerbitan

PDF yang sudah benar lebih berharga daripada catatannya. Kegagalan pencatatan dicatat ke log, dan
`documents:verify-hash` akan menampilkan apa yang belum tercatat.

#### `documents:verify-hash` — disebut §124 secara harfiah

Perintahnya menolak menyarankan penerbitan ulang sebagai jalan keluar bagi PDF yang berubah:
menerbitkan ulang **menghapus bukti** bahwa perubahannya pernah terjadi. Yang disarankan adalah
menelusuri sebabnya lebih dulu.

#### Catatan: jalur disimpan relatif terhadap `FCPATH`

Catatan menyimpan jalur relatif, bukan absolut — supaya tetap berlaku bila aplikasi dipindah
direktori. Verifikasi menyusunnya kembali dari `FCPATH`.

### Ringkasan setelah Port 22

```
php spark routes                   → 300 rute
vendor/bin/phpunit --no-coverage   → OK (269 tests, 569 assertions)
php spark inventory:reconcile      → tidak ada selisih
php spark documents:verify-hash    → belum ada PDF tercatat (belum ada yang diterbitkan)
```

| Temuan | Status di `port-foundation` |
|---|---|
| H-01, C-03, C-04, C-01, C-02, C-06 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| §28–§33, §113, §114 Material Request & MOQ | **beres** |
| §42–§44, §117 issue/return & konsumsi | **beres** |
| §56–§58, §120, §121 accept/reject & disposisi | **beres** |
| §15/§16/§68 versi BOM & snapshot | **beres** |
| §19/§70 daur hidup schedule | **beres** — kecuali REVISED |
| **§67/§124 sidik jari & immutability PDF** | **beres** |
| §45 alur QC per subcon | **sebagian** |

### Berikutnya

| # | Port | Menutup | Catatan |
|---|---|---|---|
| 23 | `checkup_stages` + migrasi riwayat QC | sisa §45, §49 | harus memindahkan riwayat tanpa merusaknya |
| 6b | Retur + `materials.quantity` ke ledger | sisa C-08 | butuh keputusan pemilik proyek |
| — | **Role PRINCIPAL** | §4, §114 | butuh keputusan pemilik proyek |

### Port 23 — Penyimpanan Tahap QC & Revisi (§45, §49, §142) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Database/Migrations/2026-08-29-300000_CreateCheckupStages.php` | baru + migrasi 9 baris riwayat |
| `app/Services/QualityControlService.php` | + `recordStage()`, `currentStage()`, `stageRevisions()`, `stageSummaryFromStages()` |
| `tests/database/CheckupStageRevisionTest.php` | baru — 11 test |

#### §45 sebelumnya baru separuh

Port 10 memindahkan **bentuk** alur QC dari kode ke data: berapa tahap, apa namanya, mana yang
final. Tetapi **angkanya** masih tersimpan di kolom tetap — `total_ok1/2/3`, `total_ng1/2/3`.

Artinya subcon boleh punya alur berbeda **hanya selama alurnya tetap muat di tiga kolom**. Alur
berempat tahap tidak punya tempat menyimpan hasilnya sama sekali; service hanya mencatat peringatan
lalu membacanya sebagai nol.

`checkup_stages` menutupnya. Ada test yang mencatat keempat tahap sebuah alur berempat — termasuk
tahap yang **tidak punya `legacy_slot`** — dan memastikan hasilnya tersimpan beserta rantai
inputnya.

#### §49: koreksi tidak lagi menghapus angka sebelumnya

> Riwayat QC yang sudah final tidak boleh ditimpa. Simpan Revisi 0, Revisi 1. Sistem boleh menandai
> revisi terakhir sebagai yang berlaku, tetapi nilai lama tetap dapat diaudit.

Sebelumnya koreksi menimpa: sekali operator memperbaiki hitungan, angka sebelumnya hilang
selamanya — padahal justru selisih itulah yang perlu dijelaskan.

Sekarang setiap pencatatan menjadi baris tersendiri; revisi tertinggi yang berlaku, yang lebih
rendah tetap terbaca berdampingan dengannya.

Satu aturan tambahan: **koreksi tanpa alasan ditolak**. Tanpa itu, revisi tidak dapat dibedakan dari
salah ketik yang kedua. Pencatatan pertama tidak memerlukannya.

#### Koreksi menular ke tahap berikutnya

§48 menetapkan input tahap berikutnya berasal dari good tahap sebelumnya. Kalau koreksi pada tahap 1
tidak menular ke input tahap 2, rantai itu putus tanpa ketahuan.

`stageInputFor()` karena itu mengutamakan `checkup_stages` bila tahap sebelumnya sudah tercatat di
sana, dan jatuh ke kolom lama bila belum (§146) — kedua sumber hidup berdampingan selama peralihan,
dan yang lebih baru menang. Ada test tersendiri: memperbaiki tahap 1 dari 98 menjadi 90, lalu
memastikan input tahap 2 ikut menjadi 90.

#### §102 dijaga database, bukan hanya kode

```sql
CHECK (good_qty + ng_qty <= input_qty)
```

Invarian yang hanya dijaga service akan bocor lewat jalur yang belum terjaga. Di sini ia dijaga
keduanya.

#### §142: riwayat dipindahkan, bukan ditafsirkan ulang

Sembilan baris tahap dari tiga checkup dipindahkan **apa adanya**, dipetakan lewat `legacy_slot`
yang di-seed port 10 — bukan lewat urutan yang ditebak. Rantai inputnya diturunkan sesuai §48, dan
hasilnya konsisten:

```
ck#1  105 → 103/2  →  103 → 102/1  →  102 → 100/2
ck#2  200 → 190/10 →  190 → 180/10 →  180 → 180/0
ck#3  500 → 500/0  →  500 → 490/10 →  490 → 480/10
```

Tahap yang belum diperiksa (waktu konfirmasinya kosong dan angkanya nol) dilewati: mencatatnya
berarti mengklaim pemeriksaan yang belum terjadi.

**Kolom lama tidak dihapus** dan tetap terisi untuk ketiga checkup itu.

#### Yang belum dikerjakan

- **`Checkup` controller belum memanggil `recordStage()`.** Alur yang berjalan masih menulis ke
  kolom lama, dan pemindahannya menyentuh jalur produksi — §99 meminta itu sebagai langkah
  tersendiri yang dapat ditinjau. Sampai itu terjadi, `checkup_stages` terisi hanya untuk riwayat
  yang dimigrasikan.
- **Layar QC belum menampilkan revisi.** `stageRevisions()` sudah siap.
- **§50 belum tersambung ke tahap.** Kolom `workflow_step_id` pada `ng_checkups` ada sejak port 10,
  tetapi pengisiannya menunggu layar QC yang mengikuti alur.

### Ringkasan setelah Port 23

```
php spark routes                   → 300 rute
vendor/bin/phpunit --no-coverage   → OK (280 tests, 593 assertions)
php spark inventory:reconcile      → tidak ada selisih
```

| Temuan | Status di `port-foundation` |
|---|---|
| H-01, C-03, C-04, C-01, C-02, C-06 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-08 stok tanpa ledger | **sebagian** — retur & `materials` tersisa |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **sebagian** |
| §28–§33, §113, §114 Material Request & MOQ | **beres** |
| §42–§44, §117 issue/return & konsumsi | **beres** |
| §56–§58, §120, §121 accept/reject & disposisi | **beres** |
| §15/§16/§68 versi BOM & snapshot | **beres** |
| §19/§70 daur hidup schedule | **beres** — kecuali REVISED |
| §67/§124 sidik jari & immutability PDF | **beres** |
| **§45 alur QC per subcon** | **beres** — penyambungan controller belum |
| **§49 revisi QC** | **beres** — layar belum |

### Yang tersisa

| # | Pekerjaan | Butuh |
|---|---|---|
| — | **Retur ke ledger** | keputusan pemilik proyek atas dua kekeliruan di `ReturModel` |
| — | **Role PRINCIPAL** | keputusan pemilik proyek: role mana yang mewakili PT IRC (§4, §114) |
| — | Penyambungan controller QC ke `recordStage()` | menyentuh jalur produksi (§99) |
| — | Peralihan pemotongan otomatis BOM ke dokumen issue | idem |
| — | Layar: revisi QC, riwayat audit, telusur dokumen penuh | — |

### Port 24 — Peralihan Jalur Produksi (§42, §45, §49, §96) · selesai

| Berkas | Perubahan |
|---|---|
| `app/Controllers/Checkup.php` | pemotongan stok → dokumen; tahap QC dual-write |
| `tests/database/CheckupProductionWiringTest.php` | baru — 8 test |

Tanpa migration: seluruh strukturnya sudah dibangun port 14 dan 23.

Dua peralihan yang sengaja ditunda sejak port 14 dan 23 karena menyentuh alur yang sedang dipakai
produksi. §99 meminta itu dilakukan sebagai langkah tersendiri yang dapat ditinjau — bukan
diselipkan ke dalam port yang membangun strukturnya.

#### 1. Pemotongan stok kini berbentuk dokumen (§42)

Sebelumnya `Checkup::create()` memotong stok **langsung ke ledger**:

```php
InventoryService::post(type: PRODUCTION_ISSUE, documentType: 'checkup', ...)
```

Mutasi itu sah dan tercatat, tetapi tidak punya dokumen yang dapat dibuka, dikoreksi, atau
dikembalikan sebagiannya. §43 (pengembalian sisa) karena itu tidak dapat dipakai sama sekali untuk
material yang dipotong lewat jalur ini.

Sekarang satu dokumen `material_issues` dibuat untuk seluruh BOM, dan ledger tetap bergerak lewat
`MaterialIssueService::issue()`.

**Yang perlu dinyatakan terus terang:** jumlahnya **masih berasal dari BOM** — yaitu rencana. §42
menghendaki operator mengonfirmasi jumlah sebenarnya, dan itu menunggu layar §117. Yang berubah di
sini adalah angka itu kini **punya tempat untuk dikoreksi**: `recommended_qty` menyimpan usulan BOM,
`issued_qty` menyimpan yang tercatat keluar, dan pengembalian sisa dapat dicatat terpisah tanpa
menyunting keduanya.

Ada test yang membuktikan kemampuan baru itu: mengembalikan 20 dari 500, lalu memastikan pengeluaran
aslinya tetap 500 dan konsumsi bersihnya 480.

#### Satu penerjemahan yang diperlukan

`main_bom_details` menyebut material lewat `main_product_id` (identitas produk), sedangkan dokumen
pengeluaran bekerja dengan `main_product_details.id` (identitas stok milik satu perusahaan).
Keduanya sengaja tidak sama: satu produk dapat punya stok di beberapa subcon (§5).

`materialStockRowFor()` menerjemahkannya, dan **mengembalikan null bila baris stoknya belum ada** —
dicatat ke log, bukan dibuatkan diam-diam. Baris stok yang muncul sendiri akan menyembunyikan master
data yang belum lengkap (§149).

#### 2. Tahap QC ditulis ke dua tempat (§45, §49, §96)

Kolom lama **tetap ditulis** — layar, PDF, dan laporan masih membacanya, dan mematikannya sekarang
akan merusak yang sedang berjalan (§146). `checkup_stages` ditulis bersamaan, karena hanya di
sanalah:

- revisi dapat disimpan tanpa menimpa nilai sebelumnya (§49);
- alur berlebih dari tiga tahap punya tempat (§45).

§96 menyebut pola ini sebagai langkah yang memang diharapkan: struktur baru diisi lebih dulu,
pembacaannya menyusul setelah terbukti.

Pencatatan ulang tahap yang sama otomatis menjadi **revisi** dengan alasan "Diperbarui lewat layar
checkup" — §49 menuntut alasan pada setiap koreksi, dan menyediakannya di sini lebih jujur daripada
membiarkan pencatatan gagal diam-diam.

**Kegagalan menulis ke `checkup_stages` tidak menggagalkan pencatatan QC.** Kolom lama sudah
tersimpan, dan menggagalkan seluruh proses karena catatan pendamping akan mendorong orang
menghindarinya. Kegagalannya dicatat ke log.

#### Yang belum berubah, dan itu disengaja

- **Pembacaan masih dari kolom lama.** Layar QC belum membaca `checkup_stages`; itu langkah
  berikutnya setelah dual-write terbukti berjalan pada data sungguhan.
- **Jumlah pengeluaran masih dari BOM.** Konfirmasi operator menunggu layar §117.

### Port 25 — Retur Dua Arah & Kondisi Stok (§22, §34, §35, §37, §57, §58, §64, §67, §111) · selesai

Retur adalah modul terakhir di rantai §150 yang belum pernah dikerjakan. Cakupannya melebar karena
satu temuan yang muncul saat menyiapkannya.

#### Temuan: ada stok yang benar-benar hilang dari ledger

```
subcon  FG_SHIPMENT      −10
IRC     FG_RECEIPT_IRC    +8
         selisih kirim-terima = 0 → tidak ada REVERSAL
                         ─────
                          −2   ← ada di gudang, tidak ada di ledger
```

Barang yang ditolak hanya tercatat sebagai baris `fg_rejections` — sebuah **fakta**, tetapi tanpa
**saldo**. Ini akibat langsung dari port 15: pemisahan diterima-baik/ditolak sudah benar menurut
§57, tetapi yang ditolak lalu tidak diberi tempat.

Lubang kedua: `FgRejectionDisposition::returnsToSubcon()` ada di enum tetapi **tidak pernah
dipanggil** — barang yang diputuskan kembali ke subcon tidak pernah benar-benar berpindah.

#### Kondisi stok disimpan sebagai kolom, bukan baris

Ada **7 query yang menjoin `main_product_details` lewat (produk, subcon)**, termasuk perhitungan
kebutuhan BOM di `Transactions.php:184` dan `:324`. Kalau kondisi dijadikan baris terpisah, join itu
mendadak cocok ke banyak baris dan kebutuhan material terhitung **berlipat, diam-diam**.

Sebagai kolom, `quantity` mempertahankan artinya persis seperti sekarang:

```
main_product_details
  quantity              ← BAIK      (kolom lama, arti tidak berubah)
  quantity_quarantine   ← KARANTINA (baru)
  quantity_damaged      ← RUSAK     (baru)
  quantity_rework       ← PERBAIKAN (baru)

inventory_movements + stock_condition (bawaan GOOD)
```

Sehingga ketujuh query itu **tidak perlu disentuh**, dan Available/BOM/perencanaan/pemenuhan tetap
benar. Terbukti: `material:outstanding` menghasilkan angka yang sama persis sebelum dan sesudah.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Enums/StockCondition.php` | baru — BAIK, KARANTINA, RUSAK, PERBAIKAN |
| `app/Enums/ReturDirection.php` | baru — MATERIAL_TO_IRC, FG_TO_SUBCON |
| `2026-08-29-310000_AddStockConditions.php` | baru |
| `2026-08-30-100000_RestructureReturs.php` | baru |
| `app/Services/InventoryService.php` | + kondisi pada `post()`, `balances()`, `transfer()`; `reconcile()` per kondisi |
| `app/Services/ReturService.php` | baru |
| `app/Services/ReturSjPdfService.php`, `ReturGrPdfService.php` | baru |
| `app/Services/FgReceiptService.php` | posting kedua sisi, disposisi menggerakkan stok, `awaitingReturn()` |
| `app/Controllers/DeliveryProduct.php` | qty tolak diposting ke karantina |
| `app/Controllers/Retur.php`, `app/Models/ReturModel.php` | disusun ulang di atas service |
| `app/Controllers/PdfController.php` | PDF retur dari berkas tersimpan |
| `app/Views/dashboards/retur.php` | disusun ulang, lintas transaksi |
| `app/Views/dashboards/main_product_detail.php` | kolom rincian kondisi (§111) |
| `app/Views/fg_rejections/_awaiting_return.php` | baru |
| `app/Views/pdf/sj_retur.php`, `po_gr_retur.php` | disusun ulang, arah-agnostik |
| `app/Commands/MigrateTests.php` | baru |
| 4 berkas test | baru — 37 test |

#### Ledger kini seimbang

```
subcon  FG_SHIPMENT      −10  BAIK
IRC     FG_RECEIPT_IRC    +8  BAIK
IRC     FG_RECEIPT_IRC    +2  KARANTINA   ← menutup kebocorannya
                        ─────
                           0

retur:  IRC    RETUR_OUT  −2  KARANTINA
        subcon RETUR_IN   +2  BAIK
                        ─────
                           0  tetap seimbang
```

#### Retur sebagai dokumen dua arah dan lintas transaksi

Bentuk lamanya tidak dapat menampung kejadian yang sebenarnya: `returs.transaction_id` dan
`delivery_product_id` masing-masing **tunggal**, dan `retur_details` tidak punya `transaction_id`
sama sekali. §64 menyebut persis keadaan ini — kolom tunggal akhirnya dikosongkan begitu sumbernya
lebih dari satu. Kedua tabel **kosong (0 baris)**, jadi ditata ulang tanpa memindahkan data siapa
pun; migration-nya menolak berjalan bila ternyata ada isinya.

Pengurangan dan penambahan sengaja **tidak** terjadi pada saat yang sama:

```
terbit (surat jalan)  → stok PENGIRIM berkurang, barangnya di jalan
konfirmasi (GR)       → stok PENERIMA bertambah sebesar yang DITERIMA (§37)
                        selisihnya dikembalikan ke pengirim (REVERSAL)
```

Retur material ke IRC sengaja tidak simetris: stok subcon berkurang, IRC **tidak** bertambah
(§34/§35). Bukti terimanya tetap terbit.

#### Dua kekeliruan `ReturModel::confirmRetur()` — hilang bersama methodnya

1. Barisnya dicari lewat `main_product_details.id`, lalu hasilnya ditulis dengan
   `$mainProductModel->update($detail['product_id'], …)` — id baris **stok** dipakai memperbarui
   tabel **produk**. Yang berubah adalah produk lain yang kebetulan ber-id sama.
2. Cabang `else`-nya menyisipkan `subcon_id` dan `is_active` ke `main_products`, yang tidak punya
   kedua kolom itu — jalur itu tidak pernah dapat berhasil.

Inilah dua kekeliruan yang membuat port 6 dilewati. Keduanya kini tidak ada lagi: stok hanya berubah
lewat `InventoryService`.

#### Temuan sampingan: `php spark migrate -g tests` berbahaya

`service('migrations')` memakai koneksi group **default**; `-g` hanya mengganti nama group untuk
penyaringan riwayat. Riwayat dibaca dari database **kerja**, disaring ke group `tests`, hasilnya
kosong — lalu **seluruh** migration dijalankan dari `InitialSchema` **terhadap database kerja**. Yang
menyelamatkan keadaan hanyalah kegagalan di migration pertama. Penggantinya `spark migrate:tests`,
yang membuat runner-nya sendiri dengan koneksi group `tests`.

#### Yang belum berubah, dan itu disengaja

- **`materials.quantity`** (stok global tanpa pemilik) masih di luar ledger.
- **Kondisi belum dipakai jalur material.** Penerimaan material masih seluruhnya BAIK; §37 sudah
  memisahkan qty diterima, tetapi belum ada layar yang menyatakan sebagian di antaranya cacat.

### Port 26 — QC Dibaca dari `checkup_stages` & Alur QC Dapat Disusun (§45, §48, §49, §51, §68, §90, §96) · selesai

Port 10 memindahkan **bentuk** alur QC ke data; port 23 memberi **hasilnya** tempat menyimpan yang
tidak terbatas tiga kolom. Yang belum sejak keduanya: **tidak ada satu pun yang membacanya**.
Dual-write yang tidak pernah dibaca hanya menambah biaya — dan dua hal ikut terkunci pada angka
mati.

#### Temuan 1: FG masuk persediaan sebelum pemeriksaan terakhir

`Checkup::update()` memposting FG pada cabang `status == 2`, tanpa memeriksa alurnya. Pada alur
empat tahap, tahap 3 **bukan** tahap akhir:

```
alur 4 tahap:  1 ──▶ 2 ──▶ 3 ──▶ 4 (akhir)
kode lama:                  ▲
                            └── FG masuk persediaan di sini
```

Barang yang belum lolos pemeriksaan terakhir karena itu sudah terhitung siap kirim. §51 menyatakan
dasarnya adalah QC **final**, dan tahap mana yang final adalah milik alurnya — bukan milik kode.

#### Temuan 2: tahap keempat tidak dapat dimasukkan sama sekali

Controller hanya mengenal `total_ok1..3`; layar hanya punya tiga blok tetap `group_status1..3`.
Sebuah alur boleh punya tahap keempat menurut §45 dan menurut skemanya, tetapi tidak ada jalan
memasukkan angkanya. §45 karena itu baru benar setengah: **alurnya boleh berbeda, asal tetap muat di
tiga kolom.**

#### Temuan 3: alur QC tidak dapat disusun siapa pun

Tidak ada layar, tidak ada rute, tidak ada controller. Alur hanya lahir dari seeder; mengubahnya
berarti menyunting database dengan tangan. Kemampuan yang tidak dapat dicapai siapa pun sama saja
dengan tidak ada.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Services/CheckupStageService.php` | baru — satu jalan untuk semua tahap |
| `app/Services/QualityWorkflowService.php` | baru — menyusun alur sebagai revisi |
| `app/Controllers/QualityWorkflow.php` | baru |
| `app/Views/quality_workflows/*` | baru — daftar, penyunting, riwayat revisi |
| `2026-08-30-200000_AddQualityWorkflowMenu.php` | baru — menu & hak akses |
| `app/Controllers/Checkup.php` | dua cabang tahap → `confirmStage()`; `alsoRecordStage()` dibuang |
| `app/Views/dashboards/checkup.php` | tiga blok tetap → satu blok dinamis |
| 2 berkas test | baru — 29 test |

#### Tiga penjagaan yang belum pernah ada

- **Tahap tidak boleh dilompati.** Tanpa itu tahap 3 dapat diisi tanpa tahap 2 pernah ada, dan
  inputnya diambil dari tahap 1 — angkanya terlihat wajar, padahal satu pemeriksaan tidak pernah
  terjadi.
- **Koreksi tahap akhir memposting SELISIHNYA.** Memposting ulang angka penuh menggandakan
  persediaan atas barang yang sama: 92 menjadi 182 hanya karena satu angka diperbaiki.
- **Status hanya maju.** Mengoreksi tahap 1 tidak memundurkan checkup yang sudah selesai.

#### Alur QC diubah sebagai revisi, bukan suntingan

`checkup_stages.workflow_step_id` menunjuk baris tahap, dan `stage_name` ikut disalin ke setiap
catatan. Menyunting tahap yang ada berarti **menulis ulang arti pemeriksaan yang sudah terjadi** —
Revisi 1 berubah bunyinya karena Revisi 2 dibuat. `revise()` karena itu tidak pernah menyentuh baris
tahap yang ada: ia menonaktifkan alur yang berlaku dan menerbitkan revisi berikutnya di sebelahnya.

Ditambah tiga penjagaan yang ketiganya berakibat pada stok: tepat satu tahap akhir (§51), tahap
akhir harus benar-benar yang terakhir, dan `legacy_slot` hanya untuk tiga tahap pertama (§96, §142).

#### Satu bahaya yang muncul justru karena pembacaan berpindah

`alsoRecordStage()` **menelan** kegagalan — aman selama pembacaan masih dari kolom lama, berbahaya
begitu layar membaca `checkup_stages`: tahap yang sudah dikerjakan akan menghilang dari layar, dan
operator memasukkannya untuk kedua kalinya. Method itu dibuang; kegagalan pencatatan tahap kini
dinyatakan apa adanya.

Ditemukan lewat testnya sendiri: menulis `employee_id` kosong ke `checkups` menggagalkan **seluruh**
transaksi karena kolomnya NOT NULL — termasuk pencatatan tahap, yang tidak punya hubungan apa pun
dengan siapa pemeriksanya.

#### Yang belum berubah, dan itu disengaja

- **Modal detail checkup masih menampilkan tiga tahap.** Ia hanya menampilkan, tidak menyimpan;
  layar prosesnya sudah memuat rekap seluruh tahap.
- **Kolom lama tetap ditulis.** §142: tidak dihapus, dan laporan yang masih membacanya tetap
  berjalan.

### Port 27 — Pengeluaran Material sebagai Kejadian (§42, §43, §44, §80, §93, §112, §117) · selesai

Port 14 membangun `MaterialIssueService` lengkap dengan penjagaannya. Yang belum sejak itu:
**tidak ada satu layar pun yang memakainya.** Satu-satunya pemanggil adalah `Checkup::create()`,
yang menerbitkan dokumen otomatis dari BOM dengan `issued_qty` disamakan dengan usulannya.

#### Temuan 1: konsumsi tercatat sebagai rencana, bukan kejadian

```
recommended_qty  = BOM x qty produksi
issued_qty       = recommended_qty     ← selalu
                   ─────────────────
selisih          = 0                   ← selalu
```

Selama keduanya disamakan di muka, selisihnya tidak pernah lahir — dan analisis pemakaian material
(§44, §93) tidak punya bahan sama sekali. §42 meminta jumlah yang dipotong adalah jumlah yang
**benar-benar dikeluarkan**; §117 meminta layarnya.

#### Temuan 2: sisa material tidak punya jalan pulang

`returnMaterial()` **tidak pernah dipanggil dari mana pun**. §43 — pengembalian sisa sebagai dokumen
tersendiri — karena itu belum berlaku sama sekali: material yang keluar berlebih tidak dapat
dikembalikan, dan stoknya kurang selamanya.

#### Temuan 3: `recommend()` selalu gagal

```sql
WHERE main_product_id = 123 AND status = 1
                               ^^^^^^^^^^
-- ERROR: operator tidak ada: character varying = integer
```

`main_boms.status` bertipe VARCHAR. Postgres menolak **seluruh** query, sehingga usulan BOM tidak
pernah dapat dimuat. Tidak ketahuan selama ini karena method itu belum punya satu pun pemanggil —
layar port 27 adalah yang pertama.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Controllers/MaterialIssue.php` | baru |
| `app/Views/material_issues/*` | baru — daftar, pencatatan, rincian, status, konsumsi |
| `2026-08-30-300000_AddMaterialIssueMenu.php` | baru — menu & hak akses |
| `2026-08-30-310000_AddMaterialIssueConfirmation.php` | baru — `is_auto`, `confirmed_by/at` |
| `app/Services/MaterialIssueService.php` | + `confirmIssue()`, `awaitingConfirmation()`; perbaikan `recommend()` |
| `app/Controllers/Checkup.php` | dokumen otomatis ditandai `is_auto` |
| `tests/database/MaterialIssueViewTest.php` | baru — 17 test |

#### §117 butuh satu keadaan yang belum pernah disimpan

Angka dari BOM belum tentu salah — tetapi ia **belum pernah diperiksa siapa pun**, dan dari datanya
sendiri tidak ada cara membedakan "kebetulan sama dengan BOM" dari "belum ada yang melihatnya".

`is_auto` + `confirmed_at` membuat perbedaan itu terbaca, dan layar menagih yang belum diperiksa.
`is_auto` sengaja disimpan, bukan disimpulkan dari `checkup_id IS NOT NULL`: dokumen yang dicatat
operator juga boleh merujuk produksi.

Konfirmasi **tidak mengubah angkanya**. §43 melarang menyunting kuantitas pengeluaran — bila yang
keluar ternyata berbeda, koreksinya berupa dokumen tersendiri: pengembalian untuk kelebihan,
pengeluaran baru untuk kekurangan. Menyuntingnya akan menghapus fakta bahwa material sempat keluar
sebanyak itu.

#### Yang belum berubah, dan itu disengaja

- **Pemotongan otomatis dari BOM tetap berjalan.** Menghentikannya berarti stok material berhenti
  bergerak saat produksi dicatat, dan itu perubahan perilaku yang perlu disepakati lebih dulu (§96).
  Yang berubah: angkanya kini ditandai sebagai rencana yang menunggu konfirmasi, dan koreksinya
  punya jalan.

### Port 28 — Prioritas Perencanaan & Barang Jadi Bebas (§20, §22, §23, §52, §53) · selesai

Dua lubang yang berbagi satu pertanyaan: **stok yang sama diperebutkan dua pihak — siapa yang
mendapatkannya?**

Keduanya ketahuan saat memeriksa **§101** (matriks kasus uji wajib) terhadap kode, bukan terhadap
tabel status buatan sendiri. Keduanya sudah berjalan diam-diam sejak awal.

#### Temuan 1: tidak ada prioritas sama sekali (§20)

`reserved()` menjumlahkan seluruh reservasi milik transaksi lain **tanpa urutan**, sehingga
jawabannya sama bagi setiap penanya:

```
stok 100, SCH-A minta 80, SCH-B minta 60

dari sudut A: dijanjikan ke lain 60 → tersedia 40 → kurang 40
dari sudut B: dijanjikan ke lain 80 → tersedia 20 → kurang 40
────────────────────────────────────────────────────────────
keduanya kurang 40, padahal 100 cukup untuk salah satunya utuh
```

Angkanya **tidak salah** — ia konservatif dan tidak pernah menjanjikan berlebih. Tetapi IRC tidak
dapat memutuskan permintaan material mana yang dipenuhi lebih dulu, dan §20 ada justru untuk itu:

```
Earlier date first.
Tie-breaker: nomor dokumen, lalu urutan pencatatan.
```

Sekarang layar perencanaan punya kolom **Giliran** yang menyatakan "giliran pertama" atau
"kebagian 20 dari 60" — bukan hanya "kurang", yang sudah dikatakan kolom di sebelahnya.

#### Temuan 2: "Free FG" nol jejak (§52, §53)

Pencarian di seluruh `app/` dan `tests/` tidak menemukan **satu pun** penyebutan overproduksi maupun
free FG. §52 menyatakan produksi berlebih tidak dibuang:

```
target schedule = 100
good akhir      = 105
────────────────────
100 memenuhi schedule
  5 menjadi Free FG Stock
```

Secara struktur hal itu sudah mungkin sejak dulu — stok FG milik pasangan (produk, subcon), tidak
terkunci ke satu schedule. Yang tidak pernah ada adalah **angkanya**: selama pertanyaan "berapa yang
belum dijanjikan ke siapa pun?" tak terjawab, kelebihan produksi tampak sama saja dengan barang yang
sudah ada pemiliknya, dan §53 tidak dapat dijalankan dengan sadar.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Services/InventoryAvailabilityService.php` | + `servedByPriority()`, `priorityShareOf()`; kolom `priority` pada baris perencanaan |
| `app/Services/FgAvailabilityService.php` | baru — On Hand vs terikat schedule terbuka vs bebas |
| `app/Views/transactions/_material_planning.php` | + kolom Giliran |
| `app/Views/transactions/_free_fg.php` | baru |
| `tests/database/SchedulePriorityAndFreeFgTest.php` | baru — 16 test |

#### Kenapa `FgAvailabilityService` terpisah

Di `InventoryAvailabilityService`, **Reserved** berarti reservasi material lewat
`stock_reservations`. Di sini, **terikat** diturunkan dari sisa target schedule yang masih terbuka —
dan sisa itu dihitung dari yang **diterima baik** IRC (§56, §57), bukan yang dikirim.

Dua mekanisme yang berbeda dengan nama yang mirip; menyatukannya dalam satu kelas mengundang
keduanya tertukar — persis jenis kebingungan yang sudah beberapa kali dibayar mahal di repo ini.

Menutup kasus §101 nomor **6, 7, 22, dan 23**.

### Port 29 — Kedudukan Pemberi/Penerima Kerja (§3, §4, §5, §114, §141, §149) · selesai

**Keputusan pemilik proyek:** plot kedudukannya langsung dari subcon utama — yang bertanda adalah
pemberi kerja, sisanya penerima kerja.

#### Temuan: hak yang menggantung selama tiga port

Tiga migration berturut-turut memberikan hak kepada `role_type = 'PRINCIPAL'`:

| Port | Menu | Hasil |
|---|---|---|
| 13 | Permintaan Material (§114) | tidak ada role berjenis PRINCIPAL |
| 26 | Alur QC | idem |
| 27 | Pengeluaran Material | idem |

Ketiganya mencatat peringatan yang sama dan melanjutkan. Akibatnya **hanya SUPER_ADMIN yang dapat
menyetujui apa pun** — dan §114 (persetujuan oleh IRC) tidak berlaku sama sekali.

Sebabnya bukan data yang kurang, melainkan **tempat yang salah dicari.**

#### Kedudukan bukan milik role

Role menyatakan APA PEKERJAAN seseorang; kedudukan menyatakan DI PIHAK MANA ia berdiri. Penandanya
sudah ada sejak lama: `subcons.main = 1`.

Data yang ada membuktikan keduanya memang berbeda sumbu:

```
admin           SUPER_ADMIN   SC000003  main=1
adminwki        SUBCON        NEXA-001  main=0
penjahit2       SUBCON        —         (tidak terdaftar)
admincheckup2   QC            SC000003  main=1
admincheckup3   QC            SC000003  main=1
```

Role `QC` yang sama berdiri di pihak pemberi kerja. Kalau kedudukan disimpan pada role, QC di subcon
biasa dan QC di IRC menjadi tidak terbedakan — padahal yang pertama memeriksa hasil pekerjaannya
sendiri, yang kedua memeriksa barang MASUK.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Enums/SubconRole.php` | baru — PEMBERI_KERJA / PENERIMA_KERJA beserta artinya |
| `app/Services/CompanyScopeService.php` | `isPrincipal()` diturunkan dari perusahaan; + `subconRole()` |
| `2026-08-30-400000_GrantPrincipalByCompany.php` | baru — memplot kedudukan ke hak akses |
| `app/Views/dashboards/subcons.php` | menandai KEDUA kedudukan, bukan hanya yang utama |
| `tests/database/SubconRoleTest.php` | baru — 9 test |

#### Syarat "seluruh penggunanya", dan kenapa itu perlu

`role_permissions` memberi hak kepada **role**, bukan kepada pengguna. Satu saja penggunanya berada
di subcon lain, maka memberi hak kepada rolenya berarti memberikan hak pemberi kerja kepada penerima
kerja — persis kebocoran lintas perusahaan yang §5 larang dan temuan C-04 sudah pernah tutup.

Hasilnya pada data yang ada:

```
admin_checkup2, admin_checkup3   seluruhnya di subcon utama   → menerima haknya
penjahit                         punya pengguna di subcon lain → tidak, dan itu benar
```

Pengguna tanpa perusahaan ikut menggagalkan syarat rolenya: kedudukannya **tidak diketahui**, dan
yang tidak diketahui tidak boleh diperlakukan sebagai pemberi kerja (§149). Gagal tertutup, bukan
gagal terbuka.

#### Layar menandai keduanya

Sebelumnya subcon biasa tidak diberi tanda apa pun, sehingga "penerima kerja" dan "belum ditentukan"
terlihat **sama persis** di layar. Sekarang keduanya bernama, dengan keterangan yang menjelaskan
bedanya — dan kotak "Jadikan Subcon Utama" menyatakan akibatnya sebelum dicentang.

#### Port 29.2 — gerbangnya dipindahkan ke saat pemakaian

Pemberian lewat migration di atas adalah **snapshot**. Migration berjalan sekali; keanggotaan
perusahaan dapat berubah setiap saat:

```
hari ini   role sisi-IRC seluruh penggunanya di subcon utama → diberi hak
besok      seorang pengguna subcon biasa diberi role yang sama
akibatnya  ia memegang material_requests.approve atas SELURUH subcon,
           dan tidak ada satu pun yang memeriksa ulang
```

Hak menempel pada **role**; kedudukan menempel pada **perusahaan**. Keduanya dapat berpisah kapan
saja. Izin efektif karena itu menjadi irisan, diperiksa pada saat dipakai:

```
hak role  ∩  sisi yang boleh menjalankannya
```

Gerbangnya **menyempitkan, tidak pernah memperluas** — berdiri di pihak pemberi kerja tanpa hak role
tetap tidak memberi apa-apa. `Config\CompanyPermissions` mendaftar tiga izin:

| Izin | Dasar |
|---|---|
| `material_requests.approve` | §114 — IRC menyetujui dan menerapkan MOQ |
| `quality_workflows.edit` | §45/§51 — standar pemeriksaan milik pemberi kerja |
| `deliveryproducts.process` | §56/§57/§58 — penerimaan FG & keputusan barang tolak |

`retur.process` sengaja **tidak** digerbang: retur berjalan dua arah sejak port 25 — material
dikonfirmasi IRC, barang jadi dikonfirmasi subcon. Menggerbangnya ke satu sisi akan memutus separuh
alurnya.

Diperiksa sebelum diubah: ketiga izin itu hari ini hanya dipegang `admin`, `admin_checkup2`, dan
`admin_checkup3` — seluruhnya di subcon utama. Pengetatan ini karena itu **tidak mencabut akses siapa
pun**.

### Port 30 — Schedule REVISED (§19, §49, §66, §68, §70, §90) · selesai

§19 menyebut REVISED dalam dua kalimat, dan kalimat keduanya yang menentukan:

> Used when a released schedule needs correction.
> **Preserve prior version/history.**

`ScheduleLifecycle` punya lima keadaan tetapi **tidak REVISED** — karena tidak ada satu pun tempat
menyimpan versi sebelumnya. Menambahkan keadaannya tanpa riwayatnya hanya akan menjadi label yang
tidak dapat dipertanggungjawabkan: "pernah diubah" tanpa "diubah dari apa".

#### Kenapa ini bukan sekadar label

Schedule yang sudah dilepas menggerakkan kebutuhan material, reservasi, pemesanan, dan produksi.
Mengubah qty-nya berarti mengubah dasar dari semua itu — dan tanpa versi lamanya, tidak ada cara
menjelaskan mengapa angka hulu dan hilir berbeda.

`ScheduleRevisionService` karena itu **membekukan dulu, baru mengubah**, mengikuti pola yang sudah
ada dua kali: revisi BOM (port 20) dan revisi alur QC (port 26.2).

```
Rev 1  = bentuk ASLI schedule (dibekukan saat koreksi pertama)
Rev 2  = keadaan setelah koreksi pertama
...    yang berlaku sekarang tidak ada di sini — ia di transaction_details
```

Nomor revisinya **tidak disimpan sebagai kolom**: §70 melarang menduplikasi keadaan yang dapat
dihitung, dan nomor revisi adalah jumlah potretnya ditambah satu. REVISED pun diturunkan dari adanya
potret itu.

REVISED sengaja berada **di bawah** IN_PROGRESS: begitu pekerjaannya bergerak, keadaan operasional
itulah yang menentukan tindakan berikutnya. Riwayatnya tidak hilang — ia terbaca di panelnya
sendiri, dan satu label memang hanya dapat mengatakan satu hal.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `2026-08-30-500000_CreateScheduleRevisions.php` | baru — potret header & baris |
| `app/Services/ScheduleRevisionService.php` | baru |
| `app/Enums/ScheduleLifecycle.php` | + REVISED |
| `app/Services/ScheduleLifecycleService.php` | REVISED diturunkan dari potretnya |
| `app/Controllers/Transaction.php` | + `revise()` |
| `app/Views/transactions/_revisions.php` | baru — riwayat + form koreksi |
| `tests/database/ScheduleRevisionServiceTest.php` | baru — 19 test |

#### Tiga temuan, ketiganya kegagalan yang DIAM

1. **`transaction_details.updated_by` NOT NULL.** Menulisnya kosong menggagalkan UPDATE-nya, dan itu
   membatalkan seluruh transaksi termasuk potretnya — sama persis dengan bug `employee_id` di
   port 26.
2. **`transaction_details.qty` bertipe INTEGER**, bukan numeric. Menulis `'80.000000'` ke sana gagal
   tanpa melempar apa pun. Kuantitas pecahan kini ditolak dengan jelas, bukan dibulatkan diam-diam
   (§13).
3. **`transCommit()` mengembalikan TRUE** sekalipun isinya sudah dibatalkan. Yang diperiksa karena
   itu `transStatus()`, bukan nilai baliknya — tanpa itu pemanggil diberi tahu revisinya tersimpan
   padahal tidak ada satu baris pun yang tertulis.

Ketiganya ketahuan hanya karena testnya menuntut data **benar-benar ada**, bukan sekadar memeriksa
nilai balik. Sebuah test yang hanya memastikan `revise()` mengembalikan angka akan lulus pada
ketiganya.

### Port 31 — Layar Jejak Audit (§69) & Telusur Dokumen (§65) · selesai

Keduanya sudah **tercatat lengkap** sejak port 12 dan 13:

| Sudah ada | Yang tidak ada |
|---|---|
| `audit_logs` — before/after, alasan, pelaku, IP | pembacanya |
| `document_references` + `trace()` yang sudah jadi | layarnya |

`historyFor()` menuntut nomor dokumennya **diketahui lebih dulu**, dan `trace()` hanya dipanggil
dari satu layar schedule serta satu perintah CLI. Pertanyaan yang paling sering diajukan karena itu
tidak dapat dijawab sama sekali:

```
"siapa yang mengubah harga bulan lalu?"
"persetujuan apa saja yang diberikan pekan ini?"
"dokumen ini berasal dari mana?"
```

Jejak yang tersimpan tetapi tidak dapat ditelusuri hanya memberi rasa aman — dan §69 mencantumkan
daftar perubahan yang wajib diaudit justru supaya daftar itu dapat dibaca kembali.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Services/AuditService.php` | + `search()`, `find()`, `filterOptions()` |
| `app/Controllers/AuditLog.php` | baru |
| `app/Views/audit_logs/*` | baru — daftar, rincian, telusur, pohon rantai |
| `2026-08-30-600000_AddAuditLogMenu.php` | baru — menu & hak akses (`view` saja) |
| `tests/database/AuditLogViewTest.php` | baru — 11 test |

#### Tiga hal yang dijaga di `search()`

- **Jumlahnya dihitung dari builder yang SAMA**, sebelum limit dipasang — kalau tidak, halaman kedua
  menjanjikan sesuatu yang tidak ada.
- **"Sampai tanggal X" memuat seluruh hari itu.** Tanpa jamnya, kejadian pada tanggal tersebut
  terpotong seluruhnya, dan yang mencari menyimpulkan tidak ada apa-apa.
- **Pilihan penyaring diambil dari data**, bukan daftar tetap (§149). Menawarkan aksi yang tidak
  pernah ada membuat orang mengira jejaknya kosong padahal ia sedang menyaring sesuatu yang mustahil.

#### Layarnya

Yang ditampilkan lebih dulu adalah **nama kolom yang berubah**, bukan potret lengkapnya. Urutan
sebaliknya menuntut pembacanya membandingkan dua dokumen JSON sebelum sampai ke inti — dan
kebanyakan berhenti sebelum itu. `changed_fields` disimpan terpisah sejak port 12 justru untuk ini.

Telusur dokumen sebagai **pohon berjenjang**, bukan daftar datar: rantainya memang bercabang lalu
bertemu kembali (§65), dan kedalamannya yang menunjukkan mana lahir dari mana. Tiap nomor dapat
diklik untuk menelusuri dari sana (§65, §110). Terpisah dari panel rujukan langsung di dokumen
(§92), yang sengaja dangkal supaya dokumennya tidak tenggelam oleh seluruh rantainya.

#### Hanya untuk sisi pemberi kerja

`audit_logs.subcon_id` **jarang terisi** — sebagian besar pemanggil `record()` tidak menyebutkannya.
Menyaring per perusahaan karena itu akan menyembunyikan hampir seluruh jejaknya dari subcon
sekaligus membocorkan sisanya. §4 menempatkan "audit visibility" pada SUPER_ADMIN; §5 menuntut gagal
tertutup.

Gerbangnya diperiksa di controller, bukan hanya lewat izin menu: satu izin yang terlanjur diberikan
akan membuka semuanya sekaligus. Izinnya sendiri sengaja hanya `view` — jejak audit tidak boleh
disunting maupun dihapus (§66, §73), dan menyediakan `edit`/`delete` berarti membuka pintu yang
seharusnya tidak ada.

### Port 32 — Kondisi pada Penerimaan Material (§22, §37, §57, §58, §102, §142) · selesai

Port 15 memisahkan diterima-baik dari yang ditolak untuk **barang jadi**, dan port 25 memberi yang
ditolak tempat menyimpan saldonya. Jalur **material** tidak pernah ikut: seluruh yang diterima
subcon dianggap BAIK, apa pun keadaannya.

#### Material cacat tidak punya cara dinyatakan

Hanya ada dua jalan, dan keduanya salah:

| Dicatat sebagai | Akibatnya |
|---|---|
| **diterima** | masuk stok siap pakai → dikeluarkan ke produksi → cacatnya baru ketahuan saat barang jadi ditolak (§22) |
| **tidak diterima** | §37 menghitungnya sebagai kekurangan kiriman → IRC tampak masih berutang padahal barangnya sudah ada di gudang subcon |

Kolom `qty_accepted`/`qty_rejected` membuat keadaan yang sebenarnya dapat dinyatakan: barangnya
**diterima** (jadi bukan kekurangan kiriman) tetapi **tidak baik** (jadi bukan stok siap pakai). Ia
masuk KARANTINA — bentuk yang sama dengan barang jadi yang ditolak IRC.

#### Ledgernya tetap seimbang

```
IRC     MATERIAL_DELIVERY_OUT  −100
subcon  MATERIAL_RECEIPT        +85  BAIK
subcon  MATERIAL_RECEIPT        +15  KARANTINA
                               ─────
                                   0
```

Tanpa baris ketiga, 15 unit akan ada di gudang subcon tanpa ada di mana pun menurut ledger — persis
kebocoran yang ditutup port 25 untuk barang jadi.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `2026-08-30-700000_AddMaterialAcceptance.php` | baru — `qty_accepted`, `qty_rejected`, `reject_note` |
| `app/Controllers/DeliveryMaterial.php` | konfirmasi membagi menurut kondisinya |
| `app/Views/dashboards/delivery_materials.php` | + kolom Diterima Baik & alasan |
| `tests/database/MaterialAcceptanceTest.php` | baru — 8 test |

#### §142 dipegang

`qty_received` **tidak berubah artinya**. Ia tetap berarti "yang diterima fisik", dan seluruh
perhitungan selisih kirim-terima (§25, §116) tetap benar tanpa disentuh — yang ditambahkan hanyalah
pembagian di dalamnya.

Baris lama di-backfill sebagai **seluruhnya diterima baik**, bukan NULL. Itu bukan tebakan: sampai
port ini tidak ada satu pun jalur yang dapat menyatakan material cacat, sehingga seluruh yang
tercatat diterima memang masuk stok siap pakai. Menandainya NULL justru akan berbohong — seolah
pemeriksaannya belum dilakukan, padahal stoknya sudah terlanjur bergerak.

§102 dijaga **CHECK constraint**, bukan hanya controller: diterima-baik ditambah yang ditolak tidak
boleh melebihi yang diterima. Invarian yang hanya dijaga kode akan bocor lewat jalur yang belum
terjaga.

### Port 33 — Peta 26 Kasus §101 (penutup) · selesai

§101 adalah definisi **"cukup" menurut spesifikasinya sendiri**: dua puluh enam keadaan yang wajib
diuji. Sampai sekarang tidak pernah ada yang memetakannya satu per satu ke test yang ada — yang
diketahui hanya bahwa empat di antaranya belum tertutup (Case 6, 7, 22, 23, ditutup port 28).

Pemetaannya dikerjakan terhadap suite, bukan terhadap ingatan.

#### Hasilnya: 22 dari 26 sudah tertutup

| # | Kasus | Tertutup oleh |
|---|---|---|
| 1 | No stock, no incoming, full shortage | `InventoryAvailabilityServiceTest` |
| 2 | Enough physical stock, no request needed | `InventoryAvailabilityServiceTest` |
| 3 | Physical shortage, incoming makes projected enough | `InventoryAvailabilityServiceTest::testPhysicalAndProjectedShortageAreDistinct` |
| **4** | **Incoming arrives short, shortage active again** | **`EdgeCaseMatrixTest`** ← baru |
| 5 | MOQ creates excess free stock | `MaterialRequestServiceTest` |
| 6 | Same material used by two schedules | `SchedulePriorityAndFreeFgTest` (port 28) |
| 7 | Earlier schedule priority | `SchedulePriorityAndFreeFgTest` (port 28) |
| **8** | **Subcontract chooses later production transaction** | **`EdgeCaseMatrixTest`** ← baru |
| 9 | Material Request combines schedules | `MaterialRequestServiceTest` |
| **10** | **One Material Shipment combines multiple POs** | **`EdgeCaseMatrixTest`** ← baru |
| 11 | One PO fulfilled by multiple shipments | `MaterialReceiptServiceTest::testOutstandingAccumulatesAcrossDeliveries` |
| 12 | Shipment received less than shipped | `MaterialReceiptServiceTest::testShortReceiptIsRecordedAsVariance` |
| 13 | Gram transaction priced per KG | `PricingServiceTest` |
| 14 | KG transaction priced per gram | `PricingServiceTest` |
| 15 | Unit master changed after final PO | `PricingServiceTest::testSnapshotSurvivesMasterConversionChange` |
| 16 | BOM changed after old schedule | `BomSnapshotWiringTest` |
| 17 | Multiple production runs | `CheckupProductionWiringTest` |
| 18 | Production issue > recommended BOM | `MaterialIssueViewTest::testTheVarianceBetweenPlanAndRealityIsShown` |
| 19 | Production material returned | `MaterialIssueServiceTest` |
| 20 | QC stage revision | `CheckupStageRevisionTest` |
| 21 | Different QC workflow per Subcon | `QualityWorkflowServiceTest` |
| 22 | Overproduction → Free FG | `SchedulePriorityAndFreeFgTest` (port 28) |
| 23 | Free FG used for new schedule | `SchedulePriorityAndFreeFgTest` (port 28) |
| **24** | **FG shipment combines schedules/products** | **`EdgeCaseMatrixTest`** ← baru |
| 25 | IRC receives less than shipment | `FgReceiptServiceTest` |
| 26 | IRC physically receives all but rejects some | `FgReceiptServiceTest::testRejectedGoodsLandInQuarantineStock` |

#### Empat yang belum tertutup — dan kenapa itu penting

Keempatnya **berjalan benar hari ini**. Yang tidak ada adalah pernyataan bahwa keadaan itu memang
yang diharapkan — dan perilaku yang benar tanpa test hanyalah perilaku yang belum sempat berubah.

- **Case 4** pasangan Case 3, dan justru yang berbahaya: selama kiriman di jalan, Projected menutup
  kebutuhannya dan §112 mengizinkan layar berkata "cukup setelah kiriman tiba". Begitu yang datang
  lebih sedikit, ketenangan itu **harus hilang lagi** — termasuk `incoming` yang berhenti dihitung
  setelah surat jalannya dikonfirmasi, karena kalau tidak ia terhitung dua kali.
- **Case 8** §20 menutup pasalnya dengan pembedaan yang tegas: prioritas perencanaan **bukan**
  larangan bagi subcon memilih transaksi lain untuk diproduksi. Keduanya menjawab pertanyaan yang
  berbeda, dan menyamakannya akan membuat subcon tidak dapat mencatat produksi yang memang ia
  kerjakan.
- **Case 10 & 24** satu surat jalan memuat beberapa transaksi. Bentuknya sudah mendukung
  (`transaction_id` per baris), tetapi tidak ada yang menjaga pemisahannya — dan pada Case 24
  akibatnya lebih jauh: pemenuhan dihitung dari yang diterima baik (§56), sehingga satu surat jalan
  yang salah dibagi akan menyatakan schedule lain selesai padahal belum.

### Ringkasan sejauh ini

```
php spark routes                   → 313 rute
vendor/bin/phpunit --no-coverage   → OK (454 tests, 981 assertions)
php spark inventory:reconcile      → tidak ada selisih, pada setiap kondisi
php spark material:outstanding     → tidak berubah (regresi utama port 25 & 28)
php spark documents:verify-hash    → belum ada PDF tercatat di database kerja
                                     (belum ada dokumen yang diterbitkan di sana)
```

| Temuan | Status di `port-foundation` |
|---|---|
| H-01, C-03, C-04, C-01, C-02, C-06 | **beres** |
| §8–§11 dimensi & satuan dasar | **beres** |
| C-08 stok tanpa ledger | **beres** — kecuali `materials.quantity` |
| §22–§25, §112 perencanaan & selisih terlihat | **beres** |
| **§20 prioritas schedule** | **beres** |
| **§52/§53 overproduksi & FG bebas** | **beres** |
| §48/§102 aritmetika QC | **beres** |
| §63–§65 rantai referensi dokumen | **beres** |
| §66/§69 immutability & jejak audit | **beres** — termasuk layar telusurnya |
| **§65 telusur rantai dokumen** | **beres** |
| **§3/§4/§114 kedudukan pemberi & penerima kerja** | **beres** |
| §28–§33, §113, §114 Material Request & MOQ | **beres** |
| **§42–§44, §117 issue/return & konsumsi** | **beres** |
| §56–§58, §120, §121 accept/reject & disposisi | **beres** |
| §15/§16/§68 versi BOM & snapshot | **beres** |
| §19/§70 daur hidup schedule | **beres** — termasuk REVISED |
| §67/§124 sidik jari & immutability PDF | **beres** |
| **§45/§49 alur & revisi QC** | **beres** — termasuk pembacaan dan penyusunan alurnya |
| **§22/§58/§111 kondisi stok** | **beres** — termasuk jalur material |
| **§34/§35/§37/§64 retur dua arah lintas transaksi** | **beres** |
| **§101 matriks 26 kasus uji wajib** | **beres** — 26 dari 26 tertutup |

### Yang tersisa

| Pekerjaan | Butuh |
|---|---|
| `materials.quantity` ke ledger | stok global tanpa pemilik — perlu keputusan siapa pemiliknya |

Tabel di atas mencatat sisa **dari pekerjaan yang direncanakan**. Ia tidak menjawab pertanyaan
yang lebih luas: dari 151 pasal `AUDIT_AND_REFACTOR.md`, mana yang tidak pernah masuk rencana
sama sekali? Pemeriksaan itu dikerjakan terpisah — hasilnya di
[`COVERAGE_AUDIT.md`](COVERAGE_AUDIT.md).

Ringkasnya: 33 port menutup banyak hal dengan benar, tetapi engine-engine pusat yang dibangun
sebagian besar **belum diikuti perpindahan modul lama ke atasnya**. Yang paling mendesak dari
sana — dan tidak terlihat dari catatan port mana pun — adalah PDF yang tersimpan di webroot
publik sehingga dapat diunduh tanpa login, filter CSRF yang mati, dan jendela balapan pada
penerimaan material.

### Port 34 — Menutup Kebocoran ke Luar (§5, §74, §105, §109, §124) · selesai

Tiga temuan `COVERAGE_AUDIT.md` yang sama-sama berarti data keluar dari aplikasi tanpa ada yang
memeriksa. Dikerjakan lebih dulu bukan karena paling besar, melainkan karena ketiganya **dapat
dipakai dari luar tanpa akun sama sekali**.

#### Penjagaan yang benar, di pintu yang bukan satu-satunya

Kedelapan aksi `PdfController` memeriksa kepemilikan subcon dengan benar. Pemeriksaan itu tidak
pernah ada gunanya:

```
PdfController::poFg(123)  →  denyUnlessOwnsDocument()  →  ditolak bila bukan miliknya
GET /files/po_fg/po_fg_123.pdf                         →  disajikan web server, langsung
```

Berkasnya ditulis ke `FCPATH` — yaitu `public/` — dengan nama yang dapat ditebak dari id. Dan
view menautkannya **langsung ke berkas statis itu**, bukan ke rute yang dijaga
(`transactions/index.php:207` dan sembilan tautan lain). Siapa pun, tanpa login, dapat mengunduh
PO perusahaan lain lengkap dengan harganya.

Ini juga alasan mengapa port 2 (C-03, "rute PDF ke dalam group `auth`") tidak pernah benar-benar
menutup apa yang dikiranya ditutup: yang dijaga adalah rutenya, sementara yang dibaca orang
adalah berkasnya.

§109 meminta otorisasi diperiksa sebelum dokumen dialirkan. Itu **mustahil** untuk berkas statis —
web server menyajikannya tanpa pernah memanggil aplikasi. Jadi yang dipindah adalah berkasnya,
bukan penjagaannya.

#### Satu tempat yang menjawab "di mana dokumen disimpan"

`Config\DocumentStorage` mengikuti pola `Config\DocumentCodes` (§105): akarnya
`writable/documents/`, di luar webroot. Sembilan service PDF membaca dari sana.

`publicUrlFor()` **dihapus** dari kesembilannya. Ia punya nol pemanggil — satu-satunya gunanya
adalah menghasilkan tautan yang melewati penjagaan, dan membiarkannya berarti menyimpan undangan
untuk mengulang kekeliruan yang sama.

Jalur relatif yang tercatat di `document_pdfs` **tidak berubah** (`files/po_fg/po_fg_1.pdf`) —
yang berpindah hanya akarnya. `locate()` mencari di akar baru lalu akar lama, sehingga sidik jari
dokumen yang terbit sebelum port ini tetap dapat diperiksa (§67, §89, §146).

#### PO jasa: dokumen tanpa rute sama sekali

`transaction_service` menerbitkan PDF-nya langsung di controller, ke webroot, dan **tidak punya
rute terjaga untuk dibaca** — view-nya menunjuk lurus ke berkas. Tidak ada satu titik pun tempat
kepemilikannya dapat diperiksa. Ditambahkan `PdfController::poService()` beserta rutenya.

Bila berkasnya tidak ada ia mengatakan begitu, bukan menerbitkan ulang: PDF-nya dibuat dari data
impor yang saat itu masih di session, jadi merendernya dari titik ini berarti menebak isinya (§149).

#### CSRF: token yang tidak pernah diperiksa

25 `csrf_field()` sudah terpasang di view. Filternya dikomentari di `Config/Filters.php:76-80`,
jadi tidak satu pun pernah diverifikasi — dan token yang tidak diverifikasi sama saja dengan tidak
ada token. Seluruh rute POST dapat dipalsukan.

Menyalakan filternya saja akan mematahkan aplikasi, karena sebagian besar form belum bertoken.
Jumlahnya mula-mula terbaca 43; ternyata **125**. Selisihnya bukan kesalahan hitung melainkan
kesalahan cara membaca:

```php
<form action="<?= route('x') ?>" method="POST">
//                              ^ `?>` menutup tag terlalu awal bagi pemindai naif,
//                                sehingga method="POST" tidak pernah terlihat
```

Setelah blok PHP dinetralkan lebih dulu, ketemu 125 form POST — 100 di antaranya tanpa token.
Semuanya disisipi, ditambah satu-satunya POST lewat AJAX di aplikasi ini
(`menu_category_manage.php`; 15 pemanggilan `$.ajax` lain semuanya GET).

`tokenRandomize` dinyalakan (§74, BREACH). `Security::verify()` hanya menjaga
POST/PUT/PATCH/DELETE, jadi 192 rute GET tidak tersentuh; seluruh 121 rute yang mengubah data
kini terjaga.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Config/DocumentStorage.php` | baru — akar penyimpanan, di luar webroot |
| `app/Services/*PdfService.php` (9) | `pathFor()` lewat config; `publicUrlFor()` dihapus |
| `app/Services/DocumentPdfService.php` | jalur dicari di akar baru lalu akar lama |
| `app/Controllers/PdfController.php` | + `poService()` + pemilik `transaction_services` |
| `app/Controllers/TransactionService.php` | PO jasa ditulis di luar webroot |
| `app/Controllers/DeliveryMaterial.php` | pembersihan PDF ikut akar lama |
| `app/Views/**` (10 tautan) | tautan berkas → `route_to()` yang dijaga |
| `app/Views/**` (100 form) | + `csrf_field()` |
| `app/Config/Filters.php`, `Security.php` | filter `csrf` menyala; `tokenRandomize` |
| `app/Commands/DocumentsRelocate.php` | baru — `documents:relocate` (§124) |
| `public/files/.htaccess` | lapis kedua: tolak `.pdf` |
| `tests/unit/DocumentStorageTest.php` | baru — 5 test |
| `tests/unit/DocumentExposureTest.php` | baru — 3 test |

#### Testnya menjaga kebiasaan, bukan fungsi

Kedua lubang ini bukan soal satu fungsi yang salah menghitung, melainkan soal **cara menulis kode**
yang bila terulang sekali saja di satu view membuka kembali seluruhnya. Karena itu yang diperiksa
adalah seluruh berkas view sekaligus: tidak ada `base_url('files/…')`, dan tidak ada
`<form method="post">` tanpa token.

Kelimanya diuji dengan cara dirusak lebih dulu — akar dikembalikan ke webroot, filter dimatikan,
satu token dibuang, satu tautan langsung ditambahkan — dan kelimanya gagal seperti seharusnya.
Penjaga yang tidak pernah terbukti dapat gagal tidak menjaga apa pun.

#### Yang TIDAK dikerjakan, dan alasannya

`CI_ENVIRONMENT = development` **dibiarkan** di `.env`. Berkas itu tidak masuk git dan hanya berlaku
di mesin ini; mengubahnya di sini tidak menyentuh produksi sama sekali, dan justru mematikan
tampilan galat yang dipakai saat mengembangkan. Ini syarat **deploy**, bukan perubahan kode —
lihat daftarnya di bawah.

#### Langkah deploy

Dua hal tidak dapat dikerjakan dari repositori dan harus dijalankan di server:

```
1. .env  →  CI_ENVIRONMENT = production
            (display_errors mati; CSRF redirect menyala sendiri lewat ENVIRONMENT)

2. php spark documents:relocate --dry-run     # lihat rencananya
   php spark documents:relocate               # angkat PDF lama keluar dari webroot
```

Langkah 2 penting: `.htaccess` menolak `.pdf` di Apache, tetapi tidak berarti apa-apa di nginx.
Yang benar-benar menutup adalah berkasnya tidak lagi berada di sana. Perintah itu menolak menimpa
berkas yang sudah ada di tujuan dan tidak menghapus asalnya diam-diam — dua berkas bernama sama
belum tentu isinya sama (§66).

### Port 35 — Menutup Jendela Data Ganda (§62, §72, §85, §102, §107) · selesai

§102 menyebut invariannya harfiah: **"Material receipt cannot be posted twice."** Sampai port ini
ia tidak dijaga di level mana pun.

#### Jendelanya selebar satu klik

```php
if ($delivery['status'] === 'confirm') { ... }   // :542  dibaca DI LUAR transaksi
$db->transStart();                                // :544  ← jendelanya di antara keduanya
```

Dua permintaan bersamaan sama-sama membaca `pending`, sama-sama lolos, sama-sama memposting.
Stok bertambah dua kali tanpa ada barang yang datang. Tidak ada kunci baris, dan tidak ada
constraint yang menangkapnya di belakang. Bentuk yang sama ada di `DeliveryProduct::updateStatus()`
dan `ReturService::confirm()`.

#### Bertanya-lalu-bertindak diganti satu pernyataan

`DocumentFinalityService::claimFinal()` menggabungkan pertanyaan dan tindakannya:

```sql
UPDATE delivery_materials SET status = 'confirm' WHERE id = ? AND status <> 'confirm'
```

PostgreSQL mengunci barisnya untuk pernyataan itu. Permintaan kedua menunggu, menilai ulang
syaratnya setelah yang pertama commit, mengubah **nol** baris, dan gagal — sehingga seluruh
pekerjaannya ikut dibatalkan bersama transaksinya.

Penempatannya berbeda per dokumen, dan itu bukan selera:

| Dokumen | Kapan direbut | Kenapa |
|---|---|---|
| `delivery_material` | **awal** transaksi | callback detailnya tidak terpasang, jadi status boleh naik lebih dulu |
| `delivery_product` | kunci di awal, rebut di **akhir** | `DeliveryProductDetailModel::checkDeliveryStatus` menolak menyunting detail begitu induknya `confirm` |
| `retur` | kunci di awal, rebut di **akhir** | kolom `confirmed_by`/`confirmed_at` disetel dalam pernyataan yang sama |

Kolom pendamping ikut lewat argumen `extra`, bukan sebagai UPDATE terpisah — menulisnya terpisah
akan membuka kembali jeda yang baru saja ditutup.

#### Unique index yang naif akan merusak port 32

§85 meminta invariannya dijaga database, bukan hanya kode. Godaannya memasang unique index pada
`(document_type, document_id, document_item_id, movement_type)`. Kunci itu **salah**, dan salahnya
terbukti: ia menolak pembagian baik/karantina milik port 32 — satu baris penerimaan yang sengaja
memposting dua mutasi (§58). `stock_condition` karena itu wajib ada di dalam kunci, dan `subcon_id`
ikut karena satu penerimaan menggerakkan dua pihak (§34).

Cakupannya juga dibatasi lewat **daftar jenis mutasi**, bukan lewat `document_item_id` yang
kebetulan NULL:

```
MATERIAL_RECEIPT · MATERIAL_DELIVERY_OUT · FG_RECEIPT_IRC
```

Tiga jalur lain memang memposting beberapa mutasi untuk satu dokumen, dan itu rancangannya: delta
revisi QC (§49), pengeluaran material per item (§42), dan `REVERSAL` pada surat jalan draft yang
disunting berulang. Hari ini ketiganya lolos karena `document_item_id`-nya NULL dan PostgreSQL
menganggap NULL selalu berbeda — tetapi bergantung pada itu rapuh. Begitu salah satu jalur mulai
mengisi `document_item_id` demi §63, revisi QC akan mulai ditolak. Daftar jenis membuatnya tidak
bergantung pada kebetulan.

#### Nomor dokumen: yang paling ramai justru yang tidak dijaga

Port 1 mengerjakan tiga dari empat syarat §62 — server-side, unik, anti-balapan. Yang keempat,
**unique constraint PostgreSQL**, tidak pernah dipasang. Tabel baru sejak port 13 punya; justru
`transactions`, `delivery_materials`, dan `delivery_products` — warisan `InitialSchema`, dan yang
paling ramai — tidak. `transaction_services` ikut ditambahkan; membiarkan satu dari empat terbuka
hanya akan sewenang-wenang.

Bila sudah ada kode kembar, migration **berhenti dan menyebutkan barisnya** alih-alih memperbaiki
sendiri (§144). Memberi nomor baru berarti mengubah nomor yang mungkin sudah tercetak dan dipakai
untuk settlement (§27, §82); menghapus salah satunya berarti membuang dokumen bisnis (§73).
Keduanya keputusan manusia. Jalur penolakan itu diuji sungguhan — dua baris berkode sama dibuat,
migration menolak dengan laporan yang menyebut tabel, kode, dan jumlah barisnya, lalu berhasil
setelah dibereskan.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `2026-08-30-800000_AddReceiptOnceIndex.php` | baru — partial unique index, dengan alasan cakupannya |
| `2026-08-30-810000_AddDocumentCodeUnique.php` | baru — 4 unique constraint + penolakan berlaporan |
| `app/Services/DocumentFinalityService.php` | + `claimFinal()`, + `lockDocument()` |
| `app/Controllers/DeliveryMaterial.php` | rebut di awal; UPDATE status lama dibuang |
| `app/Controllers/DeliveryProduct.php` | kunci di awal, rebut di akhir |
| `app/Services/ReturService.php` | kunci di awal, rebut di akhir bersama kolom pendampingnya |
| `tests/database/DoublePostingTest.php` | baru — 13 test |

#### Testnya menjaga kedua sisi

Yang **tidak boleh** berulang memang ditolak; yang **memang berulang secara sah** tetap diterima.
Sisi kedua bukan pelengkap — ia yang menjaga agar keunikannya tidak pernah dilebarkan sampai
mematahkan port 23, 26, dan 32.

Keduanya diuji dengan dirusak lebih dulu. Index dijatuhkan: tiga test "tidak boleh dua kali"
gagal. Index diganti versi naif: test pembagian karantina gagal. Keduanya pulih setelah index yang
benar dikembalikan.

Tidak ada langkah deploy tambahan — cukup `php spark migrate`. Bila ia berhenti, pesannya
menyebutkan persis baris mana yang perlu dibereskan lebih dulu.

### Port 36 — Menghentikan Penghapusan yang Merusak Jejak (§19, §63, §64, §66, §73, §124, §140) · selesai

`deleteTransaction()` menghapus header dan detail schedule begitu saja, tanpa satu pun pemeriksaan.
§73 menyatakan lawannya secara langsung: dokumen bisnis transaksional pada dasarnya **tidak**
dihapus secara fisik.

#### Kerusakannya lebih jauh daripada baris menggantung

Yang terlihat di audit adalah `document_references` yang ditinggalkan menggantung. Setelah
skemanya ditelusuri, ada yang lebih buruk:

```
delivery_materials.transaction_id  →  transactions(id)  ON DELETE CASCADE
delivery_products.transaction_id   →  transactions(id)  ON DELETE CASCADE
```

Menghapus satu schedule **ikut melenyapkan surat jalannya**, dan lewat cascade masing-masing,
seluruh barisnya. Surat jalan yang sudah `confirm` adalah dokumen final (§66); stoknya sudah
bergerak, dan mutasinya ada di `inventory_movements` — tabel append-only yang tidak ikut terhapus.

Yang tersisa sesudahnya adalah mutasi persediaan yang menunjuk ke dokumen yang tidak lagi ada:
saldonya tetap benar, tetapi **alasannya hilang**, padahal §59 dan §61 justru meminta setiap baris
riwayat dapat ditelusuri kembali ke dokumennya.

Itu bukan dugaan. Test yang mengembalikan FK ke `CASCADE` memang gagal pada
`testTheDeliveryNoteSurvivesTheAttempt` — surat jalannya benar-benar lenyap.

#### Tiga lapis, masing-masing menjawab hal berbeda

| Lapis | Yang dijawab |
|---|---|
| `assertHardDeletable()` | menolak, dan **menyebutkan apa yang menghalangi** |
| FK `RESTRICT` | jalur yang tidak melewati service — SQL langsung, skrip pemeliharaan |
| `references:validate` | yang sudah terlanjur putus sebelum port ini |

Daftar hilirnya dinyatakan sebagai **data**, bukan rangkaian `if`, sehingga pertanyaan "apa saja
yang lahir dari sebuah schedule?" punya satu tempat untuk dijawab. Sebelas tabel, ditambah rantai
referensi (§64) dan mutasi persediaan yang menyebut schedule sebagai dokumen penyebabnya.

Yang sengaja **tidak** masuk daftar: `transaction_details`,
`transaction_detail_bom_snapshots`, `material_transactions`, `product_transactions` — keempatnya
baris milik schedule itu sendiri, bukan dokumen yang terbit karenanya. Ketiga yang terakhir kini
ikut terangkat dalam transaksi yang sama; meninggalkannya berarti membuat baris menggantung yang
tidak dapat ditindaklanjuti siapa pun. `stock_reservations` juga tidak — ia data perencanaan yang
memang dilepas saat schedule berakhir (§30).

§19 tetap menyisakan satu jalan bagi kekeliruan administratif murni: schedule yang belum
menurunkan apa pun masih boleh dihapus. Menutup itu berarti salah-impor tidak dapat dibereskan.

#### Sebuah kekeliruan yang ditemukan testnya sendiri

`material_requests` sempat masuk daftar dengan kolom `transaction_id`. Kolom itu tidak pernah ada
di sana: §29 menyimpan kaitannya di `material_request_item_allocations`, karena satu permintaan
boleh menggabungkan beberapa schedule.

Tanpa test, nama kolom yang keliru baru akan terlihat sebagai galat SQL mentah **tepat pada saat
penghapusan dijalankan** — yaitu saat penjagaannya justru paling dibutuhkan. Karena itu
`fieldExists()` ikut diperiksa, bukan hanya `tableExists()`, dan ada satu test yang memeriksa
seluruh daftar menunjuk ke tabel dan kolom yang benar-benar ada.

#### `references:validate` (§124, §140)

§124 menyebut perintah ini harfiah. §140 memintanya secara khusus: petakan di mana rujukan hilang,
jangan berasumsi semuanya utuh.

Diperiksa tiga tempat: `document_references` (kedua ujungnya), `inventory_movements` (§59, §61),
dan `document_pdfs` (§67). Ia **tidak memperbaiki apa pun** (§144) — rujukan menggantung biasanya
berarti dokumennya keliru terhapus, dan itu kabar yang perlu dibaca manusia. Menghapus barisnya
hanya akan menghilangkan bukti bahwa sesuatu pernah putus.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Services/ScheduleLifecycleService.php` | + `downstreamOf()`, + `assertHardDeletable()` |
| `app/Services/AbstractTransactionService.php` | penjagaan + baris milik schedule ikut terangkat |
| `2026-08-30-820000_ProtectDeliveriesFromScheduleCascade.php` | baru — CASCADE → RESTRICT |
| `app/Commands/ReferencesValidate.php` | baru — `references:validate` |
| `tests/database/ScheduleDeletionTest.php` | baru — 10 test |

Kedua lapis diuji dengan dirusak lebih dulu: penjagaan service dilumpuhkan → 4 test gagal; FK
dikembalikan ke `CASCADE` → 2 test gagal, termasuk yang membuktikan surat jalannya benar-benar
lenyap. `references:validate` diuji dengan rujukan menggantung sungguhan, dan ia melaporkan kedua
ujung yang putus.

Tidak ada langkah deploy tambahan — cukup `php spark migrate`, lalu `php spark references:validate`
untuk melihat apakah ada yang sudah terlanjur putus sebelum port ini.

### Port 37 — Isolasi Company Sampai Tuntas (§5, §18, §63, §141) · selesai

`CompanyScopeService` sudah benar sejak port 3. Yang membuatnya nyaris tidak berguna adalah
pemakaiannya: `assertSubcon()` dan `applySubconFilter()` — dua primitif terkuatnya — punya **nol
call site** di luar service dan testnya sendiri, dan 31 dari 42 controller tidak menyebut
penjagaannya sama sekali.

#### Sebabnya bukan kelalaian

Untuk memakai `assertSubcon()`, pemanggil harus lebih dulu tahu **bagaimana kepemilikan dokumen itu
ditelusuri**. Surat jalan tidak punya kolom subcon; ia bermuara ke schedule. PO material bermuara
dua tingkat. Retur punya dua pihak yang sama-sama berhak.

Jawaban itu ada — tetapi tersimpan sebagai empat method privat di `PdfController`. Controller lain
tidak punya salinannya, jadi mereka tidak memeriksa apa pun. Salah satu method itu bahkan membaca
`session('subcon_id')` langsung, pola yang justru dibuat untuk dihapus oleh service tersebut.

Jadi yang dipindahkan bukan penjaganya, melainkan **pengetahuannya**:

```php
// sebelum — hanya mungkin di controller yang punya resolvernya sendiri
$this->denyUnlessSubcon($this->subconOfDelivery($id));

// sesudah — mungkin di mana pun
$this->denyUnlessOwns('delivery_material', $id);
```

`CompanyScopeService::subconsOfDocument()` menyatakan penelusurannya sebagai **data**: kolom
sendiri, atau lewat induknya, atau beberapa pihak sekaligus. Sepuluh jenis dokumen, satu tempat.

#### 41 penjaga

| Controller | Aksi dijaga |
|---|---|
| `TransactionMaterial` | 16 — termasuk hapus permanen schedule subcon lain |
| `MaterialOrder` | 10 — termasuk `saveReceipt` yang disebut audit |
| `Checkup` | 4 |
| `TransactionService` | 4 |
| `DeliveryMaterial` / `DeliveryProduct` | 3 + 3 |
| `Transaction` | 2 endpoint AJAX |
| `Retur` | 3 aksi + 2 endpoint AJAX |

Endpoint AJAX dijawab **404 JSON**, bukan redirect: pemanggilnya menunggu JSON, dan sebuah redirect
akan terbaca sebagai data rusak alih-alih penolakan. 404 sekaligus menjaga agar keberadaan dokumen
milik subcon lain tidak dapat diintip lewat ID.

`Retur::getSubconStock()` — yang menerima `subcon_id` mentah dari GET dan mencacah stok siapa pun —
kini menyaring lewat `allowsSubcon()`.

#### Impor tidak lagi mengambil subcon dari sel Excel

`subcon_id` schedule datang dari sel vendor di dalam berkas. Bagi pemberi kerja itu memang wajar —
§18 menyatakan schedule dibuat PT IRC untuk subcon mana pun. Bagi pengguna subcon tidak: tanpa
pemeriksaan ini ia dapat menerbitkan schedule **atas nama subcon lain** hanya dengan menyunting satu
sel, dan schedule adalah akar seluruh permintaan material dan kewajiban produksi.

Penjaganya `assertSubcon()`, bukan pemaksaan ke subcon sendiri — memaksa akan mematahkan alur
pemberi kerja yang memang sah.

#### Sebuah penjaga yang tidak dapat gagal

`ControllerScopeGuardTest` memindai seluruh controller operasional: setiap aksi publik yang menerima
id harus memanggil salah satu penjaga. Versi pertamanya membatasi pencarian pada 1.500 karakter
setelah tanda tangan method — dan itu **bocor ke method berikutnya**, sehingga method pendek yang
tidak dijaga terlihat aman karena tetangganya yang dijaga.

Ketahuan justru saat penjaganya sengaja dilumpuhkan: satu penjaga dibuang, dan testnya tetap hijau.
Batasnya diganti menjadi awal method berikutnya, dan sabotase yang sama langsung tertangkap.
Penjaga yang tidak pernah terbukti dapat gagal tidak menjaga apa pun.

Pemindai itu juga menemukan empat aksi yang terlewat dari daftar awal — `addOthersLine`,
`deleteOthersLine`, `createReceipt`, dan `saveReceipt`.

#### Matriks izin §141

[`PERMISSION_MATRIX.md`](PERMISSION_MATRIX.md) — diturunkan dari rute dan data sungguhan, bukan
dari ingatan.

Keputusan yang diminta: **QC tidak dibedakan pada cakupan data.** §4 menempatkan perbedaannya di
tempat lain — bukan pada data siapa yang ia lihat, melainkan pada tahap mana yang boleh ia
jalankan, dan itu sudah dijawab `quality_workflows` (§45) serta izin
`checkups.process`/`process2`. Menambahkan pembedaan ketiga pada lapis cakupan akan menduplikasi
keputusan yang sudah ada di dua tempat. Terlebih, QC dapat berdiri di **kedua pihak** — yang
membedakannya `subcons.main`, bukan `role_type`.

Menyusun matriksnya juga memunculkan selisih antara aturan dan data: kedua role QC di database
kerja memegang izin master data dan administrasi menu, padahal §4 menyatakan *"tidak ada hak master,
tidak ada hak administrasi"*. Selisihnya **dicatat, tidak dibereskan** — mengubah hak akses pada
data yang sedang dipakai adalah keputusan pemilik proyek, bukan efek samping sebuah refactor
(§144, §149).

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Services/CompanyScopeService.php` | + `subconsOfDocument()`, `allowsDocument()`, `assertDocument()` |
| `app/Controllers/BaseController.php` | + `denyUnlessOwns()`, `denyJsonUnlessOwns()` |
| `app/Controllers/PdfController.php` | 4 resolver privat → service; termasuk yang membaca session |
| 7 controller operasional | 41 penjaga kepemilikan |
| `app/Services/AbstractTransactionService.php` | impor: subcon diperiksa, bukan dipercaya |
| `docs/audit/PERMISSION_MATRIX.md` | baru — §141 |
| `tests/database/DocumentOwnershipTest.php` | baru — 13 test |
| `tests/unit/ControllerScopeGuardTest.php` | baru — pemindai kebiasaan |

Tidak ada langkah deploy tambahan; tidak ada migration.

### Port 40 — Sisa Murah & Koreksi (§2.2, §5, §85, §87, §107) · selesai

Lima hal kecil yang risikonya nyata. Dikerjakan setelah port 39 sebagai penutup daftar
"Port 34–39", sekaligus memperbaiki dokumen yang mulai berbohong tentang keadaannya sendiri.

#### Pembagian dengan nol — fatal, dan tinggal satu tempat

`transaction_material/view.php:305` menginisialisasi `$ratio = 0` lalu membaginya di `:316`.
Material tanpa baris konversi → `DivisionByZeroError`, fatal di PHP 8, halaman mati.

View kembarannya `transactions/preview.php:367` **sudah benar** (`$ratio = 1`, `!empty()`).
Jadi ini ketidakkonsistenan yang tertinggal, bukan keputusan — disamakan dengan yang benar.

#### `SET NOT NULL`: jendelanya sedang terbuka

Port 37 memasang 41 penjaga kepemilikan, dan seluruhnya bertumpu pada satu hal: `subcon_id`
benar-benar terisi. Baris tanpa pemilik lolos dari `whereIn('subcon_id', $allowed)` — bukan
karena penjaganya salah, melainkan karena tidak ada nilai yang dapat dibandingkan. Ia menjadi
baris yang **tidak terlihat oleh siapa pun**, termasuk pemiliknya sendiri.

Empat tabel warisan masih membolehkannya NULL. Tabel yang lahir sejak port 13 tidak.

Dikerjakan sekarang karena **nol baris yang NULL hari ini** — migration lolos tanpa backfill dan
tanpa keputusan apa pun. Satu baris yatim saja sudah cukup menjadikannya pekerjaan penelusuran
manual, dan jendela itu menyempit seiring data bertambah.

Bila ternyata sudah ada, migration **berhenti dan menyebutkan jumlahnya** (§144): menebak pemilik
sebuah schedule berarti menyerahkan kewajiban produksi kepada perusahaan yang belum tentu benar.

**Constraint itu langsung menemukan sesuatu:** 41 test gagal karena tiga fixture menyisipkan
`materials` tanpa pemilik. Fixture-nya diperbaiki — data uji kini berbentuk sama dengan data
sungguhan, dan itu memang seharusnya.

#### Galat mentah ke pengguna (§107)

20 situs `'Error: ' . $e->getMessage()` menampilkan pesan PostgreSQL apa adanya —
`duplicate key value violates…` sampai ke layar operator, sekaligus membocorkan nama tabel dan
constraint kepada siapa pun yang memicunya. §107 menulis contoh tandingannya harfiah.

`BaseController::friendlyError()` membedakan dua jenis kegagalan menurut asalnya:
`BusinessRuleException` **memang ditulis untuk dibaca manusia**, jadi diteruskan apa adanya;
sisanya kegagalan teknis, detailnya ke log, penggunanya menerima kalimat bisnis.

Audit menghitung 12; ternyata 20 — **9 di antaranya endpoint JSON**, yang membocorkan hal yang
sama lewat saluran yang tidak terlihat di layar.

#### Stok di luar ledger kini terlihat (§87)

`reconcile()` hanya membandingkan `main_product_details`. `materials.quantity` — satu-satunya
saldo yang masih diubah langsung — tidak pernah terperiksa: tabel yang paling perlu diawasi
justru yang paling luput, karena tidak ada yang membandingkannya dengan apa pun.

`inventory:reconcile` kini melaporkannya sebagai **keadaan**, bukan selisih: *"sebanyak ini stok
ada tanpa jejak"*. Hasilnya pada data kerja: **11 material menyimpan saldo tanpa satu pun mutasi**.

Memindahkannya ke ledger tetap menunggu keputusan siapa pemilik stok global — §88 melarang
memigrasikan saldo sebelum sumber kebenarannya ditetapkan. Yang berubah: angkanya sekarang
terlihat.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `2026-08-30-840000_RequireOwnerOnScopedTables.php` | baru — `SET NOT NULL` + penolakan berlaporan |
| `app/Views/transaction_material/view.php` | `$ratio = 1`, `!empty()` |
| `app/Controllers/BaseController.php` | + `friendlyError()` |
| `DeliveryMaterial`, `DeliveryProduct`, `Retur` | 20 situs galat mentah |
| `app/Services/InventoryService.php` | + `offLedgerStock()` |
| `app/Commands/InventoryReconcile.php` | + laporan stok di luar ledger |
| 3 berkas test | fixture kini menyebut pemiliknya |
| `tests/database/OwnerRequiredTest.php` | baru — 5 test |

Diuji dengan dirusak lebih dulu: `NOT NULL` dijatuhkan → test gagal menyebut tabelnya, lalu
dipulihkan.

Langkah deploy: `php spark migrate`. Bila berhenti, pesannya menyebut tabel dan jumlah baris
yatimnya.

### Port 39 — Indeks & Performa (§86, §122) · selesai

Ditandai di bawah Port 38 karena dikerjakan sesudahnya; lihat catatan §137/§138 di akhir bagian ini.

#### Nol indeks sekunder di seluruh tabel warisan

Tabel yang lahir sejak port 6 terindeks sesuai pola querynya. Tabel warisan `InitialSchema` tidak
punya satu pun indeks sekunder — yang ada hanya primary key, ditambah sepuluh indeks pada `returs`,
`retur_details`, dan `stock_reservations`.

Pemindaian terhadap 21 kolom terpanas: **19 tidak terindeks.** Dua di antaranya berada di jalur
yang dijalankan terus-menerus:

| Kolom | Dibaca oleh |
|---|---|
| `subcon_users.user_id` | `CompanyScopeService::resolve()` — **setiap permintaan** |
| `main_product_details (subcon_id, main_product_id)` | `InventoryService::resolveDetailId()` — **setiap posting ledger** |

Yang pertama menentukan data siapa yang boleh dilihat; ia berjalan sebelum apa pun yang lain.

§86 melarang menambah indeks membabi buta, jadi ke-19 indeks tidak disusun dari daftar kolom
melainkan dari **pemanggil yang nyata** — masing-masing menyebutkan pemanggilnya di komentar
migration. Kolom yang sudah terlayani unique index dari port lain tidak diulang:
`transactions.code` (port 35) dan `material_order_details (material_order_id, …)` sudah cukup.

#### Dashboard: ~120 query menjadi 8

Empat grafik disusun di dalam perulangan — satu query per HARI untuk dua yang pertama, satu set
query per SUBCON untuk dua sisanya:

```
grafik 1  : 31 query   (per hari)
grafik 2  : 62 query   (per hari × 2)
grafik 3  : 3 × jumlah subcon
grafik 4  : 3 × jumlah subcon
```

Pada bulan 31 hari dengan lima subcon itu sekitar **120 query untuk satu pemuatan halaman**, dan
tidak satu pun dapat memakai indeks karena semuanya menyaring lewat `EXTRACT()`.

Keempatnya kini satu query beragregasi masing-masing — delapan seluruhnya.

**Semantiknya dipertahankan apa adanya**, dan itu keputusan yang disengaja:

- `COUNT(total_production)` **tidak** diubah menjadi `SUM`, meskipun boleh jadi itu yang dimaksud.
  Ia menghitung baris checkup yang kolomnya terisi, bukan menjumlahkan produksinya.
- Grafik keempat menyaring produksinya setahun penuh sementara pengiriman dan selisihnya per bulan.
  Ketidaksimetrisan itu **dipertahankan**.

Keduanya layak ditinjau — tetapi mengubah arti angka sekaligus dengan mengubah cara menghitungnya
akan membuat grafik lama dan baru tidak dapat dibandingkan, dan tidak ada yang tahu mana yang
berubah karena apa (§146, §149). Perubahan arti adalah keputusan tersendiri.

#### Testnya menguji kesetaraan, bukan kecepatan

`DashboardAggregationTest` menulis ulang **perulangan lamanya** sebagai pembanding, lalu memeriksa
agregasi barunya memberi angka yang sama persis. Optimasi yang mengubah angka bukan optimasi,
melainkan bug yang lebih cepat.

`IndexCoverageTest` memeriksa **keadaan database yang sebenarnya**, bukan daftar niat di migration —
sebuah migration yang tidak jadi dijalankan akan lolos dari pemeriksaan terhadap daftar, tetapi
tidak dari pemeriksaan ini. Diuji dengan menjatuhkan dua indeks terpanas: keduanya tertangkap.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `2026-08-30-830000_AddOperationalIndexes.php` | baru — 19 indeks, masing-masing dengan pemanggilnya |
| `app/Controllers/Dashboard.php` | 4 perulangan → 4 helper beragregasi |
| `tests/database/DashboardAggregationTest.php` | baru — 4 test kesetaraan |
| `tests/database/IndexCoverageTest.php` | baru — 2 test |

Langkah deploy: `php spark migrate`. Pembuatan indeks mengunci tabel sesaat; pada data sebesar ini
tidak terasa, tetapi pada database produksi yang besar jalankan di luar jam sibuk.

### Port 38 — Menghabisi Konversi Tandingan (§7, §40, §41, §62, §72, §104, §137, §149) · selesai

`UnitConversionService` ada sejak port 4 dan benar. Yang tidak pernah dikerjakan adalah §137:
**menghapus salinannya.** Audit menghitung enam; ternyata **tujuh**.

#### Yang paling berbahaya bukan yang salah, melainkan yang diam

Kelima salinan pertama menghitung dengan benar dan melempar ketika aturannya tidak ada. Dua
sisanya **mengembalikan kuantitas apa adanya**, seolah sudah dikonversi:

| Salinan | Akibat kegagalannya |
|---|---|
| `Checkup::bomQtyToStockUnit()` | angkanya masuk ke **mutasi stok** — ledger bergerak sejauh angka yang salah, tanpa satu pun tanda |
| `DeliveryMaterialModel` closure | kuantitas satuan dasar ditampilkan **dengan label satuan tampilan**: 1000 gram terbaca "1000 kg" |

Yang pertama merusak data; yang kedua merusak kepercayaan pada angka di layar. Keduanya persis
kegagalan senyap yang §7 dan §149 larang.

Ketujuhnya kini memanggil `UnitConversionService::convertByUnitIds()` — kembaran
`convertByUnitNames()` untuk pemanggil yang sudah memegang id. Ketiadaan method itulah yang
melahirkan tujuh salinan: setiap penulis butuh konversi berbasis id, dan tidak menemukannya.

Dua bekas jalur senyap ditangani berbeda, sesuai akibatnya:

- **Checkup** melempar. Hasilnya menggerakkan stok; berhenti lebih baik daripada salah.
- **Tampilan pengiriman** menangkap kegagalannya dan **tetap memakai satuan dasar**. Angka yang
  jujur dalam satuan yang benar lebih berguna daripada angka yang salah dalam satuan yang
  diinginkan — dan halamannya tidak mati karena master data belum lengkap.

#### Salinan ketujuh, yang tidak ada di daftar

`MaterialOrder::update()` memuat empat cabang rumus rasio yang saling mencerminkan — untuk
kuantitas **dan** harga. Rumusnya benar; yang keliru adalah adanya. Ia ditemukan bukan lewat
pembacaan, melainkan oleh testnya sendiri.

Penggantinya menghitung satu faktor lalu memakainya dua kali, dengan hubungan yang dinyatakan
terang-terangan: harga per satuan bergerak **berlawanan** dengan kuantitas — 1 kg = 1000 gram
berarti Rp20.000/kg = Rp20/gram (§11, §12).

#### `/1000` di JavaScript: berkasnya ternyata mati

Audit mencatat enam salinan `/1000` yang masih hidup di `dashboards/pricelist_detail.php`.
Penelusuran ulang menunjukkan sesuatu yang lain: **tidak ada satu pun controller, rute, atau view
yang menjangkau berkas itu.** Jalur yang hidup adalah `pricelists.php`, dan port 5 sudah
memperbaikinya dengan benar lewat `UNIT_FACTORS` dari server.

Jadi temuannya bukan "rumus tertinggal", melainkan "kode mati" (§104). Berkasnya dihapus, bersama
dua `*.legacy.bak` yang juga sudah lama tidak dipakai — **3.310 baris**, seluruhnya tetap terbaca
di riwayat git.

#### Lot produksi & identitas pemeriksa

Dua temuan §5 yang tersisa dari daftar audit, keduanya di `Checkup::create()`:

**Nomor lot** dibuat `MAX + 1` di controller — dibaca lalu ditulis tanpa kunci dan tanpa unique
constraint. Dua penyimpanan pada hari yang sama menghasilkan lot yang sama, dan §40 menjadikan lot
penanda telusur produksi: dua produksi berbagi satu lot berarti jejaknya tidak dapat dipisahkan.
Pola yang sama persis sudah dihapus `DocumentCodeService` pada port 1 — jalur checkup saja yang
tidak pernah ikut. Kini `lot_produksi` dan `lot_compound` terdaftar di `Config\DocumentCodes`
dengan penghitung harian terpisah, dan **bentuk nomornya tidak berubah** (§62 membolehkan penamaan
mapan dipertahankan).

**Identitas pemeriksa** — `confirm1_by` dan `confirm1_at` — datang dari POST. Siapa pun dapat
menandatangani pemeriksaan atas nama orang lain dan menuliskan waktunya sendiri; §41 melarangnya
harfiah. Keduanya kini diturunkan dari sesi yang terautentikasi.

#### Yang berubah

| Berkas | Perubahan |
|---|---|
| `app/Services/UnitConversionService.php` | + `convertByUnitIds()` |
| `Checkup`, `DeliveryMaterial`, `DeliveryProduct`, `MaterialOrder` | 4 salinan → engine |
| `DeliveryMaterialModel` (×2), `DeliveryProductModel` | 3 salinan → engine |
| `app/Config/DocumentCodes.php` | + `lot_produksi`, `lot_compound` |
| `app/Controllers/Checkup.php` | lot atomik; pemeriksa dari sesi; 16 baris komentar mati dibuang |
| `pricelist_detail.php` + 2 `*.legacy.bak` | dihapus — 3.310 baris kode mati |
| `tests/database/ConversionConsolidationTest.php` | baru — 6 test |
| `tests/database/ProductionLotTest.php` | baru — 5 test |

`testTheRatioFormulaLivesInExactlyOnePlace()` memindai seluruh `app/` untuk bentuk khas rumusnya.
Ia yang menemukan salinan ketujuh, dan ia pula yang akan gagal bila salinan kedelapan lahir.
Kedua penjaga diuji dengan dirusak lebih dulu: satu salinan dikembalikan dan identitas pemeriksa
dikembalikan ke POST — keduanya tertangkap.

Tidak ada langkah deploy tambahan; tidak ada migration.
