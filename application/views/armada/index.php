<div class="page-header">
	<div>
		<h4>Armada &amp; Sopir</h4>
		<div class="text-muted">Data kendaraan dan sopir untuk pengiriman.</div>
	</div>
	<?php if (has_permission('armada', 'add')): ?>
	<a href="<?= site_url('armada/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Tambah Armada</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari kode / kendaraan / plat / sopir..." value="<?= html_escape($keyword) ?>">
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
						<th>Kendaraan</th>
						<th>Plat Nomor</th>
						<th>Sopir</th>
						<th>No. HP Sopir</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($armada)): ?>
					<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data armada.</td></tr>
				<?php else: foreach ($armada as $row): ?>
					<tr>
						<td><?= html_escape($row->kode) ?></td>
						<td><?= html_escape($row->nama_kendaraan) ?></td>
						<td><?= html_escape($row->plat_nomor) ?></td>
						<td><?= html_escape($row->nama_sopir) ?></td>
						<td><?= html_escape($row->no_hp_sopir) ?></td>
						<td><?= status_badge($row->status) ?></td>
						<td class="text-end">
							<?php if (has_permission('armada', 'edit')): ?>
							<a href="<?= site_url('armada/edit/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
							<?php endif; ?>
							<?php if (has_permission('armada', 'delete')): ?>
							<form action="<?= site_url('armada/delete/' . $row->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus armada ini?');">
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
