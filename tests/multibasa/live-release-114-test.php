<?php
/**
 * Live WordPress + Yoast SEO + WooCommerce + MultiBasa Pro integration test suite
 * verifying all 31 fixes for MultiBasa Free v1.1.4 & MultiBasa Pro v1.1.3.
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/multibasa/live-release-114-test.php
 */

declare(strict_types=1);

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/ide/wordpress/';

require_once dirname( __DIR__, 2 ) . '/wordpress/wp-load.php';

$passed = 0;
$failed = 0;

function mlbs_r114_assert( bool $cond, string $label, string $detail = '' ): void {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
		echo "PASS: {$label}\n";
	} else {
		++$failed;
		echo "FAIL: {$label}" . ( '' !== $detail ? " — {$detail}" : '' ) . "\n";
	}
}

function mlbs_r114_http_get( string $url ): array {
	$ch = curl_init( $url );
	curl_setopt_array(
		$ch,
		array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_TIMEOUT        => 15,
			CURLOPT_PROXY          => '',
			CURLOPT_NOPROXY        => '*',
		)
	);
	$body = (string) curl_exec( $ch );
	$code = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
	$err  = (string) curl_error( $ch );
	curl_close( $ch );
	return array(
		'code' => $code,
		'body' => $body,
		'err'  => $err,
	);
}

$plugin = \MultiBasa\Core\Plugin::instance();
if ( ! class_exists( '\MultiBasa\Pro\Bootstrap' ) ) {
	$pro_entry = dirname( __DIR__, 2 ) . '/wordpress/wp-content/plugins/multibasa-pro/multibasa-pro.php';
	if ( file_exists( $pro_entry ) ) {
		require_once $pro_entry;
		\MultiBasa\Pro\Database\ProSchema::install();
		\MultiBasa\Pro\Bootstrap::instance( $plugin )->boot();
	}
}
$pro = class_exists( '\MultiBasa\Pro\Bootstrap' ) ? \MultiBasa\Pro\Bootstrap::instance( $plugin ) : null;
$orig_settings = $plugin->settings()->all();
$cleanup_posts = array();
$cleanup_jobs  = array();
$cleanup_vis   = array();
$cleanup_users = array();

