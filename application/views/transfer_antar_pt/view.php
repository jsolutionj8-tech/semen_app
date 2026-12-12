<div class="page-header">
	<div>
		<h4><?= html_escape($transfer->no_transfer) ?> <?= so_status_badge($transfer->status) ?></h4>
		<div class="text-muted">
			<?= format_tanggal($transfer->tanggal) ?> &middot;
			<span class="badge bg-secondary-subtle text-secondary"><?= html_escape($transfer->company_asal_kode) ?></span> <?= html_escape($transfer->gudang_asal_nama) ?>
			<i class="bi bi-arrow-right mx-1"></i>
			<span class="badge bg-secondary-subtle text-secondary"><?= html_escape($transfer->company_tujuan_kode) ?></span> <?= html_escape($transfer->gudang_tujuan_nama) ?>
		</div>
	</div>
	<div>
		<?php if ($is_asal && $transfer->status === 'draft' && has_permission('transfer_antar_pt', 'edit')): ?>
		<a href="<?= site_url('transfer-antar-pt/edit/' . $transfer->id) ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil"></i> Edit</a>
		<form action="<?= site_url('transfer-antar-pt/proses/' . $transfer->id) ?>" method="post" class="d-inline"
			onsubmit="return confirm('Proses transfer ini?\n\nStok langsung pindah ke perusahaan tujuan dan tagihan antar PT otomatis terbit. Tidak dapat dibatalkan.');">
			<button type="submit" class="btn btn-accent"><i class="bi bi-check2-circle"></i> Proses Transfer</button>
		</form>
		<form action="<?= site_url('transfer-antar-pt/batal/' . $transfer->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Batalkan transfer ini?');">
			<button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle"></i> Batalkan</button>
		</form>
		<?php endif; ?>
		<?php if ($is_asal && $transfer->status === 'draft' && has_permission('transfer_antar_pt', 'delete')): ?>
		<form action="<?= site_url('transfer-antar-pt/delete/' . $transfer->id) ?>" method="post" class="d-inline" onsubmit="return confirm('Hapus draft transfer ini?');">
			<button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash"></i></button>
		</form>
		<?php endif; ?>
	</div>
</div>

<div class="row g-3">
	<div class="col-lg-8">
		<div class="card">
			<div class="card-body">
				<div class="table-responsive">
					<table class="table align-middle mb-0">
						<thead><tr><th>Produk</th><th class="text-end">Qty</th><th class="text-end">Harga Transfer</th><th class="text-end">Subtotal</th></tr></thead>
						<tbody>
						<?php foreach ($items as $item): ?>
							<tr>
								<td><?= html_escape($item->produk_nama) ?></td>
								<td class="text-end"><?= (int) $item->qty ?> <?= html_escape($item->satuan) ?></td>
								<td class="text-end"><?= format_rupiah($item->harga) ?></td>
								<td class="text-end"><?= format_rupiah($item->qty * $item->harga) ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
						<tfoot>
							<tr><th colspan="3" class="text-end">Total</th><th class="text-end"><?= format_rupiah($total) ?></th></tr>
						</tfoot>
					</table>
				</div>
				<?php if (!empty($transfer->catatan)): ?>
				<div class="mt-3 text-muted small"><strong>Catatan:</strong> <?= nl2br(html_escape($transfer->catatan)) ?></div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<div class="col-lg-4">
		<div class="card">
			<div class="card-body">
				<h6 class="mb-3">Tagihan Antar PT</h6>
				<?php if ($tagihan): ?>
					<div class="mb-2">
						<?php if ($tagihan->jenis === 'piutang'): ?>
						<span class="badge bg-success-subtle text-success">Piutang kita</span> ke <?= html_escape($tagihan->company_tujuan_nama) ?>
						<?php else: ?>
						<span class="badge bg-danger-subtle text-danger">Hutang kita</span> ke <?= html_escape($tagihan->company_asal_nama) ?>
						<?php endif; ?>
					</div>
					<div class="small text-muted">No. Tagihan</div>
					<div class="mb-2">
						<?php if (has_permission('tagihan_antar_pt', 'view')): ?>
						<a href="<?= site_url('tagihan-antar-pt/view/' . $tagihan->id) ?>"><?= html_escape($tagihan->no_tagihan) ?></a>
						<?php else: ?><?= html_escape($tagihan->no_tagihan) ?><?php endif; ?>
						<?= hutang_status_badge($tagihan->status) ?>
					</div>
					<div class="small text-muted">Jatuh Tempo</div>
					<div class="mb-2"><?= format_tanggal($tagihan->jatuh_tempo) ?></div>
					<div class="small text-muted">Sisa</div>
					<div class="fw-bold"><?= format_rupiah($tagihan->jumlah - $tagihan->jumlah_dibayar) ?></div>
				<?php else: ?>
					<div class="text-muted small">Tagihan terbit otomatis saat transfer diproses (jatuh tempo <?= (int) $transfer->jatuh_tempo_hari ?> hari).</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
