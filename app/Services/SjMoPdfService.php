<?php

declare(strict_types=1);

namespace App\Services;

use App\Controllers\PdfController;
use App\Models\MaterialOrderModel;
use App\Models\SubconModel;
use App\Models\Transactions;
use Dompdf\Dompdf;
use Psr\Log\LoggerInterface;

final class SjMoPdfService
{
    private const REL_DIR = 'files/sj_mo/';

    public function __construct(
        private readonly Transactions $transactionModel,
        private readonly MaterialOrderModel $materialOrderModel,
        private readonly SubconModel $subconModel,
        private readonly LoggerInterface $logger,
    ) {}

    public function pathFor(int $transactionId): string
    {
        return FCPATH . self::REL_DIR . 'sj_mo_' . $transactionId . '.pdf';
    }

    public function publicUrlFor(int $transactionId): string
    {
        return base_url(self::REL_DIR . 'sj_mo_' . $transactionId . '.pdf');
    }

    public function fileExists(int $transactionId): bool
    {
        return is_file($this->pathFor($transactionId));
    }

    /** Idempotent. Returns absolute path. Does not overwrite if file exists. */
    public function saveToFile(int $transactionId): string
    {
        $path = $this->pathFor($transactionId);
        if (is_file($path)) {
            return $path;
        }
        $dir = dirname($path);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Failed to create dir: ' . $dir);
        }
        $bytes = $this->renderPdfBytes($transactionId);
        if (file_put_contents($path, $bytes) === false) {
            throw new \RuntimeException('Failed to write PDF: ' . $path);
        }

        // §67: catat sidik jari SHA-256 begitu PDF terbit, supaya
        // perubahan berkas kelak dapat dideteksi. "Tidak ditimpa oleh
        // aplikasi" bukan hal yang sama dengan "tidak berubah": berkas
        // di disk dapat diganti dari luar.
        //
        // Kegagalan mencatat TIDAK menggagalkan penerbitan — PDF yang
        // sudah benar lebih berharga daripada catatannya, dan
        // `documents:verify-hash` akan menampilkan yang belum tercatat.
        try {
            \App\Support\ServiceFactory::documentPdfService()->record(
                type: \App\Enums\DocumentType::TRANSACTION,
                documentId: $transactionId,
                pdfKind: 'sj_mo',
                filePath: $path,
            );
        } catch (\Throwable $e) {
            $this->logger->error('[PDF] Gagal mencatat sidik jari sj_mo: ' . $e->getMessage());
        }

        return $path;
    }

    private function renderPdfBytes(int $transactionId): string
    {
        $transaction    = $this->transactionModel->getWithDetails($transactionId);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($transactionId);
        $irc            = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);
        $transactionNo  = (new PdfController())->getNumber($transactionId, 'created_at');

        $html = view('pdf/sj_mo', [
            'no_surat'        => $transaction['code'],
            'tanggal'         => $transaction['date'],
            'penerima_name'   => $transaction['vendor'],
            'items'           => $materialOrders,
            'total_qty'       => 15,
            'transaction'     => $transaction,
            'transaction_no'  => $transactionNo,
            'irc'             => $irc,
        ]);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return (string) $dompdf->output();
    }
}
