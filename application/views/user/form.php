<?php
	$is_super_user = $user && !empty($user->is_super_admin);
	$super_checked = $this->input->post() ? (bool) $this->input->post('is_super_admin') : $is_super_user;
?>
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
					<label class="form-label">Email</label>
					<input type="email" name="email" class="form-control" value="<?= html_escape($user->email ?? set_value('email')) ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label">No. HP</label>
					<input type="text" name="phone" class="form-control" value="<?= html_escape($user->phone ?? set_value('phone')) ?>">
				</div>
				<div class="col-md-6 d-flex align-items-end">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="status" id="status" <?= (!$user || $user->status === 'active') ? 'checked' : '' ?>>
						<label class="form-check-label" for="status">Aktif</label>
					</div>
				</div>
			</div>

			<hr class="my-4">
			<h6 class="mb-1">Akses Perusahaan</h6>
			<p class="text-muted small">Centang perusahaan yang boleh diakses user ini, lalu pilih rolenya di masing-masing perusahaan.</p>

			<?php if ($can_super): ?>
			<div class="border rounded p-3 mb-3 bg-light">
				<div class="form-check form-switch mb-2">
					<input class="form-check-input" type="checkbox" name="is_super_admin" id="is_super_admin" value="1" <?= $super_checked ? 'checked' : '' ?>>
					<label class="form-check-label fw-semibold" for="is_super_admin">Super Admin</label>
				</div>
				<div class="small text-muted mb-2">Super admin otomatis dapat mengakses <strong>semua perusahaan</strong> dengan role di bawah, mengelola Master Perusahaan, dan melihat laporan konsolidasi.</div>
				<div id="super-role" class="row g-2" <?= $super_checked ? '' : 'style="display:none"' ?>>
					<div class="col-md-4">
						<select name="role_id" class="form-select form-select-sm">
							<?php foreach ($roles as $role): ?>
							<option value="<?= $role->id ?>" <?= ($user && (int) $user->role_id === (int) $role->id) ? 'selected' : '' ?>><?= html_escape($role->name) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
			</div>
			<?php elseif ($is_super_user): ?>
			<div class="alert alert-info small">User ini adalah Super Admin dan memiliki akses ke semua perusahaan.</div>
			<input type="hidden" name="role_id" value="<?= (int) $user->role_id ?>">
			<?php endif; ?>

			<div id="company-access" <?= $super_checked ? 'style="display:none"' : '' ?>>
				<div class="table-responsive">
					<table class="table table-sm align-middle mb-0" style="max-width:640px;">
						<thead>
							<tr>
								<th style="width:3rem;"></th>
								<th>Perusahaan</th>
								<th style="width:14rem;">Role</th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($companies as $c):
							$cid      = (int) $c->id;
							$editable = in_array($cid, $editable_ids, true);
							$post_akses = $this->input->post('akses');
							$post_roles = $this->input->post('company_role');
							$checked  = $this->input->post() ? !empty($post_akses[$cid]) : isset($company_roles[$cid]);
							$role_sel = $this->input->post() ? (isset($post_roles[$cid]) ? (int) $post_roles[$cid] : 0) : (isset($company_roles[$cid]) ? $company_roles[$cid] : 0);
							if (!$editable && !isset($company_roles[$cid])) continue; // admin biasa tidak perlu melihat PT lain yang tidak terkait
						?>
							<tr class="<?= $editable ? '' : 'text-muted' ?>">
								<td>
									<input class="form-check-input" type="checkbox" name="akses[<?= $cid ?>]" value="1" <?= $checked ? 'checked' : '' ?> <?= $editable ? '' : 'disabled' ?>>
								</td>
								<td>
									<span class="badge bg-secondary-subtle text-secondary me-1"><?= html_escape($c->kode) ?></span>
									<?= html_escape($c->nama) ?>
									<?php if ($c->status !== 'active'): ?><span class="badge bg-secondary ms-1">nonaktif</span><?php endif; ?>
									<?php if (!$editable): ?><span class="small fst-italic ms-1">(dikelola admin perusahaan tsb.)</span><?php endif; ?>
								</td>
								<td>
									<select name="company_role[<?= $cid ?>]" class="form-select form-select-sm" <?= $editable ? '' : 'disabled' ?>>
										<option value="">-- Pilih Role --</option>
										<?php foreach ($roles as $role): ?>
										<option value="<?= $role->id ?>" <?= $role_sel === (int) $role->id ? 'selected' : '' ?>><?= html_escape($role->name) ?></option>
										<?php endforeach; ?>
									</select>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>

			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('user') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>

<script>
(function () {
	var sw = document.getElementById('is_super_admin');
	if (!sw) return;
	sw.addEventListener('change', function () {
		document.getElementById('super-role').style.display = sw.checked ? '' : 'none';
		document.getElementById('company-access').style.display = sw.checked ? 'none' : '';
	});
	// pilih role otomatis mencentang perusahaannya
	document.querySelectorAll('select[name^="company_role"]').forEach(function (sel) {
		sel.addEventListener('change', function () {
			var cb = sel.closest('tr').querySelector('input[type=checkbox]');
			if (cb && sel.value) cb.checked = true;
		});
	});
})();
</script>
