import { useEffect, useMemo, useRef, useState } from '@wordpress/element';
import {
	Activity,
	ArrowRight,
	BarChart3,
	Download,
	ExternalLink,
	Globe,
	Monitor,
	Pause,
	Play,
	RefreshCw,
	Settings2,
	Smartphone,
	Tablet,
	Trash2,
	User,
	X,
} from 'lucide-react';
import { api } from '../api/proClient';
import { pickText } from '../../../../multibasa/assets/src/admin/i18n/ui';
import { Alert } from '../../../../multibasa/assets/src/admin/components/arc/alert/alert';
import { AnimatedCounter } from '../../../../multibasa/assets/src/admin/components/arc/animated-counter/animated-counter';
import { Badge } from '../../../../multibasa/assets/src/admin/components/arc/badge/badge';
import { Button } from '../../../../multibasa/assets/src/admin/components/arc/button/button';
import { ConfirmMorph } from '../../../../multibasa/assets/src/admin/components/arc/confirm-morph/confirm-morph';
import { EmptyState } from '../../../../multibasa/assets/src/admin/components/arc/empty-state/empty-state';
import { MetricCard } from '../../../../multibasa/assets/src/admin/components/arc/metric-card/metric-card';
import { Progress } from '../../../../multibasa/assets/src/admin/components/arc/progress/progress';
import { SearchField } from '../../../../multibasa/assets/src/admin/components/arc/search-field/search-field';
import SegmentedControl from '../../../../multibasa/assets/src/admin/components/arc/segmented-control/segmented-control';
import { Skeleton } from '../../../../multibasa/assets/src/admin/components/arc/skeleton/skeleton';
import { SortableDataTable } from '../../../../multibasa/assets/src/admin/components/arc/sortable-data-table/sortable-data-table';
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

function formatRelativeAgo(seconds, uiLang) {
	const sec = Math.max(0, Number(seconds || 0));
	if (sec < 10) return pickText(uiLang, 'Baru saja', 'Just now');
	if (sec < 60) return pickText(uiLang, `${sec} dtk`, `${sec}s ago`);
	const mins = Math.floor(sec / 60);
	if (mins < 60) return pickText(uiLang, `${mins} mnt`, `${mins}m ago`);
	const hrs = Math.floor(mins / 60);
	return pickText(uiLang, `${hrs} jam`, `${hrs}h ago`);
}

