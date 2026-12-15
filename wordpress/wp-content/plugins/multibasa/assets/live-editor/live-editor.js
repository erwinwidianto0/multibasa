(function () {
	'use strict';

	var cfg = window.mlbsLiveEditorConfig || null;
	var root = document.getElementById('mlbs-le-app');
	if (!cfg || !root) {
		return;
	}

	var ORIGIN = window.location.origin;
	var uiLang = cfg.uiLang === 'en' ? 'en' : 'id';
	function t(idText, enText) {
		return uiLang === 'en' ? enText : idText;
	}

	function esc(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	var ICONS = {
		desktop: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="3" rx="2"/><line x1="8" x2="16" y1="21" y2="21"/><line x1="12" x2="12" y1="17" y2="21"/></svg>',
		tablet: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="16" height="20" x="4" y="2" rx="2"/><line x1="12" x2="12.01" y1="18" y2="18"/></svg>',
		mobile: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="20" x="5" y="2" rx="2"/><line x1="12" x2="12.01" y1="18" y2="18"/></svg>',
		reload: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>',
		sparkles: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/><path d="M5 3v4"/><path d="M19 17v4"/></svg>',
		inspect: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 7.07 16.97 2.51-7.39 7.39-2.51L3 3z"/><path d="m13 13 6 6"/></svg>',
		browse: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>',
		search: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>',
		check: '<svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>',
		clock: '<svg xmlns="http://www.w3.org/2000/svg" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
		exit: '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/></svg>',
		auto: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="m22 22-5-10-5 10"/><path d="M14 18h6"/></svg>',
		close: '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>'
	};

	var entityDecoderEl = null;
	function decodeHtmlEntities(str) {
		var s = String(str == null ? '' : str);
		if (!s || s.indexOf('&') === -1) return s;
		if (!entityDecoderEl && typeof document !== 'undefined') {
			entityDecoderEl = document.createElement('textarea');
		}
		if (!entityDecoderEl) return s;
		entityDecoderEl.innerHTML = s;
		return entityDecoderEl.value;
	}

	function normalizeTextStr(str) {
		return String(str == null ? '' : str)
			.replace(/[\s\u00a0\u200b-\u200d\ufeff]+/g, ' ')
			.trim();
	}

	function stripHtmlErrorText(rawMsg, status) {
		var s = decodeHtmlEntities(String(rawMsg == null ? '' : rawMsg).replace(/<[^>]*>/g, ' '))
			.replace(/\s+/g, ' ')
			.trim();
		return s || (status ? ('HTTP ' + status) : '');
	}

	function resolveFromMap(mapObj, key) {
		if (!mapObj || typeof mapObj !== 'object') return undefined;
		var k = String(key == null ? '' : key);
		if (Object.prototype.hasOwnProperty.call(mapObj, k)) {
			return mapObj[k];
		}
		var nk = normalizeTextStr(k);
		if (nk && Object.prototype.hasOwnProperty.call(mapObj, nk)) {
			return mapObj[nk];
		}
		var dk = decodeHtmlEntities(nk);
		if (dk && dk !== nk && Object.prototype.hasOwnProperty.call(mapObj, dk)) {
			return mapObj[dk];
		}
		return undefined;
	}

	function refreshNonceFromResponse(res) {
		if (!res || !res.headers || typeof res.headers.get !== 'function') return;
		var freshNonce = res.headers.get('X-WP-Nonce');
		if (freshNonce) {
			cfg.nonce = freshNonce;
		}
	}

	function apiFetch(path, opts) {
		opts = opts || {};
		var headers = { 'X-WP-Nonce': cfg.nonce || '' };
		if (opts.body !== undefined) {
			headers['Content-Type'] = 'application/json';
		}
		return fetch(cfg.restUrl.replace(/\/$/, '') + path, {
			method: opts.method || 'GET',
			credentials: 'same-origin',
			headers: headers,
			body: opts.body !== undefined ? JSON.stringify(opts.body) : undefined,
		}).then(function (res) {
			refreshNonceFromResponse(res);
			return res.json().catch(function () {
				return {};
			}).then(function (data) {
				if (!res.ok) {
					if (res.status === 401 || (res.status === 403 && data && data.code === 'rest_cookie_invalid_nonce')) {
						throw new Error(t('Sesi WordPress kadaluarsa. Muat ulang halaman ini atau login kembali untuk melanjutkan.', 'WordPress session expired. Refresh this page or log in again to continue.'));
					}
					throw new Error(stripHtmlErrorText(data && data.message, res.status));
				}
				return data;
			});
		});
	}

	var addons = window.mlbsLiveEditorAddons = window.mlbsLiveEditorAddons || {
		toolbarControls: [],
		sidebarPanels: [],
		itemSources: [],
		translatePayloadMappers: [],
		actionHandlers: [],
	};

	var state = {
		editLocale: cfg.editLocale || (cfg.targetLocales && cfg.targetLocales[0]) || cfg.defaultLocale || 'en_US',
		mode: 'inspect', // inspect | browse
		viewport: 'desktop', // desktop | tablet | mobile
		tab: 'editor', // editor | list | meta
		filterRegion: 'all', // all | meta | header | content | media | footer
		search: '',
		onlyUntranslated: false,
		pageContext: cfg.pageContext || { postId: 0, termId: 0, pageKey: 'u0', pageTitle: '', currentUrl: '' },
		previewUrl: cfg.previewUrl || '',
		contextData: {
			post_fields: [],
			elementor_fields: [],
			extra_fields: [],
			site_fields: [],
			visual_map: {},
			visual_rows: [],
			reverse_map: {},
		},
		domItems: [],
		defaultDomBuckets: {}, // kept for snapshot presence tracking
		defaultDomPaths: {}, // { domPath: defaultSourceText }
		defaultParentSigs: {}, // { parentDomPath: tag:children:texts }
		defaultSnapshotUrl: '',
		selected: null, // unified editable item
		unmergedBackup: null,
		draftText: '',
		draftGlobal: false, // STRICTLY per-page by default!
		saving: false,
		savingLink: false,
		locking: false,
		aiBusy: false,
		draftLinkUrl: '',
		mediaOpen: false,
		mediaLoading: false,
		mediaUploading: false,
		mediaSearch: '',
		mediaItems: [],
		mediaPage: 1,
		mediaTotalPages: 1,
		mediaHasMore: false,
		mediaCursors: {},
		coverage: null,
		coverageLoading: false,
		coverageIncludePseudo: false,
		unsupportedInfo: null,
		hiddenHighlightNotice: false,
		savingAdminText: false,
		notice: null,
	};

	var RULES = window.mlbsDomRules || null;
	var EXTRA_ATTRS = Array.isArray(cfg.translatableAttributes) ? cfg.translatableAttributes : [];
	var COMPAT_TOGGLES = (cfg.compat && Array.isArray(cfg.compat.toggles)) ? cfg.compat.toggles : [];
	var ADMIN_TEXTS_INDEX = Array.isArray(cfg.adminTextsIndex) ? cfg.adminTextsIndex : [];

	var mediaSearchTimer = null;
	var contextReqSeq = 0;
	var snapshotReqSeq = 0;
	var mediaReqSeq = 0;
	var pendingBackgroundRender = false;
	var isRestoringFocus = false;

	var iframeEl = null;

	function isUserTypingInDraft() {
		var ae = document.activeElement;
		if (!ae) return false;
		return ae.id === 'mlbs-le-draft' || ae.id === 'mlbs-le-link-draft';
	}

	function isDraftDirty() {
		if (!state.selected) return false;
		var curText = String(state.draftText || '');
		var origText = String(state.selected.translated || '');
		if (curText !== origText) return true;
		if (state.selected.linkHref) {
			var resLink = resolveLinkHrefState(state.selected.linkHref);
			if (String(state.draftLinkUrl || '').trim() !== String(resLink.draftUrl || '').trim()) {
				return true;
			}
		}
		return false;
	}

	function revertPreviewForSelected() {
		var sel = state.selected;
		if (!sel || !sel.domId) return;
		if (sel.isHtml) {
			postToFrame({ type: 'mlbs:restore-block-html', id: sel.domId });
			return;
		}
		postToFrame({
			type: 'mlbs:patch-item',
			id: sel.domId,
			value: sel.translated || '',
			fallbackSource: sel.source || '',
			matchSource: sel.renderedText || sel.source || '',
			attr: sel.attr || 'text',
			isHtml: false,
		});
	}

	function syncDomItemRendered(domId, prevRendered, newRendered, attrName) {
		var nextClean = normalizeTextStr(newRendered || '');
		var prevClean = normalizeTextStr(prevRendered || '');
		var targetAttr = attrName || 'text';
		if (!nextClean || !Array.isArray(state.domItems)) return;
		for (var i = 0; i < state.domItems.length; i++) {
			var di = state.domItems[i];
			if (!di) continue;
			var isExact = domId && di.id === domId;
			var isSameText = prevClean && (di.attr || 'text') === targetAttr && (normalizeTextStr(di.source) === prevClean || normalizeTextStr(di.current) === prevClean);
			if (isExact || isSameText) {
				di.source = nextClean;
				di.current = nextClean;
			}
		}
	}

	function autoGrowTextarea(el) {
		if (!el || el.tagName !== 'TEXTAREA') return;
		el.style.height = 'auto';
		var nextH = Math.min(360, Math.max(62, el.scrollHeight + 2));
		el.style.height = nextH + 'px';
	}

	function scheduleSidebarRender(force) {
		if (!force && isUserTypingInDraft()) {
			pendingBackgroundRender = true;
			return;
		}
		pendingBackgroundRender = false;
		renderSidebar();
	}

	function postToFrame(payload) {
		if (iframeEl && iframeEl.contentWindow) {
			iframeEl.contentWindow.postMessage(payload, ORIGIN);
		}
	}

	function detectRegionOnNode(el) {
		if (!el || el.nodeType !== 1) return 'content';
		if (el.closest('header, [role="banner"], #masthead, #site-header, .site-header, .theme-header, .ast-above-header-bar, .ast-primary-header-bar, .elementor-location-header, .ehf-header, nav, .main-navigation')) {
			return 'header';
		}
		if (el.closest('footer, [role="contentinfo"], #colophon, #site-footer, .site-footer, .theme-footer, .ast-footer-overlay, .elementor-location-footer, .ehf-footer, .site-info')) {
			return 'footer';
		}
		if (el.closest('aside, [role="complementary"], .widget-area, .sidebar, .widget')) {
			return 'sidebar';
		}
		return 'content';
	}

	var domResolvedById = Object.create(null);

	function extractDefaultSnapshotData(htmlStr) {
		var buckets = {};
		var paths = Object.create(null);
		var parentSigs = Object.create(null);
		var skipTags = (RULES && RULES.SKIP_TAGS) || { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, CODE: 1, PRE: 1, SVG: 1, IFRAME: 1, TEMPLATE: 1, CANVAS: 1 };
		var ignoredClosestSel = (RULES && RULES.IGNORED_ANCESTOR_SEL) || 'script, style, noscript, code, pre, svg, iframe, template, canvas, #wpadminbar, .mlbs-switcher, .elementor-sticky__spacer, .notranslate, [data-no-translation], [translate="no"]';
		var dedicatedAttrs = { alt: 1, title: 1, placeholder: 1, 'aria-label': 1, 'data-placeholder': 1 };

		function isMeaningfulStr(str) {
			if (RULES && typeof RULES.isMeaningfulText === 'function') {
				return RULES.isMeaningfulText(str);
			}
			var s = normalizeTextStr(str);
			if (!s) return false;
			try {
				if (/[\p{L}\p{N}]/u.test(s)) return true;
			} catch (_e) {
				if (/[a-zA-Z0-9\u00C0-\u024F\u4e00-\u9fa5\u3040-\u309f\u30a0-\u30ff\uac00-\ud7af\u0600-\u06FF]/i.test(s)) return true;
			}
			return s.length >= 2 && !/^[\s.,:;!?@#$%^&*()_+=\-\/\\|<>~`'"•·–—[\]{}]+$/.test(s);
		}
		function isStructExcluded(el) {
			if (!el || el.nodeType !== 1) return true;
			if (skipTags[el.tagName]) return true;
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
		function isUniqueDocAnchor(docObj, kind, val, cacheObj) {
			if (!docObj || !val) return false;
			if (Object.prototype.hasOwnProperty.call(cacheObj, val)) {
				return cacheObj[val];
			}
			var isUniq = false;
			try {
				var sel = kind === 'id'
					? ('[id="' + val.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"]')
					: ('[data-id="' + val.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"]');
				isUniq = docObj.querySelectorAll(sel).length === 1;
			} catch (_e) {
				isUniq = false;
			}
			cacheObj[val] = isUniq;
			return isUniq;
		}
		var docUniqueIdCache = Object.create(null);
		var docUniqueDataIdCache = Object.create(null);
		function getDocElDomPath(el, docBody, docObj) {
			if (!el || el.nodeType !== 1) return '';
			var parts = [];
			var cur = el;
			while (cur && cur.nodeType === 1 && cur !== docBody) {
				var tag = cur.tagName.toLowerCase();
				var dataId = cur.getAttribute ? (cur.getAttribute('data-id') || '').trim() : '';
				if (dataId && /^[a-zA-Z0-9_-]{4,32}$/.test(dataId) && isUniqueDocAnchor(docObj, 'data-id', dataId, docUniqueDataIdCache)) {
					parts.unshift('[data-id="' + dataId + '"]');
					break;
				}
				var elId = (cur.id || '').trim();
				if (elId && !/^\d+$/.test(elId) && /^[a-zA-Z][a-zA-Z0-9_-]{1,48}$/.test(elId) && !/(?:^mlbs-|-\d{6,}$)/.test(elId) && isUniqueDocAnchor(docObj, 'id', elId, docUniqueIdCache)) {
					parts.unshift('#' + elId);
					break;
				}
				var idx = 0;
				var sib = cur.previousElementSibling;
				while (sib) {
					if (sib.tagName === cur.tagName && !isStructExcluded(sib)) {
						idx++;
					}
					sib = sib.previousElementSibling;
				}
				parts.unshift(tag + '[' + idx + ']');
				cur = cur.parentElement;
			}
			if (cur === docBody) {
				parts.unshift('body');
			}
			return parts.join('>');
		}
		function getDocParentSig(el) {
			var p = el && el.parentElement ? el.parentElement : null;
			if (!p || p.nodeType !== 1) return '';
			var cc = 0;
			for (var i = 0; i < p.children.length; i++) {
				if (!isStructExcluded(p.children[i])) cc++;
			}
			var tc = 0;
			for (var j = 0; j < p.childNodes.length; j++) {
				if (p.childNodes[j].nodeType === 3 && normalizeTextStr(p.childNodes[j].nodeValue)) tc++;
			}
			return p.tagName.toLowerCase() + ':' + cc + ':' + tc;
		}
		function getDocTextOrd(parentEl, tNode) {
			if (!parentEl || !tNode) return 0;
			var ord = 0;
			for (var i = 0; i < parentEl.childNodes.length; i++) {
				var ch = parentEl.childNodes[i];
				if (ch === tNode) return ord;
				if (ch.nodeType === 3 && isMeaningfulStr(ch.nodeValue)) ord++;
			}
			return ord;
		}
		function pushEntry(region, attr, val, domPath, parentPath, parentSig) {
			var s = normalizeTextStr(val);
			if (!isMeaningfulStr(s)) return;
			var key = region + '|' + attr;
			if (!buckets[key]) buckets[key] = [];
			buckets[key].push(s);
			if (domPath && paths[domPath] === undefined) {
				paths[domPath] = s;
			}
			if (parentPath && parentSig && parentSigs[parentPath] === undefined) {
				parentSigs[parentPath] = parentSig;
			}
		}
		try {
			var doc = new DOMParser().parseFromString(htmlStr, 'text/html');
			if (doc.title) pushEntry('meta', 'document_title', doc.title, 'head>document_title', '', '');
			[
				{ sel: 'meta[name="description"]', path: 'head>meta[description]' },
				{ sel: 'meta[name="keywords"]', path: 'head>meta[keywords]' },
				{ sel: 'meta[property="og:title"]', path: 'head>meta[og:title]' },
				{ sel: 'meta[property="og:description"]', path: 'head>meta[og:description]' },
				{ sel: 'meta[property="og:site_name"]', path: 'head>meta[og:site_name]' },
				{ sel: 'meta[name="twitter:title"], meta[property="twitter:title"]', path: 'head>meta[twitter:title]' },
				{ sel: 'meta[name="twitter:description"], meta[property="twitter:description"]', path: 'head>meta[twitter:description]' },
			].forEach(function (ms) {
				var m = doc.querySelector(ms.sel);
				if (m && m.getAttribute('content')) pushEntry('meta', 'content', m.getAttribute('content'), ms.path, '', '');
			});
			if (doc.body) {
				var walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_TEXT, {
					acceptNode: function (node) {
						var p = node.parentElement;
						if (!p || p.tagName === 'OPTION' || p.tagName === 'TEXTAREA' || skipTags[p.tagName]) return NodeFilter.FILTER_REJECT;
						if (p.closest(ignoredClosestSel)) return NodeFilter.FILTER_REJECT;
						if (!isMeaningfulStr(node.nodeValue)) return NodeFilter.FILTER_REJECT;
						return NodeFilter.FILTER_ACCEPT;
					},
				});
				var tn;
				while ((tn = walker.nextNode())) {
					var pe = tn.parentElement;
					var tPath = getDocElDomPath(pe, doc.body, doc) + ':t' + getDocTextOrd(pe, tn);
					var pPath = pe.parentElement ? getDocElDomPath(pe.parentElement, doc.body, doc) : '';
					pushEntry(detectRegionOnNode(pe), 'text', tn.nodeValue, tPath, pPath, getDocParentSig(pe));
				}
				doc.body.querySelectorAll('*').forEach(function (el) {
					if (skipTags[el.tagName] || el.closest(ignoredClosestSel)) return;
					var tag = el.tagName.toLowerCase();
					var reg = detectRegionOnNode(el);
					var elPath = getDocElDomPath(el, doc.body, doc);
					var pPath = el.parentElement ? getDocElDomPath(el.parentElement, doc.body, doc) : '';
					var pSig = getDocParentSig(el);
					if (tag === 'img') {
						var dImg = (el.getAttribute('data-orig-src') || el.getAttribute('data-litespeed-src') || el.getAttribute('data-lazy-src') || el.getAttribute('data-src') || el.getAttribute('src') || '').trim();
						if (dImg && dImg.indexOf('data:image/svg+xml') !== 0) pushEntry('media', 'src', dImg, elPath + '@src', pPath, pSig);
						if (el.getAttribute('alt')) pushEntry('media', 'alt', el.getAttribute('alt'), elPath + '@alt', pPath, pSig);
						if (el.getAttribute('title')) pushEntry('media', 'title', el.getAttribute('title'), elPath + '@title', pPath, pSig);
						return;
					}
					if (tag === 'option') {
						if (el.textContent) pushEntry((reg === 'header' || reg === 'footer') ? reg : 'media', 'text', el.textContent, elPath + '@text', pPath, pSig);
						return;
					}
					if (tag === 'optgroup' && el.getAttribute('label')) {
						pushEntry((reg === 'header' || reg === 'footer') ? reg : 'media', 'label', el.getAttribute('label'), elPath + '@label', pPath, pSig);
					}
					if (el.getAttribute('data-placeholder')) {
						pushEntry('media', 'data-placeholder', el.getAttribute('data-placeholder'), elPath + '@data-placeholder', pPath, pSig);
					}
					if (tag === 'input' || tag === 'textarea') {
						if (el.getAttribute('placeholder')) pushEntry('media', 'placeholder', el.getAttribute('placeholder'), elPath + '@placeholder', pPath, pSig);
						var dInType = tag === 'input' ? (el.type || '').toLowerCase() : '';
						if (tag === 'input' && ['submit', 'button', 'reset'].indexOf(dInType) !== -1 && el.value) {
							pushEntry(reg === 'header' || reg === 'footer' ? reg : 'media', 'value', el.value, elPath + '@value', pPath, pSig);
						}
						if (tag === 'input' && dInType === 'image' && el.getAttribute('alt')) {
							pushEntry(reg === 'header' || reg === 'footer' ? reg : 'media', 'alt', el.getAttribute('alt'), elPath + '@alt', pPath, pSig);
						}
					}
					if (tag === 'a') {
						var dHref = (el.getAttribute('href') || '').trim();
						if (dHref && dHref !== '#' && dHref.indexOf('javascript:') !== 0) {
							if (dHref.indexOf('mlbs_live_preview') !== -1 || dHref.indexOf('mlbs_live_editor') !== -1) {
								try {
									var du = new URL(dHref, ORIGIN);
									du.searchParams.delete('mlbs_live_preview');
									du.searchParams.delete('mlbs_live_editor');
									dHref = du.toString();
								} catch (_e) {}
							}
							pushEntry(reg === 'header' || reg === 'footer' ? reg : 'content', 'href', dHref, elPath + '@href', pPath, pSig);
						}
					}
					var aria = normalizeTextStr(el.getAttribute('aria-label') || '');
					if (aria && normalizeTextStr(el.textContent || '') !== aria) {
						pushEntry(reg === 'header' || reg === 'footer' ? reg : 'media', 'aria-label', aria, elPath + '@aria-label', pPath, pSig);
					}
					if (tag !== 'img') {
						var inlineBg = el.style && el.style.backgroundImage ? String(el.style.backgroundImage).trim() : '';
						if (inlineBg && inlineBg !== 'none') {
							var bgMatch = inlineBg.match(/url\(\s*['"]?([^'")]+)['"]?\s*\)/i);
							if (bgMatch && bgMatch[1] && String(bgMatch[1]).indexOf('data:image/svg+xml') !== 0) {
								pushEntry('media', 'bg_image', bgMatch[1], elPath + '@bg_image', pPath, pSig);
							}
						}
						var titleAttr = normalizeTextStr(el.getAttribute('title') || '');
						if (titleAttr && normalizeTextStr(el.textContent || '') !== titleAttr) {
							pushEntry(reg === 'header' || reg === 'footer' ? reg : 'media', 'title', titleAttr, elPath + '@title', pPath, pSig);
						}
					}
					for (var ea = 0; ea < EXTRA_ATTRS.length; ea++) {
						var eaName = EXTRA_ATTRS[ea];
						if (!eaName || dedicatedAttrs[eaName]) continue;
						var eaVal = normalizeTextStr(el.getAttribute(eaName) || '');
						if (!eaVal || !isMeaningfulStr(eaVal)) continue;
						if (RULES && typeof RULES.looksNonText === 'function' && RULES.looksNonText(eaVal)) continue;
						if (normalizeTextStr(el.textContent || '') === eaVal) continue;
						pushEntry(reg === 'header' || reg === 'footer' ? reg : 'media', eaName, eaVal, elPath + '@' + eaName, pPath, pSig);
					}
				});
			}
		} catch (_e) {}
		return { buckets: buckets, paths: paths, parentSigs: parentSigs };
	}

	function refreshSelectedFromFreshItems() {
		if (!state.selected) return;
		var items = buildUnifiedItems();
		if (state.selected.isHtml && state.selected.source && state.contextData) {
			var blockTr = resolveFromMap(state.contextData.visual_map, state.selected.source);
			var wasBlockPristine = state.draftText === (state.selected.translated || '');
			var nextBlockTr = blockTr !== undefined ? blockTr : '';
			state.selected = Object.assign({}, state.selected, { translated: nextBlockTr });
			if (wasBlockPristine) {
				state.draftText = nextBlockTr;
			}
			return;
		}
		var updated = (state.selected.domId && domResolvedById[state.selected.domId]) ||
			items.find(function (it) { return it.uid === state.selected.uid; });
		if (updated) {
			var wasPristine = state.draftText === (state.selected.translated || '');
			var preservedDomId = state.selected.domId || updated.domId || '';
			var preservedLink = state.selected.linkHref || updated.linkHref || '';
			state.selected = Object.assign({}, state.selected, updated, {
				domId: preservedDomId,
				linkHref: preservedLink,
			});
			if (wasPristine) {
				state.draftText = updated.translated || '';
			}
		}
	}

	function loadDefaultLanguageSnapshot(defaultUrl) {
		if (!defaultUrl || defaultUrl === state.defaultSnapshotUrl) return;
		var reqSeq = ++snapshotReqSeq;
		state.defaultSnapshotUrl = defaultUrl;
		state.defaultDomBuckets = {};
		state.defaultDomPaths = {};
		state.defaultParentSigs = {};
		var clean = new URL(defaultUrl, ORIGIN);
		clean.searchParams.delete('mlbs_live_editor');
		clean.searchParams.delete('mlbs_live_preview');
		fetch(clean.toString(), { credentials: 'same-origin' })
			.then(function (r) { return r.ok ? r.text() : ''; })
			.then(function (html) {
				if (reqSeq !== snapshotReqSeq) return;
				if (html) {
					var snap = extractDefaultSnapshotData(html);
					state.defaultDomBuckets = snap.buckets;
					state.defaultDomPaths = snap.paths;
					state.defaultParentSigs = snap.parentSigs;
					refreshSelectedFromFreshItems();
					scheduleSidebarRender(false);
				}
			})
			.catch(function () {});
	}

	function buildUnifiedItems() {
		var list = [];
		var ctx = state.contextData || {};

		function cleanPlainDisplay(raw, isHtmlField) {
			var s = String(raw == null ? '' : raw);
			return isHtmlField ? s : decodeHtmlEntities(s);
		}

		// 1. Structured Post / Page / Product Fields
		(ctx.post_fields || []).forEach(function (f) {
			if (!String(f.source || '').trim() && !String(f.translated || '').trim()) return;
			var isHtmlPost = f.key === 'post_content' || f.key === 'post_excerpt';
			list.push({
				uid: 'post:' + f.key,
				kind: 'post_field',
				objectId: state.pageContext.postId || 0,
				fieldKey: f.key,
				region: 'content',
				typeLabel: f.label || f.key,
				source: cleanPlainDisplay(f.source || '', isHtmlPost),
				translated: cleanPlainDisplay(f.translated || '', isHtmlPost),
				multiline: Boolean(f.multiline),
				isManual: Boolean(f.is_manual),
			});
		});

		// 2. Elementor v3/v4 Blocks
		(ctx.elementor_fields || []).forEach(function (ef) {
			var isHtmlEl = String(ef.source || '').indexOf('<') !== -1;
			list.push({
				uid: 'el:' + ef.path,
				kind: 'elementor',
				objectId: state.pageContext.postId || 0,
				fieldKey: ef.path,
				region: 'content',
				typeLabel: ef.label || 'Blok Elementor',
				source: cleanPlainDisplay(ef.source || '', isHtmlEl),
				translated: cleanPlainDisplay(ef.translated || '', isHtmlEl),
				multiline: true,
				isManual: false,
			});
		});

		// 3. Built-in SEO Metadata & Translated URL Slug fields (`ctx.extra_fields`)
		(ctx.extra_fields || []).forEach(function (ef) {
			if (!ef || !ef.key) return;
			var itemKind = ef.kind === 'seo' ? 'seo' : 'post_field';
			var uid = (itemKind === 'seo' ? 'seo:' : 'post:') + ef.key;
			if (list.some(function (existing) { return existing.uid === uid; })) return;
			var isSlug = Boolean(ef.isSlug || ef.key === 'slug');
			if (isSlug && !String(ef.source || '').trim()) return;
			if (!isSlug && !String(ef.source || '').trim() && !String(ef.translated || '').trim()) return;
			list.push({
				uid: uid,
				kind: itemKind,
				objectId: state.pageContext.postId || 0,
				fieldKey: ef.key,
				region: isSlug ? 'content' : 'seo',
				typeLabel: ef.label || (isSlug ? 'URL Slug (UTF-8)' : ef.key),
				source: cleanPlainDisplay(ef.source || '', false),
				translated: cleanPlainDisplay(ef.translated || '', false),
				multiline: Boolean(ef.multiline),
				isManual: Boolean(ef.is_manual),
				isSlug: isSlug,
			});
		});

		// 4. Companion Add-on Item Sources
		(addons.itemSources || []).forEach(function (fn) {
			if (typeof fn === 'function') {
				try {
					fn(ctx, list, state);
				} catch (_e) {}
			}
		});

		// 4. Site Identity (Header Title & Tagline)
		(ctx.site_fields || []).forEach(function (stf) {
			if (!String(stf.source || '').trim()) return;
			list.push({
				uid: 'site:' + stf.key,
				kind: 'site',
				objectId: 0,
				fieldKey: stf.key,
				region: 'header',
				typeLabel: 'Header · ' + (stf.label || stf.key),
				source: cleanPlainDisplay(stf.source || '', false),
				translated: cleanPlainDisplay(stf.translated || '', false),
				multiline: false,
				isManual: Boolean(stf.is_manual),
			});
		});

		// 5. ALL Scanned Rendered DOM Elements: ALWAYS resolved deterministically back to true Default Language (`source_locale`)!
		var visualMap = ctx.visual_map || {};
		var reverseMap = ctx.reverse_map || {};
		var gettextRev = (state.pageContext && state.pageContext.gettextReverse) || {};
		var seenDomKeys = {};
		var activeDefLocale = (ctx && ctx.default_locale) || cfg.defaultLocale || 'id_ID';
		var isViewingDefault = state.editLocale === activeDefLocale;
		var activeObjId = Number((state.pageContext && (state.pageContext.postId || state.pageContext.termId)) || 0);
		domResolvedById = Object.create(null);
		var domByH1Text = {};
		var domEntryById = {};

		(state.domItems || []).forEach(function (d) {
			var rendered = normalizeTextStr(d.source || '');
			if (!rendered) return;

			// Exact structural default-language anchor from SSR snapshot (zero positional array drift!)
			var pathDefVal = '';
			if (!isViewingDefault && d.domPath && state.defaultDomPaths && Object.prototype.hasOwnProperty.call(state.defaultDomPaths, d.domPath)) {
				var sigMatches = d.attr === 'document_title' || d.region === 'meta' ||
					(d.parentPath && d.parentSig && state.defaultParentSigs && state.defaultParentSigs[d.parentPath] === d.parentSig);
				if (sigMatches) {
					pathDefVal = state.defaultDomPaths[d.domPath] || '';
				}
			}

			// 3-Layer Source Resolution (strictly pulls original text from Default Language, NEVER unrelated sibling text!)
			var trueSource = rendered;
			var currentTr = '';
			var resolvedKind = 'visual_string';
			var resolvedObjId = 0;
			var resolvedFieldKey = '';
			var isGlobal = false;
			var isManual = false;

			var visDirect = resolveFromMap(visualMap, rendered);
			var revHit = resolveFromMap(reverseMap, rendered);

			// Protect untouched identical-to-default DOM nodes from unrelated other-post DB rows in reverse_map
			var revHijackedByOtherObj = Boolean(
				revHit &&
				revHit.kind !== 'visual_string' &&
				revHit.kind !== 'site' &&
				revHit.kind !== 'widget' &&
				Number(revHit.object_id || 0) > 0 &&
				activeObjId > 0 &&
				Number(revHit.object_id) !== activeObjId &&
				pathDefVal &&
				pathDefVal === rendered &&
				visDirect === undefined
			);

			if (!revHijackedByOtherObj && revHit && revHit.source) {
				// Layer 1: Exact prioritized reverse lookup (this page's visual_string -> active post/Elementor/site -> DB).
				// Guard: do not bind a body subheading/paragraph (<h2>, <h3>, <p>, etc.) to `post_title` when its text
				// happens to duplicate the post title — keep it editable/clearable independently as a body segment.
				var isPostTitleHit = revHit.kind === 'post_field' && revHit.field_key === 'post_title';
				var domTypeStr = String(d.typeLabel || '');
				var isNonTitleBodyTag = /<(?:h[2-6]|p|li|td|th|blockquote|figcaption|summary|label|button|a|span)>$/i.test(domTypeStr);
				trueSource = revHit.source;
				currentTr = revHit.translated || rendered;
				if (isPostTitleHit && isNonTitleBodyTag) {
					resolvedKind = 'visual_string';
					resolvedObjId = 0;
					resolvedFieldKey = '';
					isGlobal = false;
					isManual = false;
				} else {
					resolvedKind = revHit.kind || 'visual_string';
					resolvedObjId = Number(revHit.object_id || 0);
					resolvedFieldKey = revHit.field_key || '';
					isGlobal = Boolean(revHit.is_global);
					isManual = Boolean(revHit.is_manual);
				}
			} else {
				var gettextSrc = resolveFromMap(gettextRev, rendered);
				if (gettextSrc) {
					// Layer 2: WP Core / WooCommerce / Theme / Plugin `.mo` gettext reverse map
					trueSource = gettextSrc;
					var gtVis = resolveFromMap(visualMap, trueSource);
					currentTr = gtVis !== undefined ? gtVis : rendered;
					isManual = gtVis !== undefined;
				} else if (visDirect !== undefined) {
					// Matched directly as default source text with a saved visual translation
					trueSource = rendered;
					currentTr = visDirect;
					isManual = true;
				} else if (pathDefVal) {
					// Layer 3: Structurally path-locked pair against Default Language snapshot (never shifts siblings!)
					if (d.attr === 'src' || d.attr === 'href') {
						trueSource = pathDefVal;
						var vmSrc = resolveFromMap(visualMap, trueSource);
						var vmRen = resolveFromMap(visualMap, rendered);
						currentTr = vmSrc !== undefined ? vmSrc : (vmRen !== undefined ? vmRen : (pathDefVal !== rendered ? rendered : ''));
						isManual = Boolean(vmSrc !== undefined || vmRen !== undefined);
					} else if (pathDefVal !== rendered) {
						trueSource = pathDefVal;
						var vmDef = resolveFromMap(visualMap, trueSource);
						currentTr = vmDef !== undefined ? vmDef : rendered;
						isManual = vmDef !== undefined;
					}
				}
			}

			var isNonHtmlDom = true;
			var cleanTrueSource = cleanPlainDisplay(trueSource, !isNonHtmlDom);
			var cleanCurrentTr = cleanPlainDisplay(currentTr, !isNonHtmlDom);
			var mappedRegion = d.region === 'sidebar' ? 'footer' : d.region;
			var resolvedEntry = {
				uid: 'dom:' + d.id,
				domId: d.id,
				kind: resolvedKind,
				objectId: resolvedObjId,
				fieldKey: resolvedFieldKey,
				region: mappedRegion,
				typeLabel: d.typeLabel || 'Teks Halaman',
				attr: d.attr || 'text',
				renderedText: rendered,
				source: cleanTrueSource,
				translated: cleanCurrentTr,
				multiline: cleanTrueSource.length > 90,
				isGlobal: isGlobal,
				isManual: isManual,
				hidden: Boolean(d.hidden),
				scope: d.scope || 'light',
			};

			// Store per-domId lookup & H1 title index BEFORE region|attr|rendered deduplication so a nav link in <header>
			// sharing the page title text can never hide the page's <h1> from `post:post_title` linking!
			domResolvedById[d.id] = resolvedEntry;
			domEntryById[d.id] = resolvedEntry;
			if ((resolvedEntry.attr || 'text') === 'text' && /<h1>$/i.test(String(resolvedEntry.typeLabel || ''))) {
				var h1SrcNorm = normalizeTextStr(decodeHtmlEntities(resolvedEntry.source || ''));
				var h1RenNorm = normalizeTextStr(decodeHtmlEntities(resolvedEntry.renderedText || ''));
				if (h1SrcNorm && !domByH1Text[h1SrcNorm]) domByH1Text[h1SrcNorm] = d.id;
				if (h1RenNorm && !domByH1Text[h1RenNorm]) domByH1Text[h1RenNorm] = d.id;
			}

			var dedupeKey = d.region + '|' + d.attr + '|' + rendered;
			if (seenDomKeys[dedupeKey]) return;
			seenDomKeys[dedupeKey] = true;

			list.push(resolvedEntry);
		});

		// Link structured items (el:*, post:*, site:*) to their rendered domId and remove duplicate dom:* entries to prevent double-counting.
		var domByText = {};
		var domByRegionText = {};
		list.forEach(function (it) {
			if (!it.domId) return;
			domEntryById[it.domId] = it;
			var srcNorm = normalizeTextStr(decodeHtmlEntities(it.source || ''));
			var renNorm = normalizeTextStr(decodeHtmlEntities(it.renderedText || ''));
			if (srcNorm) {
				var rkSrc = it.region + '|' + srcNorm;
				if (!domByRegionText[rkSrc]) domByRegionText[rkSrc] = it.domId;
				if (!domByText[srcNorm]) domByText[srcNorm] = it.domId;
			}
			if (renNorm) {
				var rkRen = it.region + '|' + renNorm;
				if (!domByRegionText[rkRen]) domByRegionText[rkRen] = it.domId;
				if (!domByText[renNorm]) domByText[renNorm] = it.domId;
			}
		});
		var claimedDomIds = Object.create(null);
		list.forEach(function (it) {
			if (it.domId) return;
			var plainSrc = normalizeTextStr(decodeHtmlEntities(String(it.source || '').replace(/<[^>]*>/g, ' ')));
			var plainTr = normalizeTextStr(decodeHtmlEntities(String(it.translated || '').replace(/<[^>]*>/g, ' ')));
			var isPostTitleField = it.kind === 'post_field' && it.fieldKey === 'post_title';
			var linkedId = '';
			if (isPostTitleField) {
				// Prefer the rendered <h1> (even when wrapped inside theme <header class="entry-header"> after nav links) over any body <h2>.
				if (plainTr && domByH1Text[plainTr]) {
					linkedId = domByH1Text[plainTr];
				} else if (plainSrc && domByH1Text[plainSrc]) {
					linkedId = domByH1Text[plainSrc];
				}
			}
			if (!linkedId && plainTr && (domByRegionText[it.region + '|' + plainTr] || domByText[plainTr])) {
				linkedId = domByRegionText[it.region + '|' + plainTr] || domByText[plainTr];
			} else if (!linkedId && plainSrc && (domByRegionText[it.region + '|' + plainSrc] || domByText[plainSrc])) {
				linkedId = domByRegionText[it.region + '|' + plainSrc] || domByText[plainSrc];
			}
			// Never let `post:post_title` hijack a body subheading/paragraph/link (<h2>, <p>, <a>, etc.) inside post_content!
			if (isPostTitleField && linkedId && domEntryById[linkedId]) {
				var candType = String(domEntryById[linkedId].typeLabel || '');
				if (/<(?:h[2-6]|p|li|td|th|blockquote|figcaption|summary|label|button|a|span)>$/i.test(candType)) {
					linkedId = '';
				}
			}
			if (linkedId) {
				it.domId = linkedId;
				var matchedDom = domEntryById[linkedId];
				if (matchedDom && matchedDom.uid && matchedDom.uid.indexOf('dom:') === 0 && (matchedDom.attr || 'text') === 'text') {
					var matchedPlainSrc = normalizeTextStr(decodeHtmlEntities(matchedDom.source || ''));
					var matchedPlainRen = normalizeTextStr(decodeHtmlEntities(matchedDom.renderedText || ''));
					// Claim duplicate dom:* item when it represents the exact same structured field (not a multi-paragraph post_content body).
					if ((plainSrc && (matchedPlainSrc === plainSrc || matchedPlainRen === plainSrc)) ||
						(plainTr && (matchedPlainSrc === plainTr || matchedPlainRen === plainTr))) {
						claimedDomIds[linkedId] = true;
						if (!it.renderedText && matchedDom.renderedText) {
							it.renderedText = matchedDom.renderedText;
						}
						domResolvedById[linkedId] = it;
					}
				}
			}
		});

		if (Object.keys(claimedDomIds).length > 0) {
			list = list.filter(function (it) {
				return !(it.uid && it.uid.indexOf('dom:') === 0 && claimedDomIds[it.domId]);
			});
		}

		return list;
	}

	function loadMediaLibrary() {
		var seBefore = document.activeElement && document.activeElement.id === 'mlbs-le-media-search' ? document.activeElement : null;
		var selStart = seBefore && typeof seBefore.selectionStart === 'number' ? seBefore.selectionStart : null;
		var selEnd = seBefore && typeof seBefore.selectionEnd === 'number' ? seBefore.selectionEnd : null;
		var reqSeq = ++mediaReqSeq;
		var reqPage = Math.max(1, Number(state.mediaPage || 1));
		var pageCursor = (reqPage > 1 && state.mediaCursors && state.mediaCursors[reqPage]) ? state.mediaCursors[reqPage] : '';
		state.mediaLoading = true;
		renderSidebar();
		if (seBefore) {
			var se = document.getElementById('mlbs-le-media-search');
			if (se) {
				se.focus();
				var posS = selStart !== null ? selStart : se.value.length;
				var posE = selEnd !== null ? selEnd : posS;
				try { se.setSelectionRange(posS, posE); } catch (_e) {}
			}
		}
		var queryObj = {
			search: state.mediaSearch || '',
			page: String(reqPage),
			per_page: '24',
		};
		if (pageCursor) {
			queryObj.cursor = pageCursor;
		}
		var qs = new URLSearchParams(queryObj).toString();
		apiFetch('/live-editor/media?' + qs)
			.then(function (res) {
				if (reqSeq !== mediaReqSeq) return;
				var activeSearch = document.activeElement && document.activeElement.id === 'mlbs-le-media-search' ? document.activeElement : null;
				var sStart2 = activeSearch && typeof activeSearch.selectionStart === 'number' ? activeSearch.selectionStart : null;
				var sEnd2 = activeSearch && typeof activeSearch.selectionEnd === 'number' ? activeSearch.selectionEnd : null;
				state.mediaLoading = false;
				state.mediaItems = Array.isArray(res.items) ? res.items : [];
				state.mediaHasMore = Boolean(res.has_more);
				state.mediaTotalPages = Number(res.total_pages || (state.mediaHasMore ? reqPage + 1 : reqPage) || 1);
				if (res.next_cursor) {
					state.mediaCursors[reqPage + 1] = String(res.next_cursor);
				} else {
					delete state.mediaCursors[reqPage + 1];
				}
				renderSidebar();
				if (activeSearch) {
					var se2 = document.getElementById('mlbs-le-media-search');
					if (se2) {
						se2.focus();
						var pS2 = sStart2 !== null ? sStart2 : se2.value.length;
						var pE2 = sEnd2 !== null ? sEnd2 : pS2;
						try { se2.setSelectionRange(pS2, pE2); } catch (_e) {}
					}
				}
			})
			.catch(function (err) {
				if (reqSeq !== mediaReqSeq) return;
				state.mediaLoading = false;
				state.notice = { type: 'err', text: err.message || t('Gagal memuat Media Library.', 'Failed to load Media Library.') };
				renderSidebar();
			});
	}

	function uploadMediaFile(file) {
		if (!file || state.mediaUploading) return;
		var reqUid = state.selected ? state.selected.uid : '';
		state.mediaUploading = true;
		renderSidebar();
		var fd = new FormData();
		fd.append('file', file);
		fetch(cfg.restUrl.replace(/\/$/, '') + '/live-editor/media', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce || '' },
			body: fd,
		})
			.then(function (res) {
				refreshNonceFromResponse(res);
				return res.json().catch(function () { return {}; }).then(function (data) {
					if (!res.ok) throw new Error(stripHtmlErrorText(data && data.message, res.status));
					return data;
				});
			})
			.then(function (res) {
				state.mediaUploading = false;
				if (res.item && res.item.url && state.selected && state.selected.uid === reqUid) {
					state.draftText = res.item.url;
					state.mediaOpen = false;
					if (state.selected.domId) {
						postToFrame({
							type: 'mlbs:patch-item',
							id: state.selected.domId,
							value: res.item.url,
							fallbackSource: state.selected.source,
							matchSource: state.selected.renderedText || state.selected.source,
							attr: state.selected.attr || 'src',
						});
					}
					state.notice = { type: 'ok', text: t('Gambar diunggah! Klik "Simpan gambar" untuk menyimpan permanen.', 'Image uploaded! Click "Save image" to persist.') };
				}
				renderSidebar();
			})
			.catch(function (err) {
				state.mediaUploading = false;
				state.notice = { type: 'err', text: err.message || t('Gagal mengunggah gambar.', 'Image upload failed.') };
				renderSidebar();
			});
	}

	function resolveLinkHrefState(rawHref) {
		var h = String(rawHref || '').trim();
		if (!h) return { origHref: '', draftUrl: '' };
		var ctx = state.contextData || {};
		var rev = (ctx.reverse_map && ctx.reverse_map[h]) || null;
		if (rev && rev.kind === 'visual_string' && rev.source) {
			return { origHref: rev.source, draftUrl: rev.translated || h };
		}
		var vMap = ctx.visual_map || {};
		return { origHref: h, draftUrl: vMap[h] || '' };
	}

	function findMatchingAdminText(sourceStr) {
		var norm = normalizeTextStr(sourceStr || '');
		if (!norm || !ADMIN_TEXTS_INDEX.length) return null;
		var partial = null;
		for (var i = 0; i < ADMIN_TEXTS_INDEX.length; i++) {
			var rec = ADMIN_TEXTS_INDEX[i];
			if (!rec || !rec.source) continue;
			var recNorm = normalizeTextStr(rec.source);
			if (recNorm === norm) {
				return { match: 'exact', entry: rec };
			}
			if (!partial && rec.isHtml && norm.length >= 4 && recNorm.indexOf(norm) !== -1) {
				partial = { match: 'partial', entry: rec };
			}
		}
		return partial;
	}

	function saveAdminTextOption(entry) {
		if (!entry || !entry.fieldKey || state.savingAdminText) return;
		var val = String(state.draftText || '').trim();
		if (!val) {
			state.notice = { type: 'err', text: t('Ketik terjemahan terlebih dahulu sebelum menyimpan ke opsi tema.', 'Type a translation first before saving to theme options.') };
			renderSidebar();
			return;
		}
		var reqLocale = state.editLocale;
		var reqSel = state.selected;
		var prevRendered = reqSel ? (reqSel.renderedText || reqSel.source || '') : '';
		state.savingAdminText = true;
		state.notice = null;
		renderSidebar();
		apiFetch('/admin-texts/save', {
			method: 'POST',
			body: {
				field_key: entry.fieldKey,
				locale: reqLocale,
				translated_text: val,
			},
		})
			.then(function (res) {
				if (state.editLocale !== reqLocale) return;
				var savedOpt = (res && res.translated_text) || val;
				state.notice = { type: 'ok', text: t('Tersimpan sebagai terjemahan opsi tema global (' + entry.label + ').', 'Saved as global theme option translation (' + entry.label + ').') };
				if (reqSel && state.selected && state.selected.uid === reqSel.uid) {
					reqSel.translated = savedOpt;
					reqSel.renderedText = savedOpt;
					state.draftText = savedOpt;
				}
				if (reqSel && reqSel.domId) {
					syncDomItemRendered(reqSel.domId, prevRendered, savedOpt, reqSel.attr || 'text');
					postToFrame({
						type: 'mlbs:patch-item',
						id: reqSel.domId,
						value: savedOpt,
						fallbackSource: reqSel.source || '',
						commitRendered: true,
						matchSource: prevRendered,
						attr: reqSel.attr || 'text',
					});
				}
				loadContext();
			})
			.catch(function (err) {
				if (state.editLocale !== reqLocale) return;
				state.notice = { type: 'err', text: stripHtmlErrorText(err && err.message) || t('Gagal menyimpan opsi tema.', 'Failed to save theme option.') };
			})
			.finally(function () {
				state.savingAdminText = false;
				renderSidebar();
			});
	}

	function triggerCompatToggle(key, viewport) {
		if (viewport && viewport !== state.viewport) {
			setViewport(viewport);
			window.setTimeout(function () {
				postToFrame({ type: 'mlbs:compat-toggle', key: key });
			}, 120);
		} else {
			postToFrame({ type: 'mlbs:compat-toggle', key: key });
		}
	}

	function runCoverageScanRequest() {
		state.coverageLoading = true;
		renderSidebar();
		postToFrame({ type: 'mlbs:coverage-scan', includePseudo: Boolean(state.coverageIncludePseudo) });
	}

	function selectItem(item, opts) {
		opts = opts || {};
		if (state.selected && (!item || item.uid !== state.selected.uid) && !opts.skipDirtyCheck && isDraftDirty()) {
			var discardOk = window.confirm(t('Ada perubahan yang belum disimpan. Buang perubahan dan lanjutkan?', 'You have unsaved changes. Discard them and continue?'));
			if (!discardOk) {
				return;
			}
			revertPreviewForSelected();
		}
		if (item && item.linkHref) {
			var resolvedLink = resolveLinkHrefState(item.linkHref);
			item = Object.assign({}, item, { linkHref: resolvedLink.origHref });
			state.draftLinkUrl = resolvedLink.draftUrl;
		} else {
			state.draftLinkUrl = '';
		}
		state.selected = item;
		state.unsupportedInfo = null;
		state.hiddenHighlightNotice = Boolean(item && item.hidden && !isMetaRegionItem(item));
		state.unmergedBackup = null;
		state.draftText = item ? (item.translated || '') : '';
		state.draftGlobal = Boolean(item && item.isGlobal);
		state.tab = 'editor';
		state.notice = null;
		renderSidebar();
		if (item && item.domId) {
			postToFrame({ type: 'mlbs:highlight-item', id: item.domId, noScroll: Boolean(opts.fromPreview) });
		}
	}

	function loadContext() {
		var reqSeq = ++contextReqSeq;
		var reqLocale = state.editLocale;
		var p = state.pageContext || {};
		var qs = new URLSearchParams({
			post_id: String(p.postId || 0),
			term_id: String(p.termId || 0),
			page_key: String(p.pageKey || ''),
			locale: reqLocale,
			url: p.currentUrl || '',
		}).toString();

		apiFetch('/live-editor/context?' + qs)
			.then(function (res) {
				if (reqSeq !== contextReqSeq || state.editLocale !== reqLocale) return;
				state.contextData = res || {};
				if (res.page_key) {
					state.pageContext.pageKey = res.page_key;
				}
				refreshSelectedFromFreshItems();
				scheduleSidebarRender(false);
			})
			.catch(function (err) {
				if (reqSeq !== contextReqSeq || state.editLocale !== reqLocale) return;
				state.notice = { type: 'err', text: err.message || t('Gagal memuat data halaman.', 'Failed to load page context.') };
				scheduleSidebarRender(false);
			});
	}

	function switchLocale(nextLocale) {
		if (!nextLocale || nextLocale === state.editLocale) return;
		if (isDraftDirty()) {
			var discardOk = window.confirm(t('Ada perubahan yang belum disimpan. Buang perubahan dan ganti bahasa?', 'You have unsaved changes. Discard them and switch language?'));
			if (!discardOk) {
				var selEl = document.getElementById('mlbs-le-lang-sel');
				if (selEl) selEl.value = state.editLocale;
				return;
			}
			revertPreviewForSelected();
		}
		state.editLocale = nextLocale;
		state.selected = null;
		state.unmergedBackup = null;
		state.notice = null;
		var pageLangUrls = (state.pageContext && state.pageContext.languageUrls) || cfg.languageUrls || {};
		var baseUrl = pageLangUrls[nextLocale] || (cfg.languageUrls && cfg.languageUrls[nextLocale]) || cfg.exitUrl || window.location.href;
		var nextPreview = new URL(baseUrl, ORIGIN);
		nextPreview.searchParams.set('mlbs_live_preview', '1');
		state.previewUrl = nextPreview.toString();
		if (iframeEl) {
			iframeEl.src = state.previewUrl;
		}
		var urlPill = document.getElementById('mlbs-le-url-pill');
		if (urlPill) urlPill.textContent = baseUrl;
		var exitLink = document.getElementById('mlbs-le-exit-link');
		if (exitLink) exitLink.href = baseUrl;
		loadContext();
		renderSidebar();
	}

	function updateLocalContextAfterSave(item, savedVal, isDeleted) {
		var ctx = state.contextData;
		if (!ctx) return;
		if (item.kind === 'visual_string' && item.source) {
			ctx.visual_map = ctx.visual_map || {};
			if (isDeleted || String(savedVal).trim() === '') {
				delete ctx.visual_map[item.source];
			} else {
				ctx.visual_map[item.source] = savedVal;
			}
			if (ctx.reverse_map && item.renderedText && ctx.reverse_map[item.renderedText]) {
				delete ctx.reverse_map[item.renderedText];
			}
			if (!isDeleted && String(savedVal).trim() !== '') {
				ctx.reverse_map = ctx.reverse_map || {};
				ctx.reverse_map[savedVal] = {
					kind: 'visual_string',
					object_id: 0,
					field_key: '',
					source: item.source,
					translated: savedVal,
					is_global: Boolean(state.draftGlobal),
					is_manual: true,
				};
			}
		} else if (item.kind === 'post_field' && Array.isArray(ctx.post_fields)) {
			ctx.post_fields.forEach(function (f) {
				if (f.key === item.fieldKey) {
					f.translated = isDeleted ? '' : savedVal;
					f.is_manual = !isDeleted;
				}
			});
			if (ctx.reverse_map && item.renderedText && isDeleted && ctx.reverse_map[item.renderedText]) {
				delete ctx.reverse_map[item.renderedText];
			}
		} else if (item.kind === 'elementor' && Array.isArray(ctx.elementor_fields)) {
			ctx.elementor_fields.forEach(function (ef) {
				if (ef.path === item.fieldKey) {
					ef.translated = isDeleted ? '' : savedVal;
				}
			});
		} else if (item.kind === 'seo' && Array.isArray(ctx.extra_fields)) {
			ctx.extra_fields.forEach(function (ef) {
				if (ef.key === item.fieldKey) {
					ef.translated = isDeleted ? '' : savedVal;
				}
			});
		} else if (item.kind === 'site' && Array.isArray(ctx.site_fields)) {
			ctx.site_fields.forEach(function (sf) {
				if (sf.key === item.fieldKey) {
					sf.translated = isDeleted ? '' : savedVal;
				}
			});
		}
	}

	function saveSelectedItem() {
		if (!state.selected || state.saving) return;
		var item = state.selected;
		var reqUid = item.uid;
		var reqLocale = state.editLocale;
		var prevRendered = item.renderedText || item.source || '';
		var submittedText = state.draftText;
		var submittedGlobal = item.kind === 'visual_string' && cfg.canGlobal !== false ? Boolean(state.draftGlobal) : false;
		state.saving = true;
		state.notice = null;
		renderSidebar();

		apiFetch('/live-editor/save', {
			method: 'POST',
			body: {
				kind: item.kind,
				locale: reqLocale,
				post_id: state.pageContext.postId || 0,
				object_id: item.objectId || state.pageContext.postId || 0,
				page_key: state.pageContext.pageKey || '',
				field_key: item.fieldKey || '',
				source_text: item.source || '',
				translated_text: submittedText,
				rendered_text: prevRendered,
				region: item.region || '',
				is_image: item.attr === 'src' || item.attr === 'bg_image',
				is_url: item.attr === 'href',
				is_html: Boolean(item.isHtml),
				is_global: submittedGlobal,
			},
		})
			.then(function (res) {
				state.saving = false;
				if (state.editLocale !== reqLocale) return;
				var isDeleted = Boolean(res.deleted) || String(res.translated_text != null ? res.translated_text : submittedText).trim() === '';
				var hasGlobalFallback = Boolean(res.fallback_global && res.fallback_text);
				var savedVal = hasGlobalFallback
					? String(res.fallback_text)
					: (isDeleted ? '' : String(res.translated_text != null ? res.translated_text : submittedText));
				var displayVal = savedVal !== '' ? savedVal : String(item.source || '');

				item.translated = savedVal;
				item.renderedText = displayVal;
				item.isGlobal = hasGlobalFallback ? true : (isDeleted ? false : submittedGlobal);
				if (state.selected && state.selected.uid === reqUid) {
					state.draftText = savedVal;
					state.draftGlobal = item.isGlobal;
				}
				updateLocalContextAfterSave(item, savedVal, isDeleted && !hasGlobalFallback);
				syncDomItemRendered(item.domId, prevRendered, displayVal, item.attr || 'text');

				if (item.domId) {
					postToFrame({
						type: 'mlbs:patch-item',
						id: item.domId,
						value: savedVal,
						fallbackSource: displayVal,
						commitRendered: true,
						matchSource: prevRendered,
						attr: item.attr || 'text',
						isHtml: Boolean(item.isHtml),
					});
				}
				if (hasGlobalFallback) {
					state.notice = {
						type: 'ok',
						text: t('Override halaman dihapus. Versi Global masih berlaku (centang Global lalu simpan kosong untuk kembali ke teks asli).', 'Page override removed. The Global translation is still active (check Global and save empty to revert to original text).'),
					};
				} else if (isDeleted) {
					state.notice = {
						type: 'ok',
						text: t('Terjemahan dihapus — teks dikembalikan ke bahasa asli.', 'Translation removed — reverted to original text.'),
					};
				} else {
					state.notice = {
						type: 'ok',
						text: t('Terjemahan tersimpan & dikunci manual untuk halaman ini.', 'Translation saved & locked manually for this page.'),
					};
				}
				renderSidebar();
				loadContext();
			})
			.catch(function (err) {
				state.saving = false;
				if (state.editLocale !== reqLocale) return;
				state.notice = { type: 'err', text: err.message || t('Gagal menyimpan.', 'Failed to save.') };
				renderSidebar();
			});
	}

	function saveLinkUrl() {
		if (!state.selected || !state.selected.linkHref || state.savingLink) return;
		var reqUid = state.selected.uid;
		var reqLocale = state.editLocale;
		var origHref = state.selected.linkHref;
		var prevHref = (state.contextData && state.contextData.visual_map && state.contextData.visual_map[origHref]) || '';
		var nextHref = String(state.draftLinkUrl || '').trim();
		state.savingLink = true;
		state.notice = null;
		renderSidebar();

		apiFetch('/live-editor/save', {
			method: 'POST',
			body: {
				kind: 'visual_string',
				locale: reqLocale,
				post_id: state.pageContext.postId || 0,
				page_key: state.pageContext.pageKey || '',
				source_text: origHref,
				translated_text: nextHref,
				is_url: true,
				is_global: cfg.canGlobal !== false ? Boolean(state.draftGlobal) : false,
			},
		})
			.then(function (res) {
				state.savingLink = false;
				if (state.editLocale !== reqLocale) return;
				var isDeleted = Boolean(res.deleted) || String(res.translated_text != null ? res.translated_text : nextHref).trim() === '';
				var hasGlobalFallback = Boolean(res.fallback_global && res.fallback_text);
				var savedHref = hasGlobalFallback ? String(res.fallback_text) : (isDeleted ? '' : String(res.translated_text != null ? res.translated_text : nextHref));
				if (state.selected && state.selected.uid === reqUid) {
					state.draftLinkUrl = savedHref;
				}
				if (state.contextData) {
					state.contextData.visual_map = state.contextData.visual_map || {};
					if (savedHref === '') {
						delete state.contextData.visual_map[origHref];
					} else {
						state.contextData.visual_map[origHref] = savedHref;
					}
				}
				postToFrame({ type: 'mlbs:patch-link', origHref: origHref, prevVal: prevHref, value: savedHref });
				state.notice = {
					type: 'ok',
					text: isDeleted && !hasGlobalFallback
						? t('Override URL Link dihapus — kembali ke URL asli.', 'Link URL override removed — reverted to original URL.')
						: t('URL Link tersimpan untuk bahasa ini.', 'Link URL saved for this language.'),
				};
				renderSidebar();
				loadContext();
			})
			.catch(function (err) {
				state.savingLink = false;
				if (state.editLocale !== reqLocale) return;
				state.notice = { type: 'err', text: err.message || t('Gagal menyimpan URL link.', 'Failed to save link URL.') };
				renderSidebar();
			});
	}

	function aiTranslateSelected() {
		if (!state.selected || state.aiBusy) return;
		var item = state.selected;
		if (!String(item.source || '').trim()) return;
		var reqUid = item.uid;
		var reqLocale = state.editLocale;
		state.aiBusy = true;
		state.notice = null;
		renderSidebar();

		var payloadBody = {
			text: item.source,
			locale: reqLocale,
			is_html: Boolean(item.isHtml),
		};
		if (item && item.isSlug) {
			payloadBody.is_slug = true;
		}
		(addons.translatePayloadMappers || []).forEach(function (fn) {
			if (typeof fn === 'function') {
				try {
					Object.assign(payloadBody, fn(item, state) || {});
				} catch (_e) {}
			}
		});

		apiFetch('/live-editor/translate-string', {
			method: 'POST',
			body: payloadBody,
		})
			.then(function (res) {
				state.aiBusy = false;
				if (state.editLocale !== reqLocale || !state.selected || state.selected.uid !== reqUid) {
					renderSidebar();
					return;
				}
				if (res.translated_text) {
					state.draftText = res.translated_text;
					if (item.domId) {
						postToFrame({
							type: 'mlbs:patch-item',
							id: item.domId,
							value: res.translated_text,
							fallbackSource: item.source,
							matchSource: item.renderedText || item.source,
							attr: item.attr || 'text',
							isHtml: Boolean(item.isHtml),
						});
					}
					state.notice = { type: 'ok', text: t('Hasil AI dimuat ke editor. Klik Simpan untuk mengunci perubahan.', 'AI suggestion loaded. Click Save to persist.') };
				}
				renderSidebar();
			})
			.catch(function (err) {
				state.aiBusy = false;
				if (state.editLocale !== reqLocale) return;
				state.notice = { type: 'err', text: err.message || t('Gagal menerjemahkan via AI.', 'AI translation failed.') };
				renderSidebar();
			});
	}

	function lockSelectedTerm() {
		if (!state.selected || state.locking) return;
		var item = state.selected;
		var srcText = String(item.source || '').trim();
		if (!srcText) return;
		var reqUid = item.uid;
		var reqLocale = state.editLocale;
		var prevRendered = item.renderedText || srcText;
		state.locking = true;
		state.notice = null;
		renderSidebar();

		apiFetch('/live-editor/lock-term', {
			method: 'POST',
			body: {
				source_text: srcText,
				locale: reqLocale,
				post_id: state.pageContext.postId || 0,
				page_key: state.pageContext.pageKey || '',
				is_global: cfg.canGlobal !== false ? Boolean(state.draftGlobal) : false,
			},
		})
			.then(function (res) {
				state.locking = false;
				if (state.editLocale !== reqLocale) return;
				var lockedVal = res.translated_text || srcText;
				item.translated = lockedVal;
				item.renderedText = lockedVal;
				if (state.selected && state.selected.uid === reqUid) {
					state.draftText = lockedVal;
				}
				if (state.contextData) {
					state.contextData.visual_map = state.contextData.visual_map || {};
					state.contextData.visual_map[srcText] = lockedVal;
				}
				syncDomItemRendered(item.domId, prevRendered, lockedVal, item.attr || 'text');
				if (item.domId) {
					postToFrame({
						type: 'mlbs:patch-item',
						id: item.domId,
						value: lockedVal,
						fallbackSource: srcText,
						commitRendered: true,
						matchSource: prevRendered,
						attr: item.attr || 'text',
					});
				}
				state.notice = {
					type: 'ok',
					text: t('Teks dikunci asli & masuk Glosarium agar Auto AI tidak mengubahnya.', 'Locked original text & added to Glossary so Auto AI skips it.'),
				};
				renderSidebar();
				loadContext();
			})
			.catch(function (err) {
				state.locking = false;
				if (state.editLocale !== reqLocale) return;
				state.notice = { type: 'err', text: err.message || t('Gagal mengunci teks.', 'Failed to lock term.') };
				renderSidebar();
			});
	}

	function isMetaRegionItem(it) {
		return Boolean(it && (it.region === 'meta' || it.region === 'seo'));
	}

	function jumpUntranslated(direction, allItems) {
		var wantMeta = (state.selected && isMetaRegionItem(state.selected)) || state.tab === 'meta';
		var pool = (allItems || buildUnifiedItems()).filter(function (it) {
			if (wantMeta) {
				return isMetaRegionItem(it) && String(it.translated || '').trim() === '';
			}
			return !isMetaRegionItem(it) && it.attr !== 'src' && it.attr !== 'href' && it.attr !== 'bg_image' && String(it.translated || '').trim() === '';
		});
		if (pool.length === 0) {
			state.notice = { type: 'ok', text: t('Semua teks konten di halaman ini sudah diterjemahkan!', 'All content strings on this page are already translated!') };
			renderSidebar();
			return;
		}
		var curUid = state.selected ? state.selected.uid : '';
		var curIdx = pool.findIndex(function (it) { return it.uid === curUid; });
		var nextIdx = 0;
		if (curIdx !== -1) {
			nextIdx = (curIdx + direction + pool.length) % pool.length;
		} else if (direction < 0) {
			nextIdx = pool.length - 1;
		}
		selectItem(pool[nextIdx]);
	}

	function toggleMergeBlock(merge) {
		if (merge) {
			var item = state.selected;
			if (!item || !item.parentBlockHtml) return;
			state.unmergedBackup = item;
			var blockHtmlRendered = item.parentBlockHtml;
			var visualMap = (state.contextData && state.contextData.visual_map) || {};
			var blockSrc = blockHtmlRendered;
			var existingTr = resolveFromMap(visualMap, blockSrc);
			if (existingTr === undefined) {
				var normRendered = normalizeTextStr(blockHtmlRendered);
				var vKeys = Object.keys(visualMap);
				for (var vk = 0; vk < vKeys.length; vk++) {
					if (normalizeTextStr(visualMap[vKeys[vk]]) === normRendered) {
						blockSrc = vKeys[vk];
						existingTr = visualMap[vKeys[vk]];
						break;
					}
				}
			}
			existingTr = existingTr || '';
			state.selected = {
				uid: 'block:' + (item.domId || Date.now()),
				domId: item.domId,
				kind: 'visual_string',
				fieldKey: '',
				region: item.region || 'content',
				typeLabel: t('Blok Kalimat Utuh', 'Merged HTML Block') + ' · <' + (item.parentBlockTag || 'p') + '>',
				attr: 'text',
				source: blockSrc,
				translated: existingTr,
				isHtml: true,
				multiline: true,
				isSlug: false,
				isGlobal: Boolean(state.draftGlobal),
			};
			state.draftText = existingTr;
			state.notice = null;
			renderSidebar();
		} else if (state.unmergedBackup) {
			if (state.selected && state.selected.isHtml && state.selected.domId) {
				postToFrame({ type: 'mlbs:restore-block-html', id: state.selected.domId });
			}
			selectItem(state.unmergedBackup, { skipDirtyCheck: true });
		}
	}

	function safeHttpOrRelUrl(rawUrl) {
		var s = String(rawUrl == null ? '' : rawUrl).trim();
		if (!s || /[\x00-\x20\x7f"'`<>\\]/.test(s)) return '';
		if (/^https?:\/\//i.test(s) || (s.charAt(0) === '/' && s.charAt(1) !== '/')) return s;
		return '';
	}

	function reloadPreviewIframe() {
		if (!iframeEl) return;
		var targetBase = safeHttpOrRelUrl(state.previewUrl) || safeHttpOrRelUrl(state.pageContext && state.pageContext.currentUrl) || safeHttpOrRelUrl(iframeEl.src) || '/';
		var reloadUrl = new URL(targetBase, ORIGIN);
		reloadUrl.searchParams.set('mlbs_live_preview', '1');
		reloadUrl.searchParams.set('_mlbs_r', String(Date.now()));
		iframeEl.src = reloadUrl.toString();
	}

	function setViewport(vp) {
		state.viewport = vp || 'desktop';
		var wrap = document.getElementById('mlbs-le-frame-wrap');
		if (wrap) {
			wrap.className = 'mlbs-le-frame-wrap' + (state.viewport === 'desktop' ? '' : ' is-constrained is-' + state.viewport);
		}
		root.querySelectorAll('[data-vp]').forEach(function (b) {
			b.classList.toggle('is-active', b.getAttribute('data-vp') === state.viewport);
		});
	}

	function mountShell() {
		var baseUrl = safeHttpOrRelUrl((cfg.languageUrls && cfg.languageUrls[state.editLocale]) || cfg.exitUrl) || window.location.href;
		var safeFrameSrc = safeHttpOrRelUrl(state.previewUrl) || '/';
		var stageToggleHtml = COMPAT_TOGGLES.slice(0, 2).map(function (tg) {
			var tgLabel = (tg.label && (tg.label[cfg.uiLang === 'en' ? 'en' : 'id'] || tg.label.en || tg.label.id)) || tg.key;
			return '<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-compat-toggle="' + esc(tg.key) + '" data-compat-vp="' + esc(tg.viewport || '') + '">' + esc(tgLabel) + '</button>';
		}).join('');
		root.innerHTML =
			'<aside id="mlbs-le-sidebar" class="mlbs-le-sidebar"></aside>' +
			'<section class="mlbs-le-stage">' +
				'<div class="mlbs-le-stage-bar">' +
					'<span id="mlbs-le-url-pill" class="mlbs-le-url-pill">' + esc(baseUrl) + '</span>' +
					'<div class="mlbs-le-stage-tools">' +
						stageToggleHtml +
						'<div class="mlbs-le-seg" style="display:inline-flex;width:auto;">' +
							'<button type="button" class="mlbs-le-seg-btn is-active" data-vp="desktop">' + ICONS.desktop + '<span>Desktop</span></button>' +
							'<button type="button" class="mlbs-le-seg-btn" data-vp="tablet">' + ICONS.tablet + '<span>Tablet</span></button>' +
							'<button type="button" class="mlbs-le-seg-btn" data-vp="mobile">' + ICONS.mobile + '<span>Mobile</span></button>' +
						'</div>' +
						'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" id="mlbs-le-reload">' + ICONS.reload + '<span>' + esc(t('Muat ulang', 'Reload')) + '</span></button>' +
					'</div>' +
				'</div>' +
				'<div id="mlbs-le-frame-wrap" class="mlbs-le-frame-wrap">' +
					'<iframe id="mlbs-le-iframe" class="mlbs-le-iframe" src="' + esc(safeFrameSrc) + '" title="Live Page Preview"></iframe>' +
				'</div>' +
			'</section>';

		iframeEl = document.getElementById('mlbs-le-iframe');

		root.querySelectorAll('[data-vp]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				setViewport(btn.getAttribute('data-vp'));
			});
		});

		root.querySelectorAll('[data-compat-toggle]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				triggerCompatToggle(btn.getAttribute('data-compat-toggle'), btn.getAttribute('data-compat-vp'));
			});
		});

		var reloadBtn = document.getElementById('mlbs-le-reload');
		if (reloadBtn) {
			reloadBtn.addEventListener('click', function () {
				reloadPreviewIframe();
			});
		}
	}

	function renderSidebar() {
		var sb = document.getElementById('mlbs-le-sidebar');
		if (!sb) return;

		var prevScrollEl = sb.querySelector('.mlbs-le-scroll');
		var prevScrollTop = prevScrollEl ? prevScrollEl.scrollTop : 0;
		var prevActive = document.activeElement;
		var prevActiveId = (prevActive && sb.contains(prevActive) && prevActive.id) ? prevActive.id : '';
		var prevSelStart = (prevActiveId && typeof prevActive.selectionStart === 'number') ? prevActive.selectionStart : null;
		var prevSelEnd = (prevActiveId && typeof prevActive.selectionEnd === 'number') ? prevActive.selectionEnd : null;

		var targets = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
		var items = buildUnifiedItems();
		var metaItems = items.filter(function (it) { return isMetaRegionItem(it); });
		var contentItems = items.filter(function (it) { return !isMetaRegionItem(it); });
		var curMeta = (cfg.catalog && cfg.catalog[state.editLocale]) || { native: state.editLocale, dir: 'ltr' };
		var defLocale = (state.contextData && state.contextData.default_locale) || cfg.defaultLocale || 'en_US';
		var defMeta = (cfg.catalog && cfg.catalog[defLocale]) || { native: defLocale };
		var dir = curMeta.dir === 'rtl' ? 'rtl' : 'ltr';
		var exitHref = safeHttpOrRelUrl((cfg.languageUrls && cfg.languageUrls[state.editLocale]) || cfg.exitUrl) || '/';
		var safeLogoUrl = safeHttpOrRelUrl(cfg.logoUrl);

		var activeSourceList = state.tab === 'meta' ? metaItems : contentItems;
		var filtered = activeSourceList.filter(function (it) {
			if (state.tab !== 'meta' && state.filterRegion !== 'all' && it.region !== state.filterRegion) return false;
			if (state.onlyUntranslated && String(it.translated || '').trim() !== '') return false;
			if (state.search) {
				var q = state.search.toLowerCase();
				var hay = (it.source + ' ' + it.translated + ' ' + it.typeLabel).toLowerCase();
				if (hay.indexOf(q) === -1) return false;
			}
			return true;
		});

		var addonPanelsHtml = (addons.sidebarPanels || [])
			.map(function (fn) {
				if (typeof fn !== 'function') return '';
				try {
					return fn({ state: state, cfg: cfg, items: items, targets: targets, curMeta: curMeta, t: t, esc: esc, ICONS: ICONS }) || '';
				} catch (_e) {
					return '';
				}
			})
			.join('');

		var bodyHtml = '';
		function describeUnsupportedReason(info) {
			if (!info) return '';
			var map = {
				'excluded-code': t('Blok kode (<code>/<pre>) dikecualikan agar sintaks tidak rusak.', 'Code blocks (<code>/<pre>) are excluded to keep syntax intact.'),
				'excluded-svg': t('Elemen grafis <svg> dikecualikan dari terjemahan teks otomatis.', '<svg> graphic elements are excluded from automatic text translation.'),
				'excluded-rule': t('Elemen cocok dengan aturan pengecualian (' + (info.rule || '.notranslate') + ').', 'Element matches an exclusion rule (' + (info.rule || '.notranslate') + ').'),
				'excluded-hard': t('Elemen sistem/editor (admin bar, switcher, script) tidak diterjemahkan.', 'System/editor elements (admin bar, switcher, scripts) are never translated.'),
				'textarea-body': t('Isi default di dalam <textarea> dilindungi; Anda tetap dapat menerjemahkan atribut placeholder atau aria-label-nya.', 'Text inside <textarea> body is protected; you can still translate its placeholder or aria-label attribute.'),
				'cross-origin-iframe': t('Iframe lintas-domain diblokir browser (Same-Origin Policy) sehingga tidak dapat diakses.', 'Cross-origin iframes are blocked by browser Same-Origin Policy and cannot be accessed.'),
				canvas: t('Elemen <canvas> berupa grafik piksel dan tidak memiliki teks DOM.', '<canvas> renders pixels and contains no translatable DOM text.'),
				'css-pseudo': t('Teks ini berasal dari CSS ::before/::after (tidak ada di DOM HTML).', 'This text comes from CSS ::before/::after and does not exist in HTML DOM.'),
				'no-text': t('Elemen ini tidak memiliki teks atau atribut yang dapat diterjemahkan.', 'This element has no translatable text or attributes.'),
			};
			return map[info.reason] || map['no-text'];
		}

		if (state.tab === 'coverage') {
			var cov = state.coverage;
			var covSum = cov && cov.summary ? cov.summary : null;
			var safeGettextUrl = safeHttpOrRelUrl(cfg.adminGettextUrl || '');
			bodyHtml =
				'<div class="mlbs-le-card">' +
					'<div class="mlbs-le-label">' +
						'<span>' + esc(t('Laporan Cakupan Halaman (Lokal)', 'Page Coverage Report (Local)')) + '</span>' +
						'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm mlbs-le-btn-primary" data-act="scan-coverage" ' + (state.coverageLoading ? 'disabled' : '') + '>' +
							esc(state.coverageLoading ? t('Memindai...', 'Scanning...') : t('Pindai cakupan', 'Scan coverage')) +
						'</button>' +
					'</div>' +
					'<p class="mlbs-le-help" style="margin:0;">' +
						esc(t('Dihitung 100% lokal di browser tanpa mengirim data ke server mana pun. Memastikan tidak ada teks terlihat yang terlewat diam-diam.', 'Computed 100% locally in your browser with zero external requests. Ensures no visible text is missed silently.')) +
					'</p>' +
					'<label class="mlbs-le-check">' +
						'<input type="checkbox" data-act="toggle-cov-pseudo" ' + (state.coverageIncludePseudo ? 'checked' : '') + ' />' +
						'<span>' + esc(t('Sertakan teks CSS ::before/::after (lebih lambat)', 'Include CSS ::before/::after text (slower)')) + '</span>' +
					'</label>' +
					(covSum
						? '<div class="mlbs-le-cov-chips">' +
							'<span class="mlbs-le-badge is-accent">' + esc(t('Terdeteksi', 'Detected')) + ': ' + covSum.detectedCount + '</span>' +
							'<span class="mlbs-le-badge is-neutral">' + esc(t('Tersembunyi', 'Hidden')) + ': ' + covSum.hiddenCount + '</span>' +
							(covSum.shadowCount > 0 ? '<span class="mlbs-le-badge is-neutral">Shadow: ' + covSum.shadowCount + '</span>' : '') +
							(covSum.iframeCount > 0 ? '<span class="mlbs-le-badge is-neutral">iframe: ' + covSum.iframeCount + '</span>' : '') +
							'<span class="mlbs-le-badge is-neutral">' + esc(t('Dilewati', 'Excluded')) + ': ' + covSum.excludedCount + '</span>' +
							'<span class="mlbs-le-badge is-neutral">' + esc(t('Tak terjangkau', 'Inaccessible')) + ': ' + covSum.inaccessibleCount + '</span>' +
							'<span class="mlbs-le-badge is-neutral">' + esc(t('Dinamis', 'Dynamic')) + ': ' + covSum.dynamicCount + '</span>' +
							'<span class="mlbs-le-badge ' + (covSum.silentMissCount === 0 ? 'is-success' : 'is-warn') + '">' + esc(t('Terlewat', 'Missed')) + ': ' + covSum.silentMissCount + '</span>' +
						  '</div>'
						: '') +
				'</div>' +
				(cov
					? (
						(cov.missed && cov.missed.length > 0
							? '<div class="mlbs-le-card"><div class="mlbs-le-label"><span>' + esc(t('Teks belum tertangkap', 'Uncaptured visible text')) + '</span><span class="mlbs-le-badge is-warn">' + cov.missed.length + '</span></div>' +
								cov.missed.map(function (m) {
									return '<div class="mlbs-le-cov-row"><strong>&lt;' + esc(m.tag) + '&gt;</strong> <span>' + esc(m.sample) + '</span></div>';
								}).join('') + '</div>'
							: '') +
						'<div class="mlbs-le-card"><div class="mlbs-le-label"><span>' + esc(t('Disengaja dilewati', 'Intentionally excluded')) + '</span><span class="mlbs-le-badge is-neutral">' + (cov.excluded ? cov.excluded.length : 0) + '</span></div>' +
							(!cov.excluded || cov.excluded.length === 0
								? '<p class="mlbs-le-help" style="margin:0;">' + esc(t('Tidak ada teks terlihat yang dilewati aturan pengecualian.', 'No visible text skipped by exclusion rules.')) + '</p>'
								: cov.excluded.map(function (ex) {
									return '<div class="mlbs-le-cov-row"><span class="mlbs-le-badge is-neutral">' + esc(ex.rule || ex.reason) + '</span> <span>' + esc(ex.sample) + '</span></div>';
								}).join('')) +
						'</div>' +
						'<div class="mlbs-le-card"><div class="mlbs-le-label"><span>' + esc(t('Tidak dapat diakses browser', 'Browser-inaccessible elements')) + '</span><span class="mlbs-le-badge is-neutral">' + (cov.inaccessible ? cov.inaccessible.length : 0) + '</span></div>' +
							(!cov.inaccessible || cov.inaccessible.length === 0
								? '<p class="mlbs-le-help" style="margin:0;">' + esc(t('Tidak ada iframe lintas-domain atau canvas besar.', 'No cross-origin iframes or visible canvas detected.')) + '</p>'
								: cov.inaccessible.map(function (inc) {
									return '<div class="mlbs-le-cov-row"><span class="mlbs-le-badge is-neutral">' + esc(inc.reason) + '</span> <span>' + esc(inc.detail) + '</span></div>';
								}).join('')) +
						'</div>' +
						(cov.includePseudo
							? '<div class="mlbs-le-card"><div class="mlbs-le-label"><span>' + esc(t('Teks CSS ::before / ::after', 'CSS ::before / ::after text')) + '</span><span class="mlbs-le-badge is-neutral">' + (cov.pseudo ? cov.pseudo.length : 0) + '</span></div>' +
								(!cov.pseudo || cov.pseudo.length === 0
									? '<p class="mlbs-le-help" style="margin:0;">' + esc(t('Tidak ditemukan teks huruf di CSS pseudo-element.', 'No readable text found in CSS pseudo-elements.')) + '</p>'
									: cov.pseudo.map(function (ps) {
										return '<div class="mlbs-le-cov-row"><span class="mlbs-le-badge is-neutral">' + esc(ps.pseudo) + '</span> <span>' + esc(ps.sample) + '</span></div>';
									}).join('')) +
							  '</div>'
							: '') +
						'<div class="mlbs-le-card"><div class="mlbs-le-label"><span>' + esc(t('Teks dinamis berangka', 'Dynamic numeric strings')) + '</span><span class="mlbs-le-badge is-neutral">' + (cov.dynamic ? cov.dynamic.length : 0) + '</span></div>' +
							(!cov.dynamic || cov.dynamic.length === 0
								? '<p class="mlbs-le-help" style="margin:0;">' + esc(t('Tidak ada string dinamis berangka di halaman ini.', 'No dynamic numeric strings detected on this page.')) + '</p>'
								: '<p class="mlbs-le-help" style="margin:0 0 6px;">' + esc(t('String dengan angka dinamis lebih stabil diterjemahkan lewat tab Tema & Plugin (gettext) agar tetap cocok saat angkanya berubah.', 'Strings with dynamic numbers are best translated via Theme & Plugins (gettext) so translations persist when numbers change.')) +
								  (safeGettextUrl ? ' <a href="' + esc(safeGettextUrl) + '" target="_blank" rel="noopener noreferrer">' + esc(t('Buka Tema & Plugin ↗', 'Open Theme & Plugins ↗')) + '</a>' : '') + '</p>' +
								  cov.dynamic.slice(0, 20).map(function (dy) {
									return '<button type="button" class="mlbs-le-cov-row is-clickable" data-cov-jump="' + esc(dy.id) + '"><span>' + esc(dy.source) + '</span></button>';
								  }).join('')) +
						'</div>'
					)
					: '');
		} else if (state.tab === 'editor') {
			if (state.unsupportedInfo) {
				bodyHtml +=
					'<div class="mlbs-le-card mlbs-le-unsupported">' +
						'<div class="mlbs-le-label"><span>' + esc(t('Elemen tidak didukung untuk edit visual', 'Element not supported for visual editing')) + '</span><span class="mlbs-le-badge is-neutral">&lt;' + esc(state.unsupportedInfo.tag || '?') + '&gt;</span></div>' +
						(Array.isArray(state.unsupportedInfo.breadcrumb) && state.unsupportedInfo.breadcrumb.length
							? '<div class="mlbs-le-breadcrumb">' + state.unsupportedInfo.breadcrumb.map(esc).join(' › ') + '</div>'
							: '') +
						'<p class="mlbs-le-help" style="margin:0;">' + esc(describeUnsupportedReason(state.unsupportedInfo)) + '</p>' +
					'</div>';
			}
			if (!state.selected) {
				bodyHtml +=
					'<div class="mlbs-le-card">' +
						'<div class="mlbs-le-label"><span>' + esc(t('Klik elemen di pratinjau', 'Click any element in preview')) + '</span><span class="mlbs-le-badge is-accent">' + contentItems.length + ' ' + esc(t('konten', 'content')) + '</span></div>' +
						'<p class="mlbs-le-help" style="margin:0;">' +
							esc(t(
								'Arahkan kursor dan klik teks atau gambar apa saja di pratinjau kanan (Header, Menu, Judul, Elementor, Produk, Gambar alt, Placeholder, atau Footer) untuk menerjemahkan manual atau dengan Auto AI. Tahan Alt/Option + klik untuk memilih presisi tepat di bawah kursor.',
								'Hover and click any text or image in the right preview (Header, Menu, Title, Elementor, Product, Image alt, Placeholder, or Footer) to translate manually or via Auto AI. Hold Alt/Option + click for exact precision picking.'
							)) +
						'</p>' +
						'<div style="display:flex;flex-direction:column;gap:8px;">' +
							'<div style="display:flex;gap:6px;">' +
								'<button type="button" class="mlbs-le-btn" style="flex:1;" data-act="prev-untr">' + esc(t('‹ Belum', '‹ Prev Untranslated')) + '</button>' +
								'<button type="button" class="mlbs-le-btn" style="flex:1;" data-act="next-untr">' + esc(t('Belum ›', 'Next Untranslated ›')) + '</button>' +
							'</div>' +
							'<button type="button" class="mlbs-le-btn" data-act="go-list">' + esc(t('Lihat konten halaman (' + contentItems.length + ')', 'Browse page content (' + contentItems.length + ')')) + '</button>' +
							'<button type="button" class="mlbs-le-btn" data-act="go-meta">' + esc(t('Kelola Meta Tag Halaman (' + metaItems.length + ')', 'Manage Page Meta Tags (' + metaItems.length + ')')) + '</button>' +
							'<button type="button" class="mlbs-le-btn" data-act="go-coverage">' + esc(t('Periksa Cakupan Halaman', 'Check Page Coverage')) + '</button>' +
						'</div>' +
					'</div>';
			} else {
				var sel = state.selected;
				var isImageItem = sel.attr === 'src' || sel.attr === 'bg_image';
				var isHrefItem = sel.attr === 'href';
				var navBarHtml =
					(Array.isArray(sel.breadcrumb) && sel.breadcrumb.length
						? '<div class="mlbs-le-breadcrumb" title="' + esc(sel.breadcrumb.join(' › ')) + '">' + sel.breadcrumb.map(esc).join(' › ') + '</div>'
						: '') +
					'<div class="mlbs-le-nav-bar">' +
						'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="nav-parent" title="' + esc(t('Pilih elemen induk', 'Select parent element')) + '">↑ ' + esc(t('Induk', 'Parent')) + '</button>' +
						'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="nav-child" title="' + esc(t('Pilih elemen anak', 'Select child element')) + '">↓ ' + esc(t('Anak', 'Child')) + '</button>' +
						'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="nav-prev" title="' + esc(t('Elemen sebelumnya', 'Previous element')) + '">‹ ' + esc(t('Sebelumnya', 'Prev')) + '</button>' +
						'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="nav-next" title="' + esc(t('Elemen berikutnya', 'Next element')) + '">' + esc(t('Berikutnya', 'Next')) + ' ›</button>' +
					'</div>';
				var hiddenBannerHtml = (sel.hidden || state.hiddenHighlightNotice)
					? '<div class="mlbs-le-hint-box">' +
						'<span>' + esc(t('Elemen ini sedang tersembunyi (menu mobile/popup/tab). Ganti viewport ke Mobile, buka elemennya lewat Mode navigasi, atau edit langsung di panel ini.', 'This element is currently hidden (mobile menu/popup/tab). Switch viewport to Mobile, open it in Browse mode, or edit it directly here.')) + '</span>' +
						(COMPAT_TOGGLES.length
							? '<div style="margin-top:6px;display:flex;gap:6px;flex-wrap:wrap;">' + COMPAT_TOGGLES.slice(0, 2).map(function (tg) {
								var tgLbl = (tg.label && (tg.label[cfg.uiLang === 'en' ? 'en' : 'id'] || tg.label.en || tg.label.id)) || tg.key;
								return '<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-compat-toggle-inline="' + esc(tg.key) + '" data-compat-vp="' + esc(tg.viewport || '') + '">' + esc(tgLbl) + '</button>';
							}).join('') + '</div>'
							: '') +
					  '</div>'
					: '';
				var dynamicHintHtml = (sel.kind === 'visual_string' && sel.attr === 'text' && RULES && typeof RULES.hasDynamicDigits === 'function' && RULES.hasDynamicDigits(sel.source))
					? '<div class="mlbs-le-hint-box">' +
						esc(t('Teks ini mengandung angka dinamis. Untuk pola yang sering berubah angkanya, disarankan menerjemahkan lewat tab Tema & Plugin (gettext).', 'This text contains dynamic numbers. For patterns whose numbers change, translating via Theme & Plugins (gettext) is more reliable.')) +
						(safeHttpOrRelUrl(cfg.adminGettextUrl || '') ? ' <a href="' + esc(safeHttpOrRelUrl(cfg.adminGettextUrl)) + '" target="_blank" rel="noopener noreferrer">' + esc(t('Buka Tema & Plugin ↗', 'Open Theme & Plugins ↗')) + '</a>' : '') +
					  '</div>'
					: '';
				var adminTextMatch = (!isImageItem && !isHrefItem && sel.attr === 'text') ? findMatchingAdminText(sel.source) : null;
				var adminTextBannerHtml = '';
				if (adminTextMatch && adminTextMatch.entry) {
					var ae = adminTextMatch.entry;
					var safeAdminTextsUrl = safeHttpOrRelUrl(cfg.adminTextsUrl || '');
					if (adminTextMatch.match === 'exact') {
						adminTextBannerHtml =
							'<div class="mlbs-le-hint-box is-accent">' +
								'<div>' + esc(t('Teks ini berasal dari pengaturan ' + ae.group + ' (' + ae.keyName + '). Simpan sebagai terjemahan opsi tema agar berlaku di semua halaman.', 'This text comes from ' + ae.group + ' settings (' + ae.keyName + '). Save as a theme option translation to apply across all pages.')) + '</div>' +
								'<div style="margin-top:6px;"><button type="button" class="mlbs-le-btn mlbs-le-btn-sm mlbs-le-btn-primary" data-act="save-admin-text" data-admin-key="' + esc(ae.fieldKey) + '" ' + (state.savingAdminText ? 'disabled' : '') + '>' +
									esc(state.savingAdminText ? t('Menyimpan...', 'Saving...') : t('Simpan ke Opsi Tema Global', 'Save to Global Theme Options')) +
								'</button></div>' +
							'</div>';
					} else if (safeAdminTextsUrl) {
						adminTextBannerHtml =
							'<div class="mlbs-le-hint-box">' +
								esc(t('Teks ini bagian dari opsi HTML ' + ae.group + ' (' + ae.keyName + ').', 'This text is part of HTML option ' + ae.group + ' (' + ae.keyName + ').')) +
								' <a href="' + esc(safeAdminTextsUrl) + '" target="_blank" rel="noopener noreferrer">' + esc(t('Edit utuh di Opsi Tema & Plugin ↗', 'Edit full option in Theme & Plugin Options ↗')) + '</a>' +
							'</div>';
					}
				}
				if (isImageItem) {
					var safeImgUrl = function (u) {
						var s = String(u == null ? '' : u).trim();
						if (!s || /[\x00-\x1f\x7f"'`<>\\]/.test(s)) return '';
						var p = s.replace(/[\x00-\x20\x7f]+/g, '').toLowerCase();
						if (/^(?:javascript|vbscript|data|file|filesystem|blob|mailto|tel):/i.test(p)) return '';
						return s;
					};
					var safeOrigImg = safeImgUrl(sel.source);
					var previewTrSrc = safeImgUrl(state.draftText) || safeOrigImg;
					bodyHtml +=
						'<div class="mlbs-le-card">' +
							'<div class="mlbs-le-label">' +
								'<span class="mlbs-le-badge is-accent">' + esc(sel.typeLabel) + '</span>' +
								'<span class="mlbs-le-badge is-neutral">' + esc(t('Gambar Per-Bahasa', 'Localized Image')) + '</span>' +
							'</div>' +
							navBarHtml +
							hiddenBannerHtml +
							'<div class="mlbs-le-img-compare">' +
								'<div class="mlbs-le-img-box">' +
									'<div class="mlbs-le-img-cap">' + esc(t('Gambar Asli (' + (defMeta.native || defLocale) + ')', 'Original (' + (defMeta.native || defLocale) + ')')) + '</div>' +
									'<img src="' + esc(safeOrigImg) + '" alt="" class="mlbs-le-img-thumb" />' +
								'</div>' +
								'<div class="mlbs-le-img-box">' +
									'<div class="mlbs-le-img-cap">' + esc(t('Versi ' + (curMeta.native || state.editLocale), (curMeta.native || state.editLocale) + ' Version')) + '</div>' +
									'<img src="' + esc(previewTrSrc) + '" alt="" class="mlbs-le-img-thumb" />' +
								'</div>' +
							'</div>' +
							'<div style="display:flex;gap:6px;flex-wrap:wrap;">' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="open-media">' + esc(t('Pilih Media Library', 'Media Library')) + '</button>' +
								'<label class="mlbs-le-btn mlbs-le-btn-sm" style="cursor:pointer;">' +
									'<span>' + esc(state.mediaUploading ? t('Mengunggah...', 'Uploading...') : t('Upload Gambar', 'Upload Image')) + '</span>' +
									'<input type="file" accept="image/*" data-act="upload-media" style="display:none;" ' + (state.mediaUploading ? 'disabled' : '') + ' />' +
								'</label>' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="reset-image">' + esc(t('Reset Asli', 'Reset')) + '</button>' +
							'</div>' +
							'<div>' +
								'<div class="mlbs-le-label" style="margin-bottom:4px;"><span>' + esc(t('URL Gambar (' + (curMeta.native || state.editLocale) + ')', 'Image URL (' + (curMeta.native || state.editLocale) + ')')) + '</span></div>' +
								'<input id="mlbs-le-draft" type="url" class="mlbs-le-input" value="' + esc(state.draftText) + '" placeholder="' + esc(sel.source) + '" />' +
							'</div>' +
							(cfg.canGlobal !== false
								? '<label class="mlbs-le-check">' +
									'<input type="checkbox" data-act="toggle-global" ' + (state.draftGlobal ? 'checked' : '') + ' />' +
									'<span>' + esc(t('Terapkan gambar ini ke seluruh situs (global)', 'Apply this image site-wide (global)')) + '</span>' +
								  '</label>'
								: '') +
							'<div style="display:flex;gap:8px;justify-content:flex-end;">' +
								'<button type="button" class="mlbs-le-btn" data-act="clear-sel">' + esc(t('Tutup item', 'Clear')) + '</button>' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="save-item" ' + (state.saving ? 'disabled' : '') + '>' +
									esc(state.saving ? t('Menyimpan...', 'Saving...') : t('Simpan gambar', 'Save image')) +
								'</button>' +
							'</div>' +
						'</div>';
				} else if (isHrefItem) {
					bodyHtml +=
						'<div class="mlbs-le-card">' +
							'<div class="mlbs-le-label">' +
								'<span class="mlbs-le-badge is-accent">' + esc(sel.typeLabel) + '</span>' +
								'<span class="mlbs-le-badge is-neutral">' + esc(t('Link Tujuan (href)', 'Target Link (href)')) + '</span>' +
							'</div>' +
							navBarHtml +
							hiddenBannerHtml +
							'<div>' +
								'<div class="mlbs-le-label" style="margin-bottom:4px;"><span>' + esc(t('URL Asli (' + (defMeta.native || defLocale) + ')', 'Original URL (' + (defMeta.native || defLocale) + ')')) + '</span></div>' +
								'<div class="mlbs-le-srcbox">' + esc(sel.source || '-') + '</div>' +
							'</div>' +
							'<div>' +
								'<div class="mlbs-le-label" style="margin-bottom:4px;"><span>' + esc(t('URL Link (' + (curMeta.native || state.editLocale) + ')', 'Link URL (' + (curMeta.native || state.editLocale) + ')')) + '</span></div>' +
								'<input id="mlbs-le-draft" type="url" class="mlbs-le-input" value="' + esc(state.draftText) + '" placeholder="' + esc(sel.source) + '" />' +
							'</div>' +
							(cfg.canGlobal !== false
								? '<label class="mlbs-le-check">' +
									'<input type="checkbox" data-act="toggle-global" ' + (state.draftGlobal ? 'checked' : '') + ' />' +
									'<span>' + esc(t('Terapkan URL link ini ke seluruh situs (global)', 'Apply this link URL site-wide (global)')) + '</span>' +
								  '</label>'
								: '') +
							'<div style="display:flex;gap:8px;justify-content:flex-end;">' +
								'<button type="button" class="mlbs-le-btn" data-act="clear-sel">' + esc(t('Tutup item', 'Clear')) + '</button>' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="save-item" ' + (state.saving ? 'disabled' : '') + '>' +
									esc(state.saving ? t('Menyimpan...', 'Saving...') : t('Simpan URL Link', 'Save Link URL')) +
								'</button>' +
							'</div>' +
						'</div>';
				} else {
					bodyHtml +=
						'<div class="mlbs-le-card">' +
							'<div class="mlbs-le-label">' +
								'<span class="mlbs-le-badge is-accent">' + esc(sel.typeLabel) + '</span>' +
								'<div style="display:flex;gap:4px;align-items:center;">' +
									'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="prev-untr" title="' + esc(t('Item belum diterjemahkan sebelumnya', 'Previous untranslated item')) + '">‹</button>' +
									'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="next-untr" title="' + esc(t('Item belum diterjemahkan berikutnya', 'Next untranslated item')) + '">' + esc(t('Belum ›', 'Next ›')) + '</button>' +
								'</div>' +
							'</div>' +
							navBarHtml +
							hiddenBannerHtml +
							adminTextBannerHtml +
							dynamicHintHtml +
							'<div>' +
								'<div class="mlbs-le-label" style="margin-bottom:4px;"><span>' + esc(t('Teks asli atau default (' + (defMeta.native || defLocale) + ')', 'Original or default (' + (defMeta.native || defLocale) + ')')) + '</span></div>' +
								'<div class="mlbs-le-srcbox">' + esc(sel.source || '-') + '</div>' +
							'</div>' +
							(sel.hasInlineSiblings && sel.parentBlockHtml && !sel.isHtml
								? '<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="merge-block">' + esc(t('Gabung sebagai 1 Blok Kalimat (<' + (sel.parentBlockTag || 'p') + '> utuh)', 'Merge as 1 Sentence Block (full <' + (sel.parentBlockTag || 'p') + '>)')) + '</button>'
								: (sel.isHtml && state.unmergedBackup
									? '<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="split-block">' + esc(t('Pecah Kembali per Node (Split)', 'Split Back per Node')) + '</button>'
									: '')) +
							'<div>' +
								'<div class="mlbs-le-label" style="margin-bottom:4px;">' +
									'<span>' + esc(t('Terjemahan (' + (curMeta.native || state.editLocale) + ')', 'Translation (' + (curMeta.native || state.editLocale) + ')')) + '</span>' +
									'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="ai-one" ' + (state.aiBusy ? 'disabled' : '') + '>' +
										ICONS.sparkles + '<span>' + esc(state.aiBusy ? t('Memproses...', 'Translating...') : t('Auto AI', 'Auto AI')) + '</span>' +
									'</button>' +
								'</div>' +
								(sel.isSlug
									? '<input id="mlbs-le-draft" type="text" class="mlbs-le-input" dir="' + dir + '" value="' + esc(state.draftText) + '" placeholder="' + esc(t('Ketik slug URL terjemahan...', 'Type translated URL slug...')) + '" />'
									: '<textarea id="mlbs-le-draft" class="mlbs-le-textarea is-autogrow" rows="' + (sel.multiline ? '4' : '2') + '" dir="' + dir + '" placeholder="' + esc(t('Ketik terjemahan manual (kosongkan & simpan untuk kembali ke teks asli)...', 'Type manual translation (clear & save to revert to original)...')) + '">' + esc(state.draftText) + '</textarea>') +
							'</div>' +
							(sel.kind === 'visual_string' && cfg.canGlobal !== false
								? '<label class="mlbs-le-check">' +
									'<input type="checkbox" data-act="toggle-global" ' + (state.draftGlobal ? 'checked' : '') + ' />' +
									'<span>' + esc(t('Terapkan ke seluruh situs (global) - biarkan tidak dicentang agar khusus halaman ini saja', 'Apply site-wide (global) - leave unchecked to scope strictly to this page')) + '</span>' +
								  '</label>'
								: '') +
							'<div class="mlbs-le-help" style="margin:0;font-size:11px;">' + esc(t('Tip: Alt/Option + klik untuk memilih presisi elemen tepat di bawah kursor. Kosongkan lalu Simpan untuk kembali ke teks asli.', 'Tip: Hold Alt/Option + click for exact precision picking. Clear and Save to revert to original text.')) + '</div>' +
							'<div style="display:flex;gap:6px;justify-content:space-between;flex-wrap:wrap;align-items:center;">' +
								(!sel.isHtml && !sel.disableLockTerm && cfg.canLockTerm !== false
									? '<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="lock-term" ' + (state.locking ? 'disabled' : '') + ' title="' + esc(t('Simpan teks asli & tambahkan ke Glosarium agar Auto AI tidak menerjemahkannya', 'Keep original & add to Glossary so Auto AI never translates it')) + '">' + esc(state.locking ? t('Mengunci...', 'Locking...') : t('Kunci Asli', 'Lock Term')) + '</button>'
									: '<span></span>') +
								'<div style="display:flex;gap:6px;">' +
									'<button type="button" class="mlbs-le-btn" data-act="clear-sel">' + esc(t('Tutup item', 'Clear')) + '</button>' +
									'<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="save-item" ' + (state.saving ? 'disabled' : '') + '>' +
										esc(state.saving ? t('Menyimpan...', 'Saving...') : t('Simpan manual (Ctrl+S)', 'Save manual (Ctrl+S)')) +
									'</button>' +
								'</div>' +
							'</div>' +
						'</div>' +
						(sel.linkHref
							? '<div class="mlbs-le-card" style="margin-top:10px;">' +
								'<div class="mlbs-le-label">' +
									'<span class="mlbs-le-badge is-accent">' + esc(t('Link Tujuan (href)', 'Target Link (href)')) + '</span>' +
									'<span class="mlbs-le-badge is-neutral">' + esc(t('Opsional', 'Optional')) + '</span>' +
								'</div>' +
								'<div>' +
									'<div class="mlbs-le-label" style="margin-bottom:4px;"><span>' + esc(t('URL Asli', 'Original URL')) + '</span></div>' +
									'<div class="mlbs-le-srcbox" style="word-break:break-all;">' + esc(sel.linkHref) + '</div>' +
								'</div>' +
								'<div>' +
									'<div class="mlbs-le-label" style="margin-bottom:4px;"><span>' + esc(t('Ganti URL Link (' + (curMeta.native || state.editLocale) + ')', 'Replace Link URL (' + (curMeta.native || state.editLocale) + ')')) + '</span></div>' +
									'<input id="mlbs-le-link-draft" type="url" class="mlbs-le-input" value="' + esc(state.draftLinkUrl) + '" placeholder="' + esc(sel.linkHref) + '" />' +
								'</div>' +
								'<div style="display:flex;justify-content:flex-end;">' +
									'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm mlbs-le-btn-primary" data-act="save-link-url" ' + (state.savingLink ? 'disabled' : '') + '>' +
										esc(state.savingLink ? t('Menyimpan...', 'Saving...') : t('Simpan URL Link', 'Save Link URL')) +
									'</button>' +
								'</div>' +
							  '</div>'
							: '');
				}
			}
		} else {
			var isMetaTab = state.tab === 'meta';
			var regions = [
				{ id: 'all', label: t('Semua', 'All') },
				{ id: 'header', label: t('Header', 'Header') },
				{ id: 'content', label: t('Konten', 'Content') },
				{ id: 'media', label: t('Alt dan form', 'Alt and forms') },
				{ id: 'footer', label: t('Sidebar dan footer', 'Sidebar and footer') },
			];

			bodyHtml =
				(isMetaTab
					? '<div class="mlbs-le-card" style="padding:10px 12px;margin-bottom:2px;">' +
						'<div class="mlbs-le-label" style="margin-bottom:2px;"><span>' + esc(t('Setelan Meta Tag Halaman', 'Page Meta Tags')) + '</span><span class="mlbs-le-badge is-accent">' + metaItems.length + '</span></div>' +
						'<p class="mlbs-le-help" style="margin:0;font-size:11.5px;">' + esc(t('Kelola judul <title>, meta description, Open Graph, dan Twitter Card khusus untuk halaman ini.', 'Manage <title>, meta description, Open Graph, and Twitter Card for this page.')) + '</p>' +
					  '</div>'
					: '') +
				'<div class="mlbs-le-search-wrap">' +
					'<span class="mlbs-le-search-icon">' + ICONS.search + '</span>' +
					'<input id="mlbs-le-search" type="search" class="mlbs-le-input mlbs-le-search-input" value="' + esc(state.search) + '" placeholder="' + esc(isMetaTab ? t('Cari meta tag...', 'Search meta tags...') : t('Cari teks konten halaman...', 'Search page content text...')) + '" />' +
				'</div>' +
				(!isMetaTab
					? '<div class="mlbs-le-pills">' +
						regions.map(function (rg) {
							return '<button type="button" class="mlbs-le-pill ' + (state.filterRegion === rg.id ? 'is-active' : '') + '" data-region="' + rg.id + '">' + esc(rg.label) + '</button>';
						}).join('') +
					  '</div>'
					: '') +
				'<label class="mlbs-le-check"><input type="checkbox" data-act="toggle-untr" ' + (state.onlyUntranslated ? 'checked' : '') + ' /> <span>' + esc(t('Tampilkan yang belum diterjemahkan saja', 'Show untranslated items only')) + '</span></label>' +
				'<div class="mlbs-le-list">' +
					(filtered.length === 0
						? '<div class="mlbs-le-help" style="text-align:center;padding:18px 8px;">' + esc(t('Tidak ada item yang cocok dengan filter.', 'No matching elements found.')) + '</div>'
						: filtered.map(function (it) {
							var isSel = state.selected && state.selected.uid === it.uid;
							var extraTagsHtml = '';
							if (it.hidden) {
								extraTagsHtml += '<span class="mlbs-le-badge is-neutral">' + esc(t('Tersembunyi', 'Hidden')) + '</span>';
							}
							if (it.scope === 'shadow') {
								extraTagsHtml += '<span class="mlbs-le-badge is-neutral">Shadow</span>';
							} else if (it.scope === 'iframe') {
								extraTagsHtml += '<span class="mlbs-le-badge is-neutral">iframe</span>';
							}
							return (
								'<button type="button" class="mlbs-le-item ' + (isSel ? 'is-selected' : '') + '" data-pick-uid="' + esc(it.uid) + '">' +
									'<div class="mlbs-le-item-top">' +
										'<span class="mlbs-le-item-type">' + esc(it.typeLabel) + '</span>' +
										'<span style="display:inline-flex;gap:4px;align-items:center;flex-wrap:wrap;">' +
											extraTagsHtml +
											(it.translated
												? '<span class="mlbs-le-badge is-success">' + ICONS.check + '<span>' + esc(t('Tersimpan', 'Saved')) + '</span></span>'
												: '<span class="mlbs-le-badge is-neutral">' + ICONS.clock + '<span>' + esc(t('Belum', 'Pending')) + '</span></span>') +
										'</span>' +
									'</div>' +
									'<div class="mlbs-le-item-text">' + esc(it.source) + '</div>' +
									(it.translated ? '<div class="mlbs-le-item-tr">→ ' + esc(it.translated) + '</div>' : '') +
								'</button>'
							);
						}).join('')) +
				'</div>';
		}

		var toolbarHtml = (addons.toolbarControls || [])
			.map(function (fn) {
				if (typeof fn !== 'function') return '';
				try {
					return fn({ state: state, cfg: cfg, items: items, targets: targets, curMeta: curMeta, t: t, esc: esc, ICONS: ICONS }) || '';
				} catch (_e) {
					return '';
				}
			})
			.join('');

		sb.innerHTML =
			'<div class="mlbs-le-topbar">' +
				'<div class="mlbs-le-brand">' +
					(safeLogoUrl ? '<img src="' + esc(safeLogoUrl) + '" alt="MultiBasa" />' : '') +
					'<div>' +
						'<div class="mlbs-le-brand-title">MultiBasa Live</div>' +
						'<div class="mlbs-le-brand-sub" title="' + esc(state.pageContext.pageTitle || '') + '">' + esc(state.pageContext.pageTitle || state.pageContext.canonicalPath || '/') + '</div>' +
					'</div>' +
				'</div>' +
				'<a id="mlbs-le-exit-link" class="mlbs-le-btn mlbs-le-btn-sm" href="' + esc(exitHref) + '">' + ICONS.exit + '<span>' + esc(t('Keluar', 'Exit')) + '</span></a>' +
			'</div>' +
			'<div class="mlbs-le-controls">' +
				'<div class="mlbs-le-row">' +
					'<select id="mlbs-le-lang-sel" class="mlbs-le-select" aria-label="' + esc(t('Bahasa target', 'Target language')) + '">' +
						(targets.length === 0 ? '<option value="' + esc(state.editLocale) + '">' + esc(state.editLocale) + '</option>' : '') +
						targets.map(function (loc) {
							var m = (cfg.catalog && cfg.catalog[loc]) || { native: loc };
							return '<option value="' + esc(loc) + '" ' + (loc === state.editLocale ? 'selected' : '') + '>' + esc((m.native || loc) + ' (' + loc + ')') + '</option>';
						}).join('') +
					'</select>' +
					toolbarHtml +
				'</div>' +
				'<div class="mlbs-le-seg">' +
					'<button type="button" class="mlbs-le-seg-btn ' + (state.mode === 'inspect' ? 'is-active' : '') + '" data-act="mode-inspect">' + ICONS.inspect + '<span>' + esc(t('Mode edit visual', 'Visual edit mode')) + '</span></button>' +
					'<button type="button" class="mlbs-le-seg-btn ' + (state.mode === 'browse' ? 'is-active' : '') + '" data-act="mode-browse">' + ICONS.browse + '<span>' + esc(t('Mode navigasi', 'Browse mode')) + '</span></button>' +
				'</div>' +
			'</div>' +
			'<div class="mlbs-le-tabs">' +
				'<button type="button" class="mlbs-le-tab ' + (state.tab === 'editor' ? 'is-active' : '') + '" data-act="tab-editor"><span>' + esc(t('Edit', 'Selected')) + '</span></button>' +
				'<button type="button" class="mlbs-le-tab ' + (state.tab === 'list' ? 'is-active' : '') + '" data-act="tab-list"><span>' + esc(t('Konten', 'Content')) + '</span><span class="mlbs-le-tab-count">' + contentItems.length + '</span></button>' +
				'<button type="button" class="mlbs-le-tab ' + (state.tab === 'meta' ? 'is-active' : '') + '" data-act="tab-meta"><span>' + esc(t('Meta', 'Meta')) + '</span><span class="mlbs-le-tab-count">' + metaItems.length + '</span></button>' +
				'<button type="button" class="mlbs-le-tab ' + (state.tab === 'coverage' ? 'is-active' : '') + '" data-act="tab-coverage"><span>' + esc(t('Cakupan', 'Coverage')) + '</span></button>' +
			'</div>' +
			(function () {
				var trackable = contentItems.filter(function (it) { return it.attr !== 'src' && it.attr !== 'href' && it.attr !== 'bg_image'; });
				var doneCount = trackable.filter(function (it) { return String(it.translated || '').trim() !== ''; }).length;
				var pct = trackable.length > 0 ? Math.round((doneCount / trackable.length) * 100) : 0;
				var extraMediaCount = Math.max(0, contentItems.length - trackable.length);
				var progressLabel = extraMediaCount > 0
					? t('Progres teks (+' + extraMediaCount + ' link/gambar)', 'Text progress (+' + extraMediaCount + ' links/images)')
					: t('Progres halaman', 'Page progress');
				return '<div style="padding:6px 14px 4px;border-bottom:1px solid var(--border);background:var(--surface-muted);">' +
					'<div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text-secondary);margin-bottom:4px;">' +
						'<span>' + esc(progressLabel) + '</span>' +
						'<strong style="color:var(--foreground);font-variant-numeric:tabular-nums;">' + doneCount + '/' + trackable.length + ' (' + pct + '%)</strong>' +
					'</div>' +
					'<div class="mlbs-le-bar" style="height:4px;"><div class="mlbs-le-bar-fill" style="width:' + pct + '%"></div></div>' +
				'</div>';
			})() +
			'<div class="mlbs-le-scroll">' +
				(state.notice ? '<div class="mlbs-le-notice ' + (state.notice.type === 'err' ? 'is-err' : '') + '">' + esc(state.notice.text) + '</div>' : '') +
				addonPanelsHtml +
				bodyHtml +
			'</div>' +
			(state.mediaOpen
				? '<div class="mlbs-le-media-modal" id="mlbs-le-media-modal">' +
					'<div class="mlbs-le-media-dialog">' +
						'<div class="mlbs-le-media-head">' +
							'<strong>' + esc(t('Pilih Gambar Media Library', 'Select Media Library Image')) + '</strong>' +
							'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="close-media" aria-label="' + esc(t('Tutup', 'Close')) + '">' + ICONS.close + '</button>' +
						'</div>' +
						'<div class="mlbs-le-media-bar">' +
							'<input id="mlbs-le-media-search" type="search" class="mlbs-le-input" value="' + esc(state.mediaSearch) + '" placeholder="' + esc(t('Cari nama gambar...', 'Search images...')) + '" />' +
							'<label class="mlbs-le-btn mlbs-le-btn-sm mlbs-le-btn-primary" style="cursor:pointer;white-space:nowrap;">' +
								'<span>' + esc(state.mediaUploading ? t('Mengunggah...', 'Uploading...') : t('+ Upload', '+ Upload')) + '</span>' +
								'<input type="file" accept="image/*" data-act="upload-media" style="display:none;" ' + (state.mediaUploading ? 'disabled' : '') + ' />' +
							'</label>' +
						'</div>' +
						'<div class="mlbs-le-media-body">' +
							(state.mediaLoading
								? '<div class="mlbs-le-help" style="text-align:center;padding:24px;">' + esc(t('Memuat Media Library...', 'Loading Media Library...')) + '</div>'
								: (state.mediaItems.length === 0
									? '<div class="mlbs-le-help" style="text-align:center;padding:24px;">' + esc(t('Tidak ada gambar ditemukan.', 'No images found.')) + '</div>'
									: '<div class="mlbs-le-media-grid">' +
										state.mediaItems.map(function (mi) {
											var safeMediaUrl = safeHttpOrRelUrl(mi.url);
											var safeMediaThumb = safeHttpOrRelUrl(mi.thumb) || safeMediaUrl;
											if (!safeMediaUrl) return '';
											return '<button type="button" class="mlbs-le-media-tile" data-pick-media="' + esc(safeMediaUrl) + '" title="' + esc(mi.title) + '">' +
												'<img src="' + esc(safeMediaThumb) + '" alt="" />' +
												'<span>' + esc(mi.title) + '</span>' +
											'</button>';
										}).join('') +
									  '</div>')) +
						'</div>' +
						((state.mediaTotalPages > 1 || state.mediaHasMore)
							? '<div class="mlbs-le-media-foot">' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="media-prev" ' + (state.mediaPage <= 1 ? 'disabled' : '') + '>' + esc(t('Sebelumnya', 'Prev')) + '</button>' +
								'<span>' + state.mediaPage + ' / ' + state.mediaTotalPages + (state.mediaHasMore ? '+' : '') + '</span>' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="media-next" ' + (!state.mediaHasMore && state.mediaPage >= state.mediaTotalPages ? 'disabled' : '') + '>' + esc(t('Berikutnya', 'Next')) + '</button>' +
							  '</div>'
							: '') +
					'</div>' +
				  '</div>'
				: '');

		bindSidebarEvents(items);

		var nextScrollEl = sb.querySelector('.mlbs-le-scroll');
		if (nextScrollEl && prevScrollTop > 0) {
			nextScrollEl.scrollTop = prevScrollTop;
		}
		if (prevActiveId) {
			var restoredEl = document.getElementById(prevActiveId);
			if (restoredEl && typeof restoredEl.focus === 'function') {
				isRestoringFocus = true;
				try {
					restoredEl.focus({ preventScroll: true });
				} catch (_e) {
					restoredEl.focus();
				}
				if (prevSelStart !== null && typeof restoredEl.setSelectionRange === 'function') {
					try {
						restoredEl.setSelectionRange(prevSelStart, prevSelEnd !== null ? prevSelEnd : prevSelStart);
					} catch (_e2) {}
				}
				isRestoringFocus = false;
			}
		}
	}

	function bindSidebarEvents(items) {
		var sb = document.getElementById('mlbs-le-sidebar');
		if (!sb) return;

		var langSel = document.getElementById('mlbs-le-lang-sel');
		if (langSel) {
			langSel.addEventListener('change', function () {
				switchLocale(langSel.value);
			});
		}

		var draftLinkEl = document.getElementById('mlbs-le-link-draft');
		if (draftLinkEl) {
			draftLinkEl.addEventListener('input', function () {
				state.draftLinkUrl = draftLinkEl.value;
			});
			draftLinkEl.addEventListener('blur', function () {
				if (!isRestoringFocus && pendingBackgroundRender) {
					pendingBackgroundRender = false;
					renderSidebar();
				}
			});
		}

		var draftEl = document.getElementById('mlbs-le-draft');
		if (draftEl) {
			autoGrowTextarea(draftEl);
			draftEl.addEventListener('input', function () {
				state.draftText = draftEl.value;
				autoGrowTextarea(draftEl);
				if (state.selected && state.selected.domId) {
					postToFrame({
						type: 'mlbs:patch-item',
						id: state.selected.domId,
						value: state.draftText,
						fallbackSource: state.selected.source || '',
						matchSource: state.selected.renderedText || state.selected.source || '',
						attr: state.selected.attr || 'text',
						isHtml: Boolean(state.selected.isHtml),
					});
				}
			});
			draftEl.addEventListener('blur', function () {
				if (!isRestoringFocus && pendingBackgroundRender) {
					pendingBackgroundRender = false;
					renderSidebar();
				}
			});
		}

		var searchEl = document.getElementById('mlbs-le-search');
		if (searchEl) {
			searchEl.addEventListener('input', function () {
				var curStart = typeof searchEl.selectionStart === 'number' ? searchEl.selectionStart : searchEl.value.length;
				var curEnd = typeof searchEl.selectionEnd === 'number' ? searchEl.selectionEnd : curStart;
				state.search = searchEl.value;
				renderSidebar();
				var re = document.getElementById('mlbs-le-search');
				if (re) {
					re.focus();
					try { re.setSelectionRange(curStart, curEnd); } catch (_e) {}
				}
			});
		}

		var modalEl = document.getElementById('mlbs-le-media-modal');
		if (modalEl) {
			modalEl.addEventListener('click', function (ev) {
				if (ev.target === modalEl) {
					state.mediaOpen = false;
					renderSidebar();
				}
			});
		}

		sb.querySelectorAll('[data-region]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				state.filterRegion = btn.getAttribute('data-region');
				renderSidebar();
			});
		});

		sb.querySelectorAll('[data-pick-uid]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var uid = btn.getAttribute('data-pick-uid');
				var found = items.find(function (x) { return x.uid === uid; });
				if (found) selectItem(found);
			});
		});

		sb.querySelectorAll('[data-pick-media]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var chosenUrl = btn.getAttribute('data-pick-media') || '';
				if (chosenUrl && state.selected) {
					state.draftText = chosenUrl;
					state.mediaOpen = false;
					if (state.selected.domId) {
						postToFrame({ type: 'mlbs:patch-item', id: state.selected.domId, value: chosenUrl, matchSource: state.selected.source });
					}
					renderSidebar();
				}
			});
		});

		var mediaSearchEl = document.getElementById('mlbs-le-media-search');
		if (mediaSearchEl) {
			mediaSearchEl.addEventListener('input', function () {
				state.mediaSearch = mediaSearchEl.value;
				state.mediaPage = 1;
				state.mediaCursors = {};
				state.mediaHasMore = false;
				if (mediaSearchTimer) {
					clearTimeout(mediaSearchTimer);
				}
				mediaSearchTimer = setTimeout(function () {
					loadMediaLibrary();
				}, 220);
			});
		}

		sb.querySelectorAll('[data-act="upload-media"]').forEach(function (fileInput) {
			fileInput.addEventListener('change', function () {
				if (fileInput.files && fileInput.files[0]) {
					uploadMediaFile(fileInput.files[0]);
				}
			});
		});

		sb.querySelectorAll('[data-act]').forEach(function (el) {
			var act = el.getAttribute('data-act');
			if (el.tagName === 'INPUT' && (el.type === 'checkbox' || el.type === 'file')) {
				if (el.type === 'checkbox') {
					el.addEventListener('change', function () {
						if (act === 'toggle-global') {
							state.draftGlobal = el.checked;
						} else if (act === 'toggle-untr') {
							state.onlyUntranslated = el.checked;
							renderSidebar();
						} else if (act === 'toggle-cov-pseudo') {
							state.coverageIncludePseudo = Boolean(el.checked);
							renderSidebar();
						}
					});
				}
				return;
			}
			el.addEventListener('click', function () {
				var handledAddon = (addons.actionHandlers || []).some(function (fn) {
					return typeof fn === 'function' && fn(act, el, sb, items) === true;
				});
				if (handledAddon) {
					return;
				}
				if (act === 'open-media') {
					state.mediaOpen = true;
					state.mediaPage = 1;
					state.mediaCursors = {};
					state.mediaHasMore = false;
					loadMediaLibrary();
					renderSidebar();
				} else if (act === 'close-media') {
					state.mediaOpen = false;
					renderSidebar();
				} else if (act === 'media-prev' && state.mediaPage > 1) {
					state.mediaPage -= 1;
					loadMediaLibrary();
				} else if (act === 'media-next' && (state.mediaHasMore || state.mediaPage < state.mediaTotalPages)) {
					state.mediaPage += 1;
					loadMediaLibrary();
				} else if (act === 'reset-image' && state.selected) {
					state.draftText = '';
					if (state.selected.domId) {
						postToFrame({
							type: 'mlbs:patch-item',
							id: state.selected.domId,
							value: '',
							fallbackSource: state.selected.source,
							matchSource: state.selected.renderedText || state.selected.source,
							attr: state.selected.attr || 'src',
						});
					}
					renderSidebar();
				} else if (act === 'mode-inspect') {
					state.mode = 'inspect';
					postToFrame({ type: 'mlbs:set-mode', mode: 'inspect' });
					renderSidebar();
				} else if (act === 'mode-browse') {
					state.mode = 'browse';
					postToFrame({ type: 'mlbs:set-mode', mode: 'browse' });
					renderSidebar();
				} else if (act === 'tab-editor') {
					state.tab = 'editor';
					renderSidebar();
				} else if (act === 'tab-list' || act === 'go-list') {
					state.tab = 'list';
					renderSidebar();
				} else if (act === 'tab-meta' || act === 'go-meta') {
					state.tab = 'meta';
					renderSidebar();
				} else if (act === 'tab-coverage' || act === 'go-coverage') {
					state.tab = 'coverage';
					if (!state.coverage && !state.coverageLoading) {
						runCoverageScanRequest();
					} else {
						renderSidebar();
					}
				} else if (act === 'scan-coverage') {
					runCoverageScanRequest();
				} else if (act === 'nav-parent') {
					postToFrame({ type: 'mlbs:select-relative', dir: 'parent' });
				} else if (act === 'nav-child') {
					postToFrame({ type: 'mlbs:select-relative', dir: 'child' });
				} else if (act === 'nav-prev') {
					postToFrame({ type: 'mlbs:select-relative', dir: 'prev' });
				} else if (act === 'nav-next') {
					postToFrame({ type: 'mlbs:select-relative', dir: 'next' });
				} else if (act === 'save-admin-text') {
					var fk = el.getAttribute('data-admin-key');
					var foundAdm = ADMIN_TEXTS_INDEX.find(function (r) { return r && r.fieldKey === fk; });
					if (foundAdm) saveAdminTextOption(foundAdm);
				} else if (act === 'save-item') {
					saveSelectedItem();
				} else if (act === 'save-link-url') {
					saveLinkUrl();
				} else if (act === 'ai-one') {
					aiTranslateSelected();
				} else if (act === 'lock-term') {
					lockSelectedTerm();
				} else if (act === 'prev-untr') {
					jumpUntranslated(-1, items);
				} else if (act === 'next-untr') {
					jumpUntranslated(1, items);
				} else if (act === 'merge-block') {
					toggleMergeBlock(true);
				} else if (act === 'split-block') {
					toggleMergeBlock(false);
				} else if (act === 'clear-sel') {
					if (isDraftDirty()) {
						revertPreviewForSelected();
					}
					state.selected = null;
					state.unsupportedInfo = null;
					state.hiddenHighlightNotice = false;
					state.unmergedBackup = null;
					postToFrame({ type: 'mlbs:clear-selection' });
					renderSidebar();
				}
			});
		});

		sb.querySelectorAll('[data-compat-toggle-inline]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				triggerCompatToggle(btn.getAttribute('data-compat-toggle-inline'), btn.getAttribute('data-compat-vp'));
			});
		});

		sb.querySelectorAll('[data-cov-jump]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var jumpId = btn.getAttribute('data-cov-jump');
				var found = domResolvedById[jumpId] || items.find(function (it) { return it.domId === jumpId; });
				if (found) {
					selectItem(found);
				}
			});
		});
	}

	// Receive DOM scan & point-and-click selection events from preview iframe
	window.addEventListener('message', function (e) {
		if (e.origin !== ORIGIN || !e.data || typeof e.data !== 'object') {
			return;
		}
		var msg = e.data;
		if (msg.type === 'mlbs:scan-result') {
			state.domItems = Array.isArray(msg.items) ? msg.items : [];
			if (msg.selectedId && state.selected) {
				state.selected.domId = String(msg.selectedId);
			}
			if (msg.url) {
				var safePreview = safeHttpOrRelUrl(msg.url);
				if (safePreview) {
					try {
						var pu = new URL(safePreview, ORIGIN);
						pu.searchParams.set('mlbs_live_preview', '1');
						state.previewUrl = pu.toString();
					} catch (_e) {
						state.previewUrl = safePreview;
					}
				}
			}
			if (msg.pageContext) {
				var changedPage = msg.pageContext.pageKey && msg.pageContext.pageKey !== state.pageContext.pageKey;
				var changedLocale = false;
				var frameLoc = String(msg.pageContext.currentLocale || '');
				var targetsArr = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
				if (frameLoc && frameLoc !== state.editLocale && targetsArr.indexOf(frameLoc) !== -1) {
					state.editLocale = frameLoc;
					changedLocale = true;
				}
				state.pageContext = msg.pageContext;
				if (msg.pageContext.languageUrls && typeof msg.pageContext.languageUrls === 'object') {
					cfg.languageUrls = msg.pageContext.languageUrls;
				}
				if (msg.pageContext.currentUrl) {
					cfg.exitUrl = msg.pageContext.currentUrl;
					var exitLinkEl = document.getElementById('mlbs-le-exit-link');
					if (exitLinkEl) {
						exitLinkEl.href = safeHttpOrRelUrl(msg.pageContext.currentUrl) || '/';
					}
				}
				var pill = document.getElementById('mlbs-le-url-pill');
				if (pill && msg.pageContext.currentUrl) {
					pill.textContent = msg.pageContext.currentUrl;
				}
				var defUrl = msg.pageContext.defaultUrl || (cfg.languageUrls && cfg.languageUrls[cfg.defaultLocale]);
				if (defUrl) {
					loadDefaultLanguageSnapshot(defUrl);
				}
				if (changedPage || changedLocale) {
					state.selected = null;
					state.unmergedBackup = null;
					state.coverage = null;
					loadContext();
				}
			}
			postToFrame({ type: 'mlbs:set-mode', mode: state.mode });
			scheduleSidebarRender(false);
		} else if (msg.type === 'mlbs:shortcut-save') {
			if (state.selected && !state.saving) {
				saveSelectedItem();
			}
		} else if (msg.type === 'mlbs:dynamic-item-added' && msg.item) {
			var exists = state.domItems.some(function (it) { return it.id === msg.item.id; });
			if (!exists) {
				state.domItems.push(msg.item);
				scheduleSidebarRender(false);
			}
		} else if (msg.type === 'mlbs:element-selected' && msg.item) {
			var all = buildUnifiedItems();
			var clicked = msg.item;
			var clickedSrcNorm = normalizeTextStr(clicked.source || '');
			var clickedCurNorm = normalizeTextStr(clicked.current || clicked.source || '');
			var byId = domResolvedById[clicked.id] || all.find(function (it) { return it.domId === clicked.id; });
			var matched = null;
			if (byId) {
				var byIdRen = normalizeTextStr(byId.renderedText || '');
				var byIdSrc = normalizeTextStr(byId.source || '');
				if ((clickedSrcNorm && (byIdSrc === clickedSrcNorm || byIdRen === clickedSrcNorm)) ||
					(clickedCurNorm && (byIdRen === clickedCurNorm || byIdSrc === clickedCurNorm))) {
					matched = byId;
				}
			}
			if (!matched) {
				var clickedRegion = clicked.region === 'sidebar' ? 'footer' : (clicked.region || 'content');
				var clickedNorm = clickedSrcNorm;
				var dupMatch = all.find(function (it) {
					return it.renderedText === clickedNorm && it.region === clickedRegion && it.attr === (clicked.attr || 'text');
				}) || all.find(function (it) {
					return it.renderedText === clickedNorm && it.attr === (clicked.attr || 'text');
				}) || all.find(function (it) {
					return it.renderedText === clickedNorm;
				});
				if (dupMatch) {
					matched = Object.assign({}, dupMatch, {
						domId: clicked.id,
						linkHref: clicked.linkHref || '',
						hasInlineSiblings: Boolean(clicked.hasInlineSiblings),
						parentBlockTag: clicked.parentBlockTag || '',
						parentBlockHtml: clicked.parentBlockHtml || '',
						parentBlockText: clicked.parentBlockText || '',
						breadcrumb: Array.isArray(clicked.breadcrumb) ? clicked.breadcrumb : [],
						hidden: Boolean(clicked.hidden),
						scope: clicked.scope || dupMatch.scope || 'light',
					});
				}
			} else {
				matched = Object.assign({}, matched, {
					linkHref: clicked.linkHref || matched.linkHref || '',
					hasInlineSiblings: Boolean(clicked.hasInlineSiblings),
					parentBlockTag: clicked.parentBlockTag || '',
					parentBlockHtml: clicked.parentBlockHtml || '',
					parentBlockText: clicked.parentBlockText || '',
					breadcrumb: Array.isArray(clicked.breadcrumb) ? clicked.breadcrumb : [],
					hidden: Boolean(clicked.hidden),
					scope: clicked.scope || matched.scope || 'light',
				});
			}
			if (!matched) {
				var rawSrc = normalizeTextStr(clicked.source || '');
				matched = {
					uid: 'dom:' + clicked.id,
					domId: clicked.id,
					kind: 'visual_string',
					fieldKey: '',
					region: clicked.region || 'content',
					typeLabel: clicked.typeLabel || 'Teks Halaman',
					attr: clicked.attr || 'text',
					source: rawSrc,
					translated: resolveFromMap(state.contextData && state.contextData.visual_map, rawSrc) || '',
					linkHref: clicked.linkHref || '',
					hasInlineSiblings: Boolean(clicked.hasInlineSiblings),
					parentBlockTag: clicked.parentBlockTag || '',
					parentBlockHtml: clicked.parentBlockHtml || '',
					parentBlockText: clicked.parentBlockText || '',
					breadcrumb: Array.isArray(clicked.breadcrumb) ? clicked.breadcrumb : [],
					hidden: Boolean(clicked.hidden),
					scope: clicked.scope || 'light',
					multiline: rawSrc.length > 90,
					isGlobal: false,
				};
			}
			selectItem(matched, { fromPreview: true });
		} else if (msg.type === 'mlbs:element-unsupported') {
			state.unsupportedInfo = {
				reason: msg.reason || 'no-text',
				rule: msg.rule || '',
				tag: msg.tag || '',
				breadcrumb: Array.isArray(msg.breadcrumb) ? msg.breadcrumb : [],
			};
			state.tab = 'editor';
			renderSidebar();
		} else if (msg.type === 'mlbs:highlight-result') {
			state.hiddenHighlightNotice = !msg.visible && !msg.isMeta;
			scheduleSidebarRender(false);
		} else if (msg.type === 'mlbs:coverage-result') {
			state.coverage = msg;
			state.coverageLoading = false;
			renderSidebar();
		} else if (msg.type === 'mlbs:compat-toggle-result') {
			state.notice = msg.ok
				? { type: 'ok', text: t('Panel/menu berhasil dibuka dan dipindai ulang.', 'Panel/menu opened and rescanned.') }
				: { type: 'err', text: t('Tombol pembuka tidak ditemukan pada halaman ini. Gunakan Mode navigasi untuk membukanya manual.', 'Toggle trigger not found on this page. Use Browse mode to open it manually.') };
			renderSidebar();
		}
	});

	// Cmd+S / Ctrl+S shortcut for instant manual save, plus Escape to close Media Modal
	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && state.mediaOpen) {
			e.preventDefault();
			state.mediaOpen = false;
			renderSidebar();
			return;
		}
		if ((e.metaKey || e.ctrlKey) && String(e.key || '').toLowerCase() === 's') {
			if (document.activeElement && document.activeElement.id === 'mlbs-le-link-draft' && state.selected && state.selected.linkHref && !state.savingLink) {
				e.preventDefault();
				saveLinkUrl();
			} else if (state.selected && !state.saving) {
				e.preventDefault();
				saveSelectedItem();
			}
		}
	});

	window.mlbsLiveEditor = {
		registerToolbarControl: function (fn) { addons.toolbarControls.push(fn); },
		registerSidebarPanel: function (fn) { addons.sidebarPanels.push(fn); },
		registerItemSource: function (fn) { addons.itemSources.push(fn); },
		registerTranslatePayload: function (fn) { addons.translatePayloadMappers.push(fn); },
		registerActionHandler: function (fn) { addons.actionHandlers.push(fn); },
		getState: function () { return state; },
		setState: function (patch) { Object.assign(state, patch || {}); },
		getConfig: function () { return cfg; },
		apiFetch: apiFetch,
		buildUnifiedItems: buildUnifiedItems,
		loadContext: loadContext,
		reloadPreview: reloadPreviewIframe,
		renderSidebar: renderSidebar,
		t: t,
		esc: esc,
		ICONS: ICONS,
		ORIGIN: ORIGIN,
	};

	mountShell();
	renderSidebar();
	loadContext();
	if (cfg.languageUrls && cfg.languageUrls[cfg.defaultLocale]) {
		loadDefaultLanguageSnapshot(cfg.languageUrls[cfg.defaultLocale]);
	}
})();
