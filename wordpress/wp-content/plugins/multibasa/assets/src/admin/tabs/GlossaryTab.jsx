import { useEffect, useId, useMemo, useState } from '@wordpress/element';
import { BookOpen, Download, Plus, Trash2, Upload } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import { Badge } from '../components/arc/badge/badge';
import { Button } from '../components/arc/button/button';
import { ConfirmMorph } from '../components/arc/confirm-morph/confirm-morph';
import { EmptyState } from '../components/arc/empty-state/empty-state';
import { Input } from '../components/arc/input/input';
import { SearchField } from '../components/arc/search-field/search-field';
import { Skeleton } from '../components/arc/skeleton/skeleton';
import { SortableDataTable } from '../components/arc/sortable-data-table/sortable-data-table';
import { Switch } from '../components/arc/switch/switch';
import { Textarea } from '../components/arc/textarea/textarea';
import ui from '../styles/ArcPage.module.css';

export default function GlossaryTab({ settings, catalog, uiLang = 'id', onNotify }) {
	const id = useId();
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

	const removeTerm = (termId) =>
		api.deleteGlossaryTerm(termId).then(() => {
			setTerms((prev) => prev.filter((item) => Number(item.id) !== Number(termId)));
			onNotify(t('Istilah dihapus dari glosarium.', 'Term removed from glossary.'));
		});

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

	const columns = useMemo(
		() => [
			{
				key: 'source_term',
				label: t('Istilah asli', 'Source term'),
				sortable: true,
			},
			{
				key: 'target_term',
				label: t('Padanan / mode', 'Translation / mode'),
				sortable: true,
				render: (_val, row) =>
					Number(row.lock_term) === 1 ? (
						<Badge tone="success" size="sm" dot>
							{t('Terkunci (tidak diterjemahkan)', 'Locked (untranslated)')}
						</Badge>
					) : (
						<span>{row.target_term || '-'}</span>
					),
			},
			{
				key: 'target_locale',
				label: t('Bahasa', 'Locale'),
				sortable: true,
				width: 110,
				render: (val) => <span className={ui.mono}>{val}</span>,
			},
			{
				key: 'notes',
				label: t('Catatan', 'Notes'),
				render: (val) => <span className={ui.mutedText}>{val || '-'}</span>,
			},
			{
				key: 'actions',
				label: t('Aksi', 'Action'),
				numeric: true,
				width: 180,
				render: (_val, row) => (
					<ConfirmMorph
						label={t('Hapus', 'Delete')}
						icon={<Trash2 size={14} strokeWidth={1.75} aria-hidden="true" />}
						prompt={t(`Hapus "${row.source_term}"?`, `Delete "${row.source_term}"?`)}
						confirmLabel={t('Hapus', 'Delete')}
						cancelLabel={t('Batal', 'Cancel')}
						pendingLabel={t('Menghapus', 'Deleting')}
						doneLabel={t('Terhapus', 'Deleted')}
						onConfirm={() => removeTerm(row.id)}
					/>
				),
			},
		],
		[uiLang]
	);

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Glosarium dan istilah terkunci', 'Glossary and locked terms')}</h2>
					<p className={ui.subtitle}>
						{t(
							'Jaga konsistensi nama merek, istilah teknis, atau padanan khusus agar AI selalu mengikuti aturan terminologi Anda.',
							'Keep brand names, technical terms, and preferred translations consistent across all AI batches.'
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					<Button variant="secondary" size="sm" onClick={exportCsv}>
						<Download size={14} strokeWidth={1.75} aria-hidden="true" />
						{t('Ekspor CSV', 'Export CSV')}
					</Button>
					<Button variant="secondary" size="sm" onClick={() => setShowImport((v) => !v)}>
						<Upload size={14} strokeWidth={1.75} aria-hidden="true" />
						{showImport ? t('Tutup impor', 'Close import') : t('Impor CSV', 'Import CSV')}
					</Button>
				</div>
			</header>

			{showImport && (
				<section className={ui.surfaceCard} aria-label={t('Impor CSV glosarium', 'Import glossary CSV')}>
					<div className={ui.surfaceHead}>
						<div className={ui.surfaceTitleGroup}>
							<h3 className={ui.surfaceTitle}>{t('Impor CSV glosarium', 'Import glossary CSV')}</h3>
							<p className={ui.surfaceMeta}>
								{t('Header:', 'Header:')}{' '}
								<code className={ui.codeChip}>source_term,target_term,target_locale,lock_term,case_sensitive,notes</code>
							</p>
						</div>
					</div>
					<div className={ui.surfaceBody}>
						<Textarea
							label={t('Isi CSV', 'CSV content')}
							rows={4}
							placeholder={'source_term,target_term,target_locale,lock_term,case_sensitive,notes\nMultiBasa,,*,1,1,Brand name\nOngkir,Shipping fee,en_US,0,0,Store term'}
							value={csvText}
							onChange={(e) => setCsvText(e.target.value)}
						/>
					</div>
					<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
						<Button variant="secondary" size="sm" loading={importing} onClick={importCsv}>
							{t('Proses impor CSV', 'Run CSV import')}
						</Button>
					</div>
				</section>
			)}

			<form className={ui.surfaceCard} onSubmit={addTerm}>
				<div className={ui.surfaceHead}>
					<div className={ui.surfaceTitleGroup}>
						<h3 className={ui.surfaceTitle}>{t('Tambah istilah baru', 'Add a new term')}</h3>
						<p className={ui.surfaceMeta}>
							{t('Berlaku otomatis untuk seluruh terjemahan AI berikutnya', 'Applied automatically to all upcoming AI translations')}
						</p>
					</div>
				</div>

				<div className={ui.rowList}>
					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Istilah asli', 'Source term')}</span>
							<p className={ui.settingHint}>
								{t('Kata atau frasa yang muncul di konten asli.', 'Word or phrase appearing in your original content.')}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<div className={ui.fieldFull}>
								<Input
									label={t('Kata atau frasa sumber', 'Source word or phrase')}
									placeholder={t('Contoh: MultiBasa atau Keranjang Belanja', 'Example: MultiBasa or Shopping Cart')}
									value={form.source_term}
									onChange={(e) => setForm({ ...form, source_term: e.target.value })}
								/>
							</div>
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span id={`${id}-lock`} className={ui.settingTitle}>
								{t('Aturan terjemahan', 'Translation rule')}
							</span>
							<p id={`${id}-lock-hint`} className={ui.settingHint}>
								{t('Kunci agar tidak diterjemahkan, atau tentukan padanan wajib.', 'Lock to keep untranslated, or specify an exact translation.')}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<Switch
								aria-labelledby={`${id}-lock`}
								aria-describedby={`${id}-lock-hint`}
								label={t('Jangan terjemahkan istilah ini (kunci nama merek)', 'Do not translate this term (lock brand name)')}
								checked={form.lock_term}
								onCheckedChange={(checked) => setForm({ ...form, lock_term: checked })}
							/>
							{!form.lock_term && (
								<div className={ui.fieldFull}>
									<Input
										label={t('Padanan terjemahan wajib', 'Required translation')}
										placeholder={t('Tulis terjemahan yang diinginkan...', 'Enter required translation...')}
										value={form.target_term}
										onChange={(e) => setForm({ ...form, target_term: e.target.value })}
									/>
								</div>
							)}
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<label htmlFor={`${id}-loc`} className={ui.settingTitle}>
								{t('Cakupan bahasa dan catatan', 'Language scope and notes')}
							</label>
							<p className={ui.settingHint}>
								{t('Pilih semua bahasa (*) atau satu bahasa target tertentu.', 'Apply to all languages (*) or a specific target locale.')}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<div className={ui.fieldRow}>
								<div className="mlbs-field" style={{ flex: '0 1 210px' }}>
									<label htmlFor={`${id}-loc`} className="mlbs-label">
										{t('Target bahasa', 'Target language')}
									</label>
									<select
										id={`${id}-loc`}
										className={ui.select}
										value={form.target_locale}
										onChange={(e) => setForm({ ...form, target_locale: e.target.value })}
									>
										<option value="*">{t('Semua bahasa (*)', 'All languages (*)')}</option>
										{targets.map((loc) => (
											<option key={loc} value={loc}>
												{catalog?.[loc]?.native || loc} ({loc})
											</option>
										))}
									</select>
								</div>
								<div className={ui.fieldGrow}>
									<Input
										label={t('Catatan singkat (opsional)', 'Short note (optional)')}
										placeholder={t('Misal: Nama produk utama', 'Example: Core product name')}
										value={form.notes}
										onChange={(e) => setForm({ ...form, notes: e.target.value })}
									/>
								</div>
							</div>
						</div>
					</div>
				</div>

				<div className={`${ui.surfaceFooter} ${ui.surfaceFooterEnd}`}>
					<Button type="submit" loading={saving}>
						<Plus size={15} strokeWidth={1.75} aria-hidden="true" />
						{t('Tambah ke glosarium', 'Add to glossary')}
					</Button>
				</div>
			</form>

			<section className={ui.surfaceCard} aria-label={t('Daftar istilah aktif', 'Active glossary terms')}>
				<div className={ui.toolbar}>
					<div className={ui.surfaceTitleGroup}>
						<h3 className={ui.surfaceTitle}>
							{t('Daftar istilah aktif', 'Active terms')}
						</h3>
						<p className={ui.surfaceMeta}>
							{t(`${terms.length} istilah tersimpan`, `${terms.length} terms stored`)}
						</p>
					</div>
					<div className={ui.toolbarGroup}>
						<div className={`${ui.searchWrap} ${ui.toolbarSearchWrap}`}>
							<SearchField
								label={t('Cari istilah', 'Search terms')}
								placeholder={t('Cari istilah...', 'Search terms...')}
								value={search}
								onValueChange={(val) => setSearch(val)}
								onKeyDown={(e) => {
									if (e.key === 'Enter') {
										e.preventDefault();
										loadTerms(search);
									}
								}}
							/>
						</div>
						<Button variant="secondary" onClick={() => loadTerms(search)}>
							{t('Cari', 'Search')}
						</Button>
					</div>
				</div>

				{loading ? (
					<div className={ui.skeletonBody}>
						<Skeleton lines={4} label={t('Memuat glosarium', 'Loading glossary')} />
					</div>
				) : terms.length === 0 ? (
					<div className={ui.emptyWrap}>
						<EmptyState
							icon={<BookOpen size={24} strokeWidth={1.75} />}
							title={t('Belum ada istilah di glosarium', 'No glossary terms yet')}
							description={t(
								'Tambahkan nama merek atau istilah penting melalui formulir di atas agar hasil AI tetap konsisten.',
								'Add brand names or preferred terms using the form above to keep AI output consistent.'
							)}
						/>
					</div>
				) : (
					<div className={ui.tableBody}>
						<SortableDataTable
							rows={terms}
							columns={columns}
							rowKey="id"
							caption={t('Daftar istilah glosarium', 'Glossary terms list')}
							defaultSort={{ key: 'source_term', direction: 'asc' }}
						/>
					</div>
				)}
			</section>
		</div>
	);
}
