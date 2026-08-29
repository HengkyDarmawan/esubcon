<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DocumentType;
use App\Exceptions\BusinessRuleException;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Dokumen yang sudah final tidak boleh disunting atau dihapus
 * (AUDIT_AND_REFACTOR.md §66, §73, §139).
 *
 * §66 menyebutkan dokumen yang wajib dijaga: PO Material, surat jalan material,
 * GR, konfirmasi produksi, QC final, surat jalan FG, dan penerimaan FG.
 * Setelah final, yang dilarang adalah mengubah qty, harga, satuan, tanggal,
 * rujukan — dan menghapusnya.
 *
 * Sebagian sudah dijaga: surat jalan material dan surat jalan FG menolak
 * disunting atau dihapus setelah `confirm`.
 *
 * Yang **tidak** dijaga adalah checkup. Sebuah checkup berstatus 3 — QC final
 * sudah selesai — dapat dihapus begitu saja. Dan sejak port 6 itu berakibat
 * langsung: penghapusan mengembalikan material lewat mutasi lawan, tetapi FG
 * yang sudah dikreditkan pada QC final **tidak ikut dibatalkan**. Hasilnya stok
 * FG yang tidak pernah diproduksi, dan §66 memang melarang penghapusannya sejak
 * awal — koreksi dilakukan lewat revisi/pembatalan, bukan dengan menghapus
 * sejarah (§73).
 */
final class DocumentFinalityService
{
    /**
     * Keadaan yang dianggap final per jenis dokumen.
     *
     * Dinyatakan sebagai data, bukan tersebar sebagai `if` di tiap controller
     * (§105) — sehingga pertanyaan "kapan dokumen ini dianggap selesai?" punya
     * satu tempat untuk dijawab.
     *
     * @var array<string, array{column: string, final: list<string>}>
     */
    private const FINAL_STATES = [
        'delivery_material' => ['column' => 'status', 'final' => ['confirm']],
        'delivery_product'  => ['column' => 'status', 'final' => ['confirm']],
        // Status 3 = QC final selesai, dan FG-nya sudah masuk persediaan (§51).
        'checkup'           => ['column' => 'status', 'final' => ['3']],
        // Retur memakai kosakata yang sama dengan pengiriman: draft lalu
        // confirm. Dua nama untuk satu keadaan membuat sebagian kode memeriksa
        // yang satu dan sebagian yang lain — dan dokumen final lolos disunting.
        'retur'             => ['column' => 'status', 'final' => ['confirm']],
    ];

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /** Apakah dokumen ini sudah final? */
    public function isFinal(DocumentType $type, int $id): bool
    {
        $rule = self::FINAL_STATES[$type->value] ?? null;

        if ($rule === null) {
            return false;
        }

        $row = $this->db->table($type->table())
            ->select($rule['column'])
            ->where('id', $id)
            ->get()->getFirstRow('array');

        if ($row === null) {
            return false;
        }

        return in_array((string) $row[$rule['column']], $rule['final'], true);
    }

    /**
     * Hentikan penyuntingan dokumen final (§66).
     *
     * @throws BusinessRuleException
     */
    public function assertEditable(DocumentType $type, int $id, string $what = 'diubah'): void
    {
        if (! $this->isFinal($type, $id)) {
            return;
        }

        throw BusinessRuleException::ruleViolation(
            rule: sprintf(
                '%s %s sudah final dan tidak dapat %s. Lakukan koreksi lewat revisi atau pembatalan, '
                . 'agar kejadian aslinya tetap terbaca.',
                $type->label(),
                $this->codeOf($type, $id) ?? "#{$id}",
                $what,
            ),
            context: ['document_type' => $type->value, 'document_id' => $id, 'action' => $what],
        );
    }

    /**
     * Hentikan penghapusan dokumen final (§66, §73).
     *
     * @throws BusinessRuleException
     */
    public function assertDeletable(DocumentType $type, int $id): void
    {
        $this->assertEditable($type, $id, 'dihapus');
    }

    private function codeOf(DocumentType $type, int $id): ?string
    {
        $column = $type->codeColumn();

        if ($column === null) {
            return null;
        }

        $row = $this->db->table($type->table())
            ->select($column)
            ->where('id', $id)
            ->get()->getFirstRow('array');

        $value = $row[$column] ?? null;

        return $value === null || $value === '' ? null : (string) $value;
    }
}
