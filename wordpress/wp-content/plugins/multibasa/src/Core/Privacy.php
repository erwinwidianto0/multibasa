<?php
/**
 * WordPress Core Privacy Policy Guide & Personal Data Tools integration for MultiBasa Free.
 *
 * Registers policy disclosures under Settings -> Privacy -> Policy Guide and genuine
 * Personal Data Exporter / Eraser callbacks for author biography translations
 * stored with `object_type = 'user'` in `{prefix}mlbs_translations`.
 *
 * @package MultiBasa\Core
 */

declare(strict_types=1);

namespace MultiBasa\Core;

use MultiBasa\Database\TranslationRepo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Privacy {

	private TranslationRepo $translations;

	public function __construct( TranslationRepo $translations ) {
		$this->translations = $translations;
	}

	/**
	 * Hook into WordPress Privacy Policy Guide and Personal Data Export / Erase APIs.
	 */
	public function register_hooks(): void {
		if ( ! function_exists( 'add_action' ) || ! function_exists( 'add_filter' ) ) {
			return;
		}

		add_action( 'admin_init', array( $this, 'register_privacy_policy_content' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'register_data_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'register_data_eraser' ) );
	}

	/**
	 * Add suggested MultiBasa disclosures to WP Admin -> Settings -> Privacy -> Policy Guide.
	 */
	public function register_privacy_policy_content(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content = '<p>' . esc_html__( 'MultiBasa stores website translations, glossaries, settings, and compiled .po/.mo/.json catalogs locally inside your WordPress database and protected uploads/multibasa/languages/ directory.', 'multibasa' ) . '</p>'
			. '<p>' . esc_html__( 'Translated user author biographies (stored as object_type = "user") remain inside your site database and are included in WordPress Personal Data Export and Erasure tools.', 'multibasa' ) . '</p>'
			. '<p>' . esc_html__( 'Your Bring-Your-Own-Key (BYOK) AI API credentials are encrypted at rest (AES-256-GCM with AES-256-CBC/HMAC-SHA256 fallback derived from WordPress security salts; changing WordPress salts requires re-saving API keys). When AI translation is triggered, selected content is sent directly from your server to your configured AI provider (Google Gemini, DeepL, OpenAI/OpenRouter/Groq, or LibreTranslate).', 'multibasa' ) . '</p>'
			. '<p>' . esc_html__( 'Optional diagnostic telemetry is disabled by default. When explicitly enabled by a site administrator, the plugin sends site_hash, site domain, plugin edition/version, WordPress/PHP version, default locale, target language count, and active AI provider name to multibasa.com, and requests permanent server-side deletion upon opt-out.', 'multibasa' ) . '</p>';

		wp_add_privacy_policy_content( 'MultiBasa', wp_kses_post( $content ) );
	}

	/**
	 * Register GDPR Personal Data Exporter for translated user author biographies.
	 *
	 * @param mixed $exporters Existing registered exporters.
	 * @return mixed
	 */
	public function register_data_exporter( mixed $exporters ): mixed {
		if ( ! is_array( $exporters ) ) {
			$exporters = array();
		}
		$exporters['multibasa-author-translations'] = array(
			'exporter_friendly_name' => __( 'MultiBasa Author Biography Translations', 'multibasa' ),
			'callback'               => array( $this, 'export_personal_data' ),
		);
		return $exporters;
	}

	/**
	 * Export translated user biography rows linked to the requested email address.
	 *
	 * @param string $email_address User email.
	 * @param int    $page          One-based batch page.
	 * @return array{data: array<int, mixed>, done: bool}
	 */
	public function export_personal_data( string $email_address, int $page = 1 ): array {
		$user = function_exists( 'get_user_by' ) ? get_user_by( 'email', $email_address ) : false;
		if ( ! ( $user instanceof \WP_User ) ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		$per_page     = 100;
		$rows         = $this->translations->get_user_translations_for_export( (int) $user->ID, $page, $per_page );
		$export_items = array();

		foreach ( $rows as $row ) {
			$export_items[] = array(
				'group_id'    => 'multibasa-author-translations',
				'group_label' => __( 'MultiBasa Author Biography Translations', 'multibasa' ),
				'item_id'     => 'mlbs-user-tr-' . (int) ( $row['id'] ?? 0 ),
				'data'        => array(
					array(
						'name'  => __( 'Field', 'multibasa' ),
						'value' => esc_html( sanitize_text_field( (string) ( $row['field_key'] ?? 'description' ) ) ),
					),
					array(
						'name'  => __( 'Source Language', 'multibasa' ),
						'value' => esc_html( sanitize_text_field( (string) ( $row['source_locale'] ?? '' ) ) ),
					),
					array(
						'name'  => __( 'Target Language', 'multibasa' ),
						'value' => esc_html( sanitize_text_field( (string) ( $row['target_locale'] ?? '' ) ) ),
					),
					array(
						'name'  => __( 'Translated Biography', 'multibasa' ),
						'value' => esc_html( wp_strip_all_tags( (string) ( $row['translated_text'] ?? '' ) ) ),
					),
					array(
						'name'  => __( 'Updated (UTC)', 'multibasa' ),
						'value' => esc_html( sanitize_text_field( (string) ( $row['updated_at'] ?? '' ) ) ),
					),
				),
			);
		}

		return array(
			'data' => $export_items,
			'done' => count( $rows ) < $per_page,
		);
	}

	/**
	 * Register GDPR Personal Data Eraser for translated user author biographies.
	 *
	 * @param mixed $erasers Existing registered erasers.
	 * @return mixed
	 */
	public function register_data_eraser( mixed $erasers ): mixed {
		if ( ! is_array( $erasers ) ) {
			$erasers = array();
		}
		$erasers['multibasa-author-translations'] = array(
			'eraser_friendly_name' => __( 'MultiBasa Author Biography Translations', 'multibasa' ),
			'callback'             => array( $this, 'erase_personal_data' ),
		);
		return $erasers;
	}

	/**
	 * Delete translated user biography rows linked to the requested email address.
	 *
	 * @param string $email_address User email.
	 * @param int    $page          One-based batch page.
	 * @return array{items_removed: bool, items_retained: bool, messages: array<int, string>, done: bool}
	 */
	public function erase_personal_data( string $email_address, int $page = 1 ): array {
		unset( $page );
		$user = function_exists( 'get_user_by' ) ? get_user_by( 'email', $email_address ) : false;
		if ( ! ( $user instanceof \WP_User ) ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		$deleted = $this->translations->delete_user_translations( (int) $user->ID );
		return array(
			'items_removed'  => $deleted > 0,
			'items_retained' => false,
			'messages'       => $deleted > 0 ? array( __( 'Deleted translated MultiBasa author biography entries for this user.', 'multibasa' ) ) : array(),
			'done'           => true,
		);
	}
}
