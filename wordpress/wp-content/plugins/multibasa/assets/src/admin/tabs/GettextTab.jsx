import { useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';

/**
 * Highlight printf / WordPress placeholders (%s, %1$d, %2$s) in monospace inline badges.
 */
function HighlightPlaceholders({ text }) {
	const parts = String(text || '').split(/(%(?:\d+\$)?[sdfu%])/g);
	return (
		<>
			{parts.map((part, idx) =>
				/^%(?:\d+\$)?[sdfu%]$/.test(part) ? (
					<code
						key={idx}
						className="mlbs-mono"
						style={{
							background: 'var(--ui-accent-soft)',
							color: 'var(--ui-accent)',
							padding: '1px 5px',
							borderRadius: '4px',
							border: '1px solid var(--ui-accent-border)',
						}}
					>
						{part}
					</code>
				) : (
					<span key={idx}>{part}</span>
				)
			)}
		</>
	);
}

export default function GettextTab({ settings, catalog, uiLang = 'id', onNotify }) {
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
	const [filter, setFilter] = useState('all'); // all | missing | fuzzy
	const [search, setSearch] = useState('');

	const [headers, setHeaders] = useState({});
	const [entries, setEntries] = useState([]);
	const [sourcePath, setSourcePath] = useState('');
	const [sourceMode, setSourceMode] = useState('');
	const [loading, setLoading] = useState(false);
	const [saving, setSaving] = useState(false);

	const [aiJob, setAiJob] = useState(null);
	const pollRef = useRef(null);

	useEffect(() => {
		api.listGettextDomains()
			.then((res) => {
				const list = res.domains || [];
				setDomains(list);
				setInstalledCoreLocales(res.installed_core_locales || []);
				if (list.length > 0 && !domain) {
					const preferred = list.find((d) => d.is_active) || list[0];
					setDomain(preferred.domain);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal memindai sistem, tema & plugin.', 'Failed to scan core, themes & plugins.'), 'err'));
	}, []);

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
		if (!aiJob || ['completed', 'failed', 'cancelled', 'paused'].includes(aiJob.status)) {
			if (pollRef.current) clearInterval(pollRef.current);
			return;
		}
		pollRef.current = setInterval(() => {
			api.tickJob(aiJob.id)
				.then((res) => {
					if (res.job) {
						setAiJob(res.job);
						if (res.job.status === 'completed') {
							onNotify(
								t(
									'Terjemahan otomatis string selesai dan dikompilasi ke .mo + .l10n.php.',
									'Automatic string translation completed and compiled to .mo + .l10n.php.'
								)
							);
							loadCatalog(domain, locale);
						}
					}
				})
				.catch(() => {});
		}, 2500);
		return () => clearInterval(pollRef.current);
	}, [aiJob?.id, aiJob?.status]);

	const updateEntry = (originalIdx, value, clearFuzzy = true) => {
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
				if (res.ok) {
					onNotify(
						t(
							`Berhasil dikompilasi ke ${(res.files || []).length} berkas (.po, .mo, .l10n.php, .json).`,
							`Compiled successfully to ${(res.files || []).length} files (.po, .mo, .l10n.php, .json).`
						)
					);
				} else {
					onNotify(
						t(
							'Sebagian berkas gagal ditulis. Periksa izin direktori wp-content/languages/multibasa/.',
							'Some files failed to write. Check permissions for wp-content/languages/multibasa/.'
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
		api.startGettextAiBatch(domain, locale)
			.then((res) => {
				if (res.ok && res.job) {
					setAiJob(res.job);
					onNotify(
						t(
							`Antrean AI string #${res.job.id} dimulai untuk domain ${domain}.`,
							`AI string job #${res.job.id} started for domain ${domain}.`
						)
					);
				} else {
					onNotify(t('Tidak ada string kosong yang perlu diterjemahkan pada domain ini.', 'No untranslated strings remaining for this domain.'));
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal memulai terjemahan AI batch.', 'Failed to start AI batch translation.'), 'err'));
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
		return { total: entries.length, translated, missing: entries.length - translated, fuzzy };
	}, [entries]);

	const pct = aiJob && aiJob.total_items > 0 ? Math.round((aiJob.processed_items / aiJob.total_items) * 100) : 0;

	return (
		<>
			{aiJob && (
				<div className="mlbs-card">
					<div className="mlbs-card-head">
						<div>
							<h2 className="mlbs-card-title">
								{t('Terjemahan AI String', 'AI String Translation')} <span className="mlbs-mono">#{aiJob.id}</span> ({domain} · {locale})
							</h2>
							<p className="mlbs-card-desc mlbs-num">
								{aiJob.processed_items} / {aiJob.total_items} {t('batch selesai', 'batches done')} ({pct}%) · Status: <strong>{aiJob.status}</strong>
							</p>
						</div>
					</div>
					<div className="mlbs-progress">
						<div className="mlbs-progress-fill" style={{ width: `${pct}%` }} />
					</div>
				</div>
			)}

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Terjemahan Sistem, Tema & Plugin', 'Core, Theme & Plugin Strings')}</h2>
						<p className="mlbs-card-desc">
							{t(
								'Edit string teks antarmuka WordPress Core, Tema, dan Plugin langsung di WordPress. Berkas dikompilasi ke direktori aman',
								'Edit WordPress Core, Theme, and Plugin UI strings directly in WordPress. Files compile to the safe directory'
							)}{' '}
							<code className="mlbs-mono">wp-content/languages/multibasa/</code>{' '}
							{t('sehingga tidak hilang saat update.', 'so overrides survive updates.')}
						</p>
					</div>
					<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
						{domain === 'default' && (
							<button
								type="button"
								className="mlbs-btn"
								disabled={installingPacks}
								onClick={installCorePacks}
							>
								{installingPacks ? t('Memasang Paket WP...', 'Installing WP Packs...') : t('Pasang Paket Bahasa WP', 'Install WP Language Packs')}
							</button>
						)}
						<button
							type="button"
							className="mlbs-btn"
							disabled={!domain || loading}
							onClick={() => loadCatalog(domain, locale, true)}
						>
							{t('Pindai Ulang Sumber', 'Rescan Source')}
						</button>
						<button
							type="button"
							className="mlbs-btn"
							disabled={!domain || loading || stats.missing === 0}
							onClick={startAiAutoTranslate}
						>
							{t(`Terjemahkan Kosong via AI (${stats.missing})`, `AI Translate Missing (${stats.missing})`)}
						</button>
						<button
							type="button"
							className="mlbs-btn mlbs-btn-primary"
							disabled={!domain || saving || entries.length === 0}
							onClick={saveAndCompile}
						>
							{saving ? t('Mengompilasi...', 'Compiling...') : t('Simpan & Kompilasi', 'Save & Compile')}
						</button>
					</div>
				</div>

				<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: '14px', alignItems: 'center' }}>
					<select
						className="mlbs-select"
						style={{ maxWidth: '310px' }}
						value={domain}
						onChange={(e) => setDomain(e.target.value)}
					>
						{domains.length === 0 && <option value="">{t('Memindai domain...', 'Scanning domains...')}</option>}
						{domains.map((d) => (
							<option key={`${d.type}-${d.slug}`} value={d.domain}>
								[
								{d.type === 'core' ? t('Sistem', 'Core') : d.type === 'theme' ? t('Tema', 'Theme') : 'Plugin'}
								{d.is_active ? t(' · Aktif', ' · Active') : ''}] {d.name} ({d.domain})
							</option>
						))}
					</select>

					<select
						className="mlbs-select"
						style={{ maxWidth: '190px' }}
						value={locale}
						onChange={(e) => setLocale(e.target.value)}
					>
						{locales.map((loc) => (
							<option key={loc} value={loc}>
								{catalog?.[loc]?.native || loc} ({loc})
							</option>
						))}
					</select>

					<select
						className="mlbs-select"
						style={{ maxWidth: '170px' }}
						value={filter}
						onChange={(e) => setFilter(e.target.value)}
					>
						<option value="all">{t(`Semua (${stats.total})`, `All (${stats.total})`)}</option>
						<option value="missing">{t(`Belum (${stats.missing})`, `Missing (${stats.missing})`)}</option>
						<option value="fuzzy">Fuzzy ({stats.fuzzy})</option>
					</select>

					<input
						type="search"
						className="mlbs-input"
						style={{ maxWidth: '220px' }}
						placeholder={t('Cari teks string...', 'Search strings...')}
						value={search}
						onChange={(e) => setSearch(e.target.value)}
					/>
				</div>

				{sourcePath && (
					<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)', marginBottom: '12px' }}>
						{t('Sumber katalog:', 'Catalog source:')}{' '}
						{sourceMode === 'source_scan' ? (
							<strong>{t('Ekstraksi langsung dari kode sumber PHP/JSON', 'Live extraction from PHP/JSON source code')}</strong>
						) : (
							<code className="mlbs-mono">{sourcePath}</code>
						)}{' '}
						·{' '}
						<span className="mlbs-num">
							{stats.translated}/{stats.total} {t('diterjemahkan', 'translated')}
						</span>
						{domain === 'default' && (
							<>
								{' · '}
								<span className="mlbs-num">
									{t('Paket WP Core terpasang:', 'Installed WP Core packs:')} <strong>{installedCoreLocales.length}</strong>{' '}
									{t('bahasa', 'languages')}
								</span>
							</>
						)}
					</div>
				)}

				{loading ? (
					<p className="mlbs-card-desc">{t('Memindai string dari tema/plugin...', 'Scanning strings from theme/plugin...')}</p>
				) : entries.length === 0 ? (
					<p className="mlbs-card-desc">
						{t('Tidak ditemukan string', 'No translatable')} <code className="mlbs-mono">gettext</code>{' '}
						{t(
							'yang dapat diterjemahkan pada tema/plugin ini. Klik Pindai Ulang Sumber untuk memeriksa ulang berkas PHP-nya.',
							'strings found for this theme/plugin. Click Rescan Source to inspect its PHP source files.'
						)}
					</p>
				) : (
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th style={{ width: '44%' }}>{t('Teks Asli (Source)', 'Source Text')}</th>
									<th style={{ width: '46%' }}>{t(`Terjemahan (${locale})`, `Translation (${locale})`)}</th>
									<th style={{ width: '10%' }}>Status</th>
								</tr>
							</thead>
							<tbody>
								{indexedEntries.slice(0, 150).map(({ entry, idx }) => {
									const hasVal = entry.plural
										? Boolean(entry.translations && entry.translations[0])
										: Boolean(String(entry.translation || '').trim());
									return (
										<tr key={idx}>
											<td style={{ verticalAlign: 'top' }}>
												<div style={{ fontSize: '13px', lineHeight: 1.5, wordBreak: 'break-word' }}>
													<HighlightPlaceholders text={entry.original} />
												</div>
												{entry.plural && (
													<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)', marginTop: '4px' }}>
														{t('Jamak:', 'Plural:')} <HighlightPlaceholders text={entry.plural} />
													</div>
												)}
												{entry.context && (
													<div style={{ marginTop: '4px' }}>
														<span className="mlbs-badge mlbs-mono">ctx: {entry.context}</span>
													</div>
												)}
											</td>
											<td style={{ verticalAlign: 'top' }}>
												{entry.plural ? (
													<div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
														<input
															type="text"
															className="mlbs-input"
															style={{ maxWidth: '100%' }}
															placeholder={t('Bentuk tunggal [0]', 'Singular [0]')}
															value={entry.translations?.[0] || ''}
															onChange={(e) => updatePlural(idx, 0, e.target.value)}
														/>
														<input
															type="text"
															className="mlbs-input"
															style={{ maxWidth: '100%' }}
															placeholder={t('Bentuk jamak [1]', 'Plural [1]')}
															value={entry.translations?.[1] || ''}
															onChange={(e) => updatePlural(idx, 1, e.target.value)}
														/>
													</div>
												) : (
													<textarea
														className="mlbs-textarea"
														style={{ maxWidth: '100%' }}
														rows={entry.original.length > 75 ? 3 : 1}
														placeholder={t('Tulis terjemahan...', 'Enter translation...')}
														value={entry.translation || ''}
														onChange={(e) => updateEntry(idx, e.target.value)}
													/>
												)}
											</td>
											<td style={{ verticalAlign: 'top' }}>
												{entry.fuzzy ? (
													<span className="mlbs-badge is-warn">Fuzzy</span>
												) : hasVal ? (
													<span className="mlbs-badge is-ok">{t('Siap', 'Ready')}</span>
												) : (
													<span className="mlbs-badge">{t('Kosong', 'Empty')}</span>
												)}
											</td>
										</tr>
									);
								})}
							</tbody>
						</table>
					</div>
				)}
				{indexedEntries.length > 150 && (
					<p className="mlbs-row-help" style={{ marginTop: '10px' }}>
						{t('Menampilkan 150 dari', 'Showing 150 of')} <span className="mlbs-num">{indexedEntries.length}</span>{' '}
						{t('string. Gunakan kotak pencarian untuk menyaring string tertentu.', 'strings. Use the search box to filter specific strings.')}
					</p>
				)}
			</div>
		</>
	);
}
