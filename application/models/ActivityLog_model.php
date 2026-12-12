<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class ActivityLog_model extends MY_Model {

	protected $table    = 'activity_logs';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';

	/**
	 * Log ditampilkan per perusahaan aktif. Log tanpa perusahaan (mis.
	 * login sebelum memilih perusahaan) hanya terlihat oleh super admin.
	 */
	private function _scope_log()
	{
		if (is_super_admin())
		{
			$this->db->group_start()
					  ->where('company_id', active_company_id())
					  ->or_where('company_id IS NULL', null, false)
					  ->group_end();
		}
		else
		{
			$this->db->where('company_id', active_company_id());
		}
	}

	public function get_paginated($limit, $offset, $search = null)
	{
		$this->_scope_log();
		if ($search)
		{
			$this->db->group_start()
					  ->like('username', $search)
					  ->or_like('activity', $search)
					  ->group_end();
		}

		return $this->db->order_by('id', 'DESC')
						  ->limit($limit, $offset)
						  ->get($this->table)
						  ->result();
	}

	public function count_search($search = null)
	{
		$this->_scope_log();
		if ($search)
		{
			$this->db->group_start()
					  ->like('username', $search)
					  ->or_like('activity', $search)
					  ->group_end();
		}
		return (int) $this->db->count_all_results($this->table);
	}
}
