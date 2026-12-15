import { useEffect, useMemo, useState } from '@wordpress/element';
import {
	ArrowUpRight,
	ExternalLink,
	Globe,
	Languages,
	RefreshCw,
	ScrollText,
	Sparkles,
} from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import { collectExtensionItems, renderExtensionSlots, useAdminExtensions } from '../utils/extensions';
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
	canManage = true,
	refreshTick = 0,
	primaryTab = 'content',
	primaryLabel = '',
	onSettingsUpdated,
	onNavigate,
	onOpenContent,
	onNotify,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const numLocale = uiLang === 'en' ? 'en-US' : 'id-ID';
	const extensions = useAdminExtensions();
	const [stats, setStats] = useState(null);
	const [loading, setLoading] = useState(true);
	const [refreshing, setRefreshing] = useState(false);
	const [loadError, setLoadError] = useState('');
	const [testingAi, setTestingAi] = useState(false);
	const [flushingPerma, setFlushingPerma] = useState(false);
	const [activityTab, setActivityTab] = useState(null);
	const [coverageLocale, setCoverageLocale] = useState('all');
	const [reviewDismissed, setReviewDismissed] = useState(() => Boolean(settings?.review_notice_dismissed));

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
	}, [refreshTick]);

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

	const dismissReviewNotice = () => {
		setReviewDismissed(true);
		api.saveSettings({ review_notice_dismissed: true })
			.then((res) => {
				if (res?.settings) {
					onSettingsUpdated?.(res.settings);
				}
				setStats((prev) => (prev ? { ...prev, review_notice: { dismissed: true } } : prev));
			})
			.catch((e) => {
				setReviewDismissed(false);
				onNotify(e.message || t('Gagal menyimpan status pemberitahuan.', 'Failed to dismiss notice.'), 'err');
			});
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

	const coverage = Array.isArray(stats?.language_coverage) ? stats.language_coverage : [];
	const siteCoverage = stats?.site_coverage || null;
	const siteScopes = Array.isArray(siteCoverage?.scopes) ? siteCoverage.scopes : [];
	const recentLogs = Array.isArray(stats?.recent_logs) ? stats.recent_logs : [];
	const reqErrors = Number(stats?.usage?.requests_error || 0);

	const avgCoverage = useMemo(() => {
		if (siteCoverage && typeof siteCoverage.overall_percent === 'number') {
			return Math.max(0, Math.min(100, Number(siteCoverage.overall_percent)));
		}
		if (coverage.length === 0) return 0;
		const sum = coverage.reduce((acc, item) => acc + Number(item.percent || 0), 0);
		return Math.round(sum / coverage.length);
	}, [coverage, siteCoverage]);

	const activeScopeSummary = useMemo(() => {
		const useSingle = coverageLocale !== 'all' && coverage.some((c) => c.locale === coverageLocale);
		const rows = siteScopes.map((sc) => {
			const bucket = useSingle && sc.per_locale?.[coverageLocale] ? sc.per_locale[coverageLocale] : sc;
			return {
				key: sc.key,
				label: uiLang === 'en' ? sc.label_en : sc.label_id,
				tab: sc.tab || 'content',
				subtab: sc.subtab || '',
				total: Number(bucket.total || 0),
				translated: Number(bucket.translated || 0),
				outdated: Number(bucket.outdated || 0),
				remaining: Number(bucket.remaining || 0),
				percent: Number(bucket.percent ?? 100),
			};
		});
		const total = rows.reduce((a, r) => a + r.total, 0);
		const translated = rows.reduce((a, r) => a + r.translated, 0);
		const outdated = rows.reduce((a, r) => a + r.outdated, 0);
		const remaining = rows.reduce((a, r) => a + r.remaining, 0);
		let percent = total > 0 ? Math.round((translated / total) * 100) : 100;
		if (remaining > 0 && percent >= 100) percent = 99;
		if (translated > 0 && percent <= 0) percent = 1;
		return {
			rows,
			total,
			translated,
			outdated,
			remaining,
			percent,
			selectedLocale: useSingle ? coverageLocale : 'all',
		};
	}, [siteScopes, coverage, coverageLocale, uiLang]);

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
				render: (_val, row) => {
					const hasSiteStats = typeof row.site_total === 'number' && row.site_total > 0;
					const doneCount = hasSiteStats ? row.site_translated : row.translated_posts;
					const totCount = hasSiteStats ? row.site_total : row.total_posts;
					const remCount = hasSiteStats ? Number(row.site_remaining || 0) : Math.max(0, totCount - doneCount);
					return (
						<div className={styles.coverageCell}>
							<Progress
								value={Number(row.percent || 0)}
								label={t(`${doneCount}/${totCount} item situs`, `${doneCount}/${totCount} site items`)}
								showValue
							/>
							<div className={styles.coverageMeta}>
								{remCount > 0 ? (
									<span className={styles.warnText}>
										{t(`${remCount} belum diterjemahkan`, `${remCount} untranslated`)}
										{Number(row.outdated_posts || 0) > 0
											? t(` · ${row.outdated_posts} usang`, ` · ${row.outdated_posts} outdated`)
											: ''}
									</span>
								) : (
									<span className={styles.monoSub}>
										{t('100% seluruh cakupan selesai', '100% all scopes complete')}
									</span>
								)}
							</div>
						</div>
					);
				},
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
	const showReviewInvite =
		canManage &&
		!showOnboarding &&
		!reviewDismissed &&
		!settings?.review_notice_dismissed &&
		!stats.review_notice?.dismissed &&
		(Number(stats.translations?.translated_objects || 0) >= 3 ||
			Number(stats.translations?.total_entries || 0) >= 10);
	const health = stats.system_health || {};
	const outdatedTotal = Number(stats.outdated_total || 0);
	const providerName = PROVIDER_LABELS[health.provider] || health.provider || 'AI';
	const packsComplete = (health.core_packs_needed || 0) === 0 || (health.core_packs_installed || 0) >= (health.core_packs_needed || 0);
	const windowDays = Number(stats.usage?.window_days || 30);
	const ctaLabel = primaryLabel || t('Terjemahkan konten', 'Translate content');

	const extraActivityTabs = collectExtensionItems(extensions, 'dashboardActivityTabs', {
		stats,
		uiLang,
		canManage,
		onNavigate,
		onNotify,
		onReload: () => load(true),
	});
	const logsActivityTab = {
		id: 'logs',
		label: t('Log API', 'API logs'),
		accessory: (
			<span className={`${styles.segmentCount} ${reqErrors > 0 ? styles.segmentCountDanger : ''}`}>
				{reqErrors > 0 ? `${reqErrors} err` : recentLogs.length}
			</span>
		),
		render: () =>
			recentLogs.length === 0 ? (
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
			),
	};
	const allActivityTabs = [...extraActivityTabs, logsActivityTab];
	const resolvedActivityId = allActivityTabs.some((item) => item.id === activityTab)
		? activityTab
		: allActivityTabs[0].id;
	const currentActivityTab = allActivityTabs.find((item) => item.id === resolvedActivityId) || logsActivityTab;
	const activityOptions = allActivityTabs.map((item) => ({
		value: item.id,
		label: item.label,
		accessory: item.accessory,
	}));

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
					<Button size="sm" onClick={() => onNavigate(primaryTab)}>
						<Languages size={15} strokeWidth={1.75} aria-hidden="true" />
						{outdatedTotal > 0
							? t(`Perbarui ${outdatedTotal} konten`, `Update ${outdatedTotal} outdated`)
							: ctaLabel}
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
								<Button variant="secondary" size="sm" onClick={() => onNavigate(primaryTab)}>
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
					label={t('Kelengkapan situs', 'Site completion')}
					value={avgCoverage}
					suffix="%"
					change={
						Number(siteCoverage?.remaining_units || 0) > 0
							? t(`${Number(siteCoverage.remaining_units).toLocaleString(numLocale)} belum`, `${Number(siteCoverage.remaining_units).toLocaleString(numLocale)} left`)
							: t('100% selesai', '100% done')
					}
					context={
						siteCoverage && Number(siteCoverage.total_units || 0) > 0
							? t(
									`${Number(siteCoverage.translated_units || 0).toLocaleString(numLocale)}/${Number(siteCoverage.total_units || 0).toLocaleString(numLocale)} item di ${coverage.length} bahasa`,
									`${Number(siteCoverage.translated_units || 0).toLocaleString(numLocale)}/${Number(siteCoverage.total_units || 0).toLocaleString(numLocale)} items across ${coverage.length} languages`
								)
							: t(
									`${coverage.length} bahasa target aktif`,
									`${coverage.length} active target languages`
								)
					}
				/>
			</section>

			{coverage.length > 0 && activeScopeSummary.rows.length > 0 && (
				<section className={styles.surfaceCard} aria-labelledby="mlbs-site-coverage-heading">
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 id="mlbs-site-coverage-heading" className={styles.surfaceTitle}>
								{t('Kelengkapan terjemahan situs', 'Site translation coverage')}
							</h3>
							<p className={styles.surfaceMeta}>
								{activeScopeSummary.remaining > 0
									? t(
											`${activeScopeSummary.percent}% selesai · ${activeScopeSummary.translated.toLocaleString(numLocale)}/${activeScopeSummary.total.toLocaleString(numLocale)} item sudah diterjemahkan, ${activeScopeSummary.remaining.toLocaleString(numLocale)} belum diterjemahkan${activeScopeSummary.outdated > 0 ? ` (${activeScopeSummary.outdated} usang)` : ''}`,
											`${activeScopeSummary.percent}% complete · ${activeScopeSummary.translated.toLocaleString(numLocale)}/${activeScopeSummary.total.toLocaleString(numLocale)} items translated, ${activeScopeSummary.remaining.toLocaleString(numLocale)} untranslated${activeScopeSummary.outdated > 0 ? ` (${activeScopeSummary.outdated} outdated)` : ''}`
										)
									: t(
											`100% selesai · seluruh ${activeScopeSummary.total.toLocaleString(numLocale)} item database & katalog telah diterjemahkan`,
											`100% complete · all ${activeScopeSummary.total.toLocaleString(numLocale)} database & catalog items are translated`
										)}
							</p>
						</div>
						<div className={styles.surfaceTools}>
							{coverage.length <= 4 ? (
								<SegmentedControl
									value={activeScopeSummary.selectedLocale}
									onValueChange={(val) => setCoverageLocale(val)}
									label={t('Filter bahasa cakupan', 'Filter coverage language')}
									options={[
										{ value: 'all', label: t(`Semua (${coverage.length})`, `All (${coverage.length})`) },
										...coverage.map((c) => ({
											value: c.locale,
											label: String(c.code || c.locale).toUpperCase(),
										})),
									]}
								/>
							) : (
								<select
									className={styles.scopeLangSelect}
									value={activeScopeSummary.selectedLocale}
									onChange={(e) => setCoverageLocale(e.target.value)}
									aria-label={t('Filter bahasa cakupan', 'Filter coverage language')}
								>
									<option value="all">{t(`Semua bahasa (${coverage.length})`, `All languages (${coverage.length})`)}</option>
									{coverage.map((c) => (
										<option key={c.locale} value={c.locale}>
											{c.native} ({c.locale})
										</option>
									))}
								</select>
							)}
							{canManage && activeScopeSummary.remaining > 0 ? (
								<Button
									size="sm"
									onClick={() =>
										onOpenContent
											? onOpenContent({
													tab: primaryTab,
													openTranslateAll: true,
													locale: activeScopeSummary.selectedLocale !== 'all' ? activeScopeSummary.selectedLocale : '',
												})
											: onNavigate(primaryTab)
									}
								>
									<Sparkles size={14} strokeWidth={1.75} aria-hidden="true" />
									{t(
										`Terjemahkan ${activeScopeSummary.remaining.toLocaleString(numLocale)} belum`,
										`Translate ${activeScopeSummary.remaining.toLocaleString(numLocale)} remaining`
									)}
								</Button>
							) : (
								<Badge tone="success" size="sm" dot>
									{t('100% Lengkap', '100% Complete')}
								</Badge>
							)}
						</div>
					</div>

					<div className={styles.scopeGrid}>
						{activeScopeSummary.rows.map((row) => {
							const isEmpty = row.total === 0;
							const isComplete = !isEmpty && row.remaining === 0;
							return (
								<div key={row.key} className={styles.scopeRow}>
									<div className={styles.scopeRowHead}>
										<span className={styles.scopeRowTitle}>{row.label}</span>
										<div className={styles.scopeRowRight}>
											{isEmpty ? (
												<Badge tone="neutral" size="sm">
													{t('0 item', '0 items')}
												</Badge>
											) : isComplete ? (
												<Badge tone="success" size="sm" dot>
													{t('Selesai', 'Done')}
												</Badge>
											) : (
												<Badge tone={row.outdated > 0 ? 'warning' : 'neutral'} size="sm" dot>
													{t(`${row.remaining} belum`, `${row.remaining} left`)}
												</Badge>
											)}
											<button
												type="button"
												className={styles.scopeActionLink}
												onClick={() =>
													onOpenContent
														? onOpenContent({ tab: row.tab, subtab: row.subtab })
														: onNavigate(row.tab)
												}
											>
												{t('Kelola', 'Manage')}
											</button>
										</div>
									</div>
									<Progress
										value={isEmpty ? 100 : row.percent}
										label={
											isEmpty
												? t('Tidak ada item untuk diterjemahkan', 'No items to translate')
												: t(
														`${row.translated.toLocaleString(numLocale)}/${row.total.toLocaleString(numLocale)} selesai${row.outdated > 0 ? ` · ${row.outdated} usang` : ''}`,
														`${row.translated.toLocaleString(numLocale)}/${row.total.toLocaleString(numLocale)} done${row.outdated > 0 ? ` · ${row.outdated} outdated` : ''}`
													)
										}
										showValue={!isEmpty}
									/>
								</div>
							);
						})}
					</div>

					<div className={styles.scopeFootNote}>
						{t(
							'Catatan jujur: persentase di atas menghitung seluruh konten database, blok template, opsi tema/plugin, dan katalog .po/.mo aktif. Teks yang ditulis langsung (hardcoded) di file PHP tema tanpa fungsi __() atau disuntikkan JavaScript pihak ketiga dapat diterjemahkan melalui Live Visual Editor.',
							'Transparent note: percentages above track all database content, template blocks, theme/plugin options, and active .po/.mo catalogs. Strings hardcoded directly inside theme PHP files without __() or injected by third-party JavaScript can be translated via the Live Visual Editor.'
						)}
					</div>
				</section>
			)}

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
								{canManage && (
									<Button variant="ghost" size="sm" onClick={() => onNavigate('gettext')}>
										{t('Kelola', 'Manage')}
									</Button>
								)}
							</dd>
						</div>

						<div className={styles.statusRow}>
							<dt className={styles.statusTerm}>
								<span className={styles.statusLabel}>{t('Integrasi ekosistem', 'Ecosystem integrations')}</span>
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

						{renderExtensionSlots(extensions, 'dashboardHealthRows', {
							stats,
							health,
							uiLang,
							onNavigate,
							onNotify,
						})}
					</dl>
				</section>
			</div>

			{stats.compatibility && (
				<section className={styles.surfaceCard} aria-labelledby="mlbs-compat-heading" data-mlbs-compat-card="1">
					<div className={styles.surfaceHead}>
						<div>
							<h3 id="mlbs-compat-heading" className={styles.surfaceTitle}>
								{t('Kompatibilitas', 'Compatibility')}
							</h3>
							<p className={styles.statusDetail} style={{ marginTop: '2px' }}>
								{t(
									'Profil deteksi aktif untuk tema/plugin populer serta pembacaan file konfigurasi bahasa (wpml-config.xml).',
									'Active detection profiles for popular themes/plugins and language configuration files (wpml-config.xml).'
								)}
							</p>
						</div>
						{canManage && (stats.compatibility.language_config?.admin_texts_count || 0) > 0 && (
							<Button
								variant="secondary"
								size="sm"
								onClick={() => {
									try {
										const u = new URL(window.location.href);
										u.searchParams.set('page', 'multibasa-content');
										u.searchParams.set('subtab', 'admin-texts');
										window.location.href = u.toString();
									} catch (_) {
										onNavigate('content');
									}
								}}
							>
								{t('Kelola Opsi Tema & Plugin', 'Manage Theme & Plugin Options')}
							</Button>
						)}
					</div>

					{Array.isArray(stats.compatibility.conflicts) && stats.compatibility.conflicts.length > 0 && (
						<div style={{ marginBottom: '14px' }} data-mlbs-conflict-alert="1">
							<Alert
								variant="warning"
								title={t('Terdeteksi plugin multibahasa lain yang aktif', 'Another multilingual plugin is active')}
							>
								{t(
									`Plugin berikut aktif bersamaan dengan MultiBasa: ${stats.compatibility.conflicts.map((c) => c.name + (c.version ? ' ' + c.version : '')).join(', ')}. Menjalankan dua plugin terjemahan sekaligus dapat menimbulkan konflik URL, hreflang, dan gettext. Nonaktifkan salah satu plugin multibahasa agar situs stabil.`,
									`The following multilingual plugin(s) are active alongside MultiBasa: ${stats.compatibility.conflicts.map((c) => c.name + (c.version ? ' ' + c.version : '')).join(', ')}. Running multiple translation plugins simultaneously may cause URL routing, hreflang, and gettext conflicts. Keep only one multilingual plugin active.`
								)}
							</Alert>
						</div>
					)}

					<dl className={styles.statusList}>
						<div className={styles.statusRow}>
							<dt className={styles.statusTerm}>
								<span className={styles.statusLabel}>{t('Profil kompatibilitas aktif', 'Active compatibility profiles')}</span>
								<span className={styles.statusDetail}>
									{t('Region header/footer, toggle menu mobile, pengecualian harga/counter, dan klon slider.', 'Header/footer regions, mobile menu toggles, price/counter exclusions, and slider clones.')}
								</span>
							</dt>
							<dd className={styles.statusDesc}>
								<div className={styles.integrationBadges} style={{ flexWrap: 'wrap', justifyContent: 'flex-end' }}>
									{Array.isArray(stats.compatibility.active_profiles) && stats.compatibility.active_profiles.length > 0 ? (
										stats.compatibility.active_profiles.map((prof) => (
											<Badge key={prof.id} tone="success" size="sm" dot>
												{prof.label}
											</Badge>
										))
									) : (
										<Badge tone="neutral" size="sm">
											{t('Mode deteksi generik aktif', 'Generic detection active')}
										</Badge>
									)}
								</div>
							</dd>
						</div>

						<div className={styles.statusRow}>
							<dt className={styles.statusTerm}>
								<span className={styles.statusLabel}>{t('Konfigurasi bahasa (wpml-config.xml)', 'Language configuration (wpml-config.xml)')}</span>
								<span className={styles.statusDetail}>
									{stats.compatibility.language_config?.files_count
										? t(
												`${stats.compatibility.language_config.files_count} file terbaca · ${stats.compatibility.language_config.admin_texts_count || 0} teks opsi · ${stats.compatibility.language_config.custom_fields_count || 0} custom field`,
												`${stats.compatibility.language_config.files_count} file(s) loaded · ${stats.compatibility.language_config.admin_texts_count || 0} option keys · ${stats.compatibility.language_config.custom_fields_count || 0} custom fields`
											)
										: t('Tema/plugin aktif belum menyertakan wpml-config.xml.', 'Active theme/plugins do not ship wpml-config.xml.')}
								</span>
							</dt>
							<dd className={styles.statusDesc}>
								<div className={styles.integrationBadges} style={{ flexWrap: 'wrap', justifyContent: 'flex-end' }}>
									{Array.isArray(stats.compatibility.language_config?.files) && stats.compatibility.language_config.files.length > 0 ? (
										stats.compatibility.language_config.files.map((cf) => (
											<Badge key={cf.slug} tone="neutral" size="sm">
												{cf.label} ({cf.admin_texts_count || 0})
											</Badge>
										))
									) : (
										<Badge tone="neutral" size="sm">0</Badge>
									)}
								</div>
							</dd>
						</div>
					</dl>
				</section>
			)}

			<section className={styles.surfaceCard} aria-labelledby="mlbs-activity-heading">
				<div className={styles.surfaceHead}>
					<div className={styles.activityHeaderLeft}>
						<h3 id="mlbs-activity-heading" className={styles.surfaceTitle}>
							{allActivityTabs.length > 1 ? t('Aktivitas', 'Activity') : t('Log API', 'API logs')}
						</h3>
						{allActivityTabs.length > 1 ? (
							<SegmentedControl
								label={t('Pilih tampilan aktivitas', 'Select activity view')}
								options={activityOptions}
								value={currentActivityTab.id}
								onValueChange={setActivityTab}
							/>
						) : (
							logsActivityTab.accessory
						)}
					</div>

					<div className={styles.surfaceTools}>
						{currentActivityTab.headerActions}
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

				{currentActivityTab.render()}
			</section>

			{showReviewInvite && (
				<section className={styles.surfaceCard} aria-labelledby="mlbs-review-invite-heading">
					<div className={styles.surfaceHead} style={{ borderBottom: 0 }}>
						<div className={styles.surfaceTitleGroup}>
							<h3 id="mlbs-review-invite-heading" className={styles.surfaceTitle}>
								{t('Merasa terbantu dengan MultiBasa?', 'Finding MultiBasa useful?')}
							</h3>
							<p className={styles.surfaceMeta}>
								{t(
									'Jika MultiBasa membantu mengelola situs multibahasa Anda, berbagi ulasan jujur di WordPress.org sangat membantu pengembangan selanjutnya. Jika mengalami kendala, forum dukungan kami selalu terbuka.',
									'If MultiBasa makes managing your multilingual site easier, sharing an honest review on WordPress.org helps other WordPress users discover it. Need help first? Our support forum is always open.'
								)}
							</p>
						</div>
						<div className={styles.surfaceTools}>
							<a
								href="https://wordpress.org/support/plugin/multibasa/reviews/#new-post"
								target="_blank"
								rel="noopener noreferrer"
								className={styles.actionLink}
								onClick={dismissReviewNotice}
							>
								<span>{t('Tulis ulasan jujur', 'Leave an honest review')}</span>
								<ExternalLink size={14} strokeWidth={1.75} aria-hidden="true" />
							</a>
							<a
								href="https://wordpress.org/support/plugin/multibasa/"
								target="_blank"
								rel="noopener noreferrer"
								className={styles.actionLink}
							>
								<span>{t('Forum dukungan', 'Support forum')}</span>
								<ExternalLink size={14} strokeWidth={1.75} aria-hidden="true" />
							</a>
							<Button variant="ghost" size="sm" onClick={dismissReviewNotice}>
								{t('Tutup', 'Dismiss')}
							</Button>
						</div>
					</div>
				</section>
			)}
		</div>
	);
}
