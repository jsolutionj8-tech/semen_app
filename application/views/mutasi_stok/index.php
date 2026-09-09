<div class="page-header">
	<div>
		<h4>Mutasi Stok</h4>
		<div class="text-muted">Transfer stok antar gudang.</div>
	</div>
	<?php if (has_permission('mutasi_stok', 'add')): ?>
	<a href="<?= site_url('mutasi-stok/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Buat Mutasi</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari no. mutasi..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-sm-3">
				<select name="status" class="form-select">
					<option value="">Semua Status</option>
					<?php foreach (array('draft','selesai','batal') as $s): ?>
					<option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Cari</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>No. Mutasi</th>
						<th>Tanggal</th>
						<th>Dari</th>
						<th>Ke</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($mutasi)): ?>
					<tr><td colspan="6" class="text-center text-muted py-4">Belum ada mutasi stok.</td></tr>
				<?php else: foreach ($mutasi as $row): ?>
					<tr>
						<td><?= html_escape($row->no_mutasi) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= html_escape($row->gudang_asal_nama) ?></td>
						<td><?= html_escape($row->gudang_tujuan_nama) ?></td>
						<td><?= so_status_badge($row->status) ?></td>
						<td class="text-end"><a href="<?= site_url('mutasi-stok/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
