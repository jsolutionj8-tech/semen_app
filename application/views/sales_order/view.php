<div class="page-header">
	<div>
		<h4><?= html_escape($so->no_so) ?> <?= so_status_badge($so->status) ?></h4>
		<div class="text-muted"><?= format_tanggal($so->tanggal) ?> &middot; <?= html_escape($so->pelanggan_nama) ?> &middot; <span class="text-capitalize"><?= html_escape($so->jenis_bayar) ?></span><?php if ($so->jenis_bayar === 'transfer' && $so->bank_no_rekening): ?> ke <?= html_escape($so->bank_nama . ' ' . $so->bank_no_rekening) ?><?= $so->bank_atas_nama ? ' a.n. ' . html_escape($so->bank_atas_nama) : '' ?><?php endif; ?> &middot; dari <?= html_escape($so->gudang_nama) ?></div>
	</div>
	<div>
		<?php if ($so->status === 'draft' && has_permission('sales_order', 'edit')): ?>
		<a href="<?= site_url('sales-order/edit/' . $so->id) ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Edit</a>
		<?php endif; ?>
		<?php if ($so->status === 'draft' && has_permission('approval_penjualan', 'edit')): ?>
		<form action="<?= site_url('sales-order/proses/' . $so->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Approve order ini? Stok akan dikurangi (boleh sampai minus) dan order tidak bisa diubah lagi.');">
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
		<?php if ($so->status === 'selesai'): ?>
		<button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalSuratJalan"><i class="bi bi-truck"></i> Cetak Surat Jalan</button>
		<?php if (has_permission('retur_penjualan', 'add')): ?>
		<a href="<?= site_url('retur-penjualan/add/' . $so->id) ?>" class="btn btn-outline-danger"><i class="bi bi-arrow-return-left"></i> Buat Retur</a>
		<?php endif; ?>
		<?php endif; ?>
	</div>
</div>

<?php if ($so->status === 'draft'): ?>
<div class="alert alert-info py-2 small"><i class="bi bi-hourglass-split"></i> Menunggu approval. Invoice sudah bisa dicetak; surat jalan bisa dicetak setelah order di-approve.</div>
<?php elseif ($so->status === 'selesai' && $so->approved_at): ?>
<div class="alert alert-success py-2 small"><i class="bi bi-check2-circle"></i> Di-approve<?= $so->diapprove_oleh ? ' oleh <strong>' . html_escape($so->diapprove_oleh) . '</strong>' : '' ?> pada <?= format_tanggal($so->approved_at, true) ?>.</div>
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
						<th class="text-end">Sudah Diretur</th>
						<th class="text-end">Harga Jual</th>
						<th class="text-end">Diskon</th>
						<th class="text-end">Total Harga</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($items as $item): ?>
					<tr>
						<td><?= html_escape($item->produk_nama) ?></td>
						<td class="text-end"><?= (int) $item->qty ?> <?= html_escape($item->satuan) ?></td>
						<td class="text-end"><?= (int) $item->qty_retur ?></td>
						<td class="text-end"><?= format_rupiah($item->harga_jual) ?></td>
						<td class="text-end"><?= (float) $item->diskon ? format_rupiah($item->diskon) : '-' ?></td>
						<td class="text-end"><?= format_rupiah($item->qty * $item->harga_jual - $item->diskon) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr><td colspan="5" class="text-end">Sub Total</td><td class="text-end"><?= format_rupiah($rincian['subtotal']) ?></td></tr>
					<tr><td colspan="5" class="text-end">Diskon</td><td class="text-end"><?= format_rupiah($rincian['diskon']) ?></td></tr>
					<tr><td colspan="5" class="text-end">PPN (<?= rtrim(rtrim(number_format($rincian['ppn_persen'], 2, ',', ''), '0'), ',') ?>%)</td><td class="text-end"><?= format_rupiah($rincian['ppn']) ?></td></tr>
					<tr><td colspan="5" class="text-end">Biaya Lain-lain</td><td class="text-end"><?= format_rupiah($rincian['biaya_lain']) ?></td></tr>
					<tr><th colspan="5" class="text-end">Total</th><th class="text-end"><?= format_rupiah($rincian['total']) ?></th></tr>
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

<?php if ($so->status === 'selesai'): ?>
<div class="modal fade" id="modalSuratJalan" tabindex="-1" aria-labelledby="modalSuratJalanLabel" aria-hidden="true">
	<div class="modal-dialog">
		<form class="modal-content" method="get" action="<?= site_url('sales-order/cetak-surat-jalan/' . $so->id) ?>" target="_blank">
			<div class="modal-header">
				<h5 class="modal-title" id="modalSuratJalanLabel"><i class="bi bi-truck"></i> Cetak Surat Jalan</h5>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
			</div>
			<div class="modal-body">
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
					<label class="form-label">Alamat Proyek</label>
					<textarea name="alamat_proyek" class="form-control" rows="3" maxlength="500"><?= html_escape($so->pelanggan_alamat) ?></textarea>
					<div class="form-text">Awalnya alamat pelanggan; ubah bila proyek di lokasi lain.</div>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
				<button type="submit" class="btn btn-accent"><i class="bi bi-printer"></i> Cetak</button>
			</div>
		</form>
	</div>
</div>
<script>
(function () {
	var box = document.getElementById('sjAlamatProyek');
	document.querySelectorAll('#modalSuratJalan input[name=tujuan]').forEach(function (r) {
		r.addEventListener('change', function () { box.hidden = r.value !== 'proyek' || !r.checked; });
	});
})();
</script>
<?php endif; ?>
