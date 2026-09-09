<div class="page-header">
	<div>
		<h4>Terima Barang &mdash; <?= html_escape($po->no_po) ?></h4>
		<div class="text-muted"><?= html_escape($po->supplier_nama) ?> &rarr; <?= html_escape($po->gudang_nama) ?></div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3 mb-3">
				<div class="col-md-4">
					<label class="form-label">Tanggal Terima</label>
					<input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
				</div>
				<div class="col-12">
					<label class="form-label">Catatan</label>
					<textarea name="catatan" class="form-control" rows="2"></textarea>
				</div>
			</div>

			<div class="table-responsive">
				<table class="table align-middle">
					<thead>
						<tr>
							<th>Produk</th>
							<th class="text-end">Qty Order</th>
							<th class="text-end">Sudah Diterima</th>
							<th class="text-end">Sisa</th>
							<th style="width:140px;">Qty Diterima Sekarang</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($items as $item): ?>
						<tr>
							<td>
								<?= html_escape($item->produk_nama) ?>
								<input type="hidden" name="po_item_id[]" value="<?= $item->id ?>">
								<input type="hidden" name="produk_id[]" value="<?= $item->produk_id ?>">
								<input type="hidden" name="harga_beli[]" value="<?= $item->harga_beli ?>">
								<input type="hidden" name="sisa[]" value="<?= $item->sisa ?>">
							</td>
							<td class="text-end"><?= (int) $item->qty_order ?> <?= html_escape($item->satuan) ?></td>
							<td class="text-end"><?= (int) $item->qty_diterima ?></td>
							<td class="text-end"><?= (int) $item->sisa ?></td>
							<td>
								<input type="number" name="qty_diterima[]" class="form-control" min="0" max="<?= $item->sisa ?>" value="<?= $item->sisa > 0 ? $item->sisa : 0 ?>" <?= $item->sisa <= 0 ? 'readonly' : '' ?>>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="mt-3">
				<button type="submit" class="btn btn-accent">Simpan Penerimaan</button>
				<a href="<?= site_url('purchase-order/view/' . $po->id) ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
