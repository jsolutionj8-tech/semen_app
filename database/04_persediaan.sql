-- =====================================================================
-- Modul Persediaan Lanjutan
-- Target: MariaDB 10.4.24
-- Jalankan setelah database/schema.sql, 02_pembelian.sql, dan
-- 03_penjualan.sql. Menambahkan: Mutasi Stok (transfer antar gudang)
-- dan Stok Opname (penyesuaian stok fisik). Keduanya menulis ke ledger
-- stok (stok + kartu_stok) yang sudah ada sejak modul Pembelian.
-- =====================================================================

USE `db_semen_app`;

-- ---------------------------------------------------------------------
-- Mutasi Stok (transfer antar gudang)
-- ---------------------------------------------------------------------

CREATE TABLE `mutasi_stok` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_mutasi` VARCHAR(20) NOT NULL,
  `tanggal` DATE NOT NULL,
  `gudang_asal_id` INT UNSIGNED NOT NULL,
  `gudang_tujuan_id` INT UNSIGNED NOT NULL,
  `status` ENUM('draft','selesai','batal') NOT NULL DEFAULT 'draft',
  `catatan` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `mutasi_stok_no_unique` (`no_mutasi`),
  CONSTRAINT `mutasi_gudang_asal_foreign` FOREIGN KEY (`gudang_asal_id`) REFERENCES `gudang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `mutasi_gudang_tujuan_foreign` FOREIGN KEY (`gudang_tujuan_id`) REFERENCES `gudang` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `mutasi_stok_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `mutasi_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `qty` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `mutasi_items_mutasi_id_foreign` (`mutasi_id`),
  CONSTRAINT `mutasi_items_mutasi_id_foreign` FOREIGN KEY (`mutasi_id`) REFERENCES `mutasi_stok` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mutasi_items_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Stok Opname (penyesuaian stok fisik)
-- ---------------------------------------------------------------------

CREATE TABLE `stok_opname` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_opname` VARCHAR(20) NOT NULL,
  `tanggal` DATE NOT NULL,
  `gudang_id` INT UNSIGNED NOT NULL,
  `catatan` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stok_opname_no_unique` (`no_opname`),
  CONSTRAINT `opname_gudang_id_foreign` FOREIGN KEY (`gudang_id`) REFERENCES `gudang` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `stok_opname_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `opname_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `qty_sistem` INT NOT NULL COMMENT 'saldo stok tercatat saat opname dibuat',
  `qty_fisik` INT NOT NULL COMMENT 'hasil hitung fisik di lapangan',
  `selisih` INT NOT NULL COMMENT 'qty_fisik - qty_sistem, negatif = stok hilang',
  PRIMARY KEY (`id`),
  KEY `opname_items_opname_id_foreign` (`opname_id`),
  CONSTRAINT `opname_items_opname_id_foreign` FOREIGN KEY (`opname_id`) REFERENCES `stok_opname` (`id`) ON DELETE CASCADE,
  CONSTRAINT `opname_items_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Hak akses modul baru
-- ---------------------------------------------------------------------

INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
-- Owner
(1, 'mutasi_stok', 1, 1, 1, 1),
(1, 'stok_opname', 1, 1, 0, 0),
-- Admin
(2, 'mutasi_stok', 1, 1, 1, 1),
(2, 'stok_opname', 1, 1, 0, 0),
-- Gudang: yang mengoperasikan transfer & hitung fisik sehari-hari
(4, 'mutasi_stok', 1, 1, 1, 0),
(4, 'stok_opname', 1, 1, 0, 0);
