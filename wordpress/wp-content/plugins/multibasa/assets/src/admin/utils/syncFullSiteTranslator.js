import { api } from '../api/client';

/**
 * Resolve normalized 7-scope object while staying backward compatible with legacy 5-scope callers.
 */
function normalizeScopes(scopes = {}) {
	return {
		content: Boolean(scopes.content),
		templates: scopes.templates !== undefined ? Boolean(scopes.templates) : Boolean(scopes.content),
		slugs: Boolean(scopes.slugs),
		seo: Boolean(scopes.seo),
		menusMedia: Boolean(scopes.menusMedia),
		termsSite: Boolean(scopes.termsSite),
		optionsGettext: scopes.optionsGettext !== undefined ? Boolean(scopes.optionsGettext) : Boolean(scopes.termsSite),
	};
}

/**
 * Interactive browser-paced full-site translator ("Translate All") without background WP-Cron queues.
 *
 * Covers 100% of MultiBasa's database & catalog scopes:
 * 1. Content & Products (Posts, Pages, CPTs, WooCommerce, Comments, Author Bios, Archives)
 * 2. Template, Header & Footer Blocks (Elementor Library non-kit, wp_template_part, wp_template, wp_block, theme blocks)
 * 3. URL Slugs (UTF-8, public posts & products only)
 * 4. SEO & Meta (public posts & products only)
 * 5. Navigation Menus & Media Library (Alt Text + Captions)
 * 6. Taxonomies, Site Identity & Classic/HTML/Block Widgets
 * 7. Theme & Plugin Options (admin_texts), Official WP Core + Plugin/Theme Packs & Active .po/.mo Catalogs
 */
