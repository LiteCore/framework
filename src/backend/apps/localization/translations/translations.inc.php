<?php

	administrator::require_login();

	document::$title[] = t('title_translations', 'Translations');

	breadcrumbs::add(t('title_localization', 'Localization'));
	breadcrumbs::add(t('title_translations', 'Translations'), document::ilink());

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	if (empty($_GET['languages'])) {
		$all_languages = array_column(language::$languages, 'code');
		$defined_languages = [settings::get('site_language_code'), language::$selected['code'], settings::get('default_language_code')];
		$_GET['languages'] = array_slice(array_unique(array_merge($defined_languages, $all_languages)), 0, 2);
	}

	try {
		// Validate requested language codes before they are used in SQL identifier contexts.
		foreach ($_GET['languages'] as $language_code) {
			if (!in_array($language_code, array_keys(language::$languages))) {
				throw new Exception('Invalid language code provided');
			}
		}
	} catch (Exception $e) {
		notices::add('errors', $e->getMessage());
		return;
	}

	$collections = include 'app://backend/apps/localization/translations/collections.inc.php';

	if (isset($_POST['save'])) {
		try {

			if (empty($_POST['translations'])) {
				throw new Exception('No translations to save');
			}

			foreach ($_POST['translations'] as $translation) {

				if (!in_array($translation['entity'], array_column($collections, 'entity'))) {
					throw new Exception('Unsupported entity ('. $translation['entity'] .')');
				}

				$collection = $collections[array_search($translation['entity'], array_column($collections, 'entity'))];

				if ($translation['entity'] == 'translation') {
					foreach ($_GET['languages'] as $language_code) {
						database::query(
							"update ". DB_PREFIX ."translations
							set `text` = json_set(coalesce(`text`, '{}'), '$.". database::input($language_code) ."', '". database::input($translation['text_'.$language_code], !empty($translation['html'])) ."')
							where code = '". database::input($translation['code']) ."'
							limit 1;"
						);
					}

					database::query(
						"update ". DB_PREFIX ."translations
						set html = ". (!empty($translation['html']) ? 1 : 0) ."
						where code = '". database::input($translation['code']) ."'
						limit 1;"
					);

				} else {

					if (!preg_match('#^\[([a-z_]+):(\d+)\](.*)$#', $translation['code'], $matches)) {
						throw new Exception('Could not decode entity, id, and column from code');
					}

					list($entity, $id, $column) = array_slice($matches, 1);

					foreach ($_GET['languages'] as $language_code) {
						database::query(
							"update `". DB_PREFIX . database::input($collection['id']) ."`
							set `". database::input($column) ."` = json_set(`". database::input($column) ."`, '$.". database::input($language_code) ."', '". database::input($translation['text_'.$language_code], !empty($translation['html'])) ."')
							where id = '". database::input($id) ."'
							limit 1;"
						);
					}
				}
			}

			notices::add('success', t('title_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {
		try {

			if (empty($_POST['translations'])) {
				throw new Exception('No translations to delete');
			}

			foreach ($_POST['translations'] as $translation) {

				if ($translation['entity'] != 'translation') {
					throw new Exception('Cannot delete entity information');
				}

				database::query(
					"delete from ". DB_PREFIX ."translations
					where code = '". database::input($translation['code']) ."'
					limit 1;"
				);
			}

			notices::add('success', t('title_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	// Union select tables

	$sql_union = [];

	if (empty($_GET['collections']) || in_array('modules', $_GET['collections'])) {
		$sql_union[] = (
			"select 'translation' as entity, frontend, backend, code, updated_at, html,
				". implode(", ", f::array_each($_GET['languages'], fn($language_code) => "json_unquote(coalesce(json_value(`text`, '$.". database::input($language_code) ."'), '')) as `text_". database::identifier($language_code) ."`")) ."
			from ". DB_PREFIX ."translations
			where code regexp '^(cm|job|om|ot|pm|sm)_'"
		);
	}

	$union_select = function($id, $entity, $column) {
		return (
			"select '$entity' as entity, '1' as frontend, '1' as backend, concat('[". database::input($entity) ."', ':', id, ']". database::input($column) ."') as code, '' as updated_at,
				coalesce(". implode(', ', f::array_each($_GET['languages'], fn($language_code) => "if(json_value(`". database::input($column) ."`, '$.". database::input($language_code) ."') regexp '<', 1, null)")) .", 0) as html,
				". implode(', ', f::array_each($_GET['languages'], fn($language_code) => "json_value(`". $column ."`, '$.". database::input($language_code) ."') as `text_". database::identifier($language_code) ."`")) ."
			from ". DB_PREFIX . database::input($id)
		);
	};

	foreach ($collections as $collection) {
		if (empty($collection['translatable'])) continue;
		if (empty($_GET['collections']) || in_array($collection['id'], $_GET['collections'])) {
			foreach ($collection['translatable'] as $column) {
				$sql_union[] = $union_select($collection['id'], $collection['entity'], $column);
			}
		}
	}

	// Table Rows

	$translations = database::prepare(
		"select * from (
			". implode(PHP_EOL . PHP_EOL . "union ", $sql_union) ."
		) x
		where x.code != ''
		". ((!empty($_GET['endpoint']) && $_GET['endpoint'] == 'frontend') ? "and frontend = 1" : "") ."
		". ((!empty($_GET['endpoint']) && $_GET['endpoint'] == 'backend') ? "and backend = 1" : "") ."
		". (!empty($_GET['untranslated']) ? "and (". implode(" or ", f::array_each($_GET['languages'], fn($language_code) => "coalesce(json_unquote(json_value(`text`, '$.". database::input($language_code) ."')), '') = ''")) .")" : "") ."
		". (!empty($_GET['query']) ? "and (code like '%". addcslashes(database::input($_GET['query']), '%_') ."%' or ". implode(' or ', f::array_each($_GET['languages'], fn($language_code) => "json_value(`text`, '$.". database::input($language_code) ."') like '%". addcslashes(database::input($_GET['query']), '%_') ."%'")) .")" : "") ."
		order by x.updated_at desc;"
	)->fetch_page(null, null, $_GET['page'], settings::get('data_table_rows_per_page'), $num_rows, $num_pages);

	// Reinsert post data
	if (!$_POST) {
		$_POST['translations'] = $translations;
	}

	$language_options = array_column(language::$languages, 'name', 'code');

	$collection_options = array_column($collections, 'name', 'id');

	$endpoint_options = [
		['frontend', t('title_frontend', 'Frontend')],
		['backend', t('title_backend', 'Backend')],
	];

?>
<style>
#tokens .token {
	padding: .5em 1em;
	border-radius: var(--border-radius);
}
#tokens .token[data-name^="endpoint"] {
	background: #d6d4b4;
}
#tokens .token[data-name^="collections"] {
	background: #bcd6bc;
}
#tokens .token[data-name^="languages"] {
	background: #c2d3e3;
}
#tokens .token[data-name^="untranslated"] {
	background: #ddd;
}
#tokens .token + .token {
	margin-left: .5em;
}
#tokens .token .remove {
	margin-left: 1em;
	color: inherit;
}
</style>

