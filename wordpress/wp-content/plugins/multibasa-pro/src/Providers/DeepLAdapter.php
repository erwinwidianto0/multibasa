<?php
/**
 * DeepL REST API BYOK Adapter (auto-detects Free `:fx` vs Pro endpoint).
 *
 * @package MultiBasa\Providers
 */

declare(strict_types=1);

namespace MultiBasa\Providers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class DeepLAdapter implements ProviderInterface {

	private string $api_key;

	/**
	 * WordPress locale to DeepL target_lang code mapping.
	 *
	 * @var array<string, string>
	 */
	private const TARGET_MAP = array(
		'id_ID' => 'ID',
		'en_US' => 'EN-US',
		'en_GB' => 'EN-GB',
		'en_AU' => 'EN-GB',
		'en_CA' => 'EN-US',
		'en_NZ' => 'EN-GB',
		'en_ZA' => 'EN-GB',
		'ms_MY' => 'MS',
		'ja'    => 'JA',
		'ko_KR' => 'KO',
		'zh_CN' => 'ZH-HANS',
		'zh_TW' => 'ZH-HANT',
		'zh_HK' => 'ZH-HANT',
		'vi'    => 'VI',
		'th'    => 'TH',
		'fil'   => 'TL',
		'fr_FR' => 'FR',
		'fr_CA' => 'FR',
		'fr_BE' => 'FR',
		'de_DE' => 'DE',
		'de_AT' => 'DE',
		'de_CH' => 'DE',
		'es_ES' => 'ES',
		'es_MX' => 'ES-419',
		'es_AR' => 'ES-419',
		'es_CO' => 'ES-419',
		'pt_BR' => 'PT-BR',
		'pt_PT' => 'PT-PT',
		'it_IT' => 'IT',
		'nl_NL' => 'NL',
		'nl_BE' => 'NL',
		'ar'    => 'AR',
		'he_IL' => 'HE',
		'fa_IR' => 'FA',
		'ur'    => 'UR',
		'ru_RU' => 'RU',
		'uk'    => 'UK',
		'pl_PL' => 'PL',
		'ro_RO' => 'RO',
		'el'    => 'EL',
		'cs_CZ' => 'CS',
		'sk_SK' => 'SK',
		'hu_HU' => 'HU',
		'bg_BG' => 'BG',
		'hr'    => 'HR',
		'sr_RS' => 'SR',
		'bs_BA' => 'BS',
		'sl_SI' => 'SL',
		'mk_MK' => 'MK',
		'sq'    => 'SQ',
		'sv_SE' => 'SV',
		'da_DK' => 'DA',
		'nb_NO' => 'NB',
		'fi'    => 'FI',
		'is_IS' => 'IS',
		'et'    => 'ET',
		'lv'    => 'LV',
		'lt_LT' => 'LT',
		'be'    => 'BE',
		'ga'    => 'GA',
		'mt'    => 'MT',
		'tr_TR' => 'TR',
		'az'    => 'AZ',
		'ka_GE' => 'KA',
		'hy'    => 'HY',
		'kk'    => 'KK',
		'uz_UZ' => 'UZ',
		'hi_IN' => 'HI',
		'bn_BD' => 'BN',
		'ta_IN' => 'TA',
		'ne_NP' => 'NE',
		'af'    => 'AF',
		'sw'    => 'SW',
	);

	/**
	 * Resolve a WordPress locale into a valid DeepL `target_lang` code.
	 */
	public static function resolve_target_lang( string $locale ): string {
		if ( isset( self::TARGET_MAP[ $locale ] ) ) {
			return self::TARGET_MAP[ $locale ];
		}
		$base = strtoupper( explode( '_', str_replace( '-', '_', $locale ) )[0] );
		return $base;
	}

	/**
	 * Resolve a WordPress locale into a valid DeepL `source_lang` base code (empty if auto-detect required).
	 */
	public static function resolve_source_lang( string $locale ): string {
		$target = self::resolve_target_lang( $locale );
		if ( str_starts_with( $target, 'EN-' ) ) {
			return 'EN';
		}
		if ( str_starts_with( $target, 'PT-' ) ) {
			return 'PT';
		}
		if ( str_starts_with( $target, 'ZH-' ) ) {
			return 'ZH';
		}
		if ( str_starts_with( $target, 'ES-' ) ) {
			return 'ES';
		}
		return 2 === strlen( $target ) ? $target : '';
	}

