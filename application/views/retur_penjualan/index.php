<div class="page-header">
	<div>
		<h4>Retur Penjualan</h4>
		<div class="text-muted">Riwayat pengembalian barang dari pelanggan.</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari no. retur / no. order / pelanggan..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Cari</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>No. Retur</th>
						<th>Tanggal</th>
						<th>No. Order</th>
						<th>Pelanggan</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($retur)): ?>
					<tr><td colspan="5" class="text-center text-muted py-4">Belum ada retur penjualan. Buat retur dari halaman detail order penjualan yang berstatus selesai.</td></tr>
				<?php else: foreach ($retur as $row): ?>
					<tr>
						<td><?= html_escape($row->no_retur) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= html_escape($row->no_so) ?></td>
						<td><?= html_escape($row->pelanggan_nama) ?></td>
						<td class="text-end"><a href="<?= site_url('retur-penjualan/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
