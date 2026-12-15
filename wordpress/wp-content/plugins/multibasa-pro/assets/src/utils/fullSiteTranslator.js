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

async function runTypedJobToCompletion({ jobType, targetLocale, ids, stageLabel, cancelRef, onTick, onStatus }) {
	if (!ids || ids.length === 0 || cancelRef.current) return;
	const startRes = await api.startJob({
		job_type: jobType,
		target_locale: targetLocale,
		ids,
	});
	const jobId = startRes?.job?.id || startRes?.job_id;
	if (!jobId) {
		throw new Error(startRes?.message || `Gagal memulai antrean ${jobType} (${targetLocale}).`);
	}
	await runJobIdToCompletion({ jobId, targetLocale, stageLabel, cancelRef, onTick, onStatus });
}

/**
 * Full-Site 1-Click Auto Translate ALL runner with selectable scope checklist:
 * - content    : Posts, Pages, CPTs (+ Elementor), WooCommerce Products, Comments/Reviews, Users, Archives
 * - slugs      : Clean UTF-8 URL Slugs for all Posts, Pages, CPTs & Products
 * - seo        : SEO Title, Meta Description, Focus Keyword & OpenGraph
 * - menusMedia : Navigation Menus & Media Library (Alt Text + Captions)
 * - termsSite  : Categories, Tags, Custom Taxonomies, Site Identity, Widgets, WP Core Packs & Active Theme/Plugin .po/.mo
 */
