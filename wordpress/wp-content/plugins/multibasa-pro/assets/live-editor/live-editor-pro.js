(function () {
	'use strict';

	var api = window.mlbsLiveEditor || null;
	if (!api) {
		return;
	}

	var cfg = api.getConfig();
	var t = api.t;
	var esc = api.esc;
	var ICONS = api.ICONS;

	var localState = {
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

	function stripHtmlText(raw) {
		return String(raw == null ? '' : raw)
			.replace(/<[^>]*>/g, ' ')
			.replace(/\s+/g, ' ')
			.trim();
	}

	function runAutoTranslateBuilder() {
		if (localState.autoRunning) return;
		var sharedState = api.getState();
		var targetLocales = localState.autoLangMode === 'all' && Array.isArray(cfg.targetLocales) && cfg.targetLocales.length > 0
			? cfg.targetLocales.slice()
			: [sharedState.editLocale];

		var isAllLangs = localState.autoLangMode === 'all' && targetLocales.length > 1;
		var seenVisual = {};
		var sharedSet = {};
		var visualList = localState.autoScopes.visual
			? api.buildUnifiedItems()
				.filter(function (it) {
					if (it.kind !== 'visual_string') return false;
					if (it.attr === 'src' || it.attr === 'href' || it.attr === 'bg_image') return false;
					if (!isAllLangs && !localState.autoScopes.overwrite && it.translated) return false;
					if (!it.source || seenVisual[it.source]) return false;
					seenVisual[it.source] = true;
					if (it.region === 'header' || it.region === 'footer' || it.region === 'media') {
						sharedSet[it.source] = true;
					}
					return true;
				})
				.map(function (it) { return it.source; })
			: [];

		// Split visual strings into safe 40-item batches and isolate heavy post/Elementor/SEO scopes first to avoid timeouts on large pages.
		var visualChunks = [];
		for (var vc = 0; vc < visualList.length; vc += 40) {
			visualChunks.push(visualList.slice(vc, vc + 40));
		}

		var hasCoreScopes = Boolean(
			localState.autoScopes.content ||
			localState.autoScopes.seo ||
			localState.autoScopes.comments ||
			localState.autoScopes.site
		);

		var localeSteps = [];
		if (hasCoreScopes) {
			localeSteps.push({
				includeContent: Boolean(localState.autoScopes.content),
				includeSeo: Boolean(localState.autoScopes.seo),
				includeComments: Boolean(localState.autoScopes.comments),
				includeSite: Boolean(localState.autoScopes.site),
				includeVisual: false,
				visualStrings: [],
			});
		}
		for (var ci = 0; ci < visualChunks.length; ci += 1) {
			localeSteps.push({
				includeContent: false,
				includeSeo: false,
				includeComments: false,
				includeSite: false,
				includeVisual: true,
				visualStrings: visualChunks[ci],
			});
		}
		if (localeSteps.length === 0) {
			localeSteps.push({
				includeContent: false,
				includeSeo: false,
				includeComments: false,
				includeSite: false,
				includeVisual: false,
				visualStrings: [],
			});
		}

		localState.autoRunning = true;
		localState.autoProgressPct = 8;
		api.setState({ notice: null });
		api.renderSidebar();

		var totalSteps = targetLocales.length * localeSteps.length;
		var completedSteps = 0;
		var idx = 0;
		var stepIdx = 0;
		var okCount = 0;
		var errMsgs = [];
		var seenErrs = {};

		function nextStep() {
			var curShared = api.getState();
			if (idx >= targetLocales.length) {
				localState.autoRunning = false;
				localState.autoProgressPct = 100;
				localState.autoOpen = false;
				if (errMsgs.length === 0) {
					api.setState({
						notice: {
							type: 'ok',
							text: t('Auto Translate Halaman selesai untuk ' + okCount + ' bahasa! Memuat ulang pratinjau...', 'Auto Translate Page completed for ' + okCount + ' language(s)! Refreshing preview...'),
						},
					});
				} else {
					api.setState({ notice: { type: 'err', text: errMsgs.join(' | ') } });
				}
				api.loadContext();
				api.reloadPreview();
				api.renderSidebar();
				return;
			}

			var loc = targetLocales[idx];
			var nativeName = (cfg.catalog && cfg.catalog[loc] && cfg.catalog[loc].native) || loc;
			var step = localeSteps[stepIdx] || localeSteps[0];
			var chunkPayload = step.visualStrings || [];

			localState.autoProgressText = t('Menerjemahkan seluruh halaman → ', 'Translating full page → ') + nativeName + ' (' + (completedSteps + 1) + '/' + totalSteps + ')...';
			localState.autoProgressPct = Math.max(10, Math.round((completedSteps / Math.max(1, totalSteps)) * 100));
			api.renderSidebar();

			api.apiFetch('/live-editor/auto-translate-page', {
				method: 'POST',
				body: {
					post_id: (curShared.pageContext && curShared.pageContext.postId) || 0,
					term_id: (curShared.pageContext && curShared.pageContext.termId) || 0,
					page_key: (curShared.pageContext && curShared.pageContext.pageKey) || '',
					locale: loc,
					include_content: step.includeContent,
					include_seo: step.includeSeo,
					include_visual: step.includeVisual && chunkPayload.length > 0,
					include_comments: step.includeComments,
					include_site: step.includeSite,
					overwrite_manual: localState.autoScopes.overwrite,
					global_shared_ui: Boolean(localState.autoScopes.globalSharedUi),
					shared_visual_strings: localState.autoScopes.globalSharedUi
						? chunkPayload.filter(function (s) { return Boolean(sharedSet[s]); })
						: [],
					visual_strings: chunkPayload,
				},
			})
				.then(function () {
					if (stepIdx === localeSteps.length - 1) {
						okCount += 1;
					}
				})
				.catch(function (err) {
					var cleanErr = stripHtmlText((err && err.message) || '') || t('Terjadi kesalahan saat memproses terjemahan.', 'Translation request failed.');
					var line = nativeName + ': ' + cleanErr;
					if (!seenErrs[line]) {
						seenErrs[line] = true;
						errMsgs.push(line);
					}
				})
				.finally(function () {
					completedSteps += 1;
					stepIdx += 1;
					if (stepIdx >= localeSteps.length) {
						stepIdx = 0;
						idx += 1;
					}
					nextStep();
				});
		}

		nextStep();
	}

	api.registerToolbarControl(function () {
		return '<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="pro-toggle-auto">' + ICONS.auto + '<span>' + esc(t('Auto translate', 'Auto translate')) + '</span></button>';
	});

	api.registerSidebarPanel(function (ctxObj) {
		if (!localState.autoOpen) return '';
		var curMeta = ctxObj.curMeta || {};
		var targets = ctxObj.targets || [];
		var sharedState = ctxObj.state;

		return (
			'<div class="mlbs-le-auto-box">' +
				'<div class="mlbs-le-label"><span>' + esc(t('Pilihan auto translate builder', 'Auto translate builder options')) + '</span>' +
					'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="pro-toggle-auto" aria-label="' + esc(t('Tutup', 'Close')) + '">' + ICONS.close + '</button>' +
				'</div>' +
				'<div class="mlbs-le-seg">' +
					'<button type="button" class="mlbs-le-seg-btn ' + (localState.autoLangMode === 'current' ? 'is-active' : '') + '" data-act="pro-auto-lang-current">' + esc(curMeta.native || sharedState.editLocale) + '</button>' +
					'<button type="button" class="mlbs-le-seg-btn ' + (localState.autoLangMode === 'all' ? 'is-active' : '') + '" data-act="pro-auto-lang-all">' + esc(t('Semua bahasa (' + targets.length + ')', 'All languages (' + targets.length + ')')) + '</button>' +
				'</div>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="content" ' + (localState.autoScopes.content ? 'checked' : '') + ' /> <span>' + esc(t('Konten utama, Elementor dan produk', 'Main content, Elementor and products')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="seo" ' + (localState.autoScopes.seo ? 'checked' : '') + ' /> <span>' + esc(t('Slug URL (UTF-8) dan SEO meta', 'URL slug (UTF-8) and SEO meta')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="visual" ' + (localState.autoScopes.visual ? 'checked' : '') + ' /> <span>' + esc(t('Header, meta, alt, placeholder, sidebar dan footer (' + (sharedState.domItems || []).length + ' teks per halaman)', 'Header, meta, alt, placeholder, sidebar and footer (' + (sharedState.domItems || []).length + ' page strings)')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="comments" ' + (localState.autoScopes.comments ? 'checked' : '') + ' /> <span>' + esc(t('Komentar dan ulasan di halaman ini', 'Comments and reviews on this page')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="site" ' + (localState.autoScopes.site ? 'checked' : '') + ' /> <span>' + esc(t('Identitas situs (judul dan slogan)', 'Site identity (title and tagline)')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="globalSharedUi" ' + (localState.autoScopes.globalSharedUi ? 'checked' : '') + ' /> <span>' + esc(t('Simpan Header, Footer & Form sebagai Global (semua halaman)', 'Save Header, Footer & Form strings globally (site-wide)')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="overwrite" ' + (localState.autoScopes.overwrite ? 'checked' : '') + ' /> <span>' + esc(t('Timpa edit manual', 'Overwrite manual edits')) + '</span></label>' +
				(localState.autoRunning
					? '<div style="font-size:12px;font-weight:500;color:var(--accent);">' + esc(localState.autoProgressText) + '</div><div class="mlbs-le-bar"><div class="mlbs-le-bar-fill" style="width:' + localState.autoProgressPct + '%"></div></div>'
					: '<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="pro-run-auto">' + esc(t('Mulai auto translate halaman ini', 'Start auto translate this page')) + '</button>') +
			'</div>'
		);
	});

	api.registerActionHandler(function (act) {
		if (act === 'pro-toggle-auto') {
			localState.autoOpen = !localState.autoOpen;
			api.renderSidebar();
			return true;
		}
		if (act === 'pro-auto-lang-current') {
			localState.autoLangMode = 'current';
			api.renderSidebar();
			return true;
		}
		if (act === 'pro-auto-lang-all') {
			localState.autoLangMode = 'all';
			api.renderSidebar();
			return true;
		}
		if (act === 'pro-run-auto') {
			runAutoTranslateBuilder();
			return true;
		}
		return false;
	});

	var sidebarEl = document.getElementById('mlbs-le-sidebar');
	if (sidebarEl) {
		sidebarEl.addEventListener('change', function (e) {
			var target = e.target;
			if (!target || !target.getAttribute) return;
			var key = target.getAttribute('data-pro-scope');
			if (key) {
				localState.autoScopes[key] = Boolean(target.checked);
			}
		});
	}

	api.renderSidebar();
})();
