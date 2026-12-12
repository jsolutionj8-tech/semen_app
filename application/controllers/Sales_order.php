<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sales_order extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('SalesOrder_model');
		$this->load->model('Pelanggan_model');
		$this->load->model('Gudang_model');
		$this->load->model('Armada_model');
		$this->load->model('Produk_model');
	}

	public function index()
	{
		$this->require_permission('sales_order', 'view');

		$keyword = $this->input->get('q');
		$status  = $this->input->get('status');

		$data['so']      = $this->SalesOrder_model->get_all_with_relations($keyword, $status);
		$data['keyword'] = $keyword;
		$data['status']  = $status;

		$this->render('sales_order/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('sales_order', 'view');

		$so = $this->SalesOrder_model->get_with_relations($id);
		if (!$so) show_404();

		$this->load->model('PiutangPelanggan_model');
		$this->load->model('Retur_model');

		$data['so']     = $so;
		$data['items']  = $this->SalesOrder_model->get_items($id);
		$data['total']  = $this->SalesOrder_model->total($id);
		$data['piutang']= $this->PiutangPelanggan_model->get_by_so($id);
		$data['retur']  = $this->Retur_model->get_by_so($id);

		$this->render('sales_order/view', $data);
	}

	public function add()
	{
		$this->require_permission('sales_order', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_validate();
			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items))
			{
				$so_id = $this->SalesOrder_model->create_with_items(array(
					'tanggal'     => $this->input->post('tanggal'),
					'pelanggan_id'=> $this->input->post('pelanggan_id'),
					'gudang_id'   => $this->input->post('gudang_id'),
					'armada_id'   => $this->input->post('armada_id') ?: null,
					'jenis_bayar' => $this->input->post('jenis_bayar'),
					'catatan'     => $this->input->post('catatan'),
					'created_by'  => $this->current_user['id'],
				), $items);

				if ($so_id)
				{
					$this->auth->log('Membuat order penjualan baru');
					$this->session->set_flashdata('success', 'Order penjualan berhasil dibuat.');
					redirect('sales-order/view/' . $so_id);
				}
			}

			if (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$data['so']        = null;
		$data['items']     = array();
		$data['pelanggans']= $this->Pelanggan_model->get_all();
		$data['gudangs']   = $this->Gudang_model->get_all();
		$data['armadas']   = $this->Armada_model->get_all();
		$data['produks']   = $this->Produk_model->get_all();

		$this->render('sales_order/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('sales_order', 'edit');

		$so = $this->SalesOrder_model->get($id);
		if (!$so) show_404();

		if ($so->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya order berstatus draft yang dapat diubah.');
			redirect('sales-order/view/' . $id);
		}

		if ($this->input->method() === 'post')
		{
			$this->_validate();
			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items))
			{
				$this->SalesOrder_model->update($id, array(
					'tanggal'     => $this->input->post('tanggal'),
					'pelanggan_id'=> $this->input->post('pelanggan_id'),
					'gudang_id'   => $this->input->post('gudang_id'),
					'armada_id'   => $this->input->post('armada_id') ?: null,
					'jenis_bayar' => $this->input->post('jenis_bayar'),
					'catatan'     => $this->input->post('catatan'),
					'updated_at'  => date('Y-m-d H:i:s'),
				));
				$this->SalesOrder_model->replace_items($id, $items);

				$this->auth->log('Mengubah order penjualan: ' . $so->no_so);
				$this->session->set_flashdata('success', 'Order penjualan berhasil diperbarui.');
				redirect('sales-order/view/' . $id);
			}

			if (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$data['so']        = $so;
		$data['items']     = $this->SalesOrder_model->get_items($id);
		$data['pelanggans']= $this->Pelanggan_model->get_all();
		$data['gudangs']   = $this->Gudang_model->get_all();
		$data['armadas']   = $this->Armada_model->get_all();
		$data['produks']   = $this->Produk_model->get_all();

		$this->render('sales_order/form', $data);
	}

	public function proses($id)
	{
		$this->require_permission('sales_order', 'edit');

		$so = $this->SalesOrder_model->get($id);
		if (!$so) show_404();

		if ($so->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Order ini sudah diproses atau dibatalkan.');
			redirect('sales-order/view/' . $id);
		}

		$kurang = $this->SalesOrder_model->cek_kecukupan_stok($id, $so->gudang_id);
		if (!empty($kurang))
		{
			$pesan = array();
			foreach ($kurang as $k)
			{
				$pesan[] = $k['produk_nama'] . ' (perlu ' . $k['qty'] . ', tersedia ' . $k['tersedia'] . ')';
			}
			$this->session->set_flashdata('error', 'Stok tidak cukup: ' . implode('; ', $pesan));
			redirect('sales-order/view/' . $id);
		}

		if ($this->SalesOrder_model->proses($so, $this->current_user['id']))
		{
			$this->auth->log('Memproses order penjualan: ' . $so->no_so);
			$this->session->set_flashdata('success', 'Order berhasil diproses, stok telah dikurangi' . ($so->jenis_bayar === 'kredit' ? ' dan piutang tercatat.' : ' dan kas masuk tercatat.'));
		}
		else
		{
			$this->session->set_flashdata('error', 'Gagal memproses order.');
		}
		redirect('sales-order/view/' . $id);
	}

	public function batal($id)
	{
		$this->require_permission('sales_order', 'edit');

		$so = $this->SalesOrder_model->get($id);
		if (!$so) show_404();

		if ($so->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya order berstatus draft yang dapat dibatalkan.');
			redirect('sales-order/view/' . $id);
		}

		$this->SalesOrder_model->update($id, array('status' => 'batal', 'updated_at' => date('Y-m-d H:i:s')));
		$this->auth->log('Membatalkan order penjualan: ' . $so->no_so);
		$this->session->set_flashdata('success', 'Order penjualan dibatalkan.');
		redirect('sales-order/view/' . $id);
	}

	public function delete($id)
	{
		$this->require_permission('sales_order', 'delete');

		$so = $this->SalesOrder_model->get($id);
		if (!$so) show_404();

		if ($so->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya order berstatus draft yang dapat dihapus.');
			redirect('sales-order');
		}

		$this->SalesOrder_model->delete($id);
		$this->auth->log('Menghapus order penjualan: ' . $so->no_so);
		$this->session->set_flashdata('success', 'Order penjualan berhasil dihapus.');
		redirect('sales-order');
	}

	public function cetak_invoice($id)
	{
		$this->require_permission('sales_order', 'view');

		$so = $this->SalesOrder_model->get_with_relations($id);
		if (!$so) show_404();

		$data['so']    = $so;
		$data['items'] = $this->SalesOrder_model->get_items($id);
		$data['total'] = $this->SalesOrder_model->total($id);
		$data['company'] = $this->_company($so);

		$this->load->view('sales_order/invoice', $data);
	}

	public function cetak_surat_jalan($id)
	{
		$this->require_permission('sales_order', 'view');

		$so = $this->SalesOrder_model->get_with_relations($id);
		if (!$so) show_404();

		$data['so']    = $so;
		$data['items'] = $this->SalesOrder_model->get_items($id);
		$data['company'] = $this->_company($so);

		$this->load->view('sales_order/surat_jalan', $data);
	}

	/** Data perusahaan pemilik SO, untuk kop invoice / surat jalan. */
	private function _company($so)
	{
		$this->load->model('Company_model');
		return $this->Company_model->get($so->company_id);
	}

	private function _validate()
	{
		$this->form_validation->set_rules('pelanggan_id', 'Pelanggan', 'required|integer');
		$this->form_validation->set_rules('gudang_id', 'Gudang', 'required|integer');
		$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
		$this->form_validation->set_rules('jenis_bayar', 'Jenis Bayar', 'required|in_list[tunai,kredit]');
	}

	private function _collect_items()
	{
		$produk_ids = $this->input->post('produk_id') ?: array();
		$qtys       = $this->input->post('qty') ?: array();
		$harga      = $this->input->post('harga_jual') ?: array();

		$items = array();
		foreach ($produk_ids as $i => $produk_id)
		{
			$qty = isset($qtys[$i]) ? (int) $qtys[$i] : 0;
			if ($produk_id && $qty > 0)
			{
				$items[] = array(
					'produk_id'  => (int) $produk_id,
					'qty'        => $qty,
					'harga_jual' => isset($harga[$i]) ? (float) $harga[$i] : 0,
				);
			}
		}
		return $items;
	}
}
