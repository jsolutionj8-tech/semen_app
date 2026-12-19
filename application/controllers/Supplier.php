<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Supplier extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Supplier_model');
	}

	/** Nomor telepon supplier hanya boleh dilihat & diisi oleh role Owner. */
	private function _boleh_lihat_telepon()
	{
		return ($this->current_user['role_slug'] ?? '') === 'owner';
	}

	public function index()
	{
		$this->require_permission('supplier', 'view');

		$keyword = $this->input->get('q');
		$lihat_telepon = $this->_boleh_lihat_telepon();

		// Selain owner, telepon juga tidak ikut dicari supaya nomornya tidak bisa ditebak lewat pencarian.
		$kolom_cari = array('kode', 'nama', 'alamat');
		if ($lihat_telepon) $kolom_cari[] = 'telepon';

		$data['supplier']      = $this->Supplier_model->get_all($keyword, $kolom_cari);
		$data['keyword']       = $keyword;
		$data['lihat_telepon'] = $lihat_telepon;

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
				$simpan = array(
					'kode'           => $this->Supplier_model->generate_kode(),
					'nama'           => $this->input->post('nama'),
					'tipe'           => $this->input->post('tipe'),
					'alamat'         => $this->input->post('alamat'),
					'contact_person' => $this->input->post('contact_person'),
					'status'         => $this->input->post('status') ? 'active' : 'inactive',
				);
				if ($this->_boleh_lihat_telepon()) $simpan['telepon'] = $this->input->post('telepon');
				$this->Supplier_model->insert($simpan);

				$this->auth->log('Menambah supplier: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Supplier berhasil ditambahkan.');
				redirect('supplier');
			}
		}

		$data['supplier'] = null;
		$data['kode']     = $this->Supplier_model->generate_kode();
		$data['lihat_telepon'] = $this->_boleh_lihat_telepon();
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
				// Selain owner, telepon yang tersimpan tidak disentuh.
				$simpan = array(
					'nama'           => $this->input->post('nama'),
					'tipe'           => $this->input->post('tipe'),
					'alamat'         => $this->input->post('alamat'),
					'contact_person' => $this->input->post('contact_person'),
					'status'         => $this->input->post('status') ? 'active' : 'inactive',
					'updated_at'     => date('Y-m-d H:i:s'),
				);
				if ($this->_boleh_lihat_telepon()) $simpan['telepon'] = $this->input->post('telepon');
				$this->Supplier_model->update($id, $simpan);

				$this->auth->log('Mengubah supplier: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Supplier berhasil diperbarui.');
				redirect('supplier');
			}
		}

		$data['supplier'] = $supplier;
		$data['kode']     = $supplier->kode;
		$data['lihat_telepon'] = $this->_boleh_lihat_telepon();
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
