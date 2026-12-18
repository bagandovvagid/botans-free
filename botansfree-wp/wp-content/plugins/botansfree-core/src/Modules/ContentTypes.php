<?php
namespace BotansFree\Core\Modules;

use BotansFree\Core\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Content types managed from the admin:
 *  - bf_bot     «Каталог ботов» (+ категории bf_bot_cat)
 *  - bf_faq     «Вопросы и ответы» (+ разделы bf_faq_cat)
 *  - bf_review  «Отзывы»
 *  - bf_lead    «Заявки» (private, created by the site form)
 *  - bf_order   «Заказы» (private, created by online payments)
 *
 * Fields for each type are declared once in fields() and rendered,
 * saved and exposed to the REST API automatically.
 */
final class ContentTypes extends Module {

	public static function key(): string {
		return 'content';
	}

	public static function label(): string {
		return 'Типы контента';
	}

	public static function description(): string {
		return 'Каталог ботов, FAQ, отзывы, заявки и заказы.';
	}

	public static function required(): bool {
		return true;
	}

	/** Icons available for bots; the theme draws them. */
	public static function icons(): array {
		return apply_filters(
			'botansfree/bot_icons',
			array(
				'bot'          => 'Робот',
				'archive'      => 'Архив',
				'sparkles'     => 'ИИ / искры',
				'smartphone'   => 'Приложение',
				'shopping-bag' => 'Магазин',
				'headset'      => 'Поддержка',
				'calendar'     => 'Запись',
				'megaphone'    => 'Рассылка',
				'key'          => 'Доступ',
				'shield'       => 'Модерация',
				'trophy'       => 'Игра / награды',
				'radar'        => 'Мониторинг',
				'file-scan'    => 'Документы',
				'chart'        => 'Аналитика',
				'credit-card'  => 'Оплата',
			)
		);
	}

	/**
	 * Custom fields per post type.
	 * type: text | number | textarea | lines | checkbox | select | url
	 */
	public static function fields(): array {
		return apply_filters(
			'botansfree/content_fields',
			array(
				'bf_bot'    => array(
					'title'  => 'Параметры бота',
					'fields' => array(
						'price'      => array( 'label' => 'Цена от, ₽', 'type' => 'number', 'help' => 'Показывается как «от 4 500 ₽». Пусто — «по запросу».' ),
						'prepayment' => array( 'label' => 'Предоплата онлайн, ₽', 'type' => 'number', 'help' => 'Если указать и включить модуль «Оплата», на странице бота появится кнопка оплаты.' ),
						'timeline'   => array( 'label' => 'Срок разработки', 'type' => 'text', 'help' => 'Например: «от 3 дней».' ),
						'badge'      => array( 'label' => 'Бейдж', 'type' => 'text', 'help' => 'Короткая метка на карточке: «Хит», «Новинка».' ),
						'icon'       => array( 'label' => 'Иконка', 'type' => 'select', 'options' => self::icons() ),
						'features'   => array( 'label' => 'Что умеет бот', 'type' => 'lines', 'help' => 'Одна возможность — одна строка.' ),
						'demo_url'   => array( 'label' => 'Ссылка на демо', 'type' => 'url', 'help' => 'Например, https://t.me/your_demo_bot' ),
						'featured'   => array( 'label' => 'Показывать на главной', 'type' => 'checkbox' ),
					),
				),
				'bf_faq'    => array(
					'title'  => 'Настройки вопроса',
					'fields' => array(
						'featured' => array( 'label' => 'Показывать на главной', 'type' => 'checkbox' ),
					),
				),
				'bf_review' => array(
					'title'  => 'Автор отзыва',
					'fields' => array(
						'role'   => array( 'label' => 'Кто это', 'type' => 'text', 'help' => 'Например: «Владелец кофейни, Казань».' ),
						'rating' => array( 'label' => 'Оценка (1–5)', 'type' => 'number' ),
						'link'   => array( 'label' => 'Ссылка на источник', 'type' => 'url', 'help' => 'Где опубликован оригинал отзыва (Kwork, Telegram…).' ),
					),
				),
			)
		);
	}

