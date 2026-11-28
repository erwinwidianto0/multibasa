import { useEffect, useMemo, useRef, useState } from '@wordpress/element';
import { api } from '../api/client';
import { pickText } from '../i18n/ui';
import SwitcherPreview from '../components/SwitcherPreview';

const STEPS = [
	{ id: 1, num: '01', title: 'Paket & Aktivasi', sub: 'Pilih edisi & lisensi' },
	{ id: 2, num: '02', title: 'Bahasa & URL', sub: 'Bahasa target & permalink' },
	{ id: 3, num: '03', title: 'Provider AI', sub: 'API key BYOK & gaya bahasa' },
	{ id: 4, num: '04', title: 'Switcher & Sistem', sub: 'Tampilan & WordPress Core' },
	{ id: 5, num: '05', title: 'Selesai', sub: 'Tinjau & mulai terjemahkan' },
];

const PROVIDERS = [
	{
		id: 'gemini',
		label: 'Google AI Studio (Gemini)',
		tag: 'Direkomendasikan',
		desc: 'Interactions API v1: Gemini 4 Hydrogen/Argon/Neon/Carbon, 3.5 Flash-Lite, dan Gemma 4.',
	},
	{
		id: 'deepl',
		label: 'DeepL API',
		tag: '500rb/bln Free',
		desc: 'Otomatis mendeteksi API Free (:fx) atau Pro dengan akurasi tinggi.',
	},
	{
		id: 'openai',
		label: 'OpenAI / Compatible',
		tag: 'OpenRouter · Groq',
		desc: 'Gunakan GPT-4o mini, OpenRouter, Groq, atau endpoint OpenAI-compatible.',
	},
	{
		id: 'libretranslate',
		label: 'LibreTranslate',
		tag: 'Self-Hosted',
		desc: 'Open-source mandiri di server Anda tanpa ketergantungan pihak ketiga.',
	},
];

const GEMINI_MODELS = [
	{ id: 'gemini-4-hydrogen', label: 'Gemini 4 Hydrogen (Direkomendasikan)' },
	{ id: 'gemini-3.5-flash-lite', label: 'Gemini 3.5 Flash-Lite (Tercepat & Hemat)' },
	{ id: 'gemini-3.1-flash-lite', label: 'Gemini 3.1 Flash-Lite' },
	{ id: 'gemini-4-argon', label: 'Gemini 4 Argon (Penalaran Efisien)' },
	{ id: 'gemini-4-neon', label: 'Gemini 4 Neon (Paid Tier)' },
	{ id: 'gemini-4-carbon', label: 'Gemini 4 Carbon (Penalaran Terkuat)' },
	{ id: 'gemini-3.8-flash', label: 'Gemini 3.8 Flash' },
	{ id: 'gemini-flash-latest', label: 'Gemini Flash Latest' },
	{ id: 'gemini-flash-lite-latest', label: 'Gemini Flash-Lite Latest' },
	{ id: 'gemini-pro-latest', label: 'Gemini Pro Latest' },
	{ id: 'gemma-4-31b-it', label: 'Gemma 4 31B IT' },
	{ id: 'gemma-4-26b-a4b-it', label: 'Gemma 4 26B A4B MoE' },
];

