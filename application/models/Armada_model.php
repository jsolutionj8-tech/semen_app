<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Armada_model extends MY_Model {

	protected $table    = 'armada';
	protected $order_by = 'nama_kendaraan';

	public function generate_kode()
	{
		// Format kode: AN-001, nomor lanjut dari kode AN- terbesar
		$row = $this->db->query(
			"SELECT MAX(CAST(SUBSTRING(kode, 4) AS UNSIGNED)) AS nomor FROM {$this->table} WHERE kode REGEXP '^AN-[0-9]+$'"
		)->row();
		return 'AN-' . str_pad((int) $row->nomor + 1, 3, '0', STR_PAD_LEFT);
	}
}
