/*!
	LiteCore v1.0.0 - Lightweight website core framework built with PHP and HTML.
	Link: https://www.litecore.dev/
	License: CC-BY-ND-4.0
	Author: T. Almroth
*/

/*!
	LiteCore v1.0.0 - Lightweight website core framework built with PHP and HTML.
	Link: https://www.litecore.dev/
	License: CC-BY-ND-4.0
	Author: T. Almroth
*/

// CSRF token — wrap window.fetch so all non-GET requests carry X-CSRF-Token.
(function() {
	const originalFetch = window.fetch ? window.fetch.bind(window) : null;
	if (!originalFetch) return;
	window.fetch = function(input, init) {
		init = init || {};
		const method = (init.method || (input && input.method) || 'GET').toUpperCase();
		if (!/^(GET|HEAD|OPTIONS)$/.test(method) && window._env && window._env.csrf_token) {
			init.headers = Object.assign({}, init.headers || {}, { 'X-CSRF-Token': window._env.csrf_token });
		}
		return originalFetch(input, init);
	};
})();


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


// Keep the admin session alive.
setInterval(function() {
	if (window._env && window._env.platform && window._env.platform.path) {
		fetch(window._env.platform.path + 'ajax/keep_alive', { cache: 'no-store' });
	}
}, 60e3);


// Sidebar app-menu filter — re-bound to the search field as well.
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

// AJAX Search.
(function() {
	let timer = null;
	let xhr = null;

	const searchField = document.querySelector('#search input[name="query"]');
	const searchDropdown = document.querySelector('#search.dropdown');
	const resultsBox = document.querySelector('#search .results');
	if (!searchField || !searchDropdown || !resultsBox) return;

	searchField.addEventListener('focus', () => {
		if (searchField.value) searchDropdown.classList.add('open');
	});

	searchField.addEventListener('blur', () => {
		// Defer — let click handlers on dropdown items register first.
		setTimeout(() => {
			if (!searchDropdown.matches(':hover')) {
				searchDropdown.classList.remove('open');
			}
		}, 0);
	});

	searchField.addEventListener('input', () => {
		if (xhr) {
			try { xhr.abort(); } catch (_) { /* ignore */ }
			xhr = null;
		}

		const value = searchField.value;
		if (value) {
			resultsBox.innerHTML = [
				'<div class="loader-wrapper text-center">',
				'  <div class="loader" style="width: 48px; height: 48px;"></div>',
				'</div>',
			].join('\n');
			searchDropdown.classList.add('open');
		} else {
			resultsBox.innerHTML = '';
			searchDropdown.classList.remove('open');
			return;
		}

		clearTimeout(timer);
		timer = setTimeout(async () => {
			const url = (window._env && window._env.backend && window._env.backend.url ? window._env.backend.url : '')
				+ 'search_results.json?query=' + encodeURIComponent(value);
			const controller = new AbortController();
			xhr = controller;
			try {
				const charset = (document.querySelector('html meta[charset]') || {}).charset || 'utf-8';
				const response = await fetch(url, {
					method: 'GET',
					cache: 'no-store',
					signal: controller.signal,
					headers: { 'Accept': 'application/json; charset=' + charset },
				});
				if (!response.ok) throw new Error(response.statusText);
				const groups = await response.json();
				renderResults(groups);
			} catch (err) {
				if (err.name === 'AbortError') return;
				resultsBox.textContent = (err && err.message) || 'Request failed';
			} finally {
				if (xhr === controller) xhr = null;
			}
		}, 500);
	});

	function escapeHtml(s) {
		return String(s == null ? '' : s)
			.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
	}

	function renderResults(groups) {
		resultsBox.innerHTML = '';
		const stillQuerying = document.querySelector('#search input[name="query"]').value;
		if (!stillQuerying) {
			resultsBox.textContent = 'Search';
			return;
		}
		let appended = 0;
		(groups || []).forEach(group => {
			if (!group.results || !group.results.length) return;
			const heading = document.createElement('h3');
			heading.textContent = group.name;
			resultsBox.appendChild(heading);
			const list = document.createElement('ul');
			list.className = 'flex flex-rows flex-nogap';
			list.setAttribute('data-group', group.name);
			resultsBox.appendChild(list);
			group.results.forEach(result => {
				const li = document.createElement('li');
				li.className = 'result';
				const link = document.createElement('a');
				link.className = 'list-group-item';
				link.href = result.link;
				link.style.borderInlineStart = '3px solid ' + (group.theme && group.theme.color || '');
				link.style.background = (group.theme && group.theme.color ? group.theme.color + '11' : '');
				link.innerHTML = [
					'  <small class="id float-end">#' + escapeHtml(result.id) + '</small>',
					'  <div class="title">' + escapeHtml(result.title) + '</div>',
					'  <div class="description"><small>' + escapeHtml(result.description) + '</small></div>',
				].join('\n');
				li.appendChild(link);
				list.appendChild(li);
				appended++;
			});
		});
		if (!appended) {
			resultsBox.innerHTML = '<p class="text-center no-results"><em>:(</em></p>';
		}
	}

})();


// Theme controls — font size + dark mode toggles.
document.addEventListener('click', function(e) {

	// Font size
	const fontBtn = e.target.closest('button[name="font_size"]');
	if (fontBtn) {
		const root = document.documentElement;
		const current = parseInt(getComputedStyle(root).getPropertyValue('--default-text-size').split('px')[0], 10) || 0;
		const delta = fontBtn.value === 'increase' ? 1 : -1;
		const next = current + delta;
		root.style.setProperty('--default-text-size', next + 'px');
		const path = (window._env && window._env.platform && window._env.platform.path) || '/';
		document.cookie = 'font_size=' + next + '; Path=' + path + '; Max-Age=2592000;';
		return;
	}

	// Dark mode
	const darkInput = e.target.closest('input[name="dark_mode"]');
	if (darkInput) {
		const path = (window._env && window._env.platform && window._env.platform.path) || '/';
		if (darkInput.value == 1) {
			document.cookie = 'dark_mode=1; Path=' + path + '; Max-Age=2592000;';
			document.documentElement.classList.add('dark-mode');
		} else {
			document.cookie = 'dark_mode=0; Path=' + path + '; Max-Age=2592000;';
			document.documentElement.classList.remove('dark-mode');
		}
		return;
	}

});
