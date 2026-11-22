<?php
/**
 * Typed Settings manager for MultiBasa.
 *
 * @package MultiBasa\Core
 */

declare(strict_types=1);

namespace MultiBasa\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings {

	public const OPTION_KEY = 'mlbs_settings';

	/**
	 * Cached settings array for current request.
	 *
	 * @var ?array<string, mixed>
	 */
	private ?array $cache = null;

	/**
	 * Default plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public function defaults(): array {
		$site_locale = function_exists( 'get_locale' ) ? (string) get_locale() : 'id_ID';
		if ( '' === $site_locale ) {
			$site_locale = 'id_ID';
		}

		return array(
			'source_locale'            => $site_locale,
			'target_locales'           => array(),
			'url_mode'                 => 'subdirectory', // subdirectory | query
			'prefix_default_locale'    => false,
			'provider'                 => 'gemini',       // gemini | deepl | openai | libretranslate
			'provider_models'          => array(
				'gemini'         => 'gemini-4-hydrogen',
				'deepl'          => 'default',
				'openai'         => 'gpt-4o-mini',
				'libretranslate' => 'default',
			),
			'openai_base_url'          => 'https://api.openai.com/v1',
			'libretranslate_url'       => '',
			'brand_voice'              => 'natural_professional', // natural_professional | friendly_umkm | formal_business | casual | academic | hospitality
			'custom_instructions'      => '',
			'auto_translate_slugs'     => true,
			'auto_detect_banner'       => false,
			'switcher_style'           => 'dropdown',     // dropdown | inline | flags
			'switcher_show_flags'      => true,
			'switcher_show_native'     => true,
			'switcher_floating'        => false,
			'switcher_floating_pos'    => 'bottom-end',   // bottom-end | bottom-start
			'enable_woocommerce'       => true,
			'enable_elementor'         => true,
			'enable_seo'               => true,
			'enable_gettext'           => true,
			'onboarding_dismissed'     => false,
			'delete_data_on_uninstall' => false,
			'white_label'              => array(
				'enabled'     => false,
				'plugin_name' => 'MultiBasa',
				'menu_label'  => 'MultiBasa',
				'hide_links'  => false,
			),
		);
	}

	/**
	 * Build a clean, human-readable Unicode URL slug (never percent-encoded `%d9%85...`).
	 *
	 * - Latin-script titles (EN, ID, DE, FR, ES, NL, MS, etc.) are transliterated cleanly to ASCII (`a-z`, `0-9`, `-`).
	 * - Non-Latin titles (Arabic, Korean, Japanese, Chinese, Thai, Russian, Hindi, etc.) preserve their
	 *   native readable script characters (e.g., `مرحبًا-بالعالم`, `안녕하세요`, `ハロー-ワールド`) without `%xx` codes.
	 *
	 * @param string $text Raw title, slug, or percent-encoded slug.
	 * @return string Clean UTF-8 slug.
	 */
	public static function sanitize_unicode_slug( string $text ): string {
		$decoded = rawurldecode( trim( $text ) );
		if ( '' === $decoded ) {
			return '';
		}
		$decoded = strip_tags( $decoded );

		// If the string contains only Latin/ASCII + Latin diacritics, strip accents cleanly (e.g., política -> politica).
		if ( 1 === preg_match( '/^[\p{Latin}\p{N}\p{P}\p{S}\s]+$/u', $decoded ) ) {
			if ( function_exists( 'remove_accents' ) ) {
				$decoded = remove_accents( $decoded );
			}
		}

		if ( function_exists( 'mb_strtolower' ) ) {
			$decoded = mb_strtolower( $decoded, 'UTF-8' );
		} else {
			$decoded = strtolower( $decoded );
		}

		// Preserve Unicode letters (\p{L}), combining marks (\p{M}), and digits (\p{N}); collapse separators to '-'.
		$slug = preg_replace( '/[^\p{L}\p{M}\p{N}-]+/u', '-', $decoded );
		$slug = is_string( $slug ) ? preg_replace( '/-{2,}/', '-', $slug ) : '';
		$slug = is_string( $slug ) ? trim( $slug, '-' ) : '';

		if ( function_exists( 'mb_substr' ) ) {
			// Cap at 80 Unicode characters for concise, SEO-friendly URLs (prevents overly long RFC 3986 CJK/Arabic slugs).
			$slug = mb_substr( $slug, 0, 80, 'UTF-8' );
		}

		return trim( $slug, '-' );
	}

