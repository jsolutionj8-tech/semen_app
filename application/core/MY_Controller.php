<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base controller untuk semua halaman yang membutuhkan login.
 * Menyediakan pengecekan sesi, hak akses per modul, dan layout render.
 */
class Auth_Controller extends CI_Controller {

	protected $menu;
	protected $current_user;

	public function __construct()
	{
		parent::__construct();

		if (!$this->auth->check())
		{
			redirect('login');
		}

		// Semua halaman di dalam aplikasi bekerja dalam konteks satu
		// perusahaan aktif -- wajib pilih dulu.
		if (!$this->auth->has_company())
		{
			redirect('login/pilih-perusahaan');
		}

		$this->current_user = $this->auth->user();

		$this->config->load('menu');
		$this->menu = $this->config->item('menu');
	}

	/**
	 * Hentikan eksekusi dengan halaman 403 bila user tidak punya hak akses
	 * $action tertentu pada $module_key.
	 */
	protected function require_permission($module_key, $action = 'view')
	{
		if (!$this->auth->can($module_key, $action))
		{
			show_error('Anda tidak memiliki hak akses untuk melakukan aksi ini.', 403, 'Akses Ditolak');
		}
	}

	/**
	 * Render halaman di dalam layout utama (header + sidebar + footer).
	 */
	protected function render($view, $data = array())
	{
		$data['current_user'] = $this->current_user;
		$data['menu']         = $this->menu;
		$data['active_uri']   = uri_string();

		$this->load->view('layouts/header', $data);
		$this->load->view('layouts/sidebar', $data);
		$this->load->view($view, $data);
		$this->load->view('layouts/footer', $data);
	}
}
