<div class="page-header">
	<div>
		<h4><?= $supplier ? 'Edit Supplier' : 'Tambah Supplier' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3">
				<div class="col-md-3">
					<label class="form-label">Kode Supplier</label>
					<input type="text" class="form-control" value="<?= html_escape($kode) ?>" readonly>
				</div>
				<div class="col-md-9">
					<label class="form-label">Nama Supplier</label>
					<input type="text" name="nama" class="form-control" value="<?= html_escape($supplier->nama ?? set_value('nama')) ?>" required>
				</div>
				<div class="col-md-3">
					<label class="form-label">Tipe</label>
					<?php $tipe = $supplier->tipe ?? set_value('tipe', 'agen'); ?>
					<select name="tipe" class="form-select">
						<option value="pabrik" <?= $tipe === 'pabrik' ? 'selected' : '' ?>>Pabrik</option>
						<option value="agen" <?= $tipe === 'agen' ? 'selected' : '' ?>>Agen</option>
					</select>
				</div>
				<?php if ($lihat_telepon): ?>
				<div class="col-md-3">
					<label class="form-label">Telepon</label>
					<input type="text" name="telepon" class="form-control" value="<?= html_escape($supplier->telepon ?? set_value('telepon')) ?>">
				</div>
				<?php endif; ?>
				<div class="<?= $lihat_telepon ? 'col-md-6' : 'col-md-9' ?>">
					<label class="form-label">Contact Person</label>
					<input type="text" name="contact_person" class="form-control" value="<?= html_escape($supplier->contact_person ?? set_value('contact_person')) ?>">
				</div>
				<div class="col-12">
					<label class="form-label">Alamat</label>
					<textarea name="alamat" class="form-control" rows="3"><?= html_escape($supplier->alamat ?? set_value('alamat')) ?></textarea>
				</div>
				<div class="col-12">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="status" id="status" <?= (!$supplier || $supplier->status === 'active') ? 'checked' : '' ?>>
						<label class="form-check-label" for="status">Aktif</label>
					</div>
				</div>
			</div>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('supplier') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
