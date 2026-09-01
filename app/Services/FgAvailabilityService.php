<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ScheduleLifecycle;
use App\Support\ServiceFactory;
use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Barang jadi yang belum dijanjikan ke schedule mana pun — "Free FG"
 * (AUDIT_AND_REFACTOR.md §52, §53, §22).
 *
 * §52 menyatakan produksi berlebih **tidak dibuang**:
 *
 *     target schedule = 100
 *     good akhir      = 105
 *     ------------------------
 *     100 memenuhi schedule
 *       5 menjadi Free FG Stock
 *
 * dan §53 membolehkan lima unit itu memenuhi schedule lain, selama asal-usulnya
 * tetap tertelusur:
 *
 *     Origin Reference ≠ Permanent Stock Lock
 *
 * Secara struktur hal itu **sudah** mungkin sejak dulu: stok FG milik pasangan
 * (produk, subcon), tidak terkunci ke satu schedule. Yang tidak pernah ada
 * adalah **angkanya** — tak satu pun layar atau service dapat menjawab "berapa
 * FG yang belum dijanjikan ke siapa pun?". Selama pertanyaan itu tak terjawab,
 * kelebihan produksi tampak sama saja dengan barang yang sudah ada pemiliknya,
 * dan §53 tidak dapat dijalankan dengan sadar.
 *
 * Kelas ini menjawabnya. Sengaja terpisah dari `InventoryAvailabilityService`:
 * di sana "Reserved" berarti reservasi material lewat `stock_reservations`,
 * sedangkan di sini "terikat" diturunkan dari sisa target schedule yang masih
 * terbuka. Dua mekanisme yang berbeda, dan menyatukannya dalam satu kelas
 * mengundang keduanya tertukar.
 */
