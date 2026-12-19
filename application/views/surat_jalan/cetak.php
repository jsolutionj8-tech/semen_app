<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Surat Jalan <?= html_escape($sj->no_sj) ?></title>
	<style>
		body{font-family: Arial, Helvetica, sans-serif; color:#1c2b39; margin:2rem; font-size:14px;}
		.doc-head{display:flex; justify-content:space-between; align-items:flex-start; border-bottom:3px solid #e8710a; padding-bottom:1rem; margin-bottom:1.5rem;}
		.doc-head h1{margin:0; font-size:1.3rem;}
		.doc-head .brand{font-weight:bold; font-size:1.1rem;}
		.doc-meta{text-align:right; font-size:.85rem;}
		.parties{display:flex; justify-content:space-between; gap:2rem; margin-bottom:1.5rem;}
		.parties div{font-size:.85rem;}
		.parties b{display:block; margin-bottom:.25rem; text-transform:uppercase; font-size:.72rem; color:#6d7f92; letter-spacing:.04em;}
		table{width:100%; border-collapse:collapse; margin-bottom:1.5rem;}
		th, td{border-bottom:1px solid #dde2e9; padding:.5rem .4rem; text-align:left; font-size:.85rem;}
		th{background:#f4f6f9; text-transform:uppercase; font-size:.7rem; letter-spacing:.03em; color:#6d7f92;}
		.text-end{text-align:right;}
		.signatures{display:flex; justify-content:space-between; gap:2rem; margin-top:3rem; text-align:center;}
		.signatures div{flex:1; font-size:.82rem;}
		.sign-space{height:60px;}
		.tujuan-badge{display:inline-block; margin:.2rem 0 .3rem; padding:.1rem .6rem; border:2px solid #1c2b39; font-weight:bold; font-size:.75rem; letter-spacing:.05em;}
		.print-bar{margin-bottom:1.5rem; padding:.75rem 1rem; background:#f4f6f9; border-radius:6px;}
		.print-bar p{margin:0 0 .6rem;}
		.print-bar .warn{color:#b02a37;}
		.print-bar .ok{color:#146c43;}
		@media print { .print-bar{display:none;} body{margin:0;} }
	</style>
</head>
<body>
	<div class="print-bar">
		<?php if ($this->session->flashdata('success')): ?><p class="ok"><?= $this->session->flashdata('success') ?></p><?php endif; ?>
		<?php if ($this->session->flashdata('error')): ?><p class="warn"><?= $this->session->flashdata('error') ?></p><?php endif; ?>
		<button onclick="window.print()">Cetak / Simpan sebagai PDF</button>
		<?php if (has_permission('sales_order', 'view')): ?><a href="<?= site_url('sales-order/view/' . $sj->so_id) ?>" style="margin-left:1rem;">Kembali ke Order</a><?php endif; ?>
	</div>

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
			<h1>SURAT JALAN</h1>
			<div class="tujuan-badge"><?= $sj->tujuan === 'gudang' ? 'AMBIL DI GUDANG' : 'KIRIM KE PROYEK' ?></div>
			<div><strong><?= html_escape($sj->no_sj) ?></strong></div>
			<div>No. Order: <?= html_escape($sj->no_so) ?></div>
			<?php if ($sj->no_po): ?><div>No. PO: <?= html_escape($sj->no_po) ?></div><?php endif; ?>
			<div><?= format_tanggal($sj->tanggal) ?></div>
		</div>
	</div>

	<div class="parties">
		<div>
			<b>Kepada</b>
			<?= html_escape($sj->pelanggan_nama) ?><br>
			<?php if ($sj->pelanggan_cp): ?>Penerima: <?= html_escape($sj->pelanggan_cp) ?><br><?php endif; ?>
			<?= html_escape($sj->pelanggan_telepon) ?>
		</div>
		<?php if ($sj->tujuan === 'proyek'): ?>
		<div>
			<b>Dikirim Ke Proyek</b>
			<?= nl2br(html_escape($sj->alamat_proyek)) ?>
		</div>
		<div>
			<b>Dikirim Dari</b>
			<?= html_escape($sj->gudang_nama) ?><br>
			<?= nl2br(html_escape($sj->gudang_alamat)) ?>
		</div>
		<?php else: ?>
		<div>
			<b>Diambil Di Gudang</b>
			<?= html_escape($sj->gudang_nama) ?><br>
			<?= nl2br(html_escape($sj->gudang_alamat)) ?>
		</div>
		<?php endif; ?>
		<div>
			<b><?= $sj->tujuan === 'gudang' ? 'Kendaraan Pengambil' : 'Armada' ?></b>
			<?php if ($sj->tujuan === 'gudang'): ?>
			No. Polisi: ....................<br>
			Pengemudi: ....................
			<?php elseif (!empty($sj->nama_kendaraan)): ?>
			<?= html_escape($sj->nama_kendaraan) ?> &mdash; <?= html_escape($sj->plat_nomor) ?><br>
			Sopir: <?= html_escape($sj->nama_sopir) ?>
			<?php else: ?>
			&mdash;
			<?php endif; ?>
		</div>
	</div>

	<table>
		<thead>
			<tr><th>Produk</th><th class="text-end">Qty Dikirim</th></tr>
		</thead>
		<tbody>
		<?php foreach ($items as $item): ?>
			<tr>
				<td><?= html_escape($item->produk_nama) ?></td>
				<td class="text-end"><?= (int) $item->qty ?> <?= html_escape($item->satuan) ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<div class="signatures">
		<div>Pengirim<div class="sign-space"></div>( &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; )</div>
		<div><?= $sj->tujuan === 'gudang' ? 'Pengambil' : 'Sopir' ?><div class="sign-space"></div>( &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; )</div>
		<div>Penerima<div class="sign-space"></div>( &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; )</div>
	</div>
	<?php if ($baru): ?>
	<script>
	// Buka dialog cetak sekali saja setelah disimpan (refresh tidak mengulang).
	history.replaceState(null, '', location.pathname);
	window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
	</script>
	<?php endif; ?>
</body>
</html>
