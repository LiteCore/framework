// Sidebar app-menu filter.
document.addEventListener('input', function(e) {
	if (!e.target.matches('#sidebar input[name="filter"]')) return;

	const filter = e.target;
	const query = filter.value;
	const apps = document.querySelectorAll('#box-apps-menu .app');

	if (query === '') {
		apps.forEach(a => a.style.display = 'block');
		return;
	}

	const safe = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	const regex = new RegExp(safe, 'ig');
	apps.forEach(app => {
		app.style.display = regex.test(app.textContent) ? '' : 'none';
	});
});
