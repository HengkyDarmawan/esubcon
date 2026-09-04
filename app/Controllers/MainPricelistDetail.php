<?php

namespace App\Controllers;

use App\Models\MainProductModel;
use App\Models\MainPricelistModel;
use App\Models\MainPricelistDetailModel;
use App\Models\UnitModel;
use App\Controllers\BaseController;
use App\Support\ServiceFactory;
use CodeIgniter\HTTP\ResponseInterface;

class MainPricelistDetail extends BaseController
{
    protected $mainProductModel;
    protected $mainPricelistModel;
    protected $mainPricelistDetailModel;
    protected $unitModel;
    protected $db;

    public function __construct()
    {
        $this->mainProductModel = new MainProductModel();
        $this->mainPricelistModel = new MainPricelistModel();
        $this->mainPricelistDetailModel = new MainPricelistDetailModel();
        $this->unitModel = new UnitModel();
        $this->db = \Config\Database::connect();
    }
    
    /**
     * Satuan harga dari form, atau null bila tidak dipilih.
     *
     * Idiom `> 0 ? : null` dipakai sama seperti
     * `Pricelist::withServerComputedPrices()` (app/Controllers/Pricelist.php:240):
     * string kosong dari `<select>` tidak boleh menjadi `0`, karena `0` bukan id
     * satuan yang sah dan akan ditolak FK `mpd_pricing_unit_id_foreign`.
     */
    private function pricingUnitId(): ?int
    {
        $id = (int) $this->request->getPost('pricing_unit_id');

        return $id > 0 ? $id : null;
    }

    /**
     * Nama satuan -> id, untuk import Excel.
     *
     * Orang mengetik `kg` di spreadsheet, bukan angka 3. Pencocokan tidak
     * memandang besar-kecil huruf maupun spasi di tepi; nama yang tidak dikenal
     * mengembalikan null supaya pemanggil dapat MENGGAGALKAN barisnya — bukan
     * menyimpannya tanpa satuan diam-diam.
     *
     * @return array<string, int> nama satuan huruf kecil => id
     */
    private function unitIdsByName(): array
    {
        $map = [];

        foreach ($this->unitModel->findAll() as $unit) {
            $map[mb_strtolower(trim((string) $unit['name']))] = (int) $unit['id'];
        }

        return $map;
    }

