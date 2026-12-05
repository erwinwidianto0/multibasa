<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for MultiBasa\Integrations\SeoTranslator.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Pro\Frontend\SlugRouter;
use MultiBasa\Pro\Integrations\SeoTranslator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( string $text, bool $remove_breaks = false ): string {
		$text = (string) preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text );
		$text = strip_tags( $text );
		if ( $remove_breaks ) {
			$text = (string) preg_replace( '/[\r\n\t ]+/', ' ', $text );
		}
		return trim( $text );
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( mixed $maybeint ): int {
		return abs( (int) $maybeint );
	}
}

final class SeoTranslatorTest {

	private function assert_same( mixed $expected, mixed $actual, string $message ): void {
		if ( $expected !== $actual ) {
			throw new \RuntimeException(
				$message . ' Expected: ' . var_export( $expected, true ) . ' Actual: ' . var_export( $actual, true )
			);
		}
	}

	private function assert_true( bool $condition, string $message ): void {
		if ( ! $condition ) {
			throw new \RuntimeException( $message );
		}
	}

	public function test_seo_limits_and_meta_keys_cover_major_seo_plugins_and_social_cards(): void {
		$this->assert_same( 65, SeoTranslator::SEO_TITLE_MAX_CHARS, 'SEO title cap must match Google SERP <= 65 chars.' );
		$this->assert_same( 160, SeoTranslator::SEO_DESC_MAX_CHARS, 'SEO description cap must match Google SERP <= 160 chars.' );

		$required_keys = array(
			'_yoast_wpseo_title',
			'_yoast_wpseo_metadesc',
			'_yoast_wpseo_opengraph-title',
			'_yoast_wpseo_opengraph-description',
			'_yoast_wpseo_twitter-title',
			'_yoast_wpseo_twitter-description',
			'_yoast_wpseo_focuskw',
			'rank_math_title',
			'rank_math_description',
			'rank_math_facebook_title',
			'rank_math_facebook_description',
			'rank_math_twitter_title',
			'rank_math_twitter_description',
			'rank_math_focus_keyword',
			'_aioseo_title',
			'_aioseo_description',
			'_seopress_titles_title',
			'_seopress_titles_desc',
			'_mlbs_seo_title',
			'_mlbs_meta_desc',
			'_mlbs_focus_kw',
		);

		$meta_keys = ( new \ReflectionClass( SeoTranslator::class ) )->getConstant( 'SEO_META_KEYS' );
		$this->assert_true( is_array( $meta_keys ), 'SEO_META_KEYS constant must be an array.' );

		foreach ( $required_keys as $meta_key ) {
			$this->assert_true(
				in_array( $meta_key, $meta_keys, true ),
				"Missing expected SEO meta key: {$meta_key}"
			);
		}
	}

	public function test_resolve_seo_source_title_falls_back_when_template_has_only_variables(): void {
		$this->assert_same(
			'Panduan SEO WordPress',
			SeoTranslator::resolve_seo_source_title( '', 'Panduan SEO WordPress' ),
			'Empty SEO title must fall back to post_title.'
		);

		$this->assert_same(
			'Panduan SEO WordPress',
			SeoTranslator::resolve_seo_source_title( '%%title%% %%page%% %%sep%% %%sitename%%', 'Panduan SEO WordPress' ),
			'Yoast variable-only title template must fall back to post_title.'
		);

		$this->assert_same(
			'Panduan SEO WordPress',
			SeoTranslator::resolve_seo_source_title( '%title% %sep% %sitename%', 'Panduan SEO WordPress' ),
			'Rank Math variable-only title template must fall back to post_title.'
		);

		$custom = 'Judul SEO Kustom %%sep%% %%sitename%%';
		$this->assert_same(
			$custom,
			SeoTranslator::resolve_seo_source_title( $custom, 'Panduan SEO WordPress' ),
			'Custom SEO title containing meaningful text must be preserved.'
		);
	}

