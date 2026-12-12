<div class="page-header">
	<div>
		<h4>Hutang / Piutang Antar PT</h4>
		<div class="text-muted">Timbul otomatis dari transfer stok antar perusahaan. Pelunasan otomatis tercatat di kas kedua perusahaan.</div>
	</div>
</div>

<div class="row g-3 mb-3">
	<div class="col-md-6">
		<div class="card"><div class="card-body">
			<div class="text-muted small">Piutang <?= html_escape($current_user['company_nama']) ?> ke PT lain (belum lunas)</div>
			<div class="fs-4 fw-bold text-success"><?= format_rupiah($total['piutang']) ?></div>
		</div></div>
	</div>
	<div class="col-md-6">
		<div class="card"><div class="card-body">
			<div class="text-muted small">Hutang <?= html_escape($current_user['company_nama']) ?> ke PT lain (belum lunas)</div>
			<div class="fs-4 fw-bold text-danger"><?= format_rupiah($total['hutang']) ?></div>
		</div></div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-3">
				<input type="text" name="q" class="form-control" placeholder="Cari no. tagihan / transfer..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-sm-3">
				<select name="jenis" class="form-select">
					<option value="">Piutang & Hutang</option>
					<option value="piutang" <?= $jenis === 'piutang' ? 'selected' : '' ?>>Piutang (PT lain berhutang ke kita)</option>
					<option value="hutang" <?= $jenis === 'hutang' ? 'selected' : '' ?>>Hutang (kita berhutang ke PT lain)</option>
				</select>
			</div>
			<div class="col-sm-2">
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
						<th>No. Tagihan</th>
						<th>Jenis</th>
						<th>Lawan Transaksi</th>
						<th>No. Transfer</th>
						<th>Jatuh Tempo</th>
						<th class="text-end">Jumlah</th>
						<th class="text-end">Sisa</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($tagihan)): ?>
					<tr><td colspan="9" class="text-center text-muted py-4">Belum ada hutang/piutang antar PT.</td></tr>
				<?php else: foreach ($tagihan as $row):
					$sisa  = $row->jumlah - $row->jumlah_dibayar;
					$telat = $sisa > 0 && $row->jatuh_tempo < date('Y-m-d'); ?>
					<tr>
						<td><?= html_escape($row->no_tagihan) ?></td>
						<td>
							<?php if ($row->jenis === 'piutang'): ?>
							<span class="badge bg-success-subtle text-success">Piutang</span>
							<?php else: ?>
							<span class="badge bg-danger-subtle text-danger">Hutang</span>
							<?php endif; ?>
						</td>
						<td>
							<?php if ($row->jenis === 'piutang'): ?>
							<span class="badge bg-secondary-subtle text-secondary"><?= html_escape($row->company_tujuan_kode) ?></span> <?= html_escape($row->company_tujuan_nama) ?>
							<?php else: ?>
							<span class="badge bg-secondary-subtle text-secondary"><?= html_escape($row->company_asal_kode) ?></span> <?= html_escape($row->company_asal_nama) ?>
							<?php endif; ?>
						</td>
						<td><?= html_escape($row->no_transfer) ?></td>
						<td class="<?= $telat ? 'text-danger fw-semibold' : '' ?>"><?= format_tanggal($row->jatuh_tempo) ?></td>
						<td class="text-end"><?= format_rupiah($row->jumlah) ?></td>
						<td class="text-end fw-semibold"><?= format_rupiah($sisa) ?></td>
						<td><?= hutang_status_badge($row->status) ?></td>
						<td class="text-end"><a href="<?= site_url('tagihan-antar-pt/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
