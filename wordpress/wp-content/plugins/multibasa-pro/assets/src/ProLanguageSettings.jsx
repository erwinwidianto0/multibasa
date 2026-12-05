import { useId } from '@wordpress/element';
import { pickText } from '../../../multibasa/assets/src/admin/i18n/ui';
import { Switch } from '../../../multibasa/assets/src/admin/components/arc/switch/switch';
import ui from '../../../multibasa/assets/src/admin/styles/ArcPage.module.css';

export default function ProLanguageSettings({ form, patchForm, uiLang = 'id' }) {
	const id = useId();
	const t = (idText, enText) => pickText(uiLang, idText, enText);

	return (
		<div className={ui.settingRowCompact}>
			<div className={ui.settingCopy}>
				<span id={`${id}-slugs`} className={ui.settingTitle}>
					{t('Terjemahan slug URL otomatis (Pro)', 'Automatic URL slug translation (Pro)')}
				</span>
				<p id={`${id}-slugs-hint`} className={ui.settingHint}>
					{t(
						'Menerjemahkan slug artikel, halaman, dan produk ke format UTF-8 asli yang bersih (termasuk Arab, Korea, Jepang, Mandarin tanpa kode %d9%).',
						'Translates post, page, and product URL slugs into clean native UTF-8 scripts (including Arabic, Korean, Japanese, and Chinese without percent-encoding).'
					)}
				</p>
			</div>
			<Switch
				aria-labelledby={`${id}-slugs`}
				aria-describedby={`${id}-slugs-hint`}
				checked={Boolean(form.auto_translate_slugs)}
				onCheckedChange={(checked) => patchForm((prev) => ({ ...prev, auto_translate_slugs: checked }))}
			/>
		</div>
	);
}