final class FgAvailabilityService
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
     * Pembagian stok FG satu baris: terikat schedule terbuka vs bebas.
     *
     * @return array{main_product_detail_id:int, on_hand:string, committed:string,
     *               free:string, commitments:list<array<string, mixed>>}
     */
    public function snapshot(int $mainProductDetailId): array
    {
        $onHand      = ServiceFactory::inventoryAvailabilityService()->onHand($mainProductDetailId);
        $commitments = $this->openCommitments($mainProductDetailId);

        $committed = '0';

        foreach ($commitments as $line) {
            $committed = bcadd($committed, $line['outstanding'], self::SCALE);
        }

        return [
            'main_product_detail_id' => $mainProductDetailId,
            'on_hand'                => $onHand,
            'committed'              => $committed,

            // §23: kelebihan bukan kekurangan. Bila yang terikat melebihi yang
            // ada, yang bebas adalah nol — bukan angka negatif yang terbaca
            // sebagai utang.
            'free'                   => $this->clampToZero(bcsub($onHand, $committed, self::SCALE)),
        ] + ['commitments' => $commitments];
    }

    /**
     * Berapa FG di baris ini yang belum dijanjikan ke schedule mana pun (§52).
     */
    public function free(int $mainProductDetailId): string
    {
        return $this->snapshot($mainProductDetailId)['free'];
    }

    /**
     * Schedule yang masih menunggu FG dari baris stok ini.
     *
     * Sisa targetnya dihitung menurut §56 — target dikurangi yang DITERIMA BAIK
     * IRC, bukan yang dikirim maupun yang diterima fisik. Schedule yang sudah
     * selesai atau dibatalkan tidak lagi mengikat apa pun (§19).
     *
     * @return list<array{transaction_id:int, transaction_code:string|null, date:string|null,
     *                    scheduled:string, accepted:string, outstanding:string}>
     */
    public function openCommitments(int $mainProductDetailId): array
    {
        $rows = $this->db->table('transaction_details td')
            ->select('td.transaction_id, t.code AS transaction_code, t.date,
                      SUM(td.qty) AS scheduled')
            ->join('transactions t', 't.id = td.transaction_id', 'left')
            ->where('td.product_id', $mainProductDetailId)
            ->groupBy('td.transaction_id, t.code, t.date')
            // §20: urutan yang sama dengan perencanaan material — tanggal lebih
            // dulu, lalu nomor dokumen. Yang mengantre di depan mendapat FG
            // lebih dulu pula.
            ->orderBy('t.date', 'ASC')
            ->orderBy('t.code', 'ASC')
            ->get()->getResultArray();

        $lifecycle = ServiceFactory::scheduleLifecycleService();
        $receipts  = ServiceFactory::fgReceiptService();
        $out       = [];

        foreach ($rows as $row) {
            $transactionId = (int) $row['transaction_id'];

            if ($transactionId === 0) {
                continue;
            }

            $status = $lifecycle->statusOf($transactionId);

            // Schedule yang selesai atau dibatalkan tidak lagi mengikat FG.
            // Menghitungnya akan membuat stok tampak sudah ada pemiliknya
            // padahal tidak, dan §53 tidak akan pernah menemukan barang bebas.
            if (! $status->isOpen()) {
                continue;
            }

            $scheduled = $this->num($row['scheduled']);
            $accepted  = $this->acceptedFor($transactionId, $mainProductDetailId);

            $outstanding = $this->clampToZero(bcsub($scheduled, $accepted, self::SCALE));

            if (bccomp($outstanding, '0', self::SCALE) === 0) {
                continue;
            }

            $out[] = [
                'transaction_id'   => $transactionId,
                'transaction_code' => $row['transaction_code'],
                'date'             => $row['date'],
                'scheduled'        => $scheduled,
                'accepted'         => $accepted,
                'outstanding'      => $outstanding,
            ];
        }

        return $out;
    }

    /**
     * Kelebihan produksi yang menjadi Free FG (§52).
     *
     * Dilaporkan per baris stok FG milik satu subcon, hanya yang benar-benar
     * punya kelebihan — daftar berisi nol tidak menyatakan apa pun.
     *
     * @return list<array<string, mixed>>
     */
    public function freeStockForSubcon(int $subconId): array
    {
        $rows = $this->db->table('main_product_details mpd')
            ->select('mpd.id, mp.code, mp.name, u.name AS unit_name')
            ->join('main_products mp', 'mp.id = mpd.main_product_id')
            ->join('units u', 'u.id = mp.unit_id', 'left')
            ->where('mpd.subcon_id', $subconId)
            ->where('mp.category', 'FG')
            ->orderBy('mp.code', 'ASC')
            ->get()->getResultArray();

        $out = [];

        foreach ($rows as $row) {
            $snapshot = $this->snapshot((int) $row['id']);

            if (bccomp($snapshot['free'], '0', self::SCALE) <= 0) {
                continue;
            }

            $out[] = array_merge($snapshot, [
                'code'      => $row['code'],
                'name'      => $row['name'],
                'unit_name' => $row['unit_name'],
            ]);
        }

        return $out;
    }

    // ---------------------------------------------------------------- privat

    /**
     * Yang sudah DITERIMA BAIK IRC untuk schedule ini pada produk ini (§56).
     *
     * §57 menyatakannya langsung: yang ditolak tidak dihitung sebagai pemenuhan
     * yang berhasil, jadi yang dijumlahkan adalah `qty_accepted` — bukan
     * `qty_received`, apalagi qty dikirim.
     */
    private function acceptedFor(int $transactionId, int $mainProductDetailId): string
    {
        $row = $this->db->table('delivery_product_details dpd')
            ->selectSum('dpd.qty_accepted', 'total')
            ->join('delivery_products dp', 'dp.id = dpd.delivery_product_id')
            ->where('dpd.transaction_id', $transactionId)
            ->where('dpd.product_id', $mainProductDetailId)
            ->where('dp.status', 'confirm')
            ->get()->getFirstRow('array');

        return $this->num($row['total'] ?? 0);
    }

    private function clampToZero(string $value): string
    {
        return bccomp($value, '0', self::SCALE) < 0 ? $this->num(0) : $value;
    }

    private function num(string|int|float|null $value): string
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
