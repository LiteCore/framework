/*!
	LiteCore v1.0.0 - Lightweight website core framework built with PHP and HTML.
	Link: https://www.litecore.dev/
	License: CC-BY-ND-4.0
	Author: T. Almroth
*/

waitFor('jQuery', ($) => {

	// Keep-alive
	if (_env && _env.keep_alive_url) {
		setInterval(function() {
			$.get({
				url: _env.keep_alive_url,
				cache: false
			})
		}, 60e3)
	}

});

waitFor('jQuery', ($) => {

	// Theme toggle
	$('input[name="theme"]').on('click', function(){
		if ($(this).val() == 'dark') {
			document.cookie = `theme=dark; Path=${_env.platform.path}; Max-Age=2592000;`;
			$('html').addClass('dark-mode');
		} else {
			document.cookie = `theme=light; Path=${_env.platform.path}; Max-Age=2592000;`;
			$('html').removeClass('dark-mode');
		}
	});

});
