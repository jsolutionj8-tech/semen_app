<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Library autentikasi & hak akses berjenjang (RBAC) berbasis session.
 * Permission role dimuat sekali saat login dan disimpan di session agar
 * tidak query ulang setiap request.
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

		$permissions = $this->CI->Auth_model->get_role_permissions($user->role_id);

		$this->CI->session->set_userdata(array(
			'logged_in'   => true,
			'user_id'     => $user->id,
			'username'    => $user->username,
			'full_name'   => $user->full_name,
			'role_id'     => $user->role_id,
			'role_name'   => $user->role_name,
			'role_slug'   => $user->role_slug,
			'permissions' => $permissions,
		));

		$this->CI->Auth_model->update_last_login($user->id);
		$this->log('Login ke sistem');

		return true;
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
	 * Perlu dipanggil ulang setelah hak akses role sedang login diubah,
	 * supaya perubahan langsung berlaku tanpa perlu logout.
	 */
	public function refresh_permissions()
	{
		$role_id = $this->CI->session->userdata('role_id');
		if ($role_id)
		{
			$this->CI->session->set_userdata('permissions', $this->CI->Auth_model->get_role_permissions($role_id));
		}
	}

	public function log($activity)
	{
		$this->CI->Auth_model->log_activity(
			$this->CI->session->userdata('user_id'),
			$this->CI->session->userdata('username'),
			$activity
		);
	}
}
