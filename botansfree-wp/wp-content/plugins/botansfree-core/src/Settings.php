<?php
namespace BotansFree\Core;

defined( 'ABSPATH' ) || exit;

/**
 * One settings store for the whole site (option `botansfree_settings`).
 *
 * Modules describe their own tabs and fields with the
 * `botansfree/settings_tabs` filter; this class renders the page,
 * sanitizes input and reads values.
 *
 * Any value can be pinned by the server instead of the admin: define a
 * constant or environment variable named BF_<KEY> (for example
 * BF_TELEGRAM_TOKEN). Pinned values are shown read-only in the admin —
 * the recommended way to keep secrets out of the database.
 */
final class Settings {

	public const OPTION = 'botansfree_settings';
	public const PAGE   = 'botansfree';

	private static ?array $cache = null;

	public function boot(): void {
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'update_option_' . self::OPTION, array( self::class, 'flush' ) );
		add_action( 'add_option_' . self::OPTION, array( self::class, 'flush' ) );
	}

	public static function flush(): void {
		self::$cache = null;
	}

	public static function all(): array {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = is_array( $stored ) ? $stored : array();
		}
		return self::$cache;
	}

	public static function pinned( string $key ) {
		$name = 'BF_' . strtoupper( $key );
		if ( defined( $name ) ) {
			return constant( $name );
		}
		$env = getenv( $name );
		return ( false === $env || '' === $env ) ? null : $env;
	}

	public static function get( string $key, $default = '' ) {
		$pinned = self::pinned( $key );
		if ( null !== $pinned ) {
			return $pinned;
		}
		$all = self::all();
		if ( array_key_exists( $key, $all ) && '' !== $all[ $key ] && null !== $all[ $key ] ) {
			return $all[ $key ];
		}
		if ( '' === $default ) {
			$field = self::field( $key );
			if ( $field && isset( $field['default'] ) ) {
				return $field['default'];
			}
		}
		return $default;
	}

	public static function set( string $key, $value ): void {
		$all         = self::all();
		$all[ $key ] = $value;
		update_option( self::OPTION, $all );
		self::flush();
	}

	/**
	 * Split a "one item per line" field into rows; with a separator each
	 * row becomes an array of trimmed parts ("12 | сценариев" → ['12','сценариев']).
	 */
	public static function lines( string $key, ?string $separator = null ): array {
		$raw  = (string) self::get( $key );
		$rows = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ) ) );
		if ( null === $separator ) {
			return $rows;
		}
		return array_map( static fn( $row ) => array_map( 'trim', explode( $separator, $row ) ), $rows );
	}

	/** Tabs → fields schema. */
	public static function tabs(): array {
		static $cached = null;
		if ( null !== $cached ) {
			return $cached;
		}
		$tabs = array(
			'general' => array(
				'title'  => __( 'Основное', 'botansfree' ),
				'fields' => array(
					'brand_name'        => array( 'label' => 'Название бренда', 'type' => 'text', 'default' => 'BotansFree' ),
					'tagline'           => array( 'label' => 'Слоган', 'type' => 'text', 'default' => 'Разработка Telegram-ботов под ключ' ),
					'telegram_username' => array( 'label' => 'Telegram для связи', 'type' => 'text', 'default' => 'botansfree_person', 'help' => 'Без @. Кнопки «Написать в Telegram» ведут сюда.' ),
					'support_bot'       => array( 'label' => 'Бот-помощник', 'type' => 'text', 'default' => 'botansfree_bot', 'help' => 'Без @.' ),
					'channel'           => array( 'label' => 'Новостной канал', 'type' => 'text', 'default' => 'botansfree', 'help' => 'Без @. Оставьте пустым, чтобы скрыть.' ),
					'email'             => array( 'label' => 'E-mail', 'type' => 'email', 'default' => '' ),
					'phone'             => array( 'label' => 'Телефон', 'type' => 'text', 'default' => '' ),
					'response_time'     => array( 'label' => 'Время ответа', 'type' => 'text', 'default' => 'Обычно меньше суток' ),
					'legal_info'        => array( 'label' => 'Реквизиты в подвале', 'type' => 'textarea', 'default' => '', 'help' => 'Например: «Самозанятый Иванов И. И., ИНН …». Нужны для приёма оплаты.' ),
				),
			),
		);

		/**
		 * Modules add their tabs here.
		 *
		 * @param array $tabs
		 */
		$tabs = apply_filters( 'botansfree/settings_tabs', $tabs );

		$tabs['modules'] = array(
			'title'  => __( 'Модули', 'botansfree' ),
			'fields' => array(
				'modules' => array( 'label' => 'Включённые модули', 'type' => 'modules', 'default' => null ),
			),
		);

		// Modules register their filters while booting; cache once they all have.
		if ( did_action( 'botansfree/loaded' ) ) {
			$cached = $tabs;
		}
		return $tabs;
	}

	public static function field( string $key ): ?array {
		foreach ( self::tabs() as $tab ) {
			if ( isset( $tab['fields'][ $key ] ) ) {
				return $tab['fields'][ $key ];
			}
		}
		return null;
	}

	public function register(): void {
		register_setting(
			'botansfree_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Only the fields of the submitted tab are replaced; other tabs keep
	 * their stored values.
	 */
	public function sanitize( $input ): array {
		$current = self::all();
		if ( ! is_array( $input ) ) {
			return $current;
		}
		$tab_key = isset( $input['__tab'] ) ? sanitize_key( $input['__tab'] ) : '';
		$tabs    = self::tabs();
		if ( ! isset( $tabs[ $tab_key ] ) ) {
			return $current;
		}

		foreach ( $tabs[ $tab_key ]['fields'] as $key => $field ) {
			$value = $input[ $key ] ?? null;

			switch ( $field['type'] ) {
				case 'checkbox':
					$current[ $key ] = ! empty( $value ) ? 1 : 0;
					break;
				case 'modules':
					$allowed = array_map( static fn( $c ) => $c::key(), Plugin::modules() );
					$picked  = is_array( $value ) ? array_map( 'sanitize_key', $value ) : array();
					$current[ $key ] = array_values( array_intersect( $allowed, $picked ) );
					break;
				case 'secret':
					// Empty field means "keep the stored secret"; "-" clears it.
					if ( '-' === trim( (string) $value ) ) {
						$current[ $key ] = '';
					} elseif ( '' !== trim( (string) $value ) ) {
						$current[ $key ] = sanitize_text_field( $value );
					}
					break;
				case 'url':
					$current[ $key ] = esc_url_raw( trim( (string) $value ) );
					break;
				case 'email':
					$current[ $key ] = sanitize_email( (string) $value );
					break;
				case 'number':
					$current[ $key ] = '' === $value || null === $value ? '' : (float) $value;
					break;
				case 'select':
					$options         = array_keys( $field['options'] ?? array() );
					$current[ $key ] = in_array( $value, $options, true ) ? $value : ( $field['default'] ?? '' );
					break;
				case 'textarea':
				case 'lines':
					$current[ $key ] = sanitize_textarea_field( (string) $value );
					break;
				case 'image':
					$current[ $key ] = absint( $value );
					break;
				case 'code':
					// Raw HTML/JS, only for users allowed to post unfiltered HTML.
					if ( current_user_can( 'unfiltered_html' ) ) {
						$current[ $key ] = (string) $value;
					}
					break;
				default:
					$current[ $key ] = sanitize_text_field( (string) $value );
			}
		}

		/** Let modules react to saved settings (e.g. register a webhook). */
		do_action( 'botansfree/settings_saved', $tab_key, $current );

		return $current;
	}

	/** Render the settings page. */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs    = self::tabs();
		$current = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! isset( $tabs[ $current ] ) ) {
			$current = 'general';
		}
		$tab = $tabs[ $current ];
		?>
		<div class="wrap bf-admin">
			<h1 class="bf-admin__title"><span class="bf-admin__logo" aria-hidden="true"></span><?php esc_html_e( 'Настройки BotansFree', 'botansfree' ); ?></h1>
			<?php settings_errors(); ?>
			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $t ) : ?>
					<a class="nav-tab <?php echo $key === $current ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE . '&tab=' . $key ) ); ?>"><?php echo esc_html( $t['title'] ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php if ( ! empty( $tab['intro'] ) ) : ?>
				<p class="bf-admin__intro"><?php echo wp_kses_post( $tab['intro'] ); ?></p>
			<?php endif; ?>

			<form method="post" action="options.php" class="bf-admin__form">
				<?php settings_fields( 'botansfree_settings_group' ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[__tab]" value="<?php echo esc_attr( $current ); ?>">
				<table class="form-table" role="presentation">
					<?php foreach ( $tab['fields'] as $key => $field ) : ?>
						<tr>
							<th scope="row"><label for="bf-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
							<td><?php self::render_field( $key, $field ); ?></td>
						</tr>
					<?php endforeach; ?>
				</table>
				<?php submit_button( __( 'Сохранить изменения', 'botansfree' ) ); ?>
			</form>

			<?php
			/** Extra blocks under a tab (test buttons, status…). */
			do_action( 'botansfree/settings_after_tab', $current );
			?>
		</div>
		<?php
	}

	private static function render_field( string $key, array $field ): void {
		$name   = self::OPTION . '[' . $key . ']';
		$id     = 'bf-' . $key;
		$pinned = self::pinned( $key );
		$all    = self::all();
		$value  = $all[ $key ] ?? ( $field['default'] ?? '' );

		if ( null !== $pinned && 'modules' !== $field['type'] ) {
			$shown = 'secret' === $field['type'] ? '••••••••' : (string) $pinned;
			printf(
				'<input type="text" class="regular-text" id="%s" value="%s" disabled> <p class="description">%s</p>',
				esc_attr( $id ),
				esc_attr( $shown ),
				esc_html( sprintf( 'Задано на сервере (BF_%s) — изменить можно только там.', strtoupper( $key ) ) )
			);
			return;
		}

		switch ( $field['type'] ) {
			case 'textarea':
			case 'lines':
			case 'code':
				printf( '<textarea class="large-text" rows="%d" id="%s" name="%s">%s</textarea>', (int) ( $field['rows'] ?? 4 ), esc_attr( $id ), esc_attr( $name ), esc_textarea( (string) $value ) );
				break;
			case 'checkbox':
				printf( '<label><input type="checkbox" id="%s" name="%s" value="1" %s> %s</label>', esc_attr( $id ), esc_attr( $name ), checked( ! empty( $value ), true, false ), esc_html( $field['text'] ?? 'Включено' ) );
				break;
			case 'select':
				printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['options'] as $opt => $label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'secret':
				$has = '' !== (string) $value;
				printf(
					'<input type="password" class="regular-text" id="%s" name="%s" value="" autocomplete="new-password" placeholder="%s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $has ? '•••••••• сохранено — оставьте пустым, чтобы не менять' : '' )
				);
				if ( $has ) {
					echo '<p class="description">Чтобы удалить сохранённое значение, введите «-».</p>';
				}
				break;
			case 'modules':
				$enabled = is_array( $value ) ? $value : null;
				echo '<fieldset class="bf-modules">';
				foreach ( Plugin::modules() as $class ) {
					$on = $class::required() || null === $enabled || in_array( $class::key(), $enabled, true );
					printf(
						'<label class="bf-module"><input type="checkbox" name="%s[]" value="%s" %s %s> <strong>%s</strong>%s<br><span class="description">%s</span></label>',
						esc_attr( $name ),
						esc_attr( $class::key() ),
						checked( $on, true, false ),
						disabled( $class::required(), true, false ),
						esc_html( $class::label() ),
						$class::required() ? ' <em>(обязательный)</em>' : '',
						esc_html( $class::description() )
					);
					if ( $class::required() ) {
						printf( '<input type="hidden" name="%s[]" value="%s">', esc_attr( $name ), esc_attr( $class::key() ) );
					}
				}
				echo '</fieldset>';
				break;
			case 'image':
				$url = $value ? wp_get_attachment_image_url( (int) $value, 'medium' ) : '';
				printf(
					'<div class="bf-image-field"><input type="hidden" id="%1$s" name="%2$s" value="%3$s"><img src="%4$s" alt="" class="bf-image-field__preview" %5$s><button type="button" class="button bf-image-field__pick">Выбрать изображение</button> <button type="button" class="button-link bf-image-field__clear">Убрать</button></div>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( (string) $value ),
					esc_url( (string) $url ),
					$url ? '' : 'hidden'
				);
				break;
			default:
				$type = in_array( $field['type'], array( 'url', 'email', 'number' ), true ) ? $field['type'] : 'text';
				printf( '<input type="%s" class="regular-text" id="%s" name="%s" value="%s" %s>', esc_attr( $type ), esc_attr( $id ), esc_attr( $name ), esc_attr( (string) $value ), 'number' === $type ? 'step="any"' : '' );
		}

		if ( ! empty( $field['help'] ) ) {
			printf( '<p class="description">%s</p>', wp_kses_post( $field['help'] ) );
		}
	}
}
