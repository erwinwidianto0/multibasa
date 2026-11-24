import { useId, useState } from '@wordpress/element';
import { Check, KeyRound, Plug, Trash2 } from 'lucide-react';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import { Alert } from '../components/arc/alert/alert';
import { Badge } from '../components/arc/badge/badge';
import { Button } from '../components/arc/button/button';
import { ConfirmMorph } from '../components/arc/confirm-morph/confirm-morph';
import { Input } from '../components/arc/input/input';
import SegmentedControl from '../components/arc/segmented-control/segmented-control';
import { Textarea } from '../components/arc/textarea/textarea';
import ui from '../styles/ArcPage.module.css';

const PROVIDERS = [
	{ value: 'gemini', label: 'Google Gemini' },
	{ value: 'deepl', label: 'DeepL' },
	{ value: 'openai', label: 'OpenAI' },
	{ value: 'libretranslate', label: 'LibreTranslate' },
];

const GEMINI_MODELS = [
	{ id: 'gemini-4-hydrogen', idLabel: 'Gemini 4 Hydrogen (Direkomendasikan, cepat dan seimbang)', enLabel: 'Gemini 4 Hydrogen (Recommended, fast and balanced)' },
	{ id: 'gemini-3.5-flash-lite', idLabel: 'Gemini 3.5 Flash-Lite (Tercepat dan paling hemat)', enLabel: 'Gemini 3.5 Flash-Lite (Fastest and most affordable)' },
	{ id: 'gemini-3.1-flash-lite', idLabel: 'Gemini 3.1 Flash-Lite (Hemat volume tinggi)', enLabel: 'Gemini 3.1 Flash-Lite (High-volume cost-efficient)' },
	{ id: 'gemini-4-argon', idLabel: 'Gemini 4 Argon (Penalaran efisien)', enLabel: 'Gemini 4 Argon (Efficient reasoning)' },
	{ id: 'gemini-4-neon', idLabel: 'Gemini 4 Neon (Frontier cepat, paid tier)', enLabel: 'Gemini 4 Neon (Fast frontier, paid tier)' },
	{ id: 'gemini-4-carbon', idLabel: 'Gemini 4 Carbon (Penalaran terkuat)', enLabel: 'Gemini 4 Carbon (Strongest reasoning)' },
	{ id: 'gemini-3.8-flash', idLabel: 'Gemini 3.8 Flash', enLabel: 'Gemini 3.8 Flash' },
	{ id: 'gemini-flash-latest', idLabel: 'Gemini Flash Latest (Alias otomatis)', enLabel: 'Gemini Flash Latest (Auto alias)' },
	{ id: 'gemini-flash-lite-latest', idLabel: 'Gemini Flash-Lite Latest (Alias otomatis)', enLabel: 'Gemini Flash-Lite Latest (Auto alias)' },
	{ id: 'gemini-pro-latest', idLabel: 'Gemini Pro Latest (Alias otomatis)', enLabel: 'Gemini Pro Latest (Auto alias)' },
	{ id: 'gemma-4-31b-it', idLabel: 'Gemma 4 31B IT (Open model)', enLabel: 'Gemma 4 31B IT (Open model)' },
	{ id: 'gemma-4-26b-a4b-it', idLabel: 'Gemma 4 26B A4B MoE (Open model)', enLabel: 'Gemma 4 26B A4B MoE (Open model)' },
];