<div class="card">
	<div class="card-header">
		<div class="card-title">
			<?php echo $app_icon; ?> <?php echo t('title_translations', 'Translations'); ?>
		</div>
	</div>

	<?php echo f::form_begin('filter_form', 'get'); ?>
		<div class="card-filter">

			<?php echo f::form_dropdown('collections[]', $collection_options, true); ?>

			<div class="expandable">
				<?php echo f::form_input_search('query', true, ['placeholder' => t('text_search_phrase_or_keyword', 'Search phrase or keyword')]); ?>
			</div>

			<?php echo f::form_dropdown('languages[]', $language_options, true); ?>

			<?php echo f::form_dropdown('endpoint[]', $endpoint_options, true); ?>

			<div class="dropdown" data-placeholder="-- <?php echo t('title_filters', 'Filters'); ?> --">

				<div class="form-select" data-toggle="dropdown">
					-- <?php echo t('title_filters', 'Filters'); ?> --
				</div>

				<ul class="dropdown-menu">
					<li class="dropdown-item">
						<label>
							<?php echo f::form_checkbox('untranslated', '1', true); ?>
							<?php echo t('text_untranslated_only', 'Untranslated only'); ?>
						</label>
					</li>
				</ul>
			</div>

			<div>
				<?php echo f::form_button('filter', t('title_search', 'Search'), 'submit'); ?>
			</div>
		</div>
	<?php echo f::form_end(); ?>

	<div class="card-body">
		<div id="tokens"></div>
	</div>

	<?php echo f::form_begin('translations_form', 'post'); ?>

		<table class="table data-table">
			<thead>
				<tr>
					<th style="width: 50px;"><?php echo f::draw_fonticon('icon-square-check', 'data-toggle="checkbox-toggle"'); ?></th>
					<th data-sort="id"><?php echo t('title_code', 'code'); ?></th>
					<?php foreach ($_GET['languages'] as $language_code) { ?><th><?php echo language::$languages[$language_code]['name']; ?></th><?php } ?>
				</tr>
			</thead>

			<tbody>
				<?php foreach ($translations as $key => $translation) { ?>
				<tr>
					<td>
						<?php echo f::form_checkbox('translations['.$key.'][checked]', $translation['code'], true, preg_match('#^\[#', $translation['code']) ? 'disabled' : ''); ?>
						<?php echo f::form_input_hidden('translations['.$key.'][entity]', true); ?>
						<?php echo f::form_input_hidden('translations['.$key.'][code]', true); ?>
					</td>
					<td>
						<pre><?php echo f::escape_html($translation['code']); ?></pre>
						<small style="color: #999;"><?php echo f::form_checkbox('translations['.$key.'][html]', ['1', t('text_html_enabled', 'HTML enabled')], true); ?></small>
					</td>
					<?php foreach ($_GET['languages'] as $language_code) { ?>
					<td><?php echo f::form_textarea('translations['.$key.'][text_'. $language_code .']', true); ?></td>
					<?php } ?>
				</tr>
				<?php } ?>
			</tbody>

			<tfoot>
				<tr>
					<td colspan="99">
						<?php echo t('title_translations', 'Translations'); ?>: <?php echo $num_rows; ?>
					</td>
				</tr>
			</tfoot>
		</table>

		<div class="card-body">
			<fieldset id="actions" disabled>

				<legend>
					<?php echo t('text_with_selected', 'With selected'); ?>:
				</legend>

				<?php echo f::form_button_predefined('delete'); ?>

			</fieldset>
		</div>

		<div class="card-action">
			<?php echo f::form_button('translate', f::draw_fonticon('icon-language') .' '. t('title_translate_missing', 'Translate Missing'), 'button'); ?>
			<?php echo f::form_button('translator_tool', t('title_translator_tool', 'Translator Tool'), 'button', ['class' => 'btn btn-default translator-tool', 'data-toggle' => 'lightbox', 'data-target' => '#translator-tool', 'data-width' => '980px']); ?>
			<?php echo f::form_button_predefined('save'); ?>
		</div>

	<?php echo f::form_end(); ?>

	<?php if ($num_pages > 1) { ?>
	<div class="card-footer">
		<?php echo f::draw_pagination($num_pages); ?>
	</div>
	<?php } ?>
