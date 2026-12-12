<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth_model extends CI_Model {

	public function get_user_by_username($username)
	{
		return $this->db->select('users.*, roles.name AS role_name, roles.slug AS role_slug')
						 ->from('users')
						 ->join('roles', 'roles.id = users.role_id')
						 ->where('users.username', $username)
						 ->get()
						 ->row();
	}

	public function get_user($user_id)
	{
		return $this->db->select('users.*, roles.name AS role_name, roles.slug AS role_slug')
						 ->from('users')
						 ->join('roles', 'roles.id = users.role_id')
						 ->where('users.id', $user_id)
						 ->get()
						 ->row();
	}

	/**
	 * Perusahaan aktif yang boleh diakses user. Super admin mendapat semua
	 * perusahaan aktif; user biasa hanya yang terdaftar di user_companies.
	 */
	public function get_accessible_companies($user_id, $is_super_admin)
	{
		$this->db->select('companies.id, companies.kode, companies.nama')
				  ->from('companies')
				  ->where('companies.status', 'active');

		if (!$is_super_admin)
		{
			$this->db->join('user_companies', 'user_companies.company_id = companies.id')
					  ->where('user_companies.user_id', $user_id);
		}

		return $this->db->order_by('companies.id', 'ASC')->get()->result_array();
	}

	/**
	 * Role user di satu perusahaan. Super admin memakai role di
	 * users.role_id untuk semua perusahaan. NULL bila tidak punya akses.
	 */
	public function get_company_role($user, $company_id)
	{
		if (!empty($user->is_super_admin))
		{
			return $this->db->where('id', $user->role_id)->get('roles')->row();
		}

		return $this->db->select('roles.*')
						  ->from('user_companies')
						  ->join('roles', 'roles.id = user_companies.role_id')
						  ->where('user_companies.user_id', $user->id)
						  ->where('user_companies.company_id', $company_id)
						  ->get()
						  ->row();
	}

	public function get_company($company_id)
	{
		return $this->db->where('id', $company_id)->where('status', 'active')->get('companies')->row();
	}

	public function get_role_permissions($role_id)
	{
		$rows = $this->db->where('role_id', $role_id)->get('role_permissions')->result();

		$permissions = array();
		foreach ($rows as $row)
		{
			$permissions[$row->module_key] = array(
				'can_view'   => (bool) $row->can_view,
				'can_add'    => (bool) $row->can_add,
				'can_edit'   => (bool) $row->can_edit,
				'can_delete' => (bool) $row->can_delete,
			);
		}
		return $permissions;
	}

	public function update_last_login($user_id)
	{
		$this->db->where('id', $user_id)->update('users', array('last_login' => date('Y-m-d H:i:s')));
	}

	public function log_activity($user_id, $username, $activity, $company_id = null)
	{
		$this->db->insert('activity_logs', array(
			'company_id' => $company_id ?: null,
			'user_id'    => $user_id,
			'username'   => $username,
			'activity'   => $activity,
			'ip_address' => $this->input->ip_address(),
		));
	}
}
