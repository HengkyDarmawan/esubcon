<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Enums\DocumentType;
use App\Exceptions\BusinessRuleException;
use App\Support\ServiceFactory;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Pengeluaran dan pengembalian material produksi
 * (AUDIT_AND_REFACTOR.md §42, §43, §44, §80, §117).
 *
 * Port 14 membangun `MaterialIssueService` lengkap dengan penjagaannya. Yang
 * belum sejak itu: **tidak ada satu layar pun yang memakainya**. Satu-satunya
 * pemanggil adalah `Checkup::create()`, yang membuat dokumen pengeluaran
 * otomatis dari BOM dengan `issued_qty` disamakan dengan usulannya.
 *
 * Akibatnya dua hal, dan keduanya persis yang §42 dan §44 larang:
 *
 * **1. Konsumsi tercatat sebagai RENCANA, bukan kejadian.** Selama
 * `issued_qty` selalu sama dengan `recommended_qty`, selisihnya selalu nol —
 * dan analisis pemakaian material (§44, §93) tidak pernah punya bahan. §42
 * meminta operator mengonfirmasi jumlah yang benar-benar dikeluarkan; §117
 * meminta layarnya.
 *
 * **2. Sisa material tidak dapat dikembalikan.** `returnMaterial()` tidak
 * pernah dipanggil dari mana pun, sehingga §43 — pengembalian sisa sebagai
 * dokumen tersendiri — belum berlaku sama sekali. Material yang keluar berlebih
 * tidak punya jalan pulang, dan stoknya kurang selamanya.
 *
 * Seluruh akibat pada stok tetap ada di service (§2.2); di sini hanya
 * penerjemahan permintaan HTTP dan penjagaan lingkup perusahaan (§5).
 */
final class MaterialIssue extends BaseController
{
    private const ROUTE_INDEX = 'material_issues.index';

