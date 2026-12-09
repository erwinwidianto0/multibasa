import { ExternalLink, Puzzle } from 'lucide-react';
import { pickText } from '../i18n/ui';
import { useAdminExtensions } from '../utils/extensions';
import { Alert } from '../components/arc/alert/alert';
import ui from '../styles/ArcPage.module.css';

const COMPANION_MODULES = [
	{
		id: 'async-bulk-queue',
		titleId: 'Async Background Bulk Queue (Action Scheduler & WP-Cron)',
		titleEn: 'Async Background Bulk Queue (Action Scheduler & WP-Cron)',
		descId:
			'Menjalankan antrean terjemahan massal di server latar belakang meskipun tab browser ditutup, lengkap dengan retry backoff saat rate limit 429/503, tombol Jeda/Lanjutkan, dan aksi massal daftar pos.',
		descEn:
			'Runs bulk translation queues on your server in the background even after closing your browser tab, with 429/503 retry backoff, Pause/Resume controls, and post-list bulk actions.',
	},
	{
		id: 'auto-translate-publish',
		titleId: 'Auto-Translate Otomatis Saat Terbit & Pembaruan',
		titleEn: 'Auto-Translate on Publish & Update',
		descId:
			'Memicu antrean terjemahan otomatis setiap kali pos, halaman, produk WooCommerce, atau CPT pilihan diterbitkan maupun diperbarui, serta 1-klik Auto-Translate satu halaman penuh di Live Editor.',
		descEn:
			'Automatically queues background translations whenever posts, pages, WooCommerce products, or selected CPTs are published or updated, plus 1-click full-page Auto-Translate in the Live Editor.',
	},
	{
		id: 'cookieless-analytics',
		titleId: 'Analitik Pengunjung Lokal & Realtime Tanpa Cookie',
		titleEn: 'Cookieless Local & Realtime Visitor Analytics',
		descId:
			'Statistik kunjungan dan perpindahan bahasa lokal di database Anda tanpa cookie maupun penyimpanan IP mentah (hash harian HMAC-SHA256), menghormati DNT/GPC, mengecualikan admin, serta ekspor CSV.',
		descEn:
			'Local traffic and language-switch analytics stored in your database without cookies or raw IP logging (daily HMAC-SHA256 hash), respecting DNT/GPC, excluding admins, with CSV export.',
	},
	{
		id: 'agency-whitelabel-updates',
		titleId: 'White-Label Agensi & Pembaruan Plugin Pendamping',
		titleEn: 'Agency White-Label & Companion Plugin Updates',
		descId:
			'Sesuaikan nama tampilan plugin, label menu WP Admin, dan atribusi penulis untuk situs klien agensi, dilengkapi pembaruan bertanda tangan digital dari portal resmi multibasa.com.',
		descEn:
			'Customize plugin display name, WP Admin menu label, and author attribution for client websites, paired with signed plugin updates delivered from the official multibasa.com portal.',
	},
];

const CORE_INCLUDED_ROWS = [
	{
		id: 'core-lang',
		titleId: '102 Bahasa & 6 Aksara RTL Tanpa Batas',
		titleEn: '102 Locales & 6 RTL Scripts — Unlimited Languages',
		descId: 'Aktifkan sebanyak mungkin bahasa target tanpa kuota kata atau penguncian fitur berbayar, lengkap dengan dukungan RTL otomatis dan deteksi bahasa browser.',
		descEn: 'Enable unlimited target languages with zero word caps or feature locks, including automatic RTL styling and optional browser-language banner.',
	},
	{
		id: 'core-ai',
		titleId: 'BYOK AI Multi-Provider & Failover Otomatis',
		titleEn: 'Multi-Provider BYOK AI & Automatic Failover',
		descId: 'Google Gemini, DeepL Free/Pro, OpenAI, OpenRouter, Groq, dan LibreTranslate dengan kunci API terenkripsi AES-256-GCM serta SHA-256 cache.',
		descEn: 'Connect Google Gemini, DeepL Free/Pro, OpenAI, OpenRouter, Groq, or LibreTranslate with AES-256-GCM encrypted keys and SHA-256 source-hash caching.',
	},
	{
		id: 'core-seo',
		titleId: 'SEO Meta, Slug URL UTF-8 & XML Sitemap Multibahasa',
		titleEn: 'SEO Metadata, UTF-8 URL Slugs & XML Sitemaps',
		descId: 'Terjemahkan judul/deskripsi SEO & OpenGraph (Yoast, Rank Math, AIOSEO, SEOPress, Core), kelola Slug URL multibahasa bersih, tag hreflang, serta sitemap per bahasa.',
		descEn: 'Translate SEO titles/descriptions & OpenGraph (Yoast, Rank Math, AIOSEO, SEOPress, Core), manage clean Unicode URL slugs, hreflang tags, and per-language XML sitemaps.',
	},
	{
		id: 'core-woo-elementor',
		titleId: 'WooCommerce HPOS + Harga Per Bahasa, Elementor & Editor Visual',
		titleEn: 'WooCommerce HPOS + Per-Language Pricing, Elementor & Live Visual Editor',
		descId: 'Dukung harga manual & mata uang per bahasa (Simple & Variable), Elementor v3/v4, Dynamic DOM, editor katalog .po/.mo, serta tombol browser Terjemahkan Semua.',
		descEn: 'Manual per-language pricing & currencies on Simple and Variable products, non-destructive Elementor v3/v4, Dynamic DOM, .po/.mo editor, and interactive browser Translate All.',
	},
];

