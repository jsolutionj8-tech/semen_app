<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class PurchaseOrder_model extends MY_Model {

	protected $table    = 'purchase_orders';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';

	public function generate_no_po()
	{
		$last = $this->db->select('id')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		$next = $last ? ((int) $last->id + 1) : 1;
		return 'PO' . date('Y') . str_pad($next, 4, '0', STR_PAD_LEFT);
	}

	public function get_all_with_relations($search = null, $status = null)
	{
		$this->db->select('purchase_orders.*, supplier.nama AS supplier_nama, gudang.nama AS gudang_nama')
				  ->from('purchase_orders')
				  ->join('supplier', 'supplier.id = purchase_orders.supplier_id')
				  ->join('gudang', 'gudang.id = purchase_orders.gudang_id');

		if ($search)
		{
			$this->db->group_start()
					  ->like('purchase_orders.no_po', $search)
					  ->or_like('supplier.nama', $search)
					  ->group_end();
		}

		if ($status)
		{
			$this->db->where('purchase_orders.status', $status);
		}

		return $this->db->order_by('purchase_orders.id', 'DESC')->get()->result();
	}

	public function get_with_relations($id)
	{
		return $this->db->select('purchase_orders.*, supplier.nama AS supplier_nama, gudang.nama AS gudang_nama')
						  ->from('purchase_orders')
						  ->join('supplier', 'supplier.id = purchase_orders.supplier_id')
						  ->join('gudang', 'gudang.id = purchase_orders.gudang_id')
						  ->where('purchase_orders.id', $id)
						  ->get()
						  ->row();
	}

	public function get_items($po_id)
	{
		return $this->db->select('purchase_order_items.*, produk.nama AS produk_nama, produk.satuan')
						  ->from('purchase_order_items')
						  ->join('produk', 'produk.id = purchase_order_items.produk_id')
						  ->where('po_id', $po_id)
						  ->get()
						  ->result();
	}

	public function get_open_for_penerimaan()
	{
		return $this->db->select('purchase_orders.*, supplier.nama AS supplier_nama')
						  ->from('purchase_orders')
						  ->join('supplier', 'supplier.id = purchase_orders.supplier_id')
						  ->where_in('purchase_orders.status', array('dikirim', 'diterima_sebagian'))
						  ->order_by('purchase_orders.id', 'DESC')
						  ->get()
						  ->result();
	}

	/**
	 * Simpan PO beserta item-nya dalam satu transaksi.
	 * $items: array of array('produk_id'=>, 'qty_order'=>, 'harga_beli'=>)
	 */
	public function create_with_items($header, $items)
	{
		$this->db->trans_start();

		$header['no_po'] = $this->generate_no_po();
		$this->db->insert($this->table, $header);
		$po_id = $this->db->insert_id();

		foreach ($items as $item)
		{
			$this->db->insert('purchase_order_items', array(
				'po_id'      => $po_id,
				'produk_id'  => $item['produk_id'],
				'qty_order'  => $item['qty_order'],
				'harga_beli' => $item['harga_beli'],
			));
		}

		$this->db->trans_complete();
		return $this->db->trans_status() ? $po_id : false;
	}

	public function replace_items($po_id, $items)
	{
		$this->db->trans_start();

		$this->db->where('po_id', $po_id)->delete('purchase_order_items');
		foreach ($items as $item)
		{
			$this->db->insert('purchase_order_items', array(
				'po_id'      => $po_id,
				'produk_id'  => $item['produk_id'],
				'qty_order'  => $item['qty_order'],
				'harga_beli' => $item['harga_beli'],
			));
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	public function total($po_id)
	{
		$row = $this->db->select('SUM(qty_order * harga_beli) AS total', FALSE)
						  ->where('po_id', $po_id)
						  ->get('purchase_order_items')
						  ->row();
		return $row ? (float) $row->total : 0;
	}
}
