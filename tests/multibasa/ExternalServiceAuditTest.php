<?php
/**
 * External service, consent, documentation, and distribution regression checks.
 *
 * @package MultiBasa\Tests
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExternalServiceAuditTest {

	public function test_telemetry_is_explicit_opt_in_and_import_cannot_enable_it(): void {
		$settings  = (string) file_get_contents( ABSPATH . 'src/Core/Settings.php' );
		$rest      = (string) file_get_contents( ABSPATH . 'src/Admin/RestController.php' );
		$telemetry = (string) file_get_contents( ABSPATH . 'src/Core/TelemetryClient.php' );

		if ( ! str_contains( $settings, "'telemetry_opt_in'           => false" ) ) {
			throw new \RuntimeException( 'Telemetry must default to disabled.' );
		}
		if ( ! str_contains( $telemetry, 'if ( ! $this->is_opted_in() )' ) ) {
			throw new \RuntimeException( 'Telemetry heartbeat is missing the opt-in guard.' );
		}
		if ( ! str_contains( $rest, "\$import_data['telemetry_opt_in'] = ! empty( \$this->plugin->settings()->get( 'telemetry_opt_in', false ) )" ) ) {
			throw new \RuntimeException( 'Settings import may not silently enable telemetry.' );
		}
		foreach ( array( 'api_key', 'apiKey', 'content', 'email' ) as $sensitive ) {
			if ( str_contains( $telemetry, "'{$sensitive}'" ) ) {
				throw new \RuntimeException( "Telemetry payload must not contain {$sensitive}." );
			}
		}
	}

	public function test_external_requests_are_user_triggered_or_explicitly_opted_in(): void {
		$plugin = (string) file_get_contents( ABSPATH . 'src/Core/Plugin.php' );
		$telemetry = (string) file_get_contents( ABSPATH . 'src/Core/TelemetryClient.php' );

		if ( str_contains( $plugin, 'send_ping(' ) && ! str_contains( $plugin, 'register_hooks()' ) ) {
			throw new \RuntimeException( 'Unexpected activation-time telemetry call detected.' );
		}
		if ( ! str_contains( $telemetry, "'/api/v1/telemetry/ping'" ) || ! str_contains( $telemetry, "'/api/v1/telemetry/opt-out'" ) ) {
			throw new \RuntimeException( 'Telemetry endpoint inventory is incomplete.' );
		}
		foreach ( array( 'GeminiAdapter.php', 'DeepLAdapter.php', 'OpenAICompatibleAdapter.php', 'LibreTranslateAdapter.php' ) as $adapter ) {
			$code = (string) file_get_contents( ABSPATH . 'src/Providers/' . $adapter );
			if ( ! str_contains( $code, 'wp_safe_remote_' ) ) {
				throw new \RuntimeException( "{$adapter} must use WordPress safe HTTP APIs." );
			}
		}
	}

	public function test_external_service_disclosures_and_dependency_notice_are_shipped(): void {
		$readme = (string) file_get_contents( ABSPATH . 'readme.txt' );
		$notice = (string) file_get_contents( ABSPATH . 'THIRD-PARTY-NOTICES.txt' );

		foreach ( array( 'Google Gemini API', 'DeepL API', 'OpenAI API', 'OpenRouter / Groq', 'LibreTranslate', 'https://portal.libretranslate.com/privacy.html', 'WordPress.org Translations API', 'Optional Diagnostic Telemetry', 'https://multibasa.com/terms', 'https://multibasa.com/privacy' ) as $disclosure ) {
			if ( ! str_contains( $readme, $disclosure ) ) {
				throw new \RuntimeException( "README disclosure missing: {$disclosure}" );
			}
		}
		foreach ( array( 'https://libretranslate.com/terms', 'https://libretranslate.com/privacy' ) as $broken_url ) {
			if ( str_contains( $readme, $broken_url ) ) {
				throw new \RuntimeException( "README must not contain 404 URL: {$broken_url}" );
			}
		}
		foreach ( array( 'GPL-2.0-or-later', 'MIT', 'ISC', 'React', 'lucide-react' ) as $notice_item ) {
			if ( ! str_contains( $notice, $notice_item ) ) {
				throw new \RuntimeException( "Third-party notice missing: {$notice_item}" );
			}
		}
	}

	public function test_elementor_fragment_callback_exists_and_is_safe_when_no_visual_map_is_loaded(): void {
		$method = new \ReflectionMethod( \MultiBasa\Frontend\OutputFilter::class, 'filter_visual_strings_in_fragment' );
		if ( ! $method->isPublic() ) {
			throw new \RuntimeException( 'Elementor fragment callback must be public for WordPress filter dispatch.' );
		}

		$filter = new \MultiBasa\Frontend\OutputFilter(
			new \MultiBasa\Frontend\Router( new \MultiBasa\Core\Settings(), new \MultiBasa\Database\TranslationRepo() ),
			new \MultiBasa\Database\TranslationRepo()
		);
		if ( '<p>Fragment</p>' !== $filter->filter_visual_strings_in_fragment( '<p>Fragment</p>' ) ) {
			throw new \RuntimeException( 'Elementor fragment callback changed content without an active visual map.' );
		}
	}
}
