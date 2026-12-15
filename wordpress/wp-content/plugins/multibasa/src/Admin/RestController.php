<?php
/**
 * Authenticated WordPress REST API Controller (/wp-json/multibasa/v1/*).
 *
 * Security: Every endpoint defines explicit `permission_callback` (manage_options or
 * edit_post), strict input sanitization, and never exposes raw BYOK API keys.
 *
 * @package MultiBasa\Admin
 */

declare(strict_types=1);

namespace MultiBasa\Admin;

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;
use MultiBasa\Engine\HtmlTokenizer;
use MultiBasa\Frontend\OutputFilter;
use MultiBasa\Frontend\SlugRouter;
use MultiBasa\Integrations\ContentTranslator;
use MultiBasa\Integrations\GettextTranslator;
use MultiBasa\Integrations\SeoTranslator;
use MultiBasa\Providers\ProviderException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class RestController {

	public const NAMESPACE = 'multibasa/v1';

	private const MEDIA_DEFAULT_PER_PAGE = 24;
	private const MEDIA_MAX_PER_PAGE     = 48;
	private const MEDIA_MAX_PAGE         = 1000;
	private const MEDIA_MAX_BATCHES      = 25;

	/**
	 * Strictly allowlisted raster image MIME types for Live Editor Media Picker & Uploads.
	 *
	 * @var array<int, string>
	 */
	private const ALLOWED_MEDIA_MIME_TYPES = array(
		'image/jpeg',
		'image/png',
		'image/webp',
		'image/gif',
		'image/avif',
	);

	private Plugin $plugin;

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	public function register_hooks(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		$admin_perm     = array( $this, 'can_manage' );
		$translate_perm = array( $this, 'can_translate' );

		// Dashboard & Overview stats.
		register_rest_route(
			self::NAMESPACE,
			'/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => $translate_perm,
			)
		);

		// Settings + Export/Import + Cache Purge.
		register_rest_route(
			self::NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => $translate_perm,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => $admin_perm,
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/settings/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'import_settings' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/cache/purge',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'purge_cache' ),
				'permission_callback' => $admin_perm,
			)
		);

		// BYOK AI Providers (encrypted save + test connection).
		register_rest_route(
			self::NAMESPACE,
			'/providers/key',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_provider_key' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/providers/test',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'test_provider' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Posts / CPT / WooCommerce / Taxonomies / Site Identity listing & translation.
		register_rest_route(
			self::NAMESPACE,
			'/posts',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_posts' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/taxonomies',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_taxonomies_and_site' ),
				'permission_callback' => $translate_perm,
			)
		);

		// Menus & Media management.
		register_rest_route(
			self::NAMESPACE,
			'/menus-media',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_menus_and_media' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/menus-media/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_menu_media' ),
				'permission_callback' => array( $this, 'can_edit_menu_or_media' ),
			)
		);

		// Admin Visual Strings Manager (list, inline edit, delete visual_string rows — strict object-level RBAC).
		register_rest_route(
			self::NAMESPACE,
			'/visual-strings',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_visual_strings' ),
				'permission_callback' => array( $this, 'can_list_visual_strings' ),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/visual-strings/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_visual_string' ),
				'permission_callback' => array( $this, 'can_edit_visual_string' ),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/visual-strings/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'delete_visual_string' ),
				'permission_callback' => array( $this, 'can_delete_visual_string' ),
			)
		);

		// Translation Export & Import (JSON, CSV, XLIFF 1.2) — Administrator only.
		register_rest_route(
			self::NAMESPACE,
			'/translations/export',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'export_translations' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/translations/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'import_translations' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/site',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'translate_site_and_widgets' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/site/manual',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_manual_site_identity' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/item',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_item_translations' ),
					'permission_callback' => array( $this, 'can_access_requested_item' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_item_translations' ),
					'permission_callback' => array( $this, 'can_access_requested_item' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/post',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'translate_single_post' ),
				'permission_callback' => array( $this, 'can_ai_translate_requested_post' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/post/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_post_translations' ),
				'permission_callback' => array( $this, 'can_edit_requested_post' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/post/(?P<id>\d+)/manual',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_manual_post_translation' ),
				'permission_callback' => array( $this, 'can_edit_requested_post' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/post/(?P<id>\d+)/exclude',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_post_exclusion' ),
				'permission_callback' => array( $this, 'can_exclude_requested_post' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/site-inventory',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_site_inventory' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/translate/item/ai',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'translate_item_ai' ),
				'permission_callback' => array( $this, 'can_access_requested_item' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/slugs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_slugs' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/slugs/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_slug' ),
				'permission_callback' => array( $this, 'can_ai_translate_requested_post' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/seo-meta',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_seo_meta' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/seo-meta/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_seo_meta' ),
				'permission_callback' => array( $this, 'can_ai_translate_requested_post' ),
			)
		);

		// Live Visual Page Translator (Frontend Builder).
		register_rest_route(
			self::NAMESPACE,
			'/live-editor/context',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_live_editor_context' ),
				'permission_callback' => array( $this, 'can_view_live_editor_context' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/live-editor/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_live_editor_item' ),
				'permission_callback' => array( $this, 'can_save_live_editor_item' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/live-editor/translate-string',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'translate_live_editor_string' ),
				'permission_callback' => array( $this, 'can_use_live_editor' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/live-editor/lock-term',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'lock_live_editor_term' ),
				'permission_callback' => array( $this, 'can_lock_live_editor_term' ),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/live-editor/media',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_live_editor_media' ),
					'permission_callback' => array( $this, 'can_list_live_editor_media' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'upload_live_editor_media' ),
					'permission_callback' => array( $this, 'can_upload_live_editor_media' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/system/flush-permalinks',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'flush_permalinks' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Glossary CRUD + CSV Import/Export (read-only for translators; site-wide writes strictly manage_options).
		register_rest_route(
			self::NAMESPACE,
			'/glossary',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_glossary' ),
					'permission_callback' => $translate_perm,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_glossary_term' ),
					'permission_callback' => $admin_perm,
				),
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/glossary/(?P<id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'delete_glossary_term' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/glossary/export-csv',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'export_glossary_csv' ),
				'permission_callback' => $translate_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/glossary/import-csv',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'import_glossary_csv' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Theme, Plugin & WP Core Gettext (.po / .mo / .json) Editor — strictly Administrator (`manage_options`) only.
		register_rest_route(
			self::NAMESPACE,
			'/gettext/domains',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_gettext_domains' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/gettext/strings',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_gettext_strings' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/gettext/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_gettext_strings' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/gettext/ai-batch',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'start_gettext_ai_batch' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/gettext/install-core-packs',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'install_core_language_packs' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/gettext/storage/check',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'check_gettext_storage' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/admin-texts',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_admin_texts' ),
				'permission_callback' => array( $this, 'can_read_admin_texts' ),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/admin-texts/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_admin_text' ),
				'permission_callback' => array( $this, 'can_write_admin_texts' ),
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/admin-texts/ai',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'ai_translate_admin_texts' ),
				'permission_callback' => array( $this, 'can_write_admin_texts' ),
			)
		);

		// Allow companion add-on plugins to register additional REST routes cleanly.
		do_action( 'multibasa_register_rest_routes', self::NAMESPACE, $admin_perm, $translate_perm, $this );
	}

	public function can_manage(): bool {
		return Roles::can_manage();
	}

	public function can_translate(): bool {
		return Roles::can_translate();
	}

	/**
	 * Dedicated GET permission callback for theme/plugin admin-texts (Administrator only).
	 */
	public function can_read_admin_texts(): bool {
		return Roles::can_manage();
	}

	/**
	 * Dedicated POST permission callback for theme/plugin admin-texts writes/AI (Administrator only).
	 */
	public function can_write_admin_texts(): bool {
		return Roles::can_manage();
	}

	/**
	 * Resolve requested post ID identically for permission callbacks and REST handlers
	 * across `/translate/post` and `/translate/post/(?P<id>\d+)/*`.
	 */
	private function resolve_post_id( \WP_REST_Request $request ): int {
		$url_params = $request->get_url_params();
		if ( isset( $url_params['id'] ) && absint( $url_params['id'] ) > 0 ) {
			return absint( $url_params['id'] );
		}
		$body = $request->get_json_params();
		if ( is_array( $body ) && isset( $body['post_id'] ) && absint( $body['post_id'] ) > 0 ) {
			return absint( $body['post_id'] );
		}
		$param_post_id = absint( $request->get_param( 'post_id' ) );
		if ( $param_post_id > 0 ) {
			return $param_post_id;
		}
		return absint( $request->get_param( 'id' ) );
	}

	/**
	 * Resolve requested item kind and identifier identically across permission checks and handlers for `/translate/item`.
	 *
	 * @return array{kind: string, raw_id: string}
	 */
	private function resolve_item_params( \WP_REST_Request $request ): array {
		$body   = $request->get_json_params();
		$kind   = sanitize_key( (string) $request->get_param( 'kind' ) );
		$raw_id = trim( (string) $request->get_param( 'id' ) );
		if ( '' === $kind && is_array( $body ) ) {
			$kind = sanitize_key( (string) ( $body['item_kind'] ?? '' ) );
		}
		if ( '' === $raw_id && is_array( $body ) ) {
			$raw_id = trim( (string) ( $body['item_id'] ?? '' ) );
		}
		return array(
			'kind'   => $kind,
			'raw_id' => $raw_id,
		);
	}

	public function can_edit_requested_post( \WP_REST_Request $request ): bool {
		$post_id = $this->resolve_post_id( $request );
		if ( $post_id <= 0 ) {
			return false;
		}
		return Roles::can_translate_post( $post_id );
	}

	/**
	 * Permission callback for `POST /translate/post` (external billed BYOK AI call).
	 * Requires explicit translation capability (`manage_options` or `mlbs_translate_content`) AND object-level post access.
	 */
	public function can_ai_translate_requested_post( \WP_REST_Request $request ): bool {
		if ( ! Roles::can_translate() ) {
			return false;
		}
		return $this->can_edit_requested_post( $request );
	}

	/**
	 * Permission callback for `POST /translate/post/{id}/exclude` (mutates `wp_postmeta`).
	 * Requires `manage_options` or WordPress `edit_post` on the target post, plus viewable post checks.
	 */
	public function can_exclude_requested_post( \WP_REST_Request $request ): bool {
		$post_id = $this->resolve_post_id( $request );
		if ( $post_id <= 0 ) {
			return false;
		}
		if ( ! Roles::can_manage() && ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}
		return Roles::can_translate_post( $post_id );
	}

	public function can_access_requested_item( \WP_REST_Request $request ): bool {
		if ( ! Roles::can_translate() ) {
			return false;
		}
		$resolved = $this->resolve_item_params( $request );
		$kind     = $resolved['kind'];
		$raw_id   = $resolved['raw_id'];

		if ( '' === $kind || '' === $raw_id ) {
			return false;
		}

		if ( 'term' === $kind ) {
			return Roles::can_translate_term( absint( $raw_id ) );
		}
		if ( 'comment' === $kind ) {
			return Roles::can_translate_comment( absint( $raw_id ) );
		}
		if ( 'user' === $kind ) {
			return Roles::can_translate_user( absint( $raw_id ) );
		}
		if ( 'archive' === $kind ) {
			$pto = get_post_type_object( sanitize_key( $raw_id ) );
			return is_object( $pto ) && is_post_type_viewable( $pto );
		}

		return false;
	}

	/**
	 * Object-level access guard for a WordPress navigation menu item (`nav_menu_item`).
	 * Blocks menu items pointing to private/draft/inaccessible posts or private taxonomy terms.
	 */
	private function can_access_nav_menu_item( \WP_Post $item ): bool {
		$id = (int) $item->ID;
		if ( $id <= 0 || 'nav_menu_item' !== $item->post_type || 'publish' !== $item->post_status ) {
			return false;
		}
		if ( '#mlbs-language-switcher' === (string) get_post_meta( $id, '_menu_item_url', true ) ) {
			return false;
		}
		$obj_type = (string) get_post_meta( $id, '_menu_item_type', true );
		$obj_id   = (int) get_post_meta( $id, '_menu_item_object_id', true );
		if ( 'post_type' === $obj_type ) {
			return $obj_id > 0 && Roles::can_translate_post( $obj_id );
		}
		if ( 'taxonomy' === $obj_type ) {
			return $obj_id > 0 && Roles::can_translate_term( $obj_id );
		}
		if ( 'post_type_archive' === $obj_type ) {
			$pt_slug = sanitize_key( (string) get_post_meta( $id, '_menu_item_object', true ) );
			$pto     = '' !== $pt_slug ? get_post_type_object( $pt_slug ) : null;
			return is_object( $pto ) && is_post_type_viewable( $pto ) && Roles::can_translate();
		}
		if ( 'custom' === $obj_type ) {
			return Roles::can_translate();
		}
		return Roles::can_manage();
	}

	public function can_edit_menu_or_media( \WP_REST_Request $request ): bool {
		if ( ! Roles::can_translate() ) {
			return false;
		}
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return false;
		}
		$kind = sanitize_key( (string) ( $body['kind'] ?? 'menu' ) );
		$id   = absint( $body['id'] ?? 0 );
		$post = $id > 0 ? get_post( $id ) : null;
		if ( ! ( $post instanceof \WP_Post ) ) {
			return false;
		}

		if ( 'menu' === $kind ) {
			return $this->can_access_nav_menu_item( $post );
		}

		if ( 'attachment' !== $post->post_type ) {
			return false;
		}
		return $this->can_read_live_editor_attachment( $post ) && Roles::can_translate_post( $id );
	}

	public function get_stats(): \WP_REST_Response {
		$settings        = $this->plugin->settings()->all();
		$keys            = $this->plugin->crypto()->get_masked_status();
		$trans           = $this->plugin->translations()->get_stats();
		$usage           = $this->plugin->logs()->get_summary( 30 );
		$catalog         = Settings::locale_catalog();
		$active_provider = (string) ( $settings['provider'] ?? 'gemini' );
		$provider_models = is_array( $settings['provider_models'] ?? null ) ? $settings['provider_models'] : array();
		$active_model    = (string) ( $provider_models[ $active_provider ] ?? '' );

		// Accurately check whether the ACTIVE provider is configured (not just any dormant key).
		$has_active_key = 'libretranslate' === $active_provider
			? '' !== trim( (string) ( $settings['libretranslate_url'] ?? '' ) )
			: ! empty( $keys[ $active_provider ]['has_key'] );

		$targets    = array_values( (array) ( $settings['target_locales'] ?? array() ) );
		$can_manage = Roles::can_manage();

		// Compute unified full-site translation coverage across ALL MultiBasa scopes (posts/products/CPTs,
		// template blocks, URL slugs, SEO meta, taxonomies, menus/media, site/widgets, community, admin_texts, gettext).
		$coverage_data  = $this->collect_site_coverage_and_inventory( false, false, $can_manage );
		$site_coverage  = $coverage_data['site_coverage'];
		$outdated_total = (int) ( $site_coverage['outdated_units'] ?? 0 );
		$per_loc_site   = $coverage_data['per_locale_summary'];
		$manual_by_loc  = $coverage_data['manual_by_locale'];
		$total_posts    = count( $coverage_data['post_ids'] ) + count( $coverage_data['product_ids'] );

		$home_raw          = (string) get_option( 'home', home_url( '/' ) );
		$language_coverage = array();
		foreach ( $targets as $tloc ) {
			$loc_str    = (string) $tloc;
			$fallback_c = strtolower( explode( '_', str_replace( '-', '_', $loc_str ) )[0] );
			$meta       = $catalog[ $loc_str ] ?? array(
				'code'   => $fallback_c,
				'native' => $loc_str,
				'flag'   => 'un',
			);
			$loc_url    = $this->plugin->router()->get_url_for_locale( trailingslashit( $home_raw ), $loc_str );
			$loc_sum    = $per_loc_site[ $loc_str ] ?? array();
			$tr_posts   = (int) ( $loc_sum['translated_posts'] ?? 0 );
			$out_posts  = (int) ( $loc_sum['outdated_posts'] ?? 0 );
			$post_pct   = $total_posts > 0 ? self::compute_honest_percent( $tr_posts, $total_posts ) : 100;
			$site_tot   = (int) ( $loc_sum['total_units'] ?? 0 );
			$site_tr    = (int) ( $loc_sum['translated_units'] ?? 0 );
			$site_rem   = (int) ( $loc_sum['remaining_units'] ?? 0 );
			$site_out   = (int) ( $loc_sum['outdated_units'] ?? 0 );
			$site_pct   = (int) ( $loc_sum['percent'] ?? 0 );

			$language_coverage[] = array(
				'locale'           => $loc_str,
				'code'             => (string) ( $meta['code'] ?? $fallback_c ),
				'native'           => (string) ( $meta['native'] ?? $loc_str ),
				'flag'             => (string) ( $meta['flag'] ?? 'en' ),
				'url'              => esc_url_raw( $loc_url ),
				'live_editor_url'  => esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', $loc_url ) ),
				'total_posts'      => $total_posts,
				'translated_posts' => $tr_posts,
				'outdated_posts'   => $out_posts,
				'post_percent'     => $post_pct,
				'site_total'       => $site_tot,
				'site_translated'  => $site_tr,
				'site_remaining'   => $site_rem,
				'site_outdated'    => $site_out,
				'manual_entries'   => (int) ( $manual_by_loc[ $loc_str ] ?? 0 ),
				'total_entries'    => (int) ( $trans['by_locale'][ $loc_str ] ?? 0 ),
				'percent'          => $site_pct,
			);
		}

		$recent_logs = array();
		if ( $can_manage ) {
			// Recent API logs & diagnostics (10 latest entries — never contains API keys; Administrator only).
			$raw_logs = $this->plugin->logs()->list_recent( 10 );
			foreach ( $raw_logs as $lg ) {
				$ts            = strtotime( (string) ( $lg['created_at'] ?? '' ) . ' UTC' );
				$recent_logs[] = array(
					'id'            => (int) ( $lg['id'] ?? 0 ),
					'provider'      => (string) ( $lg['provider'] ?? '' ),
					'action'        => (string) ( $lg['action'] ?? '' ),
					'target_locale' => (string) ( $lg['target_locale'] ?? '' ),
					'chars_in'      => (int) ( $lg['chars_in'] ?? 0 ),
					'status'        => (string) ( $lg['status'] ?? 'ok' ),
					'message'       => (string) ( $lg['message'] ?? '' ),
					'created_at'    => $ts ? wp_date( 'Y-m-d H:i', $ts ) : (string) ( $lg['created_at'] ?? '' ),
				);
			}
		}

		// System health & readiness diagnostics.
		$permalink_struct = (string) get_option( 'permalink_structure', '' );
		$url_mode         = (string) ( $settings['url_mode'] ?? 'subdirectory' );
		$permalink_ok     = 'query' === $url_mode || '' !== trim( $permalink_struct );

		$installed_core       = $this->plugin->gettext()->get_installed_core_locales();
		$non_en_targets       = array_values( array_filter( $targets, static fn( string $l ): bool => 'en_US' !== $l ) );
		$core_packs_installed = 0;
		foreach ( $non_en_targets as $nl ) {
			if ( in_array( $nl, $installed_core, true ) ) {
				++$core_packs_installed;
			}
		}

		$first_live_url = ! empty( $language_coverage[0]['live_editor_url'] )
			? (string) $language_coverage[0]['live_editor_url']
			: esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', trailingslashit( $home_raw ) ) );

		$system_health = array(
			'provider'             => $active_provider,
			'model'                => $active_model,
			'has_active_key'       => $has_active_key,
			'url_mode'             => $url_mode,
			'permalink_ok'         => $permalink_ok,
			'wp_cron_disabled'     => $can_manage && defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
			'core_packs_installed' => $core_packs_installed,
			'core_packs_needed'    => count( $non_en_targets ),
			'php_version'          => $can_manage ? PHP_VERSION : '',
			'wp_version'           => $can_manage && function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'version' ) : '',
			'home_live_editor_url' => $first_live_url,
		);

		$onboarding = array(
			'dismissed'        => ! empty( $settings['onboarding_dismissed'] ),
			'step_languages'   => ! empty( $targets ),
			'step_provider'    => $has_active_key,
			'step_translation' => $trans['total_entries'] > 0,
		);

		$compat_summary                    = $this->plugin->compat()->summary();
		$compat_summary['language_config'] = $this->plugin->lang_config()->summary();

		$stats_payload = array(
			'translations'      => $trans,
			'usage'             => $usage,
			'outdated_total'    => $outdated_total,
			'language_coverage' => $language_coverage,
			'site_coverage'     => $site_coverage,
			'system_health'     => $system_health,
			'compatibility'     => $compat_summary,
			'recent_logs'       => $recent_logs,
			'onboarding'        => $onboarding,
			'review_notice'     => array(
				'dismissed' => ! empty( $settings['review_notice_dismissed'] ),
			),
		);

		return rest_ensure_response( (array) apply_filters( 'multibasa_admin_stats', $stats_payload ) );
	}

	public function get_settings(): \WP_REST_Response {
		$all        = $this->plugin->settings()->all();
		$can_manage = Roles::can_manage();

		if ( ! $can_manage ) {
			$safe_settings = array(
				'source_locale'            => $all['source_locale'] ?? 'id_ID',
				'target_locales'           => $all['target_locales'] ?? array(),
				'url_mode'                 => $all['url_mode'] ?? 'subdirectory',
				'prefix_default_locale'    => ! empty( $all['prefix_default_locale'] ),
				'admin_language'           => $all['admin_language'] ?? 'auto',
				'enable_woocommerce'       => ! empty( $all['enable_woocommerce'] ),
				'enable_wc_locale_pricing' => ! empty( $all['enable_wc_locale_pricing'] ),
				'enable_elementor'         => ! empty( $all['enable_elementor'] ),
				'enable_gettext'           => ! empty( $all['enable_gettext'] ),
				'auto_translate_slugs'     => ! empty( $all['auto_translate_slugs'] ),
				'enable_seo'               => ! empty( $all['enable_seo'] ),
			);
			return rest_ensure_response(
				array(
					'settings'         => (array) apply_filters( 'multibasa_translator_safe_settings', $safe_settings, $all ),
					'keys'             => array(),
					'catalog'          => Settings::locale_catalog(),
					'can_manage'       => false,
					'assignable_roles' => array(),
				)
			);
		}

		return rest_ensure_response(
			array(
				'settings'         => $all,
				'keys'             => $this->plugin->crypto()->get_masked_status(),
				'catalog'          => Settings::locale_catalog(),
				'can_manage'       => true,
				'assignable_roles' => Roles::get_assignable_roles( (array) ( $all['translator_roles'] ?? array() ) ),
				'purge_summary'    => $this->build_purge_summary( $all ),
				'wc_context'       => $this->plugin->woocommerce_pricing()->get_admin_wc_context(),
			)
		);
	}

	public function save_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new \WP_REST_Response( array( 'message' => 'Invalid JSON body.' ), 400 );
		}

		$was_opted_in = ! empty( $this->plugin->settings()->get( 'telemetry_opt_in', false ) );
		$saved        = $this->plugin->settings()->update( $body );
		$is_opted_in  = ! empty( $saved['telemetry_opt_in'] );
		$this->plugin->telemetry()->on_opt_in_changed( $was_opted_in, $is_opted_in );
		$this->plugin->sitemap_engine()->clear_third_party_sitemap_caches();

		return rest_ensure_response(
			array(
				'ok'               => true,
				'settings'         => $saved,
				'assignable_roles' => Roles::get_assignable_roles( (array) ( $saved['translator_roles'] ?? array() ) ),
				'purge_summary'    => $this->build_purge_summary( $saved ),
				'wc_context'       => $this->plugin->woocommerce_pricing()->get_admin_wc_context(),
			)
		);
	}

	public function import_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) || ! is_array( $body['settings'] ?? null ) ) {
			return new \WP_REST_Response( array( 'message' => 'Format JSON pengaturan tidak valid.' ), 400 );
		}

		$import_data = $body['settings'];

		// WordPress.org Guideline #7: never silently enable telemetry or role escalation when importing settings from another site.
		$import_data['telemetry_opt_in'] = ! empty( $this->plugin->settings()->get( 'telemetry_opt_in', false ) );
		$import_data['translator_roles'] = (array) $this->plugin->settings()->get( 'translator_roles', array() );
		$import_data                     = (array) apply_filters( 'multibasa_import_settings_guard', $import_data, $this->plugin->settings()->all() );

		$saved = $this->plugin->settings()->update( $import_data );
		return rest_ensure_response(
			array(
				'ok'            => true,
				'settings'      => $saved,
				'purge_summary' => $this->build_purge_summary( $saved ),
				'wc_context'    => $this->plugin->woocommerce_pricing()->get_admin_wc_context(),
			)
		);
	}

	/**
	 * Build per-language database row and Gettext catalog file summary for selective deletion.
	 *
	 * @param array<string, mixed> $settings Active settings array.
	 * @return array{locales: array<int, array<string, mixed>>}
	 */
	private function build_purge_summary( array $settings ): array {
		$source_locale  = (string) ( $settings['source_locale'] ?? 'id_ID' );
		$target_locales = array_values( array_filter( array_map( 'strval', (array) ( $settings['target_locales'] ?? array() ) ) ) );
		$db_stats       = $this->plugin->translations()->get_purge_locale_stats();
		$catalog_counts = $this->plugin->gettext()->get_catalog_counts_by_locale();
		$locale_catalog = Settings::locale_catalog();

		$ordered_locales = array();
		foreach ( $target_locales as $loc ) {
			$safe = preg_replace( '/[^a-zA-Z0-9_-]/', '', $loc ) ?? '';
			if ( '' !== $safe && $safe !== $source_locale ) {
				$ordered_locales[ $safe ] = true;
			}
		}
		foreach ( array_keys( $db_stats ) as $loc ) {
			$safe = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $loc ) ?? '';
			if ( '' !== $safe && $safe !== $source_locale ) {
				$ordered_locales[ $safe ] = true;
			}
		}
		foreach ( array_keys( $catalog_counts ) as $loc ) {
			$safe = preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) $loc ) ?? '';
			if ( '' !== $safe && $safe !== $source_locale ) {
				$ordered_locales[ $safe ] = true;
			}
		}

		$items = array();
		foreach ( array_keys( $ordered_locales ) as $loc ) {
			$meta = $locale_catalog[ $loc ] ?? array();
			$db   = $db_stats[ $loc ] ?? array();

			$items[] = array(
				'locale'        => $loc,
				'name'          => (string) ( $meta['name'] ?? $loc ),
				'native'        => (string) ( $meta['native'] ?? $loc ),
				'code'          => (string) ( $meta['code'] ?? strtolower( substr( $loc, 0, 2 ) ) ),
				'flag'          => (string) ( $meta['flag'] ?? 'un' ),
				'rtl'           => ! empty( $meta['rtl'] ),
				'is_active'     => in_array( $loc, $target_locales, true ),
				'db_total'      => (int) ( $db['total'] ?? 0 ),
				'db_ai'         => (int) ( $db['ai'] ?? 0 ),
				'db_manual'     => (int) ( $db['manual'] ?? 0 ),
				'gettext_files' => (int) ( $catalog_counts[ $loc ] ?? 0 ),
			);
		}

		return array(
			'locales' => $items,
		);
	}

	public function purge_cache( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! Roles::can_manage() ) {
			return new \WP_REST_Response( array( 'message' => 'Forbidden.' ), 403 );
		}

		$body            = $request->get_json_params();
		$body            = is_array( $body ) ? $body : array();
		$include_manual  = ! empty( $body['include_manual'] );
		$include_gettext = ! empty( $body['include_gettext'] );
		$clean_locales   = array();

		if ( array_key_exists( 'locales', $body ) ) {
			if ( ! is_array( $body['locales'] ) ) {
				return new \WP_REST_Response( array( 'message' => 'Parameter locales harus berupa array.' ), 400 );
			}
			foreach ( $body['locales'] as $raw_loc ) {
				if ( ! is_scalar( $raw_loc ) ) {
					continue;
				}
				$loc = substr( preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $raw_loc ) ) ?? '', 0, 32 );
				if ( '' !== $loc ) {
					$clean_locales[ $loc ] = $loc;
				}
			}
			$clean_locales = array_values( $clean_locales );
			if ( empty( $clean_locales ) ) {
				return new \WP_REST_Response( array( 'message' => 'Pilih minimal satu bahasa yang ingin dihapus.' ), 400 );
			}
		}

		$deleted_db      = $this->plugin->translations()->purge( $include_manual, $clean_locales );
		$deleted_gettext = $include_gettext ? $this->plugin->gettext()->purge_catalogs( $clean_locales ) : 0;

		do_action( 'multibasa_after_purge_translations', $clean_locales, $include_manual, $include_gettext );

		return rest_ensure_response(
			array(
				'ok'              => true,
				'deleted'         => $deleted_db,
				'deleted_db'      => $deleted_db,
				'deleted_gettext' => $deleted_gettext,
				'locales'         => $clean_locales,
				'purge_summary'   => $this->build_purge_summary( $this->plugin->settings()->all() ),
			)
		);
	}

	public function save_provider_key( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$provider = sanitize_key( (string) ( $body['provider'] ?? '' ) );
		$api_key  = (string) ( $body['api_key'] ?? '' );

		if ( ! $this->plugin->crypto()->save_provider_key( $provider, $api_key ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Provider tidak valid.' ), 400 );
		}

		return rest_ensure_response(
			array(
				'ok'   => true,
				'keys' => $this->plugin->crypto()->get_masked_status(),
			)
		);
	}

	public function test_provider( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$provider = sanitize_key( (string) ( $body['provider'] ?? '' ) );
		$adapter  = $this->plugin->provider_factory()->make( '' !== $provider ? $provider : null );
		$result   = $adapter->test_connection();

		$this->plugin->logs()->record(
			$adapter->get_id(),
			'test_connection',
			'',
			0,
			0,
			! empty( $result['ok'] ) ? 'ok' : 'error',
			(string) ( $result['message'] ?? '' )
		);

		return rest_ensure_response( $result );
	}

	public function list_posts( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_type     = trim( (string) ( $request->get_param( 'post_type' ) ?: 'post' ) );
		$allowed      = ContentTranslator::get_public_post_types();
		$taxonomies   = ContentTranslator::get_public_taxonomies();
		$search       = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );
		$page         = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page     = 25;
		$trans_status = sanitize_key( (string) ( $request->get_param( 'trans_status' ) ?: 'all' ) );
		$filter_loc   = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );

		// Support WordPress non-post content types directly inside the Content dropdown:
		// 1) Taxonomies (`tax:category`, `tax:post_tag`, custom)
		// 2) Approved Comments (`comments`)
		// 3) Users / Author Profiles (`users`)
		// 4) Post Type Archives (`archives`)
		if ( str_starts_with( $raw_type, 'tax:' ) || in_array( $raw_type, array( 'comments', 'users', 'archives' ), true ) ) {
			return $this->list_non_post_content( $raw_type, $search, $page, $per_page, $trans_status, $filter_loc, $allowed, $taxonomies );
		}

		$post_type = sanitize_key( $raw_type );
		if ( ! in_array( $post_type, $allowed, true ) ) {
			$post_type = 'post';
		}

		// Enforce target post type capabilities so delegated translators only query accessible statuses.
		$pto              = get_post_type_object( $post_type );
		$edit_others_cap  = is_object( $pto ) && ! empty( $pto->cap->edit_others_posts ) ? (string) $pto->cap->edit_others_posts : 'edit_others_posts';
		$read_private_cap = is_object( $pto ) && ! empty( $pto->cap->read_private_posts ) ? (string) $pto->cap->read_private_posts : 'read_private_posts';
		$can_edit_others  = current_user_can( $edit_others_cap );
		$can_read_private = current_user_can( $read_private_cap );
		$query_statuses   = array( 'publish' );
		if ( $can_edit_others ) {
			$query_statuses[] = 'draft';
		}
		if ( $can_read_private ) {
			$query_statuses[] = 'private';
		}
		$items                = array();
		$skipped_unauthorized = 0;

		if ( 'all' !== $trans_status ) {
			// Scan in bounded batches (up to 2,000 posts) when filtering by translation status so medium/large sites
			// are not silently truncated at 250 items while keeping memory bounded.
			$batch_size = 250;
			$max_scan   = 2000;
			$scanned    = 0;
			$batch_page = 1;

			while ( $scanned < $max_scan ) {
				$batch_args = array(
					'post_type'      => $post_type,
					'post_status'    => $query_statuses,
					's'              => $search,
					'orderby'        => array(
						'modified' => 'DESC',
						'ID'       => 'DESC',
					),
					'posts_per_page' => $batch_size,
					'paged'          => $batch_page,
					'no_found_rows'  => true,
				);
				if ( ! $can_edit_others ) {
					$batch_args['has_password'] = false;
				}
				$batch_args  = (array) apply_filters( 'multibasa_list_posts_query_args', $batch_args, $post_type, $request );
				$batch_query = new \WP_Query( $batch_args );
				$batch_posts = is_array( $batch_query->posts ) ? $batch_query->posts : array();
				if ( empty( $batch_posts ) ) {
					break;
				}

				foreach ( $batch_posts as $post ) {
					++$scanned;
					if ( ! ( $post instanceof \WP_Post ) ) {
						continue;
					}
					if ( ! Roles::can_translate_post( (int) $post->ID ) ) {
						++$skipped_unauthorized;
						continue;
					}
					$locales_map = $this->plugin->content()->get_post_status_map( (int) $post->ID );
					if ( '' !== $filter_loc ) {
						$cur_st = (string) ( $locales_map[ $filter_loc ]['status'] ?? 'untranslated' );
						if ( $cur_st !== $trans_status ) {
							continue;
						}
					}

					$permalink = get_permalink( (int) $post->ID );
					$item      = array(
						'id'              => (int) $post->ID,
						'title'           => (string) $post->post_title,
						'type'            => (string) $post->post_type,
						'status'          => (string) $post->post_status,
						'modified'        => (string) $post->post_modified,
						'edit_link'       => current_user_can( 'edit_post', (int) $post->ID ) ? esc_url_raw( (string) get_edit_post_link( (int) $post->ID, 'raw' ) ) : '',
						'live_editor_url' => ( 'publish' === $post->post_status && is_string( $permalink ) && '' !== $permalink )
							? esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', $permalink ) )
							: '',
						'excluded'        => $this->plugin->router()->is_post_excluded( (int) $post->ID ),
						'locales'         => $locales_map,
					);
					$items[]   = (array) apply_filters( 'multibasa_list_posts_item', $item, $post, $request );
				}

				if ( count( $batch_posts ) < $batch_size ) {
					break;
				}
				++$batch_page;
			}

			$total = count( $items );
			$pages = max( 1, (int) ceil( $total / $per_page ) );
			$page  = min( $page, $pages );
			$items = array_slice( $items, ( $page - 1 ) * $per_page, $per_page );
		} else {
			$query_args = array(
				'post_type'      => $post_type,
				'post_status'    => $query_statuses,
				's'              => $search,
				'orderby'        => array(
					'modified' => 'DESC',
					'ID'       => 'DESC',
				),
				'posts_per_page' => $per_page,
				'paged'          => $page,
			);
			if ( ! $can_edit_others ) {
				$query_args['has_password'] = false;
			}
			$query_args = (array) apply_filters( 'multibasa_list_posts_query_args', $query_args, $post_type, $request );
			$query      = new \WP_Query( $query_args );

			foreach ( $query->posts as $post ) {
				if ( ! ( $post instanceof \WP_Post ) ) {
					continue;
				}
				if ( ! Roles::can_translate_post( (int) $post->ID ) ) {
					++$skipped_unauthorized;
					continue;
				}
				$locales_map = $this->plugin->content()->get_post_status_map( (int) $post->ID );
				$permalink   = get_permalink( (int) $post->ID );
				$item        = array(
					'id'              => (int) $post->ID,
					'title'           => (string) $post->post_title,
					'type'            => (string) $post->post_type,
					'status'          => (string) $post->post_status,
					'modified'        => (string) $post->post_modified,
					'edit_link'       => current_user_can( 'edit_post', (int) $post->ID ) ? esc_url_raw( (string) get_edit_post_link( (int) $post->ID, 'raw' ) ) : '',
					'live_editor_url' => ( 'publish' === $post->post_status && is_string( $permalink ) && '' !== $permalink )
						? esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', $permalink ) )
						: '',
					'excluded'        => $this->plugin->router()->is_post_excluded( (int) $post->ID ),
					'locales'         => $locales_map,
				);
				$items[]     = (array) apply_filters( 'multibasa_list_posts_item', $item, $post, $request );
			}

			$total = max( count( $items ), (int) $query->found_posts - $skipped_unauthorized );
			$pages = max( 1, (int) ceil( max( 1, $total ) / $per_page ) );
		}

		$response = array(
			'items'              => $items,
			'page'               => $page,
			'total'              => $total,
			'pages'              => $pages,
			'post_types'         => $allowed,
			'taxonomies'         => $taxonomies,
			'item_kind'          => 'post',
			'product_categories' => array(),
		);

		return rest_ensure_response( (array) apply_filters( 'multibasa_list_posts_response', $response, $post_type, $request ) );
	}

	/**
	 * Unified list provider for Taxonomies/Tags (`tax:*`), Comments (`comments`), Users (`users`), and Archives (`archives`).
	 *
	 * @param array<int, string>                         $allowed_post_types Public post types.
	 * @param array<int, array{slug: string, label: string}> $taxonomies     Public taxonomies.
	 */
	private function list_non_post_content(
		string $raw_type,
		string $search,
		int $page,
		int $per_page,
		string $trans_status,
		string $filter_loc,
		array $allowed_post_types,
		array $taxonomies
	): \WP_REST_Response {
		$items     = array();
		$item_kind = 'term';

		if ( str_starts_with( $raw_type, 'tax:' ) ) {
			$tax       = sanitize_key( substr( $raw_type, 4 ) );
			$item_kind = 'term';
			$raw_terms = Roles::is_viewable_taxonomy( $tax ) ? get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => false,
					'search'     => $search,
					'number'     => 1000,
				)
			) : array();
			if ( is_array( $raw_terms ) ) {
				foreach ( $raw_terms as $term ) {
					if ( ! ( $term instanceof \WP_Term ) || ! Roles::can_translate_term( (int) $term->term_id ) ) {
						continue;
					}
					$locales_map = $this->plugin->content()->get_term_status_map( $term );
					if ( 'all' !== $trans_status && '' !== $filter_loc && ( $locales_map[ $filter_loc ]['status'] ?? 'untranslated' ) !== $trans_status ) {
						continue;
					}
					$items[] = array(
						'id'        => (int) $term->term_id,
						'title'     => (string) $term->name,
						'subtitle'  => '' !== trim( (string) $term->description ) ? wp_trim_words( wp_strip_all_tags( (string) $term->description ), 12 ) : '',
						'type'      => $tax,
						'status'    => sprintf( '%d konten', (int) $term->count ),
						'item_kind' => 'term',
						'locales'   => $locales_map,
					);
				}
			}
		} elseif ( 'comments' === $raw_type ) {
			$item_kind    = 'comment';
			$raw_comments = get_comments(
				array(
					'status' => 'approve',
					'search' => $search,
					'number' => 1000,
				)
			);
			if ( is_array( $raw_comments ) ) {
				foreach ( $raw_comments as $c ) {
					if ( ! ( $c instanceof \WP_Comment ) || ! Roles::can_translate_comment( (int) $c->comment_ID ) ) {
						continue;
					}
					$locales_map = $this->plugin->content()->get_comment_status_map( $c );
					if ( 'all' !== $trans_status && '' !== $filter_loc && ( $locales_map[ $filter_loc ]['status'] ?? 'untranslated' ) !== $trans_status ) {
						continue;
					}
					$post_title = get_the_title( (int) $c->comment_post_ID );
					$items[]    = array(
						'id'        => (int) $c->comment_ID,
						'title'     => wp_trim_words( wp_strip_all_tags( (string) $c->comment_content ), 16 ),
						'subtitle'  => trim( (string) $c->comment_author . ( '' !== $post_title ? ' · ' . $post_title : '' ) ),
						'type'      => 'review' === $c->comment_type ? 'review' : 'comment',
						'status'    => 'approved',
						'item_kind' => 'comment',
						'locales'   => $locales_map,
					);
				}
			}
		} elseif ( 'users' === $raw_type ) {
			$item_kind      = 'user';
			$can_list_users = current_user_can( 'list_users' );
			$args           = array( 'number' => 1000 );
			if ( ! $can_list_users ) {
				$args['has_published_posts'] = ! empty( $allowed_post_types ) ? $allowed_post_types : array( 'post', 'page' );
			}
			if ( '' !== $search ) {
				$args['search'] = '*' . $search . '*';
				if ( ! $can_list_users ) {
					$args['search_columns'] = array( 'display_name', 'user_nicename' );
				}
			}
			$raw_users = get_users( $args );
			if ( is_array( $raw_users ) ) {
				foreach ( $raw_users as $u ) {
					if ( ! ( $u instanceof \WP_User ) || ! Roles::can_translate_user( (int) $u->ID ) ) {
						continue;
					}
					$locales_map = $this->plugin->content()->get_user_status_map( $u );
					if ( 'all' !== $trans_status && '' !== $filter_loc ) {
						$cur_st = $locales_map[ $filter_loc ]['status'] ?? 'untranslated';
						if ( 'untranslated' === $trans_status ) {
							if ( ! in_array( $cur_st, array( 'untranslated', 'empty' ), true ) ) {
								continue;
							}
						} elseif ( $cur_st !== $trans_status ) {
							continue;
						}
					}
					$bio            = trim( (string) get_user_meta( (int) $u->ID, 'description', true ) );
					$can_list_users = current_user_can( 'list_users' );
					$roles          = $can_list_users && is_array( $u->roles ) ? implode( ', ', $u->roles ) : 'author';
					$display_title  = $can_list_users
						? (string) $u->display_name . ' (' . (string) $u->user_login . ')'
						: (string) $u->display_name;
					$items[]        = array(
						'id'          => (int) $u->ID,
						'title'       => $display_title,
						'subtitle'    => '' !== $bio ? wp_trim_words( wp_strip_all_tags( $bio ), 14 ) : 'Belum ada bio profil',
						'type'        => 'user',
						'status'      => $roles,
						'item_kind'   => 'user',
						'locales'     => $locales_map,
						'has_content' => '' !== $bio,
					);
				}
			}
		} elseif ( 'archives' === $raw_type ) {
			$item_kind = 'archive';
			foreach ( ContentTranslator::get_translatable_archives() as $arch ) {
				if ( '' !== $search && false === stripos( $arch['label'] . ' ' . $arch['slug'], $search ) ) {
					continue;
				}
				$locales_map = $this->plugin->content()->get_archive_status_map( $arch['slug'], $arch['label'] );
				if ( 'all' !== $trans_status && '' !== $filter_loc && ( $locales_map[ $filter_loc ]['status'] ?? 'untranslated' ) !== $trans_status ) {
					continue;
				}
				$items[] = array(
					'id'        => $arch['slug'],
					'title'     => $arch['label'],
					'subtitle'  => '' !== trim( $arch['description'] ) ? wp_trim_words( wp_strip_all_tags( $arch['description'] ), 14 ) : 'Arsip CPT: ' . $arch['slug'],
					'type'      => 'archive',
					'status'    => 'archive',
					'item_kind' => 'archive',
					'locales'   => $locales_map,
				);
			}
		}

		$total = count( $items );
		$pages = max( 1, (int) ceil( $total / $per_page ) );
		$page  = min( $page, $pages );
		$slice = array_slice( $items, ( $page - 1 ) * $per_page, $per_page );

		return rest_ensure_response(
			array(
				'items'              => $slice,
				'page'               => $page,
				'total'              => $total,
				'pages'              => $pages,
				'post_types'         => $allowed_post_types,
				'taxonomies'         => $taxonomies,
				'item_kind'          => $item_kind,
				'product_categories' => array(),
			)
		);
	}

	public function list_taxonomies_and_site( \WP_REST_Request $request ): \WP_REST_Response {
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$tax    = sanitize_key( (string) ( $request->get_param( 'taxonomy' ) ?: 'category' ) );

		$public_tax = get_taxonomies( array( 'public' => true, 'show_ui' => true ), 'names' );
		unset( $public_tax['post_format'] );
		$allowed_tax = array_values( array_filter( $public_tax, static fn( $slug ): bool => Roles::is_viewable_taxonomy( (string) $slug ) ) );
		if ( ! in_array( $tax, $allowed_tax, true ) ) {
			$tax = $allowed_tax[0] ?? 'category';
		}

		$raw_terms = Roles::is_viewable_taxonomy( $tax ) ? get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'number'     => 100,
			)
		) : array();

		$terms = array();
		if ( is_array( $raw_terms ) ) {
			foreach ( $raw_terms as $t ) {
				if ( ! ( $t instanceof \WP_Term ) || ! Roles::can_translate_term( (int) $t->term_id ) ) {
					continue;
				}
				$terms[] = array(
					'id'       => (int) $t->term_id,
					'name'     => (string) $t->name,
					'taxonomy' => (string) $t->taxonomy,
					'count'    => (int) $t->count,
					'locales'  => $this->plugin->content()->get_term_status_map( $t ),
				);
			}
		}

		$can_manage_site = Roles::can_manage();
		$blogname        = $can_manage_site ? (string) get_option( 'blogname', '' ) : '';
		$blogdescription = $can_manage_site ? (string) get_option( 'blogdescription', '' ) : '';
		$site_rows       = ( $can_manage_site && '' !== $locale ) ? $this->plugin->translations()->get_for_object( 'site', 0, $locale ) : array();

		return rest_ensure_response(
			array(
				'taxonomies' => $allowed_tax,
				'taxonomy'   => $tax,
				'terms'      => $terms,
				'site'       => array(
					'source_blogname'        => $blogname,
					'source_blogdescription' => $blogdescription,
					'blogname'               => (string) ( $site_rows['blogname']['translated_text'] ?? '' ),
					'blogdescription'        => (string) ( $site_rows['blogdescription']['translated_text'] ?? '' ),
				),
			)
		);
	}

	public function translate_site_and_widgets( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body         = $request->get_json_params();
		$body             = is_array( $raw_body ) ? $raw_body : array();
		$target_locale    = sanitize_text_field( (string) ( $body['target_locale'] ?? '' ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );

		if ( '' === $target_locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Pilih bahasa target terlebih dahulu.' ), 400 );
		}

		try {
			$count = $this->plugin->content()->translate_site_identity( $target_locale, $overwrite_manual );
			return rest_ensure_response(
				array(
					'ok'         => true,
					'translated' => $count,
					'message'    => sprintf( 'Judul situs, slogan, dan widget (%d elemen) berhasil diterjemahkan.', $count ),
				)
			);
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		} catch ( \Throwable $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				500
			);
		}
	}

	public function save_manual_site_identity( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body      = $request->get_json_params();
		$body          = is_array( $raw_body ) ? $raw_body : array();
		$locale        = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Bahasa target wajib diisi.' ), 400 );
		}

		$pairs = array(
			'blogname'        => array(
				'src' => (string) get_option( 'blogname', '' ),
				'val' => sanitize_text_field( (string) ( $body['blogname'] ?? '' ) ),
			),
			'blogdescription' => array(
				'src' => (string) get_option( 'blogdescription', '' ),
				'val' => sanitize_text_field( (string) ( $body['blogdescription'] ?? '' ) ),
			),
		);

		foreach ( $pairs as $field_key => $item ) {
			if ( '' === trim( $item['src'] ) ) {
				continue;
			}
			if ( '' === trim( $item['val'] ) ) {
				$this->plugin->translations()->delete_field_for_object( 'site', 0, $field_key, $locale );
				continue;
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'site',
					'object_id'       => 0,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => $item['src'],
					'translated_text' => $item['val'],
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
		}

		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * List WordPress Navigation Menu items and Media Library image alt/caption entries for inline translation.
	 */
	public function list_menus_and_media( \WP_REST_Request $request ): \WP_REST_Response {
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );

		// 1. Navigation Menu items across all registered menus (skip MultiBasa switcher placeholder).
		$menus_out = array();
		$wp_menus  = function_exists( 'wp_get_nav_menus' ) ? wp_get_nav_menus() : array();
		if ( is_array( $wp_menus ) ) {
			foreach ( $wp_menus as $menu ) {
				if ( ! ( $menu instanceof \WP_Term ) ) {
					continue;
				}
				$raw_items = wp_get_nav_menu_items( $menu->term_id );
				$m_items   = array();
				if ( is_array( $raw_items ) ) {
					foreach ( $raw_items as $it ) {
						if ( ! ( $it instanceof \WP_Post ) || '#mlbs-language-switcher' === (string) ( $it->url ?? '' ) ) {
							continue;
						}
						if ( ! $this->can_access_nav_menu_item( $it ) ) {
							continue;
						}
						$mid       = (int) $it->ID;
						$rows      = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $mid, $locale ) : array();
						$m_items[] = array(
							'id'               => $mid,
							'title'            => (string) ( $it->title ?? '' ),
							'translated_title' => (string) ( $rows['post_title']['translated_text'] ?? '' ),
							'is_manual'        => 1 === (int) ( $rows['post_title']['is_manual'] ?? 0 ),
						);
					}
				}
				if ( empty( $m_items ) && ! current_user_can( 'edit_theme_options' ) ) {
					continue;
				}
				$menus_out[] = array(
					'id'    => (int) $menu->term_id,
					'name'  => (string) $menu->name,
					'items' => $m_items,
				);
			}
		}

		// 2. Media Library images (Alt Text & Caption — skip attachments bound to inaccessible private/draft posts).
		$media_query = new \WP_Query(
			array(
				'post_type'              => 'attachment',
				'post_mime_type'         => 'image',
				'post_status'            => 'inherit',
				'posts_per_page'         => 40,
				'orderby'                => array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				),
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => true,
			)
		);
		$media_posts = is_array( $media_query->posts ) ? $media_query->posts : array();
		$this->prime_attachment_parents( $media_posts );

		$media_out = array();
		foreach ( $media_posts as $att ) {
			if ( ! ( $att instanceof \WP_Post ) ) {
				continue;
			}
			if ( ! $this->can_read_live_editor_attachment( $att ) ) {
				continue;
			}
			$aid       = (int) $att->ID;
			$rows        = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $aid, $locale ) : array();
			$thumb       = wp_get_attachment_image_url( $aid, 'thumbnail' );
			$media_out[] = array(
				'id'                 => $aid,
				'title'              => (string) $att->post_title,
				'thumb'              => is_string( $thumb ) ? esc_url_raw( $thumb ) : '',
				'source_alt'         => (string) get_post_meta( $aid, '_wp_attachment_image_alt', true ),
				'source_caption'     => (string) $att->post_excerpt,
				'translated_alt'     => (string) ( $rows['_wp_attachment_image_alt']['translated_text'] ?? '' ),
				'translated_caption' => (string) ( $rows['post_excerpt']['translated_text'] ?? '' ),
				'is_manual'          => 1 === (int) ( $rows['_wp_attachment_image_alt']['is_manual'] ?? $rows['post_excerpt']['is_manual'] ?? 0 ),
			);
		}

		return rest_ensure_response(
			array(
				'menus' => $menus_out,
				'media' => $media_out,
			)
		);
	}

	/**
	 * Save manual translation or 1-click AI-translate a Nav Menu item or Media Library image Alt/Caption.
	 */
	public function save_or_translate_menu_media( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$kind   = sanitize_key( (string) ( $body['kind'] ?? 'menu' ) );
		$id     = absint( $body['id'] ?? 0 );
		$locale = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$action = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post   = get_post( $id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$source_locale    = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$overwrite_manual = ! array_key_exists( 'overwrite_manual', $body ) || ! empty( $body['overwrite_manual'] );

		if ( 'menu' === $kind ) {
			if ( ! $this->can_access_nav_menu_item( $post ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit item menu ini.' ), 403 );
			}
			$src_title = trim( (string) $post->post_title );
			if ( '' === $src_title ) {
				$m_obj_type = (string) get_post_meta( $id, '_menu_item_type', true );
				$m_obj_id   = (int) get_post_meta( $id, '_menu_item_object_id', true );
				if ( 'post_type' === $m_obj_type && $m_obj_id > 0 ) {
					$src_title = (string) get_the_title( $m_obj_id );
				} elseif ( 'taxonomy' === $m_obj_type && $m_obj_id > 0 ) {
					$m_term    = get_term( $m_obj_id );
					$src_title = ( $m_term instanceof \WP_Term ) ? (string) $m_term->name : '';
				}
			}
			if ( 'ai' === $action ) {
				try {
					$res = $this->plugin->translator()->translate_field( $src_title, $locale, 'post', $id, 'post_title', $overwrite_manual, true );
					return rest_ensure_response( array( 'ok' => true, 'translated_title' => (string) ( $res['text'] ?? '' ), 'is_manual' => false ) );
				} catch ( ProviderException $e ) {
					return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
				}
			}

			$val = sanitize_text_field( (string) ( $body['translated_title'] ?? '' ) );
			if ( '' === trim( $val ) ) {
				$this->plugin->translations()->delete_field_for_object( 'post', $id, 'post_title', $locale );
				return rest_ensure_response( array( 'ok' => true, 'translated_title' => '', 'is_manual' => false, 'deleted' => true ) );
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $id,
					'field_key'       => 'post_title',
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src_title ) ? $src_title : $val,
					'translated_text' => $val,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return rest_ensure_response( array( 'ok' => true, 'translated_title' => $val, 'is_manual' => true ) );
		}

		// Media attachment Alt Text & Caption (defense-in-depth parity with can_edit_menu_or_media).
		if ( 'attachment' !== $post->post_type || ! $this->can_read_live_editor_attachment( $post ) || ! Roles::can_translate_post( $id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit media ini.' ), 403 );
		}
		$src_alt     = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		$src_caption = (string) $post->post_excerpt;

		if ( 'ai' === $action ) {
			try {
				$existing = $this->plugin->translations()->get_for_object( 'post', $id, $locale );
				$batch_in = array();
				if ( '' !== trim( $src_alt ) && ( $overwrite_manual || 1 !== (int) ( $existing['_wp_attachment_image_alt']['is_manual'] ?? 0 ) ) ) {
					$batch_in['alt'] = $src_alt;
				}
				if ( '' !== trim( $src_caption ) && ( $overwrite_manual || 1 !== (int) ( $existing['post_excerpt']['is_manual'] ?? 0 ) ) ) {
					$batch_in['caption'] = $src_caption;
				}
				if ( empty( $batch_in ) && '' === trim( $src_alt ) && '' === trim( $src_caption ) && '' !== trim( (string) $post->post_title ) ) {
					$batch_in['alt'] = (string) $post->post_title;
				}
				$res        = ! empty( $batch_in ) ? $this->plugin->translator()->translate_plain_batch( $batch_in, $locale ) : array( 'translations' => array(), 'provider' => 'ai' );
				$tr_map     = $res['translations'] ?? array();
				$provider   = (string) ( $res['provider'] ?? 'ai' );
				$tr_alt     = sanitize_text_field( (string) ( $tr_map['alt'] ?? ( $existing['_wp_attachment_image_alt']['translated_text'] ?? '' ) ) );
				$tr_caption = sanitize_textarea_field( (string) ( $tr_map['caption'] ?? ( $existing['post_excerpt']['translated_text'] ?? '' ) ) );
				$is_manual  = false;
			} catch ( ProviderException $e ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
			}
		} else {
			$tr_alt     = sanitize_text_field( (string) ( $body['translated_alt'] ?? '' ) );
			$tr_caption = sanitize_textarea_field( (string) ( $body['translated_caption'] ?? '' ) );
			$provider   = 'manual';
			$is_manual  = true;
		}

		if ( $is_manual && '' === trim( $tr_alt ) ) {
			$this->plugin->translations()->delete_field_for_object( 'post', $id, '_wp_attachment_image_alt', $locale );
			$this->plugin->translations()->delete_field_for_object( 'media', $id, 'alt', $locale );
		} elseif ( '' !== trim( $tr_alt ) ) {
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $id,
					'field_key'       => '_wp_attachment_image_alt',
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src_alt ) ? $src_alt : (string) $post->post_title,
					'translated_text' => $tr_alt,
					'status'          => 'published',
					'is_manual'       => $is_manual ? 1 : 0,
					'provider'        => $provider,
				),
				$is_manual || $overwrite_manual
			);
		}
		if ( $is_manual && '' === trim( $tr_caption ) ) {
			$this->plugin->translations()->delete_field_for_object( 'post', $id, 'post_excerpt', $locale );
		} elseif ( '' !== trim( $tr_caption ) ) {
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $id,
					'field_key'       => 'post_excerpt',
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src_caption ) ? $src_caption : $tr_caption,
					'translated_text' => $tr_caption,
					'status'          => 'published',
					'is_manual'       => $is_manual ? 1 : 0,
					'provider'        => $provider,
				),
				$is_manual || $overwrite_manual
			);
		}

		return rest_ensure_response(
			array(
				'ok'                 => true,
				'translated_alt'     => $tr_alt,
				'translated_caption' => $tr_caption,
				'is_manual'          => $is_manual,
			)
		);
	}

	public function translate_single_post( \WP_REST_Request $request ): \WP_REST_Response {
		$body             = $request->get_json_params();
		$body             = is_array( $body ) ? $body : array();
		$post_id          = $this->resolve_post_id( $request );
		$target_locale    = sanitize_text_field( (string) ( $body['target_locale'] ?? '' ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );
		$include_comments = ! empty( $body['include_comments'] );
		$include_seo      = ! array_key_exists( 'include_seo', $body ) || ! empty( $body['include_seo'] );
		$include_slugs    = array_key_exists( 'include_slugs', $body ) ? ! empty( $body['include_slugs'] ) : $include_seo;

		if ( $post_id <= 0 || '' === $target_locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'post_id dan target_locale wajib diisi.' ), 400 );
		}

		if ( ! Roles::can_translate() || ! Roles::can_translate_post( $post_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin menerjemahkan konten ini.' ), 403 );
		}

		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Konten tidak ditemukan.' ), 404 );
		}

		try {
			$this->plugin->seo()->set_post_hook_suppression( ! $include_seo, ! $include_slugs );
			try {
				$res = $this->plugin->content()->translate_post( $post_id, $target_locale, $overwrite_manual );
				do_action( 'multibasa_translate_post_extra', $post_id, $target_locale, $overwrite_manual, $post, $body );
			} finally {
				$this->plugin->seo()->set_post_hook_suppression( false, false );
			}

			if ( $include_comments ) {
				$comments = get_comments(
					array(
						'post_id' => $post_id,
						'status'  => 'approve',
						'fields'  => 'ids',
						'number'  => 100,
					)
				);
				if ( is_array( $comments ) ) {
					foreach ( $comments as $cid ) {
						if ( Roles::can_translate_comment( (int) $cid ) ) {
							$this->plugin->content()->translate_comment( (int) $cid, $target_locale, $overwrite_manual );
						}
					}
				}
			}

			$res['statuses'] = $this->plugin->content()->get_post_status_map( $post_id );
			return rest_ensure_response( $res );
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		} catch ( \Throwable $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				500
			);
		}
	}

	public function get_post_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = $this->resolve_post_id( $request );
		$locale  = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) ) {
			return new \WP_REST_Response( array( 'message' => 'Post tidak ditemukan.' ), 404 );
		}
		if ( ! Roles::can_translate_post( $post_id ) ) {
			return new \WP_REST_Response( array( 'message' => 'Anda tidak memiliki izin mengakses konten ini.' ), 403 );
		}

		$rows    = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $post_id, $locale ) : array();
		$payload = array(
			'post_id'          => $post_id,
			'locale'           => $locale,
			'is_elementor'     => false,
			'elementor_fields' => array(),
			'source'           => array(
				'post_title'   => (string) $post->post_title,
				'post_excerpt' => (string) $post->post_excerpt,
				'post_content' => (string) $post->post_content,
			),
			'translations'     => array(
				'post_title'   => (string) ( $rows['post_title']['translated_text'] ?? '' ),
				'post_excerpt' => (string) ( $rows['post_excerpt']['translated_text'] ?? '' ),
				'post_content' => (string) ( $rows['post_content']['translated_text'] ?? '' ),
			),
			'is_manual'        => array(
				'post_title'   => 1 === (int) ( $rows['post_title']['is_manual'] ?? 0 ),
				'post_excerpt' => 1 === (int) ( $rows['post_excerpt']['is_manual'] ?? 0 ),
				'post_content' => 1 === (int) ( $rows['post_content']['is_manual'] ?? 0 ),
			),
			'statuses'         => $this->plugin->content()->get_post_status_map( $post_id ),
			'excluded'         => $this->plugin->router()->is_post_excluded( $post_id ),
			'live_editor_url'  => 'publish' === $post->post_status ? esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', (string) get_permalink( $post_id ) ) ) : '',
		);

		return rest_ensure_response( (array) apply_filters( 'multibasa_post_editor_extra_fields', $payload, $post, $locale ) );
	}

	public function save_post_exclusion( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = $this->resolve_post_id( $request );
		$post    = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return new \WP_REST_Response( array( 'message' => 'Post tidak ditemukan.' ), 404 );
		}
		if ( ( ! Roles::can_manage() && ! current_user_can( 'edit_post', $post_id ) ) || ! Roles::can_translate_post( $post_id ) ) {
			return new \WP_REST_Response( array( 'message' => 'Anda tidak memiliki izin mengubah konten ini.' ), 403 );
		}
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$excluded = ! empty( $body['excluded'] );
		if ( $excluded ) {
			update_post_meta( $post_id, \MultiBasa\Frontend\Router::EXCLUDE_POST_META_KEY, '1' );
		} else {
			delete_post_meta( $post_id, \MultiBasa\Frontend\Router::EXCLUDE_POST_META_KEY );
		}
		return rest_ensure_response(
			array(
				'ok'       => true,
				'post_id'  => $post_id,
				'excluded' => $excluded,
			)
		);
	}

	/**
	 * Verify object-level authorization for a specific `visual_string` DB row ID.
	 * Always reads the authoritative `field_key` from the database (never trusts client `page_key`/`scope`).
	 */
	private function can_access_visual_string_record( int $id ): bool {
		if ( ! is_user_logged_in() || ! Roles::can_translate() || $id <= 0 ) {
			return false;
		}
		$row = $this->plugin->translations()->get_visual_string_by_id( $id );
		if ( null === $row || 'visual_string' !== (string) ( $row['object_type'] ?? '' ) ) {
			return false;
		}
		return Roles::can_manage_visual_scope( (string) ( $row['field_key'] ?? '' ), true );
	}

	/**
	 * Permission callback for `GET /visual-strings`.
	 * Validates translator capability and rejects unauthorized or malformed explicit `scope` filters fail-closed.
	 */
	public function can_list_visual_strings( \WP_REST_Request $request ): bool {
		if ( ! is_user_logged_in() || ! Roles::can_translate() ) {
			return false;
		}
		$raw_scope = trim( (string) ( $request->get_param( 'scope' ) ?? 'all' ) );
		if ( '' === $raw_scope || 'all' === $raw_scope || 'page' === $raw_scope ) {
			return true;
		}
		if ( 'global' === $raw_scope ) {
			return Roles::can_manage_visual_scope( 'global', false );
		}
		return Roles::can_manage_visual_scope( $raw_scope, false );
	}

	/**
	 * Object-level permission callback for `POST /visual-strings/save`.
	 * Ignores client-supplied `page_key`/`scope` and authorizes strictly against the stored DB row's `field_key`.
	 */
	public function can_edit_visual_string( \WP_REST_Request $request ): bool {
		if ( ! is_user_logged_in() || ! Roles::can_translate() ) {
			return false;
		}
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return false;
		}
		$id = absint( $body['id'] ?? 0 );
		return $this->can_access_visual_string_record( $id );
	}

	/**
	 * Object-level permission callback for `DELETE /visual-strings/{id}`.
	 * Authorizes strictly against the stored DB row's `field_key`.
	 */
	public function can_delete_visual_string( \WP_REST_Request $request ): bool {
		if ( ! is_user_logged_in() || ! Roles::can_translate() ) {
			return false;
		}
		$id = absint( $request->get_param( 'id' ) );
		return $this->can_access_visual_string_record( $id );
	}

	/**
	 * Resolve human-readable label and optional Visual Editor launch URL for an authorized `visual_string` scope key.
	 *
	 * Verifies object-level authorization BEFORE reading titles, permalinks, terms, or term links.
	 * Returns `null` for unauthorized, missing, or malformed scopes.
	 *
	 * @param string $page_key Scope key (`global`, `p12`, `t4`, `u<12-hex>`).
	 * @return ?array{label: string, live_url: string}
	 */
	private function describe_visual_scope( string $page_key ): ?array {
		$parsed = Roles::parse_visual_scope( $page_key, false );
		if ( null === $parsed || ! Roles::can_manage_visual_scope( $parsed['scope'], false ) ) {
			return null;
		}

		if ( 'global' === $parsed['type'] ) {
			return array(
				'label'    => 'Global (Semua Halaman)',
				'live_url' => esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', home_url( '/' ) ) ),
			);
		}
		if ( 'post' === $parsed['type'] ) {
			$pid = (int) $parsed['object_id'];
			if ( ! Roles::can_translate_post( $pid ) ) {
				return null;
			}
			$title = get_the_title( $pid );
			$link  = get_permalink( $pid );
			return array(
				'label'    => '' !== trim( (string) $title ) ? (string) $title . " (#{$pid})" : "Halaman #{$pid}",
				'live_url' => is_string( $link ) && '' !== $link ? esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', $link ) ) : '',
			);
		}
		if ( 'term' === $parsed['type'] ) {
			$tid = (int) $parsed['object_id'];
			if ( ! Roles::can_translate_term( $tid ) ) {
				return null;
			}
			$term = get_term( $tid );
			if ( ! ( $term instanceof \WP_Term ) ) {
				return null;
			}
			$link = get_term_link( $term );
			return array(
				'label'    => (string) $term->name . " (Arsip #{$tid})",
				'live_url' => is_string( $link ) && '' !== $link ? esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', $link ) ) : '',
			);
		}
		if ( 'url_hash' === $parsed['type'] ) {
			if ( ! Roles::can_manage() ) {
				return null;
			}
			return array(
				'label'    => 'Halaman (' . $parsed['scope'] . ')',
				'live_url' => esc_url_raw( add_query_arg( 'mlbs_live_editor', '1', home_url( '/' ) ) ),
			);
		}
		return null;
	}

	public function list_visual_strings( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! $this->can_list_visual_strings( $request ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengakses cakupan string visual ini.' ), 403 );
		}

		$locale    = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$search    = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );
		$raw_scope = trim( (string) ( $request->get_param( 'scope' ) ?? 'all' ) );
		$scope     = '' !== $raw_scope ? $raw_scope : 'all';
		$page      = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page  = max( 10, min( 100, absint( $request->get_param( 'per_page' ) ?: 25 ) ) );

		$res = $this->plugin->translations()->list_visual_strings_paginated( $locale, $search, $scope, $page, $per_page );

		$scope_cache = array();
		$safe_items  = array();
		foreach ( $res['items'] as $item ) {
			$pk = (string) ( $item['page_key'] ?? '' );
			if ( ! array_key_exists( $pk, $scope_cache ) ) {
				$scope_cache[ $pk ] = $this->describe_visual_scope( $pk );
			}
			if ( null === $scope_cache[ $pk ] ) {
				continue;
			}
			$item['scope_label']     = $scope_cache[ $pk ]['label'];
			$item['live_editor_url'] = $scope_cache[ $pk ]['live_url'];
			$safe_items[]            = $item;
		}

		$scope_options = array();
		foreach ( $res['scopes'] as $sk ) {
			$sk_str = (string) $sk;
			if ( ! array_key_exists( $sk_str, $scope_cache ) ) {
				$scope_cache[ $sk_str ] = $this->describe_visual_scope( $sk_str );
			}
			if ( null === $scope_cache[ $sk_str ] ) {
				continue;
			}
			$scope_options[] = array(
				'key'   => $sk_str,
				'label' => $scope_cache[ $sk_str ]['label'],
			);
		}

		return rest_ensure_response(
			array(
				'items'  => $safe_items,
				'total'  => $res['total'],
				'pages'  => $res['pages'],
				'page'   => $res['page'],
				'scopes' => $scope_options,
			)
		);
	}

	public function save_visual_string( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Format permintaan tidak valid.' ), 400 );
		}
		$id           = absint( $body['id'] ?? 0 );
		$raw          = isset( $body['translated_text'] ) ? (string) $body['translated_text'] : '';
		if ( $id <= 0 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'ID string visual tidak valid.' ), 400 );
		}
		if ( ! $this->can_access_visual_string_record( $id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah string visual ini.' ), 403 );
		}
		$existing_row = $this->plugin->translations()->get_visual_string_by_id( $id );
		$existing_src = trim( (string) ( $existing_row['source_text'] ?? '' ) );
		$src_is_html  = (bool) preg_match( '/<\/?[a-z][^>]*>/i', $existing_src );
		$text         = $src_is_html ? wp_kses_post( $raw ) : sanitize_textarea_field( wp_strip_all_tags( $raw ) );
		if ( '' === trim( $text ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks terjemahan tidak boleh kosong.' ), 400 );
		}
		// Reject dangerous URI schemes (including whitespace/control/encoded obfuscation) for link/media visual replacements.
		$scheme_probe = strtolower(
			rawurldecode(
				preg_replace(
					'/[\x00-\x20\x7f]+/',
					'',
					html_entity_decode( trim( $raw ), ENT_QUOTES | ENT_HTML5, 'UTF-8' )
				) ?? ''
			)
		);
		if ( 1 === preg_match( '/^(?:javascript|vbscript|data|file|filesystem|blob):/i', $scheme_probe ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Protokol URL tidak diperbolehkan.' ), 400 );
		}
		if ( 1 === preg_match( '#^(?:https?:|/|\./|\.\./)#i', $existing_src ) ) {
			$clean_url = OutputFilter::validate_rest_visual_url( $raw );
			if ( '' === $clean_url ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Format atau protokol URL visual tidak valid.' ), 400 );
			}
			$text = $clean_url;
		}

		$ok = $this->plugin->translations()->update_visual_string_by_id( $id, $text );
		if ( ! $ok ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Gagal memperbarui string visual atau akses ditolak.' ), 403 );
		}
		return rest_ensure_response(
			array(
				'ok'              => true,
				'id'              => $id,
				'translated_text' => $text,
			)
		);
	}

	public function delete_visual_string( \WP_REST_Request $request ): \WP_REST_Response {
		$id = absint( $request->get_param( 'id' ) );
		if ( $id <= 0 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'ID string visual tidak valid.' ), 400 );
		}
		if ( ! $this->can_access_visual_string_record( $id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin menghapus string visual ini.' ), 403 );
		}
		$ok = $this->plugin->translations()->delete_visual_string_by_id( $id );
		if ( ! $ok ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Gagal menghapus string visual atau akses ditolak.' ), 403 );
		}
		return rest_ensure_response(
			array(
				'ok' => true,
				'id' => $id,
			)
		);
	}

	public function export_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$format = sanitize_key( (string) ( $request->get_param( 'format' ) ?: 'json' ) );
		$scope  = sanitize_key( (string) ( $request->get_param( 'scope' ) ?: 'all' ) );
		$src    = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		$bundle = $this->plugin->translations()->export_for_locale( $locale, $format, $scope, $src );
		return rest_ensure_response(
			array(
				'ok'       => true,
				'format'   => $bundle['format'],
				'mime'     => $bundle['mime'],
				'filename' => $bundle['filename'],
				'count'    => $bundle['count'],
				'content'  => $bundle['content'],
			)
		);
	}

	public function import_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body    = $request->get_json_params();
		$body        = is_array( $raw_body ) ? $raw_body : array();
		$content     = isset( $body['content'] ) ? (string) $body['content'] : '';
		$format      = sanitize_key( (string) ( $body['format'] ?? 'auto' ) );
		$locale      = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$lock_manual = ! array_key_exists( 'lock_manual', $body ) || ! empty( $body['lock_manual'] );

		if ( '' === trim( $content ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Konten file impor tidak boleh kosong.' ), 400 );
		}
		if ( strlen( $content ) > 5 * 1024 * 1024 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Ukuran file impor melebihi batas 5 MB.' ), 400 );
		}

		$parsed = \MultiBasa\Database\TranslationRepo::parse_import_payload( $content, $format, $locale );
		if ( empty( $parsed['ok'] ) ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => (string) ( $parsed['error'] ?? 'Gagal memproses file impor.' ),
				),
				400
			);
		}

		$src = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$res = $this->plugin->translations()->import_entries( $parsed['entries'], $src, $locale, $lock_manual );

		return rest_ensure_response(
			array(
				'ok'       => true,
				'format'   => $parsed['format'],
				'imported' => $res['imported'],
				'skipped'  => $res['skipped'],
			)
		);
	}

	public function save_manual_post_translation( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = $this->resolve_post_id( $request );
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$locale   = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$fields   = is_array( $body['translations'] ?? null ) ? $body['translations'] : array();
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}
		if ( ! Roles::can_translate_post( $post_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah konten ini.' ), 403 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$map           = array(
			'post_title'   => array( 'src' => (string) $post->post_title, 'sanitize' => 'text' ),
			'post_excerpt' => array( 'src' => (string) $post->post_excerpt, 'sanitize' => 'kses' ),
			'post_content' => array( 'src' => (string) $post->post_content, 'sanitize' => 'kses' ),
		);

		$existing_rows = $this->plugin->translations()->get_for_object( 'post', $post_id, $locale );

		foreach ( $map as $key => $meta ) {
			if ( ! array_key_exists( $key, $fields ) ) {
				continue;
			}
			$raw = (string) $fields[ $key ];
			$val = 'text' === $meta['sanitize'] ? sanitize_text_field( $raw ) : OutputFilter::sanitize_secondary_html_for_user( $raw );
			if ( '' === trim( $meta['src'] ) ) {
				continue;
			}
			if ( '' === trim( $val ) ) {
				// Never lock an empty string with `is_manual = 1`; only delete an existing row if intentionally cleared.
				if ( isset( $existing_rows[ $key ] ) ) {
					$this->plugin->translations()->delete_field_for_object( 'post', $post_id, $key, $locale );
				}
				continue;
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $post_id,
					'field_key'       => $key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => $meta['src'],
					'translated_text' => $val,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
		}

		do_action( 'multibasa_save_manual_post_extra', $post_id, $locale, is_array( $body ) ? $body : array(), $source_locale );

		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * Load side-by-side translation fields for non-post items (`term`, `comment`, `user`, `archive`).
	 */
	public function get_item_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$resolved = $this->resolve_item_params( $request );
		$kind     = $resolved['kind'];
		$raw_id   = $resolved['raw_id'];
		$locale   = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );

		if ( '' === $kind || '' === $raw_id || '' === $locale ) {
			return new \WP_REST_Response( array( 'message' => 'Parameter tidak lengkap.' ), 400 );
		}

		if ( 'term' === $kind ) {
			$tid = absint( $raw_id );
			if ( ! Roles::can_translate_term( $tid ) ) {
				return new \WP_REST_Response( array( 'message' => 'Anda tidak memiliki izin mengakses istilah ini.' ), 403 );
			}
			$term = get_term( $tid );
			if ( ! ( $term instanceof \WP_Term ) ) {
				return new \WP_REST_Response( array( 'message' => 'Istilah tidak ditemukan.' ), 404 );
			}
			$rows = $this->plugin->translations()->get_for_object( 'term', $tid, $locale );
			return rest_ensure_response(
				array(
					'item_kind' => 'term',
					'item_id'   => $tid,
					'locale'    => $locale,
					'fields'    => array(
						array( 'key' => 'name', 'label' => 'Nama Istilah', 'multiline' => false, 'source' => (string) $term->name, 'translated' => (string) ( $rows['name']['translated_text'] ?? '' ) ),
						array( 'key' => 'description', 'label' => 'Deskripsi', 'multiline' => true, 'source' => (string) $term->description, 'translated' => (string) ( $rows['description']['translated_text'] ?? '' ) ),
					),
				)
			);
		}

		if ( 'comment' === $kind ) {
			$cid = absint( $raw_id );
			if ( ! Roles::can_translate_comment( $cid ) ) {
				return new \WP_REST_Response( array( 'message' => 'Anda tidak memiliki izin mengakses komentar ini.' ), 403 );
			}
			$comment = get_comment( $cid );
			if ( ! ( $comment instanceof \WP_Comment ) ) {
				return new \WP_REST_Response( array( 'message' => 'Komentar tidak ditemukan.' ), 404 );
			}
			$rows = $this->plugin->translations()->get_for_object( 'comment', $cid, $locale );
			return rest_ensure_response(
				array(
					'item_kind' => 'comment',
					'item_id'   => $cid,
					'locale'    => $locale,
					'fields'    => array(
						array( 'key' => 'comment_content', 'label' => 'Isi Komentar (' . (string) $comment->comment_author . ')', 'multiline' => true, 'source' => (string) $comment->comment_content, 'translated' => (string) ( $rows['comment_content']['translated_text'] ?? '' ) ),
					),
				)
			);
		}

		if ( 'user' === $kind ) {
			$uid = absint( $raw_id );
			if ( ! Roles::can_translate_user( $uid ) ) {
				return new \WP_REST_Response( array( 'message' => 'Anda tidak memiliki izin mengakses profil ini.' ), 403 );
			}
			$user = get_userdata( $uid );
			if ( ! ( $user instanceof \WP_User ) ) {
				return new \WP_REST_Response( array( 'message' => 'Pengguna tidak ditemukan.' ), 404 );
			}
			$bio  = (string) get_user_meta( $uid, 'description', true );
			$rows = $this->plugin->translations()->get_for_object( 'user', $uid, $locale );
			return rest_ensure_response(
				array(
					'item_kind' => 'user',
					'item_id'   => $uid,
					'locale'    => $locale,
					'fields'    => array(
						array( 'key' => 'description', 'label' => 'Biografi Penulis (' . (string) $user->display_name . ')', 'multiline' => true, 'source' => $bio, 'translated' => (string) ( $rows['description']['translated_text'] ?? '' ) ),
					),
				)
			);
		}

		if ( 'archive' === $kind ) {
			$slug = sanitize_key( $raw_id );
			$pto  = get_post_type_object( $slug );
			if ( ! is_object( $pto ) || ! is_post_type_viewable( $pto ) ) {
				return new \WP_REST_Response( array( 'message' => 'Arsip tidak ditemukan.' ), 404 );
			}
			$rows  = $this->plugin->translations()->get_for_object( 'archive', 0, $locale );
			$label = (string) ( $pto->labels->name ?? $pto->label ?? $slug );
			$desc  = (string) ( $pto->description ?? '' );
			return rest_ensure_response(
				array(
					'item_kind' => 'archive',
					'item_id'   => $slug,
					'locale'    => $locale,
					'fields'    => array(
						array( 'key' => $slug . ':label', 'label' => 'Judul Arsip', 'multiline' => false, 'source' => $label, 'translated' => (string) ( $rows[ $slug . ':label' ]['translated_text'] ?? '' ) ),
						array( 'key' => $slug . ':description', 'label' => 'Deskripsi Arsip', 'multiline' => true, 'source' => $desc, 'translated' => (string) ( $rows[ $slug . ':description' ]['translated_text'] ?? '' ) ),
					),
				)
			);
		}

		return new \WP_REST_Response( array( 'message' => 'Tipe item tidak didukung.' ), 400 );
	}

	/**
	 * Resolve authoritative database source text map and perform object-level authorization for item types.
	 *
	 * @param string $kind   'term' | 'comment' | 'user' | 'archive'.
	 * @param string $raw_id Object ID string or CPT archive slug.
	 * @return array<string, string>|\WP_REST_Response Source field map on success, or REST error response.
	 */
	private function resolve_authoritative_item_source_map( string $kind, string $raw_id ) {
		$obj_id = 'archive' === $kind ? 0 : absint( $raw_id );
		if ( 'term' === $kind ) {
			if ( ! Roles::can_translate_term( $obj_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah istilah ini.' ), 403 );
			}
			$term = get_term( $obj_id );
			if ( ! ( $term instanceof \WP_Term ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Istilah tidak ditemukan.' ), 404 );
			}
			return array(
				'name'        => (string) $term->name,
				'description' => (string) $term->description,
			);
		}
		if ( 'comment' === $kind ) {
			if ( ! Roles::can_translate_comment( $obj_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah komentar ini.' ), 403 );
			}
			$comment = get_comment( $obj_id );
			if ( ! ( $comment instanceof \WP_Comment ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Komentar tidak ditemukan.' ), 404 );
			}
			return array(
				'comment_content' => (string) $comment->comment_content,
			);
		}
		if ( 'user' === $kind ) {
			if ( ! Roles::can_translate_user( $obj_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah profil ini.' ), 403 );
			}
			$user = get_userdata( $obj_id );
			if ( ! ( $user instanceof \WP_User ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Pengguna tidak ditemukan.' ), 404 );
			}
			return array(
				'description' => (string) get_user_meta( $obj_id, 'description', true ),
			);
		}

		$slug = sanitize_key( $raw_id );
		$pto  = '' !== $slug ? get_post_type_object( $slug ) : null;
		if ( ! is_object( $pto ) || ! is_post_type_viewable( $pto ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Tipe arsip tidak valid atau tidak bersifat publik.' ), 400 );
		}
		return array(
			$slug . ':label'       => (string) ( $pto->labels->name ?? $pto->label ?? $slug ),
			$slug . ':description' => (string) ( $pto->description ?? '' ),
		);
	}

	/**
	 * Verify that an unattached visual `page_key` is well-formed and authorized for the current user.
	 */
	private function is_page_key_authorized( int $post_id, int $term_id, string $page_key ): bool {
		if ( $post_id > 0 ) {
			return Roles::can_translate_post( $post_id );
		}
		if ( $term_id > 0 ) {
			return Roles::can_translate_term( $term_id );
		}
		$trimmed = trim( $page_key );
		if ( '' === $trimmed || str_contains( $trimmed, '__' ) ) {
			return false;
		}
		return Roles::can_manage_visual_scope( $trimmed, false );
	}

	/**
	 * Save manual side-by-side edits for `term`, `comment`, `user`, or `archive` (locked with `is_manual = 1`).
	 */
	public function save_item_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body      = $request->get_json_params();
		$body          = is_array( $raw_body ) ? $raw_body : array();
		$resolved      = $this->resolve_item_params( $request );
		$kind          = $resolved['kind'];
		$raw_id        = $resolved['raw_id'];
		$locale        = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$fields        = is_array( $body['fields'] ?? null ) ? $body['fields'] : array();
		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( ! Roles::can_translate() ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah item ini.' ), 403 );
		}
		if ( ! in_array( $kind, array( 'term', 'comment', 'user', 'archive' ), true ) || '' === $raw_id || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$obj_id     = 'archive' === $kind ? 0 : absint( $raw_id );
		$source_map = $this->resolve_authoritative_item_source_map( $kind, $raw_id );
		if ( $source_map instanceof \WP_REST_Response ) {
			return $source_map;
		}

		// Validate all supplied field keys strictly against the authoritative allowlist before writing.
		foreach ( $fields as $f ) {
			if ( ! is_array( $f ) || empty( $f['key'] ) ) {
				continue;
			}
			$key = sanitize_text_field( (string) $f['key'] );
			if ( ! array_key_exists( $key, $source_map ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Kunci field item tidak valid.' ), 400 );
			}
		}

		foreach ( $fields as $f ) {
			if ( ! is_array( $f ) || empty( $f['key'] ) ) {
				continue;
			}
			$key = sanitize_text_field( (string) $f['key'] );
			$src = $source_map[ $key ];
			if ( '' === trim( $src ) ) {
				continue;
			}
			$val = ! empty( $f['multiline'] ) ? wp_kses_post( (string) ( $f['translated'] ?? '' ) ) : sanitize_text_field( (string) ( $f['translated'] ?? '' ) );
			if ( '' === trim( $val ) ) {
				$this->plugin->translations()->delete_field_for_object( $kind, $obj_id, $key, $locale );
				continue;
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => $kind,
					'object_id'       => $obj_id,
					'field_key'       => $key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => $src,
					'translated_text' => $val,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
		}

		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * Flush WordPress rewrite rules on demand from the Dashboard System Health panel.
	 */
	public function flush_permalinks(): \WP_REST_Response {
		flush_rewrite_rules( false );
		return rest_ensure_response(
			array(
				'ok'      => true,
				'message' => 'Aturan permalink & rewrite WordPress berhasil disegarkan.',
			)
		);
	}

	public function list_glossary( \WP_REST_Request $request ): \WP_REST_Response {
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$search = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );

		return rest_ensure_response(
			array(
				'terms' => $this->plugin->glossary()->list_terms( '' !== $locale ? $locale : null, '' !== $search ? $search : null ),
			)
		);
	}

	public function save_glossary_term( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Payload tidak valid.' ), 400 );
		}
		$id = $this->plugin->glossary()->upsert( $body );
		return rest_ensure_response( array( 'ok' => $id > 0, 'id' => $id ) );
	}

	public function delete_glossary_term( \WP_REST_Request $request ): \WP_REST_Response {
		$ok = $this->plugin->glossary()->delete( absint( $request->get_param( 'id' ) ) );
		return rest_ensure_response( array( 'ok' => $ok ) );
	}

	public function export_glossary_csv(): \WP_REST_Response {
		return rest_ensure_response( array( 'csv' => $this->plugin->glossary()->export_csv() ) );
	}

	public function import_glossary_csv( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$csv      = (string) ( $body['csv'] ?? '' );
		$count = $this->plugin->glossary()->import_csv( $csv );
		return rest_ensure_response( array( 'ok' => true, 'imported' => $count ) );
	}

	/**
	 * Permission callback for `/live-editor/translate-string` AI requests.
	 *
	 * Strictly restricted to administrators and explicitly delegated translator roles
	 * (`Roles::can_translate()`) so authors/contributors without translator capability
	 * cannot trigger billed AI API calls with the site administrator's API key.
	 */
	public function can_use_live_editor(): bool {
		return is_user_logged_in() && Roles::can_translate();
	}

	/**
	 * Strict object-level permission callback for `GET /live-editor/context`.
	 * Validates the exact requested `post_id` or `term_id` (never trusts a mismatched `object_id`).
	 */
	public function can_view_live_editor_context( \WP_REST_Request $request ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$post_id = absint( $request->get_param( 'post_id' ) ?: 0 );
		$term_id = absint( $request->get_param( 'term_id' ) ?: 0 );

		if ( $post_id > 0 ) {
			return Roles::can_translate_post( $post_id );
		}
		if ( ! Roles::can_translate() ) {
			return false;
		}
		if ( $term_id > 0 ) {
			return Roles::can_translate_term( $term_id );
		}
		$raw_page_key = trim( (string) ( $request->get_param( 'page_key' ) ?: '' ) );
		if ( '' !== $raw_page_key ) {
			return $this->is_page_key_authorized( 0, 0, $raw_page_key );
		}

		return true;
	}

	/**
	 * Strict object-level permission callback for `POST /live-editor/save`.
	 * Eliminates `edit_others_posts` bypasses for global/site edits and enforces per-object checks.
	 */
	public function can_save_live_editor_item( \WP_REST_Request $request ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return false;
		}
		$kind      = sanitize_key( (string) ( $body['kind'] ?? 'visual_string' ) );
		$post_id   = absint( $body['post_id'] ?? 0 );
		$object_id = absint( $body['object_id'] ?? $post_id );
		$page_key  = trim( (string) ( $body['page_key'] ?? '' ) );
		$is_global = ! empty( $body['is_global'] );

		if ( 'site' === $kind ) {
			return Roles::can_manage();
		}
		$addon_perm = apply_filters( 'multibasa_live_editor_can_save_item', null, $kind, $body );
		if ( is_bool( $addon_perm ) ) {
			return $addon_perm;
		}
		if ( in_array( $kind, array( 'post_field', 'elementor', 'seo', 'slug', 'media' ), true ) ) {
			$target_post_id = $object_id > 0 ? $object_id : $post_id;
			return $target_post_id > 0 && Roles::can_translate_post( $target_post_id );
		}
		if ( 'term' === $kind ) {
			return Roles::can_translate() && $object_id > 0 && Roles::can_translate_term( $object_id );
		}
		if ( 'comment' === $kind ) {
			return Roles::can_translate() && $object_id > 0 && Roles::can_translate_comment( $object_id );
		}
		if ( 'user' === $kind ) {
			return Roles::can_translate() && $object_id > 0 && Roles::can_translate_user( $object_id );
		}
		if ( 'archive' === $kind ) {
			if ( ! Roles::can_translate() ) {
				return false;
			}
			$field_key = sanitize_text_field( (string) ( $body['field_key'] ?? '' ) );
			$slug      = sanitize_key( explode( ':', $field_key, 2 )[0] );
			$pto       = '' !== $slug ? get_post_type_object( $slug ) : null;
			return is_object( $pto ) && is_post_type_viewable( $pto );
		}
		if ( 'widget' === $kind ) {
			return Roles::can_manage();
		}
		if ( 'visual_string' === $kind ) {
			if ( $is_global ) {
				return Roles::can_translate();
			}
			if ( $post_id > 0 ) {
				return Roles::can_translate_post( $post_id );
			}
			return Roles::can_translate() && $this->is_page_key_authorized( 0, 0, $page_key );
		}

		return false;
	}

	/**
	 * Load full structured + per-page visual string context for the Live Visual Page Translator sidebar.
	 */
	public function get_live_editor_context( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id  = absint( $request->get_param( 'post_id' ) ?: 0 );
		$term_id  = absint( $request->get_param( 'term_id' ) ?: 0 );
		$locale   = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$page_key = trim( (string) ( $request->get_param( 'page_key' ) ?: '' ) );
		$url      = esc_url_raw( (string) ( $request->get_param( 'url' ) ?: '' ) );

		$is_full_editor = Roles::can_translate();
		if ( $post_id > 0 ) {
			if ( ! Roles::can_translate_post( $post_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit halaman ini.' ), 403 );
			}
			// Always bind canonical page_key to post_id so callers cannot inject arbitrary page_key overrides.
			$term_id   = 0;
			$post_link = get_permalink( $post_id );
			$rel       = is_string( $post_link ) && '' !== $post_link ? $this->plugin->router()->get_canonical_relative_path( $post_link ) : '/';
			$page_key  = \MultiBasa\Database\TranslationRepo::build_page_key( $rel, $post_id, 0 );
		} elseif ( ! $is_full_editor ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit halaman ini.' ), 403 );
		} elseif ( $term_id > 0 ) {
			if ( ! Roles::can_translate_term( $term_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit arsip istilah ini.' ), 403 );
			}
			$term_link = get_term_link( $term_id );
			$rel       = is_string( $term_link ) && '' !== $term_link ? $this->plugin->router()->get_canonical_relative_path( $term_link ) : '/';
			$page_key  = \MultiBasa\Database\TranslationRepo::build_page_key( $rel, 0, $term_id );
		} elseif ( '' !== $page_key && ! $this->is_page_key_authorized( 0, 0, $page_key ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengakses visual strings halaman target.' ), 403 );
		}

		if ( '' === $locale ) {
			$targets = (array) $this->plugin->settings()->get( 'target_locales', array() );
			$locale  = (string) ( $targets[0] ?? $this->plugin->router()->get_default_locale() );
		}

		if ( '' === $page_key ) {
			$rel      = '' !== $url ? $this->plugin->router()->get_canonical_relative_path( $url ) : '/';
			$page_key = \MultiBasa\Database\TranslationRepo::build_page_key( $rel, $post_id, $term_id );
		}

		$post_fields = array();
		$statuses    = array();

		if ( $post_id > 0 ) {
			$post = get_post( $post_id );
			if ( $post instanceof \WP_Post ) {
				$rows     = $this->plugin->translations()->get_for_object( 'post', $post_id, $locale );
				$statuses = $this->plugin->content()->get_post_status_map( $post_id );

				$post_fields = array(
					array(
						'key'        => 'post_title',
						'label'      => 'Judul Halaman / Konten',
						'multiline'  => false,
						'source'     => (string) $post->post_title,
						'translated' => (string) ( $rows['post_title']['translated_text'] ?? '' ),
						'is_manual'  => 1 === (int) ( $rows['post_title']['is_manual'] ?? 0 ),
					),
					array(
						'key'        => 'post_excerpt',
						'label'      => 'Ringkasan (Excerpt)',
						'multiline'  => true,
						'source'     => (string) $post->post_excerpt,
						'translated' => (string) ( $rows['post_excerpt']['translated_text'] ?? '' ),
						'is_manual'  => 1 === (int) ( $rows['post_excerpt']['is_manual'] ?? 0 ),
					),
					array(
						'key'        => 'post_content',
						'label'      => 'Konten Utama',
						'multiline'  => true,
						'source'     => (string) $post->post_content,
						'translated' => (string) ( $rows['post_content']['translated_text'] ?? '' ),
						'is_manual'  => 1 === (int) ( $rows['post_content']['is_manual'] ?? 0 ),
					),
				);
			}
		}

		// Allow companion add-ons (e.g., Elementor) to enrich Live Editor structured fields cleanly.
		$extra = (array) apply_filters(
			'multibasa_live_editor_context_extra',
			array(
				'post_fields'      => $post_fields,
				'elementor_fields' => array(),
				'extra_fields'     => array(),
				'reverse_entries'  => array(),
			),
			$post_id,
			$locale
		);
		$post_fields      = is_array( $extra['post_fields'] ?? null ) ? $extra['post_fields'] : $post_fields;
		$elementor_fields = is_array( $extra['elementor_fields'] ?? null ) ? $extra['elementor_fields'] : array();
		$extra_fields     = is_array( $extra['extra_fields'] ?? null ) ? $extra['extra_fields'] : array();

		// Site identity (header brand & tagline — strictly Administrators with manage_options).
		$site_fields = array();
		if ( Roles::can_manage() ) {
			$site_rows   = $this->plugin->translations()->get_for_object( 'site', 0, $locale );
			$site_fields = array(
				array(
					'key'        => 'blogname',
					'label'      => 'Judul Situs (Site Title)',
					'multiline'  => false,
					'source'     => (string) get_option( 'blogname', '' ),
					'translated' => (string) ( $site_rows['blogname']['translated_text'] ?? '' ),
					'is_manual'  => 1 === (int) ( $site_rows['blogname']['is_manual'] ?? 0 ),
				),
				array(
					'key'        => 'blogdescription',
					'label'      => 'Slogan Situs (Tagline)',
					'multiline'  => false,
					'source'     => (string) get_option( 'blogdescription', '' ),
					'translated' => (string) ( $site_rows['blogdescription']['translated_text'] ?? '' ),
					'is_manual'  => 1 === (int) ( $site_rows['blogdescription']['is_manual'] ?? 0 ),
				),
			);
		}

		$effective_visual_key = $this->is_page_key_authorized( $post_id, $term_id, $page_key ) ? $page_key : 'global';
		$visual_bundle        = $this->plugin->translations()->get_visual_strings( $locale, $effective_visual_key );

		// Build deterministic reverse lookup map strictly from objects the current user is authorized to access.
		// Insert in strict descending priority (first entry wins via !isset) so active page overrides are never hijacked
		// by older or unrelated-post translations sharing the same translated string.
		$reverse_map = array();
		$trim_rev    = static function ( string $val ): string {
			$clean = preg_replace( '/^[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+|[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+$/u', '', $val );
			return is_string( $clean ) ? $clean : trim( $val );
		};
		$add_rev = static function ( string $translated_val, array $entry ) use ( &$reverse_map, $trim_rev ): void {
			$tr_plain = $trim_rev( html_entity_decode( wp_strip_all_tags( $translated_val ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			if ( '' === $tr_plain || '' === $trim_rev( (string) ( $entry['source'] ?? '' ) ) ) {
				return;
			}
			if ( ! isset( $reverse_map[ $tr_plain ] ) ) {
				$reverse_map[ $tr_plain ] = $entry;
			}
			$norm = $trim_rev( preg_replace( '/[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+/u', ' ', $tr_plain ) ?? $tr_plain );
			if ( '' !== $norm && ! isset( $reverse_map[ $norm ] ) ) {
				$reverse_map[ $norm ] = $entry;
			}
		};

		// 1. Per-page (prioritized strictly ahead of global, newest first) visual_string rows for this exact page.
		$ordered_visual_rows = is_array( $visual_bundle['rows'] ?? null ) ? $visual_bundle['rows'] : array();
		usort(
			$ordered_visual_rows,
			static function ( array $a, array $b ): int {
				$ga = ! empty( $a['is_global'] ) ? 1 : 0;
				$gb = ! empty( $b['is_global'] ) ? 1 : 0;
				if ( $ga !== $gb ) {
					return $ga <=> $gb;
				}
				return (int) ( $b['id'] ?? 0 ) <=> (int) ( $a['id'] ?? 0 );
			}
		);
		foreach ( $ordered_visual_rows as $vr ) {
			$vr_src = (string) ( $vr['source_text'] ?? '' );
			$vr_src = str_contains( $vr_src, '<' ) ? $vr_src : html_entity_decode( $vr_src, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$add_rev(
				(string) $vr['translated_text'],
				array(
					'source'     => $vr_src,
					'translated' => (string) $vr['translated_text'],
					'kind'       => 'visual_string',
					'object_id'  => 0,
					'field_key'  => (string) $vr['field_key'],
					'is_manual'  => ! empty( $vr['is_manual'] ),
					'is_global'  => ! empty( $vr['is_global'] ),
				)
			);
		}

		// 2. Add-on reverse lookup entries for the active object (e.g., Elementor blocks).
		if ( is_array( $extra['reverse_entries'] ?? null ) ) {
			foreach ( $extra['reverse_entries'] as $rev ) {
				if ( is_array( $rev ) && ! empty( $rev['translated'] ) && ! empty( $rev['source'] ) ) {
					$add_rev( (string) $rev['translated'], $rev );
				}
			}
		}

		// 3. Active post / site structured fields so current-page entries win before broad DB fallback.
		foreach ( $post_fields as $pf ) {
			$pf_src = $trim_rev( html_entity_decode( wp_strip_all_tags( (string) ( $pf['source'] ?? '' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			$pf_tr  = $trim_rev( html_entity_decode( wp_strip_all_tags( (string) ( $pf['translated'] ?? '' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			if ( '' !== $pf_src && '' !== $pf_tr && mb_strlen( $pf_tr, 'UTF-8' ) <= 500 ) {
				$add_rev(
					$pf_tr,
					array(
						'source'     => $pf_src,
						'translated' => $pf_tr,
						'kind'       => 'post_field',
						'object_id'  => $post_id,
						'field_key'  => (string) ( $pf['key'] ?? '' ),
						'is_manual'  => ! empty( $pf['is_manual'] ),
						'is_global'  => false,
					)
				);
			}
		}
		foreach ( $site_fields as $sf ) {
			$sf_src = $trim_rev( html_entity_decode( wp_strip_all_tags( (string) ( $sf['source'] ?? '' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			$sf_tr  = $trim_rev( html_entity_decode( wp_strip_all_tags( (string) ( $sf['translated'] ?? '' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			if ( '' !== $sf_src && '' !== $sf_tr && mb_strlen( $sf_tr, 'UTF-8' ) <= 500 ) {
				$add_rev(
					$sf_tr,
					array(
						'source'     => $sf_src,
						'translated' => $sf_tr,
						'kind'       => 'site',
						'object_id'  => 0,
						'field_key'  => (string) ( $sf['key'] ?? '' ),
						'is_manual'  => ! empty( $sf['is_manual'] ),
						'is_global'  => false,
					)
				);
			}
		}

		// 3b. Extract aligned inner text segments from active translated HTML post fields (`post_content`, `post_excerpt`)
		// so individual translated headings/spans resolve back to their default-language source immediately (`0ms`).
		$post_html_tokenizer = null;
		foreach ( $post_fields as $pf ) {
			$pf_key    = (string) ( $pf['key'] ?? '' );
			$pf_src_h  = (string) ( $pf['source'] ?? '' );
			$pf_tr_h   = (string) ( $pf['translated'] ?? '' );
			if ( ! in_array( $pf_key, array( 'post_content', 'post_excerpt' ), true ) || '' === trim( $pf_tr_h ) || $pf_src_h === $pf_tr_h ) {
				continue;
			}
			if ( null === $post_html_tokenizer ) {
				$post_html_tokenizer = new HtmlTokenizer();
			}
			if ( ! $post_html_tokenizer->contains_html( $pf_src_h ) || ! $post_html_tokenizer->contains_html( $pf_tr_h ) ) {
				continue;
			}
			$src_parsed = $post_html_tokenizer->parse_html_segments( $pf_src_h );
			$tr_parsed  = $post_html_tokenizer->parse_html_segments( $pf_tr_h );
			$src_segs   = array_values( $src_parsed['segments'] );
			$tr_segs    = array_values( $tr_parsed['segments'] );
			$seg_count  = count( $src_segs );
			if ( $seg_count > 0 && $seg_count <= 300 && $seg_count === count( $tr_segs ) ) {
				for ( $si = 0; $si < $seg_count; ++$si ) {
					$s_txt = $trim_rev( html_entity_decode( wp_strip_all_tags( (string) ( $src_segs[ $si ]['text'] ?? '' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
					$t_txt = $trim_rev( html_entity_decode( wp_strip_all_tags( (string) ( $tr_segs[ $si ]['text'] ?? '' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
					if ( '' !== $s_txt && '' !== $t_txt && $s_txt !== $t_txt && mb_strlen( $t_txt, 'UTF-8' ) <= 500 ) {
						$add_rev(
							$t_txt,
							array(
								'source'     => $s_txt,
								'translated' => $t_txt,
								'kind'       => 'visual_string',
								'object_id'  => 0,
								'field_key'  => '',
								'is_manual'  => false,
								'is_global'  => false,
							)
						);
					}
				}
			}
		}

		// 4. Broad authorized DB lookup rows (prioritizing active page/term rows, then manual, then newest).
		global $wpdb;
		$t_table  = \MultiBasa\Database\Schema::translations_table();
		$focus_id = $post_id > 0 ? $post_id : $term_id;
		if ( $is_full_editor ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$db_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT object_type, object_id, field_key, source_text, translated_text, is_manual FROM %i WHERE target_locale = %s AND status = 'published' AND object_type IN ('post','media','term','comment','user','archive','site','widget','seo','option') ORDER BY (object_id = %d) DESC, is_manual DESC, id DESC LIMIT 1500",
					$t_table,
					$locale,
					$focus_id
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$db_rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT object_type, object_id, field_key, source_text, translated_text, is_manual FROM %i WHERE target_locale = %s AND status = 'published' AND object_type IN ('post','seo') AND object_id = %d ORDER BY is_manual DESC, id DESC LIMIT 500",
					$t_table,
					$locale,
					$post_id
				),
				ARRAY_A
			);
		}
		if ( is_array( $db_rows ) ) {
			foreach ( $db_rows as $r ) {
				$otype = (string) ( $r['object_type'] ?? '' );
				$oid   = (int) ( $r['object_id'] ?? 0 );
				$fk    = (string) ( $r['field_key'] ?? '' );
				// Enforce strict fail-closed per-object access checks so inaccessible or malformed rows never leak.
				if ( in_array( $otype, array( 'site', 'widget', 'option' ), true ) && ! Roles::can_manage() ) {
					continue;
				}
				if ( in_array( $otype, array( 'post', 'media', 'seo' ), true ) && ( $oid <= 0 || ! Roles::can_translate_post( $oid ) ) ) {
					continue;
				}
				if ( 'comment' === $otype && ( $oid <= 0 || ! Roles::can_translate_comment( $oid ) ) ) {
					continue;
				}
				if ( 'term' === $otype && ( $oid <= 0 || ! Roles::can_translate_term( $oid ) ) ) {
					continue;
				}
				if ( 'user' === $otype && ( $oid <= 0 || ! Roles::can_translate_user( $oid ) ) ) {
					continue;
				}
				if ( 'archive' === $otype ) {
					$arch_slug = sanitize_key( explode( ':', $fk, 2 )[0] );
					$arch_pto  = '' !== $arch_slug ? get_post_type_object( $arch_slug ) : null;
					if ( ! is_object( $arch_pto ) || ! is_post_type_viewable( $arch_pto ) ) {
						continue;
					}
				}
				$src_plain = $trim_rev( html_entity_decode( wp_strip_all_tags( (string) ( $r['source_text'] ?? '' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				$tr_plain  = $trim_rev( html_entity_decode( wp_strip_all_tags( (string) ( $r['translated_text'] ?? '' ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
				if ( '' === $src_plain || '' === $tr_plain || mb_strlen( $tr_plain, 'UTF-8' ) > 500 ) {
					continue;
				}
				$kind = match ( $otype ) {
					'post'  => 'post_field',
					'site'  => 'site',
					default => $otype,
				};
				$add_rev(
					$tr_plain,
					array(
						'source'     => $src_plain,
						'translated' => $tr_plain,
						'kind'       => $kind,
						'object_id'  => $oid,
						'field_key'  => $fk,
						'is_manual'  => 1 === (int) ( $r['is_manual'] ?? 0 ),
						'is_global'  => false,
					)
				);
			}
		}

		return rest_ensure_response(
			array(
				'ok'               => true,
				'locale'           => $locale,
				'default_locale'   => (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' ),
				'page_key'         => $page_key,
				'post_id'          => $post_id,
				'term_id'          => $term_id,
				'post_fields'      => $post_fields,
				'elementor_fields' => $elementor_fields,
				'extra_fields'     => $extra_fields,
				'site_fields'      => $site_fields,
				'visual_map'       => $visual_bundle['map'],
				'visual_rows'      => $visual_bundle['rows'],
				'reverse_map'      => $reverse_map,
				'statuses'         => $statuses,
			)
		);
	}

	/**
	 * Save manual translation from the Live Visual Page Translator (`is_manual = 1`).
	 * Supports structured fields (`post_field`, `site`, `term`, `comment`, `user`, `archive`, `widget`)
	 * AND strict per-page `visual_string` (plus companion add-on handlers via `multibasa_live_editor_save_extra`).
	 */
	public function save_live_editor_item( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body      = $request->get_json_params();
		$body          = is_array( $raw_body ) ? $raw_body : array();
		$kind          = sanitize_key( (string) ( $body['kind'] ?? 'visual_string' ) );
		$locale        = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$post_id       = absint( $body['post_id'] ?? 0 );
		$object_id     = absint( $body['object_id'] ?? $post_id );
		$page_key      = trim( (string) ( $body['page_key'] ?? '' ) );
		$field_key     = sanitize_text_field( (string) ( $body['field_key'] ?? '' ) );
		$source_text   = (string) ( $body['source_text'] ?? '' );
		$translated    = (string) ( $body['translated_text'] ?? '' );
		$is_global     = ! empty( $body['is_global'] );
		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Bahasa target wajib diisi.' ), 400 );
		}

		// Defense-in-depth authorization guard mirroring `can_save_live_editor_item()` (no edit_others_posts bypass).
		if ( ! Roles::can_translate() ) {
			if ( 'site' === $kind || $is_global ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Hanya Administrator atau Penerjemah yang dapat mengubah elemen global.' ), 403 );
			}
			if ( in_array( $kind, array( 'term', 'comment', 'user', 'archive', 'widget' ), true ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit elemen ini.' ), 403 );
			}
			$addon_auth = apply_filters( 'multibasa_live_editor_save_authorize', null, $kind, is_array( $body ) ? $body : array() );
			if ( false === $addon_auth ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit konten ini.' ), 403 );
			}
			if ( true !== $addon_auth ) {
				$target_post_id = in_array( $kind, array( 'post_field', 'elementor', 'seo', 'slug', 'media' ), true ) && $object_id > 0 ? $object_id : $post_id;
				if ( $target_post_id <= 0 || ! Roles::can_translate_post( $target_post_id ) ) {
					return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit konten ini.' ), 403 );
				}
			}
			if ( 'visual_string' === $kind ) {
				$post_link = get_permalink( $post_id );
				$rel       = is_string( $post_link ) && '' !== $post_link ? $this->plugin->router()->get_canonical_relative_path( $post_link ) : '/';
				$page_key  = \MultiBasa\Database\TranslationRepo::build_page_key( $rel, $post_id, 0 );
			}
		}

		$finish_live_save = function ( array $payload ) use ( $kind, $locale, $post_id, $object_id, $page_key ): \WP_REST_Response {
			$target_pid = $object_id > 0 ? $object_id : $post_id;
			$this->purge_page_caches_for_post( $target_pid );
			if ( function_exists( 'do_action' ) ) {
				do_action( 'multibasa_after_save_translation', $kind, $locale, $target_pid, $page_key );
			}
			return rest_ensure_response( $payload );
		};

		// Allow companion add-ons (e.g., Elementor) to handle extended field kinds cleanly.
		$addon_response = apply_filters( 'multibasa_live_editor_save_extra', null, $kind, is_array( $body ) ? $body : array(), $source_locale );
		if ( $addon_response instanceof \WP_REST_Response ) {
			if ( $addon_response->get_status() < 400 ) {
				$target_pid = $object_id > 0 ? $object_id : $post_id;
				$this->purge_page_caches_for_post( $target_pid );
				if ( function_exists( 'do_action' ) ) {
					do_action( 'multibasa_after_save_translation', $kind, $locale, $target_pid, $page_key );
				}
			}
			return $addon_response;
		}

		if ( 'media' === $kind ) {
			$target_att_id = $object_id > 0 ? $object_id : $post_id;
			if ( $target_att_id <= 0 ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'ID media wajib diisi.' ), 400 );
			}
			$att_post = get_post( $target_att_id );
			if ( ! ( $att_post instanceof \WP_Post ) || 'attachment' !== $att_post->post_type || ! $this->can_read_live_editor_attachment( $att_post ) || ! Roles::can_translate_post( $target_att_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit media ini.' ), 403 );
			}
			$clean = sanitize_text_field( $translated );
			if ( '' === trim( $clean ) ) {
				$this->plugin->translations()->delete_field_for_object( 'media', $target_att_id, 'alt', $locale );
				$this->plugin->translations()->delete_field_for_object( 'post', $target_att_id, '_wp_attachment_image_alt', $locale );
				return $finish_live_save( array( 'ok' => true, 'translated_text' => '', 'deleted' => true ) );
			}
			$src_alt = (string) get_post_meta( $target_att_id, '_wp_attachment_image_alt', true );
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $target_att_id,
					'field_key'       => '_wp_attachment_image_alt',
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src_alt ) ? $src_alt : ( '' !== trim( $source_text ) ? $source_text : (string) $att_post->post_title ),
					'translated_text' => $clean,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return $finish_live_save( array( 'ok' => true, 'translated_text' => $clean, 'deleted' => false ) );
		}

		if ( 'post_field' === $kind ) {
			$target_post_id = $object_id > 0 ? $object_id : $post_id;
			if ( $target_post_id <= 0 || '' === $field_key ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter konten tidak lengkap.' ), 400 );
			}
			if ( ! Roles::can_translate_post( $target_post_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengedit konten ini.' ), 403 );
			}
			$post = get_post( $target_post_id );
			if ( ! ( $post instanceof \WP_Post ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Konten tidak ditemukan.' ), 404 );
			}
			if ( ! in_array( $field_key, array( 'post_title', 'post_excerpt', 'post_content', '_wp_attachment_image_alt' ), true ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Kolom konten tidak didukung.' ), 400 );
			}
			$clean = in_array( $field_key, array( 'post_title', '_wp_attachment_image_alt' ), true )
				? sanitize_text_field( $translated )
				: OutputFilter::sanitize_secondary_html_for_user( $translated );
			if ( '' === trim( $clean ) ) {
				$this->plugin->translations()->delete_field_for_object( 'post', $target_post_id, $field_key, $locale );
				if ( '_wp_attachment_image_alt' === $field_key ) {
					$this->plugin->translations()->delete_field_for_object( 'media', $target_post_id, 'alt', $locale );
				}
				$fallback_text = '';
				if ( 'post_title' === $field_key ) {
					$title_plain = trim( html_entity_decode( wp_strip_all_tags( (string) $post->post_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
					if ( '' !== $title_plain ) {
						$title_link = get_permalink( $target_post_id );
						$title_rel  = is_string( $title_link ) && '' !== $title_link ? $this->plugin->router()->get_canonical_relative_path( $title_link ) : '/';
						$title_pk   = \MultiBasa\Database\TranslationRepo::build_page_key( $title_rel, $target_post_id, 0 );
						$this->plugin->translations()->delete_visual_string_by_source( $title_plain, $locale, $title_pk, false );
						$after_bundle  = $this->plugin->translations()->get_visual_strings( $locale, $title_pk );
						$fallback_text = (string) ( $after_bundle['map'][ $title_plain ] ?? '' );
					}
				}
				return $finish_live_save(
					array(
						'ok'              => true,
						'translated_text' => '',
						'deleted'         => true,
						'fallback_global' => '' !== trim( $fallback_text ),
						'fallback_text'   => $fallback_text,
					)
				);
			}
			$src = match ( $field_key ) {
				'post_title'               => (string) $post->post_title,
				'post_excerpt'             => (string) $post->post_excerpt,
				'post_content'             => (string) $post->post_content,
				'_wp_attachment_image_alt' => (string) get_post_meta( $target_post_id, '_wp_attachment_image_alt', true ),
				default                    => $source_text,
			};
			if ( 'post_title' === $field_key && '' === trim( $src ) && 'nav_menu_item' === $post->post_type ) {
				$m_obj_type = (string) get_post_meta( $target_post_id, '_menu_item_type', true );
				$m_obj_id   = (int) get_post_meta( $target_post_id, '_menu_item_object_id', true );
				if ( 'post_type' === $m_obj_type && $m_obj_id > 0 ) {
					$src = (string) get_the_title( $m_obj_id );
				} elseif ( 'taxonomy' === $m_obj_type && $m_obj_id > 0 ) {
					$m_term = get_term( $m_obj_id );
					$src    = ( $m_term instanceof \WP_Term ) ? (string) $m_term->name : '';
				}
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $target_post_id,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src ) ? $src : $clean,
					'translated_text' => $clean,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return $finish_live_save( array( 'ok' => true, 'translated_text' => $clean, 'deleted' => false ) );
		}

		if ( in_array( $kind, array( 'term', 'comment', 'user', 'archive' ), true ) ) {
			if ( '' === $field_key ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Kolom item wajib diisi.' ), 400 );
			}
			$raw_id     = 'archive' === $kind ? explode( ':', $field_key, 2 )[0] : (string) $object_id;
			$source_map = $this->resolve_authoritative_item_source_map( $kind, $raw_id );
			if ( $source_map instanceof \WP_REST_Response ) {
				return $source_map;
			}
			if ( ! array_key_exists( $field_key, $source_map ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Kolom item tidak valid.' ), 400 );
			}
			$auth_src = $source_map[ $field_key ];
			if ( '' === trim( $auth_src ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks sumber tidak tersedia untuk item ini.' ), 400 );
			}
			$is_plain_item = in_array( $field_key, array( 'name', 'title' ), true )
				|| ( 'archive' === $kind && str_ends_with( $field_key, ':label' ) );
			$clean         = $is_plain_item
				? sanitize_text_field( $translated )
				: wp_kses_post( $translated );
			$target_oid    = 'archive' === $kind ? 0 : $object_id;
			if ( '' === trim( $clean ) ) {
				$this->plugin->translations()->delete_field_for_object( $kind, $target_oid, $field_key, $locale );
				return $finish_live_save( array( 'ok' => true, 'translated_text' => '', 'deleted' => true ) );
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => $kind,
					'object_id'       => $target_oid,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => $auth_src,
					'translated_text' => $clean,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return $finish_live_save( array( 'ok' => true, 'translated_text' => $clean, 'deleted' => false ) );
		}

		if ( 'widget' === $kind ) {
			if ( ! Roles::can_manage() ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Hanya Administrator yang dapat mengubah terjemahan widget situs.' ), 403 );
			}
			if ( ! in_array( $field_key, array( 'title', 'content' ), true ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Kolom widget tidak didukung.' ), 400 );
			}
			$clean = 'title' === $field_key ? sanitize_text_field( $translated ) : wp_kses_post( $translated );
			$src   = 'title' === $field_key ? sanitize_text_field( $source_text ) : wp_kses_post( $source_text );
			if ( '' === trim( $src ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks sumber tidak boleh kosong.' ), 400 );
			}
			if ( '' === trim( $clean ) ) {
				$this->plugin->translations()->delete_by_source( $src, $locale, 'widget', 0, $field_key );
				return $finish_live_save( array( 'ok' => true, 'translated_text' => '', 'deleted' => true ) );
			}
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'widget',
					'object_id'       => 0,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => $src,
					'translated_text' => $clean,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return $finish_live_save( array( 'ok' => true, 'translated_text' => $clean, 'deleted' => false ) );
		}

		if ( 'site' === $kind ) {
			if ( ! Roles::can_manage() ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Hanya Administrator yang dapat mengubah identitas situs.' ), 403 );
			}
			if ( ! in_array( $field_key, array( 'blogname', 'blogdescription' ), true ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Kolom identitas situs tidak didukung.' ), 400 );
			}
			$clean = sanitize_text_field( $translated );
			if ( '' === trim( $clean ) ) {
				$this->plugin->translations()->delete_field_for_object( 'site', 0, $field_key, $locale );
				return $finish_live_save( array( 'ok' => true, 'translated_text' => '', 'deleted' => true ) );
			}
			$src = (string) get_option( $field_key, $source_text );
			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'site',
					'object_id'       => 0,
					'field_key'       => $field_key,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => '' !== trim( $src ) ? $src : $clean,
					'translated_text' => $clean,
					'status'          => 'published',
					'is_manual'       => 1,
					'provider'        => 'manual',
				),
				true
			);
			return $finish_live_save( array( 'ok' => true, 'translated_text' => $clean, 'deleted' => false ) );
		}

		if ( 'visual_string' !== $kind ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Jenis elemen tidak didukung.' ), 400 );
		}

		if ( $is_global && ! Roles::can_translate() ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah elemen global.' ), 403 );
		}

		if ( ! $is_global && $post_id > 0 ) {
			$post_link = get_permalink( $post_id );
			$rel       = is_string( $post_link ) && '' !== $post_link ? $this->plugin->router()->get_canonical_relative_path( $post_link ) : '/';
			$page_key  = \MultiBasa\Database\TranslationRepo::build_page_key( $rel, $post_id, 0 );
		}
		if ( ! $is_global && ! $this->is_page_key_authorized( $post_id, 0, $page_key ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah visual strings pada target tersebut.' ), 403 );
		}
		$is_image = ! empty( $body['is_image'] );
		$is_url   = ! empty( $body['is_url'] );
		$is_html  = ! empty( $body['is_html'] );
		if ( $is_image || $is_url ) {
			$clean_src = OutputFilter::validate_rest_visual_url( $source_text, $is_image );
			$clean_tr  = '' !== trim( $translated ) ? OutputFilter::validate_rest_visual_url( $translated, $is_image ) : '';
			if ( '' !== trim( $translated ) && '' === $clean_tr ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'URL tujuan tidak valid atau mengandung karakter/protokol tidak aman.' ), 400 );
			}
		} elseif ( $is_html ) {
			$clean_src = trim( wp_kses_post( $source_text ) );
			$clean_tr  = trim( wp_kses_post( $translated ) );
		} else {
			$raw_plain = html_entity_decode( wp_strip_all_tags( $source_text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$clean_src = preg_replace( '/^[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+|[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+$/u', '', $raw_plain );
			$clean_src = is_string( $clean_src ) ? $clean_src : trim( $raw_plain );
			$clean_tr  = sanitize_textarea_field( wp_strip_all_tags( $translated ) );
		}
		if ( '' === $clean_src ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks atau URL sumber tidak boleh kosong.' ), 400 );
		}
		if ( '' === $page_key ) {
			$page_key = \MultiBasa\Database\TranslationRepo::build_page_key( '/', $post_id, 0 );
		}

		$rendered_text = (string) ( $body['rendered_text'] ?? '' );
		$item_region   = sanitize_key( (string) ( $body['region'] ?? '' ) );
		$allow_post_html_patch = ! $is_global
			&& $post_id > 0
			&& ! $is_image
			&& ! $is_url
			&& ! $is_html
			&& ( '' === $item_region || 'content' === $item_region )
			&& Roles::can_translate_post( $post_id );

		if ( '' === trim( $clean_tr ) ) {
			$this->plugin->translations()->delete_visual_string_by_source( $clean_src, $locale, $page_key, $is_global );
			$patched_post = false;
			if ( $allow_post_html_patch ) {
				$patched_post = $this->patch_post_html_field_segments( $post_id, $locale, $source_locale, $clean_src, '', true, $rendered_text );
			}
			$fallback_text = '';
			if ( ! $is_global ) {
				$after_bundle  = $this->plugin->translations()->get_visual_strings( $locale, $page_key );
				$fallback_text = (string) ( $after_bundle['map'][ $clean_src ] ?? '' );
			}
			return $finish_live_save(
				array(
					'ok'                 => true,
					'translated_text'    => '',
					'deleted'            => true,
					'patched_post_field' => $patched_post,
					'fallback_global'    => '' !== trim( $fallback_text ),
					'fallback_text'      => $fallback_text,
					'page_key'           => $page_key,
					'is_global'          => $is_global,
				)
			);
		}

		if ( $allow_post_html_patch ) {
			$patched_post = $this->patch_post_html_field_segments( $post_id, $locale, $source_locale, $clean_src, $clean_tr, false, $rendered_text );
			if ( $patched_post ) {
				$this->plugin->translations()->delete_visual_string_by_source( $clean_src, $locale, $page_key, false );
				return $finish_live_save(
					array(
						'ok'                 => true,
						'translated_text'    => $clean_tr,
						'deleted'            => false,
						'patched_post_field' => true,
						'page_key'           => $page_key,
						'is_global'          => false,
					)
				);
			}
		}

		$this->plugin->translations()->upsert_visual_string(
			$clean_src,
			$clean_tr,
			$locale,
			$source_locale,
			$page_key,
			$is_global,
			true,
			'manual',
			true
		);

		return $finish_live_save(
			array(
				'ok'              => true,
				'translated_text' => $clean_tr,
				'deleted'         => false,
				'page_key'        => $page_key,
				'is_global'       => $is_global,
			)
		);
	}

	/**
	 * Patch or revert a matching inner text/attribute segment inside a translated post HTML field
	 * (`post_content`, `post_excerpt`) so Live Visual Editor edits and clears persist across reloads.
	 *
	 * @param int    $post_id           Target post ID.
	 * @param string $locale            Target locale.
	 * @param string $source_locale     Source locale.
	 * @param string $source_plain      Original default-language plain text.
	 * @param string $replacement_plain New manual plain-text translation (ignored when `$revert_to_source` is true).
	 * @param bool   $revert_to_source  Whether to revert the matched segment back to its original default-language text.
	 * @param string $rendered_plain    Optional currently rendered text fallback when HTML segment counts drifted.
	 * @return bool True if at least one `post_content` or `post_excerpt` translation row was updated/deleted.
	 */
	private function patch_post_html_field_segments(
		int $post_id,
		string $locale,
		string $source_locale,
		string $source_plain,
		string $replacement_plain,
		bool $revert_to_source = false,
		string $rendered_plain = ''
	): bool {
		if ( $post_id <= 0 || ! Roles::can_translate_post( $post_id ) ) {
			return false;
		}
		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return false;
		}
		$rows = $this->plugin->translations()->get_for_object( 'post', $post_id, $locale );
		if ( empty( $rows ) ) {
			return false;
		}

		$norm = static function ( string $s ): string {
			$decoded = html_entity_decode( wp_strip_all_tags( $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$clean   = preg_replace( '/[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+/u', ' ', $decoded );
			return trim( is_string( $clean ) ? $clean : $decoded );
		};

		$needle_src = $norm( $source_plain );
		$needle_ren = $norm( $rendered_plain );
		if ( '' === $needle_src && '' === $needle_ren ) {
			return false;
		}

		$tokenizer = new HtmlTokenizer();
		$changed   = false;

		foreach ( array( 'post_content', 'post_excerpt' ) as $field ) {
			$tr_row   = $rows[ $field ] ?? null;
			$tr_html  = is_array( $tr_row ) ? (string) ( $tr_row['translated_text'] ?? '' ) : '';
			$src_html = 'post_content' === $field ? (string) $post->post_content : (string) $post->post_excerpt;
			if ( '' === trim( $tr_html ) || '' === trim( $src_html ) ) {
				continue;
			}

			if ( ! $tokenizer->contains_html( $tr_html ) ) {
				if ( ( '' !== $needle_src && $norm( $src_html ) === $needle_src ) || ( '' !== $needle_ren && $norm( $tr_html ) === $needle_ren ) ) {
					if ( $revert_to_source ) {
						$this->plugin->translations()->delete_field_for_object( 'post', $post_id, $field, $locale );
					} else {
						$this->plugin->translations()->upsert(
							array(
								'object_type'     => 'post',
								'object_id'       => $post_id,
								'field_key'       => $field,
								'source_locale'   => $source_locale,
								'target_locale'   => $locale,
								'source_text'     => $src_html,
								'translated_text' => sanitize_textarea_field( wp_strip_all_tags( $replacement_plain ) ),
								'status'          => 'published',
								'is_manual'       => 1,
								'provider'        => 'manual',
							),
							true
						);
					}
					$changed = true;
				}
				continue;
			}

			$src_parsed = $tokenizer->parse_html_segments( $src_html );
			$tr_parsed  = $tokenizer->parse_html_segments( $tr_html );
			$src_list   = array_values( $src_parsed['segments'] );
			$tr_keys    = array_keys( $tr_parsed['segments'] );
			$tr_list    = array_values( $tr_parsed['segments'] );
			$patches    = array();

			if ( count( $src_list ) > 0 && count( $src_list ) === count( $tr_list ) ) {
				$seg_total = count( $src_list );
				for ( $i = 0; $i < $seg_total; ++$i ) {
					$s_raw  = (string) ( $src_list[ $i ]['text'] ?? '' );
					$t_raw  = (string) ( $tr_list[ $i ]['text'] ?? '' );
					$s_norm = $norm( $s_raw );
					$t_norm = $norm( $t_raw );
					if ( '' !== $needle_src && $s_norm === $needle_src ) {
						$target_val = $revert_to_source ? $s_raw : $replacement_plain;
						if ( $norm( $target_val ) !== $t_norm ) {
							$patches[ $tr_keys[ $i ] ] = $target_val;
						}
					}
				}
			} elseif ( '' !== $needle_ren ) {
				$orig_seg_raw = '';
				if ( '' !== $needle_src ) {
					foreach ( $src_list as $src_seg ) {
						$cand = (string) ( $src_seg['text'] ?? '' );
						if ( $norm( $cand ) === $needle_src ) {
							$orig_seg_raw = $cand;
							break;
						}
					}
				}
				$tr_total = count( $tr_list );
				for ( $i = 0; $i < $tr_total; ++$i ) {
					$t_norm = $norm( (string) ( $tr_list[ $i ]['text'] ?? '' ) );
					if ( $t_norm === $needle_ren ) {
						$patches[ $tr_keys[ $i ] ] = $revert_to_source
							? ( '' !== $orig_seg_raw ? $orig_seg_raw : $source_plain )
							: $replacement_plain;
					}
				}
			}

			if ( empty( $patches ) ) {
				continue;
			}

			$updated_html = $tokenizer->apply_and_serialize( $tr_parsed['dom'], $tr_parsed['segments'], $patches );
			$updated_html = OutputFilter::sanitize_secondary_html_for_user( $updated_html );
			if ( '' === trim( $updated_html ) ) {
				continue;
			}

			$this->plugin->translations()->upsert(
				array(
					'object_type'     => 'post',
					'object_id'       => $post_id,
					'field_key'       => $field,
					'source_locale'   => $source_locale,
					'target_locale'   => $locale,
					'source_text'     => $src_html,
					'translated_text' => $updated_html,
					'status'          => 'published',
					'is_manual'       => $revert_to_source ? (int) ( $tr_row['is_manual'] ?? 0 ) : 1,
					'provider'        => $revert_to_source ? (string) ( $tr_row['provider'] ?? 'manual' ) : 'manual',
				),
				true
			);
			$changed = true;
		}

		return $changed;
	}

	/**
	 * Safely purge popular WordPress page caches for a post/homepage after manual translation edits.
	 *
	 * @param int $post_id Optional post ID (`0` purges site/home cache when supported).
	 */
	private function purge_page_caches_for_post( int $post_id = 0 ): void {
		if ( $post_id > 0 && function_exists( 'clean_post_cache' ) ) {
			clean_post_cache( $post_id );
		}
		if ( function_exists( 'do_action' ) ) {
			if ( $post_id > 0 ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official LiteSpeed Cache purge hook.
				do_action( 'litespeed_purge_post', $post_id );
			} else {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official LiteSpeed Cache purge hook.
				do_action( 'litespeed_purge_all' );
			}
		}
		if ( $post_id > 0 && function_exists( 'rocket_clean_post' ) ) {
			rocket_clean_post( $post_id );
		} elseif ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( $post_id > 0 && function_exists( 'w3tc_flush_post' ) ) {
			w3tc_flush_post( $post_id );
		}
		if ( $post_id > 0 && function_exists( 'wp_cache_post_change' ) ) {
			wp_cache_post_change( $post_id );
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
	}

	/**
	 * Permission callback for listing images inside Live Translate.
	 *
	 * Listing policy is intentionally distinct from upload: authenticated translators
	 * and editors may browse readable attachments without possessing `upload_files`.
	 */
	public function can_list_live_editor_media( ?\WP_REST_Request $request = null ): bool {
		unset( $request );
		if ( ! is_user_logged_in() ) {
			return false;
		}
		return Roles::can_translate() || current_user_can( 'upload_files' );
	}

	/**
	 * Permission callback for uploading images inside Live Translate.
	 *
	 * Independent upload policy: requires `upload_files` directly rather than
	 * delegating or reusing the GET listing capability as an upload grant.
	 */
	public function can_upload_live_editor_media( ?\WP_REST_Request $request = null ): bool {
		if ( ! is_user_logged_in() || ! current_user_can( 'upload_files' ) ) {
			return false;
		}
		return Roles::can_translate() || current_user_can( 'edit_posts' );
	}

	/**
	 * Check object-level read access for an attachment and its parent post.
	 *
	 * Attachment URLs, thumbnails, and titles are all treated as protected object
	 * data. `read_post` is checked on both attachment and parent (including
	 * password-protected and missing/trashed parent guards) so private/draft/trashed
	 * parents cannot be reached through an inherited attachment, search, or pagination.
	 */
	private function can_read_live_editor_attachment( \WP_Post $attachment ): bool {
		$attachment_id = (int) $attachment->ID;
		if (
			$attachment_id <= 0
			|| 'attachment' !== $attachment->post_type
			|| 'inherit' !== $attachment->post_status
			|| ! current_user_can( 'read_post', $attachment_id )
		) {
			return false;
		}

		$parent_id = (int) $attachment->post_parent;
		if ( $parent_id <= 0 ) {
			return true;
		}
		if ( $parent_id === $attachment_id ) {
			return false;
		}

		$parent = get_post( $parent_id );
		if ( ! ( $parent instanceof \WP_Post ) ) {
			return false;
		}
		if ( in_array( (string) $parent->post_status, array( 'trash', 'auto-draft' ), true ) ) {
			return false;
		}
		if ( ! current_user_can( 'read_post', $parent_id ) ) {
			return false;
		}
		if ( ! current_user_can( 'edit_post', $parent_id ) ) {
			if ( 'publish' !== (string) $parent->post_status || '' !== (string) $parent->post_password ) {
				return false;
			}
			if ( function_exists( 'is_post_type_viewable' ) && ! is_post_type_viewable( (string) $parent->post_type ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Sanitize and strictly bound pagination, search, sorting, and cursor parameters
	 * for Live Editor Media Library listing.
	 *
	 * @return array<string, mixed>
	 */
	private function sanitize_media_list_params( \WP_REST_Request $request ): array {
		$raw_search = trim( sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) ) );
		$search     = function_exists( 'mb_substr' )
			? (string) mb_substr( $raw_search, 0, 120, 'UTF-8' )
			: substr( $raw_search, 0, 120 );

		$raw_page     = $request->get_param( 'page' );
		$page_int     = ( null === $raw_page || '' === (string) $raw_page ) ? 1 : (int) $raw_page;
		$page         = $page_int <= 0 ? 1 : min( self::MEDIA_MAX_PAGE, $page_int );
		$raw_per_page = $request->get_param( 'per_page' );
		$per_page     = ( null === $raw_per_page || '' === (string) $raw_per_page )
			? self::MEDIA_DEFAULT_PER_PAGE
			: max( 1, min( self::MEDIA_MAX_PER_PAGE, (int) $raw_per_page ) );

		$raw_orderby = sanitize_key( (string) ( $request->get_param( 'orderby' ) ?: 'date' ) );
		$orderby     = in_array( $raw_orderby, array( 'date', 'title', 'id' ), true ) ? $raw_orderby : 'date';
		$raw_order   = strtoupper( sanitize_key( (string) ( $request->get_param( 'order' ) ?: 'DESC' ) ) );
		$order       = 'ASC' === $raw_order ? 'ASC' : 'DESC';

		return array(
			'search'   => $search,
			'page'     => $page,
			'per_page' => $per_page,
			'orderby'  => $orderby,
			'order'    => $order,
			'cursor'   => trim( (string) ( $request->get_param( 'cursor' ) ?: '' ) ),
		);
	}

	/**
	 * Determine whether the current user holds a specific post-type meta capability
	 * (`read_private_posts` or `edit_others_posts`) for any public post type.
	 */
	private function current_user_can_any_parent_cap( string $cap_key ): bool {
		if ( current_user_can( $cap_key ) ) {
			return true;
		}
		if ( ! function_exists( 'get_post_types' ) ) {
			return false;
		}
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		if ( ! is_array( $post_types ) ) {
			return false;
		}
		foreach ( $post_types as $pto ) {
			if ( is_object( $pto ) && isset( $pto->cap->$cap_key ) && is_string( $pto->cap->$cap_key ) && '' !== $pto->cap->$cap_key ) {
				if ( current_user_can( $pto->cap->$cap_key ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Pre-prime parent post objects in one batch to eliminate N+1 parent lookups.
	 *
	 * @param array<int, \WP_Post> $attachments Attachment objects.
	 */
	private function prime_attachment_parents( array $attachments ): void {
		if ( empty( $attachments ) || ! function_exists( '_prime_post_caches' ) ) {
			return;
		}
		$parent_ids = array();
		foreach ( $attachments as $att ) {
			if ( $att instanceof \WP_Post && (int) $att->post_parent > 0 ) {
				$parent_ids[] = (int) $att->post_parent;
			}
		}
		$parent_ids = array_values( array_unique( $parent_ids ) );
		if ( ! empty( $parent_ids ) ) {
			_prime_post_caches( $parent_ids, false, false );
		}
	}

	/**
	 * Seal an opaque authenticated keyset cursor bound to user, sort order, and search string
	 * without exposing underlying attachment IDs, titles, or dates to base64 inspection.
	 */
	private function build_media_cursor( \WP_Post $last_att, string $orderby, string $order, string $search ): string {
		$val = match ( $orderby ) {
			'title' => (string) $last_att->post_title,
			'id'    => (string) (int) $last_att->ID,
			default => (string) $last_att->post_date,
		};
		$uid          = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$search_hash  = hash( 'sha256', $search );
		$payload_data = array(
			'v'   => 2,
			'u'   => $uid,
			'ob'  => $orderby,
			'o'   => $order,
			'sh'  => $search_hash,
			'val' => $val,
			'id'  => (int) $last_att->ID,
		);
		$json   = (string) wp_json_encode( $payload_data );
		$secret = function_exists( 'wp_salt' ) ? (string) wp_salt( 'auth' ) : ( defined( 'AUTH_KEY' ) ? (string) AUTH_KEY : 'mlbs' );

		if (
			function_exists( 'openssl_encrypt' )
			&& function_exists( 'openssl_get_cipher_methods' )
			&& in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true )
		) {
			$key = hash( 'sha256', $secret . '|mlbs_media_cursor_v2', true );
			$iv  = random_bytes( 12 );
			$aad = $uid . '|' . $orderby . '|' . $order . '|' . $search_hash;
			$tag = '';
			$ct  = openssl_encrypt( $json, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $aad, 16 );
			if ( false !== $ct && 16 === strlen( $tag ) ) {
				return 'v2.' . bin2hex( $iv ) . '.' . bin2hex( $tag ) . '.' . bin2hex( $ct );
			}
		}

		// Fallback if OpenSSL AES-GCM is absent: store payload server-side in a short-lived transient keyed by HMAC token.
		$nonce = bin2hex( random_bytes( 16 ) );
		if ( function_exists( 'set_transient' ) ) {
			set_transient( 'mlbs_mc_' . $nonce, $payload_data, HOUR_IN_SECONDS );
		}
		$sig = hash_hmac( 'sha256', 't2:' . $nonce . ':' . $uid . ':' . $orderby . ':' . $order . ':' . $search_hash, $secret );
		return 't2.' . $nonce . '.' . $sig;
	}

	/**
	 * Verify and decode a caller-supplied opaque keyset cursor.
	 *
	 * @return array<string, mixed>|null Null when empty, `['invalid' => true]` if tampered/mismatched.
	 */
	private function parse_media_cursor( string $cursor, string $orderby, string $order, string $search ): ?array {
		if ( '' === $cursor ) {
			return null;
		}
		$uid         = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$search_hash = hash( 'sha256', $search );
		$secret      = function_exists( 'wp_salt' ) ? (string) wp_salt( 'auth' ) : ( defined( 'AUTH_KEY' ) ? (string) AUTH_KEY : 'mlbs' );
		$hex_decode  = static function ( string $encoded ): string|false {
			if ( '' === $encoded || 0 !== ( strlen( $encoded ) % 2 ) || 1 !== preg_match( '/^[a-f0-9]+$/', $encoded ) ) {
				return false;
			}
			return hex2bin( $encoded );
		};

		$decoded = null;
		if ( str_starts_with( $cursor, 'v2.' ) ) {
			$parts = explode( '.', $cursor, 4 );
			if (
				4 !== count( $parts )
				|| ! function_exists( 'openssl_decrypt' )
				|| ! function_exists( 'openssl_get_cipher_methods' )
				|| ! in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true )
			) {
				return array( 'invalid' => true );
			}
			$iv  = $hex_decode( $parts[1] );
			$tag = $hex_decode( $parts[2] );
			$ct  = $hex_decode( $parts[3] );
			if ( false === $iv || false === $tag || false === $ct || 12 !== strlen( $iv ) || 16 !== strlen( $tag ) ) {
				return array( 'invalid' => true );
			}
			$key       = hash( 'sha256', $secret . '|mlbs_media_cursor_v2', true );
			$aad       = $uid . '|' . $orderby . '|' . $order . '|' . $search_hash;
			$plaintext = openssl_decrypt( $ct, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, $aad );
			if ( false === $plaintext ) {
				return array( 'invalid' => true );
			}
			$decoded = json_decode( $plaintext, true );
		} elseif ( str_starts_with( $cursor, 't2.' ) ) {
			$parts = explode( '.', $cursor, 3 );
			if ( 3 !== count( $parts ) || 1 !== preg_match( '/^[a-f0-9]{32}$/', $parts[1] ) ) {
				return array( 'invalid' => true );
			}
			$expected = hash_hmac( 'sha256', 't2:' . $parts[1] . ':' . $uid . ':' . $orderby . ':' . $order . ':' . $search_hash, $secret );
			if ( ! hash_equals( $expected, $parts[2] ) ) {
				return array( 'invalid' => true );
			}
			$decoded = function_exists( 'get_transient' ) ? get_transient( 'mlbs_mc_' . $parts[1] ) : false;
		} else {
			return array( 'invalid' => true );
		}

		if (
			! is_array( $decoded )
			|| 2 !== (int) ( $decoded['v'] ?? 0 )
			|| (int) ( $decoded['u'] ?? -1 ) !== $uid
			|| (string) ( $decoded['ob'] ?? '' ) !== $orderby
			|| (string) ( $decoded['o'] ?? '' ) !== $order
			|| (string) ( $decoded['sh'] ?? '' ) !== $search_hash
			|| (int) ( $decoded['id'] ?? 0 ) <= 0
		) {
			return array( 'invalid' => true );
		}

		return array(
			'val' => (string) ( $decoded['val'] ?? '' ),
			'id'  => (int) $decoded['id'],
		);
	}

	/**
	 * Fetch one bounded candidate batch `(attachment_id => parent_id)` pushed down
	 * with SQL parent visibility and optional keyset seek constraints (+1 lookahead
	 * row detects whether DB candidates continue beyond this batch without counting restricted items).
	 *
	 * @param array<string, mixed>|null $cursor Decoded keyset cursor.
	 * @return array{items: array<int, int>, db_has_more: bool}
	 */
	private function fetch_media_candidate_batch(
		string $search,
		string $orderby,
		string $order,
		int $offset,
		int $batch_limit,
		?array $cursor = null
	): array {
		global $wpdb;

		$user_id          = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$can_edit_others  = $this->current_user_can_any_parent_cap( 'edit_others_posts' ) ? 1 : 0;
		$can_read_private = $this->current_user_can_any_parent_cap( 'read_private_posts' ) ? 1 : 0;
		$batch_limit      = max( 1, min( 96, $batch_limit ) );
		$offset           = max( 0, $offset );
		$wp_orderby       = 'id' === $orderby ? 'ID' : $orderby;

		$join_filter = static function ( string $join, \WP_Query $q ) use ( $wpdb ): string {
			if ( empty( $q->query_vars['mlbs_media_auth_filter'] ) ) {
				return $join;
			}
			return $join . $wpdb->prepare(
				' LEFT JOIN %i AS mlbs_p ON ( %i.post_parent = mlbs_p.ID )',
				$wpdb->posts,
				$wpdb->posts
			);
		};

		$where_filter = static function ( string $where, \WP_Query $q ) use (
			$wpdb,
			$user_id,
			$can_edit_others,
			$can_read_private,
			$orderby,
			$order,
			$cursor
		): string {
			if ( empty( $q->query_vars['mlbs_media_auth_filter'] ) ) {
				return $where;
			}

			// Push parent-post visibility down into SQL while still honoring WordPress
			// capabilities (unattached inherit, published non-passworded, own, private/others caps).
			$where .= $wpdb->prepare(
				" AND (
					%i.post_parent = 0
					OR (
						mlbs_p.ID IS NOT NULL
						AND mlbs_p.post_status NOT IN ('trash', 'auto-draft')
						AND (
							( mlbs_p.post_status = 'publish' AND ( mlbs_p.post_password = '' OR %d = 1 OR ( %d > 0 AND mlbs_p.post_author = %d ) ) )
							OR ( mlbs_p.post_status = 'private' AND ( %d = 1 OR ( %d > 0 AND mlbs_p.post_author = %d ) ) )
							OR ( mlbs_p.post_status NOT IN ('publish', 'private') AND ( %d = 1 OR ( %d > 0 AND mlbs_p.post_author = %d ) ) )
						)
					)
				)",
				$wpdb->posts,
				$can_edit_others,
				$user_id,
				$user_id,
				$can_read_private,
				$user_id,
				$user_id,
				$can_edit_others,
				$user_id,
				$user_id
			);

			if ( is_array( $cursor ) && ! empty( $cursor['id'] ) ) {
				$cid = (int) $cursor['id'];
				$val = (string) ( $cursor['val'] ?? '' );
				if ( 'id' === $orderby ) {
					$where .= 'ASC' === $order
						? $wpdb->prepare( ' AND %i.ID > %d', $wpdb->posts, $cid )
						: $wpdb->prepare( ' AND %i.ID < %d', $wpdb->posts, $cid );
				} elseif ( 'title' === $orderby ) {
					$where .= 'ASC' === $order
						? $wpdb->prepare( ' AND ( %i.post_title > %s OR ( %i.post_title = %s AND %i.ID > %d ) )', $wpdb->posts, $val, $wpdb->posts, $val, $wpdb->posts, $cid )
						: $wpdb->prepare( ' AND ( %i.post_title < %s OR ( %i.post_title = %s AND %i.ID < %d ) )', $wpdb->posts, $val, $wpdb->posts, $val, $wpdb->posts, $cid );
				} else {
					$where .= 'ASC' === $order
						? $wpdb->prepare( ' AND ( %i.post_date > %s OR ( %i.post_date = %s AND %i.ID > %d ) )', $wpdb->posts, $val, $wpdb->posts, $val, $wpdb->posts, $cid )
						: $wpdb->prepare( ' AND ( %i.post_date < %s OR ( %i.post_date = %s AND %i.ID < %d ) )', $wpdb->posts, $val, $wpdb->posts, $val, $wpdb->posts, $cid );
				}
			}

			return $where;
		};

		add_filter( 'posts_join', $join_filter, 10, 2 );
		add_filter( 'posts_where', $where_filter, 10, 2 );
		try {
			$query = new \WP_Query(
				array(
					'post_type'              => 'attachment',
					'post_status'            => 'inherit',
					'post_mime_type'         => self::ALLOWED_MEDIA_MIME_TYPES,
					'posts_per_page'         => $batch_limit + 1,
					'offset'                 => is_array( $cursor ) ? 0 : $offset,
					's'                      => $search,
					'orderby'                => array(
						$wp_orderby => $order,
						'ID'        => $order,
					),
					'fields'                 => 'id=>parent',
					'no_found_rows'          => true,
					'cache_results'          => false,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'lazy_load_term_meta'    => false,
					'mlbs_media_auth_filter' => true,
				)
			);
		} finally {
			remove_filter( 'posts_join', $join_filter, 10 );
			remove_filter( 'posts_where', $where_filter, 10 );
		}

		$map = array();
		if ( is_array( $query->posts ) ) {
			foreach ( $query->posts as $key => $row ) {
				if ( is_object( $row ) && isset( $row->ID ) ) {
					$map[ (int) $row->ID ] = (int) ( $row->post_parent ?? 0 );
				} elseif ( is_int( $key ) && $key > 0 ) {
					$map[ $key ] = (int) $row;
				}
			}
		}

		$db_has_more = count( $map ) > $batch_limit;
		return array(
			'items'       => $db_has_more ? array_slice( $map, 0, $batch_limit, true ) : $map,
			'db_has_more' => $db_has_more,
		);
	}

	/**
	 * List readable WordPress Media Library images for the Live Translate Image Picker modal.
	 *
	 * Uses strictly bounded SQL batches, bulk cache priming (zero N+1), object-level
	 * attachment + parent capability filtering, and leak-free continuation pagination
	 * even when `MEDIA_MAX_BATCHES` is reached before filling `$per_page`.
	 */
	public function list_live_editor_media( \WP_REST_Request $request ): \WP_REST_Response {
		$params   = $this->sanitize_media_list_params( $request );
		$search   = (string) $params['search'];
		$page     = (int) $params['page'];
		$per_page = (int) $params['per_page'];
		$orderby  = (string) $params['orderby'];
		$order    = (string) $params['order'];

		$cursor = $this->parse_media_cursor( (string) $params['cursor'], $orderby, $order, $search );
		if ( is_array( $cursor ) && ! empty( $cursor['invalid'] ) ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => 'Parameter cursor media tidak valid.',
				),
				400
			);
		}

		$using_cursor         = is_array( $cursor );
		$seek_cursor          = $using_cursor ? $cursor : null;
		$skip_remaining       = $using_cursor ? 0 : ( $page - 1 ) * $per_page;
		$target_collect       = $per_page + 1; // +1 lookahead determines has_more without counting restricted items.
		$batch_limit          = min( 96, max( 48, $per_page * 2 ) );
		$max_batches          = function_exists( 'apply_filters' )
			? max( 1, min( self::MEDIA_MAX_BATCHES, (int) apply_filters( 'multibasa_live_editor_media_max_batches', self::MEDIA_MAX_BATCHES ) ) )
			: self::MEDIA_MAX_BATCHES;
		$batches_run          = 0;
		$authorized_page_atts = array();
		$authorized_collected = 0;
		$authorized_seen      = 0;
		$has_more             = false;
		$hit_batch_cap        = false;
		$last_scanned_att     = null;

		while ( $batches_run < $max_batches && $authorized_collected < $target_collect ) {
			++$batches_run;
			$batch_res   = $this->fetch_media_candidate_batch(
				$search,
				$orderby,
				$order,
				0,
				$batch_limit,
				$seek_cursor
			);
			$batch_map   = is_array( $batch_res['items'] ?? null ) ? $batch_res['items'] : array();
			$db_has_more = ! empty( $batch_res['db_has_more'] );
			$raw_count   = count( $batch_map );
			if ( 0 === $raw_count ) {
				break;
			}

			$att_ids    = array_map( 'intval', array_keys( $batch_map ) );
			$parent_ids = array_values( array_filter( array_map( 'intval', array_values( $batch_map ) ) ) );
			if ( function_exists( '_prime_post_caches' ) ) {
				_prime_post_caches( array_values( array_unique( array_merge( $att_ids, $parent_ids ) ) ), false, false );
			}

			$last_raw_att = null;
			foreach ( $att_ids as $att_id ) {
				$att = get_post( $att_id );
				if ( ! ( $att instanceof \WP_Post ) ) {
					continue;
				}
				$last_raw_att     = $att;
				$last_scanned_att = $att;
				if ( ! in_array( (string) $att->post_mime_type, self::ALLOWED_MEDIA_MIME_TYPES, true ) ) {
					continue;
				}
				if ( ! $this->can_read_live_editor_attachment( $att ) ) {
					continue;
				}

				++$authorized_seen;
				if ( $skip_remaining > 0 ) {
					--$skip_remaining;
					continue;
				}

				$authorized_page_atts[] = $att;
				++$authorized_collected;
				if ( $authorized_collected >= $target_collect ) {
					$has_more = true;
					break;
				}
			}

			if ( $has_more || ! $db_has_more || ! ( $last_raw_att instanceof \WP_Post ) ) {
				break;
			}

			if ( $batches_run >= $max_batches ) {
				$hit_batch_cap = true;
				break;
			}

			$seek_cursor = array(
				'val' => match ( $orderby ) {
					'title' => (string) $last_raw_att->post_title,
					'id'    => (string) (int) $last_raw_att->ID,
					default => (string) $last_raw_att->post_date,
				},
				'id'  => (int) $last_raw_att->ID,
			);
		}

		$page_atts = array_slice( $authorized_page_atts, 0, $per_page );
		if ( ! empty( $page_atts ) && function_exists( 'update_meta_cache' ) ) {
			$page_ids = array_map( static fn( \WP_Post $p ): int => (int) $p->ID, $page_atts );
			update_meta_cache( 'post', $page_ids );
		}

		$items = array();
		foreach ( $page_atts as $att ) {
			$full_url  = (string) wp_get_attachment_url( (int) $att->ID );
			$thumb_arr = wp_get_attachment_image_src( (int) $att->ID, 'medium' );
			$thumb_url = is_array( $thumb_arr ) && ! empty( $thumb_arr[0] ) ? (string) $thumb_arr[0] : $full_url;
			if ( '' === $full_url ) {
				continue;
			}
			$items[] = array(
				'id'    => (int) $att->ID,
				'title' => '' !== trim( (string) $att->post_title ) ? (string) $att->post_title : basename( $full_url ),
				'url'   => esc_url_raw( $full_url ),
				'thumb' => esc_url_raw( $thumb_url ),
			);
		}

		// Preserve continuation when MEDIA_MAX_BATCHES was hit while DB candidates still exist beyond $last_scanned_att.
		if ( ! $has_more && $hit_batch_cap && $last_scanned_att instanceof \WP_Post ) {
			$has_more      = true;
			$cursor_anchor = $last_scanned_att;
		} elseif ( $has_more && ! empty( $page_atts ) ) {
			$last_item     = end( $page_atts );
			$cursor_anchor = $last_item instanceof \WP_Post ? $last_item : null;
		} else {
			$cursor_anchor = null;
		}

		$next_cursor = ( $has_more && $cursor_anchor instanceof \WP_Post )
			? $this->build_media_cursor( $cursor_anchor, $orderby, $order, $search )
			: '';

		if ( $using_cursor ) {
			$total_pages = $has_more
				? ( $page + 1 )
				: ( empty( $items ) ? max( 1, $page - 1 ) : $page );
		} else {
			$total_pages = $has_more
				? ( $page + 1 )
				: max( 1, (int) ceil( max( 1, $authorized_seen ) / $per_page ) );
		}

		return rest_ensure_response(
			array(
				'ok'          => true,
				'items'       => $items,
				'page'        => $page,
				'per_page'    => $per_page,
				'has_more'    => $has_more,
				'total_pages' => $total_pages,
				'next_cursor' => $next_cursor,
			)
		);
	}

	/**
	 * Handle direct raster image upload from Live Translate into WordPress Media Library.
	 * Strictly rejects SVG or non-raster uploads to prevent stored XSS.
	 */
	public function upload_live_editor_media( \WP_REST_Request $request ): \WP_REST_Response {
		if ( ! $this->can_upload_live_editor_media( $request ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Tidak memiliki izin upload media.' ), 403 );
		}

		$files = $request->get_file_params();
		if ( empty( $files['file'] ) || ! is_array( $files['file'] ) || empty( $files['file']['name'] ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'File gambar wajib dipilih.' ), 400 );
		}

		$file           = $files['file'];
		if ( isset( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Upload gambar gagal.' ), 400 );
		}
		$allowed_mimes  = array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'webp' => 'image/webp',
			'gif'  => 'image/gif',
			'avif' => 'image/avif',
		);
		$filename       = sanitize_file_name( (string) $file['name'] );
		$extension      = strtolower( (string) pathinfo( $filename, PATHINFO_EXTENSION ) );
		$name_check     = wp_check_filetype( $filename, $allowed_mimes );
		$content_check  = wp_check_filetype_and_ext( (string) ( $file['tmp_name'] ?? '' ), $filename, $allowed_mimes );
		$mime           = (string) ( $content_check['type'] ?? '' );
		$detected_ext   = strtolower( (string) ( $content_check['ext'] ?? '' ) );
		if (
			! isset( $allowed_mimes[ $extension ] )
			|| (string) ( $name_check['type'] ?? '' ) !== $allowed_mimes[ $extension ]
			|| $mime !== $allowed_mimes[ $extension ]
			|| $detected_ext !== $extension
		) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Hanya file gambar (JPG, PNG, WebP, GIF, AVIF) yang diperbolehkan.' ), 400 );
		}

		if ( ! function_exists( 'media_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}

		$att_id = media_handle_upload( 'file', 0 );
		if ( is_wp_error( $att_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => $att_id->get_error_message() ), 400 );
		}

		$url       = (string) wp_get_attachment_url( (int) $att_id );
		$thumb_arr = wp_get_attachment_image_src( (int) $att_id, 'medium' );
		$thumb_url = is_array( $thumb_arr ) && ! empty( $thumb_arr[0] ) ? (string) $thumb_arr[0] : $url;
		return rest_ensure_response(
			array(
				'ok'   => true,
				'item' => array(
					'id'    => (int) $att_id,
					'title' => (string) get_the_title( (int) $att_id ),
					'url'   => esc_url_raw( $url ),
					'thumb' => esc_url_raw( $thumb_url ),
				),
			)
		);
	}

	/**
	 * Instant 1-click AI translation for a single string/field inside the Live Visual Page Translator.
	 */
	public function translate_live_editor_string( \WP_REST_Request $request ): \WP_REST_Response {
		$uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		if ( $uid > 0 && function_exists( 'get_transient' ) && function_exists( 'set_transient' ) ) {
			$rl_key = 'mlbs_live_ai_rl_' . $uid;
			$hits   = (int) get_transient( $rl_key );
			if ( $hits >= 60 ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Batas permintaan AI sementara tercapai. Tunggu satu menit.' ), 429 );
			}
			set_transient( $rl_key, $hits + 1, MINUTE_IN_SECONDS );
		}
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$text     = (string) ( $body['text'] ?? '' );
		$locale   = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$is_html  = ! empty( $body['is_html'] );

		if ( '' === trim( $text ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks dan bahasa target wajib diisi.' ), 400 );
		}

		try {
			if ( $is_html ) {
				$res = $this->plugin->translator()->translate_html_fragment( $text, $locale );
				$out = wp_kses_post( (string) ( $res['text'] ?? '' ) );
			} else {
				$res = $this->plugin->translator()->translate_plain_batch( array( 'item' => $text ), $locale );
				$out = wp_strip_all_tags( (string) ( $res['translations']['item'] ?? '' ) );
			}
			if ( ! empty( $body['is_slug'] ) ) {
				$out = SlugRouter::sanitize_unicode_slug( $out );
			}
			if ( function_exists( 'apply_filters' ) ) {
				$out = (string) apply_filters( 'multibasa_live_editor_translated_string', $out, is_array( $body ) ? $body : array(), $locale );
				$out = $is_html ? wp_kses_post( $out ) : wp_strip_all_tags( $out );
			}
			return rest_ensure_response(
				array(
					'ok'              => '' !== trim( $out ),
					'translated_text' => $out,
					'provider'        => (string) ( $res['provider'] ?? 'ai' ),
				)
			);
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		} catch ( \Throwable $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				500
			);
		}
	}

	/**
	 * Permission callback for `POST /live-editor/lock-term`.
	 * Requires `manage_options` (`Roles::can_manage()`) because locking a term writes directly
	 * to the site-wide glossary table (`wp_mlbs_glossary`), plus object-level scope authorization
	 * whenever a per-page visual string lock is requested.
	 */
	public function can_lock_live_editor_term( \WP_REST_Request $request ): bool {
		if ( ! is_user_logged_in() || ! Roles::can_manage() ) {
			return false;
		}
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return false;
		}
		$locale    = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$is_global = ! empty( $body['is_global'] );
		if ( '' === $locale || $is_global ) {
			return true;
		}
		$post_id  = absint( $body['post_id'] ?? 0 );
		$page_key = trim( (string) ( $body['page_key'] ?? '' ) );
		if ( $post_id > 0 ) {
			return Roles::can_translate_post( $post_id );
		}
		return $this->is_page_key_authorized( 0, 0, $page_key );
	}

	/**
	 * Lock a term/phrase from Live Translate so Auto AI never translates it (saved to Glossary + current page).
	 */
	public function lock_live_editor_term( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body      = $request->get_json_params();
		$body          = is_array( $raw_body ) ? $raw_body : array();
		$source_text   = trim( wp_strip_all_tags( (string) ( $body['source_text'] ?? '' ) ) );
		$locale        = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$post_id       = absint( $body['post_id'] ?? 0 );
		$page_key      = trim( (string) ( $body['page_key'] ?? '' ) );
		$is_global     = ! empty( $body['is_global'] );
		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( '' === $source_text ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Teks sumber tidak boleh kosong.' ), 400 );
		}
		if ( ! Roles::can_manage() ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Hanya Administrator yang dapat mengunci istilah ke Glosarium situs.' ), 403 );
		}

		// Defense-in-depth scope authorization BEFORE writing to Glossary or visual strings.
		if ( '' !== $locale && ! $is_global ) {
			if ( $post_id > 0 ) {
				if ( ! Roles::can_translate_post( $post_id ) ) {
					return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengunci istilah pada halaman target tersebut.' ), 403 );
				}
				$post_link = get_permalink( $post_id );
				$rel       = is_string( $post_link ) && '' !== $post_link ? $this->plugin->router()->get_canonical_relative_path( $post_link ) : '/';
				$page_key  = \MultiBasa\Database\TranslationRepo::build_page_key( $rel, $post_id, 0 );
			} elseif ( ! $this->is_page_key_authorized( 0, 0, $page_key ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengunci istilah pada target tersebut.' ), 403 );
			}
		}

		$glossary_id = $this->plugin->glossary()->upsert(
			array(
				'source_term'    => $source_text,
				'target_term'    => $source_text,
				'target_locale'  => '*',
				'lock_term'      => 1,
				'case_sensitive' => 0,
				'notes'          => 'Locked via MultiBasa Live',
			)
		);

		if ( '' !== $locale ) {
			$this->plugin->translations()->upsert_visual_string(
				$source_text,
				$source_text,
				$locale,
				$source_locale,
				$is_global ? 'global' : $page_key,
				$is_global,
				true,
				'manual',
				true
			);
		}

		return rest_ensure_response(
			array(
				'ok'              => true,
				'glossary_id'     => $glossary_id,
				'translated_text' => $source_text,
			)
		);
	}

	public function list_gettext_domains(): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'domains'                => $this->plugin->gettext()->scan_domains(),
				'installed_core_locales' => $this->plugin->gettext()->get_installed_core_locales(),
				'storage'                => $this->format_storage_snapshot( $this->plugin->gettext()->get_storage_status( true, true ) ),
			)
		);
	}

	public function check_gettext_storage( ?\WP_REST_Request $request = null ): \WP_REST_Response {
		$body           = $request instanceof \WP_REST_Request ? $request->get_json_params() : array();
		$migrate_expose = is_array( $body ) && ! empty( $body['migrate_exposed_legacy'] );
		$status         = $this->plugin->gettext()->verify_and_migrate_storage( true, $migrate_expose );
		return rest_ensure_response(
			array(
				'ok'      => ! empty( $status['ok'] ),
				'storage' => $this->format_storage_snapshot( $status ),
			)
		);
	}

	/**
	 * @param array<string, mixed> $status Raw LanguageStorage status payload.
	 * @return array<string, mixed>
	 */
	private function format_storage_snapshot( array $status ): array {
		$leg = is_array( $status['legacy_protection'] ?? null ) ? $status['legacy_protection'] : array();
		return array(
			'ok'                       => ! empty( $status['ok'] ),
			'writable'                 => ! empty( $status['writable'] ),
			'display_path'             => (string) ( $status['display_path'] ?? 'wp-content/uploads/multibasa/languages/' ),
			'server_type'              => (string) ( $status['server_type'] ?? 'unknown' ),
			'outside_docroot'          => ! empty( $status['outside_docroot'] ),
			'protection_files'         => is_array( $status['protection_files'] ?? null ) ? $status['protection_files'] : array(),
			'http_probe_status'        => (string) ( $status['http_probe_status'] ?? 'not_checked' ),
			'http_probe_code'          => (int) ( $status['http_probe_code'] ?? 0 ),
			'is_effectively_protected' => ! empty( $status['is_effectively_protected'] ),
			'status'                   => (string) ( $status['status'] ?? 'unknown' ),
			'errors'                   => is_array( $status['errors'] ?? null ) ? $status['errors'] : array(),
			'migration'                => is_array( $status['migration'] ?? null ) ? $status['migration'] : array(),
			'can_migrate_to_protected' => ! empty( $status['can_migrate_to_protected'] ),
			'legacy_protection'        => array(
				'exists'                   => ! empty( $leg['exists'] ),
				'required'                 => ! empty( $leg['required'] ),
				'status'                   => (string) ( $leg['status'] ?? 'not_needed' ),
				'is_effectively_protected' => array_key_exists( 'is_effectively_protected', $leg ) ? ! empty( $leg['is_effectively_protected'] ) : true,
				'outside_docroot'          => ! empty( $leg['outside_docroot'] ),
				'http_probe_status'        => (string) ( $leg['http_probe_status'] ?? 'not_needed' ),
				'http_probe_code'          => (int) ( $leg['http_probe_code'] ?? 0 ),
				'protection_files'         => is_array( $leg['protection_files'] ?? null ) ? $leg['protection_files'] : array(),
				'errors'                   => is_array( $leg['errors'] ?? null ) ? $leg['errors'] : array(),
				'nginx_snippet'            => (string) ( $leg['nginx_snippet'] ?? '' ),
				'display_path'             => (string) ( $leg['display_path'] ?? 'wp-content/uploads/multibasa-languages/' ),
			),
			'nginx_snippet'            => (string) ( $status['nginx_snippet'] ?? \MultiBasa\Core\LanguageStorage::NGINX_DENY_SNIPPET ),
		);
	}

	public function install_core_language_packs( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$locales  = is_array( $body['locales'] ?? null ) ? array_map( 'strval', $body['locales'] ) : array();
		if ( empty( $locales ) ) {
			$locales = array_values(
				array_unique(
					array_merge(
						array( (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' ) ),
						(array) $this->plugin->settings()->get( 'target_locales', array() )
					)
				)
			);
		}

		$results              = $this->plugin->gettext()->install_core_language_packs( $locales );
		$plugin_theme_results = array();
		if ( ! empty( $body['include_plugins_themes'] ) ) {
			$plugin_theme_results = $this->plugin->gettext()->install_official_plugin_theme_packs( $locales );
		}
		return rest_ensure_response(
			array(
				'ok'                     => true,
				'results'                => $results,
				'plugin_theme_results'   => $plugin_theme_results,
				'installed_core_locales' => $this->plugin->gettext()->get_installed_core_locales(),
			)
		);
	}

	public function get_gettext_strings( \WP_REST_Request $request ): \WP_REST_Response {
		$domain = sanitize_key( (string) ( $request->get_param( 'domain' ) ?: '' ) );
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: 'id_ID' ) );
		$rescan = (bool) $request->get_param( 'rescan' );
		if ( '' === $domain ) {
			return new \WP_REST_Response( array( 'message' => 'Domain wajib dipilih.' ), 400 );
		}
		return rest_ensure_response( $this->plugin->gettext()->load_catalog( $domain, $locale, $rescan ) );
	}

	public function save_gettext_strings( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$domain   = sanitize_key( (string) ( $body['domain'] ?? '' ) );
		$locale   = sanitize_text_field( (string) ( $body['locale'] ?? 'id_ID' ) );
		$entries = is_array( $body['entries'] ?? null ) ? $body['entries'] : array();
		$headers = is_array( $body['headers'] ?? null ) ? $body['headers'] : array();

		if ( '' === $domain ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Domain tidak valid.' ), 400 );
		}

		// Explicitly sanitize every gettext entry at the REST boundary (defense-in-depth with save_and_compile & MoCompiler).
		$sanitized_entries = GettextTranslator::sanitize_gettext_entries( $entries );
		$res               = $this->plugin->gettext()->save_and_compile( $domain, $locale, $sanitized_entries, $headers );
		if ( ! empty( $res['storage'] ) && is_array( $res['storage'] ) ) {
			$res['storage'] = $this->format_storage_snapshot( $res['storage'] );
		}
		return rest_ensure_response( $res );
	}

	public function start_gettext_ai_batch( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$domain   = sanitize_key( (string) ( $body['domain'] ?? '' ) );
		$locale   = sanitize_text_field( (string) ( $body['locale'] ?? 'id_ID' ) );

		if ( '' === $domain || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Domain dan bahasa target wajib dipilih.' ), 400 );
		}

		try {
			$res = $this->plugin->gettext_ai()->translate_missing_batch( $domain, $locale, 40, true );
			if ( ! empty( $res['storage'] ) && is_array( $res['storage'] ) ) {
				$res['storage'] = $this->format_storage_snapshot( $res['storage'] );
			}
			return rest_ensure_response( $res );
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		} catch ( \Throwable $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				500
			);
		}
	}

	/**
	 * Compute an honest integer percentage (`0..100`) that never rounds up to `100`
	 * when at least one item remains untranslated or outdated.
	 */
	private static function compute_honest_percent( int $translated, int $total ): int {
		if ( $total <= 0 ) {
			return 100;
		}
		if ( $translated >= $total ) {
			return 100;
		}
		if ( $translated <= 0 ) {
			return 0;
		}
		$pct = (int) round( ( $translated / $total ) * 100 );
		return min( 99, max( 1, $pct ) );
	}

	/**
	 * Single-source-of-truth site coverage & full-site inventory collector used by BOTH
	 * `GET /stats` (Overview percentages) and `GET /translate/site-inventory` (Translate All).
	 *
	 * Runs lightweight SQL-aggregated lookups without N+1 per-post queries or arbitrary 250-post caps.
	 *
	 * @param bool $include_drafts           Include draft & private posts alongside published posts.
	 * @param bool $include_inactive_gettext Include inactive themes & plugins in `.po/.mo` domain inventory.
	 * @param bool $can_manage               Whether the current user is an Administrator (`manage_options`).
	 * @return array<string, mixed>
	 */
	private function collect_site_coverage_and_inventory( bool $include_drafts, bool $include_inactive_gettext, bool $can_manage ): array {
		$settings      = $this->plugin->settings()->all();
		$targets       = array_values( array_filter( array_map( 'strval', (array) ( $settings['target_locales'] ?? array() ) ) ) );
		$source_locale = (string) ( $settings['source_locale'] ?? 'id_ID' );
		$statuses      = $include_drafts ? array( 'publish', 'draft', 'private' ) : array( 'publish' );
		$hide_pw       = ! current_user_can( 'edit_others_posts' );
		$can_wc        = class_exists( 'WooCommerce' ) && ! empty( $settings['enable_woocommerce'] );

		// 1. Public content posts & products (excluding `_mlbs_excluded` and `elementor_library` templates).
		$content_types     = ContentTranslator::get_public_content_post_types();
		$non_product_types = array_values( array_diff( $content_types, array( 'product' ) ) );
		$post_ids          = array();
		$product_ids       = array();

		if ( ! empty( $non_product_types ) ) {
			$post_args = array(
				'post_type'      => $non_product_types,
				'post_status'    => $statuses,
				'posts_per_page' => 2500,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			);
			if ( $hide_pw ) {
				$post_args['has_password'] = false;
			}
			$raw_posts = get_posts( $post_args );
			if ( is_array( $raw_posts ) ) {
				foreach ( $raw_posts as $raw_pid ) {
					$pid = (int) $raw_pid;
					if ( $pid > 0 && ! ContentTranslator::is_excluded_post( $pid ) ) {
						$post_ids[] = $pid;
					}
				}
			}
		}

		if ( in_array( 'product', $content_types, true ) ) {
			$prod_args = array(
				'post_type'      => 'product',
				'post_status'    => $statuses,
				'posts_per_page' => 2500,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			);
			if ( $hide_pw ) {
				$prod_args['has_password'] = false;
			}
			$raw_prods = get_posts( $prod_args );
			if ( is_array( $raw_prods ) ) {
				foreach ( $raw_prods as $raw_pid ) {
					$pid = (int) $raw_pid;
					if ( $pid > 0 && ! ContentTranslator::is_excluded_post( $pid ) ) {
						$product_ids[] = $pid;
					}
				}
			}
		}

		$public_post_ids = array_values( array_unique( array_merge( $post_ids, $product_ids ) ) );

		// 2. Template / Header / Footer / Synced Pattern / Theme Hook Blocks (Administrator-only visibility).
		$template_ids = $can_manage ? ContentTranslator::collect_template_block_ids( $include_drafts ) : array();

		// Prime post cache once for source hash comparison across posts, products & templates.
		$all_post_obj_ids = array_values( array_unique( array_merge( $public_post_ids, $template_ids ) ) );
		if ( ! empty( $all_post_obj_ids ) && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $all_post_obj_ids, false, false );
		}

		// 3. Public Taxonomies.
		$tax_meta     = ContentTranslator::get_public_taxonomies();
		$term_ids     = array();
		$term_hashes  = array();
		foreach ( $tax_meta as $tx ) {
			$slug  = (string) ( $tx['slug'] ?? '' );
			$terms = '' !== $slug ? get_terms(
				array(
					'taxonomy'   => $slug,
					'hide_empty' => false,
					'number'     => 1000,
				)
			) : array();
			if ( is_array( $terms ) ) {
				foreach ( $terms as $term_obj ) {
					if ( $term_obj instanceof \WP_Term && $term_obj->term_id > 0 ) {
						$tid                 = (int) $term_obj->term_id;
						$term_ids[]          = $tid;
						$term_hashes[ $tid ] = $this->plugin->translations()->hash_text( (string) $term_obj->name );
					}
				}
			}
		}
		$term_ids = array_values( array_unique( $term_ids ) );

		// 4. Navigation Menu items & Media Library images.
		$menu_item_ids = array();
		$wp_menus      = function_exists( 'wp_get_nav_menus' ) ? wp_get_nav_menus() : array();
		if ( is_array( $wp_menus ) ) {
			foreach ( $wp_menus as $menu ) {
				if ( ! ( $menu instanceof \WP_Term ) ) {
					continue;
				}
				$m_items = wp_get_nav_menu_items( $menu->term_id );
				if ( is_array( $m_items ) ) {
					foreach ( $m_items as $it ) {
						if ( ! ( $it instanceof \WP_Post ) ) {
							continue;
						}
						if ( '#mlbs-language-switcher' === (string) get_post_meta( (int) $it->ID, '_menu_item_url', true ) ) {
							continue;
						}
						$menu_item_ids[] = (int) $it->ID;
					}
				}
			}
		}
		$menu_item_ids = array_values( array_unique( $menu_item_ids ) );

		$raw_media = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => 2500,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$media_ids = array_values( array_filter( array_map( 'intval', is_array( $raw_media ) ? $raw_media : array() ), static fn( int $id ): bool => $id > 0 ) );

		// 5. Comments, Author Bios & CPT Archives.
		$raw_comments = get_comments(
			array(
				'status' => 'approve',
				'fields' => 'ids',
				'number' => 1000,
			)
		);
		$comment_ids  = array_values( array_filter( array_map( 'intval', is_array( $raw_comments ) ? $raw_comments : array() ), static fn( int $id ): bool => $id > 0 ) );

		$user_ids  = array();
		$raw_users = get_users(
			array(
				'fields' => array( 'ID' ),
				'number' => 500,
			)
		);
		if ( is_array( $raw_users ) ) {
			foreach ( $raw_users as $u ) {
				$uid = (int) ( is_object( $u ) ? ( $u->ID ?? 0 ) : $u );
				if ( $uid > 0 && '' !== trim( (string) get_user_meta( $uid, 'description', true ) ) ) {
					$user_ids[] = $uid;
				}
			}
		}

		$archive_slugs = array();
		foreach ( ContentTranslator::get_translatable_archives() as $arch ) {
			if ( ! empty( $arch['slug'] ) ) {
				$archive_slugs[] = (string) $arch['slug'];
			}
		}

		// 6. Site Identity & Active Widgets (`widget_text`, `widget_block`, `widget_custom_html`).
		$site_fields = array();
		$blogname    = (string) get_option( 'blogname', '' );
		$blogdesc    = (string) get_option( 'blogdescription', '' );
		if ( '' !== trim( $blogname ) ) {
			$site_fields['blogname'] = $this->plugin->translations()->hash_text( $blogname );
		}
		if ( '' !== trim( $blogdesc ) ) {
			$site_fields['blogdescription'] = $this->plugin->translations()->hash_text( $blogdesc );
		}
		$widget_fields = ContentTranslator::collect_translatable_widget_fields();
		$widget_hashes = array();
		foreach ( $widget_fields as $wf ) {
			$widget_hashes[] = array(
				'field_key' => $wf['field_key'],
				'hash'      => $this->plugin->translations()->hash_text( $wf['source'] ),
			);
		}
		$site_widgets_total = count( $site_fields ) + count( $widget_hashes );

		// 7. Theme & Plugin Options (`admin_texts` / `wpml-config.xml` — non-URL entries, Administrator only).
		$admin_text_entries = array();
		$admin_text_keys    = array();
		if ( $can_manage ) {
			foreach ( $this->plugin->admin_texts()->collect_configured_entries() as $fk => $entry ) {
				if ( ! empty( $entry['is_url'] ) || '' === trim( (string) ( $entry['source_text'] ?? '' ) ) ) {
					continue;
				}
				$admin_text_keys[]         = (string) $fk;
				$admin_text_entries[ $fk ] = $this->plugin->translations()->hash_text( (string) $entry['source_text'] );
			}
		}

		// 8. Gettext `.po/.mo` Domains (prioritizing active domains by default).
		$raw_domains     = $this->plugin->gettext()->scan_domains();
		$gettext_domains = array();
		$active_domains  = array();
		if ( is_array( $raw_domains ) ) {
			foreach ( $raw_domains as $d ) {
				if ( ! is_array( $d ) || empty( $d['domain'] ) ) {
					continue;
				}
				$dom_item = array(
					'domain'    => (string) $d['domain'],
					'name'      => (string) ( $d['name'] ?? $d['domain'] ),
					'type'      => (string) ( $d['type'] ?? 'plugin' ),
					'slug'      => (string) ( $d['slug'] ?? $d['domain'] ),
					'is_active' => ! empty( $d['is_active'] ),
				);
				if ( $dom_item['is_active'] ) {
					$active_domains[] = $dom_item;
				}
				if ( $include_inactive_gettext || $dom_item['is_active'] ) {
					$gettext_domains[] = $dom_item;
				}
			}
		}

		// Single fast SQL scan of all published non-empty translation metadata rows (no text blobs hydrated).
		global $wpdb;
		$t_table       = \MultiBasa\Database\Schema::translations_table();
		$targets_set   = array_flip( $targets );
		$manual_by_loc = array();
		$idx_post      = array(); // [loc][pid][field_key] = source_hash
		$idx_elementor = array(); // [loc][pid] = true
		$idx_seo       = array(); // [loc][pid] = true
		$idx_term      = array(); // [loc][tid] = source_hash
		$idx_media     = array(); // [loc][aid] = true
		$idx_comment   = array(); // [loc][cid] = true
		$idx_user      = array(); // [loc][uid] = true
		$idx_archive   = array(); // [loc][slug] = true
		$idx_site      = array(); // [loc][field_key] = source_hash
		$idx_widget    = array(); // [loc][field_key][source_hash] = true
		$idx_option    = array(); // [loc][field_key][source_hash] = true

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$tr_rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT object_type, object_id, field_key, target_locale, source_hash, is_manual FROM %i WHERE status = %s AND translated_text <> %s',
				$t_table,
				'published',
				''
			),
			ARRAY_A
		);
		if ( is_array( $tr_rows ) ) {
			foreach ( $tr_rows as $r ) {
				$loc = (string) ( $r['target_locale'] ?? '' );
				if ( 1 === (int) ( $r['is_manual'] ?? 0 ) ) {
					$manual_by_loc[ $loc ] = (int) ( $manual_by_loc[ $loc ] ?? 0 ) + 1;
				}
				if ( ! isset( $targets_set[ $loc ] ) ) {
					continue;
				}
				$otype = (string) ( $r['object_type'] ?? '' );
				$oid   = (int) ( $r['object_id'] ?? 0 );
				$fk    = (string) ( $r['field_key'] ?? '' );
				$sh    = (string) ( $r['source_hash'] ?? '' );

				if ( 'post' === $otype && $oid > 0 ) {
					$idx_post[ $loc ][ $oid ][ $fk ] = $sh;
					if ( in_array( $fk, array( '_wp_attachment_image_alt', 'post_excerpt', 'post_title' ), true ) ) {
						$idx_media[ $loc ][ $oid ] = true;
					}
				} elseif ( 'elementor' === $otype && $oid > 0 ) {
					$idx_elementor[ $loc ][ $oid ] = true;
				} elseif ( 'seo' === $otype && $oid > 0 ) {
					$idx_seo[ $loc ][ $oid ] = true;
				} elseif ( 'term' === $otype && $oid > 0 && 'name' === $fk ) {
					$idx_term[ $loc ][ $oid ] = $sh;
				} elseif ( 'media' === $otype && $oid > 0 ) {
					$idx_media[ $loc ][ $oid ] = true;
				} elseif ( 'comment' === $otype && $oid > 0 ) {
					$idx_comment[ $loc ][ $oid ] = true;
				} elseif ( 'user' === $otype && $oid > 0 ) {
					$idx_user[ $loc ][ $oid ] = true;
				} elseif ( 'archive' === $otype && '' !== $fk ) {
					$arch_slug = explode( ':', $fk, 2 )[0];
					if ( '' !== $arch_slug ) {
						$idx_archive[ $loc ][ $arch_slug ] = true;
					}
				} elseif ( 'site' === $otype ) {
					$idx_site[ $loc ][ $fk ] = $sh;
				} elseif ( 'widget' === $otype ) {
					$idx_widget[ $loc ][ $fk ][ $sh ] = true;
				} elseif ( 'option' === $otype ) {
					$idx_option[ $loc ][ $fk ][ $sh ] = true;
				}
			}
		}

		// Precompute post title/content hashes once for O(1) outdated detection across all target locales.
		$post_hash_meta = array();
		foreach ( $all_post_obj_ids as $pid ) {
			$p_obj = get_post( $pid );
			if ( ! ( $p_obj instanceof \WP_Post ) ) {
				continue;
			}
			$post_hash_meta[ $pid ] = array(
				'title_hash'   => $this->plugin->translations()->hash_text( (string) $p_obj->post_title ),
				'content_hash' => '' !== trim( (string) $p_obj->post_content )
					? $this->plugin->translations()->hash_text( (string) $p_obj->post_content )
					: '',
				'has_slug'     => '' !== trim( (string) $p_obj->post_name ),
			);
		}

		// Fast `.mo` / official language pack lookup set for active Gettext domains.
		$installed_core_set = array_flip( $this->plugin->gettext()->get_installed_core_locales() );
		$official_packs     = get_option( 'mlbs_official_packs', array() );
		if ( ! is_array( $official_packs ) ) {
			$official_packs = array();
		}
		$storage     = $this->plugin->gettext()->compiler()->storage();
		$mo_basenames = array();
		$scan_mo_dirs = array_filter(
			array(
				$this->plugin->gettext()->get_read_dir(),
				defined( 'WP_LANG_DIR' ) ? WP_LANG_DIR . '/plugins' : '',
				defined( 'WP_LANG_DIR' ) ? WP_LANG_DIR . '/themes' : '',
			)
		);
		foreach ( $scan_mo_dirs as $mo_dir ) {
			foreach ( $storage->list_directory_files( $mo_dir, '.mo' ) as $mo_path ) {
				$mo_basenames[ basename( (string) $mo_path ) ] = true;
			}
		}

		$is_domain_translated = static function ( array $dom, string $loc ) use ( $installed_core_set, $official_packs, $mo_basenames ): bool {
			if ( 'en_US' === $loc ) {
				return true;
			}
			$domain = (string) ( $dom['domain'] ?? '' );
			$slug   = (string) ( $dom['slug'] ?? $domain );
			if ( 'default' === $domain ) {
				return isset( $installed_core_set[ $loc ] ) || isset( $mo_basenames[ 'default-' . $loc . '.mo' ] );
			}
			if ( isset( $mo_basenames[ $domain . '-' . $loc . '.mo' ] ) ) {
				return true;
			}
			if ( '' !== $slug && isset( $official_packs[ $slug . '-' . $loc ] ) ) {
				return true;
			}
			return isset( $official_packs[ $domain . '-' . $loc ] );
		};

		// Evaluate every scope per locale cleanly.
		$scope_defs = array(
			'content'      => array(
				'label_id' => 'Konten & Produk',
				'label_en' => 'Content & Products',
				'tab'      => 'content',
				'subtab'   => 'posts',
			),
			'templates'    => array(
				'label_id' => 'Blok Template, Header & Footer',
				'label_en' => 'Templates, Headers & Footers',
				'tab'      => 'content',
				'subtab'   => 'posts',
			),
			'slugs'        => array(
				'label_id' => 'Slug URL (UTF-8)',
				'label_en' => 'URL Slugs (UTF-8)',
				'tab'      => 'content',
				'subtab'   => 'slugs',
			),
			'seo'          => array(
				'label_id' => 'SEO & Meta',
				'label_en' => 'SEO & Meta',
				'tab'      => 'content',
				'subtab'   => 'seo',
			),
			'taxonomies'   => array(
				'label_id' => 'Kategori, Tag & Taksonomi',
				'label_en' => 'Categories, Tags & Taxonomies',
				'tab'      => 'content',
				'subtab'   => 'taxonomies',
			),
			'menus_media'  => array(
				'label_id' => 'Menu Navigasi & Media',
				'label_en' => 'Menus & Media Library',
				'tab'      => 'content',
				'subtab'   => 'menus',
			),
			'site_widgets' => array(
				'label_id' => 'Identitas Situs & Widget',
				'label_en' => 'Site Identity & Widgets',
				'tab'      => 'content',
				'subtab'   => 'taxonomies',
			),
			'community'    => array(
				'label_id' => 'Komentar, Penulis & Arsip',
				'label_en' => 'Comments, Authors & Archives',
				'tab'      => 'content',
				'subtab'   => 'posts',
			),
			'admin_texts'  => array(
				'label_id' => 'Opsi Tema & Plugin',
				'label_en' => 'Theme & Plugin Options',
				'tab'      => 'content',
				'subtab'   => 'admin-texts',
			),
			'gettext'      => array(
				'label_id' => 'Katalog .po/.mo Tema, Plugin & Core',
				'label_en' => 'Theme, Plugin & Core .po/.mo',
				'tab'      => 'gettext',
				'subtab'   => '',
			),
		);

		$scope_totals      = array();
		$per_locale_summary = array();
		$pending_by_locale = array();
		$pending_counts    = array();

		foreach ( $scope_defs as $skey => $sdef ) {
			$scope_totals[ $skey ] = array(
				'key'        => $skey,
				'label_id'   => $sdef['label_id'],
				'label_en'   => $sdef['label_en'],
				'tab'        => $sdef['tab'],
				'subtab'     => $sdef['subtab'],
				'total'      => 0,
				'translated' => 0,
				'outdated'   => 0,
				'remaining'  => 0,
				'percent'    => 100,
				'per_locale' => array(),
			);
		}

		$eval_post_state = static function ( int $pid, string $loc ) use ( $idx_post, $idx_elementor, $post_hash_meta ): string {
			$fields = $idx_post[ $loc ][ $pid ] ?? array();
			$has_el = ! empty( $idx_elementor[ $loc ][ $pid ] );
			$has_t  = isset( $fields['post_title'] );
			$has_c  = isset( $fields['post_content'] );
			if ( ! $has_t && ! $has_c && ! $has_el ) {
				return 'untranslated';
			}
			$meta = $post_hash_meta[ $pid ] ?? null;
			if ( is_array( $meta ) ) {
				if ( $has_t && (string) $fields['post_title'] !== $meta['title_hash'] ) {
					return 'outdated';
				}
				if ( '' !== $meta['content_hash'] && $has_c && (string) $fields['post_content'] !== $meta['content_hash'] ) {
					return 'outdated';
				}
			}
			return 'translated';
		};

		foreach ( $targets as $loc ) {
			$pend = array(
				'post_ids'            => array(),
				'product_ids'         => array(),
				'template_ids'        => array(),
				'slug_ids'            => array(),
				'seo_ids'             => array(),
				'term_ids'            => array(),
				'menu_item_ids'       => array(),
				'media_ids'           => array(),
				'comment_ids'         => array(),
				'user_ids'            => array(),
				'archive_slugs'       => array(),
				'admin_text_keys'     => array(),
				'site_widgets_needed' => false,
				'gettext_domains'     => array(),
			);

			// Scope 1: content (posts + products)
			$c_tr  = 0;
			$c_out = 0;
			foreach ( $post_ids as $pid ) {
				$st = $eval_post_state( $pid, $loc );
				if ( 'translated' === $st ) {
					++$c_tr;
				} else {
					if ( 'outdated' === $st ) {
						++$c_out;
					}
					$pend['post_ids'][] = $pid;
				}
			}
			foreach ( $product_ids as $pid ) {
				$st = $eval_post_state( $pid, $loc );
				if ( 'translated' === $st ) {
					++$c_tr;
				} else {
					if ( 'outdated' === $st ) {
						++$c_out;
					}
					$pend['product_ids'][] = $pid;
				}
			}
			$c_tot = count( $public_post_ids );

			// Scope 2: templates (header/footer/synced patterns/content blocks)
			$tpl_tr  = 0;
			$tpl_out = 0;
			foreach ( $template_ids as $pid ) {
				$st = $eval_post_state( $pid, $loc );
				if ( 'translated' === $st ) {
					++$tpl_tr;
				} else {
					if ( 'outdated' === $st ) {
						++$tpl_out;
					}
					$pend['template_ids'][] = $pid;
				}
			}
			$tpl_tot = count( $template_ids );

			// Scope 3: slugs (public posts & products only — never internal templates)
			$sl_tot = 0;
			$sl_tr  = 0;
			foreach ( $public_post_ids as $pid ) {
				if ( empty( $post_hash_meta[ $pid ]['has_slug'] ) ) {
					continue;
				}
				++$sl_tot;
				if ( isset( $idx_post[ $loc ][ $pid ]['slug'] ) ) {
					++$sl_tr;
				} else {
					$pend['slug_ids'][] = $pid;
				}
			}

			// Scope 4: seo (public posts & products only)
			$seo_tot = count( $public_post_ids );
			$seo_tr  = 0;
			foreach ( $public_post_ids as $pid ) {
				if ( ! empty( $idx_seo[ $loc ][ $pid ] ) ) {
					++$seo_tr;
				} else {
					$pend['seo_ids'][] = $pid;
				}
			}

			// Scope 5: taxonomies
			$tx_tot = count( $term_ids );
			$tx_tr  = 0;
			$tx_out = 0;
			foreach ( $term_ids as $tid ) {
				if ( ! isset( $idx_term[ $loc ][ $tid ] ) ) {
					$pend['term_ids'][] = $tid;
				} elseif ( isset( $term_hashes[ $tid ] ) && $idx_term[ $loc ][ $tid ] !== $term_hashes[ $tid ] ) {
					++$tx_out;
					$pend['term_ids'][] = $tid;
				} else {
					++$tx_tr;
				}
			}

			// Scope 6: menus & media
			$mm_tot = count( $menu_item_ids ) + count( $media_ids );
			$mm_tr  = 0;
			foreach ( $menu_item_ids as $mid ) {
				if ( isset( $idx_post[ $loc ][ $mid ]['post_title'] ) ) {
					++$mm_tr;
				} else {
					$pend['menu_item_ids'][] = $mid;
				}
			}
			foreach ( $media_ids as $aid ) {
				if ( ! empty( $idx_media[ $loc ][ $aid ] ) ) {
					++$mm_tr;
				} else {
					$pend['media_ids'][] = $aid;
				}
			}

			// Scope 7: site identity & widgets
			$sw_tot = $site_widgets_total;
			$sw_tr  = 0;
			foreach ( $site_fields as $sfk => $sh ) {
				if ( isset( $idx_site[ $loc ][ $sfk ] ) && $idx_site[ $loc ][ $sfk ] === $sh ) {
					++$sw_tr;
				} else {
					$pend['site_widgets_needed'] = true;
				}
			}
			foreach ( $widget_hashes as $wh ) {
				if ( ! empty( $idx_widget[ $loc ][ $wh['field_key'] ][ $wh['hash'] ] ) ) {
					++$sw_tr;
				} else {
					$pend['site_widgets_needed'] = true;
				}
			}

			// Scope 8: comments, author bios & CPT archives
			$cm_tot = count( $comment_ids ) + count( $user_ids ) + count( $archive_slugs );
			$cm_tr  = 0;
			foreach ( $comment_ids as $cid ) {
				if ( ! empty( $idx_comment[ $loc ][ $cid ] ) ) {
					++$cm_tr;
				} else {
					$pend['comment_ids'][] = $cid;
				}
			}
			foreach ( $user_ids as $uid ) {
				if ( ! empty( $idx_user[ $loc ][ $uid ] ) ) {
					++$cm_tr;
				} else {
					$pend['user_ids'][] = $uid;
				}
			}
			foreach ( $archive_slugs as $as ) {
				if ( ! empty( $idx_archive[ $loc ][ $as ] ) ) {
					++$cm_tr;
				} else {
					$pend['archive_slugs'][] = $as;
				}
			}

			// Scope 9: Theme & Plugin Options (`admin_texts`)
			$at_tot = count( $admin_text_entries );
			$at_tr  = 0;
			foreach ( $admin_text_entries as $fk => $sh ) {
				if ( ! empty( $idx_option[ $loc ][ $fk ][ $sh ] ) ) {
					++$at_tr;
				} else {
					$pend['admin_text_keys'][] = (string) $fk;
				}
			}

			// Scope 10: Active Gettext `.po/.mo` domains
			$gt_tot = count( $active_domains );
			$gt_tr  = 0;
			foreach ( $active_domains as $dom ) {
				if ( $is_domain_translated( $dom, $loc ) ) {
					++$gt_tr;
				} else {
					$pend['gettext_domains'][] = $dom;
				}
			}

			$loc_scopes = array(
				'content'      => array( $c_tot, $c_tr, $c_out ),
				'templates'    => array( $tpl_tot, $tpl_tr, $tpl_out ),
				'slugs'        => array( $sl_tot, $sl_tr, 0 ),
				'seo'          => array( $seo_tot, $seo_tr, 0 ),
				'taxonomies'   => array( $tx_tot, $tx_tr, $tx_out ),
				'menus_media'  => array( $mm_tot, $mm_tr, 0 ),
				'site_widgets' => array( $sw_tot, $sw_tr, 0 ),
				'community'    => array( $cm_tot, $cm_tr, 0 ),
				'admin_texts'  => array( $at_tot, $at_tr, 0 ),
				'gettext'      => array( $gt_tot, $gt_tr, 0 ),
			);

			$loc_tot_u = 0;
			$loc_tr_u  = 0;
			$loc_out_u = 0;
			foreach ( $loc_scopes as $skey => $vals ) {
				list( $st_tot, $st_tr, $st_out ) = $vals;
				$st_rem                          = max( 0, $st_tot - $st_tr );
				$scope_totals[ $skey ]['total']      += $st_tot;
				$scope_totals[ $skey ]['translated'] += $st_tr;
				$scope_totals[ $skey ]['outdated']   += $st_out;
				$scope_totals[ $skey ]['remaining']  += $st_rem;
				$scope_totals[ $skey ]['per_locale'][ $loc ] = array(
					'total'      => $st_tot,
					'translated' => $st_tr,
					'outdated'   => $st_out,
					'remaining'  => $st_rem,
					'percent'    => self::compute_honest_percent( $st_tr, $st_tot ),
				);
				$loc_tot_u += $st_tot;
				$loc_tr_u  += $st_tr;
				$loc_out_u += $st_out;
			}

			$loc_rem_u = max( 0, $loc_tot_u - $loc_tr_u );
			$per_locale_summary[ $loc ] = array(
				'translated_posts' => $c_tr,
				'outdated_posts'   => $c_out,
				'total_units'      => $loc_tot_u,
				'translated_units' => $loc_tr_u,
				'remaining_units'  => $loc_rem_u,
				'outdated_units'   => $loc_out_u,
				'percent'          => self::compute_honest_percent( $loc_tr_u, $loc_tot_u ),
			);

			$pending_by_locale[ $loc ] = $pend;
			$pending_counts[ $loc ]    = array(
				'posts'           => count( $pend['post_ids'] ),
				'products'        => count( $pend['product_ids'] ),
				'templates'       => count( $pend['template_ids'] ),
				'slugs'           => count( $pend['slug_ids'] ),
				'seo'             => count( $pend['seo_ids'] ),
				'terms'           => count( $pend['term_ids'] ),
				'menus'           => count( $pend['menu_item_ids'] ),
				'media'           => count( $pend['media_ids'] ),
				'comments'        => count( $pend['comment_ids'] ),
				'users'           => count( $pend['user_ids'] ),
				'archives'        => count( $pend['archive_slugs'] ),
				'site_widgets'    => $pend['site_widgets_needed'] ? max( 1, $sw_tot - $sw_tr ) : 0,
				'admin_texts'     => count( $pend['admin_text_keys'] ),
				'gettext_domains' => count( $pend['gettext_domains'] ),
				'total_remaining' => $loc_rem_u,
			);
		}

		$overall_total = 0;
		$overall_tr    = 0;
		$overall_out   = 0;
		$scopes_list   = array();
		foreach ( $scope_totals as $skey => $st ) {
			if ( ! $can_manage && in_array( $skey, array( 'templates', 'admin_texts' ), true ) ) {
				continue;
			}
			$st['percent']  = self::compute_honest_percent( (int) $st['translated'], (int) $st['total'] );
			$overall_total += (int) $st['total'];
			$overall_tr    += (int) $st['translated'];
			$overall_out   += (int) $st['outdated'];
			$scopes_list[]  = $st;
		}
		$overall_rem = max( 0, $overall_total - $overall_tr );

		return array(
			'source_locale'             => $source_locale,
			'target_locales'            => $targets,
			'can_translate_woocommerce' => $can_wc,
			'post_types'                => $content_types,
			'template_post_types'       => ContentTranslator::get_template_block_post_types(),
			'taxonomies'                => $tax_meta,
			'post_ids'                  => $post_ids,
			'product_ids'               => $product_ids,
			'template_ids'              => $template_ids,
			'term_ids'                  => $term_ids,
			'menu_item_ids'             => $menu_item_ids,
			'media_ids'                 => $media_ids,
			'comment_ids'               => $comment_ids,
			'user_ids'                  => $user_ids,
			'archive_slugs'             => $archive_slugs,
			'admin_text_keys'           => $admin_text_keys,
			'site_widgets_count'        => $site_widgets_total,
			'gettext_domains'           => $gettext_domains,
			'active_gettext_domains'    => $active_domains,
			'pending_by_locale'         => $pending_by_locale,
			'pending_counts'            => $pending_counts,
			'per_locale_summary'        => $per_locale_summary,
			'manual_by_locale'          => $manual_by_loc,
			'site_coverage'             => array(
				'overall_percent'  => self::compute_honest_percent( $overall_tr, $overall_total ),
				'total_units'      => $overall_total,
				'translated_units' => $overall_tr,
				'remaining_units'  => $overall_rem,
				'outdated_units'   => $overall_out,
				'scopes'           => $scopes_list,
			),
		);
	}

	/**
	 * Full-site object inventory for interactive browser-paced "Translate All" runs.
	 */
	public function get_site_inventory( ?\WP_REST_Request $request = null ): \WP_REST_Response {
		$include_drafts           = $request instanceof \WP_REST_Request && ! empty( $request->get_param( 'include_drafts' ) );
		$include_inactive_gettext = $request instanceof \WP_REST_Request && ! empty( $request->get_param( 'include_inactive_gettext' ) );
		$data                     = $this->collect_site_coverage_and_inventory( $include_drafts, $include_inactive_gettext, Roles::can_manage() );

		return rest_ensure_response(
			array(
				'ok'                        => true,
				'include_drafts'            => $include_drafts,
				'source_locale'             => $data['source_locale'],
				'target_locales'            => $data['target_locales'],
				'can_translate_woocommerce' => $data['can_translate_woocommerce'],
				'post_types'                => $data['post_types'],
				'template_post_types'       => $data['template_post_types'],
				'taxonomies'                => $data['taxonomies'],
				'post_ids'                  => $data['post_ids'],
				'product_ids'               => $data['product_ids'],
				'template_ids'              => $data['template_ids'],
				'term_ids'                  => $data['term_ids'],
				'menu_item_ids'             => $data['menu_item_ids'],
				'media_ids'                 => $data['media_ids'],
				'comment_ids'               => $data['comment_ids'],
				'user_ids'                  => $data['user_ids'],
				'archive_slugs'             => $data['archive_slugs'],
				'admin_text_keys'           => $data['admin_text_keys'],
				'gettext_domains'           => $data['gettext_domains'],
				'pending_by_locale'         => $data['pending_by_locale'],
				'pending_counts'            => $data['pending_counts'],
				'site_coverage'             => $data['site_coverage'],
				'counts'                    => array(
					'posts'           => count( $data['post_ids'] ),
					'products'        => count( $data['product_ids'] ),
					'templates'       => count( $data['template_ids'] ),
					'terms'           => count( $data['term_ids'] ),
					'menus'           => count( $data['menu_item_ids'] ),
					'menu_items'      => count( $data['menu_item_ids'] ),
					'media'           => count( $data['media_ids'] ),
					'comments'        => count( $data['comment_ids'] ),
					'users'           => count( $data['user_ids'] ),
					'archives'        => count( $data['archive_slugs'] ),
					'site_widgets'    => (int) $data['site_widgets_count'],
					'admin_texts'     => count( $data['admin_text_keys'] ),
					'gettext_domains' => count( $data['gettext_domains'] ),
				),
			)
		);
	}

	/**
	 * Synchronous 1-item AI translation for Taxonomies, Comments, Users & Archives (used by Translate All & items).
	 */
	public function translate_item_ai( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body         = $request->get_json_params();
		$body             = is_array( $raw_body ) ? $raw_body : array();
		$resolved         = $this->resolve_item_params( $request );
		$kind             = $resolved['kind'];
		$raw_id           = $resolved['raw_id'];
		$locale           = sanitize_text_field( (string) ( $body['locale'] ?? $body['target_locale'] ?? '' ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );

		if ( ! Roles::can_translate() ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin menerjemahkan item ini.' ), 403 );
		}
		if ( ! in_array( $kind, array( 'term', 'comment', 'user', 'archive' ), true ) || '' === $raw_id || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak lengkap.' ), 400 );
		}

		$source_map = $this->resolve_authoritative_item_source_map( $kind, $raw_id );
		if ( $source_map instanceof \WP_REST_Response ) {
			return $source_map;
		}

		try {
			$did = match ( $kind ) {
				'term'    => $this->plugin->content()->translate_term( absint( $raw_id ), $locale, $overwrite_manual ),
				'comment' => $this->plugin->content()->translate_comment( absint( $raw_id ), $locale, $overwrite_manual ),
				'user'    => $this->plugin->content()->translate_user( absint( $raw_id ), $locale, $overwrite_manual ),
				'archive' => $this->plugin->content()->translate_archive( sanitize_key( $raw_id ), $locale, $overwrite_manual ),
				default   => false,
			};
			return rest_ensure_response(
				array(
					'ok'         => true,
					'translated' => $did,
					'item_kind'  => $kind,
					'item_id'    => $raw_id,
					'locale'     => $locale,
				)
			);
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		} catch ( \Throwable $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => wp_strip_all_tags( $e->getMessage() ),
				),
				500
			);
		}
	}

	/**
	 * Build common authorized WP_Query args matching `list_posts()` capability & privacy guards.
	 *
	 * @return array<string, mixed>
	 */
	private function build_authorized_post_query_args( string $post_type, string $search, int $page, int $per_page ): array {
		$pto              = get_post_type_object( $post_type );
		$edit_others_cap  = is_object( $pto ) && ! empty( $pto->cap->edit_others_posts ) ? (string) $pto->cap->edit_others_posts : 'edit_others_posts';
		$read_private_cap = is_object( $pto ) && ! empty( $pto->cap->read_private_posts ) ? (string) $pto->cap->read_private_posts : 'read_private_posts';
		$can_edit_others  = current_user_can( $edit_others_cap );
		$can_read_private = current_user_can( $read_private_cap );
		$query_statuses   = array( 'publish' );
		if ( $can_edit_others ) {
			$query_statuses[] = 'draft';
		}
		if ( $can_read_private ) {
			$query_statuses[] = 'private';
		}

		$query_args = array(
			'post_type'      => $post_type,
			'post_status'    => $query_statuses,
			's'              => $search,
			'orderby'        => array(
				'modified' => 'DESC',
				'ID'       => 'DESC',
			),
			'posts_per_page' => $per_page,
			'paged'          => $page,
		);
		if ( ! $can_edit_others ) {
			$query_args['has_password'] = false;
		}
		return $query_args;
	}

	/**
	 * List translated UTF-8 URL slugs per post/page/product/CPT.
	 */
	public function list_slugs( \WP_REST_Request $request ): \WP_REST_Response {
		$locale    = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post_type = sanitize_key( (string) ( $request->get_param( 'post_type' ) ?: 'all' ) );
		$search    = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );
		$page      = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page  = 25;
		$allowed   = ContentTranslator::get_public_post_types();

		if ( 'all' === $post_type || ! in_array( $post_type, $allowed, true ) ) {
			$query_types = $allowed;
		} else {
			$query_types = array( $post_type );
		}

		$can_edit_others = current_user_can( 'edit_others_posts' );
		$statuses        = array( 'publish' );
		if ( $can_edit_others ) {
			$statuses[] = 'draft';
		}
		if ( current_user_can( 'read_private_posts' ) ) {
			$statuses[] = 'private';
		}
		$query_args = array(
			'post_type'      => $query_types,
			'post_status'    => $statuses,
			's'              => $search,
			'orderby'        => array(
				'modified' => 'DESC',
				'ID'       => 'DESC',
			),
			'posts_per_page' => $per_page,
			'paged'          => $page,
		);
		if ( ! $can_edit_others ) {
			$query_args['has_password'] = false;
		}

		$query = new \WP_Query( $query_args );
		$items = array();
		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			$pid = (int) $post->ID;
			if ( ! Roles::can_translate_post( $pid ) ) {
				continue;
			}
			$rows    = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $pid, $locale ) : array();
			$tr_slug = (string) ( $rows['slug']['translated_text'] ?? '' );
			$items[] = array(
				'id'              => $pid,
				'title'           => (string) $post->post_title,
				'type'            => (string) $post->post_type,
				'status'          => (string) $post->post_status,
				'source_slug'     => rawurldecode( (string) $post->post_name ),
				'translated_slug' => $tr_slug,
				'is_manual'       => 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ),
				'preview_url'     => '' !== $locale ? $this->plugin->router()->get_post_url_for_locale( $post, $locale, (string) get_permalink( $pid ) ) : '',
			);
		}

		return rest_ensure_response(
			array(
				'items'      => $items,
				'page'       => $page,
				'total'      => (int) $query->found_posts,
				'pages'      => max( 1, (int) $query->max_num_pages ),
				'post_types' => $allowed,
			)
		);
	}

	/**
	 * Save manual or AI-generated UTF-8 URL slug translation for one post.
	 */
	public function save_or_translate_slug( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$post_id  = absint( $body['post_id'] ?? 0 );
		$locale   = sanitize_text_field( (string) ( $body['locale'] ?? $body['target_locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}
		if ( ! Roles::can_translate() || ! Roles::can_translate_post( $post_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah slug konten ini.' ), 403 );
		}

		if ( 'ai' === $action ) {
			$overwrite_manual = ! array_key_exists( 'overwrite_manual', $body ) || ! empty( $body['overwrite_manual'] );
			try {
				$this->plugin->seo()->translate_post_slug( $post_id, $locale, $overwrite_manual );
				$rows = $this->plugin->translations()->get_for_object( 'post', $post_id, $locale );
				return rest_ensure_response(
					array(
						'ok'        => true,
						'slug'      => (string) ( $rows['slug']['translated_text'] ?? '' ),
						'is_manual' => 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ),
					)
				);
			} catch ( ProviderException $e ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
			}
		}

		$clean_slug = SlugRouter::sanitize_unicode_slug( (string) ( $body['slug'] ?? '' ) );
		if ( '' === $clean_slug ) {
			$this->plugin->translations()->delete_field_for_object( 'post', $post_id, 'slug', $locale );
			return rest_ensure_response( array( 'ok' => true, 'slug' => '', 'is_manual' => false ) );
		}

		$collision = $this->plugin->slug_router()->find_object_by_slug( $clean_slug, $locale, 'post' );
		if ( null !== $collision && $collision !== $post_id ) {
			$clean_slug .= '-' . $post_id;
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$this->plugin->translations()->upsert(
			array(
				'object_type'     => 'post',
				'object_id'       => $post_id,
				'field_key'       => 'slug',
				'source_locale'   => $source_locale,
				'target_locale'   => $locale,
				'source_text'     => (string) $post->post_name,
				'translated_text' => $clean_slug,
				'status'          => 'published',
				'is_manual'       => 1,
				'provider'        => 'manual',
			),
			true
		);

		return rest_ensure_response( array( 'ok' => true, 'slug' => $clean_slug, 'is_manual' => true ) );
	}

	/**
	 * List SEO Title, Meta Description & Focus Keyword rows (Yoast SEO, Rank Math, AIOSEO, SEOPress, Core).
	 */
	public function list_seo_meta( \WP_REST_Request $request ): \WP_REST_Response {
		$locale    = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post_type = sanitize_key( (string) ( $request->get_param( 'post_type' ) ?: 'post' ) );
		$search    = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );
		$page      = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page  = 20;
		$allowed   = ContentTranslator::get_public_post_types();
		if ( ! in_array( $post_type, $allowed, true ) ) {
			$post_type = 'post';
		}

		$query_args = $this->build_authorized_post_query_args( $post_type, $search, $page, $per_page );
		$query      = new \WP_Query( $query_args );

		$seo_plugin = SiteHealth::detect_seo_plugin();

		$items = array();
		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			$pid = (int) $post->ID;
			if ( ! Roles::can_translate_post( $pid ) ) {
				continue;
			}
			$rows = '' !== $locale ? $this->plugin->translations()->get_for_object( 'seo', $pid, $locale ) : array();

			$raw_title = (string) ( get_post_meta( $pid, '_yoast_wpseo_title', true )
				?: get_post_meta( $pid, 'rank_math_title', true )
				?: get_post_meta( $pid, '_aioseo_title', true )
				?: get_post_meta( $pid, '_seopress_titles_title', true )
				?: '' );
			$src_title = SeoTranslator::resolve_seo_source_title( $raw_title, (string) $post->post_title );
			$raw_desc  = (string) ( get_post_meta( $pid, '_yoast_wpseo_metadesc', true )
				?: get_post_meta( $pid, 'rank_math_description', true )
				?: get_post_meta( $pid, '_aioseo_description', true )
				?: get_post_meta( $pid, '_seopress_titles_desc', true )
				?: ( '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ) );
			$src_desc  = SeoTranslator::trim_seo_length( wp_strip_all_tags( strip_shortcodes( $raw_desc ) ), SeoTranslator::SEO_DESC_MAX_CHARS );
			$src_kw    = (string) ( get_post_meta( $pid, '_yoast_wpseo_focuskw', true ) ?: get_post_meta( $pid, 'rank_math_focus_keyword', true ) ?: '' );

			$items[] = array(
				'id'         => $pid,
				'title'      => (string) $post->post_title,
				'type'       => (string) $post->post_type,
				'source'     => array(
					'seo_title'        => $src_title,
					'meta_description' => $src_desc,
					'focus_keyword'    => $src_kw,
				),
				'translated' => array(
					'seo_title'        => (string) ( $rows['_mlbs_seo_title']['translated_text'] ?? $rows['_yoast_wpseo_title']['translated_text'] ?? $rows['rank_math_title']['translated_text'] ?? $rows['_aioseo_title']['translated_text'] ?? $rows['_seopress_titles_title']['translated_text'] ?? '' ),
					'meta_description' => (string) ( $rows['_mlbs_meta_desc']['translated_text'] ?? $rows['_yoast_wpseo_metadesc']['translated_text'] ?? $rows['rank_math_description']['translated_text'] ?? $rows['_aioseo_description']['translated_text'] ?? $rows['_seopress_titles_desc']['translated_text'] ?? '' ),
					'focus_keyword'    => (string) ( $rows['_mlbs_focus_kw']['translated_text'] ?? $rows['_yoast_wpseo_focuskw']['translated_text'] ?? $rows['rank_math_focus_keyword']['translated_text'] ?? '' ),
				),
				'is_manual'  => 1 === (int) ( $rows['_mlbs_seo_title']['is_manual'] ?? $rows['_yoast_wpseo_title']['is_manual'] ?? 0 ),
			);
		}

		return rest_ensure_response(
			array(
				'items'      => $items,
				'page'       => $page,
				'total'      => (int) $query->found_posts,
				'pages'      => max( 1, (int) $query->max_num_pages ),
				'post_types' => $allowed,
				'seo_plugin' => $seo_plugin,
				'sitemap'    => $this->plugin->sitemap_engine()->get_active_sitemap_summary(),
			)
		);
	}

	/**
	 * Save manual or AI-generated SEO Title, Meta Description & Focus Keyword for one post.
	 */
	public function save_or_translate_seo_meta( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$post_id  = absint( $body['post_id'] ?? 0 );
		$locale   = sanitize_text_field( (string) ( $body['locale'] ?? $body['target_locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}
		if ( ! Roles::can_translate() || ! Roles::can_translate_post( $post_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah SEO konten ini.' ), 403 );
		}

		if ( 'ai' === $action ) {
			$overwrite_manual = ! array_key_exists( 'overwrite_manual', $body ) || ! empty( $body['overwrite_manual'] );
			try {
				$this->plugin->seo()->translate_post_seo_full( $post_id, $locale, $overwrite_manual );
				$rows = $this->plugin->translations()->get_for_object( 'seo', $post_id, $locale );
				return rest_ensure_response(
					array(
						'ok'               => true,
						'seo_title'        => (string) ( $rows['_mlbs_seo_title']['translated_text'] ?? $rows['_yoast_wpseo_title']['translated_text'] ?? $rows['rank_math_title']['translated_text'] ?? $rows['_aioseo_title']['translated_text'] ?? $rows['_seopress_titles_title']['translated_text'] ?? '' ),
						'meta_description' => (string) ( $rows['_mlbs_meta_desc']['translated_text'] ?? $rows['_yoast_wpseo_metadesc']['translated_text'] ?? $rows['rank_math_description']['translated_text'] ?? $rows['_aioseo_description']['translated_text'] ?? $rows['_seopress_titles_desc']['translated_text'] ?? '' ),
						'focus_keyword'    => (string) ( $rows['_mlbs_focus_kw']['translated_text'] ?? $rows['_yoast_wpseo_focuskw']['translated_text'] ?? $rows['rank_math_focus_keyword']['translated_text'] ?? '' ),
						'is_manual'        => 1 === (int) ( $rows['_mlbs_seo_title']['is_manual'] ?? $rows['_yoast_wpseo_title']['is_manual'] ?? 0 ),
					)
				);
			} catch ( ProviderException $e ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
			}
		}

		$title         = SeoTranslator::trim_seo_length( sanitize_text_field( (string) ( $body['seo_title'] ?? '' ) ), SeoTranslator::SEO_TITLE_MAX_CHARS );
		$desc          = SeoTranslator::trim_seo_length( sanitize_textarea_field( (string) ( $body['meta_description'] ?? '' ) ), SeoTranslator::SEO_DESC_MAX_CHARS );
		$kw            = sanitize_text_field( (string) ( $body['focus_keyword'] ?? '' ) );
		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		$raw_title = (string) ( get_post_meta( $post_id, '_yoast_wpseo_title', true )
			?: get_post_meta( $post_id, 'rank_math_title', true )
			?: get_post_meta( $post_id, '_aioseo_title', true )
			?: get_post_meta( $post_id, '_seopress_titles_title', true )
			?: '' );
		$src_title = SeoTranslator::resolve_seo_source_title( $raw_title, (string) $post->post_title );
		$src_desc  = (string) ( get_post_meta( $post_id, '_yoast_wpseo_metadesc', true )
			?: get_post_meta( $post_id, 'rank_math_description', true )
			?: get_post_meta( $post_id, '_aioseo_description', true )
			?: get_post_meta( $post_id, '_seopress_titles_desc', true )
			?: $post->post_excerpt
			?: $post->post_title );
		$src_kw    = (string) ( get_post_meta( $post_id, '_yoast_wpseo_focuskw', true ) ?: get_post_meta( $post_id, 'rank_math_focus_keyword', true ) ?: '' );

		$pairs = array(
			array(
				'keys' => array( '_mlbs_seo_title', '_yoast_wpseo_title', 'rank_math_title', '_aioseo_title', '_seopress_titles_title' ),
				'src'  => $src_title,
				'val'  => $title,
			),
			array(
				'keys' => array( '_mlbs_meta_desc', '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description', '_seopress_titles_desc' ),
				'src'  => $src_desc,
				'val'  => $desc,
			),
			array(
				'keys' => array( '_mlbs_focus_kw', '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ),
				'src'  => $src_kw,
				'val'  => $kw,
			),
		);

		foreach ( $pairs as $p ) {
			foreach ( $p['keys'] as $fk ) {
				if ( '' === trim( $p['val'] ) ) {
					$this->plugin->translations()->delete_field_for_object( 'seo', $post_id, $fk, $locale );
					continue;
				}
				$this->plugin->translations()->upsert(
					array(
						'object_type'     => 'seo',
						'object_id'       => $post_id,
						'field_key'       => $fk,
						'source_locale'   => $source_locale,
						'target_locale'   => $locale,
						'source_text'     => '' !== trim( $p['src'] ) ? $p['src'] : $p['val'],
						'translated_text' => $p['val'],
						'status'          => 'published',
						'is_manual'       => 1,
						'provider'        => 'manual',
					),
					true
				);
			}
		}

		return rest_ensure_response(
			array(
				'ok'               => true,
				'seo_title'        => $title,
				'meta_description' => $desc,
				'focus_keyword'    => $kw,
				'is_manual'        => true,
			)
		);
	}

	/**
	 * List live theme/plugin option strings declared in active `wpml-config.xml` files.
	 */
	public function list_admin_texts( \WP_REST_Request $request ): \WP_REST_Response {
		$targets = array_values( (array) $this->plugin->settings()->get( 'target_locales', array() ) );
		$catalog = Settings::locale_catalog();
		$locale  = sanitize_text_field( (string) $request->get_param( 'locale' ) );
		if ( '' === $locale ) {
			$locale = (string) ( $targets[0] ?? 'en_US' );
		}
		if ( '' === $locale || ! isset( $catalog[ $locale ] ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Bahasa target tidak valid.' ), 400 );
		}

		$search   = sanitize_text_field( (string) $request->get_param( 'search' ) );
		$page     = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page = max( 1, min( 50, absint( $request->get_param( 'per_page' ) ?: 50 ) ) );

		$result          = $this->plugin->admin_texts()->list_entries( $locale, $search, $page, $per_page );
		$result['files'] = $this->plugin->lang_config()->summary()['files'];

		return rest_ensure_response( $result );
	}

	/**
	 * Save (or clear) a manual translation for one `wpml-config.xml` admin-text option key.
	 *
	 * Security invariants:
	 * - Strictly Administrator-only (`can_write_admin_texts()`).
	 * - `field_key` must exist in the active `wpml-config.xml` index with a live option string (otherwise HTTP 400).
	 * - Canonical `source_text` is ALWAYS read server-side from `wp_options`; any client `source_text` is ignored.
	 */
	public function save_admin_text( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body   = $request->get_json_params();
		$body       = is_array( $raw_body ) ? $raw_body : array();
		$field_key  = trim( (string) ( $body['field_key'] ?? '' ) );
		$locale     = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$translated = (string) ( $body['translated_text'] ?? '' );
		$catalog    = Settings::locale_catalog();

		if ( '' === $locale || ! isset( $catalog[ $locale ] ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Bahasa target tidak valid.' ), 400 );
		}

		$auth = $this->plugin->admin_texts()->resolve_authoritative_entry( $field_key );
		if ( null === $auth ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Kunci opsi tema/plugin tidak ditemukan dalam indeks konfigurasi aktif.' ), 400 );
		}

		if ( '' === trim( $translated ) ) {
			$this->plugin->translations()->delete_field_for_object( 'option', 0, $auth['field_key'], $locale );
			$this->plugin->admin_texts()->reset_runtime_cache();
			return rest_ensure_response(
				array(
					'ok'              => true,
					'field_key'       => $auth['field_key'],
					'source_text'     => $auth['source_text'],
					'translated_text' => '',
					'status'          => 'untranslated',
					'deleted'         => true,
				)
			);
		}

		$clean = \MultiBasa\Compat\AdminTextTranslator::sanitize_option_translation( $auth['source_text'], $translated );
		if ( '' === trim( $clean ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Nilai terjemahan tidak valid untuk tipe opsi ini.' ), 400 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$saved         = $this->plugin->translations()->upsert(
			array(
				'object_type'     => 'option',
				'object_id'       => 0,
				'field_key'       => $auth['field_key'],
				'source_locale'   => $source_locale,
				'target_locale'   => $locale,
				'source_text'     => $auth['source_text'],
				'translated_text' => $clean,
				'status'          => 'published',
				'is_manual'       => 1,
				'provider'        => 'manual',
			),
			true
		);
		$this->plugin->admin_texts()->reset_runtime_cache();

		if ( ! $saved ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Gagal menyimpan terjemahan opsi.' ), 500 );
		}

		return rest_ensure_response(
			array(
				'ok'              => true,
				'field_key'       => $auth['field_key'],
				'source_text'     => $auth['source_text'],
				'translated_text' => $clean,
				'status'          => 'translated',
				'is_manual'       => true,
			)
		);
	}

	/**
	 * Translate selected or untranslated `wpml-config.xml` admin-text options via user-triggered BYOK AI.
	 */
	public function ai_translate_admin_texts( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body         = $request->get_json_params();
		$body             = is_array( $raw_body ) ? $raw_body : array();
		$locale           = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );
		$catalog          = Settings::locale_catalog();

		if ( '' === $locale || ! isset( $catalog[ $locale ] ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Bahasa target tidak valid.' ), 400 );
		}

		$all_entries = $this->plugin->admin_texts()->collect_configured_entries();
		$stored_map  = $this->plugin->translations()->get_options_for_locale( $locale );
		$req_keys    = is_array( $body['field_keys'] ?? null ) ? $body['field_keys'] : array();
		$explicit    = ! empty( $req_keys );
		$queue       = array();

		if ( $explicit ) {
			foreach ( array_slice( $req_keys, 0, 30 ) as $rk ) {
				$k = trim( (string) $rk );
				if ( '' !== $k && isset( $all_entries[ $k ] ) ) {
					$queue[ $k ] = $all_entries[ $k ];
				}
			}
		} else {
			foreach ( $all_entries as $k => $entry ) {
				if ( count( $queue ) >= 25 ) {
					break;
				}
				if ( $entry['is_url'] ) {
					continue;
				}
				$hash = $this->plugin->translations()->hash_text( $entry['source_text'] );
				$row  = $stored_map[ $k ][ $hash ] ?? null;
				if ( is_array( $row ) && '' !== trim( (string) ( $row['translated_text'] ?? '' ) ) ) {
					continue;
				}
				$queue[ $k ] = $entry;
			}
		}

		$translated_count = 0;
		$skipped          = 0;
		$errors           = array();
		$updated_items    = array();

		foreach ( $queue as $fk => $entry ) {
			if ( $entry['is_url'] && ! $explicit ) {
				++$skipped;
				continue;
			}
			try {
				$res = $this->plugin->translator()->translate_field(
					$entry['source_text'],
					$locale,
					'option',
					0,
					$fk,
					$overwrite_manual,
					true
				);
			} catch ( \MultiBasa\Providers\ProviderException $e ) {
				$errors[] = $entry['label'] . ': ' . $e->getMessage();
				continue;
			} catch ( \Throwable $e ) {
				$errors[] = $entry['label'] . ': ' . $e->getMessage();
				continue;
			}

			$translated_text = (string) ( $res['text'] ?? '' );
			if ( '' === trim( $translated_text ) ) {
				$errors[] = $entry['label'] . ': Empty translation returned.';
				continue;
			}
			++$translated_count;
			$updated_items[ $fk ] = $translated_text;
		}

		$this->plugin->admin_texts()->reset_runtime_cache();

		// Recompute accurate remaining untranslated non-URL admin-text entries so callers can iterate until 0.
		$remaining_count = 0;
		$after_map       = $this->plugin->translations()->get_options_for_locale( $locale );
		foreach ( $all_entries as $k => $entry ) {
			if ( ! empty( $entry['is_url'] ) ) {
				continue;
			}
			$hash = $this->plugin->translations()->hash_text( (string) ( $entry['source_text'] ?? '' ) );
			$row  = $after_map[ $k ][ $hash ] ?? null;
			if ( ! is_array( $row ) || '' === trim( (string) ( $row['translated_text'] ?? '' ) ) ) {
				++$remaining_count;
			}
		}

		return rest_ensure_response(
			array(
				'ok'         => empty( $errors ) || $translated_count > 0,
				'translated' => $translated_count,
				'skipped'    => $skipped,
				'remaining'  => $remaining_count,
				'done'       => 0 === $remaining_count,
				'errors'     => $errors,
				'items'      => $updated_items,
			)
		);
	}
}
