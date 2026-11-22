import { useEffect, useState } from '@wordpress/element';
import { api } from '../admin/api/client';
import { pickText } from '../admin/i18n/ui';

export default function LicenseTab({ settings, uiLang = 'id', onUpdated, onLicenseChanged, onNotify }) {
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

	const deactivate = () => {
		setBusy(true);
		api.deactivateLicense()
			.then((res) => {
				onNotify(res.message || t('Lisensi dilepas dari domain ini.', 'License deactivated from this domain.'));
				load();
			})
			.catch((err) => onNotify(err.message || t('Gagal melepas lisensi.', 'Failed to deactivate license.'), 'err'))
			.finally(() => setBusy(false));
	};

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
			<div className="mlbs-card">
				<p className="mlbs-card-desc">{t('Memuat informasi lisensi MultiBasa Pro...', 'Loading MultiBasa Pro license details...')}</p>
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
		<>
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Lisensi & Pembaruan MultiBasa Pro', 'MultiBasa Pro License & Updates')}</h2>
						<p className="mlbs-card-desc">
							{uiLang === 'en' ? (
								<>
									Without an active license, MultiBasa runs in <strong>Free Mode</strong> (all translation modules enabled, max 1 target language). Activate a Pro License Key to unlock <strong>unlimited target languages</strong>, <strong>Agency White-Label</strong>, and <strong>1-click updates</strong>.
								</>
							) : (
								<>
									Tanpa lisensi aktif, MultiBasa berjalan dalam <strong>Mode Free</strong> (semua fitur terjemahan aktif, maksimal 1 bahasa target). Aktifkan License Key Pro untuk membuka <strong>bahasa target tanpa batas</strong>, <strong>Agency White-Label</strong>, dan <strong>pembaruan 1-klik</strong>.
								</>
							)}
						</p>
					</div>
					<span className={`mlbs-badge ${isActive ? 'is-ok' : 'is-warn'}`}>
						{isActive
							? `${t('Aktif', 'Active')} · ${String(st.plan || 'Pro').toUpperCase()}`
							: t('Belum Aktif', 'Not Active')}
					</span>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Domain Situs Ini', 'Current Site Domain')}</div>
						<div className="mlbs-row-help">
							{t(
								'Setiap situs aktif (termasuk localhost) dihitung sebagai 1 slot kuota dan dapat dilepas kapan saja.',
								'Every active site (including localhost) counts as 1 quota slot and can be deactivated anytime.'
							)}
							{data.api_base_url && (
								<span style={{ display: 'block', marginTop: '2px' }}>
									{t('Server lisensi:', 'License server:')} <code className="mlbs-mono">{data.api_base_url}</code>
								</span>
							)}
						</div>
					</div>
					<div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
						<code className="mlbs-mono" style={{ fontSize: '13.5px', fontWeight: 600 }}>
							{data.current_domain || '—'}
						</code>
						{data.is_local_domain && (
							<span className="mlbs-badge">{t('Lokal / Staging', 'Local / Staging')}</span>
						)}
					</div>
				</div>

				{isActive ? (
					<>
						<div className="mlbs-row">
							<div>
								<div className="mlbs-row-label">{t('License Key Terdaftar', 'Registered License Key')}</div>
								<div className="mlbs-row-help">{t('Disimpan terenkripsi dengan AES-256-GCM.', 'Stored encrypted with AES-256-GCM.')}</div>
							</div>
							<span className="mlbs-badge mlbs-mono">{st.key_masked || 'MLBS-••••'}</span>
						</div>

						<div className="mlbs-row">
							<div>
								<div className="mlbs-row-label">{t('Kuota Domain & Masa Berlaku', 'Domain Quota & Validity')}</div>
								<div className="mlbs-row-help">
									{t(
										'Pembaruan plugin otomatis dikirim langsung dari server resmi MultiBasa.',
										'Automatic plugin updates are delivered directly from the official MultiBasa server.'
									)}
								</div>
							</div>
							<div style={{ maxWidth: '420px' }}>
								<div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '13px', gap: '12px', flexWrap: 'wrap' }} className="mlbs-num">
									<span>
										{t('Kuota domain aktif:', 'Active domain quota:')}{' '}
										<strong>
											{usedAct} / {maxAct === 0 || maxAct >= 9999 ? 'Unlimited' : maxAct}
										</strong>
									</span>
									<span>
										{st.expires_at
											? `${t('Berlaku s/d', 'Valid until')} ${st.expires_at.slice(0, 10)}`
											: t('Seumur Hidup (Lifetime)', 'Lifetime')}
									</span>
								</div>
								{maxAct > 0 && maxAct < 9999 && (
									<div className="mlbs-progress">
										<div className="mlbs-progress-fill" style={{ width: `${quotaPct}%` }} />
									</div>
								)}
							</div>
						</div>

						<div className="mlbs-actions">
							<button type="button" className="mlbs-btn" disabled={busy} onClick={revalidate}>
								{busy ? t('Memeriksa...', 'Checking...') : t('Periksa Status Lisensi', 'Check License Status')}
							</button>
							<button type="button" className="mlbs-btn mlbs-btn-danger" disabled={busy} onClick={deactivate}>
								{t('Lepas Lisensi dari Domain Ini', 'Deactivate from This Domain')}
							</button>
						</div>
					</>
				) : (
					<form onSubmit={activate}>
						<div className="mlbs-row">
							<div>
								<div className="mlbs-row-label">{t('Masukkan License Key', 'Enter License Key')}</div>
								<div className="mlbs-row-help">
									{t(
										'Salin License Key dari email pembelian atau Customer Portal MultiBasa.',
										'Copy your License Key from your purchase email or MultiBasa Customer Portal.'
									)}
								</div>
							</div>
							<input
								type="text"
								className="mlbs-input mlbs-mono"
								placeholder="MLBS-XXXX-XXXX-XXXX-XXXX"
								value={keyInput}
								onChange={(e) => setKeyInput(e.target.value)}
								autoComplete="off"
							/>
						</div>
						<div className="mlbs-actions">
							<button type="submit" className="mlbs-btn mlbs-btn-primary" disabled={busy}>
								{busy ? t('Mengaktifkan...', 'Activating...') : t('Aktifkan Lisensi Pro', 'Activate Pro License')}
							</button>
						</div>
					</form>
				)}
			</div>

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">Agency White-Label</h2>
						<p className="mlbs-card-desc">
							{t(
								'Ubah nama plugin dan menu admin WordPress sesuai identitas agensi Anda. Tersedia khusus paket Agency (Unlimited & Lifetime).',
								'Customize plugin and WordPress admin menu branding for client sites. Available exclusively on the Agency plan (Unlimited & Lifetime).'
							)}
						</p>
					</div>
					<span className={`mlbs-badge ${canWhiteLabel ? 'is-ok' : ''}`}>
						{canWhiteLabel ? t('Tersedia di Paket Anda', 'Included in Your Plan') : t('Khusus Paket Agency', 'Agency Plan Only')}
					</span>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Aktifkan White-Label', 'Enable White-Label')}</div>
						<div className="mlbs-row-help">
							{t('Ganti nama MultiBasa di sidebar dan header admin situs klien.', 'Replace the MultiBasa brand in the client admin sidebar and header.')}
						</div>
					</div>
					<label>
						<input
							type="checkbox"
							disabled={!canWhiteLabel}
							checked={whiteLabel.enabled}
							onChange={(e) => setWhiteLabel({ ...whiteLabel, enabled: e.target.checked })}
						/>{' '}
						{t('Gunakan nama merek kustom', 'Use custom brand name')}
					</label>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Nama Plugin & Label Menu', 'Plugin Name & Menu Label')}</div>
						<div className="mlbs-row-help">
							{t('Akan tampil di sidebar kiri WordPress Admin dan header halaman ini.', 'Displayed in the WordPress Admin left sidebar and page header.')}
						</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
						<input
							type="text"
							className="mlbs-input"
							disabled={!canWhiteLabel}
							placeholder={t('Nama Plugin (misal: Studio Translate)', 'Plugin Name (e.g. Studio Translate)')}
							value={whiteLabel.plugin_name}
							onChange={(e) => setWhiteLabel({ ...whiteLabel, plugin_name: e.target.value })}
						/>
						<input
							type="text"
							className="mlbs-input"
							disabled={!canWhiteLabel}
							placeholder={t('Label Menu Admin', 'Admin Menu Label')}
							value={whiteLabel.menu_label}
							onChange={(e) => setWhiteLabel({ ...whiteLabel, menu_label: e.target.value })}
						/>
						<label>
							<input
								type="checkbox"
								disabled={!canWhiteLabel}
								checked={whiteLabel.hide_links}
								onChange={(e) => setWhiteLabel({ ...whiteLabel, hide_links: e.target.checked })}
							/>{' '}
							{t('Sembunyikan tautan eksternal merek MultiBasa', 'Hide external MultiBasa brand links')}
						</label>
					</div>
				</div>

				<div className="mlbs-actions">
					<button
						type="button"
						className="mlbs-btn mlbs-btn-primary"
						disabled={!canWhiteLabel || savingWl}
						onClick={saveWhiteLabel}
					>
						{savingWl ? t('Menyimpan...', 'Saving...') : t('Simpan Pengaturan White-Label', 'Save White-Label Settings')}
					</button>
				</div>
			</div>
		</>
	);
}