</div>

<div id="translator-tool" style="display: none;">
	<h2><?php echo t('title_translator_tool', 'Translator Tool'); ?></h2>

	<div class="grid">
		<div class="col-md-6">
			<label class="form-group">
				<div class="form-label"><?php echo t('title_from_language', 'From Language'); ?></div>
				<?php echo f::form_select('from_language_code', $language_options, $_GET['languages'][0]); ?>
			</label>

			<label class="form-group">
				<div class="form-label"><?php echo t('title_to_language', 'To Language'); ?></div>
				<?php echo f::form_select('to_language_code', $language_options); ?>
			</label>

			<label class="form-group">
				<div class="form-label"><?php echo t('text_copy_below_to_translation_service', 'Copy below to translation service'); ?></div>
				<textarea class="form-input" name="source" style="height: 320px;" readonly></textarea>
			</label>

			<div class="btn-group btn-block">

				<a class="btn btn-default" href="https://translate.google.com" target="_blank">
					<?php echo f::draw_fonticon('icon-square-out'); ?> Google Translate
				</a>

				<a class="btn btn-default" href="https://www.bing.com/translator" target="_blank">
					<?php echo f::draw_fonticon('icon-square-out'); ?> Bing Translate
				</a>

			</div>
		</div>

		<div class="col-md-6">
			<label class="form-group">
				<div class="form-label"><?php echo t('text_paste_your_translated_result_below', 'Paste your translated result below'); ?></div>
				<textarea class="form-input" name="result" style="height: 455px;"></textarea>
			</label>

			<div>
				<button type="button" class="btn btn-primary" name="prefill_fields"><?php echo t('title_prefill_fields', 'Prefill Fields'); ?></button>
			</div>
		</div>
	</div>
