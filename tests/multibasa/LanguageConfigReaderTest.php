<?php
/**
 * Unit tests for LanguageConfigReader (wpml-config.xml safe parser, XXE/size/path guards, wildcards, depth limits).
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Compat\LanguageConfigReader;

final class LanguageConfigReaderTest {

	public function test_parses_real_local_wpml_config_files_read_only(): void {
		$wp_content = dirname( ABSPATH, 2 );
		$checks     = array(
			array(
				'path'             => $wp_content . '/themes/astra/wpml-config.xml',
				'min_admin_opts'   => 1,
				'expected_cf'      => 0, // Astra marks all 24 custom-fields as action="copy".
				'must_have_option' => 'astra-settings',
				'must_have_leaf'   => 'header-button1-text',
			),
			array(
				'path'             => $wp_content . '/plugins/seo-by-rank-math/wpml-config.xml',
				'min_admin_opts'   => 1,
				'expected_cf_min'  => 7,
				'must_have_option' => 'rank-math-options-titles',
				'must_have_leaf'   => 'pt_*_title',
			),
			array(
				'path'             => $wp_content . '/plugins/wordpress-seo/wpml-config.xml',
				'min_admin_opts'   => 1,
				'expected_cf_min'  => 5,
				'must_have_option' => 'wpseo_titles',
			),
			array(
				'path'             => $wp_content . '/plugins/all-in-one-seo-pack/wpml-config.xml',
				'min_admin_opts'   => 1,
				'expected_cf_min'  => 5,
				'must_have_option' => 'aioseo_options_localized',
			),
		);

		foreach ( $checks as $c ) {
			if ( ! is_file( $c['path'] ) ) {
				continue;
			}
			$raw = file_get_contents( $c['path'] );
			assert( is_string( $raw ) && '' !== $raw, 'Could not read ' . $c['path'] );
			$parsed = LanguageConfigReader::parse_xml_string( $raw, basename( dirname( $c['path'] ) ) );
			assert( true === $parsed['ok'], 'Failed parsing real wpml-config.xml: ' . $c['path'] . ' (' . $parsed['error'] . ')' );
			assert( count( $parsed['admin_texts'] ) >= $c['min_admin_opts'], 'Expected admin_texts in ' . $c['path'] );
			assert( isset( $parsed['admin_texts'][ $c['must_have_option'] ] ), 'Missing option ' . $c['must_have_option'] . ' in ' . $c['path'] );

			if ( isset( $c['expected_cf'] ) ) {
				assert( count( $parsed['custom_fields'] ) === $c['expected_cf'], 'Expected exact custom_fields count for ' . $c['path'] );
			}
			if ( isset( $c['expected_cf_min'] ) ) {
				assert( count( $parsed['custom_fields'] ) >= $c['expected_cf_min'], 'Expected min custom_fields count for ' . $c['path'] );
			}
			if ( isset( $c['must_have_leaf'] ) ) {
				$tree = $parsed['admin_texts'][ $c['must_have_option'] ];
				assert( is_array( $tree ) && array_key_exists( $c['must_have_leaf'], $tree ), 'Missing leaf ' . $c['must_have_leaf'] . ' in ' . $c['path'] );
			}
		}
	}

	public function test_rejects_xxe_doctype_entity_and_oversized_xml(): void {
		$xxe = '<?xml version="1.0"?><!DOCTYPE foo [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><wpml-config><admin-texts><key name="opt"/></admin-texts></wpml-config>';
		$res = LanguageConfigReader::parse_xml_string( $xxe, 'evil' );
		assert( false === $res['ok'] && 'doctype_rejected' === $res['error'], 'XXE DOCTYPE/ENTITY must be rejected' );

		$entity_only = '<wpml-config><!ENTITY boom "abc"><admin-texts><key name="opt"/></admin-texts></wpml-config>';
		$res2        = LanguageConfigReader::parse_xml_string( $entity_only, 'evil2' );
		assert( false === $res2['ok'] && 'doctype_rejected' === $res2['error'], 'Bare <!ENTITY must be rejected' );

		$huge = '<wpml-config><admin-texts><key name="a">' . str_repeat( '<!--x-->', 70000 ) . '</key></admin-texts></wpml-config>';
		assert( strlen( $huge ) > LanguageConfigReader::MAX_FILE_BYTES, 'Test payload must exceed 512KB' );
		$res3 = LanguageConfigReader::parse_xml_string( $huge, 'huge' );
		assert( false === $res3['ok'] && 'too_large' === $res3['error'], 'Files > 512KB must be rejected' );
	}

	public function test_rejects_path_outside_theme_and_plugin_roots(): void {
		$wp_content  = dirname( ABSPATH, 2 );
		$themes_root = $wp_content . '/themes';
		$plugin_root = $wp_content . '/plugins';
		$roots       = array( $themes_root, $plugin_root );

		// Valid real path inside themes root.
		$astra_xml = $themes_root . '/astra/wpml-config.xml';
		if ( is_file( $astra_xml ) ) {
			assert( null !== LanguageConfigReader::validate_allowed_path( $astra_xml, $roots ), 'Valid Astra wpml-config.xml should pass' );
		}

		// Path traversal & outside roots must be rejected.
		assert( null === LanguageConfigReader::validate_allowed_path( '/etc/passwd', $roots ), 'Non-XML / outside root rejected' );
		assert( null === LanguageConfigReader::validate_allowed_path( $themes_root . '/../wp-config.php', $roots ), 'Traversal to wp-config.php rejected' );
		assert( null === LanguageConfigReader::validate_allowed_path( $plugin_root . '/multibasa/phpcs.xml', array( $themes_root ) ), 'Plugin XML rejected when only theme root allowed' );

		// Create temporary XML outside allowed roots and verify rejection.
		$tmp_xml = sys_get_temp_dir() . '/mlbs_outside_test_' . uniqid() . '.xml';
		file_put_contents( $tmp_xml, '<wpml-config></wpml-config>' );
		try {
			assert( null === LanguageConfigReader::validate_allowed_path( $tmp_xml, $roots ), 'Temp XML outside theme/plugin roots must be rejected' );
		} finally {
			if ( file_exists( $tmp_xml ) ) {
				unlink( $tmp_xml );
			}
		}
	}

	public function test_wildcards_depth_cap_and_custom_field_actions(): void {
		assert( true === LanguageConfigReader::match_key_pattern( '*', 'anything_123' ), 'Bare wildcard matches any key' );
		assert( true === LanguageConfigReader::match_key_pattern( 'pt_*_title', 'pt_product_title' ), 'Partial glob matches' );
		assert( false === LanguageConfigReader::match_key_pattern( 'pt_*_title', 'tax_category_title' ), 'Partial glob rejects mismatch' );
		assert( true === LanguageConfigReader::match_key_pattern( 'header-button1-text', 'header-button1-text' ), 'Exact match works' );

		// Build nesting deeper than MAX_DEPTH (6) + mixed custom-field actions.
		$xml = '<wpml-config>
			<custom-fields>
				<custom-field action="translate">hero_headline</custom-field>
				<custom-field action="copy">price_id</custom-field>
				<custom-field action="ignore">internal_flag</custom-field>
				<custom-field action="copy-once">legacy_code</custom-field>
			</custom-fields>
			<admin-texts>
				<key name="my_theme_opt">
					<key name="lvl1">
						<key name="lvl2">
							<key name="lvl3">
								<key name="lvl4">
									<key name="lvl5">
										<key name="lvl6">
											<key name="lvl7_too_deep" />
										</key>
									</key>
								</key>
							</key>
						</key>
					</key>
					<key name="banner_title" />
				</key>
			</admin-texts>
		</wpml-config>';

		$parsed = LanguageConfigReader::parse_xml_string( $xml, 'TestTheme' );
		assert( true === $parsed['ok'], 'Valid synthetic XML should parse' );
		assert( array( 'hero_headline' ) === $parsed['custom_fields'], 'Only action="translate" custom-fields should be collected' );
		$opt_tree = $parsed['admin_texts']['my_theme_opt'] ?? array();
		assert( true === ( $opt_tree['banner_title'] ?? false ), 'Shallow leaf banner_title should be kept' );
		assert( ! isset( $opt_tree['lvl1']['lvl2']['lvl3']['lvl4']['lvl5']['lvl6']['lvl7_too_deep'] ), 'Depth > 6 must not be indexed' );
	}
}
