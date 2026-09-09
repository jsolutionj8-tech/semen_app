<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Produk_model');
		$this->load->model('Gudang_model');
		$this->load->model('Pelanggan_model');
		$this->load->model('Supplier_model');
		$this->load->model('Stok_model');
		$this->load->model('Kas_model');
	}

	public function index()
	{
		$this->require_permission('dashboard', 'view');

		$data['total_produk']    = $this->Produk_model->count_all();
		$data['total_gudang']    = $this->Gudang_model->count_all();
		$data['total_pelanggan'] = $this->Pelanggan_model->count_all();
		$data['total_supplier']  = $this->Supplier_model->count_all();

		if ($this->auth->can('stok', 'view'))
		{
			$data['low_stock']       = $this->Stok_model->get_low_stock(8);
			$data['count_low_stock'] = $this->Stok_model->count_low_stock();
		}
		else
		{
			$data['low_stock']       = array();
			$data['count_low_stock'] = 0;
		}

		$data['saldo_kas'] = $this->auth->can('kas', 'view') ? $this->Kas_model->saldo_saat_ini() : null;

		$this->render('dashboard/index', $data);
	}
}
