<?php

	administrator::require_login();

	if (!empty($_GET['addon_id'])) {
		$addon = new ent_addon($_GET['addon_id']);
	} else {
		$addon = new ent_addon();
	}

	if (!$_POST) {
		$_POST = $addon->data;
	}

	breadcrumbs::add(!empty($addon->data['id']) ? t('title_edit_addon', 'Edit Add-on') : t('title_create_new_addon', 'Create New Add-on'));

	breadcrumbs::add(t('title_addons', 'Add-ons'), document::ilink(__APP__.'/addons'));
	breadcrumbs::add(!empty($addon->data['id']) ? t('title_edit_addon', 'Edit Add-on') : t('title_create_new_addon', 'Create New Add-on'), document::ilink());

	if (isset($_POST['save']) || isset($_POST['quicksave'])) {

		try {

			if (empty($_POST['id'])) {
				throw new Exception(t('error_must_provide_id', 'You must provide an ID'));
			}

			if (empty($_POST['name'])) {
				throw new Exception(t('error_must_provide_name', 'You must provide a name'));
			}

			foreach ([
				'install',
				'uninstall',
				'upgrades',
				'settings',
				'aliases',
				'files',
			] as $field) {
				if (empty($_POST[$field])) {
					$_POST[$field] = [];
				}
			}

			foreach ([
				'id',
				'status',
				'name',
				'description',
				'author',
				'version',
				'aliases',
				'settings',
				'install',
				'uninstall',
				'upgrades',
				'files',
			] as $field) {
				if (isset($_POST[$field])) {
					$addon->data[$field] = $_POST[$field];
				}
			}

			$addon->save();


			if (isset($_POST['quicksave'])) {
				redirect(document::ilink(__APP__.'/edit_addon', ['addon_id' => $addon->data['id']]), 303);
			} else {
				redirect(document::ilink(__APP__.'/addons'), 303);
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect($redirect_url, 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($addon->data['id'])) {
				 throw new Exception(t('error_must_provide_addon', 'You must provide an add-on'));
			}

			$addon->delete();

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			redirect(document::ilink(__APP__.'/addons'), 303);
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['upload'])) {

		try {

			if (empty($addon->data['id'])) {
				throw new Exception(t('text_save_addon_to_establish_file_storage', 'Save the add-on to establish a file storage'));
			}

			if (empty($_FILES['files'])) {
				throw new Exception('No files uploaded');
			}

			if (empty($_POST['paths'])) {
				throw new Exception('No paths defined for uploaded files');
			}

			foreach (array_keys($_FILES['files']['tmp_name']) as $key) {
				$new_file = $addon->data['location'] . f::file_strip_path($_POST['paths'][$key]);
				mkdir(dirname($new_file), 0777, true);
				move_uploaded_file($_FILES['files']['tmp_name'][$key], $new_file);
			}

			reload(303);
			exit;

		} catch (Exception $e) {
			http_response_code(400);
			notices::add('errors', $e->getMessage());
		}
	}

	if (!empty($_POST['storage_action'])) {

		try {

			if (empty($addon->data['id'])) {
				throw new Exception(t('text_save_addon_to_establish_file_storage', 'Save the add-on to establish a file storage'));
			}

			if (empty($_POST['file'])) {
				throw new Exception(t('error_must_provide_file', 'You must provide a file'));
			}

			$file = $addon->data['location'] . f::file_strip_path($_POST['file']);

			if (!file_exists($file)) {
				throw new Exception(t('error_file_does_not_exist', 'File does not exist'));
			}

			switch ($_POST['storage_action']) {

				case 'delete':

					f::file_delete($file, true);
					break;

				case 'rename':

					if (empty($_POST['new_name'])) {
						throw new Exception(t('error_must_provide_new_name', 'You must provide a new name'));
					}

					f::file_move($file, $addon->data['location'] . f::file_strip_path($_POST['new_name']));

					break;

				default:
					throw new Exception(t('error_unknown_action', 'Unknown action'));
			}

			reload(302);
			exit;

		} catch (Exception $e) {
			die($e->getMessage());
			http_response_code(400);
			notices::add('errors', $e->getMessage());
		}
	}

	$on_error_options = [
		'warning' => t('title_warning', 'Warning'),
		'ignore' => t('title_ignore', 'Ignore'),
		'cancel' => t('title_cancel', 'Cancel'),
	];

	$method_options = [
		'replace' => t('title_replace', 'Replace'),
		'before' => t('title_before', 'Before'),
		'after' => t('title_after', 'After'),
		'top' => t('title_top', 'Top'),
		'bottom' => t('title_bottom', 'Bottom'),
		'all' => t('title_all', 'All'),
	];

	$type_options = [
		'inline' => t('title_inline', 'Inline'),
		'multiline' => t('title_multiline', 'Multiline'),
		'regex' => t('title_regex', 'RegEx'),
	];

	// List of files
	$files_datalist = [];

	$skip_list = [
		'#.*(?<!\.inc\.php)$#',
		'#^assets/#',
		'#^index.php$#',
		'#^shared/app_header.inc.php$#',
		'#^shared/nodes/nod_vmod.inc.php$#',
		'#^shared/wrappers/wrap_app.inc.php$#',
		'#^shared/wrappers/wrap_storage.inc.php$#',
		'#^install/#',
		'#^storage/#',
	];

	$scripts = f::file_search(FS_DIR_APP . '**.php', GLOB_BRACE);

	foreach ($scripts as $script) {

		$relative_path = f::file_relative_path($script);

		foreach ($skip_list as $pattern) {
			if (preg_match($pattern, $relative_path)) {
				continue 2;
			}
		}

		$files_datalist[] = $relative_path;
	}

	// Files tree
	$draw_folder_contents = function($directory) use ($addon, &$draw_folder_contents) {

		$output = [];

		foreach (scandir($directory) as $file) {

			if (in_array($file, ['.', '..'])) {
				continue;
			}

			if ($directory == 'storage://addons/' . $addon->data['id'] . '/' && $file == 'vmod.xml') {
				continue;
			}

			$relative_path = preg_replace('#^'. preg_quote('storage://addons/'.$addon->data['id'].'/', '#') .'#', '', $directory . $file);

			if (is_dir($directory.$file)) {
				$output[] = '<li>'. f::draw_fonticon('icon-folder icon-lg', 'style="color: #7ccdff;"') .' <span class="item" data-path="'. $relative_path .'">'. $file .'/</span>'. $draw_folder_contents($directory . $file . '/') .'</li>';
			} else {
				$output[] = '<li>'. f::draw_fonticon('icon-file-o') .' <span class="item" data-path="'. $relative_path .'">'. $file .'</span></li>';
			}
		}

		if (!$output) {
			return;
		}

		return implode(PHP_EOL, [
			'<ul class="list-unstyled">',
			implode(PHP_EOL, $output),
			'</ul>',
		]);
	};

	f::draw_lightbox();

?>

<style>
.file-browser {
	background: var(--default-background-color);
	line-height: 2;
}

.file-browser .list {
	height: 415px;
	overflow-y: auto;
}

.file-browser .item {
	cursor: default;
}

.file-browser .item:hover {
	background: rgba(255, 255, 255, 0.5);
}

.file-browser .upload-bar {
	display: flex;
	flex-direction: row;
}

.file-browser .upload-bar .btn {
	line-height: 1;
}

.context-menu {
	position: absolute;
	z-index: 10000;
	background: #fff;
	border-radius: var(--border-radius);
	overflow: hidden;
}

.context-menu .item {
	padding: .5em 1em;
	cursor: pointer;
	border-radius: inherit;
}

.context-menu .item:hover {
	background: #ccc;
}

.dropzone.in {
	position: relative;
}

.dropzone .drag-notice {
	display: none;
}

.dropzone.in .drag-notice {
	content: ' ';
	position: absolute;
	top: 0;
	left: 0;
	display: flex;
	width: 100%;
	height: 100%;
	justify-content: center;
	text-align: center;
	flex-direction: column;
	background: rgba(0, 0, 0, 0.25);
	font-size: 2.5em;
	color: #fff;
}

.operation {
	background: #f8f8f8;
	padding: 1em;
	border-radius: 4px;
	margin-bottom: 2em;
}

html.dark-mode .operation {
	background: #232a3e;
}

.tabs .remove {
	color: #c00;
}

.tabs .icon-plus {
	color: #0c0;
}

.script {
	position: relative;
}

.script .filename {
	position: absolute;
	display: inline-block;
	top: 1px;
	inset-inline-end: 2em;
	padding: .5em 1em;
	border-radius: 0 0 4px 4px;
	background: #fff3;
	backdrop-filter: blur(2px);
	font-size: .8em;
	color: #fffc;
}

#settings .setting:not(:first-child) {
	border-top: 1px solid var(--default-border-color);
	padding-top: 2em;
	margin-top: 2em;
}

