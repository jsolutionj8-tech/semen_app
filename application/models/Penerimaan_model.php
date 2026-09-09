<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Penerimaan_model extends MY_Model {

	protected $table    = 'penerimaan_barang';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';

	public function generate_no_penerimaan()
	{
		$last = $this->db->select('id')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		$next = $last ? ((int) $last->id + 1) : 1;
		return 'GR' . date('Y') . str_pad($next, 4, '0', STR_PAD_LEFT);
	}

	public function get_all_with_relations($search = null)
	{
		$this->db->select('penerimaan_barang.*, purchase_orders.no_po, supplier.nama AS supplier_nama')
				  ->from('penerimaan_barang')
				  ->join('purchase_orders', 'purchase_orders.id = penerimaan_barang.po_id')
				  ->join('supplier', 'supplier.id = purchase_orders.supplier_id');

		if ($search)
		{
			$this->db->group_start()
					  ->like('penerimaan_barang.no_penerimaan', $search)
					  ->or_like('purchase_orders.no_po', $search)
					  ->or_like('supplier.nama', $search)
					  ->group_end();
		}

		return $this->db->order_by('penerimaan_barang.id', 'DESC')->get()->result();
	}

	public function get_with_relations($id)
	{
		return $this->db->select('penerimaan_barang.*, purchase_orders.no_po, purchase_orders.gudang_id, gudang.nama AS gudang_nama, supplier.nama AS supplier_nama')
						  ->from('penerimaan_barang')
						  ->join('purchase_orders', 'purchase_orders.id = penerimaan_barang.po_id')
						  ->join('gudang', 'gudang.id = purchase_orders.gudang_id')
						  ->join('supplier', 'supplier.id = purchase_orders.supplier_id')
						  ->where('penerimaan_barang.id', $id)
						  ->get()
						  ->row();
	}

	public function get_items($penerimaan_id)
	{
		return $this->db->select('penerimaan_barang_items.*, produk.nama AS produk_nama, produk.satuan')
						  ->from('penerimaan_barang_items')
						  ->join('produk', 'produk.id = penerimaan_barang_items.produk_id')
						  ->where('penerimaan_id', $penerimaan_id)
						  ->get()
						  ->result();
	}

	/**
	 * Proses penerimaan barang dalam satu transaksi:
	 * simpan penerimaan + item, update qty_diterima & status PO,
	 * update saldo stok + kartu stok, dan buat hutang ke supplier.
	 *
	 * $po        : row purchase_orders (harus punya id, gudang_id, supplier_id)
	 * $items     : array of array('po_item_id','produk_id','qty_diterima','harga_beli')
	 * $tanggal   : Y-m-d
	 * $catatan   : string|null
	 * $created_by: user id
	 *
	 * Return: penerimaan_id, atau FALSE bila gagal / tidak ada item valid.
	 */
	public function proses($po, $items, $tanggal, $catatan, $created_by)
	{
		$items = array_filter($items, function ($item) {
			return (int) $item['qty_diterima'] > 0;
		});

		if (empty($items))
		{
			return false;
		}

		$this->db->trans_start();

		$no_penerimaan = $this->generate_no_penerimaan();
		$this->db->insert($this->table, array(
			'no_penerimaan' => $no_penerimaan,
			'po_id'         => $po->id,
			'tanggal'       => $tanggal,
			'catatan'       => $catatan,
			'created_by'    => $created_by,
		));
		$penerimaan_id = $this->db->insert_id();

		$total_hutang = 0;

		foreach ($items as $item)
		{
			$qty   = (int) $item['qty_diterima'];
			$harga = (float) $item['harga_beli'];

			$this->db->insert('penerimaan_barang_items', array(
				'penerimaan_id' => $penerimaan_id,
				'po_item_id'    => $item['po_item_id'],
				'produk_id'     => $item['produk_id'],
				'qty_diterima'  => $qty,
				'harga_beli'    => $harga,
			));

			$this->db->set('qty_diterima', 'qty_diterima + ' . (int) $qty, FALSE)
					  ->where('id', $item['po_item_id'])
					  ->update('purchase_order_items');

			$saldo_baru = $this->_tambah_stok($po->gudang_id, $item['produk_id'], $qty);

			$this->db->insert('kartu_stok', array(
				'gudang_id'   => $po->gudang_id,
				'produk_id'   => $item['produk_id'],
				'tanggal'     => $tanggal,
				'tipe'        => 'masuk',
				'qty'         => $qty,
				'saldo_akhir' => $saldo_baru,
				'referensi'   => $no_penerimaan,
				'keterangan'  => 'Penerimaan barang PO',
			));

			$total_hutang += $qty * $harga;
		}

		$this->_update_status_po($po->id);

		$this->db->insert('hutang_supplier', array(
			'no_hutang'    => 'HT' . date('Y') . str_pad($penerimaan_id, 4, '0', STR_PAD_LEFT),
			'supplier_id'  => $po->supplier_id,
			'penerimaan_id'=> $penerimaan_id,
			'tanggal'      => $tanggal,
			'jatuh_tempo'  => date('Y-m-d', strtotime($tanggal . ' +30 days')),
			'jumlah'       => $total_hutang,
		));

		$this->db->trans_complete();
		return $this->db->trans_status() ? $penerimaan_id : false;
	}

	private function _tambah_stok($gudang_id, $produk_id, $qty)
	{
		$existing = $this->db->where('gudang_id', $gudang_id)->where('produk_id', $produk_id)->get('stok')->row();

		if ($existing)
		{
			$saldo_baru = $existing->qty + $qty;
			$this->db->where('id', $existing->id)->update('stok', array(
				'qty'        => $saldo_baru,
				'updated_at' => date('Y-m-d H:i:s'),
			));
		}
		else
		{
			$saldo_baru = $qty;
			$this->db->insert('stok', array(
				'gudang_id'  => $gudang_id,
				'produk_id'  => $produk_id,
				'qty'        => $saldo_baru,
				'updated_at' => date('Y-m-d H:i:s'),
			));
		}

		return $saldo_baru;
	}

	private function _update_status_po($po_id)
	{
		$items = $this->db->select('qty_order, qty_diterima')->where('po_id', $po_id)->get('purchase_order_items')->result();

		$selesai = true;
		$ada_diterima = false;

		foreach ($items as $item)
		{
			if ($item->qty_diterima > 0)
			{
				$ada_diterima = true;
			}
			if ($item->qty_diterima < $item->qty_order)
			{
				$selesai = false;
			}
		}

		$status = $selesai ? 'selesai' : ($ada_diterima ? 'diterima_sebagian' : 'dikirim');

		$this->db->where('id', $po_id)->update('purchase_orders', array(
			'status'     => $status,
			'updated_at' => date('Y-m-d H:i:s'),
		));
	}
}
