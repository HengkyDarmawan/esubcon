# Akun Dataset Demo

> Panduan pakai, bukan hasil audit. Dokumen pendamping:
> [`audit/PERMISSION_MATRIX.md`](audit/PERMISSION_MATRIX.md) untuk "siapa boleh apa",
> [`AUDIT_AND_REFACTOR.md`](AUDIT_AND_REFACTOR.md) §4 dan §5 untuk asal susunan peran
> dan aturan isolasi perusahaan.
>
> Sumber sahih seluruh isi berkas ini adalah kode: `DemoUsersSeeder::USERS`
> untuk akunnya, `Config\AccessMap` untuk hak aksesnya, dan
> `DemoQcAssignmentsSeeder::ASSIGNMENTS` untuk penugasan tahap QC. Bila dokumen
> ini berselisih dengan ketiganya, kode yang benar dan dokumen ini yang harus
> diperbarui.

---

## 1. Membangkitkan datanya

Akun-akun di bawah **belum ada** sebelum seeder dijalankan:

```
php spark demo:reset                    # hanya bila ingin memulai dari nol
php spark db:seed DemoDataSeeder
```

Seeder master aman diulang (semuanya mengunci baris lewat kunci alami:
`users.username`, `subcons.code`, `roles.name`). Seeder **transaksi** tidak:
`DocumentCodeService::next()` menerbitkan nomor baru setiap kali dipanggil,
sehingga menyeed dua kali menghasilkan dokumen kedua, bukan memperbarui yang
pertama. Karena itu tiap seeder transaksi keluar lebih awal bila penandanya sudah
ada, dan `php spark demo:reset` adalah satu-satunya cara yang benar untuk
mengulang — lihat docblock `DemoScenario` (baris 11-28).

Di akhir seeding, `DemoDataSeeder::reportCredentials()` (baris 158-193) mencetak
tabel yang sama dengan bagian 3 di bawah. Jalankan seeder kapan saja untuk
memeriksa apakah dokumen ini masih jujur.

---

## 2. Kata sandi

**Semua akun memakai kata sandi yang sama: `password123`**
(`DemoUsersSeeder::PASSWORD`, baris 51).

Kata sandi di-hash saat seeder jalan dengan `password_hash($p, PASSWORD_DEFAULT)`
(baris 93) — algoritma yang sama dengan `User::create()` — dan diverifikasi
`password_verify()` di login, jadi tidak ada hash yang ditulis tangan.

Login memakai **username**. Kolom `email` hanya turunan `<username>@demo.test`
(baris 98); ia tetap penting karena `Auth::attemptLogin()` mencari pengguna lewat
username lebih dulu (`app/Controllers/Auth.php:67`) lalu memverifikasi kata sandi
lewat email (baris 110).

---

## 3. Dua belas akun

| username | role | role_type | perusahaan | catatan |
|---|---|---|---|---|
| `superadmin` | `admin` | SUPER_ADMIN | — *(sengaja tanpa perusahaan)* | administrasi sistem |
| `principal.irc` | `principal` | PRINCIPAL | PT IRC INOAC INDONESIA (`main = 1`) | pengguna operasional induk |
| `principal.irc2` | `principal` | PRINCIPAL | PT IRC INOAC INDONESIA | orang kedua di perusahaan yang sama |
| `qc.irc` | `qc` | QC | PT IRC INOAC INDONESIA | QC sisi induk, ditugaskan pada tahap akhir |
| `subcon.wki` | `penjahit` | SUBCON | PT WASA KHARISMA INDONESIA | pelaksana produksi |
| `qc1.wki` | `qc` | QC | PT WASA KHARISMA INDONESIA | ditugaskan pada tahap 2 |
| `qc2.wki` | `qc` | QC | PT WASA KHARISMA INDONESIA | ditugaskan pada tahap 3 (akhir) |
| `subcon.nexa` | `penjahit` | SUBCON | PT NEXA MANDIRI SENTOSA | pelaksana produksi |
| `qc1.nexa` | `qc` | QC | PT NEXA MANDIRI SENTOSA | ditugaskan pada tahap 2 |
| `qc2.nexa` | `qc` | QC | PT NEXA MANDIRI SENTOSA | ditugaskan pada tahap 3 (akhir) |
| `subcon.banned` | `penjahit` | SUBCON | PT NEXA MANDIRI SENTOSA | keanggotaan diblokir — lihat bagian 5 |
| `user.dihapus` | `penjahit` | SUBCON | PT WASA KHARISMA INDONESIA | pengguna terhapus — lihat bagian 5 |

