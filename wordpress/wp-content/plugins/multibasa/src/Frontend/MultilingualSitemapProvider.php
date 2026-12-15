<?php
/**
 * WordPress Core Multilingual XML Sitemap Provider (/wp-sitemap.xml -> /wp-sitemap-multibasa-{lang}-1.xml).
 *
 * Delegates URL generation, noindex filtering, taxonomy inclusion, and off-by-one-free
 * offset pagination to `MultilingualSitemapEngine`.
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

	private MultilingualSitemapEngine $engine;

	public function __construct(
		Settings $settings,
		TranslationRepo $translations,
		Router $router,
		?MultilingualSitemapEngine $engine = null
	) {
		$this->name        = 'multibasa';
		$this->object_type = 'multibasa';
		$this->engine      = $engine ?? new MultilingualSitemapEngine( $settings, $translations, $router );
	}

	/**
	 * Expose one sitemap subtype per active target language code (e.g., `id`, `ja`, `ar`, `ko`).
	 *
	 * @return array<string, array{locale: string, code: string}>
	 */
	public function get_object_subtypes() {
		$subtypes = array();
		foreach ( $this->engine->get_target_languages() as $code => $locale ) {
			$subtypes[ $code ] = array(
				'locale' => $locale,
				'code'   => $code,
			);
		}
		return $subtypes;
	}

	/**
	 * Return localized URLs (homepage + published public posts/pages/CPTs + public taxonomies)
	 * for the requested language subtype and page.
	 *
	 * @param int    $page_num       1-based page number.
	 * @param string $object_subtype Active target language short code (e.g. 'ja', 'id', 'ar').
	 * @return array<int, array{loc: string, lastmod?: string}>
	 */
	public function get_url_list( $page_num, $object_subtype = '' ) {
		$locale = $this->engine->resolve_locale_for_code( (string) $object_subtype );
		if ( '' === $locale ) {
			return array();
		}

		$max_urls = function_exists( 'wp_sitemaps_get_max_urls' ) ? (int) wp_sitemaps_get_max_urls( $this->object_type ) : 2000;
		$entries  = $this->engine->get_url_entries_for_locale( $locale, max( 1, (int) $page_num ), max( 1, $max_urls ) );
		$url_list = array();

		foreach ( $entries as $entry ) {
			$row = array( 'loc' => (string) $entry['loc'] );
			if ( ! empty( $entry['lastmod'] ) ) {
				$row['lastmod'] = (string) $entry['lastmod'];
			}
			$url_list[] = $row;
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
		$locale = $this->engine->resolve_locale_for_code( (string) $object_subtype );
		if ( '' === $locale ) {
			return 0;
		}

		$max_urls = function_exists( 'wp_sitemaps_get_max_urls' ) ? (int) wp_sitemaps_get_max_urls( $this->object_type ) : 2000;
		return $this->engine->get_max_pages( max( 1, $max_urls ) );
	}
}