export default function ProvidersTab({ settings, keys, uiLang = 'id', onUpdated, onKeysUpdated, onNotify }) {
	const id = useId();
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [provider, setProvider] = useState(settings.provider || 'gemini');
	const [models, setModels] = useState(settings.provider_models || {});
	const [openaiUrl, setOpenaiUrl] = useState(settings.openai_base_url || 'https://api.openai.com/v1');
	const [libreUrl, setLibreUrl] = useState(settings.libretranslate_url || '');
	const [brandVoice, setBrandVoice] = useState(settings.brand_voice || 'natural_professional');
	const [customInstr, setCustomInstr] = useState(settings.custom_instructions || '');
	const [keyInputs, setKeyInputs] = useState({});
	const [savingKey, setSavingKey] = useState(false);
	const [testing, setTesting] = useState(false);
	const [testResult, setTestResult] = useState(null);
	const [saving, setSaving] = useState(false);
	const [saved, setSaved] = useState(false);

	const saveConfig = () => {
		setSaving(true);
		api.saveSettings({
			provider,
			provider_models: models,
			openai_base_url: openaiUrl,
			libretranslate_url: libreUrl,
			brand_voice: brandVoice,
			custom_instructions: customInstr,
		})
			.then((res) => {
				onUpdated(res.settings);
				setSaved(true);
				onNotify(t('Konfigurasi provider AI dan gaya bahasa tersimpan.', 'AI provider and brand voice settings saved.'));
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan.', 'Failed to save.'), 'err'))
			.finally(() => setSaving(false));
	};

	const saveKey = (provId) => {
		const val = (keyInputs[provId] || '').trim();
		setSavingKey(true);
		api.saveProviderKey(provId, val)
			.then((res) => {
				onKeysUpdated(res.keys);
				setKeyInputs((prev) => ({ ...prev, [provId]: '' }));
				onNotify(
					val
						? t(`API key ${provId} terenkripsi (AES-256-GCM) dan tersimpan.`, `${provId} API key encrypted (AES-256-GCM) and saved.`)
						: t(`API key ${provId} dihapus.`, `${provId} API key removed.`)
				);
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan API key.', 'Failed to save API key.'), 'err'))
			.finally(() => setSavingKey(false));
	};

	const clearKey = (provId) =>
		api.saveProviderKey(provId, '').then((res) => {
			onKeysUpdated(res.keys);
			setKeyInputs((prev) => ({ ...prev, [provId]: '' }));
			onNotify(t(`API key ${provId} dihapus.`, `${provId} API key removed.`));
		});

	const runTest = () => {
		setTesting(true);
		setTestResult(null);
		api.testProvider(provider)
			.then((res) => setTestResult(res))
			.catch((e) => setTestResult({ ok: false, message: e.message || t('Koneksi gagal.', 'Connection failed.') }))
			.finally(() => setTesting(false));
	};

	const currentKeyInfo = (keys && keys[provider]) || { has_key: false, masked: '' };
	const activeProviderLabel = PROVIDERS.find((p) => p.value === provider)?.label || provider;

	return (
		<div className={ui.page}>
			<header className={ui.header}>
				<div className={ui.headingGroup}>
					<h2 className={ui.title}>{t('Provider AI (BYOK)', 'AI providers (BYOK)')}</h2>
					<p className={ui.subtitle}>
						{t(
							'Kunci API dienkripsi dengan AES-256-GCM di basis data WordPress Anda sendiri dan hanya dikirim langsung ke provider pilihan Anda.',
							'API keys are encrypted with AES-256-GCM in your WordPress database and are only sent directly to your chosen provider.'
						)}
					</p>
				</div>
				<div className={ui.headerActions}>
					<Badge tone={currentKeyInfo.has_key || provider === 'libretranslate' ? 'success' : 'warning'} size="md" dot>
						{currentKeyInfo.has_key
							? currentKeyInfo.masked
							: provider === 'libretranslate'
								? t('Self-hosted', 'Self-hosted')
								: t('Kunci belum diatur', 'Key not set')}
					</Badge>
				</div>
			</header>

			<section className={ui.surfaceCard} aria-label={t('Pengaturan mesin AI', 'AI engine settings')}>
				<div className={ui.rowList}>
					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Provider aktif', 'Active provider')}</span>
							<p className={ui.settingHint}>
								{t('Pilih mesin AI utama untuk semua terjemahan otomatis.', 'Select the primary AI engine for automatic translations.')}
							</p>
						</div>
						<div className={ui.settingControl}>
							<SegmentedControl
								label={t('Pilih provider AI', 'Select AI provider')}
								options={PROVIDERS}
								value={provider}
								onValueChange={(next) => {
									setProvider(next);
									setSaved(false);
									setTestResult(null);
								}}
							/>
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>
								{t(`API key ${activeProviderLabel}`, `${activeProviderLabel} API key`)}
							</span>
							<p className={ui.settingHint}>
								{currentKeyInfo.has_key
									? t('Kunci tersimpan aman dengan AES-256-GCM. Isi kolom di samping untuk mengganti.', 'Key stored safely with AES-256-GCM. Enter a new key to replace it.')
									: t('Tempel API key akun Anda sendiri tanpa biaya perantara.', 'Paste your own account API key with zero proxy fees.')}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<div className={ui.fieldRow}>
								<div className={ui.fieldGrow}>
									<Input
										label={t('Kunci API baru', 'New API key')}
										type="password"
										autoComplete="off"
										placeholder={
											currentKeyInfo.has_key
												? t('Masukkan key baru untuk mengganti...', 'Enter a new key to replace...')
												: t('Tempel API key di sini...', 'Paste your API key here...')
										}
										value={keyInputs[provider] || ''}
										onChange={(e) => setKeyInputs({ ...keyInputs, [provider]: e.target.value })}
									/>
								</div>
								<Button
									variant="secondary"
									size="md"
									loading={savingKey}
									disabled={!(keyInputs[provider] || '').trim()}
									onClick={() => saveKey(provider)}
								>
									<KeyRound size={15} strokeWidth={1.75} aria-hidden="true" />
									{t('Simpan key', 'Save key')}
								</Button>
							</div>
							{currentKeyInfo.has_key && (
								<ConfirmMorph
									label={t('Hapus key tersimpan', 'Remove saved key')}
									icon={<Trash2 size={15} strokeWidth={1.75} aria-hidden="true" />}
									prompt={t(`Hapus API key ${activeProviderLabel}?`, `Remove ${activeProviderLabel} API key?`)}
									confirmLabel={t('Hapus', 'Remove')}
									cancelLabel={t('Batal', 'Cancel')}
									pendingLabel={t('Menghapus', 'Removing')}
									doneLabel={t('Terhapus', 'Removed')}
									onConfirm={() => clearKey(provider)}
								/>
							)}
						</div>
					</div>

					{provider === 'gemini' && (() => {
						const currentGemini = models.gemini || 'gemini-4-hydrogen';
						const isPreset = GEMINI_MODELS.some((m) => m.id === currentGemini);
						return (
							<div className={ui.settingRow}>
								<div className={ui.settingCopy}>
									<label htmlFor={`${id}-gemini-model`} className={ui.settingTitle}>
										{t('Model Google AI Studio', 'Google AI Studio model')}
									</label>
									<p className={ui.settingHint}>
										{t('Memakai Gemini Interactions API', 'Uses Gemini Interactions API')} (<code className={ui.codeChip}>v1/interactions</code>).{' '}
										<a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer" className={ui.inlineLink}>
											{t('Buat API key', 'Get API key')}
										</a>
									</p>
								</div>
								<div className={ui.settingControl} style={{ width: '100%' }}>
									<select
										id={`${id}-gemini-model`}
										className={ui.select}
										value={isPreset ? currentGemini : '__custom__'}
										onChange={(e) => {
											const val = e.target.value;
											setSaved(false);
											setModels({
												...models,
												gemini: val === '__custom__' ? (isPreset ? '' : currentGemini) : val,
											});
										}}
									>
										{GEMINI_MODELS.map((m) => (
											<option key={m.id} value={m.id}>
												{uiLang === 'en' ? m.enLabel : m.idLabel} ({m.id})
											</option>
										))}
										<option value="__custom__">
											{t('Model kustom (ketik ID model lain)...', 'Custom model (type another model ID)...')}
										</option>
									</select>
									{!isPreset && (
										<div className={ui.fieldFull}>
											<Input
												label={t('ID model Gemini kustom', 'Custom Gemini model ID')}
												placeholder={t('Contoh: gemini-4-hydrogen', 'Example: gemini-4-hydrogen')}
												value={models.gemini || ''}
												onChange={(e) => {
													setSaved(false);
													setModels({ ...models, gemini: e.target.value });
												}}
											/>
										</div>
									)}
								</div>
							</div>
						);
					})()}

					{provider === 'openai' && (
						<>
							<div className={ui.settingRow}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>{t('Nama model', 'Model name')}</span>
									<p className={ui.settingHint}>
										{t('Contoh: gpt-4o-mini, gpt-4.1-mini, atau model OpenRouter / Groq.', 'Example: gpt-4o-mini, gpt-4.1-mini, or an OpenRouter / Groq model.')}
									</p>
								</div>
								<div className={ui.settingControl} style={{ width: '100%' }}>
									<div className={ui.fieldFull}>
										<Input
											label={t('ID model', 'Model ID')}
											value={models.openai || ''}
											onChange={(e) => {
												setSaved(false);
												setModels({ ...models, openai: e.target.value });
											}}
										/>
									</div>
								</div>
							</div>
							<div className={ui.settingRow}>
								<div className={ui.settingCopy}>
									<span className={ui.settingTitle}>Base URL (OpenAI-compatible)</span>
									<p className={ui.settingHint}>
										{t('Ubah jika memakai OpenRouter, Groq, atau server lokal.', 'Change this when using OpenRouter, Groq, or a local endpoint.')}
									</p>
								</div>
								<div className={ui.settingControl} style={{ width: '100%' }}>
									<div className={ui.fieldFull}>
										<Input
											label={t('Endpoint URL', 'Endpoint URL')}
											type="url"
											value={openaiUrl}
											onChange={(e) => {
												setSaved(false);
												setOpenaiUrl(e.target.value);
											}}
										/>
									</div>
								</div>
							</div>
						</>
					)}

					{provider === 'libretranslate' && (
						<div className={ui.settingRow}>
							<div className={ui.settingCopy}>
								<span className={ui.settingTitle}>{t('URL server LibreTranslate', 'LibreTranslate server URL')}</span>
								<p className={ui.settingHint}>
									{t('Masukkan URL endpoint LibreTranslate self-hosted Anda.', 'Enter your self-hosted LibreTranslate endpoint URL.')}
								</p>
							</div>
							<div className={ui.settingControl} style={{ width: '100%' }}>
								<div className={ui.fieldFull}>
									<Input
										label={t('URL endpoint', 'Endpoint URL')}
										type="url"
										placeholder="https://translate.yourdomain.com"
										value={libreUrl}
										onChange={(e) => {
											setSaved(false);
											setLibreUrl(e.target.value);
										}}
									/>
								</div>
							</div>
						</div>
					)}

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<label htmlFor={`${id}-voice`} className={ui.settingTitle}>
								{t('Gaya bahasa (brand voice)', 'Brand voice and tone')}
							</label>
							<p className={ui.settingHint}>
								{t('Mengatur nuansa terjemahan AI agar sesuai karakter bisnis Anda.', 'Shapes AI translation tone to match your brand personality.')}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<select
								id={`${id}-voice`}
								className={ui.select}
								value={brandVoice}
								onChange={(e) => {
									setSaved(false);
									setBrandVoice(e.target.value);
								}}
							>
								<option value="natural_professional">{t('Natural dan profesional (Default)', 'Natural and professional (Default)')}</option>
								<option value="friendly_umkm">{t('Ramah UMKM dan toko online', 'Friendly e-commerce and SMB')}</option>
								<option value="formal_business">{t('Formal korporat / B2B', 'Formal corporate / B2B')}</option>
								<option value="casual">{t('Santai dan percakapan modern', 'Casual and conversational')}</option>
								<option value="hospitality">{t('Pariwisata, hotel, dan kuliner', 'Travel, hospitality, and culinary')}</option>
								<option value="academic">{t('Akademis dan teknis', 'Academic and technical')}</option>
							</select>
						</div>
					</div>

					<div className={ui.settingRow}>
						<div className={ui.settingCopy}>
							<span className={ui.settingTitle}>{t('Instruksi khusus (opsional)', 'Custom instructions (optional)')}</span>
							<p className={ui.settingHint}>
								{t(
									'Contoh: "Gunakan sapaan Anda, jangan terjemahkan nama menu khas Indonesia."',
									'Example: "Keep product names untranslated and use concise CTA button labels."'
								)}
							</p>
						</div>
						<div className={ui.settingControl} style={{ width: '100%' }}>
							<div className={ui.fieldFull}>
								<Textarea
									label={t('Panduan tambahan untuk AI', 'Additional AI guidance')}
									rows={3}
									value={customInstr}
									onChange={(e) => {
										setSaved(false);
										setCustomInstr(e.target.value);
									}}
								/>
							</div>
						</div>
					</div>
				</div>

				{testResult && (
					<div className={ui.surfaceBody} style={{ paddingTop: 0 }}>
						<Alert
							tone={testResult.ok ? 'success' : 'danger'}
							title={testResult.ok ? t('Koneksi AI berhasil', 'AI connection succeeded') : t('Koneksi AI gagal', 'AI connection failed')}
							onDismiss={() => setTestResult(null)}
						>
							{testResult.message}
						</Alert>
					</div>
				)}

				<div className={ui.surfaceFooter}>
					<Button variant="secondary" loading={testing} onClick={runTest}>
						<Plug size={15} strokeWidth={1.75} aria-hidden="true" />
						{t('Tes koneksi', 'Test connection')}
					</Button>
					<Button loading={saving} onClick={saveConfig}>
						{saved && <Check size={15} strokeWidth={1.75} aria-hidden="true" />}
						{saved ? t('Tersimpan', 'Saved') : t('Simpan pengaturan AI', 'Save AI settings')}
					</Button>
				</div>
			</section>
		</div>
	);
}
