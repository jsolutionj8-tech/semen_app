# Material Management — Sistem Informasi Manajemen Distribusi Semen

Sistem informasi terpusat berbasis web untuk mencatat transaksi penjualan, pembelian, dan mutasi stok semen, serta memantau piutang pelanggan dan hutang ke supplier/pabrik.

Dokumen ini mencakup fondasi sistem yang sudah dibangun (autentikasi, hak akses, master data) dan modul transaksi yang akan menyusul.

## Teknologi

| Komponen     | Keterangan                                   |
|--------------|-----------------------------------------------|
| Framework    | CodeIgniter 3.1.13 (PHP)                      |
| Database     | MariaDB 10.4.24 (bawaan Laragon, driver `mysqli`) |
| Frontend     | Bootstrap 5 + Bootstrap Icons (layout custom bergaya Kanakku), Chart.js untuk grafik |
| Export       | PhpSpreadsheet (Excel) + Dompdf (PDF) via Composer, dipakai modul Laporan |
| Autentikasi  | Session-based, password di-hash dengan bcrypt |
| Hak Akses    | RBAC berjenjang per modul (lihat/tambah/ubah/hapus) |

CodeIgniter 3.1.13 resmi mendukung hingga PHP 8.1, tapi aplikasi ini sudah diuji dan **berjalan normal di PHP 8.3.30** (versi aktif Apache Laragon saat ini) — `index.php` sudah disesuaikan agar deprecation notice dynamic property khas PHP 8.2+ tidak tampil ke layar. PHP 7.4.33 juga tersedia di Laragon bila Anda ingin memakai versi yang paling sesuai dukungan resmi CI3.

## Instalasi (Laragon)

1. **Set PHP aktif** — buka Laragon → menu PHP → pilih `7.4.33` (atau versi 8.1 bila sudah di-download penuh).
2. **Buat database** — jalankan `database/schema.sql`, `02_pembelian.sql`, `03_penjualan.sql`, `04_persediaan.sql`, `05_keuangan.sql`, `06_laporan.sql`, `07_multi_company.sql`, lalu `08_transfer_antar_pt.sql` **secara berurutan**, melalui HeidiSQL/phpMyAdmin bawaan Laragon, atau via CLI (memakai client MariaDB dari Laragon):
   ```
   "C:\laragon\bin\mysql\mariadb-10.4.24-winx64\bin\mysql.exe" -u root < database/schema.sql
   "C:\laragon\bin\mysql\mariadb-10.4.24-winx64\bin\mysql.exe" -u root < database/02_pembelian.sql
   "C:\laragon\bin\mysql\mariadb-10.4.24-winx64\bin\mysql.exe" -u root < database/03_penjualan.sql
   "C:\laragon\bin\mysql\mariadb-10.4.24-winx64\bin\mysql.exe" -u root < database/04_persediaan.sql
   "C:\laragon\bin\mysql\mariadb-10.4.24-winx64\bin\mysql.exe" -u root < database/05_keuangan.sql
   "C:\laragon\bin\mysql\mariadb-10.4.24-winx64\bin\mysql.exe" -u root < database/06_laporan.sql
   "C:\laragon\bin\mysql\mariadb-10.4.24-winx64\bin\mysql.exe" -u root < database/07_multi_company.sql
   "C:\laragon\bin\mysql\mariadb-10.4.24-winx64\bin\mysql.exe" -u root < database/08_transfer_antar_pt.sql
   ```
   `schema.sql` membuat database `db_semen_app` beserta fondasi (role, user admin, master data). `02_pembelian.sql` menambahkan tabel Purchase Order, Penerimaan Barang, Hutang Supplier, dan ledger stok. `03_penjualan.sql` menambahkan Order Penjualan, Piutang Pelanggan, dan Retur Penjualan. `04_persediaan.sql` menambahkan Mutasi Stok dan Stok Opname. `05_keuangan.sql` menambahkan buku Kas Masuk/Keluar. `06_laporan.sql` hanya menambahkan hak akses modul Laporan (tidak ada tabel baru — lihat [docs/DATABASE.md](docs/DATABASE.md)). `07_multi_company.sql` mengaktifkan **multi perusahaan**: tabel `companies` (CV MBI, PT ANS, PT LIA, PAL JAYA) dan `user_companies` (akses + role user per perusahaan), kolom `company_id` di seluruh tabel transaksi/stok/kas, dan memindahkan seluruh data lama ke CV MBI. User `admin` dijadikan Super Admin. `08_transfer_antar_pt.sql` menambahkan Transfer Stok Antar PT beserta hutang/piutang antar PT.
3. **Cek koneksi database** — sudah dikonfigurasi di [application/config/database.php](application/config/database.php) (host `localhost`, user `root`, password kosong, database `db_semen_app`). Sesuaikan bila kredensial MySQL Anda berbeda.
4. **Dependency PHP (Composer)** — folder `vendor/` (PhpSpreadsheet + Dompdf, dipakai modul Laporan untuk export Excel/PDF) sudah disertakan di repo, jadi langkah ini opsional. Bila `vendor/` tidak ada atau ingin memperbarui dependency, jalankan `composer install` memakai PHP ≥7.4 (mis. PHP 8.3 bawaan Laragon):
   ```
   "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" C:\ProgramData\ComposerSetup\bin\composer.phar install --no-dev
   ```
