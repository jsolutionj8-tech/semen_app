<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Hutang / Piutang Antar PT (dari transfer stok antar perusahaan).
 */
class Tagihan_antar_pt extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('TagihanAntarPt_model');
	}

	public function index()
	{
		$this->require_permission('tagihan_antar_pt', 'view');

		$keyword = $this->input->get('q');
		$status  = $this->input->get('status');
		$jenis   = $this->input->get('jenis');

		$data['tagihan'] = $this->TagihanAntarPt_model->get_all_with_relations($keyword, $status, $jenis);
		$data['keyword'] = $keyword;
		$data['status']  = $status;
		$data['jenis']   = $jenis;
		$data['total']   = $this->TagihanAntarPt_model->total_belum_lunas();

		$this->render('tagihan_antar_pt/index', $data);
	}

	public function view($id)
	{
		$this->require_permission('tagihan_antar_pt', 'view');

		$tagihan = $this->TagihanAntarPt_model->get_with_relations($id);
		if (!$tagihan) show_404();

		if ($this->input->method() === 'post' && $this->auth->can('tagihan_antar_pt', 'edit'))
		{
			$this->form_validation->set_rules('tanggal', 'Tanggal', 'required');
			$this->form_validation->set_rules('jumlah', 'Jumlah Bayar', 'required|numeric|greater_than[0]');

			if ($this->form_validation->run())
			{
				$ok = $this->TagihanAntarPt_model->bayar(
					$id,
					(float) $this->input->post('jumlah'),
					$this->input->post('tanggal'),
					$this->input->post('keterangan'),
					$this->current_user['id']
				);

				if ($ok)
				{
					$this->auth->log('Mencatat pelunasan antar PT: ' . $tagihan->no_tagihan);
					$this->session->set_flashdata('success', 'Pelunasan dicatat: kas keluar di ' . html_escape($tagihan->company_tujuan_nama)
						. ' dan kas masuk di ' . html_escape($tagihan->company_asal_nama) . '.');
				}
				else
				{
					$this->session->set_flashdata('error', 'Jumlah pembayaran tidak valid atau melebihi sisa tagihan.');
				}
				redirect('tagihan-antar-pt/view/' . $id);
			}
		}

		$data['tagihan']    = $tagihan;
		$data['pembayaran'] = $this->TagihanAntarPt_model->get_pembayaran($id);

		$this->render('tagihan_antar_pt/view', $data);
	}
}
