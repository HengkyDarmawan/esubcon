<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Enums\FgRejectionDisposition;
use App\Enums\ReturDirection;
use App\Enums\StockCondition;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Retur dua arah (AUDIT_AND_REFACTOR.md §54, §55, §58, §102).
 *
 * `2026-08-30-100000_RestructureReturs` mengubah bentuk tabel ini sepenuhnya:
 * `transaction_id`, `delivery_product_id`, dan `retur_type` DIHAPUS, diganti
 * `direction` + `from_subcon_id` + `to_subcon_id`. Itu bukan sekadar penggantian
 * nama — retur menyentuh DUA pihak, dan `CompanyScopeService::OWNERSHIP` memang
 * memberi hak baca kepada keduanya. Contoh kode retur di seeder dump sudah tidak
 * berlaku sama sekali.
 *
 * Dua arah, dua arti, dua penomoran:
 *
 * - **MATERIAL_TO_IRC** (`RTR000001`) — subcon mengembalikan bahan. Stok subcon
 *   berkurang; stok IRC TIDAK bertambah, karena bahan IRC berada di luar buku
 *   besar ini (§88). Ketimpangan itu disengaja dan didokumentasikan, bukan bug.
 * - **FG_TO_SUBCON** (`RTRFG000001`) — IRC memulangkan barang jadi yang ditolak.
 *   Karantina IRC berkurang, stok subcon bertambah.
 *
 * Ketiga keadaan dokumennya diberi contoh: satu masih menunggu konfirmasi, satu
 * sudah dikonfirmasi dengan jumlah diterima KURANG dari yang dikirim (§102 —
 * barang tidak bertambah dalam perjalanan), dan satu lagi lahir langsung dari
 * keputusan `RETURN_TO_SUBCON` lewat `createFromRejections()`, sehingga rantai
 * telusurnya dari penolakan ke retur tersambung (§63).
 */
final class DemoRetursSeeder extends Seeder
{
    use DemoSeedTrait;

    public function run(): void
    {
        if ($this->hasDemoReturs()) {
            return;
        }

        $service = ServiceFactory::returService();

        $irc  = $this->idOf('subcons', ['code' => DemoScenario::IRC]);
        $wki  = $this->idOf('subcons', ['code' => DemoScenario::WKI]);
        $nexa = $this->idOf('subcons', ['code' => DemoScenario::NEXA]);

        $principal = $this->idOf('users', ['username' => 'principal.irc']);
        $subconWki = $this->idOf('users', ['username' => 'subcon.wki']);

        // 1. Sisa bahan dikembalikan WKI ke IRC — masih menunggu konfirmasi.
        $service->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $wki,
            toSubconId: $irc,
            lines: [[
                'main_product_id' => $this->idOf('main_products', ['code' => 'MAT-KAIN-DRIL']),
                'qty'             => '18',
                'transaction_id'  => $this->idOf('transactions', ['code' => DemoTransactionsSeeder::MAIN_FLOW_WKI]),
                'unit_id'         => $this->unitOf('MAT-KAIN-DRIL'),
                'condition_out'   => StockCondition::GOOD,
                'reason'          => 'Sisa gulungan tidak terpakai setelah order selesai.',
            ]],
            date: DemoScenario::day(86),
            notes: 'Pengembalian sisa bahan; menunggu penghitungan ulang gudang IRC.',
            actorId: $subconWki,
        );

        // 2. Bahan karantina NEXA dipulangkan — sudah dikonfirmasi, dan yang
        //    sampai LEBIH SEDIKIT dari yang dikirim. Selisihnya tetap terbaca.
        $partial = $service->create(
            direction: ReturDirection::MATERIAL_TO_IRC,
            fromSubconId: $nexa,
            toSubconId: $irc,
            lines: [[
                'main_product_id' => $this->idOf('main_products', ['code' => 'MAT-KAIN-CTN']),
                'qty'             => '12',
                'unit_id'         => $this->unitOf('MAT-KAIN-CTN'),
                // Yang dipulangkan justru bahan cacat yang tertahan karantina
                // saat penerimaan — lihat `DemoDeliveryMaterialsSeeder`.
                'condition_out' => StockCondition::QUARANTINE,
                'reason'        => 'Kain basah saat diterima; dikembalikan ke IRC untuk klaim pemasok.',
            ]],
            date: DemoScenario::day(88),
            notes: 'Klaim ke pemasok atas kain yang rusak dalam pengiriman.',
            actorId: $this->idOf('users', ['username' => 'subcon.nexa']),
        );

        $service->confirm(
            $partial,
            $this->receivedLess($partial, '10'),
            $principal,
        );

        // 3. Lahir dari keputusan penolakan FG (§58, §63). Tidak dibuat manual:
        //    `createFromRejections()` yang menautkan retur ke penolakannya, dan
        //    tautan itulah yang membuat rantainya dapat ditelusuri.
        $this->returnRejectedGoods($principal);
    }

    /**
     * Retur FG dari keputusan `RETURN_TO_SUBCON` yang sudah diambil
     * `DemoFgReceiptsSeeder`.
     */
    private function returnRejectedGoods(int $actorId): void
    {
        $rejections = $this->db->table('fg_rejections fr')
            ->select('fr.id')
            ->join('delivery_product_details dpd', 'dpd.id = fr.delivery_product_detail_id')
            ->join('delivery_products dp', 'dp.id = dpd.delivery_product_id')
            ->join('transactions t', 't.id = dp.transaction_id')
            ->like('t.code', DemoScenario::MARKER, 'after')
            ->where('fr.disposition', FgRejectionDisposition::RETURN_TO_SUBCON->value)
            ->orderBy('fr.id')
            ->get()->getResultArray();

        if ($rejections === []) {
            return;
        }

        // Satu retur per penolakan: keduanya milik perusahaan yang berbeda, dan
        // satu dokumen retur hanya punya satu pasang pengirim-penerima.
        foreach ($rejections as $rejection) {
            ServiceFactory::returService()->createFromRejections(
                [(int) $rejection['id']],
                'Dikembalikan ke subcon untuk diperbaiki, sesuai keputusan atas barang tolak.',
                $actorId,
            );
        }
    }

    /**
     * Peta "diterima" untuk `confirm()`: seluruh baris diterima sebesar
     * `$qty`, yang lebih kecil dari yang dikirim.
     *
     * @return array<int, string> id baris retur => qty diterima
     */
    private function receivedLess(int $returId, string $qty): array
    {
        $rows = $this->db->table('retur_details')
            ->select('id')
            ->where('retur_id', $returId)
            ->get()->getResultArray();

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['id']] = $qty;
        }

        return $map;
    }

    private function unitOf(string $productCode): int
    {
        return (int) $this->db->table('main_products')
            ->select('unit_id')
            ->where('code', $productCode)
            ->get()->getRowArray()['unit_id'];
    }

    private function hasDemoReturs(): bool
    {
        $subconIds = $this->db->table('subcons')
            ->select('id')
            ->whereIn('code', [DemoScenario::IRC, DemoScenario::WKI, DemoScenario::NEXA])
            ->get()->getResultArray();

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $subconIds);

        return $this->db->table('returs')
            ->groupStart()
            ->whereIn('from_subcon_id', $ids)
            ->orWhereIn('to_subcon_id', $ids)
            ->groupEnd()
            ->countAllResults() > 0;
    }
}
