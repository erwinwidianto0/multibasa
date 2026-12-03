import { useEffect, useMemo, useState } from '@wordpress/element';
import {
	ArrowRight,
	BarChart3,
	Download,
	ExternalLink,
	Globe,
	Monitor,
	RefreshCw,
	Settings2,
	Smartphone,
	Tablet,
	Trash2,
	User,
	X,
} from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import { Alert } from '../components/arc/alert/alert';
import { Badge } from '../components/arc/badge/badge';
import { Button } from '../components/arc/button/button';
import { ConfirmMorph } from '../components/arc/confirm-morph/confirm-morph';
import { EmptyState } from '../components/arc/empty-state/empty-state';
import { MetricCard } from '../components/arc/metric-card/metric-card';
import { Progress } from '../components/arc/progress/progress';
import { SearchField } from '../components/arc/search-field/search-field';
import SegmentedControl from '../components/arc/segmented-control/segmented-control';
import { Skeleton } from '../components/arc/skeleton/skeleton';
import { SortableDataTable } from '../components/arc/sortable-data-table/sortable-data-table';
import { Switch } from '../components/arc/switch/switch';
import styles from './AnalyticsTab.module.css';

const SOURCE_LABELS = {
	id: {
		page_load: 'Buka Langsung',
		switcher: 'Switcher',
		floating: 'Floating Pill',
		nav_menu: 'Menu Navigasi',
		detect_banner: 'Banner Bahasa',
		elementor: 'Widget Elementor',
		block: 'Blok Switcher',
		url_direct: 'URL Langsung',
	},
	en: {
		page_load: 'Direct Open',
		switcher: 'Switcher',
		floating: 'Floating Pill',
		nav_menu: 'Nav Menu',
		detect_banner: 'Auto Banner',
		elementor: 'Elementor Widget',
		block: 'Switcher Block',
		url_direct: 'Direct URL',
	},
};

const ROLE_LABELS = {
	id: {
		guest: 'Tamu',
		customer: 'Customer',
		member: 'Member',
		editor: 'Editor',
		admin: 'Admin',
	},
	en: {
		guest: 'Guest',
		customer: 'Customer',
		member: 'Member',
		editor: 'Editor',
		admin: 'Admin',
	},
};

function DeviceIcon({ type }) {
	if (type === 'mobile') return <Smartphone size={13} strokeWidth={1.75} aria-hidden="true" />;
	if (type === 'tablet') return <Tablet size={13} strokeWidth={1.75} aria-hidden="true" />;
	return <Monitor size={13} strokeWidth={1.75} aria-hidden="true" />;
}

