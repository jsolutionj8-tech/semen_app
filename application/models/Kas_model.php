<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Buku kas per perusahaan. Saldo berjalan (saldo_akhir) dihitung
 * terpisah untuk tiap perusahaan.
 */
class Kas_model extends MY_Model {

	protected $table          = 'kas';
	protected $order_by       = 'id';
	protected $order_dir      = 'DESC';
	protected $company_scoped = true;

	public function generate_no_kas($tanggal = null, $company_id = null)
	{
		return $this->generate_doc_no('no_kas', 'KAS', $tanggal, $company_id);
	}

	public function saldo_saat_ini($company_id = null)
	{
		$last = $this->db->select('saldo_akhir')
						  ->where('company_id', $company_id ?: active_company_id())
						  ->order_by('id', 'DESC')
						  ->limit(1)
						  ->get($this->table)
						  ->row();
		return $last ? (float) $last->saldo_akhir : 0;
	}

	/** ID transaksi kas paling akhir di perusahaan aktif. */
	public function id_terakhir()
	{
		$this->scope();
		$last = $this->db->select('id')->order_by('id', 'DESC')->limit(1)->get($this->table)->row();
		return $last ? (int) $last->id : 0;
	}

	public function get_all_filtered($search = null, $tipe = null, $dari = null, $sampai = null)
	{
		$this->scope();

		if ($search)
		{
			$this->db->group_start()
					  ->like('no_kas', $search)
					  ->or_like('keterangan', $search)
					  ->or_like('referensi', $search)
					  ->group_end();
		}
		if ($tipe)
		{
			$this->db->where('tipe', $tipe);
		}
		if ($dari)
		{
			$this->db->where('tanggal >=', $dari);
		}
		if ($sampai)
		{
			$this->db->where('tanggal <=', $sampai);
		}

		return $this->db->order_by('id', 'DESC')->get($this->table)->result();
	}

	public function total_masuk_keluar($dari = null, $sampai = null)
	{
		$this->scope();
		$this->db->select('tipe, SUM(jumlah) AS total', FALSE)->group_by('tipe');
		if ($dari) $this->db->where('tanggal >=', $dari);
		if ($sampai) $this->db->where('tanggal <=', $sampai);

		$rows = $this->db->get($this->table)->result();
		$out = array('masuk' => 0, 'keluar' => 0);
		foreach ($rows as $row)
		{
			$out[$row->tipe] = (float) $row->total;
		}
		return $out;
	}

	/**
	 * Catat satu transaksi kas dan perbarui saldo berjalan. Dipakai baik
	 * untuk input manual maupun dipanggil dari model lain (penjualan
	 * tunai, pembayaran piutang/hutang) agar seluruh pergerakan uang
	 * tercatat di satu buku kas yang sama.
	 *
	 * $company_id default = perusahaan aktif; diisi eksplisit bila
	 * mencatat kas di perusahaan lain (mis. pelunasan antar perusahaan).
	 */
	public function catat($tipe, $kategori, $jumlah, $tanggal, $keterangan = null, $referensi = null, $created_by = null, $company_id = null)
	{
		$company_id    = $company_id ?: active_company_id();
		$saldo_sebelum = $this->saldo_saat_ini($company_id);
		$saldo_baru    = $tipe === 'masuk' ? $saldo_sebelum + $jumlah : $saldo_sebelum - $jumlah;

		$this->db->insert($this->table, array(
			'company_id'  => $company_id,
			'no_kas'      => $this->generate_no_kas($tanggal, $company_id),
			'tanggal'     => $tanggal,
			'tipe'        => $tipe,
			'kategori'    => $kategori,
			'jumlah'      => $jumlah,
			'saldo_akhir' => $saldo_baru,
			'keterangan'  => $keterangan,
			'referensi'   => $referensi,
			'created_by'  => $created_by,
		));

		return $this->db->insert_id();
	}
}
