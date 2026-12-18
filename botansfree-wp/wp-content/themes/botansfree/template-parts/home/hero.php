<?php
/**
 * Home: first screen with the live chat demo.
 */

defined( 'ABSPATH' ) || exit;

$stats = bf_rows( 'stats', "12 | готовых сценариев\nот 2 500 ₽ | бот под ключ\n24/7 | работа бота" );
$chat  = array();
foreach ( preg_split( '/\r\n|\r|\n/', (string) bf_get( 'chat_demo', "user: Здравствуйте! Хочу записаться на стрижку в субботу\nbot: Конечно! Свободно в 11:00, 14:30 и 17:00. Какое время удобно?\nuser: 14:30\nbot: Готово ✅ Записал вас на субботу, 14:30. Напомню за 2 часа до визита." ) ) as $line ) {
	if ( preg_match( '/^\s*(user|bot)\s*:\s*(.+)$/iu', $line, $m ) ) {
		$chat[] = array( strtolower( $m[1] ), trim( $m[2] ) );
	}
}
$catalog = post_type_exists( 'bf_bot' ) ? get_post_type_archive_link( 'bf_bot' ) : home_url( '/#bots' );
?>
<section class="hero" aria-labelledby="hero-title">
	<div class="hero__bg" aria-hidden="true">
		<div class="aurora aurora--1"></div>
		<div class="aurora aurora--2"></div>
		<div class="aurora aurora--3"></div>
		<div class="hero__grid"></div>
	</div>

	<div class="container hero__inner">
		<div class="hero__copy">
			<p class="chip chip--live reveal"><span class="chip__dot"></span><?php echo esc_html( bf_get( 'hero_eyebrow', 'Студия Telegram-ботов' ) ); ?></p>
			<h1 class="hero__title reveal" id="hero-title">
				<?php echo esc_html( bf_get( 'hero_title', 'Telegram-боты,' ) ); ?>
				<em class="serif serif--hero"><?php echo esc_html( bf_get( 'hero_accent', 'которые работают за вас' ) ); ?></em>
			</h1>
			<p class="hero__text reveal"><?php echo esc_html( bf_get( 'hero_text', 'Продают, записывают, отвечают и считают — круглосуточно. Пишем ботов под ключ: с вашей логикой, интеграциями и кодом, который остаётся у вас.' ) ); ?></p>
			<div class="hero__actions reveal">
				<?php echo bf_button( (string) bf_get( 'hero_cta', 'Обсудить проект' ), '#lead', 'primary', 'arrow-right', array( 'data-magnetic' => '' ) ); // phpcs:ignore ?>
				<?php echo bf_button( (string) bf_get( 'hero_cta_2', 'Каталог ботов' ), $catalog, 'ghost', 'layers' ); // phpcs:ignore ?>
			</div>
			<?php if ( $stats ) : ?>
				<dl class="stats reveal">
					<?php foreach ( $stats as $row ) : ?>
						<div class="stats__item">
							<dt class="stats__value" data-count><?php echo esc_html( $row[0] ); ?></dt>
							<dd class="stats__label"><?php echo esc_html( $row[1] ?? '' ); ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
		</div>

		<div class="hero__visual reveal" data-tilt>
			<div class="hero__mark" aria-hidden="true">
				<div class="hero__scene" data-hero-scene>
					<!-- Two tilted orbits share one 3D space with the logo: their near half
					     passes in front of it, the far half behind it. -->
					<div class="orbit orbit--a">
						<div class="orbit__spin">
							<span class="orbit__ring"></span>
							<span class="orbit__planet"></span>
						</div>
					</div>
					<img class="hero__logo" src="<?php echo esc_url( bf_img( 'logo-mark-512.png' ) ); ?>" width="360" height="360" alt="" fetchpriority="high">
					<div class="orbit orbit--b">
						<div class="orbit__spin">
							<span class="orbit__ring"></span>
							<span class="orbit__planet orbit__planet--sm"></span>
							<span class="orbit__planet orbit__planet--far"></span>
						</div>
					</div>
				</div>
			</div>

			<div class="chat" aria-label="Пример диалога с ботом" role="img">
				<div class="chat__head">
					<img class="chat__avatar" src="<?php echo esc_url( bf_img( 'logo-mark-96.png' ) ); ?>" width="40" height="40" alt="">
					<div>
						<p class="chat__name"><?php echo esc_html( bf_brand() ); ?> Bot</p>
						<p class="chat__status"><span class="chip__dot"></span>бот · онлайн</p>
					</div>
				</div>
				<div class="chat__body" data-chat='<?php echo esc_attr( wp_json_encode( $chat ) ); ?>'>
					<?php foreach ( $chat as [ $who, $text ] ) : ?>
						<p class="msg msg--<?php echo esc_attr( $who ); ?>"><?php echo esc_html( $text ); ?></p>
					<?php endforeach; ?>
				</div>
				<div class="chat__input" aria-hidden="true">
					<span>Сообщение</span>
					<?php echo bf_icon( 'send' ); // phpcs:ignore ?>
				</div>
			</div>

			<div class="float-chip float-chip--1" aria-hidden="true"><?php echo bf_icon( 'zap' ); // phpcs:ignore ?> Ответ за секунду</div>
			<div class="float-chip float-chip--2" aria-hidden="true"><?php echo bf_icon( 'credit-card' ); // phpcs:ignore ?> Оплата в чате</div>
			<div class="float-chip float-chip--3" aria-hidden="true"><?php echo bf_icon( 'clock' ); // phpcs:ignore ?> Работает 24/7</div>
		</div>
	</div>
</section>
