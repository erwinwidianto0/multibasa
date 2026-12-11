<?php
/**
 * Unit tests for bundled theme & plugin compatibility profiles (`CompatRegistry`).
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Compat\CompatRegistry;
use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Frontend\Router;

final class CompatRegistryTest {

	public function test_all_bundled_profiles_load_validate_and_have_unique_ids(): void {
		$dir   = dirname( __DIR__, 2 ) . '/wordpress/wp-content/plugins/multibasa/src/Compat/profiles';
		$files = array_values(
			array_filter(
				glob( $dir . '/*.php' ) ?: array(),
				static fn( string $f ): bool => 'index.php' !== basename( $f )
			)
		);
		if ( count( $files ) < 18 ) {
			throw new \RuntimeException( 'Expected at least 18 bundled profiles, found: ' . count( $files ) );
		}

		$reg      = new CompatRegistry();
		$profiles = $reg->all_profiles();
		if ( count( $profiles ) !== count( $files ) ) {
			throw new \RuntimeException( 'One or more bundled profiles failed schema validation: loaded ' . count( $profiles ) . ' of ' . count( $files ) );
		}

		$ids = array();
		foreach ( $profiles as $p ) {
			if ( isset( $ids[ $p['id'] ] ) ) {
				throw new \RuntimeException( 'Duplicate profile id: ' . $p['id'] );
			}
			$ids[ $p['id'] ] = true;
			foreach ( (array) $p['exclude'] as $ex ) {
				if ( ! CompatRegistry::is_valid_simple_shield_selector( (string) $ex ) ) {
					throw new \RuntimeException( "Profile {$p['id']} has invalid simple exclude selector: {$ex}" );
				}
			}
		}
	}

	public function test_validate_profile_rejects_complex_exclude_xss_attrs_and_bad_toggles(): void {
		$bad_exclude = CompatRegistry::validate_profile(
			array(
				'id'      => 'bad-ex',
				'label'   => 'Bad',
				'type'    => 'plugin',
				'exclude' => array( '.parent > .child' ),
			)
		);
		if ( null !== $bad_exclude ) {
			throw new \RuntimeException( 'Complex combinator selector in exclude must be rejected.' );
		}

		$bad_attr = CompatRegistry::validate_profile(
			array(
				'id'         => 'bad-attr',
				'label'      => 'Bad Attr',
				'type'       => 'plugin',
				'attributes' => array( 'onclick' ),
			)
		);
		if ( null !== $bad_attr ) {
			throw new \RuntimeException( 'Unsafe attribute onclick in profile must be rejected.' );
		}

		$bad_toggle = CompatRegistry::validate_profile(
			array(
				'id'      => 'bad-tg',
				'label'   => 'Bad Toggle',
				'type'    => 'theme',
				'toggles' => array(
					array(
						'key'      => 'm',
						'open'     => '.btn<script>',
						'viewport' => 'mobile',
					),
				),
			)
		);
		if ( null !== $bad_toggle ) {
			throw new \RuntimeException( 'Malformed toggle selector must be rejected.' );
		}
	}

	public function test_router_merges_compat_exclusions_and_caps_total_at_80(): void {
		$reg = new CompatRegistry();
		// Generic profile is always active -> clones include .swiper-slide-duplicate.
		$cfg = $reg->bridge_config( 'id' );
		if ( ! in_array( '.swiper-slide-duplicate', (array) $cfg['clones'], true ) ) {
			throw new \RuntimeException( 'Generic slider clones must be active in bridge_config.' );
		}

		$settings = new Settings();
		$router   = new Router( $settings, new TranslationRepo(), $reg );
		$excl     = $router->get_excluded_selectors();
		if ( count( $excl ) > 80 ) {
			throw new \RuntimeException( 'Router excluded selectors exceeded 80 cap: ' . count( $excl ) );
		}

		// Verify bridge JS looks up toggle selector strictly from COMPAT_TOGGLES config, never from message payload.
		$bridge = (string) file_get_contents( dirname( __DIR__, 2 ) . '/wordpress/wp-content/plugins/multibasa/assets/live-editor/live-preview-bridge.js' );
		if ( ! str_contains( $bridge, 'runCompatToggle(String(msg.key))' ) || str_contains( $bridge, 'querySelector(msg.' ) ) {
			throw new \RuntimeException( 'Bridge compat toggle must look up selector strictly by key in COMPAT_TOGGLES, never from message payload.' );
		}
	}
}
