import { useState } from '@wordpress/element';
import { api } from '../api/client';

export default function SwitcherTab({ settings, catalog, flagsUrl, isProBuild, onUpdated, onNotify }) {
	const [form, setForm] = useState({
		switcher_style: settings.switcher_style || 'dropdown',
		switcher_show_flags: Boolean(settings.switcher_show_flags),
		switcher_show_native: Boolean(settings.switcher_show_native),
		switcher_floating: Boolean(settings.switcher_floating),
		switcher_floating_pos: settings.switcher_floating_pos || 'bottom-end',
		auto_detect_banner: Boolean(settings.auto_detect_banner),
		enable_woocommerce: Boolean(settings.enable_woocommerce),
		enable_elementor: Boolean(settings.enable_elementor),
		enable_seo: Boolean(settings.enable_seo),
		enable_gettext: Boolean(settings.enable_gettext),
		delete_data_on_uninstall: Boolean(settings.delete_data_on_uninstall),
	});
	const [saving, setSaving] = useState(false);

	// Cache purge & JSON export/import state
	const [includeManual, setIncludeManual] = useState(false);
	const [purging, setPurging] = useState(false);
	const [importJson, setImportJson] = useState('');
	const [importing, setImporting] = useState(false);

	const previewLocales = [settings.source_locale || 'id_ID', ...(settings.target_locales || ['en_US'])].slice(0, 4);

	const save = () => {
		setSaving(true);
		api.saveSettings(form)
			.then((res) => {
				onUpdated(res.settings);
				onNotify('Pengaturan switcher & sistem tersimpan.');
			})
			.catch((e) => onNotify(e.message || 'Gagal menyimpan pengaturan.', 'err'))
			.finally(() => setSaving(false));
	};

	const exportSettingsJson = () => {
		const safeExport = { ...settings, ...form };
		const blob = new Blob([JSON.stringify(safeExport, null, 2)], { type: 'application/json' });
		const url = URL.createObjectURL(blob);
		const a = document.createElement('a');
		a.href = url;
		a.download = 'multibasa-settings.json';
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		URL.revokeObjectURL(url);
		onNotify('Pengaturan diekspor ke multibasa-settings.json (tanpa API key).');
	};

	const runImportSettings = () => {
		try {
			const parsed = JSON.parse(importJson);
			setImporting(true);
			api.importSettings(parsed)
				.then((res) => {
					onUpdated(res.settings);
					setImportJson('');
					onNotify('Pengaturan berhasil diimpor.');
				})
				.catch((e) => onNotify(e.message || 'Gagal mengimpor pengaturan.', 'err'))
				.finally(() => setImporting(false));
		} catch {
			onNotify('Format JSON tidak valid. Periksa kembali teks yang ditempel.', 'err');
		}
	};

	const runPurgeCache = () => {
		setPurging(true);
		api.purgeCache(includeManual)
			.then((res) => {
				onNotify(`Cache terjemahan dibersihkan (${res.deleted || 0} entri dihapus).`);
			})
			.catch((e) => onNotify(e.message || 'Gagal membersihkan cache.', 'err'))
			.finally(() => setPurging(false));
	};

	return (
		<>
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">Pengaturan Language Switcher</h2>
						<p className="mlbs-card-desc">
							Ringan (&lt; 5 KB vanilla JS/CSS tanpa jQuery) dengan bendera SVG lokal. Juga tersedia lewat shortcode{' '}
							<code className="mlbs-mono">[mlbs_switcher]</code>.
						</p>
					</div>
				</div>

				{/* Live Craftsman Preview Box */}
				<div
					style={{
						background: 'var(--ui-canvas)',
						border: '1px solid var(--ui-border)',
						borderRadius: '10px',
						padding: '16px 18px',
						marginBottom: '16px',
						display: 'flex',
						flexDirection: 'column',
						gap: '10px',
					}}
				>
					<div style={{ fontSize: '11.5px', fontWeight: 600, textTransform: 'uppercase', letterSpacing: '0.04em', color: 'var(--ui-ink-muted)' }}>
						Pratinjau Langsung
					</div>
					<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', alignItems: 'center' }}>
						{form.switcher_style === 'dropdown' ? (
							<div
								style={{
									display: 'inline-flex',
									alignItems: 'center',
									gap: '8px',
									background: '#ffffff',
									border: '1px solid var(--ui-border-strong)',
									borderRadius: '999px',
									padding: '7px 14px',
									fontSize: '13px',
									fontWeight: 500,
								}}
							>
								{form.switcher_show_flags && (
									<img
										className="mlbs-flag-sm"
										src={`${flagsUrl}${catalog?.[previewLocales[0]]?.flag || 'id'}.svg`}
										alt=""
										aria-hidden="true"
									/>
								)}
								<span>
									{form.switcher_show_native
										? catalog?.[previewLocales[0]]?.native || previewLocales[0]
										: (catalog?.[previewLocales[0]]?.code || 'ID').toUpperCase()}
								</span>
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" aria-hidden="true">
									<path d="m6 9 6 6 6-6" />
								</svg>
							</div>
						) : (
							previewLocales.map((loc, idx) => {
								const meta = catalog?.[loc] || { flag: 'id', native: loc, code: loc.slice(0, 2) };
								return (
									<span
										key={loc}
										style={{
											display: 'inline-flex',
											alignItems: 'center',
											gap: '6px',
											background: idx === 0 ? 'var(--ui-accent-soft)' : '#ffffff',
											border: `1px solid ${idx === 0 ? 'var(--ui-accent)' : 'var(--ui-border-strong)'}`,
											color: idx === 0 ? 'var(--ui-accent)' : 'var(--ui-ink)',
											borderRadius: '8px',
											padding: '6px 10px',
											fontSize: '12.5px',
											fontWeight: idx === 0 ? 600 : 500,
										}}
									>
										{(form.switcher_show_flags || form.switcher_style === 'flags') && (
											<img className="mlbs-flag-sm" src={`${flagsUrl}${meta.flag}.svg`} alt="" aria-hidden="true" />
										)}
										{form.switcher_style !== 'flags' && (
											<span>{form.switcher_show_native ? meta.native : meta.code.toUpperCase()}</span>
										)}
									</span>
								);
							})
						)}
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Gaya Tampilan Default</div>
						<div className="mlbs-row-help">Diterapkan pada shortcode dan widget pemilih bahasa.</div>
					</div>
					<select
						className="mlbs-select"
						value={form.switcher_style}
						onChange={(e) => setForm({ ...form, switcher_style: e.target.value })}
					>
						<option value="dropdown">Dropdown Pill (Ringkas)</option>
						<option value="inline">Inline Horizontal</option>
						<option value="flags">Ikon Bendera Saja</option>
					</select>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Elemen Label</div>
						<div className="mlbs-row-help">Atur bendera SVG lokal dan nama bahasa asli.</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
						<label>
							<input
								type="checkbox"
								checked={form.switcher_show_flags}
								onChange={(e) => setForm({ ...form, switcher_show_flags: e.target.checked })}
							/>{' '}
							Tampilkan bendera SVG lokal (tanpa CDN eksternal)
						</label>
						<label>
							<input
								type="checkbox"
								checked={form.switcher_show_native}
								onChange={(e) => setForm({ ...form, switcher_show_native: e.target.checked })}
							/>{' '}
							Tampilkan nama asli bahasa (Bahasa Indonesia, English, العربية)
						</label>
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Tombol Mengambang (Floating Pill)</div>
						<div className="mlbs-row-help">Tampilkan pemilih bahasa otomatis di pojok layar tanpa ubah tema.</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
						<label>
							<input
								type="checkbox"
								checked={form.switcher_floating}
								onChange={(e) => setForm({ ...form, switcher_floating: e.target.checked })}
							/>{' '}
							Aktifkan Floating Switcher di seluruh halaman depan
						</label>
						{form.switcher_floating && (
							<select
								className="mlbs-select"
								style={{ maxWidth: '240px' }}
								value={form.switcher_floating_pos}
								onChange={(e) => setForm({ ...form, switcher_floating_pos: e.target.value })}
							>
								<option value="bottom-end">Pojok Kanan Bawah (RTL-aware)</option>
								<option value="bottom-start">Pojok Kiri Bawah (RTL-aware)</option>
							</select>
						)}
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Saran Bahasa Browser (Ramah SEO)</div>
						<div className="mlbs-row-help">
							Tampilkan bar saran ringan bila bahasa browser pengunjung cocok dengan bahasa target (tanpa redirect paksa sehingga aman bagi Googlebot). Juga tersedia di menu klasik lewat <code className="mlbs-mono">Appearance &rarr; Menus</code>.
						</div>
					</div>
					<label>
						<input
							type="checkbox"
							checked={form.auto_detect_banner}
							onChange={(e) => setForm({ ...form, auto_detect_banner: e.target.checked })}
						/>{' '}
						Aktifkan saran bahasa browser non-intrusif
					</label>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Integrasi Modul</div>
						<div className="mlbs-row-help">Aktifkan integrasi otomatis untuk ekosistem WordPress Anda.</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '7px' }}>
						{isProBuild && (
							<>
								<label>
									<input
										type="checkbox"
										checked={form.enable_woocommerce}
										onChange={(e) => setForm({ ...form, enable_woocommerce: e.target.checked })}
									/>{' '}
									WooCommerce (Produk, variasi &amp; atribut — kompatibel HPOS)
								</label>
								<label>
									<input
										type="checkbox"
										checked={form.enable_elementor}
										onChange={(e) => setForm({ ...form, enable_elementor: e.target.checked })}
									/>{' '}
									Elementor (JSON <code className="mlbs-mono">_elementor_data</code> aman)
								</label>
								<label>
									<input
										type="checkbox"
										checked={form.enable_seo}
										onChange={(e) => setForm({ ...form, enable_seo: e.target.checked })}
									/>{' '}
									SEO Metadata (Yoast, RankMath, AIOSEO &amp; tag hreflang)
								</label>
							</>
						)}
						<label>
							<input
								type="checkbox"
								checked={form.enable_gettext}
								onChange={(e) => setForm({ ...form, enable_gettext: e.target.checked })}
							/>{' '}
							Override Tema &amp; Plugin (.mo + WP 6.5+ .l10n.php)
						</label>
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Pembersihan Saat Uninstall</div>
						<div className="mlbs-row-help">Secara default data terjemahan tetap aman jika plugin dihapus sementara.</div>
					</div>
					<label>
						<input
							type="checkbox"
							checked={form.delete_data_on_uninstall}
							onChange={(e) => setForm({ ...form, delete_data_on_uninstall: e.target.checked })}
						/>{' '}
						Hapus permanen seluruh tabel database &amp; pengaturan saat plugin di-uninstall
					</label>
				</div>

				<div className="mlbs-actions">
					<button type="button" className="mlbs-btn mlbs-btn-primary" disabled={saving} onClick={save}>
						{saving ? 'Menyimpan...' : 'Simpan Pengaturan Switcher & Sistem'}
					</button>
				</div>
			</div>

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">Pemeliharaan Cache &amp; Cadangan Pengaturan</h2>
						<p className="mlbs-card-desc">Ekspor/impor konfigurasi JSON lintas situs (API key tidak ikut diekspor demi keamanan).</p>
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Bersihkan Cache Terjemahan</div>
						<div className="mlbs-row-help">Menghapus hasil terjemahan AI tersimpan agar dapat diterjemahkan ulang dari awal.</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
						<label>
							<input
								type="checkbox"
								checked={includeManual}
								onChange={(e) => setIncludeManual(e.target.checked)}
							/>{' '}
							Ikut hapus entri yang sudah diedit manual (tidak disarankan)
						</label>
						<div>
							<button type="button" className="mlbs-btn mlbs-btn-danger" disabled={purging} onClick={runPurgeCache}>
								{purging ? 'Membersihkan...' : 'Bersihkan Cache Terjemahan'}
							</button>
						</div>
					</div>
				</div>

				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Ekspor &amp; Impor JSON</div>
						<div className="mlbs-row-help">Gandakan konfigurasi bahasa dan tampilan ke situs WordPress lain.</div>
					</div>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
						<div>
							<button type="button" className="mlbs-btn" onClick={exportSettingsJson}>
								Unduh Pengaturan (.json)
							</button>
						</div>
						<textarea
							className="mlbs-textarea mlbs-mono"
							rows={3}
							placeholder="Tempel JSON pengaturan di sini untuk mengimpor..."
							value={importJson}
							onChange={(e) => setImportJson(e.target.value)}
						/>
						<div>
							<button
								type="button"
								className="mlbs-btn mlbs-btn-sm"
								disabled={importing || !importJson.trim()}
								onClick={runImportSettings}
							>
								{importing ? 'Mengimpor...' : 'Terapkan JSON Pengaturan'}
							</button>
						</div>
					</div>
				</div>
			</div>
		</>
	);
}
