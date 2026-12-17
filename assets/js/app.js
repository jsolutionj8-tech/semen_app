document.addEventListener('DOMContentLoaded', function () {
	var toggleBtn = document.getElementById('sidebarToggle');
	if (!toggleBtn) return;

	toggleBtn.addEventListener('click', function () {
		if (window.innerWidth <= 991) {
			document.body.classList.toggle('sidebar-open');
		} else {
			document.body.classList.toggle('sidebar-collapsed');
		}
	});
});

/**
 * Select2 untuk semua <select class="form-select"> di aplikasi.
 * - Otomatis juga untuk baris item yang ditambahkan belakangan (MutationObserver).
 * - Pilihan lewat Select2 diteruskan sebagai event `change` bawaan browser,
 *   supaya skrip halaman yang memakai addEventListener('change') tetap jalan.
 * - Tambahkan atribut data-no-select2 pada <select> untuk mengecualikannya.
 */
(function ($) {
	if (!$ || !$.fn.select2) return;

	function initSelect2(el) {
		var $el = $(el);
		if ($el.hasClass('select2-hidden-accessible') || el.hasAttribute('data-no-select2')) return;

		var small = $el.hasClass('form-select-sm');
		var $modal = $el.closest('.modal');
		$el.select2({
			theme: 'bootstrap-5',
			width: '100%',
			minimumResultsForSearch: 8,
			dropdownParent: $modal.length ? $modal : $(document.body),
			selectionCssClass: small ? 'select2--small' : '',
			dropdownCssClass: small ? 'select2--small' : '',
			language: {
				noResults: function () { return 'Tidak ditemukan'; },
				searching: function () { return 'Mencari…'; }
			}
		});
	}

	function initIn(root) {
		$(root).find('select.form-select').addBack('select.form-select').each(function () { initSelect2(this); });
	}

	// Teruskan pilihan Select2 sebagai event change bawaan (kecuali select yang
	// punya onchange="..." inline: jQuery sudah memanggilnya sendiri).
	$(document).on('select2:select select2:clear', 'select', function () {
		if (this.onchange) return;
		this.dispatchEvent(new Event('change', { bubbles: true }));
	});

	// Fokus langsung ke kotak pencarian saat dropdown dibuka.
	$(document).on('select2:open', function () {
		var input = document.querySelector('.select2-container--open .select2-search__field');
		if (input) input.focus();
	});

	$(function () {
		initIn(document.body);

		new MutationObserver(function (mutations) {
			mutations.forEach(function (m) {
				m.addedNodes.forEach(function (node) {
					if (node.nodeType === 1 && !$(node).closest('.select2-container').length) initIn(node);
				});
			});
		}).observe(document.body, { childList: true, subtree: true });
	});
})(window.jQuery);
