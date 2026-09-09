<div class="page-header">
	<div>
		<h4><?= html_escape($penerimaan->no_penerimaan) ?></h4>
		<div class="text-muted">
			<?= format_tanggal($penerimaan->tanggal) ?> &middot;
			PO <a href="<?= site_url('purchase-order/view/' . $penerimaan->po_id) ?>"><?= html_escape($penerimaan->no_po) ?></a> &middot;
			<?= html_escape($penerimaan->supplier_nama) ?> &rarr; <?= html_escape($penerimaan->gudang_nama) ?>
		</div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<thead>
					<tr>
						<th>Produk</th>
						<th class="text-end">Qty Diterima</th>
						<th class="text-end">Harga Beli</th>
						<th class="text-end">Subtotal</th>
					</tr>
				</thead>
				<tbody>
				<?php $total = 0; foreach ($items as $item): $sub = $item->qty_diterima * $item->harga_beli; $total += $sub; ?>
					<tr>
						<td><?= html_escape($item->produk_nama) ?></td>
						<td class="text-end"><?= (int) $item->qty_diterima ?> <?= html_escape($item->satuan) ?></td>
						<td class="text-end"><?= format_rupiah($item->harga_beli) ?></td>
						<td class="text-end"><?= format_rupiah($sub) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr><th colspan="3" class="text-end">Total (masuk sebagai hutang supplier)</th><th class="text-end"><?= format_rupiah($total) ?></th></tr>
				</tfoot>
			</table>
		</div>
		<?php if (!empty($penerimaan->catatan)): ?>
		<div class="mt-3 text-muted small"><strong>Catatan:</strong> <?= nl2br(html_escape($penerimaan->catatan)) ?></div>
		<?php endif; ?>
	</div>
</div>
