import { ArrowUpRight, BarChart3, Check, Search, ShieldCheck, Sparkles } from 'lucide-react';
import { pickText } from '../i18n/ui';
import { Badge } from '../components/arc/badge/badge';
import ui from '../styles/ArcPage.module.css';

export default function UpgradeTab({ uiLang = 'id' }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const pricingUrl = 'https://multibasa.com/en/pricing';

	const proModules = [
		{
			icon: Search,
			title: t('SEO Meta, Slug URL UTF-8 & XML Sitemap', 'SEO Meta, UTF-8 URL Slugs & XML Sitemaps'),
			desc: t(
				'Integrasi Yoast SEO, Rank Math, dan AIOSEO, terjemahan slug URL asli (termasuk Arab, Jepang, Korea, Mandarin), serta XML Sitemap per bahasa.',
				'Yoast SEO, Rank Math, and AIOSEO metadata translation, native UTF-8 URL slugs, and dedicated per-language XML Sitemaps.'
			),
		},
		{
			icon: Sparkles,
			title: t('Antrean Massal & Auto-Translate Otomatis', 'Async Bulk Queue & Auto-Translate'),
			desc: t(
				'Terjemahkan ratusan konten sekaligus lewat antrean latar belakang (Action Scheduler / WP-Cron) dengan cooldown kuota otomatis, terjemahan 1-klik seluruh situs, dan auto-translate saat publikasi.',
				'Translate hundreds of items in background queues (Action Scheduler / WP-Cron) with automatic rate-limit cooldowns, 1-click full-site translation, and auto-translate on publish.'
			),
		},
		{
			icon: BarChart3,
			title: t('Analytics Pengunjung Tanpa Cookie & Realtime', 'Cookieless Local & Realtime Analytics'),
			desc: t(
				'Pantau distribusi bahasa pengunjung, klik switcher, sumber trafik, dan pengunjung aktif secara realtime 100% di database lokal Anda.',
				'Track language traffic distribution, switcher clicks, referrers, and realtime active visitors 100% inside your local WordPress database.'
			),
		},
		{
			icon: ShieldCheck,
			title: t('Agency White-Label, Pembaruan 1-Klik & Prioritas', 'Agency White-Label, 1-Click Updates & Priority Support'),
			desc: t(
				'Ganti nama merek plugin dan label menu untuk situs klien (paket Agency) beserta pembaruan 1-klik langsung dari dashboard WP Admin.',
				'Rebrand the plugin name and admin menu for client sites (Agency plan) with 1-click updates right inside WP Admin.'
			),
		},
	];

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('MultiBasa Pro (Add-on Pendamping)', 'MultiBasa Pro (Companion Add-on)')}</h2>
					<p className={ui.subtitle}>
						{t(
							'MultiBasa Free sudah mencakup bahasa target tanpa batas, WooCommerce HPOS, Elementor v3/v4 Atomic, Editor .po/.mo Tema & Plugin, Visual Live Editor, Glosarium, dan AI BYOK. Pasang add-on terpisah MultiBasa Pro ketika Anda membutuhkan 4 modul otomatisasi & SEO lanjutan di bawah ini.',
							'MultiBasa Free already includes unlimited target languages, WooCommerce HPOS, Elementor v3/v4 Atomic, Theme & Plugin .po/.mo Editor, Live Visual Editor, Glossary, and BYOK AI. Install the separate MultiBasa Pro companion add-on when you need the 4 automation & SEO modules below.'
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					<Badge tone="info" size="md" dot>
						{t('Add-on Terpisah', 'Separate Add-on')}
					</Badge>
				</div>
			</header>

			<section className={ui.surfaceCard} aria-label={t('Modul MultiBasa Pro', 'MultiBasa Pro modules')}>
				<div className={ui.surfaceBody} style={{ padding: '24px' }}>
					<div
						style={{
							display: 'grid',
							gridTemplateColumns: 'repeat(auto-fit, minmax(260px, 1fr))',
							gap: '16px',
							marginBottom: '24px',
						}}
					>
						{proModules.map((item) => {
							const Icon = item.icon;
							return (
								<div
									key={item.title}
									style={{
										border: '1px solid var(--ui-border)',
										borderRadius: '10px',
										padding: '18px',
										background: 'var(--ui-surface-subtle, rgba(15, 23, 42, 0.02))',
									}}
								>
									<div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '8px' }}>
										<Icon size={18} strokeWidth={1.75} aria-hidden="true" />
										<strong style={{ fontSize: '14px' }}>{item.title}</strong>
									</div>
									<p className={ui.settingHint} style={{ margin: 0, lineHeight: 1.55 }}>
										{item.desc}
									</p>
								</div>
							);
						})}
					</div>

					<div
						style={{
							display: 'flex',
							alignItems: 'center',
							justifyContent: 'space-between',
							flexWrap: 'wrap',
							gap: '16px',
							paddingTop: '18px',
							borderTop: '1px solid var(--ui-border)',
						}}
					>
						<div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px' }}>
							<Check size={15} strokeWidth={2} aria-hidden="true" />
							<span>
								{t(
									'Tetap memakai API key AI Anda sendiri (BYOK) — 0% markup biaya per kata.',
									'Still 100% Bring-Your-Own-Key (BYOK) — zero per-word SaaS markups.'
								)}
							</span>
						</div>
						<a
							href={pricingUrl}
							target="_blank"
							rel="noopener noreferrer"
							style={{
								display: 'inline-flex',
								alignItems: 'center',
								gap: '6px',
								padding: '10px 18px',
								borderRadius: '8px',
								background: '#0f766e',
								color: '#ffffff',
								fontWeight: 600,
								fontSize: '13.5px',
								textDecoration: 'none',
							}}
						>
							<span>{t('Lihat Paket & Harga MultiBasa Pro', 'View MultiBasa Pro Plans & Pricing')}</span>
							<ArrowUpRight size={15} strokeWidth={2} aria-hidden="true" />
						</a>
					</div>
				</div>
			</section>
		</div>
	);
}
