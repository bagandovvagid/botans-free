<?php
/**
 * Home: how we work.
 */

defined( 'ABSPATH' ) || exit;

$steps = bf_rows( 'process', "Знакомство | Рассказываете о задаче — подбираем сценарий или предлагаем свой. | 15 минут\nСмета и сроки | Фиксируем функционал, цену и дату запуска до начала работ. | 1 день\nРазработка | Пишем бота и показываем промежуточные версии — вы видите прогресс. | от 2 дней\nЗапуск и поддержка | Размещаем на сервере, обучаем и остаёмся на связи. | всегда" );
if ( ! $steps ) {
	return;
}
?>
<section class="section" id="process" aria-labelledby="process-title">
	<div class="container">
		<div class="section__head">
			<p class="eyebrow reveal">Как работаем</p>
			<h2 class="section__title reveal" id="process-title">От идеи до запуска — <em class="serif">прозрачно</em></h2>
		</div>
		<ol class="steps" data-steps>
			<?php foreach ( $steps as $i => $step ) : ?>
				<li class="step reveal" style="--i:<?php echo (int) $i; ?>">
					<span class="step__num"><?php echo esc_html( str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<h3 class="step__title"><?php echo esc_html( $step[0] ); ?></h3>
					<p class="step__text"><?php echo esc_html( $step[1] ?? '' ); ?></p>
					<?php if ( ! empty( $step[2] ) ) : ?>
						<span class="step__time"><?php echo bf_icon( 'clock' ); // phpcs:ignore ?><?php echo esc_html( $step[2] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
