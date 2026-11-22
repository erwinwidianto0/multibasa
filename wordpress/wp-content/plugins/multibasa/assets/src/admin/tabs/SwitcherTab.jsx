import { useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';

export default function SwitcherTab({ settings, catalog, flagsUrl, uiLang = 'id', wpAdminLocale = 'en_US', onUpdated, onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [form, setForm] = useState({
		admin_language: settings.admin_language || 'auto',
		switcher_style: settings.switcher_style || 'dropdown',
		switcher_show_flags: Boolean(settings.switcher_show_flags),
		switcher_show_native: Boolean(settings.switcher_show_native),
		switcher_floating: Boolean(settings.switcher_floating),
		switcher_floating_pos: settings.switcher_floating_pos || 'bottom-end',
		auto_detect_banner: Boolean(settings.auto_detect_banner),
		enable_woocommerce: Boolean(settings.enable_woocommerce),
		enable_elementor: Boolean(settings.enable_elementor),
		enable_seo: Boolean(settings.enable_seo),
		enable_gettext: Boolean(settings.enable_gettext),
		delete_data_on_uninstall: Boolean(settings.delete_data_on_uninstall),
	});
	const [saving, setSaving] = useState(false);

	// Cache purge & JSON export/import state
	const [includeManual, setIncludeManual] = useState(false);
	const [purging, setPurging] = useState(false);
	const [importJson, setImportJson] = useState('');
	const [importing, setImporting] = useState(false);

	const previewLocales = [settings.source_locale || 'id_ID', ...(settings.target_locales || ['en_US'])].slice(0, 4);
	const wpLocaleIsId = String(wpAdminLocale || '').toLowerCase().startsWith('id') || String(wpAdminLocale || '').toLowerCase().startsWith('ms');
	const detectedWpLabel = wpLocaleIsId ? `Bahasa Indonesia (${wpAdminLocale})` : `English (${wpAdminLocale})`;

	const save = () => {
		setSaving(true);
		api.saveSettings(form)
			.then((res) => {
				onUpdated(res.settings);
				onNotify(t('Pengaturan switcher & sistem tersimpan.', 'Switcher & system settings saved.'));
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan pengaturan.', 'Failed to save settings.'), 'err'))
			.finally(() => setSaving(false));
	};

	const exportSettingsJson = () => {
		const safeExport = { ...settings, ...form };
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

	const runPurgeCache = () => {
		setPurging(true);
		api.purgeCache(includeManual)
			.then((res) => {
				onNotify(
					t(
						`Cache terjemahan dibersihkan (${res.deleted || 0} entri dihapus).`,
						`Translation cache cleared (${res.deleted || 0} entries deleted).`
					)
				);
			})
			.catch((e) => onNotify(e.message || t('Gagal membersihkan cache.', 'Failed to clear cache.'), 'err'))
			.finally(() => setPurging(false));
	};

	return (
		<>
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Pengaturan Language Switcher & Sistem', 'Language Switcher & System Settings')}</h2>
						<p className="mlbs-card-desc">
							{t('Ringan (< 5 KB vanilla JS/CSS tanpa jQuery) dengan bendera SVG lokal. Juga tersedia lewat shortcode', 'Lightweight (< 5 KB vanilla JS/CSS, zero jQuery) with local SVG flags. Also available via shortcode')}{' '}
							<code className="mlbs-mono">[mlbs_switcher]</code>.
						</p>
					</div>
				</div>

				{/* Live Craftsman Preview Box */}
				<div
					style={{
						background: 'var(--ui-canvas)',
						border: '1px solid var(--ui-border)',
						borderRadius: '10px',
						padding: '16px 18px',
						marginBottom: '16px',
						display: 'flex',
						flexDirection: 'column',
						gap: '10px',
					}}
				>
					<div style={{ fontSize: '11.5px', fontWeight: 600, textTransform: 'uppercase', letterSpacing: '0.04em', color: 'var(--ui-ink-muted)' }}>
						{t('Pratinjau Langsung', 'Live Preview')}
					</div>
					<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', alignItems: 'center' }}>
						{form.switcher_style === 'dropdown' ? (
							<div
								style={{
									display: 'inline-flex',
									alignItems: 'center',
									gap: '8px',
									background: '#ffffff',
									border: '1px solid var(--ui-border-strong)',
									borderRadius: '999px',
									padding: '7px 14px',
									fontSize: '13px',
									fontWeight: 500,
								}}
							>
								{form.switcher_show_flags && (
									<img
										className="mlbs-flag-sm"
										src={`${flagsUrl}${catalog?.[previewLocales[0]]?.flag || 'id'}.svg`}
										alt=""
										aria-hidden="true"
									/>
								)}
								<span>
									{form.switcher_show_native
										? catalog?.[previewLocales[0]]?.native || previewLocales[0]
										: (catalog?.[previewLocales[0]]?.code || 'ID').toUpperCase()}
								</span>
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" aria-hidden="true">
									<path d="m6 9 6 6 6-6" />
								</svg>
							</div>
						) : (
							previewLocales.map((loc, idx) => {
								const meta = catalog?.[loc] || { flag: 'id', native: loc, code: loc.slice(0, 2) };
								return (
									<span
										key={loc}
										style={{
											display: 'inline-flex',
											alignItems: 'center',
											gap: '6px',
											background: idx === 0 ? 'var(--ui-accent-soft)' : '#ffffff',
											border: `1px solid ${idx === 0 ? 'var(--ui-accent)' : 'var(--ui-border-strong)'}`,
											color: idx === 0 ? 'var(--ui-accent)' : 'var(--ui-ink)',
											borderRadius: '8px',
											padding: '6px 10px',
											fontSize: '12.5px',
											fontWeight: idx === 0 ? 600 : 500,
										}}
									>
										{(form.switcher_show_flags || form.switcher_style === 'flags') && (
											<img className="mlbs-flag-sm" src={`${flagsUrl}${meta.flag}.svg`} alt="" aria-hidden="true" />
										)}
										{form.switcher_style !== 'flags' && (
											<span>{form.switcher_show_native ? meta.native : meta.code.toUpperCase()}</span>
										)}
									</span>
								);
							})
						)}
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Bahasa Plugin', 'Plugin Language')}</div>
						<div className="mlbs-row-help">
							{t(
								'Atur bahasa antarmuka dashboard dan menu admin MultiBasa. Default mengikuti bahasa WordPress Anda saat ini:',
								'Choose the MultiBasa admin dashboard and menu language. Defaults to your WordPress site/profile language:'
							)}{' '}
							<code className="mlbs-mono">{detectedWpLabel}</code>
						</div>
					</div>
					<select
						className="mlbs-select"
						value={form.admin_language}
						onChange={(e) => setForm({ ...form, admin_language: e.target.value })}
					>
						<option value="auto">
							{t(`Ikuti Bahasa WordPress (${wpAdminLocale}) — Default`, `Follow WordPress Language (${wpAdminLocale}) — Default`)}
						</option>
						<option value="id_ID">Bahasa Indonesia (id_ID)</option>
						<option value="en_US">English (en_US)</option>
					</select>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Gaya Tampilan Default', 'Default Switcher Style')}</div>
						<div className="mlbs-row-help">{t('Diterapkan pada shortcode dan widget pemilih bahasa.', 'Applied to language switcher shortcodes and widgets.')}</div>
					</div>
					<select
						className="mlbs-select"
						value={form.switcher_style}
						onChange={(e) => setForm({ ...form, switcher_style: e.target.value })}
					>
						<option value="dropdown">{t('Dropdown Pill (Ringkas)', 'Dropdown Pill (Compact)')}</option>
						<option value="inline">{t('Inline Horizontal', 'Inline Horizontal')}</option>
						<option value="flags">{t('Ikon Bendera Saja', 'Flags Only')}</option>
					</select>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Elemen Label', 'Label Elements')}</div>
						<div className="mlbs-row-help">{t('Atur bendera SVG lokal dan nama bahasa dinamis.', 'Configure local SVG flags and dynamic language names.')}</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
						<label>
							<input
								type="checkbox"
								checked={form.switcher_show_flags}
								onChange={(e) => setForm({ ...form, switcher_show_flags: e.target.checked })}
							/>{' '}
							{t('Tampilkan bendera SVG lokal (tanpa CDN eksternal)', 'Show local SVG flags (zero external CDN)')}
						</label>
						<label>
							<input
								type="checkbox"
								checked={form.switcher_show_native}
								onChange={(e) => setForm({ ...form, switcher_show_native: e.target.checked })}
							/>{' '}
							{t('Tampilkan nama bahasa dinamis (menyesuaikan bahasa aktif)', 'Show dynamic language names (adapts to active language)')}
						</label>
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Tombol Mengambang (Floating Pill)', 'Floating Switcher Pill')}</div>
						<div className="mlbs-row-help">{t('Tampilkan pemilih bahasa otomatis di pojok layar tanpa ubah tema.', 'Show an automatic corner switcher without editing your theme.')}</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
						<label>
							<input
								type="checkbox"
								checked={form.switcher_floating}
								onChange={(e) => setForm({ ...form, switcher_floating: e.target.checked })}
							/>{' '}
							{t('Aktifkan Floating Switcher di seluruh halaman depan', 'Enable Floating Switcher across frontend pages')}
						</label>
						{form.switcher_floating && (
							<select
								className="mlbs-select"
								style={{ maxWidth: '240px' }}
								value={form.switcher_floating_pos}
								onChange={(e) => setForm({ ...form, switcher_floating_pos: e.target.value })}
							>
								<option value="bottom-end">{t('Pojok Kanan Bawah (RTL-aware)', 'Bottom End (RTL-aware)')}</option>
								<option value="bottom-start">{t('Pojok Kiri Bawah (RTL-aware)', 'Bottom Start (RTL-aware)')}</option>
							</select>
						)}
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Saran Bahasa Browser (Ramah SEO)', 'Browser Language Banner (SEO-Safe)')}</div>
						<div className="mlbs-row-help">
							{t(
								'Tampilkan bar saran ringan bila bahasa browser pengunjung cocok dengan bahasa target (tanpa redirect paksa sehingga aman bagi Googlebot). Juga tersedia di menu klasik lewat',
								'Display a non-intrusive suggestion bar when visitor browser language matches a target language (no forced redirects, Googlebot-safe). Also available in classic menus via'
							)}{' '}
							<code className="mlbs-mono">Appearance &rarr; Menus</code>.
						</div>
					</div>
					<label>
						<input
							type="checkbox"
							checked={form.auto_detect_banner}
							onChange={(e) => setForm({ ...form, auto_detect_banner: e.target.checked })}
						/>{' '}
						{t('Aktifkan saran bahasa browser non-intrusif', 'Enable non-intrusive browser language suggestion')}
					</label>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Integrasi Modul', 'Module Integrations')}</div>
						<div className="mlbs-row-help">{t('Aktifkan integrasi otomatis untuk ekosistem WordPress Anda.', 'Enable automatic integrations for your WordPress ecosystem.')}</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '7px' }}>
						<label>
							<input
								type="checkbox"
								checked={form.enable_woocommerce}
								onChange={(e) => setForm({ ...form, enable_woocommerce: e.target.checked })}
							/>{' '}
							{t('WooCommerce (Produk, variasi & atribut — kompatibel HPOS)', 'WooCommerce (Products, variations & attributes — HPOS compatible)')}
						</label>
						<label>
							<input
								type="checkbox"
								checked={form.enable_elementor}
								onChange={(e) => setForm({ ...form, enable_elementor: e.target.checked })}
							/>{' '}
							{t('Elementor v3 & v4 Atomic (Non-destruktif, style 100% utuh)', 'Elementor v3 & v4 Atomic (Non-destructive, 100% intact styles)')}
						</label>
						<label>
							<input
								type="checkbox"
								checked={form.enable_seo}
								onChange={(e) => setForm({ ...form, enable_seo: e.target.checked })}
							/>{' '}
							{t('SEO Metadata (Yoast, RankMath, AIOSEO, hreflang & XML Sitemap)', 'SEO Metadata (Yoast, RankMath, AIOSEO, hreflang & XML Sitemaps)')}
						</label>
						<label>
							<input
								type="checkbox"
								checked={form.enable_gettext}
								onChange={(e) => setForm({ ...form, enable_gettext: e.target.checked })}
							/>{' '}
							{t('Override Sistem, Tema & Plugin (.mo + WP 6.5+ .l10n.php)', 'Core, Theme & Plugin Overrides (.mo + WP 6.5+ .l10n.php)')}
						</label>
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Pembersihan Saat Uninstall', 'Uninstall Cleanup')}</div>
						<div className="mlbs-row-help">{t('Secara default data terjemahan tetap aman jika plugin dihapus sementara.', 'By default, translation data stays safe if you temporarily remove the plugin.')}</div>
					</div>
					<label>
						<input
							type="checkbox"
							checked={form.delete_data_on_uninstall}
							onChange={(e) => setForm({ ...form, delete_data_on_uninstall: e.target.checked })}
						/>{' '}
						{t('Hapus permanen seluruh tabel database & pengaturan saat plugin di-uninstall', 'Permanently delete all database tables & settings on uninstall')}
					</label>
				</div>

				<div className="mlbs-actions">
					<button type="button" className="mlbs-btn mlbs-btn-primary" disabled={saving} onClick={save}>
						{saving
							? t('Menyimpan...', 'Saving...')
							: t('Simpan Pengaturan Switcher & Sistem', 'Save Switcher & System Settings')}
					</button>
				</div>
			</div>

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Pemeliharaan Cache & Cadangan Pengaturan', 'Cache Maintenance & Settings Backup')}</h2>
						<p className="mlbs-card-desc">
							{t('Ekspor/impor konfigurasi JSON lintas situs (API key tidak ikut diekspor demi keamanan).', 'Export/import JSON settings across sites (API keys are never exported for security).')}
						</p>
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Bersihkan Cache Terjemahan', 'Clear Translation Cache')}</div>
						<div className="mlbs-row-help">{t('Menghapus hasil terjemahan AI tersimpan agar dapat diterjemahkan ulang dari awal.', 'Deletes stored AI translations so content can be freshly re-translated.')}</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
						<label>
							<input
								type="checkbox"
								checked={includeManual}
								onChange={(e) => setIncludeManual(e.target.checked)}
							/>{' '}
							{t('Ikut hapus entri yang sudah diedit manual (tidak disarankan)', 'Also delete manually edited entries (not recommended)')}
						</label>
						<div>
							<button type="button" className="mlbs-btn mlbs-btn-danger" disabled={purging} onClick={runPurgeCache}>
								{purging ? t('Membersihkan...', 'Clearing...') : t('Bersihkan Cache Terjemahan', 'Clear Translation Cache')}
							</button>
						</div>
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Ekspor & Impor JSON', 'JSON Export & Import')}</div>
						<div className="mlbs-row-help">{t('Gandakan konfigurasi bahasa dan tampilan ke situs WordPress lain.', 'Clone language and switcher settings to another WordPress site.')}</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
						<div>
							<button type="button" className="mlbs-btn" onClick={exportSettingsJson}>
								{t('Unduh Pengaturan (.json)', 'Download Settings (.json)')}
							</button>
						</div>
						<textarea
							className="mlbs-textarea mlbs-mono"
							rows={3}
							placeholder={t('Tempel JSON pengaturan di sini untuk mengimpor...', 'Paste settings JSON here to import...')}
							value={importJson}
							onChange={(e) => setImportJson(e.target.value)}
						/>
						<div>
							<button
								type="button"
								className="mlbs-btn mlbs-btn-sm"
								disabled={importing || !importJson.trim()}
								onClick={runImportSettings}
							>
								{importing ? t('Mengimpor...', 'Importing...') : t('Terapkan JSON Pengaturan', 'Apply Settings JSON')}
							</button>
						</div>
					</div>
				</div>
			</div>
		</>
	);
}
