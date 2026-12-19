# Panduan Pengguna

## Login

Buka aplikasi di browser, masukkan username dan password. Bila akun Anda dinonaktifkan oleh administrator, sistem akan menolak login dengan pesan "Akun Anda tidak aktif." Akun yang belum ditugaskan ke perusahaan mana pun juga ditolak.

## Memilih & Mengganti Perusahaan

Aplikasi ini dipakai bersama oleh beberapa perusahaan: **CV MBI, PT ANS, PT LIA, dan PAL JAYA**. Setiap transaksi, stok, dan kas tercatat **per perusahaan** dan tidak tercampur.

- **Setelah login** — bila Anda punya akses ke lebih dari satu perusahaan, muncul halaman *Pilih Perusahaan*. Bila hanya satu, Anda langsung masuk.
- **Perusahaan aktif** selalu tampil di kanan atas (ikon gedung + nama perusahaan). Semua yang Anda lihat dan input (order, PO, stok, kas, laporan) berlaku untuk perusahaan itu.
- **Ganti perusahaan** — klik nama perusahaan di kanan atas lalu pilih perusahaan lain. Menu dan tombol otomatis menyesuaikan role Anda di perusahaan tujuan (mis. Anda bisa Kasir di CV MBI tetapi Gudang di PT ANS).
- **Master data dipakai bersama** — Produk, Gudang, Pelanggan, Supplier, dan Armada sama untuk semua perusahaan; cukup diinput sekali.
- **Stok per perusahaan** — satu gudang fisik bisa menyimpan stok beberapa perusahaan; saldo masing-masing terpisah. Stok PT lain tidak bisa dipakai untuk order Anda — pindahkan dulu lewat **Transfer Antar PT**.
- **Nomor dokumen** diawali kode perusahaan, mis. `MBI/SO/2612/0001` (CV MBI, Order Penjualan, Desember 2026, urutan ke-1). Urutan dimulai ulang tiap bulan per perusahaan.

## Peran (Role) Bawaan

| Role    | Cakupan akses bawaan |
|---------|------------------------|
| **Owner** | Akses penuh ke seluruh modul, termasuk manajemen user & hak akses. |
| **Admin** | Sama seperti Owner — akses penuh ke seluruh modul. |
| **Kasir** | Melihat dashboard & produk, mengelola data pelanggan, mengelola order & retur penjualan, melihat piutang, mencatat transaksi kas, mencatat pelunasan hutang/piutang antar PT. |
| **Gudang** | Melihat dashboard, mengelola produk & gudang, mengelola armada, melihat Purchase Order & Order Penjualan, membuat surat jalan, mencatat penerimaan barang, mengelola mutasi stok, stok opname & transfer antar PT, melihat kartu stok. |
| **Sales** | Melihat dashboard & produk, mengelola data pelanggan, mengelola order & retur penjualan, melihat piutang. |

Role berlaku **per perusahaan** — satu user bisa memegang role berbeda di tiap perusahaan (lihat *Manajemen User*). Hak akses tiap role **dapat diubah** oleh Owner/Admin melalui menu *Pengguna & Hak Akses → Role & Hak Akses → tombol "Hak Akses"* pada role yang dituju. Perubahan berlaku langsung tanpa perlu logout bila role tersebut sedang digunakan oleh user yang login.

Menu sidebar otomatis menyesuaikan — hanya modul yang boleh dilihat oleh role Anda yang akan muncul. Tombol Tambah/Ubah/Hapus pada setiap halaman juga otomatis disembunyikan bila role Anda tidak punya hak tersebut.

## Master Data

Menu *Master Data* berisi lima modul: Produk Semen, Gudang/Cabang, Pelanggan, Supplier/Pabrik, dan Armada & Sopir. Pola penggunaannya sama di kelima modul:

1. **Daftar** — tampil dalam tabel, bisa dicari lewat kotak pencarian di atas tabel.
2. **Tambah** — tombol "Tambah ..." di kanan atas halaman daftar. Kode data (mis. `MB-0001`, `GD001`) dibuat otomatis oleh sistem, tidak perlu diisi manual.
3. **Ubah** — ikon pensil pada baris data.
4. **Hapus** — ikon tempat sampah, akan meminta konfirmasi sebelum data benar-benar dihapus.
5. **Nonaktifkan tanpa menghapus** — gunakan saklar "Aktif" pada form tambah/ubah bila data tidak ingin dihapus permanen (mis. produk yang sudah pernah dipakai di transaksi, setelah modul transaksi tersedia).

