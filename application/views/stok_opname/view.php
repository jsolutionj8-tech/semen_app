<div class="page-header">
	<div>
		<h4><?= html_escape($opname->no_opname) ?></h4>
		<div class="text-muted"><?= format_tanggal($opname->tanggal) ?> &middot; Gudang <?= html_escape($opname->gudang_nama) ?></div>
	</div>
</div>

<div class="card">
	<div class="card-body">
		<div class="table-responsive">
			<table class="table align-middle mb-0">
				<thead>
					<tr>
						<th>Produk</th>
						<th class="text-end">Qty Sistem</th>
						<th class="text-end">Qty Fisik</th>
						<th class="text-end">Selisih</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($items as $item): ?>
					<tr>
						<td><?= html_escape($item->produk_kode) ?> &mdash; <?= html_escape($item->produk_nama) ?></td>
						<td class="text-end"><?= (int) $item->qty_sistem ?> <?= html_escape($item->satuan) ?></td>
						<td class="text-end"><?= (int) $item->qty_fisik ?> <?= html_escape($item->satuan) ?></td>
						<td class="text-end">
							<?php if ($item->selisih == 0): ?>
							<span class="text-muted">0</span>
							<?php elseif ($item->selisih > 0): ?>
							<span class="text-success">+<?= (int) $item->selisih ?></span>
							<?php else: ?>
							<span class="text-danger"><?= (int) $item->selisih ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if (!empty($opname->catatan)): ?>
		<div class="mt-3 text-muted small"><strong>Catatan:</strong> <?= nl2br(html_escape($opname->catatan)) ?></div>
		<?php endif; ?>
		<div class="mt-2 text-muted small"><i class="bi bi-info-circle"></i> Selisih pada opname ini sudah diterapkan langsung ke saldo stok &amp; kartu stok saat disimpan.</div>
	</div>
</div>
