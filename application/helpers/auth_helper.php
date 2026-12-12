<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('is_logged_in'))
{
	function is_logged_in()
	{
		$CI =& get_instance();
		return (bool) $CI->session->userdata('logged_in');
	}
}

if (!function_exists('current_user'))
{
	function current_user()
	{
		$CI =& get_instance();
		if (!is_logged_in())
		{
			return null;
		}

		return array(
			'id'        => $CI->session->userdata('user_id'),
			'username'  => $CI->session->userdata('username'),
			'full_name' => $CI->session->userdata('full_name'),
			'role_id'   => $CI->session->userdata('role_id'),
			'role_name' => $CI->session->userdata('role_name'),
			'role_slug' => $CI->session->userdata('role_slug'),
			'is_super_admin' => (bool) $CI->session->userdata('is_super_admin'),
			'company_id'     => $CI->session->userdata('company_id'),
			'company_kode'   => $CI->session->userdata('company_kode'),
			'company_nama'   => $CI->session->userdata('company_nama'),
		);
	}
}

if (!function_exists('has_permission'))
{
	/**
	 * $action salah satu dari: view, add, edit, delete
	 */
	function has_permission($module_key, $action = 'view')
	{
		$CI =& get_instance();
		$permissions = $CI->session->userdata('permissions');

		if (!is_array($permissions) || !isset($permissions[$module_key]))
		{
			return false;
		}

		$field = 'can_' . $action;
		return !empty($permissions[$module_key][$field]);
	}
}

if (!function_exists('can_view_menu_group'))
{
	/**
	 * Grup menu tampil bila minimal satu child-nya bisa dilihat.
	 */
	function can_view_menu_group($children)
	{
		foreach ($children as $child)
		{
			if (!empty($child['public']) || (isset($child['key']) && has_permission($child['key'], 'view')))
			{
				return true;
			}
		}
		return false;
	}
}

if (!function_exists('active_company_id'))
{
	/**
	 * ID perusahaan yang sedang aktif di sesi. 0 bila belum memilih
	 * perusahaan -- query yang di-scope dengan 0 tidak akan mengembalikan
	 * data apa pun, sehingga aman secara default.
	 */
	function active_company_id()
	{
		$CI =& get_instance();
		return (int) $CI->session->userdata('company_id');
	}
}

if (!function_exists('is_super_admin'))
{
	function is_super_admin()
	{
		$CI =& get_instance();
		return (bool) $CI->session->userdata('is_super_admin');
	}
}

if (!function_exists('user_companies'))
{
	/**
	 * Daftar perusahaan yang boleh diakses user login (array of
	 * array('id','kode','nama')), dipakai untuk dropdown ganti perusahaan.
	 */
	function user_companies()
	{
		$CI =& get_instance();
		$list = $CI->session->userdata('companies');
		return is_array($list) ? $list : array();
	}
}
