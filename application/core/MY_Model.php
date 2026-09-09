<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base model dengan operasi CRUD generik yang dipakai oleh
 * model-model master data (produk, gudang, pelanggan, supplier, armada, dst).
 */
class MY_Model extends CI_Model {

	protected $table;
	protected $primary_key = 'id';
	protected $order_by    = 'id';
	protected $order_dir   = 'ASC';

	public function __construct()
	{
		parent::__construct();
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

		return $this->db->order_by($this->order_by, $this->order_dir)
						 ->get($this->table)
						 ->result();
	}

	public function get($id)
	{
		return $this->db->where($this->primary_key, $id)->get($this->table)->row();
	}

	public function get_by($field, $value)
	{
		return $this->db->where($field, $value)->get($this->table)->row();
	}

	public function count_all()
	{
		return (int) $this->db->count_all_results($this->table);
	}

	public function insert($data)
	{
		$this->db->insert($this->table, $data);
		return $this->db->insert_id();
	}

	public function update($id, $data)
	{
		return $this->db->where($this->primary_key, $id)->update($this->table, $data);
	}

	public function delete($id)
	{
		return $this->db->where($this->primary_key, $id)->delete($this->table);
	}

	public function code_exists($code_field, $code, $except_id = null)
	{
		$this->db->where($code_field, $code);
		if ($except_id)
		{
			$this->db->where($this->primary_key . ' !=', $except_id);
		}
		return $this->db->get($this->table)->num_rows() > 0;
	}
}
