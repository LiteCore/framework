// Keep the admin session alive.
setInterval(function() {
	if (window._env && window._env.platform && window._env.platform.path) {
		fetch(window._env.platform.path + 'ajax/keep_alive', { cache: 'no-store' });
	}
}, 60e3);
