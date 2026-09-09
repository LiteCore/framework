<?php

/*!
 * If you would like to maintain visual changes in a separate file, create the following template file for your HTML:
 *
 *   ~/frontend/template/partials/site_cookie_notice.inc.php
 */

	if (!settings::get('cookie_policy')) return;

	$_partial = new ent_view('app://frontend/template/partials/site_cookie_notice.inc.php');

	// Place your snippets here
	// ...

	if (is_file($_partial->view)) {
		echo $_partial->render();
		return;
	} else {
		extract($_partial->snippets);
	}

?>
<?php if (!isset($_COOKIE['cookies_accepted'])) { ?>
<div id="box-cookie-notice">
	<div class="container">
		<div class="notice">
			<?php echo strtr(t('text_cookie_notice', 'We rely on <a href="{url}">cookies</a> for storing your shopping cart and regional settings between visits and to understand how our customers use our website.'), ['{url}' => document::href_ilink('information', ['page_id' => settings::get('cookie_policy')])]); ?>
		</div>

		<div class="buttons text-center">
			<?php echo f::form_button('accept_cookies', ['1', t('text_accept_cookies', 'Accept Cookies')], 'button', ['style' => 'font-weight: bold;']); ?>
			<?php echo f::form_button('reject_cookies', ['0', t('text_reject', 'Reject')], 'button'); ?>
		</div>
	</div>
</div>
<?php } ?>

<script>
	(function() {
		const box = document.getElementById('box-cookie-notice');
		if (!box) return;
		const fire = (eventName) => {
			document.dispatchEvent(new CustomEvent(eventName));
		};

		<?php if (!isset($_COOKIE['cookies_accepted'])) { ?>
		const accept = box.querySelector('button[name="accept_cookies"]');
		const reject = box.querySelector('button[name="reject_cookies"]');
		const cookiePath = '<?php echo WS_DIR_APP; ?>';
		if (accept) {
			accept.addEventListener('click', () => {
				box.style.transition = 'opacity .2s';
				box.style.opacity = '0';
				setTimeout(() => box.style.display = 'none', 200);
				document.cookie = 'cookies_accepted=1; Max-Age=' + (365 * 24 * 60 * 60) + '; Path=' + cookiePath + '; SameSite=Lax';
				fire('cookiesAccepted');
			});
		}
		if (reject) {
			reject.addEventListener('click', () => {
				box.style.transition = 'opacity .2s';
				box.style.opacity = '0';
				setTimeout(() => box.style.display = 'none', 200);
				document.cookie = 'cookies_accepted=0; Expires=0; Path=' + cookiePath + '; SameSite=Lax';
			});
		}
		<?php } ?>

		document.addEventListener('cookiesAccepted', () => {
			// Run code here for when cookies are accepted
		});

		if (document.cookie.match(/cookies_accepted=1/)) {
			fire('cookiesAccepted');
		}
	})();
</script>
