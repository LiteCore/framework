<?php
	require_once('shared/app_header.inc.php');

	define('FS_DIR_TEMPLATE', FS_DIR_APP .'frontend/template/');
	define('WS_DIR_TEMPLATE', WS_DIR_APP .'frontend/template/');

	if (!empty($_POST['save'])) {

		try {

			if (empty($_POST['administrator_id']) && empty($_POST['username'])) {
				notices::add('errors', t('error_must_enter_username', 'You must enter a username'));
			}

			if (empty($administrator->data['username'])) {

				if (empty($_POST['password'])) {
					notices::add('errors', t('error_must_enter_password', 'You must enter a password'));
				}

				if (empty($_POST['confirmed_password'])) {
					notices::add('errors', t('error_must_enter_confirmed_password', 'You must confirm the password'));
				}
			}

			$administrator = database::query(
				"select * from ". DB_PREFIX ."administrators
				where username like '". database::input($_POST['username']) ."'
				limit 1;"
			)->fetch();

			if ($administrator) {
				$administrator = new ent_administrator($administrator['id']);
			} else {
				$administrator = new ent_administrator();
				$administrator->data['username'] = $_POST['username'];
			}

			$administrator->data['status'] = 1;
			$administrator->data['blocked_from'] = '';
			$administrator->data['expires_at'] = '';
			$administrator->set_password($_POST['password']);

			$administrator->save();

			unlink(__FILE__);

			header('Set-Cookie: remember_me=; Path='. WS_DIR_APP .'; Max-Age=-1; HttpOnly; SameSite=Strict');
			header('Set-Cookie: '. session_name() .'=; Path='. WS_DIR_APP .'; Max-Age=-1; SameSite=Strict');

			notices::add('success', 'Your account has been reset. The password reset tool has been deleted.');
			redirect(document::ilink('b:'));
			exit;

		} catch(Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	$administrators = database::query(
		"select username from ". DB_PREFIX ."administrators
		order by username;"
	)->fetch_all();

?>

<main id="content" class="container">
	{{notices}}

	<h1><?php echo t('title_password_reset_tool', 'Password Reset Tool'); ?></h1>
	<?php echo f::form_begin('password_reset_form', 'post', null, false, ['style' => 'max-width: 640px;']); ?>

		<div class="grid">
			<div class="form-group col-md-6">
				<label><?php echo t('title_username', 'Username'); ?></label>
				<?php echo f::form_input_text('username', true, ['list' => 'usernames']); ?>
				<datalist id="usernames">
					<?php foreach ($administrators as $administrator) { ?>
						<option value="<?php echo $administrator['username']; ?>">
					<?php } ?>
				</datalist>
			</div>
		</div>

		<div class="grid">
			<div class="form-group col-md-6">
				<label><?php echo t('title_new_password', 'New Password'); ?></label>
				<?php echo f::form_input_password('password', ''); ?>
			</div>

			<div class="form-group col-md-6">
				<label><?php echo t('title_confirm_password', 'Confirm Password'); ?></label>
				<?php echo f::form_input_password('confirmed_password', ''); ?>
			</div>
		</div>

		<div class="form-group">
			<?php echo f::form_button('save', t('title_save', 'Save'), 'submit', ['class' => 'btn btn-success'], 'save'); ?></td>
		</div>

	<?php echo f::form_end(); ?>
</main>
<?php
	require_once('shared/app_footer.inc.php');
