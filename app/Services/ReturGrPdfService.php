<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\ReturDirection;
use App\Models\SubconModel;
use App\Support\ServiceFactory;
use Dompdf\Dompdf;
use Psr\Log\LoggerInterface;

/**
 * Bukti terima barang retur / GR-PO (AUDIT_AND_REFACTOR.md §37, §67).
 *
 * Pasangan surat jalannya: surat jalan menyatakan apa yang DIKIRIM, bukti terima
 * menyatakan apa yang benar-benar DITERIMA. §37 menetapkan yang kedua sebagai
 * dasar perhitungan, jadi ia harus punya dokumennya sendiri — bukan sekadar
 * angka di layar.
 *
 * Diterbitkan setelah retur dikonfirmasi, sehingga `qty_received` sudah terisi.
 * Mengikuti pola generator lain: generate once, never overwrite, lalu catat
 * SHA-256-nya.
 */
final class ReturGrPdfService
{
    private const REL_DIR = 'files/retur_gr/';

    public function __construct(
        private readonly SubconModel $subconModel,
        private readonly LoggerInterface $logger,
    ) {}

    public function pathFor(int $returId): string
    {
        return FCPATH . self::REL_DIR . 'retur_gr_' . $returId . '.pdf';
    }

    public function publicUrlFor(int $returId): string
    {
        return base_url(self::REL_DIR . 'retur_gr_' . $returId . '.pdf');
    }

    public function fileExists(int $returId): bool
    {
        return is_file($this->pathFor($returId));
    }

    /** Generate once, never overwrite — PDF adalah potret permanen. */
    public function saveToFile(int $returId): string
    {
        $path = $this->pathFor($returId);

        if (is_file($path)) {
            return $path;
        }

        $dir = dirname($path);

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \RuntimeException('Gagal membuat direktori: ' . $dir);
        }

        if (file_put_contents($path, $this->renderPdfBytes($returId)) === false) {
            throw new \RuntimeException('Gagal menulis PDF: ' . $path);
        }

        // §67: sidik jari dicatat begitu PDF terbit, supaya perubahan berkas
        // kelak dapat dideteksi. Kegagalan mencatat TIDAK menggagalkan
        // penerbitan — `documents:verify-hash` akan menampilkan yang belum
        // tercatat.
        try {
            ServiceFactory::documentPdfService()->record(
                type: DocumentType::RETUR,
                documentId: $returId,
                pdfKind: 'retur_gr',
                filePath: $path,
            );
        } catch (\Throwable $e) {
            $this->logger->error('[PDF] Gagal mencatat sidik jari retur_gr: ' . $e->getMessage());
        }

        return $path;
    }

    private function renderPdfBytes(int $returId): string
    {
        $retur = ServiceFactory::returService()->find($returId);

        if ($retur === null) {
            throw new \RuntimeException('Retur tidak ditemukan: ' . $returId);
        }

        $direction = ReturDirection::from((string) $retur['direction']);

        $html = view('pdf/po_gr_retur', [
            'retur'      => $retur,
            'pengirim'   => $this->subconOf($retur['from_subcon_id']),
            'penerima'   => $this->subconOf($retur['to_subcon_id']),
            'judul_arah' => $direction->label(),
        ]);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /** @return array<string, mixed>|null */
    private function subconOf(mixed $subconId): ?array
    {
        if (empty($subconId)) {
            return null;
        }

        // withDeleted(): subcon yang sudah dihapus tetap harus terbaca di
        // dokumen lama, kalau tidak surat jalannya kehilangan salah satu pihak.
        return $this->subconModel->withDeleted()->find((int) $subconId);
    }
}
