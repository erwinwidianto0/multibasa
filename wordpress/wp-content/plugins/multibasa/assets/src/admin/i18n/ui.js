/**
 * Lightweight bilingual UI helper (Indonesian & English) for MultiBasa WP Admin SPA.
 * Automatically follows WordPress's active admin locale when `admin_language === 'auto'`.
 */

export function resolveAdminLang(adminLanguage, wpAdminLocale = 'en_US') {
	if (adminLanguage === 'id_ID') return 'id';
	if (adminLanguage === 'en_US') return 'en';
	const loc = String(wpAdminLocale || 'en_US').toLowerCase();
	return loc.startsWith('id') || loc.startsWith('ms') ? 'id' : 'en';
}

export const NAV_LABELS = {
	id: {
		dashboard: 'Ringkasan',
		wizard: 'Mulai Setup',
		languages: 'Bahasa & URL',
		providers: 'Provider AI',
		content: 'Terjemahan Konten',
		gettext: 'Tema & Plugin',
		glossary: 'Glosarium',
		switcher: 'Switcher & Sistem',
		upgrade: 'MultiBasa Pro',
	},
	en: {
		dashboard: 'Overview',
		wizard: 'Setup Wizard',
		languages: 'Languages & URLs',
		providers: 'AI Providers',
		content: 'Content Translations',
		gettext: 'Theme & Plugins',
		glossary: 'Glossary',
		switcher: 'Switcher & Settings',
		upgrade: 'MultiBasa Pro',
	},
};

export function syncWpSubmenuLabels(lang, tabSlugs, extraLabels = {}) {
	const menu = document.getElementById('toplevel_page_multibasa');
	if (!menu) return;
	const labels = {
		...(NAV_LABELS[lang] || NAV_LABELS.en),
		...(extraLabels || {}),
	};
	const slugToTab = {};
	Object.entries(tabSlugs || {}).forEach(([tabId, slug]) => {
		slugToTab[slug] = tabId;
	});
	menu.querySelectorAll('.wp-submenu li a').forEach((link) => {
		const href = link.getAttribute('href') || '';
		const match = href.match(/[?&]page=([^&]+)/);
		if (!match) return;
		const tabId = slugToTab[match[1]];
		if (tabId && labels[tabId]) {
			const styledSpan = link.querySelector('.mlbs-wp-upgrade-label');
			if (styledSpan) {
				styledSpan.textContent = labels[tabId];
			} else {
				link.textContent = labels[tabId];
			}
		}
	});
}

export function pickText(lang, idText, enText) {
	return lang === 'en' ? enText : idText;
}
