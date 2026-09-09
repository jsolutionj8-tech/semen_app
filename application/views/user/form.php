<div class="page-header">
	<div>
		<h4><?= $user ? 'Edit User' : 'Tambah User' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3">
				<div class="col-md-6">
					<label class="form-label">Username</label>
					<input type="text" name="username" class="form-control" value="<?= html_escape($user->username ?? set_value('username')) ?>" required>
				</div>
				<div class="col-md-6">
					<label class="form-label">Nama Lengkap</label>
					<input type="text" name="full_name" class="form-control" value="<?= html_escape($user->full_name ?? set_value('full_name')) ?>" required>
				</div>
				<div class="col-md-6">
					<label class="form-label">Password <?= $user ? '<span class="text-muted small">(kosongkan jika tidak diganti)</span>' : '' ?></label>
					<input type="password" name="password" class="form-control" <?= $user ? '' : 'required' ?>>
				</div>
				<div class="col-md-6">
					<label class="form-label">Role</label>
					<?php $current_role = $user->role_id ?? set_value('role_id'); ?>
					<select name="role_id" class="form-select" required>
						<option value="">-- Pilih Role --</option>
						<?php foreach ($roles as $role): ?>
						<option value="<?= $role->id ?>" <?= (string) $current_role === (string) $role->id ? 'selected' : '' ?>><?= html_escape($role->name) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-6">
					<label class="form-label">Email</label>
					<input type="email" name="email" class="form-control" value="<?= html_escape($user->email ?? set_value('email')) ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label">No. HP</label>
					<input type="text" name="phone" class="form-control" value="<?= html_escape($user->phone ?? set_value('phone')) ?>">
				</div>
				<div class="col-12">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="status" id="status" <?= (!$user || $user->status === 'active') ? 'checked' : '' ?>>
						<label class="form-check-label" for="status">Aktif</label>
					</div>
				</div>
			</div>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('user') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
