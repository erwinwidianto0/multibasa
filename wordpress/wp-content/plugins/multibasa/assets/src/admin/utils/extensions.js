import { useEffect, useState } from '@wordpress/element';

const listeners = new Set();

function notifyListeners() {
	listeners.forEach((fn) => {
		try {
			fn();
		} catch (_e) {
			// Ignore subscriber failures so one companion does not break others.
		}
	});
}

export function registerAdminExtension(ext) {
	if (!ext || typeof ext !== 'object') return;
	if (!Array.isArray(window.mlbsAdminExtensions)) {
		window.mlbsAdminExtensions = [];
	}
	if (ext.id) {
		const idx = window.mlbsAdminExtensions.findIndex((item) => item && item.id === ext.id);
		if (idx >= 0) {
			window.mlbsAdminExtensions[idx] = ext;
		} else {
			window.mlbsAdminExtensions.push(ext);
		}
	} else {
		window.mlbsAdminExtensions.push(ext);
	}
	notifyListeners();
}

export function getAdminExtensions() {
	return Array.isArray(window.mlbsAdminExtensions)
		? window.mlbsAdminExtensions.filter((item) => item && typeof item === 'object')
		: [];
}

export function subscribeAdminExtensions(listener) {
	listeners.add(listener);
	return () => listeners.delete(listener);
}

export function useAdminExtensions() {
	const [extensions, setExtensions] = useState(() => getAdminExtensions());
	useEffect(() => {
		setExtensions(getAdminExtensions());
		return subscribeAdminExtensions(() => setExtensions(getAdminExtensions()));
	}, []);
	return extensions;
}

export function resolveExtensionLabel(label, uiLang = 'id') {
	if (!label) return '';
	if (typeof label === 'string') return label;
	return (uiLang === 'en' ? label.en || label.id : label.id || label.en) || '';
}

export function getRegisteredTabs(extensions, { canManage = true, uiLang = 'id' } = {}) {
	const tabs = [];
	(extensions || []).forEach((ext) => {
		if (!Array.isArray(ext.tabs)) return;
		ext.tabs.forEach((tab) => {
			if (!tab || !tab.id || typeof tab.render !== 'function') return;
			const allowed = canManage ? tab.canManage !== false : Boolean(tab.translatorAllowed);
			if (!allowed) return;
			tabs.push({
				...tab,
				resolvedLabel: resolveExtensionLabel(tab.label, uiLang) || tab.id,
			});
		});
	});
	return tabs;
}

export function getExtensionNavLabels(extensions, uiLang = 'id') {
	const labels = {};
	(extensions || []).forEach((ext) => {
		if (!Array.isArray(ext.tabs)) return;
		ext.tabs.forEach((tab) => {
			if (!tab || !tab.id) return;
			const resolved = resolveExtensionLabel(tab.label, uiLang);
			if (resolved) labels[tab.id] = resolved;
		});
	});
	return labels;
}

export function getExtensionDefaults(extensions, slotName, settings) {
	const merged = {};
	(extensions || []).forEach((ext) => {
		const fn = ext.slotHandlers?.[slotName]?.getDefaults;
		if (typeof fn === 'function') {
			const val = fn(settings);
			if (val && typeof val === 'object') {
				Object.assign(merged, val);
			}
		}
	});
	return merged;
}

export function getExtensionSavePayload(extensions, slotName, form) {
	const merged = {};
	(extensions || []).forEach((ext) => {
		const fn = ext.slotHandlers?.[slotName]?.getSavePayload;
		if (typeof fn === 'function') {
			const val = fn(form);
			if (val && typeof val === 'object') {
				Object.assign(merged, val);
			}
		}
	});
	return merged;
}

export function getExtensionExportExcludeKeys(extensions) {
	const keys = [];
	(extensions || []).forEach((ext) => {
		if (Array.isArray(ext.exportExcludeKeys)) {
			ext.exportExcludeKeys.forEach((k) => {
				if (typeof k === 'string' && k) keys.push(k);
			});
		}
	});
	return keys;
}

export function renderExtensionSlots(extensions, slotName, props) {
	const nodes = [];
	(extensions || []).forEach((ext, idx) => {
		const renderer = ext.slots?.[slotName];
		if (typeof renderer === 'function') {
			const el = renderer(props);
			if (el) {
				nodes.push(
					<span key={`${ext.id || idx}-${slotName}`} style={{ display: 'contents' }}>
						{el}
					</span>
				);
			}
		}
	});
	return nodes;
}

export function collectExtensionItems(extensions, slotName, props) {
	const items = [];
	(extensions || []).forEach((ext) => {
		const collector = ext.slots?.[slotName];
		if (typeof collector === 'function') {
			const res = collector(props);
			if (Array.isArray(res)) {
				res.forEach((item) => {
					if (item) items.push(item);
				});
			}
		}
	});
	return items;
}

if (typeof window !== 'undefined' && typeof window.mlbsRegisterAdminExtension !== 'function') {
	window.mlbsRegisterAdminExtension = registerAdminExtension;
}
