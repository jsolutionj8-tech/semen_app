<div class="page-header">
	<div>
		<h4>Hak Akses &mdash; <?= html_escape($role->name) ?></h4>
		<div class="text-muted">Centang modul dan aksi yang boleh diakses role ini.</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<form method="post">
			<div class="table-responsive">
				<table class="table align-middle mb-0">
					<thead>
						<tr>
							<th>Modul</th>
							<th class="text-center">Lihat</th>
							<th class="text-center">Tambah</th>
							<th class="text-center">Ubah</th>
							<th class="text-center">Hapus</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($modules as $module): ?>
						<?php $current = isset($current_map[$module['key']]) ? $current_map[$module['key']] : null; ?>
						<tr>
							<td><?= html_escape($module['label']) ?></td>
							<td class="text-center">
								<input type="checkbox" class="form-check-input" name="perm[<?= $module['key'] ?>][view]" <?= ($current && $current->can_view) ? 'checked' : '' ?>>
							</td>
							<td class="text-center">
								<input type="checkbox" class="form-check-input" name="perm[<?= $module['key'] ?>][add]" <?= ($current && $current->can_add) ? 'checked' : '' ?>>
							</td>
							<td class="text-center">
								<input type="checkbox" class="form-check-input" name="perm[<?= $module['key'] ?>][edit]" <?= ($current && $current->can_edit) ? 'checked' : '' ?>>
							</td>
							<td class="text-center">
								<input type="checkbox" class="form-check-input" name="perm[<?= $module['key'] ?>][delete]" <?= ($current && $current->can_delete) ? 'checked' : '' ?>>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan Hak Akses</button>
				<a href="<?= site_url('role') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
