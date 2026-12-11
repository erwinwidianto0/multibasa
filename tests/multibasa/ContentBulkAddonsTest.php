<?php
/**
 * Static Security, Guideline Compliance & Architecture Tests for:
 * - Content & CPTs bulk list translator (`bulkListTranslator.js` + `ContentManagerTab.jsx`)
 * - Redesigned informational Add-ons cards (`AddonsTab.jsx`)
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ContentBulkAddonsTest {

	/**
	 * Verify bulkListTranslator.js adheres to security invariants, uses only existing
	 * RBAC-protected REST helpers, and enforces the 3-error provider circuit breaker.
	 */
	public function test_bulk_list_translator_security_and_circuit_breaker(): void {
		$path = ABSPATH . 'assets/src/admin/utils/bulkListTranslator.js';
		if ( ! file_exists( $path ) ) {
			throw new \RuntimeException( 'Missing bulkListTranslator.js.' );
		}
		$src = (string) file_get_contents( $path );

		foreach ( array( 'eval(', 'new Function', 'innerHTML', 'dangerouslySetInnerHTML', 'document.write' ) as $unsafe ) {
			if ( str_contains( $src, $unsafe ) ) {
				throw new \RuntimeException( "Unsafe pattern '{$unsafe}' found in bulkListTranslator.js." );
			}
		}

		foreach (
			array(
				'MAX_BULK_ITEMS = 5000',
				'MAX_CONSECUTIVE_PROVIDER_ERRORS = 3',
				'api.listPosts(',
				'api.translatePost(',
				'api.translateItemAi(',
				'isProviderConfigError',
				'rest_forbidden',
				'consecutiveProviderErrors >= MAX_CONSECUTIVE_PROVIDER_ERRORS',
			) as $required
		) {
			if ( ! str_contains( $src, $required ) ) {
				throw new \RuntimeException( "Required bulk list invariant '{$required}' missing from bulkListTranslator.js." );
			}
		}

		// Ensure no direct fetch() bypassing @wordpress/api-fetch nonce middleware.
		if ( preg_match( '/\bfetch\s*\(/', $src ) ) {
			throw new \RuntimeException( 'bulkListTranslator.js must not call raw fetch(); use api client helpers.' );
		}
	}

	/**
	 * Verify ContentManagerTab wires the toolbar bulk translate action, modal, and progress reuse.
	 */
	public function test_content_manager_wires_bulk_list_toolbar_and_modal(): void {
		$path = ABSPATH . 'assets/src/admin/tabs/ContentManagerTab.jsx';
		$src  = (string) file_get_contents( $path );

		foreach (
			array(
				'bulkListTranslator',
				'mlbs-bulk-list-btn',
				'mlbs-bulk-list-confirm',
				'mlbs-bulk-list-summary',
				'openBulkListModal',
				'startBulkListTranslate',
				'getSelectedTypeLabel',
			) as $required
		) {
			if ( ! str_contains( $src, $required ) ) {
				throw new \RuntimeException( "Missing bulk list UI hook '{$required}' in ContentManagerTab.jsx." );
			}
		}
	}

	/**
	 * Verify AddonsTab.jsx stays 100% Guideline #5/#11 compliant:
	 * - Purely informational cards (no <input, no disabled controls, no fetch/iframe)
	 * - Zero em-dashes (\u{2014}) in human copy
	 * - External https:// links strictly limited to multibasa.com with rel="noopener noreferrer"
	 */
	public function test_addons_tab_cards_compliance_and_copy_invariants(): void {
		$path = ABSPATH . 'assets/src/admin/tabs/AddonsTab.jsx';
		if ( ! file_exists( $path ) ) {
			throw new \RuntimeException( 'Missing AddonsTab.jsx.' );
		}
		$src = (string) file_get_contents( $path );

		foreach ( array( '<input', '<Switch', 'type="checkbox"', 'disabled=', 'fetch(', '<iframe', "\u{2014}" ) as $forbidden ) {
			if ( str_contains( $src, $forbidden ) ) {
				throw new \RuntimeException( "Forbidden pattern '{$forbidden}' found in AddonsTab.jsx." );
			}
		}

		// Verify 4 add-on cards and 8 free core checklist items exist.
		$card_count = preg_match_all( '/^\s*Icon:\s*(Layers|Zap|BarChart3|Briefcase),/m', $src );
		if ( 4 !== $card_count ) {
			throw new \RuntimeException( "Expected 4 add-on cards with Lucide icons in AddonsTab.jsx, found {$card_count}." );
		}

		$free_items = preg_match_all( '/^\s*enText:\s*\'/m', $src );
		if ( 8 !== $free_items ) {
			throw new \RuntimeException( "Expected 8 free core checklist items in AddonsTab.jsx, found {$free_items}." );
		}

		// Every https:// URL literal in AddonsTab.jsx must point strictly to multibasa.com.
		if ( preg_match_all( '#https://[^\s\'"`>]+#i', $src, $matches ) ) {
			foreach ( $matches[0] as $url ) {
				$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
				if ( 'multibasa.com' !== $host ) {
					throw new \RuntimeException( "Unexpected external host '{$host}' in AddonsTab.jsx ({$url})." );
				}
			}
		}

		// Every <a ... target="_blank"> must carry rel="noopener noreferrer".
		if ( preg_match_all( '/<a\b[^>]*>/s', $src, $anchors ) ) {
			foreach ( $anchors[0] as $tag ) {
				if ( str_contains( $tag, 'target="_blank"' ) && ! str_contains( $tag, 'rel="noopener noreferrer"' ) ) {
					throw new \RuntimeException( 'External anchor in AddonsTab.jsx missing rel="noopener noreferrer": ' . $tag );
				}
			}
		}
	}
}