const BRAND_VOICES = [
	{ value: 'natural_professional', label: 'Natural & Profesional (Default)' },
	{ value: 'friendly_umkm', label: 'Ramah UMKM & Toko Online' },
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
	isProBuild,
	isProActive = false,
	maxTargetLocales = 1,
	brandName,
	onUpdated,
	onKeysUpdated,
	onLicenseChanged,
	onLocalProgress,
	onNavigate,
	onNotify,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const wizardSteps = useMemo(
		() => [
			{
				id: 1,
				num: '01',
				title: isProBuild ? t('Paket & Aktivasi', 'Plan & Activation') : t('Profil Situs', 'Site Profile'),
				sub: isProBuild ? t('Pilih edisi & lisensi', 'Choose edition & license') : t('Pilih pola konfigurasi awal', 'Choose initial setup profile'),
			},
			{ id: 2, num: '02', title: t('Bahasa & URL', 'Languages & URLs'), sub: t('Bahasa target & permalink', 'Target locales & permalinks') },
			{ id: 3, num: '03', title: t('Provider AI', 'AI Provider'), sub: t('API key BYOK & gaya bahasa', 'BYOK API key & brand voice') },
			{ id: 4, num: '04', title: t('Switcher & Sistem', 'Switcher & Core'), sub: t('Tampilan & WordPress Core', 'Display & WordPress Core') },
			{ id: 5, num: '05', title: t('Selesai', 'Finish'), sub: t('Tinjau & mulai terjemahkan', 'Review & start translating') },
		],
		[uiLang, isProBuild]
	);
	const isPreviouslyConfigured = Boolean(settings.onboarding_dismissed);
	const [step, setStep] = useState(isPreviouslyConfigured ? 5 : 1);
	const [planChoice, setPlanChoice] = useState(isProActive ? 'pro' : isProBuild ? 'free' : 'standard');

	// Pro license live state (loaded strictly on Pro build)
	const [licenseData, setLicenseData] = useState(null);
	const [licenseInput, setLicenseInput] = useState('');
	const [activatingLic, setActivatingLic] = useState(false);

	// Step 2–4 unified draft settings state
	const [form, setForm] = useState({
		source_locale: settings.source_locale || 'id_ID',
		target_locales: Array.isArray(settings.target_locales) ? settings.target_locales : [],
		url_mode: settings.url_mode || 'subdirectory',
		prefix_default_locale: Boolean(settings.prefix_default_locale),
		auto_translate_slugs: Boolean(settings.auto_translate_slugs ?? true),
		provider: settings.provider || 'gemini',
		provider_models: { ...(settings.provider_models || {}) },
		openai_base_url: settings.openai_base_url || 'https://api.openai.com/v1',
		libretranslate_url: settings.libretranslate_url || '',
		brand_voice: settings.brand_voice || 'natural_professional',
		switcher_style: settings.switcher_style || 'dropdown',
		switcher_show_flags: Boolean(settings.switcher_show_flags ?? true),
		switcher_show_native: Boolean(settings.switcher_show_native ?? true),
		switcher_floating: Boolean(settings.switcher_floating ?? true),
		switcher_floating_pos: settings.switcher_floating_pos || 'bottom-end',
		auto_detect_banner: Boolean(settings.auto_detect_banner),
		telemetry_opt_in: Boolean(settings.telemetry_opt_in),
	});

	// Step 3 API key & live test state
	const [apiKeyInput, setApiKeyInput] = useState('');
	const [testingAi, setTestingAi] = useState(false);
	const [aiTestResult, setAiTestResult] = useState(null);

	// Step 4 WordPress Core language pack installer
	const [installedCore, setInstalledCore] = useState([]);
	const [autoInstallCorePacks, setAutoInstallCorePacks] = useState(true);
	const [installingCore, setInstallingCore] = useState(false);

	// Final save & done state (resume in Completed view if wizard was already finished)
	const [finishing, setFinishing] = useState(false);
	const [completed, setCompleted] = useState(isPreviouslyConfigured);

	// One-Click Translate Entire Site to All Languages state
	const [inventory, setInventory] = useState(null);
	const [scopePosts, setScopePosts] = useState(true);
	const [scopeSiteTerms, setScopeSiteTerms] = useState(true);
	const [scopeCorePacks, setScopeCorePacks] = useState(true);
	const [scopeGettext, setScopeGettext] = useState(true);
	const [oneClickRunning, setOneClickRunning] = useState(false);
	const [oneClickDone, setOneClickDone] = useState(false);
	const [oneClickStatusText, setOneClickStatusText] = useState('');
	const [oneClickPct, setOneClickPct] = useState(0);
	const [langProgress, setLangProgress] = useState({});
	const cancelOneClickRef = useRef(false);

	useEffect(() => {
		if (isProBuild) {
			api.getLicense()
				.then((res) => {
					setLicenseData(res);
					if (res?.is_active) setPlanChoice('pro');
				})
				.catch(() => {});
		}
		api.listGettextDomains()
			.then((res) => setInstalledCore(res.installed_core_locales || []))
			.catch(() => {});
		api.getWizardInventory()
			.then(setInventory)
			.catch(() => {});
	}, [isProBuild]);

	const catalogEntries = useMemo(() => Object.entries(catalog || {}), [catalog]);
	const currentKeyInfo = (keys && keys[form.provider]) || { has_key: false, masked: '' };
	const licState = licenseData?.state || {};
	const licActive = licenseData !== null ? Boolean(licenseData?.is_active) : Boolean(isProActive);
	const targetLimit = licActive ? 0 : Math.max(1, Number(maxTargetLocales || 1));

	const previewLocale = form.target_locales[0] || (form.source_locale === 'en_US' ? 'id_ID' : 'en_US');
	const previewCode = catalog?.[previewLocale]?.code || 'en';
	const previewUrl =
		form.url_mode === 'query'
			? `${window.location.origin}/halaman-contoh/?lang=${previewCode}`
			: `${window.location.origin}/${previewCode}/halaman-contoh/`;

	const toggleTargetLocale = (loc) => {
		if (loc === form.source_locale) return;
		const exists = form.target_locales.includes(loc);
		if (!exists && targetLimit > 0 && form.target_locales.length >= targetLimit) {
			onNotify(
				isProBuild
					? 'Mode Free mendukung maksimal 1 bahasa target (1 bahasa utama + 1 bahasa switch). Hapus centang bahasa saat ini untuk mengganti, atau aktifkan Lisensi Pro di Langkah 01.'
					: 'Mode Free mendukung maksimal 1 bahasa target (1 bahasa utama + 1 bahasa switch). Hapus centang bahasa saat ini untuk mengganti.',
				'err'
			);
			return;
		}
		setForm((prev) => ({
			...prev,
			target_locales: exists ? prev.target_locales.filter((x) => x !== loc) : [...prev.target_locales, loc],
		}));
	};

	const handleActivateLicense = (e) => {
		e.preventDefault();
		const cleaned = licenseInput.trim();
		if (!cleaned) {
			onNotify('Masukkan License Key terlebih dahulu.', 'err');
			return;
		}
		setActivatingLic(true);
		api.activateLicense(cleaned)
			.then((res) => {
				if (res.ok) {
					setLicenseInput('');
					onNotify(res.message || 'Lisensi MultiBasa Pro berhasil diaktifkan.');
					return api.getLicense().then((licRes) => {
						setLicenseData(licRes);
						if (onLicenseChanged) onLicenseChanged(Boolean(licRes?.is_active));
					});
				}
				onNotify(res.message || 'Aktivasi lisensi gagal. Periksa kembali key Anda.', 'err');
				return null;
			})
			.catch((err) => onNotify(err.message || 'Gagal menghubungi server lisensi.', 'err'))
			.finally(() => setActivatingLic(false));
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
				onNotify('Koneksi AI berhasil diverifikasi.');
			} else {
				onNotify(testRes.message || 'Uji koneksi AI gagal.', 'err');
			}
		} catch (err) {
			setAiTestResult({ ok: false, message: err.message || 'Koneksi ke provider AI gagal.' });
			onNotify(err.message || 'Gagal menguji koneksi AI.', 'err');
		} finally {
			setTestingAi(false);
		}
	};

	const handleInstallCoreNow = () => {
		const targetList = Array.from(new Set([form.source_locale, ...form.target_locales]));
		if (targetList.length === 0) return;
		setInstallingCore(true);
		api.installCoreLanguagePacks(targetList)
			.then((res) => {
				setInstalledCore(res.installed_core_locales || []);
				const newly = Object.values(res.results || {}).filter((s) => s === 'installed').length;
				onNotify(
					newly > 0
						? `Berhasil memasang ${newly} paket bahasa resmi WordPress Core.`
						: 'Semua paket bahasa resmi WordPress Core yang tersedia sudah terpasang.'
				);
			})
			.catch((err) => onNotify(err.message || 'Gagal memasang paket bahasa WordPress Core.', 'err'))
			.finally(() => setInstallingCore(false));
	};

	const handleNext = () => {
		if (step === 1 && !isProBuild) {
			// Apply clean editorial preset defaults on Free edition without locking anything.
			if (planChoice === 'portal') {
				setForm((prev) => ({ ...prev, switcher_floating: true, switcher_style: 'dropdown' }));
			}
		}
		if (step === 2 && form.target_locales.length === 0) {
			onNotify('Pilih minimal 1 bahasa target terlebih dahulu.', 'err');
			return;
		}
		setStep((s) => Math.min(5, s + 1));
	};

	const runJobIdToCompletion = async (jobId, targetLocale, stageLabel, onTickUpdate, globalProgressCtx = null) => {
		if (!jobId || cancelOneClickRef.current) return;

		let safetyTicks = 0;
		while (!cancelOneClickRef.current && safetyTicks < 5000) {
			let tickRes;
			try {
				tickRes = await api.tickJob(jobId);
			} catch (netErr) {
				let remain = 8;
				while (remain > 0 && !cancelOneClickRef.current) {
					const msg = `${stageLabel} (${targetLocale}) — koneksi API terganggu, mencoba ulang otomatis dalam ${remain} dtk...`;
					setOneClickStatusText(msg);
					if (globalProgressCtx) {
						onLocalProgress?.({ ...globalProgressCtx, status: `retrying (${remain}s)`, lastError: netErr?.message || '' });
					}
					await new Promise((r) => setTimeout(r, 1000));
					remain -= 1;
				}
				continue;
			}

			const job = tickRes?.job;
			if (!job) break;
			if (onTickUpdate) onTickUpdate(job);

			if (tickRes.waiting && Number(tickRes.wait_seconds || 0) > 0) {
				let remain = Math.min(300, Number(tickRes.wait_seconds));
				while (remain > 0 && !cancelOneClickRef.current) {
					setOneClickStatusText(
						`Kuota token API sementara tercapai (${targetLocale} · ${stageLabel}) — melanjutkan otomatis dalam ${remain} dtk...`
					);
					if (globalProgressCtx) {
						onLocalProgress?.({
							...globalProgressCtx,
							status: `menunggu kuota token (${remain} dtk)`,
							lastError: job.last_error || '',
						});
					}
					await new Promise((r) => setTimeout(r, 1000));
					remain -= 1;
				}
				continue;
			}

			safetyTicks += 1;

			// If server paused job after exhausting 12 consecutive rate-limit cooldowns, wait 90s then auto-resume until truly succeeded.
			if (job.status === 'paused' && !cancelOneClickRef.current) {
				let remain = 90;
				while (remain > 0 && !cancelOneClickRef.current) {
					setOneClickStatusText(
						`Kuota token API masih penuh (${targetLocale} · ${stageLabel}) — auto-resume dalam ${remain} dtk...`
					);
					if (globalProgressCtx) {
						onLocalProgress?.({
							...globalProgressCtx,
							status: `auto-resume (${remain} dtk)`,
							lastError: job.last_error || '',
						});
					}
					await new Promise((r) => setTimeout(r, 1000));
					remain -= 1;
				}
				if (!cancelOneClickRef.current) {
					await api.controlJob(jobId, 'resume').catch(() => {});
					continue;
				}
			}

			if (['completed', 'failed', 'cancelled'].includes(job.status)) {
				if (job.status === 'failed') {
					throw new Error(job.last_error || `Antrean #${jobId} gagal pada ${targetLocale} (${stageLabel}).`);
				}
				break;
			}
			await new Promise((r) => setTimeout(r, 450));
		}

		if (cancelOneClickRef.current) {
			await api.controlJob(jobId, 'cancel').catch(() => {});
		}
	};

	const runJobToCompletion = async (jobType, targetLocale, ids, stageLabel, onTickUpdate, globalProgressCtx = null) => {
		if (!ids || ids.length === 0 || cancelOneClickRef.current) return;
		const startRes = await api.startJob({
			job_type: jobType,
			target_locale: targetLocale,
			ids,
		});
		const jobId = startRes?.job?.id || startRes?.job_id;
		if (!jobId) {
			throw new Error(startRes?.message || `Gagal memulai antrean ${jobType} (${targetLocale}).`);
		}
		await runJobIdToCompletion(jobId, targetLocale, stageLabel, onTickUpdate, globalProgressCtx);
	};

	const saveWizardConfig = async () => {
		if (apiKeyInput.trim()) {
			const keyRes = await api.saveProviderKey(form.provider, apiKeyInput.trim());
			if (keyRes.keys) onKeysUpdated(keyRes.keys);
			setApiKeyInput('');
		}
		const payload = {
			...form,
			target_locales: targetLimit > 0 ? (form.target_locales || []).slice(0, targetLimit) : form.target_locales,
			onboarding_dismissed: true,
		};
		const res = await api.saveSettings(payload);
		if (res.settings) onUpdated(res.settings);
	};

	const handleFinish = async () => {
		setFinishing(true);
		try {
			await saveWizardConfig();

			if (autoInstallCorePacks && form.target_locales.length > 0) {
				const missingCore = form.target_locales.filter((l) => l !== 'en_US' && !installedCore.includes(l));
				if (missingCore.length > 0) {
					const packRes = await api.installCoreLanguagePacks(missingCore);
					if (packRes.installed_core_locales) setInstalledCore(packRes.installed_core_locales);
				}
			}

			setCompleted(true);
			onNotify('Konfigurasi MultiBasa selesai disimpan dan siap digunakan.');
		} catch (err) {
			onNotify(err.message || 'Gagal menyimpan konfigurasi.', 'err');
		} finally {
			setFinishing(false);
		}
	};

	const handleOneClickTranslateAll = async () => {
		const locales = form.target_locales || [];
		if (locales.length === 0) {
			onNotify('Pilih minimal 1 bahasa target terlebih dahulu di Langkah 02.', 'err');
			setStep(2);
			setCompleted(false);
			return;
		}
		if (!currentKeyInfo.has_key && !apiKeyInput.trim() && form.provider !== 'libretranslate') {
			onNotify('Masukkan dan simpan API Key AI terlebih dahulu di Langkah 03.', 'err');
			setStep(3);
			setCompleted(false);
			return;
		}
		if (!scopePosts && !scopeSiteTerms && !scopeCorePacks && !scopeGettext) {
			onNotify('Centang minimal 1 cakupan terjemahan terlebih dahulu.', 'err');
			return;
		}

		cancelOneClickRef.current = false;
		setOneClickRunning(true);
		setOneClickDone(false);
		setOneClickPct(2);
		setOneClickStatusText('Menyimpan konfigurasi & memindai seluruh konten, menu, media, tema & plugin...');
		onLocalProgress?.({
			title: t('Terjemahan Penuh 1-Klik Semua Bahasa', 'One-Click Full-Site Translation'),
			locale: `${locales.length} ${t('bahasa', 'languages')}`,
			processed: 0,
			total: locales.length,
			failed: 0,
			status: 'running',
		});

		const initialMap = {};
		locales.forEach((loc) => {
			initialMap[loc] = { status: 'queued', label: 'Menunggu' };
		});
		setLangProgress(initialMap);

		try {
			await saveWizardConfig();

			const inv = (await api.getWizardInventory().catch(() => null)) || inventory;
			if (inv) setInventory(inv);

			if (scopeCorePacks && !cancelOneClickRef.current) {
				const missingCore = locales.filter((l) => l !== 'en_US' && !installedCore.includes(l));
				if (missingCore.length > 0) {
					setOneClickStatusText(`Memasang ${missingCore.length} paket bahasa resmi WordPress Core...`);
					const packRes = await api.installCoreLanguagePacks(missingCore).catch(() => null);
					if (packRes?.installed_core_locales) setInstalledCore(packRes.installed_core_locales);
				}
			}

			const postIds = scopePosts ? inv?.post_ids || [] : [];
			const productIds = scopePosts && inv?.can_translate_woocommerce ? inv?.product_ids || [] : [];
			const termIds = scopeSiteTerms ? inv?.term_ids || [] : [];
			const commentIds = scopePosts ? inv?.comment_ids || [] : [];
			const userIds = scopeSiteTerms ? inv?.user_ids || [] : [];
			const archiveSlugs = scopeSiteTerms ? inv?.archive_slugs || [] : [];
			const menuItemIds = scopeSiteTerms ? inv?.menu_item_ids || [] : [];
			const mediaIds = scopeSiteTerms ? inv?.media_ids || [] : [];
			const gettextDomains = scopeGettext ? inv?.gettext_domains || [] : [];

			const stagesPerLang =
				(scopeSiteTerms ? 1 : 0) +
				(postIds.length > 0 ? 1 : 0) +
				(productIds.length > 0 ? 1 : 0) +
				(termIds.length > 0 ? 1 : 0) +
				(commentIds.length > 0 ? 1 : 0) +
				(userIds.length > 0 ? 1 : 0) +
				(archiveSlugs.length > 0 ? 1 : 0) +
				(menuItemIds.length > 0 ? 1 : 0) +
				(mediaIds.length > 0 ? 1 : 0) +
				gettextDomains.length;
			const totalUnits = Math.max(1, locales.length * Math.max(1, stagesPerLang));
			let completedUnits = 0;

			const totalLangs = locales.length;
			let okCount = 0;
			let errCount = 0;

			const reportProgress = (loc, stageDesc) => {
				const pctNow = Math.min(99, Math.max(3, Math.round((completedUnits / totalUnits) * 100)));
				setOneClickPct(pctNow);
				onLocalProgress?.({
					title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stageDesc}`,
					locale: loc,
					processed: completedUnits,
					total: totalUnits,
					failed: errCount,
					status: 'running',
				});
			};

			for (let idx = 0; idx < totalLangs; idx += 1) {
				if (cancelOneClickRef.current) break;
				const loc = locales[idx];
				const nativeName = catalog?.[loc]?.native || loc;
				setLangProgress((prev) => ({
					...prev,
					[loc]: { status: 'running', label: 'Memproses...' },
				}));

				try {
					if (scopeSiteTerms && !cancelOneClickRef.current) {
						const stage = 'Identitas Situs & Widget';
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage}...`);
						reportProgress(loc, stage);
						await runJobToCompletion('site', loc, [1], stage, null, {
							title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
							locale: loc,
							processed: completedUnits,
							total: totalUnits,
							failed: errCount,
						});
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					if (postIds.length > 0 && !cancelOneClickRef.current) {
						const stage = 'Post, Halaman, Elementor, SEO & Slug';
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage} (${postIds.length})...`);
						reportProgress(loc, stage);
						await runJobToCompletion(
							'posts',
							loc,
							postIds,
							stage,
							(job) => {
								setOneClickStatusText(
									`[${idx + 1}/${totalLangs}] ${nativeName} · Konten, Elementor, SEO & Slug ${job.processed_items}/${job.total_items}...`
								);
							},
							{
								title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
								locale: loc,
								processed: completedUnits,
								total: totalUnits,
								failed: errCount,
							}
						);
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					if (productIds.length > 0 && !cancelOneClickRef.current) {
						const stage = 'Produk WooCommerce';
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage} (${productIds.length})...`);
						reportProgress(loc, stage);
						await runJobToCompletion(
							'woocommerce',
							loc,
							productIds,
							stage,
							(job) => {
								setOneClickStatusText(
									`[${idx + 1}/${totalLangs}] ${nativeName} · Produk ${job.processed_items}/${job.total_items}...`
								);
							},
							{
								title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
								locale: loc,
								processed: completedUnits,
								total: totalUnits,
								failed: errCount,
							}
						);
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					if (termIds.length > 0 && !cancelOneClickRef.current) {
						const stage = 'Kategori & Tag';
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage} (${termIds.length})...`);
						reportProgress(loc, stage);
						await runJobToCompletion(
							'terms',
							loc,
							termIds,
							stage,
							(job) => {
								setOneClickStatusText(
									`[${idx + 1}/${totalLangs}] ${nativeName} · Kategori & Tag ${job.processed_items}/${job.total_items}...`
								);
							},
							{
								title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
								locale: loc,
								processed: completedUnits,
								total: totalUnits,
								failed: errCount,
							}
						);
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					if (commentIds.length > 0 && !cancelOneClickRef.current) {
						const stage = 'Komentar & Ulasan';
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage} (${commentIds.length})...`);
						reportProgress(loc, stage);
						await runJobToCompletion(
							'comments',
							loc,
							commentIds,
							stage,
							(job) => {
								setOneClickStatusText(
									`[${idx + 1}/${totalLangs}] ${nativeName} · Komentar ${job.processed_items}/${job.total_items}...`
								);
							},
							{
								title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
								locale: loc,
								processed: completedUnits,
								total: totalUnits,
								failed: errCount,
							}
						);
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					if (userIds.length > 0 && !cancelOneClickRef.current) {
						const stage = 'Biografi User & Penulis';
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage} (${userIds.length})...`);
						reportProgress(loc, stage);
						await runJobToCompletion(
							'users',
							loc,
							userIds,
							stage,
							(job) => {
								setOneClickStatusText(
									`[${idx + 1}/${totalLangs}] ${nativeName} · User ${job.processed_items}/${job.total_items}...`
								);
							},
							{
								title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
								locale: loc,
								processed: completedUnits,
								total: totalUnits,
								failed: errCount,
							}
						);
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					if (archiveSlugs.length > 0 && !cancelOneClickRef.current) {
						const stage = 'Arsip Tipe Konten';
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage} (${archiveSlugs.length})...`);
						reportProgress(loc, stage);
						await runJobToCompletion(
							'archives',
							loc,
							archiveSlugs,
							stage,
							(job) => {
								setOneClickStatusText(
									`[${idx + 1}/${totalLangs}] ${nativeName} · Arsip ${job.processed_items}/${job.total_items}...`
								);
							},
							{
								title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
								locale: loc,
								processed: completedUnits,
								total: totalUnits,
								failed: errCount,
							}
						);
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					if (menuItemIds.length > 0 && !cancelOneClickRef.current) {
						const stage = 'Menu Navigasi';
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage} (${menuItemIds.length})...`);
						reportProgress(loc, stage);
						await runJobToCompletion(
							'menus',
							loc,
							menuItemIds,
							stage,
							(job) => {
								setOneClickStatusText(
									`[${idx + 1}/${totalLangs}] ${nativeName} · Menu Navigasi ${job.processed_items}/${job.total_items}...`
								);
							},
							{
								title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
								locale: loc,
								processed: completedUnits,
								total: totalUnits,
								failed: errCount,
							}
						);
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					if (mediaIds.length > 0 && !cancelOneClickRef.current) {
						const stage = 'Media (Alt Text & Caption)';
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage} (${mediaIds.length})...`);
						reportProgress(loc, stage);
						await runJobToCompletion(
							'media',
							loc,
							mediaIds,
							stage,
							(job) => {
								setOneClickStatusText(
									`[${idx + 1}/${totalLangs}] ${nativeName} · Media ${job.processed_items}/${job.total_items}...`
								);
							},
							{
								title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
								locale: loc,
								processed: completedUnits,
								total: totalUnits,
								failed: errCount,
							}
						);
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					for (const dom of gettextDomains) {
						if (cancelOneClickRef.current) break;
						const stage = `${dom.type === 'core' ? 'WP Core' : dom.type === 'theme' ? 'Tema' : 'Plugin'}: ${dom.name}`;
						setOneClickStatusText(`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage}...`);
						reportProgress(loc, stage);
						const gRes = await api.startGettextAiBatch(dom.domain, loc).catch(() => null);
						const gJobId = gRes?.job?.id || gRes?.job_id || 0;
						if (gJobId > 0) {
							await runJobIdToCompletion(
								gJobId,
								loc,
								stage,
								(job) => {
									setOneClickStatusText(
										`[${idx + 1}/${totalLangs}] ${nativeName} · ${stage} (${job.processed_items}/${job.total_items} batch)...`
									);
								},
								{
									title: `${t('Terjemahan Penuh 1-Klik', 'One-Click Full-Site')} · ${stage}`,
									locale: loc,
									processed: completedUnits,
									total: totalUnits,
									failed: errCount,
								}
							);
						}
						completedUnits += 1;
						reportProgress(loc, stage);
					}

					if (!cancelOneClickRef.current) {
						okCount += 1;
						setLangProgress((prev) => ({
							...prev,
							[loc]: { status: 'done', label: 'Selesai' },
						}));
					}
				} catch (langErr) {
					errCount += 1;
					setLangProgress((prev) => ({
						...prev,
						[loc]: { status: 'error', label: 'Gagal' },
					}));
					onNotify(`${nativeName}: ${langErr.message || 'Terjemahan gagal.'}`, 'err');
				}
			}

			if (cancelOneClickRef.current) {
				setOneClickStatusText('Proses terjemahan dihentikan oleh pengguna. Progres sebelumnya tetap tersimpan.');
				onLocalProgress?.({
					title: t('Terjemahan Penuh 1-Klik Semua Bahasa', 'One-Click Full-Site Translation'),
					locale: `${locales.length} ${t('bahasa', 'languages')}`,
					processed: completedUnits,
					total: totalUnits,
					failed: errCount,
					status: 'cancelled',
				});
				onNotify('Terjemahan massal dihentikan. Hasil yang sudah selesai tetap aman di cache.');
			} else {
				setOneClickPct(100);
				setOneClickDone(true);
				setCompleted(true);
				setOneClickStatusText(
					errCount === 0
						? `Seluruh situs (Konten, Elementor, SEO, Slug, Menu, Media, WP Core, Tema & Plugin) berhasil diterjemahkan ke ${okCount} bahasa target.`
						: `Selesai untuk ${okCount} bahasa (${errCount} bahasa perlu dicek ulang).`
				);
				onLocalProgress?.({
					title: t('Terjemahan Penuh 1-Klik Semua Bahasa', 'One-Click Full-Site Translation'),
					locale: `${okCount}/${locales.length} ${t('bahasa', 'languages')}`,
					processed: totalUnits,
					total: totalUnits,
					failed: errCount,
					status: errCount > 0 ? 'failed' : 'completed',
				});
				onNotify(
					errCount === 0
						? `One-Click Translate selesai: ${okCount} bahasa aktif siap dikunjungi.`
						: `Selesai untuk ${okCount} bahasa, ${errCount} bahasa gagal.`,
					errCount > 0 ? 'err' : 'ok'
				);
			}
		} catch (err) {
			onNotify(err.message || 'Gagal menjalankan terjemahan 1-klik.', 'err');
			setOneClickStatusText(err.message || 'Gagal menjalankan proses terjemahan.');
		} finally {
			setOneClickRunning(false);
		}
	};

	const stopOneClick = () => {
		cancelOneClickRef.current = true;
		setOneClickStatusText('Menghentikan antrean dengan aman...');
	};

	const handleReconfigure = () => {
		if (oneClickRunning) return;
		setCompleted(false);
		setStep(1);
	};

	const renderSummaryLedger = () => (
		<div className="mlbs-wiz-summary-grid" style={{ width: '100%' }}>
			<div className="mlbs-wiz-summary-card">
				<div className="mlbs-wiz-summary-head">
					<span>Paket &amp; Edisi</span>
					<button
						type="button"
						className="mlbs-wiz-edit-link"
						disabled={oneClickRunning}
						onClick={() => {
							setCompleted(false);
							setStep(1);
						}}
					>
						Ubah
					</button>
				</div>
				<strong>
					{isProBuild
						? planChoice === 'pro'
							? licActive
								? `MultiBasa Pro (${String(licState.plan || 'Aktif').toUpperCase()})`
								: 'MultiBasa Pro (Belum Aktivasi)'
							: 'Free Core'
						: planChoice === 'portal'
							? 'Portal Multibahasa'
							: 'Blog & Profil Bisnis'}
				</strong>
				<span className="mlbs-row-help">
					{isProBuild && licActive
						? `Key ${licState.key_masked || ''} terverifikasi`
						: 'Dapat ditingkatkan kapan saja'}
				</span>
			</div>

			<div className="mlbs-wiz-summary-card">
				<div className="mlbs-wiz-summary-head">
					<span>Bahasa &amp; URL</span>
					<button
						type="button"
						className="mlbs-wiz-edit-link"
						disabled={oneClickRunning}
						onClick={() => {
							setCompleted(false);
							setStep(2);
						}}
					>
						Ubah
					</button>
				</div>
				<strong className="mlbs-num">
					{catalog?.[form.source_locale]?.native || form.source_locale} → {form.target_locales.length} Bahasa Target
				</strong>
				<span className="mlbs-row-help">
					Mode: {form.url_mode === 'query' ? 'Query (?lang=)' : 'Subdirectory (/en/)'}
					{isProBuild && form.auto_translate_slugs ? ' · Slug UTF-8 aktif' : ''}
				</span>
			</div>

			<div className="mlbs-wiz-summary-card">
				<div className="mlbs-wiz-summary-head">
					<span>Provider AI (BYOK)</span>
					<button
						type="button"
						className="mlbs-wiz-edit-link"
						disabled={oneClickRunning}
						onClick={() => {
							setCompleted(false);
							setStep(3);
						}}
					>
						Ubah
					</button>
				</div>
				<strong>{activeProviderMeta.label}</strong>
				<span className="mlbs-row-help">
					{currentKeyInfo.has_key || apiKeyInput.trim() ? 'API key siap' : 'API key belum diisi'} · {activeVoiceLabel}
				</span>
			</div>

			<div className="mlbs-wiz-summary-card">
				<div className="mlbs-wiz-summary-head">
					<span>Switcher &amp; Sistem WP</span>
					<button
						type="button"
						className="mlbs-wiz-edit-link"
						disabled={oneClickRunning}
						onClick={() => {
							setCompleted(false);
							setStep(4);
						}}
					>
						Ubah
					</button>
				</div>
				<strong>
					{form.switcher_style === 'dropdown'
						? 'Dropdown'
						: form.switcher_style === 'inline'
							? 'Baris Teks'
							: 'Bendera'}{' '}
					{form.switcher_floating ? '· Floating Aktif' : '· Manual'}
				</strong>
				<span className="mlbs-row-help mlbs-num">
					WP Core: {installedCore.length} bahasa terpasang
					{autoInstallCorePacks ? ' (auto-sinkron saat simpan)' : ''}
				</span>
			</div>
		</div>
	);

	const previewLangs = useMemo(() => {
		const list = [form.source_locale, ...form.target_locales.slice(0, 3)];
		return Array.from(new Set(list)).map((loc) => ({
			loc,
			code: catalog?.[loc]?.code || loc.slice(0, 2),
			native: catalog?.[loc]?.native || loc,
			flag: catalog?.[loc]?.flag || 'en',
		}));
	}, [form.source_locale, form.target_locales, catalog]);

	const progressPct = Math.round(((completed ? 5 : step) / 5) * 100);
	const activeProviderMeta = PROVIDERS.find((p) => p.id === form.provider) || PROVIDERS[0];
	const activeVoiceLabel = BRAND_VOICES.find((v) => v.value === form.brand_voice)?.label || form.brand_voice;
	const invCounts = inventory?.counts || { posts: 0, pages: 0, products: 0, other_cpts: 0, terms: 0, total_items: 0 };
	const totalContentCount = (invCounts.posts || 0) + (invCounts.pages || 0) + (invCounts.other_cpts || 0);

	const renderOneClickConsole = () => (
		<div className="mlbs-wiz-oneclick">
			<div className="mlbs-wiz-oneclick-head">
				<div>
					<div className="mlbs-wiz-eyebrow" style={{ marginBottom: '2px' }}>
						ONE-CLICK FULL-SITE TRANSLATION
					</div>
					<h3 className="mlbs-wiz-oneclick-title">
						Terjemahkan seluruh situs ke semua bahasa dalam 1 klik
					</h3>
					<p className="mlbs-wiz-oneclick-desc">
						Otomatis menyimpan pengaturan lalu menerjemahkan <strong>Post, Halaman, Elementor, SEO &amp; Slug, Produk, Kategori/Tag, Komentar/Ulasan, Profil Penulis, Arsip, Menu, Media, Identitas Situs, Widget, WordPress Core, Tema Aktif &amp; Plugin Aktif</strong> ke{' '}
						<strong className="mlbs-num">{form.target_locales.length} bahasa target</strong> secara berurutan dengan retry otomatis saat kuota AI limit.
					</p>
				</div>
				<div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
					{oneClickRunning ? (
						<button type="button" className="mlbs-btn mlbs-btn-danger" onClick={stopOneClick}>
							Hentikan
						</button>
					) : (
						<button
							type="button"
							className="mlbs-btn mlbs-btn-primary"
							disabled={finishing || form.target_locales.length === 0}
							onClick={handleOneClickTranslateAll}
						>
							{oneClickDone
								? `Jalankan Ulang Semua (${form.target_locales.length} Bahasa)`
								: `Terjemahkan Semua Bahasa (${form.target_locales.length})`}
						</button>
					)}
				</div>
			</div>

			<div className="mlbs-wiz-oneclick-body">
				<div className="mlbs-wiz-inv-bar mlbs-num">
					<span className="mlbs-wiz-inv-pill">
						<strong>{totalContentCount}</strong> Post &amp; Halaman
					</span>
					{invCounts.products > 0 && (
						<span className="mlbs-wiz-inv-pill">
							<strong>{invCounts.products}</strong> Produk WooCommerce
						</span>
					)}
					<span className="mlbs-wiz-inv-pill">
						<strong>{invCounts.terms || 0}</strong> Kategori &amp; Tag
					</span>
					<span className="mlbs-wiz-inv-pill">
						<strong>{(invCounts.comments || 0) + (invCounts.users || 0) + (invCounts.archives || 0)}</strong> Komentar, User &amp; Arsip
					</span>
					<span className="mlbs-wiz-inv-pill">
						<strong>{(invCounts.menu_items || 0) + (invCounts.media || 0)}</strong> Menu &amp; Media
					</span>
					<span className="mlbs-wiz-inv-pill">
						<strong>{invCounts.gettext_domains || 0}</strong> WP Core, Tema &amp; Plugin Aktif
					</span>
					<span className="mlbs-wiz-inv-pill">
						<strong>{form.target_locales.length}</strong> Bahasa Target
					</span>
				</div>

				{!oneClickRunning && (
					<div className="mlbs-wiz-scope-row">
						<label>
							<input
								type="checkbox"
								checked={scopePosts}
								onChange={(e) => setScopePosts(e.target.checked)}
							/>
							Post, Halaman, Elementor, SEO, Slug{invCounts.products > 0 ? ' & Produk' : ''}
						</label>
						<label>
							<input
								type="checkbox"
								checked={scopeSiteTerms}
								onChange={(e) => setScopeSiteTerms(e.target.checked)}
							/>
							Identitas Situs, Widget, Kategori/Tag, Menu &amp; Media
						</label>
						<label>
							<input
								type="checkbox"
								checked={scopeGettext}
								onChange={(e) => setScopeGettext(e.target.checked)}
							/>
							String WP Core, Tema Aktif &amp; Plugin Aktif (.po/.mo)
						</label>
						<label>
							<input
								type="checkbox"
								checked={scopeCorePacks}
								onChange={(e) => setScopeCorePacks(e.target.checked)}
							/>
							Paket Bahasa Resmi WordPress Core
						</label>
					</div>
				)}

				{(oneClickRunning || oneClickDone || Object.keys(langProgress).length > 0) && (
					<div className="mlbs-wiz-run-box">
						<div className="mlbs-wiz-run-top">
							<span>{oneClickStatusText || 'Siap dijalankan.'}</span>
							<strong className="mlbs-num">{oneClickPct}%</strong>
						</div>
						<div className="mlbs-progress" style={{ margin: 0 }}>
							<div className="mlbs-progress-fill" style={{ width: `${oneClickPct}%` }} />
						</div>
						<div className="mlbs-wiz-lang-status-grid">
							{form.target_locales.map((loc) => {
								const meta = catalog?.[loc] || { native: loc, code: loc.slice(0, 2), flag: 'en' };
								const st = langProgress[loc] || { status: 'queued', label: 'Menunggu' };
								return (
									<div key={loc} className={`mlbs-wiz-lang-status is-${st.status}`}>
										<span className="mlbs-wiz-lang-status-left">
											<img className="mlbs-flag-sm" src={`${flagsUrl}${meta.flag}.svg`} alt="" aria-hidden="true" />
											<span>{meta.native}</span>
										</span>
										<span className="mlbs-wiz-lang-state">{st.label}</span>
									</div>
								);
							})}
						</div>
					</div>
				)}
			</div>
		</div>
	);

	return (
		<div className="mlbs-wiz-shell">
			{/* Left Architectural Step Rail */}
			<aside className="mlbs-wiz-rail" aria-label={t('Tahapan Setup', 'Setup Steps')}>
				<div className="mlbs-wiz-rail-head">
					<div className="mlbs-wiz-eyebrow">{t('PANDUAN KONFIGURASI', 'CONFIGURATION WIZARD')}</div>
					<div className="mlbs-wiz-rail-title">{brandName} Setup</div>
					<div className="mlbs-wiz-progress-track" aria-hidden="true">
						<div className="mlbs-wiz-progress-fill" style={{ width: `${progressPct}%` }} />
					</div>
				</div>

				<ol className="mlbs-wiz-stepper">
					{wizardSteps.map((s) => {
						const isDone = completed || s.id < step;
						const isActive = !completed && s.id === step;
						return (
							<li key={s.id}>
								<button
									type="button"
									className={`mlbs-wiz-step-item ${isActive ? 'is-active' : ''} ${isDone ? 'is-done' : ''}`}
									onClick={() => {
										setCompleted(false);
										setStep(s.id);
									}}
									aria-current={isActive ? 'step' : undefined}
								>
									<span className="mlbs-wiz-step-dot mlbs-num">
										{isDone ? <CheckSvg size={13} /> : s.num}
									</span>
									<span className="mlbs-wiz-step-text">
										<strong>{s.title}</strong>
										<span>{s.sub}</span>
									</span>
								</button>
							</li>
						);
					})}
				</ol>

				<div className="mlbs-wiz-rail-foot" style={{ display: 'flex', flexDirection: 'column', gap: '8px', alignItems: 'flex-start' }}>
					{completed ? (
						<button type="button" className="mlbs-wiz-skip" disabled={oneClickRunning} onClick={handleReconfigure}>
							{t('Konfigurasi Ulang', 'Reconfigure')}
						</button>
					) : (
						isPreviouslyConfigured && (
							<button
								type="button"
								className="mlbs-wiz-skip"
								disabled={oneClickRunning}
								onClick={() => setCompleted(true)}
							>
								{t('Kembali ke Ringkasan Selesai', 'Back to Completed Summary')}
							</button>
						)
					)}
					<button type="button" className="mlbs-wiz-skip" onClick={() => onNavigate('dashboard')}>
						{t('Keluar ke Ringkasan', 'Exit to Overview')}
					</button>
				</div>
			</aside>

			{/* Right Editorial Stage */}
			<section className="mlbs-wiz-stage">
				{completed ? (
					<div className="mlbs-wiz-body mlbs-wiz-done">
						<div className="mlbs-wiz-done-head">
							<div>
								<div className="mlbs-wiz-done-icon" aria-hidden="true">
									<CheckSvg size={24} />
								</div>
								<div className="mlbs-wiz-eyebrow">{t('KONFIGURASI SELESAI', 'SETUP COMPLETED')}</div>
								<h2 className="mlbs-wiz-heading">{t('Situs multibahasa Anda siap dijalankan', 'Your multilingual site is ready')}</h2>
								<p className="mlbs-wiz-sub">
									{t(
										'Seluruh pengaturan bahasa, routing URL, provider AI, switcher frontend, dan paket sistem WordPress Core telah tersimpan. Anda dapat langsung menjalankan terjemahan 1-klik atau mengubah konfigurasi kapan saja.',
										'All language, URL routing, AI provider, frontend switcher, and WordPress Core pack settings are saved. You can run 1-click translation now or reconfigure anytime.'
									)}
								</p>
							</div>
							<button
								type="button"
								className="mlbs-btn"
								disabled={oneClickRunning}
								onClick={handleReconfigure}
							>
								{t('Konfigurasi Ulang', 'Reconfigure')}
							</button>
						</div>

						{renderSummaryLedger()}

						{renderOneClickConsole()}

						<div className="mlbs-wiz-launch-grid">
							<button type="button" className="mlbs-wiz-launch-card" onClick={() => onNavigate('bulk')}>
								<span className="mlbs-wiz-launch-tag">LANGKAH BERIKUTNYA</span>
								<strong>Terjemahkan Konten Massal</strong>
								<span>Terjemahkan artikel, halaman &amp; produk ke seluruh bahasa target dalam 1 klik.</span>
							</button>
							<button type="button" className="mlbs-wiz-launch-card" onClick={() => onNavigate('gettext')}>
								<span className="mlbs-wiz-launch-tag">ANTARMUKA</span>
								<strong>Edit Sistem, Tema &amp; Plugin</strong>
								<span>Sesuaikan teks tombol, menu tema, dan sistem WordPress Core.</span>
							</button>
							<button type="button" className="mlbs-wiz-launch-card" onClick={() => onNavigate('dashboard')}>
								<span className="mlbs-wiz-launch-tag">RINGKASAN</span>
								<strong>Buka Dashboard Utama</strong>
								<span>Pantau statistik cache, kuota karakter, dan riwayat antrean.</span>
							</button>
						</div>
					</div>
				) : (
					<>
						<div className="mlbs-wiz-body">
							{/* STEP 1: PILIH PAKET & AKTIVASI */}
							{step === 1 && (
								<>
									<div className="mlbs-wiz-stage-head">
										<div className="mlbs-wiz-eyebrow">LANGKAH 01 DARI 05</div>
										<h2 className="mlbs-wiz-heading">
											{isProBuild ? 'Pilih Paket & Aktivasi MultiBasa' : 'Pilih Profil Penggunaan Situs'}
										</h2>
										<p className="mlbs-wiz-sub">
											{isProBuild
												? 'Tentukan mode paket yang ingin Anda gunakan. Anda dapat mulai dengan fitur inti gratis atau langsung mengaktifkan lisensi Pro.'
												: 'Pilih pola konfigurasi awal yang paling sesuai dengan kebutuhan website WordPress Anda.'}
										</p>
									</div>

									{isProBuild ? (
										<>
											<div className="mlbs-wiz-plan-grid">
												<button
													type="button"
													className={`mlbs-wiz-plan-card ${planChoice === 'free' ? 'is-selected' : ''}`}
													onClick={() => setPlanChoice('free')}
												>
													<div className="mlbs-wiz-plan-top">
														<div>
															<div className="mlbs-wiz-plan-name">Paket Free Edition</div>
															<div className="mlbs-wiz-plan-price mlbs-num">
																Rp 0 <span>/ selamanya · Maks. 1 bahasa target</span>
															</div>
														</div>
														<span className="mlbs-wiz-radio" aria-hidden="true" />
													</div>
													<p className="mlbs-wiz-plan-desc">
														Semua fitur terjemahan aktif penuh (1 bahasa utama + 1 bahasa switch), tanpa White-Label.
													</p>
													<ul className="mlbs-wiz-plan-list">
														<li><CheckSvg size={13} /> Post, Halaman, CPT, Menu, Kategori &amp; Widget</li>
														<li><CheckSvg size={13} /> WooCommerce HPOS, Elementor v3/v4 &amp; SEO + Slug UTF-8</li>
														<li><CheckSvg size={13} /> Sistem WP Core, Tema &amp; Plugin AI (.mo + .l10n.php)</li>
														<li><CheckSvg size={13} /> Maksimal 1 bahasa target (Default + 1 bahasa switcher)</li>
													</ul>
												</button>

												<button
													type="button"
													className={`mlbs-wiz-plan-card ${planChoice === 'pro' ? 'is-selected' : ''}`}
													onClick={() => setPlanChoice('pro')}
												>
													<div className="mlbs-wiz-plan-top">
														<div>
															<div className="mlbs-wiz-plan-name">
																Paket MultiBasa Pro{' '}
																<span className="mlbs-badge is-ok" style={{ marginLeft: '6px' }}>
																	Unlimited Bahasa
																</span>
															</div>
															<div className="mlbs-wiz-plan-price mlbs-num">
																Tahunan &amp; Lifetime (Agency) <span>· 1 / 5 / Unlimited situs</span>
															</div>
														</div>
														<span className="mlbs-wiz-radio" aria-hidden="true" />
													</div>
													<p className="mlbs-wiz-plan-desc">
														Untuk website multibahasa global (&gt;1 bahasa target), toko lintas negara, dan agensi klien.
													</p>
													<ul className="mlbs-wiz-plan-list">
														<li><CheckSvg size={13} /> Semua fitur Free Edition tanpa batasan</li>
														<li><CheckSvg size={13} /> Bahasa target tanpa batas (13+ bahasa termasuk RTL Arab)</li>
														<li><CheckSvg size={13} /> Agency White-Label + Unlimited Domain &amp; Lifetime</li>
														<li><CheckSvg size={13} /> Pembaruan 1-klik otomatis langsung dari WP Admin</li>
													</ul>
												</button>
											</div>

											{planChoice === 'pro' && (
												<div className="mlbs-wiz-license-panel">
													{licActive ? (
														<div className="mlbs-wiz-license-active">
															<div>
																<div className="mlbs-row-label" style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
																	<span>Lisensi Pro Aktif</span>
																	<span className="mlbs-badge is-ok">
																		{String(licState.plan || 'Pro').toUpperCase()}
																	</span>
																</div>
																<div className="mlbs-row-help mlbs-num">
																	Key: <code className="mlbs-mono">{licState.key_masked || 'MLBS-••••'}</code> · Kuota:{' '}
																	<strong>
																		{licState.activations_used || 1} /{' '}
																		{Number(licState.max_activations || 0) === 0 || Number(licState.max_activations || 0) >= 9999
																			? 'Unlimited'
																			: licState.max_activations}
																	</strong>{' '}
																	domain
																	{licState.expires_at ? ` · Berlaku hingga ${String(licState.expires_at).slice(0, 10)}` : ' · Seumur Hidup (Lifetime)'}
																</div>
															</div>
															<span className="mlbs-badge is-ok">Terverifikasi</span>
														</div>
													) : (
														<form onSubmit={handleActivateLicense} className="mlbs-wiz-license-form">
															<div style={{ marginBottom: '10px' }}>
																<div className="mlbs-row-label">Aktivasi License Key Pro</div>
																<div className="mlbs-row-help">
																	Tempel License Key dari email pembelian atau Customer Portal Anda. Anda juga dapat melewati langkah ini dan mengaktifkannya nanti.
																</div>
															</div>
															<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
																<input
																	type="text"
																	className="mlbs-input mlbs-mono"
																	style={{ maxWidth: '380px' }}
																	placeholder="MLBS-XXXX-XXXX-XXXX-XXXX"
																	value={licenseInput}
																	onChange={(e) => setLicenseInput(e.target.value)}
																	autoComplete="off"
																/>
																<button type="submit" className="mlbs-btn mlbs-btn-primary" disabled={activatingLic}>
																	{activatingLic ? 'Memverifikasi...' : 'Aktifkan Lisensi'}
																</button>
															</div>
														</form>
													)}
												</div>
											)}
										</>
									) : (
										<div className="mlbs-wiz-plan-grid">
											<button
												type="button"
												className={`mlbs-wiz-plan-card ${planChoice === 'standard' ? 'is-selected' : ''}`}
												onClick={() => setPlanChoice('standard')}
											>
												<div className="mlbs-wiz-plan-top">
													<div>
														<div className="mlbs-wiz-plan-name">Blog &amp; Profil Bisnis</div>
														<div className="mlbs-wiz-plan-price">Konfigurasi Ringkas</div>
													</div>
													<span className="mlbs-wiz-radio" aria-hidden="true" />
												</div>
												<p className="mlbs-wiz-plan-desc">
													Ideal untuk website profil perusahaan, blog, dan portofolio dengan URL subdirectory ramah SEO.
												</p>
												<ul className="mlbs-wiz-plan-list">
													<li><CheckSvg size={13} /> Terjemahan Post, Halaman, Menu, Kategori &amp; Widget</li>
													<li><CheckSvg size={13} /> BYOK Gemini, DeepL, OpenAI/OpenRouter &amp; LibreTranslate</li>
													<li><CheckSvg size={13} /> Editor string Sistem WordPress, Tema &amp; Plugin</li>
												</ul>
											</button>

											<button
												type="button"
												className={`mlbs-wiz-plan-card ${planChoice === 'portal' ? 'is-selected' : ''}`}
												onClick={() => setPlanChoice('portal')}
											>
												<div className="mlbs-wiz-plan-top">
													<div>
														<div className="mlbs-wiz-plan-name">Portal Multibahasa &amp; Dokumentasi</div>
														<div className="mlbs-wiz-plan-price">Navigasi Cepat</div>
													</div>
													<span className="mlbs-wiz-radio" aria-hidden="true" />
												</div>
												<p className="mlbs-wiz-plan-desc">
													Mengaktifkan floating language switcher yang selalu mudah dijangkau pengunjung di setiap halaman.
												</p>
												<ul className="mlbs-wiz-plan-list">
													<li><CheckSvg size={13} /> Floating Language Switcher otomatis aktif di pojok layar</li>
													<li><CheckSvg size={13} /> Dukungan penuh RTL (Arab) + hreflang otomatis</li>
													<li><CheckSvg size={13} /> Glosarium istilah &amp; penguncian edit manual</li>
												</ul>
											</button>
										</div>
									)}
								</>
							)}

							{/* STEP 2: BAHASA & STRUKTUR URL */}
							{step === 2 && (
								<>
									<div className="mlbs-wiz-stage-head">
										<div className="mlbs-wiz-eyebrow">LANGKAH 02 DARI 05</div>
										<h2 className="mlbs-wiz-heading">Tentukan Bahasa &amp; Struktur URL</h2>
										<p className="mlbs-wiz-sub">
											Pilih bahasa asal konten Anda, aktifkan bahasa tujuan yang diinginkan, dan tentukan format permalink SEO.
										</p>
									</div>

									<div className="mlbs-wiz-field-group">
										<div className="mlbs-wiz-split-2">
											<div>
												<label className="mlbs-row-label" htmlFor="mlbs-wiz-source" style={{ display: 'block', marginBottom: '6px' }}>
													Bahasa Utama (Asal Konten)
												</label>
												<select
													id="mlbs-wiz-source"
													className="mlbs-select"
													style={{ maxWidth: '100%' }}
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
													{catalogEntries.map(([loc, meta]) => (
														<option key={loc} value={loc}>
															{meta.native} ({loc})
														</option>
													))}
												</select>
											</div>
											<div>
												<div className="mlbs-row-label" style={{ marginBottom: '6px' }}>
													Pratinjau Format URL
												</div>
												<div className="mlbs-wiz-url-preview mlbs-mono">{previewUrl}</div>
											</div>
										</div>
									</div>

									<div className="mlbs-wiz-field-group">
										<div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '8px', gap: '8px', flexWrap: 'wrap' }}>
											<div className="mlbs-row-label">Bahasa Target Aktif</div>
											<span className="mlbs-badge mlbs-num">
												Terpilih: {form.target_locales.length}
												{targetLimit > 0 ? ` / ${targetLimit} (Mode Free)` : ' bahasa (Pro Unlimited)'}
											</span>
										</div>
										<div className="mlbs-lang-grid">
											{catalogEntries
												.filter(([loc]) => loc !== form.source_locale)
												.map(([loc, meta]) => {
													const checked = form.target_locales.includes(loc);
													const atLimit = !checked && targetLimit > 0 && form.target_locales.length >= targetLimit;
													return (
														<label
															key={loc}
															className={`mlbs-lang-item ${checked ? 'is-selected' : ''}`}
															style={atLimit ? { opacity: 0.55 } : undefined}
														>
															<input type="checkbox" checked={checked} onChange={() => toggleTargetLocale(loc)} />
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

									<div className="mlbs-wiz-field-group">
										<div className="mlbs-row-label" style={{ marginBottom: '8px' }}>
											Struktur URL Multilingual
										</div>
										<div className="mlbs-wiz-option-row">
											<button
												type="button"
												className={`mlbs-wiz-mini-card ${form.url_mode === 'subdirectory' ? 'is-selected' : ''}`}
												onClick={() => setForm({ ...form, url_mode: 'subdirectory' })}
											>
												<strong>Subdirectory <code className="mlbs-mono">/en/halaman/</code></strong>
												<span>Direkomendasikan untuk SEO Google &amp; kompatibel penuh dengan page cache.</span>
											</button>
											<button
												type="button"
												className={`mlbs-wiz-mini-card ${form.url_mode === 'query' ? 'is-selected' : ''}`}
												onClick={() => setForm({ ...form, url_mode: 'query' })}
											>
												<strong>Query Parameter <code className="mlbs-mono">?lang=en</code></strong>
												<span>Alternatif tanpa mengubah rewrite rule server.</span>
											</button>
										</div>

										<label className="mlbs-wiz-check-row" style={{ marginTop: '12px' }}>
											<input
												type="checkbox"
												checked={form.auto_translate_slugs}
												onChange={(e) => setForm({ ...form, auto_translate_slugs: e.target.checked })}
											/>
											<span>
												<strong>Terjemahkan URL Slug Otomatis (UTF-8 Asli)</strong>
												<span className="mlbs-row-help" style={{ display: 'block' }}>
													Permalink artikel &amp; halaman otomatis diterjemahkan (termasuk aksara Arab, Korea, Jepang, Mandarin tanpa kode <code className="mlbs-mono">%d9%...</code>).
												</span>
											</span>
										</label>
									</div>
								</>
							)}

							{/* STEP 3: PROVIDER AI (BYOK) */}
							{step === 3 && (
								<>
									<div className="mlbs-wiz-stage-head">
										<div className="mlbs-wiz-eyebrow">LANGKAH 03 DARI 05</div>
										<h2 className="mlbs-wiz-heading">Hubungkan Mesin AI (BYOK)</h2>
										<p className="mlbs-wiz-sub">
											Gunakan API key Anda sendiri tanpa biaya per kata. Key dienkripsi AES-256-GCM langsung di database WordPress Anda.
										</p>
									</div>

									<div className="mlbs-wiz-provider-grid">
										{PROVIDERS.map((p) => {
											const active = form.provider === p.id;
											const hasStored = Boolean(keys?.[p.id]?.has_key);
											return (
												<button
													key={p.id}
													type="button"
													className={`mlbs-wiz-mini-card ${active ? 'is-selected' : ''}`}
													onClick={() => {
														setForm({ ...form, provider: p.id });
														setAiTestResult(null);
													}}
												>
													<div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '6px' }}>
														<strong>{p.label}</strong>
														<span className={`mlbs-badge ${hasStored ? 'is-ok' : ''}`}>
															{hasStored ? 'Key Aktif' : p.tag}
														</span>
													</div>
													<span>{p.desc}</span>
												</button>
											);
										})}
									</div>

									<div className="mlbs-wiz-subpanel">
										<div className="mlbs-wiz-field-group">
											<div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '6px' }}>
												<label className="mlbs-row-label" htmlFor="mlbs-wiz-apikey">
													API Key — {activeProviderMeta.label}
												</label>
												{currentKeyInfo.has_key ? (
													<span className="mlbs-badge is-ok mlbs-mono">Tersimpan: {currentKeyInfo.masked}</span>
												) : (
													<span className="mlbs-badge">Belum diisi</span>
												)}
											</div>
											<div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
												<input
													id="mlbs-wiz-apikey"
													type="password"
													className="mlbs-input mlbs-mono"
													style={{ flex: '1 1 280px', maxWidth: '460px' }}
													placeholder={currentKeyInfo.has_key ? 'Biarkan kosong untuk memakai key tersimpan, atau tempel key baru...' : 'Tempel API key Anda di sini...'}
													value={apiKeyInput}
													onChange={(e) => setApiKeyInput(e.target.value)}
													autoComplete="off"
												/>
												<button type="button" className="mlbs-btn" disabled={testingAi} onClick={handleSaveAndTestAi}>
													{testingAi ? 'Menguji...' : 'Simpan & Uji Koneksi'}
												</button>
											</div>
											{aiTestResult && (
												<div style={{ marginTop: '8px' }}>
													<span className={`mlbs-badge ${aiTestResult.ok ? 'is-ok' : 'is-err'}`}>
														{aiTestResult.message}
													</span>
												</div>
											)}
										</div>

										<div className="mlbs-wiz-split-2" style={{ marginTop: '14px' }}>
											{form.provider === 'gemini' && (() => {
												const curGemini = form.provider_models?.gemini || 'gemini-4-hydrogen';
												const isPreset = GEMINI_MODELS.some((m) => m.id === curGemini);
												return (
													<div>
														<label className="mlbs-row-label" htmlFor="mlbs-wiz-model" style={{ display: 'block', marginBottom: '6px' }}>
															Model Google AI Studio
														</label>
														<select
															id="mlbs-wiz-model"
															className="mlbs-select"
															style={{ maxWidth: '100%' }}
															value={isPreset ? curGemini : '__custom__'}
															onChange={(e) => {
																const val = e.target.value;
																setForm({
																	...form,
																	provider_models: {
																		...form.provider_models,
																		gemini: val === '__custom__' ? (isPreset ? '' : curGemini) : val,
																	},
																});
															}}
														>
															{GEMINI_MODELS.map((m) => (
																<option key={m.id} value={m.id}>
																	{m.label} ({m.id})
																</option>
															))}
															<option value="__custom__">Model Kustom (ketik ID model)...</option>
														</select>
														{!isPreset && (
															<input
																type="text"
																className="mlbs-input mlbs-mono"
																style={{ maxWidth: '100%', marginTop: '6px' }}
																placeholder="gemini-4-hydrogen"
																value={form.provider_models?.gemini || ''}
																onChange={(e) =>
																	setForm({
																		...form,
																		provider_models: { ...form.provider_models, gemini: e.target.value },
																	})
																}
															/>
														)}
													</div>
												);
											})()}
											{form.provider === 'openai' && (
												<div>
													<label className="mlbs-row-label" htmlFor="mlbs-wiz-model" style={{ display: 'block', marginBottom: '6px' }}>
														Model AI
													</label>
													<input
														id="mlbs-wiz-model"
														type="text"
														className="mlbs-input mlbs-mono"
														style={{ maxWidth: '100%' }}
														value={form.provider_models?.openai || ''}
														onChange={(e) =>
															setForm({
																...form,
																provider_models: { ...form.provider_models, openai: e.target.value },
															})
														}
													/>
												</div>
											)}
											{form.provider === 'openai' && (
												<div>
													<label className="mlbs-row-label" htmlFor="mlbs-wiz-oaiurl" style={{ display: 'block', marginBottom: '6px' }}>
														Base URL Endpoint
													</label>
													<input
														id="mlbs-wiz-oaiurl"
														type="url"
														className="mlbs-input mlbs-mono"
														style={{ maxWidth: '100%' }}
														value={form.openai_base_url}
														onChange={(e) => setForm({ ...form, openai_base_url: e.target.value })}
													/>
												</div>
											)}
											{form.provider === 'libretranslate' && (
												<div>
													<label className="mlbs-row-label" htmlFor="mlbs-wiz-lturl" style={{ display: 'block', marginBottom: '6px' }}>
														URL Server LibreTranslate
													</label>
													<input
														id="mlbs-wiz-lturl"
														type="url"
														className="mlbs-input mlbs-mono"
														style={{ maxWidth: '100%' }}
														placeholder="https://translate.domainanda.com"
														value={form.libretranslate_url}
														onChange={(e) => setForm({ ...form, libretranslate_url: e.target.value })}
													/>
												</div>
											)}
											<div>
												<label className="mlbs-row-label" htmlFor="mlbs-wiz-voice" style={{ display: 'block', marginBottom: '6px' }}>
													Gaya Bahasa (Brand Voice)
												</label>
												<select
													id="mlbs-wiz-voice"
													className="mlbs-select"
													style={{ maxWidth: '100%' }}
													value={form.brand_voice}
													onChange={(e) => setForm({ ...form, brand_voice: e.target.value })}
												>
													{BRAND_VOICES.map((v) => (
														<option key={v.value} value={v.value}>
															{v.label}
														</option>
													))}
												</select>
											</div>
										</div>
									</div>
								</>
							)}

							{/* STEP 4: SWITCHER & SISTEM WORDPRESS CORE */}
							{step === 4 && (
								<>
									<div className="mlbs-wiz-stage-head">
										<div className="mlbs-wiz-eyebrow">LANGKAH 04 DARI 05</div>
										<h2 className="mlbs-wiz-heading">Tampilan Pemilih Bahasa &amp; Sistem</h2>
										<p className="mlbs-wiz-sub">
											Atur gaya pemilih bahasa di halaman pengunjung (ringan &lt; 5 KB, tanpa jQuery) sekaligus paket bahasa sistem WordPress Core.
										</p>
									</div>

									{/* Exact 1:1 Live Interactive Frontend Switcher Preview */}
									<SwitcherPreview
										locales={[form.source_locale, ...form.target_locales]}
										catalog={catalog}
										flagsUrl={flagsUrl}
										style={form.switcher_style}
										showFlags={form.switcher_show_flags}
										showNative={form.switcher_show_native}
										floating={form.switcher_floating}
										floatingPos={form.switcher_floating_pos}
										uiLang={uiLang}
									/>

									<div className="mlbs-wiz-split-2" style={{ marginTop: '16px' }}>
										<div>
											<label className="mlbs-row-label" htmlFor="mlbs-wiz-swstyle" style={{ display: 'block', marginBottom: '6px' }}>
												Gaya Tampilan Switcher
											</label>
											<select
												id="mlbs-wiz-swstyle"
												className="mlbs-select"
												style={{ maxWidth: '100%' }}
												value={form.switcher_style}
												onChange={(e) => setForm({ ...form, switcher_style: e.target.value })}
											>
												<option value="dropdown">Dropdown Ringkas (Direkomendasikan)</option>
												<option value="inline">Baris Teks (Inline)</option>
												<option value="flags">Bendera Minimalis</option>
											</select>
										</div>
										<div>
											<label className="mlbs-row-label" htmlFor="mlbs-wiz-swpos" style={{ display: 'block', marginBottom: '6px' }}>
												Posisi Floating Switcher
											</label>
											<select
												id="mlbs-wiz-swpos"
												className="mlbs-select"
												style={{ maxWidth: '100%' }}
												disabled={!form.switcher_floating}
												value={form.switcher_floating_pos}
												onChange={(e) => setForm({ ...form, switcher_floating_pos: e.target.value })}
											>
												<option value="bottom-end">Kanan Bawah (Otomatis Kiri di RTL)</option>
												<option value="bottom-start">Kiri Bawah (Otomatis Kanan di RTL)</option>
											</select>
										</div>
									</div>

									<div className="mlbs-wiz-checks-stack">
										<label className="mlbs-wiz-check-row">
											<input
												type="checkbox"
												checked={form.switcher_floating}
												onChange={(e) => setForm({ ...form, switcher_floating: e.target.checked })}
											/>
											<span>
												<strong>Tampilkan Floating Switcher Otomatis di Semua Halaman</strong>
												<span className="mlbs-row-help" style={{ display: 'block' }}>
													Anda juga bisa menaruh switcher di Menu WordPress, Blok Gutenberg, atau shortcode <code className="mlbs-mono">[mlbs_switcher]</code>.
												</span>
											</span>
										</label>

										<div style={{ display: 'flex', gap: '20px', flexWrap: 'wrap', padding: '4px 0' }}>
											<label style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', fontSize: '13px' }}>
												<input
													type="checkbox"
													checked={form.switcher_show_flags}
													onChange={(e) => setForm({ ...form, switcher_show_flags: e.target.checked })}
												/>
												Tampilkan Bendera SVG Lokal
											</label>
											<label style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', fontSize: '13px' }}>
												<input
													type="checkbox"
													checked={form.switcher_show_native}
													onChange={(e) => setForm({ ...form, switcher_show_native: e.target.checked })}
												/>
												Tampilkan Nama Bahasa Asli
											</label>
										</div>

										<label className="mlbs-wiz-check-row">
											<input
												type="checkbox"
												checked={form.auto_detect_banner}
												onChange={(e) => setForm({ ...form, auto_detect_banner: e.target.checked })}
											/>
											<span>
												<strong>Banner Saran Bahasa Browser (Ramah SEO)</strong>
												<span className="mlbs-row-help" style={{ display: 'block' }}>
													Menampilkan bar halus bila bahasa browser pengunjung cocok dengan bahasa target, tanpa redirect paksa.
												</span>
											</span>
										</label>

										<div className="mlbs-wiz-core-row">
											<label className="mlbs-wiz-check-row" style={{ margin: 0, flex: 1 }}>
												<input
													type="checkbox"
													checked={autoInstallCorePacks}
													onChange={(e) => setAutoInstallCorePacks(e.target.checked)}
												/>
												<span>
													<strong>Pasang Paket Bahasa Resmi WordPress Core Otomatis</strong>
													<span className="mlbs-row-help mlbs-num" style={{ display: 'block' }}>
														Menerjemahkan elemen sistem WordPress (komentar, pencarian, nama bulan/hari). Saat ini terpasang:{' '}
														<strong>{installedCore.length}</strong> bahasa.
													</span>
												</span>
											</label>
											<button
												type="button"
												className="mlbs-btn mlbs-btn-sm"
												disabled={installingCore}
												onClick={handleInstallCoreNow}
											>
												{installingCore ? 'Memasang...' : 'Pasang Sekarang'}
											</button>
										</div>
									</div>
								</>
							)}

							{/* STEP 5: RINGKASAN & SELESAI */}
							{step === 5 && (
								<>
									<div className="mlbs-wiz-stage-head">
										<div className="mlbs-wiz-eyebrow">LANGKAH 05 DARI 05</div>
										<h2 className="mlbs-wiz-heading">Tinjau Konfigurasi &amp; Selesaikan</h2>
										<p className="mlbs-wiz-sub">
											Pastikan ringkasan di bawah sudah sesuai. Seluruh pengaturan tetap dapat diubah kapan saja melalui menu MultiBasa.
										</p>
									</div>

									{renderSummaryLedger()}

									<div
										style={{
											marginTop: '14px',
											padding: '12px 14px',
											borderRadius: '10px',
											border: '1px solid var(--ui-border)',
											background: 'var(--ui-canvas)',
											color: 'var(--ui-ink)',
										}}
									>
										<label
											style={{
												display: 'flex',
												alignItems: 'flex-start',
												gap: '10px',
												cursor: 'pointer',
												fontSize: '13px',
												lineHeight: 1.5,
												color: 'var(--ui-ink)',
											}}
										>
											<input
												type="checkbox"
												checked={Boolean(form.telemetry_opt_in)}
												onChange={(e) => setForm({ ...form, telemetry_opt_in: e.target.checked })}
												style={{ marginTop: '3px' }}
											/>
											<span>
												<strong>
													{t(
														'Bagikan data diagnostik anonim (Opsional / Opt-In)',
														'Share anonymous diagnostic data (Optional / Opt-In)'
													)}
												</strong>
												<br />
												<span style={{ fontSize: '12px', color: 'var(--ui-ink-sec)' }}>
													{t(
														'Hanya mengirim domain, versi plugin/WP/PHP, provider AI, dan jumlah bahasa ke multibasa.com untuk membantu pengembangan. Tidak pernah mengirim API key, email, atau konten situs, dan dapat dimatikan kapan saja.',
														'Only sends domain, plugin/WP/PHP version, AI provider, and language count to multibasa.com. Never sends API keys, emails, or site content, and can be disabled anytime.'
													)}
												</span>
											</span>
										</label>
									</div>

									{renderOneClickConsole()}
								</>
							)}
						</div>

						{/* Footer Action Bar */}
						<footer className="mlbs-wiz-footer">
							<div>
								{step > 1 ? (
									<button
										type="button"
										className="mlbs-btn"
										disabled={oneClickRunning}
										onClick={() => setStep((s) => Math.max(1, s - 1))}
									>
										{t('Kembali', 'Back')}
									</button>
								) : (
									<button type="button" className="mlbs-btn" onClick={() => onNavigate('dashboard')}>
										{t('Lewati Setup', 'Skip Setup')}
									</button>
								)}
							</div>
							<div className="mlbs-wiz-footer-meta mlbs-num">
								{t(`Langkah ${step} dari ${wizardSteps.length}`, `Step ${step} of ${wizardSteps.length}`)}
							</div>
							<div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
								{step < 5 ? (
									<button type="button" className="mlbs-btn mlbs-btn-primary" onClick={handleNext}>
										{t('Lanjutkan', 'Continue')}
									</button>
								) : (
									<button
										type="button"
										className="mlbs-btn"
										disabled={finishing || oneClickRunning}
										onClick={handleFinish}
									>
										{finishing ? t('Menyimpan...', 'Saving...') : t('Simpan Saja & Selesai', 'Save & Finish')}
									</button>
								)}
							</div>
						</footer>
					</>
				)}
			</section>
		</div>
	);
}
