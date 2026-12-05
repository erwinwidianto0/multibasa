import { useEffect, useRef, useState } from '@wordpress/element';
import {
	BarChart3,
	BookOpen,
	Compass,
	FileText,
	Globe,
	KeyRound,
	Languages,
	Layers,
	LayoutGrid,
	ShieldCheck,
	SlidersHorizontal,
	Sparkles,
} from 'lucide-react';
import { api } from './api/client';
import { NAV_LABELS, pickText, resolveAdminLang, syncWpSubmenuLabels } from './i18n/ui';
import { Badge } from './components/arc/badge/badge';
import { Skeleton } from './components/arc/skeleton/skeleton';
import ContentManagerTab from './tabs/ContentManagerTab';
import DashboardTab from './tabs/DashboardTab';
import GettextTab from './tabs/GettextTab';
import GlossaryTab from './tabs/GlossaryTab';
import LanguagesTab from './tabs/LanguagesTab';
import ProvidersTab from './tabs/ProvidersTab';
import SetupWizard from './tabs/SetupWizard';
import SwitcherTab from './tabs/SwitcherTab';
import UpgradeTab from './tabs/UpgradeTab';

const NAV_ICONS = {
	dashboard: LayoutGrid,
	analytics: BarChart3,
	wizard: Compass,
	languages: Globe,
	providers: KeyRound,
	content: FileText,
	bulk: Layers,
	gettext: Languages,
	glossary: BookOpen,
	switcher: SlidersHorizontal,
	upgrade: Sparkles,
	license: ShieldCheck,
};

function NavIcon({ name }) {
	const Icon = NAV_ICONS[name] || ShieldCheck;
	return <Icon size={16} strokeWidth={1.75} className="mlbs-nav-icon" aria-hidden="true" />;
}

