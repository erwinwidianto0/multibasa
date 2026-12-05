import { useEffect, useState } from '@wordpress/element';
import { ExternalLink, FileText, Globe, Sparkles } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import { Badge } from '../components/arc/badge/badge';
import { Button } from '../components/arc/button/button';
import { EmptyState } from '../components/arc/empty-state/empty-state';
import SegmentedControl from '../components/arc/segmented-control/segmented-control';
import { Skeleton } from '../components/arc/skeleton/skeleton';
import ui from '../styles/ArcPage.module.css';
import { ImportExportPanel, MenusMediaPanel, VisualStringsPanel } from './ContentExtraPanels';

export default function ContentManagerTab({
	settings,
	catalog,
	uiLang = 'id',
	canManage = true,
	onNotify,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const targets = settings.target_locales || [];
	const [mode, setMode] = useState('posts'); // posts | taxonomies | menus | visual | io
	const [postType, setPostType] = useState('post');
	const [targetLocale, setTargetLocale] = useState(targets[0] || 'en_US');
	const [transStatus, setTransStatus] = useState('all');
	const [search, setSearch] = useState('');
	const [page, setPage] = useState(1);
	const [pages, setPages] = useState(1);
	const [total, setTotal] = useState(0);
	const [posts, setPosts] = useState([]);
	const [postTypes, setPostTypes] = useState(['post', 'page']);
	const [taxonomies, setTaxonomies] = useState([
		{ slug: 'category', label: 'Categories' },
		{ slug: 'post_tag', label: 'Tags' },
	]);
	const [itemKind, setItemKind] = useState('post');
	const [loading, setLoading] = useState(false);
	const [busyId, setBusyId] = useState(0);

	// Taxonomies & Site Identity state
	const [taxList, setTaxList] = useState(['category', 'post_tag']);
	const [taxonomy, setTaxonomy] = useState('category');
	const [terms, setTerms] = useState([]);
	const [siteData, setSiteData] = useState({
		source_blogname: '',
		source_blogdescription: '',
		blogname: '',
		blogdescription: '',
	});
	const [busySite, setBusySite] = useState(false);

	// Side-by-side manual edit modals
	const [editorData, setEditorData] = useState(null);
	const [itemEditorData, setItemEditorData] = useState(null);
	const [savingEdit, setSavingEdit] = useState(false);

	const loadPosts = (targetPage = page) => {
		setLoading(true);
		api.listPosts({
			post_type: postType,
			search,
			page: String(targetPage),
			trans_status: transStatus,
			locale: targetLocale,
		})
			.then((res) => {
				setPosts(res.items || []);
				setPage(Number(res.page || 1));
				setPages(Number(res.pages || 1));
				setTotal(Number(res.total || 0));
				if (res.post_types?.length) setPostTypes(res.post_types);
				if (res.taxonomies?.length) setTaxonomies(res.taxonomies);
				setItemKind(res.item_kind || 'post');
			})
			.catch((e) => onNotify(e.message || t('Gagal memuat daftar konten.', 'Failed to load content list.'), 'err'))
			.finally(() => setLoading(false));
	};

	const loadTaxonomies = () => {
		setLoading(true);
		api.listTaxonomies({ taxonomy, locale: targetLocale })
			.then((res) => {
				if (res.taxonomies?.length) setTaxList(res.taxonomies);
				setTerms(res.terms || []);
				if (res.site) setSiteData(res.site);
			})
			.catch((e) => onNotify(e.message || t('Gagal memuat taksonomi & identitas situs.', 'Failed to load taxonomies & site identity.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		if (mode === 'posts') {
			loadPosts(1);
		} else if (mode === 'taxonomies') {
			loadTaxonomies();
		}
	}, [mode, postType, transStatus, taxonomy, targetLocale]);

	const translateOnePost = (postId) => {
		if (!targetLocale) {
			onNotify(t('Pilih bahasa target terlebih dahulu.', 'Please select a target language first.'), 'err');
			return;
		}
		setBusyId(postId);
		api.translatePost(postId, targetLocale, false)
			.then((res) => {
				if (res?.ok) {
					onNotify(t(`Konten #${postId} berhasil diterjemahkan (${targetLocale}).`, `Item #${postId} translated (${targetLocale}).`));
					loadPosts(page);
				} else {
					onNotify(res?.message || t('Gagal menerjemahkan konten.', 'Failed to translate item.'), 'err');
				}
			})
			.catch((e) => onNotify(e.message || t('Gagal menerjemahkan konten.', 'Failed to translate item.'), 'err'))
			.finally(() => setBusyId(0));
	};

	const toggleExcludePost = (item) => {
		const nextExcluded = !item.excluded;
		api.savePostExclusion(item.id, nextExcluded)
			.then(() => {
				setPosts((prev) => prev.map((p) => (p.id === item.id ? { ...p, excluded: nextExcluded } : p)));
				onNotify(
					nextExcluded
						? t('Konten dikecualikan dari terjemahan.', 'Item excluded from translation.')
						: t('Konten kembali disertakan untuk terjemahan.', 'Item re-included for translation.')
				);
			})
			.catch((e) => onNotify(e.message || t('Gagal memperbarui status pengecualian.', 'Failed to update exclusion.'), 'err'));
	};

	const runTranslateSite = () => {
		setBusySite(true);
		api.translateSite(targetLocale, false)
			.then((res) => {
				onNotify(res.message || t('Identitas situs & widget berhasil diterjemahkan.', 'Site identity & widgets translated.'));
				loadTaxonomies();
			})
			.catch((e) => onNotify(e.message || t('Gagal menerjemahkan identitas situs.', 'Failed to translate site identity.'), 'err'))
			.finally(() => setBusySite(false));
	};

	const runSaveSiteManual = () => {
		setBusySite(true);
		api.saveManualSiteIdentity(targetLocale, siteData.blogname, siteData.blogdescription)
			.then(() => onNotify(t('Judul & slogan situs tersimpan dan dikunci manual.', 'Site title & tagline saved and locked manually.')))
			.catch((e) => onNotify(e.message || t('Gagal menyimpan identitas situs.', 'Failed to save site identity.'), 'err'))
			.finally(() => setBusySite(false));
	};

	const openEditor = (item) => {
		const kind = item?.item_kind || itemKind || 'post';
		if (kind === 'post') {
			api.getPostTranslations(item.id, targetLocale)
				.then((data) => setEditorData(data))
				.catch((e) => onNotify(e.message || t('Gagal membuka editor.', 'Failed to open editor.'), 'err'));
			return;
		}
		api.getItemTranslations(kind, item.id, targetLocale)
			.then((data) => setItemEditorData({ ...data, item_title: item.title || String(item.id) }))
			.catch((e) => onNotify(e.message || t('Gagal membuka editor.', 'Failed to open editor.'), 'err'));
	};

	const savePostManualEdit = () => {
		if (!editorData) return;
		setSavingEdit(true);
		const elEdits = {};
		if (Array.isArray(editorData.elementor_fields)) {
			editorData.elementor_fields.forEach((f) => {
				if (f.path) elEdits[f.path] = f.translated || '';
			});
		}
		api.saveManualPostTranslation(editorData.post_id, editorData.locale, editorData.translations || {}, elEdits)
			.then(() => {
				onNotify(t('Terjemahan manual tersimpan dan dikunci dari penimpaan AI.', 'Manual translation saved and locked from AI overwrite.'));
				setEditorData(null);
				loadPosts(page);
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan edit manual.', 'Failed to save manual edit.'), 'err'))
			.finally(() => setSavingEdit(false));
	};

	const saveItemManualEdit = () => {
		if (!itemEditorData) return;
		setSavingEdit(true);
		api.saveItemTranslations({
			item_kind: itemEditorData.item_kind,
			item_id: itemEditorData.item_id,
			locale: itemEditorData.locale,
			fields: itemEditorData.fields || [],
		})
			.then(() => {
				onNotify(t('Edit manual tersimpan dan terkunci dari penimpaan AI.', 'Manual edit saved and locked from AI overwrite.'));
				setItemEditorData(null);
				if (mode === 'posts') loadPosts(page);
				else if (mode === 'taxonomies') loadTaxonomies();
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan edit manual.', 'Failed to save manual edit.'), 'err'))
			.finally(() => setSavingEdit(false));
	};

	const renderStatusBadge = (st) => {
		if (st === 'manual') {
			return <Badge tone="success" size="sm" dot>{t('Manual', 'Manual')}</Badge>;
		}
		if (st === 'translated') {
			return <Badge tone="info" size="sm" dot>{t('Diterjemahkan', 'Translated')}</Badge>;
		}
		if (st === 'outdated') {
			return <Badge tone="warning" size="sm" dot>{t('Perlu update', 'Outdated')}</Badge>;
		}
		return <Badge tone="neutral" size="sm">{t('Belum', 'Untranslated')}</Badge>;
	};

	const modeOptions = [
		{ value: 'posts', label: t('Konten & CPT', 'Content & CPTs') },
		{ value: 'taxonomies', label: t('Situs & Taksonomi', 'Site & Taxonomies') },
		{ value: 'menus', label: t('Menu & Media', 'Menus & Media') },
		{ value: 'visual', label: t('String Visual', 'Visual Strings') },
		...(canManage ? [{ value: 'io', label: t('Ekspor / Impor', 'Export / Import') }] : []),
	];

	if (targets.length === 0) {
		return (
			<div className={ui.page}>
				<header className={ui.header}>
					<div className={ui.headingGroup}>
						<h2 className={ui.title}>{t('Terjemahan konten', 'Content translations')}</h2>
					</div>
				</header>
				<section className={ui.surfaceCard}>
					<div className={ui.emptyWrap}>
						<EmptyState
							icon={<Globe size={24} strokeWidth={1.75} />}
							title={t('Belum ada bahasa target', 'No target languages configured')}
							description={t(
								'Tambahkan bahasa target di tab Bahasa & URL terlebih dahulu sebelum menerjemahkan konten.',
								'Add target languages under Languages & URLs before translating content.'
							)}
						/>
					</div>
				</section>
			</div>
		);
	}

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Terjemahan konten', 'Content translations')}</h2>
					<p className={ui.subtitle}>
						{t(
							'Terjemahkan artikel, halaman, CPT, menu, widget, taksonomi, dan string visual secara instan memakai API AI Anda atau edit manual side-by-side.',
							'Translate posts, pages, CPTs, menus, widgets, taxonomies, and visual strings directly with your BYOK AI key or side-by-side manual editing.'
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					<select
						className={ui.select}
						aria-label={t('Pilih bahasa target', 'Select target language')}
						value={targetLocale}
						onChange={(e) => setTargetLocale(e.target.value)}
					>
						{targets.map((loc) => (
							<option key={loc} value={loc}>
								{catalog?.[loc]?.native || loc} ({loc})
							</option>
						))}
					</select>
				</div>
			</header>

			<div style={{ marginBottom: '4px' }}>
				<SegmentedControl
					label={t('Cakupan konten', 'Content scope')}
					options={modeOptions}
					value={mode}
					onValueChange={setMode}
				/>
			</div>

			{mode === 'posts' && (
				<section className={ui.surfaceCard} aria-label={t('Daftar konten WordPress', 'WordPress content list')}>
					<div className={ui.surfaceBody} style={{ display: 'flex', flexWrap: 'wrap', gap: '10px', alignItems: 'center' }}>
						<select
							className={ui.select}
							style={{ maxWidth: '210px' }}
							value={postType}
							onChange={(e) => setPostType(e.target.value)}
						>
							<optgroup label={t('Tipe Konten (Post / Page / CPT)', 'Post Types')}>
								{postTypes.map((pt) => (
									<option key={pt} value={pt}>
										{pt}
									</option>
								))}
							</optgroup>
							<optgroup label={t('Taksonomi', 'Taxonomies')}>
								{taxonomies.map((tx) => (
									<option key={tx.slug} value={`tax:${tx.slug}`}>
										{tx.label}
									</option>
								))}
							</optgroup>
							<optgroup label={t('Lainnya', 'Other')}>
								<option value="comments">{t('Komentar Disetujui', 'Approved Comments')}</option>
								<option value="users">{t('Biografi Penulis (Users)', 'Author Biographies (Users)')}</option>
								<option value="archives">{t('Judul Arsip CPT', 'CPT Archive Titles')}</option>
							</optgroup>
						</select>

						<select
							className={ui.select}
							style={{ maxWidth: '170px' }}
							value={transStatus}
							onChange={(e) => setTransStatus(e.target.value)}
						>
							<option value="all">{t('Semua status', 'All statuses')}</option>
							<option value="untranslated">{t('Belum diterjemahkan', 'Untranslated')}</option>
							<option value="translated">{t('Sudah diterjemahkan', 'Translated')}</option>
							<option value="manual">{t('Edit manual', 'Manual')}</option>
							<option value="outdated">{t('Perlu diperbarui', 'Outdated')}</option>
						</select>

						<input
							type="search"
							className="mlbs-input"
							style={{ maxWidth: '240px' }}
							placeholder={t('Cari judul konten...', 'Search title...')}
							value={search}
							onChange={(e) => setSearch(e.target.value)}
							onKeyDown={(e) => {
								if (e.key === 'Enter') loadPosts(1);
							}}
						/>
						<Button variant="secondary" size="sm" onClick={() => loadPosts(1)}>
							{t('Cari', 'Search')}
						</Button>
						<span className={ui.surfaceMeta} style={{ marginLeft: 'auto' }}>
							{total} {t('item', 'items')}
						</span>
					</div>

					{loading ? (
						<div className={ui.skeletonBody}>
							<Skeleton lines={5} label={t('Memuat daftar konten', 'Loading content')} />
						</div>
					) : posts.length === 0 ? (
						<div className={ui.emptyWrap}>
							<EmptyState
								icon={<FileText size={24} strokeWidth={1.75} />}
								title={t('Tidak ada konten ditemukan', 'No content found')}
								description={t('Coba ubah filter status atau kata kunci pencarian.', 'Try changing the status filter or search keyword.')}
							/>
						</div>
					) : (
						<div className="mlbs-table-wrap">
							<table className="mlbs-table">
								<thead>
									<tr>
										<th style={{ width: '44%' }}>{t('Konten', 'Content')}</th>
										<th style={{ width: '20%' }}>{t('Status', 'Status')}</th>
										<th style={{ width: '36%' }}>{t('Aksi', 'Actions')}</th>
									</tr>
								</thead>
								<tbody>
									{posts.map((item) => {
										const st = item.locales?.[targetLocale]?.status || 'untranslated';
										const isPost = (item.item_kind || itemKind) === 'post';
										return (
											<tr key={`${itemKind}-${item.id}`}>
												<td>
													<strong>{item.title || `#${item.id}`}</strong>
													{item.subtitle && (
														<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)', marginTop: '2px' }}>
															{item.subtitle}
														</div>
													)}
													{item.excluded && (
														<span style={{ marginLeft: '6px' }}>
															<Badge tone="warning" size="sm">{t('Dikecualikan', 'Excluded')}</Badge>
														</span>
													)}
												</td>
												<td>{renderStatusBadge(st)}</td>
												<td>
													<div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px', alignItems: 'center' }}>
														{isPost && (
															<Button
																size="sm"
																loading={busyId === item.id}
																disabled={item.excluded}
																onClick={() => translateOnePost(item.id)}
															>
																<Sparkles size={13} strokeWidth={1.75} aria-hidden="true" />
																{t('Terjemahkan AI', 'AI Translate')}
															</Button>
														)}
														<Button variant="secondary" size="sm" onClick={() => openEditor(item)}>
															{t('Edit Manual', 'Manual Edit')}
														</Button>
														{isPost && item.live_editor_url && !item.excluded && (
															<a
																href={item.live_editor_url}
																target="_blank"
																rel="noopener noreferrer"
																className="mlbs-btn mlbs-btn-sm"
																style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', textDecoration: 'none' }}
															>
																<span>{t('Visual', 'Visual')}</span>
																<ExternalLink size={12} strokeWidth={1.75} aria-hidden="true" />
															</a>
														)}
														{isPost && (
															<Button variant="ghost" size="sm" onClick={() => toggleExcludePost(item)}>
																{item.excluded ? t('Sertakan', 'Include') : t('Kecualikan', 'Exclude')}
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
					)}

					{pages > 1 && (
						<div className={ui.surfaceFooter}>
							<span className={ui.surfaceMeta}>
								{t(`Halaman ${page} dari ${pages}`, `Page ${page} of ${pages}`)}
							</span>
							<div style={{ display: 'flex', gap: '8px' }}>
								<Button variant="secondary" size="sm" disabled={page <= 1} onClick={() => loadPosts(page - 1)}>
									{t('Sebelumnya', 'Previous')}
								</Button>
								<Button variant="secondary" size="sm" disabled={page >= pages} onClick={() => loadPosts(page + 1)}>
									{t('Berikutnya', 'Next')}
								</Button>
							</div>
						</div>
					)}
				</section>
			)}

			{mode === 'taxonomies' && (
				<div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
					<section className={ui.surfaceCard} aria-label={t('Identitas situs dan widget', 'Site identity and widgets')}>
						<div className={ui.surfaceHead}>
							<div className={ui.surfaceTitleGroup}>
								<h3 className={ui.surfaceTitle}>{t('Identitas situs & widget', 'Site identity & widgets')}</h3>
								<p className={ui.surfaceMeta}>
									{t('Terjemahkan judul situs, slogan (tagline), dan widget klasik/blok.', 'Translate site title, tagline, and classic/block widgets.')}
								</p>
							</div>
							<Button size="sm" loading={busySite} onClick={runTranslateSite}>
								<Sparkles size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Terjemahkan AI Situs & Widget', 'AI Translate Site & Widgets')}
							</Button>
						</div>
						<div className={ui.rowList}>
							<div className={ui.settingRow}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>{t('Judul Situs (Site Title)', 'Site Title')}</span>
									<p className={ui.settingHint}>{siteData.source_blogname || '-'}</p>
								</div>
								<div className={ui.settingControl} style={{ width: '100%' }}>
									<input
										type="text"
										className="mlbs-input"
										value={siteData.blogname || ''}
										onChange={(e) => setSiteData((prev) => ({ ...prev, blogname: e.target.value }))}
									/>
								</div>
							</div>
							<div className={ui.settingRow}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>{t('Slogan Situs (Tagline)', 'Tagline')}</span>
									<p className={ui.settingHint}>{siteData.source_blogdescription || '-'}</p>
								</div>
								<div className={ui.settingControl} style={{ width: '100%' }}>
									<input
										type="text"
										className="mlbs-input"
										value={siteData.blogdescription || ''}
										onChange={(e) => setSiteData((prev) => ({ ...prev, blogdescription: e.target.value }))}
									/>
								</div>
							</div>
						</div>
						<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
							<Button variant="secondary" size="sm" loading={busySite} onClick={runSaveSiteManual}>
								{t('Simpan manual identitas situs', 'Save manual site identity')}
							</Button>
						</div>
					</section>

					<section className={ui.surfaceCard} aria-label={t('Kategori dan tag', 'Categories and tags')}>
						<div className={ui.surfaceHead}>
							<div className={ui.surfaceTitleGroup}>
								<h3 className={ui.surfaceTitle}>{t('Taksonomi (Kategori & Tag)', 'Taxonomies (Categories & Tags)')}</h3>
							</div>
							<select className={ui.select} value={taxonomy} onChange={(e) => setTaxonomy(e.target.value)}>
								{taxList.map((tx) => (
									<option key={tx} value={tx}>
										{tx}
									</option>
								))}
							</select>
						</div>
						{loading ? (
							<div className={ui.skeletonBody}>
								<Skeleton lines={4} label={t('Memuat taksonomi', 'Loading taxonomies')} />
							</div>
						) : terms.length === 0 ? (
							<div className={ui.emptyWrap}>
								<EmptyState
									icon={<FileText size={22} strokeWidth={1.75} />}
									title={t('Belum ada istilah', 'No terms found')}
									description={t('Tambahkan kategori atau tag di WordPress terlebih dahulu.', 'Add categories or tags in WordPress first.')}
								/>
							</div>
						) : (
							<div className="mlbs-table-wrap">
								<table className="mlbs-table">
									<thead>
										<tr>
											<th>{t('Istilah', 'Term')}</th>
											<th>{t('Status', 'Status')}</th>
											<th>{t('Aksi', 'Action')}</th>
										</tr>
									</thead>
									<tbody>
										{terms.map((term) => (
											<tr key={term.id}>
												<td>
													<strong>{term.name}</strong>
													<span className={ui.surfaceMeta} style={{ marginLeft: '8px' }}>
														({term.count})
													</span>
												</td>
												<td>{renderStatusBadge(term.locales?.[targetLocale]?.status || 'untranslated')}</td>
												<td>
													<Button
														variant="secondary"
														size="sm"
														onClick={() => openEditor({ id: term.id, title: term.name, item_kind: 'term' })}
													>
														{t('Edit Manual', 'Manual Edit')}
													</Button>
												</td>
											</tr>
										))}
									</tbody>
								</table>
							</div>
						)}
					</section>
				</div>
			)}

			{mode === 'menus' && (
				<MenusMediaPanel targetLocale={targetLocale} catalog={catalog} uiLang={uiLang} onNotify={onNotify} />
			)}

			{mode === 'visual' && (
				<VisualStringsPanel targetLocale={targetLocale} catalog={catalog} uiLang={uiLang} onNotify={onNotify} />
			)}

			{canManage && mode === 'io' && (
				<ImportExportPanel
					targetLocale={targetLocale}
					targets={targets}
					catalog={catalog}
					uiLang={uiLang}
					onNotify={onNotify}
				/>
			)}

			{editorData && (
				<div className="mlbs-modal-backdrop" role="dialog" aria-modal="true">
					<div className="mlbs-modal" style={{ maxWidth: '860px', width: '94vw' }}>
						<div className="mlbs-modal-head">
							<h3>
								{t('Editor Manual Side-by-Side', 'Side-by-Side Manual Editor')} (#{editorData.post_id} · {editorData.locale})
							</h3>
							<Button variant="ghost" size="sm" onClick={() => setEditorData(null)}>
								{t('Tutup', 'Close')}
							</Button>
						</div>
						<div className="mlbs-modal-body" style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
							<div>
								<label className="mlbs-label">{t('Judul', 'Title')}</label>
								<div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
									<input type="text" className="mlbs-input" value={editorData.source?.post_title || ''} readOnly />
									<input
										type="text"
										className="mlbs-input"
										value={editorData.translations?.post_title || ''}
										onChange={(e) =>
											setEditorData((prev) => ({
												...prev,
												translations: { ...prev.translations, post_title: e.target.value },
											}))
										}
									/>
								</div>
							</div>
							<div>
								<label className="mlbs-label">{t('Ringkasan (Excerpt)', 'Excerpt')}</label>
								<div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
									<textarea className="mlbs-textarea" rows={3} value={editorData.source?.post_excerpt || ''} readOnly />
									<textarea
										className="mlbs-textarea"
										rows={3}
										value={editorData.translations?.post_excerpt || ''}
										onChange={(e) =>
											setEditorData((prev) => ({
												...prev,
												translations: { ...prev.translations, post_excerpt: e.target.value },
											}))
										}
									/>
								</div>
							</div>
							<div>
								<label className="mlbs-label">{t('Konten', 'Content')}</label>
								<div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
									<textarea className="mlbs-textarea" rows={8} value={editorData.source?.post_content || ''} readOnly />
									<textarea
										className="mlbs-textarea"
										rows={8}
										value={editorData.translations?.post_content || ''}
										onChange={(e) =>
											setEditorData((prev) => ({
												...prev,
												translations: { ...prev.translations, post_content: e.target.value },
											}))
										}
									/>
								</div>
							</div>
						</div>
						<div className="mlbs-modal-foot">
							<Button variant="secondary" onClick={() => setEditorData(null)}>
								{t('Batal', 'Cancel')}
							</Button>
							<Button loading={savingEdit} onClick={savePostManualEdit}>
								{t('Simpan & Kunci Manual', 'Save & Lock Manual')}
							</Button>
						</div>
					</div>
				</div>
			)}

			{itemEditorData && (
				<div className="mlbs-modal-backdrop" role="dialog" aria-modal="true">
					<div className="mlbs-modal" style={{ maxWidth: '780px', width: '94vw' }}>
						<div className="mlbs-modal-head">
							<h3>
								{t('Edit Terjemahan Manual', 'Edit Manual Translation')}: {itemEditorData.item_title} ({itemEditorData.locale})
							</h3>
							<Button variant="ghost" size="sm" onClick={() => setItemEditorData(null)}>
								{t('Tutup', 'Close')}
							</Button>
						</div>
						<div className="mlbs-modal-body" style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
							{(itemEditorData.fields || []).map((f, idx) => (
								<div key={f.key}>
									<label className="mlbs-label">{f.label}</label>
									<div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '10px' }}>
										{f.multiline ? (
											<>
												<textarea className="mlbs-textarea" rows={4} value={f.source || ''} readOnly />
												<textarea
													className="mlbs-textarea"
													rows={4}
													value={f.translated || ''}
													onChange={(e) => {
														const val = e.target.value;
														setItemEditorData((prev) => ({
															...prev,
															fields: prev.fields.map((it, i) => (i === idx ? { ...it, translated: val } : it)),
														}));
													}}
												/>
											</>
										) : (
											<>
												<input type="text" className="mlbs-input" value={f.source || ''} readOnly />
												<input
													type="text"
													className="mlbs-input"
													value={f.translated || ''}
													onChange={(e) => {
														const val = e.target.value;
														setItemEditorData((prev) => ({
															...prev,
															fields: prev.fields.map((it, i) => (i === idx ? { ...it, translated: val } : it)),
														}));
													}}
												/>
											</>
										)}
									</div>
								</div>
							))}
						</div>
						<div className="mlbs-modal-foot">
							<Button variant="secondary" onClick={() => setItemEditorData(null)}>
								{t('Batal', 'Cancel')}
							</Button>
							<Button loading={savingEdit} onClick={saveItemManualEdit}>
								{t('Simpan & Kunci Manual', 'Save & Lock Manual')}
							</Button>
						</div>
					</div>
				</div>
			)}
		</div>
	);
}
