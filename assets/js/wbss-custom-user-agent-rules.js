(function () {
	'use strict';

	var config = window.wbssCustomUserAgentRules || {};
	var activeElementBeforeEdit = null;
	var saving = false;
	var toggling = false;
	var deleting = false;

	function message(key, fallback) {
		return config.strings && config.strings[key] ? config.strings[key] : fallback;
	}

	function mount() {
		var holder = document.getElementById('bs-custom-ua-live');
		var template = document.getElementById('wbss-custom-user-agent-template');
		if (!holder || !template || holder.querySelector('#wbss-custom-ua-form')) {
			return;
		}
		holder.replaceChildren(template.content.cloneNode(true));
		updateChecklist();
	}

	function editOverlay() {
		return document.getElementById('wbss-ua-edit-overlay');
	}

	function visibleEditOverlay() {
		var overlay = editOverlay();
		return overlay && !overlay.hidden ? overlay : null;
	}

	function getFormField(form, name) {
		return form.querySelector('[name="' + name + '"]');
	}

	function activeForm() {
		var overlay = visibleEditOverlay();
		return overlay ? overlay.querySelector('form') : document.getElementById('wbss-custom-ua-form');
	}

	function setChecklistItem(key, state, detail) {
		var item = document.querySelector('[data-wbss-safety-check="' + key + '"]');
		if (!item) {
			return;
		}
		var icon = item.querySelector('.bs-check-icon');
		var dashicon = icon ? icon.querySelector('.dashicons') : null;
		var badge = item.querySelector('.bs-badge');
		var stateLabel = state === 'passed'
			? message('checkReady', 'Ready')
			: state === 'failed'
				? message('checkUnsafe', 'Not safe')
				: state === 'warning'
					? message('checkReview', 'Review')
					: message('checkWaiting', 'Waiting for input');
		var iconName = state === 'passed' ? 'dashicons-yes' : state === 'failed' ? 'dashicons-no' : 'dashicons-minus';

		if (icon) {
			icon.classList.toggle('done', state === 'passed');
			icon.classList.toggle('warning', state === 'warning');
			icon.classList.toggle('failed', state === 'failed');
			icon.classList.toggle('demo', state === 'pending');
		}
		if (dashicon) {
			dashicon.className = 'dashicons ' + iconName;
		}
		if (badge) {
			badge.className = 'bs-badge bs-badge-' + (state === 'passed' ? 'green' : state === 'failed' ? 'red' : state === 'warning' ? 'amber' : 'neutral');
			badge.textContent = stateLabel;
		}
		var description = item.querySelector('[data-wbss-safety-detail]');
		if (description) {
			description.textContent = detail;
		}
	}

	function isBroadSignature(value) {
		var tokens = Array.isArray(config.broadTokens) ? config.broadTokens : [];
		var normalized = value.toLowerCase().replace(/^\s+|\s+$/g, '');
		return tokens.some(function (token) {
			var escaped = String(token).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
			return new RegExp('^' + escaped + '(?:$|[\\/\\s._-])', 'i').test(normalized);
		});
	}

	function protectedOverlap(value) {
		var tokens = Array.isArray(config.protectedTokens) ? config.protectedTokens : [];
		var normalized = value.toLowerCase();
		return tokens.some(function (token) {
			token = String(token).toLowerCase();
			return normalized.indexOf(token) !== -1 || token.indexOf(normalized) !== -1;
		});
	}

	function matchesLiteral(value, candidate, matchType) {
		value = value.toLowerCase();
		candidate = String(candidate).toLowerCase();
		return matchType === 'exact' ? value === candidate : candidate.indexOf(value) !== -1 || value.indexOf(candidate) !== -1;
	}

	function findOverlaps(value, matchType, form) {
		var found = [];
		(Array.isArray(config.catalogue) ? config.catalogue : []).forEach(function (entry) {
			var signatures = Array.isArray(entry.signatures) ? entry.signatures : [];
			if (signatures.some(function (signature) { return matchesLiteral(value, signature, matchType); })) {
				found.push(entry.name);
			}
		});

		var currentId = getFormField(form, 'wbss_ua_rule_id');
		var skipId = currentId ? currentId.value : '';
		document.querySelectorAll('#wbss-custom-rules-table tbody tr[data-wbss-rule-id]').forEach(function (row) {
			if (row.getAttribute('data-wbss-rule-id') === skipId || row.getAttribute('data-wbss-rule-enabled') !== '1') {
				return;
			}
			var existing = row.getAttribute('data-wbss-rule-value') || '';
			if (!existing) {
				return;
			}
			var existingType = row.getAttribute('data-wbss-rule-match-type') || 'contains';
			var overlaps = matchType === 'exact' && existingType === 'exact'
				? value.toLowerCase() === existing.toLowerCase()
				: matchType === 'exact'
					? value.toLowerCase().indexOf(existing.toLowerCase()) !== -1
					: existingType === 'exact'
						? existing.toLowerCase().indexOf(value.toLowerCase()) !== -1
						: value.toLowerCase().indexOf(existing.toLowerCase()) !== -1 || existing.toLowerCase().indexOf(value.toLowerCase()) !== -1;
			if (overlaps) {
				found.push(row.getAttribute('data-wbss-rule-name') || 'an enabled custom rule');
			}
		});
		return found.filter(function (name, index, list) {
			return list.indexOf(name) === index;
		});
	}

	function formatMatches(names) {
		var visibleNames = names.slice(0, 3);
		if (names.length > visibleNames.length) {
			visibleNames.push(message('moreMatches', 'Additional matches:') + ' ' + String(names.length - visibleNames.length));
		}
		return message('previewMatches', 'Possible overlap with:') + ' ' + visibleNames.join(', ');
	}

	function updateChecklist() {
		var form = activeForm();
		if (!form) {
			return;
		}
		var valueField = getFormField(form, 'wbss_ua_value');
		var typeField = getFormField(form, 'wbss_ua_match_type');
		var actionField = getFormField(form, 'wbss_ua_action');
		if (!valueField || !typeField || !actionField) {
			return;
		}

		var value = valueField.value.replace(/^\s+|\s+$/g, '');
		var length = Array.from(value).length;
		var valid = length >= 3 && length <= 256 && !isBroadSignature(value);
		var isProtected = value !== '' && protectedOverlap(value);
		var broad = value !== '' && isBroadSignature(value);
		var lengthTooShort = length > 0 && length < 3;
		var lengthTooLong = length > 256;
		var signatureState = 'pending';
		var signatureDetail = message('signatureEmpty', 'Enter a signature to validate it.');

		if (lengthTooShort) {
			signatureState = 'failed';
			signatureDetail = message('signatureShort', 'Use at least 3 characters.');
		} else if (lengthTooLong) {
			signatureState = 'failed';
			signatureDetail = message('signatureLong', 'Use no more than 256 characters.');
		} else if (broad) {
			signatureState = 'failed';
			signatureDetail = message('signatureBroad', 'This generic prefix may match legitimate browsers or many unrelated bots.');
		} else if (valid) {
			signatureState = 'passed';
			signatureDetail = message('signatureValid', 'Signature length and specificity look valid.');
		}
		setChecklistItem('signature', signatureState, signatureDetail);

		var protectedState = value === '' ? 'pending' : isProtected ? 'failed' : 'passed';
		var protectedDetail = value === ''
			? message('protectedEmpty', 'Protected crawler signatures are checked as you type.')
			: isProtected
				? message('protectedFound', 'This pattern overlaps a protected search crawler and cannot be saved.')
				: message('protectedClear', 'No protected search crawler overlap detected.');
		setChecklistItem('protected', protectedState, protectedDetail);

		if (value === '') {
			setChecklistItem('preview', 'pending', message('previewEmpty', 'Enter a signature to preview possible overlaps.'));
		} else {
			var overlaps = findOverlaps(value, typeField.value, form);
			setChecklistItem('preview', overlaps.length ? 'warning' : 'passed', overlaps.length ? formatMatches(overlaps) : message('previewNone', 'No catalogue or enabled custom-rule overlap detected.'));
		}

		var isBlock = actionField.value === 'block';
		setChecklistItem('block', isBlock ? 'warning' : 'passed', isBlock
			? message('blockSelected', 'Block action selected. You will be asked to confirm before saving.')
			: message('noBlockSelected', 'Allow or Monitor is selected; no blocking confirmation is needed.'));
	}

	function openEdit(button) {
		var overlay = editOverlay();
		var row = button.closest('tr[data-wbss-rule-id]');
		var form = overlay ? overlay.querySelector('form') : null;
		if (!overlay || !row || !form) {
			return;
		}
		activeElementBeforeEdit = document.activeElement;
		getFormField(form, 'wbss_ua_rule_id').value = row.getAttribute('data-wbss-rule-id') || '';
		getFormField(form, 'wbss_ua_name').value = row.getAttribute('data-wbss-rule-name') || '';
		getFormField(form, 'wbss_ua_match_type').value = row.getAttribute('data-wbss-rule-match-type') || 'contains';
		getFormField(form, 'wbss_ua_value').value = row.getAttribute('data-wbss-rule-value') || '';
		getFormField(form, 'wbss_ua_action').value = row.getAttribute('data-wbss-rule-action') || 'monitor';
		getFormField(form, 'wbss_ua_note').value = row.getAttribute('data-wbss-rule-note') || '';
		var modalStatus = document.getElementById('wbss-ua-edit-status');
		if (modalStatus) {
			modalStatus.textContent = '';
			modalStatus.className = 'wbss-ua-edit-status';
		}
		overlay.hidden = false;
		updateChecklist();
		var focusTarget = document.getElementById('wbss-ua-edit-name');
		if (focusTarget) {
			focusTarget.focus();
		}
	}

	function closeEdit() {
		var overlay = visibleEditOverlay();
		if (!overlay) {
			return;
		}
		overlay.hidden = true;
		var form = overlay.querySelector('form');
		if (form) {
			form.reset();
		}
		var modalStatus = document.getElementById('wbss-ua-edit-status');
		if (modalStatus) {
			modalStatus.textContent = '';
			modalStatus.className = 'wbss-ua-edit-status';
		}
		if (activeElementBeforeEdit && typeof activeElementBeforeEdit.focus === 'function') {
			activeElementBeforeEdit.focus();
		}
		activeElementBeforeEdit = null;
		updateChecklist();
	}

	function setSaveStatus(text, failed, form) {
		var globalStatus = document.getElementById('wbss-ua-save-status');
		var modalStatus = document.getElementById('wbss-ua-edit-status');
		var target = form && form.id === 'wbss-custom-ua-edit-form' ? modalStatus : globalStatus;
		if (target) {
			target.textContent = text;
			target.classList.toggle('is-error', !!failed);
			target.classList.toggle('is-success', !failed && text !== '');
		}
	}

	function findRuleRow(ruleId) {
		var rows = document.querySelectorAll('#wbss-custom-rules-table tbody tr[data-wbss-rule-id]');
		for (var i = 0; i < rows.length; i++) {
			if (rows[i].getAttribute('data-wbss-rule-id') === ruleId) {
				return rows[i];
			}
		}
		return null;
	}

	function updateRuleRow(ruleId, rowHtml) {
		var table = document.getElementById('wbss-custom-rules-table');
		var body = table ? table.querySelector('tbody') : null;
		if (!body || typeof rowHtml !== 'string') {
			throw new Error('The saved rule response did not contain a table row.');
		}
		var template = document.createElement('template');
		template.innerHTML = rowHtml;
		var replacement = template.content.firstElementChild;
		if (!replacement || replacement.tagName !== 'TR' || replacement.getAttribute('data-wbss-rule-id') !== ruleId) {
			throw new Error('The saved rule response contained an invalid table row.');
		}
		var existing = findRuleRow(ruleId);
		if (existing) {
			existing.replaceWith(replacement);
		} else {
			var emptyRow = body.querySelector('tr td[colspan="5"]');
			if (emptyRow) {
				emptyRow.closest('tr').remove();
			}
			body.appendChild(replacement);
		}
		return replacement;
	}

	function saveRule(form) {
		if (saving) {
			return;
		}
		var action = getFormField(form, 'wbss_ua_action');
		if (action && action.value === 'block' && !window.confirm(message('blockConfirm', 'This rule will block requests matching the signature. Continue?'))) {
			return;
		}

		var configNonce = getFormField(form, '_wpnonce') || getFormField(form, 'wbss_ua_edit_nonce');
		if (!config.ajaxUrl || !configNonce || !configNonce.value) {
			setSaveStatus(message('requestFailed', 'Could not save this rule. Please try again.'), true, form);
			return;
		}
		saving = true;
		var submit = form.querySelector('[type="submit"]');
		if (submit) {
			submit.disabled = true;
		}
		var overlay = visibleEditOverlay();
		if (overlay) {
			overlay.querySelectorAll('[data-wbss-close-edit]').forEach(function (button) {
				button.disabled = true;
			});
		}
		setSaveStatus(message('saving', 'Saving…'), false, form);
		var body = new FormData(form);
		body.set('action', 'wbss_custom_user_agent_save');
		body.set('_wpnonce', configNonce.value);

		fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		}).then(function (response) {
			return response.json().catch(function () {
				throw new Error(message('invalidResponse', 'The server returned an invalid response. Reload the page and try again.'));
			}).then(function (payload) {
				if (!response.ok || !payload || payload.success !== true || !payload.data) {
					var error = payload && payload.data && payload.data.message ? payload.data.message : message('requestFailed', 'Could not save this rule. Please try again.');
					throw new Error(error);
				}
				return payload.data;
			});
		}).then(function (data) {
			var updatedRow = updateRuleRow(data.rule_id, data.rule_html);
			var counter = document.getElementById('wbss-rules-count');
			if (counter && data.count_text) {
				counter.textContent = data.count_text;
			}
			form.reset();
			setSaveStatus(data.message || message('requestFailed', 'Could not save this rule. Please try again.'), false, form);
			if (form.id === 'wbss-custom-ua-edit-form') {
				activeElementBeforeEdit = updatedRow.querySelector('[data-wbss-edit-rule]');
				closeEdit();
				setSaveStatus(data.message, false, document.getElementById('wbss-custom-ua-form'));
			}
			updateChecklist();
		}).catch(function (error) {
			setSaveStatus(error.message || message('requestFailed', 'Could not save this rule. Please try again.'), true, form);
		}).finally(function () {
			saving = false;
			if (submit) {
				submit.disabled = false;
			}
			if (overlay) {
				overlay.querySelectorAll('[data-wbss-close-edit]').forEach(function (button) {
					button.disabled = false;
				});
			}
		});
	}

	function toggleRule(form) {
		if (toggling || deleting) {
			return;
		}

		var nonce = getFormField(form, '_wpnonce');
		if (!config.ajaxUrl || !nonce || !nonce.value) {
			setSaveStatus(message('requestFailed', 'Could not update this rule. Please try again.'), true, form);
			return;
		}

		toggling = true;
		var operationButtons = document.querySelectorAll('#wbss-custom-rules-table .wbss-operation-button');
		Array.prototype.forEach.call(operationButtons, function (button) {
			button.disabled = true;
		});
		setSaveStatus(message('updating', 'Updating…'), false, form);

		var body = new FormData(form);
		body.set('action', 'wbss_custom_user_agent_toggle');
		fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		}).then(function (response) {
			return response.json().catch(function () {
				throw new Error(message('invalidResponse', 'The server returned an invalid response. Reload the page and try again.'));
			}).then(function (payload) {
				if (!response.ok || !payload || payload.success !== true || !payload.data) {
					var error = payload && payload.data && payload.data.message ? payload.data.message : message('requestFailed', 'Could not update this rule. Please try again.');
					throw new Error(error);
				}
				return payload.data;
			});
		}).then(function (data) {
			var updatedRow = updateRuleRow(data.rule_id, data.rule_html);
			var counter = document.getElementById('wbss-rules-count');
			if (counter && data.count_text) {
				counter.textContent = data.count_text;
			}
			var updatedToggle = updatedRow.querySelector('.wbss-operation-form [type="submit"]');
			if (updatedToggle) {
				updatedToggle.focus();
			}
			setSaveStatus(data.message, false, form);
			updateChecklist();
		}).catch(function (error) {
			setSaveStatus(error.message || message('requestFailed', 'Could not update this rule. Please try again.'), true, form);
		}).finally(function () {
			toggling = false;
			Array.prototype.forEach.call(operationButtons, function (button) {
				button.disabled = false;
			});
		});
	}

	function deleteRule(form) {
		if (toggling || deleting) {
			return;
		}

		var nonce = getFormField(form, '_wpnonce');
		if (!config.ajaxUrl || !nonce || !nonce.value) {
			setSaveStatus(message('requestFailed', 'Could not delete this rule. Please try again.'), true, form);
			return;
		}

		deleting = true;
		var operationButtons = document.querySelectorAll('#wbss-custom-rules-table .wbss-operation-button');
		var focusTarget = null;
		Array.prototype.forEach.call(operationButtons, function (button) {
			button.disabled = true;
		});
		setSaveStatus(message('deleting', 'Deleting…'), false, form);

		var body = new FormData(form);
		body.set('action', 'wbss_custom_user_agent_delete');
		fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		}).then(function (response) {
			return response.json().catch(function () {
				throw new Error(message('invalidResponse', 'The server returned an invalid response. Reload the page and try again.'));
			}).then(function (payload) {
				if (!response.ok || !payload || payload.success !== true || !payload.data) {
					var error = payload && payload.data && payload.data.message ? payload.data.message : message('requestFailed', 'Could not delete this rule. Please try again.');
					throw new Error(error);
				}
				return payload.data;
			});
		}).then(function (data) {
			var row = form.closest('tr[data-wbss-rule-id]');
			if (!row || row.getAttribute('data-wbss-rule-id') !== data.rule_id) {
				throw new Error(message('invalidResponse', 'The server returned an invalid response. Reload the page and try again.'));
			}
			var focusRow = row.nextElementSibling && row.nextElementSibling.matches('tr[data-wbss-rule-id]')
				? row.nextElementSibling
				: row.previousElementSibling && row.previousElementSibling.matches('tr[data-wbss-rule-id]')
					? row.previousElementSibling
					: null;
			row.remove();

			var tableBody = document.querySelector('#wbss-custom-rules-table tbody');
			if (tableBody && !tableBody.querySelector('tr[data-wbss-rule-id]')) {
				var emptyRow = document.createElement('tr');
				var emptyCell = document.createElement('td');
				emptyCell.colSpan = 5;
				emptyCell.textContent = message('noRules', 'No custom rules yet. Add your first rule above.');
				emptyRow.appendChild(emptyCell);
				tableBody.appendChild(emptyRow);
			}
			var counter = document.getElementById('wbss-rules-count');
			if (counter && data.count_text) {
				counter.textContent = data.count_text;
			}
			focusTarget = focusRow ? focusRow.querySelector('.wbss-operation-button') : document.getElementById('wbss-ua-name');
			setSaveStatus(data.message, false, form);
			updateChecklist();
		}).catch(function (error) {
			setSaveStatus(error.message || message('requestFailed', 'Could not delete this rule. Please try again.'), true, form);
		}).finally(function () {
			deleting = false;
			Array.prototype.forEach.call(operationButtons, function (button) {
				button.disabled = false;
			});
			if (focusTarget) {
				focusTarget.focus();
			}
		});
	}

	function trapFocus(event, dialog) {
		var focusable = dialog.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])');
		if (!focusable.length) {
			event.preventDefault();
			dialog.focus();
			return;
		}
		var first = focusable[0];
		var last = focusable[focusable.length - 1];
		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	}

	window.wbssMountCustomUserAgentRules = mount;

	document.addEventListener('click', function (event) {
		var editButton = event.target.closest('[data-wbss-edit-rule]');
		if (editButton) {
			openEdit(editButton);
			return;
		}
		if (event.target.closest('[data-wbss-close-edit]')) {
			if (!saving) {
				closeEdit();
			}
			return;
		}
		var overlay = visibleEditOverlay();
		if (!saving && overlay && event.target === overlay) {
			closeEdit();
		}
	});

	document.addEventListener('input', function (event) {
		if (event.target.closest('#wbss-custom-ua-form, #wbss-custom-ua-edit-form')) {
			updateChecklist();
		}
	});

	document.addEventListener('change', function (event) {
		if (event.target.closest('#wbss-custom-ua-form, #wbss-custom-ua-edit-form')) {
			updateChecklist();
		}
	});

	document.addEventListener('keydown', function (event) {
		var overlay = visibleEditOverlay();
		if (!overlay) {
			return;
		}
		if (event.key === 'Escape') {
			event.preventDefault();
			if (!saving) {
				closeEdit();
			}
			return;
		}
		if (event.key === 'Tab') {
			trapFocus(event, overlay.querySelector('[role="dialog"]'));
		}
	});

	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (form.classList && form.classList.contains('wbss-delete-form')) {
			var button = form.querySelector('[data-wbss-delete-rule]');
			var name = button ? button.getAttribute('data-wbss-delete-rule') : 'this rule';
			if (!window.confirm('Delete custom User-Agent rule "' + name + '"? This cannot be undone.')) {
				event.preventDefault();
				return;
			}
			event.preventDefault();
			deleteRule(form);
			return;
		}
		if (form.classList && form.classList.contains('wbss-operation-form')) {
			event.preventDefault();
			toggleRule(form);
			return;
		}
		if (form.id === 'wbss-custom-ua-form' || form.id === 'wbss-custom-ua-edit-form') {
			event.preventDefault();
			saveRule(form);
		}
	});

	mount();
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', mount);
	}
})();
