import { useId } from '@wordpress/element';
import { Check } from 'lucide-react';
import { pickText } from '../../../multibasa/assets/src/admin/i18n/ui';
import { Button } from '../../../multibasa/assets/src/admin/components/arc/button/button';
import SegmentedControl from '../../../multibasa/assets/src/admin/components/arc/segmented-control/segmented-control';
import { Switch } from '../../../multibasa/assets/src/admin/components/arc/switch/switch';
import ui from '../../../multibasa/assets/src/admin/styles/ArcPage.module.css';

export default function ProSettingsPanel({ form, patchForm, saving, saved, onSave, uiLang = 'id' }) {
	const id = useId();
	const t = (idText, enText) => pickText(uiLang, idText, enText);

	const integrationRows = [
		{
			key: 'enable_woocommerce',
			title: t('WooCommerce (HPOS)', 'WooCommerce (HPOS)'),
			hint: t('Produk, variasi, atribut, keranjang, dan endpoint akun.', 'Products, variations, attributes, cart, and account endpoints.'),
		},
		{
			key: 'enable_elementor',
			title: t('Elementor v3 dan v4 Atomic', 'Elementor v3 and v4 Atomic'),
			hint: t('Overlay non-destruktif menjaga tata letak dan style 100% utuh.', 'Non-destructive text overlay keeps layout and styles 100% intact.'),
		},
		{
			key: 'enable_seo',
			title: t('SEO metadata, slug URL, dan sitemap XML', 'SEO metadata, URL slugs, and XML sitemaps'),
			hint: t('Yoast, Rank Math, AIOSEO, slug UTF-8, dan XML sitemap per bahasa.', 'Yoast, Rank Math, AIOSEO, UTF-8 slugs, and per-language XML sitemaps.'),
		},
		{
			key: 'enable_gettext',
			title: t('Override sistem, tema, dan plugin (.po/.mo)', 'Core, theme, and plugin overrides (.po/.mo)'),
			hint: t('Kompilasi berkas .mo dan paket bahasa resmi WordPress.', 'Compiles .mo catalogs and official WordPress language packs.'),
		},
	];

	return (
		<>
			<section className={ui.surfaceCard} aria-labelledby={`${id}-analytics`}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id={`${id}-analytics`} className={ui.surfaceTitle}>
							{t('Analytics pengunjung dan privasi (Pro)', 'Visitor analytics and privacy (Pro)')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t(
								'100% lokal tanpa cookie, tanpa IP mentah, dan menghormati DNT/GPC otomatis',
								'100% local, cookieless, zero raw IP storage, and auto-honors DNT/GPC'
							)}
						</p>
					</div>
				</div>
				<div className={ui.rowList}>
					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-analytics-enable`} className={ui.settingTitle}>
								{t('Aktifkan analytics pengunjung lokal', 'Enable local visitor & realtime analytics')}
							</span>
							<p id={`${id}-analytics-enable-hint`} className={ui.settingHint}>
								{t(
									'Menjalankan beacon < 3 KB untuk mencatat kunjungan bahasa, klik switcher, dan pengunjung realtime.',
									'Runs a < 3 KB beacon to track language views, switcher clicks, and realtime visitors.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-analytics-enable`}
							aria-describedby={`${id}-analytics-enable-hint`}
							checked={Boolean(form.enable_analytics)}
							onCheckedChange={(enable_analytics) => patchForm({ enable_analytics })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-analytics-admins`} className={ui.settingTitle}>
								{t('Abaikan Administrator WP', 'Exclude WP Administrators')}
							</span>
							<p id={`${id}-analytics-admins-hint`} className={ui.settingHint}>
								{t(
									'Kunjungan admin saat login tidak masuk laporan.',
									'Logged-in admin visits are excluded from reports.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-analytics-admins`}
							aria-describedby={`${id}-analytics-admins-hint`}
							checked={form.analytics_exclude_admins !== false}
							onCheckedChange={(analytics_exclude_admins) => patchForm({ analytics_exclude_admins })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-analytics-users`} className={ui.settingTitle}>
								{t('Identifikasi user login (Opsional GDPR)', 'Identify logged-in users (Optional GDPR)')}
							</span>
							<p id={`${id}-analytics-users-hint`} className={ui.settingHint}>
								{t(
									'Nonaktif = seluruh pengunjung anonim. Terhubung otomatis ke alat Export/Hapus Privasi WordPress.',
									'Off = full anonymity. Integrated with WordPress Personal Data Exporter and Eraser.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-analytics-users`}
							aria-describedby={`${id}-analytics-users-hint`}
							checked={Boolean(form.analytics_identify_users)}
							onCheckedChange={(analytics_identify_users) => patchForm({ analytics_identify_users })}
						/>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-analytics-dnt`} className={ui.settingTitle}>
								{t('Abaikan pengunjung DNT / GPC (Opsional)', 'Skip DNT / GPC browsers (Optional)')}
							</span>
							<p id={`${id}-analytics-dnt-hint`} className={ui.settingHint}>
								{t(
									'Aktif = abaikan semua kunjungan yang mengirim header Do Not Track / GPC.',
									'On = drop all visits sending Do Not Track / GPC headers.'
								)}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-analytics-dnt`}
							aria-describedby={`${id}-analytics-dnt-hint`}
							checked={Boolean(form.analytics_respect_dnt)}
							onCheckedChange={(analytics_respect_dnt) => patchForm({ analytics_respect_dnt })}
						/>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Retensi riwayat otomatis', 'Auto-prune retention')}</span>
							<p className={ui.settingHint}>
								{t(
									'Data lebih lama dihapus otomatis setiap hari agar database tetap ringan.',
									'Older records prune daily to keep your database lightweight.'
								)}
							</p>
						</div>
						<div className={ui.settingControl}>
							<SegmentedControl
								label={t('Retensi analytics', 'Analytics retention')}
								value={String(form.analytics_retention_days || 90)}
								onValueChange={(val) => patchForm({ analytics_retention_days: Number(val) })}
								options={[
									{ value: '30', label: t('30 Hari', '30 Days') },
									{ value: '90', label: t('90 Hari', '90 Days') },
									{ value: '180', label: t('180 Hari', '180 Days') },
								]}
							/>
						</div>
					</div>
				</div>
				<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
					<Button loading={saving} onClick={onSave}>
						{saved && <Check size={15} strokeWidth={1.75} aria-hidden="true" />}
						{saved
							? t('Tersimpan', 'Saved')
							: t('Simpan pengaturan switcher dan sistem', 'Save switcher and system settings')}
					</Button>
				</div>
			</section>

			<section className={ui.surfaceCard} aria-labelledby={`${id}-pro-integrations`}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id={`${id}-pro-integrations`} className={ui.surfaceTitle}>
							{t('Integrasi modul Pro', 'Pro module integrations')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t('Aktifkan integrasi otomatis MultiBasa Pro untuk ekosistem WordPress Anda', 'Enable MultiBasa Pro integrations for your WordPress stack')}
						</p>
					</div>
				</div>
				<div className={ui.rowList}>
					{integrationRows.map((item) => (
						<div key={item.key} className={ui.settingRowCompact}>
							<div className={ui.settingCopy}>
								<span id={`${id}-${item.key}`} className={ui.settingTitle}>
									{item.title}
								</span>
								<p id={`${id}-${item.key}-hint`} className={ui.settingHint}>
									{item.hint}
								</p>
							</div>
							<Switch
								aria-labelledby={`${id}-${item.key}`}
								aria-describedby={`${id}-${item.key}-hint`}
								checked={form[item.key] !== false}
								onCheckedChange={(val) => patchForm({ [item.key]: val })}
							/>
						</div>
					))}
				</div>
				<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
					<Button loading={saving} onClick={onSave}>
						{saved && <Check size={15} strokeWidth={1.75} aria-hidden="true" />}
						{saved
							? t('Tersimpan', 'Saved')
							: t('Simpan pengaturan switcher dan sistem', 'Save switcher and system settings')}
					</Button>
				</div>
			</section>
		</>
	);
}
