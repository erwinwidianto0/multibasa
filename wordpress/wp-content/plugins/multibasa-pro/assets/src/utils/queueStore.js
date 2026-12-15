import { useEffect, useState } from '@wordpress/element';
import { api as proApi } from '../api/proClient';
import { pickText } from '../../../../multibasa/assets/src/admin/i18n/ui';
import { runFullSiteTranslation } from './fullSiteTranslator';

const store = {
	activeJob: null,
	waitSeconds: 0,
	remainingLocales: 0,
	localProgress: null,
	fullSiteRunning: false,
};

const fullSiteCancelRef = { current: false };
let multiQueue = { locales: [], jobType: 'posts', ids: [] };
const listeners = new Set();

function emit() {
	listeners.forEach((fn) => {
		try {
			fn({ ...store });
		} catch (_e) {}
	});
}

function setState(patch) {
	Object.assign(store, patch);
	emit();
}

export function useQueueStore() {
	const [snapshot, setSnapshot] = useState(() => ({ ...store }));
	useEffect(() => {
		setSnapshot({ ...store });
		listeners.add(setSnapshot);
		return () => listeners.delete(setSnapshot);
	}, []);
	return snapshot;
}

export function trackJob(job, multiMeta = null) {
	if (!job) return;
	if (multiMeta && Array.isArray(multiMeta.locales)) {
		multiQueue = {
			locales: [...multiMeta.locales],
			jobType: multiMeta.jobType || 'posts',
			ids: [...(multiMeta.ids || [])],
		};
		setState({
			activeJob: job,
			waitSeconds: 0,
			remainingLocales: multiMeta.locales.length,
		});
	} else {
		multiQueue = { locales: [], jobType: 'posts', ids: [] };
		setState({
			activeJob: job,
			waitSeconds: 0,
			remainingLocales: 0,
		});
	}
}

export function setLocalProgress(localProgress) {
	setState({ localProgress });
}

export function dismissActiveJob() {
	setState({ activeJob: null, waitSeconds: 0, remainingLocales: 0 });
}

export function controlActiveJob(action) {
	if (!store.activeJob || !proApi?.controlJob) return;
	if (action === 'cancel') {
		multiQueue = { locales: [], jobType: 'posts', ids: [] };
		setState({ remainingLocales: 0, waitSeconds: 0 });
	}
	if (action === 'resume') {
		setState({ waitSeconds: 0 });
	}
	proApi.controlJob(store.activeJob.id, action).then((res) => {
		if (res.job) {
			setState({ activeJob: res.job });
		}
	});
}

export async function startFullSiteAll({ settings, catalog, uiLang = 'id', onNotify, options = null }) {
	if (store.fullSiteRunning || !runFullSiteTranslation) return;
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const configuredLocales = settings?.target_locales || [];
	const locales = options && Array.isArray(options.locales) && options.locales.length > 0 ? options.locales : configuredLocales;
	const scopes = options && options.scopes ? options.scopes : null;
	const onlyUntranslated = options && typeof options.onlyUntranslated === 'boolean' ? options.onlyUntranslated : true;
	const includeDrafts = Boolean(options && options.includeDrafts);
	const overwriteManual = Boolean(options && options.overwriteManual);
	if (locales.length === 0) {
		onNotify?.(t('Pilih minimal 1 bahasa target terlebih dahulu di tab Bahasa & URL.', 'Configure at least 1 target language first.'), 'err');
		return;
	}
	setState({ fullSiteRunning: true });
	fullSiteCancelRef.current = false;
	try {
		await runFullSiteTranslation({
			locales,
			catalog,
			uiLang,
			scopes,
			onlyUntranslated,
			includeDrafts,
			overwriteManual,
			cancelRef: fullSiteCancelRef,
			onProgress: (prog) => setState({ localProgress: prog }),
			onNotify,
		});
		window.dispatchEvent(new CustomEvent('mlbs:jobs-updated'));
		window.dispatchEvent(new CustomEvent('mlbs:refresh'));
	} catch (err) {
		onNotify?.(err?.message || t('Gagal menjalankan Auto Translate ALL.', 'Failed to run Auto Translate ALL.'), 'err');
	} finally {
		setState({ fullSiteRunning: false });
	}
}

export function stopFullSiteAll() {
	fullSiteCancelRef.current = true;
}

export function getQueueState() {
	return { ...store };
}

export function getMultiQueueState() {
	return multiQueue;
}

export function updateQueueStoreState(patch) {
	setState(patch);
}
