<div class="page-header">
	<div>
		<h4>Kartu Stok</h4>
		<div class="text-muted">Saldo stok berjalan per gudang, diperbarui otomatis dari penerimaan barang.</div>
	</div>
	<a href="<?= site_url('stok/kartu') ?>" class="btn btn-outline-secondary"><i class="bi bi-clock-history"></i> Riwayat Mutasi</a>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari produk..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-sm-3">
				<select name="gudang_id" class="form-select">
					<option value="">Semua Gudang</option>
					<?php foreach ($gudangs as $g): ?>
					<option value="<?= $g->id ?>" <?= (string) $gudang_id === (string) $g->id ? 'selected' : '' ?>><?= html_escape($g->nama) ?></option>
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
						<th>Produk</th>
						<th>Gudang</th>
						<th class="text-end">Saldo Stok</th>
						<th>Status</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($saldo)): ?>
					<tr><td colspan="4" class="text-center text-muted py-4">Belum ada data stok. Stok akan muncul otomatis setelah ada penerimaan barang.</td></tr>
				<?php else: foreach ($saldo as $row): $rendah = $row->qty <= $row->stok_minimum; ?>
					<tr>
						<td><?= html_escape($row->produk_kode) ?> &mdash; <?= html_escape($row->produk_nama) ?></td>
						<td><?= html_escape($row->gudang_nama) ?></td>
						<td class="text-end"><?= (int) $row->qty ?> <?= html_escape($row->satuan) ?></td>
						<td>
							<?php if ($rendah): ?>
							<span class="badge bg-danger-subtle text-danger">Stok Menipis</span>
							<?php else: ?>
							<span class="badge bg-success-subtle text-success">Aman</span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
