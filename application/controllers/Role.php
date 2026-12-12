<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Role extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Role_model');
	}

	public function index()
	{
		$this->require_permission('role', 'view');

		$roles = $this->Role_model->get_all();
		foreach ($roles as $role)
		{
			$role->user_count = $this->Role_model->user_count($role->id);
		}
		$data['roles'] = $roles;

		$this->render('role/index', $data);
	}

	public function add()
	{
		$this->require_permission('role', 'add');

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('name', 'Nama Role', 'required|trim');

			if ($this->form_validation->run())
			{
				$slug = url_title($this->input->post('name'), '-', true);

				if ($this->Role_model->slug_exists($slug))
				{
					$this->session->set_flashdata('error', 'Role dengan nama tersebut sudah ada.');
					redirect('role/add');
				}

				$this->Role_model->insert(array(
					'name'        => $this->input->post('name'),
					'slug'        => $slug,
					'description' => $this->input->post('description'),
					'is_system'   => 0,
				));

				$this->auth->log('Menambah role: ' . $this->input->post('name'));
				$this->session->set_flashdata('success', 'Role berhasil ditambahkan. Atur hak akses modul melalui menu Hak Akses.');
				redirect('role');
			}
		}

		$data['role'] = null;
		$this->render('role/form', $data);
	}

	public function edit($id)
	{
		$this->require_permission('role', 'edit');

		$role = $this->Role_model->get($id);
		if (!$role) show_404();

		if ($this->input->method() === 'post')
		{
			$this->form_validation->set_rules('name', 'Nama Role', 'required|trim');

			if ($this->form_validation->run())
			{
				$this->Role_model->update($id, array(
					'name'        => $this->input->post('name'),
					'description' => $this->input->post('description'),
				));

				$this->auth->log('Mengubah role: ' . $this->input->post('name'));
				$this->session->set_flashdata('success', 'Role berhasil diperbarui.');
				redirect('role');
			}
		}

		$data['role'] = $role;
		$this->render('role/form', $data);
	}

	public function delete($id)
	{
		$this->require_permission('role', 'delete');

		$role = $this->Role_model->get($id);
		if (!$role) show_404();

		if ($role->is_system)
		{
			$this->session->set_flashdata('error', 'Role bawaan sistem tidak dapat dihapus.');
			redirect('role');
		}

		if ($this->Role_model->user_count($id) > 0)
		{
			$this->session->set_flashdata('error', 'Role masih digunakan oleh user aktif, tidak dapat dihapus.');
			redirect('role');
		}

		$this->Role_model->delete($id);
		$this->auth->log('Menghapus role: ' . $role->name);
		$this->session->set_flashdata('success', 'Role berhasil dihapus.');
		redirect('role');
	}

	public function permissions($id)
	{
		$this->require_permission('role', 'edit');

		$role = $this->Role_model->get($id);
		if (!$role) show_404();

		if ($this->input->method() === 'post')
		{
			$posted = (array) $this->input->post('perm');
			$permissions = array();

			foreach ($this->_module_list() as $module)
			{
				$key = $module['key'];
				$permissions[$key] = array(
					'view'   => isset($posted[$key]['view']),
					'add'    => isset($posted[$key]['add']),
					'edit'   => isset($posted[$key]['edit']),
					'delete' => isset($posted[$key]['delete']),
				);
			}

			$this->Role_model->save_permissions($id, $permissions);

			if ((int) $this->current_user['role_id'] === (int) $id)
			{
				$this->auth->refresh_permissions();
			}

			$this->auth->log('Mengubah hak akses role: ' . $role->name);
			$this->session->set_flashdata('success', 'Hak akses berhasil disimpan.');
			redirect('role');
		}

		$data['role']        = $role;
		$data['modules']     = $this->_module_list();
		$data['current_map'] = $this->Role_model->get_permissions_map($id);

		$this->render('role/permissions', $data);
	}

	private function _module_list()
	{
		$this->config->load('menu');
		$menu = $this->config->item('menu');

		$modules = array();
		foreach ($menu as $item)
		{
			if (isset($item['key']))
			{
				$modules[] = array('key' => $item['key'], 'label' => $item['label']);
			}
			elseif (!empty($item['children']))
			{
				foreach ($item['children'] as $child)
				{
					if (!empty($child['public'])) continue;
					$modules[] = array('key' => $child['key'], 'label' => $item['label'] . ' - ' . $child['label']);
				}
			}
		}
		return $modules;
	}
}
