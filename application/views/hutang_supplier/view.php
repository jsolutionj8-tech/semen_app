<?php $sisa = $hutang->jumlah - $hutang->jumlah_dibayar; ?>
<div class="page-header">
	<div>
		<h4><?= html_escape($hutang->no_hutang) ?> <?= hutang_status_badge($hutang->status) ?></h4>
		<div class="text-muted">
			<?= html_escape($hutang->supplier_nama) ?> &middot;
			dari penerimaan <a href="<?= site_url('penerimaan-barang/view/' . $hutang->penerimaan_id) ?>"><?= html_escape($hutang->no_penerimaan) ?></a>
		</div>
	</div>
</div>

<div class="row g-3">
	<div class="col-lg-7">
		<div class="card mb-3">
			<div class="card-body">
				<div class="row g-3">
					<div class="col-6"><div class="text-muted small">Tanggal</div><div><?= format_tanggal($hutang->tanggal) ?></div></div>
					<div class="col-6"><div class="text-muted small">Jatuh Tempo</div><div><?= format_tanggal($hutang->jatuh_tempo) ?></div></div>
					<div class="col-6"><div class="text-muted small">Jumlah Hutang</div><div><?= format_rupiah($hutang->jumlah) ?></div></div>
					<div class="col-6"><div class="text-muted small">Sudah Dibayar</div><div><?= format_rupiah($hutang->jumlah_dibayar) ?></div></div>
					<div class="col-6"><div class="text-muted small">Sisa</div><div class="fw-bold"><?= format_rupiah($sisa) ?></div></div>
				</div>
			</div>
		</div>

		<div class="card">
			<div class="card-body">
				<h6 class="mb-3">Riwayat Pembayaran</h6>
				<?php if (empty($pembayaran)): ?>
				<div class="text-muted small">Belum ada pembayaran.</div>
				<?php else: ?>
				<div class="table-responsive">
					<table class="table table-hover align-middle mb-0">
						<thead><tr><th>Tanggal</th><th class="text-end">Jumlah</th><th>Keterangan</th></tr></thead>
						<tbody>
						<?php foreach ($pembayaran as $row): ?>
							<tr>
								<td><?= format_tanggal($row->tanggal) ?></td>
								<td class="text-end"><?= format_rupiah($row->jumlah) ?></td>
								<td><?= html_escape($row->keterangan) ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="col-lg-5">
		<?php if ($sisa > 0 && has_permission('hutang_supplier', 'edit')): ?>
		<div class="card">
			<div class="card-body">
				<h6 class="mb-3">Catat Pembayaran</h6>
				<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
				<form method="post">
					<div class="mb-3">
						<label class="form-label">Tanggal Bayar</label>
						<input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
					</div>
					<div class="mb-3">
						<label class="form-label">Jumlah Bayar (maks. <?= format_rupiah($sisa) ?>)</label>
						<input type="number" step="0.01" min="0.01" max="<?= $sisa ?>" name="jumlah" class="form-control" required>
					</div>
					<div class="mb-3">
						<label class="form-label">Keterangan</label>
						<input type="text" name="keterangan" class="form-control" placeholder="mis. Transfer BCA">
					</div>
					<button type="submit" class="btn btn-accent">Simpan Pembayaran</button>
				</form>
			</div>
		</div>
		<?php elseif ($sisa <= 0): ?>
		<div class="card"><div class="card-body text-center text-success"><i class="bi bi-check-circle fs-3"></i><div class="mt-2">Hutang ini sudah lunas.</div></div></div>
		<?php endif; ?>
	</div>
</div>
