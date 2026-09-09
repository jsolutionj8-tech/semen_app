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
