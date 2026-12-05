export const PROVIDERS = [
	{ value: 'gemini', label: 'Google Gemini' },
	{ value: 'deepl', label: 'DeepL' },
	{ value: 'openai', label: 'OpenAI' },
	{ value: 'libretranslate', label: 'LibreTranslate' },
];

export const WIZARD_PROVIDERS = [
	{
		id: 'gemini',
		label: 'Google AI Studio (Gemini)',
		tag: 'Direkomendasikan',
		enTag: 'Recommended',
		desc: 'Interactions API v1: Gemini 4 Hydrogen, Gemini 3.5 Flash-Lite, Gemini 3.8 Flash, Neon/Carbon, dan Gemma 4.',
		enDesc: 'Interactions API v1: Gemini 4 Hydrogen, Gemini 3.5 Flash-Lite, Gemini 3.8 Flash, Neon/Carbon, and Gemma 4.',
	},
	{
		id: 'deepl',
		label: 'DeepL API',
		tag: '500rb/bln Free',
		enTag: '500k/mo Free',
		desc: 'Otomatis mendeteksi API Free (:fx) atau Pro dengan akurasi tinggi.',
		enDesc: 'Automatically detects Free (:fx) or Pro API with high accuracy.',
	},
	{
		id: 'openai',
		label: 'OpenAI / Compatible',
		tag: 'OpenRouter · Groq',
		enTag: 'OpenRouter · Groq',
		desc: 'Gunakan GPT-4o mini, OpenRouter, Groq, atau endpoint OpenAI-compatible.',
		enDesc: 'Use GPT-4o mini, OpenRouter, Groq, or any OpenAI-compatible endpoint.',
	},
	{
		id: 'libretranslate',
		label: 'LibreTranslate',
		tag: 'Self-Hosted',
		enTag: 'Self-Hosted',
		desc: 'Open-source mandiri di server Anda tanpa ketergantungan pihak ketiga.',
		enDesc: 'Self-hosted open-source translation on your own server without third-party limits.',
	},
];

export const GEMINI_MODELS = [
	{ id: 'gemini-4-hydrogen', idLabel: 'Gemini 4 Hydrogen (Direkomendasikan, cepat dan seimbang)', enLabel: 'Gemini 4 Hydrogen (Recommended, fast and balanced)' },
	{ id: 'gemini-3.5-flash-lite', idLabel: 'Gemini 3.5 Flash-Lite (Tercepat dan paling hemat)', enLabel: 'Gemini 3.5 Flash-Lite (Fastest and most affordable)' },
	{ id: 'gemini-3.1-flash-lite', idLabel: 'Gemini 3.1 Flash-Lite (Hemat volume tinggi)', enLabel: 'Gemini 3.1 Flash-Lite (High-volume cost-efficient)' },
	{ id: 'gemini-3.8-flash', idLabel: 'Gemini 3.8 Flash (Stabil)', enLabel: 'Gemini 3.8 Flash (Stable)' },
	{ id: 'gemini-4-neon', idLabel: 'Gemini 4 Neon (Frontier cepat, paid tier)', enLabel: 'Gemini 4 Neon (Fast frontier, paid tier)' },
	{ id: 'gemini-4-carbon', idLabel: 'Gemini 4 Carbon (Penalaran terkuat, paid tier)', enLabel: 'Gemini 4 Carbon (Strongest reasoning, paid tier)' },
	{ id: 'gemini-flash-latest', idLabel: 'Gemini Flash Latest (Alias otomatis)', enLabel: 'Gemini Flash Latest (Auto alias)' },
	{ id: 'gemini-flash-lite-latest', idLabel: 'Gemini Flash-Lite Latest (Alias otomatis)', enLabel: 'Gemini Flash-Lite Latest (Auto alias)' },
	{ id: 'gemini-pro-latest', idLabel: 'Gemini Pro Latest (Alias otomatis)', enLabel: 'Gemini Pro Latest (Auto alias)' },
	{ id: 'gemma-4-31b-it', idLabel: 'Gemma 4 31B IT (Open model)', enLabel: 'Gemma 4 31B IT (Open model)' },
	{ id: 'gemma-4-26b-a4b-it', idLabel: 'Gemma 4 26B A4B MoE (Open model)', enLabel: 'Gemma 4 26B A4B MoE (Open model)' },
];