**Telepon supplier** hanya tampil dan bisa diisi oleh user dengan role **Owner**. User lain tidak melihat kolom ini di daftar maupun di form tambah/ubah; nomor yang sudah tersimpan tidak berubah saat mereka mengedit supplier.

## Pembelian

Menu *Pembelian* berisi tiga halaman yang saling terhubung, mengikuti alur pembelian riil:

1. **Purchase Order** — buat PO baru: pilih supplier, gudang tujuan, lalu tambahkan baris produk (qty & harga beli otomatis terisi dari harga beli produk, bisa diubah). PO baru berstatus **Draft** dan masih bisa diubah/dihapus bebas. Tombol **"Kirim ke Supplier"** mengunci PO (status jadi **Dikirim**) dan membukanya untuk diterima.
2. **Penerimaan Barang** — begitu PO berstatus Dikirim, tombol **"Terima Barang"** muncul (di halaman PO maupun daftar Penerimaan Barang). Isi jumlah yang benar-benar diterima per produk — boleh **sebagian** (mis. baru datang 300 dari 500 zak yang dipesan); sisanya bisa diterima lagi nanti lewat PO yang sama. Setiap penerimaan otomatis menambah saldo stok gudang tujuan dan membuat catatan **Hutang Supplier** baru sebesar nilai barang yang diterima (jatuh tempo 30 hari), serta memperbarui status PO: **Diterima Sebagian** bila belum semua item lengkap, **Selesai** bila seluruh qty pesanan sudah diterima.
3. **Hutang Supplier** — daftar seluruh hutang beserta sisa & jatuh tempo (tenggat yang lewat ditandai "Telat"). Buka salah satu untuk **mencatat pembayaran** (bisa dicicil bertahap) — status otomatis berubah dari Belum Lunas → Lunas Sebagian → Lunas sesuai akumulasi pembayaran.

## Penjualan

Alur: **Order (Draft) → Approve → Surat Jalan (boleh bertahap) → stok keluar**.

1. **Order Penjualan** — pilih pelanggan, gudang sumber, jenis bayar (**Tunai**, **Transfer**, atau **Kredit/Tempo**), lalu tambahkan baris produk (harga jual otomatis terisi dari harga jual produk, bisa diubah) beserta **diskon per baris** (Rupiah). Isi **PPN (%)** (bawaan 0) dan **Biaya Lain-lain** bila ada; Total = (Sub Total − Diskon) + PPN + Biaya Lain-lain. No. PO pelanggan & armada pengiriman opsional. Order baru berstatus **Draft**, masih bebas diubah/dihapus, dan **invoice sudah bisa dicetak**. Order lalu harus di-**Approve** oleh role yang punya hak **Approval Penjualan** (bawaan Owner & Admin) — lewat menu *Penjualan → Approval Penjualan* atau tombol Approve di detail order. Approve mencatat kas masuk / piutang sebesar total order. **Stok belum berkurang** saat approve; stok keluar saat surat jalan dibuat.
   - Order **Tunai** yang diproses langsung berstatus **Selesai**.
   - Order **Transfer**: **pilih rekening tujuan** dari daftar rekening di Master Perusahaan (wajib; terpilih otomatis bila hanya ada satu). Rekening yang dipilih tercetak di invoice dan tersalin ke order, jadi invoice lama tidak berubah walau rekening di master diganti. Saat diproses langsung **Selesai** dan tercatat sebagai Kas Masuk kategori "Penjualan Transfer". Jenis bayar ini hanya bisa dipilih bila rekening perusahaan sudah diisi.
   - Order **Kredit** yang diproses otomatis membuat catatan **Piutang Pelanggan** sebesar total order (jatuh tempo 30 hari). Rekening tujuan boleh dipilih; bila kosong, semua rekening perusahaan tercetak di invoice.
   - **"Cetak Invoice"** (Faktur Penjualan) tersedia sejak Draft dan terbuka di tab baru.
   - **"Tutup Sisa Order"** (hak Approval Penjualan) dipakai bila sisa barang tidak jadi dikirim. Nilai order turun menjadi sebesar barang yang sudah dikirim; piutang dikurangi, dan uang yang sudah terlanjur dibayar dicatat sebagai kas keluar "Pengembalian Penjualan". Bila belum ada barang yang dikirim, order menjadi **Batal**. Tidak bisa dibatalkan.
