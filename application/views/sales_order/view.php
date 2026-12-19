<?php
$total_qty = $total_kirim = 0;
foreach ($items as $item)
{
	$total_qty   += $item->qty;
	$total_kirim += $item->qty_kirim;
}
$total_sisa = $total_qty - $total_kirim;
$bisa_kirim = $so->status === 'selesai' && $total_sisa > 0 && has_permission('surat_jalan', 'add');
$bisa_tutup = $so->status === 'selesai' && $total_sisa > 0 && has_permission('approval_penjualan', 'edit');
?>
<div class="page-header">
	<div>
		<h4><?= html_escape($so->no_so) ?> <?= so_status_badge($so->status) ?><?php if ($so->status === 'selesai'): ?> <?= kirim_status_badge($total_qty, $total_kirim) ?><?php endif; ?></h4>
		<div class="text-muted"><?= format_tanggal($so->tanggal) ?> &middot; <?= html_escape($so->pelanggan_nama) ?> &middot; <span class="text-capitalize"><?= html_escape($so->jenis_bayar) ?></span><?php if ($so->bank_no_rekening): ?><?= $so->jenis_bayar === 'kredit' ? ', transfer' : '' ?> ke <?= html_escape($so->bank_nama . ' ' . $so->bank_no_rekening) ?><?= $so->bank_atas_nama ? ' a.n. ' . html_escape($so->bank_atas_nama) : '' ?><?php endif; ?> &middot; dari <?= html_escape($so->gudang_nama) ?></div>
	</div>
	<div>
		<?php if ($so->status === 'draft' && has_permission('sales_order', 'edit')): ?>
		<a href="<?= site_url('sales-order/edit/' . $so->id) ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Edit</a>
		<?php endif; ?>
		<?php if ($so->status === 'draft' && has_permission('approval_penjualan', 'edit')): ?>
		<form action="<?= site_url('sales-order/proses/' . $so->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Approve order ini? Order tidak bisa diubah lagi. Stok baru berkurang saat surat jalan dibuat.');">
			<button type="submit" class="btn btn-accent"><i class="bi bi-check2-circle"></i> Approve</button>
		</form>
		<?php endif; ?>
		<?php if ($so->status === 'draft' && has_permission('sales_order', 'edit')): ?>
		<form action="<?= site_url('sales-order/batal/' . $so->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Batalkan order ini?');">
			<button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Batalkan</button>
		</form>
		<?php endif; ?>
		<?php if ($so->status !== 'batal'): ?>
		<a href="<?= site_url('sales-order/cetak-invoice/' . $so->id) ?>" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-receipt"></i> Cetak Invoice</a>
		<?php endif; ?>
		<?php if ($bisa_kirim): ?>
		<button type="button" class="btn btn-accent" data-bs-toggle="modal" data-bs-target="#modalSuratJalan"><i class="bi bi-truck"></i> Buat Surat Jalan</button>
		<?php endif; ?>
		<?php if ($bisa_tutup): ?>
		<button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalTutupSisa"><i class="bi bi-x-octagon"></i> Tutup Sisa Order</button>
		<?php endif; ?>
		<?php if ($so->status === 'selesai' && $total_kirim > 0): ?>
		<?php if (has_permission('retur_penjualan', 'add')): ?>
		<a href="<?= site_url('retur-penjualan/add/' . $so->id) ?>" class="btn btn-outline-danger"><i class="bi bi-arrow-return-left"></i> Buat Retur</a>
		<?php endif; ?>
		<?php endif; ?>
	</div>
</div>

<?php if ($so->status === 'draft'): ?>
<div class="alert alert-info py-2 small"><i class="bi bi-hourglass-split"></i> Menunggu approval. Invoice sudah bisa dicetak; surat jalan bisa dibuat setelah order di-approve.</div>
<?php elseif ($so->status === 'selesai' && $so->approved_at): ?>
<div class="alert alert-success py-2 small"><i class="bi bi-check2-circle"></i> Di-approve<?= $so->diapprove_oleh ? ' oleh <strong>' . html_escape($so->diapprove_oleh) . '</strong>' : '' ?> pada <?= format_tanggal($so->approved_at, true) ?>.</div>
<?php endif; ?>

<?php if ($so->ditutup_at): ?>
<div class="alert alert-warning py-2 small"><i class="bi bi-x-octagon"></i> Sisa order ditutup<?= $so->ditutup_oleh ? ' oleh <strong>' . html_escape($so->ditutup_oleh) . '</strong>' : '' ?> pada <?= format_tanggal($so->ditutup_at, true) ?><?= $so->alasan_tutup ? ': ' . html_escape($so->alasan_tutup) : '' ?>.</div>
<?php endif; ?>