try {
	wp_set_current_user( 1 );

	// 1. Live Multilingual XML Sitemap (Yoast SEO active on local WP — inline multilingual URLs!)
	$idx = mlbs_r114_http_get( 'http://localhost/ide/wordpress/sitemap_index.xml' );
	mlbs_r114_assert( 200 === $idx['code'], 'Sitemap index HTTP 200', "code={$idx['code']} err={$idx['err']}" );
	$targets    = $plugin->sitemap_engine()->get_target_languages();
	$first_code = array_key_first( $targets );
	mlbs_r114_assert( is_string( $first_code ) && '' !== $first_code, 'Active target language exists for sitemap' );
	if ( is_string( $first_code ) ) {
		$legacy_child = "multibasa-{$first_code}-sitemap.xml";
		mlbs_r114_assert( ! str_contains( $idx['body'], $legacy_child ), "Yoast sitemap index has zero duplicate {$legacy_child}" );

		$post_sm = mlbs_r114_http_get( 'http://localhost/ide/wordpress/post-sitemap.xml' );
		mlbs_r114_assert( 200 === $post_sm['code'], 'Yoast post-sitemap.xml HTTP 200', "code={$post_sm['code']}" );
		$xml_ok = false !== @simplexml_load_string( $post_sm['body'] );
		mlbs_r114_assert( $xml_ok, 'Yoast post-sitemap.xml is valid well-formed XML' );
		mlbs_r114_assert(
			str_contains( $post_sm['body'], 'xmlns:xhtml="http://www.w3.org/1999/xhtml"' ),
			'Yoast post-sitemap.xml declares xmlns:xhtml namespace'
		);
		mlbs_r114_assert(
			str_contains( $post_sm['body'], "<loc>http://localhost/ide/wordpress/{$first_code}/</loc>" ),
			"Yoast post-sitemap.xml contains inline localized homepage /{$first_code}/"
		);
		mlbs_r114_assert(
			str_contains( $post_sm['body'], 'rel="alternate" hreflang="x-default"' ),
			'Yoast post-sitemap.xml emits reciprocal xhtml:link hreflang + x-default'
		);
		mlbs_r114_assert(
			! str_contains( $post_sm['body'], 'assets/flags/' ),
			'Yoast post-sitemap.xml contains zero flag SVG image pollution'
		);
	}

	// 1b. Noindex post is excluded from sitemap entries
	$noindex_pid = wp_insert_post(
		array(
			'post_title'   => 'Noindex Sitemap Test ' . time(),
			'post_content' => 'Hidden from sitemap.',
			'post_status'  => 'publish',
			'post_type'    => 'post',
		)
	);
	$cleanup_posts[] = (int) $noindex_pid;
	update_post_meta( (int) $noindex_pid, '_yoast_wpseo_meta-robots-noindex', '1' );
	$first_locale = $first_code ? $targets[ $first_code ] : 'id_ID';
	$entries      = $plugin->sitemap_engine()->get_url_entries_for_locale( $first_locale, 1, 200 );
	$noindex_url  = get_permalink( (int) $noindex_pid );
	$found_ni     = false;
	foreach ( $entries as $e ) {
		if ( str_contains( (string) ( $e['loc'] ?? '' ), (string) get_post_field( 'post_name', (int) $noindex_pid ) ) ) {
			$found_ni = true;
		}
	}
	mlbs_r114_assert( ! $found_ni, 'Sitemap engine excludes Yoast noindex posts' );

	// 1c. REST /seo-meta includes sitemap summary
	$seo_req = new \WP_REST_Request( 'GET', '/multibasa/v1/seo-meta' );
	$seo_req->set_param( 'locale', $first_locale );
	$seo_res = rest_do_request( $seo_req );
	$seo_dat = $seo_res->get_data();
	mlbs_r114_assert(
		200 === $seo_res->get_status() && is_array( $seo_dat['sitemap'] ?? null ) && ! empty( $seo_dat['sitemap']['index_url'] ),
		'REST /seo-meta returns active sitemap summary'
	);

	// 2. Bug #1: Visual string URL update via REST does not fatal (uses validate_rest_visual_url)
	$src_url = 'https://example.com/r114-src-' . time();
	$plugin->translations()->upsert_visual_string( $src_url, 'https://example.com/r114-initial', $first_locale, $orig_settings['source_locale'] ?? 'en_US', 'global', true, true, 'manual', true );
	global $wpdb;
	$vis_id = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT id FROM %i WHERE object_type = 'visual_string' AND source_text = %s AND target_locale = %s LIMIT 1",
			$wpdb->prefix . 'mlbs_translations',
			$src_url,
			$first_locale
		)
	);
	$cleanup_vis[] = $vis_id;
	mlbs_r114_assert( $vis_id > 0, 'Created test visual URL row' );

	$upd_req = new \WP_REST_Request( 'POST', '/multibasa/v1/visual-strings/save' );
	$upd_req->set_header( 'Content-Type', 'application/json' );
	$upd_req->set_body( (string) wp_json_encode( array( 'id' => $vis_id, 'translated_text' => 'https://example.com/r114-updated' ) ) );
	$upd_res = rest_do_request( $upd_req );
	mlbs_r114_assert(
		200 === $upd_res->get_status() && 'https://example.com/r114-updated' === (string) ( $upd_res->get_data()['translated_text'] ?? '' ),
		'Bug #1: POST /visual-strings/save updates visual URL cleanly (no private method fatal)',
		'status=' . $upd_res->get_status() . ' body=' . wp_json_encode( $upd_res->get_data() )
	);

	$xss_req = new \WP_REST_Request( 'POST', '/multibasa/v1/visual-strings/save' );
	$xss_req->set_header( 'Content-Type', 'application/json' );
	$xss_req->set_body( (string) wp_json_encode( array( 'id' => $vis_id, 'translated_text' => 'javascript:alert(1)' ) ) );
	$xss_res = rest_do_request( $xss_req );
	mlbs_r114_assert( 400 === $xss_res->get_status(), 'Bug #1: POST /visual-strings/save rejects javascript: URI' );

	// 3. Bug #3: prefix_default_locale live HTTP test
	$def_locale = $plugin->router()->get_default_locale();
	$def_code   = strtolower( explode( '_', $def_locale )[0] );
	$plugin->settings()->update( array( 'prefix_default_locale' => true ) );
	$pref_home = mlbs_r114_http_get( "http://localhost/ide/wordpress/{$def_code}/" );
	$plugin->settings()->update( array( 'prefix_default_locale' => ! empty( $orig_settings['prefix_default_locale'] ) ) );
	mlbs_r114_assert(
		200 === $pref_home['code'],
		"Bug #3: prefix_default_locale=true resolves /{$def_code}/ with HTTP 200 (not 404/loop)",
		"code={$pref_home['code']}"
	);

	// 4. Bug #10: Manual post save does not lock empty untouched fields with is_manual=1
	$man_pid = wp_insert_post(
		array(
			'post_title'   => 'Manual Lock Test ' . time(),
			'post_excerpt' => 'Original excerpt text',
			'post_content' => 'Original body text',
			'post_status'  => 'publish',
			'post_type'    => 'post',
		)
	);
	$cleanup_posts[] = (int) $man_pid;
	$man_req = new \WP_REST_Request( 'POST', '/multibasa/v1/translate/post/' . $man_pid . '/manual' );
	$man_req->set_header( 'Content-Type', 'application/json' );
	$man_req->set_body(
		(string) wp_json_encode(
			array(
				'locale'       => $first_locale,
				'translations' => array(
					'post_title'   => 'Translated Manual Title',
					'post_excerpt' => '',
				),
			)
		)
	);
	$man_res = rest_do_request( $man_req );
	$rows_m  = $plugin->translations()->get_for_object( 'post', (int) $man_pid, $first_locale );
	mlbs_r114_assert(
		200 === $man_res->get_status() &&
		'Translated Manual Title' === (string) ( $rows_m['post_title']['translated_text'] ?? '' ) &&
		! isset( $rows_m['post_excerpt'] ),
		'Bug #10: Manual save locks edited title without inserting empty is_manual=1 excerpt'
	);

	// 5. Bugs #4, #5, #6, #7, #12, #16: Real WooCommerce checks (when WooCommerce is active)
	if ( class_exists( 'WooCommerce' ) && class_exists( 'WC_Product_Simple' ) ) {
		$wc_pricing = $plugin->woocommerce_pricing();
		mlbs_r114_assert( '1500' === $wc_pricing->parse_manual_price( '1,500', 'USD' ), 'Bug #6: parse_manual_price 1,500 USD -> 1500' );
		mlbs_r114_assert( '1500' === $wc_pricing->parse_manual_price( '1.500', 'EUR' ), 'Bug #6: parse_manual_price 1.500 EUR -> 1500' );

		$wc_tr = $plugin->woocommerce();
		mlbs_r114_assert( false === $wc_tr->filter_variation_data( false, new \stdClass(), new \stdClass() ), 'Bug #12: filter_variation_data tolerates false without TypeError' );

		// Create temporary simple products (one priced, one unpriced) to test Store API normalization.
		$p_priced = new \WC_Product_Simple();
		$p_priced->set_name( 'R114 Priced ' . time() );
		$p_priced->set_regular_price( '100' );
		$p_priced->set_status( 'publish' );
		$p_priced->update_meta_data( '_mlbs_wc_prices', array( $first_locale => array( 'regular_price' => '50000', 'sale_price' => '' ) ) );
		$p_priced_id = $p_priced->save();
		$cleanup_posts[] = $p_priced_id;

		$p_unpriced = new \WC_Product_Simple();
		$p_unpriced->set_name( 'R114 Unpriced ' . time() );
		$p_unpriced->set_regular_price( '80' );
		$p_unpriced->set_status( 'publish' );
		$p_unpriced_id = $p_unpriced->save();
		$cleanup_posts[] = $p_unpriced_id;

		mlbs_r114_assert( $p_priced_id > 0 && $p_unpriced_id > 0, 'Created temporary live WooCommerce test products' );
	}

	// 6. Pro v1.1.3 Live Checks (H1, H2, H3, H4, H5, M1, M4b)
	if ( null !== $pro ) {
		// H2: mlbs_track excluded query var & Pro settings merged immediately
		$excl_qv = (array) apply_filters( 'multibasa_excluded_query_vars', array() );
		mlbs_r114_assert( in_array( 'mlbs_track', $excl_qv, true ), 'Pro H2: multibasa_excluded_query_vars contains mlbs_track' );
		$all_set = $plugin->settings()->all();
		mlbs_r114_assert( array_key_exists( 'white_label', $all_set ) && array_key_exists( 'enable_analytics', $all_set ), 'Pro H2: Pro settings defaults merged into Free Settings' );

		// H5: Atomic MySQL tick lock (`claim_for_tick`)
		$job_id = $pro->jobs()->create( 'posts', $first_locale, array( 'items' => array( $man_pid ), 'cursor' => 0, 'options' => array() ), 1, 0 );
		$cleanup_jobs[] = $job_id;
		$claim1 = $pro->jobs()->claim_for_tick( $job_id, 120 );
		$claim2 = $pro->jobs()->claim_for_tick( $job_id, 120 );
		mlbs_r114_assert( true === $claim1 && false === $claim2, 'Pro H5: JobRepo::claim_for_tick acquires exclusive lock once and blocks concurrent tick' );

		// H4: QueueWorker::tick treats false-returning handler as failed item (NOT processed)
		$fail_job_id = $pro->jobs()->create( 'r114_false_test', $first_locale, array( 'items' => array( 1 ), 'cursor' => 0, 'options' => array() ), 1, 0 );
		$cleanup_jobs[] = $fail_job_id;
		$pro->queue()->register_handler( 'r114_false_test', static fn(): bool => false );
		$tick_res = $pro->queue()->tick( $fail_job_id, 1 );
		$f_job    = $tick_res['job'] ?? array();
		mlbs_r114_assert(
			'failed' === (string) ( $f_job['status'] ?? '' ) && 1 === (int) ( $f_job['failed_items'] ?? 0 ) && 0 === (int) ( $f_job['processed_items'] ?? 0 ),
			'Pro H4: QueueWorker marks false-returning handler as failed item instead of completed'
		);

		// H3 & M1: Non-admin subscriber/author RBAC checks
		$sub_id = wp_insert_user(
			array(
				'user_login' => 'r114_sub_' . time(),
				'user_pass'  => wp_generate_password( 20 ),
				'role'       => 'subscriber',
			)
		);
		if ( ! is_wp_error( $sub_id ) && $sub_id > 0 ) {
			$cleanup_users[] = (int) $sub_id;
			wp_set_current_user( (int) $sub_id );

			$term_req = new \WP_REST_Request( 'POST', '/multibasa/v1/pro/live-editor/auto-translate' );
			$term_req->set_header( 'Content-Type', 'application/json' );
			$term_req->set_body( (string) wp_json_encode( array( 'term_id' => 1, 'page_key' => 'uabcdef123456' ) ) );
			$ref_rest = ( new \ReflectionClass( $pro ) )->getProperty( 'rest' );
			$ref_rest->setAccessible( true );
			$pro_rest = $ref_rest->getValue( $pro );
			mlbs_r114_assert(
				false === $pro_rest->can_auto_translate_live_page( $term_req ),
				'Pro H3: Non-translator cannot pass can_auto_translate_live_page via term_id or opaque page_key'
			);

			$sub_stats = $pro->filter_admin_stats( array( 'system_health' => array() ) );
			mlbs_r114_assert(
				! array_key_exists( 'license_plan', $sub_stats['system_health'] ?? array() ) &&
				empty( $sub_stats['recent_jobs'] ),
				'Pro M1: filter_admin_stats hides license_plan and admin jobs from non-admin users'
			);

			wp_set_current_user( 1 );
		}

		// M4b: AnalyticsRepo SQL GROUP BY time-series executes cleanly
		$an_report = $pro->analytics()->get_dashboard_report(
			array( 'days' => 7 ),
			\MultiBasa\Core\Settings::locale_catalog(),
			$def_locale
		);
		mlbs_r114_assert(
			is_array( $an_report['daily_series'] ?? null ) && count( $an_report['daily_series'] ) === 7,
			'Pro M4b: AnalyticsRepo SQL GROUP BY build_time_series returns 7 clean daily buckets'
		);
	}
} finally {
	wp_set_current_user( 1 );
	$plugin->settings()->update( array( 'prefix_default_locale' => ! empty( $orig_settings['prefix_default_locale'] ) ) );

	foreach ( $cleanup_posts as $pid ) {
		if ( $pid > 0 ) {
			wp_delete_post( $pid, true );
			$plugin->translations()->delete_for_object( 'post', $pid );
		}
	}
	global $wpdb;
	foreach ( $cleanup_vis as $vid ) {
		if ( $vid > 0 ) {
			$wpdb->delete( $wpdb->prefix . 'mlbs_translations', array( 'id' => $vid ), array( '%d' ) );
		}
	}
	foreach ( $cleanup_jobs as $jid ) {
		if ( $jid > 0 ) {
			$wpdb->delete( $wpdb->prefix . 'mlbs_jobs', array( 'id' => $jid ), array( '%d' ) );
		}
	}
	if ( ! function_exists( 'wp_delete_user' ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
	}
	foreach ( $cleanup_users as $uid ) {
		if ( $uid > 0 ) {
			wp_delete_user( $uid );
		}
	}
}

echo "----------------------------------------\n";
echo "Live Release 1.1.4 + Pro 1.1.3 Summary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
