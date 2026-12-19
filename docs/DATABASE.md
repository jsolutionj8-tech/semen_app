# Skema Database — Fondasi

Target database: **MariaDB 10.4.24** (bawaan Laragon). Sumber kebenaran skema ada di [`database/schema.sql`](../database/schema.sql). Dokumen ini menjelaskan relasi dan cara kerja hak aksesnya.

## Pengguna & Hak Akses

**`roles`** — daftar peran (Owner, Admin, Kasir, Gudang, Sales, atau role tambahan yang dibuat sendiri).
- `is_system = 1` menandai role bawaan (Owner, Admin) yang tidak bisa dihapus dari UI.

**`users`** — akun login, terhubung ke `roles.id`. Password disimpan sebagai hash bcrypt (`password_hash`), bukan plain text.

**`role_permissions`** — matriks hak akses per role per modul.
- `module_key` mengacu ke key modul yang didefinisikan di [`application/config/menu.php`](../application/config/menu.php) (mis. `produk`, `gudang`, `user`, `role`, dst).
- Empat kolom boolean: `can_view`, `can_add`, `can_edit`, `can_delete`.
- Saat user login, seluruh permission role-nya dimuat sekali ke session (lihat `Auth::attempt()` di `application/libraries/Auth.php`) — bukan query ulang setiap halaman. Bila hak akses sebuah role diubah, user dengan role yang sedang login akan langsung mendapat permission baru lewat `Auth::refresh_permissions()` (dipanggil otomatis dari `Role::permissions()` bila role yang diedit adalah role milik user yang sedang login).

**`activity_logs`** — jejak audit setiap login, logout, dan operasi tambah/ubah/hapus data. `username` disimpan terpisah dari `user_id` agar log tetap terbaca meskipun user penyebabnya sudah dihapus.

### Menambah modul baru ke sistem hak akses

1. Tambahkan entri baru di `application/config/menu.php` (bagian `$config['menu']`) dengan `key` unik.
2. Tambahkan baris `role_permissions` untuk role yang relevan (lewat UI *Role & Hak Akses → Hak Akses*, tidak perlu SQL manual).
3. Di controller modul baru, panggil `$this->require_permission('key_modul', 'view'|'add'|'edit'|'delete')` sebelum aksi terkait dijalankan.

## Master Data

| Tabel        | Keterangan |
|--------------|------------|
| `produk`     | Jenis, merek, kemasan, satuan, harga beli/jual, dan stok minimum per produk semen. `stok_minimum` akan dipakai modul Persediaan untuk notifikasi stok hampir habis. |
| `gudang`     | Lokasi gudang/cabang. Modul Persediaan & Pembelian akan mereferensikan `gudang.id`. |
| `pelanggan`  | Toko bangunan, proyek, atau perorangan. `limit_kredit` akan dipakai modul Penjualan untuk validasi penjualan kredit/tempo. |
| `supplier`   | Pabrik atau agen semen, sumber pembelian. |
| `armada`     | Kendaraan & sopir pengiriman (opsional, dipakai modul Penjualan/Surat Jalan). |

Semua tabel master memakai kolom `kode` unik yang di-generate otomatis oleh model masing-masing (`generate_kode()`), serta `status` (`active`/`inactive`) untuk soft-disable tanpa harus menghapus data yang mungkin sudah dipakai transaksi.

## Pembelian & Ledger Stok

Sumber kebenaran: [`database/02_pembelian.sql`](../database/02_pembelian.sql). Empat tabel transaksi + dua tabel ledger stok yang dipakai bersama lintas modul.

