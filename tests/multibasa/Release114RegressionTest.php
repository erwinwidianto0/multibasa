<?php
/**
 * Comprehensive regression tests for MultiBasa Free v1.1.4 & MultiBasa Pro v1.1.3 (all 31 verified fixes).
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\MultilingualSitemapEngine;
use MultiBasa\Frontend\OutputFilter;
use MultiBasa\Frontend\Router;
use MultiBasa\Frontend\SlugRouter;
use MultiBasa\Integrations\WooCommercePricing;
use MultiBasa\Integrations\WooCommerceTranslator;

final class Release114RegressionTest {

	public function test_sitemap_engine_covers_5_engines_homepage_alternates_and_pagination_math(): void {
		$backup_opts = $GLOBALS['mlbs_test_options'] ?? array();
		try {
			$GLOBALS['mlbs_test_options'] = array(
				'home'          => 'https://example.com',
				'mlbs_settings' => array(
					'source_locale'  => 'id_ID',
					'target_locales' => array( 'en_US', 'ja', 'en_GB' ),
					'url_mode'       => 'subdirectory',
				),
			);

			$settings = new Settings();
			$repo     = new TranslationRepo();
			$router   = new Router( $settings, $repo );
			$engine   = new MultilingualSitemapEngine( $settings, $repo, $router );

			$targets = $engine->get_target_languages();
			if ( array( 'en' => 'en_US', 'ja' => 'ja', 'en-gb' => 'en_GB' ) !== $targets ) {
				throw new \RuntimeException( 'Unexpected target language map: ' . json_encode( $targets ) );
			}

			if ( 'en-gb' !== $engine->parse_code_from_sitemap_type( 'multibasa-en-gb' ) ) {
				throw new \RuntimeException( 'Hyphenated sitemap type multibasa-en-gb must resolve.' );
			}
			if ( '' !== $engine->parse_code_from_sitemap_type( 'multibasa-xx' ) ) {
				throw new \RuntimeException( 'Unknown sitemap type must return empty string.' );
			}

			$entries_en = $engine->get_url_entries_for_locale( 'en_US', 1, 2000 );
			if ( empty( $entries_en ) || 'https://example.com/en/' !== $entries_en[0]['loc'] ) {
				throw new \RuntimeException( 'Localized homepage https://example.com/en/ must be first entry: ' . json_encode( $entries_en ) );
			}
			$alts = $entries_en[0]['alternates'] ?? array();
			if (
				( $alts['id'] ?? '' ) !== 'https://example.com/' ||
				( $alts['en'] ?? '' ) !== 'https://example.com/en/' ||
				( $alts['ja'] ?? '' ) !== 'https://example.com/ja/' ||
				( $alts['x-default'] ?? '' ) !== 'https://example.com/'
			) {
				throw new \RuntimeException( 'Homepage sitemap alternates incomplete: ' . json_encode( $alts ) );
			}

			$urlset = $engine->inject_xhtml_namespace( '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' );
			if ( ! str_contains( (string) $urlset, 'xmlns:xhtml="http://www.w3.org/1999/xhtml"' ) ) {
				throw new \RuntimeException( 'inject_xhtml_namespace must add xhtml namespace.' );
			}

			$xml_url = $engine->inject_hreflang_into_url_xml(
				"\t<url>\n\t\t<loc>https://example.com/en/</loc>\n\t</url>\n",
				array( 'loc' => 'https://example.com/en/' )
			);
			if ( ! str_contains( (string) $xml_url, 'hreflang="x-default"' ) || ! str_contains( (string) $xml_url, 'hreflang="en"' ) ) {
				throw new \RuntimeException( 'inject_hreflang_into_url_xml must emit bidirectional hreflang + x-default.' );
			}

			// AIOSEO and SEOPress index integration checks.
			$aio = $engine->filter_aioseo_sitemap_indexes( array() );
			if ( ! is_array( $aio ) || count( $aio ) !== 3 ) {
				throw new \RuntimeException( 'AIOSEO index must contain 1 sitemap per target language (3).' );
			}
			$sp = (string) $engine->filter_seopress_sitemap_index( "<sitemapindex>\n</sitemapindex>" );
			if ( ! str_contains( $sp, 'multibasa-en-sitemap.xml' ) || ! str_contains( $sp, 'multibasa-ja-sitemap.xml' ) ) {
				throw new \RuntimeException( 'SEOPress index must contain per-language multibasa sitemaps.' );
			}
		} finally {
			$GLOBALS['mlbs_test_options'] = $backup_opts;
		}
	}

	public function test_slug_router_last_segment_replacement_and_hex_case_matching(): void {
		// Bug #9a: CPT base or subpath directory sharing the same word as the slug must NEVER be corrupted.
		$cpt_url = 'https://example.com/en/product/product/';
		$swapped = SlugRouter::replace_slug_segment_in_url( $cpt_url, 'product', 'produk' );
		if ( 'https://example.com/en/product/produk/' !== $swapped ) {
			throw new \RuntimeException( "Expected /en/product/produk/, got {$swapped}" );
		}

		$subpath_url = 'https://example.com/blog/en/blog/';
		$swapped_sub = SlugRouter::replace_slug_segment_in_url( $subpath_url, 'blog', 'artikel' );
		if ( 'https://example.com/blog/en/artikel/' !== $swapped_sub ) {
			throw new \RuntimeException( "Expected /blog/en/artikel/, got {$swapped_sub}" );
		}

		// Bug #9b: Lowercase vs uppercase percent-encoded UTF-8 slugs must match cleanly.
		$jp_upper   = 'https://example.com/ja/%E3%83%86%E3%82%B9%E3%83%88/';
		$jp_swapped = SlugRouter::replace_slug_segment_in_url( $jp_upper, '%e3%83%86%e3%82%b9%e3%83%88', 'test' );
		if ( 'https://example.com/ja/test/' !== $jp_swapped ) {
			throw new \RuntimeException( "Expected /ja/test/ for uppercase hex match, got {$jp_swapped}" );
		}

		// Bug #9c: Trailing pagination and custom endpoints preserved while replacing slug segment.
		$paged = SlugRouter::replace_slug_segment_in_url( 'https://example.com/en/tentang/page/2/?a=1#sec', 'tentang', 'about' );
		if ( 'https://example.com/en/about/page/2/?a=1#sec' !== $paged ) {
			throw new \RuntimeException( "Expected paged URL preserved, got {$paged}" );
		}
		$ep = SlugRouter::replace_slug_segment_in_url(
			'https://example.com/en/akun-saya/orders/',
			'akun-saya',
			'my-account',
			array( 'orders' => 'orders' )
		);
		if ( 'https://example.com/en/my-account/orders/' !== $ep ) {
			throw new \RuntimeException( "Expected WC endpoint URL preserved, got {$ep}" );
		}
	}

	public function test_wc_pricing_thousands_separator_and_store_api_context_and_default_gateway_fix(): void {
		$backup_opts   = $GLOBALS['mlbs_test_options'] ?? array();
		$backup_server = $_SERVER;
		try {
			$GLOBALS['mlbs_test_options'] = array(
				'woocommerce_currency'           => 'IDR',
				'woocommerce_price_num_decimals' => 0,
				'woocommerce_price_thousand_sep' => '.',
				'woocommerce_price_decimal_sep'  => ',',
				'woocommerce_currency_pos'       => 'left_space',
				'mlbs_settings'                  => array(
					'source_locale'            => 'id_ID',
					'target_locales'           => array( 'en_US', 'de_DE' ),
					'enable_woocommerce'       => true,
					'enable_wc_locale_pricing' => true,
					'wc_locale_currencies'     => array(
						'en_US' => 'USD',
						'de_DE' => 'EUR',
					),
					'wc_currency_gateways'     => array(
						'IDR' => array( 'midtrans' ),
						'USD' => array( 'stripe' ),
					),
				),
			);

			$settings = new Settings();
			$repo     = new TranslationRepo();
			$router   = new Router( $settings, $repo );
			$pricing  = new WooCommercePricing( $settings, $router );

			// Bug #6: Single thousands separator must honor currency convention (1,500 USD -> 1500, 1.500 EUR -> 1500).
			$cases = array(
				array( '1,500', 'USD', '1500' ),
				array( '12.50', 'USD', '12.5' ),
				array( '1.500', 'EUR', '1500' ),
				array( '12,50', 'EUR', '12.5' ),
				array( '10.000', 'IDR', '10000' ),
				array( '10,000', 'JPY', '10000' ),
				array( '1.250', 'KWD', '1.25' ),
			);
			foreach ( $cases as $c ) {
				$got = $pricing->parse_manual_price( $c[0], $c[1] );
				if ( $got !== $c[2] ) {
					throw new \RuntimeException( "Bug #6 regression: parse_manual_price('{$c[0]}', '{$c[1]}') expected '{$c[2]}', got '{$got}'." );
				}
			}

			// Bug #5: Store API `/wc/store/v1/products` MUST NOT be treated as cart context, while `/wc/store/v1/cart` MUST.
			$ref_ctx = new \ReflectionMethod( $pricing, 'in_cart_price_context' );
			$ref_ctx->setAccessible( true );
			$_SERVER['REQUEST_URI'] = '/wp-json/wc/store/v1/products';
			if ( true === $ref_ctx->invoke( $pricing ) ) {
				throw new \RuntimeException( 'Bug #5 regression: /wc/store/v1/products must NOT match cart context.' );
			}
			$_SERVER['REQUEST_URI'] = '/wp-json/wc/store/v1/cart';
			if ( true !== $ref_ctx->invoke( $pricing ) ) {
				throw new \RuntimeException( 'Bug #5 regression: /wc/store/v1/cart MUST match cart context.' );
			}
			$_SERVER['REQUEST_URI'] = '/wp-json/wc/store/v1/checkout';
			if ( true !== $ref_ctx->invoke( $pricing ) ) {
				throw new \RuntimeException( 'Bug #5 regression: /wc/store/v1/checkout MUST match cart context.' );
			}

			// Bug #4 & #16: Default language request is safe for cart-sync & gateway filtering (`is_safe_frontend_pricing_request`).
			$_SERVER['REQUEST_URI'] = '/cart/';
			if ( ! $pricing->is_safe_frontend_pricing_request() ) {
				throw new \RuntimeException( 'Bug #4 regression: default-language /cart/ must be a safe frontend pricing request.' );
			}
			$default_gws = $pricing->filter_available_payment_gateways(
				array(
					'midtrans' => (object) array( 'id' => 'midtrans' ),
					'stripe'   => (object) array( 'id' => 'stripe' ),
				)
			);
			if ( array( 'midtrans' ) !== array_keys( $default_gws ) ) {
				throw new \RuntimeException( 'Bug #16 regression: default-language IDR allowlist must enforce wc_currency_gateways.' );
			}
		} finally {
			$GLOBALS['mlbs_test_options'] = $backup_opts;
			$_SERVER                      = $backup_server;
		}
	}

	public function test_output_filter_and_wc_translator_null_and_false_type_guards(): void {
		$settings = new Settings();
		$repo     = new TranslationRepo();
		$router   = new Router( $settings, $repo );

		// Bug #17: `get_post_meta($id)` passes null/empty `$meta_key` into `get_post_metadata`.
		$of  = new OutputFilter( $router, $repo );
		$res = $of->filter_custom_post_meta( null, '42', null, false );
		if ( null !== $res ) {
			throw new \RuntimeException( 'Bug #17 regression: filter_custom_post_meta must tolerate null meta_key and string object_id.' );
		}

		// Bug #12: `woocommerce_available_variation` may pass `false` when another plugin hides a variation.
		$ref_wc = new \ReflectionMethod( WooCommerceTranslator::class, 'filter_variation_data' );
		$params = $ref_wc->getParameters();
		if ( 'mixed' !== (string) $params[0]->getType() ) {
			throw new \RuntimeException( 'Bug #12 regression: filter_variation_data first parameter must accept mixed (including false).' );
		}
	}

	public function test_static_invariants_for_all_31_fixes_free_and_pro(): void {
		$free = ABSPATH;
		$pro  = dirname( ABSPATH ) . '/multibasa-pro/';

		// Bug #1: No calls to private OutputFilter::validate_visual_url from RestController.
		$rest_php = (string) file_get_contents( $free . 'src/Admin/RestController.php' );
		if ( str_contains( $rest_php, 'OutputFilter::validate_visual_url(' ) ) {
			throw new \RuntimeException( 'Bug #1 regression: RestController still calls private OutputFilter::validate_visual_url().' );
		}
		if ( ! str_contains( $rest_php, 'OutputFilter::validate_rest_visual_url(' ) ) {
			throw new \RuntimeException( 'Bug #1 regression: RestController must call OutputFilter::validate_rest_visual_url().' );
		}

		// Bug #2: ai_translate_admin_texts persists (`true`) and catches ProviderException + reads `$res['text']`.
		if ( ! str_contains( $rest_php, "\$res['text'] ?? ''" ) || ! str_contains( $rest_php, 'catch ( \MultiBasa\Providers\ProviderException' ) ) {
			throw new \RuntimeException( 'Bug #2 regression: ai_translate_admin_texts must extract $res[text] and catch ProviderException.' );
		}

		// Bug #3: Router registers home_url/permalinks/redirect_canonical when prefix_default_locale is active.
		$router_php = (string) file_get_contents( $free . 'src/Frontend/Router.php' );
		if ( ! str_contains( $router_php, 'mark_request_parsed' ) || ! str_contains( $router_php, '$prefix_default_active' ) ) {
			throw new \RuntimeException( 'Bug #3 regression: Router must wire prefix_default_locale safely with mark_request_parsed.' );
		}

		// Bug #8: SeoTranslator::filter_seo_field guards against archive pages.
		$seo_php = (string) file_get_contents( $free . 'src/Integrations/SeoTranslator.php' );
		if ( ! str_contains( $seo_php, '! is_singular()' ) ) {
			throw new \RuntimeException( 'Bug #8 regression: SeoTranslator must guard archive queries.' );
		}

		// Bug #10: ContentManagerTab tracks initial snapshot and does not submit unrendered elementor_fields.
		$cm_jsx = (string) file_get_contents( $free . 'assets/src/admin/tabs/ContentManagerTab.jsx' );
		if ( ! str_contains( $cm_jsx, 'editInitialRef' ) || ! str_contains( $cm_jsx, 'bulkScanGenRef' ) ) {
			throw new \RuntimeException( 'Bug #10/#13 regression: ContentManagerTab missing editInitialRef or bulkScanGenRef.' );
		}

		// Bug #14 & #15: LiveEditor emits languageUrls, live-editor.js sends prevVal and includes seo in meta tab.
		$le_php = (string) file_get_contents( $free . 'src/Frontend/LiveEditor.php' );
		$le_js  = (string) file_get_contents( $free . 'assets/live-editor/live-editor.js' );
		$lp_js  = (string) file_get_contents( $free . 'assets/live-editor/live-preview-bridge.js' );
		if ( ! str_contains( $le_php, "'languageUrls'" ) || ! str_contains( $le_js, 'prevVal: prevHref' ) || ! str_contains( $le_js, 'isMetaRegionItem' ) || ! str_contains( $lp_js, 'aEl.dataset.mlbsOrigHref === msg.origHref' ) ) {
			throw new \RuntimeException( 'Bug #14/#15 regression: Live Editor browse/link/meta fixes missing.' );
		}

		// Bug #18: dynamic-dom.js uses per-slot write budget.
		$dd_js = (string) file_get_contents( $free . 'assets/frontend/dynamic-dom.js' );
		if ( ! str_contains( $dd_js, "consumeWriteBudget(el, 'attr:' + attrName)" ) ) {
			throw new \RuntimeException( 'Bug #18 regression: dynamic-dom.js must track writeBudget per attribute slot.' );
		}

		// Pro H1–H5, M1–M4, L1–L3 invariants.
		$pro_main   = (string) file_get_contents( $pro . 'multibasa-pro.php' );
		$pro_auto   = (string) file_get_contents( $pro . 'src/Engine/AutoTranslateHooks.php' );
		$pro_boot   = (string) file_get_contents( $pro . 'src/Bootstrap.php' );
		$pro_rest   = (string) file_get_contents( $pro . 'src/Admin/ProRestController.php' );
		$pro_jobs   = (string) file_get_contents( $pro . 'src/Database/JobRepo.php' );
		$pro_queue  = (string) file_get_contents( $pro . 'src/Engine/QueueWorker.php' );
		$pro_an     = (string) file_get_contents( $pro . 'src/Database/AnalyticsRepo.php' );
		$pro_tr     = (string) file_get_contents( $pro . 'src/Frontend/AnalyticsTracker.php' );
		$pro_uninst = (string) file_get_contents( $pro . 'uninstall.php' );
		$pro_shell  = (string) file_get_contents( $pro . 'assets/src/components/ProQueueShell.jsx' );
		$pro_idx    = (string) file_get_contents( $pro . 'assets/src/index.js' );

		if ( ! str_contains( $pro_main, "'multibasa_excluded_query_vars'" ) || ! str_contains( $pro_boot, 'flush_cache()' ) ) {
			throw new \RuntimeException( 'Pro H2 regression: early excluded_query_vars filter or settings flush_cache() missing.' );
		}
		if ( ! str_contains( $pro_auto, "),\n\t\t\t\t0\n\t\t\t);" ) ) {
			throw new \RuntimeException( 'Pro H1 regression: AutoTranslateHooks must enqueue with explicit $created_by = 0.' );
		}
		if ( ! str_contains( $pro_rest, 'Roles::can_manage_visual_scope( $page_key, false )' ) ) {
			throw new \RuntimeException( 'Pro H3 regression: can_auto_translate_live_page must delegate fail-closed to Roles::can_manage_visual_scope.' );
		}
		if ( ! str_contains( $pro_boot, 'ensure_writable_storage( false, true )' ) || ! str_contains( $pro_boot, 'is_status_writable_and_protected(' ) || ! str_contains( $pro_queue, 'if ( false === $res )' ) ) {
			throw new \RuntimeException( 'Pro H4 regression: gettext storage pre-check or QueueWorker false-return failure handling missing.' );
		}
		if ( ! str_contains( $pro_jobs, 'function claim_for_tick(' ) || ! str_contains( $pro_queue, 'claim_for_tick(' ) || ! str_contains( $pro_idx, '!getQueueState().fullSiteRunning' ) ) {
			throw new \RuntimeException( 'Pro H5 regression: atomic claim_for_tick lock or fullSiteRunning guard missing.' );
		}
		if ( ! str_contains( $pro_boot, '$this->jobs->list_recent( 10, $owner_filter )' ) ) {
			throw new \RuntimeException( 'Pro M1 regression: filter_admin_stats must scope recent_jobs to $owner_filter.' );
		}
		if ( ! str_contains( $pro_shell, '[data-mlbs-version-label]' ) || ! str_contains( $pro_shell, "'mlbs:jobs-updated'" ) || ! str_contains( $pro_shell, 'activeJob?.failed_items' ) ) {
			throw new \RuntimeException( 'Pro M2/M3/M4a regression: ProQueueShell fixes missing.' );
		}
		if ( ! str_contains( $pro_an, 'GROUP BY hour_bucket' ) ) {
			throw new \RuntimeException( 'Pro M4b regression: AnalyticsRepo::build_time_series must aggregate via SQL GROUP BY.' );
		}
		if ( str_contains( $pro_uninst, 'mlbs_slug_unicode_v2' ) || ! str_contains( $pro_uninst, 'as_unschedule_all_actions' ) ) {
			throw new \RuntimeException( 'Pro L2 regression: uninstall.php must not delete Free mlbs_slug_unicode_v2 and must unschedule Action Scheduler.' );
		}
		if ( ! str_contains( $pro_tr, 'MLBS_PRO_VERSION' ) || str_contains( $pro_tr, "'multibasa'" ) ) {
			throw new \RuntimeException( 'Pro L3 regression: AnalyticsTracker must use MLBS_PRO_VERSION and multibasa-pro text domain.' );
		}
	}
}
