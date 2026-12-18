<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Client cabinets.
 *
 * Studio side: «Проекты» (bf_project) with stage, progress, deadline, update
 * feed, bot details, monitoring and support plan; a lead turns into a client
 * account and a project with one button; payments received outside the site
 * can be recorded by hand.
 *
 * Client side (/account/, theme template «Личный кабинет»): project status and
 * timeline, payment history, bot status and change requests, support renewal
 * (online through the Payments module, or by invoice).
 *
 * Clients (role bf_client) see only their own data and never the WP admin.
 */
final class Cabinet extends Module {

	public const ROLE = 'bf_client';

	public const STAGES = array(
		'brief'   => array( 'Бриф и смета', 10 ),
		'design'  => array( 'Проектирование', 25 ),
		'dev'     => array( 'Разработка', 55 ),
		'test'    => array( 'Тестирование', 80 ),
		'launch'  => array( 'Запуск', 95 ),
		'support' => array( 'На поддержке', 100 ),
		'paused'  => array( 'Приостановлен', 0 ),
	);

	public const BOT_STATUSES = array(
		'unknown'     => 'Нет данных',
		'online'      => 'Работает',
		'maintenance' => 'Обслуживание',
		'offline'     => 'Не отвечает',
	);

	/** Renewal periods: months => discount %. */
	public const PERIODS = array(
		1  => 0,
		3  => 5,
		6  => 10,
		12 => 15,
	);

	public static function key(): string {
		return 'cabinet';
	}

	public static function label(): string {
		return 'Личные кабинеты клиентов';
	}

	public static function description(): string {
		return 'Проекты клиентов: статус разработки, платежи, управление ботами, продление поддержки.';
	}

	public static function activate(): void {
		self::ensure_role();
	}

	public static function ensure_role(): void {
		if ( ! get_role( self::ROLE ) ) {
			add_role( self::ROLE, 'Клиент студии', array( 'read' => true ) );
		}
	}

	public function boot(): void {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'init', array( self::class, 'ensure_role' ) );
		add_filter( 'query_vars', static fn( $v ) => array_merge( $v, array( 'bf_project', 'bf_tab' ) ) );

		add_action( 'add_meta_boxes_bf_project', array( $this, 'meta_boxes' ) );
		add_action( 'save_post_bf_project', array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_bf_project_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_bf_project_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_action( 'admin_menu', array( $this, 'menu' ), 30 );

		add_action( 'add_meta_boxes_bf_lead', array( $this, 'lead_box' ) );
		add_action( 'admin_post_bf_lead_to_client', array( $this, 'lead_to_client' ) );
		add_action( 'admin_post_bf_project_payment', array( $this, 'admin_payment' ) );
		add_action( 'admin_post_bf_profile', array( $this, 'save_profile' ) );

		add_action( 'admin_init', array( $this, 'keep_clients_out' ) );
		add_filter( 'show_admin_bar', array( $this, 'admin_bar' ) );
		add_filter( 'login_redirect', array( $this, 'login_redirect' ), 10, 3 );
		add_action( 'wp_login_failed', array( $this, 'login_failed_redirect' ), 20 );

		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'botansfree/payment_request', array( $this, 'renewal_request' ), 20, 2 );
		add_action( 'botansfree/order_paid', array( $this, 'on_paid' ), 20, 2 );

