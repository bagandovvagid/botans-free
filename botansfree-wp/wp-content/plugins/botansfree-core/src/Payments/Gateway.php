<?php
namespace BotansFree\Core\Payments;

defined( 'ABSPATH' ) || exit;

/**
 * A payment provider. To add one (Stripe, CloudPayments, Robokassa…),
 * implement this interface and register it:
 *
 *     add_filter( 'botansfree/payment_gateways', function ( $g ) {
 *         $g['stripe'] = new My\StripeGateway();
 *         return $g;
 *     } );
 */
interface Gateway {

	/** Name shown in the admin. */
	public function label(): string;

	/** Extra settings fields for the «Оплата» tab (same format as Settings). */
	public function fields(): array;

	/** True when credentials are filled in. */
	public function ready(): bool;

	/**
	 * Start a payment for an order.
	 *
	 * @param array $order id, amount, description, email, return_url
	 * @return array|\WP_Error ['payment_id' => string, 'redirect' => url]
	 */
	public function create( array $order );

	/**
	 * Ask the provider for the real state of a payment. Webhooks are only
	 * a hint — the status is always confirmed here.
	 *
	 * @return array|\WP_Error ['status' => pending|paid|canceled, 'amount' => float, 'order_id' => int]
	 */
	public function fetch( string $payment_id );

	/** Read the payment id out of an incoming webhook body, or ''. */
	public function payment_id_from_webhook( array $body ): string;
}
