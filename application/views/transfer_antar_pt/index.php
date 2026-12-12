<div class="page-header">
	<div>
		<h4>Transfer Antar PT</h4>
		<div class="text-muted">Pemindahan stok dari <strong><?= html_escape($current_user['company_nama']) ?></strong> ke perusahaan lain (dan transfer yang masuk dari perusahaan lain).</div>
	</div>
	<?php if (has_permission('transfer_antar_pt', 'add')): ?>
	<a href="<?= site_url('transfer-antar-pt/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Buat Transfer</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-3">
				<input type="text" name="q" class="form-control" placeholder="Cari no. transfer..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-sm-3">
				<select name="arah" class="form-select">
					<option value="">Keluar & Masuk</option>
					<option value="keluar" <?= $arah === 'keluar' ? 'selected' : '' ?>>Keluar (kita kirim)</option>
					<option value="masuk" <?= $arah === 'masuk' ? 'selected' : '' ?>>Masuk (kita terima)</option>
				</select>
			</div>
			<div class="col-sm-2">
				<select name="status" class="form-select">
					<option value="">Semua Status</option>
					<?php foreach (array('draft','selesai','batal') as $s): ?>
					<option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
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
						<th>No. Transfer</th>
						<th>Tanggal</th>
						<th>Arah</th>
						<th>Dari</th>
						<th>Ke</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($transfer)): ?>
					<tr><td colspan="7" class="text-center text-muted py-4">Belum ada transfer antar PT.</td></tr>
				<?php else: foreach ($transfer as $row):
					$keluar = (int) $row->company_asal_id === (int) $current_user['company_id']; ?>
					<tr>
						<td><?= html_escape($row->no_transfer) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td>
							<?php if ($keluar): ?>
							<span class="badge bg-warning-subtle text-warning-emphasis"><i class="bi bi-box-arrow-up-right"></i> Keluar</span>
							<?php else: ?>
							<span class="badge bg-info-subtle text-info-emphasis"><i class="bi bi-box-arrow-in-down-left"></i> Masuk</span>
							<?php endif; ?>
						</td>
						<td><span class="badge bg-secondary-subtle text-secondary"><?= html_escape($row->company_asal_kode) ?></span> <?= html_escape($row->gudang_asal_nama) ?></td>
						<td><span class="badge bg-secondary-subtle text-secondary"><?= html_escape($row->company_tujuan_kode) ?></span> <?= html_escape($row->gudang_tujuan_nama) ?></td>
						<td><?= so_status_badge($row->status) ?></td>
						<td class="text-end"><a href="<?= site_url('transfer-antar-pt/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
