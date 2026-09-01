<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMaterialOrderTables extends Migration
{
    public function up()
    {
        // Material Orders Table
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'order_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'unique'     => true,
            ],
            'purchase_order_id' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
            ],
            'supplier_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'supplier_contact' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'order_date' => [
                'type' => 'DATE',
            ],
            'expected_delivery' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'pending',
            ],
            'total_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_by' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
                'null'       => true,
            ],
            'approved_by' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
                'null'       => true,
            ],
            'approved_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('purchase_order_id', 'purchase_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('material_orders');

        // Add check constraint for status after table creation
        $this->db->query("ALTER TABLE material_orders ADD CONSTRAINT chk_material_orders_status CHECK (status IN ('pending', 'ordered', 'delivered', 'cancelled'))");

        // Material Order Details Table
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'material_order_id' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
            ],
            'material_id' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
            ],
            'product_id' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
                'null'       => true,
            ],
            'quantity_needed' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0,
            ],
            'quantity_ordered' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0,
            ],
            'quantity_received' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0,
            ],
            'unit_price' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'total_price' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'pending',
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('material_order_id', 'material_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('material_id', 'materials', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('material_order_details');

        // Add check constraint for status after table creation
        $this->db->query("ALTER TABLE material_order_details ADD CONSTRAINT chk_material_order_details_status CHECK (status IN ('pending', 'ordered', 'partial', 'completed', 'cancelled'))");

        // Material Receipts Table
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'receipt_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'unique'     => true,
            ],
            'material_order_id' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
            ],
            'receipt_date' => [
                'type' => 'DATE',
            ],
            'received_by' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'pending',
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('material_order_id', 'material_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('material_receipts');

        // Add check constraint for status after table creation
        $this->db->query("ALTER TABLE material_receipts ADD CONSTRAINT chk_material_receipts_status CHECK (status IN ('pending', 'partial', 'completed'))");

        // Material Receipt Details Table
        $this->forge->addField([
            'id' => [
                'type'           => 'SERIAL',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'material_receipt_id' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
            ],
            'material_order_detail_id' => [
                'type'       => 'INTEGER',
                'unsigned'   => true,
            ],
            'quantity_received' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0,
            ],
            'quality_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'good',
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'TIMESTAMP',
                'null' => true,
            ],
        ]);
        
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('material_receipt_id', 'material_receipts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('material_order_detail_id', 'material_order_details', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('material_receipt_details');

        // Add check constraint for quality_status after table creation
        $this->db->query("ALTER TABLE material_receipt_details ADD CONSTRAINT chk_material_receipt_details_quality_status CHECK (quality_status IN ('good', 'damaged', 'rejected'))");
    }

    public function down()
    {
        $this->forge->dropTable('material_receipt_details');
        $this->forge->dropTable('material_receipts');
        $this->forge->dropTable('material_order_details');
        $this->forge->dropTable('material_orders');
    }
}