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
		TEXTAREA: 1,
		IFRAME: 1,
		TEMPLATE: 1,
	};

	var inspectMode = true;
	var scannedItems = []; // [{ id, region, typeLabel, attr, source, current, el, textNode }]
	var itemById = {};
	var selectedItem = null;
	var hoverEl = null;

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

	function isInsideIgnored(el) {
		if (!el || el.nodeType !== 1) return false;
		if (SKIP_TAGS[el.tagName]) return true;
		if (el.closest('#wpadminbar, .mlbs-switcher, .mlbs-le-hover-box, .mlbs-le-selected-box')) {
			return true;
		}
		return false;
	}

	function isElementVisible(el) {
		if (!el || el.nodeType !== 1) return false;
		var st = window.getComputedStyle(el);
		if (!st || st.display === 'none' || st.visibility === 'hidden' || st.opacity === '0') {
			return false;
		}
		var rect = el.getBoundingClientRect();
		return rect.width > 0 || rect.height > 0;
	}

	function isMeaningfulText(str) {
		var s = String(str || '').replace(/\s+/g, ' ').trim();
		if (s.length < 2) return false;
		// Skip pure numbers, currency punctuation, or symbol-only strings
		if (/^[\d\s.,:;!?@#$%^&*()_+=\-\/\\|<>~`'"•·–—]+$/.test(s)) return false;
		return true;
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
		if (el.closest('.elementor-widget, [data-element_type]')) {
			return 'content';
		}
		return 'content';
	}

	function regionLabel(region) {
		if (region === 'meta') return 'Meta & SEO';
		if (region === 'header') return 'Header & Navigasi';
		if (region === 'footer') return 'Footer';
		if (region === 'sidebar') return 'Sidebar & Widget';
		if (region === 'media') return 'Gambar & Form';
		return 'Konten & Halaman';
	}

	function scanDocument() {
		ensureOverlays();
		scannedItems = [];
		itemById = {};
		var seq = 1;

		function addItem(entry) {
			var id = 'dom_' + seq++;
			entry.id = id;
			scannedItems.push(entry);
			itemById[id] = entry;
		}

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
			{ sel: 'meta[property="og:title"]', label: 'Meta · og:title' },
			{ sel: 'meta[property="og:description"]', label: 'Meta · og:description' },
			{ sel: 'meta[name="twitter:title"]', label: 'Meta · twitter:title' },
			{ sel: 'meta[name="twitter:description"]', label: 'Meta · twitter:description' },
		];
		metaSelectors.forEach(function (ms) {
			var m = document.querySelector(ms.sel);
			if (m) {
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
				}
			}
		});

		if (!document.body) {
			postScan();
			return;
		}

		// 2. Scan ALL visible text nodes across <header>, <nav>, <main>, <aside>, <footer>
		var walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
			acceptNode: function (node) {
				var p = node.parentElement;
				if (!p || isInsideIgnored(p)) return NodeFilter.FILTER_REJECT;
				if (!isMeaningfulText(node.nodeValue)) return NodeFilter.FILTER_REJECT;
				if (!isElementVisible(p)) return NodeFilter.FILTER_REJECT;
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

		// 3. Scan ALL images (alt/title), form placeholders, submit/button values, and aria-labels
		document.body.querySelectorAll('img, input, textarea, button, a[aria-label], a[title]').forEach(function (el) {
			if (isInsideIgnored(el) || !isElementVisible(el)) return;
			var tag = el.tagName.toLowerCase();
			var reg = detectRegion(el);

			if (tag === 'img') {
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
				return;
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
		});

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

	function findItemForTarget(target) {
		if (!target || target.nodeType !== 1 || isInsideIgnored(target)) return null;

		// 1. Direct match on element (image, input, link, heading, etc.)
		for (var i = 0; i < scannedItems.length; i++) {
			if (scannedItems[i].el === target) {
				return scannedItems[i];
			}
		}

		// 2. Walk up ancestors (up to 4 levels) for nested spans/strongs
		var cur = target.parentElement;
		var depth = 0;
		while (cur && depth < 4 && !isInsideIgnored(cur)) {
			for (var j = 0; j < scannedItems.length; j++) {
				if (scannedItems[j].el === cur) {
					return scannedItems[j];
				}
			}
			cur = cur.parentElement;
			depth += 1;
		}

		// 3. Check first scanned child inside a button/link wrapper
		for (var k = 0; k < scannedItems.length; k++) {
			if (scannedItems[k].el && target.contains(scannedItems[k].el)) {
				return scannedItems[k];
			}
		}

		return null;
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
			var hit = findItemForTarget(e.target);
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

	document.addEventListener(
		'click',
		function (e) {
			if (!inspectMode) {
				// In browse mode, keep ?mlbs_live_preview=1 on internal same-origin links!
				var link = e.target.closest('a[href]');
				if (link && link.origin === ORIGIN && !link.href.includes('wp-admin')) {
					var nextUrl = new URL(link.href);
					nextUrl.searchParams.set('mlbs_live_preview', '1');
					link.href = nextUrl.toString();
				}
				return;
			}

			var hit = findItemForTarget(e.target);
			if (!hit) return;

			e.preventDefault();
			e.stopPropagation();

			selectedItem = hit;
			updateSelectedBox();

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
					},
				},
				ORIGIN
			);
		},
		true
	);

	window.addEventListener('scroll', updateSelectedBox, true);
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
			if (target) {
				target.current = newVal;
				applyDomPatch(target, newVal);
				updateSelectedBox();
			}
			// Also live-patch any other scanned node sharing the exact same source if requested
			if (msg.matchSource) {
				scannedItems.forEach(function (s) {
					if (s.id !== msg.id && s.source === msg.matchSource) {
						s.current = newVal;
						applyDomPatch(s, newVal);
					}
				});
			}
		} else if (msg.type === 'mlbs:rescan') {
			scanDocument();
		}
	});

	function applyDomPatch(item, val) {
		if (!item) return;
		if (item.attr === 'document_title') {
			document.title = val;
		} else if (item.attr === 'text' && item.textNode) {
			var raw = item.textNode.nodeValue || '';
			var lead = (raw.match(/^\s*/) || [''])[0];
			var trail = (raw.match(/\s*$/) || [''])[0];
			item.textNode.nodeValue = lead + val + trail;
		} else if (item.el && item.attr) {
			if (item.attr === 'value' && 'value' in item.el) {
				item.el.value = val;
			} else {
				item.el.setAttribute(item.attr, val);
			}
		}
	}

	document.documentElement.classList.add('mlbs-le-inspect-on');

	if (document.readyState === 'complete') {
		window.setTimeout(scanDocument, 120);
	} else {
		window.addEventListener('load', function () {
			window.setTimeout(scanDocument, 160);
		});
	}
})();
