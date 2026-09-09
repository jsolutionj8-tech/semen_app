<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class ActivityLog_model extends MY_Model {

	protected $table    = 'activity_logs';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';

	public function get_paginated($limit, $offset, $search = null)
	{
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
