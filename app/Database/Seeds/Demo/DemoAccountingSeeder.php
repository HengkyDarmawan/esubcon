<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/**
 * Jurnal umum dan jurnal penutup (modul akuntansi).
 *
 * Modul ini berdiri terpisah dari alur subcon: ia tidak menyentuh persediaan,
 * tidak punya `subcon_id`, dan tidak masuk pemeriksaan kepemilikan dokumen.
 * Karena itu barisnya ditulis langsung — tidak ada invarian service yang
 * dipertaruhkan.
 *
 * Bagan akunnya TIDAK dibuat ulang di sini: migration
 * `2026-06-30-100000_CreateAkuntansiTables` sudah menanam keempat belas akun
 * standar beserta `saldo_normal`-nya. Seeder ini hanya memakainya, dan gagal
 * keras bila salah satu akun tidak ditemukan — jurnal yang menunjuk akun
 * karangan lebih buruk daripada jurnal yang tidak ada.
 *
 * ---------------------------------------------------------------------------
 * SETIAP JURNAL SEIMBANG
 *
 * Total debet harus sama dengan total kredit. Tidak ada CHECK di database yang
 * menjaganya, jadi seeder ini memeriksanya sendiri sebelum menyimpan: dataset
 * demo yang timpang akan membuat setiap layar buku besar salah, dan salahnya
 * akan terbaca seolah-olah bug aplikasi.
 * ---------------------------------------------------------------------------
 *
 * `tipe` mengikuti validasi `JurnalUmum::save()` (baris 81): hanya `umum` dan
 * `AJP` (ayat jurnal penyesuaian) yang diterima.
 */
