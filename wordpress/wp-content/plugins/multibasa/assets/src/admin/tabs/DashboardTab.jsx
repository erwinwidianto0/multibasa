import { useEffect, useState } from '@wordpress/element';
import { api } from '../api/client';

export default function DashboardTab({ onNavigate, onNotify }) {
	const [stats, setStats] = useState(null);
	const [loading, setLoading] = useState(true);

	const load = () => {
		setLoading(true);
		api.getStats()
			.then(setStats)
			.catch((e) => onNotify(e.message || 'Gagal memuat ringkasan.', 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(load, []);

	const dismissOnboarding = () => {
		api.saveSettings({ onboarding_dismissed: true }).then(() => {
			setStats((prev) => (prev ? { ...prev, onboarding: { ...prev.onboarding, dismissed: true } } : prev));
		});
	};

	if (loading || !stats) {
		return (
			<div className="mlbs-card">
				<p className="mlbs-card-desc">Memuat ringkasan MultiBasa...</p>
			</div>
		);
	}

	const ob = stats.onboarding || {};
	const showOnboarding = !ob.dismissed && !(ob.step_languages && ob.step_provider && ob.step_translation);

	return (
		<>
			{showOnboarding && (
				<div className="mlbs-card">
					<div className="mlbs-card-head">
						<div>
							<h2 className="mlbs-card-title">Mulai dalam 3 Langkah</h2>
							<p className="mlbs-card-desc">Siapkan terjemahan otomatis BYOK tanpa biaya langganan per kata.</p>
						</div>
						<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('wizard')}>
								Buka Panduan Setup (5 Langkah)
							</button>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={dismissOnboarding}>
								Tutup Panduan
							</button>
						</div>
					</div>
					<div className="mlbs-steps">
						<div className={`mlbs-step ${ob.step_languages ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">Langkah 1 {ob.step_languages ? '· Selesai' : ''}</span>
							<strong>Pilih Bahasa Target</strong>
							<span className="mlbs-row-help">Aktifkan bahasa tujuan (misal English, Arab, Jepang).</span>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('languages')}>
								Atur Bahasa
							</button>
						</div>
						<div className={`mlbs-step ${ob.step_provider ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">Langkah 2 {ob.step_provider ? '· Selesai' : ''}</span>
							<strong>Hubungkan API Key BYOK</strong>
							<span className="mlbs-row-help">Masukkan key Gemini, DeepL, atau OpenAI lalu klik Tes Koneksi.</span>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('providers')}>
								Atur Provider AI
							</button>
						</div>
						<div className={`mlbs-step ${ob.step_translation ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">Langkah 3 {ob.step_translation ? '· Selesai' : ''}</span>
							<strong>Terjemahkan Halaman Pertama</strong>
							<span className="mlbs-row-help">Pilih artikel atau produk untuk diterjemahkan dan lihat hasilnya.</span>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('bulk')}>
								Mulai Terjemahkan
							</button>
						</div>
					</div>
				</div>
			)}

			<div className="mlbs-kpi-grid">
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">Entri Tersimpan di Cache</div>
					<div className="mlbs-kpi-val">{Number(stats.translations?.total_entries || 0).toLocaleString('id-ID')}</div>
					<div className="mlbs-kpi-sub">
						Edit manual terkunci: <span className="mlbs-num">{stats.translations?.manual_entries || 0}</span>
					</div>
				</div>
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">Konten Diterjemahkan</div>
					<div className="mlbs-kpi-val">{Number(stats.translations?.translated_objects || 0).toLocaleString('id-ID')}</div>
					<div className="mlbs-kpi-sub">Post, halaman, produk &amp; SEO</div>
				</div>
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">Karakter Diproses (30 Hari)</div>
					<div className="mlbs-kpi-val">{Number(stats.usage?.chars_in || 0).toLocaleString('id-ID')}</div>
					<div className="mlbs-kpi-sub">
						Permintaan sukses: <span className="mlbs-num">{stats.usage?.requests_ok || 0}</span>
					</div>
				</div>
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">Edisi &amp; Integrasi</div>
					<div className="mlbs-kpi-val">{stats.is_pro_active ? 'Pro' : 'Free'}</div>
					<div className="mlbs-kpi-sub">
						{stats.is_pro_active ? 'Bahasa Unlimited' : 'Maks. 1 bahasa target'} · WC: {stats.woocommerce ? 'Aktif' : 'Tidak'} · Elementor: {stats.elementor ? 'Aktif' : 'Tidak'}
					</div>
				</div>
			</div>

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">Riwayat Antrean Terjemahan</h2>
						<p className="mlbs-card-desc">Pemrosesan massal latar belakang berjalan per batch aman tanpa timeout.</p>
					</div>
					<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={load}>
						Muat Ulang
					</button>
				</div>
				{!stats.recent_jobs || stats.recent_jobs.length === 0 ? (
					<p className="mlbs-card-desc">Belum ada antrean terjemahan massal. Mulai dari tab Terjemahan Massal.</p>
				) : (
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th>ID</th>
									<th>Tipe</th>
									<th>Bahasa</th>
									<th>Progres</th>
									<th>Status</th>
									<th>Waktu</th>
								</tr>
							</thead>
							<tbody>
								{stats.recent_jobs.map((job) => (
									<tr key={job.id}>
										<td className="mlbs-mono">#{job.id}</td>
										<td>{job.job_type}</td>
										<td className="mlbs-mono">{job.target_locale}</td>
										<td className="mlbs-num">
											{job.processed_items} / {job.total_items}
										</td>
										<td>
											<span
												className={`mlbs-badge ${
													job.status === 'completed' ? 'is-ok' : job.status === 'failed' ? 'is-err' : 'is-warn'
												}`}
											>
												{job.status}
											</span>
										</td>
										<td className="mlbs-mono">{job.updated_at}</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
				)}
			</div>
		</>
	);
}
