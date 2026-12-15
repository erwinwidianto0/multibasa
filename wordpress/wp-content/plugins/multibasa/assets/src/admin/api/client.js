import apiFetch from '@wordpress/api-fetch';

const BASE = '/multibasa/v1';

export const api = {
	getStats: () => apiFetch({ path: `${BASE}/stats` }),
	getSettings: () => apiFetch({ path: `${BASE}/settings` }),
	saveSettings: (data) => apiFetch({ path: `${BASE}/settings`, method: 'POST', data }),
	importSettings: (settings) => apiFetch({ path: `${BASE}/settings/import`, method: 'POST', data: { settings } }),
	purgeCache: (options = {}) => {
		const data =
			typeof options === 'boolean'
				? { include_manual: options }
				: {
						include_manual: Boolean(options?.include_manual),
						include_gettext: Boolean(options?.include_gettext),
						...(Array.isArray(options?.locales) ? { locales: options.locales } : {}),
					};
		return apiFetch({ path: `${BASE}/cache/purge`, method: 'POST', data });
	},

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
	listMenusMedia: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/menus-media${qs ? `?${qs}` : ''}` });
	},
	saveMenuMedia: (data) => apiFetch({ path: `${BASE}/menus-media/save`, method: 'POST', data }),
	translateSite: (target_locale, overwrite_manual = false) =>
		apiFetch({ path: `${BASE}/translate/site`, method: 'POST', data: { target_locale, overwrite_manual } }),
	saveManualSiteIdentity: (locale, blogname, blogdescription) =>
		apiFetch({ path: `${BASE}/translate/site/manual`, method: 'POST', data: { locale, blogname, blogdescription } }),
	translatePost: (post_id, target_locale, overwrite_manual = false, options = {}) =>
		apiFetch({
			path: `${BASE}/translate/post`,
			method: 'POST',
			data: { post_id, target_locale, overwrite_manual, ...options },
		}),
	getSiteInventory: (params = {}) => {
		const clean = {};
		if (params?.includeDrafts) clean.include_drafts = '1';
		if (params?.includeInactiveGettext) clean.include_inactive_gettext = '1';
		const qs = new URLSearchParams(clean).toString();
		return apiFetch({ path: `${BASE}/translate/site-inventory${qs ? `?${qs}` : ''}` });
	},
	translateItemAi: (data) => apiFetch({ path: `${BASE}/translate/item/ai`, method: 'POST', data }),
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

	flushPermalinks: () => apiFetch({ path: `${BASE}/system/flush-permalinks`, method: 'POST' }),

	listGlossary: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/glossary${qs ? `?${qs}` : ''}` });
	},
	saveGlossaryTerm: (data) => apiFetch({ path: `${BASE}/glossary`, method: 'POST', data }),
	deleteGlossaryTerm: (id) => apiFetch({ path: `${BASE}/glossary/${id}`, method: 'DELETE' }),
	exportGlossaryCsv: () => apiFetch({ path: `${BASE}/glossary/export-csv` }),
	importGlossaryCsv: (csv) => apiFetch({ path: `${BASE}/glossary/import-csv`, method: 'POST', data: { csv } }),

	listGettextDomains: () => apiFetch({ path: `${BASE}/gettext/domains` }),
	getGettextStrings: (domain, locale, rescan = false) =>
		apiFetch({
			path: `${BASE}/gettext/strings?domain=${encodeURIComponent(domain)}&locale=${encodeURIComponent(locale)}${rescan ? '&rescan=1' : ''}`,
		}),
	saveGettextStrings: (data) => apiFetch({ path: `${BASE}/gettext/save`, method: 'POST', data }),
	listAdminTexts: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/admin-texts${qs ? `?${qs}` : ''}` });
	},
	saveAdminText: (data) => apiFetch({ path: `${BASE}/admin-texts/save`, method: 'POST', data }),
	aiTranslateAdminTexts: (data) => apiFetch({ path: `${BASE}/admin-texts/ai`, method: 'POST', data }),
	startGettextAiBatch: (domain, locale) =>
		apiFetch({ path: `${BASE}/gettext/ai-batch`, method: 'POST', data: { domain, locale } }),
	installCoreLanguagePacks: (locales = [], opts = {}) =>
		apiFetch({
			path: `${BASE}/gettext/install-core-packs`,
			method: 'POST',
			data: {
				locales,
				include_plugins_themes: Boolean(opts?.includePluginsThemes),
			},
		}),
	checkGettextStorage: (migrate_exposed_legacy = false) =>
		apiFetch({
			path: `${BASE}/gettext/storage/check`,
			method: 'POST',
			data: { migrate_exposed_legacy: Boolean(migrate_exposed_legacy) },
		}),
};
