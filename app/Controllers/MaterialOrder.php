<?php

namespace App\Controllers;

use App\Models\MaterialOrderModel;
use App\Models\MaterialOrderDetailModel;
use App\Models\MaterialReceiptModel;
use App\Models\MaterialReceiptDetailModel;
use App\Models\MaterialModel;
use App\Models\PurchaseOrder;
use App\Models\Transactions;
use App\Models\UnitModel;
use App\Models\UnitConversionModel;
use App\Models\MaterialTransactionModel;

class MaterialOrder extends BaseController
{
    protected $materialOrderModel;
    protected $materialOrderDetailModel;
    protected $materialReceiptModel;
    protected $materialReceiptDetailModel;
    protected $materialModel;
    protected $purchaseOrderModel;
    protected $transactionModel;
    protected $unitModel;
    protected $unitConversionModel;
    protected $materialTransactionModel;

    public function __construct()
    {
        $this->materialOrderModel = new MaterialOrderModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
        $this->materialReceiptModel = new MaterialReceiptModel();
        $this->materialReceiptDetailModel = new MaterialReceiptDetailModel();
        $this->materialModel = new MaterialModel();
        $this->purchaseOrderModel = new PurchaseOrder();
        $this->transactionModel = new Transactions();
        $this->unitModel = new UnitModel();
        $this->unitConversionModel = new UnitConversionModel();
        $this->materialTransactionModel = new MaterialTransactionModel();
    }

    public function index()
    {
        $perPage = $this->request->getGet('per_page') ?? 20;
        $search = $this->request->getGet('search');
        
        $builder = $this->materialOrderModel
            ->select('material_orders.*, purchase_orders.po_number, users.username as created_by_name')
            ->join('purchase_orders', 'purchase_orders.id = material_orders.purchase_order_id', 'left')
            ->join('users', 'users.id = material_orders.created_by', 'left');
        
        if ($search) {
            $builder->like('material_orders.order_number', $search)
                   ->orLike('purchase_orders.po_number', $search)
                   ->orLike('material_orders.supplier_name', $search);
        }
        
        $materialOrders = $builder->orderBy('material_orders.created_at', 'DESC')->paginate($perPage);
        $pager = $this->materialOrderModel->pager;
        
        $stats = $this->materialOrderModel->getMaterialOrderStats();
        
        return view('material_orders/index', [
            'materialOrders' => $materialOrders,
            'pager' => $pager,
            'stats' => $stats,
            'search' => $search
        ]);
    }

    public function view($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('material_order', $id, 'dashboard.material_orders')) {
            return $denied;
        }
        $materialOrder = $this->materialOrderModel->getMaterialOrderWithDetails($id);
        
        if (empty($materialOrder)) {
            return redirect()->route('dashboard.material_orders')->with('error', 'Material order not found');
        }

        
        $receipts = $this->materialReceiptModel->getReceiptsByOrder($id);

