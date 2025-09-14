<?php

namespace App\Controllers;

use App\Models\MaterialOrderModel;
use App\Models\MaterialOrderDetailModel;
use App\Models\MaterialReceiptModel;
use App\Models\MaterialReceiptDetailModel;
use App\Models\MaterialModel;
use App\Models\PurchaseOrder;
use App\Models\Transactions;

class MaterialOrder extends BaseController
{
    protected $materialOrderModel;
    protected $materialOrderDetailModel;
    protected $materialReceiptModel;
    protected $materialReceiptDetailModel;
    protected $materialModel;
    protected $purchaseOrderModel;
    protected $transactionModel;

    public function __construct()
    {
        $this->materialOrderModel = new MaterialOrderModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
        $this->materialReceiptModel = new MaterialReceiptModel();
        $this->materialReceiptDetailModel = new MaterialReceiptDetailModel();
        $this->materialModel = new MaterialModel();
        $this->purchaseOrderModel = new PurchaseOrder();
        $this->transactionModel = new Transactions();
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

    public function update($id)
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $materialOrder = $this->materialOrderModel->find($id);
        if (!$materialOrder) {
            return redirect()->route('dashboard.material_orders')->with('error', 'Material order not found');
        }

        if ($materialOrder['status'] !== 'pending') {
            return redirect()->back()->with('error', 'Only pending orders can be updated');
        }

        try {
            $this->materialOrderModel->transStart();

            
            $headerData = [
                'supplier_name' => $this->request->getPost('supplier_name'),
                'supplier_contact' => $this->request->getPost('supplier_contact'),
                'expected_delivery' => $this->request->getPost('expected_delivery'),
                'notes' => $this->request->getPost('notes')
            ];

            $this->materialOrderModel->update($id, $headerData);

            
            $detailIds = $this->request->getPost('detail_id');
            $quantities = $this->request->getPost('quantity_ordered');
            $unitPrices = $this->request->getPost('unit_price');

            $totalAmount = 0;

            for ($i = 0; $i < count($detailIds); $i++) {
                $quantity = (float) $quantities[$i];
                $unitPrice = (float) $unitPrices[$i];
                $totalPrice = $quantity * $unitPrice;
                $totalAmount += $totalPrice;

                $this->materialOrderDetailModel->update($detailIds[$i], [
                    'quantity_ordered' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice
                ]);
            }

            
            $this->materialOrderModel->update($id, ['total_amount' => $totalAmount]);

            $this->materialOrderModel->transComplete();

            return redirect()->route('dashboard.material_orders')->with('success', 'Material order updated successfully!');

        } catch (\Exception $e) {
            log_message('error', 'Material order update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error updating material order: ' . $e->getMessage());
        }
    }

    public function updateStatus($id)
    {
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
        $receipt = $this->materialReceiptModel->getReceiptWithDetails($id);
        
        if (!$receipt) {
            return redirect()->route('dashboard.material_orders')->with('error', 'Receipt not found');
        }

        return view('material_orders/view_receipt', [
            'receipt' => $receipt
        ]);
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