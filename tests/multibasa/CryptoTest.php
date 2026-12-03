<?php
/**
 * Strict E_ALL PHP 8.0-8.4+ unit tests for MultiBasa\Core\Crypto.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

use MultiBasa\Core\Crypto;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'AUTH_KEY' ) ) {
	define( 'AUTH_KEY', 'mlbs-unit-test-auth-key-0123456789abcdef' );
}
if ( ! defined( 'SECURE_AUTH_KEY' ) ) {
	define( 'SECURE_AUTH_KEY', 'mlbs-unit-test-secure-key-fedcba9876543210' );
}
if ( ! defined( 'AUTH_SALT' ) ) {
	define( 'AUTH_SALT', 'mlbs-unit-test-salt-abcdef123456' );
}

final class CryptoTest {

	public function test_encrypt_decrypt_round_trip(): void {
		$crypto = new Crypto();
		$plain  = 'unit-test-byok-secret-value-987654321';
		$enc    = $crypto->encrypt( $plain );

		if ( '' === $enc || $enc === $plain ) {
			throw new \RuntimeException( 'Encryption did not produce ciphertext.' );
		}
		if ( ! str_starts_with( $enc, 'v1:gcm:' ) && ! str_starts_with( $enc, 'v1:cbc:' ) ) {
			throw new \RuntimeException( 'Unexpected ciphertext prefix: ' . $enc );
		}
		if ( $crypto->decrypt( $enc ) !== $plain ) {
			throw new \RuntimeException( 'Decrypted text did not match original plaintext.' );
		}
	}

	public function test_tampered_ciphertext_is_rejected(): void {
		$crypto   = new Crypto();
		$enc      = $crypto->encrypt( 'unit-test-byok-secret-value-987654321' );
		$tampered = substr( $enc, 0, -4 ) . 'ZZZZ';

		if ( '' !== $crypto->decrypt( $tampered ) ) {
			throw new \RuntimeException( 'Tampered ciphertext should return empty string.' );
		}
		if ( '' !== $crypto->decrypt( 'not-a-valid-payload' ) ) {
			throw new \RuntimeException( 'Invalid prefix should return empty string.' );
		}
	}

	public function test_key_masking_hides_middle_characters(): void {
		$crypto = new Crypto();
		$masked = $crypto->mask( 'demo-secret-key-9xQ' );
		if ( 'demo••••••••9xQ' !== $masked ) {
			throw new \RuntimeException( 'Unexpected mask output: ' . $masked );
		}
		if ( '' !== $crypto->mask( '' ) ) {
			throw new \RuntimeException( 'Empty key should mask to empty string.' );
		}
		if ( '•••••' !== $crypto->mask( 'short' ) ) {
			throw new \RuntimeException( 'Short key mask mismatch.' );
		}
	}
}