    /** Daftar pengeluaran material. */
    public function index(): string
    {
        $db      = db_connect();
        $builder = $db->table('material_issues mi')
            ->select('mi.id, mi.code, mi.issue_date, mi.note, mi.checkup_id,
                      s.name AS subcon_name, t.code AS transaction_code')
            ->join('subcons s', 's.id = mi.subcon_id', 'left')
            ->join('transactions t', 't.id = mi.transaction_id', 'left');

        // §5: subcon hanya melihat dokumennya sendiri. Disaring di query, bukan
        // di layar — penyaringan di layar tidak pernah cukup.
        if (! $this->scope()->canSeeAllSubcons()) {
            $builder = $builder->where('mi.subcon_id', (int) $this->scope()->subconId());
        }

        $mineOnly = $this->scope()->canSeeAllSubcons() ? null : (int) $this->scope()->subconId();

        return view('material_issues/index', [
            'title'    => '- Pengeluaran Material',
            'issues'   => $builder->orderBy('mi.id', 'DESC')->get()->getResultArray(),

            // §117: dokumen otomatis memuat angka RENCANA. Tanpa daftar ini ia
            // mengendap tanpa pernah diperiksa, dan angkanya terbaca sebagai
            // kejadian padahal ia rencana.
            'awaiting' => ServiceFactory::materialIssueService()->awaitingConfirmation($mineOnly),
        ]);
    }

    /**
     * Layar pencatatan pengeluaran (§117).
     *
     * Yang ditampilkan adalah USULAN dari BOM beserta stok yang benar-benar ada,
     * lalu operator mengisi jumlah yang dikeluarkan. Menyamakan keduanya di muka
     * — seperti yang dilakukan pemotongan otomatis — membuat selisihnya tidak
     * pernah lahir.
     */
    public function create(): string
    {
        $subconId     = (int) ($this->request->getGet('subcon_id') ?? 0);
        $productId    = (int) ($this->request->getGet('main_product_id') ?? 0);
        $productionQty = $this->request->getGet('production_qty');

        if (! $this->scope()->canSeeAllSubcons()) {
            $subconId = (int) $this->scope()->subconId();
        }

        $recommendation = [];

        if ($subconId > 0 && $productId > 0 && $productionQty !== null && $productionQty !== '') {
            $recommendation = ServiceFactory::materialIssueService()->recommend(
                subconId: $subconId,
                mainProductId: $productId,
                productionQty: $productionQty,
            );
        }

        $db = db_connect();

        return view('material_issues/create', [
            'title'          => '- Catat Pengeluaran Material',
            'subconId'       => $subconId,
            'productId'      => $productId,
            'productionQty'  => $productionQty,
            'recommendation' => $recommendation,
            'subcons'        => $this->scope()->canSeeAllSubcons()
                ? $db->table('subcons')->select('id, name')->orderBy('name')->get()->getResultArray()
                : [],
            'products'       => $db->table('main_products')
                ->select('id, code, name')
                ->where('category', 'FG')
                ->orderBy('code')
                ->get()->getResultArray(),
            'transactions'   => $db->table('transactions')
                ->select('id, code, name_sj')
                ->orderBy('id', 'DESC')
                ->get(200)->getResultArray(),
        ]);
    }

    /** Simpan pengeluaran yang sebenarnya terjadi (§42). */
    public function store(): RedirectResponse
    {
        $subconId = (int) $this->request->getPost('subcon_id');

        if ($denied = $this->denyUnlessSubcon($subconId, self::ROUTE_INDEX)) {
            return $denied;
        }

        $items = $this->parseIssueItems();

        if ($items === []) {
            return redirect()->back()->withInput()
                ->with('error', 'Tidak ada material yang dikeluarkan; isi jumlahnya terlebih dahulu.');
        }

        try {
            $issueId = ServiceFactory::materialIssueService()->issue(
                subconId: $subconId,
                items: $items,
                checkupId: (int) $this->request->getPost('checkup_id') ?: null,
                transactionId: (int) $this->request->getPost('transaction_id') ?: null,
                note: $this->request->getPost('note') ?: null,
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );
        } catch (BusinessRuleException $e) {
            // §107: sampaikan kegagalan bisnisnya — mis. stok tidak cukup, atau
            // produksi ini sudah dipotong otomatis sehingga akan terpotong dua kali.
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('dashboard/material-issues/' . $issueId))
            ->with('success', 'Pengeluaran material tercatat.');
    }

    /** Rincian satu pengeluaran beserta selisih dan konsumsinya (§44). */
    public function view(int $id): string|RedirectResponse
    {
        $issue = db_connect()->table('material_issues mi')
            ->select('mi.*, s.name AS subcon_name, t.code AS transaction_code')
            ->join('subcons s', 's.id = mi.subcon_id', 'left')
            ->join('transactions t', 't.id = mi.transaction_id', 'left')
            ->where('mi.id', $id)
            ->get()->getFirstRow('array');

        if ($issue === null) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($denied = $this->denyUnlessSubcon((int) $issue['subcon_id'], self::ROUTE_INDEX)) {
            return $denied;
        }

        return view('material_issues/view', [
            'title'       => '- Rincian Pengeluaran Material',
            'issue'       => $issue,
            'consumption' => ServiceFactory::materialIssueService()->consumptionOf($id),
            'returns'     => ServiceFactory::documentReferenceService()->targetsOf(DocumentType::MATERIAL_ISSUE, $id),
        ]);
    }

    /**
     * Operator menyatakan angka yang tercatat memang yang keluar (§42, §117).
     *
     * Konfirmasi tidak mengubah angkanya. Bila yang keluar ternyata berbeda,
     * koreksinya berupa dokumen tersendiri — dan layar rinciannya menyediakan
     * keduanya.
     */
    public function confirm(int $id): RedirectResponse
    {
        $issue = db_connect()->table('material_issues')->where('id', $id)->get()->getFirstRow('array');

        if ($issue === null) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($denied = $this->denyUnlessSubcon((int) $issue['subcon_id'], self::ROUTE_INDEX)) {
            return $denied;
        }

        try {
            ServiceFactory::materialIssueService()->confirmIssue(
                issueId: $id,
                note: $this->request->getPost('note') ?: null,
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );
        } catch (BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('dashboard/material-issues/' . $id))
            ->with('success', 'Pengeluaran dikonfirmasi.');
    }

    /**
     * Catat pengembalian sisa material (§43).
     *
     * Dokumen tersendiri, BUKAN penyuntingan kuantitas pengeluaran — §43
     * melarangnya secara khusus, karena menyuntingnya menghapus fakta bahwa
     * material itu sempat keluar.
     */
    public function storeReturn(int $id): RedirectResponse
    {
        $issue = db_connect()->table('material_issues')->where('id', $id)->get()->getFirstRow('array');

        if ($issue === null) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Data tidak ditemukan atau Anda tidak memiliki akses.');
        }

        if ($denied = $this->denyUnlessSubcon((int) $issue['subcon_id'], self::ROUTE_INDEX)) {
            return $denied;
        }

        $items = [];

        foreach ((array) ($this->request->getPost('returned_qty') ?? []) as $materialId => $qty) {
            if ($qty === '' || $qty === null || (float) $qty <= 0) {
                continue;
            }

            $items[] = [
                'material_id'  => (int) $materialId,
                'returned_qty' => $qty,
                'note'         => $this->request->getPost('return_note')[$materialId] ?? null,
            ];
        }

        if ($items === []) {
            return redirect()->back()->with('error', 'Tidak ada material yang dikembalikan.');
        }

        try {
            ServiceFactory::materialIssueService()->returnMaterial(
                issueId: $id,
                items: $items,
                note: $this->request->getPost('note') ?: null,
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );
        } catch (BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to(base_url('dashboard/material-issues/' . $id))
            ->with('success', 'Pengembalian material tercatat; stok bertambah kembali.');
    }

    // ---------------------------------------------------------------- privat

    /**
     * Baris pengeluaran dari isian layar.
     *
     * Usulan BOM ikut disimpan berdampingan dengan jumlah sebenarnya — itulah
     * yang membuat selisihnya dapat dibaca kelak (§44). Menyimpan salah satunya
     * saja membuat pertanyaan "kenapa pemakaiannya berbeda dari rencana?" tidak
     * dapat dijawab oleh data.
     *
     * @return list<array<string, mixed>>
     */
    private function parseIssueItems(): array
    {
        $issued      = (array) ($this->request->getPost('issued_qty') ?? []);
        $recommended = (array) ($this->request->getPost('recommended_qty') ?? []);
        $reasons     = (array) ($this->request->getPost('variance_reason') ?? []);

        $items = [];

        foreach ($issued as $materialId => $qty) {
            if ($qty === '' || $qty === null || (float) $qty <= 0) {
                continue;
            }

            $items[] = [
                'material_id'     => (int) $materialId,
                'issued_qty'      => $qty,
                'recommended_qty' => $recommended[$materialId] ?? null,
                'variance_reason' => ($reasons[$materialId] ?? '') !== '' ? $reasons[$materialId] : null,
            ];
        }

        return $items;
    }
}
