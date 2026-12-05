import { useMemo, useState } from '@wordpress/element';
import { History, RotateCcw, Trash2 } from 'lucide-react';
import { api as proApi } from './api/proClient';
import { pickText } from '../../../multibasa/assets/src/admin/i18n/ui';
import { Badge } from '../../../multibasa/assets/src/admin/components/arc/badge/badge';
import { Button } from '../../../multibasa/assets/src/admin/components/arc/button/button';
import { EmptyState } from '../../../multibasa/assets/src/admin/components/arc/empty-state/empty-state';
import { SortableDataTable } from '../../../multibasa/assets/src/admin/components/arc/sortable-data-table/sortable-data-table';
import styles from '../../../multibasa/assets/src/admin/tabs/DashboardTab.module.css';
import { trackJob } from './utils/queueStore';

const JOB_TYPE_LABELS = {
	id: {
		posts: 'Konten dan halaman',
		woocommerce: 'Produk WooCommerce',
		terms: 'Kategori dan tag',
		menus: 'Menu navigasi',
		media: 'Media',
		site: 'Identitas situs',
		slugs: 'Slug URL',
		seo: 'SEO dan meta',
		comments: 'Komentar',
		users: 'Profil penulis',
		archives: 'Arsip',
		gettext: 'Tema dan plugin',
	},
	en: {
		posts: 'Posts and pages',
		woocommerce: 'WooCommerce products',
		terms: 'Categories and tags',
		menus: 'Navigation menus',
		media: 'Media',
		site: 'Site identity',
		slugs: 'URL slugs',
		seo: 'SEO and meta',
		comments: 'Comments',
		users: 'Author profiles',
		archives: 'Archives',
		gettext: 'Theme and plugins',
	},
};

export function ProHealthRows({ health = {}, uiLang = 'id' }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	return (
		<div className={styles.statusRow}>
			<dt className={styles.statusTerm}>
				<span className={styles.statusLabel}>{t('Mesin antrean', 'Queue engine')}</span>
				<span className={styles.statusDetail}>{health.cron_engine || 'WP-Cron'}</span>
			</dt>
			<dd className={styles.statusDesc}>
				<Badge tone={health.wp_cron_disabled ? 'warning' : 'success'} size="sm" dot>
					{health.wp_cron_disabled ? 'DISABLE_WP_CRON' : t('Normal', 'Ready')}
				</Badge>
			</dd>
		</div>
	);
}

