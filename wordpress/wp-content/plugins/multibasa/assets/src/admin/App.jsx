import { useEffect, useState } from '@wordpress/element';
import { api } from './api/client';
import DashboardTab from './tabs/DashboardTab';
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

export default function App({ config }) {
	const [tab, setTab] = useState('dashboard');
	const [settings, setSettings] = useState(null);
	const [keys, setKeys] = useState({});
	const [catalog, setCatalog] = useState(config.catalog || {});
	const [toast, setToast] = useState(null);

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
			})
			.catch((e) => notify(e.message || 'Gagal memuat konfigurasi MultiBasa.', 'err'));
	}, []);

	const isProBuild = Boolean(config.isProBuild && window.mlbsProComponents?.LicenseTab);
	const ProLicenseTab = window.mlbsProComponents?.LicenseTab || null;
	const brandName = config.brandName || 'MultiBasa';
	const monogram = brandName
		.split(/\s+/)
		.map((w) => w[0] || '')
		.join('')
		.slice(0, 2)
		.toUpperCase();

	const navItems = [
		{ id: 'dashboard', label: 'Ringkasan' },
		{ id: 'languages', label: 'Bahasa & URL' },
		{ id: 'providers', label: 'Provider AI' },
		{ id: 'bulk', label: 'Terjemahan Massal' },
		{ id: 'gettext', label: 'Tema & Plugin (.po)' },
		{ id: 'glossary', label: 'Glosarium' },
		{ id: 'switcher', label: 'Switcher & Sistem' },
		...(isProBuild ? [{ id: 'license', label: 'Lisensi & Pro' }] : []),
	];

	return (
		<div className="mlbs-admin">
			<header className="mlbs-topbar">
				<div className="mlbs-brand">
					<span className="mlbs-brand-mark" aria-hidden="true">
						{monogram || 'MB'}
					</span>
					<div>
						<h1>{brandName}</h1>
						<div className="mlbs-brand-sub">Terjemahan AI WordPress BYOK · Tanpa Biaya Per Kata</div>
					</div>
				</div>
				<span className={`mlbs-edition-pill ${isProBuild ? 'is-pro' : ''}`}>
					{isProBuild ? 'Pro Edition' : 'Free Edition'} · v{config.version || '1.0.0'}
				</span>
			</header>

			<div className="mlbs-layout">
				<nav className="mlbs-nav" aria-label="Navigasi MultiBasa">
					{navItems.map((item) => (
						<button
							key={item.id}
							type="button"
							className={`mlbs-nav-btn ${tab === item.id ? 'is-active' : ''}`}
							aria-current={tab === item.id ? 'page' : undefined}
							onClick={() => setTab(item.id)}
						>
							<NavIcon name={item.id} />
							<span>{item.label}</span>
						</button>
					))}
				</nav>

				<main className="mlbs-main">
					{!settings ? (
						<div className="mlbs-card">
							<p className="mlbs-card-desc">Menyiapkan ruang kerja {brandName}...</p>
						</div>
					) : (
						<>
							{tab === 'dashboard' && <DashboardTab onNavigate={setTab} onNotify={notify} />}
							{tab === 'languages' && (
								<LanguagesTab
									settings={settings}
									catalog={catalog}
									flagsUrl={config.flagsUrl || ''}
									isProBuild={isProBuild}
									onUpdated={setSettings}
									onNotify={notify}
								/>
							)}
							{tab === 'providers' && (
								<ProvidersTab
									settings={settings}
									keys={keys}
									onUpdated={setSettings}
									onKeysUpdated={setKeys}
									onNotify={notify}
								/>
							)}
							{tab === 'bulk' && <BulkTranslateTab settings={settings} catalog={catalog} onNotify={notify} />}
							{tab === 'gettext' && (
								<GettextTab settings={settings} catalog={catalog} isProBuild={isProBuild} onNotify={notify} />
							)}
							{tab === 'glossary' && <GlossaryTab settings={settings} catalog={catalog} onNotify={notify} />}
							{tab === 'switcher' && (
								<SwitcherTab
									settings={settings}
									catalog={catalog}
									flagsUrl={config.flagsUrl || ''}
									isProBuild={isProBuild}
									onUpdated={setSettings}
									onNotify={notify}
								/>
							)}
							{tab === 'license' && isProBuild && ProLicenseTab && (
								<ProLicenseTab settings={settings} onUpdated={setSettings} onNotify={notify} />
							)}
						</>
					)}
				</main>
			</div>

			{toast && (
				<div className={`mlbs-toast ${toast.type === 'err' ? 'is-err' : ''}`} role="status" aria-live="polite">
					{toast.text}
				</div>
			)}
		</div>
	);
}
