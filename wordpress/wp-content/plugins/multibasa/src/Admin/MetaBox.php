<?php
/**
 * Per-Post & WooCommerce Product Translation Status MetaBox.
 *
 * Displays per-language translation badges (Untranslated / AI / Manual / Outdated),
 * 1-click "Terjemahkan" button via REST API, and deep-link to Side-by-Side Editor.
 *
 * @package MultiBasa\Admin
 */

declare(strict_types=1);

namespace MultiBasa\Admin;

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Settings;
use MultiBasa\Integrations\ContentTranslator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MetaBox {

	private Plugin $plugin;

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	public function register_hooks(): void {
		add_action( 'add_meta_boxes', array( $this, 'add_box' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_sidebar' ) );
	}

	/**
	 * Enqueue Gutenberg PluginDocumentSettingPanel sidebar bundle cleanly in the Block Editor.
	 *
	 * @return void
	 */
	public function enqueue_editor_sidebar(): void {
		$js_path = MLBS_DIR . 'assets/build/editor/index.js';
		if ( ! file_exists( $js_path ) ) {
			return;
		}

		$asset_path = MLBS_DIR . 'assets/build/editor/index.asset.php';
		$asset      = file_exists( $asset_path )
			? require $asset_path
			: array(
				'dependencies' => array( 'wp-plugins', 'wp-editor', 'wp-data', 'wp-element', 'wp-api-fetch' ),
				'version'      => MLBS_VERSION,
			);
		$deps       = is_array( $asset['dependencies'] ?? null ) ? $asset['dependencies'] : array();
		$ver        = (string) ( $asset['version'] ?? MLBS_VERSION );

		wp_enqueue_script( 'mlbs-editor-sidebar', MLBS_URL . 'assets/build/editor/index.js', $deps, $ver, true );
		wp_localize_script(
			'mlbs-editor-sidebar',
			'mlbsEditorConfig',
			array(
				'targetLocales' => (array) $this->plugin->settings()->get( 'target_locales', array() ),
				'catalog'       => Settings::locale_catalog(),
			)
		);
	}

	public function add_box(): void {
		foreach ( ContentTranslator::get_public_post_types() as $post_type ) {
			add_meta_box(
				'mlbs_post_translations',
				__( 'MultiBasa — Status Terjemahan', 'multibasa' ),
				array( $this, 'render_box' ),
				$post_type,
				'side',
				'default'
			);
		}
	}

	public function render_box( \WP_Post $post ): void {
		$targets = (array) $this->plugin->settings()->get( 'target_locales', array() );
		if ( empty( $targets ) ) {
			printf(
				'<p style="margin:0;color:#475569;font-size:13px;">%s <a href="%s">%s</a></p>',
				esc_html__( 'Belum ada bahasa target aktif.', 'multibasa' ),
				esc_url( admin_url( 'admin.php?page=multibasa' ) ),
				esc_html__( 'Atur Bahasa', 'multibasa' )
			);
			return;
		}

		$catalog  = Settings::locale_catalog();
		$statuses = $this->plugin->content()->get_post_status_map( (int) $post->ID );
		$rest_url = esc_url_raw( rest_url( RestController::NAMESPACE . '/translate/post' ) );
		$nonce    = wp_create_nonce( 'wp_rest' );

		echo '<div id="mlbs-metabox-root" style="display:flex;flex-direction:column;gap:8px;font-size:13px;">';
		foreach ( $targets as $loc ) {
			$locale = (string) $loc;
			$label  = (string) ( $catalog[ $locale ]['native'] ?? $locale );
			$st     = (string) ( $statuses[ $locale ]['status'] ?? 'untranslated' );

			$badge_text = match ( $st ) {
				'translated' => __( 'Tersimpan (AI)', 'multibasa' ),
				'manual'     => __( 'Edit Manual', 'multibasa' ),
				'outdated'   => __( 'Perlu Update', 'multibasa' ),
				default      => __( 'Belum', 'multibasa' ),
			};
			$badge_bg   = match ( $st ) {
				'translated', 'manual' => '#f0fdf4;color:#15803d;border:1px solid #bbf7d0',
				'outdated'             => '#fffbeb;color:#b45309;border:1px solid #fde68a',
				default                => '#f1f5f9;color:#475569;border:1px solid #e2e8f0',
			};

			printf(
				'<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 9px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;">
					<div>
						<div style="font-weight:600;color:#0f172a;">%s</div>
						<span style="display:inline-block;margin-top:3px;font-size:11px;padding:1px 6px;border-radius:999px;background:%s;">%s</span>
					</div>
					<button type="button" class="button button-small mlbs-mb-translate" data-post="%d" data-locale="%s">%s</button>
				</div>',
				esc_html( $label ),
				esc_attr( $badge_bg ),
				esc_html( $badge_text ),
				(int) $post->ID,
				esc_attr( $locale ),
				esc_html__( 'Terjemahkan', 'multibasa' )
			);
		}
		echo '<div id="mlbs-mb-msg" style="font-size:12px;color:#0f766e;display:none;"></div>';
		echo '</div>';

		// Inline scoped zero-jQuery listener for 1-click post translation inside post editor.
		printf(
			'<script>(function(){var root=document.getElementById("mlbs-metabox-root");if(!root)return;var msg=document.getElementById("mlbs-mb-msg");root.addEventListener("click",function(e){var btn=e.target.closest(".mlbs-mb-translate");if(!btn)return;btn.disabled=true;btn.textContent="%s";fetch(%s,{method:"POST",headers:{"Content-Type":"application/json","X-WP-Nonce":%s},body:JSON.stringify({post_id:Number(btn.dataset.post),target_locale:btn.dataset.locale})}).then(function(r){return r.json()}).then(function(d){btn.disabled=false;btn.textContent="%s";msg.style.display="block";msg.style.color=d.ok?"#0f766e":"#b91c1c";msg.textContent=d.ok?"%s":(d.message||"Gagal menerjemahkan.");}).catch(function(){btn.disabled=false;btn.textContent="%s";});});})();</script>',
			esc_js( __( 'Memproses...', 'multibasa' ) ),
			wp_json_encode( $rest_url ),
			wp_json_encode( $nonce ),
			esc_js( __( 'Terjemahkan', 'multibasa' ) ),
			esc_js( __( 'Terjemahan selesai disimpan.', 'multibasa' ) ),
			esc_js( __( 'Terjemahkan', 'multibasa' ) )
		);
	}
}
