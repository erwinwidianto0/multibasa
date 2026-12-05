(function () {
	'use strict';

	var cfg = window.mlbsPostListConfig || null;
	var addons = window.mlbsPostListAddons = window.mlbsPostListAddons || {
		options: [],
		footerLinks: [],
		extraEditorFields: [],
	};

	addons.options.push({
		key: 'include_seo',
		defaultValue: true,
		labelId: 'Sertakan Slug URL (UTF-8) & SEO Meta',
		labelEn: 'Include URL Slug (UTF-8) & SEO Meta',
	});

	if (cfg && cfg.bulkPageUrl) {
		addons.footerLinks.unshift({
			href: cfg.bulkPageUrl,
			labelId: 'Buka Terjemahan Massal',
			labelEn: 'Open Bulk Translate',
		});
	}

	addons.extraEditorFields.push({
		key: 'slug',
		label: 'URL Slug',
		afterKey: 'post_title',
	});
})();
