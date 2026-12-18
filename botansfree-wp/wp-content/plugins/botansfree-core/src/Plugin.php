<?php
namespace BotansFree\Core;

use BotansFree\Core\Modules;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin kernel: loads settings and boots the enabled modules.
 */
final class Plugin {

	private static ?Plugin $instance = null;

	/** @var Module[] */
	private array $booted = array();

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	/**
	 * All known modules, in boot order. Other plugins can add their own:
	 *
	 *     add_filter( 'botansfree/modules', fn( $m ) => $m + [ MyModule::class ] );
	 *
	 * @return array<int, class-string<Module>>
	 */
	public static function modules(): array {
		$modules = array(
			Modules\ContentTypes::class,
			Modules\HomeContent::class,
			Modules\Leads::class,
			Modules\Pricing::class,
			Modules\Cabinet::class,
			Modules\Telegram::class,
			Modules\Payments::class,
			Modules\Webhooks::class,
			Modules\RestApi::class,
			Modules\Seo::class,
			Modules\Analytics::class,
			Modules\Security::class,
			Modules\Backups::class,
			Modules\Performance::class,
		);
		return apply_filters( 'botansfree/modules', $modules );
	}

	public static function is_enabled( string $class ): bool {
		if ( $class::required() ) {
			return true;
		}
		$enabled = Settings::get( 'modules', null );
		if ( ! is_array( $enabled ) ) {
			return true; // Fresh install: everything on.
		}
		return in_array( $class::key(), $enabled, true );
	}

	private function boot(): void {
		load_plugin_textdomain( 'botansfree', false, dirname( plugin_basename( BF_CORE_FILE ) ) . '/languages' );

		( new Settings() )->boot();
		( new Admin() )->boot();

		foreach ( self::modules() as $class ) {
			if ( ! class_exists( $class ) || ! is_subclass_of( $class, Module::class ) ) {
				continue;
			}
			if ( ! self::is_enabled( $class ) ) {
				continue;
			}
			$module = new $class();
			$module->boot();
			$this->booted[ $class::key() ] = $module;
		}

		do_action( 'botansfree/loaded', $this );
	}

	public function module( string $key ): ?Module {
		return $this->booted[ $key ] ?? null;
	}

	public static function activate(): void {
		foreach ( self::modules() as $class ) {
			if ( class_exists( $class ) ) {
				$class::activate();
			}
		}
		// Content types must exist before flushing permalinks.
		( new Modules\ContentTypes() )->register();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
		foreach ( self::modules() as $class ) {
			if ( class_exists( $class ) ) {
				$class::deactivate();
			}
		}
		flush_rewrite_rules();
	}
}