Asal tiap kolom: username/role/perusahaan dari `DemoUsersSeeder::USERS`
(baris 57-77), `role_type` dari `DemoRolesSeeder::ROLES` (baris 37-43), nama
perusahaan dari `DemoSubconsSeeder` (baris 33-67).

Perusahaannya tiga, kodenya dipakai di seluruh seeder demo lewat konstanta
`DemoScenario`:

| kode | nama | kedudukan |
|---|---|---|
| `IRC` | PT IRC INOAC INDONESIA | induk (`subcons.main = 1`) — pemberi kerja |
| `WKI` | PT WASA KHARISMA INDONESIA | subcon penerima kerja |
| `NEXA` | PT NEXA MANDIRI SENTOSA | subcon penerima kerja |

---

## 4. Kenapa susunannya begitu

Satu pengguna untuk setiap kombinasi peran × perusahaan, supaya isolasi §5
benar-benar bisa diuji: pengguna WKI harus gagal membuka dokumen NEXA. Tiga hal
yang bukan kebetulan (docblock `DemoUsersSeeder`, baris 15-45):

1. **`superadmin` tidak punya baris `subcon_users`.** §4: *"Super Admin is NOT the
   PT IRC operational user… a mandatory separation from the current design."*
   Data lama justru menaruh admin di subcon 1. Login untuk kasus ini ditangani
   pengecualian di `Auth::attemptLogin()` (baris 126-129): pengguna tanpa
   perusahaan hanya diterima bila `role_type`-nya SUPER_ADMIN.

2. **Pengguna lain tepat satu baris `subcon_users`.** Lebih dari satu membuat
   `CompanyScopeService::resolve()` memaksa `subcon_id = null` dan memperlakukan
   pengguna sebagai tidak berhak — gagal tertutup.

3. **`principal.irc` dan `principal.irc2` ada dua** justru untuk membuktikan
   lingkup data mengikuti **perusahaan**, bukan orangnya: keduanya harus melihat
   hal yang sama persis.

---

## 5. Dua akun penolakan, dan apa yang benar-benar terjadi

Keduanya ada untuk menguji jalur penolakan. Yang ditulis di sini adalah perilaku
**nyata** hari ini, bukan perilaku yang seharusnya — dan keduanya menyoroti hal
yang sama: `CompanyScopeService::resolve()` menggabung `subcon_users` dan `users`
tanpa menyaring `su.status` maupun `u.deleted_at`, jadi penolakan sepenuhnya
bergantung pada `Auth::attemptLogin()`.

**`subcon.banned` — masih bisa login.** Keanggotaannya `subcon_users.status =
'banned'`, tetapi `Auth::attemptLogin()` hanya memeriksa **ada atau tidaknya**
baris keanggotaan (`app/Controllers/Auth.php:118-129`), tidak pernah membaca
`status`. Akun ini masuk seperti `subcon.nexa` biasa. Itu celahnya, dan akun ini
disediakan supaya celah tersebut dapat dilihat dengan mata, bukan dikira-kira.

**`user.dihapus` — gagal login,** dengan pesan `Incorrect username or password.`
— bukan pesan khusus "akun dihapus". Alurnya:

- baris 67 memakai `->get()`, yang lolos dari filter soft delete `UserModel`,
  sehingga barisnya ketemu dan `email`-nya terbaca;
- baris 110 memakai `->first()`, yang **menyaring** `deleted_at IS NULL`,
  sehingga `$user` menjadi `null`;
- verifikasi kata sandi karena itu tidak pernah dijalankan dan permintaan jatuh
  ke cabang kata sandi salah (baris 149-152).

---

## 6. Hak per peran, sekilas

Rinciannya di [`audit/PERMISSION_MATRIX.md`](audit/PERMISSION_MATRIX.md) dan
`app/Config/AccessMap.php`; tabel ini hanya untuk memilih akun mana yang dipakai
saat menguji sesuatu.

