import { useMemo, useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import LanguagePicker from '../components/LanguagePicker';
import ProviderGuideLinks from '../components/ProviderGuideLinks';
import SwitcherPreview from '../components/SwitcherPreview';
import SwitcherStylePicker from '../components/SwitcherStylePicker';
import { DEPRECATED_GEMINI_MODELS, GEMINI_MODELS, WIZARD_PROVIDERS as PROVIDERS } from '../utils/aiProviders';
import { groupCatalogByRegion, resolveLocaleCode } from '../utils/localeCatalog';

const BRAND_VOICES = [
	{ value: 'natural_professional', label: 'Natural & Profesional (Default)' },
	{ value: 'friendly_umkm', label: 'Ramah UMKM & Bisnis' },
	{ value: 'formal_business', label: 'Formal Korporat / B2B' },
	{ value: 'casual', label: 'Santai & Percakapan Modern' },
	{ value: 'hospitality', label: 'Pariwisata, Hotel & Kuliner' },
	{ value: 'academic', label: 'Akademis & Teknis' },
];

function CheckSvg({ size = 14 }) {
	return (
		<svg
			width={size}
			height={size}
			viewBox="0 0 24 24"
			fill="none"
			stroke="currentColor"
			strokeWidth="2.2"
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
		>
			<polyline points="20 6 9 17 4 12" />
		</svg>
	);
}

export default function SetupWizard({
	settings,
	keys,
	catalog,
	flagsUrl,
	uiLang = 'id',
	brandName = 'MultiBasa',
	primaryTab = 'content',
	onUpdated,
	onKeysUpdated,
	onNavigate,
	onNotify,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const wizardSteps = useMemo(
		() => [
			{ id: 1, num: '01', title: t('Bahasa & URL', 'Languages & URLs'), sub: t('Bahasa target & permalink', 'Target locales & permalinks') },
			{ id: 2, num: '02', title: t('Provider AI', 'AI Provider'), sub: t('API key BYOK & gaya bahasa', 'BYOK API key & brand voice') },
			{ id: 3, num: '03', title: t('Switcher & Privasi', 'Switcher & Privacy'), sub: t('Tampilan & pengaturan awal', 'Display & preferences') },
			{ id: 4, num: '04', title: t('Selesai', 'Finish'), sub: t('Tinjau & mulai terjemahkan', 'Review & start translating') },
		],
		[uiLang]
	);

	const isPreviouslyConfigured = Boolean(settings.onboarding_dismissed);
	const [step, setStep] = useState(isPreviouslyConfigured ? 4 : 1);
	const [customGeminiMode, setCustomGeminiMode] = useState(() => {
		const savedGemini = String(settings.provider_models?.gemini || '').trim();
		return Boolean(savedGemini) && !GEMINI_MODELS.some((m) => m.id === savedGemini);
	});

	const [form, setForm] = useState({
		source_locale: settings.source_locale || 'id_ID',
		target_locales: Array.isArray(settings.target_locales) ? settings.target_locales : [],
		url_mode: settings.url_mode || 'subdirectory',
		prefix_default_locale: Boolean(settings.prefix_default_locale),
		provider: settings.provider || 'gemini',
		provider_models: { ...(settings.provider_models || {}) },
		openai_base_url: settings.openai_base_url || 'https://api.openai.com/v1',
		libretranslate_url: settings.libretranslate_url || '',
		brand_voice: settings.brand_voice || 'natural_professional',
		switcher_style: settings.switcher_style || 'dropdown',
		switcher_theme: settings.switcher_theme || 'clean_light',
		switcher_show_flags: Boolean(settings.switcher_show_flags ?? true),
		switcher_show_native: Boolean(settings.switcher_show_native ?? true),
		switcher_floating: Boolean(settings.switcher_floating ?? true),
		switcher_floating_pos: settings.switcher_floating_pos || 'bottom-end',
		auto_detect_banner: Boolean(settings.auto_detect_banner),
		telemetry_opt_in: Boolean(settings.telemetry_opt_in),
	});

	const [apiKeyInput, setApiKeyInput] = useState('');
	const [testingAi, setTestingAi] = useState(false);
	const [aiTestResult, setAiTestResult] = useState(null);
	const [finishing, setFinishing] = useState(false);
	const [completed, setCompleted] = useState(isPreviouslyConfigured);

	const catalogEntries = useMemo(() => Object.entries(catalog || {}), [catalog]);
	const groupedSourceEntries = useMemo(() => groupCatalogByRegion(catalogEntries, uiLang), [catalogEntries, uiLang]);
	const currentKeyInfo = (keys && keys[form.provider]) || { has_key: false, masked: '' };

	const previewLocale = form.target_locales[0] || (form.source_locale === 'en_US' ? 'id_ID' : 'en_US');
	const previewCode = resolveLocaleCode(previewLocale, catalog) || 'en';
	const previewUrl =
		form.url_mode === 'query'
			? `${window.location.origin}/sample-page/?lang=${previewCode}`
			: `${window.location.origin}/${previewCode}/sample-page/`;

	const toggleTargetLocale = (loc) => {
		if (loc === form.source_locale) return;
		const exists = form.target_locales.includes(loc);
		setForm((prev) => ({
			...prev,
			target_locales: exists ? prev.target_locales.filter((x) => x !== loc) : [...prev.target_locales, loc],
		}));
	};

	const handleSaveAndTestAi = async () => {
		setTestingAi(true);
		setAiTestResult(null);
		try {
			if (apiKeyInput.trim()) {
				const keyRes = await api.saveProviderKey(form.provider, apiKeyInput.trim());
				if (keyRes.keys) onKeysUpdated(keyRes.keys);
				setApiKeyInput('');
			}
			const saveRes = await api.saveSettings({
				provider: form.provider,
				provider_models: form.provider_models,
				openai_base_url: form.openai_base_url,
				libretranslate_url: form.libretranslate_url,
				brand_voice: form.brand_voice,
			});
			if (saveRes.settings) onUpdated(saveRes.settings);
			const testRes = await api.testProvider(form.provider);
			setAiTestResult(testRes);
			if (testRes.ok) {
				onNotify(t('Koneksi AI berhasil diverifikasi.', 'AI connection verified successfully.'));
			} else {
				onNotify(testRes.message || t('Uji koneksi AI gagal.', 'AI connection test failed.'), 'err');
			}
		} catch (err) {
			setAiTestResult({ ok: false, message: err.message || t('Koneksi ke provider AI gagal.', 'Failed to connect to AI provider.') });
			onNotify(err.message || t('Gagal menguji koneksi AI.', 'Failed to test AI connection.'), 'err');
		} finally {
			setTestingAi(false);
		}
	};

	const handleNext = () => {
		if (step === 1 && form.target_locales.length === 0) {
			onNotify(t('Pilih minimal 1 bahasa target terlebih dahulu.', 'Select at least 1 target language first.'), 'err');
			return;
		}
		setStep((s) => Math.min(4, s + 1));
	};

	const handleFinish = async () => {
		setFinishing(true);
		try {
			if (apiKeyInput.trim()) {
				const keyRes = await api.saveProviderKey(form.provider, apiKeyInput.trim());
				if (keyRes.keys) onKeysUpdated(keyRes.keys);
				setApiKeyInput('');
			}
			const res = await api.saveSettings({
				...form,
				onboarding_dismissed: true,
			});
			if (res.settings) onUpdated(res.settings);
			setCompleted(true);
			onNotify(t('Konfigurasi MultiBasa selesai disimpan dan siap digunakan.', 'MultiBasa setup saved and ready to use.'));
		} catch (err) {
			onNotify(err.message || t('Gagal menyimpan konfigurasi.', 'Failed to save configuration.'), 'err');
		} finally {
			setFinishing(false);
		}
	};

	const currentGeminiModel = form.provider_models?.gemini || 'gemini-4-hydrogen';
	const deprecatedGeminiMeta = DEPRECATED_GEMINI_MODELS[String(currentGeminiModel || '').trim().toLowerCase()] || null;
	const deprecatedGeminiNote = deprecatedGeminiMeta ? (uiLang === 'en' ? deprecatedGeminiMeta.enNote : deprecatedGeminiMeta.idNote) : '';
	const liveEditorHomeUrl = `${window.location.origin}/?mlbs_live_editor=1`;

	return (
		<div className="mlbs-wiz">
			<div className="mlbs-wiz-head">
				<div>
					<h2 className="mlbs-wiz-title">
						{t(`Panduan Setup Cepat ${brandName}`, `${brandName} Quick Setup Wizard`)}
					</h2>
					<p className="mlbs-wiz-sub">
						{t(
							'Siapkan website WordPress multibahasa Anda dengan jumlah bahasa target tanpa batas dan API AI milik Anda sendiri (BYOK).',
							'Configure your multilingual WordPress site with unlimited target languages and your own BYOK AI API key.'
						)}
					</p>
				</div>
				<button type="button" className="mlbs-btn" onClick={() => onNavigate('dashboard')}>
					{t('Lewati ke Ringkasan', 'Skip to Overview')}
				</button>
			</div>

			<ol className="mlbs-wiz-stepper" aria-label={t('Langkah Setup', 'Setup Steps')}>
				{wizardSteps.map((s) => {
					const isDone = step > s.id || (completed && s.id === 4);
					const isCurrent = step === s.id;
					return (
						<li
							key={s.id}
							className={`mlbs-wiz-step ${isCurrent ? 'is-active' : ''} ${isDone ? 'is-done' : ''}`}
						>
							<button
								type="button"
								className="mlbs-wiz-step-btn"
								onClick={() => {
									setCompleted(false);
									setStep(s.id);
								}}
							>
								<span className="mlbs-wiz-step-num">{isDone ? <CheckSvg size={13} /> : s.num}</span>
								<span className="mlbs-wiz-step-text">
									<strong>{s.title}</strong>
									<small>{s.sub}</small>
								</span>
							</button>
						</li>
					);
				})}
			</ol>

			<div className="mlbs-card mlbs-wiz-card">
				{step === 1 && (
					<div>
						<h3 className="mlbs-card-title">{t('Langkah 01 — Bahasa Asal, Bahasa Target & URL', 'Step 01 — Source, Target Languages & URLs')}</h3>
						<p className="mlbs-card-desc">
							{t(
								'Pilih bahasa utama situs dan tambahkan bahasa target sebanyak yang Anda butuhkan. Bahasa RTL (Arab, Ibrani, Persia, Urdu) otomatis mengaktifkan arah RTL.',
								'Select your primary site language and add as many target languages as needed. RTL languages automatically enable RTL direction.'
							)}
						</p>

						<div className="mlbs-field" style={{ marginTop: '14px' }}>
							<label className="mlbs-label" htmlFor="mlbs-wiz-src">
								{t('Bahasa Utama (Asal)', 'Primary (Source) Language')}
							</label>
							<select
								id="mlbs-wiz-src"
								className="mlbs-select"
								value={form.source_locale}
								onChange={(e) => {
									const src = e.target.value;
									setForm((prev) => ({
										...prev,
										source_locale: src,
										target_locales: prev.target_locales.filter((x) => x !== src),
									}));
								}}
							>
								{groupedSourceEntries.map((grp) => (
									<optgroup key={grp.region} label={grp.label}>
										{grp.entries.map(([loc, meta]) => (
											<option key={loc} value={loc}>
												{meta.native} — {uiLang === 'en' ? meta.name : meta.name_id || meta.name} ({loc})
											</option>
										))}
									</optgroup>
								))}
							</select>
						</div>

						<div className="mlbs-field" style={{ marginTop: '16px' }}>
							<label className="mlbs-label">
								{t(`Bahasa Target (${form.target_locales.length} dipilih)`, `Target Languages (${form.target_locales.length} selected)`)}
							</label>
							<LanguagePicker
								catalog={catalog}
								sourceLocale={form.source_locale}
								targetLocales={form.target_locales}
								limit={0}
								flagsUrl={flagsUrl}
								uiLang={uiLang}
								onToggleTarget={toggleTargetLocale}
							/>
						</div>

						<div className="mlbs-field" style={{ marginTop: '18px' }}>
							<label className="mlbs-label">{t('Format URL Multibahasa', 'Multilingual URL Structure')}</label>
							<div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
								<label className="mlbs-check-card">
									<input
										type="radio"
										name="wiz_url_mode"
										checked={form.url_mode === 'subdirectory'}
										onChange={() => setForm((prev) => ({ ...prev, url_mode: 'subdirectory' }))}
									/>
									<span>
										<strong>Subdirectory</strong> (<code>/en/page/</code>) — {t('Direkomendasikan untuk SEO', 'Recommended for SEO')}
									</span>
								</label>
								<label className="mlbs-check-card">
									<input
										type="radio"
										name="wiz_url_mode"
										checked={form.url_mode === 'query'}
										onChange={() => setForm((prev) => ({ ...prev, url_mode: 'query' }))}
									/>
									<span>
										<strong>Query</strong> (<code>?lang=en</code>)
									</span>
								</label>
							</div>
							<p className="mlbs-card-desc" style={{ marginTop: '8px' }}>
								{t('Contoh URL:', 'Preview URL:')} <code>{previewUrl}</code>
							</p>
						</div>
					</div>
				)}

				{step === 2 && (
					<div>
						<h3 className="mlbs-card-title">{t('Langkah 02 — Hubungkan Provider AI (BYOK)', 'Step 02 — Connect AI Provider (BYOK)')}</h3>
						<p className="mlbs-card-desc">
							{t(
								'API key Anda disimpan terenkripsi AES-256-GCM di database WordPress Anda sendiri dan langsung berkomunikasi dengan provider AI pilihan tanpa perantara.',
								'Your API key is encrypted with AES-256-GCM in your own WordPress database and connects directly to your chosen AI provider with zero middleman fees.'
							)}
						</p>

						<div className="mlbs-field" style={{ marginTop: '14px' }}>
							<label className="mlbs-label">{t('Pilih Provider AI', 'Select AI Provider')}</label>
							<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(210px, 1fr))', gap: '10px' }}>
								{PROVIDERS.map((p) => (
									<button
										key={p.id}
										type="button"
										onClick={() => setForm((prev) => ({ ...prev, provider: p.id }))}
										style={{
											textAlign: 'left',
											padding: '12px 14px',
											borderRadius: '10px',
											fontFamily: 'inherit',
											color: 'var(--foreground)',
											border: form.provider === p.id ? '2px solid #0f766e' : '1px solid var(--ui-border)',
											background: form.provider === p.id ? 'rgba(15, 118, 110, 0.06)' : 'var(--ui-surface)',
											cursor: 'pointer',
											display: 'flex',
											flexDirection: 'column',
											gap: '5px',
										}}
									>
										<div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px', flexWrap: 'wrap' }}>
											<span style={{ fontWeight: 600, fontSize: '13.5px', color: 'var(--foreground)' }}>{p.label}</span>
											<span className="mlbs-badge" style={{ fontSize: '11px' }}>{uiLang === 'en' ? (p.enTag || p.tag) : p.tag}</span>
										</div>
										<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)', lineHeight: 1.4 }}>
											{uiLang === 'en' ? (p.enDesc || p.desc) : p.desc}
										</div>
									</button>
								))}
							</div>
						</div>

						<div style={{ marginTop: '12px' }}>
							<ProviderGuideLinks provider={form.provider} uiLang={uiLang} />
						</div>

						{form.provider === 'gemini' && (
							<div className="mlbs-field" style={{ marginTop: '14px' }}>
								<label className="mlbs-label">{t('Model Google Gemini', 'Google Gemini Model')}</label>
								<select
									className="mlbs-select"
									value={customGeminiMode ? '__custom__' : currentGeminiModel}
									onChange={(e) => {
										const val = e.target.value;
										if (val === '__custom__') {
											setCustomGeminiMode(true);
										} else {
											setCustomGeminiMode(false);
											setForm((prev) => ({
												...prev,
												provider_models: { ...prev.provider_models, gemini: val },
											}));
										}
									}}
								>
									{GEMINI_MODELS.map((m) => (
										<option key={m.id} value={m.id}>
											{uiLang === 'en' ? m.enLabel : m.idLabel} ({m.id})
										</option>
									))}
									<option value="__custom__">{t('Model Kustom...', 'Custom Model ID...')}</option>
								</select>
								{customGeminiMode && (
									<input
										type="text"
										className="mlbs-input"
										style={{ marginTop: '8px' }}
										placeholder="gemini-4-hydrogen"
										value={currentGeminiModel}
										onChange={(e) =>
											setForm((prev) => ({
												...prev,
												provider_models: { ...prev.provider_models, gemini: e.target.value },
											}))
										}
									/>
								)}
								{deprecatedGeminiNote && (
									<p className="mlbs-card-desc" style={{ color: '#b45309', marginTop: '6px' }}>
										{deprecatedGeminiNote}
									</p>
								)}
							</div>
						)}

						{form.provider === 'openai' && (
							<div className="mlbs-field" style={{ marginTop: '14px' }}>
								<label className="mlbs-label">{t('Base URL OpenAI / OpenRouter / Groq', 'OpenAI / OpenRouter / Groq Base URL')}</label>
								<input
									type="url"
									className="mlbs-input"
									value={form.openai_base_url}
									onChange={(e) => setForm((prev) => ({ ...prev, openai_base_url: e.target.value }))}
								/>
							</div>
						)}

						{form.provider === 'libretranslate' ? (
							<div className="mlbs-field" style={{ marginTop: '14px' }}>
								<label className="mlbs-label">{t('URL Endpoint LibreTranslate Self-Hosted', 'Self-Hosted LibreTranslate URL')}</label>
								<input
									type="url"
									className="mlbs-input"
									placeholder="https://translate.yourdomain.com"
									value={form.libretranslate_url}
									onChange={(e) => setForm((prev) => ({ ...prev, libretranslate_url: e.target.value }))}
								/>
							</div>
						) : (
							<div className="mlbs-field" style={{ marginTop: '14px' }}>
								<label className="mlbs-label">
									{t('API Key', 'API Key')}{' '}
									{currentKeyInfo.has_key && (
										<span className="mlbs-badge is-ok" style={{ marginLeft: '6px' }}>
											{t('Tersimpan', 'Saved')}: {currentKeyInfo.masked}
										</span>
									)}
								</label>
								<input
									type="password"
									className="mlbs-input"
									autoComplete="new-password"
									placeholder={
										currentKeyInfo.has_key
											? t('Biarkan kosong untuk memakai key tersimpan, atau masukkan key baru', 'Leave blank to keep saved key, or enter a new key')
											: t('Tempel API key di sini...', 'Paste your API key here...')
									}
									value={apiKeyInput}
									onChange={(e) => setApiKeyInput(e.target.value)}
								/>
							</div>
						)}

						<div className="mlbs-field" style={{ marginTop: '14px' }}>
							<label className="mlbs-label">{t('Gaya Bahasa (Brand Voice)', 'Brand Voice / Tone')}</label>
							<select
								className="mlbs-select"
								value={form.brand_voice}
								onChange={(e) => setForm((prev) => ({ ...prev, brand_voice: e.target.value }))}
							>
								{BRAND_VOICES.map((bv) => (
									<option key={bv.value} value={bv.value}>
										{bv.label}
									</option>
								))}
							</select>
						</div>

						<div style={{ marginTop: '16px', display: 'flex', alignItems: 'center', gap: '12px', flexWrap: 'wrap' }}>
							<button type="button" className="mlbs-btn" disabled={testingAi} onClick={handleSaveAndTestAi}>
								{testingAi ? t('Menguji koneksi...', 'Testing connection...') : t('Simpan & Uji Koneksi AI', 'Save & Test AI Connection')}
							</button>
							{aiTestResult && (
								<span style={{ fontSize: '13px', color: aiTestResult.ok ? '#047857' : '#b91c1c', fontWeight: 500 }}>
									{aiTestResult.message}
								</span>
							)}
						</div>
					</div>
				)}

				{step === 3 && (
					<div>
						<h3 className="mlbs-card-title">{t('Langkah 03 — Tampilan Language Switcher & Privasi', 'Step 03 — Language Switcher & Privacy')}</h3>
						<p className="mlbs-card-desc">
							{t(
								'Atur gaya pemilih bahasa di frontend. Anda dapat mengubah seluruh 10 template dan 10 tema warna kapan saja di menu Switcher & Sistem.',
								'Configure your frontend language switcher. You can customize all 10 styles and 10 color themes anytime under Switcher & Settings.'
							)}
						</p>

						<div style={{ marginTop: '14px' }}>
							<SwitcherPreview
								locales={Array.from(new Set([form.source_locale, ...(form.target_locales.length ? form.target_locales : ['en_US'])]))}
								catalog={catalog}
								flagsUrl={flagsUrl}
								style={form.switcher_style}
								theme={form.switcher_theme}
								showFlags={form.switcher_show_flags}
								showNative={form.switcher_show_native}
								floating={form.switcher_floating}
								floatingPos={form.switcher_floating_pos}
								uiLang={uiLang}
							/>
						</div>

						<SwitcherStylePicker
							locales={Array.from(new Set([form.source_locale, ...(form.target_locales.length ? form.target_locales : ['en_US'])]))}
							catalog={catalog}
							flagsUrl={flagsUrl}
							style={form.switcher_style}
							theme={form.switcher_theme}
							showFlags={form.switcher_show_flags}
							showNative={form.switcher_show_native}
							uiLang={uiLang}
							onChangeStyle={(switcher_style) => setForm((prev) => ({ ...prev, switcher_style }))}
							onChangeTheme={(switcher_theme) => setForm((prev) => ({ ...prev, switcher_theme }))}
						/>

						{form.switcher_floating && (
							<div className="mlbs-field" style={{ marginTop: '16px' }}>
								<label className="mlbs-label" htmlFor="mlbs-wiz-float-pos">
									{t('Posisi tombol mengambang (Floating Pill)', 'Floating Pill Position')}
								</label>
								<select
									id="mlbs-wiz-float-pos"
									className="mlbs-select"
									value={form.switcher_floating_pos}
									onChange={(e) => setForm((prev) => ({ ...prev, switcher_floating_pos: e.target.value }))}
								>
									<option value="bottom-end">{t('Pojok kanan bawah', 'Bottom end')}</option>
									<option value="bottom-start">{t('Pojok kiri bawah', 'Bottom start')}</option>
								</select>
							</div>
						)}

						<div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '12px', marginTop: '16px' }}>
							<label className="mlbs-check-card">
								<input
									type="checkbox"
									checked={form.switcher_floating}
									onChange={(e) => setForm((prev) => ({ ...prev, switcher_floating: e.target.checked }))}
								/>
								<span>{t('Aktifkan floating switcher di pojok layar', 'Enable floating switcher in corner')}</span>
							</label>
							<label className="mlbs-check-card">
								<input
									type="checkbox"
									checked={form.switcher_show_flags}
									onChange={(e) => setForm((prev) => ({ ...prev, switcher_show_flags: e.target.checked }))}
								/>
								<span>{t('Tampilkan ikon bendera SVG lokal', 'Show local SVG flag icons')}</span>
							</label>
							<label className="mlbs-check-card">
								<input
									type="checkbox"
									checked={form.switcher_show_native}
									onChange={(e) => setForm((prev) => ({ ...prev, switcher_show_native: e.target.checked }))}
								/>
								<span>{t('Tampilkan nama bahasa asli (native)', 'Show native language names')}</span>
							</label>
							<label className="mlbs-check-card">
								<input
									type="checkbox"
									checked={form.auto_detect_banner}
									onChange={(e) => setForm((prev) => ({ ...prev, auto_detect_banner: e.target.checked }))}
								/>
								<span>{t('Tampilkan banner saran bahasa (non-intrusif)', 'Show non-intrusive language suggestion banner')}</span>
							</label>
						</div>

						<div
							style={{
								marginTop: '16px',
								padding: '12px 14px',
								borderRadius: '10px',
								border: '1px solid var(--ui-border)',
								background: 'var(--ui-surface-subtle, rgba(15, 23, 42, 0.02))',
							}}
						>
							<label style={{ display: 'flex', alignItems: 'flex-start', gap: '10px', cursor: 'pointer', fontSize: '13px' }}>
								<input
									type="checkbox"
									checked={form.telemetry_opt_in}
									onChange={(e) => setForm((prev) => ({ ...prev, telemetry_opt_in: e.target.checked }))}
									style={{ marginTop: '3px' }}
								/>
								<span>
									<strong>{t('Bagikan data diagnostik anonim (Opsional / Opt-In)', 'Share anonymous diagnostic telemetry (Optional / Opt-In)')}</strong>
									<br />
									<span style={{ color: 'var(--ui-ink-muted)', fontSize: '12px' }}>
										{t(
											'Nonaktif secara default. Hanya mengirim domain, versi plugin/WP/PHP, provider AI, dan jumlah bahasa ke multibasa.com (tanpa API key, email, atau konten).',
											'Off by default. Sends only domain, plugin/WP/PHP version, AI provider, and language count to multibasa.com (zero API keys, emails, or content).'
										)}
									</span>
								</span>
							</label>
						</div>
					</div>
				)}

				{step === 4 && (
					<div>
						<h3 className="mlbs-card-title">
							{completed
								? t('Setup Selesai! Website Anda Siap Multibahasa', 'Setup Complete! Your Site Is Ready')
								: t('Langkah 04 — Tinjau & Simpan Konfigurasi', 'Step 04 — Review & Save Configuration')}
						</h3>
						<p className="mlbs-card-desc">
							{t(
								'Ringkasan konfigurasi yang akan diterapkan ke website WordPress Anda:',
								'Summary of the configuration that will be applied to your WordPress site:'
							)}
						</p>

						<div
							style={{
								display: 'grid',
								gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
								gap: '12px',
								marginTop: '14px',
								marginBottom: '18px',
							}}
						>
							<div style={{ padding: '12px 14px', borderRadius: '10px', border: '1px solid var(--ui-border)' }}>
								<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)' }}>{t('Bahasa Utama', 'Primary Language')}</div>
								<strong>{catalog?.[form.source_locale]?.native || form.source_locale}</strong>
							</div>
							<div style={{ padding: '12px 14px', borderRadius: '10px', border: '1px solid var(--ui-border)' }}>
								<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)' }}>{t('Bahasa Target', 'Target Languages')}</div>
								<strong>{form.target_locales.length} {t('bahasa aktif', 'active languages')}</strong>
							</div>
							<div style={{ padding: '12px 14px', borderRadius: '10px', border: '1px solid var(--ui-border)' }}>
								<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)' }}>{t('Provider AI', 'AI Provider')}</div>
								<strong style={{ textTransform: 'uppercase' }}>{form.provider}</strong>
							</div>
							<div style={{ padding: '12px 14px', borderRadius: '10px', border: '1px solid var(--ui-border)' }}>
								<div style={{ fontSize: '12px', color: 'var(--ui-ink-muted)' }}>{t('Format URL', 'URL Format')}</div>
								<strong>{form.url_mode === 'query' ? '?lang=xx' : '/xx/'}</strong>
							</div>
						</div>

						{completed ? (
							<div style={{ display: 'flex', flexWrap: 'wrap', gap: '10px', marginTop: '16px' }}>
								<button
									type="button"
									className="mlbs-btn mlbs-btn-primary"
									onClick={() => onNavigate(primaryTab)}
								>
									{t('Mulai Terjemahkan Konten', 'Start Translating Content')}
								</button>
								<a
									href={liveEditorHomeUrl}
									target="_blank"
									rel="noopener noreferrer"
									className="mlbs-btn"
									style={{ textDecoration: 'none' }}
								>
									{t('Buka Live Visual Page Editor', 'Open Live Visual Page Editor')}
								</a>
								<button type="button" className="mlbs-btn" onClick={() => onNavigate('dashboard')}>
									{t('Ke Ringkasan', 'Go to Overview')}
								</button>
							</div>
						) : (
							<button type="button" className="mlbs-btn mlbs-btn-primary" disabled={finishing} onClick={handleFinish}>
								{finishing ? t('Menyimpan...', 'Saving...') : t('Simpan & Aktifkan MultiBasa', 'Save & Activate MultiBasa')}
							</button>
						)}
					</div>
				)}

				<div className="mlbs-wiz-foot" style={{ marginTop: '22px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
					<button
						type="button"
						className="mlbs-btn"
						disabled={step <= 1}
						onClick={() => {
							setCompleted(false);
							setStep((s) => Math.max(1, s - 1));
						}}
					>
						{t('Kembali', 'Back')}
					</button>
					{step < 4 && (
						<button type="button" className="mlbs-btn mlbs-btn-primary" onClick={handleNext}>
							{t('Lanjut', 'Continue')}
						</button>
					)}
				</div>
			</div>
		</div>
	);
}
