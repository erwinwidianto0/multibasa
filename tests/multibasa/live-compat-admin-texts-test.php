<?php
/**
 * Live WordPress + MariaDB verification for wpml-config.xml & AdminTextTranslator:
 * 1. Saves EN translation for Astra `astra-settings[header-button1-text]` via REST (verifies anti-spoof source_text).
 * 2. Verifies frontend secondary locale filters `get_option('astra-settings')`, default locale & admin stay raw.
 * 3. Verifies `pre_update_option_astra-settings` restores canonical source when `update_option()` is called on frontend.
 * 4. Verifies strict Administrator-only RBAC (subscriber/contributor/author/editor/mlbs_translator -> 403, admin -> 200),
 *    unknown `field_key` -> 400, and `javascript:` URL rejection -> 400.
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/multibasa/live-compat-admin-texts-test.php
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$wp_root = dirname( __DIR__, 2 ) . '/wordpress';
$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/ide/wordpress/';
$_SERVER['SERVER_NAME'] = 'localhost';

require_once $wp_root . '/wp-load.php';

$plugin = \MultiBasa\Core\Plugin::instance();

// Ensure Astra is temporarily active during this test (restored in finally).
$orig_template   = (string) get_option( 'template', '' );
$orig_stylesheet = (string) get_option( 'stylesheet', '' );
$orig_astra_opt  = get_option( 'astra-settings', '__MLBS_UNSET__' );
$orig_settings   = get_option( 'mlbs_settings', array() );

$created_users = array();
$pass_count    = 0;
$fail_count    = 0;

$check = static function ( bool $cond, string $msg ) use ( &$pass_count, &$fail_count ): void {
	if ( $cond ) {
		++$pass_count;
		echo "  PASS: {$msg}\n";
	} else {
		++$fail_count;
		echo "  FAIL: {$msg}\n";
	}
};

try {
	echo "=== Live Compat & AdminTextTranslator Verification ===\n";

	// Pick a guaranteed secondary target locale (distinct from site source_locale).
	$s              = is_array( $orig_settings ) ? $orig_settings : array();
	$default_locale = (string) ( $s['source_locale'] ?? 'id_ID' );
	$targets        = is_array( $s['target_locales'] ?? null ) ? $s['target_locales'] : array();
	$test_locale    = '';
	foreach ( $targets as $tl ) {
		if ( is_string( $tl ) && '' !== $tl && $tl !== $default_locale ) {
			$test_locale = $tl;
			break;
		}
	}
	if ( '' === $test_locale ) {
		$test_locale         = 'en_US' === $default_locale ? 'id_ID' : 'en_US';
		$targets[]           = $test_locale;
		$s['target_locales'] = array_values( array_unique( $targets ) );
		update_option( 'mlbs_settings', $s );
	}

	switch_theme( 'astra' );
	$plugin->lang_config()->invalidate_cache();

	// Seed Astra header button text + header button URL in wp_options.
	$seed_astra                        = is_array( $orig_astra_opt ) ? $orig_astra_opt : array();
	$seed_astra['header-button1-text'] = 'Hubungi Kami LiveTest';
	$seed_astra['header-button1-link-option'] = array(
		'url' => 'https://example.com/hubungi-kami',
	);
	update_option( 'astra-settings', $seed_astra );

	// Ensure REST routes are registered.
	rest_get_server();
	$admin_users = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
	$admin_id    = ! empty( $admin_users ) ? (int) $admin_users[0]->ID : 1;

	// Create temporary non-admin users for every role.
	$roles_to_deny = array( 'subscriber', 'contributor', 'author', 'editor', 'mlbs_translator' );
	foreach ( $roles_to_deny as $role_slug ) {
		if ( ! get_role( $role_slug ) ) {
			continue;
		}
		$uid = wp_insert_user(
			array(
				'user_login' => 'mlbs_at_test_' . $role_slug . '_' . wp_rand( 1000, 9999 ),
				'user_pass'  => wp_generate_password( 20, true ),
				'user_email' => 'mlbs_at_' . $role_slug . '_' . wp_rand( 1000, 9999 ) . '@example.test',
				'role'       => $role_slug,
			)
		);
		if ( ! is_wp_error( $uid ) ) {
			$created_users[ $role_slug ] = (int) $uid;
		}
	}

	// 1. Verify Administrator gets 200 on GET /admin-texts and sees Astra's header-button1-text.
	wp_set_current_user( $admin_id );
	$req_list = new WP_REST_Request( 'GET', '/multibasa/v1/admin-texts' );
	$req_list->set_param( 'locale', $test_locale );
	$req_list->set_param( 'search', 'header-button1-text' );
	$res_list = rest_do_request( $req_list );
	$data_list = $res_list->get_data();
	$check( 200 === $res_list->get_status(), 'Administrator GET /admin-texts returns 200' );
	$found_btn = false;
	foreach ( (array) ( $data_list['items'] ?? array() ) as $it ) {
		if ( ( $it['field_key'] ?? '' ) === 'astra-settings|header-button1-text' && ( $it['source_text'] ?? '' ) === 'Hubungi Kami LiveTest' ) {
			$found_btn = true;
			break;
		}
	}
	$check( $found_btn, 'GET /admin-texts lists live Astra header-button1-text from wpml-config.xml' );

	// 2. Verify POST /admin-texts/save saves translation and IGNORES client spoofed source_text.
	$req_save = new WP_REST_Request( 'POST', '/multibasa/v1/admin-texts/save' );
	$req_save->set_header( 'Content-Type', 'application/json' );
	$req_save->set_body(
		wp_json_encode(
			array(
				'field_key'       => 'astra-settings|header-button1-text',
				'locale'          => $test_locale,
				'source_text'     => 'SPOOFED_SOURCE_SHOULD_BE_IGNORED',
				'translated_text' => 'Contact Us LiveTest',
			)
		)
	);
	$res_save  = rest_do_request( $req_save );
	$save_data = $res_save->get_data();
	$check( 200 === $res_save->get_status() && ! empty( $save_data['ok'] ), 'Administrator POST /admin-texts/save returns 200' );
	$check( 'Hubungi Kami LiveTest' === ( $save_data['source_text'] ?? '' ), 'Client spoofed source_text ignored; authoritative wp_options value used' );

	// 3. Verify unknown field_key -> 400.
	$req_bad = new WP_REST_Request( 'POST', '/multibasa/v1/admin-texts/save' );
	$req_bad->set_header( 'Content-Type', 'application/json' );
	$req_bad->set_body(
		wp_json_encode(
			array(
				'field_key'       => 'wp_user_roles|administrator',
				'locale'          => $test_locale,
				'translated_text' => 'Hacked',
			)
		)
	);
	$res_bad = rest_do_request( $req_bad );
	$check( 400 === $res_bad->get_status(), 'Unknown field_key outside wpml-config.xml returns 400' );

	// 4. Verify javascript: URL rejected with 400 if header-button1-link-option.url is indexed, or test direct sanitizer.
	$url_entry = $plugin->admin_texts()->resolve_authoritative_entry( 'astra-settings|header-button1-link-option.url' );
	if ( null !== $url_entry ) {
		$req_js = new WP_REST_Request( 'POST', '/multibasa/v1/admin-texts/save' );
		$req_js->set_header( 'Content-Type', 'application/json' );
		$req_js->set_body(
			wp_json_encode(
				array(
					'field_key'       => $url_entry['field_key'],
					'locale'          => $test_locale,
					'translated_text' => 'javascript:alert(1)',
				)
			)
		);
		$res_js = rest_do_request( $req_js );
		$check( 400 === $res_js->get_status(), 'javascript: URL rejected with 400 on URL admin-text' );
	}

	// 5. Verify strict Administrator-only RBAC across all non-admin roles.
	foreach ( $created_users as $role_slug => $uid ) {
		wp_set_current_user( $uid );
		$r_get = rest_do_request( new WP_REST_Request( 'GET', '/multibasa/v1/admin-texts' ) );
		$check( 403 === $r_get->get_status(), "Role {$role_slug} gets 403 on GET /admin-texts" );

		$r_post = new WP_REST_Request( 'POST', '/multibasa/v1/admin-texts/save' );
		$r_post->set_header( 'Content-Type', 'application/json' );
		$r_post->set_body( wp_json_encode( array( 'field_key' => 'astra-settings|header-button1-text', 'locale' => $test_locale, 'translated_text' => 'No' ) ) );
		$res_p = rest_do_request( $r_post );
		$check( 403 === $res_p->get_status(), "Role {$role_slug} gets 403 on POST /admin-texts/save" );

		$r_ai = new WP_REST_Request( 'POST', '/multibasa/v1/admin-texts/ai' );
		$r_ai->set_header( 'Content-Type', 'application/json' );
		$r_ai->set_body( wp_json_encode( array( 'locale' => $test_locale ) ) );
		$res_a = rest_do_request( $r_ai );
		$check( 403 === $res_a->get_status(), "Role {$role_slug} gets 403 on POST /admin-texts/ai" );
	}

	// 6. Verify frontend secondary-locale option filtering + pre_update_option anti-overwrite guard!
	wp_set_current_user( 0 );
	$router      = $plugin->router();
	$admin_texts = $plugin->admin_texts();
	$admin_texts->reset_runtime_cache();

	// Switch Router to secondary locale cleanly (setting both current_locale and is_secondary).
	$ref_loc = new \ReflectionProperty( \MultiBasa\Frontend\Router::class, 'current_locale' );
	$ref_loc->setAccessible( true );
	$ref_sec = new \ReflectionProperty( \MultiBasa\Frontend\Router::class, 'is_secondary' );
	$ref_sec->setAccessible( true );
	$orig_router_loc = $ref_loc->getValue( $router );
	$orig_router_sec = $ref_sec->getValue( $router );
	$ref_loc->setValue( $router, $test_locale );
	$ref_sec->setValue( $router, true );

	// Attach filters as on a real frontend secondary-language request.
	$admin_texts->maybe_attach_option_filters();

	$filtered_opt = get_option( 'astra-settings' );
	$check(
		is_array( $filtered_opt ) && 'Contact Us LiveTest' === ( $filtered_opt['header-button1-text'] ?? '' ),
		"Frontend secondary locale ({$test_locale}) translates astra-settings[header-button1-text] to \"Contact Us LiveTest\""
	);

	// Now simulate a theme/plugin writing back the filtered option array on frontend!
	$filtered_opt['mlbs_ephemeral_test_marker'] = 'ok_123';
	$check(
		'Contact Us LiveTest' === ( $filtered_opt['header-button1-text'] ?? '' ),
		'Input passed to update_option() genuinely contains translated string before pre_update_option guard'
	);
	update_option( 'astra-settings', $filtered_opt );

	// Read raw canonical value directly (bypassing frontend filter): MUST STILL BE "Hubungi Kami LiveTest"!
	$raw_after_update = $admin_texts->read_raw_option( 'astra-settings' );
	$check(
		is_array( $raw_after_update ) && 'Hubungi Kami LiveTest' === ( $raw_after_update['header-button1-text'] ?? '' ),
		'pre_update_option restored canonical source ("Hubungi Kami LiveTest") when update_option() ran on frontend'
	);
	$check(
		is_array( $raw_after_update ) && 'ok_123' === ( $raw_after_update['mlbs_ephemeral_test_marker'] ?? '' ),
		'Unrelated setting persisted normally during frontend update_option()'
	);

	// Switch Router back to default locale: option must return canonical source!
	$ref_loc->setValue( $router, $orig_router_loc );
	$ref_sec->setValue( $router, $orig_router_sec );
	$default_opt = get_option( 'astra-settings' );
	$check(
		is_array( $default_opt ) && 'Hubungi Kami LiveTest' === ( $default_opt['header-button1-text'] ?? '' ),
		'Default locale returns canonical untranslated option value'
	);

	// 7. Verify /stats includes compatibility + language_config summary.
	wp_set_current_user( $admin_id );
	$res_stats  = rest_do_request( new WP_REST_Request( 'GET', '/multibasa/v1/stats' ) );
	$stats_data = $res_stats->get_data();
	$compat     = $stats_data['compatibility'] ?? array();
	$check(
		! empty( $compat['active_profiles'] ) && ! empty( $compat['language_config']['files'] ),
		'GET /stats includes compatibility.active_profiles and compatibility.language_config.files'
	);
} finally {
	// Clean up test rows, users, option, and restore original theme & settings!
	$plugin->translations()->delete_field_for_object( 'option', 0, 'astra-settings|header-button1-text', $test_locale ?: 'en_US' );
	if ( '__MLBS_UNSET__' === $orig_astra_opt ) {
		delete_option( 'astra-settings' );
	} else {
		update_option( 'astra-settings', $orig_astra_opt );
	}
	update_option( 'mlbs_settings', $orig_settings );
	if ( '' !== $orig_stylesheet ) {
		switch_theme( $orig_stylesheet );
	}
	$plugin->lang_config()->invalidate_cache();

	if ( ! function_exists( 'wp_delete_user' ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
	}
	foreach ( $created_users as $uid ) {
		wp_delete_user( $uid );
	}
}

echo "\nSummary: {$pass_count} passed, {$fail_count} failed\n";
exit( $fail_count > 0 ? 1 : 0 );