		add_action( 'bf_check_bots', array( self::class, 'check_all' ) );
		if ( ! wp_next_scheduled( 'bf_check_bots' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'bf_check_bots' );
		}
		add_action( 'login_enqueue_scripts', array( $this, 'login_style' ) );
		add_filter( 'login_headerurl', static fn() => home_url( '/' ) );
		add_filter( 'login_headertext', static fn() => (string) Settings::get( 'brand_name' ) );
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'bf_check_bots' );
	}

	public function register(): void {
		register_post_type(
			'bf_project',
			array(
				'labels'       => array(
					'name'          => 'Проекты клиентов',
					'singular_name' => 'Проект',
					'menu_name'     => 'Проекты',
					'all_items'     => 'Проекты',
					'add_new'       => 'Добавить',
					'add_new_item'  => 'Новый проект',
					'edit_item'     => 'Редактировать проект',
					'not_found'     => 'Проектов пока нет',
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'botansfree',
				'supports'     => array( 'title' ),
			)
		);
		add_rewrite_rule( '^account/project/([0-9]+)/?$', 'index.php?pagename=account&bf_project=$matches[1]', 'top' );
		add_rewrite_rule( '^account/(projects|payments|support|profile)/?$', 'index.php?pagename=account&bf_tab=$matches[1]', 'top' );
	}

	public function menu(): void {
		add_submenu_page( 'botansfree', 'Клиенты', 'Клиенты', 'list_users', 'users.php?role=' . self::ROLE );
	}

	/* ---------------------------------------------------------------------
	 * Data access
	 * ------------------------------------------------------------------- */

	public static function url( string $path = '' ): string {
		return home_url( '/account/' . ( $path ? trim( $path, '/' ) . '/' : '' ) );
	}

	public static function project( int $id ): ?array {
		$post = get_post( $id );
		if ( ! $post || 'bf_project' !== $post->post_type ) {
			return null;
		}
		$m       = static fn( $k ) => get_post_meta( $id, '_bf_' . $k, true );
		$stage   = (string) ( $m( 'stage' ) ?: 'brief' );
		$plans   = Pricing::support_plans();
		$plan_i  = '' === $m( 'support_plan' ) ? null : (int) $m( 'support_plan' );
		$until   = (string) $m( 'support_until' );
		$updates = $m( 'updates' );
		return array(
			'id'           => $id,
			'title'        => get_the_title( $id ),
			'client'       => (int) $m( 'client' ),
			'bot_type'     => (int) $m( 'bot_type' ),
			'bot_type_name'=> $m( 'bot_type' ) ? get_the_title( (int) $m( 'bot_type' ) ) : '',
			'stage'        => $stage,
			'stage_label'  => self::STAGES[ $stage ][0] ?? $stage,
			'progress'     => '' === $m( 'progress' ) ? ( self::STAGES[ $stage ][1] ?? 0 ) : (int) $m( 'progress' ),
			'deadline'     => (string) $m( 'deadline' ),
			'cost'         => (float) $m( 'cost' ),
			'bot_username' => ltrim( (string) $m( 'bot_username' ), '@' ),
			'health_url'   => (string) $m( 'health_url' ),
			'bot_status'   => (string) ( $m( 'bot_status' ) ?: 'unknown' ),
			'bot_checked'  => (string) $m( 'bot_checked' ),
			'plan'         => null !== $plan_i && isset( $plans[ $plan_i ] ) ? $plans[ $plan_i ] + array( 'index' => $plan_i ) : null,
			'support_until'=> $until,
			'support_days' => $until ? (int) floor( ( strtotime( $until . ' 23:59:59' ) - current_time( 'timestamp' ) ) / DAY_IN_SECONDS ) : null,
			'updates'      => is_array( $updates ) ? array_reverse( $updates ) : array(),
		);
	}

	/** Projects of a user (newest first). */
	public static function projects_of( int $user_id ): array {
		$ids = get_posts(
			array(
				'post_type'   => 'bf_project',
				'post_status' => array( 'publish', 'draft', 'private' ),
				'numberposts' => 50,
				'fields'      => 'ids',
				'meta_key'    => '_bf_client', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $user_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return array_values( array_filter( array_map( array( self::class, 'project' ), $ids ) ) );
	}

	/** The current user's project, or null if it is not theirs. */
	public static function own_project( int $id ): ?array {
		$p = self::project( $id );
		if ( ! $p || ! is_user_logged_in() ) {
			return null;
		}
		return ( $p['client'] === get_current_user_id() || current_user_can( 'edit_post', $id ) ) ? $p : null;
	}

	public static function payments_of( int $user_id ): array {
		$ids = get_posts(
			array(
				'post_type'   => 'bf_order',
				'post_status' => 'any',
				'numberposts' => 100,
				'fields'      => 'ids',
				'meta_key'    => '_bf_user', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $user_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		return array_map(
			static fn( $id ) => array(
				'id'          => $id,
				'date'        => get_post_meta( $id, '_bf_paid_at', true ) ?: get_post_time( 'Y-m-d H:i:s', false, $id ),
				'description' => get_the_title( $id ),
				'amount'      => (float) get_post_meta( $id, '_bf_amount', true ),
				'status'      => (string) ( get_post_meta( $id, '_bf_status', true ) ?: 'pending' ),
				'method'      => 'manual' === get_post_meta( $id, '_bf_gateway', true ) ? 'Перевод' : 'Онлайн',
				'project'     => (int) get_post_meta( $id, '_bf_project', true ),
			),
			$ids
		);
	}

	public static function add_update( int $project_id, string $text, bool $notify = false ): void {
		$updates   = get_post_meta( $project_id, '_bf_updates', true );
		$updates   = is_array( $updates ) ? $updates : array();
		$updates[] = array(
			'date' => current_time( 'mysql' ),
			'text' => $text,
		);
		update_post_meta( $project_id, '_bf_updates', $updates );
		if ( $notify ) {
			self::mail_client( $project_id, 'Новости по проекту «' . get_the_title( $project_id ) . '»', $text );
		}
	}

	private static function mail_client( int $project_id, string $subject, string $text ): void {
		$user = get_userdata( (int) get_post_meta( $project_id, '_bf_client', true ) );
		if ( ! $user || ! is_email( $user->user_email ) ) {
			return;
		}
		$body = 'Здравствуйте, ' . $user->display_name . "!\n\n" . $text . "\n\nПодробности в личном кабинете: " . self::url( 'project/' . $project_id ) . "\n\n— " . Settings::get( 'brand_name' );
		wp_mail( $user->user_email, $subject, $body );
	}

	/* ---------------------------------------------------------------------
	 * Admin: project editor
	 * ------------------------------------------------------------------- */

	public function meta_boxes(): void {
		add_meta_box( 'bf_project_main', 'Проект', array( $this, 'box_main' ), 'bf_project', 'normal', 'high' );
		add_meta_box( 'bf_project_updates', 'Лента обновлений для клиента', array( $this, 'box_updates' ), 'bf_project', 'normal', 'default' );
		add_meta_box( 'bf_project_payment', 'Записать оплату', array( $this, 'box_payment' ), 'bf_project', 'side', 'default' );
	}

	public function box_main( \WP_Post $post ): void {
		$p       = self::project( $post->ID );
		$clients = get_users( array( 'role__in' => array( self::ROLE ), 'orderby' => 'display_name' ) );
		$bots    = get_posts( array( 'post_type' => 'bf_bot', 'numberposts' => 100, 'orderby' => 'title', 'order' => 'ASC' ) );
		$plans   = Pricing::support_plans();
		wp_nonce_field( 'bf_project_save', 'bf_project_nonce' );
		$row = static function ( string $label, string $html, string $help = '' ) {
			printf( '<tr><th scope="row">%s</th><td>%s%s</td></tr>', esc_html( $label ), $html, $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ); // phpcs:ignore
		};
		echo '<table class="form-table bf-fields" role="presentation">';

		$opts = '<option value="0">— выберите клиента —</option>';
		foreach ( $clients as $c ) {
			$opts .= sprintf( '<option value="%d" %s>%s (%s)</option>', $c->ID, selected( $p['client'], $c->ID, false ), esc_html( $c->display_name ), esc_html( $c->user_email ) );
		}
		$row( 'Клиент', '<select name="bf_p[client]">' . $opts . '</select>', 'Новые клиенты появляются из заявок (кнопка «Создать кабинет клиента») или в разделе «Пользователи» с ролью «Клиент студии».' );

		$opts = '<option value="0">—</option>';
		foreach ( $bots as $b ) {
			$opts .= sprintf( '<option value="%d" %s>%s</option>', $b->ID, selected( $p['bot_type'], $b->ID, false ), esc_html( $b->post_title ) );
		}
		$row( 'Тип бота', '<select name="bf_p[bot_type]">' . $opts . '</select>' );

		$opts = '';
		foreach ( self::STAGES as $key => [ $label ] ) {
			$opts .= sprintf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $p['stage'], $key, false ), esc_html( $label ) );
		}
		$row( 'Этап', '<select name="bf_p[stage]">' . $opts . '</select> <label><input type="checkbox" name="bf_p[notify_stage]" value="1" checked> сообщить клиенту о смене этапа</label>' );
		$row( 'Готовность, %', sprintf( '<input type="number" min="0" max="100" class="small-text" name="bf_p[progress]" value="%s">', esc_attr( (string) get_post_meta( $post->ID, '_bf_progress', true ) ) ), 'Пусто — по этапу автоматически.' );
		$row( 'Срок сдачи', sprintf( '<input type="date" name="bf_p[deadline]" value="%s">', esc_attr( $p['deadline'] ) ) );
		$row( 'Стоимость проекта, ₽', sprintf( '<input type="number" min="0" step="1" name="bf_p[cost]" value="%s">', esc_attr( $p['cost'] ? (string) $p['cost'] : '' ) ) );
		$row( 'Бот в Telegram', sprintf( '<input type="text" class="regular-text" name="bf_p[bot_username]" value="%s" placeholder="@client_bot">', esc_attr( $p['bot_username'] ? '@' . $p['bot_username'] : '' ) ) );
		$row( 'Адрес проверки работы', sprintf( '<input type="url" class="regular-text" name="bf_p[health_url]" value="%s" placeholder="https://…/health">', esc_attr( $p['health_url'] ) ), 'Если указать — статус бота проверяется каждый час (ответ 200 = «Работает»).' );

		$opts = '';
		foreach ( self::BOT_STATUSES as $key => $label ) {
			$opts .= sprintf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $p['bot_status'], $key, false ), esc_html( $label ) );
		}
		$row( 'Статус бота', '<select name="bf_p[bot_status]">' . $opts . '</select>', $p['bot_checked'] ? 'Последняя проверка: ' . $p['bot_checked'] : 'Задаётся вручную или проверкой по адресу выше.' );

		$opts = '<option value="">— нет —</option>';
		foreach ( $plans as $i => $plan ) {
			$opts .= sprintf( '<option value="%d" %s>%s</option>', $i, selected( $p['plan'] ? $p['plan']['index'] : '', $i, false ), esc_html( $plan['label'] . ( $plan['price'] ? ' — ' . number_format_i18n( $plan['price'] ) . ' ₽/мес' : '' ) ) );
		}
		$row( 'Тариф поддержки', '<select name="bf_p[support_plan]">' . $opts . '</select>' );
		$row( 'Поддержка оплачена до', sprintf( '<input type="date" name="bf_p[support_until]" value="%s">', esc_attr( $p['support_until'] ) ) );
		echo '</table>';
		if ( $p['client'] ) {
			printf( '<p><a href="%s" target="_blank">Как видит клиент →</a></p>', esc_url( self::url( 'project/' . $post->ID ) ) );
		}
	}

	public function box_updates( \WP_Post $post ): void {
		$p = self::project( $post->ID );
		echo '<p><textarea class="large-text" rows="3" name="bf_p[new_update]" placeholder="Что сделано, что дальше. Клиент увидит это в кабинете."></textarea></p>';
		echo '<p><label><input type="checkbox" name="bf_p[notify_update]" value="1" checked> отправить клиенту на e-mail</label></p>';
		if ( $p['updates'] ) {
			echo '<ul class="bf-updates">';
			foreach ( $p['updates'] as $u ) {
				printf( '<li><strong>%s</strong> — %s</li>', esc_html( wp_date( 'j M Y, H:i', strtotime( $u['date'] ) ) ), esc_html( $u['text'] ) );
			}
			echo '</ul>';
		}
	}

	public function box_payment( \WP_Post $post ): void {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>Сохраните проект, чтобы записывать оплаты.</p>';
			return;
		}
		printf(
			'<p>Оплата переводом или наличными появится в истории платежей клиента.</p>
			<p><label>Сумма, ₽<br><input type="number" min="1" step="1" name="bf_pay[amount]" form="bf-pay-form" class="widefat"></label></p>
			<p><label>За что<br><input type="text" name="bf_pay[description]" form="bf-pay-form" class="widefat" placeholder="Оплата этапа «Разработка»"></label></p>
			<p><label>Дата<br><input type="date" name="bf_pay[date]" form="bf-pay-form" value="%s" class="widefat"></label></p>
			<p><button class="button" form="bf-pay-form">Записать оплату</button></p>',
			esc_attr( wp_date( 'Y-m-d' ) )
		);
		// The real <form> lives outside the post form (forms cannot be nested).
		add_action(
			'admin_footer',
			static function () use ( $post ) {
				printf(
					'<form id="bf-pay-form" method="post" action="%s">%s<input type="hidden" name="action" value="bf_project_payment"><input type="hidden" name="project" value="%d"></form>',
					esc_url( admin_url( 'admin-post.php' ) ),
					wp_nonce_field( 'bf_project_payment', '_wpnonce', true, false ), // phpcs:ignore
					(int) $post->ID
				);
			}
		);
	}

	public function save( int $post_id, \WP_Post $post ): void {
		if ( ! isset( $_POST['bf_project_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bf_project_nonce'] ) ), 'bf_project_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$in        = isset( $_POST['bf_p'] ) && is_array( $_POST['bf_p'] ) ? wp_unslash( $_POST['bf_p'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$old_stage = (string) get_post_meta( $post_id, '_bf_stage', true );

		$stage = sanitize_key( $in['stage'] ?? 'brief' );
		$stage = isset( self::STAGES[ $stage ] ) ? $stage : 'brief';
		$date  = static fn( $v ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? (string) $v : '';
		$bot_status = sanitize_key( $in['bot_status'] ?? 'unknown' );

		$values = array(
			'client'        => absint( $in['client'] ?? 0 ),
			'bot_type'      => absint( $in['bot_type'] ?? 0 ),
			'stage'         => $stage,
			'progress'      => '' === ( $in['progress'] ?? '' ) ? '' : max( 0, min( 100, (int) $in['progress'] ) ),
			'deadline'      => $date( $in['deadline'] ?? '' ),
			'cost'          => '' === ( $in['cost'] ?? '' ) ? '' : max( 0, (float) $in['cost'] ),
			'bot_username'  => preg_replace( '/[^A-Za-z0-9_]/', '', (string) ( $in['bot_username'] ?? '' ) ),
			'health_url'    => esc_url_raw( (string) ( $in['health_url'] ?? '' ) ),
			'bot_status'    => isset( self::BOT_STATUSES[ $bot_status ] ) ? $bot_status : 'unknown',
			'support_plan'  => '' === ( $in['support_plan'] ?? '' ) ? '' : (int) $in['support_plan'],
			'support_until' => $date( $in['support_until'] ?? '' ),
		);
		foreach ( $values as $k => $v ) {
			update_post_meta( $post_id, '_bf_' . $k, $v );
		}

		if ( $old_stage && $old_stage !== $stage ) {
			self::add_update( $post_id, 'Проект перешёл на этап «' . self::STAGES[ $stage ][0] . '».', ! empty( $in['notify_stage'] ) );
		}
		$text = trim( sanitize_textarea_field( (string) ( $in['new_update'] ?? '' ) ) );
		if ( '' !== $text ) {
			self::add_update( $post_id, $text, ! empty( $in['notify_update'] ) );
		}
	}

	public function admin_payment(): void {
		$project = absint( $_POST['project'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! current_user_can( 'edit_post', $project ) ) {
			wp_die( 'Forbidden', 403 );
		}
		check_admin_referer( 'bf_project_payment' );
		$in     = isset( $_POST['bf_pay'] ) && is_array( $_POST['bf_pay'] ) ? wp_unslash( $_POST['bf_pay'] ) : array(); // phpcs:ignore
		$amount = (float) ( $in['amount'] ?? 0 );
		if ( $amount > 0 ) {
			$client = (int) get_post_meta( $project, '_bf_client', true );
			$desc   = sanitize_text_field( (string) ( $in['description'] ?? '' ) ) ?: 'Оплата по проекту «' . get_the_title( $project ) . '»';
			$date   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $in['date'] ?? '' ) ) ? $in['date'] . ' 12:00:00' : current_time( 'mysql' );
			Payments::record_manual(
				array(
					'amount'      => $amount,
					'description' => $desc,
					'date'        => $date,
					'meta'        => array(
						'project' => $project,
						'user'    => $client,
						'type'    => 'manual',
					),
				)
			);
		}
		wp_safe_redirect( get_edit_post_link( $project, 'url' ) );
		exit;
	}

	public function columns( array $cols ): array {
		return array(
			'cb'         => $cols['cb'] ?? '',
			'title'      => 'Проект',
			'bf_client'  => 'Клиент',
			'bf_stage'   => 'Этап',
			'bf_support' => 'Поддержка до',
			'date'       => 'Создан',
		);
	}

	public function column( string $col, int $id ): void {
		$p = self::project( $id );
		if ( 'bf_client' === $col ) {
			$u = get_userdata( $p['client'] );
			echo $u ? esc_html( $u->display_name ) : '—';
		}
		if ( 'bf_stage' === $col ) {
			printf( '%s · %d%%', esc_html( $p['stage_label'] ), (int) $p['progress'] );
		}
		if ( 'bf_support' === $col ) {
			echo $p['support_until'] ? esc_html( wp_date( 'j M Y', strtotime( $p['support_until'] ) ) ) : '—';
		}
	}

	/* ---------------------------------------------------------------------
	 * Admin: lead → client account + project
	 * ------------------------------------------------------------------- */

	public function lead_box(): void {
		add_meta_box(
			'bf_lead_client',
			'Личный кабинет',
			function ( \WP_Post $lead ) {
				$project = (int) get_post_meta( $lead->ID, '_bf_project', true );
				if ( $project ) {
					printf( '<p>Кабинет создан: <a href="%s">открыть проект</a>.</p>', esc_url( get_edit_post_link( $project ) ) );
					return;
				}
				$contact = (string) get_post_meta( $lead->ID, '_bf_contact', true );
				printf(
					'<p>Создаст аккаунт клиента и проект, клиент получит письмо со ссылкой для входа.</p>
					<p><label>E-mail клиента<br><input type="email" name="email" form="bf-client-form" class="widefat" value="%s" required></label></p>
					<p><button class="button button-primary" form="bf-client-form">Создать кабинет клиента</button></p>',
					esc_attr( is_email( $contact ) ? $contact : '' )
				);
				add_action(
					'admin_footer',
					static function () use ( $lead ) {
						printf(
							'<form id="bf-client-form" method="post" action="%s">%s<input type="hidden" name="action" value="bf_lead_to_client"><input type="hidden" name="lead" value="%d"></form>',
							esc_url( admin_url( 'admin-post.php' ) ),
							wp_nonce_field( 'bf_lead_to_client', '_wpnonce', true, false ), // phpcs:ignore
							(int) $lead->ID
						);
					}
				);
			},
			'bf_lead',
			'side',
			'high'
		);
	}

	public function lead_to_client(): void {
		if ( ! current_user_can( 'create_users' ) ) {
			wp_die( 'Forbidden', 403 );
		}
		check_admin_referer( 'bf_lead_to_client' );
		$lead  = absint( $_POST['lead'] ?? 0 );
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		if ( 'bf_lead' !== get_post_type( $lead ) || ! is_email( $email ) ) {
			wp_die( 'Укажите корректный e-mail клиента. <a href="javascript:history.back()">Назад</a>' );
		}
		$name = (string) get_post_meta( $lead, '_bf_name', true );
		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			$login   = sanitize_user( strstr( $email, '@', true ), true ) ?: 'client';
			$base    = $login;
			$n       = 1;
			while ( username_exists( $login ) ) {
				$login = $base . ++$n;
			}
			$user_id = wp_insert_user(
				array(
					'user_login'   => $login,
					'user_email'   => $email,
					'user_pass'    => wp_generate_password( 24 ),
					'display_name' => $name ?: $login,
					'first_name'   => $name,
					'role'         => self::ROLE,
				)
			);
			if ( is_wp_error( $user_id ) ) {
				wp_die( esc_html( $user_id->get_error_message() ) );
			}
			update_user_meta( $user_id, 'bf_contact', (string) get_post_meta( $lead, '_bf_contact', true ) );
			wp_new_user_notification( $user_id, null, 'user' ); // E-mail with a «set your password» link.
		} else {
			$user_id = $user->ID;
		}

		$bot     = (int) get_post_meta( $lead, '_bf_bot_id', true );
		$project = wp_insert_post(
			array(
				'post_type'   => 'bf_project',
				'post_status' => 'publish',
				'post_title'  => ( $bot ? get_the_title( $bot ) : 'Telegram-бот' ) . ' · ' . ( $name ?: $email ),
			)
		);
		update_post_meta( $project, '_bf_client', $user_id );
		update_post_meta( $project, '_bf_bot_type', $bot );
		update_post_meta( $project, '_bf_stage', 'brief' );
		update_post_meta( $project, '_bf_lead', $lead );
		if ( get_post_meta( $lead, '_bf_quote_total', true ) ) {
			update_post_meta( $project, '_bf_cost', (int) get_post_meta( $lead, '_bf_quote_total', true ) );
		}
		self::add_update( $project, 'Проект создан. Начинаем с брифа: уточним задачи и зафиксируем смету.' );
		update_post_meta( $lead, '_bf_project', $project );
		update_post_meta( $lead, '_bf_status', 'in_work' );
		delete_transient( 'bf_new_leads_count' );

		wp_safe_redirect( get_edit_post_link( $project, 'url' ) );
		exit;
	}

	/* ---------------------------------------------------------------------
	 * Clients stay on the front end
	 * ------------------------------------------------------------------- */

	private static function is_client( ?\WP_User $user = null ): bool {
		$user = $user ?: wp_get_current_user();
		return $user && $user->exists() && in_array( self::ROLE, (array) $user->roles, true ) && ! user_can( $user, 'edit_posts' );
	}

	public function keep_clients_out(): void {
		if ( self::is_client() && ! wp_doing_ajax() && 'admin-post.php' !== ( $GLOBALS['pagenow'] ?? '' ) ) {
			wp_safe_redirect( self::url() );
			exit;
		}
	}

	public function admin_bar( bool $show ): bool {
		return self::is_client() ? false : $show;
	}

	public function login_redirect( $redirect, $requested, $user ) {
		if ( $user instanceof \WP_User && self::is_client( $user ) ) {
			return self::url();
		}
		return $redirect;
	}

	/** A failed login from the cabinet page returns there, not to wp-login.php. */
	public function login_failed_redirect(): void {
		$ref = wp_get_referer();
		if ( $ref && str_starts_with( $ref, self::url() ) ) {
			wp_safe_redirect( add_query_arg( 'login', 'failed', self::url() ) );
			exit;
		}
	}

	public function save_profile(): void {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( self::url() );
			exit;
		}
		check_admin_referer( 'bf_profile' );
		$user_id = get_current_user_id();
		$name    = sanitize_text_field( wp_unslash( $_POST['display_name'] ?? '' ) );
		$email   = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$data    = array( 'ID' => $user_id );
		if ( $name ) {
			$data['display_name'] = $name;
		}
		if ( is_email( $email ) && ( ! email_exists( $email ) || email_exists( $email ) === $user_id ) ) {
			$data['user_email'] = $email;
		}
		wp_update_user( $data );
		update_user_meta( $user_id, 'bf_contact', sanitize_text_field( wp_unslash( $_POST['contact'] ?? '' ) ) );
		update_user_meta( $user_id, 'bf_phone', sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) ) );
		wp_safe_redirect( add_query_arg( 'saved', 1, self::url( 'profile' ) ) );
		exit;
	}

	public function login_style(): void {
		$logo = apply_filters( 'botansfree/logo_url', '' );
		?>
		<style>
			body.login { background: #05070d; color: #eef3ff; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
			.login h1 a { background-image: url('<?php echo esc_url( $logo ); ?>'); background-size: contain; width: 88px; height: 88px; }
			.login form { background: #0c111d; border: 1px solid rgba(255,255,255,.12); border-radius: 20px; box-shadow: 0 24px 60px -30px #000; }
			.login label, .login .forgetmenot label { color: #b5c0d8; }
			.login input[type=text], .login input[type=password], .login input[type=email] { background: #05070d; border-color: rgba(255,255,255,.16); color: #eef3ff; border-radius: 12px; }
			.wp-core-ui .button-primary { background: linear-gradient(120deg,#92f6ca,#33e6ff 45%,#5aa0ff); border: 0; color: #021123; border-radius: 999px; font-weight: 700; padding: 0 22px; }
			.login #nav a, .login #backtoblog a, .privacy-policy-page-link a { color: #7ae9ff !important; }
			.login .message, .login .notice, .login .success { background: #0c111d; color: #eef3ff; border-left-color: #22e3ff; }
		</style>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Client actions (REST, cookie-authenticated)
	 * ------------------------------------------------------------------- */

	public function routes(): void {
		$auth = static fn() => is_user_logged_in();
		register_rest_route(
			'botansfree/v1',
			'/account/request',
			array(
				'methods'             => 'POST',
				'permission_callback' => $auth,
				'callback'            => array( $this, 'client_request' ),
				'args'                => array(
					'project' => array( 'type' => 'integer', 'required' => true ),
					'kind'    => array( 'type' => 'string', 'enum' => array( 'change', 'problem', 'invoice' ) ),
					'message' => array( 'type' => 'string', 'required' => true ),
				),
			)
		);
		register_rest_route(
			'botansfree/v1',
			'/account/projects/(?P<id>\d+)/check',
			array(
				'methods'             => 'POST',
				'permission_callback' => $auth,
				'callback'            => array( $this, 'client_check' ),
			)
		);
	}

	public function client_request( WP_REST_Request $r ) {
		$p = self::own_project( (int) $r['project'] );
		if ( ! $p ) {
			return new WP_Error( 'bf_forbidden', 'Проект не найден.', array( 'status' => 404 ) );
		}
		$message = mb_substr( sanitize_textarea_field( (string) $r['message'] ), 0, 3000 );
		if ( mb_strlen( $message ) < 5 ) {
			return new WP_Error( 'bf_invalid', 'Опишите запрос чуть подробнее.', array( 'status' => 422, 'fields' => array( 'message' => 'Опишите запрос чуть подробнее.' ) ) );
		}
		$kinds = array(
			'change'  => 'Запрос доработки',
			'problem' => 'Проблема с ботом',
			'invoice' => 'Счёт на продление поддержки',
		);
		$user    = wp_get_current_user();
		$data    = array(
			'name'    => $user->display_name,
			'contact' => (string) ( get_user_meta( $user->ID, 'bf_contact', true ) ?: $user->user_email ),
			'message' => $message,
			'topic'   => $kinds[ $r['kind'] ?? 'change' ] . ' · ' . $p['title'],
			'bot_id'  => $p['bot_type'],
			'source'  => self::url( 'project/' . $p['id'] ),
		);
		$lead_id = Leads::store( $data );
		if ( is_wp_error( $lead_id ) ) {
			return new WP_Error( 'bf_failed', 'Не удалось отправить запрос.', array( 'status' => 500 ) );
		}
		update_post_meta( $lead_id, '_bf_project', $p['id'] );
		do_action( 'botansfree/lead_created', $lead_id, $data );
		self::add_update( $p['id'], $kinds[ $r['kind'] ?? 'change' ] . ' от клиента: ' . $message );
		return rest_ensure_response( array( 'ok' => true, 'message' => 'Запрос отправлен — ответим в течение суток.' ) );
	}

	public function client_check( WP_REST_Request $r ) {
		$p = self::own_project( (int) $r['id'] );
		if ( ! $p ) {
			return new WP_Error( 'bf_forbidden', 'Проект не найден.', array( 'status' => 404 ) );
		}
		$key = 'bf_check_' . $p['id'];
		if ( $p['health_url'] && ! get_transient( $key ) ) {
			set_transient( $key, 1, MINUTE_IN_SECONDS );
			self::check( $p['id'] );
			$p = self::project( $p['id'] );
		}
		return rest_ensure_response(
			array(
				'status'  => $p['bot_status'],
				'label'   => self::BOT_STATUSES[ $p['bot_status'] ] ?? '',
				'checked' => $p['bot_checked'] ? wp_date( 'j M, H:i', strtotime( $p['bot_checked'] ) ) : '',
			)
		);
	}

	/** Ping a bot's health URL and store the result. */
	public static function check( int $project_id ): void {
		$url = (string) get_post_meta( $project_id, '_bf_health_url', true );
		if ( ! $url ) {
			return;
		}
		$res    = wp_safe_remote_get( $url, array( 'timeout' => 8, 'redirection' => 2 ) );
		$code   = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		$status = ( $code >= 200 && $code < 300 ) ? 'online' : 'offline';
		$was    = (string) get_post_meta( $project_id, '_bf_bot_status', true );
		update_post_meta( $project_id, '_bf_bot_status', $status );
		update_post_meta( $project_id, '_bf_bot_checked', current_time( 'mysql' ) );
		if ( 'offline' === $status && 'offline' !== $was && class_exists( Telegram::class ) ) {
			Telegram::send( '⚠️ Бот проекта «' . esc_html( get_the_title( $project_id ) ) . '» не отвечает (' . ( $code ?: 'нет ответа' ) . ').' );
		}
	}

	public static function check_all(): void {
		$ids = get_posts(
			array(
				'post_type'    => 'bf_project',
				'numberposts'  => 200,
				'fields'       => 'ids',
				'meta_key'     => '_bf_health_url', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare' => '!=',
				'meta_value'   => '', // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $ids as $id ) {
			self::check( $id );
		}
	}

	/* ---------------------------------------------------------------------
	 * Support renewal
	 * ------------------------------------------------------------------- */

	/** Price of renewing a plan for N months, with the period discount. */
	public static function renewal_price( int $plan, int $months ): ?array {
		$plans = Pricing::support_plans();
		if ( ! isset( $plans[ $plan ], self::PERIODS[ $months ] ) || $plans[ $plan ]['price'] <= 0 ) {
			return null;
		}
		$full = $plans[ $plan ]['price'] * $months;
		$pct  = self::PERIODS[ $months ];
		return array(
			'plan'     => $plans[ $plan ]['label'],
			'months'   => $months,
			'full'     => $full,
			'discount' => $pct,
			'total'    => (int) ( ceil( $full * ( 100 - $pct ) / 100 / 10 ) * 10 ),
		);
	}

	public function renewal_request( $payment, WP_REST_Request $request ) {
		if ( null !== $payment || ! $request->get_param( 'project' ) ) {
			return $payment;
		}
		$p = self::own_project( (int) $request->get_param( 'project' ) );
		if ( ! $p ) {
			return new WP_Error( 'bf_forbidden', 'Проект не найден.', array( 'status' => 404 ) );
		}
		$price = self::renewal_price( (int) $request->get_param( 'plan' ), (int) $request->get_param( 'months' ) );
		if ( ! $price ) {
			return new WP_Error( 'bf_invalid', 'Выберите тариф и срок.', array( 'status' => 422 ) );
		}
		return array(
			'amount'      => (float) $price['total'],
			'description' => sprintf( 'Поддержка «%s» на %d мес. · %s', $price['plan'], $price['months'], $p['title'] ),
			'bot_id'      => $p['bot_type'],
			'meta'        => array(
				'type'    => 'renewal',
				'project' => $p['id'],
				'plan'    => (int) $request->get_param( 'plan' ),
				'months'  => $price['months'],
			),
		);
	}

	/** Paid renewals extend the support period from today or from its current end. */
	public function on_paid( int $order_id, array $order ): void {
		if ( 'renewal' !== get_post_meta( $order_id, '_bf_type', true ) || get_post_meta( $order_id, '_bf_applied', true ) ) {
			return;
		}
		$project = (int) get_post_meta( $order_id, '_bf_project', true );
		$months  = (int) get_post_meta( $order_id, '_bf_months', true );
		if ( ! $project || ! $months ) {
			return;
		}
		$until = (string) get_post_meta( $project, '_bf_support_until', true );
		$from  = ( $until && strtotime( $until ) > current_time( 'timestamp' ) ) ? strtotime( $until ) : current_time( 'timestamp' );
		$new   = wp_date( 'Y-m-d', strtotime( '+' . $months . ' months', $from ) );
		update_post_meta( $project, '_bf_support_until', $new );
		update_post_meta( $project, '_bf_support_plan', (int) get_post_meta( $order_id, '_bf_plan', true ) );
		update_post_meta( $order_id, '_bf_applied', 1 );
		self::add_update( $project, 'Поддержка продлена до ' . wp_date( 'j F Y', strtotime( $new ) ) . '. Спасибо!', true );
	}
}
