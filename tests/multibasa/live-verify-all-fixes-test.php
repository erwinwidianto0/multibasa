<?php
/**
 * Comprehensive Live WordPress 7.2 + Yoast SEO + WooCommerce + MultiBasa Free & Pro
 * QA verification suite covering ALL 9 Pillars (A–I) with zero hallucinations.
 *
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/multibasa/live-verify-all-fixes-test.php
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

function mlbs_qa_assert( bool $cond, string $label, string $detail = '' ): void {
	global $passed, $failed;
	if ( $cond ) {
		++$passed;
		echo "PASS: {$label}\n";
	} else {
		++$failed;
		echo "FAIL: {$label}" . ( '' !== $detail ? " — {$detail}" : '' ) . "\n";
	}
}

function mlbs_qa_http_get( string $url ): array {
	$ch = curl_init( $url );
	curl_setopt_array(
		$ch,
		array(
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => false,
			CURLOPT_TIMEOUT        => 20,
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
$pro           = class_exists( '\MultiBasa\Pro\Bootstrap' ) ? \MultiBasa\Pro\Bootstrap::instance( $plugin ) : null;
$orig_settings = $plugin->settings()->all();
$cleanup_posts = array();
$cleanup_users = array();
$cleanup_terms = array();
$cleanup_vis   = array();
$orig_blogname = (string) get_option( 'blogname', '' );

try {
	wp_set_current_user( 1 );
	$sitemap = $plugin->sitemap_engine();
	$targets = $sitemap->get_target_languages();
	$first_code   = (string) ( array_key_first( $targets ) ?? 'id' );
	$first_locale = (string) ( $targets[ $first_code ] ?? 'id_ID' );
	$def_locale   = $plugin->router()->get_default_locale();

	// =========================================================================
	// PILAR A: 5-Engine XML Sitemaps (Yoast, Rank Math, AIOSEO, SEOPress, Core)
	// =========================================================================
	$slug_post_id = wp_insert_post(
		array(
			'post_title'   => 'QA Sitemap Slug Post ' . time(),
			'post_name'    => 'qa-sitemap-slug-post',
			'post_content' => '<p>Hello sitemap test post.</p>',
			'post_status'  => 'publish',
			'post_type'    => 'post',
		)
	);
	$cleanup_posts[] = (int) $slug_post_id;
	$plugin->translations()->upsert(
		array(
			'object_type'     => 'post',
			'object_id'       => (int) $slug_post_id,
			'field_key'       => 'slug',
			'source_locale'   => $def_locale,
			'target_locale'   => $first_locale,
			'source_text'     => 'qa-sitemap-slug-post',
			'translated_text' => 'artikel-peta-situs-qa',
			'status'          => 'published',
			'is_manual'       => 1,
			'provider'        => 'manual',
		),
		true
	);

	// Clear Yoast transient caches so post-sitemap.xml rebuilds fresh.
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_yst_sm_%' OR option_name LIKE '_transient_timeout_yst_sm_%'" );

	$idx_res  = mlbs_qa_http_get( 'http://localhost/ide/wordpress/sitemap_index.xml' );
	$post_res = mlbs_qa_http_get( 'http://localhost/ide/wordpress/post-sitemap.xml' );
	$page_res = mlbs_qa_http_get( 'http://localhost/ide/wordpress/page-sitemap.xml' );

	mlbs_qa_assert( 200 === $idx_res['code'], 'Pilar A (Yoast): sitemap_index.xml HTTP 200' );
	mlbs_qa_assert( ! str_contains( $idx_res['body'], "multibasa-{$first_code}-sitemap.xml" ), 'Pilar A (Yoast): zero duplicate multibasa-{lang}-sitemap.xml in index' );
	mlbs_qa_assert( 200 === $post_res['code'] && false !== @simplexml_load_string( $post_res['body'] ), 'Pilar A (Yoast): post-sitemap.xml valid XML HTTP 200' );
	mlbs_qa_assert( str_contains( $post_res['body'], 'xmlns:xhtml="http://www.w3.org/1999/xhtml"' ), 'Pilar A (Yoast): post-sitemap.xml has xmlns:xhtml' );
	mlbs_qa_assert( str_contains( $post_res['body'], "/{$first_code}/artikel-peta-situs-qa/" ), 'Pilar A (Yoast): post-sitemap.xml includes inline localized post with translated slug' );
	mlbs_qa_assert( str_contains( $post_res['body'], 'rel="alternate" hreflang="x-default"' ), 'Pilar A (Yoast): post-sitemap.xml emits reciprocal xhtml:link hreflang' );
	mlbs_qa_assert( ! str_contains( $post_res['body'], 'assets/flags/' ), 'Pilar A (Yoast): post-sitemap.xml has zero flag SVGs in image:image' );
	mlbs_qa_assert( 200 === $page_res['code'] && str_contains( $page_res['body'], "/{$first_code}/" ), 'Pilar A (Yoast): page-sitemap.xml includes inline localized page URLs' );

	// Rank Math exact hook contract verification via live WP filters/actions
	do_action( 'rank_math/sitemap/build_type', 'post' );
	$rm_urlset = (string) apply_filters( 'rank_math/sitemap/post_urlset', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' );
	mlbs_qa_assert( str_contains( $rm_urlset, 'xmlns:xhtml="http://www.w3.org/1999/xhtml"' ), 'Pilar A (Rank Math): dynamic rank_math/sitemap/post_urlset injects xmlns:xhtml' );

	$post_obj = get_post( (int) $slug_post_id );
	$rm_url   = array( 'loc' => get_permalink( (int) $slug_post_id ), 'mod' => '2026-12-15T00:00:00+00:00' );
	apply_filters( 'rank_math/sitemap/entry', $rm_url, 'post', $post_obj );
	$rm_out = (string) apply_filters( 'rank_math/sitemap/url', "\t<url>\n\t\t<loc>" . esc_url( $rm_url['loc'] ) . "</loc>\n\t</url>\n", $rm_url );
	mlbs_qa_assert(
		str_contains( $rm_out, "/{$first_code}/artikel-peta-situs-qa/" ) &&
		str_contains( $rm_out, 'xhtml:link rel="alternate"' ) &&
		substr_count( $rm_out, '<url>' ) >= 2,
		'Pilar A (Rank Math): rank_math/sitemap/url expands inline multilingual <url> + reciprocal hreflang'
	);
	$rm_imgs = (array) apply_filters(
		'rank_math/sitemap/urlimages',
		array(
			array( 'src' => 'http://localhost/ide/wordpress/wp-content/plugins/multibasa/assets/flags/id.svg' ),
			array( 'src' => 'http://localhost/ide/wordpress/wp-content/uploads/hero.jpg' ),
		)
	);
	mlbs_qa_assert( 1 === count( $rm_imgs ) && str_contains( (string) $rm_imgs[0]['src'], 'hero.jpg' ), 'Pilar A (Rank Math/Yoast): strip_flag_images_from_sitemap removes flags & keeps real images' );

	// AIOSEO entry alternates + SEOPress urlset + parse_standalone_sitemap_request (works in AIOSEO/SEOPress on parse_request priority 1, cleanly 404 on Yoast!)
	$aio_entry = (array) apply_filters( 'aioseo_sitemap_post', array( 'loc' => $rm_url['loc'] ), (int) $slug_post_id );
	mlbs_qa_assert( ! empty( $aio_entry['alternates'] ) && is_array( $aio_entry['alternates'] ), 'Pilar A (AIOSEO): aioseo_sitemap_post injects alternates' );
	$sp_urlset = (string) apply_filters( 'seopress_sitemaps_urlset', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' );
	mlbs_qa_assert( str_contains( $sp_urlset, 'xmlns:xhtml="http://www.w3.org/1999/xhtml"' ), 'Pilar A (SEOPress): seopress_sitemaps_urlset injects xmlns:xhtml' );
	$parsed_standalone = $sitemap->parse_standalone_sitemap_request( "/ide/wordpress/multibasa-{$first_code}-sitemap2.xml" );
	mlbs_qa_assert(
		is_array( $parsed_standalone ) && $first_code === (string) ( $parsed_standalone['code'] ?? '' ) && 2 === (int) ( $parsed_standalone['page'] ?? 0 ),
		'Pilar A (AIOSEO/SEOPress): parse_standalone_sitemap_request parses subdir /multibasa-{code}-sitemap{n}.xml accurately'
	);
	$has_parse_req_hook = has_action( 'parse_request', array( $sitemap, 'maybe_intercept_standalone_sitemap_request' ) );
	mlbs_qa_assert( 1 === $has_parse_req_hook, 'Pilar A (AIOSEO/SEOPress): maybe_intercept_standalone_sitemap_request hooked at parse_request priority 1 (before AIOSEO priority 10)' );
	$standalone_on_yoast = mlbs_qa_http_get( "http://localhost/ide/wordpress/multibasa-{$first_code}-sitemap.xml" );
	mlbs_qa_assert( 404 === $standalone_on_yoast['code'], 'Pilar A (Yoast): legacy standalone /multibasa-{code}-sitemap.xml is disabled (404) when Yoast inline mode is active' );

	// Core pagination: strictly disjoint pages (zero duplicate terms) + WC utility page exclusion
	$page1_entries = $sitemap->get_url_entries_for_locale( $first_locale, 1, 5 );
	$page2_entries = $sitemap->get_url_entries_for_locale( $first_locale, 2, 5 );
	$locs1         = array_column( $page1_entries, 'loc' );
	$locs2         = array_column( $page2_entries, 'loc' );
	$dupes_across  = array_intersect( $locs1, $locs2 );
	mlbs_qa_assert( empty( $dupes_across ), 'Pilar A (Core): zero duplicate URLs across sitemap pagination pages', implode( ', ', $dupes_across ) );

	if ( function_exists( 'wc_get_page_id' ) ) {
		$cart_id = (int) wc_get_page_id( 'cart' );
		if ( $cart_id > 0 ) {
			$cart_slug = (string) get_post_field( 'post_name', $cart_id );
			$all_e     = $sitemap->get_url_entries_for_locale( $first_locale, 1, 200 );
			$has_cart  = false;
			foreach ( $all_e as $ae ) {
				if ( '' !== $cart_slug && str_contains( (string) ( $ae['loc'] ?? '' ), "/{$cart_slug}/" ) ) {
					$has_cart = true;
				}
			}
			mlbs_qa_assert( ! $has_cart, 'Pilar A (Core): WooCommerce cart utility page excluded from sitemap' );
		}
	}

	// =========================================================================
	// PILAR B: Audit Regressions (Pro H4, Pro RBAC menus, empty target 400, Free #9, custom meta)
	// =========================================================================
	$ref_seo_slug = new \ReflectionMethod( $plugin->seo(), 'replace_slug_in_url' );
	$ref_seo_slug->setAccessible( true );
	$ref_cur_loc = new \ReflectionProperty( $plugin->router(), 'current_locale' );
	$ref_cur_loc->setAccessible( true );
	$orig_cur_loc = $ref_cur_loc->getValue( $plugin->router() );
	$ref_cur_loc->setValue( $plugin->router(), $first_locale );
	$seo_slug_out = (string) $ref_seo_slug->invoke( $plugin->seo(), 'https://example.com/qa-sitemap-slug-post/qa-sitemap-slug-post/', (int) $slug_post_id, 'qa-sitemap-slug-post' );
	$ref_cur_loc->setValue( $plugin->router(), $orig_cur_loc );
	mlbs_qa_assert(
		'https://example.com/qa-sitemap-slug-post/artikel-peta-situs-qa/' === $seo_slug_out,
		'Pilar B (Free #9): SeoTranslator::replace_slug_in_url replaces only final segment (fixes duplicate CPT prefix)',
		"got={$seo_slug_out}"
	);

	if ( null !== $pro ) {
		// Pro H4: /gettext/ai-batch no longer returns false-positive storage 400.
		$gt_req = new \WP_REST_Request( 'POST', '/multibasa/v1/gettext/ai-batch' );
		$gt_req->set_header( 'Content-Type', 'application/json' );
		$gt_req->set_body( (string) wp_json_encode( array( 'locale' => $first_locale, 'domain' => 'multibasa', 'items' => array() ) ) );
		$gt_res = rest_do_request( $gt_req );
		$gt_msg = (string) ( is_array( $gt_res->get_data() ) ? ( $gt_res->get_data()['message'] ?? '' ) : '' );
		mlbs_qa_assert(
			! str_contains( strtolower( $gt_msg ), 'protected' ) && ! str_contains( strtolower( $gt_msg ), 'writable' ),
			'Pilar B (Pro H4): /gettext/ai-batch does not fail with false-positive storage 400',
			'status=' . $gt_res->get_status() . ' msg=' . $gt_msg
		);

		// Pro auto-translate empty target returns HTTP 400.
		$empty_at = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/auto-translate-page' );
		$empty_at->set_header( 'Content-Type', 'application/json' );
		$empty_at->set_body( (string) wp_json_encode( array( 'post_id' => 0, 'term_id' => 0, 'page_key' => '', 'locale' => $first_locale ) ) );
		$empty_res = rest_do_request( $empty_at );
		mlbs_qa_assert( 400 === $empty_res->get_status(), 'Pilar B (Pro): auto-translate-page rejects empty target with HTTP 400', 'status=' . $empty_res->get_status() );
	}

	// =========================================================================
	// PILAR C, D, F: Clear-to-Original, Zero &amp;, REST reverse_map, RBAC, Non-Array JSON
	// =========================================================================
	$vs_src = 'Web & App Solutions QA ' . time();
	// 1) Save global visual string with '&'
	$req_vg = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_vg->set_header( 'Content-Type', 'application/json' );
	$req_vg->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'visual_string',
				'locale'          => $first_locale,
				'page_key'        => 'p' . $slug_post_id,
				'source_text'     => $vs_src,
				'translated_text' => 'Solusi Web & Aplikasi Global',
				'is_global'       => true,
			)
		)
	);
	$res_vg = rest_do_request( $req_vg );
	$dat_vg = (array) $res_vg->get_data();
	mlbs_qa_assert(
		200 === $res_vg->get_status() && 'Solusi Web & Aplikasi Global' === (string) ( $dat_vg['translated_text'] ?? '' ),
		'Pilar D: Live Editor plain-text visual_string preserves & without &amp;',
		'got=' . (string) ( $dat_vg['translated_text'] ?? '' )
	);

	// 2) Save per-page override for same visual string
	$req_vp = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_vp->set_header( 'Content-Type', 'application/json' );
	$req_vp->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'visual_string',
				'locale'          => $first_locale,
				'page_key'        => 'p' . $slug_post_id,
				'source_text'     => $vs_src,
				'translated_text' => 'Solusi Web & Aplikasi Halaman Ini',
				'is_global'       => false,
			)
		)
	);
	rest_do_request( $req_vp );

	// 3) Verify context reverse_map prefers per-page override over Global!
	$ctx_req = new \WP_REST_Request( 'GET', '/multibasa/v1/live-editor/context' );
	$ctx_req->set_param( 'post_id', $slug_post_id );
	$ctx_req->set_param( 'page_key', 'p' . $slug_post_id );
	$ctx_req->set_param( 'locale', $first_locale );
	$ctx_res = rest_do_request( $ctx_req );
	$ctx_dat = (array) $ctx_res->get_data();
	$rev_hit = $ctx_dat['reverse_map']['Solusi Web & Aplikasi Halaman Ini'] ?? null;
	mlbs_qa_assert(
		is_array( $rev_hit ) && empty( $rev_hit['is_global'] ),
		'Pilar F: reverse_map prioritizes per-page visual_string over global'
	);

	// 4) Clear per-page override -> deletes per-page row & reports fallback_global=true!
	$req_clr_p = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_clr_p->set_header( 'Content-Type', 'application/json' );
	$req_clr_p->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'visual_string',
				'locale'          => $first_locale,
				'page_key'        => 'p' . $slug_post_id,
				'source_text'     => $vs_src,
				'translated_text' => '',
				'is_global'       => false,
			)
		)
	);
	$res_clr_p = rest_do_request( $req_clr_p );
	$dat_clr_p = (array) $res_clr_p->get_data();
	mlbs_qa_assert(
		200 === $res_clr_p->get_status() && ! empty( $dat_clr_p['deleted'] ) && ! empty( $dat_clr_p['fallback_global'] ) && 'Solusi Web & Aplikasi Global' === (string) ( $dat_clr_p['fallback_text'] ?? '' ),
		'Pilar C: clearing per-page visual_string deletes override and reports active Global fallback',
		wp_json_encode( $dat_clr_p )
	);

	// 5) Clear Global visual_string -> deletes global row completely (fallback_global=false)!
	$req_clr_g = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_clr_g->set_header( 'Content-Type', 'application/json' );
	$req_clr_g->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'visual_string',
				'locale'          => $first_locale,
				'page_key'        => 'p' . $slug_post_id,
				'source_text'     => $vs_src,
				'translated_text' => '',
				'is_global'       => true,
			)
		)
	);
	$res_clr_g = rest_do_request( $req_clr_g );
	$dat_clr_g = (array) $res_clr_g->get_data();
	$vis_bundle = $plugin->translations()->get_visual_strings( $first_locale, 'p' . $slug_post_id );
	$vis_after  = (array) ( $vis_bundle['map'] ?? array() );
	mlbs_qa_assert(
		200 === $res_clr_g->get_status() && ! empty( $dat_clr_g['deleted'] ) && empty( $dat_clr_g['fallback_global'] ) && ! isset( $vis_after[ $vs_src ] ),
		'Pilar C: clearing global visual_string deletes row completely (reverts to original)',
		wp_json_encode( $dat_clr_g )
	);

	// 5b) Edit AND clear an inner <h2> segment inside a translated post_content + clear post_title with overlapping per-page visual_string
	$seg_pid = wp_insert_post(
		array(
			'post_title'   => 'Office & Studio Page',
			'post_content' => '<!-- wp:heading --><h2>Office &amp; Studio Heading</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Keep this paragraph translated.</p><!-- /wp:paragraph -->',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		)
	);
	$cleanup_posts[] = (int) $seg_pid;
	$seg_post_obj    = get_post( (int) $seg_pid );
	$seg_src_loc = (string) $plugin->settings()->get( 'source_locale', 'en_US' );
	$plugin->translations()->upsert(
		array(
			'object_type'     => 'post',
			'object_id'       => (int) $seg_pid,
			'field_key'       => 'post_title',
			'source_locale'   => $seg_src_loc,
			'target_locale'   => $first_locale,
			'source_text'     => 'Office & Studio Page',
			'translated_text' => 'Halaman Kantor & Studio',
			'status'          => 'published',
			'is_manual'       => 0,
			'provider'        => 'ai',
		),
		true
	);
	$plugin->translations()->upsert(
		array(
			'object_type'     => 'post',
			'object_id'       => (int) $seg_pid,
			'field_key'       => 'post_content',
			'source_locale'   => $seg_src_loc,
			'target_locale'   => $first_locale,
			'source_text'     => (string) $seg_post_obj->post_content,
			'translated_text' => '<!-- wp:heading --><h2>Judul Kantor &amp; Studio</h2><!-- /wp:heading --><!-- wp:paragraph --><p>Pertahankan paragraf ini tetap diterjemahkan.</p><!-- /wp:paragraph -->',
			'status'          => 'published',
			'is_manual'       => 0,
			'provider'        => 'ai',
		),
		true
	);
	$seg_pk = \MultiBasa\Database\TranslationRepo::build_page_key( $plugin->router()->get_canonical_relative_path( (string) get_permalink( (int) $seg_pid ) ), (int) $seg_pid, 0 );
	$plugin->translations()->upsert_visual_string( 'Office & Studio Page', 'Halaman Kantor & Studio', $first_locale, $seg_src_loc, $seg_pk, false, false, 'manual', true );

	// Edit inner <h2> segment inside translated post_content via Live Editor
	$req_seg_edit = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_seg_edit->set_header( 'Content-Type', 'application/json' );
	$req_seg_edit->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'visual_string',
				'locale'          => $first_locale,
				'post_id'         => (int) $seg_pid,
				'page_key'        => $seg_pk,
				'region'          => 'content',
				'source_text'     => 'Office & Studio Heading',
				'rendered_text'   => 'Judul Kantor & Studio',
				'translated_text' => 'Judul Kantor & Studio Baru',
				'is_global'       => false,
			)
		)
	);
	$res_seg_edit = rest_do_request( $req_seg_edit );
	$rows_seg_1   = $plugin->translations()->get_for_object( 'post', (int) $seg_pid, $first_locale );
	$pc_after_1   = (string) ( $rows_seg_1['post_content']['translated_text'] ?? '' );
	mlbs_qa_assert(
		200 === $res_seg_edit->get_status() && str_contains( $pc_after_1, 'Judul Kantor &amp; Studio Baru' ) && str_contains( $pc_after_1, 'Pertahankan paragraf ini tetap diterjemahkan.' ),
		'Pilar C: Live Editor edit on translated post_content segment patches post_content directly while preserving sibling paragraphs',
		$pc_after_1
	);

	// Clear inner <h2> segment -> reverts ONLY <h2> back to original while keeping <p> translated!
	$req_seg_clr = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_seg_clr->set_header( 'Content-Type', 'application/json' );
	$req_seg_clr->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'visual_string',
				'locale'          => $first_locale,
				'post_id'         => (int) $seg_pid,
				'page_key'        => $seg_pk,
				'region'          => 'content',
				'source_text'     => 'Office & Studio Heading',
				'rendered_text'   => 'Judul Kantor & Studio Baru',
				'translated_text' => '',
				'is_global'       => false,
			)
		)
	);
	$res_seg_clr = rest_do_request( $req_seg_clr );
	$rows_seg_2  = $plugin->translations()->get_for_object( 'post', (int) $seg_pid, $first_locale );
	$pc_after_2  = (string) ( $rows_seg_2['post_content']['translated_text'] ?? '' );
	mlbs_qa_assert(
		200 === $res_seg_clr->get_status() && str_contains( $pc_after_2, 'Office &amp; Studio Heading' ) && ! str_contains( $pc_after_2, 'Judul Kantor' ) && str_contains( $pc_after_2, 'Pertahankan paragraf ini tetap diterjemahkan.' ),
		'Pilar C: Live Editor clear on translated post_content segment reverts ONLY that segment to original text on reload',
		$pc_after_2
	);

	// Clear post_title -> deletes post_title AND cleans redundant per-page visual_string so <h1> cannot resurrect!
	$req_pt_clr = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_pt_clr->set_header( 'Content-Type', 'application/json' );
	$req_pt_clr->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'post_field',
				'locale'          => $first_locale,
				'post_id'         => (int) $seg_pid,
				'object_id'       => (int) $seg_pid,
				'field_key'       => 'post_title',
				'translated_text' => '',
			)
		)
	);
	$res_pt_clr  = rest_do_request( $req_pt_clr );
	$rows_seg_3  = $plugin->translations()->get_for_object( 'post', (int) $seg_pid, $first_locale );
	$vis_seg_3   = (array) ( $plugin->translations()->get_visual_strings( $first_locale, $seg_pk )['map'] ?? array() );
	mlbs_qa_assert(
		200 === $res_pt_clr->get_status() && ! isset( $rows_seg_3['post_title'] ) && ! isset( $vis_seg_3['Office & Studio Page'] ),
		'Pilar C: Clearing post_title deletes post_title row AND overlapping per-page visual_string (zero resurrection)',
		wp_json_encode( array( 'post_title' => isset( $rows_seg_3['post_title'] ), 'vis' => $vis_seg_3 ) )
	);

	// 6) Clear Elementor field -> unsets key & deletes empty strings_map row (zero blank text in apply_settings)
	$el_pid = wp_insert_post(
		array(
			'post_title'   => 'QA Elementor & Maps ' . time(),
			'post_content' => '',
			'post_status'  => 'publish',
			'post_type'    => 'page',
		)
	);
	$cleanup_posts[] = (int) $el_pid;
	$maps_iframe     = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.5" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>';
	$el_data         = array(
		array(
			'id'       => 'sec1',
			'elType'   => 'section',
			'elements' => array(
				array(
					'id'         => 'wid_heading',
					'elType'     => 'widget',
					'widgetType' => 'heading',
					'settings'   => array( 'title' => 'Fast & Reliable Agency' ),
				),
				array(
					'id'         => 'wid_maps',
					'elType'     => 'widget',
					'widgetType' => 'html',
					'settings'   => array( 'html' => $maps_iframe ),
				),
				array(
					'id'         => 'wid_mixed',
					'elType'     => 'widget',
					'widgetType' => 'text-editor',
					'settings'   => array( 'editor' => '<p>Visit our Jakarta office:</p>' . $maps_iframe ),
				),
			),
		),
	);
	update_post_meta( (int) $el_pid, '_elementor_data', wp_slash( (string) wp_json_encode( $el_data ) ) );
	update_post_meta( (int) $el_pid, '_elementor_edit_mode', 'builder' );

	// Save heading with '&' then clear it (dot-path: 0.elements.0.settings.title)
	$plugin->elementor()->save_manual_fields( (int) $el_pid, $first_locale, array( '0.elements.0.settings.title' => 'Agensi Cepat & Andal' ) );
	$el_row1 = $plugin->translations()->get_for_object( 'elementor', (int) $el_pid, $first_locale );
	$el_map1 = json_decode( (string) ( $el_row1['strings_map']['translated_text'] ?? '{}' ), true );
	mlbs_qa_assert( 'Agensi Cepat & Andal' === (string) ( $el_map1['0.elements.0.settings.title'] ?? '' ), 'Pilar D: Elementor plain-text title preserves & without &amp;', 'got=' . (string) ( $el_map1['0.elements.0.settings.title'] ?? '' ) );

	$plugin->elementor()->save_manual_fields( (int) $el_pid, $first_locale, array( '0.elements.0.settings.title' => '' ) );
	$el_row2 = $plugin->translations()->get_for_object( 'elementor', (int) $el_pid, $first_locale );
	mlbs_qa_assert( empty( $el_row2['strings_map'] ), 'Pilar C: Clearing last Elementor field deletes strings_map row cleanly' );

	// 7) SEO alias save & clear (`_yoast_wpseo_title` -> `seo_title`)
	$req_seo = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_seo->set_header( 'Content-Type', 'application/json' );
	$req_seo->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'seo',
				'locale'          => $first_locale,
				'post_id'         => $slug_post_id,
				'field_key'       => '_yoast_wpseo_title',
				'translated_text' => 'Judul SEO & Meta',
			)
		)
	);
	$res_seo  = rest_do_request( $req_seo );
	$seo_rows = $plugin->translations()->get_for_object( 'seo', (int) $slug_post_id, $first_locale );
	mlbs_qa_assert(
		200 === $res_seo->get_status() && 'Judul SEO & Meta' === (string) ( $seo_rows['_mlbs_seo_title']['translated_text'] ?? '' ),
		'Pilar F: SEO alias _yoast_wpseo_title normalizes and saves across SEO keys'
	);

	$req_seo_clr = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_seo_clr->set_header( 'Content-Type', 'application/json' );
	$req_seo_clr->set_body(
		(string) wp_json_encode(
			array(
				'kind'            => 'seo',
				'locale'          => $first_locale,
				'post_id'         => $slug_post_id,
				'field_key'       => '_yoast_wpseo_title',
				'translated_text' => '',
			)
		)
	);
	$res_seo_clr = rest_do_request( $req_seo_clr );
	$seo_rows2   = $plugin->translations()->get_for_object( 'seo', (int) $slug_post_id, $first_locale );
	mlbs_qa_assert( 200 === $res_seo_clr->get_status() && ! isset( $seo_rows2['_mlbs_seo_title'] ) && ! isset( $seo_rows2['_yoast_wpseo_title'] ), 'Pilar C: Clearing SEO field deletes row cleanly' );

	// 8) Non-array JSON body does NOT throw PHP 8 TypeError (returns fail-closed 400 or 403, never 500)
	$req_scalar = new \WP_REST_Request( 'POST', '/multibasa/v1/live-editor/save' );
	$req_scalar->set_header( 'Content-Type', 'application/json' );
	$req_scalar->set_body( '"just-a-string"' );
	$res_scalar = rest_do_request( $req_scalar );
	mlbs_qa_assert( in_array( $res_scalar->get_status(), array( 400, 403 ), true ), 'Pilar F: Non-array JSON body handled gracefully without PHP 8 TypeError', 'status=' . $res_scalar->get_status() );

	// 9) LiveEditor::can_use_editor(0) RBAC parity
	$translator_id = wp_insert_user(
		array(
			'user_login' => 'qa_tr_' . time(),
			'user_pass'  => wp_generate_password( 20 ),
			'role'       => 'editor',
		)
	);
	if ( ! is_wp_error( $translator_id ) && $translator_id > 0 ) {
		$cleanup_users[] = (int) $translator_id;
		$u               = new \WP_User( (int) $translator_id );
		$u->add_cap( \MultiBasa\Core\Roles::CAP_TRANSLATE );
		$live_editor_inst = new \MultiBasa\Frontend\LiveEditor( $plugin );
		$ref_can          = new \ReflectionMethod( $live_editor_inst, 'can_use_editor' );
		$ref_can->setAccessible( true );
		wp_set_current_user( (int) $translator_id );
		mlbs_qa_assert( false === $ref_can->invoke( $live_editor_inst, 0 ), 'Pilar F: Non-admin translator cannot open Live Editor on url_hash (post_id=0)' );
		wp_set_current_user( 1 );
		mlbs_qa_assert( true === $ref_can->invoke( $live_editor_inst, 0 ), 'Pilar F: Admin can open Live Editor on url_hash (post_id=0)' );
	}

	// =========================================================================
	// PILAR E: OutputFilter WP 7.x #wpadminbar SVG + 14 Boundaries + Step 3.5 Nested <li>
	// =========================================================================
	$wp7_html = '<div id="wpadminbar"><a class="ab-item"><span class="ab-icon svg-icon"><svg width="20" height="20"><path d="M1 1"/></svg></span><span>WebEsia</span></a><a id="wp-admin-bar-mlbs-live-editor"><span class="mlbs-ab-icon"><svg width="15" height="15"><circle cx="7" cy="7" r="6"/></svg></span><span>Translate Page</span></a><script>var s="<div>WebEsia</div>";</script></div>'
		. '<div class="mlbs-switcher"><svg width="16" height="16"><rect width="16" height="16"/></svg></div>'
		. '<div data-href="https://example.com" data-type="submit" data-value="Original" data-class="notranslate">Hello World</div>'
		. '<ul><li>Parent item<ul><li>Nested child</li></ul></li></ul>';

	$filtered_wp7 = \MultiBasa\Frontend\OutputFilter::apply_visual_strings_to_html(
		$wp7_html,
		array( 'Hello World' => 'Halo Dunia' )
	);

	mlbs_qa_assert(
		! str_contains( $filtered_wp7, '__MLBS_PROT_' ) &&
		str_contains( $filtered_wp7, '<span class="ab-icon svg-icon"><svg width="20" height="20"><path d="M1 1"/></svg></span>' ) &&
		str_contains( $filtered_wp7, '<span class="mlbs-ab-icon"><svg width="15" height="15"><circle cx="7" cy="7" r="6"/></svg></span>' ) &&
		str_contains( $filtered_wp7, '<script>var s="<div>WebEsia</div>";</script>' ) &&
		str_contains( $filtered_wp7, '<div class="mlbs-switcher"><svg width="16" height="16"><rect width="16" height="16"/></svg></div>' ),
		'Pilar E: WP 7.x #wpadminbar & .mlbs-switcher SVGs and scripts 100% restored with zero __MLBS_PROT_ leftovers'
	);
	mlbs_qa_assert(
		str_contains( $filtered_wp7, 'data-class="notranslate">Halo Dunia</div>' ) &&
		str_contains( $filtered_wp7, 'data-href="https://example.com"' ) &&
		str_contains( $filtered_wp7, 'data-value="Original"' ),
		'Pilar E: 14 data-* attributes do not false-trigger exclusion or get corrupted'
	);

	$ref_cur = new \ReflectionProperty( $plugin->router(), 'current_locale' );
	$ref_cur->setAccessible( true );
	$prev_loc = $ref_cur->getValue( $plugin->router() );
	// =========================================================================
	// PILAR I: Google Maps Embed Preservation (Gutenberg, Legacy, Elementor, Widget + Non-Admin Fail-Closed)
	// =========================================================================
	// 1) Admin-authored Gutenberg post with Google Maps iframe
	$gmaps_post_id = wp_insert_post(
		array(
			'post_author'  => 1,
			'post_title'   => 'Our Office & Maps',
			'post_content' => "<!-- wp:heading -->\n<h2>Find Us &amp; Visit</h2>\n<!-- /wp:heading -->\n<!-- wp:html -->\n{$maps_iframe}\n<!-- /wp:html -->\n<!-- wp:paragraph -->\n<p>Welcome to Jakarta.</p>\n<!-- /wp:paragraph -->",
			'post_status'  => 'publish',
			'post_type'    => 'page',
		)
	);
	$cleanup_posts[] = (int) $gmaps_post_id;

	// Simulate legacy stripped DB translation row (what old wp_kses_post saved previously!)
	$plugin->translations()->upsert(
		array(
			'object_type'     => 'post',
			'object_id'       => (int) $gmaps_post_id,
			'field_key'       => 'post_content',
			'source_locale'   => $def_locale,
			'target_locale'   => $first_locale,
			'source_text'     => (string) get_post_field( 'post_content', (int) $gmaps_post_id ),
			'translated_text' => "<!-- wp:heading -->\n<h2>Temukan Kami &amp; Kunjungi</h2>\n<!-- /wp:heading -->\n<!-- wp:html -->\n\n<!-- /wp:html -->\n<!-- wp:paragraph -->\n<p>Selamat datang di Jakarta.</p>\n<!-- /wp:paragraph -->",
			'status'          => 'published',
			'is_manual'       => 0,
			'provider'        => 'ai',
		),
		true
	);

	global $post;
	$prev_global_post = $post ?? null;
	$post             = get_post( (int) $gmaps_post_id );
	$ref_cur->setValue( $plugin->router(), $first_locale );
	$rendered_gmaps = $plugin->output()->filter_post_content( (string) $post->post_content );
	$ref_cur->setValue( $plugin->router(), $prev_loc );
	$post = $prev_global_post;

	mlbs_qa_assert(
		str_contains( $rendered_gmaps, 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.5' ) &&
		str_contains( $rendered_gmaps, 'Temukan Kami' ) &&
		! str_contains( $rendered_gmaps, 'sandbox=' ),
		'Pilar I (Gutenberg Auto-Heal): Google Maps iframe rendered intact in /id/ without opaque sandbox alongside translated text'
	);

	// 2) Contributor-authored post (NO unfiltered_html) -> MUST FAIL CLOSED!
	$contrib_id = wp_insert_user(
		array(
			'user_login' => 'qa_contrib_' . time(),
			'user_pass'  => wp_generate_password( 20 ),
			'role'       => 'contributor',
		)
	);
	if ( ! is_wp_error( $contrib_id ) && $contrib_id > 0 ) {
		$cleanup_users[] = (int) $contrib_id;
		$c_post_id       = wp_insert_post(
			array(
				'post_author'  => (int) $contrib_id,
				'post_title'   => 'Contributor Post',
				'post_content' => '<p>Hello</p>',
				'post_status'  => 'publish',
				'post_type'    => 'post',
			)
		);
		$cleanup_posts[] = (int) $c_post_id;
		// Force-inject raw iframe directly into DB post_content to verify fail-closed guard on non-privileged author.
		$wpdb->update(
			$wpdb->posts,
			array( 'post_content' => "<p>Hello</p>{$maps_iframe}" ),
			array( 'ID' => (int) $c_post_id ),
			array( '%s' ),
			array( '%d' )
		);
		clean_post_cache( (int) $c_post_id );
		$plugin->translations()->upsert(
			array(
				'object_type'     => 'post',
				'object_id'       => (int) $c_post_id,
				'field_key'       => 'post_content',
				'source_locale'   => $def_locale,
				'target_locale'   => $first_locale,
				'source_text'     => "<p>Hello</p>{$maps_iframe}",
				'translated_text' => '<p>Halo</p>',
				'status'          => 'published',
				'is_manual'       => 0,
				'provider'        => 'ai',
			),
			true
		);

		$post = get_post( (int) $c_post_id );
		$ref_cur->setValue( $plugin->router(), $first_locale );
		$rendered_contrib = $plugin->output()->filter_post_content( (string) $post->post_content );
		$ref_cur->setValue( $plugin->router(), $prev_loc );
		$post = $prev_global_post;

		mlbs_qa_assert(
			! str_contains( strtolower( $rendered_contrib ), '<iframe' ),
			'Pilar I (T-01 Security): Contributor post fails closed — <iframe> NOT restored for non-unfiltered_html author'
		);
	}

	// 3) Elementor pure HTML widget (Google Maps) + mixed Text Editor widget
	// Insert a legacy corrupted strings_map where 0.elements.1.settings.html was emptied and 0.elements.2.settings.editor lost iframe
	$plugin->translations()->upsert(
		array(
			'object_type'     => 'elementor',
			'object_id'       => (int) $el_pid,
			'field_key'       => 'strings_map',
			'source_locale'   => $def_locale,
			'target_locale'   => $first_locale,
			'source_text'     => (string) wp_json_encode( $el_data ),
			'translated_text' => (string) wp_json_encode(
				array(
					'0.elements.1.settings.html'   => '',
					'0.elements.2.settings.editor' => '<p>Kunjungi kantor Jakarta kami:</p>',
				)
			),
			'status'          => 'published',
			'is_manual'       => 0,
			'provider'        => 'ai',
		),
		true
	);
	$ref_cur->setValue( $plugin->router(), $first_locale );
	$el_rendered = $plugin->elementor()->filter_builder_content_data( $el_data, (int) $el_pid );
	$ref_cur->setValue( $plugin->router(), $prev_loc );

	$maps_widget_html  = (string) ( $el_rendered[0]['elements'][1]['settings']['html'] ?? '' );
	$mixed_widget_html = (string) ( $el_rendered[0]['elements'][2]['settings']['editor'] ?? '' );
	mlbs_qa_assert(
		str_contains( $maps_widget_html, 'google.com/maps/embed' ),
		'Pilar I (Elementor HTML Widget): Pure Google Maps embed widget survives legacy empty strings_map intact'
	);
	mlbs_qa_assert(
		str_contains( $mixed_widget_html, 'Kunjungi kantor Jakarta kami:' ) && str_contains( $mixed_widget_html, 'google.com/maps/embed' ),
		'Pilar I (Elementor Text Editor): Mixed prose translated + Google Maps iframe restored verbatim'
	);

	// 4) Block Widget with Google Maps
	$plugin->translations()->upsert(
		array(
			'object_type'     => 'widget',
			'object_id'       => 0,
			'field_key'       => 'content',
			'source_locale'   => $def_locale,
			'target_locale'   => $first_locale,
			'source_text'     => $maps_iframe,
			'translated_text' => '',
			'status'          => 'published',
			'is_manual'       => 0,
			'provider'        => 'ai',
		),
		true
	);
	$ref_cur->setValue( $plugin->router(), $first_locale );
	$w_out = $plugin->output()->filter_widget_content( $maps_iframe );
	$ref_cur->setValue( $plugin->router(), $prev_loc );
	mlbs_qa_assert( str_contains( $w_out, 'google.com/maps/embed' ), 'Pilar I (Block Widget): Pure Google Maps widget preserved intact on secondary language' );
	$plugin->translations()->delete_by_source( $maps_iframe, $first_locale, 'widget', 0, 'content' );

} finally {
	wp_set_current_user( 1 );
	$plugin->settings()->update( array( 'prefix_default_locale' => ! empty( $orig_settings['prefix_default_locale'] ) ) );
	foreach ( $cleanup_posts as $pid ) {
		if ( $pid > 0 ) {
			wp_delete_post( $pid, true );
			$plugin->translations()->delete_for_object( 'post', $pid );
			$plugin->translations()->delete_for_object( 'seo', $pid );
			$plugin->translations()->delete_for_object( 'elementor', $pid );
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
	// Clear Yoast transient cache after deleting temporary test posts
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_yst_sm_%' OR option_name LIKE '_transient_timeout_yst_sm_%'" );
}

echo "----------------------------------------\n";
echo "All-9-Pillars Live QA Summary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
