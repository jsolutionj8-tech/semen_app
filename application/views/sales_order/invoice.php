<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Invoice <?= html_escape($so->no_so) ?></title>
	<style>
		body{font-family: Arial, Helvetica, sans-serif; color:#1c2b39; margin:2rem; font-size:14px;}
		.doc-head{display:flex; justify-content:space-between; align-items:flex-start; border-bottom:3px solid #e8710a; padding-bottom:1rem; margin-bottom:1.5rem;}
		.doc-head h1{margin:0; font-size:1.3rem;}
		.doc-head .brand{font-weight:bold; font-size:1.1rem;}
		.doc-meta{text-align:right; font-size:.85rem;}
		.parties{display:flex; justify-content:space-between; gap:2rem; margin-bottom:1.5rem;}
		.parties div{font-size:.85rem;}
		.parties b{display:block; margin-bottom:.25rem; text-transform:uppercase; font-size:.72rem; color:#6d7f92; letter-spacing:.04em;}
		table{width:100%; border-collapse:collapse; margin-bottom:1rem;}
		th, td{border-bottom:1px solid #dde2e9; padding:.5rem .4rem; text-align:left; font-size:.85rem;}
		th{background:#f4f6f9; text-transform:uppercase; font-size:.7rem; letter-spacing:.03em; color:#6d7f92;}
		.text-end{text-align:right;}
		tfoot th, tfoot td{border-top:2px solid #1c2b39; border-bottom:none; font-size:.95rem;}
		.print-bar{margin-top:1.5rem;}
		@media print { .print-bar{display:none;} body{margin:0;} }
	</style>
</head>
<body>
	<div class="doc-head">
		<div>
			<div class="brand"><?= html_escape($company->nama_lengkap ?: $company->nama) ?></div>
			<div style="font-size:.8rem;color:#6d7f92;">
				<?= nl2br(html_escape($company->alamat)) ?>
				<?php if ($company->telepon): ?><br>Telp. <?= html_escape($company->telepon) ?><?php endif; ?>
				<?php if ($company->npwp): ?><br>NPWP <?= html_escape($company->npwp) ?><?php endif; ?>
			</div>
		</div>
		<div class="doc-meta">
			<h1>INVOICE</h1>
			<div><?= html_escape($so->no_so) ?></div>
			<div><?= format_tanggal($so->tanggal) ?></div>
		</div>
	</div>

	<div class="parties">
		<div>
			<b>Kepada</b>
			<?= html_escape($so->pelanggan_nama) ?><br>
			<?= nl2br(html_escape($so->pelanggan_alamat)) ?><br>
			<?= html_escape($so->pelanggan_telepon) ?>
		</div>
		<div>
			<b>Dikirim Dari</b>
			<?= html_escape($so->gudang_nama) ?><br>
			<?= nl2br(html_escape($so->gudang_alamat)) ?>
		</div>
		<div>
			<b>Pembayaran</b>
			<span style="text-transform:capitalize;"><?= html_escape($so->jenis_bayar) ?></span>
		</div>
	</div>

	<table>
		<thead>
			<tr><th>Produk</th><th class="text-end">Qty</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr>
		</thead>
		<tbody>
		<?php foreach ($items as $item): ?>
			<tr>
				<td><?= html_escape($item->produk_nama) ?></td>
				<td class="text-end"><?= (int) $item->qty ?> <?= html_escape($item->satuan) ?></td>
				<td class="text-end"><?= format_rupiah($item->harga_jual) ?></td>
				<td class="text-end"><?= format_rupiah($item->qty * $item->harga_jual) ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
		<tfoot>
			<tr><th colspan="3" class="text-end">Total</th><th class="text-end"><?= format_rupiah($total) ?></th></tr>
		</tfoot>
	</table>

	<?php if (!empty($so->catatan)): ?>
	<div style="font-size:.85rem; color:#4c5c6f;"><b>Catatan:</b> <?= nl2br(html_escape($so->catatan)) ?></div>
	<?php endif; ?>

	<div class="print-bar">
		<button onclick="window.print()">Cetak / Simpan sebagai PDF</button>
	</div>
</body>
</html>
