/* global scstNavigation: false, wp: false */
/* jshint strict: true, undef: true, unused: true, browser: true */
(function () {
	'use strict';
	var scstConfig = scstNavigation;
	var scstEditor = document.querySelector('[data-scst-navigation-editor]');
	var scstDragged = null;

	function scstEach(nodes, callback) {
		Array.prototype.forEach.call(nodes, callback);
	}

	function scstRows(tree) {
		return Array.prototype.slice.call(tree.querySelectorAll(':scope > [data-scst-key]'));
	}

	function scstNotice(message) {
		var status = scstEditor.querySelector('.scst-navigation-status');
		status.textContent = '';
		window.setTimeout(function () { status.textContent = message; }, 0);
	}

	function scstOverride(control) {
		var field = control.closest('[data-scst-field]');
		var select = field ? field.querySelector(':scope > [data-scst-inheritance]') : null;
		if (select) {
			select.value = 'override';
			select.dispatchEvent(new Event('change', {bubbles: true}));
		}
	}

	function scstValue(row, leaf) {
		var input = row.querySelector('[data-scst-leaf="' + leaf + '"]');
		return input ? input.value : '';
	}

	function scstSet(row, leaf, value) {
		var input = row.querySelector('[data-scst-leaf="' + leaf + '"]');
		if (input) {
			scstOverride(input);
			input.value = value;
			input.dispatchEvent(new Event('change', {bubbles: true}));
		}
	}

	function scstPositions(tree) {
		var positions = {};
		scstRows(tree).forEach(function (row) {
			var parent = row.getAttribute('data-scst-parent');
			if (row.getAttribute('data-scst-deleted') === '1') { return; }
			positions[parent] = (positions[parent] || 0) + 10;
			scstSet(row, 'position', positions[parent]);
		});
		scstNotice(scstConfig.moved);
	}

	function scstRefresh(tree) {
		var rows = scstRows(tree);
		rows.forEach(function (row) {
			var parent = row.getAttribute('data-scst-parent');
			row.classList.toggle('scst-navigation-child', parent !== '');
		});
		rows.forEach(function (row) {
			var select = row.querySelector('[data-scst-leaf="parent"]');
			if (!select) { return; }
			rows.forEach(function (candidate) {
				var key = candidate.getAttribute('data-scst-node') || candidate.getAttribute('data-scst-key');
				var existing = Array.prototype.some.call(select.options, function (option) { return option.value === key; });
				var eligible = tree.getAttribute('data-scst-tree') === 'toolbar' || candidate.getAttribute('data-scst-parent') === '';
				if (!existing && eligible && scstValue(candidate, 'kind') !== 'separator') {
					var option = document.createElement('option');
					option.value = key;
					option.textContent = candidate.querySelector('[data-scst-row-label]').textContent;
					select.appendChild(option);
				}
			});
			scstEach(select.options, function (option) {
				option.disabled = option.value === (row.getAttribute('data-scst-node') || row.getAttribute('data-scst-key'));
			});
		});
	}

	function scstNewId() {
		var numbers = new Uint32Array(4);
		window.crypto.getRandomValues(numbers);
		return 'scst_custom_' + Array.prototype.map.call(numbers, function (number) { return number.toString(16); }).join('');
	}

	function scstNewRow(tree, source) {
		var kind = tree.getAttribute('data-scst-tree');
		var template = scstEditor.querySelector('[data-scst-template="' + kind + '"]');
		var id = scstNewId();
		var holder = document.createElement('template');
		holder.innerHTML = template.innerHTML.replace(/__SCST_ID__/g, id);
		var row = holder.content.firstElementChild;
		row.setAttribute('data-scst-persisted', '0');
		tree.appendChild(row);
		scstEach(row.querySelectorAll('[data-scst-inheritance]'), function (select) {
			select.value = 'override';
			select.dispatchEvent(new Event('change', {bubbles: true}));
		});
		if (source) {
			var custom = source.getAttribute('data-scst-group') === 'custom_items' || source.getAttribute('data-scst-group') === 'toolbar.custom';
			if (custom) {
				scstEach(source.querySelectorAll('input[name],select[name],textarea[name]'), function (original) {
					var originalKey = source.getAttribute('data-scst-key');
					var name = original.name.replace('[' + originalKey + ']', '[' + id + ']');
					var matches = Array.prototype.filter.call(row.querySelectorAll('[name]'), function (input) { return input.name === name && input.type === original.type; });
					matches.forEach(function (input) {
						input.value = original.value;
						if (input.type === 'checkbox') { input.checked = original.checked; }
						if (input.multiple) {
							scstEach(input.options, function (option, index) { option.selected = original.options[index].selected; });
						}
					});
				});
			} else {
				scstSet(row, 'source', source.getAttribute('data-scst-key'));
				scstSet(row, 'label', scstValue(source, 'label') || source.querySelector('[data-scst-row-label]').textContent);
				scstSet(row, 'parent', source.getAttribute('data-scst-parent'));
				scstEach(source.querySelectorAll('.scst-navigation-icon [name]'), function (original) {
					var suffix = original.name.split('[' + source.getAttribute('data-scst-key') + ']')[1];
					scstEach(row.querySelectorAll('.scst-navigation-icon [name]'), function (input) {
						if (input.name.endsWith('[' + id + ']' + suffix)) { input.value = original.value; }
					});
				});
			}
			scstSet(row, 'label', (scstValue(row, 'label') || source.querySelector('[data-scst-row-label]').textContent) + ' — ' + scstConfig.duplicate);
		}
		row.querySelector('details').open = true;
		scstRefresh(tree);
		return row;
	}

	function scstDuplicate(source) {
		var tree = source.closest('[data-scst-tree]');
		var originals = scstRows(tree);
		var mapping = {};
		var first = scstNewRow(tree, source);
		mapping[source.getAttribute('data-scst-key')] = first.getAttribute('data-scst-key');
		function scstCopyChildren(parent) {
			originals.forEach(function (row) {
				var key = row.getAttribute('data-scst-key');
				if (row.getAttribute('data-scst-parent') === parent && !mapping[key]) {
					var copy = scstNewRow(tree, row);
					mapping[key] = copy.getAttribute('data-scst-key');
					scstRefresh(tree);
					scstSet(copy, 'parent', mapping[parent]);
					scstCopyChildren(key);
				}
			});
		}
		scstCopyChildren(source.getAttribute('data-scst-key'));
		scstPositions(tree);
		first.querySelector('[data-scst-leaf="label"]').focus();
	}

	function scstDelete(row, deleted) {
		var path = 'global.navigation.' + row.getAttribute('data-scst-group') + '.' + row.getAttribute('data-scst-key');
		var marker = row.querySelector('[data-scst-remove]');
		var details = row.querySelector('details');
		if (deleted && row.getAttribute('data-scst-persisted') !== '1') {
			var tree = row.closest('[data-scst-tree]');
			var add = scstEditor.querySelector('[data-scst-add="' + tree.getAttribute('data-scst-tree') + '"]');
			row.remove();
			if (add) { add.focus(); }
			return;
		}
		if (deleted) {
			marker = document.createElement('input');
			marker.type = 'hidden';
			marker.name = 'scst_remove[' + path + ']';
			marker.value = '1';
			marker.setAttribute('data-scst-remove', '1');
			row.appendChild(marker);
		}
		if (!deleted && marker) { marker.remove(); }
		row.setAttribute('data-scst-deleted', deleted ? '1' : '0');
		details.hidden = deleted;
		details.querySelector('fieldset').disabled = deleted;
		row.querySelector('.scst-navigation-deleted').hidden = !deleted;
		details.querySelector('[name]').dispatchEvent(new Event('change', {bubbles: true}));
		if (deleted) { row.querySelector('[data-scst-undo]').focus(); }
	}

	function scstMedia(button) {
		var container = button.closest('.scst-navigation-icon');
		var frame = wp.media({multiple: false, library: {type: ['image/png', 'image/jpeg', 'image/gif', 'image/webp']}});
		frame.on('select', function () {
			var attachment = frame.state().get('selection').first().toJSON();
			var values = {id: attachment.id, url: attachment.url, mime: attachment.mime, file: attachment.filename};
			Object.keys(values).forEach(function (key) { container.querySelector('[data-scst-media="' + key + '"]').value = values[key]; });
			container.querySelector('[data-scst-icon-type]').value = 'media';
			container.querySelector('[data-scst-icon-type]').dispatchEvent(new Event('change', {bubbles: true}));
		});
		frame.open();
	}

	if (scstEditor && scstEditor.getAttribute('data-scst-readonly') === '1') {
		scstEach(scstEditor.querySelectorAll('input,select,button'), function (input) { input.disabled = true; });
	}
	if (scstEditor && scstEditor.getAttribute('data-scst-readonly') !== '1' && scstEditor.getAttribute('data-scst-initialized') !== '1') {
		scstEditor.setAttribute('data-scst-initialized', '1');
		scstEditor.addEventListener('change', function (event) {
			var input = event.target;
			var row = input.closest('[data-scst-key]');
			if (input.hasAttribute('data-scst-inheritance')) {
				var field = input.closest('[data-scst-field]');
				field.querySelector(':scope > .scst-navigation-value').disabled = input.value === 'inherit';
				field.querySelector(':scope > [data-scst-inherit-marker]').disabled = input.value !== 'inherit';
				field.querySelector(':scope > [data-scst-inherit-marker]').dispatchEvent(new Event('input', {bubbles: true}));
			}
			if (row && input.getAttribute('data-scst-leaf') === 'parent') {
				row.setAttribute('data-scst-parent', input.value === 'inherit' ? row.getAttribute('data-scst-original-parent') : input.value);
				scstRefresh(row.closest('[data-scst-tree]'));
			}
			if (row && input.getAttribute('data-scst-leaf') === 'label' && input.value !== '') {
				row.querySelector('[data-scst-row-label]').textContent = input.value;
			}
		});
		scstEditor.addEventListener('click', function (event) {
			var button = event.target.closest('button');
			if (!button || button.disabled) { return; }
			var row = button.closest('[data-scst-key]');
			var tree = row ? row.closest('[data-scst-tree]') : null;
			if (button.hasAttribute('data-scst-add')) {
				tree = scstEditor.querySelector('[data-scst-tree="' + button.getAttribute('data-scst-add') + '"]');
				row = scstNewRow(tree, null);
				scstPositions(tree);
				row.querySelector('[data-scst-leaf="label"]').focus();
			}
			if (button.hasAttribute('data-scst-duplicate')) { scstDuplicate(row); }
			if (button.hasAttribute('data-scst-delete')) { scstDelete(row, true); }
			if (button.hasAttribute('data-scst-undo')) { scstDelete(row, false); }
			if (button.hasAttribute('data-scst-move')) {
				var rows = scstRows(tree).filter(function (candidate) { return candidate.getAttribute('data-scst-parent') === row.getAttribute('data-scst-parent') && candidate.getAttribute('data-scst-deleted') !== '1'; });
				var index = rows.indexOf(row);
				var up = button.getAttribute('data-scst-move') === 'up';
				var target = rows[index + (up ? -1 : 1)];
				if (target) { tree.insertBefore(row, up ? target : target.nextSibling); scstPositions(tree); button.focus(); }
			}
			if (button.hasAttribute('data-scst-reset-order')) {
				tree = scstEditor.querySelector('[data-scst-tree="sidebar"]');
				scstRows(tree).forEach(function (item) {
					if (item.getAttribute('data-scst-group') === 'menu') {
						scstSet(item, 'position', item.getAttribute('data-scst-original-position'));
						scstSet(item, 'parent', 'inherit');
					}
				});
				scstRows(tree).sort(function (first, second) { return Number(scstValue(first, 'position')) - Number(scstValue(second, 'position')); }).forEach(function (item) { tree.appendChild(item); });
				scstNotice(scstConfig.moved);
			}
			if (button.hasAttribute('data-scst-media-choose')) { scstMedia(button); }
			if (button.hasAttribute('data-scst-media-clear')) {
				var icon = button.closest('.scst-navigation-icon');
				icon.querySelector('[data-scst-icon-type]').value = 'dashicon';
				icon.querySelector('[data-scst-icon-name]').value = '';
				scstEach(icon.querySelectorAll('[data-scst-media]'), function (input) { input.value = input.getAttribute('data-scst-media') === 'id' ? '0' : ''; });
				icon.querySelector('[data-scst-icon-name]').dispatchEvent(new Event('change', {bubbles: true}));
			}
		});
		scstEditor.addEventListener('dragstart', function (event) {
			var row = event.target.closest('[data-scst-key]');
			if (!row || row.draggable === false || event.target.closest('input,select,textarea,button')) { event.preventDefault(); return; }
			scstDragged = row;
			event.dataTransfer.effectAllowed = 'move';
			event.dataTransfer.setData('text/plain', row.getAttribute('data-scst-key'));
		});
		scstEditor.addEventListener('dragover', function (event) {
			var row = event.target.closest('[data-scst-key]');
			if (scstDragged && row && row.closest('[data-scst-tree]') === scstDragged.closest('[data-scst-tree]') && row.getAttribute('data-scst-parent') === scstDragged.getAttribute('data-scst-parent')) { event.preventDefault(); }
		});
		scstEditor.addEventListener('drop', function (event) {
			var row = event.target.closest('[data-scst-key]');
			if (scstDragged && row && row !== scstDragged && row.closest('[data-scst-tree]') === scstDragged.closest('[data-scst-tree]')) {
				event.preventDefault();
				var tree = row.closest('[data-scst-tree]');
				tree.insertBefore(scstDragged, row);
				scstPositions(tree);
			}
			scstDragged = null;
		});
		scstEditor.addEventListener('dragend', function () { scstDragged = null; });
		scstEach(scstEditor.querySelectorAll('[data-scst-tree]'), scstRefresh);
	}

	scstEach(document.querySelectorAll('#adminmenu a[href]'), function (anchor) {
		var href = anchor.getAttribute('href');
		Object.keys(scstConfig.links).forEach(function (id) {
			var link = scstConfig.links[id];
			var destination = link.destination;
			if (href === destination || href.endsWith('/' + destination) || href.endsWith('page=' + encodeURIComponent(destination))) {
				if (link.separator) {
					anchor.parentNode.setAttribute('role', 'separator');
					anchor.remove();
					return;
				}
				anchor.target = link.target;
				if (anchor.target === '_blank') { anchor.rel = 'noopener noreferrer'; }
			}
		});
	});

	if (scstConfig.search && !document.getElementById('scst-navigation-search')) {
		var menu = document.getElementById('adminmenu');
		if (menu) {
			var container = document.createElement('li');
			var label = document.createElement('label');
			var search = document.createElement('input');
			var status = document.createElement('span');
			var entries = Array.prototype.map.call(menu.children, function (row) {
				return {row: row, hidden: row.hidden, children: Array.prototype.map.call(row.querySelectorAll('.wp-submenu li'), function (child) { return {row: child, hidden: child.hidden}; })};
			});
			container.className = 'scst-navigation-menu-search';
			label.htmlFor = 'scst-navigation-search';
			label.className = 'screen-reader-text';
			label.textContent = scstConfig.searchLabel;
			search.id = 'scst-navigation-search';
			search.type = 'search';
			search.placeholder = scstConfig.searchLabel;
			status.setAttribute('role', 'status');
			status.setAttribute('aria-live', 'polite');
			status.className = 'screen-reader-text';
			container.appendChild(label);
			container.appendChild(search);
			container.appendChild(status);
			menu.insertBefore(container, menu.firstChild);
			search.addEventListener('input', function () {
				var query = search.value.toLocaleLowerCase().trim();
				var matches = 0;
				entries.forEach(function (entry) {
					var name = entry.row.querySelector('.wp-menu-name');
					var ownMatch = name && name.textContent.toLocaleLowerCase().indexOf(query) !== -1;
					var childMatch = false;
					entry.children.forEach(function (child) {
						var match = child.row.textContent.toLocaleLowerCase().indexOf(query) !== -1;
						child.row.hidden = query === '' ? child.hidden : (!ownMatch && !match);
						childMatch = childMatch || match;
					});
					entry.row.hidden = query === '' ? entry.hidden : (!ownMatch && !childMatch);
					entry.row.classList.toggle('scst-navigation-search-match', query !== '' && childMatch);
					if (!entry.row.hidden) { matches += 1; }
				});
				status.textContent = matches === 0 ? scstConfig.noResults : '';
			});
		}
	}
}());
