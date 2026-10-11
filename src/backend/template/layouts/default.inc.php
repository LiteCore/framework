<!DOCTYPE html>
<html lang="{{language}}" dir="{{text_direction}}"<?php
	$_theme = !empty($_COOKIE['theme']) && in_array($_COOKIE['theme'], ['light', 'dark']) ? $_COOKIE['theme'] : null;
	if ($_theme === 'dark') echo ' class="theme-dark"';
	elseif ($_theme === 'light') echo ' class="theme-light"';
?>>
<head>
<title>{{title}}</title>
<meta charset="{{charset}}">
<meta name="robots" content="noindex, nofollow">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?= f::draw_style('app://backend/template/css/variables.css') ?>
<?= f::draw_style('app://assets/litecore/css/framework.min.css') ?>
<?= f::draw_style('app://backend/template/css/app.min.css') ?>
{{head_tags}}
<style>
:root {
	--default-text-size: <?= isset($_COOKIE['font_size']) ? (int)$_COOKIE['font_size'] : 13 ?>px;
}
</style>
</head>

<body>

<div class="flex-columns flex-nogap">

	<input id="sidebar-compact" type="checkbox" hidden>

	<div id="sidebar" class="hidden-print">

		<a class="logotype" href="<?= document::href_ilink('') ?>">
			<img class="center-block responsive" src="<?= document::href_rlink('storage://images/logotype.png') ?>" alt="<?= settings::get('site_name') ?>">
		</a>

		<div class="filter">
			<?= f::form_input_search('filter', false, ['placeholder' => f::escape_attr(t('title_filter', 'Filter')) . '...', 'autocomplete' => 'off']) ?>
		</div>

		<?php include 'app://backend/partials/box_apps_menu.inc.php'; ?>

		<div class="text-center">
			<a class="platform" href="<?= document::href_ilink('about') ?>">
				<span class="name"><?= PLATFORM_NAME ?>®</span>
				<span class="version"><?= PLATFORM_VERSION ?></span>
			</a>
		</div>

		<div class="copyright text-center">Copyright &copy; <?= date('2012-Y') ?><br>
			<a href="https://www.litecart.net" target="_blank">www.litecart.net</a>
		</div>
	</div>

	<div class="flex-grow">

		<main id="main">
			<div class="container">

				<?php include 'app://backend/partials/site_top_navigation.inc.php'; ?>

				<div id="content">

					{{notices}}

					{{breadcrumbs}}

					{{content}}

				</div>
			</div>
		</main>
	</div>
</div>

{{foot_tags}}
<?= f::draw_script('app://assets/litecore/js/framework.min.js') ?>
<?= f::draw_script('app://backend/template/js/app.min.js') ?>

</body>
</html>