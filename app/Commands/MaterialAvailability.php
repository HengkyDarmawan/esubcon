<?php

declare(strict_types=1);

namespace App\Commands;

use App\Support\ServiceFactory;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Menampilkan kelima angka persediaan secara terpisah
 * (AUDIT_AND_REFACTOR.md §22, §23, §24, §112).
 *
 * §112 memberi satu peringatan yang tegas:
 *
 *   > Jangan beri tahu pengguna "STOK CUKUP" bila yang membuatnya cukup hanya
 *   > barang yang masih dalam perjalanan.
 *
 * Untuk dapat mematuhinya, kelima angkanya harus dapat dibedakan lebih dulu —
 * dan Incoming (§24) sebelumnya tidak pernah dihitung di mana pun, sehingga
 * peringatan itu bahkan tidak dapat dinyatakan.
 */
final class MaterialAvailability extends BaseCommand
{
    protected $group       = 'Inventory';
    protected $name        = 'material:availability';
    protected $description = 'On Hand / Reserved / Available / Incoming / Projected per subcon (§22–§24).';
    protected $usage       = 'material:availability <subcon_id>';

    public function run(array $params): void
    {
        if (! isset($params[0])) {
            CLI::error('Butuh subcon_id. Contoh: php spark material:availability 37');
            $this->listSubcons();

            return;
        }

        $subconId = (int) $params[0];
        $rows     = ServiceFactory::inventoryAvailabilityService()->overviewForSubcon($subconId);

        if ($rows === []) {
            CLI::write("Tidak ada baris stok untuk subcon #{$subconId}.", 'yellow');
            $this->listSubcons();

            return;
        }

        $table          = [];
        $unknownIncoming = 0;
        $inTransit       = 0;

        foreach ($rows as $row) {
            if (! $row['incoming_is_known']) {
                $unknownIncoming++;
            } elseif (bccomp($row['incoming'], '0', 6) > 0) {
                $inTransit++;
            }

            $table[] = [
                $row['code'] ?? '-',
                $row['name'] ?? '-',
                $this->num($row['on_hand']),
                $this->num($row['reserved']),
                $this->num($row['available']),
                $row['incoming_is_known'] ? $this->num($row['incoming']) : '?',
                $row['projected_available'] === null ? '?' : $this->num($row['projected_available']),
                $row['unit_name'] ?? '',
            ];
        }

        CLI::table($table, [
            'Kode', 'Nama', 'On Hand', 'Reserved', 'Available', 'Incoming', 'Projected', 'Satuan',
        ]);

        CLI::newLine();
        CLI::write('Available = On Hand - Reserved. Reserved adalah komitmen ke transaksi lain,', 'white');
        CLI::write('bukan penguncian fisik (§30) — stoknya tetap satu tumpukan yang sama.', 'white');

        if ($inTransit > 0) {
            CLI::write(
                sprintf('%d material punya barang dalam perjalanan. Projected memperhitungkannya;', $inTransit),
                'yellow',
            );
            CLI::write('Available TIDAK — barang itu belum dapat dipakai produksi (§79).', 'yellow');
        }

        if ($unknownIncoming > 0) {
            CLI::write(
                sprintf(
                    '%d material punya surat jalan yang belum menyatakan satuan kirimnya, sehingga',
                    $unknownIncoming,
                ),
                'red',
            );
            CLI::write('Incoming dan Projected-nya belum dapat dihitung — ditandai "?" (§149).', 'red');
        }
    }

    private function listSubcons(): void
    {
        $rows = db_connect()->table('subcons')
            ->select('id, code, name, main')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        if ($rows === []) {
            return;
        }

        CLI::newLine();
        CLI::write('Subcon yang tersedia:', 'white');
        CLI::table(
            array_map(static fn (array $r): array => [
                $r['id'],
                $r['code'],
                $r['name'],
                db_bool($r['main'] ?? null) ? 'PRINCIPAL' : 'SUBCON',
            ], $rows),
            ['ID', 'Kode', 'Nama', 'Tipe'],
        );
    }

    private function num(?string $value): string
    {
        if ($value === null) {
            return '-';
        }

        $trimmed = rtrim(rtrim($value, '0'), '.');

        return $trimmed === '' || $trimmed === '-' ? '0' : $trimmed;
    }
}
