<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Master perusahaan (CV MBI, PT ANS, PT LIA, PAL JAYA, ...).
 */
class Company_model extends MY_Model {

	protected $table    = 'companies';
	protected $order_by = 'id';

	public function get_active()
	{
		return $this->db->where('status', 'active')->order_by('id', 'ASC')->get($this->table)->result();
	}

	public function kode_exists($kode, $except_id = null)
	{
		return $this->code_exists('kode', $kode, $except_id);
	}
}
