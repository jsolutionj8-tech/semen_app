<div class="page-header">
	<div>
		<h4><?= html_escape($po->no_po) ?> <?= po_status_badge($po->status) ?></h4>
		<div class="text-muted"><?= format_tanggal($po->tanggal) ?> &middot; <?= html_escape($po->supplier_nama) ?> &rarr; <?= html_escape($po->gudang_nama) ?></div>
	</div>
	<div>
		<?php if ($po->status === 'draft' && has_permission('purchase_order', 'edit')): ?>
		<a href="<?= site_url('purchase-order/edit/' . $po->id) ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Edit</a>
		<form action="<?= site_url('purchase-order/kirim/' . $po->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Kirim PO ini ke supplier?');">
			<button type="submit" class="btn btn-accent"><i class="bi bi-send"></i> Kirim ke Supplier</button>
		</form>
		<?php endif; ?>
		<?php if (in_array($po->status, array('draft','dikirim'), true) && has_permission('purchase_order', 'edit')): ?>
		<form action="<?= site_url('purchase-order/batal/' . $po->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Batalkan PO ini?');">
			<button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Batalkan</button>
		</form>
		<?php endif; ?>
		<?php if (in_array($po->status, array('dikirim','diterima_sebagian'), true) && has_permission('penerimaan_barang', 'add')): ?>
		<a href="<?= site_url('penerimaan-barang/add/' . $po->id) ?>" class="btn btn-accent"><i class="bi bi-box-arrow-in-down"></i> Terima Barang</a>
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
						<th class="text-end">Qty Order</th>
						<th class="text-end">Qty Diterima</th>
						<th class="text-end">Harga Beli</th>
						<th class="text-end">Subtotal</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($items as $item): ?>
					<tr>
						<td><?= html_escape($item->produk_nama) ?></td>
						<td class="text-end"><?= (int) $item->qty_order ?> <?= html_escape($item->satuan) ?></td>
						<td class="text-end"><?= (int) $item->qty_diterima ?></td>
						<td class="text-end"><?= format_rupiah($item->harga_beli) ?></td>
						<td class="text-end"><?= format_rupiah($item->qty_order * $item->harga_beli) ?></td>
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
		<?php if (!empty($po->catatan)): ?>
		<div class="mt-3 text-muted small"><strong>Catatan:</strong> <?= nl2br(html_escape($po->catatan)) ?></div>
		<?php endif; ?>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<h6 class="mb-3">Riwayat Penerimaan Barang</h6>
		<?php if (empty($penerimaan)): ?>
		<div class="text-muted small">Belum ada penerimaan barang untuk PO ini.</div>
		<?php else: ?>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0">
				<thead><tr><th>No. Penerimaan</th><th>Tanggal</th><th class="text-end">Aksi</th></tr></thead>
				<tbody>
				<?php foreach ($penerimaan as $row): ?>
					<tr>
						<td><?= html_escape($row->no_penerimaan) ?></td>
						<td><?= format_tanggal($row->tanggal) ?></td>
						<td class="text-end"><a href="<?= site_url('penerimaan-barang/view/' . $row->id) ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php endif; ?>
	</div>
</div>