	public function __construct( string $api_key ) {
		$this->api_key = trim( $api_key );
	}

	public function get_id(): string {
		return 'deepl';
	}

	public function get_label(): string {
		return 'DeepL';
	}

	/**
	 * Determine Free vs Pro DeepL API base URL from `:fx` suffix.
	 */
	public function resolve_base_url(): string {
		return str_ends_with( $this->api_key, ':fx' )
			? 'https://api-free.deepl.com/v2'
			: 'https://api.deepl.com/v2';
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
		if ( '' === $this->api_key ) {
			throw new ProviderException( 'DeepL API key is not configured.', 401 );
		}

		$target_lang = self::resolve_target_lang( $target_locale );
		$source_lang = self::resolve_source_lang( $source_locale );
		$keys        = array_keys( $items );
		$texts       = array_values( $items );

		$has_html = false;
		foreach ( $texts as $t ) {
			if ( str_contains( (string) $t, '<' ) ) {
				$has_html = true;
				break;
			}
		}

		$payload = array(
			'text'        => $texts,
			'target_lang' => $target_lang,
		);
		if ( $has_html ) {
			$payload['tag_handling'] = 'html';
		}
		if ( '' !== $source_lang && strlen( $source_lang ) === 2 ) {
			$payload['source_lang'] = $source_lang;
		}

		$response = wp_safe_remote_post(
			$this->resolve_base_url() . '/translate',
			array(
				'timeout' => 45,
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'DeepL-Auth-Key ' . $this->api_key,
				),
				'body'    => (string) wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			throw new ProviderException( 'DeepL network error: ' . esc_html( $response->get_error_message() ), 503 );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = (string) wp_remote_retrieve_body( $response );

		if ( $code < 200 || $code >= 300 ) {
			$decoded     = json_decode( $body, true );
			$msg         = is_array( $decoded ) && isset( $decoded['message'] )
				? (string) $decoded['message']
				: "DeepL API returned HTTP {$code}.";
			$retry_after = ProviderException::parse_retry_after(
				wp_remote_retrieve_header( $response, 'retry-after' ),
				$body,
				$msg
			);
			throw new ProviderException( esc_html( $msg ), absint( $code ), absint( $retry_after ) );
		}

		$decoded = json_decode( $body, true );
		$rows    = is_array( $decoded['translations'] ?? null ) ? $decoded['translations'] : array();
		if ( count( $rows ) !== count( $keys ) ) {
			throw new ProviderException( 'DeepL response count mismatch.', 502 );
		}

		$result = array();
		foreach ( $keys as $idx => $key ) {
			$result[ (string) $key ] = (string) ( $rows[ $idx ]['text'] ?? '' );
		}

		return $result;
	}

	/**
	 * {@inheritDoc}
	 */
	public function test_connection(): array {
		$start = microtime( true );
		if ( '' === $this->api_key ) {
			return array(
				'ok'         => false,
				'message'    => 'DeepL API key belum diisi.',
				'latency_ms' => 0,
			);
		}

		$response = wp_safe_remote_get(
			$this->resolve_base_url() . '/usage',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'DeepL-Auth-Key ' . $this->api_key,
				),
			)
		);

		$ms = (int) round( ( microtime( true ) - $start ) * 1000 );
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'         => false,
				'message'    => $response->get_error_message(),
				'latency_ms' => $ms,
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return array(
				'ok'         => false,
				'message'    => "DeepL authentication failed (HTTP {$code}).",
				'latency_ms' => $ms,
			);
		}

		$data  = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$used  = (int) ( $data['character_count'] ?? 0 );
		$limit = (int) ( $data['character_limit'] ?? 0 );
		$tier  = str_ends_with( $this->api_key, ':fx' ) ? 'Free' : 'Pro';

		return array(
			'ok'         => true,
			'message'    => sprintf( 'Terhubung ke DeepL %s (%s / %s karakter terpakai) — %dms', $tier, number_format( $used ), number_format( $limit ), $ms ),
			'latency_ms' => $ms,
		);
	}
}
