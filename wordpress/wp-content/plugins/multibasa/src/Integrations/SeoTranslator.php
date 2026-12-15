<?php
/**
 * Multilingual SEO Metadata (Yoast SEO, Rank Math, AIOSEO, SEOPress & WP Core),
 * Translated URL Slugs, and Multilingual XML Sitemaps.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\Router;
use MultiBasa\Frontend\SlugRouter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SeoTranslator {

	private Settings $settings;
	private TranslationRepo $translations;
	private TranslationService $service;
	private Router $router;
	private SlugRouter $slug_router;

	/**
	 * Google SERP best-practice character limits for SEO titles and meta descriptions.
	 */
	public const SEO_TITLE_MAX_CHARS = 65;
	public const SEO_DESC_MAX_CHARS  = 160;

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
		'_yoast_wpseo_twitter-title',
		'_yoast_wpseo_twitter-description',
		'rank_math_title',
		'rank_math_description',
		'rank_math_focus_keyword',
		'rank_math_facebook_title',
		'rank_math_facebook_description',
		'rank_math_twitter_title',
		'rank_math_twitter_description',
		'_aioseo_title',
		'_aioseo_description',
		'_seopress_titles_title',
		'_seopress_titles_desc',
		'_mlbs_seo_title',
		'_mlbs_meta_desc',
		'_mlbs_focus_kw',
	);

	public function __construct(
		Settings $settings,
		TranslationRepo $translations,
		TranslationService $service,
		Router $router,
		?SlugRouter $slug_router = null
	) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->service      = $service;
		$this->router       = $router;
		$this->slug_router  = $slug_router ?? new SlugRouter( $settings, $translations, $router );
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

		$prefix_default = ! empty( $this->settings->get( 'prefix_default_locale', false ) );
		if ( ! is_admin() && ( $this->router->is_secondary_language() || $prefix_default ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO canonical filter.
			add_filter( 'wpseo_canonical', array( $this, 'filter_external_canonical' ), 20 );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Rank Math canonical filter.
			add_filter( 'rank_math/frontend/canonical', array( $this, 'filter_external_canonical' ), 20 );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official AIOSEO canonical filter.
			add_filter( 'aioseo_canonical_url', array( $this, 'filter_external_canonical' ), 20 );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official SEOPress canonical filter.
			add_filter( 'seopress_titles_canonical', array( $this, 'filter_external_canonical' ), 20 );
		}

		if ( $this->router->is_secondary_language() && ! is_admin() ) {
			add_filter( 'wpseo_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_title', $v ), 20 );
			add_filter( 'wpseo_metadesc', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_metadesc', $v ), 20 );
			add_filter( 'wpseo_opengraph_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_opengraph-title', $v ), 20 );
			add_filter( 'wpseo_opengraph_desc', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_opengraph-description', $v ), 20 );
			add_filter( 'wpseo_twitter_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_twitter-title', $v ), 20 );
			add_filter( 'wpseo_twitter_description', fn( mixed $v ): mixed => $this->filter_seo_field( '_yoast_wpseo_twitter-description', $v ), 20 );
			add_filter( 'wpseo_locale', fn(): string => Router::locale_to_og_locale( $this->router->get_current_locale() ), 20 );

			add_filter( 'rank_math/frontend/title', fn( mixed $v ): mixed => $this->filter_seo_field( 'rank_math_title', $v ), 20 );
			add_filter( 'rank_math/frontend/description', fn( mixed $v ): mixed => $this->filter_seo_field( 'rank_math_description', $v ), 20 );
			add_filter( 'rank_math/opengraph/facebook/og_locale', fn(): string => Router::locale_to_og_locale( $this->router->get_current_locale() ), 20 );
			add_filter( 'rank_math/opengraph/twitter/title', fn( mixed $v ): mixed => $this->filter_seo_field( 'rank_math_twitter_title', $v ), 20 );
			add_filter( 'rank_math/opengraph/twitter/description', fn( mixed $v ): mixed => $this->filter_seo_field( 'rank_math_twitter_description', $v ), 20 );

			add_filter( 'aioseo_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_aioseo_title', $v ), 20 );
			add_filter( 'aioseo_description', fn( mixed $v ): mixed => $this->filter_seo_field( '_aioseo_description', $v ), 20 );

			add_filter( 'seopress_titles_title', fn( mixed $v ): mixed => $this->filter_seo_field( '_seopress_titles_title', $v ), 20 );
			add_filter( 'seopress_titles_desc', fn( mixed $v ): mixed => $this->filter_seo_field( '_seopress_titles_desc', $v ), 20 );

			add_filter( 'document_title_parts', array( $this, 'filter_core_seo_title' ), 25 );
			add_action( 'wp_head', array( $this, 'output_core_meta_description' ), 6 );

			add_filter( 'post_link', array( $this, 'apply_translated_slug' ), 25, 2 );
			add_filter( 'page_link', array( $this, 'apply_translated_page_slug' ), 25, 2 );
			add_filter( 'post_type_link', array( $this, 'apply_translated_slug' ), 25, 2 );
		}
	}

	/**
	 * Optional per-request flags allowing `/translate/post` callers to suppress automatic SEO or slug pass.
	 *
	 * @var bool
	 */
	private bool $suppress_post_seo_hook = false;

	/**
	 * @var bool
	 */
	private bool $suppress_post_slug_hook = false;

	/**
	 * Temporarily suppress automatic SEO or slug translation inside `mlbs_after_translate_post`.
	 */
	public function set_post_hook_suppression( bool $suppress_seo, bool $suppress_slug ): void {
		$this->suppress_post_seo_hook  = $suppress_seo;
		$this->suppress_post_slug_hook = $suppress_slug;
	}

	public function on_after_translate_post( \WP_Post $post, string $target_locale, bool $overwrite_manual ): void {
		$post_id = (int) $post->ID;
		if ( ! $this->suppress_post_slug_hook && ! empty( $this->settings->get( 'auto_translate_slugs', true ) ) ) {
			$this->translate_post_slug( $post_id, $target_locale, $overwrite_manual );
		}
		if ( ! $this->suppress_post_seo_hook && ! empty( $this->settings->get( 'enable_seo', true ) ) ) {
			$this->translate_post_seo_full( $post_id, $target_locale, $overwrite_manual );
		}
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
		if ( ! ( $post instanceof \WP_Post ) || '' === trim( (string) $post->post_name ) || $this->router->is_post_excluded( $post_id ) ) {
			return false;
		}

		$rows      = $this->translations->get_for_object( 'post', $post_id, $target_locale );
		$slug_hash = $this->translations->hash_text( (string) $post->post_name );
		if ( ! $overwrite_manual && isset( $rows['slug'] ) ) {
			$existing = SlugRouter::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) );
			$same_src = (string) ( $rows['slug']['source_hash'] ?? '' ) === $slug_hash;
			if ( 1 === (int) ( $rows['slug']['is_manual'] ?? 0 ) || ( $same_src && '' !== $existing && SlugRouter::is_clean_unicode_slug( $existing ) ) ) {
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

		$candidate = SlugRouter::sanitize_unicode_slug( $base_title );
		if ( '' === $candidate || ! SlugRouter::is_clean_unicode_slug( $candidate ) ) {
			$candidate = SlugRouter::sanitize_unicode_slug( (string) $post->post_name );
		}
		if ( '' === $candidate ) {
			return false;
		}

		$collision = $this->slug_router->find_object_by_slug( $candidate, $target_locale, 'post' );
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
		if ( ! ( $post instanceof \WP_Post ) || $this->router->is_post_excluded( $post_id ) ) {
			return false;
		}

		$source_locale = (string) $this->settings->get( 'source_locale', 'id_ID' );
		$raw_title     = (string) ( get_post_meta( $post_id, '_yoast_wpseo_title', true )
			?: get_post_meta( $post_id, 'rank_math_title', true )
			?: get_post_meta( $post_id, '_aioseo_title', true )
			?: get_post_meta( $post_id, '_seopress_titles_title', true )
			?: '' );
		$src_title     = self::resolve_seo_source_title( $raw_title, (string) $post->post_title );

		$raw_desc = (string) ( get_post_meta( $post_id, '_yoast_wpseo_metadesc', true )
			?: get_post_meta( $post_id, 'rank_math_description', true )
			?: get_post_meta( $post_id, '_aioseo_description', true )
			?: get_post_meta( $post_id, '_seopress_titles_desc', true )
			?: ( '' !== trim( (string) $post->post_excerpt )
				? $post->post_excerpt
				: wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 28, '' ) ) );
		$src_desc = self::trim_seo_length( html_entity_decode( wp_strip_all_tags( strip_shortcodes( $raw_desc ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), self::SEO_DESC_MAX_CHARS );

		$src_kw = trim(
			(string) ( get_post_meta( $post_id, '_yoast_wpseo_focuskw', true )
				?: get_post_meta( $post_id, 'rank_math_focus_keyword', true )
				?: '' )
		);

		$existing    = $this->translations->get_for_object( 'seo', $post_id, $target_locale );
		$title_keys  = array( '_mlbs_seo_title', '_yoast_wpseo_title', 'rank_math_title', '_aioseo_title', '_seopress_titles_title' );
		$desc_keys   = array( '_mlbs_meta_desc', '_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description', '_seopress_titles_desc' );
		$kw_keys     = array( '_mlbs_focus_kw', '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' );
		$need_title  = '' !== trim( $src_title ) && ( $overwrite_manual || ! $this->is_seo_field_fresh( $existing, $title_keys, $src_title, $source_locale ) );
		$need_desc   = '' !== trim( $src_desc ) && ( $overwrite_manual || ! $this->is_seo_field_fresh( $existing, $desc_keys, $src_desc, $source_locale ) );
		$need_kw     = '' !== trim( $src_kw ) && ( $overwrite_manual || ! $this->is_seo_field_fresh( $existing, $kw_keys, $src_kw, $source_locale ) );

		$batch_in   = array();
		$var_tokens = array();
		if ( $need_title ) {
			$shielded_title        = self::shield_seo_template_vars( $src_title, $var_tokens );
			$batch_in['seo_title'] = $shielded_title;
		}
		if ( $need_desc ) {
			$shielded_desc                = self::shield_seo_template_vars( $src_desc, $var_tokens );
			$batch_in['meta_description'] = $shielded_desc;
		}
		if ( $need_kw ) {
			$batch_in['focus_keyword'] = $src_kw;
		}

		if ( ! empty( $batch_in ) ) {
			$res      = $this->service->translate_plain_batch( $batch_in, $target_locale );
			$tr_map   = $res['translations'] ?? array();
			$provider = (string) ( $res['provider'] ?? 'ai' );
			$writes   = array();

			if ( $need_title ) {
				$title_out = self::restore_seo_template_vars( (string) ( $tr_map['seo_title'] ?? '' ), $var_tokens );
				$title_out = self::trim_seo_length( sanitize_text_field( $title_out ), self::SEO_TITLE_MAX_CHARS );
				if ( '' !== $title_out ) {
					$writes[] = array(
						'keys' => $title_keys,
						'src'  => $src_title,
						'val'  => $title_out,
					);
				}
			}

			if ( $need_desc ) {
				$desc_out = self::restore_seo_template_vars( (string) ( $tr_map['meta_description'] ?? '' ), $var_tokens );
				$desc_out = self::trim_seo_length( sanitize_textarea_field( $desc_out ), self::SEO_DESC_MAX_CHARS );
				if ( '' !== $desc_out ) {
					$writes[] = array(
						'keys' => $desc_keys,
						'src'  => $src_desc,
						'val'  => $desc_out,
					);
				}
			}

			if ( $need_kw ) {
				$kw_out = sanitize_text_field( (string) ( $tr_map['focus_keyword'] ?? '' ) );
				if ( '' !== trim( $kw_out ) ) {
					$writes[] = array(
						'keys' => $kw_keys,
						'src'  => $src_kw,
						'val'  => $kw_out,
					);
				}
			}

			foreach ( $writes as $w ) {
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

		// Also translate any dedicated OpenGraph / Twitter social title & description keys if present.
		$social_keys = array(
			'_yoast_wpseo_opengraph-title',
			'_yoast_wpseo_opengraph-description',
			'_yoast_wpseo_twitter-title',
			'_yoast_wpseo_twitter-description',
			'rank_math_facebook_title',
			'rank_math_facebook_description',
			'rank_math_twitter_title',
			'rank_math_twitter_description',
		);
		foreach ( $social_keys as $social_key ) {
			$social_val = (string) get_post_meta( $post_id, $social_key, true );
			if ( '' !== trim( $social_val ) ) {
				$this->service->translate_field( $social_val, $target_locale, 'seo', $post_id, $social_key, $overwrite_manual, true );
			}
		}

		return true;
	}

	/**
	 * Determine whether an SEO field already has a valid, up-to-date translation matching current source hash.
	 *
	 * @param array<string, array<string, mixed>> $existing      Stored SEO rows keyed by field_key.
	 * @param array<int, string>                  $keys          Candidate field keys to inspect.
	 * @param string                              $source_text   Current source string.
	 * @param string                              $source_locale Active source WP locale.
	 * @return bool
	 */
	private function is_seo_field_fresh( array $existing, array $keys, string $source_text, string $source_locale ): bool {
		$src_hash = $this->translations->hash_text( $source_text );

		foreach ( $keys as $fk ) {
			if ( empty( $existing[ $fk ] ) || ! is_array( $existing[ $fk ] ) ) {
				continue;
			}
			$row = $existing[ $fk ];
			$tr  = trim( (string) ( $row['translated_text'] ?? '' ) );
			if ( '' === $tr ) {
				continue;
			}
			if ( 1 === (int) ( $row['is_manual'] ?? 0 ) ) {
				return true;
			}
			if (
				(string) ( $row['source_hash'] ?? '' ) === $src_hash
				&& (string) ( $row['source_locale'] ?? '' ) === $source_locale
				&& $tr !== trim( $source_text )
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Resolve SEO source title cleanly, falling back to `$post_title` when SEO plugin meta holds only template variables.
	 *
	 * @param string $raw_title  Raw SEO plugin title meta value.
	 * @param string $post_title Native WordPress post title.
	 * @return string
	 */
	public static function resolve_seo_source_title( string $raw_title, string $post_title ): string {
		$trimmed = trim( $raw_title );
		if ( '' !== $trimmed ) {
			$stripped = preg_replace( '/%%[a-zA-Z0-9_:-]+%%|%[a-zA-Z][a-zA-Z0-9_:-]*%/', '', $trimmed );
			$stripped = trim( (string) preg_replace( '/[\s\-|–—\/:·]+/u', '', (string) $stripped ) );
			if ( '' !== $stripped ) {
				return $trimmed;
			}
		}

		return trim( $post_title );
	}

	/**
	 * Shield embedded Yoast/Rank Math template placeholders (e.g., `%%sitename%%`, `%sep%`) before AI calls.
	 *
	 * @param string                $text   Source text.
	 * @param array<string, string> $tokens Accumulated placeholder token map.
	 * @return string
	 */
	public static function shield_seo_template_vars( string $text, array &$tokens ): string {
		$pattern = '/%%[a-zA-Z0-9_:-]+%%|%[a-zA-Z][a-zA-Z0-9_:-]*%/';
		$out     = preg_replace_callback(
			$pattern,
			static function ( array $m ) use ( &$tokens ): string {
				$key            = '[[MLBS_SEOVAR_' . count( $tokens ) . ']]';
				$tokens[ $key ] = $m[0];
				return $key;
			},
			$text
		);

		return is_string( $out ) ? $out : $text;
	}

	/**
	 * Restore shielded Yoast/Rank Math template placeholders after AI translation.
	 *
	 * @param string                $text   Translated text.
	 * @param array<string, string> $tokens Placeholder token map.
	 * @return string
	 */
	public static function restore_seo_template_vars( string $text, array $tokens ): string {
		if ( empty( $tokens ) ) {
			return $text;
		}
		foreach ( $tokens as $placeholder => $original ) {
			if ( preg_match( '/MLBS_SEOVAR_(\d+)/', $placeholder, $m ) ) {
				$idx   = $m[1];
				$regex = '/\[\s*\[\s*MLBS_SEOVAR_' . $idx . '\s*\]\s*\]/';
				$rep   = preg_replace_callback( $regex, static fn(): string => $original, $text );
				if ( is_string( $rep ) ) {
					$text = $rep;
				}
			}
			$text = str_replace( $placeholder, $original, $text );
		}

		return $text;
	}

	/**
	 * Trim SEO titles and meta descriptions cleanly at a UTF-8 word boundary within `$max_chars`.
	 *
	 * @param string $text      Input SEO text.
	 * @param int    $max_chars Maximum character length (e.g., 65 for title, 160 for meta description).
	 * @return string
	 */
	public static function trim_seo_length( string $text, int $max_chars ): string {
		$clean = trim( (string) ( preg_replace( '/\s+/u', ' ', $text ) ?? $text ) );
		if ( '' === $clean || $max_chars <= 0 ) {
			return $clean;
		}

		$len = function_exists( 'mb_strlen' ) ? mb_strlen( $clean, 'UTF-8' ) : strlen( $clean );
		if ( $len <= $max_chars ) {
			return $clean;
		}

		$slice = function_exists( 'mb_substr' ) ? mb_substr( $clean, 0, $max_chars, 'UTF-8' ) : substr( $clean, 0, $max_chars );
		$word  = preg_replace( '/\s+\S*$/u', '', $slice );
		if ( is_string( $word ) && '' !== trim( $word ) ) {
			$w_len = function_exists( 'mb_strlen' ) ? mb_strlen( trim( $word ), 'UTF-8' ) : strlen( trim( $word ) );
			if ( $w_len >= (int) floor( $max_chars * 0.6 ) ) {
				return rtrim( trim( $word ), " \t\n\r\0\x0B,;:" );
			}
		}

		return rtrim( trim( $slice ), " \t\n\r\0\x0B,;:" );
	}

	/**
	 * Translate all present SEO meta fields (plus Core fallback) and generate a translated URL slug for a post.
	 */
	public function translate_post_seo( \WP_Post $post, string $target_locale, bool $overwrite_manual = false ): void {
		$post_id = (int) $post->ID;

		if ( ! empty( $this->settings->get( 'auto_translate_slugs', true ) ) ) {
			$this->translate_post_slug( $post_id, $target_locale, $overwrite_manual );
		}

		$this->translate_post_seo_full( $post_id, $target_locale, $overwrite_manual );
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
		$prefix_default = ! empty( $this->settings->get( 'prefix_default_locale', false ) );
		if ( ! is_string( $canonical ) || '' === trim( $canonical ) || ( ! $this->router->is_secondary_language() && ! $prefix_default ) ) {
			return $canonical;
		}
		if ( str_ends_with( strtolower( (string) ( wp_parse_url( $canonical, PHP_URL_PATH ) ?? '' ) ), '.xml' ) ) {
			return $canonical;
		}
		return Router::strip_tracking_params(
			$this->router->localize_internal_url( $canonical, $this->router->get_current_locale() )
		);
	}

	private function filter_seo_field( string $meta_key, mixed $current_val ): mixed {
		if (
			function_exists( 'is_singular' ) &&
			! is_singular() &&
			! ( function_exists( 'get_queried_object' ) && get_queried_object() instanceof \WP_Post )
		) {
			return $current_val;
		}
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
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
			return;
		}
		$post_id = (int) get_queried_object_id();
		if ( $post_id <= 0 ) {
			return;
		}
		$rows = $this->translations->get_for_object( 'seo', $post_id, $this->router->get_current_locale() );
		$desc = self::trim_seo_length( trim( (string) ( $rows['_mlbs_meta_desc']['translated_text'] ?? '' ) ), self::SEO_DESC_MAX_CHARS );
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
		$slug = SlugRouter::sanitize_unicode_slug( (string) ( $rows['slug']['translated_text'] ?? '' ) );
		if ( '' === $slug || $slug === rawurldecode( $orig_slug ) || ! SlugRouter::is_clean_unicode_slug( $slug ) ) {
			return $url;
		}
		return SlugRouter::replace_slug_segment_in_url( $url, $orig_slug, $slug );
	}
}
