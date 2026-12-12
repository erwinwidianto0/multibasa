<?php
/**
 * Safe reader for theme/plugin `wpml-config.xml` language configuration files.
 *
 * Reads only `custom-fields/custom-field[@action="translate"]` and `admin-texts/key`
 * trees from active themes and active plugins (plus the `multibasa_language_config_files`
 * filter, strictly validated to reside inside `get_theme_root()` or the plugins root resolved via `plugin_dir_path()`).
 *
 * Hardened against XXE (`<!DOCTYPE`/`<!ENTITY` rejected, `LIBXML_NONET | LIBXML_NOCDATA`,
 * never `LIBXML_NOENT`), oversized files (> 512 KB), excessive key counts (> 2,000),
 * and deep nesting (> 6 levels).
 *
 * Note: MultiBasa reads the open `wpml-config.xml` convention shipped by third-party
 * themes and plugins for interoperability; MultiBasa is not affiliated with WPML.
 *
 * @package MultiBasa\Compat
 */

declare(strict_types=1);

namespace MultiBasa\Compat;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LanguageConfigReader {

	public const CACHE_OPTION   = 'mlbs_lang_config_cache';
	public const MAX_FILE_BYTES = 524288;
	public const MAX_KEYS       = 2000;
	public const MAX_DEPTH      = 6;

	/**
	 * Friendly display names for popular theme/plugin directory slugs.
	 *
	 * @var array<string, string>
	 */
	private const KNOWN_LABELS = array(
		'astra'               => 'Astra',
		'blocksy'             => 'Blocksy',
		'kadence'             => 'Kadence',
		'generatepress'       => 'GeneratePress',
		'oceanwp'             => 'OceanWP',
		'neve'                => 'Neve',
		'hello-elementor'     => 'Hello Elementor',
		'elementor'           => 'Elementor',
		'woocommerce'         => 'WooCommerce',
		'wordpress-seo'       => 'Yoast SEO',
		'seo-by-rank-math'    => 'Rank Math',
		'all-in-one-seo-pack' => 'All in One SEO',
		'cookie-law-info'     => 'CookieYes',
		'contact-form-7'      => 'Contact Form 7',
		'wpforms-lite'        => 'WPForms',
		'fluentform'          => 'Fluent Forms',
		'popup-maker'         => 'Popup Maker',
		'smart-slider-3'      => 'Smart Slider 3',
	);

	/**
	 * Request-scoped parsed configuration cache.
	 *
	 * @var ?array<string, mixed>
	 */
	private ?array $memory_cache = null;

	/**
	 * Register cache-invalidation hooks on theme/plugin activation or upgrades.
	 */
	public function register_hooks(): void {
		if ( ! function_exists( 'add_action' ) ) {
			return;
		}
		add_action( 'switch_theme', array( $this, 'invalidate_cache' ) );
		add_action( 'activated_plugin', array( $this, 'invalidate_cache' ) );
		add_action( 'deactivated_plugin', array( $this, 'invalidate_cache' ) );
		add_action( 'upgrader_process_complete', array( $this, 'invalidate_cache' ) );
	}

	/**
	 * Invalidate both in-memory and persistent option caches.
	 */
	public function invalidate_cache(): void {
		$this->memory_cache = null;
		if ( function_exists( 'delete_option' ) ) {
			delete_option( self::CACHE_OPTION );
		}
	}

