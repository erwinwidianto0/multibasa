<?php
/**
 * Frontend Language Switcher (Gutenberg Dynamic Block, Shortcode, Menu Item & Floating Pill).
 *
 * Renders SEO-crawlable `<a href="..." hreflang="...">` links with bundled local SVG flags,
 * zero jQuery dependency (< 1.5 KB vanilla JS), and RTL-native CSS Logical Properties.
 *
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

namespace MultiBasa\Frontend;

use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Switcher {

	private Settings $settings;
	private Router $router;
	private bool $assets_enqueued = false;

	/**
	 * Per-request metadata for expanded nav menu language items (avoids dynamic properties on WP_Post in PHP 8.2+).
	 *
	 * @var array<int, array{hreflang: string, active: bool}>
	 */
	private array $nav_item_meta = array();

	public function __construct( Settings $settings, Router $router ) {
		$this->settings = $settings;
		$this->router   = $router;
	}

	/**
	 * Register shortcode, Gutenberg dynamic block, and optional floating pill.
	 *
	 * @return void
	 */
	public const MENU_PLACEHOLDER_URL = '#mlbs-language-switcher';

	public const MENU_META_MODE    = '_mlbs_menu_lang_mode';
	public const MENU_META_LOCALES = '_mlbs_menu_lang_locales';

	public function register_hooks(): void {
		add_shortcode( 'mlbs_switcher', array( $this, 'shortcode_callback' ) );
		add_shortcode( 'mlbs_lang', array( $this, 'conditional_lang_shortcode' ) );
		add_action( 'init', array( $this, 'register_block' ) );
		add_filter( 'render_block', array( $this, 'filter_conditional_block_render' ), 5, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_footer', array( $this, 'render_floating_if_enabled' ) );
		add_action( 'wp_footer', array( $this, 'render_auto_detect_banner_if_enabled' ) );
		add_action( 'admin_head-nav-menus.php', array( $this, 'register_nav_menu_metabox' ) );
		add_action( 'wp_nav_menu_item_custom_fields', array( $this, 'render_nav_menu_item_lang_fields' ), 10, 4 );
		add_action( 'wp_update_nav_menu_item', array( $this, 'save_nav_menu_item_lang_fields' ), 10, 2 );
		add_filter( 'wp_get_nav_menu_items', array( $this, 'expand_nav_menu_items' ), 20, 1 );
		add_filter( 'nav_menu_link_attributes', array( $this, 'filter_nav_menu_link_attributes' ), 20, 2 );
	}

	/**
	 * Register switcher CSS/JS handles early so Elementor widgets can declare them as dependencies.
	 */
	public function register_assets(): void {
		if ( ! function_exists( 'wp_register_style' ) || ! defined( 'MLBS_URL' ) ) {
			return;
		}
		$ver = defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0';
		wp_register_style( 'mlbs-switcher', MLBS_URL . 'assets/frontend/switcher.css', array(), $ver );
		wp_register_script( 'mlbs-switcher', MLBS_URL . 'assets/frontend/switcher.js', array(), $ver, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	/**
	 * Register Appearance -> Menus MetaBox allowing 1-click insertion of Language Switcher into classic WP Menus.
	 */
	public function register_nav_menu_metabox(): void {
		if ( ! function_exists( 'add_meta_box' ) ) {
			return;
		}
		add_meta_box(
			'mlbs-nav-menu-switcher',
			__( 'MultiBasa Language Switcher', 'multibasa' ),
			array( $this, 'render_nav_menu_metabox' ),
			'nav-menus',
			'side',
			'default'
		);
	}

	/**
	 * Output standard WordPress nav-menus.php checklist markup so core `wpNavMenu` JS adds it seamlessly.
	 */
	public function render_nav_menu_metabox(): void {
		?>
		<div id="posttype-mlbs-switcher" class="posttypediv">
			<div id="tabs-panel-mlbs-switcher" class="tabs-panel tabs-panel-active">
				<ul id="mlbs-switcher-checklist" class="categorychecklist form-no-clear">
					<li>
						<label class="menu-item-title">
							<input type="checkbox" class="menu-item-checkbox" name="menu-item[-1][menu-item-object-id]" value="-1" checked="checked" />
							<?php echo esc_html__( 'Pemilih Bahasa (Otomatis)', 'multibasa' ); ?>
						</label>
						<input type="hidden" class="menu-item-type" name="menu-item[-1][menu-item-type]" value="custom" />
						<input type="hidden" class="menu-item-title" name="menu-item[-1][menu-item-title]" value="<?php echo esc_attr__( 'Bahasa', 'multibasa' ); ?>" />
						<input type="hidden" class="menu-item-url" name="menu-item[-1][menu-item-url]" value="<?php echo esc_attr( self::MENU_PLACEHOLDER_URL ); ?>" />
					</li>
				</ul>
			</div>
			<p class="button-controls wp-clearfix">
				<span class="add-to-menu">
					<input type="submit" class="button submit-add-to-menu right" value="<?php echo esc_attr__( 'Tambahkan ke Menu', 'multibasa' ); ?>" name="add-post-type-menu-item" id="submit-posttype-mlbs-switcher" />
					<span class="spinner"></span>
				</span>
			</p>
		</div>
		<?php
	}

	/**
	 * Expand `#mlbs-language-switcher` placeholder menu items into live SEO-crawlable language submenu/links.
	 *
	 * @param mixed $items Menu items array.
	 * @return mixed
	 */
	public function expand_nav_menu_items( mixed $items ): mixed {
		if ( ! is_array( $items ) || ( function_exists( 'is_admin' ) && is_admin() ) ) {
			return $items;
		}

		$lang_urls = $this->router->get_language_urls();
		if ( count( $lang_urls ) < 2 ) {
			return $items;
		}

		$show_native = (bool) $this->settings->get( 'switcher_show_native', true );
		$current     = $lang_urls[0];
		foreach ( $lang_urls as $lu ) {
			if ( ! empty( $lu['active'] ) ) {
				$current = $lu;
				break;
			}
		}

		$expanded   = array();
		$hidden_ids = array();
		$order      = 1;

		foreach ( $items as $item ) {
			if ( ! is_object( $item ) ) {
				continue;
			}
			$item_id   = (int) ( $item->ID ?? 0 );
			$parent_id = (int) ( $item->menu_item_parent ?? 0 );

			if ( $parent_id > 0 && isset( $hidden_ids[ $parent_id ] ) ) {
				$hidden_ids[ $item_id ] = true;
				continue;
			}

			if ( $item_id > 0 && function_exists( 'get_post_meta' ) ) {
				$vis_mode = (string) get_post_meta( $item_id, self::MENU_META_MODE, true );
				if ( in_array( $vis_mode, array( 'include', 'exclude' ), true ) ) {
					$vis_locales = (array) get_post_meta( $item_id, self::MENU_META_LOCALES, true );
					if ( ! $this->is_visible_for_locale( $vis_mode, $vis_locales ) ) {
						$hidden_ids[ $item_id ] = true;
						continue;
					}
				}
			}

			if ( (string) ( $item->url ?? '' ) !== self::MENU_PLACEHOLDER_URL ) {
				$item->menu_order = $order++;
				$expanded[]       = $item;
				continue;
			}

			// Transform parent item into the active language trigger, with each language as a standard submenu item.
			$active_locale          = (string) ( $current['locale'] ?? $this->router->get_current_locale() );
			$parent_label           = Settings::get_localized_language_name( $active_locale, $active_locale );
			$parent_id              = (int) ( $item->ID ?? 990000 );
			$parent                 = clone $item;
			$parent->title          = $show_native ? $parent_label : strtoupper( (string) $current['code'] );
			$parent->url            = (string) $current['url'];
			$parent->menu_order     = $order++;
			$existing_classes       = is_array( $parent->classes ?? null ) ? $parent->classes : array();
			$parent->classes        = array_merge( $existing_classes, array( 'menu-item-has-children', 'mlbs-menu-switcher' ) );
			$expanded[]             = $parent;

			foreach ( $lang_urls as $idx => $lu ) {
				$loc_label               = Settings::get_localized_language_name( (string) $lu['locale'], $active_locale );
				$child                   = clone $item;
				$child->ID               = $parent_id * 100 + $idx + 1;
				$child->db_id            = $child->ID;
				$child->menu_item_parent = (string) $parent_id;
				$child->title            = $show_native ? $loc_label : strtoupper( (string) $lu['code'] );
				$child->attr_title       = $loc_label;
				$child->url              = (string) $lu['url'];
				$child->menu_order       = $order++;
				$child->classes          = array( 'menu-item', 'mlbs-menu-lang-item' );
				if ( ! empty( $lu['active'] ) ) {
					$child->classes[] = 'current-menu-item';
				}
				$this->nav_item_meta[ (int) $child->ID ] = array(
					'hreflang' => (string) $lu['hreflang'],
					'locale'   => (string) $lu['locale'],
					'active'   => ! empty( $lu['active'] ),
				);
				$expanded[] = $child;
			}
		}

		return $expanded;
	}

	/**
	 * Add SEO `hreflang`, `lang`, `aria-current`, and `data-mlbs-no-rewrite="1"` attributes
	 * to expanded WordPress navigation menu language switcher links.
	 *
	 * @param mixed $atts HTML link attributes.
	 * @param mixed $item Menu item object.
	 * @return mixed
	 */
	public function filter_nav_menu_link_attributes( mixed $atts, mixed $item ): mixed {
		if ( ! is_array( $atts ) || ! is_object( $item ) ) {
			return $atts;
		}
		$id = (int) ( $item->ID ?? 0 );
		if ( isset( $this->nav_item_meta[ $id ] ) ) {
			$meta                         = $this->nav_item_meta[ $id ];
			$atts['hreflang']             = $meta['hreflang'];
			$atts['lang']                 = $meta['hreflang'];
			$atts['data-mlbs-no-rewrite'] = '1';
			$atts['data-mlbs-locale']     = (string) ( $meta['locale'] ?? '' );
			$atts['data-mlbs-source']     = 'nav_menu';
			if ( $meta['active'] ) {
				$atts['aria-current'] = 'page';
			}
		}
		return $atts;
	}

	/**
	 * Evaluate whether content restricted by `mode` ('include'|'exclude') and `locales` should display
	 * for the currently active language (or explicit override locale).
	 *
	 * Accepts full WordPress locales (`en_US`, `pt_BR`, `id_ID`), BCP-47/URL codes (`en`, `pt-br`, `id`),
	 * and `hreflang` codes (`zh-Hans`), matching regional subtags accurately.
	 *
	 * @param string             $mode          'all' | 'include' | 'exclude'.
	 * @param array<int, string> $locales       List of locale/code tokens.
	 * @param ?string            $active_locale Optional active WP locale override (defaults to Router locale).
	 * @return bool
	 */
	public function is_visible_for_locale( string $mode, array $locales, ?string $active_locale = null ): bool {
		if ( 'include' !== $mode && 'exclude' !== $mode ) {
			return true;
		}
		$clean = array();
		foreach ( $locales as $raw ) {
			$tok = strtolower( trim( (string) $raw ) );
			if ( '' !== $tok ) {
				$clean[] = $tok;
			}
		}
		if ( empty( $clean ) ) {
			return true;
		}

		$current   = null !== $active_locale && '' !== $active_locale ? $active_locale : $this->router->get_current_locale();
		$catalog   = Settings::locale_catalog();
		$meta      = $catalog[ $current ] ?? array();
		$cur_lower = strtolower( $current );
		$cur_hyph  = str_replace( '_', '-', $cur_lower );
		$cur_code  = strtolower( (string) ( $meta['code'] ?? explode( '_', $cur_lower )[0] ) );
		$cur_href  = strtolower( (string) ( $meta['hreflang'] ?? $cur_hyph ) );
		$cur_base  = explode( '_', $cur_lower )[0];

		$matched = false;
		foreach ( $clean as $token ) {
			$tok_hyph = str_replace( '_', '-', $token );
			if (
				$token === $cur_lower ||
				$tok_hyph === $cur_hyph ||
				$tok_hyph === $cur_code ||
				$tok_hyph === $cur_href ||
				( ! str_contains( $tok_hyph, '-' ) && $tok_hyph === $cur_base )
			) {
				$matched = true;
				break;
			}
		}

		return 'include' === $mode ? $matched : ! $matched;
	}

	/**
	 * Conditional language shortcode: `[mlbs_lang include="en,ja"]...[/mlbs_lang]` or `[mlbs_lang exclude="id"]...[/mlbs_lang]`.
	 *
	 * @param mixed   $atts    Shortcode attributes (`include`, `lang`, `exclude`).
	 * @param ?string $content Inner shortcode content.
	 * @return string
	 */
	public function conditional_lang_shortcode( mixed $atts = array(), ?string $content = null ): string {
		if ( null === $content || '' === $content ) {
			return '';
		}
		$a       = is_array( $atts ) ? $atts : array();
		$include = trim( (string) ( $a['include'] ?? $a['lang'] ?? '' ) );
		$exclude = trim( (string) ( $a['exclude'] ?? '' ) );

		if ( '' !== $include ) {
			$list = array_filter( array_map( 'trim', explode( ',', $include ) ) );
			if ( ! $this->is_visible_for_locale( 'include', array_values( $list ) ) ) {
				return '';
			}
		}
		if ( '' !== $exclude ) {
			$list = array_filter( array_map( 'trim', explode( ',', $exclude ) ) );
			if ( ! $this->is_visible_for_locale( 'exclude', array_values( $list ) ) ) {
				return '';
			}
		}

		$rendered  = function_exists( 'do_shortcode' ) ? do_shortcode( $content ) : $content;
		$post_id   = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
		$author_id = ( $post_id > 0 && function_exists( 'get_post_field' ) ) ? (int) get_post_field( 'post_author', $post_id ) : 0;
		if ( $author_id > 0 ) {
			return OutputFilter::sanitize_secondary_html_for_user( $rendered, $author_id );
		}
		// Fail closed whenever no post author can be verified (never grant expanded iframe/form/svg allowlist).
		return function_exists( 'wp_kses_post' )
			? wp_kses_post( $rendered )
			: strip_tags( $rendered ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- Pre-WP unit test fallback only.
	}

	/**
	 * Enforce Gutenberg Block per-language visibility (`attrs.mlbsLangVisibility`) server-side on frontend renders.
	 *
	 * @param mixed $block_content Rendered block HTML.
	 * @param mixed $block         Parsed block array.
	 * @return string
	 */
	public function filter_conditional_block_render( mixed $block_content, mixed $block ): string {
		$html = (string) ( $block_content ?? '' );
		if (
			'' === $html ||
			! is_array( $block ) ||
			( function_exists( 'is_admin' ) && is_admin() ) ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST )
		) {
			return $html;
		}
		$vis = $block['attrs']['mlbsLangVisibility'] ?? null;
		if ( ! is_array( $vis ) ) {
			return $html;
		}
		$mode    = (string) ( $vis['mode'] ?? 'all' );
		$locales = is_array( $vis['locales'] ?? null ) ? $vis['locales'] : array();
		if ( ! $this->is_visible_for_locale( $mode, $locales ) ) {
			return '';
		}
		return $html;
	}

	/**
	 * Render MultiBasa Language Visibility controls inside Appearance -> Menus items.
	 *
	 * @param int|string $item_id Menu item ID.
	 * @param mixed      $item    Menu item object.
	 * @param int        $depth   Depth.
	 * @param mixed      $args    Menu args.
	 * @return void
	 */
	public function render_nav_menu_item_lang_fields( int|string $item_id, mixed $item = null, int $depth = 0, mixed $args = null ): void {
		$id = absint( $item_id );
		if ( $id <= 0 || ( is_object( $item ) && (string) ( $item->url ?? '' ) === self::MENU_PLACEHOLDER_URL ) ) {
			return;
		}
		$active_map = $this->router->get_active_language_map();
		if ( count( $active_map ) < 2 ) {
			return;
		}
		$catalog     = Settings::locale_catalog();
		$saved_mode  = (string) get_post_meta( $id, self::MENU_META_MODE, true );
		$saved_locs  = array_map( 'strval', (array) get_post_meta( $id, self::MENU_META_LOCALES, true ) );
		if ( ! in_array( $saved_mode, array( 'include', 'exclude' ), true ) ) {
			$saved_mode = 'all';
		}

		wp_nonce_field( 'mlbs_menu_vis_' . $id, 'mlbs_menu_vis_nonce_' . $id );
		echo '<div class="description description-wide" style="margin:8px 0;padding:8px 10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;">';
		echo '<strong style="display:block;margin-bottom:5px;font-size:12px;">' . esc_html__( 'MultiBasa — Visibilitas Bahasa', 'multibasa' ) . '</strong>';
		echo '<select name="mlbs_menu_lang_mode[' . esc_attr( (string) $id ) . ']" style="width:100%;margin-bottom:6px;">';
		echo '<option value="all"' . selected( $saved_mode, 'all', false ) . '>' . esc_html__( 'Tampilkan di semua bahasa', 'multibasa' ) . '</option>';
		echo '<option value="include"' . selected( $saved_mode, 'include', false ) . '>' . esc_html__( 'Hanya tampil di bahasa terpilih', 'multibasa' ) . '</option>';
		echo '<option value="exclude"' . selected( $saved_mode, 'exclude', false ) . '>' . esc_html__( 'Sembunyikan di bahasa terpilih', 'multibasa' ) . '</option>';
		echo '</select>';
		echo '<div style="display:flex;flex-wrap:wrap;gap:8px;font-size:12px;">';
		foreach ( $active_map as $code => $loc ) {
			$label = (string) ( $catalog[ $loc ]['native'] ?? $loc );
			printf(
				'<label style="display:inline-flex;align-items:center;gap:4px;"><input type="checkbox" name="mlbs_menu_lang_locales[%1$d][]" value="%2$s" %3$s /> %4$s (%5$s)</label>',
				(int) $id,
				esc_attr( $loc ),
				checked( in_array( $loc, $saved_locs, true ), true, false ),
				esc_html( $label ),
				esc_html( strtoupper( (string) $code ) )
			);
		}
		echo '</div></div>';
	}

	/**
	 * Persist per-item language visibility settings when saving Appearance -> Menus.
	 *
	 * @param int $menu_id         Menu ID.
	 * @param int $menu_item_db_id Menu item post ID.
	 * @return void
	 */
	public function save_nav_menu_item_lang_fields( int $menu_id, int $menu_item_db_id ): void {
		$id = absint( $menu_item_db_id );
		if ( $id <= 0 || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}
		$nonce_key = 'mlbs_menu_vis_nonce_' . $id;
		if ( ! isset( $_POST[ $nonce_key ] ) || ! is_string( $_POST[ $nonce_key ] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ $nonce_key ] ) );
		if ( ! wp_verify_nonce( $nonce, 'mlbs_menu_vis_' . $id ) ) {
			return;
		}

		$raw_mode = isset( $_POST['mlbs_menu_lang_mode'][ $id ] ) && is_string( $_POST['mlbs_menu_lang_mode'][ $id ] )
			? sanitize_key( wp_unslash( $_POST['mlbs_menu_lang_mode'][ $id ] ) )
			: 'all';

		if ( ! in_array( $raw_mode, array( 'include', 'exclude' ), true ) ) {
			delete_post_meta( $id, self::MENU_META_MODE );
			delete_post_meta( $id, self::MENU_META_LOCALES );
			return;
		}

		$raw_locs = array();
		if ( isset( $_POST['mlbs_menu_lang_locales'][ $id ] ) && is_array( $_POST['mlbs_menu_lang_locales'][ $id ] ) ) {
			$posted_locs = map_deep( wp_unslash( $_POST['mlbs_menu_lang_locales'][ $id ] ), 'sanitize_text_field' );
			foreach ( $posted_locs as $v ) {
				$raw_locs[] = (string) $v;
			}
		}
		$clean_locs = array_values( array_unique( array_filter( $raw_locs ) ) );

		if ( empty( $clean_locs ) ) {
			delete_post_meta( $id, self::MENU_META_MODE );
			delete_post_meta( $id, self::MENU_META_LOCALES );
			return;
		}

		update_post_meta( $id, self::MENU_META_MODE, $raw_mode );
		update_post_meta( $id, self::MENU_META_LOCALES, $clean_locs );
	}

	/**
	 * Render SEO-safe, non-redirecting browser language suggestion bar when `auto_detect_banner` is enabled.
	 */
	public function render_auto_detect_banner_if_enabled(): void {
		if ( ! $this->settings->get( 'auto_detect_banner', false ) ) {
			return;
		}

		$items = $this->router->get_language_urls();
		if ( count( $items ) < 2 ) {
			return;
		}

		$this->enqueue_assets();

		$current_code = 'id';
		$payload      = array();
		foreach ( $items as $it ) {
			if ( ! empty( $it['active'] ) ) {
				$current_code = (string) $it['code'];
			}
			$payload[] = array(
				'locale' => (string) $it['locale'],
				'code'   => (string) $it['code'],
				'native' => (string) $it['native'],
				'url'    => esc_url_raw( (string) $it['url'] ),
			);
		}

		$json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
		$json       = function_exists( 'wp_json_encode' ) ? (string) wp_json_encode( $payload, $json_flags ) : (string) json_encode( $payload, $json_flags );

		printf(
			'<div class="mlbs-detect-banner" hidden data-current="%s" data-langs="%s" role="region" aria-label="%s"><span class="mlbs-detect-text"></span><div class="mlbs-detect-actions"><a class="mlbs-detect-go" href="#"></a><button type="button" class="mlbs-detect-close" aria-label="%s">&times;</button></div></div>',
			esc_attr( $current_code ),
			esc_attr( $json ),
			esc_attr( __( 'Language Suggestion', 'multibasa' ) ),
			esc_attr( __( 'Dismiss', 'multibasa' ) )
		);
	}

	/**
	 * Register server-rendered Gutenberg block `multibasa/language-switcher`.
	 *
	 * @return void
	 */
	public function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		if ( defined( 'MLBS_DIR' ) && file_exists( MLBS_DIR . 'assets/build/blocks/switcher/block.json' ) ) {
			register_block_type( MLBS_DIR . 'assets/build/blocks/switcher' );
			return;
		}

		register_block_type(
			'multibasa/language-switcher',
			array(
				'api_version'     => 3,
				'title'           => __( 'MultiBasa Language Switcher', 'multibasa' ),
				'category'        => 'widgets',
				'icon'            => 'translation',
				'attributes'      => array(
					'style'      => array(
						'type'    => 'string',
						'default' => 'dropdown',
					),
					'showFlags'  => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'showNative' => array(
						'type'    => 'boolean',
						'default' => true,
					),
				),
				'render_callback' => function ( array $attrs ): string {
					return $this->render(
						array(
							'style'       => (string) ( $attrs['style'] ?? 'dropdown' ),
							'show_flags'  => ! isset( $attrs['showFlags'] ) || (bool) $attrs['showFlags'],
							'show_native' => ! isset( $attrs['showNative'] ) || (bool) $attrs['showNative'],
							'source'      => 'block',
						)
					);
				},
			)
		);
	}

	/**
	 * Shortcode `[mlbs_switcher style="dropdown|inline|flags" show_flags="1" show_native="1"]`.
	 *
	 * @param array<string, mixed>|string $atts Shortcode attributes.
	 * @return string Escaped HTML.
	 */
	public function shortcode_callback( array|string $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();
		return $this->render(
			array(
				'style'       => (string) ( $atts['style'] ?? $this->settings->get( 'switcher_style', 'dropdown' ) ),
				'theme'       => (string) ( $atts['theme'] ?? $this->settings->get( 'switcher_theme', 'clean_light' ) ),
				'show_flags'  => isset( $atts['show_flags'] ) ? filter_var( $atts['show_flags'], FILTER_VALIDATE_BOOLEAN ) : (bool) $this->settings->get( 'switcher_show_flags', true ),
				'show_native' => isset( $atts['show_native'] ) ? filter_var( $atts['show_native'], FILTER_VALIDATE_BOOLEAN ) : (bool) $this->settings->get( 'switcher_show_native', true ),
			)
		);
	}

	/**
	 * Render floating language switcher pill in wp_footer when enabled.
	 *
	 * @return void
	 */
	public function render_floating_if_enabled(): void {
		if ( ! $this->settings->get( 'switcher_floating', false ) ) {
			return;
		}
		$pos   = (string) $this->settings->get( 'switcher_floating_pos', 'bottom-end' );
		$class = 'bottom-start' === $pos ? 'mlbs-floating is-start' : 'mlbs-floating';

		$html = $this->render(
			array(
				'style'       => (string) $this->settings->get( 'switcher_style', 'dropdown' ),
				'theme'       => (string) $this->settings->get( 'switcher_theme', 'clean_light' ),
				'show_flags'  => (bool) $this->settings->get( 'switcher_show_flags', true ),
				'show_native' => (bool) $this->settings->get( 'switcher_show_native', true ),
				'extra_class' => $class,
			)
		);

		if ( '' !== $html ) {
			echo wp_kses( $html, self::allowed_switcher_html() );
		}
	}

	/**
	 * Explicit `wp_kses` allowlist for language switcher markup (enforces output-time escaping).
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed_switcher_html(): array {
		return array(
			'nav'    => array(
				'class'      => true,
				'aria-label' => true,
			),
			'ul'     => array(
				'class' => true,
			),
			'li'     => array(
				'class' => true,
			),
			'a'      => array(
				'class'            => true,
				'href'             => true,
				'hreflang'         => true,
				'lang'             => true,
				'data-mlbs-locale' => true,
				'data-mlbs-source' => true,
				'aria-current'     => true,
				'title'            => true,
			),
			'button' => array(
				'type'          => true,
				'class'         => true,
				'aria-expanded' => true,
			),
			'span'   => array(
				'class'       => true,
				'aria-hidden' => true,
			),
			'img'    => array(
				'class'       => true,
				'src'         => true,
				'alt'         => true,
				'width'       => true,
				'height'      => true,
				'aria-hidden' => true,
				'loading'     => true,
			),
			'svg'    => array(
				'class'       => true,
				'viewbox'     => true,
				'fill'        => true,
				'aria-hidden' => true,
			),
			'path'   => array(
				'd'               => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
		);
	}

	/**
	 * Render switcher HTML markup (100% escaped, SEO-crawlable `<a hreflang="...">` links).
	 *
	 * @param array<string, mixed> $args Display options.
	 * @return string
	 */
	public function render( array $args = array() ): string {
		$items = $this->router->get_language_urls( isset( $args['current_url'] ) ? (string) $args['current_url'] : null );
		if ( count( $items ) < 2 ) {
			return '';
		}

		$this->enqueue_assets();

		$allowed_styles = array( 'dropdown', 'dropdown_minimal', 'dropdown_card', 'segmented', 'underline_tabs', 'inline', 'pill_chips', 'compact_code', 'slash_links', 'flags' );
		$raw_style      = (string) ( $args['style'] ?? $this->settings->get( 'switcher_style', 'dropdown' ) );
		$style          = in_array( $raw_style, $allowed_styles, true ) ? $raw_style : 'dropdown';

		$allowed_themes = array( 'clean_light', 'midnight_dark', 'obsidian_gold', 'glassmorphism', 'glass_dark', 'teal_brand', 'ocean_blue', 'emerald_mint', 'warm_editorial', 'royal_indigo' );
		$raw_theme      = (string) ( $args['theme'] ?? $this->settings->get( 'switcher_theme', 'clean_light' ) );
		$theme          = in_array( $raw_theme, $allowed_themes, true ) ? $raw_theme : 'clean_light';

		$show_flags    = ! isset( $args['show_flags'] ) || (bool) $args['show_flags'];
		$show_native   = ! isset( $args['show_native'] ) || (bool) $args['show_native'];
		$extra_class   = isset( $args['extra_class'] ) ? ' ' . esc_attr( (string) $args['extra_class'] ) : '';
		$raw_source    = strtolower( (string) ( $args['source'] ?? 'switcher' ) );
		$clean_source  = function_exists( 'sanitize_key' )
			? sanitize_key( $raw_source )
			: ( preg_replace( '/[^a-z0-9_\-]/', '', $raw_source ) ?? 'switcher' );
		$switch_source = str_contains( $extra_class, 'mlbs-floating' )
			? 'floating'
			: ( '' !== $clean_source ? $clean_source : 'switcher' );
		$variant_cls   = ' mlbs-style-' . esc_attr( $style ) . ' mlbs-theme-' . esc_attr( $theme ) . $extra_class;

		$current = $items[0];
		foreach ( $items as $item ) {
			if ( ! empty( $item['active'] ) ) {
				$current = $item;
				break;
			}
		}
		$active_locale = (string) ( $current['locale'] ?? $this->router->get_current_locale() );

		if ( in_array( $style, array( 'inline', 'segmented', 'underline_tabs', 'pill_chips', 'compact_code', 'slash_links', 'flags' ), true ) ) {
			$li = '';
			foreach ( $items as $item ) {
				$active_cls = $item['active'] ? ' is-active' : '';
				$loc_name   = Settings::get_localized_language_name( (string) $item['locale'], $active_locale );
				if ( 'flags' === $style ) {
					$label = '';
				} elseif ( 'compact_code' === $style || 'slash_links' === $style ) {
					$label = strtoupper( $item['code'] );
				} else {
					$label = $show_native ? $loc_name : strtoupper( $item['code'] );
				}
				$flag_html = ( ( $show_flags && 'slash_links' !== $style ) || 'flags' === $style ) ? $this->flag_img( $item['flag'] ) : '';
				$aria_cur  = $item['active'] ? ' aria-current="page"' : '';

				$li .= sprintf(
					'<li><a class="mlbs-switcher-link%s" href="%s" hreflang="%s" lang="%s" data-mlbs-locale="%s" data-mlbs-source="%s"%s title="%s">%s%s</a></li>',
					$active_cls,
					esc_url( $item['url'] ),
					esc_attr( $item['hreflang'] ),
					esc_attr( $item['hreflang'] ),
					esc_attr( (string) $item['locale'] ),
					esc_attr( $switch_source ),
					$aria_cur,
					esc_attr( $loc_name ),
					$flag_html,
					'' !== $label ? '<span>' . esc_html( $label ) . '</span>' : ''
				);
			}

			return sprintf(
				'<nav class="mlbs-switcher%s" aria-label="%s"><ul class="mlbs-switcher-inline">%s</ul></nav>',
				$variant_cls,
				esc_attr( __( 'Language Switcher', 'multibasa' ) ),
				$li
			);
		}

		// Dropdown variants (`dropdown`, `dropdown_minimal`, `dropdown_card`).
		$cur_name  = Settings::get_localized_language_name( (string) $current['locale'], $active_locale );
		$cur_label = $show_native ? $cur_name : strtoupper( $current['code'] );
		$cur_flag  = $show_flags ? $this->flag_img( $current['flag'] ) : '';
		$code_chip = 'dropdown_card' === $style ? '<span class="mlbs-code-badge">' . esc_html( strtoupper( $current['code'] ) ) . '</span>' : '';
		$chevron   = '<svg class="mlbs-chevron" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M4 6L8 10L12 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		$menu_li = '';
		foreach ( $items as $item ) {
			$active_cls = $item['active'] ? ' is-active' : '';
			$loc_name   = Settings::get_localized_language_name( (string) $item['locale'], $active_locale );
			$label      = $show_native ? $loc_name : strtoupper( $item['code'] );
			$flag_html  = $show_flags ? $this->flag_img( $item['flag'] ) : '';
			$aria_cur   = $item['active'] ? ' aria-current="page"' : '';

			$menu_li .= sprintf(
				'<li><a class="mlbs-switcher-link%s" href="%s" hreflang="%s" lang="%s" data-mlbs-locale="%s" data-mlbs-source="%s"%s>%s<span>%s</span></a></li>',
				$active_cls,
				esc_url( $item['url'] ),
				esc_attr( $item['hreflang'] ),
				esc_attr( $item['hreflang'] ),
				esc_attr( (string) $item['locale'] ),
				esc_attr( $switch_source ),
				$aria_cur,
				$flag_html,
				esc_html( $label )
			);
		}

		return sprintf(
			'<nav class="mlbs-switcher%s" aria-label="%s"><button type="button" class="mlbs-switcher-btn" aria-expanded="false">%s%s<span>%s</span>%s</button><ul class="mlbs-switcher-menu">%s</ul></nav>',
			$variant_cls,
			esc_attr( __( 'Language Switcher', 'multibasa' ) ),
			$cur_flag,
			$code_chip,
			esc_html( $cur_label ),
			$chevron,
			$menu_li
		);
	}

	/**
	 * Enqueue zero-jQuery switcher CSS & JS strictly when switcher renders.
	 */
	private function enqueue_assets(): void {
		if ( $this->assets_enqueued || ! function_exists( 'wp_enqueue_style' ) || ! defined( 'MLBS_URL' ) ) {
			return;
		}
		$this->assets_enqueued = true;
		$ver                   = defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0';

		wp_enqueue_style( 'mlbs-switcher', MLBS_URL . 'assets/frontend/switcher.css', array(), $ver );
		wp_enqueue_script( 'mlbs-switcher', MLBS_URL . 'assets/frontend/switcher.js', array(), $ver, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	/**
	 * Render bundled local SVG flag `<img>` tag (zero external CDN requests).
	 */
	private function flag_img( string $flag_code ): string {
		$safe = preg_replace( '/[^a-z-]/', '', strtolower( $flag_code ) ) ?? 'id';
		$safe = trim( $safe, '-' );
		if ( '' === $safe ) {
			$safe = 'id';
		}
		if ( defined( 'MLBS_DIR' ) && ! file_exists( MLBS_DIR . 'assets/flags/' . $safe . '.svg' ) ) {
			$safe = file_exists( MLBS_DIR . 'assets/flags/un.svg' ) ? 'un' : 'id';
		}
		$base = defined( 'MLBS_URL' ) ? MLBS_URL : '';
		return sprintf(
			'<img class="mlbs-flag" src="%s" alt="" width="18" height="12" aria-hidden="true" loading="lazy" />',
			esc_url( $base . 'assets/flags/' . $safe . '.svg' )
		);
	}
}
