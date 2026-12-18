<?php
/**
 * All questions, grouped by section with a filter.
 */

defined( 'ABSPATH' ) || exit;

get_header();

bf_page_hero( 'Частые *вопросы*', 'Сроки, цены, оплата, поддержка и безопасность — коротко и по делу.', array( 'FAQ' ), 'FAQ' );

$questions = get_posts(
	array(
		'post_type'      => 'bf_faq',
		'posts_per_page' => 200,
		'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
	)
);
$terms = get_terms( array( 'taxonomy' => 'bf_faq_cat', 'hide_empty' => true ) );
?>
<section class="section section--flush">
	<div class="container container--narrow">
		<?php if ( ! is_wp_error( $terms ) && $terms ) : ?>
			<div class="filters reveal" role="group" aria-label="Разделы" data-filter=".faq__item">
				<button type="button" class="filter is-active" data-filter-value="" aria-pressed="true">Все <span><?php echo count( $questions ); ?></span></button>
				<?php foreach ( $terms as $term ) : ?>
					<button type="button" class="filter" data-filter-value="<?php echo esc_attr( $term->slug ); ?>" aria-pressed="false"><?php echo esc_html( $term->name ); ?> <span><?php echo (int) $term->count; ?></span></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $questions ) : ?>
			<?php get_template_part( 'template-parts/faq-list', null, array( 'posts' => $questions ) ); ?>
		<?php else : ?>
			<p class="empty">Вопросов пока нет.</p>
		<?php endif; ?>

		<div class="card callout reveal">
			<div>
				<h2 class="callout__title">Не нашли свой вопрос?</h2>
				<p>Напишите — ответим лично, обычно в течение суток.</p>
			</div>
			<?php echo bf_button( 'Задать вопрос', bf_tg_url(), 'primary', 'send', array( 'target' => '_blank', 'rel' => 'noopener' ) ); // phpcs:ignore ?>
		</div>
	</div>
</section>
<?php
get_footer();
