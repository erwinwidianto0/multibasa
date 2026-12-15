(function () {
	'use strict';

	var cfg = window.mlbsDynamicDomConfig || null;
	if (!cfg || !cfg.map || typeof cfg.map !== 'object' || !document.body) {
		return;
	}

	var rules = window.mlbsDomRules || null;

	function normalizeSpaces(raw) {
		if (rules && typeof rules.normalize === 'function') {
			return rules.normalize(raw);
		}
		return String(raw == null ? '' : raw)
			.replace(/[\s\u00a0\u200b-\u200d\ufeff]+/g, ' ')
			.trim();
	}

	function trimEdges(raw) {
		if (rules && typeof rules.trimEdges === 'function') {
			return rules.trimEdges(raw);
		}
		return String(raw == null ? '' : raw)
			.replace(/^[\s\u00a0\u200b-\u200d\ufeff]+|[\s\u00a0\u200b-\u200d\ufeff]+$/g, '');
	}

	function hasLetters(raw) {
		if (rules && typeof rules.hasLetters === 'function') {
			return rules.hasLetters(raw);
		}
		return /[a-zA-Z\u00C0-\u024F\u0400-\u04FF\u0600-\u06FF\u0900-\u097F\u0E00-\u0E7F\u3040-\u30FF\u4E00-\u9FFF\uAC00-\uD7AF]/.test(String(raw || ''));
	}

	var exactMap = Object.create(null);
	var normMap = Object.create(null);
	var translatedSet = Object.create(null);
	var hasEntries = false;

	Object.keys(cfg.map).forEach(function (src) {
		var tr = String(cfg.map[src] == null ? '' : cfg.map[src]);
		var s = trimEdges(src);
		var t = trimEdges(tr);
		if (!s || !t || s === t || s.indexOf('<') !== -1) {
			return;
		}
		exactMap[s] = tr;
		normMap[normalizeSpaces(s)] = tr;
		translatedSet[t] = 1;
		translatedSet[normalizeSpaces(t)] = 1;
		hasEntries = true;
	});

	if (!hasEntries) {
		return;
	}

	var extraSelectors = Array.isArray(cfg.excludedSelectors) ? cfg.excludedSelectors : [];
	var translatableAttrs = Array.isArray(cfg.attributes) && cfg.attributes.length
		? cfg.attributes.slice()
		: (rules && Array.isArray(rules.BASE_ATTRS)
			? rules.BASE_ATTRS.slice()
			: ['alt', 'title', 'placeholder', 'aria-label', 'data-placeholder']);

	var SKIP_TAGS = (rules && rules.SKIP_TAGS) || {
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

	function isIgnored(el) {
		if (!el || el.nodeType !== 1) {
			return false;
		}
		if (rules && typeof rules.isIgnoredElement === 'function') {
			return rules.isIgnoredElement(el, extraSelectors);
		}
		if (SKIP_TAGS[el.tagName]) {
			return true;
		}
		if (el.closest && el.closest('script, style, noscript, code, pre, svg, iframe, template, canvas, #wpadminbar, .mlbs-switcher, .notranslate, [data-no-translation], [translate="no"]')) {
			return true;
		}
		for (var i = 0; i < extraSelectors.length; i++) {
			var sel = String(extraSelectors[i] || '').trim();
			if (!sel) continue;
			try {
				if (el.closest && el.closest(sel)) return true;
			} catch (_e) {
				// Ignore malformed selector safely.
			}
		}
		return false;
	}

	function lookup(raw) {
		var s = trimEdges(raw);
		if (!s) {
			return null;
		}
		if (Object.prototype.hasOwnProperty.call(exactMap, s)) {
			return exactMap[s];
		}
		var n = normalizeSpaces(s);
		return Object.prototype.hasOwnProperty.call(normMap, n) ? normMap[n] : null;
	}

	// Anti-loop & anti-chain-translation state (max 3 writes per node per 10 seconds).
	var writtenText = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
	var writtenAttr = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
	var writeBudget = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
	var observedRoots = typeof WeakSet !== 'undefined' ? new WeakSet() : null;
	var boundFrames = typeof WeakSet !== 'undefined' ? new WeakSet() : null;

	function consumeWriteBudget(node, slot) {
		if (!writeBudget || !node) {
			return true;
		}
		var now = Date.now();
		var key = slot || 'text';
		var bucket = writeBudget.get(node);
		if (!bucket) {
			bucket = Object.create(null);
			writeBudget.set(node, bucket);
		}
		var rec = bucket[key];
		if (!rec || (now - rec.start) > 10000) {
			bucket[key] = { count: 1, start: now };
			return true;
		}
		if (rec.count >= 3) {
			return false;
		}
		rec.count += 1;
		return true;
	}

	function alreadyWrittenAttr(el, attrName, currentVal) {
		if (!writtenAttr || !el) {
			return false;
		}
		var map = writtenAttr.get(el);
		return Boolean(map && map[attrName] === currentVal);
	}

	function rememberWrittenAttr(el, attrName, writtenVal) {
		if (!writtenAttr || !el) {
			return;
		}
		var map = writtenAttr.get(el);
		if (!map) {
			map = Object.create(null);
			writtenAttr.set(el, map);
		}
		map[attrName] = writtenVal;
	}

	function translateTextNode(tNode) {
		if (!tNode || tNode.nodeType !== 3) {
			return;
		}
		var p = tNode.parentElement;
		if (!p || p.tagName === 'TEXTAREA' || isIgnored(p)) {
			return;
		}
		var raw = tNode.nodeValue || '';
		if (writtenText && writtenText.get(tNode) === raw) {
			return;
		}
		var hit = lookup(raw);
		if (hit === null) {
			return;
		}
		// Prevent chain A->B->C if this node was previously written by us to a translated value.
		if (writtenText && writtenText.has(tNode) && Object.prototype.hasOwnProperty.call(translatedSet, normalizeSpaces(raw))) {
			return;
		}
		var lead = (raw.match(/^\s*/) || [''])[0];
		var trail = (raw.match(/\s*$/) || [''])[0];
		var nextVal = lead + hit + trail;
		if (nextVal === raw || !consumeWriteBudget(tNode)) {
			return;
		}
		if (writtenText) {
			writtenText.set(tNode, nextVal);
		}
		tNode.nodeValue = nextVal;
	}

	var SPLIT_INLINE_TAGS = { SPAN: 1, I: 1, EM: 1, B: 1, DIV: 1 };

	function tryTranslateSplitLetterContainer(el) {
		if (!el || el.nodeType !== 1 || isIgnored(el)) {
			return false;
		}
		if (el.tagName === 'NAV' || el.tagName === 'UL' || el.tagName === 'OL' || el.tagName === 'SELECT') {
			return false;
		}
		var children = el.children;
		if (!children || children.length < 3 || children.length > 120) {
			return false;
		}
		// Reject if element has meaningful direct text nodes.
		for (var c = 0; c < el.childNodes.length; c++) {
			var cn = el.childNodes[c];
			if (cn.nodeType === 3 && normalizeSpaces(cn.nodeValue)) {
				return false;
			}
		}
		if (el.querySelector('a[href], button, input, select, textarea, nav')) {
			return false;
		}
		var parts = [];
		for (var i = 0; i < children.length; i++) {
			var ch = children[i];
			if (!SPLIT_INLINE_TAGS[ch.tagName] || ch.children.length > 0) {
				return false;
			}
			var rawCh = ch.textContent || '';
			var trimCh = trimEdges(rawCh);
			if (trimCh.length > 2) {
				return false;
			}
			parts.push(rawCh);
		}
		var combined = normalizeSpaces(parts.join(''));
		if (combined.length < 3 || !hasLetters(combined)) {
			return false;
		}
		if (writtenText && writtenText.get(el) === combined) {
			return true;
		}
		if (writtenText && writtenText.has(el) && Object.prototype.hasOwnProperty.call(translatedSet, combined)) {
			return true;
		}
		var hit = lookup(combined);
		if (hit === null) {
			return false;
		}
		if (!consumeWriteBudget(el)) {
			return true;
		}
		if (writtenText) {
			writtenText.set(el, hit);
		}
		el.textContent = hit;
		return true;
	}

	function translateElementAttrs(el) {
		if (!el || el.nodeType !== 1 || isIgnored(el)) {
			return;
		}
		for (var a = 0; a < translatableAttrs.length; a++) {
			var attrName = translatableAttrs[a];
			var av = el.getAttribute(attrName);
			if (!av || alreadyWrittenAttr(el, attrName, av)) {
				continue;
			}
			var ah = lookup(av);
			if (ah !== null && ah !== av) {
				if (writtenAttr && writtenAttr.has(el) && Object.prototype.hasOwnProperty.call(translatedSet, normalizeSpaces(av))) {
					continue;
				}
				if (!consumeWriteBudget(el, 'attr:' + attrName)) {
					continue;
				}
				rememberWrittenAttr(el, attrName, ah);
				el.setAttribute(attrName, ah);
			}
		}
		if (el.tagName === 'OPTGROUP') {
			var ogLabel = el.getAttribute('label');
			if (ogLabel && !alreadyWrittenAttr(el, 'label', ogLabel)) {
				var ogh = lookup(ogLabel);
				if (ogh !== null && ogh !== ogLabel && consumeWriteBudget(el, 'attr:label')) {
					rememberWrittenAttr(el, 'label', ogh);
					el.setAttribute('label', ogh);
				}
			}
		}
		if (el.tagName === 'INPUT') {
			var inpType = (el.type || '').toLowerCase();
			if (['submit', 'button', 'reset'].indexOf(inpType) !== -1 && el.value) {
				if (!alreadyWrittenAttr(el, 'value', el.value)) {
					var vh = lookup(el.value);
					if (vh !== null && vh !== el.value && consumeWriteBudget(el, 'attr:value')) {
						rememberWrittenAttr(el, 'value', vh);
						el.value = vh;
					}
				}
			} else if (inpType === 'image') {
				var imgAlt = el.getAttribute('alt');
				if (imgAlt && !alreadyWrittenAttr(el, 'alt', imgAlt)) {
					var iah = lookup(imgAlt);
					if (iah !== null && iah !== imgAlt && consumeWriteBudget(el, 'attr:alt')) {
						rememberWrittenAttr(el, 'alt', iah);
						el.setAttribute('alt', iah);
					}
				}
			}
		}
	}

	function sameOriginDoc(frame) {
		if (rules && typeof rules.sameOriginFrameDoc === 'function') {
			return rules.sameOriginFrameDoc(frame);
		}
		try {
			var d = frame.contentDocument;
			return d && d.body ? d : null;
		} catch (_e) {
			return null;
		}
	}

	function isFrameExcluded(frame) {
		if (!frame || frame.nodeType !== 1) {
			return true;
		}
		if (frame.closest && frame.closest('#wpadminbar, .mlbs-switcher, .notranslate, [data-no-translation], [translate="no"]')) {
			return true;
		}
		for (var i = 0; i < extraSelectors.length; i++) {
			var sel = String(extraSelectors[i] || '').trim();
			if (!sel) continue;
			try {
				if (frame.closest && frame.closest(sel)) return true;
			} catch (_e) {
				// Ignore malformed selector safely.
			}
		}
		return false;
	}

	function handleIframe(frame) {
		if (!frame || frame.tagName !== 'IFRAME' || isFrameExcluded(frame)) {
			return;
		}
		var doc = sameOriginDoc(frame);
		if (doc && doc.body) {
			try {
				if (frame.contentWindow && frame.contentWindow.mlbsDynamicDomConfig) {
					return;
				}
			} catch (_e) {
				return;
			}
			translateRoot(doc.body, doc);
			observeRoot(doc.body);
		}
		if (!boundFrames || !boundFrames.has(frame)) {
			if (boundFrames) {
				boundFrames.add(frame);
			}
			frame.addEventListener('load', function () {
				var d2 = sameOriginDoc(frame);
				if (!d2 || !d2.body) {
					return;
				}
				try {
					if (frame.contentWindow && frame.contentWindow.mlbsDynamicDomConfig) {
						return;
					}
				} catch (_e) {
					return;
				}
				translateRoot(d2.body, d2);
				observeRoot(d2.body);
			});
		}
	}

	function translateNode(root, ownerDoc) {
		if (!root) {
			return;
		}
		if (root.nodeType === 3) {
			translateTextNode(root);
			return;
		}
		if (root.nodeType !== 1 && root.nodeType !== 11) {
			return;
		}
		if (root.nodeType === 1) {
			if (root.tagName === 'IFRAME') {
				handleIframe(root);
				return;
			}
			if (isIgnored(root)) {
				return;
			}
			translateElementAttrs(root);
			if (tryTranslateSplitLetterContainer(root)) {
				return;
			}
			if (root.shadowRoot) {
				translateRoot(root.shadowRoot, ownerDoc || root.ownerDocument || document);
				observeRoot(root.shadowRoot);
			}
		}

		var doc = ownerDoc || (root.ownerDocument ? root.ownerDocument : document);
		if (!doc || typeof doc.createTreeWalker !== 'function') {
			return;
		}

		// First check nested elements for attributes, split-letter containers, open shadow roots, and same-origin iframes.
		var els = typeof root.querySelectorAll === 'function' ? root.querySelectorAll('*') : [];
		var limit = Math.min(els.length, 20000);
		for (var j = 0; j < limit; j++) {
			var el = els[j];
			if (!el || el.nodeType !== 1) {
				continue;
			}
			if (el.tagName === 'IFRAME') {
				handleIframe(el);
				continue;
			}
			if (isIgnored(el)) {
				continue;
			}
			translateElementAttrs(el);
			tryTranslateSplitLetterContainer(el);
			if (el.shadowRoot) {
				translateRoot(el.shadowRoot, doc);
				observeRoot(el.shadowRoot);
			}
		}

		var walker = doc.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
			acceptNode: function (node) {
				var p = node.parentElement;
				if (!p || p.tagName === 'TEXTAREA' || isIgnored(p)) {
					return NodeFilter.FILTER_REJECT;
				}
				return String(node.nodeValue || '').trim() ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
			},
		});
		var tn;
		var toUpdate = [];
		while ((tn = walker.nextNode())) {
			toUpdate.push(tn);
		}
		for (var i = 0; i < toUpdate.length; i++) {
			translateTextNode(toUpdate[i]);
		}
	}

	function translateRoot(root, ownerDoc) {
		translateNode(root, ownerDoc);
	}

	// Batched RAF mutation processor for childList, characterData, and attribute changes.
	var pendingNodes = [];
	var pendingSet = typeof Set !== 'undefined' ? new Set() : null;
	var rafScheduled = false;
	var watchAttrList = translatableAttrs.concat(['value', 'label']);

	function flushQueue() {
		rafScheduled = false;
		var batch = pendingNodes.slice();
		pendingNodes.length = 0;
		if (pendingSet) {
			pendingSet.clear();
		}
		for (var i = 0; i < batch.length; i++) {
			var target = batch[i];
			if (!target) {
				continue;
			}
			if (target.nodeType === 3) {
				translateTextNode(target);
			} else if (target.nodeType === 1) {
				translateNode(target, target.ownerDocument || document);
			}
		}
	}

	function enqueueTarget(node) {
		if (!node) {
			return;
		}
		if (pendingSet) {
			if (pendingSet.has(node)) {
				return;
			}
			pendingSet.add(node);
		}
		pendingNodes.push(node);
		if (!rafScheduled) {
			rafScheduled = true;
			if (typeof window.requestAnimationFrame === 'function') {
				window.requestAnimationFrame(flushQueue);
			} else {
				window.setTimeout(flushQueue, 16);
			}
		}
	}

	function observeRoot(root) {
		if (!root || typeof MutationObserver !== 'function') {
			return;
		}
		if (observedRoots) {
			if (observedRoots.has(root)) {
				return;
			}
			observedRoots.add(root);
		}
		var obs = new MutationObserver(function (mutations) {
			for (var i = 0; i < mutations.length; i++) {
				var m = mutations[i];
				if (m.type === 'childList') {
					var added = m.addedNodes;
					for (var j = 0; j < added.length; j++) {
						enqueueTarget(added[j]);
					}
				} else if (m.type === 'characterData') {
					enqueueTarget(m.target);
				} else if (m.type === 'attributes') {
					if (m.target && m.target.nodeType === 1) {
						translateElementAttrs(m.target);
					}
				}
			}
		});
		obs.observe(root, {
			childList: true,
			subtree: true,
			characterData: true,
			attributes: true,
			attributeFilter: watchAttrList,
		});
	}

	var didInitialLightPass = false;

	function runShadowAndFramePass() {
		if (!document.body) {
			return;
		}
		if (!didInitialLightPass) {
			didInitialLightPass = true;
			translateRoot(document.body, document);
		}
		if (rules && typeof rules.forEachOpenShadowRoot === 'function') {
			rules.forEachOpenShadowRoot(document.body, function (sr) {
				translateRoot(sr, document);
				observeRoot(sr);
			}, 20000);
		}
		var frames = document.body.querySelectorAll('iframe');
		for (var i = 0; i < frames.length; i++) {
			handleIframe(frames[i]);
		}
		// Also handle any initial client-rendered split-letter containers cleanly.
		var candidates = document.body.querySelectorAll('h1, h2, h3, h4, h5, h6, p, div, span, a, button, li, label');
		var lim = Math.min(candidates.length, 4000);
		for (var k = 0; k < lim; k++) {
			if (candidates[k].children && candidates[k].children.length >= 3) {
				tryTranslateSplitLetterContainer(candidates[k]);
			}
		}
	}

	observeRoot(document.body);
	window.setTimeout(runShadowAndFramePass, 0);
	window.addEventListener('load', function () {
		runShadowAndFramePass();
		window.setTimeout(runShadowAndFramePass, 1500);
	});
})();