<div class="card mb-3">
	<div class="card-body">
		<?php if ($so->no_po): ?><div class="small text-muted mb-2"><strong>No. PO Pelanggan:</strong> <?= html_escape($so->no_po) ?></div><?php endif; ?>
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<thead>
					<tr>
						<th>Produk</th>
						<th class="text-end">Qty</th>
						<th class="text-end">Dikirim</th>
						<th class="text-end">Sisa</th>
						<th class="text-end">Diretur</th>
						<th class="text-end">Harga Jual</th>
						<th class="text-end">Diskon</th>
						<th class="text-end">Total Harga</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($items as $item): ?>
					<tr>
						<td><?= html_escape($item->produk_nama) ?></td>
						<td class="text-end"><?= (int) $item->qty ?> <?= html_escape($item->satuan) ?><?php if ($item->qty_tutup > 0): ?><div class="small text-muted">dari <?= $item->qty + $item->qty_tutup ?>, <?= (int) $item->qty_tutup ?> ditutup</div><?php endif; ?></td>
						<td class="text-end"><?= (int) $item->qty_kirim ?></td>
						<td class="text-end"><?= $so->status === 'batal' ? '-' : $item->qty - $item->qty_kirim ?></td>
						<td class="text-end"><?= (int) $item->qty_retur ?></td>
						<td class="text-end"><?= format_rupiah($item->harga_jual) ?></td>
						<td class="text-end"><?= (float) $item->diskon ? format_rupiah($item->diskon) : '-' ?></td>
						<td class="text-end"><?= format_rupiah($item->qty * $item->harga_jual - $item->diskon) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr><td colspan="7" class="text-end">Sub Total</td><td class="text-end"><?= format_rupiah($rincian['subtotal']) ?></td></tr>
					<tr><td colspan="7" class="text-end">Diskon</td><td class="text-end"><?= format_rupiah($rincian['diskon']) ?></td></tr>
					<tr><td colspan="7" class="text-end">PPN (<?= rtrim(rtrim(number_format($rincian['ppn_persen'], 2, ',', ''), '0'), ',') ?>%)</td><td class="text-end"><?= format_rupiah($rincian['ppn']) ?></td></tr>
					<tr><td colspan="7" class="text-end">Biaya Lain-lain</td><td class="text-end"><?= format_rupiah($rincian['biaya_lain']) ?></td></tr>
					<tr><th colspan="7" class="text-end">Total</th><th class="text-end"><?= format_rupiah($rincian['total']) ?></th></tr>
				</tfoot>
			</table>
		</div>
		<?php if (!empty($so->catatan)): ?>
		<div class="mt-3 text-muted small"><strong>Catatan:</strong> <?= nl2br(html_escape($so->catatan)) ?></div>
		<?php endif; ?>
		<?php if (!empty($so->nama_kendaraan)): ?>
		<div class="mt-2 text-muted small"><strong>Armada:</strong> <?= html_escape($so->nama_kendaraan) ?> (<?= html_escape($so->plat_nomor) ?>) &mdash; sopir <?= html_escape($so->nama_sopir) ?></div>
		<?php endif; ?>
	</div>
</div>

<?php if (!empty($surat_jalan)): ?>
<div class="card mb-3">
	<div class="card-body">
		<h6 class="mb-3">Surat Jalan</h6>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead><tr><th>No. Surat Jalan</th><th>Tanggal</th><th>Tujuan</th><th>Armada</th><th class="text-end">Qty</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
				<tbody>
				<?php foreach ($surat_jalan as $row): ?>
					<tr>
						<td><?= html_escape($row->no_sj) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td><?= $row->tujuan === 'gudang' ? 'Ambil di Gudang' : 'Kirim ke Proyek' ?></td>
						<td><?= $row->nama_kendaraan ? html_escape($row->nama_kendaraan . ($row->plat_nomor ? ' - ' . $row->plat_nomor : '')) : '-' ?></td>
						<td class="text-end"><?= (int) $row->total_qty ?></td>
						<td><?= sj_status_badge($row->status) ?><?php if ($row->status === 'batal'): ?><div class="small text-muted"><?= html_escape($row->dibatalkan_oleh) ?><?= $row->alasan_batal ? ': ' . html_escape($row->alasan_batal) : '' ?></div><?php endif; ?></td>
						<td class="text-end text-nowrap">
							<?php if ($row->status === 'aktif'): ?>
							<?php if (has_permission('surat_jalan', 'view')): ?>
							<a href="<?= site_url('surat-jalan/cetak/' . $row->id) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Cetak Ulang</a>
							<?php endif; ?>
							<?php if (has_permission('surat_jalan', 'edit')): ?>
							<form action="<?= site_url('surat-jalan/batal/' . $row->id) ?>" method="post" class="d-inline" onsubmit="var a = prompt('Batalkan surat jalan ini? Stok akan dikembalikan. Alasan pembatalan:'); if (a === null) return false; this.elements.alasan.value = a; return true;">
								<input type="hidden" name="alasan" value="">
								<button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button>
							</form>
							<?php endif; ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>

