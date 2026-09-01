<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAkuntansiTables extends Migration
{
    public function up(): void
    {
        // ── 1. Chart of Accounts ──────────────────────────────────────────
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.coa (
    id          serial       NOT NULL,
    kode_akun   varchar(20)  NOT NULL,
    nama_akun   varchar(100) NOT NULL,
    tipe_akun   varchar(20)  NOT NULL,
    saldo_normal char(1)     NOT NULL DEFAULT 'D',
    is_active   boolean      NOT NULL DEFAULT true,
    created_at  timestamp,
    updated_at  timestamp,
    CONSTRAINT pk_coa PRIMARY KEY (id),
    CONSTRAINT uq_coa_kode UNIQUE (kode_akun)
);
SQL);

        // ── 2. Jurnal Umum Header ─────────────────────────────────────────
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.jurnal_umum (
    id          serial        NOT NULL,
    no_jurnal   varchar(50)   NOT NULL,
    tanggal     date          NOT NULL,
    keterangan  varchar(255),
    tipe        varchar(20)   NOT NULL DEFAULT 'umum',
    created_by  integer,
    created_at  timestamp,
    updated_at  timestamp,
    deleted_at  timestamp,
    CONSTRAINT pk_jurnal_umum PRIMARY KEY (id)
);
SQL);

        // ── 3. Jurnal Umum Detail ─────────────────────────────────────────
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.jurnal_umum_detail (
    id              serial          NOT NULL,
    jurnal_umum_id  integer         NOT NULL,
    no_akun         varchar(20)     NOT NULL,
    nama_akun       varchar(100)    NOT NULL,
    keterangan      varchar(255),
    debet           numeric(15,2)   NOT NULL DEFAULT 0,
    kredit          numeric(15,2)   NOT NULL DEFAULT 0,
    created_at      timestamp,
    updated_at      timestamp,
    CONSTRAINT pk_jurnal_umum_detail PRIMARY KEY (id),
    CONSTRAINT fk_jud_jurnal_umum FOREIGN KEY (jurnal_umum_id)
        REFERENCES public.jurnal_umum(id) ON DELETE CASCADE
);
SQL);

        // ── 4. Jurnal Penutup Header ──────────────────────────────────────
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.jurnal_penutup (
    id            serial        NOT NULL,
    no_jurnal     varchar(50)   NOT NULL,
    periode       varchar(7)    NOT NULL,
    tanggal       date          NOT NULL,
    keterangan    varchar(255),
    status        varchar(20)   NOT NULL DEFAULT 'draft',
    generated_by  integer,
    confirmed_by  integer,
    confirmed_at  timestamp,
    created_at    timestamp,
    updated_at    timestamp,
    CONSTRAINT pk_jurnal_penutup PRIMARY KEY (id)
);
SQL);

        // ── 5. Jurnal Penutup Detail ──────────────────────────────────────
        $this->db->query(<<<'SQL'
CREATE TABLE IF NOT EXISTS public.jurnal_penutup_detail (
    id                  serial          NOT NULL,
    jurnal_penutup_id   integer         NOT NULL,
    no_akun             varchar(20)     NOT NULL,
    nama_akun           varchar(100)    NOT NULL,
    keterangan          varchar(255),
    debet               numeric(15,2)   NOT NULL DEFAULT 0,
    kredit              numeric(15,2)   NOT NULL DEFAULT 0,
    CONSTRAINT pk_jurnal_penutup_detail PRIMARY KEY (id),
    CONSTRAINT fk_jpd_jurnal_penutup FOREIGN KEY (jurnal_penutup_id)
        REFERENCES public.jurnal_penutup(id) ON DELETE CASCADE
);
SQL);

        // ── Default COA Data ──────────────────────────────────────────────
        $coaExists = $this->db->table('coa')->countAllResults();
        if ($coaExists === 0) {
            $this->db->table('coa')->insertBatch([
                ['kode_akun' => '1-1001', 'nama_akun' => 'Kas',                     'tipe_akun' => 'aktiva',      'saldo_normal' => 'D'],
                ['kode_akun' => '1-1002', 'nama_akun' => 'Bank',                    'tipe_akun' => 'aktiva',      'saldo_normal' => 'D'],
                ['kode_akun' => '1-1003', 'nama_akun' => 'Piutang Usaha',           'tipe_akun' => 'aktiva',      'saldo_normal' => 'D'],
                ['kode_akun' => '1-2001', 'nama_akun' => 'Persediaan Bahan Baku',   'tipe_akun' => 'aktiva',      'saldo_normal' => 'D'],
                ['kode_akun' => '1-2002', 'nama_akun' => 'Peralatan',               'tipe_akun' => 'aktiva',      'saldo_normal' => 'D'],
                ['kode_akun' => '2-1001', 'nama_akun' => 'Utang Usaha',             'tipe_akun' => 'kewajiban',   'saldo_normal' => 'K'],
                ['kode_akun' => '2-1002', 'nama_akun' => 'Utang Pajak',             'tipe_akun' => 'kewajiban',   'saldo_normal' => 'K'],
                ['kode_akun' => '3-1001', 'nama_akun' => 'Modal',                   'tipe_akun' => 'modal',       'saldo_normal' => 'K'],
                ['kode_akun' => '3-1002', 'nama_akun' => 'Laba Ditahan',            'tipe_akun' => 'modal',       'saldo_normal' => 'K'],
                ['kode_akun' => '4-1001', 'nama_akun' => 'Pendapatan Jasa',         'tipe_akun' => 'pendapatan',  'saldo_normal' => 'K'],
                ['kode_akun' => '5-1001', 'nama_akun' => 'Beban Gaji',              'tipe_akun' => 'beban',       'saldo_normal' => 'D'],
                ['kode_akun' => '5-1002', 'nama_akun' => 'Beban Bahan Baku',        'tipe_akun' => 'beban',       'saldo_normal' => 'D'],
                ['kode_akun' => '5-1003', 'nama_akun' => 'Beban Operasional',       'tipe_akun' => 'beban',       'saldo_normal' => 'D'],
                ['kode_akun' => '6-0001', 'nama_akun' => 'Ikhtisar Laba Rugi',      'tipe_akun' => 'ikhtisar_lr', 'saldo_normal' => 'D'],
            ]);
        }

        // ── Menus & Permissions ───────────────────────────────────────────
        if ($this->db->table('menus')->countAllResults() === 0) {
            return;
        }

        // Tambah kategori Akuntansi jika belum ada
        $catExists = $this->db->table('menu_categories')->where('name', 'Akuntansi')->countAllResults();
        if ($catExists === 0) {
            $this->db->table('menu_categories')->insert([
                'name'  => 'Akuntansi',
                'order' => 10,
            ]);
        }
        $cat = $this->db->table('menu_categories')->where('name', 'Akuntansi')->get()->getRowArray();
        $catId = (int) $cat['id'];

        // Menus
        $menuDefs = [
            ['code' => 'jurnal_umum',   'name' => 'Jurnal Umum',   'route' => 'dashboard.jurnal_umum',   'icon' => 'fas fa-book-open'],
            ['code' => 'buku_besar',    'name' => 'Buku Besar',    'route' => 'dashboard.buku_besar',    'icon' => 'fas fa-book'],
            ['code' => 'jurnal_penutup','name' => 'Jurnal Penutup','route' => 'dashboard.jurnal_penutup','icon' => 'fas fa-lock'],
        ];

        $order = 1;
        foreach ($menuDefs as $def) {
            $exists = $this->db->table('menus')->where('code', $def['code'])->countAllResults();
            if ($exists === 0) {
                $this->db->table('menus')->insert([
                    'name'       => $def['name'],
                    'code'       => $def['code'],
                    'route'      => $def['route'],
                    'icon'       => $def['icon'],
                    'is_active'  => true,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $menu   = $this->db->table('menus')->where('code', $def['code'])->get()->getRowArray();
            $menuId = (int) $menu['id'];

            // Add to category
            $catDetailExists = $this->db->table('menu_category_details')
                ->where('menu_category_id', $catId)
                ->where('menu_id', $menuId)
                ->countAllResults();
            if ($catDetailExists === 0) {
                $this->db->table('menu_category_details')->insert([
                    'menu_category_id' => $catId,
                    'menu_id'          => $menuId,
                    'order'            => $order,
                ]);
            }
            $order++;

            // Permissions
            $permNames = ['view', 'create', 'edit', 'delete'];
            if ($def['code'] === 'jurnal_penutup') {
                $permNames = ['view', 'generate', 'confirm'];
            }
            if ($def['code'] === 'buku_besar') {
                $permNames = ['view'];
            }

            foreach ($permNames as $pname) {
                $pExists = $this->db->table('permissions')
                    ->where('menu_id', $menuId)
                    ->where('name', $pname)
                    ->countAllResults();
                if ($pExists === 0) {
                    $this->db->table('permissions')->insert([
                        'menu_id'    => $menuId,
                        'name'       => $pname,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            // Assign all permissions to admin (role_id = 1)
            $perms = $this->db->table('permissions')
                ->where('menu_id', $menuId)
                ->get()->getResultArray();
            foreach ($perms as $perm) {
                $rpExists = $this->db->table('role_permissions')
                    ->where('role_id', 1)
                    ->where('permission_id', $perm['id'])
                    ->countAllResults();
                if ($rpExists === 0) {
                    $this->db->table('role_permissions')->insert([
                        'role_id'       => 1,
                        'permission_id' => $perm['id'],
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Remove menu_category_details, permissions, role_permissions, menus
        foreach (['jurnal_umum', 'buku_besar', 'jurnal_penutup'] as $code) {
            $menu = $this->db->table('menus')->where('code', $code)->get()->getRowArray();
            if ($menu) {
                $perms = $this->db->table('permissions')->where('menu_id', $menu['id'])->get()->getResultArray();
                foreach ($perms as $perm) {
                    $this->db->table('role_permissions')->where('permission_id', $perm['id'])->delete();
                }
                $this->db->table('permissions')->where('menu_id', $menu['id'])->delete();
                $this->db->table('menu_category_details')->where('menu_id', $menu['id'])->delete();
                $this->db->table('menus')->where('id', $menu['id'])->delete();
            }
        }

        $cat = $this->db->table('menu_categories')->where('name', 'Akuntansi')->get()->getRowArray();
        if ($cat) {
            $this->db->table('menu_category_details')->where('menu_category_id', $cat['id'])->delete();
            $this->db->table('menu_categories')->where('id', $cat['id'])->delete();
        }

        $this->db->query('DROP TABLE IF EXISTS public.jurnal_penutup_detail');
        $this->db->query('DROP TABLE IF EXISTS public.jurnal_penutup');
        $this->db->query('DROP TABLE IF EXISTS public.jurnal_umum_detail');
        $this->db->query('DROP TABLE IF EXISTS public.jurnal_umum');
        $this->db->query('DROP TABLE IF EXISTS public.coa');
    }
}
