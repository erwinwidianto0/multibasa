import { registerPlugin } from '@wordpress/plugins';
import { PluginDocumentSettingPanel } from '@wordpress/editor';
import { InspectorControls } from '@wordpress/block-editor';
import { CheckboxControl, PanelBody, SelectControl } from '@wordpress/components';
import { createHigherOrderComponent } from '@wordpress/compose';
import { addFilter } from '@wordpress/hooks';
import { dispatch, select, useSelect } from '@wordpress/data';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

function MultiBasaSidebarPanel() {
	const postId = useSelect((select) => select('core/editor')?.getCurrentPostId?.() || 0, []);
	const [targets, setTargets] = useState([]);
	const [catalog, setCatalog] = useState({});
	const [statuses, setStatuses] = useState({});
	const [excluded, setExcluded] = useState(false);
	const [liveEditorUrl, setLiveEditorUrl] = useState('');
	const [savingExclude, setSavingExclude] = useState(false);
	const [busyLocale, setBusyLocale] = useState('');
	const [message, setMessage] = useState('');

	useEffect(() => {
		if (!postId) return;
		const cfg = window.mlbsEditorConfig || {};
		const list = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
		setTargets(list);
		setCatalog(cfg.catalog || {});

		const q = list.length > 0 ? `?locale=${encodeURIComponent(list[0])}` : '';
		apiFetch({ path: `/multibasa/v1/translate/post/${postId}${q}` })
			.then((res) => {
				setStatuses(res.statuses || {});
				setExcluded(Boolean(res.excluded));
				setLiveEditorUrl(String(res.live_editor_url || ''));
			})
			.catch(() => {});
	}, [postId]);

	const toggleExclude = (nextVal) => {
		if (!postId || savingExclude) return;
		setSavingExclude(true);
		setExcluded(nextVal);
		apiFetch({
			path: `/multibasa/v1/translate/post/${postId}/exclude`,
			method: 'POST',
			data: { excluded: nextVal },
		})
			.then((res) => {
				setExcluded(Boolean(res?.excluded));
				setMessage(
					res?.excluded
						? 'Halaman ini dikecualikan dari terjemahan.'
						: 'Halaman ini diaktifkan kembali untuk terjemahan.'
				);
			})
			.catch(() => setExcluded(!nextVal))
			.finally(() => setSavingExclude(false));
	};

	const translate = async (locale) => {
		if (!postId || busyLocale) return;
		setBusyLocale(locale);
		setMessage('');

		try {
			const editorSelect = select('core/editor');
			const editorDispatch = dispatch('core/editor');
			if (editorSelect?.isEditedPostDirty?.() && editorDispatch?.savePost) {
				setMessage('Menyimpan perubahan terbaru sebelum menerjemahkan...');
				await editorDispatch.savePost();
			}

			const res = await apiFetch({
				path: '/multibasa/v1/translate/post',
				method: 'POST',
				data: { post_id: postId, target_locale: locale, include_seo: true },
			});

			if (res?.ok) {
				if (res.statuses && typeof res.statuses === 'object') {
					setStatuses(res.statuses);
				} else {
					setStatuses((prev) => ({ ...prev, [locale]: { status: 'translated' } }));
				}
				setMessage('Terjemahan konten & SEO selesai disimpan.');
			} else {
				setMessage(res?.message || 'Terjemahan gagal.');
			}
		} catch (err) {
			setMessage(err?.message || 'Gagal menyimpan atau menghubungi API terjemahan.');
		} finally {
			setBusyLocale('');
		}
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
					<label
						style={{
							display: 'flex',
							alignItems: 'flex-start',
							gap: '7px',
							padding: '8px 10px',
							background: excluded ? '#fffbeb' : '#f8fafc',
							border: `1px solid ${excluded ? '#fde68a' : '#e2e8f0'}`,
							borderRadius: '6px',
							fontSize: '12px',
							lineHeight: 1.4,
							cursor: 'pointer',
						}}
					>
						<input
							type="checkbox"
							checked={excluded}
							disabled={savingExclude}
							onChange={(e) => toggleExclude(e.target.checked)}
							style={{ marginTop: '2px' }}
						/>
						<span>Kecualikan halaman ini dari terjemahan MultiBasa</span>
					</label>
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
					{liveEditorUrl && (
						<a
							href={liveEditorUrl}
							target="_blank"
							rel="noopener noreferrer"
							className="components-button is-secondary"
							style={{ justifyContent: 'center', marginTop: '2px' }}
						>
							Buka Visual Editor
						</a>
					)}
					{message && <div style={{ fontSize: '12px', color: '#0f766e', marginTop: '4px' }}>{message}</div>}
				</div>
			)}
		</PluginDocumentSettingPanel>
	);
}

