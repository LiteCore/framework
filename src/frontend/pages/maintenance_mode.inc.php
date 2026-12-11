<?php

	/*!
	 * If you would like to maintain visual changes in a separate file, create the following template file for your HTML:
	 *
	 *   ~/frontend/template/pages/maintenance_mode.inc.php
	 */

	http_response_code(503);

	document::$layout = 'blank';

	$_page = new ent_view('app://frontend/template/pages/maintenance_mode.inc.php');

	// Place your snippets here
	// ...

	if (is_file($_page->view)) {
		echo $_page->render();
		return;
	} else {
		extract($_page->snippets);
	}

?>
<style>
body {
	padding: 60px 15px;
}
#box-maintenance-mode {
	display: block;
	text-align: center;
	padding: 30px;
	border: 1px solid var(--card-border-color);
	border-radius: var(--card-border-radius);
	background: var(--card-background);
	margin: 0 auto;
	max-width: 640px;
}
#box-maintenance-mode img {
	max-width: 250px;
	max-height: 60px;
}
</style>

<main id="content" class="container">

	{{notices}}

	<section id="box-maintenance-mode">
		<img src="<?= document::href_rlink('storage://images/logotype.svg') ?>" alt="<?= settings::get('site_name') ?>" title="<?= settings::get('site_name') ?>">
		<hr>
		<h1><?= t('maintenance_mode:title', 'Maintenance Mode') ?></h1>
		<p><?= t('maintenance_mode:description', 'This site is currently in maintenance mode. We\'ll be back shortly.') ?></p>
	</section>

</main>