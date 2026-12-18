<?php
namespace BotansFree\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Base class for every feature module.
 *
 * A module is a self-contained unit: it registers its own hooks in boot()
 * and can be switched off in «BotansFree → Настройки → Модули» without
 * touching the rest of the site. To add a new feature, create a class in
 * src/Modules/, extend this class and add it to Plugin::modules() — or
 * register it from another plugin with the `botansfree/modules` filter.
 */
abstract class Module {

	/** Unique key, used in settings. */
	abstract public static function key(): string;

	/** Human readable name shown in the admin. */
	abstract public static function label(): string;

	/** One line about what the module does. */
	public static function description(): string {
		return '';
	}

	/** Required modules cannot be switched off. */
	public static function required(): bool {
		return false;
	}

	/** Register hooks. */
	abstract public function boot(): void;

	/** Runs on plugin activation (create roles, schedules, rewrite rules…). */
	public static function activate(): void {}

	/** Runs on plugin deactivation (clear schedules…). */
	public static function deactivate(): void {}
}
