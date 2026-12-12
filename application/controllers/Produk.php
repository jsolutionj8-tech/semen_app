<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Produk extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Produk_model');
	}

	public function index()
	{
		$this->require_permission('produk', 'view');

		$keyword = $this->input->get('q');
		$data['produk']  = $this->Produk_model->get_all($keyword, array('kode', 'nama', 'jenis', 'merek'));
		$data['keyword'] = $keyword;

		$this->render('produk/index', $data);
	}

	public function add()
	{
		$this->require_permission('produk', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Produk_model->insert(array(
					'kode'         => $this->Produk_model->generate_kode(),
					'nama'         => $this->input->post('nama'),
					'jenis'        => $this->input->post('jenis'),
					'merek'        => $this->input->post('merek'),
					'kemasan'      => $this->input->post('kemasan'),
					'satuan'       => $this->input->post('satuan'),
					'harga_beli'   => $this->input->post('harga_beli'),
					'harga_jual'   => $this->input->post('harga_jual'),
					'stok_minimum' => (int) $this->input->post('stok_minimum'),
					'status'       => $this->input->post('status') ? 'active' : 'inactive',
				));

				$this->auth->log('Menambah produk: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Produk berhasil ditambahkan.');
				redirect('produk');
			}
		}

		$data['produk'] = null;
		$data['kode']   = $this->Produk_model->generate_kode();
		$this->render('produk/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('produk', 'edit');

		$produk = $this->Produk_model->get($id);
		if (!$produk) show_404();

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$this->Produk_model->update($id, array(
					'nama'         => $this->input->post('nama'),
					'jenis'        => $this->input->post('jenis'),
					'merek'        => $this->input->post('merek'),
					'kemasan'      => $this->input->post('kemasan'),
					'satuan'       => $this->input->post('satuan'),
					'harga_beli'   => $this->input->post('harga_beli'),
					'harga_jual'   => $this->input->post('harga_jual'),
					'stok_minimum' => (int) $this->input->post('stok_minimum'),
					'status'       => $this->input->post('status') ? 'active' : 'inactive',
					'updated_at'   => date('Y-m-d H:i:s'),
				));

				$this->auth->log('Mengubah produk: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Produk berhasil diperbarui.');
				redirect('produk');
			}
		}

		$data['produk'] = $produk;
		$data['kode']   = $produk->kode;
		$this->render('produk/form', $data);
	}

	public function delete($id)
	{
		$this->require_permission('produk', 'delete');

		$produk = $this->Produk_model->get($id);
		if (!$produk) show_404();

		$this->Produk_model->delete($id);
		$this->auth->log('Menghapus produk: ' . $produk->nama);
		$this->session->set_flashdata('success', 'Produk berhasil dihapus.');
		redirect('produk');
	}

	private function _validate()
	{
		$this->form_validation->set_rules('nama', 'Nama Produk', 'required|trim');
		$this->form_validation->set_rules('satuan', 'Satuan', 'required|trim');
		$this->form_validation->set_rules('harga_beli', 'Harga Beli', 'required|numeric');
		$this->form_validation->set_rules('harga_jual', 'Harga Jual', 'required|numeric');
	}
}
