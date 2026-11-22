import { useEffect, useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';

export default function DashboardTab({ uiLang = 'id', jobCompletedTick = 0, onNavigate, onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const numLocale = uiLang === 'en' ? 'en-US' : 'id-ID';
	const [stats, setStats] = useState(null);
	const [loading, setLoading] = useState(true);

	const load = () => {
		setLoading(true);
		api.getStats()
			.then(setStats)
			.catch((e) => onNotify(e.message || t('Gagal memuat ringkasan.', 'Failed to load overview.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(load, [jobCompletedTick]);

	const dismissOnboarding = () => {
		api.saveSettings({ onboarding_dismissed: true }).then(() => {
			setStats((prev) => (prev ? { ...prev, onboarding: { ...prev.onboarding, dismissed: true } } : prev));
		});
	};

	if (loading || !stats) {
		return (
			<div className="mlbs-card">
				<p className="mlbs-card-desc">{t('Memuat ringkasan MultiBasa...', 'Loading MultiBasa overview...')}</p>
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
							<h2 className="mlbs-card-title">{t('Mulai dalam 3 Langkah', 'Get Started in 3 Steps')}</h2>
							<p className="mlbs-card-desc">
								{t(
									'Siapkan terjemahan otomatis BYOK tanpa biaya langganan per kata.',
									'Set up BYOK automatic translation with zero per-word subscription fees.'
								)}
							</p>
						</div>
						<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('wizard')}>
								{t('Buka Panduan Setup (5 Langkah)', 'Open Setup Wizard (5 Steps)')}
							</button>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={dismissOnboarding}>
								{t('Tutup Panduan', 'Dismiss Guide')}
							</button>
						</div>
					</div>
					<div className="mlbs-steps">
						<div className={`mlbs-step ${ob.step_languages ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">
								{t('Langkah 1', 'Step 1')} {ob.step_languages ? t('· Selesai', '· Done') : ''}
							</span>
							<strong>{t('Pilih Bahasa Target', 'Choose Target Languages')}</strong>
							<span className="mlbs-row-help">
								{t('Aktifkan bahasa tujuan (misal English, Arab, Jepang).', 'Enable destination languages (e.g. Indonesian, Arabic, Japanese).')}
							</span>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('languages')}>
								{t('Atur Bahasa', 'Configure Languages')}
							</button>
						</div>
						<div className={`mlbs-step ${ob.step_provider ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">
								{t('Langkah 2', 'Step 2')} {ob.step_provider ? t('· Selesai', '· Done') : ''}
							</span>
							<strong>{t('Hubungkan API Key BYOK', 'Connect BYOK API Key')}</strong>
							<span className="mlbs-row-help">
								{t('Masukkan key Gemini, DeepL, atau OpenAI lalu klik Tes Koneksi.', 'Enter your Gemini, DeepL, or OpenAI key and click Test Connection.')}
							</span>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onNavigate('providers')}>
								{t('Atur Provider AI', 'Configure AI Provider')}
							</button>
						</div>
						<div className={`mlbs-step ${ob.step_translation ? 'is-done' : ''}`}>
							<span className="mlbs-step-num">
								{t('Langkah 3', 'Step 3')} {ob.step_translation ? t('· Selesai', '· Done') : ''}
							</span>
							<strong>{t('Terjemahkan Halaman Pertama', 'Translate Your First Page')}</strong>
							<span className="mlbs-row-help">
								{t('Pilih artikel atau produk untuk diterjemahkan dan lihat hasilnya.', 'Select a post or product to translate and preview the result.')}
							</span>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" onClick={() => onNavigate('bulk')}>
								{t('Mulai Terjemahkan', 'Start Translating')}
							</button>
						</div>
					</div>
				</div>
			)}

			<div className="mlbs-kpi-grid">
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">{t('Entri Tersimpan di Cache', 'Cached Translation Entries')}</div>
					<div className="mlbs-kpi-val">{Number(stats.translations?.total_entries || 0).toLocaleString(numLocale)}</div>
					<div className="mlbs-kpi-sub">
						{t('Edit manual terkunci:', 'Locked manual edits:')}{' '}
						<span className="mlbs-num">{stats.translations?.manual_entries || 0}</span>
					</div>
				</div>
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">{t('Konten Diterjemahkan', 'Translated Content')}</div>
					<div className="mlbs-kpi-val">{Number(stats.translations?.translated_objects || 0).toLocaleString(numLocale)}</div>
					<div className="mlbs-kpi-sub">{t('Post, halaman, produk & SEO', 'Posts, pages, products & SEO')}</div>
				</div>
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">{t('Karakter Diproses (30 Hari)', 'Characters Processed (30 Days)')}</div>
					<div className="mlbs-kpi-val">{Number(stats.usage?.chars_in || 0).toLocaleString(numLocale)}</div>
					<div className="mlbs-kpi-sub">
						{t('Permintaan sukses:', 'Successful requests:')}{' '}
						<span className="mlbs-num">{stats.usage?.requests_ok || 0}</span>
					</div>
				</div>
				<div className="mlbs-kpi">
					<div className="mlbs-kpi-label">{t('Edisi & Integrasi', 'Edition & Integrations')}</div>
					<div className="mlbs-kpi-val">{stats.is_pro_active ? 'Pro' : 'Free'}</div>
					<div className="mlbs-kpi-sub">
						{stats.is_pro_active
							? t('Bahasa Unlimited', 'Unlimited Languages')
							: t('Maks. 1 bahasa target', 'Max 1 target language')}{' '}
						· WC: {stats.woocommerce ? t('Aktif', 'Active') : t('Tidak', 'Off')} · Elementor:{' '}
						{stats.elementor ? t('Aktif', 'Active') : t('Tidak', 'Off')}
					</div>
				</div>
			</div>

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Riwayat Antrean Terjemahan', 'Translation Queue History')}</h2>
						<p className="mlbs-card-desc">
							{t(
								'Pemrosesan massal latar belakang berjalan per batch aman tanpa timeout.',
								'Background bulk processing runs in safe timeout-free batches.'
							)}
						</p>
					</div>
					<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={load}>
						{t('Muat Ulang', 'Refresh')}
					</button>
				</div>
				{!stats.recent_jobs || stats.recent_jobs.length === 0 ? (
					<p className="mlbs-card-desc">
						{t(
							'Belum ada antrean terjemahan massal. Mulai dari tab Terjemahan Massal.',
							'No bulk translation jobs yet. Start one from the Bulk Translate tab.'
						)}
					</p>
				) : (
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th>ID</th>
									<th>{t('Tipe', 'Type')}</th>
									<th>{t('Bahasa', 'Locale')}</th>
									<th>{t('Progres', 'Progress')}</th>
									<th>Status</th>
									<th>{t('Waktu', 'Updated')}</th>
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
