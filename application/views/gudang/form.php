<div class="page-header">
	<div>
		<h4><?= $gudang ? 'Edit Gudang' : 'Tambah Gudang' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3">
				<div class="col-md-6">
					<label class="form-label">Nama Gudang</label>
					<input type="text" name="nama" class="form-control" value="<?= html_escape($gudang->nama ?? set_value('nama')) ?>" required>
				</div>
				<div class="col-md-6">
					<label class="form-label">Penanggung Jawab</label>
					<input type="text" name="penanggung_jawab" class="form-control" value="<?= html_escape($gudang->penanggung_jawab ?? set_value('penanggung_jawab')) ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label">Telepon</label>
					<input type="text" name="telepon" class="form-control" value="<?= html_escape($gudang->telepon ?? set_value('telepon')) ?>">
				</div>
				<div class="col-12">
					<label class="form-label">Alamat</label>
					<textarea name="alamat" class="form-control" rows="3"><?= html_escape($gudang->alamat ?? set_value('alamat')) ?></textarea>
				</div>
				<div class="col-12">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="status" id="status" <?= (!$gudang || $gudang->status === 'active') ? 'checked' : '' ?>>
						<label class="form-check-label" for="status">Aktif</label>
					</div>
				</div>
			</div>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('gudang') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
