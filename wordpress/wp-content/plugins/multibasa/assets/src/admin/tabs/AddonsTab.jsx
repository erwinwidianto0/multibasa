import { BarChart3, Briefcase, Check, ExternalLink, Layers, Zap } from 'lucide-react';
import { pickText } from '../i18n/ui';
import { useAdminExtensions } from '../utils/extensions';
import { Alert } from '../components/arc/alert/alert';
import ui from '../styles/ArcPage.module.css';

const ADDON_CARDS = [
	{
		id: 'background-queue',
		Icon: Layers,
		anchor: 'automatic-translation',
		titleId: 'Antrean di latar belakang',
		titleEn: 'Background queue',
		descId:
			'Proses ribuan halaman tetap jalan di server walau tab browser ditutup. Kalau API sedang sibuk, ia menunggu lalu mencoba lagi.',
		descEn:
			'Thousands of pages keep translating on your server after you close the tab. If the API is busy, it waits and retries.',
		fitId: 'Situs dengan konten banyak',
		fitEn: 'Large sites',
	},
	{
		id: 'auto-publish',
		Icon: Zap,
		anchor: 'automatic-translation',
		titleId: 'Terjemah otomatis saat terbit',
		titleEn: 'Translate on publish',
		descId:
			'Begitu post atau produk diterbitkan atau diubah, terjemahannya ikut diperbarui tanpa perlu klik apa-apa.',
		descEn:
			'When a post or product is published or edited, its translations update on their own.',
		fitId: 'Tim yang rutin menerbitkan konten',
		fitEn: 'Teams that publish often',
	},
	{
		id: 'visitor-stats',
		Icon: BarChart3,
		anchor: 'translation-analytics',
		titleId: 'Statistik pengunjung per bahasa',
		titleEn: 'Visitors by language',
		descId:
			'Lihat bahasa mana yang paling sering dipakai pengunjung. Tanpa cookie, dan data tetap tersimpan di database Anda sendiri.',
		descEn:
			'See which languages your visitors use most. No cookies, and the data stays in your own database.',
		fitId: 'Menentukan bahasa prioritas',
		fitEn: 'Deciding which languages matter',
	},
	{
		id: 'agency-branding',
		Icon: Briefcase,
		anchor: 'features-matrix-title',
		titleId: 'White-label untuk agensi',
		titleEn: 'White-label for agencies',
		descId:
			'Ganti nama plugin dan label menu di situs klien, lalu terima pembaruan langsung dari multibasa.com.',
		descEn:
			'Rename the plugin and its menu on client sites, with updates delivered from multibasa.com.',
		fitId: 'Agensi & freelancer',
		fitEn: 'Agencies & freelancers',
	},
];

const FREE_CORE_ITEMS = [
	{
		id: 'unlimited-lang',
		idText: 'Bahasa tanpa batas + RTL',
		enText: 'Unlimited languages + RTL',
	},
	{
		id: 'byok-ai',
		idText: 'AI pilihan Anda (Gemini, DeepL, OpenAI, dll.)',
		enText: 'Your own AI key (Gemini, DeepL, OpenAI, and more)',
	},
	{
		id: 'seo-slugs',
		idText: 'SEO, slug URL & sitemap per bahasa',
		enText: 'SEO metadata, URL slugs & per-language sitemaps',
	},
	{
		id: 'woo-pricing',
		idText: 'WooCommerce + harga per bahasa',
		enText: 'WooCommerce + per-language pricing',
	},
	{
		id: 'elementor-live',
		idText: 'Elementor & Live Editor',
		enText: 'Elementor & Live Visual Editor',
	},
	{
		id: 'gettext-pomo',
		idText: 'Terjemahan tema & plugin (.po/.mo)',
		enText: 'Theme & plugin string editor (.po/.mo)',
	},
	{
		id: 'translate-all',
		idText: 'Tombol Terjemahkan Semua',
		enText: 'Translate All interactive button',
	},
	{
		id: 'compat-options',
		idText: 'Opsi tema & kompatibilitas 20 tema/plugin populer',
		enText: 'Theme options & 20 popular theme/plugin profiles',
	},
];

