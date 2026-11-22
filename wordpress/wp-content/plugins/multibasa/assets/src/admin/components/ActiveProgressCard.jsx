import { pickText } from '../i18n/ui';

export default function ActiveProgressCard({
	job = null,
	localProgress = null,
	waitSeconds = 0,
	remainingLocales = 0,
	uiLang = 'id',
	onControlJob,
	onDismissJob,
	onCancelLocal,
	onDismissLocal,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);

	if (!job && !localProgress) {
		return null;
	}

	const renderJobCard = () => {
		if (!job) return null;
		const total = Number(job.total_items || 0);
		const processed = Number(job.processed_items || 0);
		const pct = total > 0 ? Math.min(100, Math.round((processed / total) * 100)) : 0;
		const isDone = ['completed', 'cancelled', 'failed'].includes(job.status);

		return (
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">
							{t('Antrean Aktif', 'Active Queue')} <span className="mlbs-mono">#{job.id}</span> ({job.target_locale})
						</h2>
						<p className="mlbs-card-desc mlbs-num">
							{processed} / {total} {t('selesai', 'done')} ({pct}%)
							{Number(job.failed_items || 0) > 0 ? ` · ${job.failed_items} ${t('gagal', 'failed')}` : ''} · Status:{' '}
							<strong>
								{waitSeconds > 0
									? t(`menunggu kuota token (${waitSeconds} dtk)`, `waiting for token quota (${waitSeconds}s)`)
									: job.status}
							</strong>
							{remainingLocales > 0
								? t(` · Sisa antrean: ${remainingLocales} bahasa`, ` · Remaining: ${remainingLocales} languages`)
								: ''}
						</p>
					</div>
					<div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
						{waitSeconds > 0 && job.status === 'queued' && (
							<button type="button" className="mlbs-btn mlbs-btn-sm mlbs-btn-primary" onClick={() => onControlJob('resume')}>
								{t('Coba Sekarang', 'Retry Now')}
							</button>
						)}
						{job.status === 'paused' ? (
							<button type="button" className="mlbs-btn mlbs-btn-sm mlbs-btn-primary" onClick={() => onControlJob('resume')}>
								{t('Lanjutkan', 'Resume')}
							</button>
						) : (
							!isDone && (
								<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => onControlJob('pause')}>
									{t('Jeda', 'Pause')}
								</button>
							)
						)}
						{!['completed', 'cancelled'].includes(job.status) && (
							<button type="button" className="mlbs-btn mlbs-btn-sm mlbs-btn-danger" onClick={() => onControlJob('cancel')}>
								{t('Batalkan', 'Cancel')}
							</button>
						)}
						{isDone && onDismissJob && (
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={onDismissJob}>
								{t('Tutup', 'Dismiss')}
							</button>
						)}
					</div>
				</div>
				<div className="mlbs-progress">
					<div className="mlbs-progress-fill" style={{ width: `${pct}%` }} />
				</div>
				{waitSeconds > 0 && (
					<p style={{ color: '#92400E', fontSize: '12px', margin: '8px 0 0', fontWeight: 500 }}>
						{t(
							'Kuota token API sementara tercapai — antrean akan otomatis melanjutkan dalam',
							'API token quota temporarily reached — queue will auto-resume in'
						)}{' '}
						<span className="mlbs-mono">
							{waitSeconds} {t('detik', 'seconds')}
						</span>{' '}
						{t('(tetap berjalan otomatis di latar belakang walau tab ditutup).', '(continues automatically in background even if you close this tab).')}
					</p>
				)}
				{job.last_error && (
					<p style={{ color: waitSeconds > 0 ? 'var(--ui-ink-muted)' : 'var(--ui-danger)', fontSize: '12px', margin: '6px 0 0' }}>
						{job.last_error}
					</p>
				)}
			</div>
		);
	};

	const renderLocalCard = () => {
		if (!localProgress) return null;
		const total = Number(localProgress.total || 0);
		const processed = Number(localProgress.processed || 0);
		const pct = total > 0 ? Math.min(100, Math.round((processed / total) * 100)) : 0;
		const isDone = ['completed', 'failed', 'cancelled'].includes(localProgress.status);

		return (
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">
							{localProgress.title || t('Proses Terjemahan', 'Translation Progress')}{' '}
							{localProgress.locale ? `(${localProgress.locale})` : ''}
						</h2>
						<p className="mlbs-card-desc mlbs-num">
							{processed} / {total} {t('selesai', 'done')} ({pct}%)
							{Number(localProgress.failed || 0) > 0 ? ` · ${localProgress.failed} ${t('gagal', 'failed')}` : ''} · Status:{' '}
							<strong>{localProgress.status || 'running'}</strong>
						</p>
					</div>
					<div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
						{!isDone && localProgress.cancellable && onCancelLocal && (
							<button type="button" className="mlbs-btn mlbs-btn-sm mlbs-btn-danger" onClick={onCancelLocal}>
								{t('Hentikan', 'Stop')}
							</button>
						)}
						{isDone && onDismissLocal && (
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={onDismissLocal}>
								{t('Tutup', 'Dismiss')}
							</button>
						)}
					</div>
				</div>
				<div className="mlbs-progress">
					<div className="mlbs-progress-fill" style={{ width: `${pct}%` }} />
				</div>
				{localProgress.lastError && (
					<p style={{ color: 'var(--ui-danger)', fontSize: '12px', margin: '6px 0 0' }}>{localProgress.lastError}</p>
				)}
			</div>
		);
	};

	return (
		<>
			{renderJobCard()}
			{renderLocalCard()}
		</>
	);
}
