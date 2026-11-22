<?php
/**
 * Pro Module: Multilingual SEO Metadata (Yoast SEO, Rank Math, AIOSEO),
 * Translated URL Slugs, and Multilingual XML Sitemaps.
 *
 * Lives strictly inside src/Pro/.
 *
 * @package MultiBasa\Pro\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Integrations;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\Router;
use MultiBasa\Pro\LicenseClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SeoTranslator {

	private Settings $settings;
	private TranslationRepo $translations;
	private TranslationService $service;
	private Router $router;
	private ?LicenseClient $license;

	/**
	 * Supported SEO plugin post-meta keys.
	 *
	 * @var array<int, string>
	 */
	private const SEO_META_KEYS = array(
		// Yoast SEO.
		'_yoast_wpseo_title',
		'_yoast_wpseo_metadesc',
		'_yoast_wpseo_focuskw',
		'_yoast_wpseo_opengraph-title',
		'_yoast_wpseo_opengraph-description',
		// Rank Math.
		'rank_math_title',
		'rank_math_description',
		'rank_math_focus_keyword',
		'rank_math_facebook_title',
		'rank_math_facebook_description',
		// AIOSEO.
		'_aioseo_title',
		'_aioseo_description',
	);

	public function __construct(
		Settings $settings,
		TranslationRepo $translations,
		TranslationService $service,
		Router $router,
		?LicenseClient $license = null
	) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->service      = $service;
		$this->router       = $router;
		$this->license      = $license;
	}

	/**
	 * Register SEO metadata translation, frontend output filters, translated slug links, and XML sitemaps.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		if ( ! $this->settings->get( 'enable_seo', true ) ) {
			return;
		}

		add_action( 'mlbs_after_translate_post', array( $this, 'on_after_translate_post' ), 15, 3 );

		// Multilingual XML Sitemap support (WP Core + Yoast + Rank Math).
		add_filter( 'wp_sitemaps_posts_entry', array( $this, 'filter_core_sitemap_entry' ), 20, 3 );

		if ( $this->router->is_secondary_language() && ! is_admin() ) {
			// Yoast SEO filters (null/false-safe under strict_types).
			add_filter( 'wpseo_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_title', $v ), 20 );
			add_filter( 'wpseo_metadesc', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_metadesc', $v ), 20 );
			add_filter( 'wpseo_opengraph_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_opengraph-title', $v ), 20 );
			add_filter( 'wpseo_opengraph_desc', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_opengraph-description', $v ), 20 );
			add_filter( 'wpseo_locale', fn(): string => Router::locale_to_og_locale( $this->router->get_current_locale() ), 20 );
			add_filter( 'wpseo_canonical', array( $this, 'filter_external_canonical' ), 20 );

			// Rank Math filters.
			add_filter( 'rank_math/frontend/title', fn( mixed $v ): mixed => $this->filter_seo_field( 'rank_math_title', $v ), 20 );
			add_filter( 'rank_math/frontend/description', fn( mixed $v ): mixed => $this->filter_seo_field( 'rank_math_description', $v ), 20 );
			add_filter( 'rank_math/opengraph/facebook/og_locale', fn(): string => Router::locale_to_og_locale( $this->router->get_current_locale() ), 20 );
			add_filter( 'rank_math/frontend/canonical', array( $this, 'filter_external_canonical' ), 20 );

			// AIOSEO filters.
			add_filter( 'aioseo_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_aioseo_title', $v ), 20 );
			add_filter( 'aioseo_description', fn( mixed $v ): mixed => $this->filter_seo_field( '_aioseo_description', $v ), 20 );
			add_filter( 'aioseo_canonical_url', array( $this, 'filter_external_canonical' ), 20 );

			// Translated URL slugs on generated links (Posts, Pages, and Custom Post Types / WooCommerce Products).
			add_filter( 'post_link', array( $this, 'apply_translated_slug' ), 25, 2 );
			add_filter( 'page_link', array( $this, 'apply_translated_page_slug' ), 25, 2 );
			add_filter( 'post_type_link', array( $this, 'apply_translated_slug' ), 25, 2 );
		}
	}

	public function on_after_translate_post( \WP_Post $post, string $target_locale, bool $overwrite_manual ): void {
		if ( null !== $this->license && ! $this->license->is_active() ) {
			return;
		}
		$this->translate_post_seo( $post, $target_locale, $overwrite_manual );
	}

	/**
	 * Translate all present SEO meta fields and generate a translated URL slug for a post.
	 *
	 * @param \WP_Post $post             WordPress post.
	 * @param string   $target_locale    Target locale.
	 * @param bool     $overwrite_manual Overwrite manual flag.
	 * @return void
	 */
	public function translate_post_seo( \WP_Post $post, string $target_locale, bool $overwrite_manual = false ): void {
		$post_id = (int) $post->ID;

		foreach ( self::SEO_META_KEYS as $meta_key ) {
			$val = (string) get_post_meta( $post_id, $meta_key, true );
			if ( '' === trim( $val ) ) {
				continue;
			}
			$this->service->translate_field( $val, $target_locale, 'seo', $post_id, $meta_key, $overwrite_manual, true );
		}

		// Optionally generate clean human-readable Unicode URL slug from translated post title.
		// Stored as decoded UTF-8 (e.g., `مرحبًا-بالعالم`, `안녕하세요-세상아`, `ハロー-ワールド`, `halaman-contoh`) — never percent-encoded `%d9%...`.
		if ( ! empty( $this->settings->get( 'auto_translate_slugs', true ) ) && '' !== trim( (string) $post->post_name ) ) {
			$post_rows  = $this->translations->get_for_object( 'post', $post_id, $target_locale );
			$base_title = (string) ( $post_rows['post_title']['translated_text'] ?? '' );
			$candidate  = '' !== trim( $base_title )
				? Settings::sanitize_unicode_slug( $base_title )
				: Settings::sanitize_unicode_slug( (string) $post->post_name );

			if ( '' !== $candidate && Settings::is_clean_unicode_slug( $candidate ) ) {
				$collision = $this->translations->find_object_by_slug( $candidate, $target_locale, 'post' );
				if ( null !== $collision && $collision !== $post_id ) {
					$candidate .= '-' . $post_id;
				}
				$this->translations->upsert(
					array(
						'object_type'     => 'post',
						'object_id'       => $post_id,
						'field_key'       => 'slug',
						'source_locale'   => (string) $this->settings->get( 'source_locale', 'id_ID' ),
						'target_locale'   => $target_locale,
						'source_text'     => (string) $post->post_name,
						'translated_text' => $candidate,
						'status'          => 'published',
						'is_manual'       => 0,
						'provider'        => 'slug',
					),
					$overwrite_manual
				);
			}
		}
	}

	/**
	 * Swap post permalink slug with translated slug when available on secondary languages.
	 */
	public function apply_translated_slug( mixed $permalink, mixed $post ): string {
		$url = (string) ( $permalink ?? '' );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $url;
		}
		return $this->replace_slug_in_url( $url, (int) $post->ID, (string) $post->post_name );
	}

	/**
	 * Swap page permalink slug with translated slug when available on secondary languages.
	 */
	public function apply_translated_page_slug( mixed $permalink, mixed $post_id ): string {
		$url = (string) ( $permalink ?? '' );
		$id  = is_numeric( $post_id ) ? (int) $post_id : 0;
		if ( $id <= 0 ) {
			return $url;
		}
		$post = get_post( $id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $url;
		}
		return $this->replace_slug_in_url( $url, $id, (string) $post->post_name );
	}

	/**
	 * Localize external SEO plugin canonical URLs (Yoast/Rank Math/AIOSEO) on secondary languages.
	 *
	 * @param mixed $canonical Existing canonical URL.
	 * @return mixed
	 */
	public function filter_external_canonical( mixed $canonical ): mixed {
		if ( ! is_string( $canonical ) || '' === trim( $canonical ) || ! $this->router->is_secondary_language() ) {
			return $canonical;
		}
		return Router::strip_tracking_params(
			$this->router->localize_internal_url( $canonical, $this->router->get_current_locale() )
		);
	}

	/**
	 * Ensure Core WP XML sitemap entries expose localized alternates cleanly.
	 *
	 * @param array<string, mixed> $entry     Sitemap entry.
	 * @param \WP_Post             $post      Post object.
	 * @param string               $post_type Post type slug.
	 * @return array<string, mixed>
	 */
	public function filter_core_sitemap_entry( array $entry, \WP_Post $post, string $post_type ): array {
		if ( empty( $entry['loc'] ) || ! $this->router->is_secondary_language() ) {
			return $entry;
		}
		$entry['loc'] = $this->router->get_url_for_locale( (string) $entry['loc'], $this->router->get_current_locale() );
		return $entry;
	}

	private function filter_seo_field( string $meta_key, mixed $current_val ): mixed {
		$post_id = (int) get_queried_object_id();
		if ( $post_id <= 0 ) {
			return $current_val;
		}
		$rows = $this->translations->get_for_object( 'seo', $post_id, $this->router->get_current_locale() );
		if ( ! empty( $rows[ $meta_key ]['translated_text'] ) ) {
			return (string) $rows[ $meta_key ]['translated_text'];
		}
		return $current_val;
	}

	private function replace_slug_in_url( string $url, int $post_id, string $orig_slug ): string {
		$locale = $this->router->get_current_locale();
		if (
			'' === $orig_slug ||
			empty( $this->settings->get( 'auto_translate_slugs', true ) )
		) {
			return $url;
		}
		$rows = $this->translations->get_for_object( 'post', $post_id, $locale );
		$slug = Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) );
		if ( '' === $slug || $slug === rawurldecode( $orig_slug ) || ! Settings::is_clean_unicode_slug( $slug ) ) {
			return $url;
		}
		// Encode exactly ONCE for RFC 3986 HTTP wire compatibility (browsers display native Arabic/Korean/Japanese script).
		$wire_slug = rawurlencode( $slug );
		$pattern   = '#/' . preg_quote( $orig_slug, '#' ) . '(?=/|$|\?|\#)#';
		$updated   = preg_replace( $pattern, '/' . $wire_slug, $url, 1 );
		return is_string( $updated ) ? $updated : $url;
	}
}
