<?php

	if (empty($_GET['page']) || !is_numeric($_GET['page']) || $_GET['page'] < 1) {
		$_GET['page'] = 1;
	}

	if (empty($_GET['parent_id']) || !is_numeric($_GET['parent_id'])) {
		$_GET['parent_id'] = 0;
	}

	if (empty($_GET['expanded'])) {
		$_GET['expanded'] = [];
	}

	document::$title[] = t('title_pages', 'Pages');

	breadcrumbs::add(t('title_pages', 'Pages'));

	if (isset($_POST['enable']) || isset($_POST['disable'])) {

		try {

			if (empty($_POST['pages'])) {
				throw new Exception(t('error_must_select_pages', 'You must select pages'));
			}

			foreach ($_POST['pages'] as $page_id) {
				$page = new ent_page($page_id);
				$page->data['status'] = !empty($_POST['enable']) ? 1 : 0;
				$page->save();
			}

			notices::add('success', t('success_changes_saved', 'Changes saved'));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['move'])) {

		try {
			if (empty($_POST['pages']) && empty($_POST['pages'])) {
				throw new Exception(t('error_must_select_pages', 'You must select pages'));
			}

			if (isset($_POST['page_id']) && $_POST['page_id'] == '') {
				throw new Exception(t('error_must_select_destination', 'You must select a destination'));
			}

			if (isset($_POST['page_id']) && isset($_POST['pages']) && in_array($_POST['page_id'], $_POST['pages'])) {
				throw new Exception(t('error_cant_move_page_to_itself', 'You can\'t move a page to itself'));
			}

			if (!empty($_POST['pages'])) {
				foreach ($_POST['pages'] as $page_id) {
					$page = new ent_page($page_id);
					$page->data['parent_id'] = $_POST['page_id'];
					$page->save();
				}
				notices::add('success', strtr(t('success_moved_d_pages', 'Moved {count} pages'), ['{count}' => count($_POST['pages'])]));
			}

			redirect(document::ilink(null, ['page_id' => $_POST['page_id']]));
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}

	if (isset($_POST['delete'])) {

		try {

			if (empty($_POST['pages'])) {
				throw new Exception(t('error_must_select_pages', 'You must select pages'));
			}

			foreach ($_POST['pages'] as $page_id) {
				$page = new ent_page($page_id);
				$page->delete();
			}

			notices::add('success', strtr(t('success_deleted_d_pages', 'Deleted {count} pages'), ['{count}' => count($_POST['pages'])]));
			reload();
			exit;

		} catch (Exception $e) {
			notices::add('errors', $e->getMessage());
		}
	}
?>
<style>
table tbody .toggle {
	width: 30px;
	display: inline-block;
}
</style>


<div class="card">
	<div class="card-header">
		<div class="card-title">
			<?php echo $app_icon; ?> <?php echo t('title_pages', 'Pages'); ?>
		</div>
	</div>

	<div class="card-action">
		<?php echo f::form_button_link(document::ilink(__APP__.'/edit_page'), t('title_create_new_page', 'Create New Page'), [], 'add'); ?>
	</div>

	<?php echo f::form_begin('search_form', 'get'); ?>
		<div class="card-filter">
			<div class="expandable"><?php echo f::form_input_search('query', true, ['placeholder' => t('text_search_phrase_or_keyword', 'Search phrase or keyword')]); ?></div>
			<?php echo f::form_button('filter', t('title_search', 'Search'), 'submit'); ?>
		</div>
	<?php echo f::form_end(); ?>

	<?php echo f::form_begin('pages_form', 'post'); ?>

		<table class="table data-table">
			<thead>
				<tr>
					<th><?php echo f::draw_fonticon('icon-square-check', 'data-toggle="checkbox-toggle"'); ?></th>
					<th></th>
					<th><?php echo t('title_id', 'ID'); ?></th>
					<th class="main" style="padding-inline-start: 30px;"><?php echo t('title_title', 'Title'); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
<?php
	if (!empty($_GET['query'])) {
		$sql_where_query = [
			"p.id = '". database::input($_GET['query']) ."'",
			"title like '%". database::input($_GET['query']) ."%'",
			"content like '%". database::input($_GET['query']) ."%'",
		];

		$pages = database::query(
			"select p.*,
				json_value(p.title, '$.\"". language::$selected['code'] ."\"') as title,
				p2.num_subpages
			from ". DB_PREFIX ."pages p
			left join (
				select parent_id as id, count(id) as num_subpages
				from ". DB_PREFIX ."pages
			) p2 on (p2.id = p.id)
			where p.id
			". (empty($_GET['query']) ? "and parent_id = 0" : "") ."
			". (!empty($sql_where_query) ? "and (". implode(" or ", $sql_where_query) .")" : "") ."
			order by p.priority, title;"
		)->fetch_page(null, null, $_GET['page'], null, $num_rows, $num_pages);

		foreach ($pages as $page) {
?>
				<tr class="<?php echo empty($page['status']) ? 'semi-transparent' : ''; ?>">
					<td><?php echo f::form_checkbox('pages[]', $page['id']); ?></td>
					<td><?php echo f::draw_fonticon($page['status'] ? 'on' : 'off'); ?></td>
					<td><?php echo $page['id']; ?></td>
					<td><?php echo f::draw_fonticon('icon-file-o'); ?> <a class="link" href="<?php echo document::href_ilink(__APP__.'/edit_page', ['page_id' => $page['id']]); ?>"><?php echo $page['title']; ?></a></td>
					<td class="text-end"><a class="btn btn-default btn-sm" href="<?php echo document::href_ilink(__APP__.'/edit_page', ['page_id' => $page['id']]); ?>" title="<?php echo t('title_edit', 'Edit'); ?>"><?php echo f::draw_fonticon('edit'); ?></a></td>
				</tr>
<?php
		}

	} else {

		$iterator = function($parent_id, $depth=0) use (&$iterator) {

			$pages_query = database::query(
				"select p.*,
					json_value(p.title, '$.\"". language::$selected['code'] ."\"') as title,
					p2.num_subpages
				from ". DB_PREFIX ."pages p
				left join (
					select parent_id as id, count(id) as num_subpages
					from ". DB_PREFIX ."pages
				) p2 on (p2.id = p.id)
				where p.parent_id = ". (int)$parent_id ."
				order by p.priority, title;"
			);

			if (empty($parent_id)) {
				if ($_GET['page'] > 1) database::seek($pages_query, settings::get('data_table_rows_per_page') * ($_GET['page'] - 1));
				$num_rows = database::num_rows($pages_query);
			}

			$page_items = 0;
			while ($page = database::fetch($pages_query)) {

				if ($page['num_subpages']) {
					if (!in_array($page['id'], $_GET['expanded'])) {
						$expanded = array_merge($_GET['expanded'], [$page['id']]);
						$icon = '<a class="toggle" href="'. document::href_ilink(null, ['expanded' => $expanded], true) .'">'. f::draw_fonticon('icon-plus-square-o') . '</a>';

					} else {
						$expanded = array_diff($_GET['expanded'], [$page['id']]);
						$icon = '<a class="toggle" href="'. document::href_ilink(null, ['expanded' => $expanded], true) .'">'. f::draw_fonticon('icon-minus-square-o') .'</a>';
					}

				} else {
					$icon = '<span class="toggle"></span>';
				}
?>
				<tr class="<?php echo empty($page['status']) ? 'semi-transparent' : ''; ?>">
					<td><?php echo f::form_checkbox('pages[]', $page['id']); ?></td>
					<td><?php echo f::draw_fonticon($page['status'] ? 'on' : 'off'); ?></td>
					<td><?php echo $page['id']; ?></td>
					<td style="padding-inline-start: <?php echo $depth * 30; ?>px">
						<?php echo $icon; ?>
						<a class="link" href="<?php echo document::href_ilink(__APP__.'/edit_page', ['page_id' => $page['id']]); ?>"><?php echo $page['title']; ?></a>
					</td>
					<td class="text-end"><a class="btn btn-default btn-sm" href="<?php echo document::href_ilink(__APP__.'/edit_page', ['page_id' => $page['id']]); ?>" title="<?php echo t('title_edit', 'Edit'); ?>"><?php echo f::draw_fonticon('edit'); ?></a></td>
				</tr>
<?php
				if (in_array($page['id'], $_GET['expanded'])) {
					$iterator($page['id'], $depth + 1);
				}

				if (empty($parent_id)) {
					if (++$page_items == settings::get('data_table_rows_per_page')) break;
				}
			}
		};

		$num_rows = database::query("select id from ". DB_PREFIX ."pages;")->num_rows;
		$num_root_rows = database::query("select id from ". DB_PREFIX ."pages where parent_id = 0;")->num_rows;
		$num_pages = $num_root_rows / settings::get('data_table_rows_per_page');
		$iterator(0, 0);
	}
?>
			</tbody>

			<tfoot>
				<tr>
					<td colspan="5"><?php echo t('title_pages', 'Pages'); ?>: <?php echo language::number_format($num_rows); ?></td>
				</tr>
			</tfoot>
		</table>

		<div class="card-body">
			<fieldset id="actions">
				<legend><?php echo t('text_with_selected', 'With selected'); ?>:</legend>

				<ul class="flex flex-columns">
					<li>
						<div class="btn-group">
							<?php echo f::form_button('enable', t('title_enable', 'Enable'), 'submit', [], 'on'); ?>
							<?php echo f::form_button('disable', t('title_disable', 'Disable'), 'submit', [], 'off'); ?>
						</div>
					</li>
					<li>
						<?php echo f::form_select_page('page_id', true); ?>
					</li>
					<li>
						<?php echo f::form_button('move', t('title_move', 'Move'), 'submit', ['onclick' => 'if (!confirm(\'' . str_replace("'", "\\\'", t('text_are_you_sure', 'Are you sure?')) . '\')) return false;']); ?>
					</li>
					<li>
						<?php echo f::form_button('delete', t('title_delete', 'Delete'), 'submit', ['formnovalidate' => '', 'class' => 'btn btn-danger', 'onclick' => 'if (!confirm(\'' . str_replace("'", "\\\'", t('text_are_you_sure', 'Are you sure?')) . '\')) return false;']); ?>
					</li>
				</ul>
			</fieldset>
		</div>

	<?php echo f::form_end(); ?>


	<?php if ($num_pages > 1) { ?>
	<div class="card-footer">
		<?php echo f::draw_pagination($num_pages); ?>
	</div>
	<?php } ?>
</div>

<script>
	(function() {
		const queryInput = document.querySelector('input[name="query"]');
		if (queryInput) {
			queryInput.addEventListener('keydown', function(e) {
				if (e.key === 'Enter') {
					e.preventDefault();
					const form = this.closest('form');
					if (form) form.submit();
				}
			});
		}

		const searchForm = document.querySelector('form[name="search_form"]');
		if (searchForm) {
			searchForm.querySelectorAll('select').forEach(sel => {
				sel.addEventListener('change', function() {
					searchForm.submit();
				});
			});
		}

		const table = document.querySelector('.data-table');
		const actions = document.getElementById('actions');
		if (table && actions) {
			const update = function() {
				const anyChecked = !!table.querySelector('input[type="checkbox"]:checked');
				if (anyChecked) {
					actions.removeAttribute('disabled');
				} else {
					actions.setAttribute('disabled', '');
				}
			};
			table.querySelectorAll('input[type="checkbox"]').forEach(cb => {
				cb.addEventListener('change', update);
			});
			update();
		}
	})();
</script>
