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

	public function log_activity($user_id, $username, $activity)
	{
		$this->db->insert('activity_logs', array(
			'user_id'    => $user_id,
			'username'   => $username,
			'activity'   => $activity,
			'ip_address' => $this->input->ip_address(),
		));
	}
}
