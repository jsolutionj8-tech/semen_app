<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Surat jalan: dokumen pengiriman barang dari satu order penjualan.
 * Stok keluar saat surat jalan DIBUAT (bukan saat order di-approve);
 * mencetak ulang tidak mengubah apa pun. Satu order boleh punya beberapa
 * surat jalan (pengiriman sebagian).
 */
class SuratJalan_model extends MY_Model {

	protected $table          = 'surat_jalan';
	protected $order_by       = 'id';
	protected $order_dir      = 'DESC';
	protected $company_scoped = true;

	/** Pesan kegagalan dari buat() / batal(), untuk ditampilkan ke user. */
	public $error = '';

	private function _select()
	{
		$this->db->select('surat_jalan.*, sales_orders.no_so, sales_orders.no_po, pelanggan.nama AS pelanggan_nama, pelanggan.telepon AS pelanggan_telepon, pelanggan.contact_person AS pelanggan_cp, gudang.nama AS gudang_nama, gudang.alamat AS gudang_alamat, armada.nama_kendaraan, armada.plat_nomor, armada.nama_sopir, pembuat.full_name AS dibuat_oleh, pembatal.full_name AS dibatalkan_oleh, (SELECT SUM(x.qty) FROM surat_jalan_items x WHERE x.surat_jalan_id = surat_jalan.id) AS total_qty', FALSE)
				  ->from('surat_jalan')
				  ->join('sales_orders', 'sales_orders.id = surat_jalan.so_id')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->join('gudang', 'gudang.id = surat_jalan.gudang_id')
				  ->join('armada', 'armada.id = surat_jalan.armada_id', 'left')
				  ->join('users pembuat', 'pembuat.id = surat_jalan.created_by', 'left')
				  ->join('users pembatal', 'pembatal.id = surat_jalan.batal_by', 'left');
		$this->scope('surat_jalan');
	}

	public function get_all_with_relations($search = null, $status = null)
	{
		$this->_select();
		if ($search)
		{
			$this->db->group_start()
					  ->like('surat_jalan.no_sj', $search)
					  ->or_like('sales_orders.no_so', $search)
					  ->or_like('pelanggan.nama', $search)
					  ->group_end();
		}
		if ($status)
		{
			$this->db->where('surat_jalan.status', $status);
		}
		return $this->db->order_by('surat_jalan.id', 'DESC')->get()->result();
	}

	public function get_with_relations($id)
	{
		$this->_select();
		return $this->db->where('surat_jalan.id', $id)->get()->row();
	}

	public function get_by_so($so_id)
	{
		$this->_select();
		return $this->db->where('surat_jalan.so_id', $so_id)->order_by('surat_jalan.id', 'ASC')->get()->result();
	}

	public function get_items($sj_id)
	{
		return $this->db->select('surat_jalan_items.*, produk.kode AS produk_kode, produk.nama AS produk_nama, produk.satuan')
						  ->from('surat_jalan_items')
						  ->join('produk', 'produk.id = surat_jalan_items.produk_id')
						  ->where('surat_jalan_id', $sj_id)
						  ->order_by('surat_jalan_items.id', 'ASC')
						  ->get()
						  ->result();
	}

	/** Order yang sudah di-approve tetapi masih punya sisa belum dikirim. */
	public function order_menunggu_kirim()
	{
		$this->db->select('sales_orders.id, sales_orders.no_so, sales_orders.tanggal, pelanggan.nama AS pelanggan_nama, gudang.nama AS gudang_nama, SUM(sales_order_items.qty) AS total_qty, SUM(sales_order_items.qty_kirim) AS total_kirim', FALSE)
				  ->from('sales_orders')
				  ->join('sales_order_items', 'sales_order_items.so_id = sales_orders.id')
				  ->join('pelanggan', 'pelanggan.id = sales_orders.pelanggan_id')
				  ->join('gudang', 'gudang.id = sales_orders.gudang_id')
				  ->where('sales_orders.status', 'selesai');
		$this->scope('sales_orders');

		return $this->db->group_by('sales_orders.id')
						  ->having('SUM(sales_order_items.qty) > SUM(sales_order_items.qty_kirim)', NULL, FALSE)
						  ->order_by('sales_orders.id', 'ASC')
						  ->get()
						  ->result();
	}

