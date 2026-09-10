# Panduan Pengguna

## Login

Buka aplikasi di browser, masukkan username dan password. Bila akun Anda dinonaktifkan oleh administrator, sistem akan menolak login dengan pesan "Akun Anda tidak aktif."

## Peran (Role) Bawaan

| Role    | Cakupan akses bawaan |
|---------|------------------------|
| **Owner** | Akses penuh ke seluruh modul, termasuk manajemen user & hak akses. |
| **Admin** | Sama seperti Owner — akses penuh ke seluruh modul. |
| **Kasir** | Melihat dashboard & produk, mengelola data pelanggan, mengelola order & retur penjualan, melihat piutang, mencatat transaksi kas. |
| **Gudang** | Melihat dashboard, mengelola produk & gudang, mengelola armada, melihat Purchase Order & Order Penjualan, mencatat penerimaan barang, mengelola mutasi stok & stok opname, melihat kartu stok. |
| **Sales** | Melihat dashboard & produk, mengelola data pelanggan, mengelola order & retur penjualan, melihat piutang. |

Hak akses tiap role **dapat diubah** oleh Owner/Admin melalui menu *Pengguna & Hak Akses → Role & Hak Akses → tombol "Hak Akses"* pada role yang dituju. Perubahan berlaku langsung tanpa perlu logout bila role tersebut sedang digunakan oleh user yang login.

Menu sidebar otomatis menyesuaikan — hanya modul yang boleh dilihat oleh role Anda yang akan muncul. Tombol Tambah/Ubah/Hapus pada setiap halaman juga otomatis disembunyikan bila role Anda tidak punya hak tersebut.

## Master Data

Menu *Master Data* berisi lima modul: Produk Semen, Gudang/Cabang, Pelanggan, Supplier/Pabrik, dan Armada & Sopir. Pola penggunaannya sama di kelima modul:

1. **Daftar** — tampil dalam tabel, bisa dicari lewat kotak pencarian di atas tabel.
2. **Tambah** — tombol "Tambah ..." di kanan atas halaman daftar. Kode data (mis. `PRD0001`, `GD001`) dibuat otomatis oleh sistem, tidak perlu diisi manual.
3. **Ubah** — ikon pensil pada baris data.
4. **Hapus** — ikon tempat sampah, akan meminta konfirmasi sebelum data benar-benar dihapus.
5. **Nonaktifkan tanpa menghapus** — gunakan saklar "Aktif" pada form tambah/ubah bila data tidak ingin dihapus permanen (mis. produk yang sudah pernah dipakai di transaksi, setelah modul transaksi tersedia).

## Pembelian

Menu *Pembelian* berisi tiga halaman yang saling terhubung, mengikuti alur pembelian riil:

1. **Purchase Order** — buat PO baru: pilih supplier, gudang tujuan, lalu tambahkan baris produk (qty & harga beli otomatis terisi dari harga beli produk, bisa diubah). PO baru berstatus **Draft** dan masih bisa diubah/dihapus bebas. Tombol **"Kirim ke Supplier"** mengunci PO (status jadi **Dikirim**) dan membukanya untuk diterima.
2. **Penerimaan Barang** — begitu PO berstatus Dikirim, tombol **"Terima Barang"** muncul (di halaman PO maupun daftar Penerimaan Barang). Isi jumlah yang benar-benar diterima per produk — boleh **sebagian** (mis. baru datang 300 dari 500 zak yang dipesan); sisanya bisa diterima lagi nanti lewat PO yang sama. Setiap penerimaan otomatis menambah saldo stok gudang tujuan dan membuat catatan **Hutang Supplier** baru sebesar nilai barang yang diterima (jatuh tempo 30 hari), serta memperbarui status PO: **Diterima Sebagian** bila belum semua item lengkap, **Selesai** bila seluruh qty pesanan sudah diterima.
3. **Hutang Supplier** — daftar seluruh hutang beserta sisa & jatuh tempo (tenggat yang lewat ditandai "Telat"). Buka salah satu untuk **mencatat pembayaran** (bisa dicicil bertahap) — status otomatis berubah dari Belum Lunas → Lunas Sebagian → Lunas sesuai akumulasi pembayaran.

