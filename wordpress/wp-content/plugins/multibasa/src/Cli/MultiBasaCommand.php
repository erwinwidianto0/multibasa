<?php
/**
 * WP-CLI Command Suite for MultiBasa (`wp multibasa ...`).
 *
 * Enables timeout-free large-scale translations (5,000+ WooCommerce products / CPTs),
 * server-cron queue processing, .mo/.l10n.php recompilation, JSON/CSV/XLIFF 1.2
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
		$jobs     = $this->plugin->jobs()->list_recent( 25 );
		$pending  = 0;
		$failed   = 0;
		foreach ( $jobs as $j ) {
			$st = (string) ( $j['status'] ?? '' );
			if ( in_array( $st, array( 'queued', 'running', 'paused' ), true ) ) {
				++$pending;
			} elseif ( 'failed' === $st ) {
				++$failed;
			}
		}

		$provider = (string) ( $settings['provider'] ?? 'gemini' );
		$fallback = (string) ( $settings['fallback_provider'] ?? '' );
		$targets  = array_values( (array) ( $settings['target_locales'] ?? array() ) );
		$roles    = array_unique( array_merge( array( Roles::ROLE_TRANSLATOR ), (array) ( $settings['translator_roles'] ?? array() ) ) );

		return array(
			array(
				'metric' => 'Edition',
				'value'  => ( $this->plugin->is_pro_licensed() ? 'Pro Edition' : 'Free Edition' ) . ' v' . ( defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.0.0' ),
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
				'value'  => sprintf( '%d total (%d manual locked)', (int) ( $stats['total'] ?? 0 ), (int) ( $stats['manual'] ?? 0 ) ),
			),
			array(
				'metric' => 'Background Jobs',
				'value'  => sprintf( '%d active/queued, %d failed (last 25)', $pending, $failed ),
			),
			array(
				'metric' => 'Translator Roles',
				'value'  => implode( ', ', $roles ),
			),
			array(
				'metric' => 'SEO / Cache Detected',
				'value'  => SiteHealth::detect_seo_plugin() . ' / ' . ( implode( ', ', SiteHealth::detect_cache_plugins() ) ?: 'None' ),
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
		$max_targets    = $this->plugin->max_target_locales();
		if ( $max_targets > 0 && count( $active_targets ) > $max_targets ) {
			$active_targets = array_slice( $active_targets, 0, $max_targets );
		}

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
	 * [--include-seo]
	 * : Also translate URL slug and SEO metadata (Yoast/Rank Math/AIOSEO).
	 *
	 * [--dry-run]
	 * : Preview matching posts and target locales without calling any AI provider.
	 *
	 * ## EXAMPLES
	 *
	 *     wp multibasa translate --post-type=product --locale=en_US --limit=500 --include-seo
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

		$overwrite   = ! empty( $assoc_args['overwrite-manual'] );
		$include_seo = ! empty( $assoc_args['include-seo'] );
		$dry_run     = ! empty( $assoc_args['dry-run'] );
		$limit       = isset( $assoc_args['limit'] ) ? max( 0, (int) $assoc_args['limit'] ) : 100;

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
					if ( 'product' === $post->post_type && class_exists( 'WooCommerce' ) ) {
						$this->plugin->woocommerce()->translate_product( $pid, $locale, $overwrite );
					} else {
						$this->plugin->content()->translate_post( $pid, $locale, $overwrite );
					}
					if ( $include_seo ) {
						$this->plugin->seo()->translate_post_slug( $pid, $locale, $overwrite );
						$this->plugin->seo()->translate_post_seo_full( $pid, $locale, $overwrite );
					}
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
	 * Run, inspect, or clear MultiBasa background translation queue jobs.
	 *
	 * ## OPTIONS
	 *
	 * <action>
	 * : Queue action to perform.
	 * ---
	 * options:
	 *   - run
	 *   - status
	 *   - clear
	 * ---
	 *
	 * [--job-id=<id>]
	 * : Optional specific Job ID to process during `run`.
	 *
	 * [--batch-size=<number>]
	 * : Items processed per tick during `run` (1-25, default 5).
	 *
	 * [--max-ticks=<number>]
	 * : Maximum ticks to execute in one CLI invocation (default 100).
	 *
	 * ## EXAMPLES
	 *
	 *     wp multibasa queue run --batch-size=10
	 *     wp multibasa queue status
	 *     wp multibasa queue clear
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative flags.
	 * @return void
	 */
	public function queue( array $args = array(), array $assoc_args = array() ): void {
		$action = sanitize_key( (string) ( $args[0] ?? 'status' ) );

		if ( 'clear' === $action ) {
			$deleted = $this->plugin->jobs()->clear_finished();
			\WP_CLI::success( sprintf( 'Cleared %d finished queue job(s).', $deleted ) );
			return;
		}

		if ( 'status' === $action ) {
			$jobs = $this->plugin->jobs()->list_recent( 25 );
			if ( empty( $jobs ) ) {
				\WP_CLI::line( 'No MultiBasa queue jobs found.' );
				return;
			}
			$rows = array();
			foreach ( $jobs as $j ) {
				$rows[] = array(
					'id'        => (int) ( $j['id'] ?? 0 ),
					'type'      => (string) ( $j['job_type'] ?? '' ),
					'locale'    => (string) ( $j['target_locale'] ?? '' ),
					'status'    => (string) ( $j['status'] ?? '' ),
					'progress'  => sprintf( '%d/%d', (int) ( $j['processed_items'] ?? 0 ), (int) ( $j['total_items'] ?? 0 ) ),
					'failed'    => (int) ( $j['failed_items'] ?? 0 ),
					'error'     => substr( (string) ( $j['last_error'] ?? '' ), 0, 80 ),
				);
			}
			if ( function_exists( '\WP_CLI\Utils\format_items' ) ) {
				\WP_CLI\Utils\format_items( 'table', $rows, array( 'id', 'type', 'locale', 'status', 'progress', 'failed', 'error' ) );
			}
			return;
		}

		if ( 'run' !== $action ) {
			\WP_CLI::error( 'Invalid queue action. Use run, status, or clear.' );
		}

		$explicit_id = absint( $assoc_args['job-id'] ?? 0 );
		$batch_size  = max( 1, min( 25, (int) ( $assoc_args['batch-size'] ?? 5 ) ) );
		$max_ticks   = max( 1, min( 500, (int) ( $assoc_args['max-ticks'] ?? 100 ) ) );
		$ticks_done  = 0;

		for ( $i = 0; $i < $max_ticks; $i++ ) {
			if ( $explicit_id > 0 ) {
				$job = $this->plugin->jobs()->find( $explicit_id );
				if ( null === $job || ! in_array( (string) ( $job['status'] ?? '' ), array( 'queued', 'running' ), true ) ) {
					break;
				}
				$job_id = $explicit_id;
			} else {
				$next = $this->plugin->jobs()->get_next_runnable();
				if ( null === $next ) {
					break;
				}
				$job_id = (int) $next['id'];
			}

			$res = $this->plugin->queue()->tick( $job_id, $batch_size );
			++$ticks_done;

			$job_state = is_array( $res['job'] ?? null ) ? $res['job'] : array();
			if ( ! empty( $res['waiting'] ) ) {
				\WP_CLI::warning( sprintf( 'Job #%d is in rate-limit cooldown (%ds remaining). Re-run after cooldown.', $job_id, (int) ( $res['wait_seconds'] ?? 30 ) ) );
				break;
			}
			\WP_CLI::log(
				sprintf(
					'Tick %d | Job #%d (%s -> %s): %d/%d [%s]',
					$ticks_done,
					$job_id,
					(string) ( $job_state['job_type'] ?? '' ),
					(string) ( $job_state['target_locale'] ?? '' ),
					(int) ( $job_state['processed_items'] ?? 0 ),
					(int) ( $job_state['total_items'] ?? 0 ),
					(string) ( $job_state['status'] ?? '' )
				)
			);
		}

		\WP_CLI::success( sprintf( 'Queue run finished after %d tick(s).', $ticks_done ) );
	}

	/**
	 * Recompile MultiBasa .po overrides into binary .mo, WP 6.5+ .l10n.php, and Jed .json files.
	 *
	 * ## OPTIONS
	 *
	 * [--locale=<locale>]
	 * : Target locale or 'all'. Default 'all'.
	 *
	 * [--domain=<domain>]
	 * : Optional specific text domain (e.g., woocommerce, default). Defaults to all active domains.
	 *
	 * ## EXAMPLES
	 *
	 *     wp multibasa compile-mo --locale=all
	 *     wp multibasa compile-mo --domain=woocommerce --locale=id_ID
	 *
	 * @subcommand compile-mo
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative flags.
	 * @return void
	 */
	public function compile_mo( array $args = array(), array $assoc_args = array() ): void {
		$locales = $this->resolve_target_locales( (string) ( $assoc_args['locale'] ?? 'all' ) );
		if ( empty( $locales ) ) {
			\WP_CLI::error( 'No active target locales found.' );
		}

		$domain_filter = sanitize_key( (string) ( $assoc_args['domain'] ?? '' ) );
		$domains       = array();
		if ( '' !== $domain_filter ) {
			$domains[] = $domain_filter;
		} else {
			foreach ( $this->plugin->gettext()->scan_domains() as $d ) {
				if ( ! empty( $d['is_active'] ) && ! empty( $d['domain'] ) ) {
					$domains[] = sanitize_key( (string) $d['domain'] );
				}
			}
		}

		$compiled = 0;
		foreach ( array_unique( $domains ) as $dom ) {
			foreach ( $locales as $loc ) {
				$cat = $this->plugin->gettext()->load_entries( $dom, $loc, false );
				if ( empty( $cat['entries'] ) ) {
					continue;
				}
				$res = $this->plugin->gettext()->save_and_compile( $dom, $loc, $cat['entries'], $cat['headers'] );
				if ( ! empty( $res['ok'] ) ) {
					++$compiled;
					\WP_CLI::log( sprintf( 'Compiled %s (%s): %d entries', $dom, $loc, count( $cat['entries'] ) ) );
				}
			}
		}

		\WP_CLI::success( sprintf( 'Compiled %d domain/locale catalog(s) to .po/.mo/.l10n.php/.json.', $compiled ) );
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
	 * Flush cached AI translations from the database and WP Object Cache.
	 *
	 * ## OPTIONS
	 *
	 * [--include-manual]
	 * : Also remove manually locked translations (use with caution).
	 *
	 * ## EXAMPLES
	 *
	 *     wp multibasa flush-cache
	 *     wp multibasa flush-cache --include-manual
	 *
	 * @subcommand flush-cache
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative flags.
	 * @return void
	 */
	public function flush_cache( array $args = array(), array $assoc_args = array() ): void {
		$include_manual = ! empty( $assoc_args['include-manual'] );
		$deleted        = $this->plugin->translations()->purge( $include_manual );
		\WP_CLI::success( sprintf( 'Flushed %d translation cache row(s).', $deleted ) );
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
