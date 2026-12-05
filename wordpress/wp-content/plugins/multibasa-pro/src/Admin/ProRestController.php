<?php
/**
 * Authenticated REST API endpoints exclusively provided by MultiBasa Pro companion add-on:
 * - Local & Realtime Analytics (`/analytics*`)
 * - Async Bulk Translation Queue (`/jobs*`, `/wizard/site-inventory`, `/live-editor/auto-translate-page`)
 * - Translated URL Slugs & SEO Meta (`/slugs*`, `/seo-meta*`)
 * - Gettext `.po`/`.mo`/`.json` Catalog Editor & AI Batch (`/gettext*`)
 * - License Management (`/license*`)
 *
 * All endpoints enforce strict object-level RBAC authorization.
 *
 * @package MultiBasa\Pro\Admin
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Admin;

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Integrations\ContentTranslator;
use MultiBasa\Pro\Bootstrap;
use MultiBasa\Providers\ProviderException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ProRestController {

	private Plugin $plugin;
	private Bootstrap $pro;

	public function __construct( Plugin $plugin, Bootstrap $pro ) {
		$this->plugin = $plugin;
		$this->pro    = $pro;
	}

	public function register_routes( string $namespace, callable $admin_perm, callable $translate_perm ): void {
		// License Management (always accessible to Administrators so they can activate/manage Pro).
		register_rest_route(
			$namespace,
			'/license',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this->pro, 'get_license_state' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/license/activate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this->pro, 'activate_license' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/license/deactivate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this->pro, 'deactivate_license' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/license/validate',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this->pro, 'validate_license' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Analytics (Administrator only).
		register_rest_route(
			$namespace,
			'/analytics',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_analytics' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/analytics/realtime',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_analytics_realtime' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/analytics/export-csv',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'export_analytics_csv' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/analytics/clear',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'clear_analytics' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Full-Site Inventory for 1-Click Auto Translate ALL (Administrator only).
		register_rest_route(
			$namespace,
			'/wizard/site-inventory',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_wizard_site_inventory' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Translated URL Slugs & SEO Meta (strict object-level post permissions).
		register_rest_route(
			$namespace,
			'/slugs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_slugs' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/slugs/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_slug' ),
				'permission_callback' => array( $this, 'can_edit_requested_post_body' ),
			)
		);
		register_rest_route(
			$namespace,
			'/seo-meta',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_seo_meta' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/seo-meta/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_or_translate_seo_meta' ),
				'permission_callback' => array( $this, 'can_edit_requested_post_body' ),
			)
		);

		// Async Bulk Queue (strict object-level validation on every queued item).
		register_rest_route(
			$namespace,
			'/jobs',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_jobs' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/jobs/start',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'start_job' ),
				'permission_callback' => array( $this, 'can_start_requested_job' ),
			)
		);
		register_rest_route(
			$namespace,
			'/jobs/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_job' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/jobs/(?P<id>\d+)/tick',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'tick_job' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/jobs/(?P<id>\d+)/control',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'control_job' ),
				'permission_callback' => $translate_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/jobs/(?P<id>\d+)/retry',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'retry_job' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/jobs/clear-history',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'clear_job_history' ),
				'permission_callback' => $admin_perm,
			)
		);

		// Live Editor Auto-Translate Page (Pro bulk helper).
		register_rest_route(
			$namespace,
			'/live-editor/auto-translate-page',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'auto_translate_live_page' ),
				'permission_callback' => array( $this, 'can_auto_translate_live_page' ),
			)
		);

		// Theme & Plugin .po / .mo / .json Gettext Translator (Administrator capability for catalog writes).
		register_rest_route(
			$namespace,
			'/gettext/domains',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_gettext_domains' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/gettext/strings',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_gettext_strings' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/gettext/save',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_gettext_strings' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/gettext/ai-batch',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'start_gettext_ai_batch' ),
				'permission_callback' => $admin_perm,
			)
		);
		register_rest_route(
			$namespace,
			'/gettext/install-core-packs',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'install_core_language_packs' ),
				'permission_callback' => $admin_perm,
			)
		);
	}

	public function can_edit_requested_post_body( \WP_REST_Request $request ): bool {
		if ( ! Roles::can_translate() ) {
			return false;
		}
		$body    = $request->get_json_params();
		$post_id = absint( is_array( $body ) ? ( $body['post_id'] ?? 0 ) : $request->get_param( 'post_id' ) );
		return $post_id > 0 && Roles::can_translate_post( $post_id );
	}

	public function can_start_requested_job( \WP_REST_Request $request ): bool {
		if ( ! Roles::can_translate() ) {
			return false;
		}
		if ( Roles::can_manage() ) {
			return true;
		}
		$body     = $request->get_json_params();
		$job_type = sanitize_key( (string) ( is_array( $body ) ? ( $body['job_type'] ?? 'posts' ) : 'posts' ) );
		$raw_ids  = is_array( $body ) && is_array( $body['ids'] ?? null ) ? $body['ids'] : array();
		if ( empty( $raw_ids ) ) {
			return false;
		}
		foreach ( $raw_ids as $raw_id ) {
			if ( in_array( $job_type, array( 'posts', 'woocommerce', 'seo', 'slugs', 'media', 'menus' ), true ) ) {
				if ( ! Roles::can_translate_post( absint( $raw_id ) ) ) {
					return false;
				}
			} elseif ( 'comments' === $job_type ) {
				if ( ! Roles::can_translate_comment( absint( $raw_id ) ) ) {
					return false;
				}
			} elseif ( 'terms' === $job_type ) {
				if ( ! Roles::can_translate_term( absint( $raw_id ) ) ) {
					return false;
				}
			} elseif ( 'users' === $job_type ) {
				if ( ! Roles::can_translate_user( absint( $raw_id ) ) ) {
					return false;
				}
			} elseif ( in_array( $job_type, array( 'site', 'gettext' ), true ) ) {
				return false;
			}
		}
		return true;
	}

	public function can_auto_translate_live_page( \WP_REST_Request $request ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$body    = $request->get_json_params();
		$post_id = absint( is_array( $body ) ? ( $body['post_id'] ?? 0 ) : 0 );
		$term_id = absint( is_array( $body ) ? ( $body['term_id'] ?? 0 ) : 0 );
		if ( Roles::can_manage() ) {
			return true;
		}
		if ( $post_id > 0 ) {
			return Roles::can_translate_post( $post_id );
		}
		if ( $term_id > 0 ) {
			return Roles::can_translate_term( $term_id );
		}
		return Roles::can_translate();
	}

	public function get_analytics( \WP_REST_Request $request ): \WP_REST_Response {
		$settings       = $this->plugin->settings()->all();
		$catalog        = Settings::locale_catalog();
		$default_locale = (string) ( $settings['source_locale'] ?? 'id_ID' );

		$filters = array(
			'days'       => absint( $request->get_param( 'days' ) ?: 30 ),
			'event_type' => sanitize_key( (string) ( $request->get_param( 'event_type' ) ?? 'all' ) ),
			'locale'     => sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?? '' ) ),
			'source'     => sanitize_key( (string) ( $request->get_param( 'source' ) ?? '' ) ),
			'visitor'    => sanitize_key( (string) ( $request->get_param( 'visitor' ) ?? '' ) ),
			'search'     => sanitize_text_field( (string) ( $request->get_param( 'search' ) ?? '' ) ),
			'page'       => absint( $request->get_param( 'page' ) ?: 1 ),
			'per_page'   => absint( $request->get_param( 'per_page' ) ?: 20 ),
		);

		$report    = $this->pro->analytics()->get_dashboard_report( $filters, $catalog, $default_locale );
		$languages = array();
		foreach ( $this->plugin->router()->get_active_language_map() as $code => $loc ) {
			$meta        = $catalog[ $loc ] ?? array();
			$languages[] = array(
				'locale'     => $loc,
				'code'       => (string) ( $meta['code'] ?? $code ),
				'native'     => (string) ( $meta['native'] ?? $loc ),
				'flag'       => (string) ( $meta['flag'] ?? 'un' ),
				'is_default' => ( $loc === $default_locale ),
			);
		}

		$report['realtime']         = $this->pro->analytics()->get_realtime_snapshot( $catalog, $default_locale );
		$report['languages']        = $languages;
		$report['default_locale']   = $default_locale;
		$report['enable_analytics'] = ! empty( $settings['enable_analytics'] );
		$report['exclude_admins']   = ! array_key_exists( 'analytics_exclude_admins', $settings ) || ! empty( $settings['analytics_exclude_admins'] );
		$report['home_url']         = esc_url_raw( home_url( '/' ) );

		return rest_ensure_response( $report );
	}

	public function get_analytics_realtime(): \WP_REST_Response {
		$settings       = $this->plugin->settings()->all();
		$catalog        = Settings::locale_catalog();
		$default_locale = (string) ( $settings['source_locale'] ?? 'id_ID' );
		$snapshot       = $this->pro->analytics()->get_realtime_snapshot( $catalog, $default_locale );

		$snapshot['enable_analytics'] = ! empty( $settings['enable_analytics'] );
		$snapshot['exclude_admins']   = ! array_key_exists( 'analytics_exclude_admins', $settings ) || ! empty( $settings['analytics_exclude_admins'] );

		return rest_ensure_response( $snapshot );
	}

	public function export_analytics_csv( \WP_REST_Request $request ): \WP_REST_Response {
		$catalog = Settings::locale_catalog();
		$filters = array(
			'days'       => absint( $request->get_param( 'days' ) ?: 30 ),
			'event_type' => sanitize_key( (string) ( $request->get_param( 'event_type' ) ?? 'all' ) ),
			'locale'     => sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?? '' ) ),
			'visitor'    => sanitize_key( (string) ( $request->get_param( 'visitor' ) ?? '' ) ),
		);

		return rest_ensure_response(
			array(
				'ok'  => true,
				'csv' => $this->pro->analytics()->export_csv( $filters, $catalog ),
			)
		);
	}

	public function clear_analytics(): \WP_REST_Response {
		$deleted = $this->pro->analytics()->clear_all();
		return rest_ensure_response(
			array(
				'ok'      => true,
				'deleted' => $deleted,
			)
		);
	}

	public function get_wizard_site_inventory(): \WP_REST_Response {
		$public_types = ContentTranslator::get_public_post_types();
		$post_ids     = get_posts(
			array(
				'post_type'      => $public_types,
				'post_status'    => 'publish',
				'posts_per_page' => 250,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$post_ids     = array_values( array_filter( array_map( 'intval', is_array( $post_ids ) ? $post_ids : array() ) ) );

		$el_ids = array();
		if ( post_type_exists( 'elementor_library' ) ) {
			$raw_el = get_posts(
				array(
					'post_type'      => 'elementor_library',
					'post_status'    => 'publish',
					'posts_per_page' => 80,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			);
			foreach ( ( is_array( $raw_el ) ? $raw_el : array() ) as $eid ) {
				$t_type = (string) get_post_meta( (int) $eid, '_elementor_template_type', true );
				if ( 'kit' !== $t_type ) {
					$el_ids[] = (int) $eid;
				}
			}
		}

		$post_ids = array_values( array_unique( array_merge( $post_ids, $el_ids ) ) );

		$term_ids = array();
		foreach ( ContentTranslator::get_public_taxonomies() as $tax_slug ) {
			$t_list = get_terms(
				array(
					'taxonomy'   => $tax_slug,
					'hide_empty' => false,
					'fields'     => 'ids',
					'number'     => 100,
				)
			);
			if ( is_array( $t_list ) ) {
				foreach ( $t_list as $tid ) {
					$term_ids[] = (int) $tid;
				}
			}
		}
		$term_ids = array_values( array_unique( array_filter( $term_ids ) ) );

		$menu_ids = array();
		if ( function_exists( 'wp_get_nav_menus' ) && function_exists( 'wp_get_nav_menu_items' ) ) {
			$menus = wp_get_nav_menus();
			if ( is_array( $menus ) ) {
				foreach ( $menus as $menu ) {
					$m_items = wp_get_nav_menu_items( $menu->term_id );
					if ( is_array( $m_items ) ) {
						foreach ( $m_items as $mi ) {
							if ( is_object( $mi ) && ! empty( $mi->ID ) ) {
								$menu_ids[] = (int) $mi->ID;
							}
						}
					}
				}
			}
		}

		$media_ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 150,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$media_ids = array_values( array_filter( array_map( 'intval', is_array( $media_ids ) ? $media_ids : array() ) ) );

		$comment_ids = get_comments(
			array(
				'status' => 'approve',
				'fields' => 'ids',
				'number' => 150,
			)
		);
		$comment_ids = array_values( array_filter( array_map( 'intval', is_array( $comment_ids ) ? $comment_ids : array() ) ) );

		$domains       = $this->pro->gettext()->scan_domains();
		$active_domains = array();
		foreach ( $domains as $d ) {
			if ( ! empty( $d['is_active'] ) ) {
				$active_domains[] = (string) ( $d['domain'] ?? '' );
			}
		}

		return rest_ensure_response(
			array(
				'post_ids'       => $post_ids,
				'term_ids'       => $term_ids,
				'menu_ids'       => array_values( array_unique( $menu_ids ) ),
				'media_ids'      => $media_ids,
				'comment_ids'    => $comment_ids,
				'gettext_domains'=> array_values( array_filter( array_unique( $active_domains ) ) ),
				'counts'         => array(
					'posts'           => count( $post_ids ),
					'terms'           => count( $term_ids ),
					'menus'           => count( array_unique( $menu_ids ) ),
					'media'           => count( $media_ids ),
					'comments'        => count( $comment_ids ),
					'gettext_domains' => count( array_filter( array_unique( $active_domains ) ) ),
				),
			)
		);
	}

	public function list_slugs( \WP_REST_Request $request ): \WP_REST_Response {
		$locale    = sanitize_text_field( (string) ( $request->get_param( 'locale' ) ?: '' ) );
		$post_type = sanitize_key( (string) ( $request->get_param( 'post_type' ) ?: 'all' ) );
		$search    = sanitize_text_field( (string) ( $request->get_param( 'search' ) ?: '' ) );

		$public_types = get_post_types( array( 'public' => true ), 'names' );
		unset( $public_types['attachment'], $public_types['elementor_library'], $public_types['e-floating-buttons'] );
		$allowed = array_values( $public_types );
		$types   = ( 'all' === $post_type || ! in_array( $post_type, $allowed, true ) ) ? $allowed : array( $post_type );

		$can_see_drafts = Roles::can_manage() || current_user_can( 'edit_others_posts' );
		$query          = new \WP_Query(
			array(
				'post_type'      => $types,
				'post_status'    => $can_see_drafts ? array( 'publish', 'draft' ) : 'publish',
				'has_password'   => $can_see_drafts ? null : false,
				'posts_per_page' => 60,
				's'              => $search,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);

		$catalog   = Settings::locale_catalog();
		$lang_code = (string) ( $catalog[ $locale ]['code'] ?? strtolower( explode( '_', str_replace( '-', '_', $locale ) )[0] ) );
		$items     = array();

		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) || ! Roles::can_translate_post( (int) $post->ID ) ) {
				continue;
			}
			$rows    = '' !== $locale ? $this->plugin->translations()->get_for_object( 'post', (int) $post->ID, $locale ) : array();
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

	public function save_or_translate_slug( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$post_id = absint( $body['post_id'] ?? 0 );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}
		if ( ! Roles::can_translate_post( $post_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah slug konten ini.' ), 403 );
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

		$can_see_drafts = Roles::can_manage() || current_user_can( 'edit_others_posts' );
		$query_args     = array(
			'post_type'      => $types,
			'post_status'    => $can_see_drafts ? array( 'publish', 'draft' ) : 'publish',
			'posts_per_page' => 50,
			's'              => $search,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		);
		if ( ! $can_see_drafts ) {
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

	public function save_or_translate_seo_meta( \WP_REST_Request $request ): \WP_REST_Response {
		$body    = $request->get_json_params();
		$post_id = absint( $body['post_id'] ?? 0 );
		$locale  = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$action  = sanitize_key( (string) ( $body['action'] ?? 'manual' ) );
		$post    = get_post( $post_id );

		if ( ! ( $post instanceof \WP_Post ) || '' === $locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Parameter tidak valid.' ), 400 );
		}
		if ( ! Roles::can_translate_post( $post_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin mengubah SEO metadata konten ini.' ), 403 );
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
				$res       = ! empty( $batch_in ) ? $this->plugin->translator()->translate_plain_batch( $batch_in, $locale ) : array( 'translations' => array(), 'provider' => 'ai' );
				$tr_map    = $res['translations'] ?? array();
				$provider  = (string) ( $res['provider'] ?? 'ai' );
				$seo_title = sanitize_text_field( (string) ( $tr_map['seo_title'] ?? '' ) );
				$meta_desc = sanitize_textarea_field( (string) ( $tr_map['meta_description'] ?? '' ) );
				$focus_kw  = sanitize_text_field( (string) ( $tr_map['focus_keyword'] ?? '' ) );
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

	public function list_jobs(): \WP_REST_Response {
		return rest_ensure_response( array( 'jobs' => $this->pro->jobs()->list_recent( 20 ) ) );
	}

	public function start_job( \WP_REST_Request $request ): \WP_REST_Response {
		$body             = $request->get_json_params();
		$job_type         = sanitize_key( (string) ( $body['job_type'] ?? 'posts' ) );
		$target_locale    = sanitize_text_field( (string) ( $body['target_locale'] ?? '' ) );
		$raw_ids          = is_array( $body['ids'] ?? null ) ? $body['ids'] : array();
		$ids              = 'archives' === $job_type
			? array_values( array_filter( array_map( static fn( mixed $v ): string => sanitize_key( (string) $v ), $raw_ids ) ) )
			: array_values( array_filter( array_map( 'absint', $raw_ids ) ) );
		$overwrite_manual = ! empty( $body['overwrite_manual'] );

		if ( '' === $target_locale || empty( $ids ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Pilih minimal 1 item dan bahasa target.' ), 400 );
		}

		$job_id = $this->pro->queue()->enqueue(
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
				'job'    => $this->pro->jobs()->find( $job_id ),
			)
		);
	}

	public function get_job( \WP_REST_Request $request ): \WP_REST_Response {
		$job = $this->pro->jobs()->find( absint( $request->get_param( 'id' ) ) );
		if ( null === $job ) {
			return new \WP_REST_Response( array( 'message' => 'Job tidak ditemukan.' ), 404 );
		}
		return rest_ensure_response( array( 'job' => $job ) );
	}

	public function tick_job( \WP_REST_Request $request ): \WP_REST_Response {
		$res = $this->pro->queue()->tick( absint( $request->get_param( 'id' ) ), 3 );
		return rest_ensure_response( $res );
	}

	public function control_job( \WP_REST_Request $request ): \WP_REST_Response {
		$body   = $request->get_json_params();
		$action = sanitize_key( (string) ( $body['action'] ?? '' ) );
		$id     = absint( $request->get_param( 'id' ) );
		$ok     = $this->pro->queue()->control( $id, $action );

		return rest_ensure_response(
			array(
				'ok'  => $ok,
				'job' => $this->pro->jobs()->find( $id ),
			)
		);
	}

	public function retry_job( \WP_REST_Request $request ): \WP_REST_Response {
		$job_id = absint( $request->get_param( 'id' ) );
		$orig   = $this->pro->jobs()->find( $job_id );
		if ( null === $orig ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Antrean tidak ditemukan.' ), 404 );
		}

		$items = is_array( $orig['payload']['items'] ?? null ) ? $orig['payload']['items'] : array();
		if ( empty( $items ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Daftar item pada antrean ini kosong.' ), 400 );
		}

		$options = is_array( $orig['payload']['options'] ?? null ) ? $orig['payload']['options'] : array();
		$new_id  = $this->pro->queue()->enqueue(
			(string) $orig['job_type'],
			(string) $orig['target_locale'],
			$items,
			$options
		);

		return rest_ensure_response(
			array(
				'ok'     => $new_id > 0,
				'job_id' => $new_id,
				'job'    => $new_id > 0 ? $this->pro->jobs()->find( $new_id ) : null,
			)
		);
	}

	public function clear_job_history(): \WP_REST_Response {
		$deleted = $this->pro->jobs()->clear_finished();
		return rest_ensure_response(
			array(
				'ok'      => true,
				'deleted' => $deleted,
			)
		);
	}

	public function list_gettext_domains(): \WP_REST_Response {
		return rest_ensure_response(
			array(
				'domains'                => $this->pro->gettext()->scan_domains(),
				'installed_core_locales' => $this->pro->gettext()->get_installed_core_locales(),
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

		$results = $this->pro->gettext()->install_core_language_packs( $locales );
		return rest_ensure_response(
			array(
				'ok'                     => true,
				'results'                => $results,
				'installed_core_locales' => $this->pro->gettext()->get_installed_core_locales(),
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
		return rest_ensure_response( $this->pro->gettext()->load_catalog( $domain, $locale, $rescan ) );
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

		$res = $this->pro->gettext()->save_and_compile( $domain, $locale, $entries, $headers );
		return rest_ensure_response( $res );
	}

	public function start_gettext_ai_batch( \WP_REST_Request $request ): \WP_REST_Response {
		$body   = $request->get_json_params();
		$domain = sanitize_key( (string) ( $body['domain'] ?? '' ) );
		$locale = sanitize_text_field( (string) ( $body['locale'] ?? 'id_ID' ) );
		$job_id = $this->pro->gettext_ai()->enqueue_missing( $this->pro->queue(), $domain, $locale, true );

		return rest_ensure_response(
			array(
				'ok'     => $job_id > 0,
				'job_id' => $job_id,
				'job'    => $job_id > 0 ? $this->pro->jobs()->find( $job_id ) : null,
			)
		);
	}

	public function auto_translate_live_page( \WP_REST_Request $request ): \WP_REST_Response {
		$body                  = $request->get_json_params();
		$post_id               = absint( $body['post_id'] ?? 0 );
		$term_id               = absint( $body['term_id'] ?? 0 );
		$page_key              = sanitize_key( (string) ( $body['page_key'] ?? '' ) );
		$target_locale         = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$include_content       = ! array_key_exists( 'include_content', is_array( $body ) ? $body : array() ) || ! empty( $body['include_content'] );
		$include_seo           = ! array_key_exists( 'include_seo', is_array( $body ) ? $body : array() ) || ! empty( $body['include_seo'] );
		$include_comments      = ! empty( $body['include_comments'] );
		$include_visual        = ! array_key_exists( 'include_visual', is_array( $body ) ? $body : array() ) || ! empty( $body['include_visual'] );
		$include_site          = ! empty( $body['include_site'] ) && Roles::can_manage();
		$overwrite_manual      = ! empty( $body['overwrite_manual'] );
		$global_shared_ui      = ! empty( $body['global_shared_ui'] ) && Roles::can_translate();
		$shared_visual_strings = is_array( $body['shared_visual_strings'] ?? null ) ? $body['shared_visual_strings'] : array();
		$shared_lookup         = array();
		foreach ( $shared_visual_strings as $svs ) {
			$c_svs = trim( wp_strip_all_tags( (string) $svs ) );
			if ( '' !== $c_svs ) {
				$shared_lookup[ $c_svs ] = true;
			}
		}
		$visual_strings = is_array( $body['visual_strings'] ?? null ) ? $body['visual_strings'] : array();
		$source_locale  = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		if ( '' === $target_locale ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Bahasa target wajib diisi.' ), 400 );
		}
		if ( $post_id > 0 && ! Roles::can_translate_post( $post_id ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin menerjemahkan konten ini.' ), 403 );
		}
		if ( '' === $page_key ) {
			$page_key = TranslationRepo::build_page_key( '/', $post_id, 0 );
		}

		$summary = array(
			'content_translated' => false,
			'seo_translated'     => false,
			'site_translated'    => false,
			'comments_count'     => 0,
			'visual_count'       => 0,
			'visual_map'         => array(),
		);

		try {
			if ( $include_site ) {
				$this->plugin->content()->translate_site_identity( $target_locale, $overwrite_manual );
				$summary['site_translated'] = true;
			}

			if ( $post_id > 0 ) {
				$post = get_post( $post_id );
				if ( $post instanceof \WP_Post ) {
					if ( $include_content ) {
						if ( 'product' === $post->post_type && class_exists( 'WooCommerce' ) ) {
							$this->pro->woocommerce()->translate_product( $post_id, $target_locale, $overwrite_manual );
						} else {
							$this->plugin->content()->translate_post( $post_id, $target_locale, $overwrite_manual );
						}
						$summary['content_translated'] = true;
					}

					if ( $include_seo ) {
						$this->pro->seo()->translate_post_slug( $post_id, $target_locale, $overwrite_manual );
						$this->pro->seo()->translate_post_seo_full( $post_id, $target_locale, $overwrite_manual );
						$summary['seo_translated'] = true;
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
									++$summary['comments_count'];
								}
							}
						}
					}
				}
			} elseif ( $term_id > 0 && $include_content && Roles::can_translate_term( $term_id ) ) {
				$this->plugin->content()->translate_term( $term_id, $target_locale, $overwrite_manual );
				$summary['content_translated'] = true;
			}

			if ( $include_visual && ! empty( $visual_strings ) ) {
				$existing     = $this->plugin->translations()->get_visual_strings( $target_locale, $page_key );
				$exist_map    = $existing['map'];
				$to_translate = array();
				$idx          = 0;

				foreach ( $visual_strings as $raw_str ) {
					$clean = trim( wp_strip_all_tags( (string) $raw_str ) );
					if ( '' === $clean || mb_strlen( $clean, 'UTF-8' ) > 4000 ) {
						continue;
					}
					if ( ! $overwrite_manual && isset( $exist_map[ $clean ] ) && '' !== trim( (string) $exist_map[ $clean ] ) ) {
						continue;
					}
					$k                  = 'v_' . $idx++;
					$to_translate[ $k ] = $clean;
					if ( count( $to_translate ) >= 400 ) {
						break;
					}
				}

				if ( ! empty( $to_translate ) ) {
					$chunks = array_chunk( $to_translate, 20, true );
					foreach ( $chunks as $chunk ) {
						$batch    = $this->plugin->translator()->translate_plain_batch( $chunk, $target_locale );
						$provider = (string) ( $batch['provider'] ?? 'ai' );
						foreach ( $chunk as $k => $src_text ) {
							$tr_text = trim( (string) ( $batch['translations'][ $k ] ?? '' ) );
							if ( '' === $tr_text ) {
								continue;
							}
							$is_shared_global = $global_shared_ui && isset( $shared_lookup[ $src_text ] );
							$this->plugin->translations()->upsert_visual_string(
								$src_text,
								$tr_text,
								$target_locale,
								$source_locale,
								$page_key,
								$is_shared_global,
								false,
								$provider,
								$overwrite_manual
							);
							++$summary['visual_count'];
						}
					}
				}

				$fresh                 = $this->plugin->translations()->get_visual_strings( $target_locale, $page_key );
				$summary['visual_map'] = $fresh['map'];
			}

			return rest_ensure_response(
				array(
					'ok'      => true,
					'locale'  => $target_locale,
					'summary' => $summary,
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
}
