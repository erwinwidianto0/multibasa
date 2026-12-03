import { useId, useMemo, useState } from '@wordpress/element';
import { ArrowRight, Check } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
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
	supportsMultipleLanguages = false,
	onUpdated,
	onNavigate,
	onNotify,
}) {
	const id = useId();
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const initialTargets = Array.isArray(settings.target_locales)
		? supportsMultipleLanguages
			? settings.target_locales
			: settings.target_locales.slice(0, 1)
		: [];
	const [form, setForm] = useState({
		source_locale: settings.source_locale || 'id_ID',
		target_locales: initialTargets,
		url_mode: settings.url_mode || 'subdirectory',
		prefix_default_locale: Boolean(settings.prefix_default_locale),
		auto_translate_slugs: Boolean(settings.auto_translate_slugs),
		enable_multilingual_search: settings.enable_multilingual_search !== false,
		excluded_paths_text: Array.isArray(settings.excluded_paths) ? settings.excluded_paths.join('\n') : '',
		excluded_selectors_text: Array.isArray(settings.excluded_selectors)
			? settings.excluded_selectors.join('\n')
			: '.notranslate\n[data-no-translation]',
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
		if (!supportsMultipleLanguages) {
			patchForm((prev) => ({
				...prev,
				target_locales: exists ? [] : [locale],
			}));
			return;
		}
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
			enable_multilingual_search: form.enable_multilingual_search,
			excluded_paths: String(form.excluded_paths_text || '')
				.split(/\r?\n/)
				.map((s) => s.trim())
				.filter(Boolean),
			excluded_selectors: String(form.excluded_selectors_text || '')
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
							'Pilih bahasa asal website, bahasa target, dan format URL yang ramah SEO serta page cache.',
							'Choose your site source language, target languages, and SEO and page-cache friendly URL structure.'
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					<Badge tone={supportsMultipleLanguages ? 'info' : 'neutral'} size="md" dot>
						{supportsMultipleLanguages
							? t(`${form.target_locales.length} bahasa aktif`, `${form.target_locales.length} active languages`)
							: t('Mode Bilingual (2 Bahasa)', 'Bilingual Mode (2 Languages)')}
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
							<label htmlFor={`${id}-target-single`} className={ui.settingTitle}>
								{supportsMultipleLanguages
									? t('Bahasa target aktif', 'Active target languages')
									: t('Bahasa target (switch)', 'Target (switch) language')}
							</label>
							<p className={ui.settingHint}>
								{supportsMultipleLanguages
									? t(
											`Terpilih ${form.target_locales.length} bahasa target. Bahasa RTL seperti Arab, Ibrani, Persia, dan Urdu otomatis mengaktifkan tata letak RTL.`,
											`Selected ${form.target_locales.length} target languages. RTL languages like Arabic, Hebrew, Persian, and Urdu enable RTL automatically.`
										)
									: t(
											'Pilih bahasa kedua untuk website bilingual Anda. Bahasa RTL seperti Arab, Ibrani, Persia, dan Urdu otomatis mengaktifkan tata letak RTL.',
											'Choose the second language for your bilingual site. RTL languages like Arabic, Hebrew, Persian, and Urdu enable RTL automatically.'
										)}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							{supportsMultipleLanguages ? (
								<LanguagePicker
									catalog={catalog}
									sourceLocale={form.source_locale}
									targetLocales={form.target_locales}
									limit={0}
									flagsUrl={flagsUrl}
									uiLang={uiLang}
									variant="arc"
									onToggleTarget={toggleTarget}
								/>
							) : (
								<>
									<select
									id={`${id}-target-single`}
									className={ui.select}
									value={form.target_locales[0] || ''}
									onChange={(e) => {
										const val = e.target.value;
										patchForm((prev) => ({
											...prev,
											target_locales: val && val !== prev.source_locale ? [val] : [],
										}));
									}}
								>
									<option value="">{t('-- Pilih bahasa target --', '-- Select target language --')}</option>
									{groupedSourceEntries.map((grp) => (
										<optgroup key={grp.region} label={grp.label}>
											{grp.entries
												.filter(([loc]) => loc !== form.source_locale)
												.map(([loc, meta]) => (
													<option key={loc} value={loc}>
														{meta.native} — {uiLang === 'en' ? meta.name : meta.name_id || meta.name} ({loc})
													</option>
												))}
										</optgroup>
									))}
								</select>
								{onNavigate && (
									<p className={ui.settingHint} style={{ marginTop: '8px' }}>
										{t('Butuh lebih dari 2 bahasa sekaligus?', 'Need more than 2 languages at once?')}{' '}
										<button
											type="button"
											onClick={() => onNavigate('upgrade')}
											style={{
												background: 'none',
												border: 'none',
												padding: 0,
												color: '#0f766e',
												fontWeight: 600,
												cursor: 'pointer',
												textDecoration: 'underline',
											}}
										>
											{t('Pelajari add-on MultiBasa Pro', 'Learn about MultiBasa Pro')}
										</button>
									</p>
								)}
								</>
							)}
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Mode URL multilingual', 'Multilingual URL mode')}</span>
							<p className={ui.settingHint}>
								{t(
									'Subdirectory (/en/produk/) direkomendasikan untuk SEO dan kompatibel penuh dengan LiteSpeed serta WP Rocket.',
									'Subdirectory (/en/product/) is recommended for SEO and fully compatible with LiteSpeed and WP Rocket.'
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

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-slugs`} className={ui.settingTitle}>
								{t('Terjemahan slug URL otomatis', 'Automatic URL slug translation')}
							</span>
							<p id={`${id}-slugs-hint`} className={ui.settingHint}>
								{t(
									'Menerjemahkan slug artikel, halaman, dan produk ke format UTF-8 asli yang bersih (termasuk Arab, Korea, Jepang, Mandarin tanpa kode %d9%).',
									'Translates post, page, and product URL slugs into clean native UTF-8 scripts (including Arabic, Korean, Japanese, and Chinese without percent-encoding).'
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
									'Memungkinkan pengunjung di bahasa sekunder mencari artikel dan produk WooCommerce memakai kata kunci bahasa terjemahan.',
									'Lets visitors on secondary languages search posts and WooCommerce products using translated keywords.'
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
				</div>

				<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
					<Button loading={saving} onClick={save}>
						{saved && <Check size={15} strokeWidth={1.75} aria-hidden="true" />}
						{saved
							? t('Tersimpan', 'Saved')
							: t('Simpan pengaturan bahasa', 'Save language settings')}
					</Button>
				</div>
			</section>
		</div>
	);
}