	/**
	 * Buat surat jalan dan keluarkan stoknya dalam satu transaksi.
	 *
	 * $header : tanggal, tujuan, alamat_proyek, armada_id
	 * $qty    : array so_item_id => qty yang dikirim sekarang
	 * $sudah  : array so_item_id => qty terkirim yang dilihat user di form;
	 *           bila sudah berubah (tombol diklik dua kali / user lain baru
	 *           saja mengirim) permintaan ditolak supaya stok tidak keluar ganda.
	 *
	 * Return id surat jalan, atau false (lihat $this->error).
	 */
	public function buat($so_id, $header, $qty, $sudah, $created_by)
	{
		$this->load->model('Stok_model');
		$this->db->trans_begin();
		$this->kunci_perusahaan();

		$so = $this->db->where('id', $so_id)->where('company_id', active_company_id())->get('sales_orders')->row();
		if (!$so || $so->status !== 'selesai')
		{
			return $this->_gagal('Surat jalan hanya bisa dibuat untuk order yang sudah di-approve.');
		}

		$kirim = array();
		foreach ($this->db->where('so_id', $so->id)->order_by('id', 'ASC')->get('sales_order_items')->result() as $item)
		{
			$n = isset($qty[$item->id]) ? (int) $qty[$item->id] : 0;
			if ($n === 0) continue;

			if (!isset($sudah[$item->id]) || (int) $sudah[$item->id] !== (int) $item->qty_kirim)
			{
				return $this->_gagal('Jumlah terkirim order ini baru saja berubah. Periksa daftar surat jalan di bawah, lalu ulangi bila memang perlu kirim lagi.');
			}
			if ($n < 0 || $n > $item->qty - $item->qty_kirim)
			{
				return $this->_gagal('Qty kirim tidak boleh negatif atau melebihi sisa yang belum dikirim.');
			}
			$kirim[] = array($item, $n);
		}

		if (empty($kirim))
		{
			return $this->_gagal('Isi qty kirim minimal untuk satu produk.');
		}

		$no_sj = $this->generate_doc_no('no_sj', 'SJ', $header['tanggal']);
		$this->db->insert($this->table, array(
			'company_id'    => active_company_id(),
			'no_sj'         => $no_sj,
			'so_id'         => $so->id,
			'gudang_id'     => $so->gudang_id,
			'tanggal'       => $header['tanggal'],
			'tujuan'        => $header['tujuan'],
			'alamat_proyek' => $header['alamat_proyek'],
			'armada_id'     => $header['armada_id'],
			'created_by'    => $created_by,
		));
		$sj_id = $this->db->insert_id();

		foreach ($kirim as $k)
		{
			list($item, $n) = $k;
			$this->db->insert('surat_jalan_items', array(
				'surat_jalan_id' => $sj_id,
				'so_item_id'     => $item->id,
				'produk_id'      => $item->produk_id,
				'qty'            => $n,
			));
			$this->db->set('qty_kirim', 'qty_kirim + ' . $n, FALSE)->where('id', $item->id)->update('sales_order_items');

			$saldo = $this->Stok_model->geser($so->gudang_id, $item->produk_id, -$n);
			$this->Stok_model->catat_kartu($so->gudang_id, $item->produk_id, $header['tanggal'], 'keluar', $n,
				$saldo, $no_sj, 'Surat jalan penjualan ' . $so->no_so);
		}

		return $this->_selesai() ? $sj_id : false;
	}

	/** Batalkan surat jalan: stok kembali, sisa order bisa dikirim lagi. */
	public function batal($sj_id, $alasan, $user_id)
	{
		$this->load->model('Stok_model');
		$this->db->trans_begin();
		$this->kunci_perusahaan();

		$sj = $this->get($sj_id);
		if (!$sj || $sj->status !== 'aktif')
		{
			return $this->_gagal('Surat jalan ini sudah dibatalkan.');
		}
		$so = $this->db->where('id', $sj->so_id)->get('sales_orders')->row();

		foreach ($this->get_items($sj->id) as $row)
		{
			$item = $this->db->where('id', $row->so_item_id)->get('sales_order_items')->row();
			if ($item->qty_kirim - $row->qty < $item->qty_retur)
			{
				return $this->_gagal('Surat jalan tidak bisa dibatalkan karena barangnya sudah ada yang diretur.');
			}

			$this->db->set('qty_kirim', 'qty_kirim - ' . (int) $row->qty, FALSE)->where('id', $item->id)->update('sales_order_items');

			$saldo = $this->Stok_model->geser($sj->gudang_id, $row->produk_id, $row->qty);
			$this->Stok_model->catat_kartu($sj->gudang_id, $row->produk_id, date('Y-m-d'), 'masuk', $row->qty,
				$saldo, $sj->no_sj, 'Pembatalan surat jalan ' . $so->no_so);
		}

		$this->db->where('id', $sj->id)->update($this->table, array(
			'status'       => 'batal',
			'batal_by'     => $user_id,
			'batal_at'     => date('Y-m-d H:i:s'),
			'alasan_batal' => $alasan ?: null,
		));

		return $this->_selesai();
	}

	private function _gagal($pesan)
	{
		$this->db->trans_rollback();
		$this->error = $pesan;
		return false;
	}

	private function _selesai()
	{
		if ($this->db->trans_status() === FALSE)
		{
			return $this->_gagal('Gagal menyimpan ke database.');
		}
		$this->db->trans_commit();
		return true;
	}
}
