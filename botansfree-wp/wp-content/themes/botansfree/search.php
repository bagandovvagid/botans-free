<?php
/**
 * Search results.
 */

defined( 'ABSPATH' ) || exit;

get_header();
bf_page_hero( 'Поиск: ' . get_search_query(), '', array( 'Поиск' ) );
?>
<section class="section section--flush">
	<div class="container container--narrow">
		<?php get_search_form(); ?>
		<?php if ( have_posts() ) : ?>
			<ul class="search-results">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li class="card reveal"><a href="<?php the_permalink(); ?>"><strong><?php the_title(); ?></strong></a><p><?php echo esc_html( get_the_excerpt() ); ?></p></li>
				<?php endwhile; ?>
			</ul>
			<div class="pagination"><?php the_posts_pagination(); ?></div>
		<?php else : ?>
			<p class="empty">Ничего не нашлось. Попробуйте другой запрос или загляните в <a href="<?php echo esc_url( (string) get_post_type_archive_link( 'bf_bot' ) ); ?>">каталог</a>.</p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