export default function AddonsTab({ uiLang = 'id' }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const extensions = useAdminExtensions();
	const portalUrl = uiLang === 'en' ? 'https://multibasa.com/features' : 'https://multibasa.com/id/fitur';
	const homeUrl = uiLang === 'en' ? 'https://multibasa.com/' : 'https://multibasa.com/id';

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Add-ons Opsional', 'Optional Add-ons')}</h2>
					<p className={ui.subtitle}>
						{t(
							'Semua fitur inti multibahasa MultiBasa terbuka 100% gratis tanpa batas bahasa, tanpa kuota kata, dan tanpa kunci lisensi. Halaman ini hanya memuat informasi mengenai plugin pendamping terpisah yang tersedia di luar WordPress.org.',
							'All core MultiBasa multilingual features are 100% free with unlimited languages, zero word quotas, and no license locks. This page provides informational details about optional companion modules available separately outside WordPress.org.'
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					<a
						href={portalUrl}
						target="_blank"
						rel="noopener noreferrer"
						className={`${ui.providerGuideLink} ${ui.providerGuideLinkPrimary}`}
						style={{ height: 'var(--control-height-md)', padding: '0 14px', fontSize: 'var(--text-sm)' }}
					>
						<Puzzle size={15} strokeWidth={1.75} aria-hidden="true" />
						<span>{t('Pelajari di multibasa.com', 'Explore on multibasa.com')}</span>
						<ExternalLink size={14} strokeWidth={1.75} aria-hidden="true" />
					</a>
				</div>
			</header>

			{extensions.length > 0 && (
				<Alert
					tone="success"
					title={t('Ekstensi pendamping aktif di situs ini', 'Companion extension active on this site')}
				>
					<span>
						{t(
							'Sebuah plugin ekstensi MultiBasa saat ini telah dimuat dan menambahkan tab pengaturannya pada menu samping.',
							'A companion extension plugin is currently loaded and has registered its additional tabs in the sidebar menu.'
						)}
					</span>
				</Alert>
			)}

			<section className={ui.surfaceCard} aria-labelledby="mlbs-companion-addons-title">
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id="mlbs-companion-addons-title" className={ui.surfaceTitle}>
							{t('Modul Plugin Pendamping Opsional (MultiBasa Pro)', 'Optional Companion Add-on Modules (MultiBasa Pro)')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t(
								'Didistribusikan sebagai plugin pendamping terpisah di multibasa.com untuk otomatisasi antrean latar belakang server, analitik lokal, dan white-label agensi. Tidak diperlukan untuk mengoperasikan situs multibahasa penuh.',
								'Distributed as a standalone companion plugin on multibasa.com for server-side background automation, local analytics, and agency white-labeling. Never required for full multilingual sites.'
							)}
						</p>
					</div>
				</div>

				<dl className={ui.addonsGrid}>
					{COMPANION_MODULES.map((addon) => (
						<div key={addon.id} className={ui.addonItem}>
							<dt className={ui.addonTitle}>{t(addon.titleId, addon.titleEn)}</dt>
							<dd className={ui.addonDesc}>{t(addon.descId, addon.descEn)}</dd>
						</div>
					))}
				</dl>

				<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
					<a
						href={homeUrl}
						target="_blank"
						rel="noopener noreferrer"
						className={ui.providerGuideLink}
						style={{ height: 'var(--control-height-md)', padding: '0 14px', fontSize: 'var(--text-sm)' }}
					>
						<span>{t('Kunjungi situs resmi multibasa.com', 'Visit official website multibasa.com')}</span>
						<ExternalLink size={14} strokeWidth={1.75} aria-hidden="true" />
					</a>
				</div>
			</section>

			<section className={ui.surfaceCard} aria-labelledby="mlbs-core-included-title">
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id="mlbs-core-included-title" className={ui.surfaceTitle}>
							{t('Sudah Termasuk 100% Gratis di MultiBasa Core', 'Included 100% Free in MultiBasa Core')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t(
								'Seluruh kemampuan berikut berjalan mandiri di instalasi WordPress Anda tanpa kunci lisensi maupun layanan berlangganan MultiBasa.',
								'Every capability below runs directly inside your WordPress site with no license keys or MultiBasa subscription required.'
							)}
						</p>
					</div>
				</div>

				<dl className={ui.addonsGrid}>
					{CORE_INCLUDED_ROWS.map((row) => (
						<div key={row.id} className={ui.addonItem}>
							<dt className={ui.addonTitle}>{t(row.titleId, row.titleEn)}</dt>
							<dd className={ui.addonDesc}>{t(row.descId, row.descEn)}</dd>
						</div>
					))}
				</dl>
			</section>
		</div>
	);
}
