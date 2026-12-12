<div class="page-header">
	<div>
		<h4><?= $produk ? 'Edit Produk' : 'Tambah Produk' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3">
				<div class="col-md-3">
					<label class="form-label">Kode Produk</label>
					<input type="text" class="form-control" value="<?= html_escape($kode) ?>" readonly>
				</div>
				<div class="col-md-9">
					<label class="form-label">Nama Produk</label>
					<input type="text" name="nama" class="form-control" value="<?= html_escape($produk->nama ?? set_value('nama')) ?>" required>
				</div>
				<div class="col-md-3">
					<label class="form-label">Jenis</label>
					<input type="text" name="jenis" class="form-control" placeholder="PCC / OPC / PPC" value="<?= html_escape($produk->jenis ?? set_value('jenis')) ?>">
				</div>
				<div class="col-md-3">
					<label class="form-label">Merek</label>
					<input type="text" name="merek" class="form-control" value="<?= html_escape($produk->merek ?? set_value('merek')) ?>">
				</div>
				<div class="col-md-3">
					<label class="form-label">Kemasan</label>
					<input type="text" name="kemasan" class="form-control" placeholder="Zak 40kg / Zak 50kg / Curah" value="<?= html_escape($produk->kemasan ?? set_value('kemasan')) ?>">
				</div>
				<div class="col-md-3">
					<label class="form-label">Satuan</label>
					<input type="text" name="satuan" class="form-control" value="<?= html_escape($produk->satuan ?? set_value('satuan', 'Zak')) ?>" required>
				</div>
				<div class="col-md-3">
					<label class="form-label">Harga Beli</label>
					<input type="number" step="0.01" min="0" name="harga_beli" class="form-control" value="<?= html_escape($produk->harga_beli ?? set_value('harga_beli')) ?>" required>
				</div>
				<div class="col-md-3">
					<label class="form-label">Harga Jual</label>
					<input type="number" step="0.01" min="0" name="harga_jual" class="form-control" value="<?= html_escape($produk->harga_jual ?? set_value('harga_jual')) ?>" required>
				</div>
				<div class="col-md-3">
					<label class="form-label">Stok Minimum</label>
					<input type="number" min="0" name="stok_minimum" class="form-control" value="<?= html_escape($produk->stok_minimum ?? set_value('stok_minimum', '0')) ?>">
				</div>
				<div class="col-12">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" name="status" id="status" <?= (!$produk || $produk->status === 'active') ? 'checked' : '' ?>>
						<label class="form-check-label" for="status">Aktif</label>
					</div>
				</div>
			</div>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('produk') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
