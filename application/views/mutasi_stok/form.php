<div class="page-header">
	<div>
		<h4><?= $mutasi ? 'Edit Mutasi Stok' : 'Buat Mutasi Stok' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3 mb-3">
				<div class="col-md-4">
					<label class="form-label">Gudang Asal</label>
					<select name="gudang_asal_id" class="form-select" required>
						<option value="">-- Pilih Gudang Asal --</option>
						<?php foreach ($gudangs as $g): ?>
						<option value="<?= $g->id ?>" <?= (isset($mutasi->gudang_asal_id) && (int) $mutasi->gudang_asal_id === (int) $g->id) ? 'selected' : '' ?>><?= html_escape($g->nama) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-4">
					<label class="form-label">Gudang Tujuan</label>
					<select name="gudang_tujuan_id" class="form-select" required>
						<option value="">-- Pilih Gudang Tujuan --</option>
						<?php foreach ($gudangs as $g): ?>
						<option value="<?= $g->id ?>" <?= (isset($mutasi->gudang_tujuan_id) && (int) $mutasi->gudang_tujuan_id === (int) $g->id) ? 'selected' : '' ?>><?= html_escape($g->nama) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-4">
					<label class="form-label">Tanggal</label>
					<input type="date" name="tanggal" class="form-control" value="<?= html_escape($mutasi->tanggal ?? date('Y-m-d')) ?>" required>
				</div>
				<div class="col-12">
					<label class="form-label">Catatan</label>
					<textarea name="catatan" class="form-control" rows="2"><?= html_escape($mutasi->catatan ?? '') ?></textarea>
				</div>
			</div>

			<h6 class="mb-2">Item Produk</h6>
			<div class="table-responsive">
				<table class="table align-middle mb-2" id="itemTable">
					<thead>
						<tr>
							<th style="min-width:220px;">Produk</th>
							<th style="width:140px;">Qty</th>
							<th style="width:40px;"></th>
						</tr>
					</thead>
					<tbody id="itemBody">
					<?php if (!empty($items)): foreach ($items as $item): ?>
						<tr class="item-row">
							<td>
								<select name="produk_id[]" class="form-select" required>
									<option value="">-- Pilih --</option>
									<?php foreach ($produks as $p): ?>
									<option value="<?= $p->id ?>" <?= (int) $p->id === (int) $item->produk_id ? 'selected' : '' ?>><?= html_escape($p->nama) ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="number" min="1" name="qty[]" class="form-control" value="<?= (int) $item->qty ?>" required></td>
							<td><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-x-lg"></i></button></td>
						</tr>
					<?php endforeach; endif; ?>
					</tbody>
				</table>
			</div>
			<button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="addRow"><i class="bi bi-plus-lg"></i> Tambah Item</button>

			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('mutasi-stok') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>

<template id="rowTemplate">
	<tr class="item-row">
		<td>
			<select name="produk_id[]" class="form-select" required>
				<option value="">-- Pilih --</option>
				<?php foreach ($produks as $p): ?>
				<option value="<?= $p->id ?>"><?= html_escape($p->nama) ?></option>
				<?php endforeach; ?>
			</select>
		</td>
		<td><input type="number" min="1" name="qty[]" class="form-control" value="1" required></td>
		<td><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-x-lg"></i></button></td>
	</tr>
</template>

<script>
(function () {
	var body = document.getElementById('itemBody');
	var tpl  = document.getElementById('rowTemplate');

	body.addEventListener('click', function (e) {
		var btn = e.target.closest('.remove-row');
		if (btn && body.querySelectorAll('.item-row').length > 1) {
			btn.closest('.item-row').remove();
		}
	});

	document.getElementById('addRow').addEventListener('click', function () {
		body.appendChild(tpl.content.cloneNode(true));
	});

	if (!body.querySelector('.item-row')) {
		document.getElementById('addRow').click();
	}
})();
</script>
