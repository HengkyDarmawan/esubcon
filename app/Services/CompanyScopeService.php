<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SubconRole;
use App\Exceptions\BusinessRuleException;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Model;
use Psr\Log\LoggerInterface;

/**
 * Satu-satunya penentu "data siapa yang boleh dilihat pengguna ini"
 * (AUDIT_AND_REFACTOR.md §4, §5 — temuan audit C-04).
 *
 * Jalur ini SUDAH memodelkan perusahaan induk lewat `subcons.main = 1`
 * (PT IRC INOAC INDONESIA). Service ini dibangun DI ATAS konsep itu, bukan
 * memperkenalkan tabel perusahaan yang paralel — §149 melarang mengarang
 * perilaku ketiga ketika model yang ada sudah menjawab pertanyaan yang sama.
 *
 * Dua masalah yang diperbaiki:
 *
 * 1. Keputusan akses diambil dari SESSION:
 *
 *        if (session()->get('main') == 0) { ... }
 *
 *    Session diisi sekali saat login dan tidak pernah diverifikasi ulang.
 *    Service ini membaca keanggotaan dari DATABASE, sehingga perubahan hak
 *    berlaku seketika dan nilai session tidak dapat dipakai untuk memperluas
 *    akses.
 *
 * 2. Penyaringan hanya diterapkan pada DAFTAR, tidak pada akses berbasis ID.
 *    `Transaction::view($id)`, `PdfController::poFg($id)`, dan sejenisnya
 *    mengambil dokumen apa pun yang ID-nya ditebak. §5 mewajibkan pemeriksaan
 *    di sisi server, bukan sekadar menyembunyikan tombol.
 *
 * Peran (§4):
 *   SUPER_ADMIN  administrasi sistem; melihat seluruh data.
 *   PRINCIPAL    pengguna operasional PT IRC; melihat seluruh data subcon.
 *   SUBCON / QC  hanya melihat data subcon-nya sendiri.
 *
 * **PRINCIPAL diturunkan dari perusahaannya, bukan dari `roles.role_type`.**
 * Selama ini ia dicari di sana dan tidak pernah ditemukan — tidak satu pun role
 * berjenis itu, sehingga hak yang diberikan kepadanya menggantung tanpa
 * pemilik selama tiga port berturut-turut.
 *
 * Kedudukan memang bukan milik role. Role menyatakan APA PEKERJAAN seseorang;
 * kedudukan menyatakan DI PIHAK MANA ia berdiri — dan penandanya sudah ada
 * sejak lama pada `subcons.main`. Seorang QC dapat berdiri di kedua pihak:
 * yang di pihak pemberi kerja memeriksa barang MASUK, yang di pihak penerima
 * memeriksa hasil pekerjaannya sendiri. Menyamakan keduanya lewat satu kolom
 * role akan menghapus perbedaan yang justru paling penting.
 *
 * Lihat `SubconRole`.
 *
 * Pengguna yang scope-nya tidak dapat ditentukan diperlakukan sebagai TIDAK
 * BERHAK — gagal tertutup, bukan gagal terbuka.
 */
final class CompanyScopeService
{
    public const ROLE_SUPER_ADMIN = 'SUPER_ADMIN';
    public const ROLE_PRINCIPAL   = 'PRINCIPAL';
    public const ROLE_SUBCON      = 'SUBCON';
    public const ROLE_QC          = 'QC';
    public const ROLE_GUEST       = 'GUEST';

    /** @var array{role_type: string, subcon_id: int|null, is_main: bool}|null */
    private ?array $resolved = null;

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    // ---------------------------------------------------------------- identitas

    public function userId(): ?int
    {
        $id = session()->get('user_id');

        return $id === null ? null : (int) $id;
    }

    public function roleType(): string
    {
        return $this->resolve()['role_type'];
    }

    public function subconId(): ?int
    {
        return $this->resolve()['subcon_id'];
    }

    /** Pengguna bernaung di perusahaan induk (`subcons.main = 1`). */
    public function isMainCompany(): bool
    {
        return $this->resolve()['is_main'];
    }

    // -------------------------------------------------------------------- peran

    public function isSuperAdmin(): bool
    {
        return $this->roleType() === self::ROLE_SUPER_ADMIN;
    }

    /**
     * Berdiri di pihak pemberi kerja (§4, §114).
     *
     * Diturunkan dari perusahaannya. `roles.role_type = 'PRINCIPAL'` tetap
     * dihormati bila memang ada — tetapi tidak lagi menjadi satu-satunya jalan,
     * karena selama ini tidak satu pun role berjenis itu dan haknya menggantung
     * tanpa pemilik.
     *
     * SUPER_ADMIN sengaja TIDAK otomatis menjadi pemberi kerja: ia mengurus
     * sistem, dan §4 memisahkan keduanya. Bahwa ia melihat seluruh data adalah
     * urusan `canSeeAllSubcons()`, bukan urusan kedudukan.
     */
    public function isPrincipal(): bool
    {
        return $this->roleType() === self::ROLE_PRINCIPAL
            || $this->subconRole() === SubconRole::PEMBERI_KERJA;
    }

    /**
     * Kedudukan perusahaan tempat pengguna ini bernaung (§3, §4).
     *
     * Mengembalikan `null` bila pengguna tidak bernaung di perusahaan mana pun —
     * berbeda dari "penerima kerja", dan dikatakan apa adanya (§149). Pengguna
     * seperti itu memang ada: `penjahit2` tidak terdaftar di subcon mana pun.
     */
    public function subconRole(): ?SubconRole
    {
        $resolved = $this->resolve();

        if ($resolved['subcon_id'] === null) {
            return null;
        }

        return $resolved['is_main'] ? SubconRole::PEMBERI_KERJA : SubconRole::PENERIMA_KERJA;
    }

