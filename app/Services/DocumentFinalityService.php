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

    /**
     * Kunci baris dokumen sampai transaksi berjalan selesai (§72).
     *
     * Dipakai bila status BELUM dapat disetel di awal. `delivery_product`
     * contohnya: `DeliveryProductDetailModel` menolak menyunting detail begitu
     * induknya `confirm`, sehingga statusnya baru boleh berubah setelah seluruh
     * qty diterima tersimpan. Tanpa kunci ini, dua permintaan akan mengerjakan
     * seluruh isinya berdampingan dan baru bertabrakan di akhir.
     *
     * Dengan kunci ini permintaan kedua menunggu di sini, lalu `claimFinal()`
     * di akhir menemukan dokumennya sudah final dan membatalkan pekerjaannya.
     */
    public function lockDocument(DocumentType $type, int $id): void
    {
        $this->db->query(
            'SELECT id FROM ' . $this->db->protectIdentifiers($type->table()) . ' WHERE id = ? FOR UPDATE',
            [$id],
        );
    }

    /**
     * Rebut dokumen ini menjadi final — tepat satu pemanggil yang berhasil (§72, §102).
     *
     * `assertEditable()` menjawab "apakah sudah final?" pada saat ditanya. Antara
     * jawaban itu dan pekerjaan yang menyusulnya ada jeda, dan di jeda itulah
     * permintaan kedua masuk. Keduanya membaca `pending`, keduanya lolos,
     * keduanya memposting stok. Klik ganda sudah cukup.
     *
     * Yang dikerjakan di sini bukan bertanya lalu bertindak, melainkan **satu
     * pernyataan yang sekaligus keduanya**:
     *
     *     UPDATE … SET status = 'confirm' WHERE id = ? AND status <> 'confirm'
     *
     * PostgreSQL mengunci barisnya untuk pernyataan itu. Permintaan kedua
     * menunggu, lalu menilai ulang syaratnya setelah yang pertama commit —
     * mendapati status sudah `confirm`, mengubah nol baris, dan gagal di sini.
     * Karena pemanggilnya menjalankan ini di dalam transaksinya sendiri,
     * seluruh pekerjaan si kalah ikut dibatalkan.
     *
     * Panggil SEBELUM mengerjakan efek sampingnya, bukan sesudah.
     *
     * @param string               $finalState keadaan tujuan; harus termasuk keadaan final jenis ini
     * @param array<string, mixed> $extra      kolom lain yang ikut disetel dalam pernyataan
     *                                         yang SAMA — mis. `confirmed_by`, `confirmed_at`.
     *                                         Menulisnya terpisah akan membuka kembali jeda
     *                                         yang baru saja ditutup.
     *
     * @throws BusinessRuleException bila dokumen sudah final, atau tidak ada
     */
    public function claimFinal(
        DocumentType $type,
        int $id,
        string $finalState,
        string $what = 'dikonfirmasi',
        array $extra = [],
    ): void {
        $rule = self::FINAL_STATES[$type->value] ?? null;

        if ($rule === null) {
            throw BusinessRuleException::ruleViolation(
                rule: sprintf('Jenis dokumen %s belum punya definisi keadaan final.', $type->value),
                context: ['document_type' => $type->value],
            );
        }

        if (! in_array($finalState, $rule['final'], true)) {
            // Kekeliruan pemrogram, bukan kekeliruan pengguna: menyetel keadaan
            // yang tidak diakui final akan membuat dokumen dapat direbut
            // berkali-kali tanpa ada yang menyadarinya.
            throw BusinessRuleException::ruleViolation(
                rule: sprintf(
                    "'%s' bukan keadaan final untuk %s. Keadaan final: %s.",
                    $finalState,
                    $type->value,
                    implode(', ', $rule['final']),
                ),
                context: ['document_type' => $type->value, 'state' => $finalState],
            );
        }

        $this->db->table($type->table())
            ->where('id', $id)
            ->whereNotIn($rule['column'], $rule['final'])
            ->update($extra + [$rule['column'] => $finalState]);

        if ($this->db->affectedRows() === 1) {
            return;
        }

        // Nol baris berubah punya dua sebab, dan keduanya dibedakan supaya
        // pesannya menjelaskan kejadian bisnisnya, bukan kegagalan teknis (§107).
        $exists = $this->db->table($type->table())->where('id', $id)->countAllResults() > 0;

        throw BusinessRuleException::ruleViolation(
            rule: $exists
                ? sprintf(
                    '%s %s sudah %s oleh proses lain. Muat ulang halamannya untuk melihat keadaan terkini.',
                    $type->label(),
                    $this->codeOf($type, $id) ?? "#{$id}",
                    $what,
                )
                : sprintf('%s #%d tidak ditemukan.', $type->label(), $id),
            context: ['document_type' => $type->value, 'document_id' => $id, 'action' => $what],
        );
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
