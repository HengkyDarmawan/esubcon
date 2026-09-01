<?php

declare(strict_types=1);

namespace App\Services;

use App\DTO\ExcelImportPayload;
use App\DTO\ImportDetailRow;
use App\DTO\ImportHeader;
use App\Enums\ImportMode;
use App\Enums\RecordStatus;
use App\Exceptions\BusinessRuleException;
use App\Repositories\BomRepository;
use App\Repositories\MainBomDetailRepository;
use App\Repositories\MainBomRepository;
use App\Repositories\MainPricelistRepository;
use App\Repositories\MainProductRepository;
use App\Repositories\ProductRepository;
use App\Repositories\SubconRepository;
use CodeIgniter\HTTP\Files\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Psr\Log\LoggerInterface;

final class ExcelImportService extends BaseService
{
    private const DETAIL_COLUMN_START  = 4;
    private const DETAIL_COLUMN_END    = 34;
    private const BALANCE_COLUMN       = 36;
    private const TOTAL_COLUMN         = 35;
    private const QTY_COLUMN           = 2;
    private const PRODUCT_CODE_COLUMN  = 1;
    private const DESCRIPTION_COLUMN   = 3;
    private const MIN_DATA_COLUMNS     = 8;
    private const HEADER_DATE_COLUMN   = 4;
    private const MAIN_BOM_DATE_FORMAT = 'Y-m-d';

    private const ALLOWED_MIME_TYPES = [
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/excel',
    ];

    public function __construct(
        private readonly SubconRepository $subconRepository,
        private readonly MainProductRepository $mainProductRepository,
        private readonly MainBomRepository $mainBomRepository,
        private readonly MainBomDetailRepository $mainBomDetailRepository,
        private readonly ProductRepository $productRepository,
        private readonly BomRepository $bomRepository,
        private readonly MainPricelistRepository $mainPricelistRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($logger);
    }

    /** Validate the uploaded file is a real Excel before any parsing. */
    public function validateUpload(?UploadedFile $file): void
    {
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            throw BusinessRuleException::ruleViolation('Please select a valid Excel file');
        }

