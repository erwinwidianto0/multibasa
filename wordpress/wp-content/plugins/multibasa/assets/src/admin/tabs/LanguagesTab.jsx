import { useId, useMemo, useState } from '@wordpress/element';
import { ArrowRight, Check } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import {
	getExtensionDefaults,
	getExtensionSavePayload,
	renderExtensionSlots,
	useAdminExtensions,
} from '../utils/extensions';
import LanguagePicker from '../components/LanguagePicker';
import { groupCatalogByRegion } from '../utils/localeCatalog';
import { Badge } from '../components/arc/badge/badge';
import { Button } from '../components/arc/button/button';
import SegmentedControl from '../components/arc/segmented-control/segmented-control';
import { Switch } from '../components/arc/switch/switch';
import ui from '../styles/ArcPage.module.css';

export default function LanguagesTab({
	settings,
	catalog,
	flagsUrl,
	uiLang = 'id',
	onUpdated,
	onNotify,
}) {
	const id = useId();
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const extensions = useAdminExtensions();
	const [form, setForm] = useState({
		source_locale: settings.source_locale || 'id_ID',
		target_locales: Array.isArray(settings.target_locales) ? settings.target_locales : [],
		url_mode: settings.url_mode || 'subdirectory',
		prefix_default_locale: Boolean(settings.prefix_default_locale),
		auto_translate_slugs: settings.auto_translate_slugs !== false,
		...getExtensionDefaults(extensions, 'languagesSettings', settings),
		enable_multilingual_search: settings.enable_multilingual_search !== false,
		excluded_paths_text: Array.isArray(settings.excluded_paths) ? settings.excluded_paths.join('\n') : '',
		excluded_selectors_text: Array.isArray(settings.excluded_selectors)
			? settings.excluded_selectors.join('\n')
			: '.notranslate\n[data-no-translation]',
		extra_attrs_text: Array.isArray(settings.extra_translatable_attributes)
			? settings.extra_translatable_attributes.join('\n')
			: 'aria-description\naria-roledescription\naria-valuetext\ndata-tooltip\ndata-tippy-content\ndata-original-title\ndata-bs-original-title\ndata-title\ndata-caption',
	});
	const [saving, setSaving] = useState(false);
	const [saved, setSaved] = useState(false);

	const patchForm = (updater) => {
		setSaved(false);
		setForm(updater);
	};

	const toggleTarget = (locale) => {
		if (locale === form.source_locale) return;
		const exists = form.target_locales.includes(locale);
		patchForm((prev) => ({
			...prev,
			target_locales: exists
				? prev.target_locales.filter((l) => l !== locale)
				: [...prev.target_locales, locale],
		}));
	};

	const save = () => {
		setSaving(true);
		const payload = {
			source_locale: form.source_locale,
			target_locales: form.target_locales,
			url_mode: form.url_mode,
			prefix_default_locale: form.prefix_default_locale,
			auto_translate_slugs: form.auto_translate_slugs,
			...getExtensionSavePayload(extensions, 'languagesSettings', form),
			enable_multilingual_search: form.enable_multilingual_search,
			excluded_paths: String(form.excluded_paths_text || '')
				.split(/\r?\n/)
				.map((s) => s.trim())
				.filter(Boolean),
			excluded_selectors: String(form.excluded_selectors_text || '')
				.split(/\r?\n/)
				.map((s) => s.trim())
				.filter(Boolean),
			extra_translatable_attributes: String(form.extra_attrs_text || '')
				.split(/\r?\n/)
				.map((s) => s.trim())
				.filter(Boolean),
		};
		api.saveSettings(payload)
			.then((res) => {
				onUpdated(res.settings);
				setForm((prev) => ({
					...prev,
					excluded_paths_text: Array.isArray(res.settings?.excluded_paths)
						? res.settings.excluded_paths.join('\n')
						: prev.excluded_paths_text,
					excluded_selectors_text: Array.isArray(res.settings?.excluded_selectors)
						? res.settings.excluded_selectors.join('\n')
						: prev.excluded_selectors_text,
					extra_attrs_text: Array.isArray(res.settings?.extra_translatable_attributes)
						? res.settings.extra_translatable_attributes.join('\n')
						: prev.extra_attrs_text,
				}));
				setSaved(true);
				onNotify(t('Pengaturan bahasa, pencarian, dan pengecualian tersimpan.', 'Language, search, and exclusion settings saved.'));
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan.', 'Failed to save.'), 'err'))
			.finally(() => setSaving(false));
	};

	const entries = useMemo(() => Object.entries(catalog || {}), [catalog]);
	const groupedSourceEntries = useMemo(() => groupCatalogByRegion(entries, uiLang), [entries, uiLang]);
	const urlModeOptions = [
		{ value: 'subdirectory', label: t('Subdirectory (/en/page/)', 'Subdirectory (/en/page/)') },
		{ value: 'query', label: t('Query (?lang=en)', 'Query (?lang=en)') },
	];

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Bahasa dan routing URL', 'Languages and URL routing')}</h2>
					<p className={ui.subtitle}>
						{t(
							'Pilih bahasa asal website, bahasa target tanpa batas, dan format URL yang ramah SEO serta page cache.',
							'Choose your site source language, unlimited target languages, and SEO and page-cache friendly URL structure.'
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					<Badge tone="info" size="md" dot>
						{t(`${form.target_locales.length} bahasa aktif`, `${form.target_locales.length} active languages`)}
					</Badge>
				</div>
			</header>

			<section className={ui.surfaceCard} aria-label={t('Konfigurasi bahasa', 'Language configuration')}>
				<div className={ui.rowList}>
					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<label htmlFor={`${id}-source`} className={ui.settingTitle}>
								{t('Bahasa utama (asal)', 'Primary (source) language')}
							</label>
							<p className={ui.settingHint}>
								{t('Bahasa default konten asli di WordPress Anda.', 'Default language of your original WordPress content.')}
							</p>
						</div>
						<div className={ui.settingControl}>
							<select
								id={`${id}-source`}
								className={ui.select}
								value={form.source_locale}
								onChange={(e) => {
									const src = e.target.value;
									patchForm((prev) => ({
										...prev,
										source_locale: src,
										target_locales: prev.target_locales.filter((l) => l !== src),
									}));
								}}
							>
								{groupedSourceEntries.map((grp) => (
									<optgroup key={grp.region} label={grp.label}>
										{grp.entries.map(([loc, meta]) => (
											<option key={loc} value={loc}>
												{meta.native} — {uiLang === 'en' ? meta.name : meta.name_id || meta.name} ({loc})
											</option>
										))}
									</optgroup>
								))}
							</select>
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Bahasa target aktif', 'Active target languages')}</span>
							<p className={ui.settingHint}>
								{t(
									`Terpilih ${form.target_locales.length} bahasa target. Anda dapat memilih bahasa sebanyak yang dibutuhkan. Bahasa RTL (Arab, Ibrani, Persia, Urdu) otomatis mengaktifkan tata letak RTL.`,
									`Selected ${form.target_locales.length} target languages. Add as many languages as your site needs. RTL languages (Arabic, Hebrew, Persian, Urdu) enable RTL layout automatically.`
								)}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<LanguagePicker
								catalog={catalog}
								sourceLocale={form.source_locale}
								targetLocales={form.target_locales}
								flagsUrl={flagsUrl}
								uiLang={uiLang}
								variant="arc"
								onToggleTarget={toggleTarget}
							/>
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Mode URL multilingual', 'Multilingual URL mode')}</span>
							<p className={ui.settingHint}>
								{t(
									'Subdirectory (/en/page/) direkomendasikan untuk SEO dan kompatibel penuh dengan LiteSpeed serta WP Rocket.',
									'Subdirectory (/en/page/) is recommended for SEO and fully compatible with LiteSpeed and WP Rocket.'
								)}
							</p>
						</div>
						<div className={ui.settingControl}>
							<SegmentedControl
								label={t('Mode URL multilingual', 'Multilingual URL mode')}
								options={urlModeOptions}
								value={form.url_mode}
								onValueChange={(url_mode) => patchForm((prev) => ({ ...prev, url_mode }))}
							/>
						</div>
					</div>

					{renderExtensionSlots(extensions, 'languagesSettings', {
						form,
						patchForm,
						settings,
						uiLang,
						catalog,
						onNotify,
					})}

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-slugs`} className={ui.settingTitle}>
								{t('Terjemahkan URL slug otomatis (UTF-8 bersih)', 'Auto-translate URL slugs (Clean UTF-8)')}
							</span>
							<p id={`${id}-slugs-hint`} className={ui.settingHint}>
								{t(
									'Menulis ulang slug permalink artikel, halaman, produk, dan CPT ke bahasa terjemahan dalam Unicode bersih dengan resolusi anti-404 otomatis.',
									'Rewrites post, page, product, and CPT permalinks with clean Unicode translated slugs and automatic anti-404 resolution.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-slugs`}
							aria-describedby={`${id}-slugs-hint`}
							checked={form.auto_translate_slugs}
							onCheckedChange={(checked) => patchForm((prev) => ({ ...prev, auto_translate_slugs: checked }))}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-search`} className={ui.settingTitle}>
								{t('Pencarian frontend multibahasa', 'Multilingual frontend search')}
							</span>
							<p id={`${id}-search-hint`} className={ui.settingHint}>
								{t(
									'Memungkinkan pengunjung di bahasa sekunder mencari artikel dan halaman memakai kata kunci bahasa terjemahan.',
									'Lets visitors on secondary languages search posts and pages using translated keywords.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-search`}
							aria-describedby={`${id}-search-hint`}
							checked={form.enable_multilingual_search}
							onCheckedChange={(checked) => patchForm((prev) => ({ ...prev, enable_multilingual_search: checked }))}
						/>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<label htmlFor={`${id}-excl-paths`} className={ui.settingTitle}>
								{t('Pengecualian URL / path', 'Excluded URL paths')}
							</label>
							<p className={ui.settingHint}>
								{t(
									'Satu path per baris (mendukung wildcard *). Halaman yang cocok tetap berbahasa asal tanpa hreflang. Contoh: /promo-lokal/* atau /syarat-ketentuan',
									'One relative path per line (supports * wildcard). Matching pages stay in the default language without hreflang. Example: /local-promo/* or /terms'
								)}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<textarea
								id={`${id}-excl-paths`}
								className="mlbs-textarea"
								rows={3}
								style={{ width: '100%', fontFamily: 'ui-monospace, SFMono-Regular, Menlo, monospace', fontSize: '12.5px' }}
								placeholder={'/promo-lokal/*\n/syarat-ketentuan'}
								value={form.excluded_paths_text}
								onChange={(e) => patchForm((prev) => ({ ...prev, excluded_paths_text: e.target.value }))}
							/>
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<label htmlFor={`${id}-excl-sel`} className={ui.settingTitle}>
								{t('Pengecualian CSS selector', 'Excluded CSS selectors')}
							</label>
							<p className={ui.settingHint}>
								{t(
									'Elemen yang cocok tidak akan disentuh oleh AI, filter visual, maupun Live Editor (mis. kode SKU, nama brand, alamat). Satu selector per baris.',
									'Matching elements are skipped by AI translation, visual overrides, and the Live Editor (e.g., SKU codes, addresses). One selector per line.'
								)}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<textarea
								id={`${id}-excl-sel`}
								className="mlbs-textarea"
								rows={3}
								style={{ width: '100%', fontFamily: 'ui-monospace, SFMono-Regular, Menlo, monospace', fontSize: '12.5px' }}
								placeholder={'.notranslate\n[data-no-translation]\n.sku-code'}
								value={form.excluded_selectors_text}
								onChange={(e) => patchForm((prev) => ({ ...prev, excluded_selectors_text: e.target.value }))}
							/>
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<label htmlFor={`${id}-extra-attrs`} className={ui.settingTitle}>
								{t('Atribut tambahan yang diterjemahkan', 'Extra translatable attributes')}
							</label>
							<p className={ui.settingHint}>
								{t(
									'Atribut aria-* atau data-* tambahan (mis. tooltip/caption) di luar alt, title, placeholder, aria-label, dan data-placeholder. Satu atribut per baris; atribut on*, href, src, style, URL, ID, dan JSON selalu ditolak demi keamanan.',
									'Additional aria-* or data-* attributes (e.g., tooltips/captions) alongside alt, title, placeholder, aria-label, and data-placeholder. One attribute per line; on*, href, src, style, URL, ID, and JSON attributes are always rejected for security.'
								)}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<textarea
								id={`${id}-extra-attrs`}
								className="mlbs-textarea"
								rows={4}
								style={{ width: '100%', fontFamily: 'ui-monospace, SFMono-Regular, Menlo, monospace', fontSize: '12.5px' }}
								placeholder={'data-tooltip\ndata-tippy-content\ndata-bs-original-title\naria-description'}
								value={form.extra_attrs_text}
								onChange={(e) => patchForm((prev) => ({ ...prev, extra_attrs_text: e.target.value }))}
							/>
						</div>
					</div>
				</div>

				<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
					<Button loading={saving} onClick={save}>
						{saved ? <Check size={15} strokeWidth={1.75} aria-hidden="true" /> : <ArrowRight size={15} strokeWidth={1.75} aria-hidden="true" />}
						{saved ? t('Tersimpan', 'Saved') : t('Simpan pengaturan bahasa', 'Save language settings')}
					</Button>
				</div>
			</section>
		</div>
	);
}
