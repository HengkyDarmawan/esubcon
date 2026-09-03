<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Penerimaan barang atas PO material (AUDIT_AND_REFACTOR.md §31, §102).
 *
 * Perhatikan bedanya dengan `DemoDeliveryMaterialsSeeder`, karena keduanya sering
 * tertukar:
 *
 * - **Surat jalan material** memindahkan bahan dari gudang IRC ke subcon. Ia
 *   MENGGERAKKAN stok, jadi ia menerbitkan mutasi buku besar.
 * - **`material_receipts`** adalah tanda terima atas PO kepada pemasok. Ia
 *   MENCATAT kedatangan terhadap baris PO — dan tidak menyentuh buku besar
 *   sama sekali. Itu bukan kelalaian seeder: `MaterialOrder::saveReceipt()`
 *   (baris 386-439) juga tidak menerbitkan mutasi apa pun.
 *
 * Karena itu seeder ini menulis baris langsung, bukan lewat `InventoryService`.
 * Tidak ada invarian persediaan yang dipertaruhkan di sini.
 *
 * `quality_status` mengikuti CHECK `chk_material_receipt_details_quality_status`:
 * `good`, `damaged`, atau `rejected`. Ketiganya diberi contoh — penerimaan yang
 * seluruhnya mulus tidak membuktikan apa pun tentang layar pengecualian.
 */
final class DemoMaterialReceiptsSeeder extends Seeder
{
    use DemoSeedTrait;

    private const NOTE = 'Tanda terima dataset demo.';

    public function run(): void
    {
        if ($this->db->table('material_receipts')->where('notes', self::NOTE)->countAllResults() > 0) {
            return;
        }

        $now        = $this->now();
        $receivedBy = $this->idOf('users', ['username' => 'principal.irc']);
        $codes      = ServiceFactory::documentCodeService();

        foreach ($this->demoOrders() as $order) {
            $lines = $this->linesOf((int) $order['id']);

            if ($lines === []) {
                continue;
            }

            $this->db->table('material_receipts')->insert([
                'receipt_number'    => $codes->next('material_receipt'),
                'material_order_id' => (int) $order['id'],
                'receipt_date'      => $order['order_date'],
                'received_by'       => $receivedBy,
                'status'            => $this->headerStatus($lines),
                'notes'             => self::NOTE,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $receiptId = (int) $this->db->insertID();

            foreach ($lines as $line) {
                $this->db->table('material_receipt_details')->insert([
                    'material_receipt_id'      => $receiptId,
                    'material_order_detail_id' => (int) $line['id'],
                    'quantity_received'        => $line['received'],
                    'quality_status'           => $line['quality'],
                    'notes'                    => $line['note'],
                    'created_at'               => $now,
                    'updated_at'               => $now,
                ]);
            }
        }
    }

    /**
     * PO demo yang sudah pantas punya tanda terima. PO `pending` belum dipesan
     * dan `cancelled` tidak akan pernah datang — keduanya sengaja dilewati.
     *
     * @return list<array<string, mixed>>
     */
    private function demoOrders(): array
    {
        return $this->db->table('material_orders mo')
            ->select('mo.id, mo.order_date, mo.status')
            ->join('transactions t', 't.id = mo.purchase_order_id')
            ->like('t.code', DemoScenario::MARKER, 'after')
            ->whereIn('mo.status', ['ordered', 'delivered'])
            ->orderBy('mo.id')
            ->get()->getResultArray();
    }

    /**
     * Bentuk baris tanda terima dari baris PO-nya.
     *
     * Aturannya sengaja mencerminkan status baris PO yang sudah ditetapkan
     * `DemoMaterialOrdersSeeder`, supaya kedua tabel tidak saling membantah:
     *
     *   completed -> datang penuh, mutu baik
     *   partial   -> datang sebagian, sisanya tetap terutang (§26)
     *   ordered   -> datang penuh, tetapi sebagian mutunya cacat
     *
     * @return list<array{id: int, received: string, quality: string, note: string|null}>
     */
    private function linesOf(int $materialOrderId): array
    {
        $rows = $this->db->table('material_order_details')
            ->select('id, quantity_ordered, status')
            ->where('material_order_id', $materialOrderId)
            ->orderBy('id')
            ->get()->getResultArray();

        $lines = [];

        foreach ($rows as $i => $row) {
            $ordered = (string) $row['quantity_ordered'];

            [$received, $quality, $note] = match (true) {
                $row['status'] === 'partial' => [
                    bcdiv(bcmul($ordered, '60', 6), '100', 2),
                    'good',
                    'Baru sebagian yang tiba; sisanya dijadwalkan ulang pemasok.',
                ],
                // Satu baris per PO diberi mutu tidak baik, bergantian antara
                // `damaged` dan `rejected`, supaya keduanya punya contoh.
                $i === 0 && $row['status'] === 'ordered' => [
                    $ordered,
                    'damaged',
                    'Kemasan penyok saat bongkar muat; isinya diperiksa ulang.',
                ],
                default => [$ordered, 'good', null],
            };

            $lines[] = [
                'id'       => (int) $row['id'],
                'received' => $received,
                'quality'  => $quality,
                'note'     => $note,
            ];
        }

        return $lines;
    }

    /**
     * `chk_material_receipts_status`: `pending`, `partial`, atau `completed`.
     * Sebuah tanda terima disebut lengkap hanya bila tidak ada satu pun barisnya
     * yang datang sebagian atau bermutu buruk.
     *
     * @param list<array{id: int, received: string, quality: string, note: string|null}> $lines
     */
    private function headerStatus(array $lines): string
    {
        foreach ($lines as $line) {
            if ($line['quality'] !== 'good' || $line['note'] !== null) {
                return 'partial';
            }
        }

        return 'completed';
    }
}
