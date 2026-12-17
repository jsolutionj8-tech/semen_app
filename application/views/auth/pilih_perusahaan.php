<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Pilih Perusahaan &mdash; Material Management</title>
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
	<link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>
	<div class="auth-page">
		<div class="auth-card">
			<div class="auth-brand">
				<i class="bi bi-bricks"></i>
				<span>Material Management</span>
			</div>
			<p class="text-muted mb-3" style="margin-top:-.75rem;">
				Halo, <strong><?= html_escape($user['full_name']) ?></strong>. Pilih perusahaan yang akan Anda kelola:
			</p>

			<?php if ($this->session->flashdata('error')): ?>
			<div class="alert alert-danger py-2 small"><?= $this->session->flashdata('error') ?></div>
			<?php endif; ?>

			<div class="list-group mb-3">
				<?php foreach ($companies as $c): ?>
				<a href="<?= site_url('login/masuk/' . (int) $c['id']) ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3">
					<span class="badge bg-dark-subtle text-dark" style="min-width:3.2rem;"><?= html_escape($c['kode']) ?></span>
					<span class="fw-semibold"><?= html_escape($c['nama']) ?></span>
					<i class="bi bi-chevron-right ms-auto text-muted"></i>
				</a>
				<?php endforeach; ?>
			</div>

			<a href="<?= site_url('login/logout') ?>" class="small text-muted"><i class="bi bi-box-arrow-left"></i> Logout</a>
		</div>
	</div>
</body>
</html>
