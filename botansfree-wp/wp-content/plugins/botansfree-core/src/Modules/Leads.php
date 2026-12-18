<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Contact / order form.
 *
 * POST /wp-json/botansfree/v1/leads stores a lead (bf_lead), e-mails the
 * site owner and fires `botansfree/lead_created` — Telegram and webhook
 * modules listen to it. Spam protection: honeypot, minimum fill time,
 * per-IP rate limit and a consent checkbox.
 */
final class Leads extends Module {

	public const STATUSES = array(
		'new'     => 'Новая',
		'in_work' => 'В работе',
		'done'    => 'Завершена',
		'spam'    => 'Спам',
	);

	public static function key(): string {
		return 'leads';
	}

	public static function label(): string {
		return 'Заявки с сайта';
	}

	public static function description(): string {
		return 'Форма обратной связи: сохранение заявок, письмо на почту, защита от спама.';
	}

	public function boot(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );
		add_action( 'add_meta_boxes_bf_lead', array( $this, 'meta_box' ) );
		add_action( 'save_post_bf_lead', array( $this, 'save_status' ) );
		add_filter( 'manage_bf_lead_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_bf_lead_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'add_menu_classes', array( $this, 'menu_badge' ) );
	}

	public static function topics(): array {
		$topics = Settings::lines( 'lead_topics' );
		return $topics ?: array( 'Заказать бота' );
	}

	public function tab( array $tabs ): array {
		$tabs['leads'] = array(
			'title'  => 'Заявки',
			'fields' => array(
				'notify_email'  => array( 'label' => 'Присылать заявки на e-mail', 'type' => 'email', 'default' => get_option( 'admin_email' ), 'help' => 'Пусто — не присылать письма (заявки всё равно сохранятся и уйдут в Telegram).' ),
				'lead_topics'   => array( 'label' => 'Темы обращения', 'type' => 'lines', 'default' => "Заказать бота\nДоработать существующего бота\nКонсультация\nДругое", 'help' => 'Одна тема — одна строка.' ),
				'lead_success'  => array( 'label' => 'Сообщение после отправки', 'type' => 'text', 'default' => 'Спасибо! Заявка получена — ответим в течение суток.' ),
				'privacy_page'  => array( 'label' => 'Страница политики конфиденциальности', 'type' => 'select', 'options' => self::page_options(), 'default' => '0' ),
				'rate_limit'    => array( 'label' => 'Не больше заявок с одного IP в час', 'type' => 'number', 'default' => 5 ),
			),
		);
		return $tabs;
	}

	private static function page_options(): array {
		$options = array( '0' => '— Политика конфиденциальности WordPress —' );
		foreach ( get_pages( array( 'post_status' => 'publish' ) ) as $page ) {
			$options[ (string) $page->ID ] = $page->post_title;
		}
		return $options;
	}

	public static function privacy_url(): string {
		$id = (int) Settings::get( 'privacy_page', 0 );
		if ( ! $id ) {
			$id = (int) get_option( 'wp_page_for_privacy_policy' );
		}
		return $id ? (string) get_permalink( $id ) : '';
	}

