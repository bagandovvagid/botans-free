<?php
/**
 * Home: first screen with the live chat demo.
 */

defined( 'ABSPATH' ) || exit;

$stats = bf_rows( 'stats', "{bots} | {bots_word}\nот 1 300 ₽ | бот под ключ\nот 1 дня | до запуска" );
$total = post_type_exists( 'bf_bot' ) ? (int) wp_count_posts( 'bf_bot' )->publish : 0;
$stats = array_map(
	static fn( $row ) => str_replace( array( '{bots}', '{bots_word}' ), array( (string) $total, bf_plural( $total, 'готовый бот', 'готовых бота', 'готовых ботов' ) ), $row ),
	$stats
);
$chat  = array();
foreach ( preg_split( '/\r\n|\r|\n/', (string) bf_get( 'chat_demo', "user: Здравствуйте! Хочу записаться на стрижку в субботу\nbot: Конечно! Свободно в 11:00, 14:30 и 17:00. Какое время удобно?\nuser: 14:30\nbot: Готово ✅ Записал вас на субботу, 14:30. Напомню за 2 часа до визита." ) ) as $line ) {
	if ( preg_match( '/^\s*(user|bot)\s*:\s*(.+)$/iu', $line, $m ) ) {
		$chat[] = array( strtolower( $m[1] ), trim( $m[2] ) );
	}
}
$catalog = post_type_exists( 'bf_bot' ) ? get_post_type_archive_link( 'bf_bot' ) : home_url( '/#bots' );
?>
<section class="hero" aria-labelledby="hero-title">
	<div class="container hero__inner">
		<div class="hero__copy">
			<h1 class="hero__title reveal" id="hero-title">
				<?php echo esc_html( bf_get( 'hero_title', 'Telegram-боты,' ) ); ?>
				<em class="serif serif--hero"><?php echo esc_html( bf_get( 'hero_accent', 'которые работают за вас' ) ); ?></em>
			</h1>
			<p class="hero__text reveal"><?php echo esc_html( bf_get( 'hero_text', 'Продают, записывают, отвечают и считают — круглосуточно. Пишем ботов под ключ: с вашей логикой, интеграциями и кодом, который остаётся у вас.' ) ); ?></p>
			<div class="hero__actions reveal">
				<?php echo bf_button( (string) bf_get( 'hero_cta', 'Обсудить проект' ), '#lead', 'primary', 'arrow-right' ); // phpcs:ignore ?>
				<?php echo bf_button( (string) bf_get( 'hero_cta_2', 'Каталог ботов' ), $catalog, 'ghost', '' ); // phpcs:ignore ?>
			</div>
			<?php if ( $stats ) : ?>
				<dl class="stats reveal">
					<?php foreach ( $stats as $row ) : ?>
						<div class="stats__item">
							<dt class="stats__value"><?php echo esc_html( $row[0] ); ?></dt>
							<dd class="stats__label"><?php echo esc_html( $row[1] ?? '' ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
		</div>

		<div class="hero__visual" data-tilt>
			<div class="hero__stage" data-hero-3d aria-hidden="true">
				<img class="hero__logo" src="<?php echo esc_url( bf_img( 'logo-mark.webp' ) ); ?>" width="360" height="360" alt="" fetchpriority="high">
				<canvas class="hero__canvas" width="10" height="10"></canvas>
			</div>

			<button class="hero__ask" type="button" data-tilt-ask hidden><?php echo bf_icon( 'smartphone' ); // phpcs:ignore ?> Включить наклон</button>
			<div class="chat" data-chat-box>
				<div aria-label="Пример диалога с ботом" role="img">
					<div class="chat__head">
						<img class="chat__avatar" src="<?php echo esc_url( bf_img( 'logo-mark-96.png' ) ); ?>" width="40" height="40" alt="">
						<div>
							<p class="chat__name"><?php echo esc_html( bf_brand() ); ?> Bot</p>
							<p class="chat__status">бот</p>
						</div>
					</div>
					<div class="chat__body" data-chat>
						<?php foreach ( $chat as $n => [ $who, $text ] ) : ?>
							<p class="msg msg--<?php echo esc_attr( $who ); ?>"><?php echo esc_html( $text ); ?><span class="msg__meta"><?php echo esc_html( 0 === $n ? '23:47' : '23:48' ); ?><?php if ( 'user' === $who ) : ?><svg viewBox="0 0 15 9" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"><path d="M1 5l2.6 2.8L9 1.4M6.6 7.3l.5.5L13.5 1.4"/></svg><?php endif; ?></span></p>
						<?php endforeach; ?>
					</div>
				</div>
				<?php // When the dialogue is over, the input turns into a button, the way Telegram shows «Запустить» there. ?>
				<div class="chat__bar">
					<div class="chat__input" data-chat-input aria-hidden="true">
						<span>Сообщение</span>
						<?php echo bf_icon( 'send' ); // phpcs:ignore ?>
					</div>
					<button class="chat__close" type="button" data-chat-close hidden>Скрыть чат</button>
				</div>
			</div>
			<button class="chat-open" type="button" data-chat-open hidden><?php echo bf_icon( 'message' ); // phpcs:ignore ?> Открыть чат</button>

			<ul class="float-chips" aria-hidden="true">
				<li class="float-chip float-chip--1"><?php echo bf_icon( 'zap' ); // phpcs:ignore ?> Ответ за секунду</li>
				<li class="float-chip float-chip--2"><?php echo bf_icon( 'credit-card' ); // phpcs:ignore ?> Оплата в чате</li>
				<li class="float-chip float-chip--3"><?php echo bf_icon( 'clock' ); // phpcs:ignore ?> Работает 24/7</li>
			</ul>
		</div>
	</div>
</section>
