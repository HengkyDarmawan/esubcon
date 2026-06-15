<?php

declare(strict_types=1);

namespace App\Controllers;

use App\DTO\ExcelImportPayload;
use App\Enums\ImportMode;
use App\Enums\TransactionFlag;
use App\Support\FlashResponder;
use App\Support\ServiceFactory;
use App\Validation\TransactionRules;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class TransactionMaterial extends BaseController
{
    private const ROUTE_INDEX        = 'dashboard.transaction_material';
    private const SESSION_IMPORT_KEY = 'import_data';

    /** GET — list with material vs raw split. */
    public function index(): string
    {
        $perPage  = TransactionRules::clampPerPage($this->request->getGet('per_page'));
        $search   = $this->request->getGet('search');
        $dateFrom = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo   = $this->request->getGet('date_to')   ?: date('Y-m-t');
        $subconId = session()->get('main') == 0 ? (int) session()->get('subcon_id') : null;

        $material = ServiceFactory::transactionRepository()
            ->paginate($perPage, $search, $dateFrom, $dateTo, $subconId, TransactionFlag::MATERIAL);
        $raw      = ServiceFactory::transactionRepository()
            ->paginate($perPage, null, $dateFrom, $dateTo, $subconId, TransactionFlag::PRODUCT);
        $stats    = ServiceFactory::transactionRepository()->statistics($dateFrom, $dateTo);

        return view('transaction_material/index', [
            'transactions'    => $material['rows'],
            'transaction_raw' => $raw['rows'],
            'pager'           => $material['pager'],
            'stats'           => $stats,
            'search'          => $search,
            'dateFrom'        => $dateFrom,
            'dateTo'          => $dateTo,
        ]);
    }

    /** POST /transaction_material/preview — render preview from existing transaction. */
    public function preview(): RedirectResponse|string
    {
        $id = (int) $this->request->getPost('transaction_id');
        try {
            $transaction = ServiceFactory::transactionRepository()->findWithDetailsOrFail($id);
        } catch (\App\Exceptions\NotFoundException) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }

        $reservedMap = ServiceFactory::stockReservationRepository()
            ->sumActiveBySubcon((int) ($transaction['subcon_id'] ?? 0), (int) $transaction['id']);

        return view('transaction_material/preview', [
            'transaction' => $transaction,
            'reservedMap' => $reservedMap,
        ]);
    }

    /** POST /transaction_material/create — generate material order from existing transaction. */
    public function create(): RedirectResponse
    {
        $transactionId  = (int) $this->request->getPost('transaction_id');
        $straightCutIds = (array) ($this->request->getPost('straight_cut') ?? []);

        $result = ServiceFactory::transactionMaterialService()
            ->generateMaterialOrder($transactionId, (int) session()->get('user_id'), $straightCutIds);

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction Created',
        );
    }

    /** GET /transaction_material/reports — finished only. */
    public function reports(): string
    {
        $perPage  = TransactionRules::clampPerPage($this->request->getGet('per_page'));
        $search   = $this->request->getGet('search');
        $subconId = session()->get('main') == 0 ? (int) session()->get('subcon_id') : null;

        $page = ServiceFactory::transactionRepository()
            ->paginateFinished($perPage, $search, $subconId);

        return view('transaction_material/reports', [
            'transactions' => $page['rows'],
            'pager'        => $page['pager'],
            'search'       => $search,
        ]);
    }

    /** JSON — confirmed deliveries. */
    public function getDeliveries(int $transactionId): ResponseInterface
    {
        $result = ServiceFactory::deliveryQueryService()->listConfirmedDeliveries($transactionId);
        return $this->response->setJSON(FlashResponder::json($result));
    }

    /** JSON — delivery invoice payload. */
    public function getDeliveryInvoice(int $deliveryId): ResponseInterface
    {
        $result = ServiceFactory::deliveryQueryService()->buildDeliveryInvoice($deliveryId);
        return $this->response->setJSON(FlashResponder::json($result));
    }

    /** POST /transaction_material/import — upload + parse + preview. */
    public function import(): RedirectResponse|string
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        try {
            $service = ServiceFactory::excelImportService();
            $service->validateUpload($this->request->getFile('excel_file'));
            $payload = $service->parseUpload($this->request->getFile('excel_file'), ImportMode::SUBCON_PRODUCT);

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

            session()->set(self::SESSION_IMPORT_KEY, $payload->toArray());
            return view('transaction_material/preview', ['data' => $payload->toArray()]);
        } catch (\Throwable $e) {
            log_message('error', 'Excel import error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error processing Excel file: ' . $e->getMessage());
        }
    }

    /** POST /transaction_material/save — persist previewed import. */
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
        $result  = ServiceFactory::transactionMaterialService()
            ->saveImported($payload, (int) session()->get('user_id'));

        if ($result->isSuccess()) {
            session()->remove(self::SESSION_IMPORT_KEY);
            return redirect()->route(self::ROUTE_INDEX)
                ->with('success', 'Schedule saved successfully!');
        }

        return redirect()->route(self::ROUTE_INDEX)
            ->with('error', $result->message ?? 'Failed to save transaction');
    }

    /** GET /transaction_material/view/{id}. */
    public function view(int $id): RedirectResponse|string
    {
        try {
            $transaction = ServiceFactory::transactionRepository()->findWithDetailsOrFail($id);
        } catch (\App\Exceptions\NotFoundException) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }

        return view('transaction_material/view', ['transaction' => $transaction]);
    }

    /** GET /transaction_material/material/{id}. */
    public function material(int $id): RedirectResponse|string
    {
        try {
            $transaction = ServiceFactory::transactionRepository()->findWithDetailsOrFail($id);
        } catch (\App\Exceptions\NotFoundException) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }

        return view('transaction_material/material', [
            'transaction'     => $transaction,
            'materialOrders'  => ServiceFactory::materialOrderRepository()->findOrdersByTransaction($id),
            'units'           => ServiceFactory::unitRepository()->allNewestFirst(),
            'unitConversions' => ServiceFactory::unitConversionRepository()->allNewestFirst(),
        ]);
    }

    public function material_save(int $id): RedirectResponse
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }
        return FlashResponder::redirect(
            redirect()->back(),
            ServiceFactory::transactionMaterialService()->confirmBySubcon($id, (int) session()->get('user_id')),
            successMessage: 'Surat Jalan Generated!',
        );
    }

    public function material_approve(int $id): RedirectResponse
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }
        return FlashResponder::redirect(
            redirect()->back(),
            ServiceFactory::transactionMaterialService()->approveByIrc($id, (int) session()->get('user_id')),
            successMessage: 'Surat Jalan Generated!',
        );
    }

    public function material_finished(int $id): RedirectResponse
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $skipReconcile = (bool) $this->request->getPost('nullable');
        $finishedAt    = (string) $this->request->getPost('finished_irc_at') ?: null;

        $result = ServiceFactory::transactionMaterialService()->finishTransaction(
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

    public function edit(int $id): RedirectResponse|string
    {
        $result = ServiceFactory::transactionMaterialService()->fetchPurchaseOrderWithDetails($id);
        if (! $result->isSuccess()) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }
        return view('transaction_material/edit', $result->data);
    }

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

        $result = ServiceFactory::transactionMaterialService()
            ->updatePurchaseOrder($id, $data, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction updated successfully!',
        );
    }

    public function delete(int $id): RedirectResponse
    {
        $result = ServiceFactory::transactionMaterialService()
            ->deleteTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction deleted successfully!',
        );
    }

    public function updateStatus(int $id): RedirectResponse
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $result = ServiceFactory::transactionMaterialService()
            ->startProduction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Status updated successfully!',
        );
    }

    public function downloadTemplate(): never
    {
        ServiceFactory::excelTemplateService()->streamPurchaseOrderTemplate();
    }

    public function cancelImport(): RedirectResponse
    {
        session()->remove(self::SESSION_IMPORT_KEY);
        return redirect()->to(route_to(self::ROUTE_INDEX))
            ->with('success', 'Import cancelled successfully!');
    }

    public function cancel(int $id): RedirectResponse
    {
        $result = ServiceFactory::transactionMaterialService()
            ->cancelTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction canceled successfully!',
        );
    }
}
