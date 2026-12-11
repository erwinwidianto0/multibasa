<?php
/**
 * Bundled compatibility profile registry for popular WordPress themes & plugins.
 *
 * All profiles are static bundled PHP data arrays (zero remote fetching — WP.org Guideline #8)
 * and lazily evaluated per request against active themes, constants, functions, and loaded classes.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

namespace MultiBasa\Compat;

use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CompatRegistry {

	/**
	 * Static manifest of verified bundled compatibility profiles (zero dynamic include).
	 *
	 * @var array<int, string>
	 */
	private const BUNDLED_PROFILE_SLUGS = array(
		'aioseo',
		'astra',
		'blocksy',
		'contact-form-7',
		'cookieyes',
		'core-block-themes',
		'elementor',
		'fluentform',
		'generatepress',
		'generic-sliders',
		'hello-elementor',
		'kadence',
		'neve',
		'oceanwp',
		'popup-maker',
		'rank-math',
		'smart-slider-3',
		'woocommerce',
		'wpforms-lite',
		'yoast-seo',
	);

	/** @var array<int, array<string, mixed>>|null */
	private ?array $all_cache = null;

	/** @var array<int, array<string, mixed>>|null */
	private ?array $active_cache = null;

	/**
	 * Reset in-memory caches (useful after theme switch or in tests).
	 */
	public function reset_cache(): void {
		$this->all_cache    = null;
		$this->active_cache = null;
	}

	/**
	 * Load one static bundled profile by explicit literal path (no dynamic PHP include).
	 *
	 * @param string $slug Bundled profile slug.
	 * @return mixed
	 */
	private static function load_bundled_profile( string $slug ): mixed {
		return match ( $slug ) {
			'aioseo'            => require __DIR__ . '/profiles/aioseo.php',
			'astra'             => require __DIR__ . '/profiles/astra.php',
			'blocksy'           => require __DIR__ . '/profiles/blocksy.php',
			'contact-form-7'    => require __DIR__ . '/profiles/contact-form-7.php',
			'cookieyes'         => require __DIR__ . '/profiles/cookieyes.php',
			'core-block-themes' => require __DIR__ . '/profiles/core-block-themes.php',
			'elementor'         => require __DIR__ . '/profiles/elementor.php',
			'fluentform'        => require __DIR__ . '/profiles/fluentform.php',
			'generatepress'     => require __DIR__ . '/profiles/generatepress.php',
			'generic-sliders'   => require __DIR__ . '/profiles/generic-sliders.php',
			'hello-elementor'   => require __DIR__ . '/profiles/hello-elementor.php',
			'kadence'           => require __DIR__ . '/profiles/kadence.php',
			'neve'              => require __DIR__ . '/profiles/neve.php',
			'oceanwp'           => require __DIR__ . '/profiles/oceanwp.php',
			'popup-maker'       => require __DIR__ . '/profiles/popup-maker.php',
			'rank-math'         => require __DIR__ . '/profiles/rank-math.php',
			'smart-slider-3'    => require __DIR__ . '/profiles/smart-slider-3.php',
			'woocommerce'       => require __DIR__ . '/profiles/woocommerce.php',
			'wpforms-lite'      => require __DIR__ . '/profiles/wpforms-lite.php',
			'yoast-seo'         => require __DIR__ . '/profiles/yoast-seo.php',
			default             => null,
		};
	}

	/**
	 * Load and validate every bundled compatibility profile from the static manifest.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function all_profiles(): array {
		if ( null !== $this->all_cache ) {
			return $this->all_cache;
		}
		$out      = array();
		$seen_ids = array();
		foreach ( self::BUNDLED_PROFILE_SLUGS as $slug ) {
			$raw = self::load_bundled_profile( $slug );
			if ( ! is_array( $raw ) ) {
				continue;
			}
			$valid = self::validate_profile( $raw );
			if ( null === $valid || isset( $seen_ids[ $valid['id'] ] ) ) {
				continue;
			}
			$seen_ids[ $valid['id'] ] = true;
			$out[]                    = $valid;
		}
		$this->all_cache = $out;
		return $out;
	}

	/**
	 * Return validated profiles matching the currently active theme/plugins (plus generic profiles).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function active_profiles(): array {
		if ( null !== $this->active_cache ) {
			return $this->active_cache;
		}
		$active = array();
		foreach ( $this->all_profiles() as $profile ) {
			$detect = is_array( $profile['detect'] ?? null ) ? $profile['detect'] : array();
			if ( self::matches( $detect ) ) {
				$active[] = $profile;
			}
		}
		$this->active_cache = $active;
		return $active;
	}

	/**
	 * Return simple exclusion selectors declared by all active profiles.
	 *
	 * @return array<int, string>
	 */
	public function excluded_selectors(): array {
		$out = array();
		foreach ( $this->active_profiles() as $p ) {
			foreach ( (array) ( $p['exclude'] ?? array() ) as $sel ) {
				if ( '' !== $sel && ! in_array( $sel, $out, true ) ) {
					$out[] = $sel;
				}
			}
		}
		return $out;
	}

	/**
	 * Return extra safe `aria-*`/`data-*` attributes declared by all active profiles.
	 *
	 * @return array<int, string>
	 */
	public function extra_attributes(): array {
		$raw = array();
		foreach ( $this->active_profiles() as $p ) {
			foreach ( (array) ( $p['attributes'] ?? array() ) as $attr ) {
				$raw[] = (string) $attr;
			}
		}
		return Settings::clean_attribute_list( $raw );
	}

	/**
	 * Build sanitized client payload for the Live Editor shell and preview bridge.
	 *
	 * @param string $ui_lang Admin UI language (`id` or `en`).
	 * @return array<string, mixed>
	 */
	public function bridge_config( string $ui_lang = 'id' ): array {
		$lang        = 'en' === $ui_lang ? 'en' : 'id';
		$header_sels = array();
		$footer_sels = array();
		$sub_regions = array();
		$clones      = array();
		$toggles     = array();
		$seen_toggle = array();

		foreach ( $this->active_profiles() as $p ) {
			$regions = is_array( $p['regions'] ?? null ) ? $p['regions'] : array();
			foreach ( (array) ( $regions['header'] ?? array() ) as $h ) {
				if ( ! in_array( $h, $header_sels, true ) ) {
					$header_sels[] = $h;
				}
			}
			foreach ( (array) ( $regions['footer'] ?? array() ) as $f ) {
				if ( ! in_array( $f, $footer_sels, true ) ) {
					$footer_sels[] = $f;
				}
			}
			foreach ( (array) ( $p['sub_regions'] ?? array() ) as $sel => $info ) {
				if ( ! is_string( $sel ) || ! is_array( $info ) ) {
					continue;
				}
				$lbl = is_array( $info['label'] ?? null )
					? (string) ( $info['label'][ $lang ] ?? $info['label']['en'] ?? $info['label']['id'] ?? '' )
					: (string) ( $info['label'] ?? '' );
				$sub_regions[] = array(
					'selector' => $sel,
					'region'   => in_array( (string) ( $info['region'] ?? 'content' ), array( 'header', 'footer', 'sidebar', 'content', 'media' ), true )
						? (string) $info['region']
						: 'content',
					'label'    => $lbl,
				);
			}
			foreach ( (array) ( $p['clones'] ?? array() ) as $cl ) {
				if ( ! in_array( $cl, $clones, true ) ) {
					$clones[] = $cl;
				}
			}
			foreach ( (array) ( $p['toggles'] ?? array() ) as $tg ) {
				if ( ! is_array( $tg ) || empty( $tg['key'] ) || empty( $tg['open'] ) ) {
					continue;
				}
				$t_key = $p['id'] . ':' . (string) $tg['key'];
				if ( isset( $seen_toggle[ $t_key ] ) ) {
					continue;
				}
				$seen_toggle[ $t_key ] = true;
				$t_label               = is_array( $tg['label'] ?? null )
					? $tg['label']
					: array(
						'id' => (string) ( $tg['label'] ?? $tg['key'] ),
						'en' => (string) ( $tg['label'] ?? $tg['key'] ),
					);
				$toggles[]             = array(
					'key'       => $t_key,
					'profile'   => $p['label'],
					'label'     => $t_label,
					'viewport'  => (string) ( $tg['viewport'] ?? '' ),
					'open'      => (string) $tg['open'],
					'container' => (string) ( $tg['container'] ?? '' ),
				);
			}
		}

		return array(
			'regions'    => array(
				'header' => $header_sels,
				'footer' => $footer_sels,
			),
			'subRegions' => $sub_regions,
			'clones'     => $clones,
			'toggles'    => $toggles,
		);
	}

	/**
	 * Detect active competing translation plugins that may conflict with URL routing or gettext filtering.
	 *
	 * @return array<int, array{slug: string, name: string, version: string}>
	 */
	public static function detect_translation_conflicts(): array {
		$known = array(
			array(
				'slug'     => 'polylang',
				'name'     => 'Polylang',
				'constant' => 'POLYLANG_VERSION',
			),
			array(
				'slug'     => 'translatepress',
				'name'     => 'TranslatePress',
				'constant' => 'TRP_PLUGIN_VERSION',
			),
			array(
				'slug'     => 'weglot',
				'name'     => 'Weglot',
				'constant' => 'WEGLOT_VERSION',
			),
			array(
				'slug'     => 'wpml',
				'name'     => 'WPML',
				'constant' => 'ICL_SITEPRESS_VERSION',
			),
		);
		$found = array();
		foreach ( $known as $item ) {
			if ( defined( $item['constant'] ) ) {
				$found[] = array(
					'slug'    => $item['slug'],
					'name'    => $item['name'],
					'version' => (string) constant( $item['constant'] ),
				);
			}
		}
		return $found;
	}

	/**
	 * Return admin dashboard compatibility summary.
	 *
	 * @return array<string, mixed>
	 */
	public function summary(): array {
		$active_list = array();
		foreach ( $this->active_profiles() as $p ) {
			if ( 'generic' === (string) ( $p['type'] ?? '' ) ) {
				continue;
			}
			$active_list[] = array(
				'id'             => $p['id'],
				'label'          => $p['label'],
				'type'           => $p['type'],
				'tested_version' => (string) ( $p['tested_version'] ?? '' ),
			);
		}
		return array(
			'active_profiles' => $active_list,
			'conflicts'       => self::detect_translation_conflicts(),
		);
	}

	/**
	 * Validate a raw profile array strictly against allowed schema and selector/attribute syntax.
	 *
	 * @param array<string, mixed> $raw Raw profile array.
	 * @return array<string, mixed>|null Sanitized profile or null if invalid.
	 */
	public static function validate_profile( array $raw ): ?array {
		$id    = trim( (string) ( $raw['id'] ?? '' ) );
		$label = trim( (string) ( $raw['label'] ?? '' ) );
		$type  = trim( (string) ( $raw['type'] ?? 'plugin' ) );

		if ( '' === $id || 1 !== preg_match( '/^[a-z0-9-]+$/', $id ) || '' === $label ) {
			return null;
		}
		if ( ! in_array( $type, array( 'theme', 'plugin', 'generic' ), true ) ) {
			return null;
		}

		$exclude = array();
		foreach ( (array) ( $raw['exclude'] ?? array() ) as $sel ) {
			$s = trim( (string) $sel );
			if ( '' === $s ) {
				continue;
			}
			if ( ! self::is_valid_simple_shield_selector( $s ) ) {
				return null;
			}
			$exclude[] = $s;
		}

		$regions = array(
			'header' => array(),
			'footer' => array(),
		);
		if ( is_array( $raw['regions'] ?? null ) ) {
			foreach ( array( 'header', 'footer' ) as $rk ) {
				foreach ( (array) ( $raw['regions'][ $rk ] ?? array() ) as $sel ) {
					$s = trim( (string) $sel );
					if ( '' === $s ) {
						continue;
					}
					if ( ! self::is_valid_css_selector( $s ) ) {
						return null;
					}
					$regions[ $rk ][] = $s;
				}
			}
		}

		$sub_regions = array();
		if ( is_array( $raw['sub_regions'] ?? null ) ) {
			foreach ( $raw['sub_regions'] as $sel => $info ) {
				$s = trim( (string) $sel );
				if ( ! self::is_valid_css_selector( $s ) || ! is_array( $info ) ) {
					return null;
				}
				$sub_regions[ $s ] = $info;
			}
		}

		$clones = array();
		foreach ( (array) ( $raw['clones'] ?? array() ) as $sel ) {
			$s = trim( (string) $sel );
			if ( '' === $s ) {
				continue;
			}
			if ( ! self::is_valid_css_selector( $s ) ) {
				return null;
			}
			$clones[] = $s;
		}

		$toggles = array();
		foreach ( (array) ( $raw['toggles'] ?? array() ) as $tg ) {
			if ( ! is_array( $tg ) ) {
				return null;
			}
			$key       = trim( (string) ( $tg['key'] ?? '' ) );
			$open      = trim( (string) ( $tg['open'] ?? '' ) );
			$container = trim( (string) ( $tg['container'] ?? '' ) );
			$viewport  = trim( (string) ( $tg['viewport'] ?? '' ) );
			if ( '' === $key || 1 !== preg_match( '/^[a-z0-9_-]+$/', $key ) ) {
				return null;
			}
			if ( ! self::is_valid_css_selector( $open ) ) {
				return null;
			}
			if ( '' !== $container && ! self::is_valid_css_selector( $container ) ) {
				return null;
			}
			if ( '' !== $viewport && ! in_array( $viewport, array( 'desktop', 'tablet', 'mobile' ), true ) ) {
				return null;
			}
			$toggles[] = array(
				'key'       => $key,
				'label'     => $tg['label'] ?? $key,
				'viewport'  => $viewport,
				'open'      => $open,
				'container' => $container,
			);
		}

		$raw_attrs = (array) ( $raw['attributes'] ?? array() );
		$attrs     = Settings::clean_attribute_list( $raw_attrs );
		if ( count( $attrs ) !== count( array_filter( array_map( static fn( $v ): string => trim( (string) $v ), $raw_attrs ) ) ) ) {
			return null;
		}

		return array(
			'id'             => $id,
			'label'          => $label,
			'type'           => $type,
			'tested_version' => trim( (string) ( $raw['tested_version'] ?? '' ) ),
			'detect'         => is_array( $raw['detect'] ?? null ) ? $raw['detect'] : array(),
			'regions'        => $regions,
			'sub_regions'    => $sub_regions,
			'toggles'        => $toggles,
			'exclude'        => $exclude,
			'clones'         => $clones,
			'attributes'     => $attrs,
		);
	}

	/**
	 * Match simple selector syntax supported by `OutputFilter::shield_excluded_html_elements()`.
	 */
	public static function is_valid_simple_shield_selector( string $selector ): bool {
		if ( '' === $selector || strlen( $selector ) > 120 ) {
			return false;
		}
		return 1 === preg_match( '/^(?:[a-zA-Z0-9_-]*\[[a-zA-Z0-9_-]+(?:=[\"\']?[^\"\'\]]+[\"\']?)?\]|[a-zA-Z0-9_-]*\.[a-zA-Z0-9_-]+|[a-zA-Z0-9_-]*#[a-zA-Z0-9_-]+)$/', $selector );
	}

	/**
	 * Validate general CSS selector matching `Settings::clean_selector_list()` safety rules.
	 */
	public static function is_valid_css_selector( string $selector ): bool {
		if ( '' === $selector || strlen( $selector ) > 120 ) {
			return false;
		}
		if ( strpbrk( $selector, "\0<>;{}" ) !== false ) {
			return false;
		}
		return 1 === preg_match( '/^[a-zA-Z0-9_.\-#\[\]="\'\s*,:^$~|-]+$/', $selector );
	}

	/**
	 * Evaluate detection rules against active WordPress themes, constants, functions, and loaded classes.
	 *
	 * @param array<string, mixed> $detect Detection definition.
	 */
	private static function matches( array $detect ): bool {
		if ( ! empty( $detect['always'] ) ) {
			return true;
		}
		if ( ! empty( $detect['theme'] ) && function_exists( 'get_template' ) && function_exists( 'get_stylesheet' ) ) {
			$active_themes = array( (string) get_template(), (string) get_stylesheet() );
			if ( ! empty( array_intersect( (array) $detect['theme'], $active_themes ) ) ) {
				return true;
			}
		}
		foreach ( (array) ( $detect['constant'] ?? array() ) as $const_name ) {
			if ( is_string( $const_name ) && '' !== $const_name && defined( $const_name ) ) {
				return true;
			}
		}
		foreach ( (array) ( $detect['function'] ?? array() ) as $fn_name ) {
			if ( is_string( $fn_name ) && '' !== $fn_name && function_exists( $fn_name ) ) {
				return true;
			}
		}
		foreach ( (array) ( $detect['class'] ?? array() ) as $class_name ) {
			if ( is_string( $class_name ) && '' !== $class_name && class_exists( $class_name, false ) ) {
				return true;
			}
		}
		return false;
	}
}
