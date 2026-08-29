<?php

declare(strict_types=1);

namespace App\Services;

use App\Controllers\PdfController;
use App\Models\DeliveryProductModel;
use App\Models\SubconModel;
use App\Models\Transactions;
use Dompdf\Dompdf;
use Psr\Log\LoggerInterface;

final class DeliveryProductSjPdfService
{
    private const REL_DIR = 'files/delivery_product_sj/';

    public function __construct(
        private readonly DeliveryProductModel $deliveryProductModel,
        private readonly Transactions $transactionModel,
        private readonly SubconModel $subconModel,
        private readonly LoggerInterface $logger,
    ) {}

    public function pathFor(int $deliveryId): string
    {
        return FCPATH . self::REL_DIR . 'delivery_product_sj_' . $deliveryId . '.pdf';
    }

    public function publicUrlFor(int $deliveryId): string
    {
        return base_url(self::REL_DIR . 'delivery_product_sj_' . $deliveryId . '.pdf');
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
                pdfKind: 'delivery_product_sj',
                filePath: $path,
            );
        } catch (\Throwable $e) {
            $this->logger->error('[PDF] Gagal mencatat sidik jari delivery_product_sj: ' . $e->getMessage());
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

        $pdfCtrl       = new PdfController();
        $deliveryNo    = $pdfCtrl->getNumberDelivery($deliveryId, 'created_at');

        // Delivery produk: barang mengalir dari subcon (mis. Nexa) ke subcon utama (IRC).
        // Jadi pengirim = subcon, penerima = subcon utama — kebalikan dari delivery material.
        $mainSubcon    = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);
        $sender        = ! empty($transaction['subcon_id'])
            ? $this->subconModel->withDeleted()->find($transaction['subcon_id'])
            : null;
        $sender      ??= [
            'name'    => $transaction['vendor'] ?? '-',
            'address' => $transaction['subcons_address'] ?? '',
            'phone'   => $transaction['subcons_phone'] ?? '',
        ];

        $html = view('pdf/sj_delivery', [
            'no_surat'         => $transaction['code'],
            'tanggal'          => $deliveryProduct['date'] ?? $transaction['date'],
            'penerima_name'    => $mainSubcon['name'] ?? '-',
            'total_qty'        => 15,
            'transaction_no'   => $deliveryNo,
            'irc'              => $sender,                       // header / "Hormat kami" = pengirim (subcon)
            'transaction'      => $transaction,
            'deliveryProduct'  => $deliveryProduct,
            'po_no'            => $deliveryNo['po'],
            'so_no'            => $deliveryNo['so'],
            'customer_name'    => $mainSubcon['name'] ?? '-',    // "Kepada Yth" = penerima (subcon utama / IRC)
            'customer_address' => $mainSubcon['address'] ?? '',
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
