<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Enums\FgRejectionDisposition;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Penerimaan barang jadi di IRC, dan nasib yang ditolaknya
 * (AUDIT_AND_REFACTOR.md §56, §57, §58, §120).
 *
 * ---------------------------------------------------------------------------
 * DITERIMA TIDAK SAMA DENGAN DITERIMA BAIK
 *
 * §57 menetapkan yang memenuhi schedule hanyalah `qty_accepted` — bukan yang
 * dikirim, bukan pula yang sampai. Barang yang sampai tetapi tidak lolos
 * pemeriksaan MASIH ADA secara fisik di gudang IRC, jadi ia tetap harus punya
 * saldo; hanya saja saldonya bukan stok siap pakai, melainkan KARANTINA (§58).
 *
 * Karena itulah `recordAcceptance()` menerbitkan dua mutasi sekaligus dan
 * membuat baris `fg_rejections` untuk selisihnya. Menuliskan `qty_accepted`
 * dengan tangan hanya akan menghasilkan angka di layar tanpa saldo di baliknya.
 * ---------------------------------------------------------------------------
 *
 * KARANTINA ADALAH KEADAAN AWAL, BUKAN KEPUTUSAN
 *
 * `decideDisposition()` MENOLAK `QUARANTINE` sebagai pilihan — itu keadaan awal
 * yang menunggu diputuskan, dan memilihnya berarti tidak memutuskan apa pun.
 * Keempat keputusan yang sah masing-masing diberi contoh di sini, ditambah satu
 * penolakan yang sengaja DIBIARKAN dalam karantina supaya layar
 * `quarantined()` (§120) punya isi.
 *
 * Hanya `ACCEPT_WITH_DEVIATION` yang memindahkan barang ke stok baik IRC.
 * Ketiga keputusan lain mengeluarkannya dari karantina ke tempat lain, dan
 * `RETURN_TO_SUBCON` menyiapkan bahan bagi `DemoRetursSeeder` berikutnya.
 */
final class DemoFgReceiptsSeeder extends Seeder
{
    use DemoSeedTrait;

    /**
     * Penerimaan per baris pengiriman, urut sesuai `DemoDeliveryProductsSeeder::SHIPMENTS`.
     *
     * [diterima, diterima-baik, catatan penolakan]
     *
     * Selisih diterima dan diterima-baik menjadi baris `fg_rejections`. Baris
     * ketiga sengaja diterima KURANG dari yang dikirim: truk tidak selalu sampai
     * utuh, dan §56 menghitung kekurangan itu sebagai kewajiban yang belum lunas.
     */
    private const RECEIPTS = [
        ['300', '290', 'Jahitan bahu loncat pada sebagian potong.'],
        ['180', '170', 'Noda oli pada bagian depan.'],
        ['254', '250', 'Ukuran pinggang di luar toleransi.'],
        ['400', '380', 'Warna belang antar potongan.'],
        ['148', '142', 'Bahan sobek kecil di bagian jahitan samping.'],
        ['155', '150', 'Kancing lepas saat pemeriksaan.'],
    ];

    /**
     * Nasib tiap penolakan, urut sama dengan `self::RECEIPTS`.
     *
     * `null` berarti dibiarkan dalam karantina — lihat docblock kelas.
     */
    private const DISPOSITIONS = [
        [FgRejectionDisposition::RETURN_TO_SUBCON,      'Dikembalikan ke subcon untuk diperbaiki ulang.'],
        [FgRejectionDisposition::REWORK,                'Dicuci ulang di IRC; masih dapat diselamatkan.'],
        [FgRejectionDisposition::ACCEPT_WITH_DEVIATION, 'Selisih ukuran 1 cm; disetujui pelanggan lewat email.'],
        [FgRejectionDisposition::SCRAP,                 'Belang permanen, tidak dapat dijual.'],
        [null,                                          null],
        [FgRejectionDisposition::RETURN_TO_SUBCON,      'Dikembalikan ke subcon untuk pemasangan ulang kancing.'],
    ];

    public function run(): void
    {
        $service = ServiceFactory::fgReceiptService();
        $actorId = $this->idOf('users', ['username' => 'principal.irc']);

        $details = $this->confirmedShipmentLines();

        if ($details === []) {
            return;
        }

        foreach ($details as $index => $detail) {
            if (! isset(self::RECEIPTS[$index])) {
                break;
            }

            // `recordAcceptance()` menolak pencatatan kedua atas baris yang sama
            // (§66, `uq_im_document_line_once`). Baris yang sudah dicatat karena
            // itu dilewati, bukan dicatat ulang.
            if ((float) $detail['qty_received'] > 0) {
                continue;
            }

            [$received, $accepted, $rejectNote] = self::RECEIPTS[$index];

            $service->recordAcceptance(
                deliveryProductDetailId: (int) $detail['id'],
                receivedQty: $received,
                acceptedQty: $accepted,
                rejectNote: $rejectNote,
                actorId: $actorId,
            );

            $this->decide($index, (int) $detail['id'], $actorId);
        }
    }

    /**
     * Putuskan nasib penolakan yang baru saja terbit.
     *
     * Penolakan yang sudah final tidak disunting ulang: `decideDisposition()`
     * sendiri menolaknya (§66) — keputusan yang sudah diambil hanya dapat
     * diubah lewat revisi, agar keputusan sebelumnya tetap terbaca.
     */
    private function decide(int $index, int $deliveryProductDetailId, int $actorId): void
    {
        [$disposition, $reason] = self::DISPOSITIONS[$index] ?? [null, null];

        if ($disposition === null) {
            return; // dibiarkan dalam karantina, menunggu keputusan
        }

        $rejection = $this->db->table('fg_rejections')
            ->select('id, disposition')
            ->where('delivery_product_detail_id', $deliveryProductDetailId)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        if ($rejection === null
            || FgRejectionDisposition::from((string) $rejection['disposition'])->isFinal()) {
            return;
        }

        ServiceFactory::fgReceiptService()->decideDisposition(
            rejectionId: (int) $rejection['id'],
            disposition: $disposition,
            reason: $reason,
            actorId: $actorId,
        );
    }

    /**
     * Baris pengiriman FG demo yang sudah dikonfirmasi, urut penerbitannya.
     *
     * Hanya yang `confirm`: surat jalan yang belum dikonfirmasi belum
     * menyerahkan barang, jadi tidak ada yang dapat diterima.
     *
     * @return list<array<string, mixed>>
     */
    private function confirmedShipmentLines(): array
    {
        return $this->db->table('delivery_product_details dpd')
            ->select('dpd.id, dpd.qty, dpd.qty_received')
            ->join('delivery_products dp', 'dp.id = dpd.delivery_product_id')
            ->join('transactions t', 't.id = dp.transaction_id')
            ->like('t.code', DemoScenario::MARKER, 'after')
            ->where('dp.status', 'confirm')
            ->orderBy('dpd.id')
            ->get()->getResultArray();
    }
}
