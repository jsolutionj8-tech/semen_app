<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Login extends CI_Controller {

	public function index()
	{
		if ($this->auth->check())
		{
			redirect('dashboard');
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
					redirect('dashboard');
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

	public function logout()
	{
		$this->auth->logout();
		redirect('login');
	}
}
