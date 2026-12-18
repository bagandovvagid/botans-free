<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Hardening that does not depend on the hosting:
 * security headers, XML-RPC off, no user enumeration, no version leaks,
 * login brute-force protection.
 */
final class Security extends Module {

	public static function key(): string {
		return 'security';
	}

	public static function label(): string {
		return 'Безопасность';
	}

	public static function description(): string {
		return 'Заголовки безопасности, защита входа от перебора, скрытие лишней информации.';
	}

	public function boot(): void {
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );

		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'xmlrpc_methods', static fn() => array() );
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'the_generator', '__return_empty_string' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );

		add_action( 'send_headers', array( $this, 'headers' ) );
		add_filter( 'rest_endpoints', array( $this, 'hide_users_endpoint' ) );
		add_action( 'template_redirect', array( $this, 'block_author_scan' ), 1 );
		add_filter( 'login_errors', static fn() => 'Неверный логин или пароль.' );

		add_filter( 'authenticate', array( $this, 'check_lockout' ), 30, 1 );
		add_action( 'wp_login_failed', array( $this, 'login_failed' ) );
		add_action( 'wp_login', array( $this, 'login_ok' ) );
	}

	public function tab( array $tabs ): array {
		$tabs['security'] = array(
			'title'  => 'Безопасность',
			'fields' => array(
				'login_attempts' => array( 'label' => 'Попыток входа до блокировки', 'type' => 'number', 'default' => 5 ),
				'login_lockout'  => array( 'label' => 'Блокировка, минут', 'type' => 'number', 'default' => 15 ),
				'hsts'           => array( 'label' => 'HSTS', 'type' => 'checkbox', 'default' => 0, 'text' => 'Строгий HTTPS (включайте, только когда сертификат уже работает)' ),
			),
		);
		return $tabs;
	}

	public function headers(): void {
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=()' );
		if ( is_ssl() && Settings::get( 'hsts' ) ) {
			header( 'Strict-Transport-Security: max-age=31536000; includeSubDomains' );
		}
	}

	public function hide_users_endpoint( array $endpoints ): array {
		if ( ! is_user_logged_in() ) {
			foreach ( array_keys( $endpoints ) as $route ) {
				if ( str_starts_with( $route, '/wp/v2/users' ) ) {
					unset( $endpoints[ $route ] );
				}
			}
		}
		return $endpoints;
	}

	public function block_author_scan(): void {
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( ! is_user_logged_in() && ( isset( $_GET['author'] ) || is_author() ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}

	/* ---- login throttling -------------------------------------------- */

	private static function ip_key( string $suffix ): string {
		return 'bf_login_' . $suffix . '_' . md5( Leads::client_ip() . wp_salt( 'auth' ) );
	}

	public function check_lockout( $user ) {
		if ( get_transient( self::ip_key( 'lock' ) ) ) {
			return new \WP_Error( 'bf_locked', sprintf( 'Слишком много попыток входа. Попробуйте через %d мин.', (int) Settings::get( 'login_lockout', 15 ) ) );
		}
		return $user;
	}

	public function login_failed(): void {
		$key   = self::ip_key( 'fail' );
		$fails = (int) get_transient( $key ) + 1;
		$limit = max( 3, (int) Settings::get( 'login_attempts', 5 ) );
		$mins  = max( 1, (int) Settings::get( 'login_lockout', 15 ) );
		if ( $fails >= $limit ) {
			set_transient( self::ip_key( 'lock' ), 1, $mins * MINUTE_IN_SECONDS );
			delete_transient( $key );
			return;
		}
		set_transient( $key, $fails, $mins * MINUTE_IN_SECONDS );
	}

	public function login_ok(): void {
		delete_transient( self::ip_key( 'fail' ) );
	}
}