export const DEPRECATED_GEMINI_MODELS = {
	'gemini-4-argon': {
		replacement: 'gemini-4-carbon',
		idNote: 'Model gemini-4-argon berstatus deprecated (efektif 15 Des 2026) dan otomatis diarahkan ke gemini-4-carbon. Pilih gemini-4-hydrogen atau gemini-4-carbon untuk konfigurasi baru.',
		enNote: 'gemini-4-argon is deprecated (effective Dec 15, 2026) and automatically routes to gemini-4-carbon. Choose gemini-4-hydrogen or gemini-4-carbon for new setups.',
	},
};

export const PROVIDER_GUIDES = {
	gemini: {
		idNote: 'Login akun Google di Google AI Studio, klik Create API key, lalu tempel kunci (AIza...) ke kolom di atas. Tersedia kuota gratis.',
		enNote: 'Sign in with your Google account in Google AI Studio, click Create API key, and paste the key (AIza...) above. Free tier available.',
		links: [
			{
				url: 'https://aistudio.google.com/apikey',
				idLabel: 'Buat API Key Gemini',
				enLabel: 'Get Gemini API Key',
				primary: true,
			},
			{
				url: 'https://ai.google.dev/gemini-api/docs/api-key',
				idLabel: 'Panduan Resmi Google AI',
				enLabel: 'Official Gemini Docs',
				primary: false,
			},
		],
	},
	deepl: {
		idNote: 'Buka DeepL Account > API Keys. Paket DeepL API Free (500.000 karakter/bulan, akhiran :fx) maupun Pro terdeteksi otomatis.',
		enNote: 'Open DeepL Account > API Keys. Both DeepL API Free (500,000 chars/month, :fx suffix) and Pro keys are auto-detected.',
		links: [
			{
				url: 'https://www.deepl.com/your-account/keys',
				idLabel: 'Ambil API Key DeepL',
				enLabel: 'Get DeepL API Key',
				primary: true,
			},
			{
				url: 'https://developers.deepl.com/docs/getting-started/auth',
				idLabel: 'Panduan Resmi DeepL API',
				enLabel: 'Official DeepL Docs',
				primary: false,
			},
		],
	},
	openai: {
		idNote: 'Buat API key dari OpenAI, atau gunakan penyedia OpenAI-compatible (OpenRouter / Groq) dengan menyesuaikan Base URL di bawah.',
		enNote: 'Create an API key from OpenAI, or use an OpenAI-compatible provider (OpenRouter / Groq) by updating the Base URL below.',
		links: [
			{
				url: 'https://platform.openai.com/api-keys',
				idLabel: 'API Key OpenAI',
				enLabel: 'OpenAI API Keys',
				primary: true,
			},
			{
				url: 'https://platform.openai.com/docs/quickstart',
				idLabel: 'Panduan Resmi OpenAI',
				enLabel: 'OpenAI Docs',
				primary: false,
			},
			{
				url: 'https://openrouter.ai/keys',
				idLabel: 'API Key OpenRouter',
				enLabel: 'OpenRouter Keys',
				primary: false,
			},
			{
				url: 'https://console.groq.com/keys',
				idLabel: 'API Key Groq',
				enLabel: 'Groq Keys',
				primary: false,
			},
		],
	},
	libretranslate: {
		idNote: 'Untuk server self-hosted sendiri, API key bersifat opsional kecuali diaktifkan di server. Untuk instance resmi berlangganan, ambil key di Portal.',
		enNote: 'For self-hosted instances, an API key is optional unless enabled on your server. For the managed instance, get a key in the Portal.',
		links: [
			{
				url: 'https://portal.libretranslate.com',
				idLabel: 'Portal API Key LibreTranslate',
				enLabel: 'LibreTranslate Key Portal',
				primary: true,
			},
			{
				url: 'https://docs.libretranslate.com',
				idLabel: 'Dokumentasi Resmi',
				enLabel: 'Official Docs',
				primary: false,
			},
			{
				url: 'https://github.com/LibreTranslate/LibreTranslate',
				idLabel: 'Panduan Self-Host (GitHub)',
				enLabel: 'Self-Host Guide (GitHub)',
				primary: false,
			},
		],
	},
};
