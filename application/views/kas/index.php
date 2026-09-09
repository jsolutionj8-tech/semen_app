<div class="page-header">
	<div>
		<h4>Kas Masuk / Keluar</h4>
		<div class="text-muted">Buku kas terpadu &mdash; mencatat penjualan tunai, pembayaran piutang &amp; hutang secara otomatis, plus transaksi manual.</div>
	</div>
	<?php if (has_permission('kas', 'add')): ?>
	<a href="<?= site_url('kas/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Catat Transaksi</a>
	<?php endif; ?>
</div>

<div class="row g-3 mb-4">
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:#1c2b39;"><i class="bi bi-wallet2"></i></div>
			<div>
				<div class="stat-value"><?= format_rupiah($saldo) ?></div>
				<div class="stat-label">Saldo Kas Saat Ini</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:#1cae6f;"><i class="bi bi-arrow-down-circle"></i></div>
			<div>
				<div class="stat-value"><?= format_rupiah($total['masuk']) ?></div>
				<div class="stat-label">Total Masuk (filter aktif)</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:#d1372c;"><i class="bi bi-arrow-up-circle"></i></div>
			<div>
				<div class="stat-value"><?= format_rupiah($total['keluar']) ?></div>
				<div class="stat-label">Total Keluar (filter aktif)</div>
			</div>
		</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-3">
				<input type="text" name="q" class="form-control" placeholder="Cari no. kas / keterangan..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-sm-2">
				<select name="tipe" class="form-select">
					<option value="">Semua Tipe</option>
					<option value="masuk" <?= $tipe === 'masuk' ? 'selected' : '' ?>>Masuk</option>
					<option value="keluar" <?= $tipe === 'keluar' ? 'selected' : '' ?>>Keluar</option>
				</select>
			</div>
			<div class="col-sm-2">
				<input type="date" name="dari" class="form-control" value="<?= html_escape($dari) ?>" title="Dari tanggal">
			</div>
			<div class="col-sm-2">
				<input type="date" name="sampai" class="form-control" value="<?= html_escape($sampai) ?>" title="Sampai tanggal">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Filter</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>No. Kas</th>
						<th>Tanggal</th>
						<th>Tipe</th>
						<th>Kategori</th>
						<th>Keterangan</th>
						<th class="text-end">Jumlah</th>
						<th class="text-end">Saldo</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($kas)): ?>
					<tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi kas.</td></tr>
				<?php else: foreach ($kas as $row): ?>
					<tr>
						<td><?= html_escape($row->no_kas) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td>
							<?php if ($row->tipe === 'masuk'): ?>
							<span class="badge bg-success-subtle text-success">Masuk</span>
							<?php else: ?>
							<span class="badge bg-danger-subtle text-danger">Keluar</span>
							<?php endif; ?>
						</td>
						<td class="text-capitalize"><?= html_escape(str_replace('_', ' ', $row->kategori)) ?></td>
						<td><?= html_escape($row->keterangan) ?><?php if ($row->referensi): ?> <span class="text-muted small">(<?= html_escape($row->referensi) ?>)</span><?php endif; ?></td>
						<td class="text-end"><?= $row->tipe === 'keluar' ? '-' : '+' ?><?= format_rupiah($row->jumlah) ?></td>
						<td class="text-end"><?= format_rupiah($row->saldo_akhir) ?></td>
						<td class="text-end">
							<?php if (empty($row->referensi) && has_permission('kas', 'delete')): ?>
							<form action="<?= site_url('kas/delete/' . $row->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus transaksi kas ini?');">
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
