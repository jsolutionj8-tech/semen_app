<div class="page-header">
	<div>
		<h4>Surat Jalan</h4>
		<div class="text-muted">Pengiriman barang ke pelanggan. Stok keluar saat surat jalan dibuat.</div>
	</div>
</div>

<div class="card mb-3">
	<div class="card-body">
		<h6 class="mb-3">Order Menunggu Dikirim <span class="badge bg-secondary-subtle text-secondary"><?= count($menunggu) ?></span></h6>
		<?php if (empty($menunggu)): ?>
		<div class="text-muted small">Semua order yang sudah di-approve telah terkirim.</div>
		<?php else: ?>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>No. Order</th>
						<th>Tanggal</th>
						<th>Pelanggan</th>
						<th>Gudang</th>
						<th class="text-end">Dipesan</th>
						<th class="text-end">Terkirim</th>
						<th class="text-end">Sisa</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($menunggu as $row): ?>
					<tr>
						<td><?= html_escape($row->no_so) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= html_escape($row->pelanggan_nama) ?></td>
						<td><?= html_escape($row->gudang_nama) ?></td>
						<td class="text-end"><?= (int) $row->total_qty ?></td>
						<td class="text-end"><?= (int) $row->total_kirim ?></td>
						<td class="text-end fw-semibold"><?= $row->total_qty - $row->total_kirim ?></td>
						<td class="text-end text-nowrap">
							<?php if (has_permission('sales_order', 'view')): ?>
							<?php if (has_permission('surat_jalan', 'add')): ?>
							<a href="<?= site_url('sales-order/view/' . $row->id) ?>#kirim" class="btn btn-sm btn-accent"><i class="bi bi-truck"></i> Kirim</a>
							<?php else: ?>
							<a href="<?= site_url('sales-order/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
							<?php endif; ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php endif; ?>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<h6 class="mb-3">Daftar Surat Jalan</h6>
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari no. surat jalan / no. order / pelanggan..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-sm-3">
				<select name="status" class="form-select">
					<option value="">Semua Status</option>
					<option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Terkirim</option>
					<option value="batal" <?= $status === 'batal' ? 'selected' : '' ?>>Batal</option>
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
						<th>No. Surat Jalan</th>
						<th>Tanggal</th>
						<th>No. Order</th>
						<th>Pelanggan</th>
						<th>Tujuan</th>
						<th class="text-end">Qty</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($sj)): ?>
					<tr><td colspan="8" class="text-center text-muted py-4">Belum ada surat jalan.</td></tr>
				<?php else: foreach ($sj as $row): ?>
					<tr>
						<td><?= html_escape($row->no_sj) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?php if (has_permission('sales_order', 'view')): ?><a href="<?= site_url('sales-order/view/' . $row->so_id) ?>"><?= html_escape($row->no_so) ?></a><?php else: ?><?= html_escape($row->no_so) ?><?php endif; ?></td>
						<td><?= html_escape($row->pelanggan_nama) ?></td>
						<td><?= $row->tujuan === 'gudang' ? 'Ambil di Gudang' : 'Kirim ke Proyek' ?></td>
						<td class="text-end"><?= (int) $row->total_qty ?></td>
						<td><?= sj_status_badge($row->status) ?></td>
						<td class="text-end">
							<?php if ($row->status === 'aktif'): ?>
							<a href="<?= site_url('surat-jalan/cetak/' . $row->id) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Cetak ulang"><i class="bi bi-printer"></i></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
