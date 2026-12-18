<?php
namespace BotansFree\Core\Payments;

use BotansFree\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * ЮKassa (API v3): https://yookassa.ru/developers/api
 *
 * In the ЮKassa account set the HTTP notification URL to
 * https://<your-domain>/wp-json/botansfree/v1/payments/webhook/yookassa
 * and subscribe to payment.succeeded and payment.canceled.
 */
final class YooKassa implements Gateway {

	private const API = 'https://api.yookassa.ru/v3/';

	public function label(): string {
		return 'ЮKassa';
	}

	public function fields(): array {
		return array(
			'yookassa_shop_id' => array( 'label' => 'ЮKassa: shopId', 'type' => 'text', 'help' => 'Личный кабинет ЮKassa → Интеграция → Ключи API.' ),
			'yookassa_secret'  => array( 'label' => 'ЮKassa: секретный ключ', 'type' => 'secret', 'help' => 'Тестовый ключ начинается с test_. Надёжнее задать на сервере: BF_YOOKASSA_SECRET.' ),
			'yookassa_receipt' => array( 'label' => 'Чеки 54-ФЗ', 'type' => 'checkbox', 'text' => 'Передавать данные для чека (если подключены «Чеки от ЮKassa» или онлайн-касса)' ),
			'yookassa_vat'     => array(
				'label'   => 'Ставка НДС в чеке',
				'type'    => 'select',
				'default' => '1',
				'options' => array(
					'1' => 'Без НДС',
					'2' => '0%',
					'3' => '10%',
					'4' => '20%',
				),
			),
		);
	}

	public function ready(): bool {
		return '' !== (string) Settings::get( 'yookassa_shop_id' ) && '' !== (string) Settings::get( 'yookassa_secret' );
	}

	private function request( string $method, string $path, ?array $body = null, string $idempotence = '' ) {
		$args = array(
			'method'  => $method,
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Basic ' . base64_encode( Settings::get( 'yookassa_shop_id' ) . ':' . Settings::get( 'yookassa_secret' ) ),
				'Content-Type'  => 'application/json',
			),
		);
		if ( $idempotence ) {
			$args['headers']['Idempotence-Key'] = $idempotence;
		}
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		$response = wp_remote_request( self::API . $path, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( $code >= 300 || ! is_array( $data ) ) {
			return new \WP_Error( 'bf_yookassa', $data['description'] ?? ( 'ЮKassa HTTP ' . $code ) );
		}
		return $data;
	}

	public function create( array $order ) {
		$body = array(
			'amount'       => array(
				'value'    => number_format( (float) $order['amount'], 2, '.', '' ),
				'currency' => 'RUB',
			),
			'capture'      => true,
			'confirmation' => array(
				'type'       => 'redirect',
				'return_url' => $order['return_url'],
			),
			'description'  => mb_substr( $order['description'], 0, 128 ),
			'metadata'     => array( 'order_id' => (string) $order['id'] ),
		);

		if ( Settings::get( 'yookassa_receipt' ) && ! empty( $order['email'] ) ) {
			$body['receipt'] = array(
				'customer' => array( 'email' => $order['email'] ),
				'items'    => array(
					array(
						'description'     => mb_substr( $order['description'], 0, 128 ),
						'quantity'        => '1.00',
						'amount'          => $body['amount'],
						'vat_code'        => (int) Settings::get( 'yookassa_vat', '1' ),
						'payment_subject' => 'service',
						'payment_mode'    => 'full_prepayment',
					),
				),
			);
		}

		$data = $this->request( 'POST', 'payments', $body, 'bf-order-' . $order['id'] . '-' . $order['key'] );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		return array(
			'payment_id' => (string) $data['id'],
			'redirect'   => (string) ( $data['confirmation']['confirmation_url'] ?? '' ),
		);
	}

	public function fetch( string $payment_id ) {
		if ( ! preg_match( '/^[a-z0-9-]{10,64}$/i', $payment_id ) ) {
			return new \WP_Error( 'bf_yookassa_id', 'Bad payment id' );
		}
		$data = $this->request( 'GET', 'payments/' . $payment_id );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$status = match ( $data['status'] ?? '' ) {
			'succeeded' => 'paid',
			'canceled'  => 'canceled',
			default     => 'pending',
		};
		return array(
			'status'   => $status,
			'amount'   => (float) ( $data['amount']['value'] ?? 0 ),
			'order_id' => (int) ( $data['metadata']['order_id'] ?? 0 ),
		);
	}

	public function payment_id_from_webhook( array $body ): string {
		return (string) ( $body['object']['id'] ?? '' );
	}
}