    public function isSubcon(): bool
    {
        return in_array($this->roleType(), [self::ROLE_SUBCON, self::ROLE_QC], true);
    }

    /**
     * Berhak melihat lintas subcon.
     *
     * Selain SUPER_ADMIN dan PRINCIPAL, pengguna yang bernaung di perusahaan
     * induk juga berhak — itulah arti `subcons.main = 1` pada jalur ini, dan
     * perilaku yang sudah berlaku hari ini lewat `session('main')`.
     */
    public function canSeeAllSubcons(): bool
    {
        if (in_array($this->roleType(), [self::ROLE_SUPER_ADMIN, self::ROLE_PRINCIPAL], true)) {
            return true;
        }

        return $this->isMainCompany();
    }

    // -------------------------------------------------------------------- scope

    /**
     * Subcon yang boleh diakses.
     *
     * @return int[]|null null berarti "seluruh subcon"
     */
    public function accessibleSubconIds(): ?array
    {
        if ($this->canSeeAllSubcons()) {
            return null;
        }

        $subconId = $this->subconId();

        return $subconId === null ? [] : [$subconId];
    }

    public function allowsSubcon(int|string|null $subconId): bool
    {
        $allowed = $this->accessibleSubconIds();

        if ($allowed === null) {
            return true;
        }

        if ($allowed === [] || $subconId === null || $subconId === '') {
            return false;
        }

        return in_array((int) $subconId, $allowed, true);
    }

    /**
     * @throws BusinessRuleException
     */
    public function assertSubcon(int|string|null $subconId): void
    {
        if ($this->allowsSubcon($subconId)) {
            return;
        }

        $this->logger->warning('[CompanyScope] akses lintas subcon ditolak', [
            'user_id'          => $this->userId(),
            'role_type'        => $this->roleType(),
            'user_subcon_id'   => $this->subconId(),
            'target_subcon_id' => $subconId,
        ]);

        throw BusinessRuleException::ruleViolation(
            rule: 'Data tidak ditemukan atau Anda tidak memiliki akses.',
            context: ['target_subcon_id' => $subconId],
        );
    }

    /**
     * Tambahkan penyaringan subcon ke sebuah query.
     *
     * Untuk pengguna yang scope-nya tidak dapat ditentukan, query dipaksa
     * kosong alih-alih dibiarkan terbuka.
     *
     * @template T of Model|BaseBuilder
     * @param  T      $query
     * @param  string $column kolom subcon pada query tersebut
     * @return T
     */
    public function applySubconFilter(Model|BaseBuilder $query, string $column = 'subcon_id'): Model|BaseBuilder
    {
        $allowed = $this->accessibleSubconIds();

        if ($allowed === null) {
            return $query;
        }

        if ($allowed === []) {
            // Kondisi yang pasti tidak pernah terpenuhi.
            $query->where('1 = 0', null, false);

            return $query;
        }

        $query->whereIn($column, $allowed);

        return $query;
    }

    /**
     * Nilai `subcon_id` untuk record yang dibuat pengguna ini.
     * Untuk subcon selalu subcon-nya sendiri — tidak pernah diambil dari input.
     */
    public function defaultSubconId(): ?int
    {
        return $this->subconId();
    }

    /** Lupakan hasil resolve. Dipakai test setelah mengganti sesi. */
    public function forgetResolved(): void
    {
        $this->resolved = null;
    }

    // ------------------------------------------------------------------- privat

    /**
     * @return array{role_type: string, subcon_id: int|null, is_main: bool}
     */
    private function resolve(): array
    {
        if ($this->resolved !== null) {
            return $this->resolved;
        }

        $empty = ['role_type' => self::ROLE_GUEST, 'subcon_id' => null, 'is_main' => false];

        $userId = $this->userId();
        if ($userId === null) {
            return $this->resolved = $empty;
        }

        // Dibaca dari database, BUKAN dari session: nilai session diisi sekali
        // saat login dan tidak mencerminkan perubahan hak setelahnya.
        $row = $this->db->table('users u')
            ->select('r.role_type, su.subcon_id, s.main')
            ->join('roles r', 'r.id = u.role_id', 'left')
            ->join('subcon_users su', 'su.user_id = u.id', 'left')
            ->join('subcons s', 's.id = su.subcon_id', 'left')
            ->where('u.id', $userId)
            ->get()
            ->getResultArray();

        if ($row === []) {
            return $this->resolved = $empty;
        }

        // Pengguna yang terdaftar di lebih dari satu subcon tidak dapat
        // diselesaikan otomatis; diperlakukan sebagai tidak berhak sampai
        // diperbaiki manual (§149).
        if (count($row) > 1) {
            $this->logger->warning('[CompanyScope] pengguna terdaftar di lebih dari satu subcon', [
                'user_id' => $userId,
                'jumlah'  => count($row),
            ]);

            return $this->resolved = [
                'role_type' => $row[0]['role_type'] ?: self::ROLE_GUEST,
                'subcon_id' => null,
                'is_main'   => false,
            ];
        }

        return $this->resolved = [
            'role_type' => $row[0]['role_type'] ?: self::ROLE_GUEST,
            'subcon_id' => $row[0]['subcon_id'] !== null ? (int) $row[0]['subcon_id'] : null,
            'is_main'   => (int) ($row[0]['main'] ?? 0) === 1,
        ];
    }
}