| role | role_type | pegang apa |
|---|---|---|
| `admin` | SUPER_ADMIN | seluruh katalog permission (`array_keys($catalog)`), termasuk `users`, `roles`, `menu`, `force_delete`, `restore` |
| `principal` | PRINCIPAL | master produk/BOM/pricelist, rilis jadwal, setujui permintaan material, terbitkan PO material, kirim material, terima FG, retur. **Tanpa** administrasi sistem dan tanpa `force_delete`/`restore` |
| `penjahit` | SUBCON | jadwalnya sendiri, ajukan permintaan material, keluarkan material ke produksi, terima material, jalankan produksi, kirim FG. **Tanpa** `checkups.process` — menaikkan tahap adalah wewenang QC |
| `qc` | QC | tahap QC saja, plus `checkups.process`. **Tahap mana** yang boleh dijalankannya bukan urusan peran — lihat bagian 7 |

`principal` juga memegang `employees.*` termasuk `employees.manage`: PT IRC yang
mendata karyawan tiap subcon dan menerbitkan akun QC-nya. Ia sengaja **tidak**
diberi `users.create` — lihat bagian 7.

Hibah ini disusun dari tanggung jawab §4, **bukan** disalin dari dump lama — di
dump, `admin_checkup3` memegang 117 dari 144 permission dan `penjahit` memegang
`mainbom.*`, yang membuat dataset tidak berguna untuk membuktikan hal yang
justru ingin diuji.

Sumber sahihnya kini satu berkas: `app/Config/AccessMap.php`, dikunci
`roles.role_type`. Seeder demo dan migration `ApplyAccessMap` sama-sama
membacanya, dan `php spark access:audit` membuktikan database tidak menyimpang
darinya.

---

## 7. Tahap QC: ditentukan penugasan, bukan nama peran

Hanya ada **satu** peran QC (`qc`). Yang membedakan "siapa pegang tahap berapa"
adalah baris di `quality_workflow_step_users` — satu baris berarti *pengguna ini
boleh menutup tahap ini*.

Sebelumnya pembedaan itu dipahat pada nama peran: `admin_checkup2` untuk tahap
1→2 dan `admin_checkup3` untuk tahap 2→3. Cara itu tidak dapat menyatakan tahap
keempat, tidak dapat berbeda antar perusahaan, dan — yang paling penting — sudah
tidak menegakkan apa pun: layar checkup membuka tombol Process bila penggunanya
punya **salah satu** dari kedua izin, dan di sisi server tidak ada satu baris pun
yang memeriksa tahap.

### Cara menyiapkan seorang QC

Semuanya dari **satu layar**, oleh PT IRC (peran `principal`) — tidak perlu
SUPER_ADMIN, dan tidak perlu menyentuh layar Users:

1. **Master Data → Employees → Add Employee.** Isi nama dan posisi, pilih
   **perusahaannya**, lalu centang **"Beri akun login sebagai QC"** dan isi
   username, email, kata sandinya.
2. **Master Data → Alur QC** → pilih perusahaan itu → pada tahap yang dimaksud,
   centang nama karyawan tadi di kolom **Petugas** → simpan.
3. Perlu tahap keempat? Tambah tahapnya di layar yang sama lalu centang
   petugasnya. Tanpa peran baru, tanpa izin baru, tanpa menyentuh kode.

Karyawan yang sudah terdata tetapi belum punya akun cukup ditekan tombol
**"Beri akun"** di kolom Akun login. Untuk mencabutnya, tombol **"cabut"** di
baris yang sama.

Akun yang terbit **selalu** berperan QC dan langsung menjadi anggota perusahaan
karyawan itu. Perannya ditetapkan server (`EmployeeAccountService`), bukan
dikirim dari layar — principal karena itu tidak dapat menerbitkan akun
SUPER_ADMIN lewat pintu ini, dan memang tidak diberi izin `users.create`.

Layar Employees bergerbang `employees.create`/`employees.manage` dan layar Alur
QC bergerbang `quality_workflows.edit` — ketiganya dipegang PRINCIPAL (§45, §51).

### Aturan yang berlaku

