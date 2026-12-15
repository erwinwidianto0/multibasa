(function () {
	'use strict';

	if (window.mlbsDomRules) {
		return;
	}

	var SKIP_TAGS = {
		SCRIPT: 1,
		STYLE: 1,
		NOSCRIPT: 1,
		CODE: 1,
		PRE: 1,
		SVG: 1,
		IFRAME: 1,
		TEMPLATE: 1,
		CANVAS: 1,
	};

	var HARD_IGNORE = 'script, style, noscript, template, canvas, #wpadminbar, .mlbs-switcher, .mlbs-le-hover-box, .mlbs-le-selected-box';
	var RULE_IGNORE = 'code, pre, svg, iframe, .elementor-sticky__spacer, .notranslate, [data-no-translation], [translate="no"]';
	var IGNORED_ANCESTOR_SEL = HARD_IGNORE + ', ' + RULE_IGNORE;
	var BASE_ATTRS = ['alt', 'title', 'placeholder', 'aria-label', 'data-placeholder'];

	function normalize(str) {
		return String(str == null ? '' : str)
			.replace(/[\s\u00a0\u200b-\u200d\ufeff]+/g, ' ')
			.trim();
	}

	function trimEdges(str) {
		return String(str == null ? '' : str)
			.replace(/^[\s\u00a0\u200b-\u200d\ufeff]+|[\s\u00a0\u200b-\u200d\ufeff]+$/g, '');
	}

	function hasLetters(str) {
		var s = normalize(str);
		if (!s) {
			return false;
		}
		try {
			return /\p{L}/u.test(s);
		} catch (_e) {
			return /[a-zA-Z\u00C0-\u024F\u0400-\u04FF\u0600-\u06FF\u0900-\u097F\u0E00-\u0E7F\u3040-\u30FF\u4E00-\u9FFF\uAC00-\uD7AF]/.test(s);
		}
	}

	function isMeaningfulText(str) {
		var s = normalize(str);
		if (!s) {
			return false;
		}
		try {
			if (/[\p{L}\p{N}]/u.test(s)) {
				return true;
			}
		} catch (_e) {
			if (/[a-zA-Z0-9\u00C0-\u024F\u0400-\u04FF\u0600-\u06FF\u0900-\u097F\u0E00-\u0E7F\u3040-\u30FF\u4E00-\u9FFF\uAC00-\uD7AF]/.test(s)) {
				return true;
			}
		}
		return s.length >= 2 && !/^[\s.,:;!?@#$%^&*()_+=\-\/\\|<>~`'"•·–—[\]{}]+$/.test(s);
	}

	function looksNonText(val) {
		var s = normalize(val);
		if (!s) {
			return true;
		}
		if (/^[\[{]/.test(s) && /[\]}]$/.test(s)) {
			return true;
		}
		if (/^(?:https?:|\/\/|data:|mailto:|tel:|javascript:)/i.test(s) || (/^\/[^\s]*$/.test(s) && !/^\/\s/.test(s)) || (/^#[^\s]*$/.test(s) && !/^#\d+\b/.test(s))) {
			return true;
		}
		if (/^[\d\s.,:%+\-\/()]+$/.test(s)) {
			return true;
		}
		if (/^[a-f0-9]{24,}$/i.test(s) || /^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i.test(s)) {
			return true;
		}
		return false;
	}

	function hasDynamicDigits(str) {
		var s = normalize(str);
		if (!s || !/\d/.test(s)) {
			return false;
		}
		return hasLetters(s);
	}

	function isPrivateUseOnly(str) {
		var s = normalize(str);
		if (!s) {
			return true;
		}
		var stripped = s.replace(/[\uE000-\uF8FF\s.,:;!?@#$%^&*()_+=\-\/\\|<>~`'"•·–—[\]{}]/g, '');
		try {
			stripped = stripped.replace(/[\u{F0000}-\u{FFFFD}\u{100000}-\u{10FFFD}]/gu, '');
		} catch (_e) {
			// Ignore on engines without Unicode property escapes.
		}
		return stripped.length === 0;
	}

	function closestComposed(el, selector) {
		if (!el || !selector) {
			return null;
		}
		var cur = el.nodeType === 1 ? el : el.parentElement;
		var hops = 0;
		while (cur && hops < 8) {
			if (typeof cur.closest === 'function') {
				try {
					var hit = cur.closest(selector);
					if (hit) {
						return hit;
					}
				} catch (_e) {
					return null;
				}
			}
			var root = typeof cur.getRootNode === 'function' ? cur.getRootNode() : null;
			cur = root && root.host && root.host.nodeType === 1 ? root.host : null;
			hops++;
		}
		return null;
	}

	function isIgnoredElement(el, extraSelectors) {
		if (!el || el.nodeType !== 1) {
			return false;
		}
		if (SKIP_TAGS[el.tagName]) {
			return true;
		}
		if (closestComposed(el, IGNORED_ANCESTOR_SEL)) {
			return true;
		}
		if (Array.isArray(extraSelectors) && extraSelectors.length > 0) {
			for (var i = 0; i < extraSelectors.length; i++) {
				var sel = String(extraSelectors[i] || '').trim();
				if (!sel) {
					continue;
				}
				if (closestComposed(el, sel)) {
					return true;
				}
			}
		}
		return false;
	}

	function getIgnoreReason(el, extraSelectors) {
		if (!el || el.nodeType !== 1) {
			return null;
		}
		var tag = el.tagName;
		if (tag === 'CANVAS' || closestComposed(el, 'canvas')) {
			return { reason: 'canvas', rule: 'canvas' };
		}
		if (tag === 'IFRAME' || closestComposed(el, 'iframe')) {
			var frame = tag === 'IFRAME' ? el : closestComposed(el, 'iframe');
			return {
				reason: isCrossOriginFrame(frame) ? 'cross-origin-iframe' : 'same-origin-iframe',
				rule: 'iframe',
			};
		}
		if (tag === 'CODE' || tag === 'PRE' || closestComposed(el, 'code, pre')) {
			return { reason: 'excluded-code', rule: 'code/pre' };
		}
		if (tag === 'SVG' || closestComposed(el, 'svg')) {
			return { reason: 'excluded-svg', rule: 'svg' };
		}
		if (closestComposed(el, HARD_IGNORE)) {
			return { reason: 'excluded-hard', rule: 'system' };
		}
		var builtinRules = ['.notranslate', '[data-no-translation]', '[translate="no"]', '.elementor-sticky__spacer'];
		for (var b = 0; b < builtinRules.length; b++) {
			if (closestComposed(el, builtinRules[b])) {
				return { reason: 'excluded-rule', rule: builtinRules[b] };
			}
		}
		if (Array.isArray(extraSelectors) && extraSelectors.length > 0) {
			for (var i = 0; i < extraSelectors.length; i++) {
				var sel = String(extraSelectors[i] || '').trim();
				if (!sel) {
					continue;
				}
				if (closestComposed(el, sel)) {
					return { reason: 'excluded-rule', rule: sel };
				}
			}
		}
		return null;
	}

	function forEachOpenShadowRoot(root, cb, cap) {
		if (!root || typeof root.querySelectorAll !== 'function' || typeof cb !== 'function') {
			return;
		}
		var limit = typeof cap === 'number' && cap > 0 ? cap : 20000;
		var visited = typeof WeakSet !== 'undefined' ? new WeakSet() : null;
		var seenCount = 0;

		function walk(container) {
			if (!container || typeof container.querySelectorAll !== 'function' || seenCount >= limit) {
				return;
			}
			var all = container.querySelectorAll('*');
			for (var i = 0; i < all.length && seenCount < limit; i++) {
				seenCount++;
				var el = all[i];
				if (el && el.shadowRoot) {
					if (visited) {
						if (visited.has(el.shadowRoot)) {
							continue;
						}
						visited.add(el.shadowRoot);
					}
					cb(el.shadowRoot, el);
					walk(el.shadowRoot);
				}
			}
		}

		walk(root);
	}

	function sameOriginFrameDoc(frame) {
		if (!frame || frame.tagName !== 'IFRAME') {
			return null;
		}
		try {
			var doc = frame.contentDocument;
			if (!doc || !doc.body) {
				return null;
			}
			var win = frame.contentWindow;
			if (!win || !win.location) {
				return null;
			}
			var href = String(win.location.href || '');
			if (href.indexOf('data:') === 0) {
				return null;
			}
			if (href !== 'about:srcdoc' && href !== 'about:blank' && win.location.origin !== window.location.origin) {
				return null;
			}
			return doc;
		} catch (_e) {
			return null;
		}
	}

	function isCrossOriginFrame(frame) {
		if (!frame || frame.tagName !== 'IFRAME') {
			return false;
		}
		return sameOriginFrameDoc(frame) === null;
	}

	window.mlbsDomRules = {
		SKIP_TAGS: SKIP_TAGS,
		HARD_IGNORE: HARD_IGNORE,
		RULE_IGNORE: RULE_IGNORE,
		IGNORED_ANCESTOR_SEL: IGNORED_ANCESTOR_SEL,
		BASE_ATTRS: BASE_ATTRS,
		normalize: normalize,
		trimEdges: trimEdges,
		hasLetters: hasLetters,
		isMeaningfulText: isMeaningfulText,
		looksNonText: looksNonText,
		hasDynamicDigits: hasDynamicDigits,
		isPrivateUseOnly: isPrivateUseOnly,
		closestComposed: closestComposed,
		isIgnoredElement: isIgnoredElement,
		getIgnoreReason: getIgnoreReason,
		forEachOpenShadowRoot: forEachOpenShadowRoot,
		sameOriginFrameDoc: sameOriginFrameDoc,
		isCrossOriginFrame: isCrossOriginFrame,
	};
})();
