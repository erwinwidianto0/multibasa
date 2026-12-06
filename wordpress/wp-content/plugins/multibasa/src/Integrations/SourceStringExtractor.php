<?php
/**
 * Pure-PHP WordPress Gettext Source Code Extractor (Loco-Translate-grade).
 *
 * Extracts translatable strings directly from installed theme/plugin PHP files,
 * `block.json`, and `theme.json` using native `token_get_all()` — zero external
 * binaries and zero dynamic code execution. Enables 100% of WordPress.org
 * themes & plugins (which no longer bundle `.pot` files) to be translated immediately.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Core\LanguageStorage;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SourceStringExtractor {

	private LanguageStorage $storage;

	public function __construct( ?LanguageStorage $storage = null ) {
		$this->storage = $storage ?? new LanguageStorage();
	}

	/**
	 * Directories skipped during recursive scanning for speed and safety.
	 *
	 * @var array<int, string>
	 */
	private const SKIP_DIRS = array(
		'.git',
		'vendor',
		'node_modules',
		'tests',
		'test',
		'dist',
		'languages',
		'lang',
	);

	/**
	 * WordPress PHP gettext functions and their argument map.
	 *
	 * @var array<string, array{msgid: int, plural?: int, context?: int, domain: int}>
	 */
	private const WP_FUNCTIONS = array(
		'__'                            => array( 'msgid' => 0, 'domain' => 1 ),
		'_e'                            => array( 'msgid' => 0, 'domain' => 1 ),
		'esc_html__'                    => array( 'msgid' => 0, 'domain' => 1 ),
		'esc_html_e'                    => array( 'msgid' => 0, 'domain' => 1 ),
		'esc_attr__'                    => array( 'msgid' => 0, 'domain' => 1 ),
		'esc_attr_e'                    => array( 'msgid' => 0, 'domain' => 1 ),
		'translate'                     => array( 'msgid' => 0, 'domain' => 1 ),
		'_x'                            => array( 'msgid' => 0, 'context' => 1, 'domain' => 2 ),
		'_ex'                           => array( 'msgid' => 0, 'context' => 1, 'domain' => 2 ),
		'esc_html_x'                    => array( 'msgid' => 0, 'context' => 1, 'domain' => 2 ),
		'esc_attr_x'                    => array( 'msgid' => 0, 'context' => 1, 'domain' => 2 ),
		'translate_with_gettext_context' => array( 'msgid' => 0, 'context' => 1, 'domain' => 2 ),
		'_n'                            => array( 'msgid' => 0, 'plural' => 1, 'domain' => 3 ),
		'_n_noop'                       => array( 'msgid' => 0, 'plural' => 1, 'domain' => 2 ),
		'_nx'                           => array( 'msgid' => 0, 'plural' => 1, 'context' => 3, 'domain' => 4 ),
		'_nx_noop'                      => array( 'msgid' => 0, 'plural' => 1, 'context' => 2, 'domain' => 3 ),
	);

	/**
	 * Core WordPress frontend template & block files scanned for `default` text-domain strings.
	 *
	 * @var array<int, string>
	 */
	private const CORE_FRONTEND_FILES = array(
		'comment-template.php',
		'general-template.php',
		'link-template.php',
		'post-template.php',
		'category-template.php',
		'locale.php',
		'nav-menu-template.php',
		'blocks/comments.php',
		'blocks/post-comments-form.php',
		'blocks/search.php',
		'blocks/query-pagination-next.php',
		'blocks/query-pagination-previous.php',
		'blocks/loginout.php',
		'blocks/read-more.php',
		'blocks/post-navigation-link.php',
		'blocks/post-author.php',
		'blocks/post-date.php',
	);

	/**
	 * Extract translatable frontend WordPress Core (`default` domain) strings directly from `wp-includes/`.
	 *
	 * @param string $wpinc_dir Absolute path to `wp-includes/`.
	 * @return array<int, array<string, mixed>>
	 */
	public function extract_core_frontend( string $wpinc_dir ): array {
		$real = realpath( $wpinc_dir );
		if ( false === $real || ! is_dir( $real ) ) {
			return array();
		}

		$entries = array();
		foreach ( self::CORE_FRONTEND_FILES as $rel ) {
			$fpath = $real . DIRECTORY_SEPARATOR . str_replace( '/', DIRECTORY_SEPARATOR, $rel );
			if ( is_file( $fpath ) && is_readable( $fpath ) ) {
				$this->extract_php_file( $fpath, 'wp-includes/' . $rel, 'default', $entries );
			}
		}

		return array_values( $entries );
	}

	/**
	 * Extract translatable gettext entries from a theme/plugin directory or single PHP file.
	 *
	 * @param string $path   Absolute path to theme/plugin folder or single `.php` file.
	 * @param string $domain Target text domain (e.g., 'twentytwentyfour').
	 * @return array<int, array<string, mixed>>
	 */
	public function extract_from_path( string $path, string $domain ): array {
		$real = realpath( $path );
		if ( false === $real ) {
			return array();
		}

		$entries = array();
		$norm_dom = strtolower( trim( $domain ) );

		if ( is_file( $real ) ) {
			if ( str_ends_with( strtolower( $real ), '.php' ) ) {
				$this->extract_php_file( $real, basename( $real ), $norm_dom, $entries );
			}
			return array_values( $entries );
		}

		if ( ! is_dir( $real ) ) {
			return array();
		}

		$base_prefix = rtrim( $real, '/\\' ) . DIRECTORY_SEPARATOR;
		$max_files   = 400;
		$scanned     = 0;

		try {
			$dir_iter = new \RecursiveDirectoryIterator( $real, \FilesystemIterator::SKIP_DOTS );
			$filter   = new \RecursiveCallbackFilterIterator(
				$dir_iter,
				static function ( \SplFileInfo $current ) use ( $base_prefix ): bool {
					if ( $current->isDir() ) {
						$name = strtolower( $current->getFilename() );
						if ( in_array( $name, self::SKIP_DIRS, true ) ) {
							return false;
						}
						$rel = str_replace( '\\', '/', substr( $current->getPathname(), strlen( $base_prefix ) ) );
						if ( 'assets/build' === strtolower( $rel ) ) {
							return false;
						}
						return true;
					}
					return true;
				}
			);
			$iterator = new \RecursiveIteratorIterator( $filter );

			foreach ( $iterator as $file ) {
				if ( ! ( $file instanceof \SplFileInfo ) || ! $file->isFile() || ! $file->isReadable() ) {
					continue;
				}
				if ( $file->getSize() > 786432 ) { // Skip oversized > 768 KB generated files.
					continue;
				}

				$fname = $file->getFilename();
				$ext   = strtolower( $file->getExtension() );
				$fpath = $file->getPathname();
				$rel   = str_replace( '\\', '/', substr( $fpath, strlen( $base_prefix ) ) );

				if ( 'php' === $ext ) {
					++$scanned;
					if ( $scanned > $max_files ) {
						break;
					}
					$this->extract_php_file( $fpath, $rel, $norm_dom, $entries );
				} elseif ( 'block.json' === $fname ) {
					$this->extract_block_json( $fpath, $rel, $norm_dom, $entries );
				} elseif ( 'theme.json' === $fname ) {
					$this->extract_theme_json( $fpath, $rel, $entries );
				}
			}
		} catch ( \Throwable ) {
			return array_values( $entries );
		}

		return array_values( $entries );
	}

	/**
	 * Parse a single PHP file with `token_get_all()` and capture all WP gettext calls.
	 *
	 * @param string                              $file_path Absolute path.
	 * @param string                              $rel_path  Relative path for reference metadata.
	 * @param string                              $domain    Normalized expected domain.
	 * @param array<string, array<string, mixed>> $entries   Deduplicated entries map (by ref).
	 */
	private function extract_php_file( string $file_path, string $rel_path, string $domain, array &$entries ): void {
		$code = $this->storage->read_verified_file( $file_path );
		if ( ! is_string( $code ) || '' === $code ) {
			return;
		}
		if ( ! str_contains( $code, '__' ) && ! str_contains( $code, '_e' ) && ! str_contains( $code, '_x' ) && ! str_contains( $code, '_n' ) && ! str_contains( $code, 'translate' ) ) {
			return;
		}

		try {
			$tokens = token_get_all( $code );
		} catch ( \Throwable ) {
			return;
		}

		$count = count( $tokens );
		for ( $i = 0; $i < $count; $i++ ) {
			$tok = $tokens[ $i ];
			if ( ! is_array( $tok ) || T_STRING !== $tok[0] ) {
				continue;
			}

			$fn_name = strtolower( $tok[1] );
			if ( ! isset( self::WP_FUNCTIONS[ $fn_name ] ) ) {
				continue;
			}

			// Ignore method calls (`$obj->__()`, `Foo::__()`) or `function __()` declarations.
			$prev = $this->prev_significant_token( $tokens, $i );
			if ( is_array( $prev ) && in_array( $prev[0], array( T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW ), true ) ) {
				continue;
			}

			$open_idx = $this->next_significant_index( $tokens, $i );
			if ( null === $open_idx || '(' !== $tokens[ $open_idx ] ) {
				continue;
			}

			$args = $this->collect_call_arguments( $tokens, $open_idx );
			$spec = self::WP_FUNCTIONS[ $fn_name ];

			$msgid_arg = $args[ $spec['msgid'] ] ?? null;
			if ( ! is_string( $msgid_arg ) || '' === trim( $msgid_arg ) ) {
				continue;
			}

			$plural_arg  = isset( $spec['plural'] ) ? ( $args[ $spec['plural'] ] ?? null ) : null;
			$context_arg = isset( $spec['context'] ) ? ( $args[ $spec['context'] ] ?? null ) : null;
			$domain_arg  = $args[ $spec['domain'] ] ?? null;

			// Match domain strictly: for WP Core (`default`), accept omitted/empty/'default' domain;
			// for themes/plugins, require matching explicit string literal domain (or omitted/constant).
			if ( 'default' === $domain ) {
				if ( is_string( $domain_arg ) && '' !== trim( $domain_arg ) && 'default' !== strtolower( trim( $domain_arg ) ) ) {
					continue;
				}
			} elseif ( is_string( $domain_arg ) && '' !== $domain && strtolower( trim( $domain_arg ) ) !== $domain ) {
				continue;
			}

			$line = (int) $tok[2];
			$this->add_entry(
				$entries,
				$msgid_arg,
				is_string( $plural_arg ) ? $plural_arg : null,
				is_string( $context_arg ) ? $context_arg : null,
				$rel_path . ':' . $line
			);
		}
	}

	/**
	 * Extract translatable strings from Gutenberg `block.json`.
	 *
	 * @param string                              $file_path Absolute path.
	 * @param string                              $rel_path  Relative path.
	 * @param string                              $domain    Normalized expected domain.
	 * @param array<string, array<string, mixed>> $entries   Entries map (by ref).
	 */
	private function extract_block_json( string $file_path, string $rel_path, string $domain, array &$entries ): void {
		$raw = $this->storage->read_verified_file( $file_path );
		if ( ! is_string( $raw ) ) {
			return;
		}
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			return;
		}
		$td = strtolower( trim( (string) ( $data['textdomain'] ?? '' ) ) );
		if ( '' !== $td && '' !== $domain && $td !== $domain ) {
			return;
		}
		foreach ( array( 'title' => 'block title', 'description' => 'block description' ) as $k => $ctx ) {
			if ( isset( $data[ $k ] ) && is_string( $data[ $k ] ) && '' !== trim( $data[ $k ] ) ) {
				$this->add_entry( $entries, $data[ $k ], null, $ctx, $rel_path );
			}
		}
	}

	/**
	 * Extract translatable template/part titles from block theme `theme.json`.
	 *
	 * @param string                              $file_path Absolute path.
	 * @param string                              $rel_path  Relative path.
	 * @param array<string, array<string, mixed>> $entries   Entries map (by ref).
	 */
	private function extract_theme_json( string $file_path, string $rel_path, array &$entries ): void {
		$raw = $this->storage->read_verified_file( $file_path );
		if ( ! is_string( $raw ) ) {
			return;
		}
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			return;
		}
		foreach ( array( 'customTemplates' => 'Custom template name', 'templateParts' => 'Template part name' ) as $section => $ctx ) {
			if ( ! isset( $data[ $section ] ) || ! is_array( $data[ $section ] ) ) {
				continue;
			}
			foreach ( $data[ $section ] as $item ) {
				if ( is_array( $item ) && isset( $item['title'] ) && is_string( $item['title'] ) && '' !== trim( $item['title'] ) ) {
					$this->add_entry( $entries, $item['title'], null, $ctx, $rel_path );
				}
			}
		}
	}

	/**
	 * Collect top-level arguments of a PHP function call; string literals decode to string, dynamic expressions to null.
	 *
	 * @param array<int, mixed> $tokens   PHP tokens.
	 * @param int               $open_idx Index of `(`.
	 * @return array<int, ?string>
	 */
	private function collect_call_arguments( array $tokens, int $open_idx ): array {
		$args       = array();
		$depth      = 0;
		$cur_tokens = array();
		$count      = count( $tokens );

		for ( $k = $open_idx; $k < $count; $k++ ) {
			$t = $tokens[ $k ];
			if ( '(' === $t || '[' === $t || '{' === $t ) {
				++$depth;
				if ( 1 === $depth && '(' === $t ) {
					continue;
				}
			} elseif ( ')' === $t || ']' === $t || '}' === $t ) {
				--$depth;
				if ( 0 === $depth ) {
					if ( ! empty( $cur_tokens ) ) {
						$args[] = $this->eval_static_string_expr( $cur_tokens );
					}
					break;
				}
			} elseif ( 1 === $depth && ',' === $t ) {
				$args[]     = $this->eval_static_string_expr( $cur_tokens );
				$cur_tokens = array();
				continue;
			}

			$cur_tokens[] = $t;
		}

		return $args;
	}

	/**
	 * Decode a static string literal or concatenated string literals (`'a' . 'b'`) purely from tokens.
	 *
	 * @param array<int, mixed> $arg_tokens Tokens for one call argument.
	 * @return ?string
	 */
	private function eval_static_string_expr( array $arg_tokens ): ?string {
		$parts = array();
		foreach ( $arg_tokens as $t ) {
			if ( is_array( $t ) ) {
				if ( in_array( $t[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
					continue;
				}
				if ( T_CONSTANT_ENCAPSED_STRING === $t[0] ) {
					$parts[] = $this->unquote_php_string( $t[1] );
					continue;
				}
				return null; // Dynamic variable / expression / constant.
			}
			if ( '.' === $t ) {
				continue;
			}
			return null;
		}

		return ! empty( $parts ) ? implode( '', $parts ) : null;
	}

	/**
	 * Unquote a PHP single- or double-quoted literal token cleanly.
	 */
	private function unquote_php_string( string $literal ): string {
		$len = strlen( $literal );
		if ( $len < 2 ) {
			return '';
		}
		$quote = $literal[0];
		$inner = substr( $literal, 1, -1 );

		if ( "'" === $quote ) {
			return str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $inner );
		}

		return stripcslashes( $inner );
	}

	/**
	 * Add a deduplicated entry to the map.
	 *
	 * @param array<string, array<string, mixed>> $entries  Entries map.
	 * @param string                              $original Singular source string.
	 * @param ?string                             $plural   Optional plural string.
	 * @param ?string                             $context  Optional msgctxt.
	 * @param string                              $ref      File:line reference.
	 */
	private function add_entry( array &$entries, string $original, ?string $plural, ?string $context, string $ref ): void {
		$key = ( $context ?? '' ) . "\x04" . $original;
		if ( isset( $entries[ $key ] ) ) {
			if ( null !== $plural && empty( $entries[ $key ]['plural'] ) ) {
				$entries[ $key ]['plural']       = $plural;
				$entries[ $key ]['translations'] = array( '', '' );
			}
			return;
		}

		$entries[ $key ] = array(
			'original'     => $original,
			'plural'       => $plural,
			'context'      => $context,
			'translation'  => '',
			'translations' => null !== $plural ? array( '', '' ) : array(),
			'fuzzy'        => false,
			'references'   => array( $ref ),
		);
	}

	/**
	 * @param array<int, mixed> $tokens Token stream.
	 * @param int               $idx    Current index.
	 * @return mixed
	 */
	private function prev_significant_token( array $tokens, int $idx ): mixed {
		for ( $j = $idx - 1; $j >= 0; $j-- ) {
			$t = $tokens[ $j ];
			if ( is_array( $t ) && in_array( $t[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
				continue;
			}
			return $t;
		}
		return null;
	}

	/**
	 * @param array<int, mixed> $tokens Token stream.
	 * @param int               $idx    Current index.
	 * @return ?int
	 */
	private function next_significant_index( array $tokens, int $idx ): ?int {
		$count = count( $tokens );
		for ( $j = $idx + 1; $j < $count; $j++ ) {
			$t = $tokens[ $j ];
			if ( is_array( $t ) && in_array( $t[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
				continue;
			}
			return $j;
		}
		return null;
	}
}