function RealtimePanel({
	realtime,
	paused,
	onTogglePause,
	excludeAdmins,
	flagsUrl,
	uiLang,
	roleMap,
	sourceMap,
	onSelectVisitor,
	onOpenSettings,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [hoverMin, setHoverMin] = useState(null);

	const perMinute = Array.isArray(realtime?.per_minute) ? realtime.per_minute : [];
	const activeLangs = Array.isArray(realtime?.active_languages) ? realtime.active_languages : [];
	const activePages = Array.isArray(realtime?.active_pages) ? realtime.active_pages : [];
	const liveFeed = Array.isArray(realtime?.live_feed) ? realtime.live_feed : [];
	const activeVisitors = Number(realtime?.active_visitors || 0);
	const views5m = Number(realtime?.views_5m || 0);
	const switches5m = Number(realtime?.switches_5m || 0);
	const views30m = Number(realtime?.views_30m || 0);
	const windowMin = Number(realtime?.window_minutes || 5);
	const flagSrc = (code) => (flagsUrl ? `${flagsUrl}${code || 'un'}.svg` : '');

	const maxMinVal = useMemo(() => {
		let maxV = 1;
		perMinute.forEach((slot) => {
			const total = Number(slot.views || 0) + Number(slot.switches || 0);
			if (total > maxV) maxV = total;
		});
		return maxV;
	}, [perMinute]);

	const activeSlot = hoverMin !== null && perMinute[hoverMin] ? perMinute[hoverMin] : null;
	const svgW = 300;
	const svgH = 74;
	const padTop = 8;
	const padBottom = 16;
	const plotH = svgH - padTop - padBottom;
	const count = Math.max(1, perMinute.length);
	const step = svgW / count;
	const barW = Math.max(8, Math.min(14, step * 0.62));

	return (
		<section className={styles.realtimeCard} aria-label={t('Analytics Realtime', 'Realtime Analytics')}>
			<div className={styles.realtimeHead}>
				<div className={styles.realtimeTitleRow}>
					<span className={`${styles.livePill} ${paused ? styles.livePillPaused : ''}`}>
						<span className={`${styles.liveDot} ${paused ? styles.liveDotPaused : ''}`} aria-hidden="true" />
						{paused ? t('Dijeda', 'Paused') : 'Live'}
					</span>
					<h3 className={styles.surfaceTitle}>{t('Pengunjung Realtime', 'Realtime Visitors')}</h3>
					<span className={styles.surfaceMeta}>
						{t(`${windowMin} menit terakhir`, `Last ${windowMin} min`)}
						{realtime?.server_time_local ? ` · ${realtime.server_time_local}` : ''}
					</span>
				</div>

				<div className={styles.realtimeTools}>
					{excludeAdmins && onOpenSettings && (
						<button
							type="button"
							className={styles.adminNoteBtn}
							onClick={onOpenSettings}
							title={t(
								'Kunjungan Administrator WP sedang diabaikan. Klik untuk mengubah di Switcher & Sistem.',
								'WP Administrator visits are excluded. Click to change in Switcher & System.'
							)}
						>
							<span>{t('Admin diabaikan', 'Admins excluded')}</span>
							<Settings2 size={12} strokeWidth={1.75} aria-hidden="true" />
						</button>
					)}
					<Button variant="ghost" size="sm" onClick={onTogglePause}>
						{paused ? (
							<>
								<Play size={13} strokeWidth={1.75} aria-hidden="true" />
								{t('Lanjutkan', 'Resume')}
							</>
						) : (
							<>
								<Pause size={13} strokeWidth={1.75} aria-hidden="true" />
								{t('Jeda', 'Pause')}
							</>
						)}
					</Button>
				</div>
			</div>

			<div className={styles.realtimeGrid}>
				{/* Column 1: Active visitors counter + 15-min sparkline */}
				<div className={styles.rtCol}>
					<div className={styles.rtHero}>
						<div className={styles.rtHeroCount}>
							<AnimatedCounter value={activeVisitors} />
						</div>
						<div className={styles.rtHeroMeta}>
							<span className={styles.rtHeroLabel}>{t('Aktif sekarang', 'Active right now')}</span>
							<div className={styles.rtMiniStats}>
								<span>
									<strong>{views5m}</strong> {t('buka', 'views')} (5m)
								</span>
								<span>·</span>
								<span>
									<strong>{switches5m}</strong> switch (5m)
								</span>
								<span>·</span>
								<span>
									<strong>{views30m}</strong> (30m)
								</span>
							</div>
						</div>
					</div>

					<div className={styles.rtSparkWrap}>
						<div className={styles.rtSparkHead}>
							<span className={styles.rtSubLabel}>{t('Aktivitas per menit (15m)', 'Per-minute activity (15m)')}</span>
							{activeSlot && (
								<span className={styles.monoSub}>
									{activeSlot.label} · {activeSlot.views}v / {activeSlot.switches}sw
								</span>
							)}
						</div>
						<svg
							viewBox={`0 0 ${svgW} ${svgH}`}
							className={styles.rtSparkSvg}
							role="img"
							aria-label={t('Grafik aktivitas per menit 15 menit terakhir', '15-minute realtime activity sparkline')}
							onMouseLeave={() => setHoverMin(null)}
						>
							<line
								x1="0"
								y1={padTop + plotH}
								x2={svgW}
								y2={padTop + plotH}
								stroke="#e2e8f0"
								strokeWidth="1"
							/>
							{perMinute.map((slot, idx) => {
								const v = Number(slot.views || 0);
								const sw = Number(slot.switches || 0);
								const total = v + sw;
								const xCenter = idx * step + step / 2;
								const x = xCenter - barW / 2;
								const h = total > 0 ? Math.max(4, (total / maxMinVal) * plotH) : 2;
								const y = padTop + plotH - h;
								const showLabel = idx === 0 || idx === 7 || idx === count - 1;
								return (
									<g key={slot.key || idx} onMouseEnter={() => setHoverMin(idx)}>
										<rect
											x={idx * step}
											y="0"
											width={step}
											height={svgH}
											fill={hoverMin === idx ? 'rgba(15, 118, 110, 0.06)' : 'transparent'}
										/>
										<rect
											x={x}
											y={y}
											width={barW}
											height={h}
											rx="2"
											fill={total > 0 ? '#0f766e' : '#e2e8f0'}
										/>
										{sw > 0 && (
											<circle cx={xCenter} cy={Math.max(4, y - 4)} r="2.6" fill="#d97706" />
										)}
										{showLabel && (
											<text
												x={xCenter}
												y={svgH - 2}
												textAnchor="middle"
												fontSize="9"
												fill="#64748b"
											>
												{slot.label}
											</text>
										)}
									</g>
								);
							})}
						</svg>
					</div>
				</div>

				{/* Column 2: Active languages & pages right now */}
				<div className={styles.rtCol}>
					<div className={styles.rtSection}>
						<span className={styles.rtSubLabel}>{t('Bahasa aktif saat ini', 'Active languages now')}</span>
						{activeLangs.length === 0 ? (
							<p className={styles.rtEmptyNote}>
								{t('Belum ada pengunjung aktif dalam 5 menit terakhir.', 'No active visitors in the last 5 minutes.')}
							</p>
						) : (
							<div className={styles.rtChipList}>
								{activeLangs.slice(0, 6).map((lang) => (
									<span key={lang.locale} className={styles.rtLangChip}>
										<img src={flagSrc(lang.flag)} alt="" className={styles.flagSm} width="16" height="11" />
										<span>{lang.native}</span>
										<strong>{lang.visitors}</strong>
									</span>
								))}
							</div>
						)}
					</div>

					<div className={styles.rtSection}>
						<span className={styles.rtSubLabel}>{t('Halaman sedang dibuka', 'Active pages now')}</span>
						{activePages.length === 0 ? (
							<p className={styles.rtEmptyNote}>{t('Menunggu halaman dibuka...', 'Awaiting active page views...')}</p>
						) : (
							<div className={styles.rtMiniList}>
								{activePages.slice(0, 4).map((pg) => (
									<div key={pg.page_path} className={styles.rtMiniRow}>
										<span className={styles.rtPageIdentity}>
											{pg.locale_flag && (
												<img src={flagSrc(pg.locale_flag)} alt="" className={styles.flagSm} width="14" height="10" />
											)}
											<span className={styles.pathMono}>{pg.page_path}</span>
										</span>
										<Badge tone="neutral" size="sm">
											{pg.visitors}
										</Badge>
									</div>
								))}
							</div>
						)}
					</div>
				</div>

				{/* Column 3: Compact Live Activity Feed */}
				<div className={styles.rtCol}>
					<div className={styles.rtSparkHead}>
						<span className={styles.rtSubLabel}>
							<Activity size={12} strokeWidth={1.75} aria-hidden="true" />
							{t('Aktivitas live (30m)', 'Live feed (30m)')}
						</span>
						<span className={styles.monoSub}>{liveFeed.length}</span>
					</div>
					{liveFeed.length === 0 ? (
						<p className={styles.rtEmptyNote}>
							{t('Belum ada peristiwa dalam 30 menit terakhir.', 'No events recorded in the last 30 minutes.')}
						</p>
					) : (
						<div className={styles.rtFeedList}>
							{liveFeed.slice(0, 8).map((ev) => {
								const roleLabel = roleMap[ev.visitor_role] || ev.visitor_role || 'Guest';
								const actor = ev.user_id > 0 ? ev.visitor_label : `${roleLabel} ${ev.visitor_short}`;
								return (
									<button
										key={ev.id}
										type="button"
										className={styles.rtFeedRow}
										onClick={() => onSelectVisitor(ev.visitor_hash)}
										title={t('Klik untuk lihat jejak pengunjung ini', 'Click to inspect visitor journey')}
									>
										<div className={styles.rtFeedMain}>
											{ev.event_type === 'switch' ? (
												<span className={styles.rtFeedAction}>
													<Badge tone="info" size="sm">
														Switch
													</Badge>
													<span>
														{(ev.from_code || '').toUpperCase()}→{(ev.locale_code || ev.locale).toUpperCase()}
													</span>
													<span className={styles.monoSub}>{sourceMap[ev.switch_source] || ev.switch_source}</span>
												</span>
											) : (
												<span className={styles.rtFeedAction}>
													<img src={flagSrc(ev.locale_flag)} alt="" className={styles.flagSm} width="14" height="10" />
													<span className={styles.pathMono}>{ev.page_path}</span>
												</span>
											)}
											<span className={styles.rtFeedSub}>
												{actor} · {ev.browser_name}
											</span>
										</div>
										<span className={styles.rtFeedAgo}>{formatRelativeAgo(ev.seconds_ago, uiLang)}</span>
									</button>
								);
							})}
						</div>
					)}
				</div>
			</div>
		</section>
	);
}

function DailyTrendChart({ series, days, uiLang }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [hoverIdx, setHoverIdx] = useState(null);
	const isHourly = String(days) === '1';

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
	const labelStride = count <= 8 ? 1 : Math.ceil(count / 7);

	return (
		<section className={styles.surfaceCard} aria-label={t('Tren kunjungan dan switch', 'Visits and switch trend')}>
			<div className={styles.surfaceHead}>
				<div className={styles.surfaceTitleGroup}>
					<h3 className={styles.surfaceTitle}>
						{isHourly
							? t('Tren Bahasa 24 Jam', '24-Hour Language Trend')
							: t('Tren Bahasa Harian', 'Daily Language Trend')}
					</h3>
					<p className={styles.surfaceMeta}>
						{t('Perbandingan halaman bahasa asli vs terjemahan', 'Default vs translated language page views')}
					</p>
				</div>
				{activePoint && (
					<div className={styles.hoverReadout}>
						<strong>{activePoint.label}</strong>
						<span>·</span>
						<span>
							{t('Terjemahan', 'Translated')}: {activePoint.secondary_views}
						</span>
						<span>·</span>
						<span>
							{t('Asli', 'Default')}: {activePoint.default_views}
						</span>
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
					aria-label={t('Grafik batang kunjungan per bahasa', 'Language traffic bar chart')}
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

						const secH =
							total > 0 ? Math.min(plotHeight, Math.max(secViews > 0 ? 3 : 0, (secViews / maxTotal) * plotHeight)) : 0;
						const ySec = padTop + plotHeight - secH;
						const maxDefH = Math.max(0, ySec - padTop);
						const defH =
							total > 0 ? Math.min(maxDefH, Math.max(defViews > 0 ? 3 : 0, (defViews / maxTotal) * plotHeight)) : 0;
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
								{defH > 0 && <rect x={x} y={yDef} width={barW} height={defH} rx="2" fill="#cbd5e1" />}
								{secH > 0 && <rect x={x} y={ySec} width={barW} height={secH} rx="2" fill="#0f766e" />}
								{switches > 0 && (
									<circle cx={xCenter} cy={Math.max(8, Math.min(yDef, ySec) - 6)} r="3.2" fill="#d97706" />
								)}
								{showLabel && (
									<text x={xCenter} y={svgHeight - 6} textAnchor="middle" fontSize="10" fill="#64748b">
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

export default function AnalyticsTab({ settings, flagsUrl = '', uiLang = 'id', onNavigate, onNotify }) {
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
	const [realtime, setRealtime] = useState(null);
	const [rtPaused, setRtPaused] = useState(false);
	const [loading, setLoading] = useState(true);
	const [refreshing, setRefreshing] = useState(false);
	const [loadError, setLoadError] = useState('');
	const [exportingCsv, setExportingCsv] = useState(false);

	const lastEventIdRef = useRef(0);
	const analyticsEnabled = Boolean(settings?.enable_analytics);
	const excludeAdmins =
		settings?.analytics_exclude_admins !== undefined ? Boolean(settings.analytics_exclude_admins) : true;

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
			.then((res) => {
				setReport(res);
				if (res?.realtime) {
					setRealtime(res.realtime);
					lastEventIdRef.current = Number(res.realtime.latest_event_id || 0);
				}
			})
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
	}, [days, eventFilter, localeFilter, sourceFilter, visitorFilter, searchQuery, page, analyticsEnabled]);

	// Visibility-aware 5-second realtime polling (pauses automatically when hidden or paused).
	useEffect(() => {
		if (!analyticsEnabled || rtPaused) {
			return undefined;
		}
		let active = true;

		const pollRealtime = () => {
			if (!active || document.visibilityState !== 'visible') {
				return;
			}
			api.getAnalyticsRealtime()
				.then((snap) => {
					if (!active || !snap) {
						return;
					}
					setRealtime(snap);
					const nextId = Number(snap.latest_event_id || 0);
					if (nextId > 0 && nextId !== lastEventIdRef.current) {
						lastEventIdRef.current = nextId;
						fetchReport(true);
					}
				})
				.catch(() => {
					// Silent retry on next poll tick so transient errors never spam toasts.
				});
		};

		const intervalId = window.setInterval(pollRealtime, 5000);
		const onVisible = () => {
			if (document.visibilityState === 'visible') {
				pollRealtime();
			}
		};
		document.addEventListener('visibilitychange', onVisible);

		return () => {
			active = false;
			window.clearInterval(intervalId);
			document.removeEventListener('visibilitychange', onVisible);
		};
	}, [analyticsEnabled, rtPaused, days, eventFilter, localeFilter, sourceFilter, visitorFilter, searchQuery, page]);

	const flagSrc = (code) => (flagsUrl ? `${flagsUrl}${code || 'un'}.svg` : '');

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
		lastEventIdRef.current = 0;
		setVisitorFilter('');
		setSourceFilter('');
		setLocaleFilter('');
		setSearchInput('');
		setPage(1);
		fetchReport(true);
	};

	const logColumns = useMemo(
		() => [
			{
				key: 'created_at',
				label: t('Waktu', 'Time'),
				width: 126,
				render: (_val, row) => <span className={styles.monoSub}>{row.created_at_local}</span>,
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
						{row.country_code && (
							<Badge tone="neutral" size="sm">
								{row.country_code}
							</Badge>
						)}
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

	if (loading && !report) {
		return (
			<div className={styles.page} aria-busy="true">
				<header className={styles.header}>
					<div className={styles.headingGroup}>
						<h2 className={styles.title}>Analytics</h2>
						<p className={styles.subtitle}>
							{t('Memuat aktivitas pengunjung & bahasa...', 'Loading visitor & language analytics...')}
						</p>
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
	const topTranslated = summary.top_translated_locale || null;
	const topOverall = summary.top_locale || null;
	const featuredLocale = topTranslated || topOverall;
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
	const totalStored = Number(report?.total_stored ?? totalViews + totalSwitches);

	return (
		<div className={styles.page}>
			<header className={styles.header}>
				<div className={styles.headingGroup}>
					<h2 className={styles.title}>Analytics</h2>
					<p className={styles.subtitle}>
						{t(
							'Monitoring realtime, kunjungan bahasa & perpindahan switcher (100% lokal, tanpa cookie)',
							'Realtime monitoring, language views & switcher activity (100% local, cookieless)'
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
					{onNavigate && (
						<Button variant="secondary" size="sm" onClick={() => onNavigate('switcher')}>
							<Settings2 size={14} strokeWidth={1.75} aria-hidden="true" />
							{t('Pengaturan', 'Settings')}
						</Button>
					)}
					<Button variant="secondary" size="sm" loading={exportingCsv} onClick={handleExportCsv}>
						<Download size={14} strokeWidth={1.75} aria-hidden="true" />
						CSV
					</Button>
					<Button variant="ghost" size="sm" loading={refreshing} onClick={() => fetchReport(true)} aria-label="Refresh">
						<RefreshCw size={14} strokeWidth={1.75} aria-hidden="true" />
					</Button>
					{totalStored > 0 && (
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

			{!analyticsEnabled ? (
				<section className={styles.surfaceCard}>
					<div className={styles.emptyPad}>
						<EmptyState
							icon={<BarChart3 size={22} strokeWidth={1.75} />}
							title={t('Analytics Pengunjung Belum Aktif', 'Local Visitor Analytics Is Off')}
							description={t(
								'Aktifkan pencatatan kunjungan & realtime di menu Switcher & Sistem untuk mulai merekam aktivitas pengunjung secara lokal tanpa cookie.',
								'Enable local visitor & realtime tracking in Switcher & System to record cookieless language analytics.'
							)}
							action={
								onNavigate ? (
									<Button onClick={() => onNavigate('switcher')}>
										<Settings2 size={14} strokeWidth={1.75} aria-hidden="true" />
										{t('Atur di Switcher & Sistem', 'Configure in Switcher & System')}
									</Button>
								) : null
							}
						/>
					</div>
				</section>
			) : (
				<RealtimePanel
					realtime={realtime}
					paused={rtPaused}
					onTogglePause={() => setRtPaused((prev) => !prev)}
					excludeAdmins={excludeAdmins}
					flagsUrl={flagsUrl}
					uiLang={uiLang}
					roleMap={roleMap}
					sourceMap={sourceMap}
					onSelectVisitor={(hash) => {
						setVisitorFilter(hash);
						setPage(1);
					}}
					onOpenSettings={onNavigate ? () => onNavigate('switcher') : null}
				/>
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
					change={Number(summary.switch_rate_pct || 0) > 0 ? `${summary.switch_rate_pct}%` : undefined}
					context={t('Klik Switcher, Banner & Menu', 'Switcher, Banner & Menu clicks')}
				/>
				<MetricCard
					label={
						topTranslated
							? t('Bahasa Terjemahan Teratas', 'Top Translated Language')
							: t('Bahasa Teratas', 'Top Language')
					}
					value={featuredLocale ? Number(featuredLocale.views || 0) : 0}
					change={featuredLocale ? String(featuredLocale.code || featuredLocale.locale).toUpperCase() : undefined}
					context={
						featuredLocale
							? `${featuredLocale.native} · ${featuredLocale.share_pct}%`
							: t('Menunggu kunjungan', 'Awaiting traffic')
					}
				/>
			</section>

			<div className={styles.visualSplit}>
				<DailyTrendChart series={dailySeries} days={days} uiLang={uiLang} />

				<section className={styles.surfaceCard} aria-label={t('Distribusi bahasa', 'Language distribution')}>
					<div className={styles.surfaceHead}>
						<div className={styles.surfaceTitleGroup}>
							<h3 className={styles.surfaceTitle}>{t('Statistik per Bahasa', 'By Language')}</h3>
							<p className={styles.surfaceMeta}>
								{t('Porsi kunjungan & jumlah switch masuk', 'Page view share & incoming switches')}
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
											<span className={styles.monoSub}>{item.share_pct}%</span>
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
									{switchSources.map((src) => {
										const isActive = sourceFilter === src.source;
										return (
											<button
												key={src.source}
												type="button"
												className={`${styles.sourceChip} ${isActive ? styles.sourceChipActive : ''}`}
												onClick={() => {
													if (isActive) {
														setSourceFilter('');
														setEventFilter('all');
													} else {
														setSourceFilter(src.source);
														setEventFilter('switch');
													}
													setPage(1);
												}}
											>
												<span>{sourceMap[src.source] || src.source}</span>
												<strong>{src.total}</strong>
											</button>
										);
									})}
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
										<span
											key={`bl-${bl.lang}`}
											className={styles.sourceChipStatic}
											title={t('Bahasa browser pengunjung', 'Visitor browser language')}
										>
											<Globe size={11} strokeWidth={1.75} aria-hidden="true" />
											<span>{bl.lang}</span>
											<strong>{bl.total}</strong>
										</span>
									))}
									{referrers.map((rf) => (
										<span key={`rf-${rf.referrer}`} className={styles.sourceChipStatic}>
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
						{sourceFilter && (
							<button
								type="button"
								className={`${styles.sourceChip} ${styles.sourceChipActive}`}
								onClick={() => {
									setSourceFilter('');
									setEventFilter('all');
									setPage(1);
								}}
							>
								<span>{sourceMap[sourceFilter] || sourceFilter}</span>
								<X size={12} strokeWidth={2} aria-hidden="true" />
							</button>
						)}
						<SegmentedControl
							label={t('Jenis aktivitas', 'Activity type')}
							value={eventFilter}
							onValueChange={(val) => {
								setEventFilter(val);
								if (val !== 'switch') {
									setSourceFilter('');
								}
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
								<span className={styles.monoSub}>
									({journey.length} {t('langkah', 'steps')})
								</span>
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
									<span className={styles.monoSub}>
										{(step.created_at_local || '').split(' · ')[1] || step.created_at_local}
									</span>
									{step.event_type === 'switch' ? (
										<span>
											<strong>Switch</strong> {(step.from_code || '').toUpperCase()}→
											{(step.locale_code || '').toUpperCase()}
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
									? excludeAdmins
										? t(
												'Buka halaman depan di jendela Incognito atau nonaktifkan "Abaikan Administrator WP" di Switcher & Sistem untuk mulai melihat data tercatat realtime.',
												'Visit your site in an Incognito window or disable "Exclude WP Administrators" in Switcher & System to see realtime traffic.'
										  )
										: t(
												'Buka halaman depan situs Anda dan coba klik Language Switcher untuk melihat data tercatat realtime.',
												'Visit your public site and click the Language Switcher to see realtime events appear here.'
										  )
									: t(
											'Aktifkan Analytics di menu Switcher & Sistem untuk mulai merekam kunjungan halaman & switch bahasa.',
											'Enable Analytics in Switcher & System to start recording page views and language switches.'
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
