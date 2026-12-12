<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pelanggan extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Pelanggan_model');
	}

	public function index()
	{
		$this->require_permission('pelanggan', 'view');

		$keyword = $this->input->get('q');
		$data['pelanggan'] = $this->Pelanggan_model->get_all($keyword, array('kode', 'nama', 'alamat', 'telepon'));
		$data['keyword']   = $keyword;

		$this->render('pelanggan/index', $data);
	}

	public function add()
	{
		$this->require_permission('pelanggan', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Pelanggan_model->insert(array(
					'kode'           => $this->Pelanggan_model->generate_kode(),
					'nama'           => $this->input->post('nama'),
					'tipe'           => $this->input->post('tipe'),
					'alamat'         => $this->input->post('alamat'),
					'telepon'        => $this->input->post('telepon'),
					'contact_person' => $this->input->post('contact_person'),
					'limit_kredit'   => $this->input->post('limit_kredit') ?: 0,
					'status'         => $this->input->post('status') ? 'active' : 'inactive',
				));

				$this->auth->log('Menambah pelanggan: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Pelanggan berhasil ditambahkan.');
				redirect('pelanggan');
			}
		}

		$data['pelanggan'] = null;
		$data['kode']      = $this->Pelanggan_model->generate_kode();
		$this->render('pelanggan/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('pelanggan', 'edit');

		$pelanggan = $this->Pelanggan_model->get($id);
		if (!$pelanggan) show_404();

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Pelanggan_model->update($id, array(
					'nama'           => $this->input->post('nama'),
					'tipe'           => $this->input->post('tipe'),
					'alamat'         => $this->input->post('alamat'),
					'telepon'        => $this->input->post('telepon'),
					'contact_person' => $this->input->post('contact_person'),
					'limit_kredit'   => $this->input->post('limit_kredit') ?: 0,
					'status'         => $this->input->post('status') ? 'active' : 'inactive',
					'updated_at'     => date('Y-m-d H:i:s'),
				));

				$this->auth->log('Mengubah pelanggan: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Pelanggan berhasil diperbarui.');
				redirect('pelanggan');
			}
		}

		$data['pelanggan'] = $pelanggan;
		$data['kode']      = $pelanggan->kode;
		$this->render('pelanggan/form', $data);
	}

	public function delete($id)
	{
		$this->require_permission('pelanggan', 'delete');

		$pelanggan = $this->Pelanggan_model->get($id);
		if (!$pelanggan) show_404();

		$this->Pelanggan_model->delete($id);
		$this->auth->log('Menghapus pelanggan: ' . $pelanggan->nama);
		$this->session->set_flashdata('success', 'Pelanggan berhasil dihapus.');
		redirect('pelanggan');
	}

	private function _validate()
	{
		$this->form_validation->set_rules('nama', 'Nama Pelanggan', 'required|trim');
		$this->form_validation->set_rules('tipe', 'Tipe', 'required|in_list[toko,proyek,perorangan]');
	}
}
