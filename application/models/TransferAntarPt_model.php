<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Transfer stok antar perusahaan.
 *
 * Dokumen dimiliki PT asal (company_asal_id): hanya PT asal yang bisa
 * membuat, mengubah, memproses, membatalkan, menghapus. PT tujuan bisa
 * melihat transfer yang masuk ke dirinya.
 */
class TransferAntarPt_model extends MY_Model {

	protected $table     = 'transfer_antar_pt';
	protected $order_by  = 'id';
	protected $order_dir = 'DESC';

	private function _select()
	{
		$this->db->select('transfer_antar_pt.*,
							ca.kode AS company_asal_kode, ca.nama AS company_asal_nama,
							ct.kode AS company_tujuan_kode, ct.nama AS company_tujuan_nama,
							ga.nama AS gudang_asal_nama, gt.nama AS gudang_tujuan_nama')
				  ->from('transfer_antar_pt')
				  ->join('companies ca', 'ca.id = transfer_antar_pt.company_asal_id')
				  ->join('companies ct', 'ct.id = transfer_antar_pt.company_tujuan_id')
				  ->join('gudang ga', 'ga.id = transfer_antar_pt.gudang_asal_id')
				  ->join('gudang gt', 'gt.id = transfer_antar_pt.gudang_tujuan_id');
	}

	/** Transfer keluar dari / masuk ke perusahaan aktif. $arah: keluar|masuk|null */
	public function get_all_with_relations($search = null, $status = null, $arah = null)
	{
		$cid = active_company_id();
		$this->_select();

		if ($arah === 'keluar')
		{
			$this->db->where('transfer_antar_pt.company_asal_id', $cid);
		}
		elseif ($arah === 'masuk')
		{
			// transfer masuk baru terlihat oleh PT tujuan setelah diproses
			$this->db->where('transfer_antar_pt.company_tujuan_id', $cid)
					  ->where('transfer_antar_pt.status', 'selesai');
		}
		else
		{
			$this->db->group_start()
					  ->where('transfer_antar_pt.company_asal_id', $cid)
					  ->or_group_start()
						  ->where('transfer_antar_pt.company_tujuan_id', $cid)
						  ->where('transfer_antar_pt.status', 'selesai')
					  ->group_end()
					  ->group_end();
		}

		if ($search)
		{
			$this->db->like('transfer_antar_pt.no_transfer', $search);
		}
		if ($status)
		{
			$this->db->where('transfer_antar_pt.status', $status);
		}

		return $this->db->order_by('transfer_antar_pt.id', 'DESC')->get()->result();
	}

	/** Detail transfer bila perusahaan aktif terlibat (asal, atau tujuan & sudah diproses). */
	public function get_with_relations($id)
	{
		$cid = active_company_id();
		$this->_select();

		return $this->db->where('transfer_antar_pt.id', $id)
						  ->group_start()
							  ->where('transfer_antar_pt.company_asal_id', $cid)
							  ->or_group_start()
								  ->where('transfer_antar_pt.company_tujuan_id', $cid)
								  ->where('transfer_antar_pt.status', 'selesai')
							  ->group_end()
						  ->group_end()
						  ->get()
						  ->row();
	}

	/** Transfer milik PT aktif (sebagai asal) -- dipakai untuk aksi ubah. */
	public function get_owned($id)
	{
		$this->_select();
		return $this->db->where('transfer_antar_pt.id', $id)
						  ->where('transfer_antar_pt.company_asal_id', active_company_id())
						  ->get()
						  ->row();
	}

	public function get_items($transfer_id)
	{
		return $this->db->select('transfer_antar_pt_items.*, produk.nama AS produk_nama, produk.satuan')
						  ->from('transfer_antar_pt_items')
						  ->join('produk', 'produk.id = transfer_antar_pt_items.produk_id')
						  ->where('transfer_id', $transfer_id)
						  ->get()
						  ->result();
	}

	public function total($transfer_id)
	{
		$row = $this->db->select('SUM(qty * harga) AS total', FALSE)
						  ->where('transfer_id', $transfer_id)
						  ->get('transfer_antar_pt_items')
						  ->row();
		return $row ? (float) $row->total : 0;
	}

	public function create_with_items($header, $items)
	{
		$this->db->trans_start();

		$header['company_asal_id'] = active_company_id();
		$header['no_transfer']     = $this->generate_doc_no('no_transfer', 'TRF', $header['tanggal'], null, null, 'company_asal_id');
		$this->db->insert($this->table, $header);
		$id = $this->db->insert_id();

		$this->_insert_items($id, $items);

		$this->db->trans_complete();
		return $this->db->trans_status() ? $id : false;
	}

	public function update_with_items($id, $header, $items)
	{
		$this->db->trans_start();

		unset($header['company_asal_id']);
		$this->db->where('id', $id)
				  ->where('company_asal_id', active_company_id())
				  ->where('status', 'draft')
				  ->update($this->table, $header);

		$this->db->where('transfer_id', $id)->delete('transfer_antar_pt_items');
		$this->_insert_items($id, $items);

		$this->db->trans_complete();
		return $this->db->trans_status();
	}

	private function _insert_items($id, $items)
	{
		foreach ($items as $item)
		{
			$this->db->insert('transfer_antar_pt_items', array(
				'transfer_id' => $id,
				'produk_id'   => $item['produk_id'],
				'qty'         => $item['qty'],
				'harga'       => $item['harga'],
			));
		}
	}

	public function set_status($id, $status)
	{
		return $this->db->where('id', $id)
						  ->where('company_asal_id', active_company_id())
						  ->update($this->table, array('status' => $status, 'updated_at' => date('Y-m-d H:i:s')));
	}

	public function hapus($id)
	{
		return $this->db->where('id', $id)
						  ->where('company_asal_id', active_company_id())
						  ->where('status', 'draft')
						  ->delete($this->table);
	}

	/** Daftar kekurangan stok PT asal di gudang asal (kosong = cukup). */
	public function cek_kecukupan_stok($transfer)
	{
		$this->load->model('Stok_model');
		$kurang = array();

		foreach ($this->get_items($transfer->id) as $item)
		{
			$tersedia = $this->Stok_model->qty($transfer->gudang_asal_id, $item->produk_id, $transfer->company_asal_id);
			if ($tersedia < $item->qty)
			{
				$kurang[] = array('produk_nama' => $item->produk_nama, 'qty' => $item->qty, 'tersedia' => $tersedia);
			}
		}
		return $kurang;
	}

	/**
	 * Proses transfer dalam satu transaksi: stok PT asal keluar, stok PT
	 * tujuan masuk (kartu stok di kedua PT), terbitkan tagihan antar PT
	 * (piutang PT asal = hutang PT tujuan), tandai selesai.
	 */
	public function proses($transfer)
	{
		$this->load->model('Stok_model');
		$items = $this->get_items($transfer->id);
		$total = 0;

		$this->db->trans_start();

		foreach ($items as $item)
		{
			$saldo_asal = $this->Stok_model->geser($transfer->gudang_asal_id, $item->produk_id, -$item->qty, $transfer->company_asal_id);
			$this->Stok_model->catat_kartu($transfer->gudang_asal_id, $item->produk_id, $transfer->tanggal, 'keluar', $item->qty,
				$saldo_asal, $transfer->no_transfer, 'Transfer ke ' . $transfer->company_tujuan_nama . ' (' . $transfer->gudang_tujuan_nama . ')',
				$transfer->company_asal_id);

			$saldo_tujuan = $this->Stok_model->geser($transfer->gudang_tujuan_id, $item->produk_id, $item->qty, $transfer->company_tujuan_id);
			$this->Stok_model->catat_kartu($transfer->gudang_tujuan_id, $item->produk_id, $transfer->tanggal, 'masuk', $item->qty,
				$saldo_tujuan, $transfer->no_transfer, 'Transfer dari ' . $transfer->company_asal_nama . ' (' . $transfer->gudang_asal_nama . ')',
				$transfer->company_tujuan_id);

			$total += $item->qty * $item->harga;
		}

		$this->db->insert('tagihan_antar_pt', array(
			'no_tagihan'        => $this->generate_doc_no('no_tagihan', 'TAG', $transfer->tanggal, $transfer->company_asal_id, 'tagihan_antar_pt', 'company_asal_id'),
			'transfer_id'       => $transfer->id,
			'company_asal_id'   => $transfer->company_asal_id,
			'company_tujuan_id' => $transfer->company_tujuan_id,
			'tanggal'           => $transfer->tanggal,
			'jatuh_tempo'       => date('Y-m-d', strtotime($transfer->tanggal . ' +' . (int) $transfer->jatuh_tempo_hari . ' days')),
			'jumlah'            => $total,
		));

		$this->db->where('id', $transfer->id)->update($this->table, array(
			'status'     => 'selesai',
			'updated_at' => date('Y-m-d H:i:s'),
		));

		$this->db->trans_complete();
		return $this->db->trans_status();
	}
}
