-- =====================================================================
-- Modul Pembelian & Persediaan (dasar)
-- Target: MariaDB 10.4.24
-- Jalankan setelah database/schema.sql. Menambahkan: Purchase Order,
-- Penerimaan Barang, Hutang Supplier, dan ledger stok (stok + kartu_stok)
-- yang dipakai bersama oleh modul Pembelian, Penjualan, dan Persediaan.
-- =====================================================================

USE `db_semen_app`;

-- ---------------------------------------------------------------------
-- Ledger Stok
-- ---------------------------------------------------------------------

CREATE TABLE `stok` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gudang_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `qty` INT NOT NULL DEFAULT 0,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stok_gudang_produk_unique` (`gudang_id`, `produk_id`),
  CONSTRAINT `stok_gudang_id_foreign` FOREIGN KEY (`gudang_id`) REFERENCES `gudang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `stok_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `kartu_stok` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `gudang_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `tipe` ENUM('masuk','keluar','penyesuaian') NOT NULL,
  `qty` INT NOT NULL COMMENT 'selalu positif, arah pergerakan ditentukan oleh tipe',
  `saldo_akhir` INT NOT NULL COMMENT 'saldo stok setelah pergerakan ini dicatat',
  `referensi` VARCHAR(100) DEFAULT NULL COMMENT 'mis. No. Penerimaan / No. Invoice',
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `kartu_stok_gudang_produk` (`gudang_id`, `produk_id`),
  CONSTRAINT `kartu_stok_gudang_id_foreign` FOREIGN KEY (`gudang_id`) REFERENCES `gudang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `kartu_stok_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Purchase Order
-- ---------------------------------------------------------------------

CREATE TABLE `purchase_orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_po` VARCHAR(20) NOT NULL,
  `tanggal` DATE NOT NULL,
  `supplier_id` INT UNSIGNED NOT NULL,
  `gudang_id` INT UNSIGNED NOT NULL COMMENT 'gudang tujuan penerimaan barang',
  `status` ENUM('draft','dikirim','diterima_sebagian','selesai','batal') NOT NULL DEFAULT 'draft',
  `catatan` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `purchase_orders_no_po_unique` (`no_po`),
  CONSTRAINT `po_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `po_gudang_id_foreign` FOREIGN KEY (`gudang_id`) REFERENCES `gudang` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `purchase_order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `po_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `qty_order` INT NOT NULL,
  `harga_beli` DECIMAL(15,2) NOT NULL,
  `qty_diterima` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `po_items_po_id_foreign` (`po_id`),
  CONSTRAINT `po_items_po_id_foreign` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `po_items_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Penerimaan Barang
-- ---------------------------------------------------------------------

CREATE TABLE `penerimaan_barang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_penerimaan` VARCHAR(20) NOT NULL,
  `po_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `catatan` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `penerimaan_barang_no_unique` (`no_penerimaan`),
  CONSTRAINT `penerimaan_po_id_foreign` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `penerimaan_barang_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `penerimaan_id` INT UNSIGNED NOT NULL,
  `po_item_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `qty_diterima` INT NOT NULL,
  `harga_beli` DECIMAL(15,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `penerimaan_items_penerimaan_id_foreign` (`penerimaan_id`),
  CONSTRAINT `penerimaan_items_penerimaan_id_foreign` FOREIGN KEY (`penerimaan_id`) REFERENCES `penerimaan_barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `penerimaan_items_po_item_id_foreign` FOREIGN KEY (`po_item_id`) REFERENCES `purchase_order_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `penerimaan_items_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Hutang Supplier
-- ---------------------------------------------------------------------

CREATE TABLE `hutang_supplier` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_hutang` VARCHAR(20) NOT NULL,
  `supplier_id` INT UNSIGNED NOT NULL,
  `penerimaan_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `jatuh_tempo` DATE NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `jumlah_dibayar` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `status` ENUM('belum_lunas','lunas_sebagian','lunas') NOT NULL DEFAULT 'belum_lunas',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hutang_supplier_no_unique` (`no_hutang`),
  CONSTRAINT `hutang_supplier_id_foreign` FOREIGN KEY (`supplier_id`) REFERENCES `supplier` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `hutang_penerimaan_id_foreign` FOREIGN KEY (`penerimaan_id`) REFERENCES `penerimaan_barang` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pembayaran_hutang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hutang_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `pembayaran_hutang_id_foreign` (`hutang_id`),
  CONSTRAINT `pembayaran_hutang_id_foreign` FOREIGN KEY (`hutang_id`) REFERENCES `hutang_supplier` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Hak akses modul baru
-- ---------------------------------------------------------------------

INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
-- Owner
(1, 'purchase_order', 1, 1, 1, 1),
(1, 'penerimaan_barang', 1, 1, 0, 0),
(1, 'hutang_supplier', 1, 0, 1, 0),
(1, 'stok', 1, 0, 0, 0),
-- Admin
(2, 'purchase_order', 1, 1, 1, 1),
(2, 'penerimaan_barang', 1, 1, 0, 0),
(2, 'hutang_supplier', 1, 0, 1, 0),
(2, 'stok', 1, 0, 0, 0),
-- Gudang: menerima barang & memantau stok, tidak membuat PO/bayar hutang
(4, 'purchase_order', 1, 0, 0, 0),
(4, 'penerimaan_barang', 1, 1, 0, 0),
(4, 'stok', 1, 0, 0, 0);
