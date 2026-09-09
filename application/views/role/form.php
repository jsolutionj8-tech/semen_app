<div class="page-header">
	<div>
		<h4><?= $role ? 'Edit Role' : 'Tambah Role' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3">
				<div class="col-md-6">
					<label class="form-label">Nama Role</label>
					<input type="text" name="name" class="form-control" value="<?= html_escape($role->name ?? set_value('name')) ?>" required>
				</div>
				<div class="col-12">
					<label class="form-label">Deskripsi</label>
					<textarea name="description" class="form-control" rows="2"><?= html_escape($role->description ?? set_value('description')) ?></textarea>
				</div>
			</div>
			<?php if (!$role): ?>
			<p class="text-muted small mt-2">Setelah role dibuat, atur hak akses modulnya melalui tombol "Hak Akses" pada daftar role.</p>
			<?php endif; ?>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('role') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
