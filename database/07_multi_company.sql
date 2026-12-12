-- =====================================================================
-- Multi Perusahaan (Multi Company)
-- Target: MariaDB 10.4.24
-- Jalankan setelah schema.sql s.d. 06_laporan.sql.
--
-- Konsep:
--   * Master data (produk, gudang, pelanggan, supplier, armada) DIPAKAI
--     BERSAMA oleh semua perusahaan -> tidak diberi company_id.
--   * Transaksi, stok, kartu stok, kas, dan log milik masing-masing
--     perusahaan -> diberi kolom company_id.
--   * Satu user bisa punya akses ke beberapa perusahaan dengan role
--     berbeda di tiap perusahaan (tabel user_companies).
--   * User super admin (users.is_super_admin = 1) otomatis punya akses
--     ke semua perusahaan memakai role di users.role_id, dan bisa
--     melihat laporan konsolidasi.
--   * Seluruh data yang sudah ada dipindahkan ke CV MBI (id = 1).
-- =====================================================================

USE `db_semen_app`;

-- ---------------------------------------------------------------------
-- Master Perusahaan
-- ---------------------------------------------------------------------

CREATE TABLE `companies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(5) NOT NULL COMMENT 'singkatan, dipakai sebagai prefix nomor dokumen (mis. MBI)',
  `nama` VARCHAR(100) NOT NULL COMMENT 'nama singkat yang tampil di aplikasi (mis. CV MBI)',
  `nama_lengkap` VARCHAR(150) DEFAULT NULL COMMENT 'nama resmi badan usaha, untuk kop dokumen',
  `alamat` TEXT DEFAULT NULL,
  `telepon` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `npwp` VARCHAR(30) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `companies_kode_unique` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `companies` (`id`, `kode`, `nama`, `nama_lengkap`) VALUES
(1, 'MBI', 'CV MBI',   'CV Multibric Indonesia'),
(2, 'ANS', 'PT ANS',   NULL),
(3, 'LIA', 'PT LIA',   NULL),
(4, 'PAL', 'PAL JAYA', NULL);

-- ---------------------------------------------------------------------
-- User <-> Perusahaan (role per perusahaan)
-- ---------------------------------------------------------------------

ALTER TABLE `users`
  ADD COLUMN `is_super_admin` TINYINT(1) NOT NULL DEFAULT 0
    COMMENT 'akses semua perusahaan + laporan konsolidasi' AFTER `role_id`;

UPDATE `users` SET `is_super_admin` = 1 WHERE `id` = 1;

CREATE TABLE `user_companies` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `company_id` INT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_company_unique` (`user_id`, `company_id`),
  KEY `user_companies_company_id_foreign` (`company_id`),
  KEY `user_companies_role_id_foreign` (`role_id`),
  CONSTRAINT `user_companies_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_companies_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_companies_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- semua user yang sudah ada -> CV MBI dengan role mereka saat ini
INSERT INTO `user_companies` (`user_id`, `company_id`, `role_id`)
SELECT `id`, 1, `role_id` FROM `users`;

-- ---------------------------------------------------------------------
-- Kolom company_id pada tabel transaksi
-- (DEFAULT 1 dipakai hanya untuk mengisi data lama, lalu dihapus agar
--  insert yang lupa mengisi company_id langsung gagal, bukan diam-diam
--  masuk ke CV MBI.)
-- ---------------------------------------------------------------------

-- Stok: saldo dicatat per perusahaan + gudang + produk
ALTER TABLE `stok`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`,
  ADD KEY `stok_gudang_id_foreign` (`gudang_id`);
ALTER TABLE `stok`
  DROP INDEX `stok_gudang_produk_unique`,
  ADD UNIQUE KEY `stok_company_gudang_produk_unique` (`company_id`, `gudang_id`, `produk_id`),
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  ADD CONSTRAINT `stok_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

ALTER TABLE `kartu_stok`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `kartu_stok`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  ADD KEY `kartu_stok_company_gudang_produk` (`company_id`, `gudang_id`, `produk_id`),
  ADD CONSTRAINT `kartu_stok_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

