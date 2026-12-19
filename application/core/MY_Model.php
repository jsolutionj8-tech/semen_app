<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base model dengan operasi CRUD generik yang dipakai oleh
 * model-model master data (produk, gudang, pelanggan, supplier, armada, dst).
 *
 * Multi perusahaan: model transaksi men-set $company_scoped = TRUE.
 * Untuk model tsb, seluruh operasi CRUD generik di bawah otomatis dibatasi
 * ke perusahaan aktif (WHERE company_id = ...) dan insert otomatis mengisi
 * company_id. Query custom di model turunan WAJIB memanggil
 * $this->scope('nama_tabel') sendiri.
 */
class MY_Model extends CI_Model {

	protected $table;
	protected $primary_key = 'id';
	protected $order_by    = 'id';
	protected $order_dir   = 'ASC';

	/** TRUE bila tabel punya kolom company_id (data milik per perusahaan). */
	protected $company_scoped = false;

	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Tambahkan filter perusahaan aktif ke query builder yang sedang
	 * disusun. $alias = nama/alias tabel pemilik kolom company_id.
	 */
	protected function scope($alias = null)
	{
		$this->db->where(($alias ?: $this->table) . '.company_id', active_company_id());
		return $this;
	}

	protected function _scope_if_needed()
	{
		if ($this->company_scoped)
		{
			$this->scope();
		}
	}

	/**
	 * Kunci baris perusahaan aktif sampai transaksi selesai, supaya proses
	 * yang menggeser stok & membuat nomor dokumen berjalan bergantian.
	 * Panggil tepat setelah trans_begin().
	 */
	protected function kunci_perusahaan()
	{
		$this->db->query('SELECT id FROM companies WHERE id = ? FOR UPDATE', array(active_company_id()));
	}

	public function get_all($search = null, $search_fields = array())
	{
		if ($search && !empty($search_fields))
		{
			$this->db->group_start();
			foreach ($search_fields as $i => $field)
			{
				$i === 0 ? $this->db->like($field, $search) : $this->db->or_like($field, $search);
			}
			$this->db->group_end();
		}

		$this->_scope_if_needed();

		return $this->db->order_by($this->order_by, $this->order_dir)
						 ->get($this->table)
						 ->result();
	}

	public function get($id)
	{
		$this->_scope_if_needed();
		return $this->db->where($this->table . '.' . $this->primary_key, $id)->get($this->table)->row();
	}

	public function get_by($field, $value)
	{
		$this->_scope_if_needed();
		return $this->db->where($field, $value)->get($this->table)->row();
	}

	public function count_all()
	{
		$this->_scope_if_needed();
		return (int) $this->db->count_all_results($this->table);
	}

	public function insert($data)
	{
		if ($this->company_scoped && empty($data['company_id']))
		{
			$data['company_id'] = active_company_id();
		}
		$this->db->insert($this->table, $data);
		return $this->db->insert_id();
	}

	public function update($id, $data)
	{
		unset($data['company_id']); // dokumen tidak boleh dipindah perusahaan
		$this->_scope_if_needed();
		return $this->db->where($this->table . '.' . $this->primary_key, $id)->update($this->table, $data);
	}

	public function delete($id)
	{
		$this->_scope_if_needed();
		return $this->db->where($this->table . '.' . $this->primary_key, $id)->delete($this->table);
	}

	public function code_exists($code_field, $code, $except_id = null)
	{
		$this->_scope_if_needed();
		$this->db->where($code_field, $code);
		if ($except_id)
		{
			$this->db->where($this->primary_key . ' !=', $except_id);
		}
		return $this->db->get($this->table)->num_rows() > 0;
	}

	/**
	 * Nomor dokumen berurutan per perusahaan, per jenis, per bulan.
	 * Format: KODE/JENIS/YYMM/0001, mis. MBI/SO/2612/0001.
	 *
	 * $field     : kolom nomor dokumen (mis. 'no_so')
	 * $jenis     : kode jenis dokumen (mis. 'SO')
	 * $tanggal   : tanggal dokumen (Y-m-d), default hari ini
	 * $company_id: default perusahaan aktif
	 */
	protected function generate_doc_no($field, $jenis, $tanggal = null, $company_id = null, $table = null, $company_col = 'company_id')
	{
		$table      = $table ?: $this->table;
		$company_id = $company_id ?: active_company_id();
		$tanggal    = $tanggal ?: date('Y-m-d');

		$company = $this->db->select('kode')->where('id', $company_id)->get('companies')->row();
		$kode    = $company ? $company->kode : 'XX';
		$prefix  = $kode . '/' . $jenis . '/' . date('ym', strtotime($tanggal)) . '/';

		$last = $this->db->select($field)
						  ->where($company_col, $company_id)
						  ->like($field, $prefix, 'after')
						  ->order_by($field, 'DESC')
						  ->limit(1)
						  ->get($table)
						  ->row();

		$next = $last ? ((int) substr($last->$field, strlen($prefix)) + 1) : 1;
		return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
	}
}
