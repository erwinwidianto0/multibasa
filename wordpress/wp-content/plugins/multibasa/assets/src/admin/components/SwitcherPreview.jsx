import { useEffect, useState } from '@wordpress/element';
import { pickText } from '../i18n/ui';

/**
 * Mirrors Settings::get_localized_language_name() in PHP 1:1 so the Admin preview
 * renders the exact same dynamic localized labels as the live frontend Switcher.
 */
const LOCALIZED_NAMES = {
	id_ID: {
		id_ID: 'Indonesia',
		en_US: 'Inggris',
		ms_MY: 'Melayu',
		ar: 'Arab',
		ja: 'Jepang',
		ko_KR: 'Korea',
		zh_CN: 'Mandarin',
		fr_FR: 'Prancis',
		de_DE: 'Jerman',
		es_ES: 'Spanyol',
		nl_NL: 'Belanda',
		jv_ID: 'Jawa',
		su_ID: 'Sunda',
	},
	en_US: {
		id_ID: 'Indonesian',
		en_US: 'English',
		ms_MY: 'Malay',
		ar: 'Arabic',
		ja: 'Japanese',
		ko_KR: 'Korean',
		zh_CN: 'Chinese',
		fr_FR: 'French',
		de_DE: 'German',
		es_ES: 'Spanish',
		nl_NL: 'Dutch',
		jv_ID: 'Javanese',
		su_ID: 'Sundanese',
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
		jv_ID: 'ジャワ語',
		su_ID: 'スンダ語',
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
		jv_ID: '자바어',
		su_ID: '순다어',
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
		jv_ID: 'الجاوية',
		su_ID: 'السوندانية',
	},
};

function getLocalizedLabel(targetLocale, displayLocale, catalog) {
	if (LOCALIZED_NAMES[displayLocale]?.[targetLocale]) {
		return LOCALIZED_NAMES[displayLocale][targetLocale];
	}
	return catalog?.[targetLocale]?.native || targetLocale;
}

/**
 * Exact 1:1 Interactive Preview of the live Frontend Language Switcher.
 * Uses the exact same HTML markup and `assets/frontend/switcher.css` classes as Switcher.php.
 */
