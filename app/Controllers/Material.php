<?php

namespace App\Controllers;

use App\Models\MaterialModel;
use App\Models\UnitModel;
use App\Models\SubconModel;
use App\Models\MaterialOrderDetailModel;
use App\Models\PricelistModel;
use App\Models\MaterialTransactionModel;
use App\Models\ReturDetailModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Material extends BaseController
{
    protected $materialModel;
    protected $unitModel;
    protected $subconModel;
    protected $materialOrderDetailModel;
    protected $pricelistModel;
    protected $materialTransactionModel;
    protected $returDetailModel;
    
    public function __construct()
    {
        $this->materialModel = new MaterialModel();
        $this->unitModel = new UnitModel();
        $this->subconModel = new SubconModel();
        $this->materialOrderDetailModel = new MaterialOrderDetailModel();
        $this->pricelistModel = new PricelistModel();
        $this->materialTransactionModel = new MaterialTransactionModel();
        $this->returDetailModel = new ReturDetailModel();
    }
    
    public function create()
    {
        $validationRules = [
            'code' => 'required|max_length[50]',
            'name' => 'required|max_length[50]',
            'unit_id' => 'required|integer|is_not_unique[units.id]',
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
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'unit_id' => $this->request->getPost('unit_id'),
            'subcon_id' => $subconId,
            'qty_temporary' => 0,
        ];
        
        if ($this->materialModel->insert($data)) {
            addLogHistory(session()->get('user_id'), 'CREATE', 'materials');
            return redirect()->to('/dashboard/materials')->with('success', 'Material created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create material!');
        }
    }
    
    public function update($id)
    {
        $material = $this->materialModel->find($id);
        if (!$material) {
            return redirect()->to('/dashboard/materials')->with('error', 'Material not found!');
        }
        
        $validationRules = [
            'name' => "required|max_length[50]",
            'code' => "required|max_length[50]",
            'unit_id' => 'required|integer|is_not_unique[units.id]',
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
            'code' => $this->request->getPost('code'),
            'name' => $this->request->getPost('name'),
            'unit_id' => $this->request->getPost('unit_id'),
            'subcon_id' => $subconId,
        ];
        
        if ($this->materialModel->update($id, $data)) {
            addLogHistory(session()->get('user_id'), 'UPDATE', 'materials');
            return redirect()->to('/dashboard/materials')->with('success', 'Material updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update material!');
        }
    }
    
    public function delete($id)
    {
        $material = $this->materialModel->find($id);
        if (!$material) {
            $data_del1 = $this->materialOrderDetailModel->where('material_id',$id)->get()->getRowArray();
            $data_del2 = $this->pricelistModel->where('material_id',$id)->get()->getRowArray();
            $data_del3 = $this->materialTransactionModel->where('material_id',$id)->get()->getRowArray();
            $data_del8 = $this->returDetailModel->where('product_id',$id)->get()->getRowArray();

            if ($data_del1 || $data_del2 || $data_del3) {
                return redirect()->back()->with('error', 'Data in Use');
            }
            
            return redirect()->to('/dashboard/materials')->with('error', 'Material not found!');
        }
        
        if ($this->materialModel->delete($id)) {
            addLogHistory(session()->get('user_id'), 'DELETE', 'materials');
            return redirect()->to('/dashboard/materials')->with('success', 'Material deleted successfully!');
        } else {
            return redirect()->to('/dashboard/materials')->with('error', 'Failed to delete material!');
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
                $unitId = (int) filter_var(trim($row[2]), FILTER_SANITIZE_NUMBER_INT);
                $quantity = isset($row[3]) ? trim($row[3]) : 0;
                $subconCodeArray = explode(' - ', trim($row[4]));
                $subconCode = isset($subconCodeArray[0]) ? $subconCodeArray[0] : '';

                if (empty($name)) {
                    $errors[] = "Row {$rowNumber}: Material name is required";
                    $errorCount++;
                    continue;
                }

                if (empty($unitId) || !is_numeric($unitId)) {
                    $errors[] = "Row {$rowNumber}: Valid Unit ID is required";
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
                    $last = $this->materialModel->orderBy('id', 'DESC')->first();
                    if ($last) {
                        $lastCode = $last['code'];
                        $number = (int) substr($lastCode, 2);
                        $code = 'MT' . str_pad($number + 1, 6, '0', STR_PAD_LEFT);
                    } else {
                        $code = 'MT000001';
                    }
                } else {
                    $existingCode = $this->materialModel->where('code', $code)->first();
                    if ($existingCode) {
                        $errors[] = "Row {$rowNumber}: Code '{$code}' already exists";
                        $errorCount++;
                        continue;
                    }
                }

                $existingMaterial = $this->materialModel
                    ->where('name', $name)
                    ->where('subcon_id', $subconId)
                    ->first();
                
                if ($existingMaterial) {
                    $errors[] = "Row {$rowNumber}: Material '{$name}' already exists for subcon '{$subconCode}'";
                    $errorCount++;
                    continue;
                }

                $quantity = is_numeric($quantity) ? (float)$quantity : 0;

                $data = [
                    'code' => $code,
                    'name' => $name,
                    'unit_id' => $unitId,
                    'subcon_id' => $subconId,
                    'quantity' => $quantity,
                    'qty_temporary' => 0
                ];

                if ($this->materialModel->insert($data)) {
                    $successCount++;
                } else {
                    $errors[] = "Row {$rowNumber}: Failed to import material '{$name}'";
                    $errorCount++;
                }
            }

            if ($successCount > 0) {
                addLogHistory(session()->get('user_id'), 'IMPORT', 'materials');
            }

            $message = "Import completed: {$successCount} success, {$errorCount} failed";
            
            if ($errorCount > 0) {
                session()->setFlashdata('import_errors', $errors);
                return redirect()->to('/dashboard/materials')->with('warning', $message);
            }

            return redirect()->to('/dashboard/materials')->with('success', $message);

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
            ->setTitle("Material Import Template")
            ->setDescription("Template for importing materials");

        $headers = ['Code', 'Name', 'Unit ID', 'Quantity (Optional)', 'Subcon Code'];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);

        $units = $this->unitModel->findAll();
        $unitList = array_map(function($unit) {
            return $unit['id'] . ' - ' . $unit['name'];
        }, $units);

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
        foreach ($subconList as $subcon) {
            $hiddenSheet->setCellValue('B' . $row, $subcon);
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

        $subconValidation = $sheet->getCell('E2')->getDataValidation();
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
            $sheet->getCell('E' . $i)->setDataValidation(clone $subconValidation);
        }

        $exampleData = [
            ['', 'Material Example 1', '1 - Pcs', '0', 'SC001 - Subcon A'],
            ['MT000100', 'Material Example 2', '3 - Kg', '500', 'SC002 - Subcon B']
        ];
        $sheet->fromArray($exampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(35);
        $sheet->getColumnDimension('C')->setWidth(25);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(30);

        $sheet->getComment('A1')->getText()->createTextRun('Optional: Leave empty for auto-generation (MT000001, MT000002, etc.)');
        $sheet->getComment('B1')->getText()->createTextRun('Required: Material name must be unique per subcon');
        $sheet->getComment('C1')->getText()->createTextRun('Required: Select from dropdown list');
        $sheet->getComment('D1')->getText()->createTextRun('Optional: Default is 0');
        $sheet->getComment('E1')->getText()->createTextRun('Required: Select subcon from dropdown list');

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'material_import_template_' . date('Y-m-d_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}