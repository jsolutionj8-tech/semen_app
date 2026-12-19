<div class="page-header">
	<div>
		<h4>Order Penjualan</h4>
		<div class="text-muted">Pesanan penjualan semen ke pelanggan.</div>
	</div>
	<?php if (has_permission('sales_order', 'add')): ?>
	<a href="<?= site_url('sales-order/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Buat Order</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari no. order / pelanggan..." value="<?= html_escape($keyword) ?>">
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
						<th>No. Order</th>
						<th>Tanggal</th>
						<th>Pelanggan</th>
						<th>Gudang</th>
						<th>Bayar</th>
						<th>Status</th>
						<th>Pengiriman</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($so)): ?>
					<tr><td colspan="8" class="text-center text-muted py-4">Belum ada order penjualan.</td></tr>
				<?php else: foreach ($so as $row): ?>
					<tr>
						<td><?= html_escape($row->no_so) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= html_escape($row->pelanggan_nama) ?></td>
						<td><?= html_escape($row->gudang_nama) ?></td>
						<td class="text-capitalize"><?= html_escape($row->jenis_bayar) ?></td>
						<td><?= so_status_badge($row->status) ?></td>
						<td><?= $row->status === 'selesai' ? kirim_status_badge($row->total_qty, $row->total_kirim) : '-' ?></td>
						<td class="text-end">
							<a href="<?= site_url('sales-order/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
						</td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
