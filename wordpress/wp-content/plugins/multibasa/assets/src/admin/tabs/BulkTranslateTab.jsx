import { useEffect, useRef, useState } from '@wordpress/element';
import { api } from '../api/client';

export default function BulkTranslateTab({ settings, catalog, onNotify }) {
	const targets = settings.target_locales || [];
	const [postType, setPostType] = useState('post');
	const [targetLocale, setTargetLocale] = useState(targets[0] || 'en_US');
	const [search, setSearch] = useState('');
	const [posts, setPosts] = useState([]);
	const [postTypes, setPostTypes] = useState(['post', 'page']);
	const [selected, setSelected] = useState([]);
	const [loading, setLoading] = useState(false);

	// Live async job state
	const [activeJob, setActiveJob] = useState(null);
	const pollRef = useRef(null);

	// Side-by-side manual edit modal
	const [editorData, setEditorData] = useState(null);
	const [savingEdit, setSavingEdit] = useState(false);

	const loadPosts = () => {
		setLoading(true);
		api.listPosts({ post_type: postType, search })
			.then((res) => {
				setPosts(res.items || []);
				if (res.post_types?.length) setPostTypes(res.post_types);
				setSelected([]);
			})
			.catch((e) => onNotify(e.message || 'Gagal memuat daftar konten.', 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(loadPosts, [postType]);

	// Poll & drive AJAX tick heartbeat for active bulk translation job
	useEffect(() => {
		if (!activeJob || ['completed', 'failed', 'cancelled', 'paused'].includes(activeJob.status)) {
			if (pollRef.current) clearInterval(pollRef.current);
			return;
		}
		pollRef.current = setInterval(() => {
			api.tickJob(activeJob.id)
				.then((res) => {
					if (res.job) {
						setActiveJob(res.job);
						if (res.job.status === 'completed') {
							onNotify('Terjemahan massal selesai.');
							loadPosts();
						}
					}
				})
				.catch(() => {});
		}, 2500);
		return () => clearInterval(pollRef.current);
	}, [activeJob?.id, activeJob?.status]);

	const toggleSelect = (id) => {
		setSelected((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
	};

	const startBulk = () => {
		if (!targetLocale || selected.length === 0) {
			onNotify('Pilih minimal 1 konten dan bahasa target.', 'err');
			return;
		}
		const jobType = postType === 'product' ? 'woocommerce' : 'posts';
		api.startJob({ job_type: jobType, target_locale: targetLocale, ids: selected })
			.then((res) => {
				if (res.job) {
					setActiveJob(res.job);
					onNotify(`Antrean #${res.job.id} dimulai untuk ${selected.length} konten.`);
				}
			})
			.catch((e) => onNotify(e.message || 'Gagal memulai antrean.', 'err'));
	};

	const controlJob = (action) => {
		if (!activeJob) return;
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
		api.saveManualPostTranslation(editorData.post_id, editorData.locale, editorData.translations)
			.then(() => {
				onNotify('Edit manual tersimpan dan terkunci dari penimpaan AI.');
				setEditorData(null);
				loadPosts();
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
								{activeJob.processed_items} / {activeJob.total_items} selesai ({pct}%) · Status: <strong>{activeJob.status}</strong>
							</p>
						</div>
						<div style={{ display: 'flex', gap: '6px' }}>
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
					{activeJob.last_error && <p style={{ color: 'var(--ui-danger)', fontSize: '12px', margin: 0 }}>{activeJob.last_error}</p>}
				</div>
			)}

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">Terjemahan Konten, Produk &amp; Editor Side-by-Side</h2>
						<p className="mlbs-card-desc">Terjemahkan satuan atau massal di latar belakang. Edit manual otomatis dikunci agar tidak tertimpa AI.</p>
					</div>
				</div>

				<div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginBottom: '14px', alignItems: 'center' }}>
					<select className="mlbs-select" style={{ maxWidth: '170px' }} value={postType} onChange={(e) => setPostType(e.target.value)}>
						{postTypes.map((pt) => (
							<option key={pt} value={pt}>
								{pt}
							</option>
						))}
					</select>
					<select
						className="mlbs-select"
						style={{ maxWidth: '190px' }}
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
					<input
						type="search"
						className="mlbs-input"
						style={{ maxWidth: '220px' }}
						placeholder="Cari judul..."
						value={search}
						onChange={(e) => setSearch(e.target.value)}
					/>
					<button type="button" className="mlbs-btn" onClick={loadPosts}>
						Cari
					</button>
					<button
						type="button"
						className="mlbs-btn mlbs-btn-primary"
						disabled={selected.length === 0}
						onClick={startBulk}
					>
						Terjemahkan Terpilih ({selected.length})
					</button>
				</div>

				{loading ? (
					<p className="mlbs-card-desc">Memuat daftar konten...</p>
				) : (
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
												<div style={{ fontSize: '11.5px', color: 'var(--ui-ink-muted)' }}>
													#{p.id} · {p.status}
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
												<div style={{ display: 'flex', gap: '6px' }}>
													<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => openEditor(p.id)}>
														Edit Side-by-Side
													</button>
												</div>
											</td>
										</tr>
									);
								})}
							</tbody>
						</table>
					</div>
				)}
			</div>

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
							{['post_title', 'slug', 'post_excerpt', 'post_content'].map((field) => (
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
												className={`mlbs-input ${field === 'slug' ? 'mlbs-mono' : ''}`}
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
