import { useEffect, useRef, useState } from '@wordpress/element';
import { ExternalLink, FileText, Globe, Sparkles, Square } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import { Badge } from '../components/arc/badge/badge';
import { Button } from '../components/arc/button/button';
import { EmptyState } from '../components/arc/empty-state/empty-state';
import { SearchField } from '../components/arc/search-field/search-field';
import SegmentedControl from '../components/arc/segmented-control/segmented-control';
import { Skeleton } from '../components/arc/skeleton/skeleton';
import ui from '../styles/ArcPage.module.css';
import { buildBulkListTasks, collectListIds, runBulkListTranslation } from '../utils/bulkListTranslator';
import { buildSyncTranslationSummary, runSyncFullSiteTranslation } from '../utils/syncFullSiteTranslator';
import {
	ImportExportPanel,
	MenusMediaPanel,
	SeoMetaPanel,
	SlugsPanel,
	VisualStringsPanel,
} from './ContentExtraPanels';
import AdminTextsPanel from './AdminTextsPanel';

export default function ContentManagerTab({
	settings,
	catalog,
	uiLang = 'id',
	canManage = true,
	launchIntent = null,
	onNotify,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const targets = settings.target_locales || [];
	const initialSubtab = (() => {
		try {
			const sp = new URLSearchParams(window.location.search || '');
			const sub = sp.get('subtab') || '';
			if (['posts', 'slugs', 'seo', 'taxonomies', 'admin-texts', 'menus', 'visual', 'io'].includes(sub)) {
				if ((sub === 'admin-texts' || sub === 'io') && !canManage) {
					return 'posts';
				}
				return sub;
			}
		} catch (_) {
			// Ignore malformed query string.
		}
		return 'posts';
	})();
	const [mode, setMode] = useState(initialSubtab); // posts | slugs | seo | taxonomies | admin-texts | menus | visual | io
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
	const editInitialRef = useRef(null);
	const [itemEditorData, setItemEditorData] = useState(null);
	const [savingEdit, setSavingEdit] = useState(false);

	// Interactive "Translate All" (browser-paced, synchronous REST batches — zero cron dependency)
	const [allModalOpen, setAllModalOpen] = useState(false);
	const [inventory, setInventory] = useState(null);
	const [loadingInv, setLoadingInv] = useState(false);
	const [allScopes, setAllScopes] = useState({
		content: true,
		templates: true,
		slugs: true,
		seo: true,
		menusMedia: true,
		termsSite: true,
		optionsGettext: true,
	});
	const [allLangMode, setAllLangMode] = useState('all'); // all | current
	const [allOnlyUntranslated, setAllOnlyUntranslated] = useState(true);
	const [allIncludeDrafts, setAllIncludeDrafts] = useState(false);
	const [allOverwrite, setAllOverwrite] = useState(false);
	const [allRunning, setAllRunning] = useState(false);
	const [allProgress, setAllProgress] = useState(null);
	const abortTranslateAllRef = useRef(false);

	// Per-list bulk translate modal state (Content & CPTs toolbar)
	const [bulkModalOpen, setBulkModalOpen] = useState(false);
	const [bulkScanning, setBulkScanning] = useState(false);
	const [bulkScanData, setBulkScanData] = useState(null);
	const [bulkLangMode, setBulkLangMode] = useState('current'); // current | all
	const [bulkOverwrite, setBulkOverwrite] = useState(false);
	const bulkScanAbortRef = useRef(false);
	const bulkScanGenRef = useRef(0);

	const getSelectedTypeLabel = () => {
		if (postType === 'post') return t('post', 'posts');
		if (postType === 'page') return t('page', 'pages');
		if (postType === 'product') return t('produk', 'products');
		if (postType.startsWith('tax:')) {
			const slug = postType.slice(4);
			const found = taxonomies.find((tx) => tx.slug === slug);
			return found?.label || slug;
		}
		if (postType === 'comments') return t('komentar', 'comments');
		if (postType === 'users') return t('bio penulis', 'author bios');
		if (postType === 'archives') return t('arsip CPT', 'CPT archives');
		return postType;
	};

	const closeBulkListModal = () => {
		bulkScanGenRef.current += 1;
		bulkScanAbortRef.current = true;
		setBulkModalOpen(false);
	};

	const runBulkScanForMode = (langMode) => {
		const gen = bulkScanGenRef.current + 1;
		bulkScanGenRef.current = gen;
		bulkScanAbortRef.current = false;
		setBulkScanData(null);
		setBulkScanning(true);

		// When targeting "All languages" with an active status filter, fetch across all statuses so items
		// untranslated in OTHER languages are discovered; buildBulkListTasks filters each locale accurately.
		const scanTransStatus = langMode === 'all' && transStatus !== 'all' ? 'all' : transStatus;

		collectListIds({
			postType,
			search,
			transStatus: scanTransStatus,
			locale: targetLocale,
			shouldAbort: () => bulkScanAbortRef.current || bulkScanGenRef.current !== gen,
		})
			.then((res) => {
				if (bulkScanGenRef.current === gen && !res.aborted) {
					setBulkScanData(res);
				}
			})
			.catch((e) => {
				if (bulkScanGenRef.current === gen && !bulkScanAbortRef.current) {
					setBulkModalOpen(false);
					onNotify(e?.message || t('Gagal menghitung item yang akan diterjemahkan.', 'Failed to count items to translate.'), 'err');
				}
			})
			.finally(() => {
				if (bulkScanGenRef.current === gen && !bulkScanAbortRef.current) {
					setBulkScanning(false);
				}
			});
	};

	const handleBulkLangModeChange = (nextMode) => {
		setBulkLangMode(nextMode);
		if (transStatus !== 'all') {
			runBulkScanForMode(nextMode);
		}
	};

	useEffect(() => {
		if (!bulkModalOpen) return undefined;
		const onKeyDown = (e) => {
			if (e.key === 'Escape') {
				closeBulkListModal();
			}
		};
		window.addEventListener('keydown', onKeyDown);
		return () => window.removeEventListener('keydown', onKeyDown);
	}, [bulkModalOpen]);

	const openBulkListModal = () => {
		if (allRunning || targets.length === 0 || (total === 0 && targets.length <= 1)) return;
		const defaultMode = total === 0 && targets.length > 1 ? 'all' : 'current';
		setBulkLangMode(defaultMode);
		setBulkOverwrite(false);
		setBulkModalOpen(true);
		runBulkScanForMode(defaultMode);
	};

	const startBulkListTranslate = async () => {
		const locs = bulkLangMode === 'all' ? targets : [targetLocale].filter(Boolean);
		if (locs.length === 0) {
			onNotify(t('Pilih minimal satu bahasa target.', 'Select at least one target language.'), 'err');
			return;
		}
		const { tasks } = buildBulkListTasks({
			items: bulkScanData?.items || [],
			locales: locs,
			transStatus,
			overwriteManual: bulkOverwrite,
		});
		if (tasks.length === 0) {
			onNotify(t('Tidak ada item yang perlu diterjemahkan untuk pilihan ini.', 'No items need translation for this selection.'), 'warn');
			return;
		}

		const typeLabel = getSelectedTypeLabel();
		setBulkModalOpen(false);
		abortTranslateAllRef.current = false;
		setAllRunning(true);
		setAllProgress({
			heading: t(`Menerjemahkan ${typeLabel} (0/${tasks.length})`, `Translating ${typeLabel} (0/${tasks.length})`),
			completed: 0,
			total: tasks.length,
			pct: 0,
			label: t('Menyiapkan terjemahan...', 'Preparing translation...'),
		});

		try {
			const result = await runBulkListTranslation({
				tasks,
				overwriteManual: bulkOverwrite,
				onProgress: (prog) =>
					setAllProgress({
						...prog,
						heading: t(
							`Menerjemahkan ${typeLabel} (${prog.completed}/${prog.total})`,
							`Translating ${typeLabel} (${prog.completed}/${prog.total})`
						),
					}),
				onBatchRefresh: () => loadPosts(page, true),
				shouldAbort: () => abortTranslateAllRef.current,
				t,
			});

			if (result.blocked) {
				onNotify(
					t(
						`Dihentikan: ${result.blockedReason} Buka Penyedia AI untuk memeriksa konfigurasi.`,
						`Stopped: ${result.blockedReason} Open AI Providers to check your configuration.`
					),
					'err'
				);
			} else if (result.aborted) {
				onNotify(
					t(
						`Proses dihentikan (${result.succeeded}/${result.total} ${typeLabel} selesai).`,
						`Stopped (${result.succeeded}/${result.total} ${typeLabel} completed).`
					),
					'warn'
				);
			} else if (result.failed > 0) {
				onNotify(
					t(
						`${result.succeeded} berhasil, ${result.failed} gagal. Contoh: ${result.errors[0] || ''}`,
						`${result.succeeded} succeeded, ${result.failed} failed. Example: ${result.errors[0] || ''}`
					),
					'warn'
				);
			} else {
				onNotify(
					t(
						`${result.succeeded} ${typeLabel} selesai diterjemahkan.`,
						`${result.succeeded} ${typeLabel} translated.`
					)
				);
			}
			loadPosts(page, true);
		} catch (err) {
			onNotify(err?.message || t('Gagal menerjemahkan daftar konten.', 'Bulk list translation failed.'), 'err');
		} finally {
			setAllRunning(false);
		}
	};

	const fetchTranslateAllInventory = (includeDrafts = allIncludeDrafts) => {
		setLoadingInv(true);
		api.getSiteInventory({ includeDrafts })
			.then((res) => setInventory(res))
			.catch((e) => onNotify(e.message || t('Gagal memindai inventaris situs.', 'Failed to scan site inventory.'), 'err'))
			.finally(() => setLoadingInv(false));
	};

	const openTranslateAllModal = () => {
		setAllModalOpen(true);
		fetchTranslateAllInventory(allIncludeDrafts);
	};

	useEffect(() => {
		if (!launchIntent || !launchIntent.nonce) return;
		const validSubs = ['posts', 'slugs', 'seo', 'taxonomies', 'admin-texts', 'menus', 'visual', 'io'];
		if (launchIntent.subtab && validSubs.includes(launchIntent.subtab)) {
			if ((launchIntent.subtab !== 'admin-texts' && launchIntent.subtab !== 'io') || canManage) {
				setMode(launchIntent.subtab);
			}
		}
		if (launchIntent.locale && targets.includes(launchIntent.locale)) {
			setTargetLocale(launchIntent.locale);
		}
		if (launchIntent.openTranslateAll && canManage) {
			setAllLangMode(launchIntent.locale ? 'current' : 'all');
			setAllOnlyUntranslated(true);
			setAllModalOpen(true);
			fetchTranslateAllInventory(false);
		}
	}, [launchIntent?.nonce]);

	const startTranslateAll = async () => {
		const locs = allLangMode === 'all' ? targets : [targetLocale].filter(Boolean);
		if (locs.length === 0) {
			onNotify(t('Pilih minimal satu bahasa target.', 'Select at least one target language.'), 'err');
			return;
		}
		if (!Object.values(allScopes).some(Boolean)) {
			onNotify(t('Pilih minimal satu cakupan terjemahan.', 'Select at least one translation scope.'), 'err');
			return;
		}
		setAllModalOpen(false);
		abortTranslateAllRef.current = false;
		setAllRunning(true);
		setAllProgress({
			completed: 0,
			total: 1,
			pct: 0,
			label: t('Memulai proses Terjemahkan Semua...', 'Starting Translate All...'),
		});
		try {
			const result = await runSyncFullSiteTranslation({
				inventory,
				locales: locs,
				scopes: allScopes,
				onlyUntranslated: allOnlyUntranslated,
				overwriteManual: allOverwrite,
				onProgress: (prog) => setAllProgress(prog),
				shouldAbort: () => abortTranslateAllRef.current,
				t,
			});
			if (result.aborted) {
				onNotify(
					t(
						`Terjemahkan Semua dihentikan (${result.completed}/${result.total} tugas selesai).`,
						`Translate All stopped (${result.completed}/${result.total} tasks completed).`
					),
					'warn'
				);
			} else if (result.errors.length > 0) {
				onNotify(
					t(
						`Selesai dengan ${result.errors.length} catatan. Contoh: ${result.errors[0]}`,
						`Finished with ${result.errors.length} notice(s). Example: ${result.errors[0]}`
					),
					'warn'
				);
			} else if (result.total === 0) {
				onNotify(
					t(
						'Semua item pada cakupan yang dipilih sudah 100% diterjemahkan.',
						'All items in the selected scopes are already 100% translated.'
					)
				);
			} else {
				onNotify(
					t(
						`Terjemahkan Semua selesai (${result.completed} tugas berhasil diproses).`,
						`Translate All completed (${result.completed} tasks processed successfully).`
					)
				);
			}
			window.dispatchEvent(new CustomEvent('mlbs:refresh'));
			if (mode === 'posts') loadPosts(page);
		} catch (err) {
			onNotify(err?.message || t('Gagal menjalankan Terjemahkan Semua.', 'Translate All failed.'), 'err');
		} finally {
			setAllRunning(false);
		}
	};

	const stopTranslateAll = () => {
		abortTranslateAllRef.current = true;
		setAllProgress((prev) => ({
			...(prev || {}),
			label: t('Menghentikan setelah langkah saat ini...', 'Stopping after current step...'),
		}));
	};

	const loadPosts = (targetPage = page, silent = false) => {
		if (!silent) {
			setLoading(true);
		}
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
			.finally(() => {
				if (!silent) {
					setLoading(false);
				}
			});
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
				.then((data) => {
					editInitialRef.current = { ...(data?.translations || {}) };
					setEditorData(data);
				})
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
		const initial = editInitialRef.current || {};
		const current = editorData.translations || {};
		const changedTranslations = {};
		Object.keys(current).forEach((k) => {
			const prevVal = String(initial[k] ?? '');
			const nextVal = String(current[k] ?? '');
			if (nextVal !== prevVal) {
				changedTranslations[k] = nextVal;
			}
		});
		// Never submit unrendered elementor_fields from this modal (prevents silently locking Elementor widgets).
		api.saveManualPostTranslation(editorData.post_id, editorData.locale, changedTranslations, {})
			.then(() => {
				onNotify(t('Terjemahan manual tersimpan dan dikunci dari penimpaan AI.', 'Manual translation saved and locked from AI overwrite.'));
				editInitialRef.current = null;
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
		{ value: 'slugs', label: t('Slug URL', 'URL Slugs') },
		{ value: 'seo', label: t('SEO & Meta', 'SEO & Meta') },
		{ value: 'taxonomies', label: t('Situs & Taksonomi', 'Site & Taxonomies') },
		...(canManage ? [{ value: 'admin-texts', label: t('Opsi Tema & Plugin', 'Theme & Plugin Options') }] : []),
		{ value: 'menus', label: t('Menu & Media', 'Menus & Media') },
		{ value: 'visual', label: t('String Visual', 'Visual Strings') },
		...(canManage ? [{ value: 'io', label: t('Ekspor / Impor', 'Export / Import') }] : []),
	];

	const activeAllLocales = allLangMode === 'all' ? targets : [targetLocale].filter(Boolean);
	const syncSummary = buildSyncTranslationSummary({
		inventory,
		locales: activeAllLocales,
		scopes: allScopes,
		onlyUntranslated: allOnlyUntranslated,
		overwriteManual: allOverwrite,
		t,
	});
	const selectedTypeLabel = getSelectedTypeLabel();
	const selectedLocaleLabel = catalog?.[targetLocale]?.native || targetLocale;
	const bulkActiveLocales = bulkLangMode === 'all' ? targets : [targetLocale].filter(Boolean);
	const bulkSummary = buildBulkListTasks({
		items: bulkScanData?.items || [],
		locales: bulkActiveLocales,
		transStatus,
		overwriteManual: bulkOverwrite,
	});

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
							'Terjemahkan artikel, halaman, CPT, Slug URL, SEO Meta, menu, widget, taksonomi, dan string visual memakai API AI Anda atau edit manual side-by-side.',
							'Translate posts, pages, CPTs, URL slugs, SEO metadata, menus, widgets, taxonomies, and visual strings with your BYOK AI key or side-by-side manual editing.'
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					{canManage && (
						<Button
							variant="primary"
							disabled={allRunning || targets.length === 0}
							onClick={openTranslateAllModal}
						>
							<Sparkles size={15} strokeWidth={1.75} aria-hidden="true" />
							{allRunning
								? t('Menerjemahkan...', 'Translating...')
								: t(`Terjemahkan semua (${targets.length})`, `Translate all (${targets.length})`)}
						</Button>
					)}
					<select
						className={ui.select}
						style={{ width: 'auto', maxWidth: '260px' }}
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

			{allRunning && allProgress && (
				<section className="mlbs-card" style={{ marginBottom: '14px', borderColor: 'var(--ui-accent, #10b981)' }}>
					<div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '12px', flexWrap: 'wrap' }}>
						<div>
							<strong style={{ display: 'block', fontSize: '13.5px' }}>
								{allProgress.heading || t('Menjalankan Terjemahkan Semua (Sesi Browser Aktif)', 'Running Translate All (Active Browser Session)')}
							</strong>
							<span className="mlbs-num" style={{ fontSize: '12.5px', color: 'var(--ui-ink-muted)' }}>
								{allProgress.completed} / {allProgress.total} ({allProgress.pct}%) · {allProgress.label}
							</span>
						</div>
						<Button variant="secondary" size="sm" onClick={stopTranslateAll}>
							<Square size={12} strokeWidth={2} aria-hidden="true" />
							{t('Hentikan', 'Stop')}
						</Button>
					</div>
					<div
						style={{
							marginTop: '10px',
							height: '8px',
							borderRadius: '999px',
							background: 'var(--ui-border, #e2e8f0)',
							overflow: 'hidden',
						}}
					>
						<div
							style={{
								height: '100%',
								width: `${Math.min(100, Math.max(0, Number(allProgress.pct || 0)))}%`,
								background: 'var(--ui-accent, #10b981)',
								transition: 'width 0.2s ease',
							}}
						/>
					</div>
				</section>
			)}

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
					<div className={ui.toolbar}>
						<div className={ui.toolbarGroup}>
							<select
								className={ui.select}
								style={{ maxWidth: '210px' }}
								aria-label={t('Pilih tipe konten', 'Select content type')}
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
								style={{ maxWidth: '185px' }}
								aria-label={t('Filter status terjemahan', 'Filter translation status')}
								value={transStatus}
								onChange={(e) => setTransStatus(e.target.value)}
							>
								<option value="all">{t('Semua status', 'All statuses')}</option>
								<option value="untranslated">{t('Belum diterjemahkan', 'Untranslated')}</option>
								<option value="translated">{t('Sudah diterjemahkan', 'Translated')}</option>
								<option value="manual">{t('Edit manual', 'Manual')}</option>
								<option value="outdated">{t('Perlu diperbarui', 'Outdated')}</option>
							</select>

							<div className={`${ui.searchWrap} ${ui.toolbarSearchWrap}`}>
								<SearchField
									label={t('Cari judul konten', 'Search content')}
									placeholder={t('Cari judul konten...', 'Search title...')}
									value={search}
									onValueChange={setSearch}
									onKeyDown={(e) => {
										if (e.key === 'Enter') loadPosts(1);
									}}
								/>
							</div>
							<Button variant="secondary" style={{ flexShrink: 0 }} onClick={() => loadPosts(1)}>
								{t('Cari', 'Search')}
							</Button>
						</div>
						<div className={ui.toolbarEnd}>
							<span className={ui.surfaceMeta}>
								{total} {t('item', 'items')}
							</span>
							<Button
								variant="primary"
								size="sm"
								data-testid="mlbs-bulk-list-btn"
								disabled={loading || allRunning || targets.length === 0 || (total === 0 && targets.length <= 1)}
								onClick={openBulkListModal}
							>
								<Sparkles size={14} strokeWidth={1.75} aria-hidden="true" />
								{t(`Terjemahkan semua ${selectedTypeLabel}`, `Translate all ${selectedTypeLabel}`)}
							</Button>
						</div>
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
						<div className={ui.tableBody}>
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

			{mode === 'slugs' && (
				<SlugsPanel
					targetLocale={targetLocale}
					settings={settings}
					catalog={catalog}
					uiLang={uiLang}
					onNotify={onNotify}
				/>
			)}

			{mode === 'seo' && (
				<SeoMetaPanel
					targetLocale={targetLocale}
					catalog={catalog}
					uiLang={uiLang}
					onNotify={onNotify}
				/>
			)}

			{canManage && mode === 'admin-texts' && (
				<AdminTextsPanel targetLocale={targetLocale} catalog={catalog} uiLang={uiLang} onNotify={onNotify} />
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
								<div className="mlbs-split">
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
								<label className="mlbs-label">{t('Slug URL (UTF-8)', 'URL Slug (UTF-8)')}</label>
								<div className="mlbs-split">
									<input className="mlbs-input mlbs-mono" value={editorData.source?.slug || ''} readOnly />
									<input
										className="mlbs-input mlbs-mono"
										placeholder={t('slug-url-terjemahan', 'translated-url-slug')}
										value={editorData.translations?.slug || ''}
										onChange={(e) =>
											setEditorData((prev) => ({
												...prev,
												translations: { ...prev.translations, slug: e.target.value },
											}))
										}
									/>
								</div>
							</div>
							<div>
								<label className="mlbs-label">{t('Ringkasan (Excerpt)', 'Excerpt')}</label>
								<div className="mlbs-split">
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
								<div className="mlbs-split">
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
							<div>
								<label className="mlbs-label">{t('SEO Title (Yoast / Rank Math / AIOSEO / SEOPress / Core)', 'SEO Title (Yoast / Rank Math / AIOSEO / SEOPress / Core)')}</label>
								<div className="mlbs-split">
									<input className="mlbs-input" value={editorData.source?.seo_title || ''} readOnly />
									<input
										className="mlbs-input"
										value={editorData.translations?.seo_title || ''}
										onChange={(e) =>
											setEditorData((prev) => ({
												...prev,
												translations: { ...prev.translations, seo_title: e.target.value },
											}))
										}
									/>
								</div>
							</div>
							<div>
								<label className="mlbs-label">{t('SEO Meta Deskripsi', 'SEO Meta Description')}</label>
								<div className="mlbs-split">
									<textarea className="mlbs-textarea" rows={2} value={editorData.source?.meta_description || ''} readOnly />
									<textarea
										className="mlbs-textarea"
										rows={2}
										value={editorData.translations?.meta_description || ''}
										onChange={(e) =>
											setEditorData((prev) => ({
												...prev,
												translations: { ...prev.translations, meta_description: e.target.value },
											}))
										}
									/>
								</div>
							</div>
							<div>
								<label className="mlbs-label">Focus Keyword</label>
								<div className="mlbs-split">
									<input className="mlbs-input" value={editorData.source?.focus_keyword || ''} readOnly />
									<input
										className="mlbs-input"
										value={editorData.translations?.focus_keyword || ''}
										onChange={(e) =>
											setEditorData((prev) => ({
												...prev,
												translations: { ...prev.translations, focus_keyword: e.target.value },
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
									<div className="mlbs-split">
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

			{allModalOpen && (
				<div
					className="mlbs-modal-backdrop"
					role="dialog"
					aria-modal="true"
					onClick={(e) => e.target === e.currentTarget && setAllModalOpen(false)}
				>
					<div className="mlbs-modal mlbs-modal-sm" style={{ maxWidth: '580px', width: '94vw' }}>
						<div className="mlbs-modal-head">
							<div>
								<h3>{t('Terjemahkan Semua Konten Situs', 'Translate All Site Content')}</h3>
								<div className="mlbs-row-sub">
									{t(
										'Dijalankan interaktif langsung dari sesi browser Anda (biarkan tab tetap terbuka hingga selesai).',
										'Runs interactively from your current browser session (keep this tab open until finished).'
									)}
								</div>
							</div>
							<Button variant="ghost" size="sm" onClick={() => setAllModalOpen(false)}>
								✕
							</Button>
						</div>

						<div className="mlbs-modal-body" style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
							<div>
								<div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
									<span style={{ fontWeight: 600 }}>
										{t('Pilih cakupan terjemahan (7/7 lengkap)', 'Select translation scopes (all 7 scopes)')}
									</span>
									{!loadingInv && inventory?.site_coverage && (
										<Badge tone={inventory.site_coverage.remaining_units === 0 ? 'success' : 'neutral'} size="sm" dot>
											{t(
												`Situs ${inventory.site_coverage.overall_percent}% selesai`,
												`Site ${inventory.site_coverage.overall_percent}% complete`
											)}
										</Badge>
									)}
								</div>
								<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
									{[
										{
											key: 'content',
											label: t(
												'Konten & Produk (Pos, Halaman, CPT, WooCommerce, Komentar, Penulis, Arsip)',
												'Content & Products (Posts, Pages, CPTs, WooCommerce, Comments, Authors, Archives)'
											),
										},
										{
											key: 'templates',
											label: t(
												'Blok Template, Header & Footer (Elementor Library, Block Template Part, Synced Pattern, Content Block)',
												'Templates, Headers & Footers (Elementor Library, Block Template Parts, Synced Patterns, Content Blocks)'
											),
										},
										{
											key: 'slugs',
											label: t(
												'Slug URL (UTF-8 bersih & routing Anti-404 — khusus konten publik)',
												'URL Slugs (Clean UTF-8 & Anti-404 routing — public content only)'
											),
										},
										{
											key: 'seo',
											label: t(
												'SEO & Meta (SEO Title, Meta Description, Focus Keyword, OpenGraph — khusus konten publik)',
												'SEO & Meta (SEO Title, Meta Description, Focus Keyword, OpenGraph — public content only)'
											),
										},
										{
											key: 'menusMedia',
											label: t(
												'Menu Navigasi & Media Library (Alt Text + Caption)',
												'Navigation Menus & Media Library (Alt Text + Captions)'
											),
										},
										{
											key: 'termsSite',
											label: t(
												'Kategori/Tag, Identitas Situs & Widget (Text, Custom HTML & Block Widget)',
												'Categories/Tags, Site Identity & Widgets (Text, Custom HTML & Block Widgets)'
											),
										},
										{
											key: 'optionsGettext',
											label: t(
												'Opsi Tema & Plugin (Theme/Plugin Options), Paket Bahasa Resmi WP + Plugin/Tema & Katalog .po/.mo',
												'Theme & Plugin Options, Official WP Core + Plugin/Theme Packs & Active .po/.mo Catalogs'
											),
										},
									].map((sc) => {
										const rem = syncSummary.scopeRemaining?.[sc.key] ?? 0;
										const tot = syncSummary.scopeTotals?.[sc.key] ?? 0;
										return (
											<label
												key={sc.key}
												style={{ display: 'flex', justifyContent: 'space-between', gap: '10px', alignItems: 'flex-start', cursor: 'pointer' }}
											>
												<span style={{ display: 'flex', gap: '8px', alignItems: 'flex-start' }}>
													<input
														type="checkbox"
														style={{ marginTop: '3px' }}
														checked={Boolean(allScopes[sc.key])}
														onChange={(e) => setAllScopes((s) => ({ ...s, [sc.key]: e.target.checked }))}
													/>
													<span>{sc.label}</span>
												</span>
												{!loadingInv && inventory && (
													<Badge tone={rem === 0 && tot > 0 ? 'success' : 'neutral'} size="sm">
														{tot === 0
															? '0'
															: allOnlyUntranslated && !allOverwrite
																? rem === 0
																	? t('Selesai', 'Done')
																	: t(`${rem} belum`, `${rem} left`)
																: String(tot)}
													</Badge>
												)}
											</label>
										);
									})}
								</div>
							</div>

							<div>
								<div style={{ fontWeight: 600, marginBottom: '6px' }}>{t('Target Bahasa', 'Target Languages')}</div>
								<div style={{ display: 'flex', gap: '16px', flexWrap: 'wrap' }}>
									<label style={{ display: 'inline-flex', gap: '6px', alignItems: 'center', cursor: 'pointer' }}>
										<input
											type="radio"
											name="mlbs_all_lang"
											checked={allLangMode === 'all'}
											onChange={() => setAllLangMode('all')}
										/>
										<span>{t(`Semua Bahasa (${targets.length})`, `All Languages (${targets.length})`)}</span>
									</label>
									<label style={{ display: 'inline-flex', gap: '6px', alignItems: 'center', cursor: 'pointer' }}>
										<input
											type="radio"
											name="mlbs_all_lang"
											checked={allLangMode === 'current'}
											onChange={() => setAllLangMode('current')}
										/>
										<span>{t(`Bahasa Dipilih Saja (${targetLocale})`, `Selected Language Only (${targetLocale})`)}</span>
									</label>
								</div>
							</div>

							<div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
								<label style={{ display: 'flex', gap: '8px', alignItems: 'center', cursor: 'pointer' }}>
									<input
										type="checkbox"
										checked={allOnlyUntranslated}
										onChange={(e) => setAllOnlyUntranslated(e.target.checked)}
									/>
									<span>
										{t(
											'Hanya terjemahkan item yang belum diterjemahkan atau usang (lewati yang sudah selesai)',
											'Only translate untranslated or outdated items (skip already translated)'
										)}
									</span>
								</label>
								<label style={{ display: 'flex', gap: '8px', alignItems: 'center', cursor: 'pointer' }}>
									<input
										type="checkbox"
										checked={allIncludeDrafts}
										onChange={(e) => {
											const next = e.target.checked;
											setAllIncludeDrafts(next);
											fetchTranslateAllInventory(next);
										}}
									/>
									<span>{t('Sertakan pos/halaman berstatus draf & privat', 'Include draft & private posts/pages')}</span>
								</label>
								<label style={{ display: 'flex', gap: '8px', alignItems: 'center', cursor: 'pointer' }}>
									<input
										type="checkbox"
										checked={allOverwrite}
										onChange={(e) => setAllOverwrite(e.target.checked)}
									/>
									<span>{t('Timpa terjemahan yang sudah dikunci manual', 'Overwrite manually locked translations')}</span>
								</label>
							</div>

							<div className="mlbs-source-box" style={{ fontSize: '12.5px' }}>
								{loadingInv ? t('Memindai inventaris situs...', 'Scanning site inventory...') : syncSummary.summaryText}
							</div>
							<div className="mlbs-row-sub" style={{ fontSize: '11.5px', lineHeight: 1.45 }}>
								{t(
									'Catatan: teks hardcoded langsung di file PHP tema tanpa __() atau injeksi JS pihak ketiga tidak tersimpan di database dan dapat diterjemahkan via Live Visual Editor.',
									'Note: strings hardcoded in theme PHP templates without __() or injected by third-party JS are not stored in the database and can be translated via the Live Visual Editor.'
								)}
							</div>
						</div>

						<div className="mlbs-modal-foot">
							<Button variant="secondary" onClick={() => setAllModalOpen(false)}>
								{t('Batal', 'Cancel')}
							</Button>
							<Button
								variant="primary"
								disabled={loadingInv || !inventory || (allOnlyUntranslated && !allOverwrite && syncSummary.totalSelectedItems === 0)}
								onClick={startTranslateAll}
							>
								<Sparkles size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Mulai Terjemahkan Sekarang', 'Start Translating Now')}
							</Button>
						</div>
					</div>
				</div>
			)}

			{bulkModalOpen && (
				<div
					className="mlbs-modal-backdrop"
					role="dialog"
					aria-modal="true"
					aria-labelledby="mlbs-bulk-list-modal-title"
					onClick={(e) => e.target === e.currentTarget && closeBulkListModal()}
				>
					<div className="mlbs-modal mlbs-modal-sm" style={{ maxWidth: '520px', width: '94vw' }}>
						<div className="mlbs-modal-head">
							<div>
								<h3 id="mlbs-bulk-list-modal-title">
									{t(`Terjemahkan semua ${selectedTypeLabel}`, `Translate all ${selectedTypeLabel}`)}
								</h3>
								<div className="mlbs-row-sub">
									{t(
										'Mengikuti filter aktif dan menelusuri semua halaman daftar. Biarkan tab terbuka sampai selesai.',
										'Follows the active filter across every page in the list. Keep this tab open until finished.'
									)}
								</div>
							</div>
							<Button variant="ghost" size="sm" aria-label={t('Tutup', 'Close')} onClick={closeBulkListModal}>
								✕
							</Button>
						</div>

						<div className="mlbs-modal-body" style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
							<div className="mlbs-source-box" data-testid="mlbs-bulk-list-summary" style={{ fontSize: '13px', lineHeight: 1.55 }}>
								{bulkScanning ? (
									<span>{t('Menghitung...', 'Counting...')}</span>
								) : bulkSummary.tasks.length > 0 ? (
									<div>
										<strong>
											{bulkLangMode === 'all' && bulkActiveLocales.length > 1
												? t(
														`Ada ${bulkSummary.tasks.length} tugas terjemahan ${selectedTypeLabel} di ${bulkActiveLocales.length} bahasa.`,
														`${bulkSummary.tasks.length} ${selectedTypeLabel} translation tasks across ${bulkActiveLocales.length} languages.`
													)
												: transStatus === 'all' && !bulkOverwrite
													? t(
															`Ada ${bulkSummary.tasks.length} ${selectedTypeLabel} yang belum diterjemahkan atau perlu diperbarui.`,
															`${bulkSummary.tasks.length} ${selectedTypeLabel} are untranslated or outdated.`
														)
													: t(
															`Ada ${bulkSummary.tasks.length} ${selectedTypeLabel} yang siap diterjemahkan ke ${selectedLocaleLabel}.`,
															`${bulkSummary.tasks.length} ${selectedTypeLabel} ready to translate to ${selectedLocaleLabel}.`
														)}
										</strong>
										{(bulkScanData?.excludedCount > 0 || bulkSummary.skippedManual > 0 || bulkSummary.skippedTranslated > 0) && (
											<div style={{ marginTop: '4px', fontSize: '12px', color: 'var(--ui-ink-muted)' }}>
												{[
													bulkSummary.skippedTranslated > 0
														? t(`${bulkSummary.skippedTranslated} sudah diterjemahkan`, `${bulkSummary.skippedTranslated} already translated`)
														: null,
													bulkSummary.skippedManual > 0
														? t(`${bulkSummary.skippedManual} manual dilewati`, `${bulkSummary.skippedManual} manual skipped`)
														: null,
													bulkScanData?.excludedCount > 0
														? t(`${bulkScanData.excludedCount} dikecualikan`, `${bulkScanData.excludedCount} excluded`)
														: null,
												]
													.filter(Boolean)
													.join(' · ')}
											</div>
										)}
										{bulkScanData?.truncated && (
											<div style={{ marginTop: '4px', fontSize: '12px', color: 'var(--ui-warning)' }}>
												{t('Dibatasi maksimal 5.000 item per sesi.', 'Capped at 5,000 items per session.')}
											</div>
										)}
									</div>
								) : bulkSummary.skippedManual > 0 && !bulkOverwrite ? (
									<span>
										{t(
											`Ada ${bulkSummary.skippedManual} item manual yang dilewati. Centang "Timpa terjemahan manual" di bawah jika ingin menerjemahkannya ulang.`,
											`${bulkSummary.skippedManual} manually locked items are skipped. Check "Overwrite manually locked translations" below to re-translate them.`
										)}
									</span>
								) : (
									<span>
										{t(
											`Semua ${selectedTypeLabel} pada filter ini sudah diterjemahkan.`,
											`All ${selectedTypeLabel} matching this filter are already translated.`
										)}
									</span>
								)}
							</div>

							<div>
								<div style={{ fontWeight: 600, marginBottom: '6px' }}>{t('Target bahasa', 'Target languages')}</div>
								<div style={{ display: 'flex', gap: '16px', flexWrap: 'wrap' }}>
									<label style={{ display: 'inline-flex', gap: '6px', alignItems: 'center', cursor: 'pointer' }}>
										<input
											type="radio"
											name="mlbs_bulk_list_lang"
											checked={bulkLangMode === 'current'}
											onChange={() => handleBulkLangModeChange('current')}
										/>
										<span>{t(`${selectedLocaleLabel} saja`, `${selectedLocaleLabel} only`)}</span>
									</label>
									{targets.length > 1 && (
										<label style={{ display: 'inline-flex', gap: '6px', alignItems: 'center', cursor: 'pointer' }}>
											<input
												type="radio"
												name="mlbs_bulk_list_lang"
												checked={bulkLangMode === 'all'}
												onChange={() => handleBulkLangModeChange('all')}
											/>
											<span>{t(`Semua bahasa (${targets.length})`, `All languages (${targets.length})`)}</span>
										</label>
									)}
								</div>
							</div>

							<label style={{ display: 'flex', gap: '8px', alignItems: 'center', cursor: 'pointer' }}>
								<input
									type="checkbox"
									checked={bulkOverwrite}
									onChange={(e) => setBulkOverwrite(e.target.checked)}
								/>
								<span>{t('Timpa terjemahan manual', 'Overwrite manually locked translations')}</span>
							</label>
						</div>

						<div className="mlbs-modal-foot">
							<Button variant="secondary" onClick={closeBulkListModal}>
								{t('Batal', 'Cancel')}
							</Button>
							<Button
								variant="primary"
								data-testid="mlbs-bulk-list-confirm"
								disabled={bulkScanning || bulkSummary.tasks.length === 0}
								onClick={startBulkListTranslate}
							>
								<Sparkles size={14} strokeWidth={1.75} aria-hidden="true" />
								{t('Mulai terjemahkan', 'Start translating')}
							</Button>
						</div>
					</div>
				</div>
			)}
		</div>
	);
}
