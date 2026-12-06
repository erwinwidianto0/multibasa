import apiFetch from '@wordpress/api-fetch';
import { useEffect, useId, useState } from '@wordpress/element';
import { Check, KeyRound, RefreshCw, Unplug } from 'lucide-react';
import { pickText } from '../../../multibasa/assets/src/admin/i18n/ui';
import { Badge } from '../../../multibasa/assets/src/admin/components/arc/badge/badge';
import { Button } from '../../../multibasa/assets/src/admin/components/arc/button/button';
import { ConfirmMorph } from '../../../multibasa/assets/src/admin/components/arc/confirm-morph/confirm-morph';
import { Input } from '../../../multibasa/assets/src/admin/components/arc/input/input';
import { Progress } from '../../../multibasa/assets/src/admin/components/arc/progress/progress';
import { Skeleton } from '../../../multibasa/assets/src/admin/components/arc/skeleton/skeleton';
import { Switch } from '../../../multibasa/assets/src/admin/components/arc/switch/switch';
import ui from '../../../multibasa/assets/src/admin/styles/ArcPage.module.css';

const BASE = '/multibasa/v1';
const api = {
	getLicense: () => apiFetch({ path: `${BASE}/license` }),
	activateLicense: (license_key) =>
		apiFetch({ path: `${BASE}/license/activate`, method: 'POST', data: { license_key } }),
	deactivateLicense: () => apiFetch({ path: `${BASE}/license/deactivate`, method: 'POST' }),
	validateLicense: () => apiFetch({ path: `${BASE}/license/validate`, method: 'POST' }),
	saveSettings: (data) => apiFetch({ path: `${BASE}/settings`, method: 'POST', data }),
};

const PLAN_LABELS = {
	personal: 'Personal',
	business: 'Business',
	agency: 'Agency',
	pro: 'Pro',
};

function formatPlan(plan) {
	const key = String(plan || '').trim().toLowerCase();
	return PLAN_LABELS[key] || 'Pro';
}

