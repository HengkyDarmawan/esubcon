<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\BomModel;
use App\Models\DeliveryProductDetailModel;
use App\Models\DeliveryProductModel;
use App\Models\MainBomDetailModel;
use App\Models\MainBomModel;
use App\Models\MainPricelistDetailModel;
use App\Models\MainProductDetailModel;
use App\Models\MainProductModel;
use App\Models\MaterialModel;
use App\Models\MaterialOrderDetailModel;
use App\Models\MaterialOrderModel;
use App\Models\MaterialTransactionModel;
use App\Models\PricelistModel;
use App\Models\ProductModel;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use App\Models\ProductTransactionModel;
use App\Models\SecondProductModel;
use App\Models\StockReservationModel;
use App\Models\SubconModel;
use App\Models\TransactionDetail;
use App\Models\Transactions;
use App\Models\UnitConversionModel;
use App\Models\UnitModel;
use App\Repositories\BomRepository;
use App\Repositories\DeliveryProductDetailRepository;
use App\Repositories\DeliveryProductRepository;
use App\Repositories\MainBomDetailRepository;
use App\Repositories\MainBomRepository;
use App\Repositories\MainPricelistRepository;
use App\Repositories\MainProductDetailRepository;
use App\Repositories\MainProductRepository;
use App\Repositories\MaterialOrderDetailRepository;
use App\Repositories\MaterialOrderRepository;
use App\Repositories\MaterialRepository;
use App\Repositories\MaterialTransactionRepository;
use App\Repositories\PricelistRepository;
use App\Repositories\ProductRepository;
use App\Repositories\PurchaseOrderRepository;
use App\Repositories\ProductTransactionRepository;
use App\Repositories\SecondProductRepository;
use App\Repositories\StockReservationRepository;
use App\Repositories\SubconRepository;
use App\Repositories\TransactionDetailRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\UnitConversionRepository;
use App\Repositories\UnitRepository;
use App\Services\DeliveryQueryService;
use App\Services\ExcelImportService;
use App\Services\ExcelTemplateService;
use App\Services\ExpiryCheckService;
use App\Services\DeliveryMaterialPoGrPdfService;
use App\Services\CompanyScopeService;
use App\Services\DeliveryMaterialSjPdfService;
use App\Services\DocumentCodeService;
use App\Services\InventoryAvailabilityService;
use App\Services\AuditService;
use App\Services\BomRevisionService;
use App\Services\BulkUpdateService;
use App\Services\DocumentReferenceService;
use App\Services\DocumentPdfService;
use App\Services\DocumentFinalityService;
use App\Services\ScheduleLifecycleService;
use App\Services\ScheduleRevisionService;
use App\Services\QualityControlService;
use App\Services\InventoryService;
use App\Services\MaterialReceiptService;
use App\Services\FgAvailabilityService;
use App\Services\FgReceiptService;
use App\Services\MaterialIssueService;
use App\Services\MaterialRequestService;
use App\Services\PricingService;
use App\Services\CheckupStageService;
use App\Services\EmployeeAccountService;
use App\Services\QcStageAssignmentService;
use App\Services\QualityWorkflowService;
use App\Services\ReturService;
use App\Services\ReturSjPdfService;
use App\Services\ReturGrPdfService;
use App\Services\DeliveryProductPoGrPdfService;
use App\Services\DeliveryProductSjPdfService;
use App\Services\PoFgPdfService;
use App\Services\PoMaterialPdfService;
use App\Services\SjMoPdfService;
use App\Services\StockAllocationService;
use App\Services\TransactionMaterialService;
use App\Services\TransactionService;
use App\Services\UnitConversionService;
use App\Models\TransactionServiceModel;
use App\Repositories\TransactionServiceRepository;
use Psr\Log\LoggerInterface;

/**
 * Lazy factory wiring Repositories + Services without modifying framework config.
 * Each getter memoizes its instance for the request lifecycle.
 */
final class ServiceFactory
{
    private static array $cache = [];
    private static ?LoggerInterface $logger = null;

