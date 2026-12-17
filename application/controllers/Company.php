<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Master Perusahaan. Hanya super admin (dan role yang diberi hak
 * 'company'). Perusahaan tidak bisa dihapus karena menjadi pemilik data
 * transaksi -- cukup dinonaktifkan.
 */
class Company extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Company_model');

		if (!is_super_admin())
		{
			show_error('Master Perusahaan hanya dapat dikelola oleh Super Admin.', 403, 'Akses Ditolak');
		}
	}

	public function index()
	{
		$this->require_permission('company', 'view');

		$keyword = $this->input->get('q');
		$data['companies'] = $this->Company_model->get_all($keyword, array('kode', 'nama', 'nama_lengkap'));
		$data['keyword']   = $keyword;

		$this->render('company/index', $data);
	}

	public function add()
	{
		$this->require_permission('company', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$kode = strtoupper($this->input->post('kode'));
				if ($this->Company_model->kode_exists($kode))
				{
					$this->session->set_flashdata('error', 'Kode perusahaan sudah digunakan.');
					redirect('company/add');
				}

				$this->Company_model->insert($this->_payload($kode));
				$this->_refresh_session();

				$this->auth->log('Menambah perusahaan: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Perusahaan berhasil ditambahkan.');
				redirect('company');
			}
		}

		$data['company'] = null;
		$this->render('company/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('company', 'edit');

		$company = $this->Company_model->get($id);
		if (!$company) show_404();

		if ($this->input->method() === 'post')
		{
			$this->_validate();

			if ($this->form_validation->run())
			{
				$kode = strtoupper($this->input->post('kode'));
				if ($this->Company_model->kode_exists($kode, $id))
				{
					$this->session->set_flashdata('error', 'Kode perusahaan sudah digunakan.');
					redirect('company/edit/' . $id);
				}

				$payload = $this->_payload($kode);
				if ((int) $id === active_company_id() && $payload['status'] !== 'active')
				{
					$this->session->set_flashdata('error', 'Perusahaan yang sedang aktif tidak dapat dinonaktifkan. Pindah ke perusahaan lain dulu.');
					redirect('company/edit/' . $id);
				}

				$payload['updated_at'] = date('Y-m-d H:i:s');
				$this->Company_model->update($id, $payload);
				$this->_refresh_session();

				$this->auth->log('Mengubah perusahaan: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Perusahaan berhasil diperbarui.');
				redirect('company');
			}
		}

		$data['company'] = $company;
		$this->render('company/form', $data);
	}

	private function _payload($kode)
	{
		return array(
			'kode'         => $kode,
			'nama'         => $this->input->post('nama'),
			'nama_lengkap' => $this->input->post('nama_lengkap') ?: null,
			'alamat'       => $this->input->post('alamat') ?: null,
			'telepon'      => $this->input->post('telepon') ?: null,
			'email'        => $this->input->post('email') ?: null,
			'npwp'         => $this->input->post('npwp') ?: null,
			'nama_bank'    => $this->input->post('nama_bank') ?: null,
			'no_rekening'  => $this->input->post('no_rekening') ?: null,
			'nama_pemilik_rekening' => $this->input->post('nama_pemilik_rekening') ?: null,
			'status'       => $this->input->post('status') ? 'active' : 'inactive',
		);
	}

	/** Nama/kode perusahaan di topbar & dropdown ikut diperbarui. */
	private function _refresh_session()
	{
		$this->auth->select_company(active_company_id(), false);
	}

	private function _validate()
	{
		$this->form_validation->set_rules('kode', 'Kode', 'required|trim|alpha_numeric|max_length[5]');
		$this->form_validation->set_rules('nama', 'Nama Singkat', 'required|trim|max_length[100]');
		$this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'trim|max_length[150]');
		$this->form_validation->set_rules('email', 'Email', 'trim|valid_email');
		$this->form_validation->set_rules('nama_bank', 'Nama Bank', 'trim|max_length[100]');
		$this->form_validation->set_rules('no_rekening', 'No. Rekening', 'trim|max_length[50]');
		$this->form_validation->set_rules('nama_pemilik_rekening', 'Nama Pemilik Rekening', 'trim|max_length[150]');
	}
}
