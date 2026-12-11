<?php

	administrator::require_login();

	document::$title[] = t('title_edit_robots_txt', 'Edit robots.txt');

	breadcrumbs::add(t('title_webtools', 'Webtools'));
	breadcrumbs::add(t('title_edit_robots_txt', 'Edit robots.txt'), document::ilink());

	$file = 'storage://robots.txt';

	if (!$_POST) {
		$_POST['content'] = file_get_contents($file);
	}

	if (!empty($_POST['save'])) {

		try {

			if (file_put_contents($file, $_POST['content']) === false) {
				throw new Exception(t('error_unable_to_write_to_file', 'Unable to write to file'));
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

?>
<article class="card">
	<header class="card-header">
		<div class="card-title">
			<?= $app_icon ?> <?= t('title_edit_robots_txt', 'Edit robots.txt') ?>
		</div>
	</header>

	<div class="card-body">

		<?= f::form_begin('file_form', 'post') ?>

			<label class="form-group" style="max-width: 800px;">
				<div class="form-label"><?= t('title_file', 'File') ?></div>
				<div class="form-input" readonly><?= preg_replace('#^'. preg_quote(FS_DIR_APP, '#') .'#', '', $file) ?></div>
			</label>

			<label class="form-group">
				<div class="form-label"><?= t('title_content', 'Content') ?></div>
				<?= f::form_input_code('content', true) ?>
			</label>

			<div class="card-action">
				<?= f::form_button_predefined('save') ?>
				<?= f::form_button_predefined('cancel') ?>
			</div>

		<?= f::form_end() ?>
	</div>
</article>