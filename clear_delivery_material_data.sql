-- ============================================================
-- Script: Hapus semua data Delivery Material
-- Database: db_subcont (PostgreSQL)
--
-- PERINGATAN: Tindakan ini tidak dapat dibatalkan!
-- Pastikan sudah backup database sebelum menjalankan script ini.
-- ============================================================

BEGIN;

TRUNCATE TABLE delivery_material_details RESTART IDENTITY CASCADE;
TRUNCATE TABLE delivery_materials        RESTART IDENTITY CASCADE;

COMMIT;

-- Verifikasi (opsional — jalankan query ini setelah COMMIT)
SELECT 'delivery_materials'         AS tabel, COUNT(*) AS jumlah FROM delivery_materials
UNION ALL
SELECT 'delivery_material_details',             COUNT(*) FROM delivery_material_details;
