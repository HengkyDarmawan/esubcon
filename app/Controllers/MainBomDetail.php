<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\MainBomModel;
use App\Models\MainBomDetailModel;
use App\Models\UnitModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MainBomDetail extends BaseController
{
    protected $mainProductModel;
    protected $mainBomModel;
    protected $mainBomDetailModel;
    protected $unitModel;
    
    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->mainBomModel = new MainBomModel();
        $this->mainBomDetailModel = new MainBomDetailModel();
        $this->unitModel = new UnitModel();
    }
    
    public function create()
    {
        $validationRules = [
            'main_bom_id' => 'required',
            'main_product_id' => 'required',
            'name' => 'required',
            'quantity' => 'required',
            'unit_id' => 'required',
            // 'price' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        $data = [
            'main_bom_id'         => $this->request->getPost('main_bom_id'),
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'name'         => $this->request->getPost('name'),
            'quantity'         => $this->request->getPost('quantity'),
            'unit_id'         => $this->request->getPost('unit_id'),
            'price'         => 0,
            'status'         => $this->request->getPost('status'),
            'created_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainBomDetailModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'main_bom_detail');
            return redirect()->back()->with('success', 'Main bom detail created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create main bom detail!');
        }
    }
    
    /**
     * Penjaga §16 dan §68: BOM yang sudah dipakai schedule tidak dapat diubah.
     *
     * `transaction_details.fix_main_bom_id` menyematkan BOM mana yang dipakai,
     * tetapi yang menentukan hasil perhitungan adalah ANGKA komponennya. Selama
     * angka itu masih dapat disunting, mengubah satu komponen akan mengubah
     * kebutuhan material schedule yang sudah lama berjalan — persis yang §68
     * larang.
     *
     * §16 memberi jalan keluarnya: buat revisi baru, jangan ubah yang lama.
     */
    private function denyIfBomInUse(int|string|null $mainBomId): ?\CodeIgniter\HTTP\RedirectResponse
    {
        if ($mainBomId === null || (int) $mainBomId === 0) {
            return null;
        }

        try {
            \App\Support\ServiceFactory::bomRevisionService()->assertEditable((int) $mainBomId);
        } catch (\App\Exceptions\BusinessRuleException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return null;
    }

    public function update($id)
    {
        $product = $this->mainBomDetailModel->find($id);
        if (!$product) {
            return redirect()->back()->with('error', 'Main bom detail not found!');
        }
        
        $validationRules = [
            'main_bom_id' => 'required',
            'main_product_id' => 'required',
            'name' => 'required',
            'quantity' => 'required',
            'unit_id' => 'required',
            'status' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Dua-duanya dijaga: BOM asal baris ini, dan BOM tujuan bila
        // barisnya dipindahkan.
        if ($denied = $this->denyIfBomInUse($product['main_bom_id'] ?? null)) {
            return $denied;
        }
        if ($denied = $this->denyIfBomInUse($this->request->getPost('main_bom_id'))) {
            return $denied;
        }

        $data = [
            'main_bom_id'         => $this->request->getPost('main_bom_id'),
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'name'         => $this->request->getPost('name'),
            'quantity'         => $this->request->getPost('quantity'),
            'unit_id'         => $this->request->getPost('unit_id'),
            'price'         => 0,
            'status'         => $this->request->getPost('status'),
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainBomDetailModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'main_bom_detail');
            return redirect()->back()->with('success', 'Main bom detail updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update main bom detail!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->mainBomDetailModel->find($id);
        if (!$product) {
        //     $data_del1 = $this->pricelistModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del2 = $this->transactionDetailModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del3 = $this->bomModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del4 = $this->checkupModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del5 = $this->deliveryProductDetailModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del6 = $this->materialOrderDetailModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del7 = $this->productTransactionModel->where('product_id',$id)->get()->getRowArray();
        //     $data_del8 = $this->returDetailModel->where('product_id',$id)->get()->getRowArray();

        //     if ($data_del1 || $data_del2 || $data_del3 || $data_del4 || $data_del5 || $data_del6 || $data_del7 || $data_del8) {
        //         return redirect()->back()->with('error', 'Data in Use');
        //     }
            return redirect()->back()->with('error', 'Main bom detail not found!');
        }
        // Menonaktifkan komponen juga mengubah isi BOM (§68).
        if ($denied = $this->denyIfBomInUse($product['main_bom_id'] ?? null)) {
            return $denied;
        }

        $product_delete = $this->mainBomDetailModel->update($id, [
            'status'=>'0'
        ]);
        
        if ($product_delete) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'main_bom_detail');
            return redirect()->back()->with('success', 'Main bom detail deleted successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to delete main bom detail!');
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

                $main_bom_id = (int) filter_var(trim($row[0]), FILTER_SANITIZE_NUMBER_INT);
                $main_product_id = (int) filter_var(trim($row[1]), FILTER_SANITIZE_NUMBER_INT);
                $unit_id= (int) filter_var(trim($row[2]), FILTER_SANITIZE_NUMBER_INT);
                $name = $row[3];
                $quantity = $row[4];

                if (empty($main_bom_id) && empty($main_product_id) && empty($unit_id)) {
                    continue;
                }

                if (empty($main_bom_id)) {
                    $errors[] = "Row {$rowNumber}: main bom is required";
                    $errorCount++;
                    continue;
                }

                if (empty($main_product_id)) {
                    $errors[] = "Row {$rowNumber}: main product is required";
                    $errorCount++;
                    continue;
                }

                if (empty($unit_id)) {
                    $errors[] = "Row {$rowNumber}: unit is required";
                    $errorCount++;
                    continue;
                }

                if (empty($name)) {
                    $errors[] = "Row {$rowNumber}: code is required";
                    $errorCount++;
                    continue;
                }

                if (empty($quantity)) {
                    $errors[] = "Row {$rowNumber}: quantity is required";
                    $errorCount++;
                    continue;
                }

                $data = [
                    'main_bom_id' => $main_bom_id,
                    'main_product_id' => $main_product_id,
                    'unit_id' => $unit_id,
                    'name' => $name,
                    'quantity' => $quantity,
                    'price' => 0,
                    'status' => 1,
                    'created_by' => session()->get('user_id'),
                ];

                if ($this->mainBomDetailModel->insert($data)) {
                    $successCount++;
                } else {
                    $errors[] = "Row {$rowNumber}: Failed to import main bom detail";
                    $errorCount++;
                }
            }

            if ($successCount > 0) {
                addLogHistory(session()->get('user_id'), 'IMPORT', 'main bom_details');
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

        $headers = ['Main bom', 'Material', 'Unit', 'Code', 'Quantity'];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);

        $mainBoms = $this->mainBomModel->findAll();
        $mainBomList = array_map(function($mainBom) {
            return $mainBom['id'] . ' - ' . $mainBom['code'];
        }, $mainBoms);

        $mainProducts = $this->mainProductModel->where('category','Material')->findAll();
        $mainProductList = array_map(function($mainProduct) {
            return $mainProduct['id'] . ' - ' . $mainProduct['code'];
        }, $mainProducts);

        $units = $this->unitModel->findAll();
        $unitList = array_map(function($unit) {
            return $unit['id'] . ' - ' . $unit['name'];
        }, $units);

        $hiddenSheet = $spreadsheet->createSheet();
        $hiddenSheet->setTitle('Data');
        
        $row = 1;
        foreach ($mainBomList as $mainBom) {
            $hiddenSheet->setCellValue('A' . $row, $mainBom);
            $row++;
        }
        
        $row = 1;
        foreach ($mainProductList as $mainProduct) {
            $hiddenSheet->setCellValue('B' . $row, $mainProduct);
            $row++;
        }
        
        $row = 1;
        foreach ($unitList as $unit) {
            $hiddenSheet->setCellValue('C' . $row, $unit);
            $row++;
        }

        $hiddenSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $mainBomValidation = $sheet->getCell('A2')->getDataValidation();
        $mainBomValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $mainBomValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $mainBomValidation->setAllowBlank(false);
        $mainBomValidation->setShowInputMessage(true);
        $mainBomValidation->setShowErrorMessage(true);
        $mainBomValidation->setShowDropDown(true);
        $mainBomValidation->setErrorTitle('Invalid mainBom');
        $mainBomValidation->setError('Please select a mainBom from the list');
        $mainBomValidation->setPromptTitle('Select mainBom');
        $mainBomValidation->setPrompt('Choose a mainBom from the dropdown list');
        $mainBomValidation->setFormula1('Data!$A$1:$A$' . count($mainBomList));
        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('A' . $i)->setDataValidation(clone $mainBomValidation);
        }

        $mainProductValidation = $sheet->getCell('B2')->getDataValidation();
        $mainProductValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $mainProductValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $mainProductValidation->setAllowBlank(false);
        $mainProductValidation->setShowInputMessage(true);
        $mainProductValidation->setShowErrorMessage(true);
        $mainProductValidation->setShowDropDown(true);
        $mainProductValidation->setErrorTitle('Invalid material');
        $mainProductValidation->setError('Please select a material from the list');
        $mainProductValidation->setPromptTitle('Select material');
        $mainProductValidation->setPrompt('Choose a material from the dropdown list');
        $mainProductValidation->setFormula1('Data!$B$1:$B$' . count($mainProductList));
        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('B' . $i)->setDataValidation(clone $mainProductValidation);
        }

        $unitValidation = $sheet->getCell('C2')->getDataValidation();
        $unitValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $unitValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $unitValidation->setAllowBlank(false);
        $unitValidation->setShowInputMessage(true);
        $unitValidation->setShowErrorMessage(true);
        $unitValidation->setShowDropDown(true);
        $unitValidation->setErrorTitle('Invalid unit');
        $unitValidation->setError('Please select a unit from the list');
        $unitValidation->setPromptTitle('Select unit');
        $unitValidation->setPrompt('Choose a unit from the dropdown list');
        $unitValidation->setFormula1('Data!$C$1:$C$' . count($unitList));
        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('C' . $i)->setDataValidation(clone $unitValidation);
        }

        $exampleData = [
            [$mainBomList[0], $mainProductList[0], $unitList[0], 'Code-1', '11'],
            [$mainBomList[0], $mainProductList[0], $unitList[0], 'Code-2', '22'],
        ];
        $sheet->fromArray($exampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(20);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'main_bom_detail_import_template_' . date('Y-m-d_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}