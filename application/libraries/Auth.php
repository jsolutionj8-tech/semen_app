<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Library autentikasi & hak akses berjenjang (RBAC) berbasis session,
 * dengan dukungan multi perusahaan.
 *
 * Alur: login -> (pilih perusahaan bila punya akses > 1) -> role &
 * permission dimuat sesuai perusahaan aktif dan disimpan di session agar
 * tidak query ulang setiap request. Ganti perusahaan memuat ulang
 * role & permission untuk perusahaan tujuan.
 */
class Auth {

	protected $CI;
	public $error;

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->load->model('Auth_model');
	}

	public function attempt($username, $password)
	{
		$user = $this->CI->Auth_model->get_user_by_username($username);

		if (!$user)
		{
			$this->error = 'Username atau password salah.';
			return false;
		}

		if ($user->status !== 'active')
		{
			$this->error = 'Akun Anda tidak aktif. Hubungi administrator.';
			return false;
		}

		if (!password_verify($password, $user->password))
		{
			$this->error = 'Username atau password salah.';
			return false;
		}

		$companies = $this->CI->Auth_model->get_accessible_companies($user->id, (bool) $user->is_super_admin);
		if (empty($companies))
		{
			$this->error = 'Akun Anda belum ditugaskan ke perusahaan mana pun. Hubungi administrator.';
			return false;
		}

		$this->CI->session->sess_regenerate(true);
		$this->CI->session->set_userdata(array(
			'logged_in'      => true,
			'user_id'        => $user->id,
			'username'       => $user->username,
			'full_name'      => $user->full_name,
			'is_super_admin' => (bool) $user->is_super_admin,
			'companies'      => $companies,
			'company_id'     => null,
			'permissions'    => array(),
		));

		$this->CI->Auth_model->update_last_login($user->id);
		$this->log('Login ke sistem');

		// Hanya satu perusahaan -> langsung masuk tanpa halaman pilih.
		if (count($companies) === 1)
		{
			$this->select_company($companies[0]['id']);
		}

		return true;
	}

	/**
	 * Aktifkan satu perusahaan untuk sesi ini: validasi akses, muat role &
	 * permission user di perusahaan tsb. Return FALSE bila tidak berhak.
	 */
	public function select_company($company_id, $log = true)
	{
		$company_id = (int) $company_id;
		$user = $this->CI->Auth_model->get_user($this->CI->session->userdata('user_id'));
		if (!$user || $user->status !== 'active')
		{
			return false;
		}

		$company = $this->CI->Auth_model->get_company($company_id);
		$role    = $company ? $this->CI->Auth_model->get_company_role($user, $company_id) : null;
		if (!$company || !$role)
		{
			return false;
		}

		$this->CI->session->set_userdata(array(
			'is_super_admin' => (bool) $user->is_super_admin,
			'companies'      => $this->CI->Auth_model->get_accessible_companies($user->id, (bool) $user->is_super_admin),
			'company_id'     => (int) $company->id,
			'company_kode'   => $company->kode,
			'company_nama'   => $company->nama,
			'role_id'        => $role->id,
			'role_name'      => $role->name,
			'role_slug'      => $role->slug,
			'permissions'    => $this->CI->Auth_model->get_role_permissions($role->id),
		));

		if ($log)
		{
			$this->log('Masuk ke perusahaan ' . $company->nama);
		}
		return true;
	}

	public function has_company()
	{
		return active_company_id() > 0;
	}

	public function logout()
	{
		$this->log('Logout dari sistem');
		$this->CI->session->sess_destroy();
	}

	public function check()
	{
		return (bool) $this->CI->session->userdata('logged_in');
	}

	public function user()
	{
		return current_user();
	}

	public function can($module_key, $action = 'view')
	{
		return has_permission($module_key, $action);
	}

	/**
	 * Perlu dipanggil ulang setelah hak akses role / penugasan perusahaan
	 * user yang sedang login diubah, supaya perubahan langsung berlaku
	 * tanpa perlu logout.
	 */
	public function refresh_permissions()
	{
		if ($this->has_company() && !$this->select_company(active_company_id(), false))
		{
			// akses ke perusahaan aktif dicabut -> paksa pilih ulang
			$this->CI->session->set_userdata(array('company_id' => null, 'permissions' => array()));
		}
	}

	public function log($activity)
	{
		$this->CI->Auth_model->log_activity(
			$this->CI->session->userdata('user_id'),
			$this->CI->session->userdata('username'),
			$activity,
			active_company_id()
		);
	}
}
