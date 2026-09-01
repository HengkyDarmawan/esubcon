<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Daur hidup schedule (AUDIT_AND_REFACTOR.md §19, §70).
 *
 * §19 meminta satu daur hidup yang jelas untuk schedule. Yang ada sekarang
 * adalah TUJUH kolom status terpisah:
 *
 *     status_po  status_sj  status_production  status_fg
 *     status_bill  status_cancel  status_accept_item
 *
 * Ketujuhnya ternyata BUKAN satu state machine yang pecah, melainkan tujuh
 * penanda FASE yang berbeda — masing-masing menjawab pertanyaannya sendiri.
 * Menggantinya dengan satu kolom berarti membuang informasi.
 *
 * Karena itu daur hidup ini DITURUNKAN, bukan disimpan. §70 menyebutkannya
 * langsung:
 *
 *   > Jangan menduplikasi status turunan bila ia dapat dihitung dengan aman.
 *
 * Kolom kedelapan yang disimpan akan menjadi hal berikutnya yang menyimpang
 * dari kenyataan — persis masalah yang ditutup pada C-08 dan C-02.
 */
enum ScheduleLifecycle: string
{
    /** Belum dilepas: belum ada kebutuhan material yang dihitung (§19). */
    case DRAFT = 'DRAFT';

    /** Sudah dilepas — BOM sudah diuraikan, kebutuhan material aktif (§19, §21). */
    case RELEASED = 'RELEASED';

    /**
     * Sudah dilepas lalu dikoreksi, dan pekerjaannya belum bergerak (§19).
     *
     * Sengaja LEBIH SEMPIT daripada "pernah direvisi": begitu produksi berjalan
     * atau FG mulai diterima, keadaan operasionalnya yang lebih menentukan, dan
     * riwayat revisinya tetap terbaca di panelnya sendiri. Label tunggal hanya
     * dapat mengatakan satu hal; yang dipilih adalah yang paling menentukan
     * tindakan berikutnya.
     */
    case REVISED = 'REVISED';

    /** Produksi atau pemenuhan sudah berjalan (§19). */
    case IN_PROGRESS = 'IN_PROGRESS';

    /** Terpenuhi menurut penerimaan yang DITERIMA BAIK oleh IRC (§19, §56). */
    case COMPLETED = 'COMPLETED';

    /** Kesalahan administratif — hanya bila tidak ada transaksi hilir yang berarti (§19). */
    case VOID = 'VOID';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT       => 'Draft',
            self::RELEASED    => 'Dilepas',
            self::REVISED     => 'Direvisi',
            self::IN_PROGRESS => 'Berjalan',
            self::COMPLETED   => 'Selesai',
            self::VOID        => 'Dibatalkan',
        };
    }

    /** Warna lencana untuk layar. */
    public function badgeClass(): string
    {
        return match ($this) {
            self::DRAFT       => 'badge-secondary',
            self::RELEASED    => 'badge-info',
            self::REVISED     => 'badge-primary',
            self::IN_PROGRESS => 'badge-warning',
            self::COMPLETED   => 'badge-success',
            self::VOID        => 'badge-dark',
        };
    }

    /** Apakah schedule ini masih menuntut pekerjaan? */
    public function isOpen(): bool
    {
        return $this !== self::COMPLETED && $this !== self::VOID;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
