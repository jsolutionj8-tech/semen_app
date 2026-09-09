<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MutasiStok_model extends MY_Model {

	protected $table    = 'mutasi_stok';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';

	public function generate_no_mutasi()
	{
		$last = $this->db->select('id')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		$next = $last ? ((int) $last->id + 1) : 1;
		return 'MT' . date('Y') . str_pad($next, 4, '0', STR_PAD_LEFT);
	}

	public function get_all_with_relations($search = null, $status = null)
	{
		$this->db->select('mutasi_stok.*, ga.nama AS gudang_asal_nama, gt.nama AS gudang_tujuan_nama')
				  ->from('mutasi_stok')
				  ->join('gudang ga', 'ga.id = mutasi_stok.gudang_asal_id')
				  ->join('gudang gt', 'gt.id = mutasi_stok.gudang_tujuan_id');

		if ($search)
		{
			$this->db->like('mutasi_stok.no_mutasi', $search);
		}
		if ($status)
		{
			$this->db->where('mutasi_stok.status', $status);
		}

		return $this->db->order_by('mutasi_stok.id', 'DESC')->get()->result();
	}

	public function get_with_relations($id)
	{
		return $this->db->select('mutasi_stok.*, ga.nama AS gudang_asal_nama, gt.nama AS gudang_tujuan_nama')
						  ->from('mutasi_stok')
						  ->join('gudang ga', 'ga.id = mutasi_stok.gudang_asal_id')
						  ->join('gudang gt', 'gt.id = mutasi_stok.gudang_tujuan_id')
						  ->where('mutasi_stok.id', $id)
						  ->get()
						  ->row();
	}

	public function get_items($mutasi_id)
	{
		return $this->db->select('mutasi_stok_items.*, produk.nama AS produk_nama, produk.satuan')
						  ->from('mutasi_stok_items')
						  ->join('produk', 'produk.id = mutasi_stok_items.produk_id')
						  ->where('mutasi_id', $mutasi_id)
						  ->get()
						  ->result();
	}

	public function create_with_items($header, $items)
	{
		$this->db->trans_start();

		$header['no_mutasi'] = $this->generate_no_mutasi();
		$this->db->insert($this->table, $header);
		$mutasi_id = $this->db->insert_id();

		foreach ($items as $item)
		{
			$this->db->insert('mutasi_stok_items', array(
				'mutasi_id' => $mutasi_id,
				'produk_id' => $item['produk_id'],
				'qty'       => $item['qty'],
			));
		}

		$this->db->trans_complete();
		return $this->db->trans_status() ? $mutasi_id : false;
	}

	public function replace_items($mutasi_id, $items)
	{
		$this->db->trans_start();

		$this->db->where('mutasi_id', $mutasi_id)->delete('mutasi_stok_items');
		foreach ($items as $item)
		{
			$this->db->insert('mutasi_stok_items', array(
				'mutasi_id' => $mutasi_id,
				'produk_id' => $item['produk_id'],
				'qty'       => $item['qty'],
			));
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Return array kosong bila stok gudang asal cukup untuk semua item,
	 * atau daftar kekurangan: array('produk_nama'=>, 'qty'=>, 'tersedia'=>)
	 */
	public function cek_kecukupan_stok($mutasi_id, $gudang_asal_id)
	{
		$items = $this->get_items($mutasi_id);
		$kurang = array();

		foreach ($items as $item)
		{
			$stok = $this->db->where('gudang_id', $gudang_asal_id)->where('produk_id', $item->produk_id)->get('stok')->row();
			$tersedia = $stok ? (int) $stok->qty : 0;

			if ($tersedia < $item->qty)
			{
				$kurang[] = array(
					'produk_nama' => $item->produk_nama,
					'qty'         => $item->qty,
					'tersedia'    => $tersedia,
				);
			}
		}

		return $kurang;
	}

	/**
	 * Proses mutasi: kurangi stok gudang asal, tambah stok gudang tujuan,
	 * catat kartu_stok di kedua sisi. Panggil cek_kecukupan_stok() dulu.
	 */
	public function proses($mutasi)
	{
		$items = $this->get_items($mutasi->id);

		$this->db->trans_start();

		foreach ($items as $item)
		{
			$saldo_asal = $this->_geser_stok($mutasi->gudang_asal_id, $item->produk_id, -$item->qty);
			$this->db->insert('kartu_stok', array(
				'gudang_id'   => $mutasi->gudang_asal_id,
				'produk_id'   => $item->produk_id,
				'tanggal'     => $mutasi->tanggal,
				'tipe'        => 'keluar',
				'qty'         => $item->qty,
				'saldo_akhir' => $saldo_asal,
				'referensi'   => $mutasi->no_mutasi,
				'keterangan'  => 'Mutasi ke ' . $mutasi->gudang_tujuan_nama,
			));

			$saldo_tujuan = $this->_geser_stok($mutasi->gudang_tujuan_id, $item->produk_id, $item->qty);
			$this->db->insert('kartu_stok', array(
				'gudang_id'   => $mutasi->gudang_tujuan_id,
				'produk_id'   => $item->produk_id,
				'tanggal'     => $mutasi->tanggal,
				'tipe'        => 'masuk',
				'qty'         => $item->qty,
				'saldo_akhir' => $saldo_tujuan,
				'referensi'   => $mutasi->no_mutasi,
				'keterangan'  => 'Mutasi dari ' . $mutasi->gudang_asal_nama,
			));
		}

		$this->db->where('id', $mutasi->id)->update($this->table, array(
			'status'     => 'selesai',
			'updated_at' => date('Y-m-d H:i:s'),
		));

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	private function _geser_stok($gudang_id, $produk_id, $delta)
	{
		$existing = $this->db->where('gudang_id', $gudang_id)->where('produk_id', $produk_id)->get('stok')->row();
		$saldo_baru = ($existing ? $existing->qty : 0) + $delta;

		if ($existing)
		{
			$this->db->where('id', $existing->id)->update('stok', array(
				'qty'        => $saldo_baru,
				'updated_at' => date('Y-m-d H:i:s'),
			));
		}
		else
		{
			$this->db->insert('stok', array(
				'gudang_id'  => $gudang_id,
				'produk_id'  => $produk_id,
				'qty'        => $saldo_baru,
				'updated_at' => date('Y-m-d H:i:s'),
			));
		}

		return $saldo_baru;
	}
}
