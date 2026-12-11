<?php

	return [
		// Resources exempt from the login check, tolerant of a trailing slash
		'b:login' => [
			'pattern' => '#^'. BACKEND_ALIAS .'/login/?$#',
			'controller' => 'app://backend/pages/login.inc.php',
			'params' => '',
			'options' => [
				'redirect' => false,
			],
		],
		'b:manifest.json' => [
			'pattern' => '#^'. BACKEND_ALIAS .'/manifest\.json/?$#',
			'controller' => 'app://backend/pages/manifest.json.inc.php',
			'params' => '',
			'options' => [
				'redirect' => false,
			],
		],
		'b:mcp' => [
			'pattern' => '#^'. BACKEND_ALIAS .'/mcp/?$#',
			'controller' => 'app://backend/pages/mcp.inc.php',
			'params' => '',
			'options' => [
				'redirect' => false,
			],
		],
		'b:' => [
			'pattern' => '#^'. BACKEND_ALIAS .'/?$#',
			'controller' => 'app://backend/pages/index.inc.php',
			'params' => '',
			'options' => [
				'redirect' => false,
			],
		],
		'b:*/*' => [
			'pattern' => '#^'. BACKEND_ALIAS .'/(.*?)/(.*?)$#',
			'controller' => 'app://backend/pages/index.inc.php',
			'params' => '',
			'options' => [
				'redirect' => false,
			],
		],
		'b:*' => [
			'pattern' => '#^'. BACKEND_ALIAS .'/(.*)$#',
			'controller' => 'app://backend/pages/$1.inc.php',
			'params' => '',
			'options' => [
				'redirect' => false,
			],
		],
	];
