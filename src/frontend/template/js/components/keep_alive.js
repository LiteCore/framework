// Keep-alive — pings the storefront at 60s intervals when configured.
setInterval(function() {
	if (window._env && window._env.keep_alive_url) {
		fetch(window._env.keep_alive_url, { cache: 'no-store' });
	}
}, 60e3);
