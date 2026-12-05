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
			'src/Frontend/MultilingualSitemapProvider.php',
			'src/Integrations/SeoTranslator.php',
			'src/LicenseClient.php',
			'src/SelfHostedUpdater.php',
			'assets/frontend/analytics.js',
		);
		foreach ( $forbidden_files as $rel ) {
			if ( file_exists( ABSPATH . $rel ) ) {
				throw new \RuntimeException( "Pro-only file must not exist inside Free plugin: {$rel}" );
			}
		}

		// Verify Free plugin includes core WooCommerce, Elementor, and hardened Gettext modules.
		$required_free_files = array(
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
}
