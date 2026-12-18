<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;
use BotansFree\Core\Settings;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Smart pricing and the cost calculator.
 *
 * Price of a bot = tier (Эконом / Стандарт) + chosen add-ons of that bot
 *                + integrations (bundle discount from N pieces)
 *                + extras − «Максимум» package discount
 *                + urgency surcharge, rounded up to 100 ₽.
 * Delivery time is summed the same way and scaled by urgency.
 * Support plans are monthly and reused by client cabinets for renewals.
 *
 * The same formula runs in the browser (instant feedback) and here (the
 * only source of truth for leads and payments).
 */
final class Pricing extends Module {

	public static function key(): string {
		return 'pricing';
	}

	public static function label(): string {
		return 'Цены и калькулятор';
	}

	public static function description(): string {
		return 'Комплектации ботов, доп. опции, интеграции, срочность, поддержка; калькулятор стоимости.';
	}

	public function boot(): void {
		add_filter( 'botansfree/settings_tabs', array( $this, 'tab' ) );
		add_filter( 'botansfree/content_fields', array( $this, 'bot_fields' ) );
		add_action( 'save_post_bf_bot', array( $this, 'sync_from_price' ), 20 );
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'botansfree/lead_data', array( $this, 'lead_quote' ), 10, 2 );
		add_filter( 'botansfree/payment_request', array( $this, 'payment_request' ), 10, 2 );
	}

	/* ---------------------------------------------------------------------
	 * Settings
	 * ------------------------------------------------------------------- */

	public function tab( array $tabs ): array {
		$tabs['pricing'] = array(
			'title'  => 'Калькулятор',
			'intro'  => 'Общие позиции калькулятора. Комплектации и доп. опции каждого бота задаются в его карточке («Каталог ботов» → бот → «Цены»). Формат строк: <code>название | цена | дней</code>.',
			'fields' => array(
				'calc_integrations' => array(
					'label'   => 'Интеграции',
					'type'    => 'lines',
					'rows'    => 8,
					'default' => "amoCRM | 2500 | 2\nБитрикс24 | 2500 | 2\nGoogle Таблицы | 1000 | 1\nОнлайн-оплата (ЮKassa) | 1700 | 1\nНейросеть (OpenAI / YandexGPT) | 1700 | 1\n1С | 3400 | 3\nВаш сайт или API | 2100 | 2",
				),
				'calc_extras'       => array(
					'label'   => 'Дополнительно',
					'type'    => 'lines',
					'rows'    => 6,
					'default' => "Админ-панель для управления ботом | 2500 | 2\nСтатистика и отчёты | 1300 | 1\nНесколько языков | 1000 | 1\nОформление: аватар, описание, тексты | 600 | 0\nРазмещение на сервере и настройка | 800 | 0",
				),
				'calc_urgency'      => array(
					'label'   => 'Сроки',
					'type'    => 'lines',
					'rows'    => 3,
					'default' => "Обычные | 0 | 1\nБыстрее | 20 | 0.7\nСрочно | 40 | 0.5",
					'help'    => '<code>название | наценка в % | множитель срока</code>.',
				),
				'calc_support'      => array(
					'label'   => 'Поддержка после запуска',
					'type'    => 'lines',
					'rows'    => 3,
					'default' => "Без поддержки | 0 | Разовая разработка, правки по запросу\nБазовая | 600 | Хостинг бота, мониторинг работы, мелкие правки\nБизнес | 1500 | Всё из базовой, доработки до 3 часов в месяц, приоритетные ответы",
					'help'    => '<code>название | ₽ в месяц | что входит</code>. Эти же тарифы клиенты продлевают в личном кабинете.',
				),
				'calc_bundle_from'  => array( 'label' => 'Скидка на интеграции от, шт.', 'type' => 'number', 'default' => 3 ),
				'calc_bundle_pct'   => array( 'label' => 'Скидка на интеграции, %', 'type' => 'number', 'default' => 10 ),
				'calc_max_pct'      => array( 'label' => 'Скидка комплектации «Максимум», %', 'type' => 'number', 'default' => 10, 'help' => '«Максимум» = «Стандарт» + все доп. опции бота со скидкой.' ),
				'calc_prepay_pct'   => array( 'label' => 'Предоплата онлайн, %', 'type' => 'number', 'default' => 30 ),
				'calc_note'         => array( 'label' => 'Примечание под итогом', 'type' => 'text', 'default' => 'Предварительная оценка. Точную смету фиксируем после короткого брифа.' ),
			),
		);
		return $tabs;
	}

	public function bot_fields( array $fields ): array {
		$fields['bf_bot']['fields'] = array(
			'tiers'  => array( 'label' => 'Комплектации', 'type' => 'lines', 'help' => 'Строка: «название | цена | дней | что входит». Обычно две: Эконом и Стандарт. Цена «от» в каталоге считается сама — по самой дешёвой.' ),
			'addons' => array( 'label' => 'Доп. опции бота', 'type' => 'lines', 'help' => 'Строка: «название | цена | дней». Комплектация «Максимум» включает их все со скидкой.' ),
		) + $fields['bf_bot']['fields'];
		$fields['bf_bot']['fields']['price']['help'] = 'Заполняется автоматически из комплектаций. Вручную — только если комплектаций нет.';
		return $fields;
	}

	/** Keep the catalog's «от …» price in step with the cheapest tier. */
	public function sync_from_price( int $post_id ): void {
		$tiers = self::rows( (string) get_post_meta( $post_id, '_bf_tiers', true ) );
		if ( $tiers ) {
			update_post_meta( $post_id, '_bf_price', min( array_map( static fn( $t ) => (float) ( $t[1] ?? 0 ), $tiers ) ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Data
	 * ------------------------------------------------------------------- */

	private static function rows( string $raw ): array {
		$rows = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ) );
		return array_values( array_map( static fn( $r ) => array_map( 'trim', explode( '|', $r ) ), $rows ) );
	}

	private static function items( string $raw ): array {
		return array_map(
			static fn( $r ) => array(
				'label' => $r[0],
				'price' => (float) ( $r[1] ?? 0 ),
				'days'  => (float) ( $r[2] ?? 0 ),
			),
			self::rows( $raw )
		);
	}

	public static function support_plans(): array {
		return array_map(
			static fn( $r ) => array(
				'label' => $r[0],
				'price' => (float) ( $r[1] ?? 0 ),
				'text'  => $r[2] ?? '',
			),
			self::rows( (string) Settings::get( 'calc_support' ) )
		);
	}

	public static function bot_config( \WP_Post $post ): array {
		$tiers = array_map(
			static fn( $r ) => array(
				'label' => $r[0],
				'price' => (float) ( $r[1] ?? 0 ),
				'days'  => (float) ( $r[2] ?? 0 ),
				'text'  => $r[3] ?? '',
			),
			self::rows( (string) get_post_meta( $post->ID, '_bf_tiers', true ) )
		);
		if ( ! $tiers ) {
			$price = (float) get_post_meta( $post->ID, '_bf_price', true );
			$tiers = array( array( 'label' => 'Базовая', 'price' => $price, 'days' => 3, 'text' => '' ) );
		}
		return array(
			'id'     => $post->ID,
			'slug'   => $post->post_name,
			'title'  => get_the_title( $post ),
			'icon'   => (string) ( get_post_meta( $post->ID, '_bf_icon', true ) ?: 'bot' ),
			'tiers'  => $tiers,
			'addons' => self::items( (string) get_post_meta( $post->ID, '_bf_addons', true ) ),
		);
	}

	/** Everything the calculator needs, in one JSON-friendly array. */
	public static function config(): array {
		$bots = get_posts(
			array(
				'post_type'      => 'bf_bot',
				'posts_per_page' => 100,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			)
		);
		$urgency = array_map(
			static fn( $r ) => array(
				'label'  => $r[0],
				'pct'    => (float) ( $r[1] ?? 0 ),
				'factor' => (float) ( $r[2] ?? 1 ) ?: 1,
			),
			self::rows( (string) Settings::get( 'calc_urgency' ) )
		);
		return array(
			'bots'         => array_map( array( self::class, 'bot_config' ), $bots ),
			'integrations' => self::items( (string) Settings::get( 'calc_integrations' ) ),
			'extras'       => self::items( (string) Settings::get( 'calc_extras' ) ),
			'urgency'      => $urgency ?: array( array( 'label' => 'Обычные', 'pct' => 0, 'factor' => 1 ) ),
			'support'      => self::support_plans(),
			'bundleFrom'   => (int) Settings::get( 'calc_bundle_from', 3 ),
			'bundlePct'    => (float) Settings::get( 'calc_bundle_pct', 10 ),
			'maxPct'       => (float) Settings::get( 'calc_max_pct', 10 ),
			'prepayPct'    => (float) Settings::get( 'calc_prepay_pct', 30 ),
			'note'         => (string) Settings::get( 'calc_note' ),
		);
	}

	/**
	 * Price a configuration. Mirrors calc() in assets/js/calculator.js.
	 *
	 * @param array $c bot (id), tier (index or "max"), addons[], integrations[], extras[], urgency, support
	 * @return array|WP_Error
	 */
	public static function quote( array $c, ?array $cfg = null ) {
		$cfg = $cfg ?? self::config();
		$bot = null;
		foreach ( $cfg['bots'] as $b ) {
			if ( (int) $b['id'] === (int) ( $c['bot'] ?? 0 ) ) {
				$bot = $b;
			}
		}
		if ( ! $bot ) {
			return new WP_Error( 'bf_calc_bot', 'Выберите бота.', array( 'status' => 422 ) );
		}
		$pick = static function ( array $list, $indexes ): array {
			$out = array();
			foreach ( array_unique( array_map( 'intval', (array) $indexes ) ) as $i ) {
				if ( isset( $list[ $i ] ) ) {
					$out[] = $list[ $i ];
				}
			}
			return $out;
		};

		$is_max = 'max' === ( $c['tier'] ?? '' ) && $bot['addons'];
		$tier_i = $is_max ? count( $bot['tiers'] ) - 1 : max( 0, min( (int) ( $c['tier'] ?? 0 ), count( $bot['tiers'] ) - 1 ) );
		$tier   = $bot['tiers'][ $tier_i ];
		$addons = $is_max ? $bot['addons'] : $pick( $bot['addons'], $c['addons'] ?? array() );
		$integr = $pick( $cfg['integrations'], $c['integrations'] ?? array() );
		$extras = $pick( $cfg['extras'], $c['extras'] ?? array() );
		$urg    = $cfg['urgency'][ (int) ( $c['urgency'] ?? 0 ) ] ?? $cfg['urgency'][0];
		$sup    = $cfg['support'][ (int) ( $c['support'] ?? 0 ) ] ?? ( $cfg['support'][0] ?? array( 'label' => '', 'price' => 0 ) );

		$sum   = static fn( array $items ) => array_sum( array_column( $items, 'price' ) );
		$days  = static fn( array $items ) => array_sum( array_column( $items, 'days' ) );
		$lines = array( array( $bot['title'] . ' — ' . ( $is_max ? 'Максимум' : $tier['label'] ), $tier['price'] ) );
		foreach ( array_merge( $addons, $integr, $extras ) as $item ) {
			$lines[] = array( $item['label'], $item['price'] );
		}

		$discounts = array();
		if ( $is_max ) {
			$discounts[] = array( 'Комплектация «Максимум» −' . $cfg['maxPct'] . '%', round( ( $tier['price'] + $sum( $addons ) ) * $cfg['maxPct'] / 100 ) );
		}
		if ( count( $integr ) >= $cfg['bundleFrom'] && $cfg['bundlePct'] > 0 ) {
			$discounts[] = array( 'Скидка за ' . count( $integr ) . ' интеграции −' . $cfg['bundlePct'] . '%', round( $sum( $integr ) * $cfg['bundlePct'] / 100 ) );
		}

		$subtotal = $tier['price'] + $sum( $addons ) + $sum( $integr ) + $sum( $extras ) - array_sum( array_column( $discounts, 1 ) );
		$urgent   = round( $subtotal * $urg['pct'] / 100 );
		$total    = (int) ( ceil( ( $subtotal + $urgent ) / 100 ) * 100 );
		$work     = $tier['days'] + $days( $addons ) + $days( $integr ) + $days( $extras );

		return array(
			'bot'       => $bot['id'],
			'title'     => $bot['title'],
			'tier'      => $is_max ? 'Максимум' : $tier['label'],
			'lines'     => $lines,
			'discounts' => $discounts,
			'urgency'   => array( $urg['label'], $urgent ),
			'total'     => $total,
			'days'      => (int) max( 1, ceil( $work * $urg['factor'] ) ),
			'support'   => array( $sup['label'], (float) $sup['price'] ),
			'prepay'    => (int) ( ceil( $total * $cfg['prepayPct'] / 100 / 100 ) * 100 ),
		);
	}

	/** Human-readable breakdown for e-mails, Telegram and the admin. */
	public static function describe( array $q ): string {
		$fmt   = static fn( $n ) => number_format( (float) $n, 0, ',', ' ' ) . ' ₽';
		$lines = array( 'Расчёт в калькуляторе:' );
		foreach ( $q['lines'] as [ $label, $price ] ) {
			$lines[] = '• ' . $label . ' — ' . $fmt( $price );
		}
		foreach ( $q['discounts'] as [ $label, $amount ] ) {
			$lines[] = '• ' . $label . ': −' . $fmt( $amount );
		}
		if ( $q['urgency'][1] > 0 ) {
			$lines[] = '• Сроки «' . $q['urgency'][0] . '»: +' . $fmt( $q['urgency'][1] );
		}
		$lines[] = 'Итого: ' . $fmt( $q['total'] ) . ', срок ≈ ' . $q['days'] . ' дн.';
		if ( $q['support'][1] > 0 ) {
			$lines[] = 'Поддержка «' . $q['support'][0] . '»: ' . $fmt( $q['support'][1] ) . ' в месяц';
		}
		return implode( "\n", $lines );
	}

	/* ---------------------------------------------------------------------
	 * REST
	 * ------------------------------------------------------------------- */

	public function routes(): void {
		register_rest_route(
			'botansfree/v1',
			'/pricing',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static fn() => rest_ensure_response( self::config() ),
			)
		);
		register_rest_route(
			'botansfree/v1',
			'/quote',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static function ( WP_REST_Request $r ) {
					$q = self::quote( (array) $r->get_param( 'calc' ) );
					return is_wp_error( $q ) ? $q : rest_ensure_response( $q );
				},
			)
		);
	}

	/** A lead sent from the calculator carries its priced configuration. */
	public function lead_quote( array $data, WP_REST_Request $request ): array {
		$calc = $request->get_param( 'calc' );
		if ( ! is_array( $calc ) ) {
			return $data;
		}
		$q = self::quote( $calc );
		if ( is_wp_error( $q ) ) {
			return $data;
		}
		$data['bot_id']  = (int) $q['bot'];
		$data['topic']   = 'Расчёт из калькулятора';
		$data['message'] = trim( $data['message'] . "\n\n" . self::describe( $q ) );
		$data['quote']   = $q;
		return $data;
	}

	/** Online prepayment for a calculator configuration. */
	public function payment_request( $request_data, WP_REST_Request $request ) {
		$calc = $request->get_param( 'calc' );
		if ( null !== $request_data || ! is_array( $calc ) ) {
			return $request_data;
		}
		$q = self::quote( $calc );
		if ( is_wp_error( $q ) ) {
			return $q;
		}
		return array(
			'amount'      => (float) $q['prepay'],
			'description' => 'Предоплата ' . (int) Settings::get( 'calc_prepay_pct', 30 ) . '%: ' . $q['title'] . ' (' . $q['tier'] . ')',
			'bot_id'      => (int) $q['bot'],
			'meta'        => array(
				'type'  => 'prepay',
				'quote' => wp_json_encode( $q, JSON_UNESCAPED_UNICODE ),
			),
		);
	}
}