    public function create()
    {
        $validationRules = [
            'main_pricelist_id' => 'required',
            'main_product_id' => 'required',
            'total_price' => 'required',
            'status' => 'required',
            // §11: satuan harga WAJIB untuk baris baru. Harga tanpa satuan
            // tidak dapat dikonversi, sehingga subtotalnya hanya bisa ditebak
            // — dan §149 melarang menebak angka yang dipakai settlement.
            'pricing_unit_id' => 'required|is_natural_no_zero',
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'main_pricelist_id'         => $this->request->getPost('main_pricelist_id'),
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'compound_price'         => 0,
            'berat_bahan'         => 0,
            'harga_material'         => 0,
            'harga_proses'         => 0,
            'harga_check'         => 0,
            'harga_pack'         => 0,
            'harga_reject'         => 0,
            'harga_oh_cost'         => 0,
            'grand_total_price'         => 0,
            'total_price'         => $this->request->getPost('total_price'),
            'pricing_unit_id' => $this->pricingUnitId(),
            'status'         => $this->request->getPost('status'),
            'created_by'      => session()->get('user_id'),
        ];
        
        $detailId = $this->mainPricelistDetailModel->insert($data);
        if ($detailId) {
            // Auto-nonaktif harga lama untuk produk+subcon sama (hanya jika detail aktif)
            if ($data['status'] == '1') {
                $header = $this->mainPricelistModel->find($data['main_pricelist_id']);
                if ($header) {
                    $this->mainPricelistDetailModel->deactivateDuplicateForSubcon(
                        (int) $data['main_product_id'],
                        (int) $header['subcon_id'],
                        (int) $detailId
                    );
                }
            }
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
            // Sengaja `permit_empty`, bukan `required`: baris lama belum
            // bersatuan, dan §146 menuntut baris yang sudah ada tetap dapat
            // disunting. Satuannya diisi ketika operator memang tahu jawabannya.
            'pricing_unit_id' => 'permit_empty|is_natural_no_zero',
        ];

        if (!$this->validate($validationRules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'main_pricelist_id'         => $this->request->getPost('main_pricelist_id'),
            'main_product_id'         => $this->request->getPost('main_product_id'),
            'compound_price'         => 0,
            'berat_bahan'         => 0,
            'harga_material'         => 0,
            'harga_proses'         => 0,
            'harga_check'         => 0,
            'harga_pack'         => 0,
            'harga_reject'         => 0,
            'harga_oh_cost'         => 0,
            'grand_total_price'         => 0,
            'total_price'         => $this->request->getPost('total_price'),
            'pricing_unit_id' => $this->pricingUnitId(),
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

    /**
     * Isi satuan harga baris yang masih kosong dengan satuan STOK produknya
     * (AUDIT_AND_REFACTOR.md §12, §69, §144).
     *
     * ---------------------------------------------------------------------
     * KENAPA INI TIDAK DILAKUKAN MIGRATION
     *
     * Menetapkan satuan harga adalah keputusan komersial, bukan perbaikan
     * skema. Harga Rp2.000 untuk barang berstok PCS memang hampir pasti per
     * pcs — tetapi "hampir pasti" bukan dasar untuk mengubah angka yang dipakai
     * settlement (§27) tanpa ada yang menyetujuinya. §144 melarang perbaikan
     * diam-diam atas data yang tidak konsisten.
     *
     * Karena itu bentuknya tombol: layar memperlihatkan lebih dulu apa yang
     * akan diisi, seseorang menyetujuinya, dan tindakan itu tercatat.
     * ---------------------------------------------------------------------
     *
     * Hanya menyentuh baris yang `pricing_unit_id`-nya NULL pada pricelist yang
     * diminta, dan hanya bila produknya sendiri punya satuan. Produk tanpa
     * satuan dilaporkan apa adanya — tidak ada satuan yang dikarang untuknya.
     */
    public function fillMissingUnits($mainPricelistId)
    {
        $mainPricelistId = (int) $mainPricelistId;

        $rows = $this->db->table('main_pricelist_details d')
            ->select('d.id, d.main_product_id, mp.code AS product_code, mp.unit_id')
            ->join('main_products mp', 'mp.id = d.main_product_id', 'left')
            ->where('d.main_pricelist_id', $mainPricelistId)
            ->where('d.pricing_unit_id', null)
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return redirect()->back()->with('success', 'Semua baris sudah punya satuan harga.');
        }

        $filled  = 0;
        $skipped = [];

        foreach ($rows as $row) {
            $unitId = (int) ($row['unit_id'] ?? 0);

            if ($unitId <= 0) {
                $skipped[] = (string) ($row['product_code'] ?? ('#' . $row['id']));

                continue;
            }

            $this->mainPricelistDetailModel->update((int) $row['id'], [
                'pricing_unit_id' => $unitId,
                'updated_by'      => session()->get('user_id'),
            ]);

            $filled++;
        }

        // §69: ini mengubah dasar perhitungan uang, jadi harus dapat ditelusuri
        // siapa dan kapan — bukan sekadar muncul sebagai kolom yang tiba-tiba
        // terisi.
        ServiceFactory::auditService()->record(
            action: 'PRICELIST_UNITS_FILLED',
            entityType: 'main_pricelist',
            entityId: $mainPricelistId,
            before: ['rows_without_unit' => count($rows)],
            after: ['filled' => $filled, 'skipped' => $skipped],
            reason: 'Diisi dari satuan stok produk lewat layar Main Pricelist Detail.',
            userId: (int) (session()->get('user_id') ?? 0) ?: null,
        );

        addLogHistory(session()->get('user_id'), 'UPDATE', 'main_pricelist_detail');

        if ($skipped !== []) {
            return redirect()->back()->with(
                'warning',
                sprintf(
                    '%d baris terisi. %d dilewati karena produknya sendiri belum punya satuan: %s. '
                    . 'Tetapkan satuan produknya lebih dulu, atau isi baris ini lewat Edit.',
                    $filled,
                    count($skipped),
                    implode(', ', $skipped),
                ),
            );
        }

        return redirect()->back()->with(
            'success',
            sprintf('%d baris terisi dengan satuan stok produknya.', $filled),
        );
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
            $unitIds = $this->unitIdsByName();

            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2;

                if (empty(array_filter($row))) {
                    continue;
                }

                $main_pricelist_id = (int) filter_var(trim($row[0]), FILTER_SANITIZE_NUMBER_INT);
                $main_product_id = (int) filter_var(trim($row[1]), FILTER_SANITIZE_NUMBER_INT);
                $total_price = $row[2];
                $unit_name = isset($row[3]) ? trim((string) $row[3]) : '';
                // $status = $row[3];
                // $compound_price = $row[4];
                // $berat_bahan = $row[5];
                // $harga_material = $row[6];
                // $harga_proses = $row[7];
                // $harga_check = $row[8];
                // $harga_pack = $row[9];
                // $harga_reject = $row[10];
                // $harga_oh_cost = $row[11];
                // $grand_total_price = $row[12];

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

                // §11: satuan harga wajib, dan nama yang tidak dikenal
                // MENGGAGALKAN barisnya. Menyimpannya sebagai null akan
                // menghasilkan baris berharga tanpa satuan — persis keadaan yang
                // sedang diperbaiki.
                if ($unit_name === '') {
                    $errors[] = "Row {$rowNumber}: satuan harga is required";
                    $errorCount++;
                    continue;
                }

                $pricingUnitId = $unitIds[mb_strtolower($unit_name)] ?? null;

                if ($pricingUnitId === null) {
                    $errors[] = "Row {$rowNumber}: satuan harga '{$unit_name}' tidak dikenal";
                    $errorCount++;
                    continue;
                }

                $data = [
                    'main_pricelist_id' => $main_pricelist_id,
                    'main_product_id' => $main_product_id,
                    'total_price' => $total_price,
                    'pricing_unit_id' => $pricingUnitId,
                    'status' => 1,
                    'compound_price' => 0,
                    'berat_bahan' => 0,
                    'harga_material' => 0,
                    'harga_proses' => 0,
                    'harga_check' => 0,
                    'harga_pack' => 0,
                    'harga_reject' => 0,
                    'harga_oh_cost' => 0,
                    'grand_total_price' => 0,
                    'created_by' => session()->get('user_id'),
                ];

                $detailId = $this->mainPricelistDetailModel->insert($data);
                if ($detailId) {
                    // Auto-nonaktif harga lama untuk produk+subcon sama
                    $header = $this->mainPricelistModel->find($main_pricelist_id);
                    if ($header) {
                        $this->mainPricelistDetailModel->deactivateDuplicateForSubcon(
                            (int) $main_product_id,
                            (int) $header['subcon_id'],
                            (int) $detailId
                        );
                    }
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
            // §11: harga tidak berarti apa-apa tanpa satuannya. Diisi dengan
            // NAMA satuan (mis. `kg`), sesuai apa yang diketik orang di Excel.
            'Satuan harga',
            // 'Status',
            // 'Compound price',
            // 'Berat bahan',
            // 'Harga material',
            // 'Harga proses',
            // 'Harga check',
            // 'Harga pack',
            // 'Harga reject',
            // 'Harga oh cost',
            // 'Grand total price',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);

        $mainPricelists = $this->mainPricelistModel->findAll();
        $mainPricelistList = array_map(function($mainPricelist) {
            return $mainPricelist['id'] . ' - ' . $mainPricelist['number'];
        }, $mainPricelists);

        $mainProducts = $this->mainProductModel->findAll();
        $mainProductList = array_map(function($mainProduct) {
            return $mainProduct['id'] . ' - ' . $mainProduct['code'];
        }, $mainProducts);

        // Nama apa adanya, tanpa awalan id: itulah yang dicocokkan
        // `unitIdsByName()` saat berkasnya diimpor kembali.
        $unitList = array_map(static function (array $unit): string {
            return (string) $unit['name'];
        }, $this->unitModel->orderBy('name', 'ASC')->findAll());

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

        $row = 1;
        foreach ($unitList as $unitName) {
            $hiddenSheet->setCellValue('C' . $row, $unitName);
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

        // Satuan harga dipilih dari daftar, bukan diketik bebas — mengetik
        // sendiri adalah cara tercepat menghasilkan baris yang ditolak import.
        if ($unitList !== []) {
            $unitValidation = $sheet->getCell('D2')->getDataValidation();
            $unitValidation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
            $unitValidation->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
            $unitValidation->setAllowBlank(false);
            $unitValidation->setShowInputMessage(true);
            $unitValidation->setShowErrorMessage(true);
            $unitValidation->setShowDropDown(true);
            $unitValidation->setErrorTitle('Invalid satuan harga');
            $unitValidation->setError('Please select a satuan from the list');
            $unitValidation->setPromptTitle('Select satuan harga');
            $unitValidation->setPrompt('Harga ini untuk satuan apa? Pilih dari daftar.');
            $unitValidation->setFormula1('Data!$C$1:$C$' . count($unitList));
            for ($i = 2; $i <= 1000; $i++) {
                $sheet->getCell('D' . $i)->setDataValidation(clone $unitValidation);
            }
        }

        $exampleUnit = $unitList[0] ?? '';
        $exampleData = [
            [$mainPricelistList[0], $mainProductList[0], '11', $exampleUnit],
            [$mainPricelistList[0], $mainProductList[0], '22', $exampleUnit],
        ];
        $sheet->fromArray($exampleData, null, 'A2');

        $sheet->getColumnDimension('A')->setWidth(30);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(20);
        // $sheet->getColumnDimension('E')->setWidth(20);
        // $sheet->getColumnDimension('F')->setWidth(20);
        // $sheet->getColumnDimension('G')->setWidth(20);
        // $sheet->getColumnDimension('H')->setWidth(20);
        // $sheet->getColumnDimension('I')->setWidth(20);
        // $sheet->getColumnDimension('J')->setWidth(20);
        // $sheet->getColumnDimension('K')->setWidth(20);
        // $sheet->getColumnDimension('L')->setWidth(20);
        // $sheet->getColumnDimension('M')->setWidth(20);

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