    public static function reset(): void
    {
        self::$cache = [];
    }

    public static function transactionService(): TransactionService
    {
        return self::memo(TransactionService::class, fn (): TransactionService => new TransactionService(
            self::transactionRepository(),
            self::transactionDetailRepository(),
            self::productTransactionRepository(),
            self::materialTransactionRepository(),
            self::materialOrderRepository(),
            self::materialOrderDetailRepository(),
            self::subconRepository(),
            self::pricelistRepository(),
            self::productRepository(),
            self::mainProductDetailRepository(),
            self::materialRepository(),
            self::stockAllocationService(),
            self::unitConversionService(),
            self::excelImportService(),
            self::purchaseOrderRepository(),
            self::stockReservationRepository(),
            self::deliveryProductDetailRepository(),
            self::logger(),
        ));
    }

    public static function transactionMaterialService(): TransactionMaterialService
    {
        return self::memo(TransactionMaterialService::class, fn (): TransactionMaterialService => new TransactionMaterialService(
            self::transactionRepository(),
            self::transactionDetailRepository(),
            self::productTransactionRepository(),
            self::materialTransactionRepository(),
            self::materialOrderRepository(),
            self::materialOrderDetailRepository(),
            self::subconRepository(),
            self::pricelistRepository(),
            self::productRepository(),
            self::mainProductDetailRepository(),
            self::materialRepository(),
            self::stockAllocationService(),
            self::unitConversionService(),
            self::excelImportService(),
            self::purchaseOrderRepository(),
            self::stockReservationRepository(),
            self::deliveryProductDetailRepository(),
            self::logger(),
        ));
    }

    public static function purchaseOrderRepository(): PurchaseOrderRepository
    {
        return self::memo(PurchaseOrderRepository::class, fn (): PurchaseOrderRepository => new PurchaseOrderRepository(new PurchaseOrder(), new PurchaseOrderDetail(), self::logger()));
    }

    public static function deliveryQueryService(): DeliveryQueryService
    {
        return self::memo(DeliveryQueryService::class, fn (): DeliveryQueryService => new DeliveryQueryService(
            self::deliveryProductRepository(),
            self::deliveryProductDetailRepository(),
            self::secondProductRepository(),
            self::productRepository(),
            self::unitRepository(),
            self::subconRepository(),
            self::transactionRepository(),
            self::logger(),
        ));
    }

    public static function excelImportService(): ExcelImportService
    {
        return self::memo(ExcelImportService::class, fn (): ExcelImportService => new ExcelImportService(
            self::subconRepository(),
            self::mainProductRepository(),
            self::mainBomRepository(),
            self::mainBomDetailRepository(),
            self::productRepository(),
            self::bomRepository(),
            self::mainPricelistRepository(),
            self::logger(),
        ));
    }

    public static function mainPricelistRepository(): MainPricelistRepository
    {
        return self::memo(MainPricelistRepository::class, fn (): MainPricelistRepository => new MainPricelistRepository(new MainPricelistDetailModel(), self::logger()));
    }

    public static function poFgPdfService(): PoFgPdfService
    {
        return self::memo(PoFgPdfService::class, fn (): PoFgPdfService => new PoFgPdfService(
            new Transactions(),
            new MaterialOrderModel(),
            new SubconModel(),
            self::logger(),
        ));
    }

    public static function poMaterialPdfService(): PoMaterialPdfService
    {
        return self::memo(PoMaterialPdfService::class, fn (): PoMaterialPdfService => new PoMaterialPdfService(
            new Transactions(),
            new MaterialOrderModel(),
            new SubconModel(),
            self::logger(),
        ));
    }

    public static function sjMoPdfService(): SjMoPdfService
    {
        return self::memo(SjMoPdfService::class, fn (): SjMoPdfService => new SjMoPdfService(
            new Transactions(),
            new MaterialOrderModel(),
            new SubconModel(),
            self::logger(),
        ));
    }

