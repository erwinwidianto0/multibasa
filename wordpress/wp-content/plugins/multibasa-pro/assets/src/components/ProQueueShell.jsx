import { useEffect, useRef, useState } from '@wordpress/element';
import { api as proApi } from '../api/proClient';
import { pickText } from '../../../../multibasa/assets/src/admin/i18n/ui';
import ActiveProgressCard from './ActiveProgressCard';
import {
	controlActiveJob,
	dismissActiveJob,
	getMultiQueueState,
	setLocalProgress,
	stopFullSiteAll,
	trackJob,
	updateQueueStoreState,
	useQueueStore,
} from '../utils/queueStore';

export default function ProQueueShell({ settings, uiLang = 'id', onNotify }) {
	const queue = useQueueStore();
	const [pollTick, setPollTick] = useState(0);
	const uiLangRef = useRef(uiLang);
	const notifyRef = useRef(onNotify);
	const activeJobRef = useRef(queue.activeJob);
	const pollRef = useRef(null);
	const countdownRef = useRef(null);

	uiLangRef.current = uiLang;
	notifyRef.current = onNotify;
	activeJobRef.current = queue.activeJob;

	useEffect(() => {
		const refreshLiveJob = () => {
			proApi
				.listJobs()
				.then((res) => {
					const list = Array.isArray(res?.jobs) ? res.jobs : [];
					const live = list.find((j) => ['queued', 'running', 'paused'].includes(j.status));
					if (live) {
						updateQueueStoreState({ activeJob: live });
					} else if (activeJobRef.current?.status !== 'failed') {
						updateQueueStoreState({ activeJob: null, waitSeconds: 0, remainingLocales: 0 });
					}
				})
				.catch(() => {});
		};
		refreshLiveJob();

		const onJobStarted = (e) => {
			if (e?.detail?.job) {
				trackJob(e.detail.job, e.detail.multiMeta || null);
			}
		};
		const onJobsUpdated = () => refreshLiveJob();
		const syncTopbarBranding = (badgeOverride) => {
			const cfg = window.mlbsAdminConfig || {};
			const wl = settings?.white_label;
			const wlEnabled = Boolean(cfg.canWhiteLabel && wl && wl.enabled);
			const wlName = wlEnabled
				? String(wl.menu_label || '').trim()
				: wl === undefined && cfg.canWhiteLabel
					? String(cfg.whiteLabelName || '').trim()
					: '';
			const brandTitle = document.querySelector('.mlbs-brand h1');
			const brandLogo = document.querySelector('.mlbs-brand-logo');
			if (brandTitle && wlName) {
				brandTitle.textContent = wlName;
				if (brandLogo) brandLogo.style.display = 'none';
			} else if (brandTitle) {
				brandTitle.textContent = 'MultiBasa';
				if (brandLogo) brandLogo.style.display = '';
			}
			const badgeTextEl = document.querySelector('[data-mlbs-version-label]');
			const label = badgeOverride || cfg.editionBadge || 'Pro Add-on';
			const ver = cfg.proVersion || cfg.version || '1.0.0';
			if (badgeTextEl) {
				badgeTextEl.textContent = `${wlName || label} v${ver}`;
			}
		};
		syncTopbarBranding();
		const onEditionBadge = (e) => syncTopbarBranding(e?.detail?.label);
		window.addEventListener('mlbs:job-started', onJobStarted);
		window.addEventListener('mlbs:jobs-updated', onJobsUpdated);
		window.addEventListener('mlbs:edition-badge', onEditionBadge);
		return () => {
			window.removeEventListener('mlbs:job-started', onJobStarted);
			window.removeEventListener('mlbs:jobs-updated', onJobsUpdated);
			window.removeEventListener('mlbs:edition-badge', onEditionBadge);
		};
	}, [settings?.white_label?.enabled, settings?.white_label?.menu_label]);

	useEffect(() => {
		if (countdownRef.current) clearInterval(countdownRef.current);
		if (queue.waitSeconds <= 0) return undefined;
		countdownRef.current = setInterval(() => {
			const next = queue.waitSeconds > 1 ? queue.waitSeconds - 1 : 0;
			updateQueueStoreState({ waitSeconds: next });
		}, 1000);
		return () => clearInterval(countdownRef.current);
	}, [queue.waitSeconds]);

	const activeJob = queue.activeJob;
	useEffect(() => {
		if (pollRef.current) clearTimeout(pollRef.current);
		if (!activeJob || ['completed', 'failed', 'cancelled', 'paused'].includes(activeJob.status)) {
			if (queue.waitSeconds !== 0) updateQueueStoreState({ waitSeconds: 0 });
			return undefined;
		}
		if (queue.waitSeconds > 0) return undefined;

		let cancelled = false;
		pollRef.current = setTimeout(() => {
			proApi
				.tickJob(activeJob.id)
				.then((res) => {
					if (cancelled) return;
					if (res.job) {
						updateQueueStoreState({ activeJob: res.job });
						if (res.waiting && Number(res.wait_seconds || 0) > 0) {
							updateQueueStoreState({ waitSeconds: Number(res.wait_seconds) });
							return;
						}
						if (res.locked && ['queued', 'running'].includes(res.job.status)) {
							setPollTick((n) => n + 1);
							return;
						}
						if (['queued', 'running'].includes(res.job.status)) {
							setPollTick((n) => n + 1);
						}
						if (res.job.status === 'completed') {
							updateQueueStoreState({ waitSeconds: 0 });
							const multi = getMultiQueueState();
							if (multi.locales.length > 0) {
								const [nextLocale, ...restLocales] = multi.locales;
								multi.locales = restLocales;
								updateQueueStoreState({ remainingLocales: restLocales.length });
								proApi
									.startJob({
										job_type: multi.jobType,
										target_locale: nextLocale,
										ids: multi.ids,
									})
									.then((nextRes) => {
										if (nextRes.job) updateQueueStoreState({ activeJob: nextRes.job });
									})
									.catch((err) => notifyRef.current?.(err.message || `Gagal memulai antrean untuk ${nextLocale}.`, 'err'));
							} else {
								window.dispatchEvent(new CustomEvent('mlbs:jobs-updated'));
								window.dispatchEvent(new CustomEvent('mlbs:refresh'));
								notifyRef.current?.(
									pickText(
										uiLangRef.current,
										`Antrean #${res.job.id} (${res.job.target_locale}) selesai.`,
										`Queue #${res.job.id} (${res.job.target_locale}) completed.`
									)
								);
							}
						} else if (res.job.status === 'failed' || res.job.status === 'cancelled') {
							const multi = getMultiQueueState();
							multi.locales = [];
							updateQueueStoreState({ waitSeconds: 0, remainingLocales: 0 });
							window.dispatchEvent(new CustomEvent('mlbs:jobs-updated'));
							window.dispatchEvent(new CustomEvent('mlbs:refresh'));
							if (res.job.status === 'failed') {
								notifyRef.current?.(
									res.job.last_error ||
										pickText(
											uiLangRef.current,
											`Antrean #${res.job.id} (${res.job.target_locale}) gagal.`,
											`Queue #${res.job.id} (${res.job.target_locale}) failed.`
										),
									'err'
								);
							}
						}
					}
				})
				.catch(() => {
					if (!cancelled) updateQueueStoreState({ waitSeconds: 5 });
				});
		}, 1800);

		return () => {
			cancelled = true;
			clearTimeout(pollRef.current);
		};
	}, [
		activeJob?.id,
		activeJob?.status,
		activeJob?.processed_items,
		activeJob?.failed_items,
		activeJob?.retry_count,
		activeJob?.updated_at,
		queue.waitSeconds,
		pollTick,
	]);

	return (
		<ActiveProgressCard
			job={activeJob}
			localProgress={queue.localProgress}
			waitSeconds={queue.waitSeconds}
			remainingLocales={queue.remainingLocales}
			uiLang={uiLang}
			onControlJob={controlActiveJob}
			onDismissJob={dismissActiveJob}
			onCancelLocal={stopFullSiteAll}
			onDismissLocal={() => setLocalProgress(null)}
		/>
	);
}
