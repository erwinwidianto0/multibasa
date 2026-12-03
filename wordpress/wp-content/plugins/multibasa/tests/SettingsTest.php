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
		$flags_dir  = dirname( __DIR__ ) . '/assets/flags/';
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
