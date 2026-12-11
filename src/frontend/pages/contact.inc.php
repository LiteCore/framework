<?php

	/*!
	 * If you would like to maintain visual changes in a separate file, create the following template file for your HTML:
	 *
	 *   ~/frontend/template/pages/contact.inc.php
	 */

	document::$title[] = t('contact:head_title', 'Contact');
	document::$description = t('contact:meta_description', '');

	breadcrumbs::add(t('title_contact', 'Contact'), document::ilink('contact'));

	if (!empty($_POST['send'])) {

		try {

			if (empty($_POST['firstname'])) {
				throw new Exception(t('error_missing_firstname', 'You must provide a firstname'));
			}

			if (empty($_POST['lastname'])) {
				throw new Exception(t('error_missing_lastname', 'You must provide a lastname'));
			}

			if (empty($_POST['subject'])) {
				throw new Exception(t('error_missing_subject', 'You must provide a subject'));
			}

			if (empty($_POST['email']) || !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
				throw new Exception(t('error_missing_email', 'You must provide a valid email address'));
			}

			if (empty($_POST['message'])) {
				throw new Exception(t('error_missing_message', 'You must provide a message'));
			}

			if (settings::get('captcha_enabled') && !f::captcha_validate('contact_us')) {
				throw new Exception(t('error_invalid_captcha', 'Invalid CAPTCHA given'));
			}

			$message = strtr(t('email_user_feedback', implode("\r\n", [
				'** This is an email message from {sender_name} <{sender_email}> **',
				'',
				'{message}',
			]), [
				'{sender_name}' => $_POST['firstname'] .' '. $_POST['lastname'],
				'{sender_email}' => $_POST['email'],
				'{message}' => $_POST['message'],
			]));

			$email = new ent_email();
			$email->set_sender($_POST['email'], $_POST['firstname'] .' '. $_POST['lastname'])
						->add_recipient(settings::get('site_email'), settings::get('site_name'))
						->set_subject($_POST['subject'])
						->add_body($message);

			$result = $email->send();

			if (!$result) {
				throw new Exception(t('error_sending_email_for_unknown_reason', 'The email could not be sent for an unknown reason'));
			}

			notices::add('success', t('success_your_email_was_sent', 'Your email has successfully been sent'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	$_page = new ent_view('app://frontend/template/pages/contact.inc.php');

	// Place your snippets here
	// ...

	if (is_file($_page->view)) {
		echo $_page->render();
		return;
	} else {
		extract($_page->snippets);
	}

?>
<main id="main" class="container">

	<div class="grid">

		<div class="col-md-8">
			<article id="box-contact-us" class="card">
				<div class="card-body">
					{{notices}}

					<h1><?= t('title_contact', 'Contact') ?></h1>

					<?= f::form_begin('contact_form', 'post') ?>

						<div class="grid">
							<div class="form-group col-md-6">
								<label><?= t('title_firstname', 'First Name') ?></label>
								<?= f::form_input_text('firstname', true, ['required' => '']) ?>
							</div>

							<div class="form-group col-md-6">
								<label><?= t('title_lastname', 'Last Name') ?></label>
								<?= f::form_input_text('lastname', true, ['required' => '']) ?>
							</div>
						</div>

						<div class="form-group">
							<label><?= t('title_email_address', 'Email Address') ?></label>
							<?= f::form_input_email('email', true, ['required' => '']) ?>
						</div>

						<div class="form-group">
							<label><?= t('title_subject', 'Subject') ?></label>
							<?= f::form_input_text('subject', true, ['required' => '']) ?>
						</div>

						<div class="form-group">
							<label><?= t('title_message', 'Message') ?></label>
							<?= f::form_textarea('message', true, ['required' => '', 'style' => 'height: 250px;']) ?>
						</div>

						<?php if (settings::get('captcha_enabled')) { ?>
						<div class="form-group" style="max-width: 250px;">
							<label><?= t('title_captcha', 'CAPTCHA') ?></label>
							<?= f::form_captcha('contact_us') ?>
						</div>
						<?php } ?>

						<p><?= f::form_button('send', t('title_send', 'Send'), 'submit', ['style' => 'font-weight: bold;']) ?></p>

					<?= f::form_end() ?>
				</div>
			</article>
		</div>

		<div class="col-md-4">
			<article class="card">

				<header class="card-header">
					<h2 class="card-title"><?= t('title_contact_details', 'Contact Details') ?></h2>
				</header>

				<div class="card-body">
					<p class="address"><?= f::draw_fonticon('icon-location') ?> <?= nl2br(settings::get('site_postal_address', '')) ?></p>

					<?php if (settings::get('site_phone')) { ?>
					<p class="phone"><?= f::draw_fonticon('icon-phone') ?> <a href="tel:<?= settings::get('site_phone') ?>"><?= settings::get('site_phone') ?></a></p>
					<?php } ?>

					<p class="email"><?= f::draw_fonticon('icon-envelope') ?> <a href="mailto:<?= settings::get('site_email') ?>"><?= settings::get('site_email') ?></a></p>
				</div>

			</article>
		</div>
	</div>

</main>
