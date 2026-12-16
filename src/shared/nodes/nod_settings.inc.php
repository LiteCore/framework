<?php

	class settings {

		private static $_cache;

		public static function init(): void {

			database::query(
				"select `key`, `value`, `function`
				from ". DB_PREFIX ."settings;"
			)->each(function($setting){

				if (preg_match('#^regional_#', $setting['function'])) {
					$setting['value'] = json_decode($setting['value'], true);
					$language_code = (class_exists('language') && !empty(language::$selected['code'])) ? language::$selected['code'] : 'en';

					foreach([
						$language_code,
						'en',
					] as $code) {
						if (!empty($setting['value'][$code])) {
							$setting['value'] = $setting['value'][$code];
							break;
						}
					}
				}

				self::$_cache[$setting['key']] = $setting['value'];
			});
		}

		## Node specific methods

		public static function get(string $key, mixed $fallback=null): mixed {

			if (!isset(self::$_cache[$key])) {

				$setting = database::query(
					"select `key`, `value`, `function`
					from ". DB_PREFIX ."settings
					where `key` = '". database::input($key) ."'
					limit 1;"
				)->fetch();

				if (!$setting) {
					if ($fallback === null) {
						trigger_error('Unsupported settings key ('. $key .')', E_USER_WARNING);
					}
					return $fallback;
				}

				if (preg_match('#^regional_#', $setting['function'])) {
					$setting['value'] = json_decode($setting['value'], true);
					$language_code = (class_exists('language') && !empty(language::$selected['code'])) ? language::$selected['code'] : 'en';

					foreach([
						$language_code,
						'en',
					] as $code) {
						if (!empty($setting['value'][$code])) {
							$setting['value'] = $setting['value'][$code];
							break;
						}
					}
				}

				self::$_cache[$key] = $setting['value'];
			}

			return self::$_cache[$key];
		}

		public static function set(string $key, mixed $value): void {
			self::$_cache[$key] = $value;
		}
	}