| Tabel | Keterangan |
|-------|------------|
| `purchase_orders` + `purchase_order_items` | PO ke supplier. Status: `draft → dikirim → diterima_sebagian/selesai` (atau `batal`). `qty_diterima` pada tiap item ter-update otomatis saat barang diterima — status header dihitung ulang dari situ, bukan disetel manual. |
| `penerimaan_barang` + `penerimaan_barang_items` | Pencatatan barang masuk terhadap satu PO, boleh parsial/bertahap. Setiap baris item memicu penambahan `stok`, entri `kartu_stok`, dan kontribusi ke `hutang_supplier` — semua dalam satu transaksi DB (`Penerimaan_model::proses()`). |
| `hutang_supplier` + `pembayaran_hutang` | Satu baris hutang dibuat otomatis per penerimaan barang (`jumlah` = total nilai barang diterima, `jatuh_tempo` = tanggal terima + 30 hari). Pembayaran dicicil lewat `pembayaran_hutang`; `status` (`belum_lunas`/`lunas_sebagian`/`lunas`) dihitung ulang setiap pembayaran masuk. |
| `stok` | Saldo berjalan per `(gudang_id, produk_id)` — satu baris per kombinasi, di-upsert setiap ada pergerakan. Dibaca modul Penjualan (nanti) untuk validasi stok keluar, dan modul Persediaan (nanti) untuk mutasi antar gudang & stok opname. |
| `kartu_stok` | Ledger historis tiap pergerakan (`tipe`: masuk/keluar/penyesuaian) lengkap dengan `saldo_akhir` dan `referensi` (no. dokumen sumber) — dasar untuk laporan kartu stok. |

Hak akses baru: `purchase_order`, `penerimaan_barang`, `hutang_supplier`, `stok` — didaftarkan di `application/config/menu.php` grup **Pembelian**. Role **Gudang** diberi akses lihat PO + tambah penerimaan barang + lihat stok, tapi tidak ke hutang supplier (domain finance/owner).

## Penjualan

Sumber kebenaran: [`database/03_penjualan.sql`](../database/03_penjualan.sql). Order di-approve secara utuh (kas/piutang), lalu barang dikirim bertahap lewat surat jalan ([`database/12_surat_jalan_partial.sql`](../database/12_surat_jalan_partial.sql)). Stok keluar saat surat jalan dibuat.

| Tabel | Keterangan |
|-------|------------|
| `sales_orders` + `sales_order_items` | Order ke pelanggan dari satu gudang sumber. Status: `draft → selesai` (atau `batal`, hanya dari draft). `jenis_bayar` (`tunai`/`transfer`/`kredit`) menentukan apakah piutang dibuat (kredit) atau kas masuk dicatat (tunai/transfer) saat diproses; untuk transfer, rekening tujuan dari `companies` disalin ke `bank_nama`, `bank_no_rekening`, `bank_atas_nama`. `qty_kirim` = total qty di surat jalan aktif; `qty_tutup` = sisa yang tidak jadi dikirim dan sudah dikeluarkan dari `qty`. Diskon per baris di `sales_order_items.diskon` (Rupiah); `ppn_persen`, `biaya_lain`, `no_po` di header; total = (Σ qty×harga − Σ diskon) × (1 + ppn%) + biaya_lain (PPN dibulatkan ke rupiah). Omzet laporan = Σ qty×harga − Σ diskon. Approve (hak modul `approval_penjualan`) mengisi `approved_by`/`approved_at`. `qty_retur` pada tiap item naik otomatis saat ada retur. |
| `surat_jalan` + `surat_jalan_items` | Dokumen pengiriman dari satu order, boleh lebih dari satu per order. Dibuat: `stok` keluar + `kartu_stok` (referensi `no_sj`) + `qty_kirim` naik. Status `aktif → batal`; batal mengembalikan semuanya. |
| `piutang_pelanggan` + `pembayaran_piutang` | Satu baris piutang dibuat otomatis saat order **kredit** diproses (`jumlah` = total order, `jatuh_tempo` = +30 hari) — polanya identik dengan `hutang_supplier` di modul Pembelian. Dicicil lewat `pembayaran_piutang`. |
| `retur_penjualan` + `retur_penjualan_items` | Retur terhadap satu order yang sudah **selesai**, boleh parsial per produk (dibatasi `qty_kirim − qty_retur`). Setiap retur mengembalikan `stok` (+`kartu_stok` tipe masuk) dan, bila order asalnya kredit, mengurangi `jumlah` pada `piutang_pelanggan` terkait. |

