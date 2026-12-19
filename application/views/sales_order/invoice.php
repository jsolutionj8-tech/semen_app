<?php
	$angka = function ($n) { return number_format((float) $n, 0, ',', '.'); };
	$tgl = function ($d) {
		$bln = array(1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des');
		$t = strtotime($d);
		return date('d', $t) . ' ' . $bln[(int) date('n', $t)] . ' ' . date('Y', $t);
	};
	$syarat = array('tunai' => 'C.O.D', 'transfer' => 'Transfer', 'kredit' => 'Kredit 30 Hari');
	$ppn_label = rtrim(rtrim(number_format($rincian['ppn_persen'], 2, ',', ''), '0'), ',');

	// Rekening tujuan: yang dipilih di order, atau semua rekening perusahaan.
	if ($so->bank_no_rekening)
	{
		$rekening = array((object) array('nama_bank' => $so->bank_nama, 'no_rekening' => $so->bank_no_rekening, 'nama_pemilik' => $so->bank_atas_nama));
	}
	$rek_teks = array_map(function ($r) {
		return html_escape($r->nama_bank . ' ' . $r->no_rekening . ($r->nama_pemilik ? ' a.n. ' . $r->nama_pemilik : ''));
	}, $rekening);
?><!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Faktur Penjualan <?= html_escape($so->no_so) ?></title>
	<style>
		@page { size: A4; margin: 10mm; }
		* { box-sizing: border-box; }
		body { font-family: Tahoma, Verdana, Arial, sans-serif; color: #000; margin: 1.5rem; font-size: 12px; }
		.sheet { max-width: 860px; }
		.top { display: flex; justify-content: space-between; gap: 24px; }
		.left { flex: 1; }
		.company { font-size: 22px; font-weight: bold; margin: 6px 0 14px; }
		.company-addr { line-height: 1.3; }
		.rule { border-bottom: 1px solid #000; margin: 8px 0 4px; width: 330px; }
		.kepada-label { width: 330px; border-bottom: 1px solid #000; padding: 2px 0 2px; }
		.customer { margin-top: 8px; line-height: 1.35; }
		.customer b { display: block; margin-bottom: 14px; }
		.right { width: 300px; }
		.title { font-size: 21px; font-weight: bold; text-align: center; margin: 0 0 6px; }
		.info { width: 100%; border: 2px solid #000; border-collapse: collapse; }
		.info td { width: 50%; height: 40px; vertical-align: top; padding: 3px 6px; border-bottom: 1px dashed #000; }
		.info td:first-child { border-right: 1px dashed #000; }
		.info tr:last-child td { border-bottom: none; }
		.info span { display: block; }
		.info b { display: block; padding: 2px 4px 0; }
		table.items { width: 100%; border-collapse: collapse; margin-top: 18px; }
		table.items th, table.items td { border: 1px solid #000; padding: 2px 4px; }
		table.items th { font-weight: normal; text-align: center; border-width: 2px 1px 1px; }
		table.items tbody tr:last-child td { border-bottom-width: 2px; }
		.r { text-align: right; }
		.terbilang { display: flex; align-items: center; gap: 6px; margin: 6px 0 0 16px; }
		.terbilang div { flex: 1; border: 1px solid #000; border-width: 1px 2px 2px 1px; padding: 2px 4px; }
		.bottom { display: flex; justify-content: space-between; gap: 24px; margin-top: 6px; }
		.ket { width: 440px; border: 1px solid #000; border-width: 1px 2px 2px 1px; padding: 4px 8px 10px; min-height: 60px; }
		.ket p { margin: 0 0 6px; }
		.sign { margin-top: 10px; width: 195px; text-align: center; }
		.sign .space { height: 56px; border-bottom: 1px solid #000; }
		.sign b { display: block; margin-top: 2px; }
		.sum { width: 268px; border-collapse: separate; border-spacing: 0 6px; }
		.sum td { border: 1px solid #000; border-width: 1px 2px 2px 1px; padding: 1px 3px; }
		.sum td:first-child { width: 120px; }
		.sum .total td { border: 2px solid #000; border-width: 2px 3px 3px 2px; font-weight: bold; }
		.print-bar { margin-top: 1.5rem; }
		@media print { .print-bar { display: none; } body { margin: 0; } }
	</style>
</head>
<body>
<div class="sheet">
	<div class="top">
		<div class="left">
			<div class="company"><?= html_escape($company->nama_lengkap ?: $company->nama) ?></div>
			<div class="company-addr">
				<?= nl2br(html_escape($company->alamat)) ?>
				<?php if ($company->telepon): ?><br>Telp. <?= html_escape($company->telepon) ?><?php endif; ?>
				<?php if ($company->npwp): ?><br>NPWP <?= html_escape($company->npwp) ?><?php endif; ?>
			</div>
			<div class="rule"></div>
			<div class="kepada-label">Kepada :</div>
			<div class="customer">
				<b><?= html_escape($so->pelanggan_nama) ?></b>
				<?= nl2br(html_escape($so->pelanggan_alamat)) ?><br>
				Penerima: <?= html_escape($so->pelanggan_cp ?: $so->pelanggan_nama) ?><?php if ($so->pelanggan_telepon): ?> (<?= html_escape($so->pelanggan_telepon) ?>)<?php endif; ?>
			</div>
		</div>
		<div class="right">
			<div class="title">Faktur Penjualan</div>
			<table class="info">
				<tr>
					<td><span>Tanggal</span><b><?= $tgl($so->tanggal) ?></b></td>
					<td><span>Nomor</span><b><?= html_escape($so->no_so) ?></b></td>
				</tr>
				<tr>
					<td><span>Syarat Pembayaran</span><b><?= html_escape(isset($syarat[$so->jenis_bayar]) ? $syarat[$so->jenis_bayar] : $so->jenis_bayar) ?></b></td>
					<td><span>FOB</span><b></b></td>
				</tr>
				<tr>
					<td><span>Ekspedisi</span><b><?= html_escape($so->nama_kendaraan ? $so->nama_kendaraan . ($so->plat_nomor ? ' (' . $so->plat_nomor . ')' : '') : '') ?></b></td>
					<td><span>Tanggal Pengiriman</span><b><?= $tgl($so->tanggal) ?></b></td>
				</tr>
				<tr>
					<td><span>PO No</span><b><?= html_escape($so->no_po) ?></b></td>
					<td><span>Mata Uang</span><b>Indonesian Rupiah</b></td>
				</tr>
			</table>
		</div>
	</div>

	<table class="items">
		<thead>
			<tr>
				<th style="width:120px;">Kode Barang</th>
				<th>Nama Barang</th>
				<th style="width:75px;">Kts.</th>
				<th style="width:110px;">@Harga</th>
				<th style="width:80px;">Diskon</th>
				<th style="width:130px;">Total Harga</th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ($items as $item): ?>
			<tr>
				<td><?= html_escape($item->produk_kode) ?></td>
				<td><?= html_escape($item->produk_nama) ?></td>
				<td class="r"><?= (int) $item->qty ?></td>
				<td class="r"><?= $angka($item->harga_jual) ?></td>
				<td class="r"><?= $angka($item->diskon) ?></td>
				<td class="r"><?= $angka($item->qty * $item->harga_jual - $item->diskon) ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<div class="terbilang">Terbilang : <div><?= html_escape(terbilang($rincian['total'])) ?></div></div>

	<div class="bottom">
		<div>
			<div class="ket">
				<p>Keterangan :</p>
				<p>Ditransfer ke No Rek: <?= count($rek_teks) > 1 ? '<br>' : '' ?><?= implode('<br>', $rek_teks) ?></p>
				<?php if (!empty($so->catatan)): ?><p><?= nl2br(html_escape($so->catatan)) ?></p><?php endif; ?>
			</div>
			<div class="sign">
				Disiapkan Oleh
				<div class="space"></div>
				<b><?= html_escape($so->dibuat_oleh ?: 'Admin') ?></b>
			</div>
		</div>
		<table class="sum">
			<tr><td>Sub Total</td><td class="r"><?= $angka($rincian['subtotal']) ?></td></tr>
			<tr><td>Diskon</td><td class="r"><?= $angka($rincian['diskon']) ?></td></tr>
			<tr><td>PPN (<?= $ppn_label ?>%)</td><td class="r"><?= $angka($rincian['ppn']) ?></td></tr>
			<tr><td>Biaya Lain-lain</td><td class="r"><?= $angka($rincian['biaya_lain']) ?></td></tr>
			<tr class="total"><td>Total</td><td class="r"><?= $angka($rincian['total']) ?></td></tr>
		</table>
	</div>

	<div class="print-bar">
		<button type="button" onclick="window.print()">Cetak</button>
	</div>
</div>
</body>
</html>
