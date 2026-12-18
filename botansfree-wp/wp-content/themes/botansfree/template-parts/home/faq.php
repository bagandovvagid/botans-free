<?php
/**
 * Home: short FAQ.
 */

defined( 'ABSPATH' ) || exit;

if ( ! post_type_exists( 'bf_faq' ) ) {
	return;
}
$questions = get_posts(
	array(
		'post_type'      => 'bf_faq',
		'posts_per_page' => 6,
		'meta_key'       => '_bf_featured', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'        => 'menu_order',
		'order'          => 'ASC',
	)
);
if ( ! $questions ) {
	return;
}
?>
<section class="section" id="faq" aria-labelledby="faq-title">
	<div class="container faq-layout">
		<div class="faq-layout__aside">
			<p class="eyebrow reveal">Частые вопросы</p>
			<h2 class="section__title reveal" id="faq-title">Коротко <em class="serif">о главном</em></h2>
			<p class="section__lead reveal">Не нашли ответ? Напишите — ответим лично, обычно в течение суток.</p>
			<div class="faq-layout__actions reveal">
				<?php echo bf_button( 'Все вопросы', get_post_type_archive_link( 'bf_faq' ), 'ghost' ); // phpcs:ignore ?>
				<?php echo bf_button( 'Спросить в Telegram', bf_tg_url(), 'link', 'send', array( 'target' => '_blank', 'rel' => 'noopener' ) ); // phpcs:ignore ?>
			</div>
		</div>
		<?php get_template_part( 'template-parts/faq-list', null, array( 'posts' => $questions, 'open_first' => true ) ); ?>
	</div>
</section>
