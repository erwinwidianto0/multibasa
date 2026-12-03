/**
 * MultiBasa Cookieless Local Language Analytics Beacon.
 *
 * WordPress.org Guideline #7 & Privacy Guarantees:
 * - Zero cookies, zero localStorage, and zero sessionStorage writes.
 * - Loaded strictly when administrator explicitly opts in to Local Analytics.
 * - Automatically honors browser Do Not Track (DNT), Global Privacy Control (GPC), and webdriver bots.
 */
(function () {
	'use strict';

	var cfg = window.mlbsAnalyticsConfig;
	if (!cfg || !cfg.ajaxUrl) {
		return;
	}

	// Respect Do Not Track (DNT), Global Privacy Control (GPC), and automated headless bots.
	if (
		navigator.doNotTrack === '1' ||
		window.doNotTrack === '1' ||
		navigator.globalPrivacyControl === true ||
		navigator.webdriver === true
	) {
		return;
	}

	var sentView = false;

	function sendEvent(payload) {
		try {
			var params = new URLSearchParams();
			params.set('event_type', payload.event_type || 'view');
			params.set('locale', payload.locale || cfg.activeLocale || '');
			params.set('from_locale', payload.from_locale || '');
			params.set('page_path', payload.page_path || cfg.pagePath || '/');
			params.set('page_title', cfg.pageTitle || document.title || '');
			params.set('object_id', String(cfg.objectId || 0));
			params.set('switch_source', payload.switch_source || 'page_load');
			params.set('browser_lang', (navigator.language || '').slice(0, 16));
			params.set('referrer', document.referrer || '');

			if (typeof navigator.sendBeacon === 'function') {
				navigator.sendBeacon(cfg.ajaxUrl, params);
				return;
			}
			if (typeof window.fetch === 'function') {
				window.fetch(cfg.ajaxUrl, {
					method: 'POST',
					body: params,
					keepalive: true,
					credentials: 'same-origin',
				}).catch(function () {});
			}
		} catch (_err) {
			// Never interrupt page navigation or UI interactions.
		}
	}

	function recordInitialView() {
		if (sentView || !cfg.activeLocale) {
			return;
		}
		sentView = true;
		sendEvent({
			event_type: 'view',
			locale: cfg.activeLocale,
			switch_source: 'page_load',
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', recordInitialView, { once: true });
	} else {
		recordInitialView();
	}

	// Track explicit user clicks across Switcher widgets, WP Nav Menu links, and Auto-Detect Banner.
	document.addEventListener(
		'click',
		function (event) {
			var target = event.target;
			if (!target || typeof target.closest !== 'function') {
				return;
			}
			var link = target.closest('.mlbs-switcher-link, .mlbs-menu-lang-item a, .mlbs-detect-go');
			if (!link) {
				return;
			}

			var toLocale = link.getAttribute('data-mlbs-locale') || '';
			var source = link.getAttribute('data-mlbs-source') || '';

			if (!source) {
				if (link.classList.contains('mlbs-detect-go')) {
					source = 'detect_banner';
				} else if (link.closest('.mlbs-menu-lang-item')) {
					source = 'nav_menu';
				} else if (link.closest('.mlbs-floating')) {
					source = 'floating';
				} else {
					source = 'switcher';
				}
			}

			if (!toLocale || toLocale === cfg.activeLocale) {
				return;
			}

			sendEvent({
				event_type: 'switch',
				from_locale: cfg.activeLocale || cfg.defaultLocale || '',
				locale: toLocale,
				switch_source: source,
				page_path: window.location ? window.location.pathname : cfg.pagePath,
			});
		},
		true
	);
})();
