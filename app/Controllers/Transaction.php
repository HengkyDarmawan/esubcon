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
        $perPage  = TransactionRules::clampPerPage($this->request->getGet('per_page'));
        $search   = $this->request->getGet('search');
        $dateFrom = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo   = $this->request->getGet('date_to')   ?: date('Y-m-t');
        $subconId = session()->get('main') == 0 ? (int) session()->get('subcon_id') : null;

        $page  = ServiceFactory::transactionRepository()
            ->paginate($perPage, $search, $dateFrom, $dateTo, $subconId, flag: null);
        $stats = ServiceFactory::transactionRepository()->statistics($dateFrom, $dateTo);

        return view('transactions/index', [
            'transactions' => $page['rows'],
            'pager'        => $page['pager'],
            'stats'        => $stats,
            'search'       => $search,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
        ]);
    }

    /** GET /transaction/reports — finished transactions only. */
    public function reports(): string
    {
        $perPage  = TransactionRules::clampPerPage($this->request->getGet('per_page'));
        $search   = $this->request->getGet('search');
        $subconId = session()->get('main') == 0 ? (int) session()->get('subcon_id') : null;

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
        $result = ServiceFactory::deliveryQueryService()->listConfirmedDeliveries($transactionId);
        return $this->response->setJSON(FlashResponder::json($result));
    }

    /** GET JSON — invoice payload for a confirmed delivery. */
    public function getDeliveryInvoice(int $deliveryId): ResponseInterface
    {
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

            if (! $payload->hasDetails()) {
                return redirect()->back()->with('error', 'No valid data found in the Excel file');
            }

            $missing = $payload->missingProducts();
            if ($missing !== []) {
                $message = '';
                foreach ($missing as $row) {
                    $message .= 'Product ' . $row->productCode . ' not found <br>';
                }
                return redirect()->back()->with('error', $message);
            }

            $missingBoms  = $payload->missingMainBoms();
            $inactiveBoms = $payload->inactiveMainBoms();
            $expiredBoms  = $payload->expiredMainBoms();
            if ($missingBoms !== [] || $inactiveBoms !== [] || $expiredBoms !== []) {
                $message = '';
                foreach ($missingBoms as $row) {
                    $message .= 'Main BOM untuk ' . $row->productCode . ' belum dibuat <br>';
                }
                foreach ($inactiveBoms as $row) {
                    $message .= 'Main BOM untuk ' . $row->productCode . ' tidak aktif <br>';
                }
                foreach ($expiredBoms as $row) {
                    $message .= 'Main BOM untuk ' . $row->productCode . ' sudah kadaluarsa atau belum berlaku <br>';
                }
                return redirect()->back()->with('error', $message);
            }

            $missingPl  = $payload->missingMainPricelists();
            $inactivePl = $payload->inactiveMainPricelists();
            $expiredPl  = $payload->expiredMainPricelists();
            if ($missingPl !== [] || $inactivePl !== [] || $expiredPl !== []) {
                $message = '';
                foreach ($missingPl as $row) {
                    $message .= 'Pricelist untuk ' . $row->productCode . ' belum dibuat <br>';
                }
                foreach ($inactivePl as $row) {
                    $message .= 'Pricelist untuk ' . $row->productCode . ' tidak aktif <br>';
                }
                foreach ($expiredPl as $row) {
                    $message .= 'Pricelist untuk ' . $row->productCode . ' sudah kadaluarsa atau belum berlaku <br>';
                }
                return redirect()->back()->with('error', $message);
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
    public function view(int $id): RedirectResponse|string
    {
        try {
            $transaction = ServiceFactory::transactionRepository()->findWithDetailsOrFail($id);
        } catch (\App\Exceptions\NotFoundException) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }

        return view('transactions/view', ['transaction' => $transaction]);
    }

    /** GET /transaction/material/{id}. */
    public function material(int $id): RedirectResponse|string
    {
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
        ]);
    }

    /** POST — subcon-side confirmation (status_sj = 1). */
    public function material_save(int $id): RedirectResponse
    {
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
        $result = ServiceFactory::transactionService()->fetchPurchaseOrderWithDetails($id);
        if (! $result->isSuccess()) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }
        return view('transactions/edit', $result->data);
    }

    /** POST /transaction/update/{id} — legacy purchase_orders update. */
    public function update(int $id): RedirectResponse
    {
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

    /** GET /transaction/delete/{id} — delete header + cascade details. */
    public function delete(int $id): RedirectResponse
    {
        $result = ServiceFactory::transactionService()
            ->deleteTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction deleted successfully!',
        );
    }

    /** POST /transaction/update-status/{id} — start production. */
    public function updateStatus(int $id): RedirectResponse
    {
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
