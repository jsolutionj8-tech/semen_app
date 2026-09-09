<div class="page-header">
	<div>
		<h4>Log Aktivitas</h4>
		<div class="text-muted">Riwayat aktivitas pengguna dalam sistem.</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari username / aktivitas..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Cari</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>Waktu</th>
						<th>Username</th>
						<th>Aktivitas</th>
						<th>IP Address</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($logs)): ?>
					<tr><td colspan="4" class="text-center text-muted py-4">Belum ada log aktivitas.</td></tr>
				<?php else: foreach ($logs as $row): ?>
					<tr>
						<td><?= format_tanggal($row->created_at, true) ?></td>
						<td><?= html_escape($row->username) ?></td>
						<td><?= html_escape($row->activity) ?></td>
						<td><?= html_escape($row->ip_address) ?></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>

		<?php if (!empty($pagination)): ?>
		<div class="mt-3"><?= $pagination ?></div>
		<?php endif; ?>
	</div>
</div>
