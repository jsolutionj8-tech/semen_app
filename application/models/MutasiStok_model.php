<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MutasiStok_model extends MY_Model {

	protected $table    = 'mutasi_stok';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';
	protected $company_scoped = true;

	public function generate_no_mutasi($tanggal = null)
	{
		return $this->generate_doc_no('no_mutasi', 'MT', $tanggal);
	}

	public function get_all_with_relations($search = null, $status = null)
	{
		$this->db->select('mutasi_stok.*, ga.nama AS gudang_asal_nama, gt.nama AS gudang_tujuan_nama')
				  ->from('mutasi_stok')
				  ->join('gudang ga', 'ga.id = mutasi_stok.gudang_asal_id')
				  ->join('gudang gt', 'gt.id = mutasi_stok.gudang_tujuan_id');
		$this->scope('mutasi_stok');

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
		$this->db->select('mutasi_stok.*, ga.nama AS gudang_asal_nama, gt.nama AS gudang_tujuan_nama')
				  ->from('mutasi_stok')
				  ->join('gudang ga', 'ga.id = mutasi_stok.gudang_asal_id')
				  ->join('gudang gt', 'gt.id = mutasi_stok.gudang_tujuan_id')
				  ->where('mutasi_stok.id', $id);
		$this->scope('mutasi_stok');

		return $this->db->get()->row();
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

		$header['company_id'] = active_company_id();
		$header['no_mutasi']  = $this->generate_no_mutasi(isset($header['tanggal']) ? $header['tanggal'] : null);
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
		$this->load->model('Stok_model');
		$items = $this->get_items($mutasi_id);
		$kurang = array();

		foreach ($items as $item)
		{
			$tersedia = $this->Stok_model->qty($gudang_asal_id, $item->produk_id);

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
		$this->load->model('Stok_model');
		$items = $this->get_items($mutasi->id);

		$this->db->trans_start();

		foreach ($items as $item)
		{
			$saldo_asal = $this->Stok_model->geser($mutasi->gudang_asal_id, $item->produk_id, -$item->qty);
			$this->Stok_model->catat_kartu($mutasi->gudang_asal_id, $item->produk_id, $mutasi->tanggal, 'keluar', $item->qty,
				$saldo_asal, $mutasi->no_mutasi, 'Mutasi ke ' . $mutasi->gudang_tujuan_nama);

			$saldo_tujuan = $this->Stok_model->geser($mutasi->gudang_tujuan_id, $item->produk_id, $item->qty);
			$this->Stok_model->catat_kartu($mutasi->gudang_tujuan_id, $item->produk_id, $mutasi->tanggal, 'masuk', $item->qty,
				$saldo_tujuan, $mutasi->no_mutasi, 'Mutasi dari ' . $mutasi->gudang_asal_nama);
		}

		$this->db->where('id', $mutasi->id)->update($this->table, array(
			'status'     => 'selesai',
			'updated_at' => date('Y-m-d H:i:s'),
		));

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

}
