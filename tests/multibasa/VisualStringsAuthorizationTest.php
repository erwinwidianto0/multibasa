<?php
/**
 * Unit & contract tests for Visual Strings Manager object-level RBAC.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Roles;

final class VisualStringsAuthorizationTest {

	public function test_parse_visual_scope_valid_and_malformed_inputs(): void {
		$global_bare = Roles::parse_visual_scope( 'global', false );
		if ( ! is_array( $global_bare ) || 'global' !== $global_bare['type'] || 'global' !== $global_bare['scope'] || 0 !== $global_bare['object_id'] ) {
			throw new \RuntimeException( 'Bare global scope should parse cleanly.' );
		}

		$global_fk = Roles::parse_visual_scope( 'global__0123456789abcdef01234567', true );
		if ( ! is_array( $global_fk ) || 'global' !== $global_fk['type'] ) {
			throw new \RuntimeException( 'Global field_key should parse cleanly.' );
		}

		$post_fk = Roles::parse_visual_scope( 'p42__abcdef1234567890abcdef12', true );
		if ( ! is_array( $post_fk ) || 'post' !== $post_fk['type'] || 'p42' !== $post_fk['scope'] || 42 !== $post_fk['object_id'] ) {
			throw new \RuntimeException( 'Post field_key p42__<hash> should parse cleanly.' );
		}

		$term_fk = Roles::parse_visual_scope( 't19__hero_cta-1', true );
		if ( ! is_array( $term_fk ) || 'term' !== $term_fk['type'] || 't19' !== $term_fk['scope'] || 19 !== $term_fk['object_id'] ) {
			throw new \RuntimeException( 'Term field_key t19__<hash> should parse cleanly.' );
		}

		$url_fk = Roles::parse_visual_scope( 'u8a5edab28263__0123456789abcdef01234567', true );
		if ( ! is_array( $url_fk ) || 'url_hash' !== $url_fk['type'] || 'u8a5edab28263' !== $url_fk['scope'] ) {
			throw new \RuntimeException( 'Canonical 12-hex url_hash field_key should parse cleanly.' );
		}

		$malformed_bare = array(
			'',
			'   ',
			'p0',
			'p01',
			'p-5',
			'p12abc',
			'P12',
			't0',
			't09',
			't-1',
			'u123',
			'u0',
			'u8a5edab2826',      // 11 hex chars
			'u8a5edab282634',    // 13 hex chars
			'u8a5edab2826g',     // non-hex char
			'user5',
			'user_5',
			'global_extra',
			'p12__abcdef',       // field_key passed when bare scope expected
			'../p12',
			'p12%',
			'all',
			'page',
		);
		foreach ( $malformed_bare as $bad ) {
			if ( null !== Roles::parse_visual_scope( $bad, false ) ) {
				throw new \RuntimeException( "Malformed bare scope must be rejected: {$bad}" );
			}
		}

		$malformed_field_keys = array(
			'',
			'global',
			'p12',
			'p12__',
			'p0__abcdef123456',
			't0__abcdef123456',
			'P12__abcdef123456',
			'p12__bad__double',
			'p12__bad space',
			'p12__bad!char',
			'u123__abcdef123456',
			'evil__abcdef123456',
			'../p12__abcdef123456',
			'p12__' . str_repeat( 'a', 65 ),
		);
		foreach ( $malformed_field_keys as $bad_fk ) {
			if ( null !== Roles::parse_visual_scope( $bad_fk, true ) ) {
				throw new \RuntimeException( "Malformed field_key must be rejected: {$bad_fk}" );
			}
		}
	}

	public function test_visual_strings_rest_and_repo_enforce_object_level_rbac_contract(): void {
		$rest_src = (string) file_get_contents( ABSPATH . 'src/Admin/RestController.php' );
		$repo_src = (string) file_get_contents( ABSPATH . 'src/Database/TranslationRepo.php' );

		// 1. Visual Strings routes MUST use dedicated object-level permission callbacks, not generic $translate_perm.
		foreach (
			array(
				"'/visual-strings'"           => "'can_list_visual_strings'",
				"'/visual-strings/save'"      => "'can_edit_visual_string'",
				"'/visual-strings/(?P<id>\\d+)'" => "'can_delete_visual_string'",
			) as $route => $expected_cb
		) {
			$pos = strpos( $rest_src, $route );
			if ( false === $pos ) {
				throw new \RuntimeException( "Route missing from RestController.php: {$route}" );
			}
			$slice = substr( $rest_src, $pos, 260 );
			if ( ! str_contains( $slice, $expected_cb ) || str_contains( $slice, '$translate_perm' ) ) {
				throw new \RuntimeException( "Route {$route} must use dedicated callback {$expected_cb} instead of generic \$translate_perm." );
			}
		}

		// 2. describe_visual_scope() MUST guard before get_the_title()/get_permalink()/get_term()/get_term_link().
		$desc_start = strpos( $rest_src, 'private function describe_visual_scope(' );
		$list_start = strpos( $rest_src, 'public function list_visual_strings(' );
		if ( false === $desc_start || false === $list_start || $list_start <= $desc_start ) {
			throw new \RuntimeException( 'Could not locate describe_visual_scope() boundaries in RestController.php.' );
		}
		$desc_body = substr( $rest_src, $desc_start, $list_start - $desc_start );
		if (
			! str_contains( $desc_body, 'Roles::parse_visual_scope(' )
			|| ! str_contains( $desc_body, 'Roles::can_manage_visual_scope(' )
			|| ! str_contains( $desc_body, 'Roles::can_translate_post(' )
			|| ! str_contains( $desc_body, 'Roles::can_translate_term(' )
		) {
			throw new \RuntimeException( 'describe_visual_scope() must verify scope and object capabilities before reading titles/permalinks/terms.' );
		}
		if ( strpos( $desc_body, 'Roles::can_translate_post(' ) > strpos( $desc_body, 'get_the_title(' ) ) {
			throw new \RuntimeException( 'describe_visual_scope() must call Roles::can_translate_post() BEFORE get_the_title().' );
		}
		if ( strpos( $desc_body, 'Roles::can_translate_term(' ) > strpos( $desc_body, 'get_term(' ) ) {
			throw new \RuntimeException( 'describe_visual_scope() must call Roles::can_translate_term() BEFORE get_term().' );
		}

		// 3. TranslationRepo visual-string methods MUST enforce scope-level RBAC internally as defense-in-depth,
		// and use MySQL 8.0.22+/8.4 & MariaDB compatible nonbinary utf8mb4_bin REGEXP (never CAST(... AS BINARY)).
		foreach (
			array(
				'public function get_visual_string_by_id(',
				'private function filter_authorized_visual_scopes(',
				'Roles::can_manage_visual_scope(',
				'Roles::can_user_manage_visual_scope(',
				'FIND_IN_SET(SUBSTRING_INDEX(field_key',
			) as $needle
		) {
			if ( ! str_contains( $repo_src, $needle ) ) {
				throw new \RuntimeException( "TranslationRepo.php missing expected RBAC guard: {$needle}" );
			}
		}
		if ( str_contains( $repo_src, 'CAST(field_key AS BINARY)' ) ) {
			throw new \RuntimeException( 'TranslationRepo.php must not use CAST(field_key AS BINARY) REGEXP (incompatible with MySQL 8.0.22+ / 8.4).' );
		}
		$compat_regexp = 'CONVERT(field_key USING utf8mb4) COLLATE utf8mb4_bin REGEXP CONVERT(%s USING utf8mb4) COLLATE utf8mb4_bin';
		if ( 3 !== substr_count( $repo_src, $compat_regexp ) ) {
			throw new \RuntimeException( 'TranslationRepo.php must use the utf8mb4_bin CONVERT REGEXP consistently in all 3 Visual Strings queries (distinct scope, COUNT, rows).' );
		}

		// 4. Visual scope authorization must fail closed when no user/WP capability helpers are active.
		if ( Roles::can_manage_visual_scope( 'global', false ) || Roles::can_manage_visual_scope( 'p1', false ) ) {
			throw new \RuntimeException( 'Roles::can_manage_visual_scope() must fail closed in unauthenticated CLI context.' );
		}
	}
}
