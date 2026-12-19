<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Surat jalan (pengiriman barang). Hak akses modul `surat_jalan`:
 * view = lihat & cetak ulang, add = buat (stok keluar), edit = batalkan.
 */
class Surat_jalan extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('SuratJalan_model');
	}

	public function index()
	{
		$this->require_permission('surat_jalan', 'view');

		$data['keyword']  = $this->input->get('q');
		$data['status']   = $this->input->get('status');
		$data['menunggu'] = $this->SuratJalan_model->order_menunggu_kirim();
		$data['sj']       = $this->SuratJalan_model->get_all_with_relations($data['keyword'], $data['status']);

		$this->render('surat_jalan/index', $data);
	}

	/** Simpan dari popup di detail order, lalu langsung buka halaman cetak. */
	public function simpan($so_id)
	{
		$this->require_permission('surat_jalan', 'add');

		$tanggal = (string) $this->input->post('tanggal');
		$tgl     = DateTime::createFromFormat('!Y-m-d', $tanggal);
		if ($this->input->method() !== 'post' || !$tgl || $tgl->format('Y-m-d') !== $tanggal)
		{
			$this->session->set_flashdata('error', 'Tanggal surat jalan tidak valid.');
			redirect('sales-order/view/' . $so_id);
		}

		$tujuan = $this->input->post('tujuan') === 'gudang' ? 'gudang' : 'proyek';
		$sj_id  = $this->SuratJalan_model->buat($so_id, array(
			'tanggal'       => $tanggal,
			'tujuan'        => $tujuan,
			'alamat_proyek' => $tujuan === 'proyek' ? trim((string) $this->input->post('alamat_proyek')) : null,
			// diambil pelanggan sendiri = tidak memakai armada
			'armada_id'     => $tujuan === 'proyek' ? ($this->input->post('armada_id') ?: null) : null,
		), (array) $this->input->post('qty'), (array) $this->input->post('sudah'), $this->current_user['id']);

		if (!$sj_id)
		{
			$this->session->set_flashdata('error', $this->SuratJalan_model->error);
			redirect('sales-order/view/' . $so_id);
		}

		$sj = $this->SuratJalan_model->get($sj_id);
		$this->auth->log('Membuat surat jalan: ' . $sj->no_sj);
		$this->session->set_flashdata('success', 'Surat jalan ' . html_escape($sj->no_sj) . ' tersimpan dan stok sudah dikurangi.');

		// Stok boleh minus; kekurangannya hanya diberitahukan.
		$this->load->model('Stok_model');
		$minus = array();
		foreach ($this->SuratJalan_model->get_items($sj_id) as $item)
		{
			$saldo = $this->Stok_model->qty($sj->gudang_id, $item->produk_id);
			if ($saldo < 0) $minus[$item->produk_id] = html_escape($item->produk_nama) . ' (stok sekarang ' . $saldo . ')';
		}
		if ($minus)
		{
			$this->session->set_flashdata('error', '<strong>Perhatian, stok menjadi minus:</strong> ' . implode('; ', $minus));
		}

		redirect('surat-jalan/cetak/' . $sj_id . '?baru=1');
	}

	/** Cetak / cetak ulang. Tidak mengubah stok. */
	public function cetak($id)
	{
		$this->require_permission('surat_jalan', 'view');

		$sj = $this->SuratJalan_model->get_with_relations($id);
		if (!$sj) show_404();

		if ($sj->status === 'batal')
		{
			show_error('Surat jalan yang dibatalkan tidak dapat dicetak.', 400, 'Tidak Dapat Dicetak');
		}

		$this->load->model('Company_model');
		$data['sj']      = $sj;
		$data['items']   = $this->SuratJalan_model->get_items($id);
		$data['company'] = $this->Company_model->get($sj->company_id);
		$data['baru']    = (bool) $this->input->get('baru');

		$this->load->view('surat_jalan/cetak', $data);
	}

	public function batal($id)
	{
		$this->require_permission('surat_jalan', 'edit');

		$sj = $this->SuratJalan_model->get($id);
		if (!$sj || $this->input->method() !== 'post') show_404();

		$alasan = mb_substr(trim((string) $this->input->post('alasan')), 0, 255);
		if ($this->SuratJalan_model->batal($id, $alasan, $this->current_user['id']))
		{
			$this->auth->log('Membatalkan surat jalan: ' . $sj->no_sj);
			$this->session->set_flashdata('success', 'Surat jalan ' . html_escape($sj->no_sj) . ' dibatalkan dan stok sudah dikembalikan.');
		}
		else
		{
			$this->session->set_flashdata('error', $this->SuratJalan_model->error);
		}
		redirect('sales-order/view/' . $sj->so_id);
	}
}
