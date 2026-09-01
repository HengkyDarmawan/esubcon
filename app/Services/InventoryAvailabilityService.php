<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Memisahkan On Hand, Reserved, Available, Incoming, dan Projected
 * (AUDIT_AND_REFACTOR.md §22, §23, §24, §30, §112).
 *
 * §22 melarang mencampur konsep-konsep ini. Perencanaan PO sebenarnya SUDAH
 * mengurangkan reservasi — di `AbstractTransactionService`, lewat
 * `sumActiveBySubcon()` — jadi yang hilang bukan perhitungannya.
 *
 * Yang hilang adalah kemampuan MENYATAKAN angkanya: pengurangan itu terjadi di
 * dalam satu method dan hasilnya tidak pernah muncul ke mana pun, sehingga
 * tidak ada layar maupun laporan yang dapat membedakan kelimanya.
 *
 * Dan satu di antaranya memang tidak pernah dihitung sama sekali: **Incoming**
 * (§24). Tanpa Incoming, §23 (kekurangan fisik vs proyeksi) dan §112 (jangan
 * bilang "stok cukup" bila yang membuatnya cukup hanya barang dalam perjalanan)
 * tidak dapat dinyatakan sama sekali.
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
     * Siapa yang benar-benar dilayani lebih dulu (§20).
     *
     * `reserved()` menjawab "berapa yang sudah dijanjikan ke pihak lain", dan
     * jawabannya sama bagi setiap penanya. Akibatnya dua schedule yang berebut
     * material yang sama **sama-sama melihat kekurangan**, dan tidak ada satu
     * angka pun yang menyatakan siapa yang sebenarnya kebagian:
     *
     *     stok 100, SCH-A minta 80, SCH-B minta 60
     *     dari sudut A: dijanjikan ke lain 60 → tersedia 40 → kurang 40
     *     dari sudut B: dijanjikan ke lain 80 → tersedia 20 → kurang 40
     *     ------------------------------------------------------------
     *     keduanya kurang 40, padahal 100 cukup untuk salah satunya utuh
     *
     * Angkanya tidak salah — ia konservatif, dan tidak pernah menjanjikan
     * berlebih. Tetapi IRC tidak dapat memutuskan permintaan mana yang dipenuhi
     * lebih dulu, dan §20 ada justru untuk itu.
     *
     * Aturannya ditetapkan §20 dan sengaja **deterministik**, bukan urutan klik:
     *
     *     tanggal schedule paling awal menang
     *     seri: nomor dokumen, lalu urutan pencatatan
     *
     * Stok yang ada dibagikan menurut urutan itu sampai habis. Yang di belakang
     * antrean memang kekurangan — dan itu jawaban yang benar, bukan kegagalan.
     *
     * @return list<array{transaction_id:int, transaction_code:string|null, date:string|null,
     *                    reserved:string, covered:string, short:string, fully_covered:bool}>
     */
    public function servedByPriority(int $mainProductDetailId): array
    {
        $rows = $this->db->table('stock_reservations sr')
            ->select('sr.transaction_id, sr.qty_reserved, t.code AS transaction_code, t.date')
            ->join('transactions t', 't.id = sr.transaction_id', 'left')
            ->where('sr.material_id', $mainProductDetailId)
            ->where('sr.status', 'active')
            // §20: tanggal lebih dulu, lalu nomor dokumen, lalu urutan
            // pencatatan. Ketiganya diperlukan — dua schedule dapat bertanggal
            // sama, dan tanpa pemutus seri urutannya berubah-ubah antar
            // pemanggilan.
            ->orderBy('t.date', 'ASC')
            ->orderBy('t.code', 'ASC')
            ->orderBy('sr.id', 'ASC')
            ->get()->getResultArray();

        $remaining = $this->onHand($mainProductDetailId);
        $out       = [];

        foreach ($rows as $row) {
            $reserved = $this->normalize($row['qty_reserved']);

            // Yang tersisa mungkin kurang dari yang diminta; yang kebagian
            // adalah yang lebih kecil di antara keduanya.
            $covered = bccomp($remaining, $reserved, self::SCALE) < 0 ? $remaining : $reserved;
            $covered = $this->clampToZero($covered);

            $remaining = $this->clampToZero(bcsub($remaining, $covered, self::SCALE));

            $out[] = [
                'transaction_id'   => (int) $row['transaction_id'],
                'transaction_code' => $row['transaction_code'],
                'date'             => $row['date'],
                'reserved'         => $reserved,
                'covered'          => $covered,
                'short'            => bcsub($reserved, $covered, self::SCALE),
                'fully_covered'    => bccomp($covered, $reserved, self::SCALE) === 0,
            ];
        }

        return $out;
    }

    /**
     * Bagian satu transaksi menurut urutan prioritas (§20).
     *
     * Berbeda dari `snapshot()`, yang menjawab "berapa yang tersedia bagi siapa
     * pun yang bertanya". Di sini pertanyaannya lebih tajam: **apakah transaksi
     * INI kebagian**, mengingat siapa yang mengantre di depannya.
     *
     * @return array{reserved:string, covered:string, short:string, fully_covered:bool,
     *               ahead_in_queue:int}|null null bila transaksi ini tidak punya
     *                                        reservasi atas material tersebut
     */
    public function priorityShareOf(int $mainProductDetailId, int $transactionId): ?array
    {
        $queue = $this->servedByPriority($mainProductDetailId);

        foreach ($queue as $position => $row) {
            if ($row['transaction_id'] === $transactionId) {
                return [
                    'reserved'       => $row['reserved'],
                    'covered'        => $row['covered'],
                    'short'          => $row['short'],
                    'fully_covered'  => $row['fully_covered'],
                    'ahead_in_queue' => $position,
                ];
            }
        }

        return null;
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

    /**
     * Baris perencanaan material untuk satu transaksi — bahan layar §112.
     *
     * §112 menuntut ketujuh angka ini dapat dibedakan di layar, dan memberi satu
     * larangan yang tegas:
     *
     *   > Jangan beri tahu pengguna "STOK CUKUP" bila yang membuatnya cukup hanya
     *   > barang yang masih dalam perjalanan.
     *
     * Karena itu `status` di bawah membedakan CUKUP dari CUKUP_SETELAH_KIRIMAN.
     * Keduanya berarti "tidak perlu memesan lagi", tetapi hanya yang pertama
     * berarti "boleh mulai produksi sekarang" (§79).
     *
     * `quantity_needed` berada dalam satuan stok, sama dengan On Hand, sehingga
     * keduanya sebanding — lihat catatan di `AbstractTransactionService`.
     *
     * @return list<array<string, mixed>>
     */
    public function planningForTransaction(int $transactionId): array
    {
        $rows = $this->db->table('material_order_details mod2')
            ->select('mod2.id,
                      mod2.material_id,
                      mod2.quantity_needed,
                      mod2.quantity_ordered,
                      mod2.unit1,
                      mp.code       AS material_code,
                      mp.name       AS material_name,
                      u.name        AS unit_name')
            ->join('material_orders mo', 'mo.id = mod2.material_order_id')
            ->join('main_product_details mpd', 'mpd.id = mod2.material_id', 'left')
            ->join('main_products mp', 'mp.id = mpd.main_product_id', 'left')
            ->join('units u', 'u.id = mp.unit_id', 'left')
            ->where('mo.purchase_order_id', $transactionId)
            ->where('mod2.is_manual', false)
            ->orderBy('mp.code', 'ASC')
            ->get()->getResultArray();

        return array_map(function (array $row) use ($transactionId): array {
            $detailId = (int) $row['material_id'];

            // Reservasi transaksi ini sendiri bukan penghalang bagi dirinya
            // sendiri — yang ingin diketahui adalah "berapa yang tersisa untuk
            // saya", bukan "berapa yang tersisa setelah saya mengambil bagian".
            $snapshot = $this->snapshot($detailId, $transactionId);
            $shortage = $this->shortage($detailId, $row['quantity_needed'], $transactionId);

            return array_merge($snapshot, [
                'material_order_detail_id' => (int) $row['id'],
                'material_code'            => $row['material_code'],
                'material_name'            => $row['material_name'],
                'unit_name'                => $row['unit_name'],
                'requirement'              => $shortage['requirement'],
                'quantity_ordered'         => $this->normalize($row['quantity_ordered']),
                'physical_shortage'        => $shortage['physical_shortage'],
                'projected_shortage'       => $shortage['projected_shortage'],
                'status'                   => $this->planningStatus($shortage),

                // §20: "kurang" saja tidak cukup ketika stoknya diperebutkan.
                // Yang ingin diketahui adalah apakah transaksi INI kebagian,
                // mengingat siapa yang mengantre di depannya — dan itu jawaban
                // yang berbeda bagi tiap penanya.
                'priority'                 => $this->priorityShareOf($detailId, $transactionId),
            ]);
        }, $rows);
    }

    /**
     * Label yang boleh ditampilkan ke pengguna (§112).
     *
     * Dibuat sebagai tiga keadaan, bukan dua, justru karena §112 melarang
     * menyamakan "cukup" dengan "cukup setelah kiriman tiba".
     *
     * @param array{requirement:string, physical_shortage:string, projected_shortage:string|null} $shortage
     */
    private function planningStatus(array $shortage): string
    {
        if (bccomp($shortage['physical_shortage'], '0', self::SCALE) <= 0) {
            return 'CUKUP';
        }

        if ($shortage['projected_shortage'] === null) {
            return 'BELUM_DAPAT_DIPASTIKAN';
        }

        return bccomp($shortage['projected_shortage'], '0', self::SCALE) <= 0
            ? 'CUKUP_SETELAH_KIRIMAN'
            : 'KURANG';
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
