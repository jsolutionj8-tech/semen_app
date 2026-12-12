<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ledger stok per perusahaan + gudang + produk.
 *
 * Seluruh perubahan saldo stok (penerimaan, penjualan, retur, mutasi,
 * opname, transfer antar perusahaan) WAJIB lewat geser()/set_qty() dan
 * catat_kartu() di model ini, supaya company_id selalu terisi benar.
 */
class Stok_model extends MY_Model {

	protected $table          = 'stok';
	protected $company_scoped = true;

	public function get_saldo($gudang_id = null, $search = null)
	{
		$this->db->select('stok.*, produk.kode AS produk_kode, produk.nama AS produk_nama, produk.satuan, produk.stok_minimum, gudang.nama AS gudang_nama')
				  ->from('stok')
				  ->join('produk', 'produk.id = stok.produk_id')
				  ->join('gudang', 'gudang.id = stok.gudang_id');
		$this->scope('stok');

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
		$this->db->select('stok.*, produk.kode AS produk_kode, produk.nama AS produk_nama, produk.satuan, produk.stok_minimum, gudang.nama AS gudang_nama')
				  ->from('stok')
				  ->join('produk', 'produk.id = stok.produk_id')
				  ->join('gudang', 'gudang.id = stok.gudang_id')
				  ->where('produk.status', 'active')
				  ->where('stok.qty <=', 'produk.stok_minimum', FALSE);
		$this->scope('stok');

		return $this->db->order_by('stok.qty', 'ASC')
						  ->limit($limit)
						  ->get()
						  ->result();
	}

	public function count_low_stock()
	{
		$this->db->from('stok')
				  ->join('produk', 'produk.id = stok.produk_id')
				  ->where('produk.status', 'active')
				  ->where('stok.qty <=', 'produk.stok_minimum', FALSE);
		$this->scope('stok');

		return (int) $this->db->count_all_results();
	}

	public function get_kartu($gudang_id = null, $produk_id = null, $limit = 100)
	{
		$this->db->select('kartu_stok.*, produk.nama AS produk_nama, gudang.nama AS gudang_nama')
				  ->from('kartu_stok')
				  ->join('produk', 'produk.id = kartu_stok.produk_id')
				  ->join('gudang', 'gudang.id = kartu_stok.gudang_id');
		$this->scope('kartu_stok');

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

	// -----------------------------------------------------------------
	// Operasi ledger (dipanggil dari model transaksi)
	// -----------------------------------------------------------------

	/** Saldo stok saat ini. $company_id default = perusahaan aktif. */
	public function qty($gudang_id, $produk_id, $company_id = null)
	{
		$row = $this->_row($gudang_id, $produk_id, $company_id);
		return $row ? (int) $row->qty : 0;
	}

	/** Tambah (delta > 0) / kurangi (delta < 0) stok. Return saldo baru. */
	public function geser($gudang_id, $produk_id, $delta, $company_id = null)
	{
		$company_id = $company_id ?: active_company_id();
		$existing   = $this->_row($gudang_id, $produk_id, $company_id);
		$saldo_baru = ($existing ? (int) $existing->qty : 0) + (int) $delta;

		$this->_simpan($existing, $gudang_id, $produk_id, $saldo_baru, $company_id);
		return $saldo_baru;
	}

	/** Set saldo stok ke nilai absolut (dipakai stok opname). */
	public function set_qty($gudang_id, $produk_id, $qty_baru, $company_id = null)
	{
		$company_id = $company_id ?: active_company_id();
		$existing   = $this->_row($gudang_id, $produk_id, $company_id);

		$this->_simpan($existing, $gudang_id, $produk_id, (int) $qty_baru, $company_id);
		return (int) $qty_baru;
	}

	/** Catat satu baris kartu stok. $tipe: masuk|keluar|penyesuaian. */
	public function catat_kartu($gudang_id, $produk_id, $tanggal, $tipe, $qty, $saldo_akhir, $referensi, $keterangan, $company_id = null)
	{
		$this->db->insert('kartu_stok', array(
			'company_id'  => $company_id ?: active_company_id(),
			'gudang_id'   => $gudang_id,
			'produk_id'   => $produk_id,
			'tanggal'     => $tanggal,
			'tipe'        => $tipe,
			'qty'         => abs((int) $qty),
			'saldo_akhir' => $saldo_akhir,
			'referensi'   => $referensi,
			'keterangan'  => $keterangan,
		));
	}

	private function _row($gudang_id, $produk_id, $company_id = null)
	{
		return $this->db->where('company_id', $company_id ?: active_company_id())
						  ->where('gudang_id', $gudang_id)
						  ->where('produk_id', $produk_id)
						  ->get('stok')
						  ->row();
	}

	private function _simpan($existing, $gudang_id, $produk_id, $qty, $company_id)
	{
		if ($existing)
		{
			$this->db->where('id', $existing->id)->update('stok', array(
				'qty'        => $qty,
				'updated_at' => date('Y-m-d H:i:s'),
			));
		}
		else
		{
			$this->db->insert('stok', array(
				'company_id' => $company_id,
				'gudang_id'  => $gudang_id,
				'produk_id'  => $produk_id,
				'qty'        => $qty,
				'updated_at' => date('Y-m-d H:i:s'),
			));
		}
	}
}
