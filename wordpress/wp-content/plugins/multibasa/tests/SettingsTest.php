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

	public function test_locale_catalog_includes_indonesian_english_rtl_and_regional(): void {
		$catalog = Settings::locale_catalog();
		foreach ( array( 'id_ID', 'en_US', 'ar', 'ja', 'jv_ID', 'su_ID' ) as $loc ) {
			if ( ! isset( $catalog[ $loc ] ) ) {
				throw new \RuntimeException( "Missing locale in catalog: {$loc}" );
			}
		}
		if ( 'rtl' !== $catalog['ar']['dir'] ) {
			throw new \RuntimeException( 'Arabic locale must be marked RTL.' );
		}
	}

	public function test_free_mode_strictly_caps_target_locales_to_one(): void {
		$settings = new Settings();
		$free     = $settings->sanitize(
			array(
				'source_locale'  => 'en_US',
				'target_locales' => array( 'id_ID', 'ja', 'ar', 'ko_KR' ),
			),
			1
		);
		if ( array( 'id_ID' ) !== $free['target_locales'] ) {
			throw new \RuntimeException( 'Free mode must cap target_locales to max 1 language, got: ' . json_encode( $free['target_locales'] ) );
		}

		$pro = $settings->sanitize(
			array(
				'source_locale'  => 'en_US',
				'target_locales' => array( 'id_ID', 'ja', 'ar', 'ko_KR' ),
			),
			0
		);
		if ( 4 !== count( $pro['target_locales'] ) ) {
			throw new \RuntimeException( 'Pro mode must allow unlimited target_locales.' );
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
}
