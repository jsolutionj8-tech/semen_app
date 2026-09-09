<div class="page-header">
	<div>
		<h4>Riwayat Mutasi Stok</h4>
		<div class="text-muted">Kartu stok &mdash; jejak setiap barang masuk / keluar per gudang.</div>
	</div>
	<a href="<?= site_url('stok') ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Saldo Stok</a>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-3">
				<select name="gudang_id" class="form-select">
					<option value="">Semua Gudang</option>
					<?php foreach ($gudangs as $g): ?>
					<option value="<?= $g->id ?>" <?= (string) $gudang_id === (string) $g->id ? 'selected' : '' ?>><?= html_escape($g->nama) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-sm-3">
				<select name="produk_id" class="form-select">
					<option value="">Semua Produk</option>
					<?php foreach ($produks as $p): ?>
					<option value="<?= $p->id ?>" <?= (string) $produk_id === (string) $p->id ? 'selected' : '' ?>><?= html_escape($p->nama) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Filter</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>Tanggal</th>
						<th>Produk</th>
						<th>Gudang</th>
						<th>Tipe</th>
						<th class="text-end">Qty</th>
						<th class="text-end">Saldo Akhir</th>
						<th>Referensi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($kartu)): ?>
					<tr><td colspan="7" class="text-center text-muted py-4">Belum ada mutasi stok.</td></tr>
				<?php else: foreach ($kartu as $row): ?>
					<tr>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= html_escape($row->produk_nama) ?></td>
						<td><?= html_escape($row->gudang_nama) ?></td>
						<td>
							<?php if ($row->tipe === 'masuk'): ?>
							<span class="badge bg-success-subtle text-success">Masuk</span>
							<?php elseif ($row->tipe === 'keluar'): ?>
							<span class="badge bg-danger-subtle text-danger">Keluar</span>
							<?php else: ?>
							<span class="badge bg-warning-subtle text-warning">Penyesuaian</span>
							<?php endif; ?>
						</td>
						<td class="text-end"><?= $row->tipe === 'keluar' ? '-' : '+' ?><?= (int) $row->qty ?></td>
						<td class="text-end"><?= (int) $row->saldo_akhir ?></td>
						<td><?= html_escape($row->referensi) ?></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