        return view('material_orders/view', [
            'materialOrder' => $materialOrder,
            'receipts' => $receipts
        ]);
    }

    public function edit($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('material_order', $id, 'dashboard.material_orders')) {
            return $denied;
        }
        $materialOrder = $this->materialOrderModel->find($id);
        $details = $this->materialOrderDetailModel->getDetailsByOrderId($id);
        
        if (!$materialOrder) {
            return redirect()->route('dashboard.material_orders')->with('error', 'Material order not found');
        }

        if ($materialOrder['status'] !== 'pending') {
            return redirect()->route('dashboard.material_orders')->with('error', 'Only pending orders can be edited');
        }

        return view('material_orders/edit', [
            'materialOrder' => $materialOrder,
            'details' => $details
        ]);
    }

    /**
     * Resolve satu baris material_order_details dari id.
     * Utamakan id detail; fallback ke header id (ambil detail pertama) demi kompatibilitas view lama.
     */
    private function resolveOrderDetail($id): ?array
    {
        $detail = $this->materialOrderDetailModel->find($id);
        if ($detail) {
            return (array) $detail;
        }

        $detail = $this->materialOrderDetailModel
            ->where('material_order_id', $id)
            ->orderBy('id', 'ASC')
            ->get()->getFirstRow('array');

        return $detail ?: null;
    }

    public function update($id)
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        // $id = material_order_details.id (satu header bisa punya banyak detail).
        // Fallback ke header id untuk kompatibilitas view lama.
        //
        // §5: barisnya diselesaikan LEBIH DULU, karena yang datang dari URL
        // adalah id BARIS — bukan id dokumen. Memeriksanya sebagai
        // `material_order` menelusuri kepemilikan di ruang id yang salah:
        // `material_order_details.id` dicocokkan ke `material_orders.id`, yang
        // menolak pemilik yang sah dan — bila kedua id kebetulan bertabrakan —
        // dapat meloloskan dokumen subcon lain. Pola ini mengikuti
        // `TransactionMaterial::deleteOthersLine()`.
        $materialOrderDetail = $this->resolveOrderDetail($id);

        if ($denied = $this->denyUnlessOwns(
            'material_order',
            $materialOrderDetail['material_order_id'] ?? null,
            'dashboard.material_orders',
        )) {
            return $denied;
        }

        $materialOrder = $this->materialOrderModel->find((int) $materialOrderDetail['material_order_id']);
        if (!$materialOrder) {
            return redirect()->back()->with('error', 'Material order not found');
        }

        // Cek status transaksi untuk menentukan siapa yang boleh edit.
        // DRAFT (0): subcon boleh edit
        // CONFIRMED_SUBCON (1): hanya IRC boleh edit
        // >= APPROVED_IRC (2): tidak ada yang boleh edit
        $transaction = (new \App\Models\Transactions())->find((int) $materialOrder['purchase_order_id']);
        $statusSj    = (int) ($transaction['status_sj'] ?? -1);

        if ($statusSj >= 1) {
            return redirect()->back()->with('error', 'Material order tidak dapat diubah setelah PO disimpan.');
        }

        // Validasi qty: harus numerik dan > 0 sebelum disimpan.
        $qtyOrdered = $this->request->getPost('quantity_ordered');
        if (!is_numeric($qtyOrdered) || (float) $qtyOrdered <= 0) {
            return redirect()->back()->with('error', 'Quantity order harus berupa angka lebih dari 0.');
        }

        $updated_data['quantity_ordered'] = (float) $qtyOrdered;
        $updated_data['notes'] = $this->request->getPost('notes');
        $mt = $this->materialTransactionModel
            ->where('transaction_id',$materialOrder['purchase_order_id'])
            ->where('material_id',$materialOrderDetail['material_id'])
            ->first();
        $materialTransactionPrice = (float) ($mt['price'] ?? 0);

        // Konversi satuan memakai data unit_conversions yang sudah didefinisikan user.
        // Jika unit2 dikosongkan → bersihkan konversi (tampil hanya unit1).
        if ($this->request->getPost('unit2') == null || $this->request->getPost('unit2') === '') {
            $updated_data['quantity_ordered2'] = 0;
            $updated_data['unit2'] = null;
        }

        if ($this->request->getPost('unit2') != null && $this->request->getPost('unit2') !== '') {
            $unit1 = $this->unitModel->where('name', $this->request->getPost('unit1'))->get()->getFirstRow('array');
            $unit2 = $this->unitModel->where('name', $this->request->getPost('unit2'))->get()->getFirstRow('array');

            if ($unit1 != null && $unit2 != null) {
                // §7, §137: salinan ketujuh rumus rasio dulu ada di sini,
                // lengkap dengan empat cabang yang saling mencerminkan. Rumusnya
                // memang benar — tetapi benar di tujuh tempat berarti tujuh
                // tempat yang harus ikut berubah setiap kali aturannya berubah.
                try {
                    // Faktor dihitung sekali dari 1 satuan, lalu dipakai untuk
                    // kuantitas maupun harga. Harga per satuan bergerak
                    // BERLAWANAN dengan kuantitas: 1 kg = 1000 gram berarti
                    // Rp20.000/kg = Rp20/gram (§11, §12).
                    $factor = \App\Support\ServiceFactory::unitConversionService()
                        ->convertByUnitIds(1.0, (int) $unit1['id'], (int) $unit2['id']);
                } catch (\App\Exceptions\BusinessRuleException $e) {
                    return redirect()->back()->with('error', $e->getMessage());
                }

                $updated_data['quantity_ordered2'] = (float) $this->request->getPost('quantity_ordered') * $factor;
                $updated_data['unit2']             = $unit2['name'];

                $price2 = $factor != 0.0 ? $materialTransactionPrice / $factor : $materialTransactionPrice;

                // Hanya baris LEGACY (belum bersnapshot) yang membaca `price2`
                // — lihat `app/Views/pdf/po_material.php`. Untuk baris
                // bersnapshot, nilai komersialnya datang dari blok re-quote di
                // bawah, dan kolom ini tidak dipakai sama sekali.
                $this->materialTransactionModel
                    ->where('transaction_id', $materialOrder['purchase_order_id'])
                    ->where('material_id', $materialOrderDetail['material_id'])
                    ->set(['price2' => $price2])
                    ->update();
            }
        }

        // Nilai komersial dihitung ulang atas kuantitas yang BARU.
        //
        // Tanpa ini `pricing_qty` dan `total_price` tertinggal pada kuantitas
        // lama, sehingga PDF menampilkan QTY baru bersama AMOUNT lama — baris
        // yang tidak pernah cocok dengan dirinya sendiri.
        //
        // Yang dihitung ulang HANYA baris yang masih draft: `$statusSj >= 1` di
        // atas sudah menolak semua penyuntingan setelah PO tersimpan, jadi
        // dokumen yang sudah terbit tetap tidak tersentuh (§14, §67).
        //
        // Satuan harga (`pricing_unit_id`) dan harga satuannya
        // (`unit_price_snapshot`) DIPERTAHANKAN apa adanya: mengganti satuan
        // tampilan bukan alasan untuk mengubah kesepakatan harga. Satuan
        // transaksinya pun tetap `unit1` — `unit2` hanya satuan tampilan dan
        // `quantity_ordered2` semata turunannya.
        $pricingUnitId = $materialOrderDetail['pricing_unit_id'] ?? null;
        $snapshotPrice = $materialOrderDetail['unit_price_snapshot'] ?? null;

        if ($pricingUnitId !== null && $snapshotPrice !== null) {
            $repriced = \App\Support\ServiceFactory::materialOrderDetailRepository()->priceLine(
                materialId: (int) $materialOrderDetail['material_id'],
                quantityOrdered: (float) $qtyOrdered,
                unitName: (string) ($materialOrderDetail['unit1'] ?? ''),
                unitPrice: (float) $snapshotPrice,
                pricingUnitId: (int) $pricingUnitId,
            );

            // Kosong berarti konversinya gagal dan kegagalannya sudah dicatat
            // repository. Nilai lama dibiarkan — lebih baik angka lama yang
            // jelas asalnya daripada angka baru yang belum tentu benar.
            $updated_data += $repriced;
        }

        try {
            $this->materialOrderDetailModel->update($materialOrderDetail['id'], $updated_data);

            return redirect()->back()->with('success', 'Material order updated successfully!');

        } catch (\Exception $e) {
            log_message('error', 'Material order update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error updating material order: ' . $e->getMessage());
        }
    }

    public function update_receive($id)
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        // $id = material_order_details.id (fallback ke header id untuk view lama).
        // §5: barisnya diselesaikan lebih dulu — lihat catatan di `update()`.
        $materialOrderDetail = $this->resolveOrderDetail($id);

        if ($denied = $this->denyUnlessOwns(
            'material_order',
            $materialOrderDetail['material_order_id'] ?? null,
            'dashboard.material_orders',
        )) {
            return $denied;
        }

        $updated_data['quantity_received'] = $this->request->getPost('quantity_received');
        $updated_data['notes_received'] = $this->request->getPost('notes_received');

        try {
            $this->materialOrderDetailModel->update($materialOrderDetail['id'], $updated_data);

            // §69 menyebut "receipt discrepancies" dan "approved qty change"
            // sebagai perubahan yang WAJIB diaudit. Layar ini menulis langsung
            // ke qty diterima — angka yang menentukan sisa kewajiban IRC (§26)
            // — dan sebelumnya tidak meninggalkan jejak sama sekali: siapa,
            // dari berapa, menjadi berapa, tidak terjawab.
            \App\Support\ServiceFactory::auditService()->record(
                action: 'UPDATE_RECEIVED_QTY',
                entityType: 'material_order_detail',
                entityId: (int) $materialOrderDetail['id'],
                before: $materialOrderDetail,
                after: array_merge($materialOrderDetail, $updated_data),
                reason: 'Qty diterima disunting manual lewat layar Material Order.',
            );

            return redirect()->back()->with('success', 'Material receive updated successfully!');
        } catch (\Exception $e) {
            log_message('error', 'Material receive update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error updating material receive: ' . $e->getMessage());
        }
    }

    public function updateStatus($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('material_order', $id, 'dashboard.material_orders')) {
            return $denied;
        }
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $status = $this->request->getPost('status');
        $approvedBy = session()->get('user_id');

        try {
            $result = $this->materialOrderModel->updateStatus($id, $status, $approvedBy);

            if ($result) {
                
                if ($status === 'ordered') {
                    $this->materialOrderDetailModel
                        ->where('material_order_id', $id)
                        ->set('status', 'ordered')
                        ->update();
                }

                return redirect()->back()->with('success', 'Status updated successfully!');
            } else {
                return redirect()->back()->with('error', 'Failed to update status');
            }

        } catch (\Exception $e) {
            log_message('error', 'Material order status update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error updating status: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('material_order', $id, 'dashboard.material_orders')) {
            return $denied;
        }
        $materialOrder = $this->materialOrderModel->find($id);
        if (!$materialOrder) {
            return redirect()->route('dashboard.material_orders')->with('error', 'Material order not found');
        }

        if ($materialOrder['status'] !== 'pending') {
            return redirect()->back()->with('error', 'Only pending orders can be deleted');
        }

        try {
            $this->materialOrderModel->transStart();

            
            $this->materialOrderDetailModel->where('material_order_id', $id)->delete();
            
            
            $this->materialOrderModel->delete($id);

            $this->materialOrderModel->transComplete();

            return redirect()->route('dashboard.material_orders')->with('success', 'Material order deleted successfully!');

        } catch (\Exception $e) {
            log_message('error', 'Material order delete error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error deleting material order: ' . $e->getMessage());
        }
    }

    
    public function createReceipt($materialOrderId)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('material_order', $materialOrderId, 'dashboard.material_orders')) {
            return $denied;
        }
        $materialOrder = $this->materialOrderModel->getMaterialOrderWithDetails($materialOrderId);
        
        if (!$materialOrder) {
            return redirect()->route('dashboard.material_orders')->with('error', 'Material order not found');
        }

        if ($materialOrder['status'] !== 'ordered') {
            return redirect()->back()->with('error', 'Only ordered materials can be received');
        }

        return view('material_orders/create_receipt', [
            'materialOrder' => $materialOrder
        ]);
    }

    public function saveReceipt($materialOrderId)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('material_order', $materialOrderId, 'dashboard.material_orders')) {
            return $denied;
        }
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        try {
            $this->materialReceiptModel->transStart();

            
            $receiptData = [
                'material_order_id' => $materialOrderId,
                'receipt_date' => $this->request->getPost('receipt_date'),
                'received_by' => session()->get('user_id'),
                'notes' => $this->request->getPost('notes'),
                'status' => 'pending'
            ];

            $receiptId = $this->materialReceiptModel->insert($receiptData);

            
            $detailIds = $this->request->getPost('detail_id');
            $quantitiesReceived = $this->request->getPost('quantity_received');
            $qualityStatuses = $this->request->getPost('quality_status');
            $detailNotes = $this->request->getPost('detail_notes');

            $allCompleted = true;

            for ($i = 0; $i < count($detailIds); $i++) {
                $quantityReceived = (float) $quantitiesReceived[$i];
                
                if ($quantityReceived > 0) {
                    $receiptDetailData = [
                        'material_receipt_id' => $receiptId,
                        'material_order_detail_id' => $detailIds[$i],
                        'quantity_received' => $quantityReceived,
                        'quality_status' => $qualityStatuses[$i],
                        'notes' => $detailNotes[$i] ?? null
                    ];

                    $this->materialReceiptDetailModel->insert($receiptDetailData);
                }

                
                $orderDetail = $this->materialOrderDetailModel->find($detailIds[$i]);
                if ($orderDetail && $orderDetail['status'] !== 'completed') {
                    $allCompleted = false;
                }
            }

            
            $receiptStatus = $allCompleted ? 'completed' : 'partial';
            $this->materialReceiptModel->update($receiptId, ['status' => $receiptStatus]);

            
            if ($allCompleted) {
                $this->materialOrderModel->update($materialOrderId, ['status' => 'delivered']);
            }

            $this->materialReceiptModel->transComplete();

            return redirect()->route('dashboard.material_orders.view', $materialOrderId)
                          ->with('success', 'Material receipt created successfully!');

        } catch (\Exception $e) {
            log_message('error', 'Material receipt creation error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error creating receipt: ' . $e->getMessage());
        }
    }

    public function viewReceipt($id)
    {

        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('material_receipt', $id, 'dashboard.material_orders')) {
            return $denied;
        }
        $receipt = $this->materialReceiptModel->getReceiptWithDetails($id);
        
        if (!$receipt) {
            return redirect()->route('dashboard.material_orders')->with('error', 'Receipt not found');
        }

        return view('material_orders/view_receipt', [
            'receipt' => $receipt
        ]);
    }

    
    public function getUnitConversions()
    {
        $unitName = $this->request->getGet('unit_name');
        if (!$unitName) {
            return $this->response->setJSON(['success' => false, 'message' => 'unit_name required']);
        }

        $unit = $this->unitModel->where('name', $unitName)->first();
        if (!$unit) {
            return $this->response->setJSON(['success' => true, 'data' => []]);
        }
        $unitId = $unit['id'];

        $db = \Config\Database::connect();

        $c1 = $db->table('unit_conversions uc')
            ->select('u.id as target_unit_id, u.name as target_unit_name, uc.ratio as ratio_from, uc.ratio2 as ratio_to')
            ->join('units u', 'u.id = uc.unit_id2')
            ->where('uc.unit_id', $unitId)
            ->get()->getResultArray();

        $c2 = $db->table('unit_conversions uc')
            ->select('u.id as target_unit_id, u.name as target_unit_name, uc.ratio2 as ratio_from, uc.ratio as ratio_to')
            ->join('units u', 'u.id = uc.unit_id')
            ->where('uc.unit_id2', $unitId)
            ->get()->getResultArray();

        $data = array_map(fn($r) => array_merge($r, [
            'description' => $r['ratio_from'] . ' : ' . $r['ratio_to']
        ]), array_merge($c1, $c2));

        return $this->response->setJSON(['success' => true, 'data' => $data]);
    }

    public function reports()
    {
        $dateFrom = $this->request->getGet('date_from') ?? date('Y-m-01');
        $dateTo = $this->request->getGet('date_to') ?? date('Y-m-t');
        
        $materialOrders = $this->materialOrderModel
            ->select('material_orders.*, purchase_orders.po_number')
            ->join('purchase_orders', 'purchase_orders.id = material_orders.purchase_order_id', 'left')
            ->where('material_orders.order_date >=', $dateFrom)
            ->where('material_orders.order_date <=', $dateTo)
            ->orderBy('material_orders.order_date', 'DESC')
            ->findAll();

        $stats = [
            'total_orders' => count($materialOrders),
            'total_amount' => array_sum(array_column($materialOrders, 'total_amount')),
            'pending_orders' => count(array_filter($materialOrders, function($order) {
                return $order['status'] === 'pending';
            })),
            'completed_orders' => count(array_filter($materialOrders, function($order) {
                return $order['status'] === 'delivered';
            }))
        ];

        return view('material_orders/reports', [
            'materialOrders' => $materialOrders,
            'stats' => $stats,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo
        ]);
    }
}