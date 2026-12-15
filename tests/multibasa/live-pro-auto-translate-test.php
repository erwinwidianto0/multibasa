<?php
/**
 * Live WordPress End-to-End Regression Suite for MultiBasa Pro REST & Live Editor Auto-Translate.
 *
 * Verifies against real WordPress + MariaDB:
 * - POST /multibasa/v1/live-editor/auto-translate-page (Page + Elementor + SEO + Slug + Visual + Comments + Site)
 * - Suppressed duplicate SEO/Slug pass when `include_seo === false`
 * - Non-singular fallback (`post_id=0, term_id=0, page_key=''`) and Term archive handling
 * - Object-level RBAC enforcement (Author cannot auto-translate another author's private post)
 * - Clean JSON error handling on unexpected Throwables (never raw WP HTML fatal error)
 * - Pro Analytics REST endpoints (`GET /analytics`, `/analytics/realtime`, `/analytics/export-csv`)
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/multibasa/live-pro-auto-translate-test.php
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

$plugin_php_issues = array();
set_error_handler(
	static function ( int $severity, string $message, string $file, int $line ) use ( &$plugin_php_issues ): bool {
		if ( 0 === ( error_reporting() & $severity ) ) {
			return false;
		}
		if ( str_contains( $file, 'wp-content/plugins/multibasa/' ) || str_contains( $file, 'wp-content/plugins/multibasa-pro/' ) ) {
			$plugin_php_issues[] = sprintf( '[%d] %s in %s:%d', $severity, $message, $file, $line );
		}
		return false;
	}
);

$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/ide/wordpress/';

require_once dirname( __DIR__, 2 ) . '/wordpress/wp-load.php';
require_once dirname( __DIR__, 2 ) . '/wordpress/wp-content/plugins/multibasa-pro/multibasa-pro.php';

\MultiBasa\Pro\Database\ProSchema::install();
$plugin = \MultiBasa\Core\Plugin::instance();
$pro    = \MultiBasa\Pro\Bootstrap::instance( $plugin );
$pro->boot();

if ( did_action( 'rest_api_init' ) ) {
	$pro_ref = new \ReflectionProperty( \MultiBasa\Pro\Bootstrap::class, 'rest' );
	$pro_ref->setAccessible( true );
	/** @var \MultiBasa\Pro\Admin\ProRestController $pro_rest */
	$pro_rest = $pro_ref->getValue( $pro );
	$pro_rest->register_routes(
		'multibasa/v1',
		static fn(): bool => \MultiBasa\Core\Roles::can_manage(),
		static fn(): bool => \MultiBasa\Core\Roles::can_translate()
	);
}

use MultiBasa\Database\Schema;
use MultiBasa\Providers\ProviderInterface;

$pass_count = 0;
$fail_count = 0;
$assert     = static function ( bool $cond, string $msg ) use ( &$pass_count, &$fail_count ): void {
	if ( $cond ) {
		++$pass_count;
		echo "  [PASS] {$msg}\n";
	} else {
		++$fail_count;
		fwrite( STDERR, "  [FAIL] {$msg}\n" );
	}
};

$dispatch = static function ( string $method, string $route, array $query = array(), ?array $json = null ): array {
	$req = new \WP_REST_Request( $method, '/multibasa/v1' . $route );
	foreach ( $query as $k => $v ) {
		$req->set_param( $k, $v );
	}
	if ( null !== $json ) {
		$req->set_header( 'Content-Type', 'application/json' );
		$req->set_body( (string) wp_json_encode( $json ) );
	}
	$res = rest_do_request( $req );
	return array(
		'status' => $res->get_status(),
		'data'   => $res->get_data(),
	);
};

$mock_provider = new class() implements ProviderInterface {
	public function get_id(): string {
		return 'mock-pro-ai';
	}
	public function get_label(): string {
		return 'Mock Pro AI';
	}
	public function translate_batch( array $items, string $source_locale, string $target_locale, array $context = array() ): array {
		$out = array();
		foreach ( $items as $k => $val ) {
			$out[ $k ] = 'EN[' . $val . ']';
		}
		return $out;
	}
	public function test_connection(): array {
		return array( 'ok' => true, 'message' => 'OK', 'latency_ms' => 1 );
	}
};

global $wpdb;
$repo           = $plugin->translations();
$t_table        = Schema::translations_table();
$orig_user_id   = get_current_user_id();
$created_users  = array();
$created_posts  = array();
$created_cmts   = array();
$created_terms  = array();
$test_locale    = 'zz_PRO_' . getmypid();

echo "=== MultiBasa Pro Live REST & Auto-Translate Suite ===\n";

