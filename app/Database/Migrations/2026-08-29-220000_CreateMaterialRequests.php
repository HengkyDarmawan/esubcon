<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\MaterialRequestStatus;
use CodeIgniter\Database\Migration;

/**
 * Permintaan material dari subcon — langkah yang hilang di tengah rantai
 * (AUDIT_AND_REFACTOR.md §28, §29, §30, §33, §34, §70, §150).
 *
 * Rantai yang diminta §34 dan §150 berbunyi:
 *
 *     Schedule -> Kebutuhan Material -> MATERIAL REQUEST -> Persetujuan IRC + MOQ
 *              -> Material PO -> Surat Jalan -> GR
 *
 * Langkah tengahnya tidak pernah ada. Hari ini PO material dibuat **langsung**
 * dari schedule, sehingga tiga hal yang diminta dokumen tidak punya tempat:
 *
 * **1. Subcon tidak pernah meminta.** §28 menempatkan permintaan pada subcon,
 * setelah ia melihat kebutuhan, stok, reservasi, dan barang dalam perjalanan.
 * Sekarang IRC-lah yang menghitung dan langsung menerbitkan PO.
 *
 * **2. MOQ menghapus jejak permintaan aslinya (§33).** Contoh dokumen: subcon
 * meminta 2 KG, IRC menyetujui 10 KG karena MOQ. Keduanya harus tersimpan —
 * "Jangan pernah menimpa kuantitas yang diminta". Tanpa dokumen permintaan,
 * yang tersisa hanya angka yang disetujui, dan alasan kenapa berbeda hilang.
 *
 * **3. Satu permintaan boleh menggabung beberapa schedule (§29), tetapi
 * asalnya harus tetap tertelusur.** Karena itu ada tabel alokasi tersendiri:
 * pertanyaan *"kenapa material ini diminta?"* harus tetap terjawab — tanpa
 * mengunci stoknya ke schedule itu (§30, §31).
 *
 * Tabel ini bersifat **aditif**: alur pembuatan PO langsung yang berjalan
 * sekarang tidak disentuh (§99, §146). Permintaan material menjadi jalur hulu
 * yang dapat dipakai berdampingan, lalu menggantikannya setelah layarnya siap.
 */
final class CreateMaterialRequests extends Migration
{
    public function up(): void
    {
        $this->createRequests();
        $this->createItems();
        $this->createAllocations();
    }

    private function createRequests(): void
    {
        $this->forge->addField([
            'id'   => ['type' => 'SERIAL'],
            'code' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => false],

            // §5: permintaan selalu milik satu subcon.
            'subcon_id'    => ['type' => 'INT', 'null' => false],
            'request_date' => ['type' => 'DATE', 'null' => false],
            'needed_date'  => ['type' => 'DATE', 'null' => true],

            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => false, 'default' => MaterialRequestStatus::DRAFT->value],

            'note'          => ['type' => 'TEXT', 'null' => true],
            'approval_note' => ['type' => 'TEXT', 'null' => true],

            'submitted_by' => ['type' => 'INT', 'null' => true],
            'submitted_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'approved_by'  => ['type' => 'INT', 'null' => true],
            'approved_at'  => ['type' => 'TIMESTAMP', 'null' => true],

            'created_by' => ['type' => 'INT', 'null' => true],
            'updated_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('material_requests', true);

        $this->db->query(
            'ALTER TABLE material_requests ADD CONSTRAINT mrq_subcon_id_foreign
             FOREIGN KEY (subcon_id) REFERENCES subcons(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );

        // §62: nomor dokumen unik, dijaga database — bukan hanya oleh kode.
        $this->db->query('CREATE UNIQUE INDEX uq_mrq_code ON material_requests (code)');

        $statuses = implode(', ', array_map(
            static fn (string $s): string => "'{$s}'",
            MaterialRequestStatus::values(),
        ));
        $this->db->query("ALTER TABLE material_requests ADD CONSTRAINT chk_mrq_status CHECK (status IN ({$statuses}))");

        $this->db->query('CREATE INDEX idx_mrq_subcon_status ON material_requests (subcon_id, status)');
        $this->db->query('CREATE INDEX idx_mrq_request_date ON material_requests (request_date)');
    }

    private function createItems(): void
    {
        $this->forge->addField([
            'id'                  => ['type' => 'SERIAL'],
            'material_request_id' => ['type' => 'INT', 'null' => false],

            // Menunjuk `main_product_details` — satuan identitas material yang
            // sama dengan yang dipakai ledger dan baris PO (§59).
            'material_id' => ['type' => 'INT', 'null' => false],

            // §28: sistem menyarankan, pengguna boleh mengubah. Keduanya
            // disimpan supaya terlihat kapan saran diikuti dan kapan tidak.
            'recommended_qty' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],

            // §33: DUA kuantitas, dan yang diminta TIDAK PERNAH ditimpa.
            'requested_qty' => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => false],
            'approved_qty'  => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => true],

            'unit_id' => ['type' => 'INT', 'null' => true],

            // Kenapa yang disetujui berbeda dari yang diminta — 'MOQ', dan
            // sebagainya. §33 menyebutnya sebagai bagian dari catatannya.
            'adjustment_reason' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],

