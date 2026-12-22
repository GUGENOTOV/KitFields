/**
 * KitFields — admin field controls: datepicker, media, repeater, tabs.
 */
(function ($) {
	'use strict';

	var i18n = (window.KitFieldsFieldsData && window.KitFieldsFieldsData.i18n) || {};
	var dragState = null;

	/* ---------------------------------------------------------------------
	 * Datepicker
	 * ------------------------------------------------------------------ */

	function initDatepickers($scope) {
		if (!$.fn.datepicker) {
			return;
		}
		$scope.find('.kit-datepicker').each(function () {
			var $el = $(this);
			if ($el.data('kitDateInit')) {
				return;
			}
			$el.data('kitDateInit', true);

			var $hidden = $el.closest('.kit-date-field').find('.kit-date-value');
			var format = String($el.attr('data-date-format') || 'dd/mm/yy');
			var firstDay = parseInt($el.attr('data-first-day'), 10);
			if (isNaN(firstDay)) {
				firstDay = 1;
			}

			try {
				$el.datepicker({
					dateFormat: format,
					firstDay: firstDay,
					changeMonth: true,
					changeYear: true,
					showAnim: 'fadeIn',
					altField: $hidden,
					altFormat: 'yymmdd',
					beforeShow: function (input, inst) {
						var val = String($hidden.val() || '');
						if (/^\d{8}$/.test(val)) {
							try {
								var d = $.datepicker.parseDate('yymmdd', val);
								if (d) {
									inst.settings.defaultDate = d;
								}
							} catch (e) {
								inst.settings.defaultDate = null;
							}
						} else {
							inst.settings.defaultDate = null;
						}
					}
				});
			} catch (e) {
				return;
			}

			$el.on('change.kitDate', function () {
				var raw = $.trim(this.value);
				if (raw === '') {
					$hidden.val('');
					return;
				}
				try {
					var d = $.datepicker.parseDate(format, raw);
					if (d) {
						$hidden.val($.datepicker.formatDate('yymmdd', d));
					}
				} catch (e2) {
					// Keep previous hidden value if the typed date cannot be parsed.
				}
			});
		});
	}

	/* ---------------------------------------------------------------------
	 * Media fields (image / gallery)
	 * ------------------------------------------------------------------ */

	function buildMediaItem(id, url) {
		var $item = $('<div class="kit-media-item" />').attr('data-id', id);
		var $img = $('<img />').attr({ src: url, alt: '' });
		var $btn = $('<button type="button" class="kit-media-remove" />')
			.attr({ title: 'Remove', 'aria-label': 'Remove image' })
			.html('&times;');
		return $item.append($img).append($btn);
	}

	function formatBytes(bytes) {
		bytes = parseInt(bytes, 10) || 0;
		if (bytes <= 0) {
			return '';
		}
		var units = ['B', 'KB', 'MB', 'GB'];
		var i = 0;
		var value = bytes;
		while (value >= 1024 && i < units.length - 1) {
			value = value / 1024;
			i++;
		}
		return (i === 0 ? value : value.toFixed(1)) + ' ' + units[i];
	}

	function buildFileItem(id, att) {
		att = att || {};
		var mime = String(att.mime || att.mime_type || '');
		var url = String(att.url || '');
		var isImage = String(att.type || '') === 'image' || mime.indexOf('image/') === 0;
		var filename = String(att.filename || '');
		if (!filename && url) {
			filename = url.split('/').pop().split('?')[0];
		}
		if (!filename) {
			filename = '#' + id;
		}

		var $item = $('<div class="kit-media-item kit-file-item" />').attr({ 'data-id': id, 'data-file': '1' });
		if (isImage && url) {
			var sizes = att.sizes || {};
			var chosen = sizes.thumbnail || sizes.medium || sizes.full;
			$item.append($('<img />').attr({ src: (chosen && chosen.url) ? chosen.url : url, alt: '' }));
		} else {
			$item.append($('<span class="dashicons dashicons-media-default kit-file-icon" aria-hidden="true" />'));
		}

		var size = '';
		if (att.filesizeInBytes) {
			size = formatBytes(att.filesizeInBytes);
		} else if (typeof att.filesize === 'number') {
			size = formatBytes(att.filesize);
		} else if (typeof att.filesize === 'string' && att.filesize !== '') {
			size = att.filesize;
		}

		var $info = $('<span class="kit-file-info" />').append($('<span class="kit-file-name" />').text(filename));
		if (size) {
			$info.append($('<span class="kit-file-meta" />').text(size));
		}
		$item.append($info);

		var $btn = $('<button type="button" class="kit-media-remove" />')
			.attr({ title: 'Remove', 'aria-label': 'Remove file' })
			.html('&times;');
		return $item.append($btn);
	}

	function getScope($field) {
		return $field.closest('.kit-repeater-row, .kit-group, .kit-fields');
	}

	function notifyChanged($field) {
		var $scope = $field && $field.length ? getScope($field) : $();
		if ($scope.length) {
			$scope.trigger('kitfields:changed');
		}
	}

	function getAttachmentPreviewUrl(model, size) {
		var sizes = model.get('sizes') || {};
		var chosen = sizes[size] || sizes.medium || sizes.large || sizes.thumbnail || sizes.full;
		if (chosen && chosen.url) {
			return chosen.url;
		}
		return model.get('url') || '';
	}

	function syncMedia($field) {
		var ids = [];
		$field.children('.kit-media-preview').children('.kit-media-item').each(function () {
			var id = parseInt($(this).attr('data-id'), 10);
			if (id && ids.indexOf(id) === -1) {
				ids.push(id);
			}
		});
		$field.find('.kit-media-value').val(ids.join(','));
		$field.toggleClass('has-items', ids.length > 0);
		notifyChanged($field);
		return ids;
	}

	function openMediaFrame($field) {
		if (typeof window.wp === 'undefined' || !window.wp.media) {
			return;
		}
		var multiple = String($field.attr('data-multiple')) === '1';
		var isFile = String($field.attr('data-file')) === '1';
		var max = parseInt($field.attr('data-max-images'), 10) || 0;
		var current = syncMedia($field);

		if (multiple && max > 0 && current.length >= max) {
			window.alert(i18n.maxImages || 'Gallery image limit reached.');
			return;
		}

		var library = {};
		var mime = $.trim(String($field.attr('data-mime') || ''));
		if (mime !== '') {
			library.type = mime.split(',').map(function (s) {
				s = $.trim(s);
				if (s.slice(-2) === '/*') {
					return s.slice(0, -2);
				}
				return s;
			}).filter(function (s) { return s !== ''; });
		}
		if (String($field.attr('data-library')) === 'uploaded') {
			var postId = parseInt($('#post_ID').val(), 10);
			if (postId) {
				library.uploadedTo = postId;
			}
		}

		var frame = window.wp.media({
			title: $field.attr('data-title') || '',
			button: { text: $field.attr('data-button') || '' },
			library: library,
			multiple: multiple ? true : false
		});

		frame.on('select', function () {
			var selection = frame.state().get('selection');
			var $preview = $field.children('.kit-media-preview');
			var size = String($field.attr('data-size') || 'medium');
			var ids = syncMedia($field);

			if (!multiple) {
				$preview.empty();
				ids = [];
			}

			selection.each(function (model) {
				var att = model.toJSON ? model.toJSON() : model.attributes;
				var id = parseInt(att.id, 10);
				if (!id || ids.indexOf(id) !== -1) {
					return;
				}
				if (multiple && max > 0 && ids.length >= max) {
					return;
				}
				if (isFile) {
					$preview.append(buildFileItem(id, att));
					ids.push(id);
					return;
				}
				var url = getAttachmentPreviewUrl(model, size);
				if (!url) {
					return;
				}
				$preview.append(buildMediaItem(id, url));
				ids.push(id);
			});

			syncMedia($field);
		});

		frame.open();
	}

	function initMedia($scope) {
		$scope.find('.kit-media-field').each(function () {
			var $field = $(this);
			if ($field.data('kitMediaInit')) {
				return;
			}
			$field.data('kitMediaInit', true);

			$field.on('click', '.kit-media-add', function (e) {
				e.preventDefault();
				openMediaFrame($field);
			});

			$field.on('click', '.kit-media-remove', function (e) {
				e.preventDefault();
				$(this).closest('.kit-media-item').remove();
				syncMedia($field);
			});
		});
	}

	/* ---------------------------------------------------------------------
	 * Color fields
	 * ------------------------------------------------------------------ */

	function normalizeHex(raw) {
		var v = $.trim(String(raw === undefined || raw === null ? '' : raw)).toLowerCase();
		if (v === '') {
			return '';
		}
		if (v.charAt(0) !== '#') {
			v = '#' + v;
		}
		if (/^#[0-9a-f]{3}$/.test(v)) {
			v = '#' + v.charAt(1) + v.charAt(1) + v.charAt(2) + v.charAt(2) + v.charAt(3) + v.charAt(3);
		}
		if (/^#[0-9a-f]{6}$/.test(v) || /^#[0-9a-f]{8}$/.test(v)) {
			return v;
		}
		return '';
	}

	function initColors($scope) {
		$scope.find('.kit-color-field').each(function () {
			var $field = $(this);
			if ($field.data('kitColorInit')) {
				return;
			}
			$field.data('kitColorInit', true);
			var $picker = $field.find('.kit-color-picker');
			var $text = $field.find('.kit-color-text');

			$picker.on('input change', function () {
				$text.val(this.value).trigger('change');
			});

			$text.on('input change', function () {
				var hex = normalizeHex(this.value);
				if (hex) {
					$picker.val(hex.slice(0, 7));
				}
			});

			$text.on('blur', function () {
				var hex = normalizeHex(this.value);
				if (hex) {
					this.value = hex;
					$picker.val(hex.slice(0, 7));
					$text.trigger('change');
				}
			});
		});
	}

	/* ---------------------------------------------------------------------
	 * Conditional logic
	 * ------------------------------------------------------------------ */

	function parseConditional($field) {
		var raw = $field.attr('data-kit-conditional');
		if (!raw) {
			return null;
		}
		try {
			var parsed = JSON.parse(raw);
			if ($.isArray(parsed) && parsed.length) {
				return parsed;
			}
		} catch (e) {
			// Ignore malformed rules.
		}
		return null;
	}

	function getOwnInputs($target) {
		return $target.find('input, select, textarea').filter(function () {
			return $(this).closest('.kit-field')[0] === $target[0];
		});
	}

	function readFieldValues($target) {
		var type = String($target.attr('data-kit-type') || '');
		var $own = getOwnInputs($target);

		if (type === 'true_false') {
			var $cb = $own.filter('.kit-truefalse-input');
			return $cb.length ? ($cb.is(':checked') ? ['1'] : ['0']) : [];
		}
		if (type === 'image' || type === 'gallery' || type === 'file') {
			var media = $own.filter('.kit-media-value').val();
			return media ? String(media).split(',') : [];
		}
		if (type === 'date') {
			var dv = $own.filter('.kit-date-value').val();
			return dv ? [String(dv)] : [];
		}
		if (type === 'color') {
			var cv = $own.filter('.kit-color-text').val();
			return cv ? [String(cv)] : [];
		}
		if (type === 'radio') {
			var rv = $own.filter('input[type="radio"]:checked').val();
			return rv !== undefined ? [String(rv)] : [];
		}
		if (type === 'select' || type === 'checkbox') {
			var vals = [];
			$own.each(function () {
				if (this.tagName === 'SELECT') {
					$(this).find('option:checked').each(function () {
						vals.push(String(this.value));
					});
				} else if (this.tagName === 'INPUT' && this.type === 'checkbox' && this.checked) {
					vals.push(String(this.value));
				} else if (this.tagName === 'INPUT' && this.type === 'radio' && this.checked) {
					vals.push(String(this.value));
				}
			});
			return vals;
		}
		if (type === 'wysiwyg') {
			var $ta = $own.filter('textarea').first();
			var taId = $ta.attr('id');
			if (taId && window.tinymce && window.tinymce.get(taId)) {
				var content = window.tinymce.get(taId).getContent() || '';
				return $.trim(content) === '' ? [] : [String(content)];
			}
			var taVal = $ta.length ? String($ta.val() || '') : '';
			return $.trim(taVal) === '' ? [] : [taVal];
		}
		if (type === 'link') {
			var lv = $own.filter('input[type="url"]').first().val();
			return lv ? [String(lv)] : [];
		}
		if (type === 'repeater' || type === 'group') {
			return [];
		}

		var $first = $own.filter('input:not([type="hidden"]), textarea, select').first();
		if (!$first.length) {
			return [];
		}
		var val = $first.val();
		if ($.isArray(val)) {
			return val.map(String);
		}
		return (val === undefined || val === null || String(val) === '') ? [] : [String(val)];
	}

	function isValuesEmpty(vals) {
		if (!vals.length) {
			return true;
		}
		for (var i = 0; i < vals.length; i++) {
			if ($.trim(String(vals[i])) !== '') {
				return false;
			}
		}
		return true;
	}

	function evalRule(rule, vals) {
		var op = String(rule.operator || '==');
		var expected = (rule.value === undefined || rule.value === null) ? '' : String(rule.value);
		var empty = isValuesEmpty(vals);
		var has = function (v) { return vals.indexOf(String(v)) !== -1; };
		var contains = function (v) {
			for (var i = 0; i < vals.length; i++) {
				if (String(vals[i]).indexOf(v) !== -1) {
					return true;
				}
			}
			return false;
		};

		switch (op) {
			case 'empty':
				return empty;
			case 'not_empty':
				return !empty;
			case 'checked':
				return has('1');
			case 'unchecked':
				return !has('1');
			case 'contains':
				return expected !== '' && contains(expected);
			case 'not_contains':
				return expected === '' || !contains(expected);
			case '!=':
				return expected === '' ? !empty : !has(expected);
			case '>':
			case '<':
			case '>=':
			case '<=':
				var raw = vals.length ? vals[0] : '';
				var a = parseFloat(raw);
				var b = parseFloat(expected);
				if (isNaN(a) || isNaN(b)) {
					return false;
				}
				if (op === '>') { return a > b; }
				if (op === '<') { return a < b; }
				if (op === '>=') { return a >= b; }
				return a <= b;
			case '==':
			default:
				if (expected === '') {
					return empty;
				}
				return has(expected);
		}
	}

	function findConditionalTarget($scope, key) {
		var found = $();
		$scope.find('.kit-field[data-kit-field]').each(function () {
			var $candidate = $(this);
			if ($candidate.attr('data-kit-field') !== key) {
				return;
			}
			if (getScope($candidate)[0] === $scope[0]) {
				found = $candidate;
				return false;
			}
			return true;
		});
		return found;
	}

	function evalConditional(logic, $scope) {
		for (var g = 0; g < logic.length; g++) {
			var group = logic[g];
			if (!$.isArray(group) || !group.length) {
				continue;
			}
			var ok = true;
			for (var r = 0; r < group.length; r++) {
				var rule = group[r] || {};
				var $target = findConditionalTarget($scope, String(rule.field || ''));
				var vals = $target.length ? readFieldValues($target) : [];
				if (!evalRule(rule, vals)) {
					ok = false;
					break;
				}
			}
			if (ok) {
				return true;
			}
		}
		return false;
	}

	function applyConditionals($root) {
		var $ctx = ($root && $root.length) ? $root : $(document);
		var $fields = $ctx.find('.kit-field[data-kit-conditional]');
		if ($ctx.is && $ctx.is('.kit-field[data-kit-conditional]')) {
			$fields = $fields.add($ctx);
		}
		$fields.each(function () {
			var $field = $(this);
			var logic = parseConditional($field);
			if (!logic) {
				return;
			}
			var $scope = getScope($field);
			if (!$scope.length) {
				return;
			}
			var visible = evalConditional(logic, $scope);
			$field.toggleClass('kit-conditional-hidden', !visible);
			if (visible) {
				$field.removeAttr('hidden');
			} else {
				$field.attr('hidden', 'hidden');
			}
		});
	}

	function bindEditorConditionals(editor) {
		if (!editor || editor.__kitCondBound) {
			return;
		}
		editor.__kitCondBound = true;
		var handler = function () {
			var $ta = $('#' + editor.id);
			if ($ta.length) {
				applyConditionals(getScope($ta.closest('.kit-field')));
			}
		};
		editor.on('change keyup input', handler);
	}

	function initConditionalEditors() {
		if (!window.tinymce) {
			return;
		}
		var editors = window.tinymce.editors || [];
		for (var i = 0; i < editors.length; i++) {
			bindEditorConditionals(editors[i]);
		}
		if (window.tinymce.on) {
			window.tinymce.on('AddEditor', function (e) {
				bindEditorConditionals(e.editor);
			});
		}
	}

	/* ---------------------------------------------------------------------
	 * Repeaters
	 * ------------------------------------------------------------------ */

	function getDirectRows($rep) {
		return $rep
			.children('.kit-repeater-body')
			.children('.kit-repeater-scroll')
			.children('.kit-repeater-inner')
			.children('.kit-repeater-rows')
			.children('.kit-repeater-row');
	}

	function getTemplate($rep) {
		return $rep.children('.kit-repeater-body').children('template.kit-repeater-template').first();
	}

	function ownsRepeater($rep, el) {
		return $(el).closest('.kit-repeater-admin')[0] === $rep[0];
	}

	function getNextRowIndex($rep) {
		var max = -1;
		getDirectRows($rep).each(function () {
			var idx = parseInt($(this).attr('data-kit-index'), 10);
			if (!isNaN(idx) && idx > max) {
				max = idx;
			}
		});
		return max + 1;
	}

	function clearDropMarkers($rep) {
		getDirectRows($rep).removeClass('kit-drag-over-before kit-drag-over-after');
	}

	function updateRepeater($rep) {
		var $rows = getDirectRows($rep);
		var count = $rows.length;
		var min = parseInt($rep.attr('data-min'), 10) || 0;
		var max = parseInt($rep.attr('data-max'), 10) || 0;
		var $body = $rep.children('.kit-repeater-body');
		var $count = $body.children('.kit-repeater-actions').children('.kit-repeater-count');
		var $add = $body.children('.kit-repeater-actions').children('.kit-repeater-add');

		$count.text('Rows: ' + count + (max > 0 ? ' (max ' + max + ')' : ''));
		$add.prop('disabled', max > 0 && count >= max);

		var locked = count <= min;
		$rows.each(function (position) {
			var $row = $(this);
			$row.children('.kit-repeater-row-head').children('.kit-repeater-row-title').text('Item ' + (position + 1));
			$row.find('.kit-repeater-remove').filter(function () {
				// Only the remove button that belongs to this row (not to a nested repeater).
				var $btnRow = $(this).closest('.kit-repeater-row');
				return $btnRow[0] === $row[0];
			}).prop('disabled', locked);
		});
	}

	function addRepeaterRow($rep) {
		var $tpl = getTemplate($rep);
		if (!$tpl.length) {
			return null;
		}
		var $rows = $rep
			.children('.kit-repeater-body')
			.children('.kit-repeater-scroll')
			.children('.kit-repeater-inner')
			.children('.kit-repeater-rows');
		if (!$rows.length) {
			return null;
		}

		var token = String($rep.attr('data-index-token') || '__INDEX__');
		var index = getNextRowIndex($rep);
		var html = '';

		try {
			html = $tpl[0].innerHTML || '';
		} catch (e) {
			html = $tpl.html() || '';
		}
		if (!html) {
			return null;
		}

		html = html.split(token).join(String(index)).trim();
		var $row = $(html);
		if (!$row.length) {
			return null;
		}

		$rows.append($row);
		$row.addClass('kit-row-enter');
		window.setTimeout(function () {
			$row.removeClass('kit-row-enter');
		}, 30);

		initFields($row);
		updateRepeater($rep);
		return $row;
	}

	function getRowRectElement($row) {
		if ($row.hasClass('kit-repeater-row--table')) {
			var cell = $row.children('.kit-repeater-cell').get(0);
			if (cell) {
				return cell;
			}
		}
		return $row.get(0);
	}

	function initRepeaters($scope) {
		var $reps = $scope.find('.kit-repeater-admin');
		if ($scope.is && $scope.is('.kit-repeater-admin')) {
			$reps = $reps.add($scope);
		}

		$reps.each(function () {
			var $rep = $(this);
			if ($rep.data('kitRepInit')) {
				return;
			}
			$rep.data('kitRepInit', true);

			$rep.on('click.kitrep', '.kit-repeater-add', function (e) {
				e.preventDefault();
				if ($(this).prop('disabled') || !ownsRepeater($rep, this)) {
					return;
				}
				var $row = addRepeaterRow($rep);
				if ($row) {
					try {
						$row.get(0).scrollIntoView({ block: 'nearest', behavior: 'smooth' });
					} catch (err) {
						$row.get(0).scrollIntoView(false);
					}
				}
			});

			$rep.on('click.kitrep', '.kit-repeater-remove', function (e) {
				e.preventDefault();
				var $row = $(this).closest('.kit-repeater-row');
				if (!$row.length || !ownsRepeater($rep, $row[0]) || !ownsRepeater($rep, this)) {
					return;
				}
				var min = parseInt($rep.attr('data-min'), 10) || 0;
				if (getDirectRows($rep).length <= min) {
					return;
				}
				$row.remove();
				updateRepeater($rep);
				applyConditionals(getScope($rep));
			});

			// Drag & drop sorting.
			$rep.on('dragstart.kitrep', '.kit-repeater-handle', function (e) {
				var $row = $(this).closest('.kit-repeater-row');
				if (!$row.length || !ownsRepeater($rep, $row[0]) || !ownsRepeater($rep, this)) {
					return;
				}
				dragState = { rep: $rep, row: $row.get(0) };
				$row.addClass('is-dragging');
				if (e.originalEvent && e.originalEvent.dataTransfer) {
					try {
						e.originalEvent.dataTransfer.effectAllowed = 'move';
						e.originalEvent.dataTransfer.setData('text/plain', 'kitfields-row');
					} catch (err) {
						// IE fallback.
					}
				}
			});

			$rep.on('dragend.kitrep', '.kit-repeater-handle', function () {
				if (dragState && dragState.rep[0] === $rep[0]) {
					$(dragState.row).removeClass('is-dragging');
					clearDropMarkers($rep);
					dragState = null;
				}
			});

			$rep.on('dragover.kitrep', '.kit-repeater-row', function (e) {
				if (!dragState || dragState.rep[0] !== $rep[0] || dragState.row === this || !ownsRepeater($rep, this)) {
					return;
				}
				e.preventDefault();
				if (e.originalEvent && e.originalEvent.dataTransfer) {
					e.originalEvent.dataTransfer.dropEffect = 'move';
				}
				var rectEl = getRowRectElement($(this));
				var rect = rectEl.getBoundingClientRect();
				var clientY = e.originalEvent ? e.originalEvent.clientY : 0;
				var after = clientY > rect.top + rect.height / 2;
				clearDropMarkers($rep);
				$(this).addClass(after ? 'kit-drag-over-after' : 'kit-drag-over-before');
			});

			$rep.on('drop.kitrep', '.kit-repeater-row', function (e) {
				if (!dragState || dragState.rep[0] !== $rep[0] || dragState.row === this || !ownsRepeater($rep, this)) {
					return;
				}
				e.preventDefault();
				var $target = $(this);
				var $source = $(dragState.row);
				var rectEl = getRowRectElement($target);
				var rect = rectEl.getBoundingClientRect();
				var clientY = e.originalEvent ? e.originalEvent.clientY : 0;
				var after = clientY > rect.top + rect.height / 2;

				if (after) {
					$source.insertAfter($target);
				} else {
					$source.insertBefore($target);
				}
				$source.removeClass('is-dragging');
				clearDropMarkers($rep);
				dragState = null;
				updateRepeater($rep);
				applyConditionals(getScope($rep));
				applyConditionals($source);
			});

			// Make sure the minimum number of rows exists.
			var min = parseInt($rep.attr('data-min'), 10) || 0;
			while (getDirectRows($rep).length < min && getTemplate($rep).length) {
				if (!addRepeaterRow($rep)) {
					break;
				}
			}
			updateRepeater($rep);
		});
	}

	/* ---------------------------------------------------------------------
	 * Tabs
	 * ------------------------------------------------------------------ */

	function initTabs($scope) {
		$scope.find('.kit-tabs').each(function () {
			var $root = $(this);
			if ($root.data('kitTabsInit')) {
				return;
			}
			$root.data('kitTabsInit', true);

			var tabsId = String($root.attr('data-kit-tabs-id') || '');
			var storageKey = tabsId ? 'kitfields_tabs_' + tabsId : '';
			var $nav = $root.children('.kit-tabs-nav');
			var $panels = $root.children('.kit-tabs-panels').children('.kit-tab-panel');

			function activate(index, persist) {
				var $btn = $nav.children('.kit-tab-button').filter('[data-kit-tab="' + String(index) + '"]');
				if (!$btn.length) {
					return;
				}
				$nav.children('.kit-tab-button').removeClass('is-active').attr('aria-selected', 'false');
				$btn.addClass('is-active').attr('aria-selected', 'true');
				$panels.attr('hidden', 'hidden').removeClass('is-active');
				$panels.filter('[data-kit-tab-panel="' + String(index) + '"]').removeAttr('hidden').addClass('is-active');
				if (window.KitFieldsFields && window.KitFieldsFields.applyConditionals) {
					window.KitFieldsFields.applyConditionals($root.closest('.kit-fields'));
				}
				if (persist && storageKey) {
					try {
						window.localStorage.setItem(storageKey, String(index));
					} catch (e) {
						// Storage may be unavailable.
					}
				}
			}

			$root.on('click', '.kit-tab-button', function (e) {
				e.preventDefault();
				activate($(this).attr('data-kit-tab'), true);
			});

			if (storageKey) {
				var stored = null;
				try {
					stored = window.localStorage.getItem(storageKey);
				} catch (e) {
					stored = null;
				}
				if (stored !== null && $nav.children('.kit-tab-button').filter('[data-kit-tab="' + String(stored) + '"]').length) {
					activate(stored, false);
				}
			}
		});
	}

	/* ---------------------------------------------------------------------
	 * Init
	 * ------------------------------------------------------------------ */

	function initFields($scope) {
		var $ctx = $scope ? $($scope) : $(document);
		initDatepickers($ctx);
		initMedia($ctx);
		initColors($ctx);
		initTabs($ctx);
		initRepeaters($ctx);
		initConditionalEditors();
		if ($ctx.is(document)) {
			applyConditionals($(document));
		} else {
			var $sc = getScope($ctx);
			applyConditionals($sc.length ? $sc : $(document));
		}
	}

	window.KitFieldsFields = {
		init: initFields,
		initRepeaters: initRepeaters,
		applyConditionals: applyConditionals
	};

	$(document).on('input change keyup', '.kit-fields input, .kit-fields select, .kit-fields textarea', function () {
		applyConditionals(getScope($(this)));
	});

	$(document).on('kitfields:changed', '.kit-repeater-row, .kit-group, .kit-fields', function () {
		applyConditionals($(this));
	});

	$(function () {
		initFields(document);
	});
})(jQuery);