        if (! in_array($file->getMimeType(), self::ALLOWED_MIME_TYPES, true)) {
            throw BusinessRuleException::ruleViolation('Only Excel files are allowed');
        }
    }

    /** Load and parse an uploaded Excel file into the canonical import payload. */
    public function parseUpload(UploadedFile $file, ImportMode $mode): ExcelImportPayload
    {
        $spreadsheet = IOFactory::load($file->getTempName());
        $rows        = $spreadsheet->getActiveSheet()->toArray();

        return $this->parseRows($rows, $mode);
    }

    /** Parse a raw 2D row array (mainly for unit tests / reuse). */
    public function parseRows(array $rows, ImportMode $mode): ExcelImportPayload
    {
        $header   = ['code' => '', 'vendor' => '', 'date' => null];
        $details  = [];
        $vendor   = '';
        $message  = null;

        foreach ($rows as $row) {
            if ($this->isEmptyRow($row)) {
                continue;
            }

            if ($this->isHeaderRow($row)) {
                [$code, $vendor] = $this->parseHeaderCodeAndVendor((string) $row[0]);
                $header['code']  = $code;
                $header['vendor'] = $vendor;
                continue;
            }

            if (! $this->isDataRow($row)) {
                continue;
            }

            if ($this->isDateRow($row)) {
                $header['date'] = $this->parseDateRow($row);
                continue;
            }

            $subconKey = str_replace('_', ' ', $vendor);
            $subcon    = $this->resolveSubcon($subconKey, $mode);
            if ($subcon === null) {
                return new ExcelImportPayload(
                    header: ImportHeader::fromArray($header),
                    details: $details,
                    message: sprintf('Subcon %s Not Found', $vendor),
                );
            }

            $details[] = $this->buildDetailRow($row, $subcon, $mode);
        }

        return new ExcelImportPayload(
            header: ImportHeader::fromArray($header),
            details: $details,
            message: $message,
        );
    }

    /** Parse a value as a number, stripping currency symbols and grouping separators. */
    public function parseNumber(mixed $value): float
    {
        if (empty($value)) {
            return 0.0;
        }
        $cleaned = preg_replace('/[^\d.,]/', '', (string) $value) ?? '';
        $cleaned = str_replace(',', '', $cleaned);
        return (float) $cleaned;
    }

    private function isEmptyRow(array $row): bool
    {
        return empty(array_filter($row));
    }

    private function isHeaderRow(array $row): bool
    {
        return strpos((string) ($row[0] ?? ''), 'No :') !== false;
    }

    private function isDataRow(array $row): bool
    {
        return count($row) >= self::MIN_DATA_COLUMNS && ! empty($row[0]);
    }

    private function isDateRow(array $row): bool
    {
        return stripos(trim((string) $row[0]), 'NO.') !== false;
    }

    /** @return array{0: string, 1: string} */
    private function parseHeaderCodeAndVendor(string $headerCell): array
    {
        $code   = explode(' : ', $headerCell)[1] ?? '';
        $vendor = explode('/', $headerCell)[2] ?? '';
        return [$code, $vendor];
    }

    private function parseDateRow(array $row): ?string
    {
        $segment = trim((string) ($row[self::HEADER_DATE_COLUMN] ?? ''));
        $raw     = trim(explode(' : ', $segment)[1] ?? '');
        if ($raw === '') {
            return null;
        }
        static $idMonths = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        static $enMonths = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        $normalized = str_replace($idMonths, $enMonths, $raw);
        $ts = strtotime($normalized);
        return $ts !== false ? date('Y-m-d', $ts) : $raw;
    }

    private function resolveSubcon(string $vendor, ImportMode $mode): ?array
    {
        return match ($mode) {
            ImportMode::MAIN_PRODUCT   => $this->subconRepository->findByCode($vendor),
            ImportMode::SUBCON_PRODUCT => $this->subconRepository->findByName($vendor),
        };
    }

    private function buildDetailRow(array $row, array $subcon, ImportMode $mode): ImportDetailRow
    {
        $productCode = trim((string) $row[self::PRODUCT_CODE_COLUMN]);

        [$product, $boms, $fixMainBomId, $productId, $mainBomStatus, $mainPricelistStatus, $fixMainPricelistDetailId] = match ($mode) {
            ImportMode::MAIN_PRODUCT   => $this->resolveMainProductAndBoms($productCode, (int) $subcon['id']),
            ImportMode::SUBCON_PRODUCT => [...$this->resolveSubconProductAndBoms($productCode), null, null, null],
        };

        return new ImportDetailRow(
            productCode: (string) $row[self::PRODUCT_CODE_COLUMN],
            productName: $product['name'] ?? '',
            productId: $productId,
            fixMainBomId: $fixMainBomId,
            product: $product,
            boms: $boms,
            description: (string) ($row[self::DESCRIPTION_COLUMN] ?? ''),
            balance: $this->parseNumber($row[self::BALANCE_COLUMN] ?? 0),
            qty: $this->parseNumber($row[self::QTY_COLUMN] ?? 0),
            total: $this->parseNumber($row[self::TOTAL_COLUMN] ?? 0),
            detail: $this->buildDetailString($row),
            mainBomStatus: $mainBomStatus,
            mainPricelistStatus: $mainPricelistStatus,
            fixMainPricelistDetailId: $fixMainPricelistDetailId,
        );
    }

    /** Build the 31-segment detail string (columns 4–34) preserving the original wire format. */
    private function buildDetailString(array $row): string
    {
        $segments = [];
        for ($column = self::DETAIL_COLUMN_START; $column <= self::DETAIL_COLUMN_END; $column++) {
            $segments[] = (string) $this->parseNumber($row[$column] ?? 0);
        }
        return implode('--', $segments);
    }

    /** @return array{0: ?array, 1: array, 2: ?int, 3: ?int, 4: ?string, 5: ?string, 6: ?int} */
    private function resolveMainProductAndBoms(string $productCode, int $subconId): array
    {
        $product = $this->mainProductRepository->findByCodeWithDetailForSubcon($productCode, $subconId);
        if ($product === null) {
            return [null, [], null, null, null, null, null];
        }
        $detailId  = isset($product['main_product_detail_id']) ? (int) $product['main_product_detail_id'] : null;
        $productId = (int) $product['id'];

        [$pricelistStatus, $fixPricelistDetailId] = $this->classifyMainPricelist($productId, $subconId);

        $candidates = $this->mainBomRepository->listByMainProductAndSubcon($productId, $subconId);
        if ($candidates === []) {
            return [$product, [], null, $detailId, 'missing', $pricelistStatus, $fixPricelistDetailId];
        }

        $active = array_values(array_filter(
            $candidates,
            static fn (array $r): bool => (int) ($r['status'] ?? 0) === RecordStatus::ACTIVE->value,
        ));
        if ($active === []) {
            return [$product, [], null, $detailId, 'inactive', $pricelistStatus, $fixPricelistDetailId];
        }

        $today = date(self::MAIN_BOM_DATE_FORMAT);
        $valid = array_values(array_filter(
            $active,
            static fn (array $r): bool =>
                (empty($r['date'])         || $r['date']         <= $today) &&
                (empty($r['expired_date']) || $r['expired_date'] >= $today),
        ));
        if ($valid === []) {
            return [$product, [], null, $detailId, 'expired', $pricelistStatus, $fixPricelistDetailId];
        }

        $bom  = $valid[0];
        $boms = $this->mainBomDetailRepository->findComponentsForBomAndSubcon((int) $bom['id'], $subconId);

        return [$product, $boms, (int) $bom['id'], $detailId, 'active', $pricelistStatus, $fixPricelistDetailId];
    }

    /** @return array{0: string, 1: ?int} */
    private function classifyMainPricelist(int $productId, int $subconId): array
    {
        $rows = $this->mainPricelistRepository->listForMainProductAndSubcon($productId, $subconId);
        if ($rows === []) {
            return ['missing', null];
        }

        $active = array_values(array_filter(
            $rows,
            static fn (array $r): bool =>
                (int) ($r['detail_status'] ?? 0) === RecordStatus::ACTIVE->value &&
                (int) ($r['header_status'] ?? 0) === RecordStatus::ACTIVE->value,
        ));
        if ($active === []) {
            return ['inactive', null];
        }

        $today = date(self::MAIN_BOM_DATE_FORMAT);
        $valid = array_values(array_filter(
            $active,
            static fn (array $r): bool =>
                (empty($r['start_date']) || $r['start_date'] <= $today) &&
                (empty($r['end_date'])   || $r['end_date']   >= $today),
        ));
        if ($valid === []) {
            return ['expired', null];
        }

        return ['active', (int) $valid[0]['detail_id']];
    }

    /** @return array{0: ?array, 1: array, 2: ?int, 3: ?int} */
    private function resolveSubconProductAndBoms(string $productCode): array
    {
        $product = $this->productRepository->findByCodeWithUnit($productCode);
        if ($product === null) {
            return [null, [], null, null];
        }

        $boms = $this->bomRepository->findComponentsForProduct((int) $product['id']);

        return [
            $product,
            $boms,
            null,
            isset($product['id']) ? (int) $product['id'] : null,
        ];
    }
}
