import { registerPlugin } from '@wordpress/plugins';
import { PluginDocumentSettingPanel } from '@wordpress/editor';
import { useSelect } from '@wordpress/data';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

function MultiBasaSidebarPanel() {
	const postId = useSelect((select) => select('core/editor')?.getCurrentPostId?.() || 0, []);
	const [targets, setTargets] = useState([]);
	const [catalog, setCatalog] = useState({});
	const [statuses, setStatuses] = useState({});
	const [busyLocale, setBusyLocale] = useState('');
	const [message, setMessage] = useState('');

	useEffect(() => {
		if (!postId) return;
		const cfg = window.mlbsEditorConfig || {};
		const list = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
		setTargets(list);
		setCatalog(cfg.catalog || {});

		if (list.length > 0) {
			apiFetch({ path: `/multibasa/v1/translate/post/${postId}?locale=${encodeURIComponent(list[0])}` })
				.then((res) => setStatuses(res.statuses || {}))
				.catch(() => {});
		}
	}, [postId]);

	const translate = (locale) => {
		if (!postId || busyLocale) return;
		setBusyLocale(locale);
		setMessage('');
		apiFetch({
			path: '/multibasa/v1/translate/post',
			method: 'POST',
			data: { post_id: postId, target_locale: locale },
		})
			.then((res) => {
				if (res.ok) {
					setStatuses((prev) => ({ ...prev, [locale]: { status: 'translated' } }));
					setMessage('Terjemahan selesai disimpan.');
				} else {
					setMessage(res.message || 'Terjemahan gagal.');
				}
			})
			.catch((err) => setMessage(err.message || 'Gagal menghubungi API terjemahan.'))
			.finally(() => setBusyLocale(''));
	};

	if (!postId) return null;

	return (
		<PluginDocumentSettingPanel name="multibasa-translations" title="MultiBasa — Terjemahan" className="mlbs-editor-panel">
			{targets.length === 0 ? (
				<p style={{ margin: 0, fontSize: '12.5px', color: '#475569' }}>
					Belum ada bahasa target aktif. Atur di menu MultiBasa → Bahasa &amp; URL.
				</p>
			) : (
				<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
					{targets.map((loc) => {
						const st = statuses?.[loc]?.status || 'untranslated';
						const label = catalog?.[loc]?.native || loc;
						const statusText =
							st === 'manual'
								? 'Edit Manual'
								: st === 'translated'
									? 'Tersimpan (AI)'
									: st === 'outdated'
										? 'Perlu Update'
										: 'Belum';
						return (
							<div
								key={loc}
								style={{
									display: 'flex',
									alignItems: 'center',
									justifyContent: 'space-between',
									gap: '8px',
									padding: '8px 10px',
									background: '#f8fafc',
									border: '1px solid #e2e8f0',
									borderRadius: '6px',
								}}
							>
								<div>
									<div style={{ fontWeight: 600, fontSize: '12.5px', color: '#0f172a' }}>{label}</div>
									<div style={{ fontSize: '11px', color: '#475569' }}>{statusText}</div>
								</div>
								<button
									type="button"
									className="components-button is-secondary is-small"
									disabled={Boolean(busyLocale)}
									onClick={() => translate(loc)}
								>
									{busyLocale === loc ? 'Memproses...' : 'Terjemahkan'}
								</button>
							</div>
						);
					})}
					{message && <div style={{ fontSize: '12px', color: '#0f766e', marginTop: '4px' }}>{message}</div>}
				</div>
			)}
		</PluginDocumentSettingPanel>
	);
}

registerPlugin('multibasa-editor-sidebar', {
	render: MultiBasaSidebarPanel,
});