**Approve** (`SalesOrder_model::proses()`): order menjadi `selesai` dan `piutang_pelanggan` (kredit) atau `kas` masuk (tunai/transfer) tercatat penuh; stok tidak berubah. **Surat jalan** (`SuratJalan_model::buat()` / `batal()`) menggeser stok, boleh minus. **Tutup sisa** (`SalesOrder_model::tutup_sisa()`): `qty` tiap baris menjadi `qty_kirim`, diskon baris proporsional, selisih nilai mengurangi piutang dan kelebihan bayar dicatat sebagai kas keluar `pengembalian_penjualan`; bila belum ada yang dikirim order menjadi `batal`. Ketiga operasi surat jalan/tutup sisa mengunci baris `companies` supaya berjalan bergantian.

Invoice **bukan tabel terpisah**: halaman cetak (`sales_order/invoice.php`) merender data `sales_orders` apa adanya. Surat jalan dicetak dari dokumennya sendiri (`surat_jalan/cetak.php`). Keduanya dicetak lewat dialog print browser (Ctrl+P / Simpan sebagai PDF).

Hak akses baru: `sales_order`, `piutang_pelanggan`, `retur_penjualan`. Kasir & Sales mendapat akses penuh order+retur tapi hanya lihat piutang; Gudang lihat order dan membuat surat jalan. Modul `surat_jalan`: view = lihat & cetak ulang, add = buat, edit = batalkan.

## Persediaan Lanjutan

Sumber kebenaran: [`database/04_persediaan.sql`](../database/04_persediaan.sql). Kedua fitur ini murni memindahkan/mengoreksi saldo `stok` yang sudah ada — tidak ada tabel baru untuk stok itu sendiri, keduanya menulis ke `stok` + `kartu_stok` yang sama dipakai Pembelian &amp; Penjualan.

| Tabel | Keterangan |
|-------|------------|
| `mutasi_stok` + `mutasi_stok_items` | Transfer antar gudang. Status: `draft → selesai` (atau `batal`, hanya dari draft) — pola identik dengan Order Penjualan (diproses utuh, divalidasi kecukupan stok gudang asal dulu, bukan bertahap). Satu baris item menghasilkan **dua** entri `kartu_stok`: `keluar` di gudang asal, `masuk` di gudang tujuan, dengan `referensi` yang sama. |
| `stok_opname` + `stok_opname_items` | Penyesuaian stok fisik per gudang. Tidak berstatus draft — begitu disimpan, langsung diterapkan (`StokOpname_model::proses()`) dalam satu transaksi. Tiap baris menyimpan `qty_sistem` (saldo saat opname dibuat), `qty_fisik` (hasil hitung), dan `selisih`; hanya baris dengan selisih &ne; 0 yang menulis ke `stok` (di-set langsung ke `qty_fisik`, bukan ditambah/dikurangi) dan `kartu_stok` (tipe `penyesuaian`). |

**Notifikasi stok minimum** bukan tabel — `Stok_model::get_low_stock()` membandingkan `stok.qty` terhadap `produk.stok_minimum` langsung via query (`WHERE stok.qty <= produk.stok_minimum`), ditampilkan sebagai kartu peringatan di Dashboard dan badge "Stok Menipis" di halaman Kartu Stok. Threshold-nya adalah kolom `stok_minimum` yang sudah ada di `produk` sejak fondasi.

Hak akses baru: `mutasi_stok`, `stok_opname`. Keduanya didaftarkan di `application/config/menu.php` grup **Persediaan** bersama `stok` (Kartu Stok, yang sebelumnya berada di grup Pembelian — dipindah karena secara konsep memang milik Persediaan; `module_key`-nya tidak berubah jadi tidak perlu migrasi data). Role **Gudang** mendapat akses penuh operasional (view/add/edit) di kedua modul, konsisten dengan perannya di Pembelian.

## Keuangan

Sumber kebenaran: [`database/05_keuangan.sql`](../database/05_keuangan.sql). Satu tabel saja — bukan `kas_masuk`/`kas_keluar` terpisah seperti draf rencana awal, melainkan satu buku kas (`kas`) dengan kolom `tipe` (`masuk`/`keluar`), karena keduanya perlu berbagi satu urutan `saldo_akhir` yang berjalan.

