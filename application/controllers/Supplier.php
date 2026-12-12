<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Supplier extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Supplier_model');
	}

	public function index()
	{
		$this->require_permission('supplier', 'view');

		$keyword = $this->input->get('q');
		$data['supplier'] = $this->Supplier_model->get_all($keyword, array('kode', 'nama', 'alamat', 'telepon'));
		$data['keyword']  = $keyword;

		$this->render('supplier/index', $data);
	}

	public function add()
	{
		$this->require_permission('supplier', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Supplier_model->insert(array(
					'kode'           => $this->Supplier_model->generate_kode(),
					'nama'           => $this->input->post('nama'),
					'tipe'           => $this->input->post('tipe'),
					'alamat'         => $this->input->post('alamat'),
					'telepon'        => $this->input->post('telepon'),
					'contact_person' => $this->input->post('contact_person'),
					'status'         => $this->input->post('status') ? 'active' : 'inactive',
				));

				$this->auth->log('Menambah supplier: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Supplier berhasil ditambahkan.');
				redirect('supplier');
			}
		}

		$data['supplier'] = null;
		$data['kode']     = $this->Supplier_model->generate_kode();
		$this->render('supplier/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('supplier', 'edit');

		$supplier = $this->Supplier_model->get($id);
		if (!$supplier) show_404();

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Supplier_model->update($id, array(
					'nama'           => $this->input->post('nama'),
					'tipe'           => $this->input->post('tipe'),
					'alamat'         => $this->input->post('alamat'),
					'telepon'        => $this->input->post('telepon'),
					'contact_person' => $this->input->post('contact_person'),
					'status'         => $this->input->post('status') ? 'active' : 'inactive',
					'updated_at'     => date('Y-m-d H:i:s'),
				));

				$this->auth->log('Mengubah supplier: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Supplier berhasil diperbarui.');
				redirect('supplier');
			}
		}

		$data['supplier'] = $supplier;
		$data['kode']     = $supplier->kode;
		$this->render('supplier/form', $data);
	}

	public function delete($id)
	{
		$this->require_permission('supplier', 'delete');

		$supplier = $this->Supplier_model->get($id);
		if (!$supplier) show_404();

		$this->Supplier_model->delete($id);
		$this->auth->log('Menghapus supplier: ' . $supplier->nama);
		$this->session->set_flashdata('success', 'Supplier berhasil dihapus.');
		redirect('supplier');
	}

	private function _validate()
	{
		$this->form_validation->set_rules('nama', 'Nama Supplier', 'required|trim');
		$this->form_validation->set_rules('tipe', 'Tipe', 'required|in_list[pabrik,agen]');
	}
}
