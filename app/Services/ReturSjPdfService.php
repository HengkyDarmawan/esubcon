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
 * Surat jalan retur (AUDIT_AND_REFACTOR.md §37, §67).
 *
 * Sebelumnya `PdfController` hanya men-*stream* halamannya: berkasnya tidak
 * pernah tersimpan, dan karena tidak tersimpan ia juga tidak bersidik jari.
 * Surat jalan yang dicetak hari ini karena itu tidak dapat dibuktikan sama
 * dengan yang dicetak kemarin untuk retur yang sama.
 *
 * Mengikuti pola ketujuh generator lain: generate once, never overwrite, lalu
 * catat SHA-256-nya.
 */
final class ReturSjPdfService
{
    private const REL_DIR = 'files/retur_sj/';

    public function __construct(
        private readonly SubconModel $subconModel,
        private readonly LoggerInterface $logger,
    ) {}

    public function pathFor(int $returId): string
    {
        return FCPATH . self::REL_DIR . 'retur_sj_' . $returId . '.pdf';
    }

    public function publicUrlFor(int $returId): string
    {
        return base_url(self::REL_DIR . 'retur_sj_' . $returId . '.pdf');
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
                pdfKind: 'retur_sj',
                filePath: $path,
            );
        } catch (\Throwable $e) {
            $this->logger->error('[PDF] Gagal mencatat sidik jari retur_sj: ' . $e->getMessage());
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

        $html = view('pdf/sj_retur', [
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
