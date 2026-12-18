<?php
/**
 * Home: why custom development.
 */

defined( 'ABSPATH' ) || exit;

$rows = bf_rows( 'advantages', "Своя логика | Сложные сценарии, очереди, нестандартные решения: всё, что не умеют конструкторы.\nКод остаётся у вас | Дорабатывайте его с нами или с другим разработчиком. Подключаем CRM, платёжки, API и базы данных.\nПоддержка после запуска | Остаёмся на связи и дорабатываем бота, когда появляются новые задачи.\nСроки и смета заранее | Функционал, срок и стоимость фиксируем до начала работ." );
if ( ! $rows ) {
	return;
}
?>
<section class="section" id="why" aria-labelledby="why-title">
	<div class="container">
		<div class="section__head">
			<h2 class="section__title" id="why-title">Бот, сделанный под ваш бизнес</h2>
			<p class="section__lead">Конструктор ограничен готовыми блоками. Мы пишем код под вашу задачу, и он остаётся у вас.</p>
		</div>
		<div class="features">
			<?php foreach ( $rows as $row ) : ?>
				<div class="feature">
					<h3 class="feature__title"><?php echo esc_html( $row[0] ); ?></h3>
					<p class="feature__text"><?php echo esc_html( $row[1] ?? '' ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
