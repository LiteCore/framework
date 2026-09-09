<?php

	breadcrumbs::add(t('title_csv_import_export', 'CSV Import/Export'));

	if (isset($_POST['import'])) {

		try {

			ob_clean();

			header('Content-type: text/plain; charset='. mb_http_output());

			if (!isset($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
				throw new Exception(t('error_must_select_file_to_upload', 'You must select a file to upload'));
			}

			if (!empty($_FILES['file']['error'])) {
				throw new Exception(t('error_uploaded_file_rejected', 'An uploaded file was rejected for unknown reason'));
			}

			echo "CSV Import\r\n"
				 . "----------\r\n";

			$csv = file_get_contents($_FILES['file']['tmp_name']);

			if (!$csv = f::csv_decode($csv, $_POST['delimiter'], $_POST['enclosure'], $_POST['escapechar'], $_POST['charset'])) {
				throw new Exception(t('error_failed_decoding_csv', 'Failed decoding CSV'));
			}

			if (!empty($_POST['reset'])) {

				echo PHP_EOL
					 . 'Wiping data...' . PHP_EOL . PHP_EOL;

				database::multi_query(
					"truncate ". DB_PREFIX ."pages;"
				);
			}

			$updated = 0;
			$inserted = 0;
			$line = 1;

			foreach ($csv as $row) {
				$line++;

				// Find page
				if (!empty($row['id']) && $page = database::query("select id from ". DB_PREFIX ."pages where id = ". (int)$row['id'] ." limit 1;")->fetch()) {
					$page = new ent_page($page['id']);
				}

				if (!empty($page->data['id'])) {

					if (empty($_POST['overwrite'])) {
						echo "Skip updating existing page on line $line" . PHP_EOL;
						continue;
					}

					echo 'Updating existing page '. ($row['name'] ?? "on line $line") . PHP_EOL;
					$updated++;

				} else {

					if (empty($_POST['insert'])) {
						echo "Skip inserting new page on line $line" . PHP_EOL;
						continue;
					}

					echo 'Inserting new page: '. ($row['name'] ?? "on line $line") . PHP_EOL;
					$inserted++;

					if (!empty($row['id'])) {
						database::query(
							"insert into ". DB_PREFIX ."pages (id, created_at)
							values (". (int)$row['id'] .", '". date('Y-m-d H:i:s') ."');"
						);
						$page = new ent_page($row['id']);
					} else {
						$page = new ent_page();
					}
				}

				// Set page data
				foreach ([
					'parent_id',
					'status',
				] as $field) {
					if (isset($row[$field])) {
						$page->data[$field] = $row[$field];
					}
				}

				foreach ([
					'title',
					'content',
					'head_title',
					'meta_description',
				] as $field) {
					if (isset($row[$field])) {
						$page->data[$field][$row['language_code']] = $row[$field];
					}
				}

				$page->save();
			}

			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['export'])) {

		try {

			if (empty($_POST['language_code'])) {
				throw new Exception(t('error_must_select_a_language', 'You must select a language'));
			}

			$csv = database::query(
				"select p.*,
					json_value(p.title, '$.\"". database::input($_POST['language_code']) ."\"') as title,
					json_value(p.content, '$.\"". database::input($_POST['language_code']) ."\"') as content,
					json_value(p.head_title, '$.\"". database::input($_POST['language_code']) ."\"') as head_title,
					json_value(p.meta_description, '$.\"". database::input($_POST['language_code']) ."\"') as meta_description,
					'". database::input($_POST['language_code']) ."' as language_code
				from ". DB_PREFIX ."pages p
				order by p.id;"
			)->export($result)->fetch_all();

			if (!$csv) {
				$csv = [array_fill_keys($result->fields(), '')];
			}

			ob_clean();

			if ($_POST['output'] == 'screen') {
				header('Content-type: text/plain; charset='. $_POST['charset']);
			} else {
				header('Content-type: application/csv; charset='. $_POST['charset']);
				header('Content-Disposition: attachment; filename=pages-'. $_POST['language_code'] .'.csv');
			}

			switch($_POST['eol']) {
				case 'Linux':
					echo f::csv_encode($csv, $_POST['delimiter'], $_POST['enclosure'], $_POST['escapechar'], $_POST['charset'], "\r");
					break;
				case 'Mac':
					echo f::csv_encode($csv, $_POST['delimiter'], $_POST['enclosure'], $_POST['escapechar'], $_POST['charset'], "\n");
					break;
				case 'Win':
				default:
					echo f::csv_encode($csv, $_POST['delimiter'], $_POST['enclosure'], $_POST['escapechar'], $_POST['charset'], "\r\n");
					break;
			}

			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}
?>
<div class="card">
	<div class="card-header">
		<div class="card-title">
			<?php echo $app_icon; ?> <?php echo t('title_csv_import_export', 'CSV Import/Export'); ?>
		</div>
	</div>

	<div class="card-body">
		<div class="grid">

			<div class="col-sm-6 col-lg-4">
				<?php echo f::form_begin('import_form', 'post', '', true); ?>

					<fieldset>
						<legend><?php echo t('title_import', 'Import'); ?></legend>

						<div class="form-group">
							<label><?php echo t('title_csv_file', 'CSV File'); ?></label>
							<?php echo f::form_input_file('file', ['accept' => '.csv, .dsv, .tab, .tsv']); ?>
						</div>

						<div class="grid">
							<div class="form-group col-sm-6">
								<label><?php echo t('title_delimiter', 'Delimiter'); ?></label>
								<?php echo f::form_select('delimiter', ['' => t('title_auto', 'Auto') .' ('. t('text_default', 'default') .')', ',' => ',',  ';' => ';', "\t" => 'TAB', '|' => '|'], true); ?>
							</div>

							<div class="form-group col-sm-6">
								<label><?php echo t('title_enclosure', 'Enclosure'); ?></label>
								<?php echo f::form_select('enclosure', ['"' => '" ('. t('text_default', 'default') .')'], true); ?>
							</div>

							<div class="form-group col-sm-6">
								<label><?php echo t('title_escape_character', 'Escape Character'); ?></label>
								<?php echo f::form_select('escapechar', ['"' => '" ('. t('text_default', 'default') .')', '\\' => '\\'], true); ?>
							</div>

							<div class="form-group col-sm-6">
								<label><?php echo t('title_charset', 'Charset'); ?></label>
								<?php echo f::form_select_encoding('charset', !empty($_POST['charset']) ? true : 'UTF-8'); ?>
							</div>
						</div>

						<div class="form-group">
							<?php echo f::form_checkbox('reset', ['1', t('text_wipe_storage_clean_before_inserting_data', 'Wipe storage clean before inserting data')], true); ?>
							<?php echo f::form_checkbox('insert', ['1', t('text_insert_new_entries', 'Insert new entries')], true); ?>
							<?php echo f::form_checkbox('overwrite', ['1', t('text_overwrite_existing_entries', 'Overwrite existing entries')], true); ?>
						</div>

						<?php echo f::form_button('import', t('title_import', 'Import'), 'submit'); ?>
					</fieldset>

				<?php echo f::form_end(); ?>
			</div>

			<div class="col-sm-6 col-lg-4">
				<?php echo f::form_begin('export_form', 'post'); ?>

					<fieldset>
						<legend><?php echo t('title_export', 'Export'); ?></legend>

						<div class="form-group">
							<label><?php echo t('title_language', 'Language'); ?></label>
							<?php echo f::form_select_language('language_code', true); ?>
						</div>

						<div class="grid">
							<div class="form-group col-sm-6">
								<label><?php echo t('title_delimiter', 'Delimiter'); ?></label>
								<?php echo f::form_select('delimiter', [',' => ', ('. t('text_default', 'default') .')', ';' => ';', "\t" => 'TAB', '|' => '|'], true); ?>
							</div>

							<div class="form-group col-sm-6">
								<label><?php echo t('title_enclosure', 'Enclosure'); ?></label>
								<?php echo f::form_select('enclosure', ['"' => '" ('. t('text_default', 'default') .')'], true); ?>
							</div>

							<div class="form-group col-sm-6">
								<label><?php echo t('title_escape_character', 'Escape Character'); ?></label>
								<?php echo f::form_select('escapechar', ['"' => '" ('. t('text_default', 'default') .')', '\\' => '\\'], true); ?>
							</div>

							<div class="form-group col-sm-6">
								<label><?php echo t('title_charset', 'Charset'); ?></label>
								<?php echo f::form_select_encoding('charset', !empty($_POST['charset']) ? true : 'UTF-8'); ?>
							</div>

							<div class="form-group col-sm-6">
								<label><?php echo t('title_line_ending', 'Line Ending'); ?></label>
								<?php echo f::form_select('eol', ['Win', 'Mac', 'Linux'], true); ?>
							</div>

							<div class="form-group col-sm-6">
								<label><?php echo t('title_output', 'Output'); ?></label>
								<?php echo f::form_select('output', ['file' => t('title_file', 'File'), 'screen' => t('title_screen', 'Screen')], true); ?>
							</div>
						</div>

						<?php echo f::form_button('export', t('title_export', 'Export'), 'submit'); ?>
					</fieldset>

				<?php echo f::form_end(); ?>
			</div>
		</div>
	</div>
</div>

<script>
	(function() {
		const form = document.querySelector('form[name="import_form"]');
		if (!form) return;
		const resetInput = form.querySelector('input[name="reset"]');
		const insertInput = form.querySelector('input[name="insert"]');

		if (resetInput) {
			resetInput.addEventListener('click', function(e) {
				if (this.checked && !confirm("<?php echo t('text_are_you_sure', 'Are you sure?'); ?>")) {
					e.preventDefault();
				}
			});
		}

		const syncReset = function() {
			if (!resetInput || !insertInput) return;
			resetInput.checked = false;
			resetInput.disabled = !insertInput.checked;
		};

		if (insertInput) {
			insertInput.addEventListener('change', syncReset);
			syncReset();
		}
	})();
</script>