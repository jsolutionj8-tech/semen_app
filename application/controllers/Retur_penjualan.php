<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Retur_penjualan extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Retur_model');
		$this->load->model('SalesOrder_model');
	}

	public function index()
	{
		$this->require_permission('retur_penjualan', 'view');

		$keyword = $this->input->get('q');
		$data['retur']   = $this->Retur_model->get_all_with_relations($keyword);
		$data['keyword'] = $keyword;

		$this->render('retur_penjualan/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('retur_penjualan', 'view');

		$retur = $this->Retur_model->get_with_relations($id);
		if (!$retur) show_404();

		$data['retur'] = $retur;
		$data['items'] = $this->Retur_model->get_items($id);

		$this->render('retur_penjualan/view', $data);
	}

	public function add($so_id)
	{
		$this->require_permission('retur_penjualan', 'add');

		$so = $this->SalesOrder_model->get_with_relations($so_id);
		if (!$so) show_404();

		if ($so->status !== 'selesai')
		{
			$this->session->set_flashdata('error', 'Hanya order berstatus selesai yang dapat diretur.');
			redirect('sales-order/view/' . $so_id);
		}

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');

			$so_item_ids = $this->input->post('so_item_id') ?: array();
			$produk_ids  = $this->input->post('produk_id') ?: array();
			$hargas      = $this->input->post('harga_jual') ?: array();
			$sisas       = $this->input->post('sisa') ?: array();
			$qtys        = $this->input->post('qty_retur') ?: array();

			$items = array();
			foreach ($so_item_ids as $i => $so_item_id)
			{
				$qty  = isset($qtys[$i]) ? (int) $qtys[$i] : 0;
				$sisa = isset($sisas[$i]) ? (int) $sisas[$i] : 0;
				if ($qty > 0 && $qty <= $sisa)
				{
					$items[] = array(
						'so_item_id' => (int) $so_item_id,
						'produk_id'  => (int) $produk_ids[$i],
						'qty_retur'  => $qty,
						'harga_jual' => (float) $hargas[$i],
					);
				}
			}

			if ($this->form_validation->run() && !empty($items))
			{
				$retur_id = $this->Retur_model->proses(
					$so, $items, $this->input->post('tanggal'), $this->input->post('alasan'), $this->current_user['id']
				);

				if ($retur_id)
				{
					$this->auth->log('Mencatat retur penjualan untuk order: ' . $so->no_so);
					$this->session->set_flashdata('success', 'Retur berhasil dicatat, stok telah dikembalikan.');
					redirect('retur-penjualan/view/' . $retur_id);
				}
			}

			if (empty($items))
			{
				$this->session->set_flashdata('error', 'Isi jumlah barang yang diretur (hanya barang yang sudah dikirim, tidak melebihi sisa yang bisa diretur).');
			}
		}

		$items = $this->SalesOrder_model->get_items($so_id);
		foreach ($items as $item)
		{
			$item->sisa = $item->qty_kirim - $item->qty_retur;
		}

		$data['so']    = $so;
		$data['items'] = $items;

		$this->render('retur_penjualan/form', $data);
	}
}
