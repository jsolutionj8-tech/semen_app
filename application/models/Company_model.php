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

	/** Semua rekening bank milik satu perusahaan. */
	public function get_rekening($company_id)
	{
		return $this->db->where('company_id', $company_id)->order_by('id', 'ASC')->get('company_rekening')->result();
	}

	/** Rekening semua perusahaan, dikelompokkan per company_id. */
	public function get_rekening_per_company()
	{
		$hasil = array();
		foreach ($this->db->order_by('id', 'ASC')->get('company_rekening')->result() as $r)
		{
			$hasil[$r->company_id][] = $r;
		}
		return $hasil;
	}

	/**
	 * Simpan perusahaan ($id null = baru) beserta daftar rekeningnya.
	 * Rekening yang tidak ada lagi di daftar dihapus. $rekening null =
	 * daftar rekening tidak diubah.
	 */
	public function simpan($id, $data, $rekening)
	{
		$this->db->trans_start();

		if ($id)
		{
			$this->update($id, $data);
		}
		else
		{
			$id = $this->insert($data);
		}

		if ($rekening !== null)
		{
			$lama = array();
			foreach ($this->get_rekening($id) as $r)
			{
				$lama[(int) $r->id] = true;
			}
			foreach ($rekening as $r)
			{
				$rek_id = (int) $r['id'];
				unset($r['id']);
				if (isset($lama[$rek_id]))
				{
					$this->db->where('id', $rek_id)->update('company_rekening', $r);
					unset($lama[$rek_id]);
				}
				else
				{
					$r['company_id'] = $id;
					$this->db->insert('company_rekening', $r);
				}
			}
			if ($lama)
			{
				$this->db->where_in('id', array_keys($lama))->delete('company_rekening');
			}
		}

		$this->db->trans_complete();
		return $this->db->trans_status();
	}
}
