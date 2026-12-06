<?php
/**
 * WordPress.org Resubmission Audit, Hardening, Privacy, Telemetry Retry & Pro Isolation Tests.
 *
 * Strictly E_ALL clean for PHP 8.0-8.4+. Runs standalone via `tests/multibasa/run-tests.php`.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Crypto;
use MultiBasa\Core\Privacy;
use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;
use MultiBasa\Core\TelemetryClient;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\OutputFilter;
use MultiBasa\Integrations\GettextTranslator;
use MultiBasa\Pro\Database\JobRepo;
use MultiBasa\Pro\Engine\QueueWorker;
use MultiBasa\Pro\LicenseClient;
use MultiBasa\Pro\SelfHostedUpdater;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'MINUTE_IN_SECONDS' ) ) {
	define( 'MINUTE_IN_SECONDS', 60 );
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}
if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}
if ( ! defined( 'ARRAY_A' ) ) {
	define( 'ARRAY_A', 'ARRAY_A' );
}
if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( string $text, string $domain = 'default' ): string {
		unset( $domain );
		return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'update_option' ) ) {
	function update_option( string $option, mixed $value, mixed $autoload = null ): bool {
		unset( $autoload );
		$GLOBALS['mlbs_test_options'][ $option ] = $value;
		return true;
	}
}
if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( string $option ): bool {
		unset( $GLOBALS['mlbs_test_options'][ $option ] );
		return true;
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( mixed $value, int $flags = 0, int $depth = 512 ): string|false {
		return json_encode( $value, $flags, max( 1, $depth ) );
	}
}
if ( ! function_exists( 'wp_http_validate_url' ) ) {
	function wp_http_validate_url( string $url ): string|false {
		return false !== filter_var( $url, FILTER_VALIDATE_URL ) ? $url : false;
	}
}
if ( ! function_exists( 'wp_safe_remote_post' ) ) {
	function wp_safe_remote_post( string $url, array $args = array() ): mixed {
		if ( isset( $GLOBALS['mlbs_test_http_post'] ) && is_callable( $GLOBALS['mlbs_test_http_post'] ) ) {
			return ( $GLOBALS['mlbs_test_http_post'] )( $url, $args );
		}
		return array( 'response' => array( 'code' => 500 ) );
	}
}
if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
	function wp_remote_retrieve_response_code( mixed $response ): int {
		return is_array( $response ) ? (int) ( $response['response']['code'] ?? 0 ) : 0;
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( mixed $thing ): bool {
		return is_array( $thing ) && ! empty( $thing['wp_error'] );
	}
}
if ( ! function_exists( 'wp_next_scheduled' ) ) {
	function wp_next_scheduled( string $hook, array $args = array() ): int|false {
		return $GLOBALS['mlbs_test_crons'][ $hook ]['ts'] ?? false;
	}
}
if ( ! function_exists( 'wp_schedule_event' ) ) {
	function wp_schedule_event( int $timestamp, string $recurrence, string $hook, array $args = array() ): bool {
		$GLOBALS['mlbs_test_crons'][ $hook ] = array( 'ts' => $timestamp, 'recurrence' => $recurrence );
		return true;
	}
}
if ( ! function_exists( 'wp_schedule_single_event' ) ) {
	function wp_schedule_single_event( int $timestamp, string $hook, array $args = array() ): bool {
		$GLOBALS['mlbs_test_crons'][ $hook ] = array( 'ts' => $timestamp, 'recurrence' => 'single' );
		return true;
	}
}
if ( ! function_exists( 'wp_clear_scheduled_hook' ) ) {
	function wp_clear_scheduled_hook( string $hook, array $args = array() ): int {
		unset( $GLOBALS['mlbs_test_crons'][ $hook ] );
		return 1;
	}
}
if ( ! function_exists( 'current_time' ) ) {
	function current_time( string $type, int|bool $gmt = 0 ): string|int {
		unset( $gmt );
		return 'timestamp' === $type ? time() : gmdate( 'Y-m-d H:i:s' );
	}
}
if ( ! function_exists( 'home_url' ) ) {
	function home_url( string $path = '/' ): string {
		return 'https://example.com' . ( '/' === ( $path[0] ?? '' ) ? $path : '/' . $path );
	}
}
if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
	function wp_add_privacy_policy_content( string $plugin_name, string $policy_text ): void {
		$GLOBALS['mlbs_test_privacy_policy'][ $plugin_name ] = $policy_text;
	}
}
if ( ! function_exists( 'get_user_by' ) ) {
	function get_user_by( string $field, string|int $value ): mixed {
		return $GLOBALS['mlbs_test_users_by_email'][ (string) $value ] ?? false;
	}
}
if ( ! function_exists( 'get_current_user_id' ) ) {
	function get_current_user_id(): int {
		return (int) ( $GLOBALS['mlbs_test_current_user_id'] ?? 0 );
	}
}

final class ZAuditComplianceAndHardeningTest {

	private function assertTrue( bool $cond, string $msg ): void {
		if ( ! $cond ) {
			throw new \RuntimeException( $msg );
		}
	}

	public function test_pro_guideline_8_updater_hooks_and_headers_removed(): void {
		$pro_dir      = dirname( ABSPATH ) . '/multibasa-pro/';
		$main_hdr     = (string) file_get_contents( $pro_dir . 'multibasa-pro.php' );
		$updater_src  = (string) file_get_contents( $pro_dir . 'src/SelfHostedUpdater.php' );
		$bootstrap    = (string) file_get_contents( $pro_dir . 'src/Bootstrap.php' );
		$license_jsx  = (string) file_get_contents( $pro_dir . 'assets/src/LicenseTab.jsx' );
		$pro_build_js = (string) file_get_contents( $pro_dir . 'assets/build/index.js' );

		$this->assertTrue( ! str_contains( $main_hdr, 'Update URI:' ), 'Pro header must not declare Update URI.' );
		$this->assertTrue( ! str_contains( $bootstrap, '$this->updater->register_hooks()' ), 'Pro Bootstrap must not register native WP auto-updater hooks.' );
		foreach ( array( 'update_plugins_multibasa.com', 'pre_set_site_transient_update_plugins', 'plugins_api', "'package'", "'download_link'" ) as $token ) {
			$this->assertTrue(
				! str_contains( $updater_src, $token ) || str_contains( $updater_src, 'NEVER injects' ),
				"Pro updater source must not hook/inject {$token}"
			);
		}
		$this->assertTrue( ! str_contains( $updater_src, "add_filter(" ), 'SelfHostedUpdater must register zero add_filter updater hooks.' );
		$this->assertTrue( ! str_contains( $license_jsx, '1-click updates' ), 'LicenseTab JSX must not advertise 1-click updates.' );
		$this->assertTrue( ! str_contains( $pro_build_js, '1-click updates' ), 'Compiled Pro JS bundle must be rebuilt without 1-click updates text.' );

		$updater = new SelfHostedUpdater( new LicenseClient( new Crypto(), 'https://multibasa.com', 'multibasa-pro', '1.0.0' ) );
		$updater->register_hooks();
		$this->assertTrue( false === has_filter( 'update_plugins_multibasa.com' ), 'update_plugins_multibasa.com filter must not be hooked.' );
		$this->assertTrue( false === has_filter( 'pre_set_site_transient_update_plugins' ), 'pre_set_site_transient_update_plugins must not be hooked.' );
		$this->assertTrue( false === has_filter( 'plugins_api' ), 'plugins_api must not be hooked.' );
	}

	public function test_crypto_failure_detection_and_rejection(): void {
		$crypto = new Crypto();
		$this->assertTrue( '' === $crypto->decrypt( 'v2:gcm:' . base64_encode( str_repeat( 'a', 40 ) ) ), 'Unknown version prefix must fail closed.' );
		$this->assertTrue( '' === $crypto->decrypt( 'v1:gcm:%%%bad-base64%%%' ), 'Invalid base64 GCM payload must return empty.' );
		$this->assertTrue( '' === $crypto->decrypt( 'v1:gcm:' . base64_encode( str_repeat( 'x', 20 ) ) ), 'Truncated GCM payload (<29B) must return empty.' );
		$this->assertTrue( '' === $crypto->decrypt( 'v1:cbc:' . base64_encode( str_repeat( 'y', 30 ) ) ), 'Truncated CBC payload (<49B) must return empty.' );

		// Craft valid CBC structure with flipped HMAC -> must fail HMAC verification before decrypting.
		$iv_mac_cipher = random_bytes( 16 ) . str_repeat( "\x00", 32 ) . random_bytes( 16 );
		$this->assertTrue( '' === $crypto->decrypt( 'v1:cbc:' . base64_encode( $iv_mac_cipher ) ), 'Invalid CBC HMAC must fail closed.' );

		$orig_keys = $GLOBALS['mlbs_test_options'][ Crypto::KEYS_OPTION ] ?? null;
		$GLOBALS['mlbs_test_options'][ Crypto::KEYS_OPTION ] = array(
			'gemini' => $crypto->encrypt( 'AIzaSy-Valid-Unit-Key-123456' ),
			'deepl'  => 'v1:gcm:' . base64_encode( str_repeat( "\x11", 40 ) ), // Corrupt / old-salt ciphertext.
		);

		$status = $crypto->get_masked_status();
		$this->assertTrue( true === $status['gemini']['has_key'] && false === $status['gemini']['decrypt_failed'], 'Valid Gemini key should decrypt cleanly.' );
		$this->assertTrue( false === $status['deepl']['has_key'] && true === $status['deepl']['decrypt_failed'], 'Unreadable DeepL ciphertext must set decrypt_failed = true.' );
		$this->assertTrue( array( 'deepl' ) === $crypto->get_decryption_failed_providers(), 'Failed decrypt providers list mismatch.' );

		if ( null === $orig_keys ) {
			unset( $GLOBALS['mlbs_test_options'][ Crypto::KEYS_OPTION ] );
		} else {
			$GLOBALS['mlbs_test_options'][ Crypto::KEYS_OPTION ] = $orig_keys;
		}
	}

	public function test_telemetry_opt_out_pending_deletion_and_retry(): void {
		$orig_opts  = $GLOBALS['mlbs_test_options'] ?? array();
		$orig_crons = $GLOBALS['mlbs_test_crons'] ?? array();
		$orig_http  = $GLOBALS['mlbs_test_http_post'] ?? null;
		$GLOBALS['mlbs_test_options'] = array();
		$GLOBALS['mlbs_test_crons']   = array();

		$calls = array();
		$next_code = 200;
		$GLOBALS['mlbs_test_http_post'] = static function ( string $url, array $args ) use ( &$calls, &$next_code ): array {
			$calls[] = array( 'url' => $url, 'body' => json_decode( (string) ( $args['body'] ?? '{}' ), true ) );
			return array( 'response' => array( 'code' => $next_code ) );
		};

		$settings  = new Settings();
		$telemetry = new TelemetryClient( $settings, 'https://multibasa.com' );

		// Default off -> zero outbound requests.
		$this->assertTrue( false === $telemetry->send_ping(), 'Default opt-out state must block send_ping.' );
		$this->assertTrue( 0 === count( $calls ), 'Zero outbound calls permitted when opted out.' );

		// Explicit opt-in -> active ping sent and cron scheduled.
		$settings->update( array( 'telemetry_opt_in' => true ) );
		$telemetry->on_opt_in_changed( false, true );
		$this->assertTrue( 1 === count( $calls ) && str_ends_with( $calls[0]['url'], '/api/v1/telemetry/ping' ), 'Opt-in must send initial ping.' );
		$this->assertTrue( ! empty( $GLOBALS['mlbs_test_crons'][ TelemetryClient::CRON_HOOK ] ), 'Weekly telemetry cron should be scheduled on opt-in.' );

		// Opt-out while server fails (500) -> pending_deletion stays true, weekly cron cleared, retry scheduled, no pings allowed.
		$next_code = 500;
		$settings->update( array( 'telemetry_opt_in' => false ) );
		$telemetry->on_opt_in_changed( true, false );
		$this->assertTrue( true === $telemetry->has_pending_deletion(), 'Failed opt-out must preserve pending_deletion = true.' );
		$this->assertTrue( empty( $GLOBALS['mlbs_test_crons'][ TelemetryClient::CRON_HOOK ] ), 'Weekly ping cron must be unscheduled on opt-out.' );
		$this->assertTrue( ! empty( $GLOBALS['mlbs_test_crons'][ TelemetryClient::OPT_OUT_RETRY_HOOK ] ), 'Opt-out retry event must be scheduled on failure.' );

		$count_before_cron = count( $calls );
		$telemetry->handle_weekly_cron();
		$this->assertTrue( $count_before_cron === count( $calls ), 'Weekly cron must not ping while opted out / pending deletion.' );

		// Server recovers -> retry_pending_opt_out completes deletion and removes STATE_OPTION.
		$next_code = 200;
		$this->assertTrue( true === $telemetry->retry_pending_opt_out(), 'Retry must succeed when remote returns 200.' );
		$this->assertTrue( false === $telemetry->has_pending_deletion(), 'pending_deletion must clear after HTTP 2xx opt-out ack.' );
		$this->assertTrue( ! isset( $GLOBALS['mlbs_test_options'][ TelemetryClient::STATE_OPTION ] ), 'STATE_OPTION must be deleted after confirmed opt-out.' );

		$GLOBALS['mlbs_test_options']   = $orig_opts;
		$GLOBALS['mlbs_test_crons']     = $orig_crons;
		$GLOBALS['mlbs_test_http_post'] = $orig_http;
	}

	public function test_privacy_policy_and_author_bio_exporter_eraser(): void {
		$orig_wpdb = $GLOBALS['wpdb'] ?? null;
		if ( ! class_exists( 'WP_User' ) ) {
			eval( 'class WP_User { public int $ID = 0; public function __construct(int $id = 0) { $this->ID = $id; } }' );
		}
		$user = new \WP_User( 42 );
		$GLOBALS['mlbs_test_users_by_email']['author@example.com'] = $user;

		$rows_store = array(
			array(
				'id'              => 9,
				'field_key'       => 'description',
				'source_locale'   => 'id_ID',
				'target_locale'   => 'en_US',
				'source_text'     => 'Penulis senior',
				'translated_text' => 'Senior writer',
				'updated_at'      => '2026-12-06 00:00:00',
			),
		);

		$GLOBALS['wpdb'] = new class( $rows_store ) {
			public string $prefix = 'wp_';
			private array $rows;
			public function __construct( array &$rows ) {
				$this->rows = &$rows;
			}
			public function prepare( string $query, mixed ...$args ): string {
				return $query;
			}
			public function get_results( string $query, mixed $output = ARRAY_A ): array {
				unset( $query, $output );
				return $this->rows;
			}
			public function delete( string $table, array $where, mixed $format = null ): int {
				unset( $table, $format );
				if ( 'user' === ( $where['object_type'] ?? '' ) && 42 === (int) ( $where['object_id'] ?? 0 ) ) {
					$n          = count( $this->rows );
					$this->rows = array();
					return $n;
				}
				return 0;
			}
		};

		$privacy = new Privacy( new TranslationRepo() );
		$privacy->register_hooks();
		$privacy->register_privacy_policy_content();

		$policy = (string) ( $GLOBALS['mlbs_test_privacy_policy']['MultiBasa'] ?? '' );
		$this->assertTrue( str_contains( $policy, 'AES-256-GCM' ) && str_contains( $policy, 'multibasa.com' ), 'Free Privacy Policy guide content missing disclosures.' );

		$exporters = $privacy->register_data_exporter( array() );
		$erasers   = $privacy->register_data_eraser( array() );
		$this->assertTrue( isset( $exporters['multibasa-author-translations'], $erasers['multibasa-author-translations'] ), 'Exporter & eraser keys must be registered.' );

		$exported = $privacy->export_personal_data( 'author@example.com', 1 );
		$this->assertTrue( 1 === count( $exported['data'] ) && true === $exported['done'], 'Exporter must return genuine author biography rows.' );
		$empty_exp = $privacy->export_personal_data( 'nobody@example.com', 1 );
		$this->assertTrue( array() === $empty_exp['data'] && true === $empty_exp['done'], 'Missing user must export empty array (no fake items).' );

		$erased = $privacy->erase_personal_data( 'author@example.com', 1 );
		$this->assertTrue( true === $erased['items_removed'] && false === $erased['items_retained'], 'Eraser must delete matching user rows.' );
		$erased_again = $privacy->erase_personal_data( 'author@example.com', 1 );
		$this->assertTrue( false === $erased_again['items_removed'], 'Second erase call must report zero removed rows.' );

		unset( $GLOBALS['mlbs_test_users_by_email']['author@example.com'] );
		$GLOBALS['wpdb'] = $orig_wpdb;
	}

	public function test_rest_visual_url_and_analytics_inline_json_escaping(): void {
		$bad_urls = array(
			'javascript:alert(1)',
			'vbscript:msgbox(1)',
			'data:text/html,<script>alert(1)</script>',
			'file:///etc/passwd',
			'https://site.test/a" onmouseover=alert(1)',
			"https://site.test/a'onerror=alert(1)",
			'https://site.test/a`alert(1)`',
			'https://site.test/a<script>',
			'https://site.test/%0Ajavascript:alert(1)',
			'https://site.test/path\\evil',
		);
		foreach ( $bad_urls as $bad ) {
			$this->assertTrue( '' === OutputFilter::validate_rest_visual_url( $bad, false ), "Unsafe REST URL was not rejected: {$bad}" );
		}
		$this->assertTrue( '' === OutputFilter::validate_rest_visual_url( 'mailto:test@example.com', true ), 'Image-only REST URL must reject mailto:.' );
		$this->assertTrue( 'mailto:test@example.com' === OutputFilter::validate_rest_visual_url( 'mailto:test@example.com', false ), 'Link REST URL should accept mailto:.' );
		$this->assertTrue( 'https://example.com/hero.webp?v=2' === OutputFilter::validate_rest_visual_url( 'https://example.com/hero.webp?v=2', true ), 'Valid HTTPS image URL should pass.' );

		$tracker_src = (string) file_get_contents( dirname( ABSPATH ) . '/multibasa-pro/src/Frontend/AnalyticsTracker.php' );
		$this->assertTrue(
			str_contains( $tracker_src, 'JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT' ),
			'AnalyticsTracker inline config must use full JSON_HEX_* bitmask.'
		);
		$encoded = (string) wp_json_encode(
			array( 'pageTitle' => '</script><script>alert("xss")</script>' ),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);
		$this->assertTrue( ! str_contains( $encoded, '</script>' ) && ! str_contains( $encoded, '<script>' ), 'JSON_HEX_TAG must neutralize closing script tag.' );
	}

	public function test_gettext_all_12_xss_payloads_neutralized(): void {
		$payloads = array(
			'<?php system("id"); ?>ok',
			'<?= 7 * 7 ?>ok',
			'<script>alert(1)</script>Hello',
			'<ScRiPt>alert(2)</ScRiPt>Hello',
			'<img src=x onerror=alert(3)>',
			'<svg onload=alert(4)>x</svg>',
			'<a href="javascript:alert(5)">click</a>',
			'<a href="vbscript:msgbox(1)">click</a>',
			'<a href="data:text/html,<script>alert(6)</script>">click</a>',
			'<a href="https://example.com" style="background:url(javascript:alert(7))">link</a>',
			'<iframe srcdoc="<script>alert(8)</script>"></iframe>',
			'<style>body{background:url(evil)}</style><strong onclick="alert(9)">bold</strong>',
		);

		$entries = array();
		foreach ( $payloads as $idx => $p ) {
			// Alternate plain-text source and HTML source reference to cover both sanitization branches.
			$src = 0 === ( $idx % 2 ) ? "Plain {$idx}" : "<b>HTML {$idx}</b>";
			$entries[] = array(
				'original'    => $src,
				'translation' => $p,
			);
		}

		$clean = GettextTranslator::sanitize_gettext_entries( $entries );
		$this->assertTrue( count( $payloads ) === count( $clean ), 'Sanitizer returned unexpected entry count.' );

		foreach ( $clean as $idx => $row ) {
			$tr = (string) ( $row['translation'] ?? '' );
			foreach ( array( '<?php', '<?=', '<script', '</script>', '<svg', '<iframe', '<style', 'onerror=', 'onload=', 'onclick=', 'javascript:', 'vbscript:', 'data:text/html' ) as $banned ) {
				$this->assertTrue( false === stripos( $tr, $banned ), "Gettext sanitizer leaked '{$banned}' at index {$idx}: {$tr}" );
			}
		}
	}

	public function test_pro_queue_item_revalidation_and_job_ownership(): void {
		$pro_dir    = dirname( ABSPATH ) . '/multibasa-pro/';
		$schema_src = (string) file_get_contents( $pro_dir . 'src/Database/ProSchema.php' );
		$rest_src   = (string) file_get_contents( $pro_dir . 'src/Admin/ProRestController.php' );
		$uninst_src = (string) file_get_contents( $pro_dir . 'uninstall.php' );

		$this->assertTrue( str_contains( $schema_src, 'created_by BIGINT UNSIGNED NOT NULL DEFAULT 0' ), 'ProSchema must define created_by column.' );
		$this->assertTrue( str_contains( $rest_src, 'can_access_job' ) && str_contains( $rest_src, 'can_retry_job' ), 'ProRestController must enforce owner-isolated job callbacks.' );
		$this->assertTrue( str_contains( $rest_src, "elseif ( 'archives' === \$job_type )" ) && str_contains( $rest_src, 'is_post_type_viewable( $pto )' ), 'ProRestController must validate archive job slugs.' );
		$this->assertTrue( ! str_contains( $uninst_src, 'DROP TABLE IF EXISTS {$table}' ), 'Pro uninstall must use $wpdb->prepare(%i).' );
		$this->assertTrue( str_contains( $uninst_src, 'DROP TABLE IF EXISTS %i' ), 'Pro uninstall must use %i placeholder.' );

		$orig_wpdb = $GLOBALS['wpdb'] ?? null;
		$orig_uid  = $GLOBALS['mlbs_test_current_user_id'] ?? 0;
		$GLOBALS['mlbs_test_current_user_id'] = 77;

		$jobs_db = array();
		$GLOBALS['wpdb'] = new class( $jobs_db ) {
			public string $prefix = 'wp_';
			public int $insert_id = 0;
			private array $jobs;
			public function __construct( array &$jobs ) {
				$this->jobs = &$jobs;
			}
			public function prepare( string $query, mixed ...$args ): string {
				if ( str_contains( $query, 'WHERE id = %d' ) && isset( $args[1] ) ) {
					return 'FIND:' . (int) $args[1];
				}
				return $query;
			}
			public function insert( string $table, array $data, mixed $format = null ): int {
				unset( $table, $format );
				$this->insert_id         = count( $this->jobs ) + 1;
				$data['id']              = $this->insert_id;
				$this->jobs[ $data['id'] ] = $data;
				return 1;
			}
			public function get_row( string $query, mixed $output = ARRAY_A ): ?array {
				unset( $output );
				if ( str_starts_with( $query, 'FIND:' ) ) {
					$id = (int) substr( $query, 5 );
					return $this->jobs[ $id ] ?? null;
				}
				return null;
			}
			public function update( string $table, array $data, array $where, mixed $f1 = null, mixed $f2 = null ): int {
				unset( $table, $f1, $f2 );
				$id = (int) ( $where['id'] ?? 0 );
				if ( isset( $this->jobs[ $id ] ) ) {
					foreach ( $data as $k => $v ) {
						$this->jobs[ $id ][ $k ] = $v;
					}
					return 1;
				}
				return 0;
			}
		};

		$worker = new QueueWorker( new JobRepo() );
		$ran    = array();
		$worker->register_handler(
			'posts',
			static function ( mixed $item ) use ( &$ran ): void {
				$ran[] = (int) $item;
			}
		);
		$worker->set_item_validator(
			static function ( string $type, mixed $item, int $owner ): bool|string {
				// Item 101 remains valid for creator 77; Item 202 became trashed/private mid-queue!
				return 'posts' === $type && 77 === $owner && 101 === (int) $item
					? true
					: 'Konten tidak lagi tersedia untuk pemilik job.';
			}
		);

		$job_id = $worker->enqueue( 'posts', 'en_US', array( 101, 202 ), array( 'batch_size' => 10 ) );
		$this->assertTrue( 1 === $job_id && 77 === (int) ( $jobs_db[1]['created_by'] ?? 0 ), 'Queued job must record created_by owner.' );

		$res = $worker->tick( $job_id, 10 );
		$this->assertTrue( array( 101 ) === $ran, 'Only validated item 101 should execute; item 202 must be skipped.' );
		$this->assertTrue( 1 === (int) ( $res['job']['processed_items'] ?? 0 ), 'processed_items should equal 1.' );
		$this->assertTrue( 1 === (int) ( $res['job']['failed_items'] ?? 0 ), 'Skipped unauthorized item 202 must increment failed_items.' );
		$this->assertTrue( 'completed' === (string) ( $res['job']['status'] ?? '' ), 'Job should complete cleanly after handling both items.' );

		$GLOBALS['mlbs_test_current_user_id'] = $orig_uid;
		$GLOBALS['wpdb']                      = $orig_wpdb;
	}

	public function test_iframe_sandbox_preserves_other_attributes_and_single_quotes(): void {
		$ref_open = new \ReflectionMethod( \MultiBasa\Frontend\OutputFilter::class, 'sanitize_iframe_open_tag' );
		if ( PHP_VERSION_ID < 80100 ) {
			$ref_open->setAccessible( true );
		}
		$out_title = (string) $ref_open->invoke( null, ' src="https://www.youtube.com/embed/xyz987" title="Code sandbox preview"' );
		$this->assertTrue( str_contains( $out_title, 'Code sandbox preview' ), 'Attribute values containing the word sandbox must remain intact.' );
		$this->assertTrue( str_contains( $out_title, 'sandbox="allow-scripts allow-popups allow-forms"' ), 'Missing sandbox attribute must default to allow-scripts allow-popups allow-forms even when title mentions sandbox.' );

		$ref = new \ReflectionMethod( \MultiBasa\Frontend\OutputFilter::class, 'enforce_iframe_sandbox_attribute' );
		if ( PHP_VERSION_ID < 80100 ) {
			$ref->setAccessible( true );
		}
		$parsed = (string) $ref->invoke( null, " src='https://www.youtube.com/embed/xyz987' title='Code sandbox preview' sandbox='allow-scripts allow-same-origin'" );
		$this->assertTrue( str_contains( $parsed, "title='Code sandbox preview'" ), 'Fallback tokenizer must preserve single-quoted title containing sandbox.' );
		$this->assertTrue( str_contains( $parsed, 'sandbox="allow-scripts"' ) && ! str_contains( $parsed, 'allow-same-origin' ), 'Fallback tokenizer must strip allow-same-origin from single-quoted sandbox when allow-scripts is present.' );
	}

	public function test_telemetry_safe_http_css_scoping_and_guideline8_copy(): void {
		$telemetry  = (string) file_get_contents( ABSPATH . 'src/Core/TelemetryClient.php' );
		$foundation = (string) file_get_contents( ABSPATH . 'assets/src/admin/components/arc/foundation.css' );
		$readme     = (string) file_get_contents( ABSPATH . 'readme.txt' );

		$this->assertTrue( ! file_exists( ABSPATH . 'assets/src/admin/tabs/UpgradeTab.jsx' ), 'UpgradeTab.jsx must be absent from Free plugin.' );
		$this->assertTrue( ! str_contains( $telemetry, 'wp_remote_post(' ) && str_contains( $telemetry, 'wp_safe_remote_post(' ), 'TelemetryClient must exclusively use wp_safe_remote_post().' );
		$this->assertTrue( 0 === preg_match( '/^\s*:root\b/m', $foundation ), 'foundation.css must scope design tokens to .mlbs-admin rather than :root.' );

		foreach ( array( '1-click update', '1-Click Update', 'pembaruan 1-klik', 'Pembaruan 1-Klik', 'white-label/updates' ) as $forbidden ) {
			$this->assertTrue( false === stripos( $readme, $forbidden ), "readme.txt must not contain '{$forbidden}'." );
		}
	}

	public function test_selective_catalog_locale_extraction_counts_and_deletion(): void {
		$orig_uploads = $GLOBALS['mlbs_test_uploads'] ?? '';
		$tmp_uploads  = sys_get_temp_dir() . '/mlbs-sel-purge-' . bin2hex( random_bytes( 4 ) );
		mkdir( $tmp_uploads . '/multibasa/languages', 0755, true );
		$GLOBALS['mlbs_test_uploads'] = $tmp_uploads;

		try {
			$storage = new \MultiBasa\Core\LanguageStorage();
			$known   = array_keys( \MultiBasa\Core\Settings::locale_catalog() );

			$this->assertTrue( 'en_US' === $storage->extract_catalog_locale( 'woocommerce-en_US.mo', $known ), 'Must resolve en_US from woocommerce-en_US.mo.' );
			$this->assertTrue( 'ja' === $storage->extract_catalog_locale( 'my-en-plugin-ja.po', $known ), 'Must resolve trailing ja rather than mid-slug en.' );
			$this->assertTrue( 'id_ID' === $storage->extract_catalog_locale( 'default-id_ID.json', $known ), 'Must resolve id_ID from default-id_ID.json.' );
			$this->assertTrue( 'ar' === $storage->extract_catalog_locale( 'astra-ar-0123456789abcdef0123456789abcdef.json', $known ), 'Must strip 32-hex Jed script hash before resolving ar.' );
			$this->assertTrue( 'es_MX' === $storage->extract_catalog_locale( 'shop-es_MX.po', $known ), 'Must resolve regional fallback es_MX.' );
			$this->assertTrue( '' === $storage->extract_catalog_locale( '.htaccess', $known ), 'Protection marker .htaccess must never match as a catalog.' );
			$this->assertTrue( '' === $storage->extract_catalog_locale( 'index.php', $known ), 'Protection marker index.php must never match as a catalog.' );

			$lang_dir = $tmp_uploads . '/multibasa/languages';
			$seed_files = array(
				'.htaccess'            => "Deny from all\n",
				'web.config'           => "<configuration/>\n",
				'index.php'            => "<?php // Silence.\n",
				'index.html'           => "<!doctype html><title></title>\n",
				'woocommerce-en_US.po' => "msgid \"Shop\"\nmsgstr \"Shop\"\n",
				'woocommerce-en_US.mo' => 'MO',
				'woocommerce-en_US.json' => '{}',
				'woocommerce-en_GB.mo' => 'MO',
				'astra-ja.po'          => "msgid \"Home\"\nmsgstr \"ホーム\"\n",
				'astra-ja.mo'          => 'MO',
				'astra-fr_FR.po'       => "msgid \"Home\"\nmsgstr \"Accueil\"\n",
				'astra-fr_FR.mo'       => 'MO',
			);
			foreach ( $seed_files as $fname => $body ) {
				file_put_contents( $lang_dir . '/' . $fname, $body );
			}

			$counts_before = $storage->count_catalogs_by_locale( $known );
			$this->assertTrue( 3 === ( $counts_before['en_US'] ?? 0 ), 'Expected 3 en_US catalog files before purge.' );
			$this->assertTrue( 1 === ( $counts_before['en_GB'] ?? 0 ), 'Expected 1 en_GB catalog file before purge.' );
			$this->assertTrue( 2 === ( $counts_before['ja'] ?? 0 ), 'Expected 2 ja catalog files before purge.' );
			$this->assertTrue( 2 === ( $counts_before['fr_FR'] ?? 0 ), 'Expected 2 fr_FR catalog files before purge.' );

			$deleted = $storage->delete_catalogs_for_locales( array( 'en_US', 'ja' ) );
			$this->assertTrue( 5 === $deleted, "Expected 5 deleted catalog files for en_US + ja, got {$deleted}." );

			$counts_after = $storage->count_catalogs_by_locale( $known );
			$this->assertTrue( 0 === ( $counts_after['en_US'] ?? 0 ) && 0 === ( $counts_after['ja'] ?? 0 ), 'en_US and ja catalog files must be deleted.' );
			$this->assertTrue( 1 === ( $counts_after['en_GB'] ?? 0 ) && 2 === ( $counts_after['fr_FR'] ?? 0 ), 'en_GB and fr_FR catalog files must remain untouched.' );

			foreach ( array( '.htaccess', 'web.config', 'index.php', 'index.html', 'woocommerce-en_GB.mo', 'astra-fr_FR.po', 'astra-fr_FR.mo' ) as $keep ) {
				$this->assertTrue( file_exists( $lang_dir . '/' . $keep ), "Expected preserved file missing after selective purge: {$keep}" );
			}
		} finally {
			$GLOBALS['mlbs_test_uploads'] = $orig_uploads;
			if ( isset( $GLOBALS['wp_filesystem'] ) && method_exists( $GLOBALS['wp_filesystem'], 'rmdir' ) ) {
				$GLOBALS['wp_filesystem']->rmdir( $tmp_uploads, true );
			}
		}
	}

	public function test_wporg_final_audit_invariants(): void {
		$php_roots = array( ABSPATH . 'src', ABSPATH . 'assets/src/blocks' );
		foreach ( $php_roots as $root ) {
			$it = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $it as $file ) {
				if ( ! $file->isFile() || 'php' !== strtolower( $file->getExtension() ) ) {
					continue;
				}
				$path = $file->getPathname();
				$code = (string) file_get_contents( $path );
				$this->assertTrue( ! str_contains( $code, 'wp_localize_script(' ), "wp_localize_script must not appear in {$path}; use wp_add_inline_script." );
				$this->assertTrue( ! str_contains( $code, 'OutputNotEscaped' ), "OutputNotEscaped phpcs suppression must not appear in {$path}." );
				$this->assertTrue( ! str_contains( $code, 'wp_download_language_pack(' ), "wp_download_language_pack must not appear in {$path}." );
				$this->assertTrue( 0 === preg_match( '/\binclude\s+\$/', $code ), "Dynamic PHP include must not appear in {$path}." );
			}
		}

		$gettext_src = (string) file_get_contents( ABSPATH . 'src/Integrations/GettextTranslator.php' );
		$this->assertTrue( str_contains( $gettext_src, 'WP_Translation_File::create' ), 'GettextTranslator must parse .l10n.php via WP_Translation_File::create.' );
		$this->assertTrue( str_contains( $gettext_src, 'downloads.wordpress.org' ), 'GettextTranslator must pin language pack downloads to downloads.wordpress.org.' );

		// Jed JSON compiler must hex-encode < and > so </script> never appears raw.
		$compiler = new \MultiBasa\Integrations\MoCompiler();
		$raw_json = $compiler->compile_jed_json(
			array(
				array(
					'original'    => 'Click </script><script>alert(1)</script>',
					'translation' => 'Klik </script><script>alert(2)</script>',
				),
			),
			'testdom',
			'id_ID'
		);
		$this->assertTrue( '' !== $raw_json && ! str_contains( strtolower( $raw_json ), '</script>' ), 'Jed JSON catalog must hex-encode </script> tags.' );

		// Iframe sandbox attribute must drop sandbox-escaping tokens.
		$ref = new \ReflectionMethod( \MultiBasa\Frontend\OutputFilter::class, 'enforce_iframe_sandbox_attribute' );
		if ( PHP_VERSION_ID < 80100 ) {
			$ref->setAccessible( true );
		}
		$escaped_test = (string) $ref->invoke( null, ' src="https://www.youtube.com/embed/xyz987" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox allow-top-navigation-by-user-activation"' );
		$this->assertTrue( ! str_contains( $escaped_test, 'allow-popups-to-escape-sandbox' ), 'Iframe sandbox must strip allow-popups-to-escape-sandbox.' );
		$this->assertTrue( ! str_contains( $escaped_test, 'allow-top-navigation-by-user-activation' ), 'Iframe sandbox must strip allow-top-navigation-by-user-activation.' );
	}
}
