<?php
/**
 * Rank Math SEO XML Sitemap Provider adapter (`sitemap_index.xml` -> `multibasa-{lang}-sitemap.xml`).
 *
 * Implements Rank Math's official `RankMath\Sitemap\Providers\Provider` interface when Rank Math
 * is active, delegating URL construction and pagination cleanly to `MultilingualSitemapEngine`.
 *
 * @package MultiBasa\Frontend
 */

declare(strict_types=1);

namespace MultiBasa\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! interface_exists( '\RankMath\Sitemap\Providers\Provider' ) ) {
	return;
}

final class RankMathSitemapProvider implements \RankMath\Sitemap\Providers\Provider {

	private MultilingualSitemapEngine $engine;

	public function __construct( MultilingualSitemapEngine $engine ) {
		$this->engine = $engine;
	}

	/**
	 * Check whether this provider handles the requested Rank Math sitemap type (`multibasa-{code}`).
	 *
	 * @param string $type Sitemap type slug.
	 * @return bool
	 */
	public function handles_type( $type ) {
		return '' !== $this->engine->parse_code_from_sitemap_type( (string) $type );
	}

	/**
	 * Return per-language sitemap index entries for Rank Math's `sitemap_index.xml`.
	 *
	 * @param int $max_entries Maximum URLs per sitemap page configured in Rank Math.
	 * @return array<int, array{loc: string, lastmod: string}>
	 */
	public function get_index_links( $max_entries ) {
		$max_entries = max( 1, (int) $max_entries );
		$max_pages   = $this->engine->get_max_pages( $max_entries );
		$lastmod     = $this->engine->get_latest_lastmod();
		$links       = array();

		foreach ( array_keys( $this->engine->get_target_languages() ) as $code ) {
			for ( $page = 1; $page <= $max_pages; $page++ ) {
				$links[] = array(
					'loc'     => $this->engine->get_standalone_sitemap_url( $code, $page ),
					'lastmod' => $lastmod,
				);
			}
		}

		return $links;
	}

	/**
	 * Return paginated localized URL entries for a specific `multibasa-{code}` sitemap page.
	 *
	 * @param string $type         Sitemap type slug (`multibasa-{code}`).
	 * @param int    $max_entries  Maximum URLs per sitemap page.
	 * @param int    $current_page 1-based page number.
	 * @return array<int, array{loc: string, mod: string}>
	 */
	public function get_sitemap_links( $type, $max_entries, $current_page ) {
		$code = $this->engine->parse_code_from_sitemap_type( (string) $type );
		if ( '' === $code ) {
			return array();
		}
		$locale = $this->engine->resolve_locale_for_code( $code );
		if ( '' === $locale ) {
			return array();
		}

		$entries = $this->engine->get_url_entries_for_locale(
			$locale,
			max( 1, (int) $current_page ),
			max( 1, (int) $max_entries )
		);

		$links = array();
		foreach ( $entries as $entry ) {
			$links[] = array(
				'loc' => (string) $entry['loc'],
				'mod' => (string) ( $entry['lastmod'] ?? '' ),
			);
		}

		return $links;
	}
}
