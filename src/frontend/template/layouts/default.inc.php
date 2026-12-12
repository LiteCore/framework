<!DOCTYPE html>
<html lang="{{language}}" dir="{{text_direction}}" class="<?= (isset($_COOKIE['theme']) && $_COOKIE['theme'] == 'dark') ? 'dark-mode' : '' ?>">
<head>
<title>{{title}}</title>
<meta charset="{{charset}}">
<meta name="description" content="{{description}}">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= f::draw_style('app://assets/litecore/css/framework.min.css') ?>
<?= f::draw_style('app://frontend/template/css/variables.css') ?>
<?= f::draw_style('app://frontend/template/css/app.min.css') ?>
{{head_tags}}
</head>
<body>

<div id="page">

	<header>
		<?php if ($important_notice = settings::get('important_notice')) { ?>
		<div id="important-notice">
			<div class="container">
				<div class="notice">
					<?= f::draw_fonticon('icon-info') ?>
					<div class="text"><?= $important_notice ?></div>
				</div>
			</div>
		</div>
		<?php } ?>

		<?php include 'app://frontend/partials/site_navigation.inc.php'; ?>
	</header>

	<main>
		{{notices}}
		{{content}}
	</main>

	<?php include 'app://frontend/partials/site_footer.inc.php'; ?>

</div>

<?php include 'app://frontend/partials/site_cookie_notice.inc.php'; ?>

{{foot_tags}}
<?= f::draw_script('app://assets/litecore/js/framework.min.js') ?>
<?= f::draw_script('app://frontend/template/js/app.min.js') ?>

</body>
</html>