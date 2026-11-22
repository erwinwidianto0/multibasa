import { useState } from '@wordpress/element';
import { api } from '../api/client';

export default function LanguagesTab({
	settings,
	catalog,
	flagsUrl,
	isProActive,
	hasProModule,
	maxTargetLocales = 1,
	onUpdated,
	onNavigate,
	onNotify,
}) {
	const limit = isProActive ? 0 : Math.max(1, Number(maxTargetLocales || 1));
	const initialTargets = Array.isArray(settings.target_locales)
		? limit > 0
			? settings.target_locales.slice(0, limit)
			: settings.target_locales
		: [];
	const [form, setForm] = useState({
		source_locale: settings.source_locale || 'id_ID',
		target_locales: initialTargets,
		url_mode: settings.url_mode || 'subdirectory',
		prefix_default_locale: Boolean(settings.prefix_default_locale),
		auto_translate_slugs: Boolean(settings.auto_translate_slugs),
	});
	const [saving, setSaving] = useState(false);

	const toggleTarget = (locale) => {
		if (locale === form.source_locale) return;
		const exists = form.target_locales.includes(locale);
		if (!exists && limit > 0 && form.target_locales.length >= limit) {
			onNotify(
				'Mode Free mendukung maksimal 1 bahasa target (1 bahasa utama + 1 bahasa switch). Hapus centang bahasa saat ini untuk mengganti, atau aktifkan Lisensi Pro untuk bahasa tanpa batas.',
				'err'
			);
			return;
		}
		setForm((prev) => ({
			...prev,
			target_locales: exists
				? prev.target_locales.filter((l) => l !== locale)
				: [...prev.target_locales, locale],
		}));
	};

	const save = () => {
		setSaving(true);
		api.saveSettings(form)
			.then((res) => {
				onUpdated(res.settings);
				onNotify('Pengaturan bahasa & routing tersimpan.');
			})
			.catch((e) => onNotify(e.message || 'Gagal menyimpan.', 'err'))
			.finally(() => setSaving(false));
	};

	const entries = Object.entries(catalog || {});

	return (
		<div className="mlbs-card">
			<div className="mlbs-card-head">
				<div>
					<h2 className="mlbs-card-title">Bahasa &amp; Routing URL</h2>
					<p className="mlbs-card-desc">Pilih bahasa asal website, bahasa target, dan format URL yang ramah SEO &amp; page cache.</p>
				</div>
			</div>

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">Bahasa Utama (Asal)</div>
					<div className="mlbs-row-help">Bahasa default konten asli di WordPress Anda.</div>
				</div>
				<select
					className="mlbs-select"
					value={form.source_locale}
					onChange={(e) => {
						const src = e.target.value;
						setForm((prev) => ({
							...prev,
							source_locale: src,
							target_locales: prev.target_locales.filter((l) => l !== src),
						}));
					}}
				>
					{entries.map(([loc, meta]) => (
						<option key={loc} value={loc}>
							{meta.native} ({loc})
						</option>
					))}
				</select>
			</div>

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">Bahasa Target Aktif</div>
					<div className="mlbs-row-help">
						Terpilih: <strong className="mlbs-num">{form.target_locales.length}</strong>
						{limit > 0 ? ` / ${limit} bahasa target (Mode Free: 1 default + 1 switch)` : ' bahasa (Pro Unlimited)'}. Bahasa Arab otomatis mengaktifkan mode RTL.
						{limit > 0 && hasProModule && onNavigate && (
							<span style={{ display: 'block', marginTop: '6px' }}>
								<button
									type="button"
									className="mlbs-wiz-edit-link"
									onClick={() => onNavigate('license')}
								>
									Aktifkan Lisensi Pro untuk bahasa tanpa batas &rarr;
								</button>
							</span>
						)}
					</div>
				</div>
				<div className="mlbs-lang-grid">
					{entries
						.filter(([loc]) => loc !== form.source_locale)
						.map(([loc, meta]) => {
							const checked = form.target_locales.includes(loc);
							const atLimit = !checked && limit > 0 && form.target_locales.length >= limit;
							return (
								<label
									key={loc}
									className={`mlbs-lang-item ${checked ? 'is-selected' : ''}`}
									style={atLimit ? { opacity: 0.55 } : undefined}
								>
									<input type="checkbox" checked={checked} onChange={() => toggleTarget(loc)} />
									<img className="mlbs-flag-sm" src={`${flagsUrl}${meta.flag}.svg`} alt="" aria-hidden="true" />
									<span>
										<strong>{meta.native}</strong>
										<span style={{ display: 'block', fontSize: '11px', color: 'var(--ui-ink-muted)' }}>
											/{meta.code}/ {meta.dir === 'rtl' ? '· RTL' : ''}
										</span>
									</span>
								</label>
							);
						})}
				</div>
			</div>

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">Mode URL Multilingual</div>
					<div className="mlbs-row-help">Subdirectory (/en/produk/) disarankan untuk SEO dan kompatibel penuh dengan LiteSpeed &amp; WP Rocket.</div>
				</div>
				<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
					<label>
						<input
							type="radio"
							name="url_mode"
							checked={form.url_mode === 'subdirectory'}
							onChange={() => setForm({ ...form, url_mode: 'subdirectory' })}
						/>{' '}
						Subdirectory <code className="mlbs-mono">/en/halaman/</code> (Direkomendasikan)
					</label>
					<label>
						<input
							type="radio"
							name="url_mode"
							checked={form.url_mode === 'query'}
							onChange={() => setForm({ ...form, url_mode: 'query' })}
						/>{' '}
						Query Parameter <code className="mlbs-mono">?lang=en</code>
					</label>
				</div>
			</div>

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">Opsi SEO Slug</div>
					<div className="mlbs-row-help">
						Otomatis menerjemahkan slug URL artikel, halaman &amp; produk ke bahasa target dalam format UTF-8 asli yang bersih (termasuk Arab, Korea, Jepang, Mandarin — tanpa kode <code className="mlbs-mono">%d9%...</code>).
					</div>
				</div>
				<label>
					<input
						type="checkbox"
						checked={form.auto_translate_slugs}
						onChange={(e) => setForm({ ...form, auto_translate_slugs: e.target.checked })}
					/>{' '}
					Aktifkan terjemahan URL slug
				</label>
			</div>

			<div className="mlbs-actions">
				<button type="button" className="mlbs-btn mlbs-btn-primary" disabled={saving} onClick={save}>
					{saving ? 'Menyimpan...' : 'Simpan Pengaturan Bahasa'}
				</button>
			</div>
		</div>
	);
}
