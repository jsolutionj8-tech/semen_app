<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends MY_Model {

	protected $table    = 'users';
	protected $order_by = 'full_name';

	public function get_all_with_role($search = null)
	{
		$this->db->select('users.*, roles.name AS role_name')
				  ->from('users')
				  ->join('roles', 'roles.id = users.role_id');

		if ($search)
		{
			$this->db->group_start()
					  ->like('users.username', $search)
					  ->or_like('users.full_name', $search)
					  ->or_like('roles.name', $search)
					  ->group_end();
		}

		return $this->db->order_by('users.full_name', 'ASC')->get()->result();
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

	public function username_exists($username, $except_id = null)
	{
		return $this->code_exists('username', $username, $except_id);
	}
}
