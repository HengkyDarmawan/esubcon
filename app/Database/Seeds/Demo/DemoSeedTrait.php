<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use RuntimeException;

/**
 * Perkakas bersama seluruh seeder demo.
 *
 * Seeder dump di `app/Database/Seeds/*Seeder.php` menuliskan id secara eksplisit
 * karena ia memang salinan mentah DB lama. Berkas demo tidak begitu: id dibiarkan
 * ditentukan sequence, dan setiap foreign key dicari lewat KUNCI ALAMI
 * (`subcons.code`, `roles.name`, `units.name`). Pola ini sudah dipakai fixture uji
 * `tests/database/CompanyScopeServiceTest.php` dan membuat seeder tetap benar
 * meskipun urutan id bergeser.
 *
 * Efek sampingnya: seeder demo aman dijalankan berulang kali.
 */
trait DemoSeedTrait
{
    /**
     * Sisipkan baris bila kunci alaminya belum ada; kalau sudah ada, perbarui.
     *
     * @param  array<string, mixed> $unique kunci alami, mis. ['code' => 'IRC']
     * @param  array<string, mixed> $data   kolom selebihnya
     * @return int id baris
     */
    protected function upsert(string $table, array $unique, array $data): int
    {
        $existing = $this->db->table($table)
            ->select('id')
            ->where($unique)
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            $this->db->table($table)->where('id', $existing['id'])->update($data);

            return (int) $existing['id'];
        }

        $this->db->table($table)->insert($unique + $data);

        return (int) $this->db->insertID();
    }

    /**
     * Cari id lewat kunci alami. Gagal keras bila tidak ketemu — seeder yang
     * diam-diam menulis foreign key NULL jauh lebih sulit ditelusuri.
     *
     * @param array<string, mixed> $where
     */
    protected function idOf(string $table, array $where): int
    {
        $row = $this->db->table($table)
            ->select('id')
            ->where($where)
            ->get()
            ->getRowArray();

        if ($row === null) {
            throw new RuntimeException(sprintf(
                'DemoSeeder: baris `%s` tidak ditemukan untuk %s. Pastikan seeder pendahulunya sudah jalan.',
                $table,
                json_encode($where, JSON_UNESCAPED_SLASHES),
            ));
        }

        return (int) $row['id'];
    }

    protected function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
