<?php

declare(strict_types=1);

namespace App\Services;

use App\Controllers\PdfController;
use App\Models\DeliveryProductModel;
use App\Models\SubconModel;
use App\Models\Transactions;
use Dompdf\Dompdf;
use Psr\Log\LoggerInterface;

final class DeliveryProductPoGrPdfService
{
    private const REL_DIR = 'files/delivery_product_po_gr/';

    public function __construct(
        private readonly DeliveryProductModel $deliveryProductModel,
        private readonly Transactions $transactionModel,
        private readonly SubconModel $subconModel,
        private readonly LoggerInterface $logger,
    ) {}

    public function pathFor(int $deliveryId): string
    {
        return FCPATH . self::REL_DIR . 'delivery_product_po_gr_' . $deliveryId . '.pdf';
    }

    public function publicUrlFor(int $deliveryId): string
    {
        return base_url(self::REL_DIR . 'delivery_product_po_gr_' . $deliveryId . '.pdf');
    }

    public function fileExists(int $deliveryId): bool
    {
        return is_file($this->pathFor($deliveryId));
    }

    /** Generate once, never overwrite — PDF is a permanent snapshot. Returns absolute path. */
    public function saveToFile(int $deliveryId): string
    {
        $path = $this->pathFor($deliveryId);
        if (is_file($path)) {
            return $path;
        }
        $dir = dirname($path);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Failed to create dir: ' . $dir);
        }
        $bytes = $this->renderPdfBytes($deliveryId);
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
                type: \App\Enums\DocumentType::DELIVERY_PRODUCT,
                documentId: $deliveryId,
                pdfKind: 'delivery_product_po_gr',
                filePath: $path,
            );
        } catch (\Throwable $e) {
            $this->logger->error('[PDF] Gagal mencatat sidik jari delivery_product_po_gr: ' . $e->getMessage());
        }

        return $path;
    }

    private function renderPdfBytes(int $deliveryId): string
    {
        $deliveryProduct = $this->deliveryProductModel->getWithDetails($deliveryId);
        if ($deliveryProduct === null) {
            throw new \RuntimeException('Delivery product not found: ' . $deliveryId);
        }

        $transactionId = $deliveryProduct['transaction_id']
            ?? $deliveryProduct['details'][0]['detail_transaction_id']
            ?? null;

        $transaction = $transactionId ? $this->transactionModel->getWithDetails($transactionId) : null;
        if (! $transaction) {
            throw new \RuntimeException('Transaction not found for delivery ' . $deliveryId);
        }

        $pdfCtrl    = new PdfController();
        $deliveryNo = $pdfCtrl->getNumberDelivery($deliveryId, 'created_at');
        $irc        = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);

        $html = view('pdf/po_gr_delivery', [
            'no_surat'        => $transaction['code'],
            'tanggal'         => $deliveryProduct['date'] ?? $transaction['date'],
            'penerima_name'   => $transaction['vendor'],
            'total_qty'       => 15,
            'transaction_no'  => $deliveryNo,
            'irc'             => $irc,
            'transaction'     => $transaction,
            'deliveryProduct' => $deliveryProduct,
        ]);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return (string) $dompdf->output();
    }
}
