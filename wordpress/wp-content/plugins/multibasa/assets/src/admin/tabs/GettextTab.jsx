import { useEffect, useMemo, useState } from '@wordpress/element';
import { Check, Download, Languages, RefreshCw, Sparkles } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import { Alert } from '../components/arc/alert/alert';
import { Badge } from '../components/arc/badge/badge';
import { Button } from '../components/arc/button/button';
import { EmptyState } from '../components/arc/empty-state/empty-state';
import { Progress } from '../components/arc/progress/progress';
import { SearchField } from '../components/arc/search-field/search-field';
import SegmentedControl from '../components/arc/segmented-control/segmented-control';
import { Skeleton } from '../components/arc/skeleton/skeleton';
import ui from '../styles/ArcPage.module.css';

function HighlightPlaceholders({ text }) {
	const parts = String(text || '').split(/(%(?:\d+\$)?[sdfu%])/g);
	return (
		<>
			{parts.map((part, idx) =>
				/^%(?:\d+\$)?[sdfu%]$/.test(part) ? (
					<code key={idx} className={ui.placeholderToken}>
						{part}
					</code>
				) : (
					<span key={idx}>{part}</span>
				)
			)}
		</>
	);
}

export default function GettextTab({ settings, catalog, uiLang = 'id', canManage = true, jobCompletedTick = 0, onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const locales = useMemo(() => {
		const list = [settings.source_locale || 'id_ID', ...(settings.target_locales || [])];
		return Array.from(new Set(list));
	}, [settings.source_locale, settings.target_locales]);

	const [domains, setDomains] = useState([]);
	const [installedCoreLocales, setInstalledCoreLocales] = useState([]);
	const [installingPacks, setInstallingPacks] = useState(false);
	const [domain, setDomain] = useState('');
	const [locale, setLocale] = useState(locales[0] || 'id_ID');
	const [filter, setFilter] = useState('all');
	const [search, setSearch] = useState('');

	const [headers, setHeaders] = useState({});
	const [entries, setEntries] = useState([]);
	const [sourcePath, setSourcePath] = useState('');
	const [sourceMode, setSourceMode] = useState('');
	const [loading, setLoading] = useState(false);
	const [saving, setSaving] = useState(false);
	const [saved, setSaved] = useState(false);
	const [startingAi, setStartingAi] = useState(false);
	const [storageStatus, setStorageStatus] = useState(null);
	const [checkingStorage, setCheckingStorage] = useState(false);

	useEffect(() => {
		api.listGettextDomains()
			.then((res) => {
				const list = res.domains || [];
				setDomains(list);
				setInstalledCoreLocales(res.installed_core_locales || []);
				if (res.storage) setStorageStatus(res.storage);
				if (list.length > 0 && !domain) {
					const preferred = list.find((d) => d.is_active) || list[0];
					setDomain(preferred.domain);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal memindai sistem, tema, dan plugin.', 'Failed to scan core, themes, and plugins.'), 'err'));
	}, []);

	const verifyStorage = (migrateExposedLegacy = false) => {
		setCheckingStorage(true);
		api.checkGettextStorage(migrateExposedLegacy)
			.then((res) => {
				if (res.storage) setStorageStatus(res.storage);
				if (res.storage?.is_effectively_protected) {
					if (migrateExposedLegacy) {
						onNotify(
							t(
								'Berkas disalin & diverifikasi ke multibasa/languages/. Segera blokir atau hapus folder lama multibasa-languages/ jika masih dapat diakses HTTP.',
								'Catalogs copied and checksum-verified into multibasa/languages/. Enforce HTTP block or remove the old multibasa-languages/ directory.'
							)
						);
					} else if (res.storage?.legacy_protection?.exists && !res.storage?.legacy_protection?.is_effectively_protected) {
						onNotify(
							t(
								'Direktori utama terlindungi, namun folder lama multibasa-languages/ masih terpapar atau belum terverifikasi aman.',
								'Primary storage is protected, but legacy multibasa-languages/ remains exposed or unverified.'
							),
							'err'
						);
					} else {
						onNotify(t('Proteksi direktori katalog bahasa terverifikasi aman.', 'Language catalog directory protection verified.'));
					}
				} else if (res.storage?.status === 'exposed') {
					onNotify(
						t('Peringatan: direktori katalog masih dapat diakses langsung melalui HTTP!', 'Warning: language directory is still directly accessible over HTTP!'),
						'err'
					);
				} else {
					onNotify(
						(res.storage?.errors && res.storage.errors[0]) ||
							t('Proteksi direktori belum terverifikasi. Penulisan katalog dihentikan hingga akses langsung diblokir.', 'Storage protection could not be verified. Writing catalogs is paused until direct access is blocked.'),
						'err'
					);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal memeriksa status penyimpanan.', 'Failed to verify storage status.'), 'err'))
			.finally(() => setCheckingStorage(false));
	};

	const installCorePacks = () => {
		setInstallingPacks(true);
		api.installCoreLanguagePacks(locales)
			.then((res) => {
				const installedList = res.installed_core_locales || [];
				setInstalledCoreLocales(installedList);
				const summary = Object.values(res.results || {});
				const newlyInstalled = summary.filter((s) => s === 'installed').length;
				onNotify(
					newlyInstalled > 0
						? t(
								`Berhasil memasang ${newlyInstalled} paket bahasa resmi WordPress Core.`,
								`Installed ${newlyInstalled} official WordPress Core language packs.`
							)
						: t(
								'Seluruh paket bahasa resmi WordPress Core yang tersedia sudah terpasang.',
								'All available official WordPress Core language packs are already installed.'
							)
				);
				if (domain === 'default') {
					loadCatalog('default', locale, false);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal memasang paket bahasa WordPress Core.', 'Failed to install WordPress Core language packs.'), 'err'))
			.finally(() => setInstallingPacks(false));
	};

	const loadCatalog = (targetDomain = domain, targetLocale = locale, rescan = false) => {
		if (!targetDomain) return;
		setLoading(true);
		setSaved(false);
		api.getGettextStrings(targetDomain, targetLocale, rescan)
			.then((res) => {
				setHeaders(res.headers || {});
				setEntries(Array.isArray(res.entries) ? res.entries : []);
				setSourcePath(res.source || '');
				setSourceMode(res.source_mode || '');
				if (rescan) {
					onNotify(
						t(
							`Pemindaian kode sumber selesai: ${(res.entries || []).length} string terdeteksi.`,
							`Source code scan complete: ${(res.entries || []).length} strings detected.`
						)
					);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal memuat katalog string.', 'Failed to load string catalog.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		if (domain && locale) {
			loadCatalog(domain, locale);
		}
	}, [domain, locale]);

	useEffect(() => {
		if (jobCompletedTick > 0 && domain && locale) {
			loadCatalog(domain, locale);
		}
	}, [jobCompletedTick]);

	const updateEntry = (originalIdx, value, clearFuzzy = true) => {
		setSaved(false);
		setEntries((prev) =>
			prev.map((item, idx) =>
				idx === originalIdx
					? {
							...item,
							translation: value,
							fuzzy: clearFuzzy ? false : Boolean(item.fuzzy),
						}
					: item
			)
		);
	};

	const updatePlural = (originalIdx, pluralIdx, value) => {
		setSaved(false);
		setEntries((prev) =>
			prev.map((item, idx) => {
				if (idx !== originalIdx) return item;
				const next = Array.isArray(item.translations) ? [...item.translations] : [];
				next[pluralIdx] = value;
				return { ...item, translations: next, fuzzy: false };
			})
		);
	};

	const saveAndCompile = () => {
		if (!domain) return;
		setSaving(true);
		api.saveGettextStrings({ domain, locale, entries, headers })
			.then((res) => {
				if (res.storage) setStorageStatus(res.storage);
				if (res.ok) {
					setSaved(true);
					onNotify(
						t(
							`Berhasil dikompilasi ke ${(res.files || []).length} berkas (.po, .mo, .json).`,
							`Compiled successfully to ${(res.files || []).length} files (.po, .mo, .json).`
						)
					);
				} else {
					const displayPath = res.storage?.display_path || storageStatus?.display_path || 'wp-content/uploads/multibasa/languages/';
					onNotify(
						res.error ||
							t(
								`Berkas gagal ditulis. Periksa izin & aturan proteksi untuk ${displayPath}.`,
								`Failed writing files. Check permissions and access protection for ${displayPath}.`
							),
						'err'
					);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal mengompilasi katalog.', 'Failed to compile catalog.'), 'err'))
			.finally(() => setSaving(false));
	};

	const startAiAutoTranslate = () => {
		if (!domain || !locale) return;
		setStartingAi(true);
		api.startGettextAiBatch(domain, locale)
			.then((res) => {
				if (res.ok && res.job) {
					window.dispatchEvent(new CustomEvent('mlbs:job-started', { detail: { job: res.job } }));
					onNotify(
						t(
							`Antrean AI string #${res.job.id} dimulai untuk domain ${domain}.`,
							`AI string job #${res.job.id} started for domain ${domain}.`
						)
					);
				} else if (res.ok && Number(res.translated || 0) > 0) {
					const rem = Number(res.remaining || 0);
					onNotify(
						rem > 0
							? t(
									`${res.translated} string berhasil diterjemahkan & dikompilasi (${rem} tersisa — klik lagi untuk batch berikutnya).`,
									`${res.translated} strings translated & compiled (${rem} remaining — click again for the next batch).`
								)
							: t(
									`Seluruh ${res.translated} string kosong pada domain ${domain} selesai diterjemahkan & dikompilasi.`,
									`All ${res.translated} missing strings for ${domain} have been translated & compiled.`
								)
					);
					loadCatalog(domain, locale, false);
				} else if (res.ok === false && res.error) {
					if (res.storage) setStorageStatus(res.storage);
					onNotify(res.error, 'err');
				} else {
					onNotify(t('Tidak ada string kosong yang perlu diterjemahkan pada domain ini.', 'No untranslated strings remaining for this domain.'));
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal memulai terjemahan AI batch.', 'Failed to start AI batch translation.'), 'err'))
			.finally(() => setStartingAi(false));
	};

	const indexedEntries = useMemo(() => {
		const q = search.trim().toLowerCase();
		return entries
			.map((entry, idx) => ({ entry, idx }))
			.filter(({ entry }) => {
				const isEmpty = entry.plural
					? !(entry.translations && entry.translations[0])
					: !String(entry.translation || '').trim();
				if (filter === 'missing' && !isEmpty) return false;
				if (filter === 'fuzzy' && !entry.fuzzy) return false;
				if (q) {
					const hay = `${entry.original || ''} ${entry.translation || ''} ${entry.context || ''}`.toLowerCase();
					if (!hay.includes(q)) return false;
				}
				return true;
			});
	}, [entries, filter, search]);

	const stats = useMemo(() => {
		let translated = 0;
		let fuzzy = 0;
		entries.forEach((e) => {
			if (e.fuzzy) fuzzy += 1;
			const ok = e.plural ? Boolean(e.translations && e.translations[0]) : Boolean(String(e.translation || '').trim());
			if (ok) translated += 1;
		});
		const pct = entries.length > 0 ? Math.round((translated / entries.length) * 100) : 0;
		return { total: entries.length, translated, missing: entries.length - translated, fuzzy, pct };
	}, [entries]);

	const filterOptions = [
		{ value: 'all', label: t('Semua', 'All'), accessory: <span className={ui.segmentCount}>{stats.total}</span> },
		{ value: 'missing', label: t('Belum', 'Missing'), accessory: <span className={ui.segmentCount}>{stats.missing}</span> },
		{ value: 'fuzzy', label: 'Fuzzy', accessory: <span className={ui.segmentCount}>{stats.fuzzy}</span> },
	];

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Terjemahan sistem, tema, dan plugin', 'Core, theme, and plugin strings')}</h2>
					<p className={ui.subtitle}>
						{t('Edit string WordPress Core, Tema, dan Plugin langsung di sini. Berkas dikompilasi ke', 'Edit WordPress Core, Theme, and Plugin strings directly. Files compile to')}{' '}
						<code className={ui.codeChip}>{storageStatus?.display_path || 'wp-content/uploads/multibasa/languages/'}</code>{' '}
						{t('agar aman saat update.', 'so overrides survive updates.')}
					</p>
				</div>
				<div className={ui.headerActions}>
					{canManage && domain === 'default' && (
						<Button variant="secondary" size="sm" loading={installingPacks} onClick={installCorePacks}>
							<Download size={14} strokeWidth={1.75} aria-hidden="true" />
							{t('Pasang paket WP', 'Install WP packs')}
						</Button>
					)}
					<Button
						variant="secondary"
						size="sm"
						disabled={!domain || loading}
						onClick={() => loadCatalog(domain, locale, true)}
					>
						<RefreshCw size={14} strokeWidth={1.75} aria-hidden="true" />
						{t('Pindai ulang', 'Rescan')}
					</Button>
					<Button
						variant="secondary"
						size="sm"
						loading={startingAi}
						disabled={!domain || loading || stats.missing === 0}
						onClick={startAiAutoTranslate}
					>
						<Sparkles size={14} strokeWidth={1.75} aria-hidden="true" />
						{t(`Terjemahkan kosong (${stats.missing})`, `AI translate (${stats.missing})`)}
					</Button>
					<Button
						size="sm"
						loading={saving}
						disabled={!domain || entries.length === 0}
						onClick={saveAndCompile}
					>
						{saved && <Check size={14} strokeWidth={1.75} aria-hidden="true" />}
						{saved ? t('Terkompilasi', 'Compiled') : t('Simpan dan kompilasi', 'Save and compile')}
					</Button>
				</div>
			</header>

			{storageStatus && (storageStatus.status === 'exposed' || !storageStatus.ok || !storageStatus.writable || !storageStatus.is_effectively_protected) && (
				<Alert
					tone="danger"
					title={
						storageStatus.status === 'exposed'
							? t('Direktori katalog bahasa dapat diunduh langsung via HTTP', 'Language catalog directory is directly accessible via HTTP')
							: t('Direktori katalog bahasa belum terverifikasi aman atau gagal ditulis', 'Language catalog storage is unverified or not writable')
					}
				>
					<div>
						<p style={{ margin: '0 0 8px' }}>
							{(storageStatus.errors && storageStatus.errors[0]) ||
								t(
									'Penulisan katalog baru dihentikan (fail-closed) hingga UPLOADS dipindahkan ke luar document root atau blokir HTTP langsung terverifikasi aktif.',
									'Saving new catalogs is halted (fail-closed) until UPLOADS is moved outside the document root or direct HTTP blocking is actively verified.'
								)}
						</p>
						{storageStatus.nginx_snippet && !storageStatus.outside_docroot && (
							<pre style={{ margin: '8px 0', padding: '8px 10px', borderRadius: '6px', overflowX: 'auto', fontSize: '12px' }}>
								<code>{storageStatus.nginx_snippet}</code>
							</pre>
						)}
						<Button variant="secondary" size="sm" loading={checkingStorage} onClick={() => verifyStorage(false)}>
							<RefreshCw size={13} strokeWidth={1.75} aria-hidden="true" />
							{t('Verifikasi & migrasi ulang', 'Verify & re-run migration')}
						</Button>
					</div>
				</Alert>
			)}

			{storageStatus?.legacy_protection?.exists && !storageStatus.legacy_protection.is_effectively_protected && (
				<Alert
					tone={storageStatus.legacy_protection.status === 'exposed' || storageStatus.legacy_protection.status === 'unsafe_path' ? 'danger' : 'warning'}
					title={
						storageStatus.legacy_protection.status === 'exposed'
							? t('Direktori lama multibasa-languages/ masih dapat diakses publik via HTTP!', 'Legacy multibasa-languages/ directory is directly accessible via HTTP!')
							: t('Direktori lama multibasa-languages/ belum terverifikasi aman', 'Legacy multibasa-languages/ directory could not be verified as protected')
					}
				>
					<div>
						<p style={{ margin: '0 0 8px' }}>
							{(storageStatus.legacy_protection.errors && storageStatus.legacy_protection.errors[0]) ||
								t(
									'Terapkan aturan blokir HTTP untuk folder lama multibasa-languages/, pindahkan katalog ke penyimpanan terlindungi (atau UPLOADS di luar document root), lalu hapus berkas lama yang terbuka setelah verifikasi checksum.',
									'Block direct HTTP access on legacy multibasa-languages/, migrate files into verified protected storage (or move UPLOADS outside document root), and delete exposed legacy files once verified.'
								)}
						</p>
						{storageStatus.legacy_protection.nginx_snippet && !storageStatus.legacy_protection.outside_docroot && (
							<pre style={{ margin: '8px 0', padding: '8px 10px', borderRadius: '6px', overflowX: 'auto', fontSize: '12px' }}>
								<code>{storageStatus.legacy_protection.nginx_snippet}</code>
							</pre>
						)}
						<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
							<Button variant="secondary" size="sm" loading={checkingStorage} onClick={() => verifyStorage(false)}>
								<RefreshCw size={13} strokeWidth={1.75} aria-hidden="true" />
								{t('Verifikasi ulang proteksi legacy', 'Re-verify legacy protection')}
							</Button>
							{storageStatus.can_migrate_to_protected && (
								<Button size="sm" loading={checkingStorage} onClick={() => verifyStorage(true)}>
									{t('Migrasi Sekarang ke Penyimpanan Terlindungi', 'Migrate Now to Protected Storage')}
								</Button>
							)}
						</div>
					</div>
				</Alert>
			)}

			{storageStatus?.migration && ['partial', 'failed', 'legacy_unprotected'].includes(storageStatus.migration.status) && (
				<Alert
					tone="warning"
					title={t('Migrasi katalog lama multibasa-languages/ memerlukan perhatian', 'Legacy multibasa-languages/ migration needs attention')}
				>
					<div>
						<p style={{ margin: '0 0 8px' }}>
							{t(
								`${storageStatus.migration.failed_count || 0} berkas gagal diverifikasi saat disalin ke ${storageStatus.display_path || 'wp-content/uploads/multibasa/languages/'}. Berkas lama Anda tetap aman dan tidak dihapus.`,
								`${storageStatus.migration.failed_count || 0} file(s) failed verification when copying to ${storageStatus.display_path || 'wp-content/uploads/multibasa/languages/'}. Legacy files remain preserved safely.`
							)}
						</p>
						{Array.isArray(storageStatus.migration.errors) && storageStatus.migration.errors.length > 0 && (
							<ul style={{ margin: '0 0 10px', paddingInlineStart: '18px', fontSize: '12px' }}>
								{storageStatus.migration.errors.slice(0, 5).map((errText, idx) => (
									<li key={idx}>{errText}</li>
								))}
							</ul>
						)}
						<Button variant="secondary" size="sm" loading={checkingStorage} onClick={() => verifyStorage(false)}>
							<RefreshCw size={13} strokeWidth={1.75} aria-hidden="true" />
							{t('Jalankan ulang migrasi', 'Retry migration')}
						</Button>
					</div>
				</Alert>
			)}

			<section className={ui.surfaceCard} aria-label={t('Editor katalog string', 'String catalog editor')}>
				<div className={ui.toolbar}>
					<div className={ui.toolbarGroup}>
						<select
							className={`${ui.select} ${ui.selectCompact}`}
							aria-label={t('Pilih domain teks', 'Select text domain')}
							value={domain}
							onChange={(e) => setDomain(e.target.value)}
						>
							{domains.length === 0 && <option value="">{t('Memindai domain...', 'Scanning domains...')}</option>}
							{domains.map((d) => (
								<option key={`${d.type}-${d.slug}`} value={d.domain}>
									[{d.type === 'core' ? t('Sistem', 'Core') : d.type === 'theme' ? t('Tema', 'Theme') : 'Plugin'}
									{d.is_active ? t(', Aktif', ', Active') : ''}] {d.name} ({d.domain})
								</option>
							))}
						</select>

						<select
							className={`${ui.select} ${ui.selectCompact}`}
							aria-label={t('Pilih bahasa target', 'Select target language')}
							value={locale}
							onChange={(e) => setLocale(e.target.value)}
						>
							{locales.map((loc) => (
								<option key={loc} value={loc}>
									{catalog?.[loc]?.native || loc} ({loc})
								</option>
							))}
						</select>

						<SegmentedControl
							label={t('Filter status string', 'Filter string status')}
							options={filterOptions}
							value={filter}
							onValueChange={setFilter}
						/>
					</div>

					<div className={ui.searchWrap}>
						<SearchField
							label={t('Cari teks string', 'Search strings')}
							placeholder={t('Cari teks string...', 'Search strings...')}
							value={search}
							onValueChange={setSearch}
						/>
					</div>
				</div>

				{sourcePath && !loading && (
					<div className={ui.surfaceHead}>
						<div className={ui.surfaceTitleGroup}>
							<span className={ui.surfaceMeta}>
								{t('Sumber katalog:', 'Catalog source:')}{' '}
								{sourceMode === 'source_scan' ? (
									t('Ekstraksi langsung dari kode sumber PHP/JSON', 'Live extraction from PHP/JSON source code')
								) : (
									<code className={ui.mono}>{sourcePath}</code>
								)}
								{domain === 'default' &&
									t(
										`, paket WP Core terpasang: ${installedCoreLocales.length} bahasa`,
										`, installed WP Core packs: ${installedCoreLocales.length} languages`
									)}
							</span>
						</div>
						<div className={ui.progressWrap}>
							<Progress
								value={stats.pct}
								label={t(`${stats.translated} dari ${stats.total} diterjemahkan`, `${stats.translated} of ${stats.total} translated`)}
								showValue
							/>
						</div>
					</div>
				)}

				{loading ? (
					<div className={ui.skeletonBody}>
						<Skeleton lines={5} label={t('Memindai string dari tema atau plugin', 'Scanning strings from theme or plugin')} />
					</div>
				) : entries.length === 0 ? (
					<div className={ui.emptyWrap}>
						<EmptyState
							icon={<Languages size={24} strokeWidth={1.75} />}
							title={t('Tidak ada string gettext ditemukan', 'No gettext strings found')}
							description={t(
								'Domain ini belum memiliki berkas .pot/.po atau string terdeteksi. Pindai ulang berkas PHP sumbernya untuk mengekstrak string.',
								'This domain has no detected strings yet. Rescan its PHP source files to extract translatable strings.'
							)}
							action={
								<Button variant="secondary" size="sm" onClick={() => loadCatalog(domain, locale, true)}>
									{t('Pindai ulang sumber', 'Rescan source')}
								</Button>
							}
						/>
					</div>
				) : (
					<>
						<div className={ui.gettextTableWrap}>
							<table className={ui.gettextTable}>
								<thead>
									<tr>
										<th style={{ width: '44%' }}>{t('Teks asli', 'Source text')}</th>
										<th style={{ width: '46%' }}>{t(`Terjemahan (${locale})`, `Translation (${locale})`)}</th>
										<th style={{ width: '10%' }}>{t('Status', 'Status')}</th>
									</tr>
								</thead>
								<tbody>
									{indexedEntries.slice(0, 150).map(({ entry, idx }) => {
										const hasVal = entry.plural
											? Boolean(entry.translations && entry.translations[0])
											: Boolean(String(entry.translation || '').trim());
										return (
											<tr key={idx}>
												<td>
													<div className={ui.stackSm}>
														<div style={{ lineHeight: 1.5, wordBreak: 'break-word' }}>
															<HighlightPlaceholders text={entry.original} />
														</div>
														{entry.plural && (
															<div className={ui.surfaceMeta}>
																{t('Jamak:', 'Plural:')} <HighlightPlaceholders text={entry.plural} />
															</div>
														)}
														{entry.context && (
															<div>
																<Badge tone="neutral" size="sm">
																	ctx: {entry.context}
																</Badge>
															</div>
														)}
													</div>
												</td>
												<td>
													{entry.plural ? (
														<div className={ui.stackSm}>
															<input
																type="text"
																className={ui.gettextInput}
																placeholder={t('Bentuk tunggal [0]', 'Singular [0]')}
																value={entry.translations?.[0] || ''}
																onChange={(e) => updatePlural(idx, 0, e.target.value)}
															/>
															<input
																type="text"
																className={ui.gettextInput}
																placeholder={t('Bentuk jamak [1]', 'Plural [1]')}
																value={entry.translations?.[1] || ''}
																onChange={(e) => updatePlural(idx, 1, e.target.value)}
															/>
														</div>
													) : (
														<textarea
															className={ui.gettextInput}
															rows={entry.original.length > 75 ? 3 : 1}
															placeholder={t('Tulis terjemahan...', 'Enter translation...')}
															value={entry.translation || ''}
															onChange={(e) => updateEntry(idx, e.target.value)}
														/>
													)}
												</td>
												<td>
													{entry.fuzzy ? (
														<Badge tone="warning" size="sm" dot>
															Fuzzy
														</Badge>
													) : hasVal ? (
														<Badge tone="success" size="sm" dot>
															{t('Siap', 'Ready')}
														</Badge>
													) : (
														<Badge tone="neutral" size="sm" dot>
															{t('Kosong', 'Empty')}
														</Badge>
													)}
												</td>
											</tr>
										);
									})}
								</tbody>
							</table>
						</div>
						{indexedEntries.length > 150 && (
							<div className={ui.surfaceFooter}>
								<span className={ui.surfaceMeta}>
									{t(
										`Menampilkan 150 dari ${indexedEntries.length} string. Gunakan pencarian untuk menyaring string tertentu.`,
										`Showing 150 of ${indexedEntries.length} strings. Use search to filter specific entries.`
									)}
								</span>
							</div>
						)}
					</>
				)}
			</section>
		</div>
	);
}