final class DemoAccountingSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * [nomor, tanggal (hari naskah), tipe, keterangan, [kode akun => [debet, kredit]]]
     */
    private const ENTRIES = [
        ['DEMO-JU-0001', 20, 'umum', 'Pembelian bahan baku kepada pemasok, kredit 30 hari.', [
            '1-2001' => [14032000, 0],
            '2-1001' => [0, 14032000],
        ]],
        ['DEMO-JU-0002', 46, 'umum', 'Pembayaran jasa jahit subcon periode berjalan.', [
            '5-1002' => [2750000, 0],
            '1-1002' => [0, 2750000],
        ]],
        ['DEMO-JU-0003', 70, 'umum', 'Penagihan barang jadi yang diterima pelanggan.', [
            '1-1003' => [8500000, 0],
            '4-1001' => [0, 8500000],
        ]],
        ['DEMO-JU-0004', 75, 'umum', 'Pembayaran gaji dan beban operasional bulan berjalan.', [
            '5-1001' => [6200000, 0],
            '5-1003' => [1450000, 0],
            '1-1001' => [0, 7650000],
        ]],
        // Ayat penyesuaian: bahan yang sudah terpakai dipindahkan dari
        // persediaan ke beban. Inilah contoh tipe `AJP`.
        ['DEMO-JU-0005', 84, 'AJP', 'Penyesuaian pemakaian bahan baku akhir periode.', [
            '5-1002' => [9800000, 0],
            '1-2001' => [0, 9800000],
        ]],
    ];

    /**
     * Jurnal penutup: seluruh akun nominal ditutup ke ikhtisar laba rugi, lalu
     * ikhtisarnya ke laba ditahan.
     *
     * [kode akun => [debet, kredit]]
     */
    private const CLOSING = [
        // Pendapatan ditutup ke ikhtisar.
        '4-1001' => [8500000, 0],

        // Ikhtisar menerima pendapatan (kredit 8.500.000), menanggung seluruh
        // beban (debet 20.200.000), lalu selisihnya dipindahkan ke laba ditahan
        // (kredit 11.700.000). Ketiganya diringkas menjadi satu baris per akun.
        '6-0001' => [20200000, 20200000],

        // Beban ditutup: 5-1002 berjumlah 2.750.000 (DEMO-JU-0002) ditambah
        // 9.800.000 (DEMO-JU-0005).
        '5-1001' => [0, 6200000],
        '5-1002' => [0, 12550000],
        '5-1003' => [0, 1450000],

        // Periode ini RUGI 11.700.000; laba ditahan karena itu didebet.
        '3-1002' => [11700000, 0],
    ];

    public function run(): void
    {
        if (DemoScenario::alreadySeeded($this->db, 'jurnal_umum', 'no_jurnal', DemoScenario::MARKER)) {
            return;
        }

        $now       = $this->now();
        $createdBy = $this->idOf('users', ['username' => 'superadmin']);

        foreach (self::ENTRIES as [$number, $day, $tipe, $description, $lines]) {
            $this->assertBalanced($number, $lines);

            $this->db->table('jurnal_umum')->insert([
                'no_jurnal'  => $number,
                'tanggal'    => DemoScenario::day($day),
                'keterangan' => $description,
                'tipe'       => $tipe,
                'created_by' => $createdBy,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $entryId = (int) $this->db->insertID();

            foreach ($lines as $account => [$debit, $credit]) {
                $coa = $this->account($account);

                $this->db->table('jurnal_umum_detail')->insert([
                    'jurnal_umum_id' => $entryId,
                    'no_akun'        => $coa['kode_akun'],
                    'nama_akun'      => $coa['nama_akun'],
                    'keterangan'     => $description,
                    'debet'          => $debit,
                    'kredit'         => $credit,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }

        $this->seedClosingEntry($createdBy, $now);
    }

    /**
     * Jurnal penutup satu periode, berstatus `confirmed`.
     *
     * `JurnalPenutup` mengenal dua status: `draft` (hasil generate, masih dapat
     * dihapus) dan `confirmed` (sudah dikunci). Yang dibuat di sini yang sudah
     * terkunci, supaya layar konfirmasi punya contoh periode yang benar-benar
     * ditutup.
     */
    private function seedClosingEntry(int $actorId, string $now): void
    {
        $this->assertBalanced('DEMO-JP-0001', self::CLOSING);

        $this->db->table('jurnal_penutup')->insert([
            'no_jurnal'    => 'DEMO-JP-0001',
            'periode'      => date('Y-m', strtotime(DemoScenario::day(84))),
            'tanggal'      => DemoScenario::day(88),
            'keterangan'   => 'Penutupan akun nominal periode berjalan.',
            'status'       => 'confirmed',
            'generated_by' => $actorId,
            'confirmed_by' => $actorId,
            'confirmed_at' => $now,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $closingId = (int) $this->db->insertID();

        foreach (self::CLOSING as $account => [$debit, $credit]) {
            $coa = $this->account($account);

            $this->db->table('jurnal_penutup_detail')->insert([
                'jurnal_penutup_id' => $closingId,
                'no_akun'           => $coa['kode_akun'],
                'nama_akun'         => $coa['nama_akun'],
                'keterangan'        => 'Penutupan akun nominal.',
                'debet'             => $debit,
                'kredit'            => $credit,
            ]);
        }
    }

    // ---------------------------------------------------------------- bantuan

    /**
     * @param array<string, array{0: int, 1: int}> $lines
     *
     * @throws RuntimeException
     */
    private function assertBalanced(string $number, array $lines): void
    {
        $debit  = 0;
        $credit = 0;

        foreach ($lines as [$d, $k]) {
            $debit += $d;
            $credit += $k;
        }

        if ($debit !== $credit) {
            throw new RuntimeException(sprintf(
                'DemoAccountingSeeder: jurnal %s tidak seimbang — debet %d, kredit %d.',
                $number,
                $debit,
                $credit,
            ));
        }
    }

    /** @return array{kode_akun: string, nama_akun: string} */
    private function account(string $code): array
    {
        $row = $this->db->table('coa')
            ->select('kode_akun, nama_akun')
            ->where('kode_akun', $code)
            ->get()->getRowArray();

        if ($row === null) {
            throw new RuntimeException(
                "DemoAccountingSeeder: akun {$code} tidak ada di `coa`. "
                . 'Bagan akun ditanam migration 2026-06-30-100000; pastikan migrasi sudah jalan.',
            );
        }

        return $row;
    }
}
