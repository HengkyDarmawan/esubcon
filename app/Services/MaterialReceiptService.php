<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Psr\Log\LoggerInterface;

/**
 * Selisih penerimaan dan sisa kewajiban material
 * (AUDIT_AND_REFACTOR.md §25, §26, §37, §71, §116 — temuan audit C-02).
 *
 * Tiga hal yang sebelumnya tidak ada jawabannya di sistem:
 *
 * 1. **Berapa yang benar-benar diterima?** `material_order_details.quantity_received`
 *    hanya pernah diisi oleh seeder dan satu form edit manual. Alur penerimaan
 *    yang sesungguhnya — `DeliveryMaterial::confirm()` — tidak pernah
 *    menyentuhnya. Akibatnya seluruh baris PO berbunyi "diterima penuh"
 *    sekalipun surat jalannya mencatat kurang.
 * 2. **Berapa selisihnya?** Qty kirim dan qty terima tersimpan dalam satuan yang
 *    berbeda, sehingga pengurangannya tidak bermakna (§25).
 * 3. **Berapa sisa kewajiban IRC?** §26 menyatakan `Outstanding = Approved -
 *    Total Diterima`, dan tidak ada satu pun tempat yang menghitungnya.
 *
 * Nilainya di sini DITURUNKAN, tidak disimpan (§71). Kolom saldo yang dapat
 * ditimpa dari banyak tempat justru sumber masalah yang sama pada C-08; angka
 * yang dihitung dari kejadian tidak dapat berbeda dari kejadiannya.
 *
 * Satu batas yang jujur: baris surat jalan lama tidak menyatakan satuan
 * kirimnya, sehingga selisihnya TIDAK dapat dihitung. Baris seperti itu
 * dilaporkan apa adanya sebagai "belum dapat dihitung" — bukan diisi nol, yang
 * akan terbaca sebagai "tidak ada masalah" (§149).
 */
