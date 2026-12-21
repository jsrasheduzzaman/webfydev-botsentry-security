(function () {
	'use strict';

	function getConfig() {
		return window.wbssTrafficControl || { ajaxUrl: '', strings: {}, errors: {} };
	}

	function getString(key, fallback) {
		var cfg = getConfig();
		return (cfg.strings && cfg.strings[key]) || fallback;
	}

	function mountRateLimiting() {
		var holder = document.getElementById('bs-rate-limit-live');
		var template = document.getElementById('wbss-rate-limiting-template');
		if (!holder || !template || holder.querySelector('#wbss-rate-limiting-form')) {
			return;
		}
		holder.replaceChildren(template.content.cloneNode(true));
	}

	function mountIpManagement() {
		var holder = document.getElementById('bs-ip-management-live');
		var template = document.getElementById('wbss-ip-management-template');
		if (!holder || !template || holder.querySelector('#wbss-ip-rule-form')) {
			return;
		}
		holder.replaceChildren(template.content.cloneNode(true));
	}

	function mount() {
		mountRateLimiting();
		mountIpManagement();
	}

	window.wbssMountTrafficControl = mount;

	function setStatus(id, text, isError) {
		var el = document.getElementById(id);
		if (!el) {
			return;
		}
		el.textContent = text || '';
		el.className = 'wbss-save-status' + (isError ? ' wbss-save-status-error' : (text ? ' wbss-save-status-success' : ''));
	}

	function post(action, params) {
		var cfg = getConfig();
		var body = new window.URLSearchParams();
		body.append('action', action);
		body.append('_wpnonce', cfg.nonce || '');
		Object.keys(params || {}).forEach(function (key) {
			body.append(key, params[key]);
		});

		return window.fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (response) {
			return response.json().catch(function () {
				return null;
			});
		});
	}

	function handleRateLimitingSubmit(event) {
		var form = event.target;
		if (!form || form.id !== 'wbss-rate-limiting-form') {
			return;
		}
		event.preventDefault();

		var submitBtn = document.getElementById('wbss-rate-limiting-submit');
		var preset = form.elements.namedItem('wbss_rate_limiting_settings[preset]').value;
		var limits = (getConfig().presets || {})[preset];

		setStatus('wbss-rate-limiting-save-status', getString('saving', 'Saving…'));
		if (submitBtn) {
			submitBtn.disabled = true;
		}

		post('wbss_save_rate_limiting', {
			'wbss_rate_limiting_settings[enabled]': form.querySelector('[name="wbss_rate_limiting_settings[enabled]"]').value,
			'wbss_rate_limiting_settings[preset]': preset,
			'wbss_rate_limiting_settings[mode]': form.querySelector('[name="wbss_rate_limiting_settings[mode]"]').value,
			'wbss_rate_limiting_settings[window_seconds]': limits ? limits.window_seconds : form.elements.namedItem('wbss_rate_limiting_settings[window_seconds]').value,
			'wbss_rate_limiting_settings[max_requests]': limits ? limits.max_requests : form.elements.namedItem('wbss_rate_limiting_settings[max_requests]').value
		}).then(function (json) {
			if (json && json.success && json.data) {
				var badge = document.getElementById('wbss-rate-limiting-badge');
				if (badge && typeof json.data.badge_html === 'string') {
					badge.innerHTML = json.data.badge_html;
				}
				setStatus('wbss-rate-limiting-save-status', json.data.message || getString('saved', 'Saved.'));
			} else {
				setStatus('wbss-rate-limiting-save-status', (json && json.data && json.data.message) ? json.data.message : getString('requestFailed', 'The request failed.'), true);
			}
		}).catch(function () {
			setStatus('wbss-rate-limiting-save-status', getString('requestFailed', 'The request failed.'), true);
		}).finally(function () {
			if (submitBtn) {
				submitBtn.disabled = false;
			}
		});
	}

	function updateIpCounts(allowCount, blockCount) {
		var allowBadge = document.getElementById('wbss-ip-allow-count-badge');
		var blockBadge = document.getElementById('wbss-ip-block-count-badge');
		if (allowBadge && typeof allowCount === 'string') {
			allowBadge.textContent = allowCount + ' ' + getString('allowedLabel', 'allowed');
		}
		if (blockBadge && typeof blockCount === 'string') {
			blockBadge.textContent = blockCount + ' ' + getString('blockedLabel', 'blocked');
		}
	}

	function addEmptyRowIfNeeded() {
		var body = document.getElementById('wbss-ip-rules-body');
		if (!body) {
			return;
		}
		if (body.querySelectorAll('[data-wbss-ip-rule-id]').length === 0) {
			var row = document.createElement('tr');
			row.className = 'wbss-ip-empty-row';
			var cell = document.createElement('td');
			cell.colSpan = 5;
			cell.textContent = getString('emptyRow', 'No IP rules yet. Add your first rule above.');
			row.appendChild(cell);
			body.appendChild(row);
		}
	}

	function handleIpFormSubmit(event) {
		var form = event.target;
		if (!form || form.id !== 'wbss-ip-rule-form') {
			return;
		}
		event.preventDefault();

		var cfg = getConfig();
		var ipInput = document.getElementById('wbss-ip-address');
		var typeSelect = document.getElementById('wbss-ip-type');
		var noteInput = document.getElementById('wbss-ip-note');
		var submitBtn = document.getElementById('wbss-ip-submit');
		var ip = ipInput ? ipInput.value.trim() : '';
		var type = typeSelect ? typeSelect.value : 'block';

		if (type === 'block' && cfg.adminIp && ip.toLowerCase() === String(cfg.adminIp).toLowerCase()) {
			if (!window.confirm(getString('selfBlockConfirm', 'This is your current IP address. Blocking it may lock you out. Continue?'))) {
				return;
			}
		}

		setStatus('wbss-ip-save-status', getString('saving', 'Saving…'));
		if (submitBtn) {
			submitBtn.disabled = true;
		}

		post('wbss_add_ip_rule', {
			type: type,
			ip: ip,
			note: noteInput ? noteInput.value.trim() : ''
		}).then(function (json) {
			if (json && json.success && json.data) {
				var body = document.getElementById('wbss-ip-rules-body');
				var emptyRow = body ? body.querySelector('.wbss-ip-empty-row') : null;
				if (emptyRow) {
					emptyRow.remove();
				}
				if (body && typeof json.data.rule_html === 'string') {
					var wrapper = document.createElement('tbody');
					wrapper.innerHTML = json.data.rule_html.trim();
					while (wrapper.firstChild) {
						body.appendChild(wrapper.firstChild);
					}
				}
				updateIpCounts(json.data.allow_count, json.data.block_count);
				setStatus('wbss-ip-save-status', json.data.message || getString('added', 'IP rule added.'));
				if (ipInput) {
					ipInput.value = '';
				}
				if (noteInput) {
					noteInput.value = '';
				}
			} else {
				setStatus('wbss-ip-save-status', (json && json.data && json.data.message) ? json.data.message : getString('requestFailed', 'The request failed.'), true);
			}
		}).catch(function () {
			setStatus('wbss-ip-save-status', getString('requestFailed', 'The request failed.'), true);
		}).finally(function () {
			if (submitBtn) {
				submitBtn.disabled = false;
			}
		});
	}

	function handleIpDeleteClick(event) {
		var button = event.target.closest ? event.target.closest('[data-wbss-delete-ip-rule]') : null;
		if (!button) {
			return;
		}

		if (!window.confirm(getString('deleteConfirm', 'Remove this IP rule?'))) {
			return;
		}

		var ruleId = button.getAttribute('data-wbss-delete-ip-rule');
		var type = button.getAttribute('data-wbss-delete-ip-type') || '';
		var row = button.closest('tr');

		setStatus('wbss-ip-save-status', getString('deleting', 'Removing…'));

		post('wbss_delete_ip_rule', {
			rule_id: ruleId,
			type: type
		}).then(function (json) {
			if (json && json.success && json.data) {
				if (row) {
					row.remove();
				}
				addEmptyRowIfNeeded();
				updateIpCounts(json.data.allow_count, json.data.block_count);
				setStatus('wbss-ip-save-status', json.data.message || getString('removed', 'IP rule removed.'));
			} else {
				setStatus('wbss-ip-save-status', (json && json.data && json.data.message) ? json.data.message : getString('requestFailed', 'The request failed.'), true);
				if (json && json.data && json.data.code === 'rule_not_found' && row) {
					row.remove();
					addEmptyRowIfNeeded();
				}
			}
		}).catch(function () {
			setStatus('wbss-ip-save-status', getString('requestFailed', 'The request failed.'), true);
		});
	}

	document.addEventListener('submit', function (event) {
		if (event.target && event.target.id === 'wbss-rate-limiting-form') {
			handleRateLimitingSubmit(event);
			return;
		}
		if (event.target && event.target.id === 'wbss-ip-rule-form') {
			handleIpFormSubmit(event);
		}
	});

	document.addEventListener('change', function (event) {
		var choice = event.target;
		if (choice.matches('#wbss-rate-limiting-form .wbss-rate-option input:checked')) {
			var fields = document.getElementById('wbss-rate-limiting-details');
			fields.hidden = choice.value !== 'custom';
			fields.disabled = fields.hidden;
		}
	});

	document.addEventListener('click', handleIpDeleteClick);

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', mount);
	} else {
		mount();
	}
})();