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
        $perPage     = TransactionRules::clampPerPage($this->request->getGet('per_page'));
        $search      = $this->request->getGet('search');
        $dateFrom    = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo      = $this->request->getGet('date_to')   ?: date('Y-m-t');
        $subconId    = ! $this->scope()->canSeeAllSubcons() ? (int) $this->scope()->subconId() : null;
        $showDeleted = $this->request->getGet('show_deleted') == '1';

        $material = ServiceFactory::transactionRepository()
            ->paginate($perPage, $search, $dateFrom, $dateTo, $subconId, TransactionFlag::MATERIAL, withDeleted: $showDeleted);
        $raw      = ServiceFactory::transactionRepository()
            ->findAllByFlag(TransactionFlag::PRODUCT, $subconId);
        $stats    = ServiceFactory::transactionRepository()->statistics($dateFrom, $dateTo);

        return view('transaction_material/index', [
            'transactions'    => $material['rows'],
            'transaction_raw' => $raw,
            'pager'           => $material['pager'],
            'stats'           => $stats,
            'search'          => $search,
            'dateFrom'        => $dateFrom,
            'dateTo'          => $dateTo,
            'showDeleted'     => $showDeleted,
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

        $checkupRows = \Config\Database::connect()
            ->table('checkups')
            ->select('product_id, COALESCE(SUM(total_ok3), 0) as fg_total')
            ->where('transaction_id', $id)
            ->where('status', 3)
            ->groupBy('product_id')
            ->get()->getResultArray();
        $checkupFgMap = [];
        foreach ($checkupRows as $r) {
            $checkupFgMap[(int) $r['product_id']] = (float) $r['fg_total'];
        }

        return view('transaction_material/preview', [
            'transaction'  => $transaction,
            'reservedMap'  => $reservedMap,
            'checkupFgMap' => $checkupFgMap,
        ]);
    }

    /** POST /transaction_material/create — generate material order from existing transaction. */
    public function create(): RedirectResponse
    {
        if ($this->scope()->canSeeAllSubcons()) {
            return redirect()->back()->with('error', 'Hanya subcon/penjahit yang dapat membuat material order.');
        }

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
        $subconId = ! $this->scope()->canSeeAllSubcons() ? (int) $this->scope()->subconId() : null;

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
        // §5: id datang dari permintaan; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyJsonUnlessOwns('transaction', $transactionId)) {
            return $denied;
        }

        $result = ServiceFactory::deliveryQueryService()->listConfirmedDeliveries($transactionId);
        return $this->response->setJSON(FlashResponder::json($result));
    }

    /** JSON — delivery invoice payload. */
    public function getDeliveryInvoice(int $deliveryId): ResponseInterface
    {
        // §5: id datang dari permintaan; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyJsonUnlessOwns('delivery_product', $deliveryId)) {
            return $denied;
        }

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
                $errorMsg = $payload->message ?? 'No valid data found in the Excel file';
                return redirect()->back()->with('error', $errorMsg);
            }

            if (empty($payload->header->date)) {
                return redirect()->back()->with('error', 'Tanggal pada file Excel tidak terbaca. Pastikan format tanggal sudah benar (contoh: 01 Januari 2025).');
            }

            if (empty($payload->header->code)) {
                return redirect()->back()->with('error', 'Kode transaksi pada file Excel tidak terbaca. Pastikan baris header sudah benar.');
            }

            if (ServiceFactory::transactionRepository()->existsByCode($payload->header->code)) {
                return redirect()->back()->with('error', 'Transaksi dengan kode <strong>' . esc($payload->header->code) . '</strong> sudah ada di sistem. Periksa apakah file ini sudah pernah diimport.');
            }

            // Kumpulkan semua error bisnis sekaligus agar user tidak upload berulang.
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

            if ($errors !== []) {
                return redirect()->back()->with('error', implode('<br>', $errors));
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
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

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
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

        try {
            $transaction = ServiceFactory::transactionRepository()->findWithDetailsOrFail($id);
        } catch (\App\Exceptions\NotFoundException) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }

        $db = \Config\Database::connect();

        // FG yang sudah QC-passed (checkup status=3) untuk transaksi ini.
        $checkupFgRows = $db->table('checkups')
            ->select('product_id, COALESCE(SUM(total_ok3), 0) as fg_total')
            ->where('transaction_id', $id)
            ->where('status', 3)
            ->groupBy('product_id')
            ->get()->getResultArray();
        $checkupFgByProduct = array_column($checkupFgRows, 'fg_total', 'product_id');

        // FG yang sudah terkirim & confirmed untuk transaksi ini.
        $deliveryFgRows = $db->table('delivery_product_details dpd')
            ->join('delivery_products dp', 'dp.id = dpd.delivery_product_id')
            ->select('dpd.product_id, COALESCE(SUM(dpd.qty_received), 0) as fg_delivered')
            ->where('dpd.transaction_id', $id)
            ->where('dp.status', 'confirm')
            ->groupBy('dpd.product_id')
            ->get()->getResultArray();
        $deliveryFgByProduct = array_column($deliveryFgRows, 'fg_delivered', 'product_id');

        // Cek apakah ada checkup baru setelah generate terakhir (data stale?).
        $generateAt = $transaction['generate_po_material_subcon_at'] ?? null;
        $isStale    = false;
        $materialOrders = ServiceFactory::materialOrderRepository()->findOrdersByTransaction($id);
        if ($generateAt && !empty($materialOrders)) {
            $isStale = $db->table('checkups')
                ->where('transaction_id', $id)
                ->where('updated_at >', $generateAt)
                ->countAllResults() > 0;
        }

        return view('transaction_material/material', [
            'transaction'        => $transaction,
            'materialOrders'     => $materialOrders,
            'units'              => ServiceFactory::unitRepository()->allNewestFirst(),
            'unitConversions'    => ServiceFactory::unitConversionRepository()->allNewestFirst(),
            'othersMaterials'    => $this->othersMaterialsWithPrice((int) ($transaction['subcon_id'] ?? 0)),
            'checkupFgByProduct' => $checkupFgByProduct,
            'deliveryFgByProduct'=> $deliveryFgByProduct,
            'isStale'            => $isStale,
        ]);
    }

    /**
     * Tambah baris Others Material manual ke PO material sebuah transaksi.
     * Baris ini hanya tampil di list & PDF — TIDAK ikut perhitungan/pengurangan stok.
     */
    public function addOthersLine(int $id): RedirectResponse
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }
        if (! $this->validate([
            'main_product_id'  => 'required',
            'quantity_ordered' => 'required|numeric',
        ])) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $productModel     = new \App\Models\MainProductModel();
        $orderModel       = new \App\Models\MaterialOrderModel();
        $orderDetailModel = new \App\Models\MaterialOrderDetailModel();

        $product = $productModel->find($this->request->getPost('main_product_id'));
        if (! $product || $product['category'] !== 'Others Material') {
            return redirect()->back()->with('error', 'Produk Others Material tidak valid.');
        }

        // Pakai header material_orders milik transaksi ini; buat bila belum ada.
        $order = $orderModel->where('purchase_order_id', $id)->orderBy('id', 'ASC')->first();
        if (! $order) {
            $newOrderId = $orderModel->insert([
                'order_number'      => 'MAN-' . $id . '-' . date('YmdHis'),
                'purchase_order_id' => $id,
                'order_date'        => date('Y-m-d'),
                'status'            => 'pending',
                'created_by'        => session()->get('user_id'),
            ]);
            $orderId = (int) $newOrderId;
        } else {
            $orderId = (int) $order['id'];
        }

        $qty       = (float) $this->request->getPost('quantity_ordered');
        // `unit_price` dan `unit1` dari POST sengaja TIDAK dibaca — lihat
        // penjelasannya di bawah, sebelum harga ditentukan.

        // Design B: Others diperlakukan seperti material biasa → butuh main_product_details.id.
        // Produk Others tidak otomatis punya baris per-subcon, jadi get-or-create untuk
        // subcon transaksi ini (pola sama dgn DeliveryMaterial::getOrCreateSubconStockRow).
        $transaction = (new \App\Models\Transactions())->find($id);
        $subconId    = (int) ($transaction['subcon_id'] ?? 0);
        $mpdModel    = new \App\Models\MainProductDetailModel();
        $mpd         = $mpdModel->where('main_product_id', $product['id'])
                                ->where('subcon_id', $subconId)
                                ->first();
        if ($mpd) {
            $materialDetailId = (int) $mpd['id'];
        } else {
            $materialDetailId = (int) $mpdModel->insert([
                'main_product_id' => $product['id'],
                'subcon_id'       => $subconId,
                'quantity'        => 0,
                'created_by'      => session()->get('user_id'),
                'updated_by'      => session()->get('user_id'),
            ]);
        }

        // ------------------------------------------------------------------
        // SATUAN DAN HARGA DITENTUKAN SERVER, BUKAN FORM.
        //
        // Keduanya dulu diketik pengguna — termasuk oleh penjahit. Dua hal
        // salah di situ: harga yang sudah disepakati di pricelist diabaikan
        // begitu saja, dan pihak yang mengerjakan menetapkan nilai yang dibayar
        // pihak yang memesan (§4).
        //
        // `unit1`/`unit_price` yang di-POST karena itu TIDAK DIBACA sama sekali.
        // Bukan divalidasi — diabaikan. Sebuah field `readonly` di HTML tetap
        // dapat dikirim apa pun oleh siapa pun yang menyusun permintaannya
        // sendiri, jadi satu-satunya penjagaan yang berarti adalah tidak pernah
        // mempercayainya.
        // ------------------------------------------------------------------
        $activePrice = \App\Support\ServiceFactory::mainPricelistRepository()
            ->findActiveForMainProductAndSubcon((int) $product['id'], $subconId);

        // Qty selalu dalam satuan STOK produk — itu satuan yang memotong
        // persediaan. Satuan HARGA boleh berbeda, dan konversinya urusan
        // PricingService (§12).
        $transactionUnitId = (int) ($product['unit_id'] ?? 0);

        if ($transactionUnitId <= 0) {
            return redirect()->back()->with(
                'error',
                'Produk "' . $product['name'] . '" belum punya satuan. Tetapkan satuannya di Main Product terlebih dahulu.',
            );
        }

        $unitName = (string) (
            db_connect()->table('units')->select('name')->where('id', $transactionUnitId)
                ->get()->getFirstRow('array')['name'] ?? ''
        );

        if ($activePrice === null) {
            // Belum ada harga yang disepakati. Barisnya tetap dicatat — itu
            // kebutuhan yang memang sudah diketahui penjahit, dan menahannya
            // hanya memperlambat produksi. Yang ditahan adalah PO-nya, di
            // `generateMaterialOrder()`.
            //
            // Penandanya `unit_price_snapshot` yang dibiarkan NULL: `unit_price`
            // NOT NULL DEFAULT 0 tidak dapat membedakan "nol" dari "belum
            // ditentukan", sedangkan snapshot hanya terisi bila harga benar-benar
            // dihitung.
            $pricingColumns = [
                'unit_price'          => 0,
                'total_price'         => 0,
                'transaction_unit_id' => $transactionUnitId,
                'unit_price_snapshot' => null,
                'pricing_unit_id'     => null,
            ];
        } else {
            try {
                $quote = \App\Support\ServiceFactory::pricingService()->quote(
                    itemType: \App\Services\UnitConversionService::ITEM_MAIN_PRODUCT,
                    itemId: (int) $product['id'],
                    qty: $qty,
                    transactionUnitId: $transactionUnitId,
                    unitPrice: (float) $activePrice['total_price'],
                    pricingUnitId: (int) $activePrice['pricing_unit_id'],
                );

                $pricingColumns = \App\Support\ServiceFactory::pricingService()->toDetailColumns($quote);
            } catch (\App\Exceptions\BusinessRuleException $e) {
                // §107: sampaikan kegagalan bisnisnya, jangan simpan angka yang
                // belum tentu benar.
                return redirect()->back()->with('error', $e->getMessage());
            }
        }

        $orderDetailModel->insert(array_merge([
            'material_order_id'  => $orderId,
            'material_id'        => $materialDetailId,
            'product_id'         => null,
            'is_manual'          => true,
            'is_others_material' => true,
            'material_name'      => $product['name'],
            'quantity_needed'    => $qty,
            'quantity_ordered'   => $qty,
            'quantity_received'  => 0,
            'unit1'              => $unitName,
            'status'             => 'pending',
            'notes'              => $this->request->getPost('notes'),
        ], $pricingColumns));

        addLogHistory((int) session()->get('user_id'), 'ADD_OTHERS_MATERIAL', 'material_order_details');
        return redirect()->back()->with('success', 'Others Material ditambahkan (ikut mengurangi stok saat Generate PO Material).');
    }

    /**
     * Produk Others Material beserta harga yang berlaku untuk perusahaan ini.
     *
     * Harga disusun DI SINI, bukan di view: "harga mana yang berlaku" adalah
     * keputusan (aktif, dalam rentang tanggal, milik perusahaan yang benar),
     * dan keputusan tidak tinggal di template. View hanya menampilkan apa yang
     * sudah diputuskan.
     *
     * @return list<array<string, mixed>>
     */
    private function othersMaterialsWithPrice(int $subconId): array
    {
        $products = (new \App\Models\MainProductModel())
            ->select('main_products.*, units.name as unit_name')
            ->join('units', 'units.id = main_products.unit_id', 'left')
            ->where('main_products.category', 'Others Material')
            ->where('main_products.status', '1')
            ->orderBy('main_products.name', 'ASC')
            ->findAll();

        if ($subconId <= 0) {
            return $products;
        }

        $pricelists = ServiceFactory::mainPricelistRepository();
        $unitNames  = [];

        foreach ($products as $i => $product) {
            $active = $pricelists->findActiveForMainProductAndSubcon((int) $product['id'], $subconId);

            $products[$i]['active_price']      = $active === null ? null : $active['total_price'];
            $products[$i]['active_price_unit'] = null;
            $products[$i]['pricelist_number']  = $active['pricelist_number'] ?? null;

            $unitId = $active === null ? null : (int) ($active['pricing_unit_id'] ?? 0);

            if ($unitId) {
                // Nama satuan dicari sekali per satuan, bukan sekali per produk —
                // daftar Others Material bisa panjang dan satuannya berulang.
                $unitNames[$unitId] ??= (string) (
                    db_connect()->table('units')->select('name')->where('id', $unitId)
                        ->get()->getFirstRow('array')['name'] ?? ''
                );

                $products[$i]['active_price_unit'] = $unitNames[$unitId] !== '' ? $unitNames[$unitId] : null;
            }
        }

        return $products;
    }

    /**
     * Tetapkan harga baris Others Material yang belum berharga (§4, §12, §69).
     *
     * ---------------------------------------------------------------------
     * KENAPA HANYA SISI PEMBERI KERJA
     *
     * Yang membayar menentukan harganya. Penjahit mencatat APA dan BERAPA
     * BANYAK yang ia butuhkan — itu memang pengetahuannya — tetapi nilainya
     * ditetapkan pihak yang memesan (§4).
     *
     * Gerbangnya dua lapis: izin `transaction_material.approve` (dipegang
     * PRINCIPAL saja), DAN kedudukan pemberi kerja lewat
     * `CompanyPermissions::$principalOnly`. Izin menempel pada peran, kedudukan
     * menempel pada perusahaan, dan keduanya dapat berpisah kapan saja (§141).
     * ---------------------------------------------------------------------
     * HARGA DARI PRICELIST TIDAK DAPAT DITIMPA DI SINI
     *
     * Harga adalah kesepakatan, dan tempatnya pricelist. Bila boleh diketik
     * ulang per baris dokumen, pricelist berhenti menjadi sumber sahih dan dua
     * dokumen untuk barang yang sama dapat berharga berbeda tanpa jejak
     * alasannya (§14).
     */
    public function priceOthersLine(int $detailId): RedirectResponse
    {
        $orderDetailModel = new \App\Models\MaterialOrderDetailModel();
        $detail           = $orderDetailModel->find($detailId);

        if (! $detail || ! db_bool($detail['is_others_material'] ?? null)) {
            return redirect()->back()->with('error', 'Baris bukan Others Material.');
        }

        // §5: yang datang dari URL adalah id BARIS. Kepemilikannya ditelusuri
        // lewat PO material induknya, sama seperti `deleteOthersLine()`.
        if ($denied = $this->denyUnlessOwns(
            'material_order',
            $detail['material_order_id'] ?? null,
            'dashboard.transaction_material',
        )) {
            return $denied;
        }

        if (($detail['unit_price_snapshot'] ?? null) !== null) {
            return redirect()->back()->with(
                'error',
                'Baris ini sudah berharga dan harganya terkunci. Ubah lewat layar Main Pricelist, '
                . 'bukan di dokumen ini.',
            );
        }

        $unitPrice = (float) ($this->request->getPost('unit_price') ?: 0);

        if ($unitPrice <= 0) {
            return redirect()->back()->with('error', 'Harga harus lebih dari nol.');
        }

        // Satuan harga = satuan baris itu sendiri. Baris tanpa pricelist tidak
        // punya satuan harga tersendiri, dan harga yang diketik di sini memang
        // dimaksudkan per satuan yang tertera pada barisnya.
        $unitId = (int) ($detail['transaction_unit_id'] ?? 0);

        if ($unitId <= 0) {
            return redirect()->back()->with(
                'error',
                'Baris ini tidak punya satuan yang sah, sehingga harganya tidak dapat dihitung.',
            );
        }

        $product = (new \App\Models\MainProductDetailModel())->find($detail['material_id'] ?? 0);

        try {
            $quote = \App\Support\ServiceFactory::pricingService()->quote(
                itemType: \App\Services\UnitConversionService::ITEM_MAIN_PRODUCT,
                itemId: (int) ($product['main_product_id'] ?? 0),
                qty: (float) ($detail['quantity_ordered'] ?? 0),
                transactionUnitId: $unitId,
                unitPrice: $unitPrice,
                pricingUnitId: $unitId,
            );
        } catch (\App\Exceptions\BusinessRuleException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $orderDetailModel->update(
            $detailId,
            \App\Support\ServiceFactory::pricingService()->toDetailColumns($quote),
        );

        // §69: ini menetapkan nilai komersial yang akan masuk PO dan settlement,
        // jadi harus dapat ditelusuri siapa dan kapan.
        ServiceFactory::auditService()->record(
            action: 'OTHERS_MATERIAL_PRICED',
            entityType: 'material_order_detail',
            entityId: $detailId,
            before: ['unit_price_snapshot' => null],
            after: ['unit_price' => $unitPrice, 'total_price' => $quote['subtotal']],
            reason: $this->request->getPost('reason') ?: null,
            userId: (int) (session()->get('user_id') ?? 0) ?: null,
        );

        addLogHistory((int) session()->get('user_id'), 'PRICE_OTHERS_MATERIAL', 'material_order_details');

        return redirect()->back()->with('success', 'Harga Others Material ditetapkan.');
    }

    /** Hapus baris Others Material manual. */
    public function deleteOthersLine(int $detailId): RedirectResponse
    {
        $orderDetailModel = new \App\Models\MaterialOrderDetailModel();
        $detail = $orderDetailModel->find($detailId);
        if (! $detail || ! db_bool($detail['is_manual'] ?? null)) {
            return redirect()->back()->with('error', 'Baris bukan Others Material manual.');
        }

        // §5: yang datang dari URL adalah id BARIS, bukan id dokumen. Jadi
        // kepemilikannya ditelusuri lewat PO material induknya — yang pada
        // gilirannya bermuara ke schedule.
        if ($denied = $this->denyUnlessOwns(
            'material_order',
            $detail['material_order_id'] ?? null,
            'dashboard.transaction_material',
        )) {
            return $denied;
        }

        // Lepas reservasi stok yang mungkin ditulis untuk baris ini saat Generate PO Material.
        // Others kini ikut mengurangi stok (via reservasi), jadi hapus baris harus mengembalikannya.
        $order       = (new \App\Models\MaterialOrderModel())->find($detail['material_order_id']);
        $transactionId = (int) ($order['purchase_order_id'] ?? 0);
        $materialId  = (int) ($detail['material_id'] ?? 0);
        $qty         = (float) ($detail['quantity_ordered'] ?? 0);
        if ($transactionId > 0 && $materialId > 0 && $qty > 0) {
            \App\Support\ServiceFactory::stockReservationRepository()->releaseByMaterial(
                transactionId: $transactionId,
                materialId: $materialId,
                maxQty: $qty,
                reason: 'others_deleted',
            );
        }

        $orderDetailModel->delete($detailId);
        addLogHistory((int) session()->get('user_id'), 'DELETE_OTHERS_MATERIAL', 'material_order_details');
        return redirect()->back()->with('success', 'Baris Others Material dihapus.');
    }

    public function material_save(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }
        $result = ServiceFactory::transactionMaterialService()->confirmBySubcon($id, (int) session()->get('user_id'));
        if ($result->isSuccess()) {
            try {
                ServiceFactory::poMaterialPdfService()->saveToFile($id);
            } catch (\Throwable $e) {
                log_message('warning', '[TransactionMaterial::material_save] PDF PO Material: ' . $e->getMessage());
            }
        }
        return FlashResponder::redirect(
            redirect()->back(),
            $result,
            successMessage: 'Surat Jalan Generated!',
        );
    }

    public function material_approve(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }
        $result = ServiceFactory::transactionMaterialService()->approveByIrc($id, (int) session()->get('user_id'));
        if ($result->isSuccess()) {
            try {
                ServiceFactory::poMaterialPdfService()->saveToFile($id);
            } catch (\Throwable $e) {
                log_message('warning', '[TransactionMaterial::material_approve] PDF PO Material: ' . $e->getMessage());
            }
        }
        return FlashResponder::redirect(
            redirect()->back(),
            $result,
            successMessage: 'Transaction Material Approved',
        );
    }

    public function material_finished(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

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
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

        $result = ServiceFactory::transactionMaterialService()->fetchPurchaseOrderWithDetails($id);
        if (! $result->isSuccess()) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaction not found');
        }
        return view('transaction_material/edit', $result->data);
    }

    public function update(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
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

        $result = ServiceFactory::transactionMaterialService()
            ->updatePurchaseOrder($id, $data, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction updated successfully!',
        );
    }

    /** GET /transaction_material/delete/{id} — soft delete (sets deleted_at). */
    public function delete(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

        $result = ServiceFactory::transactionMaterialService()
            ->softDeleteTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction berhasil dinonaktifkan.',
        );
    }

    /** GET /transaction_material/restore/{id} — restore soft-deleted transaction. */
    public function restore(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

        $result = ServiceFactory::transactionMaterialService()
            ->restoreTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction berhasil dipulihkan.',
        );
    }

    /** GET /transaction_material/destroy/{id} — permanent hard delete (cascade details). */
    public function destroy(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

        $result = ServiceFactory::transactionMaterialService()
            ->deleteTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction berhasil dihapus permanen.',
        );
    }

    public function updateStatus(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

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
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction', $id, 'dashboard.transaction_material')) {
            return $denied;
        }

        $result = ServiceFactory::transactionMaterialService()
            ->cancelTransaction($id, (int) session()->get('user_id'));

        return FlashResponder::redirect(
            redirect()->route(self::ROUTE_INDEX),
            $result,
            successMessage: 'Transaction canceled successfully!',
        );
    }
}
