<div class="page-header">
	<div>
		<h4>Pelanggan</h4>
		<div class="text-muted">Data toko bangunan, proyek, dan pelanggan perorangan.</div>
	</div>
	<?php if (has_permission('pelanggan', 'add')): ?>
	<a href="<?= site_url('pelanggan/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Tambah Pelanggan</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari kode / nama / alamat / telepon..." value="<?= html_escape($keyword) ?>">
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
						<th>Nama</th>
						<th>Tipe</th>
						<th>Telepon</th>
						<th class="text-end">Limit Kredit</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($pelanggan)): ?>
					<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data pelanggan.</td></tr>
				<?php else: foreach ($pelanggan as $row): ?>
					<tr>
						<td><?= html_escape($row->kode) ?></td>
						<td><?= html_escape($row->nama) ?></td>
						<td class="text-capitalize"><?= html_escape($row->tipe) ?></td>
						<td><?= html_escape($row->telepon) ?></td>
						<td class="text-end"><?= format_rupiah($row->limit_kredit) ?></td>
						<td><?= status_badge($row->status) ?></td>
						<td class="text-end">
							<?php if (has_permission('pelanggan', 'edit')): ?>
							<a href="<?= site_url('pelanggan/edit/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
							<?php endif; ?>
							<?php if (has_permission('pelanggan', 'delete')): ?>
							<form action="<?= site_url('pelanggan/delete/' . $row->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus pelanggan ini?');">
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
