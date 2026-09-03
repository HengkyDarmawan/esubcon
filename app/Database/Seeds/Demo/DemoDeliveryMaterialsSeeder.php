<?php

declare(strict_types=1);

namespace App\Database\Seeds\Demo;

use App\Enums\DocumentType;
use App\Enums\InventoryMovementType;
use App\Enums\StockCondition;
use App\Support\ServiceFactory;
use CodeIgniter\Database\Seeder;

/**
 * Surat jalan material: IRC -> subcon (AUDIT_AND_REFACTOR.md §37, §58, §102).
 *
 * ---------------------------------------------------------------------------
 * YANG MENAMBAH STOK ADALAH YANG DITERIMA, BUKAN YANG DIKIRIM
 *
 * Tiga angka pada setiap baris, dan ketiganya berbeda arti:
 *
 *   qty          — yang dikirim IRC menurut surat jalan
 *   qty_received — yang benar-benar sampai di subcon
 *   qty_accepted — yang sampai DAN layak pakai
 *
 * Selisih `qty - qty_received` adalah kekurangan kirim yang tetap terutang (§26,
 * §27); selisih `qty_received - qty_accepted` adalah barang cacat yang tetap ada
 * secara fisik tetapi tidak boleh terhitung siap pakai — ia masuk KARANTINA (§58).
 * `chk` di database menegakkan `accepted <= received`.
 *
 * Dataset ini sengaja memuat ketiga keadaan itu, bukan hanya yang lurus:
 * satu kiriman utuh, satu kurang kirim, satu dengan barang cacat, dan satu
 * yang dibatalkan.
 * ---------------------------------------------------------------------------
 *
 * Mutasi stoknya diterbitkan lewat `InventoryService::post()` dengan jenis dan
 * arah yang sama seperti `DeliveryMaterial::updateStatus()` (baris 728-770):
 * subcon bertambah sebesar diterima-baik, karantina bertambah sebesar yang
 * cacat, dan gudang IRC berkurang sebesar seluruh yang diterima. Menuliskan
 * saldo langsung ke `main_product_details` akan lolos di layar tetapi langsung
 * ketahuan oleh `php spark inventory:reconcile`.
 *
 * ---------------------------------------------------------------------------
 * STATUS DITULIS SEBAGAI TEKS, BUKAN DARI `App\Enums\DeliveryStatus`
 *
 * Enum itu mendaftarkan `draft|confirm|cancel`, tetapi tidak satu pun bagian
 * sistem yang benar-benar memakai kosakata itu untuk surat jalan:
 *
 * - `DeliveryMaterial::create()` (baris 295) menulis `'pending'`;
 * - `Views/dashboards/delivery_materials.php` hanya mengenal `'pending'` dan
 *   `'confirm'` (baris 61-62, 135, 155-171) — status lain tidak tergambar;
 * - untuk surat jalan FG, CHECK `check_status` bahkan MENOLAK apa pun selain
 *   `'pending'` dan `'confirm'`.
 *
 * Memakai enumnya akan menghasilkan baris yang tidak dapat ditampilkan layar,
 * dan untuk surat jalan FG langsung ditolak database. Jadi yang dipakai di sini
 * adalah kosakata yang sungguh berlaku. Ketidaksesuaian enum itu sendiri layak
 * dibereskan tersendiri.
 * ---------------------------------------------------------------------------
 *
 * Surat jalan `pending` TIDAK memindahkan stok apa pun. Hanya `confirm` yang
 * menggerakkan barang — itulah arti konfirmasi.
 */
final class DemoDeliveryMaterialsSeeder extends Seeder
{
    use DemoSeedTrait;

    private const PENDING = 'pending';
    private const CONFIRM = 'confirm';

    /**
     * Naskah pengiriman.
     *
     * [kode schedule, status, hari, [kode material => [dikirim, diterima, diterima-baik]]]
     */
    private const DELIVERIES = [
        // Kiriman utuh untuk jalur produksi utama WKI.
        [DemoTransactionsSeeder::MAIN_FLOW_WKI, self::CONFIRM, 24, [
            'MAT-KAIN-CTN' => ['260', '260', '260'],
            'MAT-BENANG'   => ['32000', '32000', '32000'],
        ]],

        // Kurang kirim: 3600 dikirim, 3550 sampai. Sisanya tetap terutang.
        [DemoTransactionsSeeder::MAIN_FLOW_WKI, self::CONFIRM, 26, [
            'CMP-PEWARNA' => ['3600', '3550', '3550'],
        ]],

        // Sampai utuh, tetapi sebagian cacat -> karantina (§58).
        [DemoTransactionsSeeder::MAIN_FLOW_NEXA, self::CONFIRM, 29, [
            'MAT-KAIN-CTN'  => ['150', '150', '138'],
            'MAT-RESLETING' => ['700', '700', '700'],
        ]],

        // Masih disiapkan gudang — belum menggerakkan stok apa pun.
        ['DEMO-SCH-WKI-02', self::PENDING, 14, [
            'MAT-KAIN-DRIL' => ['320', '0', '0'],
        ]],

        // Schedule-nya dibatalkan, jadi surat jalannya tidak pernah dikonfirmasi.
        ['DEMO-SCH-WKI-06', self::PENDING, 37, [
            'MAT-KAIN-CTN' => ['60', '0', '0'],
        ]],
    ];

