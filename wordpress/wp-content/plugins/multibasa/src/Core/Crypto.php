<?php
/**
 * BYOK API Key encryption at rest (AES-256-GCM + CBC/HMAC fallback).
 *
 * Keys are encrypted using WordPress salts and stored with autoload=false.
 * Decrypted keys are NEVER returned in REST GET responses, HTML, or logs.
 *
 * @package MultiBasa\Core
 */

declare(strict_types=1);

namespace MultiBasa\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Crypto {

	public const KEYS_OPTION = 'mlbs_api_keys';

	private const PREFIX_GCM = 'v1:gcm:';
	private const PREFIX_CBC = 'v1:cbc:';

	/**
	 * Allowed provider IDs for BYOK key storage.
	 *
	 * @var array<int, string>
	 */
	private const ALLOWED_PROVIDERS = array( 'gemini', 'deepl', 'openai', 'libretranslate' );

	/**
	 * Encrypt a plaintext secret string.
	 *
	 * @param string $plaintext Raw API key or secret.
	 * @return string Encoded ciphertext, or empty string if input empty.
	 */
	public function encrypt( string $plaintext ): string {
		$plaintext = trim( $plaintext );
		if ( '' === $plaintext || ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'openssl_get_cipher_methods' ) ) {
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

		$iv         = random_bytes( 16 );
		$ciphertext = openssl_encrypt( $plaintext, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv );
		if ( false === $ciphertext ) {
			return '';
		}
		$mac = hash_hmac( 'sha256', $iv . $ciphertext, $key, true );

		return self::PREFIX_CBC . base64_encode( $iv . $mac . $ciphertext );
	}

	/**
	 * Decrypt a stored secret string. Rejects tampered ciphertexts cleanly.
	 *
	 * @param string $stored Stored ciphertext string.
	 * @return string Plaintext secret, or empty string on failure/tamper.
	 */
	public function decrypt( string $stored ): string {
		if ( '' === $stored || ! function_exists( 'openssl_decrypt' ) ) {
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
	 * Produce a safe UI mask for a secret key (never reveals the key).
	 *
	 * @param string $plaintext Decrypted key.
	 * @return string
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
	 * Persist an encrypted BYOK key for a provider. Passing empty string deletes it.
	 *
	 * @param string $provider Provider slug (gemini|deepl|openai|libretranslate).
	 * @param string $raw_key  Plaintext key.
	 * @return bool
	 */
	public function save_provider_key( string $provider, string $raw_key ): bool {
		if ( ! in_array( $provider, self::ALLOWED_PROVIDERS, true ) ) {
			return false;
		}

		$all = get_option( self::KEYS_OPTION, array() );
		if ( ! is_array( $all ) ) {
			$all = array();
		}

		$trimmed = trim( $raw_key );
		if ( '' === $trimmed ) {
			unset( $all[ $provider ] );
		} else {
			$encrypted = $this->encrypt( $trimmed );
			if ( '' === $encrypted ) {
				return false;
			}
			$all[ $provider ] = $encrypted;
		}

		return update_option( self::KEYS_OPTION, $all, false );
	}

	/**
	 * Retrieve the decrypted BYOK key for internal server-side API calls only.
	 *
	 * @param string $provider Provider slug.
	 * @return string
	 */
	public function get_provider_key( string $provider ): string {
		if ( ! in_array( $provider, self::ALLOWED_PROVIDERS, true ) ) {
			return '';
		}

		$all = get_option( self::KEYS_OPTION, array() );
		if ( ! is_array( $all ) || empty( $all[ $provider ] ) ) {
			return '';
		}

		return $this->decrypt( (string) $all[ $provider ] );
	}

	/**
	 * Return safe status + masked previews for Admin UI / REST GET endpoints.
	 * Flags `decrypt_failed` when non-empty ciphertext cannot be decrypted (e.g., WP salt rotation).
	 *
	 * @return array<string, array{has_key: bool, masked: string, decrypt_failed: bool}>
	 */
	public function get_masked_status(): array {
		$all    = function_exists( 'get_option' ) ? get_option( self::KEYS_OPTION, array() ) : array();
		$result = array();
		foreach ( self::ALLOWED_PROVIDERS as $provider ) {
			$raw_cipher     = is_array( $all ) && ! empty( $all[ $provider ] ) ? (string) $all[ $provider ] : '';
			$plain          = '' !== $raw_cipher ? $this->decrypt( $raw_cipher ) : '';
			$decrypt_failed = '' !== $raw_cipher && '' === $plain;
			$result[ $provider ] = array(
				'has_key'        => '' !== $plain,
				'masked'         => $this->mask( $plain ),
				'decrypt_failed' => $decrypt_failed,
			);
		}
		return $result;
	}

	/**
	 * Return provider slugs whose stored encrypted API keys could no longer be decrypted.
	 *
	 * @return array<int, string>
	 */
	public function get_decryption_failed_providers(): array {
		$failed = array();
		foreach ( $this->get_masked_status() as $provider => $meta ) {
			if ( ! empty( $meta['decrypt_failed'] ) ) {
				$failed[] = $provider;
			}
		}
		return $failed;
	}

	/**
	 * Derive a deterministic 32-byte key from WordPress security salts.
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
