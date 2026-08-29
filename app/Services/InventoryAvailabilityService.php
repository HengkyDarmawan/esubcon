<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Memisahkan On Hand, Reserved, Available, Incoming, dan Projected
 * (AUDIT_AND_REFACTOR.md §22, §23, §24, §30, §112).
 *
 * §22 melarang mencampur konsep-konsep ini, dan sistem saat ini mencampurnya
 * pada titik yang paling mahal: `StockAllocationService::computeShortage()`
 * memperlakukan `main_product_details.quantity` — yaitu **On Hand** — sebagai
 * "available". Padahal reservasi memang dicatat (`stock_reservations`), hanya
 * saja tidak pernah dikurangkan dari angka yang dipakai untuk memutuskan berapa
 * yang perlu dipesan.
 *
 * Akibatnya satu kilogram fisik yang sama dapat dijanjikan ke dua transaksi
 * sekaligus, dan kekurangannya baru ketahuan saat produksi berjalan.
 *
 * Lima angka yang dibedakan §22–§24:
 *
 *     On Hand     stok fisik yang benar-benar sudah diterima
 *     Reserved    yang sudah dijanjikan ke transaksi lain yang masih aktif
 *     Available   On Hand - Reserved
 *     Incoming    sudah DIKIRIM IRC tetapi belum diterima  (BUKAN stok fisik)
 *     Projected   Available + Incoming                     (angka perencanaan)
 *
 * §24 menegaskan Incoming hanya mencakup yang benar-benar ada di dalam surat
 * jalan yang sudah terbit — bukan sisa PO yang belum dikirim.
 *
 * Seperti port 7, batasnya dinyatakan apa adanya: baris surat jalan lama tidak
 * menyatakan satuan kirimnya, sehingga Incoming-nya TIDAK dapat dihitung.
 * Melaporkannya nol akan membuat kekurangan terlihat lebih parah daripada
 * kenyataannya, dan itu sama menyesatkannya dengan sebaliknya (§149).
 */
final class InventoryAvailabilityService
{
    public const SCALE = 6;

    private readonly BaseConnection $db;

    public function __construct(
        private readonly LoggerInterface $logger,
        ?BaseConnection $db = null,
    ) {
        $this->db = $db ?? db_connect();
    }

    /**
     * Kelima angka §22–§24 untuk satu baris stok.
     *
     * @param int|null $excludeTransactionId reservasi milik transaksi ini tidak
     *                                       dihitung — dipakai saat transaksi itu
     *                                       sendiri sedang dihitung ulang
     *
     * @return array{
     *     main_product_detail_id:int, on_hand:string, reserved:string, available:string,
     *     incoming:string|null, projected_available:string|null, incoming_is_known:bool
     * }
     */
    public function snapshot(int $mainProductDetailId, ?int $excludeTransactionId = null): array
    {
        $onHand   = $this->onHand($mainProductDetailId);
        $reserved = $this->reserved($mainProductDetailId, $excludeTransactionId);
        $incoming = $this->incoming($mainProductDetailId);

        $available = bcsub($onHand, $reserved, self::SCALE);

        return [
            'main_product_detail_id' => $mainProductDetailId,
            'on_hand'                => $onHand,
            'reserved'               => $reserved,
            'available'              => $available,
            'incoming'               => $incoming,
            'projected_available'    => $incoming === null ? null : bcadd($available, $incoming, self::SCALE),
            'incoming_is_known'      => $incoming !== null,
        ];
    }

    /**
     * Stok fisik yang sudah diterima (§22 "On Hand").
     *
     * Dibaca dari proyeksi, yang sejak port 6 selalu sama dengan ledger dan
     * dibuktikan oleh `spark inventory:reconcile`.
     */
    public function onHand(int $mainProductDetailId): string
    {
        $row = $this->db->table('main_product_details')
            ->select('quantity')
            ->where('id', $mainProductDetailId)
            ->get()->getFirstRow('array');

        return $this->normalize($row['quantity'] ?? 0);
    }

