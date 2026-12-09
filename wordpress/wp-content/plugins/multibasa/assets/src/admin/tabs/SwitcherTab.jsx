import { useEffect, useId, useMemo, useState } from '@wordpress/element';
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
import { Badge } from '../components/arc/badge/badge';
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
	purgeSummary = null,
	wcContext = null,
	onPurgeSummaryUpdated,
	onWcContextUpdated,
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
		enable_wc_locale_pricing: settings.enable_wc_locale_pricing !== false,
		wc_locale_currencies:
			settings.wc_locale_currencies && typeof settings.wc_locale_currencies === 'object'
				? settings.wc_locale_currencies
				: {},
		wc_currency_gateways:
			settings.wc_currency_gateways && typeof settings.wc_currency_gateways === 'object'
				? settings.wc_currency_gateways
				: {},
		enable_elementor: settings.enable_elementor !== false,
		enable_gettext: settings.enable_gettext !== false,
		enable_seo: settings.enable_seo !== false,
		...getExtensionDefaults(extensions, 'generalSettings', settings),
	});
	const [localWcContext, setLocalWcContext] = useState(wcContext);
	const [saving, setSaving] = useState(false);
	const [saved, setSaved] = useState(false);

	const [localPurgeSummary, setLocalPurgeSummary] = useState(purgeSummary);
	const [selectedPurgeLocales, setSelectedPurgeLocales] = useState([]);
	const [includeManual, setIncludeManual] = useState(true);
	const [includeGettext, setIncludeGettext] = useState(true);
	const [importJson, setImportJson] = useState('');
	const [importing, setImporting] = useState(false);
	const [copiedCode, setCopiedCode] = useState('');

	useEffect(() => {
		if (purgeSummary) {
			setLocalPurgeSummary(purgeSummary);
		}
	}, [purgeSummary]);

	useEffect(() => {
		if (wcContext) {
			setLocalWcContext(wcContext);
		}
	}, [wcContext]);

	useEffect(() => {
		let active = true;
		api.getSettings()
			.then((res) => {
				if (!active) return;
				if (res?.purge_summary) {
					setLocalPurgeSummary(res.purge_summary);
					onPurgeSummaryUpdated?.(res.purge_summary);
				}
				if (res?.wc_context) {
					setLocalWcContext(res.wc_context);
					onWcContextUpdated?.(res.wc_context);
				}
			})
			.catch(() => {});
		return () => {
			active = false;
		};
	}, []);

	const availablePurgeLocales = useMemo(() => {
		if (Array.isArray(localPurgeSummary?.locales)) {
			return localPurgeSummary.locales;
		}
		const srcLoc = settings.source_locale || 'id_ID';
		const targets = Array.isArray(settings.target_locales) ? settings.target_locales : [];
		return targets
			.filter((loc) => loc && loc !== srcLoc)
			.map((loc) => {
				const meta = catalog?.[loc] || {};
				return {
					locale: loc,
					name: meta.name || loc,
					native: meta.native || loc,
					code: meta.code || String(loc).slice(0, 2).toLowerCase(),
					flag: meta.flag || 'un',
					rtl: Boolean(meta.rtl),
					is_active: true,
					db_total: 0,
					db_ai: 0,
					db_manual: 0,
					gettext_files: 0,
				};
			});
	}, [localPurgeSummary, settings.source_locale, settings.target_locales, catalog]);

	useEffect(() => {
		const validSet = new Set(availablePurgeLocales.map((item) => item.locale));
		setSelectedPurgeLocales((prev) => prev.filter((loc) => validSet.has(loc)));
	}, [availablePurgeLocales]);

	const togglePurgeLocale = (locale) => {
		setSelectedPurgeLocales((prev) =>
			prev.includes(locale) ? prev.filter((l) => l !== locale) : [...prev, locale]
		);
	};

	const selectAllPurgeLocales = () => {
		setSelectedPurgeLocales(availablePurgeLocales.map((item) => item.locale));
	};

	const clearPurgeLocales = () => {
		setSelectedPurgeLocales([]);
	};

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

	const setLocaleCurrency = (locale, currencyCode) => {
		setSaved(false);
		setForm((prev) => {
			const next = { ...(prev.wc_locale_currencies || {}) };
			const code = String(currencyCode || '').trim().toUpperCase();
			if (code) {
				next[locale] = code;
			} else {
				delete next[locale];
			}
			return { ...prev, wc_locale_currencies: next };
		});
	};

	const toggleGatewayForCurrency = (currencyCode, gatewayId, checked) => {
		setSaved(false);
		setForm((prev) => {
			const next = { ...(prev.wc_currency_gateways || {}) };
			const cur = Array.isArray(next[currencyCode]) ? next[currencyCode] : [];
			const updated = checked
				? Array.from(new Set([...cur, gatewayId]))
				: cur.filter((idVal) => idVal !== gatewayId);
			if (updated.length > 0) {
				next[currencyCode] = updated;
			} else {
				delete next[currencyCode];
			}
			return { ...prev, wc_currency_gateways: next };
		});
	};

	const activeTargetCurrencyRows = useMemo(() => {
		const srcLoc = settings.source_locale || 'id_ID';
		const targets = Array.isArray(settings.target_locales) ? settings.target_locales : [];
		return targets
			.filter((loc) => loc && loc !== srcLoc)
			.map((loc) => {
				const meta = catalog?.[loc] || {};
				const label = uiLang === 'id' ? meta.name_id || meta.name || loc : meta.name || loc;
				return {
					locale: loc,
					label,
					native: meta.native || loc,
					code: meta.code || loc,
					currency: (form.wc_locale_currencies && form.wc_locale_currencies[loc]) || '',
				};
			});
	}, [settings.source_locale, settings.target_locales, catalog, uiLang, form.wc_locale_currencies]);

	const activeForeignCurrencies = useMemo(() => {
		const seen = new Set();
		const list = [];
		activeTargetCurrencyRows.forEach((row) => {
			if (row.currency && !seen.has(row.currency)) {
				seen.add(row.currency);
				list.push(row.currency);
			}
		});
		if (localWcContext?.default_currency && list.length > 0 && !seen.has(localWcContext.default_currency)) {
			list.unshift(localWcContext.default_currency);
		}
		return list;
	}, [activeTargetCurrencyRows, localWcContext?.default_currency]);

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
				if (res.purge_summary) {
					setLocalPurgeSummary(res.purge_summary);
					onPurgeSummaryUpdated?.(res.purge_summary);
				}
				if (res.wc_context) {
					setLocalWcContext(res.wc_context);
					onWcContextUpdated?.(res.wc_context);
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
					const nextSettings = res.settings || {};
					onUpdated(nextSettings);
					setForm((prev) => ({
						...prev,
						admin_language: nextSettings.admin_language || 'auto',
						switcher_style: nextSettings.switcher_style || 'dropdown',
						switcher_theme: nextSettings.switcher_theme || 'clean_light',
						switcher_show_flags: Boolean(nextSettings.switcher_show_flags),
						switcher_show_native: Boolean(nextSettings.switcher_show_native),
						switcher_floating: Boolean(nextSettings.switcher_floating),
						switcher_floating_pos: nextSettings.switcher_floating_pos || 'bottom-end',
						auto_detect_banner: Boolean(nextSettings.auto_detect_banner),
						delete_data_on_uninstall: Boolean(nextSettings.delete_data_on_uninstall),
						enable_woocommerce: nextSettings.enable_woocommerce !== false,
						enable_wc_locale_pricing: nextSettings.enable_wc_locale_pricing !== false,
						wc_locale_currencies:
							nextSettings.wc_locale_currencies && typeof nextSettings.wc_locale_currencies === 'object'
								? nextSettings.wc_locale_currencies
								: {},
						wc_currency_gateways:
							nextSettings.wc_currency_gateways && typeof nextSettings.wc_currency_gateways === 'object'
								? nextSettings.wc_currency_gateways
								: {},
						enable_elementor: nextSettings.enable_elementor !== false,
						enable_gettext: nextSettings.enable_gettext !== false,
						enable_seo: nextSettings.enable_seo !== false,
					}));
					if (res.purge_summary) {
						setLocalPurgeSummary(res.purge_summary);
						onPurgeSummaryUpdated?.(res.purge_summary);
					}
					if (res.wc_context) {
						setLocalWcContext(res.wc_context);
						onWcContextUpdated?.(res.wc_context);
					}
					setImportJson('');
					onNotify(t('Pengaturan berhasil diimpor.', 'Settings imported successfully.'));
				})
				.catch((e) => onNotify(e.message || t('Gagal mengimpor pengaturan.', 'Failed to import settings.'), 'err'))
				.finally(() => setImporting(false));
		} catch {
			onNotify(t('Format JSON tidak valid. Periksa kembali teks yang ditempel.', 'Invalid JSON format. Please check the pasted text.'), 'err');
		}
	};

	const selectedPurgeItems = useMemo(
		() => availablePurgeLocales.filter((item) => selectedPurgeLocales.includes(item.locale)),
		[availablePurgeLocales, selectedPurgeLocales]
	);

	const selectedPurgeCounts = useMemo(() => {
		return selectedPurgeItems.reduce(
			(acc, item) => {
				acc.db += includeManual ? Number(item.db_total || 0) : Number(item.db_ai || 0);
				acc.gettext += includeGettext ? Number(item.gettext_files || 0) : 0;
				return acc;
			},
			{ db: 0, gettext: 0 }
		);
	}, [selectedPurgeItems, includeManual, includeGettext]);

	const selectedPurgeLabel = useMemo(() => {
		if (selectedPurgeItems.length === 0) return '';
		if (selectedPurgeItems.length <= 2) {
			return selectedPurgeItems.map((it) => `${it.name} (${it.locale})`).join(', ');
		}
		return `${selectedPurgeItems
			.slice(0, 2)
			.map((it) => it.name)
			.join(', ')} +${selectedPurgeItems.length - 2}`;
	}, [selectedPurgeItems]);

	const runPurgeCache = () => {
		if (selectedPurgeLocales.length === 0) {
			onNotify(
				t('Pilih minimal satu bahasa yang ingin dihapus terjemahannya.', 'Select at least one language to delete translations.'),
				'err'
			);
			return Promise.reject(new Error('no_locale_selected'));
		}
		const targetLabel = selectedPurgeLabel;
		return api
			.purgeCache({
				locales: selectedPurgeLocales,
				include_manual: includeManual,
				include_gettext: includeGettext,
			})
			.then((res) => {
				if (res?.purge_summary) {
					setLocalPurgeSummary(res.purge_summary);
					onPurgeSummaryUpdated?.(res.purge_summary);
				}
				window.dispatchEvent(new CustomEvent('mlbs:jobs-updated'));
				const dbCount = Number(res?.deleted_db ?? res?.deleted ?? 0);
				const gtCount = Number(res?.deleted_gettext ?? 0);
				onNotify(
					t(
						`Terjemahan ${targetLabel} dihapus (${dbCount} entri konten/meta & ${gtCount} berkas tema/plugin).`,
						`Deleted translations for ${targetLabel} (${dbCount} content/meta entries & ${gtCount} theme/plugin files).`
					)
				);
			})
			.catch((e) => {
				onNotify(e?.message || t('Gagal menghapus data terjemahan.', 'Failed to delete translation data.'), 'err');
				throw e;
			});
	};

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

					{form.enable_woocommerce !== false && (
						<div className={ui.settingRowCompact}>
							<div className={ui.settingCopy}>
								<span id={`${id}-woo-pricing`} className={ui.settingTitle}>
									{t('Harga & mata uang WooCommerce per bahasa', 'Per-language WooCommerce pricing & currencies')}
								</span>
								<p id={`${id}-woo-pricing-hint`} className={ui.settingHint}>
									{t(
										'Tambahkan isian harga manual per bahasa di editor produk WooCommerce (Simple & Variasi), sesuaikan mata uang Cart & Checkout, serta atur gateway per mata uang.',
										'Adds manual per-language price fields in the WooCommerce product editor (Simple & Variations), syncs Cart & Checkout currency, and filters gateways by currency.'
									)}
								</p>
							</div>
							<Switch
								aria-labelledby={`${id}-woo-pricing`}
								aria-describedby={`${id}-woo-pricing-hint`}
								checked={form.enable_wc_locale_pricing !== false}
								onCheckedChange={(enable_wc_locale_pricing) => patchForm({ enable_wc_locale_pricing })}
							/>
						</div>
					)}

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
							<span id={`${id}-seo`} className={ui.settingTitle}>
								{t('SEO Multibahasa & XML Sitemap (Yoast, Rank Math, AIOSEO, SEOPress)', 'Multilingual SEO & XML Sitemaps (Yoast, Rank Math, AIOSEO, SEOPress)')}
							</span>
							<p id={`${id}-seo-hint`} className={ui.settingHint}>
								{t(
									'Terjemahkan SEO Title, Meta Deskripsi, Focus Keyword, tag OpenGraph/Twitter, URL kanonis, serta daftarkan sitemap XML per bahasa di wp-sitemap.xml.',
									'Translate SEO titles, meta descriptions, focus keywords, OpenGraph/Twitter tags, canonical URLs, and register per-language XML sitemaps in wp-sitemap.xml.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-seo`}
							aria-describedby={`${id}-seo-hint`}
							checked={form.enable_seo !== false}
							onCheckedChange={(enable_seo) => patchForm({ enable_seo })}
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

			{form.enable_woocommerce !== false && form.enable_wc_locale_pricing !== false && (
				<section className={ui.surfaceCard} aria-labelledby={`${id}-wc-currencies`}>
					<div className={ui.surfaceHead}>
						<div className={ui.surfaceTitleGroup}>
							<h3 id={`${id}-wc-currencies`} className={ui.surfaceTitle}>
								{t('Mata uang & gateway WooCommerce per bahasa', 'Per-language WooCommerce currencies & gateways')}
							</h3>
							<p className={ui.surfaceMeta}>
								{t(
									'Petakan mata uang untuk tiap bahasa aktif agar kolom harga manual muncul di editor produk WooCommerce. Produk tanpa harga manual tetap memakai mata uang & harga dasar toko tanpa konversi kurs otomatis.',
									'Assign a WooCommerce currency per active language to enable manual product price fields. Unpriced products safely keep your base store price and currency with zero external rate lookups.'
								)}
							</p>
						</div>
					</div>
					{!localWcContext?.woocommerce_active ? (
						<div className={ui.rowList}>
							<div className={ui.settingRowCompact}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>
										{t('WooCommerce belum aktif di situs ini', 'WooCommerce is not active on this site')}
									</span>
									<p className={ui.settingHint}>
										{t(
											'Aktifkan plugin WooCommerce untuk memilih mata uang per bahasa (IDR, USD, JPY, dll) serta menyaring metode pembayaran berdasarkan mata uang checkout.',
											'Activate WooCommerce to assign currencies per language (IDR, USD, JPY, etc.) and filter checkout payment gateways by currency.'
										)}
									</p>
								</div>
							</div>
						</div>
					) : (
						<div className={ui.rowList}>
							<div className={ui.settingRowCompact}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>
										{t('Bahasa utama (mata uang dasar toko)', 'Primary language (base store currency)')}
									</span>
									<p className={ui.settingHint}>
										{(() => {
											const src = settings.source_locale || 'id_ID';
											const meta = catalog?.[src] || {};
											return `${uiLang === 'id' ? meta.name_id || meta.name || src : meta.name || src} (${src})`;
										})()}
									</p>
								</div>
								<Badge tone="neutral" size="md">
									{localWcContext.default_currency} · {localWcContext.default_currency_symbol}
								</Badge>
							</div>

							{activeTargetCurrencyRows.length === 0 ? (
								<div className={ui.settingRowCompact}>
									<p className={ui.settingHint}>
										{t(
											'Tambahkan minimal 1 bahasa target di tab Bahasa & Wilayah terlebih dahulu untuk memetakan mata uangnya.',
											'Enable at least one target language in Languages & Regions first to assign a currency to it.'
										)}
									</p>
								</div>
							) : (
								activeTargetCurrencyRows.map((row) => (
									<div key={`wc-cur-${row.locale}`} className={ui.settingRow}>
										<div className={ui.settingCopy}>
											<label htmlFor={`${id}-cur-${row.locale}`} className={ui.settingTitle}>
												{row.label} ({row.native})
											</label>
											<p className={ui.settingHint}>
												{t(
													'Jika produk dibiarkan kosong pada bahasa ini, tampilan & checkout aman memakai harga dasar toko.',
													'If left blank on a product for this language, catalog display and checkout safely use the base store price.'
												)}
											</p>
										</div>
										<div className={ui.settingControl}>
											<select
												id={`${id}-cur-${row.locale}`}
												className={ui.select}
												value={row.currency}
												onChange={(e) => setLocaleCurrency(row.locale, e.target.value)}
											>
												<option value="">
													{t('— Ikuti mata uang & harga dasar toko —', '— Use base store currency & price —')}
												</option>
												{(localWcContext.currencies || []).map((c) => (
													<option key={`cur-opt-${row.locale}-${c.code}`} value={c.code}>
														{c.code} ({c.symbol}) — {c.label}
													</option>
												))}
											</select>
										</div>
									</div>
								))
							)}

							{activeForeignCurrencies.length > 0 && Array.isArray(localWcContext.gateways) && localWcContext.gateways.length > 0 && (
								<div className={ui.settingRow}>
									<div className={ui.settingCopy}>
										<span className={ui.settingTitle}>
											{t('Metode pembayaran per mata uang checkout', 'Payment gateways per checkout currency')}
										</span>
										<p className={ui.settingHint}>
											{t(
												'Centang gateway yang diizinkan untuk tiap mata uang (mis. Midtrans hanya IDR, Stripe/PayPal hanya USD). Biarkan kosong agar semua metode aktif tampil.',
												'Select allowed gateways per currency (e.g. local gateways for IDR, Stripe/PayPal for USD). Leave all unchecked to keep every active gateway available.'
											)}
										</p>
									</div>
									<div className={ui.settingControl} style={{ width: '100%' }}>
										<div style={{ display: 'grid', gap: '12px', width: '100%' }}>
											{activeForeignCurrencies.map((curCode) => {
												const selectedList = Array.isArray(form.wc_currency_gateways?.[curCode])
													? form.wc_currency_gateways[curCode]
													: [];
												return (
													<div
														key={`gw-group-${curCode}`}
														style={{
															padding: '10px 12px',
															border: '1px solid var(--border)',
															borderRadius: 'var(--radius-control)',
															background: 'var(--surface-muted)',
														}}
													>
														<div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
															<Badge tone={curCode === localWcContext.default_currency ? 'neutral' : 'success'} size="sm">
																{curCode}
															</Badge>
															<span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>
																{selectedList.length === 0
																	? t('Semua gateway aktif diizinkan', 'All active gateways allowed')
																	: t(`${selectedList.length} gateway dipilih`, `${selectedList.length} gateway(s) allowed`)}
															</span>
														</div>
														<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
															{localWcContext.gateways.map((gw) => {
																const checked = selectedList.includes(gw.id);
																return (
																	<label
																		key={`gw-${curCode}-${gw.id}`}
																		style={{
																			display: 'inline-flex',
																			alignItems: 'center',
																			gap: '6px',
																			padding: '5px 10px',
																			borderRadius: 'var(--radius-control)',
																			border: checked ? '1px solid var(--accent-border)' : '1px solid var(--border)',
																			background: checked ? 'var(--accent-subtle)' : 'var(--surface)',
																			color: 'var(--foreground)',
																			fontSize: '12px',
																			fontWeight: checked ? 600 : 500,
																			cursor: 'pointer',
																		}}
																	>
																		<input
																			type="checkbox"
																			checked={checked}
																			onChange={(e) => toggleGatewayForCurrency(curCode, gw.id, e.target.checked)}
																		/>
																		<span>{gw.title}</span>
																		{!gw.enabled && (
																			<span style={{ opacity: 0.65, fontSize: '11px' }}>
																				({t('nonaktif', 'off')})
																			</span>
																		)}
																	</label>
																);
															})}
														</div>
													</div>
												);
											})}
										</div>
									</div>
								</div>
							)}
						</div>
					)}
					<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
						<Button loading={saving} onClick={save}>
							{saved && <Check size={15} strokeWidth={1.75} aria-hidden="true" />}
							{saved
								? t('Tersimpan', 'Saved')
								: t('Simpan pengaturan mata uang & gateway', 'Save currency & gateway settings')}
						</Button>
					</div>
				</section>
			)}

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

			{form.enable_woocommerce !== false && form.enable_wc_locale_pricing !== false && (
				<section className={ui.surfaceCard} aria-labelledby={`${id}-wc-currencies`}>
					<div className={ui.surfaceHead}>
						<div className={ui.surfaceTitleGroup}>
							<h3 id={`${id}-wc-currencies`} className={ui.surfaceTitle}>
								{t('Mata uang & gateway WooCommerce per bahasa', 'Per-language WooCommerce currencies & gateways')}
							</h3>
							<p className={ui.surfaceMeta}>
								{t(
									'Petakan mata uang untuk tiap bahasa aktif agar kolom harga manual muncul di editor produk WooCommerce. Produk tanpa harga manual tetap memakai mata uang & harga dasar toko tanpa konversi kurs otomatis.',
									'Assign a WooCommerce currency per active language to enable manual product price fields. Unpriced products safely keep your base store price and currency with zero external rate lookups.'
								)}
							</p>
						</div>
					</div>
					{!localWcContext?.woocommerce_active ? (
						<div className={ui.rowList}>
							<div className={ui.settingRowCompact}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>
										{t('WooCommerce belum aktif di situs ini', 'WooCommerce is not active on this site')}
									</span>
									<p className={ui.settingHint}>
										{t(
											'Aktifkan plugin WooCommerce untuk memilih mata uang per bahasa (IDR, USD, JPY, dll) serta menyaring metode pembayaran berdasarkan mata uang checkout.',
											'Activate WooCommerce to assign currencies per language (IDR, USD, JPY, etc.) and filter checkout payment gateways by currency.'
										)}
									</p>
								</div>
							</div>
						</div>
					) : (
						<div className={ui.rowList}>
							<div className={ui.settingRowCompact}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>
										{t('Bahasa utama (mata uang dasar toko)', 'Primary language (base store currency)')}
									</span>
									<p className={ui.settingHint}>
										{(() => {
											const src = settings.source_locale || 'id_ID';
											const meta = catalog?.[src] || {};
											return `${uiLang === 'id' ? meta.name_id || meta.name || src : meta.name || src} (${src})`;
										})()}
									</p>
								</div>
								<Badge tone="neutral" size="md">
									{localWcContext.default_currency} · {localWcContext.default_currency_symbol}
								</Badge>
							</div>

							{activeTargetCurrencyRows.length === 0 ? (
								<div className={ui.settingRowCompact}>
									<p className={ui.settingHint}>
										{t(
											'Tambahkan minimal 1 bahasa target di tab Bahasa & Wilayah terlebih dahulu untuk memetakan mata uangnya.',
											'Enable at least one target language in Languages & Regions first to assign a currency to it.'
										)}
									</p>
								</div>
							) : (
								activeTargetCurrencyRows.map((row) => (
									<div key={`wc-cur-${row.locale}`} className={ui.settingRow}>
										<div className={ui.settingCopy}>
											<label htmlFor={`${id}-cur-${row.locale}`} className={ui.settingTitle}>
												{row.label} ({row.native})
											</label>
											<p className={ui.settingHint}>
												{t(
													'Jika produk dibiarkan kosong pada bahasa ini, tampilan & checkout aman memakai harga dasar toko.',
													'If left blank on a product for this language, catalog display and checkout safely use the base store price.'
												)}
											</p>
										</div>
										<div className={ui.settingControl}>
											<select
												id={`${id}-cur-${row.locale}`}
												className={ui.select}
												value={row.currency}
												onChange={(e) => setLocaleCurrency(row.locale, e.target.value)}
											>
												<option value="">
													{t('— Ikuti mata uang & harga dasar toko —', '— Use base store currency & price —')}
												</option>
												{(localWcContext.currencies || []).map((c) => (
													<option key={`cur-opt-${row.locale}-${c.code}`} value={c.code}>
														{c.code} ({c.symbol}) — {c.label}
													</option>
												))}
											</select>
										</div>
									</div>
								))
							)}

							{activeForeignCurrencies.length > 0 && Array.isArray(localWcContext.gateways) && localWcContext.gateways.length > 0 && (
								<div className={ui.settingRow}>
									<div className={ui.settingCopy}>
										<span className={ui.settingTitle}>
											{t('Metode pembayaran per mata uang checkout', 'Payment gateways per checkout currency')}
										</span>
										<p className={ui.settingHint}>
											{t(
												'Centang gateway yang diizinkan untuk tiap mata uang (mis. Midtrans hanya IDR, Stripe/PayPal hanya USD). Biarkan kosong agar semua metode aktif tampil.',
												'Select allowed gateways per currency (e.g. local gateways for IDR, Stripe/PayPal for USD). Leave all unchecked to keep every active gateway available.'
											)}
										</p>
									</div>
									<div className={ui.settingControl} style={{ width: '100%' }}>
										<div style={{ display: 'grid', gap: '12px', width: '100%' }}>
											{activeForeignCurrencies.map((curCode) => {
												const selectedList = Array.isArray(form.wc_currency_gateways?.[curCode])
													? form.wc_currency_gateways[curCode]
													: [];
												return (
													<div
														key={`gw-group-${curCode}`}
														style={{
															padding: '10px 12px',
															border: '1px solid var(--border)',
															borderRadius: 'var(--radius-control)',
															background: 'var(--surface-muted)',
														}}
													>
														<div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
															<Badge tone={curCode === localWcContext.default_currency ? 'neutral' : 'success'} size="sm">
																{curCode}
															</Badge>
															<span style={{ fontSize: '12px', color: 'var(--text-secondary)' }}>
																{selectedList.length === 0
																	? t('Semua gateway aktif diizinkan', 'All active gateways allowed')
																	: t(`${selectedList.length} gateway dipilih`, `${selectedList.length} gateway(s) allowed`)}
															</span>
														</div>
														<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
															{localWcContext.gateways.map((gw) => {
																const checked = selectedList.includes(gw.id);
																return (
																	<label
																		key={`gw-${curCode}-${gw.id}`}
																		style={{
																			display: 'inline-flex',
																			alignItems: 'center',
																			gap: '6px',
																			padding: '5px 10px',
																			borderRadius: 'var(--radius-control)',
																			border: checked ? '1px solid var(--accent-border)' : '1px solid var(--border)',
																			background: checked ? 'var(--accent-subtle)' : 'var(--surface)',
																			color: 'var(--foreground)',
																			fontSize: '12px',
																			fontWeight: checked ? 600 : 500,
																			cursor: 'pointer',
																		}}
																	>
																		<input
																			type="checkbox"
																			checked={checked}
																			onChange={(e) => toggleGatewayForCurrency(curCode, gw.id, e.target.checked)}
																		/>
																		<span>{gw.title}</span>
																		{!gw.enabled && (
																			<span style={{ opacity: 0.65, fontSize: '11px' }}>
																				({t('nonaktif', 'off')})
																			</span>
																		)}
																	</label>
																);
															})}
														</div>
													</div>
												);
											})}
										</div>
									</div>
								</div>
							)}
						</div>
					)}
					<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
						<Button loading={saving} onClick={save}>
							{saved && <Check size={15} strokeWidth={1.75} aria-hidden="true" />}
							{saved
								? t('Tersimpan', 'Saved')
								: t('Simpan pengaturan mata uang & gateway', 'Save currency & gateway settings')}
						</Button>
					</div>
				</section>
			)}

			<section className={ui.surfaceCard} aria-labelledby={`${id}-maintenance`}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id={`${id}-maintenance`} className={ui.surfaceTitle}>
							{t('Hapus terjemahan dan cadangan pengaturan', 'Delete translations and settings backup')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t(
								'Hapus data terjemahan berdasarkan bahasa tujuan yang dipilih; API key tidak pernah disertakan dalam ekspor JSON',
								'Delete stored translations by selected target language; API keys are never included in exported JSON files'
							)}
						</p>
					</div>
				</div>
				<div className={ui.rowList}>
					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>
								{t('Hapus data terjemahan per bahasa', 'Delete translation data by language')}
							</span>
							<p className={ui.settingHint}>
								{t(
									'Pilih satu atau beberapa bahasa tujuan (misalnya Bahasa Inggris saja atau beberapa bahasa sekaligus) untuk menghapus hasil terjemahan konten, meta tag halaman/SEO, string Live Editor, Elementor, serta berkas terjemahan tema & plugin (.po/.mo/.json) tanpa menghapus bahasa dari daftar konfigurasi.',
									'Select one or more target languages (e.g. English only or multiple languages at once) to delete translated content, page/SEO meta tags, Live Editor strings, Elementor, and theme & plugin catalogs (.po/.mo/.json) without removing the language from your configuration.'
								)}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							{availablePurgeLocales.length === 0 ? (
								<p className={ui.settingHint}>
									{t(
										'Belum ada bahasa tujuan atau data terjemahan tersimpan yang dapat dihapus.',
										'No target languages or stored translation data available to delete yet.'
									)}
								</p>
							) : (
								<div style={{ width: '100%', display: 'grid', gap: '12px' }}>
									<div
										style={{
											display: 'flex',
											flexWrap: 'wrap',
											alignItems: 'center',
											justifyContent: 'space-between',
											gap: '8px',
										}}
									>
										<span className={ui.settingHint} style={{ fontWeight: 500 }}>
											{t(
												`${selectedPurgeLocales.length} dari ${availablePurgeLocales.length} bahasa dipilih`,
												`${selectedPurgeLocales.length} of ${availablePurgeLocales.length} languages selected`
											)}
											{selectedPurgeLocales.length > 0 &&
												` · ${t(
													`${selectedPurgeCounts.db} entri konten/meta & ${selectedPurgeCounts.gettext} berkas tema/plugin`,
													`${selectedPurgeCounts.db} content/meta entries & ${selectedPurgeCounts.gettext} theme/plugin files`
												)}`}
										</span>
										<div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px' }}>
											<Button
												variant="secondary"
												size="sm"
												disabled={selectedPurgeLocales.length === availablePurgeLocales.length}
												onClick={selectAllPurgeLocales}
											>
												{t('Pilih semua bahasa', 'Select all languages')}
											</Button>
											<Button
												variant="secondary"
												size="sm"
												disabled={selectedPurgeLocales.length === 0}
												onClick={clearPurgeLocales}
											>
												{t('Kosongkan pilihan', 'Clear selection')}
											</Button>
										</div>
									</div>

									<div
										className={ui.langGrid}
										role="group"
										aria-label={t('Pilih bahasa yang ingin dihapus terjemahannya', 'Select languages whose translations will be deleted')}
									>
										{availablePurgeLocales.map((item) => {
											const checked = selectedPurgeLocales.includes(item.locale);
											const dbShown = includeManual ? Number(item.db_total || 0) : Number(item.db_ai || 0);
											const gtShown = Number(item.gettext_files || 0);
											return (
												<label
													key={item.locale}
													className={`${ui.langTile} ${checked ? ui.langTileSelected : ''}`}
												>
													<input
														type="checkbox"
														checked={checked}
														onChange={() => togglePurgeLocale(item.locale)}
													/>
													{flagsUrl && item.flag && (
														<img
															className={ui.flag}
															src={`${flagsUrl}${item.flag}.svg`}
															alt=""
															aria-hidden="true"
														/>
													)}
													<div className={ui.langTileCopy}>
														<div className={ui.langTileMetaRow}>
															<span className={ui.langTileName}>{item.name}</span>
															<span className={ui.langTileSlug}>/{item.code}/</span>
															{!item.is_active && (
																<Badge tone="neutral" size="sm">
																	{t('Nonaktif', 'Inactive')}
																</Badge>
															)}
														</div>
														<span className={ui.langTileSub}>
															{t(
																`${dbShown} teks/meta · ${gtShown} berkas tema/plugin`,
																`${dbShown} text/meta · ${gtShown} theme/plugin files`
															)}
														</span>
													</div>
												</label>
											);
										})}
									</div>
								</div>
							)}

							<Switch
								label={t(
									'Ikut hapus terjemahan tema & plugin (.po, .mo, .json) sesuai bahasa terpilih',
									'Also delete theme & plugin translations (.po, .mo, .json) for selected languages'
								)}
								checked={includeGettext}
								onCheckedChange={setIncludeGettext}
							/>

							<Switch
								label={t(
									'Ikut hapus hasil edit manual, meta tag halaman/SEO, & Live Editor sesuai bahasa terpilih',
									'Also delete manual edits, page/SEO meta tags, & Live Editor entries for selected languages'
								)}
								checked={includeManual}
								onCheckedChange={setIncludeManual}
							/>

							<ConfirmMorph
								disabled={selectedPurgeLocales.length === 0}
								label={
									selectedPurgeLocales.length === 0
										? t('Pilih bahasa yang ingin dihapus', 'Select languages to delete')
										: selectedPurgeItems.length === 1
											? t(
													`Hapus terjemahan ${selectedPurgeItems[0].name} (${selectedPurgeItems[0].locale})`,
													`Delete ${selectedPurgeItems[0].name} (${selectedPurgeItems[0].locale}) translations`
												)
											: t(
													`Hapus terjemahan terpilih (${selectedPurgeLocales.length} bahasa)`,
													`Delete selected translations (${selectedPurgeLocales.length} languages)`
												)
								}
								icon={<Trash2 size={15} strokeWidth={1.75} aria-hidden="true" />}
								prompt={t(
									`Hapus terjemahan untuk ${selectedPurgeLabel}?`,
									`Delete translations for ${selectedPurgeLabel}?`
								)}
								confirmLabel={t('Hapus terjemahan', 'Delete translations')}
								cancelLabel={t('Batal', 'Cancel')}
								pendingLabel={t('Menghapus', 'Deleting')}
								doneLabel={t('Terhapus', 'Deleted')}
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