final class MaterialReceiptService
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
     * Selisih per baris surat jalan yang sudah dikonfirmasi (§25).
     *
     * Yang dicatat adalah keempat angka yang diminta §25 — dikirim, diterima,
     * selisih, dan apakah masih kurang — bukan satu angka tunggal yang ambigu.
     *
     * @return list<array<string, mixed>>
     */
    public function deliveryVariances(?int $transactionId = null): array
    {
        $builder = $this->db->table('delivery_material_details dmd')
            ->select('dmd.id,
                      dmd.delivery_material_id,
                      dm.code            AS delivery_code,
                      dm.date            AS delivery_date,
                      dmd.transaction_id,
                      dmd.material_id,
                      mp.code            AS material_code,
                      mp.name            AS material_name,
                      dmd.qty            AS shipped_display,
                      dmd.qty_base       AS shipped_base,
                      dmd.qty_received   AS received_base,
                      bu.name            AS base_unit_name')
            ->join('delivery_materials dm', 'dm.id = dmd.delivery_material_id')
            ->join('main_product_details mpd', 'mpd.id = dmd.material_id', 'left')
            ->join('main_products mp', 'mp.id = mpd.main_product_id', 'left')
            ->join('units bu', 'bu.id = dmd.base_unit_id', 'left')
            ->where('dm.status', 'confirm');

        if ($transactionId !== null) {
            $builder = $builder->where('dmd.transaction_id', $transactionId);
        }

        $rows = $builder->orderBy('dmd.id', 'ASC')->get()->getResultArray();

        return array_map(function (array $row): array {
            $shipped  = $row['shipped_base'];
            $received = $this->normalize($row['received_base']);

            // Tanpa satuan kirim, selisihnya tidak dapat dihitung — dan
            // menuliskannya nol akan terbaca sebagai "tidak ada masalah".
            $comparable = $shipped !== null;
            $variance   = $comparable ? bcsub($this->normalize($shipped), $received, self::SCALE) : null;

            return [
                'delivery_material_detail_id' => (int) $row['id'],
                'delivery_code'               => $row['delivery_code'],
                'delivery_date'               => $row['delivery_date'],
                'transaction_id'              => (int) $row['transaction_id'],
                'material_id'                 => (int) $row['material_id'],
                'material_code'               => $row['material_code'],
                'material_name'               => $row['material_name'],
                'base_unit_name'              => $row['base_unit_name'],
                'shipped_display'             => $this->normalize($row['shipped_display']),
                'shipped_base'                => $comparable ? $this->normalize($shipped) : null,
                'received_base'               => $received,
                'variance'                    => $variance,
                'is_short'                    => $variance !== null && bccomp($variance, '0', self::SCALE) > 0,
                'comparable'                  => $comparable,
            ];
        }, $rows);
    }

    /**
     * Sisa kewajiban per baris PO material (§26).
     *
     *     Outstanding = Approved Qty - Total Diterima
     *
     * §23 meminta kekurangan dijepit ke nol: penerimaan berlebih bukan sisa
     * kewajiban, dan menampilkannya sebagai angka negatif hanya membingungkan.
     * Kelebihannya tetap terbaca lewat `received`.
     *
     * Nilai komersial PO TIDAK ikut turun (§27): material yang kurang tetap
     * terutang, jadi PO tetap senilai qty yang disetujui.
     *
     * @return list<array<string, mixed>>
     */
    public function outstandingByOrderLine(?int $transactionId = null): array
    {
        $builder = $this->db->table('material_order_details mod2')
            ->select("mod2.id,
                      mod2.material_order_id,
                      mo.purchase_order_id AS transaction_id,
                      mod2.material_id,
                      mp.code              AS material_code,
                      mp.name              AS material_name,
                      mod2.quantity_ordered AS approved_qty,
                      mod2.unit1            AS approved_unit,
                      mod2.status,
                      -- Satuan yang disetujui vs satuan gudang: keduanya harus
                      -- sama sebelum boleh dikurangkan (§10, §149).
                      au.id                AS approved_unit_id,
                      mp.unit_id           AS warehouse_unit_id,
                      COALESCE((
                          SELECT SUM(dmd.qty_received)
                            FROM delivery_material_details dmd
                            JOIN delivery_materials dm ON dm.id = dmd.delivery_material_id
                           WHERE dmd.material_id = mod2.material_id
                             AND dmd.transaction_id = mo.purchase_order_id
                             AND dm.status = 'confirm'
                      ), 0) AS received_base,
                      bu.name AS base_unit_name")
            ->join('material_orders mo', 'mo.id = mod2.material_order_id')
            ->join('main_product_details mpd', 'mpd.id = mod2.material_id', 'left')
            ->join('main_products mp', 'mp.id = mpd.main_product_id', 'left')
            ->join('units bu', 'bu.id = mp.unit_id', 'left')
            ->join('units au', 'lower(au.name) = lower(mod2.unit1)', 'left')
            ->where('mod2.is_manual', false);

        if ($transactionId !== null) {
            $builder = $builder->where('mo.purchase_order_id', $transactionId);
        }

        $rows = $builder->orderBy('mod2.id', 'ASC')->get()->getResultArray();

        return array_map(function (array $row): array {
            $approved = $this->normalize($row['approved_qty']);
            $received = $this->normalize($row['received_base']);

            // Qty disetujui berada dalam satuan PO (`unit1`), qty diterima dalam
            // satuan gudang. Pada data yang ada keduanya kebetulan sama, tetapi
            // itu kebetulan — bukan jaminan. Mengurangkan dua besaran bersatuan
            // berbeda adalah akar C-01 dan §25; di sini tidak diulang.
            $comparable = $row['approved_unit_id'] !== null
                       && $row['warehouse_unit_id'] !== null
                       && (int) $row['approved_unit_id'] === (int) $row['warehouse_unit_id'];

            $outstanding = null;
            if ($comparable) {
                $outstanding = bcsub($approved, $received, self::SCALE);
                if (bccomp($outstanding, '0', self::SCALE) < 0) {
                    $outstanding = $this->normalize(0);   // §23: dijepit ke nol
                }
            }

            return [
                'material_order_detail_id' => (int) $row['id'],
                'transaction_id'           => (int) $row['transaction_id'],
                'material_id'              => (int) $row['material_id'],
                'material_code'            => $row['material_code'],
                'material_name'            => $row['material_name'],
                'approved_qty'             => $approved,
                'approved_unit'            => $row['approved_unit'],
                'received'                 => $received,
                'base_unit_name'           => $row['base_unit_name'],
                'outstanding'              => $outstanding,
                'comparable'               => $comparable,
                'stored_status'            => $row['status'],
                'derived_status'           => $comparable
                    ? $this->deriveStatus($approved, $received)
                    : 'UNKNOWN_UNIT_MISMATCH',
            ];
        }, $rows);
    }

    /**
     * Hanya baris yang IRC masih berkewajiban memenuhinya (§25, §26).
     *
     * @return list<array<string, mixed>>
     */
    public function openOutstanding(?int $transactionId = null): array
    {
        return array_values(array_filter(
            $this->outstandingByOrderLine($transactionId),
            fn (array $row): bool => $row['outstanding'] !== null
                && bccomp($row['outstanding'], '0', self::SCALE) > 0,
        ));
    }

    /**
     * Status baris PO yang DITURUNKAN dari kenyataan penerimaan (§70, §71).
     *
     * Status yang tersimpan tidak dapat dipercaya: seluruh baris pada data yang
     * ada berbunyi `completed` sementara penerimaannya kurang. Status turunan
     * ini yang dibandingkan dengannya.
     */
    private function deriveStatus(string $approved, string $received): string
    {
        if (bccomp($received, '0', self::SCALE) <= 0) {
            return 'AWAITING_RECEIPT';
        }

        if (bccomp($received, $approved, self::SCALE) >= 0) {
            return 'FULFILLED';
        }

        return 'PARTIALLY_RECEIVED';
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
