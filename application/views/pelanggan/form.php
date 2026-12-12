<div class="page-header">
	<div>
		<h4><?= $pelanggan ? 'Edit Pelanggan' : 'Tambah Pelanggan' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3">
				<div class="col-md-3">
					<label class="form-label">Kode Pelanggan</label>
					<input type="text" class="form-control" value="<?= html_escape($kode) ?>" readonly>
				</div>
				<div class="col-md-9">
					<label class="form-label">Nama Pelanggan</label>
					<input type="text" name="nama" class="form-control" value="<?= html_escape($pelanggan->nama ?? set_value('nama')) ?>" required>
				</div>
				<div class="col-md-3">
					<label class="form-label">Tipe</label>
					<?php $tipe = $pelanggan->tipe ?? set_value('tipe', 'toko'); ?>
					<select name="tipe" class="form-select">
						<option value="toko" <?= $tipe === 'toko' ? 'selected' : '' ?>>Toko Bangunan</option>
						<option value="proyek" <?= $tipe === 'proyek' ? 'selected' : '' ?>>Proyek</option>
						<option value="perorangan" <?= $tipe === 'perorangan' ? 'selected' : '' ?>>Perorangan</option>
					</select>
				</div>
				<div class="col-md-3">
					<label class="form-label">Telepon</label>
					<input type="text" name="telepon" class="form-control" value="<?= html_escape($pelanggan->telepon ?? set_value('telepon')) ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label">Contact Person</label>
					<input type="text" name="contact_person" class="form-control" value="<?= html_escape($pelanggan->contact_person ?? set_value('contact_person')) ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label">Limit Kredit</label>
					<input type="number" step="0.01" min="0" name="limit_kredit" class="form-control" value="<?= html_escape($pelanggan->limit_kredit ?? set_value('limit_kredit', '0')) ?>">
				</div>
				<div class="col-12">
					<label class="form-label">Alamat</label>
					<textarea name="alamat" class="form-control" rows="3"><?= html_escape($pelanggan->alamat ?? set_value('alamat')) ?></textarea>
				</div>
				<div class="col-12">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="status" id="status" <?= (!$pelanggan || $pelanggan->status === 'active') ? 'checked' : '' ?>>
						<label class="form-check-label" for="status">Aktif</label>
					</div>
				</div>
			</div>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('pelanggan') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