5. **Akses aplikasi** — buka `http://semen_app.test/` (Laragon auto-vhost) atau `http://localhost/semen_app/`.
6. **Login default**:
   - Username: `admin`
   - Password: `admin123`

   ⚠️ **Segera ganti password ini** setelah login pertama melalui menu *Pengguna & Hak Akses → Manajemen User*.

Aplikasi menggunakan clean URL (`.htaccess` + `mod_rewrite`). Pastikan modul `mod_rewrite` Apache aktif dan `AllowOverride All` berlaku pada folder project (bawaan Laragon sudah demikian).

## Struktur Folder

```
semen_app/
├── application/
│   ├── config/          konfigurasi (database, routes, menu sidebar, dll.)
│   ├── controllers/      Login, Dashboard, Produk, Gudang, Pelanggan, Supplier, Armada, User, Role, Log,
│   │                     Purchase_order, Penerimaan_barang, Hutang_supplier, Stok,
│   │                     Sales_order, Piutang_pelanggan, Retur_penjualan,
│   │                     Mutasi_stok, Stok_opname, Kas, Laporan
│   ├── core/             MY_Controller (Auth_Controller), MY_Model (CRUD generik)
│   ├── libraries/        Auth.php (session login + RBAC), Report_exporter.php (export Excel/PDF)
│   ├── models/           model per modul (extends MY_Model)
│   └── views/            layouts/ (header, sidebar, footer) + view per modul
├── assets/
│   ├── css/style.css     tema admin bergaya Kanakku (sidebar gelap, aksen oranye)
│   └── js/app.js         toggle sidebar
├── database/
│   ├── schema.sql          skema fondasi + seed data awal
│   ├── 02_pembelian.sql    tambahan tabel modul Pembelian & ledger stok
│   ├── 03_penjualan.sql    tambahan tabel modul Penjualan (order, piutang, retur)
│   ├── 04_persediaan.sql   tambahan tabel Mutasi Stok & Stok Opname
│   ├── 05_keuangan.sql     tambahan tabel Kas Masuk/Keluar
│   ├── 06_laporan.sql      tambahan hak akses modul Laporan (tidak ada tabel baru)
│   ├── 07_multi_company.sql  multi perusahaan (companies, user_companies, company_id)
│   └── 08_transfer_antar_pt.sql  transfer stok & hutang/piutang antar PT
├── vendor/                 dependency Composer (PhpSpreadsheet, Dompdf) — lihat composer.json
└── system/                 core framework CodeIgniter 3 (jangan diubah manual)
```

Jalankan kedelapan file SQL secara berurutan (`schema.sql` → `02_pembelian.sql` → `03_penjualan.sql` → `04_persediaan.sql` → `05_keuangan.sql` → `06_laporan.sql` → `07_multi_company.sql` → `08_transfer_antar_pt.sql`) saat instalasi baru.

## Status Modul

| Modul                                             | Status              |
|----------------------------------------------------|---------------------|
| Autentikasi & Hak Akses Berjenjang                  | ✅ Selesai           |
| Master Data (Produk, Gudang, Pelanggan, Supplier, Armada) | ✅ Selesai    |
| Manajemen User & Role                               | ✅ Selesai           |
| Log Aktivitas Pengguna                              | ✅ Selesai           |
| Pembelian (PO, Penerimaan Barang, Hutang Supplier)  | ✅ Selesai           |
| Penjualan (Order, Invoice, Surat Jalan, Retur, Piutang) | ✅ Selesai       |
| Persediaan Lanjutan (Mutasi Antar Gudang, Stok Opname, Notifikasi Stok Minimum) | ✅ Selesai |
| Keuangan (Kas Masuk/Keluar, terintegrasi otomatis dengan Penjualan & Pembelian) | ✅ Selesai |
| Laporan & Dashboard Analitik, Export Excel/PDF      | ✅ Selesai           |

Seluruh cakupan modul awal sudah selesai. Detail arsitektur database & hak akses ada di [docs/DATABASE.md](docs/DATABASE.md). Panduan penggunaan per peran ada di [docs/PANDUAN_PENGGUNA.md](docs/PANDUAN_PENGGUNA.md).

## Keamanan — Catatan Pengembangan Lanjutan

Fondasi ini berfokus pada fungsi inti. Sebelum go-live produksi, pertimbangkan hardening berikut:
- Aktifkan `$config['csrf_protection']` di `application/config/config.php` (saat ini dimatikan agar form sederhana selama tahap pengembangan).
- Set `ENVIRONMENT` di `index.php` ke `production` agar error PHP tidak tampil ke publik.
- Gunakan HTTPS dan set `$config['cookie_secure'] = TRUE`.
- Ganti `encryption_key` di `application/config/config.php` dengan key unik milik Anda sendiri.
