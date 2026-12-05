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
			return res.json().catch(function () {
				return {};
			}).then(function (data) {
				if (!res.ok) {
					throw new Error(data.message || ('HTTP ' + res.status));
				}
				return data;
			});
		});
	}

	var state = {
		editLocale: cfg.editLocale || (cfg.targetLocales && cfg.targetLocales[0]) || cfg.defaultLocale || 'en_US',
		mode: 'inspect', // inspect | browse
		viewport: 'desktop', // desktop | tablet | mobile
		tab: 'editor', // editor | list
		filterRegion: 'all', // all | meta | header | content | media | footer
		search: '',
		onlyUntranslated: false,
		pageContext: cfg.pageContext || { postId: 0, termId: 0, pageKey: 'u0', pageTitle: '', currentUrl: '' },
		previewUrl: cfg.previewUrl || '',
		contextData: {
			post_fields: [],
			elementor_fields: [],
			seo_fields: [],
			site_fields: [],
			visual_map: {},
			visual_rows: [],
			reverse_map: {},
		},
		domItems: [],
		defaultDomBuckets: {}, // { 'region|attr': [text1, text2, ...] } from default-language page HTML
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
		notice: null,
		autoOpen: false,
		autoRunning: false,
		autoProgressText: '',
		autoProgressPct: 0,
		autoLangMode: 'current', // current | all
		autoScopes: {
			content: true,
			seo: true,
			visual: true,
			comments: true,
			site: true,
			globalSharedUi: true,
			overwrite: false,
		},
	};

	var iframeEl = null;

	function postToFrame(payload) {
		if (iframeEl && iframeEl.contentWindow) {
			iframeEl.contentWindow.postMessage(payload, ORIGIN);
		}
	}

	function detectRegionOnNode(el) {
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

	function extractDefaultDomBuckets(htmlStr) {
		var buckets = {};
		function isMeaningfulStr(str) {
			var s = String(str || '').replace(/\s+/g, ' ').trim();
			if (!s) return false;
			try {
				if (/[\p{L}\p{N}]/u.test(s)) return true;
			} catch (_e) {
				if (/[a-zA-Z0-9\u00C0-\u024F\u4e00-\u9fa5\u3040-\u309f\u30a0-\u30ff\uac00-\ud7af\u0600-\u06FF]/i.test(s)) return true;
			}
			return s.length >= 2 && !/^[\s.,:;!?@#$%^&*()_+=\-\/\\|<>~`'"•·–—[\]{}]+$/.test(s);
		}
		function pushBucket(region, attr, val) {
			var s = String(val || '').replace(/\s+/g, ' ').trim();
			if (!isMeaningfulStr(s)) return;
			var key = region + '|' + attr;
			if (!buckets[key]) buckets[key] = [];
			buckets[key].push(s);
		}
		try {
			var doc = new DOMParser().parseFromString(htmlStr, 'text/html');
			if (doc.title) pushBucket('meta', 'document_title', doc.title);
			['meta[name="description"]', 'meta[name="keywords"]', 'meta[property="og:title"]', 'meta[property="og:description"]', 'meta[property="og:site_name"]', 'meta[name="twitter:title"], meta[property="twitter:title"]', 'meta[name="twitter:description"], meta[property="twitter:description"]'].forEach(function (sel) {
				var m = doc.querySelector(sel);
				if (m && m.getAttribute('content')) pushBucket('meta', 'content', m.getAttribute('content'));
			});
			if (doc.body) {
				var skipTags = { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, CODE: 1, PRE: 1, SVG: 1, IFRAME: 1, TEMPLATE: 1 };
				var walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_TEXT, {
					acceptNode: function (node) {
						var p = node.parentElement;
						if (!p || skipTags[p.tagName]) return NodeFilter.FILTER_REJECT;
						if (p.closest('#wpadminbar, .mlbs-switcher')) return NodeFilter.FILTER_REJECT;
						if (!isMeaningfulStr(node.nodeValue)) return NodeFilter.FILTER_REJECT;
						return NodeFilter.FILTER_ACCEPT;
					},
				});
				var tn;
				while ((tn = walker.nextNode())) {
					pushBucket(detectRegionOnNode(tn.parentElement), 'text', tn.nodeValue);
				}
				doc.body.querySelectorAll('img, a[href], input, textarea, button, select, option, [aria-label], [title]').forEach(function (el) {
					if (el.closest('#wpadminbar, .mlbs-switcher')) return;
					var tag = el.tagName.toLowerCase();
					var reg = detectRegionOnNode(el);
					if (tag === 'img') {
						var dImg = (el.getAttribute('data-orig-src') || el.getAttribute('data-litespeed-src') || el.getAttribute('data-lazy-src') || el.getAttribute('data-src') || el.getAttribute('src') || '').trim();
						if (dImg && dImg.indexOf('data:image/svg+xml') !== 0) pushBucket('media', 'src', dImg);
						if (el.getAttribute('alt')) pushBucket('media', 'alt', el.getAttribute('alt'));
						if (el.getAttribute('title')) pushBucket('media', 'title', el.getAttribute('title'));
					} else if (tag === 'a') {
						var dHref = (el.getAttribute('href') || '').trim();
						if (dHref && dHref !== '#' && dHref.indexOf('javascript:') !== 0) {
							try {
								var du = new URL(dHref, ORIGIN);
								du.searchParams.delete('mlbs_live_preview');
								du.searchParams.delete('mlbs_live_editor');
								dHref = du.toString();
							} catch (_e) {}
							pushBucket(reg === 'header' || reg === 'footer' ? reg : 'content', 'href', dHref);
						}
					} else if (tag === 'option') {
						if (el.textContent) pushBucket('media', 'text', el.textContent);
					} else if (tag === 'input' || tag === 'textarea') {
						if (el.getAttribute('placeholder')) pushBucket('media', 'placeholder', el.getAttribute('placeholder'));
						if (tag === 'input' && ['submit', 'button', 'reset'].indexOf((el.type || '').toLowerCase()) !== -1 && el.value) {
							pushBucket(reg === 'header' || reg === 'footer' ? reg : 'media', 'value', el.value);
						}
					}
					if (el.getAttribute('aria-label')) {
						pushBucket(reg === 'header' || reg === 'footer' ? reg : 'media', 'aria-label', el.getAttribute('aria-label'));
					}
					if (tag !== 'img' && el.getAttribute('title')) {
						pushBucket(reg === 'header' || reg === 'footer' ? reg : 'media', 'title', el.getAttribute('title'));
					}
				});
			}
		} catch (_e) {}
		return buckets;
	}

	function refreshSelectedFromFreshItems() {
		if (!state.selected) return;
		var items = buildUnifiedItems();
		var updated = items.find(function (it) { return it.uid === state.selected.uid; });
		if (updated) {
			var wasPristine = state.draftText === (state.selected.translated || '');
			state.selected = Object.assign({}, state.selected, updated);
			if (wasPristine && updated.translated) {
				state.draftText = updated.translated;
			}
		}
	}

	function loadDefaultLanguageSnapshot(defaultUrl) {
		if (!defaultUrl || defaultUrl === state.defaultSnapshotUrl) return;
		state.defaultSnapshotUrl = defaultUrl;
		var clean = new URL(defaultUrl, ORIGIN);
		clean.searchParams.delete('mlbs_live_editor');
		clean.searchParams.delete('mlbs_live_preview');
		fetch(clean.toString(), { credentials: 'same-origin' })
			.then(function (r) { return r.ok ? r.text() : ''; })
			.then(function (html) {
				if (html) {
					state.defaultDomBuckets = extractDefaultDomBuckets(html);
					refreshSelectedFromFreshItems();
					renderSidebar();
				}
			})
			.catch(function () {});
	}

	function buildUnifiedItems() {
		var list = [];
		var ctx = state.contextData || {};

		// 1. Structured Post / Page / Product Fields
		(ctx.post_fields || []).forEach(function (f) {
			if (!String(f.source || '').trim() && !String(f.translated || '').trim()) return;
			list.push({
				uid: 'post:' + f.key,
				kind: 'post_field',
				objectId: state.pageContext.postId || 0,
				fieldKey: f.key,
				region: f.key === 'slug' ? 'meta' : 'content',
				typeLabel: f.label || f.key,
				source: f.source || '',
				translated: f.translated || '',
				multiline: Boolean(f.multiline),
				isSlug: f.key === 'slug',
				isManual: Boolean(f.is_manual),
			});
		});

		// 2. Elementor v3/v4 Blocks
		(ctx.elementor_fields || []).forEach(function (ef) {
			list.push({
				uid: 'el:' + ef.path,
				kind: 'elementor',
				objectId: state.pageContext.postId || 0,
				fieldKey: ef.path,
				region: 'content',
				typeLabel: ef.label || 'Blok Elementor',
				source: ef.source || '',
				translated: ef.translated || '',
				multiline: true,
				isSlug: false,
				isManual: false,
			});
		});

		// 3. SEO & Head Meta Fields
		(ctx.seo_fields || []).forEach(function (sf) {
			if (!String(sf.source || '').trim() && !String(sf.translated || '').trim()) return;
			list.push({
				uid: 'seo:' + sf.key,
				kind: 'seo',
				objectId: state.pageContext.postId || 0,
				fieldKey: sf.key,
				region: 'meta',
				typeLabel: 'SEO · ' + (sf.label || sf.key),
				source: sf.source || '',
				translated: sf.translated || '',
				multiline: Boolean(sf.multiline),
				isSlug: false,
				isManual: Boolean(sf.is_manual),
			});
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
				source: stf.source || '',
				translated: stf.translated || '',
				multiline: false,
				isSlug: false,
				isManual: Boolean(stf.is_manual),
			});
		});

		// 5. ALL Scanned Rendered DOM Elements: ALWAYS resolved back to true Default Language (`source_locale`)!
		var visualMap = ctx.visual_map || {};
		var reverseMap = ctx.reverse_map || {};
		var gettextRev = (state.pageContext && state.pageContext.gettextReverse) || {};
		var seenDomKeys = {};
		var bucketCursor = {};

		(state.domItems || []).forEach(function (d) {
			var rendered = String(d.source || '').replace(/\s+/g, ' ').trim();
			if (!rendered) return;

			var bKey = (d.region || 'content') + '|' + (d.attr || 'text');
			var bIdx = bucketCursor[bKey] || 0;
			bucketCursor[bKey] = bIdx + 1;

			var dedupeKey = d.region + '|' + d.attr + '|' + rendered;
			if (seenDomKeys[dedupeKey]) return;
			seenDomKeys[dedupeKey] = true;

			// 3-Layer Source Resolution (strictly pulls original text from Default Language, NEVER the active target locale!)
			var trueSource = rendered;
			var currentTr = '';
			var resolvedKind = 'visual_string';
			var resolvedObjId = 0;
			var resolvedFieldKey = '';
			var isGlobal = false;
			var isManual = false;

			// Layer 1: Exact DB reverse lookup (Posts, Products, Terms, Comments, Elementor, Site, SEO, saved visual_string)
			var revHit = reverseMap[rendered];
			if (revHit && revHit.source) {
				trueSource = revHit.source;
				currentTr = revHit.translated || rendered;
				resolvedKind = revHit.kind || 'visual_string';
				resolvedObjId = Number(revHit.object_id || 0);
				resolvedFieldKey = revHit.field_key || '';
				isGlobal = Boolean(revHit.is_global);
				isManual = Boolean(revHit.is_manual);
			} else if (gettextRev[rendered]) {
				// Layer 2: WP Core / WooCommerce / Theme / Plugin `.mo` gettext reverse map
				trueSource = gettextRev[rendered];
				currentTr = visualMap[trueSource] || rendered;
				isManual = Boolean(visualMap[trueSource]);
			} else if (visualMap[rendered]) {
				// Already matched as default source text with a saved visual translation
				trueSource = rendered;
				currentTr = visualMap[rendered];
				isManual = true;
			} else {
				// Layer 3: Structural pair against the rendered Default Language (`source_locale`) page snapshot
				var defBucket = state.defaultDomBuckets[bKey] || [];
				if (d.attr === 'src' || d.attr === 'href') {
					trueSource = defBucket[bIdx] || rendered;
					currentTr = visualMap[trueSource] || visualMap[rendered] || '';
					isManual = Boolean(currentTr);
				} else if (defBucket[bIdx] && defBucket[bIdx] !== rendered) {
					trueSource = defBucket[bIdx];
					currentTr = visualMap[trueSource] || rendered;
					isManual = Boolean(visualMap[trueSource]);
				}
			}

			var mappedRegion = d.region === 'sidebar' ? 'footer' : d.region;
			list.push({
				uid: 'dom:' + d.id,
				domId: d.id,
				kind: resolvedKind,
				objectId: resolvedObjId,
				fieldKey: resolvedFieldKey,
				region: mappedRegion,
				typeLabel: d.typeLabel || 'Teks Halaman',
				attr: d.attr || 'text',
				renderedText: rendered,
				source: trueSource,
				translated: currentTr,
				multiline: trueSource.length > 90,
				isSlug: false,
				isGlobal: isGlobal,
				isManual: isManual,
			});
		});

		// Link structured items (el:*, post:*, site:*) to their rendered domId so clicking them in "Semua elemen" highlights & live-patches the preview
		var domByText = {};
		list.forEach(function (it) {
			if (!it.domId) return;
			if (it.source && !domByText[it.source]) domByText[it.source] = it.domId;
			if (it.renderedText && !domByText[it.renderedText]) domByText[it.renderedText] = it.domId;
		});
		list.forEach(function (it) {
			if (it.domId) return;
			var plainSrc = String(it.source || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
			var plainTr = String(it.translated || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
			if (plainTr && domByText[plainTr]) {
				it.domId = domByText[plainTr];
			} else if (plainSrc && domByText[plainSrc]) {
				it.domId = domByText[plainSrc];
			}
		});

		return list;
	}

	function loadMediaLibrary() {
		state.mediaLoading = true;
		renderSidebar();
		var qs = new URLSearchParams({
			search: state.mediaSearch || '',
			page: String(state.mediaPage || 1),
		}).toString();
		apiFetch('/live-editor/media?' + qs)
			.then(function (res) {
				state.mediaLoading = false;
				state.mediaItems = Array.isArray(res.items) ? res.items : [];
				state.mediaTotalPages = Number(res.total_pages || 1);
				renderSidebar();
			})
			.catch(function (err) {
				state.mediaLoading = false;
				state.notice = { type: 'err', text: err.message || t('Gagal memuat Media Library.', 'Failed to load Media Library.') };
				renderSidebar();
			});
	}

	function uploadMediaFile(file) {
		if (!file || state.mediaUploading) return;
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
				return res.json().catch(function () { return {}; }).then(function (data) {
					if (!res.ok) throw new Error(data.message || ('HTTP ' + res.status));
					return data;
				});
			})
			.then(function (res) {
				state.mediaUploading = false;
				if (res.item && res.item.url && state.selected) {
					state.draftText = res.item.url;
					state.mediaOpen = false;
					if (state.selected.domId) {
						postToFrame({ type: 'mlbs:patch-item', id: state.selected.domId, value: res.item.url, matchSource: state.selected.source });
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

	function selectItem(item) {
		if (item && item.linkHref) {
			var resolvedLink = resolveLinkHrefState(item.linkHref);
			item = Object.assign({}, item, { linkHref: resolvedLink.origHref });
			state.draftLinkUrl = resolvedLink.draftUrl;
		} else {
			state.draftLinkUrl = '';
		}
		state.selected = item;
		state.unmergedBackup = null;
		state.draftText = item ? (item.translated || '') : '';
		state.draftGlobal = Boolean(item && item.isGlobal);
		state.tab = 'editor';
		state.notice = null;
		renderSidebar();
		if (item && item.domId) {
			postToFrame({ type: 'mlbs:highlight-item', id: item.domId });
		}
	}

	function loadContext() {
		var p = state.pageContext || {};
		var qs = new URLSearchParams({
			post_id: String(p.postId || 0),
			term_id: String(p.termId || 0),
			page_key: String(p.pageKey || ''),
			locale: state.editLocale,
			url: p.currentUrl || '',
		}).toString();

		apiFetch('/live-editor/context?' + qs)
			.then(function (res) {
				state.contextData = res || {};
				if (res.page_key) {
					state.pageContext.pageKey = res.page_key;
				}
				refreshSelectedFromFreshItems();
				renderSidebar();
			})
			.catch(function (err) {
				state.notice = { type: 'err', text: err.message || t('Gagal memuat data halaman.', 'Failed to load page context.') };
				renderSidebar();
			});
	}

	function switchLocale(nextLocale) {
		if (!nextLocale || nextLocale === state.editLocale) return;
		state.editLocale = nextLocale;
		state.selected = null;
		state.notice = null;
		var baseUrl = (cfg.languageUrls && cfg.languageUrls[nextLocale]) || cfg.exitUrl || window.location.href;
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

	function saveSelectedItem() {
		if (!state.selected || state.saving) return;
		var item = state.selected;
		state.saving = true;
		state.notice = null;
		renderSidebar();

		apiFetch('/live-editor/save', {
			method: 'POST',
			body: {
				kind: item.kind,
				locale: state.editLocale,
				post_id: state.pageContext.postId || 0,
				object_id: item.objectId || state.pageContext.postId || 0,
				page_key: state.pageContext.pageKey || '',
				field_key: item.fieldKey || '',
				source_text: item.source || '',
				translated_text: state.draftText,
				is_image: item.attr === 'src' || item.attr === 'bg_image',
				is_url: item.attr === 'href',
				is_html: Boolean(item.isHtml),
				is_global: item.kind === 'visual_string' ? Boolean(state.draftGlobal) : false,
			},
		})
			.then(function (res) {
				state.saving = false;
				var savedVal = res.translated_text != null ? res.translated_text : state.draftText;
				item.translated = savedVal;
				state.draftText = savedVal;
				if (item.kind === 'visual_string' && item.source && state.contextData) {
					state.contextData.visual_map = state.contextData.visual_map || {};
					if (String(savedVal).trim() === '') {
						delete state.contextData.visual_map[item.source];
					} else {
						state.contextData.visual_map[item.source] = savedVal;
					}
				}
				if (item.domId) {
					postToFrame({ type: 'mlbs:patch-item', id: item.domId, value: savedVal, matchSource: item.renderedText || item.source, isHtml: Boolean(item.isHtml) });
				}
				state.notice = {
					type: 'ok',
					text: t('Terjemahan tersimpan & dikunci manual untuk halaman ini.', 'Translation saved & locked manually for this page.'),
				};
				loadContext();
			})
			.catch(function (err) {
				state.saving = false;
				state.notice = { type: 'err', text: err.message || t('Gagal menyimpan.', 'Failed to save.') };
				renderSidebar();
			});
	}

	function saveLinkUrl() {
		if (!state.selected || !state.selected.linkHref || state.savingLink) return;
		var origHref = state.selected.linkHref;
		var nextHref = String(state.draftLinkUrl || '').trim();
		state.savingLink = true;
		state.notice = null;
		renderSidebar();

		apiFetch('/live-editor/save', {
			method: 'POST',
			body: {
				kind: 'visual_string',
				locale: state.editLocale,
				post_id: state.pageContext.postId || 0,
				page_key: state.pageContext.pageKey || '',
				source_text: origHref,
				translated_text: nextHref,
				is_url: true,
				is_global: Boolean(state.draftGlobal),
			},
		})
			.then(function (res) {
				state.savingLink = false;
				var savedHref = res.translated_text != null ? res.translated_text : nextHref;
				state.draftLinkUrl = savedHref;
				if (state.contextData) {
					state.contextData.visual_map = state.contextData.visual_map || {};
					if (String(savedHref).trim() === '') {
						delete state.contextData.visual_map[origHref];
					} else {
						state.contextData.visual_map[origHref] = savedHref;
					}
				}
				postToFrame({ type: 'mlbs:patch-link', origHref: origHref, value: savedHref });
				state.notice = {
					type: 'ok',
					text: t('URL Link tersimpan untuk bahasa ini.', 'Link URL saved for this language.'),
				};
				loadContext();
			})
			.catch(function (err) {
				state.savingLink = false;
				state.notice = { type: 'err', text: err.message || t('Gagal menyimpan URL link.', 'Failed to save link URL.') };
				renderSidebar();
			});
	}

	function aiTranslateSelected() {
		if (!state.selected || state.aiBusy) return;
		var item = state.selected;
		if (!String(item.source || '').trim()) return;
		state.aiBusy = true;
		state.notice = null;
		renderSidebar();

		apiFetch('/live-editor/translate-string', {
			method: 'POST',
			body: {
				text: item.source,
				locale: state.editLocale,
				is_slug: Boolean(item.isSlug),
				is_html: Boolean(item.isHtml),
			},
		})
			.then(function (res) {
				state.aiBusy = false;
				if (res.translated_text) {
					state.draftText = res.translated_text;
					if (item.domId) {
						postToFrame({ type: 'mlbs:patch-item', id: item.domId, value: res.translated_text, matchSource: item.source, isHtml: Boolean(item.isHtml) });
					}
					state.notice = { type: 'ok', text: t('Hasil AI dimuat ke editor. Klik Simpan untuk mengunci perubahan.', 'AI suggestion loaded. Click Save to persist.') };
				}
				renderSidebar();
			})
			.catch(function (err) {
				state.aiBusy = false;
				state.notice = { type: 'err', text: err.message || t('Gagal menerjemahkan via AI.', 'AI translation failed.') };
				renderSidebar();
			});
	}

	function lockSelectedTerm() {
		if (!state.selected || state.locking) return;
		var item = state.selected;
		var srcText = String(item.source || '').trim();
		if (!srcText) return;
		state.locking = true;
		state.notice = null;
		renderSidebar();

		apiFetch('/live-editor/lock-term', {
			method: 'POST',
			body: {
				source_text: srcText,
				locale: state.editLocale,
				post_id: state.pageContext.postId || 0,
				page_key: state.pageContext.pageKey || '',
				is_global: Boolean(state.draftGlobal),
			},
		})
			.then(function (res) {
				state.locking = false;
				var lockedVal = res.translated_text || srcText;
				item.translated = lockedVal;
				state.draftText = lockedVal;
				if (state.contextData) {
					state.contextData.visual_map = state.contextData.visual_map || {};
					state.contextData.visual_map[srcText] = lockedVal;
				}
				if (item.domId) {
					postToFrame({ type: 'mlbs:patch-item', id: item.domId, value: lockedVal, matchSource: item.renderedText || srcText });
				}
				state.notice = {
					type: 'ok',
					text: t('Teks dikunci asli & masuk Glosarium agar Auto AI tidak mengubahnya.', 'Locked original text & added to Glossary so Auto AI skips it.'),
				};
				loadContext();
			})
			.catch(function (err) {
				state.locking = false;
				state.notice = { type: 'err', text: err.message || t('Gagal mengunci teks.', 'Failed to lock term.') };
				renderSidebar();
			});
	}

	function jumpUntranslated(direction, allItems) {
		var wantMeta = (state.selected && state.selected.region === 'meta') || state.tab === 'meta';
		var pool = (allItems || buildUnifiedItems()).filter(function (it) {
			if (wantMeta) {
				return it.region === 'meta' && String(it.translated || '').trim() === '';
			}
			return it.region !== 'meta' && it.attr !== 'src' && it.attr !== 'href' && it.attr !== 'bg_image' && String(it.translated || '').trim() === '';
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
			var blockSrc = item.parentBlockHtml;
			var existingTr = (state.contextData.visual_map && state.contextData.visual_map[blockSrc]) || '';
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
			selectItem(state.unmergedBackup);
		}
	}

	function runAutoTranslateBuilder() {
		if (state.autoRunning) return;
		var targetLocales = state.autoLangMode === 'all' && Array.isArray(cfg.targetLocales) && cfg.targetLocales.length > 0
			? cfg.targetLocales.slice()
			: [state.editLocale];

		var isAllLangs = state.autoLangMode === 'all' && targetLocales.length > 1;
		var seenVisual = {};
		var sharedSet = {};
		var visualList = state.autoScopes.visual
			? buildUnifiedItems()
				.filter(function (it) {
					if (it.kind !== 'visual_string') return false;
					if (it.attr === 'src' || it.attr === 'href' || it.attr === 'bg_image') return false;
					if (!isAllLangs && !state.autoScopes.overwrite && it.translated) return false;
					if (!it.source || seenVisual[it.source]) return false;
					seenVisual[it.source] = true;
					if (it.region === 'header' || it.region === 'footer' || it.region === 'media') {
						sharedSet[it.source] = true;
					}
					return true;
				})
				.map(function (it) { return it.source; })
			: [];

		// Split visual strings into safe 60-item batches so even huge Elementor pages translate 100% without server timeouts
		var visualChunks = [];
		for (var vc = 0; vc < visualList.length; vc += 60) {
			visualChunks.push(visualList.slice(vc, vc + 60));
		}
		if (visualChunks.length === 0) {
			visualChunks.push([]);
		}

		state.autoRunning = true;
		state.autoProgressPct = 8;
		state.notice = null;
		renderSidebar();

		var totalSteps = targetLocales.length * visualChunks.length;
		var completedSteps = 0;
		var idx = 0;
		var chunkIdx = 0;
		var okCount = 0;
		var errMsgs = [];

		function nextStep() {
			if (idx >= targetLocales.length) {
				state.autoRunning = false;
				state.autoProgressPct = 100;
				state.autoOpen = false;
				if (errMsgs.length === 0) {
					state.notice = {
						type: 'ok',
						text: t('Auto Translate Halaman selesai untuk ' + okCount + ' bahasa! Memuat ulang pratinjau...', 'Auto Translate Page completed for ' + okCount + ' language(s)! Refreshing preview...'),
					};
				} else {
					state.notice = { type: 'err', text: errMsgs.join(' | ') };
				}
				loadContext();
				if (iframeEl) {
					var reloadUrl = new URL(iframeEl.src || state.previewUrl, ORIGIN);
					reloadUrl.searchParams.set('mlbs_live_preview', '1');
					reloadUrl.searchParams.set('_mlbs_r', String(Date.now()));
					iframeEl.src = reloadUrl.toString();
				}
				renderSidebar();
				return;
			}

			var loc = targetLocales[idx];
			var nativeName = (cfg.catalog && cfg.catalog[loc] && cfg.catalog[loc].native) || loc;
			var isFirstChunk = chunkIdx === 0;
			var chunkPayload = visualChunks[chunkIdx] || [];

			state.autoProgressText = t('Menerjemahkan seluruh halaman → ', 'Translating full page → ') + nativeName + ' (' + (completedSteps + 1) + '/' + totalSteps + ')...';
			state.autoProgressPct = Math.max(10, Math.round((completedSteps / Math.max(1, totalSteps)) * 100));
			renderSidebar();

			apiFetch('/live-editor/auto-translate-page', {
				method: 'POST',
				body: {
					post_id: state.pageContext.postId || 0,
					term_id: state.pageContext.termId || 0,
					page_key: state.pageContext.pageKey || '',
					locale: loc,
					include_content: isFirstChunk ? state.autoScopes.content : false,
					include_seo: isFirstChunk ? state.autoScopes.seo : false,
					include_visual: state.autoScopes.visual && chunkPayload.length > 0,
					include_comments: isFirstChunk ? state.autoScopes.comments : false,
					include_site: isFirstChunk ? state.autoScopes.site : false,
					overwrite_manual: state.autoScopes.overwrite,
					global_shared_ui: Boolean(state.autoScopes.globalSharedUi),
					shared_visual_strings: state.autoScopes.globalSharedUi
						? chunkPayload.filter(function (s) { return Boolean(sharedSet[s]); })
						: [],
					visual_strings: chunkPayload,
				},
			})
				.then(function () {
					if (chunkIdx === visualChunks.length - 1) {
						okCount += 1;
					}
				})
				.catch(function (err) {
					errMsgs.push(nativeName + ': ' + (err.message || 'Gagal'));
				})
				.finally(function () {
					completedSteps += 1;
					chunkIdx += 1;
					if (chunkIdx >= visualChunks.length) {
						chunkIdx = 0;
						idx += 1;
					}
					nextStep();
				});
		}

		nextStep();
	}

	function mountShell() {
		var baseUrl = (cfg.languageUrls && cfg.languageUrls[state.editLocale]) || cfg.exitUrl || window.location.href;
		root.innerHTML =
			'<aside id="mlbs-le-sidebar" class="mlbs-le-sidebar"></aside>' +
			'<section class="mlbs-le-stage">' +
				'<div class="mlbs-le-stage-bar">' +
					'<span id="mlbs-le-url-pill" class="mlbs-le-url-pill">' + esc(baseUrl) + '</span>' +
					'<div class="mlbs-le-stage-tools">' +
						'<div class="mlbs-le-seg" style="display:inline-flex;width:auto;">' +
							'<button type="button" class="mlbs-le-seg-btn is-active" data-vp="desktop">' + ICONS.desktop + '<span>Desktop</span></button>' +
							'<button type="button" class="mlbs-le-seg-btn" data-vp="tablet">' + ICONS.tablet + '<span>Tablet</span></button>' +
							'<button type="button" class="mlbs-le-seg-btn" data-vp="mobile">' + ICONS.mobile + '<span>Mobile</span></button>' +
						'</div>' +
						'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" id="mlbs-le-reload">' + ICONS.reload + '<span>' + esc(t('Muat ulang', 'Reload')) + '</span></button>' +
					'</div>' +
				'</div>' +
				'<div id="mlbs-le-frame-wrap" class="mlbs-le-frame-wrap">' +
					'<iframe id="mlbs-le-iframe" class="mlbs-le-iframe" src="' + esc(state.previewUrl) + '" title="Live Page Preview"></iframe>' +
				'</div>' +
			'</section>';

		iframeEl = document.getElementById('mlbs-le-iframe');

		root.querySelectorAll('[data-vp]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				state.viewport = btn.getAttribute('data-vp');
				var wrap = document.getElementById('mlbs-le-frame-wrap');
				if (wrap) {
					wrap.className = 'mlbs-le-frame-wrap' + (state.viewport === 'desktop' ? '' : ' is-constrained is-' + state.viewport);
				}
				root.querySelectorAll('[data-vp]').forEach(function (b) {
					b.classList.toggle('is-active', b.getAttribute('data-vp') === state.viewport);
				});
			});
		});

		var reloadBtn = document.getElementById('mlbs-le-reload');
		if (reloadBtn) {
			reloadBtn.addEventListener('click', function () {
				if (iframeEl) {
					var u = new URL(iframeEl.src || state.previewUrl, ORIGIN);
					u.searchParams.set('mlbs_live_preview', '1');
					u.searchParams.set('_mlbs_r', String(Date.now()));
					iframeEl.src = u.toString();
				}
			});
		}
	}

	function renderSidebar() {
		var sb = document.getElementById('mlbs-le-sidebar');
		if (!sb) return;

		var targets = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
		var items = buildUnifiedItems();
		var metaItems = items.filter(function (it) { return it.region === 'meta'; });
		var contentItems = items.filter(function (it) { return it.region !== 'meta'; });
		var curMeta = (cfg.catalog && cfg.catalog[state.editLocale]) || { native: state.editLocale, dir: 'ltr' };
		var defLocale = (state.contextData && state.contextData.default_locale) || cfg.defaultLocale || 'en_US';
		var defMeta = (cfg.catalog && cfg.catalog[defLocale]) || { native: defLocale };
		var dir = curMeta.dir === 'rtl' ? 'rtl' : 'ltr';
		var exitHref = (cfg.languageUrls && cfg.languageUrls[state.editLocale]) || cfg.exitUrl || '/';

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

		var hasProAddon = Boolean(cfg.hasProAddon);
		var autoHtml = '';
		if (hasProAddon && state.autoOpen) {
			autoHtml =
				'<div class="mlbs-le-auto-box">' +
					'<div class="mlbs-le-label"><span>' + esc(t('Pilihan auto translate builder', 'Auto translate builder options')) + '</span>' +
						'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="toggle-auto" aria-label="' + esc(t('Tutup', 'Close')) + '">' + ICONS.close + '</button>' +
					'</div>' +
					'<div class="mlbs-le-seg">' +
						'<button type="button" class="mlbs-le-seg-btn ' + (state.autoLangMode === 'current' ? 'is-active' : '') + '" data-act="auto-lang-current">' + esc(curMeta.native || state.editLocale) + '</button>' +
						'<button type="button" class="mlbs-le-seg-btn ' + (state.autoLangMode === 'all' ? 'is-active' : '') + '" data-act="auto-lang-all">' + esc(t('Semua bahasa (' + targets.length + ')', 'All languages (' + targets.length + ')')) + '</button>' +
					'</div>' +
					'<label class="mlbs-le-check"><input type="checkbox" data-scope="content" ' + (state.autoScopes.content ? 'checked' : '') + ' /> <span>' + esc(t('Konten utama, Elementor dan produk', 'Main content, Elementor and products')) + '</span></label>' +
					'<label class="mlbs-le-check"><input type="checkbox" data-scope="seo" ' + (state.autoScopes.seo ? 'checked' : '') + ' /> <span>' + esc(t('Slug URL (UTF-8) dan SEO meta', 'URL slug (UTF-8) and SEO meta')) + '</span></label>' +
					'<label class="mlbs-le-check"><input type="checkbox" data-scope="visual" ' + (state.autoScopes.visual ? 'checked' : '') + ' /> <span>' + esc(t('Header, meta, alt, placeholder, sidebar dan footer (' + state.domItems.length + ' teks per halaman)', 'Header, meta, alt, placeholder, sidebar and footer (' + state.domItems.length + ' page strings)')) + '</span></label>' +
					'<label class="mlbs-le-check"><input type="checkbox" data-scope="comments" ' + (state.autoScopes.comments ? 'checked' : '') + ' /> <span>' + esc(t('Komentar dan ulasan di halaman ini', 'Comments and reviews on this page')) + '</span></label>' +
					'<label class="mlbs-le-check"><input type="checkbox" data-scope="site" ' + (state.autoScopes.site ? 'checked' : '') + ' /> <span>' + esc(t('Identitas situs (judul dan slogan)', 'Site identity (title and tagline)')) + '</span></label>' +
					'<label class="mlbs-le-check"><input type="checkbox" data-scope="globalSharedUi" ' + (state.autoScopes.globalSharedUi ? 'checked' : '') + ' /> <span>' + esc(t('Simpan Header, Footer & Form sebagai Global (semua halaman)', 'Save Header, Footer & Form strings globally (site-wide)')) + '</span></label>' +
					'<label class="mlbs-le-check"><input type="checkbox" data-scope="overwrite" ' + (state.autoScopes.overwrite ? 'checked' : '') + ' /> <span>' + esc(t('Timpa edit manual', 'Overwrite manual edits')) + '</span></label>' +
					(state.autoRunning
						? '<div style="font-size:12px;font-weight:500;color:var(--accent);">' + esc(state.autoProgressText) + '</div><div class="mlbs-le-bar"><div class="mlbs-le-bar-fill" style="width:' + state.autoProgressPct + '%"></div></div>'
						: '<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="run-auto">' + esc(t('Mulai auto translate halaman ini', 'Start auto translate this page')) + '</button>') +
				'</div>';
		}

		var bodyHtml = '';
		if (state.tab === 'editor') {
			if (!state.selected) {
				bodyHtml =
					'<div class="mlbs-le-card">' +
						'<div class="mlbs-le-label"><span>' + esc(t('Klik elemen di pratinjau', 'Click any element in preview')) + '</span><span class="mlbs-le-badge is-accent">' + contentItems.length + ' ' + esc(t('konten', 'content')) + '</span></div>' +
						'<p class="mlbs-le-help" style="margin:0;">' +
							esc(t(
								'Arahkan kursor dan klik teks atau gambar apa saja di pratinjau kanan (Header, Menu, Judul, Elementor, Produk, Gambar alt, Placeholder, atau Footer) untuk menerjemahkan manual atau dengan Auto AI. Semua edit teks visual otomatis dikunci khusus halaman ini.',
								'Hover and click any text or image in the right preview (Header, Menu, Title, Elementor, Product, Image alt, Placeholder, or Footer) to translate manually or via Auto AI. Visual edits are scoped strictly to this page by default.'
							)) +
						'</p>' +
						'<div style="display:flex;flex-direction:column;gap:8px;">' +
							'<div style="display:flex;gap:6px;">' +
								'<button type="button" class="mlbs-le-btn" style="flex:1;" data-act="prev-untr">' + esc(t('‹ Belum', '‹ Prev Untranslated')) + '</button>' +
								'<button type="button" class="mlbs-le-btn" style="flex:1;" data-act="next-untr">' + esc(t('Belum ›', 'Next Untranslated ›')) + '</button>' +
							'</div>' +
							'<button type="button" class="mlbs-le-btn" data-act="go-list">' + esc(t('Lihat konten halaman (' + contentItems.length + ')', 'Browse page content (' + contentItems.length + ')')) + '</button>' +
							'<button type="button" class="mlbs-le-btn" data-act="go-meta">' + esc(t('Kelola Meta Tag & SEO (' + metaItems.length + ')', 'Manage Meta Tags & SEO (' + metaItems.length + ')')) + '</button>' +
						'</div>' +
					'</div>';
			} else {
				var sel = state.selected;
				var isImageItem = sel.attr === 'src' || sel.attr === 'bg_image';
				var isHrefItem = sel.attr === 'href';
				if (isImageItem) {
					var previewTrSrc = String(state.draftText || '').trim() || sel.source;
					bodyHtml =
						'<div class="mlbs-le-card">' +
							'<div class="mlbs-le-label">' +
								'<span class="mlbs-le-badge is-accent">' + esc(sel.typeLabel) + '</span>' +
								'<span class="mlbs-le-badge is-neutral">' + esc(t('Gambar Per-Bahasa', 'Localized Image')) + '</span>' +
							'</div>' +
							'<div class="mlbs-le-img-compare">' +
								'<div class="mlbs-le-img-box">' +
									'<div class="mlbs-le-img-cap">' + esc(t('Gambar Asli (' + (defMeta.native || defLocale) + ')', 'Original (' + (defMeta.native || defLocale) + ')')) + '</div>' +
									'<img src="' + esc(sel.source) + '" alt="" class="mlbs-le-img-thumb" />' +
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
							'<label class="mlbs-le-check">' +
								'<input type="checkbox" data-act="toggle-global" ' + (state.draftGlobal ? 'checked' : '') + ' />' +
								'<span>' + esc(t('Terapkan gambar ini ke seluruh situs (global)', 'Apply this image site-wide (global)')) + '</span>' +
							'</label>' +
							'<div style="display:flex;gap:8px;justify-content:flex-end;">' +
								'<button type="button" class="mlbs-le-btn" data-act="clear-sel">' + esc(t('Tutup item', 'Clear')) + '</button>' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="save-item" ' + (state.saving ? 'disabled' : '') + '>' +
									esc(state.saving ? t('Menyimpan...', 'Saving...') : t('Simpan gambar', 'Save image')) +
								'</button>' +
							'</div>' +
						'</div>';
				} else if (isHrefItem) {
					bodyHtml =
						'<div class="mlbs-le-card">' +
							'<div class="mlbs-le-label">' +
								'<span class="mlbs-le-badge is-accent">' + esc(sel.typeLabel) + '</span>' +
								'<span class="mlbs-le-badge is-neutral">' + esc(t('Link Tujuan (href)', 'Target Link (href)')) + '</span>' +
							'</div>' +
							'<div>' +
								'<div class="mlbs-le-label" style="margin-bottom:4px;"><span>' + esc(t('URL Asli (' + (defMeta.native || defLocale) + ')', 'Original URL (' + (defMeta.native || defLocale) + ')')) + '</span></div>' +
								'<div class="mlbs-le-srcbox">' + esc(sel.source || '-') + '</div>' +
							'</div>' +
							'<div>' +
								'<div class="mlbs-le-label" style="margin-bottom:4px;"><span>' + esc(t('URL Link (' + (curMeta.native || state.editLocale) + ')', 'Link URL (' + (curMeta.native || state.editLocale) + ')')) + '</span></div>' +
								'<input id="mlbs-le-draft" type="url" class="mlbs-le-input" value="' + esc(state.draftText) + '" placeholder="' + esc(sel.source) + '" />' +
							'</div>' +
							'<label class="mlbs-le-check">' +
								'<input type="checkbox" data-act="toggle-global" ' + (state.draftGlobal ? 'checked' : '') + ' />' +
								'<span>' + esc(t('Terapkan URL link ini ke seluruh situs (global)', 'Apply this link URL site-wide (global)')) + '</span>' +
							'</label>' +
							'<div style="display:flex;gap:8px;justify-content:flex-end;">' +
								'<button type="button" class="mlbs-le-btn" data-act="clear-sel">' + esc(t('Tutup item', 'Clear')) + '</button>' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="save-item" ' + (state.saving ? 'disabled' : '') + '>' +
									esc(state.saving ? t('Menyimpan...', 'Saving...') : t('Simpan URL Link', 'Save Link URL')) +
								'</button>' +
							'</div>' +
						'</div>';
				} else {
					bodyHtml =
						'<div class="mlbs-le-card">' +
							'<div class="mlbs-le-label">' +
								'<span class="mlbs-le-badge is-accent">' + esc(sel.typeLabel) + '</span>' +
								'<div style="display:flex;gap:4px;align-items:center;">' +
									'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="prev-untr" title="' + esc(t('Item belum diterjemahkan sebelumnya', 'Previous untranslated item')) + '">‹</button>' +
									'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="next-untr" title="' + esc(t('Item belum diterjemahkan berikutnya', 'Next untranslated item')) + '">' + esc(t('Belum ›', 'Next ›')) + '</button>' +
								'</div>' +
							'</div>' +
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
								(sel.multiline
									? '<textarea id="mlbs-le-draft" class="mlbs-le-textarea" rows="5" dir="' + dir + '" placeholder="' + esc(t('Ketik terjemahan custom manual di sini...', 'Type custom manual translation here...')) + '">' + esc(state.draftText) + '</textarea>'
									: '<input id="mlbs-le-draft" type="text" class="mlbs-le-input" dir="' + dir + '" value="' + esc(state.draftText) + '" placeholder="' + esc(t('Ketik terjemahan custom manual di sini...', 'Type custom manual translation here...')) + '" />') +
							'</div>' +
							(sel.kind === 'visual_string'
								? '<label class="mlbs-le-check">' +
									'<input type="checkbox" data-act="toggle-global" ' + (state.draftGlobal ? 'checked' : '') + ' />' +
									'<span>' + esc(t('Terapkan ke seluruh situs (global) - biarkan tidak dicentang agar khusus halaman ini saja', 'Apply site-wide (global) - leave unchecked to scope strictly to this page')) + '</span>' +
								  '</label>'
								: '') +
							'<div style="display:flex;gap:6px;justify-content:space-between;flex-wrap:wrap;align-items:center;">' +
								(!sel.isHtml && !sel.isSlug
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
						'<div class="mlbs-le-label" style="margin-bottom:2px;"><span>' + esc(t('Setelan Meta Tag & SEO Halaman', 'Page Meta Tags & SEO Settings')) + '</span><span class="mlbs-le-badge is-accent">' + metaItems.length + '</span></div>' +
						'<p class="mlbs-le-help" style="margin:0;font-size:11.5px;">' + esc(t('Kelola judul <title>, meta description, Open Graph, Twitter Card, dan slug URL khusus untuk halaman ini.', 'Manage <title>, meta description, Open Graph, Twitter Card, and URL slug for this page.')) + '</p>' +
					  '</div>'
					: '') +
				'<div class="mlbs-le-search-wrap">' +
					'<span class="mlbs-le-search-icon">' + ICONS.search + '</span>' +
					'<input id="mlbs-le-search" type="search" class="mlbs-le-input mlbs-le-search-input" value="' + esc(state.search) + '" placeholder="' + esc(isMetaTab ? t('Cari meta tag atau SEO...', 'Search meta tags or SEO...') : t('Cari teks konten halaman...', 'Search page content text...')) + '" />' +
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
							return (
								'<button type="button" class="mlbs-le-item ' + (isSel ? 'is-selected' : '') + '" data-pick-uid="' + esc(it.uid) + '">' +
									'<div class="mlbs-le-item-top">' +
										'<span class="mlbs-le-item-type">' + esc(it.typeLabel) + '</span>' +
										(it.translated
											? '<span class="mlbs-le-badge is-success">' + ICONS.check + '<span>' + esc(t('Tersimpan', 'Saved')) + '</span></span>'
											: '<span class="mlbs-le-badge is-neutral">' + ICONS.clock + '<span>' + esc(t('Belum', 'Pending')) + '</span></span>') +
									'</div>' +
									'<div class="mlbs-le-item-text">' + esc(it.source) + '</div>' +
									(it.translated ? '<div class="mlbs-le-item-tr">→ ' + esc(it.translated) + '</div>' : '') +
								'</button>'
							);
						}).join('')) +
				'</div>';
		}

		sb.innerHTML =
			'<div class="mlbs-le-topbar">' +
				'<div class="mlbs-le-brand">' +
					(cfg.logoUrl ? '<img src="' + esc(cfg.logoUrl) + '" alt="MultiBasa" />' : '') +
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
					(hasProAddon
						? '<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="toggle-auto">' + ICONS.auto + '<span>' + esc(t('Auto translate', 'Auto translate')) + '</span></button>'
						: '') +
				'</div>' +
				'<div class="mlbs-le-seg">' +
					'<button type="button" class="mlbs-le-seg-btn ' + (state.mode === 'inspect' ? 'is-active' : '') + '" data-act="mode-inspect">' + ICONS.inspect + '<span>' + esc(t('Mode edit visual', 'Visual edit mode')) + '</span></button>' +
					'<button type="button" class="mlbs-le-seg-btn ' + (state.mode === 'browse' ? 'is-active' : '') + '" data-act="mode-browse">' + ICONS.browse + '<span>' + esc(t('Mode navigasi', 'Browse mode')) + '</span></button>' +
				'</div>' +
			'</div>' +
			'<div class="mlbs-le-tabs">' +
				'<button type="button" class="mlbs-le-tab ' + (state.tab === 'editor' ? 'is-active' : '') + '" data-act="tab-editor"><span>' + esc(t('Edit pilihan', 'Selected')) + '</span></button>' +
				'<button type="button" class="mlbs-le-tab ' + (state.tab === 'list' ? 'is-active' : '') + '" data-act="tab-list"><span>' + esc(t('Konten', 'Content')) + '</span><span class="mlbs-le-tab-count">' + contentItems.length + '</span></button>' +
				'<button type="button" class="mlbs-le-tab ' + (state.tab === 'meta' ? 'is-active' : '') + '" data-act="tab-meta"><span>' + esc(t('Meta Tag', 'Meta Tags')) + '</span><span class="mlbs-le-tab-count">' + metaItems.length + '</span></button>' +
			'</div>' +
			(function () {
				var trackable = contentItems.filter(function (it) { return it.attr !== 'src' && it.attr !== 'href' && it.attr !== 'bg_image'; });
				var doneCount = trackable.filter(function (it) { return String(it.translated || '').trim() !== ''; }).length;
				var pct = trackable.length > 0 ? Math.round((doneCount / trackable.length) * 100) : 0;
				return '<div style="padding:6px 14px 4px;border-bottom:1px solid var(--border);background:var(--surface-muted);">' +
					'<div style="display:flex;justify-content:space-between;font-size:11px;color:var(--text-secondary);margin-bottom:4px;">' +
						'<span>' + esc(t('Progres halaman', 'Page progress')) + '</span>' +
						'<strong style="color:var(--foreground);font-variant-numeric:tabular-nums;">' + doneCount + '/' + trackable.length + ' (' + pct + '%)</strong>' +
					'</div>' +
					'<div class="mlbs-le-bar" style="height:4px;"><div class="mlbs-le-bar-fill" style="width:' + pct + '%"></div></div>' +
				'</div>';
			})() +
			'<div class="mlbs-le-scroll">' +
				(state.notice ? '<div class="mlbs-le-notice ' + (state.notice.type === 'err' ? 'is-err' : '') + '">' + esc(state.notice.text) + '</div>' : '') +
				autoHtml +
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
											return '<button type="button" class="mlbs-le-media-tile" data-pick-media="' + esc(mi.url) + '" title="' + esc(mi.title) + '">' +
												'<img src="' + esc(mi.thumb || mi.url) + '" alt="" />' +
												'<span>' + esc(mi.title) + '</span>' +
											'</button>';
										}).join('') +
									  '</div>')) +
						'</div>' +
						(state.mediaTotalPages > 1
							? '<div class="mlbs-le-media-foot">' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="media-prev" ' + (state.mediaPage <= 1 ? 'disabled' : '') + '>' + esc(t('Sebelumnya', 'Prev')) + '</button>' +
								'<span>' + state.mediaPage + ' / ' + state.mediaTotalPages + '</span>' +
								'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="media-next" ' + (state.mediaPage >= state.mediaTotalPages ? 'disabled' : '') + '>' + esc(t('Berikutnya', 'Next')) + '</button>' +
							  '</div>'
							: '') +
					'</div>' +
				  '</div>'
				: '');

		bindSidebarEvents(items);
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
		}

		var draftEl = document.getElementById('mlbs-le-draft');
		if (draftEl) {
			draftEl.addEventListener('input', function () {
				state.draftText = draftEl.value;
				if (state.selected && state.selected.domId) {
					postToFrame({
						type: 'mlbs:patch-item',
						id: state.selected.domId,
						value: state.draftText,
						matchSource: state.selected.source,
						isHtml: Boolean(state.selected.isHtml),
					});
				}
			});
		}

		var searchEl = document.getElementById('mlbs-le-search');
		if (searchEl) {
			searchEl.addEventListener('input', function () {
				state.search = searchEl.value;
				renderSidebar();
				var re = document.getElementById('mlbs-le-search');
				if (re) {
					re.focus();
					re.setSelectionRange(re.value.length, re.value.length);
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

		sb.querySelectorAll('[data-scope]').forEach(function (cb) {
			cb.addEventListener('change', function () {
				var key = cb.getAttribute('data-scope');
				state.autoScopes[key] = cb.checked;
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
				loadMediaLibrary();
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
						}
					});
				}
				return;
			}
			el.addEventListener('click', function () {
				if (act === 'toggle-auto' && cfg.hasProAddon) {
					state.autoOpen = !state.autoOpen;
					renderSidebar();
				} else if (act === 'open-media') {
					state.mediaOpen = true;
					state.mediaPage = 1;
					loadMediaLibrary();
					renderSidebar();
				} else if (act === 'close-media') {
					state.mediaOpen = false;
					renderSidebar();
				} else if (act === 'media-prev' && state.mediaPage > 1) {
					state.mediaPage -= 1;
					loadMediaLibrary();
				} else if (act === 'media-next' && state.mediaPage < state.mediaTotalPages) {
					state.mediaPage += 1;
					loadMediaLibrary();
				} else if (act === 'reset-image' && state.selected) {
					state.draftText = '';
					if (state.selected.domId) {
						postToFrame({ type: 'mlbs:patch-item', id: state.selected.domId, value: state.selected.source, matchSource: state.selected.source });
					}
					renderSidebar();
				} else if (act === 'auto-lang-current') {
					state.autoLangMode = 'current';
					renderSidebar();
				} else if (act === 'auto-lang-all') {
					state.autoLangMode = 'all';
					renderSidebar();
				} else if (act === 'run-auto' && cfg.hasProAddon) {
					runAutoTranslateBuilder();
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
					state.selected = null;
					state.unmergedBackup = null;
					renderSidebar();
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
			if (msg.pageContext) {
				var changedPage = msg.pageContext.pageKey && msg.pageContext.pageKey !== state.pageContext.pageKey;
				state.pageContext = msg.pageContext;
				var pill = document.getElementById('mlbs-le-url-pill');
				if (pill && msg.pageContext.currentUrl) {
					pill.textContent = msg.pageContext.currentUrl;
				}
				var defUrl = msg.pageContext.defaultUrl || (cfg.languageUrls && cfg.languageUrls[cfg.defaultLocale]);
				if (defUrl) {
					loadDefaultLanguageSnapshot(defUrl);
				}
				if (changedPage) {
					state.selected = null;
					loadContext();
				}
			}
			postToFrame({ type: 'mlbs:set-mode', mode: state.mode });
			renderSidebar();
		} else if (msg.type === 'mlbs:dynamic-item-added' && msg.item) {
			var exists = state.domItems.some(function (it) { return it.id === msg.item.id; });
			if (!exists) {
				state.domItems.push(msg.item);
				renderSidebar();
			}
		} else if (msg.type === 'mlbs:element-selected' && msg.item) {
			var all = buildUnifiedItems();
			var clicked = msg.item;
			var matched = all.find(function (it) { return it.domId === clicked.id; });
			if (!matched) {
				var clickedRegion = clicked.region === 'sidebar' ? 'footer' : (clicked.region || 'content');
				var clickedNorm = String(clicked.source || '').replace(/\s+/g, ' ').trim();
				var dupMatch = all.find(function (it) {
					return it.renderedText === clickedNorm && it.region === clickedRegion;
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
					});
				}
			} else {
				matched = Object.assign({}, matched, {
					linkHref: matched.linkHref || clicked.linkHref || '',
					hasInlineSiblings: Boolean(clicked.hasInlineSiblings),
					parentBlockTag: clicked.parentBlockTag || '',
					parentBlockHtml: clicked.parentBlockHtml || '',
					parentBlockText: clicked.parentBlockText || '',
				});
			}
			if (!matched) {
				matched = {
					uid: 'dom:' + clicked.id,
					domId: clicked.id,
					kind: 'visual_string',
					fieldKey: '',
					region: clicked.region || 'content',
					typeLabel: clicked.typeLabel || 'Teks Halaman',
					attr: clicked.attr || 'text',
					source: clicked.source || '',
					translated: (state.contextData.visual_map && state.contextData.visual_map[clicked.source]) || '',
					linkHref: clicked.linkHref || '',
					hasInlineSiblings: Boolean(clicked.hasInlineSiblings),
					parentBlockTag: clicked.parentBlockTag || '',
					parentBlockHtml: clicked.parentBlockHtml || '',
					parentBlockText: clicked.parentBlockText || '',
					multiline: String(clicked.source || '').length > 90,
					isSlug: false,
					isGlobal: false,
				};
			}
			selectItem(matched);
		}
	});

	// Cmd+S / Ctrl+S shortcut for instant manual save
	document.addEventListener('keydown', function (e) {
		if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 's') {
			if (state.selected && !state.saving) {
				e.preventDefault();
				saveSelectedItem();
			}
		}
	});

	mountShell();
	renderSidebar();
	loadContext();
	if (cfg.languageUrls && cfg.languageUrls[cfg.defaultLocale]) {
		loadDefaultLanguageSnapshot(cfg.languageUrls[cfg.defaultLocale]);
	}
})();
