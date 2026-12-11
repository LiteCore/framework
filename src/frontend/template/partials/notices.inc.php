<div id="notices" class="notices">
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
						'<div class="notice notice-warning">',
						'	'. f::draw_fonticon('icon-exclamation-triangle') . ' ' . $notice,
						'	<a href="#" class="close" data-dismiss="notice">&times;</a>',
						'	</div>',
					]);
					break;

				case 'notices':
					echo implode(PHP_EOL, [
						'<div class="notice notice-default">',
						'	'. f::draw_fonticon('icon-info') . ' ' . $notice,
						'	<a href="#" class="close" data-dismiss="notice">&times;</a>',
						'</div>',
					]);
					break;

				case 'success':
					echo implode(PHP_EOL, ['<div class="notice notice-success">',
						'	'. f::draw_fonticon('icon-check') . ' ' . $notice,
						'	<a href="#" class="close" data-dismiss="notice">&times;</a>',
						'</div>',
					]);
					break;
			}
		}
	}
?>
</div>

<script>
	setTimeout(function(){
		$('#notices').fadeOut();
	}, 20e3);
	$('.notice [data-dismiss="notice"]').on('click', function(){
		$(this).parent().slideUp();
	});
</script>