import { useEffect, useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';

export default function GlossaryTab({ settings, catalog, uiLang = 'id', onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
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

	const [showImport, setShowImport] = useState(false);
	const [csvText, setCsvText] = useState('');
	const [importing, setImporting] = useState(false);

	const loadTerms = (q = search) => {
		setLoading(true);
		api.listGlossary(q ? { search: q } : {})
			.then((res) => setTerms(res.terms || []))
			.catch((e) => onNotify(e.message || t('Gagal memuat glosarium.', 'Failed to load glossary.'), 'err'))
			.finally(() => setLoading(false));
	};

	useEffect(() => {
		loadTerms('');
	}, []);

	const addTerm = (e) => {
		e.preventDefault();
		if (!form.source_term.trim()) {
			onNotify(t('Istilah sumber wajib diisi.', 'Source term is required.'), 'err');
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
					onNotify(t('Istilah glosarium berhasil disimpan.', 'Glossary term saved.'));
					loadTerms();
				}
			})
			.catch((err) => onNotify(err.message || t('Gagal menyimpan istilah.', 'Failed to save term.'), 'err'))
			.finally(() => setSaving(false));
	};

	const removeTerm = (id) => {
		api.deleteGlossaryTerm(id)
			.then(() => {
				setTerms((prev) => prev.filter((item) => Number(item.id) !== Number(id)));
				onNotify(t('Istilah dihapus dari glosarium.', 'Term removed from glossary.'));
			})
			.catch((err) => onNotify(err.message || t('Gagal menghapus istilah.', 'Failed to remove term.'), 'err'));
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
				onNotify(t('Glosarium diekspor ke multibasa-glossary.csv.', 'Glossary exported to multibasa-glossary.csv.'));
			})
			.catch((err) => onNotify(err.message || t('Gagal mengekspor CSV.', 'Failed to export CSV.'), 'err'));
	};

	const importCsv = () => {
		if (!csvText.trim()) {
			onNotify(t('Tempel isi CSV terlebih dahulu.', 'Paste CSV content first.'), 'err');
			return;
		}
		setImporting(true);
		api.importGlossaryCsv(csvText)
			.then((res) => {
				onNotify(t(`${res.imported || 0} istilah berhasil diimpor.`, `${res.imported || 0} terms imported.`));
				setCsvText('');
				setShowImport(false);
				loadTerms();
			})
			.catch((err) => onNotify(err.message || t('Gagal mengimpor CSV.', 'Failed to import CSV.'), 'err'))
			.finally(() => setImporting(false));
	};

	return (
		<>
			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t('Glosarium & Istilah Terkunci (Brand Terms)', 'Glossary & Locked Brand Terms')}</h2>
						<p className="mlbs-card-desc">
							{t(
								'Jaga konsistensi nama merek, istilah teknis, atau padanan khusus agar AI selalu mengikuti aturan terminologi Anda.',
								'Keep brand names, technical terms, and preferred translations consistent across all AI batches.'
							)}
						</p>
					</div>
					<div style={{ display: 'flex', gap: '8px' }}>
						<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={exportCsv}>
							{t('Ekspor CSV', 'Export CSV')}
						</button>
						<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => setShowImport((v) => !v)}>
							{showImport ? t('Tutup Impor', 'Close Import') : t('Impor CSV', 'Import CSV')}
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
							{t('Impor CSV Glosarium', 'Import Glossary CSV')}
						</div>
						<div className="mlbs-row-help" style={{ marginBottom: '8px' }}>
							{t('Format header:', 'Header format:')}{' '}
							<code className="mlbs-mono">source_term,target_term,target_locale,lock_term,case_sensitive,notes</code>
						</div>
						<textarea
							className="mlbs-textarea mlbs-mono"
							style={{ maxWidth: '100%' }}
							rows={4}
							placeholder={'source_term,target_term,target_locale,lock_term,case_sensitive,notes\nMultiBasa,,*,1,1,Brand name\nOngkir,Shipping fee,en_US,0,0,Store term'}
							value={csvText}
							onChange={(e) => setCsvText(e.target.value)}
						/>
						<div className="mlbs-actions" style={{ marginTop: '10px' }}>
							<button type="button" className="mlbs-btn mlbs-btn-primary mlbs-btn-sm" disabled={importing} onClick={importCsv}>
								{importing ? t('Mengimpor...', 'Importing...') : t('Proses Impor CSV', 'Run CSV Import')}
							</button>
						</div>
					</div>
				)}

				<form onSubmit={addTerm}>
					<div className="mlbs-row">
						<div>
							<div className="mlbs-row-label">{t('Istilah Asli', 'Source Term')}</div>
							<div className="mlbs-row-help">{t('Kata atau frasa yang muncul di konten asli.', 'Word or phrase appearing in your original content.')}</div>
						</div>
						<input
							type="text"
							className="mlbs-input"
							placeholder={t('Contoh: MultiBasa atau Keranjang Belanja', 'Example: MultiBasa or Shopping Cart')}
							value={form.source_term}
							onChange={(e) => setForm({ ...form, source_term: e.target.value })}
						/>
					</div>

					<div className="mlbs-row">
						<div>
							<div className="mlbs-row-label">{t('Aturan Terjemahan', 'Translation Rule')}</div>
							<div className="mlbs-row-help">{t('Kunci agar tidak diterjemahkan, atau tentukan terjemahan wajib.', 'Lock to keep untranslated, or specify an exact translation.')}</div>
						</div>
						<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
							<label>
								<input
									type="checkbox"
									checked={form.lock_term}
									onChange={(e) => setForm({ ...form, lock_term: e.target.checked })}
								/>{' '}
								{t('Jangan terjemahkan istilah ini (Kunci nama brand / kode produk)', 'Do not translate this term (Lock brand name / product SKU)')}
							</label>
							{!form.lock_term && (
								<input
									type="text"
									className="mlbs-input"
									placeholder={t('Padanan terjemahan wajib...', 'Required translation...')}
									value={form.target_term}
									onChange={(e) => setForm({ ...form, target_term: e.target.value })}
								/>
							)}
						</div>
					</div>

					<div className="mlbs-row">
						<div>
							<div className="mlbs-row-label">{t('Berlaku Untuk Bahasa', 'Applies to Language')}</div>
							<div className="mlbs-row-help">{t('Pilih semua bahasa (*) atau spesifik satu bahasa target.', 'Apply to all languages (*) or a specific target locale.')}</div>
						</div>
						<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', alignItems: 'center' }}>
							<select
								className="mlbs-select"
								style={{ maxWidth: '220px' }}
								value={form.target_locale}
								onChange={(e) => setForm({ ...form, target_locale: e.target.value })}
							>
								<option value="*">{t('Semua Bahasa (*)', 'All Languages (*)')}</option>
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
								placeholder={t('Catatan singkat (opsional)', 'Short note (optional)')}
								value={form.notes}
								onChange={(e) => setForm({ ...form, notes: e.target.value })}
							/>
						</div>
					</div>

					<div className="mlbs-actions">
						<button type="submit" className="mlbs-btn mlbs-btn-primary" disabled={saving}>
							{saving ? t('Menyimpan...', 'Saving...') : t('Tambah ke Glosarium', 'Add to Glossary')}
						</button>
					</div>
				</form>
			</div>

			<div className="mlbs-card">
				<div className="mlbs-card-head">
					<div>
						<h2 className="mlbs-card-title">{t(`Daftar Istilah Aktif (${terms.length})`, `Active Terms (${terms.length})`)}</h2>
					</div>
					<div style={{ display: 'flex', gap: '8px' }}>
						<input
							type="search"
							className="mlbs-input"
							style={{ maxWidth: '220px' }}
							placeholder={t('Cari istilah...', 'Search terms...')}
							value={search}
							onChange={(e) => setSearch(e.target.value)}
						/>
						<button type="button" className="mlbs-btn mlbs-btn-sm" onClick={() => loadTerms(search)}>
							{t('Cari', 'Search')}
						</button>
					</div>
				</div>

				{loading ? (
					<p className="mlbs-card-desc">{t('Memuat daftar glosarium...', 'Loading glossary terms...')}</p>
				) : terms.length === 0 ? (
					<p className="mlbs-card-desc">
						{t(
							'Belum ada istilah di glosarium. Tambahkan nama merek atau istilah penting di atas.',
							'No glossary terms yet. Add brand names or preferred terms above.'
						)}
					</p>
				) : (
					<div className="mlbs-table-wrap">
						<table className="mlbs-table">
							<thead>
								<tr>
									<th>{t('Istilah Asli', 'Source Term')}</th>
									<th>{t('Padanan / Mode', 'Translation / Mode')}</th>
									<th>{t('Bahasa', 'Locale')}</th>
									<th>{t('Catatan', 'Notes')}</th>
									<th style={{ width: '90px' }}>{t('Aksi', 'Action')}</th>
								</tr>
							</thead>
							<tbody>
								{terms.map((item) => (
									<tr key={item.id}>
										<td>
											<strong>{item.source_term}</strong>
										</td>
										<td>
											{Number(item.lock_term) === 1 ? (
												<span className="mlbs-badge is-ok">{t('Terkunci (Tidak Diterjemahkan)', 'Locked (Untranslated)')}</span>
											) : (
												<span>{item.target_term}</span>
											)}
										</td>
										<td className="mlbs-mono">{item.target_locale}</td>
										<td style={{ color: 'var(--ui-ink-sec)' }}>{item.notes || '—'}</td>
										<td>
											<button
												type="button"
												className="mlbs-btn mlbs-btn-sm mlbs-btn-danger"
												onClick={() => removeTerm(item.id)}
											>
												{t('Hapus', 'Delete')}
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
