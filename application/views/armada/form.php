<div class="page-header">
	<div>
		<h4><?= $armada ? 'Edit Armada' : 'Tambah Armada' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3">
				<div class="col-md-3">
					<label class="form-label">Kode Armada</label>
					<input type="text" class="form-control" value="<?= html_escape($kode) ?>" readonly>
				</div>
				<div class="col-md-9">
					<label class="form-label">Nama Kendaraan</label>
					<input type="text" name="nama_kendaraan" class="form-control" value="<?= html_escape($armada->nama_kendaraan ?? set_value('nama_kendaraan')) ?>" required>
				</div>
				<div class="col-md-6">
					<label class="form-label">Plat Nomor</label>
					<input type="text" name="plat_nomor" class="form-control" value="<?= html_escape($armada->plat_nomor ?? set_value('plat_nomor')) ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label">Nama Sopir</label>
					<input type="text" name="nama_sopir" class="form-control" value="<?= html_escape($armada->nama_sopir ?? set_value('nama_sopir')) ?>">
				</div>
				<div class="col-md-6">
					<label class="form-label">No. HP Sopir</label>
					<input type="text" name="no_hp_sopir" class="form-control" value="<?= html_escape($armada->no_hp_sopir ?? set_value('no_hp_sopir')) ?>">
				</div>
				<div class="col-12">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="status" id="status" <?= (!$armada || $armada->status === 'active') ? 'checked' : '' ?>>
						<label class="form-check-label" for="status">Aktif</label>
					</div>
				</div>
			</div>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('armada') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
