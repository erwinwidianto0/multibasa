import { Check } from 'lucide-react';
import { pickText } from '../i18n/ui';
import { resolveLocaleCode } from '../utils/localeCatalog';
import ui from '../styles/ArcPage.module.css';

export function getSwitcherTemplateOptions(t) {
	return [
		{
			value: 'dropdown',
			label: t('Dropdown Pill', 'Dropdown Pill'),
			desc: t('Kapsul modern dengan bendera & menu turun', 'Modern pill with flag & dropdown menu'),
		},
		{
			value: 'dropdown_minimal',
			label: t('Dropdown Minimalis', 'Minimal Dropdown'),
			desc: t('Ringan tanpa bingkai berlebih untuk navbar', 'Borderless clean look for navigation bars'),
		},
		{
			value: 'dropdown_card',
			label: t('Dropdown Card + Kode', 'Card Dropdown + Code'),
			desc: t('Tombol modern dengan badge kode ISO (ID/EN)', 'Modern button with ISO code badge (ID/EN)'),
		},
		{
			value: 'segmented',
			label: t('Segmented Bar', 'Segmented Bar'),
			desc: t('Bar terpadu gaya SaaS & Apple/Arc UI', 'Unified SaaS segmented pill bar'),
		},
		{
			value: 'underline_tabs',
			label: t('Underline Tabs', 'Underline Tabs'),
			desc: t('Tab editorial bersih dengan garis bawah aktif', 'Editorial tabs with active bottom indicator'),
		},
		{
			value: 'inline',
			label: t('Tombol Inline', 'Inline Buttons'),
			desc: t('Deretan tombol terpisah sejajar', 'Clean row of individual language buttons'),
		},
		{
			value: 'pill_chips',
			label: t('Floating Chips', 'Floating Chips'),
			desc: t('Kapsul bulat penuh dengan bayangan halus', 'Full-rounded pill chips with subtle shadow'),
		},
		{
			value: 'compact_code',
			label: t('Kode Kompak (ID · EN)', 'Compact Code (ID · EN)'),
			desc: t('Hemat ruang hanya 2 huruf kode ISO', 'Space-saving 2-letter ISO code chips'),
		},
		{
			value: 'slash_links',
			label: t('Editorial Slash (ID / EN)', 'Editorial Slash (ID / EN)'),
			desc: t('Tipografi bersih dengan pemisah garis miring /', 'Clean typography separated by slash /'),
		},
		{
			value: 'flags',
			label: t('Bendera Saja', 'Flags Only'),
			desc: t('Ikon bendera SVG lokal minimalis', 'Minimal local SVG flag badges'),
		},
	];
}

export function getSwitcherThemeOptions(t) {
	return [
		{ value: 'clean_light', label: t('Clean Light', 'Clean Light'), bg: '#ffffff', border: '#cbd5e1', accent: '#0f766e' },
		{ value: 'midnight_dark', label: t('Midnight Dark', 'Midnight Dark'), bg: '#0f172a', border: '#334155', accent: '#2dd4bf' },
		{ value: 'obsidian_gold', label: t('Obsidian Gold', 'Obsidian Gold'), bg: '#09090b', border: '#27272a', accent: '#fbbf24' },
		{ value: 'glassmorphism', label: t('Glass Frost', 'Glass Frost'), bg: '#e2e8f0', border: '#94a3b8', accent: '#0f766e' },
		{ value: 'glass_dark', label: t('Dark Frosted', 'Dark Frosted'), bg: '#1e293b', border: '#475569', accent: '#2dd4bf' },
		{ value: 'teal_brand', label: t('Teal Studio', 'Teal Studio'), bg: '#0f766e', border: '#0d9488', accent: '#ffffff' },
		{ value: 'ocean_blue', label: t('Ocean Blue', 'Ocean Blue'), bg: '#f0f9ff', border: '#bae6fd', accent: '#0369a1' },
		{ value: 'emerald_mint', label: t('Emerald Mint', 'Emerald Mint'), bg: '#ecfdf5', border: '#a7f3d0', accent: '#047857' },
		{ value: 'warm_editorial', label: t('Warm Paper', 'Warm Paper'), bg: '#faf8f5', border: '#dfd8cc', accent: '#92400e' },
		{ value: 'royal_indigo', label: t('Indigo Modern', 'Indigo Modern'), bg: '#eef2ff', border: '#c7d2fe', accent: '#4338ca' },
	];
}

