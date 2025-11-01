<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRetursTables extends Migration
{
    public function up()
    {
        // === TABEL RETURS ===
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'unique'     => true,
            ],
            'date' => [
                'type' => 'DATE',
            ],
            'transaction_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'delivery_product_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'retur_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
                'comment'    => "Enum: transaction, delivery",
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'pending',
                'comment'    => "Enum: pending, approved, confirmed",
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_by' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'approved_by' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
            'updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
            'deleted_at TIMESTAMP NULL',
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('transaction_id', 'transactions', 'id', 'CASCADE', 'CASCADE', 'fk_returs_transaction');
        $this->forge->addForeignKey('delivery_product_id', 'delivery_products', 'id', 'CASCADE', 'CASCADE', 'fk_returs_delivery');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_returs_created_by');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_returs_approved_by');
        $this->forge->createTable('returs', true);

        // === INDEXES ===
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_returs_transaction ON returs(transaction_id);');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_returs_delivery ON returs(delivery_product_id);');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_returs_type ON returs(retur_type);');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_returs_status ON returs(status);');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_returs_date ON returs(date);');

        // === TABEL RETUR DETAILS ===
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'retur_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'product_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'material_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'qty' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'reason' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
            'updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP',
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('retur_id', 'returs', 'id', 'CASCADE', 'CASCADE', 'fk_retur_details_retur');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE', 'fk_retur_details_product');
        $this->forge->addForeignKey('material_id', 'materials', 'id', 'CASCADE', 'CASCADE', 'fk_retur_details_material');
        $this->forge->createTable('retur_details', true);

        $this->db->query('CREATE INDEX IF NOT EXISTS idx_retur_details_retur ON retur_details(retur_id);');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_retur_details_product ON retur_details(product_id);');
        $this->db->query('CREATE INDEX IF NOT EXISTS idx_retur_details_material ON retur_details(material_id);');

        // === TRIGGER untuk updated_at ===
        $this->db->query("
            CREATE OR REPLACE FUNCTION update_updated_at_column()
            RETURNS TRIGGER AS $$
            BEGIN
                NEW.updated_at = CURRENT_TIMESTAMP;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
        ");

        $this->db->query("
            CREATE TRIGGER update_returs_updated_at
            BEFORE UPDATE ON returs
            FOR EACH ROW
            EXECUTE FUNCTION update_updated_at_column();
        ");

        $this->db->query("
            CREATE TRIGGER update_retur_details_updated_at
            BEFORE UPDATE ON retur_details
            FOR EACH ROW
            EXECUTE FUNCTION update_updated_at_column();
        ");

        // === COMMENT ===
        $this->db->query("COMMENT ON TABLE returs IS 'Tabel untuk menyimpan data retur dari transaksi atau delivery';");
        $this->db->query("COMMENT ON TABLE retur_details IS 'Tabel detail item yang diretur';");
    }

    public function down()
    {
        $this->db->query('DROP TRIGGER IF EXISTS update_returs_updated_at ON returs;');
        $this->db->query('DROP TRIGGER IF EXISTS update_retur_details_updated_at ON retur_details;');
        $this->forge->dropTable('retur_details', true);
        $this->forge->dropTable('returs', true);
    }
}
