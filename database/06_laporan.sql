-- =====================================================================
-- Modul Laporan
-- Target: MariaDB 10.4.24
-- Jalankan setelah database/schema.sql, 02_pembelian.sql, 03_penjualan.sql,
-- 04_persediaan.sql, dan 05_keuangan.sql.
--
-- Tidak ada tabel baru -- modul ini murni membaca data yang sudah ada
-- di seluruh modul sebelumnya (sales_orders, purchase_orders, kartu_stok,
-- kas, dst). Migrasi ini hanya menambahkan hak akses.
-- =====================================================================

USE `db_semen_app`;

INSERT INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`) VALUES
-- Owner: akses penuh ke semua laporan
(1, 'laporan_penjualan', 1, 0, 0, 0),
(1, 'laporan_pembelian', 1, 0, 0, 0),
(1, 'laporan_stok', 1, 0, 0, 0),
(1, 'laporan_laba_rugi', 1, 0, 0, 0),
-- Admin: akses penuh ke semua laporan
(2, 'laporan_penjualan', 1, 0, 0, 0),
(2, 'laporan_pembelian', 1, 0, 0, 0),
(2, 'laporan_stok', 1, 0, 0, 0),
(2, 'laporan_laba_rugi', 1, 0, 0, 0),
-- Kasir & Sales: hanya laporan penjualan (relevan ke pekerjaan mereka)
(3, 'laporan_penjualan', 1, 0, 0, 0),
(5, 'laporan_penjualan', 1, 0, 0, 0),
-- Gudang: hanya laporan stok & mutasi
(4, 'laporan_stok', 1, 0, 0, 0);
