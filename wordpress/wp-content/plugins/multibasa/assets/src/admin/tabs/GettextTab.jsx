import { useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { api } from '../api/client';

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

export default function GettextTab({ settings, catalog, isProBuild, onNotify }) {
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

	// Pro AI auto-translate batch job state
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
			.catch((e) => onNotify(e.message || 'Gagal memindai sistem, tema & plugin.', 'err'));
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
						? `Berhasil memasang ${newlyInstalled} paket bahasa resmi WordPress Core.`
						: 'Seluruh paket bahasa resmi WordPress Core yang tersedia sudah terpasang.'
				);
				if (domain === 'default') {
					loadCatalog('default', locale, false);
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal memasang paket bahasa WordPress Core.', 'err'))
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
					onNotify(`Pemindaian kode sumber selesai: ${(res.entries || []).length} string terdeteksi.`);
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal memuat katalog string.', 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		if (domain && locale) {
			loadCatalog(domain, locale);
		}
	}, [domain, locale]);

	// Poll Pro AI gettext batch job if active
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
							onNotify('Terjemahan otomatis string selesai dan dikompilasi ke .mo + .l10n.php.');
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
					onNotify(`Berhasil dikompilasi ke ${(res.files || []).length} berkas (.po, .mo, .l10n.php, .json).`);
				} else {
					onNotify('Sebagian berkas gagal ditulis. Periksa izin direktori wp-content/languages/multibasa/.', 'err');
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal mengompilasi katalog.', 'err'))
			.finally(() => setSaving(false));
	};

	const startAiAutoTranslate = () => {
		if (!domain || !locale) return;
		api.startGettextAiBatch(domain, locale)
			.then((res) => {
				if (res.ok && res.job) {
					setAiJob(res.job);
					onNotify(`Antrean AI string #${res.job.id} dimulai untuk domain ${domain}.`);
				} else {
					onNotify('Tidak ada string kosong yang perlu diterjemahkan pada domain ini.');
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal memulai terjemahan AI batch.', 'err'));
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
								Terjemahan AI String <span className="mlbs-mono">#{aiJob.id}</span> ({domain} · {locale})
							</h2>
							<p className="mlbs-card-desc mlbs-num">
								{aiJob.processed_items} / {aiJob.total_items} batch selesai ({pct}%) · Status: <strong>{aiJob.status}</strong>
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
						<h2 className="mlbs-card-title">Terjemahan Sistem, Tema &amp; Plugin</h2>
						<p className="mlbs-card-desc">
							Edit string teks antarmuka WordPress Core, Tema, dan Plugin langsung di WordPress. Berkas dikompilasi ke direktori aman{' '}
							<code className="mlbs-mono">wp-content/languages/multibasa/</code> sehingga tidak hilang saat update.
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
								{installingPacks ? 'Memasang Paket WP...' : 'Pasang Paket Bahasa WP'}
							</button>
						)}
						<button
							type="button"
							className="mlbs-btn"
							disabled={!domain || loading}
							onClick={() => loadCatalog(domain, locale, true)}
						>
							Pindai Ulang Sumber
						</button>
						{isProBuild && (
							<button
								type="button"
								className="mlbs-btn"
								disabled={!domain || loading || stats.missing === 0}
								onClick={startAiAutoTranslate}
							>
								Terjemahkan Kosong via AI ({stats.missing})
							</button>
						)}
						<button
							type="button"
							className="mlbs-btn mlbs-btn-primary"
							disabled={!domain || saving || entries.length === 0}
							onClick={saveAndCompile}
						>
							{saving ? 'Mengompilasi...' : 'Simpan & Kompilasi'}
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
						{domains.length === 0 && <option value="">Memindai domain...</option>}
						{domains.map((d) => (
							<option key={`${d.type}-${d.slug}`} value={d.domain}>
								[{d.type === 'core' ? 'Sistem' : d.type === 'theme' ? 'Tema' : 'Plugin'}{d.is_active ? ' · Aktif' : ''}] {d.name} ({d.domain})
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
						<option value="all">Semua ({stats.total})</option>
						<option value="missing">Belum ({stats.missing})</option>
						<option value="fuzzy">Fuzzy ({stats.fuzzy})</option>
					</select>

					<input
						type="search"
						className="mlbs-input"
						style={{ maxWidth: '220px' }}
						placeholder="Cari teks string..."
						value={search}
						onChange={(e) => setSearch(e.target.value)}
					/>
				</div>

				{sourcePath && (
					<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)', marginBottom: '12px' }}>
						Sumber katalog:{' '}
						{sourceMode === 'source_scan' ? (
							<strong>Ekstraksi langsung dari kode sumber PHP/JSON</strong>
						) : (
							<code className="mlbs-mono">{sourcePath}</code>
						)}{' '}
						·{' '}
						<span className="mlbs-num">
							{stats.translated}/{stats.total} diterjemahkan
						</span>
						{domain === 'default' && (
							<>
								{' · '}
								<span className="mlbs-num">
									Paket WP Core terpasang: <strong>{installedCoreLocales.length}</strong> bahasa
								</span>
							</>
						)}
					</div>
				)}

				{loading ? (
					<p className="mlbs-card-desc">Memindai string dari tema/plugin...</p>
				) : entries.length === 0 ? (
					<p className="mlbs-card-desc">
						Tidak ditemukan string <code className="mlbs-mono">gettext</code> yang dapat diterjemahkan pada tema/plugin ini. Klik <strong>Pindai Ulang Sumber</strong> untuk memeriksa ulang berkas PHP-nya.
					</p>
				) : (
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th style={{ width: '44%' }}>Teks Asli (Source)</th>
									<th style={{ width: '46%' }}>Terjemahan ({locale})</th>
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
														Jamak: <HighlightPlaceholders text={entry.plural} />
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
															placeholder="Bentuk tunggal [0]"
															value={entry.translations?.[0] || ''}
															onChange={(e) => updatePlural(idx, 0, e.target.value)}
														/>
														<input
															type="text"
															className="mlbs-input"
															style={{ maxWidth: '100%' }}
															placeholder="Bentuk jamak [1]"
															value={entry.translations?.[1] || ''}
															onChange={(e) => updatePlural(idx, 1, e.target.value)}
														/>
													</div>
												) : (
													<textarea
														className="mlbs-textarea"
														style={{ maxWidth: '100%' }}
														rows={entry.original.length > 75 ? 3 : 1}
														placeholder="Tulis terjemahan..."
														value={entry.translation || ''}
														onChange={(e) => updateEntry(idx, e.target.value)}
													/>
												)}
											</td>
											<td style={{ verticalAlign: 'top' }}>
												{entry.fuzzy ? (
													<span className="mlbs-badge is-warn">Fuzzy</span>
												) : hasVal ? (
													<span className="mlbs-badge is-ok">Siap</span>
												) : (
													<span className="mlbs-badge">Kosong</span>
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
						Menampilkan 150 dari <span className="mlbs-num">{indexedEntries.length}</span> string. Gunakan kotak pencarian untuk menyaring string tertentu.
					</p>
				)}
			</div>
		</>
	);
}
