import { useMemo, useState } from '@wordpress/element';
import { Search, X } from 'lucide-react';
import { pickText } from '../i18n/ui';
import {
	filterCatalogEntries,
	getRegionFilterTabs,
	resolveLocaleCode,
} from '../utils/localeCatalog';
import ui from '../styles/ArcPage.module.css';

export default function LanguagePicker({
	catalog = {},
	sourceLocale = 'id_ID',
	targetLocales = [],
	limit = 0,
	flagsUrl = '',
	uiLang = 'id',
	variant = 'arc',
	onToggleTarget,
}) {
	const t = (idText, enText) => pickText(uiLang, idText, enText);
	const [query, setQuery] = useState('');
	const [region, setRegion] = useState('all');

	const availableEntries = useMemo(
		() => Object.entries(catalog || {}).filter(([loc]) => loc !== sourceLocale),
		[catalog, sourceLocale]
	);

	const regionTabs = useMemo(
		() => getRegionFilterTabs(uiLang, availableEntries, targetLocales),
		[uiLang, availableEntries, targetLocales]
	);

	const filteredEntries = useMemo(
		() =>
			filterCatalogEntries(availableEntries, {
				query,
				region,
				selectedLocales: targetLocales,
				excludeLocale: sourceLocale,
			}),
		[availableEntries, query, region, targetLocales, sourceLocale]
	);

	const isWizard = variant === 'wizard';

	return (
		<div className={ui.langPickerWrap}>
			{targetLocales.length > 0 && (
				<div className={ui.selectedChipsBar} aria-label={t('Bahasa target terpilih', 'Selected target languages')}>
					{targetLocales.map((loc) => {
						const meta = catalog?.[loc] || { native: loc, flag: 'un' };
						const code = resolveLocaleCode(loc, catalog);
						return (
							<button
								key={loc}
								type="button"
								className={ui.selectedChip}
								onClick={() => onToggleTarget(loc)}
								title={t('Klik untuk menghapus bahasa ini', 'Click to remove this language')}
							>
								{flagsUrl && meta.flag && (
									<img
										className={isWizard ? 'mlbs-flag-sm' : ui.flag}
										src={`${flagsUrl}${meta.flag}.svg`}
										alt=""
										aria-hidden="true"
									/>
								)}
								<span>{meta.native}</span>
								<span className={ui.selectedChipCode}>/{code}/</span>
								<X size={13} strokeWidth={2} aria-hidden="true" />
							</button>
						);
					})}
				</div>
			)}

			<div className={ui.langFilterToolbar}>
				<div className={ui.langSearchWrap}>
					<Search size={14} strokeWidth={1.75} className={ui.langSearchIcon} aria-hidden="true" />
					<input
						type="search"
						className={ui.langSearchInput}
						value={query}
						onChange={(e) => setQuery(e.target.value)}
						placeholder={t(
							'Cari bahasa (mis. Jepang, Arabic, pt-br, RTL)...',
							'Search languages (e.g. Japanese, Arabic, pt-br, RTL)...'
						)}
						aria-label={t('Cari bahasa target', 'Search target languages')}
					/>
					{query && (
						<button
							type="button"
							className={ui.langSearchClear}
							onClick={() => setQuery('')}
							aria-label={t('Hapus pencarian', 'Clear search')}
						>
							<X size={13} strokeWidth={2} aria-hidden="true" />
						</button>
					)}
				</div>

				<div className={ui.regionTabs} role="tablist" aria-label={t('Filter wilayah bahasa', 'Filter languages by region')}>
					{regionTabs.map((tab) => {
						const active = region === tab.id;
						return (
							<button
								key={tab.id}
								type="button"
								role="tab"
								aria-selected={active ? 'true' : 'false'}
								className={`${ui.regionTab}${active ? ` ${ui.regionTabActive}` : ''}`}
								onClick={() => setRegion(tab.id)}
							>
								{tab.label}
							</button>
						);
					})}
				</div>
			</div>

			<div className={ui.langGridScroll}>
				{filteredEntries.length === 0 ? (
					<div className={ui.langEmpty}>
						{t('Tidak ada bahasa yang cocok dengan filter Anda.', 'No languages match your current filter.')}
					</div>
				) : (
					<div className={isWizard ? 'mlbs-lang-grid' : ui.langGrid}>
						{filteredEntries.map(([loc, meta]) => {
							const checked = targetLocales.includes(loc);
							const atLimit = !checked && limit > 0 && targetLocales.length >= limit;
							const code = resolveLocaleCode(loc, catalog);
							const secondaryName = uiLang === 'en' ? meta.name : meta.name_id || meta.name;

							if (isWizard) {
								return (
									<label
										key={loc}
										className={`mlbs-lang-item ${checked ? 'is-selected' : ''}`}
										style={atLimit ? { opacity: 0.55 } : undefined}
									>
										<input type="checkbox" checked={checked} onChange={() => onToggleTarget(loc)} />
										{flagsUrl && (
											<img
												className="mlbs-flag-sm"
												src={`${flagsUrl}${meta.flag}.svg`}
												alt=""
												aria-hidden="true"
											/>
										)}
										<span>
											<strong>{meta.native}</strong>
											<span style={{ display: 'block', fontSize: '11px', color: 'var(--ui-ink-muted)' }}>
												{secondaryName} · /{code}/{meta.dir === 'rtl' ? ' · RTL' : ''}
											</span>
										</span>
									</label>
								);
							}

							return (
								<label
									key={loc}
									className={[
										ui.langTile,
										checked ? ui.langTileSelected : '',
										atLimit ? ui.langTileDisabled : '',
									]
										.filter(Boolean)
										.join(' ')}
								>
									<input
										type="checkbox"
										checked={checked}
										onChange={() => onToggleTarget(loc)}
									/>
									{flagsUrl && (
										<img
											className={ui.flag}
											src={`${flagsUrl}${meta.flag}.svg`}
											alt=""
											aria-hidden="true"
										/>
									)}
									<span className={ui.langTileCopy}>
										<span className={ui.langTileName}>{meta.native}</span>
										<span className={ui.langTileCode}>
											{secondaryName} · /{code}/{meta.dir === 'rtl' ? ' · RTL' : ''}
										</span>
									</span>
								</label>
							);
						})}
					</div>
				)}
			</div>
		</div>
	);
}
