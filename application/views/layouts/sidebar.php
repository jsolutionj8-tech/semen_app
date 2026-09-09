<?php
	$segments      = explode('/', $active_uri);
	$first_segment = $segments[0];
?>
<aside class="sidebar" id="sidebar">
	<div class="sidebar-brand">
		<i class="bi bi-bricks"></i>
		<span>Semen App</span>
	</div>
	<nav class="sidebar-nav">
		<ul class="nav flex-column">
		<?php foreach ($menu as $item): ?>
			<?php if (isset($item['key'])): ?>
				<?php if (has_permission($item['key'], 'view')): ?>
				<li class="nav-item">
					<a class="nav-link<?= $first_segment === $item['url'] ? ' active' : '' ?>" href="<?= site_url($item['url']) ?>">
						<i class="bi <?= $item['icon'] ?>"></i> <span><?= $item['label'] ?></span>
					</a>
				</li>
				<?php endif; ?>
			<?php elseif (!empty($item['children']) && can_view_menu_group($item['children'])): ?>
				<li class="nav-group-title"><?= $item['label'] ?></li>
				<?php foreach ($item['children'] as $child): ?>
					<?php if (has_permission($child['key'], 'view')): ?>
					<li class="nav-item">
						<a class="nav-link<?= $first_segment === $child['url'] ? ' active' : '' ?>" href="<?= site_url($child['url']) ?>">
							<i class="bi <?= $child['icon'] ?>"></i> <span><?= $child['label'] ?></span>
						</a>
					</li>
					<?php endif; ?>
				<?php endforeach; ?>
			<?php endif; ?>
		<?php endforeach; ?>
		</ul>
	</nav>
</aside>
<div class="main-wrapper">
	<header class="topbar">
		<button id="sidebarToggle" class="btn btn-topbar" type="button" aria-label="Toggle sidebar">
			<i class="bi bi-list"></i>
		</button>
		<div class="topbar-right">
			<div class="dropdown">
				<button class="btn btn-topbar dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
					<i class="bi bi-person-circle"></i>
					<?= html_escape($current_user['full_name']) ?>
					<span class="badge bg-primary-subtle text-primary ms-1"><?= html_escape($current_user['role_name']) ?></span>
				</button>
				<ul class="dropdown-menu dropdown-menu-end">
					<li><a class="dropdown-item" href="<?= site_url('login/logout') ?>"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
				</ul>
			</div>
		</div>
	</header>
	<main class="content-area">
		<?php if ($this->session->flashdata('success')): ?>
		<div class="alert alert-success alert-dismissible fade show" role="alert">
			<?= $this->session->flashdata('success') ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
		</div>
		<?php endif; ?>
		<?php if ($this->session->flashdata('error')): ?>
		<div class="alert alert-danger alert-dismissible fade show" role="alert">
			<?= $this->session->flashdata('error') ?>
			<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
		</div>
		<?php endif; ?>
