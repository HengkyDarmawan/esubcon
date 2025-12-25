<?php

namespace App\Controllers;

use App\Models\PricelistModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\SubconModel;
use App\Models\ProductModel;
use App\Models\ServiceModel;
use App\Models\MaterialModel;

class Pricelist extends BaseController
{
    protected $pricelistModel;
    protected $subconModel;
    protected $serviceModel;
    protected $productModel;
    protected $materialModel;
    
    public function __construct()
    {
        $this->pricelistModel      = new PricelistModel();
        $this->subconModel         = new SubconModel();
        $this->serviceModel        = new ServiceModel();
        $this->productModel        = new ProductModel();
        $this->materialModel       = new MaterialModel();

    }
    
    public function create()
    {
        $validationRules = [
            'price'       => 'required|decimal',
            'code'       => 'required',
            'subcon_id'       => 'required',
            'start_date'  => 'required|valid_date[Y-m-d]',
            'end_date'    => 'required|valid_date[Y-m-d]',
            'berat_bahan_pcs'       => 'required|decimal',
            'harga_proses_pcs'       => 'required|decimal',
            'harga_check'       => 'required|decimal',
            'harga_pack'       => 'required|decimal',
            'harga_reject'       => 'required|decimal',
            'oh_cost'       => 'required|decimal'
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $startDate = $this->request->getPost('start_date');
        $endDate = $this->request->getPost('end_date');
        
        // if ($endDate <= $startDate) {
        //     return redirect()->back()->withInput()->with('error', 'End date must be greater than start date!');
        // }
        
        // if ($this->checkDateOverlap($subconId, $startDate, $endDate)) {
        //     return redirect()->back()->withInput()->with('error', 'Date range conflicts with existing pricelist! Please choose different dates.');
        // }

        $explode_product = explode("-", $this->request->getPost('product_id'));

        $product_id = null;
        $material_id = null;
        $service_id = null;

        if ($explode_product[0] == "product") {
            $product_id = $explode_product[1];
        }elseif ($explode_product[0] == "material") {
            $material_id = $explode_product[1];
        }elseif ($explode_product[0] == "service") {
            $service_id = $explode_product[1];
        }
        
        $data = [
            'price'      => $this->request->getPost('price'),
            'code'      => $this->request->getPost('code'),
            'subcon_id'      => $this->request->getPost('subcon_id'),
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'berat_bahan_pcs'      => $this->request->getPost('berat_bahan_pcs'),
            'harga_material_pcs_incld_waste_5'      => $this->request->getPost('harga_material_pcs_incld_waste_5'),
            'harga_proses_pcs'      => $this->request->getPost('harga_proses_pcs'),
            'harga_check'      => $this->request->getPost('harga_check'),
            'harga_pack'      => $this->request->getPost('harga_pack'),
            'harga_reject'      => $this->request->getPost('harga_reject'),
            'oh_cost'      => $this->request->getPost('oh_cost'),
            'total_price_per_pcs'      => $this->request->getPost('total_price_per_pcs'),
            'grand_total_price_per_pcs'      => $this->request->getPost('grand_total_price_per_pcs'),
            'product_id'      => $product_id,
            'material_id'      => $material_id,
            'service_id'      => $service_id,
            'created_by'      => session()->get('user_id')
        ];
        
        if ($this->pricelistModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'pricelists');
            return redirect()->to('/dashboard/pricelists')->with('success', 'Pricelist created successfully!');
        echo json_encode($this->request->getPost());die;
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create pricelist!');
        }
    }
    
