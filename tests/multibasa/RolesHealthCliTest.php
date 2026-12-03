<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for Wave 3 (Roles RBAC, Site Health & WP-CLI helpers).
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Admin\SiteHealth;
use MultiBasa\Core\Roles;
use MultiBasa\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class RolesHealthCliTest {

	public function test_roles_sanitize_blocks_administrator_subscriber_and_built_in_role(): void {
		$clean = Roles::sanitize_role_list(
			array(
				'Editor',
				'administrator',
				'subscriber',
				Roles::ROLE_TRANSLATOR,
				'shop_manager',
				'editor',
				'invalid role!@#',
			)
		);

		if ( in_array( 'administrator', $clean, true ) || in_array( 'subscriber', $clean, true ) || in_array( Roles::ROLE_TRANSLATOR, $clean, true ) ) {
			throw new \RuntimeException( 'Blocked or built-in roles must never appear in delegated translator_roles: ' . json_encode( $clean ) );
		}
		if ( ! in_array( 'editor', $clean, true ) || ! in_array( 'shop_manager', $clean, true ) ) {
			throw new \RuntimeException( 'Valid delegated roles missing: ' . json_encode( $clean ) );
		}
		if ( count( array_unique( $clean ) ) !== count( $clean ) ) {
			throw new \RuntimeException( 'Duplicate role slugs must be deduplicated.' );
		}
	}

	public function test_settings_wave3_translator_roles_defaults_and_sanitize(): void {
		$settings = new Settings();
		$defaults = $settings->defaults();
		if ( ! isset( $defaults['translator_roles'] ) || array() !== $defaults['translator_roles'] ) {
			throw new \RuntimeException( 'translator_roles must default to empty array (opt-in delegation).' );
		}

		$clean = $settings->sanitize(
			array(
				'translator_roles' => array( 'editor', 'subscriber', 'administrator', 'author' ),
			)
		);
		if ( array( 'editor', 'author' ) !== $clean['translator_roles'] ) {
			throw new \RuntimeException( 'Settings translator_roles sanitization mismatch: ' . json_encode( $clean['translator_roles'] ) );
		}
	}

	public function test_site_health_static_detectors_and_cli_class_availability(): void {
		$seo = SiteHealth::detect_seo_plugin();
		if ( '' === $seo ) {
			throw new \RuntimeException( 'SiteHealth::detect_seo_plugin() must return a non-empty string.' );
		}
		$caches = SiteHealth::detect_cache_plugins();
		if ( ! is_array( $caches ) ) {
			throw new \RuntimeException( 'SiteHealth::detect_cache_plugins() must return an array.' );
		}
		if ( ! class_exists( '\MultiBasa\Cli\MultiBasaCommand' ) ) {
			throw new \RuntimeException( 'WP-CLI MultiBasaCommand class failed to autoload.' );
		}
		foreach ( array( 'status', 'translate', 'queue', 'compile_mo', 'export', 'import', 'flush_cache', 'build_status_rows', 'resolve_target_locales' ) as $method ) {
			if ( ! method_exists( '\MultiBasa\Cli\MultiBasaCommand', $method ) ) {
				throw new \RuntimeException( "Missing MultiBasaCommand method: {$method}" );
			}
		}
	}
}
