<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Role_model extends MY_Model {

	protected $table    = 'roles';
	protected $order_by = 'name';

	public function get_permissions_map($role_id)
	{
		$rows = $this->db->where('role_id', $role_id)->get('role_permissions')->result();

		$map = array();
		foreach ($rows as $row)
		{
			$map[$row->module_key] = $row;
		}
		return $map;
	}

	/**
	 * $permissions: array of module_key => array(view, add, edit, delete) => 0/1
	 */
	public function save_permissions($role_id, $permissions)
	{
		$this->db->where('role_id', $role_id)->delete('role_permissions');

		$batch = array();
		foreach ($permissions as $module_key => $flags)
		{
			$batch[] = array(
				'role_id'    => $role_id,
				'module_key' => $module_key,
				'can_view'   => !empty($flags['view'])   ? 1 : 0,
				'can_add'    => !empty($flags['add'])    ? 1 : 0,
				'can_edit'   => !empty($flags['edit'])   ? 1 : 0,
				'can_delete' => !empty($flags['delete']) ? 1 : 0,
			);
		}

		if (!empty($batch))
		{
			$this->db->insert_batch('role_permissions', $batch);
		}
	}

	public function user_count($role_id)
	{
		$sql = 'SELECT COUNT(DISTINCT user_id) AS n FROM (
					SELECT id AS user_id FROM users WHERE role_id = ?
					UNION SELECT user_id FROM user_companies WHERE role_id = ?
				) t';
		return (int) $this->db->query($sql, array($role_id, $role_id))->row()->n;
	}

	public function slug_exists($slug, $except_id = null)
	{
		return $this->code_exists('slug', $slug, $except_id);
	}
}
