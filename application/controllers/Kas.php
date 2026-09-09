<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kas extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Kas_model');
	}

	public function index()
	{
		$this->require_permission('kas', 'view');

		$keyword = $this->input->get('q');
		$tipe    = $this->input->get('tipe');
		$dari    = $this->input->get('dari');
		$sampai  = $this->input->get('sampai');

		$data['kas']     = $this->Kas_model->get_all_filtered($keyword, $tipe, $dari, $sampai);
		$data['keyword'] = $keyword;
		$data['tipe']    = $tipe;
		$data['dari']    = $dari;
		$data['sampai']  = $sampai;
		$data['saldo']   = $this->Kas_model->saldo_saat_ini();
		$data['total']   = $this->Kas_model->total_masuk_keluar($dari, $sampai);

		$this->render('kas/index', $data);
	}

	public function add()
	{
		$this->require_permission('kas', 'add');

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('tipe', 'Tipe', 'required|in_list[masuk,keluar]');
			$this->form_validation->set_rules('kategori', 'Kategori', 'required');
			$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
			$this->form_validation->set_rules('jumlah', 'Jumlah', 'required|numeric|greater_than[0]');

			if ($this->form_validation->run())
			{
				$this->Kas_model->catat(
					$this->input->post('tipe'),
					$this->input->post('kategori'),
					(float) $this->input->post('jumlah'),
					$this->input->post('tanggal'),
					$this->input->post('keterangan'),
					null,
					$this->current_user['id']
				);

				$this->auth->log('Mencatat transaksi kas manual');
				$this->session->set_flashdata('success', 'Transaksi kas berhasil dicatat.');
				redirect('kas');
			}
		}

		$this->render('kas/form');
	}

	public function delete($id)
	{
		$this->require_permission('kas', 'delete');

		$kas = $this->Kas_model->get($id);
		if (!$kas) show_404();

		if (!empty($kas->referensi))
		{
			$this->session->set_flashdata('error', 'Transaksi kas otomatis (dari penjualan/pembayaran) tidak dapat dihapus dari sini.');
			redirect('kas');
		}

		$terbaru = $this->db->select('id')->order_by('id', 'DESC')->limit(1)->get('kas')->row();
		if (!$terbaru || (int) $terbaru->id !== (int) $id)
		{
			$this->session->set_flashdata('error', 'Hanya transaksi kas paling akhir yang dapat dihapus, agar saldo berjalan tetap konsisten.');
			redirect('kas');
		}

		$this->Kas_model->delete($id);
		$this->auth->log('Menghapus transaksi kas: ' . $kas->no_kas);
		$this->session->set_flashdata('success', 'Transaksi kas berhasil dihapus.');
		redirect('kas');
	}
}
