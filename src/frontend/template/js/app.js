/*!
	LiteCore v1.0.0 - Lightweight website core framework built with PHP and HTML.
	Link: https://www.litecore.dev/
	License: CC-BY-ND-4.0
	Author: T. Almroth
*/

// Keep-alive — pings the storefront at 60s intervals when configured.
setInterval(function() {
	if (window._env && window._env.keep_alive_url) {
		fetch(window._env.keep_alive_url, { cache: 'no-store' });
	}
}, 60e3);
