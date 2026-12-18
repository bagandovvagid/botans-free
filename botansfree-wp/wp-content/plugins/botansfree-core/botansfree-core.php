<?php
/**
 * Plugin Name:       BotansFree Core
 * Description:       Ядро сайта BotansFree: каталог ботов, FAQ, отзывы, заявки, Telegram, оплата, SEO, безопасность и резервные копии. Каждая функция — отдельный модуль, который включается в настройках.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            BotansFree
 * Text Domain:       botansfree
 * License:           GPL-2.0-or-later
 */

defined( 'ABSPATH' ) || exit;

define( 'BF_CORE_VERSION', '1.0.0' );
define( 'BF_CORE_FILE', __FILE__ );
define( 'BF_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'BF_CORE_URL', plugin_dir_url( __FILE__ ) );

/*
 * PSR-4 autoloader: BotansFree\Core\Foo\Bar -> src/Foo/Bar.php
 */
spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'BotansFree\\Core\\';
		if ( strncmp( $class, $prefix, strlen( $prefix ) ) !== 0 ) {
			return;
		}
		$path = BF_CORE_DIR . 'src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $path ) ) {
			require $path;
		}
	}
);

register_activation_hook( __FILE__, array( \BotansFree\Core\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \BotansFree\Core\Plugin::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( \BotansFree\Core\Plugin::class, 'instance' ) );

/**
 * Short helper for templates: read a site option set in «BotansFree → Настройки».
 */
function bf_option( string $key, $default = '' ) {
	return \BotansFree\Core\Settings::get( $key, $default );
}
