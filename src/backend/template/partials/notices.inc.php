<div class="notices">
<?php
	foreach (array_keys($notices) as $type) {
		foreach ($notices[$type] as $notice) {
			switch ($type) {

				case 'errors':
					echo implode(PHP_EOL, [
						'<div class="notice notice-danger">',
						'  <a href="#" class="close" data-dismiss="notice">&times;</a>',
						'  ' . f::draw_fonticon('icon-exclamation-triangle') . ' ' . $notice,
						'</div>',
					]);
					break;

				case 'warnings':
					echo implode(PHP_EOL, [
						'<div class="notice notice-warning">',
						'  <a href="#" class="close" data-dismiss="notice">&times;</a>',
						'  ' . f::draw_fonticon('icon-exclamation-triangle') . ' ' . $notice,
						'</div>',
					]);
					break;

				case 'notices':
					echo implode(PHP_EOL, [
						'<div class="notice notice-default">',
						'  <a href="#" class="close" data-dismiss="notice">&times;</a>',
						'  ' . f::draw_fonticon('icon-info') . ' ' . $notice,
						'</div>',
					]);
					break;

				case 'success':
					echo implode(PHP_EOL, [
						'<div class="notice notice-success">',
						'  <a href="#" class="close" data-dismiss="notice">&times;</a>',
						'  ' . f::draw_fonticon('icon-check') . ' ' . $notice,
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
		const notices = document.querySelector('.notices');
		if (!notices) return;
		setTimeout(() => {
			notices.style.transition = 'opacity .6s';
			notices.style.opacity = '0';
			setTimeout(() => notices.style.display = 'none', 600);
		}, 20e3);
	})();
</script>