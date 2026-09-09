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
			if (isset($child['key']) && has_permission($child['key'], 'view'))
			{
				return true;
			}
		}
		return false;
	}
}
