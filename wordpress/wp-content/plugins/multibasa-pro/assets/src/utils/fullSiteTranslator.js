import { api } from '../api/proClient';
import { pickText } from '../../../../multibasa/assets/src/admin/i18n/ui';

async function runJobIdToCompletion({
	jobId,
	targetLocale,
	stageLabel,
	cancelRef,
	onTick,
	onStatus,
}) {
	if (!jobId || cancelRef.current) return;

	let safetyTicks = 0;
	while (!cancelRef.current && safetyTicks < 5000) {
		let tickRes;
		try {
			tickRes = await api.tickJob(jobId);
		} catch (netErr) {
			let remain = 8;
			while (remain > 0 && !cancelRef.current) {
				onStatus?.(
					`${stageLabel} (${targetLocale}) — koneksi API terganggu, mencoba ulang otomatis dalam ${remain} dtk...`,
					`retrying (${remain}s)`,
					netErr?.message || ''
				);
				await new Promise((r) => setTimeout(r, 1000));
				remain -= 1;
			}
			continue;
		}

		const job = tickRes?.job;
		if (!job) break;
		onTick?.(job);

		if (tickRes.waiting && Number(tickRes.wait_seconds || 0) > 0) {
			let remain = Math.min(300, Number(tickRes.wait_seconds));
			while (remain > 0 && !cancelRef.current) {
				onStatus?.(
					`Kuota token API sementara tercapai (${targetLocale} · ${stageLabel}) — melanjutkan otomatis dalam ${remain} dtk...`,
					`menunggu kuota token (${remain} dtk)`,
					job.last_error || ''
				);
				await new Promise((r) => setTimeout(r, 1000));
				remain -= 1;
			}
			continue;
		}

		safetyTicks += 1;

		if (job.status === 'paused' && !cancelRef.current) {
			let remain = 90;
			while (remain > 0 && !cancelRef.current) {
				onStatus?.(
					`Kuota token API masih penuh (${targetLocale} · ${stageLabel}) — auto-resume dalam ${remain} dtk...`,
					`auto-resume (${remain} dtk)`,
					job.last_error || ''
				);
				await new Promise((r) => setTimeout(r, 1000));
				remain -= 1;
			}
			if (!cancelRef.current) {
				await api.controlJob(jobId, 'resume').catch(() => {});
				continue;
			}
		}

		if (['completed', 'failed', 'cancelled'].includes(job.status)) {
			if (job.status === 'failed') {
				throw new Error(job.last_error || `Antrean #${jobId} gagal pada ${targetLocale} (${stageLabel}).`);
			}
			break;
		}

		await new Promise((r) => setTimeout(r, 450));
	}

	if (cancelRef.current) {
		await api.controlJob(jobId, 'cancel').catch(() => {});
	}
}

async function runTypedJobToCompletion({
	jobType,
	targetLocale,
	ids,
	overwriteManual = false,
	stageLabel,
	cancelRef,
	onTick,
	onStatus,
}) {
	if (!ids || ids.length === 0 || cancelRef.current) return;
	const startRes = await api.startJob({
		job_type: jobType,
		target_locale: targetLocale,
		ids,
		overwrite_manual: Boolean(overwriteManual),
	});
	const jobId = startRes?.job?.id || startRes?.job_id;
	if (!jobId) {
		throw new Error(startRes?.message || `Gagal memulai antrean ${jobType} (${targetLocale}).`);
	}
	await runJobIdToCompletion({ jobId, targetLocale, stageLabel, cancelRef, onTick, onStatus });
}

function normalizeScopes(scopes) {
	if (!scopes) {
		return {
			content: true,
			templates: true,
			slugs: true,
			seo: true,
			menusMedia: true,
			termsSite: true,
			optionsGettext: true,
		};
	}
	return {
		content: Boolean(scopes.content),
		templates: Object.prototype.hasOwnProperty.call(scopes, 'templates')
			? Boolean(scopes.templates)
			: Boolean(scopes.content),
		slugs: Boolean(scopes.slugs),
		seo: Boolean(scopes.seo),
		menusMedia: Boolean(scopes.menusMedia),
		termsSite: Boolean(scopes.termsSite),
		optionsGettext: Object.prototype.hasOwnProperty.call(scopes, 'optionsGettext')
			? Boolean(scopes.optionsGettext)
			: Boolean(scopes.termsSite),
	};
}

