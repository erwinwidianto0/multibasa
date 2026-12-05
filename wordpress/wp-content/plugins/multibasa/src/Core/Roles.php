<?php
/**
 * Role-Based Access Control (RBAC) manager for MultiBasa Translators.
 *
 * Isolates translation workflows (`mlbs_translate_content`) from sensitive
 * site/API settings (`manage_options`), and registers the dedicated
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
	 * Check whether the current user can manage full MultiBasa settings (API keys and languages).
	 */
	public static function can_manage(): bool {
		return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
	}

	/**
	 * Check whether the current user can translate content, glossary, visual strings, and site strings.
	 */
	public static function can_translate(): bool {
		if ( ! function_exists( 'current_user_can' ) ) {
			return false;
		}
		return current_user_can( 'manage_options' ) || current_user_can( self::CAP_TRANSLATE );
	}

	/**
	 * Object-level permission check for accessing or translating a specific WordPress post/page/CPT/media.
	 *
	 * Prevents horizontal/vertical privilege escalation: delegated translators without `edit_post`
	 * can only access publicly published, non-password-protected posts of viewable post types
	 * (never drafts, private posts, password-protected posts, or non-public CPTs).
	 */
	public static function can_translate_post( int $post_id ): bool {
		if ( $post_id <= 0 || ! function_exists( 'current_user_can' ) || ! function_exists( 'get_post' ) ) {
			return false;
		}
		if ( function_exists( 'is_user_logged_in' ) && ! is_user_logged_in() ) {
			return false;
		}
		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || current_user_can( 'edit_post', $post_id ) ) {
			return true;
		}
		if ( ! self::can_translate() ) {
			return false;
		}
		if ( 'attachment' === $post->post_type ) {
			if ( 'inherit' !== $post->post_status ) {
				return false;
			}
			$parent_id = (int) $post->post_parent;
			if ( $parent_id === $post_id ) {
				return false;
			}
			return 0 === $parent_id || self::can_translate_post( $parent_id );
		}
		if ( 'publish' !== $post->post_status || '' !== (string) $post->post_password ) {
			return false;
		}
		return function_exists( 'is_post_type_viewable' ) && is_post_type_viewable( (string) $post->post_type );
	}

	/**
	 * Object-level permission check for accessing or translating a specific WordPress comment.
	 *
	 * Blocks access to unapproved/spam/trashed comments and comments attached to inaccessible posts.
	 */
	public static function can_translate_comment( int $comment_id ): bool {
		if ( $comment_id <= 0 || ! function_exists( 'current_user_can' ) || ! function_exists( 'get_comment' ) ) {
			return false;
		}
		if ( function_exists( 'is_user_logged_in' ) && ! is_user_logged_in() ) {
			return false;
		}
		$comment = get_comment( $comment_id );
		if ( ! ( $comment instanceof \WP_Comment ) ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}
		$parent_id = (int) $comment->comment_post_ID;
		if ( current_user_can( 'edit_comment', $comment_id ) || current_user_can( 'moderate_comments' ) ) {
			return $parent_id <= 0 || self::can_translate_post( $parent_id );
		}
		if ( ! self::can_translate() ) {
			return false;
		}
		if ( '1' !== (string) $comment->comment_approved ) {
			return false;
		}
		return $parent_id > 0 && self::can_translate_post( $parent_id );
	}

	/**
	 * Object-level permission check for accessing or translating a taxonomy term.
	 */
	public static function can_translate_term( int $term_id ): bool {
		if ( $term_id <= 0 || ! function_exists( 'current_user_can' ) || ! function_exists( 'get_term' ) ) {
			return false;
		}
		if ( function_exists( 'is_user_logged_in' ) && ! is_user_logged_in() ) {
			return false;
		}
		$term = get_term( $term_id );
		if ( ! ( $term instanceof \WP_Term ) ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || current_user_can( 'edit_term', $term_id ) ) {
			return true;
		}
		if ( ! self::can_translate() ) {
			return false;
		}
		$tax = function_exists( 'get_taxonomy' ) ? get_taxonomy( (string) $term->taxonomy ) : null;
		return is_object( $tax ) && ! empty( $tax->public );
	}

	/**
	 * Object-level permission check for accessing or translating a public author bio.
	 */
	public static function can_translate_user( int $user_id ): bool {
		if ( $user_id <= 0 || ! function_exists( 'current_user_can' ) || ! function_exists( 'get_userdata' ) ) {
			return false;
		}
		if ( function_exists( 'is_user_logged_in' ) && ! is_user_logged_in() ) {
			return false;
		}
		if ( ! ( get_userdata( $user_id ) instanceof \WP_User ) ) {
			return false;
		}
		if ( current_user_can( 'manage_options' ) || current_user_can( 'edit_user', $user_id ) ) {
			return true;
		}
		if ( ! self::can_translate() ) {
			return false;
		}
		if ( function_exists( 'count_user_posts' ) ) {
			return (int) count_user_posts( $user_id, array( 'post', 'page' ), true ) > 0;
		}
		return false;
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
