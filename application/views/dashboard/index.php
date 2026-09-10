<div class="page-header">
	<div>
		<h4>Dashboard</h4>
		<div class="text-muted">Ringkasan master data, stok, kas, dan tren transaksi 6 bulan terakhir.</div>
	</div>
</div>

<div class="row g-3 mb-3">
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:#2c6fd1;"><i class="bi bi-box-seam"></i></div>
			<div>
				<div class="stat-value"><?= (int) $total_produk ?></div>
				<div class="stat-label">Produk Semen</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:#e8710a;"><i class="bi bi-building"></i></div>
			<div>
				<div class="stat-value"><?= (int) $total_gudang ?></div>
				<div class="stat-label">Gudang / Cabang</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:#1cae6f;"><i class="bi bi-people"></i></div>
			<div>
				<div class="stat-value"><?= (int) $total_pelanggan ?></div>
				<div class="stat-label">Pelanggan</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:#6c5ce7;"><i class="bi bi-truck"></i></div>
			<div>
				<div class="stat-value"><?= (int) $total_supplier ?></div>
				<div class="stat-label">Supplier / Pabrik</div>
			</div>
		</div>
	</div>
</div>

<div class="row g-3 mb-4">
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:<?= $count_low_stock > 0 ? '#d1372c' : '#1cae6f' ?>;"><i class="bi bi-exclamation-triangle"></i></div>
			<div>
				<div class="stat-value"><?= (int) $count_low_stock ?></div>
				<div class="stat-label">Stok Menipis</div>
			</div>
		</div>
	</div>
	<?php if ($saldo_kas !== null): ?>
	<div class="col-sm-6 col-xl-3">
		<div class="stat-card">
			<div class="stat-icon" style="background:#1c2b39;"><i class="bi bi-wallet2"></i></div>
			<div>
				<div class="stat-value"><?= format_rupiah($saldo_kas) ?></div>
				<div class="stat-label">Saldo Kas</div>
			</div>
		</div>
	</div>
	<?php endif; ?>
</div>

<?php if ($tren !== null): ?>
<div class="card mb-4">
	<div class="card-body">
		<h6 class="mb-3">Tren Penjualan, Pembelian &amp; Kas (6 Bulan Terakhir)</h6>
		<canvas id="chartTrenDashboard" height="90"></canvas>
	</div>
</div>
<?php endif; ?>

<?php if (!empty($low_stock)): ?>
<div class="card mb-4">
	<div class="card-body">
		<h6 class="mb-3"><i class="bi bi-exclamation-triangle text-danger"></i> Notifikasi Stok Minimum</h6>
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<thead>
					<tr><th>Produk</th><th>Gudang</th><th class="text-end">Saldo</th><th class="text-end">Batas Minimum</th></tr>
				</thead>
				<tbody>
				<?php foreach ($low_stock as $row): ?>
					<tr>
						<td><?= html_escape($row->produk_kode) ?> &mdash; <?= html_escape($row->produk_nama) ?></td>
						<td><?= html_escape($row->gudang_nama) ?></td>
						<td class="text-end text-danger fw-bold"><?= (int) $row->qty ?> <?= html_escape($row->satuan) ?></td>
						<td class="text-end text-muted"><?= (int) $row->stok_minimum ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if (has_permission('stok', 'view')): ?>
		<a href="<?= site_url('stok') ?>" class="btn btn-sm btn-outline-secondary mt-3">Lihat Semua Stok</a>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>

<div class="card">
	<div class="card-body">
		<h6 class="mb-3">Status Pengembangan Modul</h6>
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<thead>
					<tr><th>Modul</th><th>Status</th></tr>
				</thead>
				<tbody>
					<tr><td>Master Data (Produk, Gudang, Pelanggan, Supplier, Armada)</td><td><span class="badge bg-success-subtle text-success">Tersedia</span></td></tr>
					<tr><td>Pengguna &amp; Hak Akses</td><td><span class="badge bg-success-subtle text-success">Tersedia</span></td></tr>
					<tr><td>Pembelian (PO, Penerimaan Barang, Hutang Supplier)</td><td><span class="badge bg-success-subtle text-success">Tersedia</span></td></tr>
					<tr><td>Penjualan (Order, Invoice, Surat Jalan, Retur, Piutang)</td><td><span class="badge bg-success-subtle text-success">Tersedia</span></td></tr>
					<tr><td>Persediaan (Kartu Stok, Mutasi, Stok Opname)</td><td><span class="badge bg-success-subtle text-success">Tersedia</span></td></tr>
					<tr><td>Keuangan (Kas Masuk/Keluar)</td><td><span class="badge bg-success-subtle text-success">Tersedia</span></td></tr>
					<tr><td>Laporan &amp; Dashboard Analitik</td><td><span class="badge bg-success-subtle text-success">Tersedia</span></td></tr>
				</tbody>
			</table>
		</div>
	</div>
</div>

<?php if ($tren !== null): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartTrenDashboard'), {
	type: 'bar',
	data: {
		labels: <?= json_encode($tren['label']) ?>,
		datasets: [
			{ type: 'bar', label: 'Penjualan', data: <?= json_encode($tren['penjualan']) ?>, backgroundColor: '#e8710a' },
			{ type: 'bar', label: 'Pembelian', data: <?= json_encode($tren['pembelian']) ?>, backgroundColor: '#2c6fd1' },
			{ type: 'line', label: 'Kas Masuk', data: <?= json_encode($tren['kas_masuk']) ?>, borderColor: '#1cae6f', backgroundColor: '#1cae6f', tension: .3 },
			{ type: 'line', label: 'Kas Keluar', data: <?= json_encode($tren['kas_keluar']) ?>, borderColor: '#d1372c', backgroundColor: '#d1372c', tension: .3 },
		]
	},
	options: {
		scales: { y: { ticks: { callback: (v) => 'Rp ' + (v / 1000000).toLocaleString('id-ID') + 'jt' } } }
	}
});
</script>
<?php endif; ?>
