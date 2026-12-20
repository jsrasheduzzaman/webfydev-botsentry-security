(function () {
	'use strict';

	window.wbssMountActivity = function () {
		const root = document.getElementById('wbss-activity');
		root.replaceChildren(document.getElementById('wbss-activity-template').content.cloneNode(true));
		const form = root.querySelector('form');
		const history = root.querySelector('#wbss-history');
		const status = root.querySelector('[role="status"]');
		const clear = root.querySelector('#wbss-clear');
		const previous = root.querySelector('#wbss-newer');
		const pages = [''];
		let revision = 0;
		let clearing = false;

		function wbssDates() {
			const custom = form.elements.period.value === 'custom';
			form.querySelectorAll('input[type="date"]').forEach(function (input) {
				input.parentElement.hidden = !custom;
				input.required = custom;
				input.disabled = !custom;
			});
		}

		async function wbssLoad(direction = '', cursor = '') {
			if (clearing) {
				return;
			}
			clearing = direction === 'clear';
			const request = ++revision;
			const body = new FormData(form);
			body.set('before', cursor);
			status.textContent = status.dataset.loading;
			clear.disabled = true;
			try {
				let message = '';
				if (direction === 'clear') {
					body.set('task', 'delete_all');
					message = await wbssRequest(body);
					form.reset();
					wbssDates();
					history.replaceChildren();
				}
				const html = await wbssRequest(direction === 'clear' ? new FormData(form) : body);
				if (request !== revision) {
					return;
				}
				if (direction === 'older') {
					pages.push(cursor);
				} else if (direction === 'newer') {
					pages.pop();
				} else {
					pages.length = 1;
				}
				history.innerHTML = html;
				previous.hidden = pages.length === 1;
				status.textContent = message || status.dataset.loaded;
				if (direction === 'older' || direction === 'newer') {
					history.focus();
				}
			} catch (error) {
				if (request === revision) {
					status.textContent = status.dataset.error;
				}
			} finally {
				if (request === revision) {
					clear.disabled = false;
					clearing = false;
				}
			}
		}

		async function wbssRequest(body) {
			body.set('action', 'wbss_activity');
			const response = await fetch(window.ajaxurl, { method: 'POST', credentials: 'same-origin', body });
			const json = await response.json();
			if (!response.ok || !json.success || typeof json.data !== 'string') {
				throw new Error();
			}
			return json.data;
		}

		form.addEventListener('input', function () {
			if (clearing) {
				return;
			}
			revision++;
			clear.disabled = false;
			pages.length = 1;
			previous.hidden = true;
			history.replaceChildren();
			status.textContent = '';
		});
		form.elements.period.addEventListener('change', wbssDates);
		form.addEventListener('submit', function (event) {
			if (event.submitter !== form.querySelector('#wbss-export')) {
				event.preventDefault();
				wbssLoad();
			}
		});
		clear.addEventListener('click', function () {
			if (window.confirm(clear.dataset.confirm)) {
				wbssLoad('clear');
			}
		});
		previous.addEventListener('click', function () {
			wbssLoad('newer', pages[pages.length - 2]);
		});
		history.addEventListener('click', function (event) {
			const button = event.target.closest('button');
			if (!button) {
				return;
			}
			if (button.dataset.before) {
				wbssLoad('older', button.dataset.before);
			} else if (button.hasAttribute('data-wbss-open')) {
				button.nextElementSibling.showModal();
			} else if (button.hasAttribute('data-wbss-close')) {
				button.closest('dialog').close();
			} else if (button.dataset.ip) {
				button.closest('dialog').close();
				document.querySelector('[data-view="traffic"]').click();
				document.querySelector('[data-traffic-tab="ips"]').click();
				const ip = document.getElementById('wbss-ip-address');
				ip.value = button.dataset.ip;
				document.getElementById('wbss-ip-type').value = button.dataset.list;
				ip.focus();
			}
		});
		wbssDates();
		wbssLoad();
	};
})();
