<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Order Penjualan.
 *
 * Alur: Draft (bisa diubah, invoice sudah bisa dicetak) -> Approve oleh role
 * yang punya hak `approval_penjualan` (kas/piutang tercatat, status selesai)
 * -> barang dikirim lewat surat jalan, boleh sebagian; stok keluar di situ
 * (lihat controller Surat_jalan).
 */
class Sales_order extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('SalesOrder_model');
		$this->load->model('Pelanggan_model');
		$this->load->model('Gudang_model');
		$this->load->model('Armada_model');
		$this->load->model('Produk_model');
	}

	public function index()
	{
		$this->require_permission('sales_order', 'view');

		$keyword = $this->input->get('q');
		$status  = $this->input->get('status');

		$data['so']      = $this->SalesOrder_model->get_all_with_relations($keyword, $status);
		$data['keyword'] = $keyword;
		$data['status']  = $status;

		$this->render('sales_order/index', $data);
	}

	/** Daftar order draft yang menunggu approval. */
	public function approval()
	{
		$this->require_permission('approval_penjualan', 'view');

		$keyword = $this->input->get('q');
		$orders  = $this->SalesOrder_model->get_all_with_relations($keyword, 'draft');
		foreach ($orders as $o)
		{
			$o->total = $this->SalesOrder_model->total($o->id);
		}

		$data['orders']  = $orders;
		$data['keyword'] = $keyword;

		$this->render('sales_order/approval', $data);
	}

	public function view($id)
	{
		$this->require_permission('sales_order', 'view');

		$so = $this->SalesOrder_model->get_with_relations($id);
		if (!$so) show_404();

		$this->load->model('PiutangPelanggan_model');
		$this->load->model('Retur_model');

		$data['so']      = $so;
		$data['items']   = $this->SalesOrder_model->get_items($id);
		$data['rincian'] = $this->SalesOrder_model->rincian($id);
		$data['piutang'] = $this->PiutangPelanggan_model->get_by_so($id);
		$data['retur']   = $this->Retur_model->get_by_so($id);

		$this->load->model('SuratJalan_model');
		$this->load->model('Stok_model');
		$data['surat_jalan'] = $this->SuratJalan_model->get_by_so($id);
		$data['armadas']     = $this->Armada_model->get_all();
		foreach ($data['items'] as $item)
		{
			$item->stok = $this->Stok_model->qty($so->gudang_id, $item->produk_id);
		}

		$this->render('sales_order/view', $data);
	}

	public function add()
	{
		$this->require_permission('sales_order', 'add');

		$items = array();
		if ($this->input->method() === 'post')
		{
			$this->_validate();
			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items) && $this->_cek_diskon($items))
			{
				$so_id = $this->SalesOrder_model->create_with_items(array_merge(
					$this->_header(),
					array('created_by' => $this->current_user['id'])
				), $items);

				if ($so_id)
				{
					$this->auth->log('Membuat order penjualan baru');
					$this->session->set_flashdata('success', 'Order penjualan berhasil dibuat.');
					redirect('sales-order/view/' . $so_id);
				}
			}

			if (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$data['so']        = $this->input->method() === 'post' ? (object) $this->_header() : null;
		$data['items']     = $this->_items_for_form($items);
		$data['rekening']  = $this->_rekening_perusahaan();
		$data['rekening_id'] = $this->_rekening_terpilih($data['rekening'], $data['so']);
		$data['pelanggans']= $this->Pelanggan_model->get_all();
		$data['gudangs']   = $this->Gudang_model->get_all();
		$data['armadas']   = $this->Armada_model->get_all();
		$data['produks']   = $this->Produk_model->get_all();

		$this->render('sales_order/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('sales_order', 'edit');

		$so = $this->SalesOrder_model->get($id);
		if (!$so) show_404();

		if ($so->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya order berstatus draft yang dapat diubah.');
			redirect('sales-order/view/' . $id);
		}

		$items = null;
		if ($this->input->method() === 'post')
		{
			$this->_validate();
			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items) && $this->_cek_diskon($items))
			{
				$this->SalesOrder_model->update($id, array_merge(
					$this->_header(),
					array('updated_at' => date('Y-m-d H:i:s'))
				));
				$this->SalesOrder_model->replace_items($id, $items);

				$this->auth->log('Mengubah order penjualan: ' . $so->no_so);
				$this->session->set_flashdata('success', 'Order penjualan berhasil diperbarui.');
				redirect('sales-order/view/' . $id);
			}

			if (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$data['so']        = $items === null ? $so : (object) array_merge((array) $so, $this->_header());
		$data['items']     = $items === null ? $this->SalesOrder_model->get_items($id) : $this->_items_for_form($items);
		$data['rekening']  = $this->_rekening_perusahaan();
		$data['rekening_id'] = $this->_rekening_terpilih($data['rekening'], $data['so']);
		$data['pelanggans']= $this->Pelanggan_model->get_all();
		$data['gudangs']   = $this->Gudang_model->get_all();
		$data['armadas']   = $this->Armada_model->get_all();
		$data['produks']   = $this->Produk_model->get_all();

		$this->render('sales_order/form', $data);
	}

	/**
	 * Approve order: kas masuk / piutang tercatat, status selesai. Stok
	 * belum berubah. Hanya untuk hak `approval_penjualan`.
	 */
	public function proses($id)
	{
		$this->require_permission('approval_penjualan', 'edit');

		$so = $this->SalesOrder_model->get($id);
		if (!$so) show_404();

		if ($so->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Order ini sudah di-approve atau dibatalkan.');
			redirect('sales-order/view/' . $id);
		}

		if ($this->SalesOrder_model->proses($so, $this->current_user['id']))
		{
			$this->auth->log('Meng-approve order penjualan: ' . $so->no_so);
			$this->session->set_flashdata('success', 'Order berhasil di-approve dan ' . ($so->jenis_bayar === 'kredit' ? 'piutang' : 'kas masuk') . ' tercatat. Stok baru berkurang saat surat jalan dibuat.');
		}
		else
		{
			$this->session->set_flashdata('error', 'Gagal meng-approve order.');
		}
		redirect('sales-order/view/' . $id);
	}

	/** Tutup sisa order yang tidak jadi dikirim. Haknya sama dengan approve. */
	public function tutup_sisa($id)
	{
		$this->require_permission('approval_penjualan', 'edit');

		$so = $this->SalesOrder_model->get($id);
		if (!$so || $this->input->method() !== 'post') show_404();

		$alasan = mb_substr(trim((string) $this->input->post('alasan')), 0, 255);
		$hasil  = $this->SalesOrder_model->tutup_sisa($id, $alasan, $this->current_user['id']);

		if ($hasil)
		{
			$pesan = 'Sisa order ditutup. Nilai order berkurang ' . format_rupiah($hasil['nilai']) . '.';
			if ($hasil['kembali'] > 0)
			{
				$pesan .= ' Pengembalian uang ke pelanggan ' . format_rupiah($hasil['kembali']) . ' tercatat di kas keluar.';
			}
			$this->auth->log('Menutup sisa order penjualan: ' . $so->no_so);
			$this->session->set_flashdata('success', $pesan);
		}
		else
		{
			$this->session->set_flashdata('error', 'Tidak ada sisa order yang bisa ditutup.');
		}
		redirect('sales-order/view/' . $id);
	}

	public function batal($id)
	{
		$this->require_permission('sales_order', 'edit');

		$so = $this->SalesOrder_model->get($id);
		if (!$so) show_404();

		if ($so->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya order berstatus draft yang dapat dibatalkan.');
			redirect('sales-order/view/' . $id);
		}

		$this->SalesOrder_model->update($id, array('status' => 'batal', 'updated_at' => date('Y-m-d H:i:s')));
		$this->auth->log('Membatalkan order penjualan: ' . $so->no_so);
		$this->session->set_flashdata('success', 'Order penjualan dibatalkan.');
		redirect('sales-order/view/' . $id);
	}

	public function delete($id)
	{
		$this->require_permission('sales_order', 'delete');

		$so = $this->SalesOrder_model->get($id);
		if (!$so) show_404();

		if ($so->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya order berstatus draft yang dapat dihapus.');
			redirect('sales-order');
		}

		$this->SalesOrder_model->delete($id);
		$this->auth->log('Menghapus order penjualan: ' . $so->no_so);
		$this->session->set_flashdata('success', 'Order penjualan berhasil dihapus.');
		redirect('sales-order');
	}

	/** Faktur penjualan: bisa dicetak sejak draft. */
	public function cetak_invoice($id)
	{
		$this->require_permission('sales_order', 'view');

		$so = $this->SalesOrder_model->get_with_relations($id);
		if (!$so) show_404();

		if ($so->status === 'batal')
		{
			show_error('Order yang dibatalkan tidak dapat dicetak.', 400, 'Tidak Dapat Dicetak');
		}

		$data['so']      = $so;
		// baris yang seluruh sisanya ditutup (qty 0) tidak ikut dicetak
		$data['items']   = array_filter($this->SalesOrder_model->get_items($id), function ($i) { return $i->qty > 0; });
		$data['rincian'] = $this->SalesOrder_model->rincian($id);
		$data['company'] = $this->_company($so);
		$data['rekening'] = $this->Company_model->get_rekening($so->company_id);

		$this->load->view('sales_order/invoice', $data);
	}

	/** Data perusahaan pemilik SO, untuk kop invoice / surat jalan. */
	private function _company($so)
	{
		$this->load->model('Company_model');
		return $this->Company_model->get($so->company_id);
	}

	/** Kolom header order dari form (termasuk rekening tujuan transfer). */
	private function _header()
	{
		return array_merge(array(
			'tanggal'     => $this->input->post('tanggal'),
			'pelanggan_id'=> $this->input->post('pelanggan_id'),
			'gudang_id'   => $this->input->post('gudang_id'),
			'armada_id'   => $this->input->post('armada_id') ?: null,
			'no_po'       => trim((string) $this->input->post('no_po')) ?: null,
			'jenis_bayar' => $this->input->post('jenis_bayar'),
			'ppn_persen'  => (float) $this->input->post('ppn_persen'),
			'biaya_lain'  => (float) $this->input->post('biaya_lain'),
			'catatan'     => $this->input->post('catatan'),
		), $this->_rekening_tujuan());
	}

	private function _validate()
	{
		$this->form_validation->set_rules('pelanggan_id', 'Pelanggan', 'required|integer');
		$this->form_validation->set_rules('gudang_id', 'Gudang', 'required|integer');
		$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
		$this->form_validation->set_rules('no_po', 'No. PO Pelanggan', 'trim|max_length[50]');
		$this->form_validation->set_rules('jenis_bayar', 'Jenis Bayar', 'required|in_list[tunai,transfer,kredit]|callback__cek_rekening');
		$this->form_validation->set_rules('ppn_persen', 'PPN (%)', 'numeric|greater_than_equal_to[0]|less_than_equal_to[100]');
		$this->form_validation->set_rules('biaya_lain', 'Biaya Lain-lain', 'numeric|greater_than_equal_to[0]');
	}

	/** Diskon baris tidak boleh negatif atau melebihi qty x harga. */
	private function _cek_diskon($items)
	{
		foreach ($items as $item)
		{
			if ($item['diskon'] < 0 || $item['diskon'] > $item['qty'] * $item['harga_jual'])
			{
				$this->session->set_flashdata('error', 'Diskon tiap baris tidak boleh negatif atau melebihi Qty x Harga.');
				return false;
			}
		}
		return true;
	}

	/**
	 * Transfer wajib memilih rekening tujuan, kredit boleh dikosongkan.
	 * Rekening harus milik perusahaan aktif.
	 */
	public function _cek_rekening($jenis_bayar)
	{
		if (!in_array($jenis_bayar, array('transfer', 'kredit'), true))
		{
			return true;
		}

		$error = null;
		if ($jenis_bayar === 'transfer' && !$this->_rekening_perusahaan())
		{
			$error = 'Jenis bayar Transfer belum bisa dipakai: rekening bank perusahaan ini belum diisi di Master Perusahaan.';
		}
		elseif (!$this->_rekening_dipilih() && ($jenis_bayar === 'transfer' || $this->input->post('rekening_id')))
		{
			$error = 'Pilih rekening tujuan transfer.';
		}

		if ($error)
		{
			$this->form_validation->set_message('_cek_rekening', $error);
			return false;
		}
		return true;
	}

	/** Semua rekening bank perusahaan aktif dari Master Perusahaan. */
	private function _rekening_perusahaan()
	{
		$this->load->model('Company_model');
		return $this->Company_model->get_rekening(active_company_id());
	}

	/** Rekening yang dipilih di form, atau null bila kosong / bukan milik perusahaan aktif. */
	private function _rekening_dipilih()
	{
		$id = $this->input->post('rekening_id');
		foreach ($this->_rekening_perusahaan() as $r)
		{
			if ((string) $r->id === $id) return $r;
		}
		return null;
	}

	/**
	 * Kolom rekening tujuan untuk disalin ke order, supaya invoice lama
	 * tidak berubah walau rekening di Master Perusahaan diganti.
	 */
	private function _rekening_tujuan()
	{
		$rek = in_array($this->input->post('jenis_bayar'), array('transfer', 'kredit'), true) ? $this->_rekening_dipilih() : null;
		return array(
			'bank_nama'        => $rek ? $rek->nama_bank : null,
			'bank_no_rekening' => $rek ? $rek->no_rekening : null,
			'bank_atas_nama'   => $rek ? ($rek->nama_pemilik ?: null) : null,
		);
	}

	/** Id rekening yang terpilih saat form dibuka (0 = belum ada). */
	private function _rekening_terpilih($rekening, $so)
	{
		if ($this->input->method() === 'post')
		{
			return (int) $this->input->post('rekening_id');
		}
		if ($so && $so->bank_no_rekening)
		{
			foreach ($rekening as $r)
			{
				if ($r->no_rekening === $so->bank_no_rekening && $r->nama_bank === $so->bank_nama) return (int) $r->id;
			}
			return 0; // rekening di order sudah diubah/dihapus dari master
		}
		// order kredit yang sengaja dikosongkan tetap kosong
		return count($rekening) === 1 && !($so && $so->jenis_bayar === 'kredit') ? (int) $rekening[0]->id : 0;
	}

	private function _collect_items()
	{
		$produk_ids = $this->input->post('produk_id') ?: array();
		$qtys       = $this->input->post('qty') ?: array();
		$harga      = $this->input->post('harga_jual') ?: array();
		$diskon     = $this->input->post('diskon') ?: array();

		$items = array();
		foreach ($produk_ids as $i => $produk_id)
		{
			$qty = isset($qtys[$i]) ? (int) $qtys[$i] : 0;
			if ($produk_id && $qty > 0)
			{
				$items[] = array(
					'produk_id'  => (int) $produk_id,
					'qty'        => $qty,
					'harga_jual' => isset($harga[$i]) ? (float) $harga[$i] : 0,
					'diskon'     => isset($diskon[$i]) ? (float) $diskon[$i] : 0,
				);
			}
		}
		return $items;
	}

	/** Item hasil POST dalam bentuk objek, supaya form yang gagal validasi tetap terisi. */
	private function _items_for_form($items)
	{
		return array_map(function ($i) { return (object) $i; }, $items);
	}
}
