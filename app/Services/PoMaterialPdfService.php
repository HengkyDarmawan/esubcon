<?php

declare(strict_types=1);

namespace App\Services;

use App\Controllers\PdfController;
use App\Models\MaterialOrderModel;
use App\Models\SubconModel;
use App\Models\Transactions;
use Dompdf\Dompdf;
use Psr\Log\LoggerInterface;

final class PoMaterialPdfService
{
    private const REL_DIR = 'files/po_material/';

    public function __construct(
        private readonly Transactions $transactionModel,
        private readonly MaterialOrderModel $materialOrderModel,
        private readonly SubconModel $subconModel,
        private readonly LoggerInterface $logger,
    ) {}

    public function pathFor(int $transactionId): string
    {
        return FCPATH . self::REL_DIR . 'po_material_' . $transactionId . '.pdf';
    }

    public function publicUrlFor(int $transactionId): string
    {
        return base_url(self::REL_DIR . 'po_material_' . $transactionId . '.pdf');
    }

    public function fileExists(int $transactionId): bool
    {
        return is_file($this->pathFor($transactionId));
    }

    /** Generate once, never overwrite — PDF is a permanent snapshot. Returns absolute path. */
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
                pdfKind: 'po_material',
                filePath: $path,
            );
        } catch (\Throwable $e) {
            $this->logger->error('[PDF] Gagal mencatat sidik jari po_material: ' . $e->getMessage());
        }

        return $path;
    }

    private function renderPdfBytes(int $transactionId): string
    {
        $transaction    = $this->transactionModel->getWithDetails($transactionId);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($transactionId);
        $irc            = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);
        $transactionNo  = (new PdfController())->getNumber($transactionId, 'created_at');

        $html = view('pdf/po_material', [
            'no_surat'        => $transaction['code'],
            'tanggal'         => $transaction['date'],
            'penerima_name'   => $transaction['vendor'],
            'items'           => $materialOrders,
            'total_qty'       => 15,
            'transaction'     => $transaction,
            'transaction_no'  => $transactionNo,
            'irc'             => $irc,
            'attention_kiri'  => null,
            'attention_kanan' => null,
            'sign_prepared'   => null,
            'sign_checked'    => null,
            'sign_approved'   => null,
        ]);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return (string) $dompdf->output();
    }
}