registerPlugin('multibasa-editor-sidebar', {
	render: MultiBasaSidebarPanel,
});

addFilter('blocks.registerBlockType', 'multibasa/lang-visibility-attr', (settings) => {
	if (!settings || typeof settings !== 'object') {
		return settings;
	}
	return {
		...settings,
		attributes: {
			...(settings.attributes || {}),
			mlbsLangVisibility: {
				type: 'object',
				default: { mode: 'all', locales: [] },
			},
		},
	};
});

const withMultiBasaLanguageVisibility = createHigherOrderComponent((BlockEdit) => {
	return (props) => {
		const cfg = window.mlbsEditorConfig || {};
		const sourceLoc = typeof cfg.sourceLocale === 'string' && cfg.sourceLocale ? cfg.sourceLocale : '';
		const targetLocs = Array.isArray(cfg.targetLocales) ? cfg.targetLocales : [];
		const catalog = cfg.catalog || {};
		const allLocales = Array.from(new Set([sourceLoc, ...targetLocs].filter(Boolean)));

		if (allLocales.length < 2) {
			return <BlockEdit {...props} />;
		}

		const rawVis = props.attributes?.mlbsLangVisibility;
		const vis =
			rawVis && typeof rawVis === 'object'
				? {
						mode: ['include', 'exclude'].includes(rawVis.mode) ? rawVis.mode : 'all',
						locales: Array.isArray(rawVis.locales) ? rawVis.locales : [],
					}
				: { mode: 'all', locales: [] };

		const setVisibility = (next) => {
			props.setAttributes({ mlbsLangVisibility: next });
		};

		const toggleLocale = (loc, checked) => {
			const nextLocales = checked
				? Array.from(new Set([...vis.locales, loc]))
				: vis.locales.filter((x) => x !== loc);
			setVisibility({ ...vis, locales: nextLocales });
		};

		return (
			<>
				<BlockEdit {...props} />
				<InspectorControls>
					<PanelBody
						title="MultiBasa — Visibilitas Bahasa"
						initialOpen={vis.mode !== 'all'}
					>
						<SelectControl
							label="Tampilkan blok ini pada"
							value={vis.mode}
							options={[
								{ label: 'Semua bahasa (default)', value: 'all' },
								{ label: 'Hanya di bahasa terpilih', value: 'include' },
								{ label: 'Sembunyikan di bahasa terpilih', value: 'exclude' },
							]}
							onChange={(mode) => setVisibility(mode === 'all' ? { mode: 'all', locales: [] } : { ...vis, mode })}
						/>
						{vis.mode !== 'all' && (
							<div style={{ marginTop: '8px' }}>
								{allLocales.map((loc) => {
									const label = catalog?.[loc]?.native || loc;
									return (
										<CheckboxControl
											key={loc}
											label={`${label} (${loc})`}
											checked={vis.locales.includes(loc)}
											onChange={(checked) => toggleLocale(loc, checked)}
										/>
									);
								})}
							</div>
						)}
					</PanelBody>
				</InspectorControls>
			</>
		);
	};
}, 'withMultiBasaLanguageVisibility');

addFilter('editor.BlockEdit', 'multibasa/lang-visibility-controls', withMultiBasaLanguageVisibility);
