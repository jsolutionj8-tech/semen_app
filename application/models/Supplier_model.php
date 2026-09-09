<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Supplier_model extends MY_Model {

	protected $table    = 'supplier';
	protected $order_by = 'nama';

	public function generate_kode()
	{
		$last = $this->db->select('kode')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		$next = 1;
		if ($last && preg_match('/(\d+)$/', $last->kode, $m))
		{
			$next = (int) $m[1] + 1;
		}
		return 'SUP' . str_pad($next, 4, '0', STR_PAD_LEFT);
	}
}
