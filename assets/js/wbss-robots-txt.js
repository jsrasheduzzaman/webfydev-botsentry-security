(function () {
	'use strict';

	function getConfig() {
		return window.wbssRobotsTxt || { ajaxUrl: '', messages: {} };
	}

	function mount() {
		var holder = document.getElementById('bs-robots-txt-live');
		var template = document.getElementById('wbss-robots-txt-template');
		if (!holder || !template || holder.querySelector('#wbss-robots-txt-form')) {
			return;
		}
		holder.replaceChildren(template.content.cloneNode(true));
	}

	window.wbssMountRobotsTxt = mount;

	function getFormSettings(form) {
		return {
			enabled: form.querySelector('#wbss-robots-enabled') && form.querySelector('#wbss-robots-enabled').checked ? '1' : '0',
			include_ai: form.querySelector('#wbss-robots-include-ai') && form.querySelector('#wbss-robots-include-ai').checked ? '1' : '0',
			include_search: form.querySelector('#wbss-robots-include-search') && form.querySelector('#wbss-robots-include-search').checked ? '1' : '0',
			include_custom_ua: form.querySelector('#wbss-robots-include-custom-ua') && form.querySelector('#wbss-robots-include-custom-ua').checked ? '1' : '0',
			include_allow_directives: form.querySelector('#wbss-robots-include-allow') && form.querySelector('#wbss-robots-include-allow').checked ? '1' : '0'
		};
	}

	function syncTemplateFromForm(form) {
		var template = document.getElementById('wbss-robots-txt-template');
		if (!template || !template.content) {
			return;
		}
		[
			'wbss-robots-enabled',
			'wbss-robots-include-ai',
			'wbss-robots-include-search',
			'wbss-robots-include-custom-ua',
			'wbss-robots-include-allow'
		].forEach(function (id) {
			var src = form.querySelector('#' + id);
			var dst = template.content.querySelector('#' + id);
			if (src && dst) {
				dst.checked = src.checked;
			}
		});
	}

	function updatePreviewDom(root, data, saved) {
		var pre = root.querySelector('#wbss-robots-preview-code');
		var count = root.querySelector('#wbss-robots-directive-count');
		var badge = root.querySelector('#wbss-robots-status-badge');
		pre.textContent = data.output;
		count.textContent = data.directive_label;
		if (saved) {
			badge.textContent = data.status_label;
			badge.className = 'bs-badge ' + (data.enabled ? 'bs-badge-green' : 'bs-badge-neutral');
		}
	}

	function sendRequest(form, action) {
		var cfg = getConfig();
		var status = form.querySelector('#wbss-robots-save-status');
		var controls = form.querySelectorAll('button, input[type="checkbox"]');
		var saving = action === 'wbss_save_robots_txt';
		var nonceInput = form.querySelector('input[name="_wpnonce"]');
		var body = new window.URLSearchParams();
		var settings = getFormSettings(form);

		body.append('action', action);
		body.append('option_page', 'wbss_robots_txt');
		body.append('_wpnonce', nonceInput ? nonceInput.value : '');
		Object.keys(settings).forEach(function (key) {
			body.append('wbss_robots_txt_settings[' + key + ']', settings[key]);
		});

		status.className = 'wbss-save-status wbss-save-status-saving';
		status.textContent = saving ? cfg.messages.saving : cfg.messages.previewing;
		controls.forEach(function (control) { control.disabled = true; });

		window.fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then(function (response) { return response.json(); })
			.then(function (json) {
				if (!json || !json.success || !json.data) {
					status.className = 'wbss-save-status wbss-save-status-error';
					status.textContent = (json && json.data && json.data.message) || cfg.messages.error;
					return;
				}
				updatePreviewDom(form.closest('.bs-panel'), json.data, saving);
				var template = document.getElementById('wbss-robots-txt-template');
				if (saving && template) {
					syncTemplateFromForm(form);
					updatePreviewDom(template.content, json.data, true);
				}
				status.className = 'wbss-save-status wbss-save-status-success';
				status.textContent = json.data.message || cfg.messages.saved;
			})
			.catch(function () {
				status.className = 'wbss-save-status wbss-save-status-error';
				status.textContent = cfg.messages.error;
			})
			.finally(function () {
				controls.forEach(function (control) { control.disabled = false; });
			});
	}

	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (!form || form.id !== 'wbss-robots-txt-form') {
			return;
		}
		event.preventDefault();
		sendRequest(form, 'wbss_save_robots_txt');
	});

	document.addEventListener('click', function (event) {
		var previewBtn = event.target.closest ? event.target.closest('#wbss-robots-preview-btn') : null;
		if (previewBtn) {
			var form = document.getElementById('wbss-robots-txt-form');
			if (form) {
				sendRequest(form, 'wbss_preview_robots_txt');
			}
			return;
		}
		var resetBtn = event.target.closest ? event.target.closest('#wbss-robots-reset-btn') : null;
		if (resetBtn) {
			var resetForm = document.getElementById('wbss-robots-txt-form');
			if (!resetForm) {
				return;
			}
			var cfg = getConfig();
			if (!window.confirm(cfg.messages.resetConfirm || 'Reset robots.txt settings to safe defaults and save?')) {
				return;
			}
			resetForm.querySelector('#wbss-robots-enabled').checked = false;
			resetForm.querySelector('#wbss-robots-include-ai').checked = true;
			resetForm.querySelector('#wbss-robots-include-search').checked = true;
			resetForm.querySelector('#wbss-robots-include-custom-ua').checked = true;
			resetForm.querySelector('#wbss-robots-include-allow').checked = false;
			sendRequest(resetForm, 'wbss_save_robots_txt');
		}
	});

	mount();
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', mount);
	}
})();