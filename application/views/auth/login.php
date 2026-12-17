<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Login &mdash; Material Management</title>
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
			<p class="text-muted mb-4" style="margin-top:-.75rem;">Sistem Informasi Manajemen Distribusi Semen</p>

			<?php if (!empty($error)): ?>
			<div class="alert alert-danger py-2 small"><?= $error ?></div>
			<?php endif; ?>

			<form action="<?= site_url('login') ?>" method="post">
				<div class="mb-3">
					<label class="form-label">Username</label>
					<input type="text" name="username" class="form-control" value="<?= set_value('username') ?>" required autofocus>
				</div>
				<div class="mb-3">
					<label class="form-label">Password</label>
					<input type="password" name="password" class="form-control" required>
				</div>
				<button type="submit" class="btn btn-accent w-100">Masuk</button>
			</form>
		</div>
	</div>
</body>
</html>
