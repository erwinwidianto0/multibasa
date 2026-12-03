<?php
/**
 * Core Content, CPT, Taxonomy, Menu, Media & Gutenberg Translator.
 *
 * Handles on-demand and queued translation of Posts, Pages, public CPTs,
 * Categories/Tags/Taxonomies, Nav Menu items, Media alt/captions, and Site Info.
 * Tracks per-locale status: untranslated | translated | manual | outdated.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Integrations;

use MultiBasa\Core\Plugin;
use MultiBasa\Core\Settings;
use MultiBasa\Database\TranslationRepo;
use MultiBasa\Engine\QueueWorker;
use MultiBasa\Engine\TranslationService;
use MultiBasa\Frontend\Router;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ContentTranslator {

	private Settings $settings;
	private TranslationRepo $translations;
	private TranslationService $service;

	/**
	 * Per-request deduplication map for auto-queued post IDs.
	 *
	 * @var array<int, bool>
	 */
	private array $auto_queued_posts = array();

	public function __construct( Settings $settings, TranslationRepo $translations, TranslationService $service ) {
		$this->settings     = $settings;
		$this->translations = $translations;
		$this->service      = $service;
	}

	/**
	 * Register async queue handlers for bulk post & term translation.
	 *
	 * @param QueueWorker $queue Queue worker instance.
	 * @return void
	 */
	public function register_queue_handlers( QueueWorker $queue ): void {
		$queue->register_handler(
			'posts',
			function ( mixed $post_id, string $target_locale, array $options ): void {
				$this->translate_post(
					(int) $post_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'terms',
			function ( mixed $term_id, string $target_locale, array $options ): void {
				$this->translate_term(
					(int) $term_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'site',
			function ( mixed $item_id, string $target_locale, array $options ): void {
				$this->translate_site_identity(
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'menus',
			function ( mixed $menu_item_id, string $target_locale, array $options ): void {
				$this->translate_menu_item(
					(int) $menu_item_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'media',
			function ( mixed $attachment_id, string $target_locale, array $options ): void {
				$this->translate_media_item(
					(int) $attachment_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'comments',
			function ( mixed $comment_id, string $target_locale, array $options ): void {
				$this->translate_comment(
					(int) $comment_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'users',
			function ( mixed $user_id, string $target_locale, array $options ): void {
				$this->translate_user(
					(int) $user_id,
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);

		$queue->register_handler(
			'archives',
			function ( mixed $archive_slug, string $target_locale, array $options ): void {
				$this->translate_archive(
					sanitize_key( (string) $archive_slug ),
					$target_locale,
					! empty( $options['overwrite_manual'] )
				);
			}
		);
	}

	/**
	 * Register WordPress publish/update transition hook to automatically enqueue background
	 * translations when opted in by the administrator (`auto_translate_on_publish` / `auto_translate_on_update`).
	 *
	 * @param QueueWorker $queue Async queue worker.
	 * @return void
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

	/**
	 * Determine whether a post status transition qualifies for automatic background translation.
	 *
	 * @param string $new_status Target post status.
	 * @param string $old_status Previous post status.
	 * @param string $post_type  Post type slug.
	 * @param int    $post_id    Optional post ID for revision/autosave/exclusion guards.
	 * @return bool
	 */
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
		if ( ! in_array( $post_type, $allowed_types, true ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Enqueue non-blocking translation jobs for all active target locales on qualifying post transitions.
	 *
	 * @param string      $new_status New status.
	 * @param string      $old_status Old status.
	 * @param mixed       $post       WP_Post object.
	 * @param QueueWorker $queue      Queue worker.
	 * @return array<int, int> Created job IDs.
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
		if ( defined( 'MLBS_FILE' ) && class_exists( Plugin::class ) ) {
			$max_targets = Plugin::instance()->max_target_locales();
			if ( $max_targets > 0 && count( $targets ) > $max_targets ) {
				$targets = array_slice( $targets, 0, $max_targets );
			}
		}
		if ( empty( $targets ) ) {
			return array();
		}

		// Ensure active AI provider is configured before creating background jobs.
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
				)
			);
			if ( $jid > 0 ) {
				$job_ids[] = $jid;
			}
		}

		return $job_ids;
	}

	/**
	 * Translate a WordPress Post, Page, CPT, or Attachment for a target locale.
	 *
	 * @param int    $post_id          WordPress post ID.
	 * @param string $target_locale    Target locale (e.g., 'en_US').
	 * @param bool   $overwrite_manual Whether to overwrite manual human edits.
	 * @return array{ok: bool, post_id: int, locale: string, fields: array<string, string>}
	 */
	public function translate_post( int $post_id, string $target_locale, bool $overwrite_manual = false ): array {
		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return array(
				'ok'      => false,
				'post_id' => $post_id,
				'locale'  => $target_locale,
				'fields'  => array(),
			);
		}
		if ( function_exists( 'get_post_meta' ) && '1' === (string) get_post_meta( $post_id, Router::EXCLUDE_POST_META_KEY, true ) ) {
			return array(
				'ok'      => true,
				'post_id' => $post_id,
				'locale'  => $target_locale,
				'fields'  => array(),
			);
		}

		$translated_fields = array();
		$fields_to_process = array(
			'post_title'   => (string) $post->post_title,
			'post_content' => (string) $post->post_content,
			'post_excerpt' => (string) $post->post_excerpt,
		);

		foreach ( $fields_to_process as $field_key => $source_text ) {
			if ( '' === trim( $source_text ) ) {
				continue;
			}
			$res                             = $this->service->translate_field(
				$source_text,
				$target_locale,
				'post',
				$post_id,
				$field_key,
				$overwrite_manual,
				true
			);
			$translated_fields[ $field_key ] = $res['text'];
		}

		// Translate custom post meta / ACF text fields (opt-in via filter or ACF field objects).
		$this->translate_custom_post_meta( $post_id, $post, $target_locale, $overwrite_manual );

		// Translate featured image alt text if attached.
		$thumb_id = (int) get_post_thumbnail_id( $post_id );
		if ( $thumb_id > 0 ) {
			$alt = (string) get_post_meta( $thumb_id, '_wp_attachment_image_alt', true );
			if ( '' !== trim( $alt ) ) {
				$alt_res = $this->service->translate_field(
					$alt,
					$target_locale,
					'media',
					$thumb_id,
					'alt',
					$overwrite_manual,
					true
				);
				$translated_fields['thumbnail_alt'] = $alt_res['text'];
			}
		}

		/**
		 * Fires after core post fields have been translated so Pro modules
		 * (Elementor, WooCommerce, SEO/Slugs) can translate their extended data.
		 *
		 * @param \WP_Post $post             WordPress post object.
		 * @param string   $target_locale    Target WP locale.
		 * @param bool     $overwrite_manual Whether manual edits may be overwritten.
		 */
		do_action( 'mlbs_after_translate_post', $post, $target_locale, $overwrite_manual );

		return array(
			'ok'      => true,
			'post_id' => $post_id,
			'locale'  => $target_locale,
			'fields'  => $translated_fields,
		);
	}

	/**
	 * Translate a WordPress Term (Category, Tag, Product Category, Custom Taxonomy).
	 *
	 * @param int    $term_id          Term ID.
	 * @param string $target_locale    Target locale.
	 * @param bool   $overwrite_manual Overwrite manual edits flag.
	 * @return bool
	 */
	public function translate_term( int $term_id, string $target_locale, bool $overwrite_manual = false ): bool {
		$term = get_term( $term_id );
		if ( ! ( $term instanceof \WP_Term ) ) {
			return false;
		}

		if ( '' !== trim( $term->name ) ) {
			$this->service->translate_field( $term->name, $target_locale, 'term', $term_id, 'name', $overwrite_manual, true );
		}
		if ( '' !== trim( $term->description ) ) {
			$this->service->translate_field( $term->description, $target_locale, 'term', $term_id, 'description', $overwrite_manual, true );
		}

		return true;
	}

	/**
	 * Translate Site Title & Tagline (blogname & blogdescription) plus active Classic/Block Widgets.
	 *
	 * @param string $target_locale    Target locale.
	 * @param bool   $overwrite_manual Overwrite manual edits flag.
	 * @return int Count of translated site/widget fields.
	 */
	public function translate_site_identity( string $target_locale, bool $overwrite_manual = false ): int {
		$count = 0;
		$name  = (string) get_option( 'blogname', '' );
		$desc  = (string) get_option( 'blogdescription', '' );

		if ( '' !== trim( $name ) ) {
			$this->service->translate_field( $name, $target_locale, 'site', 0, 'blogname', $overwrite_manual, true );
			++$count;
		}
		if ( '' !== trim( $desc ) ) {
			$this->service->translate_field( $desc, $target_locale, 'site', 0, 'blogdescription', $overwrite_manual, true );
			++$count;
		}

		$count += $this->translate_widgets( $target_locale, $overwrite_manual );
		return $count;
	}

	/**
	 * Translate a WordPress Navigation Menu item label (`nav_menu_item`).
	 *
	 * @param int    $menu_item_id     Nav menu item post ID.
	 * @param string $target_locale    Target locale.
	 * @param bool   $overwrite_manual Overwrite manual edits flag.
	 * @return bool
	 */
	public function translate_menu_item( int $menu_item_id, string $target_locale, bool $overwrite_manual = false ): bool {
		$item = get_post( $menu_item_id );
		if ( ! ( $item instanceof \WP_Post ) || 'nav_menu_item' !== $item->post_type ) {
			return false;
		}
		$url = (string) get_post_meta( $menu_item_id, '_menu_item_url', true );
		if ( '#mlbs-language-switcher' === $url ) {
			return false;
		}
		$label = trim( (string) $item->post_title );
		if ( '' === $label ) {
			$obj_id = (int) get_post_meta( $menu_item_id, '_menu_item_object_id', true );
			$obj_ty = (string) get_post_meta( $menu_item_id, '_menu_item_type', true );
			if ( 'post_type' === $obj_ty && $obj_id > 0 ) {
				$label = trim( (string) get_the_title( $obj_id ) );
			} elseif ( 'taxonomy' === $obj_ty && $obj_id > 0 ) {
				$term  = get_term( $obj_id );
				$label = ( $term instanceof \WP_Term ) ? trim( (string) $term->name ) : '';
			}
		}
		if ( '' === $label ) {
			return false;
		}

		$this->service->translate_field( $label, $target_locale, 'post', $menu_item_id, 'post_title', $overwrite_manual, true );
		return true;
	}

	/**
	 * Translate a Media Library image attachment's Alt Text & Caption.
	 *
	 * @param int    $attachment_id    Attachment post ID.
	 * @param string $target_locale    Target locale.
	 * @param bool   $overwrite_manual Overwrite manual edits flag.
	 * @return bool
	 */
	public function translate_media_item( int $attachment_id, string $target_locale, bool $overwrite_manual = false ): bool {
		$post = get_post( $attachment_id );
		if ( ! ( $post instanceof \WP_Post ) || 'attachment' !== $post->post_type ) {
			return false;
		}

		$src_alt     = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
		$src_caption = trim( (string) $post->post_excerpt );
		$did         = false;

		if ( '' !== $src_alt ) {
			$this->service->translate_field( $src_alt, $target_locale, 'post', $attachment_id, '_wp_attachment_image_alt', $overwrite_manual, true );
			$did = true;
		}
		if ( '' !== $src_caption ) {
			$this->service->translate_field( $src_caption, $target_locale, 'post', $attachment_id, 'post_excerpt', $overwrite_manual, true );
			$did = true;
		}

		return $did;
	}

	/**
	 * Translate a WordPress Comment or WooCommerce Product Review (`comment_content`).
	 */
	public function translate_comment( int $comment_id, string $target_locale, bool $overwrite_manual = false ): bool {
		$comment = get_comment( $comment_id );
		if ( ! ( $comment instanceof \WP_Comment ) ) {
			return false;
		}
		$content = trim( (string) $comment->comment_content );
		if ( '' === $content ) {
			return false;
		}
		$this->service->translate_field( $content, $target_locale, 'comment', $comment_id, 'comment_content', $overwrite_manual, true );
		return true;
	}

	/**
	 * Translate a WordPress User / Author profile biography (`description` user meta).
	 */
	public function translate_user( int $user_id, string $target_locale, bool $overwrite_manual = false ): bool {
		$user = get_userdata( $user_id );
		if ( ! ( $user instanceof \WP_User ) ) {
			return false;
		}
		$bio = trim( (string) get_user_meta( $user_id, 'description', true ) );
		if ( '' === $bio ) {
			return false;
		}
		$this->service->translate_field( $bio, $target_locale, 'user', $user_id, 'description', $overwrite_manual, true );
		return true;
	}

	/**
	 * Translate a WordPress Post Type Archive title & description (`object_type = 'archive'`).
	 */
	public function translate_archive( string $post_type_slug, string $target_locale, bool $overwrite_manual = false ): bool {
		$slug = sanitize_key( $post_type_slug );
		if ( '' === $slug ) {
			return false;
		}
		$pto = get_post_type_object( $slug );
		if ( ! is_object( $pto ) ) {
			return false;
		}

		$label = trim( (string) ( $pto->labels->name ?? $pto->label ?? $slug ) );
		$desc  = trim( (string) ( $pto->description ?? '' ) );
		$did   = false;

		if ( '' !== $label ) {
			$this->service->translate_field( $label, $target_locale, 'archive', 0, $slug . ':label', $overwrite_manual, true );
			$did = true;
		}
		if ( '' !== $desc ) {
			$this->service->translate_field( $desc, $target_locale, 'archive', 0, $slug . ':description', $overwrite_manual, true );
			$did = true;
		}

		return $did;
	}

	/**
	 * Compute per-locale translation status for a WordPress Comment.
	 *
	 * @return array<string, array{status: string, is_manual: bool}>
	 */
	public function get_comment_status_map( \WP_Comment $comment ): array {
		$targets = (array) $this->settings->get( 'target_locales', array() );
		$hash    = $this->translations->hash_text( trim( (string) $comment->comment_content ) );
		$out     = array();
		foreach ( $targets as $loc ) {
			$l    = (string) $loc;
			$rows = $this->translations->get_for_object( 'comment', (int) $comment->comment_ID, $l );
			$row  = $rows['comment_content'] ?? null;
			if ( ! is_array( $row ) ) {
				$out[ $l ] = array( 'status' => 'untranslated', 'is_manual' => false );
				continue;
			}
			$is_manual = 1 === (int) ( $row['is_manual'] ?? 0 );
			$outdated  = (string) ( $row['source_hash'] ?? '' ) !== $hash;
			$out[ $l ] = array(
				'status'    => $outdated ? 'outdated' : ( $is_manual ? 'manual' : 'translated' ),
				'is_manual' => $is_manual,
			);
		}
		return $out;
	}

	/**
	 * Compute per-locale translation status for a WordPress User biography.
	 *
	 * @return array<string, array{status: string, is_manual: bool}>
	 */
	public function get_user_status_map( \WP_User $user ): array {
		$targets = (array) $this->settings->get( 'target_locales', array() );
		$bio     = trim( (string) get_user_meta( (int) $user->ID, 'description', true ) );
		$hash    = '' !== $bio ? $this->translations->hash_text( $bio ) : '';
		$out     = array();
		foreach ( $targets as $loc ) {
			$l    = (string) $loc;
			$rows = $this->translations->get_for_object( 'user', (int) $user->ID, $l );
			$row  = $rows['description'] ?? null;
			if ( ! is_array( $row ) ) {
				$out[ $l ] = array(
					'status'    => '' === $bio ? 'empty' : 'untranslated',
					'is_manual' => false,
				);
				continue;
			}
			$is_manual = 1 === (int) ( $row['is_manual'] ?? 0 );
			$outdated  = '' !== $hash && (string) ( $row['source_hash'] ?? '' ) !== $hash;
			$out[ $l ] = array(
				'status'    => $outdated ? 'outdated' : ( $is_manual ? 'manual' : 'translated' ),
				'is_manual' => $is_manual,
			);
		}
		return $out;
	}

	/**
	 * Compute per-locale translation status for a Post Type Archive.
	 *
	 * @return array<string, array{status: string, is_manual: bool}>
	 */
	public function get_archive_status_map( string $post_type_slug, string $label ): array {
		$targets = (array) $this->settings->get( 'target_locales', array() );
		$key     = sanitize_key( $post_type_slug ) . ':label';
		$hash    = $this->translations->hash_text( trim( $label ) );
		$out     = array();
		foreach ( $targets as $loc ) {
			$l    = (string) $loc;
			$rows = $this->translations->get_for_object( 'archive', 0, $l );
			$row  = $rows[ $key ] ?? null;
			if ( ! is_array( $row ) ) {
				$out[ $l ] = array( 'status' => 'untranslated', 'is_manual' => false );
				continue;
			}
			$is_manual = 1 === (int) ( $row['is_manual'] ?? 0 );
			$outdated  = (string) ( $row['source_hash'] ?? '' ) !== $hash;
			$out[ $l ] = array(
				'status'    => $outdated ? 'outdated' : ( $is_manual ? 'manual' : 'translated' ),
				'is_manual' => $is_manual,
			);
		}
		return $out;
	}

	/**
	 * Return all public translatable taxonomies (Categories, Tags, Product Cats/Tags, Custom Taxonomies).
	 *
	 * @return array<int, array{slug: string, label: string}>
	 */
	public static function get_public_taxonomies(): array {
		$taxes = get_taxonomies( array( 'public' => true ), 'objects' );
		unset( $taxes['post_format'] );
		$list = array();
		foreach ( $taxes as $slug => $obj ) {
			if ( is_object( $obj ) ) {
				$list[] = array(
					'slug'  => (string) $slug,
					'label' => (string) ( $obj->labels->name ?? $obj->label ?? $slug ),
				);
			}
		}
		return $list;
	}

	/**
	 * Return all public translatable Post Type Archives.
	 *
	 * @return array<int, array{slug: string, label: string, description: string}>
	 */
	public static function get_translatable_archives(): array {
		$types = self::get_public_post_types();
		$list  = array();
		foreach ( $types as $slug ) {
			$pto = get_post_type_object( $slug );
			if ( ! is_object( $pto ) ) {
				continue;
			}
			if ( 'post' === $slug || 'product' === $slug || ! empty( $pto->has_archive ) ) {
				$list[] = array(
					'slug'        => $slug,
					'label'       => (string) ( $pto->labels->name ?? $pto->label ?? $slug ),
					'description' => (string) ( $pto->description ?? '' ),
				);
			}
		}
		return $list;
	}

	/**
	 * Translate active WordPress Classic Text Widgets & Block Widgets (`widget_text`, `widget_block`).
	 *
	 * @param string $target_locale    Target locale.
	 * @param bool   $overwrite_manual Overwrite manual edits flag.
	 * @return int Count of translated widget fragments.
	 */
	public function translate_widgets( string $target_locale, bool $overwrite_manual = false ): int {
		$count       = 0;
		$text_widgets = get_option( 'widget_text', array() );
		if ( is_array( $text_widgets ) ) {
			foreach ( $text_widgets as $instance ) {
				if ( ! is_array( $instance ) ) {
					continue;
				}
				if ( ! empty( $instance['title'] ) && '' !== trim( (string) $instance['title'] ) ) {
					$this->service->translate_field( (string) $instance['title'], $target_locale, 'widget', 0, 'title', $overwrite_manual, true );
					++$count;
				}
				if ( ! empty( $instance['text'] ) && '' !== trim( (string) $instance['text'] ) ) {
					$this->service->translate_field( (string) $instance['text'], $target_locale, 'widget', 0, 'content', $overwrite_manual, true );
					++$count;
				}
			}
		}

		$block_widgets = get_option( 'widget_block', array() );
		if ( is_array( $block_widgets ) ) {
			foreach ( $block_widgets as $instance ) {
				if ( is_array( $instance ) && ! empty( $instance['content'] ) && '' !== trim( (string) $instance['content'] ) ) {
					$this->service->translate_field( (string) $instance['content'], $target_locale, 'widget', 0, 'content', $overwrite_manual, true );
					++$count;
				}
			}
		}

		return $count;
	}

	/**
	 * Compute per-locale translation status for a taxonomy term.
	 *
	 * @param \WP_Term $term Term object.
	 * @return array<string, array{status: string, is_manual: bool}>
	 */
	public function get_term_status_map( \WP_Term $term ): array {
		$targets   = (array) $this->settings->get( 'target_locales', array() );
		$name_hash = $this->translations->hash_text( (string) $term->name );
		$statuses  = array();

		foreach ( $targets as $locale ) {
			$loc  = (string) $locale;
			$rows = $this->translations->get_for_object( 'term', (int) $term->term_id, $loc );
			$row  = $rows['name'] ?? null;

			if ( ! is_array( $row ) ) {
				$statuses[ $loc ] = array( 'status' => 'untranslated', 'is_manual' => false );
				continue;
			}

			$is_manual = 1 === (int) ( $row['is_manual'] ?? 0 );
			$outdated  = (string) ( $row['source_hash'] ?? '' ) !== $name_hash;

			$statuses[ $loc ] = array(
				'status'    => $outdated ? 'outdated' : ( $is_manual ? 'manual' : 'translated' ),
				'is_manual' => $is_manual,
			);
		}

		return $statuses;
	}

	/**
	 * Compute per-locale translation status for a post (untranslated | translated | manual | outdated).
	 *
	 * @param int $post_id WordPress post ID.
	 * @return array<string, array{status: string, updated_at: ?string, is_manual: bool}>
	 */
	public function get_post_status_map( int $post_id ): array {
		$post = get_post( $post_id );
		if ( ! ( $post instanceof \WP_Post ) ) {
			return array();
		}

		$targets       = (array) $this->settings->get( 'target_locales', array() );
		$title_hash    = $this->translations->hash_text( (string) $post->post_title );
		$is_elementor  = 'builder' === (string) get_post_meta( $post_id, '_elementor_edit_mode', true );
		$elementor_raw = $is_elementor ? (string) get_post_meta( $post_id, '_elementor_data', true ) : '';
		$el_hash       = '' !== trim( $elementor_raw ) ? $this->translations->hash_text( $elementor_raw ) : '';
		$content_hash  = ! $is_elementor && '' !== trim( (string) $post->post_content )
			? $this->translations->hash_text( (string) $post->post_content )
			: '';

		$statuses = array();
		foreach ( $targets as $locale ) {
			$loc     = (string) $locale;
			$rows    = $this->translations->get_for_object( 'post', $post_id, $loc );
			$el_rows = '' !== $el_hash ? $this->translations->get_for_object( 'elementor', $post_id, $loc ) : array();

			if ( empty( $rows ) && empty( $el_rows ) ) {
				$statuses[ $loc ] = array(
					'status'     => 'untranslated',
					'updated_at' => null,
					'is_manual'  => false,
				);
				continue;
			}

			$title_row   = $rows['post_title'] ?? null;
			$content_row = $rows['post_content'] ?? null;
			$el_row      = $el_rows['strings_map'] ?? $el_rows['_elementor_data'] ?? null;

			$is_manual = ( is_array( $title_row ) && 1 === (int) $title_row['is_manual'] )
				|| ( is_array( $content_row ) && 1 === (int) $content_row['is_manual'] );

			$outdated = false;
			if ( is_array( $title_row ) && (string) $title_row['source_hash'] !== $title_hash ) {
				$outdated = true;
			}
			if ( '' !== $content_hash && is_array( $content_row ) && (string) $content_row['source_hash'] !== $content_hash ) {
				$outdated = true;
			}
			if ( '' !== $el_hash && ( ! is_array( $el_row ) || (string) ( $el_row['source_hash'] ?? '' ) !== $el_hash ) ) {
				$outdated = true;
			}

			$updated_at = (string) ( $el_row['updated_at'] ?? ( $content_row['updated_at'] ?? ( $title_row['updated_at'] ?? '' ) ) );

			$statuses[ $loc ] = array(
				'status'     => $outdated ? 'outdated' : ( $is_manual ? 'manual' : 'translated' ),
				'updated_at' => '' !== $updated_at ? $updated_at : null,
				'is_manual'  => $is_manual,
			);
		}

		return $statuses;
	}

	/**
	 * Translate ACF text/textarea/wysiwyg fields and custom meta keys opted in via `mlbs_translatable_post_meta_keys`.
	 */
	private function translate_custom_post_meta( int $post_id, \WP_Post $post, string $target_locale, bool $overwrite_manual ): void {
		$meta_keys = apply_filters( 'mlbs_translatable_post_meta_keys', array(), $post_id, $post );
		$meta_keys = is_array( $meta_keys ) ? array_values( array_unique( array_filter( array_map( 'strval', $meta_keys ) ) ) ) : array();

		// Auto-discover Advanced Custom Fields (ACF) text-like fields when ACF is active.
		if ( function_exists( 'get_field_objects' ) ) {
			$acf_fields = get_field_objects( $post_id );
			if ( is_array( $acf_fields ) ) {
				foreach ( $acf_fields as $field ) {
					if ( ! is_array( $field ) || empty( $field['name'] ) || empty( $field['type'] ) ) {
						continue;
					}
					if ( in_array( (string) $field['type'], array( 'text', 'textarea', 'wysiwyg' ), true ) ) {
						$meta_keys[] = (string) $field['name'];
					}
				}
				$meta_keys = array_values( array_unique( $meta_keys ) );
			}
		}

		foreach ( $meta_keys as $meta_key ) {
			if ( '' === $meta_key || str_starts_with( $meta_key, '_' ) ) {
				continue;
			}
			$raw_val = get_post_meta( $post_id, $meta_key, true );
			if ( ! is_string( $raw_val ) || '' === trim( $raw_val ) ) {
				continue;
			}
			$is_html = str_contains( $raw_val, '<' );
			$this->service->translate_field(
				$raw_val,
				$target_locale,
				'post_meta',
				$post_id,
				$meta_key,
				$overwrite_manual,
				$is_html
			);
		}
	}

	/**
	 * Return all public translatable post type slugs (excluding attachments, revisions & internal builder kits).
	 *
	 * @return array<int, string>
	 */
	public static function get_public_post_types(): array {
		$types = get_post_types( array( 'public' => true ), 'names' );
		unset(
			$types['attachment'],
			$types['e-floating-buttons'],
			$types['wp_block'],
			$types['wp_navigation'],
			$types['wp_template'],
			$types['wp_template_part'],
			$types['oembed_cache']
		);
		return array_values( $types );
	}
}