function DailyTrendChart({ series, uiLang }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [hoverIdx, setHoverIdx] = useState(null);

	const maxTotal = useMemo(() => {
		let maxVal = 1;
		series.forEach((pt) => {
			const total = Number(pt.default_views || 0) + Number(pt.secondary_views || 0);
			if (total > maxVal) maxVal = total;
		});
		return maxVal;
	}, [series]);

	const activePoint =
		hoverIdx !== null && series[hoverIdx]
			? series[hoverIdx]
			: series.length > 0
			? series[series.length - 1]
			: null;

	const svgWidth = 680;
	const svgHeight = 186;
	const padTop = 14;
	const padBottom = 26;
	const plotHeight = svgHeight - padTop - padBottom;
	const count = Math.max(1, series.length);
	const step = svgWidth / count;
	const barW = Math.max(4, Math.min(24, step * 0.58));

	// Display sparse readable axis labels (max ~7 labels).
	const labelStride = count <= 8 ? 1 : Math.ceil(count / 7);

	return (
		<section className={styles.surfaceCard} aria-label={t('Tren kunjungan dan switch', 'Visits and switch trend')}>
			<div className={styles.surfaceHead}>
				<div className={styles.surfaceTitleGroup}>
					<h3 className={styles.surfaceTitle}>{t('Tren Bahasa Harian', 'Language Traffic Trend')}</h3>
					<p className={styles.surfaceMeta}>
						{t('Perbandingan halaman bahasa asli vs terjemahan', 'Default vs translated language page views')}
					</p>
				</div>
				{activePoint && (
					<div className={styles.hoverReadout}>
						<strong>{activePoint.label}</strong>
						<span>·</span>
						<span>{t('Terjemahan', 'Translated')}: {activePoint.secondary_views}</span>
						<span>·</span>
						<span>{t('Asli', 'Default')}: {activePoint.default_views}</span>
						<span>·</span>
						<span>Switch: {activePoint.switches}</span>
					</div>
				)}
			</div>

			<div className={styles.chartWrap}>
				<svg
					viewBox={`0 0 ${svgWidth} ${svgHeight}`}
					className={styles.chartSvg}
					role="img"
					aria-label={t('Grafik batang kunjungan harian per bahasa', 'Daily language traffic bar chart')}
					onMouseLeave={() => setHoverIdx(null)}
				>
					{[0.25, 0.5, 0.75, 1].map((ratio) => {
						const y = padTop + plotHeight * (1 - ratio);
						return (
							<line
								key={ratio}
								x1="0"
								y1={y}
								x2={svgWidth}
								y2={y}
								stroke="#e2e8f0"
								strokeDasharray="3 3"
								strokeWidth="1"
							/>
						);
					})}

					{series.map((pt, idx) => {
						const defViews = Number(pt.default_views || 0);
						const secViews = Number(pt.secondary_views || 0);
						const switches = Number(pt.switches || 0);
						const total = defViews + secViews;

						const xCenter = idx * step + step / 2;
						const x = xCenter - barW / 2;

						const secH = total > 0 ? Math.max(secViews > 0 ? 3 : 0, (secViews / maxTotal) * plotHeight) : 0;
						const defH = total > 0 ? Math.max(defViews > 0 ? 3 : 0, (defViews / maxTotal) * plotHeight) : 0;
						const ySec = padTop + plotHeight - secH;
						const yDef = ySec - defH;
						const isHovered = hoverIdx === idx;
						const showLabel = idx % labelStride === 0 || idx === count - 1;

						return (
							<g key={pt.key || idx} onMouseEnter={() => setHoverIdx(idx)}>
								<rect
									x={idx * step}
									y="0"
									width={step}
									height={svgHeight}
									fill={isHovered ? 'rgba(15, 118, 110, 0.05)' : 'transparent'}
								/>
								{defH > 0 && (
									<rect
										x={x}
										y={yDef}
										width={barW}
										height={defH}
										rx="2"
										fill="#cbd5e1"
									/>
								)}
								{secH > 0 && (
									<rect
										x={x}
										y={ySec}
										width={barW}
										height={secH}
										rx="2"
										fill="#0f766e"
									/>
								)}
								{switches > 0 && (
									<circle
										cx={xCenter}
										cy={Math.max(8, Math.min(yDef, ySec) - 6)}
										r="3.2"
										fill="#d97706"
									/>
								)}
								{showLabel && (
									<text
										x={xCenter}
										y={svgHeight - 6}
										textAnchor="middle"
										fontSize="10"
										fill="#64748b"
									>
										{pt.label}
									</text>
								)}
							</g>
						);
					})}
				</svg>

				<div className={styles.chartLegend}>
					<span className={styles.legendItem}>
						<i className={styles.swatchTranslated} aria-hidden="true" />
						{t('Bahasa Terjemahan', 'Translated')}
					</span>
					<span className={styles.legendItem}>
						<i className={styles.swatchDefault} aria-hidden="true" />
						{t('Bahasa Asli', 'Default')}
					</span>
					<span className={styles.legendItem}>
						<i className={styles.swatchSwitch} aria-hidden="true" />
						{t('Ada Switch Bahasa', 'Has Switches')}
					</span>
				</div>
			</div>
		</section>
	);
}