            // §38: Other Material ditambahkan manual, tidak berasal dari BOM.
            'is_others_material' => ['type' => 'BOOLEAN', 'null' => false, 'default' => false],

            'note'       => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => true],
            'updated_at' => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('material_request_items', true);

        $this->db->query(
            'ALTER TABLE material_request_items ADD CONSTRAINT mrqi_request_id_foreign
             FOREIGN KEY (material_request_id) REFERENCES material_requests(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE material_request_items ADD CONSTRAINT mrqi_material_id_foreign
             FOREIGN KEY (material_id) REFERENCES main_product_details(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE material_request_items ADD CONSTRAINT mrqi_unit_id_foreign
             FOREIGN KEY (unit_id) REFERENCES units(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );

        $this->db->query(
            'ALTER TABLE material_request_items ADD CONSTRAINT chk_mrqi_qty_positive
             CHECK (requested_qty > 0 AND (approved_qty IS NULL OR approved_qty >= 0)
                    AND (recommended_qty IS NULL OR recommended_qty >= 0))'
        );

        // Satu material satu baris per permintaan — dua baris untuk material
        // yang sama membuat "berapa yang diminta" punya dua jawaban.
        $this->db->query(
            'CREATE UNIQUE INDEX uq_mrqi_material ON material_request_items (material_request_id, material_id)'
        );
    }

    /**
     * §29: satu baris permintaan boleh berasal dari beberapa schedule.
     *
     * §30 menegaskan batasnya: ini menjawab *"kenapa material ini diminta?"*,
     * BUKAN mengunci stoknya ke schedule tersebut. Stok tetap satu tumpukan
     * bersama (§31).
     */
    private function createAllocations(): void
    {
        $this->forge->addField([
            'id'                       => ['type' => 'SERIAL'],
            'material_request_item_id' => ['type' => 'INT', 'null' => false],
            'transaction_id'           => ['type' => 'INT', 'null' => false],
            'qty'                      => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => false],
            'created_at'               => ['type' => 'TIMESTAMP', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('material_request_item_allocations', true);

        $this->db->query(
            'ALTER TABLE material_request_item_allocations ADD CONSTRAINT mrqia_item_id_foreign
             FOREIGN KEY (material_request_item_id) REFERENCES material_request_items(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE material_request_item_allocations ADD CONSTRAINT mrqia_transaction_id_foreign
             FOREIGN KEY (transaction_id) REFERENCES transactions(id)
             ON DELETE RESTRICT ON UPDATE CASCADE'
        );
        $this->db->query(
            'ALTER TABLE material_request_item_allocations ADD CONSTRAINT chk_mrqia_qty_positive CHECK (qty > 0)'
        );
        $this->db->query(
            'CREATE UNIQUE INDEX uq_mrqia_item_transaction
             ON material_request_item_allocations (material_request_item_id, transaction_id)'
        );
        $this->db->query(
            'CREATE INDEX idx_mrqia_transaction ON material_request_item_allocations (transaction_id)'
        );
    }

    public function down(): void
    {
        $this->forge->dropTable('material_request_item_allocations', true);
        $this->forge->dropTable('material_request_items', true);
        $this->forge->dropTable('material_requests', true);
    }
}
