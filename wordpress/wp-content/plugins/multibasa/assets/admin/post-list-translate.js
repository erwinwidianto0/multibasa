(function () {
	'use strict';

	var cfg = window.mlbsPostListConfig || null;
	if (!cfg || !cfg.restUrl) {
		return;
	}

	var uiLang = cfg.uiLang === 'en' ? 'en' : 'id';
	function t(idText, enText) {
		return uiLang === 'en' ? enText : idText;
	}

	function escHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function apiRequest(path, opts) {
		opts = opts || {};
		var headers = {
			'X-WP-Nonce': cfg.nonce || '',
		};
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
					var err = new Error(data.message || ('HTTP ' + res.status));
					err.status = res.status;
					throw err;
				}
				return data;
			});
		});
	}

	function statusLabel(st) {
		if (st === 'manual') return t('Edit Manual', 'Manual Edit');
		if (st === 'translated') return t('Tersimpan (AI)', 'Translated (AI)');
		if (st === 'outdated') return t('Perlu Update', 'Needs Update');
		if (st === 'running') return t('Menerjemahkan...', 'Translating...');
		if (st === 'error') return t('Gagal', 'Failed');
		return t('Belum', 'Pending');
	}

	function statusClass(st) {
		if (st === 'manual' || st === 'translated') return 'is-ok';
		if (st === 'outdated') return 'is-warn';
		if (st === 'running') return 'is-busy';
		if (st === 'error') return 'is-err';
		return '';
	}

	function safeUrl(raw) {
		var s = String(raw == null ? '' : raw).trim();
		if (!s || /[\x00-\x20\x7f"'`<>\\]/.test(s)) return '#';
		if (/^https?:\/\//i.test(s) || (s.charAt(0) === '/' && s.charAt(1) !== '/') || s.indexOf('admin.php') === 0 || s === '#') {
			return s;
		}
		return '#';
	}

	function updateTableRowBadges(postId, statuses) {
		var cleanPostId = Math.max(0, parseInt(postId, 10) || 0);
		if (!cleanPostId || !statuses) return;
		var container = document.querySelector('.mlbs-col-langs[data-post-id="' + cleanPostId + '"]');
		if (!container) return;
		Object.keys(statuses).forEach(function (loc) {
			var safeLoc = String(loc || '').replace(/[^a-zA-Z0-9_-]/g, '');
			if (!safeLoc) return;
			var pill = container.querySelector('.mlbs-col-pill[data-locale="' + safeLoc + '"]');
			if (!pill) return;
			var st = (statuses[loc] && statuses[loc].status) || 'untranslated';
			pill.classList.remove('is-ok', 'is-warn');
			if (st === 'translated' || st === 'manual') {
				pill.classList.add('is-ok');
			} else if (st === 'outdated') {
				pill.classList.add('is-warn');
			}
			var label = (cfg.catalog && cfg.catalog[loc] && cfg.catalog[loc].native) || loc;
			pill.title = label + ' — ' + statusLabel(st);
		});
	}

	var addons = window.mlbsPostListAddons = window.mlbsPostListAddons || {
		options: [],
		footerLinks: [],
		extraEditorFields: [],
	};

	var state = {
		open: false,
		mode: 'list', // list | edit
		posts: [], // [{ id, title, type }]
		statuses: {}, // { [locale]: { status } } for single post
		selectedLocales: {},
		extraOptions: {},
		includeSeo: true,
		includeComments: true,
		overwriteManual: false,
		running: false,
		cancelled: false,
		progressText: '',
		progressPct: 0,
		notice: null, // { type: 'ok'|'err', text: '' }
		editorData: null,
		savingEdit: false,
	};

	var backdropEl = null;

	function closeModal() {
		if (state.running) {
			state.cancelled = true;
		}
		state.open = false;
		state.mode = 'list';
		state.editorData = null;
		state.notice = null;
		if (backdropEl && backdropEl.parentNode) {
			backdropEl.parentNode.removeChild(backdropEl);
		}
		backdropEl = null;
	}

	function getSelectedLocalesList() {
		var targets = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
		return targets.filter(function (loc) {
			return Boolean(state.selectedLocales[loc]);
		});
	}

	function renderModal() {
		if (!state.open) return;

		if (!backdropEl) {
			backdropEl = document.createElement('div');
			backdropEl.className = 'mlbs-pl-backdrop';
			backdropEl.setAttribute('role', 'dialog');
			backdropEl.setAttribute('aria-modal', 'true');
			backdropEl.addEventListener('click', function (e) {
				if (e.target === backdropEl && !state.running) {
					closeModal();
				}
			});
			document.body.appendChild(backdropEl);
		}

		var targets = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
		var isSingle = state.posts.length === 1;
		var primaryPost = state.posts[0] || { id: 0, title: '', type: 'post' };

		if (state.mode === 'edit' && state.editorData) {
			renderSideBySideEditor(primaryPost);
			return;
		}

		var heading = isSingle
			? t('Terjemahkan Halaman — ', 'Translate Item — ') + (primaryPost.title || ('#' + primaryPost.id))
			: t('Terjemahkan ' + state.posts.length + ' Item Terpilih', 'Translate ' + state.posts.length + ' Selected Items');
		var sub = isSingle
			? ('#' + primaryPost.id + ' · ' + primaryPost.type + ' · ' + t('Pilih bahasa yang ingin diterjemahkan langsung untuk halaman ini.', 'Select target languages to translate this item immediately.'))
			: t('Terjemahkan seluruh item terpilih secara berurutan ke bahasa yang Anda centang.', 'Translate all selected items sequentially into your checked languages.');

		var rowsHtml = '';
		if (targets.length === 0) {
			rowsHtml =
				'<div class="mlbs-pl-notice is-err">' +
				escHtml(t('Belum ada bahasa target aktif. Tambahkan bahasa terlebih dahulu di pengaturan MultiBasa.', 'No target languages configured yet. Add languages in MultiBasa settings first.')) +
				' <a href="' + escHtml(safeUrl(cfg.languagesPageUrl)) + '">' + escHtml(t('Atur Bahasa', 'Configure Languages')) + '</a></div>';
		} else {
			rowsHtml = '<div class="mlbs-pl-list">' + targets.map(function (loc) {
				var meta = (cfg.catalog && cfg.catalog[loc]) || { native: loc, code: loc.slice(0, 2), flag: 'en' };
				var checked = Boolean(state.selectedLocales[loc]);
				var st = (state.statuses[loc] && state.statuses[loc].status) || 'untranslated';
				var safeFlagSlug = String(meta.flag || 'en').replace(/[^a-z0-9_-]/gi, '') || 'en';
				var flagSrc = safeUrl((cfg.flagsUrl || '') + safeFlagSlug + '.svg');
				return (
					'<div class="mlbs-pl-lang-row ' + (checked ? 'is-checked' : '') + '">' +
						'<label class="mlbs-pl-lang-left">' +
							'<input type="checkbox" data-action="toggle-loc" data-locale="' + escHtml(loc) + '" ' + (checked ? 'checked' : '') + ' ' + (state.running ? 'disabled' : '') + ' />' +
							'<img class="mlbs-pl-flag" src="' + escHtml(flagSrc) + '" alt="" aria-hidden="true" />' +
							'<div>' +
								'<div class="mlbs-pl-lang-name">' + escHtml(meta.native || loc) + '</div>' +
								'<div class="mlbs-pl-lang-code">' + escHtml(loc) + '</div>' +
							'</div>' +
						'</label>' +
						'<div class="mlbs-pl-lang-actions">' +
							(isSingle ? '<span class="mlbs-pl-badge ' + statusClass(st) + '">' + escHtml(statusLabel(st)) + '</span>' : '') +
							(isSingle
								? '<button type="button" class="mlbs-pl-btn mlbs-pl-btn-sm" data-action="translate-one" data-locale="' + escHtml(loc) + '" ' + (state.running ? 'disabled' : '') + '>' + escHtml(t('Terjemahkan', 'Translate')) + '</button>' +
								  '<button type="button" class="mlbs-pl-btn mlbs-pl-btn-sm" data-action="open-edit" data-locale="' + escHtml(loc) + '" ' + (state.running ? 'disabled' : '') + '>' + escHtml(t('Edit', 'Edit')) + '</button>'
								: '') +
						'</div>' +
					'</div>'
				);
			}).join('') + '</div>';
		}

		var chosenCount = getSelectedLocalesList().length;
		var seenAddonKeys = {};
		var addonOptHtml = (addons.options || []).map(function (opt) {
			if (!opt || opt.key === 'include_seo' || opt.key === 'include_slugs' || seenAddonKeys[opt.key]) {
				return '';
			}
			seenAddonKeys[opt.key] = true;
			var curVal = Object.prototype.hasOwnProperty.call(state.extraOptions, opt.key)
				? Boolean(state.extraOptions[opt.key])
				: Boolean(opt.defaultValue);
			state.extraOptions[opt.key] = curVal;
			return '<label><input type="checkbox" data-action="opt-addon" data-opt-key="' + escHtml(opt.key) + '" ' + (curVal ? 'checked' : '') + ' ' + (state.running ? 'disabled' : '') + ' /> ' + escHtml(t(opt.labelId, opt.labelEn)) + '</label>';
		}).join('');
		var customFooterLink = (addons.footerLinks && addons.footerLinks.length > 0) ? addons.footerLinks[0] : null;
		var footerHref = safeUrl(customFooterLink && customFooterLink.href ? customFooterLink.href : (cfg.contentPageUrl || '#'));
		var footerLabel = customFooterLink ? t(customFooterLink.labelId, customFooterLink.labelEn) : t('Buka Pengelola Konten', 'Open Content Manager');

		var html =
			'<div class="mlbs-pl-modal">' +
				'<div class="mlbs-pl-head">' +
					'<div>' +
						'<h3 class="mlbs-pl-title">' + escHtml(heading) + '</h3>' +
						'<p class="mlbs-pl-sub">' + escHtml(sub) + '</p>' +
					'</div>' +
					'<button type="button" class="mlbs-pl-btn mlbs-pl-btn-sm" data-action="close" ' + (state.running ? 'disabled' : '') + '>' + escHtml(t('Tutup', 'Close')) + '</button>' +
				'</div>' +
				'<div class="mlbs-pl-body">' +
					(state.notice
						? '<div class="mlbs-pl-notice ' + (state.notice.type === 'err' ? 'is-err' : '') + '">' + escHtml(state.notice.text) + '</div>'
						: '') +
					(state.running
						? '<div class="mlbs-pl-progress">' +
							'<div style="display:flex;justify-content:space-between;gap:8px;"><span>' + escHtml(state.progressText) + '</span><strong>' + state.progressPct + '%</strong></div>' +
							'<div class="mlbs-pl-bar"><div class="mlbs-pl-bar-fill" style="width:' + state.progressPct + '%"></div></div>' +
						  '</div>'
						: '') +
					(targets.length > 0
						? '<div class="mlbs-pl-toolbar">' +
							'<span style="font-size:12.5px;font-weight:600;color:#475569;">' + escHtml(t('Bahasa Target (' + chosenCount + '/' + targets.length + ' dipilih)', 'Target Languages (' + chosenCount + '/' + targets.length + ' selected)')) + '</span>' +
							'<div style="display:flex;gap:6px;">' +
								'<button type="button" class="mlbs-pl-btn mlbs-pl-btn-sm" data-action="select-all" ' + (state.running ? 'disabled' : '') + '>' + escHtml(t('Pilih Semua', 'Select All')) + '</button>' +
								(isSingle ? '<button type="button" class="mlbs-pl-btn mlbs-pl-btn-sm" data-action="select-missing" ' + (state.running ? 'disabled' : '') + '>' + escHtml(t('Belum Saja', 'Untranslated Only')) + '</button>' : '') +
								'<button type="button" class="mlbs-pl-btn mlbs-pl-btn-sm" data-action="select-none" ' + (state.running ? 'disabled' : '') + '>' + escHtml(t('Kosongkan', 'Clear')) + '</button>' +
							'</div>' +
						  '</div>'
						: '') +
					rowsHtml +
					'<div class="mlbs-pl-options">' +
						addonOptHtml +
						'<label><input type="checkbox" data-action="opt-seo" ' + (state.includeSeo ? 'checked' : '') + ' ' + (state.running ? 'disabled' : '') + ' /> ' + escHtml(t('Sertakan Slug URL (UTF-8) & SEO Meta', 'Include URL Slug (UTF-8) & SEO Meta')) + '</label>' +
						'<label><input type="checkbox" data-action="opt-comments" ' + (state.includeComments ? 'checked' : '') + ' ' + (state.running ? 'disabled' : '') + ' /> ' + escHtml(t('Sertakan Komentar / Ulasan', 'Include Comments / Reviews')) + '</label>' +
						'<label><input type="checkbox" data-action="opt-overwrite" ' + (state.overwriteManual ? 'checked' : '') + ' ' + (state.running ? 'disabled' : '') + ' /> ' + escHtml(t('Timpa Edit Manual', 'Overwrite Manual Edits')) + '</label>' +
					'</div>' +
				'</div>' +
				'<div class="mlbs-pl-foot">' +
					'<a class="mlbs-pl-btn mlbs-pl-btn-sm" href="' + escHtml(footerHref) + '">' + escHtml(footerLabel) + '</a>' +
					'<div style="display:flex;gap:8px;">' +
						(state.running
							? '<button type="button" class="mlbs-pl-btn mlbs-pl-btn-danger" data-action="stop">' + escHtml(t('Hentikan', 'Stop')) + '</button>'
							: '<button type="button" class="mlbs-pl-btn" data-action="close">' + escHtml(t('Batal', 'Cancel')) + '</button>' +
							  '<button type="button" class="mlbs-pl-btn mlbs-pl-btn-primary" data-action="translate-selected" ' + (chosenCount === 0 || targets.length === 0 ? 'disabled' : '') + '>' +
								escHtml(t('Terjemahkan Terpilih (' + chosenCount + ' Bahasa)', 'Translate Selected (' + chosenCount + ' Languages)')) +
							  '</button>') +
					'</div>' +
				'</div>' +
			'</div>';

		backdropEl.innerHTML = html;
		bindModalEvents();
	}

	function renderSideBySideEditor(primaryPost) {
		var ed = state.editorData;
		var meta = (cfg.catalog && cfg.catalog[ed.locale]) || { native: ed.locale, dir: 'ltr' };
		var dir = meta.dir === 'rtl' ? 'rtl' : 'ltr';
		var baseFields = (ed.is_elementor && Array.isArray(ed.elementor_fields) && ed.elementor_fields.length > 0)
			? ['post_title', 'post_excerpt']
			: ['post_title', 'post_excerpt', 'post_content'];

		var fieldLabels = {
			post_title: t('Judul', 'Title'),
			slug: t('Slug URL (UTF-8)', 'URL Slug (UTF-8)'),
			post_excerpt: t('Ringkasan (Excerpt)', 'Excerpt'),
			post_content: t('Konten Utama', 'Main Content'),
			seo_title: 'SEO Title',
			meta_description: t('SEO Meta Deskripsi', 'SEO Meta Description'),
			focus_keyword: 'Focus Keyword',
		};

		if (ed.source && Object.prototype.hasOwnProperty.call(ed.source, 'slug')) {
			baseFields.splice(1, 0, 'slug');
		}
		['seo_title', 'meta_description', 'focus_keyword'].forEach(function (sf) {
			if (ed.source && Object.prototype.hasOwnProperty.call(ed.source, sf)) {
				baseFields.push(sf);
			}
		});

		(addons.extraEditorFields || []).forEach(function (ef) {
			if (ef && ef.key && baseFields.indexOf(ef.key) === -1 && ed.source && Object.prototype.hasOwnProperty.call(ed.source, ef.key)) {
				var idx = ef.afterKey ? baseFields.indexOf(ef.afterKey) : -1;
				if (idx >= 0) {
					baseFields.splice(idx + 1, 0, ef.key);
				} else {
					baseFields.push(ef.key);
				}
				fieldLabels[ef.key] = ef.label || ef.key;
			}
		});

		var fieldsHtml = baseFields.map(function (fk) {
			var srcVal = (ed.source && ed.source[fk]) || '';
			var trVal = (ed.translations && ed.translations[fk]) || '';
			var isArea = fk === 'post_content' || fk === 'post_excerpt' || fk === 'meta_description';
			return (
				'<div class="mlbs-pl-field">' +
					'<div class="mlbs-pl-field-label">' + escHtml(fieldLabels[fk] || fk) + '</div>' +
					'<div class="mlbs-pl-split">' +
						'<div class="mlbs-pl-src">' + escHtml(srcVal || '—') + '</div>' +
						(isArea
							? '<textarea class="mlbs-pl-textarea" dir="' + dir + '" rows="' + (fk === 'post_content' ? 6 : 3) + '" data-edit-field="' + escHtml(fk) + '">' + escHtml(trVal) + '</textarea>'
							: '<input type="text" class="mlbs-pl-input" dir="' + dir + '" data-edit-field="' + escHtml(fk) + '" value="' + escHtml(trVal) + '" />') +
					'</div>' +
				'</div>'
			);
		}).join('');

		if (ed.is_elementor && Array.isArray(ed.elementor_fields) && ed.elementor_fields.length > 0) {
			fieldsHtml +=
				'<div style="padding-top:10px;border-top:1px solid #e2e8f0;font-size:12.5px;font-weight:600;color:#0f766e;">' +
				escHtml(t('Blok Elementor (' + ed.elementor_fields.length + ' blok — style & layout tetap utuh)', 'Elementor Blocks (' + ed.elementor_fields.length + ' blocks — styles & layout preserved)')) +
				'</div>' +
				ed.elementor_fields.map(function (ef, idx) {
					return (
						'<div class="mlbs-pl-field">' +
							'<div class="mlbs-pl-field-label">' + escHtml(ef.label || ef.path) + '</div>' +
							'<div class="mlbs-pl-split">' +
								'<div class="mlbs-pl-src">' + escHtml(ef.source || '') + '</div>' +
								'<textarea class="mlbs-pl-textarea" dir="' + dir + '" rows="' + ((ef.source || '').length > 140 ? 5 : 3) + '" data-el-idx="' + idx + '">' + escHtml(ef.translated || '') + '</textarea>' +
							'</div>' +
						'</div>'
					);
				}).join('');
		}

		backdropEl.innerHTML =
			'<div class="mlbs-pl-modal is-wide">' +
				'<div class="mlbs-pl-head">' +
					'<div>' +
						'<h3 class="mlbs-pl-title">' + escHtml(t('Edit Side-by-Side — ', 'Side-by-Side Edit — ') + (primaryPost.title || ('#' + primaryPost.id)) + ' (' + (meta.native || ed.locale) + ')') + '</h3>' +
						'<p class="mlbs-pl-sub">' + escHtml(t('Menyimpan dari sini otomatis mengunci terjemahan sebagai Edit Manual.', 'Saving here locks the translation as a Manual Edit.')) + '</p>' +
					'</div>' +
					'<button type="button" class="mlbs-pl-btn mlbs-pl-btn-sm" data-action="back-list">' + escHtml(t('Kembali', 'Back')) + '</button>' +
				'</div>' +
				'<div class="mlbs-pl-body">' +
					(state.notice
						? '<div class="mlbs-pl-notice ' + (state.notice.type === 'err' ? 'is-err' : '') + '">' + escHtml(state.notice.text) + '</div>'
						: '') +
					fieldsHtml +
				'</div>' +
				'<div class="mlbs-pl-foot">' +
					'<button type="button" class="mlbs-pl-btn" data-action="back-list">' + escHtml(t('Kembali ke Daftar Bahasa', 'Back to Languages')) + '</button>' +
					'<button type="button" class="mlbs-pl-btn mlbs-pl-btn-primary" data-action="save-edit" ' + (state.savingEdit ? 'disabled' : '') + '>' +
						escHtml(state.savingEdit ? t('Menyimpan...', 'Saving...') : t('Simpan Edit Manual', 'Save Manual Edit')) +
					'</button>' +
				'</div>' +
			'</div>';

		bindModalEvents();
	}

	function bindModalEvents() {
		if (!backdropEl) return;

		backdropEl.querySelectorAll('[data-action]').forEach(function (el) {
			var action = el.getAttribute('data-action');
			if (el.tagName === 'INPUT' && el.type === 'checkbox') {
				el.addEventListener('change', function () {
					if (action === 'toggle-loc') {
						var loc = el.getAttribute('data-locale');
						state.selectedLocales[loc] = el.checked;
						renderModal();
					} else if (action === 'opt-addon') {
						var optKey = el.getAttribute('data-opt-key');
						if (optKey) state.extraOptions[optKey] = el.checked;
					} else if (action === 'opt-seo') {
						state.includeSeo = el.checked;
					} else if (action === 'opt-comments') {
						state.includeComments = el.checked;
					} else if (action === 'opt-overwrite') {
						state.overwriteManual = el.checked;
					}
				});
				return;
			}

			el.addEventListener('click', function () {
				if (action === 'close') {
					closeModal();
				} else if (action === 'stop') {
					state.cancelled = true;
					state.progressText = t('Menghentikan setelah langkah saat ini...', 'Stopping after current step...');
					renderModal();
				} else if (action === 'select-all') {
					(cfg.targetLocales || []).forEach(function (loc) {
						state.selectedLocales[loc] = true;
					});
					renderModal();
				} else if (action === 'select-none') {
					(cfg.targetLocales || []).forEach(function (loc) {
						state.selectedLocales[loc] = false;
					});
					renderModal();
				} else if (action === 'select-missing') {
					(cfg.targetLocales || []).forEach(function (loc) {
						var st = (state.statuses[loc] && state.statuses[loc].status) || 'untranslated';
						state.selectedLocales[loc] = st === 'untranslated' || st === 'outdated';
					});
					renderModal();
				} else if (action === 'translate-one') {
					var locOne = el.getAttribute('data-locale');
					runTranslateSequence([locOne]);
				} else if (action === 'translate-selected') {
					runTranslateSequence(getSelectedLocalesList());
				} else if (action === 'open-edit') {
					var locEdit = el.getAttribute('data-locale');
					openSideBySideEditor(state.posts[0].id, locEdit);
				} else if (action === 'back-list') {
					state.mode = 'list';
					state.editorData = null;
					state.notice = null;
					renderModal();
				} else if (action === 'save-edit') {
					saveSideBySideEdit();
				}
			});
		});

		backdropEl.querySelectorAll('[data-edit-field]').forEach(function (inp) {
			inp.addEventListener('input', function () {
				if (!state.editorData) return;
				var fk = inp.getAttribute('data-edit-field');
				state.editorData.translations[fk] = inp.value;
			});
		});

		backdropEl.querySelectorAll('[data-el-idx]').forEach(function (inp) {
			inp.addEventListener('input', function () {
				if (!state.editorData || !Array.isArray(state.editorData.elementor_fields)) return;
				var idx = Number(inp.getAttribute('data-el-idx'));
				if (state.editorData.elementor_fields[idx]) {
					state.editorData.elementor_fields[idx].translated = inp.value;
				}
			});
		});
	}

	function runTranslateSequence(locales) {
		if (!locales || locales.length === 0 || state.posts.length === 0 || state.running) {
			return;
		}
		state.running = true;
		state.cancelled = false;
		state.notice = null;
		state.progressPct = 4;

		var tasks = [];
		state.posts.forEach(function (p) {
			locales.forEach(function (loc) {
				tasks.push({ post: p, locale: loc });
			});
		});

		var done = 0;
		var okCount = 0;
		var errCount = 0;
		var lastErr = '';

		function nextTask() {
			if (state.cancelled || done >= tasks.length) {
				state.running = false;
				state.progressPct = 100;
				if (state.cancelled) {
					state.notice = { type: 'ok', text: t('Proses dihentikan. ' + okCount + ' terjemahan sudah tersimpan.', 'Stopped. ' + okCount + ' translations saved.') };
				} else if (errCount === 0) {
					state.notice = { type: 'ok', text: t('Selesai! ' + okCount + ' terjemahan berhasil disimpan.', 'Done! ' + okCount + ' translations saved successfully.') };
				} else {
					state.notice = { type: 'err', text: t('Selesai: ' + okCount + ' berhasil, ' + errCount + ' gagal. ' + lastErr, 'Finished: ' + okCount + ' succeeded, ' + errCount + ' failed. ' + lastErr) };
				}
				renderModal();
				return;
			}

			var cur = tasks[done];
			var meta = (cfg.catalog && cfg.catalog[cur.locale]) || { native: cur.locale };
			state.progressText =
				t('Menerjemahkan ', 'Translating ') +
				'(' + (done + 1) + '/' + tasks.length + ') · ' +
				(cur.post.title || ('#' + cur.post.id)) + ' → ' + (meta.native || cur.locale) + '...';
			state.progressPct = Math.max(5, Math.round((done / tasks.length) * 100));
			if (state.posts.length === 1) {
				state.statuses[cur.locale] = { status: 'running' };
			}
			renderModal();

			var postBody = Object.assign(
				{
					post_id: cur.post.id,
					target_locale: cur.locale,
					overwrite_manual: state.overwriteManual,
					include_seo: state.includeSeo,
					include_slugs: state.includeSeo,
					include_comments: state.includeComments,
				},
				state.extraOptions || {}
			);
			apiRequest('/translate/post', {
				method: 'POST',
				body: postBody,
			})
				.then(function (res) {
					okCount += 1;
					if (res && res.statuses) {
						if (state.posts.length === 1) {
							state.statuses = res.statuses;
						}
						updateTableRowBadges(cur.post.id, res.statuses);
					} else if (state.posts.length === 1) {
						state.statuses[cur.locale] = { status: 'translated' };
					}
				})
				.catch(function (err) {
					errCount += 1;
					lastErr = err.message || '';
					if (state.posts.length === 1) {
						state.statuses[cur.locale] = { status: 'error' };
					}
				})
				.finally(function () {
					done += 1;
					nextTask();
				});
		}

		nextTask();
	}

	function openSideBySideEditor(postId, locale) {
		state.notice = null;
		apiRequest('/translate/post/' + postId + '?locale=' + encodeURIComponent(locale))
			.then(function (data) {
				state.editorData = data;
				state.mode = 'edit';
				renderModal();
			})
			.catch(function (err) {
				state.notice = { type: 'err', text: err.message || t('Gagal memuat editor.', 'Failed to load editor.') };
				renderModal();
			});
	}

	function saveSideBySideEdit() {
		if (!state.editorData || state.savingEdit) return;
		state.savingEdit = true;
		renderModal();

		var elEdits = {};
		if (Array.isArray(state.editorData.elementor_fields)) {
			state.editorData.elementor_fields.forEach(function (ef) {
				elEdits[ef.path] = ef.translated || '';
			});
		}

		apiRequest('/translate/post/' + state.editorData.post_id + '/manual', {
			method: 'POST',
			body: {
				locale: state.editorData.locale,
				translations: state.editorData.translations || {},
				elementor_fields: elEdits,
			},
		})
			.then(function () {
				state.savingEdit = false;
				var pid = state.editorData.post_id;
				var loc = state.editorData.locale;
				state.statuses[loc] = { status: 'manual' };
				updateTableRowBadges(pid, state.statuses);
				state.mode = 'list';
				state.editorData = null;
				state.notice = { type: 'ok', text: t('Edit manual tersimpan dan dikunci agar tidak tertimpa AI.', 'Manual edit saved and locked from AI overwrites.') };
				renderModal();
			})
			.catch(function (err) {
				state.savingEdit = false;
				state.notice = { type: 'err', text: err.message || t('Gagal menyimpan perubahan.', 'Failed to save changes.') };
				renderModal();
			});
	}

	function openForSinglePost(postId, postTitle, postType, focusLocale) {
		var targets = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
		state.open = true;
		state.mode = 'list';
		state.posts = [{ id: Number(postId), title: postTitle || ('#' + postId), type: postType || 'post' }];
		state.statuses = {};
		state.selectedLocales = {};
		state.notice = null;
		state.running = false;
		state.cancelled = false;

		targets.forEach(function (loc) {
			state.selectedLocales[loc] = focusLocale ? loc === focusLocale : true;
		});

		renderModal();

		if (targets.length > 0) {
			apiRequest('/translate/post/' + postId + '?locale=' + encodeURIComponent(focusLocale || targets[0]))
				.then(function (data) {
					if (data && data.statuses) {
						state.statuses = data.statuses;
						updateTableRowBadges(postId, data.statuses);
						if (!focusLocale) {
							var missing = targets.filter(function (loc) {
								var st = (data.statuses[loc] && data.statuses[loc].status) || 'untranslated';
								return st === 'untranslated' || st === 'outdated';
							});
							targets.forEach(function (loc) {
								state.selectedLocales[loc] = missing.length > 0 ? missing.indexOf(loc) !== -1 : true;
							});
						}
						renderModal();
					}
				})
				.catch(function () {});
		}
	}

	function openForMultiplePosts(postItems) {
		var targets = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
		state.open = true;
		state.mode = 'list';
		state.posts = postItems;
		state.statuses = {};
		state.selectedLocales = {};
		state.notice = null;
		state.running = false;
		state.cancelled = false;
		targets.forEach(function (loc) {
			state.selectedLocales[loc] = true;
		});
		renderModal();
	}

	// Event delegation on WP Post/Page/Product list table
	document.addEventListener('click', function (e) {
		var rowLink = e.target.closest('.mlbs-row-translate-link');
		if (rowLink) {
			e.preventDefault();
			openForSinglePost(
				rowLink.getAttribute('data-post-id'),
				rowLink.getAttribute('data-post-title'),
				rowLink.getAttribute('data-post-type'),
				null
			);
			return;
		}

		var colPill = e.target.closest('.mlbs-col-pill');
		if (colPill) {
			e.preventDefault();
			var wrap = colPill.closest('.mlbs-col-langs');
			if (!wrap) return;
			openForSinglePost(
				wrap.getAttribute('data-post-id'),
				wrap.getAttribute('data-post-title'),
				wrap.getAttribute('data-post-type'),
				colPill.getAttribute('data-locale')
			);
		}
	});

	// Intercept WP Bulk Action "Translate with MultiBasa" directly in the browser without full page reload
	var postsFilterForm = document.getElementById('posts-filter');
	if (postsFilterForm) {
		postsFilterForm.addEventListener('submit', function (e) {
			var topSel = document.getElementById('bulk-action-selector-top');
			var botSel = document.getElementById('bulk-action-selector-bottom');
			var chosen = (topSel && topSel.value === 'mlbs_translate_selected') || (botSel && botSel.value === 'mlbs_translate_selected');
			if (!chosen) return;

			e.preventDefault();
			var checkedBoxes = postsFilterForm.querySelectorAll('tbody input[name="post[]"]:checked');
			var items = [];
			checkedBoxes.forEach(function (cb) {
				var tr = cb.closest('tr');
				var titleEl = tr ? tr.querySelector('.row-title') : null;
				items.push({
					id: Number(cb.value),
					title: titleEl ? titleEl.textContent.trim() : ('#' + cb.value),
					type: cfg.currentPostType || 'post',
				});
			});
			if (items.length === 0) {
				window.alert(t('Pilih minimal 1 postingan/halaman/produk terlebih dahulu.', 'Please select at least 1 post, page, or product first.'));
				return;
			}
			openForMultiplePosts(items);
		});
	}

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && state.open && !state.running) {
			closeModal();
		}
	});
})();