export default function AnalyticsTab({ settings, flagsUrl = '', uiLang = 'id', onUpdated, onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const numLocale = uiLang === 'en' ? 'en-US' : 'id-ID';
	const sourceMap = SOURCE_LABELS[uiLang] || SOURCE_LABELS.id;
	const roleMap = ROLE_LABELS[uiLang] || ROLE_LABELS.id;

	const [days, setDays] = useState('30');
	const [eventFilter, setEventFilter] = useState('all');
	const [localeFilter, setLocaleFilter] = useState('');
	const [sourceFilter, setSourceFilter] = useState('');
	const [visitorFilter, setVisitorFilter] = useState('');
	const [searchInput, setSearchInput] = useState('');
	const [searchQuery, setSearchQuery] = useState('');
	const [page, setPage] = useState(1);

	const [report, setReport] = useState(null);
	const [loading, setLoading] = useState(true);
	const [refreshing, setRefreshing] = useState(false);
	const [loadError, setLoadError] = useState('');
	const [showSettings, setShowSettings] = useState(false);
	const [savingOpt, setSavingOpt] = useState(false);
	const [exportingCsv, setExportingCsv] = useState(false);

	// Debounce text search smoothly.
	useEffect(() => {
		const timer = window.setTimeout(() => {
			setSearchQuery(searchInput.trim());
			setPage(1);
		}, 280);
		return () => window.clearTimeout(timer);
	}, [searchInput]);

	const fetchReport = (silent = false) => {
		if (silent && report) {
			setRefreshing(true);
		} else {
			setLoading(true);
		}
		setLoadError('');

		const params = {
			days,
			event_type: eventFilter,
			page: String(page),
			per_page: '20',
		};
		if (localeFilter) params.locale = localeFilter;
		if (sourceFilter) params.source = sourceFilter;
		if (visitorFilter) params.visitor = visitorFilter;
		if (searchQuery) params.search = searchQuery;

		api.getAnalytics(params)
			.then((res) => setReport(res))
			.catch((err) => {
				const msg = err?.message || t('Gagal memuat analytics.', 'Failed to load analytics.');
				setLoadError(msg);
				onNotify(msg, 'err');
			})
			.finally(() => {
				setLoading(false);
				setRefreshing(false);
			});
	};

	useEffect(() => {
		fetchReport(Boolean(report));
	}, [days, eventFilter, localeFilter, sourceFilter, visitorFilter, searchQuery, page, settings?.enable_analytics]);

	const flagSrc = (code) => (flagsUrl ? `${flagsUrl}${code || 'un'}.svg` : '');

	const updateAnalyticsSetting = (patch, message) => {
		setSavingOpt(true);
		api.saveSettings(patch)
			.then((res) => {
				if (res?.settings) {
					onUpdated?.(res.settings);
				}
				if (message) {
					onNotify(message);
				}
			})
			.catch((err) => onNotify(err?.message || t('Gagal menyimpan pengaturan.', 'Failed to save setting.'), 'err'))
			.finally(() => setSavingOpt(false));
	};

	const handleExportCsv = () => {
		setExportingCsv(true);
		const params = { days, event_type: eventFilter };
		if (localeFilter) params.locale = localeFilter;
		if (visitorFilter) params.visitor = visitorFilter;

		api.exportAnalyticsCsv(params)
			.then((res) => {
				const csv = String(res?.csv || '');
				const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
				const url = URL.createObjectURL(blob);
				const a = document.createElement('a');
				a.href = url;
				a.download = `multibasa-analytics-${days}d.csv`;
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
				URL.revokeObjectURL(url);
			})
			.catch((err) => onNotify(err?.message || t('Gagal mengekspor CSV.', 'Failed to export CSV.'), 'err'))
			.finally(() => setExportingCsv(false));
	};

	const handleClearAll = async () => {
		const res = await api.clearAnalytics();
		onNotify(
			t(
				`${Number(res?.deleted || 0)} data analytics dibersihkan.`,
				`Cleared ${Number(res?.deleted || 0)} analytics entries.`
			)
		);
		setVisitorFilter('');
		setPage(1);
		fetchReport(true);
	};

	const logColumns = useMemo(
		() => [
			{
				key: 'created_at_local',
				label: t('Waktu', 'Time'),
				width: 126,
				render: (val) => <span className={styles.monoSub}>{val}</span>,
			},
			{
				key: 'visitor_label',
				label: t('Pengunjung', 'Visitor'),
				width: 175,
				render: (_val, row) => {
					const roleLabel = roleMap[row.visitor_role] || row.visitor_role || 'Guest';
					return (
						<button
							type="button"
							className={styles.visitorBtn}
							title={t('Lihat jejak pengunjung ini', 'Inspect this visitor journey')}
							onClick={() => {
								setVisitorFilter(row.visitor_hash === visitorFilter ? '' : row.visitor_hash);
								setPage(1);
							}}
						>
							<span className={styles.visitorCell}>
								<span className={styles.visitorName}>
									{row.user_id > 0 ? row.visitor_label : `${roleLabel} ${row.visitor_short}`}
								</span>
								<span className={styles.visitorMeta}>
									<DeviceIcon type={row.device_type} />
									<span>{row.browser_name}</span>
									{row.user_id > 0 && <span>· {roleLabel}</span>}
								</span>
							</span>
						</button>
					);
				},
			},
			{
				key: 'event_type',
				label: t('Aktivitas', 'Activity'),
				width: 245,
				render: (_val, row) => {
					if (row.event_type === 'switch') {
						return (
							<div className={styles.activityCell}>
								<Badge tone="info" size="sm" dot>
									Switch
								</Badge>
								<span className={styles.flowPair}>
									{row.from_code && (
										<>
											<img src={flagSrc(row.from_flag)} alt="" className={styles.flagSm} width="16" height="11" />
											<span>{row.from_code.toUpperCase()}</span>
											<ArrowRight size={12} strokeWidth={2} aria-hidden="true" />
										</>
									)}
									<img src={flagSrc(row.locale_flag)} alt="" className={styles.flagSm} width="16" height="11" />
									<span>{(row.locale_code || row.locale).toUpperCase()}</span>
								</span>
								<span className={styles.monoSub}>{sourceMap[row.switch_source] || row.switch_source}</span>
							</div>
						);
					}
					return (
						<div className={styles.activityCell}>
							<Badge tone="neutral" size="sm" dot>
								{t('Buka', 'View')}
							</Badge>
							<span className={styles.flowPair}>
								<img src={flagSrc(row.locale_flag)} alt="" className={styles.flagSm} width="16" height="11" />
								<span>{row.locale_native || row.locale}</span>
							</span>
						</div>
					);
				},
			},
			{
				key: 'page_path',
				label: t('Halaman', 'Page'),
				render: (_val, row) => (
					<button
						type="button"
						className={styles.pageCellLink}
						onClick={() => setSearchInput(row.page_path || '/')}
					>
						<span className={styles.pathMono}>{row.page_path || '/'}</span>
						{row.page_title && <span className={styles.pageTitleSub}>{row.page_title}</span>}
					</button>
				),
			},
			{
				key: 'referrer_host',
				label: t('Asal & Browser', 'Origin'),
				width: 170,
				render: (_val, row) => (
					<div className={styles.originCell}>
						{row.country_code && <Badge tone="neutral" size="sm">{row.country_code}</Badge>}
						{row.browser_lang && <span className={styles.monoSub}>{row.browser_lang}</span>}
						<span>
							·{' '}
							{!row.referrer_host
								? 'Direct'
								: row.referrer_host === 'internal'
								? t('Internal', 'Internal')
								: row.referrer_host}
						</span>
					</div>
				),
			},
		],
		[uiLang, visitorFilter, flagsUrl]
	);

	const analyticsEnabled = Boolean(settings?.enable_analytics);

	if (loading && !report) {
		return (
			<div className={styles.page} aria-busy="true">
				<header className={styles.header}>
					<div className={styles.headingGroup}>
						<h2 className={styles.title}>Analytics</h2>
						<p className={styles.subtitle}>{t('Memuat aktivitas pengunjung & bahasa...', 'Loading visitor & language analytics...')}</p>
					</div>
				</header>
				<section className={styles.kpis}>
					{[0, 1, 2, 3].map((i) => (
						<Skeleton key={i} lines={2} className={styles.kpiSkeleton} label="Loading analytics metric" />
					))}
				</section>
				<section className={styles.surfaceCard}>
					<div className={styles.emptyPad}>
						<Skeleton lines={5} label="Loading chart and visitor logs" />
					</div>
				</section>
			</div>
		);
	}

	const summary = report?.summary || {};
	const topLocale = summary.top_locale || null;
	const dailySeries = Array.isArray(report?.daily_series) ? report.daily_series : [];
	const byLocale = Array.isArray(report?.by_locale) ? report.by_locale : [];
	const switchFlows = Array.isArray(report?.switch_flows) ? report.switch_flows : [];
	const switchSources = Array.isArray(report?.switch_sources) ? report.switch_sources : [];
	const topPages = Array.isArray(report?.top_pages) ? report.top_pages : [];
	const devices = Array.isArray(report?.devices) ? report.devices : [];
	const browserLangs = Array.isArray(report?.browser_langs) ? report.browser_langs : [];
	const referrers = Array.isArray(report?.referrers) ? report.referrers : [];
	const events = Array.isArray(report?.events) ? report.events : [];
	const journey = Array.isArray(report?.visitor_journey) ? report.visitor_journey : [];
	const pagination = report?.pagination || { page: 1, total_pages: 1, total_items: 0 };
	const configuredLangs = Array.isArray(report?.languages) ? report.languages : [];

	const totalViews = Number(summary.views || 0);
	const totalSwitches = Number(summary.switches || 0);

	return (
		<div className={styles.page}>
			<header className={styles.header}>
				<div className={styles.headingGroup}>
					<h2 className={styles.title}>Analytics</h2>
					<p className={styles.subtitle}>
						{t(
							'Kunjungan bahasa & perpindahan switcher pengunjung (100% lokal, tanpa cookie)',
							'Visitor language views & switcher activity (100% local, cookieless)'
						)}
					</p>
				</div>

				<div className={styles.actions}>
					<SegmentedControl
						label={t('Rentang waktu', 'Time range')}
						value={days}
						onValueChange={(val) => {
							setDays(val);
							setPage(1);
						}}
						options={[
							{ value: '1', label: t('24J', '24H') },
							{ value: '7', label: t('7H', '7D') },
							{ value: '30', label: t('30H', '30D') },
							{ value: '90', label: t('90H', '90D') },
						]}
					/>
					<Button
						variant={showSettings ? 'primary' : 'secondary'}
						size="sm"
						onClick={() => setShowSettings((prev) => !prev)}
					>
						<Settings2 size={14} strokeWidth={1.75} aria-hidden="true" />
						{t('Pengaturan', 'Settings')}
					</Button>
					<Button variant="secondary" size="sm" loading={exportingCsv} onClick={handleExportCsv}>
						<Download size={14} strokeWidth={1.75} aria-hidden="true" />
						CSV
					</Button>
					<Button variant="ghost" size="sm" loading={refreshing} onClick={() => fetchReport(true)} aria-label="Refresh">
						<RefreshCw size={14} strokeWidth={1.75} aria-hidden="true" />
					</Button>
					{totalViews + totalSwitches > 0 && (
						<ConfirmMorph
							label={t('Reset', 'Reset')}
							icon={<Trash2 size={14} strokeWidth={1.75} aria-hidden="true" />}
							prompt={t('Hapus semua log analytics?', 'Clear all analytics data?')}
							confirmLabel={t('Hapus', 'Clear')}
							cancelLabel={t('Batal', 'Cancel')}
							pendingLabel={t('Menghapus', 'Clearing')}
							doneLabel={t('Bersih', 'Cleared')}
							onConfirm={handleClearAll}
						/>
					)}
				</div>
			</header>

			{loadError && (
				<Alert tone="danger" title={t('Gagal memuat analytics', 'Could not load analytics')}>
					<span>{loadError}</span>
				</Alert>
			)}

			{!analyticsEnabled && (
				<section className={styles.surfaceCard}>
					<div className={styles.emptyPad}>
						<EmptyState
							icon={<BarChart3 size={22} strokeWidth={1.75} />}
							title={t('Aktifkan Analytics Pengunjung Lokal', 'Enable Local Visitor Analytics')}
							description={t(
								'Opt-in privasi WordPress.org: catat halaman yang dibuka & bahasa yang dipilih tanpa cookie, tanpa IP mentah, dan 100% tersimpan di situs Anda.',
								'WordPress.org privacy opt-in: track viewed pages & language switches locally with zero cookies and zero raw IP storage.'
							)}
							action={
								<Button
									loading={savingOpt}
									onClick={() =>
										updateAnalyticsSetting(
											{ enable_analytics: true },
											t('Analytics lokal diaktifkan.', 'Local analytics enabled.')
										)
									}
								>
									{t('Aktifkan Analytics Sekarang', 'Enable Analytics Now')}
								</Button>
							}
						/>
					</div>
				</section>
			)}

			{showSettings && (
				<section className={styles.settingsPanel} aria-label={t('Pengaturan Privasi Analytics', 'Analytics Privacy Settings')}>
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 className={styles.surfaceTitle}>{t('Pengaturan & Privasi Analytics', 'Analytics & Privacy Settings')}</h3>
							<p className={styles.surfaceMeta}>
								{t('Tanpa cookie · Tanpa IP mentah · Hormati DNT/GPC otomatis', 'Cookieless · Zero raw IP · Auto-honors DNT/GPC')}
							</p>
						</div>
					</div>
					<div className={styles.settingsGrid}>
						<div className={styles.settingRow}>
							<div className={styles.settingCopy}>
								<span className={styles.settingTitle}>{t('Aktifkan pencatatan pengunjung', 'Enable visitor & switch tracking')}</span>
								<p className={styles.settingHint}>
									{t('Menjalankan beacon < 2 KB di halaman depan publik.', 'Runs a < 2 KB beacon on public frontend pages.')}
								</p>
							</div>
							<Switch
								label={t('Aktifkan', 'Enabled')}
								checked={Boolean(settings?.enable_analytics)}
								onCheckedChange={(checked) =>
									updateAnalyticsSetting(
										{ enable_analytics: checked },
										checked ? t('Analytics aktif.', 'Analytics enabled.') : t('Analytics dimatikan.', 'Analytics disabled.')
									)
								}
							/>
						</div>
						<div className={styles.settingRow}>
							<div className={styles.settingCopy}>
								<span className={styles.settingTitle}>{t('Abaikan Administrator WP', 'Exclude WP Administrators')}</span>
								<p className={styles.settingHint}>
									{t('Pratinjau admin & Live Editor tidak masuk laporan.', 'Admin previews & Live Editor do not pollute stats.')}
								</p>
							</div>
							<Switch
								label={t('Abaikan Admin', 'Exclude Admins')}
								checked={Boolean(settings?.analytics_exclude_admins ?? true)}
								onCheckedChange={(checked) =>
									updateAnalyticsSetting({ analytics_exclude_admins: checked }, t('Tersimpan.', 'Saved.'))
								}
							/>
						</div>
						<div className={styles.settingRow}>
							<div className={styles.settingCopy}>
								<span className={styles.settingTitle}>{t('Tampilkan nama user login (Opsional GDPR)', 'Identify logged-in customers (Optional GDPR)')}</span>
								<p className={styles.settingHint}>
									{t('Nonaktif = semua tampil anonim. Terhubung ke alat Export/Hapus Privasi WP.', 'Off = full anonymity. Integrated with WP Privacy Exporter/Eraser.')}
								</p>
							</div>
							<Switch
								label={t('Identifikasi User', 'Identify Users')}
								checked={Boolean(settings?.analytics_identify_users)}
								onCheckedChange={(checked) =>
									updateAnalyticsSetting({ analytics_identify_users: checked }, t('Tersimpan.', 'Saved.'))
								}
							/>
						</div>
						<div className={styles.settingRow}>
							<div className={styles.settingCopy}>
								<span className={styles.settingTitle}>{t('Retensi riwayat otomatis', 'Auto-prune retention')}</span>
								<p className={styles.settingHint}>
									{t('Data lama dihapus otomatis agar database tetap ringan.', 'Old records prune daily to keep DB lean.')}
								</p>
							</div>
							<SegmentedControl
								label={t('Retensi', 'Retention')}
								value={String(settings?.analytics_retention_days || 90)}
								onValueChange={(val) =>
									updateAnalyticsSetting({ analytics_retention_days: Number(val) }, t('Retensi diperbarui.', 'Retention updated.'))
								}
								options={[
									{ value: '30', label: t('30 Hari', '30 Days') },
									{ value: '90', label: t('90 Hari', '90 Days') },
									{ value: '180', label: t('180 Hari', '180 Days') },
								]}
							/>
						</div>
					</div>
				</section>
			)}

			<section className={styles.kpis} aria-label={t('Ringkasan metrik pengunjung', 'Visitor KPIs')}>
				<MetricCard
					label={t('Kunjungan Halaman', 'Page Views')}
					value={totalViews}
					change={
						Number(summary.secondary_pct || 0) > 0
							? `+${summary.secondary_pct}% ${t('terjemahan', 'translated')}`
							: undefined
					}
					context={t('Total halaman dibuka pengunjung', 'Total frontend page opens')}
				/>
				<MetricCard
					label={t('Pengunjung Unik', 'Unique Visitors')}
					value={Number(summary.unique_visitors || 0)}
					context={t('Sesi harian tanpa cookie', 'Cookieless daily visitor sessions')}
				/>
				<MetricCard
					label={t('Switch Bahasa', 'Language Switches')}
					value={totalSwitches}
					change={
						Number(summary.switch_rate_pct || 0) > 0
							? `${summary.switch_rate_pct}%`
							: undefined
					}
					context={t('Klik Switcher, Banner & Menu', 'Switcher, Banner & Menu clicks')}
				/>
				<MetricCard
					label={t('Bahasa Teratas', 'Top Language')}
					value={topLocale ? Number(topLocale.views || 0) + Number(topLocale.switches_to || 0) : 0}
					change={topLocale ? String(topLocale.code || topLocale.locale).toUpperCase() : undefined}
					context={topLocale ? `${topLocale.native} · ${topLocale.share_pct}%` : t('Menunggu kunjungan', 'Awaiting traffic')}
				/>
			</section>

			<div className={styles.visualSplit}>
				<DailyTrendChart series={dailySeries} uiLang={uiLang} />

				<section className={styles.surfaceCard} aria-label={t('Distribusi bahasa', 'Language distribution')}>
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 className={styles.surfaceTitle}>{t('Statistik per Bahasa', 'By Language')}</h3>
							<p className={styles.surfaceMeta}>
								{t('Kunjungan & jumlah switch masuk', 'Page views & incoming switches')}
							</p>
						</div>
					</div>
					{byLocale.length === 0 ? (
						<div className={styles.emptyCompact}>
							{t('Belum ada data bahasa pada rentang ini.', 'No language traffic in this window.')}
						</div>
					) : (
						<div className={styles.langList}>
							{byLocale.map((item) => (
								<div key={item.locale} className={styles.langItem}>
									<div className={styles.langTop}>
										<div className={styles.langIdentity}>
											<img src={flagSrc(item.flag)} alt="" className={styles.flag} width="20" height="14" />
											<span className={styles.langName}>{item.native}</span>
											<span className={styles.monoSub}>{item.code.toUpperCase()}</span>
										</div>
										<div className={styles.langCounts}>
											{item.switches_to > 0 && (
												<Badge tone="info" size="sm">
													+{item.switches_to} switch
												</Badge>
											)}
											<span className={styles.numPrimary}>{Number(item.views || 0).toLocaleString(numLocale)}</span>
										</div>
									</div>
									<Progress value={Number(item.share_pct || 0)} max={100} />
								</div>
							))}
						</div>
					)}
				</section>
			</div>

			<div className={styles.insightsGrid}>
				<section className={styles.surfaceCard}>
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 className={styles.surfaceTitle}>{t('Alur Switch Bahasa', 'Switch Flows')}</h3>
							<p className={styles.surfaceMeta}>{t('Perpindahan & sumber klik', 'Transitions & trigger source')}</p>
						</div>
					</div>
					{switchFlows.length === 0 ? (
						<div className={styles.emptyCompact}>{t('Belum ada aktivitas switch.', 'No language switches yet.')}</div>
					) : (
						<div className={styles.compactList}>
							{switchFlows.map((fl, i) => (
								<div key={`${fl.from_locale}-${fl.to_locale}-${i}`} className={styles.compactRow}>
									<span className={styles.flowPair}>
										<img src={flagSrc(fl.from_flag)} alt="" className={styles.flagSm} width="16" height="11" />
										<span>{fl.from_code.toUpperCase()}</span>
										<ArrowRight size={12} strokeWidth={2} aria-hidden="true" />
										<img src={flagSrc(fl.to_flag)} alt="" className={styles.flagSm} width="16" height="11" />
										<span>{fl.to_code.toUpperCase()}</span>
									</span>
									<span className={styles.langCounts}>
										<span className={styles.monoSub}>{fl.share_pct}%</span>
										<strong className={styles.numPrimary}>{fl.total}</strong>
									</span>
								</div>
							))}
							{switchSources.length > 0 && (
								<div className={styles.pillWrap}>
									{switchSources.map((src) => (
										<button
											key={src.source}
											type="button"
											className={`${styles.sourceChip} ${sourceFilter === src.source ? styles.sourceChipActive : ''}`}
											onClick={() => {
												setSourceFilter((prev) => (prev === src.source ? '' : src.source));
												setEventFilter('switch');
												setPage(1);
											}}
										>
											<span>{sourceMap[src.source] || src.source}</span>
											<strong>{src.total}</strong>
										</button>
									))}
								</div>
							)}
						</div>
					)}
				</section>

				<section className={styles.surfaceCard}>
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 className={styles.surfaceTitle}>{t('Halaman Terpopuler', 'Top Pages')}</h3>
							<p className={styles.surfaceMeta}>{t('Klik URL untuk memfilter log', 'Click URL to filter logs')}</p>
						</div>
					</div>
					{topPages.length === 0 ? (
						<div className={styles.emptyCompact}>{t('Belum ada halaman tercatat.', 'No pages recorded yet.')}</div>
					) : (
						<div className={styles.compactList}>
							{topPages.map((pg) => (
								<div key={pg.page_path} className={styles.compactRow}>
									<button
										type="button"
										className={styles.pageCellLink}
										onClick={() => setSearchInput(pg.page_path)}
									>
										<span className={styles.pathMono}>{pg.page_path}</span>
										{pg.page_title && <span className={styles.pageTitleSub}>{pg.page_title}</span>}
									</button>
									<span className={styles.langCounts}>
										{pg.switches > 0 && (
											<Badge tone="info" size="sm">
												{pg.switches} sw
											</Badge>
										)}
										<strong className={styles.numPrimary}>{pg.views}</strong>
									</span>
								</div>
							))}
						</div>
					)}
				</section>

				<section className={styles.surfaceCard}>
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 className={styles.surfaceTitle}>{t('Perangkat & Browser', 'Devices & Origin')}</h3>
							<p className={styles.surfaceMeta}>{t('Pengunjung unik & referrer', 'Unique visitors & referrers')}</p>
						</div>
					</div>
					{devices.length === 0 && browserLangs.length === 0 ? (
						<div className={styles.emptyCompact}>{t('Belum ada profil pengunjung.', 'No visitor profile data.')}</div>
					) : (
						<div className={styles.compactList}>
							{devices.map((dev) => (
								<div key={dev.device} className={styles.compactRow}>
									<span className={styles.flowPair}>
										<DeviceIcon type={dev.device} />
										<span style={{ textTransform: 'capitalize' }}>{dev.device}</span>
									</span>
									<span className={styles.langCounts}>
										<span className={styles.monoSub}>{dev.share_pct}%</span>
										<strong className={styles.numPrimary}>{dev.total}</strong>
									</span>
								</div>
							))}
							{(browserLangs.length > 0 || referrers.length > 0) && (
								<div className={styles.pillWrap}>
									{browserLangs.map((bl) => (
										<span key={`bl-${bl.lang}`} className={styles.sourceChip} title={t('Bahasa browser pengunjung', 'Visitor browser language')}>
											<Globe size={11} strokeWidth={1.75} aria-hidden="true" />
											<span>{bl.lang}</span>
											<strong>{bl.total}</strong>
										</span>
									))}
									{referrers.map((rf) => (
										<span key={`rf-${rf.referrer}`} className={styles.sourceChip}>
											<span>{rf.referrer === 'direct' ? 'Direct' : rf.referrer}</span>
											<strong>{rf.total}</strong>
										</span>
									))}
								</div>
							)}
						</div>
					)}
				</section>
			</div>

			<section className={styles.surfaceCard} aria-label={t('Log aktivitas detail', 'Detailed visitor activity')}>
				<div className={styles.surfaceHead}>
					<div className={styles.surfaceTitleGroup}>
						<h3 className={styles.surfaceTitle}>{t('Detail Aktivitas Pengunjung', 'Visitor & Switch Log')}</h3>
						<p className={styles.surfaceMeta}>
							{t(
								`${Number(pagination.total_items || 0).toLocaleString(numLocale)} peristiwa tercatat · Klik pengunjung untuk lihat jejak lengkap`,
								`${Number(pagination.total_items || 0).toLocaleString(numLocale)} events · Click any visitor to inspect journey`
							)}
						</p>
					</div>

					<div className={styles.logToolbar}>
						<SegmentedControl
							label={t('Jenis aktivitas', 'Activity type')}
							value={eventFilter}
							onValueChange={(val) => {
								setEventFilter(val);
								setPage(1);
							}}
							options={[
								{ value: 'all', label: t('Semua', 'All') },
								{ value: 'switch', label: 'Switch' },
								{ value: 'view', label: t('Buka', 'Views') },
							]}
						/>
						<select
							className={styles.langFilterSelect}
							aria-label={t('Filter bahasa', 'Filter language')}
							value={localeFilter}
							onChange={(e) => {
								setLocaleFilter(e.target.value);
								setPage(1);
							}}
						>
							<option value="">{t('Semua bahasa', 'All languages')}</option>
							{configuredLangs.map((lang) => (
								<option key={lang.locale} value={lang.locale}>
									{lang.native} ({lang.code.toUpperCase()})
								</option>
							))}
						</select>
						<div className={styles.searchWrap}>
							<SearchField
								label={t('Cari aktivitas', 'Search activity')}
								placeholder={t('Cari URL / #ID / referrer...', 'Search URL / #ID / referrer...')}
								value={searchInput}
								onValueChange={setSearchInput}
							/>
						</div>
					</div>
				</div>

				{visitorFilter && journey.length > 0 && (
					<div className={styles.journeyBar}>
						<div className={styles.journeyHead}>
							<span className={styles.flowPair}>
								<User size={14} strokeWidth={1.75} aria-hidden="true" />
								<strong>
									{t('Jejak Pengunjung', 'Visitor Journey')} #{visitorFilter.slice(0, 6)}
								</strong>
								<span className={styles.monoSub}>({journey.length} {t('langkah', 'steps')})</span>
							</span>
							<Button
								variant="ghost"
								size="sm"
								onClick={() => {
									setVisitorFilter('');
									setPage(1);
								}}
							>
								<X size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Tutup filter', 'Clear visitor')}
							</Button>
						</div>
						<div className={styles.journeySteps}>
							{journey.map((step) => (
								<div
									key={step.id}
									className={`${styles.journeyStep} ${step.event_type === 'switch' ? styles.journeySwitchStep : ''}`}
								>
									<span className={styles.monoSub}>{(step.created_at_local || '').split(' · ')[1] || step.created_at_local}</span>
									{step.event_type === 'switch' ? (
										<span>
											<strong>Switch</strong> {(step.from_code || '').toUpperCase()}→{(step.locale_code || '').toUpperCase()}
										</span>
									) : (
										<span className={styles.monoSub}>{step.page_path}</span>
									)}
								</div>
							))}
						</div>
					</div>
				)}

				{events.length === 0 ? (
					<div className={styles.emptyPad}>
						<EmptyState
							icon={<BarChart3 size={22} strokeWidth={1.75} />}
							title={t('Belum ada aktivitas pengunjung', 'No visitor activity yet')}
							description={
								analyticsEnabled
									? t(
											'Buka halaman depan situs Anda dan coba klik Language Switcher untuk melihat data tercatat real-time.',
											'Visit your public site and click the Language Switcher to see real-time events appear here.'
									  )
									: t(
											'Aktifkan Analytics di atas untuk mulai merekam kunjungan halaman & switch bahasa.',
											'Enable Analytics above to start recording page views and language switches.'
									  )
							}
							action={
								report?.home_url ? (
									<Button
										variant="secondary"
										size="sm"
										onClick={() => window.open(report.home_url, '_blank', 'noopener,noreferrer')}
									>
										<ExternalLink size={14} strokeWidth={1.75} aria-hidden="true" />
										{t('Buka Halaman Depan', 'Open Frontend')}
									</Button>
								) : null
							}
						/>
					</div>
				) : (
					<>
						<div className={styles.tableBody}>
							<SortableDataTable
								rows={events}
								columns={logColumns}
								rowKey="id"
								caption={t('Log aktivitas pengunjung dan switch bahasa', 'Visitor and language switch log')}
							/>
						</div>
						<div className={styles.paginationBar}>
							<span>
								{t(
									`Halaman ${pagination.page} dari ${pagination.total_pages}`,
									`Page ${pagination.page} of ${pagination.total_pages}`
								)}
							</span>
							<div className={styles.actions}>
								<Button
									variant="secondary"
									size="sm"
									disabled={pagination.page <= 1}
									onClick={() => setPage((p) => Math.max(1, p - 1))}
								>
									{t('Sebelumnya', 'Prev')}
								</Button>
								<Button
									variant="secondary"
									size="sm"
									disabled={pagination.page >= pagination.total_pages}
									onClick={() => setPage((p) => p + 1)}
								>
									{t('Berikutnya', 'Next')}
								</Button>
							</div>
						</div>
					</>
				)}
			</section>
		</div>
	);
}
