import { BookOpen, ExternalLink } from 'lucide-react';
import { pickText } from '../i18n/ui';
import { PROVIDER_GUIDES } from '../utils/aiProviders';
import ui from '../styles/ArcPage.module.css';

export default function ProviderGuideLinks({ provider = 'gemini', uiLang = 'id', variant = 'arc' }) {
	const guide = PROVIDER_GUIDES[provider];
	if (!guide) {
		return null;
	}

	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const note = uiLang === 'en' ? guide.enNote : guide.idNote;
	const isWizard = variant === 'wizard';

	return (
		<div className={isWizard ? 'mlbs-provider-guide' : ui.providerGuideBox}>
			<div className={isWizard ? 'mlbs-provider-guide-head' : ui.providerGuideHead}>
				<BookOpen size={14} strokeWidth={1.75} aria-hidden="true" />
				<span>{t('Panduan resmi & cara mendapatkan API key', 'Official guide & how to get an API key')}</span>
			</div>
			<p className={isWizard ? 'mlbs-provider-guide-note' : ui.providerGuideNote}>{note}</p>
			<div className={isWizard ? 'mlbs-provider-guide-links' : ui.providerGuideLinks}>
				{guide.links.map((item) => (
					<a
						key={item.url}
						href={item.url}
						target="_blank"
						rel="noopener noreferrer"
						className={
							isWizard
								? `mlbs-provider-guide-link${item.primary ? ' is-primary' : ''}`
								: `${ui.providerGuideLink}${item.primary ? ` ${ui.providerGuideLinkPrimary}` : ''}`
						}
					>
						<span>{uiLang === 'en' ? item.enLabel : item.idLabel}</span>
						<ExternalLink size={12} strokeWidth={2} aria-hidden="true" />
					</a>
				))}
			</div>
		</div>
	);
}
