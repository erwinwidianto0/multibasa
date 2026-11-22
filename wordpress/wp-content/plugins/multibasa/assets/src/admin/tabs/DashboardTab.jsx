import { useEffect, useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';

const JOB_TYPE_LABELS = {
	id: {
		posts: 'Konten & Halaman',
		woocommerce: 'Produk WooCommerce',
		terms: 'Kategori & Tag',
		menus: 'Menu Navigasi',
		media: 'Media (Alt & Caption)',
		site: 'Identitas Situs & Widget',
		slugs: 'Slug URL (UTF-8)',
		seo: 'SEO & Meta',
		comments: 'Komentar & Ulasan',
		users: 'Profil Penulis',
		archives: 'Arsip Tipe Konten',
		gettext: 'Tema & Plugin (.po/.mo)',
	},
	en: {
		posts: 'Posts & Pages',
		woocommerce: 'WooCommerce Products',
		terms: 'Categories & Tags',
		menus: 'Navigation Menus',
		media: 'Media (Alt & Caption)',
		site: 'Site Identity & Widgets',
		slugs: 'URL Slugs (UTF-8)',
		seo: 'SEO & Meta',
		comments: 'Comments & Reviews',
		users: 'Author Profiles',
		archives: 'Post Type Archives',
		gettext: 'Theme & Plugins (.po/.mo)',
	},
};

const PROVIDER_LABELS = {
	gemini: 'Google Gemini',
	deepl: 'DeepL',
	openai: 'OpenAI / Compatible',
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
	const [logsExpanded, setLogsExpanded] = useState(false);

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
					onNotify(t(`Antrean baru #${res.job.id} dimulai untuk mencoba ulang #${jobId}.`, `New queue #${res.job.id} started to retry #${jobId}.`));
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
						`${res.deleted || 0} riwayat antrean selesai berhasil dibersihkan.`,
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

	const renderJobStatusBadge = (job) => {
		const failed = Number(job.failed_items || 0);
		if (job.status === 'completed' && failed > 0) {
			return (
				<span className="mlbs-badge is-warn">
					{t(`Selesai · ${failed} gagal`, `Partial · ${failed} failed`)}
				</span>
			);
		}
		if (job.status === 'completed') {
			return <span className="mlbs-badge is-ok">{t('Selesai', 'Completed')}</span>;
		}
		if (job.status === 'failed') {
			return <span className="mlbs-badge is-err">{t('Gagal', 'Failed')}</span>;
		}
		if (job.status === 'cancelled') {
			return <span className="mlbs-badge">{t('Dibatalkan', 'Cancelled')}</span>;
		}
		if (job.status === 'paused') {
			return <span className="mlbs-badge is-warn">{t('Dijeda', 'Paused')}</span>;
		}
		if (job.status === 'running') {
			return <span className="mlbs-badge is-warn">{t('Berjalan', 'Running')}</span>;
		}
		return <span className="mlbs-badge">{t('Menunggu', 'Queued')}</span>;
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

	return (
		<>
			{/* 1. Quick Actions Command Bar */}
			<div className="mlbs-quickbar">
				<div className="mlbs-quickbar-info">
					<strong>{t('Aksi Cepat MultiBasa', 'MultiBasa Quick Actions')}</strong>
					<span>
						{outdatedTotal > 0
							? t(
									`${outdatedTotal} terjemahan perlu diperbarui karena konten sumber berubah.`,
									`${outdatedTotal} translations are outdated after source updates.`
								)
							: t(
									'Kelola terjemahan massal, edit visual langsung di halaman, atau jalankan setup.',
									'Run bulk translations, edit pages visually live, or revisit setup.'
								)}
					</span>
				</div>
				<div className="mlbs-quickbar-actions">
					{health.home_live_editor_url && (
						<a
							href={health.home_live_editor_url}
							target="_blank"
							rel="noopener noreferrer"
							className="mlbs-btn mlbs-btn-sm"
							style={{ textDecoration: 'none' }}
						>
							{t('Buka Live Visual Translator', 'Open Live Visual Translator')}
						</a>
					)}
					<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('wizard')}>
						{t('Mulai Setup', 'Setup Wizard')}
					</button>
					<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('bulk')}>
						{outdatedTotal > 0
							? t(`Perbarui Konten (${outdatedTotal} Outdated)`, `Update Content (${outdatedTotal} Outdated)`)
							: t('Terjemahan Massal', 'Bulk Translate')}
					</button>
				</div>
			</div>

			{showOnboarding && (
				<div className="mlbs-card">
					<div className="mlbs-card-head">
						<div>
							<h2 className="mlbs-card-title">{t('Mulai dalam 3 Langkah', 'Get Started in 3 Steps')}</h2>
							<p className="mlbs-card-desc">
								{t(
									'Siapkan terjemahan otomatis BYOK tanpa biaya langganan per kata.',
									'Set up BYOK automatic translation with zero per-word subscription fees.'
								)}
							</p>
						</div>
						<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('wizard')}>
								{t('Mulai Setup (5 Langkah)', 'Open Setup Wizard (5 Steps)')}
							</button>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={dismissOnboarding}>
								{t('Tutup Panduan', 'Dismiss Guide')}
							</button>
						</div>
					</div>
					<div className="mlbs-steps">
						<div className={`mlbs-step ${ob.step_languages ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">
								{t('Langkah 1', 'Step 1')} {ob.step_languages ? t('· Selesai', '· Done') : ''}
							</span>
							<strong>{t('Pilih Bahasa Target', 'Choose Target Languages')}</strong>
							<span className="mlbs-row-help">
								{t('Aktifkan bahasa tujuan (misal English, Arab, Jepang).', 'Enable destination languages (e.g. Indonesian, Arabic, Japanese).')}
							</span>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('languages')}>
								{t('Atur Bahasa', 'Configure Languages')}
							</button>
						</div>
						<div className={`mlbs-step ${ob.step_provider ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">
								{t('Langkah 2', 'Step 2')} {ob.step_provider ? t('· Selesai', '· Done') : ''}
							</span>
							<strong>{t('Hubungkan API Key BYOK', 'Connect BYOK API Key')}</strong>
							<span className="mlbs-row-help">
								{t('Masukkan key Gemini, DeepL, atau OpenAI lalu klik Tes Koneksi.', 'Enter your Gemini, DeepL, or OpenAI key and click Test Connection.')}
							</span>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('providers')}>
								{t('Atur Provider AI', 'Configure AI Provider')}
							</button>
						</div>
						<div className={`mlbs-step ${ob.step_translation ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">
								{t('Langkah 3', 'Step 3')} {ob.step_translation ? t('· Selesai', '· Done') : ''}
							</span>
							<strong>{t('Terjemahkan Halaman Pertama', 'Translate Your First Page')}</strong>
							<span className="mlbs-row-help">
								{t('Pilih artikel atau produk untuk diterjemahkan dan lihat hasilnya.', 'Select a post or product to translate and preview the result.')}
							</span>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('bulk')}>
								{t('Mulai Terjemahkan', 'Start Translating')}
							</button>
						</div>
					</div>
				</div>
			)}

			{/* 2. 4 Accurate KPI Cards */}
			<div className="mlbs-kpi-grid">
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">{t('Entri Tersimpan di Cache', 'Cached Translation Entries')}</div>
					<div className="mlbs-kpi-val">{Number(stats.translations?.total_entries || 0).toLocaleString(numLocale)}</div>
					<div className="mlbs-kpi-sub">
						{t('Edit manual terkunci:', 'Locked manual edits:')}{' '}
						<strong className="mlbs-num">{stats.translations?.manual_entries || 0}</strong>
					</div>
				</div>
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">{t('Objek Diterjemahkan', 'Translated Objects')}</div>
					<div className="mlbs-kpi-val">{Number(stats.translations?.translated_objects || 0).toLocaleString(numLocale)}</div>
					<div className="mlbs-kpi-sub">
						{outdatedTotal > 0 ? (
							<span style={{ color: '#b45309', fontWeight: 600 }} className="mlbs-num">
								{t(`${outdatedTotal} perlu update (outdated)`, `${outdatedTotal} outdated`)}
							</span>
						) : (
							t('Post, halaman, produk, SEO & visual', 'Posts, pages, products, SEO & visual')
						)}
					</div>
				</div>
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">
						{t(`Karakter Diproses (${stats.usage?.window_days || 30} Hari)`, `Characters Processed (${stats.usage?.window_days || 30} Days)`)}
					</div>
					<div className="mlbs-kpi-val">{Number(stats.usage?.chars_in || 0).toLocaleString(numLocale)}</div>
					<div className="mlbs-kpi-sub mlbs-num">
						{t('Sukses:', 'OK:')} <strong>{stats.usage?.requests_ok || 0}</strong>
						{' · '}
						<span style={reqErrors > 0 ? { color: '#b91c1c', fontWeight: 600 } : undefined}>
							{t('Error:', 'Errors:')} {reqErrors}
						</span>
					</div>
				</div>
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">{t('Edisi & Integrasi', 'Edition & Integrations')}</div>
					<div className="mlbs-kpi-val">{stats.is_pro_active ? 'Pro' : 'Free'}</div>
					<div className="mlbs-kpi-sub">
						{stats.is_pro_active
							? health.license_plan
								? `${String(health.license_plan).toUpperCase()}${health.license_expires_at === null ? ' · Lifetime' : ''}`
								: t('Bahasa Unlimited', 'Unlimited Languages')
							: t('Maks. 1 bahasa target', 'Max 1 target language')}
						{' · '}WC: {stats.woocommerce ? t('Aktif', 'On') : t('Tidak', 'Off')} · Elementor:{' '}
						{stats.elementor ? t('Aktif', 'On') : t('Tidak', 'Off')}
					</div>
				</div>
			</div>

			{/* 3. Per-Language Coverage Matrix */}
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">
							{t(`Cakupan Terjemahan per Bahasa (${coverage.length})`, `Per-Language Translation Coverage (${coverage.length})`)}
						</h2>
						<p className="mlbs-card-desc">
							{t(
								'Pantau progres terjemahan konten publik tiap bahasa aktif, buka situs langsung, atau luncurkan Live Visual Translator.',
								'Track published content coverage for each active language, visit the localized storefront, or launch Live Visual Translator.'
							)}
						</p>
					</div>
					<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('languages')}>
						{t('Kelola Bahasa', 'Manage Languages')}
					</button>
				</div>

				{coverage.length === 0 ? (
					<p className="mlbs-card-desc">
						{t(
							'Belum ada bahasa target aktif. Tambahkan minimal 1 bahasa di tab Bahasa & URL.',
							'No active target languages yet. Add at least 1 language in Languages & URLs.'
						)}
					</p>
				) : (
					<div className="mlbs-cov-grid">
						{coverage.map((item) => (
							<div key={item.locale} className="mlbs-cov-card">
								<div className="mlbs-cov-head">
									<div style={{ display: 'flex', alignItems: 'center', gap: '8px', minWidth: 0 }}>
										{flagsUrl && (
											<img
												className="mlbs-flag-sm"
												src={`${flagsUrl}${item.flag}.svg`}
												alt=""
												aria-hidden="true"
											/>
										)}
										<div style={{ minWidth: 0 }}>
											<div className="mlbs-cov-name">{item.native}</div>
											<div className="mlbs-cov-code mlbs-mono">
												/{item.code}/ · {item.locale}
											</div>
										</div>
									</div>
									<strong className="mlbs-cov-pct mlbs-num">{item.percent}%</strong>
								</div>

								<div className="mlbs-progress" style={{ margin: '8px 0 6px' }}>
									<div className="mlbs-progress-fill" style={{ width: `${item.percent}%` }} />
								</div>

								<div className="mlbs-cov-meta mlbs-num">
									<span>
										{item.translated_posts}/{item.total_posts} {t('konten', 'items')}
									</span>
									<span>
										{item.total_entries} {t('entri cache', 'cached')}
									</span>
									{item.manual_entries > 0 && (
										<span>
											{item.manual_entries} {t('manual', 'manual')}
										</span>
									)}
									{item.outdated_posts > 0 && (
										<span style={{ color: '#b45309', fontWeight: 600 }}>
											{item.outdated_posts} {t('outdated', 'outdated')}
										</span>
									)}
								</div>

								<div className="mlbs-cov-actions">
									<a
										href={item.url}
										target="_blank"
										rel="noopener noreferrer"
										className="mlbs-btn mlbs-btn-sm"
										style={{ textDecoration: 'none' }}
									>
										{t('Lihat Situs', 'View Site')}
									</a>
									<a
										href={item.live_editor_url}
										target="_blank"
										rel="noopener noreferrer"
										className="mlbs-btn mlbs-btn-sm"
										style={{ textDecoration: 'none', color: 'var(--ui-accent)', borderColor: 'var(--ui-accent-border)' }}
									>
										{t('Live Translate', 'Live Translate')}
									</a>
								</div>
							</div>
						))}
					</div>
				)}
			</div>

			{/* 4. System Health & Readiness Diagnostics */}
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Kesehatan Sistem & Kesiapan', 'System Health & Readiness')}</h2>
						<p className="mlbs-card-desc">
							{t(
								'Pemeriksaan cepat provider AI aktif, aturan permalink, paket bahasa resmi, lisensi, dan antrean latar belakang.',
								'Quick readiness checks for active AI provider, permalink rules, official language packs, license, and background queue.'
							)}
						</p>
					</div>
					<span className="mlbs-badge mlbs-mono">
						PHP {health.php_version || '8.2'} · WP {health.wp_version || '6.x'}
					</span>
				</div>

				<div className="mlbs-health-grid">
					<div className="mlbs-health-item">
						<div>
							<div className="mlbs-health-title">{t('Provider AI Aktif', 'Active AI Provider')}</div>
							<div className="mlbs-health-sub">
								{providerName}
								{health.model ? <code className="mlbs-mono" style={{ marginLeft: '6px' }}>{health.model}</code> : ''}
							</div>
						</div>
						<div className="mlbs-health-right">
							<span className={`mlbs-badge ${health.has_active_key ? 'is-ok' : 'is-err'}`}>
								{health.has_active_key ? t('Siap', 'Ready') : t('Belum Diatur', 'Missing Key')}
							</span>
							<button
								type="button"
								className="mlbs-btn mlbs-btn-sm"
								disabled={testingAi || !health.has_active_key}
								onClick={runQuickAiTest}
							>
								{testingAi ? t('Menguji...', 'Testing...') : t('Tes Koneksi', 'Test')}
							</button>
						</div>
					</div>

					<div className="mlbs-health-item">
						<div>
							<div className="mlbs-health-title">{t('Permalink & Routing URL', 'Permalinks & URL Routing')}</div>
							<div className="mlbs-health-sub">
								{t('Mode:', 'Mode:')}{' '}
								<code className="mlbs-mono">
									{health.url_mode === 'query' ? '?lang=xx' : '/xx/ (Subdirectory)'}
								</code>
							</div>
						</div>
						<div className="mlbs-health-right">
							<span className={`mlbs-badge ${health.permalink_ok ? 'is-ok' : 'is-err'}`}>
								{health.permalink_ok ? t('OK', 'OK') : t('Permalink Plain', 'Plain Permalinks')}
							</span>
							<button
								type="button"
								className="mlbs-btn mlbs-btn-sm"
								disabled={flushingPerma}
								onClick={runFlushPermalinks}
							>
								{flushingPerma ? t('Menyegarkan...', 'Flushing...') : t('Flush Permalink', 'Flush Rules')}
							</button>
						</div>
					</div>

					<div className="mlbs-health-item">
						<div>
							<div className="mlbs-health-title">{t('Paket Bahasa WordPress Core', 'WordPress Core Language Packs')}</div>
							<div className="mlbs-health-sub mlbs-num">
								{t(
									`${health.core_packs_installed || 0} dari ${health.core_packs_needed || 0} bahasa non-English terpasang.`,
									`${health.core_packs_installed || 0} of ${health.core_packs_needed || 0} non-English packs installed.`
								)}
							</div>
						</div>
						<div className="mlbs-health-right">
							<span
								className={`mlbs-badge ${
									(health.core_packs_needed || 0) === 0 || (health.core_packs_installed || 0) >= (health.core_packs_needed || 0)
										? 'is-ok'
										: 'is-warn'
								}`}
							>
								{(health.core_packs_installed || 0) >= (health.core_packs_needed || 0)
									? t('Lengkap', 'Complete')
									: t('Sebagian', 'Partial')}
							</span>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('gettext')}>
								{t('Tema & Plugin', 'Theme & Plugins')}
							</button>
						</div>
					</div>

					<div className="mlbs-health-item">
						<div>
							<div className="mlbs-health-title">{t('Mesin Antrean Latar Belakang', 'Background Queue Engine')}</div>
							<div className="mlbs-health-sub">
								{health.cron_engine || 'WP-Cron'}
								{health.wp_cron_disabled
									? t(' · DISABLE_WP_CRON aktif (gunakan system cron)', ' · DISABLE_WP_CRON enabled (ensure system cron)')
									: t(' · Batch aman anti-timeout aktif', ' · Safe timeout-free batching active')}
							</div>
						</div>
						<div className="mlbs-health-right">
							<span className={`mlbs-badge ${health.wp_cron_disabled ? 'is-warn' : 'is-ok'}`}>
								{health.wp_cron_disabled ? t('Cek Cron', 'Check Cron') : t('Normal', 'Healthy')}
							</span>
						</div>
					</div>
				</div>
			</div>

			{/* 5. Upgraded Translation Queue History (Partial Error Details, Retry & Clear) */}
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Riwayat Antrean Terjemahan (10 Terbaru)', 'Translation Queue History (Latest 10)')}</h2>
						<p className="mlbs-card-desc">
							{t(
								'Pemrosesan massal latar belakang berjalan per batch aman tanpa timeout. Antrean gagal/parsial dapat diulang langsung.',
								'Background bulk processing runs in safe timeout-free batches. Failed or partial jobs can be retried directly.'
							)}
						</p>
					</div>
					<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
						{hasFinishedJobs && (
							<button
								type="button"
								className="mlbs-btn mlbs-btn-sm"
								disabled={clearingJobs}
								onClick={handleClearHistory}
							>
								{clearingJobs ? t('Membersihkan...', 'Clearing...') : t('Bersihkan Riwayat', 'Clear History')}
							</button>
						)}
						<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={load}>
							{t('Muat Ulang', 'Refresh')}
						</button>
					</div>
				</div>
				{recentJobs.length === 0 ? (
					<p className="mlbs-card-desc">
						{t(
							'Belum ada antrean terjemahan massal. Mulai dari tab Terjemahan Massal.',
							'No bulk translation jobs yet. Start one from the Bulk Translate tab.'
						)}
					</p>
				) : (
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th>ID</th>
									<th>{t('Cakupan', 'Scope')}</th>
									<th>{t('Bahasa', 'Language')}</th>
									<th>{t('Progres', 'Progress')}</th>
									<th>Status</th>
									<th>{t('Waktu', 'Updated')}</th>
									<th>{t('Aksi', 'Action')}</th>
								</tr>
							</thead>
							<tbody>
								{recentJobs.map((job) => (
									<tr key={job.id}>
										<td className="mlbs-mono">#{job.id}</td>
										<td>
											<strong>{renderJobType(job.job_type)}</strong>
											{job.last_error && (
												<div className="mlbs-job-err" title={job.last_error}>
													{job.last_error}
												</div>
											)}
										</td>
										<td>
											<div>{job.target_native || job.target_locale}</div>
											<div style={{ fontSize: '11px', color: 'var(--ui-ink-muted)' }} className="mlbs-mono">
												{job.target_locale}
											</div>
										</td>
										<td className="mlbs-num">
											{job.processed_items} / {job.total_items}
											{Number(job.failed_items || 0) > 0 && (
												<div style={{ fontSize: '11px', color: '#b91c1c', fontWeight: 600 }}>
													{job.failed_items} {t('gagal', 'failed')}
												</div>
											)}
										</td>
										<td>{renderJobStatusBadge(job)}</td>
										<td className="mlbs-mono">{job.updated_at}</td>
										<td>
											{job.can_retry ? (
												<button
													type="button"
													className="mlbs-btn mlbs-btn-sm"
													disabled={retryingId === job.id}
													onClick={() => handleRetryJob(job.id)}
												>
													{retryingId === job.id ? '...' : t('Coba Ulang', 'Retry')}
												</button>
											) : (
												<span style={{ color: 'var(--ui-ink-muted)', fontSize: '12px' }}>—</span>
											)}
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
				)}
			</div>

			{/* 6. Recent API Activity & Error Diagnostics Log */}
			<div className="mlbs-card">
				<div className="mlbs-card-head" style={{ marginBottom: logsExpanded ? '14px' : 0, paddingBottom: logsExpanded ? '12px' : 0, borderBottom: logsExpanded ? '1px solid var(--ui-border)' : 'none' }}>
					<div>
						<h2 className="mlbs-card-title">
							{t('Log Aktivitas & Diagnostik API Terbaru', 'Recent API Activity & Error Logs')}
						</h2>
						<p className="mlbs-card-desc">
							{reqErrors > 0
								? t(
										`Tercatat ${reqErrors} error API dalam 30 hari terakhir. Buka log untuk melihat detail penyebab (rate limit / provider).`,
										`${reqErrors} API errors logged in the last 30 days. Expand to inspect diagnostics.`
									)
								: t(
										'Menampilkan 10 permintaan AI terbaru (tanpa API key) untuk pemantauan kuota & troubleshooting.',
										'Shows the 10 most recent AI requests (zero API keys logged) for monitoring and troubleshooting.'
									)}
						</p>
					</div>
					<button
						type="button"
						className="mlbs-btn mlbs-btn-sm"
						onClick={() => setLogsExpanded((prev) => !prev)}
					>
						{logsExpanded
							? t('Sembunyikan Log', 'Hide Logs')
							: t(`Lihat Log (${recentLogs.length})`, `View Logs (${recentLogs.length})`)}
					</button>
				</div>

				{logsExpanded && (
					recentLogs.length === 0 ? (
						<p className="mlbs-card-desc">{t('Belum ada catatan log API.', 'No API log entries yet.')}</p>
					) : (
						<div className="mlbs-table-wrap">
							<table className="mlbs-table">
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
											<td className="mlbs-mono">{lg.created_at}</td>
											<td>{PROVIDER_LABELS[lg.provider] || lg.provider}</td>
											<td className="mlbs-mono">{lg.action}</td>
											<td className="mlbs-mono">{lg.target_locale || '—'}</td>
											<td className="mlbs-num">{Number(lg.chars_in || 0).toLocaleString(numLocale)}</td>
											<td>
												<span className={`mlbs-badge ${lg.status === 'ok' ? 'is-ok' : lg.status === 'error' ? 'is-err' : 'is-warn'}`}>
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
					)
				)}
			</div>
		</>
	);
}
