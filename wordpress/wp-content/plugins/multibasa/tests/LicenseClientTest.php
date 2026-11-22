<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for Pro\LicenseClient (domain normalization,
 * localhost/staging whitelist, tier feature gating, and 7-day outage grace period).
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Crypto;
use MultiBasa\Pro\LicenseClient;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'get_option' ) ) {
	function get_option( string $key, mixed $default = false ): mixed {
		return $GLOBALS['mlbs_test_options'][ $key ] ?? $default;
	}
}

final class LicenseClientTest {

	public function test_domain_normalization_and_local_staging_whitelist(): void {
		$client = new LicenseClient( new Crypto(), 'https://multibasa.com', 'multibasa-pro', '1.0.0' );

		if ( 'tokosaya.id' !== $client->normalize_domain( 'https://www.TokoSaya.ID/shop/' ) ) {
			throw new \RuntimeException( 'Domain normalization failed.' );
		}

		foreach ( array( 'localhost', '127.0.0.1', 'klien.local', 'demo.test', 'staging.tokosaya.id', 'dev.agency.id' ) as $local ) {
			if ( ! $client->is_local_domain( $local ) ) {
				throw new \RuntimeException( "Expected local/staging whitelist for: {$local}" );
			}
		}

		if ( $client->is_local_domain( 'tokosaya.id' ) ) {
			throw new \RuntimeException( 'Production domain should NOT be whitelisted as local.' );
		}
	}

	public function test_active_feature_gating_and_grace_period_enforcement(): void {
		$client = new LicenseClient( new Crypto(), 'https://multibasa.com', 'multibasa-pro', '1.0.0' );

		$GLOBALS['mlbs_test_options'][ LicenseClient::STATE_OPTION ] = array(
			'status'     => 'active',
			'plan'       => 'agency',
			'features'   => array(
				'bulk_ai'     => true,
				'white_label' => true,
			),
			'expires_at' => gmdate( 'c', time() + 86400 ),
			'last_ok_at' => time() - 3600,
		);

		if ( ! $client->is_active() || ! $client->is_active( 'white_label' ) || $client->is_active( 'unknown_feat' ) ) {
			throw new \RuntimeException( 'Active agency feature check failed.' );
		}

		// Exceed 7-day outage grace window -> must report inactive.
		$GLOBALS['mlbs_test_options'][ LicenseClient::STATE_OPTION ]['last_ok_at'] = time() - 700000;
		if ( $client->is_active() ) {
			throw new \RuntimeException( 'License beyond 7-day grace period should be inactive.' );
		}

		// Expired timestamp -> must report inactive.
		$GLOBALS['mlbs_test_options'][ LicenseClient::STATE_OPTION ]['last_ok_at'] = time();
		$GLOBALS['mlbs_test_options'][ LicenseClient::STATE_OPTION ]['expires_at'] = gmdate( 'c', time() - 60 );
		if ( $client->is_active() ) {
			throw new \RuntimeException( 'Expired license should be inactive.' );
		}

		// Lifetime Agency license (expires_at = null, max_activations = 0) -> must report active.
		$GLOBALS['mlbs_test_options'][ LicenseClient::STATE_OPTION ]['expires_at']      = null;
		$GLOBALS['mlbs_test_options'][ LicenseClient::STATE_OPTION ]['max_activations'] = 0;
		if ( ! $client->is_active() || ! $client->is_active( 'white_label' ) ) {
			throw new \RuntimeException( 'Lifetime Agency license should remain active with white_label.' );
		}

		unset( $GLOBALS['mlbs_test_options'][ LicenseClient::STATE_OPTION ] );
	}
}
