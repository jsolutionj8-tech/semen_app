<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Mutasi_stok extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('MutasiStok_model');
		$this->load->model('Gudang_model');
		$this->load->model('Produk_model');
	}

	public function index()
	{
		$this->require_permission('mutasi_stok', 'view');

		$keyword = $this->input->get('q');
		$status  = $this->input->get('status');

		$data['mutasi']  = $this->MutasiStok_model->get_all_with_relations($keyword, $status);
		$data['keyword'] = $keyword;
		$data['status']  = $status;

		$this->render('mutasi_stok/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('mutasi_stok', 'view');

		$mutasi = $this->MutasiStok_model->get_with_relations($id);
		if (!$mutasi) show_404();

		$data['mutasi'] = $mutasi;
		$data['items']  = $this->MutasiStok_model->get_items($id);

		$this->render('mutasi_stok/view', $data);
	}

	public function add()
	{
		$this->require_permission('mutasi_stok', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_validate();
			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items) &&
				$this->input->post('gudang_asal_id') !== $this->input->post('gudang_tujuan_id'))
			{
				$mutasi_id = $this->MutasiStok_model->create_with_items(array(
					'tanggal'          => $this->input->post('tanggal'),
					'gudang_asal_id'   => $this->input->post('gudang_asal_id'),
					'gudang_tujuan_id' => $this->input->post('gudang_tujuan_id'),
					'catatan'          => $this->input->post('catatan'),
					'created_by'       => $this->current_user['id'],
				), $items);

				if ($mutasi_id)
				{
					$this->auth->log('Membuat mutasi stok baru');
					$this->session->set_flashdata('success', 'Mutasi stok berhasil dibuat.');
					redirect('mutasi-stok/view/' . $mutasi_id);
				}
			}

			if ($this->input->post('gudang_asal_id') === $this->input->post('gudang_tujuan_id'))
			{
				$this->session->set_flashdata('error', 'Gudang asal dan tujuan tidak boleh sama.');
			}
			elseif (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$data['mutasi']  = null;
		$data['items']   = array();
		$data['gudangs'] = $this->Gudang_model->get_all();
		$data['produks'] = $this->Produk_model->get_all();

		$this->render('mutasi_stok/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('mutasi_stok', 'edit');

		$mutasi = $this->MutasiStok_model->get($id);
		if (!$mutasi) show_404();

		if ($mutasi->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya mutasi berstatus draft yang dapat diubah.');
			redirect('mutasi-stok/view/' . $id);
		}

		if ($this->input->method() === 'post')
		{
			$this->_validate();
			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items) &&
				$this->input->post('gudang_asal_id') !== $this->input->post('gudang_tujuan_id'))
			{
				$this->MutasiStok_model->update($id, array(
					'tanggal'          => $this->input->post('tanggal'),
					'gudang_asal_id'   => $this->input->post('gudang_asal_id'),
					'gudang_tujuan_id' => $this->input->post('gudang_tujuan_id'),
					'catatan'          => $this->input->post('catatan'),
					'updated_at'       => date('Y-m-d H:i:s'),
				));
				$this->MutasiStok_model->replace_items($id, $items);

				$this->auth->log('Mengubah mutasi stok: ' . $mutasi->no_mutasi);
				$this->session->set_flashdata('success', 'Mutasi stok berhasil diperbarui.');
				redirect('mutasi-stok/view/' . $id);
			}

			if ($this->input->post('gudang_asal_id') === $this->input->post('gudang_tujuan_id'))
			{
				$this->session->set_flashdata('error', 'Gudang asal dan tujuan tidak boleh sama.');
			}
			elseif (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$data['mutasi']  = $mutasi;
		$data['items']   = $this->MutasiStok_model->get_items($id);
		$data['gudangs'] = $this->Gudang_model->get_all();
		$data['produks'] = $this->Produk_model->get_all();

		$this->render('mutasi_stok/form', $data);
	}

	public function proses($id)
	{
		$this->require_permission('mutasi_stok', 'edit');

		$mutasi = $this->MutasiStok_model->get_with_relations($id);
		if (!$mutasi) show_404();

		if ($mutasi->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Mutasi ini sudah diproses atau dibatalkan.');
			redirect('mutasi-stok/view/' . $id);
		}

		$kurang = $this->MutasiStok_model->cek_kecukupan_stok($id, $mutasi->gudang_asal_id);
		if (!empty($kurang))
		{
			$pesan = array();
			foreach ($kurang as $k)
			{
				$pesan[] = $k['produk_nama'] . ' (perlu ' . $k['qty'] . ', tersedia ' . $k['tersedia'] . ')';
			}
			$this->session->set_flashdata('error', 'Stok gudang asal tidak cukup: ' . implode('; ', $pesan));
			redirect('mutasi-stok/view/' . $id);
		}

		if ($this->MutasiStok_model->proses($mutasi))
		{
			$this->auth->log('Memproses mutasi stok: ' . $mutasi->no_mutasi);
			$this->session->set_flashdata('success', 'Mutasi stok berhasil diproses, stok kedua gudang telah diperbarui.');
		}
		else
		{
			$this->session->set_flashdata('error', 'Gagal memproses mutasi stok.');
		}
		redirect('mutasi-stok/view/' . $id);
	}

	public function batal($id)
	{
		$this->require_permission('mutasi_stok', 'edit');

		$mutasi = $this->MutasiStok_model->get($id);
		if (!$mutasi) show_404();

		if ($mutasi->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya mutasi berstatus draft yang dapat dibatalkan.');
			redirect('mutasi-stok/view/' . $id);
		}

		$this->MutasiStok_model->update($id, array('status' => 'batal', 'updated_at' => date('Y-m-d H:i:s')));
		$this->auth->log('Membatalkan mutasi stok: ' . $mutasi->no_mutasi);
		$this->session->set_flashdata('success', 'Mutasi stok dibatalkan.');
		redirect('mutasi-stok/view/' . $id);
	}

	public function delete($id)
	{
		$this->require_permission('mutasi_stok', 'delete');

		$mutasi = $this->MutasiStok_model->get($id);
		if (!$mutasi) show_404();

		if ($mutasi->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya mutasi berstatus draft yang dapat dihapus.');
			redirect('mutasi-stok');
		}

		$this->MutasiStok_model->delete($id);
		$this->auth->log('Menghapus mutasi stok: ' . $mutasi->no_mutasi);
		$this->session->set_flashdata('success', 'Mutasi stok berhasil dihapus.');
		redirect('mutasi-stok');
	}

	private function _validate()
	{
		$this->form_validation->set_rules('gudang_asal_id', 'Gudang Asal', 'required|integer');
		$this->form_validation->set_rules('gudang_tujuan_id', 'Gudang Tujuan', 'required|integer');
		$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
	}

	private function _collect_items()
	{
		$produk_ids = $this->input->post('produk_id') ?: array();
		$qtys       = $this->input->post('qty') ?: array();

		$items = array();
		foreach ($produk_ids as $i => $produk_id)
		{
			$qty = isset($qtys[$i]) ? (int) $qtys[$i] : 0;
			if ($produk_id && $qty > 0)
			{
				$items[] = array(
					'produk_id' => (int) $produk_id,
					'qty'       => $qty,
				);
			}
		}
		return $items;
	}
}
