<?php

declare(strict_types=1);

namespace App\Controllers;

use App\DTO\ExcelImportPayload;
use App\Enums\ImportMode;
use App\Support\FlashResponder;
use App\Support\ServiceFactory;
use App\Validation\TransactionRules;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Transaction extends BaseController
{
    private const ROUTE_INDEX        = 'dashboard.transactions';
    private const SESSION_IMPORT_KEY = 'import_data';

    /** GET /transaction — paginated list, optional search + date range. */
    public function index(): string
    {
        $perPage     = TransactionRules::clampPerPage($this->request->getGet('per_page'));
        $search      = $this->request->getGet('search');
        $dateFrom    = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo      = $this->request->getGet('date_to')   ?: date('Y-m-t');
        $subconId    = ! $this->scope()->canSeeAllSubcons() ? (int) $this->scope()->subconId() : null;
        $showDeleted = $this->request->getGet('show_deleted') == '1';

        $page  = ServiceFactory::transactionRepository()
            ->paginate($perPage, $search, $dateFrom, $dateTo, $subconId, flag: null, withDeleted: $showDeleted);
        $stats = ServiceFactory::transactionRepository()->statistics($dateFrom, $dateTo);

        return view('transactions/index', [
            'transactions' => $page['rows'],
            'pager'        => $page['pager'],
            'stats'        => $stats,
            'search'       => $search,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'showDeleted'  => $showDeleted,
        ]);
    }

    /** GET /transaction/reports — finished transactions only. */
    public function reports(): string
    {
        $perPage  = TransactionRules::clampPerPage($this->request->getGet('per_page'));
        $search   = $this->request->getGet('search');
        $subconId = ! $this->scope()->canSeeAllSubcons() ? (int) $this->scope()->subconId() : null;

        $page = ServiceFactory::transactionRepository()
            ->paginateFinished($perPage, $search, $subconId);

        return view('transactions/reports', [
            'transactions' => $page['rows'],
            'pager'        => $page['pager'],
            'search'       => $search,
        ]);
    }

    /** GET JSON — confirmed deliveries for the given transaction. */
    public function getDeliveries(int $transactionId): ResponseInterface
    {

        // §5: id datang dari permintaan; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyJsonUnlessOwns('transaction', $transactionId)) {
            return $denied;
        }
        $result = ServiceFactory::deliveryQueryService()->listConfirmedDeliveries($transactionId);
        return $this->response->setJSON(FlashResponder::json($result));
    }

    /** GET JSON — invoice payload for a confirmed delivery. */
    public function getDeliveryInvoice(int $deliveryId): ResponseInterface
    {

        // §5: id datang dari permintaan; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyJsonUnlessOwns('delivery_product', $deliveryId)) {
            return $denied;
        }
        $result = ServiceFactory::deliveryQueryService()->buildDeliveryInvoice($deliveryId);
        return $this->response->setJSON(FlashResponder::json($result));
    }

    /** POST /transaction/import — upload Excel, parse, persist to session, render preview. */
    public function import(): RedirectResponse|string
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        try {
            $service = ServiceFactory::excelImportService();
            $service->validateUpload($this->request->getFile('excel_file'));
            $payload = $service->parseUpload($this->request->getFile('excel_file'), ImportMode::MAIN_PRODUCT);

            // A2 — subcon not found: payload->message is set and details are empty
            if (! $payload->hasDetails()) {
                $errorMsg = $payload->message ?? 'No valid data found in the Excel file';
                return redirect()->back()->with('error', $errorMsg);
            }

            // B4 — header date wajib terbaca
            if (empty($payload->header->date)) {
                return redirect()->back()->with('error', 'Tanggal pada file Excel tidak terbaca. Pastikan format tanggal sudah benar (contoh: 01 Januari 2025).');
            }

            // header code wajib terbaca sebelum cek duplikat
            if (empty($payload->header->code)) {
                return redirect()->back()->with('error', 'Kode transaksi pada file Excel tidak terbaca. Pastikan baris header sudah benar (contoh: No : IRC/001/2025/...).');
            }

            // A1 — kode transaksi tidak boleh duplikat
            if (ServiceFactory::transactionRepository()->existsByCode($payload->header->code)) {
                return redirect()->back()->with('error', 'Transaksi dengan kode <strong>' . esc($payload->header->code) . '</strong> sudah ada di sistem. Periksa apakah file ini sudah pernah diimport.');
            }

            // Kumpulkan semua error bisnis sekaligus (D1) agar user tidak perlu upload berulang
            $errors = [];

            foreach ($payload->missingProducts() as $row) {
                $errors[] = 'Product <strong>' . esc($row->productCode) . '</strong> tidak ditemukan di master produk.';
            }
            foreach ($payload->zeroQtyRows() as $row) {
                $errors[] = 'Product <strong>' . esc($row->productCode) . '</strong> memiliki qty = ' . $row->qty . ' (harus lebih dari 0).';
            }
            foreach ($payload->duplicateProductCodes() as $code) {
                $errors[] = 'Product <strong>' . esc($code) . '</strong> muncul lebih dari satu kali dalam file.';
            }
            foreach ($payload->missingMainBoms() as $row) {
                $errors[] = 'Main BOM untuk <strong>' . esc($row->productCode) . '</strong> belum dibuat.';
            }
            foreach ($payload->inactiveMainBoms() as $row) {
                $errors[] = 'Main BOM untuk <strong>' . esc($row->productCode) . '</strong> tidak aktif.';
            }
            foreach ($payload->expiredMainBoms() as $row) {
                $errors[] = 'Main BOM untuk <strong>' . esc($row->productCode) . '</strong> sudah kadaluarsa atau belum berlaku.';
            }
            foreach ($payload->emptyBomRows() as $row) {
                $errors[] = 'Main BOM untuk <strong>' . esc($row->productCode) . '</strong> tidak memiliki detail komponen (BOM detail kosong).';
            }
            foreach ($payload->missingMainPricelists() as $row) {
                $errors[] = 'Pricelist untuk <strong>' . esc($row->productCode) . '</strong> belum dibuat.';
            }
            foreach ($payload->inactiveMainPricelists() as $row) {
                $errors[] = 'Pricelist untuk <strong>' . esc($row->productCode) . '</strong> tidak aktif.';
            }
            foreach ($payload->expiredMainPricelists() as $row) {
                $errors[] = 'Pricelist untuk <strong>' . esc($row->productCode) . '</strong> sudah kadaluarsa atau belum berlaku.';
            }

            if ($errors !== []) {
                return redirect()->back()->with('error', implode('<br>', $errors));
            }

            session()->set(self::SESSION_IMPORT_KEY, $payload->toArray());
            return view('transactions/preview', ['data' => $payload->toArray()]);
        } catch (\Throwable $e) {
            log_message('error', 'Excel import error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error processing Excel file: ' . $e->getMessage());
        }
    }

    /** POST /transaction/save — persist the previewed import. */
    public function save(): RedirectResponse
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $sessionPayload = session()->get(self::SESSION_IMPORT_KEY);
        if (! $sessionPayload) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'No import data found. Please import again.');
        }

        $payload = ExcelImportPayload::fromArray($sessionPayload);
        $result  = ServiceFactory::transactionService()
            ->saveImported($payload, (int) session()->get('user_id'));

        if ($result->isSuccess()) {
            $transactionId = (int) ($result->data ?? 0);
            if ($transactionId > 0) {
                try {
                    ServiceFactory::poFgPdfService()->saveToFile($transactionId);
                } catch (\Throwable $e) {
                    log_message('warning', 'PDF PO save failed for transaction ' . $transactionId . ': ' . $e->getMessage());
                }
            }
            session()->remove(self::SESSION_IMPORT_KEY);
            return redirect()->route(self::ROUTE_INDEX)
                ->with('success', 'Schedule saved successfully!');
        }

        return redirect()->route(self::ROUTE_INDEX)
            ->with('error', $result->message ?? 'Failed to save transaction');
    }

    /** GET /transaction/view/{id}. */
    /**
     * Subcon pemilik sebuah schedule.
     *
     * Dibaca langsung dari tabel supaya penjaga tetap bekerja pada method
     * yang tidak lebih dulu memuat entitasnya.
     */
    private function subconOfTransaction(int $id): ?int
    {
        $row = db_connect()->table('transactions')
            ->select('subcon_id')
            ->where('id', $id)
            ->get()
            ->getFirstRow('array');

        return isset($row['subcon_id']) ? (int) $row['subcon_id'] : null;
    }

    /**
     * Penjaga kepemilikan untuk aksi berbasis ID (temuan audit C-04).
     *
     * Sebelumnya penyaringan subcon hanya diterapkan pada DAFTAR, sehingga
     * schedule milik subcon lain dapat dibuka, disunting, bahkan dihapus
     * hanya dengan menebak ID-nya (§5).
     */
    private function denyUnlessOwnsTransaction(int $id): ?RedirectResponse
    {
        return $this->denyUnlessSubcon($this->subconOfTransaction($id), self::ROUTE_INDEX);
    }
    public function view(int $id): RedirectResponse|string
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        try {
            $transaction = ServiceFactory::transactionRepository()->findWithDetailsOrFail($id);
        } catch (\App\Exceptions\NotFoundException) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }

        $fgReceipts = ServiceFactory::fgReceiptService();
        $issues     = ServiceFactory::materialIssueService()->consumptionForTransaction($id);

        return view('transactions/view', [
            'transaction' => $transaction,

            // §121: pemenuhan dihitung dari yang DITERIMA BAIK, bukan yang
            // dikirim — dan keempat angkanya ditampilkan terpisah agar
            // perbedaannya terlihat (§56, §57).
            'fulfillment' => $fgReceipts->fulfillmentOf($id),

            // §19, §70: daur hidup schedule DITURUNKAN dari kejadian, bukan
            // disimpan sebagai kolom kedelapan yang dapat menyimpang.
            'lifecycle'   => ServiceFactory::scheduleLifecycleService()->statusOf($id),

            // §58: barang tolak yang menunggu keputusan harus terlihat.
            // Karantina yang tidak tampak di layar sama saja dengan tidak ada.
            'quarantined' => $fgReceipts->quarantined($id),

            // §117: usulan BOM dan pengeluaran sebenarnya, berdampingan (§42, §80).
            'issues'      => $issues['issues'],
            'consumption' => $issues['consumption'],

            // §52, §53: kelebihan produksi tidak dibuang — ia menjadi FG bebas
            // yang boleh memenuhi schedule lain. Tanpa angkanya, kelebihan
            // tampak sama saja dengan barang yang sudah ada pemiliknya.
            'freeFg'      => empty($transaction['subcon_id'])
                ? []
                : ServiceFactory::fgAvailabilityService()->freeStockForSubcon((int) $transaction['subcon_id']),

            // §19, §90: versi sebelumnya harus terbaca. Riwayat yang tersimpan
            // tetapi tidak dapat dibuka sama saja dengan tidak ada.
            'revisions'   => ServiceFactory::scheduleRevisionService()->revisions($id),
            'isRevisable' => ServiceFactory::scheduleRevisionService()->isRevisable($id),
        ]);
    }

    /**
     * POST — koreksi schedule yang sudah dilepas (§19).
     *
     * Versi sebelumnya dibekukan lebih dulu; seluruh akibatnya ada di
     * `ScheduleRevisionService` (§2.2).
     */
    public function revise(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        $quantities = [];

        foreach ((array) ($this->request->getPost('qty') ?? []) as $detailId => $qty) {
            if ($qty === '' || $qty === null) {
                continue;
            }

            $quantities[(int) $detailId] = $qty;
        }

        try {
            ServiceFactory::scheduleRevisionService()->revise(
                transactionId: $id,
                quantities: $quantities,
                reason: (string) $this->request->getPost('reason'),
                actorId: (int) (session()->get('user_id') ?? 0) ?: null,
            );
        } catch (\App\Exceptions\BusinessRuleException $e) {
            // §107: sampaikan kegagalan bisnisnya — mis. sudah selesai, tanpa
            // alasan, atau kuantitasnya pecahan.
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with(
            'success',
            'Schedule direvisi. Versi sebelumnya tetap tersimpan dan tetap dapat dibaca.',
        );
    }

    /** GET /transaction/material/{id}. */
    public function material(int $id): RedirectResponse|string
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        try {
            $transaction = ServiceFactory::transactionRepository()->findWithDetailsOrFail($id);
        } catch (\App\Exceptions\NotFoundException) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }

        return view('transactions/material', [
            'transaction'      => $transaction,
            'materialOrders'   => ServiceFactory::materialOrderRepository()->findOrdersByTransaction($id),
            'units'            => ServiceFactory::unitRepository()->allNewestFirst(),
            'unitConversions'  => ServiceFactory::unitConversionRepository()->allNewestFirst(),

            // §112: ketujuh angka perencanaan harus dapat dibedakan di layar.
            // §25, §116: selisih kirim-terima dan sisa kewajiban harus terlihat
            // oleh IRC, bukan hanya tersimpan.
            'planning'         => ServiceFactory::inventoryAvailabilityService()->planningForTransaction($id),
            'variances'        => ServiceFactory::materialReceiptService()->deliveryVariances($id),
            'outstanding'      => ServiceFactory::materialReceiptService()->outstandingByOrderLine($id),

            // §63, §92: dokumen menampilkan rujukan langsungnya — hulu maupun
            // hilir — dengan NOMOR dokumen, bukan id internal (§110).
            'trace'            => ServiceFactory::documentReferenceService()->trace(
                \App\Enums\DocumentType::TRANSACTION,
                $id,
            ),
        ]);
    }

    /** POST — subcon-side confirmation (status_sj = 1). */
    public function material_save(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        return $this->requirePostThen(
            fn (): RedirectResponse => FlashResponder::redirect(
                redirect()->back(),
                ServiceFactory::transactionService()->confirmBySubcon($id, (int) session()->get('user_id')),
                successMessage: 'Surat Jalan Generated!',
            ),
        );
    }

    /** POST — IRC-side approval (status_sj = 2). */
    public function material_approve(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        return $this->requirePostThen(
            fn (): RedirectResponse => FlashResponder::redirect(
                redirect()->back(),
                ServiceFactory::transactionService()->approveByIrc($id, (int) session()->get('user_id')),
                successMessage: 'Surat Jalan Generated!',
            ),
        );
    }

    /** POST — final receipt (status_sj = 3) with material reconciliation. */
    public function material_finished(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $skipReconcile = (bool) $this->request->getPost('nullable');
        $finishedAt    = (string) $this->request->getPost('finished_irc_at') ?: null;

        $result = ServiceFactory::transactionService()->finishTransaction(
            transactionId: $id,
            actorId: (int) session()->get('user_id'),
            finishedAt: $finishedAt,
            skipMaterialReconcile: $skipReconcile,
        );

        return FlashResponder::redirect(
            redirect()->back(),
            $result,
            successMessage: $skipReconcile ? 'Transaction Finished' : 'GR Generated!',
        );
    }

    /** POST — manually trigger material order generation for an existing transaction. */
    public function createMaterialOrderManual(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        $result = ServiceFactory::transactionService()->generateMaterialOrder(
            transactionId: $id,
            actorId: (int) session()->get('user_id'),
        );

        return FlashResponder::redirect(
            redirect()->back(),
            $result,
            successMessage: 'Material order created successfully!',
        );
    }

    /** GET /transaction/edit/{id} — legacy purchase_orders form. */
    public function edit(int $id): RedirectResponse|string
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        $result = ServiceFactory::transactionService()->fetchPurchaseOrderWithDetails($id);
        if (! $result->isSuccess()) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }
        return view('transactions/edit', $result->data);
    }

    /** POST /transaction/update/{id} — legacy purchase_orders update. */
    public function update(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        if (! $this->validate(TransactionRules::update())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'po_date'           => $this->request->getPost('po_date'),
            'delivery_schedule' => $this->request->getPost('delivery_date'),
            'delivery_address'  => $this->request->getPost('delivery_address'),
            'payment_terms'     => $this->request->getPost('payment_terms'),
            'buyer_name'        => $this->request->getPost('buyer_name'),
            'buyer_detail'      => $this->request->getPost('buyer_detail'),
            'notes'             => $this->request->getPost('notes'),
        ];

        $result = ServiceFactory::transactionService()
            ->updatePurchaseOrder($id, $data, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction updated successfully!',
        );
    }

    /** GET /transaction/delete/{id} — soft delete (sets deleted_at). */
    public function delete(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        $result = ServiceFactory::transactionService()
            ->softDeleteTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction berhasil dinonaktifkan.',
        );
    }

    /** GET /transaction/restore/{id} — restore soft-deleted transaction. */
    public function restore(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        $result = ServiceFactory::transactionService()
            ->restoreTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction berhasil dipulihkan.',
        );
    }

    /** GET /transaction/destroy/{id} — permanent hard delete (cascade details). */
    public function destroy(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        $result = ServiceFactory::transactionService()
            ->deleteTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction berhasil dihapus permanen.',
        );
    }

    /** POST /transaction/update-status/{id} — start production. */
    public function updateStatus(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $result = ServiceFactory::transactionService()
            ->startProduction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Status updated successfully!',
        );
    }

    /** GET /transaction/download-template. */
    public function downloadTemplate(): never
    {
        ServiceFactory::excelTemplateService()->streamPurchaseOrderTemplate();
    }

    /** GET /transaction/cancel-import — clear preview session. */
    public function cancelImport(): RedirectResponse
    {
        session()->remove(self::SESSION_IMPORT_KEY);
        return redirect()->to(route_to(self::ROUTE_INDEX))
            ->with('success', 'Import cancelled successfully!');
    }

    /** GET /transaction/cancel/{id} — soft cancel. */
    public function cancel(int $id): RedirectResponse
    {
        if ($denied = $this->denyUnlessOwnsTransaction($id)) {
            return $denied;
        }

        $result = ServiceFactory::transactionService()
            ->cancelTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction canceled successfully!',
        );
    }

    private function requirePostThen(callable $action): RedirectResponse
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }
        return $action();
    }
}
