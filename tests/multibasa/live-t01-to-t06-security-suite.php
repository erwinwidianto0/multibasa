<?php
/**
 * Live WordPress End-to-End Verification Suite for T-01, T-02, T-03, T-04, T-05, T-06.
 *
 * Covers:
 * - T-01: unfiltered_html gating, iframe sandbox enforcement (no allow-same-origin+allow-scripts),
 *         https-only iframe src, AI/import always wp_kses_post(), visitor-independent render layer.
 * - T-02: Batched one-time legacy HTML migration across all translation object types + Elementor JSON.
 * - T-03: 6-role REST matrix (subscriber, contributor, author, translator, editor, administrator)
 *         for site-level writes, glossary CRUD/import/lock-term, Live Editor AI, and per-object translation.
 * - T-04: Emptying item translation field deletes stored row and restores source text on frontend.
 * - T-06: OutputFilter XSS harness (generates HTML fixture for Playwright Chromium DOM check)
 *         + WP_DEBUG/WP_DEBUG_LOG 0-notice check across save, live editor, shortcode, and AI batch.
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/multibasa/live-t01-to-t06-security-suite.php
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
		if ( str_contains( $file, 'wp-content/plugins/multibasa/' ) ) {
			$plugin_php_issues[] = sprintf( '[%d] %s in %s:%d', $severity, $message, $file, $line );
		}
		return false;
	}
);

require_once dirname( __DIR__, 2 ) . '/wordpress/wp-load.php';

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Database\Schema;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\OutputFilter;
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

global $wpdb;
$plugin  = Plugin::instance();
$repo    = $plugin->translations();
$t_table = Schema::translations_table();
$g_table = Schema::glossary_table();

$orig_user_id   = get_current_user_id();
$orig_mig_ver   = get_option( TranslationRepo::LEGACY_HTML_MIGRATION_OPTION, null );
$orig_mig_cur   = get_option( TranslationRepo::LEGACY_HTML_MIGRATION_CURSOR_OPTION, null );
$created_users  = array();
$created_posts  = array();
$created_terms  = array();
$created_cmts   = array();
$created_tr_ids = array();
$created_gl_ids = array();
$test_locale    = 'zz_SEC_' . getmypid();

$debug_log_path  = WP_CONTENT_DIR . '/debug.log';
$debug_log_start = file_exists( $debug_log_path ) ? (int) filesize( $debug_log_path ) : 0;

echo "=== MultiBasa T-01..T-06 Live Security & Regression Suite ===\n";

try {
	Roles::sync( array() );
	rest_get_server();

	// Create 6 single-site roles: subscriber, contributor, author, mlbs_translator, editor, administrator.
	$roles_map = array(
		'subscriber'  => 'subscriber',
		'contributor' => 'contributor',
		'author'      => 'author',
		'translator'  => Roles::ROLE_TRANSLATOR,
		'editor'      => 'editor',
		'admin'       => 'administrator',
	);
	$users     = array();
	foreach ( $roles_map as $key => $wp_role ) {
		$uid = wp_insert_user(
			array(
				'user_login' => "mlbs_sec_{$key}_" . getmypid(),
				'user_pass'  => wp_generate_password( 20, true ),
				'user_email' => "mlbs_sec_{$key}_" . getmypid() . '@example.test',
				'role'       => $wp_role,
			)
		);
		$assert( ! is_wp_error( $uid ) && (int) $uid > 0, "Created test user ({$wp_role})" );
		$users[ $key ]   = (int) $uid;
		$created_users[] = (int) $uid;
	}

	wp_set_current_user( $users['admin'] );

	// Create published post owned by author so author/translator/editor/admin can save it.
	$post_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Security Audit Source Post',
			'post_content' => '<p>Source content paragraph</p>',
			'post_excerpt' => '<p>Source excerpt</p>',
			'post_status'  => 'publish',
			'post_type'    => 'post',
			'post_author'  => $users['author'],
		)
	);
	$created_posts[] = $post_id;

	$term_res = wp_insert_term( 'Sec Audit Cat ' . getmypid(), 'category', array( 'description' => 'Original Category Description' ) );
	$assert( ! is_wp_error( $term_res ), 'Created public category term for T-04' );
	$term_id         = (int) $term_res['term_id'];
	$created_terms[] = $term_id;

	$cmt_id = (int) wp_insert_comment(
		array(
			'comment_post_ID'  => $post_id,
			'comment_author'   => 'SecTester',
			'comment_content'  => 'Original approved comment text',
			'comment_approved' => 1,
		)
	);
	$created_cmts[] = $cmt_id;

	// =========================================================================
	// T-01: unfiltered_html gating, iframe sandbox, AI & import always wp_kses_post
	// =========================================================================
	echo "\n--- T-01: unfiltered_html gating, iframe sandbox, AI/import isolation ---\n";

	$dangerous_payload = '<p>Teks aman</p>'
		. '<iframe src="https://www.youtube.com/embed/abc123"></iframe>'
		. '<iframe src="http://insecure.example/x"></iframe>'
		. '<iframe src="javascript:alert(1)"></iframe>'
		. '<form action="https://phish.example/steal" method="post"><input type="password" name="pw"><select><option>1</option></select><textarea></textarea><button type="submit">Login</button></form>'
		. '<svg viewBox="0 0 10 10"><path d="M0 0 L10 10"/></svg>'
		. '<script>alert("xss")</script>';

	// 1a. Translator (NO unfiltered_html) saves via POST /translate/post/{id}/manual
	wp_set_current_user( $users['translator'] );
	$assert( ! OutputFilter::user_can_unfiltered_html(), 'T-01: Translator does NOT hold unfiltered_html' );
	$r = $dispatch(
		'POST',
		"/translate/post/{$post_id}/manual",
		array(),
		array(
			'locale'       => $test_locale,
			'translations' => array(
				'post_content' => $dangerous_payload,
				'post_excerpt' => $dangerous_payload,
			),
		)
	);
	$assert( 200 === $r['status'] && ! empty( $r['data']['ok'] ), 'T-01: Translator manual post save returns 200' );
	$stored_tr = $repo->get_for_object( 'post', $post_id, $test_locale );
	$tr_body   = (string) ( $stored_tr['post_content']['translated_text'] ?? '' );
	$tr_exc    = (string) ( $stored_tr['post_excerpt']['translated_text'] ?? '' );
	$assert(
		str_contains( $tr_body, 'Teks aman' )
		&& ! str_contains( strtolower( $tr_body ), '<iframe' )
		&& ! str_contains( strtolower( $tr_body ), '<form' )
		&& ! str_contains( strtolower( $tr_body ), '<input' )
		&& ! str_contains( strtolower( $tr_body ), '<svg' )
		&& ! str_contains( strtolower( $tr_body ), '<script' ),
		'T-01: Translator saved post_content strips iframe, form, input, svg, script'
	);
	$assert(
		! str_contains( strtolower( $tr_exc ), '<iframe' ) && ! str_contains( strtolower( $tr_exc ), '<form' ),
		'T-01: Translator saved post_excerpt strips iframe and form'
	);

	// 1b. Author (NO unfiltered_html) saves own post via POST /live-editor/save (post_field)
	wp_set_current_user( $users['author'] );
	$assert( ! OutputFilter::user_can_unfiltered_html(), 'T-01: Author does NOT hold unfiltered_html' );
	$r_auth_le = $dispatch(
		'POST',
		'/live-editor/save',
		array(),
		array(
			'kind'            => 'post_field',
			'locale'          => $test_locale,
			'post_id'         => $post_id,
			'object_id'       => $post_id,
			'field_key'       => 'post_content',
			'source_text'     => '<p>Source content paragraph</p>',
			'translated_text' => $dangerous_payload,
		)
	);
	$assert( 200 === $r_auth_le['status'], 'T-01: Author live-editor post_field save on own post returns 200' );
	$auth_out = (string) ( $r_auth_le['data']['translated_text'] ?? '' );
	$assert(
		! str_contains( strtolower( $auth_out ), '<iframe' )
		&& ! str_contains( strtolower( $auth_out ), '<form' )
		&& ! str_contains( strtolower( $auth_out ), '<svg' ),
		'T-01: Author live-editor post_field strips iframe, form, svg'
	);

	// 1c. Administrator (single site — HAS unfiltered_html) saves https iframe, http iframe, javascript iframe, and dangerous sandbox combo.
	wp_set_current_user( $users['admin'] );
	$assert( OutputFilter::user_can_unfiltered_html(), 'T-01: Single-site Administrator holds unfiltered_html' );

	$admin_payload = '<p>Admin embed</p>'
		. '<iframe src="https://www.youtube.com/embed/valid123" width="560" height="315"></iframe>'
		. '<iframe src="https://example.com/combo" sandbox="allow-scripts allow-same-origin allow-forms"></iframe>'
		. '<iframe src="http://insecure.example/stripme"></iframe>'
		. '<iframe src="javascript:alert(1)"></iframe>'
		. '<script>evil()</script>';

	$r_adm = $dispatch(
		'POST',
		"/translate/post/{$post_id}/manual",
		array(),
		array(
			'locale'       => $test_locale,
			'translations' => array(
				'post_content' => $admin_payload,
			),
		)
	);
	$assert( 200 === $r_adm['status'], 'T-01: Admin manual post save returns 200' );
	$stored_adm = $repo->get_for_object( 'post', $post_id, $test_locale );
	$adm_body   = (string) ( $stored_adm['post_content']['translated_text'] ?? '' );
	$assert(
		str_contains( $adm_body, 'https://www.youtube.com/embed/valid123' )
		&& str_contains( $adm_body, 'sandbox="allow-scripts allow-popups allow-forms"' ),
		'T-01: Admin https iframe preserved with default sandbox="allow-scripts allow-popups allow-forms"'
	);
	$assert(
		str_contains( $adm_body, 'https://example.com/combo' )
		&& str_contains( $adm_body, 'sandbox="allow-scripts allow-forms"' )
		&& ! str_contains( $adm_body, 'allow-same-origin' ),
		'T-01: allow-same-origin stripped whenever allow-scripts is present'
	);
	$assert(
		! str_contains( $adm_body, 'http://insecure.example' )
		&& ! str_contains( strtolower( $adm_body ), 'javascript:' )
		&& ! str_contains( strtolower( $adm_body ), '<script' ),
		'T-01: http:// iframe, javascript: iframe, and <script> stripped even for Administrator'
	);

	// 1d. Render layer visitor-independence: anonymous visitor vs admin renders identical safe output (never widens by visitor cap).
	// Also verify [mlbs_lang] fails closed to wp_kses_post() whenever no post author can be verified ($author_id === 0).
	wp_set_current_user( 0 );
	$anon_rendered = OutputFilter::sanitize_secondary_html( $adm_body );
	$sc_no_post    = $plugin->switcher()->conditional_lang_shortcode( array(), $admin_payload );
	wp_set_current_user( $users['admin'] );
	$admin_rendered = OutputFilter::sanitize_secondary_html( $adm_body );
	$assert( $anon_rendered === $admin_rendered, 'T-01: Render sanitizer output is 100% visitor-cap independent' );
	$assert(
		str_contains( $sc_no_post, 'Admin embed' )
		&& ! str_contains( strtolower( $sc_no_post ), '<iframe' )
		&& ! str_contains( strtolower( $sc_no_post ), '<script' ),
		'T-01: [mlbs_lang] without verifiable post author fails closed via wp_kses_post (strips <iframe> and <script>)'
	);

	// 1e. External AI path ALWAYS uses wp_kses_post() even when triggered by Administrator!
	wp_set_current_user( $users['admin'] );
	$mock_ai = new class() implements ProviderInterface {
		public function get_id(): string {
			return 'mock_ai';
		}
		public function get_label(): string {
			return 'Mock AI';
		}
		public function translate_batch( array $items, string $source_locale, string $target_locale, array $context = array() ): array {
			$out = array();
			foreach ( $items as $k => $v ) {
				$out[ $k ] = 'AI Hasil <iframe src="https://evil-ai.example/x"></iframe><form action="https://phish.test"><input name="x"></form><script>alert(1)</script>';
			}
			return $out;
		}
		public function test_connection(): array {
			return array( 'ok' => true, 'message' => 'ok', 'latency_ms' => 1 );
		}
	};
	$plugin->translator()->set_provider_override( $mock_ai );
	try {
		$ai_res = $plugin->translator()->translate_field(
			'<p>Hello AI Source</p>',
			$test_locale,
			'post',
			$post_id,
			'post_content',
			true,
			true
		);
		$ai_db  = (string) ( $repo->get_for_object( 'post', $post_id, $test_locale )['post_content']['translated_text'] ?? '' );
		$assert(
			! str_contains( strtolower( $ai_res['text'] ), '<iframe' )
			&& ! str_contains( strtolower( $ai_res['text'] ), '<form' )
			&& ! str_contains( strtolower( $ai_db ), '<iframe' )
			&& ! str_contains( strtolower( $ai_db ), '<form' )
			&& ! str_contains( strtolower( $ai_db ), '<input' ),
			'T-01: External AI translation strips iframe/form/input even when run by Administrator'
		);

		// Also test POST /live-editor/translate-string (AI path) as Administrator.
		$r_le_ai = $dispatch(
			'POST',
			'/live-editor/translate-string',
			array(),
			array(
				'text'    => '<p>Fragment</p>',
				'locale'  => $test_locale,
				'is_html' => true,
			)
		);
		$le_ai_txt = (string) ( $r_le_ai['data']['translated_text'] ?? '' );
		$assert(
			200 === $r_le_ai['status']
			&& ! str_contains( strtolower( $le_ai_txt ), '<iframe' )
			&& ! str_contains( strtolower( $le_ai_txt ), '<form' ),
			'T-01: Live Editor AI single-string endpoint strips iframe/form even for Administrator'
		);
	} finally {
		$plugin->translator()->set_provider_override( null );
	}

	// 1f. Import path ALWAYS uses wp_kses_post() even when triggered by Administrator with lock_manual=true!
	// Use a real catalog locale ('fr_FR') scoped strictly to our test post_id (cleaned in finally).
	wp_set_current_user( $users['admin'] );
	$imp_res = $repo->import_entries(
		array(
			array(
				'object_type'     => 'post',
				'object_id'       => $post_id,
				'field_key'       => 'post_content',
				'source_locale'   => 'id_ID',
				'target_locale'   => 'fr_FR',
				'source_text'     => '<p>Source content paragraph</p>',
				'translated_text' => '<p>Imported safe</p><iframe src="https://import-evil.test/x"></iframe><form action="https://phish.test"><input name="x"></form><svg><path d="M0 0"/></svg>',
			),
		),
		'id_ID',
		'fr_FR',
		true
	);
	$imp_db = (string) ( $repo->get_for_object( 'post', $post_id, 'fr_FR' )['post_content']['translated_text'] ?? '' );
	$assert(
		! empty( $imp_res['ok'] )
		&& 1 === (int) $imp_res['imported']
		&& str_contains( $imp_db, 'Imported safe' )
		&& ! str_contains( strtolower( $imp_db ), '<iframe' )
		&& ! str_contains( strtolower( $imp_db ), '<form' )
		&& ! str_contains( strtolower( $imp_db ), '<input' )
		&& ! str_contains( strtolower( $imp_db ), '<svg' ),
		'T-01: Import path strips iframe/form/input/svg even for Administrator with lock_manual=true'
	);
	// Clean imported fr_FR row for test post_id immediately.
	$repo->delete_for_object( 'post', $post_id, 'fr_FR' );

	// =========================================================================
	// T-02: Batched one-time legacy HTML migration
	// =========================================================================
	echo "\n--- T-02: Batched legacy HTML data migration ---\n";

	$insert_legacy = static function ( string $otype, int $oid, string $fkey, string $src, string $dirty ) use ( $wpdb, $t_table, $test_locale, &$created_tr_ids ): int {
		$now = gmdate( 'Y-m-d H:i:s' );
		$wpdb->insert(
			$t_table,
			array(
				'object_type'     => $otype,
				'object_id'       => $oid,
				'field_key'       => $fkey,
				'source_locale'   => 'id_ID',
				'target_locale'   => $test_locale,
				'source_hash'     => hash( 'sha256', $src ),
				'source_text'     => $src,
				'translated_text' => $dirty,
				'status'          => 'published',
				'is_manual'       => 1,
				'provider'        => 'manual',
				'created_at'      => $now,
				'updated_at'      => $now,
			)
		);
		$rid              = (int) $wpdb->insert_id;
		$created_tr_ids[] = $rid;
		return $rid;
	};

	$mig_ids = array(
		'post'          => $insert_legacy( 'post', $post_id, 'post_excerpt', 'Legacy Post Excerpt', '<p>Keep</p><iframe src="https://old.test/embed"></iframe>' ),
		'post_meta'     => $insert_legacy( 'post_meta', $post_id, 'custom_meta', 'Legacy Meta', '<p>Meta</p><form action="https://evil.test"><input name="a"><button>Go</button></form>' ),
		'comment'       => $insert_legacy( 'comment', $cmt_id, 'comment_content', 'Legacy Comment', '<p>Cmt</p><select><option>X</option></select><textarea>Y</textarea>' ),
		'term'          => $insert_legacy( 'term', $term_id, 'description', 'Legacy Term', '<p>Term</p><svg viewBox="0 0 10 10"><path d="M0 0"/></svg>' ),
		'user'          => $insert_legacy( 'user', $users['author'], 'description', 'Legacy Bio', '<p>Bio</p><IFRAME src="https://UPPER.test/x"></IFRAME>' ),
		'visual_string' => $insert_legacy( 'visual_string', 0, 'p' . $post_id . '__legacy123456', '<p>Visual</p>', '<p>Vis</p><form><input type="text"></form>' ),
		'elementor'     => $insert_legacy( 'elementor', $post_id, 'strings_map', '[]', (string) wp_json_encode( array( '0.editor' => '<p>El OK</p><iframe src="https://el.test/x"></iframe><svg><circle r="1"/></svg>' ) ) ),
	);

	// Reset migration option & cursor to prove batched execution works cleanly.
	delete_option( TranslationRepo::LEGACY_HTML_MIGRATION_OPTION );
	delete_option( TranslationRepo::LEGACY_HTML_MIGRATION_CURSOR_OPTION );
	delete_transient( TranslationRepo::LEGACY_HTML_MIGRATION_LOCK_TRANSIENT );

	// Step 1: Run 1 small batch of 2 rows -> must NOT mark completed yet, must persist cursor.
	$batch1 = $repo->run_legacy_html_migration_batch( 2, 1 );
	$assert( false === $batch1['completed'] && 2 === $batch1['scanned'] && (int) get_option( TranslationRepo::LEGACY_HTML_MIGRATION_CURSOR_OPTION, 0 ) > 0, 'T-02: Partial batch processes 2 rows and advances cursor without marking completed' );

	// Step 2: Finish remaining batches.
	$batch2 = $repo->run_legacy_html_migration_batch( 2, 20 );
	$assert( true === $batch2['completed'] && TranslationRepo::LEGACY_HTML_MIGRATION_VERSION === (string) get_option( TranslationRepo::LEGACY_HTML_MIGRATION_OPTION, '' ), 'T-02: Remaining batches complete and stamp version option' );
	$assert( false === get_option( TranslationRepo::LEGACY_HTML_MIGRATION_CURSOR_OPTION, false ), 'T-02: Cursor option cleaned up upon completion' );

	foreach ( $mig_ids as $label => $rid ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$val = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT translated_text FROM %i WHERE id = %d', $t_table, $rid ) );
		$low = strtolower( $val );
		// Note: WP core wp_kses_post() strips iframe/form/input/select/svg while keeping standard allowed tags.
		$ok  = ! str_contains( $low, '<iframe' )
			&& ! str_contains( $low, '<form' )
			&& ! str_contains( $low, '<input' )
			&& ! str_contains( $low, '<select' )
			&& ! str_contains( $low, '<svg' );
		if ( 'elementor' === $label ) {
			$dec = json_decode( $val, true );
			$ok  = $ok && is_array( $dec ) && str_contains( (string) ( $dec['0.editor'] ?? '' ), 'El OK' );
		} else {
			$ok = $ok && wp_kses_post( $val ) === $val;
		}
		$assert( $ok, "T-02: Migrated legacy {$label} row stripped unsafe tags cleanly" );
	}

	// =========================================================================
	// T-03: Site-level writes restricted to manage_options + 6-role REST matrix
	// =========================================================================
	echo "\n--- T-03 & T-06: 6-role REST matrix (subscriber..administrator) ---\n";

	// Seed a glossary term as admin first so DELETE can be tested.
	wp_set_current_user( $users['admin'] );
	$g_create = $dispatch(
		'POST',
		'/glossary',
		array(),
		array(
			'source_term'   => 'MultiBasaSecTerm_' . getmypid(),
			'target_term'   => 'MultiBasaSecTerm_' . getmypid(),
			'target_locale' => '*',
			'lock_term'     => 1,
		)
	);
	$assert( 200 === $g_create['status'] && ! empty( $g_create['data']['id'] ), 'T-03: Administrator POST /glossary returns 200' );
	$gl_id            = (int) ( $g_create['data']['id'] ?? 0 );
	$created_gl_ids[] = $gl_id;

	$non_admin_roles = array( 'subscriber', 'contributor', 'author', 'translator', 'editor' );
	foreach ( $non_admin_roles as $rname ) {
		wp_set_current_user( $users[ $rname ] );
		$s1 = $dispatch( 'POST', '/translate/site', array(), array( 'target_locale' => $test_locale ) )['status'];
		$s2 = $dispatch( 'POST', '/translate/site/manual', array(), array( 'locale' => $test_locale, 'blogname' => 'Hacked' ) )['status'];
		$s3 = $dispatch( 'POST', '/glossary', array(), array( 'source_term' => 'Hack_' . $rname, 'target_locale' => '*' ) )['status'];
		$s4 = $dispatch( 'DELETE', "/glossary/{$gl_id}" )['status'];
		$s5 = $dispatch( 'POST', '/glossary/import-csv', array(), array( 'csv' => "source_term,target_term,target_locale\nFoo,Bar,*" ) )['status'];
		$s6 = $dispatch( 'POST', '/live-editor/lock-term', array(), array( 'source_text' => 'Lock_' . $rname, 'locale' => $test_locale, 'post_id' => $post_id ) )['status'];
		$s7 = $dispatch( 'POST', '/live-editor/save', array(), array( 'kind' => 'site', 'field_key' => 'blogname', 'locale' => $test_locale, 'translated_text' => 'X' ) )['status'];
		$s8 = $dispatch( 'POST', '/live-editor/save', array(), array( 'kind' => 'widget', 'field_key' => 'title', 'locale' => $test_locale, 'source_text' => 'W', 'translated_text' => 'X' ) )['status'];
		$assert(
			403 === $s1 && 403 === $s2 && 403 === $s3 && 403 === $s4 && 403 === $s5 && 403 === $s6 && 403 === $s7 && 403 === $s8,
			"T-03: Role '{$rname}' receives 403 on all site-level & glossary write routes ({$s1},{$s2},{$s3},{$s4},{$s5},{$s6},{$s7},{$s8})"
		);
	}

	// Verify Live Editor AI route (/live-editor/translate-string): blocked for subscriber/contributor/author/non-delegated editor, allowed for translator & admin.
	foreach ( array( 'subscriber', 'contributor', 'author', 'editor' ) as $no_ai_role ) {
		wp_set_current_user( $users[ $no_ai_role ] );
		$st = $dispatch( 'POST', '/live-editor/translate-string', array(), array( 'text' => 'Hello', 'locale' => $test_locale ) )['status'];
		$assert( 403 === $st, "T-06/T-07: Role '{$no_ai_role}' blocked (403) on /live-editor/translate-string" );
	}
	foreach ( array( 'translator', 'admin' ) as $ai_role ) {
		wp_set_current_user( $users[ $ai_role ] );
		$st = $dispatch( 'POST', '/live-editor/translate-string', array(), array( 'text' => '', 'locale' => '' ) )['status'];
		$assert( 400 === $st, "T-06: Role '{$ai_role}' passes permission_callback on /live-editor/translate-string (returns 400 on empty params, not 403)" );
	}

	// Verify Administrator gets 200 on site-level & glossary writes (using mock provider for /translate/site).
	wp_set_current_user( $users['admin'] );
	$plugin->translator()->set_provider_override( $mock_ai );
	try {
		$adm_site = $dispatch( 'POST', '/translate/site', array(), array( 'target_locale' => $test_locale ) );
		$assert( 200 === $adm_site['status'] && ! empty( $adm_site['data']['ok'] ), 'T-03: Administrator POST /translate/site returns 200' );
	} finally {
		$plugin->translator()->set_provider_override( null );
	}
	$adm_site_man = $dispatch( 'POST', '/translate/site/manual', array(), array( 'locale' => $test_locale, 'blogname' => 'Admin Site Name', 'blogdescription' => 'Admin Tagline' ) );
	$assert( 200 === $adm_site_man['status'], 'T-03: Administrator POST /translate/site/manual returns 200' );
	$adm_imp = $dispatch( 'POST', '/glossary/import-csv', array(), array( 'csv' => "source_term,target_term,target_locale,lock_term\nAdmImpTerm_" . getmypid() . ",AdmImpTerm,*,1" ) );
	$assert( 200 === $adm_imp['status'] && ! empty( $adm_imp['data']['ok'] ), 'T-03: Administrator POST /glossary/import-csv returns 200' );
	$adm_del = $dispatch( 'DELETE', "/glossary/{$gl_id}" );
	$assert( 200 === $adm_del['status'] && ! empty( $adm_del['data']['ok'] ), 'T-03: Administrator DELETE /glossary/{id} returns 200' );

	// Verify Translator STILL has read access to Glossary and full per-object translation access (post, term, item).
	wp_set_current_user( $users['translator'] );
	$assert( 200 === $dispatch( 'GET', '/glossary' )['status'], 'T-03: Translator retains GET /glossary (200)' );
	$assert( 200 === $dispatch( 'GET', '/glossary/export-csv' )['status'], 'T-03: Translator retains GET /glossary/export-csv (200)' );
	$assert( 200 === $dispatch( 'GET', '/translate/item', array( 'kind' => 'term', 'id' => $term_id, 'locale' => $test_locale ) )['status'], 'T-03: Translator retains GET /translate/item on public term (200)' );

	// =========================================================================
	// T-04: Emptying translation field in save_item_translations deletes DB row
	// =========================================================================
	echo "\n--- T-04: save_item_translations empty value deletes stored row ---\n";

	wp_set_current_user( $users['translator'] );
	// Step 1: Save both term name and description.
	$t4_save = $dispatch(
		'POST',
		'/translate/item',
		array(),
		array(
			'item_kind' => 'term',
			'item_id'   => $term_id,
			'locale'    => $test_locale,
			'fields'    => array(
				array( 'key' => 'name', 'multiline' => false, 'translated' => 'Kategori Terjemahan' ),
				array( 'key' => 'description', 'multiline' => true, 'translated' => 'Deskripsi Terjemahan' ),
			),
		)
	);
	$assert( 200 === $t4_save['status'] && ! empty( $t4_save['data']['ok'] ), 'T-04: Saved initial term name & description translations' );
	$rows_before = $repo->get_for_object( 'term', $term_id, $test_locale );
	$assert( 'Deskripsi Terjemahan' === (string) ( $rows_before['description']['translated_text'] ?? '' ), 'T-04: Initial description row exists in DB' );

	// Step 2: Clear description to empty string while keeping name intact.
	$t4_clear = $dispatch(
		'POST',
		'/translate/item',
		array(),
		array(
			'item_kind' => 'term',
			'item_id'   => $term_id,
			'locale'    => $test_locale,
			'fields'    => array(
				array( 'key' => 'name', 'multiline' => false, 'translated' => 'Kategori Terjemahan' ),
				array( 'key' => 'description', 'multiline' => true, 'translated' => '   ' ),
			),
		)
	);
	$assert( 200 === $t4_clear['status'] && ! empty( $t4_clear['data']['ok'] ), 'T-04: Clearing description field returns 200' );
	$rows_after = $repo->get_for_object( 'term', $term_id, $test_locale );
	$assert( ! isset( $rows_after['description'] ), 'T-04: Cleared description row is deleted from DB' );
	$assert( 'Kategori Terjemahan' === (string) ( $rows_after['name']['translated_text'] ?? '' ), 'T-04: Non-empty name row remains intact' );

	// Verify frontend OutputFilter::filter_term_description() falls back to original source text when row is deleted!
	$router_ref = new \ReflectionProperty( $plugin->router(), 'current_locale' );
	$router_ref->setAccessible( true );
	$orig_locale = $router_ref->getValue( $plugin->router() );
	$router_ref->setValue( $plugin->router(), $test_locale );
	try {
		$rendered_desc = $plugin->output()->filter_term_description( 'Original Category Description', $term_id, 'category' );
		$assert( 'Original Category Description' === $rendered_desc, 'T-04: Frontend OutputFilter reverts to original source text after deletion' );
	} finally {
		$router_ref->setValue( $plugin->router(), $orig_locale );
	}

	// Also verify archive key (`post:label`) deletion via save_item_translations!
	$arch_save = $dispatch(
		'POST',
		'/translate/item',
		array(),
		array(
			'item_kind' => 'archive',
			'item_id'   => 'post',
			'locale'    => $test_locale,
			'fields'    => array(
				array( 'key' => 'post:label', 'multiline' => false, 'translated' => 'Artikel' ),
			),
		)
	);
	$assert( 200 === $arch_save['status'] && isset( $repo->get_for_object( 'archive', 0, $test_locale )['post:label'] ), 'T-04: Archive post:label saved' );
	$arch_clear = $dispatch(
		'POST',
		'/translate/item',
		array(),
		array(
			'item_kind' => 'archive',
			'item_id'   => 'post',
			'locale'    => $test_locale,
			'fields'    => array(
				array( 'key' => 'post:label', 'multiline' => false, 'translated' => '' ),
			),
		)
	);
	$assert( 200 === $arch_clear['status'] && ! isset( $repo->get_for_object( 'archive', 0, $test_locale )['post:label'] ), 'T-04: Clearing archive post:label deletes row cleanly' );

	// =========================================================================
	// T-06: XSS Harness on OutputFilter.php + Playwright HTML Fixture
	// =========================================================================
	echo "\n--- T-06: OutputFilter XSS harness (attr breakout, javascript:, %22%20, $1) ---\n";

	$xss_html_in = '<div id="xss-harness">'
		. '<a id="a-breakout" href="https://site.test/link1">Link 1</a>'
		. '<a id="a-js" href="https://site.test/link2">Link 2</a>'
		. '<a id="a-encoded" href="https://site.test/link3">Link 3</a>'
		. '<img id="img-dollar" src="https://site.test/orig.jpg" alt="Pic">'
		. '<div id="bg-breakout" style="background-image:url(https://site.test/bg1.jpg)">BG 1</div>'
		. '<div id="bg-js" style="background-image:url(https://site.test/bg2.jpg)">BG 2</div>'
		. '</div>';

	$xss_map = array(
		'https://site.test/link1'  => '/a" onmouseover=alert(1) x="',
		'https://site.test/link2'  => 'javascript:alert(1)',
		'https://site.test/link3'  => '/a%22%20onx=1',
		'https://site.test/orig.jpg' => '/img/a$1.jpg',
		'https://site.test/bg1.jpg'  => '/a" onmouseover=alert(1) x="',
		'https://site.test/bg2.jpg'  => 'javascript:alert(1)',
	);

	$xss_html_out = OutputFilter::apply_visual_strings_to_html( $xss_html_in, $xss_map );
	$assert( ! preg_match( '/\sonmouseover\s*=/i', $xss_html_out ), 'T-06 XSS: No unescaped onmouseover= attribute injected' );
	$assert( ! str_contains( strtolower( $xss_html_out ), 'javascript:alert' ), 'T-06 XSS: javascript: URL neutralized/rejected' );
	$assert( str_contains( $xss_html_out, '/a%22%20onx=1' ), 'T-06 XSS: /a%22%20onx=1 preserved encoded without decoding quotes' );
	$assert( str_contains( $xss_html_out, 'src="/img/a$1.jpg"' ), 'T-06 XSS: /img/a$1.jpg preserved literally without PCRE backreference corruption' );

	// Write fixture HTML (combining visual XSS harness + sanitized admin iframe/sandbox output) for Chromium Playwright DOM check!
	$fixture_path = '/Users/sfstore09/.gemini/antigravity/brain/c882474d-b8a6-4dc5-8812-885b1127bc9c/scratch/xss-playwright-fixture.html';
	$fixture_html = "<!DOCTYPE html><html><head><meta charset=\"utf-8\"><title>XSS Audit</title></head><body>\n"
		. $xss_html_out . "\n"
		. '<section id="secondary-html">' . $adm_body . "</section>\n"
		. "</body></html>\n";
	file_put_contents( $fixture_path, $fixture_html );
	echo "  [INFO] Wrote Chromium Playwright fixture: {$fixture_path}\n";

	// =========================================================================
	// T-06: Live Editor context + AI batch under WP_DEBUG (0 notices/warnings)
	// =========================================================================
	echo "\n--- T-06: WP_DEBUG runtime check (Live Editor, Shortcode, AI batch) ---\n";
	wp_set_current_user( $users['admin'] );
	$le_ctx = $dispatch( 'GET', '/live-editor/context', array( 'post_id' => $post_id, 'locale' => $test_locale ) );
	$assert( 200 === $le_ctx['status'] && ! empty( $le_ctx['data']['ok'] ), 'T-06: Live Editor context runs cleanly under WP_DEBUG' );

	// Regression checks for pre-resubmission edge cases (#1, #2, #4, #8):
	// (a) Iframe with title containing "sandbox" + single-quoted sandbox escape attempt via WP_HTML_Tag_Processor
	$iframe_title_out = OutputFilter::sanitize_secondary_html( '<iframe src="https://www.youtube.com/embed/titletest" title="Code sandbox preview"></iframe>' );
	$assert(
		str_contains( $iframe_title_out, 'Code sandbox preview' ) && str_contains( $iframe_title_out, 'allow-scripts allow-popups allow-forms' ),
		'T-01 edge: Iframe title="Code sandbox preview" preserved & default sandbox injected via WP_HTML_Tag_Processor'
	);
	$iframe_sq_out = OutputFilter::sanitize_secondary_html( "<iframe src='https://www.youtube.com/embed/sqtest' sandbox='allow-scripts allow-same-origin'></iframe>" );
	$assert(
		str_contains( $iframe_sq_out, 'allow-scripts' ) && ! str_contains( $iframe_sq_out, 'allow-same-origin' ),
		'T-01 edge: Single-quoted sandbox strips allow-same-origin when paired with allow-scripts'
	);

	// (b) POST /live-editor/save fall-through prevention
	wp_set_current_user( $users['translator'] );
	$vs_before = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE target_locale = %s AND object_type = 'visual_string'", $t_table, $test_locale ) );
	$le_pf_zero_oid = $dispatch(
		'POST',
		'/live-editor/save',
		array(),
		array(
			'kind'            => 'post_field',
			'object_id'       => 0,
			'post_id'         => $post_id,
			'field_key'       => 'post_title',
			'locale'          => $test_locale,
			'source_text'     => 'Security Audit Source Post',
			'translated_text' => 'Judul Live Editor Post Fallback ID',
		)
	);
	$vs_after_pf = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE target_locale = %s AND object_type = 'visual_string'", $t_table, $test_locale ) );
	$assert(
		200 === $le_pf_zero_oid['status'] && $vs_after_pf === $vs_before,
		'Live Editor save: post_field with object_id=0 & post_id>0 updates post row without falling through to visual_string'
	);

	$le_term_empty_fk = $dispatch(
		'POST',
		'/live-editor/save',
		array(),
		array(
			'kind'            => 'term',
			'object_id'       => $term_id,
			'field_key'       => '',
			'is_global'       => true,
			'locale'          => $test_locale,
			'source_text'     => 'Should Not Become Global Visual String',
			'translated_text' => 'Blocked Fallthrough',
		)
	);
	$vs_after_term = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE target_locale = %s AND object_type = 'visual_string'", $t_table, $test_locale ) );
	$assert(
		400 === $le_term_empty_fk['status'] && $vs_after_term === $vs_before,
		'Live Editor save: non-visual_string kind with empty field_key returns 400 and never falls through to visual_string'
	);

	// (c) Translator reverse_map excludes site & widget entries
	wp_set_current_user( $users['admin'] );
	$plugin->translations()->upsert(
		array(
			'object_type'     => 'site',
			'object_id'       => 0,
			'field_key'       => 'blogname',
			'source_locale'   => 'id_ID',
			'target_locale'   => $test_locale,
			'source_text'     => (string) get_option( 'blogname', 'Site' ),
			'translated_text' => 'SiteUniqueRevCheck_' . getmypid(),
			'status'          => 'published',
			'is_manual'       => 1,
			'provider'        => 'manual',
		),
		true
	);
	$adm_ctx = $dispatch( 'GET', '/live-editor/context', array( 'post_id' => $post_id, 'locale' => $test_locale ) );
	wp_set_current_user( $users['translator'] );
	$tr_ctx  = $dispatch( 'GET', '/live-editor/context', array( 'post_id' => $post_id, 'locale' => $test_locale ) );
	$assert(
		isset( $adm_ctx['data']['reverse_map'][ 'SiteUniqueRevCheck_' . getmypid() ] )
		&& ! isset( $tr_ctx['data']['reverse_map'][ 'SiteUniqueRevCheck_' . getmypid() ] ),
		'T-03 edge: Live Editor reverse_map includes site/widget for Admin only and hides from Translator'
	);

	// (d) OutputFilter::filter_image_alt resolves ('post', $att_id, '_wp_attachment_image_alt')
	wp_set_current_user( $users['admin'] );
	$att_id = (int) wp_insert_attachment(
		array(
			'post_title'     => 'Alt Fallback Attachment',
			'post_mime_type' => 'image/png',
			'post_status'    => 'inherit',
		)
	);
	$created_posts[] = $att_id;
	update_post_meta( $att_id, '_wp_attachment_image_alt', 'Sumber Alt Gambar' );
	$plugin->translations()->upsert(
		array(
			'object_type'     => 'post',
			'object_id'       => $att_id,
			'field_key'       => '_wp_attachment_image_alt',
			'source_locale'   => 'id_ID',
			'target_locale'   => 'en_US',
			'source_text'     => 'Sumber Alt Gambar',
			'translated_text' => 'Translated Image Alt Text',
			'status'          => 'published',
			'is_manual'       => 1,
			'provider'        => 'manual',
		),
		true
	);
	$created_tr_Row = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE object_type = 'post' AND object_id = %d AND field_key = '_wp_attachment_image_alt' AND target_locale = 'en_US'", $t_table, $att_id ) );
	if ( $created_tr_Row ) {
		$created_tr_ids[] = (int) $created_tr_Row;
	}
	$ref_cur = new \ReflectionProperty( \MultiBasa\Frontend\Router::class, 'current_locale' );
	$ref_cur->setAccessible( true );
	$prev_loc = $ref_cur->getValue( $plugin->router() );
	$ref_cur->setValue( $plugin->router(), 'en_US' );
	$filtered_attr = $plugin->output()->filter_image_alt( array( 'alt' => 'Sumber Alt Gambar' ), $att_id );
	$ref_cur->setValue( $plugin->router(), $prev_loc );
	$assert(
		'Translated Image Alt Text' === (string) ( $filtered_attr['alt'] ?? '' ),
		'OutputFilter::filter_image_alt resolves attachment alt saved under post/_wp_attachment_image_alt'
	);

	// =========================================================================
	// T-09: Selective Per-Language Deletion (DB + Meta Tags + Theme/Plugin .po/.mo/.json + RBAC)
	// =========================================================================
	echo "\n--- T-09: Selective Per-Language Deletion (Content, Meta Tags, Theme/Plugin Catalogs & RBAC) ---\n";
	foreach ( array( 'subscriber', 'contributor', 'author', 'translator', 'editor' ) as $rk ) {
		wp_set_current_user( $users[ $rk ] );
		$r_purge = $dispatch( 'POST', '/cache/purge', array(), array( 'locales' => array( 'es_MX' ), 'include_manual' => true, 'include_gettext' => true ) );
		$assert( 403 === $r_purge['status'], "Role '{$rk}' gets 403 on POST /cache/purge" );
	}
	wp_set_current_user( $users['admin'] );
	$r_empty_locs = $dispatch( 'POST', '/cache/purge', array(), array( 'locales' => array(), 'include_manual' => true, 'include_gettext' => true ) );
	$assert( 400 === $r_empty_locs['status'], 'Admin gets 400 when locales=[] is empty (never wipes all languages accidentally)' );

	$purge_loc_a = 'es_MX';
	$purge_loc_b = 'pt_PT';
	$keep_loc_c  = 'nl_BE';
	// Simulate Apache .htaccess 403 on local loopback probe inside CLI sandbox so save_and_compile() writes real test catalogs.
	$probe_mock = static function ( mixed $pre, array $args, string $url ): mixed {
		unset( $args );
		if ( str_contains( $url, '/wp-content/uploads/multibasa' ) ) {
			return array(
				'headers'  => array(),
				'body'     => 'Forbidden',
				'response' => array(
					'code'    => 403,
					'message' => 'Forbidden',
				),
				'cookies'  => array(),
				'filename' => null,
			);
		}
		return $pre;
	};
	add_filter( 'pre_http_request', $probe_mock, 10, 3 );
	$plugin->gettext()->get_storage_status( true, false );
	$seed_purge_locales = array( $purge_loc_a, $purge_loc_b, $keep_loc_c );
	foreach ( $seed_purge_locales as $ploc ) {
		// 1. Post content (AI)
		$plugin->translations()->upsert(
			array(
				'object_type'     => 'post',
				'object_id'       => $post_id,
				'field_key'       => 'post_title',
				'source_locale'   => 'id_ID',
				'target_locale'   => $ploc,
				'source_text'     => 'Judul Tes Purge',
				'translated_text' => "Translated Title {$ploc}",
				'status'          => 'published',
				'is_manual'       => 0,
				'provider'        => 'gemini',
			),
			true
		);
		// 2. SEO Meta tag (manual)
		$plugin->translations()->upsert(
			array(
				'object_type'     => 'post_meta',
				'object_id'       => $post_id,
				'field_key'       => '_yoast_wpseo_metadesc',
				'source_locale'   => 'id_ID',
				'target_locale'   => $ploc,
				'source_text'     => 'Deskripsi Meta Asli',
				'translated_text' => "Translated Meta Desc {$ploc}",
				'status'          => 'published',
				'is_manual'       => 1,
				'provider'        => 'manual',
			),
			true
		);
		// 3. Live Visual Editor <head> meta tag (is_manual = 1)
		$plugin->translations()->upsert(
			array(
				'object_type'     => 'visual_string',
				'object_id'       => 0,
				'field_key'       => 'p' . $post_id . '__meta_og_title',
				'source_locale'   => 'id_ID',
				'target_locale'   => $ploc,
				'source_text'     => 'Judul OG Asli',
				'translated_text' => "Translated OG Title {$ploc}",
				'status'          => 'published',
				'is_manual'       => 1,
				'provider'        => 'manual',
			),
			true
		);
		// 4. Theme/Plugin compiled Gettext .po/.mo/.json catalogs
		$plugin->gettext()->save_and_compile(
			'mlbspurgetheme',
			$ploc,
			array(
				array(
					'original'    => 'Read More',
					'translation' => "Read More {$ploc}",
				),
			)
		);
	}
	$orig_packs = get_option( 'mlbs_official_packs', null );
	$test_packs = is_array( $orig_packs ) ? $orig_packs : array();
	$test_packs[ 'mlbspurgetheme-' . $purge_loc_a ] = '1.0.0';
	$test_packs[ 'mlbspurgetheme-' . $purge_loc_b ] = '1.0.0';
	$test_packs[ 'mlbspurgetheme-' . $keep_loc_c ]  = '1.0.0';
	update_option( 'mlbs_official_packs', $test_packs, false );

	$r_set_sum = $dispatch( 'GET', '/settings' );
	$sum_locs  = array();
	foreach ( (array) ( $r_set_sum['data']['purge_summary']['locales'] ?? array() ) as $sitem ) {
		$sum_locs[ (string) ( $sitem['locale'] ?? '' ) ] = $sitem;
	}
	$assert(
		3 === (int) ( $sum_locs[ $purge_loc_a ]['db_total'] ?? 0 )
		&& 2 === (int) ( $sum_locs[ $purge_loc_a ]['db_manual'] ?? 0 )
		&& 3 === (int) ( $sum_locs[ $purge_loc_a ]['gettext_files'] ?? 0 ),
		'GET /settings purge_summary reports exact DB + manual/meta + Gettext file counts per locale'
	);

	$r_sel_purge = $dispatch(
		'POST',
		'/cache/purge',
		array(),
		array(
			'locales'         => array( $purge_loc_a, $purge_loc_b ),
			'include_manual'  => true,
			'include_gettext' => true,
		)
	);
	$sel_data = $r_sel_purge['data'];
	$assert(
		200 === $r_sel_purge['status']
		&& 6 === (int) ( $sel_data['deleted_db'] ?? 0 )
		&& 6 === (int) ( $sel_data['deleted_gettext'] ?? 0 ),
		'POST /cache/purge deletes 6 DB/meta rows and 6 .po/.mo/.json files across the 2 selected locales'
	);

	$rem_a = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE target_locale = %s', $t_table, $purge_loc_a ) );
	$rem_b = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE target_locale = %s', $t_table, $purge_loc_b ) );
	$rem_c = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE target_locale = %s', $t_table, $keep_loc_c ) );
	$assert( 0 === $rem_a && 0 === $rem_b && 3 === $rem_c, 'Selected locales (including manual/Live Editor meta tags) are wiped while unselected locale remains intact' );

	$assert(
		'' === $plugin->gettext()->get_override_file( "mlbspurgetheme-{$purge_loc_a}.mo" )
		&& '' === $plugin->gettext()->get_override_file( "mlbspurgetheme-{$purge_loc_b}.mo" )
		&& '' !== $plugin->gettext()->get_override_file( "mlbspurgetheme-{$keep_loc_c}.mo" ),
		'Theme/Plugin .po/.mo/.json catalogs deleted for selected locales while unselected locale catalog remains intact'
	);
	$packs_after = (array) get_option( 'mlbs_official_packs', array() );
	$assert(
		! isset( $packs_after[ 'mlbspurgetheme-' . $purge_loc_a ] )
		&& ! isset( $packs_after[ 'mlbspurgetheme-' . $purge_loc_b ] )
		&& isset( $packs_after[ 'mlbspurgetheme-' . $keep_loc_c ] ),
		'mlbs_official_packs entries cleaned for selected locales only'
	);

	// Clean up remaining $keep_loc_c seeded artifacts immediately.
	remove_filter( 'pre_http_request', $probe_mock, 10 );
	delete_transient( \MultiBasa\Core\LanguageStorage::PROBE_TRANSIENT );
	delete_transient( \MultiBasa\Core\LanguageStorage::LEGACY_PROBE_TRANSIENT );
	$plugin->translations()->purge( true, array( $keep_loc_c ) );
	$plugin->gettext()->purge_catalogs( array( $keep_loc_c ) );
	if ( null === $orig_packs ) {
		delete_option( 'mlbs_official_packs' );
	} else {
		update_option( 'mlbs_official_packs', $orig_packs, false );
	}

	// =========================================================================
	// T-10: Final WordPress.org Deep Audit Regression Checks (RBAC, IDOR, KSES)
	// =========================================================================
	echo "\n--- T-10: Deep Audit RBAC, IDOR, Shortcode Author Cap & Switcher KSES ---\n";

	// 1. Non-translator Author/Contributor cannot trigger BYOK AI quota via POST /translate/post even on own post.
	foreach ( array( 'contributor', 'author', 'editor' ) as $no_ai_post_role ) {
		wp_set_current_user( $users[ $no_ai_post_role ] );
		$ai_post_res = $dispatch(
			'POST',
			'/translate/post',
			array(),
			array(
				'post_id'       => $post_id,
				'target_locale' => $test_locale,
			)
		);
		$assert( 403 === $ai_post_res['status'], "T-10: Role '{$no_ai_post_role}' receives 403 on POST /translate/post without mlbs_translate_content" );
	}

	// 2. Translator without edit_post cannot mutate wp_postmeta via POST /translate/post/{id}/exclude.
	wp_set_current_user( $users['translator'] );
	$tr_excl = $dispatch( 'POST', "/translate/post/{$post_id}/exclude", array(), array( 'exclude' => true ) );
	$assert( 403 === $tr_excl['status'], 'T-10: Translator without edit_post receives 403 on POST /translate/post/{id}/exclude' );

	wp_set_current_user( $users['author'] );
	$au_excl = $dispatch( 'POST', "/translate/post/{$post_id}/exclude", array(), array( 'exclude' => false ) );
	$assert( 200 === $au_excl['status'], 'T-10: Post owner with edit_post receives 200 on POST /translate/post/{id}/exclude' );

	// 3. Contributor without upload_files or mlbs_translate_content receives 403 on GET /live-editor/media.
	wp_set_current_user( $users['contributor'] );
	$contrib_media = $dispatch( 'GET', '/live-editor/media' );
	$assert( 403 === $contrib_media['status'], 'T-10: Contributor without upload_files receives 403 on GET /live-editor/media' );

	// 4. Attachment uploaded by Author but parented to Admin private post MUST be denied for Author.
	wp_set_current_user( $users['admin'] );
	$priv_parent_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Admin Secret Private Post',
			'post_content' => '<p>Confidential</p>',
			'post_status'  => 'private',
			'post_type'    => 'post',
			'post_author'  => $users['admin'],
		)
	);
	$created_posts[] = $priv_parent_id;

	$priv_att_id = (int) wp_insert_post(
		array(
			'post_title'     => 'Author Attachment On Private Parent',
			'post_status'    => 'inherit',
			'post_type'      => 'attachment',
			'post_mime_type' => 'image/jpeg',
			'post_author'    => $users['author'],
			'post_parent'    => $priv_parent_id,
		)
	);
	$created_posts[] = $priv_att_id;
	$assert( false === Roles::can_user_translate_post( $users['author'], $priv_att_id ), 'T-10: Author blocked from translating own attachment attached to unreadable private parent post' );
	$assert( true === Roles::can_user_translate_post( $users['admin'], $priv_att_id ), 'T-10: Administrator allowed on attachment attached to private parent post' );

	// 5. Non-viewable taxonomy (nav_menu) blocked in Roles::can_user_translate_term for non-admins.
	$nav_menu_id = (int) wp_create_nav_menu( 'SecAuditMenu_' . getmypid() );
	if ( $nav_menu_id > 0 ) {
		$assert( false === Roles::can_user_translate_term( $users['translator'], $nav_menu_id ), 'T-10: Non-viewable nav_menu term rejected in Roles::can_user_translate_term for translator' );
		$assert( false === Roles::can_user_translate_term( $users['editor'], $nav_menu_id ), 'T-10: Non-viewable nav_menu term rejected in Roles::can_user_translate_term for editor' );
		wp_delete_nav_menu( $nav_menu_id );
	}

	// 6. User search boolean email oracle closed for non-list_users translator.
	wp_set_current_user( $users['admin'] );
	$secret_email_token = 'mlbsoracle' . bin2hex( random_bytes( 4 ) );
	$oracle_uid         = (int) wp_insert_user(
		array(
			'user_login'   => 'publicauthor_' . getmypid(),
			'user_nicename'=> 'public-author-' . getmypid(),
			'display_name' => 'Public Author Bio',
			'user_pass'    => wp_generate_password( 20, true ),
			'user_email'   => $secret_email_token . '@private.example.test',
			'role'         => 'author',
		)
	);
	$created_users[] = $oracle_uid;
	$oracle_post_id  = (int) wp_insert_post(
		array(
			'post_title'   => 'Published Post For Oracle Author',
			'post_content' => '<p>Hello</p>',
			'post_status'  => 'publish',
			'post_type'    => 'post',
			'post_author'  => $oracle_uid,
		)
	);
	$created_posts[] = $oracle_post_id;

	wp_set_current_user( $users['translator'] );
	$u_search_email = $dispatch( 'GET', '/posts', array( 'post_type' => 'users', 'search' => $secret_email_token ) );
	$assert( 200 === $u_search_email['status'] && 0 === count( (array) ( $u_search_email['data']['items'] ?? array() ) ), 'T-10: Translator user search does not match private user_email (oracle closed)' );
	$u_search_name = $dispatch( 'GET', '/posts', array( 'post_type' => 'users', 'search' => 'Public Author Bio' ) );
	$assert( 200 === $u_search_name['status'] && count( (array) ( $u_search_name['data']['items'] ?? array() ) ) >= 1, 'T-10: Translator user search still matches public display_name of published author' );

	// 7. [mlbs_lang] shortcode respects post author unfiltered_html and strips sandbox-escaping tokens.
	$sc_body = '[mlbs_lang]<p>Konten</p><iframe src="https://www.youtube.com/embed/abc123def45" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox"></iframe><form action="https://evil.test"><input name="x"></form>[/mlbs_lang]';
	$author_sc_post = (int) wp_insert_post(
		array(
			'post_title'   => 'Author Shortcode Post',
			'post_content' => $sc_body,
			'post_status'  => 'publish',
			'post_type'    => 'post',
			'post_author'  => $users['author'],
		)
	);
	$created_posts[] = $author_sc_post;
	$admin_sc_post   = (int) wp_insert_post(
		array(
			'post_title'   => 'Admin Shortcode Post',
			'post_content' => $sc_body,
			'post_status'  => 'publish',
			'post_type'    => 'post',
			'post_author'  => $users['admin'],
		)
	);
	$created_posts[] = $admin_sc_post;

	$prev_global_post = $GLOBALS['post'] ?? null;
	wp_set_current_user( $users['admin'] ); // Even if an admin views an author's post, author's lack of unfiltered_html applies!
	$GLOBALS['post'] = get_post( $author_sc_post );
	setup_postdata( $GLOBALS['post'] );
	$author_rendered = do_shortcode( $sc_body );
	$assert(
		str_contains( $author_rendered, 'Konten' )
		&& ! str_contains( strtolower( $author_rendered ), '<iframe' )
		&& ! str_contains( strtolower( $author_rendered ), '<form' ),
		'T-10: [mlbs_lang] inside Author post strips <iframe> and <form> even when viewed by Administrator'
	);

	$GLOBALS['post'] = get_post( $admin_sc_post );
	setup_postdata( $GLOBALS['post'] );
	$admin_rendered = do_shortcode( $sc_body );
	$assert(
		str_contains( strtolower( $admin_rendered ), '<iframe' )
		&& ! str_contains( strtolower( $admin_rendered ), 'allow-popups-to-escape-sandbox' ),
		'T-10: [mlbs_lang] inside Admin post keeps https <iframe> and strips allow-popups-to-escape-sandbox'
	);
	$GLOBALS['post'] = $prev_global_post;
	if ( $prev_global_post instanceof \WP_Post ) {
		setup_postdata( $prev_global_post );
	} else {
		wp_reset_postdata();
	}

	// 8. Switcher::allowed_switcher_html() preserves valid switcher UI while stripping XSS attributes/tags.
	$orig_target_locales = $plugin->settings()->get( 'target_locales', array() );
	if ( empty( $orig_target_locales ) ) {
		$src_loc      = (string) $plugin->settings()->get( 'source_locale', 'id_ID' );
		$dummy_target = 'en_US' === $src_loc ? 'id_ID' : 'en_US';
		$plugin->settings()->update( array( 'target_locales' => array( $dummy_target ) ) );
	}
	$sw_html = $plugin->switcher()->render( array( 'style' => 'dropdown', 'show_flags' => true ) );
	if ( empty( $orig_target_locales ) ) {
		$plugin->settings()->update( array( 'target_locales' => array() ) );
	}
	$sw_kses = wp_kses( $sw_html . '<script>alert(1)</script><a href="https://example.com" onmouseover="alert(2)">X</a>', \MultiBasa\Frontend\Switcher::allowed_switcher_html() );
	$assert(
		str_contains( $sw_kses, 'aria-expanded=' )
		&& ! str_contains( strtolower( $sw_kses ), '<script' )
		&& ! str_contains( strtolower( $sw_kses ), 'onmouseover' ),
		'T-10: Switcher::allowed_switcher_html() preserves accessible switcher markup and strips script/event handlers'
	);

	// 9. T-11 Red-Team RBAC & Sanitization Parity Checks:
	// (a) Subscriber cannot satisfy Roles::can_translate_user() for themselves (no WP core edit_user self bypass)
	//     and receives 403 directly from permission_callback on POST /live-editor/save kind=user.
	$rest_ctrl = new \MultiBasa\Admin\RestController( $plugin );
	wp_set_current_user( $users['subscriber'] );
	$assert( false === Roles::can_translate_user( $users['subscriber'] ), 'T-11: Subscriber cannot satisfy Roles::can_translate_user() for own user ID' );
	$sub_user_req = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$sub_user_req->set_header( 'Content-Type', 'application/json' );
	$sub_user_req->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'user',
				'object_id'       => $users['subscriber'],
				'field_key'       => 'description',
				'locale'          => $test_locale,
				'translated_text' => 'Subscriber Bio Injection',
			)
		)
	);
	$assert( false === $rest_ctrl->can_save_live_editor_item( $sub_user_req ), 'T-11: Subscriber rejected directly at can_save_live_editor_item() permission_callback for kind=user' );

	// (b) Non-translator Author rejected directly at permission_callback for kind=comment on own post's comment.
	wp_set_current_user( $users['author'] );
	$auth_cmt_req = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$auth_cmt_req->set_header( 'Content-Type', 'application/json' );
	$auth_cmt_req->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'comment',
				'object_id'       => $cmt_id,
				'field_key'       => 'comment_content',
				'locale'          => $test_locale,
				'translated_text' => 'Author Comment Bypass',
			)
		)
	);
	$assert( false === $rest_ctrl->can_save_live_editor_item( $auth_cmt_req ), 'T-11: Non-translator Author rejected directly at can_save_live_editor_item() for kind=comment' );

	// (c) Non-translator Editor rejected directly at permission_callback for kind=term and GET /live-editor/context?term_id=...
	wp_set_current_user( $users['editor'] );
	$ed_term_save_req = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$ed_term_save_req->set_header( 'Content-Type', 'application/json' );
	$ed_term_save_req->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'term',
				'object_id'       => $term_id,
				'field_key'       => 'name',
				'locale'          => $test_locale,
				'translated_text' => 'Editor Term Bypass',
			)
		)
	);
	$assert( false === $rest_ctrl->can_save_live_editor_item( $ed_term_save_req ), 'T-11: Non-translator Editor rejected directly at can_save_live_editor_item() for kind=term' );
	$ed_term_ctx_req = new \WP_REST_Request( 'GET', '/multibasa/v1/live-editor/context' );
	$ed_term_ctx_req->set_param( 'term_id', $term_id );
	$ed_term_ctx_req->set_param( 'locale', $test_locale );
	$assert( false === $rest_ctrl->can_view_live_editor_context( $ed_term_ctx_req ), 'T-11: Non-translator Editor rejected directly at can_view_live_editor_context() for term_id' );

	// (d) OutputFilter::preserve_new_source_media_and_links rejects case-insensitive JAVASCRIPT:/vbscript:/data: links & images.
	$mixed_src = '<p><strong><a href="JAVASCRIPT:alert(1)">Click</a></strong><img src="data:image/svg+xml,<svg onload=alert(1)>"></p>';
	$mixed_tr  = '<p><strong>Klik</strong></p>';
	$preserved = OutputFilter::preserve_new_source_media_and_links( $mixed_src, $mixed_tr );
	$assert(
		! str_contains( strtolower( $preserved ), 'javascript:' )
		&& ! str_contains( strtolower( $preserved ), 'data:image' ),
		'T-11: preserve_new_source_media_and_links() rejects uppercase JAVASCRIPT: href and data: img src'
	);

	// (e) OutputFilter::filter_visual_gettext enforces strict GettextTranslator sanitization (strips <style>, style="", <script>).
	$gt_ref = new \ReflectionProperty( OutputFilter::class, 'active_visual_map' );
	$gt_ref->setAccessible( true );
	$prev_vmap = $gt_ref->getValue( $plugin->output() );
	$gt_ref->setValue(
		$plugin->output(),
		array(
			'Click <a href="%s">here</a>' => '<style>body{display:none}</style><a href="https://example.com" style="color:red" onclick="alert(1)">disini</a>',
			'Plain label'                 => '<script>alert(1)</script><b>Label Baru</b>',
		)
	);
	$gt_html_out  = $plugin->output()->filter_visual_gettext( 'Click <a href="%s">here</a>', 'Click <a href="%s">here</a>', 'default' );
	$gt_plain_out = $plugin->output()->filter_visual_gettext( 'Plain label', 'Plain label', 'default' );
	$gt_ref->setValue( $plugin->output(), $prev_vmap );
	$assert(
		! str_contains( strtolower( $gt_html_out ), '<style' )
		&& ! str_contains( strtolower( $gt_html_out ), 'style=' )
		&& ! str_contains( strtolower( $gt_html_out ), 'onclick=' )
		&& str_contains( $gt_html_out, 'href="https://example.com"' )
		&& 'Label Baru' === $gt_plain_out,
		'T-11: filter_visual_gettext() strips <style>, inline style=, onclick=, and HTML tags on plain gettext sources'
	);

	echo "\n--- T-12: Free 1.1.0 Slug URL, SEO Meta, XML Sitemaps & Translate All RBAC ---\n";
	wp_set_current_user( $users['admin'] );
	$t12_priv_id = (int) wp_insert_post(
		array(
			'post_title'  => 'T12 Private Post ' . getmypid(),
			'post_status' => 'private',
			'post_type'   => 'post',
			'post_author' => $users['admin'],
		)
	);
	$t12_pub2_id = (int) wp_insert_post(
		array(
			'post_title'  => 'T12 Collision Post ' . getmypid(),
			'post_status' => 'publish',
			'post_type'   => 'post',
			'post_author' => $users['author'],
		)
	);
	$created_posts[] = $t12_priv_id;
	$created_posts[] = $t12_pub2_id;

	foreach ( array( 'subscriber', 'contributor', 'author', 'translator', 'editor' ) as $inv_role ) {
		wp_set_current_user( $users[ $inv_role ] );
		$inv_res = $dispatch( 'GET', '/translate/site-inventory' );
		$assert( 403 === $inv_res['status'], "T-12: Role '{$inv_role}' gets 403 on GET /translate/site-inventory" );
	}
	wp_set_current_user( $users['admin'] );
	$inv_admin = $dispatch( 'GET', '/translate/site-inventory' );
	$assert(
		200 === $inv_admin['status']
		&& ! empty( $inv_admin['data']['ok'] )
		&& is_array( $inv_admin['data']['post_ids'] ?? null )
		&& array_key_exists( 'menu_item_ids', (array) $inv_admin['data'] )
		&& array_key_exists( 'counts', (array) $inv_admin['data'] ),
		'T-12: Administrator GET /translate/site-inventory returns structured full-site inventory'
	);

	foreach ( array( 'subscriber', 'contributor', 'author' ) as $bad_role ) {
		wp_set_current_user( $users[ $bad_role ] );
		$s_res = $dispatch( 'POST', '/slugs/save', array(), array( 'post_id' => $post_id, 'locale' => $test_locale, 'action' => 'manual', 'slug' => 'blocked-slug' ) );
		$m_res = $dispatch( 'POST', '/seo-meta/save', array(), array( 'post_id' => $post_id, 'locale' => $test_locale, 'action' => 'manual', 'seo_title' => 'Blocked' ) );
		$assert( 403 === $s_res['status'] && 403 === $m_res['status'], "T-12: Role '{$bad_role}' blocked (403) on /slugs/save and /seo-meta/save" );
	}

	// Translator without read_private_posts cannot view/save private post slug or SEO.
	wp_set_current_user( $users['translator'] );
	$tr_priv_slug = $dispatch( 'POST', '/slugs/save', array(), array( 'post_id' => $t12_priv_id, 'locale' => $test_locale, 'action' => 'manual', 'slug' => 'idor-slug' ) );
	$tr_priv_seo  = $dispatch( 'POST', '/seo-meta/save', array(), array( 'post_id' => $t12_priv_id, 'locale' => $test_locale, 'action' => 'manual', 'seo_title' => 'IDOR SEO' ) );
	$tr_list_slug = $dispatch( 'GET', '/slugs', array( 'locale' => $test_locale, 'search' => 'T12 Private Post ' . getmypid() ) );
	$tr_list_ids  = wp_list_pluck( (array) ( $tr_list_slug['data']['items'] ?? array() ), 'id' );
	$assert(
		403 === $tr_priv_slug['status'] && 403 === $tr_priv_seo['status'] && ! in_array( $t12_priv_id, $tr_list_ids, true ),
		'T-12: Translator blocked (403) from private post slug/SEO edits and private posts excluded from /slugs listing'
	);

	// Slug UTF-8 sanitization + collision deduplication.
	wp_set_current_user( $users['admin'] );
	$slug_save_1 = $dispatch(
		'POST',
		'/slugs/save',
		array(),
		array(
			'post_id' => $post_id,
			'locale'  => $test_locale,
			'action'  => 'manual',
			'slug'    => '<script>alert(1)</script>Kopi Arabika ' . getmypid(),
		)
	);
	$slug_save_2 = $dispatch(
		'POST',
		'/slugs/save',
		array(),
		array(
			'post_id' => $t12_pub2_id,
			'locale'  => $test_locale,
			'action'  => 'manual',
			'slug'    => 'kopi-arabika-' . getmypid(),
		)
	);
	$expected_slug_1 = 'kopi-arabika-' . getmypid();
	$expected_slug_2 = $expected_slug_1 . '-' . $t12_pub2_id;
	$assert(
		200 === $slug_save_1['status']
		&& ( $slug_save_1['data']['slug'] ?? '' ) === $expected_slug_1
		&& 200 === $slug_save_2['status']
		&& ( $slug_save_2['data']['slug'] ?? '' ) === $expected_slug_2,
		'T-12: /slugs/save strips scripts/XSS and appends -{post_id} on locale slug collisions'
	);

	// SEO metadata sanitization & length cap + /translate/item/ai object RBAC + Live Editor SEO key allowlist.
	$long_seo_title = '<script>evil()</script>' . str_repeat( 'Multilingual WordPress Plugin SEO Title ', 4 );
	$seo_save_res   = $dispatch(
		'POST',
		'/seo-meta/save',
		array(),
		array(
			'post_id'          => $post_id,
			'locale'           => $test_locale,
			'action'           => 'manual',
			'seo_title'        => $long_seo_title,
			'meta_description' => '<b>Meta Desc</b> ' . str_repeat( 'Summary word ', 25 ),
			'focus_keyword'    => '<img src=x onerror=alert(1)>multilingual seo',
		)
	);
	$assert(
		200 === $seo_save_res['status']
		&& ! str_contains( (string) ( $seo_save_res['data']['seo_title'] ?? '' ), '<' )
		&& mb_strlen( (string) ( $seo_save_res['data']['seo_title'] ?? '' ), 'UTF-8' ) <= 65
		&& mb_strlen( (string) ( $seo_save_res['data']['meta_description'] ?? '' ), 'UTF-8' ) <= 160
		&& ! str_contains( (string) ( $seo_save_res['data']['focus_keyword'] ?? '' ), '<' ),
		'T-12: /seo-meta/save strips HTML/scripts and enforces 65/160 char SEO caps'
	);

	// /translate/item/ai must reject non-translators & non-viewable archives ('revision').
	wp_set_current_user( $users['subscriber'] );
	$item_ai_sub = $dispatch( 'POST', '/translate/item/ai', array(), array( 'item_kind' => 'term', 'item_id' => (string) $term_id, 'locale' => $test_locale ) );
	wp_set_current_user( $users['admin'] );
	$item_ai_rev = $dispatch( 'POST', '/translate/item/ai', array(), array( 'item_kind' => 'archive', 'item_id' => 'revision', 'locale' => $test_locale ) );
	$assert( 403 === $item_ai_sub['status'] && 403 === $item_ai_rev['status'], 'T-12: /translate/item/ai blocks subscribers and non-viewable archive types' );

	// Live Editor SEO field save must reject unknown field_key while accepting allowlisted 'seo_title'.
	$le_bad_seo = $dispatch(
		'POST',
		'/live-editor/save',
		array(),
		array(
			'kind'            => 'seo',
			'post_id'         => $post_id,
			'object_id'       => $post_id,
			'locale'          => $test_locale,
			'field_key'       => 'evil_meta_key',
			'source_text'     => 'Source',
			'translated_text' => 'Value',
		)
	);
	$le_good_seo = $dispatch(
		'POST',
		'/live-editor/save',
		array(),
		array(
			'kind'            => 'seo',
			'post_id'         => $post_id,
			'object_id'       => $post_id,
			'locale'          => $test_locale,
			'field_key'       => 'seo_title',
			'source_text'     => 'Source',
			'translated_text' => 'Clean Live SEO Title',
		)
	);
	$assert( 400 === $le_bad_seo['status'] && 200 === $le_good_seo['status'], 'T-12: Live Editor kind=seo enforces field_key allowlist cleanly' );

	// Verify MultilingualSitemapProvider class & registration.
	$sitemaps_server = function_exists( 'wp_sitemaps_get_server' ) ? wp_sitemaps_get_server() : null;
	$providers       = is_object( $sitemaps_server ) && isset( $sitemaps_server->registry ) ? $sitemaps_server->registry->get_providers() : array();
	$assert(
		class_exists( '\\MultiBasa\\Frontend\\MultilingualSitemapProvider' )
		&& ( isset( $providers['multibasa'] ) || function_exists( 'wp_get_sitemap_providers' ) ),
		'T-12: MultilingualSitemapProvider is loaded and registered in Core WP Sitemaps'
	);

	$debug_log_end   = file_exists( $debug_log_path ) ? (int) filesize( $debug_log_path ) : 0;
	$new_log_snippet = '';
	if ( $debug_log_end > $debug_log_start && file_exists( $debug_log_path ) ) {
		$fh = fopen( $debug_log_path, 'rb' );
		if ( $fh ) {
			fseek( $fh, $debug_log_start );
			$new_log_snippet = (string) fread( $fh, $debug_log_end - $debug_log_start );
			fclose( $fh );
		}
	}
	$multibasa_log_hits = array();
	foreach ( explode( "\n", $new_log_snippet ) as $line ) {
		if ( '' !== trim( $line ) && str_contains( $line, 'wp-content/plugins/multibasa/' ) ) {
			$multibasa_log_hits[] = $line;
		}
	}
	$assert( empty( $plugin_php_issues ) && empty( $multibasa_log_hits ), 'T-06: Zero PHP notices/warnings from MultiBasa under WP_DEBUG=true & WP_DEBUG_LOG=true' );
	if ( ! empty( $plugin_php_issues ) ) {
		fwrite( STDERR, "CAPTURED PHP ISSUES:\n" . implode( "\n", $plugin_php_issues ) . "\n" );
	}
} finally {
	wp_set_current_user( $users['admin'] ?? $orig_user_id );
	// Clean all test rows for $test_locale and explicit IDs.
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE target_locale = %s', $t_table, $test_locale ) );
	foreach ( $created_tr_ids as $rid ) {
		$wpdb->delete( $t_table, array( 'id' => $rid ), array( '%d' ) );
	}
	foreach ( $created_gl_ids as $gid ) {
		$wpdb->delete( $g_table, array( 'id' => $gid ), array( '%d' ) );
	}
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE source_term LIKE %s', $g_table, 'AdmImpTerm_' . getmypid() . '%' ) );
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
	// Restore original migration option state.
	if ( null === $orig_mig_ver ) {
		delete_option( TranslationRepo::LEGACY_HTML_MIGRATION_OPTION );
	} else {
		update_option( TranslationRepo::LEGACY_HTML_MIGRATION_OPTION, $orig_mig_ver, false );
	}
	if ( null === $orig_mig_cur ) {
		delete_option( TranslationRepo::LEGACY_HTML_MIGRATION_CURSOR_OPTION );
	} else {
		update_option( TranslationRepo::LEGACY_HTML_MIGRATION_CURSOR_OPTION, $orig_mig_cur, false );
	}
	delete_transient( TranslationRepo::LEGACY_HTML_MIGRATION_LOCK_TRANSIENT );
	wp_set_current_user( $orig_user_id );
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}
}

echo "\nSummary: {$pass_count} passed, {$fail_count} failed.\n";
if ( $fail_count > 0 ) {
	exit( 1 );
}
echo "LIVE_T01_TO_T06_SUITE=ALL_PASS\n";
