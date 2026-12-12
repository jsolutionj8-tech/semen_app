<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends MY_Model {

	protected $table    = 'users';
	protected $order_by = 'full_name';

	/**
	 * Daftar user beserta ringkasan akses perusahaan ("MBI: Admin, ANS: Kasir").
	 * Super admin melihat semua user; admin biasa hanya user yang punya
	 * akses ke perusahaan aktif.
	 */
	public function get_all_with_role($search = null)
	{
		$this->db->select("users.*, roles.name AS role_name,
							GROUP_CONCAT(CONCAT(companies.kode, ': ', cr.name) ORDER BY companies.id SEPARATOR ', ') AS akses_perusahaan", FALSE)
				  ->from('users')
				  ->join('roles', 'roles.id = users.role_id')
				  ->join('user_companies uc', 'uc.user_id = users.id', 'left')
				  ->join('companies', 'companies.id = uc.company_id', 'left')
				  ->join('roles cr', 'cr.id = uc.role_id', 'left');

		if (!is_super_admin())
		{
			$this->db->where('users.is_super_admin', 0)
					  ->where('users.id IN (SELECT user_id FROM user_companies WHERE company_id = ' . (int) active_company_id() . ')', null, false);
		}

		if ($search)
		{
			$this->db->group_start()
					  ->like('users.username', $search)
					  ->or_like('users.full_name', $search)
					  ->or_like('roles.name', $search)
					  ->group_end();
		}

		return $this->db->group_by('users.id')->order_by('users.full_name', 'ASC')->get()->result();
	}

	public function get_with_role($id)
	{
		return $this->db->select('users.*, roles.name AS role_name')
						  ->from('users')
						  ->join('roles', 'roles.id = users.role_id')
						  ->where('users.id', $id)
						  ->get()
						  ->row();
	}

	/**
	 * Apakah user login boleh mengelola akun $user? Super admin boleh semua;
	 * admin biasa hanya user non-super-admin yang terdaftar di perusahaan aktif.
	 */
	public function can_manage($user)
	{
		if (is_super_admin())
		{
			return true;
		}
		if (!empty($user->is_super_admin))
		{
			return false;
		}
		return $this->db->where('user_id', $user->id)
						  ->where('company_id', active_company_id())
						  ->count_all_results('user_companies') > 0;
	}

	/** company_id => role_id */
	public function get_company_roles($user_id)
	{
		$map = array();
		foreach ($this->db->where('user_id', $user_id)->get('user_companies')->result() as $row)
		{
			$map[(int) $row->company_id] = (int) $row->role_id;
		}
		return $map;
	}

	/**
	 * Simpan akses perusahaan. $roles: company_id => role_id (hanya yang
	 * dicentang). $editable_ids: perusahaan yang boleh diubah oleh user
	 * login -- penugasan di perusahaan lain dibiarkan apa adanya.
	 */
	public function save_company_roles($user_id, $roles, $editable_ids)
	{
		if (empty($editable_ids))
		{
			return;
		}

		$this->db->where('user_id', $user_id)
				  ->where_in('company_id', $editable_ids)
				  ->delete('user_companies');

		foreach ($roles as $company_id => $role_id)
		{
			if (in_array((int) $company_id, $editable_ids, true) && (int) $role_id > 0)
			{
				$this->db->insert('user_companies', array(
					'user_id'    => $user_id,
					'company_id' => (int) $company_id,
					'role_id'    => (int) $role_id,
				));
			}
		}
	}

	public function username_exists($username, $except_id = null)
	{
		return $this->code_exists('username', $username, $except_id);
	}
}