export default function AddonsTab({ uiLang = 'id' }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const extensions = useAdminExtensions();
	const featuresBaseUrl = uiLang === 'en' ? 'https://multibasa.com/features' : 'https://multibasa.com/id/fitur';
	const homeUrl = uiLang === 'en' ? 'https://multibasa.com/' : 'https://multibasa.com/id';

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Add-ons', 'Add-ons')}</h2>
					<p className={ui.subtitle}>
						{t(
							'Semua fitur di plugin ini gratis dan tanpa batas bahasa. Kalau butuh otomatisasi atau fitur untuk agensi, ada plugin tambahan yang bisa dipasang terpisah.',
							"Everything in this plugin is free, with no language limit. If you need automation or agency tools, there's a separate add-on you can install."
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					<a
						href={homeUrl}
						target="_blank"
						rel="noopener noreferrer"
						className={ui.providerGuideLink}
						style={{ height: 'var(--control-height-md)', padding: '0 14px', fontSize: 'var(--text-sm)' }}
					>
						<span>multibasa.com</span>
						<ExternalLink size={14} strokeWidth={1.75} aria-hidden="true" />
					</a>
				</div>
			</header>

			{extensions.length > 0 && (
				<Alert
					tone="success"
					title={t('Plugin tambahan aktif', 'Add-on active')}
				>
					<span>
						{t(
							'Plugin tambahan sudah terpasang. Menunya ada di sidebar.',
							'Your add-on is installed. Its menu is available in the sidebar.'
						)}
					</span>
				</Alert>
			)}

			<section className={ui.addonSection} aria-labelledby="mlbs-addons-cards-heading">
				<h3 id="mlbs-addons-cards-heading" className={ui.addonSectionHeading}>
					{t('Untuk kebutuhan yang lebih besar', 'For larger workflows')}
				</h3>

				<div className={ui.addonCardsGrid} data-testid="mlbs-addon-cards">
					{ADDON_CARDS.map(({ id, Icon, anchor, titleId, titleEn, descId, descEn, fitId, fitEn }) => (
						<article key={id} className={ui.addonCard} data-addon-card={id}>
							<div className={ui.addonCardIcon} aria-hidden="true">
								<Icon size={20} strokeWidth={1.75} />
							</div>
							<h4 className={ui.addonCardTitle}>{t(titleId, titleEn)}</h4>
							<p className={ui.addonCardDesc}>{t(descId, descEn)}</p>
							<p className={ui.addonCardFit}>
								{t('Cocok untuk: ', 'Best for: ')}
								<span>{t(fitId, fitEn)}</span>
							</p>
							<div className={ui.addonCardFoot}>
								<span className={ui.addonCardTag}>{t('Plugin terpisah', 'Separate add-on')}</span>
								<a
									href={`${featuresBaseUrl}#${anchor}`}
									target="_blank"
									rel="noopener noreferrer"
									className={ui.addonCardLink}
								>
									<span>{t('Lihat detail', 'View details')}</span>
									<ExternalLink size={13} strokeWidth={1.75} aria-hidden="true" />
								</a>
							</div>
						</article>
					))}
				</div>
			</section>

			<section className={ui.surfaceCard} aria-labelledby="mlbs-core-included-title">
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id="mlbs-core-included-title" className={ui.surfaceTitle}>
							{t('Sudah ada di plugin gratis ini', 'Already included in this free plugin')}
						</h3>
					</div>
				</div>

				<ul className={ui.coreIncludedList} data-testid="mlbs-free-core-list">
					{FREE_CORE_ITEMS.map((item) => (
						<li key={item.id} className={ui.coreIncludedItem}>
							<Check size={15} strokeWidth={2} className={ui.coreIncludedCheck} aria-hidden="true" />
							<span>{t(item.idText, item.enText)}</span>
						</li>
					))}
				</ul>
			</section>

			<p className={ui.addonsFootnote}>
				{t(
					'Plugin tambahan tidak wajib. Situs multibahasa Anda tetap berjalan penuh tanpanya.',
					'Add-ons are optional. Your multilingual site works fully without them.'
				)}
			</p>
		</div>
	);
}
