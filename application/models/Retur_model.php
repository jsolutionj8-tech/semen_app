<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Retur_model extends MY_Model {

	protected $table    = 'retur_penjualan';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';

	public function generate_no_retur()
	{
		$last = $this->db->select('id')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		$next = $last ? ((int) $last->id + 1) : 1;
		return 'RET' . date('Y') . str_pad($next, 4, '0', STR_PAD_LEFT);
	}

	public function get_all_with_relations($search = null)
	{
		$this->db->select('retur_penjualan.*, sales_orders.no_so, pelanggan.nama AS pelanggan_nama')
				  ->from('retur_penjualan')
				  ->join('sales_orders', 'sales_orders.id = retur_penjualan.so_id')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id');

		if ($search)
		{
			$this->db->group_start()
					  ->like('retur_penjualan.no_retur', $search)
					  ->or_like('sales_orders.no_so', $search)
					  ->or_like('pelanggan.nama', $search)
					  ->group_end();
		}

		return $this->db->order_by('retur_penjualan.id', 'DESC')->get()->result();
	}

	public function get_with_relations($id)
	{
		return $this->db->select('retur_penjualan.*, sales_orders.no_so, sales_orders.gudang_id, sales_orders.jenis_bayar, gudang.nama AS gudang_nama, pelanggan.nama AS pelanggan_nama')
						  ->from('retur_penjualan')
						  ->join('sales_orders', 'sales_orders.id = retur_penjualan.so_id')
						  ->join('gudang', 'gudang.id = sales_orders.gudang_id')
						  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
						  ->where('retur_penjualan.id', $id)
						  ->get()
						  ->row();
	}

	public function get_items($retur_id)
	{
		return $this->db->select('retur_penjualan_items.*, produk.nama AS produk_nama, produk.satuan')
						  ->from('retur_penjualan_items')
						  ->join('produk', 'produk.id = retur_penjualan_items.produk_id')
						  ->where('retur_id', $retur_id)
						  ->get()
						  ->result();
	}

	/**
	 * Proses retur dalam satu transaksi: simpan retur + item, tambah
	 * qty_retur pada item SO asal, kembalikan stok + catat kartu_stok,
	 * dan kurangi piutang bila penjualan asalnya kredit.
	 *
	 * $so     : row sales_orders (id, gudang_id, jenis_bayar)
	 * $items  : array of array('so_item_id','produk_id','qty_retur','harga_jual')
	 */
	public function proses($so, $items, $tanggal, $alasan, $created_by)
	{
		$items = array_filter($items, function ($item) {
			return (int) $item['qty_retur'] > 0;
		});

		if (empty($items))
		{
			return false;
		}

		$this->db->trans_start();

		$no_retur = $this->generate_no_retur();
		$this->db->insert($this->table, array(
			'no_retur'   => $no_retur,
			'so_id'      => $so->id,
			'tanggal'    => $tanggal,
			'alasan'     => $alasan,
			'created_by' => $created_by,
		));
		$retur_id = $this->db->insert_id();

		$total_retur = 0;

		foreach ($items as $item)
		{
			$qty   = (int) $item['qty_retur'];
			$harga = (float) $item['harga_jual'];

			$this->db->insert('retur_penjualan_items', array(
				'retur_id'   => $retur_id,
				'so_item_id' => $item['so_item_id'],
				'produk_id'  => $item['produk_id'],
				'qty_retur'  => $qty,
				'harga_jual' => $harga,
			));

			$this->db->set('qty_retur', 'qty_retur + ' . (int) $qty, FALSE)
					  ->where('id', $item['so_item_id'])
					  ->update('sales_order_items');

			$saldo_baru = $this->_tambah_stok($so->gudang_id, $item['produk_id'], $qty);

			$this->db->insert('kartu_stok', array(
				'gudang_id'   => $so->gudang_id,
				'produk_id'   => $item['produk_id'],
				'tanggal'     => $tanggal,
				'tipe'        => 'masuk',
				'qty'         => $qty,
				'saldo_akhir' => $saldo_baru,
				'referensi'   => $no_retur,
				'keterangan'  => 'Retur penjualan',
			));

			$total_retur += $qty * $harga;
		}

		if ($so->jenis_bayar === 'kredit')
		{
			$piutang = $this->db->where('so_id', $so->id)->get('piutang_pelanggan')->row();
			if ($piutang)
			{
				$jumlah_baru = max($piutang->jumlah_dibayar, $piutang->jumlah - $total_retur);
				$status = $jumlah_baru <= $piutang->jumlah_dibayar ? 'lunas' : ($piutang->jumlah_dibayar > 0 ? 'lunas_sebagian' : 'belum_lunas');

				$this->db->where('id', $piutang->id)->update('piutang_pelanggan', array(
					'jumlah' => $jumlah_baru,
					'status' => $status,
				));
			}
		}

		$this->db->trans_complete();
		return $this->db->trans_status() ? $retur_id : false;
	}

	private function _tambah_stok($gudang_id, $produk_id, $qty)
	{
		$existing = $this->db->where('gudang_id', $gudang_id)->where('produk_id', $produk_id)->get('stok')->row();
		$saldo_baru = ($existing ? $existing->qty : 0) + $qty;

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
