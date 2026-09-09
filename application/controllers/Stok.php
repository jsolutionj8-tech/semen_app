<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Stok extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Stok_model');
		$this->load->model('Gudang_model');
		$this->load->model('Produk_model');
	}

	public function index()
	{
		$this->require_permission('stok', 'view');

		$gudang_id = $this->input->get('gudang_id');
		$keyword   = $this->input->get('q');

		$data['saldo']    = $this->Stok_model->get_saldo($gudang_id, $keyword);
		$data['gudangs']  = $this->Gudang_model->get_all();
		$data['gudang_id']= $gudang_id;
		$data['keyword']  = $keyword;

		$this->render('stok/index', $data);
	}

	public function kartu()
	{
		$this->require_permission('stok', 'view');

		$gudang_id = $this->input->get('gudang_id');
		$produk_id = $this->input->get('produk_id');

		$data['kartu']     = $this->Stok_model->get_kartu($gudang_id, $produk_id);
		$data['gudangs']   = $this->Gudang_model->get_all();
		$data['produks']   = $this->Produk_model->get_all();
		$data['gudang_id'] = $gudang_id;
		$data['produk_id'] = $produk_id;

		$this->render('stok/kartu', $data);
	}
}
