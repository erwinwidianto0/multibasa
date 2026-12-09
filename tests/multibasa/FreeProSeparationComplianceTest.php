<?php
/**
 * WordPress.org Trialware / Free-vs-Pro Separation Compliance Tests.
 *
 * Ensures the Free plugin contains ZERO bundled Pro implementations, ZERO hidden
 * license/gating code, ZERO Pro REST endpoints, and retains clean neutral
 * extension hooks for companion plugins.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\Router;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FreeProSeparationComplianceTest {

	/**
	 * Ensure Free PHP sources & Free JS contain zero built-in Pro implementations,
	 * hidden license checks, agency white-label flags, or Pro-only endpoints.
	 */
	public function test_free_sources_and_compiled_assets_contain_zero_pro_gating_or_implementations(): void {
		$forbidden_tokens = array(
			'hasProAddon',
			'LicenseTab',
			'isWhiteLabel',
			'isProActive',
			'auto-translate-page',
			'seo_fields',
			'multibasa_enable_translated_slugs',
			'ProAnalyticsTab',
			'ProBulkTranslateTab',
			'ProLicenseTab',
			'ProSettingsPanel',
			'ProLanguageSettings',
			'ProActiveProgressCard',
			'mlbsProComponents',
			'MLBS_PRO_LOADED',
			'white_label',
			'enable_analytics',
			'analytics_identify_users',
			'analytics_respect_dnt',
			'recent_jobs',
			'clearJobHistory',
			'retryJob',
			'tickJob',
			'listJobs',
			'runFullSiteTranslation',
			'mlbs-wiz-license',
			'adminBulkUrl',
			'bulkPageUrl',
			'UpgradeTab',
			'resolve_brand_label',
			'filter_plugin_list_name',
			'multibasa_admin_brand_label',
			'multibasa_admin_logo_url',
			'multibasa_telemetry_edition',
			'multibasa_show_upgrade_menu',
			'multibasa_gettext_ai_batch',
			'langTileDisabled',
			'editionBadge',
			'jobCompletedTick',
		);

		$scan_roots = array(
			ABSPATH . 'src',
			ABSPATH . 'assets/build',
			ABSPATH . 'assets/live-editor',
			ABSPATH . 'assets/admin',
			ABSPATH . 'assets/src',
		);

		foreach ( $scan_roots as $root ) {
			if ( ! is_dir( $root ) ) {
				continue;
			}
			$it = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root, \FilesystemIterator::SKIP_DOTS ) );
			foreach ( $it as $file ) {
				if ( ! $file->isFile() ) {
					continue;
				}
				$ext = strtolower( $file->getExtension() );
				if ( ! in_array( $ext, array( 'php', 'js', 'jsx', 'css' ), true ) ) {
					continue;
				}
				$path    = $file->getPathname();
				$content = (string) file_get_contents( $path );
				foreach ( $forbidden_tokens as $token ) {
					if ( str_contains( $content, $token ) ) {
						throw new \RuntimeException( "Forbidden Pro/gating token '{$token}' found in Free file: {$path}" );
					}
				}
			}
		}

		// Verify Free RestController does not register Pro-only REST routes (while owning SEO/Slug/Sync inventory routes).
		$rest_php = (string) file_get_contents( ABSPATH . 'src/Admin/RestController.php' );
		foreach ( array( "'/analytics'", "'/jobs'", "'/license'", "'/live-editor/auto-translate-page'" ) as $pro_route ) {
			if ( str_contains( $rest_php, $pro_route ) ) {
				throw new \RuntimeException( "Pro REST route {$pro_route} must not be registered in Free RestController." );
			}
		}
		foreach ( array( "'/slugs'", "'/slugs/save'", "'/seo-meta'", "'/seo-meta/save'", "'/translate/site-inventory'", "'/translate/item/ai'" ) as $free_route ) {
			if ( ! str_contains( $rest_php, $free_route ) ) {
				throw new \RuntimeException( "Required Free 1.1.0 REST route {$free_route} missing from RestController." );
			}
		}
	}

	/**
	 * Ensure Free Router works standalone for subdirectory / query localization
	 * without translated-slug DB lookups, and exposes neutral extension hooks.
	 */
	public function test_free_router_works_standalone_without_translated_slugs_and_allows_extension_hooks(): void {
		$settings = new Settings();
		$settings->update(
			array(
				'source_locale'         => 'en_US',
				'target_locales'        => array( 'id_ID', 'ja', 'ar' ),
				'url_mode'              => 'subdirectory',
				'prefix_default_locale' => false,
			)
		);
		$repo   = new TranslationRepo();
		$router = new Router( $settings, $repo );

		$localized = $router->localize_internal_url( 'https://example.com/shop/', 'ja', 'https://example.com' );
		if ( 'https://example.com/ja/shop/' !== $localized ) {
			throw new \RuntimeException( 'Free Router must localize internal URL cleanly without companion plugin, got: ' . $localized );
		}

		// Verify Free TranslationRepo does not expose Pro slug lookup methods.
		foreach ( array( 'find_object_by_slug', 'find_object_by_slug_any_locale', 'normalize_and_backfill_unicode_slugs' ) as $method ) {
			if ( method_exists( $repo, $method ) ) {
				throw new \RuntimeException( "Pro slug method {$method}() must not exist on Free TranslationRepo." );
			}
		}
		foreach ( array( 'sanitize_unicode_slug', 'is_clean_unicode_slug', 'supports_translated_slug' ) as $method ) {
			if ( method_exists( $settings, $method ) ) {
				throw new \RuntimeException( "Pro slug helper {$method}() must not exist on Free Settings." );
			}
		}

		if ( file_exists( ABSPATH . 'assets/src/admin/tabs/UpgradeTab.jsx' ) ) {
			throw new \RuntimeException( 'UpgradeTab.jsx must not exist in Free plugin sources.' );
		}

		if ( ! file_exists( ABSPATH . 'assets/src/admin/tabs/AddonsTab.jsx' ) ) {
			throw new \RuntimeException( 'AddonsTab.jsx must exist as the informational companion directory.' );
		}
		$addons_jsx = (string) file_get_contents( ABSPATH . 'assets/src/admin/tabs/AddonsTab.jsx' );
		foreach ( array( '<Switch', 'type="checkbox"', 'fetch(', '<iframe' ) as $disallowed_ui ) {
			if ( str_contains( $addons_jsx, $disallowed_ui ) ) {
				throw new \RuntimeException( "AddonsTab.jsx must remain purely informational without {$disallowed_ui}." );
			}
		}

		// Verify neutral extension hook files retain documented integration points.
		$hook_expectations = array(
			'src/Frontend/Router.php'           => array( 'multibasa_request_query_vars', 'multibasa_excluded_query_vars', 'multibasa_localized_post_url', 'multibasa_localized_internal_url' ),
			'src/Database/TranslationRepo.php'  => array( 'multibasa_import_allowed_object_types', 'multibasa_import_translated_text' ),
			'src/Admin/AdminMenu.php'           => array( 'multibasa_admin_submenus', 'multibasa_admin_tab_slugs', 'multibasa_admin_config', 'multibasa_enqueue_addon_assets' ),
			'src/Admin/MetaBox.php'             => array( 'multibasa_post_list_config', 'multibasa_enqueue_post_list_assets' ),
			'src/Frontend/LiveEditor.php'       => array( 'multibasa_live_editor_enqueue_assets' ),
			'src/Admin/RestController.php'      => array( 'multibasa_live_editor_can_save_item', 'multibasa_live_editor_save_authorize', 'multibasa_live_editor_translated_string', 'multibasa_register_rest_routes' ),
			'src/Cli/MultiBasaCommand.php'      => array( 'multibasa_cli_translated_post' ),
		);
		foreach ( $hook_expectations as $rel => $hooks ) {
			$src = (string) file_get_contents( ABSPATH . $rel );
			foreach ( $hooks as $hook ) {
				if ( ! str_contains( $src, $hook ) ) {
					throw new \RuntimeException( "Neutral integration hook '{$hook}' missing from {$rel}." );
				}
			}
		}
	}

	/**
	 * Ensure built Free distribution ZIP (if present) contains zero Pro files
	 * and zero Pro/gating tokens in shipped PHP/JS/CSS.
	 */
	public function test_built_free_zip_has_zero_bundled_pro_files_or_gating(): void {
		$zip_ver  = defined( 'MLBS_VERSION' ) ? MLBS_VERSION : '1.1.1';
		$zip_path = dirname( ABSPATH, 4 ) . '/dist/multibasa-' . $zip_ver . '.zip';
		if ( ! file_exists( $zip_path ) || ! class_exists( '\\ZipArchive' ) ) {
			return;
		}

		$zip = new \ZipArchive();
		if ( true !== $zip->open( $zip_path ) ) {
			throw new \RuntimeException( 'Unable to open Free release ZIP: ' . $zip_path );
		}

		try {
			$forbidden_paths = array(
				'multibasa-pro/',
				'multibasa/src/Pro/',
				'multibasa/assets/src/',
				'multibasa/src/Database/JobRepo.php',
				'multibasa/src/Database/AnalyticsRepo.php',
				'multibasa/src/Engine/QueueWorker.php',
				'multibasa/src/Frontend/AnalyticsTracker.php',
				'multibasa/src/LicenseClient.php',
				'multibasa/src/SelfHostedUpdater.php',
				'multibasa/assets/frontend/analytics.js',
				'multibasa/assets/live-editor/live-editor-pro.js',
			);

			$forbidden_tokens = array(
				'hasProAddon',
				'LicenseTab',
				'isWhiteLabel',
				'isProActive',
				'mlbsProComponents',
				'auto-translate-page',
				'seo_fields',
				'multibasa_enable_translated_slugs',
				'MLBS_PRO_LOADED',
				'UpgradeTab',
				'resolve_brand_label',
				'multibasa_admin_brand_label',
				'multibasa_telemetry_edition',
				'multibasa_gettext_ai_batch',
				'langTileDisabled',
				'editionBadge',
				'jobCompletedTick',
			);

			for ( $i = 0; $i < $zip->numFiles; ++$i ) {
				$name = (string) $zip->getNameIndex( $i );
				foreach ( $forbidden_paths as $bad ) {
					if ( str_contains( $name, $bad ) ) {
						throw new \RuntimeException( "Forbidden file/directory '{$bad}' found in Free ZIP entry: {$name}" );
					}
				}
				if ( preg_match( '/\.(php|js|css)$/i', $name ) ) {
					$body = (string) $zip->getFromIndex( $i );
					foreach ( $forbidden_tokens as $token ) {
						if ( str_contains( $body, $token ) ) {
							throw new \RuntimeException( "Forbidden token '{$token}' found inside Free ZIP file: {$name}" );
						}
					}
				}
			}
		} finally {
			$zip->close();
		}
	}
}
