<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Payments\Gateway;
use BotansFree\Core\Payments\YooKassa;
use BotansFree\Core\Settings;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Online prepayment for bots from the catalog.
 *
 * Flow: visitor presses «Оплатить» → POST /botansfree/v1/payments creates a
 * bf_order with the amount taken from the bot (never from the browser) →
 * the gateway returns a payment page → the provider calls the webhook →
 * the status is re-checked through the provider API → `botansfree/order_paid`.
 */
final class Payments extends Module {

	public const STATUSES = array(
		'pending'  => 'Ожидает оплаты',
		'paid'     => 'Оплачен',
		'canceled' => 'Отменён',
	);

	public static function key(): string {
		return 'payments';
	}

	public static function label(): string {
		return 'Онлайн-оплата';
	}

	public static function description(): string {
		return 'Предоплата за ботов через ЮKassa; другие платёжные системы подключаются как отдельные шлюзы.';
	}

	/** @return array<string, Gateway> */
	public static function gateways(): array {
		static $gateways = null;
		if ( null === $gateways ) {
			$gateways = apply_filters( 'botansfree/payment_gateways', array( 'yookassa' => new YooKassa() ) );
		}
		return $gateways;
	}

	public static function active_gateway(): ?Gateway {
		$key      = (string) Settings::get( 'payment_gateway', 'none' );
		$gateways = self::gateways();
		$gateway  = $gateways[ $key ] ?? null;
		return ( $gateway && $gateway->ready() ) ? $gateway : null;
	}

	/** Can a visitor pay for this bot online right now? */
	public static function available_for( int $bot_id ): bool {
		return null !== self::active_gateway() && (float) get_post_meta( $bot_id, '_bf_prepayment', true ) > 0;
	}

	public function boot(): void {
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'manage_bf_order_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_bf_order_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_action( 'add_meta_boxes_bf_order', array( $this, 'meta_box' ) );
	}

	public function tab( array $tabs ): array {
		$options = array( 'none' => 'Выключена — только заявки' );
		$fields  = array();
		foreach ( self::gateways() as $key => $gateway ) {
			$options[ $key ] = $gateway->label();
			$fields         += $gateway->fields();
		}
		$tabs['payments'] = array(
			'title'  => 'Оплата',
			'intro'  => 'Кнопка оплаты появляется на странице бота, если здесь выбран способ оплаты, а у бота заполнено поле «Предоплата онлайн».<br>Адрес для HTTP-уведомлений ЮKassa: <code>' . esc_html( rest_url( 'botansfree/v1/payments/webhook/yookassa' ) ) . '</code>',
			'fields' => array(
				'payment_gateway' => array( 'label' => 'Способ оплаты', 'type' => 'select', 'options' => $options, 'default' => 'none' ),
			) + $fields + array(
				'offer_page' => array( 'label' => 'Ссылка на договор-оферту', 'type' => 'url', 'help' => 'Показывается рядом с кнопкой оплаты.' ),
			),
		);
		return $tabs;
	}

