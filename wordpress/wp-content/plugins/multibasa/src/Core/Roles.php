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
	 * Check whether a specific user ID can manage full MultiBasa settings.
	 */
	public static function can_user_manage( int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}
		if ( function_exists( 'get_current_user_id' ) && function_exists( 'is_user_logged_in' ) && is_user_logged_in() && (int) get_current_user_id() === $user_id ) {
			return self::can_manage();
		}
		return function_exists( 'user_can' ) && user_can( $user_id, 'manage_options' );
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
	 * Check whether a specific user ID holds translation capabilities.
	 */
	public static function can_user_translate( int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}
		if ( function_exists( 'get_current_user_id' ) && function_exists( 'is_user_logged_in' ) && is_user_logged_in() && (int) get_current_user_id() === $user_id ) {
			return self::can_translate();
		}
		return function_exists( 'user_can' ) && ( user_can( $user_id, 'manage_options' ) || user_can( $user_id, self::CAP_TRANSLATE ) );
	}

	/**
	 * Evaluate capability either against current logged-in request user or an explicit user ID (cron/worker safe).
	 *
	 * @param int        $user_id User ID (`0` resolves to current request user when logged in).
	 * @param string     $cap     WordPress capability name.
	 * @param int|null   $obj_id  Optional object ID argument.
	 * @return bool
	 */
	private static function user_has_cap( int $user_id, string $cap, ?int $obj_id = null ): bool {
		$use_current = ( $user_id <= 0 )
			|| ( function_exists( 'get_current_user_id' ) && function_exists( 'is_user_logged_in' ) && is_user_logged_in() && (int) get_current_user_id() === $user_id );
		if ( $use_current ) {
			if ( ! function_exists( 'current_user_can' ) ) {
				return false;
			}
			if ( function_exists( 'is_user_logged_in' ) && ! is_user_logged_in() ) {
				return false;
			}
			return null !== $obj_id ? current_user_can( $cap, $obj_id ) : current_user_can( $cap );
		}
		if ( ! function_exists( 'user_can' ) ) {
			return false;
		}
		if ( function_exists( 'get_userdata' ) && ! ( get_userdata( $user_id ) instanceof \WP_User ) ) {
			return false;
		}
		return null !== $obj_id ? user_can( $user_id, $cap, $obj_id ) : user_can( $user_id, $cap );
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
		$uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		return self::can_user_translate_post( $uid, $post_id );
	}

	/**
	 * User-scoped post/media translation authorization (used by background queue workers with owner tracking).
	 */
	public static function can_user_translate_post( int $user_id, int $post_id ): bool {
		if ( $post_id <= 0 || ! function_exists( 'get_post' ) ) {
			return false;
		}
		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return false;
		}
		if ( 'trash' === $post->post_status || 'auto-draft' === $post->post_status || 'revision' === $post->post_type ) {
			return false;
		}
		if ( self::user_has_cap( $user_id, 'manage_options' ) ) {
			return true;
		}

		$can_tr = $user_id > 0 ? self::can_user_translate( $user_id ) : self::can_translate();

		if ( 'attachment' === $post->post_type ) {
			if ( 'inherit' !== $post->post_status ) {
				return false;
			}
			if ( ! $can_tr && ! self::user_has_cap( $user_id, 'edit_post', $post_id ) ) {
				return false;
			}
			if ( ! self::user_has_cap( $user_id, 'read_post', $post_id ) ) {
				return false;
			}
			$parent_id = (int) $post->post_parent;
			if ( $parent_id === $post_id ) {
				return false;
			}
			return 0 === $parent_id || self::can_user_translate_post( $user_id, $parent_id );
		}

		if ( function_exists( 'is_post_type_viewable' ) && ! is_post_type_viewable( (string) $post->post_type ) ) {
			return false;
		}
		if ( self::user_has_cap( $user_id, 'edit_post', $post_id ) ) {
			return true;
		}
		if ( ! $can_tr ) {
			return false;
		}
		if ( 'publish' !== $post->post_status || '' !== (string) $post->post_password ) {
			return false;
		}
		return true;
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
		$uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		return self::can_user_translate_comment( $uid, $comment_id );
	}

	/**
	 * User-scoped comment translation authorization.
	 */
	public static function can_user_translate_comment( int $user_id, int $comment_id ): bool {
		if ( $comment_id <= 0 || ! function_exists( 'get_comment' ) ) {
			return false;
		}
		$comment = get_comment( $comment_id );
		if ( ! ( $comment instanceof \WP_Comment ) ) {
			return false;
		}
		if ( in_array( (string) $comment->comment_approved, array( 'trash', 'spam', 'post-trashed' ), true ) ) {
			return false;
		}
		if ( self::user_has_cap( $user_id, 'manage_options' ) ) {
			return true;
		}
		$parent_id = (int) $comment->comment_post_ID;
		if ( self::user_has_cap( $user_id, 'edit_comment', $comment_id ) || self::user_has_cap( $user_id, 'moderate_comments' ) ) {
			return $parent_id <= 0 || self::can_user_translate_post( $user_id, $parent_id );
		}
		$can_tr = $user_id > 0 ? self::can_user_translate( $user_id ) : self::can_translate();
		if ( ! $can_tr ) {
			return false;
		}
		if ( '1' !== (string) $comment->comment_approved ) {
			return false;
		}
		return $parent_id > 0 && self::can_user_translate_post( $user_id, $parent_id );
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
		$uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		return self::can_user_translate_term( $uid, $term_id );
	}

	/**
	 * Determine whether a taxonomy is publicly viewable on the frontend (excludes `nav_menu`, `link_category`, `wp_theme`, etc.).
	 */
	public static function is_viewable_taxonomy( string $taxonomy ): bool {
		if ( '' === $taxonomy || 'post_format' === $taxonomy || ! function_exists( 'get_taxonomy' ) ) {
			return false;
		}
		$tax = get_taxonomy( $taxonomy );
		if ( ! is_object( $tax ) ) {
			return false;
		}
		if ( function_exists( 'is_taxonomy_viewable' ) ) {
			return (bool) is_taxonomy_viewable( $tax );
		}
		return ! empty( $tax->public );
	}

	/**
	 * User-scoped taxonomy term translation authorization.
	 */
	public static function can_user_translate_term( int $user_id, int $term_id ): bool {
		if ( $term_id <= 0 || ! function_exists( 'get_term' ) ) {
			return false;
		}
		$term = get_term( $term_id );
		if ( ! ( $term instanceof \WP_Term ) ) {
			return false;
		}
		if ( self::user_has_cap( $user_id, 'manage_options' ) ) {
			return true;
		}
		if ( ! self::is_viewable_taxonomy( (string) $term->taxonomy ) ) {
			return false;
		}
		if ( self::user_has_cap( $user_id, 'edit_term', $term_id ) ) {
			return true;
		}
		return $user_id > 0 ? self::can_user_translate( $user_id ) : self::can_translate();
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
		$uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		return self::can_user_translate_user( $uid, $user_id );
	}

	/**
	 * User-scoped author bio translation authorization.
	 */
	public static function can_user_translate_user( int $actor_id, int $target_user_id ): bool {
		if ( $target_user_id <= 0 || ! function_exists( 'get_userdata' ) ) {
			return false;
		}
		if ( ! ( get_userdata( $target_user_id ) instanceof \WP_User ) ) {
			return false;
		}
		if ( self::user_has_cap( $actor_id, 'manage_options' ) || self::user_has_cap( $actor_id, 'edit_user', $target_user_id ) ) {
			return true;
		}
		$can_tr = $actor_id > 0 ? self::can_user_translate( $actor_id ) : self::can_translate();
		if ( ! $can_tr ) {
			return false;
		}
		if ( function_exists( 'count_user_posts' ) ) {
			$public_types = class_exists( '\MultiBasa\Integrations\ContentTranslator' ) && function_exists( 'get_post_types' )
				? \MultiBasa\Integrations\ContentTranslator::get_public_post_types()
				: array( 'post', 'page' );
			if ( empty( $public_types ) ) {
				$public_types = array( 'post', 'page' );
			}
			return (int) count_user_posts( $target_user_id, $public_types, true ) > 0;
		}
		return false;
	}

	/**
	 * Strictly parse a `visual_string` scope key (`global`, `p<ID>`, `t<ID>`, or canonical `u<12-hex>` URL hash)
	 * or full database `field_key` (`<scope>__<hash>`).
	 *
	 * Malformed, empty, non-positive ID, or unknown scopes return `null` (fail-closed).
	 *
	 * @param string $scope_or_field_key     Raw scope key or DB `field_key`.
	 * @param bool   $require_field_key_format When true, requires `<scope>__<suffix>` DB `field_key` syntax.
	 * @return ?array{type: string, scope: string, object_id: int}
	 */
	public static function parse_visual_scope( string $scope_or_field_key, bool $require_field_key_format = false ): ?array {
		$raw = trim( $scope_or_field_key );
		if ( '' === $raw ) {
			return null;
		}

		if ( $require_field_key_format ) {
			if ( 1 !== preg_match( '/^([a-z0-9]+)__([a-zA-Z0-9_-]{1,64})$/', $raw, $fm ) ) {
				return null;
			}
			if ( str_contains( $fm[2], '__' ) ) {
				return null;
			}
			$scope_key = $fm[1];
		} else {
			if ( 1 !== preg_match( '/^[a-z0-9]+$/', $raw ) ) {
				return null;
			}
			$scope_key = $raw;
		}

		if ( 'global' === $scope_key ) {
			return array(
				'type'      => 'global',
				'scope'     => 'global',
				'object_id' => 0,
			);
		}

		if ( 1 === preg_match( '/^p([1-9]\d*)$/', $scope_key, $m ) ) {
			$post_id = (int) $m[1];
			if ( $post_id <= 0 ) {
				return null;
			}
			return array(
				'type'      => 'post',
				'scope'     => 'p' . $post_id,
				'object_id' => $post_id,
			);
		}

		if ( 1 === preg_match( '/^t([1-9]\d*)$/', $scope_key, $m ) ) {
			$term_id = (int) $m[1];
			if ( $term_id <= 0 ) {
				return null;
			}
			return array(
				'type'      => 'term',
				'scope'     => 't' . $term_id,
				'object_id' => $term_id,
			);
		}

		if ( 1 === preg_match( '/^u([0-9a-f]{12})$/', $scope_key, $m ) ) {
			return array(
				'type'      => 'url_hash',
				'scope'     => 'u' . $m[1],
				'object_id' => 0,
			);
		}

		return null;
	}

	/**
	 * Object-level permission check for reading, editing, or deleting a `visual_string` scope or DB `field_key`.
	 *
	 * @param string $scope_or_field_key       Scope token or DB `field_key`.
	 * @param bool   $require_field_key_format Require `<scope>__<hash>` format for DB rows.
	 * @return bool
	 */
	public static function can_manage_visual_scope( string $scope_or_field_key, bool $require_field_key_format = false ): bool {
		if ( ! function_exists( 'current_user_can' ) ) {
			return false;
		}
		if ( function_exists( 'is_user_logged_in' ) && ! is_user_logged_in() ) {
			return false;
		}
		$uid = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		return self::can_user_manage_visual_scope( $uid, $scope_or_field_key, $require_field_key_format );
	}

	/**
	 * User-scoped object-level authorization for a `visual_string` scope or DB `field_key`.
	 *
	 * Policy:
	 * - `global`: requires plugin translation capability (`can_user_translate` / `can_translate`).
	 * - `p<ID>`: requires `can_user_translate_post(user, ID)`.
	 * - `t<ID>`: requires `can_user_translate_term(user, ID)`.
	 * - `u<12-hex>`: opaque SHA-256 URL-path hash (cannot be inverted for object checks); restricted to Administrators (`can_user_manage`).
	 * - Unknown, malformed, or missing target objects: denied fail-closed.
	 *
	 * @param int    $user_id                  WordPress user ID (`0` resolves to current request user when logged in).
	 * @param string $scope_or_field_key       Scope token or DB `field_key`.
	 * @param bool   $require_field_key_format Require `<scope>__<hash>` format for DB rows.
	 * @return bool
	 */
	public static function can_user_manage_visual_scope(
		int $user_id,
		string $scope_or_field_key,
		bool $require_field_key_format = false
	): bool {
		$parsed = self::parse_visual_scope( $scope_or_field_key, $require_field_key_format );
		if ( null === $parsed ) {
			return false;
		}

		return match ( $parsed['type'] ) {
			'global'   => $user_id > 0 ? self::can_user_translate( $user_id ) : self::can_translate(),
			'post'     => self::can_user_translate_post( $user_id, (int) $parsed['object_id'] ),
			'term'     => self::can_user_translate_term( $user_id, (int) $parsed['object_id'] ),
			'url_hash' => $user_id > 0 ? self::can_user_manage( $user_id ) : self::can_manage(),
			default    => false,
		};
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
