-- =====================================================================
-- Rekening bank perusahaan (Master Perusahaan)
-- Target: MariaDB 10.4.24
-- Jalankan setelah 08_transfer_antar_pt.sql.
-- =====================================================================

USE `db_semen_app`;

ALTER TABLE `companies`
  ADD COLUMN `nama_bank` VARCHAR(100) DEFAULT NULL AFTER `npwp`,
  ADD COLUMN `no_rekening` VARCHAR(50) DEFAULT NULL AFTER `nama_bank`,
  ADD COLUMN `nama_pemilik_rekening` VARCHAR(150) DEFAULT NULL COMMENT 'atas nama rekening' AFTER `no_rekening`;
