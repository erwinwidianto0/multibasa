import { api as proApi } from './api/proClient';
import ActiveProgressCard from './components/ActiveProgressCard';
import LicenseTab from './LicenseTab';
import ProLanguageSettings from './ProLanguageSettings';
import ProSettingsPanel from './ProSettingsPanel';
import AnalyticsTab from './tabs/AnalyticsTab';
import BulkTranslateTab from './tabs/BulkTranslateTab';
import { runFullSiteTranslation } from './utils/fullSiteTranslator';

window.mlbsProComponents = {
	...(window.mlbsProComponents || {}),
	LicenseTab,
	AnalyticsTab,
	BulkTranslateTab,
	ActiveProgressCard,
	ProSettingsPanel,
	ProLanguageSettings,
	runFullSiteTranslation,
	proApi,
};
