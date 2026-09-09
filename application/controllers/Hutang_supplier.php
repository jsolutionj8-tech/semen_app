<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Hutang_supplier extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('HutangSupplier_model');
	}

	public function index()
	{
		$this->require_permission('hutang_supplier', 'view');

		$keyword = $this->input->get('q');
		$status  = $this->input->get('status');

		$data['hutang']  = $this->HutangSupplier_model->get_all_with_relations($keyword, $status);
		$data['keyword'] = $keyword;
		$data['status']  = $status;
		$data['total_belum_lunas'] = $this->HutangSupplier_model->total_belum_lunas();

		$this->render('hutang_supplier/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('hutang_supplier', 'view');

		$hutang = $this->HutangSupplier_model->get_with_relations($id);
		if (!$hutang) show_404();

		if ($this->input->method() === 'post' && $this->auth->can('hutang_supplier', 'edit'))
		{
			$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
			$this->form_validation->set_rules('jumlah', 'Jumlah Bayar', 'required|numeric|greater_than[0]');

			if ($this->form_validation->run())
			{
				$ok = $this->HutangSupplier_model->bayar(
					$id,
					(float) $this->input->post('jumlah'),
					$this->input->post('tanggal'),
					$this->input->post('keterangan'),
					$this->current_user['id']
				);

				if ($ok)
				{
					$this->auth->log('Mencatat pembayaran hutang: ' . $hutang->no_hutang);
					$this->session->set_flashdata('success', 'Pembayaran berhasil dicatat.');
				}
				else
				{
					$this->session->set_flashdata('error', 'Jumlah pembayaran tidak valid atau melebihi sisa hutang.');
				}
				redirect('hutang-supplier/view/' . $id);
			}
		}

		$data['hutang']     = $hutang;
		$data['pembayaran'] = $this->HutangSupplier_model->get_pembayaran($id);

		$this->render('hutang_supplier/view', $data);
	}
}
