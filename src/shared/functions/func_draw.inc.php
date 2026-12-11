<?php

	function draw_element(string $tag, array $attributes=[], string $content=''): string {

		if (is_array($attributes)) {
			$parts = array_map(function($key, $value) {

				$boolean_attributes = [
					'allowfullscreen', 'async', 'autofocus', 'autoplay', 'checked', 'controls', 'default',
					'defer', 'disabled', 'formnovalidate', 'hidden', 'inert', 'ismap', 'itemscope',
					'loop', 'multiple', 'muted', 'nomodule', 'novalidate', 'open', 'playsinline',
					'readonly', 'required', 'reversed', 'selected',
				];

				if (in_array(strtolower((string)$key), $boolean_attributes, true)) {

					if ($value === false || $value === null) {
						return '';
					}

					return $key;
				} else {
					return $key .'="'. f::escape_attr($value) .'"';
				}

			}, array_keys($attributes), $attributes);

			$attributes = implode(' ', array_filter($parts, fn($p) => $p !== ''));
		}

		if (in_array($tag, ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr'])) {
			if ($content) {
				trigger_error('Self-closing tags should not have content', E_USER_WARNING);
			}
			return '<'. $tag . ($attributes ? ' '. $attributes : '') .'>';
		}

		if (preg_match('#^<[a-z]#i', $content, $m)) {
			return implode(PHP_EOL, [
				'<'. $tag . ($attributes ? ' '. $attributes : '') .'>',
				'  '. $content,
				'</'. $tag .'>',
			]);
		}

		return '<'. $tag . ($attributes ? ' ' . $attributes : '') .'>'. $content .'</'. $tag .'>';
	}

	function draw_fonticon(string $icon, array|string $attributes=[]): string {

		if (!$icon) {
			return '';
		}

		$attributes = is_array($attributes) ? $attributes : f::form_attributes($attributes);

		switch(true) {

			// Graphics elements
			case (preg_match('#\.(avif|gif|jpe?g|jxl|png|webp|svg)$#', $icon)):
				return draw_element('img', ['class' => 'icon', 'src' => document::rlink($icon), ...$attributes]);

			// LiteCore Fonticons
			case (preg_match('#^icon-#', $icon)):
				return draw_element('i', ['class' => 'icon '. $icon, ...$attributes]);

			// Bootstrap Icons
			case (preg_match('#^bi-#', $icon)):
				document::$head_tags['bootstrap-icons'] = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">';
				return draw_element('i', ['class' => 'bi '. $icon, ...$attributes]);

			// Fontawesome 4
			case (preg_match('#^fa-#', $icon)):
				trigger_error('Fontawesome 4 icon `'. f::escape_html($icon) .'` is deprecated. Please use Fontawesome 5 instead.', E_USER_DEPRECATED);
				document::$head_tags['fontawesome4'] = '<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/v4-shims.css">';
				document::$head_tags['fontawesome5'] = '<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css">';
				return draw_element('i', ['class' => 'fa '. $icon, ...$attributes]);

			// Fontawesome 7
			case (substr($icon, 0, 6) == 'fa fa-'):
			case (substr($icon, 0, 7) == 'far fa-'):
			case (substr($icon, 0, 7) == 'fab fa-'):
			case (substr($icon, 0, 7) == 'fas fa-'):
				document::$foot_tags['fontawesome7'] = '<script src="https://use.fontawesome.com/releases/v7.1.0/js/all.js" crossorigin="anonymous"></script>';
				return draw_element('i', ['class' => $icon, ...$attributes]);

			// Foundation
			case (preg_match('#^fi-#', $icon)):
				document::$head_tags['foundation-icons'] = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/foundation-icons/latest/foundation-icons.min.css">';
				return draw_element('i', ['class' => $icon, ...$attributes]);

			// Ion Icons
			case (preg_match('#^ion-#', $icon)):
				document::$head_tags['ionicons'] = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/ionicons/latest/css/ionicons.min.css">';
				return draw_element('i', ['class' => $icon, ...$attributes]);

			// Material Design Icons
			case (preg_match('#^mdi-#', $icon)):
				document::$head_tags['material-design-icons'] = '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@mdi/font/css/materialdesignicons.min.css">';
				return draw_element('i', ['class' => 'mdi '. $icon, ...$attributes]);
		}

		return match($icon) {
			'add'         => draw_fonticon('icon-plus'),
			'cancel'      => draw_fonticon('icon-times'),
			'create'      => draw_fonticon('icon-square-pen'),
			'company'     => draw_fonticon('icon-building', 'style="color: #888;"'),
			'delete'      => draw_fonticon('icon-trash'),
			'download'    => draw_fonticon('icon-download'),
			'edit'        => draw_fonticon('icon-pen'),
			'failed'      => draw_fonticon('icon-times', 'style="color: #c00;"'),
			'false'       => draw_fonticon('icon-times', 'style="color: #c00;"'),
			'female'      => draw_fonticon('icon-female', 'style="color: #e77be9;"'),
			'folder'      => draw_fonticon('icon-folder', 'style="color: #cc6;"'),
			'folder-open' => draw_fonticon('icon-folder-open', 'style="color: #cc6;"'),
			'group'       => draw_fonticon('icon-group', 'style="color: #888;"'),
			'remove'      => draw_fonticon('icon-times', 'style="color: #c33;"'),
			'male'        => draw_fonticon('icon-male', 'style="color: #0a94c3;"'),
			'move-up'     => draw_fonticon('icon-arrow-up', 'style="color: #39c;"'),
			'move-down'   => draw_fonticon('icon-arrow-down', 'style="color: #39c;"'),
			'ok'          => draw_fonticon('icon-check', 'style="color: #8c4;"'),
			'on'          => draw_fonticon('icon-bullet', 'style="color: #8c4;"'),
			'off'         => draw_fonticon('icon-bullet', 'style="color: #f64;"'),
			'print'       => draw_fonticon('icon-print', 'style="color: #ded90f;"'),
			'remove'      => draw_fonticon('icon-times', 'style="color: #c00;"'),
			'secure'      => draw_fonticon('icon-lock'),
			'semi-off'    => draw_fonticon('icon-bullet', 'style="color: #ded90f;"'),
			'save'        => draw_fonticon('icon-memory-card'),
			'send'        => draw_fonticon('icon-paper-plane'),
			'success'     => draw_fonticon('icon-check', 'style="color: #8c4;"'),
			'true'        => draw_fonticon('icon-check', 'style="color: #8c4;"'),
			'user'        => draw_fonticon('icon-user', 'style="color: #888;"'),
			'warning'     => draw_fonticon('icon-exclamation-triangle', 'style="color: #c00;"'),
		};

		trigger_error('Unknown font icon ('. $icon .')', E_USER_WARNING);

		return '';
	}

	function draw_image(string $image, int|null $width=null, int|null $height=null, string $clipping='fit', array|string $attributes=[]): string {

		$attributes = is_array($attributes) ? $attributes : f::form_attributes($attributes);

		if ($width && $height) {
			if (preg_match('#style="#', $attributes)) {
				$attributes = preg_replace('#style="(.*?)"#', 'style="$1 aspect-ratio: '. f::image_aspect_ratio($width, $height) .';"', $attributes);
			} else {
				$attributes .= ' style="aspect-ratio: '. f::image_aspect_ratio($width, $height) .';"';
			}
		}

		return draw_element('img', ['class' => $clipping, 'src' => document::rlink($image), ...$attributes]);
	}

	function draw_script(string $src): string {

		if (preg_match('#^(app|storage)://#', $src)) {
			$checksum = base64_encode(hash_file('sha256', $src, true));
			return draw_element('script', ['src' => document::href_rlink($src), 'defer' => true, 'nonce' => security::$data['nonce'], 'integrity' => 'sha256-'. $checksum,]);
		}

		return draw_element('script', ['src' => document::href_link($src), 'defer' => true, 'nonce' => security::$data['nonce']], $content);
	}

	function draw_style(string $href): string {

		if (preg_match('#^(app|storage)://#', $href)) {
			$checksum = base64_encode(hash_file('sha256', $href, true));
			return draw_element('link', ['rel' => 'stylesheet', 'href' => document::href_rlink($href), 'nonce' => security::$data['nonce'], 'integrity' => 'sha256-'. $checksum, ]);
		}

		return draw_element('link', ['rel' => 'stylesheet', 'href' => document::href_link($href), 'nonce' => security::$data['nonce']]);
	}

	function draw_thumbnail(string $image, int $width=0, int $height=0, string $clipping='fit', array|string $attributes=[]): string {

		if (!$image || !is_file($image)) {
			$image = 'storage://images/no_image.png';
		}

		if (!$width && !$height) {
			$entity = new ent_image($image);
			$width = $entity->width;
			$height = $entity->height;
		}

		$target_ratio = match($clipping) {
			'product' => settings::get('product_image_ratio'),
			'category' => settings::get('category_image_ratio'),
			default => (new ent_image($image))->aspect_ratio
		};

		$attributes = is_array($attributes) ? $attributes : f::form_attributes($attributes);

		if (!$width) {
			[$width, $height] = f::image_scale_by_height($height, $target_ratio);
		}

		if (!$height) {
			[$width, $height] = f::image_scale_by_width($width, $target_ratio);
		}

		if (empty($aspect_ratio)) {
			$aspect_ratio = f::image_aspect_ratio($width, $height);
		}

		$clipping = match(strtolower($clipping)) {
			'' => '',
			'fit' => 'fit',
			'crop' => 'crop',
			default => trigger_error('Invalid clipping mode ('. $clipping .')', E_USER_WARNING),
		};

		$thumbnail = f::image_thumbnail($image, $width, $height);
		$thumbnail_2x = f::image_thumbnail($image, $width*2, $height*2);

		if ($width && $height) {
			if (!empty($attributes['style'])) {
				$attributes['style'] .= ' aspect-ratio: '. $aspect_ratio .';';
			} else {
				$attributes['style'] = 'aspect-ratio: '. $aspect_ratio .';';
			}
		}

		return draw_element('img', [
			'class' => 'thumbnail '. f::escape_attr($clipping),
			'src' => document::href_rlink($thumbnail),
			'srcset' => document::href_rlink($thumbnail) .' 1x, '. document::href_rlink($thumbnail_2x) .' 2x',
			...$attributes,
		]);
	}


	function draw_lightbox(string $selector='', array $attributes=[]): void {

		if (!$selector && !$attributes) return;

		if (preg_match('#^(https?:)?//#', $selector)) {
			$js = ['$.litebox(\''. $selector .'\', {'];

		} else if ($selector) {
			$js = ['$(\''. $selector .'\').litebox({'];

		} else {
			$js = ['$.litebox({'];
		}

		foreach ($attributes as $key => $value) {
			switch (gettype($attributes[$key])) {

				case 'NULL':
					$js[] = '  '. $key .': null,';
					break;

				case 'boolean':
					$js[] = '  '. $key .': '. ($value ? 'true' : 'false') .',';
					break;

				case 'integer':
					$js[] = '  '. $key .': '. $value .',';
					break;

				case 'string':
					if (preg_match('#^\s*function\s*\(#', $value)) {
						$js[] = '  '. $key .': '. $value .',';
					} else {
						$js[] = '  '. $key .': "'. addslashes($value) .'",';
					}
					break;

				case 'array':
					$js[] = '  '. $key .': ["'. implode('", "', $value) .'"],';
					break;
			}
		}

		$js[] = '});';

		document::add_script($js, 'litebox-'. $selector);
	}

	function draw_pagination(int $pages): string|false {

		$pages = ceil($pages);

		if ($pages < 2) return false;

		if (!isset($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
			 $_GET['page'] = 1;
		}

		if ($_GET['page'] > 1) {
			document::$head_tags['prev'] = '<link rel="prev" href="'. document::href_link($_SERVER['REQUEST_URI'], ['page' => $_GET['page']-1]) .'">';
		}

		if ($_GET['page'] < $pages) {
			document::$head_tags['next'] = '<link rel="next" href="'. document::href_link($_SERVER['REQUEST_URI'], ['page' => $_GET['page']+1]) .'">';
		}

		if ($_GET['page'] < $pages) {
			document::$head_tags['prerender'] = '<link rel="prerender" href="'. document::href_link($_SERVER['REQUEST_URI'], ['page' => $_GET['page']+1]) .'">';
		}

		if (isset(route::$selected['endpoint']) && route::$selected['endpoint'] == 'backend') {
			$pagination = new ent_view('app://backend/template/partials/pagination.inc.php');
		} else {
			$pagination = new ent_view('app://frontend/template/partials/pagination.inc.php');
		}

		$pagination->snippets['items'] = [];

		$pagination->snippets['items'][] = [
			'page' => $_GET['page']-1,
			'title' => t('title_previous', 'Previous'),
			'link' => document::link($_SERVER['REQUEST_URI'], ['page' => $_GET['page']-1]),
			'rel'	=> 'prev',
			'disabled' => ($_GET['page'] <= 1),
			'active' => false,
		];

		for ($i=1; $i<=$pages; $i++) {

			if ($i < $pages-5) {
				if ($i > 1 && $i < $_GET['page'] - 1 && $_GET['page'] > 4) {
					$rewind = round(($_GET['page'] - 1) / 2);
					$pagination->snippets['items'][] = [
						'page' => $rewind,
						'title' => ($rewind == $_GET['page']-2) ? $rewind : '...',
						'link' => document::link($_SERVER['REQUEST_URI'], ['page' => $rewind]),
						'disabled' => false,
						'active' => false,
					];
					$i = $_GET['page'] - 1;
					if ($i > $pages-4) $i = $pages-4;
				}
			}

			if ($i > 5) {
				if ($i > $_GET['page'] + 1 && $i < $pages) {
					$forward = round(($_GET['page']+1+$pages)/2);
					$pagination->snippets['items'][] = [
						'page' => $forward,
						'title' => ($forward == $_GET['page']+2) ? $forward : '...',
						'link' => document::link($_SERVER['REQUEST_URI'], ['page' => $forward]),
						'disabled' => false,
						'active' => false,
					];
					$i = $pages;
				}
			}

			$pagination->snippets['items'][] = [
				'page' => $i,
				'title' => $i,
				'link' => document::link($_SERVER['REQUEST_URI'], ['page' => $i]),
				'disabled' => false,
				'active' => ($i == $_GET['page']),
			];
		}

		$pagination->snippets['items'][] = [
			'page' => $_GET['page']+1,
			'title' => t('title_next', 'Next'),
			'link' => document::link($_SERVER['REQUEST_URI'], ['page' => $_GET['page']+1]),
			'rel'	=> 'next',
			'disabled' => ($_GET['page'] >= $pages) ? true : false,
			'active' => false,
		];

		return (string)$pagination;
	}

	// ▮▮▮▯▯▯▯▯▯▯▯▯▯▯▯ 25%
	function draw_progress_bar(float $progress, int $width=15): string {
		$percentage = floor($progress);
		return str_pad(str_repeat("\u{25AE}", floor(($width / 100) * $percentage)), $width, "\u{25AF}", STR_PAD_RIGHT) . ' '. $percentage .'%';
	}