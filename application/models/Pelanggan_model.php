<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pelanggan_model extends MY_Model {

	protected $table    = 'pelanggan';
	protected $order_by = 'nama';

	public function generate_kode()
	{
		// Format kode: PLG0001, nomor lanjut dari kode PLG terbesar
		$row = $this->db->query(
			"SELECT MAX(CAST(SUBSTRING(kode, 4) AS UNSIGNED)) AS nomor FROM {$this->table} WHERE kode REGEXP '^PLG[0-9]+$'"
		)->row();
		return 'PLG' . str_pad((int) $row->nomor + 1, 4, '0', STR_PAD_LEFT);
	}
}
