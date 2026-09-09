<div class="page-header">
	<div>
		<h4>Piutang Pelanggan</h4>
		<div class="text-muted">Piutang yang timbul otomatis dari order penjualan kredit.</div>
	</div>
</div>

<div class="row g-3 mb-3">
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:#1cae6f;"><i class="bi bi-cash-coin"></i></div>
			<div>
				<div class="stat-value"><?= format_rupiah($total_belum_lunas) ?></div>
				<div class="stat-label">Total Belum Lunas</div>
			</div>
		</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari no. piutang / pelanggan..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-sm-3">
				<select name="status" class="form-select">
					<option value="">Semua Status</option>
					<option value="belum_lunas" <?= $status === 'belum_lunas' ? 'selected' : '' ?>>Belum Lunas</option>
					<option value="lunas_sebagian" <?= $status === 'lunas_sebagian' ? 'selected' : '' ?>>Lunas Sebagian</option>
					<option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>Lunas</option>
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
						<th>No. Piutang</th>
						<th>Pelanggan</th>
						<th>Jatuh Tempo</th>
						<th class="text-end">Jumlah</th>
						<th class="text-end">Sisa</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($piutang)): ?>
					<tr><td colspan="7" class="text-center text-muted py-4">Belum ada data piutang.</td></tr>
				<?php else: foreach ($piutang as $row):
					$sisa = $row->jumlah - $row->jumlah_dibayar;
					$telat = $row->status !== 'lunas' && strtotime($row->jatuh_tempo) < strtotime(date('Y-m-d'));
				?>
					<tr>
						<td><?= html_escape($row->no_piutang) ?></td>
						<td><?= html_escape($row->pelanggan_nama) ?></td>
						<td><?= format_tanggal($row->jatuh_tempo) ?> <?php if ($telat): ?><span class="badge bg-danger-subtle text-danger">Telat</span><?php endif; ?></td>
						<td class="text-end"><?= format_rupiah($row->jumlah) ?></td>
						<td class="text-end"><?= format_rupiah($sisa) ?></td>
						<td><?= hutang_status_badge($row->status) ?></td>
						<td class="text-end"><a href="<?= site_url('piutang-pelanggan/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
