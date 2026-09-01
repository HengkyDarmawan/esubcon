<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Kedudukan sebuah perusahaan dalam hubungan subkontrak
 * (AUDIT_AND_REFACTOR.md §3, §4, §5, §114).
 *
 * Jalur ini sudah lama menandai perusahaan induk lewat `subcons.main = 1`, dan
 * seluruh penyaringan data berdiri di atasnya. Yang tidak pernah ada adalah
 * **namanya**: angka 1 dan 0 ditafsirkan ulang di setiap tempat yang membacanya,
 * dan tafsirnya tidak selalu sama.
 *
 * Padahal yang dibedakan angka itu adalah dua kedudukan yang sangat berbeda:
 *
 *     PEMBERI_KERJA   PT IRC — yang memesan, mengirim material, memeriksa dan
 *                     menerima barang jadi, serta menyetujui permintaan (§114)
 *     PENERIMA_KERJA  subcon biasa — yang menerima material, mengerjakan, lalu
 *                     mengirimkan hasilnya
 *
 * §4 menyebut kedudukan pertama "PRINCIPAL". Selama ini ia dicari pada
 * `roles.role_type`, dan **tidak pernah ditemukan** — tidak satu pun role
 * berjenis itu, sehingga hak yang diberikan kepadanya menggantung tanpa
 * pemilik. Kedudukan memang bukan milik role: role menyatakan APA PEKERJAAN
 * seseorang, sedangkan kedudukan menyatakan DI PIHAK MANA ia berdiri. Seorang
 * QC dapat berdiri di kedua pihak, dan artinya berbeda sama sekali.
 *
 * Karena itu kedudukan **diturunkan dari perusahaannya**, bukan disimpan
 * terpisah — pola yang sama dengan §70/§71: keadaan yang dapat dihitung tidak
 * disimpan sebagai kolom kedua yang dapat menyimpang.
 */
enum SubconRole: string
{
    /** Perusahaan induk — yang memberi pekerjaan (`subcons.main = 1`). */
    case PEMBERI_KERJA = 'PEMBERI_KERJA';

    /** Subcon biasa — yang menerima dan mengerjakan pekerjaan. */
    case PENERIMA_KERJA = 'PENERIMA_KERJA';

    /**
     * Kedudukan menurut penanda `subcons.main`.
     *
     * `main` bertipe INTEGER pada skema ini, bukan boolean — konvensi yang sudah
     * dipakai `SubconModel::getMain()` dan tidak diubah di sini.
     */
    public static function fromMainFlag(mixed $main): self
    {
        return (int) ($main ?? 0) === 1 ? self::PEMBERI_KERJA : self::PENERIMA_KERJA;
    }

    /**
     * Apakah kedudukan ini yang §4 sebut "PRINCIPAL"?
     *
     * Pemberi kerja melihat seluruh subcon, menyetujui permintaan material
     * (§114), dan menetapkan standar pemeriksaan — karena pekerjaannya memang
     * dinilai olehnya.
     */
    public function isPrincipal(): bool
    {
        return $this === self::PEMBERI_KERJA;
    }

    public function label(): string
    {
        return match ($this) {
            self::PEMBERI_KERJA  => 'Pemberi Kerja',
            self::PENERIMA_KERJA => 'Penerima Kerja',
        };
    }

    /** Keterangan singkat untuk layar, supaya artinya tidak perlu ditebak. */
    public function description(): string
    {
        return match ($this) {
            self::PEMBERI_KERJA => 'Memesan, mengirim material, memeriksa dan menerima barang jadi',
            self::PENERIMA_KERJA => 'Menerima material, mengerjakan, lalu mengirimkan hasilnya',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PEMBERI_KERJA  => 'badge-warning',
            self::PENERIMA_KERJA => 'badge-secondary',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