	/**
	 * Return merged parsed configuration for all active themes and plugins (cached).
	 *
	 * @param bool $force_refresh Skip caches and rebuild from disk.
	 * @return array{
	 *     sig: string,
	 *     files: array<int, array{slug: string, label: string, basename: string, admin_texts_count: int, custom_fields_count: int}>,
	 *     custom_fields: array<int, string>,
	 *     admin_texts: array<string, array{source: string, tree: true|array<string, mixed>}>
	 * }
	 */
	public function get_config( bool $force_refresh = false ): array {
		if ( ! $force_refresh && null !== $this->memory_cache ) {
			return $this->memory_cache;
		}

		$discovered = $this->discover_files();
		$sig        = $this->build_signature( $discovered );

		if ( ! $force_refresh && function_exists( 'get_option' ) ) {
			$cached = get_option( self::CACHE_OPTION, array() );
			if ( is_array( $cached ) && (string) ( $cached['sig'] ?? '' ) === $sig && isset( $cached['admin_texts'], $cached['custom_fields'], $cached['files'] ) ) {
				$this->memory_cache = $cached;
				return $cached;
			}
		}

		$merged_custom_fields = array();
		$merged_admin_texts   = array();
		$files_meta           = array();
		$total_key_budget     = self::MAX_KEYS;

		$template_slug   = function_exists( 'get_template' ) ? (string) get_template() : '';
		$stylesheet_slug = function_exists( 'get_stylesheet' ) ? (string) get_stylesheet() : '';
		$is_child_theme  = '' !== $template_slug && '' !== $stylesheet_slug && $template_slug !== $stylesheet_slug;

		foreach ( $discovered as $entry ) {
			$xml_raw = $this->read_local_file( $entry['path'] );
			if ( null === $xml_raw ) {
				continue;
			}

			$parsed = self::parse_xml_string( $xml_raw, $entry['label'], $total_key_budget );
			if ( ! $parsed['ok'] ) {
				continue;
			}

			foreach ( $parsed['custom_fields'] as $cf_key ) {
				$merged_custom_fields[ $cf_key ] = $cf_key;
			}

			$opt_count = 0;
			foreach ( $parsed['admin_texts'] as $opt_name => $tree ) {
				$this->merge_admin_option( $merged_admin_texts, $opt_name, $entry['label'], $tree );
				$opt_count += self::count_tree_leaves( $tree );

				// When a child theme is active, also map parent theme_mods_{template} -> theme_mods_{stylesheet}.
				if ( $is_child_theme && ! empty( $entry['is_parent_theme'] ) && 'theme_mods_' . $template_slug === $opt_name ) {
					$this->merge_admin_option( $merged_admin_texts, 'theme_mods_' . $stylesheet_slug, $entry['label'], $tree );
				}
			}

			$total_key_budget = max( 0, $total_key_budget - $parsed['keys_used'] );

			$files_meta[] = array(
				'slug'                => $entry['slug'],
				'label'               => $entry['label'],
				'basename'            => basename( $entry['path'] ),
				'admin_texts_count'   => $opt_count,
				'custom_fields_count' => count( $parsed['custom_fields'] ),
			);
		}

		$result = array(
			'sig'           => $sig,
			'files'         => $files_meta,
			'custom_fields' => array_values( $merged_custom_fields ),
			'admin_texts'   => $merged_admin_texts,
		);

		$this->memory_cache = $result;
		if ( function_exists( 'update_option' ) ) {
			update_option( self::CACHE_OPTION, $result, false );
		}

		return $result;
	}

	/**
	 * Return post meta keys declared with `action="translate"` across active language config files.
	 *
	 * @return array<int, string>
	 */
	public function get_custom_field_keys(): array {
		$cfg = $this->get_config();
		return is_array( $cfg['custom_fields'] ?? null ) ? array_values( $cfg['custom_fields'] ) : array();
	}

	/**
	 * Return merged `admin-texts` option definitions keyed by WordPress option name.
	 *
	 * @return array<string, array{source: string, tree: true|array<string, mixed>}>
	 */
	public function get_admin_text_options(): array {
		$cfg = $this->get_config();
		return is_array( $cfg['admin_texts'] ?? null ) ? $cfg['admin_texts'] : array();
	}

	/**
	 * Return compact summary payload for the Overview Compatibility card.
	 *
	 * @return array{
	 *     files_count: int,
	 *     admin_texts_count: int,
	 *     custom_fields_count: int,
	 *     files: array<int, array{slug: string, label: string, basename: string, admin_texts_count: int, custom_fields_count: int}>
	 * }
	 */
	public function summary(): array {
		$cfg      = $this->get_config();
		$files    = is_array( $cfg['files'] ?? null ) ? $cfg['files'] : array();
		$opt_keys = 0;
		foreach ( $files as $f ) {
			$opt_keys += (int) ( $f['admin_texts_count'] ?? 0 );
		}

		return array(
			'files_count'         => count( $files ),
			'admin_texts_count'   => $opt_keys,
			'custom_fields_count' => count( (array) ( $cfg['custom_fields'] ?? array() ) ),
			'files'               => $files,
		);
	}

