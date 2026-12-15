<?php
/**
 * Pro Bulk Queue Handlers & Auto-Translate on Publish / Update Hooks.
 *
 * @package MultiBasa\Pro\Engine
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Engine;

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Settings;
use MultiBasa\Frontend\Router;
use MultiBasa\Integrations\ContentTranslator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AutoTranslateHooks {

	private Settings $settings;
	private ContentTranslator $content;

	/**
	 * Per-request deduplication map for auto-queued post IDs.
	 *
	 * @var array<int, bool>
	 */
	private array $auto_queued_posts = array();

	public function __construct( Settings $settings, ContentTranslator $content ) {
		$this->settings = $settings;
		$this->content  = $content;
	}

	/**
	 * Register async queue handlers for bulk post, term, site, menu, media, comment, user, and archive translation.
	 */
	public function register_queue_handlers( QueueWorker $queue ): void {
		$queue->register_handler(
			'posts',
			function ( mixed $post_id, string $target_locale, array $options ): void {
				$this->content->translate_post(
					(int) $post_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'terms',
			function ( mixed $term_id, string $target_locale, array $options ): void {
				$this->content->translate_term(
					(int) $term_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'site',
			function ( mixed $item_id, string $target_locale, array $options ): void {
				$this->content->translate_site_identity(
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'menus',
			function ( mixed $menu_item_id, string $target_locale, array $options ): void {
				$this->content->translate_menu_item(
					(int) $menu_item_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'media',
			function ( mixed $attachment_id, string $target_locale, array $options ): void {
				$this->content->translate_media_item(
					(int) $attachment_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'comments',
			function ( mixed $comment_id, string $target_locale, array $options ): void {
				$this->content->translate_comment(
					(int) $comment_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'users',
			function ( mixed $user_id, string $target_locale, array $options ): void {
				$this->content->translate_user(
					(int) $user_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'archives',
			function ( mixed $archive_slug, string $target_locale, array $options ): void {
				$this->content->translate_archive(
					sanitize_key( (string) $archive_slug ),
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);
	}

	/**
	 * Register WordPress publish/update transition hook to automatically enqueue background translations.
	 */
	public function register_auto_translate_hooks( QueueWorker $queue ): void {
		if ( ! function_exists( 'add_action' ) ) {
			return;
		}
		add_action(
			'transition_post_status',
			function ( string $new_status, string $old_status, mixed $post ) use ( $queue ): void {
				$this->maybe_enqueue_post_on_transition( $new_status, $old_status, $post, $queue );
			},
			20,
			3
		);
	}

	public function should_auto_translate_transition( string $new_status, string $old_status, string $post_type, int $post_id = 0 ): bool {
		if ( 'publish' !== $new_status ) {
			return false;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return false;
		}
		if ( $post_id > 0 ) {
			if ( function_exists( 'wp_is_post_revision' ) && wp_is_post_revision( $post_id ) ) {
				return false;
			}
			if ( function_exists( 'wp_is_post_autosave' ) && wp_is_post_autosave( $post_id ) ) {
				return false;
			}
			if ( function_exists( 'get_post_meta' ) && '1' === (string) get_post_meta( $post_id, Router::EXCLUDE_POST_META_KEY, true ) ) {
				return false;
			}
		}

		$all = $this->settings->all();
		if ( 'publish' === $old_status ) {
			if ( empty( $all['auto_translate_on_update'] ) ) {
				return false;
			}
		} elseif ( empty( $all['auto_translate_on_publish'] ) ) {
			return false;
		}

		$allowed_types = (array) ( $all['auto_translate_post_types'] ?? array( 'post', 'page', 'product' ) );
		return in_array( $post_type, $allowed_types, true );
	}

	/**
	 * @return array<int, int>
	 */
	public function maybe_enqueue_post_on_transition( string $new_status, string $old_status, mixed $post, QueueWorker $queue ): array {
		if ( ! ( $post instanceof \WP_Post ) ) {
			return array();
		}
		$post_id = (int) $post->ID;
		if ( $post_id <= 0 || isset( $this->auto_queued_posts[ $post_id ] ) ) {
			return array();
		}
		if ( ! $this->should_auto_translate_transition( $new_status, $old_status, (string) $post->post_type, $post_id ) ) {
			return array();
		}

		$all     = $this->settings->all();
		$targets = (array) ( $all['target_locales'] ?? array() );
		if ( empty( $targets ) ) {
			return array();
		}

		$provider_id = (string) ( $all['provider'] ?? 'gemini' );
		if ( 'libretranslate' === $provider_id ) {
			if ( '' === trim( (string) ( $all['libretranslate_url'] ?? '' ) ) ) {
				return array();
			}
		} elseif ( class_exists( Plugin::class ) && '' === Plugin::instance()->crypto()->get_provider_key( $provider_id ) ) {
			return array();
		}

		$this->auto_queued_posts[ $post_id ] = true;
		$job_type                            = ( 'product' === $post->post_type && ! empty( $all['enable_woocommerce'] ) && class_exists( 'WooCommerce' ) )
			? 'woocommerce'
			: 'posts';

		$job_ids = array();
		foreach ( $targets as $loc ) {
			$loc_str = trim( (string) $loc );
			if ( '' === $loc_str ) {
				continue;
			}
			$jid = $queue->enqueue(
				$job_type,
				$loc_str,
				array( $post_id ),
				array(
					'overwrite_manual' => false,
					'trigger'          => 'publish' === $old_status ? 'auto_update' : 'auto_publish',
				),
				0
			);
			if ( $jid > 0 ) {
				$job_ids[] = $jid;
			}
		}

		return $job_ids;
	}
}
