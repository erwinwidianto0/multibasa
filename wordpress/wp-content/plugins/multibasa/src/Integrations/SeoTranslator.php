<?php
/**
 * Multilingual SEO Metadata (Yoast SEO, Rank Math, AIOSEO),
 * Translated URL Slugs, and Multilingual XML Sitemaps.
 *
 * Included in BOTH Free and Pro editions.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\QueueWorker;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\Router;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SeoTranslator {

	private Settings $settings;
	private TranslationRepo $translations;
	private TranslationService $service;
	private Router $router;

	/**
	 * Supported SEO plugin post-meta keys.
	 *
	 * @var array<int, string>
	 */
	private const SEO_META_KEYS = array(
		'_yoast_wpseo_title',
		'_yoast_wpseo_metadesc',
		'_yoast_wpseo_focuskw',
		'_yoast_wpseo_opengraph-title',
		'_yoast_wpseo_opengraph-description',
		'rank_math_title',
		'rank_math_description',
		'rank_math_focus_keyword',
		'rank_math_facebook_title',
		'rank_math_facebook_description',
		'_aioseo_title',
		'_aioseo_description',
		'_mlbs_seo_title',
		'_mlbs_meta_desc',
		'_mlbs_focus_kw',
	);

	public function __construct(
		Settings $settings,
		TranslationRepo $translations,
		TranslationService $service,
		Router $router
	) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->service      = $service;
		$this->router       = $router;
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
		add_filter( 'wp_sitemaps_posts_entry', array( $this, 'filter_core_sitemap_entry' ), 20, 3 );

		if ( $this->router->is_secondary_language() && ! is_admin() ) {
			add_filter( 'wpseo_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_title', $v ), 20 );
			add_filter( 'wpseo_metadesc', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_metadesc', $v ), 20 );
			add_filter( 'wpseo_opengraph_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_opengraph-title', $v ), 20 );
			add_filter( 'wpseo_opengraph_desc', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_opengraph-description', $v ), 20 );
			add_filter( 'wpseo_locale', fn(): string => Router::locale_to_og_locale( $this->router->get_current_locale() ), 20 );
			add_filter( 'wpseo_canonical', array( $this, 'filter_external_canonical' ), 20 );

			add_filter( 'rank_math/frontend/title', fn( mixed $v ): mixed => $this->filter_seo_field( 'rank_math_title', $v ), 20 );
			add_filter( 'rank_math/frontend/description', fn( mixed $v ): mixed => $this->filter_seo_field( 'rank_math_description', $v ), 20 );
			add_filter( 'rank_math/opengraph/facebook/og_locale', fn(): string => Router::locale_to_og_locale( $this->router->get_current_locale() ), 20 );
			add_filter( 'rank_math/frontend/canonical', array( $this, 'filter_external_canonical' ), 20 );

			add_filter( 'aioseo_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_aioseo_title', $v ), 20 );
			add_filter( 'aioseo_description', fn( mixed $v ): mixed => $this->filter_seo_field( '_aioseo_description', $v ), 20 );
			add_filter( 'aioseo_canonical_url', array( $this, 'filter_external_canonical' ), 20 );

			add_filter( 'document_title_parts', array( $this, 'filter_core_seo_title' ), 25 );
			add_action( 'wp_head', array( $this, 'output_core_meta_description' ), 6 );

			add_filter( 'post_link', array( $this, 'apply_translated_slug' ), 25, 2 );
			add_filter( 'page_link', array( $this, 'apply_translated_page_slug' ), 25, 2 );
			add_filter( 'post_type_link', array( $this, 'apply_translated_slug' ), 25, 2 );
		}
	}

	public function on_after_translate_post( \WP_Post $post, string $target_locale, bool $overwrite_manual ): void {
		$this->translate_post_seo( $post, $target_locale, $overwrite_manual );
	}

	/**
	 * Register dedicated async queue handlers for standalone URL Slugs and SEO Metadata bulk runs.
	 *
	 * @param QueueWorker $queue Queue worker instance.
	 * @return void
	 */
	public function register_queue_handlers( QueueWorker $queue ): void {
		$queue->register_handler(
			'slugs',
			function ( mixed $post_id, string $target_locale, array $options ): void {
				$this->translate_post_slug(
					(int) $post_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'seo',
			function ( mixed $post_id, string $target_locale, array $options ): void {
				$this->translate_post_seo_full(
					(int) $post_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);
	}

	/**
	 * Translate and store only the clean UTF-8 URL slug for a post/page/product/CPT.
	 *
	 * @param int    $post_id          Post ID.
	 * @param string $target_locale    Target locale.
	 * @param bool   $overwrite_manual Whether to overwrite locked manual edits.
	 * @return bool
	 */
	public function translate_post_slug( int $post_id, string $target_locale, bool $overwrite_manual = false ): bool {
		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) || '' === trim( (string) $post->post_name ) ) {
			return false;
		}

		$rows = $this->translations->get_for_object( 'post', $post_id, $target_locale );
		if ( ! $overwrite_manual && isset( $rows['slug'] ) ) {
			$existing = Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) );
			if ( 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ) || ( '' !== $existing && Settings::is_clean_unicode_slug( $existing ) ) ) {
				return true;
			}
		}

		$base_title = trim( (string) ( $rows['post_title']['translated_text'] ?? '' ) );
		if ( '' === $base_title ) {
			$src_label = '' !== trim( (string) $post->post_title )
				? (string) $post->post_title
				: str_replace( '-', ' ', rawurldecode( (string) $post->post_name ) );
			$batch     = $this->service->translate_plain_batch( array( 'slug_title' => $src_label ), $target_locale );
			$base_title = trim( (string) ( $batch['translations']['slug_title'] ?? $src_label ) );
		}

		$candidate = Settings::sanitize_unicode_slug( $base_title );
		if ( '' === $candidate || ! Settings::is_clean_unicode_slug( $candidate ) ) {
			$candidate = Settings::sanitize_unicode_slug( (string) $post->post_name );
		}
		if ( '' === $candidate ) {
			return false;
		}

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

		return true;
	}

	/**
	 * Translate all SEO Title, Meta Description, Focus Keyword, and OpenGraph fields
	 * (Yoast, Rank Math, AIOSEO, plus WordPress Core fallback) for a post/page/product/CPT.
	 *
	 * @param int    $post_id          Post ID.
	 * @param string $target_locale    Target locale.
	 * @param bool   $overwrite_manual Whether to overwrite locked manual edits.
	 * @return bool
	 */
	public function translate_post_seo_full( int $post_id, string $target_locale, bool $overwrite_manual = false ): bool {
		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return false;
		}

		$existing = $this->translations->get_for_object( 'seo', $post_id, $target_locale );
		if (
			! $overwrite_manual
			&& ( '' !== trim( (string) ( $existing['_mlbs_seo_title']['translated_text'] ?? '' ) )
				|| '' !== trim( (string) ( $existing['_yoast_wpseo_title']['translated_text'] ?? '' ) )
				|| '' !== trim( (string) ( $existing['rank_math_title']['translated_text'] ?? '' ) ) )
			&& ( '' !== trim( (string) ( $existing['_mlbs_meta_desc']['translated_text'] ?? '' ) )
				|| '' !== trim( (string) ( $existing['_yoast_wpseo_metadesc']['translated_text'] ?? '' ) )
				|| '' !== trim( (string) ( $existing['rank_math_description']['translated_text'] ?? '' ) ) )
		) {
			return true;
		}

		$source_locale = (string) $this->settings->get( 'source_locale', 'id_ID' );
		$src_title     = (string) ( get_post_meta( $post_id, '_yoast_wpseo_title', true )
			?: get_post_meta( $post_id, 'rank_math_title', true )
			?: get_post_meta( $post_id, '_aioseo_title', true )
			?: $post->post_title );
		$src_desc      = (string) ( get_post_meta( $post_id, '_yoast_wpseo_metadesc', true )
			?: get_post_meta( $post_id, 'rank_math_description', true )
			?: get_post_meta( $post_id, '_aioseo_description', true )
			?: ( '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 24, '' ) ) );
		$src_kw        = (string) ( get_post_meta( $post_id, '_yoast_wpseo_focuskw', true )
			?: get_post_meta( $post_id, 'rank_math_focus_keyword', true )
			?: '' );

		$batch_in = array();
		if ( '' !== trim( $src_title ) ) {
			$batch_in['seo_title'] = $src_title;
		}
		if ( '' !== trim( $src_desc ) ) {
			$batch_in['meta_description'] = $src_desc;
		}
		if ( '' !== trim( $src_kw ) ) {
			$batch_in['focus_keyword'] = $src_kw;
		}

		if ( ! empty( $batch_in ) ) {
			$res      = $this->service->translate_plain_batch( $batch_in, $target_locale );
			$tr_map   = $res['translations'] ?? array();
			$provider = (string) ( $res['provider'] ?? 'ai' );
			$writes   = array(
				array(
					'keys' => array( '_mlbs_seo_title', '_yoast_wpseo_title', 'rank_math_title', '_aioseo_title' ),
					'src'  => $src_title,
					'val'  => sanitize_text_field( (string) ( $tr_map['seo_title'] ?? '' ) ),
				),
				array(
					'keys' => array( '_mlbs_meta_desc', '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description' ),
					'src'  => $src_desc,
					'val'  => sanitize_textarea_field( (string) ( $tr_map['meta_description'] ?? '' ) ),
				),
				array(
					'keys' => array( '_mlbs_focus_kw', '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ),
					'src'  => $src_kw,
					'val'  => sanitize_text_field( (string) ( $tr_map['focus_keyword'] ?? '' ) ),
				),
			);

			foreach ( $writes as $w ) {
				if ( '' === trim( $w['val'] ) ) {
					continue;
				}
				foreach ( $w['keys'] as $fk ) {
					$this->translations->upsert(
						array(
							'object_type'     => 'seo',
							'object_id'       => $post_id,
							'field_key'       => $fk,
							'source_locale'   => $source_locale,
							'target_locale'   => $target_locale,
							'source_text'     => '' !== trim( $w['src'] ) ? $w['src'] : $w['val'],
							'translated_text' => $w['val'],
							'status'          => 'published',
							'is_manual'       => 0,
							'provider'        => $provider,
						),
						$overwrite_manual
					);
				}
			}
		}

		// Also translate any dedicated OpenGraph / social title & description keys if present.
		foreach ( array( '_yoast_wpseo_opengraph-title', '_yoast_wpseo_opengraph-description', 'rank_math_facebook_title', 'rank_math_facebook_description' ) as $og_key ) {
			$og_val = (string) get_post_meta( $post_id, $og_key, true );
			if ( '' !== trim( $og_val ) ) {
				$this->service->translate_field( $og_val, $target_locale, 'seo', $post_id, $og_key, $overwrite_manual, true );
			}
		}

		return true;
	}

	/**
	 * Translate all present SEO meta fields and generate a translated URL slug for a post.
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

	public function apply_translated_slug( mixed $permalink, mixed $post ): string {
		$url = (string) ( $permalink ?? '' );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return $url;
		}
		return $this->replace_slug_in_url( $url, (int) $post->ID, (string) $post->post_name );
	}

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
		// Fallback to unified MultiBasa SEO title / meta description if edited in MultiBasa SEO tab.
		if ( str_contains( $meta_key, 'title' ) && ! empty( $rows['_mlbs_seo_title']['translated_text'] ) ) {
			return (string) $rows['_mlbs_seo_title']['translated_text'];
		}
		if ( ( str_contains( $meta_key, 'desc' ) || str_contains( $meta_key, 'metadesc' ) ) && ! empty( $rows['_mlbs_meta_desc']['translated_text'] ) ) {
			return (string) $rows['_mlbs_meta_desc']['translated_text'];
		}
		return $current_val;
	}

	/**
	 * Apply translated MultiBasa SEO Title on WordPress Core `<title>` when no third-party SEO plugin overrides it.
	 *
	 * @param mixed $parts Document title parts array.
	 * @return mixed
	 */
	public function filter_core_seo_title( mixed $parts ): mixed {
		if ( ! is_array( $parts ) || ! is_singular() || ! $this->router->is_secondary_language() ) {
			return $parts;
		}
		$post_id = (int) get_queried_object_id();
		if ( $post_id <= 0 ) {
			return $parts;
		}
		$rows = $this->translations->get_for_object( 'seo', $post_id, $this->router->get_current_locale() );
		if ( ! empty( $rows['_mlbs_seo_title']['translated_text'] ) ) {
			$parts['title'] = (string) $rows['_mlbs_seo_title']['translated_text'];
		}
		return $parts;
	}

	/**
	 * Output translated `<meta name="description">` on secondary languages when no external SEO plugin manages it.
	 */
	public function output_core_meta_description(): void {
		if ( ! is_singular() || ! $this->router->is_secondary_language() ) {
			return;
		}
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
			return;
		}
		$post_id = (int) get_queried_object_id();
		if ( $post_id <= 0 ) {
			return;
		}
		$rows = $this->translations->get_for_object( 'seo', $post_id, $this->router->get_current_locale() );
		$desc = trim( (string) ( $rows['_mlbs_meta_desc']['translated_text'] ?? '' ) );
		if ( '' !== $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n";
		}
	}

	private function replace_slug_in_url( string $url, int $post_id, string $orig_slug ): string {
		$locale = $this->router->get_current_locale();
		if ( '' === $orig_slug || empty( $this->settings->get( 'auto_translate_slugs', true ) ) ) {
			return $url;
		}
		$rows = $this->translations->get_for_object( 'post', $post_id, $locale );
		$slug = Settings::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) );
		if ( '' === $slug || $slug === rawurldecode( $orig_slug ) || ! Settings::is_clean_unicode_slug( $slug ) ) {
			return $url;
		}
		$wire_slug = rawurlencode( $slug );
		$pattern   = '#/' . preg_quote( $orig_slug, '#' ) . '(?=/|$|\?|\#)#';
		$updated   = preg_replace( $pattern, '/' . $wire_slug, $url, 1 );
		return is_string( $updated ) ? $updated : $url;
	}
}