</div>

<script>
	(function() {
		const filterForm = document.querySelector('form[name="filter_form"]');
		const tokensBox = document.getElementById('tokens');
		if (filterForm) {

			filterForm.addEventListener('input', function() {
				if (!tokensBox) return;
				tokensBox.innerHTML = '';
				const checked = filterForm.querySelectorAll('input[type="checkbox"]:checked, input[type="radio"]:checked');
				checked.forEach(el => {
					if (!el.value) return;
					const token = document.createElement('span');
					token.className = 'token';
					token.setAttribute('data-name', el.name);
					token.setAttribute('data-value', el.value);
					const title = el.parentElement ? el.parentElement.querySelector('.title') : null;
					token.appendChild(document.createTextNode(title ? title.textContent : el.value));
					const remove = document.createElement('a');
					remove.href = '#';
					remove.className = 'remove';
					remove.textContent = '\u00d7';
					token.appendChild(remove);
					tokensBox.appendChild(token);
				});
			});
			filterForm.dispatchEvent(new Event('input', { bubbles: true }));
			filterForm.addEventListener('change', function(e) {
				if (e.target.matches('input, select, textarea, button, output')) {
					filterForm.submit();
				}
			});

			if (tokensBox) {
				tokensBox.addEventListener('click', function(e) {
					const remove = e.target.closest('.remove');
					if (!remove) return;
					e.preventDefault();
					const token = remove.closest('.token');
					if (!token) return;
					const name = token.getAttribute('data-name');
					const value = token.getAttribute('data-value');
					const target = filterForm.querySelectorAll('input, select, textarea, button, output[name="' + name + '"]')[0];
					if (!target) return;
					switch (target.type) {
						case 'radio':
						case 'checkbox': {
							filterForm.querySelectorAll('input, select, textarea, button, output[name="' + name + '"][value="' + value + '"]').forEach(checkbox => {
								checkbox.checked = false;
								checkbox.dispatchEvent(new Event('input', { bubbles: true }));
							});
							break;
						}
						case 'text':
						case 'search':
							target.value = '';
							target.dispatchEvent(new Event('input', { bubbles: true }));
							break;
					}
					filterForm.submit();
				});
			}
		}

		// Auto-resize translation textareas
		document.querySelectorAll('textarea[name^="translations"]').forEach(ta => {
			ta.addEventListener('input', function() {
				ta.style.height = 'auto';
				ta.style.height = ta.scrollHeight + 'px';
			});
			ta.style.height = 'auto';
			ta.style.height = ta.scrollHeight + 'px';
		});

		// Translate missing
		const translateBtn = document.querySelector('button[name="translate"]');
		if (translateBtn) {
			translateBtn.addEventListener('click', function(e) {
				e.preventDefault();
				const enSources = document.querySelectorAll('textarea[name$="[en]"]');
				if (!enSources.length) {
					alert('Need english source for translating');
					return;
				}

				const queue = {};
				document.querySelectorAll('textarea').forEach(ta => {
					const m = ta.name && ta.name.match(/^translations\[\d+\]\[text_([a-z]{2})\]$/);
					if (!m) return;
					if (ta.value !== '') return;
					const language_code = m[1];
					const tr = ta.closest('tr');
					const enTextarea = tr ? tr.querySelector('textarea[name$="[en]"]') : null;
					const text = enTextarea ? enTextarea.value : '';
					if (!queue[language_code]) queue[language_code] = [];
					queue[language_code].push(text);
				});

				if (!Object.keys(queue).length) {
					alert('Nothing to translate');
					return;
				}

				const endpoint = '<?php echo document::href_ilink(__APP__.'translate.json'); ?>';
				Object.keys(queue).forEach(language_code => {
					const texts = queue[language_code];
					document.querySelectorAll('textarea[name^="translations["][name$="[text_' + language_code + ']"]').forEach(ta => {
						ta.style.border = '1px dashed #f00';
					});
					fetch(endpoint, {
						method: 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ from: 'en', to: language_code, text: texts }),
					}).then(r => r.json()).then(result => {
						if (result && result.error) {
							console.log(result.error);
							return;
						}
						const data = result && (result.data || result) || [];
						document.querySelectorAll('textarea[name^="translations["][name$="[text_' + language_code + ']"]').forEach((ta, i) => {
							if (typeof data[i] !== 'undefined') {
								ta.value = data[i];
								ta.dispatchEvent(new Event('input', { bubbles: true }));
								ta.style.border = '1px solid #f00';
							}
						});
					}).catch(err => console.log(err && err.message));
				});
			});
		}

		// Table row toggle
		const tableCheckboxes = document.querySelectorAll('.data-table input[type="checkbox"]');
		const actionsFieldset = document.getElementById('actions');
		tableCheckboxes.forEach(checkbox => {
			checkbox.addEventListener('change', function() {
				if (!actionsFieldset) return;
				actionsFieldset.disabled = !document.querySelectorAll('.data-table :checked').length;
			});
			checkbox.dispatchEvent(new Event('change'));
		});

		// Translator Tool — build source field when language changes
		const translatorTool = document.getElementById('translator-tool');
		if (translatorTool) {
			const selects = translatorTool.querySelectorAll('select');
			selects.forEach(sel => sel.addEventListener('change', function() {
				const fromSel = translatorTool.querySelector('select[name="from_language_code"]');
				const toSel = translatorTool.querySelector('select[name="to_language_code"]');
				if (!fromSel || !toSel) return;
				const from_code = fromSel.value;
				const to_code = toSel.value;
				if (!from_code || !to_code) return;
				const rows = [];
				document.querySelectorAll('input, select, textarea, button, output[name^="translations"][name$="[text_' + from_code + ']"]').forEach((el, i) => {
					const source = el.value;
					const tr = el.closest('tr');
					const targetEl = tr ? tr.querySelector('input, select, textarea, button, output[name^="translations"][name$="[text_' + to_code + ']"]') : null;
					const translation = targetEl ? targetEl.value : '';
					if (source && !translation) {
						rows.push('[' + i + '] = ' + source);
					}
				});
				const sourceField = translatorTool.querySelector('input, select, textarea, button, output[name="source"]');
				if (sourceField) {
					sourceField.value = rows.join('\n');
					sourceField.select();
				}
			}));

			const sourceField = translatorTool.querySelector('input, select, textarea, button, output[name="source"]');
			if (sourceField) {
				sourceField.addEventListener('focus', function() { sourceField.select(); });
			}

			const prefillBtn = translatorTool.querySelector('button[name="prefill_fields"]');
			if (prefillBtn) {
				prefillBtn.addEventListener('click', function() {
					const toSel = translatorTool.querySelector('select[name="to_language_code"]');
					if (!toSel || !toSel.value) {
						alert('You must specify which language you are translating');
						return;
					}
					const resultField = translatorTool.querySelector('input, select, textarea, button, output[name="result"]');
					const text = (resultField ? resultField.value : '').trim();
					const chunks = text.split(/\n(?=\[\d+\])/);
					chunks.forEach(chunk => {
						const m = chunk.trim().match(/^\[(\d+)\] = (.*)$/);
						if (!m) return;
						const idx = m[1];
						const translation = m[2].trim();
						const targets = document.querySelectorAll('input, select, textarea, button, output[name$="[text_' + toSel.value + ']"]');
						if (targets[idx]) {
							targets[idx].value = translation;
							targets[idx].style.border = '1px solid #f00';
						}
					});
					if (window.Litebox) window.Litebox.close();
				});
			}
		}
	})();
</script>