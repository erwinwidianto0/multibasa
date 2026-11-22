import { useEffect, useState } from '@wordpress/element';
import { api } from '../admin/api/client';

export default function LicenseTab({ settings, onUpdated, onLicenseChanged, onNotify }) {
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
			.catch((e) => onNotify(e.message || 'Gagal memuat status lisensi.', 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(load, []);

	const activate = (e) => {
		e.preventDefault();
		if (!keyInput.trim()) {
			onNotify('Masukkan License Key terlebih dahulu.', 'err');
			return;
		}
		setBusy(true);
		api.activateLicense(keyInput.trim())
			.then((res) => {
				if (res.ok) {
					setKeyInput('');
					onNotify(res.message || 'Lisensi berhasil diaktifkan.');
					load();
				} else {
					onNotify(res.message || 'Aktivasi lisensi gagal.', 'err');
				}
			})
			.catch((err) => onNotify(err.message || 'Gagal menghubungi server lisensi.', 'err'))
			.finally(() => setBusy(false));
	};

	const deactivate = () => {
		setBusy(true);
		api.deactivateLicense()
			.then((res) => {
				onNotify(res.message || 'Lisensi dilepas dari domain ini.');
				load();
			})
			.catch((err) => onNotify(err.message || 'Gagal melepas lisensi.', 'err'))
			.finally(() => setBusy(false));
	};

	const revalidate = () => {
		setBusy(true);
		api.validateLicense()
			.then(() => {
				onNotify('Status lisensi diperbarui dari server.');
				load();
			})
			.catch((err) => onNotify(err.message || 'Gagal memvalidasi lisensi.', 'err'))
			.finally(() => setBusy(false));
	};

	const saveWhiteLabel = () => {
		setSavingWl(true);
		api.saveSettings({ white_label: whiteLabel })
			.then((res) => {
				onUpdated(res.settings);
				onNotify('Pengaturan White-Label tersimpan. Muat ulang halaman untuk melihat nama menu baru.');
			})
			.catch((err) => onNotify(err.message || 'Gagal menyimpan White-Label.', 'err'))
			.finally(() => setSavingWl(false));
	};

	if (loading || !data) {
		return (
			<div className="mlbs-card">
				<p className="mlbs-card-desc">Memuat informasi lisensi MultiBasa Pro...</p>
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
						<h2 className="mlbs-card-title">Lisensi &amp; Pembaruan MultiBasa Pro</h2>
						<p className="mlbs-card-desc">
							Tanpa lisensi aktif, MultiBasa berjalan dalam <strong>Mode Free</strong> (semua fitur terjemahan aktif, maksimal 1 bahasa target). Aktifkan License Key Pro untuk membuka <strong>bahasa target tanpa batas</strong>, <strong>Agency White-Label</strong>, dan <strong>pembaruan 1-klik</strong>.
						</p>
					</div>
					<span className={`mlbs-badge ${isActive ? 'is-ok' : 'is-warn'}`}>
						{isActive ? `Aktif · ${String(st.plan || 'Pro').toUpperCase()}` : 'Belum Aktif'}
					</span>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Domain Situs Ini</div>
						<div className="mlbs-row-help">
							Setiap situs aktif (termasuk localhost) dihitung sebagai 1 slot kuota dan dapat dilepas kapan saja.
							{data.api_base_url && (
								<span style={{ display: 'block', marginTop: '2px' }}>
									Server lisensi: <code className="mlbs-mono">{data.api_base_url}</code>
								</span>
							)}
						</div>
					</div>
					<div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
						<code className="mlbs-mono" style={{ fontSize: '13.5px', fontWeight: 600 }}>
							{data.current_domain || '—'}
						</code>
						{data.is_local_domain && (
							<span className="mlbs-badge">Lokal / Staging</span>
						)}
					</div>
				</div>

				{isActive ? (
					<>
						<div className="mlbs-row">
							<div>
								<div className="mlbs-row-label">License Key Terdaftar</div>
								<div className="mlbs-row-help">Disimpan terenkripsi dengan AES-256-GCM.</div>
							</div>
							<span className="mlbs-badge mlbs-mono">{st.key_masked || 'MLBS-••••'}</span>
						</div>

						<div className="mlbs-row">
							<div>
								<div className="mlbs-row-label">Kuota Domain &amp; Masa Berlaku</div>
								<div className="mlbs-row-help">Pembaruan plugin otomatis dikirim langsung dari server resmi MultiBasa.</div>
							</div>
							<div style={{ maxWidth: '420px' }}>
								<div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '13px', gap: '12px', flexWrap: 'wrap' }} className="mlbs-num">
									<span>
										Kuota domain aktif:{' '}
										<strong>
											{usedAct} / {maxAct === 0 || maxAct >= 9999 ? 'Unlimited' : maxAct}
										</strong>
									</span>
									<span>{st.expires_at ? `Berlaku s/d ${st.expires_at.slice(0, 10)}` : 'Seumur Hidup (Lifetime)'}</span>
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
								{busy ? 'Memeriksa...' : 'Periksa Status Lisensi'}
							</button>
							<button type="button" className="mlbs-btn mlbs-btn-danger" disabled={busy} onClick={deactivate}>
								Lepas Lisensi dari Domain Ini
							</button>
						</div>
					</>
				) : (
					<form onSubmit={activate}>
						<div className="mlbs-row">
							<div>
								<div className="mlbs-row-label">Masukkan License Key</div>
								<div className="mlbs-row-help">Salin License Key dari email pembelian atau Customer Portal MultiBasa.</div>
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
								{busy ? 'Mengaktifkan...' : 'Aktifkan Lisensi Pro'}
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
							Ubah nama plugin dan menu admin WordPress sesuai identitas agensi Anda. Tersedia khusus paket Agency (Unlimited &amp; Lifetime).
						</p>
					</div>
					<span className={`mlbs-badge ${canWhiteLabel ? 'is-ok' : ''}`}>
						{canWhiteLabel ? 'Tersedia di Paket Anda' : 'Khusus Paket Agency'}
					</span>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Aktifkan White-Label</div>
						<div className="mlbs-row-help">Ganti nama MultiBasa di sidebar dan header admin situs klien.</div>
					</div>
					<label>
						<input
							type="checkbox"
							disabled={!canWhiteLabel}
							checked={whiteLabel.enabled}
							onChange={(e) => setWhiteLabel({ ...whiteLabel, enabled: e.target.checked })}
						/>{' '}
						Gunakan nama merek kustom
					</label>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Nama Plugin &amp; Label Menu</div>
						<div className="mlbs-row-help">Akan tampil di sidebar kiri WordPress Admin dan header halaman ini.</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
						<input
							type="text"
							className="mlbs-input"
							disabled={!canWhiteLabel}
							placeholder="Nama Plugin (misal: Studio Translate)"
							value={whiteLabel.plugin_name}
							onChange={(e) => setWhiteLabel({ ...whiteLabel, plugin_name: e.target.value })}
						/>
						<input
							type="text"
							className="mlbs-input"
							disabled={!canWhiteLabel}
							placeholder="Label Menu Admin"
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
							Sembunyikan tautan eksternal merek MultiBasa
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
						{savingWl ? 'Menyimpan...' : 'Simpan Pengaturan White-Label'}
					</button>
				</div>
			</div>
		</>
	);
}
