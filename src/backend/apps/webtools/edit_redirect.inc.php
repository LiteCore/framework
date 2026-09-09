<?php

	administrator::require_login();

	if (!empty($_GET['redirect_id'])) {
		$redirect = new ent_redirect($_GET['redirect_id']);
	} else {
		$redirect = new ent_redirect();
		if (isset($_GET['status'])) {
			$redirect->data['status'] = null;
		}
		if (isset($_GET['destination'])) {
			$redirect->data['destination'] = null;
		}
	}

	document::$title[] = !empty($redirect->data['id']) ? t('title_edit_redirect', 'Edit Redirect') : t('title_create_new_redirect', 'Create New Redirect');

	breadcrumbs::add(t('title_webtools', 'Webtools'));
	breadcrumbs::add(t('title_redirects', 'Redirects'), document::ilink(__APP__.'/redirects'));
	breadcrumbs::add(!empty($redirect->data['id']) ? t('title_edit_redirect', 'Edit Redirect') : t('title_create_new_redirect', 'Create New Redirect'));

	if (!$_POST) {
		$_POST = $redirect->data;
	}

	if (isset($_POST['save'])) {

		try {

			if (empty($_POST['status'])) {
				$_POST['status'] = 0;
			}

			foreach ([
				'status',
				'immediate',
				'pattern',
				'destination',
				'http_response_code',
				'valid_from',
				'valid_to',
			] as $field) {
				if (isset($_POST[$field])) {
					$redirect->data[$field] = $_POST[$field];
				}
			}

			$redirect->save();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::link('', ['doc' => 'redirects'], ['app']), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($redirect->data['id'])) {
				throw new Exception(t('error_must_provide_url', 'You must provide a url'));
			}

			$redirect->delete();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::link('', ['doc' => 'redirects'], ['app']), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	$hostname = preg_replace('#^www\.#', '', $_SERVER['HTTP_HOST']);

	$protocol_options = [
		['', 'HTTP or HTTPS'],
		['http', 'HTTP only'],
		['https', 'HTTPS only'],
	];

	$domain_options = [
		['', t('text_irrelevant', 'Irrelevant')],
		['=', t('text_matches_exactly', 'Matches exactly')],
		['*', t('text_contains', 'Contains')],
		['^', t('text_starts_with', 'Starts with')],
		['$', t('text_ends_with', 'Ends with')],
		['regex', t('text_matches_regex', 'Matches RegEx')],
	];

	$path_options = [
		['', t('text_irrelevant', 'Irrelevant')],
		['=', t('text_matches_exactly', 'Matches exactly')],
		['*', t('text_contains', 'Contains')],
		['^', t('text_starts_with', 'Starts with')],
		['$', t('text_ends_with', 'Ends with')],
		['regex', t('text_matches_regex', 'Matches RegEx')],
	];

	$query_options = [
		['', t('text_irrelevant', 'Irrelevant')],
		['=', t('text_matches_exactly', 'Matches exactly')],
		['*', t('text_contains', 'Contains')],
		['^', t('text_starts_with', 'Starts with')],
		['$', t('text_ends_with', 'Ends with')],
		['regex', t('text_matches_regex', 'Matches RegEx')],
	];

	if (empty($_POST['pattern'])) {
		$_POST['pattern'] = '^https?://[^/]*.*?(\\?|$)';
	}

	$type_options = [
		[301, '301 Moved Permanently'],
		[302, '302 Found'],
		[303, '303 See Other'],
		[307, '307 Temporary Redirect'],
		[308, '308 Permanent Redirect'],
	];

?>
<div class="card">
	<div class="card-header">
		<h1 class="card-title"><?php echo $app_icon; ?> <?php echo !empty($redirect->data['id']) ? t('title_edit_redirect', 'Edit Redirect') : t('title_create_new_redirect', 'Create New Redirect'); ?></h1>
	</div>

	<div class="card-body">
		<?php echo f::form_begin('redirect_form', 'post', false, false, ['autocomplete' => 'off', 'style' => 'max-width: 720px;']); ?>

			<div class="grid">
				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?php echo t('title_status', 'Status'); ?></div>
						<?php echo f::form_toggle('status', 'e/d', true); ?>
					</label>
				</div>
			</div>

			<div class="form-group">
				<?php echo f::form_radio_button('immediate', ['1', t('title_immediately', 'Immediately')], true); ?>
				<div><?php echo t('text_perform_redirect_immediately', 'Perform a redirect immediately once the URL is requested.'); ?></div>
			</div>

			<div class="form-group">
				<?php echo f::form_radio_button('immediate', ['0', t('title_last_destination', 'Last Destination')], !file_get_contents('php://input') ? '0' : true); ?>
				<div><?php echo t('text_perform_redirect_last_destination', 'Perform a redirect as a last destination when there is no resource matching the requested URL.'); ?></div>
			</div>

			<fieldset id="regex-helper" style="margin-bottom: 2em;">
				<legend>
					<strong>
						<?php echo f::form_checkbox('use_helper', ['1', t('text_use_regex_helper', 'Use regex helper')]); ?>
					</strong>
				</legend>

				<div class="grid form-group">
					<div class="col-md-4">
						<?php echo t('title_http_protocol', 'HTTP Protocol'); ?>
					</div>
					<div class="col-md-8">
						<?php echo f::form_select('regex_helper[protocol][criteria]', $protocol_options, true, ['style' => 'width: auto;']); ?>
					</div>
				</div>

				<div class="grid form-group">
					<div class="col-md-4">
						<?php echo t('title_domain_name', 'Domain Name'); ?>
					</div>
					<div class="col-md-8">
						<div class="input-group">
							<?php echo f::form_select('regex_helper[domain][operator]', $domain_options, true, ['style' => 'width: auto;']); ?>
							<?php echo f::form_input_text('regex_helper[domain][criteria]', true, ['required' => '', 'placeholder' => 'Example: domain.com']); ?>
						</div>
					</div>
				</div>

				<div class="grid form-group">
					<div class="col-md-4">
						<?php echo t('title_path', 'Path'); ?>
					</div>
					<div class="col-md-8">
						<div class="input-group">
							<?php echo f::form_select('regex_helper[path][operator]', $path_options, true, ['style' => 'width: auto;']); ?>
							<?php echo f::form_input_text('regex_helper[path][criteria]', true, ['required' => '', 'placeholder' => 'Example: /path/to/document']); ?>
						</div>
					</div>
				</div>

				<div class="grid form-group">
					<div class="col-md-4">
						<?php echo t('title_query_parameters', 'Query Parameters'); ?>
					</div>
					<div class="col-md-8">
						<div class="input-group">
							<?php echo f::form_select('regex_helper[query][operator]', $query_options, true, ['style' => 'width: auto;']); ?>
							<?php echo f::form_input_text('regex_helper[query][criteria]', true, ['required' => '', 'placeholder' => 'Example: foo=bar', 'disabled' => '']); ?>
						</div>
					</div>
				</div>

			</fieldset>

			<label class="form-group">
				<div class="form-label"><?php echo t('title_url_regex_pattern', 'URL Regex Pattern'); ?></div>
				<?php echo f::form_input_text('pattern', true, ['list' => 'sources', 'required' => '']); ?>
				<datalist id="sources">
					<option value="^https://<?php echo strtr($hostname, ['.' => '\\.']); ?>/path/to/file(\?|$)">Exact match of path with optional query at the end</option>
					<option value="^https://<?php echo strtr($hostname, ['.' => '\\.']); ?>/path/to/file\?foo=bar$">Exact match of path and query on specific domain and protocol</option>
					<option value="^https://<?php echo strtr($hostname, ['.' => '\\.']); ?>/path/to/file?id=(1|2|3)$">Match a query with id 1, 2, or 3 on a specific domain and protocol</option>
					<option value="^https?://(www\.)?<?php echo strtr($hostname, ['.' => '\\.']); ?>/path/to/file$">Match path on a specific domain with our without www</option>
					<option value="^https?://[^/]*/path/to/file">Match path on any domain and protocol</option>
					<option value="^https?://[^/]*/([a-z]{2}/)?path/to/file">Match path with any language prefix on any domain and protocol</option>
					<option value="^...">URL begins with</option>
					<option value="...$">URL ends with</option>
					<option value="\.">Matches a dot</option>
					<option value="\?">Matches a question mark</option>
					<option value="\??">Matches an optional question mark</option>
				</datalist>
			</label>

			<label class="form-group">
				<div class="form-label"><?php echo t('title_destination', 'Destination'); ?></div>
				<div class="input-group">
					<?php echo f::form_input_text('destination', true, ['list' => 'destinations', 'required' => '']); ?>
					<?php echo f::form_select('http_response_code', $type_options, true, ['required' => '']); ?>
				</div>
				<datalist id="destinations">
					<option value="https://<?php echo $hostname; ?>/path/to/file">Exact URL</option>
					<option value="/path/to/file">Absolute path relative to the domain</option>
					<option value="$1">Output first matched paranthesis group</option>
				</datalist>
			</label>

			<div class="grid">
				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?php echo t('title_valid_from', 'Valid From'); ?></div>
						<?php echo f::form_input_datetime('valid_from', true); ?>
					</label>
				</div>

				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?php echo t('title_valid_to', 'Valid To'); ?></div>
						<?php echo f::form_input_datetime('valid_to', true); ?>
					</label>
				</div>
			</div>

			<?php if (empty($redirect->data['id'])) { ?>
			<div class="grid">
				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?php echo t('title_redirects', 'Redirects'); ?></div>
						<div class="form-input" readonly><?php echo (int)$redirect->data['total_redirects']; ?></div>
					</label>
				</div>

				<div class="col-md-6">
					<label class="form-group">
						<div class="form-label"><?php echo t('title_last_redirected', 'Last Redirected'); ?></div>
						<div class="form-input" readonly><?php echo $redirect->data['last_redirected'] ? f::datetime_when($redirect->data['last_redirected']): '-'; ?></div>
					</label>
				</div>
			</div>
			<?php } ?>

		<?php echo f::form_end(); ?>
	</div>

	<div class="card-action">
		<?php echo f::form_button_predefined('save'); ?>
		<?php echo (!empty($redirect->data['id'])) ? f::form_button_predefined('delete') : ''; ?>
		<?php echo f::form_button_predefined('cancel'); ?>
	</div>
</div>

<script>
	(function() {
		const useHelper = document.querySelector('input[name="use_helper"]');
		const helper = document.getElementById('regex-helper');
		const patternInput = document.querySelector('input[name="pattern"]');

		if (useHelper) {
			useHelper.addEventListener('change', function() {
				if (!helper || !useHelper) return;
				helper.disabled = !useHelper.checked;
				if (patternInput) patternInput.readOnly = useHelper.checked;
			});
			if (helper) helper.disabled = !useHelper.checked;
			if (patternInput) patternInput.readOnly = useHelper.checked;
		}

		function bindCriteriaToggle(selectName, inputName) {
			const select = document.querySelector('select[name="' + selectName + '"]');
			const input = document.querySelector('input[name="' + inputName + '"]');
			if (!select || !input) return;
			select.addEventListener('change', function() { input.disabled = !select.value; });
			input.disabled = !select.value;
		}
		bindCriteriaToggle('regex_helper[domain][operator]', 'regex_helper[domain][criteria]');
		bindCriteriaToggle('regex_helper[path][operator]', 'regex_helper[path][criteria]');
		bindCriteriaToggle('regex_helper[query][operator]', 'regex_helper[query][criteria]');

		function helperVal(name) {
			if (!helper) return '';
			const el = helper.querySelector('input, select, textarea, button, output[name="' + name + '"]');
			return el ? el.value : '';
		}

		function escapeRegex(value) {
			return value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
		}

		if (helper) {
			const buildPattern = function() {
				if (!useHelper || !useHelper.checked) return;
				let protocol = helperVal('regex_helper[protocol][criteria]');
				let domain = helperVal('regex_helper[domain][criteria]') || 'domain.com';
				let path = helperVal('regex_helper[path][criteria]') || '/path/to/document';
				let query = helperVal('regex_helper[query][criteria]') || 'foo=bar';

				const domainOp = helperVal('regex_helper[domain][operator]');
				const pathOp = helperVal('regex_helper[path][operator]');
				const queryOp = helperVal('regex_helper[query][operator]');

				if (domainOp !== 'regex') domain = escapeRegex(domain);
				if (pathOp !== 'regex') path = escapeRegex(path);
				if (queryOp !== 'regex') query = escapeRegex(query);

				let regex = '^';

				switch (protocol) {
					case '':      regex += 'https?://'; break;
					case 'http':  regex += 'http://'; break;
					case 'https': regex += 'https://'; break;
				}

				switch (domainOp) {
					case '^': regex += domain + '[^/]*'; break;
					case '$': regex += '[^/]*' + domain; break;
					case '*': regex += '[^/]*' + domain + '[^/]*'; break;
					case '=': regex += domain; break;
					case 'regex': regex += domain; break;
					default:  regex += '[^/]*'; break;
				}

				switch (pathOp) {
					case '^': regex += path + '[^\\?]*'; break;
					case '$': regex += '[^\\?]*' + path; break;
					case '*': regex += '[^\\?]*' + path + '[^\\?]*'; break;
					case '=': regex += path; break;
					case 'regex': regex += path; break;
					default:  regex += '[^\\?]*'; break;
				}

				switch (queryOp) {
					case '^': regex += '\\?' + query; break;
					case '$': regex += '\\?.*' + query + '$'; break;
					case '*': regex += '\\?.*' + query; break;
					case '=': regex += '\\?' + query + '$'; break;
					case 'regex': regex += query; break;
					default:  regex += '(\\?|$)'; break;
				}

				if (patternInput) {
					patternInput.value = (regex && regex !== '^https?://[^/]*.*?(\\?|$)') ? regex : '';
				}
			};
			helper.addEventListener('input', function() { buildPattern(); });
			helper.addEventListener('change', function() { buildPattern(); });
		}
		if (useHelper) useHelper.dispatchEvent(new Event('change'));
	})();
</script>