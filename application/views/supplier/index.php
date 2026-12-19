<div class="page-header">
	<div>
		<h4>Supplier / Pabrik / Agen</h4>
		<div class="text-muted">Data sumber pengadaan semen.</div>
	</div>
	<?php if (has_permission('supplier', 'add')): ?>
	<a href="<?= site_url('supplier/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Tambah Supplier</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari kode / nama / alamat<?= $lihat_telepon ? ' / telepon' : '' ?>..." value="<?= html_escape($keyword) ?>">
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
						<?php if ($lihat_telepon): ?><th>Telepon</th><?php endif; ?>
						<th>Contact Person</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($supplier)): ?>
					<tr><td colspan="<?= $lihat_telepon ? 7 : 6 ?>" class="text-center text-muted py-4">Belum ada data supplier.</td></tr>
				<?php else: foreach ($supplier as $row): ?>
					<tr>
						<td><?= html_escape($row->kode) ?></td>
						<td><?= html_escape($row->nama) ?></td>
						<td class="text-capitalize"><?= html_escape($row->tipe) ?></td>
						<?php if ($lihat_telepon): ?><td><?= html_escape($row->telepon) ?></td><?php endif; ?>
						<td><?= html_escape($row->contact_person) ?></td>
						<td><?= status_badge($row->status) ?></td>
						<td class="text-end">
							<?php if (has_permission('supplier', 'edit')): ?>
							<a href="<?= site_url('supplier/edit/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
							<?php endif; ?>
							<?php if (has_permission('supplier', 'delete')): ?>
							<form action="<?= site_url('supplier/delete/' . $row->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus supplier ini?');">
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
