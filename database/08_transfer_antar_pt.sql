-- =====================================================================
-- Transfer Stok Antar Perusahaan (+ Hutang/Piutang Antar PT)
-- Target: MariaDB 10.4.24
-- Jalankan setelah 07_multi_company.sql.
--
-- Alur:
--   1. PT asal membuat dokumen transfer (draft): PT & gudang asal,
--      PT & gudang tujuan (gudang boleh sama), item + harga transfer.
--   2. Saat diproses, stok langsung pindah: kartu stok "keluar" di PT
--      asal dan "masuk" di PT tujuan (referensi = no_transfer), lalu
--      otomatis terbit satu tagihan antar PT:
--        - bagi PT asal   = PIUTANG ke PT tujuan
--        - bagi PT tujuan = HUTANG ke PT asal
--   3. Pelunasan dicatat di tagihan; setiap pembayaran otomatis membuat
--      kas KELUAR di PT tujuan dan kas MASUK di PT asal.
-- =====================================================================

USE `db_semen_app`;

CREATE TABLE `transfer_antar_pt` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_transfer` VARCHAR(30) NOT NULL,
  `tanggal` DATE NOT NULL,
  `company_asal_id` INT UNSIGNED NOT NULL,
  `gudang_asal_id` INT UNSIGNED NOT NULL,
  `company_tujuan_id` INT UNSIGNED NOT NULL,
  `gudang_tujuan_id` INT UNSIGNED NOT NULL,
  `jatuh_tempo_hari` INT NOT NULL DEFAULT 30,
  `status` ENUM('draft','selesai','batal') NOT NULL DEFAULT 'draft',
  `catatan` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transfer_no_unique` (`company_asal_id`, `no_transfer`),
  KEY `transfer_company_tujuan` (`company_tujuan_id`),
  CONSTRAINT `transfer_company_asal_foreign` FOREIGN KEY (`company_asal_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `transfer_company_tujuan_foreign` FOREIGN KEY (`company_tujuan_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `transfer_gudang_asal_foreign` FOREIGN KEY (`gudang_asal_id`) REFERENCES `gudang` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `transfer_gudang_tujuan_foreign` FOREIGN KEY (`gudang_tujuan_id`) REFERENCES `gudang` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `transfer_antar_pt_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transfer_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `qty` INT NOT NULL,
  `harga` DECIMAL(15,2) NOT NULL COMMENT 'harga transfer per satuan',
  PRIMARY KEY (`id`),
  KEY `transfer_items_transfer_id_foreign` (`transfer_id`),
  CONSTRAINT `transfer_items_transfer_id_foreign` FOREIGN KEY (`transfer_id`) REFERENCES `transfer_antar_pt` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transfer_items_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Satu tagihan per transfer. Dibaca sebagai piutang oleh PT asal
-- (company_asal_id) dan sebagai hutang oleh PT tujuan (company_tujuan_id).
CREATE TABLE `tagihan_antar_pt` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_tagihan` VARCHAR(30) NOT NULL,
  `transfer_id` INT UNSIGNED NOT NULL,
  `company_asal_id` INT UNSIGNED NOT NULL COMMENT 'pemberi barang = pemilik piutang',
  `company_tujuan_id` INT UNSIGNED NOT NULL COMMENT 'penerima barang = pemilik hutang',
  `tanggal` DATE NOT NULL,
  `jatuh_tempo` DATE NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `jumlah_dibayar` DECIMAL(15,2) NOT NULL DEFAULT 0,
  `status` ENUM('belum_lunas','lunas_sebagian','lunas') NOT NULL DEFAULT 'belum_lunas',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tagihan_transfer_unique` (`transfer_id`),
  UNIQUE KEY `tagihan_no_unique` (`company_asal_id`, `no_tagihan`),
  KEY `tagihan_company_tujuan` (`company_tujuan_id`),
  CONSTRAINT `tagihan_transfer_id_foreign` FOREIGN KEY (`transfer_id`) REFERENCES `transfer_antar_pt` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `tagihan_company_asal_foreign` FOREIGN KEY (`company_asal_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `tagihan_company_tujuan_foreign` FOREIGN KEY (`company_tujuan_id`) REFERENCES `companies` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pembayaran_tagihan_antar_pt` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tagihan_id` INT UNSIGNED NOT NULL,
  `tanggal` DATE NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `pembayaran_tagihan_id_foreign` (`tagihan_id`),
  CONSTRAINT `pembayaran_tagihan_id_foreign` FOREIGN KEY (`tagihan_id`) REFERENCES `tagihan_antar_pt` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Hak akses modul baru
-- ---------------------------------------------------------------------

INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
-- Owner & Admin: penuh
(1, 'transfer_antar_pt', 1, 1, 1, 1),
(1, 'tagihan_antar_pt',  1, 0, 1, 0),
(2, 'transfer_antar_pt', 1, 1, 1, 1),
(2, 'tagihan_antar_pt',  1, 0, 1, 0),
-- Kasir: melihat & mencatat pelunasan antar PT
(3, 'tagihan_antar_pt',  1, 0, 1, 0),
-- Gudang: membuat & memproses transfer stok antar PT
(4, 'transfer_antar_pt', 1, 1, 1, 0);
