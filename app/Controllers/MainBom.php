<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\MainBomModel;
use App\Models\MainBomDetailModel;
use App\Models\SubconModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MainBom extends BaseController
{
    protected $mainProductModel;
    protected $mainBomModel;
    protected $mainBomDetailModel;
    protected $subconModel;
    
    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->mainBomModel = new MainBomModel();
        $this->mainBomDetailModel = new MainBomDetailModel();
        $this->subconModel = new SubconModel();
    }
    
    public function create()
    {
        $validationRules = [
            'main_product_id' => 'required',
            // 'code' => 'required',
            'subcon_id' => 'required',
            'date' => 'required',
            'expired_date' => 'required',
            'status' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        
        // $get_check = $this->mainBomModel->getWhere([
        //         'code' => $this->request->getPost('code'),
        //         'subcon_id' => $this->request->getPost('subcon_id'),
        //     ])
        //     ->getRowArray();
        // if ($get_check) {
        //     return redirect()->back()->withInput()->with('errors', ['Code Bom tidak boleh sama per subcon']);
        // }

        $code = $this->generateCodeDocument(
            $this->mainBomModel->builder()
        );
        
        $data = [
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'code'         => $code,
            'date'         => $this->request->getPost('date'),
            'subcon_id'         => $this->request->getPost('subcon_id'),
            'price'         => 0,
            'note'         => $this->request->getPost('note'),
            'expired_date'         => $this->request->getPost('expired_date'),
            'status'         => $this->request->getPost('status'),
            'created_by'      => session()->get('user_id'),
        ];
        // echo json_encode($data);die;
        
        $insert = $this->mainBomModel->insert($data);
        if ($insert) {
            $id_bom = $this->mainBomModel->where('id',$insert)->first()['id'];

            // Auto-nonaktif BOM lama yang produk+subcon-nya sama (hanya jika BOM ini aktif)
            if ($data['status'] == '1') {
                $this->mainBomModel->deactivateDuplicates(
                    (int) $data['main_product_id'],
                    (int) $data['subcon_id'],
                    (int) $id_bom
                );
            }

            foreach ($this->request->getPost('main_material_id') as $key => $value) {
                if ($this->request->getPost('name')[$key] != null) {
                    $data_detail = [
                        'main_bom_id' => $id_bom,
                        'main_product_id' => $this->request->getPost('main_material_id')[$key] ,
                        'name' => $this->request->getPost('name')[$key] ,
                        'quantity' => $this->request->getPost('quantity')[$key] ,
                        'unit_id' => $this->request->getPost('unit_id')[$key] ,
                        'status' => $this->request->getPost('status'),
                    ];
                    $this->mainBomDetailModel->insert($data_detail);
                }
            }

            addLogHistory(session()->get('user_id'), 'CREATE', 'main_bom');
            return redirect()->to('/dashboard/main_bom')->with('success', 'Main bom created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create main bom!');
        }
    }
    
    public function update($id)
    {
        $product = $this->mainBomModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_bom')->with('error', 'Main bom not found!');
        }
        
        $validationRules = [
            'main_product_id' => 'required',
            'subcon_id' => 'required',
            'date' => 'required',
            'expired_date' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'date'         => $this->request->getPost('date'),
            'subcon_id'         => $this->request->getPost('subcon_id'),
            'price'         => 0,
            'note'         => $this->request->getPost('note'),
            'status'         => $this->request->getPost('status'),
            'expired_date'         => $this->request->getPost('expired_date'),
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainBomModel->update($id, $data)) {
            if ($this->request->getPost('status') == '1') {
                $this->mainBomDetailModel->builder()
                ->where('main_bom_id', $id)
                ->update(['status' => '1']);
                // Aktif → nonaktifkan BOM lain dgn produk+subcon sama
                $this->mainBomModel->deactivateDuplicates(
                    (int) $data['main_product_id'],
                    (int) $data['subcon_id'],
                    (int) $id
                );
            }else{
                $this->mainBomDetailModel->builder()
                ->where('main_bom_id', $id)
                ->update(['status' => '0']);
            }
            addLogHistory(session()->get('user_id'), 'UPDATE', 'main_bom');
            return redirect()->to('/dashboard/main_bom')->with('success', 'Main bom updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update main bom!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->mainBomModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_bom')->with('error', 'Main bom not found!');
        }

        $product_delete = $this->mainBomModel->update($id, ['status' => '0']);

        if ($product_delete) {
            $this->mainBomDetailModel->builder()->where('main_bom_id', $id)->update(['status' => '0']);
            addLogHistory(session()->get('user_id'), 'SOFT_DELETE', 'main_bom');
            return redirect()->to('/dashboard/main_bom')->with('success', 'Main BOM berhasil dinonaktifkan!');
        } else {
            return redirect()->to('/dashboard/main_bom')->with('error', 'Gagal menonaktifkan main bom!');
        }
    }

    public function restore($id)
    {
        $product = $this->mainBomModel->where('id', $id)->first();
        if (!$product) {
            return redirect()->to('/dashboard/main_bom')->with('error', 'Main bom not found!');
        }

        $this->mainBomModel->update($id, ['status' => '1']);
        $this->mainBomDetailModel->builder()->where('main_bom_id', $id)->update(['status' => '1']);
        // Reaktivasi → nonaktifkan BOM lain dgn produk+subcon sama
        $this->mainBomModel->deactivateDuplicates(
            (int) $product['main_product_id'],
            (int) $product['subcon_id'],
            (int) $id
        );
        addLogHistory(session()->get('user_id'), 'RESTORE', 'main_bom');
        return redirect()->to('/dashboard/main_bom')->with('success', 'Main BOM berhasil dipulihkan!');
    }

    public function destroy($id)
    {
        $product = $this->mainBomModel->where('id', $id)->first();
        if (!$product) {
            return redirect()->to('/dashboard/main_bom')->with('error', 'Main bom not found!');
        }

        $this->mainBomDetailModel->builder()->where('main_bom_id', $id)->delete();
        $this->mainBomModel->where('id', $id)->delete();
        addLogHistory(session()->get('user_id'), 'HARD_DELETE', 'main_bom');
        return redirect()->to('/dashboard/main_bom')->with('success', 'Main BOM berhasil dihapus permanen!');
    }

    public function generateCodeDocument($builder, $dateField = 'created_at'){
        $today  = date('Y-m-d');
        $prefix = date('Ymd');

        $last = $builder
            ->select("RIGHT(code, 3) AS nomor", false)
            ->where("DATE($dateField)", $today)
            ->orderBy('code', 'DESC')
            ->limit(1)
            ->get()
            ->getRow();

        $nextNumber = $last ? ((int)$last->nomor + 1) : 1;

        return $prefix . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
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

                $main_product_id = (int) filter_var(trim($row[0]), FILTER_SANITIZE_NUMBER_INT);
                $subcon_id = (int) filter_var(trim($row[1]), FILTER_SANITIZE_NUMBER_INT);
                $date = $row[2];
                $expired_date = $row[3];
                $note = $row[4];

                if (empty($main_product_id) && empty($subcon_id) && empty($date)) {
                    continue;
                }

                if (empty($main_product_id)) {
                    $errors[] = "Row {$rowNumber}: main_product is required";
                    $errorCount++;
                    continue;
                }

                if (empty($date)) {
                    $errors[] = "Row {$rowNumber}: start date is required";
                    $errorCount++;
                    continue;
                }

                if (empty($subcon_id)) {
                    $errors[] = "Row {$rowNumber}: subcon is required";
                    $errorCount++;
                    continue;
                }

                if (empty($expired_date)) {
                    $errors[] = "Row {$rowNumber}: expired date is required";
                    $errorCount++;
                    continue;
                }

                $code = $this->generateCodeDocument(
                    $this->mainBomModel->builder()
                );

                $data = [
                    'main_product_id' => $main_product_id,
                    'code'         => $code,
                    'date'         => $date,
                    'subcon_id'     => $subcon_id,
                    'price'         => 0,
                    'note'         => $note,
                    'expired_date'  => $expired_date,
                    'status'         => 1,
                    'created_by'     => session()->get('user_id'),
                ];

                $insertedId = $this->mainBomModel->insert($data);
                if ($insertedId) {
                    // Auto-nonaktif BOM lama dgn produk+subcon sama (import selalu status=1)
                    $this->mainBomModel->deactivateDuplicates(
                        (int) $main_product_id,
                        (int) $subcon_id,
                        (int) $insertedId
                    );
                    $successCount++;
                } else {
                    $errors[] = "Row {$rowNumber}: Failed to import main bom";
                    $errorCount++;
                }
            }

            if ($successCount > 0) {
                addLogHistory(session()->get('user_id'), 'IMPORT', 'main_boms');
            }

            $message = "Import completed: {$successCount} success, {$errorCount} failed";
            
            if ($errorCount > 0) {
                session()->setFlashdata('import_errors', $errors);
                return redirect()->to('/dashboard/main_bom')->with('warning', $message);
            }

            return redirect()->to('/dashboard/main_bom')->with('success', $message);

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

        $headers = ['Main product', 'Subcon', 'Start date', 'Expired date', 'Note'];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:E1')->applyFromArray($headerStyle);

        $mainProducts = $this->mainProductModel->where('category','FG')->findAll();
        $mainProductList = array_map(function($mainProduct) {
            return $mainProduct['id'] . ' - ' . $mainProduct['code'];
        }, $mainProducts);

        $subcons = $this->subconModel->findAll();
        $subconList = array_map(function($subcon) {
            return $subcon['id'] . ' - ' . $subcon['name'];
        }, $subcons);

        $hiddenSheet = $spreadsheet->createSheet();
        $hiddenSheet->setTitle('Data');
        
        $row = 1;
        foreach ($mainProductList as $mainProduct) {
            $hiddenSheet->setCellValue('A' . $row, $mainProduct);
            $row++;
        }
        
        $row = 1;
        foreach ($subconList as $subcon) {
            $hiddenSheet->setCellValue('B' . $row, $subcon);
            $row++;
        }

        $hiddenSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $mainProductValidation = $sheet->getCell('A2')->getDataValidation();
        $mainProductValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $mainProductValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $mainProductValidation->setAllowBlank(false);
        $mainProductValidation->setShowInputMessage(true);
        $mainProductValidation->setShowErrorMessage(true);
        $mainProductValidation->setShowDropDown(true);
        $mainProductValidation->setErrorTitle('Invalid mainProduct');
        $mainProductValidation->setError('Please select a mainProduct from the list');
        $mainProductValidation->setPromptTitle('Select mainProduct');
        $mainProductValidation->setPrompt('Choose a mainProduct from the dropdown list');
        $mainProductValidation->setFormula1('Data!$A$1:$A$' . count($mainProductList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('A' . $i)->setDataValidation(clone $mainProductValidation);
        }

        $subconValidation = $sheet->getCell('B2')->getDataValidation();
        $subconValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
        $subconValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
        $subconValidation->setAllowBlank(false);
        $subconValidation->setShowInputMessage(true);
        $subconValidation->setShowErrorMessage(true);
        $subconValidation->setShowDropDown(true);
        $subconValidation->setErrorTitle('Invalid subcon');
        $subconValidation->setError('Please select a subcon from the list');
        $subconValidation->setPromptTitle('Select subcon');
        $subconValidation->setPrompt('Choose a subcon from the dropdown list');
        $subconValidation->setFormula1('Data!$B$1:$B$' . count($subconList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('B' . $i)->setDataValidation(clone $subconValidation);
        }

        $exampleData = [
            [$mainProducts[0]['id'].' - '.$mainProducts[0]['name'], $subcons[0]['id'].' - '.$subcons[0]['name'], '2026-01-01', '2026-01-20', 'Note 1'],
            [$mainProducts[0]['id'].' - '.$mainProducts[0]['name'], $subcons[0]['id'].' - '.$subcons[0]['name'], '2026-01-20', '2026-01-30', 'Note 2'],
        ];
        $sheet->fromArray($exampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(20);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        $sheet->getColumnDimension('E')->setWidth(20);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'main_bom_import_template_' . date('Y-m-d_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

}