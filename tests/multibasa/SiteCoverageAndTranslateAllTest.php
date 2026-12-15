<?php
/**
 * Unit & Static Contract Tests for Full-Site Coverage (%) & 7-Scope Translate All.
 *
 * Automatically executed by `tests/multibasa/run-tests.php` on PHP 8.2 & 8.3+.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use MultiBasa\Admin\RestController;
use MultiBasa\Integrations\ContentTranslator;

final class SiteCoverageAndTranslateAllTest {

	public function test_honest_percent_never_rounds_to_100_when_items_remain(): void {
		$pct_method = new \ReflectionMethod( RestController::class, 'compute_honest_percent' );
		$pct_method->setAccessible( true );
		$rest_proto = ( new \ReflectionClass( RestController::class ) )->newInstanceWithoutConstructor();

		$cases = array(
			array( 0, 0, 100 ),
			array( 0, 10, 0 ),
			array( 5, 10, 50 ),
			array( 999, 1000, 99 ),
			array( 199, 200, 99 ),
			array( 1000, 1000, 100 ),
			array( 1005, 1000, 100 ),
		);
		foreach ( $cases as $case ) {
			$actual = $pct_method->invoke( $rest_proto, $case[0], $case[1] );
			if ( $case[2] !== $actual ) {
				throw new \RuntimeException( "compute_honest_percent({$case[0]}, {$case[1]}) expected {$case[2]}, got {$actual}" );
			}
		}
	}

	public function test_template_block_post_types_cover_builders_without_corrupting_wp_navigation(): void {
		$ct_src   = (string) file_get_contents( dirname( __DIR__, 2 ) . '/wordpress/wp-content/plugins/multibasa/src/Integrations/ContentTranslator.php' );
		$required = array(
			"'elementor_library'",
			"'wp_template_part'",
			"'wp_template'",
			"'wp_block'",
			"'ct_content_block'",
			"'astra-advanced-hook'",
			"'kadence_element'",
			"'gp_elements'",
		);
		foreach ( $required as $pt ) {
			if ( ! str_contains( $ct_src, $pt ) ) {
				throw new \RuntimeException( "Template block post types missing {$pt}." );
			}
		}
		// Safely returns an array without fataling when WP post_type_exists() is unavailable.
		$active = ContentTranslator::get_template_block_post_types();
		if ( ! is_array( $active ) || in_array( 'wp_navigation', $active, true ) ) {
			throw new \RuntimeException( 'Template block post types must return an array and never include wp_navigation.' );
		}
	}

	public function test_output_filter_and_content_translator_cover_custom_html_widgets_and_blocks(): void {
		$free   = dirname( __DIR__, 2 ) . '/wordpress/wp-content/plugins/multibasa';
		$of_src = (string) file_get_contents( $free . '/src/Frontend/OutputFilter.php' );
		foreach (
			array(
				"'widget_custom_html_content'",
				"'get_block_templates'",
				"'get_block_template'",
				"'render_block_core/block'",
				'function filter_block_template(',
				'function filter_reusable_block_output(',
			) as $needle
		) {
			if ( ! str_contains( $of_src, $needle ) ) {
				throw new \RuntimeException( "OutputFilter missing required hook/method: {$needle}" );
			}
		}

		$ct_src = (string) file_get_contents( $free . '/src/Integrations/ContentTranslator.php' );
		foreach (
			array(
				'function collect_translatable_widget_fields(',
				"'widget_custom_html'",
				'OutputFilter::is_pure_embed_html(',
				'function collect_template_block_ids(',
				'function is_excluded_post(',
			) as $needle
		) {
			if ( ! str_contains( $ct_src, $needle ) ) {
				throw new \RuntimeException( "ContentTranslator missing required helper: {$needle}" );
			}
		}
	}

	public function test_free_and_pro_translate_all_runners_and_overview_coverage_contracts(): void {
		$root        = dirname( __DIR__, 2 );
		$free        = $root . '/wordpress/wp-content/plugins/multibasa';
		$pro         = $root . '/wordpress/wp-content/plugins/multibasa-pro';
		$free_runner = (string) file_get_contents( $free . '/assets/src/admin/utils/syncFullSiteTranslator.js' );

		foreach (
			array(
				'optionsGettext',
				'templates',
				'includePluginsThemes: true',
				'aiTranslateAdminTexts',
				'consecutiveTaskErrors',
				'consecutiveErrs',
			) as $needle
		) {
			if ( ! str_contains( $free_runner, $needle ) ) {
				throw new \RuntimeException( "syncFullSiteTranslator.js missing: {$needle}" );
			}
		}
		if ( str_contains( $free_runner, 'iter < 20' ) ) {
			throw new \RuntimeException( 'syncFullSiteTranslator.js still has premature iter < 20 .po/.mo cutoff.' );
		}

		$dash_src = (string) file_get_contents( $free . '/assets/src/admin/tabs/DashboardTab.jsx' );
		foreach ( array( 'siteCoverage', 'openTranslateAll: true', 'Live Visual Editor' ) as $needle ) {
			if ( ! str_contains( $dash_src, $needle ) ) {
				throw new \RuntimeException( "DashboardTab.jsx missing: {$needle}" );
			}
		}

		$pro_boot = (string) file_get_contents( $pro . '/src/Bootstrap.php' );
		$pro_rest = (string) file_get_contents( $pro . '/src/Admin/ProRestController.php' );
		$pro_run  = (string) file_get_contents( $pro . '/assets/src/utils/fullSiteTranslator.js' );
		$pro_tab  = (string) file_get_contents( $pro . '/assets/src/tabs/BulkTranslateTab.jsx' );

		foreach (
			array(
				array( $pro_boot, "'admin_texts'", 'Pro Bootstrap admin_texts queue handler' ),
				array( $pro_boot, "array( 'site', 'gettext', 'admin_texts' )", 'Pro Bootstrap Admin-only owner validation for admin_texts' ),
				array( $pro_rest, "elseif ( 'admin_texts' === \$job_type )", 'ProRestController admin_texts key validation & preservation' ),
				array( $pro_run, 'includePluginsThemes: true', 'Pro runner official plugin/theme pack installation' ),
				array( $pro_run, "type: 'admin_texts'", 'Pro runner admin_texts queue stage' ),
				array( $pro_tab, 'mlbs:open-translate-all', 'Pro BulkTranslateTab Overview 1-click listener' ),
				array( $pro_tab, 'allIncludeDrafts', 'Pro BulkTranslateTab include drafts toggle' ),
			) as $chk
		) {
			if ( ! str_contains( $chk[0], $chk[1] ) ) {
				throw new \RuntimeException( "Pro sync check failed: missing {$chk[2]} ({$chk[1]})." );
			}
		}
	}
}
