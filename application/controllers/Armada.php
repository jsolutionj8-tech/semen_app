<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Armada extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Armada_model');
	}

	public function index()
	{
		$this->require_permission('armada', 'view');

		$keyword = $this->input->get('q');
		$data['armada']  = $this->Armada_model->get_all($keyword, array('kode', 'nama_kendaraan', 'plat_nomor', 'nama_sopir'));
		$data['keyword'] = $keyword;

		$this->render('armada/index', $data);
	}

	public function add()
	{
		$this->require_permission('armada', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Armada_model->insert(array(
					'kode'           => $this->Armada_model->generate_kode(),
					'nama_kendaraan' => $this->input->post('nama_kendaraan'),
					'plat_nomor'     => $this->input->post('plat_nomor'),
					'nama_sopir'     => $this->input->post('nama_sopir'),
					'no_hp_sopir'    => $this->input->post('no_hp_sopir'),
					'status'         => $this->input->post('status') ? 'active' : 'inactive',
				));

				$this->auth->log('Menambah armada: ' . $this->input->post('nama_kendaraan'));
				$this->session->set_flashdata('success', 'Armada berhasil ditambahkan.');
				redirect('armada');
			}
		}

		$data['armada'] = null;
		$data['kode']   = $this->Armada_model->generate_kode();
		$this->render('armada/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('armada', 'edit');

		$armada = $this->Armada_model->get($id);
		if (!$armada) show_404();

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Armada_model->update($id, array(
					'nama_kendaraan' => $this->input->post('nama_kendaraan'),
					'plat_nomor'     => $this->input->post('plat_nomor'),
					'nama_sopir'     => $this->input->post('nama_sopir'),
					'no_hp_sopir'    => $this->input->post('no_hp_sopir'),
					'status'         => $this->input->post('status') ? 'active' : 'inactive',
					'updated_at'     => date('Y-m-d H:i:s'),
				));

				$this->auth->log('Mengubah armada: ' . $this->input->post('nama_kendaraan'));
				$this->session->set_flashdata('success', 'Armada berhasil diperbarui.');
				redirect('armada');
			}
		}

		$data['armada'] = $armada;
		$data['kode']   = $armada->kode;
		$this->render('armada/form', $data);
	}

	public function delete($id)
	{
		$this->require_permission('armada', 'delete');

		$armada = $this->Armada_model->get($id);
		if (!$armada) show_404();

		$this->Armada_model->delete($id);
		$this->auth->log('Menghapus armada: ' . $armada->nama_kendaraan);
		$this->session->set_flashdata('success', 'Armada berhasil dihapus.');
		redirect('armada');
	}

	private function _validate()
	{
		$this->form_validation->set_rules('nama_kendaraan', 'Nama Kendaraan', 'required|trim');
	}
}
