<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class SalesOrder_model extends MY_Model {

	protected $table    = 'sales_orders';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';

	public function generate_no_so()
	{
		$last = $this->db->select('id')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		$next = $last ? ((int) $last->id + 1) : 1;
		return 'SO' . date('Y') . str_pad($next, 4, '0', STR_PAD_LEFT);
	}

	public function get_all_with_relations($search = null, $status = null)
	{
		$this->db->select('sales_orders.*, pelanggan.nama AS pelanggan_nama, gudang.nama AS gudang_nama')
				  ->from('sales_orders')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->join('gudang', 'gudang.id = sales_orders.gudang_id');

		if ($search)
		{
			$this->db->group_start()
					  ->like('sales_orders.no_so', $search)
					  ->or_like('pelanggan.nama', $search)
					  ->group_end();
		}

		if ($status)
		{
			$this->db->where('sales_orders.status', $status);
		}

		return $this->db->order_by('sales_orders.id', 'DESC')->get()->result();
	}

	public function get_with_relations($id)
	{
		return $this->db->select('sales_orders.*, pelanggan.nama AS pelanggan_nama, pelanggan.alamat AS pelanggan_alamat, pelanggan.telepon AS pelanggan_telepon, gudang.nama AS gudang_nama, gudang.alamat AS gudang_alamat, armada.nama_kendaraan, armada.plat_nomor, armada.nama_sopir')
						  ->from('sales_orders')
						  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
						  ->join('gudang', 'gudang.id = sales_orders.gudang_id')
						  ->join('armada', 'armada.id = sales_orders.armada_id', 'left')
						  ->where('sales_orders.id', $id)
						  ->get()
						  ->row();
	}

	public function get_items($so_id)
	{
		return $this->db->select('sales_order_items.*, produk.nama AS produk_nama, produk.satuan')
						  ->from('sales_order_items')
						  ->join('produk', 'produk.id = sales_order_items.produk_id')
						  ->where('so_id', $so_id)
						  ->get()
						  ->result();
	}

	public function create_with_items($header, $items)
	{
		$this->db->trans_start();

		$header['no_so'] = $this->generate_no_so();
		$this->db->insert($this->table, $header);
		$so_id = $this->db->insert_id();

		foreach ($items as $item)
		{
			$this->db->insert('sales_order_items', array(
				'so_id'      => $so_id,
				'produk_id'  => $item['produk_id'],
				'qty'        => $item['qty'],
				'harga_jual' => $item['harga_jual'],
			));
		}

		$this->db->trans_complete();
		return $this->db->trans_status() ? $so_id : false;
	}

	public function replace_items($so_id, $items)
	{
		$this->db->trans_start();

		$this->db->where('so_id', $so_id)->delete('sales_order_items');
		foreach ($items as $item)
		{
			$this->db->insert('sales_order_items', array(
				'so_id'      => $so_id,
				'produk_id'  => $item['produk_id'],
				'qty'        => $item['qty'],
				'harga_jual' => $item['harga_jual'],
			));
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	public function total($so_id)
	{
		$row = $this->db->select('SUM(qty * harga_jual) AS total', FALSE)
						  ->where('so_id', $so_id)
						  ->get('sales_order_items')
						  ->row();
		return $row ? (float) $row->total : 0;
	}

	/**
	 * Cek kecukupan stok tiap item terhadap gudang sumber SO.
	 * Return array kosong bila semua cukup, atau daftar kekurangan:
	 * array('produk_nama'=>, 'qty'=>, 'tersedia'=>)
	 */
	public function cek_kecukupan_stok($so_id, $gudang_id)
	{
		$items = $this->get_items($so_id);
		$kurang = array();

		foreach ($items as $item)
		{
			$stok = $this->db->where('gudang_id', $gudang_id)->where('produk_id', $item->produk_id)->get('stok')->row();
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
	 * Proses SO: kurangi stok, catat kartu_stok keluar, buat piutang bila
	 * kredit (atau catat kas masuk bila tunai), tandai status selesai.
	 * Semua dalam satu transaksi. Panggil cek_kecukupan_stok() lebih
	 * dulu di controller.
	 */
	public function proses($so, $created_by = null)
	{
		$items = $this->get_items($so->id);

		$this->db->trans_start();

		foreach ($items as $item)
		{
			$saldo_baru = $this->_kurangi_stok($so->gudang_id, $item->produk_id, $item->qty);

			$this->db->insert('kartu_stok', array(
				'gudang_id'   => $so->gudang_id,
				'produk_id'   => $item->produk_id,
				'tanggal'     => $so->tanggal,
				'tipe'        => 'keluar',
				'qty'         => $item->qty,
				'saldo_akhir' => $saldo_baru,
				'referensi'   => $so->no_so,
				'keterangan'  => 'Penjualan ke pelanggan',
			));
		}

		$this->db->where('id', $so->id)->update($this->table, array(
			'status'     => 'selesai',
			'updated_at' => date('Y-m-d H:i:s'),
		));

		$total = $this->total($so->id);

		if ($so->jenis_bayar === 'kredit')
		{
			$this->db->insert('piutang_pelanggan', array(
				'no_piutang'   => 'PIU' . date('Y') . str_pad($so->id, 4, '0', STR_PAD_LEFT),
				'pelanggan_id' => $so->pelanggan_id,
				'so_id'        => $so->id,
				'tanggal'      => $so->tanggal,
				'jatuh_tempo'  => date('Y-m-d', strtotime($so->tanggal . ' +30 days')),
				'jumlah'       => $total,
			));
		}
		else
		{
			$this->load->model('Kas_model');
			$this->Kas_model->catat('masuk', 'penjualan_tunai', $total, $so->tanggal,
				'Penjualan tunai ' . $so->no_so, $so->no_so, $created_by);
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	private function _kurangi_stok($gudang_id, $produk_id, $qty)
	{
		$existing = $this->db->where('gudang_id', $gudang_id)->where('produk_id', $produk_id)->get('stok')->row();
		$saldo_baru = ($existing ? $existing->qty : 0) - $qty;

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
