<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Gudang extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Gudang_model');
	}

	public function index()
	{
		$this->require_permission('gudang', 'view');

		$keyword = $this->input->get('q');
		$data['gudang']  = $this->Gudang_model->get_all($keyword, array('kode', 'nama', 'alamat'));
		$data['keyword'] = $keyword;

		$this->render('gudang/index', $data);
	}

	public function add()
	{
		$this->require_permission('gudang', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Gudang_model->insert(array(
					'kode'             => $this->Gudang_model->generate_kode(),
					'nama'             => $this->input->post('nama'),
					'alamat'           => $this->input->post('alamat'),
					'penanggung_jawab' => $this->input->post('penanggung_jawab'),
					'telepon'          => $this->input->post('telepon'),
					'status'           => $this->input->post('status') ? 'active' : 'inactive',
				));

				$this->auth->log('Menambah gudang: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Gudang berhasil ditambahkan.');
				redirect('gudang');
			}
		}

		$data['gudang'] = null;
		$this->render('gudang/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('gudang', 'edit');

		$gudang = $this->Gudang_model->get($id);
		if (!$gudang) show_404();

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Gudang_model->update($id, array(
					'nama'             => $this->input->post('nama'),
					'alamat'           => $this->input->post('alamat'),
					'penanggung_jawab' => $this->input->post('penanggung_jawab'),
					'telepon'          => $this->input->post('telepon'),
					'status'           => $this->input->post('status') ? 'active' : 'inactive',
					'updated_at'       => date('Y-m-d H:i:s'),
				));

				$this->auth->log('Mengubah gudang: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Gudang berhasil diperbarui.');
				redirect('gudang');
			}
		}

		$data['gudang'] = $gudang;
		$this->render('gudang/form', $data);
	}

	public function delete($id)
	{
		$this->require_permission('gudang', 'delete');

		$gudang = $this->Gudang_model->get($id);
		if (!$gudang) show_404();

		$this->Gudang_model->delete($id);
		$this->auth->log('Menghapus gudang: ' . $gudang->nama);
		$this->session->set_flashdata('success', 'Gudang berhasil dihapus.');
		redirect('gudang');
	}

	private function _validate()
	{
		$this->form_validation->set_rules('nama', 'Nama Gudang', 'required|trim');
	}
}
