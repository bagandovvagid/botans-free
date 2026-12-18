<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Public read-only API for bots, mini apps and partner sites:
 *
 *   GET /wp-json/botansfree/v1/bots      catalog
 *   GET /wp-json/botansfree/v1/faq       questions and answers
 *   GET /wp-json/botansfree/v1/contacts  contact details
 *   GET /wp-json/botansfree/v1/health    uptime monitoring
 */
final class RestApi extends Module {

	public static function key(): string {
		return 'rest';
	}

	public static function label(): string {
		return 'Публичное API';
	}

	public static function description(): string {
		return 'JSON-доступ к каталогу, FAQ и контактам — для Telegram-ботов и Mini Apps.';
	}

	public function boot(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes(): void {
		$public = array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
		);
		register_rest_route( 'botansfree/v1', '/bots', $public + array( 'callback' => array( $this, 'bots' ) ) );
		register_rest_route( 'botansfree/v1', '/faq', $public + array( 'callback' => array( $this, 'faq' ) ) );
		register_rest_route( 'botansfree/v1', '/contacts', $public + array( 'callback' => array( $this, 'contacts' ) ) );
		register_rest_route( 'botansfree/v1', '/health', $public + array( 'callback' => array( $this, 'health' ) ) );
	}

	public function bots() {
		$posts = get_posts(
			array(
				'post_type'      => 'bf_bot',
				'posts_per_page' => 200,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			)
		);
		$bots = array_map(
			static function ( $post ) {
				$bot = ContentTypes::bot( $post );
				unset( $bot['featured'] );
				$bot['payable'] = class_exists( Payments::class ) && Payments::available_for( $post->ID );
				return $bot;
			},
			$posts
		);
		return $this->cached( rest_ensure_response( $bots ) );
	}

	public function faq() {
		$posts = get_posts(
			array(
				'post_type'      => 'bf_faq',
				'posts_per_page' => 200,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
			)
		);
		$items = array_map(
			static function ( $post ) {
				$cats = get_the_terms( $post, 'bf_faq_cat' );
				return array(
					'id'       => $post->ID,
					'question' => get_the_title( $post ),
					'answer'   => wp_strip_all_tags( $post->post_content ),
					'section'  => is_array( $cats ) ? $cats[0]->name : null,
				);
			},
			$posts
		);
		return $this->cached( rest_ensure_response( $items ) );
	}

	public function contacts() {
		return $this->cached(
			rest_ensure_response(
				array(
					'brand'         => Settings::get( 'brand_name' ),
					'telegram'      => Settings::get( 'telegram_username' ),
					'support_bot'   => Settings::get( 'support_bot' ),
					'channel'       => Settings::get( 'channel' ),
					'email'         => Settings::get( 'email' ),
					'phone'         => Settings::get( 'phone' ),
					'response_time' => Settings::get( 'response_time' ),
					'site'          => home_url( '/' ),
				)
			)
		);
	}

	public function health() {
		global $wpdb;
		$db = (bool) $wpdb->get_var( 'SELECT 1' );
		return new \WP_REST_Response( array( 'ok' => $db, 'time' => gmdate( 'c' ) ), $db ? 200 : 503 );
	}

	private function cached( \WP_REST_Response $response ): \WP_REST_Response {
		$response->header( 'Cache-Control', 'public, max-age=300' );
		return $response;
	}
}
