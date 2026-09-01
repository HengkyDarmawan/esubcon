<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Enums\FgRejectionDisposition;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Keputusan atas barang jadi yang ditolak (AUDIT_AND_REFACTOR.md §58, §120).
 *
 * §58 meminta barang tolak masuk karantina lebih dulu, lalu nasibnya
 * ditentukan **secara sadar**. Port 15 membangun karantinanya dan port 17
 * membuat isinya terlihat; tanpa layar ini keputusannya tidak dapat diambil
 * siapa pun, sehingga barangnya akan mengendap selamanya.
 *
 * Dari kelima disposisi, hanya `ACCEPT_WITH_DEVIATION` yang menambah stok FG
 * IRC — dan itu pun sebagai keputusan yang tercatat, bukan diam-diam. Aturan
 * itu ditegakkan di `FgReceiptService`, bukan di sini (§2.2).
 */
final class FgRejection extends BaseController
{
    private const ROUTE_INDEX = 'fg_rejections.index';

    /** Daftar barang tolak yang menunggu keputusan (§58, §120). */
    public function index(): string
    {
        $receipts    = ServiceFactory::fgReceiptService();
        $quarantined = $receipts->quarantined();

        // §58: keputusan "dikembalikan ke subcon" belum memindahkan barangnya.
        // Tanpa daftar ini keputusan itu berhenti sebagai niat — barangnya
        // keluar dari layar karantina, tidak pernah masuk retur, dan mengendap.
        $awaitingReturn = $receipts->awaitingReturn();

        // §5: subcon hanya melihat miliknya sendiri. Penyaringan dilakukan di
        // sini karena kedua daftar menyaring per transaksi, bukan per
        // perusahaan — dan menyaring di layar saja tidak pernah cukup.
        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = (int) $this->scope()->subconId();
            $mine     = fn (array $row): bool => $this->subconOfTransaction((int) $row['transaction_id']) === $subconId;

            $quarantined    = array_values(array_filter($quarantined, $mine));
            $awaitingReturn = array_values(array_filter($awaitingReturn, $mine));
        }

        return view('fg_rejections/index', [
            'title'          => '- Barang Jadi Ditolak',
            'quarantined'    => $quarantined,
            'awaitingReturn' => $awaitingReturn,
            'dispositions'   => array_values(array_filter(
                FgRejectionDisposition::cases(),
                static fn (FgRejectionDisposition $d): bool => $d !== FgRejectionDisposition::QUARANTINE,
            )),
        ]);
    }

    /**
     * Ambil keputusan atas satu barang tolak (§58).
     */
    public function decide(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsRejection($id)) {
            return $denied;
        }

        $choice = (string) $this->request->getPost('disposition');
        $option = FgRejectionDisposition::tryFrom($choice);

        if ($option === null) {
            return redirect()->back()->with('error', 'Pilihan keputusan tidak dikenali.');
        }

        try {
            ServiceFactory::fgReceiptService()->decideDisposition(
                rejectionId: $id,
                disposition: $option,
                reason: $this->request->getPost('reason') ?: null,
                actorId: $this->actorId(),
            );
        } catch (BusinessRuleException $e) {
            // §107: sampaikan kegagalan bisnisnya — mis. keputusan sudah
            // diambil dan perubahannya memerlukan revisi (§66).
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with(
            'success',
            sprintf('Keputusan tercatat: %s.', $option->label()),
        );
    }

    // ---------------------------------------------------------------- privat

    private function denyUnlessOwnsRejection(int $rejectionId): ?RedirectResponse
    {
        $row = db_connect()->table('fg_rejections r')
            ->select('dpd.transaction_id')
            ->join('delivery_product_details dpd', 'dpd.id = r.delivery_product_detail_id')
            ->where('r.id', $rejectionId)
            ->get()->getFirstRow('array');

        // Pesan yang sama untuk "tidak ada" dan "bukan milik Anda" (C-04).
        if ($row === null) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
        }

        return $this->denyUnlessSubcon(
            $this->subconOfTransaction((int) $row['transaction_id']),
            self::ROUTE_INDEX,
        );
    }

    private function subconOfTransaction(int $transactionId): ?int
    {
        $row = db_connect()->table('transactions')
            ->select('subcon_id')
            ->where('id', $transactionId)
            ->get()->getFirstRow('array');

        return isset($row['subcon_id']) ? (int) $row['subcon_id'] : null;
    }

    private function actorId(): ?int
    {
        $id = session()->get('user_id');

        return $id === null ? null : (int) $id;
    }
}
