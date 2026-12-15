import { useEffect, useState } from '@wordpress/element';
import { ExternalLink, FileText, Globe, Square, Zap } from 'lucide-react';
import { api } from '../api/proClient';
import { pickText } from '../../../../multibasa/assets/src/admin/i18n/ui';
import { Badge } from '../../../../multibasa/assets/src/admin/components/arc/badge/badge';
import { Button } from '../../../../multibasa/assets/src/admin/components/arc/button/button';
import { EmptyState } from '../../../../multibasa/assets/src/admin/components/arc/empty-state/empty-state';
import SegmentedControl from '../../../../multibasa/assets/src/admin/components/arc/segmented-control/segmented-control';
import { Skeleton } from '../../../../multibasa/assets/src/admin/components/arc/skeleton/skeleton';
import { Switch } from '../../../../multibasa/assets/src/admin/components/arc/switch/switch';
import ui from '../../../../multibasa/assets/src/admin/styles/ArcPage.module.css';

export default function BulkTranslateTab({
	settings,
	catalog,
	uiLang = 'id',
	canManage = true,
	jobCompletedTick = 0,
	fullSiteRunning = false,
	onStartFullSiteAll,
	onStopFullSiteAll,
	onTrackJob,
	onLocalProgress,
	onSettingsUpdated,
	onNotify,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const targets = settings.target_locales || [];
	const [mode, setMode] = useState('posts'); // posts | taxonomies
	const [postType, setPostType] = useState('post');
	const [targetLocale, setTargetLocale] = useState(targets[0] || 'en_US');
	const [transStatus, setTransStatus] = useState('all');
	const [wcCat, setWcCat] = useState('');
	const [wcStock, setWcStock] = useState('');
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
	const [currentJobType, setCurrentJobType] = useState('posts');
	const [productCategories, setProductCategories] = useState([]);
	const [selected, setSelected] = useState([]);
	const [loading, setLoading] = useState(false);

	// Taxonomies & Site Identity state
	const [taxList, setTaxList] = useState(['category', 'post_tag']);
	const [taxonomy, setTaxonomy] = useState('category');
	const [terms, setTerms] = useState([]);
	const [selectedTerms, setSelectedTerms] = useState([]);
	const [siteData, setSiteData] = useState({
		source_blogname: '',
		source_blogdescription: '',
		blogname: '',
		blogdescription: '',
	});
	const [busySite, setBusySite] = useState(false);

	// Side-by-side manual edit modals (post + unified non-post items: term/comment/user/archive)
	const [editorData, setEditorData] = useState(null);
	const [itemEditorData, setItemEditorData] = useState(null);
	const [savingEdit, setSavingEdit] = useState(false);

	// Auto-Translate on Publish / Update state (opt-in)
	const [autoForm, setAutoForm] = useState({
		auto_translate_on_publish: Boolean(settings.auto_translate_on_publish),
		auto_translate_on_update: Boolean(settings.auto_translate_on_update),
		auto_translate_post_types: Array.isArray(settings.auto_translate_post_types)
			? settings.auto_translate_post_types
			: ['post', 'page', 'product'],
	});
	const [savingAuto, setSavingAuto] = useState(false);

	const toggleAutoPostType = (pt) => {
		setAutoForm((prev) => ({
			...prev,
			auto_translate_post_types: prev.auto_translate_post_types.includes(pt)
				? prev.auto_translate_post_types.filter((x) => x !== pt)
				: [...prev.auto_translate_post_types, pt],
		}));
	};

	const saveAutoTranslate = (override = null) => {
		const next = override || autoForm;
		setSavingAuto(true);
		api.saveSettings(next)
			.then((res) => {
				if (res?.settings) {
					onSettingsUpdated?.(res.settings);
				}
				onNotify(t('Pengaturan otomatisasi terjemahan tersimpan.', 'Auto-translate settings saved.'));
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan otomatisasi.', 'Failed to save automation.'), 'err'))
			.finally(() => setSavingAuto(false));
	};

	// Auto Translate ALL scope checklist modal
	const [allModalOpen, setAllModalOpen] = useState(false);
	const [allInventory, setAllInventory] = useState(null);
	const [allInventoryLoading, setAllInventoryLoading] = useState(false);
	const [allLangMode, setAllLangMode] = useState('all'); // all | current
	const [allOnlyUntranslated, setAllOnlyUntranslated] = useState(true);
	const [allIncludeDrafts, setAllIncludeDrafts] = useState(false);
	const [allOverwriteManual, setAllOverwriteManual] = useState(false);
	const [allScopes, setAllScopes] = useState({
		content: true,
		templates: true,
		slugs: true,
		seo: true,
		menusMedia: true,
		termsSite: true,
		optionsGettext: true,
	});

	const fetchAllInventory = (incDrafts = allIncludeDrafts) => {
		setAllInventoryLoading(true);
		api.getWizardInventory({ includeDrafts: Boolean(incDrafts) })
			.then((res) => setAllInventory(res || null))
			.catch(() => {})
			.finally(() => setAllInventoryLoading(false));
	};

	const openAllModal = (forcedLocale = '') => {
		const loc = typeof forcedLocale === 'string' ? forcedLocale : '';
		if (loc && targets.includes(loc)) {
			setTargetLocale(loc);
			setAllLangMode('current');
		}
		setAllModalOpen(true);
		fetchAllInventory(allIncludeDrafts);
	};

	useEffect(() => {
		const handleOpenEvent = (ev) => {
			if (!canManage || fullSiteRunning) return;
			const loc = ev?.detail?.locale || '';
			window.__mlbsPendingTranslateAll = null;
			openAllModal(loc);
		};
		window.addEventListener('mlbs:open-translate-all', handleOpenEvent);
		const pending = window.__mlbsPendingTranslateAll;
		if (pending && Date.now() - (pending.ts || 0) < 5000 && canManage && !fullSiteRunning) {
			window.__mlbsPendingTranslateAll = null;
			openAllModal(pending.locale || '');
		}
		return () => window.removeEventListener('mlbs:open-translate-all', handleOpenEvent);
	}, [canManage, fullSiteRunning, targets.join(',')]);

	const toggleAllScope = (key) => {
		setAllScopes((prev) => ({ ...prev, [key]: !prev[key] }));
	};

	const handleToggleIncludeDrafts = (checked) => {
		setAllIncludeDrafts(checked);
		fetchAllInventory(checked);
	};

	const selectedScopeCount = Object.values(allScopes).filter(Boolean).length;
	const activeModalLocales = allLangMode === 'current' && targetLocale ? [targetLocale] : targets;

	const getScopePending = (scopeKey) => {
		if (!allInventory?.pending_by_locale) return null;
		let sum = 0;
		activeModalLocales.forEach((loc) => {
			const p = allInventory.pending_by_locale[loc];
			if (!p) return;
			if (scopeKey === 'content') {
				sum +=
					(p.post_ids?.length || 0) +
					(p.product_ids?.length || 0) +
					(p.comment_ids?.length || 0) +
					(p.user_ids?.length || 0) +
					(p.archive_slugs?.length || 0);
			} else if (scopeKey === 'templates') {
				sum += p.template_ids?.length || 0;
			} else if (scopeKey === 'slugs') {
				sum += p.slug_ids?.length || 0;
			} else if (scopeKey === 'seo') {
				sum += p.seo_ids?.length || 0;
			} else if (scopeKey === 'menusMedia') {
				sum += (p.menu_item_ids?.length || 0) + (p.media_ids?.length || 0);
			} else if (scopeKey === 'termsSite') {
				sum += (p.term_ids?.length || 0) + (p.site_widgets_needed ? 1 : 0);
			} else if (scopeKey === 'optionsGettext') {
				sum += (p.admin_text_keys?.length || 0) + (p.gettext_domains?.length || 0);
			}
		});
		return sum;
	};

	const confirmStartAutoAll = () => {
		if (selectedScopeCount === 0) {
			onNotify(t('Centang minimal 1 pilihan yang ingin diterjemahkan.', 'Check at least 1 item to translate.'), 'err');
			return;
		}
		const chosenLocales = allLangMode === 'current' && targetLocale ? [targetLocale] : targets;
		setAllModalOpen(false);
		onStartFullSiteAll?.({
			scopes: { ...allScopes },
			locales: chosenLocales,
			onlyUntranslated: allOnlyUntranslated,
			includeDrafts: allIncludeDrafts,
			overwriteManual: allOverwriteManual,
		});
	};

	const loadPosts = (targetPage = page) => {
		setLoading(true);
		const params = {
			post_type: postType,
			search,
			page: String(targetPage),
			trans_status: transStatus,
			locale: targetLocale,
		};
		if (postType === 'product') {
			if (wcCat) params.wc_cat = wcCat;
			if (wcStock) params.wc_stock = wcStock;
		}
		api.listPosts(params)
			.then((res) => {
				setPosts(res.items || []);
				setPage(Number(res.page || 1));
				setPages(Number(res.pages || 1));
				setTotal(Number(res.total || 0));
				if (res.post_types?.length) setPostTypes(res.post_types);
				if (res.taxonomies?.length) setTaxonomies(res.taxonomies);
				const kind = res.item_kind || 'post';
				setItemKind(kind);
				const fallbackJobMap = {
					term: 'terms',
					comment: 'comments',
					user: 'users',
					archive: 'archives',
				};
				setCurrentJobType(
					res.job_type || fallbackJobMap[kind] || (postType === 'product' ? 'woocommerce' : 'posts')
				);
				setProductCategories(res.product_categories || []);
				setSelected([]);
			})
			.catch((e) => onNotify(e.message || 'Gagal memuat daftar konten.', 'err'))
			.finally(() => setLoading(false));
	};

	const loadTaxonomies = () => {
		setLoading(true);
		api.listTaxonomies({ taxonomy, locale: targetLocale })
			.then((res) => {
				if (res.taxonomies?.length) setTaxList(res.taxonomies);
				setTerms(res.terms || []);
				if (res.site) setSiteData(res.site);
				setSelectedTerms([]);
			})
			.catch((e) => onNotify(e.message || 'Gagal memuat taksonomi & identitas situs.', 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		if (mode === 'posts') {
			loadPosts(1);
		} else if (mode === 'taxonomies') {
			loadTaxonomies();
		}
	}, [mode, postType, transStatus, wcCat, wcStock, taxonomy, targetLocale]);

	useEffect(() => {
		if (jobCompletedTick > 0) {
			if (mode === 'posts') loadPosts(page);
			else if (mode === 'taxonomies') loadTaxonomies();
		}
	}, [jobCompletedTick]);

	const toggleSelect = (id) => {
		setSelected((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
	};

	const toggleSelectTerm = (id) => {
		setSelectedTerms((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
	};

	const startBulk = () => {
		if (!targetLocale || selected.length === 0) {
			onNotify('Pilih minimal 1 item dan bahasa target.', 'err');
			return;
		}
		const jobType = currentJobType || (postType === 'product' ? 'woocommerce' : 'posts');
		if (jobType === 'users') {
			const selUsers = posts.filter((p) => selected.includes(p.id));
			const withBio = selUsers.filter((p) => p.has_content !== false);
			if (withBio.length === 0) {
				onNotify(
					t(
						'User yang dipilih belum memiliki bio profil di WordPress. Isi biografi di menu Pengguna > Profil terlebih dahulu.',
						'Selected users do not have a bio profile in WordPress yet. Add a biography in Users > Profile first.'
					),
					'err'
				);
				return;
			}
		}
		api.startJob({ job_type: jobType, target_locale: targetLocale, ids: selected })
			.then((res) => {
				if (res.job) {
					onTrackJob?.(res.job);
					onNotify(`Antrean #${res.job.id} dimulai untuk ${selected.length} item (${targetLocale}).`);
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal memulai antrean.', 'err'));
	};

	const startBulkAllLanguages = () => {
		if (targets.length === 0 || selected.length === 0) {
			onNotify('Pilih minimal 1 item dan pastikan bahasa target sudah aktif.', 'err');
			return;
		}
		const jobType = currentJobType || (postType === 'product' ? 'woocommerce' : 'posts');
		if (jobType === 'users') {
			const selUsers = posts.filter((p) => selected.includes(p.id));
			const withBio = selUsers.filter((p) => p.has_content !== false);
			if (withBio.length === 0) {
				onNotify(
					t(
						'User yang dipilih belum memiliki bio profil di WordPress. Isi biografi di menu Pengguna > Profil terlebih dahulu.',
						'Selected users do not have a bio profile in WordPress yet. Add a biography in Users > Profile first.'
					),
					'err'
				);
				return;
			}
		}
		const [firstLocale, ...restLocales] = targets;
		api.startJob({ job_type: jobType, target_locale: firstLocale, ids: selected })
			.then((res) => {
				if (res.job) {
					onTrackJob?.(res.job, { locales: restLocales, jobType, ids: [...selected] });
					onNotify(`Antrean semua bahasa (${targets.length} bahasa) dimulai untuk ${selected.length} item.`);
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal memulai antrean semua bahasa.', 'err'));
	};

	const startBulkTerms = () => {
		if (!targetLocale || selectedTerms.length === 0) {
			onNotify('Pilih minimal 1 kategori/tag terlebih dahulu.', 'err');
			return;
		}
		api.startJob({ job_type: 'terms', target_locale: targetLocale, ids: selectedTerms })
			.then((res) => {
				if (res.job) {
					onTrackJob?.(res.job);
					onNotify(`Antrean #${res.job.id} dimulai untuk ${selectedTerms.length} istilah taksonomi.`);
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal memulai antrean taksonomi.', 'err'));
	};

	const runTranslateSite = () => {
		setBusySite(true);
		onLocalProgress?.({
			title: t('Identitas Situs & Widget', 'Site Identity & Widgets'),
			locale: targetLocale,
			processed: 0,
			total: 1,
			failed: 0,
			status: 'running',
		});
		api.translateSite(targetLocale, false)
			.then((res) => {
				onLocalProgress?.({
					title: t('Identitas Situs & Widget', 'Site Identity & Widgets'),
					locale: targetLocale,
					processed: 1,
					total: 1,
					failed: 0,
					status: 'completed',
				});
				onNotify(res.message || 'Identitas situs & widget berhasil diterjemahkan.');
				loadTaxonomies();
			})
			.catch((e) => {
				onLocalProgress?.({
					title: t('Identitas Situs & Widget', 'Site Identity & Widgets'),
					locale: targetLocale,
					processed: 0,
					total: 1,
					failed: 1,
					status: 'failed',
					lastError: e.message || '',
				});
				onNotify(e.message || 'Gagal menerjemahkan identitas situs.', 'err');
			})
			.finally(() => setBusySite(false));
	};

	const runSaveSiteManual = () => {
		setBusySite(true);
		api.saveManualSiteIdentity(targetLocale, siteData.blogname, siteData.blogdescription)
			.then(() => onNotify('Judul & slogan situs tersimpan dan dikunci dari penimpaan AI.'))
			.catch((e) => onNotify(e.message || 'Gagal menyimpan identitas situs.', 'err'))
			.finally(() => setBusySite(false));
	};

	const openEditor = (item) => {
		const kind = item?.item_kind || itemKind || 'post';
		if (kind === 'post') {
			api.getPostTranslations(item.id, targetLocale)
				.then((data) => setEditorData(data))
				.catch((e) => onNotify(e.message || 'Gagal membuka editor.', 'err'));
			return;
		}
		api.getItemTranslations(kind, item.id, targetLocale)
			.then((data) => setItemEditorData({ ...data, item_title: item.title || String(item.id) }))
			.catch((e) => onNotify(e.message || 'Gagal membuka editor.', 'err'));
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
				onNotify('Edit manual tersimpan dan terkunci dari penimpaan AI.');
				setItemEditorData(null);
				loadPosts(page);
			})
			.catch((e) => onNotify(e.message || 'Gagal menyimpan edit manual.', 'err'))
			.finally(() => setSavingEdit(false));
	};

	const saveManualEdit = () => {
		if (!editorData) return;
		setSavingEdit(true);
		const elEdits = {};
		if (Array.isArray(editorData.elementor_fields)) {
			editorData.elementor_fields.forEach((f) => {
				elEdits[f.path] = f.translated || '';
			});
		}
		api.saveManualPostTranslation(editorData.post_id, editorData.locale, editorData.translations, elEdits)
			.then(() => {
				onNotify('Edit manual tersimpan dan terkunci dari penimpaan AI.');
				setEditorData(null);
				loadPosts(page);
			})
			.catch((e) => onNotify(e.message || 'Gagal menyimpan edit manual.', 'err'))
			.finally(() => setSavingEdit(false));
	};

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Antrean massal & auto-translate', 'Background bulk queue & auto-translate')}</h2>
					<p className={ui.subtitle}>
						{t(
							'Jalankan antrean terjemahan massal di latar belakang (WP-Cron / Action Scheduler) dan aktifkan terjemahan otomatis saat Publish atau Update.',
							'Run server-side background translation queues (WP-Cron / Action Scheduler) and enable automatic translations on Publish or Update.'
						)}
					</p>
				</div>
			</header>

			<div className="mlbs-bulk-toolbar">
				<SegmentedControl
					label={t('Pilih cakupan antrean latar belakang', 'Select background queue scope')}
					options={[
						{ value: 'posts', label: t('Konten dan produk', 'Content and products') },
						{ value: 'taxonomies', label: t('Kategori dan situs', 'Terms and site') },
					]}
					value={mode}
					onValueChange={setMode}
				/>

				<div className="mlbs-bulk-toolbar-right">
					<select
						className="mlbs-select mlbs-bulk-locale-select"
						aria-label={t('Bahasa target', 'Target language')}
						value={targetLocale}
						onChange={(e) => setTargetLocale(e.target.value)}
					>
						{targets.length === 0 && <option value="en_US">English (en_US)</option>}
						{targets.map((loc) => (
							<option key={loc} value={loc}>
								{catalog?.[loc]?.native || loc} ({loc})
							</option>
						))}
					</select>

					{canManage &&
						(fullSiteRunning ? (
							<Button variant="danger" size="sm" onClick={onStopFullSiteAll}>
								<Square size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Hentikan Antrean ALL', 'Stop Background ALL')}
							</Button>
						) : (
							<Button
								size="sm"
								disabled={targets.length === 0}
								title={t(
									'Antrekan terjemahan latar belakang untuk seluruh situs (Konten dan produk, Slug URL, SEO dan meta, Menu dan media, Kategori dan situs).',
									'Queue server-side background translations across your site (Content and products, URL slugs, SEO and meta, Menus and media, Terms and site).'
								)}
								onClick={openAllModal}
							>
								<Globe size={14} strokeWidth={1.75} aria-hidden="true" />
								{t(`Antrean Semua (${targets.length})`, `Queue All (${targets.length})`)}
							</Button>
						))}
				</div>
			</div>

			{mode === 'posts' ? (
				<>
				{canManage && (
				<div className="mlbs-card" style={{ marginBottom: '14px' }}>
					<div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: '12px' }}>
						<div style={{ display: 'flex', alignItems: 'center', gap: '10px', flex: '1 1 280px' }}>
							<Zap size={16} strokeWidth={1.75} style={{ color: 'var(--ui-accent)', flexShrink: 0 }} aria-hidden="true" />
							<div>
								<div style={{ fontWeight: 600, fontSize: '13.5px', color: 'var(--ui-ink)' }}>
									{t('Otomatis terjemahkan saat Publish / Update', 'Auto-translate on Publish / Update')}
								</div>
								<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)' }}>
									{t(
										'Antrekan terjemahan di latar belakang otomatis saat artikel atau produk diterbitkan (tetap menghormati editan manual & halaman terkecuali).',
										'Automatically queue background translations when posts or products are published (preserves manual edits & excluded pages).'
									)}
								</div>
							</div>
						</div>
						<div style={{ display: 'flex', alignItems: 'center', gap: '14px', flexWrap: 'wrap' }}>
							<label style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', fontSize: '12.5px', color: 'var(--ui-ink)', cursor: 'pointer' }}>
								<Switch
									checked={autoForm.auto_translate_on_publish}
									onCheckedChange={(checked) => {
										const next = { ...autoForm, auto_translate_on_publish: checked };
										setAutoForm(next);
										saveAutoTranslate(next);
									}}
								/>
								<span>{t('Saat Publish', 'On Publish')}</span>
							</label>
							<label style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', fontSize: '12.5px', color: 'var(--ui-ink)', cursor: 'pointer' }}>
								<Switch
									checked={autoForm.auto_translate_on_update}
									onCheckedChange={(checked) => {
										const next = { ...autoForm, auto_translate_on_update: checked };
										setAutoForm(next);
										saveAutoTranslate(next);
									}}
								/>
								<span>{t('Saat Update', 'On Update')}</span>
							</label>
						</div>
					</div>
					{(autoForm.auto_translate_on_publish || autoForm.auto_translate_on_update) && (
						<div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: '8px', marginTop: '12px', paddingTop: '10px', borderTop: '1px solid var(--ui-border)' }}>
							<span style={{ fontSize: '12px', color: 'var(--ui-ink-muted)', marginRight: '4px' }}>
								{t('Tipe konten otomatis:', 'Auto-translate types:')}
							</span>
							{postTypes.map((pt) => (
								<label
									key={`auto-${pt}`}
									style={{
										display: 'inline-flex',
										alignItems: 'center',
										gap: '5px',
										fontSize: '12px',
										padding: '3px 8px',
										borderRadius: '999px',
										border: '1px solid var(--ui-border)',
										background: autoForm.auto_translate_post_types.includes(pt) ? 'var(--ui-accent-soft, #f0fdfa)' : 'transparent',
										cursor: 'pointer',
									}}
								>
									<input
										type="checkbox"
										checked={autoForm.auto_translate_post_types.includes(pt)}
										onChange={() => toggleAutoPostType(pt)}
									/>
									<span>{pt}</span>
								</label>
							))}
							<Button size="sm" variant="secondary" loading={savingAuto} onClick={() => saveAutoTranslate()}>
								{t('Simpan tipe', 'Save types')}
							</Button>
						</div>
					)}
				</div>
				)}

				<div className="mlbs-card">
					<div className="mlbs-card-head">
						<div>
							<h2 className="mlbs-card-title">{t('Terjemahan Konten, Produk & Editor Side-by-Side', 'Content, Products & Side-by-Side Editor')}</h2>
							<p className="mlbs-card-desc">
								{t(
									'Terjemahkan satuan atau massal di latar belakang. Edit manual otomatis dikunci agar tidak tertimpa AI.',
									'Translate individual items or bulk queues in the background. Manual edits are locked from AI overwrites.'
								)}
							</p>
						</div>
						<span className="mlbs-badge mlbs-num">Total: {total} {t('item', 'items')}</span>
					</div>

					<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: '14px', alignItems: 'center' }}>
						<select
							className="mlbs-select"
							style={{ maxWidth: '220px' }}
							aria-label={t('Jenis Konten WordPress', 'WordPress Content Type')}
							value={postType}
							onChange={(e) => {
								setPostType(e.target.value);
								setWcCat('');
								setWcStock('');
								setPage(1);
							}}
						>
							<optgroup label={t('Konten & CPT', 'Content & CPTs')}>
								{postTypes.map((pt) => (
									<option key={pt} value={pt}>
										{pt === 'post'
											? t('Post (Artikel)', 'Posts')
											: pt === 'page'
												? t('Halaman (Page)', 'Pages')
												: pt === 'product'
													? t('Produk (WooCommerce)', 'Products (WooCommerce)')
													: pt}
									</option>
								))}
							</optgroup>
							{taxonomies.length > 0 && (
								<optgroup label={t('Taksonomi & Tag', 'Taxonomies & Tags')}>
									{taxonomies.map((tx) => (
										<option key={`tax:${tx.slug}`} value={`tax:${tx.slug}`}>
											{tx.label} ({tx.slug})
										</option>
									))}
								</optgroup>
							)}
							<optgroup label={t('Komentar, User & Arsip', 'Comments, Users & Archives')}>
								<option value="comments">{t('Komentar & Ulasan', 'Comments & Reviews')}</option>
								<option value="users">{t('User & Profil Penulis', 'Users & Author Profiles')}</option>
								<option value="archives">{t('Arsip Tipe Konten', 'Post Type Archives')}</option>
							</optgroup>
						</select>

						<select
							className="mlbs-select"
							style={{ maxWidth: '190px' }}
							value={transStatus}
							onChange={(e) => {
								setTransStatus(e.target.value);
								setPage(1);
							}}
						>
							<option value="all">{t('Semua Status', 'All Statuses')}</option>
							<option value="untranslated">{t('Belum Diterjemahkan', 'Untranslated')}</option>
							<option value="outdated">{t('Perlu Update (Outdated)', 'Needs Update (Outdated)')}</option>
							<option value="translated">{t('Tersimpan (AI)', 'Translated (AI)')}</option>
							<option value="manual">{t('Edit Manual', 'Manual Edit')}</option>
						</select>

						{postType === 'product' && (
							<>
								<select
									className="mlbs-select"
									style={{ maxWidth: '180px' }}
									value={wcCat}
									onChange={(e) => {
										setWcCat(e.target.value);
										setPage(1);
									}}
								>
									<option value="">Semua Kategori Produk</option>
									{productCategories.map((c) => (
										<option key={c.id} value={String(c.id)}>
											{c.name}
										</option>
									))}
								</select>
								<select
									className="mlbs-select"
									style={{ maxWidth: '155px' }}
									value={wcStock}
									onChange={(e) => {
										setWcStock(e.target.value);
										setPage(1);
									}}
								>
									<option value="">Semua Stok</option>
									<option value="instock">Tersedia (In Stock)</option>
									<option value="outofstock">Habis (Out of Stock)</option>
								</select>
							</>
						)}

						<input
							type="search"
							className="mlbs-input"
							style={{ maxWidth: '200px' }}
							placeholder={t('Cari judul...', 'Search title...')}
							value={search}
							onChange={(e) => setSearch(e.target.value)}
						/>
						<button type="button" className="mlbs-btn" onClick={() => loadPosts(1)}>
							{t('Cari', 'Search')}
						</button>
						<button
							type="button"
							className="mlbs-btn mlbs-btn-primary"
							disabled={selected.length === 0}
							onClick={startBulk}
						>
							{t(`Terjemahkan (${selected.length})`, `Translate (${selected.length})`)}
						</button>
						{targets.length > 1 && (
							<button
								type="button"
								className="mlbs-btn"
								disabled={selected.length === 0}
								onClick={startBulkAllLanguages}
							>
								{t(`Semua Bahasa (${targets.length})`, `All Languages (${targets.length})`)}
							</button>
						)}
					</div>

					{loading ? (
						<div style={{ padding: '12px 0' }}>
							<Skeleton lines={5} label={t('Memuat daftar konten', 'Loading content list')} />
						</div>
					) : posts.length === 0 ? (
						<div className={ui.emptyWrap}>
							<EmptyState
								icon={<FileText size={24} strokeWidth={1.75} />}
								title={t('Tidak ada konten yang cocok', 'No matching content')}
								description={t(
									'Ubah filter tipe konten, status, atau kata kunci pencarian untuk melihat item lain.',
									'Adjust the content type, status filter, or search query to see other items.'
								)}
							/>
						</div>
					) : (
						<>
							<div className="mlbs-table-wrap">
								<table className="mlbs-table">
									<thead>
										<tr>
											<th style={{ width: '32px' }}>
												<input
													type="checkbox"
													checked={posts.length > 0 && selected.length === posts.length}
													onChange={(e) => setSelected(e.target.checked ? posts.map((p) => p.id) : [])}
												/>
											</th>
											<th>{t('Judul Konten', 'Content Title')}</th>
											<th>Status ({targetLocale})</th>
											<th>{t('Aksi', 'Action')}</th>
										</tr>
									</thead>
									<tbody>
										{posts.map((p) => {
											const st = p.locales?.[targetLocale]?.status || 'untranslated';
											const doneCount = targets.filter((loc) =>
												['translated', 'manual'].includes(p.locales?.[loc]?.status)
											).length;
											return (
												<tr key={p.id}>
													<td>
														<input
															type="checkbox"
															checked={selected.includes(p.id)}
															onChange={() => toggleSelect(p.id)}
														/>
													</td>
													<td>
														<strong>{p.title || `(Tanpa Judul #${p.id})`}</strong>
														{p.is_elementor && (
															<span className="mlbs-badge" style={{ marginLeft: '6px' }}>
																Elementor · {p.elementor_widgets || 0} blok
															</span>
														)}
														{p.subtitle && (
															<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)', marginTop: '2px' }}>
																{p.subtitle}
																{p.item_kind === 'user' && !p.has_content && (
																	<a
																		href={window.mlbsAdminConfig?.profileUrl || 'profile.php'}
																		target="_blank"
																		rel="noopener noreferrer"
																		style={{ marginLeft: '6px', color: 'var(--ui-accent)', textDecoration: 'underline' }}
																	>
																		{t('(Isi di Pengguna > Profil)', '(Set in Users > Profile)')}
																	</a>
																)}
															</div>
														)}
														<div style={{ fontSize: '11.5px', color: 'var(--ui-ink-muted)' }} className="mlbs-num">
															#{p.id} · {p.status} · {doneCount}/{targets.length} bahasa
														</div>
													</td>
													<td>
														<div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px', alignItems: 'center' }}>
															<Badge
																tone={
																	st === 'translated' || st === 'manual'
																		? 'success'
																		: st === 'outdated'
																			? 'warning'
																			: 'neutral'
																}
																size="sm"
																dot
															>
																{st === 'manual'
																	? t('Edit manual', 'Manual edit')
																	: st === 'translated'
																		? t('Tersimpan (AI)', 'Translated (AI)')
																		: st === 'outdated'
																			? t('Perlu update', 'Needs update')
																			: st === 'empty'
																				? t('Bio kosong', 'Empty bio')
																				: t('Belum', 'Pending')}
															</Badge>
															{p.excluded && (
																<Badge tone="warning" size="sm">
																	{t('Dikecualikan', 'Excluded')}
																</Badge>
															)}
														</div>
													</td>
													<td>
														<div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap', alignItems: 'center' }}>
															<Button variant="secondary" size="sm" onClick={() => openEditor(p)}>
																{t('Edit berdampingan', 'Side-by-side edit')}
															</Button>
															{p.live_editor_url && (
																<a
																	href={p.live_editor_url}
																	target="_blank"
																	rel="noopener noreferrer"
																	className="mlbs-btn mlbs-btn-sm"
																	style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', textDecoration: 'none' }}
																	title={t('Buka halaman ini di Live Visual Editor', 'Open this page in Live Visual Editor')}
																>
																	<ExternalLink size={12} strokeWidth={1.75} aria-hidden="true" />
																	<span>{t('Visual', 'Visual')}</span>
																</a>
															)}
														</div>
													</td>
												</tr>
											);
										})}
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
										Halaman <strong>{page}</strong> dari <strong>{pages}</strong> ({total} item)
									</span>
									<div style={{ display: 'flex', gap: '6px' }}>
										<button
											type="button"
											className="mlbs-btn mlbs-btn-sm"
											disabled={page <= 1}
											onClick={() => loadPosts(page - 1)}
										>
											Sebelumnya
										</button>
										<button
											type="button"
											className="mlbs-btn mlbs-btn-sm"
											disabled={page >= pages}
											onClick={() => loadPosts(page + 1)}
										>
											Berikutnya
										</button>
									</div>
								</div>
							)}
						</>
					)}
				</div>
				</>
			) : (
				<>
					{canManage && (
						<div className="mlbs-card">
							<div className="mlbs-card-head">
								<div>
									<h2 className="mlbs-card-title">Identitas Situs &amp; Widget ({targetLocale})</h2>
									<p className="mlbs-card-desc">
										Terjemahkan Judul Situs (<code className="mlbs-mono">blogname</code>), Slogan (<code className="mlbs-mono">blogdescription</code>), serta seluruh Classic/Block Widget aktif.
									</p>
								</div>
								<button type="button" className="mlbs-btn" disabled={busySite} onClick={runTranslateSite}>
									{busySite ? 'Memproses...' : 'Terjemahkan Situs & Widget via AI'}
								</button>
							</div>

							<div className="mlbs-row">
								<div>
									<div className="mlbs-row-label">Judul Situs</div>
									<div className="mlbs-row-help">Asli: {siteData.source_blogname || '—'}</div>
								</div>
								<input
									type="text"
									className="mlbs-input"
									value={siteData.blogname || ''}
									onChange={(e) => setSiteData({ ...siteData, blogname: e.target.value })}
									placeholder="Terjemahan judul situs..."
								/>
							</div>

							<div className="mlbs-row">
								<div>
									<div className="mlbs-row-label">Slogan Situs (Tagline)</div>
									<div className="mlbs-row-help">Asli: {siteData.source_blogdescription || '—'}</div>
								</div>
								<input
									type="text"
									className="mlbs-input"
									value={siteData.blogdescription || ''}
									onChange={(e) => setSiteData({ ...siteData, blogdescription: e.target.value })}
									placeholder="Terjemahan slogan situs..."
								/>
							</div>

							<div className="mlbs-actions">
								<button type="button" className="mlbs-btn mlbs-btn-primary" disabled={busySite} onClick={runSaveSiteManual}>
									Simpan &amp; Kunci Edit Manual Situs
								</button>
							</div>
						</div>
					)}

					<div className="mlbs-card">
						<div className="mlbs-card-head">
							<div>
								<h2 className="mlbs-card-title">Terjemahan Kategori, Tag &amp; Taksonomi Kustom</h2>
								<p className="mlbs-card-desc">Pilih istilah taksonomi untuk diterjemahkan massal ke {targetLocale}.</p>
							</div>
							<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
								<select className="mlbs-select" style={{ maxWidth: '200px' }} value={taxonomy} onChange={(e) => setTaxonomy(e.target.value)}>
									{taxList.map((tx) => (
										<option key={tx} value={tx}>
											{tx}
										</option>
									))}
								</select>
								<button
									type="button"
									className="mlbs-btn mlbs-btn-primary"
									disabled={selectedTerms.length === 0}
									onClick={startBulkTerms}
								>
									Terjemahkan Terpilih ({selectedTerms.length})
								</button>
							</div>
						</div>

						{loading ? (
							<p className="mlbs-card-desc">Memuat daftar taksonomi...</p>
						) : terms.length === 0 ? (
							<p className="mlbs-card-desc">Belum ada istilah pada taksonomi ini.</p>
						) : (
							<div className="mlbs-table-wrap">
								<table className="mlbs-table">
									<thead>
										<tr>
											<th style={{ width: '32px' }}>
												<input
													type="checkbox"
													checked={terms.length > 0 && selectedTerms.length === terms.length}
													onChange={(e) => setSelectedTerms(e.target.checked ? terms.map((t) => t.id) : [])}
												/>
											</th>
											<th>Nama Istilah</th>
											<th>Jumlah Konten</th>
											<th>Status ({targetLocale})</th>
										</tr>
									</thead>
									<tbody>
										{terms.map((t) => {
											const st = t.locales?.[targetLocale]?.status || 'untranslated';
											return (
												<tr key={t.id}>
													<td>
														<input
															type="checkbox"
															checked={selectedTerms.includes(t.id)}
															onChange={() => toggleSelectTerm(t.id)}
														/>
													</td>
													<td>
														<strong>{t.name}</strong>
													</td>
													<td className="mlbs-num">{t.count}</td>
													<td>
														<span
															className={`mlbs-badge ${
																st === 'translated' || st === 'manual' ? 'is-ok' : st === 'outdated' ? 'is-warn' : ''
															}`}
														>
															{st === 'manual' ? 'Edit Manual' : st === 'translated' ? 'Tersimpan (AI)' : st === 'outdated' ? 'Perlu Update' : 'Belum'}
														</span>
													</td>
												</tr>
											);
										})}
									</tbody>
								</table>
							</div>
						)}
					</div>
				</>
			)}

			{editorData && (
				<div className="mlbs-modal-backdrop" role="dialog" aria-modal="true">
					<div className="mlbs-modal">
						<div className="mlbs-card-head" style={{ padding: '14px 20px', marginBottom: 0 }}>
							<div>
								<h3 className="mlbs-card-title">
									Editor Terjemahan — #{editorData.post_id} ({editorData.locale})
								</h3>
								<p className="mlbs-card-desc">Menyimpan dari sini otomatis mengunci terjemahan sebagai Edit Manual.</p>
							</div>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => setEditorData(null)}>
								Tutup
							</button>
						</div>
						<div className="mlbs-modal-body">
							{(editorData.is_elementor && Array.isArray(editorData.elementor_fields) && editorData.elementor_fields.length > 0
								? ['post_title', 'slug', 'post_excerpt']
								: ['post_title', 'slug', 'post_excerpt', 'post_content']
							).map((field) => (
								<div key={field}>
									<div className="mlbs-row-label" style={{ marginBottom: '6px' }}>
										{field === 'post_title'
											? 'Judul'
											: field === 'slug'
												? 'URL Slug'
												: field === 'post_excerpt'
													? 'Ringkasan (Excerpt)'
													: 'Konten Utama'}
									</div>
									<div className="mlbs-split">
										<div className={`mlbs-source-box ${field === 'slug' ? 'mlbs-mono' : ''}`}>
											{editorData.source[field] || '—'}
										</div>
										{field === 'post_content' || field === 'post_excerpt' ? (
											<textarea
												className="mlbs-textarea"
												dir={catalog?.[editorData.locale]?.dir === 'rtl' ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												rows={field === 'post_content' ? 7 : 3}
												value={editorData.translations[field] || ''}
												onChange={(e) =>
													setEditorData({
														...editorData,
														translations: { ...editorData.translations, [field]: e.target.value },
													})
												}
											/>
										) : (
											<input
												type="text"
												className={`mlbs-input ${field === 'slug' && catalog?.[editorData.locale]?.dir !== 'rtl' ? 'mlbs-mono' : ''}`}
												dir={catalog?.[editorData.locale]?.dir === 'rtl' ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												value={editorData.translations[field] || ''}
												onChange={(e) =>
													setEditorData({
														...editorData,
														translations: { ...editorData.translations, [field]: e.target.value },
													})
												}
											/>
										)}
									</div>
								</div>
							))}

							{editorData.is_elementor && Array.isArray(editorData.elementor_fields) && editorData.elementor_fields.length > 0 && (
								<>
									<div
										className="mlbs-row-label"
										style={{
											marginTop: '10px',
											paddingTop: '12px',
											borderTop: '1px solid var(--ui-border)',
											color: 'var(--ui-accent)',
										}}
									>
										Konten Elementor Terdeteksi ({editorData.elementor_fields.length} blok — style &amp; layout tetap utuh 100%)
									</div>
									{editorData.elementor_fields.map((ef, idx) => (
										<div key={ef.path}>
											<div className="mlbs-row-label" style={{ marginBottom: '6px' }}>
												{ef.label}
											</div>
											<div className="mlbs-split">
												<div className="mlbs-source-box">{ef.source}</div>
												<textarea
													className="mlbs-textarea"
													dir={catalog?.[editorData.locale]?.dir === 'rtl' ? 'rtl' : 'ltr'}
													style={{ maxWidth: '100%' }}
													rows={ef.source.length > 160 ? 6 : 3}
													value={ef.translated || ''}
													onChange={(e) => {
														const next = [...editorData.elementor_fields];
														next[idx] = { ...ef, translated: e.target.value };
														setEditorData({ ...editorData, elementor_fields: next });
													}}
												/>
											</div>
										</div>
									))}
								</>
							)}
							<div className="mlbs-actions" style={{ marginTop: '4px' }}>
								<button
									type="button"
									className="mlbs-btn mlbs-btn-primary"
									disabled={savingEdit}
									onClick={saveManualEdit}
								>
									{savingEdit ? 'Menyimpan...' : 'Simpan Edit Manual'}
								</button>
								<button type="button" className="mlbs-btn" onClick={() => setEditorData(null)}>
									Batal
								</button>
							</div>
						</div>
					</div>
				</div>
			)}

			{allModalOpen && (
				<div
					className="mlbs-modal-backdrop"
					role="dialog"
					aria-modal="true"
					aria-labelledby="mlbs-auto-all-title"
					onClick={(e) => {
						if (e.target === e.currentTarget) setAllModalOpen(false);
					}}
				>
					<div className="mlbs-modal mlbs-modal-sm">
						<div className="mlbs-card-head" style={{ padding: '16px 20px', marginBottom: 0 }}>
							<div>
								<h3 id="mlbs-auto-all-title" className="mlbs-card-title">
									{t('Pilih Cakupan Auto Translate ALL', 'Choose Auto Translate ALL Scopes')}
								</h3>
								<p className="mlbs-card-desc">
									{t(
										'Centang bagian yang ingin diterjemahkan otomatis di latar belakang.',
										'Select which sections you want to auto-translate in the background.'
									)}
								</p>
							</div>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => setAllModalOpen(false)}>
								{t('Tutup', 'Close')}
							</button>
						</div>

						<div className="mlbs-modal-body">
							<div className="mlbs-scope-langbar">
								<span className="mlbs-scope-langbar-label">{t('Target Bahasa:', 'Target Languages:')}</span>
								<label className={`mlbs-scope-pill ${allLangMode === 'all' ? 'is-active' : ''}`}>
									<input
										type="radio"
										name="mlbs_all_lang_mode"
										checked={allLangMode === 'all'}
										onChange={() => setAllLangMode('all')}
									/>
									<span className="mlbs-num">
										{t(`Semua Bahasa (${targets.length})`, `All Languages (${targets.length})`)}
									</span>
								</label>
								<label className={`mlbs-scope-pill ${allLangMode === 'current' ? 'is-active' : ''}`}>
									<input
										type="radio"
										name="mlbs_all_lang_mode"
										checked={allLangMode === 'current'}
										onChange={() => setAllLangMode('current')}
									/>
									<span>{catalog?.[targetLocale]?.native || targetLocale}</span>
								</label>
							</div>

							<div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
								<span style={{ fontSize: '12.5px', fontWeight: 600, color: 'var(--ui-ink-sec)' }}>
									{t(`Daftar Pilihan (${selectedScopeCount}/7 dipilih)`, `Checklist (${selectedScopeCount}/7 selected)`)}
								</span>
								<div style={{ display: 'flex', gap: '8px' }}>
									<button
										type="button"
										className="mlbs-btn mlbs-btn-sm"
										onClick={() =>
											setAllScopes({
												content: true,
												templates: true,
												slugs: true,
												seo: true,
												menusMedia: true,
												termsSite: true,
												optionsGettext: true,
											})
										}
									>
										{t('Pilih Semua', 'Select All')}
									</button>
									<button
										type="button"
										className="mlbs-btn mlbs-btn-sm"
										onClick={() =>
											setAllScopes({
												content: false,
												templates: false,
												slugs: false,
												seo: false,
												menusMedia: false,
												termsSite: false,
												optionsGettext: false,
											})
										}
									>
										{t('Kosongkan', 'Clear')}
									</button>
								</div>
							</div>

							<div className="mlbs-scope-checklist">
								{[
									{
										key: 'content',
										title: t('Konten & Produk', 'Content & Products'),
										desc: t(
											'Post, Halaman, CPT, Elementor, Produk WooCommerce, Komentar, User & Arsip (post yang dikecualikan otomatis dilewati).',
											'Posts, Pages, CPTs, Elementor, WooCommerce Products, Comments, Users & Archives (excluded posts skipped).'
										),
										count: allInventory?.counts
											? (allInventory.counts.posts || 0) +
												(allInventory.counts.products || 0) +
												(allInventory.counts.comments || 0) +
												(allInventory.counts.users || 0) +
												(allInventory.counts.archives || 0)
											: null,
										pending: getScopePending('content'),
									},
									{
										key: 'templates',
										title: t('Template, Header, Footer & Synced Blocks', 'Templates, Header, Footer & Synced Blocks'),
										desc: t(
											'Template Elementor (header/footer/section), Block Theme template parts, Synced Patterns & blok hook tema (Blocksy/Astra/Kadence/GP).',
											'Elementor templates (header/footer/section), Block Theme template parts, Synced Patterns & theme hook blocks.'
										),
										count: allInventory?.counts ? allInventory.counts.templates || 0 : null,
										pending: getScopePending('templates'),
									},
									{
										key: 'slugs',
										title: t('Slug URL', 'URL Slugs'),
										desc: t(
											'Permalink UTF-8 bersih untuk seluruh Post, Halaman, CPT & Produk publik.',
											'Clean UTF-8 permalinks for all public Posts, Pages, CPTs & Products.'
										),
										count: allInventory?.counts
											? (allInventory.counts.posts || 0) + (allInventory.counts.products || 0)
											: null,
										pending: getScopePending('slugs'),
									},
									{
										key: 'seo',
										title: t('SEO & Meta', 'SEO & Meta'),
										desc: t(
											'SEO Title, Meta Description, Focus Keyword & OpenGraph (Yoast/Rank Math/AIOSEO/SEOPress/Core).',
											'SEO Title, Meta Description, Focus Keyword & OpenGraph (Yoast/Rank Math/AIOSEO/SEOPress/Core).'
										),
										count: allInventory?.counts
											? (allInventory.counts.posts || 0) + (allInventory.counts.products || 0)
											: null,
										pending: getScopePending('seo'),
									},
									{
										key: 'menusMedia',
										title: t('Menu & Media', 'Menus & Media'),
										desc: t(
											'Item Menu Navigasi, Alt Text & Caption gambar di Media Library.',
											'Navigation Menu items, image Alt Text & Captions in Media Library.'
										),
										count: allInventory?.counts
											? (allInventory.counts.menu_items || 0) + (allInventory.counts.media || 0)
											: null,
										pending: getScopePending('menusMedia'),
									},
									{
										key: 'termsSite',
										title: t('Kategori, Identitas Situs & Widget', 'Taxonomies, Site Identity & Widgets'),
										desc: t(
											'Kategori, Tag, Taksonomi kustom, Nama/Tagline situs & Widget (Text, Custom HTML & Block).',
											'Categories, Tags, Custom Taxonomies, Site Title/Tagline & Widgets (Text, Custom HTML & Block).'
										),
										count: allInventory?.counts
											? (allInventory.counts.terms || 0) + (allInventory.counts.site_widgets || 1)
											: null,
										pending: getScopePending('termsSite'),
									},
									{
										key: 'optionsGettext',
										title: t('Opsi Tema/Plugin & Paket Bahasa (.po/.mo)', 'Theme/Plugin Options & Language Packs (.po/.mo)'),
										desc: t(
											'Opsi teks tema/plugin (wpml-config.xml / admin_texts), paket bahasa resmi WordPress.org (Core, Tema & Plugin) serta string .po/.mo aktif.',
											'Theme/plugin option texts (wpml-config.xml / admin_texts), official WordPress.org packs (Core, Themes & Plugins) & active .po/.mo strings.'
										),
										count: allInventory?.counts
											? (allInventory.counts.admin_texts || 0) + (allInventory.counts.gettext_domains || 0)
											: null,
										pending: getScopePending('optionsGettext'),
									},
								].map((opt) => (
									<label
										key={opt.key}
										className={`mlbs-scope-item ${allScopes[opt.key] ? 'is-checked' : ''}`}
									>
										<input
											type="checkbox"
											checked={Boolean(allScopes[opt.key])}
											onChange={() => toggleAllScope(opt.key)}
										/>
										<div className="mlbs-scope-item-body">
											<div className="mlbs-scope-item-head">
												<strong>{opt.title}</strong>
												<div style={{ display: 'flex', gap: '6px', alignItems: 'center' }}>
													{allInventoryLoading ? (
														<span className="mlbs-badge mlbs-num">...</span>
													) : (
														<>
															{opt.pending !== null && (
																<span
																	className="mlbs-badge mlbs-num"
																	style={
																		opt.pending === 0
																			? { background: '#ecfdf5', color: '#047857', borderColor: '#a7f3d0' }
																			: undefined
																	}
																>
																	{opt.pending === 0
																		? t('100% selesai', '100% done')
																		: t(`${opt.pending} belum`, `${opt.pending} left`)}
																</span>
															)}
															{opt.count !== null && (
																<span className="mlbs-badge mlbs-num">{opt.count} item</span>
															)}
														</>
													)}
												</div>
											</div>
											<div className="mlbs-scope-item-desc">{opt.desc}</div>
										</div>
									</label>
								))}
							</div>

							<div style={{ display: 'grid', gap: '8px', padding: '10px 12px', borderRadius: '8px', background: 'var(--ui-bg-subtle, #f8fafc)', border: '1px solid var(--ui-border, #e2e8f0)' }}>
								<label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12.5px', cursor: 'pointer' }}>
									<input
										type="checkbox"
										checked={allOnlyUntranslated}
										onChange={(e) => setAllOnlyUntranslated(e.target.checked)}
									/>
									<span>
										{t(
											'Hanya terjemahkan item yang belum diterjemahkan atau usang (hemat token API)',
											'Only translate untranslated or outdated items (saves API tokens)'
										)}
									</span>
								</label>
								<label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12.5px', cursor: 'pointer' }}>
									<input
										type="checkbox"
										checked={allIncludeDrafts}
										onChange={(e) => handleToggleIncludeDrafts(e.target.checked)}
									/>
									<span>
										{t(
											'Sertakan pos/halaman/template berstatus draf & privat',
											'Include draft & private posts, pages & templates'
										)}
									</span>
								</label>
								<label style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '12.5px', cursor: 'pointer' }}>
									<input
										type="checkbox"
										checked={allOverwriteManual}
										onChange={(e) => setAllOverwriteManual(e.target.checked)}
									/>
									<span>
										{t(
											'Timpa terjemahan yang dikunci secara manual',
											'Overwrite manually locked translations'
										)}
									</span>
								</label>
							</div>

							<p style={{ margin: 0, fontSize: '11.5px', color: 'var(--ui-ink-muted, #64748b)', lineHeight: 1.45 }}>
								{t(
									'Catatan: String tema yang ditulis langsung di kode PHP tanpa gettext (__()) atau teks dinamis yang disuntikkan skrip pihak ketiga di browser diterjemahkan lewat Live Visual Editor.',
									'Note: Hardcoded PHP theme strings without gettext (__()) or dynamic client-side third-party JS injections are translated via the Live Visual Editor.'
								)}
							</p>

							<div className="mlbs-actions" style={{ marginTop: '4px', justifyContent: 'flex-end' }}>
								<button type="button" className="mlbs-btn" onClick={() => setAllModalOpen(false)}>
									{t('Batal', 'Cancel')}
								</button>
								<button
									type="button"
									className="mlbs-btn mlbs-btn-primary"
									disabled={selectedScopeCount === 0 || allInventoryLoading}
									onClick={confirmStartAutoAll}
								>
									{t(
										`Mulai Translate (${selectedScopeCount} Pilihan)`,
										`Start Translate (${selectedScopeCount} Selected)`
									)}
								</button>
							</div>
						</div>
					</div>
				</div>
			)}

			{itemEditorData && (
				<div className="mlbs-modal-backdrop" role="dialog" aria-modal="true">
					<div className="mlbs-modal">
						<div className="mlbs-card-head" style={{ padding: '14px 20px', marginBottom: 0 }}>
							<div>
								<h3 className="mlbs-card-title">
									{t('Editor Terjemahan', 'Translation Editor')} — {itemEditorData.item_title} ({itemEditorData.locale})
								</h3>
								<p className="mlbs-card-desc">
									{t(
										'Menyimpan dari sini otomatis mengunci terjemahan sebagai Edit Manual agar tidak tertimpa AI.',
										'Saving here locks the translation as a Manual Edit so AI will not overwrite it.'
									)}
								</p>
							</div>
							<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => setItemEditorData(null)}>
								{t('Tutup', 'Close')}
							</button>
						</div>
						<div className="mlbs-modal-body">
							{itemEditorData.item_kind === 'user' && (itemEditorData.fields || []).every((f) => !f.source) && (
								<div
									style={{
										padding: '10px 14px',
										marginBottom: '14px',
										borderRadius: '6px',
										backgroundColor: 'var(--ui-bg-subtle, #f8fafc)',
										border: '1px solid var(--ui-border, #e2e8f0)',
										fontSize: '12.5px',
										color: 'var(--ui-ink, #0f172a)',
										lineHeight: 1.5,
									}}
								>
									{t(
										'Catatan: Profil pengguna ini belum memiliki teks biografi di WordPress. Anda dapat mengisinya di menu Pengguna > Profil Anda, atau mengetik terjemahan langsung di bawah ini lalu klik Simpan Edit Manual.',
										'Note: This user currently has no biography in WordPress. You can set it in Users > Profile, or enter a translation directly below and click Save Manual Edit.'
									)}
								</div>
							)}
							{(itemEditorData.fields || []).map((f, idx) => (
								<div key={f.key}>
									<div className="mlbs-row-label" style={{ marginBottom: '6px' }}>
										{f.label}
									</div>
									<div className="mlbs-split">
										<div className="mlbs-source-box">{f.source || '—'}</div>
										{f.multiline ? (
											<textarea
												className="mlbs-textarea"
												dir={catalog?.[itemEditorData.locale]?.dir === 'rtl' ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												rows={4}
												value={f.translated || ''}
												onChange={(e) => {
													const next = [...(itemEditorData.fields || [])];
													next[idx] = { ...f, translated: e.target.value };
													setItemEditorData({ ...itemEditorData, fields: next });
												}}
											/>
										) : (
											<input
												type="text"
												className="mlbs-input"
												dir={catalog?.[itemEditorData.locale]?.dir === 'rtl' ? 'rtl' : 'ltr'}
												style={{ maxWidth: '100%' }}
												value={f.translated || ''}
												onChange={(e) => {
													const next = [...(itemEditorData.fields || [])];
													next[idx] = { ...f, translated: e.target.value };
													setItemEditorData({ ...itemEditorData, fields: next });
												}}
											/>
										)}
									</div>
								</div>
							))}
							<div className="mlbs-actions" style={{ marginTop: '4px' }}>
								<button
									type="button"
									className="mlbs-btn mlbs-btn-primary"
									disabled={savingEdit}
									onClick={saveItemManualEdit}
								>
									{savingEdit ? t('Menyimpan...', 'Saving...') : t('Simpan Edit Manual', 'Save Manual Edit')}
								</button>
								<button type="button" className="mlbs-btn" onClick={() => setItemEditorData(null)}>
									{t('Batal', 'Cancel')}
								</button>
							</div>
						</div>
					</div>
				</div>
			)}
		</div>
	);
}