2. **Surat Jalan** — daftar order yang menunggu dikirim dan seluruh surat jalan. Klik **"Kirim"** (atau **"Buat Surat Jalan"** di detail order), isi **qty kirim** per produk — boleh sebagian, mis. 50 dari 100 — tanggal, tujuan (**Kirim ke Proyek** / **Ambil di Gudang**), dan armada, lalu **"Simpan & Cetak"**.
   - **Stok berkurang saat itu juga** sebesar qty yang dikirim, dan boleh minus (dengan peringatan). Sisanya dikirim lewat surat jalan berikutnya.
   - **"Cetak Ulang"** tidak mengurangi stok lagi.
   - **"Batalkan"** (bawaan Owner & Admin) mengembalikan stok. Tidak bisa bila barangnya sudah ada yang diretur.
3. **Piutang Pelanggan** — daftar piutang dari order kredit beserta sisa & jatuh tempo (tenggat yang lewat ditandai "Telat"). Buka salah satu untuk **mencatat pembayaran** (bisa dicicil) — status berubah otomatis dari Belum Lunas → Lunas Sebagian → Lunas.
4. **Retur Penjualan** — dari halaman detail order yang barangnya sudah dikirim, tombol **"Buat Retur"** menampilkan tiap produk beserta sisa qty yang boleh diretur (qty yang sudah dikirim dikurangi retur sebelumnya). Retur otomatis mengembalikan stok ke gudang asal, dan bila order-nya kredit, mengurangi nilai piutang terkait.

## Persediaan

Menu *Persediaan* berisi empat halaman:

1. **Kartu Stok** — saldo stok terkini milik perusahaan aktif per gudang per produk (dengan penanda "Stok Menipis" bila sudah di bawah `stok_minimum` produk), dan riwayat mutasi (`Riwayat Mutasi`) yang mencatat setiap pergerakan masuk/keluar/penyesuaian lengkap dengan referensi dokumen sumbernya (no. penerimaan, no. surat jalan, no. mutasi, atau no. opname).
2. **Mutasi Stok** — transfer stok antar gudang. Pilih gudang asal & tujuan (harus berbeda) dan baris produk. Mutasi baru berstatus **Draft**; tombol **"Proses Mutasi"** memvalidasi stok gudang asal cukup, lalu memindahkan stok sekaligus (tercatat sebagai barang keluar di gudang asal dan barang masuk di gudang tujuan dengan nomor mutasi yang sama).
3. **Stok Opname** — koreksi stok fisik. Pilih gudang lebih dulu, sistem menampilkan seluruh produk aktif beserta saldo sistemnya; isi hasil hitung fisik per produk (selisih terhitung otomatis di layar). Setelah disimpan, **langsung diterapkan** — tidak ada tahap draft — hanya produk yang selisihnya bukan nol yang mengubah saldo stok & tercatat di kartu stok sebagai "penyesuaian".

4. **Transfer Antar PT** — memindahkan stok dari perusahaan aktif ke perusahaan lain (mis. CV MBI → PT ANS). Isi gudang asal, perusahaan & gudang tujuan (boleh gudang yang sama — stok hanya berpindah kepemilikan), jatuh tempo pelunasan (hari), dan baris produk beserta **harga transfer** (otomatis terisi harga beli produk, bisa diubah sesuai kesepakatan). Transfer tersimpan sebagai **Draft**; tombol **"Proses Transfer"** memvalidasi stok, lalu **langsung**:
   - mengurangi stok perusahaan pengirim dan menambah stok perusahaan penerima (tercatat di kartu stok keduanya dengan nomor transfer yang sama),
   - menerbitkan tagihan antar PT: **piutang** bagi pengirim dan **hutang** bagi penerima.

   Transfer yang sudah diproses tidak bisa dibatalkan. Perusahaan penerima melihat transfer ini di daftarnya dengan tanda **Masuk**, tetapi tidak bisa mengubahnya.

**Notifikasi stok minimum** tampil otomatis di **Dashboard** begitu ada kombinasi gudang+produk yang saldonya turun ke atau di bawah `stok_minimum` produk tersebut — tanpa perlu dicek manual.

## Keuangan

Menu *Keuangan → Kas Masuk / Keluar* adalah satu buku kas yang menyatukan seluruh pergerakan uang tunai:

- **Otomatis tercatat** — tidak perlu diinput manual: order penjualan **tunai** yang diproses (Kas Masuk, kategori "Penjualan Tunai"), pembayaran piutang pelanggan (Kas Masuk, "Pembayaran Piutang"), dan pembayaran hutang ke supplier (Kas Keluar, "Pembayaran Hutang"). Baris ini ditandai nomor referensi dari transaksi sumbernya dan tidak bisa dihapus dari halaman Kas.
- **Manual** — tombol "Catat Transaksi" untuk hal di luar transaksi jual-beli, mis. setor modal (Kas Masuk) atau biaya operasional seperti listrik/gaji (Kas Keluar). Hanya baris manual yang bisa dihapus, dan **hanya baris paling akhir** yang boleh dihapus (menjaga saldo berjalan tetap benar).
- Daftar bisa difilter per tipe (Masuk/Keluar) dan rentang tanggal. Kartu **Saldo Kas** juga tampil di Dashboard.
- **Buku kas terpisah per perusahaan** — saldo CV MBI tidak tercampur dengan saldo PT ANS, dst.

Menu *Keuangan → Hutang/Piutang Antar PT* menampilkan tagihan yang timbul dari Transfer Antar PT, dari sudut pandang perusahaan aktif:

- **Piutang** — perusahaan lain berhutang kepada kita (kita yang mengirim barang).
- **Hutang** — kita berhutang ke perusahaan lain (kita yang menerima barang).
- Kartu di atas menampilkan total piutang & hutang antar PT yang belum lunas. Jatuh tempo yang terlewat ditandai merah.
- Buka salah satu tagihan untuk **mencatat pelunasan** (boleh dicicil, dari sisi perusahaan mana pun yang terlibat). Setiap pelunasan otomatis membuat **kas keluar** di perusahaan yang berhutang dan **kas masuk** di perusahaan yang berpiutang.

## Laporan

Menu *Laporan* berisi empat halaman, semuanya bersifat lihat-saja (tidak ada tambah/ubah/hapus) dan masing-masing punya form filter periode tanggal (default: awal bulan berjalan s.d. hari ini) di bagian atas:

1. **Penjualan** — dua tipe lewat tombol di atas filter: **Penjualan PPN** (order PPN &gt; 0%) dan **Penjualan Non PPN**, selain Semua; menampilkan Omzet/DPP, Total PPN, Total + PPN. Filter tambahan: Pelanggan &amp; Produk. Menampilkan kartu ringkasan (total omzet, total qty, jumlah pelanggan bertransaksi), grafik tren omzet harian, dua tabel ringkasan (per pelanggan dan per produk), serta tabel detail tiap baris transaksi. Hanya order berstatus **Selesai** yang dihitung.
2. **Pembelian** — sama polanya dengan Penjualan, filter tambahan: Supplier &amp; Produk. Dihitung dari barang yang **benar-benar diterima** (`Penerimaan Barang`), bukan dari nilai PO yang mungkin belum sepenuhnya datang.
3. **Stok &amp; Mutasi** — filter tambahan: Gudang &amp; Produk. Tabel pertama meringkas total masuk/keluar/penyesuaian dan saldo terakhir per produk+gudang dalam periode; tabel kedua menampilkan riwayat mentah tiap baris kartu stok (referensi dokumen sumbernya ikut ditampilkan).
4. **Laba Rugi** — hanya filter tanggal. Menampilkan rincian bertingkat: Pendapatan Kotor &rarr; ditambah Penjualan Antar PT (transfer stok ke perusahaan lain) &rarr; dikurangi Retur &rarr; Pendapatan Bersih &rarr; dikurangi HPP &rarr; Laba Kotor &rarr; dikurangi Biaya Operasional &rarr; Laba Bersih. HPP dihitung dari harga beli produk **saat ini** (bukan harga beli historis saat transaksi), dan biaya operasional diambil dari buku Kas kategori "operasional" pada periode yang sama — keduanya dicatat sebagai keterangan di bawah tabel.

**Cakupan perusahaan** — kotak di atas setiap laporan menunjukkan perusahaan yang sedang dilaporkan. Secara bawaan laporan berisi data **perusahaan aktif**. **Super Admin** mendapat pilihan tambahan di form filter:

- **Satu perusahaan tertentu** — melihat laporan PT lain tanpa harus berpindah perusahaan.
- **Konsolidasi semua perusahaan** — data gabungan seluruh PT, dengan tambahan kolom **PT** di tabel detail dan tabel **Ringkasan per Perusahaan** (nilai & porsi masing-masing). Pada Laba Rugi konsolidasi tampil tabel kolom per perusahaan + kolom **Konsolidasi**; transfer antar PT di dalam grup **dieliminasi** pada kolom konsolidasi (karena bukan penjualan ke pihak luar), jadi kolom konsolidasi bukan sekadar penjumlahan kolom-kolom PT.

