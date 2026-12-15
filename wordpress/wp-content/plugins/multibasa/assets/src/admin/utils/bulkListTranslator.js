import { api } from '../api/client';

export const MAX_BULK_ITEMS = 5000;
export const MAX_CONSECUTIVE_PROVIDER_ERRORS = 3;
export const BATCH_REFRESH_INTERVAL = 10;

/**
 * Detect whether an error indicates a broken/unconfigured AI provider or rate/quota outage
 * rather than a single WordPress per-item permission denial.
 */
export function isProviderConfigError(err) {
	if (!err) {
		return false;
	}
	const code = String(err?.code || '');
	const status = Number(err?.data?.status || err?.status || 0);
	const msg = String(err?.message || err || '');

	// Never treat WordPress per-object RBAC denial as an AI provider outage.
	if (code === 'rest_forbidden' || /tidak memiliki izin|do not have permission|not allowed to translate/i.test(msg)) {
		return false;
	}

	if ([401, 403, 429, 456, 502, 503].includes(status)) {
		return true;
	}

	return /api key|not configured|belum diisi|quota|rate limit|unauthorized|forbidden|authentication|authorization|invalid.*key|billing|insufficient/i.test(
		msg
	);
}

/**
 * Paginate through GET /multibasa/v1/posts across all pages (25 items/page)
 * to collect every matching non-excluded item for the active filter.
 */
export async function collectListIds({
	postType = 'post',
	search = '',
	transStatus = 'all',
	locale = '',
	shouldAbort,
	maxItems = MAX_BULK_ITEMS,
}) {
	const isAborted = () => typeof shouldAbort === 'function' && Boolean(shouldAbort());
	const items = [];
	const seen = new Set();
	let currentPage = 1;
	let totalPages = 1;
	let totalRaw = 0;
	let excludedCount = 0;
	let itemKind = 'post';
	let truncated = false;

	while (currentPage <= totalPages && items.length < maxItems) {
		if (isAborted()) {
			return {
				items,
				itemKind,
				totalPages,
				totalRaw,
				excludedCount,
				truncated: false,
				aborted: true,
			};
		}

		const res = await api.listPosts({
			post_type: postType,
			search,
			page: String(currentPage),
			trans_status: transStatus,
			locale,
		});

		const pageItems = Array.isArray(res?.items) ? res.items : [];
		itemKind = String(res?.item_kind || itemKind || 'post');
		totalPages = Math.max(1, Number(res?.pages || 1));
		if (currentPage === 1) {
			totalRaw = Number(res?.total || pageItems.length);
		}

		if (pageItems.length === 0) {
			break;
		}

		for (const raw of pageItems) {
			if (items.length >= maxItems) {
				truncated = true;
				break;
			}
			const kind = String(raw?.item_kind || itemKind || 'post');
			const key = `${kind}:${String(raw?.id ?? '')}`;
			if (!raw || raw.id === undefined || raw.id === null || seen.has(key)) {
				continue;
			}
			seen.add(key);

			if (raw.excluded) {
				excludedCount += 1;
				continue;
			}

			items.push({
				id: raw.id,
				kind,
				title: String(raw.title || `#${raw.id}`),
				locales: raw.locales && typeof raw.locales === 'object' ? raw.locales : {},
				hasContent: raw.has_content !== false,
			});
		}

		if (currentPage < totalPages && items.length >= maxItems) {
			truncated = true;
		}
		currentPage += 1;
	}

	return {
		items,
		itemKind,
		totalPages,
		totalRaw,
		excludedCount,
		truncated,
		aborted: isAborted(),
	};
}

/**
 * Expand collected items across target locales according to status and overwrite rules.
 *
 * Default (`transStatus === 'all'` and `!overwriteManual`):
 *   - processes `untranslated` + `outdated`
 *   - skips `excluded` (already filtered out), `manual`, `translated`, and `empty`
 */