<?php if ($piutang): ?>
<div class="card mb-3">
	<div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
		<div>
			<div class="text-muted small">Piutang dari order ini</div>
			<div><?= html_escape($piutang->no_piutang) ?> &middot; <?= hutang_status_badge($piutang->status) ?> &middot; sisa <?= format_rupiah($piutang->jumlah - $piutang->jumlah_dibayar) ?></div>
		</div>
		<a href="<?= site_url('piutang-pelanggan/view/' . $piutang->id) ?>" class="btn btn-sm btn-outline-secondary">Lihat Piutang</a>
	</div>
</div>
<?php endif; ?>

<?php if (!empty($retur)): ?>
<div class="card">
	<div class="card-body">
		<h6 class="mb-3">Riwayat Retur</h6>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead><tr><th>No. Retur</th><th>Tanggal</th><th class="text-end">Aksi</th></tr></thead>
				<tbody>
				<?php foreach ($retur as $row): ?>
					<tr>
						<td><?= html_escape($row->no_retur) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td class="text-end"><a href="<?= site_url('retur-penjualan/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>

<?php if ($bisa_kirim): ?>
<div class="modal fade" id="modalSuratJalan" tabindex="-1" aria-labelledby="modalSuratJalanLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<form class="modal-content" method="post" action="<?= site_url('surat-jalan/simpan/' . $so->id) ?>" id="formSuratJalan">
			<div class="modal-header">
				<h5 class="modal-title" id="modalSuratJalanLabel"><i class="bi bi-truck"></i> Buat Surat Jalan</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
			</div>
			<div class="modal-body">
				<div class="mb-2 fw-semibold">Barang yang dikirim sekarang</div>
				<div class="table-responsive mb-3">
					<table class="table align-middle mb-0">
						<thead>
							<tr>
								<th>Produk</th>
								<th class="text-end">Sisa Order</th>
								<th class="text-end">Stok Gudang</th>
								<th style="width:130px;">Qty Kirim</th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ($items as $item): $sisa = $item->qty - $item->qty_kirim; if ($sisa <= 0) continue; ?>
							<tr>
								<td><?= html_escape($item->produk_nama) ?></td>
								<td class="text-end"><?= $sisa ?> <?= html_escape($item->satuan) ?></td>
								<td class="text-end"><?= (int) $item->stok ?></td>
								<td>
									<input type="hidden" name="sudah[<?= $item->id ?>]" value="<?= (int) $item->qty_kirim ?>">
									<input type="number" name="qty[<?= $item->id ?>]" class="form-control text-end sj-qty" min="0" max="<?= $sisa ?>" value="<?= $sisa ?>" required data-produk="<?= $item->produk_id ?>" data-nama="<?= html_escape($item->produk_nama) ?>" data-stok="<?= (int) $item->stok ?>" aria-label="Qty kirim <?= html_escape($item->produk_nama) ?>">
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<div class="alert alert-warning py-2 small" id="sjMinus" hidden></div>

				<div class="row g-3 mb-3">
					<div class="col-md-4">
						<label class="form-label">Tanggal Kirim</label>
						<input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
					</div>
				</div>

				<div class="mb-2 fw-semibold">Barang dikirim ke mana?</div>
				<div class="form-check mb-2">
					<input class="form-check-input" type="radio" name="tujuan" id="sjProyek" value="proyek" checked>
					<label class="form-check-label" for="sjProyek"><strong>Kirim ke Proyek</strong><br><span class="small text-muted">Barang diantar armada dari gudang ke lokasi proyek pelanggan.</span></label>
				</div>
				<div class="form-check mb-3">
					<input class="form-check-input" type="radio" name="tujuan" id="sjGudang" value="gudang">
					<label class="form-check-label" for="sjGudang"><strong>Ambil di Gudang</strong><br><span class="small text-muted">Pelanggan mengambil sendiri barangnya di <?= html_escape($so->gudang_nama) ?>.</span></label>
				</div>
				<div id="sjAlamatProyek">
					<div class="mb-3">
						<label class="form-label">Armada</label>
						<select name="armada_id" class="form-select">
							<option value="">- Tanpa armada -</option>
							<?php foreach ($armadas as $a): if ($a->status !== 'active' && $a->id != $so->armada_id) continue; ?>
							<option value="<?= $a->id ?>" <?= $a->id == $so->armada_id ? 'selected' : '' ?>><?= html_escape($a->nama_kendaraan . ($a->plat_nomor ? ' - ' . $a->plat_nomor : '')) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<label class="form-label">Alamat Proyek</label>
					<textarea name="alamat_proyek" class="form-control" rows="3" maxlength="500"><?= html_escape($so->pelanggan_alamat) ?></textarea>
					<div class="form-text">Awalnya alamat pelanggan; ubah bila proyek di lokasi lain.</div>
				</div>
			</div>
			<div class="modal-footer">
				<div class="small text-muted me-auto">Stok langsung berkurang setelah disimpan.</div>
				<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
				<button type="submit" class="btn btn-accent"><i class="bi bi-printer"></i> Simpan &amp; Cetak</button>
			</div>
		</form>
	</div>
