<?php
/**
 * Unified Multilingual XML Sitemap Engine supporting WordPress Core, Yoast SEO,
 * Rank Math SEO, All in One SEO (AIOSEO), and SEOPress.
 *
 * Strategy:
 * - Yoast SEO & Rank Math SEO: Expands native post/page/product/CPT/taxonomy/author sitemaps
 *   inline with every active target language URL (including translated UTF-8 slugs) plus
 *   reciprocal `<xhtml:link rel="alternate" hreflang="..."/>` + `x-default`, strips plugin flag
 *   SVGs from `<image:image>`, and caps per-file entries safely below Google's 50,000 URL limit.
 * - WordPress Core (`/wp-sitemap.xml`): Registers `MultilingualSitemapProvider` child sitemaps
 *   per language + aligns default-language `<loc>` when `prefix_default_locale` is enabled.
 * - All in One SEO (`/sitemap.xml`) & SEOPress (`/sitemaps.xml`): Registers per-language index
 *   entries, injects `<xhtml:link>` alternates, and serves `/multibasa-{code}-sitemap{n}.xml`
 *   directly on `parse_request` priority `1` (zero 404s, zero manual Permalink flush needed).
 *
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

namespace MultiBasa\Frontend;

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MultilingualSitemapEngine {

	public const SITEMAP_PREFIX = 'multibasa-';

	private Settings $settings;
	private TranslationRepo $translations;
	private Router $router;

	/**
	 * Request-scoped map of `<loc>` URL -> hreflang alternate map for XML enrichment.
	 *
	 * @var array<string, array<string, string>>
	 */
	private array $alternates_by_loc = array();

	/**
	 * Request-scoped map of `<loc>` URL -> source object metadata captured from Yoast/Rank Math entry filters.
	 *
	 * @var array<string, array{type: string, object: mixed}>
	 */
	private array $entry_context_by_loc = array();

	/**
	 * Request-scoped cache for optional AIOSEO v4 DB table existence checks.
	 *
	 * @var array<string, bool>
	 */
	private array $table_exists_cache = array();

	/**
	 * Track Rank Math dynamic sitemap types that already received `{type}_urlset` namespace hook.
	 *
	 * @var array<string, bool>
	 */
	private array $rankmath_urlset_hooked = array();

	public function __construct( Settings $settings, TranslationRepo $translations, Router $router ) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->router       = $router;
	}

	/**
	 * Register sitemap hooks across WordPress Core, Yoast SEO, Rank Math SEO, AIOSEO, and SEOPress.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		if ( empty( $this->settings->get( 'enable_seo', true ) ) ) {
			return;
		}

		// 1. WordPress Core XML Sitemaps (/wp-sitemap.xml -> /wp-sitemap-multibasa-{lang}-1.xml).
		if ( did_action( 'wp_sitemaps_init' ) ) {
			$this->register_core_provider();
		} else {
			add_action( 'wp_sitemaps_init', array( $this, 'on_wp_sitemaps_init' ), 10, 1 );
		}
		// Align default-language Core sitemap `<loc>` when `prefix_default_locale` is active.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress sitemap filter.
		add_filter( 'wp_sitemaps_posts_entry', array( $this, 'filter_core_default_entry' ), 20, 3 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress sitemap filter.
		add_filter( 'wp_sitemaps_posts_show_on_front_entry', array( $this, 'filter_core_default_front_entry' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress sitemap filter.
		add_filter( 'wp_sitemaps_taxonomies_entry', array( $this, 'filter_core_default_term_entry' ), 20, 3 );

		// 2. Yoast SEO XML Sitemaps: inline multilingual expansion inside native post/page/product/taxonomy sitemaps.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO sitemap urlset hook.
		add_filter( 'wpseo_sitemap_urlset', array( $this, 'inject_xhtml_namespace' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO sitemap entry hook.
		add_filter( 'wpseo_sitemap_entry', array( $this, 'capture_sitemap_entry_context' ), 20, 3 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO sitemap url hook.
		add_filter( 'wpseo_sitemap_url', array( $this, 'expand_url_xml_with_languages' ), 20, 2 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO sitemap pagination cap hook.
		add_filter( 'wpseo_sitemap_entries_per_page', array( $this, 'cap_entries_per_page_for_languages' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO post image filter.
		add_filter( 'wpseo_sitemap_urlimages', array( $this, 'strip_flag_images_from_sitemap' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO term image filter.
		add_filter( 'wpseo_sitemap_urlimages_term', array( $this, 'strip_flag_images_from_sitemap' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO front-page image filter.
		add_filter( 'wpseo_sitemap_urlimages_front_page', array( $this, 'strip_flag_images_from_sitemap' ), 20, 1 );

		// 3. Rank Math SEO XML Sitemaps: verified upstream hooks (`rank_math/sitemap/build_type`, `{type}_urlset`, `entry`, `url`, `urlimages`).
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Rank Math sitemap build_type action.
		add_action( 'rank_math/sitemap/build_type', array( $this, 'on_rankmath_build_type' ), 5, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Rank Math sitemap entry hook.
		add_filter( 'rank_math/sitemap/entry', array( $this, 'capture_sitemap_entry_context' ), 20, 3 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Rank Math sitemap url hook.
		add_filter( 'rank_math/sitemap/url', array( $this, 'expand_url_xml_with_languages' ), 20, 2 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Rank Math sitemap max entries hook.
		add_filter( 'rank_math/sitemap/max_entries', array( $this, 'cap_entries_per_page_for_languages' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Rank Math sitemap image hook.
		add_filter( 'rank_math/sitemap/urlimages', array( $this, 'strip_flag_images_from_sitemap' ), 20, 1 );

		// 4. All in One SEO (/sitemap.xml) & SEOPress (/sitemaps.xml) index + hreflang hooks + early parse_request renderer.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official AIOSEO sitemap index hook.
		add_filter( 'aioseo_sitemap_indexes', array( $this, 'filter_aioseo_sitemap_indexes' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official AIOSEO post sitemap entry hook.
		add_filter( 'aioseo_sitemap_post', array( $this, 'filter_aioseo_post_entry' ), 20, 2 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official AIOSEO term sitemap entry hook.
		add_filter( 'aioseo_sitemap_term', array( $this, 'filter_aioseo_term_entry' ), 20, 2 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official SEOPress sitemap index hook.
		add_filter( 'seopress_sitemaps_xml_index', array( $this, 'filter_seopress_sitemap_index' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official SEOPress sitemap urlset hook.
		add_filter( 'seopress_sitemaps_urlset', array( $this, 'inject_xhtml_namespace' ), 20, 1 );

		add_filter( 'query_vars', array( $this, 'register_standalone_query_vars' ), 20, 1 );
		add_action( 'init', array( $this, 'register_standalone_rewrite_rules' ), 20 );
		// Intercept `/multibasa-{code}-sitemap{n}.xml` BEFORE AIOSEO's `parse_request` (priority 10) and without requiring manual Permalink flush.
		add_action( 'parse_request', array( $this, 'maybe_intercept_standalone_sitemap_request' ), 1 );
		add_action( 'template_redirect', array( $this, 'maybe_render_standalone_sitemap' ), 1 );
	}

	/**
	 * Register Core WP sitemap provider on `wp_sitemaps_init`.
	 *
	 * @param mixed $sitemaps WP_Sitemaps instance.
	 * @return void
	 */
	public function on_wp_sitemaps_init( mixed $sitemaps ): void {
		if ( ! class_exists( '\WP_Sitemaps_Provider' ) ) {
			return;
		}
		if ( is_object( $sitemaps ) && isset( $sitemaps->registry ) && method_exists( $sitemaps->registry, 'add_provider' ) ) {
			$sitemaps->registry->add_provider(
				'multibasa',
				new MultilingualSitemapProvider( $this->settings, $this->translations, $this->router, $this )
			);
		}
	}

	/**
	 * Fallback registration when `wp_sitemaps_init` already fired.
	 *
	 * @return void
	 */
	private function register_core_provider(): void {
		if ( ! function_exists( 'wp_register_sitemap_provider' ) || ! class_exists( '\WP_Sitemaps_Provider' ) ) {
			return;
		}
		wp_register_sitemap_provider(
			'multibasa',
			new MultilingualSitemapProvider( $this->settings, $this->translations, $this->router, $this )
		);
	}

	/**
	 * Align default-language WordPress Core post sitemap `<loc>` when `prefix_default_locale` is enabled.
	 *
	 * @param mixed $entry     Core sitemap entry array.
	 * @param mixed $post      Post object.
	 * @param mixed $post_type Post type slug.
	 * @return mixed
	 */
	public function filter_core_default_entry( mixed $entry, mixed $post = null, mixed $post_type = '' ): mixed {
		unset( $post_type );
		if ( ! is_array( $entry ) || empty( $entry['loc'] ) || empty( $this->settings->get( 'prefix_default_locale', false ) ) ) {
			return $entry;
		}
		$default = $this->router->get_default_locale();
		$raw_loc = (string) $entry['loc'];
		if ( $post instanceof \WP_Post ) {
			$entry['loc'] = $this->router->get_post_url_for_locale( $post, $default, $raw_loc );
		} else {
			$entry['loc'] = $this->router->get_url_for_locale( $raw_loc, $default, $this->raw_home_url_with_slash() );
		}
		return $entry;
	}

	/**
	 * Align default-language WordPress Core front-page sitemap `<loc>` when `prefix_default_locale` is enabled.
	 *
	 * @param mixed $entry Front-page sitemap entry array.
	 * @return mixed
	 */
	public function filter_core_default_front_entry( mixed $entry ): mixed {
		if ( ! is_array( $entry ) || empty( $entry['loc'] ) || empty( $this->settings->get( 'prefix_default_locale', false ) ) ) {
			return $entry;
		}
		$entry['loc'] = $this->router->get_url_for_locale(
			(string) $entry['loc'],
			$this->router->get_default_locale(),
			$this->raw_home_url_with_slash()
		);
		return $entry;
	}

	/**
	 * Align default-language WordPress Core taxonomy sitemap `<loc>` when `prefix_default_locale` is enabled.
	 *
	 * @param mixed $entry    Term sitemap entry array.
	 * @param mixed $term     Term object or ID.
	 * @param mixed $taxonomy Taxonomy slug.
	 * @return mixed
	 */
	public function filter_core_default_term_entry( mixed $entry, mixed $term = null, mixed $taxonomy = '' ): mixed {
		unset( $term, $taxonomy );
		if ( ! is_array( $entry ) || empty( $entry['loc'] ) || empty( $this->settings->get( 'prefix_default_locale', false ) ) ) {
			return $entry;
		}
		$entry['loc'] = $this->router->get_url_for_locale(
			(string) $entry['loc'],
			$this->router->get_default_locale(),
			$this->raw_home_url_with_slash()
		);
		return $entry;
	}

	/**
	 * Dynamically bind `rank_math/sitemap/{$type}_urlset` right before Rank Math builds any sitemap type.
	 *
	 * @param mixed $type Sitemap type slug (e.g., `post`, `page`, `product`, `category`).
	 * @return void
	 */
	public function on_rankmath_build_type( mixed $type ): void {
		$clean = sanitize_key( (string) ( $type ?? '' ) );
		if ( '' === $clean || isset( $this->rankmath_urlset_hooked[ $clean ] ) ) {
			return;
		}
		$this->rankmath_urlset_hooked[ $clean ] = true;
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official dynamic Rank Math sitemap urlset hook.
		add_filter( 'rank_math/sitemap/' . $clean . '_urlset', array( $this, 'inject_xhtml_namespace' ), 20, 1 );
	}

	/**
	 * Append `xmlns:xhtml="http://www.w3.org/1999/xhtml"` to Yoast / Rank Math / SEOPress `<urlset>` tags.
	 *
	 * @param mixed $urlset Opening `<urlset ...>` string.
	 * @return mixed
	 */
	public function inject_xhtml_namespace( mixed $urlset ): mixed {
		if ( ! is_string( $urlset ) || '' === $urlset || str_contains( $urlset, 'xmlns:xhtml=' ) ) {
			return $urlset;
		}
		return preg_replace(
			'/<urlset\b/',
			'<urlset xmlns:xhtml="http://www.w3.org/1999/xhtml"',
			$urlset,
			1
		) ?? $urlset;
	}

	/**
	 * Capture source object metadata from `wpseo_sitemap_entry` and `rank_math/sitemap/entry`
	 * so `expand_url_xml_with_languages()` resolves translated UTF-8 post slugs and exclusions accurately.
	 *
	 * @param mixed $url    Sitemap URL array (`loc`, `mod`, `images`).
	 * @param mixed $type   Entry type (`post`, `term`, `user`, etc.).
	 * @param mixed $object Source object (`WP_Post`, `stdClass`, `WP_Term`, `WP_User`).
	 * @return mixed
	 */
	public function capture_sitemap_entry_context( mixed $url, mixed $type = '', mixed $object = null ): mixed {
		if ( ! is_array( $url ) || empty( $url['loc'] ) ) {
			return $url;
		}
		$loc = (string) $url['loc'];
		if ( count( $this->entry_context_by_loc ) >= 2500 ) {
			$this->entry_context_by_loc = array();
		}
		$this->entry_context_by_loc[ $loc ] = array(
			'type'   => is_string( $type ) ? $type : '',
			'object' => $object,
		);
		return $url;
	}

	/**
	 * Expand each default-language Yoast / Rank Math `<url>...</url>` block inline with:
	 * 1. Canonical `<loc>` (honoring `prefix_default_locale` when active),
	 * 2. Reciprocal `<xhtml:link rel="alternate" hreflang="..." href="..." />` + `x-default`,
	 * 3. Full localized `<url>...</url>` sibling entries for every active target language
	 *    (preserving `<lastmod>`, `<image:image>`, translated UTF-8 slugs, and identical `<xhtml:link>` tags).
	 *
	 * @param mixed $output Rendered `<url>...</url>` XML block.
	 * @param mixed $url    Source URL array passed by Yoast/Rank Math renderer.
	 * @return mixed
	 */
	public function expand_url_xml_with_languages( mixed $output, mixed $url ): mixed {
		if ( ! is_string( $output ) || '' === $output || ! is_array( $url ) || empty( $url['loc'] ) ) {
			return $output;
		}
		if ( str_contains( $output, 'xhtml:link' ) ) {
			return $output;
		}

		$targets = $this->get_target_languages();
		if ( empty( $targets ) ) {
			return $output;
		}

		$raw_loc = (string) $url['loc'];
		$ctx     = $this->entry_context_by_loc[ $raw_loc ] ?? null;
		$post    = $this->resolve_post_from_context( $ctx );

		// Respect per-post & path exclusions cleanly (keep original default entry untouched, emit no translated siblings).
		if ( null !== $post && $this->router->is_post_excluded( (int) $post->ID ) ) {
			return $output;
		}
		if ( $this->router->is_path_excluded( $raw_loc ) ) {
			return $output;
		}

		// If the incoming URL already belongs to a secondary language prefix (custom external entry),
		// annotate `<xhtml:link>` only without duplicating siblings.
		$raw_home     = $this->raw_home_url_with_slash();
		$is_secondary = $this->url_has_secondary_language_prefix( $raw_loc );

		if ( null !== $post ) {
			$alternates  = $this->build_alternates_for_post( $post, $raw_loc );
			$default_loc = $this->router->get_post_url_for_locale( $post, $this->router->get_default_locale(), $raw_loc );
		} else {
			$alternates  = $this->alternates_by_loc[ $raw_loc ] ?? $this->build_alternates_for_url( $raw_loc );
			$default_loc = $this->router->get_url_for_locale( $raw_loc, $this->router->get_default_locale(), $raw_home );
		}

		if ( empty( $alternates ) ) {
			return $output;
		}

		$links_xml = $this->format_xhtml_alternate_links( $alternates );
		if ( '' === $links_xml ) {
			return $output;
		}

		// Ensure default `<loc>` matches canonical default URL when `prefix_default_locale` is enabled.
		$base_block = $output;
		if ( ! $is_secondary && '' !== $default_loc && $default_loc !== $raw_loc ) {
			$safe_default = $this->escape_xml_text( $this->escape_xml_url( $default_loc ) );
			if ( '' !== $safe_default ) {
				$base_block = preg_replace( '/<loc>[\s\S]*?<\/loc>/i', '<loc>' . $safe_default . '</loc>', $base_block, 1 ) ?? $base_block;
			}
		}

		$annotated_base = $this->append_links_before_url_close( $base_block, $links_xml );
		if ( $is_secondary ) {
			return $annotated_base;
		}

		$seen_locs        = array( $default_loc => true );
		$secondary_blocks = '';

		foreach ( $targets as $target_locale ) {
			$localized_loc = null !== $post
				? $this->router->get_post_url_for_locale( $post, $target_locale, $raw_loc )
				: $this->router->get_url_for_locale( $raw_loc, $target_locale, $raw_home );

			if ( '' === $localized_loc || isset( $seen_locs[ $localized_loc ] ) ) {
				continue;
			}
			$seen_locs[ $localized_loc ] = true;

			$safe_loc = $this->escape_xml_text( $this->escape_xml_url( $localized_loc ) );
			if ( '' === $safe_loc ) {
				continue;
			}

			$cloned            = preg_replace( '/<loc>[\s\S]*?<\/loc>/i', '<loc>' . $safe_loc . '</loc>', $annotated_base, 1 ) ?? '';
			$secondary_blocks .= $cloned;
		}

		return $annotated_base . $secondary_blocks;
	}

	/**
	 * Backward-compatible alias for `expand_url_xml_with_languages()`.
	 *
	 * @param mixed $output Rendered `<url>...</url>` XML block.
	 * @param mixed $url    Source URL array.
	 * @return mixed
	 */
	public function inject_hreflang_into_url_xml( mixed $output, mixed $url ): mixed {
		return $this->expand_url_xml_with_languages( $output, $url );
	}

	/**
	 * Keep Yoast / Rank Math per-file entry limits safely below Google's 50,000 URL cap
	 * after multiplying each default URL by the total active language count.
	 *
	 * @param mixed $max_entries Default entries per sitemap page.
	 * @return mixed
	 */
	public function cap_entries_per_page_for_languages( mixed $max_entries ): mixed {
		if ( ! is_numeric( $max_entries ) ) {
			return $max_entries;
		}
		$current    = max( 1, (int) $max_entries );
		$lang_count = max( 1, count( $this->router->get_active_language_map() ) );
		$safe_cap   = max( 100, intdiv( 45000, $lang_count ) );
		return min( $current, $safe_cap );
	}

	/**
	 * Strip MultiBasa Language Switcher flag SVGs (`assets/flags/*.svg`) from Yoast & Rank Math `<image:image>` lists.
	 *
	 * @param mixed $images Parsed image entry array.
	 * @return mixed
	 */
	public function strip_flag_images_from_sitemap( mixed $images ): mixed {
		if ( ! is_array( $images ) ) {
			return $images;
		}
		return array_values(
			array_filter(
				$images,
				static function ( mixed $img ): bool {
					$src = '';
					if ( is_array( $img ) && isset( $img['src'] ) ) {
						$src = (string) $img['src'];
					} elseif ( is_string( $img ) ) {
						$src = $img;
					}
					if ( '' === $src ) {
						return true;
					}
					$lower = strtolower( $src );
					return ! str_contains( $lower, '/multibasa/assets/flags/' )
						&& ! str_contains( $lower, '/multibasa/assets/images/logo.svg' )
						&& ! str_contains( $lower, '/multibasa/assets/images/logo.png' );
				}
			)
		);
	}

	/**
	 * Inject `<xhtml:link>` alternates cleanly into AIOSEO v4 post sitemap entries.
	 *
	 * @param mixed $entry   AIOSEO sitemap entry array.
	 * @param mixed $post_id Post ID.
	 * @return mixed
	 */
	public function filter_aioseo_post_entry( mixed $entry, mixed $post_id = 0 ): mixed {
		if ( ! is_array( $entry ) || empty( $entry['loc'] ) ) {
			return $entry;
		}
		$pid  = is_numeric( $post_id ) ? (int) $post_id : 0;
		$post = $pid > 0 && function_exists( 'get_post' ) ? get_post( $pid ) : null;
		if ( $post instanceof \WP_Post && $this->router->is_post_excluded( $pid ) ) {
			return $entry;
		}
		$loc  = (string) $entry['loc'];
		$alts = $post instanceof \WP_Post
			? $this->build_alternates_for_post( $post, $loc )
			: $this->build_alternates_for_url( $loc );
		return $this->attach_aioseo_alternates( $entry, $alts );
	}

	/**
	 * Inject `<xhtml:link>` alternates cleanly into AIOSEO v4 term sitemap entries.
	 *
	 * @param mixed $entry   AIOSEO sitemap entry array.
	 * @param mixed $term_id Term ID.
	 * @return mixed
	 */
	public function filter_aioseo_term_entry( mixed $entry, mixed $term_id = 0 ): mixed {
		unset( $term_id );
		if ( ! is_array( $entry ) || empty( $entry['loc'] ) ) {
			return $entry;
		}
		$alts = $this->build_alternates_for_url( (string) $entry['loc'] );
		return $this->attach_aioseo_alternates( $entry, $alts );
	}

	/**
	 * Register per-language standalone XML sitemaps in AIOSEO's master `sitemap.xml` index.
	 *
	 * @param mixed $indexes Existing AIOSEO index entries.
	 * @return mixed
	 */
	public function filter_aioseo_sitemap_indexes( mixed $indexes ): mixed {
		if ( ! is_array( $indexes ) ) {
			return $indexes;
		}
		$lastmod   = $this->get_latest_lastmod();
		$per_page  = 1000;
		$total     = $this->get_total_url_count();
		$max_pages = max( 1, (int) ceil( $total / $per_page ) );

		foreach ( array_keys( $this->get_target_languages() ) as $code ) {
			for ( $p = 1; $p <= $max_pages; $p++ ) {
				$indexes[] = array(
					'loc'     => $this->get_standalone_sitemap_url( $code, $p ),
					'lastmod' => $lastmod,
					'count'   => $p < $max_pages ? $per_page : max( 1, $total - ( ( $p - 1 ) * $per_page ) ),
				);
			}
		}

		return $indexes;
	}

	/**
	 * Append per-language standalone XML sitemaps to SEOPress's `sitemaps.xml` index.
	 *
	 * @param mixed $xml Existing SEOPress XML index fragment.
	 * @return mixed
	 */
	public function filter_seopress_sitemap_index( mixed $xml ): mixed {
		if ( ! is_string( $xml ) ) {
			return $xml;
		}
		$lastmod   = $this->get_latest_lastmod();
		$per_page  = 1000;
		$max_pages = $this->get_max_pages( $per_page );
		$extra     = '';

		foreach ( array_keys( $this->get_target_languages() ) as $code ) {
			for ( $p = 1; $p <= $max_pages; $p++ ) {
				$loc    = $this->escape_xml_url( $this->get_standalone_sitemap_url( $code, $p ) );
				$extra .= "\n<sitemap>\n\t<loc>" . $this->escape_xml_text( $loc ) . "</loc>\n";
				if ( '' !== $lastmod ) {
					$extra .= "\t<lastmod>" . $this->escape_xml_text( $lastmod ) . "</lastmod>\n";
				}
				$extra .= "</sitemap>\n";
			}
		}

		if ( '' === $extra ) {
			return $xml;
		}
		if ( str_contains( $xml, '</sitemapindex>' ) ) {
			return str_replace( '</sitemapindex>', $extra . '</sitemapindex>', $xml );
		}
		return $xml . $extra;
	}

	/**
	 * Expose query vars for standalone XML sitemap rendering (AIOSEO / SEOPress).
	 *
	 * @param mixed $vars Existing WordPress query vars.
	 * @return mixed
	 */
	public function register_standalone_query_vars( mixed $vars ): mixed {
		if ( ! is_array( $vars ) ) {
			return $vars;
		}
		$vars[] = 'mlbs_sitemap_lang';
		$vars[] = 'mlbs_sitemap_page';
		return $vars;
	}

	/**
	 * Register rewrite rule for `/multibasa-{lang}-sitemap{n}.xml` when AIOSEO or SEOPress is active.
	 *
	 * @return void
	 */
	public function register_standalone_rewrite_rules(): void {
		$engine = $this->detect_active_sitemap_engine();
		if ( ! in_array( $engine, array( 'aioseo', 'seopress' ), true ) ) {
			return;
		}
		if ( function_exists( 'add_rewrite_rule' ) ) {
			add_rewrite_rule(
				'^multibasa-([a-z]{2,3}(?:-[a-z0-9]{2,4})?)-sitemap([0-9]+)?\.xml$',
				'index.php?mlbs_sitemap_lang=$matches[1]&mlbs_sitemap_page=$matches[2]',
				'top'
			);
		}
	}

	/**
	 * Intercept `/multibasa-{code}-sitemap{n}.xml` directly on `parse_request` priority `1`
	 * so AIOSEO's `RequestParser` (priority 10) never overrides it with 404 and SEOPress works
	 * immediately after plugin updates without requiring manual Permalinks flushing.
	 *
	 * @param mixed $wp WordPress WP environment instance.
	 * @return void
	 */
	public function maybe_intercept_standalone_sitemap_request( mixed $wp = null ): void {
		unset( $wp );
		if ( function_exists( 'is_admin' ) && is_admin() ) {
			return;
		}
		$engine = $this->detect_active_sitemap_engine();
		if ( ! in_array( $engine, array( 'aioseo', 'seopress' ), true ) ) {
			return;
		}
		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$parsed  = $this->parse_standalone_sitemap_request( $req_uri );
		if ( null === $parsed ) {
			return;
		}
		$this->render_standalone_sitemap_response( $parsed['code'], $parsed['page'] );
	}

	/**
	 * Fallback renderer on `template_redirect` for explicit `?mlbs_sitemap_lang=...` query vars.
	 *
	 * @return void
	 */
	public function maybe_render_standalone_sitemap(): void {
		if ( ! function_exists( 'get_query_var' ) ) {
			return;
		}
		$code = strtolower( sanitize_key( (string) get_query_var( 'mlbs_sitemap_lang', '' ) ) );
		if ( '' === $code ) {
			return;
		}
		$page_num = max( 1, absint( get_query_var( 'mlbs_sitemap_page', 1 ) ) );
		$this->render_standalone_sitemap_response( $code, $page_num );
	}

	/**
	 * Parse a standalone sitemap request URI (`/multibasa-{code}-sitemap{n}.xml`) relative to WordPress home path.
	 *
	 * @param string $request_uri Raw REQUEST_URI.
	 * @return ?array{code: string, page: int}
	 */
	public function parse_standalone_sitemap_request( string $request_uri ): ?array {
		if ( '' === trim( $request_uri ) ) {
			return null;
		}
		$path      = (string) ( wp_parse_url( $request_uri, PHP_URL_PATH ) ?? '' );
		$home_path = rtrim( (string) ( wp_parse_url( $this->raw_home_url_with_slash(), PHP_URL_PATH ) ?? '' ), '/' );
		if ( '' !== $home_path && str_starts_with( $path, $home_path ) ) {
			$path = substr( $path, strlen( $home_path ) );
		}
		$rel = ltrim( $path, '/' );
		if ( 1 !== preg_match( '/^multibasa-([a-z]{2,3}(?:-[a-z0-9]{2,4})?)-sitemap([0-9]+)?\.xml$/i', $rel, $m ) ) {
			return null;
		}
		return array(
			'code' => strtolower( (string) $m[1] ),
			'page' => ! empty( $m[2] ) ? max( 1, (int) $m[2] ) : 1,
		);
	}

	/**
	 * Build complete RFC-compliant XML string for one standalone per-language sitemap page.
	 *
	 * @param string $locale   Target WP locale.
	 * @param int    $page_num 1-based page number.
	 * @param int    $max_urls Max URLs per page.
	 * @return string Empty string when page has no entries.
	 */
	public function build_standalone_sitemap_xml( string $locale, int $page_num = 1, int $max_urls = 1000 ): string {
		$entries = $this->get_url_entries_for_locale( $locale, $page_num, $max_urls );
		if ( empty( $entries ) ) {
			return '';
		}

		$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

		foreach ( $entries as $entry ) {
			$loc = $this->escape_xml_url( (string) ( $entry['loc'] ?? '' ) );
			if ( '' === $loc ) {
				continue;
			}
			$xml .= "\t<url>\n";
			$xml .= "\t\t<loc>" . $this->escape_xml_text( $loc ) . "</loc>\n";
			if ( ! empty( $entry['lastmod'] ) ) {
				$xml .= "\t\t<lastmod>" . $this->escape_xml_text( (string) $entry['lastmod'] ) . "</lastmod>\n";
			}
			if ( ! empty( $entry['alternates'] ) && is_array( $entry['alternates'] ) ) {
				$xml .= $this->format_xhtml_alternate_links( $entry['alternates'] );
			}
			$xml .= "\t</url>\n";
		}

		$xml .= "</urlset>\n";
		return $xml;
	}

	/**
	 * Output HTTP response for a standalone per-language XML sitemap request and terminate cleanly.
	 *
	 * @param string $code     Language short code.
	 * @param int    $page_num 1-based page number.
	 * @return void
	 */
	private function render_standalone_sitemap_response( string $code, int $page_num ): void {
		$locale = $this->resolve_locale_for_code( $code );
		if ( '' === $locale ) {
			if ( function_exists( 'status_header' ) ) {
				status_header( 404 );
			}
			return;
		}

		$entries = $this->get_url_entries_for_locale( $locale, max( 1, $page_num ), 1000 );
		if ( empty( $entries ) ) {
			if ( function_exists( 'status_header' ) ) {
				status_header( 404 );
			}
			return;
		}

		if ( ! headers_sent() ) {
			status_header( 200 );
			header( 'Content-Type: application/xml; charset=UTF-8' );
			header( 'X-Robots-Tag: noindex, follow', true );
		}

		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

		foreach ( $entries as $entry ) {
			$loc = $this->escape_xml_url( (string) ( $entry['loc'] ?? '' ) );
			if ( '' === $loc ) {
				continue;
			}
			echo "\t<url>\n";
			echo "\t\t<loc>" . esc_html( $loc ) . "</loc>\n";
			if ( ! empty( $entry['lastmod'] ) ) {
				echo "\t\t<lastmod>" . esc_html( (string) $entry['lastmod'] ) . "</lastmod>\n";
			}
			if ( ! empty( $entry['alternates'] ) && is_array( $entry['alternates'] ) ) {
				foreach ( $entry['alternates'] as $hreflang => $alt_url ) {
					$safe_href = $this->escape_xml_url( (string) $alt_url );
					if ( '' === $safe_href ) {
						continue;
					}
					echo "\t\t" . '<xhtml:link rel="alternate" hreflang="' . esc_attr( (string) $hreflang ) . '" href="' . esc_attr( $safe_href ) . '" />' . "\n";
				}
			}
			echo "\t</url>\n";
		}

		echo "</urlset>\n";
		exit;
	}

	/**
	 * Return active secondary languages keyed by short URL code (`code => wp_locale`).
	 *
	 * @return array<string, string>
	 */
	public function get_target_languages(): array {
		$default = $this->router->get_default_locale();
		$out     = array();

		foreach ( $this->router->get_active_language_map() as $code => $locale ) {
			if ( $locale === $default ) {
				continue;
			}
			$out[ (string) $code ] = (string) $locale;
		}

		return $out;
	}

	/**
	 * Map a language URL code (e.g., `en`, `ja`, `en-gb`) back to its active secondary WP locale.
	 *
	 * @param string $code Short language code.
	 * @return string Active secondary WP locale or empty string.
	 */
	public function resolve_locale_for_code( string $code ): string {
		$clean = strtolower( trim( $code ) );
		$map   = $this->get_target_languages();
		return isset( $map[ $clean ] ) ? $map[ $clean ] : '';
	}

	/**
	 * Extract language short code from a sitemap type string (`multibasa-{code}`).
	 *
	 * @param string $type Sitemap type slug.
	 * @return string Valid target language short code or empty string.
	 */
	public function parse_code_from_sitemap_type( string $type ): string {
		$clean = strtolower( trim( $type ) );
		if ( ! str_starts_with( $clean, self::SITEMAP_PREFIX ) ) {
			return '';
		}
		$code = substr( $clean, strlen( self::SITEMAP_PREFIX ) );
		return '' !== $this->resolve_locale_for_code( $code ) ? $code : '';
	}

	/**
	 * Return paginated localized URL entries (homepage + published posts/CPTs + public taxonomies)
	 * with deterministic non-overlapping virtual slot boundaries (zero off-by-one gaps & zero duplicate terms).
	 *
	 * Virtual slot address space:
	 * - Slot `0`                        : Localized homepage
	 * - Slots `1 .. $post_total`        : Eligible published non-password posts/pages/products/CPTs
	 * - Slots `$post_total + 1 .. end`  : Public non-empty taxonomies (never entered until post slots finish!)
	 *
	 * @param string $locale   Target WP locale.
	 * @param int    $page_num 1-based page number.
	 * @param int    $max_urls Maximum entries per sitemap page.
	 * @return array<int, array{loc: string, lastmod: string, alternates: array<string, string>}>
	 */
	public function get_url_entries_for_locale( string $locale, int $page_num, int $max_urls = 2000 ): array {
		$page_num = max( 1, $page_num );
		$max_urls = max( 1, $max_urls );
		$entries  = array();
		$raw_home = $this->raw_home_url_with_slash();

		$global_start = ( $page_num - 1 ) * $max_urls;
		$global_end   = $global_start + $max_urls; // Exclusive upper slot bound.

		// 1. Slot 0: Localized homepage (only on Page 1).
		if ( 0 === $global_start ) {
			$home_loc  = $this->router->get_url_for_locale( $raw_home, $locale, $raw_home );
			$home_alts = $this->build_alternates_for_url( $raw_home );
			$this->remember_alternates( $home_loc, $home_alts );
			$entries[] = array(
				'loc'        => $home_loc,
				'lastmod'    => $this->get_latest_lastmod(),
				'alternates' => $home_alts,
			);
		}

		$post_types    = $this->get_public_post_types();
		$excluded_ids  = $this->get_globally_excluded_post_ids();
		$post_total    = $this->count_eligible_posts( $post_types, $excluded_ids );
		$post_slot_end = 1 + $post_total; // Exclusive end of post slot range `[1, 1 + $post_total)`.

		// 2. Post slice intersecting `[max(1, $global_start), min($global_end, $post_slot_end))`.
		$slice_post_start = max( 1, $global_start );
		$slice_post_end   = min( $global_end, $post_slot_end );
		if ( $slice_post_start < $slice_post_end && ! empty( $post_types ) ) {
			$post_offset = $slice_post_start - 1;
			$post_limit  = $slice_post_end - $slice_post_start;
			$query_args  = array(
				'post_type'              => $post_types,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => $post_limit,
				'offset'                 => $post_offset,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => true,
			);
			if ( ! empty( $excluded_ids ) ) {
				// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Strictly <= 4 core front/WC utility page IDs.
				$query_args['post__not_in'] = $excluded_ids;
			}
			$query = new \WP_Query( $query_args );

			foreach ( $query->posts as $post ) {
				if ( ! ( $post instanceof \WP_Post ) ) {
					continue;
				}
				$pid = (int) $post->ID;
				if ( '' !== (string) $post->post_password || $this->router->is_post_excluded( $pid ) ) {
					continue;
				}
				if ( $this->is_post_noindexed( $pid ) ) {
					continue;
				}

				$permalink = get_permalink( $post );
				if ( ! is_string( $permalink ) || '' === $permalink ) {
					continue;
				}
				if ( $this->router->is_path_excluded( $permalink ) ) {
					continue;
				}

				$loc     = $this->router->get_post_url_for_locale( $post, $locale, $permalink );
				$lastmod = '';
				if ( ! empty( $post->post_modified_gmt ) && '0000-00-00 00:00:00' !== $post->post_modified_gmt ) {
					$lastmod = gmdate( DATE_W3C, (int) strtotime( $post->post_modified_gmt . ' GMT' ) );
				}

				$alts = $this->build_alternates_for_post( $post, $permalink );
				$this->remember_alternates( $loc, $alts );

				$entries[] = array(
					'loc'        => $loc,
					'lastmod'    => $lastmod,
					'alternates' => $alts,
				);
			}
		}

		// 3. Taxonomy slice intersecting `[max($post_slot_end, $global_start), $global_end)`.
		// Strictly disjoint from post slots so skipped/noindexed posts can NEVER duplicate terms across pages!
		$slice_term_start = max( $post_slot_end, $global_start );
		if ( $slice_term_start < $global_end ) {
			$taxonomies = $this->get_public_taxonomies();
			if ( ! empty( $taxonomies ) ) {
				$term_offset = $slice_term_start - $post_slot_end;
				$term_limit  = $global_end - $slice_term_start;
				$terms       = get_terms(
					array(
						'taxonomy'   => $taxonomies,
						'hide_empty' => true,
						'orderby'    => 'term_id',
						'order'      => 'ASC',
						'number'     => $term_limit,
						'offset'     => $term_offset,
					)
				);
				if ( is_array( $terms ) ) {
					foreach ( $terms as $term ) {
						if ( ! ( $term instanceof \WP_Term ) || $this->is_term_noindexed( $term ) ) {
							continue;
						}
						$term_link = get_term_link( $term );
						if ( ! is_string( $term_link ) || '' === $term_link ) {
							continue;
						}
						if ( $this->router->is_path_excluded( $term_link ) ) {
							continue;
						}

						$loc  = $this->router->get_url_for_locale( $term_link, $locale, $raw_home );
						$alts = $this->build_alternates_for_url( $term_link );
						$this->remember_alternates( $loc, $alts );

						$entries[] = array(
							'loc'        => $loc,
							'lastmod'    => '',
							'alternates' => $alts,
						);
					}
				}
			}
		}

		return $entries;
	}

	/**
	 * Total virtual URL count per language (1 homepage + eligible posts + public non-empty terms).
	 *
	 * @return int
	 */
	public function get_total_url_count(): int {
		$posts = $this->count_eligible_posts( $this->get_public_post_types(), $this->get_globally_excluded_post_ids() );
		$terms = $this->count_eligible_terms( $this->get_public_taxonomies() );
		return 1 + $posts + $terms;
	}

	/**
	 * Compute total sitemap pages per language for the requested page size.
	 *
	 * @param int $max_urls Maximum URLs per page.
	 * @return int
	 */
	public function get_max_pages( int $max_urls = 2000 ): int {
		$total = $this->get_total_url_count();
		return max( 1, (int) ceil( $total / max( 1, $max_urls ) ) );
	}

	/**
	 * Latest site post modification timestamp in W3C ISO-8601 format.
	 *
	 * @return string
	 */
	public function get_latest_lastmod(): string {
		$post_types = $this->get_public_post_types();
		if ( empty( $post_types ) ) {
			return '';
		}
		$latest = new \WP_Query(
			array(
				'post_type'              => $post_types,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => 1,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
			)
		);
		if ( ! empty( $latest->posts[0] ) && $latest->posts[0] instanceof \WP_Post ) {
			$mod = (string) $latest->posts[0]->post_modified_gmt;
			if ( '' !== $mod && '0000-00-00 00:00:00' !== $mod ) {
				return gmdate( DATE_W3C, (int) strtotime( $mod . ' GMT' ) );
			}
		}
		return '';
	}

	/**
	 * Detect which XML sitemap engine currently serves this WordPress site, verifying that
	 * the third-party SEO plugin's XML Sitemap module is actually enabled (falling back cleanly to `core`).
	 *
	 * @return string One of `yoast`, `rankmath`, `aioseo`, `seopress`, or `core`.
	 */
	public function detect_active_sitemap_engine(): string {
		if ( interface_exists( '\WPSEO_Sitemap_Provider' ) || defined( 'WPSEO_VERSION' ) ) {
			if ( class_exists( '\WPSEO_Options' ) && method_exists( '\WPSEO_Options', 'get' ) ) {
				if ( (bool) \WPSEO_Options::get( 'enable_xml_sitemap', true ) ) {
					return 'yoast';
				}
			} else {
				return 'yoast';
			}
		}
		if ( interface_exists( '\RankMath\Sitemap\Providers\Provider' ) || class_exists( '\RankMath' ) || defined( 'RANK_MATH_VERSION' ) ) {
			if ( class_exists( '\RankMath\Helper' ) && method_exists( '\RankMath\Helper', 'is_module_active' ) ) {
				if ( (bool) \RankMath\Helper::is_module_active( 'sitemap' ) ) {
					return 'rankmath';
				}
			} else {
				return 'rankmath';
			}
		}
		if ( defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ) ) {
			$enabled = true;
			if ( function_exists( 'aioseo' ) ) {
				$inst = aioseo();
				if ( is_object( $inst ) && isset( $inst->options->sitemap->general->enable ) ) {
					$enabled = (bool) $inst->options->sitemap->general->enable;
				}
			}
			if ( $enabled ) {
				return 'aioseo';
			}
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			$opt = function_exists( 'get_option' ) ? get_option( 'seopress_xml_sitemap_option_name', array() ) : array();
			if ( ! is_array( $opt ) || ! array_key_exists( 'seopress_xml_sitemap_general_enable', $opt ) || ! empty( $opt['seopress_xml_sitemap_general_enable'] ) ) {
				return 'seopress';
			}
		}
		return 'core';
	}

	/**
	 * Build an admin-safe summary of the active XML sitemap index, mode (`inline` vs `child`),
	 * and clickable verified sitemap URLs.
	 *
	 * @return array{
	 *     enabled: bool,
	 *     engine: string,
	 *     mode: string,
	 *     label: string,
	 *     index_url: string,
	 *     languages: array<int, array{code: string, locale: string}>,
	 *     language_sitemaps: array<int, array{code: string, locale: string, label: string, url: string}>
	 * }
	 */
	public function get_active_sitemap_summary(): array {
		$enabled  = ! empty( $this->settings->get( 'enable_seo', true ) );
		$engine   = $this->detect_active_sitemap_engine();
		$mode     = in_array( $engine, array( 'yoast', 'rankmath' ), true ) ? 'inline' : 'child';
		$raw_home = $this->raw_home_url_with_slash();

		$labels = array(
			'yoast'    => 'Yoast SEO',
			'rankmath' => 'Rank Math SEO',
			'aioseo'   => 'All in One SEO',
			'seopress' => 'SEOPress',
			'core'     => 'WordPress Core',
		);

		$index_paths = array(
			'yoast'    => 'sitemap_index.xml',
			'rankmath' => 'sitemap_index.xml',
			'aioseo'   => 'sitemap.xml',
			'seopress' => 'sitemaps.xml',
			'core'     => 'wp-sitemap.xml',
		);

		$index_url = $raw_home . ( $index_paths[ $engine ] ?? 'wp-sitemap.xml' );
		$lang_list = array();
		$langs     = array();

		foreach ( $this->get_target_languages() as $code => $locale ) {
			$langs[] = array(
				'code'   => $code,
				'locale' => $locale,
			);
		}

		if ( $enabled ) {
			if ( 'inline' === $mode ) {
				foreach ( array( 'post', 'page', 'product' ) as $pt ) {
					if ( function_exists( 'post_type_exists' ) && ! post_type_exists( $pt ) ) {
						continue;
					}
					if ( $this->is_post_type_noindexed_by_seo_plugin( $pt ) ) {
						continue;
					}
					$counts = function_exists( 'wp_count_posts' ) ? wp_count_posts( $pt ) : null;
					if ( 'product' === $pt && ( ! is_object( $counts ) || (int) ( $counts->publish ?? 0 ) <= 0 ) ) {
						continue;
					}
					$lang_list[] = array(
						'code'   => $pt,
						'locale' => $pt,
						'label'  => $pt . '-sitemap.xml',
						'url'    => $raw_home . $pt . '-sitemap.xml',
					);
				}
			} else {
				foreach ( $this->get_target_languages() as $code => $locale ) {
					$sub_url     = 'core' === $engine
						? $raw_home . 'wp-sitemap-multibasa-' . rawurlencode( $code ) . '-1.xml'
						: $this->get_standalone_sitemap_url( $code, 1 );
					$lang_list[] = array(
						'code'   => $code,
						'locale' => $locale,
						'label'  => '/' . $code . '/',
						'url'    => $sub_url,
					);
				}
			}
		}

		return array(
			'enabled'           => $enabled,
			'engine'            => $engine,
			'mode'              => $mode,
			'label'             => $labels[ $engine ] ?? 'WordPress Core',
			'index_url'         => $index_url,
			'languages'         => $langs,
			'language_sitemaps' => $lang_list,
		);
	}

	/**
	 * Build URL for a MultiBasa standalone per-language sitemap file (`multibasa-{code}-sitemap{n}.xml`).
	 *
	 * @param string $code     Target language short code.
	 * @param int    $page_num 1-based page number.
	 * @return string
	 */
	public function get_standalone_sitemap_url( string $code, int $page_num = 1 ): string {
		$suffix   = $page_num > 1 ? (string) $page_num : '';
		$filename = self::SITEMAP_PREFIX . rawurlencode( strtolower( $code ) ) . '-sitemap' . $suffix . '.xml';
		$raw_home = $this->raw_home_url_with_slash();
		return $raw_home . $filename;
	}

	/**
	 * Flush third-party XML sitemap caches (Yoast SEO & Rank Math) when language/SEO settings change.
	 *
	 * @return void
	 */
	public function clear_third_party_sitemap_caches(): void {
		if ( class_exists( '\WPSEO_Sitemaps_Cache' ) && method_exists( '\WPSEO_Sitemaps_Cache', 'clear' ) ) {
			\WPSEO_Sitemaps_Cache::clear();
		}
		if ( class_exists( '\RankMath\Sitemap\Cache' ) && method_exists( '\RankMath\Sitemap\Cache', 'invalidate_storage' ) ) {
			\RankMath\Sitemap\Cache::invalidate_storage();
		}
	}

	/**
	 * Check whether a post is excluded or marked `noindex` by WooCommerce utility pages,
	 * Yoast SEO, Rank Math, AIOSEO (meta + v4 table), or SEOPress.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return bool
	 */
	public function is_post_noindexed( int $post_id ): bool {
		if ( in_array( $post_id, $this->get_woocommerce_utility_page_ids(), true ) ) {
			return true;
		}
		if ( '1' === (string) get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true ) ) {
			return true;
		}
		$rm_robots = get_post_meta( $post_id, 'rank_math_robots', true );
		if ( is_array( $rm_robots ) && in_array( 'noindex', $rm_robots, true ) ) {
			return true;
		}
		if ( '1' === (string) get_post_meta( $post_id, '_aioseo_noindex', true ) ) {
			return true;
		}
		if ( $this->is_aioseo_v4_row_noindexed( 'aioseo_posts', 'post_id', $post_id ) ) {
			return true;
		}
		if ( 'yes' === (string) get_post_meta( $post_id, '_seopress_robots_index', true ) ) {
			return true;
		}
		if ( function_exists( 'apply_filters' ) ) {
			return (bool) apply_filters( 'multibasa_sitemap_exclude_post', false, $post_id );
		}
		return false;
	}

	/**
	 * Check whether a taxonomy term is explicitly marked `noindex` by Yoast SEO, Rank Math, AIOSEO v4, or SEOPress.
	 *
	 * @param \WP_Term $term Taxonomy term object.
	 * @return bool
	 */
	public function is_term_noindexed( \WP_Term $term ): bool {
		$tid = (int) $term->term_id;
		if ( class_exists( '\WPSEO_Taxonomy_Meta' ) && method_exists( '\WPSEO_Taxonomy_Meta', 'get_term_meta' ) ) {
			$yoast_val = \WPSEO_Taxonomy_Meta::get_term_meta( $term, $term->taxonomy, 'noindex' );
			if ( 'noindex' === $yoast_val ) {
				return true;
			}
		}
		if ( function_exists( 'get_term_meta' ) ) {
			$rm_robots = get_term_meta( $tid, 'rank_math_robots', true );
			if ( is_array( $rm_robots ) && in_array( 'noindex', $rm_robots, true ) ) {
				return true;
			}
			if ( 'yes' === (string) get_term_meta( $tid, '_seopress_robots_index', true ) ) {
				return true;
			}
		}
		if ( $this->is_aioseo_v4_row_noindexed( 'aioseo_terms', 'term_id', $tid ) ) {
			return true;
		}
		if ( function_exists( 'apply_filters' ) ) {
			return (bool) apply_filters( 'multibasa_sitemap_exclude_term', false, $term );
		}
		return false;
	}

	/**
	 * Public post types eligible for multilingual XML sitemap indexing (honoring SEO plugin type-level noindex toggles).
	 *
	 * @return array<int, string>
	 */
	public function get_public_post_types(): array {
		if ( ! function_exists( 'get_post_types' ) ) {
			return array();
		}
		$types = get_post_types( array( 'public' => true ), 'objects' );
		unset(
			$types['attachment'],
			$types['elementor_library'],
			$types['e-floating-buttons'],
			$types['wp_block'],
			$types['wp_navigation'],
			$types['wp_template'],
			$types['wp_template_part'],
			$types['oembed_cache']
		);
		if ( function_exists( 'apply_filters' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress sitemaps filter.
			$types = apply_filters( 'wp_sitemaps_post_types', $types );
		}
		if ( ! is_array( $types ) ) {
			return array();
		}
		$eligible = array();
		foreach ( array_keys( $types ) as $pt ) {
			$pt_str = (string) $pt;
			if ( '' !== $pt_str && ! $this->is_post_type_noindexed_by_seo_plugin( $pt_str ) ) {
				$eligible[] = $pt_str;
			}
		}
		return $eligible;
	}

	/**
	 * Public taxonomies eligible for multilingual XML sitemap indexing (honoring SEO plugin taxonomy-level noindex toggles).
	 *
	 * @return array<int, string>
	 */
	public function get_public_taxonomies(): array {
		if ( ! function_exists( 'get_taxonomies' ) ) {
			return array();
		}
		$taxonomies = get_taxonomies( array( 'public' => true ), 'objects' );
		unset(
			$taxonomies['post_format'],
			$taxonomies['nav_menu'],
			$taxonomies['link_category'],
			$taxonomies['wp_theme'],
			$taxonomies['wp_template_part_area'],
			$taxonomies['product_shipping_class'],
			$taxonomies['product_visibility'],
			$taxonomies['product_type']
		);
		if ( function_exists( 'apply_filters' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress sitemaps filter.
			$taxonomies = apply_filters( 'wp_sitemaps_taxonomies', $taxonomies );
		}
		if ( ! is_array( $taxonomies ) ) {
			return array();
		}
		$eligible = array();
		foreach ( array_keys( $taxonomies ) as $tax ) {
			$tax_str = (string) $tax;
			if ( '' !== $tax_str && ! $this->is_taxonomy_noindexed_by_seo_plugin( $tax_str ) ) {
				$eligible[] = $tax_str;
			}
		}
		return $eligible;
	}

	/**
	 * Build `<xhtml:link>` XML fragment for an hreflang => URL map.
	 *
	 * @param array<string, string> $alternates Map of hreflang attribute -> URL.
	 * @return string
	 */
	public function format_xhtml_alternate_links( array $alternates ): string {
		$out = '';
		foreach ( $alternates as $hreflang => $url ) {
			$safe_url = $this->escape_xml_url( (string) $url );
			if ( '' === $safe_url ) {
				continue;
			}
			$out .= "\t\t" . '<xhtml:link rel="alternate" hreflang="' . $this->escape_xml_text( (string) $hreflang ) . '" href="' . $this->escape_xml_text( $safe_url ) . '" />' . "\n";
		}
		return $out;
	}

	/**
	 * Resolve a `\WP_Post` cleanly from Yoast/Rank Math `entry` hook metadata (handles both `\WP_Post` and `stdClass`).
	 *
	 * @param ?array{type: string, object: mixed} $ctx Captured entry context.
	 * @return ?\WP_Post
	 */
	private function resolve_post_from_context( ?array $ctx ): ?\WP_Post {
		if ( null === $ctx || 'post' !== ( $ctx['type'] ?? '' ) ) {
			return null;
		}
		$obj = $ctx['object'] ?? null;
		if ( $obj instanceof \WP_Post ) {
			return $obj;
		}
		if ( is_object( $obj ) && isset( $obj->ID ) && is_numeric( $obj->ID ) && (int) $obj->ID > 0 && function_exists( 'get_post' ) ) {
			$loaded = get_post( (int) $obj->ID );
			return $loaded instanceof \WP_Post ? $loaded : null;
		}
		return null;
	}

	/**
	 * Determine whether a URL already carries one of the active secondary-language URL prefixes.
	 *
	 * @param string $url Candidate URL.
	 * @return bool
	 */
	private function url_has_secondary_language_prefix( string $url ): bool {
		$targets = $this->get_target_languages();
		if ( empty( $targets ) ) {
			return false;
		}
		$home_path = rtrim( (string) ( wp_parse_url( $this->raw_home_url_with_slash(), PHP_URL_PATH ) ?? '' ), '/' );
		$req_path  = (string) ( wp_parse_url( $url, PHP_URL_PATH ) ?? '/' );
		$rel       = $req_path;
		if ( '' !== $home_path && str_starts_with( $rel, $home_path ) ) {
			$rel = substr( $rel, strlen( $home_path ) );
		}
		$rel = '/' . ltrim( $rel, '/' );
		if ( 1 === preg_match( '#^/([a-z]{2,3}(?:-[a-z0-9]{2,4})?)(?:/|$)#i', $rel, $m ) ) {
			return isset( $targets[ strtolower( (string) $m[1] ) ] );
		}
		$query = (string) ( wp_parse_url( $url, PHP_URL_QUERY ) ?? '' );
		if ( '' !== $query ) {
			parse_str( $query, $qvars );
			$qcode = strtolower( (string) ( $qvars['lang'] ?? '' ) );
			if ( '' !== $qcode && isset( $targets[ $qcode ] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Insert `<xhtml:link>` tags immediately before the closing `</url>` tag.
	 *
	 * @param string $url_xml   Single `<url>...</url>` XML block.
	 * @param string $links_xml Formatted `<xhtml:link ... />` lines.
	 * @return string
	 */
	private function append_links_before_url_close( string $url_xml, string $links_xml ): string {
		if ( str_contains( $url_xml, "\t</url>" ) ) {
			return str_replace( "\t</url>", $links_xml . "\t</url>", $url_xml );
		}
		return str_replace( '</url>', $links_xml . "\t</url>", $url_xml );
	}

	/**
	 * Attach AIOSEO-formatted `alternates` array to an AIOSEO sitemap entry.
	 *
	 * @param array<string, mixed>  $entry      AIOSEO sitemap entry.
	 * @param array<string, string> $alternates Map of hreflang => URL.
	 * @return array<string, mixed>
	 */
	private function attach_aioseo_alternates( array $entry, array $alternates ): array {
		if ( empty( $alternates ) ) {
			return $entry;
		}
		$formatted = array();
		foreach ( $alternates as $hreflang => $alt_url ) {
			$safe = $this->escape_xml_url( (string) $alt_url );
			if ( '' === $safe ) {
				continue;
			}
			$formatted[] = array(
				'hreflang' => (string) $hreflang,
				'href'     => $safe,
			);
		}
		if ( ! empty( $formatted ) ) {
			$entry['alternates'] = $formatted;
		}
		return $entry;
	}

	/**
	 * Return core front page + WooCommerce Cart/Checkout/My Account IDs excluded from child sitemaps.
	 *
	 * @return array<int, int>
	 */
	private function get_globally_excluded_post_ids(): array {
		$ids = $this->get_woocommerce_utility_page_ids();
		if ( function_exists( 'get_option' ) && 'page' === get_option( 'show_on_front' ) ) {
			$front_id = (int) get_option( 'page_on_front', 0 );
			if ( $front_id > 0 ) {
				$ids[] = $front_id;
			}
		}
		return array_values( array_unique( array_filter( $ids, static fn( int $id ): bool => $id > 0 ) ) );
	}

	/**
	 * Return WooCommerce non-indexable utility page IDs (Cart, Checkout, My Account).
	 *
	 * @return array<int, int>
	 */
	private function get_woocommerce_utility_page_ids(): array {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return array();
		}
		$ids = array();
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page_key ) {
			$pid = (int) wc_get_page_id( $page_key );
			if ( $pid > 0 ) {
				$ids[] = $pid;
			}
		}
		return array_values( array_unique( $ids ) );
	}

	/**
	 * Check optional AIOSEO v4 database tables (`aioseo_posts` / `aioseo_terms`) for `robots_noindex = 1`.
	 *
	 * @param string $suffix    Table suffix (`aioseo_posts` or `aioseo_terms`).
	 * @param string $id_column Column name (`post_id` or `term_id`).
	 * @param int    $object_id Post or Term ID.
	 * @return bool
	 */
	private function is_aioseo_v4_row_noindexed( string $suffix, string $id_column, int $object_id ): bool {
		if ( $object_id <= 0 || ( ! defined( 'AIOSEO_VERSION' ) && ! function_exists( 'aioseo' ) ) ) {
			return false;
		}
		global $wpdb;
		if ( ! ( $wpdb instanceof \wpdb ) ) {
			return false;
		}
		$table = $wpdb->prefix . $suffix;
		if ( ! array_key_exists( $table, $this->table_exists_cache ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Request-cached optional AIOSEO table check.
			$found                              = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
			$this->table_exists_cache[ $table ] = ( $found === $table );
		}
		if ( ! $this->table_exists_cache[ $table ] ) {
			return false;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Optional AIOSEO v4 robots_noindex read.
		$val = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT robots_noindex FROM %i WHERE %i = %d LIMIT 1',
				$table,
				$id_column,
				$object_id
			)
		);
		return 1 === (int) $val;
	}

	/**
	 * Check post-type-level `noindex` toggles in Yoast SEO or Rank Math.
	 *
	 * @param string $post_type Post type slug.
	 * @return bool
	 */
	private function is_post_type_noindexed_by_seo_plugin( string $post_type ): bool {
		if ( class_exists( '\WPSEO_Options' ) && method_exists( '\WPSEO_Options', 'get' ) ) {
			if ( true === \WPSEO_Options::get( 'noindex-' . $post_type, false ) ) {
				return true;
			}
		}
		if ( function_exists( 'get_option' ) && ( defined( 'RANK_MATH_VERSION' ) || class_exists( '\RankMath' ) ) ) {
			$rm_titles = get_option( 'rank-math-options-titles', array() );
			if ( is_array( $rm_titles ) && ! empty( $rm_titles[ 'pt_' . $post_type . '_custom_robots' ] ) ) {
				$robots = $rm_titles[ 'pt_' . $post_type . '_robots' ] ?? array();
				if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Check taxonomy-level `noindex` toggles in Yoast SEO or Rank Math.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return bool
	 */
	private function is_taxonomy_noindexed_by_seo_plugin( string $taxonomy ): bool {
		if ( class_exists( '\WPSEO_Options' ) && method_exists( '\WPSEO_Options', 'get' ) ) {
			if ( true === \WPSEO_Options::get( 'noindex-tax-' . $taxonomy, false ) ) {
				return true;
			}
		}
		if ( function_exists( 'get_option' ) && ( defined( 'RANK_MATH_VERSION' ) || class_exists( '\RankMath' ) ) ) {
			$rm_titles = get_option( 'rank-math-options-titles', array() );
			if ( is_array( $rm_titles ) && ! empty( $rm_titles[ 'tax_' . $taxonomy . '_custom_robots' ] ) ) {
				$robots = $rm_titles[ 'tax_' . $taxonomy . '_robots' ] ?? array();
				if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Count published non-password posts across eligible public post types.
	 *
	 * @param array<int, string> $post_types   Eligible post type slugs.
	 * @param array<int, int>    $excluded_ids Globally excluded post IDs (front page + WC utility pages).
	 * @return int
	 */
	private function count_eligible_posts( array $post_types, array $excluded_ids = array() ): int {
		if ( empty( $post_types ) ) {
			return 0;
		}
		$args = array(
			'post_type'      => $post_types,
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		);
		if ( ! empty( $excluded_ids ) ) {
			// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- Strictly <= 4 core front/WC utility page IDs.
			$args['post__not_in'] = $excluded_ids;
		}
		$query = new \WP_Query( $args );
		return max( 0, (int) $query->found_posts );
	}

	/**
	 * Count non-empty terms across eligible public taxonomies.
	 *
	 * @param array<int, string> $taxonomies Eligible taxonomy slugs.
	 * @return int
	 */
	private function count_eligible_terms( array $taxonomies ): int {
		if ( empty( $taxonomies ) || ! function_exists( 'get_terms' ) ) {
			return 0;
		}
		$count = get_terms(
			array(
				'taxonomy'   => $taxonomies,
				'hide_empty' => true,
				'fields'     => 'count',
			)
		);
		return is_numeric( $count ) ? max( 0, (int) $count ) : 0;
	}

	/**
	 * Build hreflang alternate map for a post across all active languages + x-default.
	 *
	 * @param \WP_Post $post      Post object.
	 * @param string   $permalink Canonical post permalink.
	 * @return array<string, string>
	 */
	private function build_alternates_for_post( \WP_Post $post, string $permalink ): array {
		$default = $this->router->get_default_locale();
		$catalog = Settings::locale_catalog();
		$alts    = array();

		foreach ( $this->router->get_active_language_map() as $code => $loc ) {
			$hreflang          = (string) ( $catalog[ $loc ]['hreflang'] ?? $code );
			$alts[ $hreflang ] = $this->router->get_post_url_for_locale( $post, $loc, $permalink );
		}
		$alts['x-default'] = $this->router->get_post_url_for_locale( $post, $default, $permalink );

		return $alts;
	}

	/**
	 * Build hreflang alternate map for any generic site URL (homepage or taxonomy) across all active languages.
	 *
	 * @param string $url Base URL.
	 * @return array<string, string>
	 */
	private function build_alternates_for_url( string $url ): array {
		$raw_home = $this->raw_home_url_with_slash();
		$default  = $this->router->get_default_locale();
		$catalog  = Settings::locale_catalog();
		$alts     = array();

		foreach ( $this->router->get_active_language_map() as $code => $loc ) {
			$hreflang          = (string) ( $catalog[ $loc ]['hreflang'] ?? $code );
			$alts[ $hreflang ] = $this->router->get_url_for_locale( $url, $loc, $raw_home );
		}
		$alts['x-default'] = $this->router->get_url_for_locale( $url, $default, $raw_home );

		return $alts;
	}

	/**
	 * Memoize hreflang alternates for a rendered sitemap URL (capped to avoid unbounded memory growth).
	 *
	 * @param string                $loc        Localized URL.
	 * @param array<string, string> $alternates Alternate map.
	 * @return void
	 */
	private function remember_alternates( string $loc, array $alternates ): void {
		if ( '' === $loc || empty( $alternates ) ) {
			return;
		}
		if ( count( $this->alternates_by_loc ) >= 2500 ) {
			$this->alternates_by_loc = array();
		}
		$this->alternates_by_loc[ $loc ] = $alternates;
	}

	private function raw_home_url_with_slash(): string {
		$raw = function_exists( 'get_option' ) ? (string) get_option( 'home', '' ) : '';
		if ( '' === $raw && function_exists( 'home_url' ) ) {
			$raw = (string) home_url( '/' );
		}
		if ( '' === $raw ) {
			$raw = 'http://localhost';
		}
		return rtrim( $raw, '/' ) . '/';
	}

	private function escape_xml_url( string $url ): string {
		$clean = function_exists( 'esc_url_raw' ) ? esc_url_raw( $url, array( 'http', 'https' ) ) : $url;
		return '' !== $clean ? $clean : '';
	}

	private function escape_xml_text( string $text ): string {
		return htmlspecialchars( $text, ENT_XML1 | ENT_COMPAT, 'UTF-8' );
	}
}
