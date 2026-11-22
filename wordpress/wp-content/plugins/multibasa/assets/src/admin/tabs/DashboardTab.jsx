import { useEffect, useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';

const JOB_TYPE_LABELS = {
	id: {
		posts: 'Konten & Halaman',
		woocommerce: 'Produk WooCommerce',
		terms: 'Kategori & Tag',
		menus: 'Menu Navigasi',
		media: 'Media',
		site: 'Identitas Situs',
		slugs: 'Slug URL',
		seo: 'SEO & Meta',
		comments: 'Komentar',
		users: 'Profil Penulis',
		archives: 'Arsip',
		gettext: 'Tema & Plugin',
	},
	en: {
		posts: 'Posts & Pages',
		woocommerce: 'WooCommerce Products',
		terms: 'Categories & Tags',
		menus: 'Navigation Menus',
		media: 'Media',
		site: 'Site Identity',
		slugs: 'URL Slugs',
		seo: 'SEO & Meta',
		comments: 'Comments',
		users: 'Author Profiles',
		archives: 'Archives',
		gettext: 'Theme & Plugins',
	},
};

const PROVIDER_LABELS = {
	gemini: 'Google Gemini',
	deepl: 'DeepL',
	openai: 'OpenAI',
	libretranslate: 'LibreTranslate',
};

export default function DashboardTab({
	settings,
	flagsUrl = '',
	uiLang = 'id',
	jobCompletedTick = 0,
	onTrackJob,
	onSettingsUpdated,
	onNavigate,
	onNotify,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const numLocale = uiLang === 'en' ? 'en-US' : 'id-ID';
	const [stats, setStats] = useState(null);
	const [loading, setLoading] = useState(true);
	const [testingAi, setTestingAi] = useState(false);
	const [flushingPerma, setFlushingPerma] = useState(false);
	const [retryingId, setRetryingId] = useState(0);
	const [clearingJobs, setClearingJobs] = useState(false);
	const [activityTab, setActivityTab] = useState('jobs'); // jobs | logs

	const load = () => {
		setLoading(true);
		api.getStats()
			.then(setStats)
			.catch((e) => onNotify(e.message || t('Gagal memuat ringkasan.', 'Failed to load overview.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(load, [jobCompletedTick]);

	const dismissOnboarding = () => {
		api.saveSettings({ onboarding_dismissed: true })
			.then((res) => {
				if (res?.settings) {
					onSettingsUpdated?.(res.settings);
				}
				setStats((prev) => (prev ? { ...prev, onboarding: { ...prev.onboarding, dismissed: true } } : prev));
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan status panduan.', 'Failed to dismiss onboarding.'), 'err'));
	};

	const runQuickAiTest = () => {
		const provider = stats?.system_health?.provider || settings?.provider || 'gemini';
		setTestingAi(true);
		api.testProvider(provider)
			.then((res) => {
				onNotify(
					res.message || (res.ok ? t('Koneksi AI berhasil.', 'AI connection succeeded.') : t('Koneksi AI gagal.', 'AI connection failed.')),
					res.ok ? 'ok' : 'err'
				);
				load();
			})
			.catch((e) => onNotify(e.message || t('Gagal menguji koneksi AI.', 'Failed to test AI connection.'), 'err'))
			.finally(() => setTestingAi(false));
	};

	const runFlushPermalinks = () => {
		setFlushingPerma(true);
		api.flushPermalinks()
			.then((res) => {
				onNotify(res.message || t('Permalink berhasil disegarkan.', 'Permalinks flushed successfully.'));
				load();
			})
			.catch((e) => onNotify(e.message || t('Gagal menyegarkan permalink.', 'Failed to flush permalinks.'), 'err'))
			.finally(() => setFlushingPerma(false));
	};

	const handleRetryJob = (jobId) => {
		setRetryingId(jobId);
		api.retryJob(jobId)
			.then((res) => {
				if (res.job) {
					onTrackJob?.(res.job);
					onNotify(t(`Antrean #${res.job.id} dimulai untuk mencoba ulang #${jobId}.`, `Queue #${res.job.id} started to retry #${jobId}.`));
					load();
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal mengulang antrean.', 'Failed to retry job.'), 'err'))
			.finally(() => setRetryingId(0));
	};

	const handleClearHistory = () => {
		setClearingJobs(true);
		api.clearJobHistory()
			.then((res) => {
				onNotify(
					t(
						`${res.deleted || 0} riwayat antrean dibersihkan.`,
						`Cleared ${res.deleted || 0} finished queue entries.`
					)
				);
				load();
			})
			.catch((e) => onNotify(e.message || t('Gagal membersihkan riwayat.', 'Failed to clear history.'), 'err'))
			.finally(() => setClearingJobs(false));
	};

	const renderJobType = (type) => {
		const map = JOB_TYPE_LABELS[uiLang] || JOB_TYPE_LABELS.id;
		return map[type] || type;
	};

	const renderJobStatus = (job) => {
		const failed = Number(job.failed_items || 0);
		if (job.status === 'completed' && failed > 0) {
			return (
				<span className="mlbs-status-inline is-warn">
					<span className="mlbs-dot" aria-hidden="true" />
					{t(`Parsial (${failed} gagal)`, `Partial (${failed} failed)`)}
				</span>
			);
		}
		if (job.status === 'completed') {
			return (
				<span className="mlbs-status-inline is-ok">
					<span className="mlbs-dot" aria-hidden="true" />
					{t('Selesai', 'Done')}
				</span>
			);
		}
		if (job.status === 'failed') {
			return (
				<span className="mlbs-status-inline is-err">
					<span className="mlbs-dot" aria-hidden="true" />
					{t('Gagal', 'Failed')}
				</span>
			);
		}
		if (job.status === 'cancelled') {
			return (
				<span className="mlbs-status-inline">
					<span className="mlbs-dot" aria-hidden="true" />
					{t('Dibatalkan', 'Cancelled')}
				</span>
			);
		}
		if (job.status === 'paused') {
			return (
				<span className="mlbs-status-inline is-warn">
					<span className="mlbs-dot" aria-hidden="true" />
					{t('Dijeda', 'Paused')}
				</span>
			);
		}
		return (
			<span className="mlbs-status-inline is-warn">
				<span className="mlbs-dot" aria-hidden="true" />
				{job.status === 'running' ? t('Berjalan', 'Running') : t('Menunggu', 'Queued')}
			</span>
		);
	};

	if (loading || !stats) {
		return (
			<div className="mlbs-card">
				<p className="mlbs-card-desc">{t('Memuat ringkasan MultiBasa...', 'Loading MultiBasa overview...')}</p>
			</div>
		);
	}

	const ob = stats.onboarding || {};
	const showOnboarding = !ob.dismissed && !(ob.step_languages && ob.step_provider && ob.step_translation);
	const health = stats.system_health || {};
	const coverage = Array.isArray(stats.language_coverage) ? stats.language_coverage : [];
	const recentJobs = Array.isArray(stats.recent_jobs) ? stats.recent_jobs : [];
	const recentLogs = Array.isArray(stats.recent_logs) ? stats.recent_logs : [];
	const outdatedTotal = Number(stats.outdated_total || 0);
	const reqErrors = Number(stats.usage?.requests_error || 0);
	const hasFinishedJobs = recentJobs.some((j) => ['completed', 'failed', 'cancelled'].includes(j.status));
	const providerName = PROVIDER_LABELS[health.provider] || health.provider || 'AI';
	const packsComplete = (health.core_packs_needed || 0) === 0 || (health.core_packs_installed || 0) >= (health.core_packs_needed || 0);

	return (
		<div className="mlbs-ov">
			{/* 1. Flat Editorial Page Header (Zero Card Wrapper) */}
			<div className="mlbs-ov-header">
				<div>
					<h2 className="mlbs-ov-title">{t('Ringkasan', 'Overview')}</h2>
					<p className="mlbs-ov-sub">
						{outdatedTotal > 0
							? t(
									`${outdatedTotal} terjemahan perlu diperbarui karena konten sumber berubah.`,
									`${outdatedTotal} translations are outdated after source changes.`
								)
							: t(
									`${coverage.length} bahasa target aktif · ${providerName}${health.model ? ` (${health.model})` : ''}`,
									`${coverage.length} active target languages · ${providerName}${health.model ? ` (${health.model})` : ''}`
								)}
					</p>
				</div>
				<div className="mlbs-ov-actions">
					{health.home_live_editor_url && (
						<a
							href={health.home_live_editor_url}
							target="_blank"
							rel="noopener noreferrer"
							className="mlbs-btn mlbs-btn-sm"
							style={{ textDecoration: 'none' }}
						>
							{t('Live Visual Translator', 'Live Visual Translator')}
						</a>
					)}
					<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('bulk')}>
						{outdatedTotal > 0
							? t(`Perbarui (${outdatedTotal} Outdated)`, `Update (${outdatedTotal} Outdated)`)
							: t('Terjemahan Massal', 'Bulk Translate')}
					</button>
				</div>
			</div>

			{showOnboarding && (
				<div className="mlbs-card">
					<div className="mlbs-card-head">
						<div>
							<h3 className="mlbs-card-title">{t('Mulai dalam 3 Langkah', 'Get Started in 3 Steps')}</h3>
							<p className="mlbs-card-desc">
								{t(
									'Siapkan terjemahan otomatis BYOK tanpa biaya per kata.',
									'Set up BYOK automatic translation with zero per-word fees.'
								)}
							</p>
						</div>
						<div style={{ display: 'flex', gap: '8px' }}>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('wizard')}>
								{t('Mulai Setup', 'Setup Wizard')}
							</button>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={dismissOnboarding}>
								{t('Tutup', 'Dismiss')}
							</button>
						</div>
					</div>
					<div className="mlbs-steps">
						<div className={`mlbs-step ${ob.step_languages ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">
								01 {ob.step_languages ? t('· Selesai', '· Done') : ''}
							</span>
							<strong>{t('Pilih Bahasa Target', 'Choose Target Languages')}</strong>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('languages')}>
								{t('Atur Bahasa', 'Configure')}
							</button>
						</div>
						<div className={`mlbs-step ${ob.step_provider ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">
								02 {ob.step_provider ? t('· Selesai', '· Done') : ''}
							</span>
							<strong>{t('Hubungkan API Key', 'Connect API Key')}</strong>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('providers')}>
								{t('Atur Provider', 'Configure')}
							</button>
						</div>
						<div className={`mlbs-step ${ob.step_translation ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">
								03 {ob.step_translation ? t('· Selesai', '· Done') : ''}
							</span>
							<strong>{t('Terjemahkan Konten', 'Translate Content')}</strong>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('bulk')}>
								{t('Mulai', 'Start')}
							</button>
						</div>
					</div>
				</div>
			)}

			{/* 2. Unified Metric Ledger Strip (Single Surface, Thin 1px Dividers) */}
			<div className="mlbs-metric-strip">
				<div className="mlbs-metric-cell">
					<span className="mlbs-metric-label">{t('Entri Cache', 'Cached Entries')}</span>
					<strong className="mlbs-metric-val mlbs-num">
						{Number(stats.translations?.total_entries || 0).toLocaleString(numLocale)}
					</strong>
					<span className="mlbs-metric-note mlbs-num">
						{stats.translations?.manual_entries || 0} {t('edit manual terkunci', 'manual locks')}
					</span>
				</div>
				<div className="mlbs-metric-cell">
					<span className="mlbs-metric-label">{t('Objek Diterjemahkan', 'Translated Objects')}</span>
					<strong className="mlbs-metric-val mlbs-num">
						{Number(stats.translations?.translated_objects || 0).toLocaleString(numLocale)}
					</strong>
					<span className="mlbs-metric-note">
						{outdatedTotal > 0 ? (
							<span className="mlbs-text-warn mlbs-num">
								{outdatedTotal} {t('outdated', 'outdated')}
							</span>
						) : (
							t('Semua sinkron', 'All up to date')
						)}
					</span>
				</div>
				<div className="mlbs-metric-cell">
					<span className="mlbs-metric-label">
						{t(`Karakter (${stats.usage?.window_days || 30} hari)`, `Characters (${stats.usage?.window_days || 30}d)`)}
					</span>
					<strong className="mlbs-metric-val mlbs-num">
						{Number(stats.usage?.chars_in || 0).toLocaleString(numLocale)}
					</strong>
					<span className="mlbs-metric-note mlbs-num">
						{stats.usage?.requests_ok || 0} OK
						{reqErrors > 0 && (
							<>
								{' · '}
								<button
									type="button"
									className="mlbs-link-inline is-err"
									onClick={() => setActivityTab('logs')}
								>
									{reqErrors} error
								</button>
							</>
						)}
					</span>
				</div>
				<div className="mlbs-metric-cell">
					<span className="mlbs-metric-label">{t('Edisi', 'Edition')}</span>
					<strong className="mlbs-metric-val">
						{stats.is_pro_active ? 'Pro' : 'Free'}
					</strong>
					<span className="mlbs-metric-note">
						{stats.is_pro_active
							? health.license_plan
								? `${String(health.license_plan).toUpperCase()}${health.license_expires_at === null ? ' · Lifetime' : ''}`
								: t('Bahasa Unlimited', 'Unlimited Languages')
							: t('Maks. 1 bahasa target', 'Max 1 target language')}
					</span>
				</div>
			</div>

			{/* 3. Asymmetric 2-Column Editorial Split: Language Table (Left) + System Status List (Right) */}
			<div className="mlbs-ov-split">
				<div className="mlbs-panel">
					<div className="mlbs-panel-head">
						<h3>{t('Bahasa Aktif', 'Active Languages')}</h3>
						<button type="button" className="mlbs-link-inline" onClick={() => onNavigate('languages')}>
							{t('Kelola', 'Manage')}
						</button>
					</div>

					{coverage.length === 0 ? (
						<div className="mlbs-panel-empty">
							{t('Belum ada bahasa target. Tambahkan di tab Bahasa & URL.', 'No target languages configured yet.')}
						</div>
					) : (
						<div className="mlbs-table-wrap mlbs-table-flush">
							<table className="mlbs-table mlbs-table-clean">
								<thead>
									<tr>
										<th>{t('Bahasa', 'Language')}</th>
										<th style={{ width: '34%' }}>{t('Cakupan', 'Coverage')}</th>
										<th>{t('Cache', 'Cache')}</th>
										<th style={{ textAlign: 'right' }}>{t('Buka', 'Open')}</th>
									</tr>
								</thead>
								<tbody>
									{coverage.map((item) => (
										<tr key={item.locale}>
											<td>
												<div className="mlbs-lang-cell">
													{flagsUrl && (
														<img
															className="mlbs-flag-sm"
															src={`${flagsUrl}${item.flag}.svg`}
															alt=""
															aria-hidden="true"
														/>
													)}
													<div>
														<div className="mlbs-lang-cell-name">{item.native}</div>
														<div className="mlbs-lang-cell-sub mlbs-mono">/{item.code}/</div>
													</div>
												</div>
											</td>
											<td>
												<div className="mlbs-cov-line">
													<div className="mlbs-cov-track">
														<div className="mlbs-cov-fill" style={{ width: `${item.percent}%` }} />
													</div>
													<span className="mlbs-num mlbs-cov-pct-sm">{item.percent}%</span>
												</div>
												<div className="mlbs-lang-cell-sub mlbs-num">
													{item.translated_posts}/{item.total_posts} {t('konten', 'items')}
													{item.outdated_posts > 0 ? ` · ${item.outdated_posts} outdated` : ''}
												</div>
											</td>
											<td className="mlbs-num">
												<div>{item.total_entries}</div>
												{item.manual_entries > 0 && (
													<div className="mlbs-lang-cell-sub">{item.manual_entries} manual</div>
												)}
											</td>
											<td style={{ textAlign: 'right', whiteSpace: 'nowrap' }}>
												<a
													href={item.url}
													target="_blank"
													rel="noopener noreferrer"
													className="mlbs-link-inline"
													style={{ marginRight: '10px' }}
												>
													{t('Situs', 'Site')}
												</a>
												<a
													href={item.live_editor_url}
													target="_blank"
													rel="noopener noreferrer"
													className="mlbs-link-inline is-accent"
												>
													{t('Live Edit', 'Live Edit')}
												</a>
											</td>
										</tr>
									))}
								</tbody>
							</table>
						</div>
					)}
				</div>

				<div className="mlbs-panel">
					<div className="mlbs-panel-head">
						<h3>{t('Status Sistem', 'System Status')}</h3>
						<span className="mlbs-mono" style={{ fontSize: '11.5px', color: 'var(--ui-ink-muted)' }}>
							PHP {health.php_version || '8.2'} · WP {health.wp_version || '6.x'}
						</span>
					</div>

					<dl className="mlbs-kv-list">
						<div className="mlbs-kv-row">
							<dt>
								<span className={`mlbs-dot ${health.has_active_key ? 'is-ok' : 'is-err'}`} aria-hidden="true" />
								{t('Provider AI', 'AI Provider')}
							</dt>
							<dd>
								<span className="mlbs-kv-val">
									{providerName}
									{health.model ? <span className="mlbs-kv-sub mlbs-mono">{health.model}</span> : null}
								</span>
								<button
									type="button"
									className="mlbs-link-inline is-accent"
									disabled={testingAi || !health.has_active_key}
									onClick={runQuickAiTest}
								>
									{testingAi ? '...' : t('Tes', 'Test')}
								</button>
							</dd>
						</div>

						<div className="mlbs-kv-row">
							<dt>
								<span className={`mlbs-dot ${health.permalink_ok ? 'is-ok' : 'is-err'}`} aria-hidden="true" />
								{t('Permalink', 'Permalinks')}
							</dt>
							<dd>
								<span className="mlbs-kv-val mlbs-mono">
									{health.url_mode === 'query' ? '?lang=xx' : '/xx/'}
								</span>
								<button
									type="button"
									className="mlbs-link-inline is-accent"
									disabled={flushingPerma}
									onClick={runFlushPermalinks}
								>
									{flushingPerma ? '...' : t('Flush', 'Flush')}
								</button>
							</dd>
						</div>

						<div className="mlbs-kv-row">
							<dt>
								<span className={`mlbs-dot ${packsComplete ? 'is-ok' : 'is-warn'}`} aria-hidden="true" />
								{t('WP Core', 'WP Core')}
							</dt>
							<dd>
								<span className="mlbs-kv-val mlbs-num">
									{health.core_packs_installed || 0}/{health.core_packs_needed || 0} {t('paket', 'packs')}
								</span>
								<button type="button" className="mlbs-link-inline" onClick={() => onNavigate('gettext')}>
									{t('Kelola', 'Manage')}
								</button>
							</dd>
						</div>

						<div className="mlbs-kv-row">
							<dt>
								<span className={`mlbs-dot ${health.wp_cron_disabled ? 'is-warn' : 'is-ok'}`} aria-hidden="true" />
								{t('Antrean', 'Queue')}
							</dt>
							<dd>
								<span className="mlbs-kv-val">{health.cron_engine || 'WP-Cron'}</span>
								<span className="mlbs-kv-sub">
									{health.wp_cron_disabled ? 'DISABLE_WP_CRON' : t('Normal', 'Ready')}
								</span>
							</dd>
						</div>

						<div className="mlbs-kv-row">
							<dt>
								<span className="mlbs-dot is-ok" aria-hidden="true" />
								{t('Integrasi', 'Integrations')}
							</dt>
							<dd>
								<span className="mlbs-kv-val">
									WooCommerce: {stats.woocommerce ? t('Aktif', 'On') : t('Tidak', 'Off')} · Elementor:{' '}
									{stats.elementor ? t('Aktif', 'On') : t('Tidak', 'Off')}
								</span>
							</dd>
						</div>
					</dl>
				</div>
			</div>

			{/* 4. Single Unified Activity Panel (Tabs: Queue History | API Logs) */}
			<div className="mlbs-panel">
				<div className="mlbs-panel-head">
					<div className="mlbs-inline-tabs" role="tablist">
						<button
							type="button"
							role="tab"
							aria-selected={activityTab === 'jobs'}
							className={`mlbs-inline-tab ${activityTab === 'jobs' ? 'is-active' : ''}`}
							onClick={() => setActivityTab('jobs')}
						>
							{t('Riwayat Antrean', 'Queue History')}
							<span className="mlbs-inline-count mlbs-num">{recentJobs.length}</span>
						</button>
						<button
							type="button"
							role="tab"
							aria-selected={activityTab === 'logs'}
							className={`mlbs-inline-tab ${activityTab === 'logs' ? 'is-active' : ''}`}
							onClick={() => setActivityTab('logs')}
						>
							{t('Log API', 'API Logs')}
							{reqErrors > 0 ? (
								<span className="mlbs-inline-count is-err mlbs-num">{reqErrors} err</span>
							) : (
								<span className="mlbs-inline-count mlbs-num">{recentLogs.length}</span>
							)}
						</button>
					</div>

					<div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
						{activityTab === 'jobs' && hasFinishedJobs && (
							<button
								type="button"
								className="mlbs-link-inline"
								disabled={clearingJobs}
								onClick={handleClearHistory}
							>
								{clearingJobs ? '...' : t('Bersihkan riwayat', 'Clear history')}
							</button>
						)}
						<button type="button" className="mlbs-link-inline is-accent" onClick={load}>
							{t('Muat ulang', 'Refresh')}
						</button>
					</div>
				</div>

				{activityTab === 'jobs' ? (
					recentJobs.length === 0 ? (
						<div className="mlbs-panel-empty">
							{t('Belum ada antrean terjemahan massal.', 'No bulk translation jobs yet.')}
						</div>
					) : (
						<div className="mlbs-table-wrap mlbs-table-flush">
							<table className="mlbs-table mlbs-table-clean">
								<thead>
									<tr>
										<th>ID</th>
										<th>{t('Cakupan', 'Scope')}</th>
										<th>{t('Bahasa', 'Language')}</th>
										<th>{t('Progres', 'Progress')}</th>
										<th>Status</th>
										<th>{t('Waktu', 'Updated')}</th>
										<th style={{ textAlign: 'right' }}>{t('Aksi', 'Action')}</th>
									</tr>
								</thead>
								<tbody>
									{recentJobs.map((job) => (
										<tr key={job.id}>
											<td className="mlbs-mono">#{job.id}</td>
											<td>
												<span style={{ fontWeight: 500 }}>{renderJobType(job.job_type)}</span>
												{job.last_error && (
													<div className="mlbs-job-err-line" title={job.last_error}>
														{job.last_error}
													</div>
												)}
											</td>
											<td>
												{job.target_native || job.target_locale}{' '}
												<span className="mlbs-lang-cell-sub mlbs-mono">{job.target_locale}</span>
											</td>
											<td className="mlbs-num">
												{job.processed_items}/{job.total_items}
											</td>
											<td>{renderJobStatus(job)}</td>
											<td className="mlbs-mono" style={{ color: 'var(--ui-ink-muted)', fontSize: '12px' }}>
												{job.updated_at}
											</td>
											<td style={{ textAlign: 'right' }}>
												{job.can_retry ? (
													<button
														type="button"
														className="mlbs-link-inline is-accent"
														disabled={retryingId === job.id}
														onClick={() => handleRetryJob(job.id)}
													>
														{retryingId === job.id ? '...' : t('Coba ulang', 'Retry')}
													</button>
												) : (
													<span style={{ color: 'var(--ui-ink-muted)' }}>—</span>
												)}
											</td>
										</tr>
									))}
								</tbody>
							</table>
						</div>
					)
				) : recentLogs.length === 0 ? (
					<div className="mlbs-panel-empty">{t('Belum ada catatan log API.', 'No API log entries yet.')}</div>
				) : (
					<div className="mlbs-table-wrap mlbs-table-flush">
						<table className="mlbs-table mlbs-table-clean">
							<thead>
								<tr>
									<th>{t('Waktu', 'Time')}</th>
									<th>Provider</th>
									<th>{t('Aksi', 'Action')}</th>
									<th>{t('Bahasa', 'Locale')}</th>
									<th>{t('Karakter', 'Chars')}</th>
									<th>Status</th>
									<th>{t('Keterangan', 'Message')}</th>
								</tr>
							</thead>
							<tbody>
								{recentLogs.map((lg) => (
									<tr key={lg.id}>
										<td className="mlbs-mono" style={{ color: 'var(--ui-ink-muted)', fontSize: '12px' }}>
											{lg.created_at}
										</td>
										<td>{PROVIDER_LABELS[lg.provider] || lg.provider}</td>
										<td className="mlbs-mono">{lg.action}</td>
										<td className="mlbs-mono">{lg.target_locale || '—'}</td>
										<td className="mlbs-num">{Number(lg.chars_in || 0).toLocaleString(numLocale)}</td>
										<td>
											<span className={`mlbs-status-inline ${lg.status === 'ok' ? 'is-ok' : lg.status === 'error' ? 'is-err' : 'is-warn'}`}>
												<span className="mlbs-dot" aria-hidden="true" />
												{lg.status}
											</span>
										</td>
										<td>
											<div className="mlbs-log-msg" title={lg.message || ''}>
												{lg.message || '—'}
											</div>
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
				)}
			</div>
		</div>
	);
}
