<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTransactionServiceTables extends Migration
{
    public function up(): void
    {
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.transaction_services (
    id serial NOT NULL,
    code character varying(100) NOT NULL,
    date character varying(150),
    vendor character varying(150),
    subcon_id integer,
    status smallint DEFAULT 0 NOT NULL,
    created_by integer,
    updated_by integer,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    deleted_at timestamp without time zone,
    CONSTRAINT pk_transaction_services PRIMARY KEY (id)
);
SQL);

        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.transaction_service_details (
    id serial NOT NULL,
    transaction_service_id integer NOT NULL,
    service_id integer,
    service_code character varying(100),
    service_name character varying(255),
    qty numeric(12,2) DEFAULT 0,
    keterangan text,
    created_at timestamp without time zone,
    updated_at timestamp without time zone,
    CONSTRAINT pk_transaction_service_details PRIMARY KEY (id)
);
SQL);

        // Skip jika DB kosong (fresh install — seeder yang mengisi data)
        if ($this->db->table('menus')->countAllResults() === 0) {
            return;
        }

        // Insert menu Transaksi Service
        $exists = $this->db->table('menus')->where('code', 'transactionservice')->countAllResults();
        if ($exists === 0) {
            $this->db->table('menus')->insert([
                'name'       => 'Transaksi Service',
                'code'       => 'transactionservice',
                'route'      => 'dashboard.transaction_service',
                'icon'       => 'fas fa-tools',
                'is_active'  => true,
                'created_at' => null,
                'updated_at' => null,
            ]);
        }

        // Ambil menu_id yang baru dibuat
        $menu = $this->db->table('menus')->where('code', 'transactionservice')->get()->getRowArray();
        if (! $menu) {
            return;
        }
        $menuId = (int) $menu['id'];

        // Insert permissions
        $permissions = ['view', 'create', 'delete', 'force_delete'];
        foreach ($permissions as $name) {
            $existsPerm = $this->db->table('permissions')
                ->where('menu_id', $menuId)
                ->where('name', $name)
                ->countAllResults();
            if ($existsPerm === 0) {
                $this->db->table('permissions')->insert([
                    'menu_id'    => $menuId,
                    'name'       => $name,
                    'created_at' => null,
                    'updated_at' => null,
                ]);
            }
        }

        // Assign semua permission ke role admin (role_id = 1)
        $perms = $this->db->table('permissions')
            ->where('menu_id', $menuId)
            ->get()
            ->getResultArray();

        foreach ($perms as $perm) {
            $exists = $this->db->table('role_permissions')
                ->where('role_id', 1)
                ->where('permission_id', $perm['id'])
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('role_permissions')->insert([
                    'role_id'       => 1,
                    'permission_id' => $perm['id'],
                ]);
            }
        }
    }

    public function down(): void
    {
        $menu = $this->db->table('menus')->where('code', 'transactionservice')->get()->getRowArray();
        if ($menu) {
            $perms = $this->db->table('permissions')
                ->where('menu_id', $menu['id'])
                ->get()
                ->getResultArray();

            foreach ($perms as $perm) {
                $this->db->table('role_permissions')
                    ->where('permission_id', $perm['id'])
                    ->delete();
            }

            $this->db->table('permissions')->where('menu_id', $menu['id'])->delete();
            $this->db->table('menus')->where('id', $menu['id'])->delete();
        }

        $this->db->query('DROP TABLE IF EXISTS public.transaction_service_details');
        $this->db->query('DROP TABLE IF EXISTS public.transaction_services');
    }
}
