<div class="page-header">
	<div>
		<h4><?= html_escape($retur->no_retur) ?></h4>
		<div class="text-muted">
			<?= format_tanggal($retur->tanggal) ?> &middot;
			order <a href="<?= site_url('sales-order/view/' . $retur->so_id) ?>"><?= html_escape($retur->no_so) ?></a> &middot;
			<?= html_escape($retur->pelanggan_nama) ?> &middot; ke gudang <?= html_escape($retur->gudang_nama) ?>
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
						<th class="text-end">Qty Retur</th>
						<th class="text-end">Harga</th>
						<th class="text-end">Subtotal</th>
					</tr>
				</thead>
				<tbody>
				<?php $total = 0; foreach ($items as $item): $sub = $item->qty_retur * $item->harga_jual; $total += $sub; ?>
					<tr>
						<td><?= html_escape($item->produk_nama) ?></td>
						<td class="text-end"><?= (int) $item->qty_retur ?> <?= html_escape($item->satuan) ?></td>
						<td class="text-end"><?= format_rupiah($item->harga_jual) ?></td>
						<td class="text-end"><?= format_rupiah($sub) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr><th colspan="3" class="text-end">Total Nilai Retur</th><th class="text-end"><?= format_rupiah($total) ?></th></tr>
				</tfoot>
			</table>
		</div>
		<?php if (!empty($retur->alasan)): ?>
		<div class="mt-3 text-muted small"><strong>Alasan:</strong> <?= nl2br(html_escape($retur->alasan)) ?></div>
		<?php endif; ?>
		<?php if ($retur->jenis_bayar === 'kredit'): ?>
		<div class="mt-2 text-muted small"><i class="bi bi-info-circle"></i> Order ini kredit &mdash; nilai retur telah mengurangi piutang pelanggan terkait.</div>
		<?php endif; ?>
	</div>
</div>
