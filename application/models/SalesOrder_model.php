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
		$this->db->select('sales_orders.*, pelanggan.nama AS pelanggan_nama, gudang.nama AS gudang_nama,
							(SELECT SUM(i.qty) FROM sales_order_items i WHERE i.so_id = sales_orders.id) AS total_qty,
							(SELECT SUM(i.qty_kirim) FROM sales_order_items i WHERE i.so_id = sales_orders.id) AS total_kirim', FALSE)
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
		$this->db->select('sales_orders.*, pelanggan.nama AS pelanggan_nama, pelanggan.alamat AS pelanggan_alamat, pelanggan.telepon AS pelanggan_telepon, pelanggan.contact_person AS pelanggan_cp, gudang.nama AS gudang_nama, gudang.alamat AS gudang_alamat, armada.nama_kendaraan, armada.plat_nomor, armada.nama_sopir, pembuat.full_name AS dibuat_oleh, penyetuju.full_name AS diapprove_oleh, penutup.full_name AS ditutup_oleh')
				  ->from('sales_orders')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->join('gudang', 'gudang.id = sales_orders.gudang_id')
				  ->join('armada', 'armada.id = sales_orders.armada_id', 'left')
				  ->join('users pembuat', 'pembuat.id = sales_orders.created_by', 'left')
				  ->join('users penyetuju', 'penyetuju.id = sales_orders.approved_by', 'left')
				  ->join('users penutup', 'penutup.id = sales_orders.ditutup_by', 'left')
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
	 * Proses (approve) SO: buat piutang bila kredit (atau catat kas masuk
	 * bila tunai/transfer) sebesar total order dan tandai status selesai.
	 * Stok TIDAK berubah di sini; stok keluar lewat SuratJalan_model::buat().
	 */
	public function proses($so, $created_by = null)
	{
		$this->db->trans_start();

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

	/**
	 * Tutup sisa order yang tidak jadi dikirim, dalam satu transaksi:
	 * - sebagian sudah terkirim: qty tiap baris menjadi qty terkirim dan
	 *   diskon baris disesuaikan proporsional (faktur & laporan ikut turun);
	 * - belum ada yang terkirim: order menjadi batal.
	 * Selisih nilainya mengurangi piutang; bagian yang sudah dibayar
	 * pelanggan dicatat sebagai kas keluar (pengembalian uang).
	 *
	 * Return array('nilai' => penurunan nilai, 'kembali' => uang kembali)
	 * atau false bila tidak ada sisa yang bisa ditutup.
	 */
	public function tutup_sisa($so_id, $alasan, $user_id)
	{
		$this->db->trans_begin();
		$this->kunci_perusahaan();

		$so    = $this->get($so_id);
		$items = $so && $so->status === 'selesai' ? $this->get_items($so_id) : array();
		$sisa = $kirim = 0;
		foreach ($items as $item)
		{
			$sisa  += $item->qty - $item->qty_kirim;
			$kirim += $item->qty_kirim;
		}
		if ($sisa <= 0)
		{
			$this->db->trans_rollback();
			return false;
		}

		$total_lama = $this->total($so_id);
		$ubah = array(
			'ditutup_by'   => $user_id,
			'ditutup_at'   => date('Y-m-d H:i:s'),
			'alasan_tutup' => $alasan ?: null,
			'updated_at'   => date('Y-m-d H:i:s'),
		);

		if ($kirim > 0)
		{
			foreach ($items as $item)
			{
				$tutup = $item->qty - $item->qty_kirim;
				if ($tutup <= 0) continue;
				$this->db->where('id', $item->id)->update('sales_order_items', array(
					'qty'       => $item->qty_kirim,
					'qty_tutup' => $item->qty_tutup + $tutup,
					'diskon'    => round($item->diskon * $item->qty_kirim / $item->qty, 2),
				));
			}
			$total_baru = $this->total($so_id);
		}
		else
		{
			$ubah['status'] = 'batal';
			$total_baru = 0;
		}
		$this->db->where('id', $so_id)->update($this->table, $ubah);

		$nilai   = max(0, $total_lama - $total_baru);
		$kembali = $nilai;

		if ($so->jenis_bayar === 'kredit')
		{
			$kembali = 0;
			$piutang = $this->db->where('so_id', $so_id)->where('company_id', active_company_id())->get('piutang_pelanggan')->row();
			if ($piutang)
			{
				$jumlah  = max(0, $piutang->jumlah - $nilai);
				$dibayar = (float) $piutang->jumlah_dibayar;
				$kembali = max(0, $dibayar - $jumlah);
				if ($kembali > 0)
				{
					$dibayar = $jumlah;
					$this->db->insert('pembayaran_piutang', array(
						'piutang_id' => $piutang->id,
						'tanggal'    => date('Y-m-d'),
						'jumlah'     => -$kembali,
						'keterangan' => 'Pengembalian uang: sisa order tidak dikirim',
						'created_by' => $user_id,
					));
				}
				$this->db->where('id', $piutang->id)->update('piutang_pelanggan', array(
					'jumlah'         => $jumlah,
					'jumlah_dibayar' => $dibayar,
					'status'         => $dibayar >= $jumlah ? 'lunas' : ($dibayar > 0 ? 'lunas_sebagian' : 'belum_lunas'),
				));
			}
		}

		if ($kembali > 0)
		{
			$this->load->model('Kas_model');
			$this->Kas_model->catat('keluar', 'pengembalian_penjualan', $kembali, date('Y-m-d'),
				'Pengembalian uang sisa order ' . $so->no_so . ' yang tidak dikirim', $so->no_so, $user_id);
		}

		if ($this->db->trans_status() === FALSE)
		{
			$this->db->trans_rollback();
			return false;
		}
		$this->db->trans_commit();
		return array('nilai' => $nilai, 'kembali' => $kembali);
	}
}
