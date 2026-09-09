<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('User_model');
		$this->load->model('Role_model');
	}

	public function index()
	{
		$this->require_permission('user', 'view');

		$keyword = $this->input->get('q');
		$data['users']   = $this->User_model->get_all_with_role($keyword);
		$data['keyword'] = $keyword;

		$this->render('user/index', $data);
	}

	public function add()
	{
		$this->require_permission('user', 'add');

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('username', 'Username', 'required|trim|alpha_dash');
			$this->form_validation->set_rules('full_name', 'Nama Lengkap', 'required|trim');
			$this->form_validation->set_rules('role_id', 'Role', 'required|integer');
			$this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
			$this->form_validation->set_rules('email', 'Email', 'valid_email');

			if ($this->form_validation->run())
			{
				if ($this->User_model->username_exists($this->input->post('username')))
				{
					$this->session->set_flashdata('error', 'Username sudah digunakan.');
					redirect('user/add');
				}

				$this->User_model->insert(array(
					'role_id'   => $this->input->post('role_id'),
					'username'  => $this->input->post('username'),
					'password'  => password_hash($this->input->post('password'), PASSWORD_BCRYPT),
					'full_name' => $this->input->post('full_name'),
					'email'     => $this->input->post('email'),
					'phone'     => $this->input->post('phone'),
					'status'    => $this->input->post('status') ? 'active' : 'inactive',
				));

				$this->auth->log('Menambah user: ' . $this->input->post('username'));
				$this->session->set_flashdata('success', 'User berhasil ditambahkan.');
				redirect('user');
			}
		}

		$data['user']  = null;
		$data['roles'] = $this->Role_model->get_all();
		$this->render('user/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('user', 'edit');

		$user = $this->User_model->get($id);
		if (!$user) show_404();

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('username', 'Username', 'required|trim|alpha_dash');
			$this->form_validation->set_rules('full_name', 'Nama Lengkap', 'required|trim');
			$this->form_validation->set_rules('role_id', 'Role', 'required|integer');
			$this->form_validation->set_rules('email', 'Email', 'valid_email');
			if ($this->input->post('password'))
			{
				$this->form_validation->set_rules('password', 'Password', 'min_length[6]');
			}

			if ($this->form_validation->run())
			{
				if ($this->User_model->username_exists($this->input->post('username'), $id))
				{
					$this->session->set_flashdata('error', 'Username sudah digunakan.');
					redirect('user/edit/' . $id);
				}

				$update = array(
					'role_id'    => $this->input->post('role_id'),
					'username'   => $this->input->post('username'),
					'full_name'  => $this->input->post('full_name'),
					'email'      => $this->input->post('email'),
					'phone'      => $this->input->post('phone'),
					'status'     => $this->input->post('status') ? 'active' : 'inactive',
					'updated_at' => date('Y-m-d H:i:s'),
				);

				if ($this->input->post('password'))
				{
					$update['password'] = password_hash($this->input->post('password'), PASSWORD_BCRYPT);
				}

				$this->User_model->update($id, $update);

				$this->auth->log('Mengubah user: ' . $this->input->post('username'));
				$this->session->set_flashdata('success', 'User berhasil diperbarui.');
				redirect('user');
			}
		}

		$data['user']  = $user;
		$data['roles'] = $this->Role_model->get_all();
		$this->render('user/form', $data);
	}

	public function delete($id)
	{
		$this->require_permission('user', 'delete');

		if ((int) $id === (int) $this->current_user['id'])
		{
			$this->session->set_flashdata('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
			redirect('user');
		}

		$user = $this->User_model->get($id);
		if (!$user) show_404();

		$this->User_model->delete($id);
		$this->auth->log('Menghapus user: ' . $user->username);
		$this->session->set_flashdata('success', 'User berhasil dihapus.');
		redirect('user');
	}
}