    public function update($id)
    {
        $pricelist = $this->pricelistModel->find($id);
        if (!$pricelist) {
            return redirect()->to('/dashboard/pricelists')->with('error', 'Pricelist not found!');
        }
        
        $validationRules = [
            'price'       => 'required|decimal',
            'code'       => 'required',
            'subcon_id'       => 'required',
            'start_date'  => 'required|valid_date[Y-m-d]',
            'end_date'    => 'required|valid_date[Y-m-d]',
            'berat_bahan_pcs'       => 'required|decimal',
            'harga_proses_pcs'       => 'required|decimal',
            'harga_check'       => 'required|decimal',
            'harga_pack'       => 'required|decimal',
            'harga_reject'       => 'required|decimal',
            'oh_cost'       => 'required|decimal',
            'grand_total_price_per_pcs'       => 'required|decimal',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $startDate = $this->request->getPost('start_date');
        $endDate = $this->request->getPost('end_date');
        
        // if ($endDate <= $startDate) {
        //     return redirect()->back()->withInput()->with('error', 'End date must be greater than start date!');
        // }
        
        // if ($this->checkDateOverlap($subconId, $startDate, $endDate, $id)) {
        //     return redirect()->back()->withInput()->with('error', 'Date range conflicts with existing pricelist! Please choose different dates.');
        // }

        $explode_product = explode("-", $this->request->getPost('product_id'));

        $product_id = null;
        $material_id = null;
        $service_id = null;

        if ($explode_product[0] == "product") {
            $product_id = $explode_product[1];
        }elseif ($explode_product[0] == "material") {
            $material_id = $explode_product[1];
        }elseif ($explode_product[0] == "service") {
            $service_id = $explode_product[1];
        }
        
        $data = [
            'price'      => $this->request->getPost('price'),
            'code'      => $this->request->getPost('code'),
            'subcon_id'      => $this->request->getPost('subcon_id'),
            'start_date' => $startDate,
            'end_date'   => $endDate,
            'berat_bahan_pcs'      => $this->request->getPost('berat_bahan_pcs'),
            'harga_material_pcs_incld_waste_5'      => $this->request->getPost('harga_material_pcs_incld_waste_5'),
            'harga_proses_pcs'      => $this->request->getPost('harga_proses_pcs'),
            'harga_check'      => $this->request->getPost('harga_check'),
            'harga_pack'      => $this->request->getPost('harga_pack'),
            'harga_reject'      => $this->request->getPost('harga_reject'),
            'oh_cost'      => $this->request->getPost('oh_cost'),
            'total_price_per_pcs'      => $this->request->getPost('total_price_per_pcs'),
            'grand_total_price_per_pcs'      => $this->request->getPost('grand_total_price_per_pcs'),
            'product_id'      => $product_id,
            'material_id'      => $material_id,
            'service_id'      => $service_id,
            'updated_by'      => session()->get('user_id')
        ];
        
        if ($this->pricelistModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'pricelists');
            return redirect()->to('/dashboard/pricelists')->with('success', 'Pricelist updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update pricelist!');
        }
    }
    
