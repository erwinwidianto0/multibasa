import { useEffect, useRef, useState } from '@wordpress/element';
import { api } from './api/client';
import { NAV_LABELS, pickText, resolveAdminLang, syncWpSubmenuLabels } from './i18n/ui';
import ActiveProgressCard from './components/ActiveProgressCard';
import { runFullSiteTranslation } from './utils/fullSiteTranslator';
import DashboardTab from './tabs/DashboardTab';
import SetupWizard from './tabs/SetupWizard';
import LanguagesTab from './tabs/LanguagesTab';
import ProvidersTab from './tabs/ProvidersTab';
import BulkTranslateTab from './tabs/BulkTranslateTab';
import GettextTab from './tabs/GettextTab';
import GlossaryTab from './tabs/GlossaryTab';
import SwitcherTab from './tabs/SwitcherTab';

function NavIcon({ name }) {
	const common = {
		className: 'mlbs-nav-icon',
		viewBox: '0 0 24 24',
		fill: 'none',
		stroke: 'currentColor',
		strokeWidth: '1.6',
		strokeLinecap: 'round',
		strokeLinejoin: 'round',
		'aria-hidden': 'true',
	};

	switch (name) {
		case 'dashboard':
			return (
				<svg {...common}>
					<rect x="3" y="3" width="7" height="7" rx="1.5" />
					<rect x="14" y="3" width="7" height="7" rx="1.5" />
					<rect x="3" y="14" width="7" height="7" rx="1.5" />
					<rect x="14" y="14" width="7" height="7" rx="1.5" />
				</svg>
			);
		case 'wizard':
			return (
				<svg {...common}>
					<circle cx="6" cy="6" r="2.2" />
					<circle cx="6" cy="18" r="2.2" />
					<circle cx="18" cy="12" r="2.2" />
					<path d="M8.2 6.8 15.8 11.2M8.2 17.2l7.6-4.4" />
				</svg>
			);
		case 'languages':
			return (
				<svg {...common}>
					<circle cx="12" cy="12" r="9" />
					<path d="M3.6 9h16.8M3.6 15h16.8M12 3a14 14 0 0 0 0 18M12 3a14 14 0 0 1 0 18" />
				</svg>
			);
		case 'providers':
			return (
				<svg {...common}>
					<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.78 7.78 5.5 5.5 0 0 1 7.78-7.78zM15.5 7.5l3 3L22 7l-3-3m-3.5 3.5L19 4" />
				</svg>
			);
		case 'bulk':
			return (
				<svg {...common}>
					<path d="M4 6h16M4 12h16M4 18h10" />
					<path d="m17 16 2 2 4-4" />
				</svg>
			);
		case 'gettext':
			return (
				<svg {...common}>
					<path d="M5 8l6 6M4 14l6-6 2-3M2 5h12M7 2h1" />
					<path d="m22 22-5-10-5 10M14 18h6" />
				</svg>
			);
		case 'glossary':
			return (
				<svg {...common}>
					<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
					<path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
				</svg>
			);
		case 'switcher':
			return (
				<svg {...common}>
					<circle cx="12" cy="12" r="3" />
					<path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 .99-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51.99H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
				</svg>
			);
		default:
			return (
				<svg {...common}>
					<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
					<path d="m9 12 2 2 4-4" />
				</svg>
			);
	}
}

const DEFAULT_TAB_SLUGS = {
	dashboard: 'multibasa',
	wizard: 'multibasa-wizard',
	languages: 'multibasa-languages',
	providers: 'multibasa-providers',
	bulk: 'multibasa-bulk',
	gettext: 'multibasa-gettext',
	glossary: 'multibasa-glossary',
	switcher: 'multibasa-switcher',
	license: 'multibasa-license',
};

function resolveTabFromUrl(tabSlugs, fallbackTab = 'dashboard') {
	try {
		const params = new URLSearchParams(window.location.search);
		const pageParam = params.get('page') || '';
		const tabParam = params.get('tab') || '';
		if (tabParam && Object.prototype.hasOwnProperty.call(tabSlugs, tabParam)) {
			return tabParam;
		}
		const found = Object.entries(tabSlugs).find(([, slug]) => slug === pageParam);
		if (found) return found[0];
	} catch (e) {
		// Ignore URL parse issues.
	}
	return fallbackTab;
}