- **Tahap tanpa petugas tidak dapat dijalankan siapa pun** — termasuk
  superadmin. Lot berhenti di sana sampai petugasnya ditetapkan, dan layar
  daftar checkup mengatakan alasannya (*"berhenti: tahap ini belum ada
  petugasnya"*) alih-alih sekadar menyembunyikan tombol.
- **Kecuali tahap pertama.** Ia dicatat pelaksana produksi saat membuat lot,
  bukan oleh QC, jadi memang dibiarkan tanpa petugas.
- Yang dapat ditugaskan hanyalah **karyawan perusahaan itu yang punya akun
  login**. Karyawan tanpa akun tidak muncul sebagai pilihan.
- Penegakannya di **server**, pada `CheckupStageService::confirm()` — bukan
  sekadar tombol yang disembunyikan. Menekan POST langsung pun ditolak.
- Menyimpan revisi alur **membawa serta** penugasannya, dicocokkan lewat urutan
  tahap. Tahap yang dihapus pada revisi baru kehilangan petugasnya.
- Mencabut akun seorang karyawan ikut melepas penugasannya, dan **memberi tahu**
  bila itu membuat sebuah tahap kehilangan seluruh petugasnya.
- `php spark access:audit` melaporkan tahap tanpa petugas, petugas yang sudah
  tidak berhak, dan karyawan yang belum punya perusahaan.

### Melihat hasil tiap tahap

Tombol **Detail** pada daftar checkup menampilkan rincian per tahap — untuk
berapa pun jumlah tahapnya, bukan tiga:

| # | Tahap | Pemeriksa | Tanggal | Masuk | OK | NG | Rev |
|---|---|---|---|---|---|---|---|
| 1 | Pemeriksaan Awal | Siti Rahmawati | 04/09 | 520 | 512 | 8 | 0 |
| 2 | QC Tahap 2 | Budi Santoso | 04/09 | 512 | 508 | 4 | 0 |
| 3 | QC Akhir *(akhir)* | Agus Prasetyo | 04/09 | 508 | 500 | 8 | 0 |

Baris pertama "Masuk" adalah jumlah yang diproduksi; tiap tahap berikutnya
menerima OK tahap sebelumnya (§48). Sumbernya `checkup_stages` — sama dengan
yang dibaca modal Process, jadi kedua layar tidak dapat menunjukkan angka yang
berbeda.

### Susunan pada dataset demo

Tiap perusahaan punya karyawannya sendiri, sebagian berakun dan sebagian tidak
(`DemoEmployeesSeeder`):

| perusahaan | karyawan | akun | tahap yang dipegang |
|---|---|---|---|
| IRC | Dewi Lestari | `qc.irc` | 2 dan 3 |
| IRC | Rina Kusumawati | — | — |
| WKI | Siti Rahmawati | — | — |
| WKI | Budi Santoso | `qc1.wki` | 2 |
| WKI | Agus Prasetyo | `qc2.wki` | 3 (akhir) |
| NEXA | Sri Wahyuni | — | — |
| NEXA | Joko Purnomo | `qc1.nexa` | 2 |
| NEXA | Lilis Suryani | `qc2.nexa` | 3 (akhir) |

Penugasannya ada di `DemoQcAssignmentsSeeder::ASSIGNMENTS`. Perhatikan Dewi
memegang **dua** tahap sekaligus: satu orang boleh memegang lebih dari satu
tahap — yang tidak boleh adalah tahap tanpa petugas.

---

## 8. Akun seeder dump lama tidak dicantumkan

`app/Database/Seeds/UsersSeeder.php` (`admin`, `adminwki`, `penjahit2`,
`admincheckup2`, …) berasal dari dump database lama dan hanya menyimpan **hash
bcrypt**; kata sandi aslinya tidak ada di repositori, jadi tidak dapat
didaftarkan di sini.

Keduanya memang dua jalur berbeda dan tidak saling menimpa: `DatabaseSeeder`
untuk memulihkan keadaan produksi, `DemoDataSeeder` untuk dataset bersih yang
bisa dipakai menguji seluruh aplikasi (docblock `DemoDataSeeder`, baris 49-64).
Dump lama tidak punya peran PRINCIPAL, menaruh `admin` di PT IRC, dan hanya
berisi lima pengguna.

---

## 9. Peringatan

Kredensial di atas untuk dataset **demo/pengembangan**. Satu kata sandi seragam
dipakai dua belas akun, dan nilainya tertulis terang di dalam repositori — jangan
sekali-kali menjalankan `DemoDataSeeder` pada database yang bisa diakses publik.
