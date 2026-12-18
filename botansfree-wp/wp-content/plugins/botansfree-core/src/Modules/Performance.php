<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Trims what WordPress loads by default on every page.
 */
final class Performance extends Module {

	public static function key(): string {
		return 'performance';
	}

	public static function label(): string {
		return 'Оптимизация скорости';
	}

	public static function description(): string {
		return 'Отключает emoji, oEmbed и лишние скрипты; сокращает фоновые запросы.';
	}

	public function boot(): void {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );

		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		remove_action( 'wp_head', 'feed_links_extra', 3 );

		add_action( 'wp_enqueue_scripts', array( $this, 'dequeue' ), 100 );
		add_filter( 'heartbeat_settings', static function ( $settings ) {
			$settings['interval'] = 60;
			return $settings;
		} );
		add_action( 'init', static function () {
			if ( ! is_admin() ) {
				wp_deregister_script( 'heartbeat' );
			}
		}, 1 );

		// The nginx page cache (Docker setup) is emptied whenever content changes.
		if ( defined( 'BF_NGINX_CACHE_DIR' ) && BF_NGINX_CACHE_DIR ) {
			foreach ( array( 'save_post', 'deleted_post', 'edited_term', 'wp_update_nav_menu', 'customize_save_after', 'switch_theme' ) as $hook ) {
				add_action( $hook, array( self::class, 'purge_page_cache' ) );
			}
			add_action( 'botansfree/settings_saved', array( self::class, 'purge_page_cache' ) );
			add_action( 'admin_bar_menu', array( $this, 'admin_bar' ), 100 );
			add_action( 'admin_post_bf_purge_cache', array( $this, 'handle_purge' ) );
		}
	}

	/** Remove every cached page; nginx rebuilds them on the next visit. */
	public static function purge_page_cache(): void {
		$dir = rtrim( (string) BF_NGINX_CACHE_DIR, '/' );
		if ( '' === $dir || ! is_dir( $dir ) || '/' === $dir ) {
			return;
		}
		$it = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ), \RecursiveIteratorIterator::CHILD_FIRST );
		foreach ( $it as $file ) {
			$file->isDir() ? @rmdir( $file->getPathname() ) : @unlink( $file->getPathname() ); // phpcs:ignore
		}
	}

	public function admin_bar( \WP_Admin_Bar $bar ): void {
		if ( current_user_can( 'manage_options' ) ) {
			$bar->add_node(
				array(
					'id'    => 'bf-purge-cache',
					'title' => 'Очистить кеш',
					'href'  => wp_nonce_url( admin_url( 'admin-post.php?action=bf_purge_cache' ), 'bf_purge_cache' ),
				)
			);
		}
	}

	public function handle_purge(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		check_admin_referer( 'bf_purge_cache' );
		self::purge_page_cache();
		wp_safe_redirect( wp_get_referer() ?: admin_url() );
		exit;
	}

	public function dequeue(): void {
		wp_dequeue_script( 'wp-embed' );
		// Classic theme with its own styles: drop the block library CSS on pages without blocks.
		if ( ! is_singular() || ! has_blocks( get_queried_object_id() ) ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
			wp_dequeue_style( 'classic-theme-styles' );
			wp_dequeue_style( 'global-styles' );
		}
	}
}
