<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Purchase_order extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('PurchaseOrder_model');
		$this->load->model('Supplier_model');
		$this->load->model('Gudang_model');
		$this->load->model('Produk_model');
	}

	public function index()
	{
		$this->require_permission('purchase_order', 'view');

		$keyword = $this->input->get('q');
		$status  = $this->input->get('status');

		$data['po']      = $this->PurchaseOrder_model->get_all_with_relations($keyword, $status);
		$data['keyword'] = $keyword;
		$data['status']  = $status;

		$this->render('purchase_order/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('purchase_order', 'view');

		$po = $this->PurchaseOrder_model->get_with_relations($id);
		if (!$po) show_404();

		$this->load->model('Penerimaan_model');

		$data['po']          = $po;
		$data['items']       = $this->PurchaseOrder_model->get_items($id);
		$data['total']       = $this->PurchaseOrder_model->total($id);
		$data['penerimaan']  = $this->db->where('po_id', $id)->where('company_id', active_company_id())->order_by('id', 'DESC')->get('penerimaan_barang')->result();

		$this->render('purchase_order/view', $data);
	}

	public function add()
	{
		$this->require_permission('purchase_order', 'add');

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('supplier_id', 'Supplier', 'required|integer');
			$this->form_validation->set_rules('gudang_id', 'Gudang Tujuan', 'required|integer');
			$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');

			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items))
			{
				$po_id = $this->PurchaseOrder_model->create_with_items(array(
					'tanggal'     => $this->input->post('tanggal'),
					'supplier_id' => $this->input->post('supplier_id'),
					'gudang_id'   => $this->input->post('gudang_id'),
					'catatan'     => $this->input->post('catatan'),
					'created_by'  => $this->current_user['id'],
				), $items);

				if ($po_id)
				{
					$this->auth->log('Membuat Purchase Order baru');
					$this->session->set_flashdata('success', 'Purchase Order berhasil dibuat.');
					redirect('purchase-order/view/' . $po_id);
				}
			}

			if (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$data['po']       = null;
		$data['items']    = array();
		$data['suppliers']= $this->Supplier_model->get_all();
		$data['gudangs']  = $this->Gudang_model->get_all();
		$data['produks']  = $this->Produk_model->get_all();

		$this->render('purchase_order/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('purchase_order', 'edit');

		$po = $this->PurchaseOrder_model->get($id);
		if (!$po) show_404();

		if ($po->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya PO berstatus draft yang dapat diubah.');
			redirect('purchase-order/view/' . $id);
		}

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('supplier_id', 'Supplier', 'required|integer');
			$this->form_validation->set_rules('gudang_id', 'Gudang Tujuan', 'required|integer');
			$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');

			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items))
			{
				$this->PurchaseOrder_model->update($id, array(
					'tanggal'     => $this->input->post('tanggal'),
					'supplier_id' => $this->input->post('supplier_id'),
					'gudang_id'   => $this->input->post('gudang_id'),
					'catatan'     => $this->input->post('catatan'),
					'updated_at'  => date('Y-m-d H:i:s'),
				));
				$this->PurchaseOrder_model->replace_items($id, $items);

				$this->auth->log('Mengubah Purchase Order: ' . $po->no_po);
				$this->session->set_flashdata('success', 'Purchase Order berhasil diperbarui.');
				redirect('purchase-order/view/' . $id);
			}

			if (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$data['po']        = $po;
		$data['items']     = $this->PurchaseOrder_model->get_items($id);
		$data['suppliers'] = $this->Supplier_model->get_all();
		$data['gudangs']   = $this->Gudang_model->get_all();
		$data['produks']   = $this->Produk_model->get_all();

		$this->render('purchase_order/form', $data);
	}

	public function kirim($id)
	{
		$this->require_permission('purchase_order', 'edit');

		$po = $this->PurchaseOrder_model->get($id);
		if (!$po) show_404();

		if ($po->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya PO berstatus draft yang dapat dikirim.');
			redirect('purchase-order/view/' . $id);
		}

		$this->PurchaseOrder_model->update($id, array('status' => 'dikirim', 'updated_at' => date('Y-m-d H:i:s')));
		$this->auth->log('Mengirim Purchase Order: ' . $po->no_po);
		$this->session->set_flashdata('success', 'Purchase Order dikirim ke supplier. Barang dapat diterima melalui menu Penerimaan Barang.');
		redirect('purchase-order/view/' . $id);
	}

	public function batal($id)
	{
		$this->require_permission('purchase_order', 'edit');

		$po = $this->PurchaseOrder_model->get($id);
		if (!$po) show_404();

		if (!in_array($po->status, array('draft', 'dikirim'), true))
		{
			$this->session->set_flashdata('error', 'PO yang sudah menerima barang tidak dapat dibatalkan.');
			redirect('purchase-order/view/' . $id);
		}

		$this->PurchaseOrder_model->update($id, array('status' => 'batal', 'updated_at' => date('Y-m-d H:i:s')));
		$this->auth->log('Membatalkan Purchase Order: ' . $po->no_po);
		$this->session->set_flashdata('success', 'Purchase Order dibatalkan.');
		redirect('purchase-order/view/' . $id);
	}

	public function delete($id)
	{
		$this->require_permission('purchase_order', 'delete');

		$po = $this->PurchaseOrder_model->get($id);
		if (!$po) show_404();

		if ($po->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya PO berstatus draft yang dapat dihapus.');
			redirect('purchase-order');
		}

		$this->PurchaseOrder_model->delete($id);
		$this->auth->log('Menghapus Purchase Order: ' . $po->no_po);
		$this->session->set_flashdata('success', 'Purchase Order berhasil dihapus.');
		redirect('purchase-order');
	}

	private function _collect_items()
	{
		$produk_ids = $this->input->post('produk_id') ?: array();
		$qtys       = $this->input->post('qty_order') ?: array();
		$harga      = $this->input->post('harga_beli') ?: array();

		$items = array();
		foreach ($produk_ids as $i => $produk_id)
		{
			$qty = isset($qtys[$i]) ? (int) $qtys[$i] : 0;
			if ($produk_id && $qty > 0)
			{
				$items[] = array(
					'produk_id'  => (int) $produk_id,
					'qty_order'  => $qty,
					'harga_beli' => isset($harga[$i]) ? (float) $harga[$i] : 0,
				);
			}
		}
		return $items;
	}
}
