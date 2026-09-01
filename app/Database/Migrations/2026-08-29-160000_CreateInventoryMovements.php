<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use App\Enums\InventoryMovementType;
use CodeIgniter\Database\Migration;

/**
 * Buku besar persediaan (AUDIT_AND_REFACTOR.md §59, §61, §88, §103, §123 —
 * temuan audit C-08).
 *
 * Saat ini stok hidup HANYA sebagai satu angka yang dapat ditimpa:
 *
 *     main_product_details.quantity
 *
 * Angka itu diubah dari sepuluh tempat berbeda, sebagian dengan pola
 * baca-ubah-tulis tanpa kunci, satu di antaranya bahkan menjepit hasil negatif
 * menjadi 0 secara diam-diam. Akibatnya tidak ada satu pun cara untuk menjawab
 * pertanyaan yang paling dasar: *kenapa stoknya segini?*
 *
 * §59 meminta stok berasal dari catatan mutasi yang dapat diaudit. Tabel ini
 * yang menjadi sumber kebenarannya; `main_product_details.quantity` tetap ada
 * sebagai PROYEKSI/cache (§123), bukan sebagai kebenaran — sehingga seluruh
 * layar dan laporan yang membacanya hari ini tidak perlu berubah sekaligus
 * (§146).
 *
 * Saldo yang ada TIDAK di-reset (§88). Setiap baris stok yang tidak nol
 * mendapat satu mutasi `OPENING_BALANCE`, sehingga sejak menit pertama berlaku:
 *
 *     SUM(inventory_movements.base_qty) = main_product_details.quantity
 *
 * Riwayat sebelum titik itu memang tidak dapat direkonstruksi, dan §103 melarang
 * berpura-pura sebaliknya.
 */
final class CreateInventoryMovements extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'SERIAL'],

            // §59: setiap mutasi harus tahu MILIK SIAPA. Tanpa ini stok dua
            // subcon dapat tercampur dalam satu penjumlahan.
            'subcon_id'              => ['type' => 'INT', 'null' => false],
            'main_product_id'        => ['type' => 'INT', 'null' => false],
            'main_product_detail_id' => ['type' => 'INT', 'null' => true],

            'movement_type' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => false],

            // §10: ledger memakai kuantitas dalam satuan dasar, bertanda —
            // positif menambah, negatif mengurangi. Tidak ada kolom "masuk" dan
            // "keluar" terpisah, supaya penjumlahannya tidak dapat salah arah.
            'base_qty'     => ['type' => 'NUMERIC', 'constraint' => '20,6', 'null' => false],
            'base_unit_id' => ['type' => 'INT', 'null' => true],

            // §59, §63: rujukan dokumen penyebabnya, agar setiap baris riwayat
            // dapat diklik kembali ke dokumennya (§61, §110).
            'document_type'    => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'document_id'      => ['type' => 'INT', 'null' => true],
            'document_code'    => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'document_item_id' => ['type' => 'INT', 'null' => true],

            'note' => ['type' => 'TEXT', 'null' => true],

            // Sengaja TIDAK ada `updated_at`: tabel ini append-only. Koreksi
            // dilakukan dengan mutasi lawan, bukan dengan menyunting sejarah
            // (§66, §73).
            'created_by' => ['type' => 'INT', 'null' => true],
            'created_at' => ['type' => 'TIMESTAMP', 'null' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('inventory_movements', true);

        foreach ([
            ['subcon_id', 'subcons'],
            ['main_product_id', 'main_products'],
            ['main_product_detail_id', 'main_product_details'],
            ['base_unit_id', 'units'],
        ] as [$column, $table]) {
            $this->db->query(
                "ALTER TABLE inventory_movements ADD CONSTRAINT im_{$column}_foreign
                 FOREIGN KEY ({$column}) REFERENCES {$table}(id)
                 ON DELETE RESTRICT ON UPDATE CASCADE"
            );
        }

        // §85: jenis mutasi tidak boleh berupa teks bebas.
        $types = implode(', ', array_map(
            static fn (string $t): string => "'{$t}'",
            InventoryMovementType::values(),
        ));
        $this->db->query("ALTER TABLE inventory_movements ADD CONSTRAINT chk_im_type CHECK (movement_type IN ({$types}))");

        // Mutasi nol tidak menyatakan apa pun dan hanya mengotori riwayat.
        $this->db->query('ALTER TABLE inventory_movements ADD CONSTRAINT chk_im_qty_nonzero CHECK (base_qty <> 0)');

        // §86: indeks mengikuti pola query yang nyata — saldo per subcon+produk,
        // riwayat berurutan waktu, dan penelusuran balik dari dokumen (§63).
        $this->db->query('CREATE INDEX idx_im_balance ON inventory_movements (subcon_id, main_product_id, id)');
        $this->db->query('CREATE INDEX idx_im_detail ON inventory_movements (main_product_detail_id, id)');
        $this->db->query('CREATE INDEX idx_im_document ON inventory_movements (document_type, document_id)');
        $this->db->query('CREATE INDEX idx_im_created_at ON inventory_movements (created_at)');

        $this->backfillOpeningBalance();
    }

    /**
     * Saldo awal dari stok yang sudah ada (§88 langkah 5, §103).
     *
     * Dijalankan sebagai satu INSERT..SELECT agar tidak ada celah antara membaca
     * saldo dan menuliskannya.
     */
    private function backfillOpeningBalance(): void
    {
        $type = InventoryMovementType::OPENING_BALANCE->value;

        $this->db->query(
            "INSERT INTO inventory_movements
                 (subcon_id, main_product_id, main_product_detail_id, movement_type,
                  base_qty, base_unit_id, document_type, note, created_at)
             SELECT mpd.subcon_id,
                    mpd.main_product_id,
                    mpd.id,
                    '{$type}',
                    mpd.quantity,
                    mp.unit_id,
                    'MIGRATION',
                    'Saldo awal saat ledger persediaan mulai dipakai. Riwayat sebelum '
                        || 'titik ini tidak tersedia dan tidak direkonstruksi (§103).',
                    NOW()
               FROM main_product_details mpd
               JOIN main_products mp ON mp.id = mpd.main_product_id
              WHERE mpd.quantity IS NOT NULL
                AND mpd.quantity <> 0"
        );

        $count = $this->db->affectedRows();
        log_message('info', "[Inventory] Saldo awal dibuat untuk {$count} baris stok.");
    }

    public function down(): void
    {
        $this->forge->dropTable('inventory_movements', true);
    }
}
