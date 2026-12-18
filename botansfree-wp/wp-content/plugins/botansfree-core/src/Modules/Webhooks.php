<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Outgoing webhooks for CRMs and automation services (amoCRM, Bitrix24,
 * n8n, Make, Zapier…). Each event is POSTed as JSON and signed:
 *
 *     X-BotansFree-Event:     lead.created | order.paid
 *     X-BotansFree-Signature: sha256=<HMAC of the raw body with the secret>
 */
final class Webhooks extends Module {

	public static function key(): string {
		return 'webhooks';
	}

	public static function label(): string {
		return 'Вебхуки для CRM';
	}

	public static function description(): string {
		return 'Отправка заявок и оплат во внешние сервисы (CRM, n8n, Make, Zapier).';
	}

	public function boot(): void {
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );
		add_action( 'botansfree/lead_created', array( $this, 'on_lead' ), 20, 2 );
		add_action( 'botansfree/order_paid', array( $this, 'on_order' ), 20, 2 );
		add_action( 'bf_send_webhook', array( $this, 'deliver' ), 10, 4 );
	}

	public function tab( array $tabs ): array {
		$tabs['integrations'] = array(
			'title'  => 'Интеграции',
			'intro'  => 'Заявки и оплаты отправляются JSON-запросом на каждый адрес. Подпись: заголовок <code>X-BotansFree-Signature</code> = HMAC-SHA256 тела запроса с секретом.',
			'fields' => array(
				'webhook_urls'   => array( 'label' => 'Адреса вебхуков', 'type' => 'lines', 'help' => 'Один URL — одна строка. Только https.' ),
				'webhook_secret' => array( 'label' => 'Секрет подписи', 'type' => 'secret' ),
			),
		);
		return $tabs;
	}

	public function on_lead( int $lead_id, array $data ): void {
		$this->queue( 'lead.created', array( 'id' => $lead_id ) + $data + array( 'bot' => $data['bot_id'] ? get_the_title( $data['bot_id'] ) : null ) );
	}

	public function on_order( int $order_id, array $order ): void {
		$this->queue( 'order.paid', array( 'id' => $order_id ) + $order );
	}

	/** Deliver in the background (WP-Cron) so visitors never wait for a CRM. */
	private function queue( string $event, array $payload ): void {
		foreach ( Settings::lines( 'webhook_urls' ) as $url ) {
			if ( 0 === strpos( $url, 'https://' ) ) {
				wp_schedule_single_event( time(), 'bf_send_webhook', array( $url, $event, $payload ) );
			}
		}
		if ( function_exists( 'spawn_cron' ) ) {
			spawn_cron();
		}
	}

	public function deliver( string $url, string $event, array $payload, int $attempt = 1 ): void {
		$body = wp_json_encode(
			array(
				'event' => $event,
				'site'  => home_url(),
				'time'  => gmdate( 'c' ),
				'data'  => $payload,
			)
		);
		$response = wp_safe_remote_post(
			$url,
			array(
				'timeout' => 10,
				'headers' => array(
					'Content-Type'           => 'application/json',
					'X-BotansFree-Event'     => $event,
					'X-BotansFree-Signature' => 'sha256=' . hash_hmac( 'sha256', $body, (string) Settings::get( 'webhook_secret' ) ),
				),
				'body'    => $body,
			)
		);
		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( ( $code < 200 || $code >= 300 ) && $attempt < 3 ) {
			// Retry in 5 and 30 minutes.
			wp_schedule_single_event( time() + ( 1 === $attempt ? 300 : 1800 ), 'bf_send_webhook', array( $url, $event, $payload, $attempt + 1 ) );
		}
	}
}
