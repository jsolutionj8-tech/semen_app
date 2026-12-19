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
		$data['rekening']  = $this->Company_model->get_rekening_per_company();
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

				$this->Company_model->simpan(null, $this->_payload($kode), $this->_rekening());
				$this->_refresh_session();

				$this->auth->log('Menambah perusahaan: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Perusahaan berhasil ditambahkan.');
				redirect('company');
			}
		}

		$data['company']  = null;
		$data['rekening'] = $this->_rekening_for_form(array());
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
				$this->Company_model->simpan($id, $payload, $this->_rekening());
				$this->_refresh_session();

				$this->auth->log('Mengubah perusahaan: ' . $this->input->post('nama'));
				$this->session->set_flashdata('success', 'Perusahaan berhasil diperbarui.');
				redirect('company');
			}

			// validasi gagal: isian user jangan hilang
			$company = (object) array_merge((array) $company, $this->_payload($this->input->post('kode')));
		}

		$data['company']  = $company;
		$data['rekening'] = $this->_rekening_for_form($this->Company_model->get_rekening($id));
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
			'status'       => $this->input->post('status') ? 'active' : 'inactive',
		);
	}

	/**
	 * Daftar rekening dari form; baris yang kosong semua diabaikan.
	 * null bila form tidak mengirim daftar rekening.
	 */
	private function _rekening()
	{
		$bank = $this->input->post('rek_bank');
		if (!is_array($bank))
		{
			return null;
		}
		$ids     = (array) $this->input->post('rek_id');
		$no      = (array) $this->input->post('rek_no');
		$pemilik = (array) $this->input->post('rek_pemilik');

		$rows = array();
		foreach ($bank as $i => $b)
		{
			$row = array(
				'id'           => isset($ids[$i]) ? (int) $ids[$i] : 0,
				'nama_bank'    => trim((string) $b),
				'no_rekening'  => isset($no[$i]) ? trim((string) $no[$i]) : '',
				'nama_pemilik' => isset($pemilik[$i]) ? trim((string) $pemilik[$i]) : '',
			);
			if ($row['nama_bank'] . $row['no_rekening'] . $row['nama_pemilik'] === '')
			{
				continue;
			}
			$row['nama_pemilik'] = $row['nama_pemilik'] === '' ? null : $row['nama_pemilik'];
			$rows[] = $row;
		}
		return $rows;
	}

	/** Baris rekening untuk form: isian POST bila ada, minimal satu baris kosong. */
	private function _rekening_for_form($tersimpan)
	{
		$post = $this->_rekening();
		$rows = $post === null ? $tersimpan : array_map(function ($r) { return (object) $r; }, $post);
		return $rows ?: array((object) array('id' => 0, 'nama_bank' => '', 'no_rekening' => '', 'nama_pemilik' => ''));
	}

	public function _cek_daftar_rekening()
	{
		$error = null;
		$ada   = array();
		foreach ($this->_rekening() ?: array() as $r)
		{
			$kunci = strtolower($r['nama_bank'] . '|' . preg_replace('/[^0-9a-z]/i', '', $r['no_rekening']));
			if ($r['nama_bank'] === '' || $r['no_rekening'] === '')
			{
				$error = 'Nama Bank dan No. Rekening wajib diisi di setiap baris rekening.';
			}
			elseif (mb_strlen($r['nama_bank']) > 100 || mb_strlen($r['no_rekening']) > 50 || mb_strlen((string) $r['nama_pemilik']) > 150)
			{
				$error = 'Isian rekening bank terlalu panjang.';
			}
			elseif (isset($ada[$kunci]))
			{
				$error = 'Rekening ' . $r['nama_bank'] . ' ' . $r['no_rekening'] . ' diisi lebih dari satu kali.';
			}
			$ada[$kunci] = true;
		}

		if ($error)
		{
			$this->form_validation->set_message('_cek_daftar_rekening', $error);
			return false;
		}
		return true;
	}

	/** Nama/kode perusahaan di topbar & dropdown ikut diperbarui. */
	private function _refresh_session()
	{
		$this->auth->select_company(active_company_id(), false);
	}

	private function _validate()
	{
		$this->form_validation->set_rules('kode', 'Kode', 'required|trim|alpha_numeric|max_length[5]|callback__cek_daftar_rekening');
		$this->form_validation->set_rules('nama', 'Nama Singkat', 'required|trim|max_length[100]');
		$this->form_validation->set_rules('nama_lengkap', 'Nama Lengkap', 'trim|max_length[150]');
		$this->form_validation->set_rules('email', 'Email', 'trim|valid_email');
	}
}
