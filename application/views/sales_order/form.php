<div class="page-header">
	<div>
		<h4><?= !empty($so->id) ? 'Edit Order Penjualan' : 'Buat Order Penjualan' ?></h4>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post" id="soForm">
			<div class="row g-3 mb-3">
				<div class="col-md-4">
					<label class="form-label">Pelanggan</label>
					<select name="pelanggan_id" class="form-select" required>
						<option value="">-- Pilih Pelanggan --</option>
						<?php foreach ($pelanggans as $p): ?>
						<option value="<?= $p->id ?>" <?= (isset($so->pelanggan_id) && (int) $so->pelanggan_id === (int) $p->id) ? 'selected' : '' ?>><?= html_escape($p->nama) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-4">
					<label class="form-label">Gudang Sumber</label>
					<select name="gudang_id" class="form-select" required>
						<option value="">-- Pilih Gudang --</option>
						<?php foreach ($gudangs as $g): ?>
						<option value="<?= $g->id ?>" <?= (isset($so->gudang_id) && (int) $so->gudang_id === (int) $g->id) ? 'selected' : '' ?>><?= html_escape($g->nama) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-md-4">
					<label class="form-label">Tanggal</label>
					<input type="date" name="tanggal" class="form-control" value="<?= html_escape($so->tanggal ?? date('Y-m-d')) ?>" required>
				</div>
				<div class="col-md-4">
					<label class="form-label">Jenis Bayar</label>
					<?php $jb = $so->jenis_bayar ?? 'tunai'; ?>
					<select name="jenis_bayar" id="jenisBayar" class="form-select" required>
						<option value="tunai" <?= $jb === 'tunai' ? 'selected' : '' ?>>Tunai</option>
						<option value="transfer" <?= $jb === 'transfer' ? 'selected' : '' ?>>Transfer</option>
						<option value="kredit" <?= $jb === 'kredit' ? 'selected' : '' ?>>Kredit / Tempo</option>
					</select>
				</div>
				<?php if ($rekening): ?>
				<div class="col-md-8" id="rekeningBox"<?= $jb === 'tunai' ? ' hidden' : '' ?>>
					<label class="form-label">Rekening Tujuan Transfer <span class="text-muted small" id="rekOpsional"<?= $jb === 'kredit' ? '' : ' hidden' ?>>(opsional)</span></label>
					<select name="rekening_id" id="rekeningId" class="form-select"<?= $jb === 'transfer' ? ' required' : '' ?>>
						<option value="">-- Pilih Rekening --</option>
						<?php foreach ($rekening as $r): ?>
						<option value="<?= $r->id ?>" <?= (int) $r->id === $rekening_id ? 'selected' : '' ?>><?= html_escape($r->nama_bank . ' ' . $r->no_rekening . ($r->nama_pemilik ? ' a.n. ' . $r->nama_pemilik : '')) ?></option>
						<?php endforeach; ?>
					</select>
					<?php if (!$rekening_id && !empty($so->bank_no_rekening)): ?>
					<div class="form-text text-danger">Rekening sebelumnya (<?= html_escape($so->bank_nama . ' ' . $so->bank_no_rekening) ?>) sudah tidak ada di Master Perusahaan. Pilih ulang.</div>
					<?php endif; ?>
					<div class="form-text">Tercetak di invoice. Untuk Kredit, bila dikosongkan semua rekening perusahaan dicetak.</div>
				</div>
				<?php else: ?>
				<div class="col-12" id="rekeningBox"<?= $jb === 'transfer' ? '' : ' hidden' ?>>
					<div class="alert alert-warning mb-0">
						<i class="bi bi-exclamation-triangle"></i> Rekening bank perusahaan <strong><?= html_escape($current_user['company_nama']) ?></strong> belum diisi.
						Isi dulu di <strong>Pengguna &amp; Hak Akses &rarr; Master Perusahaan</strong> sebelum memakai jenis bayar Transfer.
					</div>
				</div>
				<?php endif; ?>
				<div class="col-md-4">
					<label class="form-label">No. PO Pelanggan <span class="text-muted small">(opsional)</span></label>
					<input type="text" name="no_po" class="form-control" maxlength="50" value="<?= html_escape($so->no_po ?? '') ?>">
				</div>
				<div class="col-md-4">
					<label class="form-label">Armada Pengiriman <span class="text-muted small">(opsional)</span></label>
					<select name="armada_id" class="form-select">
						<option value="">-- Tidak ada --</option>
						<?php foreach ($armadas as $a): ?>
						<option value="<?= $a->id ?>" <?= (isset($so->armada_id) && (int) $so->armada_id === (int) $a->id) ? 'selected' : '' ?>><?= html_escape($a->nama_kendaraan) ?> (<?= html_escape($a->nama_sopir) ?>)</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-12">
					<label class="form-label">Catatan</label>
					<textarea name="catatan" class="form-control" rows="2"><?= html_escape($so->catatan ?? '') ?></textarea>
				</div>
			</div>

			<h6 class="mb-2">Item Produk</h6>
			<div class="table-responsive">
				<table class="table align-middle mb-2" id="itemTable">
					<thead>
						<tr>
							<th style="min-width:220px;">Produk</th>
							<th style="width:120px;">Qty</th>
							<th style="width:160px;">Harga Jual</th>
							<th style="width:150px;">Diskon (Rp)</th>
							<th style="width:160px;" class="text-end">Total Harga</th>
							<th style="width:40px;"></th>
						</tr>
					</thead>
					<tbody id="itemBody">
					<?php if (!empty($items)): foreach ($items as $item): ?>
						<tr class="item-row">
							<td>
								<select name="produk_id[]" class="form-select produk-select" required>
									<option value="">-- Pilih --</option>
									<?php foreach ($produks as $p): ?>
									<option value="<?= $p->id ?>" data-harga="<?= $p->harga_jual ?>" <?= (int) $p->id === (int) $item->produk_id ? 'selected' : '' ?>><?= html_escape($p->nama) ?></option>
									<?php endforeach; ?>
								</select>
							</td>
							<td><input type="number" min="1" name="qty[]" class="form-control qty-input" value="<?= (int) $item->qty ?>" required></td>
							<td><input type="number" min="0" step="0.01" name="harga_jual[]" class="form-control harga-input" value="<?= $item->harga_jual ?>" required></td>
							<td><input type="number" min="0" step="0.01" name="diskon[]" class="form-control diskon-input" value="<?= (float) ($item->diskon ?? 0) ?>"></td>
							<td class="text-end subtotal-cell">&mdash;</td>
							<td><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-x-lg"></i></button></td>
						</tr>
					<?php endforeach; endif; ?>
					</tbody>
				</table>
			</div>
			<button type="button" class="btn btn-sm btn-outline-secondary mb-3" id="addRow"><i class="bi bi-plus-lg"></i> Tambah Item</button>
			<div class="row justify-content-end mb-4">
				<div class="col-md-5 col-lg-4">
					<table class="table table-sm mb-0">
						<tr><td>Sub Total</td><td class="text-end" id="sumSubtotal">Rp 0</td></tr>
						<tr><td>Diskon</td><td class="text-end" id="sumDiskon">Rp 0</td></tr>
						<tr>
							<td class="align-middle">
								<div class="d-flex align-items-center gap-2">PPN
									<div class="input-group input-group-sm" style="width:95px;">
										<input type="number" min="0" max="100" step="0.01" name="ppn_persen" id="ppnPersen" class="form-control" value="<?= (float) ($so->ppn_persen ?? 0) ?>">
										<span class="input-group-text">%</span>
									</div>
								</div>
							</td>
							<td class="text-end align-middle" id="sumPpn">Rp 0</td>
						</tr>
						<tr>
							<td class="align-middle">Biaya Lain-lain</td>
							<td><input type="number" min="0" step="0.01" name="biaya_lain" id="biayaLain" class="form-control form-control-sm text-end" value="<?= (float) ($so->biaya_lain ?? 0) ?>"></td>
						</tr>
						<tr class="fw-bold"><td>Total</td><td class="text-end" id="grandTotal">Rp 0</td></tr>
					</table>
				</div>
			</div>

			<div>
				<button type="submit" class="btn btn-accent">Simpan</button>
				<a href="<?= site_url('sales-order') ?>" class="btn btn-outline-secondary">Batal</a>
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
				<option value="<?= $p->id ?>" data-harga="<?= $p->harga_jual ?>"><?= html_escape($p->nama) ?></option>
				<?php endforeach; ?>
			</select>
		</td>
		<td><input type="number" min="1" name="qty[]" class="form-control qty-input" value="1" required></td>
		<td><input type="number" min="0" step="0.01" name="harga_jual[]" class="form-control harga-input" value="0" required></td>
		<td><input type="number" min="0" step="0.01" name="diskon[]" class="form-control diskon-input" value="0"></td>
		<td class="text-end subtotal-cell">&mdash;</td>
		<td><button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="bi bi-x-lg"></i></button></td>
	</tr>