-- Pembelian
ALTER TABLE `purchase_orders`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `purchase_orders`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  MODIFY `no_po` VARCHAR(30) NOT NULL,
  DROP INDEX `purchase_orders_no_po_unique`,
  ADD UNIQUE KEY `purchase_orders_no_po_unique` (`company_id`, `no_po`),
  ADD CONSTRAINT `po_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

ALTER TABLE `penerimaan_barang`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `penerimaan_barang`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  MODIFY `no_penerimaan` VARCHAR(30) NOT NULL,
  DROP INDEX `penerimaan_barang_no_unique`,
  ADD UNIQUE KEY `penerimaan_barang_no_unique` (`company_id`, `no_penerimaan`),
  ADD CONSTRAINT `penerimaan_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

ALTER TABLE `hutang_supplier`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `hutang_supplier`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  MODIFY `no_hutang` VARCHAR(30) NOT NULL,
  DROP INDEX `hutang_supplier_no_unique`,
  ADD UNIQUE KEY `hutang_supplier_no_unique` (`company_id`, `no_hutang`),
  ADD CONSTRAINT `hutang_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

-- Penjualan
ALTER TABLE `sales_orders`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `sales_orders`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  MODIFY `no_so` VARCHAR(30) NOT NULL,
  DROP INDEX `sales_orders_no_so_unique`,
  ADD UNIQUE KEY `sales_orders_no_so_unique` (`company_id`, `no_so`),
  ADD CONSTRAINT `so_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

ALTER TABLE `piutang_pelanggan`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `piutang_pelanggan`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  MODIFY `no_piutang` VARCHAR(30) NOT NULL,
  DROP INDEX `piutang_pelanggan_no_unique`,
  ADD UNIQUE KEY `piutang_pelanggan_no_unique` (`company_id`, `no_piutang`),
  ADD CONSTRAINT `piutang_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

ALTER TABLE `retur_penjualan`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `retur_penjualan`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  MODIFY `no_retur` VARCHAR(30) NOT NULL,
  DROP INDEX `retur_penjualan_no_unique`,
  ADD UNIQUE KEY `retur_penjualan_no_unique` (`company_id`, `no_retur`),
  ADD CONSTRAINT `retur_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

-- Persediaan
ALTER TABLE `mutasi_stok`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `mutasi_stok`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  MODIFY `no_mutasi` VARCHAR(30) NOT NULL,
  DROP INDEX `mutasi_stok_no_unique`,
  ADD UNIQUE KEY `mutasi_stok_no_unique` (`company_id`, `no_mutasi`),
  ADD CONSTRAINT `mutasi_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

ALTER TABLE `stok_opname`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `stok_opname`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  MODIFY `no_opname` VARCHAR(30) NOT NULL,
  DROP INDEX `stok_opname_no_unique`,
  ADD UNIQUE KEY `stok_opname_no_unique` (`company_id`, `no_opname`),
  ADD CONSTRAINT `opname_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

-- Keuangan: buku kas & saldo berjalan per perusahaan
ALTER TABLE `kas`
  ADD COLUMN `company_id` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id`;
ALTER TABLE `kas`
  MODIFY `company_id` INT UNSIGNED NOT NULL,
  MODIFY `no_kas` VARCHAR(30) NOT NULL,
  MODIFY `referensi` VARCHAR(100) DEFAULT NULL,
  DROP INDEX `kas_no_unique`,
  ADD UNIQUE KEY `kas_no_unique` (`company_id`, `no_kas`),
  ADD CONSTRAINT `kas_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT;

-- Log aktivitas (boleh NULL: mis. login sebelum memilih perusahaan)
ALTER TABLE `activity_logs`
  ADD COLUMN `company_id` INT UNSIGNED DEFAULT NULL AFTER `id`,
  ADD KEY `activity_logs_company_id` (`company_id`);
UPDATE `activity_logs` SET `company_id` = 1;

-- ---------------------------------------------------------------------
-- Hak akses modul baru: Master Perusahaan (hanya Owner)
-- ---------------------------------------------------------------------

INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
(1, 'company', 1, 1, 1, 0);
