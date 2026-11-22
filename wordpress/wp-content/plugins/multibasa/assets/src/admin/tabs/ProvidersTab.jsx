import { useState } from '@wordpress/element';
import { api } from '../api/client';

const PROVIDERS = [
	{ id: 'gemini', label: 'Google AI Studio (Gemini API)', desc: 'Interactions API v1 terbaru — mendukung Gemini 4 Hydrogen/Argon/Neon/Carbon, 3.5 Flash-Lite, dan Gemma 4.' },
	{ id: 'deepl', label: 'DeepL API', desc: 'Otomatis mendeteksi key Free (:fx, 500rb karakter/bulan) atau Pro.' },
	{ id: 'openai', label: 'OpenAI / Compatible', desc: 'Mendukung OpenAI, OpenRouter, Groq, atau endpoint kompatibel lainnya.' },
	{ id: 'libretranslate', label: 'LibreTranslate', desc: 'Opsi self-hosted open-source di server Anda sendiri.' },
];

const GEMINI_MODELS = [
	{ id: 'gemini-4-hydrogen', label: 'Gemini 4 Hydrogen — Direkomendasikan (Cepat & Seimbang)' },
	{ id: 'gemini-3.5-flash-lite', label: 'Gemini 3.5 Flash-Lite — Tercepat & Paling Hemat' },
	{ id: 'gemini-3.1-flash-lite', label: 'Gemini 3.1 Flash-Lite — Hemat Volume Tinggi' },
	{ id: 'gemini-4-argon', label: 'Gemini 4 Argon — Penalaran Efisien' },
	{ id: 'gemini-4-neon', label: 'Gemini 4 Neon — Frontier Cepat (Paid Tier)' },
	{ id: 'gemini-4-carbon', label: 'Gemini 4 Carbon — Penalaran Terkuat' },
	{ id: 'gemini-3.8-flash', label: 'Gemini 3.8 Flash' },
	{ id: 'gemini-flash-latest', label: 'Gemini Flash Latest (Alias Otomatis)' },
	{ id: 'gemini-flash-lite-latest', label: 'Gemini Flash-Lite Latest (Alias Otomatis)' },
	{ id: 'gemini-pro-latest', label: 'Gemini Pro Latest (Alias Otomatis)' },
	{ id: 'gemma-4-31b-it', label: 'Gemma 4 31B IT (Open Model)' },
	{ id: 'gemma-4-26b-a4b-it', label: 'Gemma 4 26B A4B MoE (Open Model)' },
];

