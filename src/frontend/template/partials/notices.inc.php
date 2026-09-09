<div id="notices">
<?php
	foreach (array_keys($notices) as $type) {
		foreach ($notices[$type] as $notice) {
			switch ($type) {

				case 'errors':
					echo implode(PHP_EOL, [
						'<div class="notice notice-danger">',
						'  '. f::draw_fonticon('icon-exclamation-triangle') . ' ' . $notice,
						'  <a href="#" class="close" data-dismiss="notice">&times;</a>',
						'</div>',
					]);
					break;

				case 'warnings':
					echo implode(PHP_EOL, [
						'<div class="notice notice-warning">'
						 . '  '. f::draw_fonticon('icon-exclamation-triangle') . ' ' . $notice
						 . '<a href="#" class="close" data-dismiss="notice">&times;</a>'
						 . '</div>',
					]);
					break;

				case 'notices':
					echo implode(PHP_EOL, [
						'<div class="notice notice-info">',
						'  '. f::draw_fonticon('icon-info') . ' ' . $notice,
						'  <a href="#" class="close" data-dismiss="notice">&times;</a>',
						'</div>',
					]);
					break;

				case 'success':
					echo implode(PHP_EOL, ['<div class="notice notice-success">',
						'  '. f::draw_fonticon('icon-check') . ' ' . $notice,
						'  <a href="#" class="close" data-dismiss="notice">&times;</a>',
						'</div>',
					]);
					break;
			}
		}
	}
?>
</div>

<script>
	(function() {
		const box = document.getElementById('notices');
		if (box) {
			setTimeout(() => {
				box.style.transition = 'opacity .4s';
				box.style.opacity = '0';
				setTimeout(() => box.style.display = 'none', 400);
			}, 20e3);
			box.addEventListener('click', e => {
				const dismiss = e.target.closest('[data-dismiss="notice"]');
				if (!dismiss) return;
				e.preventDefault();
				const notice = dismiss.parentElement;
				if (!notice) return;
				notice.style.transition = 'max-height .2s, opacity .2s';
				notice.style.overflow = 'hidden';
				notice.style.maxHeight = notice.scrollHeight + 'px';
				requestAnimationFrame(() => {
					notice.style.maxHeight = '0';
					notice.style.opacity = '0';
					setTimeout(() => notice.remove(), 200);
				});
			});
		}
	})();
</script>