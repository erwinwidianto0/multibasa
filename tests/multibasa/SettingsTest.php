<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for MultiBasa\Core\Settings.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SettingsTest {

	public function test_sanitize_filters_invalid_enums_and_duplicate_locales(): void {
		$settings = new Settings();
		$clean    = $settings->sanitize(
			array(
				'source_locale'  => 'id_ID',
				'target_locales' => array( 'en_US', 'id_ID', 'en_US', 'ar', 'invalid_XX' ),
				'url_mode'       => 'hacked_mode',
				'provider'       => 'unknown_ai',
				'brand_voice'    => 'friendly_umkm',
				'switcher_style' => 'inline',
			)
		);

		if ( array( 'en_US', 'ar' ) !== $clean['target_locales'] ) {
			throw new \RuntimeException( 'Target locales sanitization failed.' );
		}
		if ( 'subdirectory' !== $clean['url_mode'] ) {
			throw new \RuntimeException( 'Invalid url_mode should fall back to subdirectory.' );
		}
		if ( 'gemini' !== $clean['provider'] ) {
			throw new \RuntimeException( 'Invalid provider should fall back to gemini.' );
		}
		if ( 'friendly_umkm' !== $clean['brand_voice'] ) {
			throw new \RuntimeException( 'Valid brand_voice should be preserved.' );
		}
	}

	public function test_locale_catalog_includes_complete_international_languages_and_no_regional_dialects(): void {
		$catalog = Settings::locale_catalog();
		if ( count( $catalog ) < 100 ) {
			throw new \RuntimeException( 'Expected >= 100 international languages in catalog, got: ' . count( $catalog ) );
		}

		// Sub-national regional dialects must NOT appear in the international catalog.
		foreach ( array( 'jv_ID', 'su_ID', 'ban', 'min', 'ace' ) as $regional ) {
			if ( isset( $catalog[ $regional ] ) ) {
				throw new \RuntimeException( "Regional dialect should not be in international catalog: {$regional}" );
			}
		}

		// Major international & RTL languages must all be present.
		foreach ( array( 'id_ID', 'en_US', 'en_GB', 'ar', 'he_IL', 'fa_IR', 'ur', 'ps', 'dv', 'ja', 'ko_KR', 'zh_CN', 'zh_TW', 'pt_BR', 'pt_PT', 'fil', 'vi', 'th', 'hi_IN', 'tr_TR', 'ru_RU', 'it_IT' ) as $loc ) {
			if ( ! isset( $catalog[ $loc ] ) ) {
				throw new \RuntimeException( "Missing international locale in catalog: {$loc}" );
			}
		}
		foreach ( array( 'ar', 'he_IL', 'fa_IR', 'ur', 'ps', 'dv' ) as $rtl_loc ) {
			if ( 'rtl' !== ( $catalog[ $rtl_loc ]['dir'] ?? '' ) ) {
				throw new \RuntimeException( "RTL locale must be marked rtl: {$rtl_loc}" );
			}
		}

		// Every catalog entry must have a unique URL code, valid fields, and an existing local SVG flag.
		$seen_codes = array();
		$flags_dir  = ABSPATH . 'assets/flags/';
		foreach ( $catalog as $loc => $meta ) {
			foreach ( array( 'code', 'hreflang', 'og_locale', 'name', 'name_id', 'native', 'dir', 'flag', 'region' ) as $key ) {
				if ( '' === trim( (string) ( $meta[ $key ] ?? '' ) ) ) {
					throw new \RuntimeException( "Missing metadata key '{$key}' for locale {$loc}" );
				}
			}
			$code = (string) $meta['code'];
			if ( isset( $seen_codes[ $code ] ) ) {
				throw new \RuntimeException( "Duplicate URL code '{$code}' on {$loc} and {$seen_codes[ $code ]}" );
			}
			$seen_codes[ $code ] = $loc;

			$svg = $flags_dir . $meta['flag'] . '.svg';
			if ( ! file_exists( $svg ) ) {
				throw new \RuntimeException( "Missing bundled SVG flag for {$loc}: {$svg}" );
			}
		}
	}

	public function test_free_mode_supports_unlimited_target_locales(): void {
		$settings = new Settings();
		$clean    = $settings->sanitize(
			array(
				'source_locale'  => 'en_US',
				'target_locales' => array( 'id_ID', 'ja', 'ar', 'ko_KR', 'fr_FR', 'es_ES' ),
			)
		);
		if ( 6 !== count( $clean['target_locales'] ) ) {
			throw new \RuntimeException( 'Free core must allow unlimited target_locales (WP.org Guideline 5), got: ' . json_encode( $clean['target_locales'] ) );
		}
	}

	public function test_admin_language_defaults_to_wordpress_locale_and_supports_overrides(): void {
		$settings = new Settings();

		// Default is 'auto' -> follows WordPress active locale.
		$clean_default = $settings->sanitize( array( 'admin_language' => 'invalid_lang' ) );
		if ( 'auto' !== $clean_default['admin_language'] ) {
			throw new \RuntimeException( 'Invalid admin_language must fall back to auto.' );
		}

		$settings->update( array( 'admin_language' => 'auto' ) );
		if ( 'en' !== $settings->resolve_admin_language( 'en_US' ) || 'id' !== $settings->resolve_admin_language( 'id_ID' ) ) {
			throw new \RuntimeException( 'Auto admin_language must follow WordPress locale (en_US -> en, id_ID -> id).' );
		}

		$settings->update( array( 'admin_language' => 'id_ID' ) );
		if ( 'id' !== $settings->resolve_admin_language( 'en_US' ) ) {
			throw new \RuntimeException( 'Explicit id_ID admin_language must override en_US WordPress locale.' );
		}

		$settings->update( array( 'admin_language' => 'en_US' ) );
		if ( 'en' !== $settings->resolve_admin_language( 'id_ID' ) ) {
			throw new \RuntimeException( 'Explicit en_US admin_language must override id_ID WordPress locale.' );
		}
	}

	public function test_wave1_automation_search_and_exclusions_defaults_and_sanitize(): void {
		$settings = new Settings();
		$defaults = $settings->defaults();
		if ( true !== $defaults['enable_multilingual_search'] ) {
			throw new \RuntimeException( 'Multilingual search must default to true.' );
		}
		if ( array_key_exists( 'auto_translate_on_publish', $defaults ) ) {
			throw new \RuntimeException( 'Pro auto_translate_on_publish key must not be bundled in Free Settings::defaults().' );
		}

		$clean = $settings->sanitize(
			array(
				'enable_multilingual_search' => false,
				'excluded_paths'             => array( 'https://example.com/promo-lokal/*?utm=1', 'syarat-ketentuan/', '/promo-lokal/*' ),
				'excluded_selectors'         => array( '.notranslate', '.sku-code', '<script>alert(1)</script>', '[data-no-translation]' ),
			)
		);

		if ( false !== $clean['enable_multilingual_search'] ) {
			throw new \RuntimeException( 'enable_multilingual_search false must persist.' );
		}
		if ( array( '/promo-lokal/*', '/syarat-ketentuan/' ) !== $clean['excluded_paths'] ) {
			throw new \RuntimeException( 'excluded_paths sanitization mismatch: ' . json_encode( $clean['excluded_paths'] ) );
		}
		if ( ! in_array( '.sku-code', $clean['excluded_selectors'], true ) || in_array( '<script>alert(1)</script>', $clean['excluded_selectors'], true ) ) {
			throw new \RuntimeException( 'excluded_selectors sanitization failed: ' . json_encode( $clean['excluded_selectors'] ) );
		}

		// Verify Pro AutoTranslateHooks honors opt-in flags & allowed post types.
		$ref      = new \ReflectionClass( \MultiBasa\Pro\Bootstrap::class );
		$pro_boot = $ref->newInstanceWithoutConstructor();
		$pro_def  = $pro_boot->filter_settings_defaults( $defaults );
		if ( false !== $pro_def['auto_translate_on_publish'] || false !== $pro_def['auto_translate_on_update'] ) {
			throw new \RuntimeException( 'Pro auto-translate on publish/update must default to false (opt-in).' );
		}

		$pro_raw   = array(
			'auto_translate_on_publish' => true,
			'auto_translate_on_update'  => false,
			'auto_translate_post_types' => array( 'post', 'Product', 'invalid space!', 'page' ),
		);
		$pro_clean = $pro_boot->filter_sanitize_settings( $settings->sanitize( $pro_raw ), $pro_raw );
		if ( true !== $pro_clean['auto_translate_on_publish'] || false !== $pro_clean['auto_translate_on_update'] ) {
			throw new \RuntimeException( 'Pro auto-translate flags not sanitized accurately.' );
		}

		$tr_repo = new \MultiBasa\Database\TranslationRepo();
		$service = new \MultiBasa\Engine\TranslationService(
			$settings,
			$tr_repo,
			new \MultiBasa\Database\GlossaryRepo(),
			new \MultiBasa\Database\LogRepo(),
			new \MultiBasa\Engine\HtmlTokenizer(),
			new \MultiBasa\Providers\ProviderFactory( $settings, new \MultiBasa\Core\Crypto() )
		);
		$content = new \MultiBasa\Integrations\ContentTranslator( $settings, $tr_repo, $service );
		$auto    = new \MultiBasa\Pro\Engine\AutoTranslateHooks( $settings, $content );

		$ref_cache = ( new \ReflectionClass( $settings ) )->getProperty( 'cache' );
		$ref_cache->setAccessible( true );
		$ref_cache->setValue(
			$settings,
			array_merge(
				$pro_def,
				array(
					'auto_translate_on_publish' => false,
					'auto_translate_on_update'  => false,
					'auto_translate_post_types' => array( 'post', 'product' ),
				)
			)
		);

		if ( $auto->should_auto_translate_transition( 'publish', 'draft', 'post', 0 ) ) {
			throw new \RuntimeException( 'Transition must not auto-translate when auto_translate_on_publish is false.' );
		}
		$ref_cache->setValue(
			$settings,
			array_merge(
				$pro_def,
				array(
					'auto_translate_on_publish' => true,
					'auto_translate_on_update'  => false,
					'auto_translate_post_types' => array( 'post', 'product' ),
				)
			)
		);
		if ( ! $auto->should_auto_translate_transition( 'publish', 'draft', 'post', 0 ) ) {
			throw new \RuntimeException( 'Draft -> publish must qualify when auto_translate_on_publish is true.' );
		}
		if ( $auto->should_auto_translate_transition( 'publish', 'publish', 'post', 0 ) ) {
			throw new \RuntimeException( 'Publish -> publish must not qualify when auto_translate_on_update is false.' );
		}
		if ( $auto->should_auto_translate_transition( 'publish', 'draft', 'page', 0 ) ) {
			throw new \RuntimeException( 'Disallowed post type page must not auto-translate.' );
		}
		if ( $auto->should_auto_translate_transition( 'draft', 'new', 'post', 0 ) ) {
			throw new \RuntimeException( 'Non-publish status must never auto-translate.' );
		}
	}

	public function test_wave2_fallback_provider_defaults_and_sanitize(): void {
		$settings = new Settings();
		$defaults = $settings->defaults();
		if ( '' !== $defaults['fallback_provider'] ) {
			throw new \RuntimeException( 'fallback_provider must default to empty string.' );
		}

		// Same as primary provider must clear to empty string.
		$same = $settings->sanitize(
			array(
				'provider'          => 'gemini',
				'fallback_provider' => 'gemini',
			)
		);
		if ( '' !== $same['fallback_provider'] ) {
			throw new \RuntimeException( 'fallback_provider matching primary provider must clear to empty.' );
		}

		// Invalid provider must clear to empty string.
		$invalid = $settings->sanitize(
			array(
				'provider'          => 'gemini',
				'fallback_provider' => 'invalid_ai',
			)
		);
		if ( '' !== $invalid['fallback_provider'] ) {
			throw new \RuntimeException( 'Invalid fallback_provider must clear to empty.' );
		}

		// Distinct valid provider must persist.
		$valid = $settings->sanitize(
			array(
				'provider'          => 'gemini',
				'fallback_provider' => 'deepl',
			)
		);
		if ( 'deepl' !== $valid['fallback_provider'] ) {
			throw new \RuntimeException( 'Valid distinct fallback_provider should persist, got: ' . $valid['fallback_provider'] );
		}

		if ( false !== ( $defaults['review_notice_dismissed'] ?? null ) ) {
			throw new \RuntimeException( 'review_notice_dismissed must default to false.' );
		}
		$dismissed_clean = $settings->sanitize( array( 'review_notice_dismissed' => '1' ) );
		if ( true !== $dismissed_clean['review_notice_dismissed'] ) {
			throw new \RuntimeException( 'review_notice_dismissed must sanitize truthy input to true.' );
		}
	}
}
