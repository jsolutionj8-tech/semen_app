<div class="page-header">
	<div>
		<h4>Manajemen User</h4>
		<div class="text-muted">Akun pengguna sistem beserta akses perusahaan & role di masing-masing perusahaan.</div>
	</div>
	<?php if (has_permission('user', 'add')): ?>
	<a href="<?= site_url('user/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Tambah User</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari username / nama / role..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Cari</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>Username</th>
						<th>Nama Lengkap</th>
						<th>Akses Perusahaan : Role</th>
						<th>Email</th>
						<th>Login Terakhir</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($users)): ?>
					<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data user.</td></tr>
				<?php else: foreach ($users as $row): ?>
					<tr>
						<td><?= html_escape($row->username) ?></td>
						<td><?= html_escape($row->full_name) ?></td>
						<td>
							<?php if ($row->is_super_admin): ?>
								<span class="badge bg-warning-subtle text-warning-emphasis">Super Admin &middot; semua perusahaan</span>
								<span class="badge bg-primary-subtle text-primary"><?= html_escape($row->role_name) ?></span>
							<?php elseif ($row->akses_perusahaan): ?>
								<?php foreach (explode(', ', $row->akses_perusahaan) as $akses): ?>
								<span class="badge bg-primary-subtle text-primary"><?= html_escape($akses) ?></span>
								<?php endforeach; ?>
							<?php else: ?>
								<span class="text-muted small fst-italic">belum ada akses</span>
							<?php endif; ?>
						</td>
						<td><?= html_escape($row->email) ?></td>
						<td><?= format_tanggal($row->last_login, true) ?></td>
						<td><?= status_badge($row->status) ?></td>
						<td class="text-end">
							<?php if (has_permission('user', 'edit')): ?>
							<a href="<?= site_url('user/edit/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
							<?php endif; ?>
							<?php if (has_permission('user', 'delete')): ?>
							<form action="<?= site_url('user/delete/' . $row->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus user ini?');">
								<button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
							</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
