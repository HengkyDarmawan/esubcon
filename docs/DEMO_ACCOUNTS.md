# Akun Dataset Demo

> Panduan pakai, bukan hasil audit. Dokumen pendamping:
> [`audit/PERMISSION_MATRIX.md`](audit/PERMISSION_MATRIX.md) untuk "siapa boleh apa",
> [`AUDIT_AND_REFACTOR.md`](AUDIT_AND_REFACTOR.md) §4 dan §5 untuk asal susunan peran
> dan aturan isolasi perusahaan.
>
> Sumber sahih seluruh isi berkas ini adalah kode: `DemoUsersSeeder::USERS`
> (`app/Database/Seeds/Demo/DemoUsersSeeder.php:57-77`). Bila keduanya berselisih,
> kode yang benar dan dokumen ini yang harus diperbarui.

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
| `qc.irc` | `admin_checkup3` | QC | PT IRC INOAC INDONESIA | QC sisi induk |
| `subcon.wki` | `penjahit` | SUBCON | PT WASA KHARISMA INDONESIA | pelaksana produksi |
| `qc1.wki` | `admin_checkup2` | QC | PT WASA KHARISMA INDONESIA | naikkan lot 1 → 2 |
| `qc2.wki` | `admin_checkup3` | QC | PT WASA KHARISMA INDONESIA | naikkan lot 2 → 3 |
| `subcon.nexa` | `penjahit` | SUBCON | PT NEXA MANDIRI SENTOSA | pelaksana produksi |
| `qc1.nexa` | `admin_checkup2` | QC | PT NEXA MANDIRI SENTOSA | naikkan lot 1 → 2 |
| `qc2.nexa` | `admin_checkup3` | QC | PT NEXA MANDIRI SENTOSA | naikkan lot 2 → 3 |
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
`DemoRolePermissionsSeeder`; tabel ini hanya untuk memilih akun mana yang dipakai
saat menguji sesuatu.

| role | role_type | pegang apa |
|---|---|---|
| `admin` | SUPER_ADMIN | seluruh katalog permission (`array_keys($catalog)`), termasuk `users`, `roles`, `menu`, `force_delete`, `restore` |
| `principal` | PRINCIPAL | master produk/BOM/pricelist, rilis jadwal, setujui permintaan material, terbitkan PO material, kirim material, terima FG, retur. **Tanpa** administrasi sistem dan tanpa `force_delete`/`restore` |
| `penjahit` | SUBCON | jadwalnya sendiri, ajukan permintaan material, tambah Other Material, terima material, jalankan produksi, kirim FG. **Tanpa** `checkups.process*` — menaikkan tahap adalah wewenang QC |
| `admin_checkup2` | QC | tahap QC saja + `checkups.process2` (status 1 → 2) |
| `admin_checkup3` | QC | tahap QC saja + `checkups.process` (status 2 → 3) |

Kedua peran QC hanya berbeda pada satu hak itu; selebihnya identik
(`DemoRolePermissionsSeeder::QC_BASE` dan `QC_STAGE`). Hibah ini disusun dari
tanggung jawab §4, **bukan** disalin dari dump lama — di dump, `admin_checkup3`
memegang 117 dari 144 permission dan `penjahit` memegang `mainbom.*`, yang
membuat dataset tidak berguna untuk membuktikan hal yang justru ingin diuji.

---

## 7. Akun seeder dump lama tidak dicantumkan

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

## 8. Peringatan

Kredensial di atas untuk dataset **demo/pengembangan**. Satu kata sandi seragam
dipakai dua belas akun, dan nilainya tertulis terang di dalam repositori — jangan
sekali-kali menjalankan `DemoDataSeeder` pada database yang bisa diakses publik.
