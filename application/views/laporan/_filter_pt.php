<?php if (!empty($pt_list)): ?>
			<div class="col-sm-3">
				<select name="pt" class="form-select" title="Cakupan perusahaan">
					<option value="">Perusahaan aktif (<?= html_escape($current_user['company_nama']) ?>)</option>
					<option value="all" <?= $pt === 'all' ? 'selected' : '' ?>>&#9733; Konsolidasi semua perusahaan</option>
					<?php foreach ($pt_list as $c): ?>
					<option value="<?= $c->id ?>" <?= (string) $pt === (string) $c->id ? 'selected' : '' ?>><?= html_escape($c->kode . ' - ' . $c->nama) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
<?php endif; ?>
