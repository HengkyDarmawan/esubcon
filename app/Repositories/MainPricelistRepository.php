<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\RecordStatus;
use App\Models\MainPricelistDetailModel;
use Psr\Log\LoggerInterface;

final class MainPricelistRepository extends BaseRepository
{
    public function __construct(MainPricelistDetailModel $model, LoggerInterface $logger)
    {
        parent::__construct($model, $logger);
    }

    protected function entityName(): string
    {
        return 'MainPricelist';
    }

    /** Return joined detail+header rows for FG+subcon, ordered by header end_date ASC. */
    public function listForMainProductAndSubcon(int $mainProductId, int $subconId): array
    {
        return (array) $this->safeCall(
            operation: 'listForMainProductAndSubcon',
            callback: fn () => $this->model
                // `pricing_unit_id` ikut dibawa (§11): tanpa satuannya, pemanggil
                // hanya tahu ANGKANYA — dan Rp50.000 tanpa satuan tidak dapat
                // dipakai menghitung apa pun.
                ->select('main_pricelist_details.id AS detail_id,
                          main_pricelist_details.status AS detail_status,
                          main_pricelist_details.total_price,
                          main_pricelist_details.pricing_unit_id,
                          main_pricelists.id AS header_id,
                          main_pricelists.status AS header_status,
                          main_pricelists.subcon_id,
                          main_pricelists.number AS pricelist_number,
                          main_pricelists.start_date,
                          main_pricelists.end_date')
                ->join('main_pricelists', 'main_pricelists.id = main_pricelist_details.main_pricelist_id', 'inner')
                ->where('main_pricelist_details.main_product_id', $mainProductId)
                ->where('main_pricelists.subcon_id', $subconId)
                ->orderBy('main_pricelists.end_date', 'ASC')
                ->findAll(),
            context: ['main_product_id' => $mainProductId, 'subcon_id' => $subconId],
        );
    }

    /**
     * Harga yang BERLAKU hari ini untuk satu produk pada satu perusahaan, atau
     * `null` bila belum ada (AUDIT_AND_REFACTOR.md §11, §14).
     *
     * ---------------------------------------------------------------------
     * "BERLAKU" ADA TIGA SYARAT, DAN KETIGANYA DIPERLUKAN
     *
     *   1. baris detailnya aktif;
     *   2. header pricelistnya aktif — detail aktif pada header yang sudah
     *      dinonaktifkan bukan kesepakatan yang berlaku;
     *   3. hari ini berada dalam rentang tanggalnya.
     *
     * Tanggal yang KOSONG diperlakukan sebagai terbuka. Itu bukan kelonggaran:
     * "berlaku sampai dibatalkan" adalah bentuk kesepakatan yang paling biasa,
     * dan `end_date` memang nullable. Menyaringnya dengan perbandingan SQL
     * (`end_date >= today`) justru membuang seluruhnya, karena perbandingan
     * dengan NULL menghasilkan NULL — bukan true. Kekeliruan persis itu baru
     * ditemukan pada `PricelistRepository::findActiveForMaterial()` dan membuat
     * 18 dari 18 pricelist material tidak pernah ketemu.
     *
     * Aturannya karena itu disaring di PHP, sama seperti
     * `ExcelImportService::classifyMainPricelist()` yang sudah lebih dulu
     * melakukannya dengan benar.
     * ---------------------------------------------------------------------
     *
     * Bila ada lebih dari satu yang berlaku, yang TERBARU menang — kesepakatan
     * yang lebih baru menggantikan yang lama.
     *
     * @return array<string, mixed>|null
     */
    public function findActiveForMainProductAndSubcon(int $mainProductId, int $subconId): ?array
    {
        $today = date('Y-m-d');

        $valid = array_values(array_filter(
            $this->listForMainProductAndSubcon($mainProductId, $subconId),
            static fn (array $r): bool =>
                (int) ($r['detail_status'] ?? 0) === RecordStatus::ACTIVE->value
                && (int) ($r['header_status'] ?? 0) === RecordStatus::ACTIVE->value
                && (empty($r['start_date']) || $r['start_date'] <= $today)
                && (empty($r['end_date']) || $r['end_date'] >= $today),
        ));

        if ($valid === []) {
            return null;
        }

        usort(
            $valid,
            static fn (array $a, array $b): int => [$b['start_date'] ?? '', (int) $b['detail_id']]
                <=> [$a['start_date'] ?? '', (int) $a['detail_id']],
        );

        return $valid[0];
    }
}