	public function test_shield_and_restore_seo_template_vars_preserves_tokens(): void {
		$tokens   = array();
		$original = 'Panduan Toko Online %%sep%% %%sitename%% Edisi %currentyear%';
		$shielded = SeoTranslator::shield_seo_template_vars( $original, $tokens );

		$this->assert_true( ! empty( $tokens ), 'Expected SEO template variables to be captured.' );
		$this->assert_true( false === strpos( $shielded, '%%sep%%' ), 'Shielded text must hide %%sep%% from AI translation.' );
		$this->assert_true( false === strpos( $shielded, '%%sitename%%' ), 'Shielded text must hide %%sitename%% from AI translation.' );
		$this->assert_true( false === strpos( $shielded, '%currentyear%' ), 'Shielded text must hide %currentyear% from AI translation.' );

		$simulated_translation = str_replace(
			array( 'Panduan Toko Online', 'Edisi' ),
			array( 'Online Store Guide', 'Edition' ),
			$shielded
		);
		$restored = SeoTranslator::restore_seo_template_vars( $simulated_translation, $tokens );

		$this->assert_same(
			'Online Store Guide %%sep%% %%sitename%% Edition %currentyear%',
			$restored,
			'Restored SEO template must retain exact Yoast/Rank Math variable tokens.'
		);
	}

	public function test_trim_seo_length_enforces_word_boundaries_and_utf8_safety(): void {
		$long_title = 'Panduan Lengkap Optimasi SEO Multilingual WordPress Modern Berbasis AI Untuk Pemula Hingga Mahir';
		$trimmed_title = SeoTranslator::trim_seo_length( $long_title, SeoTranslator::SEO_TITLE_MAX_CHARS );

		$this->assert_true(
			mb_strlen( $trimmed_title, 'UTF-8' ) <= SeoTranslator::SEO_TITLE_MAX_CHARS,
			'Trimmed SEO title must not exceed 65 UTF-8 characters.'
		);
		$this->assert_true(
			str_starts_with( $long_title, $trimmed_title ),
			'Word-boundary trim must cleanly truncate at a space boundary.'
		);
		$this->assert_same(
			'Panduan Lengkap Optimasi SEO Multilingual WordPress Modern',
			$trimmed_title,
			'Expected clean word-boundary title truncation.'
		);

		$long_desc = 'Pelajari langkah demi langkah cara menerjemahkan seluruh artikel, produk WooCommerce, halaman Elementor, metadata Yoast dan Rank Math, serta sitemap XML agar situs web bisnis Anda mendapat peringkat optimal di mesin pencari global.';
		$trimmed_desc = SeoTranslator::trim_seo_length( $long_desc, SeoTranslator::SEO_DESC_MAX_CHARS );

		$this->assert_true(
			mb_strlen( $trimmed_desc, 'UTF-8' ) <= SeoTranslator::SEO_DESC_MAX_CHARS,
			'Trimmed SEO description must not exceed 160 UTF-8 characters.'
		);
		$this->assert_true(
			mb_check_encoding( $trimmed_desc, 'UTF-8' ),
			'Trimmed SEO description must remain valid UTF-8.'
		);

		$multibyte = '多言語WordPressサイトのSEOタイトル最適化と構造化データ設定の完全ガイドブック最新版です';
		$trimmed_ja = SeoTranslator::trim_seo_length( $multibyte, 30 );
		$this->assert_true( mb_strlen( $trimmed_ja, 'UTF-8' ) <= 30, 'CJK SEO text must honor multibyte limit.' );
		$this->assert_true( mb_check_encoding( $trimmed_ja, 'UTF-8' ), 'CJK SEO trim must preserve valid UTF-8 characters.' );

		$unicode_slug = SlugRouter::sanitize_unicode_slug( 'こんにちは 世界 2026!' );
		$this->assert_same( 'こんにちは-世界-2026', $unicode_slug, 'Unicode slug sanitizer must retain clean UTF-8 script slugs.' );
	}
}
