-- =====================================================================
-- Surat jalan sebagai dokumen + pengiriman sebagian (partial).
-- Target: MariaDB 10.4.24
-- Jalankan setelah 11_approval_diskon_ppn.sql
-- (atau update_production_20261217.sql untuk production).
--
-- Perubahan alur:
--   Approve order  -> kas/piutang tercatat penuh, stok TIDAK berubah.
--   Surat jalan    -> stok keluar sebesar qty yang dikirim; satu order
--                     boleh punya beberapa surat jalan.
--   Batal SJ       -> stok kembali.
--   Tutup sisa     -> sisa yang tidak jadi dikirim dikeluarkan dari order
--                     (qty & diskon baris disesuaikan), piutang dikurangi /
--                     kelebihan bayar dicatat sebagai kas keluar.
--
-- AMAN DIJALANKAN ULANG. WAJIB backup database lebih dulu.
-- =====================================================================

USE `db_semen_app`;

-- ---------------------------------------------------------------------
-- 1. Kolom baru
-- ---------------------------------------------------------------------
ALTER TABLE `sales_order_items`
  ADD COLUMN IF NOT EXISTS `qty_kirim` INT NOT NULL DEFAULT 0 COMMENT 'total qty di surat jalan aktif' AFTER `diskon`,
  ADD COLUMN IF NOT EXISTS `qty_tutup` INT NOT NULL DEFAULT 0 COMMENT 'sisa yang tidak jadi dikirim (sudah dikeluarkan dari qty)' AFTER `qty_kirim`;

ALTER TABLE `sales_orders`
  ADD COLUMN IF NOT EXISTS `ditutup_by` INT UNSIGNED DEFAULT NULL COMMENT 'user yang menutup sisa order' AFTER `approved_at`,
  ADD COLUMN IF NOT EXISTS `ditutup_at` DATETIME DEFAULT NULL AFTER `ditutup_by`,
  ADD COLUMN IF NOT EXISTS `alasan_tutup` VARCHAR(255) DEFAULT NULL AFTER `ditutup_at`;

-- ---------------------------------------------------------------------
-- 2. Tabel baru
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `surat_jalan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `no_sj` VARCHAR(40) NOT NULL,
  `so_id` INT UNSIGNED NOT NULL,
  `gudang_id` INT UNSIGNED NOT NULL COMMENT 'gudang asal barang',
  `tanggal` DATE NOT NULL,
  `tujuan` ENUM('proyek','gudang') NOT NULL DEFAULT 'proyek' COMMENT 'proyek = diantar, gudang = diambil pelanggan',
  `alamat_proyek` TEXT DEFAULT NULL,
  `armada_id` INT UNSIGNED DEFAULT NULL,
  `status` ENUM('aktif','batal') NOT NULL DEFAULT 'aktif',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `batal_by` INT UNSIGNED DEFAULT NULL,
  `batal_at` DATETIME DEFAULT NULL,
  `alasan_batal` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `surat_jalan_no_unique` (`company_id`, `no_sj`),
  KEY `surat_jalan_so_id_foreign` (`so_id`),
  KEY `surat_jalan_gudang_id_foreign` (`gudang_id`),
  KEY `surat_jalan_armada_id_foreign` (`armada_id`),
  CONSTRAINT `surat_jalan_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`),
  CONSTRAINT `surat_jalan_so_id_foreign` FOREIGN KEY (`so_id`) REFERENCES `sales_orders` (`id`),
  CONSTRAINT `surat_jalan_gudang_id_foreign` FOREIGN KEY (`gudang_id`) REFERENCES `gudang` (`id`),
  CONSTRAINT `surat_jalan_armada_id_foreign` FOREIGN KEY (`armada_id`) REFERENCES `armada` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `surat_jalan_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `surat_jalan_id` INT UNSIGNED NOT NULL,
  `so_item_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `qty` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sj_items_sj_id_foreign` (`surat_jalan_id`),
  KEY `sj_items_so_item_id_foreign` (`so_item_id`),
  KEY `sj_items_produk_id_foreign` (`produk_id`),
  CONSTRAINT `sj_items_sj_id_foreign` FOREIGN KEY (`surat_jalan_id`) REFERENCES `surat_jalan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sj_items_so_item_id_foreign` FOREIGN KEY (`so_item_id`) REFERENCES `sales_order_items` (`id`),
  CONSTRAINT `sj_items_produk_id_foreign` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 3. Order lama: stoknya SUDAH keluar saat approve (kartu stok "keluar"
--    dengan referensi nomor order) -> dianggap terkirim semua dan dibuatkan
--    satu surat jalan supaya tetap bisa dicetak ulang. Stok tidak disentuh.
--    Order alur baru tidak ikut: kartu stoknya memakai nomor surat jalan.
-- ---------------------------------------------------------------------
INSERT INTO `surat_jalan` (`company_id`, `no_sj`, `so_id`, `gudang_id`, `tanggal`, `tujuan`, `alamat_proyek`, `armada_id`, `created_by`)
SELECT so.company_id,
       IF(so.no_so LIKE '%/SO/%', REPLACE(so.no_so, '/SO/', '/SJ/'), CONCAT('SJ-', so.no_so)),
       so.id, so.gudang_id, so.tanggal, 'proyek', p.alamat, so.armada_id, so.approved_by
  FROM `sales_orders` so
  JOIN `pelanggan` p ON p.id = so.pelanggan_id
 WHERE so.status = 'selesai'
   AND EXISTS (SELECT 1 FROM `kartu_stok` k WHERE k.company_id = so.company_id AND k.referensi = so.no_so AND k.tipe = 'keluar')
   AND NOT EXISTS (SELECT 1 FROM `surat_jalan` sj WHERE sj.so_id = so.id)
 ORDER BY so.id;

