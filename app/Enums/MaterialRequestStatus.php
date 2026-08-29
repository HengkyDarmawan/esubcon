<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Daur hidup permintaan material (AUDIT_AND_REFACTOR.md §70, §105).
 *
 * §70 mencontohkan lima keadaan, dan masing-masing menandai perpindahan
 * tanggung jawab — bukan sekadar label:
 *
 *     DRAFT           masih milik subcon, belum diminta
 *     SUBMITTED       sudah diserahkan, menunggu IRC
 *     APPROVED        IRC menyetujui, qty-nya boleh berbeda karena MOQ (§33)
 *     CONVERTED_TO_PO PO material sudah terbit darinya
 *     CLOSED          selesai, tidak ada tindakan lagi
 */
enum MaterialRequestStatus: string
{
    case DRAFT            = 'DRAFT';
    case SUBMITTED        = 'SUBMITTED';
    case APPROVED         = 'APPROVED';
    case CONVERTED_TO_PO  = 'CONVERTED_TO_PO';
    case CLOSED           = 'CLOSED';

    /**
     * Perpindahan keadaan yang sah.
     *
     * Dinyatakan sebagai data supaya "boleh pindah ke mana" punya satu tempat
     * untuk dijawab, bukan tersebar sebagai `if` di controller (§70, §105).
     *
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::DRAFT            => [self::SUBMITTED, self::CLOSED],
            self::SUBMITTED        => [self::APPROVED, self::DRAFT, self::CLOSED],
            self::APPROVED         => [self::CONVERTED_TO_PO, self::CLOSED],
            self::CONVERTED_TO_PO  => [self::CLOSED],
            self::CLOSED           => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    /** Sudah diserahkan ke IRC — subcon tidak lagi boleh mengubah isinya (§66). */
    public function isLockedForSubcon(): bool
    {
        return $this !== self::DRAFT;
    }

    public function label(): string
    {
        return match ($this) {
            self::DRAFT           => 'Draft',
            self::SUBMITTED       => 'Menunggu Persetujuan',
            self::APPROVED        => 'Disetujui',
            self::CONVERTED_TO_PO => 'Sudah Jadi PO',
            self::CLOSED          => 'Ditutup',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
