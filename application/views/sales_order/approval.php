<div class="page-header">
	<div>
		<h4>Approval Penjualan</h4>
		<div class="text-muted">Order penjualan berstatus draft yang menunggu approval. Approve = kas/piutang tercatat dan barang bisa dikirim. Stok baru berkurang saat surat jalan dibuat.</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari no. order / pelanggan..." value="<?= html_escape($keyword) ?>">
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
						<th class="text-end">Total</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($orders)): ?>
					<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada order yang menunggu approval.</td></tr>
				<?php else: foreach ($orders as $row): ?>
					<tr>
						<td><?= html_escape($row->no_so) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= html_escape($row->pelanggan_nama) ?></td>
						<td><?= html_escape($row->gudang_nama) ?></td>
						<td class="text-capitalize"><?= html_escape($row->jenis_bayar) ?></td>
						<td class="text-end"><?= format_rupiah($row->total) ?></td>
						<td class="text-end text-nowrap">
							<a href="<?= site_url('sales-order/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary" title="Lihat detail"><i class="bi bi-eye"></i></a>
							<?php if (has_permission('approval_penjualan', 'edit')): ?>
							<form action="<?= site_url('sales-order/proses/' . $row->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Approve order <?= html_escape($row->no_so) ?>? Order tidak bisa diubah lagi.');">
								<button type="submit" class="btn btn-sm btn-accent"><i class="bi bi-check2-circle"></i> Approve</button>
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
