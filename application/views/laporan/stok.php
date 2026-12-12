<div class="page-header">
	<div>
		<h4>Laporan Stok &amp; Mutasi</h4>
		<div class="text-muted">Ringkasan pergerakan stok dan riwayat kartu stok per periode.</div>
	</div>
	<div class="d-flex gap-2">
		<a class="btn btn-outline-secondary" href="<?= site_url('laporan/export-excel/stok?' . http_build_query($this->input->get())) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
		<a class="btn btn-outline-secondary" href="<?= site_url('laporan/export-pdf/stok?' . http_build_query($this->input->get())) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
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
				<select name="gudang_id" class="form-select">
					<option value="">Semua Gudang</option>
					<?php foreach ($gudang_list as $g): ?>
					<option value="<?= $g->id ?>" <?= (string) $gudang_id === (string) $g->id ? 'selected' : '' ?>><?= html_escape($g->nama) ?></option>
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

<div class="card mb-4">
	<div class="card-body">
		<h6 class="mb-3">Ringkasan per Produk &amp; Gudang</h6>
		<div class="table-responsive">
			<table class="table table-sm align-middle mb-0">
				<thead>
					<tr>
<?php if ($is_konsolidasi): ?><th>PT</th><?php endif; ?><th>Produk</th><th>Gudang</th>
						<th class="text-end">Masuk</th><th class="text-end">Keluar</th><th class="text-end">Penyesuaian</th><th class="text-end">Saldo Terakhir</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($ringkasan)): ?>
					<tr><td colspan="<?= 6 + (int) $is_konsolidasi ?>" class="text-center text-muted py-3">Tidak ada pergerakan stok pada periode ini.</td></tr>
				<?php else: foreach ($ringkasan as $row): ?>
					<tr>
						<?php if ($is_konsolidasi): ?><td><span class="badge bg-secondary-subtle text-secondary"><?= html_escape($row->company_kode) ?></span></td><?php endif; ?>
						<td><?= html_escape($row->produk_kode) ?> &mdash; <?= html_escape($row->produk_nama) ?></td>
						<td><?= html_escape($row->gudang_nama) ?></td>
						<td class="text-end text-success"><?= (int) $row->total_masuk ?></td>
						<td class="text-end text-danger"><?= (int) $row->total_keluar ?></td>
						<td class="text-end"><?= (int) $row->total_penyesuaian ?></td>
						<td class="text-end fw-bold"><?= (int) $row->saldo_terakhir ?> <?= html_escape($row->satuan) ?></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<h6 class="mb-3">Riwayat Kartu Stok</h6>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr><?php if ($is_konsolidasi): ?><th>PT</th><?php endif; ?><th>Tanggal</th><th>Gudang</th><th>Produk</th><th>Tipe</th><th class="text-end">Qty</th><th class="text-end">Saldo Akhir</th><th>Referensi</th></tr>
				</thead>
				<tbody>
				<?php if (empty($detail)): ?>
					<tr><td colspan="<?= 7 + (int) $is_konsolidasi ?>" class="text-center text-muted py-4">Tidak ada mutasi pada periode ini.</td></tr>
				<?php else: foreach ($detail as $row): ?>
					<tr>
						<?php if ($is_konsolidasi): ?><td><span class="badge bg-secondary-subtle text-secondary"><?= html_escape($row->company_kode) ?></span></td><?php endif; ?>
						<td><?= format_tanggal($row->tanggal, true) ?></td>
						<td><?= html_escape($row->gudang_nama) ?></td>
						<td><?= html_escape($row->produk_nama) ?></td>
						<td>
							<?php if ($row->tipe === 'masuk'): ?>
							<span class="badge bg-success-subtle text-success">Masuk</span>
							<?php elseif ($row->tipe === 'keluar'): ?>
							<span class="badge bg-danger-subtle text-danger">Keluar</span>
							<?php else: ?>
							<span class="badge bg-warning-subtle text-warning">Penyesuaian</span>
							<?php endif; ?>
						</td>
						<td class="text-end"><?= (int) $row->qty ?> <?= html_escape($row->satuan) ?></td>
						<td class="text-end"><?= (int) $row->saldo_akhir ?></td>
						<td class="text-muted small"><?= html_escape($row->referensi) ?></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
