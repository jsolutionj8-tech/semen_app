<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Login extends CI_Controller {

	public function index()
	{
		if ($this->auth->check())
		{
			redirect($this->auth->has_company() ? 'dashboard' : 'login/pilih-perusahaan');
		}

		$error = null;

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('username', 'Username', 'required|trim');
			$this->form_validation->set_rules('password', 'Password', 'required');

			if ($this->form_validation->run())
			{
				if ($this->auth->attempt($this->input->post('username'), $this->input->post('password')))
				{
					redirect($this->auth->has_company() ? 'dashboard' : 'login/pilih-perusahaan');
				}
				$error = $this->auth->error;
			}
			else
			{
				$error = validation_errors();
			}
		}

		$this->load->view('auth/login', array('error' => $error));
	}

	/**
	 * Halaman pilih perusahaan setelah login (untuk user yang punya akses
	 * ke lebih dari satu perusahaan).
	 */
	public function pilih_perusahaan()
	{
		if (!$this->auth->check())
		{
			redirect('login');
		}

		$this->load->view('auth/pilih_perusahaan', array(
			'companies' => user_companies(),
			'user'      => current_user(),
		));
	}

	/**
	 * Aktifkan / ganti perusahaan. Dipakai dari halaman pilih perusahaan
	 * maupun dropdown di topbar.
	 */
	public function masuk($company_id = null)
	{
		if (!$this->auth->check())
		{
			redirect('login');
		}

		if (!$this->auth->select_company($company_id))
		{
			$this->session->set_flashdata('error', 'Anda tidak memiliki akses ke perusahaan tersebut.');
			redirect($this->auth->has_company() ? 'dashboard' : 'login/pilih-perusahaan');
		}

		$this->session->set_flashdata('success', 'Anda sekarang bekerja di <strong>' . html_escape($this->session->userdata('company_nama')) . '</strong>.');
		redirect('dashboard');
	}

	public function logout()
	{
		$this->auth->logout();
		redirect('login');
	}
}
