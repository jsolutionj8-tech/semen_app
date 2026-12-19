-- =====================================================================
-- Satu perusahaan bisa punya banyak rekening bank.
-- Target: MariaDB 10.4.24
-- Jalankan setelah 12_surat_jalan_partial.sql.
--
-- Rekening pindah dari kolom di `companies` ke tabel `company_rekening`.
-- Kolom lama (nama_bank, no_rekening, nama_pemilik_rekening) tidak dihapus,
-- tetapi tidak dipakai lagi oleh aplikasi. Rekening yang dipilih di order
-- tetap disalin ke sales_orders.bank_*, jadi order lama tidak berubah.
--
-- Aman dijalankan ulang: rekening lama hanya disalin ke perusahaan yang
-- belum punya rekening sama sekali. Backup database lebih dulu.
-- =====================================================================

USE `db_semen_app`;

CREATE TABLE IF NOT EXISTS `company_rekening` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id` INT UNSIGNED NOT NULL,
  `nama_bank` VARCHAR(100) NOT NULL,
  `no_rekening` VARCHAR(50) NOT NULL,
  `nama_pemilik` VARCHAR(150) DEFAULT NULL COMMENT 'atas nama rekening',
  PRIMARY KEY (`id`),
  KEY `company_rekening_company_id_foreign` (`company_id`),
  CONSTRAINT `company_rekening_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `company_rekening` (`company_id`, `nama_bank`, `no_rekening`, `nama_pemilik`)
SELECT c.id, c.nama_bank, c.no_rekening, c.nama_pemilik_rekening
  FROM `companies` c
 WHERE c.nama_bank <> '' AND c.no_rekening <> ''
   AND NOT EXISTS (SELECT 1 FROM `company_rekening` r WHERE r.company_id = c.id);

-- Cek hasil
SELECT c.kode, r.nama_bank, r.no_rekening, r.nama_pemilik
  FROM `companies` c LEFT JOIN `company_rekening` r ON r.company_id = c.id
 ORDER BY c.id, r.id;