export default function ProvidersTab({ settings, keys, onUpdated, onKeysUpdated, onNotify }) {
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
				onNotify('Konfigurasi provider AI & gaya bahasa tersimpan.');
			})
			.catch((e) => onNotify(e.message || 'Gagal menyimpan.', 'err'))
			.finally(() => setSaving(false));
	};

	const saveKey = (provId) => {
		const val = (keyInputs[provId] || '').trim();
		api.saveProviderKey(provId, val)
			.then((res) => {
				onKeysUpdated(res.keys);
				setKeyInputs((prev) => ({ ...prev, [provId]: '' }));
				onNotify(val ? `API key ${provId} terenkripsi (AES-256-GCM) dan tersimpan.` : `API key ${provId} dihapus.`);
			})
			.catch((e) => onNotify(e.message || 'Gagal menyimpan API key.', 'err'));
	};

	const clearKey = (provId) => {
		api.saveProviderKey(provId, '')
			.then((res) => {
				onKeysUpdated(res.keys);
				setKeyInputs((prev) => ({ ...prev, [provId]: '' }));
				onNotify(`API key ${provId} dihapus.`);
			})
			.catch((e) => onNotify(e.message || 'Gagal menghapus API key.', 'err'));
	};

	const runTest = () => {
		setTesting(true);
		setTestResult(null);
		api.testProvider(provider)
			.then((res) => setTestResult(res))
			.catch((e) => setTestResult({ ok: false, message: e.message || 'Koneksi gagal.' }))
			.finally(() => setTesting(false));
	};

	const currentKeyInfo = (keys && keys[provider]) || { has_key: false, masked: '' };

	return (
		<div className="mlbs-card">
			<div className="mlbs-card-head">
				<div>
					<h2 className="mlbs-card-title">Provider AI (BYOK — Bring Your Own Key)</h2>
					<p className="mlbs-card-desc">API key dienkripsi dengan AES-256-GCM di database Anda sendiri dan tidak pernah dikirim ke server pihak ketiga selain provider pilihan Anda.</p>
				</div>
			</div>

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">Provider Aktif</div>
					<div className="mlbs-row-help">Pilih mesin AI utama untuk semua terjemahan otomatis.</div>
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
							<span className="mlbs-badge">Belum diisi</span>
						)}
					</div>
				</div>
				<div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
					<div style={{ display: 'flex', gap: '8px', maxWidth: '480px' }}>
						<input
							type="password"
							className="mlbs-input mlbs-mono"
							placeholder={currentKeyInfo.has_key ? 'Masukkan key baru untuk mengganti...' : 'Tempel API key di sini...'}
							value={keyInputs[provider] || ''}
							onChange={(e) => setKeyInputs({ ...keyInputs, [provider]: e.target.value })}
							autoComplete="off"
						/>
						<button type="button" className="mlbs-btn" onClick={() => saveKey(provider)}>
							Simpan Key
						</button>
					</div>
					{currentKeyInfo.has_key && (
						<div>
							<button type="button" className="mlbs-btn mlbs-btn-sm mlbs-btn-danger" onClick={() => clearKey(provider)}>
								Hapus Key Tersimpan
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
							<div className="mlbs-row-label">Model Google AI Studio</div>
							<div className="mlbs-row-help">
								Menggunakan Gemini Interactions API (<code className="mlbs-mono">v1/interactions</code>).{' '}
								<a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer">
									Buat API Key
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
										{m.label} ({m.id})
									</option>
								))}
								<option value="__custom__">Model Kustom (ketik ID model lain)...</option>
							</select>
							{!isPreset && (
								<input
									type="text"
									className="mlbs-input mlbs-mono"
									placeholder="Contoh: gemini-4-hydrogen atau gemini-3.5-flash-lite"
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
						<div className="mlbs-row-label">Nama Model</div>
						<div className="mlbs-row-help">
							Contoh: gpt-4o-mini, gpt-4.1-mini, atau model OpenRouter / Groq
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
						<div className="mlbs-row-help">Ubah jika memakai OpenRouter, Groq, atau server lokal.</div>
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
						<div className="mlbs-row-label">URL Server LibreTranslate</div>
						<div className="mlbs-row-help">Masukkan URL endpoint LibreTranslate self-hosted Anda.</div>
					</div>
					<input
						type="url"
						className="mlbs-input mlbs-mono"
						placeholder="https://translate.domainanda.com"
						value={libreUrl}
						onChange={(e) => setLibreUrl(e.target.value)}
					/>
				</div>
			)}

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">Gaya Bahasa (Brand Voice)</div>
					<div className="mlbs-row-help">Mengatur nuansa terjemahan AI agar sesuai karakter bisnis Anda.</div>
				</div>
				<select className="mlbs-select" value={brandVoice} onChange={(e) => setBrandVoice(e.target.value)}>
					<option value="natural_professional">Natural &amp; Profesional (Default)</option>
					<option value="friendly_umkm">Ramah UMKM &amp; Toko Online</option>
					<option value="formal_business">Formal Korporat / B2B</option>
					<option value="casual">Santai &amp; Percakapan Modern</option>
					<option value="hospitality">Pariwisata, Hotel &amp; Kuliner</option>
					<option value="academic">Akademis &amp; Teknis</option>
				</select>
			</div>

			<div className="mlbs-row">
				<div>
					<div className="mlbs-row-label">Instruksi Khusus (Opsional)</div>
					<div className="mlbs-row-help">Contoh: &ldquo;Gunakan sapaan Anda, jangan terjemahkan nama menu khas Indonesia.&rdquo;</div>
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
					{saving ? 'Menyimpan...' : 'Simpan Pengaturan AI'}
				</button>
				<button type="button" className="mlbs-btn" disabled={testing} onClick={runTest}>
					{testing ? 'Menguji Koneksi...' : 'Tes Koneksi'}
				</button>
				{testResult && (
					<span className={`mlbs-badge ${testResult.ok ? 'is-ok' : 'is-err'}`}>{testResult.message}</span>
				)}
			</div>
		</div>
	);
}
