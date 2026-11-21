import { useEffect, useState } from '@wordpress/element';
import { api } from '../api/client';

export default function GlossaryTab({ settings, catalog, onNotify }) {
	const targets = settings.target_locales || [];
	const [terms, setTerms] = useState([]);
	const [loading, setLoading] = useState(true);
	const [search, setSearch] = useState('');

	const [form, setForm] = useState({
		source_term: '',
		target_term: '',
		target_locale: '*',
		lock_term: false,
		case_sensitive: false,
		notes: '',
	});
	const [saving, setSaving] = useState(false);

	// CSV Import panel toggle
	const [showImport, setShowImport] = useState(false);
	const [csvText, setCsvText] = useState('');
	const [importing, setImporting] = useState(false);

	const loadTerms = (q = search) => {
		setLoading(true);
		api.listGlossary(q ? { search: q } : {})
			.then((res) => setTerms(res.terms || []))
			.catch((e) => onNotify(e.message || 'Gagal memuat glosarium.', 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		loadTerms('');
	}, []);

	const addTerm = (e) => {
		e.preventDefault();
		if (!form.source_term.trim()) {
			onNotify('Istilah sumber wajib diisi.', 'err');
			return;
		}
		setSaving(true);
		api.saveGlossaryTerm(form)
			.then((res) => {
				if (res.ok) {
					setForm({
						source_term: '',
						target_term: '',
						target_locale: '*',
						lock_term: false,
						case_sensitive: false,
						notes: '',
					});
					onNotify('Istilah glosarium berhasil disimpan.');
					loadTerms();
				}
			})
			.catch((err) => onNotify(err.message || 'Gagal menyimpan istilah.', 'err'))
			.finally(() => setSaving(false));
	};

	const removeTerm = (id) => {
		api.deleteGlossaryTerm(id)
			.then(() => {
				setTerms((prev) => prev.filter((t) => Number(t.id) !== Number(id)));
				onNotify('Istilah dihapus dari glosarium.');
			})
			.catch((err) => onNotify(err.message || 'Gagal menghapus istilah.', 'err'));
	};

	const exportCsv = () => {
		api.exportGlossaryCsv()
			.then((res) => {
				const blob = new Blob([res.csv || ''], { type: 'text/csv;charset=utf-8;' });
				const url = URL.createObjectURL(blob);
				const a = document.createElement('a');
				a.href = url;
				a.download = 'multibasa-glossary.csv';
				document.body.appendChild(a);
				a.click();
				document.body.removeChild(a);
				URL.revokeObjectURL(url);
				onNotify('Glosarium diekspor ke multibasa-glossary.csv.');
			})
			.catch((err) => onNotify(err.message || 'Gagal mengekspor CSV.', 'err'));
	};

	const importCsv = () => {
		if (!csvText.trim()) {
			onNotify('Tempel isi CSV terlebih dahulu.', 'err');
			return;
		}
		setImporting(true);
		api.importGlossaryCsv(csvText)
			.then((res) => {
				onNotify(`${res.imported || 0} istilah berhasil diimpor.`);
				setCsvText('');
				setShowImport(false);
				loadTerms();
			})
			.catch((err) => onNotify(err.message || 'Gagal mengimpor CSV.', 'err'))
			.finally(() => setImporting(false));
	};

	return (
		<>
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">Glosarium &amp; Istilah Terkunci (Brand Terms)</h2>
						<p className="mlbs-card-desc">
							Jaga konsistensi nama merek, istilah teknis, atau padanan khusus agar AI selalu mengikuti aturan terminologi Anda.
						</p>
					</div>
					<div style={{ display: 'flex', gap: '8px' }}>
						<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={exportCsv}>
							Ekspor CSV
						</button>
						<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => setShowImport((v) => !v)}>
							{showImport ? 'Tutup Impor' : 'Impor CSV'}
						</button>
					</div>
				</div>

				{showImport && (
					<div
						style={{
							background: 'var(--ui-canvas)',
							border: '1px solid var(--ui-border)',
							borderRadius: '8px',
							padding: '14px',
							marginBottom: '16px',
						}}
					>
						<div className="mlbs-row-label" style={{ marginBottom: '4px' }}>
							Impor CSV Glosarium
						</div>
						<div className="mlbs-row-help" style={{ marginBottom: '8px' }}>
							Format header: <code className="mlbs-mono">source_term,target_term,target_locale,lock_term,case_sensitive,notes</code>
						</div>
						<textarea
							className="mlbs-textarea mlbs-mono"
							style={{ maxWidth: '100%' }}
							rows={4}
							placeholder={'source_term,target_term,target_locale,lock_term,case_sensitive,notes\nMultiBasa,,*,1,1,Nama brand\nOngkir,Shipping fee,en_US,0,0,Istilah toko'}
							value={csvText}
							onChange={(e) => setCsvText(e.target.value)}
						/>
						<div className="mlbs-actions" style={{ marginTop: '10px' }}>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" disabled={importing} onClick={importCsv}>
								{importing ? 'Mengimpor...' : 'Proses Impor CSV'}
							</button>
						</div>
					</div>
				)}

				<form onSubmit={addTerm}>
					<div className="mlbs-row">
						<div>
							<div className="mlbs-row-label">Istilah Asli</div>
							<div className="mlbs-row-help">Kata atau frasa yang muncul di konten asli.</div>
						</div>
						<input
							type="text"
							className="mlbs-input"
							placeholder="Contoh: MultiBasa atau Keranjang Belanja"
							value={form.source_term}
							onChange={(e) => setForm({ ...form, source_term: e.target.value })}
						/>
					</div>

					<div className="mlbs-row">
						<div>
							<div className="mlbs-row-label">Aturan Terjemahan</div>
							<div className="mlbs-row-help">Kunci agar tidak diterjemahkan, atau tentukan terjemahan wajib.</div>
						</div>
						<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
							<label>
								<input
									type="checkbox"
									checked={form.lock_term}
									onChange={(e) => setForm({ ...form, lock_term: e.target.checked })}
								/>{' '}
								Jangan terjemahkan istilah ini (Kunci nama brand / kode produk)
							</label>
							{!form.lock_term && (
								<input
									type="text"
									className="mlbs-input"
									placeholder="Padanan terjemahan wajib..."
									value={form.target_term}
									onChange={(e) => setForm({ ...form, target_term: e.target.value })}
								/>
							)}
						</div>
					</div>

					<div className="mlbs-row">
						<div>
							<div className="mlbs-row-label">Berlaku Untuk Bahasa</div>
							<div className="mlbs-row-help">Pilih semua bahasa (*) atau spesifik satu bahasa target.</div>
						</div>
						<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', alignItems: 'center' }}>
							<select
								className="mlbs-select"
								style={{ maxWidth: '220px' }}
								value={form.target_locale}
								onChange={(e) => setForm({ ...form, target_locale: e.target.value })}
							>
								<option value="*">Semua Bahasa (*)</option>
								{targets.map((loc) => (
									<option key={loc} value={loc}>
										{catalog?.[loc]?.native || loc} ({loc})
									</option>
								))}
							</select>
							<input
								type="text"
								className="mlbs-input"
								style={{ maxWidth: '250px' }}
								placeholder="Catatan singkat (opsional)"
								value={form.notes}
								onChange={(e) => setForm({ ...form, notes: e.target.value })}
							/>
						</div>
					</div>

					<div className="mlbs-actions">
						<button type="submit" className="mlbs-btn mlbs-btn-primary" disabled={saving}>
							{saving ? 'Menyimpan...' : 'Tambah ke Glosarium'}
						</button>
					</div>
				</form>
			</div>

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">Daftar Istilah Aktif ({terms.length})</h2>
					</div>
					<div style={{ display: 'flex', gap: '8px' }}>
						<input
							type="search"
							className="mlbs-input"
							style={{ maxWidth: '220px' }}
							placeholder="Cari istilah..."
							value={search}
							onChange={(e) => setSearch(e.target.value)}
						/>
						<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => loadTerms(search)}>
							Cari
						</button>
					</div>
				</div>

				{loading ? (
					<p className="mlbs-card-desc">Memuat daftar glosarium...</p>
				) : terms.length === 0 ? (
					<p className="mlbs-card-desc">Belum ada istilah di glosarium. Tambahkan nama merek atau istilah penting di atas.</p>
				) : (
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th>Istilah Asli</th>
									<th>Padanan / Mode</th>
									<th>Bahasa</th>
									<th>Catatan</th>
									<th style={{ width: '90px' }}>Aksi</th>
								</tr>
							</thead>
							<tbody>
								{terms.map((t) => (
									<tr key={t.id}>
										<td>
											<strong>{t.source_term}</strong>
										</td>
										<td>
											{Number(t.lock_term) === 1 ? (
												<span className="mlbs-badge is-ok">Terkunci (Tidak Diterjemahkan)</span>
											) : (
												<span>{t.target_term}</span>
											)}
										</td>
										<td className="mlbs-mono">{t.target_locale}</td>
										<td style={{ color: 'var(--ui-ink-sec)' }}>{t.notes || '—'}</td>
										<td>
											<button
												type="button"
												className="mlbs-btn mlbs-btn-sm mlbs-btn-danger"
												onClick={() => removeTerm(t.id)}
											>
												Hapus
											</button>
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