    public static function deliveryProductSjPdfService(): DeliveryProductSjPdfService
    {
        return self::memo(DeliveryProductSjPdfService::class, fn (): DeliveryProductSjPdfService => new DeliveryProductSjPdfService(
            new \App\Models\DeliveryProductModel(),
            new Transactions(),
            new SubconModel(),
            self::logger(),
        ));
    }

    /**
     * Surat jalan retur (§37, §67).
     */
    public static function returSjPdfService(): ReturSjPdfService
    {
        return self::memo(ReturSjPdfService::class, fn (): ReturSjPdfService => new ReturSjPdfService(
            new SubconModel(),
            self::logger(),
        ));
    }

    /**
     * Bukti terima barang retur / GR-PO (§37, §67).
     */
    public static function returGrPdfService(): ReturGrPdfService
    {
        return self::memo(ReturGrPdfService::class, fn (): ReturGrPdfService => new ReturGrPdfService(
            new SubconModel(),
            self::logger(),
        ));
    }

    public static function deliveryProductPoGrPdfService(): DeliveryProductPoGrPdfService
    {
        return self::memo(DeliveryProductPoGrPdfService::class, fn (): DeliveryProductPoGrPdfService => new DeliveryProductPoGrPdfService(
            new \App\Models\DeliveryProductModel(),
            new Transactions(),
            new SubconModel(),
            self::logger(),
        ));
    }

    public static function deliveryMaterialSjPdfService(): DeliveryMaterialSjPdfService
    {
        return self::memo(DeliveryMaterialSjPdfService::class, fn (): DeliveryMaterialSjPdfService => new DeliveryMaterialSjPdfService(
            new \App\Models\DeliveryMaterialModel(),
            new Transactions(),
            new SubconModel(),
            self::logger(),
        ));
    }

    public static function deliveryMaterialPoGrPdfService(): DeliveryMaterialPoGrPdfService
    {
        return self::memo(DeliveryMaterialPoGrPdfService::class, fn (): DeliveryMaterialPoGrPdfService => new DeliveryMaterialPoGrPdfService(
            new \App\Models\DeliveryMaterialModel(),
            new Transactions(),
            new SubconModel(),
            self::logger(),
        ));
    }

    public static function expiryCheckService(): ExpiryCheckService
    {
        return self::memo(ExpiryCheckService::class, fn (): ExpiryCheckService => new ExpiryCheckService(self::logger()));
    }

    public static function excelTemplateService(): ExcelTemplateService
    {
        return self::memo(ExcelTemplateService::class, fn (): ExcelTemplateService => new ExcelTemplateService(self::logger()));
    }

    public static function unitConversionService(): UnitConversionService
    {
        return self::memo(UnitConversionService::class, fn (): UnitConversionService => new UnitConversionService(
            self::unitRepository(),
            self::unitConversionRepository(),
            self::logger(),
        ));
    }

    public static function stockAllocationService(): StockAllocationService
    {
        return self::memo(StockAllocationService::class, fn (): StockAllocationService => new StockAllocationService(self::logger()));
    }

    // ---------- Repositories ----------

    public static function transactionRepository(): TransactionRepository
    {
        return self::memo(TransactionRepository::class, fn (): TransactionRepository => new TransactionRepository(new Transactions(), self::logger()));
    }

    public static function transactionDetailRepository(): TransactionDetailRepository
    {
        return self::memo(TransactionDetailRepository::class, fn (): TransactionDetailRepository => new TransactionDetailRepository(new TransactionDetail(), self::logger()));
    }

    public static function productTransactionRepository(): ProductTransactionRepository
    {
        return self::memo(ProductTransactionRepository::class, fn (): ProductTransactionRepository => new ProductTransactionRepository(new ProductTransactionModel(), self::logger()));
    }

    public static function materialTransactionRepository(): MaterialTransactionRepository
    {
        return self::memo(MaterialTransactionRepository::class, fn (): MaterialTransactionRepository => new MaterialTransactionRepository(new MaterialTransactionModel(), self::logger()));
    }

