<?php

declare(strict_types=1);

namespace App\Services;

use App\Controllers\PdfController;
use App\Models\DeliveryMaterialModel;
use App\Models\SubconModel;
use App\Models\Transactions;
use Dompdf\Dompdf;
use Psr\Log\LoggerInterface;

final class DeliveryMaterialSjPdfService
{
    private const REL_DIR = 'files/delivery_material_sj/';

    public function __construct(
        private readonly DeliveryMaterialModel $deliveryMaterialModel,
        private readonly Transactions $transactionModel,
        private readonly SubconModel $subconModel,
        private readonly LoggerInterface $logger,
    ) {}

    public function pathFor(int $deliveryId): string
    {
        return FCPATH . self::REL_DIR . 'delivery_material_sj_' . $deliveryId . '.pdf';
    }

    public function publicUrlFor(int $deliveryId): string
    {
        return base_url(self::REL_DIR . 'delivery_material_sj_' . $deliveryId . '.pdf');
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
                type: \App\Enums\DocumentType::DELIVERY_MATERIAL,
                documentId: $deliveryId,
                pdfKind: 'delivery_material_sj',
                filePath: $path,
            );
        } catch (\Throwable $e) {
            $this->logger->error('[PDF] Gagal mencatat sidik jari delivery_material_sj: ' . $e->getMessage());
        }

        return $path;
    }

    private function renderPdfBytes(int $deliveryId): string
    {
        $delivery = $this->deliveryMaterialModel->getWithDetails($deliveryId);
        if ($delivery === null) {
            throw new \RuntimeException('Delivery material not found: ' . $deliveryId);
        }

        $transactionId = $delivery['transaction_id']
            ?? $delivery['details'][0]['detail_transaction_id']
            ?? null;

        $transaction = $transactionId ? $this->transactionModel->getWithDetails($transactionId) : null;
        if (! $transaction) {
            throw new \RuntimeException('Transaction not found for delivery material ' . $deliveryId);
        }

        $pdfCtrl    = new PdfController();
        $deliveryNo = $pdfCtrl->getNumberDeliveryMaterial($deliveryId, 'created_at');
        $irc        = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);

        $html = view('pdf/sj_delivery', [
            'no_surat'         => $transaction['code'],
            'tanggal'          => $delivery['date'] ?? $transaction['date'],
            'penerima_name'    => $transaction['vendor'],
            'total_qty'        => 15,
            'transaction_no'   => $deliveryNo,
            'irc'              => $irc,
            'transaction'      => $transaction,
            'deliveryProduct'  => $delivery,
            'po_no'            => $deliveryNo['po'],
            'so_no'            => $deliveryNo['so'],
            'customer_name'    => $transaction['vendor'],
            'customer_address' => $transaction['subcons_address'] ?? '',
            'customer_address2'=> '',
            'customer_city'    => '',
        ]);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return (string) $dompdf->output();
    }
}
