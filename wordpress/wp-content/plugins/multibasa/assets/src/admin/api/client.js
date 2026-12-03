import apiFetch from '@wordpress/api-fetch';

const BASE = '/multibasa/v1';

export const api = {
	getStats: () => apiFetch({ path: `${BASE}/stats` }),
	getAnalytics: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/analytics${qs ? `?${qs}` : ''}` });
	},
	getAnalyticsRealtime: () => apiFetch({ path: `${BASE}/analytics/realtime` }),
	exportAnalyticsCsv: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/analytics/export-csv${qs ? `?${qs}` : ''}` });
	},
	clearAnalytics: () => apiFetch({ path: `${BASE}/analytics/clear`, method: 'POST' }),
	getWizardInventory: () => apiFetch({ path: `${BASE}/wizard/site-inventory` }),
	getSettings: () => apiFetch({ path: `${BASE}/settings` }),
	saveSettings: (data) => apiFetch({ path: `${BASE}/settings`, method: 'POST', data }),
	importSettings: (settings) => apiFetch({ path: `${BASE}/settings/import`, method: 'POST', data: { settings } }),
	purgeCache: (include_manual = false) =>
		apiFetch({ path: `${BASE}/cache/purge`, method: 'POST', data: { include_manual } }),

	saveProviderKey: (provider, api_key) =>
		apiFetch({ path: `${BASE}/providers/key`, method: 'POST', data: { provider, api_key } }),
	testProvider: (provider) =>
		apiFetch({ path: `${BASE}/providers/test`, method: 'POST', data: { provider } }),

	listPosts: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/posts${qs ? `?${qs}` : ''}` });
	},
	listTaxonomies: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/taxonomies${qs ? `?${qs}` : ''}` });
	},
	listSlugs: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/slugs${qs ? `?${qs}` : ''}` });
	},
	saveSlug: (data) => apiFetch({ path: `${BASE}/slugs/save`, method: 'POST', data }),
	listSeoMeta: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/seo-meta${qs ? `?${qs}` : ''}` });
	},
	saveSeoMeta: (data) => apiFetch({ path: `${BASE}/seo-meta/save`, method: 'POST', data }),
	listMenusMedia: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/menus-media${qs ? `?${qs}` : ''}` });
	},
	saveMenuMedia: (data) => apiFetch({ path: `${BASE}/menus-media/save`, method: 'POST', data }),
	translateSite: (target_locale, overwrite_manual = false) =>
		apiFetch({ path: `${BASE}/translate/site`, method: 'POST', data: { target_locale, overwrite_manual } }),
	saveManualSiteIdentity: (locale, blogname, blogdescription) =>
		apiFetch({ path: `${BASE}/translate/site/manual`, method: 'POST', data: { locale, blogname, blogdescription } }),
	translatePost: (post_id, target_locale, overwrite_manual = false) =>
		apiFetch({ path: `${BASE}/translate/post`, method: 'POST', data: { post_id, target_locale, overwrite_manual } }),
	getPostTranslations: (id, locale) =>
		apiFetch({ path: `${BASE}/translate/post/${id}?locale=${encodeURIComponent(locale)}` }),
	saveManualPostTranslation: (id, locale, translations, elementor_fields = {}) =>
		apiFetch({
			path: `${BASE}/translate/post/${id}/manual`,
			method: 'POST',
			data: { locale, translations, elementor_fields },
		}),
	savePostExclusion: (id, excluded) =>
		apiFetch({
			path: `${BASE}/translate/post/${id}/exclude`,
			method: 'POST',
			data: { excluded: Boolean(excluded) },
		}),
	listVisualStrings: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/visual-strings${qs ? `?${qs}` : ''}` });
	},
	saveVisualString: (id, translated_text) =>
		apiFetch({
			path: `${BASE}/visual-strings/save`,
			method: 'POST',
			data: { id, translated_text },
		}),
	deleteVisualString: (id) =>
		apiFetch({
			path: `${BASE}/visual-strings/${id}`,
			method: 'DELETE',
		}),
	exportTranslations: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/translations/export${qs ? `?${qs}` : ''}` });
	},
	importTranslations: (data) =>
		apiFetch({ path: `${BASE}/translations/import`, method: 'POST', data }),
	getItemTranslations: (kind, id, locale) =>
		apiFetch({
			path: `${BASE}/translate/item?kind=${encodeURIComponent(kind)}&id=${encodeURIComponent(id)}&locale=${encodeURIComponent(locale)}`,
		}),
	saveItemTranslations: (data) =>
		apiFetch({ path: `${BASE}/translate/item`, method: 'POST', data }),

	listJobs: () => apiFetch({ path: `${BASE}/jobs` }),
	startJob: (data) => apiFetch({ path: `${BASE}/jobs/start`, method: 'POST', data }),
	getJob: (id) => apiFetch({ path: `${BASE}/jobs/${id}` }),
	tickJob: (id) => apiFetch({ path: `${BASE}/jobs/${id}/tick`, method: 'POST' }),
	controlJob: (id, action) => apiFetch({ path: `${BASE}/jobs/${id}/control`, method: 'POST', data: { action } }),
	retryJob: (id) => apiFetch({ path: `${BASE}/jobs/${id}/retry`, method: 'POST' }),
	clearJobHistory: () => apiFetch({ path: `${BASE}/jobs/clear-history`, method: 'POST' }),
	flushPermalinks: () => apiFetch({ path: `${BASE}/system/flush-permalinks`, method: 'POST' }),

	listGettextDomains: () => apiFetch({ path: `${BASE}/gettext/domains` }),
	getGettextStrings: (domain, locale, rescan = false) =>
		apiFetch({
			path: `${BASE}/gettext/strings?domain=${encodeURIComponent(domain)}&locale=${encodeURIComponent(locale)}${rescan ? '&rescan=1' : ''}`,
		}),
	saveGettextStrings: (data) => apiFetch({ path: `${BASE}/gettext/save`, method: 'POST', data }),
	startGettextAiBatch: (domain, locale) =>
		apiFetch({ path: `${BASE}/gettext/ai-batch`, method: 'POST', data: { domain, locale } }),
	installCoreLanguagePacks: (locales = []) =>
		apiFetch({ path: `${BASE}/gettext/install-core-packs`, method: 'POST', data: { locales } }),

	listGlossary: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/glossary${qs ? `?${qs}` : ''}` });
	},
	saveGlossaryTerm: (data) => apiFetch({ path: `${BASE}/glossary`, method: 'POST', data }),
	deleteGlossaryTerm: (id) => apiFetch({ path: `${BASE}/glossary/${id}`, method: 'DELETE' }),
	exportGlossaryCsv: () => apiFetch({ path: `${BASE}/glossary/export-csv` }),
	importGlossaryCsv: (csv) => apiFetch({ path: `${BASE}/glossary/import-csv`, method: 'POST', data: { csv } }),

	getLicense: () => apiFetch({ path: `${BASE}/license` }),
	activateLicense: (license_key) =>
		apiFetch({ path: `${BASE}/license/activate`, method: 'POST', data: { license_key } }),
	deactivateLicense: () => apiFetch({ path: `${BASE}/license/deactivate`, method: 'POST' }),
	validateLicense: () => apiFetch({ path: `${BASE}/license/validate`, method: 'POST' }),
};
