/**
 * @file Manages settings, key verification and Turnstile previews.
 *
 * @since 1.0.0
 */

(() => {
	'use strict';
	const root = document.querySelector('.wrap.olympusguard');
	if (!root) return;
	const ui = window.OlympusGuard;

	const previewButton = root.querySelector('[data-load-preview]');
	let previewsEnabled = !previewButton;
	if (previewButton) previewButton.onclick = () => {
		previewsEnabled = true;
		previewButton.hidden = true;
		root.dispatchEvent(new Event('olympusguard-preview'));
	};

	const recovery = root.querySelector('#recovery');
	if (recovery) {
		const details = root.querySelectorAll('details[name="olympusguard-faq"]');
		details.forEach(item => item.addEventListener('toggle', () => {
			if (item.open) details.forEach(other => { if (other !== item) other.open = false; });
		}));
		/**
		 * Opens and focuses the recovery instructions for a direct link.
		 *
		 * @since 1.0.0
		 */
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

	/**
	 * Posts settings data using the current WordPress REST nonce.
	 *
	 * @since 1.0.0
	 *
	 * @param {string} url REST endpoint.
	 * @param {Object} body JSON request fields.
	 * @return {Promise<Object>} Parsed response. Rejects on request or API errors.
	 */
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

	/**
	 * Maps a Turnstile error code to a translated administrator message.
	 *
	 * @since 1.0.0
	 *
	 * @param {string|number} code Widget error code.
	 * @return {string} Message for the verification status.
	 */
	function widgetMessage(code) {
		switch (String(code)) {
			case '110200':
				return ui.domainError;
			case '110100':
			case '110110':
			case '400020':
			case '400021':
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

	/**
	 * Connects a settings card to its controls and save action.
	 *
	 * @since 1.0.0
	 *
	 * @param {HTMLElement} card Settings panel.
	 */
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
		const eye = $('[data-eye]');
		const showLabel = eye?.getAttribute('aria-label');
		const mask = '••••••••••••••••';
		let displayingSaved = secret?.dataset.stored === '1';
		let revealRequest = 0;
		/**
		 * Cancels pending reveals and restores the mask for a saved secret.
		 *
		 * @since 1.0.0
		 */
		function maskSecret() {
			revealRequest++;
			secret.type = 'password';
			if (displayingSaved) secret.value = mask;
			if (eye) {
				eye.setAttribute('aria-label', showLabel);
				eye.firstElementChild.className = 'dashicons dashicons-visibility';
			}
		}
		const preview = $('[data-preview]');
		const previewStatus = $('[data-preview-status]');
		const previewMessage = $('[data-preview-message]');
		const errorPreview = page === 'message';
		const attempts = card.querySelector('[name="rate_per_minute"]');
		// Allow an empty field during editing and enforce whole numbers on input and paste.
		if (attempts) {
			let lastDigits = attempts.value;
			attempts.addEventListener('beforeinput', event => {
				if (event.data && /[^0-9]/.test(event.data)) event.preventDefault();
			});
			attempts.addEventListener('input', () => {
				if (/^[0-9]*$/.test(attempts.value)) lastDigits = attempts.value;
				else attempts.value = lastDigits;
			});
		}
		/**
		 * Reads the current card values. An empty secret tells WordPress to reuse the saved key.
		 *
		 * @since 1.0.0
		 *
		 * @return {Object} Settings keyed by field name.
		 */
		const snapshot = () => Object.fromEntries(fields.filter(field => field.type !== 'radio' || field.checked)
			.map(field => [field.name, field.type === 'checkbox' ? field.checked : field === attempts ? Number(field.value) : field === secret && displayingSaved ? '' : field.value]));

		let initial = snapshot(), grant = '', running = false, saving = false, generation = 0;
		let widget, timer, persisted = status?.classList.contains('olympusguard-ok');
		/**
		 * Checks whether the credential fields changed since the last save.
		 *
		 * @since 1.0.0
		 *
		 * @param {Object} values Current card values.
		 * @return {boolean} Whether the keys changed.
		 */
		const keysChanged = values => values.site !== initial.site || values.secret !== initial.secret;
		/**
		 * Checks for edited fields or a pending verification grant.
		 *
		 * @since 1.0.0
		 *
		 * @return {boolean} Whether the card has unsaved changes.
		 */
		const dirty = () => !!grant || JSON.stringify(initial) !== JSON.stringify(snapshot());

		/**
		 * Updates the unsaved indicator and control availability.
		 *
		 * @since 1.0.0
		 */
		function refresh() {
			const values = snapshot();
			const unsaved = dirty();
			$('[data-dirty]').hidden = !unsaved;
			save.disabled = saving || running || (attempts && (!attempts.validity.valid || !Number.isSafeInteger(values.rate_per_minute))) || !unsaved || (keysChanged(values) && !grant);
			if (!verify) return;
			if (eye) eye.disabled = saving || running;
			verify.disabled = saving || running || verify.dataset.disabled === '1' || !values.site.trim() ||
				(!values.secret.trim() && secret.dataset.stored !== '1');
		}

		/**
		 * Displays the key verification status.
		 *
		 * @since 1.0.0
		 *
		 * @param {string} message Status text.
		 * @param {string} [state] Optional success or error style.
		 */
		function notice(message, state = '') {
			status.textContent = message;
			status.classList.toggle('olympusguard-ok', state === 'success');
			status.classList.toggle('olympusguard-error', state === 'error');
			status.hidden = false;
		}

		/**
		 * Clears the active timer and removes the current challenge or preview.
		 *
		 * @since 1.0.0
		 */
		function removeWidget() {
			clearTimeout(timer);
			const oldWidget = widget;
			widget = undefined;
			if (challenge) challenge.hidden = true;
			if (oldWidget === undefined) return;
			try { window.turnstile.remove(oldWidget); }
			catch { /* Turnstile may already have removed the widget. */ }
		}

		/**
		 * Renders the latest preview and ignores superseded load requests.
		 *
		 * @since 1.0.0
		 *
		 * @param {Object} settings Widget appearance.
		 * @param {string} settings.theme Color scheme.
		 * @param {string} settings.size Turnstile size identifier.
		 * @param {string} settings.language Widget language.
		 * @return {Promise<void>} Resolves after the preview attempt.
		 */
		async function renderPreview({theme, size, language}) {
			if (!previewsEnabled) return;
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

		if (eye) {
			secret.addEventListener('focus', () => {
				if (displayingSaved && secret.type === 'password') secret.select();
			});
			secret.addEventListener('input', () => {
				revealRequest++;
				if (displayingSaved && secret.type === 'password') secret.value = secret.value.replaceAll('•', '');
				displayingSaved = false;
			});
			secret.addEventListener('blur', () => {
				if (!secret.value && secret.dataset.stored === '1') {
					displayingSaved = true;
					maskSecret();
				}
			});
			eye.onclick = async () => {
				if (secret.type === 'text') return maskSecret();
				const id = ++revealRequest;
				if (displayingSaved) {
					try {
						const result = await post(ui.reveal, {});
						if (id !== revealRequest || saving || running) return;
						if (!result.secret) throw new Error(ui.failed);
						secret.value = result.secret;
					} catch (error) {
						feedback.textContent = error.message;
						return;
					}
				}
				secret.type = 'text';
				eye.setAttribute('aria-label', eye.dataset.hide);
				eye.firstElementChild.className = 'dashicons dashicons-hidden';
			};
			window.addEventListener('pagehide', maskSecret);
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

			/**
			 * Completes the current verification attempt and schedules grant expiry on success.
			 *
			 * @since 1.0.0
			 *
			 * @param {string} message Status text.
			 * @param {string} [proof] Single-use grant returned by WordPress.
			 */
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
					$('[data-test-warning]').hidden = !result.test_mode;
					notice(ui.verified, 'success');
					$('[name="site"]').value = data.site;
					secret.dataset.stored = '1';
					displayingSaved = true;
					maskSecret();
				}
				grant = '';
				initial = snapshot();
				if (page === 'appearance') {
					root.dispatchEvent(new CustomEvent('olympusguard-appearance-saved', {detail: initial}));
				}
				feedback.textContent = page === 'message' ? ui.messageSaved : ui.saved;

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
		if (preview) root.addEventListener('olympusguard-preview', () => renderPreview(errorPreview ? preview.dataset : snapshot()));
		if (errorPreview) {
			renderPreview(preview.dataset);
			root.addEventListener('olympusguard-appearance-saved', event => renderPreview(event.detail));
		} else if (preview) {
			renderPreview(snapshot());
		}
	}

	root.querySelectorAll('[data-page]').forEach(initialize);
})();