	public function routes(): void {
		register_rest_route(
			'botansfree/v1',
			'/leads',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'create' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'name'    => array( 'type' => 'string', 'required' => true ),
					'contact' => array( 'type' => 'string', 'required' => true ),
					'message' => array( 'type' => 'string' ),
					'topic'   => array( 'type' => 'string' ),
					'bot_id'  => array( 'type' => 'integer' ),
					'consent' => array( 'type' => 'boolean' ),
					'source'  => array( 'type' => 'string' ),
					'website' => array( 'type' => 'string' ), // honeypot
					'ts'      => array( 'type' => 'integer' ),
					'calc'    => array( 'type' => 'object' ),
				),
			)
		);
	}

	public function create( WP_REST_Request $request ) {
		// Honeypot and fill-time trap: pretend success so bots learn nothing.
		$filled_in = time() - (int) $request->get_param( 'ts' );
		if ( '' !== trim( (string) $request->get_param( 'website' ) ) || $filled_in < 3 ) {
			return rest_ensure_response( array( 'ok' => true, 'message' => Settings::get( 'lead_success' ) ) );
		}

		$ip_key = 'bf_lead_rl_' . md5( self::client_ip() . wp_salt( 'nonce' ) );
		$hits   = (int) get_transient( $ip_key );
		$limit  = max( 1, (int) Settings::get( 'rate_limit', 5 ) );
		if ( $hits >= $limit ) {
			return new WP_Error( 'bf_rate_limited', 'Слишком много заявок подряд. Попробуйте через час или напишите нам в Telegram.', array( 'status' => 429 ) );
		}

		$data = array(
			'name'    => mb_substr( sanitize_text_field( (string) $request->get_param( 'name' ) ), 0, 100 ),
			'contact' => mb_substr( sanitize_text_field( (string) $request->get_param( 'contact' ) ), 0, 150 ),
			'message' => mb_substr( sanitize_textarea_field( (string) $request->get_param( 'message' ) ), 0, 3000 ),
			'topic'   => mb_substr( sanitize_text_field( (string) $request->get_param( 'topic' ) ), 0, 100 ),
			'bot_id'  => absint( $request->get_param( 'bot_id' ) ),
			'source'  => esc_url_raw( (string) $request->get_param( 'source' ) ),
		);

		$errors = array();
		if ( mb_strlen( $data['name'] ) < 2 ) {
			$errors['name'] = 'Укажите имя.';
		}
		if ( ! self::valid_contact( $data['contact'] ) ) {
			$errors['contact'] = 'Укажите Telegram (@username), телефон или e-mail.';
		}
		if ( ! $request->get_param( 'consent' ) ) {
			$errors['consent'] = 'Нужно согласие на обработку данных.';
		}
		if ( $data['bot_id'] && 'bf_bot' !== get_post_type( $data['bot_id'] ) ) {
			$data['bot_id'] = 0;
		}
		if ( $errors ) {
			return new WP_Error( 'bf_invalid', 'Проверьте поля формы.', array( 'status' => 422, 'fields' => $errors ) );
		}

		/**
		 * Let modules enrich a lead (e.g. the calculator adds its priced configuration).
		 *
		 * @param array           $data
		 * @param WP_REST_Request $request
		 */
		$data = apply_filters( 'botansfree/lead_data', $data, $request );

		$lead_id = self::store( $data );
		if ( is_wp_error( $lead_id ) ) {
			return new WP_Error( 'bf_store_failed', 'Не удалось сохранить заявку. Напишите нам в Telegram.', array( 'status' => 500 ) );
		}

		set_transient( $ip_key, $hits + 1, HOUR_IN_SECONDS );

		self::notify_email( $lead_id, $data );

		/**
		 * A new lead was saved.
		 *
		 * @param int   $lead_id
		 * @param array $data name, contact, message, topic, bot_id, source
		 */
		do_action( 'botansfree/lead_created', $lead_id, $data );

		return rest_ensure_response(
			array(
				'ok'      => true,
				'id'      => $lead_id,
				'message' => Settings::get( 'lead_success' ),
			)
		);
	}

	/** Save a lead; also used by other modules (e.g. Telegram). */
	public static function store( array $data ) {
		$bot   = ! empty( $data['bot_id'] ) ? get_the_title( (int) $data['bot_id'] ) : '';
		$title = trim( ( $data['name'] ?? '' ) . ' — ' . ( $bot ?: ( $data['topic'] ?? '' ) ?: 'заявка' ) );

		$lead_id = wp_insert_post(
			array(
				'post_type'   => 'bf_lead',
				'post_status' => 'publish',
				'post_title'  => $title,
			),
			true
		);
		if ( is_wp_error( $lead_id ) ) {
			return $lead_id;
		}
		foreach ( array( 'name', 'contact', 'message', 'topic', 'bot_id', 'source' ) as $key ) {
			if ( ! empty( $data[ $key ] ) ) {
				update_post_meta( $lead_id, '_bf_' . $key, $data[ $key ] );
			}
		}
		if ( ! empty( $data['quote'] ) ) {
			update_post_meta( $lead_id, '_bf_quote', wp_json_encode( $data['quote'], JSON_UNESCAPED_UNICODE ) );
			update_post_meta( $lead_id, '_bf_quote_total', (int) $data['quote']['total'] );
		}
		if ( is_user_logged_in() ) {
			update_post_meta( $lead_id, '_bf_user', get_current_user_id() );
		}
		update_post_meta( $lead_id, '_bf_status', 'new' );
		delete_transient( 'bf_new_leads_count' );
		return $lead_id;
	}

	private static function valid_contact( string $contact ): bool {
		if ( is_email( $contact ) ) {
			return true;
		}
		if ( preg_match( '/^@?[a-zA-Z][a-zA-Z0-9_]{4,31}$/', $contact ) ) {
			return true; // Telegram username.
		}
		if ( preg_match( '#^(https?://)?t\.me/[a-zA-Z0-9_]{5,32}/?$#', $contact ) ) {
			return true;
		}
		$digits = preg_replace( '/\D+/', '', $contact );
		return strlen( $digits ) >= 10 && strlen( $digits ) <= 15;
	}

	public static function client_ip(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		/** Behind a trusted proxy, return the real client IP here. */
		return (string) apply_filters( 'botansfree/client_ip', $ip );
	}

	private static function notify_email( int $lead_id, array $data ): void {
		$to = Settings::get( 'notify_email' );
		if ( ! $to || ! is_email( $to ) ) {
			return;
		}
		$lines = array(
			'Имя: ' . $data['name'],
			'Контакт: ' . $data['contact'],
		);
		if ( $data['topic'] ) {
			$lines[] = 'Тема: ' . $data['topic'];
		}
		if ( $data['bot_id'] ) {
			$lines[] = 'Бот: ' . get_the_title( $data['bot_id'] );
		}
		if ( $data['message'] ) {
			$lines[] = "\n" . $data['message'];
		}
		$lines[] = "\nОткрыть заявку: " . admin_url( 'post.php?action=edit&post=' . $lead_id );
		wp_mail( $to, 'Новая заявка: ' . $data['name'], implode( "\n", $lines ) );
	}

	public function meta_box(): void {
		add_meta_box( 'bf_lead_details', 'Данные заявки', array( $this, 'render_box' ), 'bf_lead', 'normal', 'high' );
	}

	public function render_box( \WP_Post $post ): void {
		$meta   = static fn( $k ) => get_post_meta( $post->ID, '_bf_' . $k, true );
		$status = $meta( 'status' ) ?: 'new';
		wp_nonce_field( 'bf_lead_status', 'bf_lead_nonce' );
		$contact = (string) $meta( 'contact' );
		$link    = '';
		if ( is_email( $contact ) ) {
			$link = 'mailto:' . $contact;
		} elseif ( preg_match( '/^@?([a-zA-Z][a-zA-Z0-9_]{4,31})$/', $contact, $m ) ) {
			$link = 'https://t.me/' . $m[1];
		}
		?>
		<table class="form-table bf-fields" role="presentation">
			<tr><th>Имя</th><td><?php echo esc_html( $meta( 'name' ) ); ?></td></tr>
			<tr><th>Контакт</th><td><?php echo $link ? '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener">' . esc_html( $contact ) . '</a>' : esc_html( $contact ); ?></td></tr>
			<tr><th>Тема</th><td><?php echo esc_html( $meta( 'topic' ) ?: '—' ); ?></td></tr>
			<?php if ( $meta( 'bot_id' ) ) : ?>
				<tr><th>Бот</th><td><a href="<?php echo esc_url( get_edit_post_link( (int) $meta( 'bot_id' ) ) ); ?>"><?php echo esc_html( get_the_title( (int) $meta( 'bot_id' ) ) ); ?></a></td></tr>
			<?php endif; ?>
			<tr><th>Сообщение</th><td><?php echo nl2br( esc_html( $meta( 'message' ) ?: '—' ) ); ?></td></tr>
			<tr><th>Страница</th><td><?php echo esc_html( $meta( 'source' ) ?: '—' ); ?></td></tr>
			<tr><th>Получена</th><td><?php echo esc_html( get_the_date( 'j F Y, H:i', $post ) ); ?></td></tr>
			<tr><th><label for="bf_lead_status">Статус</label></th><td>
				<select name="bf_lead_status" id="bf_lead_status">
					<?php foreach ( self::STATUSES as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $status, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td></tr>
		</table>
		<?php
	}

	public function save_status( int $post_id ): void {
		if ( ! isset( $_POST['bf_lead_nonce'], $_POST['bf_lead_status'] ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bf_lead_nonce'] ) ), 'bf_lead_status' ) ) {
			return;
		}
		$status = sanitize_key( wp_unslash( $_POST['bf_lead_status'] ) );
		if ( isset( self::STATUSES[ $status ] ) ) {
			update_post_meta( $post_id, '_bf_status', $status );
			delete_transient( 'bf_new_leads_count' );
		}
	}

	public function columns( array $columns ): array {
		return array(
			'cb'         => $columns['cb'] ?? '',
			'title'      => 'Заявка',
			'bf_contact' => 'Контакт',
			'bf_status'  => 'Статус',
			'date'       => 'Дата',
		);
	}

	public function column( string $column, int $post_id ): void {
		if ( 'bf_contact' === $column ) {
			echo esc_html( get_post_meta( $post_id, '_bf_contact', true ) );
		}
		if ( 'bf_status' === $column ) {
			$status = get_post_meta( $post_id, '_bf_status', true ) ?: 'new';
			printf( '<span class="bf-status bf-status--%s">%s</span>', esc_attr( $status ), esc_html( self::STATUSES[ $status ] ?? $status ) );
		}
	}

	/** Red counter of new leads next to the «BotansFree» menu. */
	public function menu_badge( array $menu ): array {
		$new = get_transient( 'bf_new_leads_count' );
		if ( false === $new ) {
			$q   = new \WP_Query(
				array(
					'post_type'      => 'bf_lead',
					'post_status'    => 'publish',
					'meta_key'       => '_bf_status', // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'     => 'new', // phpcs:ignore WordPress.DB.SlowDBQuery
					'fields'         => 'ids',
					'posts_per_page' => 99,
					'no_found_rows'  => true,
				)
			);
			$new = count( $q->posts );
			set_transient( 'bf_new_leads_count', $new, 5 * MINUTE_IN_SECONDS );
		}
		if ( $new ) {
			foreach ( $menu as &$item ) {
				if ( 'botansfree' === ( $item[2] ?? '' ) ) {
					$item[0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $new . '</span></span>';
				}
			}
		}
		return $menu;
	}
}