export function buildBulkListTasks({
	items = [],
	locales = [],
	transStatus = 'all',
	overwriteManual = false,
}) {
	const tasks = [];
	let skippedManual = 0;
	let skippedTranslated = 0;
	let skippedEmpty = 0;

	for (const locale of locales) {
		if (!locale) {
			continue;
		}
		for (const item of items) {
			if (item.hasContent === false) {
				skippedEmpty += 1;
				continue;
			}
			const status = String(item.locales?.[locale]?.status || 'untranslated');
			if (status === 'empty') {
				skippedEmpty += 1;
				continue;
			}
			if (status === 'manual' && !overwriteManual) {
				skippedManual += 1;
				continue;
			}
			if (transStatus === 'all') {
				if (!overwriteManual && status === 'translated') {
					skippedTranslated += 1;
					continue;
				}
			} else if (status !== transStatus) {
				if (status === 'translated') {
					skippedTranslated += 1;
				}
				continue;
			}
			tasks.push({
				id: item.id,
				kind: item.kind || 'post',
				title: item.title || `#${item.id}`,
				locale,
			});
		}
	}

	return {
		tasks,
		skippedManual,
		skippedTranslated,
		skippedEmpty,
	};
}

/**
 * Translate a list of collected items sequentially using existing RBAC-protected endpoints.
 * Stops automatically after MAX_CONSECUTIVE_PROVIDER_ERRORS consecutive provider/config errors.
 */
export async function runBulkListTranslation({
	tasks,
	items = [],
	locales = [],
	transStatus = 'all',
	overwriteManual = false,
	onProgress,
	onBatchRefresh,
	shouldAbort,
	t,
}) {
	const list = Array.isArray(tasks)
		? tasks
		: buildBulkListTasks({ items, locales, transStatus, overwriteManual }).tasks;
	const isAborted = () => typeof shouldAbort === 'function' && Boolean(shouldAbort());
	const total = list.length;

	if (total === 0) {
		return {
			completed: 0,
			succeeded: 0,
			failed: 0,
			total: 0,
			errors: [],
			blocked: false,
			blockedReason: '',
			aborted: false,
		};
	}

	let completed = 0;
	let succeeded = 0;
	let failed = 0;
	const errors = [];
	let consecutiveProviderErrors = 0;
	let blocked = false;
	let blockedReason = '';

	const formatLabel = (task) => {
		const shortTitle =
			task.title.length > 48 ? `${task.title.slice(0, 45)}...` : task.title;
		return `${task.locale} · ${shortTitle}`;
	};

	for (const task of list) {
		if (isAborted()) {
			return {
				completed,
				succeeded,
				failed,
				total,
				errors,
				blocked: false,
				blockedReason: '',
				aborted: true,
			};
		}

		const label = formatLabel(task);
		if (typeof onProgress === 'function') {
			onProgress({
				completed,
				total,
				pct: Math.round((completed / total) * 100),
				label,
			});
		}

		try {
			const res =
				task.kind === 'post'
					? await api.translatePost(task.id, task.locale, overwriteManual)
					: await api.translateItemAi({
							item_kind: task.kind,
							item_id: String(task.id),
							locale: task.locale,
							overwrite_manual: overwriteManual,
						});

			if (res && res.ok === false) {
				throw {
					message: String(res.message || (typeof t === 'function' ? t('Terjemahan gagal.', 'Translation failed.') : 'Translation failed.')),
					data: { status: 0 },
				};
			}

			succeeded += 1;
			consecutiveProviderErrors = 0;
		} catch (err) {
			failed += 1;
			const rawMsg = String(err?.message || err || 'Error');
			if (errors.length < 20) {
				errors.push(`${label}: ${rawMsg}`);
			}

			if (isProviderConfigError(err)) {
				consecutiveProviderErrors += 1;
				if (consecutiveProviderErrors >= MAX_CONSECUTIVE_PROVIDER_ERRORS) {
					completed += 1;
					blocked = true;
					blockedReason = rawMsg;
					if (typeof onProgress === 'function') {
						onProgress({
							completed,
							total,
							pct: Math.round((completed / total) * 100),
							label,
						});
					}
					break;
				}
			} else {
				consecutiveProviderErrors = 0;
			}
		}

		completed += 1;
		if (typeof onProgress === 'function') {
			onProgress({
				completed,
				total,
				pct: Math.round((completed / total) * 100),
				label,
			});
		}

		if (
			typeof onBatchRefresh === 'function' &&
			completed % BATCH_REFRESH_INTERVAL === 0 &&
			completed < total
		) {
			try {
				onBatchRefresh();
			} catch (_) {
				// Ignore UI refresh errors during active batch loop.
			}
		}
	}

	return {
		completed,
		succeeded,
		failed,
		total,
		errors,
		blocked,
		blockedReason,
		aborted: isAborted() && !blocked,
	};
}
