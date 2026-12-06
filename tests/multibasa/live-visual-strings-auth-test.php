<?php
/**
 * Live WordPress + MariaDB End-to-End Object-Level Authorization Test Suite
 * for Visual Strings Manager & Live Visual Editor.
 *
 * Covers all 11 mandatory security & pagination scenarios with multiple translator accounts,
 * Administrator, non-delegated Author, Subscriber, and Anonymous contexts.
 * Cleans up 100% of test users, posts, terms, and database rows in `finally`.
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/multibasa/live-visual-strings-auth-test.php
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

require_once dirname( __DIR__, 2 ) . '/wordpress/wp-load.php';

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Database\Schema;
use MultiBasa\Database\TranslationRepo;

if ( ! class_exists( Plugin::class ) ) {
	fwrite( STDERR, "ERROR: MultiBasa plugin is not active in local WordPress.\n" );
	exit( 1 );
}

$assert = static function ( bool $cond, string $msg ): void {
	if ( ! $cond ) {
		throw new \RuntimeException( "ASSERTION FAILED: {$msg}" );
	}
};

$dispatch = static function ( string $method, string $route, array $query = array(), ?array $json = null ): \WP_REST_Response {
	$req = new \WP_REST_Request( $method, $route );
	foreach ( $query as $k => $v ) {
		$req->set_param( $k, $v );
	}
	if ( null !== $json ) {
		$req->set_header( 'Content-Type', 'application/json' );
		$req->set_body( (string) wp_json_encode( $json ) );
	}
	return rest_do_request( $req );
};

global $wpdb;
$table = Schema::translations_table();
$repo  = Plugin::instance()->translations();

$created_users   = array();
$created_posts   = array();
$created_terms   = array();
$created_row_ids = array();
$orig_user_id    = get_current_user_id();
$test_locale     = 'zz_TEST_' . getmypid(); // Dedicated synthetic locale isolated from site data for exact pagination counts.

// Register a real private non-public custom taxonomy for Scenario 5.
register_taxonomy(
	'mlbs_priv_tax_test',
	'post',
	array(
		'label'              => 'Private Internal Tax',
		'public'             => false,
		'publicly_queryable' => false,
		'show_ui'            => false,
		'rewrite'            => false,
	)
);

try {
	// Ensure roles are initialized cleanly.
	Roles::sync( array() );

	// Ensure REST server is initialized cleanly.
	rest_get_server();

	// Create actors:
	// 1. Administrator
	$admin_id = wp_insert_user(
		array(
			'user_login' => 'mlbs_vs_admin_' . getmypid(),
			'user_pass'  => wp_generate_password( 20, true ),
			'user_email' => 'mlbs_vs_admin_' . getmypid() . '@example.test',
			'role'       => 'administrator',
		)
	);
	$assert( ! is_wp_error( $admin_id ) && $admin_id > 0, 'Create admin user' );
	$created_users[] = (int) $admin_id;

	// 2. Translator A (Author delegated with mlbs_translate_content)
	$tr_a_id = wp_insert_user(
		array(
			'user_login' => 'mlbs_vs_tr_a_' . getmypid(),
			'user_pass'  => wp_generate_password( 20, true ),
			'user_email' => 'mlbs_vs_tr_a_' . getmypid() . '@example.test',
			'role'       => 'author',
		)
	);
	$assert( ! is_wp_error( $tr_a_id ) && $tr_a_id > 0, 'Create Translator A' );
	$created_users[] = (int) $tr_a_id;
	( new \WP_User( $tr_a_id ) )->add_cap( Roles::CAP_TRANSLATE );

	// 3. Translator B (Second distinct Author delegated with mlbs_translate_content)
	$tr_b_id = wp_insert_user(
		array(
			'user_login' => 'mlbs_vs_tr_b_' . getmypid(),
			'user_pass'  => wp_generate_password( 20, true ),
			'user_email' => 'mlbs_vs_tr_b_' . getmypid() . '@example.test',
			'role'       => 'author',
		)
	);
	$assert( ! is_wp_error( $tr_b_id ) && $tr_b_id > 0, 'Create Translator B' );
	$created_users[] = (int) $tr_b_id;
	( new \WP_User( $tr_b_id ) )->add_cap( Roles::CAP_TRANSLATE );

	// 4. Pure Translator C (dedicated mlbs_translator role, no edit_posts)
	$tr_c_id = wp_insert_user(
		array(
			'user_login' => 'mlbs_vs_tr_c_' . getmypid(),
			'user_pass'  => wp_generate_password( 20, true ),
			'user_email' => 'mlbs_vs_tr_c_' . getmypid() . '@example.test',
			'role'       => Roles::ROLE_TRANSLATOR,
		)
	);
	$assert( ! is_wp_error( $tr_c_id ) && $tr_c_id > 0, 'Create Pure Translator C' );
	$created_users[] = (int) $tr_c_id;

	// 5. Non-delegated Author (owns post but lacks mlbs_translate_content)
	$plain_author_id = wp_insert_user(
		array(
			'user_login' => 'mlbs_vs_author_' . getmypid(),
			'user_pass'  => wp_generate_password( 20, true ),
			'user_email' => 'mlbs_vs_author_' . getmypid() . '@example.test',
			'role'       => 'author',
		)
	);
	$assert( ! is_wp_error( $plain_author_id ) && $plain_author_id > 0, 'Create plain Author' );
	$created_users[] = (int) $plain_author_id;

	// 6. Subscriber
	$sub_id = wp_insert_user(
		array(
			'user_login' => 'mlbs_vs_sub_' . getmypid(),
			'user_pass'  => wp_generate_password( 20, true ),
			'user_email' => 'mlbs_vs_sub_' . getmypid() . '@example.test',
			'role'       => 'subscriber',
		)
	);
	$assert( ! is_wp_error( $sub_id ) && $sub_id > 0, 'Create Subscriber' );
	$created_users[] = (int) $sub_id;

	wp_set_current_user( $admin_id );

	// Create posts:
	$post_public_a = wp_insert_post(
		array(
			'post_title'   => 'VS Public Post A',
			'post_content' => 'Public content A',
			'post_status'  => 'publish',
			'post_type'    => 'post',
			'post_author'  => $tr_a_id,
		)
	);
	$created_posts[] = (int) $post_public_a;

	$post_draft_a = wp_insert_post(
		array(
			'post_title'   => 'VS Own Draft A',
			'post_content' => 'Draft content A',
			'post_status'  => 'draft',
			'post_type'    => 'post',
			'post_author'  => $tr_a_id,
		)
	);
	$created_posts[] = (int) $post_draft_a;

	$post_private_b = wp_insert_post(
		array(
			'post_title'   => 'VS TOP SECRET Private B Title',
			'post_content' => 'Private content B',
			'post_status'  => 'private',
			'post_type'    => 'post',
			'post_author'  => $tr_b_id,
		)
	);
	$created_posts[] = (int) $post_private_b;

	$post_draft_b = wp_insert_post(
		array(
			'post_title'   => 'VS SECRET Draft B Title',
			'post_content' => 'Draft content B',
			'post_status'  => 'draft',
			'post_type'    => 'post',
			'post_author'  => $tr_b_id,
		)
	);
	$created_posts[] = (int) $post_draft_b;

	$post_pw_admin = wp_insert_post(
		array(
			'post_title'    => 'VS Password Protected Admin Post',
			'post_content'  => 'Locked content',
			'post_status'   => 'publish',
			'post_password' => 'top-secret-pw',
			'post_type'     => 'post',
			'post_author'   => $admin_id,
		)
	);
	$created_posts[] = (int) $post_pw_admin;

	// Create terms (1 public category, 1 private custom taxonomy term):
	$pub_term_res = wp_insert_term( 'VS Public Cat ' . getmypid(), 'category' );
	$assert( ! is_wp_error( $pub_term_res ), 'Create public category term' );
	$term_public     = (int) $pub_term_res['term_id'];
	$created_terms[] = array( 'id' => $term_public, 'tax' => 'category' );

	$priv_term_res = wp_insert_term( 'VS Secret Private Term ' . getmypid(), 'mlbs_priv_tax_test' );
	$assert( ! is_wp_error( $priv_term_res ), 'Create private taxonomy term' );
	$term_private    = (int) $priv_term_res['term_id'];
	$created_terms[] = array( 'id' => $term_private, 'tax' => 'mlbs_priv_tax_test' );

	// Helper to insert a raw row into wp_mlbs_translations and track its ID for guaranteed cleanup.
	$insert_raw_row = static function ( string $obj_type, int $obj_id, string $field_key, string $src, string $tr ) use ( $wpdb, $table, $test_locale, &$created_row_ids ): int {
		$now = gmdate( 'Y-m-d H:i:s' );
		$wpdb->insert(
			$table,
			array(
				'object_type'     => $obj_type,
				'object_id'       => $obj_id,
				'field_key'       => $field_key,
				'source_locale'   => 'id_ID',
				'target_locale'   => $test_locale,
				'source_hash'     => hash( 'sha256', $src ),
				'source_text'     => $src,
				'translated_text' => $tr,
				'status'          => 'published',
				'is_manual'       => 1,
				'provider'        => 'manual',
				'created_at'      => $now,
				'updated_at'      => $now,
			)
		);
		$rid = (int) $wpdb->insert_id;
		if ( $rid <= 0 ) {
			throw new \RuntimeException( "Failed to insert test row for {$field_key}: {$wpdb->last_error}" );
		}
		$created_row_ids[] = $rid;
		return $rid;
	};

	// Seed visual strings cleanly for test_locale ('fr_FR'):
	// Clean any pre-existing test_locale visual strings? No — never delete user data; instead query with unique search or verify exact test_locale baseline!
	$baseline_fr = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE object_type = 'visual_string' AND target_locale = %s", $table, $test_locale ) );
	$assert( 0 === $baseline_fr, "Expected 0 pre-existing fr_FR visual_string rows for exact pagination check, got {$baseline_fr}" );

	// Authorized for Translator A (total = 18):
	// - 15 rows on post_public_a (including explicit `p<ID>__heading` valid case-sensitive scope)
	$pub_a_ids = array();
	for ( $i = 1; $i <= 15; $i++ ) {
		$suffix      = 1 === $i ? 'heading' : substr( hash( 'sha256', "pub_a_{$i}" ), 0, 24 );
		$pub_a_ids[] = $insert_raw_row(
			'visual_string',
			0,
			'p' . $post_public_a . '__' . $suffix,
			"Allowed Public A String #{$i}",
			"Chaine Publique A #{$i}"
		);
	}
	// - 1 row on post_draft_a (owned by Translator A)
	$draft_a_id = $insert_raw_row(
		'visual_string',
		0,
		'p' . $post_draft_a . '__' . substr( hash( 'sha256', 'draft_a_1' ), 0, 24 ),
		'Own Draft A Heading',
		'Titre Brouillon A'
	);
	// - 1 row on term_public
	$term_pub_row_id = $insert_raw_row(
		'visual_string',
		0,
		't' . $term_public . '__' . substr( hash( 'sha256', 'term_pub_1' ), 0, 24 ),
		'Public Category Banner',
		'Banniere Categorie Publique'
	);
	// - 1 global row
	$global_row_id = $insert_raw_row(
		'visual_string',
		0,
		'global__' . substr( hash( 'sha256', 'global_cta_1' ), 0, 24 ),
		'Global Footer CTA',
		'CTA Pied de Page Global'
	);

	// Unauthorized for Translator A (must NEVER appear in items, scopes, or total count!):
	// - 15 rows on post_private_b (owned by Translator B)
	$priv_b_ids = array();
	for ( $i = 1; $i <= 15; $i++ ) {
		$priv_b_ids[] = $insert_raw_row(
			'visual_string',
			0,
			'p' . $post_private_b . '__' . substr( hash( 'sha256', "priv_b_{$i}" ), 0, 24 ),
			"SECRET_PRIVATE_B_SOURCE #{$i}",
			"SECRET_PRIVATE_B_TRANSLATION #{$i}"
		);
	}
	// - 1 row on post_draft_b (owned by Translator B)
	$draft_b_row_id = $insert_raw_row(
		'visual_string',
		0,
		'p' . $post_draft_b . '__' . substr( hash( 'sha256', 'draft_b_1' ), 0, 24 ),
		'SECRET_DRAFT_B_SOURCE',
		'SECRET_DRAFT_B_TRANSLATION'
	);
	// - 1 row on post_pw_admin (password-protected post owned by Admin)
	$pw_admin_row_id = $insert_raw_row(
		'visual_string',
		0,
		'p' . $post_pw_admin . '__' . substr( hash( 'sha256', 'pw_admin_1' ), 0, 24 ),
		'SECRET_PW_ADMIN_SOURCE',
		'SECRET_PW_ADMIN_TRANSLATION'
	);
	// - 1 row on term_private (non-public taxonomy)
	$term_priv_row_id = $insert_raw_row(
		'visual_string',
		0,
		't' . $term_private . '__' . substr( hash( 'sha256', 'term_priv_1' ), 0, 24 ),
		'SECRET_PRIV_TERM_SOURCE',
		'SECRET_PRIV_TERM_TRANSLATION'
	);
	// - 1 url_hash row (`u<12-hex>`, Admin-only)
	$home_url_key   = TranslationRepo::build_page_key( '/', 0, 0 );
	$url_hash_row_id = $insert_raw_row(
		'visual_string',
		0,
		$home_url_key . '__' . substr( hash( 'sha256', 'home_hash_1' ), 0, 24 ),
		'Homepage URL Hash String',
		'Chaine Accueil Hash'
	);

	// Malformed, uppercase-prefix, & missing-object rows (must be denied for EVERYONE, including Administrator!):
	$malformed_p0_id        = $insert_raw_row( 'visual_string', 0, 'p0__deadbeef1234567890abcd', 'MALFORMED_P0', 'MALFORMED_P0_TR' );
	$malformed_unknown_id   = $insert_raw_row( 'visual_string', 0, 'evilscope__deadbeef1234567890abcd', 'MALFORMED_EVIL', 'MALFORMED_EVIL_TR' );
	$malformed_no_sep_id    = $insert_raw_row( 'visual_string', 0, 'p' . $post_public_a, 'MALFORMED_NOSEP', 'MALFORMED_NOSEP_TR' );
	$malformed_dbl_sep_id   = $insert_raw_row( 'visual_string', 0, 'p' . $post_public_a . '__bad__double', 'MALFORMED_DBL', 'MALFORMED_DBL_TR' );
	$malformed_u123_id      = $insert_raw_row( 'visual_string', 0, 'u123__deadbeef1234567890abcd', 'MALFORMED_U123', 'MALFORMED_U123_TR' );
	$malformed_upper_p_id   = $insert_raw_row( 'visual_string', 0, 'P' . $post_public_a . '__heading', 'MALFORMED_UPPER_P', 'MALFORMED_UPPER_P_TR' );
	$malformed_upper_t_id   = $insert_raw_row( 'visual_string', 0, 'T' . $term_public . '__heading', 'MALFORMED_UPPER_T', 'MALFORMED_UPPER_T_TR' );
	$malformed_upper_glb_id = $insert_raw_row( 'visual_string', 0, 'GLOBAL__heading', 'MALFORMED_UPPER_GLOBAL', 'MALFORMED_UPPER_GLOBAL_TR' );
	$missing_post_row_id    = $insert_raw_row( 'visual_string', 0, 'p99999999__deadbeef1234567890abcd', 'MISSING_POST_SRC', 'MISSING_POST_TR' );

	// Direct SQL case-sensitivity verification of the nonbinary utf8mb4_bin REGEXP expression.
	$rx_valid = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT (CONVERT(%s USING utf8mb4) COLLATE utf8mb4_bin REGEXP CONVERT(%s USING utf8mb4) COLLATE utf8mb4_bin)",
			'p123__heading',
			'^[a-z0-9]+__[a-zA-Z0-9_-]{1,64}$'
		)
	);
	$rx_upper = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT (CONVERT(%s USING utf8mb4) COLLATE utf8mb4_bin REGEXP CONVERT(%s USING utf8mb4) COLLATE utf8mb4_bin)",
			'P123__heading',
			'^[a-z0-9]+__[a-zA-Z0-9_-]{1,64}$'
		)
	);
	$assert( 1 === $rx_valid && 0 === $rx_upper, "SQL utf8mb4_bin REGEXP must accept p123__heading (got {$rx_valid}) and reject P123__heading (got {$rx_upper})" );

	// Also insert a non-visual_string row ('post') to verify ID confusion cannot touch non-visual records.
	$non_vs_row_id = $insert_raw_row( 'post', $post_public_a, 'post_title', 'VS Public Post A', 'Article Public A' );

	// Reflection helper to test private describe_visual_scope() directly.
	$rest_ctrl = new \MultiBasa\Admin\RestController( Plugin::instance() );
	$desc_ref  = new \ReflectionMethod( $rest_ctrl, 'describe_visual_scope' );
	$desc_ref->setAccessible( true );

	// =========================================================================
	// SCENARIO 1: Translator A reads and edits allowed post translations
	// =========================================================================
	wp_set_current_user( $tr_a_id );
	$r1_list = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 'p' . $post_public_a ) );
	$assert( 200 === $r1_list->get_status(), 'S1: Translator A GET allowed public post scope returns 200' );
	$assert( 15 === (int) $r1_list->get_data()['total'], 'S1: Translator A sees all 15 valid rows on post_public_a (excluding malformed and uppercase P<id> rows)' );
	// Verify valid `p<id>__heading` IS present and uppercase `P<id>__heading` / `T<id>__heading` / `GLOBAL__heading` are excluded!
	$r1_fks = array_map( static fn( array $row ): string => (string) ( $row['field_key'] ?? '' ), (array) ( $r1_list->get_data()['items'] ?? array() ) );
	$assert( in_array( 'p' . $post_public_a . '__heading', $r1_fks, true ), 'S1: Valid lowercase p<id>__heading must match and appear in rows' );
	$assert( ! in_array( 'P' . $post_public_a . '__heading', $r1_fks, true ), 'S1: Invalid uppercase P<id>__heading must be rejected from rows' );

	$r1_save = $dispatch(
		'POST',
		'/multibasa/v1/visual-strings/save',
		array(),
		array( 'id' => $pub_a_ids[0], 'translated_text' => 'Updated By Translator A' )
	);
	$assert( 200 === $r1_save->get_status() && ! empty( $r1_save->get_data()['ok'] ), 'S1: Translator A saves allowed public post visual string' );

	$r1_draft_save = $dispatch(
		'POST',
		'/multibasa/v1/visual-strings/save',
		array(),
		array( 'id' => $draft_a_id, 'translated_text' => 'Updated Own Draft A' )
	);
	$assert( 200 === $r1_draft_save->get_status() && ! empty( $r1_draft_save->get_data()['ok'] ), 'S1: Translator A saves own draft post visual string' );

	// Pure mlbs_translator C can also read & edit public post_public_a (not drafts).
	wp_set_current_user( $tr_c_id );
	$r1_c = $dispatch(
		'POST',
		'/multibasa/v1/visual-strings/save',
		array(),
		array( 'id' => $pub_a_ids[1], 'translated_text' => 'Updated By Pure Translator C' )
	);
	$assert( 200 === $r1_c->get_status(), 'S1: Pure mlbs_translator edits published public post visual string' );
	echo "SCENARIO_1_TRANSLATOR_A_ALLOWED_POST=PASS\n";

	// =========================================================================
	// SCENARIO 2: Translator A cannot read source text / metadata of other user's private post
	// =========================================================================
	wp_set_current_user( $tr_a_id );
	$r2_search = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'search' => 'SECRET_PRIVATE_B_SOURCE' ) );
	$assert( 200 === $r2_search->get_status(), 'S2: Search returns 200' );
	$assert( 0 === (int) $r2_search->get_data()['total'] && empty( $r2_search->get_data()['items'] ), 'S2: Search reveals zero private post rows' );

	$r2_scope = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 'p' . $post_private_b ) );
	$assert( 403 === $r2_scope->get_status(), 'S2: Explicit scope=p<private_b> returns 403' );

	$r2_desc = $desc_ref->invoke( $rest_ctrl, 'p' . $post_private_b );
	$assert( null === $r2_desc, 'S2: describe_visual_scope() returns null for unauthorized private post (zero title/permalink leaked)' );
	echo "SCENARIO_2_BLOCK_PRIVATE_POST_READ=PASS\n";

	// =========================================================================
	// SCENARIO 3: Translator A cannot edit private / draft / password-protected posts
	// =========================================================================
	foreach ( array( $priv_b_ids[0], $draft_b_row_id, $pw_admin_row_id ) as $forbidden_id ) {
		$r3 = $dispatch(
			'POST',
			'/multibasa/v1/visual-strings/save',
			array(),
			array( 'id' => $forbidden_id, 'translated_text' => 'HACKED_BY_A' )
		);
		$assert( 403 === $r3->get_status(), "S3: REST save on forbidden row #{$forbidden_id} must return 403" );
		$assert( false === $repo->update_visual_string_by_id( $forbidden_id, 'DIRECT_HACK' ), "S3: Direct repo update on forbidden row #{$forbidden_id} must return false" );
		$row_check = $repo->get_visual_string_by_id( $forbidden_id );
		$assert( is_array( $row_check ) && 'HACKED_BY_A' !== $row_check['translated_text'] && 'DIRECT_HACK' !== $row_check['translated_text'], 'S3: Forbidden DB row must remain unmodified' );
	}
	echo "SCENARIO_3_BLOCK_PRIVATE_DRAFT_EDIT=PASS\n";

	// =========================================================================
	// SCENARIO 4: Translator A cannot delete Translator B's visual strings; B can delete own
	// =========================================================================
	wp_set_current_user( $tr_a_id );
	$r4_del_priv = $dispatch( 'DELETE', '/multibasa/v1/visual-strings/' . $priv_b_ids[0] );
	$assert( 403 === $r4_del_priv->get_status(), 'S4: Translator A DELETE on Translator B private post row returns 403' );
	$r4_del_draft = $dispatch( 'DELETE', '/multibasa/v1/visual-strings/' . $draft_b_row_id );
	$assert( 403 === $r4_del_draft->get_status(), 'S4: Translator A DELETE on Translator B draft post row returns 403' );
	$assert( false === $repo->delete_visual_string_by_id( $draft_b_row_id ), 'S4: Direct repo delete by A on B row returns false' );
	$assert( null !== $repo->get_visual_string_by_id( $draft_b_row_id ), 'S4: Translator B draft row still exists in DB' );

	// Translator B CAN edit and delete own draft post row (and cannot touch A's own draft!).
	wp_set_current_user( $tr_b_id );
	$r4_b_cross = $dispatch( 'DELETE', '/multibasa/v1/visual-strings/' . $draft_a_id );
	$assert( 403 === $r4_b_cross->get_status(), 'S4: Translator B cannot delete Translator A draft row' );
	$r4_b_own = $dispatch( 'DELETE', '/multibasa/v1/visual-strings/' . $draft_b_row_id );
	$assert( 200 === $r4_b_own->get_status() && ! empty( $r4_b_own->get_data()['ok'] ), 'S4: Translator B deletes own draft visual string' );
	$assert( null === $repo->get_visual_string_by_id( $draft_b_row_id ), 'S4: Own draft row actually deleted' );
	// Re-insert draft_b_row_id so Scenario 10 & 11 still see it cleanly.
	$draft_b_row_id = $insert_raw_row( 'visual_string', 0, 'p' . $post_draft_b . '__' . substr( hash( 'sha256', 'draft_b_1' ), 0, 24 ), 'SECRET_DRAFT_B_SOURCE', 'SECRET_DRAFT_B_TRANSLATION' );
	echo "SCENARIO_4_CROSS_TRANSLATOR_DELETE_BLOCKED=PASS\n";

	// =========================================================================
	// SCENARIO 5: Translator A cannot read/edit/delete unauthorized private term; can manage public term
	// =========================================================================
	wp_set_current_user( $tr_a_id );
	$r5_search = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'search' => 'SECRET_PRIV_TERM_SOURCE' ) );
	$assert( 200 === $r5_search->get_status() && 0 === (int) $r5_search->get_data()['total'], 'S5: Private term hidden from search/list' );
	$r5_scope = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 't' . $term_private ) );
	$assert( 403 === $r5_scope->get_status(), 'S5: Explicit private term scope returns 403' );
	$r5_save = $dispatch( 'POST', '/multibasa/v1/visual-strings/save', array(), array( 'id' => $term_priv_row_id, 'translated_text' => 'HACK_TERM' ) );
	$assert( 403 === $r5_save->get_status(), 'S5: Save on private term returns 403' );
	$r5_del = $dispatch( 'DELETE', '/multibasa/v1/visual-strings/' . $term_priv_row_id );
	$assert( 403 === $r5_del->get_status(), 'S5: Delete on private term returns 403' );
	$assert( null === $desc_ref->invoke( $rest_ctrl, 't' . $term_private ), 'S5: describe_visual_scope() returns null for private term' );

	// Public term IS allowed for Translator A.
	$r5_pub_list = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 't' . $term_public ) );
	$assert( 200 === $r5_pub_list->get_status() && 1 === (int) $r5_pub_list->get_data()['total'], 'S5: Public term allowed for Translator A' );
	$r5_pub_save = $dispatch( 'POST', '/multibasa/v1/visual-strings/save', array(), array( 'id' => $term_pub_row_id, 'translated_text' => 'Banniere Categorie Maj' ) );
	$assert( 200 === $r5_pub_save->get_status(), 'S5: Translator A updates public term visual string' );
	echo "SCENARIO_5_PRIVATE_TERM_BLOCKED_PUBLIC_TERM_ALLOWED=PASS\n";

	// =========================================================================
	// SCENARIO 6: Guessed record IDs (non-existent, unauthorized, non-visual_string) never open access
	// =========================================================================
	wp_set_current_user( $tr_a_id );
	foreach ( array( 999999999, $priv_b_ids[1], $non_vs_row_id ) as $guessed_id ) {
		$r6_s = $dispatch( 'POST', '/multibasa/v1/visual-strings/save', array(), array( 'id' => $guessed_id, 'translated_text' => 'GUESSED' ) );
		$r6_d = $dispatch( 'DELETE', '/multibasa/v1/visual-strings/' . $guessed_id );
		$assert( 403 === $r6_s->get_status() && 403 === $r6_d->get_status(), "S6: Uniform 403 on guessed ID #{$guessed_id} (save={$r6_s->get_status()}, del={$r6_d->get_status()})" );
	}
	echo "SCENARIO_6_GUESSED_IDS_REJECTED_UNIFORMLY=PASS\n";

	// =========================================================================
	// SCENARIO 7: Request page_key / scope tampering never alters authorization
	// =========================================================================
	wp_set_current_user( $tr_a_id );
	$r7_tamper_global = $dispatch(
		'POST',
		'/multibasa/v1/visual-strings/save',
		array(),
		array(
			'id'              => $priv_b_ids[0],
			'page_key'        => 'global',
			'scope'           => 'global',
			'translated_text' => 'TAMPERED_VIA_GLOBAL_CLAIM',
		)
	);
	$assert( 403 === $r7_tamper_global->get_status(), 'S7: Forging page_key=global on private row returns 403' );

	$r7_tamper_own = $dispatch(
		'POST',
		'/multibasa/v1/visual-strings/save',
		array(),
		array(
			'id'              => $priv_b_ids[0],
			'page_key'        => 'p' . $post_public_a,
			'scope'           => 'p' . $post_public_a,
			'translated_text' => 'TAMPERED_VIA_OWN_POST_CLAIM',
		)
	);
	$assert( 403 === $r7_tamper_own->get_status(), 'S7: Forging page_key=p<own> on private row returns 403' );

	// Also verify Live Editor save rejects forged page_key targeting private post!
	$r7_le_tamper = $dispatch(
		'POST',
		'/multibasa/v1/live-editor/save',
		array(),
		array(
			'kind'            => 'visual_string',
			'locale'          => $test_locale,
			'post_id'         => 0,
			'page_key'        => 'p' . $post_private_b,
			'source_text'     => 'Tamper Live',
			'translated_text' => 'Hacked Live',
			'is_global'       => false,
		)
	);
	$assert( 403 === $r7_le_tamper->get_status(), 'S7: Live Editor save with forged private page_key returns 403' );
	echo "SCENARIO_7_PAGE_KEY_TAMPERING_BLOCKED=PASS\n";

	// =========================================================================
	// SCENARIO 8: Malformed & missing-object scopes rejected for ALL roles (including Admin)
	// =========================================================================
	foreach ( array( $tr_a_id, $admin_id ) as $actor ) {
		wp_set_current_user( $actor );
		foreach ( array( 'p0', 'p-1', 't0', 'P' . $post_public_a, 'T' . $term_public, 'GLOBAL', 'evilscope', 'u123', '../p' . $post_public_a, 'p' . $post_public_a . '__abc', 'p99999999' ) as $bad_scope ) {
			$r8_q = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => $bad_scope ) );
			$assert( 403 === $r8_q->get_status(), "S8: Malformed/missing scope '{$bad_scope}' must return 403 for actor #{$actor}" );
			$assert( null === $desc_ref->invoke( $rest_ctrl, $bad_scope ), "S8: describe_visual_scope('{$bad_scope}') returns null" );
		}
		foreach ( array( $malformed_p0_id, $malformed_unknown_id, $malformed_no_sep_id, $malformed_dbl_sep_id, $malformed_u123_id, $malformed_upper_p_id, $malformed_upper_t_id, $malformed_upper_glb_id, $missing_post_row_id ) as $bad_row_id ) {
			$r8_s = $dispatch( 'POST', '/multibasa/v1/visual-strings/save', array(), array( 'id' => $bad_row_id, 'translated_text' => 'BAD_EDIT' ) );
			$r8_d = $dispatch( 'DELETE', '/multibasa/v1/visual-strings/' . $bad_row_id );
			$assert( 403 === $r8_s->get_status() && 403 === $r8_d->get_status(), "S8: Malformed/missing row #{$bad_row_id} blocked (save={$r8_s->get_status()}, del={$r8_d->get_status()})" );
			$assert( false === $repo->update_visual_string_by_id( $bad_row_id, 'DIRECT_BAD' ), "S8: Direct repo update blocked on malformed row #{$bad_row_id}" );
			$assert( false === $repo->delete_visual_string_by_id( $bad_row_id ), "S8: Direct repo delete blocked on malformed row #{$bad_row_id}" );
		}
	}
	echo "SCENARIO_8_MALFORMED_SCOPES_REJECTED=PASS\n";

	// =========================================================================
	// SCENARIO 9: Global visual strings obey role policy
	// =========================================================================
	// Allowed: Translator A & Pure Translator C
	foreach ( array( $tr_a_id, $tr_c_id ) as $tr_actor ) {
		wp_set_current_user( $tr_actor );
		$r9_l = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 'global' ) );
		$assert( 200 === $r9_l->get_status() && 1 === (int) $r9_l->get_data()['total'], "S9: Translator #{$tr_actor} lists global scope" );
		$r9_s = $dispatch( 'POST', '/multibasa/v1/visual-strings/save', array(), array( 'id' => $global_row_id, 'translated_text' => "Global Updated By {$tr_actor}" ) );
		$assert( 200 === $r9_s->get_status(), "S9: Translator #{$tr_actor} edits global string" );
	}
	// Denied: Plain Author (without mlbs_translate_content), Subscriber, Anonymous
	foreach ( array( $plain_author_id => 403, $sub_id => 403, 0 => 401 ) as $denied_uid => $expected_http ) {
		wp_set_current_user( $denied_uid );
		$r9_l = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 'global' ) );
		$r9_s = $dispatch( 'POST', '/multibasa/v1/visual-strings/save', array(), array( 'id' => $global_row_id, 'translated_text' => 'UNAUTH_GLOBAL' ) );
		$r9_d = $dispatch( 'DELETE', '/multibasa/v1/visual-strings/' . $global_row_id );
		$assert( $expected_http === $r9_l->get_status(), "S9: List denied ({$expected_http}) for uid {$denied_uid}, got {$r9_l->get_status()}" );
		$assert( $expected_http === $r9_s->get_status(), "S9: Save denied ({$expected_http}) for uid {$denied_uid}, got {$r9_s->get_status()}" );
		$assert( $expected_http === $r9_d->get_status(), "S9: Delete denied ({$expected_http}) for uid {$denied_uid}, got {$r9_d->get_status()}" );
	}
	echo "SCENARIO_9_GLOBAL_ROLE_POLICY=PASS\n";

	// =========================================================================
	// SCENARIO 10: Administrator manages all valid objects (private/draft/pw/private-term/url_hash/global)
	// =========================================================================
	wp_set_current_user( $admin_id );
	$r10_list = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 'all', 'per_page' => 100 ) );
	$assert( 200 === $r10_list->get_status(), 'S10: Admin lists all valid scopes' );
	// Expected exact valid total for Admin: 15 (pub A) + 1 (draft A) + 1 (term pub) + 1 (global) + 15 (priv B) + 1 (draft B) + 1 (pw admin) + 1 (term priv) + 1 (url_hash) = 37 (excludes 6 malformed/missing!)
	$assert( 37 === (int) $r10_list->get_data()['total'], 'S10: Admin total is exactly 37 valid rows (excludes 6 malformed/missing rows), got ' . (int) $r10_list->get_data()['total'] );
	foreach ( array( $priv_b_ids[0], $draft_b_row_id, $pw_admin_row_id, $term_priv_row_id, $url_hash_row_id, $global_row_id ) as $admin_ok_id ) {
		$r10_s = $dispatch( 'POST', '/multibasa/v1/visual-strings/save', array(), array( 'id' => $admin_ok_id, 'translated_text' => "Admin Updated #{$admin_ok_id}" ) );
		$assert( 200 === $r10_s->get_status(), "S10: Admin edits valid row #{$admin_ok_id}" );
	}
	// Verify Admin CAN also delete url_hash row and re-check.
	$r10_del_u = $dispatch( 'DELETE', '/multibasa/v1/visual-strings/' . $url_hash_row_id );
	$assert( 200 === $r10_del_u->get_status(), 'S10: Admin deletes valid url_hash row' );
	// Re-insert url_hash row so Scenario 11 verifies Translator A still cannot see it.
	$url_hash_row_id = $insert_raw_row( 'visual_string', 0, $home_url_key . '__' . substr( hash( 'sha256', 'home_hash_1' ), 0, 24 ), 'Homepage URL Hash String', 'Chaine Accueil Hash' );
	echo "SCENARIO_10_ADMIN_VALID_OBJECTS_ALLOWED=PASS\n";

	// =========================================================================
	// SCENARIO 11: Pagination, total count, & scopes leak ZERO unauthorized records
	// =========================================================================
	wp_set_current_user( $tr_a_id );
	$p1 = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 'all', 'page' => 1, 'per_page' => 10 ) );
	$p2 = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 'all', 'page' => 2, 'per_page' => 10 ) );
	$p3 = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 'all', 'page' => 3, 'per_page' => 10 ) );

	$d1 = $p1->get_data();
	$d2 = $p2->get_data();
	$d3 = $p3->get_data();

	// Exact authorized total for Translator A: 15 (pub A) + 1 (draft A) + 1 (term pub) + 1 (global) = 18!
	$assert( 200 === $p1->get_status() && 18 === (int) $d1['total'] && 2 === (int) $d1['pages'], 'S11: Translator A total=18, pages=2 (NOT 37 or 43!), got total=' . (int) $d1['total'] . ' pages=' . (int) $d1['pages'] );
	$assert( 10 === count( $d1['items'] ), 'S11: Page 1 has exactly 10 authorized items' );
	$assert( 8 === count( $d2['items'] ), 'S11: Page 2 has exactly 8 authorized items' );
	$assert( 0 === count( $d3['items'] ), 'S11: Page 3 has 0 items' );

	$seen_ids    = array();
	$allowed_set = array_merge( $pub_a_ids, array( $draft_a_id, $term_pub_row_id, $global_row_id ) );
	foreach ( array_merge( $d1['items'], $d2['items'] ) as $item ) {
		$iid = (int) $item['id'];
		$assert( in_array( $iid, $allowed_set, true ), "S11: Item #{$iid} must be strictly in Translator A allowed set" );
		$assert( ! str_contains( (string) $item['source_text'], 'SECRET_' ), 'S11: No SECRET_ source text in returned items' );
		$assert( ! str_contains( (string) $item['scope_label'], 'TOP SECRET' ), 'S11: No secret post title in scope_label' );
		$seen_ids[] = $iid;
	}
	$assert( 18 === count( array_unique( $seen_ids ) ), 'S11: Union of pages 1+2 covers all 18 distinct authorized rows with zero duplicates' );

	$returned_scope_keys = array_map( static fn( array $s ): string => (string) $s['key'], (array) $d1['scopes'] );
	$expected_scope_keys = array( 'global', 'p' . $post_draft_a, 'p' . $post_public_a, 't' . $term_public );
	$assert( ! in_array( 'p' . $post_private_b, $returned_scope_keys, true ), 'S11: Private post B absent from scopes dropdown' );
	$assert( ! in_array( 'p' . $post_draft_b, $returned_scope_keys, true ), 'S11: Draft post B absent from scopes dropdown' );
	$assert( ! in_array( 'p' . $post_pw_admin, $returned_scope_keys, true ), 'S11: Password-protected post absent from scopes dropdown' );
	$assert( ! in_array( 't' . $term_private, $returned_scope_keys, true ), 'S11: Private term absent from scopes dropdown' );
	$assert( ! in_array( $home_url_key, $returned_scope_keys, true ), 'S11: Admin-only url_hash absent from Translator scopes dropdown' );
	foreach ( $expected_scope_keys as $ek ) {
		$assert( in_array( $ek, $returned_scope_keys, true ), "S11: Authorized scope '{$ek}' present in scopes dropdown" );
	}

	// Verify scope=page excludes global and reports exact authorized page-only count (17).
	$r11_page = $dispatch( 'GET', '/multibasa/v1/visual-strings', array( 'locale' => $test_locale, 'scope' => 'page', 'per_page' => 25 ) );
	$assert( 200 === $r11_page->get_status() && 17 === (int) $r11_page->get_data()['total'], 'S11: scope=page total=17 (excludes global and unauthorized rows)' );

	// Regression: Live Visual Editor context & save for Translator A on allowed post, allowed term, and global!
	$le_ctx_ok = $dispatch( 'GET', '/multibasa/v1/live-editor/context', array( 'post_id' => $post_public_a, 'locale' => $test_locale ) );
	$assert( 200 === $le_ctx_ok->get_status(), 'Regression: Live Editor context works on allowed post' );
	$le_ctx_priv = $dispatch( 'GET', '/multibasa/v1/live-editor/context', array( 'post_id' => $post_private_b, 'locale' => $test_locale ) );
	$assert( 403 === $le_ctx_priv->get_status(), 'Regression: Live Editor context blocked on private post B' );
	$le_ctx_home = $dispatch( 'GET', '/multibasa/v1/live-editor/context', array( 'url' => home_url( '/' ), 'locale' => $test_locale ) );
	$assert( 200 === $le_ctx_home->get_status(), 'Regression: Live Editor context on homepage works for Translator A' );
	$le_home_vs = (array) ( $le_ctx_home->get_data()['visual_strings'] ?? array() );
	foreach ( $le_home_vs as $vs ) {
		$assert( ! empty( $vs['is_global'] ), 'Regression: Live Editor homepage context for non-admin never leaks admin-only url_hash strings' );
	}
	$le_save_ok = $dispatch(
		'POST',
		'/multibasa/v1/live-editor/save',
		array(),
		array(
			'kind'            => 'visual_string',
			'locale'          => $test_locale,
			'post_id'         => $post_public_a,
			'page_key'        => 'p' . $post_public_a,
			'source_text'     => 'Live Regression Button',
			'translated_text' => 'Bouton Regression Live',
			'is_global'       => false,
		)
	);
	$assert( 200 === $le_save_ok->get_status() && ! empty( $le_save_ok->get_data()['ok'] ), 'Regression: Live Editor save works on allowed post' );
	// Track newly created live-editor row for cleanup.
	$new_le_id = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT id FROM %i WHERE object_type = 'visual_string' AND target_locale = %s AND source_text = %s LIMIT 1",
			$table,
			$test_locale,
			'Live Regression Button'
		)
	);
	if ( $new_le_id > 0 ) {
		$created_row_ids[] = $new_le_id;
	}
	echo "SCENARIO_11_PAGINATION_AND_LIVE_EDITOR_REGRESSION=PASS\n";
	echo "LIVE_VISUAL_STRINGS_ALL_11_SCENARIOS=ALL_PASS\n";
} finally {
	wp_set_current_user( $admin_id ?? $orig_user_id );
	foreach ( $created_row_ids as $rid ) {
		$wpdb->delete( $table, array( 'id' => $rid ), array( '%d' ) );
	}
	foreach ( $created_posts as $pid ) {
		wp_delete_post( $pid, true );
	}
	foreach ( $created_terms as $tinfo ) {
		wp_delete_term( $tinfo['id'], $tinfo['tax'] );
	}
	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $created_users as $uid ) {
		wp_delete_user( $uid );
	}
	wp_set_current_user( $orig_user_id );
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}
}
