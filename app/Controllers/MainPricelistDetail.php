<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\MainPricelistModel;
use App\Models\MainPricelistDetailModel;
use App\Models\UnitModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MainPricelistDetail extends BaseController
{
    protected $mainProductModel;
    protected $mainPricelistModel;
    protected $mainPricelistDetailModel;
    protected $unitModel;
    
    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->mainPricelistModel = new MainPricelistModel();
        $this->mainPricelistDetailModel = new MainPricelistDetailModel();
        $this->unitModel = new UnitModel();
    }
    
    public function create()
    {
        $validationRules = [
            'main_pricelist_id' => 'required',
            'main_product_id' => 'required',
            'total_price' => 'required',
            'status' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'main_pricelist_id'         => $this->request->getPost('main_pricelist_id'),
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'compound_price'         => $this->request->getPost('compound_price') ? $this->request->getPost('compound_price') : 0,
            'berat_bahan'         => $this->request->getPost('berat_bahan') ? $this->request->getPost('berat_bahan') : 0,
            'harga_material'         => $this->request->getPost('harga_material') ? $this->request->getPost('harga_material') : 0,
            'harga_proses'         => $this->request->getPost('harga_proses') ? $this->request->getPost('harga_proses') : 0,
            'harga_check'         => $this->request->getPost('harga_check') ? $this->request->getPost('harga_check') : 0,
            'harga_pack'         => $this->request->getPost('harga_pack') ? $this->request->getPost('harga_pack') : 0,
            'harga_reject'         => $this->request->getPost('harga_reject') ? $this->request->getPost('harga_reject') : 0,
            'harga_oh_cost'         => $this->request->getPost('harga_oh_cost') ? $this->request->getPost('harga_oh_cost') : 0,
            'grand_total_price'         => $this->request->getPost('grand_total_price') ? $this->request->getPost('grand_total_price') : 0,
            'total_price'         => $this->request->getPost('total_price') ? $this->request->getPost('total_price') : 0,
            'status'         => $this->request->getPost('status'),
            'created_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainPricelistDetailModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'main_pricelist_detail');
            return redirect()->back()->with('success', 'Main pricelist detail created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create main pricelist detail!');
        }
    }
    
    public function update($id)
    {
        $product = $this->mainPricelistDetailModel->find($id);
        if (!$product) {
            return redirect()->back()->with('error', 'Main pricelist detail not found!');
        }
        
        $validationRules = [
            'main_pricelist_id' => 'required',
            'main_product_id' => 'required',
            'total_price' => 'required',
            'status' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'main_pricelist_id'         => $this->request->getPost('main_pricelist_id'),
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'compound_price'         => $this->request->getPost('compound_price') ? $this->request->getPost('compound_price') : 0,
            'berat_bahan'         => $this->request->getPost('berat_bahan') ? $this->request->getPost('berat_bahan') : 0,
            'harga_material'         => $this->request->getPost('harga_material') ? $this->request->getPost('harga_material') : 0,
            'harga_proses'         => $this->request->getPost('harga_proses') ? $this->request->getPost('harga_proses') : 0,
            'harga_check'         => $this->request->getPost('harga_check') ? $this->request->getPost('harga_check') : 0,
            'harga_pack'         => $this->request->getPost('harga_pack') ? $this->request->getPost('harga_pack') : 0,
            'harga_reject'         => $this->request->getPost('harga_reject') ? $this->request->getPost('harga_reject') : 0,
            'harga_oh_cost'         => $this->request->getPost('harga_oh_cost') ? $this->request->getPost('harga_oh_cost') : 0,
            'grand_total_price'         => $this->request->getPost('grand_total_price') ? $this->request->getPost('grand_total_price') : 0,
            'total_price'         => $this->request->getPost('total_price') ? $this->request->getPost('total_price') : 0,
            'status'         => $this->request->getPost('status'),
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainPricelistDetailModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'main_pricelist_detail');
            return redirect()->back()->with('success', 'Main pricelist detail updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update main pricelist detail!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->mainPricelistDetailModel->find($id);
        if (!$product) {
            return redirect()->back()->with('error', 'Main pricelist detail not found!');
        }
        $product_delete = $this->mainPricelistDetailModel->update($id, [
            'status'=>'0'
        ]);
        
        if ($product_delete) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'main_pricelist_detail');
            return redirect()->back()->with('success', 'Main pricelist detail deleted successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to delete main pricelist detail!');
        }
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

                $main_pricelist_id = (int) filter_var(trim($row[0]), FILTER_SANITIZE_NUMBER_INT);
                $main_product_id = (int) filter_var(trim($row[1]), FILTER_SANITIZE_NUMBER_INT);
                $total_price = $row[2];
                $status = $row[3];
                $compound_price = $row[4];
                $berat_bahan = $row[5];
                $harga_material = $row[6];
                $harga_proses = $row[7];
                $harga_check = $row[8];
                $harga_pack = $row[9];
                $harga_reject = $row[10];
                $harga_oh_cost = $row[11];
                $grand_total_price = $row[12];

                if (empty($main_pricelist_id) && empty($main_product_id) && empty($total_price)) {
                    continue;
                }

                if (empty($main_pricelist_id)) {
                    $errors[] = "Row {$rowNumber}: main pricelist is required";
                    $errorCount++;
                    continue;
                }

                if (empty($main_product_id)) {
                    $errors[] = "Row {$rowNumber}: main product is required";
                    $errorCount++;
                    continue;
                }

                if (empty($total_price)) {
                    $errors[] = "Row {$rowNumber}: total price is required";
                    $errorCount++;
                    continue;
                }

                if (empty($status)) {
                    $errors[] = "Row {$rowNumber}: status is required";
                    $errorCount++;
                    continue;
                }

                $data = [
                    'main_pricelist_id' => $main_pricelist_id,
                    'main_product_id' => $main_product_id,
                    'total_price' => $total_price,
                    'status' => $status,
                    'compound_price' => $compound_price ? $compound_price : 0,
                    'berat_bahan' => $berat_bahan ? $berat_bahan : 0,
                    'harga_material' => $harga_material ? $harga_material : 0,
                    'harga_proses' => $harga_proses ? $harga_proses : 0,
                    'harga_check' => $harga_check ? $harga_check : 0,
                    'harga_pack' => $harga_pack ? $harga_pack : 0,
                    'harga_reject' => $harga_reject ? $harga_reject : 0,
                    'harga_oh_cost' => $harga_oh_cost ? $harga_oh_cost : 0,
                    'grand_total_price' => $grand_total_price ? $grand_total_price : 0,
                    'created_by' => session()->get('user_id'),
                ];

                if ($this->mainPricelistDetailModel->insert($data)) {
                    $successCount++;
                } else {
                    $errors[] = "Row {$rowNumber}: Failed to import main pricelist detail";
                    $errorCount++;
                }
            }

            if ($successCount > 0) {
                addLogHistory(session()->get('user_id'), 'IMPORT', 'main_pricelist_details');
            }

            $message = "Import completed: {$successCount} success, {$errorCount} failed";
            
            if ($errorCount > 0) {
                session()->setFlashdata('import_errors', $errors);
                return redirect()->back()->with('warning', $message);
            }

            return redirect()->back()->with('success', $message);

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

        $headers = [
            'Main pricelist',
            'Main product',
            'Total price',
            'Status',
            'Compound price',
            'Berat bahan',
            'Harga material',
            'Harga proses',
            'Harga check',
            'Harga pack',
            'Harga reject',
            'Harga oh cost',
            'Grand total price',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:M1')->applyFromArray($headerStyle);

        $mainPricelists = $this->mainPricelistModel->findAll();
        $mainPricelistList = array_map(function($mainPricelist) {
            return $mainPricelist['id'] . ' - ' . $mainPricelist['number'];
        }, $mainPricelists);

        $mainProducts = $this->mainProductModel->findAll();
        $mainProductList = array_map(function($mainProduct) {
            return $mainProduct['id'] . ' - ' . $mainProduct['code'];
        }, $mainProducts);

        $hiddenSheet = $spreadsheet->createSheet();
        $hiddenSheet->setTitle('Data');
        
        $row = 1;
        foreach ($mainPricelistList as $mainPricelist) {
            $hiddenSheet->setCellValue('A' . $row, $mainPricelist);
            $row++;
        }
        
        $row = 1;
        foreach ($mainProductList as $mainProduct) {
            $hiddenSheet->setCellValue('B' . $row, $mainProduct);
            $row++;
        }

        $hiddenSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $mainPricelistValidation = $sheet->getCell('A2')->getDataValidation();
        $mainPricelistValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $mainPricelistValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $mainPricelistValidation->setAllowBlank(false);
        $mainPricelistValidation->setShowInputMessage(true);
        $mainPricelistValidation->setShowErrorMessage(true);
        $mainPricelistValidation->setShowDropDown(true);
        $mainPricelistValidation->setErrorTitle('Invalid mainPricelist');
        $mainPricelistValidation->setError('Please select a mainPricelist from the list');
        $mainPricelistValidation->setPromptTitle('Select mainPricelist');
        $mainPricelistValidation->setPrompt('Choose a mainPricelist from the dropdown list');
        $mainPricelistValidation->setFormula1('Data!$A$1:$A$' . count($mainPricelistList));
        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('A' . $i)->setDataValidation(clone $mainPricelistValidation);
        }

        $mainProductValidation = $sheet->getCell('B2')->getDataValidation();
        $mainProductValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $mainProductValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $mainProductValidation->setAllowBlank(false);
        $mainProductValidation->setShowInputMessage(true);
        $mainProductValidation->setShowErrorMessage(true);
        $mainProductValidation->setShowDropDown(true);
        $mainProductValidation->setErrorTitle('Invalid fg/material');
        $mainProductValidation->setError('Please select a fg/material from the list');
        $mainProductValidation->setPromptTitle('Select fg/material');
        $mainProductValidation->setPrompt('Choose a fg/material from the dropdown list');
        $mainProductValidation->setFormula1('Data!$B$1:$B$' . count($mainProductList));
        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('B' . $i)->setDataValidation(clone $mainProductValidation);
        }

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->setCellValue('D' . $i, '1');
        }

        $exampleData = [
            [$mainPricelistList[0], $mainProductList[0], '11', '1'],
            [$mainPricelistList[0], $mainProductList[0], '22', '1'],
        ];
        $sheet->fromArray($exampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(20);
        $sheet->getColumnDimension('G')->setWidth(20);
        $sheet->getColumnDimension('H')->setWidth(20);
        $sheet->getColumnDimension('I')->setWidth(20);
        $sheet->getColumnDimension('J')->setWidth(20);
        $sheet->getColumnDimension('K')->setWidth(20);
        $sheet->getColumnDimension('L')->setWidth(20);
        $sheet->getColumnDimension('M')->setWidth(20);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'main_pricelist_detail_import_template_' . date('Y-m-d_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}