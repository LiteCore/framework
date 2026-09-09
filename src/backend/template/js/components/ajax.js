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
