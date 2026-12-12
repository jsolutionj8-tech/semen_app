<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Manual Book: bisa dibuka semua user yang sudah login, tanpa cek hak akses.
 * File HTML-nya berada di application/views (tidak bisa diakses langsung
 * dari web) karena screenshot di dalamnya memuat data asli.
 */
class Panduan extends Auth_Controller {

	public function index()
	{
		$file = APPPATH . 'views/panduan/manual_book.html';
		if (!is_file($file))
		{
			show_error('Manual Book belum dibuat. Jalankan tools/manual/build.js.', 404, 'Manual Book');
		}

		$this->output
			->set_content_type('text/html', 'utf-8')
			->set_header('Cache-Control: private, max-age=300')
			->set_output(file_get_contents($file));
	}
}