	/**
	 * Determine whether a locale supports translated URL slugs (all active locales supported with clean Unicode slugs).
	 *
	 * @param string $locale WordPress locale (e.g., 'id_ID', 'ar', 'ko_KR', 'ja').
	 * @return bool
	 */
	public static function supports_translated_slug( string $locale ): bool {
		return '' !== trim( $locale );
	}

	/**
	 * Verify that a URL slug is a clean decoded UTF-8 slug (contains no raw `%xx` percent-encoding, whitespace, or slashes).
	 *
	 * @param string $slug Candidate slug.
	 * @return bool
	 */
	public static function is_clean_unicode_slug( string $slug ): bool {
		if ( '' === $slug || str_contains( $slug, '%' ) || str_contains( $slug, '/' ) ) {
			return false;
		}
		return 1 === preg_match( '/^[\p{L}\p{M}\p{N}]+(?:-[\p{L}\p{M}\p{N}]+)*$/u', $slug );
	}

	/**
	 * Built-in catalog of supported locales (Indonesia, Regional, and Global including RTL).
	 *
	 * @return array<string, array{code: string, name: string, native: string, dir: string, flag: string}>
	 */
	public static function locale_catalog(): array {
		return array(
			'id_ID' => array(
				'code'   => 'id',
				'name'   => 'Indonesian',
				'native' => 'Bahasa Indonesia',
				'dir'    => 'ltr',
				'flag'   => 'id',
			),
			'en_US' => array(
				'code'   => 'en',
				'name'   => 'English',
				'native' => 'English',
				'dir'    => 'ltr',
				'flag'   => 'en',
			),
			'ms_MY' => array(
				'code'   => 'ms',
				'name'   => 'Malay',
				'native' => 'Bahasa Melayu',
				'dir'    => 'ltr',
				'flag'   => 'ms',
			),
			'ar'    => array(
				'code'   => 'ar',
				'name'   => 'Arabic',
				'native' => 'العربية',
				'dir'    => 'rtl',
				'flag'   => 'ar',
			),
			'ja'    => array(
				'code'   => 'ja',
				'name'   => 'Japanese',
				'native' => '日本語',
				'dir'    => 'ltr',
				'flag'   => 'ja',
			),
			'ko_KR' => array(
				'code'   => 'ko',
				'name'   => 'Korean',
				'native' => '한국어',
				'dir'    => 'ltr',
				'flag'   => 'ko',
			),
			'zh_CN' => array(
				'code'   => 'zh',
				'name'   => 'Chinese (Simplified)',
				'native' => '简体中文',
				'dir'    => 'ltr',
				'flag'   => 'zh',
			),
			'fr_FR' => array(
				'code'   => 'fr',
				'name'   => 'French',
				'native' => 'Français',
				'dir'    => 'ltr',
				'flag'   => 'fr',
			),
			'de_DE' => array(
				'code'   => 'de',
				'name'   => 'German',
				'native' => 'Deutsch',
				'dir'    => 'ltr',
				'flag'   => 'de',
			),
			'es_ES' => array(
				'code'   => 'es',
				'name'   => 'Spanish',
				'native' => 'Español',
				'dir'    => 'ltr',
				'flag'   => 'es',
			),
			'nl_NL' => array(
				'code'   => 'nl',
				'name'   => 'Dutch',
				'native' => 'Nederlands',
				'dir'    => 'ltr',
				'flag'   => 'nl',
			),
			'jv_ID' => array(
				'code'   => 'jv',
				'name'   => 'Javanese',
				'native' => 'Basa Jawa',
				'dir'    => 'ltr',
				'flag'   => 'id',
			),
			'su_ID' => array(
				'code'   => 'su',
				'name'   => 'Sundanese',
				'native' => 'Basa Sunda',
				'dir'    => 'ltr',
				'flag'   => 'id',
			),
		);
	}

