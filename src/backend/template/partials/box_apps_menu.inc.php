<nav id="box-apps-menu">
	<ul class="groups">

	<?php foreach ($groups as $group) { ?>
	<li class="group">

			<div class="title">
				<?= $group['name'] ?>
			</div>

			<ul class="apps">

	<?php foreach ($group['apps'] as $app) { ?>
	<li class="app<?= $app['active'] ? ' active' : '' ?>" data-id="<?= $app['id'] ?>" style="--app-color: <?= $app['theme']['color'] ?>;">

					<a href="<?= f::escape_html($app['link']) ?>">
			<span class="app-icon" title="<?= f::escape_html($app['name']) ?>">
				<?= f::draw_fonticon($app['theme']['icon']) ?>
			</span>
			<span class="name"><?= $app['name'] ?></span>
		</a>

		<?php if (!empty($app['menu'])) { ?>
		<ul class="docs">

			<?php foreach ($app['menu'] as $item) { ?>
			<li class="doc<?= $item['active'] ? ' active' : '' ?>" data-id="<?= $item['doc'] ?>">
				<a href="<?= f::escape_html($item['link']) ?>">
								<span class="name"><?= $item['title'] ?></span>
				</a>
			</li>
			<?php } ?>

		</ul>
		<?php } ?>
	</li>
	<?php } ?>

			</ul>
		</li>
	<?php } ?>

	</ul>
</nav>
