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
				}),
			})
				.then(function (r) {
					return r.json();
				})
				.then(function (d) {
					btn.disabled = false;
					btn.textContent = cfg.labelTranslate || 'Terjemahkan';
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
