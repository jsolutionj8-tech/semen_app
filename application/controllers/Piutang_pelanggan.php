<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Piutang_pelanggan extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('PiutangPelanggan_model');
	}

	public function index()
	{
		$this->require_permission('piutang_pelanggan', 'view');

		$keyword = $this->input->get('q');
		$status  = $this->input->get('status');

		$data['piutang'] = $this->PiutangPelanggan_model->get_all_with_relations($keyword, $status);
		$data['keyword'] = $keyword;
		$data['status']  = $status;
		$data['total_belum_lunas'] = $this->PiutangPelanggan_model->total_belum_lunas();

		$this->render('piutang_pelanggan/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('piutang_pelanggan', 'view');

		$piutang = $this->PiutangPelanggan_model->get_with_relations($id);
		if (!$piutang) show_404();

		if ($this->input->method() === 'post' && $this->auth->can('piutang_pelanggan', 'edit'))
		{
			$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
			$this->form_validation->set_rules('jumlah', 'Jumlah Bayar', 'required|numeric|greater_than[0]');

			if ($this->form_validation->run())
			{
				$ok = $this->PiutangPelanggan_model->bayar(
					$id,
					(float) $this->input->post('jumlah'),
					$this->input->post('tanggal'),
					$this->input->post('keterangan'),
					$this->current_user['id']
				);

				if ($ok)
				{
					$this->auth->log('Mencatat pembayaran piutang: ' . $piutang->no_piutang);
					$this->session->set_flashdata('success', 'Pembayaran berhasil dicatat.');
				}
				else
				{
					$this->session->set_flashdata('error', 'Jumlah pembayaran tidak valid atau melebihi sisa piutang.');
				}
				redirect('piutang-pelanggan/view/' . $id);
			}
		}

		$data['piutang']    = $piutang;
		$data['pembayaran'] = $this->PiutangPelanggan_model->get_pembayaran($id);

		$this->render('piutang_pelanggan/view', $data);
	}
}
