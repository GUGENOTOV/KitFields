/**
 * KitFields — admin app: field group builder, rules builder, tools.
 */
(function ($) {
	'use strict';

	var adminData = window.KitFieldsAdminData || {};

	function own(obj, key) {
		return Object.prototype.hasOwnProperty.call(obj, key);
	}

	function deepClone(obj) {
		return JSON.parse(JSON.stringify(obj));
	}

	/* =====================================================================
	 * Field group builder
	 * ================================================================== */

	function initBuilder() {
		var $form = $('#kit-group-form');
		if (!$form.length || !window.kitfieldsGroupData) {
			return;
		}

		var types = adminData.fieldTypes || {};
		var params = adminData.locationParams || {};
		var lists = adminData.lists || {};
		var state = deepClone(window.kitfieldsGroupData);
		state.fields = $.isArray(state.fields) ? state.fields : [];
		state.location = $.isArray(state.location) ? state.location : [];
		state.exclude = $.isArray(state.exclude) ? state.exclude : [];
		state.active = !!state.active;

		var selectedKey = null;
		var autoNames = {};
		var dirty = false;
		var modalParentKey = null;
		var termsOptions = null;
		var termsLoading = false;

		/* -------------------------------------------------------------
		 * Helpers
		 * ---------------------------------------------------------- */

		function markDirty() {
			dirty = true;
		}

		function isLayout(type) {
			return type === 'tab' || type === 'message';
		}

		function hasSubfields(type) {
			return !!(types[type] && types[type].supports_subfields);
		}

		function typeLabel(type) {
			return types[type] && types[type].label ? types[type].label : type;
		}

		function typeIcon(type) {
			return types[type] && types[type].icon ? types[type].icon : 'dashicons-admin-generic';
		}

		function findField(key, fields, parent) {
			var list = fields || state.fields;
			parent = parent || null;
			for (var i = 0; i < list.length; i++) {
				var f = list[i];
				if (f.key === key) {
					return { field: f, list: list, index: i, parent: parent };
				}
				if ($.isArray(f.sub_fields) && f.sub_fields.length) {
					var found = findField(key, f.sub_fields, f);
					if (found) {
						return found;
					}
				}
			}
			return null;
		}

		function collectKeys(fields, set) {
			for (var i = 0; i < fields.length; i++) {
				var f = fields[i];
				if (f.key) {
					set[f.key] = true;
				}
				if ($.isArray(f.sub_fields)) {
					collectKeys(f.sub_fields, set);
				}
			}
		}

		function allKeys() {
			var set = {};
			collectKeys(state.fields, set);
			return set;
		}

		function genFieldKey() {
			var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
			var used = allKeys();
			var key;
			do {
				key = 'field_';
				for (var i = 0; i < 13; i++) {
					key += chars.charAt(Math.floor(Math.random() * chars.length));
				}
			} while (used[key]);
			return key;
		}

		var TRANSLIT = {
			'а': 'a', 'б': 'b', 'в': 'v', 'г': 'g', 'д': 'd', 'е': 'e', 'ё': 'e', 'ж': 'zh',
			'з': 'z', 'и': 'i', 'й': 'y', 'к': 'k', 'л': 'l', 'м': 'm', 'н': 'n', 'о': 'o',
			'п': 'p', 'р': 'r', 'с': 's', 'т': 't', 'у': 'u', 'ф': 'f', 'х': 'h', 'ц': 'c',
			'ч': 'ch', 'ш': 'sh', 'щ': 'shch', 'ъ': '', 'ы': 'y', 'ь': '', 'э': 'e', 'ю': 'yu', 'я': 'ya'
		};

		function translit(str) {
			var out = '';
			var s = String(str === null || str === undefined ? '' : str).toLowerCase();
			for (var i = 0; i < s.length; i++) {
				var ch = s.charAt(i);
				out += own(TRANSLIT, ch) ? TRANSLIT[ch] : ch;
			}
			return out;
		}

		function sanitizeName(value, loose) {
			var s = translit(value);
			s = s.replace(/[\s\-]+/g, '_').replace(/[^a-z0-9_]/g, '');
			if (!loose) {
				s = s.replace(/^_+/, '').replace(/_+$/, '');
				if (/^[0-9]/.test(s)) {
					s = 'f_' + s;
				}
				s = s.slice(0, 64);
			}
			return s;
		}

		function createField(type) {
			var def = types[type] || {};
			var field = {
				key: genFieldKey(),
				name: '',
				label: def.label || type,
				type: type,
				instructions: '',
				required: false,
				wrapper_width: 100
			};
			var defaults = def.defaults || {};
			for (var k in defaults) {
				if (own(defaults, k)) {
					field[k] = defaults[k];
				}
			}
			if (def.supports_subfields) {
				field.sub_fields = [];
			}
			field.conditional_logic = [];
			return field;
		}

		function hasDescendantKey(field, key) {
			if (!$.isArray(field.sub_fields)) {
				return false;
			}
			for (var i = 0; i < field.sub_fields.length; i++) {
				var sub = field.sub_fields[i];
				if (sub.key === key || hasDescendantKey(sub, key)) {
					return true;
				}
			}
			return false;
		}

		function countTopValues() {
			var count = 0;
			for (var i = 0; i < state.fields.length; i++) {
				if (!isLayout(state.fields[i].type)) {
					count++;
				}
			}
			return count;
		}

		/* -------------------------------------------------------------
		 * Fields tree
		 * ---------------------------------------------------------- */

		function makeActionButton(action, title, icon, disabled) {
			var $btn = $('<button type="button" class="kit-field-action" />')
				.attr({ 'data-action': action, title: title, 'aria-label': title })
				.append($('<span class="dashicons" />').addClass(icon));
			if (disabled) {
				$btn.prop('disabled', true);
			}
			return $btn;
		}

		function buildFieldList(fields, depth) {
			var $list = $('<div class="kit-tree-list" />').attr('data-depth', depth);

			for (var i = 0; i < fields.length; i++) {
				(function (index) {
					var field = fields[index];
					var label = (field.label && String(field.label).trim() !== '') ? String(field.label) : 'Untitled';
					var layout = isLayout(field.type);

					var $item = $('<div class="kit-field-item" />')
						.attr('data-key', field.key)
						.toggleClass('is-selected', field.key === selectedKey)
						.toggleClass('is-container', hasSubfields(field.type))
						.toggleClass('is-layout', layout);

					var $main = $('<div class="kit-field-item__main" role="button" tabindex="0" />');
					$main.append($('<span class="kit-field-item__icon dashicons" />').addClass(typeIcon(field.type)));

					var $text = $('<span class="kit-field-item__text" />');
					$text.append($('<span class="kit-field-item__label" />').text(label));
					if (field.required && !layout) {
						$text.append($('<span class="kit-field-item__req" title="Required">*</span>'));
					}
					var nameText = layout ? typeLabel(field.type) : (field.name ? String(field.name) : 'name not set');
					$text.append($('<span class="kit-field-item__name" />').text(nameText).toggleClass('is-empty', !layout && !field.name));
					$main.append($text).append($('<span class="kit-field-item__type" />').text(typeLabel(field.type)));

					var $actions = $('<span class="kit-field-item__actions" />');
					$actions.append(makeActionButton('up', 'Move up', 'dashicons-arrow-up-alt2', index === 0));
					$actions.append(makeActionButton('down', 'Move down', 'dashicons-arrow-down-alt2', index === fields.length - 1));
					$actions.append(makeActionButton('remove', 'Delete field', 'dashicons-trash', false));

					$item.append($main).append($actions);

					if (hasSubfields(field.type)) {
						var $subs = $('<div class="kit-subfields" />');
						var subFields = $.isArray(field.sub_fields) ? field.sub_fields : [];
						if (subFields.length) {
							$subs.append(buildFieldList(subFields, depth + 1));
						} else {
							$subs.append($('<div class="kit-subfields-empty" />').text('No subfields yet'));
						}
						$subs.append(
							$('<button type="button" class="kit-add-subfield" />')
								.attr('data-parent', field.key)
								.append($('<span class="dashicons dashicons-plus-alt2" />'))
								.append(document.createTextNode(' Subfield'))
						);
						$item.append($subs);
					}

					$list.append($item);
				})(i);
			}

			return $list;
		}

		function renderTree() {
			var $tree = $('#kit-fields-tree').empty();
			if (!state.fields.length) {
				$tree.append(
					$('<div class="kit-tree-empty" />')
						.append($('<span class="dashicons dashicons-screenoptions" />'))
						.append($('<p />').text('No fields yet. Click “Add field” and choose a type: text, image, gallery, repeater, and more.'))
				);
			} else {
				$tree.append(buildFieldList(state.fields, 0));
			}
			$tree.append(
				$('<button type="button" class="button kit-add-field-inline" />')
					.append($('<span class="dashicons dashicons-plus-alt2" />'))
					.append(document.createTextNode(' Add field'))
			);
			$('#kit-top-fields-count').text(countTopValues());
		}

		function findTreeItem(key) {
			return $('#kit-fields-tree .kit-field-item').filter(function () {
				return $(this).attr('data-key') === key;
			}).first();
		}

		function updateTreeItem(field) {
			var $item = findTreeItem(field.key);
			if (!$item.length) {
				return;
			}
			var layout = isLayout(field.type);
			var $main = $item.children('.kit-field-item__main');
			var $text = $main.children('.kit-field-item__text');
			$text.children('.kit-field-item__label').text((field.label && String(field.label).trim() !== '') ? field.label : 'Untitled');
			$text.children('.kit-field-item__req').remove();
			if (field.required && !layout) {
				$text.children('.kit-field-item__label').after($('<span class="kit-field-item__req" title="Required">*</span>'));
			}
			var nameText = layout ? typeLabel(field.type) : (field.name ? String(field.name) : 'name not set');
			$text.children('.kit-field-item__name').text(nameText).toggleClass('is-empty', !layout && !field.name);
			$('#kit-field-inspector .kit-insp-head__title').text((field.label && String(field.label).trim() !== '') ? field.label : 'Untitled');
		}

		/* -------------------------------------------------------------
		 * Type modal
		 * ---------------------------------------------------------- */

		var $modal = $('<div class="kit-modal" id="kit-type-modal" hidden="hidden" />');
		var $modalDialog = $('<div class="kit-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="kit-type-modal-title" />');
		var $modalGrid = $('<div class="kit-type-grid" />');
		$modalDialog.append(
			$('<div class="kit-modal__head" />')
				.append($('<h2 id="kit-type-modal-title" />').text('Select field type'))
				.append($('<button type="button" class="kit-modal__close" aria-label="Close">&times;</button>'))
		).append($modalGrid);
		$modal.append($('<div class="kit-modal__backdrop" />')).append($modalDialog);
		$modal.appendTo(document.body);

		function openTypeModal(parentKey) {
			modalParentKey = parentKey || null;
			$modalGrid.empty();
			for (var type in types) {
				if (!own(types, type)) {
					continue;
				}
				if (parentKey && (type === 'tab' || type === 'message')) {
					continue;
				}
				var def = types[type];
				var $card = $('<button type="button" class="kit-type-card" />').attr('data-type', type);
				$card.append($('<span class="kit-type-card__icon dashicons" />').addClass(def.icon || 'dashicons-admin-generic'));
				$card.append($('<span class="kit-type-card__label" />').text(def.label || type));
				$card.append($('<span class="kit-type-card__desc" />').text(def.description || ''));
				$modalGrid.append($card);
			}
			$modal.removeAttr('hidden');
			$('body').addClass('kit-modal-open');
			$modalGrid.find('.kit-type-card').first().trigger('focus');
		}

		function closeModal() {
			$modal.attr('hidden', 'hidden');
			$('body').removeClass('kit-modal-open');
			modalParentKey = null;
		}

		$modalGrid.on('click', '.kit-type-card', function () {
			addFieldFromModal($(this).attr('data-type'));
		});
		$modal.on('click', '.kit-modal__close, .kit-modal__backdrop', function (e) {
			e.preventDefault();
			closeModal();
		});
		$(document).on('keydown.kitBuilderModal', function (e) {
			if ((e.key === 'Escape' || e.keyCode === 27) && !$modal.attr('hidden')) {
				closeModal();
			}
		});

		function addFieldFromModal(type) {
			if (!types[type]) {
				return;
			}
			var field = createField(type);
			if (modalParentKey) {
				var parentCtx = findField(modalParentKey);
				if (parentCtx && hasSubfields(parentCtx.field.type)) {
					if (!$.isArray(parentCtx.field.sub_fields)) {
						parentCtx.field.sub_fields = [];
					}
					parentCtx.field.sub_fields.push(field);
				} else {
					state.fields.push(field);
				}
			} else {
				state.fields.push(field);
			}
			selectedKey = field.key;
			closeModal();
			markDirty();
			renderTree();
			renderInspector();
			var $label = $('#kit-field-inspector [data-prop="label"]');
			if ($label.length) {
				$label.trigger('focus').trigger('select');
			}
		}

		/* -------------------------------------------------------------
		 * Tree actions
		 * ---------------------------------------------------------- */

		function selectField(key) {
			if (!findField(key)) {
				return;
			}
			selectedKey = key;
			renderTree();
			renderInspector();
		}

		function handleTreeAction(action, key) {
			var ctx = findField(key);
			if (!ctx) {
				return;
			}
			if (action === 'up' && ctx.index > 0) {
				var prev = ctx.list[ctx.index - 1];
				ctx.list[ctx.index - 1] = ctx.list[ctx.index];
				ctx.list[ctx.index] = prev;
				markDirty();
				renderTree();
			} else if (action === 'down' && ctx.index < ctx.list.length - 1) {
				var next = ctx.list[ctx.index + 1];
				ctx.list[ctx.index + 1] = ctx.list[ctx.index];
				ctx.list[ctx.index] = next;
				markDirty();
				renderTree();
			} else if (action === 'remove') {
				var name = ctx.field.label || ctx.field.name || 'untitled';
				var message = 'Delete field “' + name + '»?';
				if (hasSubfields(ctx.field.type)) {
					message += ' All nested subfields will also be deleted.';
				}
				if (!window.confirm(message)) {
					return;
				}
				if (selectedKey && (selectedKey === key || hasDescendantKey(ctx.field, selectedKey))) {
					selectedKey = null;
				}
				ctx.list.splice(ctx.index, 1);
				markDirty();
				renderTree();
				renderInspector();
			}
		}

		$('#kit-fields-tree')
			.on('click', '.kit-field-item__main', function () {
				selectField($(this).closest('.kit-field-item').attr('data-key'));
			})
			.on('keydown', '.kit-field-item__main', function (e) {
				if (e.key === 'Enter' || e.key === ' ' || e.keyCode === 13 || e.keyCode === 32) {
					e.preventDefault();
					selectField($(this).closest('.kit-field-item').attr('data-key'));
				}
			})
			.on('click', '.kit-field-action', function (e) {
				e.preventDefault();
				e.stopPropagation();
				handleTreeAction($(this).attr('data-action'), $(this).closest('.kit-field-item').attr('data-key'));
			})
			.on('click', '.kit-add-subfield', function (e) {
				e.preventDefault();
				e.stopPropagation();
				openTypeModal($(this).attr('data-parent'));
			})
			.on('click', '.kit-add-field-inline', function (e) {
				e.preventDefault();
				openTypeModal(null);
			});

		$('#kit-add-field-btn').on('click', function (e) {
			e.preventDefault();
			openTypeModal(null);
		});

		/* -------------------------------------------------------------
		 * Inspector
		 * ---------------------------------------------------------- */

		function makeRow(labelText, $control, help, forId) {
			var $row = $('<div class="kit-insp-row" />');
			var $label = $('<label class="kit-insp-label" />').text(labelText);
			if (forId) {
				$label.attr('for', forId);
			}
			var $wrap = $('<div class="kit-insp-control" />').append($control);
			if (help) {
				$wrap.append($('<p class="description" />').text(help));
			}
			$row.append($label).append($wrap);
			return $row;
		}

		function isTruthySetting(val) {
			return val === true || val === 1 || val === '1' || val === 'true' || val === 'on';
		}

		function renderInspector() {
			var $ins = $('#kit-field-inspector').empty();
			var ctx = selectedKey ? findField(selectedKey) : null;

			if (!ctx) {
				$ins.append(
					$('<div class="kit-inspector-empty" />')
						.append($('<span class="dashicons dashicons-edit-large" />'))
						.append($('<h3 />').text('Field settings'))
						.append($('<p />').text('Select a field in the tree on the left to edit its label, name, required state, width, and type options. To create a new field, click “Add field”.'))
				);
				return;
			}

			var f = ctx.field;
			var def = types[f.type] || {};
			var isNested = !!ctx.parent;
			var layout = isLayout(f.type);

			// Header.
			var $head = $('<div class="kit-insp-head" />');
			$head.append($('<span class="kit-insp-head__icon dashicons" />').addClass(typeIcon(f.type)));
			var $headMain = $('<div class="kit-insp-head__main" />');
			$headMain.append($('<strong class="kit-insp-head__title" />').text(f.label || 'Untitled'));
			$headMain.append($('<code class="kit-insp-head__key" />').text(f.key));
			$head.append($headMain);
			$ins.append($head);

			// Type.
			var $typeSelect = $('<select id="kit-insp-type" class="widefat" />');
			for (var t in types) {
				if (!own(types, t)) {
					continue;
				}
				if (isNested && (t === 'tab' || t === 'message')) {
					continue;
				}
				$typeSelect.append($('<option />').attr('value', t).text(types[t].label || t));
			}
			$typeSelect.val(f.type);
			if ($typeSelect.val() === null) {
				$typeSelect.append($('<option />').attr('value', f.type).text(typeLabel(f.type)));
				$typeSelect.val(f.type);
			}
			$ins.append(makeRow('Field type', $typeSelect, isNested ? 'Tabs and messages cannot be used inside a repeater or group.' : null, 'kit-insp-type'));

			// Label.
			var labelTitle = 'Field label';
			if (f.type === 'tab') {
				labelTitle = 'Tab label';
			} else if (f.type === 'message') {
				labelTitle = 'Message heading';
			}
			var $labelInput = $('<input type="text" id="kit-insp-label" class="widefat" autocomplete="off" data-prop="label" />').val(f.label || '');
			$ins.append(makeRow(labelTitle, $labelInput, null, 'kit-insp-label'));

			// Name.
			if (!layout) {
				var $nameInput = $('<input type="text" id="kit-insp-name" class="widefat code" autocomplete="off" spellcheck="false" data-prop="name" />').val(f.name || '');
				$ins.append(makeRow('Field name', $nameInput, 'Latin letters, numbers, and underscores. Used in kit_get_field( \'name\' ), shortcodes, and as the meta key in the database.', 'kit-insp-name'));
			}

			// Instructions.
			if (!layout) {
				var $instr = $('<textarea id="kit-insp-instructions" rows="3" class="widefat" data-prop="instructions" />').val(f.instructions || '');
				$ins.append(makeRow('Instructions', $instr, 'A short hint displayed below the field in the admin.', 'kit-insp-instructions'));
			}

			// Required + width.
			if (!layout) {
				var $reqWrap = $('<label class="kit-switch kit-insp-switch" />');
				var $req = $('<input type="checkbox" data-prop="required" />').prop('checked', !!f.required);
				$reqWrap.append($req).append($('<span />').text('Required field (asterisk * in the admin)'));
				$ins.append(makeRow('Required', $reqWrap, null, null));

				var widths = [
					[100, '100% — full width'],
					[75, '75% — wide'],
					[66, '66% — two-thirds'],
					[50, '50% — half'],
					[33, '33% — one-third'],
					[25, '25% — quarter']
				];
				var currentWidth = parseInt(f.wrapper_width, 10) || 100;
				var widthFound = false;
				var $width = $('<select id="kit-insp-width" class="widefat" data-prop="wrapper_width" />');
				for (var wi = 0; wi < widths.length; wi++) {
					if (widths[wi][0] === currentWidth) {
						widthFound = true;
					}
					$width.append($('<option />').attr('value', widths[wi][0]).text(widths[wi][1]));
				}
				if (!widthFound) {
					$width.append($('<option />').attr('value', currentWidth).text(currentWidth + '%'));
				}
				$width.val(String(currentWidth));
				$ins.append(makeRow('Form width', $width, 'How much space the field takes in the 12-column admin grid.', 'kit-insp-width'));
			}

			// Type settings.
			var settings = def.settings || [];
			if (settings.length) {
				var $group = $('<div class="kit-insp-settings" />');
				$group.append($('<div class="kit-insp-settings__title" />').text('Field settings “' + typeLabel(f.type) + '»'));
				for (var si = 0; si < settings.length; si++) {
					$group.append(buildSettingRow(f, settings[si], def));
				}
				$ins.append($group);
			}

			// Conditional logic.
			if (!layout) {
				$ins.append(buildConditionalBox(f, ctx));
			}

			// Subfields summary.
			if (hasSubfields(f.type)) {
				var subs = $.isArray(f.sub_fields) ? f.sub_fields : [];
				var $box = $('<div class="kit-insp-subfields" />');
				$box.append($('<p class="description" />').text('Subfields: ' + subs.length + '. Subfields are regular fields with their own settings: select one in the tree on the left or add a new one.'));
				var $addSub = $('<button type="button" class="button" />')
					.append($('<span class="dashicons dashicons-plus-alt2" />'))
					.append(document.createTextNode(' Add subfield'));
				$addSub.on('click', function (e) {
					e.preventDefault();
					openTypeModal(f.key);
				});
				$box.append($addSub);
				$ins.append($box);
			}
		}

		function buildSettingRow(field, setting, def) {
			var skey = setting.key;
			var stype = setting.type || 'text';
			var id = 'kit-insp-s-' + skey;
			var defaults = def.defaults || {};
			var val = own(field, skey) ? field[skey] : (own(defaults, skey) ? defaults[skey] : '');
			var $control;

			if (stype === 'select') {
				$control = $('<select class="widefat" />').attr({ id: id, 'data-setting': skey, 'data-setting-type': 'select' });
				var options = setting.options || {};
				var found = false;
				for (var ok in options) {
					if (!own(options, ok)) {
						continue;
					}
					if (String(ok) === String(val)) {
						found = true;
					}
					$control.append($('<option />').attr('value', ok).text(options[ok]));
				}
				if (!found && String(val) !== '') {
					$control.append($('<option />').attr('value', String(val)).text(String(val)));
				}
				$control.val(String(val));
				if ($control.val() === null) {
					$control.prop('selectedIndex', 0);
				}
			} else if (stype === 'textarea') {
				$control = $('<textarea rows="4" class="widefat" spellcheck="false" />').attr({ id: id, 'data-setting': skey, 'data-setting-type': 'textarea' }).val(val === null || val === undefined ? '' : String(val));
				if (setting.placeholder) {
					$control.attr('placeholder', setting.placeholder);
				}
			} else if (stype === 'number') {
				$control = $('<input type="number" class="small-text" />').attr({ id: id, 'data-setting': skey, 'data-setting-type': 'number' });
				if (setting.min !== undefined && setting.min !== null && setting.min !== '') {
					$control.attr('min', setting.min);
				}
				if (setting.max !== undefined && setting.max !== null && setting.max !== '') {
					$control.attr('max', setting.max);
				}
				if (setting.step !== undefined && setting.step !== null && setting.step !== '') {
					$control.attr('step', setting.step);
				}
				if (setting.placeholder) {
					$control.attr('placeholder', setting.placeholder);
				}
				$control.val(val === null || val === undefined ? '' : String(val));
			} else if (stype === 'checkbox') {
				$control = $('<label class="kit-switch kit-insp-switch" />');
				var $cb = $('<input type="checkbox" />').attr({ id: id, 'data-setting': skey, 'data-setting-type': 'checkbox' }).prop('checked', isTruthySetting(val));
				$control.append($cb).append($('<span />').text(setting.label || skey));
				// Checkbox already contains its label.
				var $wrap = $('<div class="kit-insp-row" />');
				$wrap.append($('<span class="kit-insp-label" />').text(setting.label || skey)).append($('<div class="kit-insp-control" />').append($cb));
				if (setting.help) {
					$wrap.find('.kit-insp-control').append($('<p class="description" />').text(setting.help));
				}
				return $wrap;
			} else {
				$control = $('<input type="text" class="widefat" autocomplete="off" />').attr({ id: id, 'data-setting': skey, 'data-setting-type': 'text' });
				if (setting.placeholder) {
					$control.attr('placeholder', setting.placeholder);
				}
				if (skey === 'mime_types') {
					$control.addClass('code');
				}
				$control.val(val === null || val === undefined ? '' : String(val));
			}

			return makeRow(setting.label || skey, $control, setting.help || null, id);
		}

		/* -------------------------------------------------------------
		 * Conditional logic UI
		 * ---------------------------------------------------------- */

		var COND_OPERATORS = [
			['==', 'equals'],
			['!=', 'not equal'],
			['>', 'greater than'],
			['<', 'less than'],
			['>=', 'greater than or equal'],
			['<=', 'less than or equal'],
			['contains', 'contains'],
			['not_contains', 'does not contain'],
			['empty', 'empty'],
			['not_empty', 'not empty'],
			['checked', 'checked'],
			['unchecked', 'unchecked']
		];
		var COND_NO_VALUE = ['empty', 'not_empty', 'checked', 'unchecked'];

		function parseChoiceOptions(field) {
			var raw = typeof field.choices === 'string' ? field.choices : '';
			var out = [];
			var lines = raw.split(/\r\n|\r|\n/);
			for (var i = 0; i < lines.length; i++) {
				var line = $.trim(lines[i]);
				if (!line) {
					continue;
				}
				var ci = line.indexOf(':');
				var pi = line.indexOf('|');
				var pos = -1;
				if (ci !== -1 && pi !== -1) {
					pos = Math.min(ci, pi);
				} else if (ci !== -1) {
					pos = ci;
				} else if (pi !== -1) {
					pos = pi;
				}
				var val = pos === -1 ? line : $.trim(line.slice(0, pos));
				var label = pos === -1 ? line : $.trim(line.slice(pos + 1));
				if (val === '') {
					continue;
				}
				out.push([val, label || val]);
			}
			return out;
		}

		function getConditionalCandidates(ctx) {
			var list = (ctx.parent && $.isArray(ctx.parent.sub_fields)) ? ctx.parent.sub_fields : state.fields;
			var out = [];
			for (var i = 0; i < list.length; i++) {
				var f = list[i];
				if (!f || !f.key) {
					continue;
				}
				if (isLayout(f.type) || f.type === 'group' || f.type === 'repeater') {
					continue;
				}
				if (f.key === ctx.field.key) {
					continue;
				}
				out.push(f);
			}
			return out;
		}

		function condIndex(value) {
			var parts = String(value || '').split(':');
			return [parseInt(parts[0], 10) || 0, parseInt(parts[1], 10) || 0];
		}

		function buildCondValueControl(rule, targetField, index) {
			if (!targetField) {
				return $('<span class="kit-cond-novalue" />').text('—');
			}
			if (targetField.type === 'true_false') {
				var $sel = $('<select class="widefat" />').attr('data-cond-value', index);
				$sel.append($('<option value="1" />').text(targetField.on_text || 'Yes'));
				$sel.append($('<option value="0" />').text(targetField.off_text || 'No'));
				$sel.val(String(rule.value) === '0' ? '0' : '1');
				return $sel;
			}
			if (targetField.type === 'select' || targetField.type === 'radio' || targetField.type === 'checkbox') {
				var choices = parseChoiceOptions(targetField);
				if (choices.length) {
					var $s = $('<select class="widefat" />').attr('data-cond-value', index);
					$s.append($('<option value="" />').text('— select —'));
					for (var c = 0; c < choices.length; c++) {
						$s.append($('<option />').attr('value', choices[c][0]).text(choices[c][1]));
					}
					$s.val(rule.value === undefined || rule.value === null ? '' : String(rule.value));
					if ($s.val() === null) {
						$s.prop('selectedIndex', 0);
					}
					return $s;
				}
			}
			return $('<input type="text" class="widefat" autocomplete="off" placeholder="Value" />')
				.attr('data-cond-value', index)
				.val(rule.value === undefined || rule.value === null ? '' : String(rule.value));
		}

		function renderConditionalInto($box, ctx) {
			var field = ctx.field;
			var logic = $.isArray(field.conditional_logic) ? deepClone(field.conditional_logic) : [];
			var candidates = getConditionalCandidates(ctx);
			$box.empty();
			$box.append($('<div class="kit-insp-settings__title" />').text('Conditional logic'));
			$box.append($('<p class="description" />').text('The field is shown only when the conditions are met. Rules within a group are combined with AND; groups are combined with OR.'));
			if (!candidates.length) {
				$box.append($('<p class="kit-cond-empty" />').text('There are no other fields this field can depend on.'));
				return;
			}
			if (!logic.length) {
				$box.append($('<p class="kit-cond-empty" />').text('No conditions set — the field is always visible.'));
			}
			for (var g = 0; g < logic.length; g++) {
				var group = $.isArray(logic[g]) ? logic[g] : [];
				var $group = $('<div class="kit-cond-group" />');
				var $gHead = $('<div class="kit-cond-group__head" />');
				$gHead.append($('<span class="kit-cond-badge" />').text(g === 0 ? 'Show if' : 'OR'));
				if (g > 0) {
					$gHead.append($('<button type="button" class="button-link kit-cond-remove" />').attr('data-cond-del-group', g).text('Delete group'));
				}
				$group.append($gHead);

				for (var r = 0; r < group.length; r++) {
					var rule = group[r] || {};
					var idx = g + ':' + r;
					var target = null;
					var $row = $('<div class="kit-cond-rule" />');

					var $fsel = $('<select class="kit-cond-field-select" />').attr('data-cond-field', idx);
					$fsel.append($('<option value="" />').text('— field —'));
					for (var ci = 0; ci < candidates.length; ci++) {
						var cf = candidates[ci];
						if (cf.key === rule.field) {
							target = cf;
						}
						$fsel.append($('<option />').attr('value', cf.key).text((cf.label || cf.name || cf.key) + (cf.name ? ' (' + cf.name + ')' : '')));
					}
					$fsel.val(rule.field || '');
					if ($fsel.val() === null) {
						$fsel.prop('selectedIndex', 0);
					}

					var $op = $('<select />').attr('data-cond-op', idx);
					for (var oi = 0; oi < COND_OPERATORS.length; oi++) {
						$op.append($('<option />').attr('value', COND_OPERATORS[oi][0]).text(COND_OPERATORS[oi][1]));
					}
					$op.val(rule.operator || '==');
					if ($op.val() === null) {
						$op.val('==');
					}

					var op = String(rule.operator || '==');
					var $val = COND_NO_VALUE.indexOf(op) !== -1 ? $('<span class="kit-cond-novalue" />').text('—') : buildCondValueControl(rule, target, idx);

					var $del = $('<button type="button" class="kit-cond-del" />').attr({ 'data-cond-del-rule': idx, title: 'Delete condition', 'aria-label': 'Delete condition' }).html('&times;');

					$row.append($fsel).append($op).append($val).append($del);
					$group.append($row);
				}

				var $addRule = $('<button type="button" class="button kit-cond-add-rule" />').attr('data-cond-add-rule', g)
					.append($('<span class="dashicons dashicons-plus-alt2" />'))
					.append(document.createTextNode(' Condition (AND)'));
				$group.append($('<div class="kit-cond-group__actions" />').append($addRule));
				$box.append($group);
			}
			var $addGroup = $('<button type="button" class="button kit-cond-add-group" />').attr('data-cond-add-group', '1')
				.append($('<span class="dashicons dashicons-plus-alt2" />'))
				.append(document.createTextNode(' Condition group (OR)'));
			$box.append($('<div class="kit-cond-actions" />').append($addGroup));
		}

		function buildConditionalBox(field, ctx) {
			var $box = $('<div class="kit-insp-settings kit-cond-box" id="kit-cond-builder" />');
			renderConditionalInto($box, ctx);
			return $box;
		}

		function cleanConditionalLogic(logic) {
			var clean = [];
			for (var g = 0; g < logic.length; g++) {
				var rules = [];
				if (!$.isArray(logic[g])) {
					continue;
				}
				for (var r = 0; r < logic[g].length; r++) {
					var rule = logic[g][r] || {};
					if (!rule.field) {
						continue;
					}
					var op = String(rule.operator || '==');
					rules.push({
						field: String(rule.field),
						operator: op,
						value: COND_NO_VALUE.indexOf(op) !== -1 ? '' : String(rule.value === undefined || rule.value === null ? '' : rule.value)
					});
				}
				if (rules.length) {
					clean.push(rules);
				}
			}
			return clean;
		}

		function refreshConditional(ctx) {
			ctx.field.conditional_logic = cleanConditionalLogic($.isArray(ctx.field.conditional_logic) ? ctx.field.conditional_logic : []);
			markDirty();
			var $box = $('#kit-cond-builder');
			if ($box.length) {
				renderConditionalInto($box, ctx);
			}
		}

		function currentInspectorContext() {
			return selectedKey ? findField(selectedKey) : null;
		}

		function changeFieldType(ctx, newType) {
			var old = ctx.field;
			var newDef = types[newType] || {};
			var hadSubs = $.isArray(old.sub_fields) && old.sub_fields.length > 0;
			if (hadSubs && !newDef.supports_subfields) {
				if (!window.confirm('This field has nested subfields. They will be deleted if you change the type. Continue?')) {
					renderInspector();
					return;
				}
			}
			var next = {
				key: old.key,
				name: old.name || '',
				label: old.label || '',
				type: newType,
				instructions: old.instructions || '',
				required: !!old.required,
				wrapper_width: old.wrapper_width || 100
			};
			var defaults = newDef.defaults || {};
			for (var k in defaults) {
				if (own(defaults, k)) {
					next[k] = defaults[k];
				}
			}
			if (newDef.supports_subfields) {
				next.sub_fields = $.isArray(old.sub_fields) ? old.sub_fields : [];
			}
			next.conditional_logic = isLayout(newType) ? [] : ($.isArray(old.conditional_logic) ? deepClone(old.conditional_logic) : []);
			if (isLayout(newType)) {
				next.name = '';
				next.required = false;
			}
			ctx.list[ctx.index] = next;
			if (isLayout(newType)) {
				delete autoNames[old.key];
			}
			markDirty();
			renderTree();
			renderInspector();
		}

		var $inspector = $('#kit-field-inspector');

		$inspector.on('change', '[data-prop="type"]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			changeFieldType(ctx, $(this).val());
		});

		$inspector.on('change', '#kit-insp-type', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			changeFieldType(ctx, $(this).val());
		});

		$inspector.on('input', '[data-prop="label"]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var val = $(this).val();
			ctx.field.label = val;
			if (!isLayout(ctx.field.type)) {
				var auto = sanitizeName(val, false);
				if ((!ctx.field.name || ctx.field.name === autoNames[ctx.field.key]) && auto !== '') {
					ctx.field.name = auto;
					autoNames[ctx.field.key] = auto;
				} else if (auto === '' && ctx.field.name && ctx.field.name === autoNames[ctx.field.key]) {
					ctx.field.name = '';
					autoNames[ctx.field.key] = '';
				}
				$inspector.find('[data-prop="name"]').val(ctx.field.name || '');
			}
			updateTreeItem(ctx.field);
			markDirty();
		});

		$inspector.on('input', '[data-prop="name"]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var loose = sanitizeName($(this).val(), true);
			ctx.field.name = loose;
			if (loose === '') {
				autoNames[ctx.field.key] = '';
			} else {
				delete autoNames[ctx.field.key];
			}
			updateTreeItem(ctx.field);
			markDirty();
		});

		$inspector.on('blur', '[data-prop="name"]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var finalName = sanitizeName($(this).val(), false);
			ctx.field.name = finalName;
			$(this).val(finalName);
			updateTreeItem(ctx.field);
		});

		$inspector.on('input', '[data-prop="instructions"]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			ctx.field.instructions = $(this).val();
			markDirty();
		});

		$inspector.on('change', '[data-prop="required"]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			ctx.field.required = $(this).is(':checked');
			updateTreeItem(ctx.field);
			markDirty();
		});

		$inspector.on('change', '[data-prop="wrapper_width"]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			ctx.field.wrapper_width = parseInt($(this).val(), 10) || 100;
			markDirty();
		});

		$inspector.on('input change', '[data-setting]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var $c = $(this);
			var key = $c.attr('data-setting');
			var stype = $c.attr('data-setting-type');
			var val;
			if (stype === 'checkbox') {
				val = $c.is(':checked');
			} else {
				val = $c.val();
			}
			ctx.field[key] = val;
			markDirty();
		});

		$inspector.on('change', '[data-cond-field]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var idx = condIndex($(this).attr('data-cond-field'));
			var logic = $.isArray(ctx.field.conditional_logic) ? ctx.field.conditional_logic : [];
			if (!logic[idx[0]] || !logic[idx[0]][idx[1]]) {
				return;
			}
			logic[idx[0]][idx[1]].field = String($(this).val() || '');
			logic[idx[0]][idx[1]].value = '';
			ctx.field.conditional_logic = logic;
			refreshConditional(ctx);
		});

		$inspector.on('change', '[data-cond-op]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var idx = condIndex($(this).attr('data-cond-op'));
			var logic = $.isArray(ctx.field.conditional_logic) ? ctx.field.conditional_logic : [];
			if (!logic[idx[0]] || !logic[idx[0]][idx[1]]) {
				return;
			}
			var op = String($(this).val() || '==');
			logic[idx[0]][idx[1]].operator = op;
			if (COND_NO_VALUE.indexOf(op) !== -1) {
				logic[idx[0]][idx[1]].value = '';
			}
			ctx.field.conditional_logic = logic;
			refreshConditional(ctx);
		});

		$inspector.on('input change', '[data-cond-value]', function () {
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var idx = condIndex($(this).attr('data-cond-value'));
			var logic = $.isArray(ctx.field.conditional_logic) ? ctx.field.conditional_logic : [];
			if (!logic[idx[0]] || !logic[idx[0]][idx[1]]) {
				return;
			}
			logic[idx[0]][idx[1]].value = String($(this).val() === null ? '' : $(this).val());
			ctx.field.conditional_logic = logic;
			markDirty();
		});

		$inspector.on('click', '[data-cond-add-rule]', function (e) {
			e.preventDefault();
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var g = parseInt($(this).attr('data-cond-add-rule'), 10) || 0;
			var logic = $.isArray(ctx.field.conditional_logic) ? ctx.field.conditional_logic : [];
			if (!$.isArray(logic[g])) {
				logic[g] = [];
			}
			var cands = getConditionalCandidates(ctx);
			logic[g].push({ field: cands.length ? cands[0].key : '', operator: '==', value: '' });
			ctx.field.conditional_logic = logic;
			refreshConditional(ctx);
		});

		$inspector.on('click', '[data-cond-del-rule]', function (e) {
			e.preventDefault();
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var idx = condIndex($(this).attr('data-cond-del-rule'));
			var logic = $.isArray(ctx.field.conditional_logic) ? ctx.field.conditional_logic : [];
			if (!logic[idx[0]]) {
				return;
			}
			logic[idx[0]].splice(idx[1], 1);
			ctx.field.conditional_logic = logic;
			refreshConditional(ctx);
		});

		$inspector.on('click', '[data-cond-add-group]', function (e) {
			e.preventDefault();
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var logic = $.isArray(ctx.field.conditional_logic) ? ctx.field.conditional_logic : [];
			var cands = getConditionalCandidates(ctx);
			logic.push([{ field: cands.length ? cands[0].key : '', operator: '==', value: '' }]);
			ctx.field.conditional_logic = logic;
			refreshConditional(ctx);
		});

		$inspector.on('click', '[data-cond-del-group]', function (e) {
			e.preventDefault();
			var ctx = currentInspectorContext();
			if (!ctx) {
				return;
			}
			var g = parseInt($(this).attr('data-cond-del-group'), 10) || 0;
			var logic = $.isArray(ctx.field.conditional_logic) ? ctx.field.conditional_logic : [];
			logic.splice(g, 1);
			ctx.field.conditional_logic = logic;
			refreshConditional(ctx);
		});

		/* -------------------------------------------------------------
		 * Location rules
		 * ---------------------------------------------------------- */

		function firstParam() {
			if (own(params, 'post_type')) {
				return 'post_type';
			}
			for (var k in params) {
				if (own(params, k)) {
					return k;
				}
			}
			return '';
		}

		function defaultValueFor(param) {
			var cfg = params[param];
			if (!cfg) {
				return '';
			}
			if (cfg.control === 'select') {
				var list = lists[cfg.optionsKey] || [];
				return list.length ? String(list[0].value) : '';
			}
			if (cfg.control === 'terms') {
				if (termsOptions && termsOptions.length) {
					return String(termsOptions[0].value);
				}
				return '';
			}
			return '';
		}

		function defaultRule() {
			var param = firstParam();
			return { param: param, operator: '==', value: defaultValueFor(param) };
		}

		function fetchTerms() {
			if (termsOptions !== null || termsLoading) {
				return;
			}
			termsLoading = true;
			$.post(adminData.ajaxUrl || window.ajaxurl, {
				action: 'kitfields_location_values',
				nonce: adminData.nonce || ''
			}).done(function (resp) {
				if (resp && resp.success && resp.data && $.isArray(resp.data.options)) {
					termsOptions = resp.data.options;
				} else {
					termsOptions = [];
				}
			}).fail(function () {
				termsOptions = [];
			}).always(function () {
				termsLoading = false;
				renderRules('include');
				renderRules('exclude');
			});
		}

		function currentKind($el) {
			return $el.closest('.kit-rules').attr('id') === 'kit-exclude-rules' ? 'exclude' : 'include';
		}

		function buildRuleValueControl(rule) {
			var cfg = params[rule.param] || { control: 'text' };
			var control = cfg.control || 'text';

			if (control === 'select') {
				var options = lists[cfg.optionsKey] || [];
				var $sel = $('<select class="kit-rule-value" data-rule-part="value" />');
				if (!options.length) {
					$sel.append($('<option />').attr('value', '').text('— No available values —'));
					rule.value = '';
					return $sel;
				}
				var has = false;
				for (var i = 0; i < options.length; i++) {
					if (String(options[i].value) === String(rule.value)) {
						has = true;
					}
					$sel.append($('<option />').attr('value', options[i].value).text(options[i].label));
				}
				if (!rule.value) {
					rule.value = String(options[0].value);
					has = true;
				}
				if (!has) {
					$sel.append($('<option />').attr('value', rule.value).text(rule.value + ' (current value)'));
				}
				$sel.val(String(rule.value));
				return $sel;
			}

			if (control === 'terms') {
				var $tsel = $('<select class="kit-rule-value" data-rule-part="value" />');
				if (termsOptions === null) {
					$tsel.append($('<option />').attr('value', rule.value || '').text(rule.value ? String(rule.value) : 'Loading terms…'));
					fetchTerms();
					return $tsel;
				}
				var topts = termsOptions || [];
				var hasT = false;
				for (var a = 0; a < topts.length; a++) {
					if (String(topts[a].value) === String(rule.value)) {
						hasT = true;
					}
					$tsel.append($('<option />').attr('value', topts[a].value).text(topts[a].label));
				}
				if (!rule.value && topts.length) {
					rule.value = String(topts[0].value);
					hasT = true;
				}
				if (!topts.length && !rule.value) {
					$tsel.append($('<option />').attr('value', '').text('— No terms —'));
				}
				if (rule.value && !hasT) {
					$tsel.append($('<option />').attr('value', rule.value).text(rule.value + ' (current value)'));
				}
				$tsel.val(String(rule.value));
				return $tsel;
			}

			return $('<input type="text" class="regular-text kit-rule-value" data-rule-part="value" autocomplete="off" />')
				.attr('placeholder', cfg.placeholder || '')
				.val(rule.value || '');
		}

		function buildRuleRow(rule, groupIndex, ruleIndex) {
			var $row = $('<div class="kit-rule" />').attr({ 'data-group-index': groupIndex, 'data-rule-index': ruleIndex });

			var $param = $('<select class="kit-rule-param" data-rule-part="param" aria-label="Parameter" />');
			for (var k in params) {
				if (own(params, k)) {
					$param.append($('<option />').attr('value', k).text(params[k].label || k));
				}
			}
			if (!own(params, rule.param)) {
				$param.append($('<option />').attr('value', rule.param).text(rule.param));
			}
			$param.val(rule.param);

			var $operator = $('<select class="kit-rule-operator" data-rule-part="operator" aria-label="Operator" />')
				.append($('<option value="==" />').text('equals'))
				.append($('<option value="!=" />').text('not equal'));
			$operator.val(rule.operator === '!=' ? '!=' : '==');

			var $value = buildRuleValueControl(rule);
			var $remove = $('<button type="button" class="kit-rule-remove" data-rule-action="remove-rule" title="Delete condition" aria-label="Delete condition">&times;</button>');

			$row.append($param).append($operator).append($value).append($remove);
			return $row;
		}

		function buildRuleGroup(groupRules, groupIndex, kind) {
			var $group = $('<div class="kit-rule-group" />').attr({ 'data-group-index': groupIndex, 'data-kind': kind });
			var $head = $('<div class="kit-rule-group__head" />');
			$head.append($('<span class="kit-rule-group__title" />').text('Rule group ' + (groupIndex + 1) + (groupRules.length > 1 ? ' — all conditions combined with AND' : '')));
			$head.append($('<button type="button" class="kit-rule-group__remove" data-rule-action="remove-group" title="Delete rule group" aria-label="Delete rule group">&times;</button>'));
			$group.append($head);

			var $rules = $('<div class="kit-rule-group__rules" />');
			for (var r = 0; r < groupRules.length; r++) {
				$rules.append(buildRuleRow(groupRules[r], groupIndex, r));
			}
			$group.append($rules);

			$group.append(
				$('<button type="button" class="button button-small kit-add-rule" data-rule-action="add-rule" />')
					.append($('<span class="dashicons dashicons-plus-alt2" />'))
					.append(document.createTextNode(' Add condition'))
			);
			return $group;
		}

		function renderRules(kind) {
			var isExclude = kind === 'exclude';
			var rules = isExclude ? state.exclude : state.location;
			var $wrap = $(isExclude ? '#kit-exclude-rules' : '#kit-location-rules').empty();

			if (!rules.length) {
				$wrap.append(
					$('<div class="kit-rules-empty" />').text(
						isExclude
							? 'No exclusions — the group is shown everywhere placement rules match.'
							: 'No placement rules set — fields will not be displayed anywhere until you add at least one rule group.'
					)
				);
				return;
			}

			for (var g = 0; g < rules.length; g++) {
				if (g > 0) {
					$wrap.append($('<div class="kit-rule-or" />').append($('<span />').text('OR')));
				}
				$wrap.append(buildRuleGroup(rules[g], g, kind));
			}
		}

		function getRules(kind) {
			return kind === 'exclude' ? state.exclude : state.location;
		}

		$('#kit-location-rules, #kit-exclude-rules')
			.on('change', '[data-rule-part]', function () {
				var $c = $(this);
				var part = $c.attr('data-rule-part');
				var kind = currentKind($c);
				var rules = getRules(kind);
				var $row = $c.closest('.kit-rule');
				var g = parseInt($row.attr('data-group-index'), 10);
				var r = parseInt($row.attr('data-rule-index'), 10);
				if (!rules[g] || !rules[g][r]) {
					return;
				}
				if (part === 'param') {
					var newParam = $c.val();
					rules[g][r].param = newParam;
					rules[g][r].value = defaultValueFor(newParam);
					markDirty();
					renderRules(kind);
				} else if (part === 'operator') {
					rules[g][r].operator = ($c.val() === '!=' ? '!=' : '==');
					markDirty();
				} else if (part === 'value') {
					rules[g][r].value = $c.val();
					markDirty();
				}
			})
			.on('input', 'input[data-rule-part="value"]', function () {
				var $c = $(this);
				var kind = currentKind($c);
				var rules = getRules(kind);
				var $row = $c.closest('.kit-rule');
				var g = parseInt($row.attr('data-group-index'), 10);
				var r = parseInt($row.attr('data-rule-index'), 10);
				if (!rules[g] || !rules[g][r]) {
					return;
				}
				rules[g][r].value = $c.val();
				markDirty();
			})
			.on('click', '[data-rule-action]', function (e) {
				e.preventDefault();
				var $btn = $(this);
				var action = $btn.attr('data-rule-action');
				var kind = currentKind($btn);
				var rules = getRules(kind);

				if (action === 'add-rule') {
					var g = parseInt($btn.closest('.kit-rule-group').attr('data-group-index'), 10);
					if (!rules[g]) {
						return;
					}
					rules[g].push(defaultRule());
					markDirty();
					renderRules(kind);
				} else if (action === 'remove-group') {
					var g2 = parseInt($btn.closest('.kit-rule-group').attr('data-group-index'), 10);
					rules.splice(g2, 1);
					markDirty();
					renderRules(kind);
				} else if (action === 'remove-rule') {
					var $row = $btn.closest('.kit-rule');
					var g3 = parseInt($row.attr('data-group-index'), 10);
					var r = parseInt($row.attr('data-rule-index'), 10);
					if (!rules[g3]) {
						return;
					}
					rules[g3].splice(r, 1);
					if (!rules[g3].length) {
						rules.splice(g3, 1);
					}
					markDirty();
					renderRules(kind);
				}
			});

		$('#kit-add-location-group').on('click', function (e) {
			e.preventDefault();
			state.location.push([defaultRule()]);
			markDirty();
			renderRules('include');
		});

		$('#kit-add-exclude-group').on('click', function (e) {
			e.preventDefault();
			state.exclude.push([defaultRule()]);
			markDirty();
			renderRules('exclude');
		});

		/* -------------------------------------------------------------
		 * Group header fields + save
		 * ---------------------------------------------------------- */

		$('#kit-group-title').on('input', function () {
			state.title = $(this).val();
			markDirty();
		});

		$('#kit-group-description').on('input', function () {
			state.description = $(this).val();
			markDirty();
		});

		$('#kit-group-active').on('change', function () {
			state.active = $(this).is(':checked');
			markDirty();
		});

		$form.on('submit', function () {
			// Finalize names (in case an input is still focused without blur).
			var $name = $inspector.find('[data-prop="name"]');
			if ($name.length && selectedKey) {
				var ctx = currentInspectorContext();
				if (ctx) {
					ctx.field.name = sanitizeName($name.val(), false);
				}
			}
			$('#kit-group-data').val(JSON.stringify(state));
			dirty = false;
		});

		$(window).on('beforeunload', function (e) {
			if (!dirty) {
				return undefined;
			}
			e.preventDefault();
			e.originalEvent.returnValue = '';
			return '';
		});

		// Initial render.
		renderTree();
		renderInspector();
		renderRules('include');
		renderRules('exclude');
	}

	/* =====================================================================
	 * Tools + generic helpers
	 * ================================================================== */

	function legacyCopy(text) {
		var $ta = $('#kit-export-json');
		if (!$ta.length) {
			return false;
		}
		var el = $ta.get(0);
		el.focus();
		el.select();
		var ok = false;
		try {
			ok = document.execCommand('copy');
		} catch (e) {
			ok = false;
		}
		try {
			el.setSelectionRange(0, 0);
			el.blur();
		} catch (e2) {
			// Ignore.
		}
		return ok;
	}

	function initTools() {
		$(document).on('click', '#kit-copy-export', function () {
			var $ta = $($(this).attr('data-target'));
			var $status = $('#kit-copy-status');
			if (!$ta.length) {
				return;
			}
			var text = $ta.val();

			function report(ok) {
				$status.text(ok ? 'JSON copied to clipboard.' : 'Could not copy automatically. Select the text and press Ctrl+C.');
				window.setTimeout(function () {
					$status.text('');
				}, 3500);
			}

			if (window.navigator.clipboard && window.navigator.clipboard.writeText) {
				window.navigator.clipboard.writeText(text).then(function () {
					report(true);
				}, function () {
					report(legacyCopy(text));
				});
			} else {
				report(legacyCopy(text));
			}
		});

		$(document).on('click', '#kit-download-export', function () {
			var $ta = $($(this).attr('data-target'));
			if (!$ta.length) {
				return;
			}
			try {
				var blob = new Blob([$ta.val()], { type: 'application/json;charset=utf-8' });
				var url = URL.createObjectURL(blob);
				var a = document.createElement('a');
				a.href = url;
				a.download = $(this).attr('data-filename') || 'kitfields-export.json';
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
				window.setTimeout(function () {
					URL.revokeObjectURL(url);
				}, 1000);
			} catch (e) {
				window.alert('This browser does not support file downloads. Copy the JSON manually.');
			}
		});
	}

	function initConfirm() {
		$(document).on('click', '[data-confirm]', function (e) {
			var message = $(this).attr('data-confirm');
			if (message && !window.confirm(message)) {
				e.preventDefault();
				e.stopPropagation();
			}
		});
	}

	$(function () {
		initBuilder();
		initTools();
		initConfirm();
	});
})(jQuery);
