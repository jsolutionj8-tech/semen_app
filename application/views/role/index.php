<div class="page-header">
	<div>
		<h4>Role &amp; Hak Akses</h4>
		<div class="text-muted">Kelola peran pengguna dan hak akses per modul.</div>
	</div>
	<?php if (has_permission('role', 'add')): ?>
	<a href="<?= site_url('role/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Tambah Role</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>Nama Role</th>
						<th>Deskripsi</th>
						<th class="text-center">Jumlah User</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($roles)): ?>
					<tr><td colspan="4" class="text-center text-muted py-4">Belum ada data role.</td></tr>
				<?php else: foreach ($roles as $row): ?>
					<tr>
						<td>
							<?= html_escape($row->name) ?>
							<?php if ($row->is_system): ?><span class="badge bg-secondary-subtle text-secondary ms-1">Bawaan</span><?php endif; ?>
						</td>
						<td><?= html_escape($row->description) ?></td>
						<td class="text-center"><?= (int) $row->user_count ?></td>
						<td class="text-end">
							<?php if (has_permission('role', 'edit')): ?>
							<a href="<?= site_url('role/permissions/' . $row->id) ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-shield-lock"></i> Hak Akses</a>
							<a href="<?= site_url('role/edit/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
							<?php endif; ?>
							<?php if (has_permission('role', 'delete') && !$row->is_system): ?>
							<form action="<?= site_url('role/delete/' . $row->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus role ini?');">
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