	public function boot(): void {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_action( 'save_post', array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_bf_bot_posts_columns', array( $this, 'bot_columns' ) );
		add_action( 'manage_bf_bot_posts_custom_column', array( $this, 'bot_column' ), 10, 2 );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'faq_single_redirect' ) );
		add_action( 'pre_get_posts', array( $this, 'archive_order' ) );
	}

	public function register(): void {
		$menu = 'botansfree';

		register_post_type(
			'bf_bot',
			array(
				'labels'       => self::labels( 'Бот', 'Каталог ботов', 'бота' ),
				'public'       => true,
				'show_in_menu' => $menu,
				'show_in_rest' => true,
				'has_archive'  => 'catalog',
				'rewrite'      => array( 'slug' => 'catalog', 'with_front' => false ),
				'menu_icon'    => 'dashicons-format-chat',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ),
			)
		);

		register_taxonomy(
			'bf_bot_cat',
			'bf_bot',
			array(
				'labels'            => array(
					'name'          => 'Категории ботов',
					'singular_name' => 'Категория',
					'menu_name'     => 'Категории',
					'add_new_item'  => 'Добавить категорию',
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'catalog-category', 'with_front' => false ),
			)
		);

		register_post_type(
			'bf_faq',
			array(
				'labels'       => self::labels( 'Вопрос', 'Вопросы и ответы', 'вопрос' ),
				'public'       => true,
				'show_in_menu' => $menu,
				'show_in_rest' => true,
				'has_archive'  => 'faq',
				'rewrite'      => array( 'slug' => 'faq', 'with_front' => false ),
				'supports'     => array( 'title', 'editor', 'page-attributes' ),
			)
		);

		register_taxonomy(
			'bf_faq_cat',
			'bf_faq',
			array(
				'labels'            => array(
					'name'          => 'Разделы FAQ',
					'singular_name' => 'Раздел',
					'menu_name'     => 'Разделы FAQ',
					'add_new_item'  => 'Добавить раздел',
				),
				'public'            => false,
				'show_ui'           => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
			)
		);

		register_post_type(
			'bf_review',
			array(
				'labels'       => self::labels( 'Отзыв', 'Отзывы', 'отзыв' ),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => $menu,
				'show_in_rest' => true,
				'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
			)
		);

		$private = array(
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => $menu,
			'show_in_rest'    => false,
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		);
		register_post_type( 'bf_lead', array( 'labels' => self::labels( 'Заявка', 'Заявки', 'заявку' ) ) + $private );
		register_post_type( 'bf_order', array( 'labels' => self::labels( 'Заказ', 'Заказы', 'заказ' ) ) + $private );

		foreach ( self::fields() as $type => $box ) {
			foreach ( $box['fields'] as $key => $field ) {
				register_post_meta(
					$type,
					'_bf_' . $key,
					array(
						'type'          => in_array( $field['type'], array( 'number' ), true ) ? 'number' : ( 'checkbox' === $field['type'] ? 'boolean' : 'string' ),
						'single'        => true,
						'show_in_rest'  => true,
						'auth_callback' => static fn() => current_user_can( 'edit_posts' ),
					)
				);
			}
		}
	}

	private static function labels( string $one, string $many, string $accusative ): array {
		return array(
			'name'               => $many,
			'singular_name'      => $one,
			'menu_name'          => $many,
			'all_items'          => $many,
			'add_new'            => 'Добавить',
			'add_new_item'       => 'Добавить ' . $accusative,
			'edit_item'          => 'Редактировать ' . $accusative,
			'new_item'           => 'Новый: ' . mb_strtolower( $one ),
			'view_item'          => 'Посмотреть ' . $accusative,
			'search_items'       => 'Искать',
			'not_found'          => 'Ничего не найдено',
			'not_found_in_trash' => 'В корзине пусто',
		);
	}

	public function meta_boxes(): void {
		foreach ( self::fields() as $type => $box ) {
			add_meta_box( 'bf_fields_' . $type, $box['title'], array( $this, 'render_box' ), $type, 'normal', 'high', array( 'type' => $type ) );
		}
	}

	public function render_box( \WP_Post $post, array $args ): void {
		$box = self::fields()[ $args['args']['type'] ] ?? null;
		if ( ! $box ) {
			return;
		}
		wp_nonce_field( 'bf_save_fields', 'bf_fields_nonce' );
		echo '<table class="form-table bf-fields" role="presentation">';
		foreach ( $box['fields'] as $key => $field ) {
			$value = get_post_meta( $post->ID, '_bf_' . $key, true );
			$id    = 'bf_field_' . $key;
			$name  = 'bf_fields[' . $key . ']';
			echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
			switch ( $field['type'] ) {
				case 'textarea':
				case 'lines':
					printf( '<textarea class="large-text" rows="5" id="%s" name="%s">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
					break;
				case 'checkbox':
					printf( '<label><input type="checkbox" id="%s" name="%s" value="1" %s> Да</label>', esc_attr( $id ), esc_attr( $name ), checked( (bool) $value, true, false ) );
					break;
				case 'select':
					printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
					foreach ( $field['options'] as $opt => $label ) {
						printf( '<option value="%s" %s>%s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $label ) );
					}
					echo '</select>';
					break;
				case 'number':
					printf( '<input type="number" step="any" min="0" class="small-text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
					break;
				case 'url':
					printf( '<input type="url" class="regular-text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
					break;
				default:
					printf( '<input type="text" class="regular-text" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ) );
			}
			if ( ! empty( $field['help'] ) ) {
				echo '<p class="description">' . esc_html( $field['help'] ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}

	public function save( int $post_id, \WP_Post $post ): void {
		$box = self::fields()[ $post->post_type ] ?? null;
		if ( ! $box || ! isset( $_POST['bf_fields_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bf_fields_nonce'] ) ), 'bf_save_fields' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$input = isset( $_POST['bf_fields'] ) && is_array( $_POST['bf_fields'] ) ? wp_unslash( $_POST['bf_fields'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput

		foreach ( $box['fields'] as $key => $field ) {
			$raw = $input[ $key ] ?? '';
			switch ( $field['type'] ) {
				case 'checkbox':
					$value = ! empty( $raw );
					break;
				case 'number':
					$value = '' === $raw ? '' : max( 0, (float) $raw );
					break;
				case 'url':
					$value = esc_url_raw( (string) $raw );
					break;
				case 'select':
					$value = array_key_exists( $raw, $field['options'] ) ? $raw : '';
					break;
				case 'textarea':
				case 'lines':
					$value = sanitize_textarea_field( (string) $raw );
					break;
				default:
					$value = sanitize_text_field( (string) $raw );
			}
			if ( '' === $value || false === $value ) {
				delete_post_meta( $post_id, '_bf_' . $key );
			} else {
				update_post_meta( $post_id, '_bf_' . $key, $value );
			}
		}
	}

	public function bot_columns( array $columns ): array {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['bf_price']    = 'Цена от';
				$new['bf_featured'] = 'На главной';
			}
		}
		return $new;
	}

	public function bot_column( string $column, int $post_id ): void {
		if ( 'bf_price' === $column ) {
			$price = get_post_meta( $post_id, '_bf_price', true );
			echo $price ? esc_html( number_format_i18n( (float) $price ) . ' ₽' ) : '—';
		}
		if ( 'bf_featured' === $column ) {
			echo get_post_meta( $post_id, '_bf_featured', true ) ? '★' : '—';
		}
	}

	public function title_placeholder( string $text, \WP_Post $post ): string {
		return match ( $post->post_type ) {
			'bf_bot'    => 'Название бота',
			'bf_faq'    => 'Вопрос',
			'bf_review' => 'Имя автора отзыва',
			default     => $text,
		};
	}

	/** FAQ lives on one page; single question URLs jump to their anchor. */
	public function faq_single_redirect(): void {
		if ( is_singular( 'bf_faq' ) ) {
			wp_safe_redirect( get_post_type_archive_link( 'bf_faq' ) . '#q-' . get_queried_object_id(), 301 );
			exit;
		}
	}

	/** Catalog and FAQ follow the manual order set in the admin. */
	public function archive_order( \WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_post_type_archive( array( 'bf_bot', 'bf_faq' ) ) || $query->is_tax( 'bf_bot_cat' ) ) {
			$query->set( 'orderby', array( 'menu_order' => 'ASC', 'date' => 'DESC' ) );
			$query->set( 'posts_per_page', 100 );
		}
	}

	/** Helper for templates: all bot data in one array. */
	public static function bot( $post = null ): array {
		$post = get_post( $post );
		$meta = static fn( $k ) => get_post_meta( $post->ID, '_bf_' . $k, true );
		$cats = get_the_terms( $post, 'bf_bot_cat' );
		return array(
			'id'         => $post->ID,
			'title'      => get_the_title( $post ),
			'excerpt'    => has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( $post->post_content ), 18 ),
			'url'        => get_permalink( $post ),
			'price'      => (float) $meta( 'price' ),
			'prepayment' => (float) $meta( 'prepayment' ),
			'timeline'   => (string) $meta( 'timeline' ),
			'badge'      => (string) $meta( 'badge' ),
			'icon'       => (string) ( $meta( 'icon' ) ?: 'bot' ),
			'features'   => array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $meta( 'features' ) ) ) ) ),
			'demo_url'   => (string) $meta( 'demo_url' ),
			'featured'   => (bool) $meta( 'featured' ),
			'categories' => is_array( $cats ) ? array_map( static fn( $t ) => array( 'slug' => $t->slug, 'name' => $t->name ), $cats ) : array(),
		);
	}
}
