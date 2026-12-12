<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Supplier_model extends MY_Model {

	protected $table    = 'supplier';
	protected $order_by = 'nama';

	public function generate_kode()
	{
		// Format kode: SU-001, nomor lanjut dari kode SU- terbesar
		$row = $this->db->query(
			"SELECT MAX(CAST(SUBSTRING(kode, 4) AS UNSIGNED)) AS nomor FROM {$this->table} WHERE kode REGEXP '^SU-[0-9]+$'"
		)->row();
		return 'SU-' . str_pad((int) $row->nomor + 1, 3, '0', STR_PAD_LEFT);
	}
}
