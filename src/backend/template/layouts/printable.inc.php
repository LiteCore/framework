<!DOCTYPE html>
<html lang="{{language}}" dir="{{text_direction}}"<?php
	$_theme = !empty($_COOKIE['theme']) && in_array($_COOKIE['theme'], ['light', 'dark']) ? $_COOKIE['theme'] : null;
	if ($_theme === 'dark') echo ' class="theme-dark"';
	elseif ($_theme === 'light') echo ' class="theme-light"';
?>>
<head>
<title>{{title}}</title>
<meta charset="{{charset}}">
<?= f::draw_style('app://backend/template/css/variables.css') ?>
<?= f::draw_style('app://assets/litecore/css/framework.min.css') ?>
<?= f::draw_style('app://assets/litecore/css/printable.min.css') ?>
{{head_tags}}
{{style}}
</head>
<body>

{{content}}

{{foot_tags}}
{{javascript}}

</body>
</html>