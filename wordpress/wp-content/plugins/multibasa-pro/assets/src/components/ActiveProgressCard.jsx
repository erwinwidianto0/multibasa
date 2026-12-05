import { Pause, Play, Square, X } from 'lucide-react';
import { pickText } from '../../../../multibasa/assets/src/admin/i18n/ui';
import { Alert } from '../../../../multibasa/assets/src/admin/components/arc/alert/alert';
import { Badge } from '../../../../multibasa/assets/src/admin/components/arc/badge/badge';
import { Button } from '../../../../multibasa/assets/src/admin/components/arc/button/button';
import { Progress } from '../../../../multibasa/assets/src/admin/components/arc/progress/progress';
import ui from '../../../../multibasa/assets/src/admin/styles/ArcPage.module.css';

function statusTone(status, failed) {
	if (status === 'failed') return 'danger';
	if (status === 'completed' && Number(failed || 0) > 0) return 'warning';
	if (status === 'completed') return 'success';
	if (status === 'paused') return 'warning';
	if (status === 'cancelled') return 'neutral';
	return 'info';
}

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
		const failed = Number(job.failed_items || 0);
		const pct = total > 0 ? Math.min(100, Math.round((processed / total) * 100)) : 0;
		const isDone = ['completed', 'cancelled', 'failed'].includes(job.status);

		const statusText =
			waitSeconds > 0
				? t(`Menunggu kuota (${waitSeconds} dtk)`, `Waiting quota (${waitSeconds}s)`)
				: job.status === 'completed' && failed > 0
					? t(`Parsial (${failed} gagal)`, `Partial (${failed} failed)`)
					: job.status === 'completed'
						? t('Selesai', 'Done')
						: job.status === 'paused'
							? t('Dijeda', 'Paused')
							: job.status === 'failed'
								? t('Gagal', 'Failed')
								: job.status === 'cancelled'
									? t('Dibatalkan', 'Cancelled')
									: job.status === 'running'
										? t('Berjalan', 'Running')
										: t('Menunggu', 'Queued');

		return (
			<section className={ui.surfaceCard} aria-label={t('Progres antrean aktif', 'Active queue progress')}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 className={ui.surfaceTitle}>
							{t('Antrean aktif', 'Active queue')}{' '}
							<span className={ui.mono}>#{job.id}</span> ({job.target_locale})
						</h3>
						<p className={ui.surfaceMeta}>
							{processed} / {total} {t('selesai', 'done')}
							{failed > 0 ? `, ${failed} ${t('gagal', 'failed')}` : ''}
							{remainingLocales > 0
								? t(`, sisa ${remainingLocales} bahasa`, `, ${remainingLocales} languages remaining`)
								: ''}
						</p>
					</div>
					<div className={ui.headerActions}>
						<Badge tone={waitSeconds > 0 ? 'warning' : statusTone(job.status, failed)} size="sm" dot>
							{statusText}
						</Badge>
						{waitSeconds > 0 && job.status === 'queued' && (
							<Button size="sm" onClick={() => onControlJob('resume')}>
								<Play size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Coba sekarang', 'Retry now')}
							</Button>
						)}
						{job.status === 'paused' ? (
							<Button size="sm" onClick={() => onControlJob('resume')}>
								<Play size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Lanjutkan', 'Resume')}
							</Button>
						) : (
							!isDone && (
								<Button variant="secondary" size="sm" onClick={() => onControlJob('pause')}>
									<Pause size={14} strokeWidth={1.75} aria-hidden="true" />
									{t('Jeda', 'Pause')}
								</Button>
							)
						)}
						{!['completed', 'cancelled'].includes(job.status) && (
							<Button variant="danger" size="sm" onClick={() => onControlJob('cancel')}>
								<Square size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Batalkan', 'Cancel')}
							</Button>
						)}
						{isDone && onDismissJob && (
							<Button variant="ghost" size="sm" onClick={onDismissJob}>
								<X size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Tutup', 'Dismiss')}
							</Button>
						)}
					</div>
				</div>
				<div className={ui.surfaceBody}>
					<Progress value={pct} label={t('Progres antrean', 'Queue progress')} showValue />
					{waitSeconds > 0 && (
						<Alert
							tone="warning"
							title={t(
								`Kuota token API tercapai, melanjutkan otomatis dalam ${waitSeconds} detik`,
								`API token quota reached, resuming automatically in ${waitSeconds} seconds`
							)}
						>
							{t(
								'Antrean tetap berjalan otomatis di latar belakang walau tab ini ditutup.',
								'The queue continues running in the background even if you close this tab.'
							)}
						</Alert>
					)}
					{job.last_error && waitSeconds === 0 && (
						<Alert tone="danger" title={t('Pesan error terakhir', 'Last error')}>
							{job.last_error}
						</Alert>
					)}
				</div>
			</section>
		);
	};

	const renderLocalCard = () => {
		if (!localProgress) return null;
		const total = Number(localProgress.total || 0);
		const processed = Number(localProgress.processed || 0);
		const failed = Number(localProgress.failed || 0);
		const pct = total > 0 ? Math.min(100, Math.round((processed / total) * 100)) : 0;
		const isDone = ['completed', 'failed', 'cancelled'].includes(localProgress.status);

		return (
			<section className={ui.surfaceCard} aria-label={t('Progres terjemahan', 'Translation progress')}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 className={ui.surfaceTitle}>
							{localProgress.title || t('Proses terjemahan', 'Translation progress')}
							{localProgress.locale ? ` (${localProgress.locale})` : ''}
						</h3>
						<p className={ui.surfaceMeta}>
							{processed} / {total} {t('selesai', 'done')}
							{failed > 0 ? `, ${failed} ${t('gagal', 'failed')}` : ''}
						</p>
					</div>
					<div className={ui.headerActions}>
						<Badge tone={statusTone(localProgress.status, failed)} size="sm" dot>
							{localProgress.status || 'running'}
						</Badge>
						{!isDone && localProgress.cancellable && onCancelLocal && (
							<Button variant="danger" size="sm" onClick={onCancelLocal}>
								<Square size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Hentikan', 'Stop')}
							</Button>
						)}
						{isDone && onDismissLocal && (
							<Button variant="ghost" size="sm" onClick={onDismissLocal}>
								<X size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Tutup', 'Dismiss')}
							</Button>
						)}
					</div>
				</div>
				<div className={ui.surfaceBody}>
					<Progress value={pct} label={t('Progres batch', 'Batch progress')} showValue />
					{localProgress.lastError && (
						<Alert tone="danger" title={t('Pesan error', 'Error message')}>
							{localProgress.lastError}
						</Alert>
					)}
				</div>
			</section>
		);
	};

	return (
		<>
			{renderJobCard()}
			{renderLocalCard()}
		</>
	);
}
