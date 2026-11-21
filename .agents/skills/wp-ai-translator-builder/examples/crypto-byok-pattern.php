<?php
/**
 * Reference Pattern: BYOK API Key Encryption at Rest (AES-256-GCM + CBC/HMAC Fallback)
 *
 * Compatible with PHP 8.0, 8.1, 8.2, 8.3, and 8.4+.
 * Guarantees API keys are never stored in plaintext and never exposed in full to UI/REST/logs.
 *
 * @package WordPressAITranslator\Examples
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class CryptoByokPattern {

	private const PREFIX_GCM = 'v1:gcm:';
	private const PREFIX_CBC = 'v1:cbc:';

	/**
	 * Encrypt a plaintext BYOK API key for safe storage in wp_options.
	 *
	 * @param string $plaintext Raw API key.
	 * @return string Encoded ciphertext string, or empty string if input is empty.
	 */
	public function encrypt( string $plaintext ): string {
		$plaintext = trim( $plaintext );
		if ( '' === $plaintext ) {
			return '';
		}

		$key     = $this->derive_key();
		$ciphers = array_map( 'strtolower', openssl_get_cipher_methods() );

		if ( in_array( 'aes-256-gcm', $ciphers, true ) ) {
			$iv         = random_bytes( 12 );
			$tag        = '';
			$ciphertext = openssl_encrypt( $plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16 );
			if ( false === $ciphertext ) {
				return '';
			}
			return self::PREFIX_GCM . base64_encode( $iv . $tag . $ciphertext );
		}

		// Fallback for minimal OpenSSL builds without GCM: AES-256-CBC + Encrypt-then-MAC (HMAC-SHA256).
		$iv         = random_bytes( 16 );
		$ciphertext = openssl_encrypt( $plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		if ( false === $ciphertext ) {
			return '';
		}
		$mac = hash_hmac( 'sha256', $iv . $ciphertext, $key, true );

		return self::PREFIX_CBC . base64_encode( $iv . $mac . $ciphertext );
	}

	/**
	 * Decrypt a stored BYOK API key. Rejects tampered payloads cleanly without fatal errors.
	 *
	 * @param string $stored Encoded ciphertext from wp_options.
	 * @return string Decrypted plaintext key, or empty string on failure/tamper.
	 */
	public function decrypt( string $stored ): string {
		if ( '' === $stored ) {
			return '';
		}

		$key = $this->derive_key();

		if ( str_starts_with( $stored, self::PREFIX_GCM ) ) {
			$raw = base64_decode( substr( $stored, strlen( self::PREFIX_GCM ) ), true );
			if ( false === $raw || strlen( $raw ) < 29 ) {
				return '';
			}
			$iv         = substr( $raw, 0, 12 );
			$tag        = substr( $raw, 12, 16 );
			$ciphertext = substr( $raw, 28 );
			$plain      = openssl_decrypt( $ciphertext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );

			return false === $plain ? '' : $plain;
		}

		if ( str_starts_with( $stored, self::PREFIX_CBC ) ) {
			$raw = base64_decode( substr( $stored, strlen( self::PREFIX_CBC ) ), true );
			if ( false === $raw || strlen( $raw ) < 49 ) {
				return '';
			}
			$iv         = substr( $raw, 0, 16 );
			$mac        = substr( $raw, 16, 32 );
			$ciphertext = substr( $raw, 48 );
			$expected   = hash_hmac( 'sha256', $iv . $ciphertext, $key, true );

			if ( ! hash_equals( $expected, $mac ) ) {
				return '';
			}

			$plain = openssl_decrypt( $ciphertext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
			return false === $plain ? '' : $plain;
		}

		return '';
	}

	/**
	 * Return a safe masked preview for Admin UI / REST GET responses (never expose full key).
	 *
	 * @param string $plaintext Decrypted API key.
	 * @return string Masked string like "AIza••••••••9xQ".
	 */
	public function mask( string $plaintext ): string {
		$len = strlen( $plaintext );
		if ( 0 === $len ) {
			return '';
		}
		if ( $len <= 8 ) {
			return str_repeat( '•', $len );
		}
		return substr( $plaintext, 0, 4 ) . '••••••••' . substr( $plaintext, -3 );
	}

	/**
	 * Derive a deterministic 32-byte encryption key from WordPress security salts.
	 *
	 * @return string 32 raw bytes.
	 */
	private function derive_key(): string {
		$auth   = defined( 'AUTH_KEY' ) ? (string) AUTH_KEY : '';
		$secure = defined( 'SECURE_AUTH_KEY' ) ? (string) SECURE_AUTH_KEY : '';
		$salt   = defined( 'AUTH_SALT' ) ? (string) AUTH_SALT : '';

		return hash( 'sha256', $auth . '|' . $secure . '|' . $salt, true );
	}
}