export async function runFullSiteTranslation({
	locales = [],
	catalog = {},
	uiLang = 'id',
	scopes = null,
	cancelRef,
	onProgress,
	onNotify,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	if (!locales || locales.length === 0) {
		onNotify?.(t('Belum ada bahasa target aktif. Tambahkan bahasa di tab Bahasa & URL.', 'No target languages configured.'), 'err');
		return { ok: false, cancelled: false, okCount: 0, errCount: 0 };
	}

	const activeScopes = {
		content: scopes ? Boolean(scopes.content) : true,
		slugs: scopes ? Boolean(scopes.slugs) : true,
		seo: scopes ? Boolean(scopes.seo) : true,
		menusMedia: scopes ? Boolean(scopes.menusMedia) : true,
		termsSite: scopes ? Boolean(scopes.termsSite) : true,
	};

	if (
		!activeScopes.content &&
		!activeScopes.slugs &&
		!activeScopes.seo &&
		!activeScopes.menusMedia &&
		!activeScopes.termsSite
	) {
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

	const inv = await api.getWizardInventory();
	const nonEnLocales = locales.filter((l) => l !== 'en_US');
	if (activeScopes.termsSite && nonEnLocales.length > 0 && !cancelRef.current) {
		onProgress?.({
			title: `${baseTitle} · ${t('Memasang Paket Bahasa WP Core', 'Installing WP Core Packs')}`,
			locale: `${nonEnLocales.length} ${t('bahasa', 'languages')}`,
			processed: 0,
			total: locales.length,
			failed: 0,
			status: 'running',
			cancellable: true,
		});
		await api.installCoreLanguagePacks(nonEnLocales).catch(() => null);
	}

	const rawPostIds = inv?.post_ids || [];
	const rawProductIds = inv?.can_translate_woocommerce ? inv?.product_ids || [] : [];
	const allPostAndProductIds = Array.from(new Set([...rawPostIds, ...rawProductIds]));

	const postIds = activeScopes.content ? rawPostIds : [];
	const productIds = activeScopes.content ? rawProductIds : [];
	const commentIds = activeScopes.content ? inv?.comment_ids || [] : [];
	const userIds = activeScopes.content ? inv?.user_ids || [] : [];
	const archiveSlugs = activeScopes.content ? inv?.archive_slugs || [] : [];

	const slugPostIds = activeScopes.slugs ? allPostAndProductIds : [];
	const seoPostIds = activeScopes.seo ? allPostAndProductIds : [];

	const menuItemIds = activeScopes.menusMedia ? inv?.menu_item_ids || [] : [];
	const mediaIds = activeScopes.menusMedia ? inv?.media_ids || [] : [];

	const termIds = activeScopes.termsSite ? inv?.term_ids || [] : [];
	const gettextDomains = activeScopes.termsSite ? inv?.gettext_domains || [] : [];

	const stagesPerLang =
		(activeScopes.termsSite ? 1 : 0) +
		(postIds.length > 0 ? 1 : 0) +
		(productIds.length > 0 ? 1 : 0) +
		(commentIds.length > 0 ? 1 : 0) +
		(userIds.length > 0 ? 1 : 0) +
		(archiveSlugs.length > 0 ? 1 : 0) +
		(slugPostIds.length > 0 ? 1 : 0) +
		(seoPostIds.length > 0 ? 1 : 0) +
		(termIds.length > 0 ? 1 : 0) +
		(menuItemIds.length > 0 ? 1 : 0) +
		(mediaIds.length > 0 ? 1 : 0) +
		gettextDomains.length;
	const totalUnits = Math.max(1, locales.length * Math.max(1, stagesPerLang));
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

	for (let idx = 0; idx < locales.length; idx += 1) {
		if (cancelRef.current) break;
		const loc = locales[idx];
		const nativeName = catalog?.[loc]?.native || loc;
		const prefix = `[${idx + 1}/${locales.length}] ${nativeName}`;

		try {
			const stages = [
				{
					enabled: activeScopes.termsSite,
					type: 'site',
					ids: [1],
					label: `${prefix} · Identitas Situs & Widget`,
				},
				{
					enabled: postIds.length > 0,
					type: 'posts',
					ids: postIds,
					label: `${prefix} · Konten (Post, Halaman, CPT & Elementor)`,
				},
				{
					enabled: productIds.length > 0,
					type: 'woocommerce',
					ids: productIds,
					label: `${prefix} · Produk WooCommerce`,
				},
				{
					enabled: commentIds.length > 0,
					type: 'comments',
					ids: commentIds,
					label: `${prefix} · Komentar & Ulasan`,
				},
				{
					enabled: userIds.length > 0,
					type: 'users',
					ids: userIds,
					label: `${prefix} · Biografi User / Penulis`,
				},
				{
					enabled: archiveSlugs.length > 0,
					type: 'archives',
					ids: archiveSlugs,
					label: `${prefix} · Arsip Tipe Konten`,
				},
				{
					enabled: slugPostIds.length > 0,
					type: 'slugs',
					ids: slugPostIds,
					label: `${prefix} · Slug URL (UTF-8)`,
				},
				{
					enabled: seoPostIds.length > 0,
					type: 'seo',
					ids: seoPostIds,
					label: `${prefix} · SEO & Meta Deskripsi`,
				},
				{
					enabled: termIds.length > 0,
					type: 'terms',
					ids: termIds,
					label: `${prefix} · Kategori & Tag`,
				},
				{
					enabled: menuItemIds.length > 0,
					type: 'menus',
					ids: menuItemIds,
					label: `${prefix} · Menu Navigasi`,
				},
				{
					enabled: mediaIds.length > 0,
					type: 'media',
					ids: mediaIds,
					label: `${prefix} · Media (Alt Text & Caption)`,
				},
			];

			for (const st of stages) {
				if (!st.enabled || cancelRef.current) continue;
				emit(loc, st.label);
				await runTypedJobToCompletion({
					jobType: st.type,
					targetLocale: loc,
					ids: st.ids,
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

			for (const dom of gettextDomains) {
				if (cancelRef.current) break;
				const dType = dom.type === 'core' ? 'WP Core' : dom.type === 'theme' ? 'Tema' : 'Plugin';
				const label = `${prefix} · ${dType}: ${dom.name}`;
				emit(loc, label);
				let gErr = null;
				const gRes = await api.startGettextAiBatch(dom.domain, loc).catch((err) => {
					gErr = err;
					return null;
				});
				if (gErr || (gRes && gRes.ok === false && gRes.message)) {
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
