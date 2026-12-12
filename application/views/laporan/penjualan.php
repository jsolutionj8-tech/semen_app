<div class="page-header">
	<div>
		<h4>Laporan Penjualan</h4>
		<div class="text-muted">Rekap transaksi penjualan (order selesai) per periode, pelanggan, dan produk.</div>
	</div>
	<div class="d-flex gap-2">
		<a class="btn btn-outline-secondary" href="<?= site_url('laporan/export-excel/penjualan?' . http_build_query($this->input->get())) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
		<a class="btn btn-outline-secondary" href="<?= site_url('laporan/export-pdf/penjualan?' . http_build_query($this->input->get())) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
	</div>
</div>

<?php $this->load->view('laporan/_scope_info'); ?>

<div class="card mb-4">
	<div class="card-body">
		<form method="get" class="row g-2">
			<div class="col-sm-2">
				<input type="date" name="dari" class="form-control" value="<?= html_escape($dari) ?>" title="Dari tanggal">
			</div>
			<div class="col-sm-2">
				<input type="date" name="sampai" class="form-control" value="<?= html_escape($sampai) ?>" title="Sampai tanggal">
			</div>
			<div class="col-sm-3">
				<select name="pelanggan_id" class="form-select">
					<option value="">Semua Pelanggan</option>
					<?php foreach ($pelanggan_list as $p): ?>
					<option value="<?= $p->id ?>" <?= (string) $pelanggan_id === (string) $p->id ? 'selected' : '' ?>><?= html_escape($p->nama) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-sm-3">
				<select name="produk_id" class="form-select">
					<option value="">Semua Produk</option>
					<?php foreach ($produk_list as $p): ?>
					<option value="<?= $p->id ?>" <?= (string) $produk_id === (string) $p->id ? 'selected' : '' ?>><?= html_escape($p->nama) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
<?php $this->load->view('laporan/_filter_pt'); ?>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Filter</button>
			</div>
		</form>
	</div>
</div>

<div class="row g-3 mb-4">
	<div class="col-sm-6 col-xl-4">
		<div class="stat-card">
			<div class="stat-icon" style="background:#e8710a;"><i class="bi bi-cash-coin"></i></div>
			<div>
				<div class="stat-value"><?= format_rupiah($total_omzet) ?></div>
				<div class="stat-label">Total Omzet (filter aktif)</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-4">
		<div class="stat-card">
			<div class="stat-icon" style="background:#2c6fd1;"><i class="bi bi-box-seam"></i></div>
			<div>
				<div class="stat-value"><?= (int) $total_qty ?></div>
				<div class="stat-label">Total Qty Terjual</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-4">
		<div class="stat-card">
			<div class="stat-icon" style="background:#1cae6f;"><i class="bi bi-receipt"></i></div>
			<div>
				<div class="stat-value"><?= count($per_pelanggan) ?></div>
				<div class="stat-label">Pelanggan Transaksi</div>
			</div>
		</div>
	</div>
</div>

<?php $this->load->view('laporan/_per_company', array('nilai_label' => 'Omzet')); ?>

<div class="card mb-4">
	<div class="card-body">
		<h6 class="mb-3">Tren Omzet Harian</h6>
		<canvas id="chartTrenPenjualan" height="80"></canvas>
	</div>
</div>

<div class="row g-3 mb-4">
	<div class="col-lg-6">
		<div class="card h-100">
			<div class="card-body">
				<h6 class="mb-3">Ringkasan per Pelanggan</h6>
				<div class="table-responsive">
					<table class="table table-sm align-middle mb-0">
						<thead><tr><th>Pelanggan</th><th class="text-end">Transaksi</th><th class="text-end">Qty</th><th class="text-end">Omzet</th></tr></thead>
						<tbody>
						<?php if (empty($per_pelanggan)): ?>
							<tr><td colspan="4" class="text-center text-muted py-3">Tidak ada data.</td></tr>
						<?php else: foreach ($per_pelanggan as $row): ?>
							<tr>
								<td><?= html_escape($row->pelanggan_nama) ?></td>
								<td class="text-end"><?= (int) $row->jumlah_transaksi ?></td>
								<td class="text-end"><?= (int) $row->total_qty ?></td>
								<td class="text-end"><?= format_rupiah($row->total_omzet) ?></td>
							</tr>
						<?php endforeach; endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
	<div class="col-lg-6">
		<div class="card h-100">
			<div class="card-body">
				<h6 class="mb-3">Ringkasan per Produk</h6>
				<div class="table-responsive">
					<table class="table table-sm align-middle mb-0">
						<thead><tr><th>Produk</th><th class="text-end">Qty</th><th class="text-end">Omzet</th></tr></thead>
						<tbody>
						<?php if (empty($per_produk)): ?>
							<tr><td colspan="3" class="text-center text-muted py-3">Tidak ada data.</td></tr>
						<?php else: foreach ($per_produk as $row): ?>
							<tr>
								<td><?= html_escape($row->produk_nama) ?></td>
								<td class="text-end"><?= (int) $row->total_qty ?> <?= html_escape($row->satuan) ?></td>
								<td class="text-end"><?= format_rupiah($row->total_omzet) ?></td>
							</tr>
						<?php endforeach; endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<h6 class="mb-3">Detail Transaksi</h6>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
<?php if ($is_konsolidasi): ?><th>PT</th><?php endif; ?><th>No. SO</th><th>Tanggal</th><th>Pelanggan</th><th>Produk</th><th>Jenis Bayar</th>
						<th class="text-end">Qty</th><th class="text-end">Harga Jual</th><th class="text-end">Subtotal</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($detail)): ?>
					<tr><td colspan="<?= 8 + (int) $is_konsolidasi ?>" class="text-center text-muted py-4">Tidak ada transaksi penjualan pada periode ini.</td></tr>
				<?php else: foreach ($detail as $row): ?>
					<tr>
						<?php if ($is_konsolidasi): ?><td><span class="badge bg-secondary-subtle text-secondary"><?= html_escape($row->company_kode) ?></span></td><?php endif; ?>
						<td><?= html_escape($row->no_so) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= html_escape($row->pelanggan_nama) ?></td>
						<td><?= html_escape($row->produk_nama) ?></td>
						<td class="text-capitalize"><?= html_escape($row->jenis_bayar) ?></td>
						<td class="text-end"><?= (int) $row->qty ?> <?= html_escape($row->satuan) ?></td>
						<td class="text-end"><?= format_rupiah($row->harga_jual) ?></td>
						<td class="text-end"><?= format_rupiah($row->subtotal) ?></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartTrenPenjualan'), {
	type: 'line',
	data: {
		labels: <?= json_encode(array_map(function ($r) { return format_tanggal($r->tgl); }, $tren)) ?>,
		datasets: [{
			label: 'Omzet',
			data: <?= json_encode(array_map(function ($r) { return (float) $r->total; }, $tren)) ?>,
			borderColor: '#e8710a',
			backgroundColor: 'rgba(232,113,10,.15)',
			tension: .3,
			fill: true,
		}]
	},
	options: {
		plugins: { legend: { display: false } },
		scales: { y: { ticks: { callback: (v) => 'Rp ' + v.toLocaleString('id-ID') } } }
	}
});
</script>
