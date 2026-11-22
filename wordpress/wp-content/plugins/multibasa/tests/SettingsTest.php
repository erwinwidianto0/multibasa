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
}
