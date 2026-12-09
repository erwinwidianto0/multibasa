import { api } from '../api/client';

/**
 * Interactive browser-paced full-site translator ("Translate All") without background WP-Cron queues.
 *
 * Uses existing direct REST endpoints so administrators can translate all selected scopes from the active tab,
 * inspect live progress, and cancel cleanly at any time.
 */
export function buildSyncTranslationSummary({ inventory, locales, scopes, t }) {
	const counts = inventory?.counts || {};
	const locCount = locales.length;
	const parts = [];

	if (scopes.content) {
		const cItems =
			Number(counts.posts || 0) +
			Number(counts.products || 0) +
			Number(counts.comments || 0) +
			Number(counts.users || 0) +
			Number(counts.archives || 0);
		if (cItems > 0) {
			parts.push(
				t(
					`${counts.posts || 0} pos/halaman/CPT, ${counts.products || 0} produk, ${counts.comments || 0} komentar, ${counts.users || 0} bio penulis, ${counts.archives || 0} arsip`,
					`${counts.posts || 0} posts/pages/CPTs, ${counts.products || 0} products, ${counts.comments || 0} comments, ${counts.users || 0} author bios, ${counts.archives || 0} archives`
				)
			);
		}
	}
	if (scopes.slugs) {
		const totalSlugTargets = Number(counts.posts || 0) + Number(counts.products || 0);
		if (totalSlugTargets > 0) {
			parts.push(t(`${totalSlugTargets} Slug URL (UTF-8)`, `${totalSlugTargets} URL Slugs (UTF-8)`));
		}
	}
	if (scopes.seo) {
		const totalSeoTargets = Number(counts.posts || 0) + Number(counts.products || 0);
		if (totalSeoTargets > 0) {
			parts.push(t(`${totalSeoTargets} SEO & Meta (Title/Deskripsi/Focus Keyword)`, `${totalSeoTargets} SEO & Meta (Title/Desc/Focus Keyword)`));
		}
	}
	if (scopes.menusMedia) {
		const mItems = Number(counts.menus || 0) + Number(counts.media || 0);
		if (mItems > 0) {
			parts.push(t(`${counts.menus || 0} item menu & ${counts.media || 0} media (alt/caption)`, `${counts.menus || 0} menu items & ${counts.media || 0} media (alt/captions)`));
		}
	}
	if (scopes.termsSite) {
		parts.push(
			t(
				`Identitas Situs, Widget, ${counts.terms || 0} taksonomi, Paket WP & ${counts.gettext_domains || 0} domain .po/.mo`,
				`Site Identity, Widgets, ${counts.terms || 0} taxonomy terms, WP Packs & ${counts.gettext_domains || 0} .po/.mo domains`
			)
		);
	}

	const summaryText =
		parts.length > 0
			? `${parts.join(' · ')} × ${locCount} ${t('bahasa', 'language(s)')}`
			: t('Pilih minimal satu cakupan di atas.', 'Select at least one scope above.');

	return { summaryText, parts };
}

export async function runSyncFullSiteTranslation({
	inventory,
	locales,
	scopes,
	overwriteManual = false,
	onProgress,
	shouldAbort,
	t,
}) {
	if (!inventory || !Array.isArray(locales) || locales.length === 0) {
		return { aborted: false, completed: 0, total: 0, errors: [] };
	}

	const aborted = () => typeof shouldAbort === 'function' && Boolean(shouldAbort());
	const postAndProductIds = [...(inventory.post_ids || []), ...(inventory.product_ids || [])];
	const tasks = [];

	locales.forEach((locale) => {
		if (scopes.termsSite) {
			tasks.push({
				label: `${locale} · ${t('Paket Bahasa WordPress', 'WordPress Language Packs')}`,
				run: () => api.installCoreLanguagePacks([locale]),
			});
			tasks.push({
				label: `${locale} · ${t('Identitas Situs & Widget', 'Site Identity & Widgets')}`,
				run: () => api.translateSite(locale, overwriteManual),
			});
			(inventory.term_ids || []).forEach((tid) => {
				tasks.push({
					label: `${locale} · ${t(`Taksonomi #${tid}`, `Taxonomy Term #${tid}`)}`,
					run: () => api.translateItemAi({ item_kind: 'term', item_id: String(tid), locale, overwrite_manual: overwriteManual }),
				});
			});
		}

		if (scopes.content) {
			postAndProductIds.forEach((pid) => {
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
			(inventory.comment_ids || []).forEach((cid) => {
				tasks.push({
					label: `${locale} · ${t(`Komentar #${cid}`, `Comment #${cid}`)}`,
					run: () => api.translateItemAi({ item_kind: 'comment', item_id: String(cid), locale, overwrite_manual: overwriteManual }),
				});
			});
			(inventory.user_ids || []).forEach((uid) => {
				tasks.push({
					label: `${locale} · ${t(`Bio Penulis #${uid}`, `Author Bio #${uid}`)}`,
					run: () => api.translateItemAi({ item_kind: 'user', item_id: String(uid), locale, overwrite_manual: overwriteManual }),
				});
			});
			(inventory.archive_slugs || []).forEach((slug) => {
				tasks.push({
					label: `${locale} · ${t(`Arsip CPT (${slug})`, `CPT Archive (${slug})`)}`,
					run: () => api.translateItemAi({ item_kind: 'archive', item_id: String(slug), locale, overwrite_manual: overwriteManual }),
				});
			});
		}

		if (scopes.slugs) {
			postAndProductIds.forEach((pid) => {
				tasks.push({
					label: `${locale} · ${t(`Slug URL #${pid}`, `URL Slug #${pid}`)}`,
					run: () => api.saveSlug({ post_id: pid, locale, action: 'ai', overwrite_manual: overwriteManual }),
				});
			});
		}

		if (scopes.seo) {
			postAndProductIds.forEach((pid) => {
				tasks.push({
					label: `${locale} · ${t(`SEO Meta #${pid}`, `SEO Meta #${pid}`)}`,
					run: () => api.saveSeoMeta({ post_id: pid, locale, action: 'ai', overwrite_manual: overwriteManual }),
				});
			});
		}

		if (scopes.menusMedia) {
			(inventory.menu_item_ids || []).forEach((mid) => {
				tasks.push({
					label: `${locale} · ${t(`Item Menu #${mid}`, `Menu Item #${mid}`)}`,
					run: () => api.saveMenuMedia({ kind: 'menu', id: mid, locale, action: 'ai', overwrite_manual: overwriteManual }),
				});
			});
			(inventory.media_ids || []).forEach((aid) => {
				tasks.push({
					label: `${locale} · ${t(`Media #${aid}`, `Media #${aid}`)}`,
					run: () => api.saveMenuMedia({ kind: 'media', id: aid, locale, action: 'ai', overwrite_manual: overwriteManual }),
				});
			});
		}

		if (scopes.termsSite) {
			(inventory.gettext_domains || []).forEach((dom) => {
				const domainSlug = typeof dom === 'string' ? dom : dom?.domain;
				if (!domainSlug) return;
				tasks.push({
					label: `${locale} · .po/.mo (${domainSlug})`,
					run: async () => {
						let iter = 0;
						while (iter < 20 && !aborted()) {
							iter += 1;
							const res = await api.startGettextAiBatch(domainSlug, locale);
							const remaining = Number(res?.remaining || 0);
							const translated = Number(res?.translated || 0);
							if (res?.done || remaining <= 0 || translated <= 0) {
								break;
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
		} catch (err) {
			errors.push(`${task.label}: ${err?.message || 'Error'}`);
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
