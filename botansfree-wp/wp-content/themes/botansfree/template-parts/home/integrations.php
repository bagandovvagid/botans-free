<?php
/**
 * Home: services the bots are connected to.
 */

defined( 'ABSPATH' ) || exit;

$items = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) bf_get( 'integrations', "ЮKassa\namoCRM\nБитрикс24\nGoogle Таблицы\nOpenAI\nYandexGPT\n1С\nPostgreSQL\nTelegram Mini Apps\nTelegram Payments" ) ) ) );
if ( ! $items ) {
	return;
}
?>
<section class="integrations" aria-label="Интеграции">
	<div class="container integrations__inner">
		<p class="integrations__label">Подключаем к ботам</p>
		<ul class="integrations__list">
			<?php foreach ( $items as $item ) : ?>
				<li><?php echo esc_html( $item ); ?></li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
