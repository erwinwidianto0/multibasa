<?php
/**
 * Unified Multilingual XML Sitemap Engine supporting WordPress Core, Yoast SEO,
 * Rank Math SEO, All in One SEO (AIOSEO), and SEOPress.
 *
 * Generates paginated per-language XML sitemap entries (localized homepage,
 * published posts/pages/products/CPTs with translated UTF-8 slugs, and public
 * non-empty taxonomies), respects third-party `noindex` directives, and emits
 * RFC-compliant `<xhtml:link rel="alternate" hreflang="...">` annotations.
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
	 * Request-scoped map of escaped `<loc>` URL -> hreflang alternate map for XML enrichment.
	 *
	 * @var array<string, array<string, string>>
	 */
	private array $alternates_by_loc = array();

	public function __construct( Settings $settings, TranslationRepo $translations, Router $router ) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->router       = $router;
	}

	/**
	 * Register sitemap providers and hooks across WordPress Core, Yoast SEO,
	 * Rank Math SEO, AIOSEO, and SEOPress.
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

		// 2. Yoast SEO XML Sitemaps (/sitemap_index.xml -> /multibasa-{lang}-sitemap.xml).
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO sitemap provider hook.
		add_filter( 'wpseo_sitemaps_providers', array( $this, 'register_yoast_provider' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO sitemap urlset hook.
		add_filter( 'wpseo_sitemap_urlset', array( $this, 'inject_xhtml_namespace' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Yoast SEO sitemap url hook.
		add_filter( 'wpseo_sitemap_url', array( $this, 'inject_hreflang_into_url_xml' ), 20, 2 );

		// 3. Rank Math SEO XML Sitemaps (/sitemap_index.xml -> /multibasa-{lang}-sitemap.xml).
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Rank Math sitemap provider hook.
		add_filter( 'rank_math/sitemap/providers', array( $this, 'register_rankmath_provider' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Rank Math sitemap urlset hook.
		add_filter( 'rank_math/sitemap/urlset', array( $this, 'inject_xhtml_namespace' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official Rank Math sitemap entry hook.
		add_filter( 'rank_math/sitemap/entry', array( $this, 'capture_rankmath_entry_alternates' ), 20, 3 );

		// 4. All in One SEO (/sitemap.xml) & SEOPress (/sitemaps.xml) index hooks + standalone XML renderer.
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official AIOSEO sitemap index hook.
		add_filter( 'aioseo_sitemap_indexes', array( $this, 'filter_aioseo_sitemap_indexes' ), 20, 1 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Official SEOPress sitemap index hook.
		add_filter( 'seopress_sitemaps_xml_index', array( $this, 'filter_seopress_sitemap_index' ), 20, 1 );

		add_filter( 'query_vars', array( $this, 'register_standalone_query_vars' ), 20, 1 );
		add_action( 'init', array( $this, 'register_standalone_rewrite_rules' ), 20 );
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
	 * Register Yoast SEO sitemap provider cleanly only when Yoast is active.
	 *
	 * @param mixed $providers Existing external Yoast providers.
	 * @return mixed
	 */
	public function register_yoast_provider( mixed $providers ): mixed {
		if ( ! is_array( $providers ) || ! interface_exists( '\WPSEO_Sitemap_Provider' ) ) {
			return $providers;
		}
		$providers[] = new YoastSitemapProvider( $this );
		return $providers;
	}

	/**
	 * Register Rank Math SEO sitemap provider cleanly only when Rank Math is active.
	 *
	 * @param mixed $providers Existing external Rank Math providers.
	 * @return mixed
	 */
	public function register_rankmath_provider( mixed $providers ): mixed {
		if ( ! is_array( $providers ) || ! interface_exists( '\RankMath\Sitemap\Providers\Provider' ) ) {
			return $providers;
		}
		$providers['multibasa'] = new RankMathSitemapProvider( $this );
		return $providers;
	}

	/**
	 * Append `xmlns:xhtml="http://www.w3.org/1999/xhtml"` to Yoast/Rank Math `<urlset>` tags.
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
	 * Inject `<xhtml:link rel="alternate" hreflang="..." href="..."/>` inside Yoast `<url>` XML entries.
	 *
	 * @param mixed $output Rendered `<url>...</url>` XML block.
	 * @param mixed $url    Source URL array passed by Yoast renderer.
	 * @return mixed
	 */
	public function inject_hreflang_into_url_xml( mixed $output, mixed $url ): mixed {
		if ( ! is_string( $output ) || ! is_array( $url ) || empty( $url['loc'] ) ) {
			return $output;
		}
		$loc        = (string) $url['loc'];
		$alternates = $this->alternates_by_loc[ $loc ] ?? array();
		if ( empty( $alternates ) ) {
			$alternates = $this->build_alternates_for_url( $loc );
		}
		if ( empty( $alternates ) || str_contains( $output, 'xhtml:link' ) ) {
			return $output;
		}
		$links_xml = $this->format_xhtml_alternate_links( $alternates );
		if ( '' === $links_xml ) {
			return $output;
		}
		if ( str_contains( $output, "\t</url>" ) ) {
			return str_replace( "\t</url>", $links_xml . "\t</url>", $output );
		}
		return str_replace( '</url>', $links_xml . "\t</url>", $output );
	}

	/**
	 * Pass through Rank Math sitemap entries cleanly while preserving alternates cache.
	 *
	 * @param mixed  $url    Sitemap URL array.
	 * @param mixed  $type   Object type.
	 * @param mixed  $object Source object.
	 * @return mixed
	 */
	public function capture_rankmath_entry_alternates( mixed $url, mixed $type = '', mixed $object = null ): mixed {
		unset( $type, $object );
		return $url;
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
				$extra .= "\n<sitemap>\n\t<loc>" . $loc . "</loc>\n";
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
	 * Register rewrite rule for `/multibasa-{lang}-sitemap{n}.xml` only when AIOSEO or SEOPress is active
	 * (Yoast SEO and Rank Math already route `multibasa-*-sitemap*.xml` via their own provider routers).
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
	 * Render RFC-compliant XML sitemap directly for standalone AIOSEO / SEOPress requests.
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

		$locale = $this->resolve_locale_for_code( $code );
		if ( '' === $locale ) {
			if ( function_exists( 'status_header' ) ) {
				status_header( 404 );
			}
			return;
		}

		$page_num = max( 1, absint( get_query_var( 'mlbs_sitemap_page', 1 ) ) );
		$entries  = $this->get_url_entries_for_locale( $locale, $page_num, 1000 );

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
	 * Extract language short code from a Yoast/Rank Math sitemap type string (`multibasa-{code}`).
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
	 * with zero off-by-one gaps across page boundaries.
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
		$remaining    = $max_urls;

		// Virtual index 0: Localized homepage (always first on Page 1).
		if ( 0 === $global_start ) {
			$home_loc  = $this->router->get_url_for_locale( $raw_home, $locale, $raw_home );
			$home_alts = $this->build_alternates_for_url( $raw_home );
			$this->remember_alternates( $home_loc, $home_alts );
			$entries[] = array(
				'loc'        => $home_loc,
				'lastmod'    => $this->get_latest_lastmod(),
				'alternates' => $home_alts,
			);
			--$remaining;
		}

		$post_types  = $this->get_public_post_types();
		$post_total  = $this->count_eligible_posts( $post_types );
		$post_offset = max( 0, $global_start - 1 );

		// Virtual indices 1 .. $post_total: Published public posts, pages, products & CPTs.
		if ( $remaining > 0 && $post_total > 0 && $post_offset < $post_total && ! empty( $post_types ) ) {
			$post_limit = min( $remaining, $post_total - $post_offset );
			$query      = new \WP_Query(
				array(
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
				)
			);

			$front_page_id = ( 'page' === get_option( 'show_on_front' ) ) ? (int) get_option( 'page_on_front', 0 ) : 0;

			foreach ( $query->posts as $post ) {
				if ( ! ( $post instanceof \WP_Post ) ) {
					continue;
				}
				$pid = (int) $post->ID;
				if ( '' !== (string) $post->post_password || $this->router->is_post_excluded( $pid ) ) {
					continue;
				}
				if ( $front_page_id > 0 && $pid === $front_page_id ) {
					continue;
				}
				if ( $this->is_post_noindexed( $pid ) ) {
					continue;
				}

				$permalink = get_permalink( $post );
				if ( ! is_string( $permalink ) || '' === $permalink ) {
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
				--$remaining;
				if ( $remaining <= 0 ) {
					break;
				}
			}
		}

		// Virtual indices ($post_total + 1) .. end: Public non-empty taxonomies (categories, tags, product_cat, etc.).
		if ( $remaining > 0 ) {
			$taxonomies = $this->get_public_taxonomies();
			if ( ! empty( $taxonomies ) ) {
				$term_offset = max( 0, $global_start - 1 - $post_total );
				$terms       = get_terms(
					array(
						'taxonomy'   => $taxonomies,
						'hide_empty' => true,
						'orderby'    => 'term_id',
						'order'      => 'ASC',
						'number'     => $remaining,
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
						--$remaining;
						if ( $remaining <= 0 ) {
							break;
						}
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
		$posts = $this->count_eligible_posts( $this->get_public_post_types() );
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
	 * Detect which XML sitemap engine currently serves this WordPress site.
	 *
	 * @return string One of `yoast`, `rankmath`, `aioseo`, `seopress`, or `core`.
	 */
	public function detect_active_sitemap_engine(): string {
		if ( interface_exists( '\WPSEO_Sitemap_Provider' ) || defined( 'WPSEO_VERSION' ) ) {
			return 'yoast';
		}
		if ( interface_exists( '\RankMath\Sitemap\Providers\Provider' ) || class_exists( '\RankMath' ) ) {
			return 'rankmath';
		}
		if ( defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ) ) {
			return 'aioseo';
		}
		if ( defined( 'SEOPRESS_VERSION' ) ) {
			return 'seopress';
		}
		return 'core';
	}

	/**
	 * Build an admin-safe summary of the active XML sitemap index and per-language child sitemaps.
	 *
	 * @return array{
	 *     enabled: bool,
	 *     engine: string,
	 *     label: string,
	 *     index_url: string,
	 *     language_sitemaps: array<int, array{code: string, locale: string, url: string}>
	 * }
	 */
	public function get_active_sitemap_summary(): array {
		$enabled  = ! empty( $this->settings->get( 'enable_seo', true ) );
		$engine   = $this->detect_active_sitemap_engine();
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

		if ( $enabled ) {
			foreach ( $this->get_target_languages() as $code => $locale ) {
				if ( 'core' === $engine ) {
					$sub_url = $raw_home . 'wp-sitemap-multibasa-' . rawurlencode( $code ) . '-1.xml';
				} else {
					$sub_url = $this->get_standalone_sitemap_url( $code, 1 );
				}
				$lang_list[] = array(
					'code'   => $code,
					'locale' => $locale,
					'url'    => $sub_url,
				);
			}
		}

		return array(
			'enabled'           => $enabled,
			'engine'            => $engine,
			'label'             => $labels[ $engine ] ?? 'WordPress Core',
			'index_url'         => $index_url,
			'language_sitemaps' => $lang_list,
		);
	}

	/**
	 * Build URL for a MultiBasa per-language sitemap file (`multibasa-{code}-sitemap{n}.xml`).
	 *
	 * @param string $code     Target language short code.
	 * @param int    $page_num 1-based page number.
	 * @return string
	 */
	public function get_standalone_sitemap_url( string $code, int $page_num = 1 ): string {
		$suffix   = $page_num > 1 ? (string) $page_num : '';
		$filename = self::SITEMAP_PREFIX . rawurlencode( strtolower( $code ) ) . '-sitemap' . $suffix . '.xml';

		if ( class_exists( '\WPSEO_Sitemaps_Router' ) && method_exists( '\WPSEO_Sitemaps_Router', 'get_base_url' ) ) {
			return (string) \WPSEO_Sitemaps_Router::get_base_url( $filename );
		}
		if ( class_exists( '\RankMath\Sitemap\Router' ) && method_exists( '\RankMath\Sitemap\Router', 'get_base_url' ) ) {
			return (string) \RankMath\Sitemap\Router::get_base_url( $filename );
		}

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
	 * Check whether a post is marked `noindex` by Yoast SEO, Rank Math, AIOSEO, or SEOPress.
	 *
	 * @param int $post_id WordPress post ID.
	 * @return bool
	 */
	public function is_post_noindexed( int $post_id ): bool {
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
		if ( 'yes' === (string) get_post_meta( $post_id, '_seopress_robots_index', true ) ) {
			return true;
		}
		if ( function_exists( 'apply_filters' ) ) {
			return (bool) apply_filters( 'multibasa_sitemap_exclude_post', false, $post_id );
		}
		return false;
	}

	/**
	 * Check whether a taxonomy term is explicitly marked `noindex` by Rank Math or SEOPress.
	 *
	 * @param \WP_Term $term Taxonomy term object.
	 * @return bool
	 */
	private function is_term_noindexed( \WP_Term $term ): bool {
		$tid = (int) $term->term_id;
		if ( function_exists( 'get_term_meta' ) ) {
			$rm_robots = get_term_meta( $tid, 'rank_math_robots', true );
			if ( is_array( $rm_robots ) && in_array( 'noindex', $rm_robots, true ) ) {
				return true;
			}
			if ( 'yes' === (string) get_term_meta( $tid, '_seopress_robots_index', true ) ) {
				return true;
			}
		}
		if ( function_exists( 'apply_filters' ) ) {
			return (bool) apply_filters( 'multibasa_sitemap_exclude_term', false, $term );
		}
		return false;
	}

	/**
	 * Public post types eligible for multilingual XML sitemap indexing.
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
		return is_array( $types ) ? array_values( array_keys( $types ) ) : array();
	}

	/**
	 * Public taxonomies eligible for multilingual XML sitemap indexing.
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
		return is_array( $taxonomies ) ? array_values( array_keys( $taxonomies ) ) : array();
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
	 * Count published non-password posts across eligible public post types.
	 *
	 * @param array<int, string> $post_types Eligible post type slugs.
	 * @return int
	 */
	private function count_eligible_posts( array $post_types ): int {
		if ( empty( $post_types ) ) {
			return 0;
		}
		$query = new \WP_Query(
			array(
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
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

	/**
	 * Sanitize a URL strictly for XML `<loc>` / `<xhtml:link href="...">` output.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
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

	/**
	 * Escape plain text strictly for XML 1.0 attribute/text nodes.
	 *
	 * @param string $text Raw string.
	 * @return string
	 */
	private function escape_xml_text( string $text ): string {
		return htmlspecialchars( $text, ENT_XML1 | ENT_COMPAT, 'UTF-8' );
	}
}
