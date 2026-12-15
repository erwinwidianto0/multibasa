<?php
/**
 * Privacy-first local visitor & language-switch analytics repository ({prefix}mlbs_analytics).
 *
 * - Never stores raw IP addresses (uses daily rotating HMAC-SHA256 truncated hash).
 * - Never triggers outbound network requests.
 * - Uses 100% $wpdb->prepare() queries and CSV formula-injection guards.
 *
 * @package MultiBasa\Database
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Database;

use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AnalyticsRepo {

	/**
	 * Lightweight non-autoloaded transient key for 5-minute active visitor presence.
	 */
	public const PRESENCE_TRANSIENT = 'mlbs_rt_presence';

	/**
	 * Valid visitor roles stored cleanly in DB.
	 *
	 * @var array<int, string>
	 */
	private const ALLOWED_ROLES = array( 'guest', 'customer', 'member', 'editor', 'admin' );

	/**
	 * Valid analytics event types.
	 *
	 * @var array<int, string>
	 */
	private const ALLOWED_EVENTS = array( 'view', 'switch' );

	/**
	 * Valid switcher / entry sources.
	 *
	 * @var array<int, string>
	 */
	private const ALLOWED_SOURCES = array(
		'page_load',
		'switcher',
		'floating',
		'nav_menu',
		'detect_banner',
		'elementor',
		'block',
		'url_direct',
	);

	/**
	 * Valid device buckets.
	 *
	 * @var array<int, string>
	 */
	private const ALLOWED_DEVICES = array( 'desktop', 'mobile', 'tablet' );

	/**
	 * Compute non-reversible daily rotating anonymous visitor hash (16 hex chars).
	 * Rotates every UTC day so cross-day profiling is impossible without raw IP storage.
	 */
	public static function build_daily_visitor_hash( string $ip, string $user_agent, string $salt, ?string $utc_ymd = null ): string {
		$day = $utc_ymd ?? gmdate( 'Y-m-d' );
		$key = ( '' !== trim( $salt ) ? $salt : 'mlbs-local-analytics-salt' ) . '|mlbs_analytics_day';
		return substr( hash_hmac( 'sha256', $day . '|' . trim( $ip ) . '|' . trim( $user_agent ), $key ), 0, 16 );
	}

	/**
	 * Parse compact device category and browser name from HTTP User-Agent string (zero raw UA storage).
	 *
	 * @return array{device_type: string, browser_name: string}
	 */
	public static function parse_user_agent( string $user_agent ): array {
		$ua = trim( $user_agent );
		if ( '' === $ua ) {
			return array(
				'device_type'  => 'desktop',
				'browser_name' => 'Other',
			);
		}

		$device = 'desktop';
		if ( 1 === preg_match( '/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $ua ) ) {
			$device = 'tablet';
		} elseif ( 1 === preg_match( '/mobile|iphone|ipod|blackberry|iemobile|opera mini|android.*mobile/i', $ua ) ) {
			$device = 'mobile';
		}

		$browser = 'Other';
		if ( 1 === preg_match( '/edg(?:e|a|ios)?\//i', $ua ) ) {
			$browser = 'Edge';
		} elseif ( 1 === preg_match( '/opr\/|opera/i', $ua ) ) {
			$browser = 'Opera';
		} elseif ( 1 === preg_match( '/samsungbrowser\//i', $ua ) ) {
			$browser = 'Samsung';
		} elseif ( 1 === preg_match( '/firefox\/|fxios\//i', $ua ) ) {
			$browser = 'Firefox';
		} elseif ( 1 === preg_match( '/chrome\/|crios\//i', $ua ) && false === stripos( $ua, 'edg' ) ) {
			$browser = 'Chrome';
		} elseif ( 1 === preg_match( '/safari\//i', $ua ) && false === stripos( $ua, 'chrome' ) && false === stripos( $ua, 'crios' ) ) {
			$browser = 'Safari';
		}

		return array(
			'device_type'  => $device,
			'browser_name' => $browser,
		);
	}

	/**
	 * Normalize HTTP Referer URL into concise host string (empty = direct, 'internal' = same host, or external domain).
	 */
	public static function normalize_referrer_host( string $referrer_url, string $site_host = '' ): string {
		$raw = trim( $referrer_url );
		if ( '' === $raw ) {
			return '';
		}

		$host = function_exists( 'wp_parse_url' )
			? (string) ( wp_parse_url( $raw, PHP_URL_HOST ) ?? '' )
			: (string) ( parse_url( $raw, PHP_URL_HOST ) ?? '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url

		$host      = strtolower( trim( $host ) );
		$site_norm = strtolower( trim( $site_host ) );
		if ( '' === $host ) {
			return '';
		}

		$host_bare = str_starts_with( $host, 'www.' ) ? substr( $host, 4 ) : $host;
		$site_bare = str_starts_with( $site_norm, 'www.' ) ? substr( $site_norm, 4 ) : $site_norm;
		if ( '' !== $site_bare && $host_bare === $site_bare ) {
			return 'internal';
		}

		$clean = preg_replace( '/[^a-z0-9.\-:]/', '', $host_bare ) ?? '';
		return substr( $clean, 0, 120 );
	}

	/**
	 * Normalize page path for safe analytics storage (UTF-8 friendly, strips subdirectory install base & query PII).
	 *
	 * @param string $raw_path  Raw URL or request path.
	 * @param string $home_path Optional WordPress install base path (e.g., '/ide/wordpress/').
	 */
	public static function sanitize_page_path( string $raw_path, string $home_path = '' ): string {
		$path = rawurldecode( trim( $raw_path ) );
		if ( '' === $path ) {
			return '/';
		}
		if ( str_starts_with( $path, 'http://' ) || str_starts_with( $path, 'https://' ) ) {
			$parsed = function_exists( 'wp_parse_url' )
				? (string) ( wp_parse_url( $path, PHP_URL_PATH ) ?? '/' )
				: (string) ( parse_url( $path, PHP_URL_PATH ) ?? '/' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
			$path   = $parsed;
		}
		// Strip query & fragment so tokens/emails in query params are never saved.
		$q_pos = strpos( $path, '?' );
		if ( false !== $q_pos ) {
			$path = substr( $path, 0, $q_pos );
		}
		$h_pos = strpos( $path, '#' );
		if ( false !== $h_pos ) {
			$path = substr( $path, 0, $h_pos );
		}

		$clean = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $path ) : trim( strip_tags( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
		$clean = '/' . ltrim( trim( $clean ), '/' );

		// Strip subdirectory WordPress install prefix (e.g., '/ide/wordpress/ko/' -> '/ko/').
		$base = '/' . trim( $home_path, '/' );
		if ( '/' !== $base ) {
			if ( $clean === $base || $clean === $base . '/' ) {
				$clean = '/';
			} elseif ( str_starts_with( $clean, $base . '/' ) ) {
				$clean = '/' . ltrim( substr( $clean, strlen( $base ) ), '/' );
			}
		}

		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $clean, 0, 255, 'UTF-8' );
		}
		return substr( $clean, 0, 255 );
	}

	/**
	 * Protect exported CSV cells from Excel / Google Sheets formula injection (`=`, `+`, `-`, `@`, tab, CR).
	 */
	public static function sanitize_csv_cell( string $value ): string {
		$clean = str_replace( array( "\r\n", "\r", "\n" ), ' ', trim( $value ) );
		if ( '' !== $clean && 1 === preg_match( '/^[=+\-@\t]/', $clean ) ) {
			$clean = "'" . $clean;
		}
		return $clean;
	}

	private static function clean_key( string $val ): string {
		if ( function_exists( 'sanitize_key' ) ) {
			return sanitize_key( $val );
		}
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $val ) ) ?? '';
	}

	/**
	 * Strictly sanitize normalized event row before DB insertion.
	 *
	 * @param array<string, mixed> $raw Raw event data.
	 * @return array<string, mixed>
	 */
	public static function sanitize_event_payload( array $raw ): array {
		$hash = strtolower( preg_replace( '/[^a-f0-9]/i', '', (string) ( $raw['visitor_hash'] ?? '' ) ) ?? '' );
		$hash = substr( $hash, 0, 16 );

		$role = self::clean_key( (string) ( $raw['visitor_role'] ?? 'guest' ) );
		if ( ! in_array( $role, self::ALLOWED_ROLES, true ) ) {
			$role = 'guest';
		}

		$event = self::clean_key( (string) ( $raw['event_type'] ?? 'view' ) );
		if ( ! in_array( $event, self::ALLOWED_EVENTS, true ) ) {
			$event = 'view';
		}

		$source = self::clean_key( (string) ( $raw['switch_source'] ?? 'page_load' ) );
		if ( ! in_array( $source, self::ALLOWED_SOURCES, true ) ) {
			$source = 'view' === $event ? 'page_load' : 'switcher';
		}

		$device = self::clean_key( (string) ( $raw['device_type'] ?? 'desktop' ) );
		if ( ! in_array( $device, self::ALLOWED_DEVICES, true ) ) {
			$device = 'desktop';
		}

		$clean_locale = static function ( string $val ): string {
			$c = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( $val ) ) ?? '';
			return substr( $c, 0, 16 );
		};

		$title_raw = function_exists( 'sanitize_text_field' )
			? sanitize_text_field( (string) ( $raw['page_title'] ?? '' ) )
			: trim( wp_strip_all_tags( (string) ( $raw['page_title'] ?? '' ) ) );
		$title     = function_exists( 'mb_substr' ) ? mb_substr( $title_raw, 0, 160, 'UTF-8' ) : substr( $title_raw, 0, 160 );

		$country = strtoupper( preg_replace( '/[^a-zA-Z]/', '', (string) ( $raw['country_code'] ?? '' ) ) ?? '' );
		if ( 2 !== strlen( $country ) || 'XX' === $country || 'T1' === $country ) {
			$country = '';
		}

		$browser_lang = substr( preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $raw['browser_lang'] ?? '' ) ) ?? '', 0, 16 );
		$browser_name = substr( preg_replace( '/[^a-zA-Z0-9 ._-]/', '', (string) ( $raw['browser_name'] ?? 'Other' ) ) ?? 'Other', 0, 24 );
		$ref_host     = substr( preg_replace( '/[^a-z0-9.\-:]/', '', strtolower( (string) ( $raw['referrer_host'] ?? '' ) ) ) ?? '', 0, 120 );

		return array(
			'visitor_hash'  => $hash,
			'user_id'       => max( 0, (int) ( $raw['user_id'] ?? 0 ) ),
			'visitor_role'  => $role,
			'event_type'    => $event,
			'locale'        => $clean_locale( (string) ( $raw['locale'] ?? '' ) ),
			'from_locale'   => $clean_locale( (string) ( $raw['from_locale'] ?? '' ) ),
			'page_path'     => self::sanitize_page_path( (string) ( $raw['page_path'] ?? '/' ) ),
			'page_title'    => $title,
			'object_id'     => max( 0, (int) ( $raw['object_id'] ?? 0 ) ),
			'switch_source' => $source,
			'browser_lang'  => $browser_lang,
			'country_code'  => $country,
			'device_type'   => $device,
			'browser_name'  => '' !== $browser_name ? $browser_name : 'Other',
			'referrer_host' => $ref_host,
		);
	}

	/**
	 * Record a visitor page-view or language-switch event into {prefix}mlbs_analytics.
	 *
	 * @param array<string, mixed> $data Event fields.
	 */
	public function record_event( array $data ): bool {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return false;
		}

		$clean               = self::sanitize_event_payload( $data );
		$clean['created_at'] = function_exists( 'current_time' ) ? (string) current_time( 'mysql', true ) : gmdate( 'Y-m-d H:i:s' );

		if ( '' === $clean['visitor_hash'] || '' === $clean['locale'] ) {
			return false;
		}

		$table = ProSchema::analytics_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$ok = $wpdb->insert(
			$table,
			$clean,
			array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return false !== $ok;
	}

	/**
	 * Refresh lightweight 5-minute active visitor presence in a non-autoloaded transient (zero DB bloat, zero cookies).
	 *
	 * @param array<string, mixed> $entry          Sanitized visitor presence data.
	 * @param int                  $window_seconds Active window in seconds (default 300s = 5 min).
	 */
	public function touch_realtime_presence( array $entry, int $window_seconds = 300 ): void {
		if ( ! function_exists( 'get_transient' ) || ! function_exists( 'set_transient' ) ) {
			return;
		}

		$hash = strtolower( substr( preg_replace( '/[^a-f0-9]/i', '', (string) ( $entry['visitor_hash'] ?? '' ) ) ?? '', 0, 16 ) );
		$loc  = substr( preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) ( $entry['locale'] ?? '' ) ) ) ?? '', 0, 16 );
		if ( '' === $hash || '' === $loc ) {
			return;
		}

		$now    = time();
		$cutoff = $now - max( 60, min( 1800, $window_seconds ) );
		$raw    = get_transient( self::PRESENCE_TRANSIENT );
		$map    = is_array( $raw ) ? $raw : array();

		// Prune stale visitors outside the active window.
		foreach ( $map as $v_key => $item ) {
			if ( ! is_array( $item ) || (int) ( $item['last_seen'] ?? 0 ) < $cutoff ) {
				unset( $map[ $v_key ] );
			}
		}

		$role = self::clean_key( (string) ( $entry['visitor_role'] ?? 'guest' ) );
		if ( ! in_array( $role, self::ALLOWED_ROLES, true ) ) {
			$role = 'guest';
		}
		$device = self::clean_key( (string) ( $entry['device_type'] ?? 'desktop' ) );
		if ( ! in_array( $device, self::ALLOWED_DEVICES, true ) ) {
			$device = 'desktop';
		}

		$title_raw = function_exists( 'sanitize_text_field' )
			? sanitize_text_field( (string) ( $entry['page_title'] ?? '' ) )
			: trim( wp_strip_all_tags( (string) ( $entry['page_title'] ?? '' ) ) );
		$title     = function_exists( 'mb_substr' ) ? mb_substr( $title_raw, 0, 140, 'UTF-8' ) : substr( $title_raw, 0, 140 );

		$map[ $hash ] = array(
			'visitor_hash' => $hash,
			'user_id'      => max( 0, (int) ( $entry['user_id'] ?? 0 ) ),
			'visitor_role' => $role,
			'locale'       => $loc,
			'page_path'    => self::sanitize_page_path( (string) ( $entry['page_path'] ?? '/' ) ),
			'page_title'   => $title,
			'device_type'  => $device,
			'browser_name' => substr( preg_replace( '/[^a-zA-Z0-9 ._-]/', '', (string) ( $entry['browser_name'] ?? 'Other' ) ) ?? 'Other', 0, 24 ),
			'last_seen'    => $now,
		);

		// Hard cap at 500 newest active visitors to keep transient tiny on high-traffic sites.
		if ( count( $map ) > 500 ) {
			uasort(
				$map,
				static fn( array $a, array $b ): int => ( (int) ( $b['last_seen'] ?? 0 ) ) <=> ( (int) ( $a['last_seen'] ?? 0 ) )
			);
			$map = array_slice( $map, 0, 500, true );
		}

		set_transient( self::PRESENCE_TRANSIENT, $map, 600 );
	}

	/**
	 * Build live realtime analytics snapshot (active visitors in last 5 min, 15-min sparkline, active languages/pages, live feed).
	 *
	 * @param array<string, array<string, mixed>> $catalog        Supported locale catalog.
	 * @param string                              $default_locale Site default locale.
	 * @param int                                 $window_seconds Active visitor window in seconds (default 300 = 5 min).
	 * @return array<string, mixed>
	 */
	public function get_realtime_snapshot( array $catalog, string $default_locale, int $window_seconds = 300 ): array {
		global $wpdb;

		$window_sec  = max( 60, min( 1800, $window_seconds ) );
		$now         = time();
		$active_cut  = $now - $window_sec;
		$cutoff_30m  = gmdate( 'Y-m-d H:i:s', $now - 1800 );
		$tz          = self::resolve_site_timezone();
		$now_dt      = ( new \DateTimeImmutable( '@' . $now ) )->setTimezone( $tz );
		$cur_min_dt  = $now_dt->setTime( (int) $now_dt->format( 'H' ), (int) $now_dt->format( 'i' ), 0 );
		$start_15m   = $cur_min_dt->modify( '-14 minutes' );

		$rows = array();
		if ( $wpdb instanceof \wpdb ) {
			$table = ProSchema::analytics_table();
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$db_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, visitor_hash, user_id, visitor_role, event_type, locale, from_locale, page_path, page_title, object_id, switch_source, browser_lang, country_code, device_type, browser_name, referrer_host, created_at
					FROM %i
					WHERE created_at >= %s
					ORDER BY id DESC
					LIMIT 400',
					$table,
					$cutoff_30m
				),
				ARRAY_A
			);
			$rows    = is_array( $db_rows ) ? $db_rows : array();
		}

		$latest_event_id = ! empty( $rows ) ? (int) ( $rows[0]['id'] ?? 0 ) : 0;
		$views_5m        = 0;
		$switches_5m     = 0;
		$views_30m       = 0;
		$switches_30m    = 0;
		$minute_counts   = array();
		$active_map      = array();

		foreach ( $rows as $r ) {
			$ts = strtotime( (string) ( $r['created_at'] ?? '' ) . ' UTC' );
			if ( false === $ts ) {
				continue;
			}
			$evt = (string) ( $r['event_type'] ?? 'view' );
			if ( 'switch' === $evt ) {
				++$switches_30m;
				if ( $ts >= $active_cut ) {
					++$switches_5m;
				}
			} else {
				++$views_30m;
				if ( $ts >= $active_cut ) {
					++$views_5m;
				}
			}

			$min_key = ( new \DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz )->format( 'Y-m-d H:i' );
			if ( ! isset( $minute_counts[ $min_key ] ) ) {
				$minute_counts[ $min_key ] = array(
					'views'    => 0,
					'switches' => 0,
				);
			}
			if ( 'switch' === $evt ) {
				++$minute_counts[ $min_key ]['switches'];
			} else {
				++$minute_counts[ $min_key ]['views'];
			}

			// Rows are ordered DESC, so first appearance per visitor_hash is their latest state.
			if ( $ts >= $active_cut ) {
				$vh = (string) ( $r['visitor_hash'] ?? '' );
				if ( '' !== $vh && ! isset( $active_map[ $vh ] ) ) {
					$active_map[ $vh ] = array(
						'visitor_hash' => $vh,
						'user_id'      => (int) ( $r['user_id'] ?? 0 ),
						'visitor_role' => (string) ( $r['visitor_role'] ?? 'guest' ),
						'locale'       => (string) ( $r['locale'] ?? '' ),
						'page_path'    => (string) ( $r['page_path'] ?? '/' ),
						'page_title'   => (string) ( $r['page_title'] ?? '' ),
						'device_type'  => (string) ( $r['device_type'] ?? 'desktop' ),
						'browser_name' => (string) ( $r['browser_name'] ?? 'Other' ),
						'last_seen'    => $ts,
					);
				}
			}
		}

		// Merge lightweight heartbeat presence entries (visitors still reading a page > 60s without new page load).
		if ( function_exists( 'get_transient' ) ) {
			$presence = get_transient( self::PRESENCE_TRANSIENT );
			if ( is_array( $presence ) ) {
				foreach ( $presence as $vh => $item ) {
					if ( ! is_array( $item ) ) {
						continue;
					}
					$seen = (int) ( $item['last_seen'] ?? 0 );
					if ( $seen < $active_cut ) {
						continue;
					}
					$hash_key = (string) $vh;
					if ( ! isset( $active_map[ $hash_key ] ) || $seen > (int) ( $active_map[ $hash_key ]['last_seen'] ?? 0 ) ) {
						$active_map[ $hash_key ] = array(
							'visitor_hash' => $hash_key,
							'user_id'      => (int) ( $item['user_id'] ?? 0 ),
							'visitor_role' => (string) ( $item['visitor_role'] ?? 'guest' ),
							'locale'       => (string) ( $item['locale'] ?? '' ),
							'page_path'    => (string) ( $item['page_path'] ?? '/' ),
							'page_title'   => (string) ( $item['page_title'] ?? '' ),
							'device_type'  => (string) ( $item['device_type'] ?? 'desktop' ),
							'browser_name' => (string) ( $item['browser_name'] ?? 'Other' ),
							'last_seen'    => $seen,
						);
					}
				}
			}
		}

		$active_visitors = count( $active_map );

		// Group live visitors by active language and active page.
		$lang_buckets = array();
		$page_buckets = array();
		foreach ( $active_map as $v ) {
			$loc = (string) ( $v['locale'] ?? '' );
			if ( '' !== $loc ) {
				$lang_buckets[ $loc ] = ( $lang_buckets[ $loc ] ?? 0 ) + 1;
			}
			$path = (string) ( $v['page_path'] ?? '/' );
			if ( ! isset( $page_buckets[ $path ] ) ) {
				$page_buckets[ $path ] = array(
					'page_path'  => $path,
					'page_title' => (string) ( $v['page_title'] ?? '' ),
					'locale'     => $loc,
					'visitors'   => 0,
				);
			}
			++$page_buckets[ $path ]['visitors'];
			if ( '' === $page_buckets[ $path ]['page_title'] && '' !== (string) ( $v['page_title'] ?? '' ) ) {
				$page_buckets[ $path ]['page_title'] = (string) $v['page_title'];
			}
		}

		arsort( $lang_buckets );
		$active_languages = array();
		foreach ( $lang_buckets as $loc => $cnt ) {
			$meta               = $this->resolve_locale_meta( (string) $loc, $catalog );
			$active_languages[] = array(
				'locale'     => (string) $loc,
				'code'       => $meta['code'],
				'native'     => $meta['native'],
				'flag'       => $meta['flag'],
				'is_default' => ( (string) $loc === $default_locale ),
				'visitors'   => (int) $cnt,
				'share_pct'  => $active_visitors > 0 ? (int) round( ( $cnt / $active_visitors ) * 100 ) : 0,
			);
		}

		usort(
			$page_buckets,
			static fn( array $a, array $b ): int => ( (int) $b['visitors'] ) <=> ( (int) $a['visitors'] )
		);
		$active_pages = array();
		foreach ( array_slice( $page_buckets, 0, 5 ) as $pg ) {
			$meta           = $this->resolve_locale_meta( (string) $pg['locale'], $catalog );
			$active_pages[] = array(
				'page_path'   => (string) $pg['page_path'],
				'page_title'  => (string) $pg['page_title'],
				'locale'      => (string) $pg['locale'],
				'locale_code' => $meta['code'],
				'locale_flag' => $meta['flag'],
				'visitors'    => (int) $pg['visitors'],
			);
		}

		// Continuous 15-minute per-minute activity bars.
		$per_minute = array();
		for ( $i = 0; $i < 15; ++$i ) {
			$slot         = $start_15m->modify( "+{$i} minutes" );
			$key          = $slot->format( 'Y-m-d H:i' );
			$hit          = $minute_counts[ $key ] ?? array();
			$per_minute[] = array(
				'key'      => $key,
				'label'    => $slot->format( 'H:i' ),
				'views'    => (int) ( $hit['views'] ?? 0 ),
				'switches' => (int) ( $hit['switches'] ?? 0 ),
			);
		}

		// Compact live feed (latest 15 events in last 30 minutes with relative seconds_ago).
		$formatted_feed = $this->format_event_rows( array_slice( $rows, 0, 15 ), $catalog );
		foreach ( $formatted_feed as &$item ) {
			$ts                  = strtotime( (string) ( $item['created_at'] ?? '' ) . ' UTC' );
			$item['seconds_ago'] = false !== $ts ? max( 0, $now - $ts ) : 0;
		}
		unset( $item );

		return array(
			'window_minutes'    => (int) round( $window_sec / 60 ),
			'active_visitors'   => $active_visitors,
			'views_5m'          => $views_5m,
			'switches_5m'       => $switches_5m,
			'views_30m'         => $views_30m,
			'switches_30m'      => $switches_30m,
			'latest_event_id'   => $latest_event_id,
			'per_minute'        => $per_minute,
			'active_languages'  => $active_languages,
			'active_pages'      => $active_pages,
			'live_feed'         => $formatted_feed,
			'server_time_local' => $now_dt->format( 'H:i:s' ),
			'server_time_utc'   => gmdate( 'Y-m-d H:i:s', $now ),
		);
	}

	/**
	 * Build aggregated KPIs, trends, breakdowns, and paginated activity logs for the Analytics SPA screen.
	 *
	 * @param array<string, mixed>                $filters        Query filters.
	 * @param array<string, array<string, mixed>> $catalog        Supported locale catalog.
	 * @param string                              $default_locale Site default locale.
	 * @return array<string, mixed>
	 */
	public function get_dashboard_report( array $filters, array $catalog, string $default_locale ): array {
		global $wpdb;

		$days_raw = (int) ( $filters['days'] ?? 30 );
		$days     = in_array( $days_raw, array( 1, 7, 30, 90 ), true ) ? $days_raw : 30;
		$bounds   = self::compute_window_bounds( $days );
		$cutoff   = $bounds['cutoff_utc'];

		$event_filter = sanitize_key( (string) ( $filters['event_type'] ?? 'all' ) );
		if ( ! in_array( $event_filter, array( 'all', 'view', 'switch' ), true ) ) {
			$event_filter = 'all';
		}

		$locale_filter  = substr( preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $filters['locale'] ?? '' ) ) ?? '', 0, 16 );
		$source_filter  = sanitize_key( (string) ( $filters['source'] ?? '' ) );
		$visitor_filter = substr( strtolower( preg_replace( '/[^a-f0-9]/i', '', (string) ( $filters['visitor'] ?? '' ) ) ?? '' ), 0, 16 );
		$search_raw     = trim( (string) ( $filters['search'] ?? '' ) );
		$search         = function_exists( 'sanitize_text_field' ) ? sanitize_text_field( $search_raw ) : trim( $search_raw );
		$page           = max( 1, (int) ( $filters['page'] ?? 1 ) );
		$per_page       = max( 5, min( 50, (int) ( $filters['per_page'] ?? 20 ) ) );
		$offset         = ( $page - 1 ) * $per_page;

		$table = ProSchema::analytics_table();

		// Total stored rows across all time (so Reset button remains accessible even if 24h window is empty).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_stored = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );

		// 1. Summary KPIs across the selected time window (aligned 1:1 with chart buckets).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$summary_row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					SUM(CASE WHEN event_type = 'view' THEN 1 ELSE 0 END) AS views,
					SUM(CASE WHEN event_type = 'view' AND locale <> %s THEN 1 ELSE 0 END) AS secondary_views,
					SUM(CASE WHEN event_type = 'switch' THEN 1 ELSE 0 END) AS switches,
					COUNT(DISTINCT visitor_hash) AS unique_visitors
				FROM %i
				WHERE created_at >= %s",
				$default_locale,
				$table,
				$cutoff
			),
			ARRAY_A
		);

		$views           = (int) ( $summary_row['views'] ?? 0 );
		$secondary_views = (int) ( $summary_row['secondary_views'] ?? 0 );
		$switches        = (int) ( $summary_row['switches'] ?? 0 );
		$unique_visitors = (int) ( $summary_row['unique_visitors'] ?? 0 );
		$secondary_pct   = $views > 0 ? (int) round( ( $secondary_views / $views ) * 100 ) : 0;
		$switch_rate_pct = $views > 0 ? round( ( $switches / $views ) * 100, 1 ) : 0.0;

		// 2. Per-locale breakdown (views, switches_to, unique_visitors — share_pct computed cleanly without double-counting views+switches).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$locale_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					locale,
					SUM(CASE WHEN event_type = 'view' THEN 1 ELSE 0 END) AS views,
					SUM(CASE WHEN event_type = 'switch' THEN 1 ELSE 0 END) AS switches_to,
					COUNT(DISTINCT visitor_hash) AS unique_visitors
				FROM %i
				WHERE created_at >= %s AND locale <> ''
				GROUP BY locale
				ORDER BY views DESC, switches_to DESC
				LIMIT 50",
				$table,
				$cutoff
			),
			ARRAY_A
		);

		$by_locale             = array();
		$top_locale            = null;
		$top_translated_locale = null;
		if ( is_array( $locale_rows ) ) {
			foreach ( $locale_rows as $lr ) {
				$loc        = (string) ( $lr['locale'] ?? '' );
				$loc_views  = (int) ( $lr['views'] ?? 0 );
				$loc_switch = (int) ( $lr['switches_to'] ?? 0 );
				$meta       = $this->resolve_locale_meta( $loc, $catalog );
				if ( $views > 0 ) {
					$share = (int) round( ( $loc_views / $views ) * 100 );
				} elseif ( $switches > 0 ) {
					$share = (int) round( ( $loc_switch / $switches ) * 100 );
				} else {
					$share = 0;
				}

				$item = array(
					'locale'          => $loc,
					'code'            => $meta['code'],
					'native'          => $meta['native'],
					'flag'            => $meta['flag'],
					'is_default'      => ( $loc === $default_locale ),
					'views'           => $loc_views,
					'switches_to'     => $loc_switch,
					'unique_visitors' => (int) ( $lr['unique_visitors'] ?? 0 ),
					'share_pct'       => min( 100, max( 0, $share ) ),
				);
				$by_locale[] = $item;

				if ( null === $top_locale ) {
					$top_locale = $item;
				}
				if ( null === $top_translated_locale && ! $item['is_default'] ) {
					$top_translated_locale = $item;
				}
			}
		}

		// 3. Time-series chart (hourly for 24h window, daily for 7/30/90 days — aligned 1:1 with $cutoff).
		$series = $this->build_time_series( $table, $bounds, $default_locale );

		// 4. Top switch flows (from_locale -> to_locale).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$flow_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT from_locale, locale AS to_locale, COUNT(*) AS total
				FROM %i
				WHERE created_at >= %s AND event_type = 'switch' AND locale <> ''
				GROUP BY from_locale, locale
				ORDER BY total DESC
				LIMIT 6",
				$table,
				$cutoff
			),
			ARRAY_A
		);

		$switch_flows = array();
		if ( is_array( $flow_rows ) ) {
			foreach ( $flow_rows as $fr ) {
				$from_loc  = (string) ( $fr['from_locale'] ?: $default_locale );
				$to_loc    = (string) ( $fr['to_locale'] ?? '' );
				$cnt       = (int) ( $fr['total'] ?? 0 );
				$from_meta = $this->resolve_locale_meta( $from_loc, $catalog );
				$to_meta   = $this->resolve_locale_meta( $to_loc, $catalog );

				$switch_flows[] = array(
					'from_locale' => $from_loc,
					'from_code'   => $from_meta['code'],
					'from_native' => $from_meta['native'],
					'from_flag'   => $from_meta['flag'],
					'to_locale'   => $to_loc,
					'to_code'     => $to_meta['code'],
					'to_native'   => $to_meta['native'],
					'to_flag'     => $to_meta['flag'],
					'total'       => $cnt,
					'share_pct'   => $switches > 0 ? (int) round( ( $cnt / $switches ) * 100 ) : 0,
				);
			}
		}

		// 5. Switch sources distribution (switcher dropdown/inline, floating pill, nav_menu, detect_banner, elementor, block).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$source_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT switch_source, COUNT(*) AS total
				FROM %i
				WHERE created_at >= %s AND event_type = 'switch'
				GROUP BY switch_source
				ORDER BY total DESC
				LIMIT 10",
				$table,
				$cutoff
			),
			ARRAY_A
		);

		$switch_sources = array();
		if ( is_array( $source_rows ) ) {
			foreach ( $source_rows as $sr ) {
				$cnt              = (int) ( $sr['total'] ?? 0 );
				$switch_sources[] = array(
					'source'    => (string) ( $sr['switch_source'] ?: 'switcher' ),
					'total'     => $cnt,
					'share_pct' => $switches > 0 ? (int) round( ( $cnt / $switches ) * 100 ) : 0,
				);
			}
		}

		// 6. Top pages opened or switched on.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$page_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					page_path,
					MAX(page_title) AS page_title,
					SUM(CASE WHEN event_type = 'view' THEN 1 ELSE 0 END) AS views,
					SUM(CASE WHEN event_type = 'switch' THEN 1 ELSE 0 END) AS switches,
					COUNT(DISTINCT visitor_hash) AS unique_visitors
				FROM %i
				WHERE created_at >= %s
				GROUP BY page_path
				ORDER BY views DESC, switches DESC
				LIMIT 6",
				$table,
				$cutoff
			),
			ARRAY_A
		);

		$top_pages = array();
		if ( is_array( $page_rows ) ) {
			foreach ( $page_rows as $pr ) {
				$top_pages[] = array(
					'page_path'       => (string) ( $pr['page_path'] ?? '/' ),
					'page_title'      => (string) ( $pr['page_title'] ?? '' ),
					'views'           => (int) ( $pr['views'] ?? 0 ),
					'switches'        => (int) ( $pr['switches'] ?? 0 ),
					'unique_visitors' => (int) ( $pr['unique_visitors'] ?? 0 ),
				);
			}
		}

		// 7. Devices, browser languages, and referrers (distinct visitors where possible, or total events).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$device_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT device_type, COUNT(DISTINCT visitor_hash) AS total
				FROM %i
				WHERE created_at >= %s
				GROUP BY device_type
				ORDER BY total DESC",
				$table,
				$cutoff
			),
			ARRAY_A
		);

		$devices      = array();
		$device_total = 0;
		if ( is_array( $device_rows ) ) {
			foreach ( $device_rows as $dr ) {
				$device_total += (int) ( $dr['total'] ?? 0 );
			}
			foreach ( $device_rows as $dr ) {
				$cnt       = (int) ( $dr['total'] ?? 0 );
				$devices[] = array(
					'device'    => (string) ( $dr['device_type'] ?? 'desktop' ),
					'total'     => $cnt,
					'share_pct' => $device_total > 0 ? (int) round( ( $cnt / $device_total ) * 100 ) : 0,
				);
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$blang_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT browser_lang, COUNT(DISTINCT visitor_hash) AS total
				FROM %i
				WHERE created_at >= %s AND browser_lang <> ''
				GROUP BY browser_lang
				ORDER BY total DESC
				LIMIT 5",
				$table,
				$cutoff
			),
			ARRAY_A
		);

		$browser_langs = array();
		if ( is_array( $blang_rows ) ) {
			foreach ( $blang_rows as $br ) {
				$browser_langs[] = array(
					'lang'  => (string) ( $br['browser_lang'] ?? '' ),
					'total' => (int) ( $br['total'] ?? 0 ),
				);
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ref_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT CASE WHEN referrer_host = '' THEN 'direct' ELSE referrer_host END AS ref_name, COUNT(*) AS total
				FROM %i
				WHERE created_at >= %s AND event_type = 'view' AND referrer_host <> 'internal'
				GROUP BY ref_name
				ORDER BY total DESC
				LIMIT 5",
				$table,
				$cutoff
			),
			ARRAY_A
		);

		$referrers = array();
		if ( is_array( $ref_rows ) ) {
			foreach ( $ref_rows as $rr ) {
				$referrers[] = array(
					'referrer' => (string) ( $rr['ref_name'] ?? 'direct' ),
					'total'    => (int) ( $rr['total'] ?? 0 ),
				);
			}
		}

		// 8. Detailed filtered activity log with pagination (100% static prepared SQL — zero interpolation).
		$like        = '' !== $search ? '%' . $wpdb->esc_like( $search ) . '%' : '';
		$hash_search = ltrim( $search, '#' );
		$hash_like   = '' !== $hash_search ? '%' . $wpdb->esc_like( $hash_search ) . '%' : $like;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_rows = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*)
				FROM %i
				WHERE created_at >= %s
					AND (%s = 'all' OR event_type = %s)
					AND (%s = '' OR locale = %s OR from_locale = %s)
					AND (%s = '' OR switch_source = %s)
					AND (%s = '' OR visitor_hash = %s)
					AND (%s = '' OR page_path LIKE %s OR page_title LIKE %s OR visitor_hash LIKE %s OR referrer_host LIKE %s OR country_code LIKE %s OR browser_lang LIKE %s)",
				$table,
				$cutoff,
				$event_filter,
				$event_filter,
				$locale_filter,
				$locale_filter,
				$locale_filter,
				$source_filter,
				$source_filter,
				$visitor_filter,
				$visitor_filter,
				$search,
				$like,
				$like,
				$hash_like,
				$like,
				$like,
				$like
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$event_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, visitor_hash, user_id, visitor_role, event_type, locale, from_locale, page_path, page_title, object_id, switch_source, browser_lang, country_code, device_type, browser_name, referrer_host, created_at
				FROM %i
				WHERE created_at >= %s
					AND (%s = 'all' OR event_type = %s)
					AND (%s = '' OR locale = %s OR from_locale = %s)
					AND (%s = '' OR switch_source = %s)
					AND (%s = '' OR visitor_hash = %s)
					AND (%s = '' OR page_path LIKE %s OR page_title LIKE %s OR visitor_hash LIKE %s OR referrer_host LIKE %s OR country_code LIKE %s OR browser_lang LIKE %s)
				ORDER BY id DESC
				LIMIT %d OFFSET %d",
				$table,
				$cutoff,
				$event_filter,
				$event_filter,
				$locale_filter,
				$locale_filter,
				$locale_filter,
				$source_filter,
				$source_filter,
				$visitor_filter,
				$visitor_filter,
				$search,
				$like,
				$like,
				$hash_like,
				$like,
				$like,
				$like,
				$per_page,
				$offset
			),
			ARRAY_A
		);

		$formatted_events = $this->format_event_rows( is_array( $event_rows ) ? $event_rows : array(), $catalog );

		// 9. Optional chronological visitor journey when filtering a single visitor_hash.
		$visitor_journey = array();
		if ( '' !== $visitor_filter ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$journey_rows    = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, visitor_hash, user_id, visitor_role, event_type, locale, from_locale, page_path, page_title, object_id, switch_source, browser_lang, country_code, device_type, browser_name, referrer_host, created_at
					FROM %i
					WHERE created_at >= %s AND visitor_hash = %s
					ORDER BY id ASC
					LIMIT 30',
					$table,
					$cutoff,
					$visitor_filter
				),
				ARRAY_A
			);
			$visitor_journey = $this->format_event_rows( is_array( $journey_rows ) ? $journey_rows : array(), $catalog );
		}

		return array(
			'window_days'     => $days,
			'total_stored'    => $total_stored,
			'summary'         => array(
				'views'                 => $views,
				'secondary_views'       => $secondary_views,
				'secondary_pct'         => $secondary_pct,
				'unique_visitors'       => $unique_visitors,
				'switches'              => $switches,
				'switch_rate_pct'       => $switch_rate_pct,
				'top_locale'            => $top_locale,
				'top_translated_locale' => $top_translated_locale,
			),
			'daily_series'    => $series,
			'by_locale'       => $by_locale,
			'switch_flows'    => $switch_flows,
			'switch_sources'  => $switch_sources,
			'top_pages'       => $top_pages,
			'devices'         => $devices,
			'browser_langs'   => $browser_langs,
			'referrers'       => $referrers,
			'events'          => $formatted_events,
			'visitor_journey' => $visitor_journey,
			'pagination'      => array(
				'page'        => $page,
				'per_page'    => $per_page,
				'total_items' => $total_rows,
				'total_pages' => max( 1, (int) ceil( $total_rows / $per_page ) ),
			),
		);
	}

	/**
	 * Build safe CSV string of filtered analytics events.
	 *
	 * @param array<string, mixed>                $filters Query filters.
	 * @param array<string, array<string, mixed>> $catalog Supported locale catalog.
	 */
	public function export_csv( array $filters, array $catalog ): string {
		global $wpdb;

		$days_raw = (int) ( $filters['days'] ?? 30 );
		$days     = in_array( $days_raw, array( 1, 7, 30, 90 ), true ) ? $days_raw : 30;
		$bounds   = self::compute_window_bounds( $days );
		$cutoff   = $bounds['cutoff_utc'];

		$event_filter   = sanitize_key( (string) ( $filters['event_type'] ?? 'all' ) );
		if ( ! in_array( $event_filter, array( 'all', 'view', 'switch' ), true ) ) {
			$event_filter = 'all';
		}
		$locale_filter  = substr( preg_replace( '/[^a-zA-Z0-9_-]/', '', (string) ( $filters['locale'] ?? '' ) ) ?? '', 0, 16 );
		$visitor_filter = substr( strtolower( preg_replace( '/[^a-f0-9]/i', '', (string) ( $filters['visitor'] ?? '' ) ) ?? '' ), 0, 16 );
		$table          = ProSchema::analytics_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, visitor_hash, user_id, visitor_role, event_type, locale, from_locale, page_path, page_title, object_id, switch_source, browser_lang, country_code, device_type, browser_name, referrer_host, created_at
				FROM %i
				WHERE created_at >= %s
					AND (%s = 'all' OR event_type = %s)
					AND (%s = '' OR locale = %s OR from_locale = %s)
					AND (%s = '' OR visitor_hash = %s)
				ORDER BY id DESC
				LIMIT 2000",
				$table,
				$cutoff,
				$event_filter,
				$event_filter,
				$locale_filter,
				$locale_filter,
				$locale_filter,
				$visitor_filter,
				$visitor_filter
			),
			ARRAY_A
		);

		$formatted = $this->format_event_rows( is_array( $rows ) ? $rows : array(), $catalog );
		$lines     = array(
			'"id","time","visitor","visitor_hash","role","event_type","from_locale","to_locale","switch_source","page_path","page_title","device","browser","browser_lang","country","referrer"',
		);

		foreach ( $formatted as $row ) {
			$cells = array(
				(string) $row['id'],
				(string) $row['created_at_local'],
				(string) $row['visitor_label'],
				(string) $row['visitor_hash'],
				(string) $row['visitor_role'],
				(string) $row['event_type'],
				(string) $row['from_locale'],
				(string) $row['locale'],
				(string) $row['switch_source'],
				(string) $row['page_path'],
				(string) $row['page_title'],
				(string) $row['device_type'],
				(string) $row['browser_name'],
				(string) $row['browser_lang'],
				(string) $row['country_code'],
				'' !== (string) $row['referrer_host'] ? (string) $row['referrer_host'] : 'direct',
			);

			$escaped = array_map(
				static function ( string $cell ): string {
					return '"' . str_replace( '"', '""', self::sanitize_csv_cell( $cell ) ) . '"';
				},
				$cells
			);
			$lines[] = implode( ',', $escaped );
		}

		return implode( "\r\n", $lines );
	}

	/**
	 * Retrieve analytics rows linked to a WordPress User ID for the Core Personal Data Exporter.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_user_data_for_export( int $user_id, int $page = 1, int $per_page = 100 ): array {
		global $wpdb;
		if ( $user_id <= 0 || ! ( $wpdb instanceof \wpdb ) ) {
			return array();
		}

		$table  = ProSchema::analytics_table();
		$offset = max( 0, ( $page - 1 ) * $per_page );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, event_type, locale, from_locale, page_path, switch_source, device_type, browser_name, created_at
				FROM %i
				WHERE user_id = %d
				ORDER BY id DESC
				LIMIT %d OFFSET %d',
				$table,
				$user_id,
				$per_page,
				$offset
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Unlink/anonymize analytics rows belonging to a WordPress User ID for the Core Personal Data Eraser.
	 */
	public function anonymize_user_data( int $user_id ): int {
		global $wpdb;
		if ( $user_id <= 0 || ! ( $wpdb instanceof \wpdb ) ) {
			return 0;
		}

		$table = ProSchema::analytics_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->query(
			$wpdb->prepare(
				"UPDATE %i SET user_id = 0, visitor_role = 'guest' WHERE user_id = %d",
				$table,
				$user_id
			)
		);

		// Also strip user_id from active realtime presence transient if present.
		if ( function_exists( 'get_transient' ) && function_exists( 'set_transient' ) ) {
			$presence = get_transient( self::PRESENCE_TRANSIENT );
			if ( is_array( $presence ) ) {
				$dirty = false;
				foreach ( $presence as $vh => $item ) {
					if ( is_array( $item ) && (int) ( $item['user_id'] ?? 0 ) === $user_id ) {
						$presence[ $vh ]['user_id']      = 0;
						$presence[ $vh ]['visitor_role'] = 'guest';
						$dirty                           = true;
					}
				}
				if ( $dirty ) {
					set_transient( self::PRESENCE_TRANSIENT, $presence, 600 );
				}
			}
		}

		return is_int( $updated ) ? $updated : 0;
	}

	/**
	 * Delete analytics records older than N days (default 90 days).
	 */
	public function prune_older_than( int $days = 90 ): int {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return 0;
		}

		$table  = ProSchema::analytics_table();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, min( 365, $days ) ) * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->query(
			$wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', $table, $cutoff )
		);

		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Clear all stored analytics records safely (DML delete for maximum host compatibility).
	 */
	public function clear_all(): int {
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return 0;
		}

		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( self::PRESENCE_TRANSIENT );
		}

		$table = ProSchema::analytics_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $table ) );

		return is_int( $deleted ) ? $deleted : 0;
	}

	/**
	 * Resolve WordPress site timezone safely (with UTC fallback for CLI tests).
	 */
	private static function resolve_site_timezone(): \DateTimeZone {
		if ( function_exists( 'wp_timezone' ) ) {
			return wp_timezone();
		}
		return new \DateTimeZone( 'UTC' );
	}

	/**
	 * Compute exact site-timezone-aligned bucket start & UTC SQL cutoff so KPI totals match time-series sums 1:1.
	 *
	 * @param int $days Time window (1, 7, 30, or 90).
	 * @return array{start: \DateTimeImmutable, tz: \DateTimeZone, cutoff_utc: string, is_hourly: bool, buckets: int}
	 */
	public static function compute_window_bounds( int $days, ?int $now_ts = null ): array {
		$tz        = self::resolve_site_timezone();
		$ts        = $now_ts ?? time();
		$now_dt    = ( new \DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz );
		$is_hourly = ( 1 === $days );

		if ( $is_hourly ) {
			$end_hour = $now_dt->setTime( (int) $now_dt->format( 'H' ), 0, 0 );
			$start    = $end_hour->modify( '-23 hours' );
			$buckets  = 24;
		} else {
			$today   = $now_dt->setTime( 0, 0, 0 );
			$start   = $today->modify( '-' . max( 0, $days - 1 ) . ' days' );
			$buckets = $days;
		}

		return array(
			'start'      => $start,
			'tz'         => $tz,
			'cutoff_utc' => $start->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
			'is_hourly'  => $is_hourly,
			'buckets'    => $buckets,
		);
	}

	/**
	 * Build continuous time-series buckets (hourly for 24h, daily for 7/30/90 days) aligned 1:1 with KPI cutoff.
	 *
	 * @param string                                                                                              $table          Analytics table name.
	 * @param array{start: \DateTimeImmutable, tz: \DateTimeZone, cutoff_utc: string, is_hourly: bool, buckets: int} $bounds         Precomputed window bounds.
	 * @param string                                                                                              $default_locale Site default locale.
	 * @return array<int, array{key: string, label: string, default_views: int, secondary_views: int, switches: int}>
	 */
	private function build_time_series( string $table, array $bounds, string $default_locale ): array {
		global $wpdb;

		$cutoff    = $bounds['cutoff_utc'];
		$is_hourly = $bounds['is_hourly'];
		$tz        = $bounds['tz'];
		$start_dt  = $bounds['start'];
		$buckets   = $bounds['buckets'];

		// Aggregate by UTC hour bucket in SQL (bounded to <= ~2,160 rows even for 90-day ranges with millions of events)
		// before mapping each UTC hour into the site's configured timezone (`$tz`) for exact DST & offset alignment.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT LEFT(created_at, 13) AS hour_bucket,
					SUM(CASE WHEN event_type = 'switch' THEN 1 ELSE 0 END) AS switches,
					SUM(CASE WHEN event_type <> 'switch' AND locale = %s THEN 1 ELSE 0 END) AS default_views,
					SUM(CASE WHEN event_type <> 'switch' AND locale <> %s THEN 1 ELSE 0 END) AS secondary_views
				FROM %i
				WHERE created_at >= %s
				GROUP BY hour_bucket
				ORDER BY hour_bucket ASC",
				$default_locale,
				$default_locale,
				$table,
				$cutoff
			),
			ARRAY_A
		);

		$counts  = array();
		$key_fmt = $is_hourly ? 'Y-m-d H' : 'Y-m-d';

		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$hour_str = trim( (string) ( $r['hour_bucket'] ?? '' ) );
				$ts       = '' !== $hour_str ? strtotime( $hour_str . ':00:00 UTC' ) : false;
				if ( false === $ts ) {
					continue;
				}
				$bucket = ( new \DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz )->format( $key_fmt );
				if ( ! isset( $counts[ $bucket ] ) ) {
					$counts[ $bucket ] = array(
						'default_views'   => 0,
						'secondary_views' => 0,
						'switches'        => 0,
					);
				}

				$counts[ $bucket ]['switches']        += (int) ( $r['switches'] ?? 0 );
				$counts[ $bucket ]['default_views']   += (int) ( $r['default_views'] ?? 0 );
				$counts[ $bucket ]['secondary_views'] += (int) ( $r['secondary_views'] ?? 0 );
			}
		}

		$series    = array();
		$label_fmt = $is_hourly ? 'H:00' : 'd M';
		$unit      = $is_hourly ? 'hours' : 'days';

		for ( $i = 0; $i < $buckets; ++$i ) {
			$slot     = $start_dt->modify( "+{$i} {$unit}" );
			$key      = $slot->format( $key_fmt );
			$label    = $slot->format( $label_fmt );
			$hit      = $counts[ $key ] ?? array();
			$series[] = array(
				'key'             => $key,
				'label'           => $label,
				'default_views'   => (int) ( $hit['default_views'] ?? 0 ),
				'secondary_views' => (int) ( $hit['secondary_views'] ?? 0 ),
				'switches'        => (int) ( $hit['switches'] ?? 0 ),
			);
		}

		return $series;
	}

	/**
	 * Enrich raw DB rows with localized labels, flags, and optional batched WP User display names.
	 *
	 * @param array<int, array<string, mixed>>    $rows    DB rows.
	 * @param array<string, array<string, mixed>> $catalog Supported locale catalog.
	 * @return array<int, array<string, mixed>>
	 */
	private function format_event_rows( array $rows, array $catalog ): array {
		$user_ids = array();
		foreach ( $rows as $r ) {
			$uid = (int) ( $r['user_id'] ?? 0 );
			if ( $uid > 0 ) {
				$user_ids[] = $uid;
			}
		}
		$user_ids   = array_values( array_unique( $user_ids ) );
		$user_names = array();
		if ( ! empty( $user_ids ) && function_exists( 'get_users' ) ) {
			$users = get_users(
				array(
					'include' => $user_ids,
					'fields'  => array( 'ID', 'display_name' ),
				)
			);
			if ( is_array( $users ) ) {
				foreach ( $users as $u ) {
					$user_names[ (int) $u->ID ] = trim( (string) ( $u->display_name ?? '' ) );
				}
			}
		}

		$out = array();
		foreach ( $rows as $r ) {
			$loc       = (string) ( $r['locale'] ?? '' );
			$from_loc  = (string) ( $r['from_locale'] ?? '' );
			$loc_meta  = $this->resolve_locale_meta( $loc, $catalog );
			$from_meta = '' !== $from_loc ? $this->resolve_locale_meta( $from_loc, $catalog ) : null;
			$uid       = (int) ( $r['user_id'] ?? 0 );
			$role      = (string) ( $r['visitor_role'] ?? 'guest' );
			$hash      = (string) ( $r['visitor_hash'] ?? '' );
			$short_id  = '#' . substr( $hash, 0, 6 );

			$visitor_label = $short_id;
			if ( $uid > 0 && ! empty( $user_names[ $uid ] ) ) {
				$visitor_label = $user_names[ $uid ];
			}

			$ts              = strtotime( (string) ( $r['created_at'] ?? '' ) . ' UTC' );
			$created_display = $ts
				? ( function_exists( 'wp_date' ) ? wp_date( 'd M · H:i', $ts ) : gmdate( 'd M · H:i', $ts ) )
				: (string) ( $r['created_at'] ?? '' );

			$out[] = array(
				'id'               => (int) ( $r['id'] ?? 0 ),
				'visitor_hash'     => $hash,
				'visitor_short'    => $short_id,
				'user_id'          => $uid,
				'visitor_role'     => $role,
				'visitor_label'    => $visitor_label,
				'event_type'       => (string) ( $r['event_type'] ?? 'view' ),
				'locale'           => $loc,
				'locale_code'      => $loc_meta['code'],
				'locale_native'    => $loc_meta['native'],
				'locale_flag'      => $loc_meta['flag'],
				'from_locale'      => $from_loc,
				'from_code'        => $from_meta ? $from_meta['code'] : '',
				'from_native'      => $from_meta ? $from_meta['native'] : '',
				'from_flag'        => $from_meta ? $from_meta['flag'] : '',
				'page_path'        => (string) ( $r['page_path'] ?? '/' ),
				'page_title'       => (string) ( $r['page_title'] ?? '' ),
				'object_id'        => (int) ( $r['object_id'] ?? 0 ),
				'switch_source'    => (string) ( $r['switch_source'] ?? '' ),
				'browser_lang'     => (string) ( $r['browser_lang'] ?? '' ),
				'country_code'     => (string) ( $r['country_code'] ?? '' ),
				'device_type'      => (string) ( $r['device_type'] ?? 'desktop' ),
				'browser_name'     => (string) ( $r['browser_name'] ?? 'Other' ),
				'referrer_host'    => (string) ( $r['referrer_host'] ?? '' ),
				'created_at'       => (string) ( $r['created_at'] ?? '' ),
				'created_at_local' => $created_display,
			);
		}

		return $out;
	}

	/**
	 * Resolve compact code/native/flag metadata for a locale.
	 *
	 * @param string                              $locale  WP locale code.
	 * @param array<string, array<string, mixed>> $catalog Supported locale catalog.
	 * @return array{code: string, native: string, flag: string}
	 */
	private function resolve_locale_meta( string $locale, array $catalog ): array {
		$fallback = strtolower( explode( '_', str_replace( '-', '_', $locale ) )[0] );
		$meta     = $catalog[ $locale ] ?? null;
		return array(
			'code'   => (string) ( $meta['code'] ?? ( '' !== $fallback ? $fallback : $locale ) ),
			'native' => (string) ( $meta['native'] ?? $locale ),
			'flag'   => (string) ( $meta['flag'] ?? 'un' ),
		);
	}
}
