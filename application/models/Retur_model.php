<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Retur_model extends MY_Model {

	protected $table    = 'retur_penjualan';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';
	protected $company_scoped = true;

	public function generate_no_retur($tanggal = null)
	{
		return $this->generate_doc_no('no_retur', 'RET', $tanggal);
	}

	public function get_by_so($so_id)
	{
		$this->scope();
		return $this->db->where('so_id', $so_id)->order_by('id', 'DESC')->get($this->table)->result();
	}

	public function get_all_with_relations($search = null)
	{
		$this->db->select('retur_penjualan.*, sales_orders.no_so, pelanggan.nama AS pelanggan_nama')
				  ->from('retur_penjualan')
				  ->join('sales_orders', 'sales_orders.id = retur_penjualan.so_id')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id');
		$this->scope('retur_penjualan');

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
		$this->db->select('retur_penjualan.*, sales_orders.no_so, sales_orders.gudang_id, sales_orders.jenis_bayar, gudang.nama AS gudang_nama, pelanggan.nama AS pelanggan_nama')
				  ->from('retur_penjualan')
				  ->join('sales_orders', 'sales_orders.id = retur_penjualan.so_id')
				  ->join('gudang', 'gudang.id = sales_orders.gudang_id')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->where('retur_penjualan.id', $id);
		$this->scope('retur_penjualan');

		return $this->db->get()->row();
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
		// Hanya item milik SO ini, qty tidak melebihi sisa yang bisa diretur
		// (barang yang sudah dikirim dikurangi retur sebelumnya)
		// menurut database, harga mengikuti harga jual di SO.
		$so_items = array();
		foreach ($this->db->where('so_id', $so->id)->get('sales_order_items')->result() as $row)
		{
			$so_items[$row->id] = $row;
		}

		$items = array_filter($items, function ($item) use ($so_items) {
			$qty = (int) $item['qty_retur'];
			if ($qty <= 0 || !isset($so_items[$item['so_item_id']]))
			{
				return false;
			}
			$so_item = $so_items[$item['so_item_id']];
			return $qty <= ($so_item->qty_kirim - $so_item->qty_retur);
		});

		foreach ($items as $i => $item)
		{
			$items[$i]['produk_id']  = $so_items[$item['so_item_id']]->produk_id;
			// harga bersih per unit (setelah diskon baris)
			$si = $so_items[$item['so_item_id']];
			$items[$i]['harga_jual'] = $si->qty > 0 ? round($si->harga_jual - $si->diskon / $si->qty, 2) : $si->harga_jual;
		}

		if (empty($items))
		{
			return false;
		}

		$this->db->trans_start();

		$this->load->model('Stok_model');

		$no_retur = $this->generate_no_retur($tanggal);
		$this->db->insert($this->table, array(
			'company_id' => active_company_id(),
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

			$saldo_baru = $this->Stok_model->geser($so->gudang_id, $item['produk_id'], $qty);
			$this->Stok_model->catat_kartu($so->gudang_id, $item['produk_id'], $tanggal, 'masuk', $qty,
				$saldo_baru, $no_retur, 'Retur penjualan');

			$total_retur += $qty * $harga;
		}

		if ($so->jenis_bayar === 'kredit')
		{
			$piutang = $this->db->where('so_id', $so->id)->where('company_id', active_company_id())->get('piutang_pelanggan')->row();
			if ($piutang)
			{
				// piutang mencakup PPN, jadi pengurangannya ikut PPN
				$ppn_persen  = isset($so->ppn_persen) ? (float) $so->ppn_persen : 0;
				$nilai_retur = round($total_retur * (1 + $ppn_persen / 100));
				$jumlah_baru = max($piutang->jumlah_dibayar, $piutang->jumlah - $nilai_retur);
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

}
