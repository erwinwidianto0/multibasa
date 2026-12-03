import { useId, useState } from '@wordpress/element';
import { Check, Copy, Download, Trash2, Upload } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import SwitcherPreview from '../components/SwitcherPreview';
import { resolveLocaleCode } from '../utils/localeCatalog';
import { Button } from '../components/arc/button/button';
import { ConfirmMorph } from '../components/arc/confirm-morph/confirm-morph';
import SegmentedControl from '../components/arc/segmented-control/segmented-control';
import { Switch } from '../components/arc/switch/switch';
import { Textarea } from '../components/arc/textarea/textarea';
import ui from '../styles/ArcPage.module.css';

export default function SwitcherTab({
	settings,
	catalog,
	flagsUrl,
	uiLang = 'id',
	wpAdminLocale = 'en_US',
	assignableRoles = [],
	onUpdated,
	onRolesUpdated,
	onNotify,
}) {
	const id = useId();
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [form, setForm] = useState({
		admin_language: settings.admin_language || 'auto',
		switcher_style: settings.switcher_style || 'dropdown',
		switcher_theme: settings.switcher_theme || 'clean_light',
		switcher_custom_css: settings.switcher_custom_css || '',
		switcher_show_flags: Boolean(settings.switcher_show_flags),
		switcher_show_native: Boolean(settings.switcher_show_native),
		switcher_floating: Boolean(settings.switcher_floating),
		switcher_floating_pos: settings.switcher_floating_pos || 'bottom-end',
		auto_detect_banner: Boolean(settings.auto_detect_banner),
		enable_woocommerce: Boolean(settings.enable_woocommerce),
		enable_elementor: Boolean(settings.enable_elementor),
		enable_seo: Boolean(settings.enable_seo),
		enable_gettext: Boolean(settings.enable_gettext),
		translator_roles: Array.isArray(settings.translator_roles) ? settings.translator_roles : [],
		enable_analytics: Boolean(settings.enable_analytics),
		analytics_exclude_admins:
			settings.analytics_exclude_admins !== undefined ? Boolean(settings.analytics_exclude_admins) : true,
		analytics_identify_users: Boolean(settings.analytics_identify_users),
		analytics_respect_dnt: Boolean(settings.analytics_respect_dnt),
		analytics_retention_days: Number(settings.analytics_retention_days || 90),
		telemetry_opt_in: Boolean(settings.telemetry_opt_in),
		delete_data_on_uninstall: Boolean(settings.delete_data_on_uninstall),
	});
	const [saving, setSaving] = useState(false);
	const [saved, setSaved] = useState(false);

	const [includeManual, setIncludeManual] = useState(false);
	const [importJson, setImportJson] = useState('');
	const [importing, setImporting] = useState(false);
	const [copiedCode, setCopiedCode] = useState('');

	const copyShortcode = (text) => {
		const done = () => {
			setCopiedCode(text);
			onNotify(t(`Shortcode "${text}" disalin ke clipboard.`, `Shortcode "${text}" copied to clipboard.`));
			window.setTimeout(() => setCopiedCode((prev) => (prev === text ? '' : prev)), 2200);
		};
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text).then(done).catch(() => {
				const ta = document.createElement('textarea');
				ta.value = text;
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				document.body.appendChild(ta);
				ta.select();
				try {
					document.execCommand('copy');
					done();
				} catch (_e) {}
				document.body.removeChild(ta);
			});
			return;
		}
		const ta = document.createElement('textarea');
		ta.value = text;
		ta.style.position = 'fixed';
		ta.style.opacity = '0';
		document.body.appendChild(ta);
		ta.select();
		try {
			document.execCommand('copy');
			done();
		} catch (_e) {}
		document.body.removeChild(ta);
	};

	const patchForm = (patch) => {
		setSaved(false);
		setForm((prev) => ({ ...prev, ...patch }));
	};

	const previewLocales = Array.from(new Set([settings.source_locale || 'id_ID', ...(settings.target_locales || ['en_US'])]));
	const wpLocaleIsId = String(wpAdminLocale || '').toLowerCase().startsWith('id') || String(wpAdminLocale || '').toLowerCase().startsWith('ms');
	const detectedWpLabel = wpLocaleIsId ? `Bahasa Indonesia (${wpAdminLocale})` : `English (${wpAdminLocale})`;

	const toggleTranslatorRole = (slug, checked) => {
		setSaved(false);
		setForm((prev) => {
			const cur = Array.isArray(prev.translator_roles) ? prev.translator_roles : [];
			const next = checked ? Array.from(new Set([...cur, slug])) : cur.filter((r) => r !== slug);
			return { ...prev, translator_roles: next };
		});
	};

	const save = () => {
		setSaving(true);
		api.saveSettings(form)
			.then((res) => {
				onUpdated(res.settings);
				if (Array.isArray(res.assignable_roles)) {
					onRolesUpdated?.(res.assignable_roles);
				}
				setSaved(true);
				onNotify(t('Pengaturan switcher dan sistem tersimpan.', 'Switcher and system settings saved.'));
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan pengaturan.', 'Failed to save settings.'), 'err'))
			.finally(() => setSaving(false));
	};

	const exportSettingsJson = () => {
		const safeExport = { ...settings, ...form };
		delete safeExport.telemetry_opt_in;
		delete safeExport.translator_roles;
		delete safeExport.enable_analytics;
		delete safeExport.analytics_identify_users;
		delete safeExport.analytics_respect_dnt;
		const blob = new Blob([JSON.stringify(safeExport, null, 2)], { type: 'application/json' });
		const url = URL.createObjectURL(blob);
		const a = document.createElement('a');
		a.href = url;
		a.download = 'multibasa-settings.json';
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		URL.revokeObjectURL(url);
		onNotify(t('Pengaturan diekspor ke multibasa-settings.json (tanpa API key).', 'Settings exported to multibasa-settings.json (API keys excluded).'));
	};

	const runImportSettings = () => {
		try {
			const parsed = JSON.parse(importJson);
			setImporting(true);
			api.importSettings(parsed)
				.then((res) => {
					onUpdated(res.settings);
					setImportJson('');
					onNotify(t('Pengaturan berhasil diimpor.', 'Settings imported successfully.'));
				})
				.catch((e) => onNotify(e.message || t('Gagal mengimpor pengaturan.', 'Failed to import settings.'), 'err'))
				.finally(() => setImporting(false));
		} catch {
			onNotify(t('Format JSON tidak valid. Periksa kembali teks yang ditempel.', 'Invalid JSON format. Please check the pasted text.'), 'err');
		}
	};

	const runPurgeCache = () =>
		api.purgeCache(includeManual).then((res) => {
			onNotify(
				t(
					`Cache terjemahan dibersihkan (${res.deleted || 0} entri dihapus).`,
					`Translation cache cleared (${res.deleted || 0} entries deleted).`
				)
			);
		});

	const templateOptions = [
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

	const themeOptions = [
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

	const cssPresets = [
		{
			label: t('Sudut Tajam (0px)', 'Sharp Corners (0px)'),
			css: '.mlbs-switcher button.mlbs-switcher-btn,\n.mlbs-switcher ul.mlbs-switcher-inline a.mlbs-switcher-link {\n  border-radius: 0px;\n}',
		},
		{
			label: t('Bayangan Glow', 'Soft Glow Shadow'),
			css: '.mlbs-switcher button.mlbs-switcher-btn {\n  box-shadow: 0 6px 20px rgba(15, 118, 110, 0.25);\n}',
		},
		{
			label: t('Font Tebal & Uppercase', 'Bold Uppercase'),
			css: '.mlbs-switcher {\n  font-weight: 700;\n  letter-spacing: 0.05em;\n  text-transform: uppercase;\n}',
		},
	];

	const renderTemplateThumb = (tplValue) => {
		const isDark = form.switcher_theme === 'midnight_dark' || form.switcher_theme === 'obsidian_gold' || form.switcher_theme === 'glass_dark';
		const cls = `mlbs-switcher mlbs-style-${tplValue} mlbs-theme-${form.switcher_theme}`;
		const sample = previewLocales.slice(0, 2);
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
							{form.switcher_show_flags && (
								<img className="mlbs-flag" src={`${flagsUrl}${meta.flag}.svg`} alt="" width="18" height="12" />
							)}
							{tplValue === 'dropdown_card' && (
								<span className="mlbs-code-badge">{String(meta.code || 'ID').toUpperCase()}</span>
							)}
							<span>{form.switcher_show_native ? meta.native : String(meta.code || 'ID').toUpperCase()}</span>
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
										: form.switcher_show_native
											? meta.native
											: locCode.toUpperCase();
							return (
								<li key={loc}>
									<a href="#thumb" tabIndex={-1} className={`mlbs-switcher-link${idx === 0 ? ' is-active' : ''}`}>
										{((form.switcher_show_flags && tplValue !== 'slash_links') || tplValue === 'flags') && (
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

	const floatingPosOptions = [
		{ value: 'bottom-end', label: t('Pojok kanan bawah', 'Bottom end') },
		{ value: 'bottom-start', label: t('Pojok kiri bawah', 'Bottom start') },
	];

	const integrationRows = [
		{
			key: 'enable_woocommerce',
			title: t('WooCommerce (HPOS)', 'WooCommerce (HPOS)'),
			hint: t('Produk, variasi, atribut, keranjang, dan endpoint akun.', 'Products, variations, attributes, cart, and account endpoints.'),
		},
		{
			key: 'enable_elementor',
			title: t('Elementor v3 dan v4 Atomic', 'Elementor v3 and v4 Atomic'),
			hint: t('Overlay non-destruktif menjaga tata letak dan style 100% utuh.', 'Non-destructive text overlay keeps layout and styles 100% intact.'),
		},
		{
			key: 'enable_seo',
			title: t('SEO metadata dan sitemap', 'SEO metadata and sitemaps'),
			hint: t('Yoast, Rank Math, AIOSEO, tag hreflang, dan XML sitemap per bahasa.', 'Yoast, Rank Math, AIOSEO, hreflang tags, and per-language XML sitemaps.'),
		},
		{
			key: 'enable_gettext',
			title: t('Override sistem, tema, dan plugin', 'Core, theme, and plugin overrides'),
			hint: t('Kompilasi berkas .mo dan .l10n.php untuk WordPress 6.5+.', 'Compiles .mo and .l10n.php files for WordPress 6.5+.'),
		},
	];

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Switcher dan sistem', 'Switcher and system')}</h2>
					<p className={ui.subtitle} style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
						<span>
							{t('Ringan (< 5 KB vanilla JS/CSS tanpa jQuery) dengan bendera SVG lokal. Shortcode:', 'Lightweight (< 5 KB vanilla JS/CSS, zero jQuery) with local SVG flags. Shortcode:')}
						</span>
						<span style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
							<code className={ui.codeChip}>[mlbs_switcher]</code>
							<Button
								variant="secondary"
								size="sm"
								onClick={() => copyShortcode('[mlbs_switcher]')}
								aria-label={t('Salin shortcode [mlbs_switcher]', 'Copy shortcode [mlbs_switcher]')}
							>
								{copiedCode === '[mlbs_switcher]' ? <Check size={13} strokeWidth={2} aria-hidden="true" /> : <Copy size={13} strokeWidth={1.75} aria-hidden="true" />}
								<span>{copiedCode === '[mlbs_switcher]' ? t('Tersalin', 'Copied') : t('Salin', 'Copy')}</span>
							</Button>
							<Button
								variant="ghost"
								size="sm"
								onClick={() => copyShortcode(`[mlbs_switcher style="${form.switcher_style}" theme="${form.switcher_theme}"]`)}
								title={t('Salin shortcode beserta style & tema yang sedang dipilih', 'Copy shortcode with active style & theme attributes')}
							>
								{copiedCode.includes('style=') ? <Check size={13} strokeWidth={2} aria-hidden="true" /> : <Copy size={13} strokeWidth={1.75} aria-hidden="true" />}
								<span>{copiedCode.includes('style=') ? t('Tersalin', 'Copied') : t('Salin + Tema', 'Copy + Theme')}</span>
							</Button>
						</span>
					</p>
				</div>
			</header>

			<section className={ui.surfaceCard} aria-label={t('Pratinjau dan tampilan switcher', 'Switcher preview and display')}>
				<div className={ui.surfaceBody}>
					<SwitcherPreview
						locales={previewLocales}
						catalog={catalog}
						flagsUrl={flagsUrl}
						style={form.switcher_style}
						theme={form.switcher_theme}
						customCss={form.switcher_custom_css}
						showFlags={form.switcher_show_flags}
						showNative={form.switcher_show_native}
						floating={form.switcher_floating}
						floatingPos={form.switcher_floating_pos}
						uiLang={uiLang}
					/>
				</div>

				<div className={ui.rowList}>
					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<label htmlFor={`${id}-admin-lang`} className={ui.settingTitle}>
								{t('Bahasa antarmuka plugin', 'Plugin interface language')}
							</label>
							<p className={ui.settingHint}>
								{t('Default mengikuti bahasa WordPress Anda:', 'Defaults to your WordPress language:')}{' '}
								<code className={ui.codeChip}>{detectedWpLabel}</code>
							</p>
						</div>
						<div className={ui.settingControl}>
							<select
								id={`${id}-admin-lang`}
								className={ui.select}
								value={form.admin_language}
								onChange={(e) => patchForm({ admin_language: e.target.value })}
							>
								<option value="auto">
									{t(`Ikuti bahasa WordPress (${wpAdminLocale})`, `Follow WordPress language (${wpAdminLocale})`)}
								</option>
								<option value="id_ID">Bahasa Indonesia (id_ID)</option>
								<option value="en_US">English (en_US)</option>
							</select>
						</div>
					</div>

					<div style={{ padding: '16px 20px', borderBottom: '1px solid var(--ui-border)' }}>
						<div style={{ marginBottom: '10px' }}>
							<span className={ui.settingTitle}>{t('Pilih Template Tampilan (10 Gaya)', 'Choose Display Template (10 Styles)')}</span>
							<p className={ui.settingHint}>
								{t('Klik kartu template untuk melihat pratinjau langsung 1:1. Berlaku di floating pill, shortcode, blok Gutenberg, dan widget.', 'Click any template card for an instant 1:1 preview. Applies to floating pill, shortcode, Gutenberg block, and widgets.')}
							</p>
						</div>
						<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(210px, 1fr))', gap: '10px' }}>
							{templateOptions.map((tpl) => {
								const active = form.switcher_style === tpl.value;
								return (
									<button
										key={tpl.value}
										type="button"
										onClick={() => patchForm({ switcher_style: tpl.value })}
										style={{
											textAlign: 'left',
											padding: '10px',
											borderRadius: '10px',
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

					<div style={{ padding: '16px 20px', borderBottom: '1px solid var(--ui-border)' }}>
						<div style={{ marginBottom: '10px' }}>
							<span className={ui.settingTitle}>{t('Pilih Tema Warna & Permukaan (10 Tema)', 'Choose Color & Surface Theme (10 Themes)')}</span>
							<p className={ui.settingHint}>
								{t('Sesuaikan palet warna switcher dengan header, footer, atau identitas merek website Anda.', 'Match the switcher palette with your header, footer, or brand identity.')}
							</p>
						</div>
						<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(150px, 1fr))', gap: '8px' }}>
							{themeOptions.map((th) => {
								const active = form.switcher_theme === th.value;
								return (
									<button
										key={th.value}
										type="button"
										onClick={() => patchForm({ switcher_theme: th.value })}
										style={{
											display: 'flex',
											alignItems: 'center',
											gap: '8px',
											padding: '9px 11px',
											borderRadius: '9px',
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

					<div style={{ padding: '16px 20px', borderBottom: '1px solid var(--ui-border)' }}>
						<div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '10px', flexWrap: 'wrap', marginBottom: '8px' }}>
							<div>
								<label htmlFor={`${id}-custom-css`} className={ui.settingTitle}>
									{t('Custom CSS Switcher (Pratinjau Live 1:1)', 'Custom Switcher CSS (Live 1:1 Preview)')}
								</label>
								<p className={ui.settingHint}>
									{t('Tulis CSS khusus untuk menyesuaikan ukuran, font, radius, bayangan, atau warna. Perubahan langsung terlihat di pratinjau atas.', 'Write custom CSS to adjust size, font, radius, shadow, or colors. Changes appear live in the preview above.')}
								</p>
							</div>
							<div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
								{cssPresets.map((preset) => (
									<Button
										key={preset.label}
										variant="secondary"
										size="sm"
										onClick={() =>
											patchForm({
												switcher_custom_css: form.switcher_custom_css
													? `${form.switcher_custom_css}\n${preset.css}`
													: preset.css,
											})
										}
									>
										+ {preset.label}
									</Button>
								))}
								{form.switcher_custom_css && (
									<Button variant="ghost" size="sm" onClick={() => patchForm({ switcher_custom_css: '' })}>
										{t('Reset CSS', 'Reset CSS')}
									</Button>
								)}
							</div>
						</div>
						<Textarea
							id={`${id}-custom-css`}
							rows={4}
							value={form.switcher_custom_css}
							onChange={(e) => patchForm({ switcher_custom_css: e.target.value })}
							placeholder={`.mlbs-switcher button.mlbs-switcher-btn {\n  border-radius: 12px;\n  font-size: 14px;\n}`}
							style={{ fontFamily: 'ui-monospace, SFMono-Regular, Menlo, monospace', fontSize: '12.5px' }}
						/>
						<p className={ui.settingHint} style={{ marginTop: '6px' }}>
							{t('Selector tersedia:', 'Available selectors:')}{' '}
							<code className={ui.codeChip}>.mlbs-switcher</code>{' '}
							<code className={ui.codeChip}>.mlbs-switcher-btn</code>{' '}
							<code className={ui.codeChip}>.mlbs-switcher-menu</code>{' '}
							<code className={ui.codeChip}>.mlbs-switcher-link</code>{' '}
							<code className={ui.codeChip}>.is-active</code>
						</p>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-flags`} className={ui.settingTitle}>
								{t('Tampilkan bendera SVG lokal', 'Show local SVG flags')}
							</span>
							<p id={`${id}-flags-hint`} className={ui.settingHint}>
								{t('Dimuat langsung dari server Anda tanpa CDN eksternal.', 'Served locally from your site with zero external CDN requests.')}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-flags`}
							aria-describedby={`${id}-flags-hint`}
							checked={form.switcher_show_flags}
							onCheckedChange={(switcher_show_flags) => patchForm({ switcher_show_flags })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-native`} className={ui.settingTitle}>
								{t('Tampilkan nama bahasa dinamis', 'Show dynamic language names')}
							</span>
							<p id={`${id}-native-hint`} className={ui.settingHint}>
								{t('Menyesuaikan label bahasa dengan bahasa yang sedang aktif.', 'Adapts language labels to the active page language.')}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-native`}
							aria-describedby={`${id}-native-hint`}
							checked={form.switcher_show_native}
							onCheckedChange={(switcher_show_native) => patchForm({ switcher_show_native })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-floating`} className={ui.settingTitle}>
								{t('Tombol mengambang (floating pill)', 'Floating switcher pill')}
							</span>
							<p id={`${id}-floating-hint`} className={ui.settingHint}>
								{t('Tampilkan pemilih bahasa otomatis di pojok layar tanpa mengubah tema.', 'Show an automatic corner switcher without editing your theme.')}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-floating`}
							aria-describedby={`${id}-floating-hint`}
							checked={form.switcher_floating}
							onCheckedChange={(switcher_floating) => patchForm({ switcher_floating })}
						/>
					</div>

					{form.switcher_floating && (
						<div className={ui.settingRow}>
							<div className={ui.settingCopy}>
								<span className={ui.settingTitle}>{t('Posisi tombol mengambang', 'Floating pill position')}</span>
								<p className={ui.settingHint}>
									{t('Menyesuaikan arah baca RTL secara otomatis.', 'Automatically adapts to RTL reading direction.')}
								</p>
							</div>
							<div className={ui.settingControl}>
								<SegmentedControl
									label={t('Posisi tombol mengambang', 'Floating position')}
									options={floatingPosOptions}
									value={form.switcher_floating_pos}
									onValueChange={(switcher_floating_pos) => patchForm({ switcher_floating_pos })}
								/>
							</div>
						</div>
					)}

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-banner`} className={ui.settingTitle}>
								{t('Saran bahasa browser (ramah SEO)', 'Browser language suggestion (SEO-safe)')}
							</span>
							<p id={`${id}-banner-hint`} className={ui.settingHint}>
								{t(
									'Menampilkan bar saran ringan tanpa redirect paksa sehingga aman bagi Googlebot.',
									'Displays a non-intrusive suggestion bar with no forced redirects, Googlebot-safe.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-banner`}
							aria-describedby={`${id}-banner-hint`}
							checked={form.auto_detect_banner}
							onCheckedChange={(auto_detect_banner) => patchForm({ auto_detect_banner })}
						/>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>
								{t('Konten kondisional per bahasa', 'Language-conditional content')}
							</span>
							<p className={ui.settingHint}>
								{t(
									'Tampilkan promo, blok Gutenberg (Inspector kanan), atau item Menu (Tampilan → Menu) khusus untuk bahasa tertentu saja.',
									'Show promotions, Gutenberg blocks (right Inspector), or Menu items (Appearance → Menus) only for specific languages.'
								)}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', alignItems: 'center' }}>
								<code className={ui.codeChip}>[mlbs_lang include="en"]...[/mlbs_lang]</code>
								<Button
									variant="secondary"
									size="sm"
									onClick={() => copyShortcode('[mlbs_lang include="en"]...[/mlbs_lang]')}
								>
									{copiedCode === '[mlbs_lang include="en"]...[/mlbs_lang]' ? <Check size={13} strokeWidth={2} aria-hidden="true" /> : <Copy size={13} strokeWidth={1.75} aria-hidden="true" />}
									<span>{copiedCode === '[mlbs_lang include="en"]...[/mlbs_lang]' ? t('Tersalin', 'Copied') : t('Salin', 'Copy')}</span>
								</Button>
							</div>
							<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', alignItems: 'center', marginTop: '6px' }}>
								<code className={ui.codeChip}>[mlbs_lang exclude="id"]...[/mlbs_lang]</code>
								<Button
									variant="ghost"
									size="sm"
									onClick={() => copyShortcode('[mlbs_lang exclude="id"]...[/mlbs_lang]')}
								>
									{copiedCode === '[mlbs_lang exclude="id"]...[/mlbs_lang]' ? <Check size={13} strokeWidth={2} aria-hidden="true" /> : <Copy size={13} strokeWidth={1.75} aria-hidden="true" />}
									<span>{copiedCode === '[mlbs_lang exclude="id"]...[/mlbs_lang]' ? t('Tersalin', 'Copied') : t('Salin', 'Copy')}</span>
								</Button>
							</div>
						</div>
					</div>
				</div>
			</section>

			<section className={ui.surfaceCard} aria-labelledby={`${id}-analytics`}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id={`${id}-analytics`} className={ui.surfaceTitle}>
							{t('Analytics pengunjung dan privasi', 'Visitor analytics and privacy')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t(
								'100% lokal tanpa cookie, tanpa IP mentah, dan menghormati DNT/GPC otomatis',
								'100% local, cookieless, zero raw IP storage, and auto-honors DNT/GPC'
							)}
						</p>
					</div>
				</div>
				<div className={ui.rowList}>
					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-analytics-enable`} className={ui.settingTitle}>
								{t('Aktifkan analytics pengunjung lokal', 'Enable local visitor & realtime analytics')}
							</span>
							<p id={`${id}-analytics-enable-hint`} className={ui.settingHint}>
								{t(
									'Menjalankan beacon < 3 KB untuk mencatat kunjungan bahasa, klik switcher, dan pengunjung realtime.',
									'Runs a < 3 KB beacon to track language views, switcher clicks, and realtime visitors.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-analytics-enable`}
							aria-describedby={`${id}-analytics-enable-hint`}
							checked={form.enable_analytics}
							onCheckedChange={(enable_analytics) => patchForm({ enable_analytics })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-analytics-admins`} className={ui.settingTitle}>
								{t('Abaikan Administrator WP', 'Exclude WP Administrators')}
							</span>
							<p id={`${id}-analytics-admins-hint`} className={ui.settingHint}>
								{t(
									'Kunjungan admin saat login tidak masuk laporan. Matikan sementara bila ingin menguji tracking sebagai admin.',
									'Logged-in admin visits are excluded. Temporarily disable if you want to test tracking while logged in.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-analytics-admins`}
							aria-describedby={`${id}-analytics-admins-hint`}
							checked={form.analytics_exclude_admins}
							onCheckedChange={(analytics_exclude_admins) => patchForm({ analytics_exclude_admins })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-analytics-users`} className={ui.settingTitle}>
								{t('Identifikasi user login (Opsional GDPR)', 'Identify logged-in users (Optional GDPR)')}
							</span>
							<p id={`${id}-analytics-users-hint`} className={ui.settingHint}>
								{t(
									'Nonaktif = seluruh pengunjung anonim. Terhubung otomatis ke alat Export/Hapus Privasi WordPress.',
									'Off = full anonymity. Integrated with WordPress Personal Data Exporter and Eraser.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-analytics-users`}
							aria-describedby={`${id}-analytics-users-hint`}
							checked={form.analytics_identify_users}
							onCheckedChange={(analytics_identify_users) => patchForm({ analytics_identify_users })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-analytics-dnt`} className={ui.settingTitle}>
								{t('Abaikan pengunjung DNT / GPC (Opsional)', 'Skip DNT / GPC browsers (Optional)')}
							</span>
							<p id={`${id}-analytics-dnt-hint`} className={ui.settingHint}>
								{t(
									'Nonaktif = pengunjung Mode Penyamaran / Firefox / Brave tetap dihitung secara anonim tanpa cookie. Aktif = abaikan semua kunjungan dengan header Do Not Track / GPC.',
									'Off = Private Window / Firefox / Brave visits still count anonymously without cookies. On = drop all visits sending DNT / GPC headers.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-analytics-dnt`}
							aria-describedby={`${id}-analytics-dnt-hint`}
							checked={form.analytics_respect_dnt}
							onCheckedChange={(analytics_respect_dnt) => patchForm({ analytics_respect_dnt })}
						/>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Retensi riwayat otomatis', 'Auto-prune retention')}</span>
							<p className={ui.settingHint}>
								{t(
									'Data lebih lama dihapus otomatis setiap hari agar database tetap ringan.',
									'Older records prune daily to keep your database lightweight.'
								)}
							</p>
						</div>
						<div className={ui.settingControl}>
							<SegmentedControl
								label={t('Retensi analytics', 'Analytics retention')}
								value={String(form.analytics_retention_days || 90)}
								onValueChange={(val) => patchForm({ analytics_retention_days: Number(val) })}
								options={[
									{ value: '30', label: t('30 Hari', '30 Days') },
									{ value: '90', label: t('90 Hari', '90 Days') },
									{ value: '180', label: t('180 Hari', '180 Days') },
								]}
							/>
						</div>
					</div>
				</div>
				<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
					<Button loading={saving} onClick={save}>
						{saved && <Check size={15} strokeWidth={1.75} aria-hidden="true" />}
						{saved
							? t('Tersimpan', 'Saved')
							: t('Simpan pengaturan switcher dan sistem', 'Save switcher and system settings')}
					</Button>
				</div>
			</section>

			<section className={ui.surfaceCard} aria-labelledby={`${id}-integrations`}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id={`${id}-integrations`} className={ui.surfaceTitle}>
							{t('Integrasi modul dan uninstall', 'Module integrations and uninstall')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t('Aktifkan integrasi otomatis untuk ekosistem WordPress Anda', 'Enable automatic integrations for your WordPress stack')}
						</p>
					</div>
				</div>
				<div className={ui.rowList}>
					{integrationRows.map((item) => (
						<div key={item.key} className={ui.settingRowCompact}>
							<div className={ui.settingCopy}>
								<span id={`${id}-${item.key}`} className={ui.settingTitle}>
									{item.title}
								</span>
								<p id={`${id}-${item.key}-hint`} className={ui.settingHint}>
									{item.hint}
								</p>
							</div>
							<Switch
								aria-labelledby={`${id}-${item.key}`}
								aria-describedby={`${id}-${item.key}-hint`}
								checked={form[item.key]}
								onCheckedChange={(val) => patchForm({ [item.key]: val })}
							/>
						</div>
					))}

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>
								{t('Akses tim penerjemah (RBAC)', 'Translator team access (RBAC)')}
							</span>
							<p className={ui.settingHint}>
								{t(
									'Beri akses khusus ke Terjemahan Massal, Tema & Plugin, Glosarium, dan Live Visual Editor tanpa membuka API Key, Lisensi, atau pengaturan situs. Peran khusus "MultiBasa Translator" tersedia otomatis di Pengguna → Tambah Baru.',
									'Grant scoped access to Bulk Translate, Theme & Plugins, Glossary, and Live Visual Editor without exposing API keys, License, or site settings. The dedicated "MultiBasa Translator" role is available automatically under Users → Add New.'
								)}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
								{assignableRoles.map((role) => {
									const active = role.locked || form.translator_roles.includes(role.slug);
									return (
										<label
											key={`role-${role.slug}`}
											style={{
												display: 'inline-flex',
												alignItems: 'center',
												gap: '6px',
												padding: '6px 10px',
												borderRadius: '8px',
												border: `1px solid ${active ? 'var(--ui-accent)' : 'var(--ui-border)'}`,
												background: active ? 'var(--ui-accent-soft, #f0fdfa)' : 'var(--ui-surface)',
												fontSize: '12.5px',
												cursor: role.locked ? 'default' : 'pointer',
											}}
										>
											<input
												type="checkbox"
												checked={active}
												disabled={role.locked}
												onChange={(e) => toggleTranslatorRole(role.slug, e.target.checked)}
											/>
											<span>
												{role.name}
												{role.locked ? ` (${t('Bawaan', 'Built-in')})` : ''}
											</span>
										</label>
									);
								})}
							</div>
						</div>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-telemetry`} className={ui.settingTitle}>
								{t('Bagikan data diagnostik anonim (Opt-In)', 'Share anonymous diagnostic data (Opt-In)')}
							</span>
							<p id={`${id}-telemetry-hint`} className={ui.settingHint}>
								{t(
									'Opsional (nonaktif default). Mengirim domain, versi plugin/WP/PHP, provider AI, dan jumlah bahasa ke multibasa.com. Tanpa API key, tanpa email, tanpa konten situs. Mematikan opsi ini menghapus permanen data di server.',
									'Optional (off by default). Sends domain, plugin/WP/PHP version, AI provider, and language count to multibasa.com. Zero API keys, zero emails, zero site content. Turning this off permanently deletes the server record.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-telemetry`}
							aria-describedby={`${id}-telemetry-hint`}
							checked={form.telemetry_opt_in}
							onCheckedChange={(telemetry_opt_in) => patchForm({ telemetry_opt_in })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-uninstall`} className={ui.settingTitle}>
								{t('Hapus data saat uninstall', 'Delete data on uninstall')}
							</span>
							<p id={`${id}-uninstall-hint`} className={ui.settingHint}>
								{t(
									'Hapus permanen seluruh tabel database dan pengaturan saat plugin dihapus.',
									'Permanently delete all database tables and settings when uninstalling the plugin.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-uninstall`}
							aria-describedby={`${id}-uninstall-hint`}
							checked={form.delete_data_on_uninstall}
							onCheckedChange={(delete_data_on_uninstall) => patchForm({ delete_data_on_uninstall })}
						/>
					</div>
				</div>
				<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
					<Button loading={saving} onClick={save}>
						{saved && <Check size={15} strokeWidth={1.75} aria-hidden="true" />}
						{saved
							? t('Tersimpan', 'Saved')
							: t('Simpan pengaturan switcher dan sistem', 'Save switcher and system settings')}
					</Button>
				</div>
			</section>

			<section className={ui.surfaceCard} aria-labelledby={`${id}-maintenance`}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id={`${id}-maintenance`} className={ui.surfaceTitle}>
							{t('Pemeliharaan cache dan cadangan', 'Cache maintenance and backup')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t('API key tidak pernah disertakan dalam berkas ekspor JSON', 'API keys are never included in exported JSON files')}
						</p>
					</div>
				</div>
				<div className={ui.rowList}>
					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Bersihkan cache terjemahan', 'Clear translation cache')}</span>
							<p className={ui.settingHint}>
								{t('Menghapus hasil terjemahan AI tersimpan agar dapat diterjemahkan ulang dari awal.', 'Deletes stored AI translations so content can be freshly re-translated.')}
							</p>
						</div>
						<div className={ui.settingControl}>
							<Switch
								label={t('Ikut hapus entri edit manual (tidak disarankan)', 'Also delete manual edits (not recommended)')}
								checked={includeManual}
								onCheckedChange={setIncludeManual}
							/>
							<ConfirmMorph
								label={t('Bersihkan cache terjemahan', 'Clear translation cache')}
								icon={<Trash2 size={15} strokeWidth={1.75} aria-hidden="true" />}
								prompt={
									includeManual
										? t('Hapus semua cache termasuk edit manual?', 'Clear all cache including manual edits?')
										: t('Hapus seluruh cache terjemahan AI?', 'Clear all AI translation cache?')
								}
								confirmLabel={t('Bersihkan', 'Clear')}
								cancelLabel={t('Batal', 'Cancel')}
								pendingLabel={t('Membersihkan', 'Clearing')}
								doneLabel={t('Dibersihkan', 'Cleared')}
								onConfirm={runPurgeCache}
							/>
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Ekspor dan impor JSON', 'JSON export and import')}</span>
							<p className={ui.settingHint}>
								{t('Gandakan konfigurasi bahasa dan tampilan ke situs WordPress lain.', 'Clone language and switcher settings to another WordPress site.')}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<Button variant="secondary" size="sm" onClick={exportSettingsJson}>
								<Download size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Unduh pengaturan (.json)', 'Download settings (.json)')}
							</Button>
							<div className={ui.fieldFull}>
								<Textarea
									label={t('Impor JSON pengaturan', 'Import settings JSON')}
									rows={3}
									placeholder={t('Tempel JSON pengaturan di sini...', 'Paste settings JSON here...')}
									value={importJson}
									onChange={(e) => setImportJson(e.target.value)}
								/>
							</div>
							<Button
								variant="secondary"
								size="sm"
								loading={importing}
								disabled={!importJson.trim()}
								onClick={runImportSettings}
							>
								<Upload size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Terapkan JSON pengaturan', 'Apply settings JSON')}
							</Button>
						</div>
					</div>
				</div>
			</section>
		</div>
	);
}