export default function SwitcherPreview({
	locales = ['id_ID', 'en_US'],
	catalog = {},
	flagsUrl = '',
	style = 'dropdown',
	theme = 'clean_light',
	customCss = '',
	showFlags = true,
	showNative = true,
	floating = true,
	floatingPos = 'bottom-end',
	uiLang = 'id',
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const cleanLocales = Array.from(new Set(locales.filter(Boolean)));
	const items = cleanLocales.length >= 2 ? cleanLocales : ['id_ID', 'en_US'];

	const [activeLoc, setActiveLoc] = useState(items[0]);
	const [open, setOpen] = useState(false);
	const [darkTheme, setDarkTheme] = useState(false);

	useEffect(() => {
		if (!items.includes(activeLoc)) {
			setActiveLoc(items[0]);
		}
	}, [items.join(',')]);

	const activeMeta = catalog?.[activeLoc] || { flag: 'id', code: activeLoc.slice(0, 2), native: activeLoc };
	const activeLabel = showNative
		? getLocalizedLabel(activeLoc, activeLoc, catalog)
		: String(activeMeta.code || activeLoc.slice(0, 2)).toUpperCase();

	const alignStart = floating && floatingPos === 'bottom-start';
	const isInlineVariant = ['inline', 'segmented', 'underline_tabs', 'pill_chips', 'compact_code', 'slash_links', 'flags'].includes(style);
	const variantCls = `mlbs-switcher mlbs-style-${style} mlbs-theme-${theme}`;
	const safePreviewCss = String(customCss || '').replace(/<[^>]*>/g, '');

	return (
		<div
			style={{
				background: darkTheme ? '#0f172a' : 'var(--ui-canvas)',
				border: '1px solid var(--ui-border)',
				borderRadius: '10px',
				padding: '14px 16px',
				marginBottom: '16px',
				transition: 'background-color 0.18s ease',
			}}
		>
			{safePreviewCss.trim() !== '' && <style>{safePreviewCss}</style>}
			<div
				style={{
					display: 'flex',
					alignItems: 'center',
					justifyContent: 'space-between',
					gap: '10px',
					flexWrap: 'wrap',
					marginBottom: '12px',
				}}
			>
				<div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
					<span
						style={{
							fontSize: '11.5px',
							fontWeight: 600,
							textTransform: 'uppercase',
							letterSpacing: '0.04em',
							color: darkTheme ? '#94a3b8' : 'var(--ui-ink-muted)',
						}}
					>
						{t('Pratinjau Langsung (1:1 Frontend)', 'Live Preview (1:1 Frontend)')}
					</span>
					<span style={{ fontSize: '11.5px', color: darkTheme ? '#cbd5e1' : 'var(--ui-ink-sec)' }}>
						·{' '}
						{floating
							? floatingPos === 'bottom-start'
								? t('Floating Kiri Bawah', 'Floating Bottom Start')
								: t('Floating Kanan Bawah', 'Floating Bottom End')
							: t('Shortcode / Blok / Menu', 'Shortcode / Block / Menu')}
					</span>
				</div>

				<div style={{ display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
					<button
						type="button"
						className="mlbs-btn mlbs-btn-sm"
						style={{
							height: '26px',
							padding: '0 9px',
							fontSize: '11.5px',
							background: !darkTheme ? 'var(--ui-accent-soft)' : '#1e293b',
							color: !darkTheme ? 'var(--ui-accent)' : '#cbd5e1',
							borderColor: !darkTheme ? 'var(--ui-accent)' : '#334155',
						}}
						onClick={() => setDarkTheme(false)}
					>
						{t('Tema Terang', 'Light Theme')}
					</button>
					<button
						type="button"
						className="mlbs-btn mlbs-btn-sm"
						style={{
							height: '26px',
							padding: '0 9px',
							fontSize: '11.5px',
							background: darkTheme ? '#0f766e' : '#ffffff',
							color: darkTheme ? '#ffffff' : 'var(--ui-ink-sec)',
							borderColor: darkTheme ? '#0f766e' : 'var(--ui-border)',
						}}
						onClick={() => setDarkTheme(true)}
					>
						{t('Tema Gelap', 'Dark Theme')}
					</button>
				</div>
			</div>

			<div
				style={{
					display: 'flex',
					alignItems: 'flex-end',
					justifyContent: floating ? (alignStart ? 'flex-start' : 'flex-end') : 'flex-start',
					minHeight: open && style === 'dropdown' ? '210px' : '56px',
					padding: '8px 4px',
					transition: 'min-height 0.15s ease',
				}}
			>
				{isInlineVariant ? (
					<nav className={variantCls} aria-label={t('Pratinjau Switcher', 'Switcher Preview')}>
						<ul className="mlbs-switcher-inline">
							{items.map((loc) => {
								const meta = catalog?.[loc] || { flag: 'id', code: loc.slice(0, 2), native: loc };
								const isActive = loc === activeLoc;
								const locName = getLocalizedLabel(loc, activeLoc, catalog);
								const label =
									style === 'flags'
										? ''
										: style === 'compact_code' || style === 'slash_links'
											? String(meta.code || loc.slice(0, 2)).toUpperCase()
											: showNative
												? locName
												: String(meta.code || loc.slice(0, 2)).toUpperCase();
								return (
									<li key={loc}>
										<a
											href="#preview"
											className={`mlbs-switcher-link${isActive ? ' is-active' : ''}`}
											title={locName}
											onClick={(e) => {
												e.preventDefault();
												setActiveLoc(loc);
											}}
										>
											{((showFlags && style !== 'slash_links') || style === 'flags') && (
												<img className="mlbs-flag" src={`${flagsUrl}${meta.flag}.svg`} alt="" width="18" height="12" />
											)}
											{label && <span>{label}</span>}
										</a>
									</li>
								);
							})}
						</ul>
					</nav>
				) : (
					<nav
						className={`${variantCls}${open ? ' is-open' : ''}${alignStart || !floating ? ' mlbs-preview-start' : ''}`}
						aria-label={t('Pratinjau Switcher', 'Switcher Preview')}
					>
						<button
							type="button"
							className="mlbs-switcher-btn"
							aria-expanded={open ? 'true' : 'false'}
							onClick={() => setOpen((o) => !o)}
						>
							{showFlags && (
								<img className="mlbs-flag" src={`${flagsUrl}${activeMeta.flag}.svg`} alt="" width="18" height="12" />
							)}
							{style === 'dropdown_card' && (
								<span className="mlbs-code-badge">{String(activeMeta.code || activeLoc.slice(0, 2)).toUpperCase()}</span>
							)}
							<span>{activeLabel}</span>
							<svg className="mlbs-chevron" viewBox="0 0 16 16" fill="none" aria-hidden="true">
								<path
									d="M4 6L8 10L12 6"
									stroke="currentColor"
									strokeWidth="1.5"
									strokeLinecap="round"
									strokeLinejoin="round"
								/>
							</svg>
						</button>
						<ul className="mlbs-switcher-menu">
							{items.map((loc) => {
								const meta = catalog?.[loc] || { flag: 'id', code: loc.slice(0, 2), native: loc };
								const isActive = loc === activeLoc;
								const locName = getLocalizedLabel(loc, activeLoc, catalog);
								const label = showNative ? locName : String(meta.code || loc.slice(0, 2)).toUpperCase();
								return (
									<li key={loc}>
										<a
											href="#preview"
											className={`mlbs-switcher-link${isActive ? ' is-active' : ''}`}
											onClick={(e) => {
												e.preventDefault();
												setActiveLoc(loc);
												setOpen(false);
											}}
										>
											{showFlags && (
												<img className="mlbs-flag" src={`${flagsUrl}${meta.flag}.svg`} alt="" width="18" height="12" />
											)}
											<span>{label}</span>
										</a>
									</li>
								);
							})}
						</ul>
					</nav>
				)}
			</div>
		</div>
	);
}
