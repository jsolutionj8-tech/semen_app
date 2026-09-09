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
