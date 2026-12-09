import apiFetch from '@wordpress/api-fetch';
import { api as coreApi } from '../../../../multibasa/assets/src/admin/api/client';

const BASE = '/multibasa/v1';

export const api = {
	...coreApi,
	getAnalytics: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/analytics${qs ? `?${qs}` : ''}` });
	},
	getAnalyticsRealtime: () => apiFetch({ path: `${BASE}/analytics/realtime` }),
	exportAnalyticsCsv: (params = {}) => {
		const qs = new URLSearchParams(params).toString();
		return apiFetch({ path: `${BASE}/analytics/export-csv${qs ? `?${qs}` : ''}` });
	},
	clearAnalytics: () => apiFetch({ path: `${BASE}/analytics/clear`, method: 'POST' }),
	getWizardInventory: () => apiFetch({ path: `${BASE}/translate/site-inventory` }),
	listJobs: () => apiFetch({ path: `${BASE}/jobs` }),
	startJob: (data) => apiFetch({ path: `${BASE}/jobs/start`, method: 'POST', data }),
	getJob: (id) => apiFetch({ path: `${BASE}/jobs/${id}` }),
	tickJob: (id) => apiFetch({ path: `${BASE}/jobs/${id}/tick`, method: 'POST' }),
	controlJob: (id, action) => apiFetch({ path: `${BASE}/jobs/${id}/control`, method: 'POST', data: { action } }),
	retryJob: (id) => apiFetch({ path: `${BASE}/jobs/${id}/retry`, method: 'POST' }),
	clearJobHistory: () => apiFetch({ path: `${BASE}/jobs/clear-history`, method: 'POST' }),
};
