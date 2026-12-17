<?php
	$segments      = explode('/', $active_uri);
	$first_segment = $segments[0];
?>
<aside class="sidebar" id="sidebar">
	<div class="sidebar-brand">
		<i class="bi bi-bricks"></i>
		<span>Material Management</span>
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
					<?php if ((!empty($child['public']) || has_permission($child['key'], 'view')) && (empty($child['super_admin']) || is_super_admin())): ?>
					<li class="nav-item">
						<a class="nav-link<?= $first_segment === $child['url'] ? ' active' : '' ?>" href="<?= site_url($child['url']) ?>"<?= !empty($child['new_tab']) ? ' target="_blank" rel="noopener"' : '' ?>>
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
		<?php
			$daftar_pt = user_companies();
			$bisa_ganti = count($daftar_pt) > 1;
			$inisial = strtoupper(implode('', array_map(function ($w) { return mb_substr($w, 0, 1); }, array_slice(preg_split('/\s+/', trim($current_user['full_name'])), 0, 2))));
		?>
		<div class="topbar-right">
			<div class="dropdown">
				<button class="topbar-chip company-chip<?= $bisa_ganti ? ' dropdown-toggle' : '' ?>" type="button"<?= $bisa_ganti ? ' data-bs-toggle="dropdown" aria-expanded="false"' : '' ?> title="<?= $bisa_ganti ? 'Ganti perusahaan' : 'Perusahaan aktif' ?>">
					<span class="chip-badge"><?= html_escape($current_user['company_kode']) ?></span>
					<span class="chip-text">
						<small>Perusahaan</small>
						<strong><?= html_escape($current_user['company_nama']) ?></strong>
					</span>
				</button>
				<?php if ($bisa_ganti): ?>
				<ul class="dropdown-menu dropdown-menu-end shadow-sm company-menu">
					<li><h6 class="dropdown-header">Ganti perusahaan</h6></li>
					<?php foreach ($daftar_pt as $pt): $aktif = (int) $pt['id'] === (int) $current_user['company_id']; ?>
					<li>
						<a class="dropdown-item d-flex align-items-center gap-2<?= $aktif ? ' active' : '' ?>" href="<?= site_url('login/masuk/' . (int) $pt['id']) ?>">
							<span class="chip-badge chip-badge-sm"><?= html_escape($pt['kode']) ?></span>
							<span class="flex-grow-1"><?= html_escape($pt['nama']) ?></span>
							<?php if ($aktif): ?><i class="bi bi-check2"></i><?php endif; ?>
						</a>
					</li>
					<?php endforeach; ?>
				</ul>
				<?php endif; ?>
			</div>

			<span class="topbar-divider" aria-hidden="true"></span>

			<div class="dropdown">
				<button class="topbar-chip user-chip dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
					<span class="user-avatar"><?= html_escape($inisial) ?></span>
					<span class="chip-text">
						<strong><?= html_escape($current_user['full_name']) ?></strong>
						<small>
							<?= html_escape($current_user['role_name']) ?>
							<?php if (!empty($current_user['is_super_admin'])): ?>&middot; <span class="text-warning-emphasis">Super Admin</span><?php endif; ?>
						</small>
					</span>
				</button>
				<ul class="dropdown-menu dropdown-menu-end shadow-sm">
					<li class="px-3 py-2 small text-muted">
						Masuk sebagai <strong class="text-body"><?= html_escape($current_user['username']) ?></strong><br>
						di <strong class="text-body"><?= html_escape($current_user['company_nama']) ?></strong>
					</li>
					<li><hr class="dropdown-divider"></li>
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
