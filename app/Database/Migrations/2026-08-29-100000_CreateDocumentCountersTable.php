<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Penomoran dokumen yang aman terhadap request bersamaan
 * (AUDIT_AND_REFACTOR.md §62, §72 — temuan audit H-01).
 *
 * Enam generator nomor dokumen yang aktif saat ini memakai salah satu dari dua
 * pola yang sama-sama tidak aman:
 *
 *   1. "ambil baris terakhir, potong akhirannya, tambah satu"
 *      DeliveryMaterialModel, DeliveryProductModel, ReturModel, PurchaseOrder
 *      -> dua request yang membaca baris terakhir yang sama menghasilkan nomor
 *         yang sama.
 *
 *   2. "hitung baris hari ini, tambah satu"
 *      MaterialOrderModel, MaterialReceiptModel
 *      -> selain balapan, nomor TERPAKAI ULANG setelah ada baris yang dihapus,
 *         sehingga dua dokumen berbeda dapat berbagi nomor sepanjang riwayat.
 *
 * Penggantinya satu baris penghitung per (jenis dokumen, periode) yang dinaikkan
 * secara atomik lewat `INSERT ... ON CONFLICT DO UPDATE ... RETURNING`.
 * PostgreSQL menyerialkan operasi itu di level baris, sehingga dua request
 * bersamaan dijamin menerima nomor berbeda.
 *
 * Dipilih tabel penghitung, bukan SEQUENCE, karena nomor harus di-reset per
 * periode (MO-YYYYMMDD-0001) — dengan sequence itu berarti membuat objek DDL
 * baru di tengah jalur transaksi bisnis — dan sequence sengaja meninggalkan
 * lubang saat rollback, sedangkan nomor dokumen bisnis lebih baik berurutan.
 */
final class CreateDocumentCountersTable extends Migration
{
    /**
     * Sumber nomor yang sudah ada, untuk mengisi penghitung awal.
     *
     * [tabel, kolom, prefix, format periode (null = tanpa reset), pemisah]
     */
    private const SOURCES = [
        'delivery_material' => ['delivery_materials', 'code',           'DLVMT', null,  ''],
        'delivery_product'  => ['delivery_products',  'code',           'DLVFG', null,  ''],
        'retur'             => ['returs',             'code',           'RTR',   null,  ''],
        'purchase_order'    => ['purchase_orders',    'po_number',      'PO',    'Ym',  '-'],
        'material_order'    => ['material_orders',    'order_number',   'MO',    'Ymd', '-'],
        'material_receipt'  => ['material_receipts',  'receipt_number', 'MR',    'Ymd', '-'],
    ];

    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'doc_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            // String kosong untuk dokumen yang penomorannya tidak di-reset.
            'period' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => '',
            ],
            'last_number' => [
                'type'    => 'BIGINT',
                'null'    => false,
                'default' => 0,
            ],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('document_counters');

        // Inti keamanannya: tanpa UNIQUE ini, ON CONFLICT tidak punya sasaran
        // dan dua baris penghitung dapat hidup berdampingan.
        $this->db->query(
            'ALTER TABLE document_counters ADD CONSTRAINT uq_document_counters
             UNIQUE (doc_type, period)'
        );
        $this->db->query(
            'ALTER TABLE document_counters ADD CONSTRAINT chk_document_counters_nonneg
             CHECK (last_number >= 0)'
        );

        $this->seedFromExistingDocuments();
    }

    /**
     * Isi penghitung dari nomor tertinggi yang sudah ada.
     *
     * Tanpa ini penomoran akan mengulang dari 1 dan menabrak dokumen lama —
     * database jalur ini sudah berisi data hasil seeder (§88).
     */
    private function seedFromExistingDocuments(): void
    {
        $now  = date('Y-m-d H:i:s');
        $rows = [];

        foreach (self::SOURCES as $docType => [$table, $column, $prefix, $periodFormat, $separator]) {
            if (! $this->db->tableExists($table)) {
                continue;
            }

            $counters = [];

            foreach ($this->db->table($table)->select($column)->get()->getResultArray() as $row) {
                $code = (string) ($row[$column] ?? '');
                if ($code === '') {
                    continue;
                }

                if ($periodFormat === null) {
                    // Bentuk: PREFIX000123
                    $period = '';
                    $number = (int) substr($code, strlen($prefix));
                } else {
                    // Bentuk: PREFIX-PERIODE-0123
                    $parts = explode($separator, $code);
                    if (count($parts) < 3) {
                        continue;
                    }
                    $period = $parts[1];
                    $number = (int) end($parts);
                }

                if (! isset($counters[$period]) || $number > $counters[$period]) {
                    $counters[$period] = $number;
                }
            }

            foreach ($counters as $period => $lastNumber) {
                $rows[] = [
                    'doc_type'    => $docType,
                    'period'      => $period,
                    'last_number' => $lastNumber,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
        }

        if ($rows !== []) {
            $this->db->table('document_counters')->insertBatch($rows);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('document_counters', true);
    }
}
