<div class="page-header">
	<div>
		<h4>Stok Opname</h4>
		<div class="text-muted">Riwayat penyesuaian stok fisik.</div>
	</div>
	<?php if (has_permission('stok_opname', 'add')): ?>
	<a href="<?= site_url('stok-opname/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Buat Opname</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari no. opname..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Cari</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>No. Opname</th>
						<th>Tanggal</th>
						<th>Gudang</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($opname)): ?>
					<tr><td colspan="4" class="text-center text-muted py-4">Belum ada stok opname.</td></tr>
				<?php else: foreach ($opname as $row): ?>
					<tr>
						<td><?= html_escape($row->no_opname) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= html_escape($row->gudang_nama) ?></td>
						<td class="text-end"><a href="<?= site_url('stok-opname/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