.sources .form-code {
	height: max-content;
	max-height: 100vh;
}

fieldset {
	border: none;
	padding: 0;
}

input[name*="[find]"][name$="[content]"],
input[name*="[insert]"][name$="[content]"] {
	height: initial;
}

textarea[name*="[find]"][name$="[content]"],
textarea[name*="[insert]"][name$="[content]"] {
	height: auto;
	transition: all 100ms linear;
}

.tabs a.warning {
	color: red;
}

input.warning,
textarea.warning {
	box-shadow: 0 0 5px 3px rgba(255, 0, 0, 0.7);
}
</style>

<div class="card">
	<div class="card-header">
		<div class="card-title">
			<?php echo $app_icon; ?> <?php echo !empty($addon->data['id']) ? t('title_edit_addon', 'Edit Add-on') : t('title_create_new_addon', 'Create New Add-on'); ?>
		</div>
	</div>

	<?php echo f::form_begin('addon_form', 'post', false, true); ?>

		<nav class="tabs">
			<a class="tab-item active" href="#tab-general" data-toggle="tab"><?php echo t('title_general', 'General'); ?></a>
			<a class="tab-item" href="#tab-modifications" data-toggle="tab"><?php echo t('title_modifications', 'Modifications'); ?></a>
			<a class="tab-item" href="#tab-aliases" data-toggle="tab"><?php echo t('title_aliases', 'Aliases'); ?></a>
			<a class="tab-item" href="#tab-settings" data-toggle="tab"><?php echo t('title_settings', 'Settings'); ?></a>
			<a class="tab-item" href="#tab-install" data-toggle="tab"><?php echo t('title_install_uninstall', 'Install/Uninstall'); ?></a>
		</nav>

		<div class="card-body">
			<div class="tab-contents">
				<div id="tab-general" class="tab-content active">

					<div class="grid">
						<div class="col-md-4">
							<label class="form-group">
								<div class="form-label"><?php echo t('title_status', 'Status'); ?></div>
								<?php echo f::form_toggle('status', 'e/d', true); ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?php echo t('title_id', 'ID'); ?></div>
								<?php echo f::form_input_text('id', true, ['required' => '', 'placeholder' => 'my_awesome_addon', 'pattern' => '^[0-9a-zA-Z_\-]+$']); ?>
							</label>

							<div class="grid">
								<div class="col-md-8">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_name', 'Name'); ?></div>
										<?php echo f::form_input_text('name', true, ['required' => '', 'placeholder' => 'My Awesome Add-on']); ?>
									</label>
								</div>

								<div class="col-md-4">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_version', 'Version'); ?></div>
										<?php echo f::form_input_text('version', true, ['placeholder' => date('Y-m-d')]); ?>
									</label>
								</div>
							</div>

							<label class="form-group">
								<div class="form-label"><?php echo t('title_description', 'Description'); ?></div>
								<?php echo f::form_input_text('description', true); ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?php echo t('title_author', 'Author'); ?></div>
								<?php echo f::form_input_text('author', true); ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?php echo t('title_storage_location', 'Storage Location'); ?></div>
								<div class="form-input" readonly><?php echo (($addon->data['location'] ?? '') ?: '<em>' . t('text_save_addon_to_establish_file_storage', 'Save the add-on to establish a file storage') . '</em>'); ?></div>
							</label>
							<?php if (!empty($addon->data['id'])) { ?>
							<div class="grid">
								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_created_at', 'Created At'); ?></div>
										<div><?php echo f::datetime_when($addon->data['created_at']); ?></div>
									</label>
								</div>

								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_updated_at', 'Updated At'); ?></div>
										<div><?php echo f::datetime_when($addon->data['updated_at']); ?></div>
									</label>
								</div>
							</div>
							<?php } ?>
						</div>

						<div class="col-md-8">
							<div class="form-group">
								<label class="form-label"><?php echo t('title_file_storage', 'File Storage'); ?></label>
								<div class="file-browser form-input">
									<div class="dropzone">

										<?php if (!empty($addon->data['id'])) { ?>
										<ul class="list list-unstyled">
											<li><strong><?php echo f::draw_fonticon('icon-folder icon-lg', 'style="color: #7ccdff;"'); ?> [<?php echo t('title_root', 'Root'); ?>]</strong>
												<?php echo $draw_folder_contents($addon->data['location']); ?>
											</li>
										</ul>

										<div class="drag-notice">
											<?php echo t('text_drag_and_drop_files_and_folders_here', 'Drag and drop files and folders here'); ?>
										</div>
										<?php } else { ?>
										<div>
											<em><?php echo t('text_save_addon_to_establish_file_storage', 'Save the add-on to establish a file storage'); ?></em>
										</div>
										<?php } ?>
									</div>

									<?php if (!empty($addon->data['id'])) { ?>
									<div class="upload-bar">
										<?php echo f::form_input_file('files[]', ['multiple' => '']); ?>
										<?php echo f::form_button('upload', ['true', t('title_upload', 'Upload')]); ?>
									</div>
									<?php } ?>
								</div>
							</div>
						</div>
					</div>

				</div>

				<div id="tab-modifications" class="tab-contents">

					<h2><?php echo t('title_modifications', 'Modifications'); ?></h2>

					<nav class="tabs">
						<?php foreach (array_keys($addon->data['files']) as $f) { ?>
						<a class="tab-item" data-toggle="tab" href="#tab-<?php echo $f; ?>">
							<span class="file"><?php echo f::escape_html($_POST['files'][$f]['name']); ?></span> <span class="btn btn-default btn-sm remove" title="<?php echo t('title_remove', 'Remove'); ?>"><?php echo f::draw_fonticon('remove'); ?></span>
						</a>
						<?php } ?>
						<a class="tab-item add" href="#"><?php echo f::draw_fonticon('add'); ?></a>
					</nav>

					<div id="files" class="tab-contents">

						<?php if (!empty($_POST['files'])) foreach (array_keys($_POST['files']) as $f) { ?>
						<div id="tab-<?php echo $f; ?>" class="tab-contents" data-tab-index="<?php echo $f; ?>">

							<div class="grid">
								<div class="col-md-6">

									<h3><?php echo t('title_file_to_modify', 'File To Modify'); ?></h3>

									<label class="form-group">
										<div class="form-label"><?php echo t('title_file_pattern', 'File Pattern'); ?></div>
										<?php echo f::form_input_text('files['.$f.'][name]', true, ['placeholder' => 'path/to/file.php', 'list' => 'scripts']); ?>
									</label>

									<div class="sources"></div>
								</div>

								<div class="col-md-6">

									<h3><?php echo t('title_operations', 'Operations'); ?></h3>

									<div class="operations">
										<?php $i=1; foreach (array_keys($_POST['files'][$f]['operations']) as $o) { ?>
										<fieldset class="operation">

											<div class="float-end">
												<a class="btn btn-default btn-sm move-up" href="#"><?php echo f::draw_fonticon('move-up'); ?></a>
												<a class="btn btn-default btn-sm move-down" href="#"><?php echo f::draw_fonticon('move-down'); ?></a>
												<a class="btn btn-default btn-sm remove" href="#"><?php echo f::draw_fonticon('remove'); ?></a>
											</div>

											<h3><?php echo t('title_operation', 'Operation'); ?> #<span class="number"><?php echo $i++; ?></span></h3>

											<div class="grid">
												<div class="col-md-3">
													<label class="form-group">
														<div class="form-label"><?php echo t('title_method', 'Method'); ?></div>
														<?php echo f::form_select('files['.$f.'][operations]['.$o.'][method]', $method_options, true); ?>
													</label>
												</div>

												<div class="col-md-6">
													<label class="form-group">
														<div class="form-label"><?php echo t('title_match_type', 'Match Type'); ?></div>
														<?php echo f::form_toggle('files['.$f.'][operations]['.$o.'][type]', $type_options, (!isset($_POST['files'][$f]['operations'][$o]['type']) || $_POST['files'][$f]['operations'][$o]['type'] == 'multiline') ? 'multiline' : $_POST['files'][$f]['operations'][$o]['type']); ?>
													</label>
												</div>

												<div class="col-md-3">
													<label class="form-group">
														<div class="form-label"><?php echo t('title_on_error', 'On Error'); ?></div>
														<?php echo f::form_select('files['.$f.'][operations]['.$o.'][onerror]', $on_error_options, true); ?>
													</label>
												</div>
											</div>

											<label class="form-group">
												<h4><?php echo t('title_find', 'Find'); ?></h4>
												<?php if (isset($_POST['files'][$f]['operations'][$o]['type']) && in_array($_POST['files'][$f]['operations'][$o]['type'], ['inline', 'regex'])) { ?>
												<?php echo f::form_input_text('files['.$f.'][operations]['.$o.'][find][content]', true, ['class' => 'form-code', 'required' => '']); ?>
												<?php } else { ?>
												<?php echo f::form_input_code('files['.$f.'][operations]['.$o.'][find][content]', true, ['required' => '']); ?>
												<?php } ?>
											</label>

											<div class="grid" style="font-size: .8em;">
												<div class="col-md-2">
													<label class="form-group">
														<div class="form-label"><?php echo t('title_index', 'Index'); ?></div>
														<?php echo f::form_input_text('files['.$f.'][operations]['.$o.'][find][index]', true, ['placeholder' => '1,3,..']); ?>
													</label>
												</div>

												<div class="col-md-2">
													<label class="form-group">
														<div class="form-label"><?php echo t('title_offset_before', 'Offset Before'); ?></div>
														<?php echo f::form_input_text('files['.$f.'][operations]['.$o.'][find][offset-before]', true, ['placeholder' => '0']); ?>
													</label>
												</div>

												<div class="col-md-2">
													<label class="form-group">
														<div class="form-label"><?php echo t('title_offset_after', 'Offset After'); ?></div>
														<?php echo f::form_input_text('files['.$f.'][operations]['.$o.'][find][offset-after]', true, ['placeholder' => '0']); ?>
													</label>
												</div>
											</div>

											<label class="form-group">
												<h4><?php echo t('title_insert', 'Insert'); ?></h4>
												<?php if (isset($_POST['files'][$f]['operations'][$o]['type']) && in_array($_POST['files'][$f]['operations'][$o]['type'], ['inline', 'regex'])) { ?>
												<?php echo f::form_input_text('files['.$f.'][operations]['.$o.'][insert][content]', true, ['class' => 'form-code']); ?>
												<?php } else { ?>
												<?php echo f::form_input_code('files['.$f.'][operations]['.$o.'][insert][content]', true); ?>
												<?php } ?>
											</label>

										</fieldset>
										<?php } ?>

									</div>

									<div class="text-end">
										<a class="btn btn-default add" href="#">
											<?php echo f::draw_fonticon('add'); ?> <?php echo t('title_add_operation', 'Add Operation'); ?>
										</a>
									</div>

								</div>
							</div>

						</div>
						<?php } ?>
					</div>

				</div>

				<div id="tab-aliases" class="tab-contents">

					<h2><?php echo t('title_aliases', 'Aliases'); ?></h2>

					<div class="aliases">

						<?php if (!empty($_POST['aliases'])) foreach (array_keys($_POST['aliases']) as $key) { ?>
						<fieldset class="alias">

							<div class="grid">
								<div class="col-md-4">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_key', 'Key'); ?></div>
										<div class="input-group">
											<span class="input-group-text" style="font-family: monospace;">{alias:</span>
											<?php echo f::form_input_text('aliases['.$key.'][key]', true, ['required' => '']); ?>
											<span class="input-group-text" style="font-family: monospace;">}</span>
										</div>
									</label>
								</div>

								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_value', 'Value'); ?></div>
										<?php echo f::form_input_text('aliases['.$key.'][value]'); ?>
									</label>
								</div>

								<div class="col-md-2" style="align-self: center;">
									<?php echo f::form_button('aliases['.$key.'][move_up]', f::draw_fonticon('move-up'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_move_up', 'Move Up'))]); ?>
									<?php echo f::form_button('aliases['.$key.'][move_down]', f::draw_fonticon('move-down'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_move_down', 'Move Down'))]); ?>
									<?php echo f::form_button('aliases['.$key.'][remove]', f::draw_fonticon('remove'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_remove', 'Remove'))]); ?>
								</div>
							</div>
						</fieldset>
						<?php } ?>

					</div>

					<div class="form-group" style="margin-top: 2em;">
						<?php echo f::form_button('add_alias', t('title_add_alias', 'Add Alias'), 'button', ['class' => 'btn btn-default'], 'add'); ?>
					</div>

				</div>

				<div id="tab-settings" class="tab-contents">

					<h2><?php echo t('title_settings', 'Settings'); ?></h2>

					<div id="settings" style="max-width: 1200px;">
						<?php if (!empty($_POST['settings'])) foreach (array_keys($_POST['settings']) as $key) { ?>
						<fieldset class="setting">

							<div class="grid">
								<div class="col-md-4">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_key', 'Key'); ?></div>
										<div class="input-group">
											<span class="input-group-text" style="font-family: monospace;">{setting:</span>
											<?php echo f::form_input_text('settings['.$key.'][key]', true, ['required' => '']); ?>
											<span class="input-group-text" style="font-family: monospace;">}</span>
										</div>
									</label>
								</div>

								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_title', 'Title'); ?></div>
										<?php echo f::form_input_text('settings['.$key.'][title]', true, ['required' => '']); ?>
									</label>
								</div>

								<div class="col-md-2 text-center" style="align-self: center;">
									<?php echo f::form_button('settings['.$key.'][move_up]', f::draw_fonticon('move-up'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_move_up', 'Move Up'))]); ?>
									<?php echo f::form_button('settings['.$key.'][move_down]', f::draw_fonticon('move-down'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_move_down', 'Move Down'))]); ?>
									<?php echo f::form_button('settings['.$key.'][remove]', f::draw_fonticon('remove'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_remove', 'Remove'))]); ?>
								</div>
							</div>

							<label class="form-group">
								<div class="form-label"><?php echo t('title_description', 'Description'); ?></div>
								<?php echo f::form_input_text('settings['.$key.'][description]', true, ['required' => '']); ?>
							</label>

							<div class="grid">
								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_function', 'Function'); ?></div>
										<?php echo f::form_input_text('settings['.$key.'][function]', true, ['required' => '', 'placeholder' => 'text()']); ?>
									</label>
								</div>

								<div class="col-md-6">
									<label class="form-group">
										<div class="form-label"><?php echo t('title_default_value', 'Default Value'); ?></div>
										<?php echo f::form_input_text('settings['.$key.'][default_value]'); ?>
									</label>
								</div>
							</div>
						</fieldset>
						<?php } ?>
					</div>

					<div class="form-group" style="margin-top: 2em;">
						<?php echo f::form_button('add_setting', t('title_add_setting', 'Add Setting'), 'button', ['class' => 'btn btn-default'], 'add'); ?>
					</div>

				</div>

				<div id="tab-install" class="tab-contents">

					<div class="grid">
						<div class="col-md-6">
							<h2><?php echo t('title_install', 'Install'); ?></h2>

							<label class="form-group">
								<div class="form-label"><?php echo t('title_script', 'Script'); ?></div>
								<?php echo f::form_input_code('install', true, ['style' => 'height: 200px;']); ?>
							</label>
						</div>

						<div class="col-md-6">
							<h2><?php echo t('title_uninstall', 'Uninstall'); ?></h2>
							<label class="form-group">
								<div class="form-label"><?php echo t('title_script', 'Script'); ?></div>
								<?php echo f::form_input_code('uninstall', true, ['style' => 'height: 200px;']); ?>
							</label>
						</div>
					</div>

					<h2><?php echo t('title_upgrade_patches', 'Upgrade Patches'); ?></h2>

					<div class="upgrades">
						<?php if (!empty($_POST['upgrades'])) foreach (array_keys($_POST['upgrades']) as $key) { ?>
						<fieldset class="upgrade">
							<label class="form-group" style="max-width: 250px;">
								<div class="form-label"><?php echo t('title_version', 'Version'); ?></div>
								<?php echo f::form_input_text('upgrades['.$key.'][version]', true); ?>
							</label>

							<label class="form-group">
								<div class="form-label"><?php echo t('title_script', 'Script'); ?></div>
								<?php echo f::form_input_code('upgrades['.$key.'][script]', true, ['style' => 'height: 200px;']); ?>
							</label>
						</fieldset>
						<?php } ?>
					</div>

					<div class="form-group" style="margin-top: 2em;">
						<?php echo f::form_button('add_patch', t('title_add_patch', 'Add Patch'), 'button', ['class' => 'btn btn-default'], 'add'); ?>
					</div>

				</div>
			</div>

			<div class="card-action">
				<?php echo f::form_button_predefined('quicksave'); ?>
				<?php if (!empty($addon->data['id'])) echo f::form_button_predefined('delete'); ?>
				<?php echo f::form_button_predefined('cancel'); ?>
			</div>
		</div>
	<?php echo f::form_end(); ?>
</div>

<div id="modal-uninstall" style="display: none;">
	<?php echo f::form_begin('uninstall_form', 'post'); ?>

		<h2><?php echo t('title_uninstall_addon', 'Uninstall Add-on'); ?></h2>

		<p>
			<?php echo f::form_checkbox('cleanup', ['1', t('text_remove_all_traces_of_the_addon', 'Remove all traces of the add-on such as database tables, settings, etc.')], ''); ?>
		</p>

		<div>
			<?php echo f::form_button('delete', t('title_uninstall', 'Uninstall'), 'submit', ['class' => 'btn btn-danger']); ?>
			<?php echo f::form_button('cancel', t('title_cancel', 'Cancel'), 'button'); ?>
		</div>

	<?php echo f::form_end(); ?>
</div>

<div id="new-tab-content-template" style="display: none;">
	<div id="tab-new_tab_index" class="tab-contents">

		<div class="grid">
			<div class="col-md-6">

				<label class="form-group">
					<div class="form-label"><?php echo t('title_file_pattern', 'File Pattern'); ?></div>
					<?php echo f::form_input_text('files[new_tab_index][name]', true, ['placeholder' => 'path/to/file.php', 'list' => 'scripts']); ?>
				</label>

				<div class="sources"></div>
			</div>

			<div class="col-md-6">
				<div class="operations"></div>
				<div>
					<a class="btn btn-default add" href="#">
						<?php echo f::draw_fonticon('add'); ?> <?php echo t('title_add_operation', 'Add Operation'); ?>
					</a>
				</div>
			</div>
		</div>

	</div>
</div>

<div id="new-operation-template" style="display: none;">
	<fieldset class="operation">

		<div class="float-end">
			<a class="btn btn-default btn-sm move-up" href="#"><?php echo f::draw_fonticon('move-up'); ?></a>
			<a class="btn btn-default btn-sm move-down" href="#"><?php echo f::draw_fonticon('move-down'); ?></a>
			<a class="btn btn-default btn-sm remove" href="#"><?php echo f::draw_fonticon('remove'); ?></a>
		</div>

		<h3><?php echo t('title_operation', 'Operation'); ?> #<span class="number"></span></h3>

		<div class="grid">
			<div class="col-md-3">
				<label class="form-group">
					<div class="form-label"><?php echo t('title_method', 'Method'); ?></div>
					<?php echo f::form_select('files[current_tab_index][operations][new_operation_index][method]', $method_options, 'after'); ?>
				</label>
			</div>

			<div class="col-md-6">
				<label class="form-group">
					<div class="form-label"><?php echo t('title_match_type', 'Match Type'); ?></div>
					<?php echo f::form_toggle('files[current_tab_index][operations][new_operation_index][type]', $type_options, 'multiline'); ?>
				</label>
			</div>

			<div class="col-md-3">
				<label class="form-group">
					<div class="form-label"><?php echo t('title_on_error', 'On Error'); ?></div>
					<?php echo f::form_select('files[current_tab_index][operations][new_operation_index][onerror]', $on_error_options, ''); ?>
				</label>
			</div>
		</div>

		<label class="form-group">
			<h4><?php echo t('title_find', 'Find'); ?></h4>
			<?php echo f::form_input_code('files[current_tab_index][operations][new_operation_index][find][content]', '', ['class' => 'form-code', 'required' => '']); ?>
		</label>

		<div class="grid" style="font-size: .8em;">
			<div class="col-md-2">
				<label class="form-group">
					<div class="form-label"><?php echo t('title_index', 'Index'); ?></div>
					<?php echo f::form_input_text('files[current_tab_index][operations][new_operation_index][find][index]', '', ['placeholder' => '1,3,..']); ?>
				</label>
			</div>

			<div class="col-md-2">
				<label class="form-group">
					<div class="form-label"><?php echo t('title_offset_before', 'Offset Before'); ?></div>
					<?php echo f::form_input_text('files[current_tab_index][operations][new_operation_index][find][offset-before]', '', ['placeholder' => '0']); ?>
				</label>
			</div>

			<div class="col-md-2">
				<label class="form-group">
					<div class="form-label"><?php echo t('title_offset_after', 'Offset After'); ?></div>
					<?php echo f::form_input_text('files[current_tab_index][operations][new_operation_index][find][offset-after]', '', ['placeholder' => '0']); ?>
				</label>
			</div>
		</div>

		<label class="form-group">
			<h4><?php echo t('title_insert', 'Insert'); ?></h4>
			<?php echo f::form_input_code('files[current_tab_index][operations][new_operation_index][insert][content]', '', ['class' => 'form-code']); ?>
		</label>

	</fieldset>
</div>

<datalist id="scripts">
	<?php foreach ($files_datalist as $option) { ?>
	<option><?php echo $option; ?></option>
	<?php } ?>
</datalist>

<script>
(function() {
	const escapeJs = (s) => String(s == null ? '' : s).replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/\n/g, '\\n').replace(/\r/g, '\\r');

	// Auto-fill id from name
	const nameInput = document.querySelector('input[name="name"]');
	const idInput = document.querySelector('input[name="id"]');
	if (nameInput && idInput) {
		nameInput.addEventListener('change', () => {
			if (nameInput.value && !idInput.value) {
				idInput.value = nameInput.value.toLowerCase()
					.replace(/[^a-z0-9_\- ]/g, '')
					.replace(/[^a-z0-9_]+/g, '_');
			}
		});
	}

	// Tabs: on tab click trigger input on matching inputs
	document.querySelectorAll('.tabs').forEach(tabs => {
		tabs.addEventListener('click', e => {
			const link = e.target.closest('[data-toggle="tab"]');
			if (link) {
				const href = link.getAttribute('href');
				if (href) {
					const target = document.querySelector(href);
					if (target) {
						target.querySelectorAll('input, select, textarea, button, output[name$="[content]"]').forEach(i => {
							i.dispatchEvent(new Event('input', { bubbles: true }));
						});
					}
				}
			}
		});
	});

	// Add tab
	document.querySelectorAll('.tabs .add').forEach(addBtn => {
		addBtn.addEventListener('click', function(e) {
			e.preventDefault();
			let idx = 1;
			while (document.querySelector('.tab-content[id="tab-new_'+idx+'"]')) idx++;
			const tab = document.createElement('a');
			tab.className = 'nav-link';
			tab.setAttribute('data-toggle', 'tab');
			tab.href = '#tab-new_' + idx;
			tab.innerHTML = '<span class="file">new_' + idx + '</span> <span class="btn btn-default btn-sm remove" title="<?php echo f::escape_js(t('title_remove', 'Remove')); ?>"><?php echo f::escape_js(f::draw_fonticon('remove')); ?></span>';
			const tpl = document.querySelector('#new-tab-content-template');
			const tab_pane = document.createElement('div');
			if (tpl) {
				tab_pane.innerHTML = tpl.innerHTML.replace(/__index__/g, String(idx + 1));
				tab_pane.style.display = 'none';
			}
			this.parentNode.insertBefore(tab, this);
			const files = document.querySelector('#files');
			if (files) files.appendChild(tab_pane);
			tab.click();
		});
	});

	// Remove tab
	document.querySelectorAll('.tabs').forEach(tabs => {
		tabs.addEventListener('click', e => {
			const remove = e.target.closest('.remove');
			if (!remove) return;
			e.preventDefault();
			if (!confirm("<?php echo t('text_are_you_sure', 'Are you sure?'); ?>")) return;
			const tab = remove.closest('.nav-link');
			if (!tab) return;
			const tab_pane = document.querySelector(tab.getAttribute('href'));
			const prev = tab.previousElementSibling && tab.previousElementSibling.matches('[data-toggle="tab"]') ? tab.previousElementSibling : null;
			const next = tab.nextElementSibling && tab.nextElementSibling.matches('[data-toggle="tab"]') ? tab.nextElementSibling : null;
			if (prev) prev.click();
			else if (next) next.click();
			if (tab_pane) tab_pane.remove();
			tab.remove();
		});
	});

	// File input: hover effect for dropzone
	const dropzone = document.querySelector('.dropzone');
	document.querySelectorAll('input[type="file"]').forEach(input => {
		input.addEventListener('mouseenter', () => { if (dropzone) dropzone.classList.add('in'); });
		input.addEventListener('mouseleave', () => { if (dropzone) dropzone.classList.remove('in'); });
	});

	function traverseFileTreePromise(item, path, files) {
		return new Promise(resolve => {
			if (!item) return;
			if (item.isFile) {
				item.file(file => {
					file.relpath = (path || '') + file.name;
					files.push(file);
					resolve(file);
				});
			} else if (item.isDirectory) {
				const dirReader = item.createReader();
				dirReader.readEntries(entries => {
					const promises = [];
					for (const entry of entries) {
						promises.push(traverseFileTreePromise(entry, (path || '') + item.name + '/', files));
					}
					resolve(Promise.all(promises));
				});
			}
		});
	}

	function getFilesDataTransferItems(dataTransferItems) {
		const files = [];
		return new Promise(resolve => {
			const promises = [];
			for (const it of dataTransferItems) {
				const entry = typeof it.webkitGetAsEntry === 'function' ? it.webkitGetAsEntry() : null;
				if (entry) promises.push(traverseFileTreePromise(entry, '', files));
			}
			Promise.all(promises).then(() => resolve(files));
		});
	}

	if (dropzone) {
		dropzone.addEventListener('dragover', e => {
			e.preventDefault();
			e.stopPropagation();
			dropzone.classList.add('in');
		});
		dropzone.addEventListener('dragenter', () => { dropzone.classList.add('in'); });
		dropzone.addEventListener('dragleave', e => {
			const rect = dropzone.getBoundingClientRect();
			if (e.clientX < rect.left || e.clientX > rect.left + rect.width
				|| e.clientY < rect.top || e.clientY > rect.top + rect.height) {
				dropzone.classList.remove('in');
			}
		});
		dropzone.addEventListener('drop', function(e) {
			e.stopPropagation();
			e.preventDefault();
			const items = e.dataTransfer && e.dataTransfer.items;
			if (!items) return;
			getFilesDataTransferItems(items).then(files => {
				const form_data = new FormData();
				files.forEach(file => {
					form_data.append('files[]', file);
					form_data.append('paths[]', file.relpath);
				});
				form_data.append('upload', 'true');
				return fetch(window.location.href, { method: 'POST', body: form_data });
			}).then(r => r.text()).then(response => {
				const parser = new DOMParser();
				const doc = parser.parseFromString(response, 'text/html');
				const inner = doc.querySelector('.file-browser');
				const target = document.querySelector('.file-browser');
				if (inner && target) target.innerHTML = inner.innerHTML;
			}).catch(err => console.error(err));
			dropzone.classList.remove('in');
		});
	}

	// File-browser context menu
	const fileBrowser = document.querySelector('.file-browser');
	if (fileBrowser) {
		fileBrowser.addEventListener('contextmenu', e => {
			const item = e.target.closest('.item');
			if (!item) return;
			e.preventDefault();

			const menu = document.createElement('nav');
			menu.className = 'context-menu';
			menu.innerHTML = [
				'<ul class="list-unstyled">',
				'	<li class="item rename"><?php echo f::draw_fonticon('edit'); ?> <?php echo f::escape_js(t('title_rename', 'Rename')); ?></li>',
				'	<li class="item delete"><?php echo f::draw_fonticon('delete'); ?> <?php echo f::escape_js(t('title_delete', 'Delete')); ?></li>',
				'</ul>',
			].join('\n');

			function closeMenu() {
				menu.remove();
				document.removeEventListener('click', onBodyClick, true);
			}

			menu.querySelector('.rename').addEventListener('click', () => {
				const formData = new FormData();
				formData.append('storage_action', 'rename');
				formData.append('file', item.dataset.path || '');
				const newName = prompt('<?php echo t('title_new_name', 'New Name'); ?>', item.dataset.path || '');
				if (!newName) { closeMenu(); return; }
				formData.append('new_name', newName.trim());
				fetch(window.location.href, { method: 'POST', body: formData })
					.then(r => r.text())
					.then(response => {
						const parser = new DOMParser();
						const doc = parser.parseFromString(response, 'text/html');
						const inner = doc.querySelector('.file-browser');
						if (inner && fileBrowser) fileBrowser.innerHTML = inner.innerHTML;
						closeMenu();
					})
					.catch(err => console.error(err));
			});

			menu.querySelector('.delete').addEventListener('click', () => {
				if (!confirm("<?php echo t('text_are_you_sure', 'Are you sure?'); ?>")) { closeMenu(); return; }
				const formData = new FormData();
				formData.append('storage_action', 'delete');
				formData.append('file', item.dataset.path || '');
				fetch(window.location.href, { method: 'POST', body: formData })
					.then(() => {
						const li = item.closest('li');
						if (li) li.remove();
						closeMenu();
					})
					.catch(err => console.error(err));
			});

			document.addEventListener('click', function(ev) {
				if (ev.target.closest('.context-menu')) return;
				closeMenu();
			}, true);

			menu.style.left = e.pageX + 'px';
			menu.style.top = e.pageY + 'px';
			document.body.appendChild(menu);
		});
	}

	// Operations: reindex helper
	function reindexOperations(operations) {
		if (!operations) return;
		const ops = operations.querySelectorAll('.operation');
		ops.forEach((op, i) => {
			const num = op.querySelector('.number');
			if (num) num.textContent = String(i + 1);
		});
	}

	// Type toggle for operation content
	document.querySelectorAll('#files').forEach(files => {
		files.addEventListener('change', e => {
			const t = e.target;
			if (!t.matches('input, select, textarea, button, output[name$="[type]"]')) return;
			e.preventDefault();
			const matchType = t.value;
			const operation = t.closest('.operation');
			if (!operation) return;
			operation.querySelectorAll('input, select, textarea, button, output[name$="[content]"]').forEach(field => {
				const value = field.value;
				const name = field.getAttribute('name');
				let newField;
				if (matchType === 'inline' || matchType === 'regex') {
					newField = document.createElement('input');
					newField.type = 'text';
				} else {
					newField = document.createElement('textarea');
				}
				newField.className = 'form-code';
				newField.setAttribute('name', name);
				newField.value = value;
				field.replaceWith(newField);
			});
			operation.querySelectorAll('input, select, textarea, button, output[name$="[find][content]"]').forEach(i => {
				i.dispatchEvent(new Event('input', { bubbles: true }));
			});
		});
	});

	// Method change
	document.querySelectorAll('#files').forEach(files => {
		files.addEventListener('change', e => {
			const t = e.target;
			if (!t.matches('input, select, textarea, button, output[name$="[method]"]')) return;
			e.preventDefault();
			const method = t.value;
			const operation = t.closest('.operation');
			if (!operation) return;
			const disabled = ['top', 'bottom', 'all'].indexOf(method) !== -1;
			operation.querySelectorAll('input, select, textarea, button, output[name*="[find]"]').forEach(i => { i.disabled = disabled; });
		});
		files.querySelectorAll('input, select, textarea, button, output[name$="[method]"]').forEach(m => {
			m.dispatchEvent(new Event('change', { bubbles: true }));
		});
	});

	// Auto-expand textareas
	function autoExpandTextarea(ta) {
		ta.style.height = '';
		ta.style.height = Math.min(ta.scrollHeight + 10, 250) + 'px';
	}
	document.body.addEventListener('input', e => {
		if (e.target.matches('textarea.form-code')) autoExpandTextarea(e.target);
	});
	document.querySelectorAll('textarea.form-code').forEach(autoExpandTextarea);

	// Source loading on file name change
	document.querySelectorAll('.tab-content').forEach(tabPane => {
		tabPane.addEventListener('input', e => {
			if (!e.target.matches('input, select, textarea, button, output[name^="files"][name$="[name]"]')) return;
			const tabIndex = tabPane.id.replace(/^tab-/, '');
			const tabName = tabPane.querySelector('input[name$="[name]"]').value;
			const link = document.querySelector('a[href="#tab-' + tabIndex + '"] .file');
			if (link) link.textContent = tabName;
			const grid = e.target.closest('.grid');
			const filePattern = grid ? grid.querySelector('input, select, textarea, button, output[name^="files"][name$="[name]"]').value : '';
			const url = '<?php echo document::ilink(__APP__.'/sources', ['pattern' => 'thepattern']); ?>'.replace(/thepattern/, encodeURIComponent(filePattern));
			fetch(url, { headers: { 'Accept': 'application/json' } })
				.then(r => r.json())
				.then(result => {
					const sourcesBox = tabPane.querySelector('.sources');
					if (sourcesBox) sourcesBox.innerHTML = '';
					Object.keys(result || {}).forEach(file => {
						const div = document.createElement('div');
						div.className = 'script';
						div.innerHTML = '<div class="form-code"></div><div class="filename"></div>';
						div.querySelector('.form-code').textContent = result[file];
						div.querySelector('.filename').textContent = file;
						if (sourcesBox) sourcesBox.appendChild(div);
					});
					tabPane.querySelectorAll('input, select, textarea, button, output[name$="[find][content]"]').forEach(i => {
						i.dispatchEvent(new Event('input', { bubbles: true }));
					});
				})
				.catch(err => console.error(err));
		});
	});
	document.querySelectorAll('input, select, textarea, button, output[name^="files"][name$="[name]"]').forEach(i => {
		i.dispatchEvent(new Event('input', { bubbles: true }));
	});

	// Add operation
	document.querySelectorAll('#files').forEach(files => {
		files.addEventListener('click', e => {
			const add = e.target.closest('.add');
			if (!add) return;
			e.preventDefault();
			const tabPane = add.closest('.tab-content');
			if (!tabPane) return;
			const operations = tabPane.querySelector('.operations');
			const tabIndex = tabPane.dataset.tabIndex;
			const findContent = document.querySelectorAll('input, select, textarea, button, output[name$="[find][content]"]').length || 0;
			const tpl = document.querySelector('#new-operation-template');
			if (!tpl) return;
			let output = tpl.innerHTML
				.replace('current_tab_index', String(tabIndex))
				.replace(/__index__/g, 'new_' + findContent);
			operations.insertAdjacentHTML('beforeend', output);
			reindexOperations(operations);
		});
	});

	// Move up/down operation
	document.querySelectorAll('#files').forEach(files => {
		files.addEventListener('click', e => {
			const btn = e.target.closest('.move-up, .move-down');
			if (!btn) return;
			e.preventDefault();
			const row = btn.closest('.operation');
			const operations = btn.closest('.operations');
			if (!row || !operations) return;
			if (btn.classList.contains('move-up') && row.previousElementSibling) {
				operations.insertBefore(row, row.previousElementSibling);
			} else if (btn.classList.contains('move-down') && row.nextElementSibling) {
				operations.insertBefore(row.nextElementSibling, row);
			}
			reindexOperations(operations);
		});
	});

	// Remove operation
	document.querySelectorAll('#files').forEach(files => {
		files.addEventListener('click', e => {
			const btn = e.target.closest('.remove');
			if (!btn) return;
			e.preventDefault();
			if (!confirm("<?php echo t('text_are_you_sure', 'Are you sure?'); ?>")) return;
			const operations = btn.closest('.operations');
			if (!operations) return;
			const op = btn.closest('.operation');
			if (op) op.remove();
			reindexOperations(operations);
			operations.querySelectorAll('input, select, textarea, button, output[name$="[find][content]"]').forEach(i => {
				i.dispatchEvent(new Event('input', { bubbles: true }));
			});
		});
	});

	// Validate operation
	document.querySelectorAll('#files').forEach(files => {
		files.addEventListener('input', e => {
			if (!e.target.matches('input, select, textarea, button, output[name*="[find]"]')) return;
			const tab = e.target.closest('.tab-content');
			const operation = e.target.closest('.operation');
			if (!tab || !operation) return;
			const methodInput = operation.querySelector('input, select, textarea, button, output[name$="[method]"]');
			const findInput = operation.querySelector('input, select, textarea, button, output[name$="[find][content]"]');
			const typeInput = operation.querySelector('input, select, textarea, button, output[name$="[type]"]:checked');
			const indexInput = operation.querySelector('input, select, textarea, button, output[name$="[index]"]');
			const offsetBeforeInput = operation.querySelector('input, select, textarea, button, output[name$="[offset-before]"]');
			const offsetAfterInput = operation.querySelector('input, select, textarea, button, output[name$="[offset-after]"]');
			const onerrorInput = operation.querySelector('input, select, textarea, button, output[name$="[onerror]"]');
			if (!methodInput || !findInput) return;
			const method = methodInput.value;
			let find = findInput.value;
			const type = typeInput ? typeInput.value : '';
			const indexes = indexInput ? indexInput.value.split(/\s*,\s*/).filter(Boolean) : [];
			const offsetBefore = offsetBeforeInput ? offsetBeforeInput.value : '';
			const offsetAfter = offsetAfterInput ? offsetAfterInput.value : '';
			const onerror = onerrorInput ? onerrorInput.value : '';
			let regexFlags = 's';

			try {
				switch (method) {
					case 'top': find = '^'; break;
					case 'bottom': find = '$'; break;
					case 'all': find = '^.*$'; break;
					case 'before':
					case 'after':
					case 'replace':
						find = find.trim();
						if (type === 'regex') {
							const first = find.substr(0, 1);
							const lastIdx = find.lastIndexOf(first);
							find = find.substr(1, lastIdx - 1);
						} else if (type === 'inline') {
							find = find.replace(/[\-\[\]{}()*+?.,\\\^$|#]/g, '\\$&');
						} else {
							const lines = find.split(/\r\n?|\n/);
							for (let i = 0; i < lines.length; i++) {
								if ((lines[i] = lines[i].trim())) {
									lines[i] = '[ \t]*' + lines[i].replace(/[\-\[\]{}()*+?.,\\\^$|#]/g, '\\$&') + '[ \t]*(?:\\r\\n?|\\n|$)';
								} else if (i !== (lines.length - 1)) {
									lines[i] = '[ \t]*(?:\\r\\n?|\\n)';
								}
							}
							find = lines.join('');
							if (offsetBefore !== '') find = '(?:.*?(?:\\r\\n?|\\n)){' + offsetBefore + '}' + find;
							if (offsetAfter !== '') find = find + '(?:.*?(?:\\r\\n?|\\n|$)){0,' + offsetAfter + '}';
						}
						regexFlags = 'gm';
						break;
					default:
						throw new Error('Unknown error');
				}

				const scripts = tab.querySelectorAll('.script');
				for (const s of scripts) {
					const regex = new RegExp(find, regexFlags);
					const source = s.querySelector('.form-code').textContent;
					const matches = (source.match(regex) || []).length;
					if (!matches) throw new Error('Failed matching content');
					if (indexes && indexes.length && Math.max.apply(null, indexes.map(Number)) > (matches + 1)) {
						throw new Error('Failed matching an index');
					}
				}

				operation.querySelectorAll('input, select, textarea, button, output[name$="[find][content]"]').forEach(i => {
					i.removeAttribute('title');
					i.classList.remove('warning');
				});
			} catch (err) {
				if (onerror !== 'ignore') {
					operation.querySelectorAll('input, select, textarea, button, output[name$="[find][content]"]').forEach(i => {
						i.setAttribute('title', err.message);
						i.classList.add('warning');
					});
				}
			}

			const navLink = document.querySelector('.nav-link[href="#' + tab.id + '"]');
			if (navLink) {
				if (tab.querySelectorAll('input, select, textarea, button, output.warning').length) navLink.classList.add('warning');
				else navLink.classList.remove('warning');
			}
		});
	});

	// Aliases
	const addAliasBtn = document.querySelector('button[name="add_alias"]');
	if (addAliasBtn) {
		addAliasBtn.addEventListener('click', function() {
			let idx = 0;
			while (document.querySelector('input, select, textarea, button, output[name^="aliases[new_'+idx+']"]')) idx++;
			const tpl = [
				'<fieldset class="alias">',
				'	<div class="grid">',
				'		<div class="col-md-4">',
				'			<label class="form-group">',
				'				<div class="form-label"><?php echo f::escape_js(t('title_key', 'Key')); ?></div>',
				'				<div class="input-group">',
				'					<span class="input-group-text" style="font-family: monospace;">{alias:</span>',
				'					<?php echo f::escape_js(f::form_input_text('aliases[__index__][key]', '', ['required' => ''])); ?>',
				'					<span class="input-group-text" style="font-family: monospace;">}</span>',
				'				</div>',
				'			</label>',
				'		</div>',
				'',
				'		<div class="col-md-6">',
				'			<label class="form-group">',
				'				<div class="form-label"><?php echo f::escape_js(t('title_value', 'Value')); ?></div>',
				'				<?php echo f::escape_js(f::form_input_text('aliases[__index__][value]', '', ['required' => ''])); ?>',
				'			</label>',
				'		</div>',
				'',
				'		<div class="col-md-2" style="align-self: center;">',
				'		 <?php echo f::form_button('aliases[__index__][move_up]', f::draw_fonticon('move-up'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_move_up', 'Move Up'))]); ?>',
				'		 <?php echo f::form_button('aliases[__index__][move_down]', f::draw_fonticon('move-down'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_move_down', 'Move Down'))]); ?>',
				'		 <?php echo f::form_button('aliases[__index__][remove]', f::draw_fonticon('remove'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_remove', 'Remove'))]); ?>',
				'		</div>',
				'	</div>',
				'</fieldset>'
			].join('\n').replace(/__index__/g, 'new_' + idx);
			const container = document.querySelector('.aliases');
			if (container) container.insertAdjacentHTML('beforeend', tpl);
		});
	}

	document.querySelectorAll('#aliases').forEach(aliases => {
		aliases.addEventListener('click', e => {
			const btn = e.target.closest('button[name$="[move_up]"], button[name$="[move_down]"]');
			if (!btn) return;
			e.preventDefault();
			const row = btn.closest('.alias');
			if (!row) return;
			if (btn.matches('button[name$="[move_up]"]') && row.previousElementSibling) {
				row.parentNode.insertBefore(row, row.previousElementSibling);
			} else if (btn.matches('button[name$="[move_down]"]') && row.nextElementSibling) {
				row.parentNode.insertBefore(row.nextElementSibling, row);
			}
		});
		aliases.addEventListener('click', e => {
			const btn = e.target.closest('button[name$="[remove]"]');
			if (!btn) return;
			e.preventDefault();
			if (!confirm("<?php echo t('text_are_you_sure', 'Are you sure?'); ?>")) return;
			const row = btn.closest('.alias');
			if (row) row.remove();
		});
	});

	// Settings
	const addSettingBtn = document.querySelector('button[name="add_setting"]');
	if (addSettingBtn) {
		addSettingBtn.addEventListener('click', function() {
			let idx = 0;
			while (document.querySelector('input, select, textarea, button, output[name^="settings[new_'+idx+']"]')) idx++;
			const tpl = [
				'<fieldset class="setting">',
				'	<div class="grid">',
				'		<div class="col-md-4">',
				'			<label class="form-group">',
				'				<div class="form-label"><?php echo f::escape_js(t('title_key', 'Key')); ?></div>',
				'				<div class="input-group">',
				'					<span class="input-group-text" style="font-family: monospace;">{setting:</span>',
				'					<?php echo f::escape_js(f::form_input_text('settings[__index__][key]', '', ['required' => ''])); ?>',
				'					<span class="input-group-text" style="font-family: monospace;">}</span>',
				'				</div>',
				'			</label>',
				'		</div>',
				'		<div class="col-md-6">',
				'			<label class="form-group">',
				'				<div class="form-label"><?php echo f::escape_js(t('title_title', 'Title')); ?></div>',
				'				<?php echo f::escape_js(f::form_input_text('settings[__index__][title]', '', ['required' => ''])); ?>',
				'			</label>',
				'		</div>',
				'		<div class="col-md-2 text-center" style="align-self: center;">',
				'			<?php echo f::form_button('settings[__index__][move_up]', f::draw_fonticon('move-up'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_move_up', 'Move Up'))]); ?>',
				'			<?php echo f::form_button('settings[__index__][move_down]', f::draw_fonticon('move-down'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_move_down', 'Move Down'))]); ?>',
				'			<?php echo f::form_button('settings[__index__][remove]', f::draw_fonticon('remove'), 'button', ['class' => 'btn btn-default btn-sm', 'title' => f::escape_attr(t('title_remove', 'Remove'))]); ?>',
				'		</div>',
				'	</div>',
				'	<label class="form-group">',
				'		<div class="form-label"><?php echo f::escape_js(t('title_description', 'Description')); ?></div>',
				'		<?php echo f::escape_js(f::form_input_text('settings[__index__][description]', '', ['required' => ''])); ?>',
				'	</label>',
				'	<div class="grid">',
				'		<div class="col-md-6">',
				'			<label class="form-group">',
				'				<div class="form-label"><?php echo f::escape_js(t('title_function', 'Function')); ?></div>',
				'				<?php echo f::escape_js(f::form_input_text('settings[__index__][function]', '', ['required' => ''])); ?>',
				'			</label>',
				'		</div>',
				'		<div class="col-md-6">',
				'			<label class="form-group">',
				'				<div class="form-label"><?php echo f::escape_js(t('title_default_value', 'Default Value')); ?></div>',
				'				<?php echo f::escape_js(f::form_input_text('settings[__index__][default_value]', '')); ?>',
				'			</label>',
				'		</div>',
				'	</div>',
				'</fieldset>'
			].join('\n').replace(/__index__/g, 'new_' + idx);
			const container = document.querySelector('#settings');
			if (container) container.insertAdjacentHTML('beforeend', tpl);
		});
	}

	document.querySelectorAll('#settings').forEach(settings => {
		settings.addEventListener('click', e => {
			const btn = e.target.closest('button[name$="[move_up]"], button[name$="[move_down]"]');
			if (!btn) return;
			e.preventDefault();
			const row = btn.closest('.setting');
			if (!row) return;
			if (btn.matches('button[name$="[move_up]"]') && row.previousElementSibling) {
				row.parentNode.insertBefore(row, row.previousElementSibling);
			} else if (btn.matches('button[name$="[move_down]"]') && row.nextElementSibling) {
				row.parentNode.insertBefore(row.nextElementSibling, row);
			}
		});
		settings.addEventListener('click', e => {
			const btn = e.target.closest('button[name$="[remove]"]');
			if (!btn) return;
			e.preventDefault();
			if (!confirm("<?php echo t('text_are_you_sure', 'Are you sure?'); ?>")) return;
			const row = btn.closest('.setting');
			if (row) row.remove();
		});
	});

	// Upgrade patches
	const addPatchBtn = document.querySelector('button[name="add_patch"]');
	if (addPatchBtn) {
		addPatchBtn.addEventListener('click', function() {
			let idx = 0;
			while (document.querySelector('input, select, textarea, button, output[name^="upgrades[new_'+idx+']"]')) idx++;
			const tpl = [
				'<fieldset class="upgrade">',
				'	<label class="form-group" style="max-width: 250px;">',
				'		<div class="form-label"><?php echo f::escape_js(t('title_version', 'Version')); ?></div>',
				'		<?php echo f::escape_js(f::form_input_text('upgrades[__index__][version]', '')); ?>',
				'	</label>',
				'	<label class="form-group">',
				'		<div class="form-label"><?php echo f::escape_js(t('title_script', 'Script')); ?></div>',
				'		<?php echo f::escape_js(f::form_input_code('upgrades[__index__][script]', '', ['style' => 'height: 200px;'])); ?>',
				'	</label>',
				'</fieldset>'
			].join('\n').replace(/__index__/g, 'new_' + idx);
			const container = document.querySelector('.upgrades');
			if (container) container.insertAdjacentHTML('beforeend', tpl);
		});
	}

	// Delete confirm via litebox
	document.querySelectorAll('.card-action button[name="delete"]').forEach(btn => {
		btn.addEventListener('click', e => {
			e.preventDefault();
			if (window.Litebox) Litebox.open('#modal-uninstall');
		});
	});

	// Litebox cancel button
	document.body.addEventListener('click', e => {
		const cancel = e.target.closest('.litebox button[name="cancel"]');
		if (!cancel) return;
		if (window.Litebox) Litebox.close();
	});
})();
</script>
