<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Telegram Bot API integration.
 *
 *  - Sends new leads and paid orders to a chat (your account or a group).
 *  - Optional webhook: the bot answers /start, /catalog and /id right from
 *    WordPress, and every update is passed to `botansfree/telegram_update`
 *    so new bot features can be added as plugins.
 *
 * Use a separate bot for the site if another program already polls
 * getUpdates for the same token — a webhook and polling cannot coexist.
 */
final class Telegram extends Module {

	private const API = 'https://api.telegram.org/bot';

	public static function key(): string {
		return 'telegram';
	}

	public static function label(): string {
		return 'Telegram-бот';
	}

	public static function description(): string {
		return 'Уведомления о заявках и оплатах в Telegram, вебхук для команд бота.';
	}

	public function boot(): void {
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );
		add_action( 'botansfree/settings_after_tab', array( $this, 'tools' ) );
		add_action( 'admin_post_bf_telegram_test', array( $this, 'handle_test' ) );
		add_action( 'admin_post_bf_telegram_webhook', array( $this, 'handle_webhook_setup' ) );
		add_action( 'botansfree/lead_created', array( $this, 'notify_lead' ), 10, 2 );
		add_action( 'botansfree/order_paid', array( $this, 'notify_order' ), 10, 2 );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function tab( array $tabs ): array {
		$tabs['telegram'] = array(
			'title'  => 'Telegram',
			'intro'  => 'Создайте бота у <a href="https://t.me/BotFather" target="_blank" rel="noopener">@BotFather</a>, вставьте токен, напишите боту что-нибудь и нажмите «Найти мой chat_id» ниже.',
			'fields' => array(
				'telegram_token'   => array( 'label' => 'Токен бота', 'type' => 'secret', 'help' => 'Надёжнее задать на сервере переменной BF_TELEGRAM_TOKEN.' ),
				'telegram_chat_id' => array( 'label' => 'Chat ID для уведомлений', 'type' => 'text', 'help' => 'Ваш личный ID или ID группы (начинается с «-»). Несколько — через запятую.' ),
				'telegram_leads'   => array( 'label' => 'Новые заявки', 'type' => 'checkbox', 'default' => 1, 'text' => 'Присылать в Telegram' ),
				'telegram_orders'  => array( 'label' => 'Оплаченные заказы', 'type' => 'checkbox', 'default' => 1, 'text' => 'Присылать в Telegram' ),
				'telegram_welcome' => array( 'label' => 'Ответ бота на /start', 'type' => 'textarea', 'default' => "Привет! Это бот студии BotansFree.\nЗдесь можно посмотреть каталог ботов и оставить заявку.", 'help' => 'Работает, только если подключён вебхук.' ),
			),
		);
		return $tabs;
	}

	public static function token(): string {
		return (string) Settings::get( 'telegram_token' );
	}

	/**
	 * Call any Bot API method.
	 *
	 * @return array|\WP_Error Decoded `result` on success.
	 */
	public static function api( string $method, array $params = array(), int $timeout = 8 ) {
		$token = self::token();
		if ( '' === $token ) {
			return new \WP_Error( 'bf_tg_no_token', 'Не указан токен Telegram-бота.' );
		}
		$response = wp_remote_post(
			self::API . $token . '/' . $method,
			array(
				'timeout' => $timeout,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $params ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['ok'] ) ) {
			return new \WP_Error( 'bf_tg_api', $body['description'] ?? 'Telegram API error' );
		}
		return $body['result'] ?? array();
	}

	/** Send an HTML message to the configured chats (or a given one). */
	public static function send( string $html, ?string $chat_id = null, array $extra = array() ) {
		$chats = $chat_id ? array( $chat_id ) : array_filter( array_map( 'trim', explode( ',', (string) Settings::get( 'telegram_chat_id' ) ) ) );
		if ( ! $chats ) {
			return new \WP_Error( 'bf_tg_no_chat', 'Не указан Chat ID.' );
		}
		$result = null;
		foreach ( $chats as $chat ) {
			$result = self::api(
				'sendMessage',
				array(
					'chat_id'                  => $chat,
					'text'                     => $html,
					'parse_mode'               => 'HTML',
					'disable_web_page_preview' => true,
				) + $extra
			);
		}
		return $result;
	}