/**
 * Full-Site 1-Click Auto Translate ALL runner with selectable 7-scope checklist:
 * - content        : Posts, Pages, CPTs (+ Elementor), WooCommerce Products, Comments/Reviews, Users, Archives
 * - templates      : Elementor Templates, Block Theme Template Parts/Templates, Synced Patterns & Theme Hook Blocks
 * - slugs          : Clean UTF-8 URL Slugs for all public Posts, Pages, CPTs & Products
 * - seo            : SEO Title, Meta Description, Focus Keyword & OpenGraph
 * - menusMedia     : Navigation Menus & Media Library (Alt Text + Captions)
 * - termsSite      : Categories, Tags, Custom Taxonomies, Site Identity & Classic/HTML/Block Widgets
 * - optionsGettext : Theme/Plugin Options (admin_texts / wpml-config.xml), Official WP/Plugin/Theme Packs & .po/.mo
 */
export async function runFullSiteTranslation({
	locales = [],
	catalog = {},
	uiLang = 'id',
	scopes = null,
	onlyUntranslated = true,
	includeDrafts = false,
	overwriteManual = false,
	cancelRef,
	onProgress,
	onNotify,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	if (!locales || locales.length === 0) {
		onNotify?.(t('Belum ada bahasa target aktif. Tambahkan bahasa di tab Bahasa & URL.', 'No target languages configured.'), 'err');
		return { ok: false, cancelled: false, okCount: 0, errCount: 0 };
	}

	const activeScopes = normalizeScopes(scopes);

	if (!Object.values(activeScopes).some(Boolean)) {
		onNotify?.(t('Pilih minimal 1 cakupan terjemahan terlebih dahulu.', 'Select at least 1 translation scope first.'), 'err');
		return { ok: false, cancelled: false, okCount: 0, errCount: 0 };
	}

	cancelRef.current = false;
	const baseTitle = t('Auto Translate ALL', 'Auto Translate ALL');

	onProgress?.({
		title: `${baseTitle} · ${t('Memindai cakupan situs...', 'Scanning site inventory...')}`,
		locale: `${locales.length} ${t('bahasa', 'languages')}`,
		processed: 0,
		total: locales.length,
		failed: 0,
		status: 'running',
		cancellable: true,
	});

	const inv = await api.getWizardInventory({ includeDrafts: Boolean(includeDrafts) });
	const nonEnLocales = locales.filter((l) => l !== 'en_US');
	if (activeScopes.optionsGettext && nonEnLocales.length > 0 && !cancelRef.current) {
		onProgress?.({
			title: `${baseTitle} · ${t('Memasang Paket Bahasa Resmi WP, Tema & Plugin', 'Installing Official WP, Theme & Plugin Packs')}`,
			locale: `${nonEnLocales.length} ${t('bahasa', 'languages')}`,
			processed: 0,
			total: locales.length,
			failed: 0,
			status: 'running',
			cancellable: true,
		});
		await api.installCoreLanguagePacks(nonEnLocales, { includePluginsThemes: true }).catch(() => null);
	}

	const usePending = Boolean(onlyUntranslated) && !overwriteManual;
	const rawPostIds = inv?.post_ids || [];
	const rawTemplateIds = inv?.template_ids || [];
	const rawProductIds = inv?.can_translate_woocommerce ? inv?.product_ids || [] : [];
	const allPostAndProductIds = Array.from(new Set([...rawPostIds, ...rawProductIds]));
	const rawAdminTextKeys = inv?.admin_text_keys || [];
	const rawGettextDomains = inv?.gettext_domains || [];
	const domainMap = {};
	rawGettextDomains.forEach((d) => {
		if (d && d.domain) domainMap[d.domain] = d;
	});

	const planByLocale = locales.map((loc) => {
		const pending = usePending && inv?.pending_by_locale?.[loc] ? inv.pending_by_locale[loc] : null;
		const postIds = activeScopes.content ? (pending ? pending.post_ids || [] : rawPostIds) : [];
		const templateIds = activeScopes.templates ? (pending ? pending.template_ids || [] : rawTemplateIds) : [];
		const productIds = activeScopes.content
			? inv?.can_translate_woocommerce
				? pending
					? pending.product_ids || []
					: rawProductIds
				: []
			: [];
		const commentIds = activeScopes.content ? (pending ? pending.comment_ids || [] : inv?.comment_ids || []) : [];
		const userIds = activeScopes.content ? (pending ? pending.user_ids || [] : inv?.user_ids || []) : [];
		const archiveSlugs = activeScopes.content
			? pending
				? pending.archive_slugs || []
				: inv?.archive_slugs || []
			: [];
		const slugPostIds = activeScopes.slugs
			? pending
				? pending.slug_ids || []
				: allPostAndProductIds
			: [];
		const seoPostIds = activeScopes.seo ? (pending ? pending.seo_ids || [] : allPostAndProductIds) : [];
		const menuItemIds = activeScopes.menusMedia
			? pending
				? pending.menu_item_ids || []
				: inv?.menu_item_ids || []
			: [];
		const mediaIds = activeScopes.menusMedia ? (pending ? pending.media_ids || [] : inv?.media_ids || []) : [];
		const termIds = activeScopes.termsSite ? (pending ? pending.term_ids || [] : inv?.term_ids || []) : [];
		const needSiteWidgets = activeScopes.termsSite ? (pending ? Boolean(pending.site_widgets_needed) : true) : false;
		const adminTextKeys = activeScopes.optionsGettext
			? pending
				? pending.admin_text_keys || []
				: rawAdminTextKeys
			: [];
		const gettextDomains = activeScopes.optionsGettext
			? pending
				? (pending.gettext_domains || [])
						.map((item) => (item && typeof item === 'object' && item.domain ? item : domainMap[item]))
						.filter(Boolean)
				: rawGettextDomains
			: [];

		const stageCount =
			(needSiteWidgets ? 1 : 0) +
			(postIds.length > 0 ? 1 : 0) +
			(templateIds.length > 0 ? 1 : 0) +
			(productIds.length > 0 ? 1 : 0) +
			(commentIds.length > 0 ? 1 : 0) +
			(userIds.length > 0 ? 1 : 0) +
			(archiveSlugs.length > 0 ? 1 : 0) +
			(slugPostIds.length > 0 ? 1 : 0) +
			(seoPostIds.length > 0 ? 1 : 0) +
			(termIds.length > 0 ? 1 : 0) +
			(menuItemIds.length > 0 ? 1 : 0) +
			(mediaIds.length > 0 ? 1 : 0) +
			(adminTextKeys.length > 0 ? 1 : 0) +
			gettextDomains.length;

		return {
			loc,
			postIds,
			templateIds,
			productIds,
			commentIds,
			userIds,
			archiveSlugs,
			slugPostIds,
			seoPostIds,
			menuItemIds,
			mediaIds,
			termIds,
			needSiteWidgets,
			adminTextKeys,
			gettextDomains,
			stageCount,
		};
	});

	const rawTotalUnits = planByLocale.reduce((acc, p) => acc + p.stageCount, 0);
	if (rawTotalUnits === 0) {
		onProgress?.({
			title: `${baseTitle} · ${t('Semua sudah 100% diterjemahkan', 'Already 100% translated')}`,
			locale: `${locales.length}/${locales.length} ${t('bahasa', 'languages')}`,
			processed: 1,
			total: 1,
			failed: 0,
			status: 'completed',
			cancellable: false,
		});
		onNotify?.(
			t(
				'Semua item pada cakupan yang dipilih sudah diterjemahkan (100%). Tidak ada antrean baru yang perlu dijalankan.',
				'All items in the selected scopes are already translated (100%). No new jobs needed.'
			),
			'ok'
		);
		return { ok: true, cancelled: false, okCount: locales.length, errCount: 0 };
	}

	const totalUnits = Math.max(1, rawTotalUnits);
	let completedUnits = 0;
	let okCount = 0;
	let errCount = 0;

	const emit = (loc, stageDesc, status = 'running', lastError = '') => {
		onProgress?.({
			title: `${baseTitle} · ${stageDesc}`,
			locale: loc,
			processed: completedUnits,
			total: totalUnits,
			failed: errCount,
			status,
			lastError,
			cancellable: status === 'running' || status.includes('menunggu') || status.includes('auto-resume') || status.includes('retrying'),
		});
	};

	for (let idx = 0; idx < planByLocale.length; idx += 1) {
		if (cancelRef.current) break;
		const plan = planByLocale[idx];
		const loc = plan.loc;
		const nativeName = catalog?.[loc]?.native || loc;
		const prefix = `[${idx + 1}/${locales.length}] ${nativeName}`;

		try {
			const stages = [
				{
					enabled: plan.needSiteWidgets,
					type: 'site',
					ids: [1],
					label: `${prefix} · ${t('Identitas Situs & Widget (Text/HTML/Block)', 'Site Identity & Widgets')}`,
				},
				{
					enabled: plan.postIds.length > 0,
					type: 'posts',
					ids: plan.postIds,
					label: `${prefix} · ${t('Konten (Post, Halaman, CPT & Elementor)', 'Content (Posts, Pages, CPTs & Elementor)')}`,
				},
				{
					enabled: plan.templateIds.length > 0,
					type: 'posts',
					ids: plan.templateIds,
					label: `${prefix} · ${t('Template, Header, Footer & Synced Blocks', 'Templates, Header, Footer & Synced Blocks')}`,
				},
				{
					enabled: plan.productIds.length > 0,
					type: 'woocommerce',
					ids: plan.productIds,
					label: `${prefix} · ${t('Produk WooCommerce', 'WooCommerce Products')}`,
				},
				{
					enabled: plan.commentIds.length > 0,
					type: 'comments',
					ids: plan.commentIds,
					label: `${prefix} · ${t('Komentar & Ulasan', 'Comments & Reviews')}`,
				},
				{
					enabled: plan.userIds.length > 0,
					type: 'users',
					ids: plan.userIds,
					label: `${prefix} · ${t('Biografi User / Penulis', 'Author Biographies')}`,
				},
				{
					enabled: plan.archiveSlugs.length > 0,
					type: 'archives',
					ids: plan.archiveSlugs,
					label: `${prefix} · ${t('Arsip Tipe Konten', 'CPT Archives')}`,
				},
				{
					enabled: plan.slugPostIds.length > 0,
					type: 'slugs',
					ids: plan.slugPostIds,
					label: `${prefix} · ${t('Slug URL (UTF-8)', 'URL Slugs (UTF-8)')}`,
				},
				{
					enabled: plan.seoPostIds.length > 0,
					type: 'seo',
					ids: plan.seoPostIds,
					label: `${prefix} · ${t('SEO & Meta Deskripsi', 'SEO & Meta Description')}`,
				},
				{
					enabled: plan.termIds.length > 0,
					type: 'terms',
					ids: plan.termIds,
					label: `${prefix} · ${t('Kategori & Tag', 'Categories & Tags')}`,
				},
				{
					enabled: plan.menuItemIds.length > 0,
					type: 'menus',
					ids: plan.menuItemIds,
					label: `${prefix} · ${t('Menu Navigasi', 'Navigation Menus')}`,
				},
				{
					enabled: plan.mediaIds.length > 0,
					type: 'media',
					ids: plan.mediaIds,
					label: `${prefix} · ${t('Media (Alt Text & Caption)', 'Media (Alt Text & Captions)')}`,
				},
				{
					enabled: plan.adminTextKeys.length > 0,
					type: 'admin_texts',
					ids: plan.adminTextKeys,
					label: `${prefix} · ${t('Opsi Tema & Plugin (admin_texts)', 'Theme & Plugin Options')}`,
				},
			];

			for (const st of stages) {
				if (!st.enabled || cancelRef.current) continue;
				emit(loc, st.label);
				await runTypedJobToCompletion({
					jobType: st.type,
					targetLocale: loc,
					ids: st.ids,
					overwriteManual,
					stageLabel: st.label,
					cancelRef,
					onTick: (job) => {
						emit(loc, `${st.label} (${job.processed_items}/${job.total_items})`);
					},
					onStatus: (_text, shortStatus, errMsg) => {
						emit(loc, st.label, shortStatus, errMsg);
					},
				});
				completedUnits += 1;
				emit(loc, st.label);
			}

			for (const dom of plan.gettextDomains) {
				if (cancelRef.current) break;
				const dType = dom.type === 'core' ? 'WP Core' : dom.type === 'theme' ? t('Tema', 'Theme') : 'Plugin';
				const label = `${prefix} · ${dType}: ${dom.name}`;
				emit(loc, label);
				let gErr = null;
				const gRes = await api.startGettextAiBatch(dom.domain, loc).catch((err) => {
					gErr = err;
					return null;
				});
				if (gErr || (gRes && gRes.ok === false && gRes.message && !gRes.done)) {
					errCount += 1;
					onNotify?.(
						`${nativeName} · ${dom.name}: ${gErr?.message || gRes?.message || 'Gagal memulai terjemahan katalog.'}`,
						'err'
					);
				}
				const gJobId = gRes?.job?.id || gRes?.job_id || 0;
				if (gJobId > 0) {
					await runJobIdToCompletion({
						jobId: gJobId,
						targetLocale: loc,
						stageLabel: label,
						cancelRef,
						onTick: (job) => {
							emit(loc, `${label} (${job.processed_items}/${job.total_items} batch)`);
						},
						onStatus: (_text, shortStatus, errMsg) => {
							emit(loc, label, shortStatus, errMsg);
						},
					});
				}
				completedUnits += 1;
				emit(loc, label);
			}

			if (!cancelRef.current) {
				okCount += 1;
			}
		} catch (langErr) {
			errCount += 1;
			onNotify?.(`${nativeName}: ${langErr.message || 'Terjemahan gagal.'}`, 'err');
		}
	}

	if (cancelRef.current) {
		onProgress?.({
			title: baseTitle,
			locale: `${locales.length} ${t('bahasa', 'languages')}`,
			processed: completedUnits,
			total: totalUnits,
			failed: errCount,
			status: 'cancelled',
			cancellable: false,
		});
		onNotify?.(t('Auto Translate ALL dihentikan. Hasil yang sudah selesai tetap tersimpan.', 'Auto Translate ALL stopped. Completed translations are saved.'));
		return { ok: false, cancelled: true, okCount, errCount };
	}

	onProgress?.({
		title: `${baseTitle} · ${t('Seluruh Situs Selesai', 'Full Site Complete')}`,
		locale: `${okCount}/${locales.length} ${t('bahasa', 'languages')}`,
		processed: totalUnits,
		total: totalUnits,
		failed: errCount,
		status: errCount > 0 ? 'failed' : 'completed',
		cancellable: false,
	});
	onNotify?.(
		errCount === 0
			? t(
					`Auto Translate ALL selesai: seluruh Post, Halaman, Elementor, SEO, Slug, Produk, Menu, Media, WP Core, Tema & Plugin diterjemahkan ke ${okCount} bahasa.`,
					`Auto Translate ALL completed across all ${okCount} languages.`
				)
			: t(`Selesai untuk ${okCount} bahasa (${errCount} bahasa perlu dicek ulang).`, `Completed ${okCount} languages (${errCount} failed).`),
		errCount > 0 ? 'err' : 'ok'
	);

	return { ok: errCount === 0, cancelled: false, okCount, errCount };
}
