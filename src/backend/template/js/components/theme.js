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