export function buildSyncTranslationSummary({ inventory, locales, scopes, onlyUntranslated = true, overwriteManual = false, t }) {
	const counts = inventory?.counts || {};
	const pendingCounts = inventory?.pending_counts || {};
	const locList = Array.isArray(locales) ? locales : [];
	const locCount = locList.length;
	const activeScopes = normalizeScopes(scopes);
	const usePending = Boolean(onlyUntranslated && !overwriteManual && inventory?.pending_by_locale);

	const sumPending = (getter, fullCountPerLocale) => {
		if (!usePending) {
			return Number(fullCountPerLocale || 0) * locCount;
		}
		return locList.reduce((acc, loc) => acc + Number(getter(pendingCounts[loc] || {}) || 0), 0);
	};

	const totalContentPerLoc =
		Number(counts.posts || 0) +
		Number(counts.products || 0) +
		Number(counts.comments || 0) +
		Number(counts.users || 0) +
		Number(counts.archives || 0);
	const totalPublicPostsPerLoc = Number(counts.posts || 0) + Number(counts.products || 0);
	const totalTemplatesPerLoc = Number(counts.templates || 0);
	const totalMenusMediaPerLoc = Number(counts.menus || 0) + Number(counts.media || 0);
	const totalTermsSitePerLoc = Number(counts.terms || 0) + Number(counts.site_widgets || 0);
	const totalOptionsGettextPerLoc = Number(counts.admin_texts || 0) + Number(counts.gettext_domains || 0);

	const scopeTotals = {
		content: totalContentPerLoc * locCount,
		templates: totalTemplatesPerLoc * locCount,
		slugs: totalPublicPostsPerLoc * locCount,
		seo: totalPublicPostsPerLoc * locCount,
		menusMedia: totalMenusMediaPerLoc * locCount,
		termsSite: totalTermsSitePerLoc * locCount,
		optionsGettext: totalOptionsGettextPerLoc * locCount,
	};

	const scopeRemaining = {
		content: sumPending(
			(p) => (p.posts || 0) + (p.products || 0) + (p.comments || 0) + (p.users || 0) + (p.archives || 0),
			totalContentPerLoc
		),
		templates: sumPending((p) => p.templates || 0, totalTemplatesPerLoc),
		slugs: sumPending((p) => p.slugs || 0, totalPublicPostsPerLoc),
		seo: sumPending((p) => p.seo || 0, totalPublicPostsPerLoc),
		menusMedia: sumPending((p) => (p.menus || 0) + (p.media || 0), totalMenusMediaPerLoc),
		termsSite: sumPending((p) => (p.terms || 0) + (p.site_widgets || 0), totalTermsSitePerLoc),
		optionsGettext: sumPending((p) => (p.admin_texts || 0) + (p.gettext_domains || 0), totalOptionsGettextPerLoc),
	};

	const parts = [];
	let totalSelectedItems = 0;

	if (activeScopes.content && scopeRemaining.content > 0) {
		totalSelectedItems += scopeRemaining.content;
		parts.push(t(`${scopeRemaining.content} konten/produk/komentar`, `${scopeRemaining.content} content/products/community`));
	}
	if (activeScopes.templates && scopeRemaining.templates > 0) {
		totalSelectedItems += scopeRemaining.templates;
		parts.push(t(`${scopeRemaining.templates} blok template/header/footer`, `${scopeRemaining.templates} template/header/footer blocks`));
	}
	if (activeScopes.slugs && scopeRemaining.slugs > 0) {
		totalSelectedItems += scopeRemaining.slugs;
		parts.push(t(`${scopeRemaining.slugs} Slug URL`, `${scopeRemaining.slugs} URL Slugs`));
	}
	if (activeScopes.seo && scopeRemaining.seo > 0) {
		totalSelectedItems += scopeRemaining.seo;
		parts.push(t(`${scopeRemaining.seo} SEO & Meta`, `${scopeRemaining.seo} SEO & Meta`));
	}
	if (activeScopes.menusMedia && scopeRemaining.menusMedia > 0) {
		totalSelectedItems += scopeRemaining.menusMedia;
		parts.push(t(`${scopeRemaining.menusMedia} menu/media`, `${scopeRemaining.menusMedia} menus/media`));
	}
	if (activeScopes.termsSite && scopeRemaining.termsSite > 0) {
		totalSelectedItems += scopeRemaining.termsSite;
		parts.push(t(`${scopeRemaining.termsSite} taksonomi/situs/widget`, `${scopeRemaining.termsSite} taxonomies/site/widgets`));
	}
	if (activeScopes.optionsGettext && scopeRemaining.optionsGettext > 0) {
		totalSelectedItems += scopeRemaining.optionsGettext;
		parts.push(t(`${scopeRemaining.optionsGettext} opsi tema/plugin & domain .po/.mo`, `${scopeRemaining.optionsGettext} theme/plugin options & .po/.mo domains`));
	}

	const anySelected = Object.values(activeScopes).some(Boolean);
	let summaryText = '';
	if (!anySelected) {
		summaryText = t('Pilih minimal satu cakupan di atas.', 'Select at least one scope above.');
	} else if (totalSelectedItems === 0 && usePending) {
		summaryText = t(
			`Semua cakupan terpilih sudah 100% diterjemahkan untuk ${locCount} bahasa! Hapus centang "Hanya yang belum diterjemahkan" bila ingin memproses ulang.`,
			`All selected scopes are already 100% translated across ${locCount} language(s)! Uncheck "Untranslated & outdated only" to reprocess.`
		);
	} else {
		summaryText = `${parts.join(' · ')} (${locCount} ${t('bahasa', 'language(s)')})`;
	}

	return {
		summaryText,
		parts,
		scopeRemaining,
		scopeTotals,
		totalSelectedItems,
	};
}

