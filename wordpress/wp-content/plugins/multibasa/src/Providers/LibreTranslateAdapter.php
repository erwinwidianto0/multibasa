<?php
/**
 * LibreTranslate self-hosted BYOK adapter.
 *
 * @package MultiBasa\Providers
 */

declare(strict_types=1);

namespace MultiBasa\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LibreTranslateAdapter implements ProviderInterface {

	private string $base_url;
	private string $api_key;

	public function __construct( string $base_url, string $api_key = '' ) {
		$this->base_url = rtrim( trim( $base_url ), '/' );
		$this->api_key  = trim( $api_key );
	}

	public function get_id(): string {
		return 'libretranslate';
	}

	public function get_label(): string {
		return 'LibreTranslate';
	}

	/**
	 * Resolve a WordPress locale into a LibreTranslate language code.
	 */
	public static function resolve_lang_code( string $locale ): string {
		return match ( $locale ) {
			'zh_TW', 'zh_HK' => 'zt',
			'fil'            => 'tl',
			'nb_NO'          => 'nb',
			default          => strtolower( explode( '_', str_replace( '-', '_', $locale ) )[0] ),
		};
	}

	/**
	 * {@inheritDoc}
	 */
	public function translate_batch(
		array $items,
		string $source_locale,
		string $target_locale,
		array $context = array()
	): array {
		if ( empty( $items ) ) {
			return array();
		}

		$endpoint = $this->base_url . '/translate';
		if ( '' === $this->base_url || ! wp_http_validate_url( $endpoint ) ) {
			throw new ProviderException( 'LibreTranslate URL is empty or failed SSRF validation.', 400 );
		}

		$src_code = self::resolve_lang_code( $source_locale );
		$tgt_code = self::resolve_lang_code( $target_locale );
		$keys     = array_keys( $items );
		$values   = array_values( $items );

		$payload = array(
			'q'      => $values,
			'source' => $src_code,
			'target' => $tgt_code,
			'format' => 'text',
		);
		if ( '' !== $this->api_key ) {
			$payload['api_key'] = $this->api_key;
		}

		$response = wp_safe_remote_post(
			$endpoint,
			array(
				'timeout' => 45,
				'headers' => array(
					'Content-Type' => 'application/json',
				),
				'body'    => (string) wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new ProviderException( 'LibreTranslate network error: ' . esc_html( $response->get_error_message() ), 503 );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );
		if ( $code < 200 || $code >= 300 ) {
			throw new ProviderException( 'LibreTranslate returned HTTP ' . absint( $code ) . '.', absint( $code ) );
		}

		$decoded = json_decode( $body, true );
		$trans   = $decoded['translatedText'] ?? null;
		if ( ! is_array( $trans ) || count( $trans ) !== count( $keys ) ) {
			throw new ProviderException( 'LibreTranslate returned unexpected payload.', 502 );
		}

		$result = array();
		foreach ( $keys as $idx => $key ) {
			$result[ (string) $key ] = (string) ( $trans[ $idx ] ?? '' );
		}

		return $result;
	}

	/**
	 * {@inheritDoc}
	 */
	public function test_connection(): array {
		$start = microtime( true );
		try {
			$out = $this->translate_batch( array( 'ping' => 'Hello' ), 'en_US', 'id_ID' );
			$ms  = (int) round( ( microtime( true ) - $start ) * 1000 );
			return array(
				'ok'         => ! empty( $out['ping'] ),
				'message'    => ! empty( $out['ping'] )
					? sprintf( 'Terhubung ke LibreTranslate — %dms', $ms )
					: 'LibreTranslate tidak mengembalikan terjemahan.',
				'latency_ms' => $ms,
			);
		} catch ( ProviderException $e ) {
			return array(
				'ok'         => false,
				'message'    => $e->getMessage(),
				'latency_ms' => (int) round( ( microtime( true ) - $start ) * 1000 ),
			);
		}
	}
}