INSERT INTO `surat_jalan_items` (`surat_jalan_id`, `so_item_id`, `produk_id`, `qty`)
SELECT sj.id, i.id, i.produk_id, i.qty
  FROM `surat_jalan` sj
  JOIN `sales_order_items` i ON i.so_id = sj.so_id
 WHERE i.qty > 0
   AND NOT EXISTS (SELECT 1 FROM `surat_jalan_items` x WHERE x.surat_jalan_id = sj.id);

-- qty_kirim selalu = jumlah qty di surat jalan yang masih aktif.
UPDATE `sales_order_items` i
   SET i.qty_kirim = (SELECT COALESCE(SUM(x.qty), 0)
                        FROM `surat_jalan_items` x
                        JOIN `surat_jalan` sj ON sj.id = x.surat_jalan_id AND sj.status = 'aktif'
                       WHERE x.so_item_id = i.id);

-- ---------------------------------------------------------------------
-- 4. Hak akses modul "Surat Jalan"
--    view = lihat & cetak ulang, add = buat, edit = batalkan.
--    Yang sudah diatur lewat menu Role & Hak Akses tidak ditimpa.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `role_permissions` (`role_id`, `module_key`, `can_view`, `can_add`, `can_edit`, `can_delete`)
SELECT `id`, 'surat_jalan', 1,
       IF(`slug` IN ('owner', 'admin', 'gudang'), 1, 0),
       IF(`slug` IN ('owner', 'admin'), 1, 0),
       0
  FROM `roles` WHERE `slug` IN ('owner', 'admin', 'gudang', 'kasir', 'sales');

-- ---------------------------------------------------------------------
-- Cek hasil
-- ---------------------------------------------------------------------
SELECT so.no_so, SUM(i.qty) AS dipesan, SUM(i.qty_kirim) AS terkirim,
       (SELECT GROUP_CONCAT(sj.no_sj) FROM surat_jalan sj WHERE sj.so_id = so.id) AS surat_jalan
  FROM sales_orders so JOIN sales_order_items i ON i.so_id = so.id
 WHERE so.status = 'selesai' GROUP BY so.id ORDER BY so.id DESC LIMIT 50;

SELECT r.name AS role, p.can_view, p.can_add, p.can_edit
  FROM role_permissions p JOIN roles r ON r.id = p.role_id
 WHERE p.module_key = 'surat_jalan';
