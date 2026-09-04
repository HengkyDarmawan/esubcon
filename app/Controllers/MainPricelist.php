<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\MainPricelistModel;
use App\Models\MainPricelistDetailModel;
use App\Models\SubconModel;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class MainPricelist extends BaseController
{
    protected $mainProductModel;
    protected $mainPricelistModel;
    protected $mainPricelistDetailModel;
    protected $subconModel;
    
    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->mainPricelistModel = new MainPricelistModel();
        $this->mainPricelistDetailModel = new MainPricelistDetailModel();
        $this->subconModel = new SubconModel();
    }
    
    public function create()
    {
        $validationRules = [
            'subcon_id' => 'required',
            'start_date' => 'required',
            'end_date' => 'required',
            'status' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // §12: setiap baris harga wajib menyatakan SATUANNYA.
        //
        // Diperiksa SEBELUM header tersimpan, bukan di tengah perulangan baris.
        // Kalau tidak, sebuah baris yang ditolak akan meninggalkan pricelist
        // setengah jadi — header ada, sebagian detail masuk, sisanya tidak —
        // dan operator tidak punya cara mengetahui mana yang mana.
        //
        // Tiga jalur tulis lainnya (Detail -> Add, Import Excel, Pricelist
        // material) sudah mewajibkannya; jalur inilah yang selama ini luput,
        // sehingga harganya tersimpan tanpa satuan dan tidak dapat dipakai
        // menghitung PO.
        if ($missing = $this->rowsWithoutPricingUnit()) {
            return redirect()->back()->withInput()->with(
                'error',
                'Satuan harga belum dipilih pada baris ' . implode(', ', $missing)
                . '. Harga tanpa satuan tidak dapat dipakai menghitung PO.',
            );
        }

        $code = $this->generateCodeDocument(
            $this->mainPricelistModel->builder()
        );
        
        $data = [
            'number'         => 'PL'.$code,
            'subcon_id'         => $this->request->getPost('subcon_id'),
            'start_date'         => $this->request->getPost('start_date'),
            'end_date'         => $this->request->getPost('end_date'),
            'status'         => $this->request->getPost('status'),
            'created_by'      => session()->get('user_id'),
        ];

        $insert = $this->mainPricelistModel->insert($data);
        if ($insert) {
            $id_pricelist = (int) $insert;

            // Auto-nonaktif pricelist lama milik subcon yang sama (hanya jika header aktif)
            if ($data['status'] == '1') {
                $this->mainPricelistModel->deactivateBySubcon(
                    (int) $data['subcon_id'], $id_pricelist
                );
            }

            $pricingUnits = (array) ($this->request->getPost('pricing_unit_id') ?? []);

            foreach ($this->request->getPost('main_product_id') as $key => $value) {
                if ($this->request->getPost('main_product_id')[$key] != null) {
                    $data_detail = [
                        'main_pricelist_id' => $id_pricelist,
                        'main_product_id' => $this->request->getPost('main_product_id')[$key] ,
                        'total_price' => $this->request->getPost('total_price')[$key] ,
                        // Sudah dipastikan terisi oleh `rowsWithoutPricingUnit()`
                        // di atas; di sini tinggal disimpan.
                        'pricing_unit_id' => (int) ($pricingUnits[$key] ?? 0),
                        'status' => $this->request->getPost('status') ,
                    ];
                    $detailId = $this->mainPricelistDetailModel->insert($data_detail);

                    // Auto-nonaktif harga lama untuk produk+subcon sama (hanya jika detail aktif)
                    if ($detailId && $data_detail['status'] == '1') {
                        $this->mainPricelistDetailModel->deactivateDuplicateForSubcon(
                            (int) $data_detail['main_product_id'],
                            (int) $data['subcon_id'],
                            (int) $detailId
                        );
                    }
                }
            }

            addLogHistory(session()->get('user_id'), 'CREATE', 'main_pricelist');
            return redirect()->to('/dashboard/main_pricelist')->with('success', 'Main pricelist created successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to create main pricelist!');
        }
    }
    
    public function update($id)
    {
        $product = $this->mainPricelistModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_pricelist')->with('error', 'Main pricelist not found!');
        }
        
        $validationRules = [
            'subcon_id' => 'required',
            'start_date' => 'required',
            'end_date' => 'required',
            'status' => 'required',
        ];
        
        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'subcon_id'         => $this->request->getPost('subcon_id'),
            'start_date'         => $this->request->getPost('start_date'),
            'end_date'         => $this->request->getPost('end_date'),
            'status'         => $this->request->getPost('status'),
            'updated_by'      => session()->get('user_id'),
        ];
        
        if ($this->mainPricelistModel->update($id, $data)) {
            // Auto-nonaktif pricelist lama milik subcon yang sama jika header diaktifkan
            if ($data['status'] == '1') {
                $this->mainPricelistModel->deactivateBySubcon(
                    (int) $data['subcon_id'], (int) $id
                );
            }
            addLogHistory(session()->get('user_id'), 'UPDATE', 'main_pricelist');
            return redirect()->to('/dashboard/main_pricelist')->with('success', 'Main pricelist updated successfully!');
        } else {
            return redirect()->back()->withInput()->with('error', 'Failed to update main pricelist!');
        }
    }
    
    public function delete($id)
    {
        $product = $this->mainPricelistModel->find($id);
        if (!$product) {
            return redirect()->to('/dashboard/main_pricelist')->with('error', 'Main pricelist not found!');
        }

        $product_delete = $this->mainPricelistModel->update($id, ['status' => '0']);

        if ($product_delete) {
            $this->mainPricelistDetailModel->builder()->where('main_pricelist_id', $id)->update(['status' => '0']);
            addLogHistory(session()->get('user_id'), 'SOFT_DELETE', 'main_pricelist');
            return redirect()->to('/dashboard/main_pricelist')->with('success', 'Main Pricelist berhasil dinonaktifkan!');
        } else {
            return redirect()->to('/dashboard/main_pricelist')->with('error', 'Gagal menonaktifkan main pricelist!');
        }
    }

    public function restore($id)
    {
        $product = $this->mainPricelistModel->where('id', $id)->first();
        if (!$product) {
            return redirect()->to('/dashboard/main_pricelist')->with('error', 'Main pricelist not found!');
        }

        $this->mainPricelistModel->update($id, ['status' => '1']);

        // Auto-nonaktif pricelist lain milik subcon yang sama (header-level)
        $this->mainPricelistModel->deactivateBySubcon(
            (int) $product['subcon_id'], (int) $id
        );

        $this->mainPricelistDetailModel->builder()->where('main_pricelist_id', $id)->update(['status' => '1']);

        // Reaktivasi → untuk tiap produk di pricelist ini, nonaktifkan harga lama
        // milik subcon yang sama di pricelist lain.
        $details = $this->mainPricelistDetailModel->where('main_pricelist_id', $id)->findAll();
        foreach ($details as $d) {
            $this->mainPricelistDetailModel->deactivateDuplicateForSubcon(
                (int) $d['main_product_id'],
                (int) $product['subcon_id'],
                (int) $d['id']
            );
        }

        addLogHistory(session()->get('user_id'), 'RESTORE', 'main_pricelist');
        return redirect()->to('/dashboard/main_pricelist')->with('success', 'Main Pricelist berhasil dipulihkan!');
    }

    public function destroy($id)
    {
        $product = $this->mainPricelistModel->where('id', $id)->first();
        if (!$product) {
            return redirect()->to('/dashboard/main_pricelist')->with('error', 'Main pricelist not found!');
        }

        $this->mainPricelistDetailModel->builder()->where('main_pricelist_id', $id)->delete();
        $this->mainPricelistModel->where('id', $id)->delete();
        addLogHistory(session()->get('user_id'), 'HARD_DELETE', 'main_pricelist');
        return redirect()->to('/dashboard/main_pricelist')->with('success', 'Main Pricelist berhasil dihapus permanen!');
    }

    /**
     * Nomor baris yang berproduk tetapi belum bersatuan harga.
     *
     * Yang dikembalikan nomor urut sebagaimana dilihat operator (baris 1, 2, 3),
     * bukan indeks larik — pesan "pricing_unit_id is required" tidak memberi
     * tahu baris mana yang harus dibetulkan (§107).
     *
     * @return list<int>
     */
    private function rowsWithoutPricingUnit(): array
    {
        $products = (array) ($this->request->getPost('main_product_id') ?? []);
        $units    = (array) ($this->request->getPost('pricing_unit_id') ?? []);

        $missing = [];
        $rowNo   = 0;

        foreach ($products as $key => $productId) {
            if ($productId === null || $productId === '') {
                continue;
            }

            $rowNo++;

            if ((int) ($units[$key] ?? 0) <= 0) {
                $missing[] = $rowNo;
            }
        }

        return $missing;
    }

    public function generateCodeDocument($builder, $dateField = 'created_at'){
        $today  = date('Y-m-d');
        $prefix = date('Ymd');

        $last = $builder
            ->select("RIGHT(number, 3) AS nomor", false)
            ->where("DATE($dateField)", $today)
            ->orderBy('number', 'DESC')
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

                $subcon_id = (int) filter_var(trim($row[0]), FILTER_SANITIZE_NUMBER_INT);
                $start_date = $row[1];
                $end_date = $row[2];

                if (empty($subcon_id) && empty($start_date) && empty($end_date)) {
                    continue;
                }

                if (empty($subcon_id)) {
                    $errors[] = "Row {$rowNumber}: subcon_id is required";
                    $errorCount++;
                    continue;
                }

                if (empty($start_date)) {
                    $errors[] = "Row {$rowNumber}: start date is required";
                    $errorCount++;
                    continue;
                }

                if (empty($end_date)) {
                    $errors[] = "Row {$rowNumber}: end date is required";
                    $errorCount++;
                    continue;
                }

                $code = $this->generateCodeDocument(
                    $this->mainPricelistModel->builder()
                );

                $data = [
                    'number'         => 'PL'.$code,
                    'subcon_id'         => $subcon_id,
                    'start_date'         => $start_date,
                    'end_date'         => $end_date,
                    'status'         => 1,
                    'created_by'      => session()->get('user_id'),
                ];

                $insertId = $this->mainPricelistModel->insert($data);
                if ($insertId) {
                    // Auto-nonaktif pricelist lama milik subcon yang sama
                    $this->mainPricelistModel->deactivateBySubcon(
                        (int) $subcon_id, (int) $insertId
                    );
                    $successCount++;
                } else {
                    $errors[] = "Row {$rowNumber}: Failed to import main pricelist";
                    $errorCount++;
                }
            }

            if ($successCount > 0) {
                addLogHistory(session()->get('user_id'), 'IMPORT', 'main_pricelists');
            }

            $message = "Import completed: {$successCount} success, {$errorCount} failed";
            
            if ($errorCount > 0) {
                session()->setFlashdata('import_errors', $errors);
                return redirect()->to('/dashboard/main_pricelist')->with('warning', $message);
            }

            return redirect()->to('/dashboard/main_pricelist')->with('success', $message);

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
            'subcon_id',
            'start_date',
            'end_date',
        ];

        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:C1')->applyFromArray($headerStyle);

        $subcons = $this->subconModel->findAll();
        $subconList = array_map(function($subcon) {
            return $subcon['id'] . ' - ' . $subcon['name'];
        }, $subcons);

        $hiddenSheet = $spreadsheet->createSheet();
        $hiddenSheet->setTitle('Data');

        $row = 1;
        foreach ($subconList as $subcon) {
            $hiddenSheet->setCellValue('A' . $row, $subcon);
            $row++;
        }

        $hiddenSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $subconValidation = $sheet->getCell('A2')->getDataValidation();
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
        $subconValidation->setFormula1('Data!$A$1:$A$' . count($subconList));

        for ($i = 2; $i <= 1000; $i++) {
            $sheet->getCell('A' . $i)->setDataValidation(clone $subconValidation);
        }

        $exampleData = [
            [$subconList[0], '2026-01-01', '2026-01-20'],
            [$subconList[0], '2026-01-20', '2026-01-30'],
        ];
        $sheet->fromArray($exampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(20);

        $spreadsheet->setActiveSheetIndex(0);

        $filename = 'main_pricelist_import_template_' . date('Y-m-d_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

}