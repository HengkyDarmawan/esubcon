<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Izin yang hanya berlaku dari sisi pemberi kerja
 * (AUDIT_AND_REFACTOR.md §4, §5, §45, §51, §57, §58, §114, §141).
 *
 * Port 29 memplot kedudukan ke `role_permissions` lewat migration: role yang
 * seluruh penggunanya bernaung di subcon utama menerima hak sisi pemberi kerja.
 * Itu menutup masalah "hak tanpa pemilik", tetapi meninggalkan satu lubang yang
 * baru terlihat setelahnya:
 *
 *     Pemberian itu SNAPSHOT.
 *
 * Migration berjalan sekali. Bila esok seorang pengguna dari subcon biasa
 * diberi role `admin_checkup2`, ia seketika memegang `material_requests.approve`
 * atas SELURUH subcon — dan tidak ada satu pun yang memeriksa ulang. Hak
 * menempel pada ROLE, sedangkan kedudukan menempel pada PERUSAHAAN, dan
 * keduanya dapat berpisah kapan saja.
 *
 * Karena itu kedudukan diperiksa pada SAAT DIPAKAI, bukan dibekukan saat
 * migration. Izin efektif seseorang menjadi:
 *
 *     hak role  ∩  sisi yang boleh menjalankannya
 *
 * Keduanya tetap diperlukan, dan tidak saling menggantikan: role menyatakan
 * "pekerja jenis ini boleh menyetujui" (§141), perusahaan menyatakan "dan hanya
 * dari pihak pemberi kerja" (§5).
 *
 * Daftar di bawah sengaja pendek. Yang dicantumkan hanyalah izin yang
 * spesifikasinya sendiri menetapkan pemiliknya — bukan tebakan tentang siapa
 * yang "sebaiknya" boleh (§149).
 */
class CompanyPermissions extends BaseConfig
{
    /**
     * Izin yang hanya berlaku bila pengguna berdiri di pihak pemberi kerja.
     *
     * @var list<string>
     */
    public array $principalOnly = [
        // §114: IRC menyetujui permintaan material dan menerapkan MOQ.
        // Penerima kerja yang menyetujui permintaannya sendiri membuat
        // persetujuan itu tidak berarti apa-apa.
        'material_requests.approve',

        // §45, §51: standar pemeriksaan ditetapkan pemberi kerja, karena hasil
        // kerja penerima dinilai olehnya — dan tahap akhir menentukan kapan FG
        // masuk persediaan.
        'quality_workflows.edit',

        // §56, §57, §58: penerimaan FG dan keputusan atas barang tolak. Yang
        // menilai barang masuk adalah pihak yang menerimanya, bukan pihak yang
        // mengerjakannya.
        'deliveryproducts.process',

        // §4, §12: menerbitkan PO material dan menetapkan harga Others Material
        // yang belum bertarif. Yang membayar menentukan nilainya — pelaksana
        // mencatat apa dan berapa banyak, bukan berapa harganya.
        //
        // Perannya sendiri sudah dibatasi: `penjahit` tidak memegang izin ini
        // sejak peta akses disusun. Yang ditambahkan di sini adalah lapis
        // kedua — kedudukan perusahaan diperiksa SAAT DIPAKAI, sehingga seorang
        // pengguna subcon yang esok diberi peran principal tidak seketika dapat
        // menetapkan harga bagi perusahaan lain.
        'transaction_material.approve',
    ];

    /**
     * Apakah izin ini hanya untuk pemberi kerja?
     */
    public function isPrincipalOnly(string $permission): bool
    {
        return in_array($permission, $this->principalOnly, true);
    }
}
