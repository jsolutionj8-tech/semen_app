<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Produk_model extends MY_Model {

	protected $table    = 'produk';
	protected $order_by = 'nama';

	public function generate_kode()
	{
		// Format kode: MB-0001, nomor lanjut dari kode MB- terbesar
		$row = $this->db->query(
			"SELECT MAX(CAST(SUBSTRING(kode, 4) AS UNSIGNED)) AS nomor FROM {$this->table} WHERE kode REGEXP '^MB-[0-9]+$'"
		)->row();
		return 'MB-' . str_pad((int) $row->nomor + 1, 4, '0', STR_PAD_LEFT);
	}
}
