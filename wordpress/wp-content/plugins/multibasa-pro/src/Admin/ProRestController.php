<?php
/**
 * Authenticated REST API endpoints exclusively provided by MultiBasa Pro companion add-on:
 * - Local & Realtime Analytics (`/analytics*`)
 * - Async Bulk Translation Queue (`/jobs*`, `/live-editor/auto-translate-page`)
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
				'permission_callback' => array( $this, 'can_access_job' ),
			)
		);
		register_rest_route(
			$namespace,
			'/jobs/(?P<id>\d+)/tick',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'tick_job' ),
				'permission_callback' => array( $this, 'can_access_job' ),
			)
		);
		register_rest_route(
			$namespace,
			'/jobs/(?P<id>\d+)/control',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'control_job' ),
				'permission_callback' => array( $this, 'can_access_job' ),
			)
		);
		register_rest_route(
			$namespace,
			'/jobs/(?P<id>\d+)/retry',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'retry_job' ),
				'permission_callback' => array( $this, 'can_retry_job' ),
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
	}

	public function can_start_requested_job( \WP_REST_Request $request ): bool {
		if ( ! Roles::can_translate() ) {
			return false;
		}
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$job_type = sanitize_key( (string) ( $body['job_type'] ?? 'posts' ) );
		$raw_ids  = is_array( $body['ids'] ?? null ) ? $body['ids'] : array();
		if ( empty( $raw_ids ) ) {
			return false;
		}
		return $this->are_job_items_authorized( $job_type, $raw_ids );
	}

	/**
	 * Enforce owner-level job isolation (`created_by === get_current_user_id()`, with admin override).
	 */
	public function can_access_job( \WP_REST_Request $request ): bool {
		if ( ! Roles::can_translate() ) {
			return false;
		}
		if ( Roles::can_manage() ) {
			return true;
		}
		$job_id = absint( $request->get_param( 'id' ) );
		if ( $job_id <= 0 ) {
			return false;
		}
		$job = $this->pro->jobs()->find( $job_id );
		if ( null === $job ) {
			return false;
		}
		$uid = get_current_user_id();
		return $uid > 0 && (int) ( $job['created_by'] ?? 0 ) === $uid;
	}

	/**
	 * Enforce job ownership plus re-validation of queued items when retrying a finished/failed job.
	 */
	public function can_retry_job( \WP_REST_Request $request ): bool {
		if ( ! $this->can_access_job( $request ) ) {
			return false;
		}
		$job_id = absint( $request->get_param( 'id' ) );
		$job    = $this->pro->jobs()->find( $job_id );
		if ( null === $job ) {
			return Roles::can_manage();
		}
		$items = is_array( $job['payload']['items'] ?? null ) ? $job['payload']['items'] : array();
		return ! empty( $items ) && $this->are_job_items_authorized( (string) ( $job['job_type'] ?? '' ), $items );
	}

	/**
	 * Validate every queued item identifier against its object-level permission rules (fail-closed).
	 *
	 * @param string            $job_type Sanitized job type.
	 * @param array<int, mixed> $raw_ids  Candidate item IDs or slugs.
	 */
	private function are_job_items_authorized( string $job_type, array $raw_ids ): bool {
		$known_types = array( 'posts', 'woocommerce', 'seo', 'slugs', 'media', 'menus', 'comments', 'terms', 'users', 'archives', 'site', 'gettext', 'admin_texts' );
		if ( ! in_array( $job_type, $known_types, true ) || empty( $raw_ids ) ) {
			return false;
		}
		if ( Roles::can_manage() ) {
			if ( 'archives' === $job_type ) {
				foreach ( $raw_ids as $raw_slug ) {
					$slug = sanitize_key( (string) $raw_slug );
					$pto  = '' !== $slug && function_exists( 'get_post_type_object' ) ? get_post_type_object( $slug ) : null;
					if ( ! is_object( $pto ) || ! is_post_type_viewable( $pto ) ) {
						return false;
					}
				}
			} elseif ( 'admin_texts' === $job_type ) {
				$all_entries = $this->plugin->admin_texts()->collect_configured_entries();
				foreach ( $raw_ids as $raw_key ) {
					$k = trim( (string) $raw_key );
					if ( '' === $k || ! isset( $all_entries[ $k ] ) ) {
						return false;
					}
				}
			}
			return true;
		}
		foreach ( $raw_ids as $raw_id ) {
			if ( in_array( $job_type, array( 'posts', 'woocommerce', 'seo', 'slugs', 'media' ), true ) ) {
				if ( ! Roles::can_translate_post( absint( $raw_id ) ) ) {
					return false;
				}
			} elseif ( 'menus' === $job_type ) {
				$mid   = absint( $raw_id );
				$mpost = $mid > 0 ? get_post( $mid ) : null;
				if ( ! ( $mpost instanceof \WP_Post ) || 'nav_menu_item' !== $mpost->post_type || ! Roles::can_translate() ) {
					return false;
				}
				$mtype = (string) get_post_meta( $mid, '_menu_item_type', true );
				$mobj  = absint( get_post_meta( $mid, '_menu_item_object_id', true ) );
				if ( 'post_type' === $mtype && $mobj > 0 && ! Roles::can_translate_post( $mobj ) ) {
					return false;
				}
				if ( 'taxonomy' === $mtype && $mobj > 0 && ! Roles::can_translate_term( $mobj ) ) {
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
			} elseif ( 'archives' === $job_type ) {
				$slug = sanitize_key( (string) $raw_id );
				$pto  = '' !== $slug && function_exists( 'get_post_type_object' ) ? get_post_type_object( $slug ) : null;
				if ( ! is_object( $pto ) || ! is_post_type_viewable( $pto ) ) {
					return false;
				}
			} else {
				return false;
			}
		}
		return true;
	}

	public function can_auto_translate_live_page( \WP_REST_Request $request ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		if ( Roles::can_manage() ) {
			return true;
		}
		if ( ! Roles::can_translate() ) {
			return false;
		}
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$post_id  = absint( $body['post_id'] ?? 0 );
		$term_id  = absint( $body['term_id'] ?? 0 );
		$page_key = sanitize_key( (string) ( $body['page_key'] ?? '' ) );
		if ( $post_id > 0 ) {
			return Roles::can_translate_post( $post_id );
		}
		if ( $term_id > 0 ) {
			return Roles::can_translate_term( $term_id );
		}
		if ( '' === $page_key ) {
			return false;
		}
		return Roles::can_manage_visual_scope( $page_key, false );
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

	public function list_jobs(): \WP_REST_Response {
		$owner_filter = Roles::can_manage() ? null : get_current_user_id();
		return rest_ensure_response( array( 'jobs' => $this->pro->jobs()->list_recent( 20, $owner_filter ) ) );
	}

	public function start_job( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body         = $request->get_json_params();
		$body             = is_array( $raw_body ) ? $raw_body : array();
		$job_type         = sanitize_key( (string) ( $body['job_type'] ?? 'posts' ) );
		$target_locale    = sanitize_text_field( (string) ( $body['target_locale'] ?? '' ) );
		$raw_ids          = is_array( $body['ids'] ?? null ) ? $body['ids'] : array();
		if ( 'archives' === $job_type ) {
			$ids = array_values( array_filter( array_map( static fn( mixed $v ): string => sanitize_key( (string) $v ), $raw_ids ) ) );
		} elseif ( 'admin_texts' === $job_type ) {
			$all_entries = $this->plugin->admin_texts()->collect_configured_entries();
			$ids         = array();
			foreach ( $raw_ids as $raw_key ) {
				$k = trim( (string) $raw_key );
				if ( '' !== $k && isset( $all_entries[ $k ] ) ) {
					$ids[] = $k;
				}
			}
			$ids = array_values( array_unique( $ids ) );
		} else {
			$ids = array_values( array_filter( array_map( 'absint', $raw_ids ) ) );
		}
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
		$raw_body = $request->get_json_params();
		$body     = is_array( $raw_body ) ? $raw_body : array();
		$action   = sanitize_key( (string) ( $body['action'] ?? '' ) );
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

	public function auto_translate_live_page( \WP_REST_Request $request ): \WP_REST_Response {
		$raw_body              = $request->get_json_params();
		$body                  = is_array( $raw_body ) ? $raw_body : array();
		$post_id               = absint( $body['post_id'] ?? 0 );
		$term_id               = absint( $body['term_id'] ?? 0 );
		$page_key              = sanitize_key( (string) ( $body['page_key'] ?? '' ) );
		$target_locale         = sanitize_text_field( (string) ( $body['locale'] ?? '' ) );
		$include_content       = ! array_key_exists( 'include_content', $body ) || ! empty( $body['include_content'] );
		$include_seo           = ! array_key_exists( 'include_seo', $body ) || ! empty( $body['include_seo'] );
		$include_comments      = ! empty( $body['include_comments'] );
		$include_visual        = ! array_key_exists( 'include_visual', $body ) || ! empty( $body['include_visual'] );
		$include_site          = ! empty( $body['include_site'] ) && Roles::can_manage();
		$overwrite_manual      = ! empty( $body['overwrite_manual'] );
		$global_shared_ui      = ! empty( $body['global_shared_ui'] ) && Roles::can_translate();
		$shared_visual_strings = is_array( $body['shared_visual_strings'] ?? null ) ? $body['shared_visual_strings'] : array();
		$trim_unicode          = static function ( string $val ): string {
			$cleaned = preg_replace( '/^[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+|[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+$/u', '', $val );
			return is_string( $cleaned ) ? $cleaned : trim( $val );
		};
		$shared_lookup         = array();
		foreach ( $shared_visual_strings as $svs ) {
			$c_svs = $trim_unicode( wp_strip_all_tags( (string) $svs ) );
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
		if ( $post_id > 0 ) {
			$term_id   = 0;
			$post_link = get_permalink( $post_id );
			$rel       = is_string( $post_link ) && '' !== $post_link ? $this->plugin->router()->get_canonical_relative_path( $post_link ) : '/';
			$page_key  = TranslationRepo::build_page_key( $rel, $post_id, 0 );
		} elseif ( $term_id > 0 ) {
			if ( ! Roles::can_translate_term( $term_id ) ) {
				return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Anda tidak memiliki izin menerjemahkan arsip istilah ini.' ), 403 );
			}
			$term_link = get_term_link( $term_id );
			$rel       = is_string( $term_link ) && '' !== $term_link ? $this->plugin->router()->get_canonical_relative_path( $term_link ) : '/';
			$page_key  = TranslationRepo::build_page_key( $rel, 0, $term_id );
		} elseif ( '' === $page_key ) {
			return new \WP_REST_Response( array( 'ok' => false, 'message' => 'Target halaman (post_id, term_id, atau page_key) wajib diisi.' ), 400 );
		}

		$summary = array(
			'content_translated' => false,
			'seo_translated'     => false,
			'site_translated'    => false,
			'comments_count'     => 0,
			'visual_count'       => 0,
			'visual_map'         => (object) array(),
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
						$this->plugin->seo()->set_post_hook_suppression( true, true );
						try {
							if ( 'product' === $post->post_type && class_exists( 'WooCommerce' ) ) {
								$this->plugin->woocommerce()->translate_product( $post_id, $target_locale, $overwrite_manual );
							} else {
								$this->plugin->content()->translate_post( $post_id, $target_locale, $overwrite_manual );
							}
						} finally {
							$this->plugin->seo()->set_post_hook_suppression( false, false );
						}
						$summary['content_translated'] = true;
					}

					if ( $include_seo ) {
						$this->plugin->seo()->translate_post_slug( $post_id, $target_locale, $overwrite_manual );
						$this->plugin->seo()->translate_post_seo_full( $post_id, $target_locale, $overwrite_manual );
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
					$clean = $trim_unicode( wp_strip_all_tags( (string) $raw_str ) );
					if ( '' === $clean || mb_strlen( $clean, 'UTF-8' ) > 4000 ) {
						continue;
					}
					if ( ! $overwrite_manual && isset( $exist_map[ $clean ] ) && '' !== trim( (string) $exist_map[ $clean ] ) ) {
						continue;
					}
					$k                  = 'v_' . ( $idx++ );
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
							if ( $is_shared_global && $overwrite_manual && '' !== $page_key && method_exists( $this->plugin->translations(), 'delete_visual_string_by_source' ) ) {
								$this->plugin->translations()->delete_visual_string_by_source( $src_text, $target_locale, $page_key, false );
							}
							$saved = $this->plugin->translations()->upsert_visual_string(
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
							if ( $saved ) {
								++$summary['visual_count'];
							}
						}
					}
				}

				$fresh                 = $this->plugin->translations()->get_visual_strings( $target_locale, $page_key );
				$summary['visual_map'] = (object) $fresh['map'];
			}

			return rest_ensure_response(
				array(
					'ok'      => true,
					'locale'  => $target_locale,
					'summary' => $summary,
				)
			);
		} catch ( ProviderException $e ) {
			$prov_msg = trim( wp_strip_all_tags( $e->getMessage() ) );
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => '' !== $prov_msg ? $prov_msg : 'Gagal menghubungi penyedia AI terjemahan.',
				),
				$e->get_http_status() >= 400 ? $e->get_http_status() : 502
			);
		} catch ( \Throwable $e ) {
			$clean_msg = trim( wp_strip_all_tags( $e->getMessage() ) );
			return new \WP_REST_Response(
				array(
					'ok'      => false,
					'message' => '' !== $clean_msg ? $clean_msg : 'Terjadi kesalahan internal saat menerjemahkan halaman.',
				),
				500
			);
		}
	}
}
