<div class="page-header">
	<div>
		<h4><?= html_escape($mutasi->no_mutasi) ?> <?= so_status_badge($mutasi->status) ?></h4>
		<div class="text-muted"><?= format_tanggal($mutasi->tanggal) ?> &middot; <?= html_escape($mutasi->gudang_asal_nama) ?> <i class="bi bi-arrow-right"></i> <?= html_escape($mutasi->gudang_tujuan_nama) ?></div>
	</div>
	<div>
		<?php if ($mutasi->status === 'draft' && has_permission('mutasi_stok', 'edit')): ?>
		<a href="<?= site_url('mutasi-stok/edit/' . $mutasi->id) ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Edit</a>
		<form action="<?= site_url('mutasi-stok/proses/' . $mutasi->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Proses mutasi ini? Stok kedua gudang akan diperbarui.');">
			<button type="submit" class="btn btn-accent"><i class="bi bi-check2-circle"></i> Proses Mutasi</button>
		</form>
		<form action="<?= site_url('mutasi-stok/batal/' . $mutasi->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Batalkan mutasi ini?');">
			<button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Batalkan</button>
		</form>
		<?php endif; ?>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<thead><tr><th>Produk</th><th class="text-end">Qty</th></tr></thead>
				<tbody>
				<?php foreach ($items as $item): ?>
					<tr>
						<td><?= html_escape($item->produk_nama) ?></td>
						<td class="text-end"><?= (int) $item->qty ?> <?= html_escape($item->satuan) ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if (!empty($mutasi->catatan)): ?>
		<div class="mt-3 text-muted small"><strong>Catatan:</strong> <?= nl2br(html_escape($mutasi->catatan)) ?></div>
		<?php endif; ?>
	</div>
</div>
