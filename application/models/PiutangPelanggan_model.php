<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class PiutangPelanggan_model extends MY_Model {

	protected $table    = 'piutang_pelanggan';
	protected $order_by  = 'jatuh_tempo';
	protected $order_dir = 'ASC';
	protected $company_scoped = true;

	public function get_all_with_relations($search = null, $status = null)
	{
		$this->db->select('piutang_pelanggan.*, pelanggan.nama AS pelanggan_nama, sales_orders.no_so')
				  ->from('piutang_pelanggan')
				  ->join('pelanggan', 'pelanggan.id = piutang_pelanggan.pelanggan_id')
				  ->join('sales_orders', 'sales_orders.id = piutang_pelanggan.so_id');
		$this->scope('piutang_pelanggan');

		if ($search)
		{
			$this->db->group_start()
					  ->like('piutang_pelanggan.no_piutang', $search)
					  ->or_like('pelanggan.nama', $search)
					  ->group_end();
		}

		if ($status)
		{
			$this->db->where('piutang_pelanggan.status', $status);
		}

		return $this->db->order_by('piutang_pelanggan.jatuh_tempo', 'ASC')->get()->result();
	}

	public function get_with_relations($id)
	{
		$this->db->select('piutang_pelanggan.*, pelanggan.nama AS pelanggan_nama, sales_orders.no_so')
				  ->from('piutang_pelanggan')
				  ->join('pelanggan', 'pelanggan.id = piutang_pelanggan.pelanggan_id')
				  ->join('sales_orders', 'sales_orders.id = piutang_pelanggan.so_id')
				  ->where('piutang_pelanggan.id', $id);
		$this->scope('piutang_pelanggan');

		return $this->db->get()->row();
	}

	public function get_by_so($so_id)
	{
		$this->scope();
		return $this->db->where('so_id', $so_id)->get($this->table)->row();
	}

	public function get_pembayaran($piutang_id)
	{
		return $this->db->where('piutang_id', $piutang_id)->order_by('tanggal', 'DESC')->get('pembayaran_piutang')->result();
	}

	public function total_belum_lunas()
	{
		$this->scope();
		$row = $this->db->select('SUM(jumlah - jumlah_dibayar) AS total', FALSE)
						  ->where_in('status', array('belum_lunas', 'lunas_sebagian'))
						  ->get($this->table)
						  ->row();
		return $row ? (float) $row->total : 0;
	}

	public function bayar($piutang_id, $jumlah, $tanggal, $keterangan, $created_by)
	{
		$piutang = $this->get($piutang_id);
		if (!$piutang)
		{
			return false;
		}

		$sisa = $piutang->jumlah - $piutang->jumlah_dibayar;
		if ($jumlah <= 0 || $jumlah > $sisa)
		{
			return false;
		}

		$this->db->trans_start();

		$this->db->insert('pembayaran_piutang', array(
			'piutang_id' => $piutang_id,
			'tanggal'    => $tanggal,
			'jumlah'     => $jumlah,
			'keterangan' => $keterangan,
			'created_by' => $created_by,
		));

		$this->load->model('Kas_model');
		$this->Kas_model->catat('masuk', 'pembayaran_piutang', $jumlah, $tanggal,
			'Pembayaran piutang ' . $piutang->no_piutang, $piutang->no_piutang, $created_by);

		$jumlah_dibayar_baru = $piutang->jumlah_dibayar + $jumlah;
		$status = 'belum_lunas';
		if ($jumlah_dibayar_baru >= $piutang->jumlah)
		{
			$status = 'lunas';
		}
		elseif ($jumlah_dibayar_baru > 0)
		{
			$status = 'lunas_sebagian';
		}

		$this->db->where('id', $piutang_id)->update($this->table, array(
			'jumlah_dibayar' => $jumlah_dibayar_baru,
			'status'         => $status,
		));

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	/**
	 * Kurangi nilai piutang akibat retur (mis. penjualan kredit yang
	 * sebagian barangnya dikembalikan). Status dihitung ulang.
	 */
	public function kurangi_karena_retur($piutang_id, $nilai_retur)
	{
		$piutang = $this->get($piutang_id);
		if (!$piutang)
		{
			return false;
		}

		$jumlah_baru = max($piutang->jumlah_dibayar, $piutang->jumlah - $nilai_retur);
		$status = $jumlah_baru <= $piutang->jumlah_dibayar ? 'lunas' : ($piutang->jumlah_dibayar > 0 ? 'lunas_sebagian' : 'belum_lunas');

		return $this->db->where('id', $piutang_id)->update($this->table, array(
			'jumlah' => $jumlah_baru,
			'status' => $status,
		));
	}
}
