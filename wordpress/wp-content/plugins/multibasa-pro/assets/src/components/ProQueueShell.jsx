import { useEffect, useRef } from '@wordpress/element';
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

export default function ProQueueShell({ uiLang = 'id', onNotify }) {
	const queue = useQueueStore();
	const uiLangRef = useRef(uiLang);
	const notifyRef = useRef(onNotify);
	const pollRef = useRef(null);
	const countdownRef = useRef(null);

	uiLangRef.current = uiLang;
	notifyRef.current = onNotify;

	useEffect(() => {
		proApi
			.listJobs()
			.then((res) => {
				const list = Array.isArray(res?.jobs) ? res.jobs : [];
				const live = list.find((j) => ['queued', 'running', 'paused'].includes(j.status));
				if (live) updateQueueStoreState({ activeJob: live });
			})
			.catch(() => {});

		const onJobStarted = (e) => {
			if (e?.detail?.job) {
				trackJob(e.detail.job, e.detail.multiMeta || null);
			}
		};
		window.addEventListener('mlbs:job-started', onJobStarted);
		return () => window.removeEventListener('mlbs:job-started', onJobStarted);
	}, []);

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
								notifyRef.current?.(
									pickText(
										uiLangRef.current,
										`Antrean #${res.job.id} (${res.job.target_locale}) selesai.`,
										`Queue #${res.job.id} (${res.job.target_locale}) completed.`
									)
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
	}, [activeJob?.id, activeJob?.status, activeJob?.processed_items, activeJob?.retry_count, queue.waitSeconds]);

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
