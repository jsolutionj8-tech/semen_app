<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Laporan_model extends CI_Model {

	/**
	 * Perusahaan yang dicakup laporan. NULL = perusahaan aktif saja.
	 * Diisi array id oleh controller untuk laporan konsolidasi
	 * (khusus super admin).
	 */
	protected $company_ids = null;

	/** Tipe laporan penjualan: '' (semua), 'ppn' (PPN > 0), 'non_ppn' (PPN 0). */
	protected $tipe_ppn = '';

	public function set_tipe_ppn($tipe)
	{
		$this->tipe_ppn = in_array($tipe, array('ppn', 'non_ppn'), true) ? $tipe : '';
	}

	/**
	 * Tambahkan filter PPN ke query penjualan yang sedang disusun. Query
	 * builder menampung where sampai get(), jadi boleh dipanggil di awal.
	 */
	private function _where_ppn()
	{
		if ($this->tipe_ppn === 'ppn')
		{
			$this->db->where('sales_orders.ppn_persen >', 0);
		}
		elseif ($this->tipe_ppn === 'non_ppn')
		{
			$this->db->where('sales_orders.ppn_persen', 0);
		}
	}

	public function set_companies($ids)
	{
		$this->company_ids = $ids ? array_map('intval', (array) $ids) : null;
		return $this;
	}

	public function get_company_ids()
	{
		return $this->company_ids ?: array(active_company_id());
	}

	/**
	 * Detail baris penjualan (selesai) dalam periode, boleh difilter
	 * pelanggan/produk. Dipakai baik untuk tampilan, export CSV, maupun cetak.
	 */
	public function penjualan($dari, $sampai, $pelanggan_id = null, $produk_id = null)
	{
		$this->_where_ppn();
		$this->db->select('sales_orders.no_so, sales_orders.tanggal, sales_orders.jenis_bayar, sales_orders.ppn_persen,
							companies.kode AS company_kode,
							pelanggan.nama AS pelanggan_nama,
							produk.nama AS produk_nama, produk.satuan,
							sales_order_items.qty, sales_order_items.harga_jual, sales_order_items.diskon,
							(sales_order_items.qty * sales_order_items.harga_jual - sales_order_items.diskon) AS subtotal,
							ROUND((sales_order_items.qty * sales_order_items.harga_jual - sales_order_items.diskon) * sales_orders.ppn_persen / 100, 2) AS ppn', FALSE)
				  ->from('sales_order_items')
				  ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->join('produk', 'produk.id = sales_order_items.produk_id')
				  ->join('companies', 'companies.id = sales_orders.company_id')
				  ->where('sales_orders.status', 'selesai')
				  ->where_in('sales_orders.company_id', $this->get_company_ids())
				  ->where('sales_orders.tanggal >=', $dari)
				  ->where('sales_orders.tanggal <=', $sampai);

		if ($pelanggan_id)
		{
			$this->db->where('sales_orders.pelanggan_id', $pelanggan_id);
		}
		if ($produk_id)
		{
			$this->db->where('sales_order_items.produk_id', $produk_id);
		}

		return $this->db->order_by('sales_orders.tanggal', 'ASC')->get()->result();
	}

	/**
	 * Ringkasan penjualan dalam periode, dikelompokkan per pelanggan:
	 * jumlah transaksi (SO unik), total qty, dan total omzet.
	 */
	public function penjualan_per_pelanggan($dari, $sampai, $produk_id = null, $pelanggan_id = null)
	{
		$this->_where_ppn();
		$this->db->select('pelanggan.nama AS pelanggan_nama,
							COUNT(DISTINCT sales_orders.id) AS jumlah_transaksi,
							SUM(sales_order_items.qty) AS total_qty,
							SUM(sales_order_items.qty * sales_order_items.harga_jual - sales_order_items.diskon) AS total_omzet', FALSE)
				  ->from('sales_order_items')
				  ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->where('sales_orders.status', 'selesai')
				  ->where_in('sales_orders.company_id', $this->get_company_ids())
				  ->where('sales_orders.tanggal >=', $dari)
				  ->where('sales_orders.tanggal <=', $sampai);

		if ($produk_id)
		{
			$this->db->where('sales_order_items.produk_id', $produk_id);
		}
		if ($pelanggan_id)
		{
			$this->db->where('sales_orders.pelanggan_id', $pelanggan_id);
		}

		return $this->db->group_by('sales_orders.pelanggan_id')
						  ->order_by('total_omzet', 'DESC')
						  ->get()
						  ->result();
	}

	/**
	 * Ringkasan penjualan dalam periode, dikelompokkan per produk.
	 */
	public function penjualan_per_produk($dari, $sampai, $pelanggan_id = null, $produk_id = null)
	{
		$this->_where_ppn();
		$this->db->select('produk.nama AS produk_nama, produk.satuan,
							SUM(sales_order_items.qty) AS total_qty,
							SUM(sales_order_items.qty * sales_order_items.harga_jual - sales_order_items.diskon) AS total_omzet', FALSE)
				  ->from('sales_order_items')
				  ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
				  ->join('produk', 'produk.id = sales_order_items.produk_id')
				  ->where('sales_orders.status', 'selesai')
				  ->where_in('sales_orders.company_id', $this->get_company_ids())
				  ->where('sales_orders.tanggal >=', $dari)
				  ->where('sales_orders.tanggal <=', $sampai);

		if ($pelanggan_id)
		{
			$this->db->where('sales_orders.pelanggan_id', $pelanggan_id);
		}
		if ($produk_id)
		{
			$this->db->where('sales_order_items.produk_id', $produk_id);
		}

		return $this->db->group_by('sales_order_items.produk_id')
						  ->order_by('total_omzet', 'DESC')
						  ->get()
						  ->result();
	}

	/**
	 * Tren omzet penjualan harian dalam periode, dipakai untuk grafik.
	 */
	public function tren_penjualan($dari, $sampai)
	{
		$this->_where_ppn();
		return $this->db->select("DATE(sales_orders.tanggal) AS tgl,
									SUM(sales_order_items.qty * sales_order_items.harga_jual - sales_order_items.diskon) AS total", FALSE)
						  ->from('sales_order_items')
						  ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
						  ->where('sales_orders.status', 'selesai')
				  ->where_in('sales_orders.company_id', $this->get_company_ids())
						  ->where('sales_orders.tanggal >=', $dari)
						  ->where('sales_orders.tanggal <=', $sampai)
						  ->group_by('DATE(sales_orders.tanggal)')
						  ->order_by('tgl', 'ASC')
						  ->get()
						  ->result();
	}

	/**
	 * Detail baris pembelian (barang yang benar-benar diterima) dalam
	 * periode, boleh difilter supplier.
	 */
	public function pembelian($dari, $sampai, $supplier_id = null, $produk_id = null)
	{
		$this->db->select('penerimaan_barang.no_penerimaan, penerimaan_barang.tanggal,
							companies.kode AS company_kode,
							purchase_orders.no_po, supplier.nama AS supplier_nama,
							produk.nama AS produk_nama, produk.satuan,
							penerimaan_barang_items.qty_diterima, penerimaan_barang_items.harga_beli,
							(penerimaan_barang_items.qty_diterima * penerimaan_barang_items.harga_beli) AS subtotal', FALSE)
				  ->from('penerimaan_barang_items')
				  ->join('penerimaan_barang', 'penerimaan_barang.id = penerimaan_barang_items.penerimaan_id')
				  ->join('purchase_orders', 'purchase_orders.id = penerimaan_barang.po_id')
				  ->join('supplier', 'supplier.id = purchase_orders.supplier_id')
				  ->join('produk', 'produk.id = penerimaan_barang_items.produk_id')
				  ->join('companies', 'companies.id = penerimaan_barang.company_id')
				  ->where('penerimaan_barang.tanggal >=', $dari)
				  ->where_in('penerimaan_barang.company_id', $this->get_company_ids())
				  ->where('penerimaan_barang.tanggal <=', $sampai);

		if ($supplier_id)
		{
			$this->db->where('purchase_orders.supplier_id', $supplier_id);
		}
		if ($produk_id)
		{
			$this->db->where('penerimaan_barang_items.produk_id', $produk_id);
		}

		return $this->db->order_by('penerimaan_barang.tanggal', 'ASC')->get()->result();
	}

	/**
	 * Ringkasan pembelian dalam periode, dikelompokkan per supplier.
	 */
	public function pembelian_per_supplier($dari, $sampai, $produk_id = null, $supplier_id = null)
	{
		$this->db->select('supplier.nama AS supplier_nama,
							COUNT(DISTINCT penerimaan_barang.id) AS jumlah_transaksi,
							SUM(penerimaan_barang_items.qty_diterima) AS total_qty,
							SUM(penerimaan_barang_items.qty_diterima * penerimaan_barang_items.harga_beli) AS total_nilai', FALSE)
				  ->from('penerimaan_barang_items')
				  ->join('penerimaan_barang', 'penerimaan_barang.id = penerimaan_barang_items.penerimaan_id')
				  ->join('purchase_orders', 'purchase_orders.id = penerimaan_barang.po_id')
				  ->join('supplier', 'supplier.id = purchase_orders.supplier_id')
				  ->where('penerimaan_barang.tanggal >=', $dari)
				  ->where_in('penerimaan_barang.company_id', $this->get_company_ids())
				  ->where('penerimaan_barang.tanggal <=', $sampai);

		if ($produk_id)
		{
			$this->db->where('penerimaan_barang_items.produk_id', $produk_id);
		}
		if ($supplier_id)
		{
			$this->db->where('purchase_orders.supplier_id', $supplier_id);
		}

		return $this->db->group_by('purchase_orders.supplier_id')
						  ->order_by('total_nilai', 'DESC')
						  ->get()
						  ->result();
	}

	/**
	 * Ringkasan pembelian dalam periode, dikelompokkan per produk.
	 */
	public function pembelian_per_produk($dari, $sampai, $supplier_id = null, $produk_id = null)
	{
		$this->db->select('produk.nama AS produk_nama, produk.satuan,
							SUM(penerimaan_barang_items.qty_diterima) AS total_qty,
							SUM(penerimaan_barang_items.qty_diterima * penerimaan_barang_items.harga_beli) AS total_nilai', FALSE)
				  ->from('penerimaan_barang_items')
				  ->join('penerimaan_barang', 'penerimaan_barang.id = penerimaan_barang_items.penerimaan_id')
				  ->join('purchase_orders', 'purchase_orders.id = penerimaan_barang.po_id')
				  ->join('produk', 'produk.id = penerimaan_barang_items.produk_id')
				  ->where('penerimaan_barang.tanggal >=', $dari)
				  ->where_in('penerimaan_barang.company_id', $this->get_company_ids())
				  ->where('penerimaan_barang.tanggal <=', $sampai);

		if ($supplier_id)
		{
			$this->db->where('purchase_orders.supplier_id', $supplier_id);
		}
		if ($produk_id)
		{
			$this->db->where('penerimaan_barang_items.produk_id', $produk_id);
		}

		return $this->db->group_by('penerimaan_barang_items.produk_id')
						  ->order_by('total_nilai', 'DESC')
						  ->get()
						  ->result();
	}

	/**
	 * Tren nilai pembelian harian dalam periode, dipakai untuk grafik.
	 */
	public function tren_pembelian($dari, $sampai)
	{
		return $this->db->select("penerimaan_barang.tanggal AS tgl,
									SUM(penerimaan_barang_items.qty_diterima * penerimaan_barang_items.harga_beli) AS total", FALSE)
						  ->from('penerimaan_barang_items')
						  ->join('penerimaan_barang', 'penerimaan_barang.id = penerimaan_barang_items.penerimaan_id')
						  ->where('penerimaan_barang.tanggal >=', $dari)
				  ->where_in('penerimaan_barang.company_id', $this->get_company_ids())
						  ->where('penerimaan_barang.tanggal <=', $sampai)
						  ->group_by('penerimaan_barang.tanggal')
						  ->order_by('tgl', 'ASC')
						  ->get()
						  ->result();
	}

	/**
	 * Ringkasan pergerakan stok per produk (+opsional per gudang) dalam
	 * periode: total masuk, keluar, penyesuaian, dan saldo akhir periode.
	 */
	public function stok_mutasi($dari, $sampai, $gudang_id = null)
	{
		$this->db->select("produk.kode AS produk_kode, produk.nama AS produk_nama, produk.satuan,
							gudang.nama AS gudang_nama, companies.kode AS company_kode,
							SUM(CASE WHEN kartu_stok.tipe = 'masuk' THEN kartu_stok.qty ELSE 0 END) AS total_masuk,
							SUM(CASE WHEN kartu_stok.tipe = 'keluar' THEN kartu_stok.qty ELSE 0 END) AS total_keluar,
							SUM(CASE WHEN kartu_stok.tipe = 'penyesuaian' THEN kartu_stok.qty ELSE 0 END) AS total_penyesuaian,
							MAX(kartu_stok.saldo_akhir) AS saldo_terakhir", FALSE)
				  ->from('kartu_stok')
				  ->join('produk', 'produk.id = kartu_stok.produk_id')
				  ->join('gudang', 'gudang.id = kartu_stok.gudang_id')
				  ->join('companies', 'companies.id = kartu_stok.company_id')
				  ->where('kartu_stok.tanggal >=', $dari)
				  ->where_in('kartu_stok.company_id', $this->get_company_ids())
				  ->where('kartu_stok.tanggal <=', $sampai);

		if ($gudang_id)
		{
			$this->db->where('kartu_stok.gudang_id', $gudang_id);
		}

		return $this->db->group_by('kartu_stok.company_id, kartu_stok.gudang_id, kartu_stok.produk_id')
						  ->order_by('produk.nama', 'ASC')
						  ->get()
						  ->result();
	}

	/**
	 * Baris mutasi/kartu stok mentah dalam periode (boleh difilter gudang
	 * &amp; produk) &mdash; dipakai untuk detail laporan &amp; export, berbeda
	 * dari stok_mutasi() yang sudah diringkas per produk.
	 */
	public function kartu_stok_detail($dari, $sampai, $gudang_id = null, $produk_id = null)
	{
		$this->db->select('kartu_stok.*, produk.kode AS produk_kode, produk.nama AS produk_nama, produk.satuan, gudang.nama AS gudang_nama, companies.kode AS company_kode')
				  ->from('kartu_stok')
				  ->join('produk', 'produk.id = kartu_stok.produk_id')
				  ->join('gudang', 'gudang.id = kartu_stok.gudang_id')
				  ->join('companies', 'companies.id = kartu_stok.company_id')
				  ->where('kartu_stok.tanggal >=', $dari)
				  ->where_in('kartu_stok.company_id', $this->get_company_ids())
				  ->where('kartu_stok.tanggal <=', $sampai);

		if ($gudang_id)
		{
			$this->db->where('kartu_stok.gudang_id', $gudang_id);
		}
		if ($produk_id)
		{
			$this->db->where('kartu_stok.produk_id', $produk_id);
		}

		return $this->db->order_by('kartu_stok.tanggal', 'ASC')->order_by('kartu_stok.id', 'ASC')->get()->result();
	}

	/**
	 * Laba rugi sederhana dalam periode:
	 * Pendapatan (penjualan selesai - retur) dikurangi HPP (qty terjual x
	 * harga_beli produk saat ini) dikurangi biaya operasional dari buku kas.
	 */
	public function laba_rugi($dari, $sampai)
	{
		$pendapatan = $this->db->select('SUM(sales_order_items.qty * sales_order_items.harga_jual - sales_order_items.diskon) AS total', FALSE)
								 ->from('sales_order_items')
								 ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
								 ->where('sales_orders.status', 'selesai')
				  ->where_in('sales_orders.company_id', $this->get_company_ids())
								 ->where('sales_orders.tanggal >=', $dari)
								 ->where('sales_orders.tanggal <=', $sampai)
								 ->get()->row();

		$hpp = $this->db->select('SUM(sales_order_items.qty * produk.harga_beli) AS total', FALSE)
						  ->from('sales_order_items')
						  ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
						  ->join('produk', 'produk.id = sales_order_items.produk_id')
						  ->where('sales_orders.status', 'selesai')
				  ->where_in('sales_orders.company_id', $this->get_company_ids())
						  ->where('sales_orders.tanggal >=', $dari)
						  ->where('sales_orders.tanggal <=', $sampai)
						  ->get()->row();

		$retur = $this->db->select('SUM(retur_penjualan_items.qty_retur * retur_penjualan_items.harga_jual) AS total', FALSE)
							->from('retur_penjualan_items')
							->join('retur_penjualan', 'retur_penjualan.id = retur_penjualan_items.retur_id')
							->where('retur_penjualan.tanggal >=', $dari)
							->where_in('retur_penjualan.company_id', $this->get_company_ids())
							->where('retur_penjualan.tanggal <=', $sampai)
							->get()->row();

		$operasional = $this->db->select('SUM(jumlah) AS total', FALSE)
								  ->from('kas')
								  ->where('tipe', 'keluar')
								  ->where('kategori', 'operasional')
								  ->where_in('company_id', $this->get_company_ids())
								  ->where('tanggal >=', $dari)
								  ->where('tanggal <=', $sampai)
								  ->get()->row();

		// Transfer stok ke PT lain = penjualan antar PT bagi PT pengirim.
		// Pada konsolidasi, transfer antar PT yang sama-sama tercakup
		// dieliminasi (hanya transfer ke PT di luar cakupan yang dihitung).
		$antar_pt = $this->_transfer_keluar($dari, $sampai);

		$pendapatan_bersih = ($pendapatan->total ?: 0) - ($retur->total ?: 0) + $antar_pt['pendapatan'];
		$hpp_total          = (float) ($hpp->total ?: 0) + $antar_pt['hpp'];
		$laba_kotor         = $pendapatan_bersih - $hpp_total;
		$biaya_operasional  = (float) ($operasional->total ?: 0);
		$laba_bersih        = $laba_kotor - $biaya_operasional;

		return array(
			'pendapatan'         => (float) ($pendapatan->total ?: 0),
			'retur'              => (float) ($retur->total ?: 0),
			'penjualan_antar_pt' => $antar_pt['pendapatan'],
			'hpp_antar_pt'       => $antar_pt['hpp'],
			'pendapatan_bersih'  => $pendapatan_bersih,
			'hpp'                => $hpp_total,
			'laba_kotor'         => $laba_kotor,
			'biaya_operasional'  => $biaya_operasional,
			'laba_bersih'        => $laba_bersih,
		);
	}


	/**
	 * Nilai transfer stok keluar (selesai) dari perusahaan yang dicakup ke
	 * perusahaan DI LUAR cakupan: pendapatan (harga transfer) & HPP
	 * (qty x harga beli produk saat ini).
	 */
	private function _transfer_keluar($dari, $sampai)
	{
		$ids = $this->get_company_ids();
		$row = $this->db->select('SUM(transfer_antar_pt_items.qty * transfer_antar_pt_items.harga) AS pendapatan,
								  SUM(transfer_antar_pt_items.qty * produk.harga_beli) AS hpp', FALSE)
						  ->from('transfer_antar_pt_items')
						  ->join('transfer_antar_pt', 'transfer_antar_pt.id = transfer_antar_pt_items.transfer_id')
						  ->join('produk', 'produk.id = transfer_antar_pt_items.produk_id')
						  ->where('transfer_antar_pt.status', 'selesai')
						  ->where('transfer_antar_pt.tanggal >=', $dari)
						  ->where('transfer_antar_pt.tanggal <=', $sampai)
						  ->where_in('transfer_antar_pt.company_asal_id', $ids)
						  ->where_not_in('transfer_antar_pt.company_tujuan_id', $ids)
						  ->get()->row();

		return array(
			'pendapatan' => (float) ($row->pendapatan ?: 0),
			'hpp'        => (float) ($row->hpp ?: 0),
		);
	}

	// -----------------------------------------------------------------
	// Konsolidasi (dipakai saat cakupan > 1 perusahaan)
	// -----------------------------------------------------------------

	/** Perusahaan dalam cakupan laporan (id, kode, nama). */
	public function companies_in_scope()
	{
		return $this->db->select('id, kode, nama, nama_lengkap')
						  ->where_in('id', $this->get_company_ids())
						  ->order_by('id', 'ASC')
						  ->get('companies')->result();
	}

	public function penjualan_per_company($dari, $sampai, $pelanggan_id = null, $produk_id = null)
	{
		$this->_where_ppn();
		$this->db->select('companies.kode AS company_kode, companies.nama AS company_nama,
							COUNT(DISTINCT sales_orders.id) AS jumlah_transaksi,
							SUM(sales_order_items.qty) AS total_qty,
							SUM(sales_order_items.qty * sales_order_items.harga_jual - sales_order_items.diskon) AS total_nilai', FALSE)
				  ->from('sales_order_items')
				  ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
				  ->join('companies', 'companies.id = sales_orders.company_id')
				  ->where('sales_orders.status', 'selesai')
				  ->where_in('sales_orders.company_id', $this->get_company_ids())
				  ->where('sales_orders.tanggal >=', $dari)
				  ->where('sales_orders.tanggal <=', $sampai);

		if ($pelanggan_id) $this->db->where('sales_orders.pelanggan_id', $pelanggan_id);
		if ($produk_id)    $this->db->where('sales_order_items.produk_id', $produk_id);

		return $this->db->group_by('sales_orders.company_id')->order_by('companies.id', 'ASC')->get()->result();
	}

	public function pembelian_per_company($dari, $sampai, $supplier_id = null, $produk_id = null)
	{
		$this->db->select('companies.kode AS company_kode, companies.nama AS company_nama,
							COUNT(DISTINCT penerimaan_barang.id) AS jumlah_transaksi,
							SUM(penerimaan_barang_items.qty_diterima) AS total_qty,
							SUM(penerimaan_barang_items.qty_diterima * penerimaan_barang_items.harga_beli) AS total_nilai', FALSE)
				  ->from('penerimaan_barang_items')
				  ->join('penerimaan_barang', 'penerimaan_barang.id = penerimaan_barang_items.penerimaan_id')
				  ->join('purchase_orders', 'purchase_orders.id = penerimaan_barang.po_id')
				  ->join('companies', 'companies.id = penerimaan_barang.company_id')
				  ->where_in('penerimaan_barang.company_id', $this->get_company_ids())
				  ->where('penerimaan_barang.tanggal >=', $dari)
				  ->where('penerimaan_barang.tanggal <=', $sampai);

		if ($supplier_id) $this->db->where('purchase_orders.supplier_id', $supplier_id);
		if ($produk_id)   $this->db->where('penerimaan_barang_items.produk_id', $produk_id);

		return $this->db->group_by('penerimaan_barang.company_id')->order_by('companies.id', 'ASC')->get()->result();
	}

	/**
	 * Laba rugi tiap perusahaan dalam cakupan + kolom konsolidasi.
	 * Return array('per_company' => array(kode => array(nama, lr)), 'konsolidasi' => lr)
	 */
	public function laba_rugi_per_company($dari, $sampai)
	{
		$ids  = $this->company_ids;
		$out  = array('per_company' => array(), 'konsolidasi' => null);

		foreach ($this->companies_in_scope() as $c)
		{
			$this->set_companies(array($c->id));
			$out['per_company'][$c->kode] = array('nama' => $c->nama, 'lr' => $this->laba_rugi($dari, $sampai));
		}

		$this->set_companies($ids);
		$out['konsolidasi'] = $this->laba_rugi($dari, $sampai);
		return $out;
	}

	/**
	 * Ringkasan posisi tiap perusahaan dalam cakupan untuk dashboard
	 * konsolidasi: omzet bulan berjalan, saldo kas, piutang/hutang dagang,
	 * piutang/hutang antar PT, dan nilai persediaan (qty x harga beli).
	 */
	public function ringkasan_perusahaan()
	{
		$this->load->model('Kas_model');
		$this->load->model('TagihanAntarPt_model');
		$awal_bulan = date('Y-m-01');
		$hasil = array();

		foreach ($this->companies_in_scope() as $c)
		{
			$cid = (int) $c->id;

			$omzet = $this->db->select('SUM(sales_order_items.qty * sales_order_items.harga_jual - sales_order_items.diskon) AS total', FALSE)
							   ->from('sales_order_items')
							   ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
							   ->where('sales_orders.company_id', $cid)
							   ->where('sales_orders.status', 'selesai')
							   ->where('sales_orders.tanggal >=', $awal_bulan)
							   ->get()->row();

			$piutang = $this->db->select('SUM(jumlah - jumlah_dibayar) AS total', FALSE)
								 ->where('company_id', $cid)->where('status !=', 'lunas')
								 ->get('piutang_pelanggan')->row();

			$hutang = $this->db->select('SUM(jumlah - jumlah_dibayar) AS total', FALSE)
								->where('company_id', $cid)->where('status !=', 'lunas')
								->get('hutang_supplier')->row();

			$stok = $this->db->select('SUM(stok.qty * produk.harga_beli) AS nilai', FALSE)
							  ->from('stok')
							  ->join('produk', 'produk.id = stok.produk_id')
							  ->where('stok.company_id', $cid)
							  ->get()->row();

			$antar = $this->TagihanAntarPt_model->total_belum_lunas($cid);

			$hasil[] = (object) array(
				'id'            => $cid,
				'kode'          => $c->kode,
				'nama'          => $c->nama,
				'omzet_bulan'   => (float) ($omzet->total ?: 0),
				'saldo_kas'     => $this->Kas_model->saldo_saat_ini($cid),
				'piutang'       => (float) ($piutang->total ?: 0),
				'hutang'        => (float) ($hutang->total ?: 0),
				'piutang_antar' => $antar['piutang'],
				'hutang_antar'  => $antar['hutang'],
				'nilai_stok'    => (float) ($stok->nilai ?: 0),
			);
		}

		return $hasil;
	}

	/**
	 * Tren bulanan omzet penjualan, nilai pembelian, dan kas masuk/keluar
	 * untuk $bulan bulan terakhir (termasuk bulan berjalan) &mdash; dipakai
	 * grafik analitik di Dashboard. Mengembalikan array asosiatif per
	 * label bulan ('Y-m') agar mudah digabung di controller/view.
	 */
	public function tren_bulanan($bulan = 6)
	{
		$mulai = date('Y-m-01', strtotime('-' . ($bulan - 1) . ' months'));

		$penjualan = $this->db->select("DATE_FORMAT(sales_orders.tanggal, '%Y-%m') AS bulan,
											SUM(sales_order_items.qty * sales_order_items.harga_jual - sales_order_items.diskon) AS total", FALSE)
								->from('sales_order_items')
								->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
								->where('sales_orders.status', 'selesai')
				  ->where_in('sales_orders.company_id', $this->get_company_ids())
								->where('sales_orders.tanggal >=', $mulai)
								->group_by('bulan')
								->get()->result();

		$pembelian = $this->db->select("DATE_FORMAT(penerimaan_barang.tanggal, '%Y-%m') AS bulan,
											SUM(penerimaan_barang_items.qty_diterima * penerimaan_barang_items.harga_beli) AS total", FALSE)
								->from('penerimaan_barang_items')
								->join('penerimaan_barang', 'penerimaan_barang.id = penerimaan_barang_items.penerimaan_id')
								->where('penerimaan_barang.tanggal >=', $mulai)
								->where_in('penerimaan_barang.company_id', $this->get_company_ids())
								->group_by('bulan')
								->get()->result();

		$kas = $this->db->select("DATE_FORMAT(tanggal, '%Y-%m') AS bulan, tipe, SUM(jumlah) AS total", FALSE)
						  ->from('kas')
						  ->where('tanggal >=', $mulai)
						  ->where_in('company_id', $this->get_company_ids())
						  ->group_by('bulan, tipe')
						  ->get()->result();

		$labels = array();
		for ($i = $bulan - 1; $i >= 0; $i--)
		{
			$labels[] = date('Y-m', strtotime('-' . $i . ' months'));
		}

		$map_penjualan = array();
		foreach ($penjualan as $row) $map_penjualan[$row->bulan] = (float) $row->total;

		$map_pembelian = array();
		foreach ($pembelian as $row) $map_pembelian[$row->bulan] = (float) $row->total;

		$map_kas_masuk = array();
		$map_kas_keluar = array();
		foreach ($kas as $row)
		{
			if ($row->tipe === 'masuk') $map_kas_masuk[$row->bulan] = (float) $row->total;
			else $map_kas_keluar[$row->bulan] = (float) $row->total;
		}

		$out = array('label' => array(), 'penjualan' => array(), 'pembelian' => array(), 'kas_masuk' => array(), 'kas_keluar' => array());
		foreach ($labels as $bln)
		{
			$out['label'][]     = date('M Y', strtotime($bln . '-01'));
			$out['penjualan'][] = isset($map_penjualan[$bln]) ? $map_penjualan[$bln] : 0;
			$out['pembelian'][] = isset($map_pembelian[$bln]) ? $map_pembelian[$bln] : 0;
			$out['kas_masuk'][] = isset($map_kas_masuk[$bln]) ? $map_kas_masuk[$bln] : 0;
			$out['kas_keluar'][]= isset($map_kas_keluar[$bln]) ? $map_kas_keluar[$bln] : 0;
		}

		return $out;
	}
}