	public function routes(): void {
		register_rest_route(
			'botansfree/v1',
			'/payments',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'start' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'bot_id'  => array( 'type' => 'integer' ),
					'email'   => array( 'type' => 'string' ),
					'calc'    => array( 'type' => 'object' ),
					'project' => array( 'type' => 'integer' ),
					'plan'    => array( 'type' => 'integer' ),
					'months'  => array( 'type' => 'integer' ),
					'name'    => array( 'type' => 'string' ),
					'contact' => array( 'type' => 'string' ),
					'consent' => array( 'type' => 'boolean' ),
				),
			)
		);
		register_rest_route(
			'botansfree/v1',
			'/payments/webhook/(?P<gateway>[a-z0-9_-]+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'webhook' ),
				'permission_callback' => '__return_true', // Authenticity is checked by re-fetching the payment from the provider.
			)
		);
	}

	public function start( WP_REST_Request $request ) {
		$gateway = self::active_gateway();
		if ( ! $gateway ) {
			return new WP_Error( 'bf_pay_unavailable', 'Онлайн-оплата сейчас недоступна. Оставьте заявку — пришлём реквизиты.', array( 'status' => 400 ) );
		}

		/**
		 * Other modules describe what is being paid for (calculator prepayment,
		 * support renewal in the client cabinet). Amounts are always computed
		 * on the server.
		 *
		 * @param array|WP_Error|null $payment ['amount','description','bot_id','meta'=>[]]
		 */
		$payment = apply_filters( 'botansfree/payment_request', null, $request );
		if ( is_wp_error( $payment ) ) {
			return $payment;
		}
		if ( null === $payment ) {
			$bot_id = absint( $request->get_param( 'bot_id' ) );
			if ( 'bf_bot' !== get_post_type( $bot_id ) || 'publish' !== get_post_status( $bot_id ) ) {
				return new WP_Error( 'bf_pay_unavailable', 'Не удалось определить, за что оплата.', array( 'status' => 400 ) );
			}
			$payment = array(
				'amount'      => (float) get_post_meta( $bot_id, '_bf_prepayment', true ),
				'description' => 'Предоплата: ' . get_the_title( $bot_id ),
				'bot_id'      => $bot_id,
				'meta'        => array( 'type' => 'prepay' ),
			);
		}
		if ( (float) $payment['amount'] <= 0 ) {
			return new WP_Error( 'bf_pay_unavailable', 'Для этого заказа оплата онлайн не предусмотрена.', array( 'status' => 400 ) );
		}

		$user  = wp_get_current_user();
		$email = sanitize_email( (string) $request->get_param( 'email' ) );
		if ( ! is_email( $email ) && $user->exists() ) {
			$email = $user->user_email;
		}
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'bf_invalid', 'Укажите e-mail — на него придёт чек.', array( 'status' => 422, 'fields' => array( 'email' => 'Укажите корректный e-mail.' ) ) );
		}
		if ( ! $request->get_param( 'consent' ) && ! $user->exists() ) {
			return new WP_Error( 'bf_invalid', 'Нужно согласие с условиями.', array( 'status' => 422, 'fields' => array( 'consent' => 'Нужно согласие с условиями.' ) ) );
		}

		$key      = wp_generate_password( 20, false, false );
		$order_id = wp_insert_post(
			array(
				'post_type'   => 'bf_order',
				'post_status' => 'publish',
				'post_title'  => $payment['description'],
			),
			true
		);
		if ( is_wp_error( $order_id ) ) {
			return new WP_Error( 'bf_pay_failed', 'Не удалось создать заказ.', array( 'status' => 500 ) );
		}

		$order = array(
			'id'          => $order_id,
			'key'         => $key,
			'amount'      => (float) $payment['amount'],
			'description' => $payment['description'],
			'email'       => $email,
			'contact'     => mb_substr( sanitize_text_field( (string) $request->get_param( 'contact' ) ), 0, 150 ),
			'name'        => mb_substr( sanitize_text_field( (string) ( $request->get_param( 'name' ) ?: $user->display_name ) ), 0, 100 ),
			'bot_id'      => (int) ( $payment['bot_id'] ?? 0 ),
			'gateway'     => (string) Settings::get( 'payment_gateway' ),
			'return_url'  => self::return_url( $order_id, $key ),
		);
		foreach ( array( 'key', 'amount', 'email', 'contact', 'name', 'bot_id', 'gateway' ) as $field ) {
			update_post_meta( $order_id, '_bf_' . $field, $order[ $field ] );
		}
		foreach ( (array) ( $payment['meta'] ?? array() ) as $meta_key => $meta_value ) {
			update_post_meta( $order_id, '_bf_' . sanitize_key( $meta_key ), $meta_value );
		}
		if ( $user->exists() ) {
			update_post_meta( $order_id, '_bf_user', $user->ID );
		}
		update_post_meta( $order_id, '_bf_status', 'pending' );

		$result = $gateway->create( $order );
		if ( is_wp_error( $result ) || empty( $result['redirect'] ) ) {
			update_post_meta( $order_id, '_bf_status', 'canceled' );
			update_post_meta( $order_id, '_bf_error', is_wp_error( $result ) ? $result->get_error_message() : 'no redirect' );
			return new WP_Error( 'bf_pay_failed', 'Платёжная система не ответила. Попробуйте позже или оставьте заявку.', array( 'status' => 502 ) );
		}
		update_post_meta( $order_id, '_bf_payment_id', $result['payment_id'] );

		return rest_ensure_response( array( 'ok' => true, 'redirect' => $result['redirect'] ) );
	}

	/**
	 * Record a payment received outside the site (bank transfer, cash) —
	 * used from the client cabinet admin. Fires the same `order_paid` hook.
	 */
	public static function record_manual( array $args ): int {
		$order_id = (int) wp_insert_post(
			array(
				'post_type'   => 'bf_order',
				'post_status' => 'publish',
				'post_title'  => $args['description'],
			)
		);
		if ( ! $order_id ) {
			return 0;
		}
		$meta = array(
			'amount'  => (float) $args['amount'],
			'status'  => 'paid',
			'gateway' => 'manual',
			'paid_at' => $args['date'] ?? current_time( 'mysql' ),
		) + ( $args['meta'] ?? array() );
		foreach ( $meta as $k => $v ) {
			update_post_meta( $order_id, '_bf_' . $k, $v );
		}
		do_action(
			'botansfree/order_paid',
			$order_id,
			array(
				'amount'      => (float) $args['amount'],
				'description' => $args['description'],
				'contact'     => $args['contact'] ?? '',
				'bot_id'      => 0,
			)
		);
		return $order_id;
	}

	public static function return_url( int $order_id, string $key ): string {
		$page = get_page_by_path( 'payment' );
		$base = $page ? get_permalink( $page ) : home_url( '/' );
		return add_query_arg( array( 'bf_order' => $order_id, 'bf_key' => $key ), $base );
	}

	public function webhook( WP_REST_Request $request ) {
		$gateways = self::gateways();
		$gateway  = $gateways[ $request['gateway'] ] ?? null;
		$body     = $request->get_json_params();
		if ( ! $gateway || ! is_array( $body ) ) {
			return new WP_Error( 'bf_bad_webhook', 'Unknown gateway', array( 'status' => 400 ) );
		}
		$payment_id = $gateway->payment_id_from_webhook( $body );
		if ( '' === $payment_id ) {
			return new WP_Error( 'bf_bad_webhook', 'No payment id', array( 'status' => 400 ) );
		}
		$orders = get_posts(
			array(
				'post_type'   => 'bf_order',
				'post_status' => 'any',
				'meta_key'    => '_bf_payment_id', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $payment_id, // phpcs:ignore WordPress.DB.SlowDBQuery
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		if ( $orders ) {
			self::sync( (int) $orders[0] );
		}
		// Always 200, so the provider does not retry for unknown payments.
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * Confirm an order's state with its provider and record it.
	 *
	 * @return string pending|paid|canceled
	 */
	public static function sync( int $order_id ): string {
		$status = (string) get_post_meta( $order_id, '_bf_status', true );
		if ( 'pending' !== $status ) {
			return $status;
		}
		$gateways = self::gateways();
		$gateway  = $gateways[ (string) get_post_meta( $order_id, '_bf_gateway', true ) ] ?? null;
		$pid      = (string) get_post_meta( $order_id, '_bf_payment_id', true );
		if ( ! $gateway || '' === $pid ) {
			return $status;
		}
		$remote = $gateway->fetch( $pid );
		if ( is_wp_error( $remote ) ) {
			return $status;
		}
		$expected = (float) get_post_meta( $order_id, '_bf_amount', true );
		if ( $remote['order_id'] !== $order_id || abs( $remote['amount'] - $expected ) > 0.009 ) {
			update_post_meta( $order_id, '_bf_error', 'Сумма или номер заказа не совпали с данными платёжной системы.' );
			return $status;
		}
		if ( 'pending' === $remote['status'] ) {
			return $status;
		}

		update_post_meta( $order_id, '_bf_status', $remote['status'] );
		update_post_meta( $order_id, '_bf_' . $remote['status'] . '_at', current_time( 'mysql' ) );

		if ( 'paid' === $remote['status'] ) {
			$order = array(
				'amount'      => $expected,
				'description' => get_the_title( $order_id ),
				'contact'     => trim( get_post_meta( $order_id, '_bf_name', true ) . ' ' . get_post_meta( $order_id, '_bf_contact', true ) . ' ' . get_post_meta( $order_id, '_bf_email', true ) ),
				'bot_id'      => (int) get_post_meta( $order_id, '_bf_bot_id', true ),
			);
			/**
			 * Payment confirmed by the provider.
			 *
			 * @param int   $order_id
			 * @param array $order amount, description, contact, bot_id
			 */
			do_action( 'botansfree/order_paid', $order_id, $order );
		}
		return $remote['status'];
	}

	/** Used by the «Оплата» page template: status of the order in the URL. */
	public static function order_from_request(): ?array {
		// phpcs:disable WordPress.Security.NonceVerification
		$order_id = isset( $_GET['bf_order'] ) ? absint( $_GET['bf_order'] ) : 0;
		$key      = isset( $_GET['bf_key'] ) ? sanitize_text_field( wp_unslash( $_GET['bf_key'] ) ) : '';
		// phpcs:enable
		if ( ! $order_id || 'bf_order' !== get_post_type( $order_id ) ) {
			return null;
		}
		$stored = (string) get_post_meta( $order_id, '_bf_key', true );
		if ( '' === $stored || ! hash_equals( $stored, $key ) ) {
			return null;
		}
		return array(
			'id'          => $order_id,
			'status'      => self::sync( $order_id ),
			'amount'      => (float) get_post_meta( $order_id, '_bf_amount', true ),
			'description' => get_the_title( $order_id ),
		);
	}

	public function columns( array $columns ): array {
		return array(
			'cb'        => $columns['cb'] ?? '',
			'title'     => 'Заказ',
			'bf_amount' => 'Сумма',
			'bf_email'  => 'E-mail',
			'bf_status' => 'Статус',
			'date'      => 'Дата',
		);
	}

	public function column( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'bf_amount':
				echo esc_html( number_format_i18n( (float) get_post_meta( $post_id, '_bf_amount', true ), 2 ) . ' ₽' );
				break;
			case 'bf_email':
				echo esc_html( get_post_meta( $post_id, '_bf_email', true ) );
				break;
			case 'bf_status':
				$s = get_post_meta( $post_id, '_bf_status', true ) ?: 'pending';
				printf( '<span class="bf-status bf-status--%s">%s</span>', esc_attr( $s ), esc_html( self::STATUSES[ $s ] ?? $s ) );
				break;
		}
	}

	public function meta_box(): void {
		add_meta_box(
			'bf_order_details',
			'Данные заказа',
			static function ( \WP_Post $post ) {
				$rows = array(
					'Сумма'         => number_format_i18n( (float) get_post_meta( $post->ID, '_bf_amount', true ), 2 ) . ' ₽',
					'Статус'        => self::STATUSES[ get_post_meta( $post->ID, '_bf_status', true ) ] ?? '—',
					'Имя'           => get_post_meta( $post->ID, '_bf_name', true ),
					'E-mail'        => get_post_meta( $post->ID, '_bf_email', true ),
					'Контакт'       => get_post_meta( $post->ID, '_bf_contact', true ),
					'Платёжная система' => get_post_meta( $post->ID, '_bf_gateway', true ),
					'ID платежа'    => get_post_meta( $post->ID, '_bf_payment_id', true ),
					'Ошибка'        => get_post_meta( $post->ID, '_bf_error', true ),
				);
				echo '<table class="form-table bf-fields">';
				foreach ( $rows as $label => $value ) {
					if ( '' !== (string) $value ) {
						printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $label ), esc_html( (string) $value ) );
					}
				}
				echo '</table>';
			},
			'bf_order',
			'normal',
			'high'
		);
	}
}
