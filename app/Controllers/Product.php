<?php

namespace App\Controllers;

use App\Models\BomModel;
use App\Models\UnitModel;
use App\Models\ProductModel;
use App\Models\MaterialModel;
use App\Models\SubconModel;
use App\Models\PricelistModel;
use App\Models\TransactionDetail;
use App\Models\CheckupModel;
use App\Models\DeliveryProductDetailModel;
use App\Models\MaterialOrderDetailModel;
use App\Models\ProductTransactionModel;
use App\Models\ReturDetailModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Product extends BaseController
{
    protected $productModel;
    protected $unitModel;
    protected $bomModel;
    protected $materialModel;
    protected $subconModel;
    protected $pricelistModel;
    protected $transactionDetailModel;
    protected $checkupModel;
    protected $deliveryProductDetailModel;
    protected $materialOrderDetailModel;
    protected $productTransactionModel;
    protected $returDetailModel;
    
    public function __construct()
    {
        $this->productModel = new ProductModel();
        $this->unitModel = new UnitModel();
        $this->bomModel = new BomModel();
        $this->materialModel = new MaterialModel();
        $this->subconModel = new SubconModel();
        $this->pricelistModel = new PricelistModel();
        $this->transactionDetailModel = new TransactionDetail();
        $this->checkupModel = new CheckupModel();
        $this->deliveryProductDetailModel = new DeliveryProductDetailModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
        $this->productTransactionModel = new ProductTransactionModel();
        $this->returDetailModel = new ReturDetailModel();
    }
    
    public function create()
    {
        $validationRules = [
            'name'          => 'required|min_length[3]|max_length[100]',
            'code'          => 'required|max_length[50]',
            'unit_id'       => 'required',
            'service_id'       => 'required',
            'parent_id'     => 'permit_empty',
            'is_active'     => 'required|in_list[0,1]',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $get_check = $this->productModel
            ->getWhere([
                'name' => $this->request->getPost('name'),
                'subcon_id' => $this->request->getPost('subcon_id'),
            ])
            ->getRowArray();
        if ($get_check) {
            return redirect()->back()->withInput()->with('errors', ['Nama Produk tidak boleh sama per subcon']);
        }

        if (session()->get('main') == 0) {
            $subconId = session()->get('subcon_id');
        }else{
            $subconId = $this->request->getPost('subcon_id');
        }
        
        $data = [
            'name'         => $this->request->getPost('name'),
            'unit_id'      => $this->request->getPost('unit_id'),
            'service_id'      => $this->request->getPost('service_id'),
            'parent_id'    => $this->request->getPost('parent_id') ?: null,
            'is_active'    => $this->request->getPost('is_active'),
            'subcon_id'    => $subconId,
            'code'    => $this->request->getPost('code'),
            'qty_temporary'    => 0,
            'created_by'      => session()->get('user_id'),
        ];
        
        if ($this->productModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'products');
            return redirect()->to('/dashboard/products')->with('success', 'Product created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create product!');
        }
    }
    
    public function update($id)
    {
        $product = $this->productModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/products')->with('error', 'Product not found!');
        }
        
        $validationRules = [
            'name'          => 'required|min_length[3]|max_length[100]',
            'code'          => "required|max_length[50]",
            'unit_id'       => 'required',
            'service_id'       => 'required',
            'parent_id'     => 'permit_empty',
            'is_active'     => 'required|in_list[0,1]',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (session()->get('main') == 0) {
            $subconId = session()->get('subcon_id');
        }else{
            $subconId = $this->request->getPost('subcon_id');
        }
        
        $data = [
            'code'         => $this->request->getPost('code'),
            'name'         => $this->request->getPost('name'),
            'unit_id'      => $this->request->getPost('unit_id'),
            'service_id'      => $this->request->getPost('service_id'),
            'parent_id'    => $this->request->getPost('parent_id') ?: null,
            'is_active'    => $this->request->getPost('is_active'),
            'subcon_id'    => $subconId,
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->productModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'products');
            return redirect()->to('/dashboard/products')->with('success', 'Product updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update product!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->productModel->find($id);
        if (!$product) {
            $data_del1 = $this->pricelistModel->where('product_id',$id)->get()->getRowArray();
            $data_del2 = $this->transactionDetailModel->where('product_id',$id)->get()->getRowArray();
            $data_del3 = $this->bomModel->where('product_id',$id)->get()->getRowArray();
            $data_del4 = $this->checkupModel->where('product_id',$id)->get()->getRowArray();
            $data_del5 = $this->deliveryProductDetailModel->where('product_id',$id)->get()->getRowArray();
            $data_del6 = $this->materialOrderDetailModel->where('product_id',$id)->get()->getRowArray();
            $data_del7 = $this->productTransactionModel->where('product_id',$id)->get()->getRowArray();
            $data_del8 = $this->returDetailModel->where('product_id',$id)->get()->getRowArray();

            if ($data_del1 || $data_del2 || $data_del3 || $data_del4 || $data_del5 || $data_del6 || $data_del7 || $data_del8) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            return redirect()->to('/dashboard/products')->with('error', 'Product not found!');
        }
        
        if ($this->productModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'products');
            return redirect()->to('/dashboard/products')->with('success', 'Product deleted successfully!');
        } else {
            return redirect()->to('/dashboard/products')->with('error', 'Failed to delete product!');
        }
    }

    public function createBom($productCode)
    {
        $validationRules = [
            'material_id'       => 'required|numeric',
            'material_quantity' => 'required|numeric|greater_than[0]',
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $product = $this->productModel->where('code', $productCode)->first();
        if (!$product) {
            return redirect()->back()->with('error', 'Product not found!');
        }

        $existingBom = $this->bomModel->where([
            'product_id'  => $product['id'],
            'material_id' => $this->request->getPost('material_id')
        ])->first();

        if ($existingBom) {
            return redirect()->back()->with('error', 'BOM for this material already exists!');
        }

        $data = [
            'product_id'        => $product['id'],
            'material_id'       => $this->request->getPost('material_id'),
            'material_quantity' => $this->request->getPost('material_quantity')
        ];

        if ($this->bomModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'boms');
            return redirect()->back()->with('success', 'BOM created successfully!');
        }

        return redirect()->back()->withInput()->with('error', 'Failed to create BOM!');
    }

    public function updateBom($productCode, $bomId)
    {
        $product = $this->productModel->where('code', $productCode)->first();
        if (!$product) {
            return redirect()->back()->with('error', 'Product not found!');
        }

        $bom = $this->bomModel->where([
            'id'         => $bomId,
            'product_id' => $product['id']
        ])->first();

        if (!$bom) {
            return redirect()->back()->with('error', 'BOM not found!');
        }

        $validationRules = [
            'material_id'       => 'required|numeric',
            'material_quantity' => 'required|numeric|greater_than[0]',
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $existingBom = $this->bomModel->where([
            'product_id'  => $product['id'],
            'material_id' => $this->request->getPost('material_id'),
        ])->where('id !=', $bomId)->first();

        if ($existingBom) {
            return redirect()->back()->with('error', 'BOM for this material already exists!');
        }

        $data = [
            'material_id'       => $this->request->getPost('material_id'),
            'material_quantity' => $this->request->getPost('material_quantity')
        ];

        if ($this->bomModel->update($bomId, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'boms');
            return redirect()->to(route_to('dashboard.product.boms', $productCode))
                            ->with('success', 'BOM updated successfully!');
        }

        return redirect()->back()->withInput()->with('error', 'Failed to update BOM!');
    }

    public function deleteBom($productCode, $bomId)
    {
        $product = $this->productModel->where('code', $productCode)->first();
        if (!$product) {
            return redirect()->back()->with('error', 'Product not found!');
        }

        $bom = $this->bomModel->where([
            'id'         => $bomId,
            'product_id' => $product['id']
        ])->first();

        if (!$bom) {
            return redirect()->back()->with('error', 'BOM not found!');
        }

        if ($this->bomModel->delete($bomId)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'boms');
            return redirect()->to(route_to('dashboard.product.boms', $productCode))
                            ->with('success', 'BOM deleted successfully!');
        }

        return redirect()->back()->with('error', 'Failed to delete BOM!');
    }

    public function import()
    {
        if (!$this->request->getFile('import_file')) {
            return redirect()->back()->with('error', 'No file uploaded!');
        }

        $file = $this->request->getFile('import_file');

        if (!$file->isValid()) {
            return redirect()->back()->with('error', 'Invalid file!');
        }

        $extension = $file->getClientExtension();
        if (!in_array($extension, ['xlsx', 'xls'])) {
            return redirect()->back()->with('error', 'File must be Excel format (.xlsx or .xls)!');
        }

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file->getTempName());
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();

            array_shift($rows);

            $successCount = 0;
            $errorCount = 0;
            $errors = [];

            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2;

                if (empty(array_filter($row))) {
                    continue;
                }

                $code = trim($row[0]);
                $name = trim($row[1]);
                $unitId = (int) filter_var(trim($row[2]), FILTER_SANITIZE_NUMBER_INT);
                $serviceId = (int) filter_var(trim($row[3]), FILTER_SANITIZE_NUMBER_INT);
                $isActive = trim($row[4]);
                $quantity = isset($row[5]) ? trim($row[5]) : 0;
                $subconCodeArray = explode(' - ', trim($row[6]));
                $subconCode = isset($subconCodeArray[0]) ? $subconCodeArray[0] : '';

                if (empty($name)) {
                    $errors[] = "Row {$rowNumber}: Product name is required";
                    $errorCount++;
                    continue;
                }

                if (empty($unitId) || !is_numeric($unitId)) {
                    $errors[] = "Row {$rowNumber}: Valid Unit ID is required";
                    $errorCount++;
                    continue;
                }

                if (empty($serviceId) || !is_numeric($serviceId)) {
                    $errors[] = "Row {$rowNumber}: Valid Service ID is required";
                    $errorCount++;
                    continue;
                }

                $unit = $this->unitModel->find($unitId);
                if (!$unit) {
                    $errors[] = "Row {$rowNumber}: Unit ID {$unitId} not found";
                    $errorCount++;
                    continue;
                }

                if (empty($subconCode)) {
                    $errors[] = "Row {$rowNumber}: Subcon Code is required";
                    $errorCount++;
                    continue;
                }

                $subcon = $this->subconModel->where('code', $subconCode)->first();
                if (!$subcon) {
                    $errors[] = "Row {$rowNumber}: Subcon Code '{$subconCode}' not found";
                    $errorCount++;
                    continue;
                }

                $subconId = $subcon['id'];

                if (empty($code)) {
                    $last = $this->productModel->orderBy('id', 'DESC')->first();
                    if ($last) {
                        $lastCode = $last['code'];
                        $number = (int) substr($lastCode, 2);
                        $code = 'PD' . str_pad($number + 1, 6, '0', STR_PAD_LEFT);
                    } else {
                        $code = 'PD000001';
                    }
                } else {
                    $existingCode = $this->productModel->where('code', $code)->first();
                    if ($existingCode) {
                        $errors[] = "Row {$rowNumber}: Code '{$code}' already exists";
                        $errorCount++;
                        continue;
                    }
                }

                $existingProduct = $this->productModel
                    ->where('name', $name)
                    ->where('subcon_id', $subconId)
                    ->first();
                
                if ($existingProduct) {
                    $errors[] = "Row {$rowNumber}: Product '{$name}' already exists for subcon '{$subconCode}'";
                    $errorCount++;
                    continue;
                }

                $isActive = in_array(strtolower($isActive), ['1', 'yes', 'active', 'true']) ? true : false;
                $quantity = is_numeric($quantity) ? (float)$quantity : 0;

                $data = [
                    'code' => $code,
                    'name' => $name,
                    'unit_id' => $unitId,
                    'service_id' => $serviceId,
                    'is_active' => $isActive,
                    'subcon_id' => $subconId,
                    'quantity' => $quantity,
                    'qty_temporary' => 0,
                    'parent_id' => null
                ];

                if ($this->productModel->insert($data)) {
                    $successCount++;
                } else {
                    $errors[] = "Row {$rowNumber}: Failed to import product '{$name}'";
                    $errorCount++;
                }
            }

            if ($successCount > 0) {
                addLogHistory(session()->get('user_id'), 'IMPORT', 'products');
            }

            $message = "Import completed: {$successCount} success, {$errorCount} failed";
            
            if ($errorCount > 0) {
                session()->setFlashdata('import_errors', $errors);
                return redirect()->to('/dashboard/products')->with('warning', $message);
            }

            return redirect()->to('/dashboard/products')->with('success', $message);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $spreadsheet->getProperties()
            ->setCreator("Subcon")
            ->setTitle("Product Import Template")
            ->setDescription("Template for importing products");

        $headers = ['Code', 'Name', 'Unit ID', 'Service ID', 'Status (Active/Inactive)', 'Quantity (Optional)', 'Subcon Code'];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:G1')->applyFromArray($headerStyle);

        $units = $this->unitModel->findAll();
        $unitList = array_map(function($unit) {
            return $unit['id'] . ' - ' . $unit['name'];
        }, $units);

        $serviceModel = new \App\Models\ServiceModel();
        $services = $serviceModel->findAll();
        $serviceList = array_map(function($service) {
            return $service['id'] . ' - ' . $service['name'];
        }, $services);

        $subcons = $this->subconModel->findAll();
        $subconList = array_map(function($subcon) {
            return $subcon['code'] . ' - ' . $subcon['name'];
        }, $subcons);

        $hiddenSheet = $spreadsheet->createSheet();
        $hiddenSheet->setTitle('Data');
        
        $row = 1;
        foreach ($unitList as $unit) {
            $hiddenSheet->setCellValue('A' . $row, $unit);
            $row++;
        }
        
        $row = 1;
        foreach ($serviceList as $service) {
            $hiddenSheet->setCellValue('B' . $row, $service);
            $row++;
        }
        
        $statusList = ['Active', 'Inactive'];
        $row = 1;
        foreach ($statusList as $status) {
            $hiddenSheet->setCellValue('C' . $row, $status);
            $row++;
        }

        $row = 1;
        foreach ($subconList as $subcon) {
            $hiddenSheet->setCellValue('D' . $row, $subcon);
            $row++;
        }

        $hiddenSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $unitValidation = $sheet->getCell('C2')->getDataValidation();
        $unitValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $unitValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $unitValidation->setAllowBlank(false);
        $unitValidation->setShowInputMessage(true);
        $unitValidation->setShowErrorMessage(true);
        $unitValidation->setShowDropDown(true);
        $unitValidation->setErrorTitle('Invalid Unit');
        $unitValidation->setError('Please select a unit from the list');
        $unitValidation->setPromptTitle('Select Unit');
        $unitValidation->setPrompt('Choose a unit from the dropdown list');
        $unitValidation->setFormula1('Data!$A$1:$A$' . count($unitList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('C' . $i)->setDataValidation(clone $unitValidation);
        }

        $serviceValidation = $sheet->getCell('D2')->getDataValidation();
        $serviceValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $serviceValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $serviceValidation->setAllowBlank(false);
        $serviceValidation->setShowInputMessage(true);
        $serviceValidation->setShowErrorMessage(true);
        $serviceValidation->setShowDropDown(true);
        $serviceValidation->setErrorTitle('Invalid Service');
        $serviceValidation->setError('Please select a service from the list');
        $serviceValidation->setPromptTitle('Select Service');
        $serviceValidation->setPrompt('Choose a service from the dropdown list');
        $serviceValidation->setFormula1('Data!$B$1:$B$' . count($serviceList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('D' . $i)->setDataValidation(clone $serviceValidation);
        }

        $statusValidation = $sheet->getCell('E2')->getDataValidation();
        $statusValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $statusValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $statusValidation->setAllowBlank(false);
        $statusValidation->setShowInputMessage(true);
        $statusValidation->setShowErrorMessage(true);
        $statusValidation->setShowDropDown(true);
        $statusValidation->setErrorTitle('Invalid Status');
        $statusValidation->setError('Please select Active or Inactive');
        $statusValidation->setPromptTitle('Select Status');
        $statusValidation->setPrompt('Choose status from the dropdown list');
        $statusValidation->setFormula1('Data!$C$1:$C$2');

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('E' . $i)->setDataValidation(clone $statusValidation);
        }

        $subconValidation = $sheet->getCell('G2')->getDataValidation();
        $subconValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $subconValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $subconValidation->setAllowBlank(false);
        $subconValidation->setShowInputMessage(true);
        $subconValidation->setShowErrorMessage(true);
        $subconValidation->setShowDropDown(true);
        $subconValidation->setErrorTitle('Invalid Subcon');
        $subconValidation->setError('Please select a subcon from the list');
        $subconValidation->setPromptTitle('Select Subcon');
        $subconValidation->setPrompt('Choose a subcon from the dropdown list');
        $subconValidation->setFormula1('Data!$D$1:$D$' . count($subconList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('G' . $i)->setDataValidation(clone $subconValidation);
        }

        $exampleData = [
            ['', 'Product Example 1', '1 - Pcs', '1 - Service A', 'Active', '0', 'SC001 - Subcon A'],
            ['PD000100', 'Product Example 2', '2 - Box', '2 - Service B', 'Inactive', '100', 'SC002 - Subcon B']
        ];
        $sheet->fromArray($exampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(20);
        $sheet->getColumnDimension('G')->setWidth(30);

        $sheet->getComment('A1')->getText()->createTextRun('Optional: Leave empty for auto-generation (PD000001, PD000002, etc.)');
        $sheet->getComment('B1')->getText()->createTextRun('Required: Product name must be unique per subcon');
        $sheet->getComment('C1')->getText()->createTextRun('Required: Select from dropdown list');
        $sheet->getComment('D1')->getText()->createTextRun('Required: Select from dropdown list');
        $sheet->getComment('E1')->getText()->createTextRun('Required: Choose Active or Inactive');
        $sheet->getComment('F1')->getText()->createTextRun('Optional: Default is 0');
        $sheet->getComment('G1')->getText()->createTextRun('Required: Select subcon from dropdown list');

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'product_import_template_' . date('Y-m-d_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}