| Tabel | Keterangan |
|-------|------------|
| `kas` | Buku kas tunggal. `saldo_akhir` adalah saldo berjalan (running balance) — dihitung ulang setiap baris baru lewat `Kas_model::catat()`, bukan disimpan sebagai total terpisah. `referensi` diisi otomatis (`no_so`/`no_piutang`/`no_hutang`) untuk baris yang dibuat sistem, `NULL` untuk input manual. |

**Tiga baris kode di model lain dipanggil otomatis** — inilah bagian paling penting dari modul ini, bukan tabelnya sendiri:
- `SalesOrder_model::proses()` — order **tunai** yang diproses memanggil `Kas_model::catat('masuk', 'penjualan_tunai', ...)` (order kredit tetap membuat `piutang_pelanggan` seperti sebelumnya, tidak keduanya).
- `PiutangPelanggan_model::bayar()` — tiap pembayaran piutang memanggil `Kas_model::catat('masuk', 'pembayaran_piutang', ...)`.
- `HutangSupplier_model::bayar()` — tiap pembayaran hutang memanggil `Kas_model::catat('keluar', 'pembayaran_hutang', ...)`.

Ketiganya dipanggil **di dalam** transaksi DB (`trans_start()`/`trans_complete()`) milik masing-masing model, jadi baris `kas` ikut rollback bila ada langkah lain yang gagal — tidak pernah tercatat kas tanpa transaksi sumbernya, atau sebaliknya.

Input manual (mis. setor modal, biaya operasional) tersedia lewat halaman Kas sendiri, dengan `referensi = NULL`. Karena `saldo_akhir` adalah rantai berjalan, penghapusan **hanya diizinkan untuk baris paling akhir** (`MAX(id)`) — menghapus baris di tengah akan membuat semua `saldo_akhir` sesudahnya salah, jadi `Kas::delete()` menolak selain baris terakhir, dan menolak baris manapun yang punya `referensi` (harus dikoreksi lewat pembatalan transaksi sumbernya, bukan dihapus langsung dari sini).

Hak akses baru: `kas`. Kasir mendapat lihat+tambah (mencatat kas harian) tapi tidak hapus; hapus hanya untuk Owner/Admin.

## Laporan & Export

Sumber kebenaran: [`database/06_laporan.sql`](../database/06_laporan.sql). Tidak ada tabel baru — modul ini murni query baca (`SELECT ... JOIN ... GROUP BY`) terhadap tabel yang sudah ada di modul Penjualan, Pembelian, Persediaan, dan Keuangan. Migrasi `06_laporan.sql` hanya menambahkan baris `role_permissions` untuk empat module_key baru.

| Laporan | Sumber data | Method di `Laporan_model` |
|---------|-------------|----------------------------|
| Penjualan (per periode/pelanggan/produk) | `sales_orders` + `sales_order_items` (status `selesai`) | `penjualan()`, `penjualan_per_pelanggan()`, `penjualan_per_produk()`, `tren_penjualan()` |
| Pembelian (per periode/supplier/produk) | `penerimaan_barang` + `penerimaan_barang_items` | `pembelian()`, `pembelian_per_supplier()`, `pembelian_per_produk()`, `tren_pembelian()` |
| Stok & Mutasi | `kartu_stok` (ledger yang sama dipakai Pembelian/Penjualan/Persediaan) | `stok_mutasi()` (ringkasan per produk+gudang), `kartu_stok_detail()` (baris mentah) |
| Laba Rugi sederhana | `sales_order_items` + `produk.harga_beli` (HPP) + `retur_penjualan_items` + `kas` (biaya operasional) | `laba_rugi()` |
| Tren Dashboard (6 bulan) | Gabungan `sales_orders`, `penerimaan_barang`, `kas`, dikelompokkan per bulan | `tren_bulanan()` |

