<div class="alert <?= $is_konsolidasi ? 'alert-warning' : 'alert-light border' ?> d-flex align-items-center gap-2 py-2 mb-3">
	<i class="bi <?= $is_konsolidasi ? 'bi-diagram-3' : 'bi-building' ?>"></i>
	<div>
		Cakupan laporan: <strong><?= html_escape($scope_label) ?></strong>
		<?php if ($is_konsolidasi): ?>
		<span class="small text-muted ms-1">&middot; transaksi antar PT dalam cakupan dieliminasi pada laba rugi.</span>
		<?php endif; ?>
	</div>
</div>
