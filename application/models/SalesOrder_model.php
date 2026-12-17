<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class SalesOrder_model extends MY_Model {

	protected $table    = 'sales_orders';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';
	protected $company_scoped = true;

	public function generate_no_so($tanggal = null)
	{
		return $this->generate_doc_no('no_so', 'SO', $tanggal);
	}

	public function get_all_with_relations($search = null, $status = null)
	{
		$this->db->select('sales_orders.*, pelanggan.nama AS pelanggan_nama, gudang.nama AS gudang_nama')
				  ->from('sales_orders')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->join('gudang', 'gudang.id = sales_orders.gudang_id');
		$this->scope('sales_orders');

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
		$this->db->select('sales_orders.*, pelanggan.nama AS pelanggan_nama, pelanggan.alamat AS pelanggan_alamat, pelanggan.telepon AS pelanggan_telepon, pelanggan.contact_person AS pelanggan_cp, gudang.nama AS gudang_nama, gudang.alamat AS gudang_alamat, armada.nama_kendaraan, armada.plat_nomor, armada.nama_sopir, pembuat.full_name AS dibuat_oleh, penyetuju.full_name AS diapprove_oleh')
				  ->from('sales_orders')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->join('gudang', 'gudang.id = sales_orders.gudang_id')
				  ->join('armada', 'armada.id = sales_orders.armada_id', 'left')
				  ->join('users pembuat', 'pembuat.id = sales_orders.created_by', 'left')
				  ->join('users penyetuju', 'penyetuju.id = sales_orders.approved_by', 'left')
				  ->where('sales_orders.id', $id);
		$this->scope('sales_orders');

		return $this->db->get()->row();
	}

	public function get_items($so_id)
	{
		return $this->db->select('sales_order_items.*, produk.kode AS produk_kode, produk.nama AS produk_nama, produk.satuan')
						  ->from('sales_order_items')
						  ->join('produk', 'produk.id = sales_order_items.produk_id')
						  ->where('so_id', $so_id)
						  ->get()
						  ->result();
	}

	public function create_with_items($header, $items)
	{
		$this->db->trans_start();

		$header['company_id'] = active_company_id();
		$header['no_so']      = $this->generate_no_so(isset($header['tanggal']) ? $header['tanggal'] : null);
		$this->db->insert($this->table, $header);
		$so_id = $this->db->insert_id();

		foreach ($items as $item)
		{
			$this->db->insert('sales_order_items', array(
				'so_id'      => $so_id,
				'produk_id'  => $item['produk_id'],
				'qty'        => $item['qty'],
				'harga_jual' => $item['harga_jual'],
				'diskon'     => $item['diskon'],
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
				'diskon'     => $item['diskon'],
			));
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/** Total akhir order (setelah diskon, + PPN, + biaya lain-lain). */
	public function total($so_id)
	{
		return $this->rincian($so_id)['total'];
	}

	/**
	 * Rincian nilai order:
	 *   subtotal (qty x harga) - diskon = dpp; ppn = dpp x ppn_persen;
	 *   total = dpp + ppn + biaya_lain.
	 */
	public function rincian($so_id)
	{
		$row = $this->db->select('SUM(qty * harga_jual) AS subtotal, SUM(diskon) AS diskon', FALSE)
						  ->where('so_id', $so_id)
						  ->get('sales_order_items')
						  ->row();
		$so = $this->db->select('ppn_persen, biaya_lain')->where('id', $so_id)->get($this->table)->row();

		$subtotal   = $row ? (float) $row->subtotal : 0;
		$diskon     = $row ? (float) $row->diskon : 0;
		$dpp        = $subtotal - $diskon;
		$ppn_persen = $so ? (float) $so->ppn_persen : 0;
		$ppn        = round($dpp * $ppn_persen / 100);
		$biaya_lain = $so ? (float) $so->biaya_lain : 0;

		return array(
			'subtotal'   => $subtotal,
			'diskon'     => $diskon,
			'dpp'        => $dpp,
			'ppn_persen' => $ppn_persen,
			'ppn'        => $ppn,
			'biaya_lain' => $biaya_lain,
			'total'      => $dpp + $ppn + $biaya_lain,
		);
	}

	/**
	 * Cek kecukupan stok tiap item terhadap gudang sumber SO.
	 * Return array kosong bila semua cukup, atau daftar kekurangan:
	 * array('produk_nama'=>, 'qty'=>, 'tersedia'=>)
	 */
	public function cek_kecukupan_stok($so_id, $gudang_id)
	{
		$this->load->model('Stok_model');
		$items = $this->get_items($so_id);
		$kurang = array();

		foreach ($items as $item)
		{
			$tersedia = $this->Stok_model->qty($gudang_id, $item->produk_id);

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
	 * Proses (approve) SO: kurangi stok, catat kartu_stok keluar, buat piutang bila
	 * kredit (atau catat kas masuk bila tunai/transfer), tandai status
	 * selesai. Semua dalam satu transaksi. Stok boleh menjadi minus;
	 * cek_kecukupan_stok() hanya dipakai controller untuk peringatan.
	 */
	public function proses($so, $created_by = null)
	{
		$this->load->model('Stok_model');
		$items = $this->get_items($so->id);

		$this->db->trans_start();

		foreach ($items as $item)
		{
			$saldo_baru = $this->Stok_model->geser($so->gudang_id, $item->produk_id, -$item->qty);
			$this->Stok_model->catat_kartu($so->gudang_id, $item->produk_id, $so->tanggal, 'keluar', $item->qty,
				$saldo_baru, $so->no_so, 'Penjualan ke pelanggan');
		}

		$this->db->where('id', $so->id)->update($this->table, array(
			'status'      => 'selesai',
			'approved_by' => $created_by,
			'approved_at' => date('Y-m-d H:i:s'),
			'updated_at'  => date('Y-m-d H:i:s'),
		));

		$total = $this->total($so->id);

		if ($so->jenis_bayar === 'kredit')
		{
			$this->db->insert('piutang_pelanggan', array(
				'company_id'   => active_company_id(),
				'no_piutang'   => $this->generate_doc_no('no_piutang', 'PIU', $so->tanggal, null, 'piutang_pelanggan'),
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
			if ($so->jenis_bayar === 'transfer')
			{
				$this->Kas_model->catat('masuk', 'penjualan_transfer', $total, $so->tanggal,
					'Penjualan transfer ' . $so->no_so . ' ke ' . $so->bank_nama . ' ' . $so->bank_no_rekening, $so->no_so, $created_by);
			}
			else
			{
				$this->Kas_model->catat('masuk', 'penjualan_tunai', $total, $so->tanggal,
					'Penjualan tunai ' . $so->no_so, $so->no_so, $created_by);
			}
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}


}
