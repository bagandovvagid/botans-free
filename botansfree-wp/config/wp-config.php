<?php
/**
 * Shared WordPress configuration for BotansFree.
 *
 * Every value comes from environment variables (Docker) or from the
 * project's .env file (local development). Nothing secret is committed.
 * The tiny wp-config.php inside the WordPress folder just includes this.
 */

// ---- Load .env (local development) --------------------------------------
$bf_env_file = dirname( __DIR__ ) . '/.env';
if ( is_readable( $bf_env_file ) ) {
	foreach ( file( $bf_env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) as $bf_line ) {
		if ( '#' === ( $bf_line[0] ?? '#' ) || ! str_contains( $bf_line, '=' ) ) {
			continue;
		}
		[ $bf_key, $bf_value ] = array_map( 'trim', explode( '=', $bf_line, 2 ) );
		if ( false === getenv( $bf_key ) ) {
			putenv( $bf_key . '=' . trim( $bf_value, "\"'" ) );
		}
	}
}

function bf_env( string $key, $default = null ) {
	$value = getenv( $key );
	if ( false === $value || '' === $value ) {
		return $default;
	}
	return match ( strtolower( $value ) ) {
		'true'  => true,
		'false' => false,
		default => $value,
	};
}

// ---- Database -----------------------------------------------------------
define( 'DB_NAME', bf_env( 'DB_NAME', 'botansfree' ) );
define( 'DB_USER', bf_env( 'DB_USER', 'botansfree' ) );
define( 'DB_PASSWORD', bf_env( 'DB_PASSWORD', '' ) );
define( 'DB_HOST', bf_env( 'DB_HOST', '127.0.0.1' ) );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );
$table_prefix = bf_env( 'DB_PREFIX', 'bf_' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride

// ---- URLs & HTTPS behind a reverse proxy -------------------------------
if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) {
	$_SERVER['HTTPS'] = 'on';
}
if ( bf_env( 'WP_HOME' ) ) {
	define( 'WP_HOME', rtrim( bf_env( 'WP_HOME' ), '/' ) );
	define( 'WP_SITEURL', rtrim( bf_env( 'WP_SITEURL', bf_env( 'WP_HOME' ) ), '/' ) );
}

// ---- Keys and salts -----------------------------------------------------
// Generated once by scripts/setup-local.sh or scripts/generate-salts.sh into config/salts.php (not committed).
if ( is_readable( __DIR__ . '/salts.php' ) ) {
	require __DIR__ . '/salts.php';
}
foreach ( array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' ) as $bf_salt ) {
	if ( ! defined( $bf_salt ) ) {
		$bf_from_env = bf_env( 'WP_' . $bf_salt );
		if ( ! $bf_from_env ) {
			die( 'Missing ' . $bf_salt . ': run scripts/generate-salts.sh' ); // phpcs:ignore
		}
		define( $bf_salt, $bf_from_env );
	}
}

// ---- Environment --------------------------------------------------------
$bf_environment = bf_env( 'WP_ENV', 'production' );
define( 'WP_ENVIRONMENT_TYPE', in_array( $bf_environment, array( 'local', 'development', 'staging', 'production' ), true ) ? $bf_environment : 'production' );
define( 'WP_DEBUG', 'production' !== WP_ENVIRONMENT_TYPE );
define( 'WP_DEBUG_LOG', WP_DEBUG ? dirname( __DIR__ ) . '/.local/debug.log' : false );
define( 'WP_DEBUG_DISPLAY', false );
define( 'SCRIPT_DEBUG', false );

// ---- Hardening & behaviour ---------------------------------------------
define( 'DISALLOW_FILE_EDIT', true );          // No code editor in the admin.
define( 'DISALLOW_FILE_MODS', (bool) bf_env( 'DISALLOW_FILE_MODS', false ) ); // true = updates only via deploy.
define( 'WP_AUTO_UPDATE_CORE', 'minor' );      // Security releases install automatically.
define( 'FORCE_SSL_ADMIN', 'production' === WP_ENVIRONMENT_TYPE );
define( 'WP_POST_REVISIONS', 10 );
define( 'EMPTY_TRASH_DAYS', 30 );
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'DISABLE_WP_CRON', (bool) bf_env( 'DISABLE_WP_CRON', false ) ); // Docker runs a real cron.
if ( bf_env( 'BF_NGINX_CACHE_DIR' ) ) {
	define( 'BF_NGINX_CACHE_DIR', bf_env( 'BF_NGINX_CACHE_DIR' ) );
}
if ( bf_env( 'BF_BACKUP_DIR' ) ) {
	define( 'BF_BACKUP_DIR', bf_env( 'BF_BACKUP_DIR' ) );
}

// The thin wp-config.php next to WordPress defines ABSPATH and then
// requires wp-settings.php itself (WP-CLI expects to see that line there).
