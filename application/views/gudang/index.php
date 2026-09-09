<div class="page-header">
	<div>
		<h4>Gudang / Cabang</h4>
		<div class="text-muted">Data lokasi gudang dan cabang penyimpanan semen.</div>
	</div>
	<?php if (has_permission('gudang', 'add')): ?>
	<a href="<?= site_url('gudang/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Tambah Gudang</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari kode / nama / alamat..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Cari</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>Kode</th>
						<th>Nama Gudang</th>
						<th>Alamat</th>
						<th>Penanggung Jawab</th>
						<th>Telepon</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($gudang)): ?>
					<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data gudang.</td></tr>
				<?php else: foreach ($gudang as $row): ?>
					<tr>
						<td><?= html_escape($row->kode) ?></td>
						<td><?= html_escape($row->nama) ?></td>
						<td><?= html_escape($row->alamat) ?></td>
						<td><?= html_escape($row->penanggung_jawab) ?></td>
						<td><?= html_escape($row->telepon) ?></td>
						<td><?= status_badge($row->status) ?></td>
						<td class="text-end">
							<?php if (has_permission('gudang', 'edit')): ?>
							<a href="<?= site_url('gudang/edit/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
							<?php endif; ?>
							<?php if (has_permission('gudang', 'delete')): ?>
							<form action="<?= site_url('gudang/delete/' . $row->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus gudang ini?');">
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
