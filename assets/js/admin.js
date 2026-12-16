(() => {
	'use strict';
	const root = document.querySelector('.wrap.olympusguard');
	if (!root) return;
	const ui = window.OlympusGuard;

	const recovery = root.querySelector('#recovery');
	if (recovery) {
		const details = root.querySelectorAll('details[name="olympusguard-faq"]');
		details.forEach(item => item.addEventListener('toggle', () => {
			if (item.open) details.forEach(other => { if (other !== item) other.open = false; });
		}));
		const openRecovery = () => {
			if (location.hash !== '#recovery') return;
			recovery.open = true;
			recovery.querySelector('summary').focus();
		};
		openRecovery();
		window.addEventListener('hashchange', openRecovery);
		recovery.querySelector('[data-copy]').onclick = async event => {
			const label = event.currentTarget.nextElementSibling;
			try {
				await navigator.clipboard.writeText(recovery.querySelector('#olympusguard-recovery-code').textContent);
				label.textContent = ui.copy;
			} catch { label.textContent = ui.manual; }
		};
	}

	async function post(url, body) {
		let response, data;
		const controller = new AbortController();
		const timeout = setTimeout(() => controller.abort(), 20000);
		try {
			response = await fetch(url, {
				method: 'POST', credentials: 'same-origin', redirect: 'error', cache: 'no-store',
				headers: {'Content-Type': 'application/json', 'X-WP-Nonce': ui.nonce},
				body: JSON.stringify(body), signal: controller.signal
			});
			data = await response.json();
		} catch { throw new Error(ui.failed); }
		finally { clearTimeout(timeout); }
		if (!response.ok) throw new Error(data.message || ui.failed);
		ui.nonce = response.headers.get('X-WP-Nonce') || ui.nonce;
		return data;
	}

	function widgetMessage(code) {
		switch (String(code)) {
			case '110100':
			case '110110':
			case '400020':
			case '400021':
			case '110200':
			case '400070':
				return ui.wrongKeys;
			case '110600':
			case '110620':
				return ui.challengeTimeout;
			case '200500':
				return ui.widgetError;
			default:
				return ui.challengeError;
		}
	}

	function initialize(card) {
		const $ = selector => card.querySelector(selector);
		const page = card.dataset.page;
		const save = $('[data-save]');
		if (!save) return;

		const fields = [...card.querySelectorAll('input[name], select[name], textarea[name]')];
		const verify = $('[data-verify]');
		const status = $('[data-status]');
		const challenge = $('[data-challenge]');
		const feedback = $('[data-feedback]');
		const secret = $('[name="secret"]');
		const savedSecret = $('[data-saved-secret]');
		const preview = $('[data-preview]');
		const previewStatus = $('[data-preview-status]');
		const previewMessage = $('[data-preview-message]');
		const errorPreview = page === 'message';
		const snapshot = () => Object.fromEntries(fields.filter(field => field.type !== 'radio' || field.checked)
			.map(field => [field.name, field.type === 'checkbox' ? field.checked : field.value]));

		let initial = snapshot(), grant = '', running = false, saving = false, generation = 0;
		let widget, timer, persisted = status?.classList.contains('olympusguard-ok');
		const keysChanged = values => values.site !== initial.site || values.secret !== initial.secret;
		const dirty = () => !!grant || JSON.stringify(initial) !== JSON.stringify(snapshot());

		function refresh() {
			const values = snapshot();
			const unsaved = dirty();
			$('[data-dirty]').hidden = !unsaved;
			save.disabled = saving || running || !unsaved || (keysChanged(values) && !grant);
			if (!verify) return;
			verify.disabled = saving || running || verify.dataset.disabled === '1' || !values.site.trim() ||
				(!values.secret.trim() && !initial.secret);
		}

		function notice(message, state = '') {
			status.textContent = message;
			status.classList.toggle('olympusguard-ok', state === 'success');
			status.classList.toggle('olympusguard-error', state === 'error');
			status.hidden = false;
		}

		function removeWidget() {
			clearTimeout(timer);
			const oldWidget = widget;
			widget = undefined;
			if (challenge) challenge.hidden = true;
			if (oldWidget === undefined) return;
			try { window.turnstile.remove(oldWidget); }
			catch { /* Turnstile may already have removed the widget. */ }
		}

		async function renderPreview({theme, size, language}) {
			const id = ++generation;
			removeWidget();
			preview.dataset.size = size;
			previewStatus.textContent = '';
			const showError = () => {
				if (id === generation) previewStatus.textContent = ui.previewError;
				return true;
			};
			try {
				await window.OlympusGuardLoadTurnstile();
				if (id !== generation) return;
				widget = window.turnstile.render(preview, {
					// Public test keys show the intended state without using saved credentials.
					sitekey: errorPreview ? '2x00000000000000000000AB' : '3x00000000000000000000FF',
					theme, size, language,
					appearance: 'always', tabindex: -1, 'response-field': false,
					retry: 'never', 'error-callback': errorPreview ? () => true : showError
				});
				if (!widget) showError();
			} catch { showError(); }
		}

		if (verify) verify.onclick = async () => {
			if (running || saving) return;
			const id = ++generation;
			const {site, secret: secretValue} = snapshot();
			removeWidget();
			grant = '';
			running = true;
			feedback.textContent = '';
			notice(ui.verifying);
			refresh();

			const finish = (message, proof = '') => {
				if (id !== generation) return;
				generation++;
				removeWidget();
				running = false;
				grant = proof;
				notice(message, grant ? 'success' : 'error');
				if (grant) timer = setTimeout(() => {
					grant = '';
					notice(ui.expired, 'error');
					refresh();
				}, 290000);
				refresh();
			};
			if (!/^[A-Za-z0-9_-]{1,256}$/.test(site.trim())) return finish(ui.wrongKeys);

			try { await window.OlympusGuardLoadTurnstile(); }
			catch { return finish(ui.widgetError); }
			if (id !== generation) return;

			let sent = false;
			challenge.hidden = false;
			status.hidden = true;
			timer = setTimeout(() => finish(ui.challengeTimeout), 120000);
			try {
				const rendered = window.turnstile.render(challenge, {
					sitekey: site.trim(), action: 'olympusguard_setup',
					size: challenge.clientWidth < 300 ? 'compact' : 'normal',
					appearance: 'always', retry: 'never', 'refresh-timeout': 'never', 'response-field': false,
					'error-callback': code => { if (!sent) finish(widgetMessage(code)); return true; },
					'timeout-callback': () => { if (!sent) finish(ui.challengeTimeout); },
					'expired-callback': () => { if (!sent) finish(ui.expired); },
					callback: async token => {
						if (sent || id !== generation) return;
						sent = true;
						clearTimeout(timer);
						try {
							const result = await post(ui.verify, {site: site.trim(), secret: secretValue.trim(), token});
							if (!result.grant) throw new Error(ui.failed);
							finish(ui.pending, result.grant);
						} catch (error) { finish(error.message); }
					}
				});
				if (!rendered) return finish(ui.challengeError);
				if (id === generation) widget = rendered;
				else window.turnstile.remove(rendered);
			} catch (error) { finish(widgetMessage(error.code)); }
		};

		card.addEventListener('input', event => {
			feedback.textContent = '';
			const values = snapshot();
			if (verify && ['secret', 'site'].includes(event.target.name)) {
				generation++;
				removeWidget();
				grant = '';
				running = false;
				const ok = persisted && !keysChanged(values);
				notice(ok ? ui.verified : ui.changed, ok ? 'success' : '');
			}
			if (previewMessage) {
				previewMessage.textContent = values.message.trim();
				previewMessage.hidden = !previewMessage.textContent;
			}
			if (preview && !errorPreview) renderPreview(values);
			refresh();
		});

		save.onclick = async () => {
			if (save.disabled) return;
			const values = snapshot();
			const data = Object.fromEntries(Object.entries(values).filter(([name, value]) =>
				name !== 'site' && name !== 'secret' && value !== initial[name]));
			if (verify && grant) {
				data.site = values.site.trim();
				data.secret = values.secret.trim();
			}

			saving = true;
			const enabled = fields.filter(field => !field.disabled);
			enabled.forEach(field => { field.disabled = true; });
			refresh();
			feedback.textContent = ui.saving;
			try {
				const result = await post(ui.save, {page, ...data, grant});
				if (!result.saved) throw new Error(ui.failed);
				if (Object.prototype.hasOwnProperty.call(result.settings || {}, 'message')) {
					const message = result.settings.message;
					$('[name="message"]').value = message;
					if (previewMessage) {
						previewMessage.textContent = message;
						previewMessage.hidden = !message;
					}
				}
				const savedKeys = verify && data.site !== undefined;
				if (savedKeys) {
					removeWidget();
					persisted = true;
					notice(ui.verified, 'success');
					$('[name="site"]').value = data.site;
					secret.value = data.secret;
					if (savedSecret) savedSecret.hidden = false;
				}
				grant = '';
				initial = snapshot();
				if (page === 'appearance') {
					root.dispatchEvent(new CustomEvent('olympusguard-appearance-saved', {detail: initial}));
				}
				feedback.textContent = page === 'message' ? ui.messageSaved : ui.saved;
				// A blank submission reuses the server's saved key. Reload to read its current value.
				if (savedKeys && !data.secret) window.location.reload();
			} catch (error) { feedback.textContent = error.message; }
			finally {
				enabled.forEach(field => { field.disabled = false; });
				saving = false;
				refresh();
			}
		};

		window.addEventListener('beforeunload', event => {
			if (dirty()) { event.preventDefault(); event.returnValue = ''; }
		});
		refresh();
		if (errorPreview) {
			renderPreview(preview.dataset);
			root.addEventListener('olympusguard-appearance-saved', event => renderPreview(event.detail));
		} else if (preview) {
			renderPreview(snapshot());
		}
	}

	root.querySelectorAll('[data-page]').forEach(initialize);
})();
