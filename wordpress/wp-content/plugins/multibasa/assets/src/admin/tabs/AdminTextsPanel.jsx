import { useEffect, useState } from '@wordpress/element';
import { RefreshCw, Save, SlidersHorizontal, Sparkles } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import { Badge } from '../components/arc/badge/badge';
import { Button } from '../components/arc/button/button';
import { EmptyState } from '../components/arc/empty-state/empty-state';
import { SearchField } from '../components/arc/search-field/search-field';
import { Skeleton } from '../components/arc/skeleton/skeleton';
import ui from '../styles/ArcPage.module.css';

export default function AdminTextsPanel({ targetLocale, catalog, uiLang = 'id', onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [loading, setLoading] = useState(true);
	const [items, setItems] = useState([]);
	const [drafts, setDrafts] = useState({});
	const [files, setFiles] = useState([]);
	const [search, setSearch] = useState('');
	const [page, setPage] = useState(1);
	const [totalPages, setTotalPages] = useState(1);
	const [total, setTotal] = useState(0);
	const [translatedCount, setTranslatedCount] = useState(0);
	const [savingKey, setSavingKey] = useState('');
	const [aiBusyKey, setAiBusyKey] = useState('');
	const [aiBatchBusy, setAiBatchBusy] = useState(false);

	const load = (nextPage = page, nextSearch = search) => {
		if (!targetLocale) return;
		setLoading(true);
		api.listAdminTexts({
			locale: targetLocale,
			search: nextSearch,
			page: String(nextPage),
			per_page: '50',
		})
			.then((res) => {
				const list = Array.isArray(res?.items) ? res.items : [];
				setItems(list);
				setFiles(Array.isArray(res?.files) ? res.files : []);
				setTotal(Number(res?.total || 0));
				setTranslatedCount(Number(res?.translated || 0));
				setPage(Number(res?.page || 1));
				setTotalPages(Number(res?.total_pages || 1));
				const nextDrafts = {};
				list.forEach((row) => {
					nextDrafts[row.field_key] = row.translated_text || '';
				});
				setDrafts(nextDrafts);
			})
			.catch((e) =>
				onNotify(
					e.message || t('Gagal memuat daftar opsi tema & plugin.', 'Failed to load theme & plugin options.'),
					'err'
				)
			)
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		setPage(1);
		load(1, search);
	}, [targetLocale]);

	const handleSearchSubmit = (e) => {
		if (e && e.preventDefault) e.preventDefault();
		setPage(1);
		load(1, search);
	};

	const handleSaveRow = (row) => {
		const fk = row.field_key;
		setSavingKey(fk);
		api.saveAdminText({
			field_key: fk,
			locale: targetLocale,
			translated_text: drafts[fk] ?? '',
		})
			.then((res) => {
				const nextTr = res?.translated_text || '';
				setDrafts((prev) => ({ ...prev, [fk]: nextTr }));
				setItems((prev) =>
					prev.map((it) =>
						it.field_key === fk
							? { ...it, translated_text: nextTr, status: nextTr ? 'translated' : 'untranslated', is_manual: Boolean(nextTr) }
							: it
					)
				);
				onNotify(
					nextTr
						? t(`Terjemahan "${row.label}" disimpan.`, `Saved translation for "${row.label}".`)
						: t(`Terjemahan "${row.label}" dihapus.`, `Cleared translation for "${row.label}".`),
					'ok'
				);
			})
			.catch((e) =>
				onNotify(e.message || t('Gagal menyimpan terjemahan opsi.', 'Failed to save option translation.'), 'err')
			)
			.finally(() => setSavingKey(''));
	};

	const handleAiRow = (row) => {
		const fk = row.field_key;
		setAiBusyKey(fk);
		api.aiTranslateAdminTexts({
			locale: targetLocale,
			field_keys: [fk],
			overwrite_manual: true,
		})
			.then((res) => {
				const tr = res?.items?.[fk];
				if (typeof tr === 'string' && tr) {
					setDrafts((prev) => ({ ...prev, [fk]: tr }));
					setItems((prev) =>
						prev.map((it) =>
							it.field_key === fk ? { ...it, translated_text: tr, status: 'translated' } : it
						)
					);
					onNotify(t(`"${row.label}" berhasil diterjemahkan AI.`, `AI translated "${row.label}".`), 'ok');
				} else if (Array.isArray(res?.errors) && res.errors.length) {
					onNotify(res.errors[0], 'err');
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal menerjemahkan opsi dengan AI.', 'AI translation failed.'), 'err'))
			.finally(() => setAiBusyKey(''));
	};

	const handleAiBatch = () => {
		setAiBatchBusy(true);
		api.aiTranslateAdminTexts({
			locale: targetLocale,
			overwrite_manual: false,
		})
			.then((res) => {
				const count = Number(res?.translated || 0);
				if (count > 0) {
					onNotify(
						t(
							`${count} opsi tema/plugin berhasil diterjemahkan dengan AI.`,
							`${count} theme/plugin options translated with AI.`
						),
						'ok'
					);
					load(page, search);
				} else if (Array.isArray(res?.errors) && res.errors.length) {
					onNotify(res.errors[0], 'err');
				} else {
					onNotify(
						t(
							'Semua opsi tema/plugin teks pada bahasa ini sudah diterjemahkan.',
							'All translatable theme/plugin options for this language are already translated.'
						),
						'ok'
					);
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal menjalankan terjemahan AI massal.', 'Batch AI translation failed.'), 'err'))
			.finally(() => setAiBatchBusy(false));
	};

	const localeLabel = catalog?.[targetLocale]?.native || targetLocale;

	return (
		<section className={ui.surfaceCard} aria-label={t('Opsi Tema & Plugin', 'Theme & Plugin Options')}>
			<div className={ui.toolbar} style={{ flexWrap: 'wrap', gap: '12px' }}>
				<div className={ui.toolbarGroup} style={{ flex: '1 1 320px' }}>
					<form onSubmit={handleSearchSubmit} style={{ display: 'flex', gap: '8px', alignItems: 'center', width: '100%', maxWidth: '520px' }}>
						<div style={{ flex: 1 }}>
							<SearchField
								value={search}
								onValueChange={(val) => setSearch(val)}
								placeholder={t('Cari nama tema, kunci opsi, atau teks...', 'Search theme, option key, or text...')}
								aria-label={t('Cari opsi tema & plugin', 'Search theme & plugin options')}
							/>
						</div>
						<Button type="submit" variant="secondary">
							{t('Cari', 'Search')}
						</Button>
					</form>
				</div>

				<div className={ui.toolbarGroup}>
					<Badge tone="neutral" size="sm">
						{translatedCount} / {total} {t('diterjemahkan', 'translated')}
					</Badge>
					<Button
						variant="primary"
						disabled={loading || aiBatchBusy || total === 0}
						loading={aiBatchBusy}
						onClick={handleAiBatch}
					>
						<Sparkles size={14} strokeWidth={1.75} aria-hidden="true" />
						{t('Terjemahkan dengan AI', 'Translate with AI')}
					</Button>
					<Button variant="secondary" disabled={loading} onClick={() => load(page, search)}>
						<RefreshCw size={14} strokeWidth={1.75} aria-hidden="true" />
						{t('Muat ulang', 'Refresh')}
					</Button>
				</div>
			</div>

			<p style={{ margin: '0 0 12px', fontSize: '12.5px', color: 'var(--ui-ink-muted, #64748b)' }}>
				{t(
					`Opsi tema & plugin dibaca otomatis dari file konfigurasi bahasa (wpml-config.xml) yang dibawa tema/plugin aktif. Terjemahan diterapkan pada tampilan ${localeLabel} tanpa mengubah nilai asli di database WordPress.`,
					`Theme & plugin options are discovered automatically from wpml-config.xml files shipped by active themes and plugins. Translations apply on ${localeLabel} frontend views without modifying canonical WordPress options.`
				)}
				{files.length > 0 && (
					<span>
						{' '}
						({files.map((f) => f.label).join(', ')})
					</span>
				)}
			</p>

			{loading ? (
				<div style={{ display: 'flex', flexDirection: 'column', gap: '10px', padding: '8px 0' }}>
					<Skeleton height={44} />
					<Skeleton height={44} />
					<Skeleton height={44} />
				</div>
			) : items.length === 0 ? (
				<div className={ui.emptyWrap}>
					<EmptyState
						icon={<SlidersHorizontal size={24} strokeWidth={1.75} />}
						title={t('Belum ada opsi tema/plugin terdeteksi', 'No theme/plugin options detected')}
						description={
							search
								? t(
										'Tidak ada opsi yang cocok dengan pencarian Anda. Coba kata kunci lain.',
										'No options matched your search query. Try another keyword.'
									)
								: t(
										'Tema atau plugin aktif belum memiliki nilai teks pada wpml-config.xml (admin-texts), atau pengaturan Customizer masih kosong.',
										'Active themes or plugins do not currently expose non-empty text options via wpml-config.xml (admin-texts).'
									)
						}
					/>
				</div>
			) : (
				<>
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th style={{ width: '24%' }}>{t('Sumber Opsi', 'Option Key')}</th>
									<th style={{ width: '30%' }}>{t('Teks Asli', 'Source Text')}</th>
									<th style={{ width: '34%' }}>{t(`Terjemahan (${localeLabel})`, `Translation (${localeLabel})`)}</th>
									<th style={{ width: '12%', textAlign: 'right' }}>{t('Aksi', 'Actions')}</th>
								</tr>
							</thead>
							<tbody>
								{items.map((row) => {
									const isMultiline = row.is_html || String(row.source_text || '').length > 90 || String(row.source_text || '').includes('\n');
									const draftVal = drafts[row.field_key] ?? '';
									const isDirty = draftVal !== (row.translated_text || '');
									return (
										<tr key={row.field_key}>
											<td style={{ verticalAlign: 'top' }}>
												<div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px', alignItems: 'center', marginBottom: '4px' }}>
													<Badge tone="neutral" size="sm">{row.group}</Badge>
													{row.is_html && <Badge tone="info" size="sm">HTML</Badge>}
													{row.is_url && <Badge tone="warning" size="sm">URL</Badge>}
												</div>
												<div className="mlbs-mono" style={{ fontSize: '11.5px', color: 'var(--ui-ink-muted, #64748b)', wordBreak: 'break-word' }}>
													{row.key_name}
												</div>
											</td>
											<td style={{ verticalAlign: 'top' }}>
												<div
													style={{
														fontSize: '13px',
														lineHeight: 1.5,
														wordBreak: 'break-word',
														whiteSpace: isMultiline ? 'pre-wrap' : 'normal',
														maxHeight: '120px',
														overflowY: 'auto',
													}}
												>
													{row.source_text}
												</div>
											</td>
											<td style={{ verticalAlign: 'top' }}>
												{isMultiline ? (
													<textarea
														className="mlbs-textarea"
														rows={3}
														style={{ width: '100%', maxWidth: '520px', minHeight: '72px' }}
														value={draftVal}
														placeholder={t('Ketik terjemahan opsi...', 'Type option translation...')}
														onChange={(e) =>
															setDrafts((prev) => ({ ...prev, [row.field_key]: e.target.value }))
														}
													/>
												) : (
													<input
														type="text"
														className="mlbs-input"
														style={{ width: '100%', maxWidth: '520px', height: '40px' }}
														value={draftVal}
														placeholder={t('Ketik terjemahan opsi...', 'Type option translation...')}
														onChange={(e) =>
															setDrafts((prev) => ({ ...prev, [row.field_key]: e.target.value }))
														}
													/>
												)}
											</td>
											<td style={{ verticalAlign: 'top', textAlign: 'right' }}>
												<div style={{ display: 'inline-flex', gap: '6px', justifyContent: 'flex-end' }}>
													<Button
														variant={isDirty ? 'primary' : 'secondary'}
														size="sm"
														loading={savingKey === row.field_key}
														disabled={savingKey === row.field_key || aiBusyKey === row.field_key}
														onClick={() => handleSaveRow(row)}
													>
														<Save size={13} strokeWidth={1.75} aria-hidden="true" />
														{t('Simpan', 'Save')}
													</Button>
													{!row.is_url && (
														<Button
															variant="ghost"
															size="sm"
															loading={aiBusyKey === row.field_key}
															disabled={savingKey === row.field_key || aiBusyKey === row.field_key}
															title={t('Terjemahkan baris ini dengan AI', 'Translate this option with AI')}
															onClick={() => handleAiRow(row)}
														>
															<Sparkles size={13} strokeWidth={1.75} aria-hidden="true" />
														</Button>
													)}
												</div>
											</td>
										</tr>
									);
								})}
							</tbody>
						</table>
					</div>

					{totalPages > 1 && (
						<div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginTop: '14px' }}>
							<span style={{ fontSize: '12.5px', color: 'var(--ui-ink-muted, #64748b)' }}>
								{t(`Halaman ${page} dari ${totalPages}`, `Page ${page} of ${totalPages}`)}
							</span>
							<div style={{ display: 'flex', gap: '8px' }}>
								<Button
									variant="secondary"
									size="sm"
									disabled={page <= 1}
									onClick={() => load(page - 1, search)}
								>
									{t('Sebelumnya', 'Previous')}
								</Button>
								<Button
									variant="secondary"
									size="sm"
									disabled={page >= totalPages}
									onClick={() => load(page + 1, search)}
								>
									{t('Berikutnya', 'Next')}
								</Button>
							</div>
						</div>
					)}
				</>
			)}
		</section>
	);
}
