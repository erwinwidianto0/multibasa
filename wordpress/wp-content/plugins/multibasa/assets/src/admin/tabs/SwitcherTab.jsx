import { useId, useState } from '@wordpress/element';
import { Check, Copy, Download, Trash2, Upload } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import {
	getExtensionDefaults,
	getExtensionExportExcludeKeys,
	getExtensionSavePayload,
	renderExtensionSlots,
	useAdminExtensions,
} from '../utils/extensions';
import SwitcherPreview from '../components/SwitcherPreview';
import SwitcherStylePicker from '../components/SwitcherStylePicker';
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
	const extensions = useAdminExtensions();
	const [form, setForm] = useState({
		admin_language: settings.admin_language || 'auto',
		switcher_style: settings.switcher_style || 'dropdown',
		switcher_theme: settings.switcher_theme || 'clean_light',
		switcher_show_flags: Boolean(settings.switcher_show_flags),
		switcher_show_native: Boolean(settings.switcher_show_native),
		switcher_floating: Boolean(settings.switcher_floating),
		switcher_floating_pos: settings.switcher_floating_pos || 'bottom-end',
		auto_detect_banner: Boolean(settings.auto_detect_banner),
		translator_roles: Array.isArray(settings.translator_roles) ? settings.translator_roles : [],
		telemetry_opt_in: Boolean(settings.telemetry_opt_in),
		delete_data_on_uninstall: Boolean(settings.delete_data_on_uninstall),
		enable_woocommerce: settings.enable_woocommerce !== false,
		enable_elementor: settings.enable_elementor !== false,
		enable_gettext: settings.enable_gettext !== false,
		...getExtensionDefaults(extensions, 'generalSettings', settings),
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
		const payload = {
			...form,
			...getExtensionSavePayload(extensions, 'generalSettings', form),
		};
		api.saveSettings(payload)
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
		getExtensionExportExcludeKeys(extensions).forEach((key) => {
			delete safeExport[key];
		});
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

	const floatingPosOptions = [
		{ value: 'bottom-end', label: t('Pojok kanan bawah', 'Bottom end') },
		{ value: 'bottom-start', label: t('Pojok kiri bawah', 'Bottom start') },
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

					<SwitcherStylePicker
						locales={previewLocales}
						catalog={catalog}
						flagsUrl={flagsUrl}
						style={form.switcher_style}
						theme={form.switcher_theme}
						showFlags={form.switcher_show_flags}
						showNative={form.switcher_show_native}
						uiLang={uiLang}
						onChangeStyle={(switcher_style) => patchForm({ switcher_style })}
						onChangeTheme={(switcher_theme) => patchForm({ switcher_theme })}
						asSettingsRows
					/>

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

			<section className={ui.surfaceCard} aria-labelledby={`${id}-integrations`}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id={`${id}-integrations`} className={ui.surfaceTitle}>
							{t('Integrasi ekosistem WordPress', 'WordPress ecosystem integrations')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t('Aktifkan integrasi bawaan MultiBasa untuk WooCommerce, Elementor, dan katalog tema/plugin', 'Enable built-in MultiBasa integrations for WooCommerce, Elementor, and theme/plugin catalogs')}
						</p>
					</div>
				</div>
				<div className={ui.rowList}>
					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-woo`} className={ui.settingTitle}>
								{t('WooCommerce (HPOS)', 'WooCommerce (HPOS)')}
							</span>
							<p id={`${id}-woo-hint`} className={ui.settingHint}>
								{t('Produk, variasi, atribut, kategori, keranjang, checkout, endpoint akun, dan email pesanan.', 'Products, variations, attributes, categories, cart, checkout, account endpoints, and order emails.')}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-woo`}
							aria-describedby={`${id}-woo-hint`}
							checked={form.enable_woocommerce !== false}
							onCheckedChange={(enable_woocommerce) => patchForm({ enable_woocommerce })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-el`} className={ui.settingTitle}>
								{t('Elementor v3 dan v4 Atomic', 'Elementor v3 and v4 Atomic')}
							</span>
							<p id={`${id}-el-hint`} className={ui.settingHint}>
								{t('Overlay teks non-destruktif menjaga tata letak dan style 100% utuh plus widget Language Switcher.', 'Non-destructive text overlay keeps layouts and styles 100% intact plus the Elementor Language Switcher widget.')}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-el`}
							aria-describedby={`${id}-el-hint`}
							checked={form.enable_elementor !== false}
							onCheckedChange={(enable_elementor) => patchForm({ enable_elementor })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-gettext`} className={ui.settingTitle}>
								{t('Override sistem, tema, dan plugin (.po/.mo)', 'Core, theme, and plugin overrides (.po/.mo)')}
							</span>
							<p id={`${id}-gettext-hint`} className={ui.settingHint}>
								{t('Kompilasi berkas .po/.mo/.json tervalidasi dan paket bahasa resmi WordPress.org.', 'Compiles sanitized .po/.mo/.json catalogs and official WordPress.org language packs.')}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-gettext`}
							aria-describedby={`${id}-gettext-hint`}
							checked={form.enable_gettext !== false}
							onCheckedChange={(enable_gettext) => patchForm({ enable_gettext })}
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

			{renderExtensionSlots(extensions, 'generalSettings', {
				form,
				patchForm,
				saving,
				saved,
				onSave: save,
				uiLang,
				settings,
				onNotify,
			})}

			<section className={ui.surfaceCard} aria-labelledby={`${id}-system`}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id={`${id}-system`} className={ui.surfaceTitle}>
							{t('Akses tim, privasi, dan uninstall', 'Team access, privacy, and uninstall')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t('Kelola peran tim penerjemah, telemetri opt-in, dan pembersihan data', 'Manage translator roles, opt-in diagnostics, and uninstall cleanup')}
						</p>
					</div>
				</div>
				<div className={ui.rowList}>
					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>
								{t('Akses tim penerjemah (RBAC)', 'Translator team access (RBAC)')}
							</span>
							<p className={ui.settingHint}>
								{t(
									'Beri akses khusus ke Terjemahan Konten, Glosarium, dan Live Visual Editor tanpa membuka API Key atau pengaturan situs. Peran khusus "MultiBasa Translator" tersedia otomatis di Pengguna → Tambah Baru.',
									'Grant scoped access to Content Translations, Glossary, and Live Visual Editor without exposing API keys or site settings. The dedicated "MultiBasa Translator" role is available automatically under Users → Add New.'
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
