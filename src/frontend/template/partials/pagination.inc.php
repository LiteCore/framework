<nav class="pagination">
	<?php foreach ($items as $item) { ?>
		<?php if ($item['disabled']) { ?>
		<span class="pagination-item disabled" data-page="<?= $item['page'] ?>">
			<?= $item['title'] ?>
		</span>
		<?php } else { ?>
		<a class="pagination-item<?= ($item['active']) ? ' active' : '' ?>" data-page="<?= $item['page'] ?>" href="<?= f::escape_html($item['link']) ?>">
			<?= $item['title'] ?>
		</a>
		<?php } ?>
	<?php } ?>
</nav>
