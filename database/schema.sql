-- =====================================================================
-- Sistem Informasi Manajemen Distribusi Semen
-- Target: MariaDB 10.4.24 (Laragon)
-- Skema database awal (fondasi): roles, users, hak akses, activity log,
-- dan master data (produk, gudang, pelanggan, supplier, armada).
-- Modul transaksi (pembelian, penjualan, stok, keuangan) akan menambah
-- tabel pada tahap berikutnya.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `db_semen_app` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_semen_app`;

-- ---------------------------------------------------------------------
-- Pengguna & Hak Akses
-- ---------------------------------------------------------------------

CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `slug` VARCHAR(50) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `is_system` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'role bawaan sistem, tidak bisa dihapus',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_username_unique` (`username`),
  KEY `users_role_id_foreign` (`role_id`),
  CONSTRAINT `users_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `role_permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `module_key` VARCHAR(50) NOT NULL COMMENT 'cocok dengan key di application/config/menu.php',
  `can_view` TINYINT(1) NOT NULL DEFAULT 0,
  `can_add` TINYINT(1) NOT NULL DEFAULT 0,
  `can_edit` TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_module_unique` (`role_id`, `module_key`),
  CONSTRAINT `role_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT NULL COMMENT 'disimpan terpisah agar log tetap terbaca walau user dihapus',
  `activity` VARCHAR(255) NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `activity_logs_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Master Data
-- ---------------------------------------------------------------------

CREATE TABLE `gudang` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `alamat` TEXT DEFAULT NULL,
  `penanggung_jawab` VARCHAR(100) DEFAULT NULL,
  `telepon` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gudang_kode_unique` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `produk` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `jenis` VARCHAR(50) DEFAULT NULL COMMENT 'mis. PCC, OPC, PPC',
  `merek` VARCHAR(50) DEFAULT NULL,
  `kemasan` VARCHAR(30) DEFAULT NULL COMMENT 'mis. Zak 40kg, Zak 50kg, Curah',
  `satuan` VARCHAR(20) NOT NULL DEFAULT 'Zak',
  `harga_beli` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `harga_jual` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `stok_minimum` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `produk_kode_unique` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pelanggan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `tipe` ENUM('toko','proyek','perorangan') NOT NULL DEFAULT 'toko',
  `alamat` TEXT DEFAULT NULL,
  `telepon` VARCHAR(20) DEFAULT NULL,
  `contact_person` VARCHAR(100) DEFAULT NULL,
  `limit_kredit` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pelanggan_kode_unique` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `supplier` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(20) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `tipe` ENUM('pabrik','agen') NOT NULL DEFAULT 'agen',
  `alamat` TEXT DEFAULT NULL,
  `telepon` VARCHAR(20) DEFAULT NULL,
  `contact_person` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `supplier_kode_unique` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `armada` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(20) NOT NULL,
  `nama_kendaraan` VARCHAR(100) NOT NULL,
  `plat_nomor` VARCHAR(20) DEFAULT NULL,
  `nama_sopir` VARCHAR(100) DEFAULT NULL,
  `no_hp_sopir` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `armada_kode_unique` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Seed data
-- ---------------------------------------------------------------------

INSERT INTO `roles` (`id`, `name`, `slug`, `description`, `is_system`) VALUES
(1, 'Owner', 'owner', 'Pemilik usaha, akses penuh ke seluruh modul', 1),
(2, 'Admin', 'admin', 'Administrator sistem, akses penuh ke seluruh modul', 1),
(3, 'Kasir', 'kasir', 'Mengelola transaksi penjualan tunai/kredit', 0),
(4, 'Gudang', 'gudang', 'Mengelola stok, penerimaan barang, dan mutasi gudang', 0),
(5, 'Sales', 'sales', 'Mengelola pesanan penjualan dan data pelanggan', 0);

-- default admin (username: admin, password: admin123 - SEGERA GANTI setelah login pertama)
INSERT INTO `users` (`id`, `role_id`, `username`, `password`, `full_name`, `email`, `status`) VALUES
(1, 1, 'admin', '$2y$10$VSaFYUjpkm3F.mYxFESU2..Gb.RHdk2BWKweF6YqAadvjKeWp4AjS', 'Administrator', 'admin@semenapp.local', 'active');

-- Owner & Admin: akses penuh ke semua modul yang sudah ada
INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
(1, 'dashboard', 1, 1, 1, 1),
(1, 'produk', 1, 1, 1, 1),
(1, 'gudang', 1, 1, 1, 1),
(1, 'pelanggan', 1, 1, 1, 1),
(1, 'supplier', 1, 1, 1, 1),
(1, 'armada', 1, 1, 1, 1),
(1, 'user', 1, 1, 1, 1),
(1, 'role', 1, 1, 1, 1),
(1, 'log', 1, 0, 0, 0),
(2, 'dashboard', 1, 1, 1, 1),
(2, 'produk', 1, 1, 1, 1),
(2, 'gudang', 1, 1, 1, 1),
(2, 'pelanggan', 1, 1, 1, 1),
(2, 'supplier', 1, 1, 1, 1),
(2, 'armada', 1, 1, 1, 1),
(2, 'user', 1, 1, 1, 1),
(2, 'role', 1, 1, 1, 1),
(2, 'log', 1, 0, 0, 0),
-- Kasir: fokus penjualan & data pelanggan
(3, 'dashboard', 1, 0, 0, 0),
(3, 'produk', 1, 0, 0, 0),
(3, 'pelanggan', 1, 1, 1, 0),
-- Gudang: fokus stok, produk, armada
(4, 'dashboard', 1, 0, 0, 0),
(4, 'produk', 1, 1, 1, 0),
(4, 'gudang', 1, 0, 1, 0),
(4, 'armada', 1, 1, 1, 0),
-- Sales: fokus pelanggan & produk (lihat harga jual)
(5, 'dashboard', 1, 0, 0, 0),
(5, 'produk', 1, 0, 0, 0),
(5, 'pelanggan', 1, 1, 1, 0);

INSERT INTO `gudang` (`kode`, `nama`, `alamat`, `penanggung_jawab`, `status`) VALUES
('GD001', 'Gudang Pusat', 'Jl. Contoh Raya No. 1', 'Kepala Gudang', 'active');
