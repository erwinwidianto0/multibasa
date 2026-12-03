import { useMemo } from '@wordpress/element';

const PREVIEW_CANDIDATES = [
	'en_US',
	'id_ID',
	'ja',
	'ar',
	'ko_KR',
	'zh_CN',
	'es_ES',
	'fr_FR',
	'de_DE',
];

function LockIcon({ size = 12, color = '#b45309' }) {
	return (
		<svg
			width={size}
			height={size}
			viewBox="0 0 24 24"
			fill="none"
			stroke={color}
			strokeWidth="2.2"
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
			style={{ flexShrink: 0 }}
		>
			<rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
			<path d="M7 11V7a5 5 0 0 1 10 0v4" />
		</svg>
	);
}

/**
 * Informational Yoast-style locked preview card shown below the Bilingual target selector
 * when MultiBasa Pro companion add-on is not installed. Purely informational — no errors
 * or hidden/locked code inside the Free plugin (WP.org Guideline #5 & #11 compliant).
 */
export default function MultiLanguageProPreview({
	catalog = {},
	sourceLocale = '',
	selectedTarget = '',
	flagsUrl = '',
	uiLang = 'id',
	onNavigate = null,
}) {
	const t = (idText, enText) => (uiLang === 'en' ? enText : idText);

	const previewChips = useMemo(() => {
		const out = [];
		for (const loc of PREVIEW_CANDIDATES) {
			if (loc === sourceLocale || loc === selectedTarget) {
				continue;
			}
			const meta = catalog?.[loc];
			if (!meta) {
				continue;
			}
			out.push({ loc, meta });
			if (out.length >= 6) {
				break;
			}
		}
		return out;
	}, [catalog, sourceLocale, selectedTarget]);

	return (
		<div
			style={{
				marginTop: '12px',
				padding: '14px 16px',
				borderRadius: '10px',
				border: '1px dashed #cbd5e1',
				background: '#f8fafc',
			}}
		>
			<div
				style={{
					display: 'flex',
					alignItems: 'center',
					justifyContent: 'space-between',
					gap: '10px',
					flexWrap: 'wrap',
					marginBottom: '6px',
				}}
			>
				<div style={{ display: 'inline-flex', alignItems: 'center', gap: '8px' }}>
					<span
						style={{
							display: 'inline-flex',
							alignItems: 'center',
							justifyContent: 'center',
							width: '24px',
							height: '24px',
							borderRadius: '6px',
							background: '#fef3c7',
							border: '1px solid #fde68a',
						}}
					>
						<LockIcon size={13} color="#b45309" />
					</span>
					<strong style={{ fontSize: '13px', color: '#0f172a' }}>
						{t('Tambah 3+ Bahasa Sekaligus', 'Add 3+ Languages Simultaneously')}
					</strong>
					<span
						style={{
							display: 'inline-flex',
							alignItems: 'center',
							padding: '2px 8px',
							borderRadius: '999px',
							fontSize: '11px',
							fontWeight: 700,
							background: '#fef3c7',
							color: '#92400e',
							letterSpacing: '0.02em',
						}}
					>
						PRO
					</span>
				</div>
			</div>

			<p
				style={{
					margin: '0 0 10px',
					fontSize: '12.5px',
					lineHeight: 1.5,
					color: '#475569',
				}}
			>
				{t(
					'Versi Gratis mendukung website bilingual (1 bahasa default + 1 bahasa target). Aktifkan banyak bahasa target tanpa batas (30+ bahasa termasuk RTL) dengan add-on MultiBasa Pro.',
					'Free supports bilingual sites (1 default + 1 target language). Unlock unlimited target languages (30+ languages including RTL) with the MultiBasa Pro add-on.'
				)}
			</p>

			{previewChips.length > 0 && (
				<div
					style={{
						display: 'flex',
						flexWrap: 'wrap',
						gap: '6px',
						marginBottom: '12px',
					}}
					aria-label={t('Pratinjau bahasa tambahan di MultiBasa Pro', 'Additional languages available in MultiBasa Pro')}
				>
					{previewChips.map(({ loc, meta }) => (
						<span
							key={loc}
							aria-disabled="true"
							style={{
								display: 'inline-flex',
								alignItems: 'center',
								gap: '6px',
								padding: '4px 10px',
								borderRadius: '999px',
								border: '1px solid #e2e8f0',
								background: '#ffffff',
								color: '#64748b',
								fontSize: '12px',
								opacity: 0.78,
								userSelect: 'none',
							}}
						>
							{flagsUrl && meta.flag ? (
								<img
									src={`${flagsUrl}${meta.flag}.svg`}
									alt=""
									width="15"
									height="11"
									style={{ borderRadius: '2px', objectFit: 'cover', filter: 'grayscale(30%)' }}
								/>
							) : null}
							<span>{meta.native}</span>
							<LockIcon size={11} color="#94a3b8" />
						</span>
					))}
					<span
						style={{
							display: 'inline-flex',
							alignItems: 'center',
							padding: '4px 9px',
							borderRadius: '999px',
							fontSize: '11.5px',
							color: '#64748b',
							background: '#f1f5f9',
						}}
					>
						{t('+25 bahasa lainnya', '+25 more languages')}
					</span>
				</div>
			)}

			<div style={{ display: 'flex', alignItems: 'center', gap: '12px', flexWrap: 'wrap' }}>
				<a
					href="https://multibasa.com/en/pricing"
					target="_blank"
					rel="noopener noreferrer"
					style={{
						display: 'inline-flex',
						alignItems: 'center',
						gap: '6px',
						padding: '6px 13px',
						borderRadius: '6px',
						background: 'linear-gradient(135deg, #0d9488 0%, #059669 100%)',
						color: '#ffffff',
						fontSize: '12.5px',
						fontWeight: 600,
						textDecoration: 'none',
					}}
				>
					{t('Upgrade ke MultiBasa Pro', 'Upgrade to MultiBasa Pro')}
					<span aria-hidden="true">&#8599;</span>
				</a>

				{onNavigate && (
					<button
						type="button"
						onClick={() => onNavigate('upgrade')}
						style={{
							background: 'none',
							border: 'none',
							padding: 0,
							color: '#0f766e',
							fontSize: '12.5px',
							fontWeight: 600,
							cursor: 'pointer',
							textDecoration: 'underline',
						}}
					>
						{t('Lihat perbandingan Free vs Pro', 'Compare Free vs Pro')}
					</button>
				)}
			</div>
		</div>
	);
}
