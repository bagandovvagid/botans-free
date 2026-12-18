<?php
/**
 * Home: running line of integrations.
 */

defined( 'ABSPATH' ) || exit;

$items = array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) bf_get( 'integrations', "ЮKassa\namoCRM\nБитрикс24\nGoogle Таблицы\nOpenAI\nYandexGPT\n1С\nPostgreSQL\nTelegram Mini Apps\nTelegram Payments" ) ) ) );
if ( ! $items ) {
	return;
}
?>
<section class="marquee" aria-label="Интеграции">
	<p class="marquee__label">Подключаем</p>
	<div class="marquee__track">
		<?php for ( $copy = 0; $copy < 2; $copy++ ) : ?>
			<ul class="marquee__list" <?php echo $copy ? 'aria-hidden="true"' : ''; ?>>
				<?php foreach ( $items as $item ) : ?>
					<li><?php echo bf_icon( 'sparkles' ); // phpcs:ignore ?><?php echo esc_html( $item ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endfor; ?>
	</div>
</section>
