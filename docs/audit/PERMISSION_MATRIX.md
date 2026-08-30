# Matriks Izin (§141)

> Dibuat port 37. Dokumen pendamping: [`COVERAGE_AUDIT.md`](COVERAGE_AUDIT.md),
> [`BRANCH_COMPARISON.md`](BRANCH_COMPARISON.md).
>
> §141 memintanya secara harfiah: *"For every major endpoint classify SUPER_ADMIN /
> PRINCIPAL / SUBCON / QC and company ownership. Create permission matrix."*
> Sampai port 37 dokumen ini tidak pernah ada — sistem izinnya nyata dan terpasang
> di ~150 rute, tetapi tidak ada satu pun tempat yang menjawab "siapa boleh apa".

---

## 1. Otorisasi diputuskan tiga lapis, bukan satu

Sebuah permintaan harus lolos **ketiganya**. Melewatkan satu lapis membuat dua
lapis lainnya tidak berarti — dan itulah persis yang terjadi sebelum port 37,
ketika lapis ketiga tidak dipasang di 31 dari 42 controller.

| # | Lapis | Ditentukan oleh | Menjawab |
|---|---|---|---|
| 1 | **Peran** | `role_permissions` → `PermissionFilter` | Apa pekerjaan orang ini? |
| 2 | **Kedudukan** | `subcons.main` → `Config\CompanyPermissions` | Di pihak mana ia berdiri? |
| 3 | **Kepemilikan** | `CompanyScopeService` → `denyUnlessOwns()` | Dokumen ini milik siapa? |

Izin efektif = lapis 1 ∩ lapis 2 ∩ lapis 3.

Lapis 1 dan 2 menjaga **menu dan tombol**. Lapis 3 menjaga **baris data**, dan
hanya ia yang menjawab "boleh melihat surat jalan, tetapi surat jalan **siapa**?"

---

## 2. Empat peran §4

`roles.role_type`, dijaga CHECK `chk_roles_role_type`.

| Peran | Cakupan data | Keterangan |
|---|---|---|
| `SUPER_ADMIN` | seluruh subcon | Administrasi sistem. **Bukan** pengguna operasional PT IRC — §4 memisahkan keduanya, dan `isPrincipal()` sengaja tidak memasukkannya |
| `PRINCIPAL` | seluruh subcon | Pengguna operasional PT IRC |
| `SUBCON` | subcon-nya sendiri | Pelaksana pekerjaan |
| `QC` | subcon-nya sendiri | Pemeriksa; lihat §3 di bawah |

### PRINCIPAL diturunkan dari perusahaan, bukan dari role

Tidak ada satu pun role ber-`role_type = PRINCIPAL` di data kerja. Selama tiga
port berturut-turut hak yang diberikan kepadanya menggantung tanpa pemilik.

Port 29 memutuskan yang benar: **kedudukan bukan milik role.** Role menyatakan
apa pekerjaan seseorang; kedudukan menyatakan di pihak mana ia berdiri, dan
penandanya sudah ada sejak lama pada `subcons.main`. Karena itu:

```
isPrincipal() = role_type PRINCIPAL  ATAU  bernaung di subcon dengan main = 1
```

---

## 3. Keputusan: QC **tidak** dibedakan pada cakupan data

§141 mencantumkan QC sebagai kolom tersendiri, jadi pertanyaannya wajar: mengapa
`isSubcon()` menyamakan `SUBCON` dan `QC`?

Karena §4 sendiri menempatkan perbedaannya di tempat lain:

> QC users belong to their own Subcontract Company. They can only perform **QC
> stages assigned to** their user/employee/company configuration.

Yang membedakan QC bukan **data siapa yang ia lihat** — ia melihat data subcon-nya
sendiri, persis seperti SUBCON — melainkan **tahap mana yang boleh ia jalankan**.
Pembatasan itu sudah dijawab dua hal yang lain:

- `quality_workflows` + `quality_workflow_steps` (§45), yang menyusun tahapnya per subcon;
- izin `checkups.process` / `checkups.process2`, yang menentukan siapa menaikkan tahap mana.

Menambahkan pembedaan ketiga pada lapis cakupan data akan menduplikasi keputusan
yang sudah ada di dua tempat, tanpa menjawab pertanyaan baru.

**Dan QC dapat berdiri di kedua pihak.** QC di pihak pemberi kerja memeriksa
barang MASUK; QC di pihak penerima memeriksa hasil pekerjaannya sendiri. Yang
membedakan keduanya adalah `subcons.main` — lapis 2, bukan `role_type`.
Menyamakannya lewat satu kolom role justru akan menghapus perbedaan yang paling
penting.

---

## 4. Izin yang hanya untuk pemberi kerja

`Config\CompanyPermissions::$principalOnly` — diperiksa **saat dipakai**, bukan
saat diberikan, sehingga role yang sama berperilaku berbeda tergantung di pihak
mana penggunanya bernaung.

| Izin | Alasan |
|---|---|
| `material_requests.approve` | §114 — penerima kerja yang menyetujui permintaannya sendiri membuat persetujuan itu tidak berarti |
| `quality_workflows.edit` | §45, §51 — standar pemeriksaan ditetapkan pihak yang menilai, bukan yang dinilai |
| `deliveryproducts.process` | §56–§58 — yang menilai barang masuk adalah penerimanya |

---

## 5. Matriks per modul

`✓` boleh · `—` tidak · `○` boleh, tetapi hanya untuk datanya sendiri (lapis 3)

