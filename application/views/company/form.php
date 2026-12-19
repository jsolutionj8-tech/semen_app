<div class="page-header">
	<div>
		<h4><?= $company ? 'Edit Perusahaan' : 'Tambah Perusahaan' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3">
				<div class="col-md-2">
					<label class="form-label">Kode</label>
					<input type="text" name="kode" class="form-control text-uppercase" maxlength="5" value="<?= html_escape($company->kode ?? set_value('kode')) ?>" required>
					<div class="form-text">Maks. 5 huruf/angka.</div>
				</div>
				<div class="col-md-4">
					<label class="form-label">Nama Singkat</label>
					<input type="text" name="nama" class="form-control" placeholder="mis. PT ANS" value="<?= html_escape($company->nama ?? set_value('nama')) ?>" required>
					<div class="form-text">Tampil di menu & dropdown ganti perusahaan.</div>
				</div>
				<div class="col-md-6">
					<label class="form-label">Nama Lengkap</label>
					<input type="text" name="nama_lengkap" class="form-control" placeholder="Nama resmi badan usaha" value="<?= html_escape($company->nama_lengkap ?? set_value('nama_lengkap')) ?>">
					<div class="form-text">Dipakai di kop invoice, surat jalan & laporan.</div>
				</div>
				<div class="col-md-4">
					<label class="form-label">Telepon</label>
					<input type="text" name="telepon" class="form-control" value="<?= html_escape($company->telepon ?? set_value('telepon')) ?>">
				</div>
				<div class="col-md-4">
					<label class="form-label">Email</label>
					<input type="email" name="email" class="form-control" value="<?= html_escape($company->email ?? set_value('email')) ?>">
				</div>
				<div class="col-md-4">
					<label class="form-label">NPWP</label>
					<input type="text" name="npwp" class="form-control" value="<?= html_escape($company->npwp ?? set_value('npwp')) ?>">
				</div>
				<div class="col-12">
					<label class="form-label">Alamat</label>
					<textarea name="alamat" class="form-control" rows="3"><?= html_escape($company->alamat ?? set_value('alamat')) ?></textarea>
				</div>
				<div class="col-12">
					<h6 class="mb-1 mt-2"><i class="bi bi-bank"></i> Rekening Bank</h6>
					<div class="form-text mb-2">Bisa lebih dari satu. Rekening tujuan dipilih saat membuat order penjualan.</div>
					<div id="rekList">
						<?php foreach ($rekening as $r): ?>
						<div class="row g-2 mb-2 rek-row">
							<input type="hidden" name="rek_id[]" value="<?= (int) $r->id ?>">
							<div class="col-md-3"><input type="text" name="rek_bank[]" class="form-control" maxlength="100" placeholder="Nama bank, mis. BCA" aria-label="Nama Bank" value="<?= html_escape($r->nama_bank) ?>"></div>
							<div class="col-md-4"><input type="text" name="rek_no[]" class="form-control" maxlength="50" placeholder="No. rekening" aria-label="No. Rekening" value="<?= html_escape($r->no_rekening) ?>"></div>
							<div class="col-md-4"><input type="text" name="rek_pemilik[]" class="form-control" maxlength="150" placeholder="Nama pemilik (atas nama)" aria-label="Nama Pemilik Rekening" value="<?= html_escape($r->nama_pemilik) ?>"></div>
							<div class="col-md-1"><button type="button" class="btn btn-outline-danger hapus-rek" title="Hapus rekening"><i class="bi bi-x-lg"></i></button></div>
						</div>
						<?php endforeach; ?>
					</div>
					<button type="button" class="btn btn-sm btn-outline-secondary" id="tambahRek"><i class="bi bi-plus-lg"></i> Tambah Rekening</button>
				</div>
				<div class="col-12">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="status" id="status" <?= (!$company || $company->status === 'active') ? 'checked' : '' ?>>
						<label class="form-check-label" for="status">Aktif</label>
					</div>
				</div>
			</div>
			<?php if ($company): ?>
			<div class="alert alert-warning small mt-3 mb-0">
				<i class="bi bi-info-circle"></i> Mengubah kode hanya berlaku untuk dokumen baru; nomor dokumen yang sudah terbit tidak berubah.
			</div>
			<?php endif; ?>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('company') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>

<script>
(function () {
	var list = document.getElementById('rekList');

	function kosongkan(row) {
		row.querySelectorAll('input').forEach(function (i) { i.value = i.type === 'hidden' ? '0' : ''; });
	}

	document.getElementById('tambahRek').addEventListener('click', function () {
		var row = list.querySelector('.rek-row').cloneNode(true);
		kosongkan(row);
		list.appendChild(row);
		row.querySelector('[name="rek_bank[]"]').focus();
	});

	list.addEventListener('click', function (e) {
		var btn = e.target.closest('.hapus-rek');
		if (!btn) return;
		var row = btn.closest('.rek-row');
		if (list.querySelectorAll('.rek-row').length > 1) row.remove();
		else kosongkan(row);
	});
})();
</script>