Catatan penting soal akurasi angka:
- **HPP pada Laba Rugi dihitung dari `produk.harga_beli` saat ini**, bukan harga beli historis saat transaksi terjadi — bila harga beli produk pernah diedit setelah suatu penjualan tercatat, laba rugi periode lampau akan ikut bergeser mengikuti harga terbaru. Ini keputusan desain sadar (kesederhanaan) sesuai cakupan awal modul ("laba rugi sederhana"), bukan bug.
- **Biaya operasional** hanya mengambil baris `kas` dengan `tipe = 'keluar'` DAN `kategori = 'operasional'` — kas keluar kategori lain (mis. pembayaran hutang) sengaja tidak dihitung ganda karena sudah tercermin di HPP/pembelian.
- Semua query laporan memfilter status transaksi yang relevan (`sales_orders.status = 'selesai'`, dst.) sehingga draft/batal tidak ikut terhitung.

**Export Excel/PDF** dilayani oleh satu library generik, [`application/libraries/Report_exporter.php`](../application/libraries/Report_exporter.php), dipakai bersama oleh keempat laporan lewat `Laporan::export_excel($jenis)` / `Laporan::export_pdf($jenis)` (`$jenis`: `penjualan`/`pembelian`/`stok`/`laba_rugi`). Filter query string pada URL laporan yang sedang dibuka (tanggal, pelanggan, dsb.) ikut dibawa ke export, sehingga file yang diunduh selalu konsisten dengan apa yang sedang ditampilkan di layar. Dependency: `phpoffice/phpspreadsheet` (Excel) dan `dompdf/dompdf` (PDF) via Composer — lihat [`composer.json`](../composer.json). Folder `vendor/` disertakan di repo agar tidak wajib menjalankan `composer install` saat instalasi baru.

Hak akses baru: `laporan_penjualan`, `laporan_pembelian`, `laporan_stok`, `laporan_laba_rugi` — hanya kolom `can_view` yang relevan (laporan bersifat baca-saja, tidak ada tambah/ubah/hapus). Kasir & Sales hanya mendapat `laporan_penjualan` (relevan dengan pekerjaan mereka); Gudang hanya `laporan_stok`; Owner/Admin mendapat akses penuh ke seluruh laporan.

**Dashboard analitik** (`Dashboard::index()`) menambahkan grafik tren 6 bulan terakhir (penjualan, pembelian, kas masuk/keluar) dari `Laporan_model::tren_bulanan()`, ditampilkan hanya bila user punya akses lihat ke minimal salah satu dari `laporan_penjualan`/`laporan_pembelian`/`kas`.

## Multi Perusahaan

Sumber kebenaran: [`database/07_multi_company.sql`](../database/07_multi_company.sql). Aplikasi dipakai bersama oleh beberapa badan usaha (CV MBI, PT ANS, PT LIA, PAL JAYA) dalam **satu database**.

**Prinsip pemisahan data**

| Jenis data | Kepemilikan | Contoh tabel |
|------------|-------------|--------------|
| Master | **Dipakai bersama** semua perusahaan (tanpa `company_id`) | `produk`, `gudang`, `pelanggan`, `supplier`, `armada`, `roles` |
| Transaksi, stok, kas | **Milik satu perusahaan** (kolom `company_id` wajib) | `purchase_orders`, `penerimaan_barang`, `hutang_supplier`, `sales_orders`, `piutang_pelanggan`, `retur_penjualan`, `mutasi_stok`, `stok_opname`, `stok`, `kartu_stok`, `kas` |
| Log | Per perusahaan (boleh `NULL` untuk login sebelum memilih PT) | `activity_logs` |

Tabel detail (`*_items`, `pembayaran_*`) tidak diberi `company_id` — kepemilikannya mengikuti header-nya, dan header selalu diambil lewat query yang sudah di-scope.

**`companies`** — master perusahaan. `kode` (maks. 5 karakter, unik) dipakai sebagai awalan nomor dokumen; `nama` = nama singkat di aplikasi; `nama_lengkap`, `alamat`, `telepon`, `npwp` dipakai di kop invoice/surat jalan dan laporan. Kolom `nama_bank`, `no_rekening`, `nama_pemilik_rekening` adalah peninggalan lama dan tidak dipakai lagi (lihat `company_rekening`). Perusahaan tidak bisa dihapus (menjadi pemilik data transaksi), cukup dinonaktifkan.