export async function runSyncFullSiteTranslation({
	inventory,
	locales,
	scopes,
	onlyUntranslated = true,
	overwriteManual = false,
	onProgress,
	shouldAbort,
	t,
}) {
	if (!inventory || !Array.isArray(locales) || locales.length === 0) {
		return { aborted: false, completed: 0, total: 0, errors: [] };
	}

	const activeScopes = normalizeScopes(scopes);
	const aborted = () => typeof shouldAbort === 'function' && Boolean(shouldAbort());
	const usePending = Boolean(onlyUntranslated && !overwriteManual && inventory?.pending_by_locale);
	const allPublicIds = [...(inventory.post_ids || []), ...(inventory.product_ids || [])];
	const allTemplateIds = inventory.template_ids || [];
	const allAdminTextKeys = inventory.admin_text_keys || [];
	const tasks = [];

	locales.forEach((locale) => {
		const pend = usePending ? inventory.pending_by_locale?.[locale] || {} : null;

		const contentPostIds = pend
			? [...(pend.post_ids || []), ...(pend.product_ids || [])]
			: allPublicIds;
		const templateIds = pend ? pend.template_ids || [] : allTemplateIds;
		const commentIds = pend ? pend.comment_ids || [] : inventory.comment_ids || [];
		const userIds = pend ? pend.user_ids || [] : inventory.user_ids || [];
		const archiveSlugs = pend ? pend.archive_slugs || [] : inventory.archive_slugs || [];
		const slugIds = pend ? pend.slug_ids || [] : allPublicIds;
		const seoIds = pend ? pend.seo_ids || [] : allPublicIds;
		const menuIds = pend ? pend.menu_item_ids || [] : inventory.menu_item_ids || [];
		const mediaIds = pend ? pend.media_ids || [] : inventory.media_ids || [];
		const termIds = pend ? pend.term_ids || [] : inventory.term_ids || [];
		const needsSiteWidgets = pend ? Boolean(pend.site_widgets_needed) : true;
		const adminTextKeys = pend ? pend.admin_text_keys || [] : allAdminTextKeys;
		const gettextDomains = pend ? pend.gettext_domains || [] : inventory.gettext_domains || [];

		// 1. Official WordPress Core + Active Plugin/Theme Language Packs (free, fast, runs BEFORE AI Gettext)
		if (activeScopes.optionsGettext && locale !== 'en_US' && (!usePending || gettextDomains.length > 0)) {
			tasks.push({
				label: `${locale} · ${t('Paket Bahasa Resmi WP Core, Tema & Plugin', 'Official WP Core, Theme & Plugin Language Packs')}`,
				run: () => api.installCoreLanguagePacks([locale], { includePluginsThemes: true }),
			});
		}

		// 2. Site Identity, Widgets (Text + Custom HTML + Block) & Taxonomies
		if (activeScopes.termsSite) {
			if (needsSiteWidgets) {
				tasks.push({
					label: `${locale} · ${t('Identitas Situs & Widget', 'Site Identity & Widgets')}`,
					run: () => api.translateSite(locale, overwriteManual),
				});
			}
			termIds.forEach((tid) => {
				tasks.push({
					label: `${locale} · ${t(`Taksonomi #${tid}`, `Taxonomy Term #${tid}`)}`,
					run: () => api.translateItemAi({ item_kind: 'term', item_id: String(tid), locale, overwrite_manual: overwriteManual }),
				});
			});
		}

		// 3. Public Content & Products + Comments, Author Bios & CPT Archives
		if (activeScopes.content) {
			contentPostIds.forEach((pid) => {
				tasks.push({
					label: `${locale} · ${t(`Konten #${pid}`, `Content #${pid}`)}`,
					run: () =>
						api.translatePost(pid, locale, overwriteManual, {
							include_seo: false,
							include_slugs: false,
							include_comments: false,
						}),
				});
			});
			commentIds.forEach((cid) => {
				tasks.push({
					label: `${locale} · ${t(`Komentar #${cid}`, `Comment #${cid}`)}`,
					run: () => api.translateItemAi({ item_kind: 'comment', item_id: String(cid), locale, overwrite_manual: overwriteManual }),
				});
			});
			userIds.forEach((uid) => {
				tasks.push({
					label: `${locale} · ${t(`Bio Penulis #${uid}`, `Author Bio #${uid}`)}`,
					run: () => api.translateItemAi({ item_kind: 'user', item_id: String(uid), locale, overwrite_manual: overwriteManual }),
				});
			});
			archiveSlugs.forEach((slug) => {
				tasks.push({
					label: `${locale} · ${t(`Arsip CPT (${slug})`, `CPT Archive (${slug})`)}`,
					run: () => api.translateItemAi({ item_kind: 'archive', item_id: String(slug), locale, overwrite_manual: overwriteManual }),
				});
			});
		}

		// 4. Template, Header, Footer, Synced Pattern & Theme Content Blocks (zero wasted Slug/SEO calls!)
		if (activeScopes.templates) {
			templateIds.forEach((pid) => {
				tasks.push({
					label: `${locale} · ${t(`Blok Template #${pid}`, `Template Block #${pid}`)}`,
					run: () =>
						api.translatePost(pid, locale, overwriteManual, {
							include_seo: false,
							include_slugs: false,
							include_comments: false,
						}),
				});
			});
		}

		// 5. URL Slugs (UTF-8, public posts & products only)
		if (activeScopes.slugs) {
			slugIds.forEach((pid) => {
				tasks.push({
					label: `${locale} · ${t(`Slug URL #${pid}`, `URL Slug #${pid}`)}`,
					run: () => api.saveSlug({ post_id: pid, locale, action: 'ai', overwrite_manual: overwriteManual }),
				});
			});
		}

		// 6. SEO & Meta (public posts & products only)
		if (activeScopes.seo) {
			seoIds.forEach((pid) => {
				tasks.push({
					label: `${locale} · ${t(`SEO Meta #${pid}`, `SEO Meta #${pid}`)}`,
					run: () => api.saveSeoMeta({ post_id: pid, locale, action: 'ai', overwrite_manual: overwriteManual }),
				});
			});
		}

		// 7. Navigation Menus & Media Library
		if (activeScopes.menusMedia) {
			menuIds.forEach((mid) => {
				tasks.push({
					label: `${locale} · ${t(`Item Menu #${mid}`, `Menu Item #${mid}`)}`,
					run: () => api.saveMenuMedia({ kind: 'menu', id: mid, locale, action: 'ai', overwrite_manual: overwriteManual }),
				});
			});
			mediaIds.forEach((aid) => {
				tasks.push({
					label: `${locale} · ${t(`Media #${aid}`, `Media #${aid}`)}`,
					run: () => api.saveMenuMedia({ kind: 'media', id: aid, locale, action: 'ai', overwrite_manual: overwriteManual }),
				});
			});
		}

		// 8. Theme & Plugin Options (`admin_texts` / `wpml-config.xml`) in 20-key chunks
		if (activeScopes.optionsGettext && adminTextKeys.length > 0) {
			for (let offset = 0; offset < adminTextKeys.length; offset += 20) {
				const chunk = adminTextKeys.slice(offset, offset + 20);
				const batchNum = Math.floor(offset / 20) + 1;
				tasks.push({
					label: `${locale} · ${t(`Opsi Tema & Plugin (batch ${batchNum})`, `Theme & Plugin Options (batch ${batchNum})`)}`,
					run: () =>
						api.aiTranslateAdminTexts({
							locale,
							field_keys: chunk,
							overwrite_manual: overwriteManual,
						}),
				});
			}
		}

		// 9. Active `.po/.mo` Gettext domains — runs to true completion (remaining === 0) with 3-error circuit breaker
		if (activeScopes.optionsGettext) {
			gettextDomains.forEach((dom) => {
				const domainSlug = typeof dom === 'string' ? dom : dom?.domain;
				if (!domainSlug) return;
				tasks.push({
					label: `${locale} · .po/.mo (${domainSlug})`,
					run: async () => {
						let iter = 0;
						let consecutiveErrs = 0;
						while (iter < 250 && !aborted()) {
							iter += 1;
							try {
								const res = await api.startGettextAiBatch(domainSlug, locale);
								consecutiveErrs = 0;
								const remaining = Number(res?.remaining || 0);
								const translated = Number(res?.translated || 0);
								if (res?.done || remaining <= 0 || translated <= 0) {
									break;
								}
							} catch (err) {
								consecutiveErrs += 1;
								if (consecutiveErrs >= 3) {
									throw err;
								}
							}
						}
					},
				});
			});
		}
	});

	const total = tasks.length;
	const errors = [];
	let completed = 0;
	let consecutiveTaskErrors = 0;

	onProgress?.({ completed: 0, total, pct: total === 0 ? 100 : 0, label: t('Menyiapkan tugas...', 'Preparing tasks...') });

	for (let i = 0; i < tasks.length; i += 1) {
		if (aborted()) {
			return { aborted: true, completed, total, errors };
		}
		const task = tasks[i];
		onProgress?.({
			completed,
			total,
			pct: total > 0 ? Math.round((completed / total) * 100) : 100,
			label: task.label,
		});
		try {
			await task.run();
			consecutiveTaskErrors = 0;
		} catch (err) {
			errors.push(`${task.label}: ${err?.message || 'Error'}`);
			consecutiveTaskErrors += 1;
			if (consecutiveTaskErrors >= 5) {
				errors.push(
					t(
						'Dihentikan otomatis setelah 5 error provider AI beruntun untuk menjaga kuota API Anda.',
						'Auto-stopped after 5 consecutive AI provider errors to protect your API quota.'
					)
				);
				return { aborted: true, completed, total, errors };
			}
		}
		completed += 1;
	}

	onProgress?.({
		completed: total,
		total,
		pct: 100,
		label: t('Selesai', 'Completed'),
	});

	return { aborted: false, completed, total, errors };
}
