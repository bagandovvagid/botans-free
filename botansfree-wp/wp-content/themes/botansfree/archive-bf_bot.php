<?php
/**
 * Bot catalog with category filter.
 */

defined( 'ABSPATH' ) || exit;

get_header();

$current = is_tax( 'bf_bot_cat' ) ? get_queried_object() : null;
$terms   = get_terms( array( 'taxonomy' => 'bf_bot_cat', 'hide_empty' => true ) );
$total   = (int) wp_count_posts( 'bf_bot' )->publish;

bf_page_hero(
	$current ? $current->name : 'Каталог *Telegram-ботов*',
	$current && $current->description ? $current->description : 'Готовые сценарии с понятной ценой. Любой из них доработаем под вашу задачу — или соберём бота с нуля.',
	$current ? array( array( 'Каталог', get_post_type_archive_link( 'bf_bot' ) ), $current->name ) : array( 'Каталог' ),
	'Каталог'
);
?>
<section class="section section--flush">
	<div class="container">
		<?php if ( ! is_wp_error( $terms ) && $terms ) : ?>
			<div class="filters reveal" role="group" aria-label="Фильтр по категориям" data-filter="[data-catalog] .bot-card">
				<a class="filter <?php echo $current ? '' : 'is-active'; ?>" href="<?php echo esc_url( get_post_type_archive_link( 'bf_bot' ) ); ?>" data-filter-value="" <?php echo $current ? '' : 'aria-current="true"'; ?>>Все <span><?php echo (int) $total; ?></span></a>
				<?php foreach ( $terms as $term ) : ?>
					<a class="filter <?php echo ( $current && $current->term_id === $term->term_id ) ? 'is-active' : ''; ?>" href="<?php echo esc_url( get_term_link( $term ) ); ?>" data-filter-value="<?php echo esc_attr( $term->slug ); ?>" <?php echo ( $current && $current->term_id === $term->term_id ) ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $term->name ); ?> <span><?php echo (int) $term->count; ?></span></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php
		// The full catalog is always rendered so the filter works instantly; category URLs pre-filter it.
		$bots = get_posts(
			array(
				'post_type'      => 'bf_bot',
				'posts_per_page' => 200,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
			)
		);
		?>
		<div class="grid-cards" data-catalog <?php echo $current ? 'data-initial-filter="' . esc_attr( $current->slug ) . '"' : ''; ?> aria-live="polite">
			<?php
			foreach ( $bots as $post ) {
				get_template_part( 'template-parts/bot-card', null, array( 'bot' => bf_bot( $post ) ) );
			}
			?>
			<article class="card bot-card bot-card--custom reveal" data-always>
				<span class="icon-tile"><?php echo bf_icon( 'sparkles' ); // phpcs:ignore ?></span>
				<h3 class="bot-card__title">Не нашли свой сценарий?</h3>
				<p class="bot-card__text">Соберём бота под вашу задачу с нуля — опишите её в двух словах.</p>
				<?php echo bf_button( 'Обсудить задачу', '#lead', 'primary' ); // phpcs:ignore ?>
			</article>
		</div>
		<?php if ( ! $bots ) : ?>
			<p class="empty">Каталог скоро наполнится. Пока расскажите о задаче — предложим решение.</p>
		<?php endif; ?>
	</div>
</section>
<?php
get_template_part( 'template-parts/home/lead' );
get_footer();
