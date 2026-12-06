(function () {
	'use strict';

	function closeAll(exceptEl) {
		document.querySelectorAll('.mlbs-switcher.is-open').forEach(function (el) {
			if (el !== exceptEl) {
				el.classList.remove('is-open');
				var btn = el.querySelector('.mlbs-switcher-btn');
				if (btn) {
					btn.setAttribute('aria-expanded', 'false');
				}
			}
		});
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('.mlbs-switcher-btn');
		if (btn) {
			e.preventDefault();
			var root = btn.closest('.mlbs-switcher');
			if (!root) {
				return;
			}
			var willOpen = !root.classList.contains('is-open');
			closeAll(root);
			root.classList.toggle('is-open', willOpen);
			btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
			return;
		}
		if (!e.target.closest('.mlbs-switcher')) {
			closeAll(null);
		}
	});

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			closeAll(null);
		}
	});

	var bar = document.querySelector('.mlbs-detect-banner');
	if (bar) {
		try {
			if (localStorage.getItem('mlbs_banner_dismissed') === '1') {
				return;
			}
			var cur = (bar.getAttribute('data-current') || '').toLowerCase();
			var langs = JSON.parse(bar.getAttribute('data-langs') || '[]');
			var prefs = navigator.languages && navigator.languages.length
				? navigator.languages
				: [navigator.language || ''];
			var hit = null;

			for (var i = 0; i < prefs.length && !hit; i++) {
				var rawPref = (prefs[i] || '').toLowerCase();
				if (!rawPref) {
					continue;
				}
				var baseCode = rawPref.split('-')[0];
				if (rawPref === cur || baseCode === cur) {
					break;
				}
				for (var j = 0; j < langs.length; j++) {
					var langCode = (langs[j].code || '').toLowerCase();
					if (langCode === rawPref) {
						hit = langs[j];
						break;
					}
				}
				if (!hit) {
					for (var k = 0; k < langs.length; k++) {
						var kCode = (langs[k].code || '').toLowerCase();
						if (kCode === baseCode) {
							hit = langs[k];
							break;
						}
					}
				}
			}

			if (hit && hit.url && (/^https?:\/\//i.test(String(hit.url)) || String(hit.url).indexOf('/') === 0)) {
				var textEl = bar.querySelector('.mlbs-detect-text');
				var goEl = bar.querySelector('.mlbs-detect-go');
				var closeEl = bar.querySelector('.mlbs-detect-close');
				if (textEl) {
					textEl.textContent = hit.native + '?';
				}
				if (goEl) {
					goEl.textContent = hit.native;
					goEl.href = String(hit.url);
					goEl.setAttribute('data-mlbs-locale', hit.locale || '');
					goEl.setAttribute('data-mlbs-source', 'detect_banner');
				}
				if (closeEl) {
					closeEl.onclick = function () {
						bar.hidden = true;
						try {
							localStorage.setItem('mlbs_banner_dismissed', '1');
						} catch (_e) {}
					};
				}
				bar.hidden = false;
			}
		} catch (_err) {}
	}
})();
