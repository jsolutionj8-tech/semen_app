<?php if ($is_konsolidasi): ?>
<div class="card mb-4">
	<div class="card-body">
		<h6 class="mb-3">Ringkasan per Perusahaan</h6>
		<div class="table-responsive">
			<table class="table table-sm align-middle mb-0">
				<thead><tr><th>Perusahaan</th><th class="text-end">Transaksi</th><th class="text-end">Qty</th><th class="text-end"><?= html_escape($nilai_label) ?></th><th class="text-end">Porsi</th></tr></thead>
				<tbody>
				<?php
					$grand = 0;
					foreach ($per_company as $r) $grand += (float) $r->total_nilai;
					if (empty($per_company)): ?>
					<tr><td colspan="5" class="text-center text-muted py-3">Tidak ada data.</td></tr>
				<?php else: foreach ($per_company as $r): ?>
					<tr>
						<td><span class="badge bg-secondary-subtle text-secondary"><?= html_escape($r->company_kode) ?></span> <?= html_escape($r->company_nama) ?></td>
						<td class="text-end"><?= (int) $r->jumlah_transaksi ?></td>
						<td class="text-end"><?= (int) $r->total_qty ?></td>
						<td class="text-end"><?= format_rupiah($r->total_nilai) ?></td>
						<td class="text-end"><?= $grand > 0 ? number_format($r->total_nilai / $grand * 100, 1, ',', '.') . '%' : '-' ?></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
				<?php if (!empty($per_company)): ?>
				<tfoot><tr class="fw-bold"><td>Total</td><td></td><td></td><td class="text-end"><?= format_rupiah($grand) ?></td><td class="text-end">100%</td></tr></tfoot>
				<?php endif; ?>
			</table>
		</div>
	</div>
</div>
<?php endif; ?>
