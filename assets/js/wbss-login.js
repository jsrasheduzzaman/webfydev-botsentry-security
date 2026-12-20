(function () {
	'use strict';
	const config = window.wbssLogin;
	const route = '[data-wbss-form="route"]';

	function refresh(task) {
		if (document.getElementById('botsentry-app')) {
			const tab = ['brute-force', 'honeypot', 'sessions'].includes(task) ? task : (['route', 'restore'].includes(task) ? 'custom-url' : '2fa');
			window.location.hash = 'wbss-' + tab;
		}
		window.location.reload();
	}

	async function send(box, task, body) {
		if (box.getAttribute('aria-busy') === 'true') return;
		const status = box.querySelector('[role="status"]');
		box.setAttribute('aria-busy', 'true');
		status.textContent = config.working;
		let error = config.error;
		try {
			if (task === 'route') {
				error = config.blocked;
				const slug = body.get('wbss_slug');
				if (!/^[a-z][a-z0-9-]{2,59}$/.test(slug)) throw new Error();
				const url = new URL(slug + '/', box.dataset.home);
				if (url.origin !== location.origin) throw new Error();
				const probe = await fetch(url, {
					method: 'POST', credentials: 'same-origin', redirect: 'error', cache: 'no-store',
					body: new URLSearchParams({ wbss_slug: slug, wbss_probe: config.probe })
				});
				const result = await probe.json();
				if (!probe.ok || !result.success || typeof result.data !== 'string') throw new Error();
				body.set('proof', result.data);
			}
			body.set('action', 'wbss_login_settings');
			body.set('task', task);
			body.set('nonce', config.nonce);
			const response = await fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', redirect: 'error', body });
			const json = await response.json();
			if (!response.ok || !json.success) {
				status.textContent = typeof json.data === 'string' ? json.data : error;
				return;
			}
			status.textContent = '';
			if (json.data.key) {
				box.querySelector('code').textContent = json.data.key;
				box.querySelector('[data-wbss-task="begin"]').remove();
				box.querySelectorAll('[data-setup], [data-code-row], [data-wbss-task="confirm"]').forEach(el => { el.hidden = false; });
				box.querySelector('[data-code]').focus();
			} else if (json.data.codes) {
				box.querySelector('[data-wbss-controls]').remove();
				box.querySelector('pre').textContent = json.data.codes.join('\n');
				box.querySelector('[data-recovery]').hidden = false;
				box.querySelector('[data-wbss-task="done"]').focus();
			} else if (json.data.saved) {
				refresh(task);
			}
		} catch (e) {
			status.textContent = error;
		} finally {
			box.removeAttribute('aria-busy');
		}
	}

	window.addEventListener('pagehide', function () {
		document.querySelectorAll('#wbss-factor input').forEach(input => { input.value = ''; });
		document.querySelectorAll('#wbss-factor code, #wbss-factor pre').forEach(el => { el.textContent = ''; });
	});
	document.addEventListener('keydown', function (event) {
		if (event.key !== 'Enter' || !event.target.closest('#wbss-factor input')) return;
		event.preventDefault();
		if (event.target.matches('[data-code]')) {
			const confirm = document.querySelector('#wbss-factor [data-wbss-task="confirm"]');
			if (confirm && !confirm.hidden) confirm.click();
		}
	}, true);
	document.addEventListener('input', function (event) {
		const form = event.target.closest(route);
		if (!form) return;
		const slug = form.elements.wbss_slug;
		form.querySelector('output').textContent = slug.validity.valid ? form.dataset.home + slug.value + '/' : '';
	});
	document.addEventListener('submit', function (event) {
		const form = event.target.closest('[data-wbss-form]');
		if (!form) return;
		event.preventDefault();
		send(form, form.dataset.wbssForm, new FormData(form));
	});
	document.addEventListener('click', function (event) {
		const revoke = event.target.closest('[data-wbss-revoke]');
		if (revoke) {
			if (!window.confirm(revoke.dataset.confirm)) return;
			const body = new FormData();
			body.set('target', revoke.dataset.wbssRevoke);
			body.set('proof', revoke.dataset.proof);
			send(revoke.closest('#wbss-sessions'), 'sessions', body);
			return;
		}
		const button = event.target.closest('[data-wbss-task]');
		if (!button) return;
		const task = button.dataset.wbssTask;
		if (task === 'done') return refresh(task);
		const box = button.closest('#wbss-factor');
		const current = box.querySelector('[data-current]');
		const code = box.querySelector('[data-code]');
		const body = new FormData();
		body.set('current', current.value);
		body.set('code', code.value.trim());
		code.value = '';
		if (task !== 'begin') current.value = '';
		send(box, task, body);
	});
})();