	private static function e( $text ): string {
		return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	public function notify_lead( int $lead_id, array $data ): void {
		if ( ! Settings::get( 'telegram_leads', 1 ) || '' === self::token() ) {
			return;
		}
		$lines = array( '📩 <b>Новая заявка с сайта</b>', '' );
		$lines[] = '<b>Имя:</b> ' . self::e( $data['name'] );
		$lines[] = '<b>Контакт:</b> ' . self::e( $data['contact'] );
		if ( ! empty( $data['topic'] ) ) {
			$lines[] = '<b>Тема:</b> ' . self::e( $data['topic'] );
		}
		if ( ! empty( $data['bot_id'] ) ) {
			$lines[] = '<b>Бот:</b> ' . self::e( get_the_title( (int) $data['bot_id'] ) );
		}
		if ( ! empty( $data['message'] ) ) {
			$lines[] = '';
			$lines[] = self::e( $data['message'] );
		}
		self::send(
			implode( "\n", $lines ),
			null,
			array(
				'reply_markup' => array(
					'inline_keyboard' => array(
						array( array( 'text' => 'Открыть в админке', 'url' => admin_url( 'post.php?action=edit&post=' . $lead_id ) ) ),
					),
				),
			)
		);
	}

	public function notify_order( int $order_id, array $order ): void {
		if ( ! Settings::get( 'telegram_orders', 1 ) || '' === self::token() ) {
			return;
		}
		self::send(
			sprintf(
				"💳 <b>Оплачен заказ #%d</b>\n\n%s\n<b>Сумма:</b> %s ₽\n<b>Клиент:</b> %s",
				$order_id,
				self::e( $order['description'] ?? '' ),
				self::e( number_format( (float) ( $order['amount'] ?? 0 ), 2, ',', ' ' ) ),
				self::e( $order['contact'] ?? '—' )
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Webhook
	 * ------------------------------------------------------------------- */

	public static function webhook_url(): string {
		return rest_url( 'botansfree/v1/telegram' );
	}

	private static function webhook_secret(): string {
		$secret = get_option( 'bf_telegram_webhook_secret' );
		if ( ! $secret ) {
			$secret = wp_generate_password( 48, false, false );
			update_option( 'bf_telegram_webhook_secret', $secret, false );
		}
		return $secret;
	}

	public function routes(): void {
		register_rest_route(
			'botansfree/v1',
			'/telegram',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'webhook' ),
				'permission_callback' => static function ( WP_REST_Request $request ): bool {
					$given = (string) $request->get_header( 'x_telegram_bot_api_secret_token' );
					return '' !== $given && hash_equals( self::webhook_secret(), $given );
				},
			)
		);
	}

	public function webhook( WP_REST_Request $request ) {
		$update  = $request->get_json_params();
		$message = $update['message'] ?? null;

		if ( $message && isset( $message['text'], $message['chat']['id'] ) ) {
			$chat = (string) $message['chat']['id'];
			$cmd  = strtolower( strtok( trim( $message['text'] ), " @\n" ) );

			switch ( $cmd ) {
				case '/start':
					self::send(
						self::e( Settings::get( 'telegram_welcome' ) ),
						$chat,
						array(
							'reply_markup' => array(
								'inline_keyboard' => array(
									array( array( 'text' => 'Каталог ботов', 'url' => (string) get_post_type_archive_link( 'bf_bot' ) ) ),
									array( array( 'text' => 'Оставить заявку', 'url' => home_url( '/#lead' ) ) ),
								),
							),
						)
					);
					break;
				case '/catalog':
					$lines = array( '<b>Каталог ботов</b>', '' );
					foreach ( get_posts( array( 'post_type' => 'bf_bot', 'posts_per_page' => 20, 'orderby' => 'menu_order', 'order' => 'ASC' ) ) as $bot ) {
						$price   = (float) get_post_meta( $bot->ID, '_bf_price', true );
						$lines[] = sprintf( '• <a href="%s">%s</a>%s', esc_url( get_permalink( $bot ) ), self::e( $bot->post_title ), $price ? ' — от ' . number_format( $price, 0, ',', ' ' ) . ' ₽' : '' );
					}
					self::send( implode( "\n", $lines ), $chat );
					break;
				case '/id':
					self::send( 'Chat ID: <code>' . self::e( $chat ) . '</code>', $chat );
					break;
			}
		}

		/**
		 * Any update from Telegram. Build new bot features on this hook.
		 *
		 * @param array $update Raw Telegram Update object.
		 */
		do_action( 'botansfree/telegram_update', $update );

		return rest_ensure_response( array( 'ok' => true ) );
	}

	/* ---------------------------------------------------------------------
	 * Admin tools
	 * ------------------------------------------------------------------- */

	public function tools( string $tab ): void {
		if ( 'telegram' !== $tab ) {
			return;
		}
		$notice = isset( $_GET['bf_tg'] ) ? sanitize_text_field( wp_unslash( $_GET['bf_tg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		?>
		<div class="bf-admin__card">
			<h2>Проверка и подключение</h2>
			<?php if ( $notice ) : ?>
				<div class="notice notice-info inline"><p><?php echo esc_html( $notice ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bf-inline-form">
				<?php wp_nonce_field( 'bf_telegram_test' ); ?>
				<input type="hidden" name="action" value="bf_telegram_test">
				<button class="button" name="do" value="find_chat">Найти мой chat_id</button>
				<button class="button button-primary" name="do" value="test">Отправить тестовое сообщение</button>
			</form>
			<p class="description">«Найти мой chat_id» читает последние сообщения боту — сначала напишите ему в Telegram. Не работает, пока включён вебхук.</p>

			<h3>Вебхук</h3>
			<p>Адрес: <code><?php echo esc_html( self::webhook_url() ); ?></code></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="bf-inline-form">
				<?php wp_nonce_field( 'bf_telegram_webhook' ); ?>
				<input type="hidden" name="action" value="bf_telegram_webhook">
				<button class="button" name="do" value="set">Подключить вебхук</button>
				<button class="button" name="do" value="delete">Отключить вебхук</button>
				<button class="button" name="do" value="info">Статус</button>
			</form>
			<p class="description">Вебхук работает только по HTTPS на боевом домене.</p>
		</div>
		<?php
	}

	private function back( string $message ): void {
		wp_safe_redirect( add_query_arg( 'bf_tg', rawurlencode( $message ), admin_url( 'admin.php?page=botansfree&tab=telegram' ) ) );
		exit;
	}

	public function handle_test(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		check_admin_referer( 'bf_telegram_test' );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';

		if ( 'find_chat' === $do ) {
			$updates = self::api( 'getUpdates', array( 'limit' => 20, 'timeout' => 0 ) );
			if ( is_wp_error( $updates ) ) {
				$this->back( 'Ошибка: ' . $updates->get_error_message() );
			}
			$chats = array();
			foreach ( (array) $updates as $u ) {
				$chat = $u['message']['chat'] ?? $u['my_chat_member']['chat'] ?? null;
				if ( $chat ) {
					$name                       = $chat['title'] ?? trim( ( $chat['first_name'] ?? '' ) . ' ' . ( $chat['last_name'] ?? '' ) );
					$chats[ (string) $chat['id'] ] = $name;
				}
			}
			if ( ! $chats ) {
				$this->back( 'Сообщений не найдено. Напишите боту в Telegram и попробуйте снова.' );
			}
			$list = array();
			foreach ( $chats as $id => $name ) {
				$list[] = $name . ': ' . $id;
			}
			$this->back( 'Найдены чаты — ' . implode( '; ', $list ) . '. Скопируйте нужный ID в поле выше.' );
		}

		$result = self::send( "✅ Тестовое сообщение с сайта <b>" . self::e( get_bloginfo( 'name' ) ) . '</b>. Уведомления работают.' );
		$this->back( is_wp_error( $result ) ? 'Ошибка: ' . $result->get_error_message() : 'Сообщение отправлено — проверьте Telegram.' );
	}

	public function handle_webhook_setup(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		check_admin_referer( 'bf_telegram_webhook' );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';

		if ( 'set' === $do ) {
			$r = self::api(
				'setWebhook',
				array(
					'url'             => self::webhook_url(),
					'secret_token'    => self::webhook_secret(),
					'allowed_updates' => array( 'message', 'callback_query', 'my_chat_member' ),
				)
			);
			$this->back( is_wp_error( $r ) ? 'Ошибка: ' . $r->get_error_message() : 'Вебхук подключён.' );
		}
		if ( 'delete' === $do ) {
			$r = self::api( 'deleteWebhook' );
			$this->back( is_wp_error( $r ) ? 'Ошибка: ' . $r->get_error_message() : 'Вебхук отключён.' );
		}
		$r = self::api( 'getWebhookInfo' );
		if ( is_wp_error( $r ) ) {
			$this->back( 'Ошибка: ' . $r->get_error_message() );
		}
		$this->back( $r['url'] ? 'Вебхук: ' . $r['url'] . ( ! empty( $r['last_error_message'] ) ? ' (последняя ошибка: ' . $r['last_error_message'] . ')' : ' — работает.' ) : 'Вебхук не подключён.' );
	}
}