### Operasional

| Modul | Aksi | SUPER_ADMIN | PRINCIPAL | SUBCON | QC |
|---|---|:--:|:--:|:--:|:--:|
| Schedule | lihat | ✓ | ✓ | ○ | ○ |
| Schedule | impor / buat | ✓ | ✓ | — | — |
| Schedule | ubah / hapus | ✓ | ✓ | — | — |
| Material Request | lihat | ✓ | ✓ | ○ | ○ |
| Material Request | buat / ubah | ✓ | — | ○ | — |
| Material Request | **setujui (MOQ)** | ✓ | ✓ | — | — |
| PO Material | lihat | ✓ | ✓ | ○ | — |
| PO Material | terbitkan | ✓ | ✓ | — | — |
| Surat Jalan Material | buat / kirim | ✓ | ✓ | — | — |
| Surat Jalan Material | **terima (GR)** | ✓ | — | ○ | — |
| Pengeluaran Material | buat | ✓ | — | ○ | — |
| Produksi / Checkup | buat | ✓ | — | ○ | ○ |
| Produksi / Checkup | naikkan tahap | ✓ | — | — | ○ |
| Alur QC | susun | ✓ | ✓ | — | — |
| Surat Jalan FG | buat | ✓ | — | ○ | ○ |
| Surat Jalan FG | **terima & nilai** | ✓ | ✓ | — | — |
| Retur | buat | ✓ | ✓ | ○ | — |
| Retur | konfirmasi | ✓ | ✓ | ○ | — |
| Jejak audit | lihat | ✓ | ✓ | — | — |
| Akuntansi | seluruhnya | ✓ | ✓ | — | — |

### Master data

Master data dikelola lintas perusahaan, jadi lapis 3 **tidak** berlaku —
§5 berbicara tentang data operasional antar-subcon.

| Modul | SUPER_ADMIN | PRINCIPAL | SUBCON | QC |
|---|:--:|:--:|:--:|:--:|
| Produk, BOM, Pricelist | ✓ | ✓ | lihat | lihat |
| Satuan & konversi | ✓ | ✓ | lihat | lihat |
| Karyawan & mesin | ✓ | ✓ | lihat | lihat |
| Subcon | ✓ | lihat | — | — |
| Pengguna, peran, menu | ✓ | — | — | — |
| `force_delete` / `restore` | ✓ | — | — | — |

---

## 6. Kepemilikan dokumen (lapis 3)

Ditelusuri `CompanyScopeService::subconsOfDocument()`. Sebelum port 37 jawabannya
tersimpan sebagai method privat di `PdfController` — dan itulah sebabnya
controller lain, yang tidak punya salinannya, tidak memeriksa apa pun.

| Dokumen | Ditelusuri lewat |
|---|---|
| Schedule, PO jasa, Material Request/Issue/Return | `subcon_id` sendiri |
| PO Material | `purchase_order_id` → schedule |
| Surat jalan material & FG | `transaction_id` → schedule |
| Produksi / checkup | `transaction_id` → schedule |
| Penerimaan material | `material_order_id` → PO material → schedule |
| **Retur** | `from_subcon_id` **dan** `to_subcon_id` — **kedua pihak berhak** |

Retur sengaja dua sisi: memeriksa satu sisi saja akan menutup dokumen dari pihak
yang justru harus menandatanganinya.

Daftar kosong berarti dokumennya tidak ada atau pemiliknya tidak dapat
ditentukan, dan keduanya diperlakukan sebagai **tidak berhak** — gagal tertutup,
bukan gagal terbuka.

---

## 7. Data demo saat ini menyimpang dari §4

Matriks di atas adalah **targetnya**. Data peran di database kerja belum
sepenuhnya sejalan, dan selisihnya perlu dicatat supaya tidak disangka aturan:

| Temuan | §4 mengatakan |
|---|---|
| `admin_checkup2` / `admin_checkup3` (keduanya `role_type = QC`) memegang izin master data — produk, BOM, pricelist, satuan, karyawan, mesin | *"Tidak ada hak master, tidak ada hak administrasi"* |
| Keduanya juga memegang izin administrasi menu & permission | idem |
| `admin_checkup3` memegang 123 izin — dua kali lipat `penjahit` (62) | QC adalah pemeriksa, bukan administrator |
| Tidak ada satu pun role ber-`role_type = PRINCIPAL` | kedudukannya kini diturunkan dari `subcons.main` (§3 di atas) — bukan cacat, tetapi perlu diketahui |

Penyelarasannya adalah pekerjaan seeder, bukan pekerjaan kode, dan **tidak
dikerjakan di port 37** — mengubah hak akses pada data yang sedang dipakai
adalah keputusan pemilik proyek, bukan efek samping sebuah refactor (§144, §149).

---

## 8. Cara memeriksa ulang

Matriks ini diturunkan dari data, bukan dari ingatan. Untuk memeriksanya kembali:

```
php spark routes | grep permission:     # izin apa yang menjaga rute apa
php spark check:akuntansi-perms         # contoh pemeriksaan izin per modul
vendor/bin/phpunit --filter ControllerScopeGuardTest   # lapis 3 terpasang di mana
vendor/bin/phpunit --filter DocumentOwnershipTest      # penelusuran kepemilikannya benar
```

`ControllerScopeGuardTest` akan gagal pada aksi berbasis ID **baru** yang lupa
dijaga — itu yang menjaga matriks ini tetap berlaku, bukan dokumennya sendiri.
