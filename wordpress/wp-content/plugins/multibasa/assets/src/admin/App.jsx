import { useEffect, useState } from '@wordpress/element';
import {
	BookOpen,
	Compass,
	FileText,
	Globe,
	KeyRound,
	Languages,
	LayoutGrid,
	Puzzle,
	SlidersHorizontal,
} from 'lucide-react';
import { api } from './api/client';
import { NAV_LABELS, pickText, resolveAdminLang, syncWpSubmenuLabels } from './i18n/ui';
import {
	getExtensionNavLabels,
	getRegisteredTabs,
	renderExtensionSlots,
	useAdminExtensions,
} from './utils/extensions';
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
import AddonsTab from './tabs/AddonsTab';

const NAV_ICONS = {
	dashboard: LayoutGrid,
	wizard: Compass,
	languages: Globe,
	providers: KeyRound,
	content: FileText,
	gettext: Languages,
	glossary: BookOpen,
	switcher: SlidersHorizontal,
	addons: Puzzle,
};

function NavIcon({ name, icon: CustomIcon }) {
	const Icon = CustomIcon || NAV_ICONS[name] || Puzzle;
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
	addons: 'multibasa-addons',
};

function mergeNavExtensions(baseItems, extensionTabs) {
	const items = [...baseItems];
	(extensionTabs || []).forEach((et) => {
		const entry = {
			id: et.id,
			label: et.resolvedLabel,
			icon: et.icon,
		};
		if (et.after) {
			const idx = items.findIndex((it) => it.id === et.after);
			if (idx >= 0) {
				items.splice(idx + 1, 0, entry);
				return;
			}
		}
		items.push(entry);
	});
	return items;
}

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
	const canManage = config.canManageSettings !== false;
	const adminBaseUrl = config.adminBaseUrl || 'admin.php';
	const extensions = useAdminExtensions();

	const [settings, setSettings] = useState(null);
	const [keys, setKeys] = useState({});
	const [assignableRoles, setAssignableRoles] = useState([]);
	const [purgeSummary, setPurgeSummary] = useState(null);
	const [wcContext, setWcContext] = useState(null);
	const [catalog, setCatalog] = useState(config.catalog || {});
	const [refreshTick, setRefreshTick] = useState(0);
	const [toast, setToast] = useState(null);
	const [contentIntent, setContentIntent] = useState(null);

	const wpAdminLocale = config.wpAdminLocale || config.siteLocale || 'en_US';
	const uiLang = settings
		? resolveAdminLang(settings.admin_language || 'auto', wpAdminLocale)
		: config.adminLang || resolveAdminLang('auto', wpAdminLocale);
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const extensionTabs = getRegisteredTabs(extensions, { canManage, uiLang });
	const tabSlugs = canManage
		? { ...DEFAULT_TAB_SLUGS, ...(config.tabSlugs || {}) }
		: config.tabSlugs || {
				dashboard: 'multibasa',
				content: 'multibasa-content',
				glossary: 'multibasa-glossary',
			};
	extensionTabs.forEach((et) => {
		if (et.slug && !tabSlugs[et.id]) {
			tabSlugs[et.id] = et.slug;
		}
	});
	const [tab, setTab] = useState(() => resolveTabFromUrl(tabSlugs, config.initialTab || 'dashboard'));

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

	const primaryTab = config.primaryTranslateTab || 'content';

	const openContentTarget = (opts = {}) => {
		const targetTab = opts.tab || primaryTab || 'content';
		if (targetTab === 'content') {
			setContentIntent({
				subtab: opts.subtab || '',
				openTranslateAll: Boolean(opts.openTranslateAll),
				locale: opts.locale || '',
				nonce: Date.now(),
			});
			navigateTab('content');
			return;
		}
		if (opts.openTranslateAll) {
			window.__mlbsPendingTranslateAll = {
				locale: opts.locale || '',
				ts: Date.now(),
			};
		}
		navigateTab(targetTab);
		if (opts.openTranslateAll) {
			window.setTimeout(() => {
				window.dispatchEvent(
					new CustomEvent('mlbs:open-translate-all', {
						detail: { locale: opts.locale || '' },
					})
				);
			}, 60);
		}
	};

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
				if (res.purge_summary) setPurgeSummary(res.purge_summary);
				if (res.wc_context) setWcContext(res.wc_context);
				if (res.catalog) setCatalog(res.catalog);
			})
			.catch((e) => notify(e.message || 'Gagal memuat konfigurasi MultiBasa.', 'err'));

		const onRefresh = () => setRefreshTick((n) => n + 1);
		window.addEventListener('mlbs:refresh', onRefresh);
		return () => {
			window.removeEventListener('mlbs:refresh', onRefresh);
		};
	}, []);

	const navLabels = NAV_LABELS[uiLang] || NAV_LABELS.en;
	const brandName = 'MultiBasa';
	const primaryLabel = config.primaryTranslateLabel || t('Terjemahkan konten', 'Translate content');

	useEffect(() => {
		syncWpSubmenuLabels(uiLang, tabSlugs, getExtensionNavLabels(extensions, uiLang));
	}, [uiLang, extensions.length]);

	const baseNavItems = canManage
		? [
				{ id: 'dashboard', label: navLabels.dashboard },
				{ id: 'wizard', label: navLabels.wizard },
				{ id: 'languages', label: navLabels.languages },
				{ id: 'providers', label: navLabels.providers },
				{ id: 'content', label: navLabels.content },
				{ id: 'gettext', label: navLabels.gettext },
				{ id: 'glossary', label: navLabels.glossary },
				{ id: 'switcher', label: navLabels.switcher },
				{ id: 'addons', label: navLabels.addons },
			]
		: [
				{ id: 'dashboard', label: navLabels.dashboard },
				{ id: 'content', label: navLabels.content },
				{ id: 'glossary', label: navLabels.glossary },
			];
	const navItems = mergeNavExtensions(baseNavItems, extensionTabs);
	const activeExtensionTab = extensionTabs.find((et) => et.id === tab) || null;

	return (
		<div className="mlbs-admin">
			<header className="mlbs-topbar">
				<div className="mlbs-brand">
					{config.logoUrl ? (
						<img src={config.logoUrl} alt="MultiBasa" className="mlbs-brand-logo" width="36" height="36" />
					) : (
						<span className="mlbs-brand-mark" aria-hidden="true">
							MB
						</span>
					)}
					<div>
						<h1>MultiBasa</h1>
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
					<Badge tone="neutral" size="md" dot pill>
						<span data-mlbs-version-label="1">MultiBasa v{config.version || '1.0.0'}</span>
					</Badge>
				</div>
			</header>

			{canManage && tab === 'wizard' ? (
				<main className="mlbs-main">
					{renderExtensionSlots(extensions, 'shellBanner', {
						settings,
						catalog,
						flagsUrl: config.flagsUrl || '',
						uiLang,
						canManage,
						onNotify: notify,
						onNavigate: navigateTab,
					})}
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
							primaryTab={primaryTab}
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
								aria-current={tab === item.id ? 'page' : undefined}
								onClick={(e) => {
									if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) {
										return;
									}
									e.preventDefault();
									navigateTab(item.id);
								}}
							>
								<NavIcon name={item.id} icon={item.icon} />
								<span>{item.label}</span>
							</a>
						))}
					</nav>

					<main className="mlbs-main">
						{renderExtensionSlots(extensions, 'shellBanner', {
							settings,
							catalog,
							flagsUrl: config.flagsUrl || '',
							uiLang,
							canManage,
							onNotify: notify,
							onNavigate: navigateTab,
						})}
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
										refreshTick={refreshTick}
										primaryTab={primaryTab}
										primaryLabel={primaryLabel}
										onSettingsUpdated={setSettings}
										onNavigate={navigateTab}
										onOpenContent={openContentTarget}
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
										launchIntent={contentIntent}
										onNotify={notify}
									/>
								)}
								{canManage && tab === 'gettext' && (
									<GettextTab
										settings={settings}
										catalog={catalog}
										uiLang={uiLang}
										canManage={canManage}
										refreshTick={refreshTick}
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
										purgeSummary={purgeSummary}
										wcContext={wcContext}
										onPurgeSummaryUpdated={setPurgeSummary}
										onWcContextUpdated={setWcContext}
										onUpdated={setSettings}
										onRolesUpdated={setAssignableRoles}
										onNotify={notify}
									/>
								)}
								{canManage && tab === 'addons' && <AddonsTab uiLang={uiLang} />}
								{activeExtensionTab &&
									activeExtensionTab.render({
										settings,
										catalog,
										flagsUrl: config.flagsUrl || '',
										uiLang,
										wpAdminLocale,
										canManage,
										refreshTick,
										onUpdated: setSettings,
										onNavigate: navigateTab,
										onNotify: notify,
									})}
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
