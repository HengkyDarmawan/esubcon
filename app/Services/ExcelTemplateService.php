<?php

declare(strict_types=1);

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Psr\Log\LoggerInterface;

final class ExcelTemplateService extends BaseService
{
    private const COMPANY_NAME    = 'PT. IRC INOAC INDONESIA';
    private const COMPANY_ADDRESS = 'Jl. Hayam Wuruk No.8 Wisma Hayam Wuruk Lt. 7';
    private const COMPANY_PHONE   = 'Telepon : (021) 3500909, Factory : (021) 5903929';

    private const HEADERS = [
        'KODE BARANG/CODE ITEMS',
        'NAMA BARANG / DESCRIPTION',
        'SATUAN/UNIT',
        'KWANTUM/QUANTITY',
        'SCHEDULE PENERIMAAN/DELIVERY',
        'HARGA SATUAN/PRICE/UNIT',
        'JUMLAH/TOTAL PRICE',
    ];

    private const SAMPLE_ROWS = [
        ['FCS-613.0', 'WV17670-RUBBER FOOT', 'PIECE', '9800', '30/09/2025', '2398.00', '23500400.00'],
        ['FCS-662.1', 'ZS74820-RUBBER SHEET F', 'PIECE', '2000', '30/09/2025', '1191.00', '2382000.00'],
        ['FCS-663.1', 'ZS74830-RUBBER SHEET R', 'PIECE', '2000', '30/09/2025', '1152.00', '2304000.00'],
        ['FCS-895.1', 'KEY WEIGHT W KBFD-0225', 'PIECE', '99000', '30/09/2025', '582.00', '57618000.00'],
        ['FCS-896.1', 'KEY WEIGHT B KBFD-0226', 'PIECE', '70000', '30/09/2025', '523.00', '36610000.00'],
    ];

    public function __construct(LoggerInterface $logger)
    {
        parent::__construct($logger);
    }

    /** Stream a Purchase Order Excel template to the browser. */
    public function streamPurchaseOrderTemplate(): never
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();

        $this->renderTitleBlock($sheet);
        $this->renderMetadataBlock($sheet);
        $this->renderHeaderRow($sheet);
        $this->renderSampleRows($sheet);
        $this->renderTotalsBlock($sheet, 13 + count(self::SAMPLE_ROWS) + 2);
        $this->applyColumnWidths($sheet);

        $writer   = new Xlsx($spreadsheet);
        $filename = 'PO_Template_' . date('Y-m-d') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    private function renderTitleBlock($sheet): void
    {
        $sheet->setCellValue('A1', 'PURCHASE ORDER');
        $sheet->mergeCells('A1:G1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

        $sheet->setCellValue('A2', self::COMPANY_NAME);
        $sheet->setCellValue('A3', self::COMPANY_ADDRESS);
        $sheet->setCellValue('A4', self::COMPANY_PHONE);
    }

    private function renderMetadataBlock($sheet): void
    {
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
    }

    private function renderHeaderRow($sheet): void
    {
        $columns = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
        foreach (self::HEADERS as $index => $title) {
            $sheet->setCellValue($columns[$index] . '12', $title);
        }

        $sheet->getStyle('A12:G12')->applyFromArray([
            'font'    => ['bold' => true],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'color' => ['rgb' => 'E0E0E0']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }

    private function renderSampleRows($sheet): void
    {
        $rowNumber = 13;
        foreach (self::SAMPLE_ROWS as $row) {
            $sheet->setCellValue('A' . $rowNumber, $row[0]);
            $sheet->setCellValue('B' . $rowNumber, $row[1]);
            $sheet->setCellValue('C' . $rowNumber, $row[2]);
            $sheet->setCellValue('D' . $rowNumber, $row[3]);
            $sheet->setCellValue('E' . $rowNumber, $row[4]);
            $sheet->setCellValue('F' . $rowNumber, $row[5]);
            $sheet->setCellValue('G' . $rowNumber, $row[6]);
            $rowNumber++;
        }
    }

    private function renderTotalsBlock($sheet, int $totalRow): void
    {
        $sheet->setCellValue('F' . $totalRow,       'Total Harga/Total Price Before Tax');
        $sheet->setCellValue('G' . $totalRow,       '1308354630.00');
        $sheet->setCellValue('F' . ($totalRow + 1), 'P P N / V A T');
        $sheet->setCellValue('G' . ($totalRow + 1), '143919009.30');
        $sheet->setCellValue('F' . ($totalRow + 2), 'Jumlah / Total');
        $sheet->setCellValue('G' . ($totalRow + 2), '1452273639.30');
    }

    private function applyColumnWidths($sheet): void
    {
        $widths = ['A' => 15, 'B' => 35, 'C' => 10, 'D' => 15, 'E' => 15, 'F' => 15, 'G' => 15];
        foreach ($widths as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
    }
}
