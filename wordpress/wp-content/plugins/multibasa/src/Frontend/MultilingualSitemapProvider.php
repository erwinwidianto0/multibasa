<?php
/**
 * WordPress Core Multilingual XML Sitemap Provider (/wp-sitemap.xml -> /wp-sitemap-multibasa-{lang}-1.xml).
 *
 * Ensures Googlebot and other search engines discover every localized homepage and published
 * post/page/CPT URL (including translated UTF-8 slugs) across all active target languages.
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

if ( ! class_exists( '\WP_Sitemaps_Provider' ) ) {
	return;
}

final class MultilingualSitemapProvider extends \WP_Sitemaps_Provider {

	private Settings $settings;
	private TranslationRepo $translations;
	private Router $router;

	public function __construct( Settings $settings, TranslationRepo $translations, Router $router ) {
		$this->name         = 'multibasa';
		$this->object_type  = 'multibasa';
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->router       = $router;
	}

	/**
	 * Expose one sitemap subtype per active target language code (e.g., `id`, `ja`, `ar`, `ko`).
	 *
	 * @return array<string, array{locale: string, code: string}>
	 */
	public function get_object_subtypes() {
		$default  = $this->router->get_default_locale();
		$subtypes = array();

		foreach ( $this->router->get_active_language_map() as $code => $locale ) {
			if ( $locale === $default ) {
				continue;
			}
			$subtypes[ $code ] = array(
				'locale' => $locale,
				'code'   => $code,
			);
		}

		return $subtypes;
	}

	/**
	 * Return localized URLs (homepage + published public posts/pages/CPTs) for the requested language subtype and page.
	 *
	 * @param int    $page_num       1-based page number.
	 * @param string $object_subtype Active target language short code (e.g. 'ja', 'id', 'ar').
	 * @return array<int, array{loc: string, lastmod?: string}>
	 */
	public function get_url_list( $page_num, $object_subtype = '' ) {
		$locale = $this->resolve_locale_for_subtype( (string) $object_subtype );
		if ( '' === $locale ) {
			return array();
		}

		$page_num  = max( 1, (int) $page_num );
		$max_urls  = function_exists( 'wp_sitemaps_get_max_urls' ) ? (int) wp_sitemaps_get_max_urls( $this->object_type ) : 2000;
		$per_page  = max( 1, $max_urls - ( 1 === $page_num ? 1 : 0 ) );
		$url_list  = array();
		$raw_home  = trailingslashit( (string) get_option( 'home', home_url( '/' ) ) );

		// Page 1 always includes the localized homepage (e.g., /ja/, /ar/, /id/).
		if ( 1 === $page_num ) {
			$url_list[] = array(
				'loc' => $this->router->get_url_for_locale( $raw_home, $locale, $raw_home ),
			);
		}

		$post_types = $this->get_public_post_types();
		if ( empty( $post_types ) ) {
			return $url_list;
		}

		$query = new \WP_Query(
			array(
				'post_type'              => $post_types,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => $per_page,
				'paged'                  => $page_num,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
			)
		);

		$front_page_id = ( 'page' === get_option( 'show_on_front' ) ) ? (int) get_option( 'page_on_front', 0 ) : 0;

		foreach ( $query->posts as $post ) {
			if ( ! ( $post instanceof \WP_Post ) ) {
				continue;
			}
			// Skip password-protected, excluded, or front-page duplicate items cleanly.
			if ( '' !== (string) $post->post_password || $this->router->is_post_excluded( (int) $post->ID ) ) {
				continue;
			}
			// Avoid duplicating the static front page already emitted as the localized homepage.
			if ( $front_page_id > 0 && (int) $post->ID === $front_page_id ) {
				continue;
			}

			$permalink = get_permalink( $post );
			if ( ! is_string( $permalink ) || '' === $permalink ) {
				continue;
			}

			$loc   = $this->router->get_post_url_for_locale( $post, $locale, $permalink );
			$entry = array( 'loc' => $loc );

			if ( ! empty( $post->post_modified_gmt ) && '0000-00-00 00:00:00' !== $post->post_modified_gmt ) {
				$entry['lastmod'] = gmdate( DATE_W3C, (int) strtotime( $post->post_modified_gmt . ' GMT' ) );
			}

			$url_list[] = $entry;
		}

		return $url_list;
	}

	/**
	 * Compute total sitemap pages for the requested language subtype.
	 *
	 * @param string $object_subtype Active target language short code.
	 * @return int
	 */
	public function get_max_num_pages( $object_subtype = '' ) {
		$locale = $this->resolve_locale_for_subtype( (string) $object_subtype );
		if ( '' === $locale ) {
			return 0;
		}

		$post_types = $this->get_public_post_types();
		if ( empty( $post_types ) ) {
			return 1;
		}

		$max_urls = function_exists( 'wp_sitemaps_get_max_urls' ) ? (int) wp_sitemaps_get_max_urls( $this->object_type ) : 2000;
		$query    = new \WP_Query(
			array(
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);

		$total = (int) $query->found_posts + 1; // +1 for localized homepage.
		return max( 1, (int) ceil( $total / max( 1, $max_urls ) ) );
	}

	/**
	 * Map a sitemap subtype code (e.g., 'ja') back to its active secondary WP locale.
	 */
	private function resolve_locale_for_subtype( string $subtype ): string {
		$map     = $this->router->get_active_language_map();
		$default = $this->router->get_default_locale();
		if ( '' !== $subtype && isset( $map[ $subtype ] ) && $map[ $subtype ] !== $default ) {
			return $map[ $subtype ];
		}
		return '';
	}

	/**
	 * Return publicly viewable post types eligible for XML sitemap indexing
	 * (mirrors WordPress Core `wp_sitemaps_post_types` and excludes builder/template internals).
	 *
	 * @return array<int, string>
	 */
	private function get_public_post_types(): array {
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
}
