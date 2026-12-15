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

	function collectEligibleVisualStrings(includeAlreadyTranslated) {
		var seenVisual = Object.create(null);
		var sharedSet = Object.create(null);
		var list = [];
		var unified = typeof api.buildUnifiedItems === 'function' ? api.buildUnifiedItems() : [];
		for (var i = 0; i < unified.length; i++) {
			var it = unified[i];
			if (!it || it.kind !== 'visual_string') continue;
			if (it.attr === 'src' || it.attr === 'href' || it.attr === 'bg_image') continue;
			if (!includeAlreadyTranslated && String(it.translated || '').trim() !== '') continue;
			if (!it.source || seenVisual[it.source]) continue;
			seenVisual[it.source] = true;
			if (it.region === 'header' || it.region === 'footer' || (it.region === 'media' && it.attr !== 'alt' && it.attr !== 'title')) {
				sharedSet[it.source] = true;
			}
			list.push(it.source);
		}
		return { list: list, sharedSet: sharedSet };
	}

	function runAutoTranslateBuilder() {
		if (localState.autoRunning) return;
		var sharedState = api.getState();
		var targetLocales = localState.autoLangMode === 'all' && Array.isArray(cfg.targetLocales) && cfg.targetLocales.length > 0
			? cfg.targetLocales.slice()
			: [sharedState.editLocale];

		// Lock snapshots before async execution so mid-run navigation or toggle changes cannot mutate this job.
		var lockedPage = {
			postId: Number((sharedState.pageContext && sharedState.pageContext.postId) || 0),
			termId: Number((sharedState.pageContext && sharedState.pageContext.termId) || 0),
			pageKey: String((sharedState.pageContext && sharedState.pageContext.pageKey) || ''),
		};
		var lockedScopes = {
			content: Boolean(localState.autoScopes.content),
			seo: Boolean(localState.autoScopes.seo),
			visual: Boolean(localState.autoScopes.visual),
			comments: Boolean(localState.autoScopes.comments),
			site: Boolean(localState.autoScopes.site),
			globalSharedUi: Boolean(localState.autoScopes.globalSharedUi),
			overwrite: Boolean(localState.autoScopes.overwrite),
		};

		var isAllLangs = localState.autoLangMode === 'all' && targetLocales.length > 1;
		var collected = lockedScopes.visual
			? collectEligibleVisualStrings(isAllLangs || lockedScopes.overwrite)
			: { list: [], sharedSet: Object.create(null) };
		var visualList = collected.list;
		var sharedSet = collected.sharedSet;

		// Split visual strings into safe 40-item batches and isolate heavy post/Elementor/SEO scopes first to avoid timeouts on large pages.
		var visualChunks = [];
		for (var vc = 0; vc < visualList.length; vc += 40) {
			visualChunks.push(visualList.slice(vc, vc + 40));
		}

		var hasCoreScopes = Boolean(
			lockedScopes.content ||
			lockedScopes.seo ||
			lockedScopes.comments ||
			lockedScopes.site
		);

		var localeSteps = [];
		if (hasCoreScopes) {
			localeSteps.push({
				includeContent: lockedScopes.content,
				includeSeo: lockedScopes.seo,
				includeComments: lockedScopes.comments,
				includeSite: lockedScopes.site,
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
			api.setState({
				notice: {
					type: 'ok',
					text: t('Tidak ada cakupan yang dipilih atau semua teks visual di halaman ini sudah diterjemahkan.', 'No scopes selected or all visual strings on this page are already translated.'),
				},
			});
			api.renderSidebar();
			return;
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
		var localeHadError = false;
		var errMsgs = [];
		var seenErrs = {};

		function nextStep() {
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
					var partialPrefix = okCount > 0
						? t('Berhasil untuk ' + okCount + '/' + targetLocales.length + ' bahasa. ', 'Completed for ' + okCount + '/' + targetLocales.length + ' language(s). ')
						: '';
					api.setState({ notice: { type: 'err', text: partialPrefix + errMsgs.join(' | ') } });
				}
				api.loadContext();
				api.reloadPreview();
				api.renderSidebar();
				return;
			}

			if (stepIdx === 0) {
				localeHadError = false;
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
					post_id: lockedPage.postId,
					term_id: lockedPage.termId,
					page_key: lockedPage.pageKey,
					locale: loc,
					include_content: step.includeContent,
					include_seo: step.includeSeo,
					include_visual: step.includeVisual && chunkPayload.length > 0,
					include_comments: step.includeComments,
					include_site: step.includeSite,
					overwrite_manual: lockedScopes.overwrite,
					global_shared_ui: lockedScopes.globalSharedUi,
					shared_visual_strings: lockedScopes.globalSharedUi
						? chunkPayload.filter(function (s) { return Boolean(sharedSet[s]); })
						: [],
					visual_strings: chunkPayload,
				},
			})
				.then(function () {
					if (stepIdx === localeSteps.length - 1 && !localeHadError) {
						okCount += 1;
					}
				})
				.catch(function (err) {
					localeHadError = true;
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
		var label = localState.autoRunning
			? t('Memproses ' + localState.autoProgressPct + '%', 'Running ' + localState.autoProgressPct + '%')
			: t('Auto translate', 'Auto translate');
		return '<button type="button" class="mlbs-le-btn mlbs-le-btn-primary" data-act="pro-toggle-auto" aria-busy="' + (localState.autoRunning ? 'true' : 'false') + '">' + ICONS.auto + '<span>' + esc(label) + '</span></button>';
	});

	api.registerSidebarPanel(function (ctxObj) {
		if (!localState.autoOpen) return '';
		var curMeta = ctxObj.curMeta || {};
		var targets = ctxObj.targets || [];
		var sharedState = ctxObj.state;
		var isAll = localState.autoLangMode === 'all' && targets.length > 1;
		var visualCount = collectEligibleVisualStrings(isAll || localState.autoScopes.overwrite).list.length;
		var dis = localState.autoRunning ? ' disabled' : '';

		return (
			'<div class="mlbs-le-auto-box">' +
				'<div class="mlbs-le-label"><span>' + esc(t('Pilihan auto translate builder', 'Auto translate builder options')) + '</span>' +
					'<button type="button" class="mlbs-le-btn mlbs-le-btn-sm" data-act="pro-toggle-auto" aria-label="' + esc(t('Tutup', 'Close')) + '">' + ICONS.close + '</button>' +
				'</div>' +
				'<div class="mlbs-le-seg">' +
					'<button type="button" class="mlbs-le-seg-btn ' + (localState.autoLangMode === 'current' ? 'is-active' : '') + '" data-act="pro-auto-lang-current"' + dis + '>' + esc(curMeta.native || sharedState.editLocale) + '</button>' +
					'<button type="button" class="mlbs-le-seg-btn ' + (localState.autoLangMode === 'all' ? 'is-active' : '') + '" data-act="pro-auto-lang-all"' + dis + '>' + esc(t('Semua bahasa (' + targets.length + ')', 'All languages (' + targets.length + ')')) + '</button>' +
				'</div>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="content" ' + (localState.autoScopes.content ? 'checked' : '') + dis + ' /> <span>' + esc(t('Konten utama, Elementor dan produk', 'Main content, Elementor and products')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="seo" ' + (localState.autoScopes.seo ? 'checked' : '') + dis + ' /> <span>' + esc(t('Slug URL (UTF-8) dan SEO meta', 'URL slug (UTF-8) and SEO meta')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="visual" ' + (localState.autoScopes.visual ? 'checked' : '') + dis + ' /> <span>' + esc(t('Header, meta, alt, placeholder, sidebar dan footer (' + visualCount + ' teks unik siap diterjemahkan)', 'Header, meta, alt, placeholder, sidebar and footer (' + visualCount + ' unique strings ready)')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="comments" ' + (localState.autoScopes.comments ? 'checked' : '') + dis + ' /> <span>' + esc(t('Komentar dan ulasan di halaman ini', 'Comments and reviews on this page')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="site" ' + (localState.autoScopes.site ? 'checked' : '') + dis + ' /> <span>' + esc(t('Identitas situs (judul dan slogan)', 'Site identity (title and tagline)')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="globalSharedUi" ' + (localState.autoScopes.globalSharedUi ? 'checked' : '') + dis + ' /> <span>' + esc(t('Simpan Header, Footer & Form sebagai Global (semua halaman)', 'Save Header, Footer & Form strings globally (site-wide)')) + '</span></label>' +
				'<label class="mlbs-le-check"><input type="checkbox" data-pro-scope="overwrite" ' + (localState.autoScopes.overwrite ? 'checked' : '') + dis + ' /> <span>' + esc(t('Timpa edit manual', 'Overwrite manual edits')) + '</span></label>' +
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
			if (localState.autoRunning) return true;
			localState.autoLangMode = 'current';
			api.renderSidebar();
			return true;
		}
		if (act === 'pro-auto-lang-all') {
			if (localState.autoRunning) return true;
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
			if (localState.autoRunning) return;
			var target = e.target;
			if (!target || !target.getAttribute) return;
			var key = target.getAttribute('data-pro-scope');
			if (key) {
				localState.autoScopes[key] = Boolean(target.checked);
				if (key === 'overwrite') {
					api.renderSidebar();
				}
			}
		});
	}

	api.renderSidebar();
})();