export default function SwitcherStylePicker({
	locales = ['id_ID', 'en_US'],
	catalog = {},
	flagsUrl = '',
	style = 'dropdown',
	theme = 'clean_light',
	showFlags = true,
	showNative = true,
	uiLang = 'id',
	onChangeStyle,
	onChangeTheme,
	asSettingsRows = false,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const cleanLocales = Array.from(new Set(locales.filter(Boolean)));
	const sample = (cleanLocales.length >= 2 ? cleanLocales : ['id_ID', 'en_US']).slice(0, 2);
	const templateOptions = getSwitcherTemplateOptions(t);
	const themeOptions = getSwitcherThemeOptions(t);

	const renderTemplateThumb = (tplValue) => {
		const isDark = theme === 'midnight_dark' || theme === 'obsidian_gold' || theme === 'glass_dark';
		const cls = `mlbs-switcher mlbs-style-${tplValue} mlbs-theme-${theme}`;
		const wrapStyle = {
			display: 'flex',
			alignItems: 'center',
			justifyContent: 'center',
			minHeight: '46px',
			padding: '6px 8px',
			borderRadius: '8px',
			background: isDark ? '#0f172a' : 'var(--ui-canvas)',
			border: '1px solid var(--ui-border)',
			pointerEvents: 'none',
			transform: 'scale(0.84)',
			transformOrigin: 'center',
		};

		if (tplValue === 'dropdown' || tplValue === 'dropdown_minimal' || tplValue === 'dropdown_card') {
			const firstLoc = sample[0] || 'id_ID';
			const meta = catalog?.[firstLoc] || { flag: 'id', code: 'id', native: 'Indonesia' };
			return (
				<div style={wrapStyle}>
					<div className={cls}>
						<button type="button" className="mlbs-switcher-btn" tabIndex={-1}>
							{showFlags && (
								<img className="mlbs-flag" src={`${flagsUrl}${meta.flag}.svg`} alt="" width="18" height="12" />
							)}
							{tplValue === 'dropdown_card' && (
								<span className="mlbs-code-badge">{String(meta.code || 'ID').toUpperCase()}</span>
							)}
							<span>{showNative ? meta.native : String(meta.code || 'ID').toUpperCase()}</span>
							<svg className="mlbs-chevron" viewBox="0 0 16 16" fill="none" aria-hidden="true">
								<path d="M4 6L8 10L12 6" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round" />
							</svg>
						</button>
					</div>
				</div>
			);
		}

		return (
			<div style={wrapStyle}>
				<div className={cls}>
					<ul className="mlbs-switcher-inline">
						{sample.map((loc, idx) => {
							const locCode = resolveLocaleCode(loc, catalog);
							const meta = catalog?.[loc] || { flag: idx === 0 ? 'id' : 'us', code: locCode, native: loc };
							const lbl =
								tplValue === 'flags'
									? ''
									: tplValue === 'compact_code' || tplValue === 'slash_links'
										? locCode.toUpperCase()
										: showNative
											? meta.native
											: locCode.toUpperCase();
							return (
								<li key={loc}>
									<a href="#thumb" tabIndex={-1} className={`mlbs-switcher-link${idx === 0 ? ' is-active' : ''}`}>
										{((showFlags && tplValue !== 'slash_links') || tplValue === 'flags') && (
											<img className="mlbs-flag" src={`${flagsUrl}${meta.flag}.svg`} alt="" width="18" height="12" />
										)}
										{lbl && <span>{lbl}</span>}
									</a>
								</li>
							);
						})}
					</ul>
				</div>
			</div>
		);
	};

	const sectionStyle = asSettingsRows
		? { padding: '16px 20px', borderBottom: '1px solid var(--ui-border)' }
		: { marginTop: '16px' };

	return (
		<>
			<div style={sectionStyle}>
				<div style={{ marginBottom: '10px' }}>
					<span className={asSettingsRows ? ui.settingTitle : 'mlbs-label'}>
						{t('Pilih Template Tampilan (10 Gaya)', 'Choose Display Template (10 Styles)')}
					</span>
					<p className={asSettingsRows ? ui.settingHint : 'mlbs-card-desc'} style={asSettingsRows ? undefined : { marginTop: '2px' }}>
						{t(
							'Klik kartu template untuk melihat pratinjau langsung 1:1. Berlaku di floating pill, shortcode, blok Gutenberg, dan widget.',
							'Click any template card for an instant 1:1 preview. Applies to floating pill, shortcode, Gutenberg block, and widgets.'
						)}
					</p>
				</div>
				<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(210px, 1fr))', gap: '10px' }}>
					{templateOptions.map((tpl) => {
						const active = style === tpl.value;
						return (
							<button
								key={tpl.value}
								type="button"
								onClick={() => onChangeStyle(tpl.value)}
								style={{
									textAlign: 'left',
									padding: '10px',
									borderRadius: '10px',
									fontFamily: 'inherit',
									color: 'var(--ui-ink)',
									border: active ? '1.5px solid var(--ui-accent)' : '1px solid var(--ui-border)',
									background: active ? 'var(--ui-accent-soft)' : 'var(--ui-surface)',
									cursor: 'pointer',
									display: 'flex',
									flexDirection: 'column',
									gap: '8px',
									transition: 'border-color 0.15s ease, background-color 0.15s ease',
								}}
							>
								{renderTemplateThumb(tpl.value)}
								<div>
									<div style={{ fontSize: '12.5px', fontWeight: 600, color: 'var(--ui-ink)', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '6px' }}>
										<span>{tpl.label}</span>
										{active && <Check size={13} strokeWidth={2.2} style={{ color: 'var(--ui-accent)' }} aria-hidden="true" />}
									</div>
									<div style={{ fontSize: '11.5px', color: 'var(--ui-ink-muted)', marginTop: '2px', lineHeight: 1.35 }}>
										{tpl.desc}
									</div>
								</div>
							</button>
						);
					})}
				</div>
			</div>

			<div style={sectionStyle}>
				<div style={{ marginBottom: '10px' }}>
					<span className={asSettingsRows ? ui.settingTitle : 'mlbs-label'}>
						{t('Pilih Tema Warna & Permukaan (10 Tema)', 'Choose Color & Surface Theme (10 Themes)')}
					</span>
					<p className={asSettingsRows ? ui.settingHint : 'mlbs-card-desc'} style={asSettingsRows ? undefined : { marginTop: '2px' }}>
						{t(
							'Sesuaikan palet warna switcher dengan header, footer, atau identitas merek website Anda.',
							'Match the switcher palette with your header, footer, or brand identity.'
						)}
					</p>
				</div>
				<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(150px, 1fr))', gap: '8px' }}>
					{themeOptions.map((th) => {
						const active = theme === th.value;
						return (
							<button
								key={th.value}
								type="button"
								onClick={() => onChangeTheme(th.value)}
								style={{
									display: 'flex',
									alignItems: 'center',
									gap: '8px',
									padding: '9px 11px',
									borderRadius: '9px',
									fontFamily: 'inherit',
									color: 'var(--ui-ink)',
									border: active ? '1.5px solid var(--ui-accent)' : '1px solid var(--ui-border)',
									background: active ? 'var(--ui-accent-soft)' : 'var(--ui-surface)',
									cursor: 'pointer',
									textAlign: 'left',
								}}
							>
								<span
									aria-hidden="true"
									style={{
										width: '20px',
										height: '20px',
										borderRadius: '999px',
										background: th.bg,
										border: `2px solid ${th.border}`,
										boxShadow: `inset 0 0 0 4px ${th.accent}`,
										flexShrink: 0,
									}}
								/>
								<span style={{ fontSize: '12.5px', fontWeight: active ? 600 : 500, color: 'var(--ui-ink)' }}>
									{th.label}
								</span>
							</button>
						);
					})}
				</div>
			</div>
		</>
	);
}