## Penjualan

Menu *Penjualan* berisi tiga halaman, mengikuti alur penjualan riil:

1. **Order Penjualan** — pilih pelanggan, gudang sumber, jenis bayar (**Tunai** atau **Kredit/Tempo**), lalu tambahkan baris produk (harga jual otomatis terisi dari harga jual produk, bisa diubah). Armada pengiriman opsional. Order baru berstatus **Draft** dan masih bebas diubah/dihapus. Tombol **"Proses Order"** mengurangi stok gudang sumber sekaligus — bila stok tidak cukup, sistem menolak dengan pesan yang menyebutkan produk & jumlah kekurangannya, dan tidak ada perubahan yang tersimpan.
   - Order **Tunai** yang diproses langsung berstatus **Selesai**.
   - Order **Kredit** yang diproses otomatis membuat catatan **Piutang Pelanggan** sebesar total order (jatuh tempo 30 hari).
   - Setelah selesai, tombol **"Cetak Invoice"** dan **"Cetak Surat Jalan"** membuka halaman cetak di tab baru (gunakan Ctrl+P / "Simpan sebagai PDF" pada dialog print browser).
2. **Piutang Pelanggan** — daftar piutang dari order kredit beserta sisa & jatuh tempo (tenggat yang lewat ditandai "Telat"). Buka salah satu untuk **mencatat pembayaran** (bisa dicicil) — status berubah otomatis dari Belum Lunas → Lunas Sebagian → Lunas.
3. **Retur Penjualan** — dari halaman detail order yang **Selesai**, tombol **"Buat Retur"** menampilkan tiap produk beserta sisa qty yang boleh diretur (qty terjual dikurangi retur sebelumnya). Retur otomatis mengembalikan stok ke gudang asal, dan bila order-nya kredit, mengurangi nilai piutang terkait.

## Persediaan

Menu *Persediaan* berisi tiga halaman:

1. **Kartu Stok** — saldo stok terkini per gudang per produk (dengan penanda "Stok Menipis" bila sudah di bawah `stok_minimum` produk), dan riwayat mutasi (`Riwayat Mutasi`) yang mencatat setiap pergerakan masuk/keluar/penyesuaian lengkap dengan referensi dokumen sumbernya (no. penerimaan, no. order, no. mutasi, atau no. opname).
2. **Mutasi Stok** — transfer stok antar gudang. Pilih gudang asal & tujuan (harus berbeda) dan baris produk. Mutasi baru berstatus **Draft**; tombol **"Proses Mutasi"** memvalidasi stok gudang asal cukup, lalu memindahkan stok sekaligus (tercatat sebagai barang keluar di gudang asal dan barang masuk di gudang tujuan dengan nomor mutasi yang sama).
3. **Stok Opname** — koreksi stok fisik. Pilih gudang lebih dulu, sistem menampilkan seluruh produk aktif beserta saldo sistemnya; isi hasil hitung fisik per produk (selisih terhitung otomatis di layar). Setelah disimpan, **langsung diterapkan** — tidak ada tahap draft — hanya produk yang selisihnya bukan nol yang mengubah saldo stok & tercatat di kartu stok sebagai "penyesuaian".

**Notifikasi stok minimum** tampil otomatis di **Dashboard** begitu ada kombinasi gudang+produk yang saldonya turun ke atau di bawah `stok_minimum` produk tersebut — tanpa perlu dicek manual.

## Keuangan

Menu *Keuangan → Kas Masuk / Keluar* adalah satu buku kas yang menyatukan seluruh pergerakan uang tunai:

- **Otomatis tercatat** — tidak perlu diinput manual: order penjualan **tunai** yang diproses (Kas Masuk, kategori "Penjualan Tunai"), pembayaran piutang pelanggan (Kas Masuk, "Pembayaran Piutang"), dan pembayaran hutang ke supplier (Kas Keluar, "Pembayaran Hutang"). Baris ini ditandai nomor referensi dari transaksi sumbernya dan tidak bisa dihapus dari halaman Kas.
- **Manual** — tombol "Catat Transaksi" untuk hal di luar transaksi jual-beli, mis. setor modal (Kas Masuk) atau biaya operasional seperti listrik/gaji (Kas Keluar). Hanya baris manual yang bisa dihapus, dan **hanya baris paling akhir** yang boleh dihapus (menjaga saldo berjalan tetap benar).
- Daftar bisa difilter per tipe (Masuk/Keluar) dan rentang tanggal. Kartu **Saldo Kas** juga tampil di Dashboard.

