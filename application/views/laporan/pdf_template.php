<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
	body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c2b39; }
	h1 { font-size: 16px; margin: 0 0 2px 0; }
	.subtitle { color: #555; margin: 0 0 14px 0; }
	table { width: 100%; border-collapse: collapse; }
	th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; }
	th { background: #1c2b39; color: #fff; }
	tbody tr:nth-child(even) { background: #f5f6f8; }
	td.num, th.num { text-align: right; }
	.summary { margin-top: 16px; width: 40%; margin-left: auto; }
	.summary td { border: none; padding: 3px 7px; }
	.summary tr td:first-child { font-weight: bold; }
	.summary tr td:last-child { text-align: right; }
	.footer-note { margin-top: 20px; color: #888; font-size: 9px; }
</style>
</head>
<body>
	<h1><?= html_escape($title) ?></h1>
	<p class="subtitle"><?= html_escape($subtitle) ?></p>

	<table>
		<thead>
			<tr>
			<?php foreach ($headers as $h): ?>
				<th class="<?= is_numeric(str_replace(array('.', ','), '', $h)) ? 'num' : '' ?>"><?= html_escape($h) ?></th>
			<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
		<?php if (empty($rows)): ?>
			<tr><td colspan="<?= count($headers) ?>" style="text-align:center;">Tidak ada data pada periode ini.</td></tr>
		<?php else: foreach ($rows as $row): ?>
			<tr>
			<?php foreach ($row as $cell): ?>
				<td class="<?= (is_int($cell) || is_float($cell)) ? 'num' : '' ?>"><?= is_scalar($cell) ? html_escape($cell) : '' ?></td>
			<?php endforeach; ?>
			</tr>
		<?php endforeach; endif; ?>
		</tbody>
	</table>

	<?php if (!empty($summary)): ?>
	<table class="summary">
		<?php foreach ($summary as $label => $value): ?>
		<tr><td><?= html_escape($label) ?></td><td><?= html_escape($value) ?></td></tr>
		<?php endforeach; ?>
	</table>
	<?php endif; ?>

	<p class="footer-note">Dicetak dari Material Management pada <?= date('d/m/Y H:i') ?>.</p>
</body>
</html>
