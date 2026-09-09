<div class="page-header">
	<div>
		<h4><?= html_escape($so->no_so) ?> <?= so_status_badge($so->status) ?></h4>
		<div class="text-muted"><?= format_tanggal($so->tanggal) ?> &middot; <?= html_escape($so->pelanggan_nama) ?> &middot; <span class="text-capitalize"><?= html_escape($so->jenis_bayar) ?></span> &middot; dari <?= html_escape($so->gudang_nama) ?></div>
	</div>
	<div>
		<?php if ($so->status === 'draft' && has_permission('sales_order', 'edit')): ?>
		<a href="<?= site_url('sales-order/edit/' . $so->id) ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Edit</a>
		<form action="<?= site_url('sales-order/proses/' . $so->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Proses order ini? Stok akan dikurangi.');">
			<button type="submit" class="btn btn-accent"><i class="bi bi-check2-circle"></i> Proses Order</button>
		</form>
		<form action="<?= site_url('sales-order/batal/' . $so->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Batalkan order ini?');">
			<button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Batalkan</button>
		</form>
		<?php endif; ?>
		<?php if ($so->status === 'selesai'): ?>
		<a href="<?= site_url('sales-order/cetak-invoice/' . $so->id) ?>" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-receipt"></i> Cetak Invoice</a>
		<a href="<?= site_url('sales-order/cetak-surat-jalan/' . $so->id) ?>" target="_blank" class="btn btn-outline-secondary"><i class="bi bi-truck"></i> Cetak Surat Jalan</a>
		<?php if (has_permission('retur_penjualan', 'add')): ?>
		<a href="<?= site_url('retur-penjualan/add/' . $so->id) ?>" class="btn btn-outline-danger"><i class="bi bi-arrow-return-left"></i> Buat Retur</a>
		<?php endif; ?>
		<?php endif; ?>
	</div>
</div>

<div class="card mb-3">
	<div class="card-body">
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<thead>
					<tr>
						<th>Produk</th>
						<th class="text-end">Qty</th>
						<th class="text-end">Sudah Diretur</th>
						<th class="text-end">Harga Jual</th>
						<th class="text-end">Subtotal</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($items as $item): ?>
					<tr>
						<td><?= html_escape($item->produk_nama) ?></td>
						<td class="text-end"><?= (int) $item->qty ?> <?= html_escape($item->satuan) ?></td>
						<td class="text-end"><?= (int) $item->qty_retur ?></td>
						<td class="text-end"><?= format_rupiah($item->harga_jual) ?></td>
						<td class="text-end"><?= format_rupiah($item->qty * $item->harga_jual) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr>
						<th colspan="4" class="text-end">Total</th>
						<th class="text-end"><?= format_rupiah($total) ?></th>
					</tr>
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
