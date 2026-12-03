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
	isProActive,
	hasProModule,
	maxTargetLocales = 1,
	onUpdated,
	onNavigate,
	onNotify,
}) {
	const id = useId();
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const limit = isProActive ? 0 : Math.max(1, Number(maxTargetLocales || 1));
	const initialTargets = Array.isArray(settings.target_locales)
		? limit > 0
			? settings.target_locales.slice(0, limit)
			: settings.target_locales
		: [];
	const [form, setForm] = useState({
		source_locale: settings.source_locale || 'id_ID',
		target_locales: initialTargets,
		url_mode: settings.url_mode || 'subdirectory',
		prefix_default_locale: Boolean(settings.prefix_default_locale),
		auto_translate_slugs: Boolean(settings.auto_translate_slugs),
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
		if (!exists && limit > 0 && form.target_locales.length >= limit) {
			onNotify(
				t(
					'Mode Free mendukung maksimal 1 bahasa target (1 bahasa utama + 1 bahasa switch). Hapus centang bahasa saat ini untuk mengganti, atau aktifkan Lisensi Pro untuk bahasa tanpa batas.',
					'Free Edition supports up to 1 target language (1 default + 1 switcher language). Uncheck the current language to swap, or activate a Pro License for unlimited languages.'
				),
				'err'
			);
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
		api.saveSettings(form)
			.then((res) => {
				onUpdated(res.settings);
				setSaved(true);
				onNotify(t('Pengaturan bahasa dan routing tersimpan.', 'Language and routing settings saved.'));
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
					<Badge tone={limit === 0 ? 'info' : 'neutral'} size="md" dot>
						{limit > 0
							? t(`${form.target_locales.length} / ${limit} bahasa (Free)`, `${form.target_locales.length} / ${limit} language (Free)`)
							: t(`${form.target_locales.length} bahasa aktif (Pro)`, `${form.target_locales.length} active languages (Pro)`)}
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
								{limit > 0
									? t(
											`Terpilih ${form.target_locales.length} dari ${limit} bahasa target (Mode Free: 1 utama + 1 switch). Bahasa RTL seperti Arab, Ibrani, Persia, dan Urdu otomatis mengaktifkan tata letak RTL.`,
											`Selected ${form.target_locales.length} of ${limit} target language (Free Edition: 1 default + 1 switcher). RTL languages like Arabic, Hebrew, Persian, and Urdu enable RTL automatically.`
										)
									: t(
											`Terpilih ${form.target_locales.length} bahasa target (Pro tanpa batas). Bahasa RTL seperti Arab, Ibrani, Persia, dan Urdu otomatis mengaktifkan tata letak RTL.`,
											`Selected ${form.target_locales.length} target languages (Pro unlimited). RTL languages like Arabic, Hebrew, Persian, and Urdu enable RTL automatically.`
										)}
							</p>
							{limit > 0 && (
								<div>
									{hasProModule && onNavigate ? (
										<Button variant="ghost" size="sm" onClick={() => onNavigate('license')}>
											{t('Aktifkan Lisensi Pro', 'Activate Pro License')}
											<ArrowRight size={14} strokeWidth={1.75} aria-hidden="true" />
										</Button>
									) : (
										<a
											href="https://multibasa.com"
											target="_blank"
											rel="noopener noreferrer"
											style={{
												display: 'inline-flex',
												alignItems: 'center',
												gap: '6px',
												fontSize: '13px',
												fontWeight: 600,
												textDecoration: 'none',
											}}
										>
											{t('Upgrade ke Pro', 'Upgrade to Pro')}
											<ArrowRight size={14} strokeWidth={1.75} aria-hidden="true" />
										</a>
									)}
								</div>
							)}
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<LanguagePicker
								catalog={catalog}
								sourceLocale={form.source_locale}
								targetLocales={form.target_locales}
								limit={limit}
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
