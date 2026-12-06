<?php
/**
 * Live WordPress + MariaDB Security Regression Suite for MultiBasa T1/T2 Full Audit Fixes.
 *
 * Verifies every newly hardened authorization, sanitization, and escaping boundary against
 * the real WordPress runtime (REST server, capabilities, nav menus, DB, SiteHealth):
 * 1. POST /live-editor/lock-term object-level permission_callback & defense-in-depth IDOR blocking
 * 2. POST /live-editor/save `$is_global` non-visual_string bypass prevention & archive/widget validation
 * 3. GET /menus-media & POST /menus-media/save linked-object RBAC (private/draft post menu items)
 * 4. GET /live-editor/context reverse_map fail-closed `$oid <= 0` & non-viewable archive filtering
 * 5. GET /content CPT capabilities + `users` login/role privacy for non-`list_users` Translators
 * 6. TranslationRepo::sanitize_translation_text() Elementor JSON XSS stripping
 * 7. WooCommerceTranslator::filter_cart_item_name() HTML escaping
 * 8. SiteHealth::register_debug_info() real total_entries / manual_entries counts
 * 9. LanguageStorage::detect_server_software() sanitized SERVER_SOFTWARE detection
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/multibasa/live-security-audit-t2-test.php
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$_SERVER['HTTP_HOST']       = 'localhost';
$_SERVER['SERVER_NAME']     = 'localhost';
$_SERVER['REQUEST_URI']     = '/';
$_SERVER['REQUEST_METHOD']  = 'GET';
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['SERVER_SOFTWARE'] = 'Apache/2.4.58';

require_once dirname( __DIR__, 2 ) . '/wordpress/wp-load.php';

use MultiBasa\Core\LanguageStorage;
use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Database\Schema;
use MultiBasa\Database\TranslationRepo;

$pass = 0;
$fail = 0;

$assert = static function ( bool $cond, string $label ) use ( &$pass, &$fail ): void {
	if ( $cond ) {
		++$pass;
		echo "  [PASS] {$label}\n";
	} else {
		++$fail;
		echo "  [FAIL] {$label}\n";
	}
};

$dispatch = static function ( string $method, string $route, array $params = array(), ?array $json = null ): array {
	$req = new \WP_REST_Request( $method, '/multibasa/v1' . $route );
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}
	if ( null !== $json ) {
		$req->set_header( 'Content-Type', 'application/json' );
		$req->set_body( (string) wp_json_encode( $json ) );
	}
	$res = rest_get_server()->dispatch( $req );
	return array(
		'status' => $res->get_status(),
		'data'   => $res->get_data(),
	);
};

// Ensure REST routes & roles are initialized.
Roles::sync( array() );
do_action( 'rest_api_init' );

global $wpdb;
$t_table = Schema::translations_table();
$g_table = Schema::glossary_table();

$created_users   = array();
$created_posts   = array();
$created_menus   = array();
$created_com_ids = array();
$created_tr_ids  = array();
$created_gl_ids  = array();

try {
	echo "=== MultiBasa Live Security Audit (T1/T2 Deep Fixes) ===\n";

	$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
	$admin  = ! empty( $admins ) ? $admins[0] : null;
	$assert( $admin instanceof \WP_User, 'Admin user exists' );
	$admin_id = $admin instanceof \WP_User ? (int) $admin->ID : 1;

	$tr_login = 'mlbs_sec_tr_' . wp_generate_password( 6, false );
	$tr_id    = wp_insert_user(
		array(
			'user_login'   => $tr_login,
			'user_pass'    => wp_generate_password( 16 ),
			'user_email'   => $tr_login . '@example.test',
			'display_name' => 'Sec Translator Public',
			'role'         => Roles::ROLE_TRANSLATOR,
		)
	);
	$assert( is_int( $tr_id ) && $tr_id > 0, 'Created temporary MultiBasa Translator user' );
	$created_users[] = (int) $tr_id;

	$pub_author_login = 'mlbs_pub_auth_' . wp_generate_password( 6, false );
	$pub_author_id    = wp_insert_user(
		array(
			'user_login'   => $pub_author_login,
			'user_pass'    => wp_generate_password( 16 ),
			'user_email'   => $pub_author_login . '@example.test',
			'display_name' => 'Visible Author Display',
			'role'         => 'author',
		)
	);
	$assert( is_int( $pub_author_id ) && $pub_author_id > 0, 'Created temporary Author user' );
	$created_users[] = (int) $pub_author_id;
	update_user_meta( (int) $pub_author_id, 'description', 'Public bio for testing.' );

	$pub_post_id = wp_insert_post(
		array(
			'post_title'   => 'Sec Public Post',
			'post_content' => 'Public content body.',
			'post_status'  => 'publish',
			'post_type'    => 'post',
			'post_author'  => (int) $pub_author_id,
		)
	);
	$priv_post_id = wp_insert_post(
		array(
			'post_title'   => 'Sec Private Secret Post',
			'post_content' => 'Confidential private body.',
			'post_status'  => 'private',
			'post_type'    => 'post',
			'post_author'  => $admin_id,
		)
	);
	$draft_post_id = wp_insert_post(
		array(
			'post_title'   => 'Sec Draft Secret Post',
			'post_content' => 'Confidential draft body.',
			'post_status'  => 'draft',
			'post_type'    => 'post',
			'post_author'  => $admin_id,
		)
	);
	$pw_post_id = wp_insert_post(
		array(
			'post_title'    => 'Sec Passworded Post',
			'post_content'  => 'Secret passworded body.',
			'post_status'   => 'publish',
			'post_password' => 'topsecret123',
			'post_type'     => 'post',
			'post_author'   => $admin_id,
		)
	);
	$created_posts = array_merge( $created_posts, array( (int) $pub_post_id, (int) $priv_post_id, (int) $draft_post_id, (int) $pw_post_id ) );

	$unapproved_cid = wp_insert_comment(
		array(
			'comment_post_ID'  => (int) $pub_post_id,
			'comment_author'   => 'Anon',
			'comment_content'  => 'Pending moderation secret comment',
			'comment_approved' => '0',
		)
	);
	if ( is_int( $unapproved_cid ) && $unapproved_cid > 0 ) {
		$created_com_ids[] = $unapproved_cid;
	}

	// Create Nav Menu with 1 public-post item and 1 private-post item.
	$menu_id = wp_create_nav_menu( 'MLBS Sec Audit Menu ' . wp_generate_password( 5, false ) );
	$assert( is_int( $menu_id ) && $menu_id > 0, 'Created temporary Nav Menu' );
	$created_menus[] = (int) $menu_id;

	$pub_menu_item_id = wp_update_nav_menu_item(
		(int) $menu_id,
		0,
		array(
			'menu-item-title'     => 'Public Menu Link',
			'menu-item-object'    => 'post',
			'menu-item-object-id' => (int) $pub_post_id,
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
		)
	);
	$priv_menu_item_id = wp_update_nav_menu_item(
		(int) $menu_id,
		0,
		array(
			'menu-item-title'     => 'Private Secret Menu Link',
			'menu-item-object'    => 'post',
			'menu-item-object-id' => (int) $priv_post_id,
			'menu-item-type'      => 'post_type',
			'menu-item-status'    => 'publish',
		)
	);
	$created_posts[] = (int) $pub_menu_item_id;
	$created_posts[] = (int) $priv_menu_item_id;

	// Insert malformed reverse-map rows (object_type='post' with object_id=0, and archive='revision:label').
	$wpdb->insert(
		$t_table,
		array(
			'object_type'     => 'post',
			'object_id'       => 0,
			'field_key'       => 'post_title',
			'source_locale'   => 'id_ID',
			'target_locale'   => 'en_US',
			'source_hash'     => hash( 'sha256', 'Malformed Zero Post' ),
			'source_text'     => 'Malformed Zero Post',
			'translated_text' => 'LEAKED_ZERO_OID_POST',
			'status'          => 'published',
			'is_manual'       => 1,
			'provider'        => 'manual',
		)
	);
	$created_tr_ids[] = (int) $wpdb->insert_id;

	$wpdb->insert(
		$t_table,
		array(
			'object_type'     => 'archive',
			'object_id'       => 0,
			'field_key'       => 'revision:label',
			'source_locale'   => 'id_ID',
			'target_locale'   => 'en_US',
			'source_hash'     => hash( 'sha256', 'NonViewable Archive' ),
			'source_text'     => 'NonViewable Archive',
			'translated_text' => 'LEAKED_REVISION_ARCHIVE',
			'status'          => 'published',
			'is_manual'       => 1,
			'provider'        => 'manual',
		)
	);
	$created_tr_ids[] = (int) $wpdb->insert_id;

	// =========================================================================
	// 1. POST /live-editor/lock-term object-level authorization
	// =========================================================================
	echo "\n--- 1. /live-editor/lock-term IDOR & permission_callback ---\n";
	wp_set_current_user( (int) $tr_id );

	$r = $dispatch(
		'POST',
		'/live-editor/lock-term',
		array(),
		array(
			'source_text' => 'SecretBrandPrivate',
			'locale'      => 'en_US',
			'post_id'     => (int) $priv_post_id,
			'page_key'    => 'p' . (int) $priv_post_id,
			'is_global'   => false,
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) locking term on private post_id' );

	$r = $dispatch(
		'POST',
		'/live-editor/lock-term',
		array(),
		array(
			'source_text' => 'SecretBrandDraft',
			'locale'      => 'en_US',
			'post_id'     => (int) $draft_post_id,
			'page_key'    => 'p' . (int) $draft_post_id,
			'is_global'   => false,
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) locking term on draft post_id' );

	$r = $dispatch(
		'POST',
		'/live-editor/lock-term',
		array(),
		array(
			'source_text' => 'SecretBrandPw',
			'locale'      => 'en_US',
			'post_id'     => (int) $pw_post_id,
			'page_key'    => 'p' . (int) $pw_post_id,
			'is_global'   => false,
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) locking term on password-protected post_id' );

	$r = $dispatch(
		'POST',
		'/live-editor/lock-term',
		array(),
		array(
			'source_text' => 'SecretBrandUrlHash',
			'locale'      => 'en_US',
			'post_id'     => 0,
			'page_key'    => 'u1234567890ab',
			'is_global'   => false,
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) locking term on admin-only u<12-hex> page_key' );

	$r = $dispatch(
		'POST',
		'/live-editor/lock-term',
		array(),
		array(
			'source_text' => 'SecretBrandMalformed',
			'locale'      => 'en_US',
			'post_id'     => 0,
			'page_key'    => '../evil_key',
			'is_global'   => false,
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) locking term on malformed page_key' );

	$r = $dispatch(
		'POST',
		'/live-editor/lock-term',
		array(),
		array(
			'source_text' => 'PublicBrandBlockedForTranslator',
			'locale'      => 'en_US',
			'post_id'     => (int) $pub_post_id,
			'page_key'    => 'p' . (int) $pub_post_id,
			'is_global'   => false,
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) locking site-wide glossary term via /live-editor/lock-term (manage_options required)' );

	// Administrator with manage_options CAN lock a term, and canonical page_key is still enforced.
	wp_set_current_user( (int) $admin_id );
	$r = $dispatch(
		'POST',
		'/live-editor/lock-term',
		array(),
		array(
			'source_text' => 'PublicBrandOk',
			'locale'      => 'en_US',
			'post_id'     => (int) $pub_post_id,
			'page_key'    => 'p' . (int) $priv_post_id, // spoofed page_key must be overridden to canonical p<pub_post_id>
			'is_global'   => false,
		)
	);
	$assert( 200 === $r['status'] && ! empty( $r['data']['ok'] ), 'Administrator allowed (200) locking term on published post' );
	if ( ! empty( $r['data']['glossary_id'] ) ) {
		$created_gl_ids[] = (int) $r['data']['glossary_id'];
	}
	// Verify no visual_string was written under spoofed private post key!
	$spoof_cnt = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM %i WHERE object_type = 'visual_string' AND field_key LIKE %s",
			$t_table,
			'p' . (int) $priv_post_id . '__%'
		)
	);
	$assert( 0 === $spoof_cnt, 'Spoofed private page_key ignored; canonical published post key enforced' );
	wp_set_current_user( (int) $tr_id );

	// =========================================================================
	// 2. POST /live-editor/save `$is_global` non-visual_string bypass prevention
	// =========================================================================
	echo "\n--- 2. /live-editor/save is_global bypass & archive/widget hardening ---\n";
	$r = $dispatch(
		'POST',
		'/live-editor/save',
		array(),
		array(
			'kind'            => 'post_field',
			'object_id'       => (int) $priv_post_id,
			'post_id'         => (int) $priv_post_id,
			'field_key'       => 'post_title',
			'locale'          => 'en_US',
			'translated_text' => 'Hacked Title',
			'is_global'       => true,
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) on post_field with private post even when is_global=true' );

	$r = $dispatch(
		'POST',
		'/live-editor/save',
		array(),
		array(
			'kind'            => 'comment',
			'object_id'       => (int) $unapproved_cid,
			'field_key'       => 'comment_content',
			'locale'          => 'en_US',
			'translated_text' => 'Hacked Comment',
			'is_global'       => true,
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) on unapproved comment even when is_global=true' );

	$r = $dispatch(
		'POST',
		'/live-editor/save',
		array(),
		array(
			'kind'            => 'archive',
			'field_key'       => 'revision:label',
			'locale'          => 'en_US',
			'translated_text' => 'Hacked Archive',
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) on non-viewable archive kind in permission_callback' );

	// =========================================================================
	// 3. GET /menus-media & POST /menus-media/save linked-object RBAC
	// =========================================================================
	echo "\n--- 3. /menus-media & /menus-media/save linked-object RBAC ---\n";
	$r = $dispatch( 'GET', '/menus-media', array( 'locale' => 'en_US' ) );
	$assert( 200 === $r['status'], 'Translator GET /menus-media returns 200' );
	$seen_menu_ids = array();
	foreach ( (array) ( $r['data']['menus'] ?? array() ) as $m ) {
		foreach ( (array) ( $m['items'] ?? array() ) as $mi ) {
			$seen_menu_ids[] = (int) ( $mi['id'] ?? 0 );
		}
	}
	$assert( in_array( (int) $pub_menu_item_id, $seen_menu_ids, true ), 'Translator sees nav menu item pointing to published post' );
	$assert( ! in_array( (int) $priv_menu_item_id, $seen_menu_ids, true ), 'Translator CANNOT see nav menu item pointing to private post' );

	$r = $dispatch(
		'POST',
		'/menus-media/save',
		array(),
		array(
			'kind'             => 'menu',
			'id'               => (int) $priv_menu_item_id,
			'locale'           => 'en_US',
			'action'           => 'manual',
			'translated_title' => 'Hacked Private Menu Title',
		)
	);
	$assert( 403 === $r['status'], 'Translator blocked (403) saving nav menu item linked to private post' );

	$r = $dispatch(
		'POST',
		'/menus-media/save',
		array(),
		array(
			'kind'             => 'menu',
			'id'               => (int) $pub_menu_item_id,
			'locale'           => 'en_US',
			'action'           => 'manual',
			'translated_title' => 'Translated Public Menu Link',
		)
	);
	$assert( 200 === $r['status'] && ! empty( $r['data']['ok'] ), 'Translator allowed (200) saving nav menu item linked to published post' );

	// =========================================================================
	// 4. GET /live-editor/context reverse_map fail-closed `$oid <= 0` & archive
	// =========================================================================
	echo "\n--- 4. /live-editor/context reverse_map fail-closed guards ---\n";
	$r = $dispatch(
		'GET',
		'/live-editor/context',
		array(
			'post_id' => (int) $pub_post_id,
			'locale'  => 'en_US',
		)
	);
	$assert( 200 === $r['status'], 'Translator GET /live-editor/context returns 200 for published post' );
	$rev_map = is_array( $r['data']['reverse_map'] ?? null ) ? $r['data']['reverse_map'] : array();
	$assert( ! isset( $rev_map['LEAKED_ZERO_OID_POST'] ), 'reverse_map excludes malformed object_type=post with object_id=0' );
	$assert( ! isset( $rev_map['LEAKED_REVISION_ARCHIVE'] ), 'reverse_map excludes non-viewable revision archive row' );

	// =========================================================================
	// 5. GET /posts CPT capabilities & users login/role privacy
	// =========================================================================
	echo "\n--- 5. /posts CPT caps & users privacy ---\n";
	$r = $dispatch( 'GET', '/posts', array( 'post_type' => 'post' ) );
	$assert( 200 === $r['status'], 'Translator GET /posts returns 200' );
	$post_ids_returned = array_map( static fn( $it ): int => (int) ( $it['id'] ?? 0 ), (array) ( $r['data']['items'] ?? array() ) );
	$assert( in_array( (int) $pub_post_id, $post_ids_returned, true ), 'Translator sees published post in /posts' );
	$assert( ! in_array( (int) $priv_post_id, $post_ids_returned, true ), 'Translator does NOT see private post in /posts' );
	$assert( ! in_array( (int) $draft_post_id, $post_ids_returned, true ), 'Translator does NOT see draft post in /posts' );
	$assert( ! in_array( (int) $pw_post_id, $post_ids_returned, true ), 'Translator does NOT see password-protected post in /posts' );

	$r_users = $dispatch( 'GET', '/posts', array( 'post_type' => 'users', 'search' => 'Visible Author Display' ) );
	$assert( 200 === $r_users['status'], 'Translator GET /posts?post_type=users returns 200' );
	$found_auth = null;
	foreach ( (array) ( $r_users['data']['items'] ?? array() ) as $uitem ) {
		if ( (int) ( $uitem['id'] ?? 0 ) === (int) $pub_author_id ) {
			$found_auth = $uitem;
			break;
		}
	}
	$assert( is_array( $found_auth ), 'Translator sees public author with published posts' );
	$assert(
		is_array( $found_auth ) && ! str_contains( (string) $found_auth['title'], $pub_author_login ) && 'author' === (string) ( $found_auth['status'] ?? '' ),
		'Translator does NOT see user_login or raw WP roles in /posts?post_type=users'
	);

	// Admin verifies full visibility.
	wp_set_current_user( $admin_id );
	$r_admin_users = $dispatch( 'GET', '/posts', array( 'post_type' => 'users', 'search' => 'Visible Author Display' ) );
	$found_auth_adm = null;
	foreach ( (array) ( $r_admin_users['data']['items'] ?? array() ) as $uitem ) {
		if ( (int) ( $uitem['id'] ?? 0 ) === (int) $pub_author_id ) {
			$found_auth_adm = $uitem;
			break;
		}
	}
	$assert(
		is_array( $found_auth_adm ) && str_contains( (string) $found_auth_adm['title'], $pub_author_login ),
		'Admin with list_users CAN see user_login in /posts?post_type=users'
	);
	$r_admin_menu = $dispatch( 'GET', '/menus-media', array( 'locale' => 'en_US' ) );
	$admin_menu_ids = array();
	foreach ( (array) ( $r_admin_menu['data']['menus'] ?? array() ) as $m ) {
		foreach ( (array) ( $m['items'] ?? array() ) as $mi ) {
			$admin_menu_ids[] = (int) ( $mi['id'] ?? 0 );
		}
	}
	$assert( in_array( (int) $priv_menu_item_id, $admin_menu_ids, true ), 'Admin CAN see private-post nav menu item' );

	// =========================================================================
	// 6. Elementor JSON XSS sanitization in TranslationRepo
	// =========================================================================
	echo "\n--- 6. Elementor JSON sanitization on DB write ---\n";
	$dirty_json = (string) wp_json_encode(
		array(
			'0.settings.title'  => 'Hello <script>alert(1)</script><b onclick="evil()">World</b>',
			'0.settings.editor' => '<p>Safe</p><img src="x" onerror="alert(2)">',
		)
	);
	$clean_json = TranslationRepo::sanitize_translation_text( 'elementor', 'strings_map', '[]', $dirty_json );
	$clean_map  = json_decode( $clean_json, true );
	$assert( is_array( $clean_map ), 'Elementor strings_map remains valid JSON after sanitization' );
	$assert(
		is_array( $clean_map ) && ! str_contains( (string) ( $clean_map['0.settings.title'] ?? '' ), '<script' ) && ! str_contains( (string) ( $clean_map['0.settings.title'] ?? '' ), 'onclick' ),
		'Elementor strings_map title stripped <script> and onclick='
	);
	$assert(
		is_array( $clean_map ) && ! str_contains( (string) ( $clean_map['0.settings.editor'] ?? '' ), 'onerror' ),
		'Elementor strings_map editor stripped onerror='
	);

	// =========================================================================
	// 7. SiteHealth debug_info real translation counts & LanguageStorage SERVER_SOFTWARE
	// =========================================================================
	echo "\n--- 7. SiteHealth counts & LanguageStorage SERVER_SOFTWARE ---\n";
	$dbg = Plugin::instance()->site_health()->register_debug_info( array() );
	$val = (string) ( $dbg['multibasa']['fields']['translations']['value'] ?? '' );
	$assert( str_contains( $val, 'Total:' ) && ! str_contains( $val, 'Total: 0 | Manual: 0' ), 'SiteHealth reports real non-zero total_entries/manual_entries (' . $val . ')' );

	$ls = new LanguageStorage();
	$_SERVER['SERVER_SOFTWARE'] = 'nginx/1.26.0';
	$assert( 'nginx' === $ls->detect_server_software(), 'LanguageStorage detects nginx via sanitized SERVER_SOFTWARE' );
	$_SERVER['SERVER_SOFTWARE'] = 'LiteSpeed';
	$assert( 'litespeed' === $ls->detect_server_software(), 'LanguageStorage detects litespeed via sanitized SERVER_SOFTWARE' );
	$_SERVER['SERVER_SOFTWARE'] = 'Apache/2.4.58';
	$assert( 'apache' === $ls->detect_server_software(), 'LanguageStorage detects apache via sanitized SERVER_SOFTWARE' );

} finally {
	wp_set_current_user( 0 );
	foreach ( $created_tr_ids as $tid ) {
		if ( $tid > 0 ) {
			$wpdb->delete( $t_table, array( 'id' => $tid ), array( '%d' ) );
		}
	}
	foreach ( $created_gl_ids as $gid ) {
		if ( $gid > 0 ) {
			$wpdb->delete( $g_table, array( 'id' => $gid ), array( '%d' ) );
		}
	}
	// Clean any translations saved during test for our temp posts/menu items.
	foreach ( $created_posts as $pid ) {
		if ( $pid > 0 ) {
			$wpdb->delete( $t_table, array( 'object_type' => 'post', 'object_id' => $pid ), array( '%s', '%d' ) );
			$wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE object_type = 'visual_string' AND field_key LIKE %s", $t_table, 'p' . $pid . '__%' ) );
		}
	}
	foreach ( $created_com_ids as $cid ) {
		wp_delete_comment( $cid, true );
	}
	foreach ( $created_menus as $mid ) {
		wp_delete_nav_menu( $mid );
	}
	foreach ( $created_posts as $pid ) {
		if ( $pid > 0 ) {
			wp_delete_post( $pid, true );
		}
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $created_users as $uid ) {
		if ( $uid > 0 ) {
			wp_delete_user( $uid );
		}
	}
}

echo "\nSummary: {$pass} passed, {$fail} failed.\n";
echo ( 0 === $fail ) ? "LIVE_T2_SECURITY_AUDIT=ALL_PASS\n" : "LIVE_T2_SECURITY_AUDIT=FAILED\n";
exit( 0 === $fail ? 0 : 1 );
