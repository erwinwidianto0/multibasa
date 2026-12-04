(function () {
	'use strict';

	var cfg = window.mlbsMetaboxConfig || null;
	if (!cfg) {
		return;
	}

	document.addEventListener('DOMContentLoaded', function () {
		var root = document.getElementById('mlbs-metabox-root');
		if (!root) {
			return;
		}
		var msg = document.getElementById('mlbs-mb-msg');

		root.addEventListener('click', function (e) {
			var btn = e.target.closest('.mlbs-mb-translate');
			if (!btn) {
				return;
			}
			btn.disabled = true;
			btn.textContent = cfg.labelProcessing || 'Memproses...';

			fetch(cfg.restUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': cfg.nonce || '',
				},
				body: JSON.stringify({
					post_id: Number(btn.dataset.post),
					target_locale: btn.dataset.locale,
					include_seo: true,
				}),
			})
				.then(function (r) {
					return r.json();
				})
				.then(function (d) {
					btn.disabled = false;
					btn.textContent = cfg.labelTranslate || 'Terjemahkan';
					if (d.ok && d.statuses) {
						var row = btn.closest('.mlbs-mb-row');
						var badge = row ? row.querySelector('.mlbs-mb-badge') : null;
						var locStatus = (d.statuses[btn.dataset.locale] && d.statuses[btn.dataset.locale].status) || 'translated';
						if (badge) {
							badge.textContent = locStatus === 'manual' ? 'Edit Manual' : (locStatus === 'outdated' ? 'Perlu Update' : 'Tersimpan (AI)');
							badge.style.background = locStatus === 'outdated' ? '#fffbeb' : '#f0fdf4';
							badge.style.color = locStatus === 'outdated' ? '#b45309' : '#15803d';
							badge.style.border = locStatus === 'outdated' ? '1px solid #fde68a' : '1px solid #bbf7d0';
						}
					}
					if (msg) {
						msg.style.display = 'block';
						msg.style.color = d.ok ? '#0f766e' : '#b91c1c';
						msg.textContent = d.ok
							? (cfg.labelDone || 'Terjemahan selesai disimpan.')
							: (d.message || cfg.labelFailed || 'Gagal menerjemahkan.');
					}
				})
				.catch(function () {
					btn.disabled = false;
					btn.textContent = cfg.labelTranslate || 'Terjemahkan';
				});
		});
	});
})();