    public function run(): void
    {
        // Penandanya adalah KETERKAITAN dengan schedule demo, bukan awalan kode:
        // nomor surat jalan diterbitkan `DocumentCodeService` dengan format baku
        // `DLVMT000001` yang juga dipakai data lain di database yang sama.
        // Menjalankan seeder ini dua kali menerbitkan dokumen baru, bukan
        // memperbarui yang lama — jalankan `php spark demo:reset` lebih dulu.
        if ($this->hasDemoDeliveries()) {
            return;
        }

        $now       = $this->now();
        $actorId   = $this->idOf('users', ['username' => 'principal.irc']);
        $ircId     = $this->idOf('subcons', ['code' => DemoScenario::IRC]);
        $inventory = ServiceFactory::inventoryService();

        foreach (self::DELIVERIES as [$scheduleCode, $status, $day, $lines]) {
            $transactionId = $this->idOf('transactions', ['code' => $scheduleCode]);
            $subconId      = $this->subconOfSchedule($transactionId);
            $code          = ServiceFactory::documentCodeService()->next('delivery_material');

            $this->db->table('delivery_materials')->insert([
                'code'           => $code,
                'date'           => DemoScenario::day($day),
                'transaction_id' => $transactionId,
                'status'         => $status,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $deliveryId = (int) $this->db->insertID();

            foreach ($lines as $materialCode => [$shipped, $received, $accepted]) {
                $mainProductId = $this->idOf('main_products', ['code' => $materialCode]);
                $unitId        = $this->unitOf($mainProductId);
                $stockRowId    = $inventory->resolveDetailId($subconId, $mainProductId, $actorId);
                $rejected      = bcsub($received, $accepted, 6);

                $this->db->table('delivery_material_details')->insert([
                    'delivery_material_id' => $deliveryId,
                    'material_id'          => $stockRowId,
                    'transaction_id'       => $transactionId,
                    'qty'                  => $shipped,
                    'qty_base'             => $shipped,
                    'qty_display'          => $shipped,
                    'unit_id'              => $unitId,
                    'base_unit_id'         => $unitId,
                    'unit_display_id'      => $unitId,
                    'qty_received'         => $received,
                    'qty_accepted'         => $accepted,
                    'qty_rejected'         => $rejected,
                    'reject_note'          => bccomp($rejected, '0', 6) > 0
                        ? 'Gulungan basah di bagian tepi; ditahan untuk pemeriksaan.'
                        : null,
                    'price'         => 0,
                    'price_service' => 0,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
                $detailId = (int) $this->db->insertID();

                if ($status !== self::CONFIRM) {
                    continue; // yang belum dikonfirmasi tidak menggerakkan barang
                }

                $this->moveStock(
                    subconId: $subconId,
                    ircId: $ircId,
                    mainProductId: $mainProductId,
                    accepted: $accepted,
                    rejected: $rejected,
                    received: $received,
                    deliveryId: $deliveryId,
                    detailId: $detailId,
                    code: $code,
                    actorId: $actorId,
                );
            }
        }
    }

    /**
     * Tiga mutasi yang membentuk satu penerimaan material, persis seperti
     * `DeliveryMaterial::updateStatus()` menerbitkannya.
     */
    private function moveStock(
        int $subconId,
        int $ircId,
        int $mainProductId,
        string $accepted,
        string $rejected,
        string $received,
        int $deliveryId,
        int $detailId,
        string $code,
        int $actorId,
    ): void {
        $inventory = ServiceFactory::inventoryService();

        if (bccomp($accepted, '0', 6) > 0) {
            $inventory->post(
                subconId: $subconId,
                mainProductId: $mainProductId,
                type: InventoryMovementType::MATERIAL_RECEIPT,
                baseQty: $accepted,
                documentType: DocumentType::DELIVERY_MATERIAL->value,
                documentId: $deliveryId,
                documentCode: $code,
                documentItemId: $detailId,
                actorId: $actorId,
            );
        }

        if (bccomp($rejected, '0', 6) > 0) {
            $inventory->post(
                subconId: $subconId,
                mainProductId: $mainProductId,
                type: InventoryMovementType::MATERIAL_RECEIPT,
                baseQty: $rejected,
                documentType: DocumentType::DELIVERY_MATERIAL->value,
                documentId: $deliveryId,
                documentCode: $code,
                documentItemId: $detailId,
                note: 'Diterima fisik namun tidak sesuai standar — ditahan di karantina (§58).',
                actorId: $actorId,
                condition: StockCondition::QUARANTINE,
            );
        }

        if (bccomp($received, '0', 6) > 0) {
            $inventory->post(
                subconId: $ircId,
                mainProductId: $mainProductId,
                type: InventoryMovementType::MATERIAL_DELIVERY_OUT,
                baseQty: '-' . $received,
                documentType: DocumentType::DELIVERY_MATERIAL->value,
                documentId: $deliveryId,
                documentCode: $code,
                documentItemId: $detailId,
                actorId: $actorId,
            );
        }
    }

    // ---------------------------------------------------------------- bantuan

    /** Adakah surat jalan material yang menempel pada schedule demo? */
    private function hasDemoDeliveries(): bool
    {
        return $this->db->table('delivery_materials dm')
            ->join('transactions t', 't.id = dm.transaction_id')
            ->like('t.code', DemoScenario::MARKER, 'after')
            ->countAllResults() > 0;
    }

    private function subconOfSchedule(int $transactionId): int
    {
        return (int) $this->db->table('transactions')
            ->select('subcon_id')
            ->where('id', $transactionId)
            ->get()->getRowArray()['subcon_id'];
    }

    private function unitOf(int $mainProductId): int
    {
        return (int) $this->db->table('main_products')
            ->select('unit_id')
            ->where('id', $mainProductId)
            ->get()->getRowArray()['unit_id'];
    }
}
