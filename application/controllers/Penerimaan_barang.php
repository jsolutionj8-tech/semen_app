<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Penerimaan_barang extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Penerimaan_model');
		$this->load->model('PurchaseOrder_model');
	}

	public function index()
	{
		$this->require_permission('penerimaan_barang', 'view');

		$keyword = $this->input->get('q');
		$data['penerimaan'] = $this->Penerimaan_model->get_all_with_relations($keyword);
		$data['keyword']    = $keyword;
		$data['po_terbuka'] = $this->PurchaseOrder_model->get_open_for_penerimaan();

		$this->render('penerimaan_barang/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('penerimaan_barang', 'view');

		$penerimaan = $this->Penerimaan_model->get_with_relations($id);
		if (!$penerimaan) show_404();

		$data['penerimaan'] = $penerimaan;
		$data['items']      = $this->Penerimaan_model->get_items($id);

		$this->render('penerimaan_barang/view', $data);
	}

	public function add($po_id)
	{
		$this->require_permission('penerimaan_barang', 'add');

		$po = $this->PurchaseOrder_model->get_with_relations($po_id);
		if (!$po) show_404();

		if (!in_array($po->status, array('dikirim', 'diterima_sebagian'), true))
		{
			$this->session->set_flashdata('error', 'PO ini tidak dalam status siap diterima.');
			redirect('purchase-order/view/' . $po_id);
		}

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');

			$po_item_ids = $this->input->post('po_item_id') ?: array();
			$produk_ids  = $this->input->post('produk_id') ?: array();
			$qtys        = $this->input->post('qty_diterima') ?: array();
			$hargas      = $this->input->post('harga_beli') ?: array();
			$sisas       = $this->input->post('sisa') ?: array();

			$items = array();
			foreach ($po_item_ids as $i => $po_item_id)
			{
				$qty  = isset($qtys[$i]) ? (int) $qtys[$i] : 0;
				$sisa = isset($sisas[$i]) ? (int) $sisas[$i] : 0;
				if ($qty > 0 && $qty <= $sisa)
				{
					$items[] = array(
						'po_item_id'   => (int) $po_item_id,
						'produk_id'    => (int) $produk_ids[$i],
						'qty_diterima' => $qty,
						'harga_beli'   => (float) $hargas[$i],
					);
				}
			}

			if ($this->form_validation->run() && !empty($items))
			{
				$penerimaan_id = $this->Penerimaan_model->proses(
					$po, $items, $this->input->post('tanggal'), $this->input->post('catatan'), $this->current_user['id']
				);

				if ($penerimaan_id)
				{
					$this->auth->log('Mencatat penerimaan barang untuk PO: ' . $po->no_po);
					$this->session->set_flashdata('success', 'Penerimaan barang berhasil dicatat, stok telah diperbarui.');
					redirect('penerimaan-barang/view/' . $penerimaan_id);
				}
			}

			if (empty($items))
			{
				$this->session->set_flashdata('error', 'Isi jumlah barang yang diterima (tidak boleh melebihi sisa pesanan).');
			}
		}

		$items = $this->PurchaseOrder_model->get_items($po_id);
		foreach ($items as $item)
		{
			$item->sisa = $item->qty_order - $item->qty_diterima;
		}

		$data['po']    = $po;
		$data['items'] = $items;

		$this->render('penerimaan_barang/form', $data);
	}
}