    /**
     * Yang sudah dijanjikan ke transaksi yang masih aktif (§22 "Reserved").
     *
     * §30 berlaku di sini: reservasi menyatakan komitmen, BUKAN penguncian
     * fisik. Stoknya tetap satu tumpukan yang sama; yang dijaga hanyalah agar
     * tumpukan itu tidak dijanjikan dua kali.
     */
    public function reserved(int $mainProductDetailId, ?int $excludeTransactionId = null): string
    {
        $builder = $this->db->table('stock_reservations')
            ->selectSum('qty_reserved', 'total')
            ->where('material_id', $mainProductDetailId)
            ->where('status', 'active');

        if ($excludeTransactionId !== null) {
            $builder = $builder->where('transaction_id !=', $excludeTransactionId);
        }

        return $this->normalize($builder->get()->getFirstRow('array')['total'] ?? 0);
    }

    /**
     * Yang sudah dikirim IRC tetapi belum diterima subcon (§24).
     *
     * Surat jalan berstatus `pending` sudah terbit — barangnya dalam perjalanan.
     * Yang `confirm` sudah diterima dan karena itu sudah masuk On Hand; menghitungnya
     * lagi di sini berarti menghitung dua kali.
     *
     * Mengembalikan `null` bila ada baris yang satuan kirimnya belum diketahui:
     * jumlah parsial akan terbaca sebagai jumlah penuh, dan itu menyesatkan.
     */
    public function incoming(int $mainProductDetailId): ?string
    {
        $rows = $this->db->table('delivery_material_details dmd')
            ->select('dmd.qty_base')
            ->join('delivery_materials dm', 'dm.id = dmd.delivery_material_id')
            ->where('dmd.material_id', $mainProductDetailId)
            ->where('dm.status', 'pending')
            ->get()->getResultArray();

        $total = $this->normalize(0);

        foreach ($rows as $row) {
            if ($row['qty_base'] === null) {
                return null;
            }

            $total = bcadd($total, $this->normalize($row['qty_base']), self::SCALE);
        }

        return $total;
    }

    /**
     * Kekurangan fisik dan kekurangan proyeksi, dibedakan (§23).
     *
     * §23 melarang menampilkan satu angka kekurangan yang ambigu: yang satu
     * menyatakan "kurang sekarang", yang lain "kurang setelah kiriman tiba".
     * Keduanya dijepit ke nol — kelebihan bukan kekurangan.
     *
     * @return array{requirement:string, physical_shortage:string, projected_shortage:string|null}
     */
    public function shortage(int $mainProductDetailId, string|int|float $requirement, ?int $excludeTransactionId = null): array
    {
        $snapshot = $this->snapshot($mainProductDetailId, $excludeTransactionId);
        $required = $this->normalize($requirement);

        $physical = $this->clampToZero(bcsub($required, $snapshot['available'], self::SCALE));

        $projected = $snapshot['projected_available'] === null
            ? null
            : $this->clampToZero(bcsub($required, $snapshot['projected_available'], self::SCALE));

        return [
            'requirement'        => $required,
            'physical_shortage'  => $physical,
            'projected_shortage' => $projected,
        ];
    }

    /**
     * Ringkasan untuk seluruh baris stok satu subcon — bahan layar §112.
     *
     * @return list<array<string, mixed>>
     */
    public function overviewForSubcon(int $subconId): array
    {
        $rows = $this->db->table('main_product_details mpd')
            ->select('mpd.id, mpd.main_product_id, mp.code, mp.name, mp.category, u.name AS unit_name')
            ->join('main_products mp', 'mp.id = mpd.main_product_id', 'left')
            ->join('units u', 'u.id = mp.unit_id', 'left')
            ->where('mpd.subcon_id', $subconId)
            ->orderBy('mp.code', 'ASC')
            ->get()->getResultArray();

        return array_map(function (array $row): array {
            return array_merge(
                [
                    'main_product_id' => (int) $row['main_product_id'],
                    'code'            => $row['code'],
                    'name'            => $row['name'],
                    'category'        => $row['category'],
                    'unit_name'       => $row['unit_name'],
                ],
                $this->snapshot((int) $row['id']),
            );
        }, $rows);
    }

    // ---------------------------------------------------------------- privat

    private function clampToZero(string $value): string
    {
        return bccomp($value, '0', self::SCALE) < 0 ? $this->normalize(0) : $value;
    }

    private function normalize(string|int|float|null $value): string
    {
        if (is_float($value)) {
            $value = number_format($value, self::SCALE, '.', '');
        }

        $value = trim((string) ($value ?? '0'));

        if ($value === '') {
            $value = '0';
        }

        return bcadd($value, '0', self::SCALE);
    }
}
