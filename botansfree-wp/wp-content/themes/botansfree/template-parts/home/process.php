<?php
/**
 * Home: how we work.
 */

defined( 'ABSPATH' ) || exit;

$steps = bf_rows( 'process', "Знакомство | Рассказываете о задаче, мы подбираем сценарий или предлагаем свой. | 15 минут\nСмета и сроки | Фиксируем функционал, цену и дату запуска до начала работ. | 1 день\nРазработка | Пишем бота и показываем промежуточные версии, чтобы вы видели, как идёт работа. | от 1 дня\nЗапуск и поддержка | Размещаем на сервере, обучаем и остаёмся на связи. | всегда" );
if ( ! $steps ) {
	return;
}
?>
<section class="section" id="process" aria-labelledby="process-title">
	<div class="container">
		<div class="section__head">
			<h2 class="section__title" id="process-title">От идеи до запуска&nbsp;— прозрачно</h2>
		</div>
		<ol class="steps" data-steps>
			<?php foreach ( $steps as $i => $step ) : ?>
				<li class="step" style="--i:<?php echo (int) $i; ?>">
					<span class="step__num"><?php echo (int) $i + 1; ?></span>
					<h3 class="step__title"><?php echo esc_html( $step[0] ); ?></h3>
					<p class="step__text"><?php echo esc_html( $step[1] ?? '' ); ?></p>
					<?php if ( ! empty( $step[2] ) ) : ?>
						<span class="step__time"><?php echo esc_html( $step[2] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
</section>