const DEFAULT_TAB_SLUGS = {
	dashboard: 'multibasa',
	wizard: 'multibasa-wizard',
	languages: 'multibasa-languages',
	providers: 'multibasa-providers',
	content: 'multibasa-content',
	gettext: 'multibasa-gettext',
	glossary: 'multibasa-glossary',
	switcher: 'multibasa-switcher',
	upgrade: 'multibasa-upgrade',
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
	const canManage = config.canManageSettings !== false;
	const adminBaseUrl = config.adminBaseUrl || 'admin.php';
	const proComponents = window.mlbsProComponents || {};
	// The companion add-on explicitly declares its presence in boot config. A UI
	// component (especially a license panel) must never be treated as entitlement.
	const hasProAddon = Boolean(config.hasProAddon);
	const proApi = proComponents.proApi || null;
	const ProActiveProgressCard = proComponents.ActiveProgressCard || null;
	const ProAnalyticsTab = proComponents.AnalyticsTab || null;
	const ProBulkTranslateTab = proComponents.BulkTranslateTab || null;
	const ProLicenseTab = proComponents.LicenseTab || null;
	const runFullSiteTranslation = proComponents.runFullSiteTranslation || null;

	const [tab, setTab] = useState(() => resolveTabFromUrl(tabSlugs, config.initialTab || 'dashboard'));
	const [settings, setSettings] = useState(null);
	const [keys, setKeys] = useState({});
	const [assignableRoles, setAssignableRoles] = useState([]);
	const [catalog, setCatalog] = useState(config.catalog || {});
	const [isProActive, setIsProActive] = useState(Boolean(config.isProActive));
	const [toast, setToast] = useState(null);

	// Optional Pro queue state (ONLY active when MultiBasa Pro companion add-on is installed)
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
				if (Array.isArray(res.assignable_roles)) setAssignableRoles(res.assignable_roles);
				if (res.catalog) setCatalog(res.catalog);
			})
			.catch((e) => notify(e.message || 'Gagal memuat konfigurasi MultiBasa.', 'err'));

		if (hasProAddon && proApi?.listJobs) {
			proApi
				.listJobs()
				.then((res) => {
					const list = Array.isArray(res?.jobs) ? res.jobs : [];
					const live = list.find((j) => ['queued', 'running', 'paused'].includes(j.status));
					if (live) setActiveJob(live);
				})
				.catch(() => {});
		}
	}, []);

	useEffect(() => {
		if (countdownRef.current) clearInterval(countdownRef.current);
		if (waitSeconds <= 0) return undefined;
		countdownRef.current = setInterval(() => {
			setWaitSeconds((prev) => (prev > 1 ? prev - 1 : 0));
		}, 1000);
		return () => clearInterval(countdownRef.current);
	}, [waitSeconds > 0]);

	useEffect(() => {
		if (pollRef.current) clearTimeout(pollRef.current);
		if (!hasProAddon || !proApi?.tickJob) return undefined;
		if (!activeJob || ['completed', 'failed', 'cancelled', 'paused'].includes(activeJob.status)) {
			setWaitSeconds(0);
			return undefined;
		}
		if (waitSeconds > 0) return undefined;

		let cancelled = false;
		pollRef.current = setTimeout(() => {
			proApi
				.tickJob(activeJob.id)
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
							if (multiQueueRef.current.locales.length > 0 && proApi.startJob) {
								const [nextLocale, ...restLocales] = multiQueueRef.current.locales;
								multiQueueRef.current.locales = restLocales;
								setRemainingLocales(restLocales.length);
								proApi
									.startJob({
										job_type: multiQueueRef.current.jobType,
										target_locale: nextLocale,
										ids: multiQueueRef.current.ids,
									})
									.then((nextRes) => {
										if (nextRes.job) setActiveJob(nextRes.job);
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
					if (!cancelled) setWaitSeconds(5);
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
		if (!activeJob || !proApi?.controlJob) return;
		if (action === 'cancel') {
			multiQueueRef.current = { locales: [], jobType: 'posts', ids: [] };
			setRemainingLocales(0);
			setWaitSeconds(0);
		}
		if (action === 'resume') setWaitSeconds(0);
		proApi.controlJob(activeJob.id, action).then((res) => {
			if (res.job) setActiveJob(res.job);
		});
	};

	const handleStartFullSiteAll = async (options = null) => {
		if (fullSiteRunning || !runFullSiteTranslation) return;
		const configuredLocales = settings?.target_locales || [];
		const locales = options && Array.isArray(options.locales) && options.locales.length > 0 ? options.locales : configuredLocales;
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
		.slice(0, 2);

	useEffect(() => {
		syncWpSubmenuLabels(uiLang, tabSlugs);
	}, [uiLang]);

	const navItems = canManage
		? [
				{ id: 'dashboard', label: navLabels.dashboard },
				...(hasProAddon && ProAnalyticsTab ? [{ id: 'analytics', label: navLabels.analytics }] : []),
				{ id: 'wizard', label: navLabels.wizard },
				{ id: 'languages', label: navLabels.languages },
				{ id: 'providers', label: navLabels.providers },
				{ id: 'content', label: navLabels.content },
				...(hasProAddon && ProBulkTranslateTab ? [{ id: 'bulk', label: navLabels.bulk }] : []),
				{ id: 'gettext', label: navLabels.gettext },
				{ id: 'glossary', label: navLabels.glossary },
				{ id: 'switcher', label: navLabels.switcher },
				...(config.showUpgradeMenu && !hasProAddon ? [{ id: 'upgrade', label: navLabels.upgrade }] : []),
				...(hasProAddon && ProLicenseTab ? [{ id: 'license', label: navLabels.license }] : []),
			]
		: [
				{ id: 'dashboard', label: navLabels.dashboard },
				{ id: 'content', label: navLabels.content },
				...(hasProAddon && ProBulkTranslateTab ? [{ id: 'bulk', label: navLabels.bulk }] : []),
				{ id: 'glossary', label: navLabels.glossary },
			];

	return (
		<div className="mlbs-admin">
			<header className="mlbs-topbar">
				<div className="mlbs-brand">
					{!config.isWhiteLabel && config.logoUrl ? (
						<img src={config.logoUrl} alt={brandName} className="mlbs-brand-logo" width="36" height="36" />
					) : (
						<span className="mlbs-brand-mark" aria-hidden="true">
							{monogram || 'MB'}
						</span>
					)}
					<div>
						<h1>{brandName}</h1>
						<div className="mlbs-brand-sub">
							{t('Terjemahan AI WordPress BYOK, tanpa biaya per kata', 'BYOK WordPress AI translation, zero per-word fees')}
						</div>
					</div>
				</div>
				<div className="mlbs-topbar-tools">
					{canManage && tab !== 'wizard' && (
						<a
							href={getTabUrl('wizard')}
							className="mlbs-topbar-link"
							onClick={(e) => {
								if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
								e.preventDefault();
								navigateTab('wizard');
							}}
						>
							<Compass size={15} strokeWidth={1.75} aria-hidden="true" />
							{navLabels.wizard}
						</a>
					)}
					<Badge tone={isProActive ? 'info' : 'neutral'} size="md" dot pill>
						{hasProAddon ? (isProActive ? 'Pro' : 'Pro Add-on') : 'MultiBasa'} v{config.version || '1.0.0'}
					</Badge>
				</div>
			</header>

			{canManage && tab === 'wizard' ? (
				<main className="mlbs-main">
					{ProActiveProgressCard && (
						<ProActiveProgressCard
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
					)}
					{!settings ? (
						<div className="mlbs-card">
							<Skeleton lines={4} label={t(`Menyiapkan panduan ${brandName}`, `Preparing ${brandName} setup wizard`)} />
						</div>
					) : (
						<SetupWizard
							settings={settings}
							keys={keys}
							catalog={catalog}
							flagsUrl={config.flagsUrl || ''}
							uiLang={uiLang}
							brandName={brandName}
							onUpdated={setSettings}
							onKeysUpdated={setKeys}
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
								style={item.id === 'upgrade' ? { color: '#0f766e', fontWeight: 600 } : undefined}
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
						{ProActiveProgressCard && (
							<ProActiveProgressCard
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
						)}
						{!settings ? (
							<div className="mlbs-card">
								<Skeleton
									lines={4}
									label={t(`Menyiapkan ruang kerja ${brandName}`, `Preparing ${brandName} workspace`)}
								/>
							</div>
						) : (
							<>
								{tab === 'dashboard' && (
									<DashboardTab
										settings={settings}
										flagsUrl={config.flagsUrl || ''}
										uiLang={uiLang}
										canManage={canManage}
										hasProAddon={hasProAddon}
										proApi={proApi}
										jobCompletedTick={jobCompletedTick}
										onTrackJob={handleTrackJob}
										onSettingsUpdated={setSettings}
										onNavigate={navigateTab}
										onNotify={notify}
									/>
								)}
								{canManage && tab === 'analytics' && ProAnalyticsTab && (
									<ProAnalyticsTab
										settings={settings}
										flagsUrl={config.flagsUrl || ''}
										uiLang={uiLang}
										onNavigate={navigateTab}
										onNotify={notify}
									/>
								)}
								{canManage && tab === 'languages' && (
									<LanguagesTab
										settings={settings}
										catalog={catalog}
										flagsUrl={config.flagsUrl || ''}
										uiLang={uiLang}
										onUpdated={setSettings}
										onNavigate={navigateTab}
										onNotify={notify}
									/>
								)}
								{canManage && tab === 'providers' && (
									<ProvidersTab
										settings={settings}
										keys={keys}
										uiLang={uiLang}
										onUpdated={setSettings}
										onKeysUpdated={setKeys}
										onNotify={notify}
									/>
								)}
								{tab === 'content' && (
									<ContentManagerTab
										settings={settings}
										catalog={catalog}
										uiLang={uiLang}
										canManage={canManage}
										onNotify={notify}
									/>
								)}
								{tab === 'bulk' && ProBulkTranslateTab && (
									<ProBulkTranslateTab
										settings={settings}
										catalog={catalog}
										uiLang={uiLang}
										canManage={canManage}
										jobCompletedTick={jobCompletedTick}
										fullSiteRunning={fullSiteRunning}
										onStartFullSiteAll={handleStartFullSiteAll}
										onStopFullSiteAll={handleStopFullSiteAll}
										onTrackJob={handleTrackJob}
										onLocalProgress={setLocalProgress}
										onSettingsUpdated={setSettings}
										onNotify={notify}
									/>
								)}
								{canManage && tab === 'gettext' && (
									<GettextTab
										settings={settings}
										catalog={catalog}
										uiLang={uiLang}
										canManage={canManage}
										jobCompletedTick={jobCompletedTick}
										onTrackJob={handleTrackJob}
										onNotify={notify}
									/>
								)}
								{tab === 'glossary' && (
									<GlossaryTab settings={settings} catalog={catalog} uiLang={uiLang} onNotify={notify} />
								)}
								{canManage && tab === 'switcher' && (
									<SwitcherTab
										settings={settings}
										catalog={catalog}
										flagsUrl={config.flagsUrl || ''}
										uiLang={uiLang}
										wpAdminLocale={wpAdminLocale}
										assignableRoles={assignableRoles}
										onUpdated={setSettings}
										onRolesUpdated={setAssignableRoles}
										onNotify={notify}
									/>
								)}
								{canManage && tab === 'upgrade' && config.showUpgradeMenu && !hasProAddon && (
									<UpgradeTab uiLang={uiLang} />
								)}
								{canManage && tab === 'license' && hasProAddon && ProLicenseTab && (
									<ProLicenseTab
										settings={settings}
										uiLang={uiLang}
										onUpdated={setSettings}
										onLicenseChanged={(active) => setIsProActive(Boolean(active))}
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
