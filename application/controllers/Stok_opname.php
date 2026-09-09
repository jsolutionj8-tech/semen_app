<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Stok_opname extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('StokOpname_model');
		$this->load->model('Gudang_model');
	}

	public function index()
	{
		$this->require_permission('stok_opname', 'view');

		$keyword = $this->input->get('q');
		$data['opname']  = $this->StokOpname_model->get_all_with_relations($keyword);
		$data['keyword'] = $keyword;

		$this->render('stok_opname/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('stok_opname', 'view');

		$opname = $this->StokOpname_model->get_with_relations($id);
		if (!$opname) show_404();

		$data['opname'] = $opname;
		$data['items']  = $this->StokOpname_model->get_items($id);

		$this->render('stok_opname/view', $data);
	}

	public function add()
	{
		$this->require_permission('stok_opname', 'add');

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('gudang_id', 'Gudang', 'required|integer');
			$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');

			$gudang = $this->Gudang_model->get($this->input->post('gudang_id'));

			$produk_ids  = $this->input->post('produk_id') ?: array();
			$qty_sistems = $this->input->post('qty_sistem') ?: array();
			$qty_fisiks  = $this->input->post('qty_fisik') ?: array();

			$items = array();
			foreach ($produk_ids as $i => $produk_id)
			{
				if ($produk_id === '' || !isset($qty_fisiks[$i]) || $qty_fisiks[$i] === '')
				{
					continue;
				}
				$items[] = array(
					'produk_id'  => (int) $produk_id,
					'qty_sistem' => (int) $qty_sistems[$i],
					'qty_fisik'  => (int) $qty_fisiks[$i],
				);
			}

			if ($this->form_validation->run() && $gudang && !empty($items))
			{
				$opname_id = $this->StokOpname_model->proses(
					$gudang, $items, $this->input->post('tanggal'), $this->input->post('catatan'), $this->current_user['id']
				);

				if ($opname_id)
				{
					$this->auth->log('Mencatat stok opname untuk gudang: ' . $gudang->nama);
					$this->session->set_flashdata('success', 'Stok opname berhasil disimpan dan diterapkan ke saldo stok.');
					redirect('stok-opname/view/' . $opname_id);
				}
			}

			if (empty($items))
			{
				$this->session->set_flashdata('error', 'Isi qty fisik minimal satu produk.');
			}
		}

		$gudang_id = $this->input->get('gudang_id');

		$data['gudangs']  = $this->Gudang_model->get_all();
		$data['gudang_id']= $gudang_id;
		$data['produk_saldo'] = $gudang_id ? $this->StokOpname_model->get_saldo_produk($gudang_id) : array();

		$this->render('stok_opname/form', $data);
	}
}
