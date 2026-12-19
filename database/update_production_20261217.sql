-- =====================================================================
-- UPDATE PRODUCTION — 17 Desember 2026
-- Target: MariaDB 10.4.24 (database db_semen_app)
--
-- Gabungan migrasi:
--   09_rekening_perusahaan.sql  -> rekening bank di Master Perusahaan
--   10_penjualan_transfer.sql   -> jenis bayar "transfer" + rekening tujuan
--   11_approval_diskon_ppn.sql  -> approval, diskon per item, PPN,
--                                  No. PO pelanggan, biaya lain-lain
--
-- Syarat: production sudah menjalankan schema.sql s.d.
-- 08_transfer_antar_pt.sql (tabel `companies` sudah ada).
--
-- Aman dijalankan ulang: kolom yang sudah ada dilewati (IF NOT EXISTS),
-- hak akses memakai ON DUPLICATE KEY UPDATE.
--
-- WAJIB: backup database production sebelum menjalankan file ini, mis.
--   mysqldump -u root -p db_semen_app > backup_sebelum_update.sql
-- =====================================================================

USE `db_semen_app`;

-- ---------------------------------------------------------------------
-- 1. companies: rekening bank perusahaan
-- ---------------------------------------------------------------------
ALTER TABLE `companies`
  ADD COLUMN IF NOT EXISTS `nama_bank` VARCHAR(100) DEFAULT NULL AFTER `npwp`,
  ADD COLUMN IF NOT EXISTS `no_rekening` VARCHAR(50) DEFAULT NULL AFTER `nama_bank`,
  ADD COLUMN IF NOT EXISTS `nama_pemilik_rekening` VARCHAR(150) DEFAULT NULL COMMENT 'atas nama rekening' AFTER `no_rekening`;

-- ---------------------------------------------------------------------
-- 2. sales_orders: jenis bayar transfer, rekening tujuan, PO pelanggan,
--    PPN, biaya lain-lain, approval
-- ---------------------------------------------------------------------
ALTER TABLE `sales_orders`
  MODIFY `jenis_bayar` ENUM('tunai','transfer','kredit') NOT NULL DEFAULT 'tunai',
  ADD COLUMN IF NOT EXISTS `no_po` VARCHAR(50) DEFAULT NULL COMMENT 'nomor PO dari pelanggan' AFTER `armada_id`,
  ADD COLUMN IF NOT EXISTS `bank_nama` VARCHAR(100) DEFAULT NULL COMMENT 'rekening tujuan (jenis_bayar=transfer)' AFTER `jenis_bayar`,
  ADD COLUMN IF NOT EXISTS `bank_no_rekening` VARCHAR(50) DEFAULT NULL AFTER `bank_nama`,
  ADD COLUMN IF NOT EXISTS `bank_atas_nama` VARCHAR(150) DEFAULT NULL AFTER `bank_no_rekening`,
  ADD COLUMN IF NOT EXISTS `ppn_persen` DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER `bank_atas_nama`,
  ADD COLUMN IF NOT EXISTS `biaya_lain` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `ppn_persen`,
  ADD COLUMN IF NOT EXISTS `approved_by` INT UNSIGNED DEFAULT NULL AFTER `created_by`,
  ADD COLUMN IF NOT EXISTS `approved_at` DATETIME DEFAULT NULL AFTER `approved_by`;

-- ---------------------------------------------------------------------
-- 3. sales_order_items: diskon per baris (Rupiah)
-- ---------------------------------------------------------------------
ALTER TABLE `sales_order_items`
  ADD COLUMN IF NOT EXISTS `diskon` DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'diskon baris dalam Rupiah' AFTER `harga_jual`;

-- ---------------------------------------------------------------------
-- 4. Data: order lama yang sudah selesai dianggap sudah di-approve
-- ---------------------------------------------------------------------
UPDATE `sales_orders`
   SET `approved_by` = `created_by`,
       `approved_at` = COALESCE(`updated_at`, `created_at`)
 WHERE `status` = 'selesai' AND `approved_at` IS NULL;

-- ---------------------------------------------------------------------
-- 5. Hak akses modul baru "Approval Penjualan" untuk Owner & Admin
--    (role lain diatur lewat menu Role & Hak Akses)
-- ---------------------------------------------------------------------
INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`)
SELECT `id`, 'approval_penjualan', 1, 0, 1, 0 FROM `roles` WHERE `slug` IN ('owner', 'admin')
ON DUPLICATE KEY UPDATE `can_view` = 1, `can_edit` = 1;

-- ---------------------------------------------------------------------
-- Cek hasil
-- ---------------------------------------------------------------------
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE
  FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA = 'db_semen_app'
   AND ((TABLE_NAME = 'companies' AND COLUMN_NAME IN ('nama_bank', 'no_rekening', 'nama_pemilik_rekening'))
     OR (TABLE_NAME = 'sales_orders' AND COLUMN_NAME IN ('jenis_bayar', 'no_po', 'bank_nama', 'bank_no_rekening', 'bank_atas_nama', 'ppn_persen', 'biaya_lain', 'approved_by', 'approved_at'))
     OR (TABLE_NAME = 'sales_order_items' AND COLUMN_NAME = 'diskon'))
 ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT r.name AS role, p.module_key, p.can_view, p.can_edit
  FROM role_permissions p JOIN roles r ON r.id = p.role_id
 WHERE p.module_key = 'approval_penjualan';
