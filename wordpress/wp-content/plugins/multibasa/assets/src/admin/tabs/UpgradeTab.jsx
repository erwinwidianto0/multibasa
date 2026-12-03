import { ArrowUpRight, Check, Globe2, Layers, ShieldCheck, Sparkles } from 'lucide-react';
import { pickText } from '../i18n/ui';
import { Badge } from '../components/arc/badge/badge';
import ui from '../styles/ArcPage.module.css';

export default function UpgradeTab({ uiLang = 'id' }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const pricingUrl = uiLang === 'en' ? 'https://multibasa.com/en/pricing' : 'https://multibasa.com/harga';

	const highlights = [
		{
			icon: Globe2,
			title: t('Bahasa Target Tanpa Batas', 'Unlimited Target Languages'),
			desc: t(
				'Tambahkan lebih dari 2 bahasa sekaligus (10, 50, hingga 100+ bahasa termasuk dukungan penuh RTL Arab, Ibrani, Persia, dan Urdu).',
				'Translate your site into 10, 50, or 100+ languages simultaneously, including full RTL support for Arabic, Hebrew, Persian, and Urdu.'
			),
		},
		{
			icon: Layers,
			title: t('Agency White-Label', 'Agency White-Label'),
			desc: t(
				'Sesuaikan nama plugin, label menu WP Admin, dan tautan penulis agar tampil dengan merek agensi Anda untuk website klien.',
				'Customize the plugin name, WP Admin menu label, and author links to match your own agency branding on client sites.'
			),
		},
		{
			icon: ShieldCheck,
			title: t('Lisensi Multi-Domain & Lifetime', 'Multi-Domain & Lifetime Plans'),
			desc: t(
				'Pilihan paket Personal (1 situs), Business (5 situs), hingga Agency (domain tanpa batas & lisensi seumur hidup tanpa biaya tahunan).',
				'Flexible plans from Personal (1 site) and Business (5 sites) up to Agency (unlimited client domains & lifetime license).'
			),
		},
		{
			icon: Sparkles,
			title: t('Pembaruan 1-Klik & Dukungan Prioritas', '1-Click Updates & Priority Support'),
			desc: t(
				'Add-on terpisah MultiBasa Pro terpasang berdampingan dengan versi Free dan menerima pembaruan langsung dari WP Admin.',
				'Installed as a clean companion add-on alongside MultiBasa Free with 1-click updates directly inside WP Admin.'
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
							'MultiBasa Free sudah mencakup seluruh modul terjemahan untuk website bilingual (2 bahasa). Pasang plugin pendamping MultiBasa Pro ketika Anda membutuhkan banyak bahasa atau fitur agensi.',
							'MultiBasa Free already includes every core translation module for bilingual sites (2 languages). Install the separate MultiBasa Pro companion add-on when you need unlimited languages or agency tools.'
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					<Badge tone="info" size="md" dot>
						{t('Add-on Terpisah', 'Separate Add-on')}
					</Badge>
				</div>
			</header>

			<section className={ui.surfaceCard} aria-label={t('Keunggulan MultiBasa Pro', 'MultiBasa Pro highlights')}>
				<div className={ui.surfaceBody} style={{ padding: '24px' }}>
					<div
						style={{
							display: 'grid',
							gridTemplateColumns: 'repeat(auto-fit, minmax(260px, 1fr))',
							gap: '16px',
							marginBottom: '24px',
						}}
					>
						{highlights.map((item) => {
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
