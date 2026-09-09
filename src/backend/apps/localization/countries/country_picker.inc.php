<?php

	administrator::require_login();

	document::$layout = 'ajax';

?>
<style>
#modal-country-picker tbody > tr {
	cursor: pointer;
}
</style>

<div id="modal-country-picker" class="modal fade" style="max-width: 640px; display: none;">

	<button class="set-guest btn btn-default float-end" type="button"><?php echo t('text_set_as_guest', 'Set As Guest'); ?></button>

	<h2 style="margin-top: 0;"><?php echo t('title_country', 'Country'); ?></h2>

	<div class="modal-body">
		<label class="form-group">
			<div class="form-label"><?php echo t('title_search', 'Search'); ?></div>
			<?php echo f::form_input_search('query', true, ['placeholder' => f::escape_attr(t('title_search', 'Search'))]); ?>
		</label>

		<div class="form-group results table-responsive">
			<table class="table data-table">
				<thead>
					<tr>
						<th class="main"><?php echo t('title_name', 'Name'); ?></th>
						<th><?php echo t('title_code', 'Code'); ?></th>
					</tr>
				</thead>
				<tbody></tbody>
			</table>
		</div>
	</div>

</div>

<script>
	(function() {
		const modal = document.getElementById('modal-country-picker');
		if (!modal) return;
		const tbody = modal.querySelector('.results tbody');
		const queryInput = modal.querySelector('input[name="query"]');
		const url = '<?php echo document::ilink(__APP__.'/countries.json'); ?>';
		let xhr = null;

		const setNoResults = function() {
			if (tbody) tbody.innerHTML = '<tr><td colspan="4"><em><?php echo f::escape_js(t('text_no_results', 'No results')); ?></em></td></tr>';
		};

		if (queryInput) {
			queryInput.addEventListener('input', function() {
				if (!tbody) return;
				if (this.value === '') {
					tbody.innerHTML = '';
					xhr = null;
					return;
				}
				const controller = (xhr && typeof xhr.abort === 'function') ? xhr : new AbortController();
				xhr = controller;
				fetch(url + '?query=' + encodeURIComponent(this.value), { signal: controller.signal, headers: { 'Accept': 'application/json' } })
					.then(r => r.json())
					.then(json => {
						if (controller.signal.aborted) return;
						tbody.innerHTML = '';
						if (Array.isArray(json) && json.length) {
							const rows = json.filter(Boolean).map(row => (
								'<tr>' +
								'  <td class="name">' + (row.name || '') + '</td>' +
								'  <td class="code">' + (row.code || '') + '</td>' +
								'  <td></td>' +
								'</tr>'
							)).join('');
							tbody.innerHTML = rows;
						}
						if (tbody.innerHTML === '') setNoResults();
					})
					.catch(err => {
						if (err && err.name === 'AbortError') return;
						setNoResults();
					});
			});
		}

		const applyToField = function(field, code, name) {
			const input = field.querySelector('input, select, textarea, button');
			if (input) {
				input.value = code;
				input.dispatchEvent(new Event('change', { bubbles: true }));
			}
			const codeEl = field.querySelector('.code');
			if (codeEl) codeEl.textContent = code;
			const nameEl = field.querySelector('.name');
			if (nameEl) nameEl.textContent = name;
		};

		if (tbody) {
			tbody.addEventListener('click', function(e) {
				const td = e.target.closest('td');
				if (!td) return;
				const row = td.closest('tr');
				if (!row) return;
				const codeEl = row.querySelector('.code');
				const nameEl = row.querySelector('.name');
				const code = codeEl ? codeEl.textContent : '';
				const name = nameEl ? nameEl.textContent : '';
				const current = window.Litebox && window.Litebox.current ? window.Litebox.current() : null;
				const target = current && current.$currentTarget ? current.$currentTarget : null;
				const field = target ? target.closest('.form-input') : null;
				if (field) {
					applyToField(field, code, name);
				}
				if (window.Litebox && window.Litebox.close) window.Litebox.close();
			});
		}

		const setGuest = modal.querySelector('.set-guest');
		if (setGuest) {
			setGuest.addEventListener('click', function() {
				const current = window.Litebox && window.Litebox.current ? window.Litebox.current() : null;
				const target = current && current.$currentTarget ? current.$currentTarget : null;
				const field = target ? target.closest('.form-input') : null;
				if (field) {
					applyToField(field, '0', '(<?php echo f::escape_js(t('title_guest', 'Guest')); ?>)');
				}
				if (window.Litebox && window.Litebox.close) window.Litebox.close();
			});
		}
	})();
</script>
