<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class HutangSupplier_model extends MY_Model {

	protected $table    = 'hutang_supplier';
	protected $order_by  = 'jatuh_tempo';
	protected $order_dir = 'ASC';
	protected $company_scoped = true;

	public function get_all_with_relations($search = null, $status = null)
	{
		$this->db->select('hutang_supplier.*, supplier.nama AS supplier_nama, penerimaan_barang.no_penerimaan')
				  ->from('hutang_supplier')
				  ->join('supplier', 'supplier.id = hutang_supplier.supplier_id')
				  ->join('penerimaan_barang', 'penerimaan_barang.id = hutang_supplier.penerimaan_id');
		$this->scope('hutang_supplier');

		if ($search)
		{
			$this->db->group_start()
					  ->like('hutang_supplier.no_hutang', $search)
					  ->or_like('supplier.nama', $search)
					  ->group_end();
		}

		if ($status)
		{
			$this->db->where('hutang_supplier.status', $status);
		}

		return $this->db->order_by('hutang_supplier.jatuh_tempo', 'ASC')->get()->result();
	}

	public function get_with_relations($id)
	{
		$this->db->select('hutang_supplier.*, supplier.nama AS supplier_nama, penerimaan_barang.no_penerimaan')
				  ->from('hutang_supplier')
				  ->join('supplier', 'supplier.id = hutang_supplier.supplier_id')
				  ->join('penerimaan_barang', 'penerimaan_barang.id = hutang_supplier.penerimaan_id')
				  ->where('hutang_supplier.id', $id);
		$this->scope('hutang_supplier');

		return $this->db->get()->row();
	}

	public function get_pembayaran($hutang_id)
	{
		return $this->db->where('hutang_id', $hutang_id)->order_by('tanggal', 'DESC')->get('pembayaran_hutang')->result();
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

	/**
	 * Catat pembayaran hutang dan perbarui status/saldo dalam satu transaksi.
	 */
	public function bayar($hutang_id, $jumlah, $tanggal, $keterangan, $created_by)
	{
		$hutang = $this->get($hutang_id);
		if (!$hutang)
		{
			return false;
		}

		$sisa = $hutang->jumlah - $hutang->jumlah_dibayar;
		if ($jumlah <= 0 || $jumlah > $sisa)
		{
			return false;
		}

		$this->db->trans_start();

		$this->db->insert('pembayaran_hutang', array(
			'hutang_id'  => $hutang_id,
			'tanggal'    => $tanggal,
			'jumlah'     => $jumlah,
			'keterangan' => $keterangan,
			'created_by' => $created_by,
		));

		$this->load->model('Kas_model');
		$this->Kas_model->catat('keluar', 'pembayaran_hutang', $jumlah, $tanggal,
			'Pembayaran hutang ' . $hutang->no_hutang, $hutang->no_hutang, $created_by);

		$jumlah_dibayar_baru = $hutang->jumlah_dibayar + $jumlah;
		$status = 'belum_lunas';
		if ($jumlah_dibayar_baru >= $hutang->jumlah)
		{
			$status = 'lunas';
		}
		elseif ($jumlah_dibayar_baru > 0)
		{
			$status = 'lunas_sebagian';
		}

		$this->db->where('id', $hutang_id)->update($this->table, array(
			'jumlah_dibayar' => $jumlah_dibayar_baru,
			'status'         => $status,
		));

		$this->db->trans_complete();
		return $this->db->trans_status();
	}
}
