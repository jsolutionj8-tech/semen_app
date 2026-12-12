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
		$this->load->model('Laporan_model');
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

		$can_tren = $this->auth->can('laporan_penjualan', 'view') || $this->auth->can('laporan_pembelian', 'view') || $this->auth->can('kas', 'view');
		$data['tren'] = $can_tren ? $this->Laporan_model->tren_bulanan(6) : null;

		// Ringkasan semua perusahaan (khusus super admin)
		$data['ringkasan_pt'] = null;
		if (is_super_admin())
		{
			$this->load->model('Company_model');
			$this->Laporan_model->set_companies(array_map(function ($c) { return (int) $c->id; }, $this->Company_model->get_active()));
			$data['ringkasan_pt'] = $this->Laporan_model->ringkasan_perusahaan();
			$this->Laporan_model->set_companies(null);
		}

		$this->render('dashboard/index', $data);
	}
}