	/**
	 * Retrieve all settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		if ( null !== $this->cache ) {
			return $this->cache;
		}

		$saved = function_exists( 'get_option' ) ? get_option( self::OPTION_KEY, array() ) : array();
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		$defaults = $this->defaults();
		$merged   = array_merge( $defaults, $saved );

		if ( isset( $defaults['provider_models'], $saved['provider_models'] ) && is_array( $saved['provider_models'] ) ) {
			$merged['provider_models'] = array_merge( $defaults['provider_models'], $saved['provider_models'] );
		}
		if ( isset( $defaults['white_label'], $saved['white_label'] ) && is_array( $saved['white_label'] ) ) {
			$merged['white_label'] = array_merge( $defaults['white_label'], $saved['white_label'] );
		}

		$this->cache = $merged;
		return $this->cache;
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback if key missing.
	 * @return mixed
	 */
	public function get( string $key, mixed $default = null ): mixed {
		$all = $this->all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Sanitize and persist updated settings.
	 *
	 * @param array<string, mixed> $input       Raw partial or full settings array.
	 * @param int                  $max_targets Optional cap on target locales (1 for Free mode, 0 for unlimited).
	 * @return array<string, mixed> Sanitized persisted settings.
	 */
	public function update( array $input, int $max_targets = 0 ): array {
		$current   = $this->all();
		$sanitized = $this->sanitize( array_merge( $current, $input ), $max_targets );

		if ( function_exists( 'update_option' ) ) {
			update_option( self::OPTION_KEY, $sanitized, false );
		}

		// Trigger rewrite flush if routing mode or target languages changed.
		if (
			( $current['url_mode'] ?? '' ) !== $sanitized['url_mode'] ||
			( $current['target_locales'] ?? array() ) !== $sanitized['target_locales'] ||
			( $current['prefix_default_locale'] ?? false ) !== $sanitized['prefix_default_locale']
		) {
			if ( function_exists( 'update_option' ) ) {
				update_option( 'mlbs_flush_rewrite_rules', 1, false );
			}
		}

		$this->cache = $sanitized;
		return $sanitized;
	}

	/**
	 * Sanitize settings strictly against allowed schemas and enums.
	 *
	 * @param array<string, mixed> $raw         Raw input array.
	 * @param int                  $max_targets Optional cap on target locales (1 for Free mode, 0 for unlimited).
	 * @return array<string, mixed>
	 */
	public function sanitize( array $raw, int $max_targets = 0 ): array {
		$defaults = $this->defaults();
		$catalog  = self::locale_catalog();

		$source_locale = $this->clean_locale( (string) ( $raw['source_locale'] ?? $defaults['source_locale'] ) );
		if ( '' === $source_locale ) {
			$source_locale = 'id_ID';
		}

		$targets_raw = is_array( $raw['target_locales'] ?? null ) ? $raw['target_locales'] : array();
		$targets     = array();
		foreach ( $targets_raw as $loc ) {
			$clean = $this->clean_locale( (string) $loc );
			if ( '' !== $clean && $clean !== $source_locale && isset( $catalog[ $clean ] ) ) {
				$targets[] = $clean;
			}
		}
		$targets = array_values( array_unique( $targets ) );
		if ( $max_targets > 0 && count( $targets ) > $max_targets ) {
			$targets = array_slice( $targets, 0, $max_targets );
		}

		$url_mode = in_array( (string) ( $raw['url_mode'] ?? '' ), array( 'subdirectory', 'query' ), true )
			? (string) $raw['url_mode']
			: 'subdirectory';

		$provider = in_array( (string) ( $raw['provider'] ?? '' ), array( 'gemini', 'deepl', 'openai', 'libretranslate' ), true )
			? (string) $raw['provider']
			: 'gemini';

		$voices      = array( 'natural_professional', 'friendly_umkm', 'formal_business', 'casual', 'academic', 'hospitality' );
		$brand_voice = in_array( (string) ( $raw['brand_voice'] ?? '' ), $voices, true )
			? (string) $raw['brand_voice']
			: 'natural_professional';

		$styles         = array( 'dropdown', 'inline', 'flags' );
		$switcher_style = in_array( (string) ( $raw['switcher_style'] ?? '' ), $styles, true )
			? (string) $raw['switcher_style']
			: 'dropdown';

		$positions    = array( 'bottom-end', 'bottom-start' );
		$floating_pos = in_array( (string) ( $raw['switcher_floating_pos'] ?? '' ), $positions, true )
			? (string) $raw['switcher_floating_pos']
			: 'bottom-end';

		$models_in  = is_array( $raw['provider_models'] ?? null ) ? $raw['provider_models'] : array();
		$models_out = array();
		foreach ( $defaults['provider_models'] as $prov_key => $def_model ) {
			$val                     = $this->clean_text( (string) ( $models_in[ $prov_key ] ?? $def_model ) );
			$models_out[ $prov_key ] = '' !== $val ? $val : $def_model;
		}

		$wl_in  = is_array( $raw['white_label'] ?? null ) ? $raw['white_label'] : array();
		$wl_out = array(
			'enabled'     => ! empty( $wl_in['enabled'] ),
			'plugin_name' => $this->clean_text( (string) ( $wl_in['plugin_name'] ?? 'MultiBasa' ) ) ?: 'MultiBasa',
			'menu_label'  => $this->clean_text( (string) ( $wl_in['menu_label'] ?? 'MultiBasa' ) ) ?: 'MultiBasa',
			'hide_links'  => ! empty( $wl_in['hide_links'] ),
		);

		return array(
			'source_locale'            => $source_locale,
			'target_locales'           => $targets,
			'url_mode'                 => $url_mode,
			'prefix_default_locale'    => ! empty( $raw['prefix_default_locale'] ),
			'provider'                 => $provider,
			'provider_models'          => $models_out,
			'openai_base_url'          => $this->clean_url( (string) ( $raw['openai_base_url'] ?? $defaults['openai_base_url'] ) ),
			'libretranslate_url'       => $this->clean_url( (string) ( $raw['libretranslate_url'] ?? '' ) ),
			'brand_voice'              => $brand_voice,
			'custom_instructions'      => substr( $this->clean_textarea( (string) ( $raw['custom_instructions'] ?? '' ) ), 0, 1000 ),
			'auto_translate_slugs'     => ! empty( $raw['auto_translate_slugs'] ),
			'auto_detect_banner'       => ! empty( $raw['auto_detect_banner'] ),
			'switcher_style'           => $switcher_style,
			'switcher_show_flags'      => ! empty( $raw['switcher_show_flags'] ),
			'switcher_show_native'     => ! empty( $raw['switcher_show_native'] ),
			'switcher_floating'        => ! empty( $raw['switcher_floating'] ),
			'switcher_floating_pos'    => $floating_pos,
			'enable_woocommerce'       => ! empty( $raw['enable_woocommerce'] ),
			'enable_elementor'         => ! empty( $raw['enable_elementor'] ),
			'enable_seo'               => ! empty( $raw['enable_seo'] ),
			'enable_gettext'           => ! empty( $raw['enable_gettext'] ),
			'onboarding_dismissed'     => ! empty( $raw['onboarding_dismissed'] ),
			'delete_data_on_uninstall' => ! empty( $raw['delete_data_on_uninstall'] ),
			'white_label'              => $wl_out,
		);
	}

	/**
	 * Reset in-memory settings cache.
	 *
	 * @return void
	 */
	public function flush_cache(): void {
		$this->cache = null;
	}

	/**
	 * Ensure default option row exists on activation.
	 *
	 * @return void
	 */
	public function ensure_defaults(): void {
		if ( function_exists( 'get_option' ) && false === get_option( self::OPTION_KEY, false ) ) {
			add_option( self::OPTION_KEY, $this->defaults(), '', false );
		}
	}

	/**
	 * Sanitize locale identifier (e.g. id_ID, en_US, ja, ar).
	 *
	 * @param string $locale Raw locale string.
	 * @return string
	 */
	private function clean_locale( string $locale ): string {
		$clean = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( $locale ) );
		return is_string( $clean ) ? substr( $clean, 0, 16 ) : '';
	}

	/**
	 * Sanitize single-line text cleanly (works in WP and standalone unit tests).
	 *
	 * @param string $value Raw text.
	 * @return string
	 */
	private function clean_text( string $value ): string {
		if ( function_exists( 'sanitize_text_field' ) ) {
			return sanitize_text_field( $value );
		}
		return trim( preg_replace( '/[\r\n\t]+/', ' ', strip_tags( $value ) ) ?? '' );
	}

	/**
	 * Sanitize multi-line text cleanly.
	 *
	 * @param string $value Raw text.
	 * @return string
	 */
	private function clean_textarea( string $value ): string {
		if ( function_exists( 'sanitize_textarea_field' ) ) {
			return sanitize_textarea_field( $value );
		}
		return trim( strip_tags( $value ) );
	}

	/**
	 * Sanitize URL safely.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	private function clean_url( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}
		if ( function_exists( 'esc_url_raw' ) ) {
			return esc_url_raw( $url, array( 'http', 'https' ) );
		}
		$filtered = filter_var( $url, FILTER_VALIDATE_URL );
		return is_string( $filtered ) ? $filtered : '';
	}
}