**`company_rekening`** — rekening bank perusahaan, boleh banyak per perusahaan (`company_id`, `nama_bank`, `no_rekening`, `nama_pemilik`); lihat [`database/13_rekening_perusahaan_banyak.sql`](../database/13_rekening_perusahaan_banyak.sql). Rekening yang dipilih di order penjualan disalin ke `sales_orders.bank_*`, bukan direferensikan.

**`user_companies`** — akses user ke perusahaan beserta **role per perusahaan** (`user_id`, `company_id`, `role_id`, unik per pasangan user+PT). Satu staf bisa menjadi Kasir di CV MBI sekaligus Gudang di PT ANS.

**`users.is_super_admin`** — super admin otomatis bisa masuk ke semua perusahaan aktif memakai role di `users.role_id`, mengelola Master Perusahaan, dan melihat laporan/dashboard konsolidasi. Untuk user biasa, `users.role_id` hanya berisi role di perusahaan pertamanya (informasi, tidak dipakai untuk hak akses).

**Stok per perusahaan** — karena gudang dipakai bersama, saldo dicatat per `(company_id, gudang_id, produk_id)` (unique key). Satu gudang fisik bisa berisi stok milik beberapa perusahaan dengan saldo terpisah. Semua perubahan saldo stok lewat `Stok_model::geser()` / `set_qty()` / `catat_kartu()` agar `company_id` selalu benar.

**Unique key per perusahaan** — semua nomor dokumen kini unik per `(company_id, no_...)`, bukan global.

**Penomoran dokumen** — `KODE/JENIS/YYMM/urut`, urut ulang tiap bulan per perusahaan per jenis (`MY_Model::generate_doc_no()`):

| Dokumen | Jenis | Contoh |
|---------|-------|--------|
| Purchase Order | `PO` | `MBI/PO/2612/0001` |
| Penerimaan Barang | `GR` | `MBI/GR/2612/0001` |
| Hutang Supplier | `HT` | `MBI/HT/2612/0001` |
| Order Penjualan | `SO` | `ANS/SO/2612/0001` |
| Piutang Pelanggan | `PIU` | `ANS/PIU/2612/0001` |
| Retur Penjualan | `RET` | `ANS/RET/2612/0001` |
| Mutasi Stok | `MT` | `LIA/MT/2612/0001` |
| Stok Opname | `OP` | `LIA/OP/2612/0001` |
| Kas | `KAS` | `PAL/KAS/2612/0001` |
| Transfer Antar PT | `TRF` | `MBI/TRF/2612/0001` (prefix PT pengirim) |
| Tagihan Antar PT | `TAG` | `MBI/TAG/2612/0001` (prefix PT pengirim) |

Dokumen yang terbit sebelum migrasi tetap memakai format lama (mis. `SO20260001`) dan menjadi milik CV MBI.

**Cara scoping di kode**

- Session menyimpan `company_id` aktif; `active_company_id()` (helper) membacanya. `Auth_Controller` memaksa user memilih perusahaan dulu (`login/pilih-perusahaan`), dan `Login::masuk($id)` memvalidasi akses lalu memuat ulang role & permission untuk perusahaan tujuan.
- Model transaksi men-set `protected $company_scoped = true;` — semua CRUD generik di `MY_Model` (`get`, `get_all`, `update`, `delete`, `count_all`, `code_exists`) otomatis menambah `WHERE company_id = <aktif>`, dan `insert` otomatis mengisi `company_id`. `update` membuang `company_id` dari data agar dokumen tidak bisa dipindah perusahaan.
- **Query custom wajib memanggil `$this->scope('nama_tabel')`** sendiri. Akses ke dokumen perusahaan lain lewat URL menghasilkan 404 karena query tidak menemukannya.
- Form penerimaan barang & retur memvalidasi ulang `po_item_id` / `so_item_id` di server (harus milik dokumen yang sedang diproses), sehingga item dari dokumen/perusahaan lain tidak bisa disisipkan.

**Menambah tabel transaksi baru**: beri kolom `company_id INT UNSIGNED NOT NULL` + FK ke `companies`, set `$company_scoped = true` di model, dan pastikan setiap query custom memanggil `scope()`.

