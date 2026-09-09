<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class StokOpname_model extends MY_Model {

	protected $table    = 'stok_opname';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';

	public function generate_no_opname()
	{
		$last = $this->db->select('id')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		$next = $last ? ((int) $last->id + 1) : 1;
		return 'SO-OP' . date('Y') . str_pad($next, 4, '0', STR_PAD_LEFT);
	}

	public function get_all_with_relations($search = null)
	{
		$this->db->select('stok_opname.*, gudang.nama AS gudang_nama')
				  ->from('stok_opname')
				  ->join('gudang', 'gudang.id = stok_opname.gudang_id');

		if ($search)
		{
			$this->db->like('stok_opname.no_opname', $search);
		}

		return $this->db->order_by('stok_opname.id', 'DESC')->get()->result();
	}

	public function get_with_relations($id)
	{
		return $this->db->select('stok_opname.*, gudang.nama AS gudang_nama')
						  ->from('stok_opname')
						  ->join('gudang', 'gudang.id = stok_opname.gudang_id')
						  ->where('stok_opname.id', $id)
						  ->get()
						  ->row();
	}

	public function get_items($opname_id)
	{
		return $this->db->select('stok_opname_items.*, produk.nama AS produk_nama, produk.kode AS produk_kode, produk.satuan')
						  ->from('stok_opname_items')
						  ->join('produk', 'produk.id = stok_opname_items.produk_id')
						  ->where('opname_id', $opname_id)
						  ->order_by('produk.nama', 'ASC')
						  ->get()
						  ->result();
	}

	/**
	 * Ambil saldo stok berjalan tiap produk aktif untuk satu gudang,
	 * dipakai sebagai qty_sistem awal saat form opname dibuka.
	 */
	public function get_saldo_produk($gudang_id)
	{
		return $this->db->select('produk.id AS produk_id, produk.kode, produk.nama, produk.satuan, COALESCE(stok.qty, 0) AS qty_sistem', FALSE)
						  ->from('produk')
						  ->join('stok', 'stok.produk_id = produk.id AND stok.gudang_id = ' . (int) $gudang_id, 'left')
						  ->where('produk.status', 'active')
						  ->order_by('produk.nama', 'ASC')
						  ->get()
						  ->result();
	}

	/**
	 * Simpan opname + item, dan terapkan penyesuaian ke stok/kartu_stok
	 * untuk tiap item yang selisihnya bukan nol. Satu transaksi.
	 *
	 * $items: array of array('produk_id','qty_sistem','qty_fisik')
	 */
	public function proses($gudang, $items, $tanggal, $catatan, $created_by)
	{
		$this->db->trans_start();

		$no_opname = $this->generate_no_opname();
		$this->db->insert($this->table, array(
			'no_opname'  => $no_opname,
			'tanggal'    => $tanggal,
			'gudang_id'  => $gudang->id,
			'catatan'    => $catatan,
			'created_by' => $created_by,
		));
		$opname_id = $this->db->insert_id();

		foreach ($items as $item)
		{
			$selisih = $item['qty_fisik'] - $item['qty_sistem'];

			$this->db->insert('stok_opname_items', array(
				'opname_id'  => $opname_id,
				'produk_id'  => $item['produk_id'],
				'qty_sistem' => $item['qty_sistem'],
				'qty_fisik'  => $item['qty_fisik'],
				'selisih'    => $selisih,
			));

			if ($selisih === 0)
			{
				continue;
			}

			$this->_set_stok($gudang->id, $item['produk_id'], $item['qty_fisik']);

			$this->db->insert('kartu_stok', array(
				'gudang_id'   => $gudang->id,
				'produk_id'   => $item['produk_id'],
				'tanggal'     => $tanggal,
				'tipe'        => 'penyesuaian',
				'qty'         => abs($selisih),
				'saldo_akhir' => $item['qty_fisik'],
				'referensi'   => $no_opname,
				'keterangan'  => $selisih > 0 ? 'Opname: stok fisik lebih' : 'Opname: stok fisik kurang',
			));
		}

		$this->db->trans_complete();
		return $this->db->trans_status() ? $opname_id : false;
	}

	private function _set_stok($gudang_id, $produk_id, $qty_baru)
	{
		$existing = $this->db->where('gudang_id', $gudang_id)->where('produk_id', $produk_id)->get('stok')->row();

		if ($existing)
		{
			$this->db->where('id', $existing->id)->update('stok', array(
				'qty'        => $qty_baru,
				'updated_at' => date('Y-m-d H:i:s'),
			));
		}
		else
		{
			$this->db->insert('stok', array(
				'gudang_id'  => $gudang_id,
				'produk_id'  => $produk_id,
				'qty'        => $qty_baru,
				'updated_at' => date('Y-m-d H:i:s'),
			));
		}
	}
}
