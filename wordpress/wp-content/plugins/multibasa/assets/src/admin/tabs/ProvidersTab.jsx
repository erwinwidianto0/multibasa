import { useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';

const PROVIDERS = [
	{ id: 'gemini', label: 'Google AI Studio (Gemini API)' },
	{ id: 'deepl', label: 'DeepL API' },
	{ id: 'openai', label: 'OpenAI / Compatible' },
	{ id: 'libretranslate', label: 'LibreTranslate' },
];

const GEMINI_MODELS = [
	{ id: 'gemini-4-hydrogen', idLabel: 'Gemini 4 Hydrogen — Direkomendasikan (Cepat & Seimbang)', enLabel: 'Gemini 4 Hydrogen — Recommended (Fast & Balanced)' },
	{ id: 'gemini-3.5-flash-lite', idLabel: 'Gemini 3.5 Flash-Lite — Tercepat & Paling Hemat', enLabel: 'Gemini 3.5 Flash-Lite — Fastest & Most Affordable' },
	{ id: 'gemini-3.1-flash-lite', idLabel: 'Gemini 3.1 Flash-Lite — Hemat Volume Tinggi', enLabel: 'Gemini 3.1 Flash-Lite — High-Volume Cost-Efficient' },
	{ id: 'gemini-4-argon', idLabel: 'Gemini 4 Argon — Penalaran Efisien', enLabel: 'Gemini 4 Argon — Efficient Reasoning' },
	{ id: 'gemini-4-neon', idLabel: 'Gemini 4 Neon — Frontier Cepat (Paid Tier)', enLabel: 'Gemini 4 Neon — Fast Frontier (Paid Tier)' },
	{ id: 'gemini-4-carbon', idLabel: 'Gemini 4 Carbon — Penalaran Terkuat', enLabel: 'Gemini 4 Carbon — Strongest Reasoning' },
	{ id: 'gemini-3.8-flash', idLabel: 'Gemini 3.8 Flash', enLabel: 'Gemini 3.8 Flash' },
	{ id: 'gemini-flash-latest', idLabel: 'Gemini Flash Latest (Alias Otomatis)', enLabel: 'Gemini Flash Latest (Auto Alias)' },
	{ id: 'gemini-flash-lite-latest', idLabel: 'Gemini Flash-Lite Latest (Alias Otomatis)', enLabel: 'Gemini Flash-Lite Latest (Auto Alias)' },
	{ id: 'gemini-pro-latest', idLabel: 'Gemini Pro Latest (Alias Otomatis)', enLabel: 'Gemini Pro Latest (Auto Alias)' },
	{ id: 'gemma-4-31b-it', idLabel: 'Gemma 4 31B IT (Open Model)', enLabel: 'Gemma 4 31B IT (Open Model)' },
	{ id: 'gemma-4-26b-a4b-it', idLabel: 'Gemma 4 26B A4B MoE (Open Model)', enLabel: 'Gemma 4 26B A4B MoE (Open Model)' },
];

export default function ProvidersTab({ settings, keys, uiLang = 'id', onUpdated, onKeysUpdated, onNotify }) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [provider, setProvider] = useState(settings.provider || 'gemini');
	const [models, setModels] = useState(settings.provider_models || {});
	const [openaiUrl, setOpenaiUrl] = useState(settings.openai_base_url || 'https://api.openai.com/v1');
	const [libreUrl, setLibreUrl] = useState(settings.libretranslate_url || '');
	const [brandVoice, setBrandVoice] = useState(settings.brand_voice || 'natural_professional');
	const [customInstr, setCustomInstr] = useState(settings.custom_instructions || '');
	const [keyInputs, setKeyInputs] = useState({});
	const [testing, setTesting] = useState(false);
	const [testResult, setTestResult] = useState(null);
	const [saving, setSaving] = useState(false);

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
				onNotify(t('Konfigurasi provider AI & gaya bahasa tersimpan.', 'AI provider & brand voice settings saved.'));
			})
			.catch((e) => onNotify(e.message || t('Gagal menyimpan.', 'Failed to save.'), 'err'))
			.finally(() => setSaving(false));
	};

	const saveKey = (provId) => {
		const val = (keyInputs[provId] || '').trim();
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
			.catch((e) => onNotify(e.message || t('Gagal menyimpan API key.', 'Failed to save API key.'), 'err'));
	};

	const clearKey = (provId) => {
		api.saveProviderKey(provId, '')
			.then((res) => {
				onKeysUpdated(res.keys);
				setKeyInputs((prev) => ({ ...prev, [provId]: '' }));
				onNotify(t(`API key ${provId} dihapus.`, `${provId} API key removed.`));
			})
			.catch((e) => onNotify(e.message || t('Gagal menghapus API key.', 'Failed to remove API key.'), 'err'));
	};

	const runTest = () => {
		setTesting(true);
		setTestResult(null);
		api.testProvider(provider)
			.then((res) => setTestResult(res))
			.catch((e) => setTestResult({ ok: false, message: e.message || t('Koneksi gagal.', 'Connection failed.') }))
			.finally(() => setTesting(false));
	};

	const currentKeyInfo = (keys && keys[provider]) || { has_key: false, masked: '' };

	return (
		<div className="mlbs-card">
			<div className="mlbs-card-head">
				<div>
					<h2 className="mlbs-card-title">{t('Provider AI (BYOK — Bring Your Own Key)', 'AI Providers (BYOK — Bring Your Own Key)')}</h2>
					<p className="mlbs-card-desc">
						{t(
							'API key dienkripsi dengan AES-256-GCM di database Anda sendiri dan tidak pernah dikirim ke server pihak ketiga selain provider pilihan Anda.',
							'API keys are encrypted with AES-256-GCM in your own database and are only sent directly to your chosen provider.'
						)}
					</p>
				</div>
			</div>

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">{t('Provider Aktif', 'Active Provider')}</div>
					<div className="mlbs-row-help">{t('Pilih mesin AI utama untuk semua terjemahan otomatis.', 'Select the primary AI engine for automatic translations.')}</div>
				</div>
				<select className="mlbs-select" value={provider} onChange={(e) => setProvider(e.target.value)}>
					{PROVIDERS.map((p) => (
						<option key={p.id} value={p.id}>
							{p.label}
						</option>
					))}
				</select>
			</div>

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">API Key ({PROVIDERS.find((p) => p.id === provider)?.label})</div>
					<div className="mlbs-row-help">
						Status:{' '}
						{currentKeyInfo.has_key ? (
							<span className="mlbs-badge is-ok mlbs-mono">{currentKeyInfo.masked}</span>
						) : (
							<span className="mlbs-badge">{t('Belum diisi', 'Not set')}</span>
						)}
					</div>
				</div>
				<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
					<div style={{ display: 'flex', gap: '8px', maxWidth: '480px' }}>
						<input
							type="password"
							className="mlbs-input mlbs-mono"
							placeholder={
								currentKeyInfo.has_key
									? t('Masukkan key baru untuk mengganti...', 'Enter a new key to replace...')
									: t('Tempel API key di sini...', 'Paste your API key here...')
							}
							value={keyInputs[provider] || ''}
							onChange={(e) => setKeyInputs({ ...keyInputs, [provider]: e.target.value })}
							autoComplete="off"
						/>
						<button type="button" className="mlbs-btn" onClick={() => saveKey(provider)}>
							{t('Simpan Key', 'Save Key')}
						</button>
					</div>
					{currentKeyInfo.has_key && (
						<div>
							<button type="button" className="mlbs-btn mlbs-btn-sm mlbs-btn-danger" onClick={() => clearKey(provider)}>
								{t('Hapus Key Tersimpan', 'Remove Saved Key')}
							</button>
						</div>
					)}
				</div>
			</div>

			{provider === 'gemini' && (() => {
				const currentGemini = models.gemini || 'gemini-4-hydrogen';
				const isPreset = GEMINI_MODELS.some((m) => m.id === currentGemini);
				return (
					<div className="mlbs-row">
						<div>
							<div className="mlbs-row-label">{t('Model Google AI Studio', 'Google AI Studio Model')}</div>
							<div className="mlbs-row-help">
								{t('Menggunakan Gemini Interactions API', 'Uses Gemini Interactions API')} (<code className="mlbs-mono">v1/interactions</code>).{' '}
								<a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer">
									{t('Buat API Key', 'Get API Key')}
								</a>{' '}
								·{' '}
								<a href="https://aistudio.google.com/api-reference" target="_blank" rel="noopener noreferrer">
									API Reference
								</a>
							</div>
						</div>
						<div style={{ display: 'flex', flexDirection: 'column', gap: '8px', maxWidth: '480px', width: '100%' }}>
							<select
								className="mlbs-select"
								value={isPreset ? currentGemini : '__custom__'}
								onChange={(e) => {
									const val = e.target.value;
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
								<option value="__custom__">{t('Model Kustom (ketik ID model lain)...', 'Custom Model (type another model ID)...')}</option>
							</select>
							{!isPreset && (
								<input
									type="text"
									className="mlbs-input mlbs-mono"
									placeholder={t('Contoh: gemini-4-hydrogen atau gemini-3.5-flash-lite', 'Example: gemini-4-hydrogen or gemini-3.5-flash-lite')}
									value={models.gemini || ''}
									onChange={(e) => setModels({ ...models, gemini: e.target.value })}
								/>
							)}
						</div>
					</div>
				);
			})()}

			{provider === 'openai' && (
				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('Nama Model', 'Model Name')}</div>
						<div className="mlbs-row-help">
							{t('Contoh: gpt-4o-mini, gpt-4.1-mini, atau model OpenRouter / Groq', 'Example: gpt-4o-mini, gpt-4.1-mini, or an OpenRouter / Groq model')}
						</div>
					</div>
					<input
						type="text"
						className="mlbs-input mlbs-mono"
						value={models.openai || ''}
						onChange={(e) => setModels({ ...models, openai: e.target.value })}
					/>
				</div>
			)}

			{provider === 'openai' && (
				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">Base URL (OpenAI-Compatible)</div>
						<div className="mlbs-row-help">
							{t('Ubah jika memakai OpenRouter, Groq, atau server lokal.', 'Change this when using OpenRouter, Groq, or a local endpoint.')}
						</div>
					</div>
					<input
						type="url"
						className="mlbs-input mlbs-mono"
						value={openaiUrl}
						onChange={(e) => setOpenaiUrl(e.target.value)}
					/>
				</div>
			)}

			{provider === 'libretranslate' && (
				<div className="mlbs-row">
					<div>
						<div className="mlbs-row-label">{t('URL Server LibreTranslate', 'LibreTranslate Server URL')}</div>
						<div className="mlbs-row-help">
							{t('Masukkan URL endpoint LibreTranslate self-hosted Anda.', 'Enter your self-hosted LibreTranslate endpoint URL.')}
						</div>
					</div>
					<input
						type="url"
						className="mlbs-input mlbs-mono"
						placeholder="https://translate.yourdomain.com"
						value={libreUrl}
						onChange={(e) => setLibreUrl(e.target.value)}
					/>
				</div>
			)}

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">{t('Gaya Bahasa (Brand Voice)', 'Brand Voice & Tone')}</div>
					<div className="mlbs-row-help">
						{t('Mengatur nuansa terjemahan AI agar sesuai karakter bisnis Anda.', 'Shapes AI translation tone to match your brand personality.')}
					</div>
				</div>
				<select className="mlbs-select" value={brandVoice} onChange={(e) => setBrandVoice(e.target.value)}>
					<option value="natural_professional">{t('Natural & Profesional (Default)', 'Natural & Professional (Default)')}</option>
					<option value="friendly_umkm">{t('Ramah UMKM & Toko Online', 'Friendly E-Commerce & SMB')}</option>
					<option value="formal_business">{t('Formal Korporat / B2B', 'Formal Corporate / B2B')}</option>
					<option value="casual">{t('Santai & Percakapan Modern', 'Casual & Conversational')}</option>
					<option value="hospitality">{t('Pariwisata, Hotel & Kuliner', 'Travel, Hospitality & Culinary')}</option>
					<option value="academic">{t('Akademis & Teknis', 'Academic & Technical')}</option>
				</select>
			</div>

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">{t('Instruksi Khusus (Opsional)', 'Custom Instructions (Optional)')}</div>
					<div className="mlbs-row-help">
						{t(
							'Contoh: "Gunakan sapaan Anda, jangan terjemahkan nama menu khas Indonesia."',
							'Example: "Keep product names untranslated and use concise CTA button labels."'
						)}
					</div>
				</div>
				<textarea
					className="mlbs-textarea"
					rows={3}
					value={customInstr}
					onChange={(e) => setCustomInstr(e.target.value)}
				/>
			</div>

			<div className="mlbs-actions">
				<button type="button" className="mlbs-btn mlbs-btn-primary" disabled={saving} onClick={saveConfig}>
					{saving ? t('Menyimpan...', 'Saving...') : t('Simpan Pengaturan AI', 'Save AI Settings')}
				</button>
				<button type="button" className="mlbs-btn" disabled={testing} onClick={runTest}>
					{testing ? t('Menguji Koneksi...', 'Testing Connection...') : t('Tes Koneksi', 'Test Connection')}
				</button>
				{testResult && (
					<span className={`mlbs-badge ${testResult.ok ? 'is-ok' : 'is-err'}`}>{testResult.message}</span>
				)}
			</div>
		</div>
	);
}