export default function LicenseTab({ settings, uiLang = 'id', onUpdated, onLicenseChanged, onNotify }) {
	const id = useId();
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [data, setData] = useState(null);
	const [loading, setLoading] = useState(true);
	const [keyInput, setKeyInput] = useState('');
	const [busy, setBusy] = useState(false);

	const [whiteLabel, setWhiteLabel] = useState({
		enabled: Boolean(settings.white_label?.enabled),
		plugin_name: settings.white_label?.plugin_name || 'MultiBasa',
		menu_label: settings.white_label?.menu_label || 'MultiBasa',
		hide_links: Boolean(settings.white_label?.hide_links),
	});
	const [savingWl, setSavingWl] = useState(false);
	const [savedWl, setSavedWl] = useState(false);

	const load = () => {
		setLoading(true);
		api.getLicense()
			.then((res) => {
				setData(res);
				if (onLicenseChanged) onLicenseChanged(Boolean(res?.is_active));
			})
			.catch((e) => onNotify(e.message || t('Gagal memuat status lisensi.', 'Failed to load license status.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(load, []);

	const activate = (e) => {
		e.preventDefault();
		if (!keyInput.trim()) {
			onNotify(t('Masukkan License Key terlebih dahulu.', 'Please enter a License Key first.'), 'err');
			return;
		}
		setBusy(true);
		api.activateLicense(keyInput.trim())
			.then((res) => {
				if (res.ok) {
					setKeyInput('');
					onNotify(res.message || t('Lisensi berhasil diaktifkan.', 'License activated successfully.'));
					load();
				} else {
					onNotify(res.message || t('Aktivasi lisensi gagal.', 'License activation failed.'), 'err');
				}
			})
			.catch((err) => onNotify(err.message || t('Gagal menghubungi server lisensi.', 'Failed to reach license server.'), 'err'))
			.finally(() => setBusy(false));
	};

	const deactivate = () =>
		api.deactivateLicense().then((res) => {
			onNotify(res.message || t('Lisensi dilepas dari domain ini.', 'License deactivated from this domain.'));
			load();
		});

	const revalidate = () => {
		setBusy(true);
		api.validateLicense()
			.then(() => {
				onNotify(t('Status lisensi diperbarui dari server.', 'License status refreshed from server.'));
				load();
			})
			.catch((err) => onNotify(err.message || t('Gagal memvalidasi lisensi.', 'Failed to validate license.'), 'err'))
			.finally(() => setBusy(false));
	};

	const saveWhiteLabel = () => {
		setSavingWl(true);
		api.saveSettings({ white_label: whiteLabel })
			.then((res) => {
				onUpdated(res.settings);
				setSavedWl(true);
				onNotify(
					t(
						'Pengaturan White-Label tersimpan. Muat ulang halaman untuk melihat nama menu baru.',
						'White-Label settings saved. Reload the page to see the updated menu label.'
					)
				);
			})
			.catch((err) => onNotify(err.message || t('Gagal menyimpan White-Label.', 'Failed to save White-Label settings.'), 'err'))
			.finally(() => setSavingWl(false));
	};

	if (loading || !data) {
		return (
			<div className={ui.page} aria-busy="true">
				<header className={ui.header}>
					<div className={ui.headingGroup}>
						<h2 className={ui.title}>{t('Lisensi dan rilis Pro', 'Pro license and releases')}</h2>
					</div>
				</header>
				<section className={ui.surfaceCard}>
					<div className={ui.skeletonBody}>
						<Skeleton lines={4} label={t('Memuat status lisensi', 'Loading license status')} />
					</div>
				</section>
			</div>
		);
	}

	const st = data.state || {};
	const isActive = Boolean(data.is_active);
	const canWhiteLabel = Boolean(data.can_white_label);
	const maxAct = Number(st.max_activations || 0);
	const usedAct = Number(st.activations_used || 0);
	const quotaPct = maxAct > 0 ? Math.min(100, Math.round((usedAct / maxAct) * 100)) : 0;

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Lisensi dan rilis Pro', 'Pro license and releases')}</h2>
					<p className={ui.subtitle}>
						{t(
							'Aktifkan License Key MultiBasa Pro untuk dukungan prioritas, pengunduhan rilis terbaru melalui Customer Portal multibasa.com, dan fitur Agency White-Label pada modul WooCommerce, Elementor, SEO & Slug, Antrean Massal, Tema & Plugin (.po/.mo), dan Analytics.',
							'Activate your MultiBasa Pro License Key for priority support, official release downloads via the multibasa.com Customer Portal, and Agency White-Label alongside WooCommerce, Elementor, SEO & Slugs, Bulk Queue, Theme & Plugin (.po/.mo), and Analytics modules.'
						)}
					</p>
				</div>
				<Badge tone={isActive ? 'success' : 'warning'} size="md" dot>
					{isActive ? `${t('Aktif', 'Active')}, ${formatPlan(st.plan)}` : t('Belum aktif', 'Not active')}
				</Badge>
			</header>

			<section className={ui.surfaceCard} aria-label={t('Status lisensi', 'License status')}>
				<div className={ui.rowList}>
					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Domain situs ini', 'Current site domain')}</span>
							<p className={ui.settingHint}>
								{t(
									'Setiap situs aktif (termasuk localhost) dihitung sebagai 1 slot kuota dan dapat dilepas kapan saja.',
									'Every active site (including localhost) counts as 1 quota slot and can be deactivated anytime.'
								)}
							</p>
							{data.api_base_url && (
								<p className={ui.surfaceMeta}>
									{t('Server lisensi:', 'License server:')} <code className={ui.mono}>{data.api_base_url}</code>
								</p>
							)}
						</div>
						<div className={ui.headerActions}>
							<code className={ui.codeChip}>{data.current_domain || '-'}</code>
							{data.is_local_domain && (
								<Badge tone="neutral" size="sm">
									{t('Lokal / Staging', 'Local / Staging')}
								</Badge>
							)}
						</div>
					</div>

					{isActive ? (
						<>
							<div className={ui.settingRow}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>{t('License key terdaftar', 'Registered license key')}</span>
									<p className={ui.settingHint}>
										{t('Disimpan terenkripsi dengan AES-256-GCM.', 'Stored encrypted with AES-256-GCM.')}
									</p>
								</div>
								<Badge tone="info" size="md">
									<span className={ui.mono}>{st.key_masked || 'MLBS-••••'}</span>
								</Badge>
							</div>

							<div className={ui.settingRow}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>{t('Kuota domain dan masa berlaku', 'Domain quota and validity')}</span>
									<p className={ui.settingHint}>
										{st.expires_at
											? `${t('Berlaku sampai', 'Valid until')} ${st.expires_at.slice(0, 10)}`
											: t('Seumur hidup (Lifetime)', 'Lifetime access')}
									</p>
								</div>
								<div className={ui.progressWrap}>
									{maxAct > 0 && maxAct < 9999 ? (
										<Progress
											value={quotaPct}
											label={t(`${usedAct} dari ${maxAct} domain aktif`, `${usedAct} of ${maxAct} active domains`)}
											showValue
										/>
									) : (
										<Badge tone="success" size="md" dot>
											{t(`${usedAct} domain aktif (Unlimited)`, `${usedAct} active domains (Unlimited)`)}
										</Badge>
									)}
								</div>
							</div>
						</>
					) : (
						<form id={`${id}-activate-form`} onSubmit={activate}>
							<div className={ui.settingRow}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>{t('Masukkan License Key', 'Enter License Key')}</span>
									<p className={ui.settingHint}>
										{t(
											'Salin License Key dari email pembelian atau Customer Portal MultiBasa.',
											'Copy your License Key from your purchase email or MultiBasa Customer Portal.'
										)}
									</p>
								</div>
								<div className={ui.settingControl} style={{ width: '100%' }}>
									<div className={ui.fieldFull}>
										<Input
											label={t('License Key Pro', 'Pro License Key')}
											placeholder="MLBS-XXXX-XXXX-XXXX-XXXX"
											value={keyInput}
											onChange={(e) => setKeyInput(e.target.value)}
											autoComplete="off"
										/>
									</div>
								</div>
							</div>
						</form>
					)}
				</div>

				<div className={ui.surfaceFooter}>
					{isActive ? (
						<>
							<ConfirmMorph
								label={t('Lepas lisensi dari domain ini', 'Deactivate from this domain')}
								icon={<Unplug size={15} strokeWidth={1.75} aria-hidden="true" />}
								prompt={t('Lepas lisensi dari domain ini?', 'Deactivate license from this domain?')}
								confirmLabel={t('Lepas', 'Deactivate')}
								cancelLabel={t('Batal', 'Cancel')}
								pendingLabel={t('Melepas', 'Deactivating')}
								doneLabel={t('Terlepas', 'Deactivated')}
								onConfirm={deactivate}
							/>
							<Button variant="secondary" loading={busy} onClick={revalidate}>
								<RefreshCw size={15} strokeWidth={1.75} aria-hidden="true" />
								{t('Periksa status lisensi', 'Check license status')}
							</Button>
						</>
					) : (
						<>
							<span className={ui.surfaceMeta}>
								{t('Aktivasi langsung memverifikasi kuota domain secara real-time', 'Activation verifies your domain quota in real time')}
							</span>
							<Button type="submit" form={`${id}-activate-form`} loading={busy}>
								<KeyRound size={15} strokeWidth={1.75} aria-hidden="true" />
								{t('Aktifkan lisensi Pro', 'Activate Pro license')}
							</Button>
						</>
					)}
				</div>
			</section>

			<section className={ui.surfaceCard} aria-labelledby={`${id}-wl-heading`}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 id={`${id}-wl-heading`} className={ui.surfaceTitle}>
							Agency White-Label
						</h3>
						<p className={ui.surfaceMeta}>
							{t(
								'Ubah nama plugin dan menu admin WordPress sesuai identitas agensi Anda. Tersedia khusus paket Agency (Unlimited & Lifetime).',
								'Customize plugin and WordPress admin menu branding for client sites. Available exclusively on the Agency plan (Unlimited & Lifetime).'
							)}
						</p>
					</div>
					<Badge tone={canWhiteLabel ? 'success' : 'neutral'} size="sm" dot>
						{canWhiteLabel ? t('Tersedia di paket Anda', 'Included in your plan') : t('Khusus paket Agency', 'Agency plan only')}
					</Badge>
				</div>

				<div className={ui.rowList}>
					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-wl-on`} className={ui.settingTitle}>
								{t('Aktifkan White-Label', 'Enable White-Label')}
							</span>
							<p id={`${id}-wl-on-hint`} className={ui.settingHint}>
								{t('Ganti nama MultiBasa di sidebar dan header admin situs klien.', 'Replace the MultiBasa brand in the client admin sidebar and header.')}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-wl-on`}
							aria-describedby={`${id}-wl-on-hint`}
							disabled={!canWhiteLabel}
							checked={whiteLabel.enabled}
							onCheckedChange={(enabled) => {
								setSavedWl(false);
								setWhiteLabel({ ...whiteLabel, enabled });
							}}
						/>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Nama plugin dan label menu', 'Plugin name and menu label')}</span>
							<p className={ui.settingHint}>
								{t('Tampil di sidebar kiri WordPress Admin dan header halaman ini.', 'Displayed in the WordPress Admin left sidebar and page header.')}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<div className={`${ui.fieldFull} ${ui.stackMd}`}>
								<Input
									label={t('Nama plugin', 'Plugin name')}
									disabled={!canWhiteLabel}
									placeholder={t('Contoh: Studio Translate', 'Example: Studio Translate')}
									value={whiteLabel.plugin_name}
									onChange={(e) => {
										setSavedWl(false);
										setWhiteLabel({ ...whiteLabel, plugin_name: e.target.value });
									}}
								/>
								<Input
									label={t('Label menu admin', 'Admin menu label')}
									disabled={!canWhiteLabel}
									placeholder={t('Label menu admin', 'Admin menu label')}
									value={whiteLabel.menu_label}
									onChange={(e) => {
										setSavedWl(false);
										setWhiteLabel({ ...whiteLabel, menu_label: e.target.value });
									}}
								/>
							</div>
						</div>
					</div>

					<div className={ui.settingRowCompact}>
						<div className={ui.settingCopy}>
							<span id={`${id}-wl-links`} className={ui.settingTitle}>
								{t('Sembunyikan tautan eksternal MultiBasa', 'Hide external MultiBasa links')}
							</span>
							<p id={`${id}-wl-links-hint`} className={ui.settingHint}>
								{t('Menghapus URL penulis dan plugin MultiBasa di daftar Plugin WordPress.', 'Removes MultiBasa author and plugin URLs on the WordPress Plugins list.')}
							</p>
						</div>
						<Switch
							aria-labelledby={`${id}-wl-links`}
							aria-describedby={`${id}-wl-links-hint`}
							disabled={!canWhiteLabel}
							checked={whiteLabel.hide_links}
							onCheckedChange={(hide_links) => {
								setSavedWl(false);
								setWhiteLabel({ ...whiteLabel, hide_links });
							}}
						/>
					</div>
				</div>

				<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
					<Button
						variant="secondary"
						loading={savingWl}
						disabled={!canWhiteLabel}
						onClick={saveWhiteLabel}
					>
						{savedWl && <Check size={15} strokeWidth={1.75} aria-hidden="true" />}
						{savedWl
							? t('Tersimpan', 'Saved')
							: t('Simpan pengaturan White-Label', 'Save White-Label settings')}
					</Button>
				</div>
			</section>
		</div>
	);
}
