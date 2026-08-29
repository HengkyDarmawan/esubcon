<?php

declare(strict_types=1);

namespace App\Services;

use App\Controllers\PdfController;
use App\Models\MaterialOrderModel;
use App\Models\SubconModel;
use App\Models\Transactions;
use Dompdf\Dompdf;
use Psr\Log\LoggerInterface;

final class PoFgPdfService
{
    private const REL_DIR = 'files/po_fg/';

    public function __construct(
        private readonly Transactions $transactionModel,
        private readonly MaterialOrderModel $materialOrderModel,
        private readonly SubconModel $subconModel,
        private readonly LoggerInterface $logger,
    ) {}

    public function pathFor(int $transactionId): string
    {
        return FCPATH . self::REL_DIR . 'po_fg_' . $transactionId . '.pdf';
    }

    public function publicUrlFor(int $transactionId): string
    {
        return base_url(self::REL_DIR . 'po_fg_' . $transactionId . '.pdf');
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
                pdfKind: 'po_fg',
                filePath: $path,
            );
        } catch (\Throwable $e) {
            $this->logger->error('[PDF] Gagal mencatat sidik jari po_fg: ' . $e->getMessage());
        }

        return $path;
    }

    private function renderPdfBytes(int $transactionId): string
    {
        $transaction    = $this->transactionModel->getWithDetails($transactionId);
        $materialOrders = $this->materialOrderModel->getOrdersByPO($transactionId);
        $irc            = $this->subconModel->getMainForTransaction($transaction['main_subcon_id'] ?? null);

        $globalStock = [];
        foreach ($transaction['details'] as $detail) {
            foreach ($detail['boms'] as $idx => $mat) {
                $globalStock[$idx] = ($globalStock[$idx] ?? 0) + $mat['material_quantity_real'];
            }
        }

        $products  = [];
        $materials = [];
        foreach ($transaction['details'] as $detail) {
            $mainShortage = (($detail['product'] ? $detail['product']['quantity'] : 0) - $detail['qty']);
            if ($mainShortage != $detail['qty']) {
                $products[] = [
                    'product' => $detail['product'],
                    'qty'     => ($mainShortage > 0) ? $detail['qty'] : $detail['qty'] + $mainShortage,
                ];
            }
            foreach ($detail['boms'] as $i => $material) {
                $availableBefore = $globalStock[$i];
                $needed          = ($detail['product']['quantity'] - $detail['qty']) * $material['material_quantity'];
                $availableAfter  = $availableBefore;

                if ($needed > 0) {
                    if ($needed <= $availableBefore) {
                        $availableAfter = $availableBefore - $needed;
                    } else {
                        $availableAfter = 0;
                    }
                }
                if ($mainShortage < 0) {
                    $materials[] = [
                        'material' => $material,
                        'qty'      => ($availableBefore < ($needed * -1)) ? $availableBefore : ($needed * -1),
                    ];
                }
                $globalStock[$i] = $availableAfter;
            }
        }

        $pdfCtrl       = new PdfController();
        $transactionNo = $pdfCtrl->getNumber($transactionId, 'created_at');

        $html = view('pdf/po_fg', [
            'no_surat'        => $transaction['code'],
            'tanggal'         => $transaction['date'],
            'penerima_name'   => $transaction['vendor'],
            'transaction'     => $transaction,
            'items'           => $materialOrders,
            'total_qty'       => 15,
            'products'        => $products,
            'materials'       => $materials,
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
