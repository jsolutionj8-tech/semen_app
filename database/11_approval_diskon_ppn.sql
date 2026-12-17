-- =====================================================================
-- Order Penjualan: approval, diskon per item, PPN, No. PO pelanggan,
-- biaya lain-lain.
-- Target: MariaDB 10.4.24
-- Jalankan setelah 10_penjualan_transfer.sql.
--
-- Rumus total order:
--   Sub Total = SUM(qty x harga_jual)
--   Diskon    = SUM(diskon)            -- diskon per baris, dalam Rupiah
--   DPP       = Sub Total - Diskon
--   PPN       = DPP x ppn_persen / 100 (dibulatkan ke rupiah)
--   Total     = DPP + PPN + biaya_lain -- nilai kas masuk / piutang
-- Omzet di laporan = DPP (tanpa PPN & biaya lain-lain).
--
-- Approval: tombol "Approve" menggantikan "Proses Order" (stok keluar,
-- kas/piutang tercatat, status selesai). Hak aksesnya modul
-- `approval_penjualan` (can_edit = boleh approve).
-- =====================================================================

USE `db_semen_app`;

ALTER TABLE `sales_order_items`
  ADD COLUMN `diskon` DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'diskon baris dalam Rupiah' AFTER `harga_jual`;

ALTER TABLE `sales_orders`
  ADD COLUMN `no_po` VARCHAR(50) DEFAULT NULL COMMENT 'nomor PO dari pelanggan' AFTER `armada_id`,
  ADD COLUMN `ppn_persen` DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER `bank_atas_nama`,
  ADD COLUMN `biaya_lain` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `ppn_persen`,
  ADD COLUMN `approved_by` INT UNSIGNED DEFAULT NULL AFTER `created_by`,
  ADD COLUMN `approved_at` DATETIME DEFAULT NULL AFTER `approved_by`;

-- Order yang sudah selesai sebelum fitur ini dianggap sudah di-approve.
UPDATE `sales_orders` SET `approved_by` = `created_by`, `approved_at` = `updated_at` WHERE `status` = 'selesai' AND `approved_at` IS NULL;

-- Hak approve bawaan: Owner & Admin.
INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
(1, 'approval_penjualan', 1, 0, 1, 0),
(2, 'approval_penjualan', 1, 0, 1, 0)
ON DUPLICATE KEY UPDATE `can_view` = VALUES(`can_view`), `can_edit` = VALUES(`can_edit`);
