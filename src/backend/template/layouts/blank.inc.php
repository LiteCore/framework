<!DOCTYPE html>
<html lang="{{language}}" dir="{{text_direction}}"<?php
	$_theme = !empty($_COOKIE['theme']) && in_array($_COOKIE['theme'], ['light', 'dark']) ? $_COOKIE['theme'] : null;
	if ($_theme === 'dark') echo ' class="theme-dark"';
	elseif ($_theme === 'light') echo ' class="theme-light"';
?>>
<head>
<title>{{title}}</title>
<meta charset="{{charset}}">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= f::draw_style('app://backend/template/css/variables.css') ?>
<?= f::draw_style('app://assets/litecore/css/framework.min.css') ?>
<?= f::draw_style('app://backend/template/css/app.min.css') ?>
{{head_tags}}
</head>
<body>

{{content}}

{{foot_tags}}
<?= f::draw_script('app://assets/litecore/js/framework.min.js') ?>
<?= f::draw_script('app://backend/template/js/app.min.js') ?>

</body>
</html>