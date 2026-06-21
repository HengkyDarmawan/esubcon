-- ============================================================
-- Script: Hapus semua data menu Transaction, Delivery,
--         Schedule, Main Product, Main Pricelist, Main BOM
-- Database: db_subcont (PostgreSQL)
--
-- PERINGATAN: Tindakan ini tidak dapat dibatalkan!
-- Pastikan sudah backup database sebelum menjalankan script ini.
-- ============================================================

BEGIN;

-- 1. Tabel child yang referensi ke transactions & delivery
--    (harus di-truncate lebih dulu agar tidak ada FK violation)
TRUNCATE TABLE ng_checkups           RESTART IDENTITY CASCADE;
TRUNCATE TABLE checkups              RESTART IDENTITY CASCADE;

TRUNCATE TABLE retur_details         RESTART IDENTITY CASCADE;
TRUNCATE TABLE returs                RESTART IDENTITY CASCADE;

TRUNCATE TABLE material_receipt_details RESTART IDENTITY CASCADE;
TRUNCATE TABLE material_receipts        RESTART IDENTITY CASCADE;
TRUNCATE TABLE material_order_details   RESTART IDENTITY CASCADE;
TRUNCATE TABLE material_orders          RESTART IDENTITY CASCADE;

TRUNCATE TABLE stock_reservations    RESTART IDENTITY CASCADE;

-- 2. Delivery produk & delivery material (beserta detail-nya)
TRUNCATE TABLE delivery_product_details RESTART IDENTITY CASCADE;
TRUNCATE TABLE delivery_products        RESTART IDENTITY CASCADE;

TRUNCATE TABLE delivery_material_details RESTART IDENTITY CASCADE;
TRUNCATE TABLE delivery_materials        RESTART IDENTITY CASCADE;

-- 3. Transaction material & product (detail transaksi)
TRUNCATE TABLE material_transactions RESTART IDENTITY CASCADE;
TRUNCATE TABLE product_transactions  RESTART IDENTITY CASCADE;

-- 4. Transaction (menu Transaction & Schedule)
--    transaction_details adalah data Schedule
TRUNCATE TABLE transaction_details   RESTART IDENTITY CASCADE;
TRUNCATE TABLE transactions          RESTART IDENTITY CASCADE;

-- 5. Main BOM (beserta detail)
TRUNCATE TABLE main_bom_details      RESTART IDENTITY CASCADE;
TRUNCATE TABLE main_boms             RESTART IDENTITY CASCADE;

-- 6. Main Pricelist (beserta detail & service)
TRUNCATE TABLE main_pricelist_service_details RESTART IDENTITY CASCADE;
TRUNCATE TABLE main_pricelist_services        RESTART IDENTITY CASCADE;
TRUNCATE TABLE main_pricelist_details         RESTART IDENTITY CASCADE;
TRUNCATE TABLE main_pricelists                RESTART IDENTITY CASCADE;

-- 7. Main Product (beserta detail stok per subcon)
TRUNCATE TABLE main_product_details  RESTART IDENTITY CASCADE;
TRUNCATE TABLE main_products         RESTART IDENTITY CASCADE;

COMMIT;

-- Verifikasi (opsional — jalankan query ini setelah COMMIT)
SELECT 'transactions'            AS tabel, COUNT(*) AS jumlah FROM transactions
UNION ALL
SELECT 'transaction_details',              COUNT(*) FROM transaction_details
UNION ALL
SELECT 'material_transactions',            COUNT(*) FROM material_transactions
UNION ALL
SELECT 'product_transactions',             COUNT(*) FROM product_transactions
UNION ALL
SELECT 'delivery_products',                COUNT(*) FROM delivery_products
UNION ALL
SELECT 'delivery_product_details',         COUNT(*) FROM delivery_product_details
UNION ALL
SELECT 'delivery_materials',               COUNT(*) FROM delivery_materials
UNION ALL
SELECT 'delivery_material_details',        COUNT(*) FROM delivery_material_details
UNION ALL
SELECT 'main_products',                    COUNT(*) FROM main_products
UNION ALL
SELECT 'main_product_details',             COUNT(*) FROM main_product_details
UNION ALL
SELECT 'main_pricelists',                  COUNT(*) FROM main_pricelists
UNION ALL
SELECT 'main_pricelist_details',           COUNT(*) FROM main_pricelist_details
UNION ALL
SELECT 'main_pricelist_services',          COUNT(*) FROM main_pricelist_services
UNION ALL
SELECT 'main_pricelist_service_details',   COUNT(*) FROM main_pricelist_service_details
UNION ALL
SELECT 'main_boms',                        COUNT(*) FROM main_boms
UNION ALL
SELECT 'main_bom_details',                 COUNT(*) FROM main_bom_details
UNION ALL
SELECT 'stock_reservations',               COUNT(*) FROM stock_reservations
UNION ALL
SELECT 'returs',                           COUNT(*) FROM returs
UNION ALL
SELECT 'retur_details',                    COUNT(*) FROM retur_details
UNION ALL
SELECT 'checkups',                         COUNT(*) FROM checkups
UNION ALL
SELECT 'ng_checkups',                      COUNT(*) FROM ng_checkups
UNION ALL
SELECT 'material_orders',                  COUNT(*) FROM material_orders
UNION ALL
SELECT 'material_order_details',           COUNT(*) FROM material_order_details
UNION ALL
SELECT 'material_receipts',                COUNT(*) FROM material_receipts
UNION ALL
SELECT 'material_receipt_details',         COUNT(*) FROM material_receipt_details
ORDER BY tabel;