    public static function materialOrderRepository(): MaterialOrderRepository
    {
        return self::memo(MaterialOrderRepository::class, fn (): MaterialOrderRepository => new MaterialOrderRepository(new MaterialOrderModel(), self::logger()));
    }

    public static function materialOrderDetailRepository(): MaterialOrderDetailRepository
    {
        return self::memo(MaterialOrderDetailRepository::class, fn (): MaterialOrderDetailRepository => new MaterialOrderDetailRepository(new MaterialOrderDetailModel(), self::logger()));
    }

    public static function stockReservationRepository(): StockReservationRepository
    {
        return self::memo(StockReservationRepository::class, fn (): StockReservationRepository => new StockReservationRepository(new StockReservationModel(), self::logger()));
    }

    public static function subconRepository(): SubconRepository
    {
        return self::memo(SubconRepository::class, fn (): SubconRepository => new SubconRepository(new SubconModel(), self::logger()));
    }

    public static function pricelistRepository(): PricelistRepository
    {
        return self::memo(PricelistRepository::class, fn (): PricelistRepository => new PricelistRepository(new PricelistModel(), self::logger()));
    }

    public static function productRepository(): ProductRepository
    {
        return self::memo(ProductRepository::class, fn (): ProductRepository => new ProductRepository(new ProductModel(), self::logger()));
    }

    public static function mainProductRepository(): MainProductRepository
    {
        return self::memo(MainProductRepository::class, fn (): MainProductRepository => new MainProductRepository(new MainProductModel(), self::logger()));
    }

    public static function mainProductDetailRepository(): MainProductDetailRepository
    {
        return self::memo(MainProductDetailRepository::class, fn (): MainProductDetailRepository => new MainProductDetailRepository(new MainProductDetailModel(), self::logger()));
    }

    public static function mainBomRepository(): MainBomRepository
    {
        return self::memo(MainBomRepository::class, fn (): MainBomRepository => new MainBomRepository(new MainBomModel(), self::logger()));
    }

    public static function mainBomDetailRepository(): MainBomDetailRepository
    {
        return self::memo(MainBomDetailRepository::class, fn (): MainBomDetailRepository => new MainBomDetailRepository(new MainBomDetailModel(), self::logger()));
    }

    public static function bomRepository(): BomRepository
    {
        return self::memo(BomRepository::class, fn (): BomRepository => new BomRepository(new BomModel(), self::logger()));
    }

    public static function materialRepository(): MaterialRepository
    {
        return self::memo(MaterialRepository::class, fn (): MaterialRepository => new MaterialRepository(new MaterialModel(), self::logger()));
    }

    public static function deliveryProductRepository(): DeliveryProductRepository
    {
        return self::memo(DeliveryProductRepository::class, fn (): DeliveryProductRepository => new DeliveryProductRepository(new DeliveryProductModel(), self::logger()));
    }

    public static function deliveryProductDetailRepository(): DeliveryProductDetailRepository
    {
        return self::memo(DeliveryProductDetailRepository::class, fn (): DeliveryProductDetailRepository => new DeliveryProductDetailRepository(new DeliveryProductDetailModel(), self::logger()));
    }

    public static function secondProductRepository(): SecondProductRepository
    {
        return self::memo(SecondProductRepository::class, fn (): SecondProductRepository => new SecondProductRepository(new SecondProductModel(), self::logger()));
    }

    public static function unitRepository(): UnitRepository
    {
        return self::memo(UnitRepository::class, fn (): UnitRepository => new UnitRepository(new UnitModel(), self::logger()));
    }

    public static function unitConversionRepository(): UnitConversionRepository
    {
        return self::memo(UnitConversionRepository::class, fn (): UnitConversionRepository => new UnitConversionRepository(new UnitConversionModel(), self::logger()));
    }

    public static function transactionServiceRepository(): TransactionServiceRepository
    {
        return self::memo(TransactionServiceRepository::class, fn (): TransactionServiceRepository => new TransactionServiceRepository(
            new TransactionServiceModel(),
            self::logger(),
        ));
    }

    private static function logger(): LoggerInterface
    {
        return self::$logger ??= service('logger');
    }