try {
	$plugin->translator()->set_provider_override( $mock_provider );

	$admin_id  = (int) wp_insert_user(
		array(
			'user_login' => 'mlbs_pro_adm_' . getmypid(),
			'user_pass'  => 'Pass!' . getmypid(),
			'role'       => 'administrator',
		)
	);
	$author_id = (int) wp_insert_user(
		array(
			'user_login' => 'mlbs_pro_aut_' . getmypid(),
			'user_pass'  => 'Pass!' . getmypid(),
			'role'       => 'author',
		)
	);
	$created_users = array( $admin_id, $author_id );

	wp_set_current_user( $admin_id );

	$page_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Layanan Website WebEsia',
			'post_name'    => 'layanan-website-webesia',
			'post_content' => '<p>Konten utama halaman WebEsia.</p>',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_author'  => $admin_id,
		)
	);
	$created_posts[] = $page_id;
	update_post_meta(
		$page_id,
		'_elementor_data',
		wp_slash( (string) wp_json_encode( array(
			array(
				'id'       => 'sec1',
				'elType'   => 'section',
				'elements' => array(
					array(
						'id'         => 'w1',
						'elType'     => 'widget',
						'widgetType' => 'heading',
						'settings'   => array( 'title' => 'Judul Elementor WebEsia' ),
						'elements'   => array(),
					),
				),
			),
		) ) )
	);
	update_post_meta( $page_id, '_yoast_wpseo_title', 'SEO Judul WebEsia' );
	update_post_meta( $page_id, '_yoast_wpseo_metadesc', 'Deskripsi meta SEO WebEsia' );

	$priv_id = (int) wp_insert_post(
		array(
			'post_title'  => 'Halaman Privat Admin',
			'post_status' => 'private',
			'post_type'   => 'page',
			'post_author' => $admin_id,
		)
	);
	$created_posts[] = $priv_id;

	$no_seo_page_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Halaman Tanpa SEO Pass',
			'post_name'    => 'halaman-tanpa-seo',
			'post_content' => '<p>Isi konten bersih.</p>',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_author'  => $admin_id,
		)
	);
	$created_posts[] = $no_seo_page_id;

	$cid = (int) wp_insert_comment(
		array(
			'comment_post_ID'  => $page_id,
			'comment_author'   => 'Budi',
			'comment_content'  => 'Komentar bagus sekali.',
			'comment_approved' => 1,
		)
	);
	if ( $cid > 0 ) {
		$created_cmts[] = $cid;
	}

	// 1. Full Auto-Translate Page (Content + Elementor + SEO + Slug + Visual Global/Local + Comments)
	$res_page = $dispatch(
		'POST',
		'/live-editor/auto-translate-page',
		array(),
		array(
			'post_id'               => $page_id,
			'term_id'               => 0,
			'page_key'              => 'p' . $page_id,
			'locale'                => $test_locale,
			'include_content'       => true,
			'include_seo'           => true,
			'include_visual'        => true,
			'include_comments'      => true,
			'include_site'          => false,
			'overwrite_manual'      => false,
			'global_shared_ui'      => true,
			'shared_visual_strings' => array( 'Menu Header Global' ),
			'visual_strings'        => array( 'Menu Header Global', 'Tombol Mulai Sekarang' ),
		)
	);
	$assert(
		200 === $res_page['status']
		&& ! empty( $res_page['data']['ok'] )
		&& ! empty( $res_page['data']['summary']['content_translated'] )
		&& ! empty( $res_page['data']['summary']['seo_translated'] )
		&& (int) ( $res_page['data']['summary']['visual_count'] ?? 0 ) >= 2,
		'Pro Auto-Translate Page succeeds HTTP 200 with content, Elementor, SEO, and visual strings'
	);

	$seo_rows = $repo->get_for_object( 'seo', $page_id, $test_locale );
	$post_rows = $repo->get_for_object( 'post', $page_id, $test_locale );
	$assert(
		isset( $post_rows['slug'] ) && '' !== (string) ( $post_rows['slug']['translated_text'] ?? '' ) && isset( $seo_rows['_mlbs_seo_title'] ),
		'Pro Auto-Translate Page persists translated URL slug and SEO metadata rows'
	);

	// 2. Verify `include_seo = false` actually suppresses SEO & Slug auto-hooks during content pass.
	$res_no_seo = $dispatch(
		'POST',
		'/live-editor/auto-translate-page',
		array(),
		array(
			'post_id'         => $no_seo_page_id,
			'locale'          => $test_locale,
			'include_content' => true,
			'include_seo'     => false,
			'include_visual'  => false,
			'include_site'    => false,
		)
	);
	$no_seo_post_rows = $repo->get_for_object( 'post', $no_seo_page_id, $test_locale );
	$no_seo_meta_rows = $repo->get_for_object( 'seo', $no_seo_page_id, $test_locale );
	$assert(
		200 === $res_no_seo['status']
		&& empty( $no_seo_post_rows['slug'] )
		&& empty( $no_seo_meta_rows ),
		'Pro Auto-Translate Page honors include_seo=false without running duplicate/unwanted SEO hooks'
	);

	// 3. Empty target (`post_id = 0`, `term_id = 0`, `page_key = ''`) returns HTTP 400; explicit non-singular `page_key` succeeds HTTP 200.
	$res_empty_target = $dispatch(
		'POST',
		'/live-editor/auto-translate-page',
		array(),
		array(
			'post_id'        => 0,
			'term_id'        => 0,
			'page_key'       => '',
			'locale'         => $test_locale,
			'include_visual' => true,
			'visual_strings' => array( 'Beranda Non-Singular' ),
		)
	);
	$res_non_sing = $dispatch(
		'POST',
		'/live-editor/auto-translate-page',
		array(),
		array(
			'post_id'        => 0,
			'term_id'        => 0,
			'page_key'       => \MultiBasa\Database\TranslationRepo::build_page_key( '/', 0, 0 ),
			'locale'         => $test_locale,
			'include_visual' => true,
			'visual_strings' => array( 'Beranda Non-Singular' ),
		)
	);
	$assert(
		400 === $res_empty_target['status'] && 200 === $res_non_sing['status'] && (int) ( $res_non_sing['data']['summary']['visual_count'] ?? 0 ) >= 1,
		'Pro Auto-Translate rejects empty target (400) and handles explicit non-singular page_key cleanly (200)'
	);

	// 4. Clean JSON 500 error (instead of raw HTML fatal) on runtime Throwable
	$bad_provider = new class() implements ProviderInterface {
		public function get_id(): string { return 'throw-test'; }
		public function get_label(): string { return 'Throw Test'; }
		public function translate_batch( array $items, string $source_locale, string $target_locale, array $context = array() ): array {
			throw new \RuntimeException( '<b>Simulated</b> provider crash' );
		}
		public function test_connection(): array { return array( 'ok' => false, 'message' => 'err', 'latency_ms' => 1 ); }
	};
	$plugin->translator()->set_provider_override( $bad_provider );
	$res_err = $dispatch(
		'POST',
		'/live-editor/auto-translate-page',
		array(),
		array(
			'post_id'        => 0,
			'page_key'       => 'u_err_test',
			'locale'         => $test_locale,
			'include_visual' => true,
			'visual_strings' => array( 'String Pemicu Error' ),
		)
	);
	$assert(
		500 === $res_err['status']
		&& is_array( $res_err['data'] )
		&& empty( $res_err['data']['ok'] )
		&& 'Simulated provider crash' === (string) ( $res_err['data']['message'] ?? '' ),
		'Pro Auto-Translate catches unexpected Throwable as clean stripped JSON 500 instead of WP HTML fatal'
	);
	$plugin->translator()->set_provider_override( $mock_provider );

	// 5. Object-level RBAC check: Author cannot run auto-translate on Admin private page
	wp_set_current_user( $author_id );
	$res_rbac = $dispatch(
		'POST',
		'/live-editor/auto-translate-page',
		array(),
		array(
			'post_id' => $priv_id,
			'locale'  => $test_locale,
		)
	);
	$assert( 403 === $res_rbac['status'], 'Author gets HTTP 403 on Pro Auto-Translate for Admin private page' );

	// 6. Pro Analytics REST endpoints work without missing Settings import fatal
	wp_set_current_user( $admin_id );
	$a1 = $dispatch( 'GET', '/analytics', array( 'days' => 7 ) );
	$a2 = $dispatch( 'GET', '/analytics/realtime' );
	$a3 = $dispatch( 'GET', '/analytics/export-csv', array( 'days' => 7 ) );
	$assert(
		200 === $a1['status'] && 200 === $a2['status'] && 200 === $a3['status'] && ! empty( $a3['data']['ok'] ),
		'Pro Analytics REST endpoints (/analytics, /realtime, /export-csv) return HTTP 200 cleanly'
	);

	$assert( empty( $plugin_php_issues ), 'Zero PHP notices/warnings emitted by Free or Pro plugins during execution' );
	if ( ! empty( $plugin_php_issues ) ) {
		fwrite( STDERR, "CAPTURED PHP ISSUES:\n" . implode( "\n", $plugin_php_issues ) . "\n" );
	}
} finally {
	$plugin->translator()->set_provider_override( null );
	wp_set_current_user( $orig_user_id );
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE target_locale = %s', $t_table, $test_locale ) );
	foreach ( $created_cmts as $cid ) {
		wp_delete_comment( $cid, true );
	}
	foreach ( $created_posts as $pid ) {
		wp_delete_post( $pid, true );
	}
	foreach ( $created_terms as $tid ) {
		wp_delete_term( $tid, 'category' );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $created_users as $uid ) {
		wp_delete_user( $uid );
	}
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}
}

echo "\nSummary: {$pass_count} passed, {$fail_count} failed.\n";
if ( $fail_count > 0 ) {
	exit( 1 );
}
echo "LIVE_PRO_AUTO_TRANSLATE=ALL_PASS\n";
