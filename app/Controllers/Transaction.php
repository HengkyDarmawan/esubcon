<?php

namespace App\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use App\Models\ProductModel;
use App\Models\UnitModel;
use App\Models\BomModel;
use App\Models\MaterialModel;
use App\Models\MaterialOrderModel;
use App\Models\MaterialOrderDetailModel;
use CodeIgniter\HTTP\ResponseInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Transaction extends BaseController
{
    protected $purchaseOrderModel;
    protected $purchaseOrderDetailModel;
    protected $productModel;
    protected $unitModel;
    protected $bomModel;
    protected $materialModel;
    protected $materialOrderModel;
    protected $materialOrderDetailModel;

    public function __construct()
    {
        $this->purchaseOrderModel = new PurchaseOrder();
        $this->purchaseOrderDetailModel = new PurchaseOrderDetail();
        $this->productModel = new ProductModel();
        $this->unitModel = new UnitModel();
        $this->bomModel = new BomModel();
        $this->materialModel = new MaterialModel();
        $this->materialOrderModel = new MaterialOrderModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
    }

    public function index()
    {
        $perPage = $this->request->getGet('per_page') ?? 20;
        $search = $this->request->getGet('search');
        
        $builder = $this->purchaseOrderModel;
        
        if ($search) {
            $builder->like('po_number', $search)
                   ->orLike('pr_number', $search)
                   ->orLike('buyer_name', $search);
        }
        
        $transactions = $builder->orderBy('created_at', 'DESC')->paginate($perPage);
        $pager = $this->purchaseOrderModel->pager;
        
        $stats = $this->purchaseOrderModel->getPOStats();
        
        return view('transactions/index', [
            'transactions' => $transactions,
            'pager' => $pager,
            'stats' => $stats,
            'search' => $search
        ]);
    }

    public function import()
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $file = $this->request->getFile('excel_file');
        
        if (!$file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Please select a valid Excel file');
        }

        $allowedMimes = [
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/excel'
        ];

        if (!in_array($file->getMimeType(), $allowedMimes)) {
            return redirect()->back()->with('error', 'Only Excel files are allowed');
        }

        try {
            $spreadsheet = IOFactory::load($file->getTempName());
            $worksheet = $spreadsheet->getActiveSheet();
            $data = $worksheet->toArray();

            $parsedData = $this->parseExcelData($data);
            
            if (empty($parsedData['details'])) {
                return redirect()->back()->with('error', 'No valid data found in the Excel file');
            }

            session()->set('import_data', $parsedData);
            
            return view('transactions/preview', [
                'data' => $parsedData
            ]);

        } catch (\Exception $e) {
            log_message('error', 'Excel import error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error processing Excel file: ' . $e->getMessage());
        }
    }

    protected function parseExcelData($data)
    {
        $header = [];
        $details = [];
        $rowIndex = 0;

        foreach ($data as $row) {
            $rowIndex++;
            
            if (empty(array_filter($row))) {
                continue;
            }

            if (strpos($row[0] ?? '', 'No.') !== false && strpos($row[1] ?? '', 'Tanggal') !== false) {
                if (isset($row[2])) {
                    $header['po_number'] = trim($row[2]);
                }
                if (isset($row[3])) {
                    $header['po_date'] = $this->parseDate($row[3]);
                }
                continue;
            }

            if (strpos($row[0] ?? '', 'PR No.') !== false) {
                if (isset($row[2])) {
                    $header['pr_number'] = trim($row[2]);
                }
                continue;
            }

            if (strpos($row[0] ?? '', 'Vendor') !== false) {
                $vendorInfo = '';
                for ($i = 1; $i < count($row); $i++) {
                    if (!empty($row[$i])) {
                        $vendorInfo .= $row[$i] . ' ';
                    }
                }
                $header['buyer_name'] = trim($vendorInfo);
                continue;
            }

            if (strpos($row[0] ?? '', 'Pengiriman ke') !== false || strpos($row[0] ?? '', 'Delivery to') !== false) {
                $deliveryAddress = '';
                for ($i = 1; $i < count($row); $i++) {
                    if (!empty($row[$i])) {
                        $deliveryAddress .= $row[$i] . ' ';
                    }
                }
                $header['delivery_address'] = trim($deliveryAddress);
                continue;
            }

            if (strpos($row[0] ?? '', 'Pembayaran') !== false || strpos($row[0] ?? '', 'Payment Term') !== false) {
                if (isset($row[1])) {
                    $header['payment_terms'] = trim($row[1]);
                }
                continue;
            }

            if (count($row) >= 7 && !empty($row[0])) {
                if (stripos($row[0], 'KODE') !== false || stripos($row[1], 'NAMA') !== false) {
                    continue;
                }

                $product = $this->productModel->where('code', trim($row[0]))->first();

                if ($product) {
                    $detail = [
                        'product_id'   => $product['id'],
                        'product_code' => $product['code'],
                        'product_name' => $product['name'],
                        'unit'         => $this->unitModel->find($product['unit_id'])['name'],
                        'unit_id'         => $product['unit_id'],
                        'quantity'     => $this->parseNumber($row[3] ?? 0),
                        'delivery_schedule' => $this->parseDate($row[4] ?? ''),
                        'price'        => $this->parseNumber($row[5] ?? 0),
                        'total'        => $this->parseNumber($row[6] ?? 0),
                        'stock'  => $this->checkProductStock($product['id'], $this->parseNumber($row[3] ?? 0))
                    ];

                    if ($detail['quantity'] > 0) {
                        $details[] = $detail;
                    }
                }
            }
            
            if (strpos($row[0] ?? '', 'Total Harga') !== false || strpos($row[0] ?? '', 'Total Price Before Tax') !== false) {
                if (isset($row[1])) {
                    $header['subtotal'] = $this->parseNumber($row[1]);
                }
            }

            if (strpos($row[0] ?? '', 'P P N') !== false || strpos($row[0] ?? '', 'V A T') !== false) {
                if (isset($row[1])) {
                    $header['tax_amount'] = $this->parseNumber($row[1]);
                }
            }

            if (strpos($row[0] ?? '', 'Jumlah') !== false && strpos($row[0] ?? '', 'Total') !== false) {
                if (isset($row[1])) {
                    $header['total_amount'] = $this->parseNumber($row[1]);
                }
            }
        }

        $header['po_date'] = $header['po_date'] ?? date('Y-m-d');
        $header['currency'] = $header['currency'] ?? 'IDR';
        $header['tax_percentage'] = $header['tax_percentage'] ?? 11.00;
        $header['status'] = 'draft';
        $header['is_draft'] = true;

        return [
            'header' => $header,
            'details' => $details
        ];
    }

    protected function checkProductStock($productId, $quantity)
    {
        $product = $this->productModel->find($productId);

        $minus = 0;
        if ($product['quantity'] < $quantity) {
            $minus = $quantity - $product['quantity'];
        }

        $bom = $this->bomModel->where('product_id', $productId)->get()->getResultArray();

        $materials = [];

        if ($bom && $minus > 0) {
            foreach ($bom as $b) {
                $materialNeeds = $b['material_quantity'] * $minus;
                $availableMaterial = $this->materialModel->where('id', $b['material_id'])->first()['quantity'];
                $minusMaterial = 0;

                if ($availableMaterial < $materialNeeds) {
                    $minusMaterial = $materialNeeds - $availableMaterial;
                }

                $materials[] = [
                    'material_id' => $b['material_id'],
                    'material_name' => $this->materialModel->find($b['material_id'])['name'],
                    'needs' => $materialNeeds,
                    'available' => $availableMaterial,
                    'minus' => $minusMaterial
                ];
            }
        }

        return [
            'available' => $product['quantity'],
            'required' => $quantity,
            'minus' => [
                'quantity' => $minus,
                'materials' => $materials
            ]
        ];
    }
    
    protected function parseDate($dateString)
    {
        if (empty($dateString)) {
            return null;
        }

        $formats = ['d/m/Y', 'Y-m-d', 'm/d/Y', 'd-m-Y'];
        
        foreach ($formats as $format) {
            $date = \DateTime::createFromFormat($format, trim($dateString));
            if ($date !== false) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    protected function parseNumber($value)
    {
        if (empty($value)) {
            return 0;
        }

        $cleaned = preg_replace('/[^\d.,]/', '', $value);
        $cleaned = str_replace(',', '', $cleaned);
        
        return (float) $cleaned;
    }

    public function save()
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $importData = session()->get('import_data');
        if (!$importData) {
            return redirect()->route('dashboard.transactions')->with('error', 'No import data found. Please import again.');
        }

        $action = $this->request->getPost('action');
        $isDraft = ($action === 'save_draft');

        try {
            $this->purchaseOrderModel->transStart();

            $headerData = $importData['header'];
            $headerData['is_draft'] = $isDraft;
            $headerData['status'] = $isDraft ? 'draft' : 'pending';

            $poId = $this->purchaseOrderModel->insert($headerData);
            
            if (!$poId) {
                throw new \Exception('Failed to create purchase order');
            }

            $needMaterialOrder = false;
            
            foreach ($importData['details'] as $detail) {
                $product = $this->findOrCreateProduct($detail);
                
                $detailData = [
                    'purchase_order_id' => $poId,
                    'product_id' => $product['id'],
                    'quantity' => $detail['quantity'],
                    'delivery_schedule' => $detail['delivery_schedule'],
                    'status' => 'pending'
                ];

                $this->purchaseOrderDetailModel->insert($detailData);
                
                
                if ($detail['stock']['minus']['quantity'] > 0 && !empty($detail['stock']['minus']['materials'])) {
                    foreach ($detail['stock']['minus']['materials'] as $material) {
                        if ($material['minus'] > 0) {
                            $needMaterialOrder = true;
                            break;
                        }
                    }
                }
            }

            
            if ($needMaterialOrder && !$isDraft) {
                $this->createMaterialOrder($poId, $importData['details']);
            }

            $this->purchaseOrderModel->transComplete();

            if ($this->purchaseOrderModel->transStatus() === false) {
                throw new \Exception('Transaction failed');
            }
            
            session()->remove('import_data');

            $message = $isDraft ? 'Purchase Order saved as draft successfully!' : 'Purchase Order created successfully!';
            if ($needMaterialOrder && !$isDraft) {
                $message .= ' Material order has been created automatically.';
            }
            
            return redirect()->route('dashboard.transactions')->with('success', $message);

        } catch (\Exception $e) {
            log_message('error', 'Transaction save error: ' . $e->getMessage());
            return redirect()->route('dashboard.transactions')->with('error', 'Error saving transaction: ' . $e->getMessage());
        }
    }

    protected function createMaterialOrder($purchaseOrderId, $details)
    {
        log_message('info', 'Creating material order for PO ' . $purchaseOrderId);
        
        $materialNeeds = $this->materialOrderDetailModel->getMaterialNeedsByPO($purchaseOrderId);
        
        if (empty($materialNeeds)) {
            return;
        }

        
        $materialOrderData = [
            'purchase_order_id' => $purchaseOrderId,
            'order_date' => date('Y-m-d'),
            'status' => 'pending',
            'created_by' => session()->get('user_id') ?? 1,
            'notes' => 'Auto-generated from PO due to material shortage'
        ];

        $db = \Config\Database::connect();

        $materialOrderId = $this->materialOrderModel->insert($materialOrderData);
        if (!$materialOrderId) {
            $dbError = $db->error();   
            log_message('error', 'DB Insert Error: ' . json_encode($dbError));
        }

        
        $totalAmount = 0;
        foreach ($materialNeeds as $materialNeed) {
            $detailData = [
                'material_order_id' => $materialOrderId,
                'material_id' => $materialNeed['material_id'],
                'product_id' => $materialNeed['product_id'],
                'quantity_needed' => $materialNeed['quantity_needed'],
                'quantity_ordered' => $materialNeed['quantity_ordered'],
                'unit_price' => 0,
                'total_price' => 0,
                'status' => 'pending'
            ];

            $this->materialOrderDetailModel->insert($detailData);
        }

        return $materialOrderId;
    }

    protected function findOrCreateProduct($detail)
    {
        $product = $this->productModel->where('code', $detail['product_code'])->first();
        
        if (!$product) {
            $productData = [
                'code' => $detail['product_code'],
                'name' => $detail['product_name'],
                'unit_id' => $detail['unit_id'],
                'is_active' => true
            ];

            $productId = $this->productModel->insert($productData);
            return $this->productModel->find($productId);
        }

        return $product;
    }

    public function view($id)
    {
        $transaction = $this->purchaseOrderModel->getPOWithDetails($id);
        
        if (empty($transaction)) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        $materialOrders = [];
        if ($transaction['status'] != 'draft') {
            $materialOrders = $this->materialOrderModel->getOrdersByPO($id);
        }

        return view('transactions/view', [
            'transaction' => $transaction,
            'materialOrders' => $materialOrders
        ]);
    }

    public function createMaterialOrderManual($id)
    {
        $transaction = $this->purchaseOrderModel->find($id);
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        try {
            $details = $this->purchaseOrderDetailModel->where('purchase_order_id', $id)->findAll();
            $materialOrderId = $this->createMaterialOrder($id, $details);
            
            if ($materialOrderId) {
                return redirect()->back()->with('success', 'Material order created successfully!');
            } else {
                return redirect()->back()->with('info', 'No material shortage found for this purchase order.');
            }

        } catch (\Exception $e) {
            log_message('error', 'Manual material order creation error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error creating material order: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $transaction = $this->purchaseOrderModel->find($id);
        $details = $this->purchaseOrderDetailModel->getDetailsWithProducts($id);
        
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        return view('transactions/edit', [
            'transaction' => $transaction,
            'details' => $details
        ]);
    }

    public function update($id)
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $transaction = $this->purchaseOrderModel->find($id);
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        try {
            $data = [
                'po_date' => $this->request->getPost('po_date'),
                'delivery_schedule' => $this->request->getPost('delivery_date'),
                'delivery_address' => $this->request->getPost('delivery_address'),
                'payment_terms' => $this->request->getPost('payment_terms'),
                'buyer_name' => $this->request->getPost('buyer_name'),
                'buyer_detail' => $this->request->getPost('buyer_detail'),
                'notes' => $this->request->getPost('notes')
            ];

            $this->purchaseOrderModel->update($id, $data);

            return redirect()->route('dashboard.transactions')->with('success', 'Transaction updated successfully!');

        } catch (\Exception $e) {
            log_message('error', 'Transaction update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error updating transaction: ' . $e->getMessage());
        }
    }

    public function delete($id)
    {
        $transaction = $this->purchaseOrderModel->find($id);
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        try {
            $this->purchaseOrderModel->transStart();

            $this->purchaseOrderDetailModel->where('purchase_order_id', $id)->delete();
            
            $this->purchaseOrderModel->delete($id);

            $this->purchaseOrderModel->transComplete();

            return redirect()->route('dashboard.transactions')->with('success', 'Transaction deleted successfully!');

        } catch (\Exception $e) {
            log_message('error', 'Transaction delete error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error deleting transaction: ' . $e->getMessage());
        }
    }

    public function updateStatus($id)
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $status = $this->request->getPost('status');
        $result = $this->purchaseOrderModel->updateStatus($id, $status);

        if ($result) {
            return redirect()->back()->with('success', 'Status updated successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to update status');
        }
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        
        $sheet->setCellValue('A1', 'PURCHASE ORDER');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
        
        
        $sheet->setCellValue('A2', 'PT. IRC INOAC INDONESIA');
        $sheet->setCellValue('A3', 'Jl. Hayam Wuruk No.8 Wisma Hayam Wuruk Lt. 7');
        $sheet->setCellValue('A4', 'Telepon : (021) 3500909, Factory : (021) 5903929');
        
        
        $sheet->setCellValue('A6', 'No.');
        $sheet->setCellValue('B6', 'Tanggal/Date');
        $sheet->setCellValue('C6', '251003732');
        $sheet->setCellValue('D6', '25/08/2025');
        
        $sheet->setCellValue('A7', 'PR No.');
        $sheet->setCellValue('C7', '250004047');
        
        $sheet->setCellValue('A8', 'Vendor');
        $sheet->setCellValue('B8', 'YONGAN INDOMAJU,PT');
        
        $sheet->setCellValue('A9', 'Pengiriman ke/Delivery to');
        $sheet->setCellValue('B9', 'KOMPLEKS INDUSTRI GAJAH TUNGGAL, Kebon Kelapa Gambir Jakarta Pusat DKI Jakarta 10120');
        
        $sheet->setCellValue('A10', 'Pembayaran/Payment Term');
        $sheet->setCellValue('B10', '30 days');

        
        $sheet->setCellValue('A12', 'KODE BARANG/CODE ITEMS');
        $sheet->setCellValue('B12', 'NAMA BARANG / DESCRIPTION');
        $sheet->setCellValue('C12', 'SATUAN/UNIT');
        $sheet->setCellValue('D12', 'KWANTUM/QUANTITY');
        $sheet->setCellValue('E12', 'SCHEDULE PENERIMAAN/DELIVERY');
        $sheet->setCellValue('F12', 'HARGA SATUAN/PRICE/UNIT');
        $sheet->setCellValue('G12', 'JUMLAH/TOTAL PRICE');

        
        $sampleData = [
            ['FCS-613.0', 'WV17670-RUBBER FOOT', 'PIECE', '9800', '30/09/2025', '2398.00', '23500400.00'],
            ['FCS-662.1', 'ZS74820-RUBBER SHEET F', 'PIECE', '2000', '30/09/2025', '1191.00', '2382000.00'],
            ['FCS-663.1', 'ZS74830-RUBBER SHEET R', 'PIECE', '2000', '30/09/2025', '1152.00', '2304000.00'],
            ['FCS-895.1', 'KEY WEIGHT W KBFD-0225', 'PIECE', '99000', '30/09/2025', '582.00', '57618000.00'],
            ['FCS-896.1', 'KEY WEIGHT B KBFD-0226', 'PIECE', '70000', '30/09/2025', '523.00', '36610000.00']
        ];

        $row = 13;
        foreach ($sampleData as $data) {
            $sheet->setCellValue('A' . $row, $data[0]);
            $sheet->setCellValue('B' . $row, $data[1]);
            $sheet->setCellValue('C' . $row, $data[2]);
            $sheet->setCellValue('D' . $row, $data[3]);
            $sheet->setCellValue('E' . $row, $data[4]);
            $sheet->setCellValue('F' . $row, $data[5]);
            $sheet->setCellValue('G' . $row, $data[6]);
            $row++;
        }

        
        $totalRow = $row + 2;
        $sheet->setCellValue('F' . $totalRow, 'Total Harga/Total Price Before Tax');
        $sheet->setCellValue('G' . $totalRow, '1308354630.00');
        
        $sheet->setCellValue('F' . ($totalRow + 1), 'P P N / V A T');
        $sheet->setCellValue('G' . ($totalRow + 1), '143919009.30');
        
        $sheet->setCellValue('F' . ($totalRow + 2), 'Jumlah / Total');
        $sheet->setCellValue('G' . ($totalRow + 2), '1452273639.30');

        
        $sheet->getColumnDimension('A')->setWidth(15);
        $sheet->getColumnDimension('B')->setWidth(35);
        $sheet->getColumnDimension('C')->setWidth(10);
        $sheet->getColumnDimension('D')->setWidth(15);
        $sheet->getColumnDimension('E')->setWidth(15);
        $sheet->getColumnDimension('F')->setWidth(15);
        $sheet->getColumnDimension('G')->setWidth(15);

        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'color' => ['rgb' => 'E0E0E0']
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
                ]
            ]
        ];
        $sheet->getStyle('A12:G12')->applyFromArray($headerStyle);

        $writer = new Xlsx($spreadsheet);
        
        $filename = 'PO_Template_' . date('Y-m-d') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function cancelImport()
    {
        session()->remove('import_data');
        return redirect()->to(route_to('dashboard.transactions'))->with('success', 'Import cancelled successfully!');
    }
}