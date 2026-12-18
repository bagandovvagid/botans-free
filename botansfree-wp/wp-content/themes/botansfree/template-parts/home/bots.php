<?php
/**
 * Home: featured bots (bento grid).
 */

defined( 'ABSPATH' ) || exit;

if ( ! post_type_exists( 'bf_bot' ) ) {
	return;
}
$featured = get_posts(
	array(
		'post_type'      => 'bf_bot',
		'posts_per_page' => 6,
		'meta_key'       => '_bf_featured', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
	)
);
if ( ! $featured ) {
	$featured = get_posts( array( 'post_type' => 'bf_bot', 'posts_per_page' => 6, 'orderby' => 'menu_order', 'order' => 'ASC' ) );
}
if ( ! $featured ) {
	return;
}
$total = (int) wp_count_posts( 'bf_bot' )->publish;
?>
<section class="section" id="bots" aria-labelledby="bots-title">
	<div class="container">
		<div class="section__head section__head--split">
			<div>
				<p class="eyebrow reveal">Популярные решения</p>
				<h2 class="section__title reveal" id="bots-title">Готовые сценарии — <em class="serif">и любые под вашу задачу</em></h2>
			</div>
			<div class="section__actions reveal">
				<?php $calc = get_page_by_path( 'calculator' ); ?>
				<?php if ( $calc ) { echo bf_button( 'Рассчитать стоимость', get_permalink( $calc ), 'primary', 'chart' ); } // phpcs:ignore ?>
				<?php echo bf_button( sprintf( 'Весь каталог · %d', $total ), get_post_type_archive_link( 'bf_bot' ), 'ghost', 'arrow-right' ); // phpcs:ignore ?>
			</div>
		</div>
		<div class="bento">
			<?php
			foreach ( $featured as $i => $post ) {
				get_template_part( 'template-parts/bot-card', null, array( 'bot' => bf_bot( $post ), 'class' => 0 === $i ? 'bento__wide' : '' ) );
			}
			?>
		</div>
	</div>
</section>