    /**
     * Penentu scope subcon untuk pengguna yang sedang login (§4, §5).
     *
     * Dibagikan lewat memo supaya scope hanya di-resolve sekali per request.
     */
    public static function companyScopeService(): CompanyScopeService
    {
        return self::memo(CompanyScopeService::class, fn (): CompanyScopeService => new CompanyScopeService(
            self::logger(),
        ));
    }

    /**
     * Versi BOM & snapshot kebutuhan schedule (§15, §16, §68).
     */
    public static function bomRevisionService(): BomRevisionService
    {
        return self::memo(
            BomRevisionService::class,
            fn (): BomRevisionService => new BomRevisionService(self::logger()),
        );
    }

    /**
     * Jejak audit dengan nilai sebelum dan sesudah (§69).
     */
    public static function auditService(): AuditService
    {
        return self::memo(AuditService::class, fn (): AuditService => new AuditService(self::logger()));
    }

    /**
     * Penjaga dokumen final (§66, §73).
     */
    public static function documentFinalityService(): DocumentFinalityService
    {
        return self::memo(
            DocumentFinalityService::class,
            fn (): DocumentFinalityService => new DocumentFinalityService(self::logger()),
        );
    }

    /**
     * Sidik jari PDF final (§67, §124).
     */
    public static function documentPdfService(): DocumentPdfService
    {
        return self::memo(
            DocumentPdfService::class,
            fn (): DocumentPdfService => new DocumentPdfService(self::logger()),
        );
    }

    /**
     * Penelusuran dokumen ke hulu dan hilir (§63–§65).
     */
    public static function documentReferenceService(): DocumentReferenceService
    {
        return self::memo(
            DocumentReferenceService::class,
            fn (): DocumentReferenceService => new DocumentReferenceService(self::logger()),
        );
    }

    /**
     * Daur hidup schedule, diturunkan dari kejadian (§19, §70).
     */
    public static function scheduleLifecycleService(): ScheduleLifecycleService
    {
        return self::memo(
            ScheduleLifecycleService::class,
            fn (): ScheduleLifecycleService => new ScheduleLifecycleService(self::logger()),
        );
    }

    /**
     * Alur QC per subcon dan aritmetika tahapannya (§45, §48, §102).
     */
    public static function qualityControlService(): QualityControlService
    {
        return self::memo(
            QualityControlService::class,
            fn (): QualityControlService => new QualityControlService(self::logger()),
        );
    }

    /**
     * Pemisahan On Hand / Reserved / Available / Incoming (§22–§24).
     */
    public static function inventoryAvailabilityService(): InventoryAvailabilityService
    {
        return self::memo(
            InventoryAvailabilityService::class,
            fn (): InventoryAvailabilityService => new InventoryAvailabilityService(self::logger()),
        );
    }

    /**
     * Koreksi schedule yang sudah dilepas, dengan versi lamanya dibekukan
     * (§19, §68, §90).
     */
    public static function scheduleRevisionService(): ScheduleRevisionService
    {
        return self::memo(
            ScheduleRevisionService::class,
            fn (): ScheduleRevisionService => new ScheduleRevisionService(self::logger()),
        );
    }

    /**
     * Barang jadi yang belum dijanjikan ke schedule mana pun (§52, §53).
     */
    public static function fgAvailabilityService(): FgAvailabilityService
    {
        return self::memo(
            FgAvailabilityService::class,
            fn (): FgAvailabilityService => new FgAvailabilityService(self::logger()),
        );
    }

    /**
     * Penerimaan FG oleh IRC: diterima baik vs ditolak (§56–§58).
     */
    public static function fgReceiptService(): FgReceiptService
    {
        return self::memo(
            FgReceiptService::class,
            fn (): FgReceiptService => new FgReceiptService(self::logger()),
        );
    }

    /**
     * Menyusun alur QC per subcon, sebagai revisi (§45, §68, §90).
     */
    public static function qualityWorkflowService(): QualityWorkflowService
    {
        return self::memo(
            QualityWorkflowService::class,
            fn (): QualityWorkflowService => new QualityWorkflowService(self::logger()),
        );
    }

