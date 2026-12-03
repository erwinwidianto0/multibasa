import { pickText } from '../i18n/ui';

export const REGION_ORDER = ['asia_pacific', 'middle_east_rtl', 'europe', 'africa_americas'];

const REGION_LABELS = {
	asia_pacific: { id: 'Asia & Pasifik', en: 'Asia & Pacific' },
	middle_east_rtl: { id: 'Timur Tengah, Asia Tengah & RTL', en: 'Middle East, Central Asia & RTL' },
	europe: { id: 'Eropa', en: 'Europe' },
	africa_americas: { id: 'Afrika & Amerika', en: 'Africa & Americas' },
};

const LOCALIZED_NAMES = {
	id_ID: {
		id_ID: 'Indonesia',
		en_US: 'Inggris',
		ms_MY: 'Melayu',
		ar: 'Arab',
		ja: 'Jepang',
		ko_KR: 'Korea',
		zh_CN: 'Mandarin',
		zh_TW: 'Mandarin (Tradisional)',
		fr_FR: 'Prancis',
		de_DE: 'Jerman',
		es_ES: 'Spanyol',
		nl_NL: 'Belanda',
		pt_BR: 'Portugis (Brasil)',
		pt_PT: 'Portugis (Portugal)',
		it_IT: 'Italia',
		ru_RU: 'Rusia',
	},
	en_US: {
		id_ID: 'Indonesian',
		en_US: 'English',
		ms_MY: 'Malay',
		ar: 'Arabic',
		ja: 'Japanese',
		ko_KR: 'Korean',
		zh_CN: 'Chinese (Simplified)',
		zh_TW: 'Chinese (Traditional)',
		fr_FR: 'French',
		de_DE: 'German',
		es_ES: 'Spanish',
		nl_NL: 'Dutch',
		pt_BR: 'Portuguese (Brazil)',
		pt_PT: 'Portuguese (Portugal)',
		it_IT: 'Italian',
		ru_RU: 'Russian',
	},
	ja: {
		id_ID: 'インドネシア語',
		en_US: '英語',
		ms_MY: 'マレー語',
		ar: 'アラビア語',
		ja: '日本語',
		ko_KR: '韓国語',
		zh_CN: '中国語',
		fr_FR: 'フランス語',
		de_DE: 'ドイツ語',
		es_ES: 'スペイン語',
		nl_NL: 'オランダ語',
	},
	ko_KR: {
		id_ID: '인도네시아어',
		en_US: '영어',
		ms_MY: '말레이어',
		ar: '아랍어',
		ja: '일본어',
		ko_KR: '한국어',
		zh_CN: '중국어',
		fr_FR: '프랑스어',
		de_DE: '독일어',
		es_ES: '스페인어',
		nl_NL: '네덜란드어',
	},
	ar: {
		id_ID: 'الإندونيسية',
		en_US: 'الإنجليزية',
		ms_MY: 'الماليزية',
		ar: 'العربية',
		ja: 'اليابانية',
		ko_KR: 'الكورية',
		zh_CN: 'الصينية',
		fr_FR: 'الفرنسية',
		de_DE: 'الألمانية',
		es_ES: 'الإسبانية',
		nl_NL: 'الهولندية',
	},
};

export function resolveLocaleCode(loc, catalog) {
	if (catalog?.[loc]?.code) {
		return String(catalog[loc].code);
	}
	return String(loc || '').replace('-', '_').split('_')[0].toLowerCase();
}

export function getRegionLabel(region, uiLang = 'id') {
	const meta = REGION_LABELS[region];
	if (!meta) return region;
	return pickText(uiLang, meta.id, meta.en);
}

export function getRegionFilterTabs(uiLang, entries, selectedLocales = []) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const counts = {};
	entries.forEach(([, meta]) => {
		const reg = meta?.region || 'asia_pacific';
		counts[reg] = (counts[reg] || 0) + 1;
	});

	const tabs = [
		{ id: 'all', label: `${t('Semua', 'All')} (${entries.length})` },
		{ id: 'selected', label: `${t('Dipilih', 'Selected')} (${selectedLocales.length})` },
		{ id: 'rtl', label: `RTL (${entries.filter(([, m]) => m?.dir === 'rtl').length})` },
	];

	REGION_ORDER.forEach((reg) => {
		if (counts[reg]) {
			tabs.push({ id: reg, label: `${getRegionLabel(reg, uiLang)} (${counts[reg]})` });
		}
	});

	return tabs;
}

export function filterCatalogEntries(
	entries,
	{ query = '', region = 'all', selectedLocales = [], excludeLocale = '' } = {}
) {
	const needle = String(query || '').trim().toLowerCase();
	const selectedSet = new Set(selectedLocales || []);

	return (entries || []).filter(([loc, meta]) => {
		if (excludeLocale && loc === excludeLocale) {
			return false;
		}
		if (region === 'selected' && !selectedSet.has(loc)) {
			return false;
		}
		if (region === 'rtl' && meta?.dir !== 'rtl') {
			return false;
		}
		if (region !== 'all' && region !== 'selected' && region !== 'rtl' && meta?.region !== region) {
			return false;
		}
		if (!needle) {
			return true;
		}
		const haystack = [
			loc,
			meta?.code,
			meta?.hreflang,
			meta?.name,
			meta?.name_id,
			meta?.native,
			meta?.dir === 'rtl' ? 'rtl' : '',
		]
			.filter(Boolean)
			.join(' ')
			.toLowerCase();
		return haystack.includes(needle);
	});
}

export function groupCatalogByRegion(entries, uiLang = 'id') {
	const grouped = new Map();
	REGION_ORDER.forEach((reg) => grouped.set(reg, []));
	grouped.set('other', []);

	(entries || []).forEach((entry) => {
		const reg = entry?.[1]?.region;
		if (reg && grouped.has(reg)) {
			grouped.get(reg).push(entry);
		} else {
			grouped.get('other').push(entry);
		}
	});

	return Array.from(grouped.entries())
		.filter(([, list]) => list.length > 0)
		.map(([reg, list]) => ({
			region: reg,
			label: reg === 'other' ? pickText(uiLang, 'Lainnya', 'Other') : getRegionLabel(reg, uiLang),
			entries: list,
		}));
}

export function getLocalizedLanguageLabel(targetLocale, displayLocale, catalog) {
	if (LOCALIZED_NAMES[displayLocale]?.[targetLocale]) {
		return LOCALIZED_NAMES[displayLocale][targetLocale];
	}
	const displayLang = String(displayLocale || '').replace('-', '_').split('_')[0].toLowerCase();
	for (const [dispKey, map] of Object.entries(LOCALIZED_NAMES)) {
		if (dispKey.split('_')[0].toLowerCase() === displayLang && map[targetLocale]) {
			return map[targetLocale];
		}
	}
	if ((displayLang === 'id' || displayLang === 'ms') && catalog?.[targetLocale]?.name_id) {
		return catalog[targetLocale].name_id;
	}
	if (displayLang === 'en' && catalog?.[targetLocale]?.name) {
		return catalog[targetLocale].name;
	}
	return catalog?.[targetLocale]?.native || catalog?.[targetLocale]?.name || targetLocale;
}
