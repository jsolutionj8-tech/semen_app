<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Laporan_model extends CI_Model {

	/**
	 * Detail baris penjualan (selesai) dalam periode, boleh difilter
	 * pelanggan/produk. Dipakai baik untuk tampilan, export CSV, maupun cetak.
	 */
	public function penjualan($dari, $sampai, $pelanggan_id = null, $produk_id = null)
	{
		$this->db->select('sales_orders.no_so, sales_orders.tanggal, sales_orders.jenis_bayar,
							pelanggan.nama AS pelanggan_nama,
							produk.nama AS produk_nama, produk.satuan,
							sales_order_items.qty, sales_order_items.harga_jual,
							(sales_order_items.qty * sales_order_items.harga_jual) AS subtotal', FALSE)
				  ->from('sales_order_items')
				  ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->join('produk', 'produk.id = sales_order_items.produk_id')
				  ->where('sales_orders.status', 'selesai')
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
	 * Detail baris pembelian (barang yang benar-benar diterima) dalam
	 * periode, boleh difilter supplier.
	 */
	public function pembelian($dari, $sampai, $supplier_id = null)
	{
		$this->db->select('penerimaan_barang.no_penerimaan, penerimaan_barang.tanggal,
							purchase_orders.no_po, supplier.nama AS supplier_nama,
							produk.nama AS produk_nama, produk.satuan,
							penerimaan_barang_items.qty_diterima, penerimaan_barang_items.harga_beli,
							(penerimaan_barang_items.qty_diterima * penerimaan_barang_items.harga_beli) AS subtotal', FALSE)
				  ->from('penerimaan_barang_items')
				  ->join('penerimaan_barang', 'penerimaan_barang.id = penerimaan_barang_items.penerimaan_id')
				  ->join('purchase_orders', 'purchase_orders.id = penerimaan_barang.po_id')
				  ->join('supplier', 'supplier.id = purchase_orders.supplier_id')
				  ->join('produk', 'produk.id = penerimaan_barang_items.produk_id')
				  ->where('penerimaan_barang.tanggal >=', $dari)
				  ->where('penerimaan_barang.tanggal <=', $sampai);

		if ($supplier_id)
		{
			$this->db->where('purchase_orders.supplier_id', $supplier_id);
		}

		return $this->db->order_by('penerimaan_barang.tanggal', 'ASC')->get()->result();
	}

	/**
	 * Ringkasan pergerakan stok per produk (+opsional per gudang) dalam
	 * periode: total masuk, keluar, penyesuaian, dan saldo akhir periode.
	 */
	public function stok_mutasi($dari, $sampai, $gudang_id = null)
	{
		$this->db->select("produk.kode AS produk_kode, produk.nama AS produk_nama, produk.satuan,
							gudang.nama AS gudang_nama,
							SUM(CASE WHEN kartu_stok.tipe = 'masuk' THEN kartu_stok.qty ELSE 0 END) AS total_masuk,
							SUM(CASE WHEN kartu_stok.tipe = 'keluar' THEN kartu_stok.qty ELSE 0 END) AS total_keluar,
							SUM(CASE WHEN kartu_stok.tipe = 'penyesuaian' THEN kartu_stok.qty ELSE 0 END) AS total_penyesuaian,
							MAX(kartu_stok.saldo_akhir) AS saldo_terakhir", FALSE)
				  ->from('kartu_stok')
				  ->join('produk', 'produk.id = kartu_stok.produk_id')
				  ->join('gudang', 'gudang.id = kartu_stok.gudang_id')
				  ->where('kartu_stok.tanggal >=', $dari)
				  ->where('kartu_stok.tanggal <=', $sampai);

		if ($gudang_id)
		{
			$this->db->where('kartu_stok.gudang_id', $gudang_id);
		}

		return $this->db->group_by('kartu_stok.gudang_id, kartu_stok.produk_id')
						  ->order_by('produk.nama', 'ASC')
						  ->get()
						  ->result();
	}

	/**
	 * Laba rugi sederhana dalam periode:
	 * Pendapatan (penjualan selesai - retur) dikurangi HPP (qty terjual x
	 * harga_beli produk saat ini) dikurangi biaya operasional dari buku kas.
	 */
	public function laba_rugi($dari, $sampai)
	{
		$pendapatan = $this->db->select('SUM(sales_order_items.qty * sales_order_items.harga_jual) AS total', FALSE)
								 ->from('sales_order_items')
								 ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
								 ->where('sales_orders.status', 'selesai')
								 ->where('sales_orders.tanggal >=', $dari)
								 ->where('sales_orders.tanggal <=', $sampai)
								 ->get()->row();

		$hpp = $this->db->select('SUM(sales_order_items.qty * produk.harga_beli) AS total', FALSE)
						  ->from('sales_order_items')
						  ->join('sales_orders', 'sales_orders.id = sales_order_items.so_id')
						  ->join('produk', 'produk.id = sales_order_items.produk_id')
						  ->where('sales_orders.status', 'selesai')
						  ->where('sales_orders.tanggal >=', $dari)
						  ->where('sales_orders.tanggal <=', $sampai)
						  ->get()->row();

		$retur = $this->db->select('SUM(retur_penjualan_items.qty_retur * retur_penjualan_items.harga_jual) AS total', FALSE)
							->from('retur_penjualan_items')
							->join('retur_penjualan', 'retur_penjualan.id = retur_penjualan_items.retur_id')
							->where('retur_penjualan.tanggal >=', $dari)
							->where('retur_penjualan.tanggal <=', $sampai)
							->get()->row();

		$operasional = $this->db->select('SUM(jumlah) AS total', FALSE)
								  ->from('kas')
								  ->where('tipe', 'keluar')
								  ->where('kategori', 'operasional')
								  ->where('tanggal >=', $dari)
								  ->where('tanggal <=', $sampai)
								  ->get()->row();

		$pendapatan_bersih = ($pendapatan->total ?: 0) - ($retur->total ?: 0);
		$hpp_total          = (float) ($hpp->total ?: 0);
		$laba_kotor         = $pendapatan_bersih - $hpp_total;
		$biaya_operasional  = (float) ($operasional->total ?: 0);
		$laba_bersih        = $laba_kotor - $biaya_operasional;

		return array(
			'pendapatan'         => (float) ($pendapatan->total ?: 0),
			'retur'              => (float) ($retur->total ?: 0),
			'pendapatan_bersih'  => $pendapatan_bersih,
			'hpp'                => $hpp_total,
			'laba_kotor'         => $laba_kotor,
			'biaya_operasional'  => $biaya_operasional,
			'laba_bersih'        => $laba_bersih,
		);
	}
}
