import { useEffect, useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';

export function MenusMediaPanel({ targetLocale, catalog, uiLang = 'id', onLocalProgress, onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const isRtl = catalog?.[targetLocale]?.dir === 'rtl';
	const [menus, setMenus] = useState([]);
	const [media, setMedia] = useState([]);
	const [loading, setLoading] = useState(false);
	const [busyKey, setBusyKey] = useState('');
	const [bulkBusy, setBulkBusy] = useState(false);

	const load = () => {
		setLoading(true);
		api.listMenusMedia({ locale: targetLocale })
			.then((res) => {
				setMenus(res.menus || []);
				setMedia(res.media || []);
			})
			.catch((e) => onNotify(e.message || t('Gagal memuat menu & media.', 'Failed to load menus & media.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(load, [targetLocale]);

	const updateMenuDraft = (menuId, itemId, val) => {
		setMenus((prev) =>
			prev.map((m) =>
				m.id === menuId
					? { ...m, items: m.items.map((it) => (it.id === itemId ? { ...it, translated_title: val } : it)) }
					: m
			)
		);
	};

	const saveMenuItem = (menuId, item, action = 'manual') => {
		const key = `menu-${item.id}`;
		setBusyKey(key);
		api.saveMenuMedia({
			kind: 'menu',
			id: item.id,
			locale: targetLocale,
			translated_title: item.translated_title,
			action,
		})
			.then((res) => {
				if (res.ok) {
					setMenus((prev) =>
						prev.map((m) =>
							m.id === menuId
								? {
										...m,
										items: m.items.map((it) =>
											it.id === item.id
												? { ...it, translated_title: res.translated_title ?? it.translated_title, is_manual: Boolean(res.is_manual) }
												: it
										),
									}
								: m
						)
					);
					onNotify(
						action === 'ai'
							? t('Label menu diterjemahkan via AI.', 'Menu label translated via AI.')
							: t('Label menu tersimpan & dikunci.', 'Menu label saved & locked.')
					);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan label menu.', 'Failed to save menu label.'), 'err'))
			.finally(() => setBusyKey(''));
	};

	const updateMediaDraft = (id, field, val) => {
		setMedia((prev) => prev.map((m) => (m.id === id ? { ...m, [field]: val } : m)));
	};

	const saveMediaItem = (item, action = 'manual') => {
		const key = `media-${item.id}`;
		setBusyKey(key);
		api.saveMenuMedia({
			kind: 'media',
			id: item.id,
			locale: targetLocale,
			translated_alt: item.translated_alt,
			translated_caption: item.translated_caption,
			action,
		})
			.then((res) => {
				if (res.ok) {
					setMedia((prev) =>
						prev.map((m) =>
							m.id === item.id
								? {
										...m,
										translated_alt: res.translated_alt ?? m.translated_alt,
										translated_caption: res.translated_caption ?? m.translated_caption,
										is_manual: Boolean(res.is_manual),
									}
								: m
						)
					);
					onNotify(
						action === 'ai'
							? t('Alt Text & Caption gambar diterjemahkan via AI.', 'Image Alt Text & Caption translated via AI.')
							: t('Alt Text & Caption gambar tersimpan & dikunci.', 'Image Alt Text & Caption saved & locked.')
					);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan media.', 'Failed to save media.'), 'err'))
			.finally(() => setBusyKey(''));
	};

	const aiTranslateMissingMenus = async () => {
		const missing = [];
		menus.forEach((m) => {
			(m.items || []).forEach((it) => {
				if (!String(it.translated_title || '').trim()) {
					missing.push({ menuId: m.id, item: it });
				}
			});
		});
		if (missing.length === 0) {
			onNotify(t('Semua label menu sudah diterjemahkan.', 'All menu labels are already translated.'));
			return;
		}
		setBulkBusy(true);
		const title = t('Terjemahan Menu Navigasi', 'Navigation Menu Translation');
		let okCount = 0;
		let failed = 0;
		let lastError = '';
		onLocalProgress?.({ title, locale: targetLocale, processed: 0, total: missing.length, failed: 0, status: 'running' });
		for (const entry of missing) {
			try {
				const res = await api.saveMenuMedia({ kind: 'menu', id: entry.item.id, locale: targetLocale, action: 'ai' });
				if (res.ok) {
					okCount += 1;
					setMenus((prev) =>
						prev.map((m) =>
							m.id === entry.menuId
								? {
										...m,
										items: m.items.map((it) =>
											it.id === entry.item.id
												? { ...it, translated_title: res.translated_title ?? it.translated_title, is_manual: false }
												: it
										),
									}
								: m
						)
					);
				} else {
					failed += 1;
				}
				onLocalProgress?.({ title, locale: targetLocale, processed: okCount + failed, total: missing.length, failed, status: 'running' });
			} catch (e) {
				failed += 1;
				lastError = e.message || t('Terhenti saat menerjemahkan menu.', 'Stopped while translating menus.');
				onNotify(lastError, 'err');
				break;
			}
		}
		setBulkBusy(false);
		onLocalProgress?.({
			title,
			locale: targetLocale,
			processed: okCount + failed,
			total: missing.length,
			failed,
			status: lastError ? 'failed' : 'completed',
			lastError,
		});
		onNotify(t(`${okCount} label menu berhasil diterjemahkan via AI.`, `${okCount} menu labels translated via AI.`));
	};

	const aiTranslateMissingMedia = async () => {
		const missing = media.filter(
			(m) =>
				(String(m.source_alt || '').trim() && !String(m.translated_alt || '').trim()) ||
				(String(m.source_caption || '').trim() && !String(m.translated_caption || '').trim())
		);
		if (missing.length === 0) {
			onNotify(t('Semua Alt Text & Caption media sudah diterjemahkan.', 'All media Alt Text & Captions are already translated.'));
			return;
		}
		setBulkBusy(true);
		const title = t('Terjemahan Media (Alt Text & Caption)', 'Media Translation (Alt Text & Captions)');
		let okCount = 0;
		let failed = 0;
		let lastError = '';
		onLocalProgress?.({ title, locale: targetLocale, processed: 0, total: missing.length, failed: 0, status: 'running' });
		for (const item of missing) {
			try {
				const res = await api.saveMenuMedia({ kind: 'media', id: item.id, locale: targetLocale, action: 'ai' });
				if (res.ok) {
					okCount += 1;
					setMedia((prev) =>
						prev.map((m) =>
							m.id === item.id
								? {
										...m,
										translated_alt: res.translated_alt ?? m.translated_alt,
										translated_caption: res.translated_caption ?? m.translated_caption,
										is_manual: false,
									}
								: m
						)
					);
				} else {
					failed += 1;
				}
				onLocalProgress?.({ title, locale: targetLocale, processed: okCount + failed, total: missing.length, failed, status: 'running' });
			} catch (e) {
				failed += 1;
				lastError = e.message || t('Terhenti saat menerjemahkan media.', 'Stopped while translating media.');
				onNotify(lastError, 'err');
				break;
			}
		}
		setBulkBusy(false);
		onLocalProgress?.({
			title,
			locale: targetLocale,
			processed: okCount + failed,
			total: missing.length,
			failed,
			status: lastError ? 'failed' : 'completed',
			lastError,
		});
		onNotify(t(`${okCount} media berhasil diterjemahkan via AI.`, `${okCount} media items translated via AI.`));
	};

	return (
		<>
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t(`Terjemahan Menu Navigasi (${targetLocale})`, `Navigation Menus (${targetLocale})`)}</h2>
						<p className="mlbs-card-desc">
							{t(
								'Terjemahkan label item menu navigasi WordPress Anda secara langsung tanpa menduplikasi menu.',
								'Translate WordPress navigation menu item labels directly without duplicating menus.'
							)}
						</p>
					</div>
					<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" disabled={bulkBusy || loading} onClick={aiTranslateMissingMenus}>
						{bulkBusy ? t('Menerjemahkan...', 'Translating...') : t('AI Terjemahkan Menu Kosong', 'AI Translate Missing Menus')}
					</button>
				</div>

				{loading ? (
					<p className="mlbs-card-desc">{t('Memuat menu navigasi...', 'Loading navigation menus...')}</p>
				) : menus.length === 0 ? (
					<p className="mlbs-card-desc">{t('Belum ada menu navigasi di Appearance → Menus.', 'No navigation menus found in Appearance → Menus.')}</p>
				) : (
					menus.map((menu) => (
						<div key={menu.id} style={{ marginBottom: '16px' }}>
							<div className="mlbs-row-label" style={{ marginBottom: '8px' }}>
								{menu.name} <span className="mlbs-badge mlbs-num">{menu.items.length} item</span>
							</div>
							{menu.items.length === 0 ? (
								<p className="mlbs-row-help">{t('Tidak ada item menu untuk diterjemahkan.', 'No menu items to translate.')}</p>
							) : (
								<div className="mlbs-table-wrap">
									<table className="mlbs-table">
										<thead>
											<tr>
												<th style={{ width: '34%' }}>{t('Label Asli', 'Original Label')}</th>
												<th style={{ width: '44%' }}>{t(`Terjemahan (${targetLocale})`, `Translation (${targetLocale})`)}</th>
												<th style={{ width: '22%' }}>{t('Aksi', 'Action')}</th>
											</tr>
										</thead>
										<tbody>
											{menu.items.map((it) => (
												<tr key={it.id}>
													<td>
														<strong>{it.title}</strong>
													</td>
													<td>
														<input
															type="text"
															className="mlbs-input"
															dir={isRtl ? 'rtl' : 'ltr'}
															style={{ maxWidth: '100%' }}
															placeholder={t('Terjemahan label menu...', 'Translated menu label...')}
															value={it.translated_title || ''}
															onChange={(e) => updateMenuDraft(menu.id, it.id, e.target.value)}
														/>
													</td>
													<td>
														<div style={{ display: 'flex', gap: '6px' }}>
															<button
																type="button"
																className="mlbs-btn mlbs-btn-sm mlbs-btn-primary"
																disabled={busyKey === `menu-${it.id}`}
																onClick={() => saveMenuItem(menu.id, it, 'manual')}
															>
																{t('Simpan', 'Save')}
															</button>
															<button
																type="button"
																className="mlbs-btn mlbs-btn-sm"
																disabled={busyKey === `menu-${it.id}`}
																onClick={() => saveMenuItem(menu.id, it, 'ai')}
															>
																{busyKey === `menu-${it.id}` ? '...' : 'AI'}
															</button>
														</div>
													</td>
												</tr>
											))}
										</tbody>
									</table>
								</div>
							)}
						</div>
					))
				)}
			</div>

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t(`Media Library — Alt Text & Caption (${targetLocale})`, `Media Library — Alt Text & Captions (${targetLocale})`)}</h2>
						<p className="mlbs-card-desc">
							{t(
								'Terjemahkan teks alternatif (alt) dan keterangan gambar untuk meningkatkan SEO Gambar & aksesibilitas lintas bahasa.',
								'Translate image alt text and captions to boost multilingual Image SEO and accessibility.'
							)}
						</p>
					</div>
					<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" disabled={bulkBusy || loading} onClick={aiTranslateMissingMedia}>
						{bulkBusy ? t('Menerjemahkan...', 'Translating...') : t('AI Terjemahkan Media Kosong', 'AI Translate Missing Media')}
					</button>
				</div>

				{loading ? (
					<p className="mlbs-card-desc">{t('Memuat pustaka media...', 'Loading media library...')}</p>
				) : media.length === 0 ? (
					<p className="mlbs-card-desc">{t('Belum ada gambar di Media Library.', 'No images found in Media Library.')}</p>
				) : (
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th style={{ width: '24%' }}>{t('Gambar', 'Image')}</th>
									<th style={{ width: '28%' }}>Alt Text ({targetLocale})</th>
									<th style={{ width: '28%' }}>Caption ({targetLocale})</th>
									<th style={{ width: '20%' }}>{t('Aksi', 'Action')}</th>
								</tr>
							</thead>
							<tbody>
								{media.map((m) => (
									<tr key={m.id}>
										<td>
											<div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
												{m.thumb && (
													<img
														src={m.thumb}
														alt=""
														style={{ width: '42px', height: '42px', objectFit: 'cover', borderRadius: '6px', border: '1px solid var(--ui-border)' }}
													/>
												)}
												<div>
													<strong style={{ fontSize: '12.5px' }}>{m.title || `#${m.id}`}</strong>
													<div style={{ fontSize: '11px', color: 'var(--ui-ink-muted)' }}>
														Alt: {m.source_alt || '—'}
													</div>
												</div>
											</div>
										</td>
										<td>
											<input
												type="text"
												className="mlbs-input"
												dir={isRtl ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												placeholder={t('Terjemahan Alt Text...', 'Translated Alt Text...')}
												value={m.translated_alt || ''}
												onChange={(e) => updateMediaDraft(m.id, 'translated_alt', e.target.value)}
											/>
										</td>
										<td>
											<input
												type="text"
												className="mlbs-input"
												dir={isRtl ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												placeholder={t('Terjemahan Caption...', 'Translated Caption...')}
												value={m.translated_caption || ''}
												onChange={(e) => updateMediaDraft(m.id, 'translated_caption', e.target.value)}
											/>
										</td>
										<td>
											<div style={{ display: 'flex', gap: '6px' }}>
												<button
													type="button"
													className="mlbs-btn mlbs-btn-sm mlbs-btn-primary"
													disabled={busyKey === `media-${m.id}`}
													onClick={() => saveMediaItem(m, 'manual')}
												>
													{t('Simpan', 'Save')}
												</button>
												<button
													type="button"
													className="mlbs-btn mlbs-btn-sm"
													disabled={busyKey === `media-${m.id}`}
													onClick={() => saveMediaItem(m, 'ai')}
												>
													{busyKey === `media-${m.id}` ? '...' : 'AI'}
												</button>
											</div>
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
				)}
			</div>
		</>
	);
}

export function VisualStringsPanel({ targetLocale, catalog, uiLang = 'id', onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const isRtl = catalog?.[targetLocale]?.dir === 'rtl';
	const [search, setSearch] = useState('');
	const [scope, setScope] = useState('all');
	const [scopes, setScopes] = useState([]);
	const [page, setPage] = useState(1);
	const [pages, setPages] = useState(1);
	const [total, setTotal] = useState(0);
	const [items, setItems] = useState([]);
	const [loading, setLoading] = useState(false);
	const [busyId, setBusyId] = useState(0);

	const load = (nextPage = page) => {
		setLoading(true);
		api.listVisualStrings({
			locale: targetLocale || '',
			search,
			scope,
			page: String(nextPage),
			per_page: '25',
		})
			.then((res) => {
				setItems(res.items || []);
				setScopes(res.scopes || []);
				setTotal(Number(res.total || 0));
				setPages(Number(res.pages || 1));
				setPage(Number(res.page || 1));
			})
			.catch((e) => onNotify(e.message || t('Gagal memuat string visual.', 'Failed to load visual strings.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		load(1);
	}, [targetLocale, scope]);

	const updateDraft = (id, val) => {
		setItems((prev) => prev.map((it) => (it.id === id ? { ...it, translated_text: val } : it)));
	};

	const saveRow = (item) => {
		if (!String(item.translated_text || '').trim()) {
			onNotify(t('Teks terjemahan tidak boleh kosong.', 'Translated text cannot be empty.'), 'err');
			return;
		}
		setBusyId(item.id);
		api.saveVisualString(item.id, item.translated_text)
			.then((res) => {
				if (res.ok) {
					setItems((prev) =>
						prev.map((it) =>
							it.id === item.id ? { ...it, translated_text: res.translated_text ?? it.translated_text, is_manual: true } : it
						)
					);
					onNotify(t('String visual tersimpan & dikunci manual.', 'Visual string saved & locked manually.'));
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan string visual.', 'Failed to save visual string.'), 'err'))
			.finally(() => setBusyId(0));
	};

	const deleteRow = (item) => {
		setBusyId(item.id);
		api.deleteVisualString(item.id)
			.then((res) => {
				if (res.ok) {
					setItems((prev) => prev.filter((it) => it.id !== item.id));
					setTotal((prev) => Math.max(0, prev - 1));
					onNotify(t('String visual dihapus.', 'Visual string deleted.'));
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal menghapus string visual.', 'Failed to delete visual string.'), 'err'))
			.finally(() => setBusyId(0));
	};

	return (
		<div className="mlbs-card">
			<div className="mlbs-card-head">
				<div>
					<h2 className="mlbs-card-title">{t('Manajemen String Visual (Live Editor)', 'Visual Strings Manager (Live Editor)')}</h2>
					<p className="mlbs-card-desc">
						{t(
							'Kelola semua string teks, tombol, header, dan footer yang diterjemahkan lewat Live Visual Editor tanpa perlu membuka halaman satu per satu.',
							'Review, edit, or delete all text, button, header, and footer overrides saved via the Live Visual Editor.'
						)}
					</p>
				</div>
				<span className="mlbs-badge mlbs-num">Total: {total} {t('string', 'strings')}</span>
			</div>

			<div className="mlbs-filter-bar" style={{ marginBottom: '14px' }}>
				<select
					className="mlbs-select"
					style={{ maxWidth: '220px' }}
					aria-label={t('Filter cakupan halaman', 'Filter page scope')}
					value={scope}
					onChange={(e) => {
						setScope(e.target.value);
						setPage(1);
					}}
				>
					<option value="all">{t('Semua Cakupan', 'All Scopes')}</option>
					<option value="global">{t('Global (Semua Halaman)', 'Global (All Pages)')}</option>
					<option value="page">{t('Khusus Per Halaman', 'Page-Specific Only')}</option>
					{scopes
						.filter((sc) => sc.key !== 'global')
						.map((sc) => (
							<option key={sc.key} value={sc.key}>
								{sc.label}
							</option>
						))}
				</select>

				<input
					type="search"
					className="mlbs-input"
					style={{ maxWidth: '260px' }}
					placeholder={t('Cari teks asli atau terjemahan...', 'Search source or translation...')}
					value={search}
					onChange={(e) => setSearch(e.target.value)}
					onKeyDown={(e) => e.key === 'Enter' && load(1)}
				/>
				<button type="button" className="mlbs-btn" onClick={() => load(1)}>
					{t('Cari', 'Search')}
				</button>
			</div>

			{loading ? (
				<div className="mlbs-muted" style={{ padding: '24px 0', textAlign: 'center' }}>
					{t('Memuat daftar string visual...', 'Loading visual strings...')}
				</div>
			) : items.length === 0 ? (
				<div className="mlbs-muted" style={{ padding: '24px 0', textAlign: 'center' }}>
					{t(
						'Belum ada string visual untuk filter ini. Klik tombol "Visual" pada halaman mana pun untuk menyunting langsung di tampilan situs.',
						'No visual strings found for this filter. Click "Visual" on any page to translate directly on the live site.'
					)}
				</div>
			) : (
				<>
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th style={{ width: '175px' }}>{t('Cakupan', 'Scope')}</th>
									<th style={{ width: '32%' }}>{t('Teks Asli', 'Original Text')}</th>
									<th>{t('Terjemahan', 'Translation')} ({catalog?.[targetLocale]?.native || targetLocale})</th>
									<th style={{ width: '148px' }}>{t('Aksi', 'Actions')}</th>
								</tr>
							</thead>
							<tbody>
								{items.map((it) => (
									<tr key={it.id}>
										<td>
											<div style={{ fontSize: '12px', fontWeight: 600, color: 'var(--ui-ink)' }}>
												{it.is_global ? t('Global', 'Global') : it.scope_label}
											</div>
											{it.live_editor_url && (
												<a
													href={it.live_editor_url}
													target="_blank"
													rel="noopener noreferrer"
													style={{ fontSize: '11.5px', color: 'var(--ui-accent)', textDecoration: 'none' }}
												>
													{t('Buka Visual Editor ↗', 'Open Visual Editor ↗')}
												</a>
											)}
										</td>
										<td style={{ fontSize: '12.5px', color: 'var(--ui-ink-muted)', wordBreak: 'break-word' }}>
											{it.source_text}
										</td>
										<td>
											<input
												type="text"
												className="mlbs-input"
												dir={isRtl ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												value={it.translated_text || ''}
												onChange={(e) => updateDraft(it.id, e.target.value)}
											/>
										</td>
										<td>
											<div style={{ display: 'flex', gap: '6px' }}>
												<button
													type="button"
													className="mlbs-btn mlbs-btn-sm mlbs-btn-primary"
													disabled={busyId === it.id}
													onClick={() => saveRow(it)}
												>
													{t('Simpan', 'Save')}
												</button>
												<button
													type="button"
													className="mlbs-btn mlbs-btn-sm"
													disabled={busyId === it.id}
													onClick={() => deleteRow(it)}
												>
													{t('Hapus', 'Delete')}
												</button>
											</div>
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>

					{pages > 1 && (
						<div
							style={{
								display: 'flex',
								alignItems: 'center',
								justifyContent: 'space-between',
								marginTop: '14px',
								gap: '10px',
							}}
							className="mlbs-num"
						>
							<span style={{ fontSize: '12.5px', color: 'var(--ui-ink-muted)' }}>
								{t('Halaman', 'Page')} <strong>{page}</strong> / <strong>{pages}</strong> ({total})
							</span>
							<div style={{ display: 'flex', gap: '6px' }}>
								<button
									type="button"
									className="mlbs-btn mlbs-btn-sm"
									disabled={page <= 1}
									onClick={() => load(page - 1)}
								>
									{t('Sebelumnya', 'Previous')}
								</button>
								<button
									type="button"
									className="mlbs-btn mlbs-btn-sm"
									disabled={page >= pages}
									onClick={() => load(page + 1)}
								>
									{t('Berikutnya', 'Next')}
								</button>
							</div>
						</div>
					)}
				</>
			)}
		</div>
	);
}

export function ImportExportPanel({ targetLocale, targets = [], catalog, uiLang = 'id', onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [exportFormat, setExportFormat] = useState('json');
	const [exportScope, setExportScope] = useState('all');
	const [exportLocale, setExportLocale] = useState(targetLocale || '');
	const [exporting, setExporting] = useState(false);
	const [lastExport, setLastExport] = useState(null);

	const [importContent, setImportContent] = useState('');
	const [importFilename, setImportFilename] = useState('');
	const [importFormat, setImportFormat] = useState('auto');
	const [lockManual, setLockManual] = useState(true);
	const [importing, setImporting] = useState(false);
	const [lastImport, setLastImport] = useState(null);

	useEffect(() => {
		if (targetLocale) {
			setExportLocale(targetLocale);
		}
	}, [targetLocale]);

	const runExport = () => {
		setExporting(true);
		const chosenLocale = exportFormat === 'xliff' && !exportLocale ? (targetLocale || targets[0] || '') : exportLocale;
		api.exportTranslations({
			locale: chosenLocale,
			format: exportFormat,
			scope: exportScope,
		})
			.then((res) => {
				if (!res?.ok) {
					throw new Error(res?.message || t('Gagal mengekspor terjemahan.', 'Failed to export translations.'));
				}
				const blob = new Blob([res.content || ''], { type: res.mime || 'text/plain;charset=utf-8' });
				const url = URL.createObjectURL(blob);
				const a = document.createElement('a');
				a.href = url;
				a.download = res.filename || `multibasa-translations.${exportFormat}`;
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
				URL.revokeObjectURL(url);
				setLastExport({ count: Number(res.count || 0), filename: res.filename || '' });
				onNotify(
					t(
						`Berhasil mengekspor ${res.count || 0} entri terjemahan (${res.filename}).`,
						`Exported ${res.count || 0} translation entries (${res.filename}).`
					)
				);
			})
			.catch((e) => onNotify(e.message || t('Gagal mengekspor terjemahan.', 'Failed to export translations.'), 'err'))
			.finally(() => setExporting(false));
	};

	const onPickFile = (e) => {
		const file = e.target.files?.[0];
		if (!file) return;
		if (file.size > 5 * 1024 * 1024) {
			onNotify(t('Ukuran file maksimal 5 MB.', 'Maximum file size is 5 MB.'), 'err');
			return;
		}
		setImportFilename(file.name);
		const lower = file.name.toLowerCase();
		if (lower.endsWith('.xliff') || lower.endsWith('.xlf') || lower.endsWith('.xml')) {
			setImportFormat('xliff');
		} else if (lower.endsWith('.csv')) {
			setImportFormat('csv');
		} else if (lower.endsWith('.json')) {
			setImportFormat('json');
		} else {
			setImportFormat('auto');
		}
		file.text()
			.then((txt) => setImportContent(txt))
			.catch(() => onNotify(t('Gagal membaca file yang dipilih.', 'Failed to read selected file.'), 'err'));
	};

	const runImport = () => {
		if (!importContent.trim()) {
			onNotify(t('Pilih file atau tempel konten JSON/CSV/XLIFF terlebih dahulu.', 'Select a file or paste JSON/CSV/XLIFF content first.'), 'err');
			return;
		}
		setImporting(true);
		api.importTranslations({
			content: importContent,
			format: importFormat,
			locale: targetLocale || '',
			lock_manual: lockManual,
		})
			.then((res) => {
				if (!res?.ok) {
					throw new Error(res?.message || t('Gagal mengimpor terjemahan.', 'Failed to import translations.'));
				}
				setLastImport({
					imported: Number(res.imported || 0),
					skipped: Number(res.skipped || 0),
					format: String(res.format || importFormat),
				});
				onNotify(
					t(
						`Impor selesai: ${res.imported} entri tersimpan (${res.skipped} dilewati).`,
						`Import finished: ${res.imported} entries saved (${res.skipped} skipped).`
					)
				);
			})
			.catch((e) => onNotify(e.message || t('Gagal mengimpor terjemahan.', 'Failed to import translations.'), 'err'))
			.finally(() => setImporting(false));
	};

	return (
		<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(340px, 1fr))', gap: '14px' }}>
			<div className="mlbs-card" style={{ marginBottom: 0 }}>
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Ekspor Terjemahan', 'Export Translations')}</h2>
						<p className="mlbs-card-desc">
							{t(
								'Unduh terjemahan untuk backup, pengeditan di Excel/Sheets (CSV), atau kolaborasi penerjemah profesional (XLIFF 1.2).',
								'Download translations for backups, spreadsheet editing (CSV), or professional CAT tools (XLIFF 1.2).'
							)}
						</p>
					</div>
				</div>

				<div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
					<label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '12.5px', fontWeight: 600 }}>
						<span>{t('Format berkas', 'File format')}</span>
						<select
							className="mlbs-select"
							style={{ maxWidth: '100%' }}
							value={exportFormat}
							onChange={(e) => setExportFormat(e.target.value)}
						>
							<option value="json">JSON — {t('Backup lengkap & migrasi situs', 'Full backup & site migration')}</option>
							<option value="csv">CSV (UTF-8) — {t('Excel & Google Sheets', 'Excel & Google Sheets')}</option>
							<option value="xliff">XLIFF 1.2 — {t('MemoQ, Trados, Crowdin, Lokalise', 'MemoQ, Trados, Crowdin, Lokalise')}</option>
						</select>
					</label>

					<label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '12.5px', fontWeight: 600 }}>
						<span>{t('Cakupan data', 'Data scope')}</span>
						<select
							className="mlbs-select"
							style={{ maxWidth: '100%' }}
							value={exportScope}
							onChange={(e) => setExportScope(e.target.value)}
						>
							<option value="all">{t('Semua terjemahan tersimpan', 'All saved translations')}</option>
							<option value="posts">{t('Konten, Produk & Elementor', 'Content, Products & Elementor')}</option>
							<option value="visual_strings">{t('Hanya String Visual (Live Editor)', 'Visual Strings Only (Live Editor)')}</option>
							<option value="manual_only">{t('Hanya Editan Manual Terkunci', 'Manual Locked Edits Only')}</option>
						</select>
					</label>

					<label style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '12.5px', fontWeight: 600 }}>
						<span>{t('Bahasa target', 'Target language')}</span>
						<select
							className="mlbs-select"
							style={{ maxWidth: '100%' }}
							value={exportLocale}
							onChange={(e) => setExportLocale(e.target.value)}
						>
							{exportFormat !== 'xliff' && (
								<option value="">{t('Semua bahasa aktif', 'All active languages')}</option>
							)}
							{targets.map((loc) => (
								<option key={`exp-${loc}`} value={loc}>
									{catalog?.[loc]?.native || loc} ({loc})
								</option>
							))}
						</select>
					</label>

					<div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '10px', marginTop: '4px' }}>
						<button type="button" className="mlbs-btn mlbs-btn-primary" disabled={exporting} onClick={runExport}>
							{exporting ? t('Menyiapkan berkas...', 'Preparing file...') : t('Unduh terjemahan', 'Download translations')}
						</button>
						{lastExport && (
							<span className="mlbs-badge mlbs-num">
								{lastExport.count} {t('entri', 'entries')}
							</span>
						)}
					</div>
				</div>
			</div>

			<div className="mlbs-card" style={{ marginBottom: 0 }}>
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Impor Terjemahan', 'Import Translations')}</h2>
						<p className="mlbs-card-desc">
							{t(
								'Unggah berkas JSON, CSV, atau XLIFF 1.2 hasil revisi penerjemah. Format terdeteksi otomatis dan terlindungi dari XSS/XXE.',
								'Upload revised JSON, CSV, or XLIFF 1.2 files. Format is auto-detected and safely sanitized.'
							)}
						</p>
					</div>
				</div>

				<div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
					<div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: '8px' }}>
						<input
							type="file"
							accept=".json,.csv,.xliff,.xlf,.xml"
							onChange={onPickFile}
							style={{ fontSize: '12.5px' }}
						/>
						{importFilename && (
							<span className="mlbs-badge">{importFilename}</span>
						)}
					</div>

					<textarea
						className="mlbs-textarea"
						rows={5}
						style={{ maxWidth: '100%', fontFamily: 'ui-monospace, SFMono-Regular, Menlo, monospace', fontSize: '12px' }}
						placeholder={t('Atau tempel isi berkas JSON / CSV / XLIFF 1.2 langsung di sini...', 'Or paste JSON / CSV / XLIFF 1.2 file contents directly here...')}
						value={importContent}
						onChange={(e) => setImportContent(e.target.value)}
					/>

					<label style={{ display: 'inline-flex', alignItems: 'center', gap: '7px', fontSize: '12.5px', cursor: 'pointer' }}>
						<input
							type="checkbox"
							checked={lockManual}
							onChange={(e) => setLockManual(e.target.checked)}
						/>
						<span>
							{t(
								'Kunci sebagai editan manual (tidak ditimpa saat auto-translate AI berjalan)',
								'Lock imported rows as manual edits (prevents AI auto-translate overwrites)'
							)}
						</span>
					</label>

					<div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '10px', flexWrap: 'wrap' }}>
						<button
							type="button"
							className="mlbs-btn mlbs-btn-primary"
							disabled={importing || !importContent.trim()}
							onClick={runImport}
						>
							{importing ? t('Mengimpor...', 'Importing...') : t('Impor terjemahan', 'Import translations')}
						</button>
						{lastImport && (
							<span className="mlbs-badge mlbs-num">
								{lastImport.format.toUpperCase()} · {lastImport.imported} {t('tersimpan', 'saved')} · {lastImport.skipped} {t('dilewati', 'skipped')}
							</span>
						)}
					</div>
				</div>
			</div>
		</div>
	);
}

export function SlugsPanel({ targetLocale, settings, catalog, uiLang = 'id', onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const isRtl = catalog?.[targetLocale]?.dir === 'rtl';
	const [postType, setPostType] = useState('all');
	const [postTypes, setPostTypes] = useState(['post', 'page']);
	const [search, setSearch] = useState('');
	const [page, setPage] = useState(1);
	const [pages, setPages] = useState(1);
	const [total, setTotal] = useState(0);
	const [items, setItems] = useState([]);
	const [loading, setLoading] = useState(false);
	const [busyId, setBusyId] = useState(0);
	const [bulkBusy, setBulkBusy] = useState(false);

	const load = (targetPage = page) => {
		setLoading(true);
		api.listSlugs({
			locale: targetLocale,
			post_type: postType,
			search,
			page: String(targetPage),
		})
			.then((res) => {
				setItems(res.items || []);
				setPage(Number(res.page || 1));
				setPages(Number(res.pages || 1));
				setTotal(Number(res.total || 0));
				if (res.post_types?.length) setPostTypes(res.post_types);
			})
			.catch((e) => onNotify(e.message || t('Gagal memuat daftar URL slug.', 'Failed to load URL slugs.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		load(1);
	}, [targetLocale, postType]);

	const updateDraft = (id, val) => {
		setItems((prev) => prev.map((it) => (it.id === id ? { ...it, translated_slug: val } : it)));
	};

	const saveRow = (item, action = 'manual') => {
		setBusyId(item.id);
		api.saveSlug({
			post_id: item.id,
			locale: targetLocale,
			slug: item.translated_slug || '',
			action,
		})
			.then((res) => {
				setItems((prev) =>
					prev.map((it) =>
						it.id === item.id
							? { ...it, translated_slug: res.slug || '', is_manual: Boolean(res.is_manual) }
							: it
					)
				);
				onNotify(
					action === 'ai'
						? t(`Slug URL #${item.id} diterjemahkan otomatis via AI.`, `URL slug #${item.id} AI-translated.`)
						: t(`Slug URL #${item.id} disimpan & dikunci.`, `URL slug #${item.id} saved & locked.`)
				);
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan slug URL.', 'Failed to save URL slug.'), 'err'))
			.finally(() => setBusyId(0));
	};

	const aiTranslateAllOnPage = async () => {
		const pending = items.filter((it) => !it.translated_slug);
		const pool = pending.length > 0 ? pending : items;
		if (pool.length === 0) return;

		setBulkBusy(true);
		let done = 0;
		for (const item of pool) {
			try {
				const res = await api.saveSlug({ post_id: item.id, locale: targetLocale, action: 'ai', overwrite_manual: false });
				setItems((prev) =>
					prev.map((it) =>
						it.id === item.id
							? { ...it, translated_slug: res.slug || '', is_manual: Boolean(res.is_manual) }
							: it
					)
				);
				done += 1;
			} catch (e) {
				onNotify(e.message || t('Sebagian slug gagal diterjemahkan.', 'Some slugs failed to translate.'), 'err');
				break;
			}
		}
		setBulkBusy(false);
		if (done > 0) {
			onNotify(t(`${done} slug URL berhasil diterjemahkan via AI.`, `${done} URL slugs AI-translated.`));
		}
	};

	const slugRewriteEnabled = settings?.auto_translate_slugs !== false;

	return (
		<div className="mlbs-card" style={{ marginBottom: 0 }}>
			<div className="mlbs-card-head">
				<div>
					<h2 className="mlbs-card-title">{t(`Slug URL & Permalink (${targetLocale})`, `Translated URL Slugs & Permalinks (${targetLocale})`)}</h2>
					<p className="mlbs-card-desc">
						{t(
							'Terjemahkan slug URL artikel, halaman, produk WooCommerce, dan CPT dalam format Unicode bersih ramah SEO (Anti-404 otomatis).',
							'Translate post, page, WooCommerce product, and CPT URL slugs in clean, SEO-friendly Unicode with automatic anti-404 resolution.'
						)}
					</p>
				</div>
				<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
					<button
						type="button"
						className="mlbs-btn mlbs-btn-primary mlbs-btn-sm"
						disabled={bulkBusy || items.length === 0}
						onClick={aiTranslateAllOnPage}
					>
						{bulkBusy ? t('Menerjemahkan...', 'Translating...') : t('AI Terjemahkan Halaman Ini', 'AI Translate This Page')}
					</button>
				</div>
			</div>

			{!slugRewriteEnabled && (
				<div className="mlbs-notice is-warn" style={{ marginBottom: '12px' }}>
					{t(
						'Penulisan ulang permalink slug terjemahan saat ini dimatikan di tab Bahasa & URL. Anda tetap dapat menyiapkan slug di sini lalu mengaktifkannya kapan saja.',
						'Translated permalink rewriting is currently disabled under Languages & URLs. You can still prepare slugs here and enable rewriting anytime.'
					)}
				</div>
			)}

			<div className="mlbs-filter-bar" style={{ marginBottom: '14px' }}>
				<select
					className="mlbs-select"
					style={{ maxWidth: '210px' }}
					value={postType}
					onChange={(e) => {
						setPostType(e.target.value);
						setPage(1);
					}}
				>
					<option value="all">{t('Semua Tipe Konten', 'All Post Types')}</option>
					{postTypes.map((pt) => (
						<option key={pt} value={pt}>
							{pt}
						</option>
					))}
				</select>
				<input
					type="search"
					className="mlbs-input"
					style={{ maxWidth: '260px' }}
					placeholder={t('Cari judul atau slug...', 'Search title or slug...')}
					value={search}
					onChange={(e) => setSearch(e.target.value)}
				/>
				<button type="button" className="mlbs-btn" onClick={() => load(1)}>
					{t('Cari', 'Search')}
				</button>
				<span className="mlbs-badge mlbs-num" style={{ marginLeft: 'auto' }}>
					{total} {t('item', 'items')}
				</span>
			</div>

			{loading ? (
				<p className="mlbs-card-desc">{t('Memuat daftar slug...', 'Loading slugs...')}</p>
			) : items.length === 0 ? (
				<p className="mlbs-card-desc">{t('Belum ada konten publik yang ditemukan.', 'No public content found.')}</p>
			) : (
				<>
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th style={{ width: '26%' }}>{t('Konten & Slug Asli', 'Content & Source Slug')}</th>
									<th style={{ width: '50%' }}>{t(`Slug Terjemahan (${targetLocale})`, `Translated Slug (${targetLocale})`)}</th>
									<th style={{ width: '24%' }}>{t('Aksi', 'Action')}</th>
								</tr>
							</thead>
							<tbody>
								{items.map((item) => (
									<tr key={item.id}>
										<td>
											<strong>{item.title || `#${item.id}`}</strong>
											<div className="mlbs-row-sub mlbs-mono" style={{ fontSize: '12px', marginTop: '3px', wordBreak: 'break-all' }}>
												/{item.source_slug} · <span className="mlbs-badge">{item.type}</span>
											</div>
										</td>
										<td>
											<input
												type="text"
												className="mlbs-input mlbs-mono"
												dir={isRtl ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												placeholder={t('slug-url-terjemahan', 'translated-url-slug')}
												value={item.translated_slug || ''}
												onChange={(e) => updateDraft(item.id, e.target.value)}
											/>
											{item.is_manual && (
												<span className="mlbs-badge is-ok" style={{ marginTop: '5px', display: 'inline-block' }}>
													{t('Manual Terkunci', 'Manual Locked')}
												</span>
											)}
										</td>
										<td>
											<div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
												<button
													type="button"
													className="mlbs-btn mlbs-btn-sm mlbs-btn-primary"
													disabled={busyId === item.id}
													onClick={() => saveRow(item, 'manual')}
												>
													{busyId === item.id ? '...' : t('Simpan', 'Save')}
												</button>
												<button
													type="button"
													className="mlbs-btn mlbs-btn-sm"
													disabled={busyId === item.id}
													onClick={() => saveRow(item, 'ai')}
												>
													{busyId === item.id ? '...' : t('Terjemahkan AI', 'AI Translate')}
												</button>
											</div>
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
					{pages > 1 && (
						<div style={{ display: 'flex', gap: '8px', alignItems: 'center', marginTop: '12px', justifyContent: 'flex-end' }}>
							<button type="button" className="mlbs-btn mlbs-btn-sm" disabled={page <= 1} onClick={() => load(page - 1)}>
								‹ {t('Sebelumnya', 'Prev')}
							</button>
							<span className="mlbs-num" style={{ fontSize: '12.5px' }}>
								{page} / {pages}
							</span>
							<button type="button" className="mlbs-btn mlbs-btn-sm" disabled={page >= pages} onClick={() => load(page + 1)}>
								{t('Berikutnya', 'Next')} ›
							</button>
						</div>
					)}
				</>
			)}
		</div>
	);
}

export function SeoMetaPanel({ targetLocale, catalog, uiLang = 'id', onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const isRtl = catalog?.[targetLocale]?.dir === 'rtl';
	const [postType, setPostType] = useState('post');
	const [postTypes, setPostTypes] = useState(['post', 'page']);
	const [seoPlugin, setSeoPlugin] = useState('core');
	const [sitemapInfo, setSitemapInfo] = useState(null);
	const [search, setSearch] = useState('');
	const [page, setPage] = useState(1);
	const [pages, setPages] = useState(1);
	const [items, setItems] = useState([]);
	const [loading, setLoading] = useState(false);
	const [busyId, setBusyId] = useState(0);
	const [bulkBusy, setBulkBusy] = useState(false);

	const load = (targetPage = page) => {
		setLoading(true);
		api.listSeoMeta({
			locale: targetLocale,
			post_type: postType,
			search,
			page: String(targetPage),
		})
			.then((res) => {
				setItems(res.items || []);
				setPage(Number(res.page || 1));
				setPages(Number(res.pages || 1));
				if (res.post_types?.length) setPostTypes(res.post_types);
				if (res.seo_plugin) setSeoPlugin(res.seo_plugin);
				if (res.sitemap) setSitemapInfo(res.sitemap);
			})
			.catch((e) => onNotify(e.message || t('Gagal memuat SEO Metadata.', 'Failed to load SEO Metadata.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		load(1);
	}, [targetLocale, postType]);

	const updateField = (id, key, val) => {
		setItems((prev) =>
			prev.map((it) =>
				it.id === id
					? { ...it, translated: { ...(it.translated || {}), [key]: val } }
					: it
			)
		);
	};

	const saveRow = (item, action = 'manual') => {
		setBusyId(item.id);
		api.saveSeoMeta({
			post_id: item.id,
			locale: targetLocale,
			action,
			seo_title: item.translated?.seo_title || '',
			meta_description: item.translated?.meta_description || '',
			focus_keyword: item.translated?.focus_keyword || '',
		})
			.then((res) => {
				setItems((prev) =>
					prev.map((it) =>
						it.id === item.id
							? {
								...it,
								translated: {
									seo_title: res.seo_title || '',
									meta_description: res.meta_description || '',
									focus_keyword: res.focus_keyword || '',
								},
								is_manual: Boolean(res.is_manual),
							}
							: it
					)
				);
				onNotify(
					action === 'ai'
						? t(`SEO Meta #${item.id} diterjemahkan via AI.`, `SEO Meta #${item.id} AI-translated.`)
						: t(`SEO Meta #${item.id} disimpan & dikunci.`, `SEO Meta #${item.id} saved & locked.`)
				);
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan SEO Meta.', 'Failed to save SEO Meta.'), 'err'))
			.finally(() => setBusyId(0));
	};

	const aiTranslatePage = async () => {
		const pending = items.filter((it) => !it.translated?.seo_title && !it.translated?.meta_description);
		const pool = pending.length > 0 ? pending : items;
		if (pool.length === 0) return;

		setBulkBusy(true);
		let done = 0;
		for (const item of pool) {
			try {
				const res = await api.saveSeoMeta({
					post_id: item.id,
					locale: targetLocale,
					action: 'ai',
					overwrite_manual: false,
				});
				setItems((prev) =>
					prev.map((it) =>
						it.id === item.id
							? {
								...it,
								translated: {
									seo_title: res.seo_title || '',
									meta_description: res.meta_description || '',
									focus_keyword: res.focus_keyword || '',
								},
								is_manual: Boolean(res.is_manual),
							}
							: it
					)
				);
				done += 1;
			} catch (e) {
				onNotify(e.message || t('Sebagian SEO Meta gagal diterjemahkan.', 'Some SEO Meta failed.'), 'err');
				break;
			}
		}
		setBulkBusy(false);
		if (done > 0) {
			onNotify(t(`${done} metadata SEO berhasil diterjemahkan via AI.`, `${done} SEO metadata records AI-translated.`));
		}
	};

	const seoLabels = {
		yoast: 'Yoast SEO',
		rankmath: 'Rank Math',
		aioseo: 'All in One SEO',
		seopress: 'SEOPress',
		core: 'WordPress Core SEO',
	};

	return (
		<div className="mlbs-card" style={{ marginBottom: 0 }}>
			<div className="mlbs-card-head">
				<div>
					<h2 className="mlbs-card-title">{t(`SEO Title, Meta Deskripsi & Focus Keyword (${targetLocale})`, `SEO Title, Meta Description & Focus Keyword (${targetLocale})`)}</h2>
					<p className="mlbs-card-desc">
						{t(
							`Sinkron otomatis dengan ${seoLabels[seoPlugin] || 'Yoast / Rank Math / AIOSEO / SEOPress / WP Core'} tanpa mengubah meta asli di bahasa utama.`,
							`Automatically synced with ${seoLabels[seoPlugin] || 'Yoast / Rank Math / AIOSEO / SEOPress / WP Core'} without altering default-language SEO metadata.`
						)}
					</p>
				</div>
				<div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap' }}>
					<span className="mlbs-badge is-ok">{seoLabels[seoPlugin] || seoPlugin}</span>
					<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" disabled={bulkBusy || items.length === 0} onClick={aiTranslatePage}>
						{bulkBusy ? t('Menerjemahkan...', 'Translating...') : t('AI Terjemahkan Halaman Ini', 'AI Translate This Page')}
					</button>
				</div>
			</div>

			{sitemapInfo?.enabled && (
				<div
					style={{
						display: 'flex',
						flexWrap: 'wrap',
						alignItems: 'center',
						gap: '8px',
						padding: '10px 12px',
						marginBottom: '14px',
						borderRadius: '8px',
						border: '1px solid var(--ui-border)',
						background: 'var(--ui-canvas)',
						fontSize: '12px',
					}}
				>
					<strong>{t('XML Sitemap Multibahasa', 'Multilingual XML Sitemaps')}:</strong>
					<a
						href={sitemapInfo.index_url}
						target="_blank"
						rel="noopener noreferrer"
						className="mlbs-badge mlbs-mono"
						style={{ textDecoration: 'none' }}
					>
						{sitemapInfo.label} Index ↗
					</a>
					{(sitemapInfo.language_sitemaps || []).map((sm) => (
						<a
							key={sm.code}
							href={sm.url}
							target="_blank"
							rel="noopener noreferrer"
							className="mlbs-badge is-ok mlbs-mono"
							style={{ textDecoration: 'none' }}
						>
							{sm.label || `/${sm.code}/`} ↗
						</a>
					))}
					{sitemapInfo.mode === 'inline' && (sitemapInfo.languages || []).length > 0 && (
						<span style={{ color: 'var(--ui-ink-muted)' }}>
							{t('Bahasa aktif inline:', 'Inline languages:')}{' '}
							{(sitemapInfo.languages || []).map((l) => `/${l.code}/`).join(', ')}
						</span>
					)}
				</div>
			)}

			<div className="mlbs-filter-bar" style={{ marginBottom: '14px' }}>
				<select
					className="mlbs-select"
					style={{ maxWidth: '210px' }}
					value={postType}
					onChange={(e) => {
						setPostType(e.target.value);
						setPage(1);
					}}
				>
					{postTypes.map((pt) => (
						<option key={pt} value={pt}>
							{pt}
						</option>
					))}
				</select>
				<input
					type="search"
					className="mlbs-input"
					style={{ maxWidth: '260px' }}
					placeholder={t('Cari judul konten...', 'Search content title...')}
					value={search}
					onChange={(e) => setSearch(e.target.value)}
				/>
				<button type="button" className="mlbs-btn" onClick={() => load(1)}>
					{t('Cari', 'Search')}
				</button>
			</div>

			{loading ? (
				<p className="mlbs-card-desc">{t('Memuat SEO metadata...', 'Loading SEO metadata...')}</p>
			) : items.length === 0 ? (
				<p className="mlbs-card-desc">{t('Belum ada konten publik yang ditemukan.', 'No public content found.')}</p>
			) : (
				<>
					<div style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
						{items.map((item) => {
							const titleLen = (item.translated?.seo_title || '').length;
							const descLen = (item.translated?.meta_description || '').length;
							return (
								<div
									key={item.id}
									style={{
										border: '1px solid var(--ui-border)',
										borderRadius: '10px',
										padding: '14px',
										background: 'var(--ui-canvas)',
										display: 'flex',
										flexDirection: 'column',
										gap: '10px',
									}}
								>
									<div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '8px', flexWrap: 'wrap' }}>
										<div>
											<strong>{item.title || `#${item.id}`}</strong>{' '}
											<span className="mlbs-badge mlbs-mono">{item.type} · #{item.id}</span>
											{item.is_manual && (
												<span className="mlbs-badge is-ok" style={{ marginLeft: '6px' }}>
													Manual
												</span>
											)}
										</div>
										<div style={{ display: 'flex', gap: '6px' }}>
											<button
												type="button"
												className="mlbs-btn mlbs-btn-sm"
												disabled={busyId === item.id}
												onClick={() => saveRow(item, 'ai')}
											>
												{busyId === item.id ? '...' : t('Terjemahkan via AI', 'Translate via AI')}
											</button>
											<button
												type="button"
												className="mlbs-btn mlbs-btn-sm mlbs-btn-primary"
												disabled={busyId === item.id}
												onClick={() => saveRow(item, 'manual')}
											>
												{t('Simpan & Kunci', 'Save & Lock')}
											</button>
										</div>
									</div>

									<div className="mlbs-split">
										<div>
											<div style={{ fontSize: '11.5px', fontWeight: 600, color: 'var(--ui-ink-muted)', marginBottom: '4px' }}>
												{t('SEO Title Asli', 'Source SEO Title')}
											</div>
											<div className="mlbs-source-box">{item.source?.seo_title || '—'}</div>
										</div>
										<div>
											<div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '11.5px', fontWeight: 600, color: 'var(--ui-ink-muted)', marginBottom: '4px' }}>
												<span>SEO Title ({targetLocale})</span>
												<span className="mlbs-num" style={{ color: titleLen > 65 ? 'var(--ui-danger)' : 'var(--ui-accent)' }}>
													{titleLen} / 65
												</span>
											</div>
											<input
												type="text"
												className="mlbs-input"
												dir={isRtl ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												placeholder={t('Judul SEO terjemahan...', 'Translated SEO title...')}
												value={item.translated?.seo_title || ''}
												onChange={(e) => updateField(item.id, 'seo_title', e.target.value)}
											/>
										</div>
									</div>

									<div className="mlbs-split">
										<div>
											<div style={{ fontSize: '11.5px', fontWeight: 600, color: 'var(--ui-ink-muted)', marginBottom: '4px' }}>
												{t('Meta Deskripsi Asli', 'Source Meta Description')}
											</div>
											<div className="mlbs-source-box">{item.source?.meta_description || '—'}</div>
										</div>
										<div>
											<div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '11.5px', fontWeight: 600, color: 'var(--ui-ink-muted)', marginBottom: '4px' }}>
												<span>{t('Meta Deskripsi', 'Meta Description')} ({targetLocale})</span>
												<span className="mlbs-num" style={{ color: descLen > 160 ? 'var(--ui-danger)' : 'var(--ui-accent)' }}>
													{descLen} / 160
												</span>
											</div>
											<textarea
												className="mlbs-textarea"
												dir={isRtl ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												rows={2}
												placeholder={t('Deskripsi singkat untuk hasil pencarian Google...', 'Concise summary for Google search snippets...')}
												value={item.translated?.meta_description || ''}
												onChange={(e) => updateField(item.id, 'meta_description', e.target.value)}
											/>
										</div>
									</div>

									<div className="mlbs-split">
										<div>
											<div style={{ fontSize: '11.5px', fontWeight: 600, color: 'var(--ui-ink-muted)', marginBottom: '4px' }}>
												Focus Keyword ({t('Asli', 'Source')})
											</div>
											<div className="mlbs-source-box">{item.source?.focus_keyword || '—'}</div>
										</div>
										<div>
											<div style={{ fontSize: '11.5px', fontWeight: 600, color: 'var(--ui-ink-muted)', marginBottom: '4px' }}>
												Focus Keyword ({targetLocale})
											</div>
											<input
												type="text"
												className="mlbs-input"
												dir={isRtl ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												placeholder={t('Kata kunci fokus (opsional)...', 'Focus keyword (optional)...')}
												value={item.translated?.focus_keyword || ''}
												onChange={(e) => updateField(item.id, 'focus_keyword', e.target.value)}
											/>
										</div>
									</div>
								</div>
							);
						})}
					</div>
					{pages > 1 && (
						<div style={{ display: 'flex', gap: '8px', alignItems: 'center', marginTop: '12px', justifyContent: 'flex-end' }}>
							<button type="button" className="mlbs-btn mlbs-btn-sm" disabled={page <= 1} onClick={() => load(page - 1)}>
								‹ {t('Sebelumnya', 'Prev')}
							</button>
							<span className="mlbs-num" style={{ fontSize: '12.5px' }}>
								{page} / {pages}
							</span>
							<button type="button" className="mlbs-btn mlbs-btn-sm" disabled={page >= pages} onClick={() => load(page + 1)}>
								{t('Berikutnya', 'Next')} ›
							</button>
						</div>
					)}
				</>
			)}
		</div>
	);
}
