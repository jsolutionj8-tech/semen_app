<?php
	$v = function ($field, $default = '') use ($transfer) {
		if ($transfer && isset($transfer->$field)) return $transfer->$field;
		$post = set_value($field);
		return $post !== '' ? $post : $default;
	};
?>
<div class="page-header">
	<div>
		<h4><?= $transfer ? 'Edit Transfer Antar PT' : 'Buat Transfer Antar PT' ?></h4>
		<div class="text-muted">Stok dikirim dari <strong><?= html_escape($current_user['company_nama']) ?></strong>. Setelah diproses, otomatis tercatat piutang bagi pengirim dan hutang bagi penerima.</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3 mb-3">
				<div class="col-md-6">
					<div class="border rounded p-3 h-100">
						<div class="small text-muted text-uppercase fw-semibold mb-2">Dari</div>
						<div class="mb-2"><span class="badge bg-secondary-subtle text-secondary"><?= html_escape($current_user['company_kode']) ?></span> <strong><?= html_escape($current_user['company_nama']) ?></strong></div>
						<label class="form-label">Gudang Asal</label>
						<select name="gudang_asal_id" class="form-select" required>
							<option value="">-- Pilih Gudang --</option>
							<?php foreach ($gudangs as $g): ?>
							<option value="<?= $g->id ?>" <?= (int) $v('gudang_asal_id') === (int) $g->id ? 'selected' : '' ?>><?= html_escape($g->nama) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<div class="col-md-6">
					<div class="border rounded p-3 h-100">
						<div class="small text-muted text-uppercase fw-semibold mb-2">Ke</div>
						<label class="form-label">Perusahaan Tujuan</label>
						<select name="company_tujuan_id" class="form-select mb-2" required>
							<option value="">-- Pilih Perusahaan --</option>
							<?php foreach ($companies as $c): ?>
							<option value="<?= $c->id ?>" <?= (int) $v('company_tujuan_id') === (int) $c->id ? 'selected' : '' ?>><?= html_escape($c->kode . ' - ' . $c->nama) ?></option>
							<?php endforeach; ?>
						</select>
						<label class="form-label">Gudang Tujuan</label>
						<select name="gudang_tujuan_id" class="form-select" required>
							<option value="">-- Pilih Gudang --</option>
							<?php foreach ($gudangs as $g): ?>
							<option value="<?= $g->id ?>" <?= (int) $v('gudang_tujuan_id') === (int) $g->id ? 'selected' : '' ?>><?= html_escape($g->nama) ?></option>
							<?php endforeach; ?>
						</select>
						<div class="form-text">Boleh gudang yang sama (stok hanya berpindah kepemilikan).</div>
					</div>
				</div>
				<div class="col-md-4">
					<label class="form-label">Tanggal</label>
					<input type="date" name="tanggal" class="form-control" value="<?= html_escape($v('tanggal', date('Y-m-d'))) ?>" required>
				</div>
				<div class="col-md-4">
					<label class="form-label">Jatuh Tempo Pelunasan</label>
					<div class="input-group">
						<input type="number" min="0" name="jatuh_tempo_hari" class="form-control" value="<?= (int) $v('jatuh_tempo_hari', 30) ?>" required>
						<span class="input-group-text">hari</span>
					</div>
				</div>
				<div class="col-12">
					<label class="form-label">Catatan</label>
					<textarea name="catatan" class="form-control" rows="2"><?= html_escape($v('catatan')) ?></textarea>
				</div>
			</div>

			<h6 class="mb-2">Item Produk</h6>
			<div class="table-responsive">
				<table class="table align-middle mb-2">
					<thead>
						<tr>
							<th style="min-width:220px;">Produk</th>
							<th style="width:120px;">Qty</th>
							<th style="width:180px;">Harga Transfer</th>
							<th style="width:160px;" class="text-end">Subtotal</th>
							<th style="width:40px;"></th>
						</tr>
					</thead>
					<tbody id="itemBody">
					<?php foreach ($items as $item): ?>
						<tr class="item-row">
							<td>
								<select name="produk_id[]" class="form-select produk-select" required>
									<option value="">-- Pilih --</option>
									<?php foreach ($produks as $p): ?>
									<option value="<?= $p->id ?>" data-harga="<?= (float) $p->harga_beli ?>" <?= (int) $p->id === (int) $item->produk_id ? 'selected' : '' ?>><?= html_escape($p->nama) ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="number" min="1" name="qty[]" class="form-control qty-input" value="<?= (int) $item->qty ?>" required></td>
							<td><input type="number" min="0" step="0.01" name="harga[]" class="form-control harga-input" value="<?= (float) $item->harga ?>" required></td>
							<td class="text-end subtotal">-</td>
							<td><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-x-lg"></i></button></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr>
							<th colspan="3" class="text-end">Total Nilai Transfer</th>
							<th class="text-end" id="grandTotal">-</th>
							<th></th>
						</tr>
					</tfoot>
				</table>
			</div>
			<button type="button" class="btn btn-sm btn-outline-secondary mb-1" id="addRow"><i class="bi bi-plus-lg"></i> Tambah Item</button>
			<div class="form-text mb-3">Harga terisi otomatis dari harga beli produk; bisa diubah sesuai kesepakatan antar PT.</div>

			<div class="mt-4">
				<button type="submit" class="btn btn-accent">Simpan Draft</button>
				<a href="<?= site_url('transfer-antar-pt') ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>

<template id="rowTemplate">
	<tr class="item-row">
		<td>
			<select name="produk_id[]" class="form-select produk-select" required>
				<option value="">-- Pilih --</option>
				<?php foreach ($produks as $p): ?>
				<option value="<?= $p->id ?>" data-harga="<?= (float) $p->harga_beli ?>"><?= html_escape($p->nama) ?></option>
				<?php endforeach; ?>
			</select>
		</td>
		<td><input type="number" min="1" name="qty[]" class="form-control qty-input" value="1" required></td>
		<td><input type="number" min="0" step="0.01" name="harga[]" class="form-control harga-input" value="0" required></td>
		<td class="text-end subtotal">-</td>
		<td><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-x-lg"></i></button></td>
	</tr>
</template>

<script>
(function () {
	var body = document.getElementById('itemBody');
	var tpl  = document.getElementById('rowTemplate');
	var fmt  = function (n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };

	function hitung() {
		var total = 0;
		body.querySelectorAll('.item-row').forEach(function (tr) {
			var sub = (parseFloat(tr.querySelector('.qty-input').value) || 0) * (parseFloat(tr.querySelector('.harga-input').value) || 0);
			tr.querySelector('.subtotal').textContent = fmt(sub);
			total += sub;
		});
		document.getElementById('grandTotal').textContent = fmt(total);
	}

	body.addEventListener('click', function (e) {
		var btn = e.target.closest('.remove-row');
		if (btn && body.querySelectorAll('.item-row').length > 1) {
			btn.closest('.item-row').remove();
			hitung();
		}
	});
	body.addEventListener('change', function (e) {
		if (e.target.classList.contains('produk-select')) {
			var opt = e.target.selectedOptions[0];
			e.target.closest('tr').querySelector('.harga-input').value = opt ? (opt.dataset.harga || 0) : 0;
		}
		hitung();
	});
	body.addEventListener('input', hitung);

	document.getElementById('addRow').addEventListener('click', function () {
		body.appendChild(tpl.content.cloneNode(true));
		hitung();
	});

	if (!body.querySelector('.item-row')) {
		document.getElementById('addRow').click();
	}
	hitung();
})();
</script>
