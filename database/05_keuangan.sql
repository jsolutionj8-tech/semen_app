-- =====================================================================
-- Modul Keuangan Sederhana
-- Target: MariaDB 10.4.24
-- Jalankan setelah database/schema.sql, 02_pembelian.sql, 03_penjualan.sql,
-- dan 04_persediaan.sql. Menambahkan satu buku kas (kas masuk/keluar)
-- yang menyatukan seluruh pergerakan uang: penjualan tunai, pembayaran
-- piutang dari pelanggan, pembayaran hutang ke supplier (otomatis),
-- serta transaksi kas manual (operasional, modal, dsb).
-- =====================================================================

USE `db_semen_app`;

CREATE TABLE `kas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_kas` VARCHAR(20) NOT NULL,
  `tanggal` DATE NOT NULL,
  `tipe` ENUM('masuk','keluar') NOT NULL,
  `kategori` VARCHAR(30) NOT NULL COMMENT 'penjualan_tunai, pembayaran_piutang, pembayaran_hutang, operasional, modal, lainnya',
  `jumlah` DECIMAL(15,2) NOT NULL,
  `saldo_akhir` DECIMAL(15,2) NOT NULL COMMENT 'saldo kas setelah transaksi ini dicatat',
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `referensi` VARCHAR(100) DEFAULT NULL COMMENT 'no_so/no_piutang/no_hutang bila dibuat otomatis, NULL bila input manual',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kas_no_unique` (`no_kas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- Hak akses modul baru
-- ---------------------------------------------------------------------

INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
(1, 'kas', 1, 1, 0, 1), -- Owner
(2, 'kas', 1, 1, 0, 1), -- Admin
(3, 'kas', 1, 1, 0, 0); -- Kasir: mencatat transaksi kas harian, tidak menghapus
