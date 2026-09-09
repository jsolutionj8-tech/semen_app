<div class="page-header">
	<div>
		<h4>Buat Stok Opname</h4>
		<div class="text-muted">Bandingkan saldo sistem dengan hasil hitung fisik, lalu terapkan selisihnya.</div>
	</div>
</div>

<div class="card mb-3">
	<div class="card-body">
		<form method="get" class="row g-2 align-items-end">
			<div class="col-sm-4">
				<label class="form-label">Pilih Gudang</label>
				<select name="gudang_id" class="form-select" onchange="this.form.submit()">
					<option value="">-- Pilih Gudang --</option>
					<?php foreach ($gudangs as $g): ?>
					<option value="<?= $g->id ?>" <?= (string) $gudang_id === (string) $g->id ? 'selected' : '' ?>><?= html_escape($g->nama) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</form>
	</div>
</div>

<?php if ($gudang_id): ?>
<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post" id="opnameForm">
			<input type="hidden" name="gudang_id" value="<?= (int) $gudang_id ?>">
			<div class="row g-3 mb-3">
				<div class="col-md-4">
					<label class="form-label">Tanggal Opname</label>
					<input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
				</div>
				<div class="col-12">
					<label class="form-label">Catatan</label>
					<textarea name="catatan" class="form-control" rows="2" placeholder="mis. Opname rutin akhir bulan"></textarea>
				</div>
			</div>

			<?php if (empty($produk_saldo)): ?>
			<div class="text-muted small py-3">Belum ada produk aktif untuk dihitung.</div>
			<?php else: ?>
			<div class="table-responsive">
				<table class="table align-middle" id="opnameTable">
					<thead>
						<tr>
							<th>Produk</th>
							<th class="text-end">Qty Sistem</th>
							<th style="width:140px;">Qty Fisik</th>
							<th class="text-end">Selisih</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($produk_saldo as $p): ?>
						<tr>
							<td>
								<?= html_escape($p->kode) ?> &mdash; <?= html_escape($p->nama) ?>
								<input type="hidden" name="produk_id[]" value="<?= $p->produk_id ?>">
								<input type="hidden" name="qty_sistem[]" value="<?= (int) $p->qty_sistem ?>">
							</td>
							<td class="text-end qty-sistem"><?= (int) $p->qty_sistem ?> <?= html_escape($p->satuan) ?></td>
							<td><input type="number" name="qty_fisik[]" class="form-control qty-fisik-input" min="0" value="<?= (int) $p->qty_sistem ?>" data-sistem="<?= (int) $p->qty_sistem ?>"></td>
							<td class="text-end selisih-cell">0</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan &amp; Terapkan Penyesuaian</button>
				<a href="<?= site_url('stok-opname') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
			<?php endif; ?>
		</form>
	</div>
</div>

<script>
(function () {
	var table = document.getElementById('opnameTable');
	if (!table) return;

	function recalc() {
		table.querySelectorAll('tbody tr').forEach(function (row) {
			var input   = row.querySelector('.qty-fisik-input');
			var sistem  = parseInt(input.dataset.sistem, 10) || 0;
			var fisik   = parseInt(input.value, 10);
			if (isNaN(fisik)) fisik = 0;
			var selisih = fisik - sistem;
			var cell = row.querySelector('.selisih-cell');
			cell.textContent = (selisih > 0 ? '+' : '') + selisih;
			cell.style.color = selisih === 0 ? '' : (selisih > 0 ? 'var(--bs-success)' : 'var(--bs-danger)');
		});
	}

	table.addEventListener('input', recalc);
	recalc();

	document.getElementById('opnameForm').addEventListener('submit', function (e) {
		if (!confirm('Terapkan penyesuaian stok sesuai hasil hitung fisik ini?')) {
			e.preventDefault();
		}
	});
})();
</script>
<?php endif; ?>
