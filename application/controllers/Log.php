<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Log extends Auth_Controller {

	public function __construct()
	{
		parent::__construct();
		$this->load->model('ActivityLog_model');
	}

	public function index()
	{
		$this->require_permission('log', 'view');

		$keyword     = $this->input->get('q');
		$per_page    = 20;
		$page        = (int) $this->input->get('page') ?: 1;
		$offset      = ($page - 1) * $per_page;

		$total = $this->ActivityLog_model->count_search($keyword);

		$this->load->library('pagination');
		$config['base_url']    = site_url('log');
		$config['total_rows']  = $total;
		$config['per_page']    = $per_page;
		$config['page_query_string'] = TRUE;
		$config['query_string_segment'] = 'page';
		$config['full_tag_open']  = '<ul class="pagination pagination-sm mb-0">';
		$config['full_tag_close'] = '</ul>';
		$config['first_link'] = false;
		$config['last_link']  = false;
		$config['num_links']  = 3;
		$config['attributes'] = array('class' => 'page-link');
		$config['cur_tag_open']   = '<li class="page-item active"><span class="page-link">';
		$config['cur_tag_close']  = '</span></li>';
		$config['next_tag_open']  = '<li class="page-item">';
		$config['next_tag_close'] = '</li>';
		$config['prev_tag_open']  = '<li class="page-item">';
		$config['prev_tag_close'] = '</li>';
		$config['num_tag_open']   = '<li class="page-item">';
		$config['num_tag_close']  = '</li>';
		$this->pagination->initialize($config);

		$data['logs']       = $this->ActivityLog_model->get_paginated($per_page, $offset, $keyword);
		$data['keyword']    = $keyword;
		$data['pagination'] = $this->pagination->create_links();

		$this->render('log/index', $data);
	}
}
