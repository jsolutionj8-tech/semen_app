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
					<h6 class="mb-0 mt-2"><i class="bi bi-bank"></i> Rekening Bank</h6>
				</div>
				<div class="col-md-4">
					<label class="form-label">Nama Bank</label>
					<input type="text" name="nama_bank" class="form-control" maxlength="100" placeholder="mis. BCA / Mandiri / BRI" value="<?= html_escape($company->nama_bank ?? set_value('nama_bank')) ?>">
				</div>
				<div class="col-md-4">
					<label class="form-label">No. Rekening</label>
					<input type="text" name="no_rekening" class="form-control" maxlength="50" value="<?= html_escape($company->no_rekening ?? set_value('no_rekening')) ?>">
				</div>
				<div class="col-md-4">
					<label class="form-label">Nama Pemilik Rekening</label>
					<input type="text" name="nama_pemilik_rekening" class="form-control" maxlength="150" placeholder="Atas nama" value="<?= html_escape($company->nama_pemilik_rekening ?? set_value('nama_pemilik_rekening')) ?>">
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
