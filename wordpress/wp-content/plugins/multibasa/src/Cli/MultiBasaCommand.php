<?php
/**
 * WP-CLI Command Suite for MultiBasa (`wp multibasa ...`).
 *
 * Enables timeout-free large-scale translations (5,000+ WooCommerce products / CPTs),
 * server-cron queue processing, .mo/.json recompilation, JSON/CSV/XLIFF 1.2
 * backup/import, and diagnostics directly from the terminal.
 *
 * @package MultiBasa\Cli
 */

declare(strict_types=1);

namespace MultiBasa\Cli;

use MultiBasa\Admin\SiteHealth;
use MultiBasa\Core\Plugin;
use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Integrations\ContentTranslator;
use MultiBasa\Providers\ProviderException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class MultiBasaCommand {

	private Plugin $plugin;

	public function __construct( ?Plugin $plugin = null ) {
		$this->plugin = $plugin ?? Plugin::instance();
	}

	/**
	 * Register the `wp multibasa` command namespace when WP-CLI is active.
	 */
	public static function register( Plugin $plugin ): void {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! class_exists( '\WP_CLI' ) ) {
			return;
		}
		\WP_CLI::add_command( 'multibasa', new self( $plugin ) );
	}

	/**
	 * Build structured diagnostic status rows (testable outside WP-CLI).
	 *
	 * @return array<int, array{metric: string, value: string}>
	 */
	public function build_status_rows(): array {
		$settings = $this->plugin->settings()->all();
		$stats    = $this->plugin->translations()->get_stats();
		$provider = (string) ( $settings['provider'] ?? 'gemini' );
		$fallback = (string) ( $settings['fallback_provider'] ?? '' );
		$targets  = array_values( (array) ( $settings['target_locales'] ?? array() ) );
		$roles    = array_unique( array_merge( array( Roles::ROLE_TRANSLATOR ), (array) ( $settings['translator_roles'] ?? array() ) ) );

		return array(
			array(
				'metric' => 'Version',
				'value'  => 'MultiBasa v' . ( defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0' ),
			),
			array(
				'metric' => 'Source Locale',
				'value'  => (string) ( $settings['source_locale'] ?? 'id_ID' ),
			),
			array(
				'metric' => 'Target Locales',
				'value'  => ! empty( $targets ) ? implode( ', ', $targets ) : '(none)',
			),
			array(
				'metric' => 'URL Mode',
				'value'  => (string) ( $settings['url_mode'] ?? 'subdirectory' ),
			),
			array(
				'metric' => 'Primary AI Provider',
				'value'  => $provider . ' (' . ( $this->plugin->provider_factory()->is_configured( $provider ) ? 'ready' : 'not configured' ) . ')',
			),
			array(
				'metric' => 'Fallback Provider',
				'value'  => '' !== $fallback ? $fallback . ' (' . ( $this->plugin->provider_factory()->is_configured( $fallback ) ? 'ready' : 'not configured' ) . ')' : 'disabled',
			),
			array(
				'metric' => 'Cached Translations',
				'value'  => sprintf( '%d total (%d manual locked)', (int) ( $stats['total_entries'] ?? 0 ), (int) ( $stats['manual_entries'] ?? 0 ) ),
			),
			array(
				'metric' => 'Translator Roles',
				'value'  => implode( ', ', $roles ),
			),
			array(
				'metric' => 'Cache Detected',
				'value'  => implode( ', ', SiteHealth::detect_cache_plugins() ) ?: 'None',
			),
		);
	}

	/**
	 * Resolve requested locale argument (`all` or comma-separated codes/locales) against active target locales.
	 *
	 * @param string $locale_arg Requested locale(s) or 'all'.
	 * @return array<int, string>
	 */
	public function resolve_target_locales( string $locale_arg = 'all' ): array {
		$active_targets = array_values( (array) $this->plugin->settings()->get( 'target_locales', array() ) );

		$arg = trim( $locale_arg );
		if ( '' === $arg || 'all' === strtolower( $arg ) ) {
			return $active_targets;
		}

		$catalog  = Settings::locale_catalog();
		$resolved = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', $arg ) ) ) as $token ) {
			$tok_norm  = str_replace( '-', '_', $token );
			$tok_lower = strtolower( str_replace( '_', '-', $token ) );
			foreach ( $active_targets as $tloc ) {
				$meta = $catalog[ $tloc ] ?? array();
				if (
					strtolower( $tloc ) === strtolower( $tok_norm ) ||
					strtolower( (string) ( $meta['code'] ?? '' ) ) === $tok_lower ||
					strtolower( (string) ( $meta['hreflang'] ?? '' ) ) === $tok_lower
				) {
					$resolved[] = (string) $tloc;
					break;
				}
			}
		}

		return array_values( array_unique( $resolved ) );
	}

	/**
	 * Display MultiBasa installation status, languages, AI providers, and queue health.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Render output in a particular format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp multibasa status
	 *     wp multibasa status --format=json
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative flags.
	 * @return void
	 */
	public function status( array $args = array(), array $assoc_args = array() ): void {
		$rows   = $this->build_status_rows();
		$format = (string) ( $assoc_args['format'] ?? 'table' );
		if ( function_exists( '\WP_CLI\Utils\format_items' ) ) {
			\WP_CLI\Utils\format_items( $format, $rows, array( 'metric', 'value' ) );
		}
	}

	/**
	 * Translate published posts, pages, WooCommerce products, or CPTs directly without HTTP timeouts.
	 *
	 * ## OPTIONS
	 *
	 * [--locale=<locale>]
	 * : Target locale or URL code (e.g., en_US, ja, or 'all'). Defaults to 'all'.
	 *
	 * [--post-type=<types>]
	 * : Comma-separated post types (e.g., post,page,product). Defaults to all public post types.
	 *
	 * [--ids=<ids>]
	 * : Optional comma-separated specific post IDs to translate.
	 *
	 * [--limit=<number>]
	 * : Maximum number of posts to process per run. Default 100 (0 = unlimited).
	 *
	 * [--overwrite-manual]
	 * : Overwrite manually edited translations (default: false).
	 *
	 * [--dry-run]
	 * : Preview matching posts and target locales without calling any AI provider.
	 *
	 * ## EXAMPLES
	 *
	 *     wp multibasa translate --post-type=product --locale=en_US --limit=500
	 *     wp multibasa translate --ids=12,18 --locale=all --dry-run
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative flags.
	 * @return void
	 */
	public function translate( array $args = array(), array $assoc_args = array() ): void {
		$locales = $this->resolve_target_locales( (string) ( $assoc_args['locale'] ?? 'all' ) );
		if ( empty( $locales ) ) {
			\WP_CLI::error( 'No active target locales matched. Configure target languages in MultiBasa first.' );
		}

		$overwrite = ! empty( $assoc_args['overwrite-manual'] );
		$dry_run   = ! empty( $assoc_args['dry-run'] );
		$limit     = isset( $assoc_args['limit'] ) ? max( 0, (int) $assoc_args['limit'] ) : 100;

		if ( ! empty( $assoc_args['ids'] ) ) {
			$post_ids = array_values( array_filter( array_map( 'absint', explode( ',', (string) $assoc_args['ids'] ) ) ) );
		} else {
			$raw_types = trim( (string) ( $assoc_args['post-type'] ?? '' ) );
			$types     = '' !== $raw_types
				? array_values( array_filter( array_map( 'sanitize_key', explode( ',', $raw_types ) ) ) )
				: ContentTranslator::get_public_post_types();

			$post_ids  = array();
			$paged     = 1;
			$per_batch = ( $limit > 0 && $limit < 200 ) ? $limit : 200;
			do {
				$chunk = get_posts(
					array(
						'post_type'      => $types,
						'post_status'    => 'publish',
						'posts_per_page' => $per_batch,
						'paged'          => $paged,
						'orderby'        => 'ID',
						'order'          => 'ASC',
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				);
				$chunk = is_array( $chunk ) ? array_values( array_map( 'intval', $chunk ) ) : array();
				foreach ( $chunk as $cid ) {
					$post_ids[] = $cid;
					if ( $limit > 0 && count( $post_ids ) >= $limit ) {
						break 2;
					}
				}
				++$paged;
			} while ( count( $chunk ) === $per_batch );
		}

		if ( empty( $post_ids ) ) {
			\WP_CLI::warning( 'No published posts matched your criteria.' );
			return;
		}

		if ( $dry_run ) {
			\WP_CLI::line( sprintf( '[Dry-Run] Would translate %d post(s) into %d locale(s): %s', count( $post_ids ), count( $locales ), implode( ', ', $locales ) ) );
			return;
		}

		$ok_count   = 0;
		$skip_count = 0;
		$err_count  = 0;

		foreach ( $locales as $locale ) {
			\WP_CLI::line( sprintf( '--- Translating %d item(s) to %s ---', count( $post_ids ), $locale ) );
			foreach ( $post_ids as $pid ) {
				if ( $this->plugin->router()->is_post_excluded( $pid ) ) {
					++$skip_count;
					continue;
				}
				$post = get_post( $pid );
				if ( ! ( $post instanceof \WP_Post ) ) {
					++$skip_count;
					continue;
				}
				try {
					$this->plugin->content()->translate_post( $pid, $locale, $overwrite );
					do_action( 'multibasa_cli_translated_post', $pid, $locale, $overwrite, $assoc_args );
					++$ok_count;
					\WP_CLI::log( sprintf( 'OK #%d (%s) -> %s', $pid, $post->post_type, $locale ) );
				} catch ( ProviderException $e ) {
					++$err_count;
					\WP_CLI::warning( sprintf( 'FAIL #%d -> %s: %s', $pid, $locale, $e->getMessage() ) );
				}
			}
		}

		\WP_CLI::success( sprintf( 'Completed: %d translated, %d skipped, %d failed.', $ok_count, $skip_count, $err_count ) );
	}

	/**
	 * Export stored translations as JSON, CSV (UTF-8), or XLIFF 1.2.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Export format (json, csv, xliff). Default json.
	 *
	 * [--locale=<locale>]
	 * : Optional target locale filter (empty = all languages).
	 *
	 * [--scope=<scope>]
	 * : Data scope (all, posts, visual_strings, manual_only). Default all.
	 *
	 * [--output=<file>]
	 * : Optional output file path. Prints to stdout if omitted.
	 *
	 * ## EXAMPLES
	 *
	 *     wp multibasa export --format=xliff --locale=en_US --output=./en_US.xliff
	 *     wp multibasa export --format=json --scope=manual_only
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative flags.
	 * @return void
	 */
	public function export( array $args = array(), array $assoc_args = array() ): void {
		$format = sanitize_key( (string) ( $assoc_args['format'] ?? 'json' ) );
		$locale = sanitize_text_field( (string) ( $assoc_args['locale'] ?? '' ) );
		$scope  = sanitize_key( (string) ( $assoc_args['scope'] ?? 'all' ) );
		$output = trim( (string) ( $assoc_args['output'] ?? '' ) );
		$src    = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );

		$bundle = $this->plugin->translations()->export_for_locale( $locale, $format, $scope, $src );

		if ( '' === $output ) {
			\WP_CLI::line( $bundle['content'] );
			return;
		}

		$fs = $this->get_filesystem();
		if ( ! $fs->put_contents( $output, $bundle['content'], defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 ) ) {
			\WP_CLI::error( sprintf( 'Failed to write export file: %s', $output ) );
		}

		\WP_CLI::success( sprintf( 'Exported %d entries (%s) to %s.', $bundle['count'], strtoupper( $bundle['format'] ), $output ) );
	}

	/**
	 * Import translations from a JSON, CSV, or XLIFF 1.2 file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the JSON, CSV, or XLIFF 1.2 file.
	 *
	 * [--format=<format>]
	 * : Input format (auto, json, csv, xliff). Default auto.
	 *
	 * [--locale=<locale>]
	 * : Fallback target locale if omitted inside the file.
	 *
	 * [--no-lock-manual]
	 * : Import entries without setting is_manual=1 lock.
	 *
	 * ## EXAMPLES
	 *
	 *     wp multibasa import ./en_US.xliff --locale=en_US
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative flags.
	 * @return void
	 */
	public function import( array $args = array(), array $assoc_args = array() ): void {
		$file = trim( (string) ( $args[0] ?? '' ) );
		if ( '' === $file || ! file_exists( $file ) || ! is_readable( $file ) ) {
			\WP_CLI::error( 'Import file not found or not readable.' );
		}

		$fs      = $this->get_filesystem();
		$content = $fs->get_contents( $file );
		if ( ! is_string( $content ) || '' === trim( $content ) ) {
			\WP_CLI::error( 'Import file is empty.' );
		}

		$format      = sanitize_key( (string) ( $assoc_args['format'] ?? 'auto' ) );
		$locale      = sanitize_text_field( (string) ( $assoc_args['locale'] ?? '' ) );
		$lock_manual = empty( $assoc_args['no-lock-manual'] );

		$parsed = TranslationRepo::parse_import_payload( $content, $format, $locale );
		if ( empty( $parsed['ok'] ) ) {
			\WP_CLI::error( (string) ( $parsed['error'] ?? 'Failed to parse import file.' ) );
		}

		$src = (string) $this->plugin->settings()->get( 'source_locale', 'id_ID' );
		$res = $this->plugin->translations()->import_entries( $parsed['entries'], $src, $locale, $lock_manual );

		\WP_CLI::success( sprintf( 'Imported %d entries (%d skipped, format: %s).', $res['imported'], $res['skipped'], strtoupper( $parsed['format'] ) ) );
	}

	/**
	 * Delete stored translations from the database, WP Object Cache, and optionally
	 * compiled theme/plugin `.po`/`.mo`/`.json` catalogs, globally or for selected locales.
	 *
	 * ## OPTIONS
	 *
	 * [--locale=<locale>]
	 * : Optional comma-separated target locale(s) or URL code(s) (e.g., en_US,ja or 'all'). Defaults to 'all'.
	 *
	 * [--include-manual]
	 * : Also remove manually edited translations and Live Editor meta tags.
	 *
	 * [--include-gettext]
	 * : Also delete compiled theme/plugin/core `.po`, `.mo`, and `.json` files in MultiBasa storage.
	 *
	 * ## EXAMPLES
	 *
	 *     wp multibasa flush-cache
	 *     wp multibasa flush-cache --locale=en_US,ja --include-manual --include-gettext
	 *
	 * @subcommand flush-cache
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative flags.
	 * @return void
	 */
	public function flush_cache( array $args = array(), array $assoc_args = array() ): void {
		$include_manual  = ! empty( $assoc_args['include-manual'] );
		$include_gettext = ! empty( $assoc_args['include-gettext'] );
		$locale_arg      = trim( (string) ( $assoc_args['locale'] ?? 'all' ) );
		$clean_locales   = array();

		if ( '' !== $locale_arg && 'all' !== strtolower( $locale_arg ) ) {
			$catalog = Settings::locale_catalog();
			foreach ( array_filter( array_map( 'trim', explode( ',', $locale_arg ) ) ) as $token ) {
				$tok_norm  = preg_replace( '/[^a-zA-Z0-9_-]/', '', str_replace( '-', '_', $token ) ) ?? '';
				$tok_lower = strtolower( str_replace( '_', '-', $token ) );
				$matched   = '';
				foreach ( $catalog as $cat_loc => $meta ) {
					if (
						strtolower( (string) $cat_loc ) === strtolower( $tok_norm )
						|| strtolower( (string) ( $meta['code'] ?? '' ) ) === $tok_lower
						|| strtolower( (string) ( $meta['hreflang'] ?? '' ) ) === $tok_lower
					) {
						$matched = (string) $cat_loc;
						break;
					}
				}
				if ( '' === $matched && '' !== $tok_norm ) {
					$matched = $tok_norm;
				}
				if ( '' !== $matched ) {
					$clean_locales[ $matched ] = $matched;
				}
			}
			$clean_locales = array_values( $clean_locales );
			if ( empty( $clean_locales ) ) {
				\WP_CLI::error( 'No valid locale code matched --locale.' );
			}
		}

		$deleted_db      = $this->plugin->translations()->purge( $include_manual, $clean_locales );
		$deleted_gettext = $include_gettext ? $this->plugin->gettext()->purge_catalogs( $clean_locales ) : 0;
		do_action( 'multibasa_after_purge_translations', $clean_locales, $include_manual, $include_gettext );

		$scope_label = ! empty( $clean_locales ) ? implode( ', ', $clean_locales ) : 'all locales';
		\WP_CLI::success(
			sprintf(
				'Deleted %d database translation row(s) and %d Gettext catalog file(s) (%s).',
				$deleted_db,
				$deleted_gettext,
				$scope_label
			)
		);
	}

	/**
	 * Resolve WP_Filesystem_Direct cleanly for PCP-compliant CLI file I/O.
	 */
	private function get_filesystem(): \WP_Filesystem_Base {
		if ( ! class_exists( '\WP_Filesystem_Base' ) && file_exists( ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		}
		if ( ! class_exists( '\WP_Filesystem_Direct' ) && file_exists( ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		}
		return new \WP_Filesystem_Direct( null );
	}
}