function syncWpSubmenuHighlight(pageSlug) {
	const menu = document.getElementById('toplevel_page_multibasa');
	if (!menu) return;
	const items = menu.querySelectorAll('.wp-submenu li');
	items.forEach((li) => {
		const link = li.querySelector('a');
		if (!link) return;
		const href = link.getAttribute('href') || '';
		const matches = href.endsWith(`page=${pageSlug}`);
		li.classList.toggle('current', matches);
		link.classList.toggle('current', matches);
		if (matches) {
			link.setAttribute('aria-current', 'page');
		} else {
			link.removeAttribute('aria-current');
		}
	});
}

export default function App({ config }) {
	const tabSlugs = config.tabSlugs || DEFAULT_TAB_SLUGS;
	const adminBaseUrl = config.adminBaseUrl || 'admin.php';
	const [tab, setTab] = useState(() => resolveTabFromUrl(tabSlugs, config.initialTab || 'dashboard'));
	const [settings, setSettings] = useState(null);
	const [keys, setKeys] = useState({});
	const [catalog, setCatalog] = useState(config.catalog || {});
	const [isProActive, setIsProActive] = useState(Boolean(config.isProActive));
	const [maxTargetLocales, setMaxTargetLocales] = useState(
		typeof config.maxTargetLocales === 'number' ? config.maxTargetLocales : config.isProActive ? 0 : 1
	);
	const [toast, setToast] = useState(null);

	// Persistent global queue & batch progress state (visible & running across ALL tabs)
	const [activeJob, setActiveJob] = useState(null);
	const [waitSeconds, setWaitSeconds] = useState(0);
	const [remainingLocales, setRemainingLocales] = useState(0);
	const [localProgress, setLocalProgress] = useState(null);
	const [jobCompletedTick, setJobCompletedTick] = useState(0);
	const [fullSiteRunning, setFullSiteRunning] = useState(false);
	const fullSiteCancelRef = useRef(false);
	const multiQueueRef = useRef({ locales: [], jobType: 'posts', ids: [] });
	const pollRef = useRef(null);
	const countdownRef = useRef(null);

	const getTabUrl = (tabId) => {
		const slug = tabSlugs[tabId] || 'multibasa';
		return `${adminBaseUrl}?page=${encodeURIComponent(slug)}`;
	};

	const navigateTab = (tabId, pushHistory = true) => {
		const safeId = Object.prototype.hasOwnProperty.call(tabSlugs, tabId) ? tabId : 'dashboard';
		const slug = tabSlugs[safeId] || 'multibasa';
		setTab(safeId);
		syncWpSubmenuHighlight(slug);
		if (pushHistory && window.history && typeof window.history.pushState === 'function') {
			const nextUrl = getTabUrl(safeId);
			if (window.location.href !== nextUrl) {
				window.history.pushState({ mlbsTab: safeId }, '', nextUrl);
			}
		}
	};

	useEffect(() => {
		syncWpSubmenuHighlight(tabSlugs[tab] || 'multibasa');
	}, [tab]);

	useEffect(() => {
		const onPopState = () => {
			const next = resolveTabFromUrl(tabSlugs, 'dashboard');
			setTab(next);
			syncWpSubmenuHighlight(tabSlugs[next] || 'multibasa');
		};
		window.addEventListener('popstate', onPopState);
		return () => window.removeEventListener('popstate', onPopState);
	}, []);

	const notify = (text, type = 'ok') => {
		setToast({ text, type });
		window.clearTimeout(window.__mlbsToastTimer);
		window.__mlbsToastTimer = window.setTimeout(() => setToast(null), 4200);
	};

	useEffect(() => {
		api.getSettings()
			.then((res) => {
				setSettings(res.settings || {});
				setKeys(res.keys || {});
				if (res.catalog) setCatalog(res.catalog);
				if (typeof res.is_pro_active === 'boolean') setIsProActive(res.is_pro_active);
				if (typeof res.max_target_locales === 'number') setMaxTargetLocales(res.max_target_locales);
			})
			.catch((e) => notify(e.message || 'Gagal memuat konfigurasi MultiBasa.', 'err'));

		// Restore any active background job so progress stays visible on every tab after reload
		api.listJobs()
			.then((res) => {
				const list = Array.isArray(res?.jobs) ? res.jobs : [];
				const live = list.find((j) => ['queued', 'running', 'paused'].includes(j.status));
				if (live) {
					setActiveJob(live);
				}
			})
			.catch(() => {});
	}, []);

	// Live 1-second countdown while waiting for token/rate-limit cooldown
	useEffect(() => {
		if (countdownRef.current) clearInterval(countdownRef.current);
		if (waitSeconds <= 0) return undefined;
		countdownRef.current = setInterval(() => {
			setWaitSeconds((prev) => (prev > 1 ? prev - 1 : 0));
		}, 1000);
		return () => clearInterval(countdownRef.current);
	}, [waitSeconds > 0]);

	// Global AJAX tick heartbeat for active queue job (continues uninterrupted across ALL tabs)
	useEffect(() => {
		if (pollRef.current) clearTimeout(pollRef.current);
		if (!activeJob || ['completed', 'failed', 'cancelled', 'paused'].includes(activeJob.status)) {
			setWaitSeconds(0);
			return undefined;
		}
		if (waitSeconds > 0) {
			return undefined;
		}

		let cancelled = false;
		pollRef.current = setTimeout(() => {
			api.tickJob(activeJob.id)
				.then((res) => {
					if (cancelled) return;
					if (res.job) {
						setActiveJob(res.job);
						if (res.waiting && Number(res.wait_seconds || 0) > 0) {
							setWaitSeconds(Number(res.wait_seconds));
							return;
						}
						if (res.job.status === 'completed') {
							setWaitSeconds(0);
							if (multiQueueRef.current.locales.length > 0) {
								const [nextLocale, ...restLocales] = multiQueueRef.current.locales;
								multiQueueRef.current.locales = restLocales;
								setRemainingLocales(restLocales.length);
								api.startJob({
									job_type: multiQueueRef.current.jobType,
									target_locale: nextLocale,
									ids: multiQueueRef.current.ids,
								})
									.then((nextRes) => {
										if (nextRes.job) {
											setActiveJob(nextRes.job);
										}
									})
									.catch((err) => notify(err.message || `Gagal memulai antrean untuk ${nextLocale}.`, 'err'));
							} else {
								setJobCompletedTick((n) => n + 1);
								notify(
									pickText(
										uiLang,
										`Antrean #${res.job.id} (${res.job.target_locale}) selesai.`,
										`Queue #${res.job.id} (${res.job.target_locale}) completed.`
									)
								);
							}
						}
					}
				})
				.catch(() => {
					if (!cancelled) {
						setWaitSeconds(5);
					}
				});
		}, 1800);

		return () => {
			cancelled = true;
			clearTimeout(pollRef.current);
		};
	}, [activeJob?.id, activeJob?.status, activeJob?.processed_items, activeJob?.retry_count, waitSeconds]);

	const handleTrackJob = (job, multiMeta = null) => {
		if (!job) return;
		if (multiMeta && Array.isArray(multiMeta.locales)) {
			multiQueueRef.current = {
				locales: [...multiMeta.locales],
				jobType: multiMeta.jobType || 'posts',
				ids: [...(multiMeta.ids || [])],
			};
			setRemainingLocales(multiMeta.locales.length);
		} else {
			multiQueueRef.current = { locales: [], jobType: 'posts', ids: [] };
			setRemainingLocales(0);
		}
		setWaitSeconds(0);
		setActiveJob(job);
	};

	const handleControlJob = (action) => {
		if (!activeJob) return;
		if (action === 'cancel') {
			multiQueueRef.current = { locales: [], jobType: 'posts', ids: [] };
			setRemainingLocales(0);
			setWaitSeconds(0);
		}
		if (action === 'resume') {
			setWaitSeconds(0);
		}
		api.controlJob(activeJob.id, action).then((res) => {
			if (res.job) setActiveJob(res.job);
		});
	};

	const handleStartFullSiteAll = async (options = null) => {
		if (fullSiteRunning) return;
		const configuredLocales = settings?.target_locales || [];
		const locales =
			options && Array.isArray(options.locales) && options.locales.length > 0
				? options.locales
				: configuredLocales;
		const scopes = options && options.scopes ? options.scopes : null;
		if (locales.length === 0) {
			notify(t('Pilih minimal 1 bahasa target terlebih dahulu di tab Bahasa & URL.', 'Configure at least 1 target language first.'), 'err');
			return;
		}
		setFullSiteRunning(true);
		try {
			await runFullSiteTranslation({
				locales,
				catalog,
				uiLang,
				scopes,
				cancelRef: fullSiteCancelRef,
				onProgress: setLocalProgress,
				onNotify: notify,
			});
			setJobCompletedTick((n) => n + 1);
		} catch (err) {
			notify(err?.message || t('Gagal menjalankan Auto Translate ALL.', 'Failed to run Auto Translate ALL.'), 'err');
		} finally {
			setFullSiteRunning(false);
		}
	};

	const handleStopFullSiteAll = () => {
		fullSiteCancelRef.current = true;
	};

	const handleLicenseChanged = (active) => {
		const nextActive = Boolean(active);
		setIsProActive(nextActive);
		setMaxTargetLocales(nextActive ? 0 : 1);
	};

	const hasProModule = Boolean(config.isProBuild && window.mlbsProComponents?.LicenseTab);
	const ProLicenseTab = window.mlbsProComponents?.LicenseTab || null;
	const wpAdminLocale = config.wpAdminLocale || config.siteLocale || 'en_US';
	const uiLang = settings
		? resolveAdminLang(settings.admin_language || 'auto', wpAdminLocale)
		: config.adminLang || resolveAdminLang('auto', wpAdminLocale);
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const navLabels = NAV_LABELS[uiLang] || NAV_LABELS.en;
	const brandName = config.brandName || 'MultiBasa';
	const monogram = brandName
		.split(/\s+/)
		.map((w) => w[0] || '')
		.join('')
		.slice(0, 2)
		.toUpperCase();

	useEffect(() => {
		syncWpSubmenuLabels(uiLang, tabSlugs);
	}, [uiLang]);

	const navItems = [
		{ id: 'dashboard', label: navLabels.dashboard },
		{ id: 'wizard', label: navLabels.wizard },
		{ id: 'languages', label: navLabels.languages },
		{ id: 'providers', label: navLabels.providers },
		{ id: 'bulk', label: navLabels.bulk },
		{ id: 'gettext', label: navLabels.gettext },
		{ id: 'glossary', label: navLabels.glossary },
		{ id: 'switcher', label: navLabels.switcher },
		...(hasProModule ? [{ id: 'license', label: navLabels.license }] : []),
	];

	return (
		<div className="mlbs-admin">
			<header className="mlbs-topbar">
				<div className="mlbs-brand">
					{!config.isWhiteLabel && config.logoUrl ? (
						<img src={config.logoUrl} alt={brandName} className="mlbs-brand-logo" width="38" height="38" />
					) : (
						<span className="mlbs-brand-mark" aria-hidden="true">
							{monogram || 'MB'}
						</span>
					)}
					<div>
						<h1>{brandName}</h1>
						<div className="mlbs-brand-sub">
							{t('Terjemahan AI WordPress BYOK · Tanpa Biaya Per Kata', 'BYOK WordPress AI Translation · Zero Per-Word Fees')}
						</div>
					</div>
				</div>
				<div style={{ display: 'flex', alignItems: 'center', gap: '10px', flexWrap: 'wrap' }}>
					{tab !== 'wizard' && (
						<a
							href={getTabUrl('wizard')}
							className="mlbs-btn mlbs-btn-sm"
							style={{ textDecoration: 'none' }}
							onClick={(e) => {
								if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
								e.preventDefault();
								navigateTab('wizard');
							}}
						>
							{navLabels.wizard}
						</a>
					)}
					<span className={`mlbs-edition-pill ${isProActive ? 'is-pro' : ''}`}>
						{isProActive ? 'Pro Edition' : 'Free Edition'} · v{config.version || '1.0.0'}
					</span>
				</div>
			</header>

			{tab === 'wizard' ? (
				<main className="mlbs-main">
					<ActiveProgressCard
						job={activeJob}
						localProgress={localProgress}
						waitSeconds={waitSeconds}
						remainingLocales={remainingLocales}
						uiLang={uiLang}
						onControlJob={handleControlJob}
						onDismissJob={() => setActiveJob(null)}
						onCancelLocal={handleStopFullSiteAll}
						onDismissLocal={() => setLocalProgress(null)}
					/>
					{!settings ? (
						<div className="mlbs-card">
							<p className="mlbs-card-desc">Menyiapkan panduan konfigurasi {brandName}...</p>
						</div>
					) : (
						<SetupWizard
							settings={settings}
							keys={keys}
							catalog={catalog}
							flagsUrl={config.flagsUrl || ''}
							uiLang={uiLang}
							isProBuild={hasProModule}
							isProActive={isProActive}
							maxTargetLocales={maxTargetLocales}
							brandName={brandName}
							onUpdated={setSettings}
							onKeysUpdated={setKeys}
							onLicenseChanged={handleLicenseChanged}
							onLocalProgress={setLocalProgress}
							onNavigate={navigateTab}
							onNotify={notify}
						/>
					)}
				</main>
			) : (
				<div className="mlbs-layout">
					<nav className="mlbs-nav" aria-label="Navigasi MultiBasa">
						{navItems.map((item) => (
							<a
								key={item.id}
								href={getTabUrl(item.id)}
								className={`mlbs-nav-btn ${tab === item.id ? 'is-active' : ''}`}
								aria-current={tab === item.id ? 'page' : undefined}
								onClick={(e) => {
									if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
										return;
									}
									e.preventDefault();
									navigateTab(item.id);
								}}
							>
								<NavIcon name={item.id} />
								<span>{item.label}</span>
							</a>
						))}
					</nav>

					<main className="mlbs-main">
						<ActiveProgressCard
							job={activeJob}
							localProgress={localProgress}
							waitSeconds={waitSeconds}
							remainingLocales={remainingLocales}
							uiLang={uiLang}
							onControlJob={handleControlJob}
							onDismissJob={() => setActiveJob(null)}
							onCancelLocal={handleStopFullSiteAll}
							onDismissLocal={() => setLocalProgress(null)}
						/>
						{!settings ? (
							<div className="mlbs-card">
								<p className="mlbs-card-desc">
									{t(`Menyiapkan ruang kerja ${brandName}...`, `Preparing ${brandName} workspace...`)}
								</p>
							</div>
						) : (
							<>
								{tab === 'dashboard' && (
									<DashboardTab
										settings={settings}
										flagsUrl={config.flagsUrl || ''}
										uiLang={uiLang}
										jobCompletedTick={jobCompletedTick}
										onTrackJob={handleTrackJob}
										onSettingsUpdated={setSettings}
										onNavigate={navigateTab}
										onNotify={notify}
									/>
								)}
								{tab === 'languages' && (
									<LanguagesTab
										settings={settings}
										catalog={catalog}
										flagsUrl={config.flagsUrl || ''}
										uiLang={uiLang}
										isProActive={isProActive}
										hasProModule={hasProModule}
										maxTargetLocales={maxTargetLocales}
										onUpdated={setSettings}
										onNavigate={navigateTab}
										onNotify={notify}
									/>
								)}
								{tab === 'providers' && (
									<ProvidersTab
										settings={settings}
										keys={keys}
										uiLang={uiLang}
										onUpdated={setSettings}
										onKeysUpdated={setKeys}
										onNotify={notify}
									/>
								)}
								{tab === 'bulk' && (
									<BulkTranslateTab
										settings={settings}
										catalog={catalog}
										uiLang={uiLang}
										jobCompletedTick={jobCompletedTick}
										fullSiteRunning={fullSiteRunning}
										onStartFullSiteAll={handleStartFullSiteAll}
										onStopFullSiteAll={handleStopFullSiteAll}
										onTrackJob={handleTrackJob}
										onLocalProgress={setLocalProgress}
										onNotify={notify}
									/>
								)}
								{tab === 'gettext' && (
									<GettextTab
										settings={settings}
										catalog={catalog}
										uiLang={uiLang}
										jobCompletedTick={jobCompletedTick}
										onTrackJob={handleTrackJob}
										onNotify={notify}
									/>
								)}
								{tab === 'glossary' && (
									<GlossaryTab settings={settings} catalog={catalog} uiLang={uiLang} onNotify={notify} />
								)}
								{tab === 'switcher' && (
									<SwitcherTab
										settings={settings}
										catalog={catalog}
										flagsUrl={config.flagsUrl || ''}
										uiLang={uiLang}
										wpAdminLocale={wpAdminLocale}
										onUpdated={setSettings}
										onNotify={notify}
									/>
								)}
								{tab === 'license' && hasProModule && ProLicenseTab && (
									<ProLicenseTab
										settings={settings}
										uiLang={uiLang}
										onUpdated={setSettings}
										onLicenseChanged={handleLicenseChanged}
										onNotify={notify}
									/>
								)}
							</>
						)}
					</main>
				</div>
			)}

			{toast && (
				<div className={`mlbs-toast ${toast.type === 'err' ? 'is-err' : ''}`} role="status" aria-live="polite">
					{toast.text}
				</div>
			)}
		</div>
	);
}
