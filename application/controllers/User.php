<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Manajemen user multi perusahaan.
 *
 * Satu akun user bisa punya akses ke beberapa perusahaan dengan role
 * berbeda di tiap perusahaan (tabel user_companies).
 *   - Super admin: melihat & mengelola semua user dan semua perusahaan,
 *     serta bisa menjadikan user lain super admin.
 *   - Admin biasa (punya hak 'user'): hanya user di perusahaan aktif, dan
 *     hanya bisa mengubah akses untuk perusahaan aktif.
 */
class User extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('User_model');
		$this->load->model('Role_model');
		$this->load->model('Company_model');
	}

	public function index()
	{
		$this->require_permission('user', 'view');

		$keyword = $this->input->get('q');
		$data['users']   = $this->User_model->get_all_with_role($keyword);
		$data['keyword'] = $keyword;

		$this->render('user/index', $data);
	}

	public function add()
	{
		$this->require_permission('user', 'add');

		if ($this->input->method() === 'post')
		{
			$this->_rules(true);
			list($company_roles, $role_utama) = $this->_collect_access();

			if ($this->form_validation->run() && $this->_validate_access($company_roles, $role_utama))
			{
				if ($this->User_model->username_exists($this->input->post('username')))
				{
					$this->session->set_flashdata('error', 'Username sudah digunakan.');
					redirect('user/add');
				}

				$this->db->trans_start();
				$user_id = $this->User_model->insert(array(
					'role_id'        => $role_utama,
					'is_super_admin' => $this->_post_super_admin(),
					'username'       => $this->input->post('username'),
					'password'       => password_hash($this->input->post('password'), PASSWORD_BCRYPT),
					'full_name'      => $this->input->post('full_name'),
					'email'          => $this->input->post('email'),
					'phone'          => $this->input->post('phone'),
					'status'         => $this->input->post('status') ? 'active' : 'inactive',
				));
				$this->User_model->save_company_roles($user_id, $company_roles, $this->_editable_company_ids());
				$this->db->trans_complete();

				$this->auth->log('Menambah user: ' . $this->input->post('username'));
				$this->session->set_flashdata('success', 'User berhasil ditambahkan.');
				redirect('user');
			}
		}

		$this->_form(null);
	}

	public function edit($id)
	{
		$this->require_permission('user', 'edit');

		$user = $this->User_model->get($id);
		if (!$user || !$this->User_model->can_manage($user)) show_404();

		if ($this->input->method() === 'post')
		{
			$this->_rules(false);
			list($company_roles, $role_utama) = $this->_collect_access($user);

			if ($this->form_validation->run() && $this->_validate_access($company_roles, $role_utama, $user))
			{
				if ($this->User_model->username_exists($this->input->post('username'), $id))
				{
					$this->session->set_flashdata('error', 'Username sudah digunakan.');
					redirect('user/edit/' . $id);
				}

				$update = array(
					'role_id'    => $role_utama,
					'username'   => $this->input->post('username'),
					'full_name'  => $this->input->post('full_name'),
					'email'      => $this->input->post('email'),
					'phone'      => $this->input->post('phone'),
					'status'     => $this->input->post('status') ? 'active' : 'inactive',
					'updated_at' => date('Y-m-d H:i:s'),
				);

				if (is_super_admin())
				{
					$update['is_super_admin'] = $this->_post_super_admin();
					// jangan sampai super admin mencabut status super admin dirinya sendiri
					if ((int) $id === (int) $this->current_user['id'])
					{
						$update['is_super_admin'] = 1;
					}
				}

				if ($this->input->post('password'))
				{
					$update['password'] = password_hash($this->input->post('password'), PASSWORD_BCRYPT);
				}

				$this->db->trans_start();
				$this->User_model->update($id, $update);
				$this->User_model->save_company_roles($id, $company_roles, $this->_editable_company_ids());
				$this->db->trans_complete();

				if ((int) $id === (int) $this->current_user['id'])
				{
					$this->auth->refresh_permissions();
				}

				$this->auth->log('Mengubah user: ' . $this->input->post('username'));
				$this->session->set_flashdata('success', 'User berhasil diperbarui.');
				redirect($this->auth->has_company() ? 'user' : 'login/pilih-perusahaan');
			}
		}

		$this->_form($user);
	}

	public function delete($id)
	{
		$this->require_permission('user', 'delete');

		if ((int) $id === (int) $this->current_user['id'])
		{
			$this->session->set_flashdata('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
			redirect('user');
		}

		$user = $this->User_model->get($id);
		if (!$user || !$this->User_model->can_manage($user)) show_404();

		// Admin biasa yang mengelola user lintas perusahaan: cukup cabut
		// akses dari perusahaan aktif, akun tetap ada untuk perusahaan lain.
		$akses = $this->User_model->get_company_roles($id);
		if (!is_super_admin() && count($akses) > 1)
		{
			$this->User_model->save_company_roles($id, array(), array(active_company_id()));
			$this->auth->log('Mencabut akses ' . $this->current_user['company_nama'] . ' dari user: ' . $user->username);
			$this->session->set_flashdata('success', 'Akses user ke perusahaan ini dicabut (akun tetap aktif di perusahaan lain).');
			redirect('user');
		}

		$this->User_model->delete($id);
		$this->auth->log('Menghapus user: ' . $user->username);
		$this->session->set_flashdata('success', 'User berhasil dihapus.');
		redirect('user');
	}

	// -----------------------------------------------------------------

	private function _form($user)
	{
		$data['user']           = $user;
		$data['roles']          = $this->Role_model->get_all();
		$data['companies']      = $this->Company_model->get_all();
		$data['editable_ids']   = $this->_editable_company_ids();
		$data['company_roles']  = $user ? $this->User_model->get_company_roles($user->id) : array();
		$data['can_super']      = is_super_admin();
		$this->render('user/form', $data);
	}

	private function _rules($is_new)
	{
		$this->form_validation->set_rules('username', 'Username', 'required|trim|alpha_dash');
		$this->form_validation->set_rules('full_name', 'Nama Lengkap', 'required|trim');
		$this->form_validation->set_rules('email', 'Email', 'valid_email');
		if ($is_new)
		{
			$this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
		}
		elseif ($this->input->post('password'))
		{
			$this->form_validation->set_rules('password', 'Password', 'min_length[6]');
		}
	}

	/** Perusahaan yang aksesnya boleh diubah oleh user login. */
	private function _editable_company_ids()
	{
		if (is_super_admin())
		{
			return array_map(function ($c) { return (int) $c->id; }, $this->Company_model->get_all());
		}
		return array(active_company_id());
	}

	private function _post_super_admin()
	{
		return (is_super_admin() && $this->input->post('is_super_admin')) ? 1 : 0;
	}

	/**
	 * Kumpulkan akses dari form. Return array(company_roles, role_utama).
	 * role_utama (users.role_id) = role super admin bila super admin,
	 * selain itu role di perusahaan pertama yang ditugaskan.
	 */
	private function _collect_access($user = null)
	{
		$akses = $this->input->post('akses') ?: array();
		$roles = $this->input->post('company_role') ?: array();

		$company_roles = array();
		foreach ($this->_editable_company_ids() as $cid)
		{
			if (!empty($akses[$cid]) && !empty($roles[$cid]))
			{
				$company_roles[$cid] = (int) $roles[$cid];
			}
		}

		// gabungkan dengan akses di perusahaan yang tidak boleh diubah
		$semua = $company_roles;
		if ($user)
		{
			foreach ($this->User_model->get_company_roles($user->id) as $cid => $rid)
			{
				if (!in_array($cid, $this->_editable_company_ids(), true))
				{
					$semua[$cid] = $rid;
				}
			}
		}
		ksort($semua);

		if ($this->_post_super_admin() || ($user && $user->is_super_admin && !is_super_admin()))
		{
			$role_utama = (int) $this->input->post('role_id');
		}
		else
		{
			$role_utama = $semua ? (int) reset($semua) : 0;
		}

		return array($company_roles, $role_utama);
	}

	private function _validate_access($company_roles, $role_utama, $user = null)
	{
		if ($this->_post_super_admin())
		{
			if (!$role_utama)
			{
				$this->session->set_flashdata('error', 'Pilih role untuk super admin.');
				return false;
			}
			return true;
		}

		if (!$role_utama)
		{
			$this->session->set_flashdata('error', 'Centang minimal satu perusahaan beserta rolenya.');
			return false;
		}
		return true;
	}
}