</template>

<script>
(function () {
	var body = document.getElementById('itemBody');
	var tpl  = document.getElementById('rowTemplate');

	function formatRupiah(n) {
		return 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
	}

	function recalc() {
		var subtotal = 0, diskon = 0;
		body.querySelectorAll('.item-row').forEach(function (row) {
			var qty   = parseFloat(row.querySelector('.qty-input').value) || 0;
			var harga = parseFloat(row.querySelector('.harga-input').value) || 0;
			var disk  = parseFloat(row.querySelector('.diskon-input').value) || 0;
			row.querySelector('.subtotal-cell').textContent = formatRupiah(qty * harga - disk);
			subtotal += qty * harga;
			diskon   += disk;
		});
		var dpp   = subtotal - diskon;
		var ppn   = Math.round(dpp * (parseFloat(document.getElementById('ppnPersen').value) || 0) / 100);
		var biaya = parseFloat(document.getElementById('biayaLain').value) || 0;
		document.getElementById('sumSubtotal').textContent = formatRupiah(subtotal);
		document.getElementById('sumDiskon').textContent   = formatRupiah(diskon);
		document.getElementById('sumPpn').textContent      = formatRupiah(ppn);
		document.getElementById('grandTotal').textContent  = formatRupiah(dpp + ppn + biaya);
	}
	document.getElementById('ppnPersen').addEventListener('input', recalc);
	document.getElementById('biayaLain').addEventListener('input', recalc);

	body.addEventListener('change', function (e) {
		if (e.target.classList.contains('produk-select')) {
			var opt = e.target.selectedOptions[0];
			var row = e.target.closest('.item-row');
			if (opt && opt.dataset.harga) {
				row.querySelector('.harga-input').value = opt.dataset.harga;
			}
		}
		recalc();
	});
	body.addEventListener('input', recalc);

	body.addEventListener('click', function (e) {
		var btn = e.target.closest('.remove-row');
		if (btn) {
			if (body.querySelectorAll('.item-row').length > 1) {
				btn.closest('.item-row').remove();
				recalc();
			}
		}
	});

	document.getElementById('addRow').addEventListener('click', function () {
		var clone = tpl.content.cloneNode(true);
		body.appendChild(clone);
		recalc();
	});

	var jenisBayar = document.getElementById('jenisBayar');
	jenisBayar.addEventListener('change', function () {
		var jb  = jenisBayar.value;
		var rek = document.getElementById('rekeningId');
		document.getElementById('rekeningBox').hidden = rek ? jb === 'tunai' : jb !== 'transfer';
		if (rek) {
			rek.required = jb === 'transfer';
			document.getElementById('rekOpsional').hidden = jb !== 'kredit';
		}
	});

	if (!body.querySelector('.item-row')) {
		document.getElementById('addRow').click();
	}
	recalc();
})();
</script>
