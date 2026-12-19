<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------
| Konfigurasi Menu Sidebar & Modul Hak Akses
| -------------------------------------------------------------------
| Setiap item dengan 'key' merepresentasikan satu modul yang dicocokkan
| dengan kolom `module_key` pada tabel role_permissions. Item tanpa
| 'url' dianggap sebagai grup (parent) dan hanya tampil bila salah satu
| child-nya dapat diakses oleh role yang sedang login.
| Item dengan 'public' => true tampil untuk semua user yang login dan
| tidak ikut diatur di halaman Hak Akses.
*/
$config['menu'] = array(
	array(
		'key'   => 'dashboard',
		'label' => 'Dashboard',
		'icon'  => 'bi-speedometer2',
		'url'   => 'dashboard',
	),
	array(
		'label'    => 'Master Data',
		'icon'     => 'bi-database',
		'children' => array(
			array('key' => 'produk',    'label' => 'Produk Semen',      'icon' => 'bi-box-seam',        'url' => 'produk'),
			array('key' => 'gudang',    'label' => 'Gudang / Cabang',   'icon' => 'bi-building',        'url' => 'gudang'),
			array('key' => 'pelanggan', 'label' => 'Pelanggan',         'icon' => 'bi-people',          'url' => 'pelanggan'),
			array('key' => 'supplier',  'label' => 'Supplier / Pabrik', 'icon' => 'bi-truck',           'url' => 'supplier'),
			array('key' => 'armada',    'label' => 'Armada & Sopir',    'icon' => 'bi-truck-front',     'url' => 'armada'),
		),
	),
	array(
		'label'    => 'Pembelian',
		'icon'     => 'bi-cart-check',
		'children' => array(
			array('key' => 'purchase_order',   'label' => 'Purchase Order',    'icon' => 'bi-file-earmark-text', 'url' => 'purchase-order'),
			array('key' => 'penerimaan_barang','label' => 'Penerimaan Barang', 'icon' => 'bi-box-arrow-in-down', 'url' => 'penerimaan-barang'),
			array('key' => 'hutang_supplier',  'label' => 'Hutang Supplier',   'icon' => 'bi-credit-card',       'url' => 'hutang-supplier'),
		),
	),
	array(
		'label'    => 'Penjualan',
		'icon'     => 'bi-cart3',
		'children' => array(
			array('key' => 'sales_order',      'label' => 'Order Penjualan',   'icon' => 'bi-receipt',          'url' => 'sales-order'),
			array('key' => 'approval_penjualan','label' => 'Approval Penjualan','icon' => 'bi-check2-square',    'url' => 'sales-order/approval'),
			array('key' => 'surat_jalan',      'label' => 'Surat Jalan',       'icon' => 'bi-truck',            'url' => 'surat-jalan'),
			array('key' => 'piutang_pelanggan','label' => 'Piutang Pelanggan', 'icon' => 'bi-cash-coin',        'url' => 'piutang-pelanggan'),
			array('key' => 'retur_penjualan',  'label' => 'Retur Penjualan',   'icon' => 'bi-arrow-return-left','url' => 'retur-penjualan'),
		),
	),
	array(
		'label'    => 'Persediaan',
		'icon'     => 'bi-boxes',
		'children' => array(
			array('key' => 'stok',        'label' => 'Kartu Stok',    'icon' => 'bi-clipboard-data',  'url' => 'stok'),
			array('key' => 'mutasi_stok', 'label' => 'Mutasi Stok',   'icon' => 'bi-arrow-left-right','url' => 'mutasi-stok'),
			array('key' => 'stok_opname', 'label' => 'Stok Opname',  'icon' => 'bi-clipboard-check', 'url' => 'stok-opname'),
			array('key' => 'transfer_antar_pt', 'label' => 'Transfer Antar PT', 'icon' => 'bi-building-up', 'url' => 'transfer-antar-pt'),
		),
	),
	array(
		'label'    => 'Keuangan',
		'icon'     => 'bi-wallet2',
		'children' => array(
			array('key' => 'kas', 'label' => 'Kas Masuk / Keluar', 'icon' => 'bi-cash-stack', 'url' => 'kas'),
			array('key' => 'tagihan_antar_pt', 'label' => 'Hutang/Piutang Antar PT', 'icon' => 'bi-arrow-left-right', 'url' => 'tagihan-antar-pt'),
		),
	),
	array(
		'label'    => 'Laporan',
		'icon'     => 'bi-file-earmark-bar-graph',
		'children' => array(
			array('key' => 'laporan_penjualan', 'label' => 'Penjualan',      'icon' => 'bi-graph-up-arrow',   'url' => 'laporan/penjualan'),
			array('key' => 'laporan_pembelian', 'label' => 'Pembelian',      'icon' => 'bi-graph-down-arrow', 'url' => 'laporan/pembelian'),
			array('key' => 'laporan_stok',      'label' => 'Stok & Mutasi',  'icon' => 'bi-clipboard-data',   'url' => 'laporan/stok'),
			array('key' => 'laporan_laba_rugi', 'label' => 'Laba Rugi',      'icon' => 'bi-cash-stack',       'url' => 'laporan/laba-rugi'),
		),
	),
	array(
		'label'    => 'Pengguna & Hak Akses',
		'icon'     => 'bi-person-gear',
		'children' => array(
			array('key' => 'company', 'label' => 'Master Perusahaan', 'icon' => 'bi-buildings', 'url' => 'company', 'super_admin' => true),
			array('key' => 'user', 'label' => 'Manajemen User',  'icon' => 'bi-person-badge',  'url' => 'user'),
			array('key' => 'role', 'label' => 'Role & Hak Akses','icon' => 'bi-shield-lock',   'url' => 'role'),
			array('key' => 'log',  'label' => 'Log Aktivitas',   'icon' => 'bi-clock-history', 'url' => 'log'),
		),
	),
	array(
		'label'    => 'Bantuan',
		'icon'     => 'bi-question-circle',
		'children' => array(
			array('key' => 'panduan', 'label' => 'Manual Book', 'icon' => 'bi-book', 'url' => 'panduan', 'public' => true, 'new_tab' => true),
		),
	),
);
