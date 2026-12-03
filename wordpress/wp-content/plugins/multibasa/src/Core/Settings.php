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
			'fallback_provider'        => '',             // '' | gemini | deepl | openai | libretranslate
			'provider_models'          => array(
				'gemini'         => 'gemini-4-hydrogen',
				'deepl'          => 'default',
				'openai'         => 'gpt-4o-mini',
				'libretranslate' => 'default',
			),
			// phpcs:ignore PluginCheck.CodeAnalysis.AIProvider.DirectIntegration -- Dedicated BYOK multi-provider translator supporting WP 6.4+.
			'openai_base_url'          => 'https://api.openai.com/v1',
			'libretranslate_url'       => '',
			'brand_voice'              => 'natural_professional', // natural_professional | friendly_umkm | formal_business | casual | academic | hospitality
			'custom_instructions'      => '',
			'auto_translate_slugs'     => true,
			'auto_detect_banner'       => false,
			'switcher_style'           => 'dropdown',     // dropdown | dropdown_minimal | dropdown_card | segmented | underline_tabs | inline | pill_chips | compact_code | slash_links | flags
			'switcher_theme'           => 'clean_light',  // clean_light | midnight_dark | obsidian_gold | glassmorphism | glass_dark | teal_brand | ocean_blue | emerald_mint | warm_editorial | royal_indigo
			'switcher_custom_css'      => '',
			'switcher_show_flags'      => true,
			'switcher_show_native'     => true,
			'switcher_floating'        => false,
			'switcher_floating_pos'    => 'bottom-end',   // bottom-end | bottom-start
			'admin_language'           => 'auto',         // auto (follow WP) | id_ID | en_US
			'enable_woocommerce'       => true,
			'enable_elementor'         => true,
			'enable_seo'               => true,
			'enable_gettext'             => true,
			'enable_dynamic_dom'         => true,
			'auto_translate_on_publish'  => false,
			'auto_translate_on_update'   => false,
			'auto_translate_post_types'  => array( 'post', 'page', 'product' ),
			'enable_multilingual_search' => true,
			'excluded_paths'             => array(),
			'excluded_selectors'         => array( '.notranslate', '[data-no-translation]' ),
			'translator_roles'           => array(),
			'onboarding_dismissed'       => false,
			'telemetry_opt_in'         => false,
			'enable_analytics'         => false,
			'analytics_exclude_admins' => true,
			'analytics_identify_users' => false,
			'analytics_respect_dnt'    => false,
			'analytics_retention_days' => 90,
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
		$decoded = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $decoded ) : strip_tags( $decoded ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags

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
	 * Built-in catalog of supported official international & national locales (Google ISO 639-1 / BCP-47 compliant).
	 *
	 * @return array<string, array{code: string, hreflang: string, og_locale: string, name: string, name_id: string, native: string, dir: string, flag: string, region: string}>
	 */
	public static function locale_catalog(): array {
		return LocaleCatalog::all();
	}

	/**
	 * Resolve the display name of `$target_locale` translated into the currently active `$display_locale`.
	 *
	 * Example:
	 * - Active `en_US`: `id_ID` -> "Indonesian", `ja` -> "Japanese", `en_US` -> "English".
	 * - Active `id_ID`: `en_US` -> "Inggris", `ja` -> "Jepang", `id_ID` -> "Indonesia".
	 * - Active `ja`:    `en_US` -> "英語", `id_ID` -> "インドネシア語", `ja` -> "日本語".
	 *
	 * @param string $target_locale  Locale being listed in the switcher.
	 * @param string $display_locale Currently active page locale.
	 * @return string Localized display name.
	 */
	public static function get_localized_language_name( string $target_locale, string $display_locale ): string {
		$matrix = self::localized_language_names();
		if ( isset( $matrix[ $display_locale ][ $target_locale ] ) ) {
			return $matrix[ $display_locale ][ $target_locale ];
		}

		// Match by 2-letter language prefix when regional variant differs (e.g. en_GB -> en_US).
		$display_lang = strtolower( explode( '_', str_replace( '-', '_', $display_locale ) )[0] );
		foreach ( $matrix as $disp_key => $map ) {
			if ( strtolower( explode( '_', str_replace( '-', '_', $disp_key ) )[0] ) === $display_lang && isset( $map[ $target_locale ] ) ) {
				return $map[ $target_locale ];
			}
		}

		$catalog = self::locale_catalog();
		if ( in_array( $display_lang, array( 'id', 'ms' ), true ) && ! empty( $catalog[ $target_locale ]['name_id'] ) ) {
			return (string) $catalog[ $target_locale ]['name_id'];
		}
		if ( 'en' === $display_lang && ! empty( $catalog[ $target_locale ]['name'] ) ) {
			return (string) $catalog[ $target_locale ]['name'];
		}

		// Dynamic fallback via PHP intl extension if installed.
		if ( class_exists( '\Locale' ) ) {
			$intl_name = \Locale::getDisplayLanguage( $target_locale, $display_locale );
			if ( is_string( $intl_name ) && '' !== trim( $intl_name ) && strtolower( $intl_name ) !== strtolower( $target_locale ) ) {
				$first = function_exists( 'mb_substr' ) ? mb_substr( $intl_name, 0, 1, 'UTF-8' ) : substr( $intl_name, 0, 1 );
				$rest  = function_exists( 'mb_substr' ) ? mb_substr( $intl_name, 1, null, 'UTF-8' ) : substr( $intl_name, 1 );
				$upper = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $first, 'UTF-8' ) : strtoupper( $first );
				return $upper . $rest;
			}
		}

		return (string) ( $catalog[ $target_locale ]['native'] ?? $catalog[ $target_locale ]['name'] ?? $target_locale );
	}

	/**
	 * Built-in localized language name matrix (display_locale => [target_locale => localized_label]).
	 *
	 * @return array<string, array<string, string>>
	 */
	private static function localized_language_names(): array {
		return array(
			'en_US' => array(
				'id_ID' => 'Indonesian',
				'en_US' => 'English',
				'ms_MY' => 'Malay',
				'ar'    => 'Arabic',
				'ja'    => 'Japanese',
				'ko_KR' => 'Korean',
				'zh_CN' => 'Chinese (Simplified)',
				'zh_TW' => 'Chinese (Traditional)',
				'fr_FR' => 'French',
				'de_DE' => 'German',
				'es_ES' => 'Spanish',
				'nl_NL' => 'Dutch',
				'pt_BR' => 'Portuguese (Brazil)',
				'pt_PT' => 'Portuguese (Portugal)',
				'it_IT' => 'Italian',
				'ru_RU' => 'Russian',
			),
			'id_ID' => array(
				'id_ID' => 'Indonesia',
				'en_US' => 'Inggris',
				'ms_MY' => 'Melayu',
				'ar'    => 'Arab',
				'ja'    => 'Jepang',
				'ko_KR' => 'Korea',
				'zh_CN' => 'Mandarin',
				'zh_TW' => 'Mandarin (Tradisional)',
				'fr_FR' => 'Prancis',
				'de_DE' => 'Jerman',
				'es_ES' => 'Spanyol',
				'nl_NL' => 'Belanda',
				'pt_BR' => 'Portugis (Brasil)',
				'pt_PT' => 'Portugis (Portugal)',
				'it_IT' => 'Italia',
				'ru_RU' => 'Rusia',
			),
			'ms_MY' => array(
				'id_ID' => 'Indonesia',
				'en_US' => 'Inggeris',
				'ms_MY' => 'Melayu',
				'ar'    => 'Arab',
				'ja'    => 'Jepun',
				'ko_KR' => 'Korea',
				'zh_CN' => 'Cina',
				'fr_FR' => 'Perancis',
				'de_DE' => 'Jerman',
				'es_ES' => 'Sepanyol',
				'nl_NL' => 'Belanda',
			),
			'ar'    => array(
				'id_ID' => 'الإندونيسية',
				'en_US' => 'الإنجليزية',
				'ms_MY' => 'الماليزية',
				'ar'    => 'العربية',
				'ja'    => 'اليابانية',
				'ko_KR' => 'الكورية',
				'zh_CN' => 'الصينية',
				'fr_FR' => 'الفرنسية',
				'de_DE' => 'الألمانية',
				'es_ES' => 'الإسبانية',
				'nl_NL' => 'الهولندية',
			),
			'ja'    => array(
				'id_ID' => 'インドネシア語',
				'en_US' => '英語',
				'ms_MY' => 'マレー語',
				'ar'    => 'アラビア語',
				'ja'    => '日本語',
				'ko_KR' => '韓国語',
				'zh_CN' => '中国語',
				'fr_FR' => 'フランス語',
				'de_DE' => 'ドイツ語',
				'es_ES' => 'スペイン語',
				'nl_NL' => 'オランダ語',
			),
			'ko_KR' => array(
				'id_ID' => '인도네시아어',
				'en_US' => '영어',
				'ms_MY' => '말레이어',
				'ar'    => '아랍어',
				'ja'    => '일본어',
				'ko_KR' => '한국어',
				'zh_CN' => '중국어',
				'fr_FR' => '프랑스어',
				'de_DE' => '독일어',
				'es_ES' => '스페인어',
				'nl_NL' => '네덜란드어',
			),
			'zh_CN' => array(
				'id_ID' => '印度尼西亚语',
				'en_US' => '英语',
				'ms_MY' => '马来语',
				'ar'    => '阿拉伯语',
				'ja'    => '日语',
				'ko_KR' => '韩语',
				'zh_CN' => '简体中文',
				'fr_FR' => '法语',
				'de_DE' => '德语',
				'es_ES' => '西班牙语',
				'nl_NL' => '荷兰语',
			),
			'fr_FR' => array(
				'id_ID' => 'Indonésien',
				'en_US' => 'Anglais',
				'ms_MY' => 'Malais',
				'ar'    => 'Arabe',
				'ja'    => 'Japonais',
				'ko_KR' => 'Coréen',
				'zh_CN' => 'Chinois',
				'fr_FR' => 'Français',
				'de_DE' => 'Allemand',
				'es_ES' => 'Espagnol',
				'nl_NL' => 'Néerlandais',
			),
			'de_DE' => array(
				'id_ID' => 'Indonesisch',
				'en_US' => 'Englisch',
				'ms_MY' => 'Malaiisch',
				'ar'    => 'Arabisch',
				'ja'    => 'Japanisch',
				'ko_KR' => 'Koreanisch',
				'zh_CN' => 'Chinesisch',
				'fr_FR' => 'Französisch',
				'de_DE' => 'Deutsch',
				'es_ES' => 'Spanisch',
				'nl_NL' => 'Niederländisch',
			),
			'es_ES' => array(
				'id_ID' => 'Indonesio',
				'en_US' => 'Inglés',
				'ms_MY' => 'Malayo',
				'ar'    => 'Árabe',
				'ja'    => 'Japonés',
				'ko_KR' => 'Coreano',
				'zh_CN' => 'Chino',
				'fr_FR' => 'Francés',
				'de_DE' => 'Alemán',
				'es_ES' => 'Español',
				'nl_NL' => 'Neerlandés',
			),
			'nl_NL' => array(
				'id_ID' => 'Indonesisch',
				'en_US' => 'Engels',
				'ms_MY' => 'Maleis',
				'ar'    => 'Arabisch',
				'ja'    => 'Japans',
				'ko_KR' => 'Koreaans',
				'zh_CN' => 'Chinees',
				'fr_FR' => 'Frans',
				'de_DE' => 'Duits',
				'es_ES' => 'Spaans',
				'nl_NL' => 'Nederlands',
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

		// Sync translator role capabilities whenever delegated roles change.
		if ( ( $current['translator_roles'] ?? array() ) !== $sanitized['translator_roles'] ) {
			Roles::sync( $sanitized['translator_roles'] );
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

		$fallback_raw      = (string) ( $raw['fallback_provider'] ?? '' );
		$fallback_provider = in_array( $fallback_raw, array( 'gemini', 'deepl', 'openai', 'libretranslate' ), true ) && $fallback_raw !== $provider
			? $fallback_raw
			: '';

		$voices      = array( 'natural_professional', 'friendly_umkm', 'formal_business', 'casual', 'academic', 'hospitality' );
		$brand_voice = in_array( (string) ( $raw['brand_voice'] ?? '' ), $voices, true )
			? (string) $raw['brand_voice']
			: 'natural_professional';

		$styles         = array( 'dropdown', 'dropdown_minimal', 'dropdown_card', 'segmented', 'underline_tabs', 'inline', 'pill_chips', 'compact_code', 'slash_links', 'flags' );
		$switcher_style = in_array( (string) ( $raw['switcher_style'] ?? '' ), $styles, true )
			? (string) $raw['switcher_style']
			: 'dropdown';

		$themes         = array( 'clean_light', 'midnight_dark', 'obsidian_gold', 'glassmorphism', 'glass_dark', 'teal_brand', 'ocean_blue', 'emerald_mint', 'warm_editorial', 'royal_indigo' );
		$switcher_theme = in_array( (string) ( $raw['switcher_theme'] ?? '' ), $themes, true )
			? (string) $raw['switcher_theme']
			: 'clean_light';

		$switcher_custom_css = $this->clean_custom_css( (string) ( $raw['switcher_custom_css'] ?? '' ) );

		$positions    = array( 'bottom-end', 'bottom-start' );
		$floating_pos = in_array( (string) ( $raw['switcher_floating_pos'] ?? '' ), $positions, true )
			? (string) $raw['switcher_floating_pos']
			: 'bottom-end';

		$admin_langs    = array( 'auto', 'id_ID', 'en_US' );
		$admin_language = in_array( (string) ( $raw['admin_language'] ?? '' ), $admin_langs, true )
			? (string) $raw['admin_language']
			: 'auto';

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

		$retention_raw  = (int) ( $raw['analytics_retention_days'] ?? 90 );
		$retention_days = in_array( $retention_raw, array( 30, 90, 180 ), true ) ? $retention_raw : 90;

		$auto_post_types = array_key_exists( 'auto_translate_post_types', $raw )
			? $this->clean_post_type_list( $raw['auto_translate_post_types'] )
			: $defaults['auto_translate_post_types'];

		$excluded_paths = array_key_exists( 'excluded_paths', $raw )
			? $this->clean_path_list( $raw['excluded_paths'] )
			: array();

		$excluded_selectors = array_key_exists( 'excluded_selectors', $raw )
			? $this->clean_selector_list( $raw['excluded_selectors'] )
			: $defaults['excluded_selectors'];

		$translator_roles = array_key_exists( 'translator_roles', $raw )
			? Roles::sanitize_role_list( $raw['translator_roles'] )
			: array();

		return array(
			'source_locale'              => $source_locale,
			'target_locales'             => $targets,
			'url_mode'                   => $url_mode,
			'prefix_default_locale'      => ! empty( $raw['prefix_default_locale'] ),
			'provider'                   => $provider,
			'fallback_provider'          => $fallback_provider,
			'provider_models'            => $models_out,
			'openai_base_url'            => $this->clean_url( (string) ( $raw['openai_base_url'] ?? $defaults['openai_base_url'] ) ),
			'libretranslate_url'         => $this->clean_url( (string) ( $raw['libretranslate_url'] ?? '' ) ),
			'brand_voice'                => $brand_voice,
			'custom_instructions'        => substr( $this->clean_textarea( (string) ( $raw['custom_instructions'] ?? '' ) ), 0, 1000 ),
			'auto_translate_slugs'       => ! empty( $raw['auto_translate_slugs'] ),
			'auto_detect_banner'         => ! empty( $raw['auto_detect_banner'] ),
			'switcher_style'             => $switcher_style,
			'switcher_theme'             => $switcher_theme,
			'switcher_custom_css'        => $switcher_custom_css,
			'switcher_show_flags'        => ! empty( $raw['switcher_show_flags'] ),
			'switcher_show_native'       => ! empty( $raw['switcher_show_native'] ),
			'switcher_floating'          => ! empty( $raw['switcher_floating'] ),
			'switcher_floating_pos'      => $floating_pos,
			'admin_language'             => $admin_language,
			'enable_woocommerce'         => ! empty( $raw['enable_woocommerce'] ),
			'enable_elementor'           => ! empty( $raw['enable_elementor'] ),
			'enable_seo'                 => ! empty( $raw['enable_seo'] ),
			'enable_gettext'             => ! empty( $raw['enable_gettext'] ),
			'enable_dynamic_dom'         => ! array_key_exists( 'enable_dynamic_dom', $raw ) || ! empty( $raw['enable_dynamic_dom'] ),
			'auto_translate_on_publish'  => ! empty( $raw['auto_translate_on_publish'] ),
			'auto_translate_on_update'   => ! empty( $raw['auto_translate_on_update'] ),
			'auto_translate_post_types'  => $auto_post_types,
			'enable_multilingual_search' => ! array_key_exists( 'enable_multilingual_search', $raw ) || ! empty( $raw['enable_multilingual_search'] ),
			'excluded_paths'             => $excluded_paths,
			'excluded_selectors'         => $excluded_selectors,
			'translator_roles'           => $translator_roles,
			'onboarding_dismissed'       => ! empty( $raw['onboarding_dismissed'] ),
			'telemetry_opt_in'           => ! empty( $raw['telemetry_opt_in'] ),
			'enable_analytics'           => ! empty( $raw['enable_analytics'] ),
			'analytics_exclude_admins'   => ! array_key_exists( 'analytics_exclude_admins', $raw ) || ! empty( $raw['analytics_exclude_admins'] ),
			'analytics_identify_users'   => ! empty( $raw['analytics_identify_users'] ),
			'analytics_respect_dnt'      => ! empty( $raw['analytics_respect_dnt'] ),
			'analytics_retention_days'   => $retention_days,
			'delete_data_on_uninstall'   => ! empty( $raw['delete_data_on_uninstall'] ),
			'white_label'                => $wl_out,
		);
	}

	/**
	 * Resolve effective admin UI language ('id' | 'en').
	 * Defaults to WordPress's own active locale when `admin_language === 'auto'`.
	 *
	 * @param ?string $wp_locale_override Optional WP locale override for unit testing.
	 * @return string 'id' | 'en'
	 */
	public function resolve_admin_language( ?string $wp_locale_override = null ): string {
		$pref = (string) $this->get( 'admin_language', 'auto' );
		if ( 'id_ID' === $pref ) {
			return 'id';
		}
		if ( 'en_US' === $pref ) {
			return 'en';
		}

		if ( null !== $wp_locale_override && '' !== trim( $wp_locale_override ) ) {
			$wp_loc = trim( $wp_locale_override );
		} elseif ( function_exists( 'determine_locale' ) ) {
			$wp_loc = (string) determine_locale();
		} elseif ( function_exists( 'get_user_locale' ) ) {
			$wp_loc = (string) get_user_locale();
		} elseif ( function_exists( 'get_locale' ) ) {
			$wp_loc = (string) get_locale();
		} else {
			$wp_loc = 'en_US';
		}

		$lower = strtolower( $wp_loc );
		return ( str_starts_with( $lower, 'id' ) || str_starts_with( $lower, 'ms' ) ) ? 'id' : 'en';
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
		return is_string( $clean ) ? substr( $clean, 0, 24 ) : '';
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
		return trim( preg_replace( '/[\r\n\t]+/', ' ', wp_strip_all_tags( $value ) ) ?? '' );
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
		return trim( wp_strip_all_tags( $value ) );
	}

	/**
	 * Sanitize user-entered Custom CSS safely (strips HTML/script tags, JS URIs, and @import).
	 */
	private function clean_custom_css( string $css ): string {
		$css = str_replace( "\0", '', $css );
		$css = preg_replace( '/<[^>]*>/', '', $css ) ?? '';
		$css = preg_replace( '/(?:javascript|vbscript|expression)\s*[:(]/i', '', $css ) ?? '';
		$css = preg_replace( '/@import\b/i', '', $css ) ?? '';
		$css = trim( $css );
		if ( mb_strlen( $css, 'UTF-8' ) > 8000 ) {
			$css = mb_substr( $css, 0, 8000, 'UTF-8' );
		}
		return $css;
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

	/**
	 * Sanitize list of post type slugs for automatic publish/update translation.
	 *
	 * @param mixed $raw Array or comma/newline-separated string.
	 * @return array<int, string>
	 */
	private function clean_post_type_list( mixed $raw ): array {
		$items = is_array( $raw ) ? $raw : ( preg_split( '/[\r\n,]+/', (string) ( $raw ?? '' ) ) ?: array() );
		$out   = array();
		foreach ( $items as $item ) {
			$slug = strtolower( preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( (string) $item ) ) ?? '' );
			if ( '' !== $slug && ! in_array( $slug, $out, true ) ) {
				$out[] = substr( $slug, 0, 40 );
				if ( count( $out ) >= 25 ) {
					break;
				}
			}
		}
		return $out;
	}

	/**
	 * Sanitize list of excluded relative URL paths (supports `*` wildcard).
	 *
	 * @param mixed $raw Array or newline-separated string.
	 * @return array<int, string>
	 */
	private function clean_path_list( mixed $raw ): array {
		$items = is_array( $raw ) ? $raw : ( preg_split( '/[\r\n]+/', (string) ( $raw ?? '' ) ) ?: array() );
		$out   = array();
		foreach ( $items as $item ) {
			$line = trim( (string) $item );
			if ( '' === $line ) {
				continue;
			}
			// Strip full URL host if user pasted an absolute URL.
			if ( str_starts_with( strtolower( $line ), 'http://' ) || str_starts_with( strtolower( $line ), 'https://' ) ) {
				$parsed = function_exists( 'wp_parse_url' ) ? wp_parse_url( $line, PHP_URL_PATH ) : parse_url( $line, PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- CLI unit test fallback outside WP.
				$line   = is_string( $parsed ) ? $parsed : '';
			}
			$qpos = strpos( $line, '?' );
			if ( false !== $qpos ) {
				$line = substr( $line, 0, $qpos );
			}
			$hpos = strpos( $line, '#' );
			if ( false !== $hpos ) {
				$line = substr( $line, 0, $hpos );
			}
			$line = str_replace( array( "\0", '<', '>', '"', "'" ), '', trim( $line ) );
			if ( '' === $line ) {
				continue;
			}
			$line = '/' . ltrim( $line, '/' );
			$line = preg_replace( '#/+#', '/', $line ) ?? $line;
			if ( strlen( $line ) > 240 ) {
				$line = substr( $line, 0, 240 );
			}
			if ( ! in_array( $line, $out, true ) ) {
				$out[] = $line;
				if ( count( $out ) >= 100 ) {
					break;
				}
			}
		}
		return $out;
	}

	/**
	 * Sanitize list of CSS selectors whose text/elements must be skipped by AI & visual translation.
	 *
	 * @param mixed $raw Array or newline/comma-separated string.
	 * @return array<int, string>
	 */
	private function clean_selector_list( mixed $raw ): array {
		$items = is_array( $raw ) ? $raw : ( preg_split( '/[\r\n,]+/', (string) ( $raw ?? '' ) ) ?: array() );
		$out   = array();
		foreach ( $items as $item ) {
			$sel = str_replace( array( "\0", '<', '>', ';', '{', '}' ), '', trim( (string) $item ) );
			if ( '' === $sel || strlen( $sel ) > 120 ) {
				continue;
			}
			if ( 1 !== preg_match( '/^[a-zA-Z0-9_.\-#\[\]="\'\s*:^$~|-]+$/', $sel ) ) {
				continue;
			}
			if ( ! in_array( $sel, $out, true ) ) {
				$out[] = $sel;
				if ( count( $out ) >= 60 ) {
					break;
				}
			}
		}
		return $out;
	}
}
