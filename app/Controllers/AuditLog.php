<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Enums\DocumentType;
use App\Support\ServiceFactory;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Layar jejak audit dan telusur dokumen
 * (AUDIT_AND_REFACTOR.md §4, §63, §65, §69, §92, §110).
 *
 * Keduanya sudah **tercatat lengkap** sejak port 12 dan 13:
 *
 *     audit_logs           before/after, alasan, pelaku, IP — semuanya ada
 *     document_references  rantai dokumen, dengan penelusur yang sudah jadi
 *
 * Yang tidak ada adalah pembacanya. `historyFor()` menuntut nomor dokumennya
 * diketahui lebih dulu, dan `trace()` hanya dipanggil dari satu layar schedule
 * serta satu perintah CLI. Pertanyaan yang paling sering diajukan karena itu
 * tidak dapat dijawab sama sekali: "siapa yang mengubah harga bulan lalu?",
 * "dokumen ini berasal dari mana?".
 *
 * Jejak yang tersimpan tetapi tidak dapat ditelusuri hanya memberi rasa aman —
 * dan §69 mencantumkan daftar perubahan yang wajib diaudit justru supaya daftar
 * itu dapat dibaca kembali.
 *
 * **Hanya untuk yang berhak melihat lintas perusahaan.** `audit_logs.subcon_id`
 * jarang terisi — sebagian besar pemanggil `record()` tidak menyebutkannya —
 * sehingga menyaring per perusahaan akan menyembunyikan hampir seluruh jejaknya
 * dari subcon, sekaligus membocorkan sisanya. §4 menempatkan "audit visibility"
 * pada SUPER_ADMIN, dan §5 menuntut gagal tertutup: sampai kolom itu terisi
 * andal, layar ini tidak dibuka bagi penerima kerja.
 */
final class AuditLog extends BaseController
{
    private const ROUTE_INDEX = 'audit_logs.index';

    /** Jejak audit yang dapat disaring (§69). */
    public function index(): string|RedirectResponse
    {
        if ($denied = $this->denyUnlessCrossCompany()) {
            return $denied;
        }

        $filters = [
            'action'        => $this->request->getGet('action'),
            'entity_type'   => $this->request->getGet('entity_type'),
            'document_code' => $this->request->getGet('document_code'),
            'user_id'       => $this->request->getGet('user_id'),
            'date_from'     => $this->request->getGet('date_from'),
            'date_to'       => $this->request->getGet('date_to'),
        ];

        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = 50;

        $audit  = ServiceFactory::auditService();
        $result = $audit->search($filters, $perPage, ($page - 1) * $perPage);

        return view('audit_logs/index', [
            'title'   => '- Jejak Audit',
            'rows'    => $result['rows'],
            'total'   => $result['total'],
            'page'    => $page,
            'perPage' => $perPage,
            'filters' => $filters,
            'options' => $audit->filterOptions(),
            'users'   => db_connect()->table('users')
                ->select('id, username')
                ->orderBy('username', 'ASC')
                ->get()->getResultArray(),
        ]);
    }

    /** Satu jejak, beserta potret sebelum dan sesudahnya (§69). */
    public function view(int $id): string|RedirectResponse
    {
        if ($denied = $this->denyUnlessCrossCompany()) {
            return $denied;
        }

        $entry = ServiceFactory::auditService()->find($id);

        if ($entry === null) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Jejak audit tidak ditemukan.');
        }

        return view('audit_logs/view', [
            'title' => '- Rincian Jejak Audit',
            'entry' => $entry,
        ]);
    }

    /**
     * Telusur rantai dokumen (§65).
     *
     * §65 memintanya sebagai layar tersendiri, terpisah dari panel rujukan
     * langsung yang sudah ada di dokumen (§92) — yang di sana sengaja dangkal
     * supaya dokumennya tidak tenggelam oleh seluruh rantainya.
     */
    public function trace(): string|RedirectResponse
    {
        if ($denied = $this->denyUnlessCrossCompany()) {
            return $denied;
        }

        $type = DocumentType::tryFrom((string) $this->request->getGet('type'));
        $id   = (int) ($this->request->getGet('id') ?? 0);

        return view('audit_logs/trace', [
            'title' => '- Telusur Dokumen',
            'types' => DocumentType::cases(),
            'type'  => $type,
            'id'    => $id,
            'trace' => $type !== null && $id > 0
                ? ServiceFactory::documentReferenceService()->trace($type, $id)
                : null,
        ]);
    }

    // ---------------------------------------------------------------- privat

    /**
     * §5: gagal tertutup.
     *
     * Pemeriksaannya di sini, bukan hanya lewat izin menu: `audit_logs`
     * memuat potret dokumen milik seluruh perusahaan, dan satu izin yang
     * terlanjur diberikan akan membuka semuanya sekaligus.
     */
    private function denyUnlessCrossCompany(): ?RedirectResponse
    {
        if ($this->scope()->canSeeAllSubcons()) {
            return null;
        }

        return redirect()->route('dashboard.index')
            ->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
    }
}