    /**
     * Menerbitkan dan mencabut akun login seorang karyawan (§4, §5).
     */
    public static function employeeAccountService(): EmployeeAccountService
    {
        return self::memo(
            EmployeeAccountService::class,
            fn (): EmployeeAccountService => new EmployeeAccountService(self::logger()),
        );
    }

    /**
     * Siapa boleh menjalankan tahap QC yang mana (§4, §45).
     */
    public static function qcStageAssignmentService(): QcStageAssignmentService
    {
        return self::memo(
            QcStageAssignmentService::class,
            fn (): QcStageAssignmentService => new QcStageAssignmentService(self::logger()),
        );
    }

    /**
     * Ubah-massal master data (§5, §69).
     *
     * Menerima `CompanyScopeService` dan `AuditService` lewat konstruktor,
     * bukan mengambilnya sendiri, supaya scope yang dipakai sama persis dengan
     * yang dipakai controller pada request yang sama.
     */
    public static function bulkUpdateService(): BulkUpdateService
    {
        return self::memo(BulkUpdateService::class, fn (): BulkUpdateService => new BulkUpdateService(
            self::logger(),
            self::companyScopeService(),
            self::auditService(),
        ));
    }

    /**
     * Konfirmasi tahap QC, apa pun jumlah tahap pada alurnya (§45, §49, §51).
     */
    public static function checkupStageService(): CheckupStageService
    {
        return self::memo(
            CheckupStageService::class,
            fn (): CheckupStageService => new CheckupStageService(self::logger()),
        );
    }

    /**
     * Retur dua arah, lintas transaksi (§34, §35, §37, §58, §64).
     */
    public static function returService(): ReturService
    {
        return self::memo(
            ReturService::class,
            fn (): ReturService => new ReturService(self::logger()),
        );
    }

    /**
     * Pengeluaran & pengembalian material produksi (§42–§44).
     */
    public static function materialIssueService(): MaterialIssueService
    {
        return self::memo(
            MaterialIssueService::class,
            fn (): MaterialIssueService => new MaterialIssueService(self::logger()),
        );
    }

    /**
     * Permintaan material dari subcon, termasuk aturan MOQ (§28–§33).
     */
    public static function materialRequestService(): MaterialRequestService
    {
        return self::memo(
            MaterialRequestService::class,
            fn (): MaterialRequestService => new MaterialRequestService(self::logger()),
        );
    }

    /**
     * Selisih & sisa kewajiban penerimaan material (§25, §26).
     */
    public static function materialReceiptService(): MaterialReceiptService
    {
        return self::memo(MaterialReceiptService::class, fn (): MaterialReceiptService => new MaterialReceiptService(
            self::logger(),
        ));
    }

    /**
     * Satu-satunya tempat stok berubah (§59, §72, §123).
     */
    public static function inventoryService(): InventoryService
    {
        return self::memo(InventoryService::class, fn (): InventoryService => new InventoryService(
            self::logger(),
        ));
    }

    /**
     * Satu-satunya tempat nilai komersial dihitung (§12, §82).
     */
    public static function pricingService(): PricingService
    {
        return self::memo(PricingService::class, fn (): PricingService => new PricingService(
            self::unitConversionService(),
            self::logger(),
        ));
    }

    /**
     * Satu-satunya penghasil nomor dokumen (§62, §72).
     *
     * Dibagikan lewat memo supaya seluruh pemanggil dalam satu request memakai
     * instance dan koneksi yang sama.
     */
    public static function documentCodeService(): DocumentCodeService
    {
        return self::memo(DocumentCodeService::class, fn (): DocumentCodeService => new DocumentCodeService(
            self::logger(),
        ));
    }

    /**
     * @template T
     * @param class-string<T> $key
     * @param callable(): T $factory
     * @return T
     */
    private static function memo(string $key, callable $factory): mixed
    {
        return self::$cache[$key] ??= $factory();
    }
}
