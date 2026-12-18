<?php
/**
 * Home: why custom development.
 */

defined( 'ABSPATH' ) || exit;

$rows  = bf_rows( 'advantages', "Своя логика | Сложные сценарии, очереди и нестандартные решения — всё, что не умеют конструкторы.\nКод остаётся у вас | Полный контроль и любые интеграции: CRM, платёжки, API, базы данных.\nПоддержка после запуска | Дорабатываем и развиваем бота, когда растёт ваш бизнес.\nСроки и смета заранее | Фиксируем функционал, сроки и стоимость до старта — без сюрпризов." );
$icons = array( 'code', 'lock', 'headset', 'calendar', 'zap', 'shield' );
if ( ! $rows ) {
	return;
}
?>
<section class="section section--tinted" id="why" aria-labelledby="why-title">
	<div class="container">
		<div class="section__head">
			<p class="eyebrow reveal">Почему не конструктор</p>
			<h2 class="section__title reveal" id="why-title">Бот, сделанный <em class="serif">под ваш бизнес</em></h2>
			<p class="section__lead reveal">Конструктор даёт шаблон. Мы даём инструмент, который растёт вместе с вами.</p>
		</div>
		<div class="features">
			<?php foreach ( $rows as $i => $row ) : ?>
				<article class="card feature reveal" data-spotlight style="--i:<?php echo (int) $i; ?>">
					<span class="icon-tile icon-tile--lg"><?php echo bf_icon( $icons[ $i % count( $icons ) ] ); // phpcs:ignore ?></span>
					<h3 class="feature__title"><?php echo esc_html( $row[0] ); ?></h3>
					<p class="feature__text"><?php echo esc_html( $row[1] ?? '' ); ?></p>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
