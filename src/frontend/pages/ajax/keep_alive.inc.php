<?php

	header('X-Robots-Tag: noindex');
	header('Content-Type: text/plain; charset='. mb_http_output());

	class_exists('session', true);

	$replies = [
		'Oh it\'s you again!',
		'I see you are still here.',
		'Do you come here a lot?',
		'Nice to see you are still around.',
		'It\'s great to have you here.',
	];

	echo $replies[array_rand($replies)];
	exit;
