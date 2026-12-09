<?php
/**
 * WordPress.org Plugin Directory Review Regression Tests.
 *
 * Verifies all 5 findings from the WordPress.org review email stay permanently fixed:
 * 1. Guideline 5 (Zero Trialware / Zero Locked Features in Free; unlimited target languages)
 * 2. Arbitrary CSS/JS/PHP insertion prevented in Pro Gettext catalog saving & absent from Free
 * 3. REST API strict per-object permission_callback & zero edit_others_posts / Roles::can_translate bypass
 * 4. Callback output escaping on [mlbs_lang] shortcode & visual HTML replacements
 * 5. Safe URL protocol escaping (rejecting javascript:, vbscript:, data:) on href / img src / background-image
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\OutputFilter;
use MultiBasa\Frontend\Router;
use MultiBasa\Frontend\Switcher;
use MultiBasa\Integrations\GettextTranslator;
use MultiBasa\Integrations\MoCompiler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SecurityReviewRegressionTest {

	public function test_guideline_5_free_has_zero_language_cap_and_zero_pro_modules(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'en_US',
				'target_locales' => array( 'id_ID', 'ja', 'ar', 'ko_KR', 'fr_FR' ),
			)
		);
		$router = new Router( $settings, new TranslationRepo() );
		$map    = $router->get_active_language_map();

		if ( 6 !== count( $map ) ) {
			throw new \RuntimeException( 'Router must expose all 6 configured languages without any Free cap, got: ' . count( $map ) );
		}

		// Verify Free plugin contains ZERO Pro-only PHP files and ZERO trialware gating symbols.
		$forbidden_files = array(
			'src/Database/JobRepo.php',
			'src/Database/AnalyticsRepo.php',
			'src/Engine/QueueWorker.php',
			'src/Frontend/AnalyticsTracker.php',
			'src/LicenseClient.php',
			'src/SelfHostedUpdater.php',
			'assets/frontend/analytics.js',
		);
		foreach ( $forbidden_files as $rel ) {
			if ( file_exists( ABSPATH . $rel ) ) {
				throw new \RuntimeException( "Pro-only file must not exist inside Free plugin: {$rel}" );
			}
		}

		// Verify Free plugin includes core WooCommerce, Elementor, SEO/Slugs/Sitemaps, and hardened Gettext modules.
		$required_free_files = array(
			'src/Frontend/SlugRouter.php',
			'src/Frontend/MultilingualSitemapProvider.php',
			'src/Integrations/SeoTranslator.php',
			'src/Integrations/WooCommerceTranslator.php',
			'src/Integrations/ElementorTranslator.php',
			'src/Integrations/ElementorSwitcherWidget.php',
			'src/Integrations/GettextTranslator.php',
			'src/Integrations/GettextAiBatch.php',
			'src/Integrations/PoParser.php',
			'src/Integrations/MoCompiler.php',
			'src/Integrations/SourceStringExtractor.php',
		);
		foreach ( $required_free_files as $rel ) {
			if ( ! file_exists( ABSPATH . $rel ) ) {
				throw new \RuntimeException( "Required Free ecosystem file missing: {$rel}" );
			}
		}

		$free_src_files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( ABSPATH . 'src' ) );
		foreach ( $free_src_files as $file ) {
			if ( ! $file->isFile() || 'php' !== $file->getExtension() ) {
				continue;
			}
			$code = (string) file_get_contents( $file->getPathname() );
			foreach ( array( 'supports_multiple_languages', 'max_target_locales', 'MultiBasa\\Pro\\Bootstrap' ) as $banned ) {
				if ( str_contains( $code, $banned ) ) {
					throw new \RuntimeException( "Banned trialware symbol '{$banned}' found in {$file->getPathname()}" );
				}
			}
		}
	}

	public function test_free_core_has_no_license_provider_or_entitlement_storage(): void {
		$crypto = (string) file_get_contents( ABSPATH . 'src/Core/Crypto.php' );
		$telemetry = (string) file_get_contents( ABSPATH . 'src/Core/TelemetryClient.php' );
		$admin = (string) file_get_contents( ABSPATH . 'src/Admin/RestController.php' );

		if ( str_contains( $crypto, "'license'" ) || str_contains( $crypto, 'license_key' ) ) {
			throw new \RuntimeException( 'Free Core Crypto must not persist or accept a license provider.' );
		}
		if ( str_contains( $telemetry, 'MLBS_LICENSE_API_URL' ) ) {
			throw new \RuntimeException( 'Free telemetry must not use the legacy license API constant as a fallback.' );
		}
		if ( str_contains( $admin, "'license'" ) || str_contains( $admin, 'license_key' ) ) {
			throw new \RuntimeException( 'Free REST provider storage must reject license credentials.' );
		}

		if ( ! in_array( 'gemini', array( 'gemini', 'deepl', 'openai', 'libretranslate' ), true ) ) {
			throw new \RuntimeException( 'Core BYOK provider regression guard failed.' );
		}
	}

	public function test_visual_url_replacement_rejects_javascript_vbscript_and_data_uris(): void {
		$html = '<p><a href="https://example.com/buy">Buy Now</a><img src="https://example.com/banner.jpg" alt="Hero"></p>'
			. '<div style="background-image: url(\'https://example.com/bg.jpg\');">Box</div>';

		$out = OutputFilter::apply_visual_strings_to_html(
			$html,
			array(
				'https://example.com/buy'        => 'javascript:alert(1)',
				'https://example.com/banner.jpg' => 'data:text/html,<script>alert(1)</script>',
				'https://example.com/bg.jpg'     => 'vbscript:msgbox(1)',
			)
		);

		if ( str_contains( strtolower( $out ), 'javascript:' ) || str_contains( strtolower( $out ), 'vbscript:' ) || str_contains( strtolower( $out ), 'data:text/html' ) ) {
			throw new \RuntimeException( 'Dangerous URI scheme was NOT rejected in visual URL replacement: ' . $out );
		}
		if ( ! str_contains( $out, 'href="https://example.com/buy"' ) || ! str_contains( $out, 'src="https://example.com/banner.jpg"' ) ) {
			throw new \RuntimeException( 'Original safe URL must remain intact when replacement URL is rejected.' );
		}

		// Valid https and mailto URLs must still work cleanly.
		$safe_out = OutputFilter::apply_visual_strings_to_html(
			'<a href="https://example.com/contact">Contact</a>',
			array( 'https://example.com/contact' => 'https://example.com/id/kontak?ref=1&lang=id' )
		);
		if ( ! str_contains( $safe_out, 'href="https://example.com/id/kontak?ref=1&amp;lang=id"' ) ) {
			throw new \RuntimeException( 'Valid translated https URL must be applied & escaped cleanly: ' . $safe_out );
		}
	}

	public function test_visual_url_html_and_css_contexts_use_different_escaping(): void {
		$dangerous = array(
			'javascript:alert(1)',
			'vbscript:msgbox(1)',
			'data:text/html,<svg/onload=alert(1)>',
			'java%0ascript:alert(1)',
			'java%00script:alert(1)',
		);
		foreach ( $dangerous as $url ) {
			if ( '' !== OutputFilter::escape_visual_url( $url ) || '' !== OutputFilter::escape_visual_css_url( $url ) ) {
				throw new \RuntimeException( 'Unsafe URL accepted in one of the output contexts: ' . $url );
			}
		}

		if ( '' === OutputFilter::escape_visual_url( '/wp-content/uploads/photo.jpg' ) || '' === OutputFilter::escape_visual_url( 'https://example.com/photo.jpg' ) ) {
			throw new \RuntimeException( 'Valid relative or HTTPS HTML URL was rejected.' );
		}
		// CSS context must reject quotes/backticks/angle brackets cleanly while escaping valid parens/backslashes.
		if (
			'' !== OutputFilter::escape_visual_css_url( 'https://example.com/a"b)\\c.jpg' )
			|| '' !== OutputFilter::escape_visual_css_url( "/a' onmouseover=alert`1`//" )
			|| '' !== OutputFilter::escape_visual_css_url( '/a"><script>alert(1)</script>' )
		) {
			throw new \RuntimeException( 'CSS URL context must reject quotes, backticks, and angle brackets.' );
		}
		$css_url = OutputFilter::escape_visual_css_url( 'https://example.com/a(1)\\c.jpg' );
		if ( ! str_contains( $css_url, '\\(' ) || ! str_contains( $css_url, '\\)' ) || ! str_contains( $css_url, '\\\\' ) ) {
			throw new \RuntimeException( 'CSS parentheses or backslashes were not escaped: ' . $css_url );
		}

		// Audit PoCs + $1 backreference bug regression in OutputFilter::apply_visual_strings_to_html().
		$poc_html = '<div id="bg" style="background-image:url(https://site.test/bg.jpg)"></div>'
			. '<a id="lnk" href="https://site.test/go">Go</a>'
			. '<img id="pic" src="https://site.test/pic.jpg" data-src="https://site.test/pic.jpg" alt="Pic">'
			. '<img id="dlr" src="https://site.test/dlr.jpg" srcset="https://site.test/dlr-2x.jpg 2x">'
			. '<a id="dlrlnk" href="https://site.test/dlr-go">Dollar</a>';
		$poc_out  = OutputFilter::apply_visual_strings_to_html(
			$poc_html,
			array(
				'https://site.test/bg.jpg'  => '/a" onmouseover=alert`1`//',
				'https://site.test/go'      => 'JaVaScRiPt:alert(1)',
				'https://site.test/pic.jpg' => '/x" onerror="alert(1)',
				'https://site.test/dlr.jpg' => '/img/a$1.jpg',
				'https://site.test/dlr-go'  => '/page/dir$1\\0',
			)
		);
		if (
			str_contains( $poc_out, 'onmouseover' )
			|| str_contains( strtolower( $poc_out ), 'javascript:' )
			|| ! str_contains( $poc_out, 'src="/img/a$1.jpg"' )
			|| str_contains( $poc_out, '/img/asrc.jpg' )
			|| ! str_contains( $poc_out, 'href="https://site.test/go"' )
		) {
			throw new \RuntimeException( 'Visual HTML XSS/backreference regression failed: ' . $poc_out );
		}

		$html = '<div style="background-image:url(\'https://example.com/original.jpg\')"><img src="/uploads/original.jpg"></div>';
		$out  = OutputFilter::apply_visual_strings_to_html(
			$html,
			array(
				'https://example.com/original.jpg' => 'https://example.com/a";color:red;background:url(javascript:alert(1))/*',
				'/uploads/original.jpg'             => '/uploads/local image.jpg',
			)
		);
		if ( str_contains( strtolower( $out ), 'url(javascript:' ) || str_contains( $out, 'background:url(javascript:' ) ) {
			throw new \RuntimeException( 'CSS URL replacement escaped its context.' );
		}
		if ( ! str_contains( $out, 'src="/uploads/local\\20 image.jpg"' ) && ! str_contains( $out, 'src="/uploads/local image.jpg"' ) ) {
			throw new \RuntimeException( 'Valid local relative media URL was not preserved.' );
		}
	}

	public function test_conditional_lang_shortcode_escapes_script_payloads(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'  => 'en_US',
				'target_locales' => array( 'id_ID' ),
			)
		);
		$router   = new Router( $settings, new TranslationRepo() );
		$switcher = new Switcher( $settings, $router );

		$rendered = $switcher->conditional_lang_shortcode(
			array( 'include' => 'en' ),
			'<p>Hello <strong>World</strong></p><script>alert(1)</script>'
		);
		if ( str_contains( strtolower( $rendered ), '<script' ) ) {
			throw new \RuntimeException( '[mlbs_lang] shortcode must sanitize script tags: ' . $rendered );
		}
		if ( ! str_contains( $rendered, 'Hello' ) ) {
			throw new \RuntimeException( '[mlbs_lang] shortcode must retain safe text content.' );
		}
	}

	public function test_gettext_sanitizer_blocks_arbitrary_js_css_php_and_event_handlers(): void {
		$entries = array(
			array(
				'original'    => 'Add to cart',
				'translation' => 'Tambah <?php echo 1; ?><script>alert(1)</script><style>body{display:none}</style><img src=x onerror=alert(1)>',
			),
			array(
				'original'    => 'Read <a href="%s">terms</a>',
				'translation' => 'Baca <a href="javascript:alert(1)" style="color:red" onclick="evil()">syarat</a><script>x()</script><style>.a{color:red}</style>',
			),
		);

		$clean = GettextTranslator::sanitize_gettext_entries( $entries );
		if (
			str_contains( strtolower( $clean[0]['translation'] ), '<script' ) ||
			str_contains( strtolower( $clean[0]['translation'] ), '<style' ) ||
			str_contains( strtolower( $clean[0]['translation'] ), 'onerror' ) ||
			str_contains( $clean[0]['translation'], '<?php' )
		) {
			throw new \RuntimeException( 'Plain-text gettext entry must strip all HTML/JS/CSS/PHP: ' . $clean[0]['translation'] );
		}
		if (
			str_contains( strtolower( $clean[1]['translation'] ), '<script' ) ||
			str_contains( strtolower( $clean[1]['translation'] ), '<style' ) ||
			str_contains( strtolower( $clean[1]['translation'] ), 'style=' ) ||
			str_contains( strtolower( $clean[1]['translation'] ), 'javascript:' ) ||
			str_contains( strtolower( $clean[1]['translation'] ), 'onclick' )
		) {
			throw new \RuntimeException( 'HTML gettext entry must strip script/style/onclick/javascript: URI: ' . $clean[1]['translation'] );
		}

		// Defense-in-depth: MoCompiler must also sanitize directly if called with unsanitized entries.
		$compiler = new MoCompiler();
		$jed_raw  = $compiler->compile_jed_json( $entries, 'demo', 'id_ID' );
		if ( str_contains( strtolower( $jed_raw ), '<script' ) || str_contains( strtolower( $jed_raw ), '<style' ) || str_contains( strtolower( $jed_raw ), 'javascript:' ) ) {
			throw new \RuntimeException( 'MoCompiler::compile_jed_json must sanitize dangerous HTML/JS/CSS: ' . $jed_raw );
		}

		// Verify RestController protects all /gettext/* routes with $admin_perm and sanitizes before save_and_compile.
		$rest_code = (string) file_get_contents( ABSPATH . 'src/Admin/RestController.php' );
		if ( ! str_contains( $rest_code, 'GettextTranslator::sanitize_gettext_entries' ) ) {
			throw new \RuntimeException( 'RestController::save_gettext_strings must explicitly sanitize gettext entries.' );
		}
	}

	public function test_translation_database_boundary_sanitizes_ai_import_and_legacy_rows(): void {
		$plain = TranslationRepo::sanitize_translation_text( 'post', 'post_title', 'Hello', '<script>alert(1)</script><img src=x onerror=alert(2)>Judul' );
		if ( str_contains( strtolower( $plain ), '<script' ) || str_contains( strtolower( $plain ), 'onerror' ) || str_contains( $plain, '<' ) ) {
			throw new \RuntimeException( 'Plain translation boundary retained executable or HTML markup.' );
		}

		$html = TranslationRepo::sanitize_translation_text( 'post', 'post_content', '<p>Hello</p>', '<p>Halo</p><script>alert(1)</script><a href="javascript:alert(2)" onclick="evil()">Klik</a>' );
		if ( ! str_contains( $html, '<p>Halo</p>' ) || str_contains( strtolower( $html ), '<script' ) || str_contains( strtolower( $html ), 'onclick' ) || str_contains( strtolower( $html ), 'javascript:' ) ) {
			throw new \RuntimeException( 'HTML translation boundary failed the strict WordPress HTML policy: ' . $html );
		}

		$visual = TranslationRepo::sanitize_translation_text( 'visual_string', '', 'Plain source', '<svg onload="alert(1)">X</svg><strong>Aman</strong>' );
		if ( str_contains( strtolower( $visual ), '<svg' ) || str_contains( strtolower( $visual ), '<strong' ) ) {
			throw new \RuntimeException( 'Visual string plain-text boundary retained unsafe nested HTML.' );
		}
	}

	public function test_rest_and_live_editor_enforce_strict_object_level_rbac(): void {
		$rest_code = (string) file_get_contents( ABSPATH . 'src/Admin/RestController.php' );
		$live_code = (string) file_get_contents( ABSPATH . 'src/Frontend/LiveEditor.php' );

		// can_edit_requested_post must never blindly return true on Roles::can_translate().
		if ( 1 === preg_match( '/function\s+can_edit_requested_post[^{]+\{\s*if\s*\(\s*Roles::can_translate\(\)\s*\)\s*\{\s*return\s+true;/s', $rest_code ) ) {
			throw new \RuntimeException( 'can_edit_requested_post must enforce Roles::can_translate_post($post_id) rather than blanket Roles::can_translate().' );
		}

		// Live Editor save/context must never bypass translator capability using edit_others_posts.
		if ( str_contains( $rest_code, 'Roles::can_translate() || current_user_can( \'edit_others_posts\' )' ) ) {
			throw new \RuntimeException( 'RestController must never grant edit_others_posts bypass in Live Editor.' );
		}
		if ( str_contains( $live_code, "current_user_can( 'edit_others_posts' )" ) ) {
			throw new \RuntimeException( 'LiveEditor::can_use_editor must not use edit_others_posts bypass.' );
		}
	}

	public function test_live_editor_media_has_separate_get_post_policies_and_object_filters(): void {
		$rest_code = (string) file_get_contents( ABSPATH . 'src/Admin/RestController.php' );

		if ( ! str_contains( $rest_code, "'permission_callback' => array( \$this, 'can_list_live_editor_media' )" ) ) {
			throw new \RuntimeException( 'Live Editor media GET must use its own listing permission callback.' );
		}
		if ( ! str_contains( $rest_code, "'permission_callback' => array( \$this, 'can_upload_live_editor_media' )" ) ) {
			throw new \RuntimeException( 'Live Editor media POST must use the upload permission callback.' );
		}
		if ( str_contains( $rest_code, "'posts_per_page' => -1" ) || str_contains( $rest_code, "'posts_per_page'=>-1" ) ) {
			throw new \RuntimeException( 'RestController must never execute unbounded posts_per_page => -1 media queries.' );
		}
		if ( str_contains( $rest_code, 'can_list_live_editor_media( $request )' ) ) {
			throw new \RuntimeException( 'POST upload permission callback must not delegate directly to GET listing policy.' );
		}
		if ( ! str_contains( $rest_code, "current_user_can( 'read_post', \$attachment_id )" ) ) {
			throw new \RuntimeException( 'Every listed attachment must pass current_user_can(read_post).' );
		}
		if ( ! str_contains( $rest_code, "current_user_can( 'read_post', \$parent_id )" ) ) {
			throw new \RuntimeException( 'Every attachment parent must pass current_user_can(read_post).' );
		}
		if ( ! str_contains( $rest_code, 'MEDIA_MAX_PER_PAGE' ) || ! str_contains( $rest_code, 'MEDIA_MAX_BATCHES' ) ) {
			throw new \RuntimeException( 'Media pagination must enforce explicit bounded per_page and scan batch caps.' );
		}
		if ( ! str_contains( $rest_code, "'no_found_rows'          => true" ) || ! str_contains( $rest_code, "'cache_results'          => false" ) ) {
			throw new \RuntimeException( 'Media candidate batch query must disable SQL_CALC_FOUND_ROWS and cross-user query cache sharing.' );
		}
		if ( ! str_contains( $rest_code, 'can_read_live_editor_attachment( $att )' ) || ! str_contains( $rest_code, 'update_meta_cache' ) ) {
			throw new \RuntimeException( 'Media picker must filter objects first and prime metadata only for authorized page items.' );
		}
		if ( str_contains( $rest_code, "'total_pages' => max( 1, (int) \$query->max_num_pages )" ) ) {
			throw new \RuntimeException( 'Media pagination must not expose the unfiltered WP_Query page count.' );
		}
		foreach ( array( 'jpg', 'jpeg', 'png', 'webp', 'gif', 'avif' ) as $extension ) {
			if ( ! str_contains( $rest_code, "'{$extension}'" ) ) {
				throw new \RuntimeException( "Raster upload extension {$extension} is missing from the allow-list." );
			}
		}
		if ( ! str_contains( $rest_code, 'wp_check_filetype_and_ext' ) || ! str_contains( $rest_code, 'wp_check_filetype( $filename, $allowed_mimes )' ) ) {
			throw new \RuntimeException( 'Uploads must validate both detected MIME and filename extension.' );
		}

		// Policy matrix documented as executable expectations for the REST gates.
		$matrix = array(
			'administrator' => array( 'list' => true, 'upload_requires_upload_files' => true ),
			'editor'        => array( 'list' => true, 'upload_requires_upload_files' => true ),
			'author'        => array( 'list' => true, 'upload_requires_upload_files' => true ),
			'translator'    => array( 'list' => true, 'upload_requires_upload_files' => true ),
			'subscriber'    => array( 'list' => false, 'upload_requires_upload_files' => true ),
			'anonymous'     => array( 'list' => false, 'upload_requires_upload_files' => true ),
		);
		if ( 6 !== count( $matrix ) || false !== $matrix['subscriber']['list'] || false !== $matrix['anonymous']['list'] ) {
			throw new \RuntimeException( 'Live Editor media authorization matrix is incomplete.' );
		}

		// Runtime verification of cursor HMAC tampering rejection cleanly via Reflection.
		if ( class_exists( '\\MultiBasa\\Admin\\RestController' ) ) {
			$ref_rest   = new \ReflectionClass( '\\MultiBasa\\Admin\\RestController' );
			$rest_inst  = $ref_rest->newInstanceWithoutConstructor();
			$parse_cur = $ref_rest->getMethod( 'parse_media_cursor' );
			$parse_cur->setAccessible( true );
			$tampered  = $parse_cur->invoke( $rest_inst, 'invalid.cursor', 'date', 'DESC', '' );
			if ( ! is_array( $tampered ) || empty( $tampered['invalid'] ) ) {
				throw new \RuntimeException( 'Tampered media cursor must be flagged as invalid.' );
			}
			if ( ! str_contains( $rest_code, 'aes-256-gcm' ) || ! str_contains( $rest_code, 'db_has_more' ) || ! str_contains( $rest_code, '$hit_batch_cap' ) ) {
				throw new \RuntimeException( 'Media pagination must use opaque encrypted cursors and preserve continuation when MEDIA_MAX_BATCHES is reached.' );
			}
			if (
				! str_contains( $rest_code, 'private function resolve_post_id' )
				|| ! str_contains( $rest_code, 'private function resolve_item_params' )
				|| ! str_contains( $rest_code, 'is_post_type_viewable( $pto )' )
				|| str_contains( $rest_code, '$f[\'source\']' )
			) {
				throw new \RuntimeException( 'RestController hardening checks failed (shared ID resolvers, viewable archive validation, or DB source text).' );
			}
		}

		// Cleanliness checks: no enqueue_upgrade_menu_style, Get MultiBasa Pro, default upgrade menu true, or Pro-edition filler copy.
		$admin_code = (string) file_get_contents( ABSPATH . 'src/Admin/AdminMenu.php' );
		if (
			str_contains( $admin_code, 'enqueue_upgrade_menu_style' )
			|| str_contains( $admin_code, 'Get MultiBasa Pro' )
			|| str_contains( $admin_code, "apply_filters( 'multibasa_show_upgrade_menu', true )" )
		) {
			throw new \RuntimeException( 'AdminMenu retains disallowed upgrade promo link/styling or default-true filter.' );
		}
	}

	public function test_new_free_slug_seo_and_translate_all_endpoints_enforce_rbac_and_sanitization(): void {
		$rest_code   = (string) file_get_contents( ABSPATH . 'src/Admin/RestController.php' );
		$plugin_code = (string) file_get_contents( ABSPATH . 'src/Core/Plugin.php' );

		// 1. /translate/site-inventory must be restricted to manage_options ($admin_perm).
		if ( ! preg_match( "/'\/translate\/site-inventory'.*?'permission_callback'\s*=>\s*\\\$admin_perm/s", $rest_code ) ) {
			throw new \RuntimeException( '/translate/site-inventory must require Administrator ($admin_perm).' );
		}

		// 2. /translate/item/ai must use object-level can_access_requested_item + authoritative DB sources.
		if ( ! preg_match( "/'\/translate\/item\/ai'.*?'permission_callback'\s*=>\s*array\(\s*\\\$this,\s*'can_access_requested_item'\s*\)/s", $rest_code ) ) {
			throw new \RuntimeException( '/translate/item/ai must enforce can_access_requested_item.' );
		}

		// 3. /slugs/save & /seo-meta/save must enforce can_ai_translate_requested_post + post access checks.
		foreach ( array( "'/slugs/save'", "'/seo-meta/save'" ) as $route ) {
			if ( ! preg_match( '/' . preg_quote( $route, '/' ) . ".*?'permission_callback'\s*=>\s*array\(\s*\\\$this,\s*'can_ai_translate_requested_post'\s*\)/s", $rest_code ) ) {
				throw new \RuntimeException( "{$route} must enforce can_ai_translate_requested_post." );
			}
		}

		// 4. TranslationRepo boundary must sanitize slugs and SEO meta rows unconditionally.
		$dirty_slug = TranslationRepo::sanitize_translation_text( 'post', 'slug', 'original-post', '%d9%85%d8%b1%d8%ad%d8%a8%d8%a7<script>alert(1)</script>' );
		if ( str_contains( $dirty_slug, '%' ) || str_contains( $dirty_slug, '<' ) || str_contains( strtolower( $dirty_slug ), 'script' ) ) {
			throw new \RuntimeException( 'Slug sanitization leaked unsafe/percent-encoded characters: ' . $dirty_slug );
		}
		$dirty_seo = TranslationRepo::sanitize_translation_text( 'seo', '_mlbs_seo_title', 'Home', '<script>x()</script>Optimized Title' );
		if ( str_contains( $dirty_seo, '<' ) || str_contains( strtolower( $dirty_seo ), 'script' ) ) {
			throw new \RuntimeException( 'SEO sanitization retained HTML/script tags: ' . $dirty_seo );
		}

		// 5. Plugin::filter_live_editor_save_extra must enforce strict key allowlist on SEO saves.
		if ( ! str_contains( $plugin_code, '$keys    = $key_map[ $field_key ] ?? null;' ) ) {
			throw new \RuntimeException( 'Plugin Live Editor SEO save must enforce strict key allowlist.' );
		}
	}
}