	/**
	 * Parse a `wpml-config.xml` string safely (pure function, zero filesystem side effects).
	 *
	 * @param string $xml          Raw XML string.
	 * @param string $source_label Optional label for diagnostics.
	 * @param int    $max_keys     Maximum total keys to read from this document.
	 * @return array{
	 *     ok: bool,
	 *     error: string,
	 *     source: string,
	 *     keys_used: int,
	 *     custom_fields: array<int, string>,
	 *     admin_texts: array<string, true|array<string, mixed>>
	 * }
	 */
	public static function parse_xml_string( string $xml, string $source_label = '', int $max_keys = self::MAX_KEYS ): array {
		$empty = array(
			'ok'            => false,
			'error'         => '',
			'source'        => $source_label,
			'keys_used'     => 0,
			'custom_fields' => array(),
			'admin_texts'   => array(),
		);

		if ( '' === trim( $xml ) ) {
			$empty['error'] = 'empty';
			return $empty;
		}
		if ( strlen( $xml ) > self::MAX_FILE_BYTES ) {
			$empty['error'] = 'too_large';
			return $empty;
		}
		if ( 1 === preg_match( '/<!(?:DOCTYPE|ENTITY)\b/i', $xml ) ) {
			$empty['error'] = 'doctype_rejected';
			return $empty;
		}
		if ( ! function_exists( 'simplexml_load_string' ) ) {
			$empty['error'] = 'simplexml_missing';
			return $empty;
		}

		$prev = libxml_use_internal_errors( true );
		$doc  = simplexml_load_string( $xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		if ( false === $doc || ! ( $doc instanceof \SimpleXMLElement ) ) {
			$empty['error'] = 'invalid_xml';
			return $empty;
		}

		$custom_fields = array();
		$admin_texts   = array();
		$keys_used     = 0;
		$limit         = max( 0, min( self::MAX_KEYS, $max_keys ) );

		// Parse <custom-fields><custom-field action="translate">meta_key</custom-field></custom-fields>.
		if ( isset( $doc->{'custom-fields'} ) ) {
			foreach ( $doc->{'custom-fields'}->{'custom-field'} as $cf_node ) {
				if ( $keys_used >= $limit ) {
					break;
				}
				$action = strtolower( trim( (string) ( $cf_node['action'] ?? '' ) ) );
				if ( 'translate' !== $action ) {
					continue;
				}
				$meta_key = trim( (string) $cf_node );
				if ( '' === $meta_key || strlen( $meta_key ) > 120 ) {
					continue;
				}
				if ( 1 !== preg_match( '/^[a-zA-Z0-9_.*:-]+$/', $meta_key ) ) {
					continue;
				}
				$custom_fields[ $meta_key ] = $meta_key;
				++$keys_used;
			}
		}

		// Parse <admin-texts><key name="option_name">...</key></admin-texts>.
		if ( isset( $doc->{'admin-texts'} ) ) {
			foreach ( $doc->{'admin-texts'}->key as $opt_node ) {
				if ( $keys_used >= $limit ) {
					break;
				}
				$opt_name = trim( (string) ( $opt_node['name'] ?? '' ) );
				if ( ! self::is_valid_key_segment( $opt_name ) || str_contains( $opt_name, '*' ) ) {
					continue;
				}
				$children = $opt_node->key;
				if ( count( $children ) === 0 ) {
					$admin_texts[ $opt_name ] = true;
					++$keys_used;
				} else {
					$subtree = self::parse_key_children( $children, 1, $keys_used, $limit );
					if ( ! empty( $subtree ) ) {
						if ( isset( $admin_texts[ $opt_name ] ) && is_array( $admin_texts[ $opt_name ] ) ) {
							$admin_texts[ $opt_name ] = self::merge_trees( $admin_texts[ $opt_name ], $subtree );
						} else {
							$admin_texts[ $opt_name ] = $subtree;
						}
					}
				}
			}
		}

		return array(
			'ok'            => true,
			'error'         => '',
			'source'        => $source_label,
			'keys_used'     => $keys_used,
			'custom_fields' => array_values( $custom_fields ),
			'admin_texts'   => $admin_texts,
		);
	}

	/**
	 * Validate that a candidate XML file path resolves inside one of the allowed roots.
	 *
	 * @param string             $path          Candidate file path.
	 * @param array<int, string> $allowed_roots Allowed base directories (e.g., theme root, plugins dir).
	 * @return ?string Canonical realpath if allowed, or null if rejected.
	 */
	public static function validate_allowed_path( string $path, array $allowed_roots ): ?string {
		$trimmed = trim( $path );
		if ( '' === $trimmed || str_contains( $trimmed, "\0" ) ) {
			return null;
		}
		$real = realpath( $trimmed );
		if ( false === $real || ! is_file( $real ) || ! is_readable( $real ) ) {
			return null;
		}
		if ( ! str_ends_with( strtolower( $real ), '.xml' ) ) {
			return null;
		}
		$size = filesize( $real );
		if ( false === $size || $size <= 0 || $size > self::MAX_FILE_BYTES ) {
			return null;
		}

		foreach ( $allowed_roots as $root ) {
			if ( '' === trim( $root ) ) {
				continue;
			}
			$real_root = realpath( $root );
			if ( false === $real_root ) {
				continue;
			}
			$prefix = rtrim( $real_root, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
			if ( str_starts_with( $real, $prefix ) ) {
				return $real;
			}
		}

		return null;
	}

	/**
	 * Check whether an array key matches a pattern segment from `wpml-config.xml` (exact, `*`, or glob like `pt_*_title`).
	 */
	public static function match_key_pattern( string $pattern, string $actual_key ): bool {
		if ( '*' === $pattern ) {
			return true;
		}
		if ( ! str_contains( $pattern, '*' ) ) {
			return $pattern === $actual_key;
		}
		$quoted = preg_quote( $pattern, '/' );
		$regex  = '/^' . str_replace( '\*', '.*', $quoted ) . '$/s';
		return 1 === preg_match( $regex, $actual_key );
	}

	/**
	 * Recursively parse `<key name="...">` children up to MAX_DEPTH and remaining key budget.
	 *
	 * @param \SimpleXMLElement $nodes     Child key elements.
	 * @param int               $depth     Current nesting depth (1-based).
	 * @param int               $keys_used Running key count (by reference).
	 * @param int               $limit     Maximum key count allowed.
	 * @return array<string, true|array<string, mixed>>
	 */
	private static function parse_key_children( \SimpleXMLElement $nodes, int $depth, int &$keys_used, int $limit ): array {
		if ( $depth > self::MAX_DEPTH || $keys_used >= $limit ) {
			return array();
		}

		$tree = array();
		foreach ( $nodes as $node ) {
			if ( $keys_used >= $limit ) {
				break;
			}
			$name = trim( (string) ( $node['name'] ?? '' ) );
			if ( ! self::is_valid_key_segment( $name ) ) {
				continue;
			}

			$children = $node->key;
			if ( count( $children ) === 0 ) {
				if ( ! isset( $tree[ $name ] ) ) {
					$tree[ $name ] = true;
					++$keys_used;
				}
			} elseif ( $depth < self::MAX_DEPTH ) {
				$sub = self::parse_key_children( $children, $depth + 1, $keys_used, $limit );
				if ( ! empty( $sub ) ) {
					if ( isset( $tree[ $name ] ) && is_array( $tree[ $name ] ) ) {
						$tree[ $name ] = self::merge_trees( $tree[ $name ], $sub );
					} else {
						$tree[ $name ] = $sub;
					}
				}
			}
		}

		return $tree;
	}

	/**
	 * Validate a `<key name="...">` segment name.
	 */
	private static function is_valid_key_segment( string $name ): bool {
		if ( '' === $name || strlen( $name ) > 120 ) {
			return false;
		}
		return 1 === preg_match( '/^[a-zA-Z0-9_.*:\/-]+$/', $name );
	}

	/**
	 * Deep-merge two admin-text key trees.
	 *
	 * @param array<string, mixed> $base Base tree.
	 * @param array<string, mixed> $add  Incoming tree.
	 * @return array<string, mixed>
	 */
	private static function merge_trees( array $base, array $add ): array {
		foreach ( $add as $k => $v ) {
			if ( isset( $base[ $k ] ) && is_array( $base[ $k ] ) && is_array( $v ) ) {
				$base[ $k ] = self::merge_trees( $base[ $k ], $v );
			} elseif ( ! isset( $base[ $k ] ) || is_array( $v ) ) {
				$base[ $k ] = $v;
			}
		}
		return $base;
	}

	/**
	 * Merge one option definition into the merged admin-texts map.
	 *
	 * @param array<string, array{source: string, tree: true|array<string, mixed>}> $target   Target map (by reference).
	 * @param string                                                                 $opt_name Option name.
	 * @param string                                                                 $label    Source label.
	 * @param true|array<string, mixed>                                              $tree     Option tree.
	 */
	private function merge_admin_option( array &$target, string $opt_name, string $label, bool|array $tree ): void {
		if ( ! isset( $target[ $opt_name ] ) ) {
			$target[ $opt_name ] = array(
				'source' => $label,
				'tree'   => $tree,
			);
			return;
		}
		if ( is_array( $target[ $opt_name ]['tree'] ) && is_array( $tree ) ) {
			$target[ $opt_name ]['tree'] = self::merge_trees( $target[ $opt_name ]['tree'], $tree );
		} elseif ( is_array( $tree ) ) {
			$target[ $opt_name ]['tree'] = $tree;
		}
	}

	/**
	 * Count leaf declarations in a parsed option key tree.
	 *
	 * @param true|array<string, mixed> $tree Option tree.
	 */
	private static function count_tree_leaves( bool|array $tree ): int {
		if ( true === $tree ) {
			return 1;
		}
		$count = 0;
		foreach ( $tree as $val ) {
			if ( true === $val ) {
				++$count;
			} elseif ( is_array( $val ) ) {
				$count += self::count_tree_leaves( $val );
			}
		}
		return $count;
	}

	/**
	 * Resolve the plugins root directory via the WordPress `plugin_dir_path()` API.
	 */
	private function resolve_plugins_root_dir(): string {
		if ( defined( 'MLBS_FILE' ) && function_exists( 'plugin_dir_path' ) ) {
			return dirname( rtrim( (string) plugin_dir_path( MLBS_FILE ), '/\\' ) );
		}
		if ( defined( 'MLBS_DIR' ) ) {
			return dirname( rtrim( (string) MLBS_DIR, '/\\' ) );
		}
		return '';
	}

	/**
	 * Discover validated `wpml-config.xml` files from active themes, active plugins, and filter.
	 *
	 * @return array<int, array{path: string, slug: string, label: string, is_parent_theme: bool}>
	 */
	private function discover_files(): array {
		$allowed_roots = array();
		$plugins_root  = $this->resolve_plugins_root_dir();
		if ( function_exists( 'get_theme_root' ) ) {
			$allowed_roots[] = (string) get_theme_root();
		}
		if ( '' !== $plugins_root ) {
			$allowed_roots[] = $plugins_root;
		}
		if ( empty( $allowed_roots ) ) {
			return array();
		}

		$candidates = array();

		if ( function_exists( 'get_template_directory' ) && function_exists( 'get_template' ) ) {
			$tpl_dir  = rtrim( (string) get_template_directory(), '/\\' );
			$tpl_slug = (string) get_template();
			if ( '' !== $tpl_dir ) {
				$allowed_roots[] = $tpl_dir;
			}
			$candidates[] = array(
				'path'            => $tpl_dir . '/wpml-config.xml',
				'slug'            => $tpl_slug,
				'label'           => $this->resolve_theme_label( $tpl_slug ),
				'is_parent_theme' => true,
			);
		}
		if ( function_exists( 'get_stylesheet_directory' ) && function_exists( 'get_stylesheet' ) && function_exists( 'get_template_directory' ) ) {
			$child_dir = rtrim( (string) get_stylesheet_directory(), '/\\' );
			if ( '' !== $child_dir && $child_dir !== rtrim( (string) get_template_directory(), '/\\' ) ) {
				$child_slug      = (string) get_stylesheet();
				$allowed_roots[] = $child_dir;
				$candidates[]    = array(
					'path'            => $child_dir . '/wpml-config.xml',
					'slug'            => $child_slug,
					'label'           => $this->resolve_theme_label( $child_slug ),
					'is_parent_theme' => false,
				);
			}
		}

		$plugin_files = array();
		if ( function_exists( 'get_option' ) ) {
			$active = get_option( 'active_plugins', array() );
			if ( is_array( $active ) ) {
				foreach ( $active as $pf ) {
					if ( is_string( $pf ) && '' !== $pf ) {
						$plugin_files[ $pf ] = $pf;
					}
				}
			}
		}
		if ( function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_site_option' ) ) {
			$network = get_site_option( 'active_sitewide_plugins', array() );
			if ( is_array( $network ) ) {
				foreach ( array_keys( $network ) as $pf ) {
					if ( is_string( $pf ) && '' !== $pf ) {
						$plugin_files[ $pf ] = $pf;
					}
				}
			}
		}

		if ( '' !== $plugins_root ) {
			foreach ( $plugin_files as $pf ) {
				$dir = dirname( $pf );
				if ( '' === $dir || '.' === $dir ) {
					continue;
				}
				$plugin_dir      = rtrim( $plugins_root, '/\\' ) . '/' . $dir;
				$allowed_roots[] = $plugin_dir;
				$candidates[]    = array(
					'path'            => $plugin_dir . '/wpml-config.xml',
					'slug'            => $dir,
					'label'           => self::humanize_slug( $dir ),
					'is_parent_theme' => false,
				);
			}
		}

		// Allow third-party themes/plugins to register additional config paths (still strictly validated inside roots).
		if ( function_exists( 'apply_filters' ) ) {
			$extra = (array) apply_filters( 'multibasa_language_config_files', array() );
			foreach ( $extra as $k => $v ) {
				if ( is_string( $v ) && '' !== trim( $v ) ) {
					$p_slug = basename( dirname( $v ) );
					$candidates[] = array(
						'path'            => $v,
						'slug'            => $p_slug,
						'label'           => is_string( $k ) && '' !== trim( $k ) ? trim( $k ) : self::humanize_slug( $p_slug ),
						'is_parent_theme' => false,
					);
				}
			}
		}

		$validated = array();
		$seen      = array();
		foreach ( $candidates as $cand ) {
			$real = self::validate_allowed_path( (string) $cand['path'], $allowed_roots );
			if ( null === $real || isset( $seen[ $real ] ) ) {
				continue;
			}
			$seen[ $real ] = true;
			$validated[]   = array(
				'path'            => $real,
				'slug'            => (string) $cand['slug'],
				'label'           => (string) $cand['label'],
				'is_parent_theme' => ! empty( $cand['is_parent_theme'] ),
			);
		}

		return $validated;
	}

	/**
	 * Build deterministic cache signature from active themes, version, and validated file metadata.
	 *
	 * @param array<int, array{path: string, slug: string, label: string, is_parent_theme: bool}> $files Validated files.
	 */
	private function build_signature( array $files ): string {
		$parts = array(
			defined( 'MLBS_VERSION' ) ? (string) MLBS_VERSION : '1.0.0',
			function_exists( 'get_template' ) ? (string) get_template() : '',
			function_exists( 'get_stylesheet' ) ? (string) get_stylesheet() : '',
		);
		foreach ( $files as $f ) {
			$mtime   = filemtime( $f['path'] );
			$size    = filesize( $f['path'] );
			$parts[] = $f['path'] . ':' . ( false !== $mtime ? (string) $mtime : '0' ) . ':' . ( false !== $size ? (string) $size : '0' );
		}
		return hash( 'sha256', implode( '|', $parts ) );
	}

	/**
	 * Read local XML file via WP_Filesystem_Direct for PCP compliance.
	 */
	private function read_local_file( string $real_path ): ?string {
		if ( ! class_exists( '\WP_Filesystem_Base' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		}
		if ( ! class_exists( '\WP_Filesystem_Direct' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		}
		if ( class_exists( '\WP_Filesystem_Direct' ) ) {
			$fs      = new \WP_Filesystem_Direct( null );
			$content = $fs->get_contents( $real_path );
			return is_string( $content ) ? $content : null;
		}
		return null;
	}

	/**
	 * Resolve a friendly display name for a theme slug.
	 */
	private function resolve_theme_label( string $slug ): string {
		if ( isset( self::KNOWN_LABELS[ $slug ] ) ) {
			return self::KNOWN_LABELS[ $slug ];
		}
		if ( function_exists( 'wp_get_theme' ) ) {
			$theme = wp_get_theme( $slug );
			if ( is_object( $theme ) && method_exists( $theme, 'get' ) ) {
				$name = trim( (string) $theme->get( 'Name' ) );
				if ( '' !== $name ) {
					return $name;
				}
			}
		}
		return self::humanize_slug( $slug );
	}

	/**
	 * Convert a directory slug into a readable label.
	 */
	private static function humanize_slug( string $slug ): string {
		$clean = strtolower( trim( $slug ) );
		if ( isset( self::KNOWN_LABELS[ $clean ] ) ) {
			return self::KNOWN_LABELS[ $clean ];
		}
		return ucwords( str_replace( array( '-', '_' ), ' ', $clean ) );
	}
}