## Laporan

Menu *Laporan* berisi empat halaman, semuanya bersifat lihat-saja (tidak ada tambah/ubah/hapus) dan masing-masing punya form filter periode tanggal (default: awal bulan berjalan s.d. hari ini) di bagian atas:

1. **Penjualan** — filter tambahan: Pelanggan &amp; Produk. Menampilkan kartu ringkasan (total omzet, total qty, jumlah pelanggan bertransaksi), grafik tren omzet harian, dua tabel ringkasan (per pelanggan dan per produk), serta tabel detail tiap baris transaksi. Hanya order berstatus **Selesai** yang dihitung.
2. **Pembelian** — sama polanya dengan Penjualan, filter tambahan: Supplier &amp; Produk. Dihitung dari barang yang **benar-benar diterima** (`Penerimaan Barang`), bukan dari nilai PO yang mungkin belum sepenuhnya datang.
3. **Stok &amp; Mutasi** — filter tambahan: Gudang &amp; Produk. Tabel pertama meringkas total masuk/keluar/penyesuaian dan saldo terakhir per produk+gudang dalam periode; tabel kedua menampilkan riwayat mentah tiap baris kartu stok (referensi dokumen sumbernya ikut ditampilkan).
4. **Laba Rugi** — hanya filter tanggal. Menampilkan rincian bertingkat: Pendapatan Kotor &rarr; dikurangi Retur &rarr; Pendapatan Bersih &rarr; dikurangi HPP &rarr; Laba Kotor &rarr; dikurangi Biaya Operasional &rarr; Laba Bersih. HPP dihitung dari harga beli produk **saat ini** (bukan harga beli historis saat transaksi), dan biaya operasional diambil dari buku Kas kategori "operasional" pada periode yang sama — keduanya dicatat sebagai keterangan di bawah tabel.

**Export** — setiap halaman laporan punya tombol **Excel** dan **PDF** di kanan atas yang mengunduh data sesuai filter yang sedang aktif di layar (bukan seluruh data). File Excel berisi angka mentah (siap diolah lebih lanjut), file PDF sudah diformat rapi siap cetak/kirim.

Hak akses tiap laporan terpisah per halaman (`laporan_penjualan`, `laporan_pembelian`, `laporan_stok`, `laporan_laba_rugi`) — role Kasir/Sales bawaan hanya melihat Laporan Penjualan, role Gudang hanya Laporan Stok &amp; Mutasi, sedangkan Owner/Admin melihat keempatnya.

**Dashboard analitik** — halaman Dashboard menampilkan grafik gabungan tren penjualan, pembelian, dan kas masuk/keluar untuk 6 bulan terakhir, di samping kartu ringkasan master data, notifikasi stok minimum, dan saldo kas yang sudah ada sebelumnya.

## Manajemen User

*Pengguna & Hak Akses → Manajemen User*: menambah/mengubah akun, menetapkan role, dan mengaktifkan/menonaktifkan akun. Saat mengubah user, kolom password boleh dikosongkan bila tidak ingin menggantinya. Anda tidak dapat menghapus akun Anda sendiri yang sedang login.

## Role & Hak Akses

*Pengguna & Hak Akses → Role & Hak Akses*: menambah role baru (mis. "Supervisor Gudang"), lalu mengatur modul mana saja yang boleh diakses beserta aksi apa saja (Lihat/Tambah/Ubah/Hapus) lewat tombol "Hak Akses". Role bawaan (Owner, Admin) tidak dapat dihapus. Role lain hanya bisa dihapus bila sudah tidak ada user yang memakainya.

## Log Aktivitas

*Pengguna & Hak Akses → Log Aktivitas*: mencatat setiap login, logout, serta operasi tambah/ubah/hapus data di seluruh modul, lengkap dengan waktu, username, dan alamat IP. Berguna untuk audit trail bila terjadi selisih data.
