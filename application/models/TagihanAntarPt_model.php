<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Hutang / piutang antar perusahaan yang timbul dari transfer stok.
 * Satu baris tagihan dibaca dari dua sisi:
 *   - PT asal (company_asal_id)   -> PIUTANG
 *   - PT tujuan (company_tujuan_id) -> HUTANG
 */
class TagihanAntarPt_model extends MY_Model {

	protected $table     = 'tagihan_antar_pt';
	protected $order_by  = 'jatuh_tempo';
	protected $order_dir = 'ASC';

	private function _select()
	{
		$cid = (int) active_company_id();
		$this->db->select("tagihan_antar_pt.*, transfer_antar_pt.no_transfer,
							ca.kode AS company_asal_kode, ca.nama AS company_asal_nama,
							ct.kode AS company_tujuan_kode, ct.nama AS company_tujuan_nama,
							IF(tagihan_antar_pt.company_asal_id = {$cid}, 'piutang', 'hutang') AS jenis", FALSE)
				  ->from('tagihan_antar_pt')
				  ->join('transfer_antar_pt', 'transfer_antar_pt.id = tagihan_antar_pt.transfer_id')
				  ->join('companies ca', 'ca.id = tagihan_antar_pt.company_asal_id')
				  ->join('companies ct', 'ct.id = tagihan_antar_pt.company_tujuan_id');
	}

	private function _terlibat()
	{
		$cid = active_company_id();
		$this->db->group_start()
				  ->where('tagihan_antar_pt.company_asal_id', $cid)
				  ->or_where('tagihan_antar_pt.company_tujuan_id', $cid)
				  ->group_end();
	}

	/** $jenis: piutang|hutang|null (keduanya) */
	public function get_all_with_relations($search = null, $status = null, $jenis = null)
	{
		$this->_select();

		if ($jenis === 'piutang')
		{
			$this->db->where('tagihan_antar_pt.company_asal_id', active_company_id());
		}
		elseif ($jenis === 'hutang')
		{
			$this->db->where('tagihan_antar_pt.company_tujuan_id', active_company_id());
		}
		else
		{
			$this->_terlibat();
		}

		if ($search)
		{
			$this->db->group_start()
					  ->like('tagihan_antar_pt.no_tagihan', $search)
					  ->or_like('transfer_antar_pt.no_transfer', $search)
					  ->group_end();
		}
		if ($status)
		{
			$this->db->where('tagihan_antar_pt.status', $status);
		}

		return $this->db->order_by('tagihan_antar_pt.jatuh_tempo', 'ASC')->get()->result();
	}

	public function get_with_relations($id)
	{
		$this->_select();
		$this->db->where('tagihan_antar_pt.id', $id);
		$this->_terlibat();
		return $this->db->get()->row();
	}

	public function get_by_transfer($transfer_id)
	{
		$this->_select();
		$this->db->where('tagihan_antar_pt.transfer_id', $transfer_id);
		$this->_terlibat();
		return $this->db->get()->row();
	}

	public function get_pembayaran($tagihan_id)
	{
		return $this->db->where('tagihan_id', $tagihan_id)->order_by('tanggal', 'DESC')->get('pembayaran_tagihan_antar_pt')->result();
	}

	/**
	 * Total sisa belum lunas untuk perusahaan $company_id (default aktif).
	 * Return array('piutang' => x, 'hutang' => y).
	 */
	public function total_belum_lunas($company_id = null)
	{
		$cid = $company_id ?: active_company_id();
		$out = array('piutang' => 0, 'hutang' => 0);

		foreach (array('piutang' => 'company_asal_id', 'hutang' => 'company_tujuan_id') as $jenis => $col)
		{
			$row = $this->db->select('SUM(jumlah - jumlah_dibayar) AS total', FALSE)
							  ->where($col, $cid)
							  ->where_in('status', array('belum_lunas', 'lunas_sebagian'))
							  ->get($this->table)
							  ->row();
			$out[$jenis] = $row ? (float) $row->total : 0;
		}
		return $out;
	}

	/**
	 * Catat pelunasan: kas KELUAR di PT tujuan (yang berhutang) dan kas
	 * MASUK di PT asal (yang berpiutang), perbarui saldo & status tagihan.
	 * Boleh dicatat dari sisi PT mana pun yang terlibat.
	 */
	public function bayar($tagihan_id, $jumlah, $tanggal, $keterangan, $created_by)
	{
		$tagihan = $this->get_with_relations($tagihan_id);
		if (!$tagihan)
		{
			return false;
		}

		$sisa = $tagihan->jumlah - $tagihan->jumlah_dibayar;
		if ($jumlah <= 0 || $jumlah > $sisa)
		{
			return false;
		}

		$this->load->model('Kas_model');
		$this->db->trans_start();

		$this->db->insert('pembayaran_tagihan_antar_pt', array(
			'tagihan_id' => $tagihan_id,
			'tanggal'    => $tanggal,
			'jumlah'     => $jumlah,
			'keterangan' => $keterangan,
			'created_by' => $created_by,
		));

		$this->Kas_model->catat('keluar', 'pembayaran_hutang_antar_pt', $jumlah, $tanggal,
			'Pelunasan hutang ke ' . $tagihan->company_asal_nama . ' (' . $tagihan->no_tagihan . ')',
			$tagihan->no_tagihan, $created_by, $tagihan->company_tujuan_id);

		$this->Kas_model->catat('masuk', 'penerimaan_piutang_antar_pt', $jumlah, $tanggal,
			'Pelunasan piutang dari ' . $tagihan->company_tujuan_nama . ' (' . $tagihan->no_tagihan . ')',
			$tagihan->no_tagihan, $created_by, $tagihan->company_asal_id);

		$dibayar = $tagihan->jumlah_dibayar + $jumlah;
		$status  = $dibayar >= $tagihan->jumlah ? 'lunas' : ($dibayar > 0 ? 'lunas_sebagian' : 'belum_lunas');

		$this->db->where('id', $tagihan_id)->update($this->table, array(
			'jumlah_dibayar' => $dibayar,
			'status'         => $status,
		));

		$this->db->trans_complete();
		return $this->db->trans_status();
	}
}
