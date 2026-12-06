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
use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;
use MultiBasa\Frontend\Router;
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
		add_action( 'save_post', array( $this, 'save_exclusion_meta' ), 10, 1 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_sidebar' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_post_list_assets' ) );
		add_action( 'admin_init', array( $this, 'register_post_list_hooks' ), 20 );
	}

	/**
	 * Persist the Classic Editor MetaBox exclusion checkbox (`_mlbs_exclude_translation`).
	 *
	 * @param int $post_id Saved post ID.
	 * @return void
	 */
	public function save_exclusion_meta( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST['mlbs_exclusion_nonce'] ) || ! is_string( $_POST['mlbs_exclusion_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['mlbs_exclusion_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'mlbs_save_post_exclusion' ) ) {
			return;
		}
		$excluded = ! empty( $_POST['mlbs_exclude_translation'] );
		if ( $excluded ) {
			update_post_meta( $post_id, Router::EXCLUDE_POST_META_KEY, '1' );
		} else {
			delete_post_meta( $post_id, Router::EXCLUDE_POST_META_KEY );
		}
	}

	/**
	 * Register per-post "Translate" row actions, MultiBasa status column, and Bulk Action
	 * across Posts, Pages, WooCommerce Products, and all public Custom Post Types on edit.php.
	 *
	 * @return void
	 */
	public function register_post_list_hooks(): void {
		add_filter( 'post_row_actions', array( $this, 'add_row_translate_action' ), 20, 2 );
		add_filter( 'page_row_actions', array( $this, 'add_row_translate_action' ), 20, 2 );

		foreach ( ContentTranslator::get_public_post_types() as $pt ) {
			add_filter( "manage_{$pt}_posts_columns", array( $this, 'add_translations_column' ), 20 );
			add_action( "manage_{$pt}_posts_custom_column", array( $this, 'render_translations_column' ), 20, 2 );
			add_filter( "bulk_actions-edit-{$pt}", array( $this, 'register_bulk_translate_action' ), 20 );
		}
	}

	/**
	 * Return all active target locales.
	 *
	 * @return array<int, string>
	 */
	private function get_active_target_locales(): array {
		return array_values( (array) $this->plugin->settings()->get( 'target_locales', array() ) );
	}

	/**
	 * Enqueue lightweight vanilla JS & CSS strictly on wp-admin/edit.php and classic post editor screens.
	 *
	 * @param string $hook_suffix Current WP Admin screen hook.
	 * @return void
	 */
	public function enqueue_post_list_assets( string $hook_suffix ): void {
		if ( ! Roles::can_translate() ) {
			return;
		}
		if ( in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
			if ( file_exists( MLBS_DIR . 'assets/admin/metabox.js' ) ) {
				wp_enqueue_script( 'mlbs-metabox', MLBS_URL . 'assets/admin/metabox.js', array(), MLBS_VERSION, true );
				$metabox_cfg = array(
					'restUrl'         => esc_url_raw( rest_url( RestController::NAMESPACE . '/translate/post' ) ),
					'nonce'           => wp_create_nonce( 'wp_rest' ),
					'labelProcessing' => __( 'Memproses...', 'multibasa' ),
					'labelTranslate'  => __( 'Terjemahkan', 'multibasa' ),
					'labelDone'       => __( 'Terjemahan selesai disimpan.', 'multibasa' ),
					'labelFailed'     => __( 'Gagal menerjemahkan.', 'multibasa' ),
				);
				wp_add_inline_script(
					'mlbs-metabox',
					'window.mlbsMetaboxConfig = ' . wp_json_encode( $metabox_cfg, JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
					'before'
				);
			}
			return;
		}

		if ( 'edit.php' !== $hook_suffix ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$pt     = is_object( $screen ) && ! empty( $screen->post_type ) ? (string) $screen->post_type : 'post';
		if ( ! in_array( $pt, ContentTranslator::get_public_post_types(), true ) ) {
			return;
		}

		if ( file_exists( MLBS_DIR . 'assets/admin/post-list-translate.css' ) ) {
			wp_enqueue_style( 'mlbs-post-list-translate', MLBS_URL . 'assets/admin/post-list-translate.css', array(), MLBS_VERSION );
		}
		if ( file_exists( MLBS_DIR . 'assets/admin/post-list-translate.js' ) ) {
			$post_list_config = (array) apply_filters(
				'multibasa_post_list_config',
				array(
					'restUrl'          => esc_url_raw( rest_url( RestController::NAMESPACE ) ),
					'nonce'            => wp_create_nonce( 'wp_rest' ),
					'flagsUrl'         => esc_url_raw( MLBS_URL . 'assets/flags/' ),
					'contentPageUrl'   => esc_url_raw( admin_url( 'admin.php?page=multibasa-content' ) ),
					'languagesPageUrl' => esc_url_raw( admin_url( 'admin.php?page=multibasa-languages' ) ),
					'targetLocales'    => $this->get_active_target_locales(),
					'catalog'          => Settings::locale_catalog(),
					'uiLang'           => $this->plugin->settings()->resolve_admin_language(),
					'currentPostType'  => $pt,
				),
				$pt
			);
			wp_enqueue_script( 'mlbs-post-list-translate', MLBS_URL . 'assets/admin/post-list-translate.js', array(), MLBS_VERSION, true );
			wp_add_inline_script(
				'mlbs-post-list-translate',
				'window.mlbsPostListConfig = ' . wp_json_encode( $post_list_config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
				'before'
			);
			do_action( 'multibasa_enqueue_post_list_assets', $hook_suffix, $pt );
		}
	}

	/**
	 * Add "Translate" quick action link to every Post, Page, WooCommerce Product, and public CPT row.
	 *
	 * @param mixed $actions Existing row actions array.
	 * @param mixed $post    Current WP_Post object.
	 * @return mixed
	 */
	public function add_row_translate_action( mixed $actions, mixed $post ): mixed {
		if ( ! Roles::can_translate() || ! is_array( $actions ) || ! ( $post instanceof \WP_Post ) ) {
			return $actions;
		}
		if ( 'trash' === $post->post_status || ! current_user_can( 'edit_post', (int) $post->ID ) ) {
			return $actions;
		}
		if ( ! in_array( (string) $post->post_type, ContentTranslator::get_public_post_types(), true ) ) {
			return $actions;
		}

		$ui_lang = $this->plugin->settings()->resolve_admin_language();
		$label   = 'en' === $ui_lang ? 'Translate' : 'Translate';

		$actions['mlbs_translate'] = sprintf(
			'<a href="#mlbs-translate-%1$d" class="mlbs-row-translate-link" data-post-id="%1$d" data-post-title="%2$s" data-post-type="%3$s">%4$s</a>',
			(int) $post->ID,
			esc_attr( (string) $post->post_title ),
			esc_attr( (string) $post->post_type ),
			esc_html( $label )
		);

		return $actions;
	}

	/**
	 * Add compact "MultiBasa" language status column to edit.php tables.
	 *
	 * @param mixed $columns Existing columns map.
	 * @return mixed
	 */
	public function add_translations_column( mixed $columns ): mixed {
		if ( ! is_array( $columns ) ) {
			return $columns;
		}
		$targets = $this->get_active_target_locales();
		if ( empty( $targets ) ) {
			return $columns;
		}

		$out      = array();
		$inserted = false;
		foreach ( $columns as $key => $val ) {
			$out[ $key ] = $val;
			if ( 'title' === $key || 'name' === $key ) {
				$out['mlbs_translations'] = 'MultiBasa';
				$inserted                 = true;
			}
		}
		if ( ! $inserted ) {
			$out['mlbs_translations'] = 'MultiBasa';
		}

		return $out;
	}

	/**
	 * Render clickable per-language status pills inside the MultiBasa column on edit.php.
	 *
	 * @param string $column  Column slug.
	 * @param int    $post_id Current post ID.
	 * @return void
	 */
	public function render_translations_column( string $column, int $post_id ): void {
		if ( 'mlbs_translations' !== $column ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return;
		}

		$targets  = $this->get_active_target_locales();
		$catalog  = Settings::locale_catalog();
		$statuses = $this->plugin->content()->get_post_status_map( $post_id );

		printf(
			'<div class="mlbs-col-langs" data-post-id="%d" data-post-title="%s" data-post-type="%s">',
			absint( $post_id ),
			esc_attr( (string) $post->post_title ),
			esc_attr( (string) $post->post_type )
		);

		foreach ( $targets as $loc ) {
			$locale = (string) $loc;
			$code   = strtoupper( (string) ( $catalog[ $locale ]['code'] ?? explode( '_', str_replace( '-', '_', $locale ) )[0] ) );
			$native = (string) ( $catalog[ $locale ]['native'] ?? $locale );
			$st     = (string) ( $statuses[ $locale ]['status'] ?? 'untranslated' );
			$cls    = in_array( $st, array( 'translated', 'manual' ), true )
				? 'is-ok'
				: ( 'outdated' === $st ? 'is-warn' : '' );
			$st_txt = match ( $st ) {
				'manual'     => 'Edit Manual',
				'translated' => 'Tersimpan (AI)',
				'outdated'   => 'Perlu Update',
				default      => 'Belum',
			};

			printf(
				'<button type="button" class="mlbs-col-pill %s" data-locale="%s" title="%s"><span class="mlbs-col-dot" aria-hidden="true"></span>%s</button>',
				esc_attr( $cls ),
				esc_attr( $locale ),
				esc_attr( $native . ' — ' . $st_txt ),
				esc_html( $code )
			);
		}

		echo '</div>';
	}

	/**
	 * Add "Translate with MultiBasa" to the WP Bulk actions dropdown on edit.php.
	 *
	 * @param mixed $actions Existing bulk actions.
	 * @return mixed
	 */
	public function register_bulk_translate_action( mixed $actions ): mixed {
		if ( ! Roles::can_translate() || ! is_array( $actions ) ) {
			return $actions;
		}
		$ui_lang                            = $this->plugin->settings()->resolve_admin_language();
		$actions['mlbs_translate_selected'] = 'en' === $ui_lang
			? 'Translate with MultiBasa'
			: 'Terjemahkan dengan MultiBasa';
		return $actions;
	}

	/**
	 * Enqueue Gutenberg PluginDocumentSettingPanel sidebar bundle cleanly in the Block Editor.
	 *
	 * @return void
	 */
	public function enqueue_editor_sidebar(): void {
		if ( ! Roles::can_translate() ) {
			return;
		}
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
		$editor_cfg = array(
			'sourceLocale'  => (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' ),
			'targetLocales' => $this->get_active_target_locales(),
			'catalog'       => Settings::locale_catalog(),
		);
		wp_add_inline_script(
			'mlbs-editor-sidebar',
			'window.mlbsEditorConfig = ' . wp_json_encode( $editor_cfg, JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
			'before'
		);
	}

	public function add_box(): void {
		// Gutenberg Block Editor already renders our native React `PluginDocumentSettingPanel`
		// ("MultiBasa — Terjemahan"). Register the Classic MetaBox strictly for Classic Editor
		// and WooCommerce Product Editor so there is never a duplicate panel.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( is_object( $screen ) && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
			return;
		}

		foreach ( ContentTranslator::get_public_post_types() as $post_type ) {
			add_meta_box(
				'mlbs_post_translations',
				__( 'MultiBasa — Status Terjemahan', 'multibasa' ),
				array( $this, 'render_box' ),
				$post_type,
				'side',
				'default',
				array( '__back_compat_meta_box' => true )
			);
		}
	}

	public function render_box( \WP_Post $post ): void {
		$targets = $this->get_active_target_locales();
		if ( empty( $targets ) ) {
			printf(
				'<p style="margin:0;color:#475569;font-size:13px;">%s <a href="%s">%s</a></p>',
				esc_html__( 'Belum ada bahasa target aktif.', 'multibasa' ),
				esc_url( admin_url( 'admin.php?page=multibasa' ) ),
				esc_html__( 'Atur Bahasa', 'multibasa' )
			);
			return;
		}

		$catalog   = Settings::locale_catalog();
		$statuses  = $this->plugin->content()->get_post_status_map( (int) $post->ID );
		$excluded  = $this->plugin->router()->is_post_excluded( (int) $post->ID );
		$permalink = get_permalink( (int) $post->ID );
		$live_url  = is_string( $permalink ) && '' !== $permalink
			? add_query_arg( 'mlbs_live_editor', '1', $permalink )
			: '';

		wp_nonce_field( 'mlbs_save_post_exclusion', 'mlbs_exclusion_nonce' );
		echo '<div id="mlbs-metabox-root" style="display:flex;flex-direction:column;gap:8px;font-size:13px;">';
		printf(
			'<label style="display:flex;align-items:flex-start;gap:7px;padding:7px 9px;background:%s;border:1px solid %s;border-radius:6px;cursor:pointer;font-size:12px;line-height:1.4;color:#0f172a;">
				<input type="checkbox" name="mlbs_exclude_translation" value="1" %s style="margin-top:2px;" />
				<span>%s</span>
			</label>',
			$excluded ? '#fffbeb' : '#f8fafc',
			$excluded ? '#fde68a' : '#e2e8f0',
			checked( $excluded, true, false ),
			esc_html__( 'Kecualikan halaman ini dari terjemahan MultiBasa', 'multibasa' )
		);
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

			echo '<div class="mlbs-mb-row" data-locale="' . esc_attr( $locale ) . '" style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 9px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;">';
			echo '<div><div style="font-weight:600;color:#0f172a;">' . esc_html( $label ) . '</div>';
			echo '<span class="mlbs-mb-badge" style="display:inline-block;margin-top:3px;font-size:11px;padding:1px 6px;border-radius:999px;background:' . esc_attr( $badge_bg ) . ';">' . esc_html( $badge_text ) . '</span></div>';
			if ( Roles::can_translate() ) {
				printf(
					'<button type="button" class="button button-small mlbs-mb-translate" data-post="%1$d" data-locale="%2$s">%3$s</button>',
					(int) $post->ID,
					esc_attr( $locale ),
					esc_html__( 'Terjemahkan', 'multibasa' )
				);
			}
			echo '</div>';
		}
		if ( '' !== $live_url && 'publish' === $post->post_status ) {
			printf(
				'<a href="%s" target="_blank" rel="noopener noreferrer" class="button button-secondary" style="text-align:center;">%s</a>',
				esc_url( $live_url ),
				esc_html__( 'Buka Visual Editor', 'multibasa' )
			);
		}
		echo '<div id="mlbs-mb-msg" style="font-size:12px;color:#0f766e;display:none;"></div>';
		echo '</div>';
	}
}
