<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Transfer_antar_pt extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('TransferAntarPt_model');
		$this->load->model('Company_model');
		$this->load->model('Gudang_model');
		$this->load->model('Produk_model');
	}

	public function index()
	{
		$this->require_permission('transfer_antar_pt', 'view');

		$keyword = $this->input->get('q');
		$status  = $this->input->get('status');
		$arah    = $this->input->get('arah');

		$data['transfer'] = $this->TransferAntarPt_model->get_all_with_relations($keyword, $status, $arah);
		$data['keyword']  = $keyword;
		$data['status']   = $status;
		$data['arah']     = $arah;

		$this->render('transfer_antar_pt/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('transfer_antar_pt', 'view');

		$transfer = $this->TransferAntarPt_model->get_with_relations($id);
		if (!$transfer) show_404();

		$this->load->model('TagihanAntarPt_model');

		$data['transfer'] = $transfer;
		$data['items']    = $this->TransferAntarPt_model->get_items($id);
		$data['total']    = $this->TransferAntarPt_model->total($id);
		$data['tagihan']  = $this->TagihanAntarPt_model->get_by_transfer($id);
		$data['is_asal']  = (int) $transfer->company_asal_id === active_company_id();

		$this->render('transfer_antar_pt/view', $data);
	}

	public function add()
	{
		$this->require_permission('transfer_antar_pt', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_validate();
			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items) && $this->_tujuan_valid())
			{
				$id = $this->TransferAntarPt_model->create_with_items($this->_header() + array(
					'created_by' => $this->current_user['id'],
				), $items);

				if ($id)
				{
					$this->auth->log('Membuat transfer antar PT baru');
					$this->session->set_flashdata('success', 'Transfer antar PT berhasil dibuat (draft). Periksa lalu klik Proses.');
					redirect('transfer-antar-pt/view/' . $id);
				}
			}
			elseif (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$this->_form(null, array());
	}

	public function edit($id)
	{
		$this->require_permission('transfer_antar_pt', 'edit');

		$transfer = $this->TransferAntarPt_model->get_owned($id);
		if (!$transfer) show_404();

		if ($transfer->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya transfer berstatus draft yang dapat diubah.');
			redirect('transfer-antar-pt/view/' . $id);
		}

		if ($this->input->method() === 'post')
		{
			$this->_validate();
			$items = $this->_collect_items();

			if ($this->form_validation->run() && !empty($items) && $this->_tujuan_valid())
			{
				$this->TransferAntarPt_model->update_with_items($id, $this->_header() + array(
					'updated_at' => date('Y-m-d H:i:s'),
				), $items);

				$this->auth->log('Mengubah transfer antar PT: ' . $transfer->no_transfer);
				$this->session->set_flashdata('success', 'Transfer antar PT berhasil diperbarui.');
				redirect('transfer-antar-pt/view/' . $id);
			}
			elseif (empty($items))
			{
				$this->session->set_flashdata('error', 'Tambahkan minimal satu item produk.');
			}
		}

		$this->_form($transfer, $this->TransferAntarPt_model->get_items($id));
	}

	public function proses($id)
	{
		$this->require_permission('transfer_antar_pt', 'edit');

		$transfer = $this->TransferAntarPt_model->get_owned($id);
		if (!$transfer) show_404();

		if ($transfer->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Transfer ini sudah diproses atau dibatalkan.');
			redirect('transfer-antar-pt/view/' . $id);
		}

		$kurang = $this->TransferAntarPt_model->cek_kecukupan_stok($transfer);
		if (!empty($kurang))
		{
			$pesan = array();
			foreach ($kurang as $k)
			{
				$pesan[] = $k['produk_nama'] . ' (perlu ' . $k['qty'] . ', tersedia ' . $k['tersedia'] . ')';
			}
			$this->session->set_flashdata('error', 'Stok ' . html_escape($transfer->company_asal_nama) . ' di gudang asal tidak cukup: ' . html_escape(implode('; ', $pesan)));
			redirect('transfer-antar-pt/view/' . $id);
		}

		if ($this->TransferAntarPt_model->proses($transfer))
		{
			$this->auth->log('Memproses transfer antar PT: ' . $transfer->no_transfer . ' ke ' . $transfer->company_tujuan_nama);
			$this->session->set_flashdata('success', 'Transfer diproses: stok sudah pindah ke ' . html_escape($transfer->company_tujuan_nama)
				. ', piutang untuk ' . html_escape($transfer->company_asal_nama) . ' / hutang untuk ' . html_escape($transfer->company_tujuan_nama) . ' sudah tercatat.');
		}
		else
		{
			$this->session->set_flashdata('error', 'Gagal memproses transfer.');
		}
		redirect('transfer-antar-pt/view/' . $id);
	}

	public function batal($id)
	{
		$this->require_permission('transfer_antar_pt', 'edit');

		$transfer = $this->TransferAntarPt_model->get_owned($id);
		if (!$transfer) show_404();

		if ($transfer->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya transfer berstatus draft yang dapat dibatalkan.');
			redirect('transfer-antar-pt/view/' . $id);
		}

		$this->TransferAntarPt_model->set_status($id, 'batal');
		$this->auth->log('Membatalkan transfer antar PT: ' . $transfer->no_transfer);
		$this->session->set_flashdata('success', 'Transfer dibatalkan.');
		redirect('transfer-antar-pt/view/' . $id);
	}

	public function delete($id)
	{
		$this->require_permission('transfer_antar_pt', 'delete');

		$transfer = $this->TransferAntarPt_model->get_owned($id);
		if (!$transfer) show_404();

		if ($transfer->status !== 'draft')
		{
			$this->session->set_flashdata('error', 'Hanya transfer berstatus draft yang dapat dihapus.');
			redirect('transfer-antar-pt');
		}

		$this->TransferAntarPt_model->hapus($id);
		$this->auth->log('Menghapus transfer antar PT: ' . $transfer->no_transfer);
		$this->session->set_flashdata('success', 'Transfer berhasil dihapus.');
		redirect('transfer-antar-pt');
	}

	// -----------------------------------------------------------------

	private function _form($transfer, $items)
	{
		$tujuan = array();
		foreach ($this->Company_model->get_active() as $c)
		{
			if ((int) $c->id !== active_company_id())
			{
				$tujuan[] = $c;
			}
		}

		$data['transfer']  = $transfer;
		$data['items']     = $items;
		$data['companies'] = $tujuan;
		$data['gudangs']   = $this->Gudang_model->get_all();
		$data['produks']   = $this->Produk_model->get_all();

		$this->render('transfer_antar_pt/form', $data);
	}

	private function _header()
	{
		return array(
			'tanggal'           => $this->input->post('tanggal'),
			'gudang_asal_id'    => (int) $this->input->post('gudang_asal_id'),
			'company_tujuan_id' => (int) $this->input->post('company_tujuan_id'),
			'gudang_tujuan_id'  => (int) $this->input->post('gudang_tujuan_id'),
			'jatuh_tempo_hari'  => max(0, (int) $this->input->post('jatuh_tempo_hari')),
			'catatan'           => $this->input->post('catatan'),
		);
	}

	private function _validate()
	{
		$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
		$this->form_validation->set_rules('gudang_asal_id', 'Gudang Asal', 'required|integer');
		$this->form_validation->set_rules('company_tujuan_id', 'Perusahaan Tujuan', 'required|integer');
		$this->form_validation->set_rules('gudang_tujuan_id', 'Gudang Tujuan', 'required|integer');
		$this->form_validation->set_rules('jatuh_tempo_hari', 'Jatuh Tempo', 'required|integer|greater_than_equal_to[0]');
	}

	/** PT tujuan harus aktif dan bukan PT asal sendiri. */
	private function _tujuan_valid()
	{
		$tujuan_id = (int) $this->input->post('company_tujuan_id');
		$tujuan    = $this->Company_model->get($tujuan_id);

		if (!$tujuan || $tujuan->status !== 'active' || $tujuan_id === active_company_id())
		{
			$this->session->set_flashdata('error', 'Pilih perusahaan tujuan yang valid (bukan perusahaan sendiri).');
			return false;
		}
		return true;
	}

	private function _collect_items()
	{
		$produk_ids = $this->input->post('produk_id') ?: array();
		$qtys       = $this->input->post('qty') ?: array();
		$hargas     = $this->input->post('harga') ?: array();

		$items = array();
		foreach ($produk_ids as $i => $produk_id)
		{
			$qty = isset($qtys[$i]) ? (int) $qtys[$i] : 0;
			if ($produk_id && $qty > 0)
			{
				$items[] = array(
					'produk_id' => (int) $produk_id,
					'qty'       => $qty,
					'harga'     => isset($hargas[$i]) ? max(0, (float) $hargas[$i]) : 0,
				);
			}
		}
		return $items;
	}
}
