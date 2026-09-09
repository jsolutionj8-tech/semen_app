-- =====================================================================
-- Modul Penjualan
-- Target: MariaDB 10.4.24
-- Jalankan setelah database/schema.sql dan database/02_pembelian.sql.
-- Menambahkan: Order Penjualan, Piutang Pelanggan, Retur Penjualan.
-- Menulis ke ledger stok (stok + kartu_stok) yang sama dengan modul
-- Pembelian, arah keluar.
-- =====================================================================

USE `db_semen_app`;

-- ---------------------------------------------------------------------
-- Order Penjualan
-- ---------------------------------------------------------------------

CREATE TABLE `sales_orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_so` VARCHAR(20) NOT NULL,
  `tanggal` DATE NOT NULL,
  `pelanggan_id` INT UNSIGNED NOT NULL,
  `gudang_id` INT UNSIGNED NOT NULL COMMENT 'gudang sumber pengeluaran stok',
  `armada_id` INT UNSIGNED DEFAULT NULL,
  `jenis_bayar` ENUM('tunai','kredit') NOT NULL DEFAULT 'tunai',
  `status` ENUM('draft','selesai','batal') NOT NULL DEFAULT 'draft',
  `catatan` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_orders_no_so_unique` (`no_so`),
  CONSTRAINT `so_pelanggan_id_foreign` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `so_gudang_id_foreign` FOREIGN KEY (`gudang_id`) REFERENCES `gudang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `so_armada_id_foreign` FOREIGN KEY (`armada_id`) REFERENCES `armada` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `sales_order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `so_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `qty` INT NOT NULL,
  `harga_jual` DECIMAL(15,2) NOT NULL,
  `qty_retur` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `so_items_so_id_foreign` (`so_id`),
  CONSTRAINT `so_items_so_id_foreign` FOREIGN KEY (`so_id`) REFERENCES `sales_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `so_items_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Piutang Pelanggan
-- ---------------------------------------------------------------------

CREATE TABLE `piutang_pelanggan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_piutang` VARCHAR(20) NOT NULL,
  `pelanggan_id` INT UNSIGNED NOT NULL,
  `so_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `jatuh_tempo` DATE NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `jumlah_dibayar` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `status` ENUM('belum_lunas','lunas_sebagian','lunas') NOT NULL DEFAULT 'belum_lunas',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `piutang_pelanggan_no_unique` (`no_piutang`),
  UNIQUE KEY `piutang_pelanggan_so_unique` (`so_id`),
  CONSTRAINT `piutang_pelanggan_id_foreign` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `piutang_so_id_foreign` FOREIGN KEY (`so_id`) REFERENCES `sales_orders` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pembayaran_piutang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `piutang_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `pembayaran_piutang_id_foreign` (`piutang_id`),
  CONSTRAINT `pembayaran_piutang_id_foreign` FOREIGN KEY (`piutang_id`) REFERENCES `piutang_pelanggan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Retur Penjualan
-- ---------------------------------------------------------------------

CREATE TABLE `retur_penjualan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_retur` VARCHAR(20) NOT NULL,
  `so_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `alasan` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `retur_penjualan_no_unique` (`no_retur`),
  CONSTRAINT `retur_so_id_foreign` FOREIGN KEY (`so_id`) REFERENCES `sales_orders` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `retur_penjualan_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `retur_id` INT UNSIGNED NOT NULL,
  `so_item_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `qty_retur` INT NOT NULL,
  `harga_jual` DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `retur_items_retur_id_foreign` (`retur_id`),
  CONSTRAINT `retur_items_retur_id_foreign` FOREIGN KEY (`retur_id`) REFERENCES `retur_penjualan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `retur_items_so_item_id_foreign` FOREIGN KEY (`so_item_id`) REFERENCES `sales_order_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `retur_items_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Hak akses modul baru
-- ---------------------------------------------------------------------

INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
-- Owner
(1, 'sales_order', 1, 1, 1, 1),
(1, 'piutang_pelanggan', 1, 0, 1, 0),
(1, 'retur_penjualan', 1, 1, 0, 0),
-- Admin
(2, 'sales_order', 1, 1, 1, 1),
(2, 'piutang_pelanggan', 1, 0, 1, 0),
(2, 'retur_penjualan', 1, 1, 0, 0),
-- Kasir: input order, proses pembayaran, retur
(3, 'sales_order', 1, 1, 1, 0),
(3, 'piutang_pelanggan', 1, 0, 1, 0),
(3, 'retur_penjualan', 1, 1, 0, 0),
-- Gudang: melihat order untuk keperluan pengiriman
(4, 'sales_order', 1, 0, 0, 0),
-- Sales: input order & retur, memantau piutang pelanggannya
(5, 'sales_order', 1, 1, 1, 0),
(5, 'piutang_pelanggan', 1, 0, 0, 0),
(5, 'retur_penjualan', 1, 1, 0, 0);
