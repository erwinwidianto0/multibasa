import apiFetch from '@wordpress/api-fetch';
import { BarChart3, Layers, ShieldCheck } from 'lucide-react';
import LicenseTab from './LicenseTab';
import ProLanguageSettings from './ProLanguageSettings';
import ProSettingsPanel from './ProSettingsPanel';
import { ProHealthRows, buildProDashboardActivityTab } from './ProDashboardAddon';
import ProQueueShell from './components/ProQueueShell';
import AnalyticsTab from './tabs/AnalyticsTab';
import BulkTranslateTab from './tabs/BulkTranslateTab';
import { setLocalProgress, startFullSiteAll, stopFullSiteAll, trackJob, useQueueStore } from './utils/queueStore';

if (apiFetch && typeof apiFetch.use === 'function' && !window.__mlbsProApiMiddlewareRegistered) {
	window.__mlbsProApiMiddlewareRegistered = true;
	apiFetch.use((options, next) =>
		next(options).then((res) => {
			if (res && res.mode === 'async' && res.job && String(options?.path || '').includes('/gettext/ai-batch')) {
				trackJob(res.job);
			}
			return res;
		})
	);
}

function BulkTranslateTabWrapper(ctx) {
	const queue = useQueueStore();
	return (
		<BulkTranslateTab
			settings={ctx.settings}
			catalog={ctx.catalog}
			uiLang={ctx.uiLang}
			canManage={ctx.canManage}
			jobCompletedTick={ctx.refreshTick || ctx.jobCompletedTick || 0}
			fullSiteRunning={queue.fullSiteRunning}
			onStartFullSiteAll={(options) =>
				startFullSiteAll({
					settings: ctx.settings,
					catalog: ctx.catalog,
					uiLang: ctx.uiLang,
					onNotify: ctx.onNotify,
					options,
				})
			}
			onStopFullSiteAll={stopFullSiteAll}
			onTrackJob={trackJob}
			onLocalProgress={setLocalProgress}
			onSettingsUpdated={ctx.onUpdated}
			onNotify={ctx.onNotify}
		/>
	);
}

const extension = {
	id: 'multibasa-pro',
	exportExcludeKeys: ['enable_analytics', 'analytics_identify_users', 'analytics_respect_dnt'],
	slotHandlers: {
		languagesSettings: {
			getDefaults: (settings) => ({
				auto_translate_slugs: Boolean(settings?.auto_translate_slugs ?? true),
			}),
			getSavePayload: (form) => ({
				auto_translate_slugs: Boolean(form?.auto_translate_slugs),
			}),
		},
		generalSettings: {
			getDefaults: (settings) => ({
				enable_seo: settings?.enable_seo !== false,
				enable_analytics: Boolean(settings?.enable_analytics),
				analytics_exclude_admins:
					settings?.analytics_exclude_admins !== undefined ? Boolean(settings.analytics_exclude_admins) : true,
				analytics_identify_users: Boolean(settings?.analytics_identify_users),
				analytics_respect_dnt: Boolean(settings?.analytics_respect_dnt),
				analytics_retention_days: Number(settings?.analytics_retention_days || 90),
			}),
		},
	},
	slots: {
		shellBanner: (ctx) => <ProQueueShell settings={ctx.settings} uiLang={ctx.uiLang} onNotify={ctx.onNotify} />,
		languagesSettings: (ctx) => <ProLanguageSettings {...ctx} />,
		generalSettings: (ctx) => <ProSettingsPanel {...ctx} />,
		dashboardHealthRows: (ctx) => <ProHealthRows {...ctx} />,
		dashboardActivityTabs: (ctx) => [buildProDashboardActivityTab(ctx)],
	},
	tabs: [
		{
			id: 'analytics',
			after: 'dashboard',
			canManage: true,
			translatorAllowed: false,
			slug: 'multibasa-analytics',
			icon: BarChart3,
			label: { id: 'Analytics', en: 'Analytics' },
			render: (ctx) => (
				<AnalyticsTab
					settings={ctx.settings}
					flagsUrl={ctx.flagsUrl}
					uiLang={ctx.uiLang}
					onNavigate={ctx.onNavigate}
					onNotify={ctx.onNotify}
				/>
			),
		},
		{
			id: 'bulk',
			after: 'content',
			canManage: true,
			translatorAllowed: true,
			slug: 'multibasa-bulk',
			icon: Layers,
			label: { id: 'Massal & SEO', en: 'Bulk & SEO' },
			render: (ctx) => <BulkTranslateTabWrapper {...ctx} />,
		},
		{
			id: 'license',
			after: 'switcher',
			canManage: true,
			translatorAllowed: false,
			slug: 'multibasa-license',
			icon: ShieldCheck,
			label: { id: 'Lisensi & Pro', en: 'License & Pro' },
			render: (ctx) => (
				<LicenseTab
					settings={ctx.settings}
					uiLang={ctx.uiLang}
					onUpdated={ctx.onUpdated}
					onLicenseChanged={(active) =>
						window.dispatchEvent(
							new CustomEvent('mlbs:edition-badge', {
								detail: {
									label: active ? 'Pro' : 'Pro Add-on',
									tone: active ? 'info' : 'neutral',
								},
							})
						)
					}
					onNotify={ctx.onNotify}
				/>
			),
		},
	],
};

if (typeof window.mlbsRegisterAdminExtension === 'function') {
	window.mlbsRegisterAdminExtension(extension);
} else {
	window.mlbsAdminExtensions = Array.isArray(window.mlbsAdminExtensions)
		? [...window.mlbsAdminExtensions.filter((item) => item && item.id !== 'multibasa-pro'), extension]
		: [extension];
}
