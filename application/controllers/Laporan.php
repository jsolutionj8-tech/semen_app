<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Laporan extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Laporan_model');
		$this->load->model('Pelanggan_model');
		$this->load->model('Supplier_model');
		$this->load->model('Produk_model');
		$this->load->model('Gudang_model');
		$this->load->model('Company_model');
		$this->_init_scope();
	}

	/** Cakupan perusahaan laporan aktif (lihat _init_scope()). */
	protected $scope = array();

	/**
	 * Tentukan perusahaan yang dicakup laporan dari parameter ?pt=
	 *   (kosong) -> perusahaan aktif
	 *   all      -> konsolidasi semua perusahaan aktif   (super admin)
	 *   {id}     -> satu perusahaan tertentu             (super admin)
	 * User biasa selalu terkunci ke perusahaan aktif.
	 */
	private function _init_scope()
	{
		$pt  = (string) $this->input->get('pt');
		$ids = array(active_company_id());

		if (is_super_admin())
		{
			if ($pt === 'all')
			{
				$ids = array_map(function ($c) { return (int) $c->id; }, $this->Company_model->get_active());
			}
			elseif (ctype_digit($pt) && $this->Company_model->get($pt))
			{
				$ids = array((int) $pt);
			}
			else
			{
				$pt = '';
			}
		}
		else
		{
			$pt = '';
		}

		$this->Laporan_model->set_companies($ids);
		$companies = $this->Laporan_model->companies_in_scope();

		if (count($ids) > 1)
		{
			$label = 'Konsolidasi ' . implode(', ', array_map(function ($c) { return $c->nama; }, $companies));
		}
		else
		{
			$label = $companies ? ($companies[0]->nama_lengkap ?: $companies[0]->nama) : '';
		}

		$this->scope = array(
			'pt'             => $pt,
			'pt_list'        => is_super_admin() ? $this->Company_model->get_active() : array(),
			'scope_label'    => $label,
			'is_konsolidasi' => count($ids) > 1,
			'scope_companies'=> $companies,
		);
	}

	protected function render($view, $data = array())
	{
		parent::render($view, array_merge($this->scope, $data));
	}

	/** Rentang tanggal default: awal bulan berjalan s.d. hari ini. */
	private function _filter_tanggal()
	{
		return array(
			$this->input->get('dari') ?: date('Y-m-01'),
			$this->input->get('sampai') ?: date('Y-m-d'),
		);
	}

	public function penjualan()
	{
		$this->require_permission('laporan_penjualan', 'view');

		list($dari, $sampai) = $this->_filter_tanggal();
		$pelanggan_id = $this->input->get('pelanggan_id');
		$produk_id    = $this->input->get('produk_id');
		$tipe         = $this->_tipe_ppn();

		$detail = $this->Laporan_model->penjualan($dari, $sampai, $pelanggan_id, $produk_id);

		$total_qty = 0;
		$total_omzet = 0;
		$total_ppn = 0;
		foreach ($detail as $row)
		{
			$total_qty   += (float) $row->qty;
			$total_omzet += (float) $row->subtotal;
			$total_ppn   += (float) $row->ppn;
		}

		$data = array(
			'dari'          => $dari,
			'sampai'        => $sampai,
			'pelanggan_id'  => $pelanggan_id,
			'produk_id'     => $produk_id,
			'pelanggan_list'=> $this->Pelanggan_model->get_all(),
			'produk_list'   => $this->Produk_model->get_all(),
			'detail'        => $detail,
			'per_pelanggan' => $this->Laporan_model->penjualan_per_pelanggan($dari, $sampai, $produk_id, $pelanggan_id),
			'per_produk'    => $this->Laporan_model->penjualan_per_produk($dari, $sampai, $pelanggan_id, $produk_id),
			'per_company'   => $this->Laporan_model->penjualan_per_company($dari, $sampai, $pelanggan_id, $produk_id),
			'tren'          => $this->Laporan_model->tren_penjualan($dari, $sampai),
			'total_qty'     => $total_qty,
			'total_omzet'   => $total_omzet,
			'total_ppn'     => $total_ppn,
			'tipe'          => $tipe,
		);

		$this->render('laporan/penjualan', $data);
	}

	/** Tipe laporan penjualan dari ?tipe= (ppn / non_ppn / kosong = semua). */
	private function _tipe_ppn()
	{
		$tipe = (string) $this->input->get('tipe');
		$tipe = in_array($tipe, array('ppn', 'non_ppn'), true) ? $tipe : '';
		$this->Laporan_model->set_tipe_ppn($tipe);
		return $tipe;
	}

	public function pembelian()
	{
		$this->require_permission('laporan_pembelian', 'view');

		list($dari, $sampai) = $this->_filter_tanggal();
		$supplier_id = $this->input->get('supplier_id');
		$produk_id   = $this->input->get('produk_id');

		$detail = $this->Laporan_model->pembelian($dari, $sampai, $supplier_id, $produk_id);

		$total_qty = 0;
		$total_nilai = 0;
		foreach ($detail as $row)
		{
			$total_qty   += (float) $row->qty_diterima;
			$total_nilai += (float) $row->subtotal;
		}

		$data = array(
			'dari'          => $dari,
			'sampai'        => $sampai,
			'supplier_id'   => $supplier_id,
			'produk_id'     => $produk_id,
			'supplier_list' => $this->Supplier_model->get_all(),
			'produk_list'   => $this->Produk_model->get_all(),
			'detail'        => $detail,
			'per_supplier'  => $this->Laporan_model->pembelian_per_supplier($dari, $sampai, $produk_id, $supplier_id),
			'per_produk'    => $this->Laporan_model->pembelian_per_produk($dari, $sampai, $supplier_id, $produk_id),
			'per_company'   => $this->Laporan_model->pembelian_per_company($dari, $sampai, $supplier_id, $produk_id),
			'tren'          => $this->Laporan_model->tren_pembelian($dari, $sampai),
			'total_qty'     => $total_qty,
			'total_nilai'   => $total_nilai,
		);

		$this->render('laporan/pembelian', $data);
	}

	public function stok()
	{
		$this->require_permission('laporan_stok', 'view');

		list($dari, $sampai) = $this->_filter_tanggal();
		$gudang_id = $this->input->get('gudang_id');
		$produk_id = $this->input->get('produk_id');

		$data = array(
			'dari'        => $dari,
			'sampai'      => $sampai,
			'gudang_id'   => $gudang_id,
			'produk_id'   => $produk_id,
			'gudang_list' => $this->Gudang_model->get_all(),
			'produk_list' => $this->Produk_model->get_all(),
			'ringkasan'   => $this->Laporan_model->stok_mutasi($dari, $sampai, $gudang_id),
			'detail'      => $this->Laporan_model->kartu_stok_detail($dari, $sampai, $gudang_id, $produk_id),
		);

		$this->render('laporan/stok', $data);
	}

	public function laba_rugi()
	{
		$this->require_permission('laporan_laba_rugi', 'view');

		list($dari, $sampai) = $this->_filter_tanggal();

		$data = array(
			'dari'   => $dari,
			'sampai' => $sampai,
			'lr'     => $this->Laporan_model->laba_rugi($dari, $sampai),
			'lr_pt'  => $this->scope['is_konsolidasi'] ? $this->Laporan_model->laba_rugi_per_company($dari, $sampai) : null,
		);

		$this->render('laporan/laba_rugi', $data);
	}

	/**
	 * Export laporan aktif ke Excel. $jenis: penjualan|pembelian|stok|laba_rugi.
	 * Filter (tanggal, pelanggan/supplier/gudang/produk) diambil dari query
	 * string yang sama seperti halaman laporannya.
	 */
	public function export_excel($jenis)
	{
		list($judul, $subtitle, $headers, $rows, $summary) = $this->_data_export($jenis);
		$this->load->library('Report_exporter');
		$this->auth->log('Export Excel laporan ' . $jenis);
		$this->report_exporter->excel('laporan_' . $jenis . '_' . date('Ymd'), $judul, $subtitle, $headers, $rows, $summary);
	}

	/** Export laporan aktif ke PDF. Lihat catatan export_excel(). */
	public function export_pdf($jenis)
	{
		list($judul, $subtitle, $headers, $rows, $summary) = $this->_data_export($jenis);
		$this->load->library('Report_exporter');
		$this->auth->log('Export PDF laporan ' . $jenis);
		$this->report_exporter->pdf('laporan_' . $jenis . '_' . date('Ymd'), $judul, $subtitle, $headers, $rows, $summary);
	}

	/**
	 * Siapkan judul, subjudul, header kolom, baris, dan ringkasan untuk
	 * satu jenis laporan -- dipakai bersama oleh export_excel() & export_pdf().
	 */
	private function _data_export($jenis)
	{
		list($dari, $sampai) = $this->_filter_tanggal();
		$periode = $this->scope['scope_label'] . ' — Periode ' . format_tanggal($dari) . ' s.d. ' . format_tanggal($sampai);
		$multi   = $this->scope['is_konsolidasi'];

		switch ($jenis)
		{
			case 'penjualan':
				$this->require_permission('laporan_penjualan', 'view');
				$pelanggan_id = $this->input->get('pelanggan_id');
				$produk_id    = $this->input->get('produk_id');
				$tipe         = $this->_tipe_ppn();
				$detail = $this->Laporan_model->penjualan($dari, $sampai, $pelanggan_id, $produk_id);

				$headers = array('No. SO', 'Tanggal', 'Pelanggan', 'Produk', 'Jenis Bayar', 'Qty', 'Satuan', 'Harga Jual', 'Diskon', 'Subtotal (DPP)', 'PPN %', 'PPN', 'Total + PPN');
				if ($multi) array_unshift($headers, 'PT');
				$rows = array();
				$total_omzet = 0;
				$total_ppn = 0;
				foreach ($detail as $r)
				{
					$row = array($r->no_so, format_tanggal($r->tanggal), $r->pelanggan_nama, $r->produk_nama, ucfirst($r->jenis_bayar), (float) $r->qty, $r->satuan, (float) $r->harga_jual, (float) $r->diskon, (float) $r->subtotal, (float) $r->ppn_persen, (float) $r->ppn, (float) $r->subtotal + (float) $r->ppn);
					if ($multi) array_unshift($row, $r->company_kode);
					$rows[] = $row;
					$total_omzet += (float) $r->subtotal;
					$total_ppn   += (float) $r->ppn;
				}
				$judul = array('' => 'Laporan Penjualan', 'ppn' => 'Laporan Penjualan PPN', 'non_ppn' => 'Laporan Penjualan Non PPN');
				return array($judul[$tipe], $periode, $headers, $rows, array(
					'Total Omzet (DPP)' => format_rupiah($total_omzet),
					'Total PPN'         => format_rupiah($total_ppn),
					'Total + PPN'       => format_rupiah($total_omzet + $total_ppn),
				));

			case 'pembelian':
				$this->require_permission('laporan_pembelian', 'view');
				$supplier_id = $this->input->get('supplier_id');
				$produk_id   = $this->input->get('produk_id');
				$detail = $this->Laporan_model->pembelian($dari, $sampai, $supplier_id, $produk_id);

				$headers = array('No. Penerimaan', 'Tanggal', 'No. PO', 'Supplier', 'Produk', 'Qty Diterima', 'Satuan', 'Harga Beli', 'Subtotal');
				if ($multi) array_unshift($headers, 'PT');
				$rows = array();
				$total_nilai = 0;
				foreach ($detail as $r)
				{
					$row = array($r->no_penerimaan, format_tanggal($r->tanggal), $r->no_po, $r->supplier_nama, $r->produk_nama, (float) $r->qty_diterima, $r->satuan, (float) $r->harga_beli, (float) $r->subtotal);
					if ($multi) array_unshift($row, $r->company_kode);
					$rows[] = $row;
					$total_nilai += (float) $r->subtotal;
				}
				return array('Laporan Pembelian', $periode, $headers, $rows, array('Total Nilai Pembelian' => format_rupiah($total_nilai)));

			case 'stok':
				$this->require_permission('laporan_stok', 'view');
				$gudang_id = $this->input->get('gudang_id');
				$produk_id = $this->input->get('produk_id');
				$detail = $this->Laporan_model->kartu_stok_detail($dari, $sampai, $gudang_id, $produk_id);

				$headers = array('Tanggal', 'Gudang', 'Produk', 'Tipe', 'Qty', 'Satuan', 'Saldo Akhir', 'Referensi');
				if ($multi) array_unshift($headers, 'PT');
				$rows = array();
				foreach ($detail as $r)
				{
					$row = array(format_tanggal($r->tanggal, true), $r->gudang_nama, $r->produk_nama, ucfirst($r->tipe), (float) $r->qty, $r->satuan, (float) $r->saldo_akhir, $r->referensi);
					if ($multi) array_unshift($row, $r->company_kode);
					$rows[] = $row;
				}
				return array('Laporan Stok & Mutasi', $periode, $headers, $rows, array());

			case 'laba_rugi':
				$this->require_permission('laporan_laba_rugi', 'view');
				$komponen = array(
					'pendapatan'         => array('Pendapatan Kotor', false),
					'penjualan_antar_pt' => array('Penjualan Antar PT', false),
					'retur'              => array('Retur Penjualan', true),
					'pendapatan_bersih'  => array('Pendapatan Bersih', false),
					'hpp'                => array('Harga Pokok Penjualan (HPP)', true),
					'laba_kotor'         => array('Laba Kotor', false),
					'biaya_operasional'  => array('Biaya Operasional', true),
					'laba_bersih'        => array('Laba Bersih', false),
				);
				$fmt = function ($nilai, $kurang) {
					return $kurang ? '(' . format_rupiah($nilai) . ')' : format_rupiah($nilai);
				};

				if ($multi)
				{
					$lr_pt   = $this->Laporan_model->laba_rugi_per_company($dari, $sampai);
					$headers = array('Komponen');
					foreach ($lr_pt['per_company'] as $kode => $pt) $headers[] = $kode;
					$headers[] = 'Konsolidasi';

					$rows = array();
					foreach ($komponen as $key => $k)
					{
						$row = array($k[0]);
						foreach ($lr_pt['per_company'] as $pt) $row[] = $fmt($pt['lr'][$key], $k[1]);
						$row[] = $fmt($lr_pt['konsolidasi'][$key], $k[1]);
						$rows[] = $row;
					}
					return array('Laporan Laba Rugi', $periode, $headers, $rows,
						array('Catatan' => 'Kolom konsolidasi mengeliminasi transfer antar PT dalam cakupan.'));
				}

				$lr = $this->Laporan_model->laba_rugi($dari, $sampai);
				$headers = array('Komponen', 'Nilai');
				$rows = array();
				foreach ($komponen as $key => $k)
				{
					$rows[] = array($k[0], $fmt($lr[$key], $k[1]));
				}
				return array('Laporan Laba Rugi', $periode, $headers, $rows, array());

			default:
				show_404();
		}
	}
}
