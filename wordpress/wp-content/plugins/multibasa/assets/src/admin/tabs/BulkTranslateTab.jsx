import { useEffect, useRef, useState } from '@wordpress/element';
import { api } from '../api/client';

export default function BulkTranslateTab({ settings, catalog, onNotify }) {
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

	// Live async job state (+ optional multi-locale sequential queue & token cooldown countdown)
	const [activeJob, setActiveJob] = useState(null);
	const [waitSeconds, setWaitSeconds] = useState(0);
	const [remainingLocales, setRemainingLocales] = useState(0);
	const multiQueueRef = useRef({ locales: [], jobType: 'posts', ids: [] });
	const pollRef = useRef(null);
	const countdownRef = useRef(null);

	// Side-by-side manual edit modal
	const [editorData, setEditorData] = useState(null);
	const [savingEdit, setSavingEdit] = useState(false);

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
		} else {
			loadTaxonomies();
		}
	}, [mode, postType, transStatus, wcCat, wcStock, taxonomy, targetLocale]);

	// Auto-restore any active queued/running job on mount (so token-limit auto-resume continues after page refresh)
	useEffect(() => {
		api.listJobs()
			.then((res) => {
				const list = Array.isArray(res?.jobs) ? res.jobs : [];
				const live = list.find((j) => ['queued', 'running'].includes(j.status));
				if (live) {
					setActiveJob(live);
				}
			})
			.catch(() => {});
	}, []);

	// Live 1-second countdown while waiting for token/rate-limit cooldown
	useEffect(() => {
		if (countdownRef.current) clearInterval(countdownRef.current);
		if (waitSeconds <= 0) return undefined;
		countdownRef.current = setInterval(() => {
			setWaitSeconds((prev) => (prev > 1 ? prev - 1 : 0));
		}, 1000);
		return () => clearInterval(countdownRef.current);
	}, [waitSeconds > 0]);

	// Poll & drive AJAX tick heartbeat for active bulk translation job (honors token-limit cooldown & auto-resumes)
	useEffect(() => {
		if (pollRef.current) clearTimeout(pollRef.current);
		if (!activeJob || ['completed', 'failed', 'cancelled', 'paused'].includes(activeJob.status)) {
			setWaitSeconds(0);
			return undefined;
		}
		if (waitSeconds > 0) {
			return undefined;
		}

		let cancelled = false;
		pollRef.current = setTimeout(() => {
			api.tickJob(activeJob.id)
				.then((res) => {
					if (cancelled) return;
					if (res.job) {
						setActiveJob(res.job);
						if (res.waiting && Number(res.wait_seconds || 0) > 0) {
							setWaitSeconds(Number(res.wait_seconds));
							return;
						}
						if (res.job.status === 'completed') {
							setWaitSeconds(0);
							if (multiQueueRef.current.locales.length > 0) {
								const [nextLocale, ...restLocales] = multiQueueRef.current.locales;
								multiQueueRef.current.locales = restLocales;
								setRemainingLocales(restLocales.length);
								api.startJob({
									job_type: multiQueueRef.current.jobType,
									target_locale: nextLocale,
									ids: multiQueueRef.current.ids,
								})
									.then((nextRes) => {
										if (nextRes.job) {
											setActiveJob(nextRes.job);
										}
									})
									.catch((err) => onNotify(err.message || `Gagal memulai antrean untuk ${nextLocale}.`, 'err'));
							} else {
								onNotify('Terjemahan massal selesai untuk semua bahasa yang dipilih.');
								if (mode === 'posts') loadPosts(page);
								else loadTaxonomies();
							}
						}
					}
				})
				.catch(() => {
					if (!cancelled) {
						setWaitSeconds(5);
					}
				});
		}, 1800);

		return () => {
			cancelled = true;
			clearTimeout(pollRef.current);
		};
	}, [activeJob?.id, activeJob?.status, activeJob?.processed_items, activeJob?.retry_count, waitSeconds]);

	const toggleSelect = (id) => {
		setSelected((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
	};

	const toggleSelectTerm = (id) => {
		setSelectedTerms((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
	};

	const startBulk = () => {
		if (!targetLocale || selected.length === 0) {
			onNotify('Pilih minimal 1 konten dan bahasa target.', 'err');
			return;
		}
		const jobType = postType === 'product' ? 'woocommerce' : 'posts';
		multiQueueRef.current = { locales: [], jobType, ids: [] };
		setRemainingLocales(0);
		api.startJob({ job_type: jobType, target_locale: targetLocale, ids: selected })
			.then((res) => {
				if (res.job) {
					setActiveJob(res.job);
					onNotify(`Antrean #${res.job.id} dimulai untuk ${selected.length} konten (${targetLocale}).`);
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal memulai antrean.', 'err'));
	};

	const startBulkAllLanguages = () => {
		if (targets.length === 0 || selected.length === 0) {
			onNotify('Pilih minimal 1 konten dan pastikan bahasa target sudah aktif.', 'err');
			return;
		}
		const jobType = postType === 'product' ? 'woocommerce' : 'posts';
		const [firstLocale, ...restLocales] = targets;
		multiQueueRef.current = { locales: restLocales, jobType, ids: [...selected] };
		setRemainingLocales(restLocales.length);
		api.startJob({ job_type: jobType, target_locale: firstLocale, ids: selected })
			.then((res) => {
				if (res.job) {
					setActiveJob(res.job);
					onNotify(`Antrean semua bahasa (${targets.length} bahasa) dimulai untuk ${selected.length} konten.`);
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
					setActiveJob(res.job);
					onNotify(`Antrean #${res.job.id} dimulai untuk ${selectedTerms.length} istilah taksonomi.`);
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal memulai antrean taksonomi.', 'err'));
	};

	const runTranslateSite = () => {
		setBusySite(true);
		api.translateSite(targetLocale, false)
			.then((res) => {
				onNotify(res.message || 'Identitas situs & widget berhasil diterjemahkan.');
				loadTaxonomies();
			})
			.catch((e) => onNotify(e.message || 'Gagal menerjemahkan identitas situs.', 'err'))
			.finally(() => setBusySite(false));
	};

	const runSaveSiteManual = () => {
		setBusySite(true);
		api.saveManualSiteIdentity(targetLocale, siteData.blogname, siteData.blogdescription)
			.then(() => onNotify('Judul & slogan situs tersimpan dan dikunci dari penimpaan AI.'))
			.catch((e) => onNotify(e.message || 'Gagal menyimpan identitas situs.', 'err'))
			.finally(() => setBusySite(false));
	};

	const controlJob = (action) => {
		if (!activeJob) return;
		if (action === 'cancel') {
			multiQueueRef.current = { locales: [], jobType: 'posts', ids: [] };
			setRemainingLocales(0);
			setWaitSeconds(0);
		}
		if (action === 'resume') {
			setWaitSeconds(0);
		}
		api.controlJob(activeJob.id, action).then((res) => {
			if (res.job) setActiveJob(res.job);
		});
	};

	const openEditor = (postId) => {
		api.getPostTranslations(postId, targetLocale)
			.then((data) => setEditorData(data))
			.catch((e) => onNotify(e.message || 'Gagal membuka editor.', 'err'));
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

	const pct =
		activeJob && activeJob.total_items > 0
			? Math.round((activeJob.processed_items / activeJob.total_items) * 100)
			: 0;

	return (
		<>
			{activeJob && (
				<div className="mlbs-card">
					<div className="mlbs-card-head">
						<div>
							<h2 className="mlbs-card-title">
								Antrean Aktif <span className="mlbs-mono">#{activeJob.id}</span> ({activeJob.target_locale})
							</h2>
							<p className="mlbs-card-desc mlbs-num">
								{activeJob.processed_items} / {activeJob.total_items} selesai ({pct}%)
								{Number(activeJob.failed_items || 0) > 0 ? ` · ${activeJob.failed_items} gagal` : ''} · Status:{' '}
								<strong>{waitSeconds > 0 ? `menunggu kuota token (${waitSeconds} dtk)` : activeJob.status}</strong>
								{remainingLocales > 0 ? ` · Sisa antrean: ${remainingLocales} bahasa` : ''}
							</p>
						</div>
						<div style={{ display: 'flex', gap: '6px' }}>
							{waitSeconds > 0 && activeJob.status === 'queued' && (
								<button type="button" className="mlbs-btn mlbs-btn-sm mlbs-btn-primary" onClick={() => controlJob('resume')}>
									Coba Sekarang
								</button>
							)}
							{activeJob.status === 'paused' ? (
								<button type="button" className="mlbs-btn mlbs-btn-sm mlbs-btn-primary" onClick={() => controlJob('resume')}>
									Lanjutkan
								</button>
							) : (
								!['completed', 'cancelled', 'failed'].includes(activeJob.status) && (
									<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => controlJob('pause')}>
										Jeda
									</button>
								)
							)}
							{!['completed', 'cancelled'].includes(activeJob.status) && (
								<button type="button" className="mlbs-btn mlbs-btn-sm mlbs-btn-danger" onClick={() => controlJob('cancel')}>
									Batalkan
								</button>
							)}
						</div>
					</div>
					<div className="mlbs-progress">
						<div className="mlbs-progress-fill" style={{ width: `${pct}%` }} />
					</div>
					{waitSeconds > 0 && (
						<p style={{ color: '#92400E', fontSize: '12px', margin: '8px 0 0', fontWeight: 500 }}>
							Kuota token API sementara tercapai — antrean akan otomatis melanjutkan dalam <span className="mlbs-mono">{waitSeconds} detik</span> (tetap berjalan otomatis di latar belakang walau tab ditutup).
						</p>
					)}
					{activeJob.last_error && (
						<p style={{ color: waitSeconds > 0 ? 'var(--ui-ink-muted)' : 'var(--ui-danger)', fontSize: '12px', margin: '6px 0 0' }}>
							{activeJob.last_error}
						</p>
					)}
				</div>
			)}

			<div style={{ display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: '8px', marginBottom: '12px' }}>
				<div style={{ display: 'inline-flex', gap: '6px' }}>
					<button
						type="button"
						className={`mlbs-btn mlbs-btn-sm ${mode === 'posts' ? 'mlbs-btn-primary' : ''}`}
						onClick={() => setMode('posts')}
					>
						Konten &amp; Produk
					</button>
					<button
						type="button"
						className={`mlbs-btn mlbs-btn-sm ${mode === 'taxonomies' ? 'mlbs-btn-primary' : ''}`}
						onClick={() => setMode('taxonomies')}
					>
						Kategori, Tag, Widget &amp; Identitas Situs
					</button>
				</div>

				<select
					className="mlbs-select"
					style={{ maxWidth: '210px' }}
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
			</div>

			{mode === 'posts' ? (
				<div className="mlbs-card">
					<div className="mlbs-card-head">
						<div>
							<h2 className="mlbs-card-title">Terjemahan Konten, Produk &amp; Editor Side-by-Side</h2>
							<p className="mlbs-card-desc">Terjemahkan satuan atau massal di latar belakang. Edit manual otomatis dikunci agar tidak tertimpa AI.</p>
						</div>
						<span className="mlbs-badge mlbs-num">Total: {total} item</span>
					</div>

					<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: '14px', alignItems: 'center' }}>
						<select
							className="mlbs-select"
							style={{ maxWidth: '155px' }}
							value={postType}
							onChange={(e) => {
								setPostType(e.target.value);
								setWcCat('');
								setWcStock('');
								setPage(1);
							}}
						>
							{postTypes.map((pt) => (
								<option key={pt} value={pt}>
									{pt}
								</option>
							))}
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
							<option value="all">Semua Status</option>
							<option value="untranslated">Belum Diterjemahkan</option>
							<option value="outdated">Perlu Update (Outdated)</option>
							<option value="translated">Tersimpan (AI)</option>
							<option value="manual">Edit Manual</option>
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
							placeholder="Cari judul..."
							value={search}
							onChange={(e) => setSearch(e.target.value)}
						/>
						<button type="button" className="mlbs-btn" onClick={() => loadPosts(1)}>
							Cari
						</button>
						<button
							type="button"
							className="mlbs-btn mlbs-btn-primary"
							disabled={selected.length === 0}
							onClick={startBulk}
						>
							Terjemahkan ({selected.length})
						</button>
						{targets.length > 1 && (
							<button
								type="button"
								className="mlbs-btn"
								disabled={selected.length === 0}
								onClick={startBulkAllLanguages}
							>
								Semua Bahasa ({targets.length})
							</button>
						)}
					</div>

					{loading ? (
						<p className="mlbs-card-desc">Memuat daftar konten...</p>
					) : posts.length === 0 ? (
						<p className="mlbs-card-desc">Tidak ada konten yang cocok dengan filter saat ini.</p>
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
											<th>Judul Konten</th>
											<th>Status ({targetLocale})</th>
											<th>Aksi</th>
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
														<div style={{ fontSize: '11.5px', color: 'var(--ui-ink-muted)' }} className="mlbs-num">
															#{p.id} · {p.status} · {doneCount}/{targets.length} bahasa
														</div>
													</td>
													<td>
														<span
															className={`mlbs-badge ${
																st === 'translated' || st === 'manual'
																	? 'is-ok'
																	: st === 'outdated'
																		? 'is-warn'
																		: ''
															}`}
														>
															{st === 'manual'
																? 'Edit Manual'
																: st === 'translated'
																	? 'Tersimpan (AI)'
																	: st === 'outdated'
																		? 'Perlu Update'
																		: 'Belum'}
														</span>
													</td>
													<td>
														<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => openEditor(p.id)}>
															Edit Side-by-Side
														</button>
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
			) : (
				<>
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
		</>
	);
}
