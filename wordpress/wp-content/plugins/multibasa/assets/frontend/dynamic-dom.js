(function () {
	'use strict';

	var cfg = window.mlbsDynamicDomConfig || null;
	if (!cfg || !cfg.map || typeof cfg.map !== 'object' || !document.body) {
		return;
	}

	var exactMap = Object.create(null);
	var normMap = Object.create(null);
	var hasEntries = false;

	function normalizeSpaces(raw) {
		return String(raw == null ? '' : raw)
			.replace(/[\s\u00a0\u200b-\u200d\ufeff]+/g, ' ')
			.trim();
	}

	Object.keys(cfg.map).forEach(function (src) {
		var tr = String(cfg.map[src] == null ? '' : cfg.map[src]);
		var s = String(src || '').replace(/^[\s\u00a0\u200b-\u200d\ufeff]+|[\s\u00a0\u200b-\u200d\ufeff]+$/g, '');
		if (!s || !tr.trim() || s === tr.trim() || s.indexOf('<') !== -1) {
			return;
		}
		exactMap[s] = tr;
		normMap[normalizeSpaces(s)] = tr;
		hasEntries = true;
	});

	if (!hasEntries) {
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
		TEMPLATE: 1
	};

	function lookup(raw) {
		var s = String(raw || '').replace(/^[\s\u00a0\u200b-\u200d\ufeff]+|[\s\u00a0\u200b-\u200d\ufeff]+$/g, '');
		if (!s) return null;
		if (Object.prototype.hasOwnProperty.call(exactMap, s)) {
			return exactMap[s];
		}
		var n = normalizeSpaces(s);
		return Object.prototype.hasOwnProperty.call(normMap, n) ? normMap[n] : null;
	}

	var extraSelectors = Array.isArray(cfg.excludedSelectors) ? cfg.excludedSelectors : [];

	function isIgnored(el) {
		if (!el || el.nodeType !== 1) return false;
		if (SKIP_TAGS[el.tagName]) return true;
		if (el.closest && el.closest('script, style, noscript, code, pre, svg, iframe, template, #wpadminbar, .mlbs-switcher, .notranslate, [data-no-translation], [translate="no"]')) {
			return true;
		}
		if (el.closest && extraSelectors.length) {
			for (var i = 0; i < extraSelectors.length; i++) {
				var sel = String(extraSelectors[i] || '').trim();
				if (!sel) continue;
				try {
					if (el.closest(sel)) return true;
				} catch (_e) {
					// Ignore malformed custom CSS selector gracefully.
				}
			}
		}
		return false;
	}

	function translateNode(root) {
		if (!root) return;
		if (root.nodeType === 3) {
			if (root.parentElement && root.parentElement.tagName !== 'TEXTAREA' && !isIgnored(root.parentElement)) {
				var hit = lookup(root.nodeValue);
				if (hit !== null) {
					var raw = root.nodeValue || '';
					var lead = (raw.match(/^\s*/) || [''])[0];
					var trail = (raw.match(/\s*$/) || [''])[0];
					root.nodeValue = lead + hit + trail;
				}
			}
			return;
		}
		if (root.nodeType !== 1 || isIgnored(root)) {
			return;
		}

		var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
			acceptNode: function (node) {
				var p = node.parentElement;
				if (!p || p.tagName === 'TEXTAREA' || isIgnored(p)) return NodeFilter.FILTER_REJECT;
				return String(node.nodeValue || '').trim() ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
			}
		});
		var tn;
		var toUpdate = [];
		while ((tn = walker.nextNode())) {
			var tHit = lookup(tn.nodeValue);
			if (tHit !== null) {
				toUpdate.push([tn, tHit]);
			}
		}
		for (var i = 0; i < toUpdate.length; i++) {
			var node = toUpdate[i][0];
			var val = toUpdate[i][1];
			var r = node.nodeValue || '';
			var l = (r.match(/^\s*/) || [''])[0];
			var tr = (r.match(/\s*$/) || [''])[0];
			node.nodeValue = l + val + tr;
		}

		var attrs = ['placeholder', 'aria-label', 'title', 'data-placeholder'];
		var els = root.querySelectorAll ? root.querySelectorAll('*') : [];
		var checkEls = [root];
		for (var k = 0; k < els.length; k++) {
			checkEls.push(els[k]);
		}
		for (var j = 0; j < checkEls.length; j++) {
			var el = checkEls[j];
			if (!el || el.nodeType !== 1 || isIgnored(el)) continue;
			for (var a = 0; a < attrs.length; a++) {
				var av = el.getAttribute(attrs[a]);
				if (av) {
					var ah = lookup(av);
					if (ah !== null) el.setAttribute(attrs[a], ah);
				}
			}
			if (el.tagName === 'OPTGROUP' && el.getAttribute('label')) {
				var ogh = lookup(el.getAttribute('label'));
				if (ogh !== null) el.setAttribute('label', ogh);
			}
			if (el.tagName === 'INPUT') {
				var inpType = (el.type || '').toLowerCase();
				if (['submit', 'button', 'reset'].indexOf(inpType) !== -1 && el.value) {
					var vh = lookup(el.value);
					if (vh !== null) el.value = vh;
				} else if (inpType === 'image' && el.getAttribute('alt')) {
					var iah = lookup(el.getAttribute('alt'));
					if (iah !== null) el.setAttribute('alt', iah);
				}
			}
		}
	}

	if (typeof MutationObserver === 'function') {
		var observer = new MutationObserver(function (mutations) {
			for (var i = 0; i < mutations.length; i++) {
				var added = mutations[i].addedNodes;
				for (var j = 0; j < added.length; j++) {
					translateNode(added[j]);
				}
			}
		});
		observer.observe(document.body, { childList: true, subtree: true });
	}
})();
