<div class="page-header">
	<div>
		<h4>Produk Semen</h4>
		<div class="text-muted">Data jenis, merek, kemasan, dan harga produk semen.</div>
	</div>
	<?php if (has_permission('produk', 'add')): ?>
	<a href="<?= site_url('produk/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Tambah Produk</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari kode / nama / jenis / merek..." value="<?= html_escape($keyword) ?>">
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
						<th>Nama Produk</th>
						<th>Jenis</th>
						<th>Merek</th>
						<th>Kemasan</th>
						<th class="text-end">Harga Beli</th>
						<th class="text-end">Harga Jual</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($produk)): ?>
					<tr><td colspan="9" class="text-center text-muted py-4">Belum ada data produk.</td></tr>
				<?php else: foreach ($produk as $row): ?>
					<tr>
						<td><?= html_escape($row->kode) ?></td>
						<td><?= html_escape($row->nama) ?></td>
						<td><?= html_escape($row->jenis) ?></td>
						<td><?= html_escape($row->merek) ?></td>
						<td><?= html_escape($row->kemasan) ?> / <?= html_escape($row->satuan) ?></td>
						<td class="text-end"><?= format_rupiah($row->harga_beli) ?></td>
						<td class="text-end"><?= format_rupiah($row->harga_jual) ?></td>
						<td><?= status_badge($row->status) ?></td>
						<td class="text-end">
							<?php if (has_permission('produk', 'edit')): ?>
							<a href="<?= site_url('produk/edit/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
							<?php endif; ?>
							<?php if (has_permission('produk', 'delete')): ?>
							<form action="<?= site_url('produk/delete/' . $row->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus produk ini?');">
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
