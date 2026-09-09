<div class="page-header">
	<div>
		<h4>Penerimaan Barang</h4>
		<div class="text-muted">Riwayat penerimaan barang dari Purchase Order.</div>
	</div>
</div>

<?php if (!empty($po_terbuka) && has_permission('penerimaan_barang', 'add')): ?>
<div class="card mb-3">
	<div class="card-body">
		<h6 class="mb-3">PO Menunggu Penerimaan</h6>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead><tr><th>No. PO</th><th>Supplier</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
				<tbody>
				<?php foreach ($po_terbuka as $row): ?>
					<tr>
						<td><?= html_escape($row->no_po) ?></td>
						<td><?= html_escape($row->supplier_nama) ?></td>
						<td><?= po_status_badge($row->status) ?></td>
						<td class="text-end"><a href="<?= site_url('penerimaan-barang/add/' . $row->id) ?>" class="btn btn-sm btn-accent"><i class="bi bi-box-arrow-in-down"></i> Terima</a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari no. penerimaan / no. PO / supplier..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Cari</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>No. Penerimaan</th>
						<th>Tanggal</th>
						<th>No. PO</th>
						<th>Supplier</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($penerimaan)): ?>
					<tr><td colspan="5" class="text-center text-muted py-4">Belum ada penerimaan barang.</td></tr>
				<?php else: foreach ($penerimaan as $row): ?>
					<tr>
						<td><?= html_escape($row->no_penerimaan) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= html_escape($row->no_po) ?></td>
						<td><?= html_escape($row->supplier_nama) ?></td>
						<td class="text-end"><a href="<?= site_url('penerimaan-barang/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
