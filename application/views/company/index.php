<div class="page-header">
	<div>
		<h4>Master Perusahaan</h4>
		<div class="text-muted">Badan usaha yang memakai aplikasi ini. Kode dipakai sebagai awalan nomor dokumen (mis. MBI/SO/2612/0001).</div>
	</div>
	<?php if (has_permission('company', 'add')): ?>
	<a href="<?= site_url('company/add') ?>" class="btn btn-accent"><i class="bi bi-plus-lg"></i> Tambah Perusahaan</a>
	<?php endif; ?>
</div>

<div class="card">
	<div class="card-body">
		<form method="get" class="row g-2 mb-3">
			<div class="col-sm-4">
				<input type="text" name="q" class="form-control" placeholder="Cari kode / nama..." value="<?= html_escape($keyword) ?>">
			</div>
			<div class="col-auto">
				<button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search"></i> Cari</button>
			</div>
		</form>

		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead>
					<tr>
						<th>Kode</th>
						<th>Nama Singkat</th>
						<th>Nama Lengkap</th>
						<th>Telepon</th>
						<th>NPWP</th>
						<th>Rekening Bank</th>
						<th>Status</th>
						<th class="text-end">Aksi</th>
					</tr>
				</thead>
				<tbody>
				<?php if (empty($companies)): ?>
					<tr><td colspan="8" class="text-center text-muted py-4">Belum ada data perusahaan.</td></tr>
				<?php else: foreach ($companies as $row): ?>
					<tr>
						<td><span class="badge bg-secondary-subtle text-secondary"><?= html_escape($row->kode) ?></span></td>
						<td class="fw-semibold"><?= html_escape($row->nama) ?></td>
						<td><?= $row->nama_lengkap ? html_escape($row->nama_lengkap) : '<span class="text-muted fst-italic">belum diisi</span>' ?></td>
						<td><?= html_escape($row->telepon) ?></td>
						<td><?= html_escape($row->npwp) ?></td>
						<td>
							<?php if (!empty($rekening[$row->id])): foreach ($rekening[$row->id] as $r): ?>
							<div><?= html_escape($r->nama_bank) ?> <span class="fw-semibold"><?= html_escape($r->no_rekening) ?></span></div>
							<?php if ($r->nama_pemilik): ?><div class="small text-muted mb-1">a.n. <?= html_escape($r->nama_pemilik) ?></div><?php endif; ?>
							<?php endforeach; else: ?><span class="text-muted">-</span><?php endif; ?>
						</td>
						<td><?= status_badge($row->status) ?></td>
						<td class="text-end">
							<?php if (has_permission('company', 'edit')): ?>
							<a href="<?= site_url('company/edit/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