function ClearQueueHistoryButton({ uiLang = 'id', onReload, onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [clearing, setClearing] = useState(false);

	const handleClear = () => {
		setClearing(true);
		proApi
			.clearJobHistory()
			.then((res) => {
				onNotify?.(
					t(`${res.deleted || 0} riwayat antrean dibersihkan.`, `Cleared ${res.deleted || 0} finished queue entries.`)
				);
				onReload?.();
			})
			.catch((e) => onNotify?.(e.message || t('Gagal membersihkan riwayat.', 'Failed to clear history.'), 'err'))
			.finally(() => setClearing(false));
	};

	return (
		<Button variant="ghost" size="sm" loading={clearing} onClick={handleClear}>
			<Trash2 size={14} strokeWidth={1.75} aria-hidden="true" />
			{t('Bersihkan riwayat', 'Clear history')}
		</Button>
	);
}

function QueueHistoryPanel({ recentJobs, uiLang = 'id', onNavigate, onNotify, onReload }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [retryingId, setRetryingId] = useState(0);

	const renderJobType = (type) => {
		const map = JOB_TYPE_LABELS[uiLang] || JOB_TYPE_LABELS.id;
		return map[type] || type;
	};

	const renderJobBadge = (job) => {
		const failed = Number(job.failed_items || 0);
		if (job.status === 'completed' && failed > 0) {
			return (
				<Badge tone="warning" size="sm" dot>
					{t(`Parsial (${failed} gagal)`, `Partial (${failed} failed)`)}
				</Badge>
			);
		}
		if (job.status === 'completed') {
			return (
				<Badge tone="success" size="sm" dot>
					{t('Selesai', 'Done')}
				</Badge>
			);
		}
		if (job.status === 'failed') {
			return (
				<Badge tone="danger" size="sm" dot>
					{t('Gagal', 'Failed')}
				</Badge>
			);
		}
		if (job.status === 'cancelled') {
			return (
				<Badge tone="neutral" size="sm" dot>
					{t('Dibatalkan', 'Cancelled')}
				</Badge>
			);
		}
		if (job.status === 'paused') {
			return (
				<Badge tone="warning" size="sm" dot>
					{t('Dijeda', 'Paused')}
				</Badge>
			);
		}
		return (
			<Badge tone="info" size="sm" dot>
				{job.status === 'running' ? t('Berjalan', 'Running') : t('Menunggu', 'Queued')}
			</Badge>
		);
	};

	const handleRetryJob = (jobId) => {
		setRetryingId(jobId);
		proApi
			.retryJob(jobId)
			.then((res) => {
				if (res.job) {
					trackJob(res.job);
					onNotify?.(
						t(`Antrean #${res.job.id} dimulai untuk mencoba ulang #${jobId}.`, `Queue #${res.job.id} started to retry #${jobId}.`)
					);
					onReload?.();
				}
			})
			.catch((e) => onNotify?.(e.message || t('Gagal mengulang antrean.', 'Failed to retry job.'), 'err'))
			.finally(() => setRetryingId(0));
	};

	const jobColumns = useMemo(
		() => [
			{
				key: 'id',
				label: 'ID',
				sortable: true,
				width: 78,
				render: (val) => <span className={styles.monoSub}>#{val}</span>,
			},
			{
				key: 'job_type',
				label: t('Cakupan', 'Scope'),
				sortable: true,
				render: (_val, row) => (
					<div className={styles.scopeCell}>
						<span className={styles.scopeTitle}>{renderJobType(row.job_type)}</span>
						{row.last_error && (
							<span className={styles.errorNote} title={row.last_error}>
								{row.last_error}
							</span>
						)}
					</div>
				),
			},
			{
				key: 'target_locale',
				label: t('Bahasa', 'Language'),
				sortable: true,
				render: (_val, row) => (
					<div className={styles.langText}>
						<span className={styles.langName}>{row.target_native || row.target_locale}</span>
						<span className={styles.monoSub}>{row.target_locale}</span>
					</div>
				),
			},
			{
				key: 'processed_items',
				label: t('Progres', 'Progress'),
				numeric: true,
				sortable: true,
				width: 100,
				render: (_val, row) => (
					<span className={styles.numPrimary}>
						{row.processed_items}/{row.total_items}
					</span>
				),
			},
			{
				key: 'status',
				label: t('Status', 'Status'),
				sortable: true,
				width: 150,
				render: (_val, row) => renderJobBadge(row),
			},
			{
				key: 'updated_at',
				label: t('Waktu', 'Updated'),
				sortable: true,
				width: 156,
				render: (val) => <span className={styles.monoSub}>{val}</span>,
			},
			{
				key: 'can_retry',
				label: t('Aksi', 'Action'),
				numeric: true,
				width: 118,
				render: (_val, row) =>
					row.can_retry ? (
						<Button variant="ghost" size="sm" loading={retryingId === row.id} onClick={() => handleRetryJob(row.id)}>
							<RotateCcw size={14} strokeWidth={1.75} aria-hidden="true" />
							{t('Coba ulang', 'Retry')}
						</Button>
					) : (
						<span className={styles.mutedDash}>-</span>
					),
			},
		],
		[retryingId, uiLang]
	);

	if (recentJobs.length === 0) {
		return (
			<div className={styles.emptyWrap}>
				<EmptyState
					icon={<History size={24} strokeWidth={1.75} />}
					title={t('Belum ada riwayat antrean', 'No queue jobs yet')}
					description={t(
						'Antrean terjemahan massal yang Anda jalankan akan tercatat di sini beserta status dan progresnya.',
						'Bulk translation jobs you run appear here with live progress and status.'
					)}
					action={
						<Button variant="secondary" size="sm" onClick={() => onNavigate('bulk')}>
							{t('Buka terjemahan massal', 'Open bulk translate')}
						</Button>
					}
				/>
			</div>
		);
	}

	return (
		<div className={styles.tableBody}>
			<SortableDataTable
				rows={recentJobs}
				columns={jobColumns}
				rowKey="id"
				caption={t('Riwayat antrean terjemahan terbaru', 'Recent translation queue history')}
				defaultSort={{ key: 'id', direction: 'desc' }}
			/>
		</div>
	);
}

export function buildProDashboardActivityTab({ stats, uiLang = 'id', canManage = true, onNavigate, onNotify, onReload }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const recentJobs = Array.isArray(stats?.recent_jobs) ? stats.recent_jobs : [];
	const hasFinishedJobs = recentJobs.some((j) => ['completed', 'failed', 'cancelled'].includes(j.status));

	return {
		id: 'jobs',
		label: t('Riwayat antrean', 'Queue history'),
		accessory: <span className={styles.segmentCount}>{recentJobs.length}</span>,
		headerActions:
			canManage && hasFinishedJobs ? (
				<ClearQueueHistoryButton uiLang={uiLang} onReload={onReload} onNotify={onNotify} />
			) : null,
		render: () => (
			<QueueHistoryPanel
				recentJobs={recentJobs}
				uiLang={uiLang}
				onNavigate={onNavigate}
				onNotify={onNotify}
				onReload={onReload}
			/>
		),
	};
}
