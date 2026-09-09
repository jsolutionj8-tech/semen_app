<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Stok_model extends MY_Model {

	protected $table = 'stok';

	public function get_saldo($gudang_id = null, $search = null)
	{
		$this->db->select('stok.*, produk.kode AS produk_kode, produk.nama AS produk_nama, produk.satuan, produk.stok_minimum, gudang.nama AS gudang_nama')
				  ->from('stok')
				  ->join('produk', 'produk.id = stok.produk_id')
				  ->join('gudang', 'gudang.id = stok.gudang_id');

		if ($gudang_id)
		{
			$this->db->where('stok.gudang_id', $gudang_id);
		}

		if ($search)
		{
			$this->db->group_start()
					  ->like('produk.nama', $search)
					  ->or_like('produk.kode', $search)
					  ->group_end();
		}

		return $this->db->order_by('produk.nama', 'ASC')->get()->result();
	}

	/**
	 * Baris stok (gudang+produk) yang qty-nya sudah di titik atau di bawah
	 * stok_minimum produk terkait. Dipakai untuk notifikasi di dashboard.
	 */
	public function get_low_stock($limit = 10)
	{
		return $this->db->select('stok.*, produk.kode AS produk_kode, produk.nama AS produk_nama, produk.satuan, produk.stok_minimum, gudang.nama AS gudang_nama')
						  ->from('stok')
						  ->join('produk', 'produk.id = stok.produk_id')
						  ->join('gudang', 'gudang.id = stok.gudang_id')
						  ->where('produk.status', 'active')
						  ->where('stok.qty <=', 'produk.stok_minimum', FALSE)
						  ->order_by('stok.qty', 'ASC')
						  ->limit($limit)
						  ->get()
						  ->result();
	}

	public function count_low_stock()
	{
		return (int) $this->db->from('stok')
								->join('produk', 'produk.id = stok.produk_id')
								->where('produk.status', 'active')
								->where('stok.qty <=', 'produk.stok_minimum', FALSE)
								->count_all_results();
	}

	public function get_kartu($gudang_id = null, $produk_id = null, $limit = 100)
	{
		$this->db->select('kartu_stok.*, produk.nama AS produk_nama, gudang.nama AS gudang_nama')
				  ->from('kartu_stok')
				  ->join('produk', 'produk.id = kartu_stok.produk_id')
				  ->join('gudang', 'gudang.id = kartu_stok.gudang_id');

		if ($gudang_id)
		{
			$this->db->where('kartu_stok.gudang_id', $gudang_id);
		}
		if ($produk_id)
		{
			$this->db->where('kartu_stok.produk_id', $produk_id);
		}

		return $this->db->order_by('kartu_stok.id', 'DESC')->limit($limit)->get()->result();
	}
}
