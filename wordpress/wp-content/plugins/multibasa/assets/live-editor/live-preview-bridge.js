(function () {
	'use strict';

	if (window.parent === window) {
		return;
	}

	var ORIGIN = window.location.origin;
	var SKIP_TAGS = {
		SCRIPT: 1,
		STYLE: 1,
		NOSCRIPT: 1,
		CODE: 1,
		PRE: 1,
		SVG: 1,
		IFRAME: 1,
		TEMPLATE: 1,
	};

	var inspectMode = true;
	var scannedItems = []; // [{ id, region, typeLabel, attr, source, current, el, textNode }]
	var itemById = {};
	var itemByEl = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
	var seq = 1;
	var lastScanFingerprint = '';
	var selectedItem = null;
	var hoverEl = null;

	function addItem(entry) {
		var id = 'dom_' + seq++;
		entry.id = id;
		scannedItems.push(entry);
		itemById[id] = entry;
		if (itemByEl && entry.el && !itemByEl.has(entry.el)) {
			itemByEl.set(entry.el, entry);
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

	var extraExcludedSelectors = (window.mlbsPreviewBridgeConfig && Array.isArray(window.mlbsPreviewBridgeConfig.excludedSelectors))
		? window.mlbsPreviewBridgeConfig.excludedSelectors
		: [];

	function isInsideIgnored(el) {
		if (!el || el.nodeType !== 1) return false;
		if (SKIP_TAGS[el.tagName]) return true;
		if (el.closest('#wpadminbar, .mlbs-switcher, .mlbs-le-hover-box, .mlbs-le-selected-box, .notranslate, [data-no-translation], [translate="no"]')) {
			return true;
		}
		for (var i = 0; i < extraExcludedSelectors.length; i++) {
			var sel = String(extraExcludedSelectors[i] || '').trim();
			if (!sel) continue;
			try {
				if (el.closest(sel)) return true;
			} catch (_e) {
				// Ignore invalid custom CSS selector safely.
			}
		}
		return false;
	}

	function isMeaningfulText(str) {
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

	function detectRegion(el) {
		if (!el || el.nodeType !== 1) return 'content';
		if (el.closest('header, [role="banner"], .site-header, .ast-above-header-bar, .ast-primary-header-bar, .elementor-location-header, nav, .main-navigation')) {
			return 'header';
		}
		if (el.closest('footer, [role="contentinfo"], .site-footer, .ast-footer-overlay, .elementor-location-footer')) {
			return 'footer';
		}
		if (el.closest('aside, [role="complementary"], .widget-area, .sidebar, .widget')) {
			return 'sidebar';
		}
		return 'content';
	}

	function regionLabel(region) {
		if (region === 'meta') return 'Meta Tag';
		if (region === 'header') return 'Header & Navigasi';
		if (region === 'footer') return 'Footer';
		if (region === 'sidebar') return 'Sidebar & Widget';
		if (region === 'media') return 'Gambar & Form';
		return 'Konten & Halaman';
	}

	function scanRootContainer(container) {
		if (!container) return;

		var walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, {
			acceptNode: function (node) {
				var p = node.parentElement;
				if (!p || isInsideIgnored(p)) return NodeFilter.FILTER_REJECT;
				if (!isMeaningfulText(node.nodeValue)) return NodeFilter.FILTER_REJECT;
				return NodeFilter.FILTER_ACCEPT;
			},
		});

		var tNode;
		while ((tNode = walker.nextNode())) {
			var parentEl = tNode.parentElement;
			var cleanText = tNode.nodeValue.replace(/\s+/g, ' ').trim();
			var reg = detectRegion(parentEl);
			var tagName = parentEl.tagName.toLowerCase();
			addItem({
				region: reg,
				typeLabel: regionLabel(reg) + ' · <' + tagName + '>',
				attr: 'text',
				source: cleanText,
				current: cleanText,
				el: parentEl,
				textNode: tNode,
			});
		}

		// Scan images, form placeholders, buttons/inputs, select options, aria-labels/titles, and open Shadow DOMs
		container.querySelectorAll('*').forEach(function (el) {
			if (isInsideIgnored(el)) return;

			if (el.shadowRoot) {
				scanRootContainer(el.shadowRoot);
			}

			var tag = el.tagName.toLowerCase();
			var reg = detectRegion(el);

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
					addItem({
						region: 'media',
						typeLabel: 'Gambar · src',
						attr: 'src',
						source: imgSrc,
						current: imgSrc,
						el: el,
						textNode: null,
					});
				}
				var altVal = (el.getAttribute('alt') || '').trim();
				var titleVal = (el.getAttribute('title') || '').trim();
				if (isMeaningfulText(altVal)) {
					addItem({
						region: 'media',
						typeLabel: 'Gambar · alt',
						attr: 'alt',
						source: altVal,
						current: altVal,
						el: el,
						textNode: null,
					});
				}
				if (isMeaningfulText(titleVal)) {
					addItem({
						region: 'media',
						typeLabel: 'Gambar · title',
						attr: 'title',
						source: titleVal,
						current: titleVal,
						el: el,
						textNode: null,
					});
				}
				return;
			}

			if (tag === 'option') {
				var optText = (el.textContent || '').trim();
				if (isMeaningfulText(optText)) {
					addItem({
						region: 'media',
						typeLabel: 'Dropdown · option',
						attr: 'text',
						source: optText,
						current: optText,
						el: el,
						textNode: null,
					});
				}
				return;
			}

			if (tag === 'optgroup') {
				var ogLabel = (el.getAttribute('label') || '').trim();
				if (isMeaningfulText(ogLabel)) {
					addItem({
						region: 'media',
						typeLabel: 'Dropdown · optgroup',
						attr: 'label',
						source: ogLabel,
						current: ogLabel,
						el: el,
						textNode: null,
					});
				}
			}

			var dataPh = (el.getAttribute('data-placeholder') || '').trim();
			if (isMeaningfulText(dataPh)) {
				addItem({
					region: 'media',
					typeLabel: 'Form · data-placeholder',
					attr: 'data-placeholder',
					source: dataPh,
					current: dataPh,
					el: el,
					textNode: null,
				});
			}

			if (tag === 'input' || tag === 'textarea') {
				var ph = (el.getAttribute('placeholder') || '').trim();
				if (isMeaningfulText(ph)) {
					addItem({
						region: 'media',
						typeLabel: 'Form · placeholder',
						attr: 'placeholder',
						source: ph,
						current: ph,
						el: el,
						textNode: null,
					});
				}
				if (tag === 'input' && ['submit', 'button', 'reset'].indexOf((el.type || '').toLowerCase()) !== -1) {
					var val = (el.value || '').trim();
					if (isMeaningfulText(val)) {
						addItem({
							region: reg === 'header' || reg === 'footer' ? reg : 'media',
							typeLabel: 'Tombol · value',
							attr: 'value',
							source: val,
							current: val,
							el: el,
							textNode: null,
						});
					}
				}
			}

			if (tag === 'a') {
				var rawHref = cleanPreviewUrl((el.getAttribute('href') || '').trim());
				if (rawHref && rawHref !== '#' && rawHref.indexOf('javascript:') !== 0) {
					addItem({
						region: reg === 'header' || reg === 'footer' ? reg : 'content',
						typeLabel: regionLabel(reg) + ' · Link URL',
						attr: 'href',
						source: rawHref,
						current: rawHref,
						el: el,
						textNode: null,
					});
				}
			}

			var aria = (el.getAttribute('aria-label') || '').trim();
			if (isMeaningfulText(aria) && (el.textContent || '').trim() !== aria) {
				addItem({
					region: reg === 'header' || reg === 'footer' ? reg : 'media',
					typeLabel: 'Aksesibilitas · aria-label',
					attr: 'aria-label',
					source: aria,
					current: aria,
					el: el,
					textNode: null,
				});
			}

			if (tag !== 'img') {
				var inlineBg = el.style && el.style.backgroundImage ? String(el.style.backgroundImage).trim() : '';
				if (inlineBg && inlineBg !== 'none') {
					var bgMatch = inlineBg.match(/url\(\s*['"]?([^'")]+)['"]?\s*\)/i);
					if (bgMatch && bgMatch[1]) {
						var bgUrl = String(bgMatch[1]).trim();
						if (bgUrl && bgUrl.indexOf('data:image/svg+xml') !== 0) {
							addItem({
								region: 'media',
								typeLabel: 'Gambar · background',
								attr: 'bg_image',
								source: bgUrl,
								current: bgUrl,
								el: el,
								textNode: null,
							});
						}
					}
				}
				var titleAttr = (el.getAttribute('title') || '').trim();
				if (isMeaningfulText(titleAttr) && (el.textContent || '').trim() !== titleAttr) {
					addItem({
						region: reg === 'header' || reg === 'footer' ? reg : 'media',
						typeLabel: 'Elemen · title',
						attr: 'title',
						source: titleAttr,
						current: titleAttr,
						el: el,
						textNode: null,
					});
				}
			}
		});
	}

	function scanDocument(forcePost) {
		ensureOverlays();
		var prevSelectedEl = selectedItem ? selectedItem.el : null;
		var prevSelectedTextNode = selectedItem ? selectedItem.textNode : null;
		var prevSelectedAttr = selectedItem ? selectedItem.attr : '';

		scannedItems = [];
		itemById = {};
		itemByEl = typeof WeakMap !== 'undefined' ? new WeakMap() : null;
		seq = 1;

		// 1. Scan <head> Meta & Document Title
		if (isMeaningfulText(document.title)) {
			addItem({
				region: 'meta',
				typeLabel: 'Meta · <title>',
				attr: 'document_title',
				source: document.title.trim(),
				current: document.title.trim(),
				el: document.querySelector('title'),
				textNode: null,
			});
		}

		var metaSelectors = [
			{ sel: 'meta[name="description"]', label: 'Meta · description' },
			{ sel: 'meta[name="keywords"]', label: 'Meta · keywords' },
			{ sel: 'meta[property="og:title"]', label: 'Meta · og:title' },
			{ sel: 'meta[property="og:description"]', label: 'Meta · og:description' },
			{ sel: 'meta[property="og:site_name"]', label: 'Meta · og:site_name' },
			{ sel: 'meta[name="twitter:title"], meta[property="twitter:title"]', label: 'Meta · twitter:title' },
			{ sel: 'meta[name="twitter:description"], meta[property="twitter:description"]', label: 'Meta · twitter:description' },
		];
		metaSelectors.forEach(function (ms) {
			var list = document.querySelectorAll(ms.sel);
			for (var i = 0; i < list.length; i++) {
				var m = list[i];
				var c = (m.getAttribute('content') || '').trim();
				if (isMeaningfulText(c)) {
					addItem({
						region: 'meta',
						typeLabel: ms.label,
						attr: 'content',
						source: c,
						current: c,
						el: m,
						textNode: null,
					});
					break;
				}
			}
		});

		if (document.body) {
			scanRootContainer(document.body);
		}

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

		var firstSrc = scannedItems.length ? scannedItems[0].source : '';
		var lastSrc = scannedItems.length ? scannedItems[scannedItems.length - 1].source : '';
		var fp = scannedItems.length + '|' + firstSrc + '|' + lastSrc;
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
			};
		});

		window.parent.postMessage(
			{
				type: 'mlbs:scan-result',
				pageContext: window.mlbsLivePreviewContext || null,
				url: window.location.href,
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

	function registerDynamicItem(target) {
		if (!target || target.nodeType !== 1 || isInsideIgnored(target)) return null;

		// Skip broad layout wrappers so we don't accidentally register an entire section as one string
		if (target === document.body || target === document.documentElement ||
			target.classList.contains('elementor-section') ||
			target.classList.contains('elementor-background-overlay') ||
			target.classList.contains('e-con')) {
			return null;
		}

		var attrs = [
			{ name: 'placeholder', label: 'Form · placeholder' },
			{ name: 'alt', label: 'Gambar · alt' },
			{ name: 'title', label: 'Elemen · title' },
			{ name: 'aria-label', label: 'Aksesibilitas · aria-label' }
		];
		for (var a = 0; a < attrs.length; a++) {
			var val = (target.getAttribute(attrs[a].name) || '').trim();
			if (isMeaningfulText(val)) {
				var attrReg = detectRegion(target);
				var attrEntry = addItem({
					region: attrReg === 'header' || attrReg === 'footer' ? attrReg : 'media',
					typeLabel: attrs[a].label,
					attr: attrs[a].name,
					source: val,
					current: val,
					el: target,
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
						current: attrEntry.current
					}
				}, ORIGIN);
				return attrEntry;
			}
		}

		var rawText = (target.textContent || '').replace(/\s+/g, ' ').trim();
		if (!isMeaningfulText(rawText) || rawText.length > 1200) return null;

		var bestEl = target;
		var allChildren = target.querySelectorAll('*');
		for (var c = allChildren.length - 1; c >= 0; c--) {
			var ch = allChildren[c];
			if (!isInsideIgnored(ch) && isMeaningfulText(ch.textContent) && ch.textContent.trim().length <= rawText.length) {
				bestEl = ch;
				break;
			}
		}

		var cleanText = (bestEl.textContent || '').replace(/\s+/g, ' ').trim();
		if (!isMeaningfulText(cleanText)) {
			cleanText = rawText;
			bestEl = target;
		}

		var reg = detectRegion(bestEl);
		var tagName = bestEl.tagName.toLowerCase();
		var textNode = findDirectTextNode(bestEl);

		var dynEntry = addItem({
			region: reg,
			typeLabel: regionLabel(reg) + ' · <' + tagName + '>',
			attr: 'text',
			source: cleanText,
			current: cleanText,
			el: bestEl,
			textNode: textNode
		});

		window.parent.postMessage({
			type: 'mlbs:dynamic-item-added',
			item: {
				id: dynEntry.id,
				region: dynEntry.region,
				typeLabel: dynEntry.typeLabel,
				attr: dynEntry.attr,
				source: dynEntry.source,
				current: dynEntry.current
			}
		}, ORIGIN);

		return dynEntry;
	}

	function matchElementOrAncestor(el) {
		var cur = el;
		var depth = 0;
		while (cur && depth < 8 && !isInsideIgnored(cur) && cur !== document.body) {
			if (itemByEl && itemByEl.has(cur)) {
				return itemByEl.get(cur);
			}
			for (var i = 0; i < scannedItems.length; i++) {
				if (scannedItems[i].el === cur) {
					return scannedItems[i];
				}
			}
			cur = cur.parentElement;
			depth++;
		}
		return null;
	}

	function findItemForTarget(target, e) {
		if (!target || target.nodeType !== 1 || isInsideIgnored(target)) return null;

		// 1. Exact textNode under pointer
		if (e && typeof e.clientX === 'number') {
			var ptNode = null;
			if (document.caretRangeFromPoint) {
				var rng = document.caretRangeFromPoint(e.clientX, e.clientY);
				if (rng && rng.startContainer && rng.startContainer.nodeType === 3) {
					ptNode = rng.startContainer;
				}
			} else if (document.caretPositionFromPoint) {
				var cPos = document.caretPositionFromPoint(e.clientX, e.clientY);
				if (cPos && cPos.offsetNode && cPos.offsetNode.nodeType === 3) {
					ptNode = cPos.offsetNode;
				}
			}
			if (ptNode) {
				for (var m = 0; m < scannedItems.length; m++) {
					if (scannedItems[m].textNode === ptNode) {
						return scannedItems[m];
					}
				}
			}

			// 2. Pierce through Elementor overlays (.elementor-background-overlay, motion layers, transparent wrappers)
			//    using document.elementsFromPoint(x, y) to inspect the full Z-stack under the pointer.
			if (typeof document.elementsFromPoint === 'function') {
				var stack = document.elementsFromPoint(e.clientX, e.clientY);
				for (var s = 0; s < stack.length; s++) {
					var stackEl = stack[s];
					if (!stackEl || stackEl === document.body || stackEl === document.documentElement || isInsideIgnored(stackEl)) {
						continue;
					}
					if (itemByEl && itemByEl.has(stackEl)) {
						return itemByEl.get(stackEl);
					}
				}
			}
		}

		// 3. Direct match or ancestor walk (up to 8 levels)
		var directOrAncestor = matchElementOrAncestor(target);
		if (directOrAncestor) {
			return directOrAncestor;
		}

		// 4. Match candidate descendants inside a hovered widget/card (e.g., button padding or Elementor widget box)
		var scopeRoot = target.closest('.elementor-widget, a, button, li, article, [data-element_type]') || target;
		var candidateChildren = [];
		for (var k = 0; k < scannedItems.length; k++) {
			if (scannedItems[k].el && scopeRoot.contains(scannedItems[k].el) && scannedItems[k].el !== scopeRoot) {
				candidateChildren.push(scannedItems[k]);
			}
		}
		if (candidateChildren.length > 0) {
			if (e && typeof e.clientX === 'number') {
				var bestChild = null;
				var bestDist = Infinity;
				for (var bc = 0; bc < candidateChildren.length; bc++) {
					var r = candidateChildren[bc].el.getBoundingClientRect();
					if (r.width === 0 && r.height === 0) continue;
					// Prefer element whose bounding box directly contains the pointer
					if (e.clientX >= r.left - 8 && e.clientX <= r.right + 8 && e.clientY >= r.top - 8 && e.clientY <= r.bottom + 8) {
						return candidateChildren[bc];
					}
					var cx = r.left + r.width / 2;
					var cy = r.top + r.height / 2;
					var dist = Math.hypot(cx - e.clientX, cy - e.clientY);
					if (dist < bestDist) {
						bestDist = dist;
						bestChild = candidateChildren[bc];
					}
				}
				if (bestChild && bestDist <= 180) return bestChild;
			} else {
				return candidateChildren[0];
			}
		}

		// 5. On-the-fly Dynamic Registration fallback for newly revealed widgets
		return registerDynamicItem(target);
	}

	function positionBox(box, el) {
		if (!el || !el.getBoundingClientRect) {
			box.style.display = 'none';
			return;
		}
		var r = el.getBoundingClientRect();
		if (r.width === 0 && r.height === 0) {
			box.style.display = 'none';
			return;
		}
		box.style.display = 'block';
		box.style.top = Math.max(0, r.top - 2) + 'px';
		box.style.left = Math.max(0, r.left - 2) + 'px';
		box.style.width = (r.width + 4) + 'px';
		box.style.height = (r.height + 4) + 'px';
	}

	function updateSelectedBox() {
		if (selectedItem && selectedItem.el) {
			positionBox(selectedBox, selectedItem.el);
		} else {
			selectedBox.style.display = 'none';
		}
	}

	document.addEventListener(
		'mousemove',
		function (e) {
			if (!inspectMode) {
				hoverBox.style.display = 'none';
				return;
			}
			var hit = findItemForTarget(e.target, e);
			if (!hit || !hit.el) {
				hoverEl = null;
				hoverBox.style.display = 'none';
				return;
			}
			hoverEl = hit.el;
			hoverPill.textContent = 'Edit · ' + hit.typeLabel;
			positionBox(hoverBox, hit.el);
		},
		true
	);

	function getBlockMergeContext(hit) {
		if (!hit || hit.attr !== 'text') return null;
		var startEl = hit.textNode && hit.textNode.parentElement ? hit.textNode.parentElement : hit.el;
		if (!startEl || !startEl.closest) return null;
		var blockEl = startEl.closest('p, li, h1, h2, h3, h4, h5, h6, blockquote');
		if (!blockEl || isInsideIgnored(blockEl)) return null;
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
		return String(htmlStr || '').replace(/([?&])(?:mlbs_live_preview|mlbs_live_editor)=1(&|(?=['"\s>]))/gi, function (_m, sep, tail) {
			return sep === '?' && tail === '&' ? '?' : (tail === '&' ? sep : '');
		});
	}

	document.addEventListener(
		'click',
		function (e) {
			if (!inspectMode) {
				var link = e.target.closest('a[href]');
				if (link && link.origin === ORIGIN && !link.href.includes('wp-admin')) {
					var nextUrl = new URL(link.href);
					nextUrl.searchParams.set('mlbs_live_preview', '1');
					link.href = nextUrl.toString();
				}
				return;
			}

			var hit = findItemForTarget(e.target, e);
			if (!hit) return;

			e.preventDefault();
			e.stopPropagation();

			selectedItem = hit;
			updateSelectedBox();

			var anchorEl = hit.el && hit.el.closest ? hit.el.closest('a[href]') : null;
			var anchorHref = anchorEl ? cleanPreviewUrl((anchorEl.getAttribute('href') || '').trim()) : '';
			if (anchorHref === '#' || anchorHref.indexOf('javascript:') === 0) {
				anchorHref = '';
			}
			var mergeCtx = getBlockMergeContext(hit);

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
						linkHref: anchorHref,
						hasInlineSiblings: Boolean(mergeCtx),
						parentBlockTag: mergeCtx ? mergeCtx.blockTag : '',
						parentBlockHtml: mergeCtx ? mergeCtx.blockHtml : '',
						parentBlockText: mergeCtx ? mergeCtx.blockText : '',
					},
				},
				ORIGIN
			);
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
			inspectMode = msg.mode !== 'browse';
			document.documentElement.classList.toggle('mlbs-le-inspect-on', inspectMode);
			if (!inspectMode) {
				hoverBox.style.display = 'none';
				selectedBox.style.display = 'none';
			} else {
				updateSelectedBox();
			}
		} else if (msg.type === 'mlbs:highlight-item') {
			var it = itemById[msg.id];
			if (it && it.el) {
				selectedItem = it;
				if (typeof it.el.scrollIntoView === 'function') {
					it.el.scrollIntoView({ behavior: 'smooth', block: 'center' });
				}
				window.setTimeout(updateSelectedBox, 260);
			}
		} else if (msg.type === 'mlbs:patch-item') {
			var target = itemById[msg.id];
			var newVal = String(msg.value == null ? '' : msg.value);
			var isHtmlPatch = Boolean(msg.isHtml);
			if (target) {
				target.current = newVal;
				applyDomPatch(target, newVal, isHtmlPatch);
				updateSelectedBox();
			}
			if (msg.matchSource && !isHtmlPatch) {
				scannedItems.forEach(function (s) {
					if (s.id !== msg.id && s.source === msg.matchSource) {
						s.current = newVal;
						applyDomPatch(s, newVal, false);
					}
				});
			}
		} else if (msg.type === 'mlbs:patch-link' && msg.origHref) {
			var nextHref = sanitizePreviewUrl(String(msg.value || '').trim(), false) || sanitizePreviewUrl(String(msg.origHref), false);
			if (!nextHref) return;
			document.querySelectorAll('a[href]').forEach(function (aEl) {
				if (isInsideIgnored(aEl)) return;
				var curH = (aEl.getAttribute('href') || '').trim();
				if (curH === msg.origHref || curH === msg.prevVal) {
					aEl.setAttribute('href', nextHref);
				}
			});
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

	function buildSafePreviewFragment(rawHtml) {
		var frag = document.createDocumentFragment();
		var str = String(rawHtml == null ? '' : rawHtml);
		if (!str) {
			return frag;
		}
		if (str.indexOf('<') === -1 || typeof DOMParser !== 'function') {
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

	function applyDomPatch(item, val, isHtml) {
		if (!item) return;
		if (isHtml) {
			var startEl = item.textNode && item.textNode.parentElement ? item.textNode.parentElement : item.el;
			var blockEl = startEl && startEl.closest ? startEl.closest('p, li, h1, h2, h3, h4, h5, h6, blockquote') : null;
			if (blockEl) {
				if (!blockEl.dataset.mlbsOrigHtml) {
					blockEl.dataset.mlbsOrigHtml = blockEl.innerHTML;
				}
				var rawPatch = String(val || '').trim() ? val : blockEl.dataset.mlbsOrigHtml;
				var safeFrag = buildSafePreviewFragment(rawPatch);
				if (typeof blockEl.replaceChildren === 'function') {
					blockEl.replaceChildren(safeFrag);
				} else {
					while (blockEl.firstChild) {
						blockEl.removeChild(blockEl.firstChild);
					}
					blockEl.appendChild(safeFrag);
				}
				return;
			}
		}
		if (item.attr === 'document_title') {
			document.title = val;
		} else if (item.attr === 'bg_image' && item.el) {
			if (!item.el.dataset.mlbsOrigBg) {
				item.el.dataset.mlbsOrigBg = item.source || '';
			}
			var targetBg = sanitizePreviewUrl(String(val || '').trim(), true) || sanitizePreviewUrl(item.el.dataset.mlbsOrigBg, true);
			if (targetBg) {
				item.el.style.backgroundImage = 'url("' + targetBg.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '")';
			}
		} else if (item.attr === 'src' && item.el) {
			if (!item.el.dataset.mlbsOrigSrc) {
				item.el.dataset.mlbsOrigSrc = item.el.getAttribute('src') || item.source || '';
			}
			var targetSrc = sanitizePreviewUrl(String(val || '').trim(), true) || sanitizePreviewUrl(item.el.dataset.mlbsOrigSrc, true);
			if (targetSrc) {
				item.el.setAttribute('src', targetSrc);
				item.el.removeAttribute('srcset');
				item.el.removeAttribute('sizes');
				if (item.el.hasAttribute('data-src')) item.el.setAttribute('data-src', targetSrc);
				if (item.el.hasAttribute('data-lazy-src')) item.el.setAttribute('data-lazy-src', targetSrc);
			}
		} else if (item.attr === 'href' && item.el) {
			if (!item.el.dataset.mlbsOrigHref) {
				item.el.dataset.mlbsOrigHref = item.el.getAttribute('href') || item.source || '';
			}
			var targetHref = sanitizePreviewUrl(String(val || '').trim(), false) || sanitizePreviewUrl(item.el.dataset.mlbsOrigHref, false);
			if (targetHref) {
				item.el.setAttribute('href', targetHref);
			}
		} else if (item.attr === 'text' && item.textNode) {
			var raw = item.textNode.nodeValue || '';
			var lead = (raw.match(/^\s*/) || [''])[0];
			var trail = (raw.match(/\s*$/) || [''])[0];
			item.textNode.nodeValue = lead + val + trail;
		} else if (item.attr === 'text' && item.el) {
			item.el.textContent = val;
		} else if (item.el && item.attr) {
			if (item.attr === 'value' && 'value' in item.el) {
				item.el.value = val;
			} else if (SAFE_TEXT_ATTRS[item.attr]) {
				item.el.setAttribute(item.attr, val);
			}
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
			var shouldRescan = false;
			for (var i = 0; i < mutations.length; i++) {
				var m = mutations[i];
				if (m.target === hoverBox || m.target === selectedBox || m.target === hoverPill) {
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
					if (attrName === 'hidden' || attrName === 'aria-hidden' || (attrName === 'style' && !m.target.closest('.elementor-sticky--active')) || (attrName === 'class' && !m.target.classList.contains('elementor-sticky--active'))) {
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
			attributeFilter: ['class', 'style', 'hidden', 'aria-hidden'],
		});
	}
})();
