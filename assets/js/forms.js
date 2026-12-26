/**
 * @file Renders and resets Turnstile widgets on protected forms.
 *
 * @since 1.0.0
 */

(() => {
	'use strict';
	const widgets = new Map();
	const selector = '.olympusguard-widget';
	/**
	 * Shows a retry control when the widget cannot load.
	 *
	 * @since 1.0.0
	 *
	 * @param {HTMLElement} el Widget wrapper.
	 */
	const unavailable = el => {
		const retry = el.querySelector('button');
		el.querySelector('small').textContent = el.dataset.unavailable;
		retry.hidden = false;
		retry.onclick = async () => {
			retry.disabled = true;
			try {
				await window.OlympusGuardLoadTurnstile();
				if (widgets.has(el)) {
					window.turnstile.remove(widgets.get(el));
					widgets.delete(el);
				}
				retry.hidden = true;
				el.querySelector('small').textContent = '';
				scan();
			} catch { unavailable(el); }
			finally { retry.disabled = false; }
		};
	};
	let frame;
	/**
	 * Combines multiple form mutations into one scan per animation frame.
	 *
	 * @since 1.0.0
	 */
	const schedule = () => {
		if (!frame) frame = requestAnimationFrame(() => {
			frame = null;
			scan();
		});
	};
	/**
	 * Releases detached widgets and renders newly added forms.
	 *
	 * @since 1.0.0
	 */
	const scan = () => {
		for (const [el, id] of widgets) {
			if (!el.isConnected) {
				window.turnstile.remove(id);
				widgets.delete(el);
			}
		}
		document.querySelectorAll(selector).forEach(el => {
			if (widgets.has(el)) return;
			const form = el.closest('form');
			if (!form) return;
			if (/^olympusguard_cf7_/.test(el.dataset.action)) {
				const first = form.querySelector(selector + '[data-action="' + el.dataset.action + '"]');
				if (first !== el) { el.remove(); return; }
			}
			if (!window.turnstile?.render) { unavailable(el); return; }
			const submit = form.querySelector('[type="submit"],button:not([type])');
			if (submit && /_(cf7_\d+|post_password)$/.test(el.dataset.action)) {
				const row = submit.closest('p');
				const before = row && !row.querySelector('input[type="password"],textarea,input[type="text"]') ? row : submit;
				if (form.contains(before) && before.previousElementSibling !== el) before.before(el);
			}
			const status = el.querySelector('small');
			const fail = () => { unavailable(el); return true; };
			try {
				const id = window.turnstile.render(el.firstElementChild, {
					sitekey: el.dataset.site, theme: el.dataset.theme, size: el.dataset.size,
					action: el.dataset.action, language: el.dataset.language || 'auto',
					'response-field-name': 'olympusguard_token',
					'refresh-expired': 'auto', 'refresh-timeout': 'auto',
					callback: () => { status.textContent = ''; el.querySelector('button').hidden = true; }, 'error-callback': fail
				});
				widgets.set(el, id);
			} catch { fail(); }
		});
	};
	/**
	 * Scans the page and listens for form submissions, resets and DOM changes.
	 *
	 * @since 1.0.0
	 */
	function start() {
		scan();
		// Keep unsent text in place while a challenge is incomplete. PHP still validates every submission.
		document.addEventListener('submit', event => {
			const el = event.target.querySelector(selector);
			if (!el || event.target.querySelector('input[name="olympusguard_token"]')?.value) return;
			event.preventDefault();
			event.stopImmediatePropagation();
			if (el.querySelector('button').hidden) el.querySelector('small').textContent = el.dataset.error;
			el.tabIndex = -1;
			el.focus();
		}, true);
		new MutationObserver(records => {
			if (records.some(r => [...r.addedNodes, ...r.removedNodes].some(n =>
				n.nodeType === 1 && (n.matches(selector) || n.querySelector(selector))))) schedule();
		}).observe(document.body, {childList: true, subtree: true});
		const pending = new Set();
		for (const event of ['wpcf7submit', 'reset']) {
			document.addEventListener(event, e => {
				e.target.querySelectorAll(selector).forEach(el => {
					if (pending.has(el)) return;
					pending.add(el);
					setTimeout(() => {
						pending.delete(el);
						if (widgets.has(el)) window.turnstile.reset(widgets.get(el));
					}, 0);
				});
			}, true);
		}
	}
	window.OlympusGuardLoadTurnstile().then(start, start);
})();
