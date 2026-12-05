import { useEffect, useMemo, useState } from '@wordpress/element';
import {
	ArrowUpRight,
	ExternalLink,
	Globe,
	History,
	Languages,
	RefreshCw,
	RotateCcw,
	ScrollText,
	Trash2,
} from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import { Alert } from '../components/arc/alert/alert';
import { Badge } from '../components/arc/badge/badge';
import { Button } from '../components/arc/button/button';
import { EmptyState } from '../components/arc/empty-state/empty-state';
import { MetricCard } from '../components/arc/metric-card/metric-card';
import { Progress } from '../components/arc/progress/progress';
import SegmentedControl from '../components/arc/segmented-control/segmented-control';
import { Skeleton } from '../components/arc/skeleton/skeleton';
import { SortableDataTable } from '../components/arc/sortable-data-table/sortable-data-table';
import styles from './DashboardTab.module.css';

const JOB_TYPE_LABELS = {
	id: {
		posts: 'Konten dan halaman',
		woocommerce: 'Produk WooCommerce',
		terms: 'Kategori dan tag',
		menus: 'Menu navigasi',
		media: 'Media',
		site: 'Identitas situs',
		slugs: 'Slug URL',
		seo: 'SEO dan meta',
		comments: 'Komentar',
		users: 'Profil penulis',
		archives: 'Arsip',
		gettext: 'Tema dan plugin',
	},
	en: {
		posts: 'Posts and pages',
		woocommerce: 'WooCommerce products',
		terms: 'Categories and tags',
		menus: 'Navigation menus',
		media: 'Media',
		site: 'Site identity',
		slugs: 'URL slugs',
		seo: 'SEO and meta',
		comments: 'Comments',
		users: 'Author profiles',
		archives: 'Archives',
		gettext: 'Theme and plugins',
	},
};

const PROVIDER_LABELS = {
	gemini: 'Google Gemini',
	deepl: 'DeepL',
	openai: 'OpenAI',
	libretranslate: 'LibreTranslate',
};

const PLAN_LABELS = {
	personal: 'Personal',
	business: 'Business',
	agency: 'Agency',
	free: 'Free',
	pro: 'Pro',
};

function formatPlanName(plan) {
	const key = String(plan || '').trim().toLowerCase();
	if (!key) return '';
	return PLAN_LABELS[key] || key;
}

