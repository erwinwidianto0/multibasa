import { useId, useState } from '@wordpress/element';
import { Check, Download, Trash2, Upload } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import SwitcherPreview from '../components/SwitcherPreview';
import { Button } from '../components/arc/button/button';
import { ConfirmMorph } from '../components/arc/confirm-morph/confirm-morph';
import SegmentedControl from '../components/arc/segmented-control/segmented-control';
import { Switch } from '../components/arc/switch/switch';
import { Textarea } from '../components/arc/textarea/textarea';
import ui from '../styles/ArcPage.module.css';

export default function SwitcherTab({ settings, catalog, flagsUrl, uiLang = 'id', wpAdminLocale = 'en_US', onUpdated, onNotify }) {
	const id = useId();
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [form, setForm] = useState({
		admin_language: settings.admin_language || 'auto',
		switcher_style: settings.switcher_style || 'dropdown',
		switcher_theme: settings.switcher_theme || 'clean_light',
		switcher_show_flags: Boolean(settings.switcher_show_flags),
		switcher_show_native: Boolean(settings.switcher_show_native),
		switcher_floating: Boolean(settings.switcher_floating),
		switcher_floating_pos: settings.switcher_floating_pos || 'bottom-end',
		auto_detect_banner: Boolean(settings.auto_detect_banner),
		enable_woocommerce: Boolean(settings.enable_woocommerce),
		enable_elementor: Boolean(settings.enable_elementor),
		enable_seo: Boolean(settings.enable_seo),
		enable_gettext: Boolean(settings.enable_gettext),
		telemetry_opt_in: Boolean(settings.telemetry_opt_in),
		delete_data_on_uninstall: Boolean(settings.delete_data_on_uninstall),
	});
	const [saving, setSaving] = useState(false);
	const [saved, setSaved] = useState(false);

	const [includeManual, setIncludeManual] = useState(false);
	const [importJson, setImportJson] = useState('');
	const [importing, setImporting] = useState(false);

	const patchForm = (patch) => {
		setSaved(false);
		setForm((prev) => ({ ...prev, ...patch }));
	};

	const previewLocales = Array.from(new Set([settings.source_locale || 'id_ID', ...(settings.target_locales || ['en_US'])]));
	const wpLocaleIsId = String(wpAdminLocale || '').toLowerCase().startsWith('id') || String(wpAdminLocale || '').toLowerCase().startsWith('ms');
	const detectedWpLabel = wpLocaleIsId ? `Bahasa Indonesia (${wpAdminLocale})` : `English (${wpAdminLocale})`;

	const save = () => {
		setSaving(true);
		api.saveSettings(form)
			.then((res) => {
				onUpdated(res.settings);
				setSaved(true);
				onNotify(t('Pengaturan switcher dan sistem tersimpan.', 'Switcher and system settings saved.'));
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan pengaturan.', 'Failed to save settings.'), 'err'))
			.finally(() => setSaving(false));
	};

	const exportSettingsJson = () => {
		const safeExport = { ...settings, ...form };
		delete safeExport.telemetry_opt_in;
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
			value: 'segmented',
			label: t('Segmented Bar', 'Segmented Bar'),
			desc: t('Bar terpadu gaya SaaS & Apple/Arc UI', 'Unified SaaS segmented pill bar'),
		},
		{
			value: 'inline',
			label: t('Tombol Inline', 'Inline Buttons'),
			desc: t('Deretan tombol terpisah sejajar', 'Clean row of individual language buttons'),
		},
		{
			value: 'compact_code',
			label: t('Kode Kompak (ID · EN)', 'Compact Code (ID · EN)'),
			desc: t('Hemat ruang hanya 2 huruf kode ISO', 'Space-saving 2-letter ISO code chips'),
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
		{ value: 'glassmorphism', label: t('Glass Frost', 'Glass Frost'), bg: '#e2e8f0', border: '#94a3b8', accent: '#0f766e' },
		{ value: 'teal_brand', label: t('Teal Studio', 'Teal Studio'), bg: '#0f766e', border: '#0d9488', accent: '#ffffff' },
		{ value: 'warm_editorial', label: t('Warm Paper', 'Warm Paper'), bg: '#faf8f5', border: '#dfd8cc', accent: '#92400e' },
		{ value: 'royal_indigo', label: t('Indigo Modern', 'Indigo Modern'), bg: '#eef2ff', border: '#c7d2fe', accent: '#4338ca' },
	];

	const renderTemplateThumb = (tplValue) => {
		const isDark = form.switcher_theme === 'midnight_dark';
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
			transform: 'scale(0.86)',
			transformOrigin: 'center',
		};
		if (tplValue === 'dropdown' || tplValue === 'dropdown_minimal') {
			const firstLoc = sample[0] || 'id_ID';
			const meta = catalog?.[firstLoc] || { flag: 'id', code: 'id', native: 'Indonesia' };
			return (
				<div style={wrapStyle}>
					<div className={cls}>
						<button type="button" className="mlbs-switcher-btn" tabIndex={-1}>
							{form.switcher_show_flags && (
								<img className="mlbs-flag" src={`${flagsUrl}${meta.flag}.svg`} alt="" width="18" height="12" />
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
							const meta = catalog?.[loc] || { flag: idx === 0 ? 'id' : 'en', code: loc.slice(0, 2), native: loc };
							const lbl =
								tplValue === 'flags'
									? ''
									: tplValue === 'compact_code'
										? String(meta.code || loc.slice(0, 2)).toUpperCase()
										: form.switcher_show_native
											? meta.native
											: String(meta.code || loc.slice(0, 2)).toUpperCase();
							return (
								<li key={loc}>
									<a href="#thumb" tabIndex={-1} className={`mlbs-switcher-link${idx === 0 ? ' is-active' : ''}`}>
										{(form.switcher_show_flags || tplValue === 'flags') && (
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
					<p className={ui.subtitle}>
						{t('Ringan (< 5 KB vanilla JS/CSS tanpa jQuery) dengan bendera SVG lokal. Shortcode:', 'Lightweight (< 5 KB vanilla JS/CSS, zero jQuery) with local SVG flags. Shortcode:')}{' '}
						<code className={ui.codeChip}>[mlbs_switcher]</code>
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
							<span className={ui.settingTitle}>{t('Pilih Template Tampilan (6 Gaya)', 'Choose Display Template (6 Styles)')}</span>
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
							<span className={ui.settingTitle}>{t('Pilih Tema Warna & Permukaan (6 Tema)', 'Choose Color & Surface Theme (6 Themes)')}</span>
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
