(function () {
	'use strict';
	const config = window.wbssLogin;
	const route = '[data-wbss-form="route"]';

	async function refresh(box, task, target) {
		const dashboard = document.getElementById('botsentry-app');
		const panel = dashboard ? 'dashboard' : task === 'sessions' ? 'sessions' : 'factor';
		const body = new URLSearchParams({ action: 'wbss_login_settings', task: 'refresh', nonce: config.nonce, panel, target: target || '' });
		const status = box.querySelector('[role="status"]');
		status.classList.remove('wbss-saved');
		status.textContent = config.working;
		box.setAttribute('aria-busy', 'true');
		try {
			const response = await fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', redirect: 'error', body });
			const json = await response.json();
			if (!response.ok || !json.success || typeof json.data !== 'string') throw new Error();
			const fragment = document.createElement('template');
			fragment.innerHTML = json.data;
			let replacement = fragment.content.firstElementChild;
			let previous = box;
			if (dashboard) {
				const tab = ['brute-force', 'honeypot', 'sessions'].includes(task) ? task : (['route', 'restore'].includes(task) ? 'custom-url' : '2fa');
				const template = fragment.content.querySelector('#wbss-login-' + tab);
				if (!template) throw new Error();
				fragment.content.querySelectorAll('template[id^="wbss-login-"]').forEach(item => {
					const cached = document.getElementById(item.id);
					if (cached) cached.replaceWith(item.cloneNode(true));
				});
				if (!box.isConnected) return;
				if (tab === 'custom-url') {
					previous = box.closest('.wbss-login-box');
					replacement = template.content.firstElementChild;
				} else {
					const selector = box.id ? '#' + box.id : '[data-wbss-form="' + task + '"]';
					replacement = template.content.querySelector(selector);
				}
			}
			if (!replacement || !replacement.querySelector('[role="status"]')) throw new Error();
			previous.replaceWith(replacement);
			const message = replacement.querySelector('[role="status"]');
			message.classList.add('wbss-saved');
			message.textContent = config.saved;
			message.tabIndex = -1;
			message.focus({ preventScroll: true });
		} catch (error) {
			status.textContent = config.stale;
		} finally {
			box.removeAttribute('aria-busy');
		}
	}

	async function send(box, task, body) {
		if (box.getAttribute('aria-busy') === 'true') return;
		const status = box.querySelector('[role="status"]');
		box.setAttribute('aria-busy', 'true');
		status.classList.remove('wbss-saved');
		status.textContent = config.working;
		let error = config.error;
		try {
			if (task === 'route') {
				error = config.blocked;
				const slug = body.get('wbss_slug').replace(/^\/|\/$/g, '');
				body.set('wbss_slug', slug);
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
				const qr = box.querySelector('[data-qr]');
				try {
					qr.hidden = !window.wbssDrawQr(qr.querySelector('canvas'), json.data.key, json.data.account);
				} catch (e) {
					qr.hidden = true;
				}
				box.querySelector('details').open = qr.hidden;
				box.querySelector('[data-first]').hidden = true;
				box.querySelector('[data-wbss-task="begin"]').hidden = true;
				box.querySelectorAll('[data-setup], [data-code-row], [data-wbss-task="cancel"], [data-wbss-task="confirm"]').forEach(el => { el.hidden = false; });
				box.querySelector('[data-code]').focus();
			} else if (json.data.codes) {
				box.querySelector('[data-wbss-controls]').remove();
				box.querySelector('[data-factor-state]').hidden = true;
				box.querySelector('pre').textContent = json.data.codes.join('\n');
				box.querySelector('[data-recovery]').hidden = false;
				box.querySelector('[data-wbss-task="done"]').focus();
			} else if (json.data.saved) {
				await refresh(box, task, body.get('target'));
			}
		} catch (e) {
			status.textContent = error;
		} finally {
			box.removeAttribute('aria-busy');
		}
	}

	window.addEventListener('pagehide', function () {
		document.querySelectorAll('#wbss-factor canvas').forEach(canvas => { canvas.width = 0; });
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
		const output = form.querySelector('output');
		output.parentElement.hidden = !slug.validity.valid;
		output.textContent = slug.validity.valid ? form.dataset.home + slug.value.replace(/^\/|\/$/g, '') + '/' : '';
	});
	document.addEventListener('submit', function (event) {
		const form = event.target.closest('[data-wbss-form]');
		if (!form) return;
		event.preventDefault();
		send(form, form.dataset.wbssForm, new FormData(form));
	});
	document.addEventListener('click', async function (event) {
		const copy = event.target.closest('[data-wbss-copy]');
		if (copy) {
			const box = copy.closest('#wbss-factor');
			const value = box.querySelector(copy.dataset.wbssCopy === 'pre' ? 'pre' : 'code');
			const status = box.querySelector('[role="status"]');
			try {
				await navigator.clipboard.writeText(value.textContent);
				status.textContent = config.copied;
			} catch (e) {
				window.getSelection().selectAllChildren(value);
				status.textContent = config.manual;
			}
			return;
		}
		const logout = event.target.closest('[data-wbss-logout]');
		if (logout) {
			if (!window.confirm(logout.dataset.wbssLogout)) event.preventDefault();
			return;
		}
		const revoke = event.target.closest('[data-wbss-revoke]');
		if (revoke) {
			if (!window.confirm(revoke.dataset.confirm)) return;
			const body = new FormData();
			body.set('target', revoke.dataset.wbssRevoke);
			body.set('proof', revoke.dataset.proof);
			if (revoke.dataset.session) body.set('session', revoke.dataset.session);
			send(revoke.closest('#wbss-sessions'), 'sessions', body);
			return;
		}
		const button = event.target.closest('[data-wbss-task]');
		if (!button) return;
		const task = button.dataset.wbssTask;
		const box = button.closest('#wbss-factor');
		const current = box.querySelector('[data-current]');
		const code = box.querySelector('[data-code]');
		if (box.getAttribute('aria-busy') === 'true') return;
		if (task === 'done') {
			box.querySelector('pre').textContent = '';
			return refresh(box, task);
		}
		if (task === 'cancel') {
			box.querySelector('canvas').width = 0;
			box.querySelector('code').textContent = '';
			box.querySelector('[role="status"]').textContent = '';
			box.querySelectorAll('[data-setup], [data-code-row], [data-wbss-task="cancel"], [data-wbss-task="confirm"]').forEach(el => { el.hidden = true; });
			box.querySelector('[data-first]').hidden = false;
			box.querySelector('[data-wbss-task="begin"]').hidden = false;
			current.value = '';
			code.value = '';
			current.focus();
			return;
		}
		if (!current.value) return current.focus();
		if (task !== 'begin' && !code.value.trim()) return code.focus();
		if (button.dataset.confirm && !window.confirm(button.dataset.confirm)) return;
		const body = new FormData();
		body.set('current', current.value);
		body.set('code', code.value.trim());
		code.value = '';
		if (task === 'disable' || task === 'regenerate') current.value = '';
		send(box, task, body);
	});
})();
