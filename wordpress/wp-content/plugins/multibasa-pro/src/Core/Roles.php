<?php
/**
 * Role-Based Access Control (RBAC) manager for MultiBasa Translators.
 *
 * Isolates translation workflows (`mlbs_translate_content`) from sensitive
 * site/API/license settings (`manage_options`), and registers the dedicated
 * `mlbs_translator` WordPress role cleanly.
 *
 * @package MultiBasa\Core
 */

declare(strict_types=1);

namespace MultiBasa\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Roles {

	public const CAP_TRANSLATE   = 'mlbs_translate_content';
	public const ROLE_TRANSLATOR = 'mlbs_translator';
	public const VERSION_OPTION  = 'mlbs_roles_version';
	public const ROLES_VERSION   = '1.0.0';

	/**
	 * Roles that must never be toggleable as translator delegations.
	 *
	 * @var array<int, string>
	 */
	private const BLOCKED_ROLES = array( 'administrator', 'subscriber' );

	/**
	 * Sanitize a list of delegated translator role slugs (pure PHP, CLI-test safe).
	 *
	 * @param mixed $raw Raw role slugs array.
	 * @return array<int, string>
	 */
	public static function sanitize_role_list( mixed $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$out = array();
		foreach ( $raw as $item ) {
			$slug = preg_replace( '/[^a-z0-9_-]/', '', strtolower( trim( (string) $item ) ) ) ?? '';
			if (
				'' === $slug ||
				self::ROLE_TRANSLATOR === $slug ||
				in_array( $slug, self::BLOCKED_ROLES, true )
			) {
				continue;
			}
			$out[] = $slug;
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Check whether the current user can manage full MultiBasa settings (API keys, license, languages).
	 */
	public static function can_manage(): bool {
		return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
	}

	/**
	 * Check whether the current user can translate content, glossary, visual strings, and .po/.mo strings.
	 */
	public static function can_translate(): bool {
		if ( ! function_exists( 'current_user_can' ) ) {
			return false;
		}
		return current_user_can( 'manage_options' ) || current_user_can( self::CAP_TRANSLATE );
	}

	/**
	 * Ensure the dedicated `mlbs_translator` role exists and synchronize `mlbs_translate_content`
	 * capabilities across all WordPress roles.
	 *
	 * @param array<int, string> $allowed_roles Additional role slugs delegated by an Administrator.
	 * @return void
	 */
	public static function sync( array $allowed_roles = array() ): void {
		if ( ! function_exists( 'wp_roles' ) || ! function_exists( 'add_role' ) ) {
			return;
		}

		$clean_allowed = self::sanitize_role_list( $allowed_roles );

		$translator_role = get_role( self::ROLE_TRANSLATOR );
		if ( ! ( $translator_role instanceof \WP_Role ) ) {
			add_role(
				self::ROLE_TRANSLATOR,
				'MultiBasa Translator',
				array(
					'read'              => true,
					self::CAP_TRANSLATE => true,
				)
			);
			$translator_role = get_role( self::ROLE_TRANSLATOR );
		}
		if ( $translator_role instanceof \WP_Role ) {
			if ( ! $translator_role->has_cap( 'read' ) ) {
				$translator_role->add_cap( 'read' );
			}
			if ( ! $translator_role->has_cap( self::CAP_TRANSLATE ) ) {
				$translator_role->add_cap( self::CAP_TRANSLATE );
			}
		}

		$admin_role = get_role( 'administrator' );
		if ( $admin_role instanceof \WP_Role && ! $admin_role->has_cap( self::CAP_TRANSLATE ) ) {
			$admin_role->add_cap( self::CAP_TRANSLATE );
		}

		$wp_roles = wp_roles();
		if ( ! is_object( $wp_roles ) || ! is_array( $wp_roles->roles ) ) {
			return;
		}

		foreach ( array_keys( $wp_roles->roles ) as $slug ) {
			$slug_str = (string) $slug;
			if ( 'administrator' === $slug_str || self::ROLE_TRANSLATOR === $slug_str ) {
				continue;
			}
			$role = get_role( $slug_str );
			if ( ! ( $role instanceof \WP_Role ) ) {
				continue;
			}
			$should_have = in_array( $slug_str, $clean_allowed, true );
			if ( $should_have && ! $role->has_cap( self::CAP_TRANSLATE ) ) {
				$role->add_cap( self::CAP_TRANSLATE );
			} elseif ( ! $should_have && $role->has_cap( self::CAP_TRANSLATE ) ) {
				$role->remove_cap( self::CAP_TRANSLATE );
			}
		}

		if ( function_exists( 'update_option' ) ) {
			update_option( self::VERSION_OPTION, self::ROLES_VERSION, false );
		}
	}

	/**
	 * Lightweight one-time sync on `init` when roles have not yet been initialized for this plugin version.
	 *
	 * @param array<int, string> $allowed_roles Current configured translator roles.
	 * @return void
	 */
	public static function maybe_sync( array $allowed_roles = array() ): void {
		if ( ! function_exists( 'get_option' ) || ! function_exists( 'get_role' ) ) {
			return;
		}
		$ver         = (string) get_option( self::VERSION_OPTION, '' );
		$admin_role  = get_role( 'administrator' );
		$trans_role  = get_role( self::ROLE_TRANSLATOR );
		$needs_setup = ( self::ROLES_VERSION !== $ver )
			|| ! ( $trans_role instanceof \WP_Role )
			|| ( $admin_role instanceof \WP_Role && ! $admin_role->has_cap( self::CAP_TRANSLATE ) );

		if ( $needs_setup ) {
			self::sync( $allowed_roles );
		}
	}

	/**
	 * Build metadata list of editable WordPress roles for Admin Team Access UI.
	 *
	 * @param array<int, string> $allowed_roles Configured delegated roles.
	 * @return array<int, array{slug: string, name: string, locked: bool, enabled: bool}>
	 */
	public static function get_assignable_roles( array $allowed_roles = array() ): array {
		if ( ! function_exists( 'wp_roles' ) ) {
			return array();
		}
		$clean_allowed = self::sanitize_role_list( $allowed_roles );
		$wp_roles      = wp_roles();
		if ( ! is_object( $wp_roles ) || ! is_array( $wp_roles->roles ) ) {
			return array();
		}

		$list = array();
		// Put built-in dedicated MultiBasa Translator role first as always-enabled reference.
		$list[] = array(
			'slug'    => self::ROLE_TRANSLATOR,
			'name'    => 'MultiBasa Translator',
			'locked'  => true,
			'enabled' => true,
		);

		foreach ( $wp_roles->roles as $slug => $details ) {
			$slug_str = (string) $slug;
			if ( self::ROLE_TRANSLATOR === $slug_str || in_array( $slug_str, self::BLOCKED_ROLES, true ) ) {
				continue;
			}
			$raw_name = (string) ( $details['name'] ?? $slug_str );
			$label    = function_exists( 'translate_user_role' ) ? translate_user_role( $raw_name ) : $raw_name;
			$list[]   = array(
				'slug'    => $slug_str,
				'name'    => $label,
				'locked'  => false,
				'enabled' => in_array( $slug_str, $clean_allowed, true ),
			);
		}

		return $list;
	}

	/**
	 * Cleanly remove custom translator capability from all roles and delete `mlbs_translator` role on uninstall.
	 *
	 * @return void
	 */
	public static function uninstall_cleanup(): void {
		if ( function_exists( 'wp_roles' ) ) {
			$wp_roles = wp_roles();
			if ( is_object( $wp_roles ) && is_array( $wp_roles->roles ) ) {
				foreach ( array_keys( $wp_roles->roles ) as $slug ) {
					$role = get_role( (string) $slug );
					if ( $role instanceof \WP_Role && $role->has_cap( self::CAP_TRANSLATE ) ) {
						$role->remove_cap( self::CAP_TRANSLATE );
					}
				}
			}
		}
		if ( function_exists( 'remove_role' ) ) {
			remove_role( self::ROLE_TRANSLATOR );
		}
		if ( function_exists( 'delete_option' ) ) {
			delete_option( self::VERSION_OPTION );
		}
	}
}
