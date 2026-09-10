<div class="page-header">
	<div>
		<h4>Laporan Laba Rugi</h4>
		<div class="text-muted">Perhitungan laba rugi sederhana dari selisih harga jual/beli dan buku kas.</div>
	</div>
	<div class="d-flex gap-2">
		<a class="btn btn-outline-secondary" href="<?= site_url('laporan/export-excel/laba_rugi?' . http_build_query($this->input->get())) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
		<a class="btn btn-outline-secondary" href="<?= site_url('laporan/export-pdf/laba_rugi?' . http_build_query($this->input->get())) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
	</div>
</div>

<div class="card mb-4">
	<div class="card-body">
		<form method="get" class="row g-2">
			<div class="col-sm-3">
				<input type="date" name="dari" class="form-control" value="<?= html_escape($dari) ?>" title="Dari tanggal">
			</div>
			<div class="col-sm-3">
				<input type="date" name="sampai" class="form-control" value="<?= html_escape($sampai) ?>" title="Sampai tanggal">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Terapkan</button>
			</div>
		</form>
	</div>
</div>

<div class="row g-3 mb-4">
	<div class="col-sm-6 col-xl-4">
		<div class="stat-card">
			<div class="stat-icon" style="background:#2c6fd1;"><i class="bi bi-graph-up"></i></div>
			<div>
				<div class="stat-value"><?= format_rupiah($lr['pendapatan_bersih']) ?></div>
				<div class="stat-label">Pendapatan Bersih</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-4">
		<div class="stat-card">
			<div class="stat-icon" style="background:#e8710a;"><i class="bi bi-cash-stack"></i></div>
			<div>
				<div class="stat-value"><?= format_rupiah($lr['laba_kotor']) ?></div>
				<div class="stat-label">Laba Kotor</div>
			</div>
		</div>
	</div>
	<div class="col-sm-6 col-xl-4">
		<div class="stat-card">
			<div class="stat-icon" style="background:<?= $lr['laba_bersih'] >= 0 ? '#1cae6f' : '#d1372c' ?>;"><i class="bi bi-piggy-bank"></i></div>
			<div>
				<div class="stat-value"><?= format_rupiah($lr['laba_bersih']) ?></div>
				<div class="stat-label">Laba Bersih</div>
			</div>
		</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<h6 class="mb-3">Rincian Perhitungan</h6>
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<tbody>
					<tr>
						<td>Pendapatan Kotor (penjualan selesai)</td>
						<td class="text-end"><?= format_rupiah($lr['pendapatan']) ?></td>
					</tr>
					<tr class="text-danger">
						<td>Retur Penjualan</td>
						<td class="text-end">(<?= format_rupiah($lr['retur']) ?>)</td>
					</tr>
					<tr class="fw-bold border-top">
						<td>Pendapatan Bersih</td>
						<td class="text-end"><?= format_rupiah($lr['pendapatan_bersih']) ?></td>
					</tr>
					<tr class="text-danger">
						<td>Harga Pokok Penjualan (HPP)</td>
						<td class="text-end">(<?= format_rupiah($lr['hpp']) ?>)</td>
					</tr>
					<tr class="fw-bold border-top">
						<td>Laba Kotor</td>
						<td class="text-end"><?= format_rupiah($lr['laba_kotor']) ?></td>
					</tr>
					<tr class="text-danger">
						<td>Biaya Operasional (kas keluar kategori operasional)</td>
						<td class="text-end">(<?= format_rupiah($lr['biaya_operasional']) ?>)</td>
					</tr>
					<tr class="fw-bold border-top fs-5">
						<td>Laba Bersih</td>
						<td class="text-end <?= $lr['laba_bersih'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rupiah($lr['laba_bersih']) ?></td>
					</tr>
				</tbody>
			</table>
		</div>
		<div class="text-muted small mt-2">
			HPP dihitung dari qty terjual &times; harga beli produk <strong>saat ini</strong> (bukan harga beli historis saat transaksi), jadi berubah bila harga beli produk pernah diperbarui setelah transaksi terjadi. Biaya operasional diambil dari buku Kas kategori <em>operasional</em> pada periode yang sama.
		</div>
	</div>
</div>
