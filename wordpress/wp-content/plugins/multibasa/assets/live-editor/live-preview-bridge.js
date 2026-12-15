(function () {
	'use strict';

	if (window.parent === window) {
		return;
	}

	var ORIGIN = window.location.origin;
	var RULES = window.mlbsDomRules || null;
	var BRIDGE_CFG = window.mlbsPreviewBridgeConfig || {};
	var SKIP_TAGS = (RULES && RULES.SKIP_TAGS) || {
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
	var IGNORED_ANCESTOR_SEL = (RULES && RULES.IGNORED_ANCESTOR_SEL) || 'script, style, noscript, code, pre, svg, iframe, template, canvas, #wpadminbar, .mlbs-switcher, .mlbs-le-hover-box, .mlbs-le-selected-box, .elementor-sticky__spacer, .notranslate, [data-no-translation], [translate="no"]';
	var TRANSLATABLE_ATTRS = Array.isArray(BRIDGE_CFG.attributes) && BRIDGE_CFG.attributes.length
		? BRIDGE_CFG.attributes.slice()
		: ['alt', 'title', 'placeholder', 'aria-label', 'data-placeholder'];
	var COMPAT_CFG = (BRIDGE_CFG.compat && typeof BRIDGE_CFG.compat === 'object') ? BRIDGE_CFG.compat : {};
	var COMPAT_REGIONS = (COMPAT_CFG.regions && typeof COMPAT_CFG.regions === 'object') ? COMPAT_CFG.regions : {};
	var COMPAT_SUB_REGIONS = Array.isArray(COMPAT_CFG.subRegions) ? COMPAT_CFG.subRegions : [];
	var COMPAT_CLONES = Array.isArray(COMPAT_CFG.clones) ? COMPAT_CFG.clones : [];
	var COMPAT_TOGGLES = Array.isArray(COMPAT_CFG.toggles) ? COMPAT_CFG.toggles : [];

	var inspectMode = true;
	var scannedItems = []; // [{ id, region, typeLabel, attr, source, current, el, textNode, domPath, parentPath, parentSig, hidden, scope, frameEl }]
	var itemById = {};
	var itemsByEl = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
	var origSourceByNode = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
	var origAttrByEl = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
	var stableIdByNode = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
	var docTitleStableId = '';
	var splitLetterEls = typeof WeakSet !== 'undefined' ? new WeakSet() : null;
	var boundIframes = typeof WeakSet !== 'undefined' ? new WeakSet() : null;
	var boundIframeDocs = typeof WeakSet !== 'undefined' ? new WeakSet() : null;
	var origDocTitle = '';
	var isApplyingPatch = false;
	var patchClearTimer = null;
	var seq = 1;
	var lastScanFingerprint = '';
	var selectedItem = null;
	var hoverEl = null;
	var scanDomPathCache = null;
	var scanChildIdxCache = null;
	var scanParentSigCache = null;
	var scanAncestorVisCache = null;
	var scanUniqueIdCache = null;
	var scanUniqueDataIdCache = null;

	function normalizeText(str) {
		if (RULES && typeof RULES.normalize === 'function') {
			return RULES.normalize(str);
		}
		return String(str == null ? '' : str)
			.replace(/[\s\u00a0\u200b-\u200d\ufeff]+/g, ' ')
			.trim();
	}

	function closestComposed(el, sel) {
		if (RULES && typeof RULES.closestComposed === 'function') {
			return RULES.closestComposed(el, sel);
		}
		if (!el || !sel || !el.closest) return null;
		try {
			return el.closest(sel);
		} catch (_e) {
			return null;
		}
	}

	function looksNonText(val) {
		if (RULES && typeof RULES.looksNonText === 'function') {
			return RULES.looksNonText(val);
		}
		var s = normalizeText(val);
		return !s || /^[\[{]/.test(s) || /^(?:https?:|\/\/|\/|#|data:|mailto:|tel:)/i.test(s) || /^[\d\s.,:%+\-\/()]+$/.test(s);
	}

	function hasLetters(str) {
		if (RULES && typeof RULES.hasLetters === 'function') {
			return RULES.hasLetters(str);
		}
		return /[a-zA-Z\u00C0-\u024F\u0400-\u04FF\u0600-\u06FF\u0900-\u097F\u0E00-\u0E7F\u3040-\u30FF\u4E00-\u9FFF\uAC00-\uD7AF]/.test(String(str || ''));
	}

	function isInsideClone(el) {
		if (!el || el.nodeType !== 1 || !COMPAT_CLONES.length) return false;
		for (var i = 0; i < COMPAT_CLONES.length; i++) {
			var sel = String(COMPAT_CLONES[i] || '').trim();
			if (sel && closestComposed(el, sel)) return true;
		}
		return false;
	}

	function rememberOrigTextNode(tNode, cleanVal) {
		if (!origSourceByNode || !tNode) return cleanVal;
		if (origSourceByNode.has(tNode)) {
			return origSourceByNode.get(tNode);
		}
		origSourceByNode.set(tNode, cleanVal);
		return cleanVal;
	}

	function rememberOrigAttr(el, attrName, cleanVal) {
		if (!origAttrByEl || !el || !attrName) return cleanVal;
		var map = origAttrByEl.get(el);
		if (!map) {
			map = Object.create(null);
			origAttrByEl.set(el, map);
		}
		if (Object.prototype.hasOwnProperty.call(map, attrName)) {
			return map[attrName];
		}
		map[attrName] = cleanVal;
		return cleanVal;
	}

	function isStructuralExcluded(el) {
		if (!el || el.nodeType !== 1) return true;
		if (SKIP_TAGS[el.tagName]) return true;
		if (el.id === 'wpadminbar') return true;
		if (el.classList && (
			el.classList.contains('mlbs-switcher') ||
			el.classList.contains('mlbs-le-hover-box') ||
			el.classList.contains('mlbs-le-selected-box') ||
			el.classList.contains('elementor-sticky--active') ||
			el.classList.contains('elementor-sticky__spacer') ||
			el.classList.contains('notranslate')
		)) {
			return true;
		}
		return false;
	}

	function getSiblingTagIndex(el) {
		var p = el.parentElement;
		if (p && scanChildIdxCache) {
			var idxMap = scanChildIdxCache.get(p);
			if (!idxMap) {
				idxMap = new Map();
				var tagCounters = Object.create(null);
				var kids = p.children;
				for (var i = 0; i < kids.length; i++) {
					var k = kids[i];
					var tn = k.tagName;
					var curCount = tagCounters[tn] || 0;
					idxMap.set(k, curCount);
					if (!isStructuralExcluded(k)) {
						tagCounters[tn] = curCount + 1;
					}
				}
				scanChildIdxCache.set(p, idxMap);
			}
			var cachedIdx = idxMap.get(el);
			if (cachedIdx !== undefined) {
				return cachedIdx;
			}
		}
		var idx = 0;
		var sib = el.previousElementSibling;
		while (sib) {
			if (sib.tagName === el.tagName && !isStructuralExcluded(sib)) {
				idx++;
			}
			sib = sib.previousElementSibling;
		}
		return idx;
	}

	function isUniqueAnchorInDoc(ownerDoc, kind, val) {
		if (!ownerDoc || !val) return false;
		var cache = kind === 'id' ? scanUniqueIdCache : scanUniqueDataIdCache;
		if (cache && cache.has(val)) {
			return cache.get(val);
		}
		var isUnique = false;
		try {
			var sel = kind === 'id'
				? ('[id="' + val.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"]')
				: ('[data-id="' + val.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"]');
			isUnique = ownerDoc.querySelectorAll(sel).length === 1;
		} catch (_e) {
			isUnique = false;
		}
		if (cache) {
			cache.set(val, isUnique);
		}
		return isUnique;
	}

	function getElementDomPath(el) {
		if (!el || el.nodeType !== 1) return '';
		if (scanDomPathCache && scanDomPathCache.has(el)) {
			return scanDomPathCache.get(el);
		}
		var ownerDoc = el.ownerDocument || document;
		var docBody = ownerDoc && ownerDoc.body ? ownerDoc.body : document.body;
		if (el === docBody) {
			if (scanDomPathCache) scanDomPathCache.set(el, 'body');
			return 'body';
		}
		var rootNode = typeof el.getRootNode === 'function' ? el.getRootNode() : ownerDoc;
		var inShadow = Boolean(rootNode && rootNode.host && rootNode.host.nodeType === 1);
		if (!inShadow) {
			var dataId = el.getAttribute ? (el.getAttribute('data-id') || '').trim() : '';
			if (dataId && /^[a-zA-Z0-9_-]{4,32}$/.test(dataId) && isUniqueAnchorInDoc(ownerDoc, 'data-id', dataId)) {
				var dRes = '[data-id="' + dataId + '"]';
				if (scanDomPathCache) scanDomPathCache.set(el, dRes);
				return dRes;
			}
			var elId = (el.id || '').trim();
			if (elId && !/^\d+$/.test(elId) && /^[a-zA-Z][a-zA-Z0-9_-]{1,48}$/.test(elId) && !/(?:^mlbs-|-\d{6,}$)/.test(elId) && isUniqueAnchorInDoc(ownerDoc, 'id', elId)) {
				var iRes = '#' + elId;
				if (scanDomPathCache) scanDomPathCache.set(el, iRes);
				return iRes;
			}
		}
		var seg = el.tagName.toLowerCase() + '[' + getSiblingTagIndex(el) + ']';
		var parentPath = '';
		if (el.parentElement) {
			parentPath = getElementDomPath(el.parentElement);
		} else if (inShadow) {
			parentPath = getElementDomPath(rootNode.host) + '::shadow';
		}
		var full = parentPath ? (parentPath + '>' + seg) : seg;
		if (scanDomPathCache) {
			scanDomPathCache.set(el, full);
		}
		return full;
	}

	function getElementParentSignature(el) {
		var p = el && el.parentElement ? el.parentElement : null;
		if (!p || p.nodeType !== 1) return '';
		if (scanParentSigCache && scanParentSigCache.has(p)) {
			return scanParentSigCache.get(p);
		}
		var childCount = 0;
		for (var i = 0; i < p.children.length; i++) {
			if (!isStructuralExcluded(p.children[i])) childCount++;
		}
		var textCount = 0;
		for (var j = 0; j < p.childNodes.length; j++) {
			if (p.childNodes[j].nodeType === 3 && normalizeText(p.childNodes[j].nodeValue)) {
				textCount++;
			}
		}
		var sig = p.tagName.toLowerCase() + ':' + childCount + ':' + textCount;
		if (scanParentSigCache) {
			scanParentSigCache.set(p, sig);
		}
		return sig;
	}

	function getTextNodeOrdinal(parentEl, targetNode) {
		if (!parentEl || !targetNode) return 0;
		var ord = 0;
		for (var i = 0; i < parentEl.childNodes.length; i++) {
			var ch = parentEl.childNodes[i];
			if (ch === targetNode) return ord;
			if (ch.nodeType === 3 && isMeaningfulText(ch.nodeValue)) ord++;
		}
		return ord;
	}

	function getStableItemId(entry) {
		if (entry.attr === 'document_title') {
			if (!docTitleStableId) {
				docTitleStableId = 'dom_' + seq++;
			}
			return docTitleStableId;
		}
		var anchor = entry.textNode || entry.el;
		var slotKey = entry.textNode ? '__tn__' : (entry.isSplitText ? '__split__' : (entry.attr || 'text'));
		if (stableIdByNode && anchor) {
			var map = stableIdByNode.get(anchor);
			if (!map) {
				map = Object.create(null);
				stableIdByNode.set(anchor, map);
			}
			if (map[slotKey]) {
				return map[slotKey];
			}
			var nextId = 'dom_' + seq++;
			map[slotKey] = nextId;
			return nextId;
		}
		return 'dom_' + seq++;
	}

	function addItem(entry) {
		var id = getStableItemId(entry);
		entry.id = id;
		if (!entry.domPath && entry.el && entry.el.nodeType === 1) {
			var basePath = getElementDomPath(entry.el);
			if (entry.attr === 'text' && entry.textNode) {
				entry.domPath = basePath + ':t' + getTextNodeOrdinal(entry.el, entry.textNode);
			} else {
				entry.domPath = basePath + '@' + (entry.attr || 'text');
			}
			entry.parentPath = entry.el.parentElement ? getElementDomPath(entry.el.parentElement) : '';
			entry.parentSig = getElementParentSignature(entry.el);
		}
		scannedItems.push(entry);
		itemById[id] = entry;
		if (itemsByEl && entry.el) {
			var bucket = itemsByEl.get(entry.el);
			if (!bucket) {
				bucket = [];
				itemsByEl.set(entry.el, bucket);
			}
			bucket.push(entry);
		}
		return entry;
	}

	// Create non-intrusive fixed highlight boxes (never mutates page box model or Elementor CSS!)
	var hoverBox = document.createElement('div');
	hoverBox.className = 'mlbs-le-hover-box';
	var hoverPill = document.createElement('span');
	hoverPill.className = 'mlbs-le-hover-pill';
	hoverBox.appendChild(hoverPill);

	var selectedBox = document.createElement('div');
	selectedBox.className = 'mlbs-le-selected-box';

	function ensureOverlays() {
		if (!hoverBox.parentNode && document.body) {
			document.body.appendChild(hoverBox);
			document.body.appendChild(selectedBox);
		}
	}

	var extraExcludedSelectors = Array.isArray(BRIDGE_CFG.excludedSelectors)
		? BRIDGE_CFG.excludedSelectors
		: [];

	function isFrameExcluded(frameEl) {
		if (!frameEl || frameEl.nodeType !== 1) return true;
		if (closestComposed(frameEl, '#wpadminbar, .mlbs-switcher, .mlbs-le-hover-box, .mlbs-le-selected-box, .notranslate, [data-no-translation], [translate="no"]')) {
			return true;
		}
		for (var i = 0; i < extraExcludedSelectors.length; i++) {
			var sel = String(extraExcludedSelectors[i] || '').trim();
			if (sel && closestComposed(frameEl, sel)) return true;
		}
		return false;
	}

	function isInsideIgnored(el) {
		if (!el || el.nodeType !== 1) return false;
		if (RULES && typeof RULES.isIgnoredElement === 'function') {
			return RULES.isIgnoredElement(el, extraExcludedSelectors);
		}
		if (SKIP_TAGS[el.tagName]) return true;
		if (closestComposed(el, IGNORED_ANCESTOR_SEL)) {
			return true;
		}
		for (var i = 0; i < extraExcludedSelectors.length; i++) {
			var sel = String(extraExcludedSelectors[i] || '').trim();
			if (!sel) continue;
			if (closestComposed(el, sel)) return true;
		}
		return false;
	}

	function isMeaningfulText(str) {
		if (RULES && typeof RULES.isMeaningfulText === 'function') {
			return RULES.isMeaningfulText(str);
		}
		var s = String(str || '').replace(/\s+/g, ' ').trim();
		if (!s) return false;
		try {
			if (/[\p{L}\p{N}]/u.test(s)) return true;
		} catch (_e) {
			if (/[a-zA-Z0-9\u00C0-\u024F\u4e00-\u9fa5\u3040-\u309f\u30a0-\u30ff\uac00-\ud7af\u0600-\u06FF]/i.test(s)) return true;
		}
		return s.length >= 2 && !/^[\s.,:;!?@#$%^&*()_+=\-\/\\|<>~`'"•·–—[\]{}]+$/.test(s);
	}

	function cleanPreviewUrl(rawUrl) {
		var s = String(rawUrl || '').trim();
		if (!s || s === '#' || s.indexOf('javascript:') === 0 || s.indexOf('mailto:') === 0 || s.indexOf('tel:') === 0) {
			return s;
		}
		if (s.indexOf('mlbs_live_preview') === -1 && s.indexOf('mlbs_live_editor') === -1) {
			return s;
		}
		try {
			var u = new URL(s, ORIGIN);
			u.searchParams.delete('mlbs_live_preview');
			u.searchParams.delete('mlbs_live_editor');
			return u.toString();
		} catch (_e) {
			return s;
		}
	}

	function detectRegionInfo(el) {
		if (!el || el.nodeType !== 1) return { region: 'content', subLabel: '' };
		for (var sr = 0; sr < COMPAT_SUB_REGIONS.length; sr++) {
			var sub = COMPAT_SUB_REGIONS[sr];
			if (sub && sub.selector && closestComposed(el, sub.selector)) {
				return { region: sub.region || 'content', subLabel: String(sub.label || '') };
			}
		}
		var headerSels = Array.isArray(COMPAT_REGIONS.header) ? COMPAT_REGIONS.header : [];
		for (var h = 0; h < headerSels.length; h++) {
			if (headerSels[h] && closestComposed(el, headerSels[h])) {
				return { region: 'header', subLabel: '' };
			}
		}
		var footerSels = Array.isArray(COMPAT_REGIONS.footer) ? COMPAT_REGIONS.footer : [];
		for (var f = 0; f < footerSels.length; f++) {
			if (footerSels[f] && closestComposed(el, footerSels[f])) {
				return { region: 'footer', subLabel: '' };
			}
		}
		if (closestComposed(el, 'header, [role="banner"], #masthead, #site-header, .site-header, .theme-header, .ast-above-header-bar, .ast-primary-header-bar, .elementor-location-header, .ehf-header, nav, .main-navigation')) {
			return { region: 'header', subLabel: '' };
		}
		if (closestComposed(el, 'footer, [role="contentinfo"], #colophon, #site-footer, .site-footer, .theme-footer, .ast-footer-overlay, .elementor-location-footer, .ehf-footer, .site-info')) {
			return { region: 'footer', subLabel: '' };
		}
		if (closestComposed(el, 'aside, [role="complementary"], .widget-area, .sidebar, .widget')) {
			return { region: 'sidebar', subLabel: '' };
		}
		return { region: 'content', subLabel: '' };
	}

	function detectRegion(el) {
		return detectRegionInfo(el).region;
	}

	function regionLabel(region) {
		if (region === 'meta') return 'Meta Tag';
		if (region === 'header') return 'Header & Navigasi';
		if (region === 'footer') return 'Footer';
		if (region === 'sidebar') return 'Sidebar & Widget';
		if (region === 'media') return 'Gambar & Form';
		return 'Konten & Halaman';
	}

	var SPLIT_INLINE_TAGS = { SPAN: 1, I: 1, EM: 1, B: 1, DIV: 1 };

	function getSplitLetterText(el) {
		if (!el || el.nodeType !== 1 || isInsideIgnored(el) || isInsideClone(el)) return '';
		if (el.tagName === 'NAV' || el.tagName === 'UL' || el.tagName === 'OL' || el.tagName === 'SELECT') return '';
		var children = el.children;
		if (!children || children.length < 3 || children.length > 120) return '';
		for (var c = 0; c < el.childNodes.length; c++) {
			var cn = el.childNodes[c];
			if (cn.nodeType === 3 && normalizeText(cn.nodeValue)) return '';
		}
		if (el.querySelector && el.querySelector('a[href], button, input, select, textarea, nav')) return '';
		var parts = [];
		for (var i = 0; i < children.length; i++) {
			var ch = children[i];
			if (!SPLIT_INLINE_TAGS[ch.tagName] || ch.children.length > 0) return '';
			var rawCh = ch.textContent || '';
			var trimCh = normalizeText(rawCh);
			if (trimCh.length > 2) return '';
			parts.push(rawCh);
		}
		var combined = normalizeText(parts.join(''));
		if (combined.length < 3 || !hasLetters(combined)) return '';
		return combined;
	}

	function isInsideSplitLetter(el) {
		if (!splitLetterEls || !el) return false;
		var cur = el;
		var hops = 0;
		while (cur && hops < 4) {
			if (splitLetterEls.has(cur)) return true;
			cur = cur.parentElement;
			hops++;
		}
		return false;
	}

	function isElementVisibleCached(el, cache) {
		var rectEl = resolveVisualRectElement(el);
		if (!rectEl) return false;
		if (cache && cache.has(rectEl)) {
			return cache.get(rectEl);
		}
		var vis = isElementVisibleForPointer(rectEl);
		if (cache) {
			cache.set(rectEl, vis);
		}
		return vis;
	}

	var DEDICATED_ATTRS = { alt: 1, title: 1, placeholder: 1, 'aria-label': 1, 'data-placeholder': 1 };

	function scanRootContainer(container, scope, frameEl, visCache) {
		if (!container) return;
		var curScope = scope || 'light';
		var ownerDoc = container.ownerDocument || document;
		var localSplitContainers = [];

		// Pre-detect split-letter animated containers so their 1-2 char children are merged into 1 editable item.
		var allNodes = typeof container.querySelectorAll === 'function' ? container.querySelectorAll('*') : [];
		for (var sp = 0; sp < allNodes.length; sp++) {
			var candSp = allNodes[sp];
			if (candSp.children && candSp.children.length >= 3) {
				var combinedSp = getSplitLetterText(candSp);
				if (combinedSp) {
					if (splitLetterEls) splitLetterEls.add(candSp);
					localSplitContainers.push({ el: candSp, text: combinedSp });
				}
			}
		}

		for (var ls = 0; ls < localSplitContainers.length; ls++) {
			var spRec = localSplitContainers[ls];
			var spInfo = detectRegionInfo(spRec.el);
			var spTag = spRec.el.tagName.toLowerCase();
			var spVis = isElementVisibleCached(spRec.el, visCache);
			addItem({
				region: spInfo.region,
				typeLabel: regionLabel(spInfo.region) + (spInfo.subLabel ? ' · ' + spInfo.subLabel : '') + ' · <' + spTag + '>',
				attr: 'text',
				source: rememberOrigAttr(spRec.el, '__split__', spRec.text),
				current: spRec.text,
				el: spRec.el,
				textNode: null,
				isSplitText: true,
				hidden: !spVis,
				scope: curScope,
				frameEl: frameEl || null,
			});
		}

		var walker = ownerDoc.createTreeWalker(container, NodeFilter.SHOW_TEXT, {
			acceptNode: function (node) {
				var p = node.parentElement;
				if (!p || p.tagName === 'OPTION' || p.tagName === 'TEXTAREA' || isInsideIgnored(p) || isInsideClone(p) || isInsideSplitLetter(p)) {
					return NodeFilter.FILTER_REJECT;
				}
				if (!isMeaningfulText(node.nodeValue)) return NodeFilter.FILTER_REJECT;
				return NodeFilter.FILTER_ACCEPT;
			},
		});

		var tNode;
		while ((tNode = walker.nextNode())) {
			var parentEl = tNode.parentElement;
			var cleanText = normalizeText(tNode.nodeValue);
			var origText = rememberOrigTextNode(tNode, cleanText);
			var regInfo = detectRegionInfo(parentEl);
			var tagName = parentEl.tagName.toLowerCase();
			var isVis = isElementVisibleCached(parentEl, visCache);
			addItem({
				region: regInfo.region,
				typeLabel: regionLabel(regInfo.region) + (regInfo.subLabel ? ' · ' + regInfo.subLabel : '') + ' · <' + tagName + '>',
				attr: 'text',
				source: origText,
				current: cleanText,
				el: parentEl,
				textNode: tNode,
				hidden: !isVis,
				scope: curScope,
				frameEl: frameEl || null,
			});
		}

		// Scan images, form placeholders, buttons/inputs, select options, registered attributes, open Shadow DOMs, and same-origin iframes
		for (var idx = 0; idx < allNodes.length; idx++) {
			var el = allNodes[idx];
			if (!el || el.nodeType !== 1) continue;

			if (el.tagName === 'IFRAME' && curScope !== 'iframe') {
				if (isFrameExcluded(el)) {
					continue;
				}
				var fDoc = RULES && typeof RULES.sameOriginFrameDoc === 'function' ? RULES.sameOriginFrameDoc(el) : null;
				if (fDoc && fDoc.body) {
					var skipBridgeFrame = false;
					try {
						if (el.contentWindow && el.contentWindow.mlbsPreviewBridgeConfig) {
							skipBridgeFrame = true;
						}
					} catch (_e) {
						skipBridgeFrame = true;
					}
					if (!skipBridgeFrame) {
						bindSameOriginIframe(el, fDoc);
						scanRootContainer(fDoc.body, 'iframe', el, visCache);
					}
				}
				continue;
			}

			if (isInsideIgnored(el) || isInsideClone(el)) continue;

			var tag = el.tagName.toLowerCase();

			// Fast skip for plain elements with zero attributes and no shadow root / special tag.
			var hasAttrs = typeof el.hasAttributes === 'function' ? el.hasAttributes() : true;
			if (!hasAttrs && !el.shadowRoot && tag !== 'option' && tag !== 'input' && tag !== 'textarea') {
				continue;
			}

			if (el.shadowRoot) {
				scanRootContainer(el.shadowRoot, 'shadow', frameEl || null, visCache);
			}

			var elRegInfo = detectRegionInfo(el);
			var reg = elRegInfo.region;
			var elHidden = !isElementVisibleCached(el, visCache);
			var subSuffix = elRegInfo.subLabel ? ' · ' + elRegInfo.subLabel : '';

			if (tag === 'img') {
				var candSrcs = [
					el.getAttribute('data-orig-src'),
					el.getAttribute('data-litespeed-src'),
					el.getAttribute('data-lazy-src'),
					el.getAttribute('data-src'),
					el.getAttribute('src'),
					el.currentSrc,
				];
				var imgSrc = '';
				for (var cs = 0; cs < candSrcs.length; cs++) {
					var sVal = String(candSrcs[cs] || '').trim();
					if (sVal && sVal.indexOf('data:image/svg+xml') !== 0) {
						imgSrc = sVal;
						break;
					}
				}
				var rect = el.getBoundingClientRect ? el.getBoundingClientRect() : { width: 100, height: 100 };
				var isTinyPixel = (rect.width > 0 && rect.width <= 2 && rect.height > 0 && rect.height <= 2);
				if (imgSrc && !isTinyPixel) {
					var origImgSrc = (el.dataset && el.dataset.mlbsOrigSrc) ? el.dataset.mlbsOrigSrc : rememberOrigAttr(el, 'src', imgSrc);
					addItem({
						region: 'media',
						typeLabel: 'Gambar · src',
						attr: 'src',
						source: origImgSrc,
						current: imgSrc,
						el: el,
						textNode: null,
						hidden: elHidden,
						scope: curScope,
						frameEl: frameEl || null,
					});
				}
				var altVal = normalizeText(el.getAttribute('alt') || '');
				var titleVal = normalizeText(el.getAttribute('title') || '');
				if (isMeaningfulText(altVal)) {
					addItem({
						region: 'media',
						typeLabel: 'Gambar · alt',
						attr: 'alt',
						source: rememberOrigAttr(el, 'alt', altVal),
						current: altVal,
						el: el,
						textNode: null,
						hidden: elHidden,
						scope: curScope,
						frameEl: frameEl || null,
					});
				}
				if (isMeaningfulText(titleVal)) {
					addItem({
						region: 'media',
						typeLabel: 'Gambar · title',
						attr: 'title',
						source: rememberOrigAttr(el, 'title', titleVal),
						current: titleVal,
						el: el,
						textNode: null,
						hidden: elHidden,
						scope: curScope,
						frameEl: frameEl || null,
					});
				}
			} else if (tag === 'option') {
				var optText = normalizeText(el.textContent || '');
				if (isMeaningfulText(optText)) {
					addItem({
						region: (reg === 'header' || reg === 'footer') ? reg : 'media',
						typeLabel: 'Dropdown · option',
						attr: 'text',
						source: rememberOrigAttr(el, '__text__', optText),
						current: optText,
						el: el,
						textNode: null,
						hidden: elHidden,
						scope: curScope,
						frameEl: frameEl || null,
					});
				}
				continue;
			} else {
				if (tag === 'optgroup') {
					var ogLabel = normalizeText(el.getAttribute('label') || '');
					if (isMeaningfulText(ogLabel)) {
						addItem({
							region: (reg === 'header' || reg === 'footer') ? reg : 'media',
							typeLabel: 'Dropdown · optgroup',
							attr: 'label',
							source: rememberOrigAttr(el, 'label', ogLabel),
							current: ogLabel,
							el: el,
							textNode: null,
							hidden: elHidden,
							scope: curScope,
							frameEl: frameEl || null,
						});
					}
				}

				var dataPh = normalizeText(el.getAttribute('data-placeholder') || '');
				if (isMeaningfulText(dataPh)) {
					addItem({
						region: 'media',
						typeLabel: 'Form · data-placeholder',
						attr: 'data-placeholder',
						source: rememberOrigAttr(el, 'data-placeholder', dataPh),
						current: dataPh,
						el: el,
						textNode: null,
						hidden: elHidden,
						scope: curScope,
						frameEl: frameEl || null,
					});
				}

				if (tag === 'input' || tag === 'textarea') {
					var ph = normalizeText(el.getAttribute('placeholder') || '');
					if (isMeaningfulText(ph)) {
						addItem({
							region: 'media',
							typeLabel: 'Form · placeholder',
							attr: 'placeholder',
							source: rememberOrigAttr(el, 'placeholder', ph),
							current: ph,
							el: el,
							textNode: null,
							hidden: elHidden,
							scope: curScope,
							frameEl: frameEl || null,
						});
					}
					var inputType = tag === 'input' ? (el.type || '').toLowerCase() : '';
					if (tag === 'input' && ['submit', 'button', 'reset'].indexOf(inputType) !== -1) {
						var val = normalizeText(el.value || '');
						if (isMeaningfulText(val)) {
							addItem({
								region: reg === 'header' || reg === 'footer' ? reg : 'media',
								typeLabel: 'Tombol · value',
								attr: 'value',
								source: rememberOrigAttr(el, 'value', val),
								current: val,
								el: el,
								textNode: null,
								hidden: elHidden,
								scope: curScope,
								frameEl: frameEl || null,
							});
						}
					}
					if (tag === 'input' && inputType === 'image') {
						var inputAlt = normalizeText(el.getAttribute('alt') || '');
						if (isMeaningfulText(inputAlt)) {
							addItem({
								region: reg === 'header' || reg === 'footer' ? reg : 'media',
								typeLabel: 'Tombol · alt',
								attr: 'alt',
								source: rememberOrigAttr(el, 'alt', inputAlt),
								current: inputAlt,
								el: el,
								textNode: null,
								hidden: elHidden,
								scope: curScope,
								frameEl: frameEl || null,
							});
						}
					}
				}

				if (tag === 'a') {
					var rawHref = cleanPreviewUrl((el.getAttribute('href') || '').trim());
					if (rawHref && rawHref !== '#' && rawHref.indexOf('javascript:') !== 0) {
						var origHref = (el.dataset && el.dataset.mlbsOrigHref) ? el.dataset.mlbsOrigHref : rememberOrigAttr(el, 'href', rawHref);
						addItem({
							region: reg === 'header' || reg === 'footer' ? reg : 'content',
							typeLabel: regionLabel(reg) + subSuffix + ' · Link URL',
							attr: 'href',
							source: origHref,
							current: rawHref,
							el: el,
							textNode: null,
							hidden: elHidden,
							scope: curScope,
							frameEl: frameEl || null,
						});
					}
				}

				var aria = normalizeText(el.getAttribute('aria-label') || '');
				if (isMeaningfulText(aria) && normalizeText(el.textContent || '') !== aria) {
					addItem({
						region: reg === 'header' || reg === 'footer' ? reg : 'media',
						typeLabel: 'Aksesibilitas · aria-label',
						attr: 'aria-label',
						source: rememberOrigAttr(el, 'aria-label', aria),
						current: aria,
						el: el,
						textNode: null,
						hidden: elHidden,
						scope: curScope,
						frameEl: frameEl || null,
					});
				}

				var inlineBg = el.style && el.style.backgroundImage ? String(el.style.backgroundImage).trim() : '';
				if (inlineBg && inlineBg !== 'none') {
					var bgMatch = inlineBg.match(/url\(\s*['"]?([^'")]+)['"]?\s*\)/i);
					if (bgMatch && bgMatch[1]) {
						var bgUrl = String(bgMatch[1]).trim();
						if (bgUrl && bgUrl.indexOf('data:image/svg+xml') !== 0) {
							var origBg = (el.dataset && el.dataset.mlbsOrigBg) ? el.dataset.mlbsOrigBg : rememberOrigAttr(el, 'bg_image', bgUrl);
							addItem({
								region: 'media',
								typeLabel: 'Gambar · background',
								attr: 'bg_image',
								source: origBg,
								current: bgUrl,
								el: el,
								textNode: null,
								hidden: elHidden,
								scope: curScope,
								frameEl: frameEl || null,
							});
						}
					}
				}
				var titleAttr = normalizeText(el.getAttribute('title') || '');
				if (isMeaningfulText(titleAttr) && normalizeText(el.textContent || '') !== titleAttr) {
					addItem({
						region: reg === 'header' || reg === 'footer' ? reg : 'media',
						typeLabel: 'Elemen · title',
						attr: 'title',
						source: rememberOrigAttr(el, 'title', titleAttr),
						current: titleAttr,
						el: el,
						textNode: null,
						hidden: elHidden,
						scope: curScope,
						frameEl: frameEl || null,
					});
				}
			}

			// Extra registered attributes from PHP registry (e.g. data-tooltip, data-bs-original-title, aria-description).
			for (var ea = 0; ea < TRANSLATABLE_ATTRS.length; ea++) {
				var eaName = TRANSLATABLE_ATTRS[ea];
				if (!eaName || DEDICATED_ATTRS[eaName]) continue;
				var eaVal = normalizeText(el.getAttribute(eaName) || '');
				if (!eaVal || !isMeaningfulText(eaVal) || looksNonText(eaVal)) continue;
				if (normalizeText(el.textContent || '') === eaVal) continue;
				addItem({
					region: reg === 'header' || reg === 'footer' ? reg : 'media',
					typeLabel: 'Atribut · ' + eaName,
					attr: eaName,
					source: rememberOrigAttr(el, eaName, eaVal),
					current: eaVal,
					el: el,
					textNode: null,
					hidden: elHidden,
					scope: curScope,
					frameEl: frameEl || null,
				});
			}
		}
	}

	function scanDocument(forcePost) {
		ensureOverlays();
		var prevSelectedEl = selectedItem ? selectedItem.el : null;
		var prevSelectedTextNode = selectedItem ? selectedItem.textNode : null;
		var prevSelectedAttr = selectedItem ? selectedItem.attr : '';

		scannedItems = [];
		itemById = {};
		itemsByEl = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
		splitLetterEls = typeof WeakSet !== 'undefined' ? new WeakSet() : null;
		var scanVisCache = typeof Map !== 'undefined' ? new Map() : null;
		scanDomPathCache = typeof Map !== 'undefined' ? new Map() : null;
		scanChildIdxCache = typeof Map !== 'undefined' ? new Map() : null;
		scanParentSigCache = typeof Map !== 'undefined' ? new Map() : null;
		scanAncestorVisCache = typeof Map !== 'undefined' ? new Map() : null;
		scanUniqueIdCache = typeof Map !== 'undefined' ? new Map() : null;
		scanUniqueDataIdCache = typeof Map !== 'undefined' ? new Map() : null;

		// 1. Scan <head> Meta & Document Title
		if (isMeaningfulText(document.title)) {
			var curDocTitle = normalizeText(document.title);
			if (!origDocTitle) {
				origDocTitle = curDocTitle;
			}
			addItem({
				region: 'meta',
				typeLabel: 'Meta · <title>',
				attr: 'document_title',
				source: origDocTitle,
				current: curDocTitle,
				el: document.querySelector('title'),
				textNode: null,
				domPath: 'head>document_title',
			});
		}

		var metaSelectors = [
			{ sel: 'meta[name="description"]', label: 'Meta · description', path: 'head>meta[description]' },
			{ sel: 'meta[name="keywords"]', label: 'Meta · keywords', path: 'head>meta[keywords]' },
			{ sel: 'meta[property="og:title"]', label: 'Meta · og:title', path: 'head>meta[og:title]' },
			{ sel: 'meta[property="og:description"]', label: 'Meta · og:description', path: 'head>meta[og:description]' },
			{ sel: 'meta[property="og:site_name"]', label: 'Meta · og:site_name', path: 'head>meta[og:site_name]' },
			{ sel: 'meta[name="twitter:title"], meta[property="twitter:title"]', label: 'Meta · twitter:title', path: 'head>meta[twitter:title]' },
			{ sel: 'meta[name="twitter:description"], meta[property="twitter:description"]', label: 'Meta · twitter:description', path: 'head>meta[twitter:description]' },
		];
		metaSelectors.forEach(function (ms) {
			var list = document.querySelectorAll(ms.sel);
			for (var i = 0; i < list.length; i++) {
				var m = list[i];
				var c = normalizeText(m.getAttribute('content') || '');
				if (isMeaningfulText(c)) {
					addItem({
						region: 'meta',
						typeLabel: ms.label,
						attr: 'content',
						source: rememberOrigAttr(m, 'content', c),
						current: c,
						el: m,
						textNode: null,
						domPath: ms.path,
					});
					break;
				}
			}
		});

		if (document.body) {
			scanRootContainer(document.body, 'light', null, scanVisCache);
		}
		scanDomPathCache = null;
		scanChildIdxCache = null;
		scanParentSigCache = null;
		scanAncestorVisCache = null;
		scanUniqueIdCache = null;
		scanUniqueDataIdCache = null;

		// Re-link selectedItem after rescan so active selection survives DOM updates
		if (prevSelectedTextNode || prevSelectedEl) {
			for (var s = 0; s < scannedItems.length; s++) {
				if ((prevSelectedTextNode && scannedItems[s].textNode === prevSelectedTextNode) ||
					(prevSelectedEl && scannedItems[s].el === prevSelectedEl && (!prevSelectedAttr || scannedItems[s].attr === prevSelectedAttr))) {
					selectedItem = scannedItems[s];
					updateSelectedBox();
					break;
				}
			}
		}

		var fpHash = 2166136261;
		for (var fi = 0; fi < scannedItems.length; fi++) {
			var fIt = scannedItems[fi];
			var fRow = fIt.id + '|' + (fIt.domPath || '') + '|' + (fIt.source || '') + '|' + (fIt.hidden ? '1' : '0');
			for (var fc = 0; fc < fRow.length; fc++) {
				fpHash ^= fRow.charCodeAt(fc);
				fpHash = Math.imul ? Math.imul(fpHash, 16777619) : ((fpHash * 16777619) >>> 0);
			}
		}
		var fp = scannedItems.length + '|' + (fpHash >>> 0);
		if (!forcePost && fp === lastScanFingerprint) {
			return;
		}
		lastScanFingerprint = fp;

		postScan();
	}

	function postScan() {
		var serialized = scannedItems.map(function (it) {
			return {
				id: it.id,
				region: it.region,
				typeLabel: it.typeLabel,
				attr: it.attr,
				source: it.source,
				current: it.current,
				domPath: it.domPath || '',
				parentPath: it.parentPath || '',
				parentSig: it.parentSig || '',
				hidden: Boolean(it.hidden),
				scope: it.scope || 'light',
			};
		});

		window.parent.postMessage(
			{
				type: 'mlbs:scan-result',
				pageContext: window.mlbsLivePreviewContext || null,
				url: window.location.href,
				selectedId: selectedItem ? selectedItem.id : '',
				items: serialized,
			},
			ORIGIN
		);
	}

	function findDirectTextNode(el) {
		if (!el) return null;
		for (var i = 0; i < el.childNodes.length; i++) {
			var n = el.childNodes[i];
			if (n.nodeType === 3 && isMeaningfulText(n.nodeValue)) {
				return n;
			}
		}
		return null;
	}

	function isElementVisibleForPointer(el) {
		if (!el || el.nodeType !== 1) return false;
		if (!el.getBoundingClientRect || !el.getClientRects) return false;
		var r = el.getBoundingClientRect();
		if (r.width <= 0 || r.height <= 0) return false;
		if (el.getClientRects().length === 0) return false;
		if (el.classList && (
			el.classList.contains('screen-reader-text') ||
			el.classList.contains('sr-only') ||
			el.classList.contains('visually-hidden')
		)) {
			return false;
		}
		var win = (el.ownerDocument && el.ownerDocument.defaultView) ? el.ownerDocument.defaultView : window;
		if (win && win.getComputedStyle) {
			var cur = el;
			var hops = 0;
			var docBody = el.ownerDocument && el.ownerDocument.body ? el.ownerDocument.body : document.body;
			var visited = scanAncestorVisCache ? [] : null;
			while (cur && cur.nodeType === 1 && cur !== docBody && hops < 14) {
				if (scanAncestorVisCache && cur !== el && scanAncestorVisCache.has(cur)) {
					var ancVis = scanAncestorVisCache.get(cur);
					if (visited) {
						for (var vi = 0; vi < visited.length; vi++) {
							scanAncestorVisCache.set(visited[vi], ancVis);
						}
					}
					return ancVis;
				}
				var cs = win.getComputedStyle(cur);
				if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity) === 0) {
					if (scanAncestorVisCache) {
						scanAncestorVisCache.set(cur, false);
						if (visited) {
							for (var vf = 0; vf < visited.length; vf++) {
								scanAncestorVisCache.set(visited[vf], false);
							}
						}
					}
					return false;
				}
				if (cur === el && r.width <= 2 && r.height <= 2 && (cs.clip === 'rect(1px, 1px, 1px, 1px)' || cs.clipPath === 'inset(50%)')) {
					return false;
				}
				if (visited) {
					visited.push(cur);
				}
				if (cur.parentElement) {
					cur = cur.parentElement;
				} else {
					var rt = typeof cur.getRootNode === 'function' ? cur.getRootNode() : null;
					cur = rt && rt.host && rt.host.nodeType === 1 ? rt.host : null;
				}
				hops++;
			}
			if (visited && scanAncestorVisCache) {
				for (var vt = 0; vt < visited.length; vt++) {
					scanAncestorVisCache.set(visited[vt], true);
				}
			}
		}
		return true;
	}

	function pickEntryForSelect(selectEl) {
		if (!selectEl || selectEl.tagName !== 'SELECT') return null;
		var selIdx = typeof selectEl.selectedIndex === 'number' ? selectEl.selectedIndex : -1;
		if (selIdx >= 0 && selectEl.options && selectEl.options[selIdx]) {
			var selOptEntries = getEntriesForElement(selectEl.options[selIdx]);
			if (selOptEntries.length > 0) return selOptEntries[0];
		}
		if (selectEl.options) {
			for (var i = 0; i < selectEl.options.length; i++) {
				var optEntries = getEntriesForElement(selectEl.options[i]);
				if (optEntries.length > 0) return optEntries[0];
			}
		}
		return pickBestEntryForElement(selectEl, null, null, true);
	}

	function normalizePointerTarget(target) {
		if (!target || target.nodeType !== 1) return target;
		var svgRoot = target.closest ? target.closest('svg') : null;
		if (svgRoot && svgRoot.parentElement) {
			var interactive = svgRoot.closest('button, a, label, summary, [role="button"], [role="link"]');
			return interactive || svgRoot.parentElement;
		}
		return target;
	}

	function getTextNodeRects(tNode) {
		var ownerDoc = tNode && tNode.ownerDocument ? tNode.ownerDocument : document;
		if (!tNode || tNode.nodeType !== 3 || !ownerDoc || typeof ownerDoc.createRange !== 'function') return [];
		try {
			var range = ownerDoc.createRange();
			range.selectNodeContents(tNode);
			var rects = range.getClientRects();
			var out = [];
			for (var i = 0; i < rects.length; i++) {
				if (rects[i].width > 0 || rects[i].height > 0) {
					out.push(rects[i]);
				}
			}
			return out;
		} catch (_e) {
			return [];
		}
	}

	function deepTarget(e) {
		if (!e) return null;
		if (typeof e.composedPath === 'function') {
			var path = e.composedPath();
			for (var i = 0; i < path.length; i++) {
				if (path[i] && path[i].nodeType === 1) {
					return path[i];
				}
			}
		}
		return e.target && e.target.nodeType === 1 ? e.target : (e.target && e.target.parentElement ? e.target.parentElement : null);
	}

	function deepElementsFromPoint(x, y) {
		if (typeof document.elementsFromPoint !== 'function') return [];
		var out = [];
		var seen = typeof Set !== 'undefined' ? new Set() : null;

		function collect(root, depth) {
			if (!root || typeof root.elementsFromPoint !== 'function' || depth > 4) return;
			var list = root.elementsFromPoint(x, y);
			for (var i = 0; i < list.length; i++) {
				var el = list[i];
				if (!el) continue;
				if (el.shadowRoot && typeof el.shadowRoot.elementsFromPoint === 'function') {
					collect(el.shadowRoot, depth + 1);
				}
				if (seen) {
					if (seen.has(el)) continue;
					seen.add(el);
				}
				out.push(el);
			}
		}

		collect(document, 0);
		return out;
	}

	function edgeDistanceToRect(rect, x, y) {
		var dx = Math.max(rect.left - x, 0, x - rect.right);
		var dy = Math.max(rect.top - y, 0, y - rect.bottom);
		return Math.hypot(dx, dy);
	}

	function entryMinEdgeDistance(entry, x, y) {
		if (entry.textNode) {
			var tRects = getTextNodeRects(entry.textNode);
			if (tRects.length > 0) {
				var minD = Infinity;
				for (var i = 0; i < tRects.length; i++) {
					var d = edgeDistanceToRect(tRects[i], x, y);
					if (d < minD) minD = d;
				}
				return minD;
			}
		}
		if (entry.el && entry.el.getBoundingClientRect) {
			return edgeDistanceToRect(entry.el.getBoundingClientRect(), x, y);
		}
		return Infinity;
	}

	function entryBoundingArea(entry) {
		if (entry.textNode && entry.el && itemsByEl) {
			var siblings = itemsByEl.get(entry.el);
			if (siblings && siblings.length > 1) {
				var tRects = getTextNodeRects(entry.textNode);
				if (tRects.length > 0) {
					var areaSum = 0;
					for (var i = 0; i < tRects.length; i++) {
						areaSum += Math.max(1, tRects[i].width) * Math.max(1, tRects[i].height);
					}
					return areaSum;
				}
			}
		}
		if (entry.el && entry.el.getBoundingClientRect) {
			var r = entry.el.getBoundingClientRect();
			return Math.max(1, r.width) * Math.max(1, r.height);
		}
		return Infinity;
	}

	function textNodeContainsPoint(tNode, x, y, pad) {
		var rects = getTextNodeRects(tNode);
		var p = typeof pad === 'number' ? pad : 2;
		for (var i = 0; i < rects.length; i++) {
			var rc = rects[i];
			if (x >= rc.left - p && x <= rc.right + p && y >= rc.top - p && y <= rc.bottom + p) {
				return true;
			}
		}
		return false;
	}

	function getEntriesForElement(el) {
		if (!el) return [];
		if (itemsByEl && itemsByEl.has(el)) {
			return itemsByEl.get(el);
		}
		var matches = [];
		for (var i = 0; i < scannedItems.length; i++) {
			if (scannedItems[i].el === el) {
				matches.push(scannedItems[i]);
			}
		}
		return matches;
	}

	function pickBestEntryForElement(el, x, y, allowFallbackAttrs) {
		var list = getEntriesForElement(el);
		if (!list.length) return null;

		var textEntries = list.filter(function (it) { return it.attr === 'text'; });
		if (textEntries.length > 0 && typeof x === 'number' && typeof y === 'number') {
			var directTextHits = [];
			for (var i = 0; i < textEntries.length; i++) {
				if (textEntries[i].textNode && textNodeContainsPoint(textEntries[i].textNode, x, y, 2)) {
					directTextHits.push(textEntries[i]);
				}
			}
			if (directTextHits.length > 0) {
				if (directTextHits.length === 1) return directTextHits[0];
				directTextHits.sort(function (a, b) {
					return entryMinEdgeDistance(a, x, y) - entryMinEdgeDistance(b, x, y);
				});
				return directTextHits[0];
			}
			if (textEntries.length === 1) {
				return textEntries[0];
			}
			var bestText = textEntries[0];
			var bestTextDist = Infinity;
			for (var j = 0; j < textEntries.length; j++) {
				var dist = entryMinEdgeDistance(textEntries[j], x, y);
				if (dist < bestTextDist) {
					bestTextDist = dist;
					bestText = textEntries[j];
				}
			}
			return bestText;
		}
		if (textEntries.length > 0) {
			return textEntries[0];
		}

		var priorityOrder = ['src', 'value', 'placeholder', 'data-placeholder', 'alt', 'title', 'aria-label', 'label'];
		for (var ta = 0; ta < TRANSLATABLE_ATTRS.length; ta++) {
			if (priorityOrder.indexOf(TRANSLATABLE_ATTRS[ta]) === -1) {
				priorityOrder.push(TRANSLATABLE_ATTRS[ta]);
			}
		}
		if (allowFallbackAttrs) {
			priorityOrder.push('href', 'bg_image');
		}
		for (var p = 0; p < priorityOrder.length; p++) {
			for (var k = 0; k < list.length; k++) {
				if (list[k].attr === priorityOrder[p]) {
					return list[k];
				}
			}
		}
		return allowFallbackAttrs ? list[0] : null;
	}

	function registerDynamicItem(target, e) {
		if (!target || target.nodeType !== 1 || target.tagName === 'TEXTAREA' || isInsideIgnored(target) || isInsideClone(target) || !isElementVisibleForPointer(target)) return null;

		// Skip broad layout/landmark wrappers so we don't accidentally register an entire header/section/form as one string.
		if (target === document.body || target === document.documentElement ||
			/^(?:HEADER|FOOTER|NAV|MAIN|ASIDE|FORM|SECTION)$/i.test(target.tagName) ||
			target.id === 'masthead' || target.id === 'colophon' ||
			target.classList.contains('elementor-section') ||
			target.classList.contains('elementor-column') ||
			target.classList.contains('elementor-widget-wrap') ||
			target.classList.contains('elementor-background-overlay') ||
			target.classList.contains('e-con')) {
			return null;
		}

		var x = e && typeof e.clientX === 'number' ? e.clientX : null;
		var y = e && typeof e.clientY === 'number' ? e.clientY : null;
		var bestEl = target;
		var allChildren = target.querySelectorAll('*');
		if (allChildren.length > 0 && x !== null && y !== null) {
			var bestChild = null;
			var bestArea = Infinity;
			var nearestChild = null;
			var nearestDist = Infinity;
			for (var c = 0; c < allChildren.length; c++) {
				var ch = allChildren[c];
				if (isInsideIgnored(ch) || !isElementVisibleForPointer(ch)) continue;
				if (!isMeaningfulText(ch.textContent)) continue;
				var r = ch.getBoundingClientRect();
				var d = edgeDistanceToRect(r, x, y);
				if (d === 0) {
					var area = Math.max(1, r.width) * Math.max(1, r.height);
					if (area <= bestArea) {
						bestArea = area;
						bestChild = ch;
					}
				} else if (d <= 12 && d < nearestDist) {
					nearestDist = d;
					nearestChild = ch;
				}
			}
			bestEl = bestChild || nearestChild || (findDirectTextNode(target) ? target : null);
			if (!bestEl) {
				return null;
			}
		}

		var attrs = [
			{ name: 'placeholder', label: 'Form · placeholder' },
			{ name: 'alt', label: 'Gambar · alt' },
			{ name: 'title', label: 'Elemen · title' },
			{ name: 'aria-label', label: 'Aksesibilitas · aria-label' }
		];
		for (var a = 0; a < attrs.length; a++) {
			var val = normalizeText(bestEl.getAttribute(attrs[a].name) || '');
			if (isMeaningfulText(val)) {
				var attrReg = detectRegion(bestEl);
				var origAttrVal = rememberOrigAttr(bestEl, attrs[a].name, val);
				var attrEntry = addItem({
					region: attrReg === 'header' || attrReg === 'footer' ? attrReg : 'media',
					typeLabel: attrs[a].label,
					attr: attrs[a].name,
					source: origAttrVal,
					current: val,
					el: bestEl,
					textNode: null
				});
				window.parent.postMessage({
					type: 'mlbs:dynamic-item-added',
					item: {
						id: attrEntry.id,
						region: attrEntry.region,
						typeLabel: attrEntry.typeLabel,
						attr: attrEntry.attr,
						source: attrEntry.source,
						current: attrEntry.current,
						domPath: attrEntry.domPath || '',
						parentPath: attrEntry.parentPath || '',
						parentSig: attrEntry.parentSig || '',
					}
				}, ORIGIN);
				return attrEntry;
			}
		}

		var directNode = null;
		if (x !== null && y !== null) {
			for (var cn = 0; cn < bestEl.childNodes.length; cn++) {
				var nd = bestEl.childNodes[cn];
				if (nd.nodeType === 3 && isMeaningfulText(nd.nodeValue) && textNodeContainsPoint(nd, x, y, 4)) {
					directNode = nd;
					break;
				}
			}
		}
		if (!directNode) {
			directNode = findDirectTextNode(bestEl);
		}
		if (!directNode && bestEl.children && bestEl.children.length > 0) {
			var canReadFlatLeaf = ['A', 'BUTTON', 'LABEL', 'OPTION'].indexOf(bestEl.tagName) !== -1 &&
				!bestEl.querySelector('div, p, li, section, article, header, footer, nav, form');
			if (!canReadFlatLeaf) {
				return null;
			}
		}

		var cleanText = directNode
			? normalizeText(directNode.nodeValue)
			: normalizeText(bestEl.textContent || '');
		if (!isMeaningfulText(cleanText) || cleanText.length > 1200) return null;

		var reg = detectRegion(bestEl);
		var tagName = bestEl.tagName.toLowerCase();
		var origDynText = directNode ? rememberOrigTextNode(directNode, cleanText) : rememberOrigAttr(bestEl, '__text__', cleanText);

		var dynEntry = addItem({
			region: reg,
			typeLabel: regionLabel(reg) + ' · <' + tagName + '>',
			attr: 'text',
			source: origDynText,
			current: cleanText,
			el: bestEl,
			textNode: directNode
		});

		window.parent.postMessage({
			type: 'mlbs:dynamic-item-added',
			item: {
				id: dynEntry.id,
				region: dynEntry.region,
				typeLabel: dynEntry.typeLabel,
				attr: dynEntry.attr,
				source: dynEntry.source,
				current: dynEntry.current,
				domPath: dynEntry.domPath || '',
				parentPath: dynEntry.parentPath || '',
				parentSig: dynEntry.parentSig || '',
			}
		}, ORIGIN);

		return dynEntry;
	}

	function matchElementOrAncestor(el, x, y, allowFallbackAttrs) {
		var cur = el;
		var depth = 0;
		while (cur && depth < 8 && !isInsideIgnored(cur) && cur !== document.body) {
			if (isElementVisibleForPointer(cur)) {
				if (cur.tagName === 'SELECT') {
					var selHit = pickEntryForSelect(cur);
					if (selHit) {
						return selHit;
					}
				}
				var hit = pickBestEntryForElement(cur, x, y, allowFallbackAttrs);
				if (hit) {
					return hit;
				}
			}
			if (cur.parentElement) {
				cur = cur.parentElement;
			} else {
				var rNode = typeof cur.getRootNode === 'function' ? cur.getRootNode() : null;
				cur = rNode && rNode.host && rNode.host.nodeType === 1 ? rNode.host : null;
			}
			depth++;
		}
		return null;
	}

	function hasVisibleChildTextEntry(containerEl) {
		if (!containerEl || !containerEl.contains) return false;
		for (var i = 0; i < scannedItems.length; i++) {
			var cand = scannedItems[i];
			if (cand && cand.attr === 'text' && cand.el && cand.el !== containerEl && containerEl.contains(cand.el) && isElementVisibleForPointer(cand.el)) {
				return true;
			}
		}
		return false;
	}

	function findItemForTarget(rawTarget, e, allowDynamic) {
		var resolvedRaw = (e ? deepTarget(e) : null) || rawTarget;
		var target = normalizePointerTarget(resolvedRaw);
		if (!target || target.nodeType !== 1 || isInsideIgnored(target)) return null;

		var hasPoint = Boolean(e && typeof e.clientX === 'number' && typeof e.clientY === 'number');
		var x = hasPoint ? e.clientX : null;
		var y = hasPoint ? e.clientY : null;
		var inShadow = Boolean(typeof target.getRootNode === 'function' && target.getRootNode() && target.getRootNode().host);

		// 1. Exact textNode under pointer — strictly verified to contain (clientX, clientY) within glyph rects
		if (hasPoint) {
			if (inShadow) {
				// document.caretRangeFromPoint does not cross ShadowRoot boundaries — match shadow text items directly.
				var shadowList = getEntriesForElement(target);
				for (var sh = 0; sh < shadowList.length; sh++) {
					if (shadowList[sh].textNode && textNodeContainsPoint(shadowList[sh].textNode, x, y, 2)) {
						return shadowList[sh];
					}
				}
			}
			var ptNode = null;
			if (!inShadow) {
				if (document.caretRangeFromPoint) {
					var rng = document.caretRangeFromPoint(x, y);
					if (rng && rng.startContainer && rng.startContainer.nodeType === 3) {
						ptNode = rng.startContainer;
					}
				} else if (document.caretPositionFromPoint) {
					var cPos = document.caretPositionFromPoint(x, y);
					if (cPos && cPos.offsetNode && cPos.offsetNode.nodeType === 3) {
						ptNode = cPos.offsetNode;
					}
				}
			}
			if (ptNode && ptNode.parentElement && !isInsideIgnored(ptNode.parentElement) && isElementVisibleForPointer(ptNode.parentElement)) {
				if (textNodeContainsPoint(ptNode, x, y, 2)) {
					for (var m = 0; m < scannedItems.length; m++) {
						if (scannedItems[m].textNode === ptNode) {
							return scannedItems[m];
						}
					}
				}
			}

			// 2a. Pierce overlays and open Shadow DOMs using deepElementsFromPoint(x, y)
			if (typeof document.elementsFromPoint === 'function') {
				var stack = deepElementsFromPoint(x, y);
				for (var s = 0; s < stack.length; s++) {
					var stackEl = stack[s];
					if (!stackEl || stackEl === document.body || stackEl === document.documentElement || isInsideIgnored(stackEl) || !isElementVisibleForPointer(stackEl)) {
						continue;
					}
					if (stackEl.tagName === 'SELECT') {
						var selectHit = pickEntryForSelect(stackEl);
						if (selectHit) {
							return selectHit;
						}
					}
					var stackHit = pickBestEntryForElement(stackEl, x, y, false);
					if (stackHit) {
						if (stackHit.attr !== 'text' && /^(?:BUTTON|A|LABEL|SUMMARY)$/i.test(stackEl.tagName) && hasVisibleChildTextEntry(stackEl)) {
							continue;
						}
						return stackHit;
					}
				}
			}
		}

		// 3. Direct match or ancestor walk (up to 8 levels) for non-layout entries
		var directOrAncestor = matchElementOrAncestor(target, x, y, false);
		if (directOrAncestor) {
			return directOrAncestor;
		}

		// 4. Match tight visible descendant under pointer (exact containment preferred, tiny 12px edge fallback — never 180px jumps)
		var scopeRoot = target.closest('.elementor-widget, a, button, li, article, label, [data-element_type]') || target;
		var candidateChildren = [];
		for (var k = 0; k < scannedItems.length; k++) {
			var cand = scannedItems[k];
			if (cand.el && cand.attr !== 'bg_image' && scopeRoot.contains(cand.el) && cand.el !== scopeRoot && isElementVisibleForPointer(cand.el)) {
				candidateChildren.push(cand);
			}
		}
		if (candidateChildren.length > 0 && hasPoint) {
			var insideBest = null;
			var insideBestArea = Infinity;
			var edgeBest = null;
			var edgeBestDist = Infinity;

			for (var bc = 0; bc < candidateChildren.length; bc++) {
				var item = candidateChildren[bc];
				var d = entryMinEdgeDistance(item, x, y);
				if (d === 0) {
					var area = entryBoundingArea(item);
					// Prefer text/src over bare href on same area
					var penalty = item.attr === 'href' ? 1 : 0;
					if (!insideBest || area < insideBestArea || (area === insideBestArea && penalty === 0)) {
						insideBestArea = area;
						insideBest = item;
					}
				} else if (d <= 12 && d < edgeBestDist) {
					edgeBestDist = d;
					edgeBest = item;
				}
			}
			if (insideBest) return insideBest;
			if (edgeBest) return edgeBest;

			// If pointer is strictly inside an atomic interactive control (e.g. clicking an <svg> icon inside <button>Icon <span>Label</span></button>), pick its closest visible text/label entry.
			var interactiveRoot = target.closest ? target.closest('button, a, label, summary, [role="button"]') : null;
			if (interactiveRoot && isElementVisibleForPointer(interactiveRoot) && edgeDistanceToRect(interactiveRoot.getBoundingClientRect(), x, y) === 0) {
				var interBest = null;
				var interBestDist = Infinity;
				for (var ib = 0; ib < candidateChildren.length; ib++) {
					var ic = candidateChildren[ib];
					if (ic.attr === 'href' || !interactiveRoot.contains(ic.el)) continue;
					var iDist = entryMinEdgeDistance(ic, x, y);
					if (iDist < interBestDist) {
						interBestDist = iDist;
						interBest = ic;
					}
				}
				if (interBest) return interBest;
			}
		} else if (candidateChildren.length > 0 && !hasPoint) {
			return candidateChildren[0];
		}

		// 2b / 3b. Fallback: standalone link URLs (icon-only links) or section background-image under pointer
		if (hasPoint && typeof document.elementsFromPoint === 'function') {
			var stackFallback = deepElementsFromPoint(x, y);
			for (var sf = 0; sf < stackFallback.length; sf++) {
				var fbEl = stackFallback[sf];
				if (!fbEl || fbEl === document.body || fbEl === document.documentElement || isInsideIgnored(fbEl) || !isElementVisibleForPointer(fbEl)) {
					continue;
				}
				var fbHit = pickBestEntryForElement(fbEl, x, y, true);
				if (fbHit) {
					return fbHit;
				}
			}
		}
		var fallbackAncestor = matchElementOrAncestor(target, x, y, true);
		if (fallbackAncestor) {
			return fallbackAncestor;
		}

		// 5. On-the-fly Dynamic Registration fallback for newly revealed widgets (click only, never hover)
		if (allowDynamic === false) {
			return null;
		}
		return registerDynamicItem(target, e);
	}

	function resolveVisualRectElement(el) {
		if (!el || el.nodeType !== 1) return el;
		if ((el.tagName === 'OPTION' || el.tagName === 'OPTGROUP') && el.closest) {
			return el.closest('select') || el;
		}
		return el;
	}

	function positionBox(box, el, textNode, frameEl) {
		var targetEl = resolveVisualRectElement(el);
		if (!targetEl || !targetEl.getBoundingClientRect) {
			box.style.display = 'none';
			return;
		}
		var r = null;
		if (textNode && itemsByEl) {
			var siblings = itemsByEl.get(targetEl);
			if (siblings && siblings.length > 1) {
				var tRects = getTextNodeRects(textNode);
				if (tRects.length > 0) {
					var minL = tRects[0].left, minT = tRects[0].top, maxR = tRects[0].right, maxB = tRects[0].bottom;
					for (var i = 1; i < tRects.length; i++) {
						if (tRects[i].left < minL) minL = tRects[i].left;
						if (tRects[i].top < minT) minT = tRects[i].top;
						if (tRects[i].right > maxR) maxR = tRects[i].right;
						if (tRects[i].bottom > maxB) maxB = tRects[i].bottom;
					}
					r = { top: minT, left: minL, width: maxR - minL, height: maxB - minT };
				}
			}
		}
		if (!r) {
			var br = targetEl.getBoundingClientRect();
			r = { top: br.top, left: br.left, width: br.width, height: br.height };
		}
		if (frameEl && frameEl.getBoundingClientRect) {
			var fr = frameEl.getBoundingClientRect();
			r.top += fr.top + (frameEl.clientTop || 0);
			r.left += fr.left + (frameEl.clientLeft || 0);
		}
		if (r.width <= 0 || r.height <= 0) {
			box.style.display = 'none';
			return;
		}
		var vw = window.innerWidth || document.documentElement.clientWidth || 1280;
		var vh = window.innerHeight || document.documentElement.clientHeight || 800;
		if (r.top + r.height <= 0 || r.top >= vh || r.left + r.width <= 0 || r.left >= vw) {
			box.style.display = 'none';
			return;
		}
		box.style.display = 'block';
		box.style.top = Math.max(0, r.top - 2) + 'px';
		box.style.left = Math.max(0, r.left - 2) + 'px';
		box.style.width = (r.width + 4) + 'px';
		box.style.height = (r.height + 4) + 'px';
		if (box === hoverBox && hoverPill) {
			hoverPill.classList.toggle('is-below', r.top < 28);
			hoverPill.classList.toggle('is-right', r.left > Math.max(220, vw - 240));
		}
	}

	function updateSelectedBox() {
		if (selectedItem && selectedItem.el) {
			positionBox(selectedBox, selectedItem.el, selectedItem.textNode || null, selectedItem.frameEl || null);
		} else {
			selectedBox.style.display = 'none';
		}
	}

	function buildBreadcrumb(el) {
		var crumbs = [];
		var cur = el && el.nodeType === 1 ? el : null;
		var hops = 0;
		while (cur && cur.nodeType === 1 && cur.tagName !== 'HTML' && hops < 12) {
			if (cur.tagName !== 'BODY') {
				var label = cur.tagName.toLowerCase();
				if (cur.classList && cur.classList.length) {
					for (var c = 0; c < cur.classList.length; c++) {
						var cls = String(cur.classList[c] || '');
						if (cls && cls.indexOf('mlbs-') !== 0 && cls.length <= 32) {
							label += '.' + cls;
							break;
						}
					}
				}
				crumbs.unshift(label);
				if (crumbs.length >= 5) {
					break;
				}
			}
			if (cur.parentElement) {
				cur = cur.parentElement;
			} else {
				var rt = typeof cur.getRootNode === 'function' ? cur.getRootNode() : null;
				cur = rt && rt.host && rt.host.nodeType === 1 ? rt.host : null;
			}
			hops++;
		}
		return crumbs;
	}

	function emitSelected(hit) {
		if (!hit) return;
		selectedItem = hit;
		updateSelectedBox();

		var anchorEl = hit.el && closestComposed(hit.el, 'a[href]');
		var anchorHref = anchorEl ? cleanPreviewUrl((anchorEl.getAttribute('href') || '').trim()) : '';
		if (anchorHref === '#' || anchorHref.indexOf('javascript:') === 0) {
			anchorHref = '';
		}
		var mergeCtx = getBlockMergeContext(hit);
		var isVis = hit.el ? isElementVisibleForPointer(resolveVisualRectElement(hit.el)) : !hit.hidden;

		window.parent.postMessage(
			{
				type: 'mlbs:element-selected',
				item: {
					id: hit.id,
					region: hit.region,
					typeLabel: hit.typeLabel,
					attr: hit.attr,
					source: hit.source,
					current: hit.current,
					domPath: hit.domPath || '',
					parentPath: hit.parentPath || '',
					parentSig: hit.parentSig || '',
					linkHref: anchorHref,
					hasInlineSiblings: Boolean(mergeCtx),
					parentBlockTag: mergeCtx ? mergeCtx.blockTag : '',
					parentBlockHtml: mergeCtx ? mergeCtx.blockHtml : '',
					parentBlockText: mergeCtx ? mergeCtx.blockText : '',
					breadcrumb: buildBreadcrumb(hit.el),
					hidden: !isVis,
					scope: hit.scope || 'light',
				},
			},
			ORIGIN
		);
	}

	function extractPseudoContent(el, pseudo) {
		var win = (el && el.ownerDocument && el.ownerDocument.defaultView) ? el.ownerDocument.defaultView : window;
		if (!win || !win.getComputedStyle) return '';
		try {
			var raw = win.getComputedStyle(el, pseudo).content || '';
			if (!raw || raw === 'none' || raw === 'normal' || raw === '""' || raw === "''") return '';
			if ((raw.charAt(0) === '"' && raw.charAt(raw.length - 1) === '"') || (raw.charAt(0) === "'" && raw.charAt(raw.length - 1) === "'")) {
				raw = raw.slice(1, -1);
			}
			var clean = normalizeText(raw);
			if (!clean || !isMeaningfulText(clean)) return '';
			if (RULES && typeof RULES.isPrivateUseOnly === 'function' && RULES.isPrivateUseOnly(clean)) return '';
			return clean;
		} catch (_e) {
			return '';
		}
	}

	function handlePrecisionClick(rawTarget, e) {
		var el = (e ? deepTarget(e) : null) || rawTarget;
		if (!el || el.nodeType !== 1) return;
		var crumbs = buildBreadcrumb(el);
		var tag = el.tagName.toLowerCase();
		var x = e && typeof e.clientX === 'number' ? e.clientX : null;
		var y = e && typeof e.clientY === 'number' ? e.clientY : null;

		var ig = RULES && typeof RULES.getIgnoreReason === 'function' ? RULES.getIgnoreReason(el, extraExcludedSelectors) : null;
		if (ig && ig.reason !== 'same-origin-iframe') {
			window.parent.postMessage({
				type: 'mlbs:element-unsupported',
				reason: ig.reason,
				rule: ig.rule || '',
				tag: tag,
				breadcrumb: crumbs,
			}, ORIGIN);
			return;
		}

		// Exact match on clicked element or exact caret text node (no Pass 4 heuristics).
		var directHit = pickBestEntryForElement(el, x, y, true);
		if (!directHit && el.tagName === 'SELECT') {
			directHit = pickEntryForSelect(el);
		}
		if (!directHit && isInsideSplitLetter(el)) {
			var curSp = el;
			while (curSp && curSp !== document.body) {
				if (splitLetterEls && splitLetterEls.has(curSp)) {
					directHit = pickBestEntryForElement(curSp, x, y, false);
					break;
				}
				curSp = curSp.parentElement;
			}
		}
		if (directHit) {
			emitSelected(directHit);
			return;
		}

		if (el.tagName === 'TEXTAREA') {
			window.parent.postMessage({
				type: 'mlbs:element-unsupported',
				reason: 'textarea-body',
				rule: 'textarea',
				tag: tag,
				breadcrumb: crumbs,
			}, ORIGIN);
			return;
		}

		var pseudoTxt = extractPseudoContent(el, '::before') || extractPseudoContent(el, '::after');
		window.parent.postMessage({
			type: 'mlbs:element-unsupported',
			reason: pseudoTxt ? 'css-pseudo' : 'no-text',
			rule: pseudoTxt ? '::before/::after' : '',
			tag: tag,
			breadcrumb: crumbs,
		}, ORIGIN);
	}

	function selectRelative(dir) {
		if (!selectedItem || !selectedItem.el) return;
		if (dir === 'parent') {
			var cur = selectedItem.el.parentElement;
			if (!cur && typeof selectedItem.el.getRootNode === 'function') {
				var rt = selectedItem.el.getRootNode();
				cur = rt && rt.host && rt.host.nodeType === 1 ? rt.host : null;
			}
			var hops = 0;
			while (cur && cur !== document.body && cur !== document.documentElement && hops < 16) {
				var hit = pickBestEntryForElement(cur, null, null, true);
				if (hit && hit.id !== selectedItem.id) {
					emitSelected(hit);
					return;
				}
				if (cur.parentElement) {
					cur = cur.parentElement;
				} else {
					var prt = typeof cur.getRootNode === 'function' ? cur.getRootNode() : null;
					cur = prt && prt.host && prt.host.nodeType === 1 ? prt.host : null;
				}
				hops++;
			}
			return;
		}
		if (dir === 'child') {
			var hostEl = selectedItem.el;
			for (var c = 0; c < scannedItems.length; c++) {
				var cand = scannedItems[c];
				if (!cand || cand.id === selectedItem.id || !cand.el || cand.region === 'meta') continue;
				if ((hostEl.contains && hostEl.contains(cand.el) && cand.el !== hostEl) ||
					(hostEl.shadowRoot && hostEl.shadowRoot.contains && hostEl.shadowRoot.contains(cand.el))) {
					emitSelected(cand);
					return;
				}
			}
			return;
		}
		if (dir === 'prev' || dir === 'next') {
			var navList = [];
			var seenPair = typeof Map !== 'undefined' ? new Map() : null;
			for (var i = 0; i < scannedItems.length; i++) {
				var it = scannedItems[i];
				if (!it || it.region === 'meta') continue;
				if (seenPair && it.el) {
					var k = it.attr + '|' + (it.textNode ? 't' : 'a');
					if (it.attr !== 'text') {
						var prevAttrs = seenPair.get(it.el);
						if (prevAttrs && prevAttrs[k]) continue;
						if (!prevAttrs) {
							prevAttrs = Object.create(null);
							seenPair.set(it.el, prevAttrs);
						}
						prevAttrs[k] = 1;
					}
				}
				navList.push(it);
			}
			var curIdx = -1;
			for (var j = 0; j < navList.length; j++) {
				if (navList[j].id === selectedItem.id) {
					curIdx = j;
					break;
				}
			}
			if (curIdx === -1) return;
			var nextIdx = dir === 'next' ? curIdx + 1 : curIdx - 1;
			if (nextIdx >= 0 && nextIdx < navList.length) {
				emitSelected(navList[nextIdx]);
			}
		}
	}

	function findItemInSameOriginIframe(fDoc, rawTarget, e) {
		if (!fDoc || !rawTarget) return null;
		var target = rawTarget.nodeType === 1 ? rawTarget : rawTarget.parentElement;
		if (!target || isInsideIgnored(target) || isInsideClone(target)) return null;
		var x = e && typeof e.clientX === 'number' ? e.clientX : null;
		var y = e && typeof e.clientY === 'number' ? e.clientY : null;
		if (x !== null && y !== null) {
			try {
				var fPtNode = null;
				if (fDoc.caretRangeFromPoint) {
					var rng = fDoc.caretRangeFromPoint(x, y);
					if (rng && rng.startContainer && rng.startContainer.nodeType === 3) {
						fPtNode = rng.startContainer;
					}
				} else if (fDoc.caretPositionFromPoint) {
					var cPos = fDoc.caretPositionFromPoint(x, y);
					if (cPos && cPos.offsetNode && cPos.offsetNode.nodeType === 3) {
						fPtNode = cPos.offsetNode;
					}
				}
				if (fPtNode && textNodeContainsPoint(fPtNode, x, y, 2)) {
					for (var m = 0; m < scannedItems.length; m++) {
						if (scannedItems[m].textNode === fPtNode) {
							return scannedItems[m];
						}
					}
				}
			} catch (_e) {
				// Ignore caret lookup failure inside iframe.
			}
		}
		var direct = pickBestEntryForElement(target, x, y, true);
		if (direct) return direct;
		return matchElementOrAncestor(target, x, y, true);
	}

	function bindSameOriginIframe(frameEl, fDoc) {
		if (!frameEl || !fDoc || isFrameExcluded(frameEl)) return;
		if (!boundIframes || !boundIframes.has(frameEl)) {
			if (boundIframes) boundIframes.add(frameEl);
			frameEl.addEventListener('load', function () {
				var d2 = RULES && typeof RULES.sameOriginFrameDoc === 'function' ? RULES.sameOriginFrameDoc(frameEl) : null;
				if (d2 && d2.body && !isFrameExcluded(frameEl)) {
					bindSameOriginIframe(frameEl, d2);
					scheduleRescan(120);
				}
			});
		}
		if (boundIframeDocs && boundIframeDocs.has(fDoc)) return;
		if (boundIframeDocs) boundIframeDocs.add(fDoc);

		var fHoverRaf = 0;
		var fLastHoverEvt = null;
		fDoc.addEventListener('mousemove', function (e) {
			if (!inspectMode) {
				hoverBox.style.display = 'none';
				return;
			}
			fLastHoverEvt = e;
			if (fHoverRaf) return;
			fHoverRaf = window.requestAnimationFrame(function () {
				fHoverRaf = 0;
				var ev = fLastHoverEvt;
				fLastHoverEvt = null;
				if (!ev || !inspectMode) return;
				var hit = findItemInSameOriginIframe(fDoc, ev.target, ev);
				if (!hit || !hit.el) {
					hoverBox.style.display = 'none';
					return;
				}
				hoverEl = hit.el;
				var previewTxt = normalizeText(hit.current || hit.source || '');
				if (previewTxt.length > 28) previewTxt = previewTxt.slice(0, 27) + '…';
				hoverPill.textContent = previewTxt ? ('Edit · "' + previewTxt + '"') : ('Edit · ' + hit.typeLabel);
				positionBox(hoverBox, hit.el, hit.textNode || null, frameEl);
			});
		}, true);

		fDoc.addEventListener('click', function (e) {
			if (!inspectMode) return;
			if (e.altKey) {
				e.preventDefault();
				e.stopPropagation();
				handlePrecisionClick(e.target, e);
				return;
			}
			var hit = findItemInSameOriginIframe(fDoc, e.target, e);
			if (!hit) return;
			e.preventDefault();
			e.stopPropagation();
			emitSelected(hit);
		}, true);

		fDoc.addEventListener('keydown', function (e) {
			if ((e.metaKey || e.ctrlKey) && String(e.key || '').toLowerCase() === 's') {
				e.preventDefault();
				window.parent.postMessage({ type: 'mlbs:shortcut-save' }, ORIGIN);
			}
		});

		if (fDoc.defaultView) {
			fDoc.defaultView.addEventListener('scroll', updateSelectedBox, true);
		}

		if (window.MutationObserver && fDoc.body) {
			var fObs = new MutationObserver(function () {
				if (!isApplyingPatch) {
					scheduleRescan(320);
				}
			});
			fObs.observe(fDoc.body, { childList: true, subtree: true });
		}
	}

	var isRunningCompatToggle = false;

	function runCompatToggle(key) {
		var found = null;
		for (var i = 0; i < COMPAT_TOGGLES.length; i++) {
			if (COMPAT_TOGGLES[i] && COMPAT_TOGGLES[i].key === key) {
				found = COMPAT_TOGGLES[i];
				break;
			}
		}
		if (!found || !found.open) {
			window.parent.postMessage({ type: 'mlbs:compat-toggle-result', key: key, ok: false, visible: false, reason: 'not-configured' }, ORIGIN);
			return;
		}
		var trigger = null;
		try {
			var candidates = document.querySelectorAll(found.open);
			for (var cIdx = 0; cIdx < candidates.length; cIdx++) {
				if (isElementVisibleForPointer(candidates[cIdx])) {
					trigger = candidates[cIdx];
					break;
				}
			}
			if (!trigger && candidates.length > 0) {
				trigger = candidates[0];
			}
		} catch (_e) {
			trigger = null;
		}
		if (!trigger) {
			window.parent.postMessage({ type: 'mlbs:compat-toggle-result', key: key, ok: false, visible: false, reason: 'trigger-not-found' }, ORIGIN);
			return;
		}
		isRunningCompatToggle = true;
		try {
			trigger.click();
		} catch (_e) {
			isRunningCompatToggle = false;
			window.parent.postMessage({ type: 'mlbs:compat-toggle-result', key: key, ok: false, visible: false, reason: 'click-failed' }, ORIGIN);
			return;
		} finally {
			isRunningCompatToggle = false;
		}
		window.setTimeout(function () {
			scanDocument(true);
			var containerVis = false;
			if (found.container) {
				try {
					var cList = document.querySelectorAll(found.container);
					for (var mIdx = 0; mIdx < cList.length; mIdx++) {
						if (isElementVisibleForPointer(cList[mIdx])) {
							containerVis = true;
							break;
						}
					}
				} catch (_e) {
					containerVis = false;
				}
			}
			window.parent.postMessage({
				type: 'mlbs:compat-toggle-result',
				key: key,
				ok: true,
				visible: containerVis,
				reason: containerVis ? 'opened' : 'clicked',
			}, ORIGIN);
		}, 400);
	}

	function runCoverageScan(includePseudo) {
		var MAX_PER_BUCKET = 100;
		var excluded = [];
		var inaccessible = [];
		var pseudoList = [];
		var dynamicItems = [];
		var missed = [];

		var scannedTextNodes = typeof WeakSet !== 'undefined' ? new WeakSet() : null;
		var hiddenCount = 0;
		var shadowCount = 0;
		var iframeCount = 0;
		var textDetectedCount = 0;

		for (var i = 0; i < scannedItems.length; i++) {
			var it = scannedItems[i];
			if (it.hidden) hiddenCount++;
			if (it.scope === 'shadow') shadowCount++;
			if (it.scope === 'iframe') iframeCount++;
			if (it.attr === 'text' && it.region !== 'meta') textDetectedCount++;
			if (scannedTextNodes && it.textNode) {
				scannedTextNodes.add(it.textNode);
			}
			if (it.attr === 'text' && it.region !== 'meta' && dynamicItems.length < MAX_PER_BUCKET && RULES && typeof RULES.hasDynamicDigits === 'function' && RULES.hasDynamicDigits(it.source)) {
				dynamicItems.push({
					id: it.id,
					source: String(it.source || '').slice(0, 120),
					typeLabel: it.typeLabel || '',
				});
			}
		}

		var visibleTextNodesTotal = 0;
		var accountedDetected = 0;
		var accountedExcluded = 0;
		var silentMissCount = 0;
		var hardIgnoreSel = (RULES && RULES.HARD_IGNORE) || 'script, style, noscript, template, canvas, #wpadminbar, .mlbs-switcher, .mlbs-le-hover-box, .mlbs-le-selected-box';

		function auditContainer(container, scope) {
			if (!container) return;
			var oDoc = container.ownerDocument || document;
			var tw = oDoc.createTreeWalker(container, NodeFilter.SHOW_TEXT, null);
			var tn;
			while ((tn = tw.nextNode())) {
				var p = tn.parentElement;
				if (!p || !isMeaningfulText(tn.nodeValue)) continue;
				if (closestComposed(p, hardIgnoreSel) || isInsideClone(p)) continue;
				var rectTarget = resolveVisualRectElement(p);
				if (!isElementVisibleForPointer(rectTarget)) continue;

				visibleTextNodesTotal++;
				var isAccounted = (scannedTextNodes && scannedTextNodes.has(tn)) ||
					isInsideSplitLetter(p) ||
					(p.tagName === 'OPTION' && getEntriesForElement(p).length > 0);
				if (isAccounted) {
					accountedDetected++;
					continue;
				}

				if (p.tagName === 'TEXTAREA') {
					accountedExcluded++;
					if (excluded.length < MAX_PER_BUCKET) {
						excluded.push({
							reason: 'textarea-body',
							rule: 'textarea',
							tag: 'textarea',
							sample: normalizeText(tn.nodeValue).slice(0, 120),
						});
					}
					continue;
				}

				var ig = RULES && typeof RULES.getIgnoreReason === 'function' ? RULES.getIgnoreReason(p, extraExcludedSelectors) : null;
				if (ig) {
					accountedExcluded++;
					if (excluded.length < MAX_PER_BUCKET) {
						excluded.push({
							reason: ig.reason,
							rule: ig.rule || '',
							tag: p.tagName.toLowerCase(),
							sample: normalizeText(tn.nodeValue).slice(0, 120),
						});
					}
					continue;
				}

				silentMissCount++;
				if (missed.length < MAX_PER_BUCKET) {
					missed.push({
						tag: p.tagName.toLowerCase(),
						sample: normalizeText(tn.nodeValue).slice(0, 120),
						breadcrumb: buildBreadcrumb(p),
					});
				}
			}

			var allEls = typeof container.querySelectorAll === 'function' ? container.querySelectorAll('*') : [];
			var pseudoChecked = 0;
			for (var eIdx = 0; eIdx < allEls.length; eIdx++) {
				var el = allEls[eIdx];
				if (!el || el.nodeType !== 1) continue;

				if (el.tagName === 'IFRAME' && scope !== 'iframe') {
					if (isFrameExcluded(el)) {
						continue;
					}
					var fDoc = RULES && typeof RULES.sameOriginFrameDoc === 'function' ? RULES.sameOriginFrameDoc(el) : null;
					if (fDoc && fDoc.body) {
						auditContainer(fDoc.body, 'iframe');
					} else if (inaccessible.length < MAX_PER_BUCKET) {
						var rawSrc = String(el.getAttribute('src') || '').trim();
						var detail = rawSrc ? rawSrc.slice(0, 100) : 'iframe';
						try {
							if (rawSrc && /^https?:/i.test(rawSrc)) {
								var parsedU = new URL(rawSrc);
								detail = parsedU.origin + parsedU.pathname;
							}
						} catch (_e) {
							// Keep raw prefix.
						}
						inaccessible.push({
							reason: 'cross-origin-iframe',
							tag: 'iframe',
							detail: detail,
						});
					}
					continue;
				}

				if (el.tagName === 'CANVAS' && inaccessible.length < MAX_PER_BUCKET) {
					var cr = el.getBoundingClientRect ? el.getBoundingClientRect() : { width: 0, height: 0 };
					if (cr.width >= 50 && cr.height >= 20 && isElementVisibleForPointer(el)) {
						inaccessible.push({
							reason: 'canvas',
							tag: 'canvas',
							detail: Math.round(cr.width) + 'x' + Math.round(cr.height),
						});
					}
					continue;
				}

				if (el.shadowRoot) {
					auditContainer(el.shadowRoot, 'shadow');
				}

				if (includePseudo && pseudoChecked < 3000 && pseudoList.length < MAX_PER_BUCKET && !closestComposed(el, hardIgnoreSel)) {
					if (isElementVisibleForPointer(el)) {
						pseudoChecked++;
						var beforeTxt = extractPseudoContent(el, '::before');
						if (beforeTxt && pseudoList.length < MAX_PER_BUCKET) {
							pseudoList.push({
								pseudo: '::before',
								tag: el.tagName.toLowerCase(),
								sample: beforeTxt.slice(0, 120),
							});
						}
						var afterTxt = extractPseudoContent(el, '::after');
						if (afterTxt && pseudoList.length < MAX_PER_BUCKET) {
							pseudoList.push({
								pseudo: '::after',
								tag: el.tagName.toLowerCase(),
								sample: afterTxt.slice(0, 120),
							});
						}
					}
				}
			}
		}

		if (document.body) {
			auditContainer(document.body, 'light');
		}

		window.parent.postMessage({
			type: 'mlbs:coverage-result',
			includePseudo: Boolean(includePseudo),
			summary: {
				detectedCount: scannedItems.length,
				textDetectedCount: textDetectedCount,
				hiddenCount: hiddenCount,
				shadowCount: shadowCount,
				iframeCount: iframeCount,
				excludedCount: excluded.length,
				inaccessibleCount: inaccessible.length,
				pseudoCount: pseudoList.length,
				dynamicCount: dynamicItems.length,
				visibleTextNodesTotal: visibleTextNodesTotal,
				accountedDetected: accountedDetected,
				accountedExcluded: accountedExcluded,
				silentMissCount: silentMissCount,
			},
			excluded: excluded,
			inaccessible: inaccessible,
			pseudo: pseudoList,
			dynamic: dynamicItems,
			missed: missed,
		}, ORIGIN);
	}

	var hoverRafId = 0;
	var lastHoverEvent = null;

	document.addEventListener(
		'mousemove',
		function (e) {
			if (!inspectMode) {
				hoverBox.style.display = 'none';
				return;
			}
			lastHoverEvent = e;
			if (hoverRafId) {
				return;
			}
			hoverRafId = window.requestAnimationFrame(function () {
				hoverRafId = 0;
				var ev = lastHoverEvent;
				lastHoverEvent = null;
				if (!ev || !inspectMode) {
					hoverBox.style.display = 'none';
					return;
				}
				var hit = findItemForTarget(ev.target, ev, false);
				if (!hit || !hit.el) {
					hoverEl = null;
					hoverBox.style.display = 'none';
					return;
				}
				hoverEl = hit.el;
				var previewTxt = normalizeText(hit.current || hit.source || '');
				if (previewTxt.length > 28) {
					previewTxt = previewTxt.slice(0, 27) + '…';
				}
				hoverPill.textContent = previewTxt ? ('Edit · "' + previewTxt + '"') : ('Edit · ' + hit.typeLabel);
				positionBox(hoverBox, hit.el, hit.textNode || null, hit.frameEl || null);
			});
		},
		true
	);

	document.addEventListener(
		'mousedown',
		function (e) {
			if (!inspectMode || isRunningCompatToggle) return;
			var tEl = deepTarget(e);
			if (tEl && (tEl.tagName === 'SELECT' || (tEl.closest && tEl.closest('select')))) {
				e.preventDefault();
			}
		},
		true
	);

	document.addEventListener('keydown', function (e) {
		if ((e.metaKey || e.ctrlKey) && String(e.key || '').toLowerCase() === 's') {
			e.preventDefault();
			window.parent.postMessage({ type: 'mlbs:shortcut-save' }, ORIGIN);
		}
	});

	function getBlockMergeContext(hit) {
		if (!hit || hit.attr !== 'text') return null;
		var startEl = hit.textNode && hit.textNode.parentElement ? hit.textNode.parentElement : hit.el;
		if (!startEl || !startEl.closest) return null;
		var blockEl = startEl.closest('p, li, h1, h2, h3, h4, h5, h6, blockquote');
		if (!blockEl || isInsideIgnored(blockEl)) return null;
		if (blockEl.tagName === 'LI' && blockEl.querySelector('ul, ol, li, div, p, section, article, table, form')) {
			return null;
		}
		if (blockEl.querySelector('iframe, embed, object, video, audio, form, input, select, textarea, table')) {
			return null;
		}
		var hasInline = Boolean(blockEl.querySelector('a, strong, b, em, i, span, u, s, mark, small, sub, sup'));
		if (!hasInline) return null;
		var blockHtml = String(blockEl.innerHTML || '').replace(/\s+/g, ' ').trim();
		if (!blockHtml || blockHtml.length > 1500 || blockHtml.indexOf('<') === -1) return null;
		return {
			blockTag: blockEl.tagName.toLowerCase(),
			blockHtml: cleanPreviewUrlInHtml(blockHtml),
			blockText: String(blockEl.textContent || '').replace(/\s+/g, ' ').trim(),
		};
	}

	function cleanPreviewUrlInHtml(htmlStr) {
		return String(htmlStr || '').replace(/([?&]|&amp;)(?:mlbs_live_preview|mlbs_live_editor)=1(&amp;|&|(?=['"\s>]))/gi, function (_m, sep, tail) {
			if (sep === '?') {
				return (tail === '&' || tail === '&amp;') ? '?' : '';
			}
			return (tail === '&' || tail === '&amp;') ? sep : '';
		});
	}

	document.addEventListener(
		'click',
		function (e) {
			if (isRunningCompatToggle) {
				return;
			}
			if (!inspectMode) {
				var link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
				if (link && link.origin === ORIGIN && !link.href.includes('wp-admin')) {
					var rawLinkHref = (link.getAttribute('href') || '').trim();
					var curNoHash = window.location.href.split('#')[0];
					var linkNoHash = String(link.href || '').split('#')[0];
					if (rawLinkHref.charAt(0) === '#' || (link.hash && linkNoHash === curNoHash)) {
						return;
					}
					var nextUrl = new URL(link.href);
					nextUrl.searchParams.set('mlbs_live_preview', '1');
					link.href = nextUrl.toString();
				}
				return;
			}

			if (e.altKey) {
				e.preventDefault();
				e.stopPropagation();
				handlePrecisionClick(e.target, e);
				return;
			}

			var hit = findItemForTarget(e.target, e, true);
			if (!hit) return;

			e.preventDefault();
			e.stopPropagation();
			emitSelected(hit);
		},
		true
	);

	window.addEventListener('scroll', function () {
		updateSelectedBox();
		scheduleRescan(450);
	}, true);
	window.addEventListener('resize', updateSelectedBox);

	// Listen for commands from parent Live Editor sidebar
	window.addEventListener('message', function (e) {
		if (e.origin !== ORIGIN || !e.data || typeof e.data !== 'object') {
			return;
		}
		var msg = e.data;

		if (msg.type === 'mlbs:set-mode') {
			var wasBrowse = !inspectMode;
			inspectMode = msg.mode !== 'browse';
			document.documentElement.classList.toggle('mlbs-le-inspect-on', inspectMode);
			if (!inspectMode) {
				hoverBox.style.display = 'none';
				selectedBox.style.display = 'none';
			} else {
				if (wasBrowse) {
					scanDocument(true);
				}
				updateSelectedBox();
			}
		} else if (msg.type === 'mlbs:highlight-item') {
			var it = itemById[msg.id];
			if (it && it.region === 'meta') {
				selectedItem = it;
				selectedBox.style.display = 'none';
				window.parent.postMessage({ type: 'mlbs:highlight-result', id: msg.id, visible: true, isMeta: true }, ORIGIN);
			} else if (it && it.el) {
				selectedItem = it;
				var scrollEl = resolveVisualRectElement(it.el);
				var isVis = Boolean(scrollEl && isElementVisibleForPointer(scrollEl));
				if (isVis && !msg.noScroll && typeof scrollEl.scrollIntoView === 'function') {
					scrollEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
				window.setTimeout(updateSelectedBox, msg.noScroll ? 20 : 260);
				window.parent.postMessage({ type: 'mlbs:highlight-result', id: msg.id, visible: isVis }, ORIGIN);
			} else {
				window.parent.postMessage({ type: 'mlbs:highlight-result', id: msg.id || '', visible: false }, ORIGIN);
			}
		} else if (msg.type === 'mlbs:clear-selection') {
			selectedItem = null;
			selectedBox.style.display = 'none';
		} else if (msg.type === 'mlbs:select-relative' && msg.dir) {
			selectRelative(String(msg.dir));
		} else if (msg.type === 'mlbs:coverage-scan') {
			runCoverageScan(Boolean(msg.includePseudo));
		} else if (msg.type === 'mlbs:compat-toggle' && msg.key) {
			runCompatToggle(String(msg.key));
		} else if (msg.type === 'mlbs:restore-block-html') {
			var bItem = itemById[msg.id];
			if (bItem) {
				var bStart = bItem.textNode && bItem.textNode.parentElement ? bItem.textNode.parentElement : bItem.el;
				var bEl = bStart && bStart.closest ? bStart.closest('p, li, h1, h2, h3, h4, h5, h6, blockquote') : null;
				if (bEl && bEl.dataset && bEl.dataset.mlbsOrigHtml) {
					applyDomPatch(bItem, bEl.dataset.mlbsOrigHtml, true, bEl.dataset.mlbsOrigHtml, false);
					window.setTimeout(function () { scanDocument(true); }, 60);
				}
			}
		} else if (msg.type === 'mlbs:patch-item') {
			var target = itemById[msg.id];
			var newVal = String(msg.value == null ? '' : msg.value);
			var isHtmlPatch = Boolean(msg.isHtml);
			var fallbackSrc = msg.fallbackSource != null ? String(msg.fallbackSource) : '';
			var commitRendered = Boolean(msg.commitRendered);
			var targetAttr = target ? target.attr : (msg.attr || 'text');
			if (target) {
				applyDomPatch(target, newVal, isHtmlPatch, fallbackSrc, commitRendered);
				updateSelectedBox();
			}
			if (msg.matchSource && !isHtmlPatch) {
				scannedItems.forEach(function (s) {
					if (s.id !== msg.id && s.attr === targetAttr && (s.source === msg.matchSource || s.current === msg.matchSource)) {
						applyDomPatch(s, newVal, false, fallbackSrc, commitRendered);
					}
				});
			}
		} else if (msg.type === 'mlbs:patch-link' && msg.origHref) {
			var nextHref = sanitizePreviewUrl(String(msg.value || '').trim(), false) || sanitizePreviewUrl(String(msg.origHref), false);
			if (!nextHref) return;
			isApplyingPatch = true;
			if (patchClearTimer) clearTimeout(patchClearTimer);
			try {
				document.querySelectorAll('a[href]').forEach(function (aEl) {
					if (isInsideIgnored(aEl)) return;
					var curH = cleanPreviewUrl((aEl.getAttribute('href') || '').trim());
					if (curH === msg.origHref || (msg.prevVal && curH === msg.prevVal) || aEl.dataset.mlbsOrigHref === msg.origHref) {
						if (!aEl.dataset.mlbsOrigHref) {
							aEl.dataset.mlbsOrigHref = String(msg.origHref);
						}
						rememberOrigAttr(aEl, 'href', String(msg.origHref));
						aEl.setAttribute('href', nextHref);
					}
				});
			} finally {
				patchClearTimer = window.setTimeout(function () {
					isApplyingPatch = false;
					patchClearTimer = null;
				}, 50);
			}
		} else if (msg.type === 'mlbs:rescan') {
			scanDocument(true);
		}
	});

	function sanitizePreviewUrl(rawUrl, imageOnly) {
		var trimmed = String(rawUrl == null ? '' : rawUrl).trim();
		if (!trimmed || /[\x00-\x1f\x7f]/.test(trimmed)) {
			return '';
		}
		if (imageOnly && /["'`<>\\]/.test(trimmed)) {
			return '';
		}
		var probe = trimmed.replace(/[\x00-\x20\x7f]+/g, '').toLowerCase();
		if (/^(?:javascript|vbscript|data|file|filesystem|blob):/i.test(probe)) {
			return '';
		}
		if (imageOnly && /^(?:mailto|tel):/i.test(probe)) {
			return '';
		}
		var schemeMatch = probe.match(/^([a-z][a-z0-9+.-]*):/i);
		if (schemeMatch) {
			var allowed = imageOnly ? ['http', 'https'] : ['http', 'https', 'mailto', 'tel'];
			if (allowed.indexOf(schemeMatch[1].toLowerCase()) === -1) {
				return '';
			}
		}
		return trimmed;
	}

	var SAFE_INLINE_TAGS = {
		A: 1,
		STRONG: 1,
		B: 1,
		EM: 1,
		I: 1,
		SPAN: 1,
		U: 1,
		S: 1,
		MARK: 1,
		SMALL: 1,
		SUB: 1,
		SUP: 1,
		CODE: 1,
		BR: 1,
		ABBR: 1,
	};
	var SAFE_TEXT_ATTRS = {
		alt: 1,
		title: 1,
		placeholder: 1,
		'data-placeholder': 1,
		'aria-label': 1,
		label: 1,
		content: 1,
	};
	for (var sta = 0; sta < TRANSLATABLE_ATTRS.length; sta++) {
		SAFE_TEXT_ATTRS[TRANSLATABLE_ATTRS[sta]] = 1;
	}

	function buildSafePreviewFragment(rawHtml) {
		var frag = document.createDocumentFragment();
		var str = String(rawHtml == null ? '' : rawHtml);
		if (!str) {
			return frag;
		}
		if ((str.indexOf('<') === -1 && str.indexOf('&') === -1) || typeof DOMParser !== 'function') {
			frag.appendChild(document.createTextNode(str.replace(/<[^>]*>/g, '')));
			return frag;
		}
		var doc = new DOMParser().parseFromString('<div>' + str + '</div>', 'text/html');
		var wrapper = doc.body && doc.body.firstElementChild;
		if (!wrapper) {
			return frag;
		}

		function appendSanitizedChildren(srcParent, dstParent) {
			Array.prototype.slice.call(srcParent.childNodes || []).forEach(function (node) {
				if (node.nodeType === 3) {
					dstParent.appendChild(document.createTextNode(node.nodeValue || ''));
					return;
				}
				if (node.nodeType !== 1) {
					return;
				}
				var upper = String(node.tagName || '').toUpperCase();
				if (SKIP_TAGS[upper] && upper !== 'CODE') {
					return;
				}
				if (!SAFE_INLINE_TAGS[upper]) {
					appendSanitizedChildren(node, dstParent);
					return;
				}
				var cleanEl = document.createElement(upper.toLowerCase());
				if (upper === 'A') {
					var safeHref = sanitizePreviewUrl(node.getAttribute('href'), false);
					if (safeHref) {
						cleanEl.setAttribute('href', safeHref);
					}
					var targetAttr = node.getAttribute('target');
					if (targetAttr === '_blank') {
						cleanEl.setAttribute('target', '_blank');
						cleanEl.setAttribute('rel', 'noopener noreferrer');
					}
				}
				var titleAttr = node.getAttribute('title');
				if (titleAttr) {
					cleanEl.setAttribute('title', titleAttr);
				}
				if (upper !== 'BR') {
					appendSanitizedChildren(node, cleanEl);
				}
				dstParent.appendChild(cleanEl);
			});
		}

		appendSanitizedChildren(wrapper, frag);
		return frag;
	}

	function setCommittedOrig(item, committedVal) {
		var cleanVal = normalizeText(committedVal || '');
		if (!cleanVal) return;
		item.source = cleanVal;
		item.current = cleanVal;
		if (item.attr === 'document_title') {
			origDocTitle = cleanVal;
		} else if (item.attr === 'text' && item.textNode && origSourceByNode) {
			origSourceByNode.set(item.textNode, cleanVal);
		} else if (item.el && origAttrByEl) {
			var map = origAttrByEl.get(item.el);
			if (!map) {
				map = Object.create(null);
				origAttrByEl.set(item.el, map);
			}
			var key = item.isSplitText ? '__split__' : (item.attr === 'text' ? '__text__' : item.attr);
			map[key] = cleanVal;
		}
	}

	function applyDomPatch(item, val, isHtml, fallbackSource, commitRendered) {
		if (!item) return;
		isApplyingPatch = true;
		if (patchClearTimer) {
			clearTimeout(patchClearTimer);
			patchClearTimer = null;
		}
		var rawStr = String(val == null ? '' : val);
		var trimmed = rawStr.trim();
		var fb = String(fallbackSource || '').trim() || String(item.source || '').trim();
		var effectiveVal = trimmed !== '' ? rawStr : fb;
		try {
			if (isHtml) {
				var startEl = item.textNode && item.textNode.parentElement ? item.textNode.parentElement : item.el;
				var blockEl = startEl && startEl.closest ? startEl.closest('p, li, h1, h2, h3, h4, h5, h6, blockquote') : null;
				if (blockEl) {
					if (!blockEl.dataset.mlbsOrigHtml) {
						blockEl.dataset.mlbsOrigHtml = blockEl.innerHTML;
					}
					var rawPatch = trimmed !== '' ? rawStr : (String(fallbackSource || '').trim() || blockEl.dataset.mlbsOrigHtml);
					var safeFrag = buildSafePreviewFragment(rawPatch);
					if (typeof blockEl.replaceChildren === 'function') {
						blockEl.replaceChildren(safeFrag);
					} else {
						while (blockEl.firstChild) {
							blockEl.removeChild(blockEl.firstChild);
						}
						blockEl.appendChild(safeFrag);
					}
					if (commitRendered) {
						blockEl.dataset.mlbsOrigHtml = blockEl.innerHTML;
					}
					return;
				}
			}
			if (item.attr === 'document_title') {
				if (!origDocTitle && item.source) {
					origDocTitle = normalizeText(item.source);
				}
				var nextTitle = effectiveVal || origDocTitle || document.title;
				document.title = nextTitle;
				item.current = nextTitle;
				if (commitRendered) {
					setCommittedOrig(item, nextTitle);
				}
			} else if (item.attr === 'bg_image' && item.el) {
				if (!item.el.dataset.mlbsOrigBg) {
					item.el.dataset.mlbsOrigBg = item.source || '';
				}
				rememberOrigAttr(item.el, 'bg_image', item.source || item.el.dataset.mlbsOrigBg);
				var targetBg = sanitizePreviewUrl(trimmed, true) || sanitizePreviewUrl(fb, true) || sanitizePreviewUrl(item.el.dataset.mlbsOrigBg, true);
				if (targetBg) {
					item.el.style.backgroundImage = 'url("' + targetBg.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '")';
					item.current = targetBg;
					if (commitRendered) {
						setCommittedOrig(item, targetBg);
					}
				}
			} else if (item.attr === 'src' && item.el) {
				if (!item.el.dataset.mlbsOrigSrc) {
					var rawAttrSrc = String(item.el.getAttribute('src') || '').trim();
					var cleanOrigSrc = (rawAttrSrc && rawAttrSrc.indexOf('data:image/svg+xml') !== 0) ? rawAttrSrc : String(item.source || '').trim();
					item.el.dataset.mlbsOrigSrc = cleanOrigSrc;
				}
				rememberOrigAttr(item.el, 'src', item.source || item.el.dataset.mlbsOrigSrc);
				var targetSrc = sanitizePreviewUrl(trimmed, true) || sanitizePreviewUrl(fb, true) || sanitizePreviewUrl(item.el.dataset.mlbsOrigSrc, true);
				if (targetSrc) {
					item.el.setAttribute('src', targetSrc);
					item.el.removeAttribute('srcset');
					item.el.removeAttribute('sizes');
					if (item.el.hasAttribute('data-orig-src')) item.el.setAttribute('data-orig-src', targetSrc);
					if (item.el.hasAttribute('data-litespeed-src')) item.el.setAttribute('data-litespeed-src', targetSrc);
					if (item.el.hasAttribute('data-src')) item.el.setAttribute('data-src', targetSrc);
					if (item.el.hasAttribute('data-lazy-src')) item.el.setAttribute('data-lazy-src', targetSrc);
					item.current = targetSrc;
					if (commitRendered) {
						setCommittedOrig(item, targetSrc);
					}
				}
			} else if (item.attr === 'href' && item.el) {
				if (!item.el.dataset.mlbsOrigHref) {
					item.el.dataset.mlbsOrigHref = cleanPreviewUrl(item.el.getAttribute('href') || '') || item.source || '';
				}
				rememberOrigAttr(item.el, 'href', item.source || item.el.dataset.mlbsOrigHref);
				var targetHref = sanitizePreviewUrl(trimmed, false) || sanitizePreviewUrl(fb, false) || sanitizePreviewUrl(item.el.dataset.mlbsOrigHref, false);
				if (targetHref) {
					item.el.setAttribute('href', targetHref);
					item.current = targetHref;
					if (commitRendered) {
						setCommittedOrig(item, targetHref);
					}
				}
			} else if (item.attr === 'text' && item.textNode) {
				var origNodeText = rememberOrigTextNode(item.textNode, normalizeText(item.source || item.textNode.nodeValue));
				var finalNodeVal = effectiveVal || origNodeText;
				var raw = item.textNode.nodeValue || '';
				var lead = (raw.match(/^\s*/) || [''])[0];
				var trail = (raw.match(/\s*$/) || [''])[0];
				item.textNode.nodeValue = lead + finalNodeVal + trail;
				item.current = normalizeText(finalNodeVal);
				if (commitRendered) {
					setCommittedOrig(item, finalNodeVal);
				}
			} else if (item.attr === 'text' && item.el) {
				var textSlot = item.isSplitText ? '__split__' : '__text__';
				var origElText = rememberOrigAttr(item.el, textSlot, normalizeText(item.source || item.el.textContent));
				var finalElVal = effectiveVal || origElText;
				item.el.textContent = finalElVal;
				item.current = normalizeText(finalElVal);
				if (commitRendered) {
					setCommittedOrig(item, finalElVal);
				}
			} else if (item.el && item.attr) {
				var origAttrVal = rememberOrigAttr(item.el, item.attr, normalizeText(item.source || ''));
				var finalAttrVal = effectiveVal || origAttrVal;
				if (item.attr === 'value' && 'value' in item.el) {
					item.el.value = finalAttrVal;
				} else if (SAFE_TEXT_ATTRS[item.attr]) {
					item.el.setAttribute(item.attr, finalAttrVal);
				}
				item.current = normalizeText(finalAttrVal);
				if (commitRendered) {
					setCommittedOrig(item, finalAttrVal);
				}
			}
		} finally {
			patchClearTimer = window.setTimeout(function () {
				isApplyingPatch = false;
				patchClearTimer = null;
			}, 50);
		}
	}

	document.documentElement.classList.add('mlbs-le-inspect-on');

	// Scan immediately once DOM is ready AND again after full window load (so slow assets or Elementor init never block scanning)
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			window.setTimeout(function () { scanDocument(true); }, 80);
		});
	} else {
		window.setTimeout(function () { scanDocument(true); }, 80);
	}
	if (document.readyState !== 'complete') {
		window.addEventListener('load', function () {
			window.setTimeout(function () { scanDocument(false); }, 180);
		});
	}

	var rescanDebounce = null;
	function scheduleRescan(delay) {
		if (rescanDebounce) clearTimeout(rescanDebounce);
		rescanDebounce = window.setTimeout(function () {
			scanDocument(false);
		}, delay || 320);
	}

	if (window.MutationObserver && document.body) {
		var observer = new MutationObserver(function (mutations) {
			if (isApplyingPatch) {
				return;
			}
			var shouldRescan = false;
			for (var i = 0; i < mutations.length; i++) {
				var m = mutations[i];
				if (m.target === hoverBox || m.target === selectedBox || m.target === hoverPill || hoverBox.contains(m.target) || selectedBox.contains(m.target)) {
					continue;
				}
				if (m.type === 'childList' && (m.addedNodes.length > 0 || m.removedNodes.length > 0)) {
					var isOverlay = false;
					for (var a = 0; a < m.addedNodes.length; a++) {
						if (m.addedNodes[a] === hoverBox || m.addedNodes[a] === selectedBox) {
							isOverlay = true;
							break;
						}
					}
					if (!isOverlay) {
						shouldRescan = true;
						break;
					}
				} else if (m.type === 'attributes' && m.target && m.target !== document.documentElement) {
					var attrName = m.attributeName;
					if (attrName === 'hidden' || attrName === 'aria-hidden' || attrName === 'open' || attrName === 'aria-expanded' || attrName === 'data-state' || attrName === 'inert' || (attrName === 'style' && !m.target.closest('.elementor-sticky--active')) || (attrName === 'class' && !m.target.classList.contains('elementor-sticky--active'))) {
						shouldRescan = true;
						break;
					}
				}
			}
			if (shouldRescan) {
				scheduleRescan(320);
			}
		});
		observer.observe(document.body, {
			childList: true,
			subtree: true,
			attributes: true,
			attributeFilter: ['class', 'style', 'hidden', 'aria-hidden', 'open', 'aria-expanded', 'data-state', 'inert'],
		});
	}
})();
