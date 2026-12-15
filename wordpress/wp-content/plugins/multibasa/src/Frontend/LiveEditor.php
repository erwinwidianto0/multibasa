<?php
/**
 * Live Visual Frontend Page Translator ("Translate Page" in WordPress Admin Bar).
 *
 * Strictly scoped to authenticated Admin/Editor users (`manage_options` or `edit_posts`):
 * - Adds a "Translate Page" button exclusively in the WordPress Admin Bar on frontend URLs.
 * - `?mlbs_live_editor=1` serves a clean Split-Screen Craftsman Visual Builder shell.
 * - `?mlbs_live_preview=1` renders the live frontend page inside the preview iframe with a
 *   lightweight hover/click/patch bridge scanning 100% of the rendered page (Header, Meta/Head SEO,
 *   Content/Elementor/WooCommerce, Image alt/title & form placeholders, Sidebar/Widgets & Footer).
 * - Zero assets or overhead loaded for anonymous visitors or crawlers.
 *
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

namespace MultiBasa\Frontend;

use MultiBasa\Admin\RestController;
use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LiveEditor {

	private Plugin $plugin;

	/**
	 * Reverse lookup map (`rendered translated gettext string => original source string`)
	 * captured strictly during `?mlbs_live_preview=1` admin requests.
	 *
	 * @var array<string, string>
	 */
	private array $preview_gettext_reverse = array();

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register Admin Bar trigger, Live Editor shell interceptor, and Preview iframe bridge.
	 */
	public function register_hooks(): void {
		if ( is_admin() ) {
			return;
		}

		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_button' ), 80 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_admin_bar_style' ), 99 );
		add_action( 'template_redirect', array( $this, 'maybe_handle_live_mode' ), 0 );
	}

	/**
	 * Check whether the current user is allowed to use the Live Visual Page Translator.
	 */
	public function can_use_editor( int $post_id = 0 ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		if ( $post_id > 0 ) {
			return Roles::can_translate_post( $post_id );
		}
		if ( ! Roles::can_translate() ) {
			return false;
		}
		if ( function_exists( 'get_queried_object' ) ) {
			$queried = get_queried_object();
			if ( $queried instanceof \WP_Term && (int) $queried->term_id > 0 ) {
				return Roles::can_translate_term( (int) $queried->term_id );
			}
		}
		// Non-singular / non-term pages resolve to a `u<12hex>` URL-hash visual scope,
		// which is restricted to Administrators (`Roles::can_manage()`) per RBAC parity.
		return Roles::can_manage();
	}

	/**
	 * Add "Translate Page" button exclusively inside the top WordPress Admin Bar on frontend URLs.
	 *
	 * @param mixed $wp_admin_bar WP_Admin_Bar instance.
	 */
	public function add_admin_bar_button( mixed $wp_admin_bar ): void {
		if ( ! is_object( $wp_admin_bar ) || ! method_exists( $wp_admin_bar, 'add_node' ) ) {
			return;
		}
		if ( is_admin() || ! $this->can_use_editor( $this->detect_queried_post_id() ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['mlbs_live_preview'] ) && is_string( $_GET['mlbs_live_preview'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['mlbs_live_preview'] ) ) ) {
			return;
		}

		$current_url = $this->get_clean_current_url();
		$editor_url  = add_query_arg( 'mlbs_live_editor', '1', $current_url );
		$ui_lang     = $this->plugin->settings()->resolve_admin_language();
		$label       = 'en' === $ui_lang ? 'Translate Page' : 'Translate Page';

		$icon_svg = '<span class="mlbs-ab-icon" aria-hidden="true">'
			. '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
			. '<circle cx="12" cy="12" r="9"></circle>'
			. '<path d="M3.6 9h16.8M3.6 15h16.8M12 3a14 14 0 0 0 0 18M12 3a14 14 0 0 1 0 18"></path>'
			. '</svg></span>';

		$wp_admin_bar->add_node(
			array(
				'id'    => 'mlbs-live-translate-page',
				'title' => $icon_svg . '<span class="mlbs-ab-label">' . esc_html( $label ) . '</span>',
				'href'  => esc_url( $editor_url ),
				'meta'  => array(
					'class' => 'mlbs-adminbar-translate',
					'title' => __( 'Buka Live Visual Page Translator MultiBasa untuk halaman ini', 'multibasa' ),
				),
			)
		);
	}

	/**
	 * Attach minimal Admin Bar button styling via wp_add_inline_style() strictly when Admin Bar is visible.
	 */
	public function enqueue_admin_bar_style(): void {
		if ( ! is_admin_bar_showing() || ! $this->can_use_editor( $this->detect_queried_post_id() ) ) {
			return;
		}
		$css = '#wpadminbar #wp-admin-bar-mlbs-live-translate-page > .ab-item{display:flex!important;align-items:center!important;gap:6px!important;height:var(--wp-admin--admin-bar--height,32px)!important;line-height:var(--wp-admin--admin-bar--height,32px)!important;box-sizing:border-box!important;margin:0!important;padding:0 11px!important;border-radius:0!important;background:#0f766e!important;color:#ffffff!important;font-weight:600!important;}'
			. '#wpadminbar #wp-admin-bar-mlbs-live-translate-page > .ab-item:hover,#wpadminbar #wp-admin-bar-mlbs-live-translate-page > .ab-item:focus{background:#115e59!important;color:#ffffff!important;}'
			. '#wpadminbar #wp-admin-bar-mlbs-live-translate-page .mlbs-ab-icon{display:inline-flex!important;align-items:center!important;justify-content:center!important;width:14px!important;height:14px!important;line-height:1!important;flex:0 0 14px!important;}'
			. '#wpadminbar #wp-admin-bar-mlbs-live-translate-page .mlbs-ab-label{display:inline-block!important;line-height:1!important;color:#ffffff!important;}'
			. '#wpadminbar #wp-admin-bar-mlbs-live-translate-page svg{width:14px!important;height:14px!important;display:block!important;flex:none!important;stroke:currentColor!important;fill:none!important;}'
			. '@media screen and (max-width:782px){#wpadminbar #wp-admin-bar-mlbs-live-translate-page > .ab-item{height:46px!important;line-height:46px!important;}}';
		wp_add_inline_style( 'admin-bar', $css );
	}

	/**
	 * Intercept `?mlbs_live_editor=1` (builder shell) and `?mlbs_live_preview=1` (iframe preview bridge).
	 */
	public function maybe_handle_live_mode(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$is_editor = isset( $_GET['mlbs_live_editor'] ) && is_string( $_GET['mlbs_live_editor'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['mlbs_live_editor'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$is_preview = isset( $_GET['mlbs_live_preview'] ) && is_string( $_GET['mlbs_live_preview'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['mlbs_live_preview'] ) );

		if ( ! $is_editor && ! $is_preview ) {
			return;
		}

		$post_id = $this->detect_queried_post_id();
		if ( ! $this->can_use_editor( $post_id ) ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard page-cache bypass constant (WP Super Cache, LiteSpeed, W3TC).
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
		add_filter( 'redirect_canonical', '__return_false', 100 );

		if ( $is_preview ) {
			show_admin_bar( false );
			add_filter( 'gettext', array( $this, 'capture_preview_gettext' ), 998, 3 );
			add_filter( 'gettext_with_context', array( $this, 'capture_preview_gettext_ctx' ), 998, 4 );
			add_filter( 'ngettext', array( $this, 'capture_preview_ngettext' ), 998, 5 );
			add_filter( 'ngettext_with_context', array( $this, 'capture_preview_ngettext_ctx' ), 998, 6 );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_preview_bridge_assets' ), 999 );
			add_action( 'wp_footer', array( $this, 'output_preview_context_script' ), 999 );
			return;
		}

		// Render standalone split-screen Live Visual Page Translator shell.
		$this->render_editor_shell( $post_id );
		exit;
	}

	/**
	 * Enqueue the lightweight hover/click/DOM-scanner bridge inside the `?mlbs_live_preview=1` iframe.
	 */
	public function enqueue_preview_bridge_assets(): void {
		$ver = defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0';
		if ( defined( 'MLBS_URL' ) ) {
			$b_css_ver = $ver . ( defined( 'MLBS_DIR' ) && file_exists( MLBS_DIR . 'assets/live-editor/live-preview-bridge.css' ) ? '.' . (string) filemtime( MLBS_DIR . 'assets/live-editor/live-preview-bridge.css' ) : '' );
			$b_js_ver  = $ver . ( defined( 'MLBS_DIR' ) && file_exists( MLBS_DIR . 'assets/live-editor/live-preview-bridge.js' ) ? '.' . (string) filemtime( MLBS_DIR . 'assets/live-editor/live-preview-bridge.js' ) : '' );
			$rules_dep = OutputFilter::register_dom_rules_script( false );
			wp_enqueue_style( 'mlbs-live-preview-bridge', MLBS_URL . 'assets/live-editor/live-preview-bridge.css', array(), $b_css_ver );
			wp_enqueue_script( 'mlbs-live-preview-bridge', MLBS_URL . 'assets/live-editor/live-preview-bridge.js', array( $rules_dep ), $b_js_ver, true );
			$bridge_cfg = array(
				'excludedSelectors' => $this->plugin->router()->get_excluded_selectors(),
				'attributes'        => $this->plugin->output()->get_active_translatable_attributes(),
				'compat'            => $this->plugin->compat()->bridge_config( $this->plugin->settings()->resolve_admin_language() ),
			);
			wp_add_inline_script(
				'mlbs-live-preview-bridge',
				'window.mlbsPreviewBridgeConfig = ' . wp_json_encode( $bridge_cfg, JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
				'before'
			);
		}
	}

	/**
	 * Capture translated WP Core / WooCommerce / Theme / Plugin gettext strings -> original source strings
	 * strictly during `?mlbs_live_preview=1` so the sidebar always displays the true default-language source.
	 */
	public function capture_preview_gettext( mixed $translation, mixed $text, mixed $domain = 'default' ): string {
		$tr  = (string) ( $translation ?? '' );
		$src = (string) ( $text ?? '' );
		$this->record_preview_pair( $tr, $src );
		return $tr;
	}

	public function capture_preview_gettext_ctx( mixed $translation, mixed $text, mixed $context = '', mixed $domain = 'default' ): string {
		$tr  = (string) ( $translation ?? '' );
		$src = (string) ( $text ?? '' );
		$this->record_preview_pair( $tr, $src );
		return $tr;
	}

	public function capture_preview_ngettext( mixed $translation, mixed $single, mixed $plural, mixed $number = 1, mixed $domain = 'default' ): string {
		$tr  = (string) ( $translation ?? '' );
		$src = 1 === (int) $number ? (string) ( $single ?? '' ) : (string) ( $plural ?? '' );
		$this->record_preview_pair( $tr, $src );
		return $tr;
	}

	public function capture_preview_ngettext_ctx( mixed $translation, mixed $single, mixed $plural, mixed $number = 1, mixed $context = '', mixed $domain = 'default' ): string {
		$tr  = (string) ( $translation ?? '' );
		$src = 1 === (int) $number ? (string) ( $single ?? '' ) : (string) ( $plural ?? '' );
		$this->record_preview_pair( $tr, $src );
		return $tr;
	}

	private function record_preview_pair( string $translated, string $original ): void {
		if ( count( $this->preview_gettext_reverse ) >= 600 ) {
			return;
		}
		$tr_clean  = html_entity_decode( trim( wp_strip_all_tags( $translated ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$src_clean = html_entity_decode( trim( wp_strip_all_tags( $original ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		if ( '' === $tr_clean || '' === $src_clean || $tr_clean === $src_clean ) {
			return;
		}
		// Skip raw sprintf templates containing `%s` / `%d` placeholders (handled by default-page DOM snapshot).
		if ( str_contains( $tr_clean, '%' ) && 1 === preg_match( '/%(?:\d+\$)?[sdfo]/', $tr_clean ) ) {
			return;
		}
		if ( ! isset( $this->preview_gettext_reverse[ $tr_clean ] ) ) {
			$this->preview_gettext_reverse[ $tr_clean ] = $src_clean;
		}
	}

	/**
	 * Output safe, non-sensitive page context JSON inside the preview iframe footer via WP core script tag API.
	 */
	public function output_preview_context_script(): void {
		$ctx                   = $this->build_current_page_context();
		$ctx['gettextReverse'] = $this->preview_gettext_reverse;
		$js                    = 'window.mlbsLivePreviewContext=' . wp_json_encode( $ctx, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';';
		wp_print_inline_script_tag( $js, array( 'id' => 'mlbs-live-preview-ctx' ) );
	}

	/**
	 * Render clean full-viewport Split-Screen Live Visual Page Translator shell.
	 */
	private function render_editor_shell( int $post_id ): void {
		$settings    = $this->plugin->settings();
		$router      = $this->plugin->router();
		$catalog     = Settings::locale_catalog();
		$default_loc = $router->get_default_locale();
		$current_loc = $router->get_current_locale();
		$targets = array_values( (array) $settings->get( 'target_locales', array() ) );

		// If opened on the default source language, default the editor target to the first target locale!
		$edit_locale = ( $current_loc !== $default_loc && in_array( $current_loc, $targets, true ) )
			? $current_loc
			: ( $targets[0] ?? $default_loc );

		$lang_urls_raw = $router->get_language_urls();
		$lang_urls_map = array();
		foreach ( $lang_urls_raw as $lu ) {
			$loc                   = (string) ( $lu['locale'] ?? '' );
			$url                   = Router::strip_tracking_params( (string) ( $lu['url'] ?? '' ) );
			$lang_urls_map[ $loc ] = $url;
		}

		$exit_url       = $lang_urls_map[ $edit_locale ] ?? $this->get_clean_current_url();
		$preview_base   = $lang_urls_map[ $edit_locale ] ?? $this->get_clean_current_url();
		$preview_url    = add_query_arg( 'mlbs_live_preview', '1', $preview_base );
		$ctx            = $this->build_current_page_context( $post_id );
		$ver            = defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0';
		$css_ver        = $ver . ( file_exists( MLBS_DIR . 'assets/live-editor/live-editor.css' ) ? '.' . (string) filemtime( MLBS_DIR . 'assets/live-editor/live-editor.css' ) : '' );
		$js_ver         = $ver . ( file_exists( MLBS_DIR . 'assets/live-editor/live-editor.js' ) ? '.' . (string) filemtime( MLBS_DIR . 'assets/live-editor/live-editor.js' ) : '' );
		$admin_css_path = MLBS_DIR . 'assets/build/admin/index.css';
		$admin_css_url  = file_exists( $admin_css_path )
			? ( defined( 'MLBS_URL' ) ? MLBS_URL : '' ) . 'assets/build/admin/index.css'
			: '';
		$css_url        = ( defined( 'MLBS_URL' ) ? MLBS_URL : '' ) . 'assets/live-editor/live-editor.css';
		$js_url         = ( defined( 'MLBS_URL' ) ? MLBS_URL : '' ) . 'assets/live-editor/live-editor.js';
		$logo_url       = ( defined( 'MLBS_URL' ) ? MLBS_URL : '' ) . 'assets/images/logo.png';
		$flags_url      = ( defined( 'MLBS_URL' ) ? MLBS_URL : '' ) . 'assets/flags/';

		$boot_config = array(
			'restUrl'                => esc_url_raw( rest_url( RestController::NAMESPACE ) ),
			'nonce'                  => wp_create_nonce( 'wp_rest' ),
			'logoUrl'                => esc_url_raw( $logo_url ),
			'flagsUrl'               => esc_url_raw( $flags_url ),
			'uiLang'                 => $settings->resolve_admin_language(),
			'defaultLocale'          => $default_loc,
			'editLocale'             => $edit_locale,
			'targetLocales'          => $targets,
			'catalog'                => $catalog,
			'languageUrls'           => $lang_urls_map,
			'previewUrl'             => esc_url_raw( $preview_url ),
			'exitUrl'                => esc_url_raw( $exit_url ),
			'pageContext'            => $ctx,
			'translatableAttributes' => $this->plugin->output()->get_active_translatable_attributes(),
			'compat'                 => $this->plugin->compat()->bridge_config( $settings->resolve_admin_language() ),
			'adminGettextUrl'        => esc_url_raw( admin_url( 'admin.php?page=multibasa-gettext' ) ),
			'adminTextsUrl'          => esc_url_raw( admin_url( 'admin.php?page=multibasa-content&subtab=admin-texts' ) ),
			'adminTextsIndex'        => Roles::can_manage() ? $this->plugin->admin_texts()->build_live_editor_index( 500 ) : array(),
			'canLockTerm'            => Roles::can_manage(),
			'canGlobal'              => Roles::can_translate(),
		);
		$boot_config = (array) apply_filters( 'multibasa_live_editor_config', $boot_config, $post_id );

		$style_handles = array();
		if ( '' !== $admin_css_url ) {
			wp_register_style( 'mlbs-live-admin-tokens', $admin_css_url, array(), $ver );
			$style_handles[] = 'mlbs-live-admin-tokens';
		}
		wp_register_style( 'mlbs-live-editor-shell', $css_url, $style_handles, $css_ver );
		$style_handles[] = 'mlbs-live-editor-shell';

		$rules_dep = OutputFilter::register_dom_rules_script( false );
		wp_register_script( 'mlbs-live-editor-shell', $js_url, array( $rules_dep ), $js_ver, true );
		wp_add_inline_script(
			'mlbs-live-editor-shell',
			'window.mlbsLiveEditorConfig = ' . wp_json_encode( $boot_config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';',
			'before'
		);

		$script_handles = array( 'mlbs-live-editor-shell' );
		$addon_assets   = (array) apply_filters(
			'multibasa_live_editor_enqueue_assets',
			array(
				'styles'  => $style_handles,
				'scripts' => $script_handles,
			),
			$post_id,
			$boot_config
		);
		$style_handles  = is_array( $addon_assets['styles'] ?? null ) ? $addon_assets['styles'] : $style_handles;
		$script_handles = is_array( $addon_assets['scripts'] ?? null ) ? $addon_assets['scripts'] : $script_handles;

		status_header( 200 );
		header( 'Content-Type: text/html; charset=UTF-8' );
		?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( 'en' === $settings->resolve_admin_language() ? 'en' : 'id' ); ?>">
<head>
	<meta charset="UTF-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?php echo esc_html( 'MultiBasa Live Translator: ' . (string) $ctx['pageTitle'] ); ?></title>
<?php wp_print_styles( $style_handles ); ?>
</head>
<body class="mlbs-le-body">
	<div id="mlbs-le-app" class="mlbs-le-shell"></div>
<?php wp_print_scripts( $script_handles ); ?>
</body>
</html>
		<?php
	}

	/**
	 * Build normalized metadata for the active page (Post, Page, Product, Term, Archive, or Custom URL).
	 *
	 * @return array<string, mixed>
	 */
	private function build_current_page_context( int $known_post_id = -1 ): array {
		$post_id   = $known_post_id >= 0 ? $known_post_id : $this->detect_queried_post_id();
		$term_id   = 0;
		$post_type = '';
		$title     = (string) wp_get_document_title();

		if ( $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post instanceof \WP_Post ) {
				$post_type = (string) $post->post_type;
				$title     = '' !== trim( (string) $post->post_title ) ? (string) $post->post_title : $title;
			}
		} elseif ( function_exists( 'get_queried_object' ) ) {
			$q = get_queried_object();
			if ( $q instanceof \WP_Term ) {
				$term_id = (int) $q->term_id;
				$title   = (string) $q->name;
			}
		}

		$clean_url   = $this->get_clean_current_url();
		$router      = $this->plugin->router();
		$rel_path    = $router->get_canonical_relative_path( $clean_url );
		$page_key    = TranslationRepo::build_page_key( $rel_path, $post_id, $term_id );
		$default_loc = $router->get_default_locale();
		$default_url = $clean_url;
		$lang_urls   = array();
		foreach ( $router->get_language_urls() as $lu ) {
			$loc_code = (string) ( $lu['locale'] ?? '' );
			$lu_url   = ! empty( $lu['url'] ) ? Router::strip_tracking_params( (string) $lu['url'] ) : '';
			if ( '' !== $loc_code && '' !== $lu_url ) {
				$lang_urls[ $loc_code ] = $lu_url;
			}
			if ( $loc_code === $default_loc && '' !== $lu_url ) {
				$default_url = $lu_url;
			}
		}

		$ctx = array(
			'postId'        => $post_id,
			'postType'      => $post_type,
			'termId'        => $term_id,
			'pageKey'       => $page_key,
			'pageTitle'     => html_entity_decode( $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'currentUrl'    => $clean_url,
			'defaultUrl'    => $default_url,
			'languageUrls'  => $lang_urls,
			'canonicalPath' => $rel_path,
			'currentLocale' => $router->get_current_locale(),
			'defaultLocale' => $default_loc,
			'isElementor'   => false,
			'isProduct'     => false,
		);

		return (array) apply_filters( 'multibasa_live_editor_page_context', $ctx, $post_id );
	}

	private function detect_queried_post_id(): int {
		if ( function_exists( 'is_singular' ) && is_singular() && function_exists( 'get_queried_object_id' ) ) {
			return (int) get_queried_object_id();
		}
		$addon_id = (int) apply_filters( 'multibasa_live_editor_queried_post_id', 0 );
		if ( $addon_id > 0 ) {
			return $addon_id;
		}
		if ( function_exists( 'is_home' ) && is_home() && ! is_front_page() ) {
			return max( 0, (int) get_option( 'page_for_posts', 0 ) );
		}
		if ( function_exists( 'is_front_page' ) && is_front_page() && 'page' === (string) get_option( 'show_on_front', 'posts' ) ) {
			return max( 0, (int) get_option( 'page_on_front', 0 ) );
		}
		return 0;
	}

	private function get_clean_current_url(): string {
		$home   = rtrim( (string) get_option( 'home', 'http://localhost' ), '/' );
		$scheme = (string) ( wp_parse_url( $home, PHP_URL_SCHEME ) ?? 'http' );
		$host   = (string) ( wp_parse_url( $home, PHP_URL_HOST ) ?? 'localhost' );
		$port   = wp_parse_url( $home, PHP_URL_PORT );
		$uri    = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$full   = $scheme . '://' . $host . ( $port ? ':' . (int) $port : '' ) . $uri;
		return Router::strip_tracking_params( $full );
	}
}