    public function delete($id)
    {
        $pricelist = $this->pricelistModel->find($id);
        if (!$pricelist) {
            return redirect()->to('/dashboard/pricelists')->with('error', 'Pricelist not found!');
        }
        
        if ($this->pricelistModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'pricelists');
            return redirect()->to('/dashboard/pricelists')->with('success', 'Pricelist deleted successfully!');
        } else {
            return redirect()->to('/dashboard/pricelists')->with('error', 'Failed to delete pricelist!');
        }
    }
    
    private function checkDateOverlap($subconId, $startDate, $endDate, $excludeId = null)
    {
        $builder = $this->pricelistModel->where('subcon_id', $subconId);
        
        if ($excludeId) {
            $builder->where('id !=', $excludeId);
        }
        
        $builder->groupStart()
                    ->where("'$startDate' BETWEEN start_date AND end_date")
                    ->orWhere("'$endDate' BETWEEN start_date AND end_date")
                    ->orWhere("start_date BETWEEN '$startDate' AND '$endDate'")
                    ->orWhere("end_date BETWEEN '$startDate' AND '$endDate'")
                ->groupEnd();
        
        return $builder->countAllResults() > 0;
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

                if (empty($row[0])) {
                    continue;
                }

                $code = trim($row[0]);
                $subconCodeArray = explode(' - ', trim($row[1]));
                $subconCode = isset($subconCodeArray[0]) ? $subconCodeArray[0] : '';
                $assetCodeArray = explode(' - ', trim($row[2]));
                $assetCode = isset($assetCodeArray[0]) ? $assetCodeArray[0] : '';
                $price = trim($row[3]);
                $startDate = trim($row[4]);
                $endDate = trim($row[5]);

                if (empty($code)) {
                    $errors[] = "Row {$rowNumber}: code is required";
                    $errorCount++;
                    continue;
                }
                if (empty($subconCode)) {
                    $errors[] = "Row {$rowNumber}: subconCode is required";
                    $errorCount++;
                    continue;
                }
                if (empty($assetCode)) {
                    $errors[] = "Row {$rowNumber}: assetCode is required";
                    $errorCount++;
                    continue;
                }
                if (empty($startDate)) {
                    $errors[] = "Row {$rowNumber}: startDate is required";
                    $errorCount++;
                    continue;
                }
                if (empty($endDate)) {
                    $errors[] = "Row {$rowNumber}: endDate is required";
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

                $assetType = 'not found';
                $assetId = 0;

                $product = $this->productModel->where('code', $assetCode)->first();
                if ($product) {
                    $assetType = 'product';
                    $assetId = $product['id'];
                }

                $service = $this->serviceModel->where('code', $assetCode)->first();
                if ($service) {
                    $assetType = 'service';
                    $assetId = $service['id'];
                }

                $material = $this->materialModel->where('code', $assetCode)->first();
                if ($material) {
                    $assetType = 'material';
                    $assetId = $material['id'];
                }

                $existingProduct = $this->pricelistModel
                    ->where('code', $code)
                    ->where('subcon_id', $subconId)
                    ->where($assetType.'_id', $assetId)
                    ->first();

                if ($existingProduct) {
                    $errors[] = "Row {$rowNumber}: Code '{$code}', {$assetType} {$row[2]}, already exists for subcon '{$subconCode}'";
                    $errorCount++;
                    continue;
                }

                $startDate = date("Y-m-d",strtotime($startDate));
                $endDate = date("Y-m-d",strtotime($endDate));

                $data = [
                    'code' => $code,
                    'subcon_id' => $subconId,
                    $assetType.'_id' => $assetId,
                    'grand_total_price_per_pcs' => $price != 0 ? $price : 0,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'price' => 0,
                ];

                if ($this->pricelistModel->insert($data)) {
                    $successCount++;
                } else {
                    $errors[] = "Row {$rowNumber}: Failed to import pricelist '{$code}'";
                    $errorCount++;
                }
            }

            if ($successCount > 0) {
                addLogHistory(session()->get('user_id'), 'IMPORT', 'pricelists');
            }

            $message = "Import completed: {$successCount} success, {$errorCount} failed";
            
            if ($errorCount > 0) {
                session()->setFlashdata('import_errors', $errors);
                return redirect()->to('/dashboard/pricelists')->with('warning', $message);
            }

            return redirect()->to('/dashboard/pricelists')->with('success', $message);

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
            ->setDescription("Template for importing pricelist");

        $headers = [
            'Code',
            'Subcon',
            'Product/Service/Material',
            'Grand Total Price',
            'Start Date',
            'End Date',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);

        $hiddenSheet = $spreadsheet->createSheet();
        $hiddenSheet->setTitle('Data');

        $subcons = $this->subconModel->findAll();
        $subconList = array_map(function($val) {
            return $val['code'] . ' - ' . $val['name'];
        }, $subcons);

        $services = $this->serviceModel->findAll();
        $serviceList = array_map(function($val) {
            return $val['code'] . ' - ' . $val['name'];
        }, $services);

        $products = $this->productModel->findAll();
        $productList = array_map(function($val) {
            return $val['code'] . ' - ' . $val['name'];
        }, $products);

        $materials = $this->materialModel->findAll();
        $materialList = array_map(function($val) {
            return $val['code'] . ' - ' . $val['name'];
        }, $materials);

        $row = 1;
        foreach ($subconList as $val) {
            $hiddenSheet->setCellValue('B' . $row, $val);
            $row++;
        }
        
        $row = 1;
        foreach ($productList as $val) {
            $hiddenSheet->setCellValue('C' . $row, $val);
            $row++;
        }
        
        foreach ($serviceList as $val) {
            $hiddenSheet->setCellValue('C' . $row, $val);
            $row++;
        }
        
        foreach ($materialList as $val) {
            $hiddenSheet->setCellValue('C' . $row, $val);
            $row++;
        }

        $hiddenSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $subconValidation = $sheet->getCell('B2')->getDataValidation();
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
        $subconValidation->setFormula1('Data!$B$1:$B$' . count($subconList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('B' . $i)->setDataValidation(clone $subconValidation);
        }

        $unitValidation = $sheet->getCell('C2')->getDataValidation();
        $unitValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $unitValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $unitValidation->setAllowBlank(false);
        $unitValidation->setShowInputMessage(true);
        $unitValidation->setShowErrorMessage(true);
        $unitValidation->setShowDropDown(true);
        $unitValidation->setErrorTitle('Invalid Data');
        $unitValidation->setError('Please select a data from the list');
        $unitValidation->setPromptTitle('Select Data');
        $unitValidation->setPrompt('Choose a data from the dropdown list');
        $unitValidation->setFormula1('Data!$C$1:$C$' . (count($productList)+count($serviceList)+count($materialList)));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('C' . $i)->setDataValidation(clone $unitValidation);
        }

        $exampleData = [
            ['PL-Kain', 'Sucon Example 1', 'Product Example 1', '200000', '01/01/2026', '31/01/2026'],
            ['PL-Kain2', 'Sucon Example 2', 'Product Example 2', '100000', '01/01/2026', '31/01/2026'],
        ];
        $sheet->fromArray($exampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(40);
        $sheet->getColumnDimension('C')->setWidth(40);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(20);

        $sheet->getComment('B1')->getText()->createTextRun('Required');
        $sheet->getComment('C1')->getText()->createTextRun('Required');

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'pricelist_import_template_' . date('Y-m-d_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}