<?php
/**
 * Live WordPress + MariaDB End-to-End Verification for:
 * 1. Full-Site Translation Coverage (%) in GET /multibasa/v1/stats (all 10 scopes, honest math, _mlbs_excluded, kit skip, RBAC)
 * 2. Upgraded GET /multibasa/v1/translate/site-inventory (template_ids, admin_text_keys, pending_by_locale, include_drafts, RBAC 403)
 * 3. Custom HTML Widget (`widget_custom_html`) translation + `widget_custom_html_content` OutputFilter + pure Google Maps embed skip
 * 4. Template Block / Synced Pattern (`wp_block`) translation + `render_block_core/block` OutputFilter + T-01 XSS strip + embed preservation
 * 5. Theme/Plugin Options (`admin_texts`): Free REST `POST /admin-texts/ai` (`remaining`/`done`) + Pro async queue `job_type: admin_texts` (403 non-admin, 200 admin)
 * 6. Live Coverage Progression: translating newly created post, wp_block, widget_custom_html, and admin_text moves `pending_by_locale` down and coverage % up cleanly!
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/multibasa/live-coverage-and-translate-all-test.php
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
use MultiBasa\Frontend\Router;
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
		return 'mock-coverage-ai';
	}
	public function get_label(): string {
		return 'Mock Coverage AI';
	}
	public function translate_batch( array $items, string $source_locale, string $target_locale, array $context = array() ): array {
		$out = array();
		foreach ( $items as $k => $val ) {
			$out[ $k ] = 'TR_' . $target_locale . '[' . $val . ']';
		}
		return $out;
	}
	public function test_connection(): array {
		return array( 'ok' => true, 'message' => 'OK', 'latency_ms' => 1 );
	}
};

global $wpdb;
$t_table         = Schema::translations_table();
$orig_user_id    = get_current_user_id();
$orig_settings   = get_option( 'mlbs_settings', array() );
$orig_html_wid   = get_option( 'widget_custom_html', '__MLBS_UNSET__' );
$orig_template   = (string) get_option( 'template', '' );
$orig_stylesheet = (string) get_option( 'stylesheet', '' );
$orig_astra_opt  = get_option( 'astra-settings', '__MLBS_UNSET__' );
$created_users   = array();
$created_posts   = array();
$created_jobs    = array();
$test_locale     = 'fr_FR';

echo "=== Live Full-Site Coverage & 7-Scope Translate All E2E Suite ===\n";

try {
	$plugin->translator()->set_provider_override( $mock_provider );

	// Ensure a clean dedicated target locale (`fr_FR`) is active during the test (restored in finally).
	$settings_now             = is_array( $orig_settings ) ? $orig_settings : array();
	$settings_now['source_locale']  = 'en_US';
	$settings_now['target_locales'] = array( $test_locale );
	update_option( 'mlbs_settings', $settings_now );
	$plugin->settings()->flush_cache();

	// Temporarily activate Astra + seed 2 Astra admin_texts keys so admin_texts coverage is real.
	switch_theme( 'astra' );
	$plugin->lang_config()->invalidate_cache();
	$seed_astra                        = is_array( $orig_astra_opt ) ? $orig_astra_opt : array();
	$seed_astra['header-button1-text'] = 'Contact Support Now';
	$seed_astra['footer-copyright-editor'] = 'Copyright MultiBasa Test Co';
	update_option( 'astra-settings', $seed_astra );

	// Seed widget_custom_html with 1 translatable HTML widget AND 1 pure Google Maps embed widget.
	$seed_widgets = array(
		91 => array(
			'title'   => 'Office Hours Widget',
			'content' => '<p>Open Monday to Friday 9AM - 5PM.</p>',
		),
		92 => array(
			'title'   => '',
			'content' => '<iframe src="https://maps.google.com/maps?q=Jakarta&output=embed" width="600" height="450"></iframe>',
		),
		'_multiwidget' => 1,
	);
	update_option( 'widget_custom_html', $seed_widgets );

	// Create Admin + Delegated Translator users.
	$admin_id = (int) wp_insert_user(
		array(
			'user_login' => 'mlbs_cov_adm_' . getmypid(),
			'user_pass'  => 'Pass!' . getmypid(),
			'role'       => 'administrator',
		)
	);
	$translator_id = (int) wp_insert_user(
		array(
			'user_login' => 'mlbs_cov_tr_' . getmypid(),
			'user_pass'  => 'Pass!' . getmypid(),
			'role'       => 'author',
		)
	);
	$tr_user = get_user_by( 'id', $translator_id );
	if ( $tr_user instanceof \WP_User ) {
		$tr_user->add_cap( \MultiBasa\Core\Roles::CAP_TRANSLATE );
	}
	$created_users = array( $admin_id, $translator_id );

	wp_set_current_user( $admin_id );

	// Create test posts:
	// 1. Public published post
	$pub_post_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Coverage Test Article ' . getmypid(),
			'post_name'    => 'coverage-test-article-' . getmypid(),
			'post_content' => '<p>Hello world coverage content.</p>',
			'post_status'  => 'publish',
			'post_type'    => 'post',
			'post_author'  => $admin_id,
		)
	);
	// 2. Excluded post (_mlbs_excluded = '1')
	$excl_post_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Excluded Coverage Post ' . getmypid(),
			'post_content' => '<p>Should never be counted or queued.</p>',
			'post_status'  => 'publish',
			'post_type'    => 'post',
			'post_author'  => $admin_id,
		)
	);
	update_post_meta( $excl_post_id, Router::EXCLUDE_POST_META_KEY, '1' );
	// 3. Draft post (only included when include_drafts=1)
	$draft_post_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Draft Coverage Post ' . getmypid(),
			'post_content' => '<p>Draft body text.</p>',
			'post_status'  => 'draft',
			'post_type'    => 'post',
			'post_author'  => $admin_id,
		)
	);
	// 4. Synced Pattern (`wp_block`) with translatable text + Google Maps iframe
	$block_post_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Synced Footer Promo ' . getmypid(),
			'post_content' => '<!-- wp:paragraph --><p>Visit our flagship store today</p><!-- /wp:paragraph --><iframe src="https://maps.google.com/maps?q=Bali&output=embed" width="400" height="300"></iframe>',
			'post_status'  => 'publish',
			'post_type'    => 'wp_block',
			'post_author'  => $admin_id,
		)
	);
	// 5. Elementor kit (if post type exists or simulated via direct post_type) — must be excluded from template_ids!
	$kit_post_id = (int) wp_insert_post(
		array(
			'post_title'   => 'Default Kit ' . getmypid(),
			'post_content' => '<p>Global kit settings</p>',
			'post_status'  => 'publish',
			'post_type'    => 'elementor_library',
			'post_author'  => $admin_id,
		)
	);
	update_post_meta( $kit_post_id, '_elementor_template_type', 'kit' );

	$created_posts = array( $pub_post_id, $excl_post_id, $draft_post_id, $block_post_id, $kit_post_id );

	// Clean any pre-existing translations for $test_locale so measurements are pristine.
	$wpdb->delete( $t_table, array( 'target_locale' => $test_locale ), array( '%s' ) );

	// --- TEST 1: GET /stats returns full site_coverage with all 10 scopes ---
	$stats_res  = $dispatch( 'GET', '/stats' );
	$stats_data = is_array( $stats_res['data'] ) ? $stats_res['data'] : array();
	$assert( 200 === $stats_res['status'], 'Admin GET /stats returns HTTP 200' );
	$sc = is_array( $stats_data['site_coverage'] ?? null ) ? $stats_data['site_coverage'] : array();
	$assert( isset( $sc['total_units'], $sc['translated_units'], $sc['remaining_units'], $sc['overall_percent'] ), 'GET /stats includes site_coverage summary fields' );
	$scope_keys = array_map( static fn( array $s ): string => (string) ( $s['key'] ?? '' ), is_array( $sc['scopes'] ?? null ) ? $sc['scopes'] : array() );
	foreach ( array( 'content', 'templates', 'slugs', 'seo', 'taxonomies', 'menus_media', 'site_widgets', 'community', 'admin_texts', 'gettext' ) as $expected_scope ) {
		$assert( in_array( $expected_scope, $scope_keys, true ), "GET /stats site_coverage includes scope: {$expected_scope}" );
	}
	$assert( (int) ( $sc['remaining_units'] ?? 0 ) > 0 && (int) ( $sc['overall_percent'] ?? 100 ) < 100, 'Honest overall percent is < 100 while untranslated items remain' );

	// --- TEST 2: GET /translate/site-inventory (RBAC + structure + include_drafts + _mlbs_excluded + kit skip) ---
	wp_set_current_user( $translator_id );
	$inv_denied = $dispatch( 'GET', '/translate/site-inventory' );
	$assert( 403 === $inv_denied['status'], 'Non-admin delegated translator receives HTTP 403 on GET /translate/site-inventory' );

	// Non-admin GET /stats must NOT expose admin-only scopes (`templates`, `admin_texts`).
	$stats_tr       = $dispatch( 'GET', '/stats' );
	$tr_scope_keys  = array_map( static fn( array $s ): string => (string) ( $s['key'] ?? '' ), (array) ( $stats_tr['data']['site_coverage']['scopes'] ?? array() ) );
	$assert( 200 === $stats_tr['status'], 'Delegated translator GET /stats returns HTTP 200' );
	$assert( ! in_array( 'admin_texts', $tr_scope_keys, true ) && ! in_array( 'templates', $tr_scope_keys, true ), 'Delegated translator GET /stats hides admin-only scopes (templates, admin_texts)' );

	// Switch back to Admin for inventory checks.
	wp_set_current_user( $admin_id );
	$inv_pub_res  = $dispatch( 'GET', '/translate/site-inventory', array( 'include_drafts' => '0' ) );
	$inv_pub      = is_array( $inv_pub_res['data'] ) ? $inv_pub_res['data'] : array();
	$assert( 200 === $inv_pub_res['status'], 'Admin GET /translate/site-inventory?include_drafts=0 returns 200' );
	$assert( in_array( $pub_post_id, (array) ( $inv_pub['post_ids'] ?? array() ), true ), 'Inventory includes published post in post_ids' );
	$assert( ! in_array( $excl_post_id, (array) ( $inv_pub['post_ids'] ?? array() ), true ), 'Inventory skips _mlbs_excluded post' );
	$assert( ! in_array( $draft_post_id, (array) ( $inv_pub['post_ids'] ?? array() ), true ), 'Inventory excludes draft post when include_drafts=0' );
	$assert( in_array( $block_post_id, (array) ( $inv_pub['template_ids'] ?? array() ), true ), 'Inventory includes wp_block Synced Pattern in template_ids' );
	$assert( ! in_array( $block_post_id, (array) ( $inv_pub['post_ids'] ?? array() ), true ), 'Inventory separates wp_block from public post_ids' );
	$assert( ! in_array( $kit_post_id, (array) ( $inv_pub['template_ids'] ?? array() ), true ), 'Inventory excludes Elementor kit from template_ids' );

	$pending_fr = is_array( $inv_pub['pending_by_locale'][ $test_locale ] ?? null ) ? $inv_pub['pending_by_locale'][ $test_locale ] : array();
	$assert( in_array( $pub_post_id, (array) ( $pending_fr['post_ids'] ?? array() ), true ), 'pending_by_locale lists untranslated post in post_ids' );
	$assert( in_array( $pub_post_id, (array) ( $pending_fr['slug_ids'] ?? array() ), true ), 'pending_by_locale lists untranslated public post in slug_ids' );
	$assert( ! in_array( $block_post_id, (array) ( $pending_fr['slug_ids'] ?? array() ), true ), 'pending_by_locale does NOT waste slug translation on wp_block template' );
	$assert( ! in_array( $block_post_id, (array) ( $pending_fr['seo_ids'] ?? array() ), true ), 'pending_by_locale does NOT waste SEO translation on wp_block template' );
	$assert( in_array( $block_post_id, (array) ( $pending_fr['template_ids'] ?? array() ), true ), 'pending_by_locale lists untranslated wp_block in template_ids' );
	$assert( ! empty( $pending_fr['site_widgets_needed'] ), 'pending_by_locale marks site_widgets_needed = true before translation' );
	$assert( in_array( 'astra-settings|header-button1-text', (array) ( $pending_fr['admin_text_keys'] ?? array() ), true ), 'pending_by_locale includes untranslated Astra header-button1-text admin_text key' );

	// include_drafts=1 MUST include the draft post.
	$inv_drafts_res = $dispatch( 'GET', '/translate/site-inventory', array( 'include_drafts' => '1' ) );
	$inv_drafts     = is_array( $inv_drafts_res['data'] ) ? $inv_drafts_res['data'] : array();
	$assert( in_array( $draft_post_id, (array) ( $inv_drafts['post_ids'] ?? array() ), true ), 'Inventory includes draft post when include_drafts=1' );

	// --- TEST 3: Custom HTML Widget (`widget_custom_html`) collection, translation, pure-embed skip & OutputFilter ---
	$widget_fields     = $plugin->content()->collect_translatable_widget_fields();
	$has_html_title    = false;
	$has_html_content  = false;
	$has_gmaps_embed   = false;
	foreach ( $widget_fields as $wf ) {
		if ( 'title' === ( $wf['field_key'] ?? '' ) && 'Office Hours Widget' === ( $wf['source'] ?? '' ) ) {
			$has_html_title = true;
		}
		if ( 'content' === ( $wf['field_key'] ?? '' ) && '<p>Open Monday to Friday 9AM - 5PM.</p>' === ( $wf['source'] ?? '' ) ) {
			$has_html_content = true;
		}
		if ( str_contains( (string) ( $wf['source'] ?? '' ), 'maps.google.com/maps?q=Jakarta' ) ) {
			$has_gmaps_embed = true;
		}
	}
	$assert( $has_html_title, 'collect_translatable_widget_fields collects widget_custom_html title' );
	$assert( $has_html_content, 'collect_translatable_widget_fields collects widget_custom_html text content' );
	$assert( ! $has_gmaps_embed, 'collect_translatable_widget_fields SKIPS pure Google Maps iframe Custom HTML widget' );

	$plugin->content()->translate_site_identity( $test_locale, false );

	// Simulate frontend secondary locale to verify OutputFilter::filter_widget_content on widget_custom_html_content!
	$router_ref = new \ReflectionProperty( Router::class, 'current_locale' );
	$router_ref->setAccessible( true );
	$orig_router_locale = $router_ref->getValue( $plugin->router() );
	$router_ref->setValue( $plugin->router(), $test_locale );

	$rendered_html_widget = $plugin->output()->filter_widget_content(
		'<p>Open Monday to Friday 9AM - 5PM.</p>',
		array( 'title' => 'Office Hours Widget', 'content' => '<p>Open Monday to Friday 9AM - 5PM.</p>' )
	);
	$assert( str_contains( $rendered_html_widget, 'TR_' . $test_locale ), 'OutputFilter translates widget_custom_html_content on secondary locale' );

	// Verify T-01 XSS protection on widget_custom_html_content.
	$plugin->translations()->upsert(
		array(
			'object_type'     => 'widget',
			'object_id'       => 0,
			'field_key'       => 'content',
			'source_locale'   => 'en_US',
			'target_locale'   => $test_locale,
			'source_hash'     => $plugin->translations()->hash_text( '<p>Open Monday to Friday 9AM - 5PM.</p>' ),
			'source_text'     => '<p>Open Monday to Friday 9AM - 5PM.</p>',
			'translated_text' => '<p>Ouvert lundi-vendredi</p><script>alert(1)</script>',
			'is_manual'       => 1,
		)
	);
	$sanitized_widget = $plugin->output()->filter_widget_content( '<p>Open Monday to Friday 9AM - 5PM.</p>', array() );
	$assert( str_contains( $sanitized_widget, 'Ouvert lundi-vendredi' ) && ! str_contains( $sanitized_widget, '<script>' ), 'OutputFilter strips <script> from widget_custom_html translation (T-01)' );

	// --- TEST 4: Synced Pattern (`wp_block`) translation + `render_block_core/block` + embed preservation + T-01 ---
	$router_ref->setValue( $plugin->router(), $orig_router_locale );
	$plugin->content()->translate_post( $block_post_id, $test_locale, false );

	$router_ref->setValue( $plugin->router(), $test_locale );
	$src_block_html = '<p>Visit our flagship store today</p><iframe src="https://maps.google.com/maps?q=Bali&output=embed" width="400" height="300"></iframe>';
	$rendered_block = $plugin->output()->filter_reusable_block_output(
		$src_block_html,
		array( 'blockName' => 'core/block', 'attrs' => array( 'ref' => $block_post_id ) )
	);
	$assert( str_contains( $rendered_block, 'TR_' . $test_locale ), 'OutputFilter::filter_reusable_block_output renders translated wp_block content' );
	$assert( str_contains( $rendered_block, 'maps.google.com/maps?q=Bali' ), 'OutputFilter::filter_reusable_block_output preserves Google Maps <iframe> embed' );

	// Also verify filter_block_template() against a simulated WP_Block_Template backed by wp_id!
	$fake_tpl          = new \stdClass();
	$fake_tpl->wp_id   = $block_post_id;
	$fake_tpl->content = (string) get_post_field( 'post_content', $block_post_id );
	$filtered_tpl      = $plugin->output()->filter_block_template( $fake_tpl );
	$assert( is_object( $filtered_tpl ) && str_contains( (string) ( $filtered_tpl->content ?? '' ), 'TR_' . $test_locale ), 'OutputFilter::filter_block_template translates DB-backed block template content' );
	$assert( is_object( $filtered_tpl ) && str_contains( (string) ( $filtered_tpl->content ?? '' ), 'maps.google.com/maps?q=Bali' ), 'OutputFilter::filter_block_template preserves Google Maps <iframe> embed' );

	$router_ref->setValue( $plugin->router(), $orig_router_locale );

	// --- TEST 5: admin_texts — Free REST remaining/done + Pro Queue RBAC (403 non-admin, 200 admin) ---
	wp_set_current_user( $translator_id );
	$pro_at_denied = $dispatch(
		'POST',
		'/jobs/start',
		array(),
		array(
			'job_type'      => 'admin_texts',
			'target_locale' => $test_locale,
			'ids'           => array( 'astra-settings|header-button1-text' ),
		)
	);
	$assert( 403 === $pro_at_denied['status'], 'Non-admin receives HTTP 403 when starting Pro admin_texts job' );

	// Admin starts Pro admin_texts job for header-button1-text and ticks to completion!
	wp_set_current_user( $admin_id );
	$pro_at_start = $dispatch(
		'POST',
		'/jobs/start',
		array(),
		array(
			'job_type'      => 'admin_texts',
			'target_locale' => $test_locale,
			'ids'           => array( 'astra-settings|header-button1-text' ),
		)
	);
	$at_job_id = (int) ( $pro_at_start['data']['job_id'] ?? 0 );
	$assert( 200 === $pro_at_start['status'] && $at_job_id > 0, 'Admin starts Pro admin_texts background job successfully' );
	if ( $at_job_id > 0 ) {
		$created_jobs[] = $at_job_id;
		$tick_res       = $dispatch( 'POST', '/jobs/' . $at_job_id . '/tick' );
		$assert( 200 === $tick_res['status'] && 'completed' === (string) ( $tick_res['data']['job']['status'] ?? '' ), 'Pro QueueWorker completes admin_texts job cleanly' );
	}

	// Free POST /admin-texts/ai translates remaining footer-copyright-editor and reports accurate remaining/done.
	$free_at_res  = $dispatch(
		'POST',
		'/admin-texts/ai',
		array(),
		array(
			'locale'     => $test_locale,
			'field_keys' => array( 'astra-settings|footer-copyright-editor' ),
		)
	);
	$free_at_data = is_array( $free_at_res['data'] ) ? $free_at_res['data'] : array();
	$assert( 200 === $free_at_res['status'] && ! empty( $free_at_data['ok'] ), 'Free POST /admin-texts/ai translates remaining Astra option' );
	$assert( array_key_exists( 'remaining', $free_at_data ) && array_key_exists( 'done', $free_at_data ), 'Free POST /admin-texts/ai returns remaining and done fields' );

	// --- TEST 6: Verify pending_by_locale and site_coverage updated cleanly after translations! ---
	$plugin->content()->translate_post( $pub_post_id, $test_locale, false );
	$plugin->seo()->translate_post_slug( $pub_post_id, $test_locale, false );
	$plugin->seo()->translate_post_seo_full( $pub_post_id, $test_locale, false );

	$inv_after_res = $dispatch( 'GET', '/translate/site-inventory', array( 'include_drafts' => '0' ) );
	$pending_after = is_array( $inv_after_res['data']['pending_by_locale'][ $test_locale ] ?? null )
		? $inv_after_res['data']['pending_by_locale'][ $test_locale ]
		: array();

	$assert( ! in_array( $pub_post_id, (array) ( $pending_after['post_ids'] ?? array() ), true ), 'Translated post removed from pending_by_locale.post_ids' );
	$assert( ! in_array( $pub_post_id, (array) ( $pending_after['slug_ids'] ?? array() ), true ), 'Translated slug removed from pending_by_locale.slug_ids' );
	$assert( ! in_array( $block_post_id, (array) ( $pending_after['template_ids'] ?? array() ), true ), 'Translated wp_block removed from pending_by_locale.template_ids' );
	$assert( ! in_array( 'astra-settings|header-button1-text', (array) ( $pending_after['admin_text_keys'] ?? array() ), true ), 'Translated Astra header-button1-text removed from pending_by_locale.admin_text_keys' );
	$assert( ! in_array( 'astra-settings|footer-copyright-editor', (array) ( $pending_after['admin_text_keys'] ?? array() ), true ), 'Translated Astra footer-copyright-editor removed from pending_by_locale.admin_text_keys' );
	$assert( empty( $pending_after['site_widgets_needed'] ), 'site_widgets_needed becomes false after translating site identity + custom HTML widgets' );

	$stats_after  = $dispatch( 'GET', '/stats' );
	$sc_before_tr = (int) ( $sc['translated_units'] ?? 0 );
	$sc_after_tr  = (int) ( $stats_after['data']['site_coverage']['translated_units'] ?? 0 );
	$assert( $sc_after_tr > $sc_before_tr, "GET /stats site_coverage.translated_units increased ({$sc_before_tr} -> {$sc_after_tr})" );

	$assert( empty( $plugin_php_issues ), 'Zero PHP warnings/notices/deprecations in MultiBasa Free & Pro' );
	if ( ! empty( $plugin_php_issues ) ) {
		foreach ( $plugin_php_issues as $iss ) {
			fwrite( STDERR, "  PHP ISSUE: {$iss}\n" );
		}
	}
} finally {
	$plugin->translator()->set_provider_override( null );
	if ( isset( $router_ref, $orig_router_locale ) ) {
		$router_ref->setValue( $plugin->router(), $orig_router_locale );
	}
	foreach ( $created_posts as $pid ) {
		if ( $pid > 0 ) {
			delete_post_meta( $pid, '_elementor_template_type' );
			wp_delete_post( $pid, true );
		}
	}
	if ( ! empty( $created_jobs ) ) {
		$jobs_table = \MultiBasa\Pro\Database\ProSchema::jobs_table();
		foreach ( $created_jobs as $jid ) {
			$wpdb->delete( $jobs_table, array( 'id' => $jid ), array( '%d' ) );
		}
	}
	$wpdb->delete( $t_table, array( 'target_locale' => $test_locale ), array( '%s' ) );

	if ( '__MLBS_UNSET__' === $orig_html_wid ) {
		delete_option( 'widget_custom_html' );
	} else {
		update_option( 'widget_custom_html', $orig_html_wid );
	}
	if ( '__MLBS_UNSET__' === $orig_astra_opt ) {
		delete_option( 'astra-settings' );
	} else {
		update_option( 'astra-settings', $orig_astra_opt );
	}
	if ( '' !== $orig_stylesheet ) {
		switch_theme( $orig_stylesheet );
	} elseif ( '' !== $orig_template ) {
		switch_theme( $orig_template );
	}
	$plugin->lang_config()->invalidate_cache();

	update_option( 'mlbs_settings', $orig_settings );
	$plugin->settings()->flush_cache();

	require_once ABSPATH . 'wp-admin/includes/user.php';
	foreach ( $created_users as $uid ) {
		if ( $uid > 0 ) {
			wp_delete_user( $uid );
		}
	}
	wp_set_current_user( $orig_user_id );
}

echo "\nSummary: {$pass_count} passed, {$fail_count} failed.\n";
exit( $fail_count > 0 ? 1 : 0 );
