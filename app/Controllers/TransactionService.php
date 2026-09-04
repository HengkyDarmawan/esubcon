<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\SubconModel;
use App\Models\TransactionServiceModel;
use App\Models\TransactionServiceDetailModel;
use App\Repositories\TransactionServiceRepository;
use App\Support\ServiceFactory;
use CodeIgniter\HTTP\RedirectResponse;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TransactionService extends BaseController
{
    private const ROUTE_INDEX        = 'dashboard.transaction_service';
    private const SESSION_IMPORT_KEY = 'service_import_data';

    /** GET /transaction_service */
    public function index(): string
    {
        $dateFrom    = $this->request->getGet('date_from') ?: date('Y-m-01');
        $dateTo      = $this->request->getGet('date_to')   ?: date('Y-m-t');
        $subconId    = ! $this->scope()->canSeeAllSubcons() ? (int) $this->scope()->subconId() : null;
        $showDeleted = $this->request->getGet('show_deleted') == '1';

        $transactions = ServiceFactory::transactionServiceRepository()
            ->getList($dateFrom, $dateTo, $subconId, $showDeleted);

        return view('transaction_service/index', [
            'transactions' => $transactions,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'showDeleted'  => $showDeleted,
        ]);
    }

    /** POST /transaction_service/import */
    public function import(): RedirectResponse|string
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $file = $this->request->getFile('excel_file');

        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Pilih file Excel yang valid');
        }

        $allowedMimes = [
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/excel',
        ];
        if (! in_array($file->getMimeType(), $allowedMimes, true)) {
            return redirect()->back()->with('error', 'Hanya file Excel (.xlsx/.xls) yang diizinkan');
        }

        try {
            $spreadsheet = IOFactory::load($file->getTempName());
            $rows        = $spreadsheet->getActiveSheet()->toArray();
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        $db         = \Config\Database::connect();
        $code       = '';
        $vendor     = '';
        $rawDetails = [];

        // Parse baris Excel
        foreach ($rows as $row) {
            if (empty(array_filter($row))) {
                continue;
            }

            $col0 = trim((string) ($row[0] ?? ''));

            // Baris header: "No : 1.003/PPIC/NEXA-001/VI/2026"
            if (str_contains($col0, 'No :')) {
                $full   = trim(explode(' : ', $col0)[1] ?? '');
                $code   = $full;
                $vendor = trim(explode('/', $full)[2] ?? '');
                continue;
            }

            // Baris NO. (label kolom) — skip
            if (stripos($col0, 'NO.') !== false) {
                continue;
            }

            // Baris data: kolom B non-kosong
            if (empty($row[1])) {
                continue;
            }

            $rawDetails[] = [
                'product_code' => trim((string) $row[1]),
                'qty'          => (float) ($row[2] ?? 0),
                'keterangan'   => trim((string) ($row[3] ?? '')),
            ];
        }

        if (empty($code) || empty($vendor)) {
            return redirect()->back()->with('error', 'Header tidak terbaca. Pastikan format sudah benar (contoh: No : 1.001/PPIC/KODE-SUBCON/VI/2026).');
        }
        if (empty($rawDetails)) {
            return redirect()->back()->with('error', 'Tidak ada baris data yang ditemukan di file Excel.');
        }

        // Cek duplikat kode
        if ($db->table('transaction_services')->where('code', $code)->where('deleted_at IS NULL')->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kode transaksi <strong>' . esc($code) . '</strong> sudah ada di sistem.');
        }

        // Validasi subcon
        $subcon = $db->table('subcons')->where('code', $vendor)->get()->getRowArray();
        if (! $subcon) {
            return redirect()->back()->with('error', 'Subcon dengan kode <strong>' . esc($vendor) . '</strong> tidak ditemukan.');
        }
        $subconId = (int) $subcon['id'];

        $date = date('Y-m-d');

        // Validasi main_products + main_product_details per baris
        $errors  = [];
        $details = [];

        foreach ($rawDetails as $row) {
            $product = $db->table('main_products')
                ->where('code', $row['product_code'])
                ->get()->getRowArray();

            if (! $product) {
                $errors[] = 'Produk <strong>' . esc($row['product_code']) . '</strong> tidak ditemukan di main products.';
                continue;
            }

            $detail = $db->table('main_product_details')
                ->where('main_product_id', $product['id'])
                ->where('subcon_id', $subconId)
                ->get()->getRowArray();

            if (! $detail) {
                $errors[] = 'Detail produk <strong>' . esc($row['product_code']) . '</strong> untuk subcon <strong>' . esc($vendor) . '</strong> tidak ditemukan.';
                continue;
            }

            // Lookup harga finishing dari Main Pricelist Service
            $priceRow = $db->table('main_pricelist_service_details mpsd')
                ->select('mpsd.finishing')
                ->join('main_pricelist_services mps', 'mps.id = mpsd.main_pricelist_id')
                ->where('mps.subcon_id', $subconId)
                ->where('mps.start_date <=', $date)
                ->groupStart()
                    ->where('mps.end_date >=', $date)
                    ->orWhere('mps.end_date IS NULL', null, false)
                ->groupEnd()
                ->where('mps.status', 1)
                ->where('mpsd.main_product_id', $product['id'])
                ->where('mpsd.status', 1)
                ->orderBy('mps.start_date', 'DESC')
                ->limit(1)
                ->get()->getRowArray();

            if (! $priceRow || $priceRow['finishing'] === null) {
                $errors[] = 'Harga (finishing) produk <strong>' . esc($row['product_code']) . '</strong> tidak ditemukan atau sudah kadaluarsa di Main Pricelist Service.';
                continue;
            }

            $details[] = [
                'product_code'           => $row['product_code'],
                'product_name'           => $product['name'],
                'main_product_id'        => (int) $product['id'],
                'main_product_detail_id' => (int) $detail['id'],
                'qty'                    => $row['qty'],
                'price'                  => (float) $priceRow['finishing'],
                'keterangan'             => $row['keterangan'],
            ];
        }

        if (! empty($errors)) {
            return redirect()->back()->with('error', implode('<br>', $errors));
        }

        $sessionData = [
            'header' => [
                'code'      => $code,
                'vendor'    => $vendor,
                'date'      => $date,
                'subcon_id' => $subconId,
            ],
            'details' => $details,
        ];

        session()->set(self::SESSION_IMPORT_KEY, $sessionData);
        return view('transaction_service/preview', ['data' => $sessionData]);
    }

    /** POST /transaction_service/save */
    public function save(): RedirectResponse
    {
        if ($this->request->getMethod() !== 'POST') {
            return redirect()->back()->with('error', 'Invalid request method');
        }

        $sessionData = session()->get(self::SESSION_IMPORT_KEY);
        if (! $sessionData) {
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Data import tidak ditemukan. Silakan import ulang.');
        }

        $now    = date('Y-m-d H:i:s');
        $userId = (int) session()->get('user_id');

        // Ambil nilai yang sudah diedit user dari form
        $postQtys   = $this->request->getPost('qty')   ?? [];
        $postPrices = $this->request->getPost('price') ?? [];

        // Gabungkan data session dengan nilai editable dari POST
        $finalDetails = [];
        foreach ($sessionData['details'] as $i => $row) {
            $qty   = (float) ($postQtys[$i]   ?? $row['qty']);
            $price = (float) ($postPrices[$i] ?? $row['price'] ?? 0);
            $finalDetails[] = array_merge($row, [
                'qty'         => $qty,
                'price'       => $price,
                // §13: nilai uang tidak dihitung dengan float. Angka ini juga
                // dibandingkan mata dengan yang ditampilkan layar preview, jadi
                // keduanya memakai aritmetika yang sama — selisih pembulatan di
                // antara keduanya akan tampak seperti salah ketik operator.
                //
                // Harga jasa selalu PER PCS, jadi tidak ada konversi satuan di
                // sini — berbeda dari material (§12). Itu dinyatakan pada label
                // kolomnya, supaya tidak perlu disimpulkan dari kode.
                'total_price' => (float) bcmul((string) $qty, (string) $price, 2),
            ]);
        }

        $trxModel    = new TransactionServiceModel();
        $detailModel = new TransactionServiceDetailModel();

        $db = $trxModel->db;
        $db->transBegin();

        try {
            $transactionId = $trxModel->insert([
                'code'       => $sessionData['header']['code'],
                'date'       => $sessionData['header']['date'],
                'vendor'     => $sessionData['header']['vendor'],
                'subcon_id'  => $sessionData['header']['subcon_id'],
                'status'     => 0,
                'created_by' => $userId,
                'updated_by' => $userId,
            ], true);

            foreach ($finalDetails as $row) {
                $detailModel->insert([
                    'transaction_service_id' => $transactionId,
                    'main_product_id'        => $row['main_product_id'],
                    'main_product_detail_id' => $row['main_product_detail_id'],
                    'product_code'           => $row['product_code'],
                    'product_name'           => $row['product_name'],
                    'qty'                    => $row['qty'],
                    'price'                  => $row['price'],
                    'total_price'            => $row['total_price'],
                    'keterangan'             => $row['keterangan'],
                ]);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Save transaction service: ' . $e->getMessage());
            return redirect()->route(self::ROUTE_INDEX)
                ->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }

        // Generate PDF
        try {
            // §109: di luar webroot. Satu-satunya jalan menuju berkas ini
            // adalah rute `pdf/po_service/{id}`, yang memeriksa kepemilikan
            // subcon lebih dulu.
            $path = config('DocumentStorage')->pathFor('files/po_service/', 'po_service_' . $transactionId . '.pdf');
            $dir  = dirname($path);
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            if (! is_file($path)) {
                $irc  = (new SubconModel())->getMain();
                $html = view('pdf/po_service', [
                    'transaction' => array_merge(
                        $sessionData['header'],
                        ['id' => $transactionId, 'details' => $finalDetails]
                    ),
                    'irc' => $irc,
                ]);
                $dompdf = new Dompdf();
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                file_put_contents($path, $dompdf->output());
            }
        } catch (\Throwable $e) {
            log_message('warning', 'PDF service gagal id=' . $transactionId . ': ' . $e->getMessage());
        }

        session()->remove(self::SESSION_IMPORT_KEY);
        return redirect()->route(self::ROUTE_INDEX)
            ->with('success', 'Transaksi service berhasil disimpan!');
    }

    /** GET /transaction_service/cancel-import */
    public function cancelImport(): RedirectResponse
    {
        session()->remove(self::SESSION_IMPORT_KEY);
        return redirect()->to(route_to(self::ROUTE_INDEX))
            ->with('success', 'Import dibatalkan.');
    }

    /** GET /transaction_service/download-template */
    public function downloadTemplate(): never
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template');

        // Row 1: header code/vendor
        $sheet->setCellValue('A1', 'No : 1.002/PPIC/NEXA-001/VI/2026');

        // Row 2: date row + label kolom (NO. di col A agar parser mendeteksi sebagai date row)
        $sheet->setCellValue('A2', 'NO.');
        $sheet->setCellValue('B2', 'Kode Produk');
        $sheet->setCellValue('C2', 'QTY');
        $sheet->setCellValue('D2', 'Note');

        $sheet->getStyle('A2:D2')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFD9D9D9']],
        ]);

        // Baris contoh
        $sheet->setCellValue('A3', '1');
        $sheet->setCellValue('B3', 'S-001');
        $sheet->setCellValue('C3', '100');
        $sheet->setCellValue('D3', 'Contoh keterangan');

        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(10);
        $sheet->getColumnDimension('D')->setWidth(40);
        $sheet->getColumnDimension('E')->setWidth(30);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Template-import-service.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /** GET /transaction_service/view/{id} */
    public function view(int $id): RedirectResponse|string
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction_service', $id, 'dashboard.transaction_service')) {
            return $denied;
        }

        try {
            $transaction = ServiceFactory::transactionServiceRepository()->findWithDetailsOrFail($id);
        } catch (\App\Exceptions\NotFoundException) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Transaksi service tidak ditemukan');
        }

        return view('transaction_service/view', ['transaction' => $transaction]);
    }

    /** GET /transaction_service/delete/{id} */
    public function delete(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction_service', $id, 'dashboard.transaction_service')) {
            return $denied;
        }

        try {
            ServiceFactory::transactionServiceRepository()->softDelete($id);
            return redirect()->route(self::ROUTE_INDEX)->with('success', 'Transaksi service berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }

    /** GET /transaction_service/restore/{id} */
    public function restore(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction_service', $id, 'dashboard.transaction_service')) {
            return $denied;
        }

        try {
            ServiceFactory::transactionServiceRepository()->restore($id);
            return redirect()->route(self::ROUTE_INDEX)->with('success', 'Transaksi service berhasil dipulihkan.');
        } catch (\Throwable $e) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Gagal memulihkan: ' . $e->getMessage());
        }
    }

    /** GET /transaction_service/destroy/{id} */
    public function destroy(int $id): RedirectResponse
    {
        // §5: id datang dari URL; kepemilikannya diperiksa di sisi server.
        if ($denied = $this->denyUnlessOwns('transaction_service', $id, 'dashboard.transaction_service')) {
            return $denied;
        }

        try {
            ServiceFactory::transactionServiceRepository()->hardDelete($id);
            return redirect()->route(self::ROUTE_INDEX)->with('success', 'Transaksi service dihapus permanen.');
        } catch (\Throwable $e) {
            return redirect()->route(self::ROUTE_INDEX)->with('error', 'Gagal menghapus permanen: ' . $e->getMessage());
        }
    }

}
