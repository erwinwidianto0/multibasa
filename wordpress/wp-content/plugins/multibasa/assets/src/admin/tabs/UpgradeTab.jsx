import { ArrowUpRight, BarChart3, Check, Globe2, Languages, Layers, Search, ShieldCheck, ShoppingBag, Sparkles } from 'lucide-react';
import { pickText } from '../i18n/ui';
import { Badge } from '../components/arc/badge/badge';
import ui from '../styles/ArcPage.module.css';

export default function UpgradeTab({ uiLang = 'id' }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const pricingUrl = 'https://multibasa.com/en/pricing';

	const proModules = [
		{
			icon: ShoppingBag,
			title: t('WooCommerce Multilingual (HPOS)', 'WooCommerce Multilingual (HPOS)'),
			desc: t(
				'Terjemahkan produk, variasi, atribut, kategori, keranjang, checkout, halaman Akun Saya, hingga email transaksi pelanggan.',
				'Translate products, variations, attributes, categories, cart, checkout, My Account endpoints, and customer order emails.'
			),
		},
		{
			icon: Layers,
			title: t('Integrasi Elementor v3 & v4 Atomic', 'Elementor v3 & v4 Atomic Integration'),
			desc: t(
				'Overlay teks non-destruktif untuk widget Elementor klasik, Pro, dan v4 Atomic beserta widget Language Switcher khusus Elementor.',
				'Non-destructive text overlay for Classic, Pro, and v4 Atomic widgets plus a dedicated Elementor Language Switcher widget.'
			),
		},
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
				'Terjemahkan ratusan konten sekaligus lewat antrean latar belakang dengan cooldown kuota otomatis, serta terjemahan otomatis saat publikasi.',
				'Translate hundreds of items in background queues with automatic rate-limit cooldowns plus auto-translate on publish or update.'
			),
		},
		{
			icon: Languages,
			title: t('Editor Tema, Plugin & WP Core (.po/.mo)', 'Theme, Plugin & WP Core Editor (.po/.mo)'),
			desc: t(
				'Pindai dan terjemahkan string antarmuka tema dan plugin WordPress (termasuk kompilasi .mo dan paket bahasa resmi WordPress.org).',
				'Scan and translate theme and plugin interface strings with .mo compilation and official WordPress.org language pack downloads.'
			),
		},
		{
			icon: BarChart3,
			title: t('Analytics Pengunjung Tanpa Cookie & Realtime', 'Cookieless Local & Realtime Analytics'),
			desc: t(
				'Pantau distribusi bahasa pengunjung, klik switcher, sumber trafik, dan pengunjung aktif secara realtime 100% di database lokal.',
				'Track language traffic distribution, switcher clicks, referrers, and realtime active visitors 100% inside your local WordPress database.'
			),
		},
		{
			icon: ShieldCheck,
			title: t('Agency White-Label & Pembaruan 1-Klik', 'Agency White-Label & 1-Click Updates'),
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
							'MultiBasa Free sudah mendukung bahasa target tanpa batas, routing SEO hreflang/RTL, Visual Live Editor, Glosarium, dan AI BYOK. Pasang add-on terpisah MultiBasa Pro ketika Anda membutuhkan modul lanjutan di bawah ini.',
							'MultiBasa Free already includes unlimited target languages, hreflang/RTL SEO routing, Live Visual Editor, Glossary, and BYOK AI. Install the separate MultiBasa Pro companion add-on when you need the advanced modules below.'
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