**Export** — setiap halaman laporan punya tombol **Excel** dan **PDF** di kanan atas yang mengunduh data sesuai filter yang sedang aktif di layar (bukan seluruh data). File Excel berisi angka mentah (siap diolah lebih lanjut), file PDF sudah diformat rapi siap cetak/kirim. Nama perusahaan (atau "Konsolidasi …") tercantum di subjudul file.

Hak akses tiap laporan terpisah per halaman (`laporan_penjualan`, `laporan_pembelian`, `laporan_stok`, `laporan_laba_rugi`) — role Kasir/Sales bawaan hanya melihat Laporan Penjualan, role Gudang hanya Laporan Stok &amp; Mutasi, sedangkan Owner/Admin melihat keempatnya.

**Dashboard analitik** — halaman Dashboard menampilkan grafik gabungan tren penjualan, pembelian, dan kas masuk/keluar untuk 6 bulan terakhir, di samping kartu ringkasan master data, notifikasi stok minimum, dan saldo kas perusahaan aktif. **Super Admin** juga melihat tabel **Ringkasan Semua Perusahaan** di bagian atas: omzet bulan ini, saldo kas, piutang pelanggan, hutang supplier, piutang/hutang antar PT, dan nilai stok tiap perusahaan, lengkap dengan tombol untuk langsung pindah ke perusahaan tersebut.

**Kop dokumen** — Invoice dan Surat Jalan memakai nama lengkap, alamat, telepon, dan NPWP perusahaan pemilik order (diatur di Master Perusahaan).

## Manajemen User

*Pengguna & Hak Akses → Manajemen User*: menambah/mengubah akun, mengatur **akses perusahaan**, dan mengaktifkan/menonaktifkan akun. Saat mengubah user, kolom password boleh dikosongkan bila tidak ingin menggantinya. Anda tidak dapat menghapus akun Anda sendiri yang sedang login.

- **Akses Perusahaan** — centang perusahaan yang boleh diakses user, lalu pilih **role di masing-masing perusahaan**. Satu akun cukup untuk staf yang bekerja di beberapa perusahaan.
- **Super Admin** (hanya bisa diatur oleh Super Admin) — otomatis bisa masuk ke semua perusahaan dengan role yang dipilih, mengelola Master Perusahaan, dan melihat laporan konsolidasi.
- **Admin perusahaan** (bukan Super Admin) hanya melihat user yang punya akses ke perusahaannya, dan hanya bisa mengubah akses untuk perusahaannya sendiri — akses user tersebut di perusahaan lain tidak tersentuh. Menghapus user yang juga bekerja di perusahaan lain hanya **mencabut aksesnya** dari perusahaan ini; akunnya tetap ada.

## Master Perusahaan

*Pengguna & Hak Akses → Master Perusahaan* (khusus Super Admin): mengelola daftar perusahaan — **kode** (maks. 5 huruf, awalan nomor dokumen), **nama singkat** (tampil di menu), **nama lengkap**, alamat, telepon, email, dan NPWP (dipakai di kop invoice, surat jalan, dan laporan), serta **rekening bank** (nama bank, no. rekening, nama pemilik) yang bisa lebih dari satu: klik *Tambah Rekening* untuk menambah baris, tombol silang untuk menghapus. Perusahaan tidak bisa dihapus karena menjadi pemilik data transaksi — gunakan saklar *Aktif* untuk menonaktifkannya. Mengubah kode hanya berlaku untuk dokumen baru.

## Role & Hak Akses

*Pengguna & Hak Akses → Role & Hak Akses*: menambah role baru (mis. "Supervisor Gudang"), lalu mengatur modul mana saja yang boleh diakses beserta aksi apa saja (Lihat/Tambah/Ubah/Hapus) lewat tombol "Hak Akses". Role bawaan (Owner, Admin) tidak dapat dihapus. Role lain hanya bisa dihapus bila sudah tidak ada user yang memakainya.

## Log Aktivitas

*Pengguna & Hak Akses → Log Aktivitas*: menampilkan aktivitas di perusahaan aktif — mencatat setiap login, logout, serta operasi tambah/ubah/hapus data di seluruh modul, lengkap dengan waktu, username, dan alamat IP. Berguna untuk audit trail bila terjadi selisih data.
