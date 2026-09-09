<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Armada_model extends MY_Model {

	protected $table    = 'armada';
	protected $order_by = 'nama_kendaraan';

	public function generate_kode()
	{
		$last = $this->db->select('kode')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		$next = 1;
		if ($last && preg_match('/(\d+)$/', $last->kode, $m))
		{
			$next = (int) $m[1] + 1;
		}
		return 'ARM' . str_pad($next, 3, '0', STR_PAD_LEFT);
	}
}
