<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\UnitModel;
use App\Models\MainBomModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MainProduct extends BaseController
{
    protected $mainProductModel;
    protected $mainBomModel;
    protected $unitModel;
    
    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->unitModel = new UnitModel();
        $this->mainBomModel = new MainBomModel();
    }
    
    public function create()
    {
        $validationRules = [
            'code' => 'required',
            'name' => 'required',
            'category' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        // $get_check = $this->productModel
        //     ->getWhere([
        //         'name' => $this->request->getPost('name'),
        //         'subcon_id' => $this->request->getPost('subcon_id'),
        //     ])
        //     ->getRowArray();
        // if ($get_check) {
        //     return redirect()->back()->withInput()->with('errors', ['Nama Produk tidak boleh sama per subcon']);
        // }
        
        $data = [
            'code'         => $this->request->getPost('code'),
            'name'         => $this->request->getPost('name'),
            'category'         => $this->request->getPost('category'),
            'unit_id'         => $this->request->getPost('unit_id'),
            'quantity'         => 0,
            'status'         => $this->request->getPost('status'),
            'note'         => $this->request->getPost('note'),
            'created_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainProductModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'main product');
            return redirect()->to('/dashboard/main_product')->with('success', 'Main Product created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create main product!');
        }
    }
    
    public function update($id)
    {
        $product = $this->mainProductModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_product')->with('error', 'Main Product not found!');
        }
        
        $validationRules = [
            'code'       => 'required',
            'name'       => 'required',
            'category'       => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'code'         => $this->request->getPost('code'),
            'name'         => $this->request->getPost('name'),
            'category'         => $this->request->getPost('category'),
            'unit_id'         => $this->request->getPost('unit_id'),
            'status'         => $this->request->getPost('status'),
            'note'         => $this->request->getPost('note'),
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainProductModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'main product');
            return redirect()->to('/dashboard/main_product')->with('success', 'Main Product updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update main product!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->mainProductModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_product')->with('error', 'Main Product not found!');
        }
        $data_del1 = $this->mainBomModel->where('main_product_id',$id)->get()->getRowArray();
    //     $data_del2 = $this->transactionDetailModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del3 = $this->bomModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del4 = $this->checkupModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del5 = $this->deliveryProductDetailModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del6 = $this->materialOrderDetailModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del7 = $this->productTransactionModel->where('product_id',$id)->get()->getRowArray();
    //     $data_del8 = $this->returDetailModel->where('product_id',$id)->get()->getRowArray();

        if ($data_del1) {
            return redirect()->back()->with('error', 'Data in Use');
        }
        
        if ($this->mainProductModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'main_product');
            return redirect()->to('/dashboard/main_product')->with('success', 'Main Product deleted successfully!');
        } else {
            return redirect()->to('/dashboard/main_product')->with('error', 'Failed to delete main product!');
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

                $code = trim($row[0]);
                $name = trim($row[1]);
                $category = trim($row[2]);
                $unitId = (int) filter_var(trim($row[3]), FILTER_SANITIZE_NUMBER_INT);
                $quantity = isset($row[4]) ? (is_numeric(trim($row[4])) ? (float)trim($row[4]) : 0) : 0;
                $status = trim($row[5]);
                $note = trim($row[6]);

                if (empty($code)) {
                    $errors[] = "Row {$rowNumber}: Code is empty";
                    $errorCount++;
                    continue;
                } else {
                    $existingCode = $this->mainProductModel->where('code', $code)->first();
                    if ($existingCode) {
                        $errors[] = "Row {$rowNumber}: Code '{$code}' already exists";
                        $errorCount++;
                        continue;
                    }
                }

                if (empty($name)) {
                    $errors[] = "Row {$rowNumber}: Product Name is required";
                    $errorCount++;
                    continue;
                }

                if (empty($category)) {
                    $errors[] = "Row {$rowNumber}: Product Category is required";
                    $errorCount++;
                    continue;
                }

                if (empty($unitId)) {
                    $errors[] = "Row {$rowNumber}: Product Unit is required";
                    $errorCount++;
                    continue;
                }

                if (empty($status)) {
                    $errors[] = "Row {$rowNumber}: Product Status is required";
                    $errorCount++;
                    continue;
                }

                $data = [
                    'code' => $code,
                    'name' => $name,
                    'category' => $category,
                    'unit_id' => $unitId,
                    'quantity' => $quantity,
                    'status' => $status,
                    'note' => $note,
                    'created_by' => session()->get('user_id')
                ];

                if ($this->mainProductModel->insert($data)) {
                    $successCount++;
                } else {
                    $errors[] = "Row {$rowNumber}: Failed to import main product '{$name}'";
                    $errorCount++;
                }
            }

            if ($successCount > 0) {
                addLogHistory(session()->get('user_id'), 'IMPORT', 'main products');
            }

            $message = "Import completed: {$successCount} success, {$errorCount} failed";
            
            if ($errorCount > 0) {
                session()->setFlashdata('import_errors', $errors);
                return redirect()->to('/dashboard/main_product')->with('warning', $message);
            }

            return redirect()->to('/dashboard/main_product')->with('success', $message);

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

        $headers = ['Code', 'Name', 'Category', 'Unit ID', 'Quantity (Optional)', 'Status', 'Note'];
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

        $hiddenSheet = $spreadsheet->createSheet();
        $hiddenSheet->setTitle('Data');
        
        $categoryList = ['FG','Material','Service'];
        $row = 1;
        foreach ($categoryList as $status) {
            $hiddenSheet->setCellValue('C' . $row, $status);
            $row++;
        }
        
        $row = 1;
        foreach ($unitList as $unit) {
            $hiddenSheet->setCellValue('D' . $row, $unit);
            $row++;
        }
        
        $statusList = ['Active', 'Inactive'];
        $row = 1;
        foreach ($statusList as $status) {
            $hiddenSheet->setCellValue('F' . $row, $status);
            $row++;
        }

        $hiddenSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $categoryValidation = $sheet->getCell('C2')->getDataValidation();
        $categoryValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $categoryValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $categoryValidation->setAllowBlank(false);
        $categoryValidation->setShowInputMessage(true);
        $categoryValidation->setShowErrorMessage(true);
        $categoryValidation->setShowDropDown(true);
        $categoryValidation->setErrorTitle('Invalid Category');
        $categoryValidation->setError('Please select a Category from the list');
        $categoryValidation->setPromptTitle('Select Category');
        $categoryValidation->setPrompt('Choose a Category from the dropdown list');
        $categoryValidation->setFormula1('Data!$C$1:$C$' . count($categoryList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('C' . $i)->setDataValidation(clone $categoryValidation);
        }

        $unitValidation = $sheet->getCell('D2')->getDataValidation();
        $unitValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $unitValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $unitValidation->setAllowBlank(false);
        $unitValidation->setShowInputMessage(true);
        $unitValidation->setShowErrorMessage(true);
        $unitValidation->setShowDropDown(true);
        $unitValidation->setErrorTitle('Invalid Unit');
        $unitValidation->setError('Please select a Unit from the list');
        $unitValidation->setPromptTitle('Select Unit');
        $unitValidation->setPrompt('Choose a Unit from the dropdown list');
        $unitValidation->setFormula1('Data!$D$1:$D$' . count($unitList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('D' . $i)->setDataValidation(clone $unitValidation);
        }

        $statusValidation = $sheet->getCell('F2')->getDataValidation();
        $statusValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $statusValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $statusValidation->setAllowBlank(false);
        $statusValidation->setShowInputMessage(true);
        $statusValidation->setShowErrorMessage(true);
        $statusValidation->setShowDropDown(true);
        $statusValidation->setErrorTitle('Invalid Status');
        $statusValidation->setError('Please select a Status from the list');
        $statusValidation->setPromptTitle('Select Status');
        $statusValidation->setPrompt('Choose a Status from the dropdown list');
        $statusValidation->setFormula1('Data!$F$1:$F$' . count($statusList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('F' . $i)->setDataValidation(clone $statusValidation);
        }

        $exampleData = [
            ['PD-Kemeja', 'Product Example Kemeja', 'FG', $units[0]['id'].' - '.$units[0]['name'], '10', 'Inactive', 'Note 1'],
            ['PD-Rok', 'Product Example Rok', 'FG', $units[0]['id'].' - '.$units[0]['name'], '20', 'Active', 'Note 2'],
        ];
        $sheet->fromArray($exampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(20);
        $sheet->getColumnDimension('G')->setWidth(30);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'main_product_import_template_' . date('Y-m-d_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}