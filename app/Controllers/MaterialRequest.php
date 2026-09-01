<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Enums\MaterialRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Layar permintaan material (AUDIT_AND_REFACTOR.md §113, §114).
 *
 * Port 13 membangun modelnya; tanpa layar, modul itu tidak dapat dipakai siapa
 * pun. Dua layar yang diminta dokumen:
 *
 *   §113  subcon menyusun permintaan — melihat kebutuhan, stok, reservasi, dan
 *         barang dalam perjalanan, lalu meminta;
 *   §114  IRC menyetujui, dengan kolom "Diminta vs Disetujui" yang terlihat
 *         jelas, dan MOQ yang tidak menghapus permintaan aslinya (§33).
 *
 * Seluruh aturan bisnisnya ada di `MaterialRequestService`; controller ini
 * hanya menangani request, otorisasi, validasi, lalu meneruskannya (§2.2).
 */
final class MaterialRequest extends BaseController
{
    private const ROUTE_INDEX = 'material_requests.index';

    /** Daftar permintaan, dibatasi scope perusahaan (§5). */
    public function index(): string
    {
        $builder = db_connect()->table('material_requests r')
            ->select('r.*, s.name AS subcon_name,
                      (SELECT COUNT(*) FROM material_request_items i WHERE i.material_request_id = r.id) AS item_count')
            ->join('subcons s', 's.id = r.subcon_id', 'left');

        // §5: subcon hanya melihat miliknya sendiri, ditegakkan di server.
        if (! $this->scope()->canSeeAllSubcons()) {
            $builder = $builder->where('r.subcon_id', $this->scope()->subconId());
        }

        return view('material_requests/index', [
            'title'    => '- Permintaan Material',
            'requests' => $builder->orderBy('r.id', 'DESC')->get()->getResultArray(),
        ]);
    }

    /**
     * Rincian satu permintaan — inilah layar §114 bagi IRC.
     */
    public function view(int $id): RedirectResponse|string
    {
        try {
            $request = ServiceFactory::materialRequestService()->detail($id);
        } catch (BusinessRuleException $e) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', $e->getMessage());
        }

        if ($denied = $this->denyUnlessSubcon($request['subcon_id'], self::ROUTE_INDEX)) {
            return $denied;
        }

        $status = MaterialRequestStatus::from((string) $request['status']);

        return view('material_requests/view', [
            'title'      => '- Permintaan Material',
            'request'    => $request,
            'status'     => $status,
            // §114: hanya yang berhak menyetujui yang melihat kolom persetujuan.
            'canApprove' => user_permission('material_requests.approve')
                            && $status->canTransitionTo(MaterialRequestStatus::APPROVED),
            'canSubmit'  => user_permission('material_requests.edit')
                            && $status->canTransitionTo(MaterialRequestStatus::SUBMITTED),
        ]);
    }

    /**
     * Formulir §113 — dengan kelima angka §22 sebagai dasar keputusan.
     */
    public function create(): RedirectResponse|string
    {
        $subconId = $this->requestingSubconId();

        if ($subconId === null) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Akun Anda belum terhubung ke sebuah perusahaan, sehingga tidak dapat membuat permintaan.');
        }

        return view('material_requests/create', [
            'title'     => '- Permintaan Material Baru',
            'subconId'  => $subconId,
            // §28: subcon memutuskan setelah melihat kebutuhan, stok, reservasi,
            // dan barang dalam perjalanan — kelima angka §22.
            'materials' => ServiceFactory::inventoryAvailabilityService()->overviewForSubcon($subconId),
        ]);
    }

    public function store(): RedirectResponse
    {
        $subconId = $this->requestingSubconId();

        if ($subconId === null) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Akun Anda belum terhubung ke sebuah perusahaan.');
        }

        $items = $this->collectItems();

        if ($items === []) {
            return redirect()->back()->withInput()
                ->with('error', 'Isi kuantitas untuk sedikitnya satu material.');
        }

        try {
            $id = ServiceFactory::materialRequestService()->create(
                subconId: $subconId,
                items: $items,
                note: $this->request->getPost('note') ?: null,
                neededDate: $this->request->getPost('needed_date') ?: null,
                actorId: $this->actorId(),
            );
        } catch (BusinessRuleException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(route_to('material_requests.view', $id))
            ->with('success', 'Permintaan material dibuat sebagai draft.');
    }

    /** Serahkan ke IRC (§70). */
    public function submit(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwns($id)) {
            return $denied;
        }

        try {
            ServiceFactory::materialRequestService()->submit($id, $this->actorId());
        } catch (BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Permintaan diserahkan ke PT IRC.');
    }

    /**
     * Persetujuan IRC, termasuk penyesuaian MOQ (§114, §33).
     */
    public function approve(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwns($id)) {
            return $denied;
        }

        $quantities = $this->request->getPost('approved_qty') ?? [];
        $reasons    = $this->request->getPost('adjustment_reason') ?? [];

        $approvals = [];

        foreach ($quantities as $itemId => $qty) {
            if ($qty === null || $qty === '') {
                continue;
            }

            $approvals[(int) $itemId] = [
                'qty'    => $qty,
                'reason' => ($reasons[$itemId] ?? '') !== '' ? $reasons[$itemId] : null,
            ];
        }

        try {
            ServiceFactory::materialRequestService()->approve(
                requestId: $id,
                approvals: $approvals,
                approvalNote: $this->request->getPost('approval_note') ?: null,
                actorId: $this->actorId(),
            );
        } catch (BusinessRuleException $e) {
            // §107: sampaikan kegagalan bisnisnya — mis. selisih MOQ tanpa alasan.
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Permintaan material disetujui.');
    }

    // ---------------------------------------------------------------- privat

    /**
     * Baris yang benar-benar diisi pengguna.
     *
     * @return list<array<string, mixed>>
     */
    private function collectItems(): array
    {
        $requested   = $this->request->getPost('requested_qty') ?? [];
        $recommended = $this->request->getPost('recommended_qty') ?? [];
        $notes       = $this->request->getPost('item_note') ?? [];

        $items = [];

        foreach ($requested as $materialId => $qty) {
            if ($qty === null || $qty === '' || (float) $qty <= 0) {
                continue;
            }

            $items[] = [
                'material_id'     => (int) $materialId,
                'requested_qty'   => $qty,
                'recommended_qty' => ($recommended[$materialId] ?? '') !== '' ? $recommended[$materialId] : null,
                'note'            => ($notes[$materialId] ?? '') !== '' ? $notes[$materialId] : null,
            ];
        }

        return $items;
    }

    /** Perusahaan yang mengajukan permintaan (§5). */
    private function requestingSubconId(): ?int
    {
        $subconId = $this->scope()->subconId();

        return $subconId === null ? null : (int) $subconId;
    }

    private function denyUnlessOwns(int $id): ?RedirectResponse
    {
        $row = db_connect()->table('material_requests')
            ->select('subcon_id')
            ->where('id', $id)
            ->get()->getFirstRow('array');

        // Pesan yang sama untuk "tidak ada" dan "bukan milik Anda", supaya
        // keberadaan dokumen subcon lain tidak dapat diintip lewat ID (C-04).
        if ($row === null) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
        }

        return $this->denyUnlessSubcon($row['subcon_id'], self::ROUTE_INDEX);
    }

    private function actorId(): ?int
    {
        $id = session()->get('user_id');

        return $id === null ? null : (int) $id;
    }
}
