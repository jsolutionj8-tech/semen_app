<div class="page-header">
	<div>
		<h4>Buat Retur &mdash; <?= html_escape($so->no_so) ?></h4>
		<div class="text-muted"><?= html_escape($so->pelanggan_nama) ?> &middot; dari <?= html_escape($so->gudang_nama) ?></div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<?= validation_errors('<div class="alert alert-danger">', '</div>') ?>
		<form method="post">
			<div class="row g-3 mb-3">
				<div class="col-md-4">
					<label class="form-label">Tanggal Retur</label>
					<input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
				</div>
				<div class="col-12">
					<label class="form-label">Alasan Retur</label>
					<textarea name="alasan" class="form-control" rows="2" placeholder="mis. Zak rusak, salah kirim"></textarea>
				</div>
			</div>

			<div class="table-responsive">
				<table class="table align-middle">
					<thead>
						<tr>
							<th>Produk</th>
							<th class="text-end">Qty Dikirim</th>
							<th class="text-end">Sudah Diretur</th>
							<th class="text-end">Sisa Bisa Diretur</th>
							<th style="width:140px;">Qty Retur Sekarang</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($items as $item): ?>
						<tr>
							<td>
								<?= html_escape($item->produk_nama) ?>
								<input type="hidden" name="so_item_id[]" value="<?= $item->id ?>">
								<input type="hidden" name="produk_id[]" value="<?= $item->produk_id ?>">
								<input type="hidden" name="harga_jual[]" value="<?= $item->harga_jual ?>">
								<input type="hidden" name="sisa[]" value="<?= $item->sisa ?>">
							</td>
							<td class="text-end"><?= (int) $item->qty_kirim ?> <?= html_escape($item->satuan) ?></td>
							<td class="text-end"><?= (int) $item->qty_retur ?></td>
							<td class="text-end"><?= (int) $item->sisa ?></td>
							<td>
								<input type="number" name="qty_retur[]" class="form-control" min="0" max="<?= $item->sisa ?>" value="0" <?= $item->sisa <= 0 ? 'readonly' : '' ?>>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<div class="mt-3">
				<button type="submit" class="btn btn-accent">Simpan Retur</button>
				<a href="<?= site_url('sales-order/view/' . $so->id) ?>" class="btn btn-outline-secondary">Batal</a>
			</div>
		</form>
	</div>
</div>
