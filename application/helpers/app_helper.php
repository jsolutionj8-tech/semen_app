<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('format_rupiah'))
{
	function format_rupiah($number)
	{
		return 'Rp ' . number_format((float) $number, 0, ',', '.');
	}
}

if (!function_exists('format_tanggal'))
{
	function format_tanggal($datetime, $with_time = false)
	{
		if (empty($datetime) || $datetime === '0000-00-00 00:00:00')
		{
			return '-';
		}
		$ts = strtotime($datetime);
		return $with_time ? date('d/m/Y H:i', $ts) : date('d/m/Y', $ts);
	}
}

if (!function_exists('status_badge'))
{
	function status_badge($status)
	{
		if (strtolower($status) === 'active')
		{
			return '<span class="badge badge-status bg-success-subtle text-success">Aktif</span>';
		}
		return '<span class="badge badge-status bg-secondary-subtle text-secondary">Nonaktif</span>';
	}
}

if (!function_exists('po_status_badge'))
{
	function po_status_badge($status)
	{
		$map = array(
			'draft'              => array('Draft', 'secondary'),
			'dikirim'            => array('Dikirim', 'info'),
			'diterima_sebagian'  => array('Diterima Sebagian', 'warning'),
			'selesai'            => array('Selesai', 'success'),
			'batal'              => array('Batal', 'danger'),
		);
		$item = isset($map[$status]) ? $map[$status] : array($status, 'secondary');
		return '<span class="badge badge-status bg-' . $item[1] . '-subtle text-' . $item[1] . '">' . html_escape($item[0]) . '</span>';
	}
}

if (!function_exists('so_status_badge'))
{
	function so_status_badge($status)
	{
		$map = array(
			'draft'   => array('Draft', 'secondary'),
			'selesai' => array('Selesai', 'success'),
			'batal'   => array('Batal', 'danger'),
		);
		$item = isset($map[$status]) ? $map[$status] : array($status, 'secondary');
		return '<span class="badge badge-status bg-' . $item[1] . '-subtle text-' . $item[1] . '">' . html_escape($item[0]) . '</span>';
	}
}

if (!function_exists('kirim_status_badge'))
{
	/** Status pengiriman order dari total qty dipesan & total qty di surat jalan aktif. */
	function kirim_status_badge($total_qty, $total_kirim)
	{
		if ($total_kirim <= 0)             $item = array('Belum Dikirim', 'secondary');
		elseif ($total_kirim < $total_qty) $item = array('Dikirim Sebagian', 'warning');
		else                               $item = array('Terkirim Semua', 'success');
		return '<span class="badge badge-status bg-' . $item[1] . '-subtle text-' . $item[1] . '">' . $item[0] . '</span>';
	}
}

if (!function_exists('sj_status_badge'))
{
	function sj_status_badge($status)
	{
		return $status === 'batal'
			? '<span class="badge badge-status bg-danger-subtle text-danger">Batal</span>'
			: '<span class="badge badge-status bg-success-subtle text-success">Terkirim</span>';
	}
}

if (!function_exists('hutang_status_badge'))
{
	function hutang_status_badge($status)
	{
		$map = array(
			'belum_lunas'    => array('Belum Lunas', 'danger'),
			'lunas_sebagian' => array('Lunas Sebagian', 'warning'),
			'lunas'          => array('Lunas', 'success'),
		);
		$item = isset($map[$status]) ? $map[$status] : array($status, 'secondary');
		return '<span class="badge badge-status bg-' . $item[1] . '-subtle text-' . $item[1] . '">' . html_escape($item[0]) . '</span>';
	}
}

if (!function_exists('terbilang'))
{
	/** Angka ke kata-kata Bahasa Indonesia, mis. 20400000 -> "Dua puluh juta empat ratus ribu". */
	function terbilang($angka)
	{
		$angka = (int) round(abs((float) $angka));
		if ($angka === 0)
		{
			return 'Nol';
		}

		$hasil = trim(_terbilang_rekursif($angka));
		return ucfirst(preg_replace('/\s+/', ' ', $hasil));
	}

	function _terbilang_rekursif($n)
	{
		$kata = array('', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas');

		if ($n < 12)             return ' ' . $kata[$n];
		if ($n < 20)             return _terbilang_rekursif($n - 10) . ' belas';
		if ($n < 100)            return _terbilang_rekursif(intdiv($n, 10)) . ' puluh' . _terbilang_rekursif($n % 10);
		if ($n < 200)            return ' seratus' . _terbilang_rekursif($n - 100);
		if ($n < 1000)           return _terbilang_rekursif(intdiv($n, 100)) . ' ratus' . _terbilang_rekursif($n % 100);
		if ($n < 2000)           return ' seribu' . _terbilang_rekursif($n - 1000);
		if ($n < 1000000)        return _terbilang_rekursif(intdiv($n, 1000)) . ' ribu' . _terbilang_rekursif($n % 1000);
		if ($n < 1000000000)     return _terbilang_rekursif(intdiv($n, 1000000)) . ' juta' . _terbilang_rekursif($n % 1000000);
		if ($n < 1000000000000)  return _terbilang_rekursif(intdiv($n, 1000000000)) . ' milyar' . _terbilang_rekursif($n % 1000000000);
		return _terbilang_rekursif(intdiv($n, 1000000000000)) . ' triliun' . _terbilang_rekursif($n % 1000000000000);
	}
}