export default function DashboardTab({
	settings,
	flagsUrl = '',
	uiLang = 'id',
	canManage = true,
	hasProAddon = false,
	proApi = null,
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
	const [refreshing, setRefreshing] = useState(false);
	const [loadError, setLoadError] = useState('');
	const [testingAi, setTestingAi] = useState(false);
	const [flushingPerma, setFlushingPerma] = useState(false);
	const [retryingId, setRetryingId] = useState(0);
	const [clearingJobs, setClearingJobs] = useState(false);
	const [activityTab, setActivityTab] = useState(hasProAddon ? 'jobs' : 'logs');

	const load = (silent = false) => {
		if (silent && stats) {
			setRefreshing(true);
		} else {
			setLoading(true);
		}
		setLoadError('');
		api.getStats()
			.then((data) => {
				setStats(data);
			})
			.catch((e) => {
				const message = e.message || t('Gagal memuat ringkasan.', 'Failed to load overview.');
				setLoadError(message);
				onNotify(message, 'err');
			})
			.finally(() => {
				setLoading(false);
				setRefreshing(false);
			});
	};

	useEffect(() => {
		load(Boolean(stats));
	}, [jobCompletedTick]);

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
				load(true);
			})
			.catch((e) => onNotify(e.message || t('Gagal menguji koneksi AI.', 'Failed to test AI connection.'), 'err'))
			.finally(() => setTestingAi(false));
	};

	const runFlushPermalinks = () => {
		setFlushingPerma(true);
		api.flushPermalinks()
			.then((res) => {
				onNotify(res.message || t('Permalink berhasil disegarkan.', 'Permalinks flushed successfully.'));
				load(true);
			})
			.catch((e) => onNotify(e.message || t('Gagal menyegarkan permalink.', 'Failed to flush permalinks.'), 'err'))
			.finally(() => setFlushingPerma(false));
	};

	const handleRetryJob = (jobId) => {
		if (!proApi?.retryJob) return;
		setRetryingId(jobId);
		proApi.retryJob(jobId)
			.then((res) => {
				if (res.job) {
					onTrackJob?.(res.job);
					onNotify(t(`Antrean #${res.job.id} dimulai untuk mencoba ulang #${jobId}.`, `Queue #${res.job.id} started to retry #${jobId}.`));
					load(true);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal mengulang antrean.', 'Failed to retry job.'), 'err'))
			.finally(() => setRetryingId(0));
	};

	const handleClearHistory = () => {
		if (!proApi?.clearJobHistory) return;
		setClearingJobs(true);
		proApi.clearJobHistory()
			.then((res) => {
				onNotify(
					t(
						`${res.deleted || 0} riwayat antrean dibersihkan.`,
						`Cleared ${res.deleted || 0} finished queue entries.`
					)
				);
				load(true);
			})
			.catch((e) => onNotify(e.message || t('Gagal membersihkan riwayat.', 'Failed to clear history.'), 'err'))
			.finally(() => setClearingJobs(false));
	};

	const renderJobType = (type) => {
		const map = JOB_TYPE_LABELS[uiLang] || JOB_TYPE_LABELS.id;
		return map[type] || type;
	};

	const renderJobBadge = (job) => {
		const failed = Number(job.failed_items || 0);
		if (job.status === 'completed' && failed > 0) {
			return (
				<Badge tone="warning" size="sm" dot>
					{t(`Parsial (${failed} gagal)`, `Partial (${failed} failed)`)}
				</Badge>
			);
		}
		if (job.status === 'completed') {
			return (
				<Badge tone="success" size="sm" dot>
					{t('Selesai', 'Done')}
				</Badge>
			);
		}
		if (job.status === 'failed') {
			return (
				<Badge tone="danger" size="sm" dot>
					{t('Gagal', 'Failed')}
				</Badge>
			);
		}
		if (job.status === 'cancelled') {
			return (
				<Badge tone="neutral" size="sm" dot>
					{t('Dibatalkan', 'Cancelled')}
				</Badge>
			);
		}
		if (job.status === 'paused') {
			return (
				<Badge tone="warning" size="sm" dot>
					{t('Dijeda', 'Paused')}
				</Badge>
			);
		}
		return (
			<Badge tone="info" size="sm" dot>
				{job.status === 'running' ? t('Berjalan', 'Running') : t('Menunggu', 'Queued')}
			</Badge>
		);
	};

	const coverage = Array.isArray(stats?.language_coverage) ? stats.language_coverage : [];
	const recentJobs = Array.isArray(stats?.recent_jobs) ? stats.recent_jobs : [];
	const recentLogs = Array.isArray(stats?.recent_logs) ? stats.recent_logs : [];
	const reqErrors = Number(stats?.usage?.requests_error || 0);

	const avgCoverage = useMemo(() => {
		if (coverage.length === 0) return 0;
		const sum = coverage.reduce((acc, item) => acc + Number(item.percent || 0), 0);
		return Math.round(sum / coverage.length);
	}, [coverage]);

	const languageColumns = useMemo(
		() => [
			{
				key: 'native',
				label: t('Bahasa', 'Language'),
				sortable: true,
				render: (_val, row) => (
					<div className={styles.langCell}>
						{flagsUrl && (
							<img
								className={styles.flag}
								src={`${flagsUrl}${row.flag}.svg`}
								alt=""
								aria-hidden="true"
							/>
						)}
						<div className={styles.langText}>
							<span className={styles.langName}>{row.native}</span>
							<span className={styles.monoSub}>/{row.code}/</span>
						</div>
					</div>
				),
			},
			{
				key: 'percent',
				label: t('Cakupan', 'Coverage'),
				sortable: true,
				width: '36%',
				render: (_val, row) => (
					<div className={styles.coverageCell}>
						<Progress
							value={Number(row.percent || 0)}
							label={t(`${row.translated_posts}/${row.total_posts} konten`, `${row.translated_posts}/${row.total_posts} items`)}
							showValue
						/>
						{Number(row.outdated_posts || 0) > 0 && (
							<div className={styles.coverageMeta}>
								<span className={styles.warnText}>
									{t(`${row.outdated_posts} perlu pembaruan`, `${row.outdated_posts} outdated`)}
								</span>
							</div>
						)}
					</div>
				),
			},
			{
				key: 'total_entries',
				label: t('Cache', 'Cache'),
				numeric: true,
				sortable: true,
				width: 112,
				render: (_val, row) => (
					<div className={styles.numStack}>
						<span className={styles.numPrimary}>{Number(row.total_entries || 0).toLocaleString(numLocale)}</span>
						{Number(row.manual_entries || 0) > 0 && (
							<span className={styles.numSub}>{row.manual_entries} manual</span>
						)}
					</div>
				),
			},
			{
				key: 'open',
				label: t('Buka', 'Open'),
				numeric: true,
				width: 146,
				render: (_val, row) => (
					<div className={styles.rowLinks}>
						<a
							href={row.url}
							target="_blank"
							rel="noopener noreferrer"
							className={styles.inlineLink}
						>
							{t('Situs', 'Site')}
						</a>
						<a
							href={row.live_editor_url}
							target="_blank"
							rel="noopener noreferrer"
							className={`${styles.inlineLink} ${styles.inlineLinkAccent}`}
						>
							{t('Live Edit', 'Live Edit')}
							<ArrowUpRight size={14} strokeWidth={1.75} aria-hidden="true" />
						</a>
					</div>
				),
			},
		],
		[flagsUrl, numLocale, uiLang]
	);

	const jobColumns = useMemo(
		() => [
			{
				key: 'id',
				label: 'ID',
				sortable: true,
				width: 78,
				render: (val) => <span className={styles.monoSub}>#{val}</span>,
			},
			{
				key: 'job_type',
				label: t('Cakupan', 'Scope'),
				sortable: true,
				render: (_val, row) => (
					<div className={styles.scopeCell}>
						<span className={styles.scopeTitle}>{renderJobType(row.job_type)}</span>
						{row.last_error && (
							<span className={styles.errorNote} title={row.last_error}>
								{row.last_error}
							</span>
						)}
					</div>
				),
			},
			{
				key: 'target_locale',
				label: t('Bahasa', 'Language'),
				sortable: true,
				render: (_val, row) => (
					<div className={styles.langText}>
						<span className={styles.langName}>{row.target_native || row.target_locale}</span>
						<span className={styles.monoSub}>{row.target_locale}</span>
					</div>
				),
			},
			{
				key: 'processed_items',
				label: t('Progres', 'Progress'),
				numeric: true,
				sortable: true,
				width: 100,
				render: (_val, row) => (
					<span className={styles.numPrimary}>
						{row.processed_items}/{row.total_items}
					</span>
				),
			},
			{
				key: 'status',
				label: t('Status', 'Status'),
				sortable: true,
				width: 150,
				render: (_val, row) => renderJobBadge(row),
			},
			{
				key: 'updated_at',
				label: t('Waktu', 'Updated'),
				sortable: true,
				width: 156,
				render: (val) => <span className={styles.monoSub}>{val}</span>,
			},
			{
				key: 'can_retry',
				label: t('Aksi', 'Action'),
				numeric: true,
				width: 118,
				render: (_val, row) =>
					row.can_retry ? (
						<Button
							variant="ghost"
							size="sm"
							loading={retryingId === row.id}
							onClick={() => handleRetryJob(row.id)}
						>
							<RotateCcw size={14} strokeWidth={1.75} aria-hidden="true" />
							{t('Coba ulang', 'Retry')}
						</Button>
					) : (
						<span className={styles.mutedDash}>-</span>
					),
			},
		],
		[retryingId, uiLang]
	);

	const logColumns = useMemo(
		() => [
			{
				key: 'created_at',
				label: t('Waktu', 'Time'),
				sortable: true,
				width: 156,
				render: (val) => <span className={styles.monoSub}>{val}</span>,
			},
			{
				key: 'provider',
				label: t('Provider', 'Provider'),
				sortable: true,
				width: 132,
				render: (val) => PROVIDER_LABELS[val] || val,
			},
			{
				key: 'action',
				label: t('Aksi', 'Action'),
				sortable: true,
				width: 120,
				render: (val) => <span className={styles.monoSub}>{val}</span>,
			},
			{
				key: 'target_locale',
				label: t('Bahasa', 'Locale'),
				sortable: true,
				width: 96,
				render: (val) => <span className={styles.monoSub}>{val || '-'}</span>,
			},
			{
				key: 'chars_in',
				label: t('Karakter', 'Chars'),
				numeric: true,
				sortable: true,
				width: 100,
				render: (val) => Number(val || 0).toLocaleString(numLocale),
			},
			{
				key: 'status',
				label: t('Status', 'Status'),
				sortable: true,
				width: 106,
				render: (val) => (
					<Badge
						tone={val === 'ok' ? 'success' : val === 'error' ? 'danger' : 'warning'}
						size="sm"
						dot
					>
						{val}
					</Badge>
				),
			},
			{
				key: 'message',
				label: t('Keterangan', 'Message'),
				render: (val) => (
					<span className={styles.logMessage} title={val || ''}>
						{val || '-'}
					</span>
				),
			},
		],
		[numLocale, uiLang]
	);

	if (loading && !stats) {
		return (
			<div className={styles.page} aria-busy="true">
				<header className={styles.header}>
					<div className={styles.headingGroup}>
						<h2 className={styles.title}>{t('Ringkasan', 'Overview')}</h2>
						<p className={styles.subtitle}>{t('Memuat status terjemahan dan sistem', 'Loading translation and system status')}</p>
					</div>
				</header>

				<section className={styles.kpis} aria-label={t('Metrik utama', 'Key metrics')}>
					{[0, 1, 2, 3].map((i) => (
						<Skeleton key={i} lines={2} className={styles.kpiSkeleton} label={t('Memuat metrik', 'Loading metric')} />
					))}
				</section>

				<div className={styles.split}>
					<section className={styles.surfaceCard}>
						<div className={styles.skeletonCardBody}>
							<Skeleton lines={5} label={t('Memuat bahasa aktif', 'Loading active languages')} />
						</div>
					</section>
					<section className={styles.surfaceCard}>
						<div className={styles.skeletonCardBody}>
							<Skeleton lines={5} label={t('Memuat status sistem', 'Loading system status')} />
						</div>
					</section>
				</div>

				<section className={styles.surfaceCard}>
					<div className={styles.skeletonCardBody}>
						<Skeleton lines={4} label={t('Memuat aktivitas terbaru', 'Loading recent activity')} />
					</div>
				</section>
			</div>
		);
	}

	if (!stats) {
		return (
			<div className={styles.page}>
				<header className={styles.header}>
					<div className={styles.headingGroup}>
						<h2 className={styles.title}>{t('Ringkasan', 'Overview')}</h2>
					</div>
				</header>
				<Alert tone="danger" title={t('Ringkasan tidak dapat dimuat', 'Overview could not load')}>
					<span>{loadError || t('Periksa koneksi REST WordPress Anda lalu coba lagi.', 'Check your WordPress REST connection and try again.')}</span>
					<div className={styles.alertActions}>
						<Button variant="secondary" size="sm" onClick={() => load(false)}>
							<RefreshCw size={14} strokeWidth={1.75} aria-hidden="true" />
							{t('Coba lagi', 'Try again')}
						</Button>
					</div>
				</Alert>
			</div>
		);
	}

	const ob = stats.onboarding || {};
	const showOnboarding = !ob.dismissed && !(ob.step_languages && ob.step_provider && ob.step_translation);
	const health = stats.system_health || {};
	const outdatedTotal = Number(stats.outdated_total || 0);
	const hasFinishedJobs = recentJobs.some((j) => ['completed', 'failed', 'cancelled'].includes(j.status));
	const providerName = PROVIDER_LABELS[health.provider] || health.provider || 'AI';
	const packsComplete = (health.core_packs_needed || 0) === 0 || (health.core_packs_installed || 0) >= (health.core_packs_needed || 0);
	const planLabel = formatPlanName(health.license_plan);
	const windowDays = Number(stats.usage?.window_days || 30);

	const activityOptions = [
		...(hasProAddon
			? [
					{
						value: 'jobs',
						label: t('Riwayat antrean', 'Queue history'),
						accessory: <span className={styles.segmentCount}>{recentJobs.length}</span>,
					},
				]
			: []),
		{
			value: 'logs',
			label: t('Log API', 'API logs'),
			accessory: (
				<span className={`${styles.segmentCount} ${reqErrors > 0 ? styles.segmentCountDanger : ''}`}>
					{reqErrors > 0 ? `${reqErrors} err` : recentLogs.length}
				</span>
			),
		},
	];

	return (
		<div className={styles.page}>
			<header className={styles.header}>
				<div className={styles.headingGroup}>
					<h2 className={styles.title}>{t('Ringkasan', 'Overview')}</h2>
					<p className={styles.subtitle}>
						{outdatedTotal > 0
							? t(
									`${outdatedTotal} terjemahan perlu diperbarui setelah konten sumber berubah.`,
									`${outdatedTotal} translations need an update after source changes.`
								)
							: t(
									`${coverage.length} bahasa target aktif, memakai ${providerName}${health.model ? ` (${health.model})` : ''}`,
									`${coverage.length} active target languages using ${providerName}${health.model ? ` (${health.model})` : ''}`
								)}
					</p>
				</div>

				<div className={styles.actions}>
					{health.home_live_editor_url && (
						<a
							href={health.home_live_editor_url}
							target="_blank"
							rel="noopener noreferrer"
							className={styles.actionLink}
						>
							<ExternalLink size={15} strokeWidth={1.75} aria-hidden="true" />
							{t('Buka Live Translator', 'Open Live Translator')}
						</a>
					)}
					<Button size="sm" onClick={() => onNavigate(hasProAddon ? 'bulk' : 'content')}>
						<Languages size={15} strokeWidth={1.75} aria-hidden="true" />
						{outdatedTotal > 0
							? t(`Perbarui ${outdatedTotal} konten`, `Update ${outdatedTotal} outdated`)
							: hasProAddon
								? t('Terjemahkan massal', 'Bulk translate')
								: t('Terjemahkan konten', 'Translate content')}
					</Button>
				</div>
			</header>

			{loadError && (
				<Alert tone="danger" title={t('Gagal memperbarui data', 'Could not refresh overview')}>
					<span>{loadError}</span>
					<div className={styles.alertActions}>
						<Button variant="secondary" size="sm" onClick={() => load(true)}>
							{t('Coba lagi', 'Try again')}
						</Button>
					</div>
				</Alert>
			)}

			{showOnboarding && (
				<section className={styles.surfaceCard} aria-labelledby="mlbs-onboarding-heading">
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 id="mlbs-onboarding-heading" className={styles.surfaceTitle}>
								{t('Mulai dalam 3 langkah', 'Get started in 3 steps')}
							</h3>
							<p className={styles.surfaceMeta}>
								{t('Siapkan terjemahan otomatis BYOK tanpa biaya per kata', 'Configure BYOK translation with zero per-word fees')}
							</p>
						</div>
						<div className={styles.surfaceTools}>
							<Button variant="secondary" size="sm" onClick={() => onNavigate('wizard')}>
								{t('Buka panduan setup', 'Open setup wizard')}
							</Button>
							<Button variant="ghost" size="sm" onClick={dismissOnboarding}>
								{t('Tutup', 'Dismiss')}
							</Button>
						</div>
					</div>
					<div className={styles.stepList}>
						<div className={styles.stepRow}>
							<div className={styles.stepInfo}>
								<span className={styles.stepIndex}>1</span>
								<div className={styles.stepCopy}>
									<span className={styles.stepName}>{t('Pilih bahasa target', 'Choose target languages')}</span>
									<span className={styles.stepHint}>{t('Tentukan bahasa dan struktur URL publik', 'Select target locales and public URL format')}</span>
								</div>
							</div>
							<div className={styles.surfaceTools}>
								<Badge tone={ob.step_languages ? 'success' : 'neutral'} size="sm" dot>
									{ob.step_languages ? t('Selesai', 'Done') : t('Belum', 'Pending')}
								</Badge>
								<Button variant="ghost" size="sm" onClick={() => onNavigate('languages')}>
									{t('Atur bahasa', 'Configure')}
								</Button>
							</div>
						</div>

						<div className={styles.stepRow}>
							<div className={styles.stepInfo}>
								<span className={styles.stepIndex}>2</span>
								<div className={styles.stepCopy}>
									<span className={styles.stepName}>{t('Hubungkan kunci API AI', 'Connect AI API key')}</span>
									<span className={styles.stepHint}>{t('Gemini, DeepL, OpenAI, atau LibreTranslate', 'Gemini, DeepL, OpenAI, or LibreTranslate')}</span>
								</div>
							</div>
							<div className={styles.surfaceTools}>
								<Badge tone={ob.step_provider ? 'success' : 'neutral'} size="sm" dot>
									{ob.step_provider ? t('Selesai', 'Done') : t('Belum', 'Pending')}
								</Badge>
								<Button variant="ghost" size="sm" onClick={() => onNavigate('providers')}>
									{t('Atur provider', 'Configure')}
								</Button>
							</div>
						</div>

						<div className={styles.stepRow}>
							<div className={styles.stepInfo}>
								<span className={styles.stepIndex}>3</span>
								<div className={styles.stepCopy}>
									<span className={styles.stepName}>{t('Terjemahkan konten pertama', 'Translate first content')}</span>
									<span className={styles.stepHint}>
										{t('Terjemahkan artikel, halaman, atau buka Live Visual Editor', 'Translate posts, pages, or open the Live Visual Editor')}
									</span>
								</div>
							</div>
							<div className={styles.surfaceTools}>
								<Badge tone={ob.step_translation ? 'success' : 'neutral'} size="sm" dot>
									{ob.step_translation ? t('Selesai', 'Done') : t('Belum', 'Pending')}
								</Badge>
								<Button variant="secondary" size="sm" onClick={() => onNavigate(hasProAddon ? 'bulk' : 'content')}>
									{t('Mulai terjemahkan', 'Start translating')}
								</Button>
							</div>
						</div>
					</div>
				</section>
			)}

			<section className={styles.kpis} aria-label={t('Ringkasan metrik', 'Key metrics')}>
				<MetricCard
					label={t('Entri cache', 'Cached entries')}
					value={Number(stats.translations?.total_entries || 0)}
					change={
						Number(stats.translations?.manual_entries || 0) > 0
							? t(`${stats.translations.manual_entries} manual`, `${stats.translations.manual_entries} manual`)
							: undefined
					}
					context={t('Tersimpan di basis data WordPress', 'Stored in your WordPress database')}
				/>
				<MetricCard
					label={t('Objek diterjemahkan', 'Translated objects')}
					value={Number(stats.translations?.translated_objects || 0)}
					change={outdatedTotal > 0 ? `-${outdatedTotal} ${t('usang', 'outdated')}` : t('Sinkron', 'Synced')}
					context={
						outdatedTotal > 0
							? t('Ada konten sumber yang berubah', 'Source content changed since last sync')
							: t('Seluruh terjemahan sesuai sumber terbaru', 'All translations match the latest source')
					}
				/>
				<MetricCard
					label={t(`Karakter (${windowDays} hari)`, `Characters (${windowDays}d)`)}
					value={Number(stats.usage?.chars_in || 0)}
					change={reqErrors > 0 ? `-${reqErrors} error` : `+${Number(stats.usage?.requests_ok || 0)} ok`}
					context={t('Total masukan ke API dalam periode berjalan', 'Total API input in the current window')}
				/>
				<MetricCard
					label={t('Cakupan rata-rata', 'Average coverage')}
					value={avgCoverage}
					suffix="%"
					change={stats.is_pro_active ? planLabel || 'Pro' : t('Multibahasa', 'Multilingual')}
					context={t(
						`${coverage.length} bahasa target aktif`,
						`${coverage.length} active target languages`
					)}
				/>
			</section>

			<div className={styles.split}>
				<section className={styles.surfaceCard} aria-labelledby="mlbs-languages-heading">
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 id="mlbs-languages-heading" className={styles.surfaceTitle}>
								{t('Bahasa aktif', 'Active languages')}
							</h3>
							<p className={styles.surfaceMeta}>
								{t(`${coverage.length} bahasa target terpasang`, `${coverage.length} target languages configured`)}
							</p>
						</div>
						{canManage && (
							<Button variant="ghost" size="sm" onClick={() => onNavigate('languages')}>
								{t('Kelola bahasa', 'Manage languages')}
							</Button>
						)}
					</div>

					{coverage.length === 0 ? (
						<div className={styles.emptyWrap}>
							<EmptyState
								icon={<Globe size={24} strokeWidth={1.75} />}
								title={t('Belum ada bahasa target', 'No target languages yet')}
								description={t(
									'Tambahkan minimal satu bahasa target untuk mulai menerjemahkan situs WordPress Anda.',
									'Add at least one target language to start translating your WordPress site.'
								)}
								action={
									canManage ? (
										<Button variant="secondary" size="sm" onClick={() => onNavigate('languages')}>
											{t('Tambah bahasa', 'Add language')}
										</Button>
									) : null
								}
							/>
						</div>
					) : (
						<div className={styles.tableBody}>
							<SortableDataTable
								rows={coverage}
								columns={languageColumns}
								rowKey="locale"
								caption={t('Cakupan terjemahan per bahasa aktif', 'Translation coverage per active language')}
								defaultSort={{ key: 'percent', direction: 'desc' }}
							/>
						</div>
					)}
				</section>

				<section className={styles.surfaceCard} aria-labelledby="mlbs-health-heading">
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 id="mlbs-health-heading" className={styles.surfaceTitle}>
								{t('Status sistem', 'System status')}
							</h3>
							<p className={styles.surfaceMeta}>
								PHP {health.php_version || '8.2'}, WordPress {health.wp_version || '6.x'}
							</p>
						</div>
					</div>

					<dl className={styles.statusList}>
						<div className={styles.statusRow}>
							<dt className={styles.statusTerm}>
								<span className={styles.statusLabel}>{t('Provider AI', 'AI provider')}</span>
								<span className={styles.statusDetail}>
									{providerName}
									{health.model ? `, ${health.model}` : ''}
								</span>
							</dt>
							<dd className={styles.statusDesc}>
								<Badge tone={health.has_active_key ? 'success' : 'danger'} size="sm" dot>
									{health.has_active_key ? t('Siap', 'Ready') : t('Belum diatur', 'Missing key')}
								</Badge>
								{canManage && (
									<Button
										variant="secondary"
										size="sm"
										loading={testingAi}
										disabled={!health.has_active_key}
										onClick={runQuickAiTest}
									>
										{t('Tes', 'Test')}
									</Button>
								)}
							</dd>
						</div>

						<div className={styles.statusRow}>
							<dt className={styles.statusTerm}>
								<span className={styles.statusLabel}>{t('Permalink', 'Permalinks')}</span>
								<span className={`${styles.statusDetail} ${styles.monoSub}`}>
									{health.url_mode === 'query' ? '?lang=xx' : '/xx/'}
								</span>
							</dt>
							<dd className={styles.statusDesc}>
								<Badge tone={health.permalink_ok ? 'success' : 'danger'} size="sm" dot>
									{health.permalink_ok ? t('Aktif', 'Active') : t('Perlu flush', 'Needs flush')}
								</Badge>
								{canManage && (
									<Button
										variant="secondary"
										size="sm"
										loading={flushingPerma}
										onClick={runFlushPermalinks}
									>
										{t('Segarkan', 'Flush')}
									</Button>
								)}
							</dd>
						</div>

						{hasProAddon && (
							<>
								<div className={styles.statusRow}>
									<dt className={styles.statusTerm}>
										<span className={styles.statusLabel}>{t('Paket WP Core', 'WP Core packs')}</span>
										<span className={styles.statusDetail}>
											{health.core_packs_installed || 0} / {health.core_packs_needed || 0} {t('paket terpasang', 'packs installed')}
										</span>
									</dt>
									<dd className={styles.statusDesc}>
										<Badge tone={packsComplete ? 'success' : 'warning'} size="sm" dot>
											{packsComplete ? t('Lengkap', 'Complete') : t('Sebagian', 'Partial')}
										</Badge>
										<Button variant="ghost" size="sm" onClick={() => onNavigate('gettext')}>
											{t('Kelola', 'Manage')}
										</Button>
									</dd>
								</div>

								<div className={styles.statusRow}>
									<dt className={styles.statusTerm}>
										<span className={styles.statusLabel}>{t('Mesin antrean', 'Queue engine')}</span>
										<span className={styles.statusDetail}>{health.cron_engine || 'WP-Cron'}</span>
									</dt>
									<dd className={styles.statusDesc}>
										<Badge tone={health.wp_cron_disabled ? 'warning' : 'success'} size="sm" dot>
											{health.wp_cron_disabled ? 'DISABLE_WP_CRON' : t('Normal', 'Ready')}
										</Badge>
									</dd>
								</div>

								<div className={styles.statusRow}>
									<dt className={styles.statusTerm}>
										<span className={styles.statusLabel}>{t('Integrasi Pro', 'Pro integrations')}</span>
										<span className={styles.statusDetail}>WooCommerce, Elementor</span>
									</dt>
									<dd className={styles.statusDesc}>
										<div className={styles.integrationBadges}>
											<Badge tone={stats.woocommerce ? 'success' : 'neutral'} size="sm" dot>
												Woo {stats.woocommerce ? t('aktif', 'on') : t('nonaktif', 'off')}
											</Badge>
											<Badge tone={stats.elementor ? 'success' : 'neutral'} size="sm" dot>
												Elementor {stats.elementor ? t('aktif', 'on') : t('nonaktif', 'off')}
											</Badge>
										</div>
									</dd>
								</div>

								<div className={styles.statusRow}>
									<dt className={styles.statusTerm}>
										<span className={styles.statusLabel}>{t('Lisensi Pro', 'Pro license')}</span>
										<span className={styles.statusDetail}>
											{stats.is_pro_active
												? `${planLabel || 'Pro'}${health.license_expires_at === null ? ', Lifetime' : ''}`
												: t('Belum diaktifkan', 'Not activated')}
										</span>
									</dt>
									<dd className={styles.statusDesc}>
										<Badge tone={stats.is_pro_active ? 'info' : 'neutral'} size="sm" dot>
											{stats.is_pro_active ? 'Pro' : t('Nonaktif', 'Inactive')}
										</Badge>
										{canManage && (
											<Button variant="ghost" size="sm" onClick={() => onNavigate('license')}>
												{t('Lisensi', 'License')}
											</Button>
										)}
									</dd>
								</div>
							</>
						)}
					</dl>
				</section>
			</div>

			<section className={styles.surfaceCard} aria-labelledby="mlbs-activity-heading">
				<div className={styles.surfaceHead}>
					<div className={styles.activityHeaderLeft}>
						<h3 id="mlbs-activity-heading" className={styles.surfaceTitle}>
							{t('Aktivitas', 'Activity')}
						</h3>
						<SegmentedControl
							label={t('Pilih tampilan aktivitas', 'Select activity view')}
							options={activityOptions}
							value={activityTab}
							onValueChange={setActivityTab}
						/>
					</div>

					<div className={styles.surfaceTools}>
						{canManage && activityTab === 'jobs' && hasFinishedJobs && (
							<Button
								variant="ghost"
								size="sm"
								loading={clearingJobs}
								onClick={handleClearHistory}
							>
								<Trash2 size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Bersihkan riwayat', 'Clear history')}
							</Button>
						)}
						<Button
							variant="secondary"
							size="sm"
							loading={refreshing}
							onClick={() => load(true)}
						>
							<RefreshCw size={14} strokeWidth={1.75} aria-hidden="true" />
							{t('Muat ulang', 'Refresh')}
						</Button>
					</div>
				</div>

				{activityTab === 'jobs' ? (
					recentJobs.length === 0 ? (
						<div className={styles.emptyWrap}>
							<EmptyState
								icon={<History size={24} strokeWidth={1.75} />}
								title={t('Belum ada riwayat antrean', 'No queue jobs yet')}
								description={t(
									'Antrean terjemahan massal yang Anda jalankan akan tercatat di sini beserta status dan progresnya.',
									'Bulk translation jobs you run appear here with live progress and status.'
								)}
								action={
									<Button variant="secondary" size="sm" onClick={() => onNavigate('bulk')}>
										{t('Buka terjemahan massal', 'Open bulk translate')}
									</Button>
								}
							/>
						</div>
					) : (
						<div className={styles.tableBody}>
							<SortableDataTable
								rows={recentJobs}
								columns={jobColumns}
								rowKey="id"
								caption={t('Riwayat antrean terjemahan terbaru', 'Recent translation queue history')}
								defaultSort={{ key: 'id', direction: 'desc' }}
							/>
						</div>
					)
				) : recentLogs.length === 0 ? (
					<div className={styles.emptyWrap}>
						<EmptyState
							icon={<ScrollText size={24} strokeWidth={1.75} />}
							title={t('Belum ada log API', 'No API logs yet')}
							description={t(
								'Catatan permintaan ke provider AI dan pesan error akan muncul di sini secara otomatis.',
								'Requests sent to your AI provider and diagnostic errors appear here automatically.'
							)}
						/>
					</div>
				) : (
					<div className={styles.tableBody}>
						<SortableDataTable
							rows={recentLogs}
							columns={logColumns}
							rowKey="id"
							caption={t('Log permintaan API terbaru', 'Recent AI API request logs')}
							defaultSort={{ key: 'created_at', direction: 'desc' }}
						/>
					</div>
				)}
			</section>
		</div>
	);
}
