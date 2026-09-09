<div class="page-header">
	<div>
		<h4>Catat Transaksi Kas</h4>
		<div class="text-muted">Untuk transaksi manual (mis. modal, biaya operasional). Penjualan tunai dan pembayaran piutang/hutang tercatat otomatis.</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3">
				<div class="col-md-4">
					<label class="form-label">Tipe</label>
					<select name="tipe" id="tipeSelect" class="form-select" required>
						<option value="masuk">Kas Masuk</option>
						<option value="keluar">Kas Keluar</option>
					</select>
				</div>
				<div class="col-md-4">
					<label class="form-label">Kategori</label>
					<select name="kategori" id="kategoriSelect" class="form-select" required>
						<optgroup label="Masuk" class="opt-masuk">
							<option value="modal">Setor Modal</option>
							<option value="lainnya">Lainnya (Masuk)</option>
						</optgroup>
						<optgroup label="Keluar" class="opt-keluar">
							<option value="operasional">Biaya Operasional</option>
							<option value="lainnya">Lainnya (Keluar)</option>
						</optgroup>
					</select>
				</div>
				<div class="col-md-4">
					<label class="form-label">Tanggal</label>
					<input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
				</div>
				<div class="col-md-6">
					<label class="form-label">Jumlah</label>
					<input type="number" step="0.01" min="0.01" name="jumlah" class="form-control" required>
				</div>
				<div class="col-12">
					<label class="form-label">Keterangan</label>
					<input type="text" name="keterangan" class="form-control" placeholder="mis. Bayar listrik toko bulan September">
				</div>
			</div>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('kas') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>

<script>
(function () {
	var tipeSelect = document.getElementById('tipeSelect');
	var kategoriSelect = document.getElementById('kategoriSelect');

	function sync() {
		var tipe = tipeSelect.value;
		kategoriSelect.querySelectorAll('optgroup').forEach(function (og) {
			var show = og.classList.contains('opt-' + tipe);
			og.hidden = !show;
			og.querySelectorAll('option').forEach(function (opt) { opt.disabled = !show; });
		});
		var firstVisible = kategoriSelect.querySelector('optgroup.opt-' + tipe + ' option');
		if (firstVisible) kategoriSelect.value = firstVisible.value;
	}

	tipeSelect.addEventListener('change', sync);
	sync();
})();
</script>
