(() => {
	'use strict';
	const url = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
	let loading, failedScript;

	window.OlympusGuardLoadTurnstile = () => {
		if (loading) return loading;
		if (typeof window.turnstile?.render === 'function') return Promise.resolve();

		loading = new Promise((resolve, reject) => {
			const existing = document.querySelector(`script[src^="${url}"]`);
			const reuse = existing && existing !== failedScript;
			const script = reuse ? existing : document.createElement('script');
			const fail = () => {
				clearTimeout(timeout);
				failedScript = script;
				if (!reuse) script.remove();
				reject(new Error('Turnstile failed to load'));
			};
			const ready = () => {
				if (typeof window.turnstile?.render !== 'function') return fail();
				clearTimeout(timeout);
				resolve();
			};
			const timeout = setTimeout(fail, 15000);
			script.addEventListener('error', fail, {once: true});
			if (reuse) {
				script.addEventListener('load', ready, {once: true});
			} else {
				window.olympusguardTurnstileLoaded = ready;
				script.async = true;
				script.src = `${url}?render=explicit&onload=olympusguardTurnstileLoaded`;
				document.head.append(script);
			}
		}).catch(error => {
			loading = undefined;
			throw error;
		});
		return loading;
	};
})();