</div>
<script>
(function () {
	var box  = document.getElementById('sjAlamatProyek');
	var form = document.getElementById('formSuratJalan');
	var info = document.getElementById('sjMinus');

	form.querySelectorAll('input[name=tujuan]').forEach(function (r) {
		r.addEventListener('change', function () { box.hidden = document.getElementById('sjGudang').checked; });
	});

	// Peringatan bila stok akan minus (produk yang sama di beberapa baris dijumlahkan).
	function cekStok() {
		var p = {};
		form.querySelectorAll('.sj-qty').forEach(function (el) {
			var d = el.dataset;
			p[d.produk] = p[d.produk] || { nama: d.nama, stok: parseInt(d.stok, 10), kirim: 0 };
			p[d.produk].kirim += parseInt(el.value, 10) || 0;
		});
		var minus = Object.keys(p).map(function (k) { return p[k]; }).filter(function (x) { return x.kirim > 0 && x.stok - x.kirim < 0; });
		info.hidden = !minus.length;
		info.textContent = 'Stok akan minus: ' + minus.map(function (x) { return x.nama + ' menjadi ' + (x.stok - x.kirim); }).join('; ') + '. Tetap bisa disimpan.';
	}
	form.addEventListener('input', cekStok);
	cekStok();

	form.addEventListener('submit', function () { form.querySelector('button[type=submit]').disabled = true; });

	// Dari tombol "Kirim" di menu Surat Jalan.
	if (location.hash === '#kirim') {
		window.addEventListener('load', function () { bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSuratJalan')).show(); });
	}
})();
</script>
<?php endif; ?>

<?php if ($bisa_tutup): ?>
<div class="modal fade" id="modalTutupSisa" tabindex="-1" aria-labelledby="modalTutupSisaLabel" aria-hidden="true">
	<div class="modal-dialog">
		<form class="modal-content" method="post" action="<?= site_url('sales-order/tutup-sisa/' . $so->id) ?>">
			<div class="modal-header">
				<h5 class="modal-title" id="modalTutupSisaLabel">Tutup Sisa Order</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
			</div>
			<div class="modal-body">
				<p>Sisa <strong><?= $total_sisa ?></strong> barang yang belum dikirim tidak akan dikirim lagi. <?= $total_kirim > 0 ? 'Nilai order disesuaikan menjadi sebesar barang yang sudah dikirim (biaya lain-lain tetap).' : 'Karena belum ada barang yang dikirim, order ini akan menjadi <strong>Batal</strong>.' ?></p>
				<p><?= $so->jenis_bayar === 'kredit' ? 'Piutang pelanggan dikurangi. Bila pelanggan sudah membayar lebih dari nilai baru, kelebihannya dicatat sebagai pengembalian uang di kas keluar.' : 'Uang yang sudah diterima untuk sisa barang ini dicatat sebagai pengembalian uang di kas keluar.' ?> Tindakan ini tidak bisa dibatalkan.</p>
				<label class="form-label">Alasan</label>
				<input type="text" name="alasan" class="form-control" maxlength="255" placeholder="mis. Proyek selesai lebih awal" required>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Kembali</button>
				<button type="submit" class="btn btn-danger">Tutup Sisa Order</button>
			</div>
		</form>
	</div>
</div>
<?php endif; ?>
