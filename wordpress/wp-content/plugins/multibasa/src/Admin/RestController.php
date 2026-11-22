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
use MultiBasa\Core\Settings;
use MultiBasa\Integrations\ContentTranslator;
use MultiBasa\Providers\ProviderException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class RestController {

	public const NAMESPACE = 'multibasa/v1';

	private Plugin $plugin;

	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	public function register_hooks(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		$admin_perm = array( $this, 'can_manage' );

		// Dashboard & Overview stats.
		register_rest_route(
			self::NAMESPACE,
			'/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_stats' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Setup Wizard full-site inventory for One-Click Translate All Languages.
		register_rest_route(
			self::NAMESPACE,
			'/wizard/site-inventory',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_wizard_site_inventory' ),
				'permission_callback' => $admin_perm,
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
					'permission_callback' => $admin_perm,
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
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/taxonomies',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_taxonomies_and_site' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Dedicated URL Slugs, SEO Meta Description & Menus/Media management tabs.
		register_rest_route(
			self::NAMESPACE,
			'/slugs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_slugs' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/slugs/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_slug' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/seo-meta',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_seo_meta' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/seo-meta/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_seo_meta' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/menus-media',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_menus_and_media' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			self::NAMESPACE,
			'/menus-media/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_menu_media' ),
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
			'/translate/post',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'translate_single_post' ),
				'permission_callback' => array( $this, 'can_edit_requested_post' ),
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

		// Async Jobs Queue (Start, Poll, AJAX Tick Heartbeat, Pause/Resume/Cancel).
		register_rest_route(
			self::NAMESPACE,
			'/jobs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_jobs' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/start',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'start_job' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_job' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/(?P<id>\d+)/tick',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'tick_job' ),
				'permission_callback' => $admin_perm,
			)
		);

		register_rest_route(
			self::NAMESPACE,
			'/jobs/(?P<id>\d+)/control',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'control_job' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Theme & Plugin .po / .mo / .l10n.php Translator.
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

		// Glossary CRUD + CSV Import/Export.
		register_rest_route(
			self::NAMESPACE,
			'/glossary',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_glossary' ),
					'permission_callback' => $admin_perm,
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
				'permission_callback' => $admin_perm,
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

		// Pro License routes (registered only when Pro module exists).
		if ( class_exists( '\MultiBasa\Pro\Bootstrap' ) ) {
			register_rest_route(
				self::NAMESPACE,
				'/license',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_license_state' ),
					'permission_callback' => $admin_perm,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/license/activate',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'activate_license' ),
					'permission_callback' => $admin_perm,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/license/deactivate',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'deactivate_license' ),
					'permission_callback' => $admin_perm,
				)
			);
			register_rest_route(
				self::NAMESPACE,
				'/license/validate',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'validate_license' ),
					'permission_callback' => $admin_perm,
				)
			);
		}
	}

	public function can_manage(): bool {
		return current_user_can( 'manage_options' );
	}

	public function can_edit_requested_post( \WP_REST_Request $request ): bool {
		$post_id = absint( $request->get_param( 'id' ) ?: $request->get_param( 'post_id' ) );
		if ( $post_id > 0 ) {
			return current_user_can( 'edit_post', $post_id );
		}
		return current_user_can( 'manage_options' );
	}

	public function get_stats(): \WP_REST_Response {
		$settings   = $this->plugin->settings()->all();
		$keys       = $this->plugin->crypto()->get_masked_status();
		$trans      = $this->plugin->translations()->get_stats();
		$usage      = $this->plugin->logs()->get_summary();
		$jobs       = $this->plugin->jobs()->list_recent( 5 );
		$has_any_key = false;
		foreach ( $keys as $k ) {
			if ( ! empty( $k['has_key'] ) ) {
				$has_any_key = true;
				break;
			}
		}

		$onboarding = array(
			'dismissed'        => ! empty( $settings['onboarding_dismissed'] ),
			'step_languages'   => ! empty( $settings['target_locales'] ),
			'step_provider'    => $has_any_key,
			'step_translation' => $trans['total_entries'] > 0,
		);

		return rest_ensure_response(
			array(
				'translations'       => $trans,
				'usage'              => $usage,
				'recent_jobs'        => $jobs,
				'onboarding'         => $onboarding,
				'is_pro_build'       => defined( 'MLBS_IS_PRO_BUILD' ) && MLBS_IS_PRO_BUILD,
				'is_pro_active'      => $this->plugin->is_pro_licensed(),
				'max_target_locales' => $this->plugin->max_target_locales(),
				'woocommerce'        => class_exists( 'WooCommerce' ),
				'elementor'          => defined( 'ELEMENTOR_VERSION' ),
			)
		);
	}

	/**
	 * Return full site inventory (all published public posts/pages/CPTs, WooCommerce products,
	 * and public taxonomy terms) for the Setup Wizard One-Click Translate All Languages workflow.
	 */
	public function get_wizard_site_inventory(): \WP_REST_Response {
		$excluded_types = array(
			'attachment',
			'revision',
			'nav_menu_item',
			'elementor_library',
			'e-floating-buttons',
			'wp_block',
			'wp_navigation',
			'wp_template',
			'wp_template_part',
			'oembed_cache',
		);

		$public_types = get_post_types( array( 'public' => true ), 'names' );
		$public_types = array_values( array_diff( $public_types, $excluded_types ) );

		$has_wc           = class_exists( 'WooCommerce' );
		$can_translate_wc = $has_wc;

		$product_ids = array();
		if ( $can_translate_wc && in_array( 'product', $public_types, true ) ) {
			$product_ids = get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'posts_per_page' => 250,
					'fields'         => 'ids',
					'orderby'        => 'ID',
					'order'          => 'ASC',
				)
			);
			$product_ids = array_values( array_map( 'intval', is_array( $product_ids ) ? $product_ids : array() ) );
		}

		$content_types = array_values( array_diff( $public_types, array( 'product' ) ) );
		$post_ids      = array();
		$post_count    = 0;
		$page_count    = 0;
		$cpt_count     = 0;

		if ( ! empty( $content_types ) ) {
			$posts = get_posts(
				array(
					'post_type'      => $content_types,
					'post_status'    => 'publish',
					'posts_per_page' => 250,
					'orderby'        => 'ID',
					'order'          => 'ASC',
				)
			);
			foreach ( $posts as $p ) {
				if ( ! ( $p instanceof \WP_Post ) ) {
					continue;
				}
				$post_ids[] = (int) $p->ID;
				if ( 'post' === $p->post_type ) {
					++$post_count;
				} elseif ( 'page' === $p->post_type ) {
					++$page_count;
				} else {
					++$cpt_count;
				}
			}
		}

		$taxonomies = get_taxonomies( array( 'public' => true ), 'names' );
		unset( $taxonomies['post_format'] );
		$term_ids = array();
		if ( ! empty( $taxonomies ) ) {
			$raw_terms = get_terms(
				array(
					'taxonomy'   => array_values( $taxonomies ),
					'hide_empty' => false,
					'fields'     => 'ids',
					'number'     => 250,
				)
			);
			if ( is_array( $raw_terms ) ) {
				$term_ids = array_values( array_map( 'intval', $raw_terms ) );
			}
		}

		$active_theme = wp_get_theme();
		$theme_domain = sanitize_key( (string) $active_theme->get( 'TextDomain' ) );

		// Navigation Menu items (excluding MultiBasa switcher placeholder).
		$menu_item_ids = array();
		$nav_menus     = wp_get_nav_menus();
		if ( is_array( $nav_menus ) ) {
			foreach ( $nav_menus as $menu ) {
				$m_items = wp_get_nav_menu_items( $menu->term_id );
				if ( ! is_array( $m_items ) ) {
					continue;
				}
				foreach ( $m_items as $mi ) {
					if ( '#mlbs-language-switcher' === (string) ( $mi->url ?? '' ) ) {
						continue;
					}
					if ( '' !== trim( (string) ( $mi->title ?? '' ) ) ) {
						$menu_item_ids[] = (int) $mi->ID;
					}
				}
			}
		}
		$menu_item_ids = array_values( array_unique( $menu_item_ids ) );

		// Media Library images with translatable Alt Text or Caption.
		$media_ids   = array();
		$attachments = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => 200,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		foreach ( $attachments as $att ) {
			if ( ! ( $att instanceof \WP_Post ) ) {
				continue;
			}
			$alt = trim( (string) get_post_meta( (int) $att->ID, '_wp_attachment_image_alt', true ) );
			$cap = trim( (string) $att->post_excerpt );
			if ( '' !== $alt || '' !== $cap ) {
				$media_ids[] = (int) $att->ID;
			}
		}

		// Active Gettext domains: WordPress Core (default) + Active Theme + Active Plugins.
		$gettext_domains = array();
		$scanned         = $this->plugin->gettext()->scan_domains();
		foreach ( $scanned as $dom ) {
			if ( empty( $dom['is_active'] ) ) {
				continue;
			}
			$d_key = sanitize_key( (string) ( $dom['domain'] ?? '' ) );
			if ( '' === $d_key || 'multibasa' === $d_key ) {
				continue;
			}
			$gettext_domains[] = array(
				'domain' => $d_key,
				'name'   => (string) ( $dom['name'] ?? $d_key ),
				'type'   => (string) ( $dom['type'] ?? 'plugin' ),
			);
		}

		return rest_ensure_response(
			array(
				'post_ids'                  => $post_ids,
				'product_ids'               => $product_ids,
				'term_ids'                  => $term_ids,
				'menu_item_ids'             => $menu_item_ids,
				'media_ids'                 => $media_ids,
				'gettext_domains'           => $gettext_domains,
				'active_theme_domain'       => $theme_domain,
				'can_translate_woocommerce' => $can_translate_wc,
				'can_translate_gettext_ai'  => true,
				'counts'                    => array(
					'posts'           => $post_count,
					'pages'           => $page_count,
					'products'        => count( $product_ids ),
					'other_cpts'      => $cpt_count,
					'terms'           => count( $term_ids ),
					'menu_items'      => count( $menu_item_ids ),
					'media'           => count( $media_ids ),
					'gettext_domains' => count( $gettext_domains ),
					'total_items'     => count( $post_ids ) + count( $product_ids ) + count( $term_ids ) + count( $menu_item_ids ) + count( $media_ids ),
				),
			)
		);
	}

	public function get_settings(): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'settings'           => $this->plugin->settings()->all(),
				'keys'               => $this->plugin->crypto()->get_masked_status(),
				'catalog'            => Settings::locale_catalog(),
				'is_pro_active'      => $this->plugin->is_pro_licensed(),
				'max_target_locales' => $this->plugin->max_target_locales(),
			)
		);
	}

	public function save_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new \WP_REST_Response( array( 'message' => 'Invalid JSON body.' ), 400 );
		}

		$max_targets = $this->plugin->max_target_locales();
		if ( $max_targets > 0 && isset( $body['target_locales'] ) && is_array( $body['target_locales'] ) ) {
			$source = (string) ( $body['source_locale'] ?? $this->plugin->settings()->get( 'source_locale', 'id_ID' ) );
			$unique = array_values( array_unique( array_filter( array_map( 'strval', $body['target_locales'] ), static fn( string $l ): bool => '' !== $l && $l !== $source ) ) );
			if ( count( $unique ) > $max_targets ) {
				return new \WP_REST_Response(
					array(
						'ok'      => false,
						'code'    => 'free_language_limit',
						'message' => 'Mode Free mendukung maksimal 1 bahasa target (1 bahasa utama + 1 bahasa switch). Aktifkan Lisensi Pro untuk bahasa tanpa batas.',
					),
					403
				);
			}
		}

		// Strictly gate White-Label activation behind verified Pro Agency license.
		if ( isset( $body['white_label'] ) && is_array( $body['white_label'] ) && ! $this->plugin->is_pro_licensed( 'white_label' ) ) {
			$body['white_label']['enabled'] = false;
		}

		$saved = $this->plugin->settings()->update( $body, $max_targets );
		return rest_ensure_response(
			array(
				'ok'                 => true,
				'settings'           => $saved,
				'is_pro_active'      => $this->plugin->is_pro_licensed(),
				'max_target_locales' => $max_targets,
			)
		);
	}

	public function import_settings( \WP_REST_Request $request ): \WP_REST_Response {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) || ! is_array( $body['settings'] ?? null ) ) {
			return new \WP_REST_Response( array( 'message' => 'Format JSON pengaturan tidak valid.' ), 400 );
		}

		$import_data = $body['settings'];
		if ( isset( $import_data['white_label'] ) && is_array( $import_data['white_label'] ) && ! $this->plugin->is_pro_licensed( 'white_label' ) ) {
			$import_data['white_label']['enabled'] = false;
		}

		$saved = $this->plugin->settings()->update( $import_data, $this->plugin->max_target_locales() );
		return rest_ensure_response(
			array(
				'ok'       => true,
				'settings' => $saved,
			)
		);
	}

	public function purge_cache( \WP_REST_Request $request ): \WP_REST_Response {
		$body           = $request->get_json_params();
		$include_manual = is_array( $body ) && ! empty( $body['include_manual'] );
		$deleted        = $this->plugin->translations()->purge( $include_manual );

		return rest_ensure_response(
			array(
				'ok'      => true,
				'deleted' => $deleted,
			)
		);
	}

	public function save_provider_key( \WP_REST_Request $request ): \WP_REST_Response {
		$body     = $request->get_json_params();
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
		$body     = $request->get_json_params();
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
		$post_type = sanitize_key( (string) ( $request->get_param( 'post_type' ) ?: 'post' ) );
		$allowed   = ContentTranslator::get_public_post_types();
		if ( ! in_array( $post_type, $allowed, true ) ) {
			$post_type = 'post';
		}

		$search       = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );
		$page         = max( 1, absint( $request->get_param( 'page' ) ?: 1 ) );
		$per_page     = 25;
		$trans_status = sanitize_key( (string) ( $request->get_param( 'trans_status' ) ?: 'all' ) );
		$filter_loc   = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$wc_cat       = absint( $request->get_param( 'wc_cat' ) ?: 0 );
		$wc_stock     = sanitize_key( (string) ( $request->get_param( 'wc_stock' ) ?: '' ) );

		$query_args = array(
			'post_type'      => $post_type,
			'post_status'    => array( 'publish', 'draft', 'private' ),
			's'              => $search,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'posts_per_page' => 'all' === $trans_status ? $per_page : 250,
			'paged'          => 'all' === $trans_status ? $page : 1,
		);

		if ( 'product' === $post_type ) {
			if ( $wc_cat > 0 ) {
				$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'term_id',
						'terms'    => array( $wc_cat ),
					),
				);
			}
			if ( in_array( $wc_stock, array( 'instock', 'outofstock' ), true ) ) {
				$query_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_stock_status',
						'value' => $wc_stock,
					),
				);
			}
		}

		$query = new \WP_Query( $query_args );
		$items = array();

		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			$locales_map = $this->plugin->content()->get_post_status_map( (int) $post->ID );
			if ( 'all' !== $trans_status && '' !== $filter_loc ) {
				$cur_st = (string) ( $locales_map[ $filter_loc ]['status'] ?? 'untranslated' );
				if ( $cur_st !== $trans_status ) {
					continue;
				}
			}

			$is_elementor    = 'builder' === (string) get_post_meta( (int) $post->ID, '_elementor_edit_mode', true );
			$el_widget_count = 0;
			if ( $is_elementor ) {
				$raw_el = (string) get_post_meta( (int) $post->ID, '_elementor_data', true );
				if ( '' !== trim( $raw_el ) ) {
					$el_tree = json_decode( $raw_el, true );
					if ( is_array( $el_tree ) ) {
						$el_widget_count = count( $this->plugin->elementor()->extract_strings( $el_tree ) );
					}
				}
			}

			$items[] = array(
				'id'                => (int) $post->ID,
				'title'             => (string) $post->post_title,
				'type'              => (string) $post->post_type,
				'status'            => (string) $post->post_status,
				'modified'          => (string) $post->post_modified,
				'edit_link'         => (string) get_edit_post_link( (int) $post->ID, 'raw' ),
				'is_elementor'      => $is_elementor,
				'elementor_widgets' => $el_widget_count,
				'locales'           => $locales_map,
			);
		}

		if ( 'all' !== $trans_status ) {
			$total = count( $items );
			$pages = max( 1, (int) ceil( $total / $per_page ) );
			$page  = min( $page, $pages );
			$items = array_slice( $items, ( $page - 1 ) * $per_page, $per_page );
		} else {
			$total = (int) $query->found_posts;
			$pages = max( 1, (int) $query->max_num_pages );
		}

		$product_cats = array();
		if ( 'product' === $post_type && taxonomy_exists( 'product_cat' ) ) {
			$raw_cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
			if ( is_array( $raw_cats ) ) {
				foreach ( $raw_cats as $t ) {
					if ( $t instanceof \WP_Term ) {
						$product_cats[] = array(
							'id'   => (int) $t->term_id,
							'name' => (string) $t->name,
						);
					}
				}
			}
		}

		return rest_ensure_response(
			array(
				'items'              => $items,
				'page'               => $page,
				'total'              => $total,
				'pages'              => $pages,
				'post_types'         => $allowed,
				'product_categories' => $product_cats,
			)
		);
	}

	public function list_taxonomies_and_site( \WP_REST_Request $request ): \WP_REST_Response {
		$locale = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$tax    = sanitize_key( (string) ( $request->get_param( 'taxonomy' ) ?: 'category' ) );

		$public_tax = get_taxonomies( array( 'public' => true, 'show_ui' => true ), 'names' );
		unset( $public_tax['post_format'] );
		$allowed_tax = array_values( $public_tax );
		if ( ! in_array( $tax, $allowed_tax, true ) ) {
			$tax = $allowed_tax[0] ?? 'category';
		}

		$raw_terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => false,
				'number'     => 100,
			)
		);

		$terms = array();
		if ( is_array( $raw_terms ) ) {
			foreach ( $raw_terms as $t ) {
				if ( ! ( $t instanceof \WP_Term ) ) {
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

		$blogname        = (string) get_option( 'blogname', '' );
		$blogdescription = (string) get_option( 'blogdescription', '' );
		$site_rows       = '' !== $locale ? $this->plugin->translations()->get_for_object( 'site', 0, $locale ) : array();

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
		$body             = $request->get_json_params();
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
					'message' => $e->getMessage(),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		}
	}

	public function save_manual_site_identity( \WP_REST_Request $request ): \WP_REST_Response {
		$body          = $request->get_json_params();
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
	 * List published content URL slugs & their translated UTF-8 slugs for the dedicated URL Slugs sub-tab.
	 */
	public function list_slugs( \WP_REST_Request $request ): \WP_REST_Response {
		$locale    = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post_type = sanitize_key( (string) ( $request->get_param( 'post_type' ) ?: 'all' ) );
		$search    = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );

		$public_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_types['attachment'], $public_types['elementor_library'], $public_types['e-floating-buttons'] );
		$allowed = array_values( $public_types );
		$types   = ( 'all' === $post_type || ! in_array( $post_type, $allowed, true ) ) ? $allowed : array( $post_type );

		$query = new \WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 60,
				's'              => $search,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);

		$catalog   = Settings::locale_catalog();
		$lang_code = (string) ( $catalog[ $locale ]['code'] ?? substr( $locale, 0, 2 ) );
		$items     = array();

		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			$rows = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', (int) $post->ID, $locale ) : array();
			$items[] = array(
				'id'              => (int) $post->ID,
				'title'           => (string) $post->post_title,
				'type'            => (string) $post->post_type,
				'source_slug'     => rawurldecode( (string) $post->post_name ),
				'translated_slug' => Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) ),
				'is_manual'       => 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ),
			);
		}

		return rest_ensure_response(
			array(
				'items'      => $items,
				'post_types' => $allowed,
				'lang_code'  => $lang_code,
			)
		);
	}

	/**
	 * Save manual UTF-8 slug or AI-translate a post's URL slug in 1 click.
	 */
	public function save_or_translate_slug( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$post_id = absint( $body['post_id'] ?? 0 );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( 'ai' === $action ) {
			try {
				$title_src = '' !== trim( (string) $post->post_title ) ? (string) $post->post_title : str_replace( '-', ' ', rawurldecode( (string) $post->post_name ) );
				$tr        = $this->plugin->translator()->translate_field( $title_src, $locale, 'post', $post_id, 'post_title', false, true );
				$candidate = Settings::sanitize_unicode_slug( (string) ( $tr['text'] ?? '' ) );
				if ( '' === $candidate ) {
					$candidate = Settings::sanitize_unicode_slug( (string) $post->post_name );
				}
				$collision = $this->plugin->translations()->find_object_by_slug( $candidate, $locale, 'post' );
				if ( null !== $collision && $collision !== $post_id ) {
					$candidate .= '-' . $post_id;
				}
				$this->plugin->translations()->upsert(
					array(
						'object_type'     => 'post',
						'object_id'       => $post_id,
						'field_key'       => 'slug',
						'source_locale'   => $source_locale,
						'target_locale'   => $locale,
						'source_text'     => (string) $post->post_name,
						'translated_text' => $candidate,
						'status'          => 'published',
						'is_manual'       => 0,
						'provider'        => 'slug',
					),
					true
				);
				return rest_ensure_response( array( 'ok' => true, 'slug' => $candidate, 'is_manual' => false ) );
			} catch ( ProviderException $e ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
			}
		}

		$clean_slug = Settings::sanitize_unicode_slug( (string) ( $body['slug'] ?? '' ) );
		if ( '' !== $clean_slug ) {
			$collision = $this->plugin->translations()->find_object_by_slug( $clean_slug, $locale, 'post' );
			if ( null !== $collision && $collision !== $post_id ) {
				$clean_slug .= '-' . $post_id;
			}
		}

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
	 * Detect active SEO plugin and list SEO Title, Meta Description & Focus Keyword for all published content.
	 */
	public function list_seo_meta( \WP_REST_Request $request ): \WP_REST_Response {
		$locale    = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post_type = sanitize_key( (string) ( $request->get_param( 'post_type' ) ?: 'all' ) );
		$search    = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );

		$public_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_types['attachment'], $public_types['elementor_library'], $public_types['e-floating-buttons'] );
		$allowed = array_values( $public_types );
		$types   = ( 'all' === $post_type || ! in_array( $post_type, $allowed, true ) ) ? $allowed : array( $post_type );

		$seo_plugin = defined( 'WPSEO_VERSION' )
			? 'yoast'
			: ( defined( 'RANK_MATH_VERSION' )
				? 'rankmath'
				: ( defined( 'AIOSEO_VERSION' ) ? 'aioseo' : 'core' ) );

		$query = new \WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 50,
				's'              => $search,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);

		$items = array();
		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			$pid  = (int) $post->ID;
			$rows = '' !== $locale ? $this->plugin->translations()->get_for_object( 'seo', $pid, $locale ) : array();

			$src_title = (string) ( get_post_meta( $pid, '_yoast_wpseo_title', true )
				?: get_post_meta( $pid, 'rank_math_title', true )
				?: get_post_meta( $pid, '_aioseo_title', true )
				?: $post->post_title );
			$src_desc  = (string) ( get_post_meta( $pid, '_yoast_wpseo_metadesc', true )
				?: get_post_meta( $pid, 'rank_math_description', true )
				?: get_post_meta( $pid, '_aioseo_description', true )
				?: ( '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ) );
			$src_kw    = (string) ( get_post_meta( $pid, '_yoast_wpseo_focuskw', true )
				?: get_post_meta( $pid, 'rank_math_focus_keyword', true )
				?: '' );

			$tr_title = (string) ( $rows['_mlbs_seo_title']['translated_text']
				?? $rows['_yoast_wpseo_title']['translated_text']
				?? $rows['rank_math_title']['translated_text']
				?? $rows['_aioseo_title']['translated_text']
				?? '' );
			$tr_desc  = (string) ( $rows['_mlbs_meta_desc']['translated_text']
				?? $rows['_yoast_wpseo_metadesc']['translated_text']
				?? $rows['rank_math_description']['translated_text']
				?? $rows['_aioseo_description']['translated_text']
				?? '' );
			$tr_kw    = (string) ( $rows['_mlbs_focus_kw']['translated_text']
				?? $rows['_yoast_wpseo_focuskw']['translated_text']
				?? $rows['rank_math_focus_keyword']['translated_text']
				?? '' );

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
					'seo_title'        => $tr_title,
					'meta_description' => $tr_desc,
					'focus_keyword'    => $tr_kw,
				),
				'is_manual'  => 1 === (int) ( $rows['_mlbs_meta_desc']['is_manual'] ?? $rows['_mlbs_seo_title']['is_manual'] ?? 0 ),
			);
		}

		return rest_ensure_response(
			array(
				'items'      => $items,
				'post_types' => $allowed,
				'seo_plugin' => $seo_plugin,
			)
		);
	}

	/**
	 * Save manual SEO Title / Meta Description / Focus Keyword or AI-translate them in 1 click.
	 */
	public function save_or_translate_seo_meta( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$post_id = absint( $body['post_id'] ?? 0 );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$src_title     = (string) ( get_post_meta( $post_id, '_yoast_wpseo_title', true )
			?: get_post_meta( $post_id, 'rank_math_title', true )
			?: get_post_meta( $post_id, '_aioseo_title', true )
			?: $post->post_title );
		$src_desc      = (string) ( get_post_meta( $post_id, '_yoast_wpseo_metadesc', true )
			?: get_post_meta( $post_id, 'rank_math_description', true )
			?: get_post_meta( $post_id, '_aioseo_description', true )
			?: ( '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ) );
		$src_kw        = (string) ( get_post_meta( $post_id, '_yoast_wpseo_focuskw', true )
			?: get_post_meta( $post_id, 'rank_math_focus_keyword', true )
			?: '' );

		$is_manual = 'ai' !== $action;
		$provider  = $is_manual ? 'manual' : 'ai';

		if ( 'ai' === $action ) {
			try {
				$batch_in = array();
				if ( '' !== trim( $src_title ) ) {
					$batch_in['seo_title'] = $src_title;
				}
				if ( '' !== trim( $src_desc ) ) {
					$batch_in['meta_description'] = $src_desc;
				}
				if ( '' !== trim( $src_kw ) ) {
					$batch_in['focus_keyword'] = $src_kw;
				}
				$res        = ! empty( $batch_in ) ? $this->plugin->translator()->translate_plain_batch( $batch_in, $locale ) : array( 'translations' => array(), 'provider' => 'ai' );
				$tr_map     = $res['translations'] ?? array();
				$provider   = (string) ( $res['provider'] ?? 'ai' );
				$seo_title  = sanitize_text_field( (string) ( $tr_map['seo_title'] ?? '' ) );
				$meta_desc  = sanitize_textarea_field( (string) ( $tr_map['meta_description'] ?? '' ) );
				$focus_kw   = sanitize_text_field( (string) ( $tr_map['focus_keyword'] ?? '' ) );
			} catch ( ProviderException $e ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
			}
		} else {
			$seo_title = sanitize_text_field( (string) ( $body['seo_title'] ?? '' ) );
			$meta_desc = sanitize_textarea_field( (string) ( $body['meta_description'] ?? '' ) );
			$focus_kw  = sanitize_text_field( (string) ( $body['focus_keyword'] ?? '' ) );
		}

		$writes = array(
			array( 'keys' => array( '_mlbs_seo_title', '_yoast_wpseo_title', 'rank_math_title', '_aioseo_title' ), 'src' => $src_title, 'val' => $seo_title ),
			array( 'keys' => array( '_mlbs_meta_desc', '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description' ), 'src' => $src_desc, 'val' => $meta_desc ),
			array( 'keys' => array( '_mlbs_focus_kw', '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ), 'src' => $src_kw, 'val' => $focus_kw ),
		);

		foreach ( $writes as $w ) {
			if ( '' === trim( $w['val'] ) && '' === trim( $w['src'] ) ) {
				continue;
			}
			foreach ( $w['keys'] as $fk ) {
				$this->plugin->translations()->upsert(
					array(
						'object_type'     => 'seo',
						'object_id'       => $post_id,
						'field_key'       => $fk,
						'source_locale'   => $source_locale,
						'target_locale'   => $locale,
						'source_text'     => '' !== trim( $w['src'] ) ? $w['src'] : $w['val'],
						'translated_text' => $w['val'],
						'status'          => 'published',
						'is_manual'       => $is_manual ? 1 : 0,
						'provider'        => $provider,
					),
					true
				);
			}
		}

		return rest_ensure_response(
			array(
				'ok'               => true,
				'seo_title'        => $seo_title,
				'meta_description' => $meta_desc,
				'focus_keyword'    => $focus_kw,
				'is_manual'        => $is_manual,
			)
		);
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
						if ( ! is_object( $it ) || '#mlbs-language-switcher' === (string) ( $it->url ?? '' ) ) {
							continue;
						}
						$mid  = (int) ( $it->ID ?? 0 );
						$rows = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $mid, $locale ) : array();
						$m_items[] = array(
							'id'               => $mid,
							'title'            => (string) ( $it->title ?? '' ),
							'translated_title' => (string) ( $rows['post_title']['translated_text'] ?? '' ),
							'is_manual'        => 1 === (int) ( $rows['post_title']['is_manual'] ?? 0 ),
						);
					}
				}
				$menus_out[] = array(
					'id'    => (int) $menu->term_id,
					'name'  => (string) $menu->name,
					'items' => $m_items,
				);
			}
		}

		// 2. Media Library images (Alt Text & Caption).
		$media_posts = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'post_status'    => 'inherit',
				'posts_per_page' => 40,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$media_out = array();
		foreach ( $media_posts as $att ) {
			if ( ! ( $att instanceof \WP_Post ) ) {
				continue;
			}
			$aid   = (int) $att->ID;
			$rows  = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $aid, $locale ) : array();
			$thumb = wp_get_attachment_image_url( $aid, 'thumbnail' );
			$media_out[] = array(
				'id'                 => $aid,
				'title'              => (string) $att->post_title,
				'thumb'              => is_string( $thumb ) ? $thumb : '',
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
		$body    = $request->get_json_params();
		$kind    = sanitize_key( (string) ( $body['kind'] ?? 'menu' ) );
		$id      = absint( $body['id'] ?? 0 );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( 'menu' === $kind ) {
			$src_title = (string) ( '' !== trim( (string) $post->post_title ) ? $post->post_title : get_the_title( (int) get_post_meta( $id, '_menu_item_object_id', true ) ) );
			if ( 'ai' === $action ) {
				try {
					$res = $this->plugin->translator()->translate_field( $src_title, $locale, 'post', $id, 'post_title', true, true );
					return rest_ensure_response( array( 'ok' => true, 'translated_title' => (string) ( $res['text'] ?? '' ), 'is_manual' => false ) );
				} catch ( ProviderException $e ) {
					return new \WP_REST_Response( array( 'ok' => false, 'message' => $e->getMessage() ), $e->get_http_status() >= 400 ? $e->get_http_status() : 502 );
				}
			}

			$val = sanitize_text_field( (string) ( $body['translated_title'] ?? '' ) );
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

		// Media attachment Alt Text & Caption.
		$src_alt     = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
		$src_caption = (string) $post->post_excerpt;

		if ( 'ai' === $action ) {
			try {
				$batch_in = array();
				if ( '' !== trim( $src_alt ) ) {
					$batch_in['alt'] = $src_alt;
				}
				if ( '' !== trim( $src_caption ) ) {
					$batch_in['caption'] = $src_caption;
				}
				if ( empty( $batch_in ) && '' !== trim( (string) $post->post_title ) ) {
					$batch_in['alt'] = (string) $post->post_title;
				}
				$res        = ! empty( $batch_in ) ? $this->plugin->translator()->translate_plain_batch( $batch_in, $locale ) : array( 'translations' => array(), 'provider' => 'ai' );
				$tr_map     = $res['translations'] ?? array();
				$provider   = (string) ( $res['provider'] ?? 'ai' );
				$tr_alt     = sanitize_text_field( (string) ( $tr_map['alt'] ?? '' ) );
				$tr_caption = sanitize_textarea_field( (string) ( $tr_map['caption'] ?? '' ) );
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

		if ( '' !== trim( $tr_alt ) || '' !== trim( $src_alt ) ) {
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
				true
			);
		}
		if ( '' !== trim( $tr_caption ) || '' !== trim( $src_caption ) ) {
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
				true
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
		$post_id          = absint( $body['post_id'] ?? 0 );
		$target_locale    = sanitize_text_field( (string) ( $body['target_locale'] ?? '' ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );

		if ( $post_id <= 0 || '' === $target_locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'post_id dan target_locale wajib diisi.' ), 400 );
		}

		try {
			$res = $this->plugin->content()->translate_post( $post_id, $target_locale, $overwrite_manual );
			return rest_ensure_response( $res );
		} catch ( ProviderException $e ) {
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => $e->getMessage(),
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		}
	}

	public function get_post_translations( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id = absint( $request->get_param( 'id' ) );
		$locale  = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) ) {
			return new \WP_REST_Response( array( 'message' => 'Post tidak ditemukan.' ), 404 );
		}

		$rows             = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', $post_id, $locale ) : array();
		$is_elementor     = 'builder' === (string) get_post_meta( $post_id, '_elementor_edit_mode', true );
		$elementor_fields = $is_elementor ? $this->plugin->elementor()->get_editor_fields( $post_id, $locale ) : array();

		return rest_ensure_response(
			array(
				'post_id'          => $post_id,
				'locale'           => $locale,
				'is_elementor'     => $is_elementor,
				'elementor_fields' => $elementor_fields,
				'source'           => array(
					'post_title'   => (string) $post->post_title,
					'post_excerpt' => (string) $post->post_excerpt,
					'post_content' => (string) $post->post_content,
					'slug'         => rawurldecode( (string) $post->post_name ),
				),
				'translations'     => array(
					'post_title'   => (string) ( $rows['post_title']['translated_text'] ?? '' ),
					'post_excerpt' => (string) ( $rows['post_excerpt']['translated_text'] ?? '' ),
					'post_content' => (string) ( $rows['post_content']['translated_text'] ?? '' ),
					'slug'         => Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) ),
				),
				'is_manual'        => array(
					'post_title'   => 1 === (int) ( $rows['post_title']['is_manual'] ?? 0 ),
					'post_excerpt' => 1 === (int) ( $rows['post_excerpt']['is_manual'] ?? 0 ),
					'post_content' => 1 === (int) ( $rows['post_content']['is_manual'] ?? 0 ),
					'slug'         => 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ),
				),
				'statuses'         => $this->plugin->content()->get_post_status_map( $post_id ),
			)
		);
	}

	public function save_manual_post_translation( \WP_REST_Request $request ): \WP_REST_Response {
		$post_id          = absint( $request->get_param( 'id' ) );
		$body             = $request->get_json_params();
		$locale           = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$fields           = is_array( $body['translations'] ?? null ) ? $body['translations'] : array();
		$elementor_edits  = is_array( $body['elementor_fields'] ?? null ) ? $body['elementor_fields'] : array();
		$post             = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}

		$source_locale = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$map           = array(
			'post_title'   => array( 'src' => (string) $post->post_title, 'sanitize' => 'text' ),
			'post_excerpt' => array( 'src' => (string) $post->post_excerpt, 'sanitize' => 'kses' ),
			'post_content' => array( 'src' => (string) $post->post_content, 'sanitize' => 'kses' ),
			'slug'         => array( 'src' => (string) $post->post_name, 'sanitize' => 'slug' ),
		);

		foreach ( $map as $key => $meta ) {
			if ( ! array_key_exists( $key, $fields ) ) {
				continue;
			}
			$raw = (string) $fields[ $key ];
			$val = match ( $meta['sanitize'] ) {
				'slug'  => Settings::sanitize_unicode_slug( $raw ),
				'text'  => sanitize_text_field( $raw ),
				default => wp_kses_post( $raw ),
			};
			if ( '' === trim( $meta['src'] ) ) {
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

		if ( ! empty( $elementor_edits ) ) {
			$this->plugin->elementor()->save_manual_fields( $post_id, $locale, $elementor_edits );
		}

		return rest_ensure_response( array( 'ok' => true ) );
	}

	public function list_jobs(): \WP_REST_Response {
		return rest_ensure_response( array( 'jobs' => $this->plugin->jobs()->list_recent( 20 ) ) );
	}

	public function start_job( \WP_REST_Request $request ): \WP_REST_Response {
		$body             = $request->get_json_params();
		$job_type         = sanitize_key( (string) ( $body['job_type'] ?? 'posts' ) );
		$target_locale    = sanitize_text_field( (string) ( $body['target_locale'] ?? '' ) );
		$ids              = is_array( $body['ids'] ?? null ) ? array_map( 'absint', $body['ids'] ) : array();
		$ids              = array_values( array_filter( $ids ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );

		if ( '' === $target_locale || empty( $ids ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Pilih minimal 1 item dan bahasa target.' ), 400 );
		}

		$job_id = $this->plugin->queue()->enqueue(
			$job_type,
			$target_locale,
			$ids,
			array(
				'overwrite_manual' => $overwrite_manual,
				'batch_size'       => 3,
			)
		);

		return rest_ensure_response(
			array(
				'ok'     => $job_id > 0,
				'job_id' => $job_id,
				'job'    => $this->plugin->jobs()->find( $job_id ),
			)
		);
	}

	public function get_job( \WP_REST_Request $request ): \WP_REST_Response {
		$job = $this->plugin->jobs()->find( absint( $request->get_param( 'id' ) ) );
		if ( null === $job ) {
			return new \WP_REST_Response( array( 'message' => 'Job tidak ditemukan.' ), 404 );
		}
		return rest_ensure_response( array( 'job' => $job ) );
	}

	public function tick_job( \WP_REST_Request $request ): \WP_REST_Response {
		$res = $this->plugin->queue()->tick( absint( $request->get_param( 'id' ) ), 3 );
		return rest_ensure_response( $res );
	}

	public function control_job( \WP_REST_Request $request ): \WP_REST_Response {
		$body   = $request->get_json_params();
		$action = sanitize_key( (string) ( $body['action'] ?? '' ) );
		$id     = absint( $request->get_param( 'id' ) );
		$ok     = $this->plugin->queue()->control( $id, $action );

		return rest_ensure_response(
			array(
				'ok'  => $ok,
				'job' => $this->plugin->jobs()->find( $id ),
			)
		);
	}

	public function list_gettext_domains(): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'domains'                => $this->plugin->gettext()->scan_domains(),
				'installed_core_locales' => $this->plugin->gettext()->get_installed_core_locales(),
			)
		);
	}

	public function install_core_language_packs( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$locales = is_array( $body['locales'] ?? null ) ? array_map( 'strval', $body['locales'] ) : array();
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

		$results = $this->plugin->gettext()->install_core_language_packs( $locales );
		return rest_ensure_response(
			array(
				'ok'                     => true,
				'results'                => $results,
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
		$body    = $request->get_json_params();
		$domain  = sanitize_key( (string) ( $body['domain'] ?? '' ) );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? 'id_ID' ) );
		$entries = is_array( $body['entries'] ?? null ) ? $body['entries'] : array();
		$headers = is_array( $body['headers'] ?? null ) ? $body['headers'] : array();

		if ( '' === $domain ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Domain tidak valid.' ), 400 );
		}

		$res = $this->plugin->gettext()->save_and_compile( $domain, $locale, $entries, $headers );
		return rest_ensure_response( $res );
	}

	public function start_gettext_ai_batch( \WP_REST_Request $request ): \WP_REST_Response {
		$body   = $request->get_json_params();
		$domain = sanitize_key( (string) ( $body['domain'] ?? '' ) );
		$locale = sanitize_text_field( (string) ( $body['locale'] ?? 'id_ID' ) );
		$job_id = $this->plugin->gettext_ai()->enqueue_missing( $this->plugin->queue(), $domain, $locale, true );

		return rest_ensure_response(
			array(
				'ok'     => $job_id > 0,
				'job_id' => $job_id,
				'job'    => $job_id > 0 ? $this->plugin->jobs()->find( $job_id ) : null,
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
		$body  = $request->get_json_params();
		$csv   = (string) ( $body['csv'] ?? '' );
		$count = $this->plugin->glossary()->import_csv( $csv );
		return rest_ensure_response( array( 'ok' => true, 'imported' => $count ) );
	}

	public function get_license_state(): \WP_REST_Response {
		$client = \MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license();
		// Sync live with Laravel License Server when admin opens License tab (gracefully preserves state if offline).
		$state  = $client->validate( true );
		return rest_ensure_response(
			array(
				'state'            => $state,
				'is_active'        => $client->is_active(),
				'can_white_label'  => $client->is_active( 'white_label' ),
				'current_domain'   => $client->normalize_domain( home_url() ),
				'is_local_domain'  => $client->is_local_domain( $client->normalize_domain( home_url() ) ),
				'api_base_url'     => $client->get_api_base_url(),
			)
		);
	}

	public function activate_license( \WP_REST_Request $request ): \WP_REST_Response {
		$body   = $request->get_json_params();
		$client = \MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license();
		return rest_ensure_response( $client->activate( (string) ( $body['license_key'] ?? '' ) ) );
	}

	public function deactivate_license(): \WP_REST_Response {
		$client = \MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license();
		return rest_ensure_response( $client->deactivate() );
	}

	public function validate_license(): \WP_REST_Response {
		$client = \MultiBasa\Pro\Bootstrap::instance( $this->plugin )->license();
		$state  = $client->validate( true );
		return rest_ensure_response(
			array(
				'ok'        => $client->is_active(),
				'state'     => $state,
				'is_active' => $client->is_active(),
			)
		);
	}
}
