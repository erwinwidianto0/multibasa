import { useEffect, useMemo, useState } from '@wordpress/element';
import {
	ArrowUpRight,
	ExternalLink,
	Globe,
	Languages,
	RefreshCw,
	ScrollText,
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

const ADDONS_DISMISS_KEY = 'mlbs_optional_addons_dismissed_v1';

const OPTIONAL_ADDONS = [
	{
		id: 'seo-meta',
		titleId: 'SEO Meta (Yoast, Rank Math, AIOSEO & SEOPress)',
		titleEn: 'SEO Meta (Yoast, Rank Math, AIOSEO & SEOPress)',
		descId: 'Terjemahan judul SEO, meta description, focus keyword, tag OpenGraph/Twitter, dan meta WordPress inti.',
		descEn: 'Translate SEO titles, meta descriptions, focus keywords, OpenGraph/Twitter tags, and fallback meta.',
	},
	{
		id: 'utf8-slugs',
		titleId: 'Translated UTF-8 URL Slugs',
		titleEn: 'Translated UTF-8 URL Slugs',
		descId: 'Slug URL Unicode per bahasa untuk Post, Halaman, Produk WooCommerce, dan CPT beserta routing anti-404.',
		descEn: 'Localized Unicode URL slugs for posts, pages, WooCommerce products, and CPTs with anti-404 routing.',
	},
	{
		id: 'xml-sitemaps',
		titleId: 'Multilingual XML Sitemaps',
		titleEn: 'Multilingual XML Sitemaps',
		descId: 'Mendaftarkan sitemap XML terpisah per bahasa di wp-sitemap.xml lengkap dengan permalink slug terjemahan.',
		descEn: 'Registers per-language XML sitemap providers inside wp-sitemap.xml including localized slugs.',
	},
	{
		id: 'bulk-auto',
		titleId: 'Async Bulk Queue & Auto-Translate',
		titleEn: 'Async Bulk Queue & Auto-Translate',
		descId: 'Antrean latar belakang Action Scheduler/WP-Cron, terjemahan seluruh situs 1 klik, dan otomatis saat publish/update.',
		descEn: 'Background Action Scheduler/WP-Cron queues, 1-click full-site sync, and publish/update triggers.',
	},
	{
		id: 'analytics',
		titleId: 'Cookieless Local & Realtime Analytics',
		titleEn: 'Cookieless Local & Realtime Analytics',
		descId: 'Statistik kunjungan dan perpindahan bahasa lokal tanpa cookie atau IP mentah, menghormati DNT/GPC, plus ekspor CSV.',
		descEn: 'Cookie-free local traffic and language-switch stats with zero raw IPs, DNT/GPC respect, and CSV export.',
	},
	{
		id: 'agency-branding',
		titleId: 'Agency White-Label',
		titleEn: 'Agency White-Label',
		descId: 'Penyesuaian nama plugin dan label menu WP Admin untuk proyek situs klien agensi.',
		descEn: 'Custom plugin display name and WP Admin menu label customization for client agency websites.',
	},
];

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
	const [addonsDismissed, setAddonsDismissed] = useState(() => {
		try {
			return typeof window !== 'undefined' && window.localStorage?.getItem(ADDONS_DISMISS_KEY) === '1';
		} catch (_e) {
			return false;
		}
	});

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

	const dismissOptionalAddons = () => {
		setAddonsDismissed(true);
		try {
			window.localStorage?.setItem(ADDONS_DISMISS_KEY, '1');
		} catch (_e) {
			// Ignore storage failures in strict private-browsing contexts.
		}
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
					label={t('Cakupan rata-rata', 'Average coverage')}
					value={avgCoverage}
					suffix="%"
					change={t('Multibahasa', 'Multilingual')}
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

			{canManage && extensions.length === 0 && !addonsDismissed && (
				<section className={styles.surfaceCard} aria-labelledby="mlbs-addons-heading">
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 id="mlbs-addons-heading" className={styles.surfaceTitle}>
								{t('Add-on Opsional', 'Optional Add-ons')}
							</h3>
							<p className={styles.surfaceMeta}>
								{t(
									'Semua fitur inti terbuka penuh tanpa batas bahasa. Untuk kebutuhan otomasi SEO lanjutan dan analitik, tersedia plugin pendamping terpisah (MultiBasa Pro) di luar WordPress.org.',
									'All core features are unlocked with unlimited languages. Additional SEO automation and analytics modules are available separately as a standalone companion plugin (MultiBasa Pro) outside WordPress.org.'
								)}
							</p>
						</div>
						<div className={styles.surfaceTools}>
							<a
								href="https://multibasa.com/"
								target="_blank"
								rel="noopener noreferrer"
								className={styles.actionLink}
							>
								<span>{t('Kunjungi multibasa.com', 'Visit multibasa.com')}</span>
								<ExternalLink size={14} strokeWidth={1.75} aria-hidden="true" />
							</a>
							<Button variant="ghost" size="sm" onClick={dismissOptionalAddons}>
								{t('Tutup', 'Dismiss')}
							</Button>
						</div>
					</div>

					<dl className={styles.addonsGrid}>
						{OPTIONAL_ADDONS.map((addon) => (
							<div key={addon.id} className={styles.addonItem}>
								<dt className={styles.addonTitle}>{t(addon.titleId, addon.titleEn)}</dt>
								<dd className={styles.addonDesc}>{t(addon.descId, addon.descEn)}</dd>
							</div>
						))}
					</dl>
				</section>
			)}
		</div>
	);
}
