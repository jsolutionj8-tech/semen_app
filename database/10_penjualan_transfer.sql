-- =====================================================================
-- Jenis bayar "transfer" pada Order Penjualan
-- Target: MariaDB 10.4.24
-- Jalankan setelah 09_rekening_perusahaan.sql.
--
-- Rekening tujuan diambil dari Master Perusahaan saat order disimpan
-- lalu disalin ke order, supaya invoice lama tetap menampilkan rekening
-- yang berlaku saat itu walau rekening perusahaan kemudian diganti.
-- =====================================================================

USE `db_semen_app`;

ALTER TABLE `sales_orders`
  MODIFY `jenis_bayar` ENUM('tunai','transfer','kredit') NOT NULL DEFAULT 'tunai',
  ADD COLUMN `bank_nama` VARCHAR(100) DEFAULT NULL COMMENT 'rekening tujuan (jenis_bayar=transfer)' AFTER `jenis_bayar`,
  ADD COLUMN `bank_no_rekening` VARCHAR(50) DEFAULT NULL AFTER `bank_nama`,
  ADD COLUMN `bank_atas_nama` VARCHAR(150) DEFAULT NULL AFTER `bank_no_rekening`;