## Transfer & Tagihan Antar PT

Sumber kebenaran: [`database/08_transfer_antar_pt.sql`](../database/08_transfer_antar_pt.sql).

| Tabel | Keterangan |
|-------|------------|
| `transfer_antar_pt` | Header transfer: `company_asal_id` + `gudang_asal_id` → `company_tujuan_id` + `gudang_tujuan_id` (gudang boleh sama), `jatuh_tempo_hari`, `status` (`draft`/`selesai`/`batal`). Dimiliki PT asal. |
| `transfer_antar_pt_items` | Produk, qty, dan `harga` transfer per satuan (default harga beli produk, bisa diubah). |
| `tagihan_antar_pt` | Satu tagihan per transfer. Dibaca sebagai **piutang** oleh `company_asal_id` dan **hutang** oleh `company_tujuan_id`. |
| `pembayaran_tagihan_antar_pt` | Riwayat pelunasan (boleh dicicil). |

Alur (`TransferAntarPt_model::proses()`, satu transaksi database):
1. Validasi stok PT asal di gudang asal cukup.
2. Stok PT asal **keluar** dan stok PT tujuan **masuk**; `kartu_stok` dicatat di kedua perusahaan dengan referensi `no_transfer` yang sama.
3. Terbit `tagihan_antar_pt` sebesar Σ qty × harga, jatuh tempo = tanggal + `jatuh_tempo_hari`.
4. Status transfer → `selesai` (tidak bisa dibatalkan setelah diproses).

Pelunasan (`TagihanAntarPt_model::bayar()`) boleh dicatat dari sisi PT mana pun yang terlibat dan otomatis menulis **kas keluar** di PT tujuan (kategori `pembayaran_hutang_antar_pt`) serta **kas masuk** di PT asal (kategori `penerimaan_piutang_antar_pt`).

Visibilitas: PT asal melihat & mengelola transfernya sejak draft; PT tujuan hanya melihat transfer yang sudah diproses (tidak bisa mengubah). Perusahaan lain tidak melihat sama sekali.

Hak akses baru: `transfer_antar_pt` (Owner/Admin penuh, Gudang lihat+tambah+ubah) dan `tagihan_antar_pt` (Owner/Admin/Kasir lihat + catat pelunasan).

## Laporan Konsolidasi

`Laporan_model` menerima daftar perusahaan lewat `set_companies($ids)`; tanpa itu laporan memakai perusahaan aktif. Controller `Laporan` membaca parameter `?pt=`:

| `pt` | Cakupan | Siapa |
|------|---------|-------|
| (kosong) | Perusahaan aktif | Semua user |
| `{id}` | Satu perusahaan tertentu | Super admin |
| `all` | Semua perusahaan aktif (konsolidasi) | Super admin |

User biasa selalu dikunci ke perusahaan aktif meskipun mengirim `?pt=all`.

**Laba rugi & transfer antar PT** — bagi PT pengirim, transfer dihitung sebagai *Penjualan Antar PT* (pendapatan = harga transfer, HPP = qty × harga beli produk). Pada konsolidasi, transfer yang asal **dan** tujuannya sama-sama tercakup **dieliminasi** (`_transfer_keluar()` hanya menghitung transfer ke PT di luar cakupan), sehingga laba grup tidak menggelembung oleh penjualan internal. `laba_rugi_per_company()` menyajikan kolom tiap PT + kolom konsolidasi.

Dashboard super admin menampilkan `ringkasan_perusahaan()`: omzet bulan berjalan, saldo kas, piutang/hutang dagang, piutang/hutang antar PT, dan nilai stok (qty × harga beli) per perusahaan.

Export Excel/PDF mencantumkan nama perusahaan (atau "Konsolidasi …") di subjudul, plus kolom `PT` pada laporan detail bila konsolidasi.

## Kredensial Default

- Database: `db_semen_app`
- User awal: `admin` / `admin123` (role **Owner**, **Super Admin** — akses semua perusahaan) — wajib diganti setelah login pertama.
