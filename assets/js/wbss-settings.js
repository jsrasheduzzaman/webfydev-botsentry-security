(function () {
	'use strict';

	function getConfig() {
		return window.wbssSettings || { ajaxUrl: '', nonce: '', strings: {} };
	}

	function getString(key, fallback) {
		var cfg = getConfig();
		return (cfg.strings && cfg.strings[key]) || fallback;
	}

	var SECTIONS = {
		'wbss-settings-general-form': {
			section: 'general',
			badge: 'wbss-settings-general-badge',
			savedKey: 'saved'
		},
		'wbss-settings-privacy-form': {
			section: 'privacy',
			badge: 'wbss-settings-privacy-badge',
			savedKey: 'saved'
		},
		'wbss-settings-advanced-form': {
			section: 'advanced',
			badge: 'wbss-settings-advanced-badge',
			savedKey: 'saved'
		}
	};
	var savedSettings = {};

	function mountForm(formId, holderId, templateId, scope) {
		var holder = document.getElementById(holderId);
		var template = document.getElementById(templateId);
		if (!holder || !template || holder.querySelector('#' + formId)) {
			return;
		}
		holder.replaceChildren(template.content.cloneNode(true));
		var form = scope ? holder.querySelector('#' + formId) : null;
		if (form && savedSettings[scope]) {
			syncFormFromResponse(form, scope, { settings: savedSettings });
		}
	}

	function mount() {
		mountForm('wbss-settings-general-form', 'bs-settings-general-live', 'wbss-settings-general-template', 'general');
		mountForm('wbss-settings-privacy-form', 'bs-settings-privacy-live', 'wbss-settings-privacy-template', 'privacy');
		mountForm('wbss-settings-advanced-form', 'bs-settings-advanced-live', 'wbss-settings-advanced-template', 'advanced');
		mountForm('wbss-settings-tools-badge', 'bs-settings-tools-live', 'wbss-settings-tools-template');
	}

	window.wbssMountSettings = mount;

	function setStatus(form, text, isError) {
		var el = form ? form.querySelector('.wbss-save-status') : null;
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

	function collectFields(form) {
		var params = {};
		var fields = form.querySelectorAll('input[name], select[name], textarea[name]');
		Array.prototype.forEach.call(fields, function (field) {
			if (field.name && field.name !== '_wpnonce' && (field.type !== 'radio' || field.checked)) {
				params[field.name] = field.type === 'checkbox' ? (field.checked ? '1' : '0') : field.value;
			}
		});
		return params;
	}

	function updateBadges(data) {
		if (!data) {
			return;
		}
		if (typeof data.badge_html === 'string') {
			updateBadge('wbss-settings-general-badge', 'wbss-settings-general-template', data.badge_html);
		}
		if (typeof data.privacy_badge_html === 'string') {
			updateBadge('wbss-settings-privacy-badge', 'wbss-settings-privacy-template', data.privacy_badge_html);
		}
		if (typeof data.advanced_badge_html === 'string') {
			updateBadge('wbss-settings-advanced-badge', 'wbss-settings-advanced-template', data.advanced_badge_html);
		}
	}

	function updateBadge(badgeId, templateId, html) {
		var badge = document.getElementById(badgeId);
		if (badge) {
			badge.innerHTML = html;
		}

		var template = document.getElementById(templateId);
		var templateBadge = template && template.content ? template.content.querySelector('#' + badgeId) : null;
		if (templateBadge) {
			templateBadge.innerHTML = html;
		}
	}

	function syncFormFromResponse(form, scope, data) {
		var settings = data && data.settings ? data.settings[scope] : null;
		if (!settings && data && data.settings) {
			settings = data.settings;
		}
		if (!settings) {
			return;
		}
		savedSettings[scope] = settings;
		Object.keys(settings).forEach(function (key) {
			var field = form.elements.namedItem(key);
			if (field && settings[key] !== null && typeof settings[key] !== 'undefined') {
				if (field.type === 'checkbox') {
					field.checked = Boolean(settings[key]);
				} else {
					field.value = typeof settings[key] === 'boolean' ? (settings[key] ? '1' : '0') : String(settings[key]);
				}
			}
		});
	}

	function syncTemplateFromResponse(scope, data) {
		var templates = {
			general: 'wbss-settings-general-template',
			privacy: 'wbss-settings-privacy-template',
			advanced: 'wbss-settings-advanced-template'
		};
		var templateId = templates[scope];
		var template = templateId ? document.getElementById(templateId) : null;
		var form = template && template.content ? template.content.querySelector('form') : null;
		if (form) {
			syncFormFromResponse(form, scope, data);
		}
	}

	function syncRobotsSettings(data) {
		var settings = data && data.settings ? data.settings.robots_txt : null;
		if (!settings) {
			return;
		}

		var fields = {
			enabled: 'wbss-robots-enabled',
			include_ai: 'wbss-robots-include-ai',
			include_search: 'wbss-robots-include-search',
			include_custom_ua: 'wbss-robots-include-custom-ua',
			include_allow_directives: 'wbss-robots-include-allow'
		};
		var template = document.getElementById('wbss-robots-txt-template');

		Object.keys(fields).forEach(function (key) {
			var id = fields[key];
			var field = document.getElementById(id);
			var templateField = template && template.content ? template.content.querySelector('#' + id) : null;
			var checked = Boolean(settings[key]);
			if (field) {
				field.checked = checked;
			}
			if (templateField) {
				templateField.checked = checked;
			}
		});

		var preview = data.robots_preview || {};
		var previewTargets = [
			document.getElementById('wbss-robots-preview-code'),
			template && template.content ? template.content.querySelector('#wbss-robots-preview-code') : null
		];
		previewTargets.forEach(function (target) {
			if (target && typeof preview.output === 'string') {
				target.textContent = preview.output;
			}
		});

		var countTargets = [
			document.getElementById('wbss-robots-directive-count'),
			template && template.content ? template.content.querySelector('#wbss-robots-directive-count') : null
		];
		countTargets.forEach(function (target) {
			if (target && typeof preview.directive_count === 'number') {
				target.textContent = preview.directive_count + ' directive(s)';
			}
		});

		var badgeTargets = [
			document.getElementById('wbss-robots-status-badge'),
			template && template.content ? template.content.querySelector('#wbss-robots-status-badge') : null
		];
		badgeTargets.forEach(function (target) {
			if (target) {
				target.textContent = settings.enabled ? 'Active' : 'Inactive';
				target.className = 'bs-badge ' + (settings.enabled ? 'bs-badge-green' : 'bs-badge-neutral');
			}
		});
	}

	function handleFormSubmit(event) {
		var form = event.target;
		var config = form && form.id ? SECTIONS[form.id] : null;
		if (!config) {
			return;
		}
		event.preventDefault();

		var submitBtn = form.querySelector('button[type="submit"]');

		setStatus(form, getString('saving', 'Saving…'));
		if (submitBtn) {
			submitBtn.disabled = true;
		}

		var params = collectFields(form);
		params.section = config.section;

		post('wbss_save_settings', params).then(function (json) {
			if (json && json.success && json.data) {
				updateBadges(json.data);
				syncFormFromResponse(form, config.section, json.data);
				syncTemplateFromResponse(config.section, json.data);
				setStatus(form, json.data.message || getString(config.savedKey, 'Saved.'));
			} else {
				setStatus(form, (json && json.data && json.data.message) ? json.data.message : getString('requestFailed', 'The request failed.'), true);
			}
		}).catch(function () {
			setStatus(form, getString('requestFailed', 'The request failed.'), true);
		}).finally(function () {
			if (submitBtn) {
				submitBtn.disabled = false;
			}
		});
	}

	function handleResetClick(event) {
		var target = event.target;
		var button = target && target.closest ? target.closest('[data-wbss-reset-settings]') : null;
		if (!button) {
			return;
		}

		var scope = button.getAttribute('data-wbss-reset-settings');
		var form = button.closest('form');
		if (!scope || !form) {
			return;
		}
		if (!window.confirm(getString('confirmReset', 'Restore the safe default settings for this section?'))) {
			return;
		}

		setStatus(form, getString('restoring', 'Restoring defaults…'));

		post('wbss_reset_settings', { scope: scope }).then(function (json) {
			if (json && json.success && json.data) {
				updateBadges(json.data);
				syncFormFromResponse(form, scope, json.data);
				syncTemplateFromResponse(scope, json.data);
				setStatus(form, json.data.message || getString('restored', 'Settings restored to their defaults.'));
			} else {
				setStatus(form, (json && json.data && json.data.message) ? json.data.message : getString('requestFailed', 'The request failed.'), true);
			}
		}).catch(function () {
			setStatus(form, getString('requestFailed', 'The request failed.'), true);
		});
	}

	function handleAdvancedToggleClick(event) {
		var target = event.target;
		var button = target && target.closest ? target.closest('[data-wbss-advanced-toggle]') : null;
		if (!button) {
			return;
		}

		var drawerId = button.getAttribute('aria-controls');
		var drawer = drawerId ? document.getElementById(drawerId) : null;
		if (!drawer) {
			return;
		}

		drawer.hidden = !drawer.hidden;
		button.setAttribute('aria-expanded', drawer.hidden ? 'false' : 'true');
	}

	function setToolsStatus(text, isError) {
		var el = document.getElementById('wbss-tools-status');
		if (!el) {
			return;
		}
		el.textContent = text || '';
		el.className = 'wbss-save-status' + (isError ? ' wbss-save-status-error' : (text ? ' wbss-save-status-success' : ''));
	}

	function syncAllMountedForms(data) {
		if (!data || !data.settings) {
			return;
		}
		Object.keys(SECTIONS).forEach(function (formId) {
			var form = document.getElementById(formId);
			if (form) {
				syncFormFromResponse(form, SECTIONS[formId].section, data);
			}
			syncTemplateFromResponse(SECTIONS[formId].section, data);
		});
		syncRobotsSettings(data);
	}

	function renderCompatResults(checks) {
		var box = document.getElementById('wbss-tools-compat-results');
		if (!box) {
			return;
		}
		box.textContent = '';
		if (!Array.isArray(checks) || !checks.length) {
			box.hidden = true;
			return;
		}
		var list = document.createElement('div');
		list.className = 'wbss-compat-list';
		checks.forEach(function (item) {
			var row = document.createElement('div');
			row.className = 'wbss-compat-row';

			var copy = document.createElement('div');
			var title = document.createElement('strong');
			title.textContent = item.label || '';
			var detail = document.createElement('small');
			detail.textContent = item.detail || '';
			copy.appendChild(title);
			copy.appendChild(detail);

			var badge = document.createElement('span');
			badge.className = 'bs-badge ' + (item.status === 'warn' ? 'bs-badge-amber' : 'bs-badge-green');
			badge.textContent = item.status === 'warn' ? 'Review' : 'OK';

			row.appendChild(copy);
			row.appendChild(badge);
			list.appendChild(row);
		});
		box.appendChild(list);
		box.hidden = false;
	}

	function handleToolClick(event) {
		var target = event.target;
		var button = target && target.closest ? target.closest('[data-wbss-tool]') : null;
		if (!button) {
			return;
		}

		var tool = button.getAttribute('data-wbss-tool');
		if (tool === 'export') {
			button.disabled = true;
			setToolsStatus('Exporting…');
			post('wbss_export_settings', {}).then(function (json) {
				if (json && json.success && json.data && typeof json.data.content === 'string') {
					var blob = new window.Blob([json.data.content], { type: 'application/json' });
					var url = window.URL.createObjectURL(blob);
					var link = document.createElement('a');
					link.href = url;
					link.download = json.data.filename || 'botsentry-settings.json';
					document.body.appendChild(link);
					link.click();
					link.remove();
					window.URL.revokeObjectURL(url);
					setToolsStatus(json.data.message || 'Settings exported.');
				} else {
					setToolsStatus((json && json.data && json.data.message) ? json.data.message : getString('requestFailed', 'The request failed.'), true);
				}
			}).catch(function () {
				setToolsStatus(getString('requestFailed', 'The request failed.'), true);
			}).finally(function () {
				button.disabled = false;
			});
			return;
		}

		if (tool === 'import') {
			var fileInput = document.getElementById('wbss-tools-import-file');
			if (fileInput) {
				fileInput.value = '';
				fileInput.click();
			}
			return;
		}

		if (tool === 'compat') {
			button.disabled = true;
			setToolsStatus('Running compatibility check…');
			post('wbss_compatibility_check', {}).then(function (json) {
				if (json && json.success && json.data) {
					renderCompatResults(json.data.checks);
					setToolsStatus(json.data.message || 'Compatibility check complete.');
				} else {
					setToolsStatus((json && json.data && json.data.message) ? json.data.message : getString('requestFailed', 'The request failed.'), true);
				}
			}).catch(function () {
				setToolsStatus(getString('requestFailed', 'The request failed.'), true);
			}).finally(function () {
				button.disabled = false;
			});
			return;
		}

		if (tool === 'reset-all') {
			if (!window.confirm('Restore all General, Privacy & Logs, and Advanced settings to their safe defaults?')) {
				return;
			}
			button.disabled = true;
			setToolsStatus(getString('restoring', 'Restoring defaults…'));
			post('wbss_reset_settings', { scope: 'all' }).then(function (json) {
				if (json && json.success && json.data) {
					updateBadges(json.data);
					syncAllMountedForms(json.data);
					setToolsStatus(json.data.message || getString('restored', 'Settings restored to their defaults.'));
				} else {
					setToolsStatus((json && json.data && json.data.message) ? json.data.message : getString('requestFailed', 'The request failed.'), true);
				}
			}).catch(function () {
				setToolsStatus(getString('requestFailed', 'The request failed.'), true);
			}).finally(function () {
				button.disabled = false;
			});
		}
	}

	function handleImportFileChange(event) {
		var input = event.target;
		if (!input || input.id !== 'wbss-tools-import-file' || !input.files || !input.files.length) {
			return;
		}

		var file = input.files[0];
		if (!file.name.toLowerCase().endsWith('.json')) {
			setToolsStatus('Only .json settings backup files are allowed.', true);
			input.value = '';
			return;
		}
		if (file.size <= 0 || file.size > 262144) {
			setToolsStatus('Settings file must be between 1 byte and 256 KB.', true);
			input.value = '';
			return;
		}

		var cfg = getConfig();
		var formData = new window.FormData();
		formData.append('action', 'wbss_import_settings');
		formData.append('_wpnonce', cfg.nonce || '');
		formData.append('file', file);

		setToolsStatus('Importing settings…');
		window.fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData
		}).then(function (response) {
			return response.json().catch(function () {
				return null;
			});
		}).then(function (json) {
			if (json && json.success && json.data) {
				updateBadges(json.data);
				syncAllMountedForms(json.data);
				setToolsStatus(json.data.message || 'Settings imported.');
			} else {
				setToolsStatus((json && json.data && json.data.message) ? json.data.message : getString('requestFailed', 'The request failed.'), true);
			}
		}).catch(function () {
			setToolsStatus(getString('requestFailed', 'The request failed.'), true);
		}).finally(function () {
			input.value = '';
		});
	}

	document.addEventListener('submit', handleFormSubmit);
	document.addEventListener('click', handleResetClick);
	document.addEventListener('click', handleAdvancedToggleClick);
	document.addEventListener('click', handleToolClick);
	document.addEventListener('change', handleImportFileChange);

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', mount);
	} else {
		mount();
	}
})();