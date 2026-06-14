<?php

namespace App\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use App\Models\Transactions;
use App\Models\TransactionDetail;
use App\Models\ProductModel;
use App\Models\SubconModel;
use App\Models\UnitModel;
use App\Models\UnitConversionModel;
use App\Models\BomModel;
use App\Models\MaterialModel;
use App\Models\MaterialOrderModel;
use App\Models\MaterialOrderDetailModel;
use App\Models\MaterialTransactionModel;
use App\Models\ProductTransactionModel;
use App\Models\PricelistModel;

use App\Models\MainProductModel;
use App\Models\MainProductDetailModel;
use App\Models\MainPricelistModel;
use App\Models\MainPricelistDetailModel;
use App\Models\MainBomModel;
use App\Models\MainBomDetailModel;

use CodeIgniter\HTTP\ResponseInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Transaction extends BaseController
{
    protected $purchaseOrderModel;
    protected $purchaseOrderDetailModel;
    protected $transactionModel;
    protected $transactionDetailModel;
    protected $productModel;
    protected $unitModel;
    protected $unitConversionModel;
    protected $bomModel;
    protected $materialModel;
    protected $materialOrderModel;
    protected $materialOrderDetailModel;
    protected $subconModel;
    protected $materialTransactionModel;
    protected $productTransactionModel;
    protected $pricelistModel;
    
    protected $mainProductModel;
    protected $mainProductDetailModel;
    protected $mainPricelistModel;
    protected $mainPricelistDetailModel;
    protected $mainBomModel;
    protected $mainBomDetailModel;

    public function __construct()
    {
        $this->purchaseOrderModel = new PurchaseOrder();
        $this->purchaseOrderDetailModel = new PurchaseOrderDetail();
        $this->transactionModel = new Transactions();
        $this->transactionDetailModel = new TransactionDetail();
        $this->productModel = new ProductModel();
        $this->unitModel = new UnitModel();
        $this->unitConversionModel = new UnitConversionModel();
        $this->bomModel = new BomModel();
        $this->materialModel = new MaterialModel();
        $this->materialOrderModel = new MaterialOrderModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
        $this->subconModel = new SubconModel();
        $this->materialTransactionModel = new MaterialTransactionModel();
        $this->productTransactionModel = new ProductTransactionModel();
        $this->pricelistModel = new PricelistModel();
        
        $this->mainProductModel = new MainProductModel();
        $this->mainProductDetailModel = new MainProductDetailModel();
        $this->mainPricelistModel = new MainPricelistModel();
        $this->mainPricelistDetailModel = new MainPricelistDetailModel();
        $this->mainBomModel = new MainBomModel();
        $this->mainBomDetailModel = new MainBomDetailModel();
    }

    public function index()
    {
        $perPage = $this->request->getGet('per_page') ?? 20;
        $search = $this->request->getGet('search');
        
        $dateFrom = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo = $this->request->getGet('date_to') ?: date('Y-m-t');
        
        $builder = $this->transactionModel;
        
        if ($search) {
            $builder = $builder->like('code', $search)
                   ->orLike('date', $search)
                   ->orLike('name_sj', $search);
        }
        $builder = $builder->where('created_at >=', $dateFrom)
         ->where('created_at <=', $dateTo);

        if (session()->get('main') == 0) {
            $subconId = session()->get('subcon_id');
            $builder = $builder->where('subcon_id', $subconId);
        }
        
        $transactions = $builder->orderBy('created_at', 'DESC')->paginate($perPage);
        $pager = $this->transactionModel->pager;
        
        $stats = $this->transactionModel->getPOStats($dateFrom, $dateTo);
        
        return view('transactions/index', [
            'transactions' => $transactions,
            'pager' => $pager,
            'stats' => $stats,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function reports()
    {
        $perPage = $this->request->getGet('per_page') ?? 20;
        $search = $this->request->getGet('search');
        
        $builder = $this->transactionModel->where('status_sj', 3);
        
        if ($search) {
            $builder = $builder->groupStart()
                    ->like('code', $search)
                    ->orLike('date', $search)
                    ->orLike('vendor', $search)
                    ->groupEnd();
        }
        
        if (session()->get('main') == 0) {
            $subconId = session()->get('subcon_id');
            $builder = $builder->where('subcon_id', $subconId);
        }
        
        $transactions = $builder->orderBy('created_at', 'DESC')->paginate($perPage);
        $pager = $this->transactionModel->pager;
        
        return view('transactions/reports', [
            'transactions' => $transactions,
            'pager' => $pager,
            'search' => $search
        ]);
    }

    public function getDeliveries($transactionId)
    {
        try {
            $deliveryModel = new \App\Models\DeliveryProductModel();
            $deliveryDetailModel = new \App\Models\DeliveryProductDetailModel();
            
            $deliveries = $deliveryModel
                ->where('transaction_id', $transactionId)
                ->where('status', 'confirm')
                ->orderBy('date', 'DESC')
                ->findAll();
            
            foreach ($deliveries as &$delivery) {
                $details = $deliveryDetailModel
                    ->where('delivery_product_id', $delivery['id'])
                    ->findAll();
                
                $delivery['total_items'] = count($details);
            }
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $deliveries
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Error getting deliveries: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load deliveries: ' . $e->getMessage()
            ]);
        }
    }

    public function getDeliveryInvoice($deliveryId)
    {
        try {
            $deliveryModel = new \App\Models\DeliveryProductModel();
            $deliveryDetailModel = new \App\Models\DeliveryProductDetailModel();
            $secondProductModel = new \App\Models\SecondProductModel();
            $unitModel = new \App\Models\UnitModel();
            
            $delivery = $deliveryModel->find($deliveryId);
            
            if (!$delivery) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Delivery not found'
                ]);
            }
            
            if ($delivery['status'] !== 'confirm') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Delivery is not confirmed yet'
                ]);
            }
            
            $details = $deliveryDetailModel
                ->where('delivery_product_id', $deliveryId)
                ->findAll();
            $transaction = $this->transactionModel->where('id',$delivery['transaction_id'])->get()->getRowArray();
            $subcon = $this->subconModel->where('id',$transaction['subcon_id'])->get()->getRowArray();

            $delivery['subcon_name'] = $subcon['name'];
            $delivery['subcon_address'] = $subcon['address'];
            $delivery['subcon_phone'] = $subcon['phone'];
            
            foreach ($details as &$detail) {
                $product = $secondProductModel->find($detail['product_id']);
                $product_ori = $this->productModel->where('code', $product['code'])->where('subcon_id',$transaction['subcon_id'])->get()->getRowArray();

                // $data_pricelist = $this->pricelistModel
                // ->where('product_id',$product_ori['id'])
                // ->where('subcon_id',$transaction['subcon_id'])
                // ->where('start_date <=',$delivery['created_at'])
                // ->where('end_date >=',$delivery['created_at'])
                // ->get()->getRowArray();
                // echo json_encode($product_ori);die;

                $detail['price'] = $detail['price'];
                $detail['price_service'] = $detail['price_service'];
                
                if ($product) {
                    $detail['product_code'] = $product['code'];
                    $detail['product_name'] = $product['name'];
                    
                    $unit = $unitModel->find($product['unit_id']);
                    $detail['unit_name'] = $unit ? $unit['name'] : '-';

                } else {
                    $detail['product_code'] = '-';
                    $detail['product_name'] = '-';
                    $detail['unit_name'] = '-';
                }
                
                if (!isset($detail['qty_received'])) {
                    $detail['qty_received'] = 0;
                }
            }
            
            $delivery['details'] = $details;
            
            return $this->response->setJSON([
                'success' => true,
                'data' => $delivery
            ]);
            
        } catch (\Exception $e) {
            log_message('error', 'Error getting delivery invoice: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Failed to load invoice: ' . $e->getMessage()
            ]);
        }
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

            $product_null = '';
            foreach($parsedData['details'] as $val){
                if ($val['product'] == null) {
                    $product_null .= "Product ".$val['product_code']." not found <br>";
                }
            }
            if ($product_null != '') {
                return redirect()->back()->with('error', $product_null);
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
        $subcon_name = "";

        foreach ($data as $row) {
            if (empty(array_filter($row))) {
                continue;
            }

            if (strpos($row[0] ?? '', 'No :') !== false) {
                $header['code'] = explode(' : ', $row[0])[1];
                $header['vendor'] = explode('/', $row[0])[2];
                $subcon_name = str_replace('_', ' ', $header['vendor']);
                continue;
            }
            
            if (count($row) >= 8 && !empty($row[0])) {
                if (stripos(trim($row[0]), 'NO.') !== false) {
                    $header['date'] = explode(' : ', trim($row[4]))[1];
                    continue;
                }

                $subcon = $this->subconModel->where('code',$subcon_name)->first();
                if ($subcon == null) {
                    return [
                        'header' => $header,
                        'details' => $details,
                        'message' => 'Subcon '.$header['vendor'].' Not Found'
                    ];
                }

                $product = $this->mainProductModel->select("
                    main_products.*, 
                    main_product_details.qty_temporary, 
                    main_product_details.quantity, 
                    main_product_details.subcon_id, 
                    main_product_details.id as main_product_detail_id , 
                    units.name as unit_name,
                ")
                ->join('main_product_details', "main_product_details.main_product_id = main_products.id and main_product_details.subcon_id = $subcon[id]", 'left')
                ->join('units', 'units.id = main_products.unit_id', 'left')
                ->where('main_products.code', trim($row[1]))
                // ->where('subcons.main', 0)
                ->first();

                $boms = [];
                $main_bom = [];
                if($product){
                    $main_bom = $this->mainBomModel->where('main_boms.main_product_id', $product['id'])->where('main_boms.status', '1')->first();
                    // if ($main_bom) {
                        $boms = $this->mainBomDetailModel->select("
                                main_bom_details.*, 
                                main_products.name as material_name, 
                                main_products.code as material_code, 
                                units.name as unit_name, 
                                units.id as unit_id, 
                                main_product_details.quantity as material_quantity_real, 
                                main_product_details.quantity as material_quantity, 
                                main_product_details.qty_temporary,
                                uc1.unit_id as uc_unit_id,
                                uc1.unit_id2 as uc_unit_id2,
                                uc2.ratio as uc_ratio,
                                uc2.ratio2 as uc_ratio2,
                            ")
                            ->join('main_products', 'main_products.id = main_bom_details.main_product_id','left')
                            ->join('main_product_details', "main_product_details.main_product_id = main_bom_details.main_product_id and main_product_details.subcon_id = $subcon[id]",'left')
                            ->join('units', 'units.id = main_products.unit_id', 'left')
                            ->join('unit_conversions uc1', 'uc1.unit_id = main_bom_details.unit_id and uc1.unit_id2 = main_products.unit_id', 'left')
                            ->join('unit_conversions uc2', 'uc2.unit_id2 = main_bom_details.unit_id and uc2.unit_id = main_products.unit_id', 'left')
                            ->where('main_bom_id', $main_bom['id'])
                            ->orderBy('main_products.name', 'ASC')
                            ->findAll();
                    // }
                }

                // if ($product) {
                    $detail = [
                        // 'main_bom'          => $main_bom,
                        'boms'              => $boms,
                        'fix_main_bom_id'   => $main_bom['id'],
                        'product'           => $product,
                        'product_id'        => $product ? $product['main_product_detail_id'] : '',
                        'product_code'      => $row[1],
                        'product_name'      => $product ? $product['name'] : '',
                        'description'       => $row[3],
                        'balance'           => $this->parseNumber($row[36] ?? 0),
                        'qty'               => $this->parseNumber($row[2] ?? 0),
                        'total'             => $this->parseNumber($row[35] ?? 0),
                        'detail'            => ($this->parseNumber($row[4])).'--'.($this->parseNumber($row[5])).'--'.($this->parseNumber($row[6])).'--'.($this->parseNumber($row[7])).'--'.($this->parseNumber($row[8])).'--'.($this->parseNumber($row[9])).'--'.($this->parseNumber($row[10])).'--'.($this->parseNumber($row[11])).'--'.($this->parseNumber($row[12])).'--'.($this->parseNumber($row[13])).'--'.($this->parseNumber($row[14])).'--'.($this->parseNumber($row[15])).'--'.($this->parseNumber($row[16])).'--'.($this->parseNumber($row[17])).'--'.($this->parseNumber($row[18])).'--'.($this->parseNumber($row[19])).'--'.($this->parseNumber($row[20])).'--'.($this->parseNumber($row[21])).'--'.($this->parseNumber($row[22])).'--'.($this->parseNumber($row[23])).'--'.($this->parseNumber($row[24])).'--'.($this->parseNumber($row[25])).'--'.($this->parseNumber($row[26])).'--'.($this->parseNumber($row[27])).'--'.($this->parseNumber($row[28])).'--'.($this->parseNumber($row[29])).'--'.($this->parseNumber($row[30])).'--'.($this->parseNumber($row[31])).'--'.($this->parseNumber($row[32])).'--'.($this->parseNumber($row[33])).'--'.($this->parseNumber($row[34]))
                    ];

                        $details[] = $detail;
                    // if ($detail['qty'] > 0) {
                    // }
                // }
            }
        }

        return [
            'header' => $header,
            'details' => $details,
            'message' => null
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

        try {
            $this->transactionModel->transStart();
            $subcon_name = str_replace('_', ' ', $importData['header']['vendor']);
            $subcon = $this->subconModel->where('code',$subcon_name)->get()->getFirstRow();
            if (!$subcon) {
                throw new \Exception("Subcon dengan kode '{$subcon_name}' tidak ditemukan");
            }
                
            $headerData = $importData['header'];
            $headerData['created_by'] = session()->get('user_id');
            $headerData['updated_by'] = session()->get('user_id');
            $headerData['name_sj'] = '0';
            $headerData['status_sj'] = '0';
            $headerData['status_accept_item'] = '0';
            $headerData['status_production'] = '0';
            $headerData['status_fg'] = '0';
            $headerData['status_bill'] = '0';
            $headerData['subcon_id'] = $subcon->id;


            $poId = $this->transactionModel->insert($headerData);
            
            if (!$poId) {
                throw new \Exception('Failed to create schedule');
            }

            $importDetail = [];
            foreach ($importData['details'] as $value) {
                $importDetail[] = [
                    'transaction_id' => (int) $poId,
                    'code'           => $value['product_code'],
                    'qty'            => (int) $value['qty'],
                    'description'    => $value['description'],
                    'total'          => (int) $value['total'],
                    'balance'        => $value['balance'],
                    'created_by'     => (int) session()->get('user_id'),
                    'updated_by'     => (int) session()->get('user_id'),
                    'product_id'     => (int) $value['product_id'],
                    'product_code'   => $value['product_code'],
                    'product_name'   => $value['product_name'],
                    'detail'         => $value['detail'],
                    'fix_main_bom_id'=> $value['fix_main_bom_id'],
                    'qty_available'  => $value['product']['quantity'] - $value['product']['qty_temporary'],
                ];
            }

            $resultInsert = $this->transactionDetailModel->insertBatch($importDetail);
            if ($resultInsert === false) {
                throw new \Exception('Gagal menyimpan detail transaksi');
            }
            
            // save to another table
            $transaction = $this->transactionModel->getWithDetails($poId);

            $globalStock = [];
            foreach ($transaction['details'] as $detail) {
                foreach ($detail['boms'] as $idx => $mat) {
                    if (!isset($globalStock[$idx])) {
                        $globalStock[$idx] = $mat['material_quantity_real'];
                    } else {
                        $globalStock[$idx] += $mat['material_quantity_real'];
                    }
                }
            }

            // echo json_encode($transaction);die;
            foreach ($transaction['details'] as $index => $detail):
                // $main_shortage = (($detail['product'] ? $detail['product']['quantity'] : 0) - $detail['qty']) * -1;
                $shortage = (($detail['product'] ? ($detail['product']['quantity'] - $detail['product']['qty_temporary']) : 0) - $detail['qty']) * -1;
                if ($shortage < 0) {
                    $shortage = $detail['qty'];
                }else{
                    $shortage = ($detail['product']['quantity'] - $detail['product']['qty_temporary']);
                }
            
                if ($detail['product']['pricelists_code'] == null) {
                    throw new \Exception("Product ".$detail['product']['code']." - ".$detail['product']['name']." Pricelist Expired");
                }
            
                // $product = $this->mainProductDetailModel->where('id',$detail['product']['main_product_details_id'])->get()->getFirstRow();
                // $quantity = $product->qty_temporary + $shortage;
                
                // $this->mainProductDetailModel->update($detail['product']['main_product_details_id'],[
                //     'qty_temporary' => $quantity
                // ]);
                // echo json_encode();die;
                $this->productTransactionModel->insert([
                    'transaction_id' => $poId,
                    'product_id' =>  $detail['product']['id'],
                    // 'quantity' => $product->quantity ? $product->quantity : 0,
                    'quantity' => 0,
                    'price' => $detail['product']['grand_total_price_per_pcs'],
                ]);
                foreach ($detail['boms'] as $index_bom => $material):
                    // if ($material['pricelists_code'] == null) {
                    //     throw new \Exception("Material ".$material['material_code']." - ".$material['material_name']." Don't Have Pricelist");
                    // }
                    $available_before = $globalStock[$index_bom] - $material['qty_temporary'];
                    $needed = (($detail['product']['quantity'] - $detail['product']['qty_temporary']) - $detail['qty']) * $material['material_quantity'] * -1;
                    $shortage = 0;
                    $available_after = $available_before;

                    if ($needed > 0) {
                        if ($needed <= $available_before) {
                            $available_after = $available_before - $needed;
                        } else {
                            $shortage = $needed - $available_before;
                            $available_after = 0;
                        }
                    }
                    $globalStock[$index_bom] = $available_after;

                    // $material2 = $this->mainProductDetailModel->where('id',(int)$material['main_product_details_id'])->first();
                    
                    $qty_temporary = 0;
                    if ($shortage > 0) {
                        $qty_temporary = $available_before;
                    }else{
                        $qty_temporary = $needed;
                    }

                    // if ($material2) {
                    //     $quantity = $material2['qty_temporary'] + $qty_temporary;
                    //     $this->mainProductDetailModel->update($material['main_product_details_id'],[
                    //         'qty_temporary' => $quantity
                    //     ]);
                    // }
                    
                    $this->materialTransactionModel->insert([
                        'transaction_id' => $poId,
                        'material_id' =>  $material['main_product_details_id'],
                        'quantity' => $available_before,
                        'bom_quantity' => $material['material_quantity'],
                        'price' => $material['grand_total_price_per_pcs'],
                    ]);
                    
                endforeach;
            endforeach;

            $this->transactionModel->transComplete();
            session()->remove('import_data');

            $message = 'Schedule saved successfully!';
            
            addLogHistory(session()->get('user_id'), 'CREATE', 'Transaction');
            return redirect()->route('dashboard.transactions')->with('success', $message);

        } catch (\Throwable $e) {
            log_message('error', 
                'Error: ' . $e->getMessage() . 
                ' in ' . $e->getFile() . 
                ' on line ' . $e->getLine()
            );

            return redirect()->route('dashboard.transactions')
                ->with('error', 
                    'Error: ' . $e->getMessage() . 
                    ' Line: ' . $e->getLine()
                );
        }
    } 

    protected function createMaterialOrder($transactionId)
    {
        $transaction = $this->transactionModel->getWithDetails($transactionId);

        $materialOrders = $this->materialOrderModel->getOrdersByPO($transactionId);

        $globalStock = [];
        foreach ($transaction['details'] as $detail) {
            foreach ($detail['boms'] as $idx => $mat) {
                // if ($mat['pricelists_code'] == null) {
                //     return "Pricelist Material $mat[material_name] Not Found";
                // }
                if (!isset($globalStock[$idx])) {
                    $globalStock[$idx] = $mat['material_quantity_real'];
                } else {
                    $globalStock[$idx] += $mat['material_quantity_real'];
                }
            }
        }

        foreach ($transaction['details'] as $index => $detail):
            foreach ($detail['boms'] as $index_bom => $material):
                $available_before = $globalStock[$index_bom];

                $needed = ($detail['qty'] - $detail['qty_available']) * $material['material_quantity'];

                $shortage = 0;
                $available_after = $available_before;

                if ($needed > 0) {
                    if ($needed <= $available_before) {
                        $available_after = $available_before - $needed;
                    } else {
                        $shortage = $needed - $available_before;
                        $available_after = 0;
                    }
                }

                $globalStock[$index_bom] = $available_after;

                if ($shortage > 0) {
                    //insert
                    $materialOrderData = [
                        'purchase_order_id' => $transactionId,
                        'supplier_name' => '',
                        'supplier_contact' => '',
                        'order_date' => date('Y-m-d'),
                        'status' => 'pending',
                        'created_by' => session()->get('user_id') ?? 1,
                        'notes' => '',
                    ];

                    $materialOrderId = $this->materialOrderModel->insert($materialOrderData);

                    $detailData = [
                        'material_order_id' => $materialOrderId,
                        'product_id' => $detail['product']['id'],
                        'material_id' => $material['material_id'],
                        'quantity_needed' => $needed,
                        'quantity_ordered' => $shortage,
                        'quantity_received' => 0,
                        // 'unit_price' => $material['total_price_per_pcs'],
                        'total_price' => $shortage,
                        'status' => 'pending',
                        'unit1' => $material['unit_name'],
                    ];
                    $this->materialOrderDetailModel->insert($detailData);

                    $row = $this->pricelistModel
                        ->where('material_id', $material['material_id'])
                        ->where('start_date >=', date('Y-m-d'))
                        ->where('end_date <=', date('Y-m-d'))
                        ->get()
                        ->getRowArray();

                    $price = $row['grand_total_price_per_pcs'] ?? 0;

                    $this->materialTransactionModel->update([
                        'material_id' => $material['material_id'],
                        'transaction_id' => $transactionId,
                    ],[
                        'price' => $price
                    ]);
                }
            endforeach;
        endforeach;

        return 0;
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
        $transaction = $this->transactionModel->getWithDetails($id);
        
        if (empty($transaction)) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        return view('transactions/view', [
            'transaction' => $transaction,
        ]);
    }

    public function material($id)
    {
        $transaction = $this->transactionModel->getWithDetails($id);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($id);

        $units = $this->unitModel->orderBy('id', 'DESC')->findAll();
        $unitConversions = $this->unitConversionModel->select('unit_conversions.*')
        ->orderBy('id', 'DESC')
        ->findAll();
        
        if (empty($transaction)) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        return view('transactions/material', [
            'transaction' => $transaction,
            'materialOrders' => $materialOrders,
            'units' => $units,
            'unitConversions' => $unitConversions,
        ]);
    }

    public function material_save($id)
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $transaction = $this->transactionModel->find($id);
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        try {
            $data = [
                'status_sj' => 1,
                'confirm_po_material_subcon_by' => session()->get('user_id'),
                'confirm_po_material_subcon_at'=> date('Y-m-d H:i:s')
            ];

            $this->transactionModel->update($id, $data);

            return redirect()->back()->with('success', 'Surat Jalan Generated!');

        } catch (\Exception $e) {
            log_message('error', 'Surat Jalan update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error updating Surat Jalan: ' . $e->getMessage());
        }
    }

    public function material_approve($id)
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $transaction = $this->transactionModel->find($id);
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        try {
            $data = [
                'status_sj' => 2,
                'confirm_po_material_irc_by' => session()->get('user_id'),
                'confirm_po_material_irc_at'=> date('Y-m-d H:i:s')
            ];

            $this->transactionModel->update($id, $data);

            return redirect()->back()->with('success', 'Surat Jalan Generated!');

        } catch (\Exception $e) {
            log_message('error', 'Surat Jalan update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error updating Surat Jalan: ' . $e->getMessage());
        }
    }

    public function material_finished($id)
    {
        if ($this->request->getMethod() != 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $transaction = $this->transactionModel->find($id);
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        if ($this->request->getPost('nullable')) {
            $data = [
                'status_sj' => 3,
                'finished_irc_by' => session()->get('user_id'),
                'finished_irc_at'=> $this->request->getPost('finished_irc_at')
            ];

            $this->transactionModel->update($id, $data);

            // Back Product
            $data_transaction = $this->transactionDetailModel
            ->select("
                transaction_details.*, 
                products.qty_temporary
            ")
            ->join('products', 'products.id = transaction_details.product_id')
            ->where('transaction_id',$id)
            ->get()->getRowArray();

            $product_quantity_temp = $data_transaction['qty_temporary'] - $data_transaction['qty_available'];
            $this->productModel->update($data_transaction['product_id'], [
                'qty_temporary' => $product_quantity_temp
            ]);

            return redirect()->back()->with('success', 'Transaction Finished');
            
        }

        try {
            $materialOrders = $this->materialOrderModel
            ->select("
                material_orders.*, 
                materials.code as material_code,
                mod.quantity_received as mod_quantity_received, 
                mod.quantity_needed as mod_quantity_needed, 
                mod.material_id as mod_material_id, 
                mod.unit1 as mod_unit1, 
                mod.unit2 as mod_unit2
            ")
            ->join('material_order_details mod', 'material_orders.id = mod.material_order_id')
            ->join('materials', 'materials.id = mod.material_id')
            ->where('material_orders.purchase_order_id', $id)->get()->getResultArray();

            foreach ($materialOrders as $value) {
                $quantity_received = $value['mod_quantity_received'];
                $quantity_needed = $value['mod_quantity_needed'];
                $material_id = $value['mod_material_id'];
                $unit1 = $value['mod_unit1'];
                $unit2 = $value['mod_unit2'];

                $unit1 = $this->unitModel->where('name', $unit1)->get()->getFirstRow('array');
                $unit2 = $this->unitModel->where('name', $unit2)->get()->getFirstRow('array');

                if ($unit1 != null && $unit2 != null) {
                    $unit_conversions = $this->unitConversionModel->where('unit_id',$unit1['id'])->where('unit_id2',$unit2['id'])->get()->getFirstRow('array');
                    if ($unit_conversions == null) {

                        $unit_conversions = $this->unitConversionModel->where('unit_id',$unit2['id'])->where('unit_id2',$unit1['id'])->get()->getFirstRow('array');
                        if ($unit_conversions == null) {
                            return redirect()->back()->with('error', 'Unit Conversion not found');
                        }else{
                            $quantity_received = $quantity_received * $unit_conversions['ratio2'] / $unit_conversions['ratio'];
                        }

                    }else{
                        $quantity_received = $quantity_received * $unit_conversions['ratio'] / $unit_conversions['ratio2'];
                    }
                }

                $material_subcon = $this->materialModel->where('id',$material_id)->get()->getRowArray();
                
                $material_quantity = $material_subcon['quantity'] + $quantity_received;
                $material_quantity_temp = $material_subcon['qty_temporary'] - $quantity_needed;
                $this->materialModel->update($material_id, [
                    'quantity' => $material_quantity,
                    'qty_temporary' => $material_quantity_temp
                ]);
                // echo json_encode($materialOrders);die;
            }
            
            $data = [
                'status_sj' => 3,
                'finished_irc_by' => session()->get('user_id'),
                'finished_irc_at'=> $this->request->getPost('finished_irc_at')
            ];
            $this->transactionModel->update($id, $data);

            // Back Product
            $data_transaction = $this->transactionDetailModel
            ->select("
                transaction_details.*, 
                products.qty_temporary
            ")
            ->join('products', 'products.id = transaction_details.product_id')
            ->where('transaction_id',$id)
            ->get()->getRowArray();

            $product_quantity_temp = $data_transaction['qty_temporary'] - $data_transaction['qty_available'];
            $this->productModel->update($data_transaction['product_id'], [
                'qty_temporary' => $product_quantity_temp
            ]);

            return redirect()->back()->with('success', 'GR Generated!');

        } catch (\Exception $e) {
            log_message('error', 'GR update error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error updating Surat Jalan: ' . $e->getMessage());
        }
    }

    public function createMaterialOrderManual($id)
    {
        $transaction = $this->transactionModel->find($id);
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        try {
            $details = $this->transactionDetailModel->where('transaction_id', $id)->findAll();
            $materialOrderId = $this->createMaterialOrder($id, $details);
            
            if (is_int($materialOrderId)) {
                $this->transactionModel->update($id,[
                    'generate_po_material_subcon_by' => session()->get('user_id'),
                    'generate_po_material_subcon_at'=> date('Y-m-d H:i:s')
                ]);
                addLogHistory(session()->get('user_id'), 'CREATE', 'Material Order');
                return redirect()->back()->with('success', 'Material order created successfully!');
            }else {
                return redirect()->back()->with('error', $materialOrderId);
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
        $transaction = $this->transactionModel->find($id);
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        try {
            $this->transactionModel->transStart();

            $this->transactionDetailModel->where('transaction_id', $id)->delete();
            
            $this->transactionModel->delete($id);

            $this->transactionModel->transComplete();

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
        $result = $this->transactionModel->update($id, ['status_production'=>1]);

        if ($result) {
            return redirect()->route('dashboard.transactions')->with('success', 'Status updated successfully!');
        } else {
            return redirect()->route('dashboard.transactions')->with('error', 'Failed to update status');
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

    public function cancel($id)
    {
        $transaction = $this->transactionModel->find($id);
        if (!$transaction) {
            return redirect()->route('dashboard.transactions')->with('error', 'Transaction not found');
        }

        try {
            $data = [
                'status_cancel' => 1,
            ];

            $this->transactionModel->update($id, $data);

            return redirect()->route('dashboard.transactions')->with('success', 'Transaction canceled successfully!');

        } catch (\Exception $e) {
            log_message('error', 'Transaction cancel error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error canceling transaction: ' . $e->getMessage());
        }
    }
    
}