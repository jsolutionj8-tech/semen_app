<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Gudang_model extends MY_Model {

	protected $table    = 'gudang';
	protected $order_by = 'nama';

	public function generate_kode()
	{
		$last = $this->db->select('kode')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		$next = 1;
		if ($last && preg_match('/(\d+)$/', $last->kode, $m))
		{
			$next = (int) $m[1] + 1;
		}
		return 'GD' . str_pad($next, 3, '0', STR_PAD_LEFT);
	}
}
